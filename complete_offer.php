<?php
require_once __DIR__ . '/../config.php';

if (!isLoggedIn()) jsonErr("Login required");

$data = json_decode(file_get_contents("php://input"), true);
$uid = currentUserId();
$offerId = (int)$data['offer_id'];

$pdo = db();

// check already
$check = $pdo->prepare("SELECT id FROM offer_completions WHERE user_id=? AND offer_id=?");
$check->execute([$uid, $offerId]);
if ($check->fetch()) jsonErr("Already submitted");

// insert
$pdo->prepare("INSERT INTO offer_completions (user_id, offer_id) VALUES (?,?)")
->execute([$uid, $offerId]);

jsonOk(["message"=>"Offer submitted"]);