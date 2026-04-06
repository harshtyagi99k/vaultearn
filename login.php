<?php
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);

$email = sanitize($data['email'] ?? '');
$password = $data['password'] ?? '';

$pdo = db();

$stmt = $pdo->prepare("SELECT * FROM users WHERE email=?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    jsonErr("Invalid login");
}

startSession();
$_SESSION['user_id'] = $user['id'];

jsonOk([
    "message" => "Login success",
    "redirect" => "../dashboard.html"
]);