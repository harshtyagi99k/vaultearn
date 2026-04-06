<?php
// api/register.php  —  POST: Register new user
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonErr('Method not allowed', 405);

$data = json_decode(file_get_contents('php://input'), true) ?? $_POST;

// ─── Validate inputs ─────────────────────────────────────────
$firstName = sanitize($data['first_name'] ?? '');
$lastName  = sanitize($data['last_name']  ?? '');
$email     = strtolower(trim($data['email']    ?? ''));
$password  = $data['password'] ?? '';
$refCode   = strtoupper(trim($data['referral_code'] ?? ''));

if (!$firstName || !$lastName)      jsonErr('First and last name are required.');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) jsonErr('Invalid email address.');
if (strlen($password) < 8)          jsonErr('Password must be at least 8 characters.');

$pdo = db();

// ─── Check if email exists ───────────────────────────────────
$check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$check->execute([$email]);
if ($check->fetch()) jsonErr('An account with this email already exists.');

// ─── Handle referral ─────────────────────────────────────────
$referrerId = null;
if ($refCode) {
    $ref = $pdo->prepare('SELECT id FROM users WHERE referral_code = ? LIMIT 1');
    $ref->execute([$refCode]);
    $refUser = $ref->fetch();
    if ($refUser) $referrerId = $refUser['id'];
}

// ─── Create user ─────────────────────────────────────────────
$hash    = password_hash($password, PASSWORD_BCRYPT);
$myCode  = generateReferralCode();

$pdo->prepare(
    'INSERT INTO users (first_name, last_name, email, password_hash, referral_code, referred_by)
     VALUES (?,?,?,?,?,?)'
)->execute([$firstName, $lastName, $email, $hash, $myCode, $referrerId]);

$userId = (int) $pdo->lastInsertId();

// ─── Handle referral bonus ───────────────────────────────────
if ($referrerId) {
    $pdo->prepare('INSERT INTO referrals (referrer_id, referred_id) VALUES (?,?)')->execute([$referrerId, $userId]);
    // Credit referrer immediately
    $pdo->prepare('UPDATE users SET balance = balance + ?, total_earned = total_earned + ? WHERE id = ?')
        ->execute([REFERRAL_BONUS, REFERRAL_BONUS, $referrerId]);
    $pdo->prepare('UPDATE referrals SET bonus_paid=1 WHERE referrer_id=? AND referred_id=?')
        ->execute([$referrerId, $userId]);
    logActivity($referrerId, 'referral_bonus', "Referral bonus — {$firstName} joined via your link", REFERRAL_BONUS);
}

// ─── Log in the user ─────────────────────────────────────────
startSession();
$_SESSION['user_id']   = $userId;
$_SESSION['user_name'] = $firstName;
updateStreak($userId);

logActivity($userId, 'offer_complete', 'Welcome to VaultEarn! 🎉');

jsonOk([
    'message'    => 'Account created successfully!',
    'user_id'    => $userId,
    'first_name' => $firstName,
    'redirect'   => '../dashboard.html'
]);