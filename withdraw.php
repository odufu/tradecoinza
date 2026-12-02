<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/app_layout.php';

$user = require_login();
$pdo = db();

$methods = $pdo->query('SELECT * FROM payment_methods WHERE is_active = 1 AND supports_withdrawal = 1 ORDER BY sort_order ASC')->fetchAll();
$methodsById = [];
foreach ($methods as $m) {
    $methodsById[(int)$m['id']] = $m;
}

$selectedMethodId = (int)($_GET['method'] ?? $_POST['method_id'] ?? 0);
$verifiedAt = (int)($_SESSION['secure_area_verified_at'] ?? 0);
$isSecureVerified = (time() - $verifiedAt) < 900; // 15 minutes

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'verify_password') {
        $pwd = (string)($_POST['confirm_password'] ?? '');
        if (!password_verify($pwd, $user['password_hash'])) {
            flash('error', 'Incorrect account password. Please try again.');
        } else {
            $_SESSION['secure_area_verified_at'] = time();
            flash('success', 'Identity confirmed. You may complete your withdrawal.');
        }
        redirect('withdraw.php?method=' . $selectedMethodId);
    } elseif ($action === 'submit_withdrawal') {
        if (!$isSecureVerified) {
            flash('error', 'Please verify your password in Secure Area first.');
            redirect('withdraw.php?method=' . $selectedMethodId);
        }
        $method = $methodsById[$selectedMethodId] ?? null;
        if (!$method) {
            flash('error', 'Please select a valid withdrawal method.');
            redirect('withdraw.php');
        }

        $amount = round((float)($_POST['amount'] ?? 0), 2);
        $walletAddress = trim((string)($_POST['wallet_address'] ?? ''));
        $pin = trim((string)($_POST['withdrawal_pin'] ?? ''));

        if ($amount < (float)$method['min_withdrawal']) {
            flash('error', sprintf('Minimum withdrawal for %s is %s.', $method['name'], money($method['min_withdrawal'])));
            redirect('withdraw.php?method=' . $selectedMethodId);
        }
        if (strlen($walletAddress) < 8) {
            flash('error', 'Please enter a valid destination wallet address.');
            redirect('withdraw.php?method=' . $selectedMethodId);
        }
        if (!empty($user['withdrawal_pin_hash']) && !password_verify($pin, $user['withdrawal_pin_hash'])) {
            flash('error', 'Invalid Withdrawal Security PIN.');
            redirect('withdraw.php?method=' . $selectedMethodId);
        }

        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare('SELECT balance FROM users WHERE id = ? FOR UPDATE');
            $lock->execute([(int)$user['id']]);
            $bal = (float)$lock->fetchColumn();
            if ($bal < $amount) {
                $pdo->rollBack();
                flash('error', 'Insufficient balance for this withdrawal.');
                redirect('withdraw.php?method=' . $selectedMethodId);
            }

            $pdo->prepare('UPDATE users SET balance = balance - ? WHERE id = ?')->execute([$amount, (int)$user['id']]);

            $ref = ref_code('WDR');
            $trackingNum = generate_tracking_number('2');
            $pdo->prepare(
                'INSERT INTO withdrawals (user_id, payment_method_id, method_name, amount, tracking_number, tracking_step, wallet_address, status) VALUES (?, ?, ?, ?, ?, 2, ?, ?)'
            )->execute([(int)$user['id'], $selectedMethodId, $method['name'], $amount, $trackingNum, $walletAddress, 'pending']);

            $pdo->prepare(
                'INSERT INTO transactions (user_id, category, amount, payment_mode, status, reference_code, tracking_number, description) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                (int)$user['id'],
                'withdrawal',
                $amount,
                $method['name'] . ' (' . $method['network'] . ')',
                'pending',
                $ref,
                $trackingNum,
                'Withdrawal to ' . substr($walletAddress, 0, 14) . '...',
            ]);

            $pdo->commit();
            flash('success', sprintf('Withdrawal request of %s submitted! Tracking #%s', money($amount), $trackingNum));
            redirect('track.php?ref=' . urlencode($trackingNum));
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            flash('error', 'Unable to process withdrawal.');
            redirect('withdraw.php?method=' . $selectedMethodId);
        }
    }
}

$totWdStmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM withdrawals WHERE user_id = ? AND status = 'approved'");
$totWdStmt->execute([(int)$user['id']]);
$totalWithdrawn = (float)$totWdStmt->fetchColumn();

$pendWdStmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM withdrawals WHERE user_id = ? AND status = 'pending'");
$pendWdStmt->execute([(int)$user['id']]);
$pendingWithdrawals = (float)$pendWdStmt->fetchColumn();

$selectedMethod = $methodsById[$selectedMethodId] ?? null;
$pageTitle = $selectedMethod ? ($isSecureVerified ? 'Withdrawal Details' : 'Secure Area') : 'Place Withdrawal';
$pageSub = $selectedMethod ? ($isSecureVerified ? 'Complete your withdrawal request' : 'Please confirm your password before continuing') : 'Withdraw funds to your external wallet or bank account';

render_app_header($user, 'withdraw', $pageTitle, $pageSub);
?>

<?php if ($selectedMethod && !$isSecureVerified): ?>
  <!-- Secure Area (Matches assets/withdrawal/desktop (3).png) -->
  <div style="max-width:460px;margin:2rem auto;text-align:center;">
    <div class="banner-balance-icon" style="width:62px;height:62px;border-radius:999px;margin:0 auto 1rem;">
      <?= icon('shield', 'w-7 h-7') ?>
    </div>
    <h2 style="margin:0 0 0.3rem;">Secure Area</h2>
    <p style="margin:0 0 1.4rem;color:var(--text-muted);font-size:0.9rem;">Please confirm your password before continuing</p>

    <div class="card card-pad" style="text-align:left;box-shadow:var(--shadow-md);">
      <form method="post" action="<?= e(url('withdraw.php?method=' . (int)$selectedMethod['id'])) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="verify_password">
        <input type="hidden" name="method_id" value="<?= (int)$selectedMethod['id'] ?>">

        <div class="form-group">
          <label class="form-label" for="confirm_password">Enter Password <span style="color:var(--danger);">*</span></label>
          <input id="confirm_password" name="confirm_password" type="password" class="input" required placeholder="••••••••••••">
        </div>

        <button type="submit" class="btn btn-primary btn-block" style="padding:0.88rem;">
          <?= icon('shield', 'w-4 h-4') ?>
          Confirm Identity
        </button>
      </form>
    </div>
    <p style="margin:0.85rem 0 0;font-size:0.78rem;color:var(--text-soft);">This extra security step helps protect your account</p>
  </div>

<?php elseif ($selectedMethod && $isSecureVerified): ?>
  <!-- Withdrawal Details Form (Matches assets/withdrawal/desktop (1)-(2).png) -->
  <div class="card card-pad" style="max-width:660px;margin:0 auto 1.5rem;box-shadow:var(--shadow-md);">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.2rem;">
      <span class="badge badge-green" style="font-size:0.84rem;padding:0.4rem 0.9rem;">
        <?= e($selectedMethod['name']) ?> (<?= e($selectedMethod['network']) ?>)
      </span>
      <a href="<?= e(url('withdraw.php')) ?>" class="btn btn-ghost btn-sm">Change Method</a>
    </div>

    <form method="post" action="<?= e(url('withdraw.php?method=' . (int)$selectedMethod['id'])) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="submit_withdrawal">
      <input type="hidden" name="method_id" value="<?= (int)$selectedMethod['id'] ?>">

      <div class="form-group">
        <label class="form-label" for="wdAmount">Amount to withdraw</label>
        <div class="input-prefix-wrap">
          <span class="input-prefix">$</span>
          <input id="wdAmount" name="amount" type="number" step="0.01" min="<?= e($selectedMethod['min_withdrawal']) ?>" max="<?= e($user['balance']) ?>" required class="input mono" placeholder="0.00">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="wallet_address"><?= e($selectedMethod['name']) ?> Wallet Address</label>
        <input id="wallet_address" name="wallet_address" type="text" class="input mono" required placeholder="Enter valid <?= e($selectedMethod['name']) ?> address">
      </div>

      <div class="alert alert-warning" style="margin-bottom:1rem;">
        <?= icon('alert', 'w-4 h-4') ?>
        <span>Make sure to enter the correct <?= e($selectedMethod['name']) ?> address. Transfers sent to incorrect addresses cannot be recovered.</span>
      </div>

      <?php if (!empty($user['withdrawal_pin_hash'])): ?>
        <div class="form-group">
          <label class="form-label" for="withdrawal_pin">Withdrawal Security PIN</label>
          <input id="withdrawal_pin" name="withdrawal_pin" type="password" class="input mono" required placeholder="Enter your configured security PIN">
        </div>
      <?php endif; ?>

      <div style="border:1px solid var(--border);border-radius:12px;padding:0.9rem 1rem;margin-bottom:1.15rem;display:flex;align-items:center;gap:0.85rem;background:var(--bg-elevated);">
        <span class="banner-balance-icon" style="color:var(--info);background:var(--info-soft);">
          <?= icon('clock', 'w-5 h-5') ?>
        </span>
        <div>
          <strong style="font-size:0.88rem;">Estimated processing time</strong>
          <div style="font-size:0.82rem;color:var(--text-muted);">Your withdrawal will be processed within 15–30 minutes.</div>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-block" style="padding:0.92rem;font-size:0.98rem;">
        <?= icon('withdraw', 'w-5 h-5') ?>
        Complete Withdrawal Request
      </button>
      <div style="text-align:center;font-size:0.78rem;color:var(--text-soft);margin-top:0.65rem;">
        By proceeding, you confirm that the provided information is correct
      </div>
    </form>
  </div>

<?php else: ?>
  <!-- Step 1: Select Withdrawal Method (Matches assets/withdrawal/desktop (4).png) -->
  <div class="card" style="margin-bottom:1.4rem;">
    <div class="card-pad" style="border-bottom:1px solid var(--border);">
      <h2 style="margin:0;font-size:1.1rem;">Select Withdrawal Method</h2>
    </div>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Method</th>
            <th>Network</th>
            <th>Minimum</th>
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
              <td class="mono" style="color:var(--text-muted);"><?= e(money($m['min_withdrawal'])) ?></td>
              <td style="text-align:right;">
                <a href="<?= e(url('withdraw.php?method=' . (int)$m['id'])) ?>" class="btn btn-accent btn-sm">Withdraw</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="grid grid-3">
    <div class="card card-pad">
      <h3 style="margin:0 0 1rem;font-size:1.05rem;">Withdrawal Process</h3>
      <div class="step-row"><span class="step-num">1</span><div><strong>Select Method</strong><div style="font-size:0.82rem;color:var(--text-muted);">Choose your preferred withdrawal method from the available options.</div></div></div>
      <div class="step-row"><span class="step-num">2</span><div><strong>Enter Details</strong><div style="font-size:0.82rem;color:var(--text-muted);">Provide your withdrawal amount and destination details securely.</div></div></div>
      <div class="step-row"><span class="step-num">3</span><div><strong>Confirmation</strong><div style="font-size:0.82rem;color:var(--text-muted);">Review and confirm your withdrawal request details.</div></div></div>
      <div class="step-row"><span class="step-num">4</span><div><strong>Processing</strong><div style="font-size:0.82rem;color:var(--text-muted);">Your request will be processed according to the method's timeframe.</div></div></div>
    </div>

    <div class="card card-pad" style="display:flex;flex-direction:column;justify-content:space-between;">
      <div>
        <h3 style="margin:0 0 1rem;font-size:1.05rem;">Security Tips</h3>
        <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:0.75rem;font-size:0.84rem;color:var(--text-muted);">
          <li style="display:flex;gap:0.55rem;"><span style="color:var(--accent);"><?= icon('check-circle', 'w-4 h-4') ?></span>Always verify withdrawal addresses before confirming transactions.</li>
          <li style="display:flex;gap:0.55rem;"><span style="color:var(--accent);"><?= icon('check-circle', 'w-4 h-4') ?></span>For crypto withdrawals, confirm network type to avoid loss of funds.</li>
          <li style="display:flex;gap:0.55rem;"><span style="color:var(--accent);"><?= icon('check-circle', 'w-4 h-4') ?></span>Never share your account credentials or PIN with anyone.</li>
          <li style="display:flex;gap:0.55rem;"><span style="color:var(--accent);"><?= icon('check-circle', 'w-4 h-4') ?></span>Enable a Withdrawal PIN in Account Settings for extra safety.</li>
        </ul>
      </div>
      <button type="button" onclick="openCoinzaChat()" class="btn btn-outline btn-sm btn-block" style="margin-top:1rem;color:var(--info);">
        Need help with your withdrawal? Contact support.
      </button>
    </div>

    <div class="card card-pad">
      <h3 style="margin:0 0 1rem;font-size:1.05rem;">Withdrawal Summary</h3>
      <div style="background:var(--bg-elevated);border:1px solid var(--border);border-radius:14px;padding:1rem;margin-bottom:0.85rem;display:flex;justify-content:space-between;align-items:center;">
        <div>
          <div style="font-size:0.82rem;color:var(--text-muted);">Total Withdrawals</div>
          <div class="mono" style="font-size:1.35rem;font-weight:800;margin-top:0.2rem;"><?= e(money($totalWithdrawn)) ?></div>
        </div>
        <span class="banner-balance-icon"><?= icon('check-circle', 'w-5 h-5') ?></span>
      </div>
      <div style="background:var(--bg-elevated);border:1px solid var(--border);border-radius:14px;padding:1rem;margin-bottom:1rem;display:flex;justify-content:space-between;align-items:center;">
        <div>
          <div style="font-size:0.82rem;color:var(--text-muted);">Pending Withdrawals</div>
          <div class="mono" style="font-size:1.35rem;font-weight:800;margin-top:0.2rem;"><?= e(money($pendingWithdrawals)) ?></div>
        </div>
        <span class="banner-balance-icon" style="color:var(--warning);background:var(--warning-soft);"><?= icon('clock', 'w-5 h-5') ?></span>
      </div>
      <a href="<?= e(url('transactions.php?tab=withdrawals')) ?>" class="btn btn-outline btn-block">
        <?= icon('transactions', 'w-4 h-4') ?>
        View Withdrawal History
      </a>
    </div>
  </div>
<?php endif; ?>

<?php render_app_footer('withdraw'); ?>
