<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/icons.php';

function render_admin_header(array $admin, string $activeNav, string $pageTitle, string $pageSubtitle): void
{
    $GLOBALS['__admin_active'] = $activeNav;
    $theme = current_theme($admin);
    $flashes = consume_flashes();
    $unreadChats = (int)db()->query("SELECT COUNT(*) FROM support_messages WHERE sender_role = 'user' AND is_read = 0")->fetchColumn();

    $adminNav = [
        ['key' => 'overview',    'label' => 'Monitor Overview',      'href' => 'admin/index.php',       'icon' => 'layout'],
        ['key' => 'users',       'label' => 'Users & KYC',           'href' => 'admin/users.php',       'icon' => 'users'],
        ['key' => 'investments', 'label' => 'Investments & Assets',  'href' => 'admin/investments.php', 'icon' => 'plans'],
        ['key' => 'landing',     'label' => 'Landing, Reviews & CMS','href' => 'admin/landing.php',     'icon' => 'sliders'],
        ['key' => 'chat',        'label' => 'Support Chat',          'href' => 'admin/chat.php',        'icon' => 'chat', 'badge' => $unreadChats],
        ['key' => 'settings',    'label' => 'Admin Security',        'href' => 'admin/settings.php',    'icon' => 'shield'],
    ];
    ?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= e($theme) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> · Coinza Admin Console</title>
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
      <a href="<?= e(url('index.php')) ?>" style="display:inline-flex;align-items:center;">
        <?= brand_logo_html('Coinza', '38px') ?>
      </a>
    </div>

    <div class="sidebar-profile-card">
      <div style="margin-bottom:0.55rem;"><?= user_avatar_html($admin, '', true) ?></div>
      <div style="font-weight:700;font-size:0.95rem;"><?= e($admin['full_name']) ?></div>
      <div style="margin-top:0.25rem;"><span class="badge badge-green">Admin Console</span></div>
    </div>

    <nav class="sidebar-nav" aria-label="Admin navigation">
      <div class="sidebar-section-label">Management</div>
      <?php foreach ($adminNav as $item): ?>
        <a href="<?= e(url($item['href'])) ?>" class="nav-item <?= $activeNav === $item['key'] ? 'active' : '' ?>">
          <?= icon($item['icon'], 'w-4 h-4') ?>
          <span style="flex:1;"><?= e($item['label']) ?></span>
          <?php if (!empty($item['badge'])): ?>
            <span class="badge badge-amber"><?= (int)$item['badge'] ?></span>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>

      <div class="sidebar-section-label">Shortcuts</div>
      <a href="<?= e(url('dashboard.php')) ?>" class="nav-item">
        <?= icon('home', 'w-4 h-4') ?>
        <span>User Dashboard</span>
      </a>
      <a href="<?= e(url('index.php')) ?>" class="nav-item">
        <?= icon('eye', 'w-4 h-4') ?>
        <span>View Public Portfolio</span>
      </a>
      <a href="<?= e(url('admin/logout.php')) ?>" class="nav-item" style="color:var(--danger);">
        <?= icon('logout', 'w-4 h-4') ?>
        <span>Sign Out Admin</span>
      </a>
    </nav>
  </aside>

  <div class="app-main">
    <header class="app-topbar">
      <button type="button" class="icon-btn mobile-menu-btn" data-open-sidebar aria-label="Open menu">
        <?= icon('menu', 'w-5 h-5') ?>
      </button>

      <div style="display:flex;align-items:center;gap:0.65rem;">
        <span class="badge badge-green">Admin Monitoring Mode</span>
      </div>

      <div class="topbar-right">
        <button type="button" class="icon-btn" data-toggle-theme title="Toggle Light / Dark mode" aria-label="Toggle theme">
          <span data-theme-icon-sun><?= icon('sun', 'w-4 h-4') ?></span>
          <span data-theme-icon-moon style="display:none;"><?= icon('moon', 'w-4 h-4') ?></span>
        </button>
        <a href="<?= e(url('index.php')) ?>" class="btn btn-outline btn-sm">Public Site</a>
      </div>
    </header>

    <main class="app-content">
      <div class="page-banner">
        <div>
          <h1><?= e($pageTitle) ?></h1>
          <p><?= e($pageSubtitle) ?></p>
        </div>
        <div style="display:flex;gap:0.6rem;flex-wrap:wrap;">
          <a href="<?= e(url('admin/investments.php')) ?>" class="btn btn-outline btn-sm">Manage Investments</a>
          <a href="<?= e(url('admin/landing.php')) ?>" class="btn btn-primary btn-sm">Edit Landing CMS</a>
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

function render_admin_footer(): void
{
    ?>
    </main>
    <footer class="app-footer">
      <span>Coinza Admin Control Center</span>
      <span>Powered by PHP &amp; MySQL</span>
    </footer>
  </div>
</div>

<!-- Mobile Bottom Navigation for Admin Console -->
<?php $unreadNav = (int)db()->query("SELECT COUNT(*) FROM support_messages WHERE sender_role = 'user' AND is_read = 0")->fetchColumn(); ?>
<nav class="mobile-bottom-nav" aria-label="Admin Mobile Navigation">
  <a href="<?= e(url('admin/index.php')) ?>" class="mbn-item <?= ($GLOBALS['__admin_active'] ?? '') === 'overview' ? 'active' : '' ?>">
    <?= icon('layout', 'w-5 h-5') ?>
    <span>Overview</span>
  </a>
  <a href="<?= e(url('admin/users.php')) ?>" class="mbn-item <?= ($GLOBALS['__admin_active'] ?? '') === 'users' ? 'active' : '' ?>">
    <?= icon('users', 'w-5 h-5') ?>
    <span>Users</span>
  </a>
  <a href="<?= e(url('admin/investments.php?tab=transfers')) ?>" class="mbn-item <?= ($GLOBALS['__admin_active'] ?? '') === 'investments' ? 'active' : '' ?>">
    <span class="mbn-center"><?= icon('plans', 'w-5 h-5') ?></span>
    <span>Transfers</span>
  </a>
  <a href="<?= e(url('admin/chat.php')) ?>" class="mbn-item <?= ($GLOBALS['__admin_active'] ?? '') === 'chat' ? 'active' : '' ?>" style="position:relative;">
    <?= icon('chat', 'w-5 h-5') ?>
    <span>Messages<?= $unreadNav > 0 ? ' (' . $unreadNav . ')' : '' ?></span>
  </a>
  <a href="<?= e(url('admin/landing.php')) ?>" class="mbn-item <?= ($GLOBALS['__admin_active'] ?? '') === 'landing' ? 'active' : '' ?>">
    <?= icon('sliders', 'w-5 h-5') ?>
    <span>CMS</span>
  </a>
</nav>

<script src="<?= e(url('assets/js/charts.js')) ?>"></script>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
    <?php
}
