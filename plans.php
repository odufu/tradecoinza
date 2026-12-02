<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/app_layout.php';
require_once __DIR__ . '/includes/investments_service.php';

$user = require_login();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $pkgId = (int)($_POST['package_id'] ?? 0);
    $amount = round((float)($_POST['amount'] ?? 0), 2);

    $stmt = $pdo->prepare('SELECT * FROM packages WHERE id = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$pkgId]);
    $pkg = $stmt->fetch();

    if (!$pkg) {
        flash('error', 'Selected trading package is unavailable.');
        redirect('plans.php');
    }

    $res = subscribe_to_investment(
        $pdo,
        (int)$user['id'],
        'package',
        (int)$pkg['id'],
        $pkg['name'],
        $amount,
        (float)$pkg['min_amount'],
        (float)$pkg['max_amount'],
        (float)$pkg['daily_roi'],
        (int)$pkg['duration_days'],
        (int)$pkg['return_capital'] === 1
    );

    if ($res['ok']) {
        flash('success', sprintf('Successfully activated %s with %s! Daily returns accrue every 24h.', $pkg['name'], money($amount)));
        redirect('investments.php');
    }
    flash('error', $res['error'] ?? 'Could not activate package.');
    redirect('plans.php');
}

$packages = $pdo->query('SELECT * FROM packages WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
$preselect = (string)($_GET['select'] ?? '');

render_app_header($user, 'plans', 'Investment Plans', 'Select a trading package and watch daily returns compound automatically');
?>

<div class="grid grid-2" style="margin-bottom:1.35rem;">
  <?php foreach ($packages as $pkg):
    $feats = json_decode((string)$pkg['features_json'], true) ?: [];
    $totalPct = (float)$pkg['daily_roi'] * (int)$pkg['duration_days'];
    $isPre = ($preselect === $pkg['slug']);
  ?>
    <div class="card card-pad" style="<?= ($pkg['is_featured'] || $isPre) ? 'border:2px solid var(--accent);box-shadow:var(--shadow-lg);' : '' ?>">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.75rem;">
        <span class="badge <?= $pkg['is_featured'] ? 'badge-green' : 'badge-muted' ?>"><?= e($pkg['badge'] ?: 'Package') ?></span>
        <span class="badge badge-blue"><?= e($pkg['risk_level']) ?> Risk</span>
      </div>

      <h2 style="margin:0 0 0.35rem;font-size:1.3rem;"><?= e($pkg['name']) ?></h2>
      <p style="margin:0 0 1rem;color:var(--text-muted);font-size:0.88rem;"><?= e($pkg['description']) ?></p>

      <div class="grid grid-3" style="gap:0.7rem;background:var(--bg-elevated);border:1px solid var(--border);border-radius:14px;padding:0.9rem;margin-bottom:1rem;">
        <div>
          <div style="font-size:0.72rem;color:var(--text-soft);">DAILY ROI</div>
          <div class="mono" style="font-size:1.25rem;font-weight:800;color:var(--accent);"><?= e(pct($pkg['daily_roi'])) ?></div>
        </div>
        <div>
          <div style="font-size:0.72rem;color:var(--text-soft);">DURATION</div>
          <div class="mono" style="font-size:1.25rem;font-weight:800;"><?= (int)$pkg['duration_days'] ?> Days</div>
        </div>
        <div>
          <div style="font-size:0.72rem;color:var(--text-soft);">TOTAL RETURN</div>
          <div class="mono" style="font-size:1.25rem;font-weight:800;"><?= e(pct($totalPct)) ?></div>
        </div>
      </div>

      <ul style="list-style:none;padding:0;margin:0 0 1.15rem;display:flex;flex-direction:column;gap:0.45rem;font-size:0.85rem;color:var(--text-muted);">
        <?php foreach ($feats as $f): ?>
          <li style="display:flex;align-items:center;gap:0.5rem;">
            <span style="color:var(--accent);"><?= icon('check-circle', 'w-4 h-4') ?></span>
            <span><?= e($f) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>

      <form method="post" action="<?= e(url('plans.php')) ?>" style="border-top:1px solid var(--border);padding-top:1rem;">
        <?= csrf_field() ?>
        <input type="hidden" name="package_id" value="<?= (int)$pkg['id'] ?>">
        <div class="form-group" style="margin-bottom:0.75rem;">
          <label class="form-label">
            Stake Amount (<?= e(money($pkg['min_amount'])) ?> – <?= e(money($pkg['max_amount'])) ?>)
          </label>
          <div class="input-prefix-wrap">
            <span class="input-prefix">$</span>
            <input type="number" step="0.01" name="amount" min="<?= e($pkg['min_amount']) ?>" max="<?= e($pkg['max_amount']) ?>"
                   value="<?= e($pkg['min_amount']) ?>" required class="input mono pkg-amount-input"
                   data-roi="<?= e($pkg['daily_roi']) ?>" data-days="<?= (int)$pkg['duration_days'] ?>">
          </div>
          <div style="margin-top:0.4rem;font-size:0.8rem;color:var(--text-muted);" class="pkg-est-preview">
            Est. Daily: <strong class="mono" style="color:var(--accent);">+<?= e(money((float)$pkg['min_amount'] * (float)$pkg['daily_roi'] / 100)) ?></strong>
            · Total Profit: <strong class="mono"><?= e(money((float)$pkg['min_amount'] * $totalPct / 100)) ?></strong>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-block" style="margin-bottom:0.5rem;">
          <?= icon('zap', 'w-4 h-4') ?>
          Activate <?= e($pkg['name']) ?> from Balance
        </button>
        <a href="<?= e(url('fund.php?package=' . urlencode($pkg['slug']) . '&amount=' . urlencode((string)$pkg['min_amount']))) ?>" class="btn btn-outline btn-sm btn-block">
          <?= icon('deposit', 'w-4 h-4') ?>
          Fund &amp; Upload Payment Proof for This Package
        </a>
      </form>
    </div>
  <?php endforeach; ?>
</div>

<script>
  document.querySelectorAll('.pkg-amount-input').forEach(function (inp) {
    inp.addEventListener('input', function () {
      const amt = parseFloat(inp.value) || 0;
      const roi = parseFloat(inp.dataset.roi) || 0;
      const days = parseInt(inp.dataset.days, 10) || 1;
      const daily = (amt * roi / 100).toFixed(2);
      const total = (amt * roi * days / 100).toFixed(2);
      const preview = inp.closest('.form-group').querySelector('.pkg-est-preview');
      if (preview) {
        preview.innerHTML = 'Est. Daily: <strong class="mono" style="color:var(--accent);">+$' + daily + '</strong> · Total Profit: <strong class="mono">$' + total + '</strong>';
      }
    });
  });
</script>

<?php render_app_footer('plans'); ?>
