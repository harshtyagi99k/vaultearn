<?php
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');

if (!isLoggedIn()) jsonErr("Not logged in");

$pdo = db();
$uid = currentUserId();

// USER
$user = $pdo->prepare("SELECT id, first_name, last_name, balance FROM users WHERE id=?");
$user->execute([$uid]);
$user = $user->fetch();

// OFFERS
$offers = $pdo->query("SELECT * FROM offers ORDER BY id DESC")->fetchAll();

// DONE MAP (user ne kya complete kiya)
$done = $pdo->prepare("SELECT offer_id, status FROM completed_offers WHERE user_id=?");
$done->execute([$uid]);

$doneMap = [];
foreach ($done as $d) {
  $doneMap[$d['offer_id']] = $d['status'];
}

// ACTIVITY
$activity = $pdo->prepare("SELECT description, amount, created_at FROM activity WHERE user_id=? ORDER BY id DESC LIMIT 10");
$activity->execute([$uid]);

jsonOk([
  "user" => $user,
  "offers" => $offers,
  "done_map" => $doneMap,
  "activity" => $activity->fetchAll()
]);