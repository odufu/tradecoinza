<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/app_layout.php';

$user = require_login();
$pdo = db();

$stmt = $pdo->prepare('SELECT * FROM profit_logs WHERE user_id = ? ORDER BY id DESC LIMIT 100');
$stmt->execute([(int)$user['id']]);
$logs = $stmt->fetchAll();

$todayStmt = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM profit_logs WHERE user_id = ? AND DATE(credited_at) = CURDATE()');
$todayStmt->execute([(int)$user['id']]);
$todayProfit = (float)$todayStmt->fetchColumn();

$chartStmt = $pdo->prepare(
    'SELECT DATE(credited_at) AS d, SUM(amount) AS total FROM profit_logs WHERE user_id = ? GROUP BY DATE(credited_at) ORDER BY d ASC LIMIT 14'
);
$chartStmt->execute([(int)$user['id']]);
$cRows = $chartStmt->fetchAll();
$cLabels = [];
$cVals = [];
foreach ($cRows as $cr) {
    $cLabels[] = date('M j', strtotime($cr['d']));
    $cVals[] = round((float)$cr['total'], 2);
}

render_app_header($user, 'profits', 'Profit History', 'Transparent daily return payouts credited automatically from your active strategies');
?>

<div class="grid grid-3" style="margin-bottom:1.35rem;">
  <div class="card card-pad">
    <div style="font-size:0.75rem;color:var(--text-soft);font-weight:700;">TODAY'S RETURN</div>
    <div class="mono" style="font-size:1.5rem;font-weight:800;color:var(--accent);margin-top:0.3rem;">+<?= e(money($todayProfit)) ?></div>
  </div>
  <div class="card card-pad">
    <div style="font-size:0.75rem;color:var(--text-soft);font-weight:700;">ALL-TIME PROFIT EARNED</div>
    <div class="mono" style="font-size:1.5rem;font-weight:800;margin-top:0.3rem;"><?= e(money($user['total_profit'])) ?></div>
  </div>
  <div class="card card-pad">
    <div style="font-size:0.75rem;color:var(--text-soft);font-weight:700;">CREDITED PAYOUT CYCLES</div>
    <div class="mono" style="font-size:1.5rem;font-weight:800;margin-top:0.3rem;"><?= count($logs) ?></div>
  </div>
</div>

<?php if ($cVals): ?>
  <div class="card card-pad" style="margin-bottom:1.35rem;">
    <h2 style="margin:0 0 0.85rem;font-size:1.12rem;">Daily Returns Trend</h2>
    <canvas id="profitHistoryChart" data-height="220"></canvas>
  </div>
<?php endif; ?>

<div class="card">
  <div class="card-pad" style="border-bottom:1px solid var(--border);">
    <h2 style="margin:0;font-size:1.12rem;">Daily Return Payout Ledger</h2>
  </div>
  <?php if ($logs): ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Cycle</th>
            <th>Details</th>
            <th>ROI %</th>
            <th>Credited Amount</th>
            <th>Date</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($logs as $l): ?>
            <tr>
              <td class="mono"><span class="badge badge-muted">Day #<?= (int)$l['day_number'] ?></span></td>
              <td><?= e($l['note']) ?></td>
              <td class="mono"><?= e(pct($l['roi_percent'])) ?></td>
              <td class="mono" style="font-weight:800;color:var(--accent);">+<?= e(money($l['amount'])) ?></td>
              <td style="color:var(--text-muted);font-size:0.84rem;"><?= e(date('M j, Y H:i', strtotime($l['credited_at']))) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div class="card-pad" style="text-align:center;padding:3rem 1rem;color:var(--text-muted);">
      No daily returns credited yet. Activate a trading package to start watching daily payouts.
    </div>
  <?php endif; ?>
</div>

<?php if ($cVals): ?>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    renderCoinzaAreaChart('profitHistoryChart', <?= json_encode($cLabels) ?>, <?= json_encode($cVals) ?>, '$');
  });
</script>
<?php endif; ?>

<?php render_app_footer('profits'); ?>
