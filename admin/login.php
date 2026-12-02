<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/icons.php';

if ($existing = current_user()) {
    if (($existing['role'] ?? 'user') === 'admin') {
        redirect('admin/index.php');
    }
}

$error = '';
$lockUntil = (int)($_SESSION['admin_lock_until'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (time() < $lockUntil) {
        $wait = $lockUntil - time();
        $error = "Too many failed attempts. Try again in {$wait} seconds.";
    } else {
        $login = trim((string)($_POST['admin_login'] ?? ''));
        $password = (string)($_POST['admin_password'] ?? '');

        if ($login === '' || $password === '') {
            $error = 'Enter your administrator username/email and password.';
        } else {
            $stmt = db()->prepare("SELECT * FROM users WHERE (email = ? OR username = ?) AND role = 'admin' LIMIT 1");
            $stmt->execute([$login, $login]);
            $adminUser = $stmt->fetch();

            if (!$adminUser || !password_verify($password, $adminUser['password_hash'])) {
                $fails = (int)($_SESSION['admin_login_fails'] ?? 0) + 1;
                $_SESSION['admin_login_fails'] = $fails;
                if ($fails >= 5) {
                    $_SESSION['admin_lock_until'] = time() + 60;
                    $_SESSION['admin_login_fails'] = 0;
                }
                $error = 'Invalid administrator credentials.';
            } elseif ($adminUser['status'] !== 'active') {
                $error = 'Administrator account is disabled.';
            } else {
                unset($_SESSION['admin_login_fails'], $_SESSION['admin_lock_until']);
                login_user($adminUser);
                flash('success', 'Signed in to Coinza Admin Console.');
                redirect('admin/index.php');
            }
        }
    }
}

$theme = current_theme();
$flashes = consume_flashes();
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= e($theme) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Console Login · Coinza</title>
  <link rel="stylesheet" href="<?= e(url('assets/css/theme.css')) ?>">
  <script>
    window.COINZA_BASE_URL = <?= json_encode(BASE_URL) ?>;
    (function(){
      var t = localStorage.getItem('coinza_theme');
      if (t === 'dark' || t === 'light') document.documentElement.setAttribute('data-theme', t);
    })();
  </script>
</head>
<body>
<div style="min-height:100vh;display:flex;flex-direction:column;">
  <header class="public-nav">
    <div class="container" style="height:68px;display:flex;align-items:center;justify-content:space-between;">
      <a href="<?= e(url('index.php')) ?>" style="display:inline-flex;align-items:center;">
        <?= brand_logo_html('Coinza', '38px') ?>
      </a>
      <div style="display:flex;align-items:center;gap:0.7rem;">
        <button type="button" class="icon-btn" data-toggle-theme aria-label="Toggle theme">
          <span data-theme-icon-sun><?= icon('sun', 'w-4 h-4') ?></span>
          <span data-theme-icon-moon style="display:none;"><?= icon('moon', 'w-4 h-4') ?></span>
        </button>
        <a href="<?= e(url('index.php')) ?>" class="btn btn-outline btn-sm">Public Portfolio</a>
      </div>
    </div>
  </header>

  <main style="flex:1;display:flex;align-items:center;justify-content:center;padding:2rem 1rem;">
    <div class="card card-pad" style="width:100%;max-width:440px;box-shadow:var(--shadow-lg);border-color:var(--border-strong);">
      <div style="text-align:center;margin-bottom:1.5rem;">
        <div class="banner-balance-icon" style="width:54px;height:54px;border-radius:16px;margin:0 auto 0.8rem;">
          <?= icon('shield', 'w-6 h-6') ?>
        </div>
        <span class="badge badge-green">Restricted Access · Admin Console</span>
        <h1 style="margin:0.65rem 0 0.25rem;font-size:1.55rem;">Administrator Sign In</h1>
        <p style="margin:0;color:var(--text-muted);font-size:0.88rem;">Monitor users, investments, daily returns, reviews, and landing page CMS.</p>
      </div>

      <?php foreach ($flashes as $type => $msg): ?>
        <div class="alert alert-<?= e($type === 'error' ? 'error' : 'success') ?>">
          <span><?= e($msg) ?></span>
        </div>
      <?php endforeach; ?>

      <?php if ($error !== ''): ?>
        <div class="alert alert-error">
          <?= icon('alert', 'w-5 h-5') ?>
          <span><?= e($error) ?></span>
        </div>
      <?php endif; ?>

      <form method="post" action="<?= e(url('admin/login.php')) ?>">
        <?= csrf_field() ?>
        <div class="form-group">
          <label class="form-label" for="admin_login">Admin Username or Email</label>
          <input id="admin_login" name="admin_login" type="text" class="input mono" required value="<?= e($_POST['admin_login'] ?? '') ?>" placeholder="cz_root_admin or console@coinza.io" autocomplete="username">
        </div>
        <div class="form-group">
          <label class="form-label" for="admin_password">Admin Password</label>
          <input id="admin_password" name="admin_password" type="password" class="input" required placeholder="••••••••••••" autocomplete="current-password">
        </div>
        <button type="submit" class="btn btn-primary btn-block" style="margin-top:0.5rem;">
          <?= icon('lock', 'w-4 h-4') ?>
          Enter Admin Console
        </button>
      </form>

      <div style="margin-top:1.35rem;text-align:center;font-size:0.84rem;color:var(--text-soft);">
        Looking for trader login? <a href="<?= e(url('login.php')) ?>" style="color:var(--accent);font-weight:700;">Trader Sign In</a>
      </div>
    </div>
  </main>
</div>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
