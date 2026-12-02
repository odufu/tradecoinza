<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/app_layout.php';
require_once __DIR__ . '/includes/investments_service.php';

$user = require_login();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $traderId = (int)($_POST['trader_id'] ?? 0);
    $amount = round((float)($_POST['amount'] ?? 0), 2);

    $stmt = $pdo->prepare('SELECT * FROM copy_traders WHERE id = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$traderId]);
    $trader = $stmt->fetch();

    if (!$trader) {
        flash('error', 'Master trader not available.');
        redirect('copy-trading.php');
    }

    $res = subscribe_to_investment(
        $pdo,
        (int)$user['id'],
        'copy_trade',
        (int)$trader['id'],
        'Copy: ' . $trader['name'] . ' (' . $trader['handle'] . ')',
        $amount,
        (float)$trader['min_amount'],
        500000.00,
        (float)$trader['daily_roi'],
        (int)$trader['duration_days'],
        true
    );

    if ($res['ok']) {
        $pdo->prepare('UPDATE copy_traders SET followers_count = followers_count + 1 WHERE id = ?')->execute([$traderId]);
        flash('success', sprintf('Now copying %s with %s!', $trader['name'], money($amount)));
        redirect('investments.php');
    }
    flash('error', $res['error'] ?? 'Could not start copy trade.');
    redirect('copy-trading.php');
}

$traders = $pdo->query('SELECT * FROM copy_traders WHERE is_active = 1 ORDER BY win_rate DESC')->fetchAll();

render_app_header($user, 'copy-trading', 'Copy Trading', 'Mirror verified master traders automatically and earn daily proportional returns');
?>

<div class="grid grid-3">
  <?php foreach ($traders as $t): ?>
    <div class="card card-pad" style="display:flex;flex-direction:column;justify-content:space-between;">
      <div>
        <div style="display:flex;align-items:center;gap:0.85rem;margin-bottom:1rem;">
          <div class="avatar-circle" style="margin:0;"><?= e(initials($t['name'])) ?></div>
          <div>
            <h3 style="margin:0;font-size:1.08rem;"><?= e($t['name']) ?></h3>
            <div style="font-size:0.82rem;color:var(--accent);font-weight:600;"><?= e($t['handle']) ?></div>
          </div>
        </div>

        <div style="margin-bottom:1rem;">
          <span class="badge badge-blue"><?= e($t['specialty']) ?></span>
          <span class="badge badge-muted">Risk <?= (int)$t['risk_score'] ?>/5</span>
        </div>

        <div class="grid grid-3" style="gap:0.55rem;background:var(--bg-elevated);border:1px solid var(--border);border-radius:12px;padding:0.8rem;margin-bottom:1rem;">
          <div>
            <div style="font-size:0.7rem;color:var(--text-soft);">WIN RATE</div>
            <strong class="mono" style="color:var(--accent);"><?= e(pct($t['win_rate'])) ?></strong>
          </div>
          <div>
            <div style="font-size:0.7rem;color:var(--text-soft);">DAILY ROI</div>
            <strong class="mono"><?= e(pct($t['daily_roi'])) ?></strong>
          </div>
          <div>
            <div style="font-size:0.7rem;color:var(--text-soft);">FOLLOWERS</div>
            <strong class="mono"><?= number_format((int)$t['followers_count']) ?></strong>
          </div>
        </div>
      </div>

      <form method="post" action="<?= e(url('copy-trading.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="trader_id" value="<?= (int)$t['id'] ?>">
        <div class="form-group" style="margin-bottom:0.7rem;">
          <label class="form-label">Allocation (Min <?= e(money($t['min_amount'])) ?> · <?= (int)$t['duration_days'] ?>d)</label>
          <div class="input-prefix-wrap">
            <span class="input-prefix">$</span>
            <input type="number" step="0.01" min="<?= e($t['min_amount']) ?>" name="amount" value="<?= e($t['min_amount']) ?>" required class="input mono">
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Copy <?= e($t['name']) ?></button>
      </form>
    </div>
  <?php endforeach; ?>
</div>

<?php render_app_footer('copy-trading'); ?>
