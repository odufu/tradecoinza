<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/app_layout.php';

$user = require_login();
$pdo = db();

$filter = (string)($_GET['status'] ?? 'all');
$sql = 'SELECT * FROM user_investments WHERE user_id = ?';
$params = [(int)$user['id']];
if (in_array($filter, ['active', 'completed', 'paused'], true)) {
    $sql .= ' AND status = ?';
    $params[] = $filter;
}
$sql .= ' ORDER BY id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$investments = $stmt->fetchAll();

render_app_header($user, 'investments', 'My Investments', 'Track every active package, AI bot, copy-trade, and daily payout countdown');
?>

<div class="card">
  <div class="tabs">
    <a href="<?= e(url('investments.php?status=all')) ?>" class="tab-btn <?= $filter === 'all' ? 'active' : '' ?>">All Positions</a>
    <a href="<?= e(url('investments.php?status=active')) ?>" class="tab-btn <?= $filter === 'active' ? 'active' : '' ?>">Active</a>
    <a href="<?= e(url('investments.php?status=completed')) ?>" class="tab-btn <?= $filter === 'completed' ? 'active' : '' ?>">Completed</a>
  </div>

  <?php if ($investments): ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Plan / Strategy</th>
            <th>Invested</th>
            <th>Daily Return</th>
            <th>Days Credited</th>
            <th>Earned Profit</th>
            <th>Status</th>
            <th>Next Cycle</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($investments as $inv):
            $daily = round((float)$inv['amount'] * (float)$inv['daily_roi'] / 100, 2);
            $nextTs = strtotime($inv['last_payout_at']) + 86400;
          ?>
            <tr>
              <td>
                <strong><?= e($inv['plan_name']) ?></strong>
                <div style="font-size:0.76rem;color:var(--text-soft);"><?= e(strtoupper(str_replace('_', ' ', $inv['investment_type']))) ?> · Started <?= e(date('M j', strtotime($inv['started_at']))) ?></div>
              </td>
              <td class="mono" style="font-weight:700;"><?= e(money($inv['amount'])) ?></td>
              <td class="mono" style="color:var(--accent);font-weight:700;">+<?= e(money($daily)) ?> (<?= e(pct($inv['daily_roi'])) ?>)</td>
              <td class="mono"><?= (int)$inv['days_credited'] ?> / <?= (int)$inv['duration_days'] ?></td>
              <td class="mono" style="font-weight:800;color:var(--accent);">+<?= e(money($inv['earned_amount'])) ?></td>
              <td>
                <span class="badge <?= $inv['status'] === 'active' ? 'badge-green' : ($inv['status'] === 'completed' ? 'badge-blue' : 'badge-amber') ?>">
                  <?= e(ucfirst($inv['status'])) ?>
                </span>
              </td>
              <td class="mono" style="font-size:0.84rem;" <?= $inv['status'] === 'active' ? 'data-next-payout="' . (int)$nextTs . '"' : '' ?>>
                <?= $inv['status'] === 'active' ? 'Calculating...' : 'Matured' ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div style="text-align:center;padding:3rem 1.5rem;">
      <p style="margin:0 0 1rem;color:var(--text-muted);">No investments found in this filter.</p>
      <a href="<?= e(url('plans.php')) ?>" class="btn btn-primary">Explore Trading Packages</a>
    </div>
  <?php endif; ?>
</div>

<?php render_app_footer('investments'); ?>
