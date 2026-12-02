<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin_layout.php';

$admin = require_admin();
$pdo = db();
$tab = (string)($_GET['tab'] ?? 'positions');
if (!in_array($tab, ['positions', 'packages', 'transfers', 'assets'], true)) {
    $tab = 'positions';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'inv_status') {
        $invId = (int)($_POST['investment_id'] ?? 0);
        $nextStatus = in_array($_POST['status'] ?? '', ['active', 'paused', 'completed', 'cancelled'], true) ? $_POST['status'] : 'active';
        $pdo->prepare('UPDATE user_investments SET status = ? WHERE id = ?')->execute([$nextStatus, $invId]);
        flash('success', "Investment #{$invId} updated to {$nextStatus}.");
        redirect('admin/investments.php?tab=positions');
    } elseif ($action === 'inv_credit_day') {
        $invId = (int)($_POST['investment_id'] ?? 0);
        $invStmt = $pdo->prepare('SELECT user_id FROM user_investments WHERE id = ?');
        $invStmt->execute([$invId]);
        $uid = (int)$invStmt->fetchColumn();
        if ($uid) {
            $cnt = accrue_daily_returns($pdo, $uid, 1);
            flash('success', "Credited {$cnt} daily cycle(s) for user #{$uid}.");
        }
        redirect('admin/investments.php?tab=positions');
    } elseif ($action === 'save_package') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim((string)($_POST['name'] ?? ''));
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $name) ?: 'package');
        $badge = trim((string)($_POST['badge'] ?? 'Active'));
        $desc = trim((string)($_POST['description'] ?? ''));
        $minAmt = (float)($_POST['min_amount'] ?? 100);
        $maxAmt = (float)($_POST['max_amount'] ?? 10000);
        $dailyRoi = (float)($_POST['daily_roi'] ?? 2.0);
        $duration = max(1, (int)($_POST['duration_days'] ?? 14));
        $risk = in_array($_POST['risk_level'] ?? '', ['Low', 'Moderate', 'High'], true) ? $_POST['risk_level'] : 'Moderate';
        $featured = !empty($_POST['is_featured']) ? 1 : 0;
        $active = !empty($_POST['is_active']) ? 1 : 0;
        $featuresLines = array_values(array_filter(array_map('trim', explode("\n", (string)($_POST['features_text'] ?? '')))));
        $featuresJson = json_encode($featuresLines ?: ['Automated daily return payouts', 'Principal returned at maturity']);

        if ($id > 0) {
            $pdo->prepare(
                'UPDATE packages SET name=?, badge=?, description=?, min_amount=?, max_amount=?, daily_roi=?, duration_days=?, risk_level=?, features_json=?, is_featured=?, is_active=? WHERE id=?'
            )->execute([$name, $badge, $desc, $minAmt, $maxAmt, $dailyRoi, $duration, $risk, $featuresJson, $featured, $active, $id]);
            flash('success', "Package '{$name}' updated.");
        } else {
            $pdo->prepare(
                'INSERT INTO packages (name, slug, badge, description, min_amount, max_amount, daily_roi, duration_days, risk_level, features_json, is_featured, is_active, sort_order)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 10)'
            )->execute([$name, $slug . '-' . random_int(10, 99), $badge, $desc, $minAmt, $maxAmt, $dailyRoi, $duration, $risk, $featuresJson, $featured, $active]);
            flash('success', "Created new trading package '{$name}'.");
        }
        redirect('admin/investments.php?tab=packages');
    } elseif ($action === 'delete_package') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM packages WHERE id = ?')->execute([$id]);
        flash('success', 'Package deleted.');
        redirect('admin/investments.php?tab=packages');
    } elseif ($action === 'deposit_step') {
        $depId = (int)($_POST['deposit_id'] ?? 0);
        $step = max(1, min(3, (int)($_POST['tracking_step'] ?? 3)));
        $pdo->prepare("UPDATE deposits SET tracking_step = ? WHERE id = ? AND status = 'pending'")->execute([$step, $depId]);
        flash('success', "Deposit #{$depId} tracking updated to Step {$step}.");
        redirect('admin/investments.php?tab=transfers');
    } elseif ($action === 'deposit_decision') {
        $depId = (int)($_POST['deposit_id'] ?? 0);
        $decision = $_POST['decision'] === 'approved' ? 'approved' : 'rejected';

        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare('SELECT * FROM deposits WHERE id = ? FOR UPDATE');
            $lock->execute([$depId]);
            $dep = $lock->fetch();

            if ($dep && $dep['status'] === 'pending') {
                $finalStep = ($decision === 'approved') ? 4 : (int)$dep['tracking_step'];
                $pdo->prepare('UPDATE deposits SET status = ?, tracking_step = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?')
                    ->execute([$decision, $finalStep, (int)$admin['id'], $depId]);
                $pdo->prepare('UPDATE transactions SET status = ? WHERE reference_code = ? AND user_id = ?')
                    ->execute([$decision, $dep['tx_reference'], (int)$dep['user_id']]);

                if ($decision === 'approved') {
                    $pdo->prepare('UPDATE users SET balance = balance + ?, total_deposited = total_deposited + ? WHERE id = ?')
                        ->execute([(float)$dep['amount'], (float)$dep['amount'], (int)$dep['user_id']]);
                }
                $pdo->commit();
                flash('success', "Deposit #{$depId} marked {$decision} and user balance updated.");
            } else {
                $pdo->rollBack();
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('error', 'Failed to update deposit.');
        }
        redirect('admin/investments.php?tab=transfers');
    } elseif ($action === 'withdrawal_step') {
        $wdId = (int)($_POST['withdrawal_id'] ?? 0);
        $step = max(1, min(3, (int)($_POST['tracking_step'] ?? 3)));
        $pdo->prepare("UPDATE withdrawals SET tracking_step = ? WHERE id = ? AND status = 'pending'")->execute([$step, $wdId]);
        flash('success', "Withdrawal #{$wdId} tracking advanced to Step {$step} (Processing).");
        redirect('admin/investments.php?tab=transfers');
    } elseif ($action === 'withdrawal_decision') {
        $wdId = (int)($_POST['withdrawal_id'] ?? 0);
        $decision = $_POST['decision'] === 'approved' ? 'approved' : 'rejected';

        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare('SELECT * FROM withdrawals WHERE id = ? FOR UPDATE');
            $lock->execute([$wdId]);
            $wd = $lock->fetch();

            if ($wd && $wd['status'] === 'pending') {
                $finalStep = ($decision === 'approved') ? 4 : (int)$wd['tracking_step'];
                $pdo->prepare('UPDATE withdrawals SET status = ?, tracking_step = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?')
                    ->execute([$decision, $finalStep, (int)$admin['id'], $wdId]);

                if ($decision === 'approved') {
                    $pdo->prepare('UPDATE users SET total_withdrawn = total_withdrawn + ? WHERE id = ?')
                        ->execute([(float)$wd['amount'], (int)$wd['user_id']]);
                    $pdo->prepare("UPDATE transactions SET status = 'approved' WHERE user_id = ? AND tracking_number = ?")
                        ->execute([(int)$wd['user_id'], $wd['tracking_number']]);
                } else {
                    // Refund balance on rejection
                    $pdo->prepare('UPDATE users SET balance = balance + ? WHERE id = ?')
                        ->execute([(float)$wd['amount'], (int)$wd['user_id']]);
                    $pdo->prepare("UPDATE transactions SET status = 'rejected' WHERE user_id = ? AND tracking_number = ?")
                        ->execute([(int)$wd['user_id'], $wd['tracking_number']]);
                }
                $pdo->commit();
                flash('success', "Withdrawal #{$wdId} marked {$decision}.");
            } else {
                $pdo->rollBack();
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('error', 'Failed to update withdrawal.');
        }
        redirect('admin/investments.php?tab=transfers');
    } elseif ($action === 'update_method') {
        $mid = (int)($_POST['id'] ?? 0);
        $wallet = trim((string)($_POST['wallet_address'] ?? ''));
        $network = trim((string)($_POST['network'] ?? ''));
        $pdo->prepare('UPDATE payment_methods SET wallet_address = ?, network = ? WHERE id = ?')->execute([$wallet, $network, $mid]);
        flash('success', 'Payment wallet updated.');
        redirect('admin/investments.php?tab=assets');
    } elseif ($action === 'update_asset') {
        $aid = (int)($_POST['id'] ?? 0);
        $price = (float)($_POST['price'] ?? 0);
        $chg = (float)($_POST['change_24h'] ?? 0);
        $pdo->prepare('UPDATE market_assets SET price = ?, change_24h = ? WHERE id = ?')->execute([$price, $chg, $aid]);
        flash('success', 'Market asset price updated.');
        redirect('admin/investments.php?tab=assets');
    }
}

$positions = $pdo->query('SELECT ui.*, u.username FROM user_investments ui JOIN users u ON u.id = ui.user_id ORDER BY ui.id DESC')->fetchAll();
$packages = $pdo->query('SELECT * FROM packages ORDER BY sort_order ASC, id ASC')->fetchAll();
$deposits = $pdo->query('SELECT d.*, u.username, p.name AS package_name FROM deposits d JOIN users u ON u.id = d.user_id LEFT JOIN packages p ON p.id = d.target_package_id ORDER BY d.id DESC')->fetchAll();
$withdrawals = $pdo->query('SELECT w.*, u.username FROM withdrawals w JOIN users u ON u.id = w.user_id ORDER BY w.id DESC')->fetchAll();
$methods = $pdo->query('SELECT * FROM payment_methods ORDER BY sort_order ASC')->fetchAll();
$assets = $pdo->query('SELECT * FROM market_assets ORDER BY asset_type DESC, id ASC')->fetchAll();

render_admin_header($admin, 'investments', 'Investments, Packages & Financial Assets', 'Manage user investments, packages, deposits, withdrawals, market prices, and crypto wallets');
?>

<div class="card" style="margin-bottom:1.35rem;">
  <div class="tabs">
    <a href="<?= e(url('admin/investments.php?tab=positions')) ?>" class="tab-btn <?= $tab === 'positions' ? 'active' : '' ?>">User Investments</a>
    <a href="<?= e(url('admin/investments.php?tab=packages')) ?>" class="tab-btn <?= $tab === 'packages' ? 'active' : '' ?>">Trading Packages</a>
    <a href="<?= e(url('admin/investments.php?tab=transfers')) ?>" class="tab-btn <?= $tab === 'transfers' ? 'active' : '' ?>">Deposits &amp; Withdrawals</a>
    <a href="<?= e(url('admin/investments.php?tab=assets')) ?>" class="tab-btn <?= $tab === 'assets' ? 'active' : '' ?>">Markets &amp; Wallets</a>
  </div>
</div>

<?php if ($tab === 'positions'): ?>
  <div class="card">
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr><th>User</th><th>Plan</th><th>Capital</th><th>Daily ROI</th><th>Progress</th><th>Earned</th><th>Status</th><th style="text-align:right;">Manage</th></tr>
        </thead>
        <tbody>
          <?php foreach ($positions as $p): ?>
            <tr>
              <td class="mono"><strong>@<?= e($p['username']) ?></strong></td>
              <td><?= e($p['plan_name']) ?></td>
              <td class="mono"><?= e(money($p['amount'])) ?></td>
              <td class="mono" style="color:var(--accent);"><?= e(pct($p['daily_roi'])) ?></td>
              <td class="mono"><?= (int)$p['days_credited'] ?> / <?= (int)$p['duration_days'] ?>d</td>
              <td class="mono" style="font-weight:700;">+<?= e(money($p['earned_amount'])) ?></td>
              <td><span class="badge <?= $p['status'] === 'active' ? 'badge-green' : ($p['status'] === 'completed' ? 'badge-blue' : 'badge-amber') ?>"><?= e(ucfirst($p['status'])) ?></span></td>
              <td style="text-align:right;">
                <div style="display:inline-flex;gap:0.35rem;flex-wrap:wrap;">
                  <?php if ($p['status'] === 'active'): ?>
                    <form method="post">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="inv_credit_day">
                      <input type="hidden" name="investment_id" value="<?= (int)$p['id'] ?>">
                      <button type="submit" class="btn btn-primary btn-sm">+1 Day</button>
                    </form>
                  <?php endif; ?>
                  <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="inv_status">
                    <input type="hidden" name="investment_id" value="<?= (int)$p['id'] ?>">
                    <input type="hidden" name="status" value="<?= $p['status'] === 'active' ? 'paused' : 'active' ?>">
                    <button type="submit" class="btn btn-outline btn-sm"><?= $p['status'] === 'active' ? 'Pause' : 'Resume' ?></button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

<?php elseif ($tab === 'packages'): ?>
  <div class="grid grid-2">
    <div class="card card-pad">
      <h3 style="margin:0 0 1rem;">Create New Trading Package</h3>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_package">
        <div class="grid grid-2" style="gap:0.75rem;">
          <div class="form-group"><label class="form-label">Package Name</label><input type="text" name="name" class="input" required placeholder="e.g. Emerald Boost"></div>
          <div class="form-group"><label class="form-label">Badge</label><input type="text" name="badge" class="input" value="New"></div>
        </div>
        <div class="form-group"><label class="form-label">Description</label><textarea name="description" class="textarea" rows="2" required></textarea></div>
        <div class="grid grid-4" style="gap:0.65rem;">
          <div class="form-group"><label class="form-label">Min ($)</label><input type="number" step="0.01" name="min_amount" class="input mono" value="500" required></div>
          <div class="form-group"><label class="form-label">Max ($)</label><input type="number" step="0.01" name="max_amount" class="input mono" value="25000" required></div>
          <div class="form-group"><label class="form-label">Daily ROI %</label><input type="number" step="0.01" name="daily_roi" class="input mono" value="2.50" required></div>
          <div class="form-group"><label class="form-label">Days</label><input type="number" name="duration_days" class="input mono" value="21" required></div>
        </div>
        <div class="grid grid-2" style="gap:0.75rem;">
          <div class="form-group">
            <label class="form-label">Risk Level</label>
            <select name="risk_level" class="select"><option>Low</option><option selected>Moderate</option><option>High</option></select>
          </div>
          <div class="form-group" style="display:flex;align-items:center;gap:1rem;padding-top:1.7rem;">
            <label><input type="checkbox" name="is_featured" value="1"> Featured</label>
            <label><input type="checkbox" name="is_active" value="1" checked> Active</label>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Feature Bullets (one per line)</label>
          <textarea name="features_text" class="textarea" rows="3">Automated daily payouts&#10;Principal returned on maturity</textarea>
        </div>
        <button type="submit" class="btn btn-primary">Create Package</button>
      </form>
    </div>

    <div style="display:flex;flex-direction:column;gap:1rem;">
      <?php foreach ($packages as $pkg):
        $fLines = implode("\n", json_decode((string)$pkg['features_json'], true) ?: []);
      ?>
        <div class="card card-pad">
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_package">
            <input type="hidden" name="id" value="<?= (int)$pkg['id'] ?>">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.7rem;">
              <strong><?= e($pkg['name']) ?></strong>
              <span class="badge <?= $pkg['is_active'] ? 'badge-green' : 'badge-red' ?>"><?= $pkg['is_active'] ? 'Active' : 'Hidden' ?></span>
            </div>
            <div class="grid grid-4" style="gap:0.5rem;">
              <div class="form-group"><label class="form-label">Name</label><input type="text" name="name" class="input" value="<?= e($pkg['name']) ?>"></div>
              <div class="form-group"><label class="form-label">ROI %</label><input type="number" step="0.01" name="daily_roi" class="input mono" value="<?= e($pkg['daily_roi']) ?>"></div>
              <div class="form-group"><label class="form-label">Days</label><input type="number" name="duration_days" class="input mono" value="<?= (int)$pkg['duration_days'] ?>"></div>
              <div class="form-group"><label class="form-label">Min ($)</label><input type="number" step="0.01" name="min_amount" class="input mono" value="<?= e($pkg['min_amount']) ?>"></div>
            </div>
            <input type="hidden" name="badge" value="<?= e($pkg['badge']) ?>">
            <input type="hidden" name="description" value="<?= e($pkg['description']) ?>">
            <input type="hidden" name="max_amount" value="<?= e($pkg['max_amount']) ?>">
            <input type="hidden" name="risk_level" value="<?= e($pkg['risk_level']) ?>">
            <input type="hidden" name="features_text" value="<?= e($fLines) ?>">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:0.75rem;flex-wrap:wrap;">
              <div style="display:flex;gap:1rem;font-size:0.84rem;">
                <label><input type="checkbox" name="is_featured" value="1" <?= $pkg['is_featured'] ? 'checked' : '' ?>> Featured</label>
                <label><input type="checkbox" name="is_active" value="1" <?= $pkg['is_active'] ? 'checked' : '' ?>> Active</label>
              </div>
              <button type="submit" class="btn btn-outline btn-sm">Save Changes</button>
            </div>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

<?php elseif ($tab === 'transfers'): ?>
  <div class="grid grid-2">
    <div class="card">
      <div class="card-pad" style="border-bottom:1px solid var(--border);"><h3 style="margin:0;">Deposits &amp; Proof Queue</h3></div>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>User / Track</th><th>Amount</th><th>Proof &amp; Package</th><th>Status</th><th style="text-align:right;">Action</th></tr></thead>
          <tbody>
            <?php foreach ($deposits as $d): ?>
              <tr>
                <td>
                  <strong class="mono">@<?= e($d['username']) ?></strong>
                  <div class="mono" style="font-size:0.74rem;color:var(--info);">
                    <a href="<?= e(url('track.php?ref=' . urlencode($d['tracking_number']))) ?>" target="_blank">#<?= e($d['tracking_number']) ?></a>
                  </div>
                </td>
                <td class="mono" style="font-weight:700;"><?= e(money($d['amount'])) ?></td>
                <td>
                  <div><?= e($d['method_name']) ?> <span class="mono" style="font-size:0.72rem;color:var(--text-soft);">(<?= e($d['tx_reference']) ?>)</span></div>
                  <?php if (!empty($d['package_name'])): ?>
                    <span class="badge badge-green" style="margin-top:0.2rem;"><?= e($d['package_name']) ?></span>
                  <?php endif; ?>
                  <?php if (!empty($d['proof_file_path'])): ?>
                    <div style="margin-top:0.25rem;">
                      <a href="<?= e(asset_url($d['proof_file_path'])) ?>" target="_blank" style="font-size:0.76rem;color:var(--info);text-decoration:underline;">View Proof File</a>
                    </div>
                  <?php endif; ?>
                </td>
                <td>
                  <span class="badge <?= $d['status'] === 'approved' ? 'badge-green' : ($d['status'] === 'pending' ? 'badge-amber' : 'badge-red') ?>">
                    <?= e(ucfirst($d['status'])) ?> (Step <?= (int)$d['tracking_step'] ?>/4)
                  </span>
                </td>
                <td style="text-align:right;">
                  <?php if ($d['status'] === 'pending'): ?>
                    <div style="display:inline-flex;gap:0.3rem;flex-wrap:wrap;justify-content:flex-end;">
                      <?php if ((int)$d['tracking_step'] < 3): ?>
                        <form method="post">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="deposit_step">
                          <input type="hidden" name="deposit_id" value="<?= (int)$d['id'] ?>">
                          <input type="hidden" name="tracking_step" value="3">
                          <button type="submit" class="btn btn-outline btn-sm">Review (Step 3)</button>
                        </form>
                      <?php endif; ?>
                      <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="deposit_decision">
                        <input type="hidden" name="deposit_id" value="<?= (int)$d['id'] ?>">
                        <input type="hidden" name="decision" value="approved">
                        <button type="submit" class="btn btn-primary btn-sm">Approve</button>
                      </form>
                      <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="deposit_decision">
                        <input type="hidden" name="deposit_id" value="<?= (int)$d['id'] ?>">
                        <input type="hidden" name="decision" value="rejected">
                        <button type="submit" class="btn btn-danger btn-sm">Reject</button>
                      </form>
                    </div>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <div class="card-pad" style="border-bottom:1px solid var(--border);"><h3 style="margin:0;">Withdrawals Tracking Queue</h3></div>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>User / Track</th><th>Amount</th><th>Wallet</th><th>Status</th><th style="text-align:right;">Action</th></tr></thead>
          <tbody>
            <?php foreach ($withdrawals as $w): ?>
              <tr>
                <td>
                  <strong class="mono">@<?= e($w['username']) ?></strong>
                  <div class="mono" style="font-size:0.74rem;color:var(--info);">
                    <a href="<?= e(url('track.php?ref=' . urlencode($w['tracking_number']))) ?>" target="_blank">#<?= e($w['tracking_number']) ?></a>
                  </div>
                </td>
                <td class="mono" style="font-weight:700;"><?= e(money($w['amount'])) ?></td>
                <td><div><?= e($w['method_name']) ?></div><div class="mono" style="font-size:0.74rem;color:var(--text-soft);"><?= e(substr($w['wallet_address'], 0, 18)) ?>...</div></td>
                <td>
                  <span class="badge <?= $w['status'] === 'approved' ? 'badge-green' : ($w['status'] === 'pending' ? 'badge-amber' : 'badge-red') ?>">
                    <?= e(ucfirst($w['status'])) ?> (Step <?= (int)$w['tracking_step'] ?>/4)
                  </span>
                </td>
                <td style="text-align:right;">
                  <?php if ($w['status'] === 'pending'): ?>
                    <div style="display:inline-flex;gap:0.3rem;flex-wrap:wrap;justify-content:flex-end;">
                      <?php if ((int)$w['tracking_step'] < 3): ?>
                        <form method="post">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="withdrawal_step">
                          <input type="hidden" name="withdrawal_id" value="<?= (int)$w['id'] ?>">
                          <input type="hidden" name="tracking_step" value="3">
                          <button type="submit" class="btn btn-outline btn-sm">Processing (Step 3)</button>
                        </form>
                      <?php endif; ?>
                      <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="withdrawal_decision">
                        <input type="hidden" name="withdrawal_id" value="<?= (int)$w['id'] ?>">
                        <input type="hidden" name="decision" value="approved">
                        <button type="submit" class="btn btn-primary btn-sm">Approve</button>
                      </form>
                      <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="withdrawal_decision">
                        <input type="hidden" name="withdrawal_id" value="<?= (int)$w['id'] ?>">
                        <input type="hidden" name="decision" value="rejected">
                        <button type="submit" class="btn btn-danger btn-sm">Reject</button>
                      </form>
                    </div>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

<?php else: ?>
  <div class="grid grid-2">
    <div class="card card-pad">
      <h3 style="margin:0 0 1rem;">Deposit Wallet Addresses</h3>
      <?php foreach ($methods as $m): ?>
        <form method="post" style="padding:0.9rem;border:1px solid var(--border);border-radius:12px;margin-bottom:0.85rem;">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="update_method">
          <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
          <div style="font-weight:700;margin-bottom:0.5rem;"><?= e($m['name']) ?> (<?= e($m['symbol']) ?>)</div>
          <div class="grid grid-2" style="gap:0.65rem;margin-bottom:0.65rem;">
            <input type="text" name="network" class="input" value="<?= e($m['network']) ?>" placeholder="Network">
            <input type="text" name="wallet_address" class="input mono" value="<?= e($m['wallet_address']) ?>" placeholder="Wallet Address">
          </div>
          <button type="submit" class="btn btn-outline btn-sm">Update Wallet</button>
        </form>
      <?php endforeach; ?>
    </div>

    <div class="card card-pad">
      <h3 style="margin:0 0 1rem;">Live Market Asset Prices</h3>
      <?php foreach ($assets as $a): ?>
        <form method="post" style="display:flex;align-items:center;gap:0.65rem;padding:0.55rem 0;border-bottom:1px solid var(--border);">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="update_asset">
          <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
          <strong style="width:70px;"><?= e($a['symbol']) ?></strong>
          <input type="number" step="0.01" name="price" class="input mono" value="<?= e($a['price']) ?>" style="width:130px;">
          <input type="number" step="0.01" name="change_24h" class="input mono" value="<?= e($a['change_24h']) ?>" style="width:95px;">
          <button type="submit" class="btn btn-outline btn-sm">Save</button>
        </form>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<?php render_admin_footer(); ?>
