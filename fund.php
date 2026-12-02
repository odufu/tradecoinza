<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/app_layout.php';

$user = require_login();
$pdo = db();

$methods = $pdo->query('SELECT * FROM payment_methods WHERE is_active = 1 AND supports_deposit = 1 ORDER BY sort_order ASC')->fetchAll();
$methodsById = [];
foreach ($methods as $m) {
    $methodsById[(int)$m['id']] = $m;
}

$packages = $pdo->query('SELECT id, name, slug, min_amount, daily_roi, duration_days FROM packages WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();
$pkgBySlug = [];
$pkgById = [];
foreach ($packages as $p) {
    $pkgBySlug[$p['slug']] = $p;
    $pkgById[(int)$p['id']] = $p;
}

$prePkgSlug = trim((string)($_GET['package'] ?? ''));
$prePkg = $pkgBySlug[$prePkgSlug] ?? null;
$prefillAmount = isset($_GET['amount']) ? (float)$_GET['amount'] : ($prePkg ? (float)$prePkg['min_amount'] : '');

$step = 'form';
$pendingPayment = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? 'prepare');

    if ($action === 'prepare') {
        $amount = round((float)($_POST['amount'] ?? 0), 2);
        $methodId = (int)($_POST['method_id'] ?? 0);
        $targetPkgId = (int)($_POST['target_package_id'] ?? 0);

        if (!isset($methodsById[$methodId])) {
            flash('error', 'Please select a valid deposit method.');
            redirect('fund.php');
        }
        $m = $methodsById[$methodId];
        if ($amount < (float)$m['min_deposit']) {
            flash('error', sprintf('Minimum deposit for %s is %s.', $m['name'], money($m['min_deposit'])));
            redirect('fund.php');
        }
        $step = 'payment';
        $pendingPayment = [
            'amount' => $amount,
            'method' => $m,
            'target_package' => $pkgById[$targetPkgId] ?? null,
        ];
    } elseif ($action === 'confirm_deposit') {
        $amount = round((float)($_POST['amount'] ?? 0), 2);
        $methodId = (int)($_POST['method_id'] ?? 0);
        $targetPkgId = (int)($_POST['target_package_id'] ?? 0);
        $txRef = trim((string)($_POST['tx_reference'] ?? ''));
        $note = trim((string)($_POST['proof_note'] ?? ''));

        if (!isset($methodsById[$methodId]) || $amount <= 0) {
            flash('error', 'Invalid deposit request.');
            redirect('fund.php');
        }
        $m = $methodsById[$methodId];
        if ($txRef === '') {
            $txRef = ref_code('TX');
        }

        $proofFilePath = null;
        if (!empty($_FILES['proof_file']['name'])) {
            $upErr = '';
            $proofFilePath = save_uploaded_image($_FILES['proof_file'], 'proofs', $upErr, true);
            if (!$proofFilePath) {
                flash('error', 'Payment proof upload failed: ' . $upErr);
                redirect('fund.php');
            }
        }

        $trackingNum = generate_tracking_number('1');
        $trackingStep = $proofFilePath ? 2 : 1;

        $pdo->beginTransaction();
        try {
            $insDep = $pdo->prepare(
                'INSERT INTO deposits (user_id, payment_method_id, target_package_id, method_name, amount, tracking_number, tracking_step, tx_reference, proof_note, proof_file_path, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insDep->execute([
                (int)$user['id'],
                $methodId,
                isset($pkgById[$targetPkgId]) ? $targetPkgId : null,
                $m['name'],
                $amount,
                $trackingNum,
                $trackingStep,
                $txRef,
                $note,
                $proofFilePath,
                'pending',
            ]);

            $pkgLabel = isset($pkgById[$targetPkgId]) ? (' for ' . $pkgById[$targetPkgId]['name']) : '';
            $insTx = $pdo->prepare(
                'INSERT INTO transactions (user_id, category, amount, payment_mode, status, reference_code, tracking_number, description)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insTx->execute([
                (int)$user['id'],
                'deposit',
                $amount,
                $m['name'] . ' (' . $m['network'] . ')',
                'pending',
                $txRef,
                $trackingNum,
                'Transfer & proof submitted' . $pkgLabel,
            ]);
            $pdo->commit();
            flash('success', sprintf('Transfer of %s submitted! Tracking #%s created — once approved by admin, it credits straight to your balance.', money($amount), $trackingNum));
            redirect('track.php?ref=' . urlencode($trackingNum));
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            flash('error', 'Failed to record deposit.');
            redirect('fund.php');
        }
    }
}

$totDepStmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM deposits WHERE user_id = ? AND status = 'approved'");
$totDepStmt->execute([(int)$user['id']]);
$totalDeposited = (float)$totDepStmt->fetchColumn();

$pendDepStmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM deposits WHERE user_id = ? AND status = 'pending'");
$pendDepStmt->execute([(int)$user['id']]);
$pendingDeposits = (float)$pendDepStmt->fetchColumn();

render_app_header($user, 'fund', 'Fund Your Account', 'Add funds & upload transfer proof to credit your balance');
?>

<?php if ($step === 'payment' && $pendingPayment): $pm = $pendingPayment['method']; $tp = $pendingPayment['target_package']; ?>
  <div class="card card-pad" style="max-width:680px;margin:0 auto 1.4rem;">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.75rem;margin-bottom:1.1rem;">
      <div>
        <span class="badge badge-amber">Step 2 · Upload Transfer Proof</span>
        <h2 style="margin:0.45rem 0 0;font-size:1.3rem;">Send <?= e(money($pendingPayment['amount'])) ?> in <?= e($pm['name']) ?></h2>
        <?php if ($tp): ?>
          <div style="margin-top:0.35rem;"><span class="badge badge-green">Selected Package: <?= e($tp['name']) ?> (<?= e(pct($tp['daily_roi'])) ?>/day)</span></div>
        <?php endif; ?>
      </div>
      <a href="<?= e(url('fund.php')) ?>" class="btn btn-outline btn-sm">Change Method</a>
    </div>

    <div style="background:var(--bg-elevated);border:1px solid var(--border);border-radius:14px;padding:1.15rem;margin-bottom:1.1rem;">
      <div style="font-size:0.78rem;color:var(--text-soft);font-weight:700;">NETWORK</div>
      <div style="font-weight:700;margin-bottom:0.85rem;"><?= e($pm['network']) ?></div>

      <div style="font-size:0.78rem;color:var(--text-soft);font-weight:700;">OFFICIAL DEPOSIT WALLET ADDRESS</div>
      <div style="display:flex;align-items:center;gap:0.65rem;margin-top:0.35rem;flex-wrap:wrap;">
        <code class="mono" style="background:var(--bg-surface);border:1px solid var(--border);padding:0.6rem 0.85rem;border-radius:10px;flex:1;word-break:break-all;">
          <?= e($pm['wallet_address']) ?>
        </code>
        <button type="button" class="btn btn-outline btn-sm" data-copy="<?= e($pm['wallet_address']) ?>">Copy Address</button>
      </div>
    </div>

    <form method="post" action="<?= e(url('fund.php')) ?>" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="confirm_deposit">
      <input type="hidden" name="amount" value="<?= e($pendingPayment['amount']) ?>">
      <input type="hidden" name="method_id" value="<?= (int)$pm['id'] ?>">
      <input type="hidden" name="target_package_id" value="<?= $tp ? (int)$tp['id'] : 0 ?>">

      <div class="form-group">
        <label class="form-label" for="tx_reference">Transaction Hash / Reference ID</label>
        <input id="tx_reference" name="tx_reference" type="text" class="input mono" required placeholder="Paste blockchain TxID or transfer reference">
      </div>
      <div class="form-group">
        <label class="form-label" for="proof_file">Upload Payment Proof Screenshot / Receipt (JPG, PNG, WEBP, PDF)</label>
        <input id="proof_file" name="proof_file" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" class="input">
      </div>
      <div class="form-group">
        <label class="form-label" for="proof_note">Payment Note (Optional)</label>
        <input id="proof_note" name="proof_note" type="text" class="input" placeholder="Sender wallet or confirmation memo">
      </div>

      <button type="submit" class="btn btn-primary btn-block" style="padding:0.9rem;">
        <?= icon('check-circle', 'w-5 h-5') ?>
        Submit Transfer &amp; Proof for Tracking
      </button>
    </form>
  </div>
<?php else: ?>
  <div class="card card-pad" style="margin-bottom:1.4rem;">
    <div style="display:flex;align-items:center;gap:0.65rem;margin-bottom:1.15rem;">
      <span style="color:var(--accent);"><?= icon('deposit', 'w-5 h-5') ?></span>
      <h2 style="margin:0;font-size:1.12rem;">Deposit &amp; Package Funding Details</h2>
    </div>

    <form id="fundForm" method="post" action="<?= e(url('fund.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="prepare">
      <input type="hidden" id="selectedMethodId" name="method_id" value="<?= $methods ? (int)$methods[0]['id'] : 0 ?>">

      <div class="grid grid-2" style="gap:0.9rem;">
        <div class="form-group">
          <label class="form-label" for="fundAmount">Amount to deposit</label>
          <div class="input-prefix-wrap">
            <span class="input-prefix">$</span>
            <input id="fundAmount" name="amount" type="number" step="0.01" min="10" required class="input mono" value="<?= e($prefillAmount) ?>" placeholder="0.00">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label" for="targetPackage">Target Trading Package (Optional)</label>
          <select id="targetPackage" name="target_package_id" class="select">
            <option value="0">Wallet Balance Only</option>
            <?php foreach ($packages as $p): ?>
              <option value="<?= (int)$p['id'] ?>" <?= ($prePkg && (int)$prePkg['id'] === (int)$p['id']) ? 'selected' : '' ?>>
                <?= e($p['name']) ?> (<?= e(pct($p['daily_roi'])) ?>/day · Min <?= e(money($p['min_amount'])) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="card" style="margin-bottom:1rem;background:var(--bg-elevated);">
        <div style="padding:1rem 1.15rem;border-bottom:1px solid var(--border);font-weight:700;">Select Deposit Method</div>
        <div class="table-wrap">
          <table class="table">
            <thead>
              <tr>
                <th>Method</th>
                <th>Network</th>
                <th>Min Deposit</th>
                <th style="text-align:right;">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($methods as $m): ?>
                <tr>
                  <td>
                    <div style="display:flex;align-items:center;gap:0.75rem;">
                      <span style="width:30px;height:30px;border-radius:999px;background:<?= e($m['icon_color']) ?>22;color:<?= e($m['icon_color']) ?>;display:inline-flex;align-items:center;justify-content:center;font-weight:800;font-size:0.78rem;">
                        <?= e(substr($m['symbol'], 0, 2)) ?>
                      </span>
                      <strong><?= e($m['name']) ?></strong>
                    </div>
                  </td>
                  <td style="color:var(--text-muted);"><?= e($m['network']) ?></td>
                  <td class="mono" style="color:var(--text-muted);"><?= e(money($m['min_deposit'])) ?></td>
                  <td style="text-align:right;">
                    <button type="button"
                            class="btn btn-accent btn-sm select-method-btn"
                            data-method-id="<?= (int)$m['id'] ?>"
                            data-method-name="<?= e($m['name']) ?>"
                            data-method-symbol="<?= e($m['symbol']) ?>">
                      Select
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div id="selectedMethodBanner" class="card" style="padding:0.9rem 1.1rem;margin-bottom:1rem;display:flex;align-items:center;justify-content:space-between;background:var(--bg-elevated);">
        <div style="display:flex;align-items:center;gap:0.8rem;">
          <span id="selectedMethodIcon" style="width:36px;height:36px;border-radius:10px;background:var(--accent-soft);color:var(--accent);display:inline-flex;align-items:center;justify-content:center;font-weight:800;">
            <?= $methods ? e(substr($methods[0]['symbol'], 0, 2)) : 'US' ?>
          </span>
          <div>
            <div style="font-size:0.76rem;color:var(--text-soft);">Selected Method</div>
            <strong id="selectedMethodName"><?= $methods ? e($methods[0]['name']) : 'USDT' ?></strong>
          </div>
        </div>
        <span style="color:var(--accent);font-size:0.85rem;font-weight:700;">Ready</span>
      </div>

      <button type="submit" class="btn btn-primary btn-block" style="padding:0.92rem;font-size:0.98rem;">
        <?= icon('wallet', 'w-5 h-5') ?>
        Proceed to Payment &amp; Proof Upload
      </button>
    </form>
  </div>
<?php endif; ?>

<div class="grid grid-3">
  <div class="card card-pad">
    <h3 style="margin:0 0 1rem;font-size:1.05rem;">Deposit Process</h3>
    <div class="step-row"><span class="step-num">1</span><div><strong>Select Method &amp; Package</strong><div style="font-size:0.82rem;color:var(--text-muted);">Choose your transfer method and optional target package.</div></div></div>
    <div class="step-row"><span class="step-num">2</span><div><strong>Upload Proof</strong><div style="font-size:0.82rem;color:var(--text-muted);">Send funds and upload your screenshot/receipt with TxID.</div></div></div>
    <div class="step-row"><span class="step-num">3</span><div><strong>Track Live Status</strong><div style="font-size:0.82rem;color:var(--text-muted);">Monitor your 10-digit tracking number step by step.</div></div></div>
    <div class="step-row"><span class="step-num">4</span><div><strong>Auto Balance Credit</strong><div style="font-size:0.82rem;color:var(--text-muted);">Upon admin approval, funds credit directly into your balance.</div></div></div>
  </div>

  <div class="card card-pad" style="display:flex;flex-direction:column;justify-content:space-between;">
    <div>
      <h3 style="margin:0 0 1rem;font-size:1.05rem;">Security Tips</h3>
      <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:0.75rem;font-size:0.84rem;color:var(--text-muted);">
        <li style="display:flex;gap:0.55rem;"><span style="color:var(--accent);"><?= icon('check-circle', 'w-4 h-4') ?></span>Always attach clear proof screenshots for fast verification.</li>
        <li style="display:flex;gap:0.55rem;"><span style="color:var(--accent);"><?= icon('check-circle', 'w-4 h-4') ?></span>Double-check network types (TRC20/ERC20/BTC) before sending.</li>
        <li style="display:flex;gap:0.55rem;"><span style="color:var(--accent);"><?= icon('check-circle', 'w-4 h-4') ?></span>Track every deposit anytime via your Tracking Number.</li>
      </ul>
    </div>
    <button type="button" onclick="openCoinzaChat()" class="btn btn-outline btn-sm btn-block" style="margin-top:1rem;color:var(--info);">
      Need help? Contact support via live chat.
    </button>
  </div>

  <div class="card card-pad">
    <h3 style="margin:0 0 1rem;font-size:1.05rem;">Deposit Summary</h3>
    <div style="background:var(--bg-elevated);border:1px solid var(--border);border-radius:14px;padding:1rem;margin-bottom:0.85rem;display:flex;justify-content:space-between;align-items:center;">
      <div>
        <div style="font-size:0.82rem;color:var(--text-muted);">Total Deposited</div>
        <div class="mono" style="font-size:1.35rem;font-weight:800;margin-top:0.2rem;"><?= e(money($totalDeposited)) ?></div>
      </div>
      <span class="banner-balance-icon"><?= icon('check-circle', 'w-5 h-5') ?></span>
    </div>
    <div style="background:var(--bg-elevated);border:1px solid var(--border);border-radius:14px;padding:1rem;margin-bottom:1rem;display:flex;justify-content:space-between;align-items:center;">
      <div>
        <div style="font-size:0.82rem;color:var(--text-muted);">Pending Deposits</div>
        <div class="mono" style="font-size:1.35rem;font-weight:800;margin-top:0.2rem;"><?= e(money($pendingDeposits)) ?></div>
      </div>
      <span class="banner-balance-icon" style="color:var(--warning);background:var(--warning-soft);"><?= icon('clock', 'w-5 h-5') ?></span>
    </div>
    <a href="<?= e(url('transactions.php?tab=deposits')) ?>" class="btn btn-outline btn-block">
      <?= icon('transactions', 'w-4 h-4') ?>
      View Deposit History &amp; Tracking
    </a>
  </div>
</div>

<script>
  document.querySelectorAll('.select-method-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.getElementById('selectedMethodId').value = btn.dataset.methodId;
      document.getElementById('selectedMethodName').textContent = btn.dataset.methodName;
      document.getElementById('selectedMethodIcon').textContent = btn.dataset.methodSymbol.slice(0, 2);
      document.getElementById('selectedMethodBanner').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    });
  });
</script>

<?php render_app_footer('fund'); ?>
