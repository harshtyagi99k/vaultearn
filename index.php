error_reporting(E_ALL);
ini_set('display_errors', 1);
<?php
require_once __DIR__ . '/auth.php';
requireAdmin();
$pageTitle = 'Dashboard';
$pdo = db();

$totalUsers    = $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalEarned   = $pdo->query('SELECT SUM(total_earned) FROM users')->fetchColumn() ?? 0;
$pendingWd     = $pdo->query("SELECT COUNT(*) FROM withdrawals WHERE status='pending'")->fetchColumn();
$pendingOffers = $pdo->query("SELECT COUNT(*) FROM completed_offers WHERE status='pending'")->fetchColumn();
$totalPaid     = $pdo->query("SELECT SUM(amount) FROM withdrawals WHERE status='paid'")->fetchColumn() ?? 0;

// Last 10 withdrawals
$recentWd = $pdo->query("
  SELECT w.*, u.first_name, u.last_name, u.email
  FROM withdrawals w JOIN users u ON u.id=w.user_id
  ORDER BY w.requested_at DESC LIMIT 8
")->fetchAll();

include __DIR__ . '/_layout.php';
?>

<div class="page-title">👋 Welcome, <?= htmlspecialchars(adminName()) ?></div>
<div class="page-sub">Here's your VaultEarn control center. All withdrawal requests appear below.</div>

<div class="stats-row">
  <div class="stat-box">
    <div class="val"><?= number_format($totalUsers) ?></div>
    <div class="lbl">Total Users</div>
  </div>
  <div class="stat-box">
    <div class="val" style="color:#ff5555"><?= $pendingWd ?></div>
    <div class="lbl">⏳ Pending Withdrawals</div>
  </div>
  <div class="stat-box">
    <div class="val" style="color:#00e676">$<?= number_format($totalPaid, 2) ?></div>
    <div class="lbl">Total Paid Out</div>
  </div>
  <div class="stat-box">
    <div class="val" style="color:#00d4ff"><?= $pendingOffers ?></div>
    <div class="lbl">Pending Offer Reviews</div>
  </div>
</div>

<?php if ($pendingWd > 0): ?>
<div class="alert alert-error">
  ⚠️ You have <strong><?= $pendingWd ?> pending withdrawal<?= $pendingWd>1?'s':'' ?></strong>. Go to
  <a href="withdrawals.php" style="color:#ff5555;font-weight:700;text-decoration:underline">Withdrawals</a> to process them manually.
</div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    💸 Recent Withdrawal Requests
    <a href="withdrawals.php" style="font-size:.8rem;color:#f0b429">View all →</a>
  </div>
  <div class="card-body">
    <table>
      <thead>
        <tr>
          <th>#</th><th>User</th><th>Amount</th><th>Method</th><th>Account / Address</th><th>Status</th><th>Date</th><th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($recentWd as $w): ?>
        <tr>
          <td style="color:#44445a">#<?= $w['id'] ?></td>
          <td>
            <strong><?= htmlspecialchars($w['first_name'].' '.$w['last_name']) ?></strong><br/>
            <span style="color:#44445a;font-size:.75rem"><?= htmlspecialchars($w['email']) ?></span>
          </td>
          <td style="color:#f0b429;font-weight:700;font-size:1.05rem">$<?= number_format($w['amount'],2) ?></td>
          <td><?= strtoupper($w['method']) ?></td>
          <td>
            <span style="font-family:monospace;background:rgba(255,255,255,.05);padding:3px 8px;border-radius:6px;font-size:.8rem">
              <?= htmlspecialchars($w['account_details']) ?>
            </span>
          </td>
          <td><span class="status status-<?= $w['status'] ?>"><?= ucfirst($w['status']) ?></span></td>
          <td style="color:#44445a;font-size:.78rem"><?= date('d M, h:i A', strtotime($w['requested_at'])) ?></td>
          <td>
            <?php if ($w['status'] === 'pending'): ?>
            <a href="withdrawals.php?action=paid&id=<?= $w['id'] ?>" class="btn btn-green btn-sm" onclick="return confirm('Mark as PAID?')">✓ Mark Paid</a>
            <a href="withdrawals.php?action=reject&id=<?= $w['id'] ?>" class="btn btn-red btn-sm" onclick="return confirm('Reject this withdrawal?')" style="margin-top:4px">✗ Reject</a>
            <?php else: ?>
            <span style="color:#44445a;font-size:.78rem">—</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($recentWd)): ?>
        <tr><td colspan="8" style="text-align:center;color:#44445a;padding:40px">No withdrawal requests yet 🎉</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

</main></body></html>