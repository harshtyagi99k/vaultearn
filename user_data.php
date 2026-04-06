<?php
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');

if (!isLoggedIn()) jsonErr("Not logged in");

$pdo = db();

$stmt = $pdo->prepare("SELECT first_name, balance FROM users WHERE id=?");
$stmt->execute([currentUserId()]);
$user = $stmt->fetch();

jsonOk($user);