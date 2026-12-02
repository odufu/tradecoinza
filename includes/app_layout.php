<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/icons.php';

function render_app_header(array $user, string $activeNav, string $pageTitle, string $pageSubtitle): void
{
    $theme = current_theme($user);
    $settings = get_landing_settings(db());
    $siteName = $settings['site_name'] ?? 'Coinza';
    $userInitials = initials($user['full_name']);
    $kycStatus = $user['kyc_status'] ?? 'unverified';
    $kycBadgeClass = match ($kycStatus) {
        'verified' => 'badge-green',
        'pending'  => 'badge-amber',
        'rejected' => 'badge-red',
        default    => 'badge-muted',
    };

    $mainNav = [
        ['key' => 'dashboard',    'label' => 'Dashboard',    'href' => 'dashboard.php',    'icon' => 'home'],
        ['key' => 'fund',         'label' => 'Fund Account', 'href' => 'fund.php',         'icon' => 'deposit'],
        ['key' => 'transactions', 'label' => 'Transactions', 'href' => 'transactions.php', 'icon' => 'transactions'],
        ['key' => 'withdraw',     'label' => 'Withdraw',     'href' => 'withdraw.php',     'icon' => 'withdraw'],
    ];

    $investNav = [
        ['key' => 'plans',        'label' => 'Investment Plans', 'href' => 'plans.php',        'icon' => 'plans'],
        ['key' => 'stocks',       'label' => 'Purchase Stocks',  'href' => 'stocks.php',       'icon' => 'stocks'],
        ['key' => 'copy-trading', 'label' => 'Copy Trading',     'href' => 'copy-trading.php', 'icon' => 'copy'],
        ['key' => 'bots',         'label' => 'AI Trading Bots',  'href' => 'bots.php',         'icon' => 'bot'],
        ['key' => 'investments',  'label' => 'My Investments',   'href' => 'investments.php',  'icon' => 'folder'],
        ['key' => 'profits',      'label' => 'Profit History',   'href' => 'profits.php',      'icon' => 'trending-up'],
    ];

    $accountNav = [
        ['key' => 'referrals', 'label' => 'Referrals',        'href' => 'referrals.php', 'icon' => 'users'],
        ['key' => 'settings',  'label' => 'Account Settings', 'href' => 'settings.php',  'icon' => 'settings'],
    ];

    $flashes = consume_flashes();
    ?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= e($theme) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> · <?= e($siteName) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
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
<div class="app-shell">
  <div id="sidebarBackdrop" class="sidebar-backdrop"></div>

  <aside id="appSidebar" class="app-sidebar">
    <div class="sidebar-head">
      <a href="<?= e(url('index.php')) ?>" title="<?= e($siteName) ?> Home" style="display:inline-flex;align-items:center;">
        <?= brand_logo_html($siteName, '38px') ?>
      </a>
    </div>

    <div class="sidebar-profile-card">
      <div style="margin-bottom:0.55rem;">
        <?= user_avatar_html($user, '', true) ?>
      </div>
      <div style="font-weight:700;font-size:0.95rem;"><?= e($user['full_name']) ?></div>
      <div style="margin-top:0.2rem;">
        <span class="badge badge-green">online</span>
      </div>
      <div class="sidebar-balance-box">
        <div class="banner-balance-icon" style="width:32px;height:32px;">
          <?= icon('wallet', 'w-4 h-4') ?>
        </div>
        <div>
          <div style="font-size:0.72rem;color:var(--text-soft);">Balance</div>
          <div class="mono" style="font-weight:800;font-size:0.95rem;"><?= e(money($user['balance'])) ?></div>
        </div>
      </div>
    </div>

    <nav class="sidebar-nav" aria-label="User navigation">
      <div class="sidebar-section-label">Main</div>
      <?php foreach ($mainNav as $item): ?>
        <a href="<?= e(url($item['href'])) ?>" class="nav-item <?= $activeNav === $item['key'] ? 'active' : '' ?>">
          <?= icon($item['icon'], 'w-4 h-4') ?>
          <span><?= e($item['label']) ?></span>
        </a>
      <?php endforeach; ?>

      <div class="sidebar-section-label">Investments</div>
      <?php foreach ($investNav as $item): ?>
        <a href="<?= e(url($item['href'])) ?>" class="nav-item <?= $activeNav === $item['key'] ? 'active' : '' ?>">
          <?= icon($item['icon'], 'w-4 h-4') ?>
          <span><?= e($item['label']) ?></span>
        </a>
      <?php endforeach; ?>

      <div class="sidebar-section-label">Account</div>
      <?php foreach ($accountNav as $item): ?>
        <a href="<?= e(url($item['href'])) ?>" class="nav-item <?= $activeNav === $item['key'] ? 'active' : '' ?>">
          <?= icon($item['icon'], 'w-4 h-4') ?>
          <span><?= e($item['label']) ?></span>
        </a>
      <?php endforeach; ?>

      <?php if (($user['role'] ?? '') === 'admin'): ?>
        <div class="sidebar-section-label">Administration</div>
        <a href="<?= e(url('admin/index.php')) ?>" class="nav-item" style="color:var(--accent);">
          <?= icon('sliders', 'w-4 h-4') ?>
          <span>Admin Console</span>
        </a>
      <?php endif; ?>
    </nav>
  </aside>

  <div class="app-main">
    <header class="app-topbar">
      <button type="button" class="icon-btn mobile-menu-btn" data-open-sidebar aria-label="Open menu">
        <?= icon('menu', 'w-5 h-5') ?>
      </button>

      <div style="display:flex;align-items:center;gap:0.65rem;">
        <a href="<?= e(url('index.php')) ?>" class="btn btn-ghost btn-sm" style="display:inline-flex;">
          <?= icon('trending-up', 'w-4 h-4') ?>
          <span class="topbar-home-text">General Portfolio</span>
        </a>
      </div>

      <div class="topbar-right">
        <button type="button" class="icon-btn" data-toggle-theme title="Toggle Light / Dark mode" aria-label="Toggle theme">
          <span data-theme-icon-sun><?= icon('sun', 'w-4 h-4') ?></span>
          <span data-theme-icon-moon style="display:none;"><?= icon('moon', 'w-4 h-4') ?></span>
        </button>

        <a href="<?= e(url('settings.php#kyc')) ?>" class="kyc-pill" title="KYC Verification Status">
          <?= icon('shield', 'w-4 h-4') ?>
          <span>KYC</span>
          <span class="badge <?= e($kycBadgeClass) ?>" style="padding:0.12rem 0.45rem;font-size:0.68rem;">
            <?= e(ucfirst($kycStatus)) ?>
          </span>
        </a>

        <div class="dropdown">
          <button type="button" class="btn btn-ghost btn-sm" data-dropdown-btn style="padding:0.32rem 0.6rem;border:1px solid var(--border);border-radius:12px;">
            <?= user_avatar_html($user, 'avatar-sm', false) ?>
            <span class="topbar-username-text"><?= e($user['username']) ?></span>
            <?= icon('chevron-down', 'w-4 h-4') ?>
          </button>
          <div class="dropdown-menu">
            <a href="<?= e(url('dashboard.php')) ?>" class="dropdown-link"><?= icon('home', 'w-4 h-4') ?> Dashboard</a>
            <a href="<?= e(url('investments.php')) ?>" class="dropdown-link"><?= icon('folder', 'w-4 h-4') ?> My Investments</a>
            <a href="<?= e(url('settings.php')) ?>" class="dropdown-link"><?= icon('settings', 'w-4 h-4') ?> Account Settings</a>
            <?php if (($user['role'] ?? '') === 'admin'): ?>
              <a href="<?= e(url('admin/index.php')) ?>" class="dropdown-link" style="color:var(--accent);font-weight:700;">
                <?= icon('sliders', 'w-4 h-4') ?> Admin Console
              </a>
            <?php endif; ?>
            <hr style="border:none;border-top:1px solid var(--border);margin:0.35rem 0;">
            <a href="<?= e(url('logout.php')) ?>" class="dropdown-link" style="color:var(--danger);"><?= icon('logout', 'w-4 h-4') ?> Sign Out</a>
          </div>
        </div>
      </div>
    </header>

    <main class="app-content">
      <div class="page-banner">
        <div>
          <h1><?= e($pageTitle) ?></h1>
          <p><?= e($pageSubtitle) ?></p>
        </div>
        <div class="banner-balance-pill">
          <div class="banner-balance-icon">
            <?= icon('wallet', 'w-5 h-5') ?>
          </div>
          <div>
            <div style="font-size:0.75rem;color:var(--text-soft);">Current Balance</div>
            <div class="mono" style="font-size:1.2rem;font-weight:800;"><?= e(money($user['balance'])) ?></div>
          </div>
        </div>
      </div>

      <?php foreach ($flashes as $type => $msg): ?>
        <div class="alert alert-<?= e($type === 'error' ? 'error' : ($type === 'warning' ? 'warning' : 'success')) ?>">
          <?= icon($type === 'error' ? 'alert' : 'check-circle', 'w-5 h-5') ?>
          <span><?= e($msg) ?></span>
        </div>
      <?php endforeach; ?>
    <?php
}

function render_app_footer(string $activeNav = 'dashboard'): void
{
    $settings = get_landing_settings(db());
    $copyright = $settings['footer_copyright'] ?? 'All Rights Reserved © Coinza 2026';
    ?>
    </main>

    <footer class="app-footer">
      <span><?= e($copyright) ?></span>
      <span>Coinza Trading &amp; Portfolio Engine</span>
    </footer>
  </div>
</div>

<!-- Mobile Bottom Navigation -->
<nav class="mobile-bottom-nav" aria-label="Mobile Navigation">
  <a href="<?= e(url('dashboard.php')) ?>" class="mbn-item <?= $activeNav === 'dashboard' ? 'active' : '' ?>">
    <?= icon('home', 'w-5 h-5') ?>
    <span>Home</span>
  </a>
  <a href="<?= e(url('fund.php')) ?>" class="mbn-item <?= $activeNav === 'fund' ? 'active' : '' ?>">
    <?= icon('deposit', 'w-5 h-5') ?>
    <span>Deposit</span>
  </a>
  <button type="button" class="mbn-item" style="background:none;border:none;cursor:pointer;" data-modal-open="quickActionsModal">
    <span class="mbn-center"><?= icon('zap', 'w-5 h-5') ?></span>
    <span>Actions</span>
  </button>
  <a href="<?= e(url('transactions.php')) ?>" class="mbn-item <?= $activeNav === 'transactions' ? 'active' : '' ?>">
    <?= icon('transactions', 'w-5 h-5') ?>
    <span>History</span>
  </a>
  <a href="<?= e(url('settings.php')) ?>" class="mbn-item <?= $activeNav === 'settings' ? 'active' : '' ?>">
    <?= icon('users', 'w-5 h-5') ?>
    <span>Profile</span>
  </a>
</nav>

<!-- Quick Actions Modal -->
<div id="quickActionsModal" class="modal-backdrop">
  <div class="modal-card">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;">
      <h3 style="margin:0;">Quick Actions</h3>
      <button type="button" class="icon-btn" data-modal-close aria-label="Close">&times;</button>
    </div>
    <div class="grid grid-2" style="gap:0.75rem;">
      <a href="<?= e(url('plans.php')) ?>" class="btn btn-primary"><?= icon('plans', 'w-4 h-4') ?> Select Package</a>
      <a href="<?= e(url('fund.php')) ?>" class="btn btn-outline"><?= icon('deposit', 'w-4 h-4') ?> Fund Account</a>
      <a href="<?= e(url('withdraw.php')) ?>" class="btn btn-outline"><?= icon('withdraw', 'w-4 h-4') ?> Withdraw</a>
      <a href="<?= e(url('bots.php')) ?>" class="btn btn-outline"><?= icon('bot', 'w-4 h-4') ?> AI Trading Bots</a>
      <a href="<?= e(url('stocks.php')) ?>" class="btn btn-outline"><?= icon('stocks', 'w-4 h-4') ?> Buy Stocks</a>
      <a href="<?= e(url('profits.php')) ?>" class="btn btn-outline"><?= icon('trending-up', 'w-4 h-4') ?> Daily Returns</a>
    </div>
  </div>
</div>

<?php include __DIR__ . '/chat_widget.php'; ?>
<script src="<?= e(url('assets/js/charts.js')) ?>"></script>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
    <?php
}
