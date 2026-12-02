<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/app_layout.php';

$user = require_login();
$pdo = db();

// Summary metrics
$activeStmt = $pdo->prepare("SELECT * FROM user_investments WHERE user_id = ? AND status = 'active' ORDER BY id DESC");
$activeStmt->execute([(int)$user['id']]);
$activeInvestments = $activeStmt->fetchAll();

$activeCapital = 0.0;
$dailyYieldProjection = 0.0;
foreach ($activeInvestments as $inv) {
    $activeCapital += (float)$inv['amount'];
    $dailyYieldProjection += round((float)$inv['amount'] * (float)$inv['daily_roi'] / 100, 2);
}

$holdingsStmt = $pdo->prepare(
    'SELECT COALESCE(SUM(h.shares * a.price), 0) FROM user_holdings h JOIN market_assets a ON a.id = h.asset_id WHERE h.user_id = ?'
);
$holdingsStmt->execute([(int)$user['id']]);
$stockPortfolioValue = (float)$holdingsStmt->fetchColumn();

$netWorth = (float)$user['balance'] + $activeCapital + $stockPortfolioValue;

// 7-day profit series
$profStmt = $pdo->prepare(
    'SELECT DATE(credited_at) AS day_date, SUM(amount) AS total_day FROM profit_logs WHERE user_id = ? GROUP BY DATE(credited_at) ORDER BY day_date ASC LIMIT 14'
);
$profStmt->execute([(int)$user['id']]);
$profRows = $profStmt->fetchAll();

$chartLabels = [];
$chartValues = [];
$running = max(100, (float)$user['balance']);
if ($profRows) {
    foreach ($profRows as $r) {
        $chartLabels[] = date('M j', strtotime($r['day_date']));
        $running += (float)$r['total_day'];
        $chartValues[] = round($running, 2);
    }
} else {
    for ($i = 6; $i >= 0; $i--) {
        $chartLabels[] = date('M j', strtotime("-{$i} days"));
        $chartValues[] = round($netWorth, 2);
    }
}

$recentTxStmt = $pdo->prepare('SELECT * FROM transactions WHERE user_id = ? ORDER BY id DESC LIMIT 6');
$recentTxStmt->execute([(int)$user['id']]);
$recentTx = $recentTxStmt->fetchAll();

render_app_header($user, 'dashboard', 'Portfolio Dashboard', 'Monitor your balance, active trading packages, and daily return accruals');
?>

<div class="grid grid-4" style="margin-bottom:1.35rem;">
  <div class="card card-pad">
    <div style="font-size:0.76rem;color:var(--text-soft);font-weight:700;">TOTAL NET WORTH</div>
    <div class="mono" style="font-size:1.55rem;font-weight:800;margin-top:0.35rem;"><?= e(money($netWorth)) ?></div>
    <div style="margin-top:0.5rem;"><span class="badge badge-green">Available + Active + Stocks</span></div>
  </div>
  <div class="card card-pad">
    <div style="font-size:0.76rem;color:var(--text-soft);font-weight:700;">ACTIVE STAKED CAPITAL</div>
    <div class="mono" style="font-size:1.55rem;font-weight:800;margin-top:0.35rem;"><?= e(money($activeCapital)) ?></div>
    <div style="margin-top:0.5rem;font-size:0.82rem;color:var(--text-muted);"><?= count($activeInvestments) ?> active positions</div>
  </div>
  <div class="card card-pad">
    <div style="font-size:0.76rem;color:var(--text-soft);font-weight:700;">EST. DAILY RETURN</div>
    <div class="mono" style="font-size:1.55rem;font-weight:800;color:var(--accent);margin-top:0.35rem;">+<?= e(money($dailyYieldProjection)) ?></div>
    <div style="margin-top:0.5rem;font-size:0.82rem;color:var(--text-muted);">Accrues every 24h cycle</div>
  </div>
  <div class="card card-pad">
    <div style="font-size:0.76rem;color:var(--text-soft);font-weight:700;">ALL-TIME PROFIT EARNED</div>
    <div class="mono" style="font-size:1.55rem;font-weight:800;margin-top:0.35rem;"><?= e(money($user['total_profit'])) ?></div>
    <div style="margin-top:0.5rem;"><a href="<?= e(url('profits.php')) ?>" style="font-size:0.82rem;color:var(--accent);font-weight:700;">View profit ledger →</a></div>
  </div>
</div>

<div class="grid grid-split-main" style="gap:1.2rem;margin-bottom:1.35rem;">
  <div class="card card-pad">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;">
      <div>
        <h2 style="margin:0;font-size:1.15rem;">Portfolio &amp; Daily Return Growth</h2>
        <p style="margin:0.2rem 0 0;color:var(--text-muted);font-size:0.84rem;">Cumulative value trajectory across active trading cycles</p>
      </div>
      <a href="<?= e(url('plans.php')) ?>" class="btn btn-primary btn-sm">Add Package</a>
    </div>
    <canvas id="userGrowthChart" data-height="245"></canvas>
  </div>

  <div class="card card-pad" style="display:flex;flex-direction:column;justify-content:space-between;">
    <div>
      <h3 style="margin:0 0 0.85rem;font-size:1.1rem;">Quick Actions</h3>
      <div style="display:flex;flex-direction:column;gap:0.65rem;">
        <a href="<?= e(url('fund.php')) ?>" class="btn btn-primary btn-block" style="justify-content:space-between;">
          <span>Fund Account (USDT / ETH / BTC)</span>
          <?= icon('deposit', 'w-4 h-4') ?>
        </a>
        <a href="<?= e(url('plans.php')) ?>" class="btn btn-outline btn-block" style="justify-content:space-between;">
          <span>Select Trading Package</span>
          <?= icon('plans', 'w-4 h-4') ?>
        </a>
        <a href="<?= e(url('bots.php')) ?>" class="btn btn-outline btn-block" style="justify-content:space-between;">
          <span>Deploy AI Trading Bot</span>
          <?= icon('bot', 'w-4 h-4') ?>
        </a>
        <a href="<?= e(url('stocks.php')) ?>" class="btn btn-outline btn-block" style="justify-content:space-between;">
          <span>Purchase Global Stocks</span>
          <?= icon('stocks', 'w-4 h-4') ?>
        </a>
        <a href="<?= e(url('withdraw.php')) ?>" class="btn btn-outline btn-block" style="justify-content:space-between;">
          <span>Withdraw Funds</span>
          <?= icon('withdraw', 'w-4 h-4') ?>
        </a>
      </div>
    </div>

    <div style="margin-top:1rem;padding:0.85rem;border-radius:12px;background:var(--bg-elevated);border:1px solid var(--border);font-size:0.82rem;">
      <div style="color:var(--text-soft);font-weight:700;">STOCK HOLDINGS VALUE</div>
      <div class="mono" style="font-size:1.15rem;font-weight:800;margin-top:0.2rem;"><?= e(money($stockPortfolioValue)) ?></div>
    </div>
  </div>
</div>

<!-- Active Investments Watching Daily Returns -->
<div class="card" style="margin-bottom:1.35rem;">
  <div class="card-pad" style="border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.75rem;">
    <div>
      <h2 style="margin:0;font-size:1.15rem;">Active Positions &amp; Daily Return Watcher</h2>
      <p style="margin:0.2rem 0 0;color:var(--text-muted);font-size:0.84rem;">Live daily payout progress and next 24h cycle countdown</p>
    </div>
    <a href="<?= e(url('investments.php')) ?>" class="btn btn-outline btn-sm">All Investments</a>
  </div>
  <?php if ($activeInvestments): ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Strategy / Package</th>
            <th>Capital</th>
            <th>Daily ROI</th>
            <th>Progress</th>
            <th>Earned So Far</th>
            <th>Next Payout</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($activeInvestments as $inv):
            $daily = round((float)$inv['amount'] * (float)$inv['daily_roi'] / 100, 2);
            $progressPct = min(100, (int)round(((int)$inv['days_credited'] / max(1, (int)$inv['duration_days'])) * 100));
            $nextTs = strtotime($inv['last_payout_at']) + 86400;
          ?>
            <tr>
              <td>
                <strong><?= e($inv['plan_name']) ?></strong>
                <div style="font-size:0.76rem;color:var(--text-soft);"><?= e(strtoupper(str_replace('_', ' ', $inv['investment_type']))) ?></div>
              </td>
              <td class="mono" style="font-weight:700;"><?= e(money($inv['amount'])) ?></td>
              <td>
                <span class="badge badge-green mono"><?= e(pct($inv['daily_roi'])) ?> (+<?= e(money($daily)) ?>/d)</span>
              </td>
              <td style="min-width:155px;">
                <div style="display:flex;justify-content:space-between;font-size:0.78rem;margin-bottom:0.25rem;">
                  <span>Day <?= (int)$inv['days_credited'] ?> / <?= (int)$inv['duration_days'] ?></span>
                  <span class="mono"><?= $progressPct ?>%</span>
                </div>
                <div style="height:7px;background:var(--bg-subtle);border-radius:999px;overflow:hidden;">
                  <div style="height:100%;width:<?= $progressPct ?>%;background:var(--cta-grad);border-radius:999px;"></div>
                </div>
              </td>
              <td class="mono" style="font-weight:800;color:var(--accent);">+<?= e(money($inv['earned_amount'])) ?></td>
              <td class="mono" style="font-size:0.84rem;" data-next-payout="<?= (int)$nextTs ?>">Calculating...</td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div class="card-pad" style="text-align:center;padding:2.4rem 1rem;">
      <p style="margin:0 0 0.9rem;color:var(--text-muted);">You have no active trading packages yet.</p>
      <a href="<?= e(url('plans.php')) ?>" class="btn btn-primary">Select a Trading Package</a>
    </div>
  <?php endif; ?>
</div>

<!-- Recent Activity -->
<div class="card">
  <div class="card-pad" style="border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;">
    <h2 style="margin:0;font-size:1.15rem;">Recent Transactions</h2>
    <a href="<?= e(url('transactions.php')) ?>" class="btn btn-ghost btn-sm">View All</a>
  </div>
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th>Category</th>
          <th>Amount</th>
          <th>Payment / Strategy</th>
          <th>Status</th>
          <th>Date</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($recentTx): foreach ($recentTx as $tx): ?>
          <tr>
            <td><span class="badge badge-muted"><?= e(ucfirst(str_replace('_', ' ', $tx['category']))) ?></span></td>
            <td class="mono" style="font-weight:700;"><?= e(money($tx['amount'])) ?></td>
            <td><?= e($tx['payment_mode']) ?></td>
            <td>
              <span class="badge <?= in_array($tx['status'], ['approved','completed'], true) ? 'badge-green' : ($tx['status'] === 'pending' ? 'badge-amber' : 'badge-red') ?>">
                <?= e(ucfirst($tx['status'])) ?>
              </span>
            </td>
            <td style="color:var(--text-muted);font-size:0.84rem;"><?= e(date('M j, Y H:i', strtotime($tx['created_at']))) ?></td>
          </tr>
        <?php endforeach; else: ?>
          <tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:2rem;">No transactions recorded yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    renderCoinzaAreaChart('userGrowthChart', <?= json_encode($chartLabels) ?>, <?= json_encode($chartValues) ?>, '$');
  });
</script>

<?php render_app_footer('dashboard'); ?>
