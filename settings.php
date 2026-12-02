<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/app_layout.php';

$user = require_login();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'profile') {
        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $country = trim((string)($_POST['country'] ?? ''));
        $themePref = ($_POST['theme_preference'] ?? 'dark') === 'light' ? 'light' : 'dark';
        $avatarPath = $user['avatar_path'] ?? null;

        if (!empty($_POST['remove_avatar'])) {
            $avatarPath = null;
        } elseif (!empty($_FILES['avatar_file']['name'])) {
            $upErr = '';
            $uploaded = save_uploaded_image($_FILES['avatar_file'], 'avatars', $upErr, false);
            if ($uploaded) {
                $avatarPath = $uploaded;
            } else {
                flash('error', 'Profile picture upload failed: ' . $upErr);
                redirect('settings.php');
            }
        }

        if ($fullName === '') {
            flash('error', 'Full name cannot be empty.');
        } else {
            $pdo->prepare('UPDATE users SET full_name = ?, phone = ?, country = ?, theme_preference = ?, avatar_path = ? WHERE id = ?')
                ->execute([$fullName, $phone, $country, $themePref, $avatarPath, (int)$user['id']]);
            setcookie('coinza_theme', $themePref, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax']);
            flash('success', 'Profile picture & preferences updated.');
        }
        redirect('settings.php');
    } elseif ($action === 'password') {
        $cur = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $conf = (string)($_POST['confirm_password'] ?? '');

        if (!password_verify($cur, $user['password_hash'])) {
            flash('error', 'Current password is incorrect.');
        } elseif (strlen($new) < 8 || $new !== $conf) {
            flash('error', 'New password must be at least 8 characters and match confirmation.');
        } else {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($new, PASSWORD_DEFAULT), (int)$user['id']]);
            flash('success', 'Password changed successfully.');
        }
        redirect('settings.php');
    } elseif ($action === 'pin') {
        $pin = trim((string)($_POST['withdrawal_pin'] ?? ''));
        if (!preg_match('/^\d{4,6}$/', $pin)) {
            flash('error', 'Withdrawal PIN must be 4 to 6 digits.');
        } else {
            $pdo->prepare('UPDATE users SET withdrawal_pin_hash = ? WHERE id = ?')
                ->execute([password_hash($pin, PASSWORD_DEFAULT), (int)$user['id']]);
            flash('success', 'Withdrawal Security PIN saved.');
        }
        redirect('settings.php');
    } elseif ($action === 'kyc') {
        $idType = trim((string)($_POST['kyc_id_type'] ?? 'National ID'));
        $idNumber = trim((string)($_POST['kyc_id_number'] ?? ''));
        $err = '';
        $docPath = save_uploaded_image($_FILES['kyc_document'] ?? [], 'kyc', $err, true);
        if (!$docPath) {
            flash('error', $err ?: 'Please upload a valid KYC document image or PDF.');
        } elseif ($idNumber === '') {
            flash('error', 'Please enter your document ID number.');
        } else {
            $pdo->prepare('UPDATE users SET kyc_status = ?, kyc_id_type = ?, kyc_id_number = ?, kyc_document_path = ? WHERE id = ?')
                ->execute(['pending', $idType, $idNumber, $docPath, (int)$user['id']]);
            flash('success', 'KYC documents submitted for administrator review.');
        }
        redirect('settings.php#kyc');
    }
}

render_app_header($user, 'settings', 'Account Settings', 'Manage your profile, theme, security PIN, and KYC verification');
?>

<div class="grid grid-2" style="margin-bottom:1.35rem;">
  <div class="card card-pad">
    <h3 style="margin:0 0 1rem;">Profile Picture &amp; Preferences</h3>
    <form method="post" action="<?= e(url('settings.php')) ?>" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="profile">
      <div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap;margin-bottom:1.1rem;padding:0.85rem;border:1px solid var(--border);border-radius:14px;background:var(--bg-elevated);">
        <?= user_avatar_html($user, '', false) ?>
        <div style="flex:1;min-width:180px;">
          <label class="form-label" style="margin-bottom:0.35rem;">Change Profile Picture (JPG, PNG, WEBP)</label>
          <input type="file" name="avatar_file" accept=".jpg,.jpeg,.png,.webp" class="input" style="padding:0.45rem 0.65rem;">
          <?php if (!empty($user['avatar_path'])): ?>
            <label style="display:inline-flex;align-items:center;gap:0.4rem;font-size:0.8rem;color:var(--text-muted);margin-top:0.4rem;">
              <input type="checkbox" name="remove_avatar" value="1"> Remove current photo
            </label>
          <?php endif; ?>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Full Name</label>
        <input type="text" name="full_name" class="input" required value="<?= e($user['full_name']) ?>">
      </div>
      <div class="grid grid-2" style="gap:0.85rem;">
        <div class="form-group">
          <label class="form-label">Phone</label>
          <input type="text" name="phone" class="input" value="<?= e($user['phone']) ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Country</label>
          <input type="text" name="country" class="input" value="<?= e($user['country']) ?>">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Default Theme</label>
        <select name="theme_preference" class="select">
          <option value="dark" <?= $user['theme_preference'] === 'dark' ? 'selected' : '' ?>>Coinza Dark Mode</option>
          <option value="light" <?= $user['theme_preference'] === 'light' ? 'selected' : '' ?>>Coinza Light Mode</option>
        </select>
      </div>
      <button type="submit" class="btn btn-primary">Save Profile</button>
    </form>
  </div>

  <div class="card card-pad">
    <h3 style="margin:0 0 1rem;">Security &amp; Withdrawal PIN</h3>
    <form method="post" action="<?= e(url('settings.php')) ?>" style="margin-bottom:1.5rem;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="password">
      <div class="form-group">
        <label class="form-label">Current Password</label>
        <input type="password" name="current_password" class="input" required>
      </div>
      <div class="grid grid-2" style="gap:0.85rem;">
        <div class="form-group">
          <label class="form-label">New Password</label>
          <input type="password" name="new_password" class="input" minlength="8" required>
        </div>
        <div class="form-group">
          <label class="form-label">Confirm Password</label>
          <input type="password" name="confirm_password" class="input" minlength="8" required>
        </div>
      </div>
      <button type="submit" class="btn btn-outline">Update Password</button>
    </form>

    <form method="post" action="<?= e(url('settings.php')) ?>" style="border-top:1px solid var(--border);padding-top:1.1rem;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="pin">
      <div class="form-group">
        <label class="form-label">Withdrawal Security PIN (4–6 digits) <?= !empty($user['withdrawal_pin_hash']) ? '<span class="badge badge-green">Enabled</span>' : '<span class="badge badge-muted">Optional</span>' ?></label>
        <input type="password" name="withdrawal_pin" pattern="\d{4,6}" class="input mono" required placeholder="e.g. 4829">
      </div>
      <button type="submit" class="btn btn-outline">Set Withdrawal PIN</button>
    </form>
  </div>
</div>

<div id="kyc" class="card card-pad">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.8rem;margin-bottom:1rem;">
    <div>
      <h3 style="margin:0;">KYC Identity Verification</h3>
      <p style="margin:0.2rem 0 0;color:var(--text-muted);font-size:0.86rem;">Verify your identity to unlock higher limits and priority withdrawal settlement.</p>
    </div>
    <span class="badge <?= $user['kyc_status'] === 'verified' ? 'badge-green' : ($user['kyc_status'] === 'pending' ? 'badge-amber' : 'badge-muted') ?>">
      Status: <?= e(ucfirst($user['kyc_status'])) ?>
    </span>
  </div>

  <?php if ($user['kyc_status'] === 'verified'): ?>
    <div class="alert alert-success" style="margin-bottom:0;">
      <?= icon('check-circle', 'w-5 h-5') ?>
      <span>Your account identity is verified.</span>
    </div>
  <?php else: ?>
    <form method="post" action="<?= e(url('settings.php#kyc')) ?>" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="kyc">
      <div class="grid grid-3" style="gap:0.85rem;">
        <div class="form-group">
          <label class="form-label">Document Type</label>
          <select name="kyc_id_type" class="select">
            <option value="Passport">International Passport</option>
            <option value="National ID">National ID Card</option>
            <option value="Driver License">Driver's License</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Document Number</label>
          <input type="text" name="kyc_id_number" class="input mono" required value="<?= e($user['kyc_id_number'] ?? '') ?>" placeholder="ID-9482012">
        </div>
        <div class="form-group">
          <label class="form-label">Upload Front Image / PDF</label>
          <input type="file" name="kyc_document" accept=".jpg,.jpeg,.png,.webp,.pdf" class="input" required>
        </div>
      </div>
      <button type="submit" class="btn btn-primary">Submit KYC Verification</button>
    </form>
  <?php endif; ?>
</div>

<?php render_app_footer('settings'); ?>
