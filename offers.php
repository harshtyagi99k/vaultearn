<?php
require_once __DIR__ . '/../config.php';
requireAdmin();

$pdo = db();

$rows = $pdo->query("
SELECT co.id, u.first_name, o.title, o.payout
FROM completed_offers co
JOIN users u ON u.id = co.user_id
JOIN offers o ON o.id = co.offer_id
WHERE co.status='pending'
")->fetchAll();
?>

<h2>Pending Offers</h2>

<?php foreach($rows as $r): ?>
<div>
  <?php echo $r['first_name']; ?> — <?php echo $r['title']; ?> ($<?php echo $r['payout']; ?>)

  <a href="approve.php?id=<?php echo $r['id']; ?>">Approve</a>
</div>
<?php endforeach; ?>