<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin_layout.php';

$admin = require_admin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'update_credentials') {
        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $username = preg_replace('/[^a-zA-Z0-9_]/', '', trim((string)($_POST['username'] ?? '')));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));

        if ($fullName === '' || strlen($username) < 4 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Enter a valid full name, username (min 4 chars), and email address.');
            redirect('admin/settings.php');
        }

        $dup = $pdo->prepare('SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ? LIMIT 1');
        $dup->execute([$username, $email, (int)$admin['id']]);
        if ($dup->fetch()) {
            flash('error', 'That username or email is already used by another account.');
            redirect('admin/settings.php');
        }

        $avatarPath = $admin['avatar_path'] ?? null;
        if (!empty($_POST['remove_avatar'])) {
            $avatarPath = null;
        } elseif (!empty($_FILES['avatar_file']['name'])) {
            $upErr = '';
            $uploaded = save_uploaded_image($_FILES['avatar_file'], 'avatars', $upErr, false);
            if ($uploaded) {
                $avatarPath = $uploaded;
            } else {
                flash('error', 'Avatar upload failed: ' . $upErr);
                redirect('admin/settings.php');
            }
        }

        $pdo->prepare('UPDATE users SET full_name = ?, username = ?, email = ?, avatar_path = ? WHERE id = ?')
            ->execute([$fullName, $username, $email, $avatarPath, (int)$admin['id']]);
        flash('success', 'Admin Console login identity updated.');
        redirect('admin/settings.php');
    } elseif ($action === 'update_password') {
        $cur = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $conf = (string)($_POST['confirm_password'] ?? '');

        if (!password_verify($cur, $admin['password_hash'])) {
            flash('error', 'Current administrator password is incorrect.');
        } elseif (strlen($new) < 10 || $new !== $conf) {
            flash('error', 'New admin password must be at least 10 characters and match confirmation.');
        } else {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($new, PASSWORD_DEFAULT), (int)$admin['id']]);
            flash('success', 'Administrator password updated cleanly.');
        }
        redirect('admin/settings.php');
    }
}

render_admin_header($admin, 'settings', 'Admin Security & Credentials', 'Manage the unique administrator login username, email, and console password');
?>

<div class="grid grid-2">
  <div class="card card-pad">
    <h3 style="margin:0 0 1rem;">Unique Admin Login Identity</h3>
    <form method="post" action="<?= e(url('admin/settings.php')) ?>" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_credentials">
      <div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap;margin-bottom:1rem;padding:0.85rem;border:1px solid var(--border);border-radius:14px;background:var(--bg-elevated);">
        <?= user_avatar_html($admin, '', false) ?>
        <div style="flex:1;min-width:180px;">
          <label class="form-label" style="margin-bottom:0.35rem;">Admin Profile Picture</label>
          <input type="file" name="avatar_file" accept=".jpg,.jpeg,.png,.webp" class="input" style="padding:0.45rem 0.65rem;">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Administrator Name</label>
        <input type="text" name="full_name" class="input" required value="<?= e($admin['full_name']) ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Unique Admin Username</label>
        <input type="text" name="username" class="input mono" required minlength="4" value="<?= e($admin['username']) ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Admin Console Email</label>
        <input type="email" name="email" class="input mono" required value="<?= e($admin['email']) ?>">
      </div>
      <button type="submit" class="btn btn-primary">Save Admin Login</button>
    </form>
  </div>

  <div class="card card-pad">
    <h3 style="margin:0 0 1rem;">Change Admin Password</h3>
    <form method="post" action="<?= e(url('admin/settings.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_password">
      <div class="form-group">
        <label class="form-label">Current Password</label>
        <input type="password" name="current_password" class="input" required>
      </div>
      <div class="form-group">
        <label class="form-label">New Password (min 10 chars)</label>
        <input type="password" name="new_password" class="input" minlength="10" required>
      </div>
      <div class="form-group">
        <label class="form-label">Confirm New Password</label>
        <input type="password" name="confirm_password" class="input" minlength="10" required>
      </div>
      <button type="submit" class="btn btn-outline">Update Admin Password</button>
    </form>
  </div>
</div>

<?php render_admin_footer(); ?>
