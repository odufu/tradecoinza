<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/app_layout.php';

$user = require_login();
$pdo = db();

$ref = trim((string)($_GET['ref'] ?? ''));
$record = null;
$recordType = '';

if ($ref !== '') {
    $isAdmin = (($user['role'] ?? 'user') === 'admin');

    $depSql = 'SELECT d.*, p.name AS package_name FROM deposits d LEFT JOIN packages p ON p.id = d.target_package_id WHERE d.tracking_number = ?';
    $params = [$ref];
    if (!$isAdmin) {
        $depSql .= ' AND d.user_id = ?';
        $params[] = (int)$user['id'];
    }
    $dStmt = $pdo->prepare($depSql . ' LIMIT 1');
    $dStmt->execute($params);
    if ($row = $dStmt->fetch()) {
        $record = $row;
        $recordType = 'deposit';
    } else {
        $wdSql = 'SELECT * FROM withdrawals WHERE tracking_number = ?';
        $wParams = [$ref];
        if (!$isAdmin) {
            $wdSql .= ' AND user_id = ?';
            $wParams[] = (int)$user['id'];
        }
        $wStmt = $pdo->prepare($wdSql . ' LIMIT 1');
        $wStmt->execute($wParams);
        if ($wRow = $wStmt->fetch()) {
            $record = $wRow;
            $recordType = 'withdrawal';
        }
    }
}

render_app_header($user, 'transactions', 'Transfer & Withdrawal Tracking', 'Live settlement stage, barcode receipt, and verification proof status');
?>

<div class="card card-pad no-print" style="margin-bottom:1.35rem;">
  <form method="get" action="<?= e(url('track.php')) ?>" style="display:flex;gap:0.75rem;flex-wrap:wrap;align-items:center;">
    <input type="text" name="ref" value="<?= e($ref) ?>" class="input mono" style="flex:1;min-width:200px;" placeholder="Enter 10-digit Tracking Number (e.g. 1352980860)" required>
    <button type="submit" class="btn btn-primary btn-sm">Track Transfer</button>
    <a href="<?= e(url('transactions.php')) ?>" class="btn btn-outline btn-sm">All Transactions</a>
  </form>
</div>

<?php if ($record): ?>
  <?php
    $labels = $recordType === 'withdrawal'
        ? ['Requested', 'Security Verified', 'Processing', 'Withdraw Successful']
        : ['Initiated', 'Proof Submitted', 'Under Review', 'Approved & Credited'];
    $step = (int)$record['tracking_step'];
    $status = (string)$record['status'];
    $headline = match ($status) {
        'approved' => $recordType === 'withdrawal' ? 'WITHDRAW SUCCESSFUL' : 'TRANSFER APPROVED & CREDITED TO BALANCE',
        'rejected' => strtoupper($recordType) . ' REJECTED',
        default    => $step >= 3 ? strtoupper($recordType) . ' PROCESSING' : 'AWAITING VERIFICATION',
    };
  ?>
  <div class="card card-pad" style="max-width:680px;margin:0 auto;text-align:center;">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:0.75rem;flex-wrap:wrap;margin-bottom:1.25rem;border-bottom:1px solid var(--border);padding-bottom:1rem;">
      <div><?= brand_logo_html('Coinza', '34px') ?></div>
      <button type="button" onclick="window.print()" class="btn btn-outline btn-sm no-print">Print Invoice</button>
    </div>

    <div style="margin:1rem 0 0.75rem;color:var(--text-main);">
      <?= render_barcode_svg($record['tracking_number']) ?>
    </div>
    <div class="mono" style="font-size:0.98rem;font-weight:700;margin-bottom:0.85rem;">
      Tracking Number: <?= e($record['tracking_number']) ?>
    </div>

    <?= render_tracking_stepper($step, $labels, $status) ?>

    <div style="margin:1rem 0 1.4rem;">
      <span class="badge <?= $status === 'approved' ? 'badge-green' : ($status === 'rejected' ? 'badge-red' : 'badge-amber') ?>" style="font-size:0.84rem;padding:0.42rem 1rem;letter-spacing:0.04em;">
        <?= e($headline) ?>
      </span>
    </div>

    <div style="text-align:left;background:var(--bg-elevated);border:1px solid var(--border);border-radius:16px;padding:1.15rem;">
      <div style="display:flex;justify-content:space-between;padding:0.5rem 0;border-bottom:1px solid var(--border);">
        <span style="color:var(--text-muted);">Type</span>
        <strong><?= e(ucfirst($recordType)) ?></strong>
      </div>
      <div style="display:flex;justify-content:space-between;padding:0.5rem 0;border-bottom:1px solid var(--border);">
        <span style="color:var(--text-muted);">Amount</span>
        <strong class="mono" style="color:var(--accent);font-size:1.05rem;"><?= e(money($record['amount'])) ?></strong>
      </div>
      <div style="display:flex;justify-content:space-between;padding:0.5rem 0;border-bottom:1px solid var(--border);">
        <span style="color:var(--text-muted);">Payment Method</span>
        <strong><?= e($record['method_name']) ?></strong>
      </div>
      <?php if ($recordType === 'deposit' && !empty($record['package_name'])): ?>
        <div style="display:flex;justify-content:space-between;padding:0.5rem 0;border-bottom:1px solid var(--border);">
          <span style="color:var(--text-muted);">Selected Package</span>
          <span class="badge badge-green"><?= e($record['package_name']) ?></span>
        </div>
      <?php endif; ?>
      <?php if ($recordType === 'withdrawal'): ?>
        <div style="display:flex;justify-content:space-between;gap:1rem;padding:0.5rem 0;border-bottom:1px solid var(--border);">
          <span style="color:var(--text-muted);">Destination Wallet</span>
          <span class="mono" style="word-break:break-all;text-align:right;font-size:0.84rem;"><?= e($record['wallet_address']) ?></span>
        </div>
      <?php else: ?>
        <div style="display:flex;justify-content:space-between;gap:1rem;padding:0.5rem 0;border-bottom:1px solid var(--border);">
          <span style="color:var(--text-muted);">Reference / TxID</span>
          <span class="mono" style="word-break:break-all;text-align:right;font-size:0.84rem;"><?= e($record['tx_reference']) ?></span>
        </div>
        <?php if (!empty($record['proof_file_path'])): ?>
          <div style="display:flex;justify-content:space-between;align-items:center;padding:0.5rem 0;border-bottom:1px solid var(--border);">
            <span style="color:var(--text-muted);">Uploaded Payment Proof</span>
            <a href="<?= e(asset_url($record['proof_file_path'])) ?>" target="_blank" class="btn btn-outline btn-sm">View Proof</a>
          </div>
        <?php endif; ?>
      <?php endif; ?>
      <div style="display:flex;justify-content:space-between;padding:0.5rem 0;">
        <span style="color:var(--text-muted);">Submitted On</span>
        <span style="font-size:0.88rem;"><?= e(date('M j, Y H:i', strtotime($record['created_at']))) ?></span>
      </div>
    </div>

    <?php if ($recordType === 'deposit' && $status === 'approved' && !empty($record['package_name'])): ?>
      <div class="no-print" style="margin-top:1.15rem;">
        <a href="<?= e(url('plans.php')) ?>" class="btn btn-primary btn-block">Activate <?= e($record['package_name']) ?> from Balance</a>
      </div>
    <?php endif; ?>
  </div>
<?php elseif ($ref !== ''): ?>
  <div class="card card-pad" style="text-align:center;padding:2.5rem 1rem;">
    <h3 style="margin:0 0 0.4rem;">Tracking Number Not Found</h3>
    <p style="margin:0;color:var(--text-muted);">No deposit or withdrawal matched tracking number <code class="mono"><?= e($ref) ?></code>.</p>
  </div>
<?php endif; ?>

<?php render_app_footer('transactions'); ?>
