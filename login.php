<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/icons.php';

if ($existing = current_user()) {
    redirect($existing['role'] === 'admin' ? 'admin/index.php' : 'dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $login = trim((string)($_POST['login'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($login === '' || $password === '') {
        $error = 'Please enter your email/username and password.';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ? OR username = ? LIMIT 1');
        $stmt->execute([$login, $login]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $error = 'Invalid credentials. Please check your login details.';
        } elseif (($user['role'] ?? 'user') === 'admin') {
            $error = 'Administrator accounts must sign in through the dedicated Admin Console portal.';
        } elseif ($user['status'] !== 'active') {
            $error = 'This account is currently suspended. Contact Coinza support.';
        } else {
            login_user($user);
            flash('success', 'Welcome back, ' . $user['full_name'] . '!');
            redirect('dashboard.php');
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
  <title>Sign In · Coinza</title>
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
        <a href="<?= e(url('register.php')) ?>" class="btn btn-primary btn-sm">Create Account</a>
      </div>
    </div>
  </header>

  <main style="flex:1;display:flex;align-items:center;justify-content:center;padding:2rem 1rem;">
    <div class="card card-pad" style="width:100%;max-width:440px;box-shadow:var(--shadow-lg);">
      <div style="text-align:center;margin-bottom:1.5rem;">
        <span class="badge badge-green">Your Crypto. Your Control.</span>
        <h1 style="margin:0.65rem 0 0.25rem;font-size:1.6rem;">Sign in to Coinza</h1>
        <p style="margin:0;color:var(--text-muted);font-size:0.9rem;">Access your portfolio, trading packages, and daily returns.</p>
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

      <form method="post" action="<?= e(url('login.php')) ?>">
        <?= csrf_field() ?>
        <div class="form-group">
          <label class="form-label" for="login">Email or Username</label>
          <input id="login" name="login" type="text" class="input" required value="<?= e($_POST['login'] ?? '') ?>" placeholder="you@domain.com or username">
        </div>
        <div class="form-group">
          <label class="form-label" for="password">Password</label>
          <input id="password" name="password" type="password" class="input" required placeholder="••••••••••••">
        </div>
        <button type="submit" class="btn btn-primary btn-block" style="margin-top:0.5rem;">
          <?= icon('lock', 'w-4 h-4') ?>
          Sign In to Portfolio
        </button>
      </form>

      <div style="margin-top:1.35rem;text-align:center;font-size:0.88rem;color:var(--text-muted);">
        New to Coinza? <a href="<?= e(url('register.php')) ?>" style="color:var(--accent);font-weight:700;">Create free account</a>
      </div>
    </div>
  </main>
</div>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
