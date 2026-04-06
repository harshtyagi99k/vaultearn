<?php
require_once __DIR__ . '/../config.php';
requireAdmin();

$id = (int)$_GET['id'];
$pdo = db();

// get data
$stmt = $pdo->prepare("
SELECT co.user_id, o.payout 
FROM completed_offers co
JOIN offers o ON o.id = co.offer_id
WHERE co.id=?
");
$stmt->execute([$id]);
$data = $stmt->fetch();

if(!$data) die("Not found");

// update status
$pdo->prepare("UPDATE completed_offers SET status='approved' WHERE id=?")
->execute([$id]);

// add money
$pdo->prepare("UPDATE users SET balance = balance + ?, total_earned = total_earned + ? WHERE id=?")
->execute([$data['payout'], $data['payout'], $data['user_id']]);

header("Location: offers.php");