<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/app_layout.php';
require_once __DIR__ . '/includes/investments_service.php';

$user = require_login();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $botId = (int)($_POST['bot_id'] ?? 0);
    $amount = round((float)($_POST['amount'] ?? 0), 2);

    $stmt = $pdo->prepare('SELECT * FROM trading_bots WHERE id = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$botId]);
    $bot = $stmt->fetch();

    if (!$bot) {
        flash('error', 'AI trading bot not found.');
        redirect('bots.php');
    }

    $res = subscribe_to_investment(
        $pdo,
        (int)$user['id'],
        'bot',
        (int)$bot['id'],
        $bot['name'],
        $amount,
        (float)$bot['min_amount'],
        (float)$bot['max_amount'],
        (float)$bot['daily_roi'],
        (int)$bot['duration_days'],
        true
    );

    if ($res['ok']) {
        $pdo->prepare('UPDATE trading_bots SET active_users_count = active_users_count + 1 WHERE id = ?')->execute([$botId]);
        flash('success', sprintf('%s deployed with %s! Automated daily returns started.', $bot['name'], money($amount)));
        redirect('investments.php');
    }
    flash('error', $res['error'] ?? 'Could not deploy bot.');
    redirect('bots.php');
}

$bots = $pdo->query('SELECT * FROM trading_bots WHERE is_active = 1 ORDER BY id ASC')->fetchAll();

render_app_header($user, 'bots', 'AI Trading Bots', 'Deploy automated quantitative neural bots running 24/7 across spot and perpetual markets');
?>

<div class="grid grid-3">
  <?php foreach ($bots as $b): ?>
    <div class="card card-pad" style="display:flex;flex-direction:column;justify-content:space-between;">
      <div>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.75rem;">
          <span class="badge badge-green"><?= icon('bot', 'w-4 h-4') ?> <?= e($b['strategy']) ?></span>
          <span class="mono" style="font-size:0.8rem;color:var(--text-muted);"><?= number_format((int)$b['active_users_count']) ?> active</span>
        </div>
        <h3 style="margin:0 0 0.4rem;font-size:1.18rem;"><?= e($b['name']) ?></h3>
        <p style="margin:0 0 1rem;color:var(--text-muted);font-size:0.86rem;"><?= e($b['description']) ?></p>

        <div class="grid grid-3" style="gap:0.55rem;background:var(--bg-elevated);border:1px solid var(--border);border-radius:12px;padding:0.8rem;margin-bottom:1rem;">
          <div>
            <div style="font-size:0.7rem;color:var(--text-soft);">DAILY ROI</div>
            <strong class="mono" style="color:var(--accent);"><?= e(pct($b['daily_roi'])) ?></strong>
          </div>
          <div>
            <div style="font-size:0.7rem;color:var(--text-soft);">WIN RATE</div>
            <strong class="mono"><?= e(pct($b['win_rate'])) ?></strong>
          </div>
          <div>
            <div style="font-size:0.7rem;color:var(--text-soft);">CYCLE</div>
            <strong class="mono"><?= (int)$b['duration_days'] ?>d</strong>
          </div>
        </div>
      </div>

      <form method="post" action="<?= e(url('bots.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="bot_id" value="<?= (int)$b['id'] ?>">
        <div class="form-group" style="margin-bottom:0.7rem;">
          <label class="form-label">Bot Capital (<?= e(money($b['min_amount'])) ?> – <?= e(money($b['max_amount'])) ?>)</label>
          <div class="input-prefix-wrap">
            <span class="input-prefix">$</span>
            <input type="number" step="0.01" min="<?= e($b['min_amount']) ?>" max="<?= e($b['max_amount']) ?>" name="amount" value="<?= e($b['min_amount']) ?>" required class="input mono">
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Deploy AI Bot</button>
      </form>
    </div>
  <?php endforeach; ?>
</div>

<?php render_app_footer('bots'); ?>
