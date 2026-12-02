<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/app_layout.php';

$user = require_login();
$pdo = db();

$tab = (string)($_GET['tab'] ?? 'deposits');
if (!in_array($tab, ['deposits', 'withdrawals', 'others'], true)) {
    $tab = 'deposits';
}

if ($tab === 'deposits') {
    $stmt = $pdo->prepare("SELECT * FROM transactions WHERE user_id = ? AND category = 'deposit' ORDER BY id DESC");
} elseif ($tab === 'withdrawals') {
    $stmt = $pdo->prepare("SELECT * FROM transactions WHERE user_id = ? AND category = 'withdrawal' ORDER BY id DESC");
} else {
    $stmt = $pdo->prepare("SELECT * FROM transactions WHERE user_id = ? AND category NOT IN ('deposit','withdrawal') ORDER BY id DESC");
}
$stmt->execute([(int)$user['id']]);
$rows = $stmt->fetchAll();

render_app_header($user, 'transactions', 'Transaction Records', 'View all your financial activities');
?>

<div class="card">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.5rem;border-bottom:1px solid var(--border);padding-right:1rem;">
    <div class="tabs" style="border-bottom:none;">
      <a href="<?= e(url('transactions.php?tab=deposits')) ?>" class="tab-btn <?= $tab === 'deposits' ? 'active' : '' ?>">
        <?= icon('deposit', 'w-4 h-4') ?>
        <span>Deposits</span>
      </a>
      <a href="<?= e(url('transactions.php?tab=withdrawals')) ?>" class="tab-btn <?= $tab === 'withdrawals' ? 'active' : '' ?>">
        <?= icon('withdraw', 'w-4 h-4') ?>
        <span>Withdrawals</span>
      </a>
      <a href="<?= e(url('transactions.php?tab=others')) ?>" class="tab-btn <?= $tab === 'others' ? 'active' : '' ?>">
        <?= icon('transactions', 'w-4 h-4') ?>
        <span>Others</span>
      </a>
    </div>
    <a href="<?= e(url('track.php')) ?>" class="btn btn-outline btn-sm" style="margin:0.5rem 0;">Track by Number</a>
  </div>

  <?php if ($rows): ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Amount</th>
            <th>Payment Mode</th>
            <th>Status</th>
            <th>Reference</th>
            <th>Tracking</th>
            <th>Date</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td class="mono" style="font-weight:700;"><?= e(money($r['amount'])) ?></td>
              <td>
                <strong><?= e($r['payment_mode']) ?></strong>
                <?php if (!empty($r['description'])): ?>
                  <div style="font-size:0.78rem;color:var(--text-soft);"><?= e($r['description']) ?></div>
                <?php endif; ?>
              </td>
              <td>
                <span class="badge <?= in_array($r['status'], ['approved','completed'], true) ? 'badge-green' : ($r['status'] === 'pending' ? 'badge-amber' : 'badge-red') ?>">
                  <?= e(ucfirst($r['status'])) ?>
                </span>
              </td>
              <td class="mono" style="font-size:0.82rem;color:var(--text-muted);"><?= e($r['reference_code']) ?></td>
              <td>
                <?php if (!empty($r['tracking_number'])): ?>
                  <a href="<?= e(url('track.php?ref=' . urlencode($r['tracking_number']))) ?>" class="btn btn-outline btn-sm mono">
                    #<?= e($r['tracking_number']) ?>
                  </a>
                <?php else: ?>
                  <span style="color:var(--text-soft);font-size:0.8rem;">—</span>
                <?php endif; ?>
              </td>
              <td style="color:var(--text-muted);font-size:0.84rem;"><?= e(date('M j, Y H:i', strtotime($r['created_at']))) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div style="text-align:center;padding:3.5rem 1.5rem;">
      <div class="banner-balance-icon" style="width:54px;height:54px;border-radius:999px;margin:0 auto 0.9rem;">
        <?= icon('folder', 'w-6 h-6') ?>
      </div>
      <h3 style="margin:0 0 0.35rem;">No <?= e($tab) ?> found</h3>
      <p style="margin:0;color:var(--text-muted);font-size:0.88rem;">Your <?= e($tab) ?> history will appear here</p>
    </div>
  <?php endif; ?>
</div>

<?php render_app_footer('transactions'); ?>
