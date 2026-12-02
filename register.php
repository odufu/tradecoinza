<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/icons.php';

if ($existing = current_user()) {
    redirect($existing['role'] === 'admin' ? 'admin/index.php' : 'dashboard.php');
}

$refCodePrefill = trim((string)($_GET['ref'] ?? $_POST['referral_code'] ?? ''));
$planPrefill = trim((string)($_GET['plan'] ?? ''));
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $username = preg_replace('/[^a-zA-Z0-9_]/', '', trim((string)($_POST['username'] ?? '')));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $country = trim((string)($_POST['country'] ?? 'United States'));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['password_confirm'] ?? '');

    if ($fullName === '' || strlen($username) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid full name, username (min 3 chars), and email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $pdo = db();
        $dup = $pdo->prepare('SELECT id FROM users WHERE email = ? OR username = ? LIMIT 1');
        $dup->execute([$email, $username]);
        if ($dup->fetch()) {
            $error = 'An account with that email or username already exists.';
        } else {
            $referrerId = null;
            if ($refCodePrefill !== '') {
                $rStmt = $pdo->prepare('SELECT id FROM users WHERE referral_code = ? LIMIT 1');
                $rStmt->execute([$refCodePrefill]);
                $referrerId = $rStmt->fetchColumn() ?: null;
            }

            $myRef = strtoupper(substr($username, 0, 5)) . strtoupper(bin2hex(random_bytes(2)));
            $ins = $pdo->prepare(
                'INSERT INTO users (full_name, username, email, password_hash, role, status, kyc_status, country, balance, referral_code, referred_by, theme_preference, last_seen_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0.00, ?, ?, ?, NOW())'
            );
            $ins->execute([
                $fullName,
                $username,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                'user',
                'active',
                'unverified',
                $country ?: 'United States',
                $myRef,
                $referrerId,
                current_theme(),
            ]);

            $newId = (int)$pdo->lastInsertId();
            $welcomeMsg = $pdo->prepare('INSERT INTO support_messages (user_id, sender_role, sender_name, message, is_read) VALUES (?, ?, ?, ?, 0)');
            $welcomeMsg->execute([$newId, 'admin', 'Coinza Support Desk', 'Welcome to Coinza! Fund your account or select a trading package to start watching daily returns.']);

            $userStmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
            $userStmt->execute([$newId]);
            $newUser = $userStmt->fetch();
            login_user($newUser);

            flash('success', 'Account created! Fund your account or select a trading package to start earning daily returns.');
            if ($planPrefill !== '') {
                redirect('plans.php?select=' . urlencode($planPrefill));
            }
            redirect('dashboard.php');
        }
    }
}

$theme = current_theme();
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= e($theme) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create Account · Coinza</title>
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
        <a href="<?= e(url('login.php')) ?>" class="btn btn-outline btn-sm">Sign In</a>
      </div>
    </div>
  </header>

  <main style="flex:1;display:flex;align-items:center;justify-content:center;padding:2rem 1rem;">
    <div class="card card-pad" style="width:100%;max-width:500px;box-shadow:var(--shadow-lg);">
      <div style="text-align:center;margin-bottom:1.4rem;">
        <span class="badge badge-green">Start in 60 Seconds</span>
        <h1 style="margin:0.65rem 0 0.25rem;font-size:1.6rem;">Create your Coinza account</h1>
        <p style="margin:0;color:var(--text-muted);font-size:0.9rem;">Select trading packages, invest in stocks/bots, and watch daily returns.</p>
      </div>

      <?php if ($error !== ''): ?>
        <div class="alert alert-error">
          <?= icon('alert', 'w-5 h-5') ?>
          <span><?= e($error) ?></span>
        </div>
      <?php endif; ?>

      <form method="post" action="<?= e(url('register.php' . ($planPrefill !== '' ? '?plan=' . urlencode($planPrefill) : ''))) ?>">
        <?= csrf_field() ?>
        <div class="grid grid-2" style="gap:0.85rem;">
          <div class="form-group">
            <label class="form-label" for="full_name">Full Name</label>
            <input id="full_name" name="full_name" type="text" class="input" required value="<?= e($_POST['full_name'] ?? '') ?>" placeholder="Joel Odufu">
          </div>
          <div class="form-group">
            <label class="form-label" for="username">Username</label>
            <input id="username" name="username" type="text" class="input" required value="<?= e($_POST['username'] ?? '') ?>" placeholder="joelodufu">
          </div>
        </div>

        <div class="grid grid-2" style="gap:0.85rem;">
          <div class="form-group">
            <label class="form-label" for="email">Email Address</label>
            <input id="email" name="email" type="email" class="input" required value="<?= e($_POST['email'] ?? '') ?>" placeholder="you@domain.com">
          </div>
          <div class="form-group">
            <label class="form-label" for="country">Country</label>
            <input id="country" name="country" type="text" class="input" value="<?= e($_POST['country'] ?? 'United States') ?>">
          </div>
        </div>

        <div class="grid grid-2" style="gap:0.85rem;">
          <div class="form-group">
            <label class="form-label" for="password">Password</label>
            <input id="password" name="password" type="password" class="input" required minlength="8" placeholder="Min 8 characters">
          </div>
          <div class="form-group">
            <label class="form-label" for="password_confirm">Confirm Password</label>
            <input id="password_confirm" name="password_confirm" type="password" class="input" required minlength="8" placeholder="Repeat password">
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="referral_code">Referral Code (Optional)</label>
          <input id="referral_code" name="referral_code" type="text" class="input" value="<?= e($refCodePrefill) ?>" placeholder="Enter invite code">
        </div>

        <button type="submit" class="btn btn-primary btn-block" style="margin-top:0.5rem;">
          <?= icon('zap', 'w-4 h-4') ?>
          Create Account &amp; Enter Portfolio
        </button>
      </form>

      <div style="margin-top:1.25rem;text-align:center;font-size:0.88rem;color:var(--text-muted);">
        Already have an account? <a href="<?= e(url('login.php')) ?>" style="color:var(--accent);font-weight:700;">Sign in</a>
      </div>
    </div>
  </main>
</div>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
