<?php
// api/withdraw.php  —  POST: Request a withdrawal
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');

if (!isLoggedIn()) jsonErr('Not authenticated', 401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonErr('Method not allowed', 405);

$data    = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$uid     = currentUserId();
$amount  = (float) ($data['amount'] ?? 0);
$method  = sanitize($data['method'] ?? '');
$account = sanitize($data['account'] ?? '');

$allowed = ['paypal', 'upi', 'bitcoin', 'ethereum', 'giftcard'];
if (!in_array($method, $allowed)) jsonErr('Invalid payment method.');
if (!$account) jsonErr('Payment account/address required.');
if ($amount < MIN_WITHDRAWAL) jsonErr('Minimum withdrawal is $' . number_format(MIN_WITHDRAWAL, 2));

$pdo = db();

// Get user balance
$stmt = $pdo->prepare('SELECT balance FROM users WHERE id=? LIMIT 1');
$stmt->execute([$uid]);
$user = $stmt->fetch();

if (!$user) jsonErr('User not found.', 404);
if ($user['balance'] < $amount) jsonErr('Insufficient balance. Your balance: $' . number_format($user['balance'], 2));

// Check no pending withdrawal
$pending = $pdo->prepare("SELECT id FROM withdrawals WHERE user_id=? AND status='pending' LIMIT 1");
$pending->execute([$uid]);
if ($pending->fetch()) jsonErr('You already have a pending withdrawal. Please wait for it to be processed.');

// Deduct balance and create withdrawal request
$pdo->beginTransaction();
try {
    $pdo->prepare('UPDATE users SET balance = balance - ? WHERE id=?')->execute([$amount, $uid]);
    $pdo->prepare(
        'INSERT INTO withdrawals (user_id, amount, method, account_details) VALUES (?,?,?,?)'
    )->execute([$uid, $amount, $method, $account]);
    $wdId = $pdo->lastInsertId();
    logActivity($uid, 'withdrawal_request', "Withdrawal request: \${$amount} via {$method}", $amount);
    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    jsonErr('Failed to process request. Please try again.');
}

jsonOk([
    'message'       => "Withdrawal request of \${$amount} submitted! You will receive payment within 24-48 hours to your {$method}.",
    'withdrawal_id' => $wdId,
    'new_balance'   => round($user['balance'] - $amount, 2)
]);