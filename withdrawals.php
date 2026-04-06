<?php
require_once __DIR__ . '/auth.php';
requireAdmin();
$pageTitle = 'Withdrawals';
$pdo  = db();
$msg  = '';
$err  = '';

// ─── Handle actions ──────────────────────────────────────────
$action = $_GET['action'] ?? '';
$wdId   = (int) ($_GET['id'] ?? 0);
$note   = sanitize($_POST['note'] ?? '');

if ($action && $wdId) {
    $wd = $pdo->prepare('SELECT * FROM withdrawals WHERE id=? LIMIT 1');
    $wd->execute([$wdId]);
    $withdrawal = $wd->fetch();

    if (!$withdrawal) {
        $err = 'Withdrawal not found.';
    } elseif ($withdrawal['status'] !== 'pending') {
        $err = 'This withdrawal has already been processed.';
    } else {
        if ($action === 'paid') {
            $pdo->prepare("UPDATE withdrawals SET status='paid', processed_at=NOW(), admin_note=? WHERE id=?")
                ->execute([$note, $wdId]);
            // Log activity
            logActivity($withdrawal['user_id'], 'withdrawal_paid',
                "Withdrawal of \${$withdrawal['amount']} via {$withdrawal['method']} has been paid!",
                $withdrawal['amount']);
            $msg = "✅ Withdrawal #{$wdId} marked as PAID. Make sure you send the payment to: <strong>{$withdrawal['account_details']}</strong> ($".$withdrawal['amount']." via ".strtoupper($withdrawal['method']).")";
        } elseif ($action === 'reject') {
            // Refund balance
            $pdo->prepare('UPDATE users SET balance = balance + ? WHERE id=?')
                ->execute([$withdrawal['amount'], $withdrawal['user_id']]);
            $pdo->prepare("UPDATE withdrawals SET status='rejected', processed_at=NOW(), admin_note=? WHERE id=?")
                ->execute([$note ?: 'Rejected by admin.', $wdId]);
            logActivity($withdrawal['user_id'], 'withdrawal_request',
                "Your withdrawal request of \${$withdrawal['amount']} was rejected. Balance refunded. Note: ".($note ?: 'No reason given.'));
            $msg = "❌ Withdrawal #{$wdId} rejected and balance refunded to user.";
        }
    }
}

// ─── Filters ─────────────────────────────────────────────────
$filter = $_GET['filter'] ?? 'pending';
$allowed = ['pending','paid','rejected','all'];
if (!in_array($filter, $allowed)) $filter = 'pending';

$where = $filter === 'all' ? '' : "WHERE w.status = '{$filter}'";
$withdrawals = $pdo->query("
  SELECT w.*, u.first_name, u.last_name, u.email, u.balance as user_balance
  FROM withdrawals w
  JOIN users u ON u.id = w.user_id
  {$where}
  ORDER BY w.requested_at DESC
")->fetchAll();

include __DIR__ . '/_layout.php';
?>

<div class="page-title">💸 Withdrawals</div>
<div class="page-sub">Process user payments manually. After marking paid, send the money yourself via PayPal/UPI/Crypto.</div>

<?php if ($msg): ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-error"><?= $err ?></div><?php endif; ?>

<!-- HOW TO PROCESS (instructions for you) -->
<div class="card" style="border-color:rgba(240,180,41,.4);margin-bottom:24px">
  <div class="card-header" style="color:#f0b429">📋 How to Process Payments (Your Workflow)</div>
  <div class="card-body" style="padding:20px 24px">
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:20px;font-size:.85rem;color:#8888aa;line-height:1.7">
      <div>
        <strong style="color:#f0b429">Step 1 — See the request</strong><br/>
        Check method (PayPal/UPI/Crypto) and the account details. Copy the account address.
      </div>
      <div>
        <strong style="color:#f0b429">Step 2 — Send the money</strong><br/>
        Open your PayPal/UPI/Crypto app and send the exact amount to the user's account/address.
      </div>
      <div>
        <strong style="color:#f0b429">Step 3 — Mark as Paid</strong><br/>
        Come back here and click "Mark Paid". User gets notified. Done!
      </div>
    </div>
  </div>
</div>

<!-- Filter Tabs -->
<div style="display:flex;gap:8px;margin-bottom:20px">
  <?php foreach(['pending'=>'⏳ Pending','paid'=>'✅ Paid','rejected'=>'❌ Rejected','all'=>'📋 All'] as $k=>$v): ?>
  <a href="?filter=<?= $k ?>" style="padding:8px 18px;border-radius:8px;font-size:.82rem;font-weight:600;
    background:<?= $filter===$k ? 'rgba(240,180,41,.15)' : 'rgba(255,255,255,.04)' ?>;
    border:1px solid <?= $filter===$k ? 'rgba(240,180,41,.4)' : 'rgba(255,255,255,.06)' ?>;
    color:<?= $filter===$k ? '#f0b429' : '#8888aa' ?>">
    <?= $v ?>
    <?php if($k!=='all'): $c=db()->query("SELECT COUNT(*) FROM withdrawals WHERE status='$k'")->fetchColumn(); if($c>0) echo " ($c)"; endif; ?>
  </a>
  <?php endforeach; ?>
</div>

<div class="card">
  <div class="card-header">
    <?= count($withdrawals) ?> withdrawal<?= count($withdrawals)!==1?'s':'' ?> — <?= ucfirst($filter) ?>
  </div>
  <div class="card-body">
    <table>
      <thead>
        <tr>
          <th>#ID</th>
          <th>User</th>
          <th>Amount</th>
          <th>Method</th>
          <th>Send Money To This Address ↓</th>
          <th>Status</th>
          <th>Requested</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($withdrawals as $w): ?>
        <tr style="<?= $w['status']==='pending' ? 'background:rgba(240,180,41,.02)' : '' ?>">
          <td style="color:#44445a;font-size:.78rem">#<?= $w['id'] ?></td>
          <td>
            <strong style="font-size:.88rem"><?= htmlspecialchars($w['first_name'].' '.$w['last_name']) ?></strong><br/>
            <span style="color:#44445a;font-size:.75rem"><?= htmlspecialchars($w['email']) ?></span><br/>
            <span style="color:#8888aa;font-size:.72rem">Bal: $<?= number_format($w['user_balance'],2) ?></span>
          </td>
          <td>
            <span style="font-family:'Courier New';font-size:1.1rem;font-weight:700;color:<?= $w['status']==='pending'?'#f0b429':'#8888aa' ?>">
              $<?= number_format($w['amount'],2) ?>
            </span>
          </td>
          <td>
            <span style="padding:4px 10px;background:rgba(255,255,255,.06);border-radius:6px;font-size:.78rem;font-weight:700;text-transform:uppercase">
              <?= $w['method'] ?>
            </span>
          </td>
          <td>
            <!-- THIS IS THE KEY FIELD — account to send money to -->
            <div style="display:flex;align-items:center;gap:8px">
              <code style="background:rgba(255,255,255,.06);padding:6px 10px;border-radius:6px;font-size:.82rem;color:#00d4ff;word-break:break-all">
                <?= htmlspecialchars($w['account_details']) ?>
              </code>
              <button onclick="navigator.clipboard.writeText('<?= htmlspecialchars($w['account_details']) ?>');this.textContent='✓'" 
                style="padding:4px 10px;background:rgba(0,212,255,.1);border:1px solid rgba(0,212,255,.3);border-radius:6px;color:#00d4ff;cursor:pointer;font-size:.72rem;white-space:nowrap">
                📋 Copy
              </button>
            </div>
          </td>
          <td><span class="status status-<?= $w['status'] ?>"><?= ucfirst($w['status']) ?></span>
            <?php if ($w['admin_note']): ?>
            <br/><span style="font-size:.72rem;color:#44445a"><?= htmlspecialchars($w['admin_note']) ?></span>
            <?php endif; ?>
          </td>
          <td style="color:#44445a;font-size:.75rem;white-space:nowrap">
            <?= date('d M Y', strtotime($w['requested_at'])) ?><br/>
            <?= date('h:i A', strtotime($w['requested_at'])) ?>
            <?php if ($w['processed_at']): ?>
            <br/><span style="color:#00e676">Processed: <?= date('d M', strtotime($w['processed_at'])) ?></span>
            <?php endif; ?>
          </td>
          <td>
            <?php if ($w['status'] === 'pending'): ?>
            <div style="display:flex;flex-direction:column;gap:6px">
              <a href="?action=paid&id=<?= $w['id'] ?>&filter=<?= $filter ?>"
                 class="btn btn-green btn-sm"
                 onclick="return confirm('✅ Have you sent $<?= $w['amount'] ?> to <?= htmlspecialchars($w['account_details']) ?> via <?= $w['method'] ?>?\n\nOnly click OK after you have sent the payment.')">
                ✓ Mark Paid
              </a>
              <a href="?action=reject&id=<?= $w['id'] ?>&filter=<?= $filter ?>"
                 class="btn btn-red btn-sm"
                 onclick="return confirm('Reject this request? Balance will be refunded to user.')">
                ✗ Reject
              </a>
            </div>
            <?php else: ?>
            <span style="color:#44445a;font-size:.78rem">Processed</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($withdrawals)): ?>
        <tr><td colspan="8" style="text-align:center;color:#44445a;padding:60px;font-size:1.1rem">
          <?= $filter==='pending' ? '🎉 No pending withdrawals!' : 'No records found.' ?>
        </td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

</main></body></html>