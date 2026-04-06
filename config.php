<?php
// ============================================================
//  config.php  —  Database & App Configuration
//  EDIT the DB_ values after setting up on InfinityFree
// ============================================================

// ─── DATABASE ───────────────────────────────────────────────
define('DB_HOST',     'sql103.infinityfree.com');  // change after signup
define('DB_NAME',     'if0_41584825_vaultearn');              // your db name
define('DB_USER',     'if0_41584825');           // from InfinityFree panel
define('DB_PASS',     '7DrpakaZKUQ63G');       // from InfinityFree panel
define('DB_CHARSET',  'utf8mb4');

// ─── APP SETTINGS ────────────────────────────────────────────
define('APP_NAME',        'VaultEarn');
define('APP_URL',         'https://earnvault.great-site.net'); // your free domain
define('MIN_WITHDRAWAL',  1.00);    // minimum $1 withdrawal
define('REFERRAL_BONUS',  3.00);    // $3 per referral
define('SESSION_NAME',    've_session');

// ─── TIMEZONE ────────────────────────────────────────────────
date_default_timezone_set('Asia/Kolkata');

// ============================================================
//  Database Connection  (singleton)
// ============================================================
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST, DB_NAME, DB_CHARSET
        );
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(500);
            die("Database connection failed");
        }
    }
    return $pdo;
}

// ============================================================
//  Session helpers
// ============================================================
function startSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_start();
    }
}

function isLoggedIn(): bool {
    startSession();
    return isset($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: /login.html');
        exit;
    }
}

function currentUserId(): int {
    startSession();
    return (int) ($_SESSION['user_id'] ?? 0);
}

// ============================================================
//  Response helpers
// ============================================================
function jsonResponse(bool $success, $data = [], int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode(array_merge(['success' => $success], $data));
    exit;
}

function jsonOk($data = []): void   { jsonResponse(true,  $data, 200); }
function jsonErr(string $msg, int $code = 400): void {
    jsonResponse(false, ['error' => $msg], $code);
}

// ============================================================
//  Utility helpers
// ============================================================
function generateReferralCode(): string {
    $pdo = db();
    do {
        $code = strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
        $stmt = $pdo->prepare('SELECT id FROM users WHERE referral_code = ? LIMIT 1');
        $stmt->execute([$code]);
    } while ($stmt->fetch());
    return $code;
}

function sanitize(string $val): string {
    return htmlspecialchars(strip_tags(trim($val)), ENT_QUOTES, 'UTF-8');
}

function logActivity(int $userId, string $type, string $desc, float $amount = 0): void {
    db()->prepare(
        'INSERT INTO activity (user_id, type, description, amount) VALUES (?,?,?,?)'
    )->execute([$userId, $type, $desc, $amount]);
}

function updateUserLevel(int $userId): void {
    $pdo = db();
    $user = $pdo->prepare('SELECT xp, level FROM users WHERE id = ?');
    $user->execute([$userId]);
    $u = $user->fetch();
    // Level thresholds: 1=0, 2=200, 3=500, 4=1000, 5=2000, 6=3500, 7=5500, 8=8000, 9=11000, 10=15000
    $thresholds = [0, 200, 500, 1000, 2000, 3500, 5500, 8000, 11000, 15000];
    $newLevel = 1;
    foreach ($thresholds as $i => $xp) {
        if ($u['xp'] >= $xp) $newLevel = $i + 1;
    }
    $newLevel = min($newLevel, 10);
    if ($newLevel != $u['level']) {
        $pdo->prepare('UPDATE users SET level=? WHERE id=?')->execute([$newLevel, $userId]);
        logActivity($userId, 'level_up', "Congratulations! Reached Level {$newLevel}");
    }
}

function updateStreak(int $userId): void {
    $pdo = db();
    $stmt = $pdo->prepare('SELECT streak_days, last_login FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $u = $stmt->fetch();
    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    if ($u['last_login'] === $today) return;
    if ($u['last_login'] === $yesterday) {
        $pdo->prepare('UPDATE users SET streak_days = streak_days+1, last_login=? WHERE id=?')
            ->execute([$today, $userId]);
    } else {
        $pdo->prepare('UPDATE users SET streak_days=1, last_login=? WHERE id=?')
            ->execute([$today, $userId]);
    }
}