<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin_layout.php';

$admin = require_admin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'run_accrual') {
        $count = accrue_daily_returns($pdo, null, 0);
        flash('success', "24h accrual check completed: {$count} due daily payout(s) credited.");
    } elseif ($action === 'simulate_day') {
        $count = accrue_daily_returns($pdo, null, 1);
        flash('success', "Simulated +1 day payout cycle across active positions: {$count} daily payout(s) credited!");
    }
    redirect('admin/index.php');
}

$totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
$pendingKyc = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE kyc_status = 'pending'")->fetchColumn();
$totalBalances = (float)$pdo->query("SELECT COALESCE(SUM(balance),0) FROM users WHERE role = 'user'")->fetchColumn();
$activeStaked = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM user_investments WHERE status = 'active'")->fetchColumn();
$totalProfits = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM profit_logs")->fetchColumn();
$pendDepCount = (int)$pdo->query("SELECT COUNT(*) FROM deposits WHERE status = 'pending'")->fetchColumn();
$pendDepSum = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM deposits WHERE status = 'pending'")->fetchColumn();
$pendWdCount = (int)$pdo->query("SELECT COUNT(*) FROM withdrawals WHERE status = 'pending'")->fetchColumn();
$pendWdSum = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM withdrawals WHERE status = 'pending'")->fetchColumn();

$recentInvestments = $pdo->query(
    'SELECT ui.*, u.full_name, u.username FROM user_investments ui JOIN users u ON u.id = ui.user_id ORDER BY ui.id DESC LIMIT 8'
)->fetchAll();

$recentProfits = $pdo->query(
    'SELECT pl.*, u.username FROM profit_logs pl JOIN users u ON u.id = pl.user_id ORDER BY pl.id DESC LIMIT 8'
)->fetchAll();

// Chart series for platform profit payouts
$chartRows = $pdo->query(
    'SELECT DATE(credited_at) AS d, SUM(amount) AS total FROM profit_logs GROUP BY DATE(credited_at) ORDER BY d ASC LIMIT 14'
)->fetchAll();
$cLabels = [];
$cVals = [];
foreach ($chartRows as $cr) {
    $cLabels[] = date('M j', strtotime($cr['d']));
    $cVals[] = round((float)$cr['total'], 2);
}

render_admin_header($admin, 'overview', 'Admin Control Center', 'Monitor users, active investments, daily returns, deposits, and landing assets');
?>

<div class="grid grid-4" style="margin-bottom:1.35rem;">
  <div class="card card-pad">
    <div style="font-size:0.74rem;color:var(--text-soft);font-weight:700;">REGISTERED TRADERS</div>
    <div class="mono" style="font-size:1.55rem;font-weight:800;margin-top:0.35rem;"><?= $totalUsers ?></div>
    <div style="margin-top:0.45rem;">
      <a href="<?= e(url('admin/users.php?kyc=pending')) ?>" class="badge <?= $pendingKyc > 0 ? 'badge-amber' : 'badge-green' ?>">
        <?= $pendingKyc ?> pending KYC
      </a>
    </div>
  </div>
  <div class="card card-pad">
    <div style="font-size:0.74rem;color:var(--text-soft);font-weight:700;">USER BALANCES / STAKED</div>
    <div class="mono" style="font-size:1.38rem;font-weight:800;margin-top:0.35rem;"><?= e(money($totalBalances)) ?></div>
    <div style="margin-top:0.45rem;font-size:0.82rem;color:var(--accent);font-weight:700;"><?= e(money($activeStaked)) ?> active staked</div>
  </div>
  <div class="card card-pad">
    <div style="font-size:0.74rem;color:var(--text-soft);font-weight:700;">PENDING DEPOSITS</div>
    <div class="mono" style="font-size:1.55rem;font-weight:800;color:var(--warning);margin-top:0.35rem;"><?= e(money($pendDepSum)) ?></div>
    <div style="margin-top:0.45rem;"><a href="<?= e(url('admin/investments.php?tab=transfers')) ?>" style="font-size:0.82rem;color:var(--accent);font-weight:700;"><?= $pendDepCount ?> awaiting approval →</a></div>
  </div>
  <div class="card card-pad">
    <div style="font-size:0.74rem;color:var(--text-soft);font-weight:700;">PENDING WITHDRAWALS</div>
    <div class="mono" style="font-size:1.55rem;font-weight:800;margin-top:0.35rem;"><?= e(money($pendWdSum)) ?></div>
    <div style="margin-top:0.45rem;display:flex;gap:0.5rem;flex-wrap:wrap;align-items:center;">
      <a href="<?= e(url('admin/investments.php?tab=transfers')) ?>" style="font-size:0.82rem;color:var(--accent);font-weight:700;"><?= $pendWdCount ?> awaiting review →</a>
      <a href="<?= e(url('admin/chat.php')) ?>" class="badge badge-blue">Incoming Messages</a>
    </div>
  </div>
</div>

<!-- Daily Returns Payout Engine Controls -->
<div class="card card-pad" style="margin-bottom:1.35rem;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:1rem;">
  <div>
    <h2 style="margin:0;font-size:1.15rem;">Daily Returns Engine Control</h2>
    <p style="margin:0.25rem 0 0;color:var(--text-muted);font-size:0.86rem;">
      Total distributed to date: <strong class="mono" style="color:var(--accent);"><?= e(money($totalProfits)) ?></strong>.
      Automatic 24h payouts accrue on load; use simulation to test daily returns immediately.
    </p>
  </div>
  <div style="display:flex;gap:0.65rem;flex-wrap:wrap;">
    <form method="post" action="<?= e(url('admin/index.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="run_accrual">
      <button type="submit" class="btn btn-outline btn-sm">Run 24h Accrual Check</button>
    </form>
    <form method="post" action="<?= e(url('admin/index.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="simulate_day">
      <button type="submit" class="btn btn-primary btn-sm"><?= icon('zap', 'w-4 h-4') ?> Credit +1 Day Returns Now</button>
    </form>
  </div>
</div>

<?php if ($cVals): ?>
  <div class="card card-pad" style="margin-bottom:1.35rem;">
    <h3 style="margin:0 0 0.85rem;">Daily Returns Distributed (Platform-Wide)</h3>
    <canvas id="adminPayoutChart" data-height="220"></canvas>
  </div>
<?php endif; ?>

<div class="grid grid-2">
  <div class="card">
    <div class="card-pad" style="border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;">
      <h3 style="margin:0;font-size:1.05rem;">Recent User Investments</h3>
      <a href="<?= e(url('admin/investments.php')) ?>" class="btn btn-ghost btn-sm">Manage All</a>
    </div>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>User</th><th>Plan</th><th>Amount</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($recentInvestments as $ri): ?>
            <tr>
              <td><strong>@<?= e($ri['username']) ?></strong></td>
              <td><?= e($ri['plan_name']) ?></td>
              <td class="mono"><?= e(money($ri['amount'])) ?></td>
              <td><span class="badge <?= $ri['status'] === 'active' ? 'badge-green' : 'badge-blue' ?>"><?= e(ucfirst($ri['status'])) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-pad" style="border-bottom:1px solid var(--border);">
      <h3 style="margin:0;font-size:1.05rem;">Latest Daily Return Payouts</h3>
    </div>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>User</th><th>Day</th><th>Amount</th><th>Date</th></tr></thead>
        <tbody>
          <?php foreach ($recentProfits as $rp): ?>
            <tr>
              <td><strong>@<?= e($rp['username']) ?></strong></td>
              <td class="mono">Day #<?= (int)$rp['day_number'] ?></td>
              <td class="mono" style="color:var(--accent);font-weight:700;">+<?= e(money($rp['amount'])) ?></td>
              <td style="color:var(--text-muted);font-size:0.82rem;"><?= e(date('M j, H:i', strtotime($rp['credited_at']))) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php if ($cVals): ?>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    renderCoinzaAreaChart('adminPayoutChart', <?= json_encode($cLabels) ?>, <?= json_encode($cVals) ?>, '$');
  });
</script>
<?php endif; ?>

<?php render_admin_footer(); ?>
