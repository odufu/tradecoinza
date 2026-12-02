<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/app_layout.php';

$user = require_login();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? 'buy');
    $assetId = (int)($_POST['asset_id'] ?? 0);
    $usdAmount = round((float)($_POST['usd_amount'] ?? 0), 2);

    $stmt = $pdo->prepare('SELECT * FROM market_assets WHERE id = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$assetId]);
    $asset = $stmt->fetch();

    if (!$asset || $usdAmount < 10) {
        flash('error', 'Minimum stock/asset order is $10.00.');
        redirect('stocks.php');
    }

    $shares = round($usdAmount / (float)$asset['price'], 6);
    $pdo->beginTransaction();
    try {
        $lockUser = $pdo->prepare('SELECT balance FROM users WHERE id = ? FOR UPDATE');
        $lockUser->execute([(int)$user['id']]);
        $bal = (float)$lockUser->fetchColumn();

        if ($action === 'buy') {
            if ($bal < $usdAmount) {
                $pdo->rollBack();
                flash('error', 'Insufficient balance to buy ' . $asset['symbol'] . '.');
                redirect('stocks.php');
            }
            $pdo->prepare('UPDATE users SET balance = balance - ? WHERE id = ?')->execute([$usdAmount, (int)$user['id']]);

            $holdStmt = $pdo->prepare('SELECT * FROM user_holdings WHERE user_id = ? AND asset_id = ? FOR UPDATE');
            $holdStmt->execute([(int)$user['id'], $assetId]);
            $hold = $holdStmt->fetch();

            if ($hold) {
                $newShares = (float)$hold['shares'] + $shares;
                $totalCost = ((float)$hold['shares'] * (float)$hold['avg_buy_price']) + $usdAmount;
                $newAvg = round($totalCost / max(0.000001, $newShares), 2);
                $pdo->prepare('UPDATE user_holdings SET shares = ?, avg_buy_price = ? WHERE id = ?')
                    ->execute([$newShares, $newAvg, (int)$hold['id']]);
            } else {
                $pdo->prepare('INSERT INTO user_holdings (user_id, asset_id, shares, avg_buy_price) VALUES (?, ?, ?, ?)')
                    ->execute([(int)$user['id'], $assetId, $shares, (float)$asset['price']]);
            }

            $pdo->prepare(
                'INSERT INTO transactions (user_id, category, amount, payment_mode, status, reference_code, description) VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([(int)$user['id'], 'stock_buy', $usdAmount, $asset['symbol'], 'completed', ref_code('STK'), sprintf('Purchased %.4f %s @ %s', $shares, $asset['symbol'], money($asset['price']))]);

            $pdo->commit();
            flash('success', sprintf('Bought %.4f %s for %s.', $shares, $asset['symbol'], money($usdAmount)));
        } else {
            $holdStmt = $pdo->prepare('SELECT * FROM user_holdings WHERE user_id = ? AND asset_id = ? FOR UPDATE');
            $holdStmt->execute([(int)$user['id'], $assetId]);
            $hold = $holdStmt->fetch();

            $maxSellUsd = $hold ? round((float)$hold['shares'] * (float)$asset['price'], 2) : 0;
            if (!$hold || $usdAmount > $maxSellUsd + 0.01) {
                $pdo->rollBack();
                flash('error', 'You do not hold enough ' . $asset['symbol'] . ' to sell that amount.');
                redirect('stocks.php');
            }

            $sellShares = min((float)$hold['shares'], $shares);
            $remShares = max(0.0, (float)$hold['shares'] - $sellShares);
            if ($remShares <= 0.000001) {
                $pdo->prepare('DELETE FROM user_holdings WHERE id = ?')->execute([(int)$hold['id']]);
            } else {
                $pdo->prepare('UPDATE user_holdings SET shares = ? WHERE id = ?')->execute([$remShares, (int)$hold['id']]);
            }

            $pdo->prepare('UPDATE users SET balance = balance + ? WHERE id = ?')->execute([$usdAmount, (int)$user['id']]);
            $pdo->prepare(
                'INSERT INTO transactions (user_id, category, amount, payment_mode, status, reference_code, description) VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([(int)$user['id'], 'stock_sell', $usdAmount, $asset['symbol'], 'completed', ref_code('SLD'), sprintf('Sold %.4f %s @ %s', $sellShares, $asset['symbol'], money($asset['price']))]);

            $pdo->commit();
            flash('success', sprintf('Sold %.4f %s for %s.', $sellShares, $asset['symbol'], money($usdAmount)));
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', 'Order execution failed.');
    }
    redirect('stocks.php');
}

$assets = $pdo->query('SELECT * FROM market_assets WHERE is_active = 1 ORDER BY asset_type DESC, id ASC')->fetchAll();
$holdingsStmt = $pdo->prepare(
    'SELECT h.*, a.symbol, a.name, a.price, a.change_24h FROM user_holdings h JOIN market_assets a ON a.id = h.asset_id WHERE h.user_id = ?'
);
$holdingsStmt->execute([(int)$user['id']]);
$holdings = $holdingsStmt->fetchAll();

render_app_header($user, 'stocks', 'Purchase Stocks & Market Assets', 'Buy or sell fractional blue-chip stocks and digital assets directly from your balance');
?>

<?php if ($holdings): ?>
  <div class="card" style="margin-bottom:1.35rem;">
    <div class="card-pad" style="border-bottom:1px solid var(--border);">
      <h2 style="margin:0;font-size:1.1rem;">Your Equity &amp; Spot Holdings</h2>
    </div>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Symbol</th>
            <th>Units / Shares</th>
            <th>Avg Buy</th>
            <th>Current Value</th>
            <th style="text-align:right;">Quick Sell</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($holdings as $h): $val = (float)$h['shares'] * (float)$h['price']; ?>
            <tr>
              <td><strong><?= e($h['symbol']) ?></strong> <span style="color:var(--text-muted);font-size:0.84rem;"><?= e($h['name']) ?></span></td>
              <td class="mono"><?= number_format((float)$h['shares'], 4) ?></td>
              <td class="mono"><?= e(money($h['avg_buy_price'])) ?></td>
              <td class="mono" style="font-weight:700;color:var(--accent);"><?= e(money($val)) ?></td>
              <td style="text-align:right;">
                <form method="post" action="<?= e(url('stocks.php')) ?>" style="display:inline-flex;gap:0.4rem;align-items:center;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="sell">
                  <input type="hidden" name="asset_id" value="<?= (int)$h['asset_id'] ?>">
                  <input type="number" step="0.01" min="10" max="<?= e(round($val, 2)) ?>" name="usd_amount" value="<?= e(round($val, 2)) ?>" class="input mono" style="width:110px;padding:0.35rem 0.6rem;">
                  <button type="submit" class="btn btn-outline btn-sm">Sell</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<div class="grid grid-2">
  <?php foreach ($assets as $a): $up = (float)$a['change_24h'] >= 0; ?>
    <div class="card card-pad">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:0.85rem;">
        <div>
          <span class="badge <?= $a['asset_type'] === 'crypto' ? 'badge-green' : 'badge-blue' ?>"><?= e(strtoupper($a['asset_type'])) ?> · <?= e($a['sector']) ?></span>
          <h3 style="margin:0.45rem 0 0;font-size:1.2rem;"><?= e($a['symbol']) ?> — <?= e($a['name']) ?></h3>
        </div>
        <div style="text-align:right;">
          <div class="mono" style="font-size:1.25rem;font-weight:800;"><?= e(money($a['price'])) ?></div>
          <div class="mono" style="font-size:0.84rem;font-weight:700;color:<?= $up ? 'var(--accent)' : 'var(--danger)' ?>;"><?= e(pct($a['change_24h'], true)) ?></div>
        </div>
      </div>

      <form method="post" action="<?= e(url('stocks.php')) ?>" style="display:flex;gap:0.65rem;align-items:center;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="buy">
        <input type="hidden" name="asset_id" value="<?= (int)$a['id'] ?>">
        <div class="input-prefix-wrap" style="flex:1;">
          <span class="input-prefix">$</span>
          <input type="number" step="0.01" min="10" name="usd_amount" value="100.00" required class="input mono">
        </div>
        <button type="submit" class="btn btn-primary btn-sm" style="padding:0.72rem 1.15rem;">Buy <?= e($a['symbol']) ?></button>
      </form>
    </div>
  <?php endforeach; ?>
</div>

<?php render_app_footer('stocks'); ?>
