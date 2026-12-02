<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin_layout.php';

$admin = require_admin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');
    $uid = (int)($_POST['user_id'] ?? 0);

    if ($uid > 0 && $action === 'adjust_balance') {
        $mode = $_POST['adjust_type'] === 'debit' ? 'debit' : 'credit';
        $amount = round((float)($_POST['amount'] ?? 0), 2);
        $note = trim((string)($_POST['note'] ?? 'Admin balance adjustment'));

        if ($amount <= 0) {
            flash('error', 'Amount must be greater than zero.');
        } else {
            $pdo->beginTransaction();
            try {
                $lock = $pdo->prepare('SELECT balance FROM users WHERE id = ? FOR UPDATE');
                $lock->execute([$uid]);
                $bal = (float)$lock->fetchColumn();
                $newBal = $mode === 'credit' ? $bal + $amount : max(0.0, $bal - $amount);

                $pdo->prepare('UPDATE users SET balance = ? WHERE id = ?')->execute([$newBal, $uid]);
                $pdo->prepare(
                    'INSERT INTO transactions (user_id, category, amount, payment_mode, status, reference_code, description) VALUES (?, ?, ?, ?, ?, ?, ?)'
                )->execute([$uid, 'adjustment', $amount, 'Admin ' . ucfirst($mode), 'completed', ref_code('ADM'), $note]);
                $pdo->commit();
                flash('success', sprintf('Successfully %sed %s for user #%d.', $mode, money($amount), $uid));
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                flash('error', 'Could not adjust balance.');
            }
        }
        redirect('admin/users.php');
    } elseif ($uid > 0 && $action === 'kyc_decision') {
        $decision = $_POST['decision'] === 'verified' ? 'verified' : 'rejected';
        $pdo->prepare('UPDATE users SET kyc_status = ? WHERE id = ?')->execute([$decision, $uid]);
        flash('success', "KYC status updated to {$decision}.");
        redirect('admin/users.php');
    } elseif ($uid > 0 && $action === 'toggle_status') {
        $nextStatus = $_POST['next_status'] === 'suspended' ? 'suspended' : 'active';
        if ($uid === (int)$admin['id']) {
            flash('error', 'Cannot suspend your own admin account.');
        } else {
            $pdo->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$nextStatus, $uid]);
            flash('success', "User status changed to {$nextStatus}.");
        }
        redirect('admin/users.php');
    } elseif ($uid > 0 && $action === 'toggle_role') {
        $nextRole = $_POST['next_role'] === 'admin' ? 'admin' : 'user';
        if ($uid === (int)$admin['id']) {
            flash('error', 'Cannot demote your own current session.');
        } else {
            $pdo->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$nextRole, $uid]);
            flash('success', "User role updated to {$nextRole}.");
        }
        redirect('admin/users.php');
    }
}

$q = trim((string)($_GET['q'] ?? ''));
$kycFilter = (string)($_GET['kyc'] ?? '');

$sql = 'SELECT * FROM users WHERE 1=1';
$params = [];
if ($q !== '') {
    $sql .= ' AND (full_name LIKE ? OR username LIKE ? OR email LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
if (in_array($kycFilter, ['unverified', 'pending', 'verified', 'rejected'], true)) {
    $sql .= ' AND kyc_status = ?';
    $params[] = $kycFilter;
}
$sql .= ' ORDER BY id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

render_admin_header($admin, 'users', 'Users & KYC Management', 'Monitor trader accounts, adjust balances, and verify KYC submissions');
?>

<div class="card card-pad" style="margin-bottom:1.25rem;">
  <form method="get" action="<?= e(url('admin/users.php')) ?>" style="display:flex;gap:0.75rem;flex-wrap:wrap;align-items:center;">
    <input type="text" name="q" value="<?= e($q) ?>" class="input" style="max-width:300px;" placeholder="Search name, email, username...">
    <select name="kyc" class="select" style="max-width:190px;">
      <option value="">All KYC Statuses</option>
      <option value="pending" <?= $kycFilter === 'pending' ? 'selected' : '' ?>>Pending KYC</option>
      <option value="verified" <?= $kycFilter === 'verified' ? 'selected' : '' ?>>Verified KYC</option>
      <option value="unverified" <?= $kycFilter === 'unverified' ? 'selected' : '' ?>>Unverified</option>
      <option value="rejected" <?= $kycFilter === 'rejected' ? 'selected' : '' ?>>Rejected</option>
    </select>
    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    <a href="<?= e(url('admin/users.php')) ?>" class="btn btn-outline btn-sm">Reset</a>
  </form>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th>User</th>
          <th>Balance / Profit</th>
          <th>KYC</th>
          <th>Status / Role</th>
          <th>Balance Adjustment</th>
          <th style="text-align:right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td>
              <div style="display:flex;align-items:center;gap:0.65rem;">
                <?= user_avatar_html($u, 'avatar-sm', false) ?>
                <div>
                  <strong><?= e($u['full_name']) ?></strong>
                  <div style="font-size:0.78rem;color:var(--text-muted);" class="mono">@<?= e($u['username']) ?> · <?= e($u['email']) ?></div>
                </div>
              </div>
            </td>
            <td>
              <div class="mono" style="font-weight:800;"><?= e(money($u['balance'])) ?></div>
              <div class="mono" style="font-size:0.78rem;color:var(--accent);">Profit: <?= e(money($u['total_profit'])) ?></div>
            </td>
            <td>
              <span class="badge <?= $u['kyc_status'] === 'verified' ? 'badge-green' : ($u['kyc_status'] === 'pending' ? 'badge-amber' : 'badge-muted') ?>">
                <?= e(ucfirst($u['kyc_status'])) ?>
              </span>
              <?php if (!empty($u['kyc_document_path'])): ?>
                <div style="margin-top:0.3rem;">
                  <a href="<?= e(asset_url($u['kyc_document_path'])) ?>" target="_blank" style="font-size:0.75rem;color:var(--info);text-decoration:underline;">View ID Doc</a>
                </div>
              <?php endif; ?>
              <?php if ($u['kyc_status'] === 'pending'): ?>
                <div style="display:flex;gap:0.3rem;margin-top:0.35rem;">
                  <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="kyc_decision">
                    <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                    <input type="hidden" name="decision" value="verified">
                    <button type="submit" class="btn btn-primary btn-sm" style="padding:0.2rem 0.5rem;font-size:0.72rem;">Approve</button>
                  </form>
                  <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="kyc_decision">
                    <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                    <input type="hidden" name="decision" value="rejected">
                    <button type="submit" class="btn btn-danger btn-sm" style="padding:0.2rem 0.5rem;font-size:0.72rem;">Reject</button>
                  </form>
                </div>
              <?php endif; ?>
            </td>
            <td>
              <span class="badge <?= $u['status'] === 'active' ? 'badge-green' : 'badge-red' ?>"><?= e(ucfirst($u['status'])) ?></span>
              <span class="badge badge-blue"><?= e(strtoupper($u['role'])) ?></span>
            </td>
            <td>
              <form method="post" style="display:flex;gap:0.35rem;align-items:center;flex-wrap:wrap;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="adjust_balance">
                <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                <select name="adjust_type" class="select" style="width:82px;padding:0.35rem;font-size:0.78rem;">
                  <option value="credit">+ Credit</option>
                  <option value="debit">- Debit</option>
                </select>
                <input type="number" step="0.01" min="1" name="amount" class="input mono" style="width:92px;padding:0.35rem;font-size:0.78rem;" placeholder="100" required>
                <button type="submit" class="btn btn-outline btn-sm" style="padding:0.35rem 0.65rem;">Apply</button>
              </form>
            </td>
            <td style="text-align:right;">
              <div style="display:inline-flex;gap:0.35rem;">
                <form method="post">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="toggle_status">
                  <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                  <input type="hidden" name="next_status" value="<?= $u['status'] === 'active' ? 'suspended' : 'active' ?>">
                  <button type="submit" class="btn btn-outline btn-sm"><?= $u['status'] === 'active' ? 'Suspend' : 'Activate' ?></button>
                </form>
                <form method="post">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="toggle_role">
                  <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                  <input type="hidden" name="next_role" value="<?= $u['role'] === 'admin' ? 'user' : 'admin' ?>">
                  <button type="submit" class="btn btn-ghost btn-sm"><?= $u['role'] === 'admin' ? 'Set User' : 'Make Admin' ?></button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php render_admin_footer(); ?>
