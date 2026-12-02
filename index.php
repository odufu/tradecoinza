<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/icons.php';

$pdo = db();
$user = current_user();
$theme = current_theme($user);
$s = get_landing_settings($pdo);

$packages = $pdo->query('SELECT * FROM packages WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
$assets = $pdo->query('SELECT * FROM market_assets WHERE is_active = 1 ORDER BY asset_type DESC, id ASC')->fetchAll();
$items = $pdo->query('SELECT * FROM landing_items WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();

$features = array_values(array_filter($items, static fn($i) => $i['item_type'] === 'feature'));
$testimonials = array_values(array_filter($items, static fn($i) => $i['item_type'] === 'testimonial'));
$faqs = array_values(array_filter($items, static fn($i) => $i['item_type'] === 'faq'));

$approvedReviews = $pdo->query("SELECT * FROM reviews WHERE status = 'approved' ORDER BY id DESC")->fetchAll();
$reviewCount = count($approvedReviews);
$ratingCounts = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
$ratingSum = 0;
foreach ($approvedReviews as $rv) {
    $r = max(1, min(5, (int)$rv['rating']));
    $ratingCounts[$r]++;
    $ratingSum += $r;
}
$avgRating = $reviewCount > 0 ? round($ratingSum / $reviewCount, 1) : 5.0;

$liveActiveCapital = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM user_investments WHERE status = 'active'")->fetchColumn();
$liveTotalProfits  = (float)$pdo->query("SELECT COALESCE(SUM(earned_amount), 0) FROM user_investments")->fetchColumn();
$liveTradersCount  = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();

$heroImg = $s['hero_image'] ?? 'assets/branding/hero-dashboard.svg';
$siteName = $s['site_name'] ?? 'Coinza';

function build_series(int $days, float $seedOffset): array
{
    $labels = [];
    $vals = [];
    $base = 131.5 + ($seedOffset / 1000000);
    for ($d = $days - 1; $d >= 0; $d--) {
        $labels[] = date('M j', strtotime("-{$d} days"));
        $wave = sin(($days - $d) * 0.55) * 1.45;
        $trend = ($days - $d) * (17.2 / max(1, $days));
        $vals[] = round($base + $trend + $wave, 2);
    }
    return ['labels' => $labels, 'values' => $vals];
}

$series7  = build_series(7, $liveActiveCapital);
$series30 = build_series(14, $liveActiveCapital);
$series90 = build_series(24, $liveActiveCapital);

$stockShowcase = [
    ['name' => 'Apple Inc.',    'symbol' => 'AAPL',  'logo' => 'assets/landing/apple.svg',    'price' => '$234.80', 'chg' => '+1.42%'],
    ['name' => 'Tesla Inc.',    'symbol' => 'TSLA',  'logo' => 'assets/landing/tesla.svg',    'price' => '$348.20', 'chg' => '+2.75%'],
    ['name' => 'Amazon.com',    'symbol' => 'AMZN',  'logo' => 'assets/landing/amazon.svg',   'price' => '$210.45', 'chg' => '+1.88%'],
    ['name' => 'Alphabet Inc.', 'symbol' => 'GOOGL', 'logo' => 'assets/landing/alphabet.svg', 'price' => '$184.10', 'chg' => '+2.14%'],
    ['name' => 'Meta Platforms','symbol' => 'META',  'logo' => 'assets/landing/meta.svg',     'price' => '$592.30', 'chg' => '+3.06%'],
    ['name' => 'Netflix Inc.',  'symbol' => 'NFLX',  'logo' => 'assets/landing/netflix.svg',  'price' => '$886.40', 'chg' => '+1.21%'],
];
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= e($theme) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($siteName) ?> – <?= e($s['site_tagline'] ?? 'Your Crypto. Your Control.') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('assets/css/theme.css')) ?>">
  <link rel="stylesheet" href="<?= e(url('assets/css/landing.css')) ?>">
  <script>
    window.COINZA_BASE_URL = <?= json_encode(BASE_URL) ?>;
    (function(){
      var t = localStorage.getItem('coinza_theme');
      if (t === 'dark' || t === 'light') document.documentElement.setAttribute('data-theme', t);
    })();
  </script>
</head>
<body>

<!-- Live Market Ticker -->
<div class="ticker-bar">
  <div class="ticker-track">
    <?php for ($rep = 0; $rep < 2; $rep++): ?>
      <?php foreach ($assets as $a): $up = (float)$a['change_24h'] >= 0; ?>
        <span style="display:inline-flex;align-items:center;gap:0.45rem;">
          <strong><?= e($a['symbol']) ?></strong>
          <span class="mono"><?= e(money($a['price'])) ?></span>
          <span style="color:<?= $up ? 'var(--accent)' : 'var(--danger)' ?>;font-weight:700;">
            <?= e(pct($a['change_24h'], true)) ?>
          </span>
        </span>
      <?php endforeach; ?>
    <?php endfor; ?>
  </div>
</div>

<!-- Sticky Navigation Bar (Logo inherits host element background) -->
<header class="lp-nav-wrap">
  <div class="container lp-nav-inner">
    <a href="<?= e(url('index.php')) ?>" style="display:inline-flex;align-items:center;" aria-label="<?= e($siteName) ?> Home">
      <?= brand_logo_html($siteName, '40px') ?>
    </a>

    <nav class="lp-nav-links" aria-label="Primary navigation">
      <a href="#portfolio">General Portfolio</a>
      <a href="#packages">Trading Packages</a>
      <a href="#markets">Stocks &amp; Markets</a>
      <a href="#features">Why Coinza</a>
      <a href="#reviews">Reviews</a>
      <a href="#faq">FAQ</a>
    </nav>

    <div style="display:flex;align-items:center;gap:0.6rem;">
      <button type="button" class="icon-btn" data-toggle-theme title="Toggle Light / Dark Mode" aria-label="Toggle theme">
        <span data-theme-icon-sun><?= icon('sun', 'w-4 h-4') ?></span>
        <span data-theme-icon-moon style="display:none;"><?= icon('moon', 'w-4 h-4') ?></span>
      </button>

      <div class="lp-nav-desktop-actions" style="display:flex;align-items:center;gap:0.6rem;">
        <?php if ($user): ?>
          <?php if ($user['role'] === 'admin'): ?>
            <a href="<?= e(url('admin/index.php')) ?>" class="btn btn-outline btn-sm">Admin Console</a>
          <?php endif; ?>
          <a href="<?= e(url('dashboard.php')) ?>" class="btn btn-primary btn-sm">My Portfolio</a>
        <?php else: ?>
          <a href="<?= e(url('login.php')) ?>" class="btn btn-outline btn-sm">Log In</a>
          <a href="<?= e(url('register.php')) ?>" class="btn btn-primary btn-sm">Sign Up Free</a>
        <?php endif; ?>
      </div>

      <button type="button" id="lpMobileMenuBtn" class="icon-btn lp-mobile-toggle" aria-label="Toggle navigation menu">
        <?= icon('menu', 'w-5 h-5') ?>
      </button>
    </div>
  </div>

  <div id="lpMobileDrawer" class="lp-mobile-drawer">
    <div class="lp-mobile-links">
      <a href="#portfolio" onclick="closeMobileMenu()">General Portfolio</a>
      <a href="#packages" onclick="closeMobileMenu()">Trading Packages</a>
      <a href="#markets" onclick="closeMobileMenu()">Stocks &amp; Markets</a>
      <a href="#features" onclick="closeMobileMenu()">Why Coinza</a>
      <a href="#reviews" onclick="closeMobileMenu()">Reviews</a>
      <a href="#faq" onclick="closeMobileMenu()">FAQ</a>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.65rem;">
      <?php if ($user): ?>
        <a href="<?= e(url('dashboard.php')) ?>" class="btn btn-primary btn-sm">My Portfolio</a>
        <a href="<?= e(url('plans.php')) ?>" class="btn btn-outline btn-sm">Packages</a>
      <?php else: ?>
        <a href="<?= e(url('login.php')) ?>" class="btn btn-outline btn-sm">Log In</a>
        <a href="<?= e(url('register.php')) ?>" class="btn btn-primary btn-sm">Sign Up Free</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<!-- 1. Hero Section with Multi-Layer Parallax Micro-Elements -->
<section id="lpHeroSection" class="lp-hero">
  <div class="lp-hero-bg-grid"></div>
  <div class="lp-hero-orb lp-hero-orb-1 lp-parallax-el" data-depth-x="18" data-depth-y="18" data-scroll="0.12"></div>
  <div class="lp-hero-orb lp-hero-orb-2 lp-parallax-el" data-depth-x="-22" data-depth-y="16" data-scroll="-0.1"></div>

  <!-- Subtle Geometric Micro-Elements on Parallax -->
  <span class="lp-micro-cross lp-parallax-el" data-depth-x="28" data-depth-y="22" data-scroll="0.18" style="top:16%;left:6%;font-size:1.2rem;">+</span>
  <span class="lp-micro-cross lp-parallax-el" data-depth-x="-26" data-depth-y="18" data-scroll="0.22" style="top:72%;left:45%;font-size:1rem;">+</span>
  <span class="lp-micro-dot lp-parallax-el" data-depth-x="36" data-depth-y="-20" data-scroll="-0.15" style="top:22%;left:48%;width:8px;height:8px;background:var(--accent-bright);opacity:0.55;"></span>
  <span class="lp-micro-dot lp-parallax-el" data-depth-x="-32" data-depth-y="-26" data-scroll="0.2" style="bottom:18%;right:6%;width:10px;height:10px;background:#0ea5e9;opacity:0.45;"></span>

  <div class="container">
    <div class="lp-hero-grid">
      <div>
        <span class="lp-eyebrow">
          <span class="lp-pulse-dot"></span>
          <span><?= e($s['hero_badge'] ?? 'LIVE INSTITUTIONAL PORTFOLIO & DAILY YIELD ENGINE') ?></span>
        </span>

        <h1 class="lp-hero-title">
          <?= e($s['hero_title'] ?? 'Trade Smarter. Watch Daily Returns Compound.') ?>
        </h1>

        <p style="font-size:1.08rem;color:var(--text-muted);max-width:570px;margin:0 0 1.65rem;line-height:1.68;">
          <?= e($s['hero_subtitle'] ?? '') ?>
        </p>

        <div style="display:flex;flex-wrap:wrap;gap:0.85rem;margin-bottom:1.75rem;">
          <a href="<?= e(url($user ? 'plans.php' : 'register.php')) ?>" class="btn btn-primary" style="padding:0.92rem 1.75rem;font-size:0.98rem;">
            <?= e($s['hero_cta_primary'] ?? 'Start Investing Now') ?>
            <?= icon('arrow-right', 'w-4 h-4') ?>
          </a>
          <a href="#packages" class="btn btn-outline" style="padding:0.92rem 1.5rem;font-size:0.98rem;">
            <?= e($s['hero_cta_secondary'] ?? 'Explore Trading Packages') ?>
          </a>
        </div>

        <div style="display:flex;flex-wrap:wrap;gap:1.15rem;font-size:0.85rem;color:var(--text-muted);margin-bottom:1.8rem;">
          <span style="display:inline-flex;align-items:center;gap:0.4rem;">
            <span style="color:var(--accent);"><?= icon('check-circle', 'w-4 h-4') ?></span> 5,800+ Stocks, Crypto &amp; Bots
          </span>
          <span style="display:inline-flex;align-items:center;gap:0.4rem;">
            <span style="color:var(--accent);"><?= icon('check-circle', 'w-4 h-4') ?></span> Automated 24h Daily Returns
          </span>
          <span style="display:inline-flex;align-items:center;gap:0.4rem;">
            <span style="color:var(--accent);"><?= icon('check-circle', 'w-4 h-4') ?></span> Adaptive Dark &amp; Light Theme
          </span>
        </div>

        <div class="grid grid-2" style="gap:0.9rem;max-width:540px;">
          <div class="card" style="padding:0.95rem 1.15rem;">
            <div style="font-size:0.74rem;color:var(--text-soft);font-weight:700;">GENERAL PORTFOLIO AUM</div>
            <div class="mono" style="font-size:1.38rem;font-weight:800;color:var(--accent);margin-top:0.2rem;">
              <?= e($s['stat_aum'] ?? '$148.6M+') ?>
            </div>
          </div>
          <div class="card" style="padding:0.95rem 1.15rem;">
            <div style="font-size:0.74rem;color:var(--text-soft);font-weight:700;">24H RETURNS DISTRIBUTED</div>
            <div class="mono" style="font-size:1.38rem;font-weight:800;margin-top:0.2rem;">
              <?= e($s['stat_daily_payout'] ?? '$612,400') ?>
            </div>
          </div>
        </div>
      </div>

      <!-- Right Hero Visual with Floating Parallax Micro-Elements -->
      <div class="lp-hero-visual">
        <!-- Micro-Element 1: Live BTC Spark Pill -->
        <div class="lp-micro-chip lp-micro-top-left lp-parallax-el" data-depth-x="26" data-depth-y="22" data-scroll="-0.14">
          <div style="width:32px;height:32px;border-radius:10px;background:rgba(245,158,11,0.16);color:#f59e0b;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:0.85rem;">B</div>
          <div>
            <div style="font-size:0.72rem;color:var(--text-soft);font-weight:700;">BTC / USDT</div>
            <div class="mono" style="font-size:0.86rem;font-weight:800;color:var(--accent);">$94,820 · +3.4%</div>
          </div>
        </div>

        <!-- Micro-Element 2: Live Yield Engine Pill -->
        <div class="lp-micro-chip lp-micro-top-right lp-parallax-el" data-depth-x="-24" data-depth-y="18" data-scroll="0.12" style="padding:0.45rem 0.9rem;border-radius:999px;">
          <span class="lp-pulse-dot"></span>
          <span style="font-size:0.78rem;font-weight:700;">Yield Engine · 24h Cycle</span>
        </div>

        <!-- Micro-Element 3: Live Candlestick Bars -->
        <div class="lp-micro-candles lp-parallax-el" data-depth-x="32" data-depth-y="-16" data-scroll="-0.18" aria-hidden="true">
          <span style="height:12px;opacity:0.45;"></span>
          <span style="height:20px;opacity:0.7;"></span>
          <span style="height:15px;opacity:0.55;"></span>
          <span style="height:26px;"></span>
          <span style="height:32px;background:var(--accent-bright);"></span>
        </div>

        <!-- Main Hero Cockpit Bezel -->
        <div class="lp-hero-frame lp-parallax-el" data-depth-x="-10" data-depth-y="-10" data-scroll="0.06">
          <div class="lp-frame-chrome">
            <div class="lp-chrome-dots"><span></span><span></span><span></span></div>
            <span class="mono" style="font-size:0.72rem;color:var(--text-soft);">coinza.terminal // portfolio-index</span>
            <span class="badge badge-green" style="font-size:0.68rem;">LIVE</span>
          </div>
          <img src="<?= e(asset_url($heroImg)) ?>" alt="Coinza General Portfolio Showcase" style="width:100%;border-radius:16px;object-fit:cover;max-height:430px;">
        </div>

        <!-- Micro-Element 4: Win Rate Badge -->
        <div class="lp-micro-chip lp-micro-bottom-left lp-parallax-el" data-depth-x="30" data-depth-y="-22" data-scroll="0.16">
          <div class="banner-balance-icon" style="width:36px;height:36px;"><?= icon('trending-up', 'w-4 h-4') ?></div>
          <div>
            <div style="font-size:0.7rem;color:var(--text-soft);font-weight:700;">ALGORITHMIC WIN RATE</div>
            <div class="mono" style="font-weight:800;font-size:0.98rem;color:var(--accent);"><?= e($s['stat_win_rate'] ?? '94.2%') ?> Verified</div>
          </div>
        </div>

        <!-- Micro-Element 5: Daily Return Credited Pill -->
        <div class="lp-micro-chip lp-micro-bottom-right lp-parallax-el" data-depth-x="-28" data-depth-y="-18" data-scroll="-0.14">
          <div class="banner-balance-icon" style="width:32px;height:32px;"><?= icon('zap', 'w-4 h-4') ?></div>
          <div>
            <div style="font-size:0.68rem;color:var(--text-soft);font-weight:700;">DAILY PAYOUT</div>
            <div class="mono" style="font-size:0.86rem;font-weight:800;">+$66.25 Credited</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- 2. Take That Step: Multi-Device Terminal Showcase -->
<section class="lp-section lp-section-alt">
  <div class="container">
    <div class="grid lp-split-grid lp-split-equal" style="gap:2.5rem;align-items:center;" data-reveal>
      <div class="card" style="padding:1rem;background:var(--bg-surface);overflow:hidden;">
        <img src="<?= e(url('assets/landing/phone-laptop-charts.jpg')) ?>" alt="Coinza Web and Mobile Execution" style="width:100%;border-radius:14px;object-fit:cover;">
      </div>

      <div>
        <span class="badge badge-green">One Brokerage · Every Device</span>
        <h2 style="font-size:clamp(1.65rem,2.8vw,2.35rem);font-weight:800;margin:0.75rem 0 0.75rem;line-height:1.18;">
          Take That Step Towards Smarter Daily Compounding
        </h2>
        <p style="color:var(--text-muted);font-size:1rem;margin:0 0 1.4rem;line-height:1.65;">
          With Coinza you get transparent daily package returns, fractional global equities, AI trading bots, and copy trading in a single responsive workspace.
        </p>

        <div style="display:flex;flex-direction:column;gap:0.9rem;border-top:1px solid var(--border);padding-top:1.25rem;margin-bottom:1.5rem;">
          <div style="display:flex;gap:0.85rem;align-items:flex-start;">
            <span class="banner-balance-icon" style="width:36px;height:36px;flex-shrink:0;"><?= icon('plans', 'w-4 h-4') ?></span>
            <div>
              <strong>Curated Trading Packages</strong>
              <div style="font-size:0.86rem;color:var(--text-muted);">Choose fixed-duration plans starting from $100 with transparent daily ROI cycles.</div>
            </div>
          </div>
          <div style="display:flex;gap:0.85rem;align-items:flex-start;">
            <span class="banner-balance-icon" style="width:36px;height:36px;flex-shrink:0;"><?= icon('stocks', 'w-4 h-4') ?></span>
            <div>
              <strong>Fractional Global Equities &amp; Crypto</strong>
              <div style="font-size:0.86rem;color:var(--text-muted);">Buy &amp; sell Apple, Tesla, NVIDIA, Bitcoin, and Ethereum directly from your portfolio balance.</div>
            </div>
          </div>
          <div style="display:flex;gap:0.85rem;align-items:flex-start;">
            <span class="banner-balance-icon" style="width:36px;height:36px;flex-shrink:0;"><?= icon('shield', 'w-4 h-4') ?></span>
            <div>
              <strong>Secure Area &amp; Audit Ledger</strong>
              <div style="font-size:0.86rem;color:var(--text-muted);">Every deposit, profit payout, and withdrawal is protected and logged in Transaction Records.</div>
            </div>
          </div>
        </div>

        <a href="<?= e(url($user ? 'dashboard.php' : 'register.php')) ?>" class="btn btn-primary">
          <?= $user ? 'Go to Dashboard' : 'Create Free Account' ?>
          <?= icon('arrow-right', 'w-4 h-4') ?>
        </a>
      </div>
    </div>
  </div>
</section>

<!-- 3. General Portfolio Performance & Asset Allocation -->
<section id="portfolio" class="lp-section">
  <div class="container">
    <div class="lp-section-head" data-reveal>
      <span class="badge badge-green">Live Portfolio Telemetry</span>
      <h2><?= e($s['portfolio_section_title'] ?? 'General Portfolio Performance') ?></h2>
      <p><?= e($s['portfolio_section_subtitle'] ?? '') ?></p>
    </div>

    <div class="grid grid-4" style="margin-bottom:1.4rem;" data-reveal>
      <div class="card card-pad">
        <div style="color:var(--text-soft);font-size:0.75rem;font-weight:700;">PORTFOLIO CAPITAL</div>
        <div class="mono" style="font-size:1.55rem;font-weight:800;margin-top:0.35rem;"><?= e($s['stat_aum'] ?? '$148.6M+') ?></div>
        <div class="badge badge-green" style="margin-top:0.5rem;">Live Managed Pool</div>
      </div>
      <div class="card card-pad">
        <div style="color:var(--text-soft);font-size:0.75rem;font-weight:700;">ACTIVE TRADERS</div>
        <div class="mono" style="font-size:1.55rem;font-weight:800;margin-top:0.35rem;"><?= e($s['stat_investors'] ?? '42,800+') ?></div>
        <div style="font-size:0.82rem;color:var(--text-muted);margin-top:0.5rem;"><?= (int)$liveTradersCount ?> local accounts active</div>
      </div>
      <div class="card card-pad">
        <div style="color:var(--text-soft);font-size:0.75rem;font-weight:700;">24H RETURNS PAID</div>
        <div class="mono" style="font-size:1.55rem;font-weight:800;color:var(--accent);margin-top:0.35rem;"><?= e($s['stat_daily_payout'] ?? '$612,400') ?></div>
        <div style="font-size:0.82rem;color:var(--text-muted);margin-top:0.5rem;">Automated 24h cycle</div>
      </div>
      <div class="card card-pad">
        <div style="color:var(--text-soft);font-size:0.75rem;font-weight:700;">LOCAL TRACKED PROFITS</div>
        <div class="mono" style="font-size:1.55rem;font-weight:800;margin-top:0.35rem;"><?= e(money($liveTotalProfits)) ?></div>
        <div style="font-size:0.82rem;color:var(--text-muted);margin-top:0.5rem;"><?= e(money($liveActiveCapital)) ?> staked locally</div>
      </div>
    </div>

    <div class="grid lp-split-grid grid-split-main" style="gap:1.25rem;" data-reveal>
      <div class="card card-pad">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:0.75rem;margin-bottom:1rem;">
          <div>
            <h3 style="margin:0;font-size:1.2rem;">Portfolio Index Growth ($M)</h3>
            <p style="margin:0.2rem 0 0;color:var(--text-muted);font-size:0.85rem;">Switch horizon to inspect compounding performance</p>
          </div>
          <div style="display:flex;gap:0.35rem;">
            <button type="button" class="btn btn-outline btn-sm lp-tf-btn" data-tf="7d">7D</button>
            <button type="button" class="btn btn-primary btn-sm lp-tf-btn" data-tf="30d">14D</button>
            <button type="button" class="btn btn-outline btn-sm lp-tf-btn" data-tf="90d">30D</button>
          </div>
        </div>
        <canvas id="generalPortfolioChart" data-height="265"></canvas>
      </div>

      <div class="card card-pad" style="display:flex;flex-direction:column;justify-content:space-between;">
        <div>
          <h3 style="margin:0 0 0.3rem;font-size:1.15rem;">Strategy Allocation</h3>
          <p style="margin:0 0 1.25rem;color:var(--text-muted);font-size:0.86rem;">Diversified yield engines backing daily package payouts.</p>

          <?php
          $alloc = [
              ['label' => 'Algorithmic Crypto Arbitrage', 'pct' => 42, 'color' => '#22c55e'],
              ['label' => 'AI Quant Trading Bots',        'pct' => 28, 'color' => '#14b8a6'],
              ['label' => 'US Growth & AI Stocks',        'pct' => 18, 'color' => '#38bdf8'],
              ['label' => 'Master Copy Traders Pool',     'pct' => 12, 'color' => '#f59e0b'],
          ];
          foreach ($alloc as $row):
          ?>
            <div style="margin-bottom:1rem;">
              <div style="display:flex;justify-content:space-between;font-size:0.86rem;font-weight:600;margin-bottom:0.35rem;">
                <span><?= e($row['label']) ?></span>
                <span class="mono"><?= (int)$row['pct'] ?>%</span>
              </div>
              <div style="height:8px;background:var(--bg-subtle);border-radius:999px;overflow:hidden;">
                <div style="height:100%;width:<?= (int)$row['pct'] ?>%;background:<?= e($row['color']) ?>;border-radius:999px;"></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <a href="<?= e(url($user ? 'dashboard.php' : 'register.php')) ?>" class="btn btn-primary btn-block">
          <?= $user ? 'Open Personal Portfolio' : 'Join General Portfolio' ?>
        </a>
      </div>
    </div>
  </div>
</section>

<!-- 4. Trading Packages + Live Yield Estimator -->
<section id="packages" class="lp-section lp-section-alt">
  <div class="container">
    <div class="lp-section-head" data-reveal>
      <span class="badge badge-green">Daily Compounding Packages</span>
      <h2><?= e($s['packages_section_title'] ?? 'Curated Trading Packages') ?></h2>
      <p><?= e($s['packages_section_subtitle'] ?? '') ?></p>
    </div>

    <div class="lp-calc-bar" data-reveal>
      <div style="min-width:0;width:100%;flex:1 1 240px;">
        <div style="font-size:0.75rem;color:var(--text-soft);font-weight:700;text-transform:uppercase;">Estimate Your Daily Return</div>
        <div style="display:flex;align-items:center;gap:0.75rem;margin-top:0.4rem;">
          <span class="mono" style="font-size:1.35rem;font-weight:800;color:var(--accent);" id="calcAmtLabel">$2,500</span>
          <input type="range" id="calcSlider" class="lp-range" min="100" max="50000" step="100" value="2500">
        </div>
      </div>
      <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
        <?php foreach ([500, 2500, 10000, 25000] as $preset): ?>
          <button type="button" class="btn btn-outline btn-sm lp-preset-btn" data-amt="<?= $preset ?>"><?= e(money($preset, 0)) ?></button>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="grid grid-4" data-reveal>
      <?php foreach ($packages as $pkg):
        $featList = json_decode((string)$pkg['features_json'], true) ?: [];
        $totalRoi = (float)$pkg['daily_roi'] * (int)$pkg['duration_days'];
        $sampleAmt = 2500;
        $estDaily = round($sampleAmt * (float)$pkg['daily_roi'] / 100, 2);
      ?>
        <div class="card card-pad <?= !empty($pkg['is_featured']) ? 'pkg-featured' : '' ?>" style="display:flex;flex-direction:column;justify-content:space-between;">
          <div>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.75rem;">
              <span class="badge <?= !empty($pkg['is_featured']) ? 'badge-green' : 'badge-muted' ?>"><?= e($pkg['badge'] ?: 'Active') ?></span>
              <span class="badge badge-blue"><?= e($pkg['risk_level']) ?> Risk</span>
            </div>
            <h3 style="margin:0 0 0.35rem;font-size:1.22rem;"><?= e($pkg['name']) ?></h3>
            <p style="margin:0 0 1rem;color:var(--text-muted);font-size:0.85rem;min-height:42px;"><?= e($pkg['description']) ?></p>

            <div style="background:var(--bg-elevated);border:1px solid var(--border);border-radius:14px;padding:0.95rem;margin-bottom:1rem;">
              <div style="font-size:0.74rem;color:var(--text-soft);font-weight:700;">DAILY RETURN</div>
              <div class="mono" style="font-size:1.85rem;font-weight:800;color:var(--accent);"><?= e(pct($pkg['daily_roi'])) ?></div>
              <div style="font-size:0.8rem;color:var(--text-muted);margin-bottom:0.45rem;">
                <?= (int)$pkg['duration_days'] ?> Days · Total <?= e(pct($totalRoi)) ?> + Capital
              </div>
              <div style="padding-top:0.45rem;border-top:1px dashed var(--border);font-size:0.8rem;">
                Est. Payout: <strong class="mono pkg-live-daily" style="color:var(--accent);" data-roi="<?= e($pkg['daily_roi']) ?>">+<?= e(money($estDaily)) ?>/day</strong>
              </div>
            </div>

            <div style="font-size:0.84rem;margin-bottom:1rem;">
              <div style="display:flex;justify-content:space-between;padding:0.3rem 0;border-bottom:1px solid var(--border);">
                <span style="color:var(--text-muted);">Min Stake</span>
                <strong class="mono"><?= e(money($pkg['min_amount'])) ?></strong>
              </div>
              <div style="display:flex;justify-content:space-between;padding:0.3rem 0;">
                <span style="color:var(--text-muted);">Max Stake</span>
                <strong class="mono"><?= e(money($pkg['max_amount'])) ?></strong>
              </div>
            </div>

            <ul style="list-style:none;padding:0;margin:0 0 1.25rem;display:flex;flex-direction:column;gap:0.45rem;font-size:0.84rem;color:var(--text-muted);">
              <?php foreach ($featList as $fl): ?>
                <li style="display:flex;align-items:center;gap:0.5rem;">
                  <span style="color:var(--accent);"><?= icon('check-circle', 'w-4 h-4') ?></span>
                  <span><?= e($fl) ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>

          <a href="<?= e(url($user ? 'plans.php?select=' . urlencode($pkg['slug']) : 'register.php?plan=' . urlencode($pkg['slug']))) ?>"
             class="btn <?= !empty($pkg['is_featured']) ? 'btn-primary' : 'btn-outline' ?> btn-block">
            Select <?= e($pkg['name']) ?>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 5. Top-Performing Stocks + Interactive Market Board -->
<section id="markets" class="lp-section">
  <div class="container">
    <div class="lp-section-head" data-reveal>
      <span class="badge badge-green">Global Equities &amp; Crypto</span>
      <h2>Discover Top-Performing Stocks &amp; Digital Assets</h2>
      <p>Own fractional shares of the world's leading companies alongside high-liquidity crypto pairs.</p>
    </div>

    <div class="grid grid-3" style="margin-bottom:2rem;" data-reveal>
      <?php foreach ($stockShowcase as $st): ?>
        <div class="lp-stock-card">
          <div style="display:flex;justify-content:space-between;align-items:center;">
            <div style="display:flex;gap:0.45rem;">
              <a href="<?= e(url($user ? 'stocks.php' : 'register.php')) ?>" class="badge badge-green">Invest</a>
              <span class="badge badge-muted">Stocks</span>
            </div>
            <span class="mono" style="font-size:0.82rem;font-weight:700;color:var(--accent);"><?= e($st['chg']) ?></span>
          </div>
          <div style="display:flex;align-items:center;justify-content:space-between;gap:0.9rem;">
            <div style="display:flex;align-items:center;gap:0.85rem;">
              <div class="lp-brand-icon-box">
                <img src="<?= e(url($st['logo'])) ?>" alt="<?= e($st['name']) ?>">
              </div>
              <div>
                <div style="font-weight:800;font-size:1.05rem;"><?= e($st['name']) ?></div>
                <div class="mono" style="font-size:0.8rem;color:var(--text-soft);"><?= e($st['symbol']) ?></div>
              </div>
            </div>
            <div class="mono" style="font-weight:800;font-size:1.05rem;"><?= e($st['price']) ?></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="card" data-reveal>
      <div class="card-pad" style="border-bottom:1px solid var(--border);display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:1rem;">
        <div>
          <h3 style="margin:0;font-size:1.2rem;">Trending Markets Overview</h3>
          <p style="margin:0.2rem 0 0;color:var(--text-muted);font-size:0.86rem;">Live database prices managed directly from the Coinza Admin Console.</p>
        </div>
        <div style="display:flex;gap:0.4rem;flex-wrap:wrap;">
          <button type="button" class="btn btn-primary btn-sm lp-mkt-filter" data-filter="all">All Assets</button>
          <button type="button" class="btn btn-outline btn-sm lp-mkt-filter" data-filter="crypto">Crypto</button>
          <button type="button" class="btn btn-outline btn-sm lp-mkt-filter" data-filter="stock">Stocks</button>
        </div>
      </div>
      <div class="table-wrap">
        <table class="table" id="lpMarketTable">
          <thead>
            <tr>
              <th>Instrument</th>
              <th>Class</th>
              <th>Sector</th>
              <th>Price</th>
              <th>24h Change</th>
              <th>Market Cap</th>
              <th style="text-align:right;">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($assets as $a): $up = (float)$a['change_24h'] >= 0; ?>
              <tr data-asset-type="<?= e($a['asset_type']) ?>">
                <td>
                  <strong><?= e($a['symbol']) ?></strong>
                  <div style="font-size:0.78rem;color:var(--text-soft);"><?= e($a['name']) ?></div>
                </td>
                <td><span class="badge <?= $a['asset_type'] === 'crypto' ? 'badge-green' : 'badge-blue' ?>"><?= e(strtoupper($a['asset_type'])) ?></span></td>
                <td style="color:var(--text-muted);"><?= e($a['sector']) ?></td>
                <td class="mono" style="font-weight:700;"><?= e(money($a['price'])) ?></td>
                <td class="mono" style="font-weight:700;color:<?= $up ? 'var(--accent)' : 'var(--danger)' ?>;"><?= e(pct($a['change_24h'], true)) ?></td>
                <td class="mono" style="color:var(--text-muted);"><?= e($a['market_cap']) ?></td>
                <td style="text-align:right;">
                  <a href="<?= e(url($user ? 'stocks.php' : 'register.php')) ?>" class="btn btn-outline btn-sm">Trade</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>

<!-- 6. Bento Highlights + Why Choose Coinza + Phone Mockups -->
<section class="lp-section lp-section-alt">
  <div class="container">
    <div class="grid grid-2" style="gap:1.35rem;margin-bottom:2.25rem;" data-reveal>
      <div class="lp-bento lp-bento-emerald">
        <div>
          <span class="badge badge-green">Zero Hidden Fees</span>
          <h3 style="font-size:1.65rem;font-weight:800;margin:0.65rem 0 0.5rem;">Low Fees. Full Yield Transparency.</h3>
          <p style="color:var(--text-muted);font-size:0.92rem;margin:0 0 1.2rem;">
            Keep more of every daily return. Transparent package terms, instant wallet tracking, and zero surprise management deductions.
          </p>
          <a href="<?= e(url($user ? 'plans.php' : 'register.php')) ?>" class="btn btn-primary btn-sm">Sign Up &rarr;</a>
        </div>
        <div style="display:flex;justify-content:center;">
          <div style="width:140px;height:140px;border-radius:32px;background:var(--cta-grad);display:flex;align-items:center;justify-content:center;color:#fff;font-size:3.2rem;font-weight:800;box-shadow:var(--shadow-lg);">
            0%
          </div>
        </div>
      </div>

      <div class="lp-bento lp-bento-sky">
        <div>
          <span class="badge badge-blue">Global Community</span>
          <h3 style="font-size:1.65rem;font-weight:800;margin:0.65rem 0 0.5rem;">Trusted by <?= e($s['stat_investors'] ?? '42,800+') ?> Traders</h3>
          <p style="color:var(--text-muted);font-size:0.92rem;margin:0 0 1.2rem;">
            Access AI bots, copy master traders, and global equity fractional shares from anywhere in the world on desktop or mobile.
          </p>
          <a href="<?= e(url($user ? 'copy-trading.php' : 'register.php')) ?>" class="btn btn-outline btn-sm">Explore Copy Trading &rarr;</a>
        </div>
        <div style="display:flex;justify-content:center;">
          <div style="width:140px;height:140px;border-radius:999px;background:linear-gradient(135deg,#0ea5e9,#029e07);display:flex;align-items:center;justify-content:center;color:#fff;box-shadow:var(--shadow-lg);">
            <?= icon('users', 'w-7 h-7') ?>
          </div>
        </div>
      </div>
    </div>

    <div id="features" class="lp-section-head center" data-reveal>
      <span class="badge badge-green">Why Choose Coinza</span>
      <h2><?= e($s['features_section_title'] ?? 'Everything You Need to Control Your Crypto & Equities') ?></h2>
      <p>Designed to help both new and institutional investors automate returns and manage risk effortlessly.</p>
    </div>

    <div class="grid grid-3" style="margin-bottom:2.25rem;" data-reveal>
      <?php foreach ($features as $f): ?>
        <div class="card card-pad">
          <div class="banner-balance-icon" style="margin-bottom:0.9rem;">
            <?= icon($f['icon'] ?: 'zap', 'w-5 h-5') ?>
          </div>
          <div style="font-size:0.74rem;color:var(--accent);font-weight:700;text-transform:uppercase;"><?= e($f['subtitle']) ?></div>
          <h3 style="margin:0.25rem 0 0.5rem;font-size:1.1rem;"><?= e($f['title']) ?></h3>
          <p style="margin:0;color:var(--text-muted);font-size:0.89rem;line-height:1.55;"><?= e($f['body']) ?></p>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="grid grid-2" style="gap:1.35rem;" data-reveal>
      <div class="lp-phone-card">
        <div>
          <span class="badge badge-green">Start From $100</span>
          <h3 style="margin:0.6rem 0 0.35rem;font-size:1.4rem;font-weight:800;">Build &amp; Track the Portfolio That Suits You</h3>
          <p style="margin:0;color:var(--text-muted);font-size:0.9rem;">Monitor live balance, daily returns, and package maturity right from your phone's bottom action dock.</p>
        </div>
        <div class="lp-phone-img-wrap">
          <img src="<?= e(url('assets/landing/mobile-portfolio.png')) ?>" alt="Coinza Mobile Portfolio View">
        </div>
      </div>

      <div class="lp-phone-card">
        <div>
          <span class="badge badge-blue">Discover Multi-Asset Markets</span>
          <h3 style="margin:0.6rem 0 0.35rem;font-size:1.4rem;font-weight:800;">Discover Thousands of Assets on One Platform</h3>
          <p style="margin:0;color:var(--text-muted);font-size:0.9rem;">Switch smoothly between crypto packages, AI bots, copy traders, and global stock equities in seconds.</p>
        </div>
        <div class="lp-phone-img-wrap">
          <img src="<?= e(url('assets/landing/mobile-discover.png')) ?>" alt="Coinza Mobile Asset Discovery">
        </div>
      </div>
    </div>
  </div>
</section>

<!-- 7. Security & Architecture -->
<section id="security" class="lp-section lp-security-band">
  <div class="container">
    <div class="grid lp-split-grid lp-split-security" style="gap:2.5rem;align-items:center;" data-reveal>
      <div>
        <span class="badge badge-green">Defense-in-Depth Architecture</span>
        <h2 style="color:#ffffff;font-size:clamp(1.7rem,3vw,2.4rem);font-weight:800;margin:0.75rem 0 0.85rem;">
          Our Security Measures Protect Every Transaction
        </h2>
        <p style="color:#94a3b8;font-size:0.96rem;line-height:1.65;margin:0 0 1.5rem;">
          From password-verified Secure Area withdrawals to atomic SQL balance locking and encrypted credentials, Coinza keeps your portfolio and records safeguarded.
        </p>

        <div class="grid grid-2" style="gap:0.9rem;">
          <div class="lp-security-card">
            <div class="mono" style="font-size:1.65rem;font-weight:800;color:#5df902;">24/7</div>
            <div style="font-size:0.84rem;color:#cbd5e1;">Automated Ledger Auditing</div>
          </div>
          <div class="lp-security-card">
            <div class="mono" style="font-size:1.65rem;font-weight:800;color:#5df902;">100%</div>
            <div style="font-size:0.84rem;color:#cbd5e1;">Atomic Balance Locking</div>
          </div>
          <div class="lp-security-card">
            <div class="mono" style="font-size:1.65rem;font-weight:800;color:#5df902;">2FA / PIN</div>
            <div style="font-size:0.84rem;color:#cbd5e1;">Secure Area Withdrawals</div>
          </div>
          <div class="lp-security-card">
            <div class="mono" style="font-size:1.65rem;font-weight:800;color:#5df902;">KYC</div>
            <div style="font-size:0.84rem;color:#cbd5e1;">Verified Identity Controls</div>
          </div>
        </div>
      </div>

      <div class="grid grid-2" style="gap:1rem;">
        <div class="lp-security-card">
          <div class="banner-balance-icon" style="margin-bottom:0.75rem;"><?= icon('lock', 'w-5 h-5') ?></div>
          <h3 style="margin:0 0 0.35rem;color:#fff;font-size:1.05rem;">Strong Password Hashing</h3>
          <p style="margin:0;color:#94a3b8;font-size:0.86rem;">Account passwords and optional withdrawal PINs are hashed with PHP's modern cryptographic defaults.</p>
        </div>
        <div class="lp-security-card">
          <div class="banner-balance-icon" style="margin-bottom:0.75rem;"><?= icon('shield', 'w-5 h-5') ?></div>
          <h3 style="margin:0 0 0.35rem;color:#fff;font-size:1.05rem;">Secure Area Challenge</h3>
          <p style="margin:0;color:#94a3b8;font-size:0.86rem;">Every withdrawal requires active password re-confirmation before wallet details can be submitted.</p>
        </div>
        <div class="lp-security-card">
          <div class="banner-balance-icon" style="margin-bottom:0.75rem;"><?= icon('check-circle', 'w-5 h-5') ?></div>
          <h3 style="margin:0 0 0.35rem;color:#fff;font-size:1.05rem;">CSRF &amp; Prepared SQL</h3>
          <p style="margin:0;color:#94a3b8;font-size:0.86rem;">Every action is guarded by session CSRF tokens and strict PDO prepared statements.</p>
        </div>
        <div class="lp-security-card">
          <div class="banner-balance-icon" style="margin-bottom:0.75rem;"><?= icon('chat', 'w-5 h-5') ?></div>
          <h3 style="margin:0 0 0.35rem;color:#fff;font-size:1.05rem;">Live Support Desk</h3>
          <p style="margin:0;color:#94a3b8;font-size:0.86rem;">Direct in-app chat connects you straight to Coinza administrators for deposit or account support.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- 8. Testimonials, Verified Reviews, FAQ & Final CTA -->
<section id="reviews" class="lp-section">
  <div class="container">
    <?php if ($testimonials): ?>
      <div class="lp-section-head center" data-reveal>
        <span class="badge badge-green">Client Testimonials</span>
        <h2>Trusted by Active Crypto &amp; Equity Traders</h2>
        <p>Hear directly from investors watching daily package yields, AI bots, and copy-trading strategies.</p>
      </div>
      <div class="grid grid-3" style="margin-bottom:3rem;" data-reveal>
        <?php foreach ($testimonials as $t): ?>
          <div class="card card-pad" style="display:flex;flex-direction:column;justify-content:space-between;">
            <div>
              <div style="color:#f59e0b;display:flex;gap:3px;margin-bottom:0.7rem;">
                <?php for ($k = 0; $k < 5; $k++) echo icon('star', 'w-4 h-4'); ?>
              </div>
              <p style="margin:0 0 1.15rem;font-size:0.94rem;color:var(--text-main);line-height:1.65;">"<?= e($t['body']) ?>"</p>
            </div>
            <div style="display:flex;align-items:center;gap:0.75rem;border-top:1px solid var(--border);padding-top:0.85rem;">
              <div class="avatar-circle avatar-sm"><?= e(initials($t['title'])) ?></div>
              <div>
                <div style="font-weight:700;font-size:0.9rem;"><?= e($t['title']) ?></div>
                <div style="font-size:0.78rem;color:var(--text-soft);"><?= e($t['subtitle']) ?></div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <!-- Verified Platform Reviews Dashboard -->
    <div class="lp-section-head" data-reveal>
      <span class="badge badge-green">Verified Platform Reviews</span>
      <h2>Community Ratings &amp; Real Reviews</h2>
      <p>Transparent reviews moderated for authenticity across packages, AI bots, stocks, and copy trading.</p>
    </div>

    <div class="card card-pad lp-review-summary" data-reveal>
      <div>
        <div style="font-size:0.75rem;color:var(--text-soft);font-weight:700;text-transform:uppercase;">OVERALL RATING</div>
        <div style="display:flex;align-items:baseline;gap:0.65rem;margin:0.35rem 0;">
          <span class="mono" style="font-size:2.85rem;font-weight:800;line-height:1;"><?= number_format($avgRating, 1) ?></span>
          <span style="color:var(--text-muted);font-weight:600;">/ 5.0</span>
        </div>
        <div style="color:#f59e0b;display:flex;gap:4px;margin-bottom:0.5rem;">
          <?php for ($k = 0; $k < 5; $k++) echo icon('star', 'w-5 h-5'); ?>
        </div>
        <div style="font-size:0.86rem;color:var(--text-muted);margin-bottom:1.1rem;">
          Based on <strong><?= $reviewCount ?></strong> verified trader reviews
        </div>
        <button type="button" class="btn btn-primary btn-sm" data-modal-open="reviewModal">
          <?= icon('edit', 'w-4 h-4') ?>
          Write a Review
        </button>
      </div>

      <div>
        <?php for ($star = 5; $star >= 1; $star--):
          $cnt = $ratingCounts[$star];
          $barPct = $reviewCount > 0 ? round(($cnt / $reviewCount) * 100) : 0;
        ?>
          <div class="lp-rating-row">
            <span class="mono" style="width:36px;font-weight:700;"><?= $star ?> ★</span>
            <div class="lp-rating-track">
              <div class="lp-rating-fill" style="width:<?= $barPct ?>%;"></div>
            </div>
            <span class="mono" style="width:42px;text-align:right;color:var(--text-muted);"><?= $barPct ?>%</span>
          </div>
        <?php endfor; ?>
      </div>
    </div>

    <div style="display:flex;gap:0.45rem;flex-wrap:wrap;margin-bottom:1.25rem;" data-reveal>
      <button type="button" class="btn btn-primary btn-sm lp-rev-filter" data-rev-cat="all">All Reviews</button>
      <button type="button" class="btn btn-outline btn-sm lp-rev-filter" data-rev-cat="Packages">Packages</button>
      <button type="button" class="btn btn-outline btn-sm lp-rev-filter" data-rev-cat="AI Bots">AI Bots</button>
      <button type="button" class="btn btn-outline btn-sm lp-rev-filter" data-rev-cat="Stocks">Stocks</button>
      <button type="button" class="btn btn-outline btn-sm lp-rev-filter" data-rev-cat="Copy Trading">Copy Trading</button>
    </div>

    <div class="grid grid-3" id="lpReviewsGrid" style="margin-bottom:3.5rem;" data-reveal>
      <?php foreach ($approvedReviews as $rv): ?>
        <div class="card card-pad lp-review-card" data-rev-cat="<?= e($rv['category']) ?>" style="display:flex;flex-direction:column;justify-content:space-between;">
          <div>
            <div style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;margin-bottom:0.65rem;">
              <div style="color:#f59e0b;display:flex;gap:2px;">
                <?php for ($k = 1; $k <= 5; $k++): ?>
                  <span style="opacity:<?= $k <= (int)$rv['rating'] ? '1' : '0.25' ?>;"><?= icon('star', 'w-4 h-4') ?></span>
                <?php endfor; ?>
              </div>
              <span class="badge badge-muted"><?= e($rv['category']) ?></span>
            </div>
            <h4 style="margin:0 0 0.4rem;font-size:1.02rem;"><?= e($rv['headline']) ?></h4>
            <p style="margin:0 0 1rem;color:var(--text-muted);font-size:0.88rem;line-height:1.58;">"<?= e($rv['comment']) ?>"</p>
          </div>
          <div style="display:flex;align-items:center;justify-content:space-between;gap:0.6rem;border-top:1px solid var(--border);padding-top:0.8rem;">
            <div style="display:flex;align-items:center;gap:0.65rem;">
              <div class="avatar-circle avatar-sm"><?= e(initials($rv['reviewer_name'])) ?></div>
              <div>
                <div style="font-weight:700;font-size:0.86rem;"><?= e($rv['reviewer_name']) ?></div>
                <div style="font-size:0.74rem;color:var(--text-soft);"><?= e($rv['reviewer_role']) ?></div>
              </div>
            </div>
            <?php if (!empty($rv['is_verified'])): ?>
              <span class="badge badge-green" style="font-size:0.68rem;">Verified</span>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div id="faq" style="max-width:860px;margin:0 auto 3.5rem;" data-reveal>
      <div class="card card-pad">
        <h2 style="margin:0 0 1rem;font-size:1.5rem;">Frequently Asked Questions</h2>
        <?php foreach ($faqs as $idx => $q): ?>
          <div class="lp-faq-item <?= $idx === 0 ? 'open' : '' ?>">
            <button type="button" class="lp-faq-btn" onclick="this.parentElement.classList.toggle('open')">
              <span><?= e($q['title']) ?></span>
              <?= icon('chevron-down', 'w-4 h-4') ?>
            </button>
            <div class="lp-faq-body"><?= e($q['body']) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="lp-cta-banner" data-reveal>
      <h2 style="margin:0 0 0.65rem;font-size:clamp(1.65rem,3.2vw,2.4rem);font-weight:800;color:#ffffff;">
        Create an Account Now!
      </h2>
      <p style="max-width:600px;margin:0 auto 1.5rem;opacity:0.95;font-size:1rem;">
        Open your Coinza portfolio in under a minute. Access curated daily trading packages, AI bots, copy trading, and global stocks.
      </p>
      <div style="display:flex;justify-content:center;gap:0.85rem;flex-wrap:wrap;">
        <a href="<?= e(url($user ? 'dashboard.php' : 'register.php')) ?>" class="btn" style="background:#ffffff;color:#06230a;font-weight:800;padding:0.85rem 1.7rem;">
          <?= $user ? 'Open My Dashboard' : 'Create Free Account' ?>
        </a>
        <a href="#packages" class="btn" style="background:rgba(0,0,0,0.22);color:#ffffff;border-color:rgba(255,255,255,0.45);padding:0.85rem 1.5rem;">
          Compare Packages
        </a>
      </div>
    </div>
  </div>
</section>

<!-- 9. Multi-Column Footer (Transparent Dual Logo inheriting host background) -->
<footer class="lp-footer">
  <div class="container">
    <div class="lp-footer-grid">
      <div>
        <div style="margin-bottom:0.85rem;">
          <?= brand_logo_html($siteName, '34px') ?>
        </div>
        <p style="margin:0.65rem 0 0;color:var(--text-muted);font-size:0.88rem;max-width:300px;line-height:1.6;">
          <?= e($s['site_tagline'] ?? 'Your Crypto. Your Control.') ?> Unified multi-asset trading, daily packages, AI bots, and portfolio analytics.
        </p>
      </div>

      <div>
        <h4>Platform</h4>
        <ul>
          <li><a href="#portfolio">General Portfolio</a></li>
          <li><a href="#packages">Trading Packages</a></li>
          <li><a href="#markets">Stocks &amp; Crypto</a></li>
          <li><a href="#security">Security</a></li>
        </ul>
      </div>

      <div>
        <h4>Account</h4>
        <ul>
          <li><a href="<?= e(url('login.php')) ?>">Sign In</a></li>
          <li><a href="<?= e(url('register.php')) ?>">Create Account</a></li>
          <li><a href="<?= e(url('dashboard.php')) ?>">Portfolio Dashboard</a></li>
          <li><a href="<?= e(url('plans.php')) ?>">Investment Plans</a></li>
        </ul>
      </div>

      <div>
        <h4>Support</h4>
        <ul>
          <li><a href="#faq">FAQ</a></li>
          <li><a href="javascript:void(0)" onclick="openCoinzaChat()">Live Chat Support</a></li>
          <li><span style="color:var(--text-soft);"><?= e($s['support_email'] ?? 'support@coinza.io') ?></span></li>
        </ul>
      </div>
    </div>

    <div style="border-top:1px solid var(--border);padding-top:1.25rem;display:flex;flex-wrap:wrap;justify-content:space-between;gap:0.75rem;color:var(--text-soft);font-size:0.84rem;">
      <span><?= e($s['footer_copyright'] ?? 'All Rights Reserved © Coinza 2026') ?></span>
      <span>Your Crypto. Your Control.</span>
    </div>
  </div>
</footer>

<!-- Write a Review Modal -->
<div id="reviewModal" class="modal-backdrop">
  <div class="modal-card">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;">
      <h3 style="margin:0;">Share Your Coinza Review</h3>
      <button type="button" class="icon-btn" data-modal-close aria-label="Close">&times;</button>
    </div>
    <div id="reviewAlert" class="alert alert-success" style="display:none;"></div>
    <form id="reviewSubmitForm">
      <?= csrf_field() ?>
      <input type="hidden" id="reviewRatingInput" name="rating" value="5">
      <div class="form-group">
        <label class="form-label">Your Rating</label>
        <div class="lp-star-picker" id="reviewStarPicker">
          <?php for ($st = 1; $st <= 5; $st++): ?>
            <button type="button" class="lp-star-btn active" data-star="<?= $st ?>" aria-label="<?= $st ?> stars">
              <?= icon('star', 'w-4 h-4') ?>
            </button>
          <?php endfor; ?>
        </div>
      </div>
      <div class="grid grid-2" style="gap:0.75rem;">
        <div class="form-group">
          <label class="form-label">Your Name</label>
          <input type="text" name="reviewer_name" class="input" required value="<?= e($user['full_name'] ?? '') ?>" placeholder="Alex Morgan">
        </div>
        <div class="form-group">
          <label class="form-label">Category</label>
          <select name="category" class="select">
            <option value="Packages">Packages</option>
            <option value="AI Bots">AI Bots</option>
            <option value="Stocks">Stocks</option>
            <option value="Copy Trading">Copy Trading</option>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Headline</label>
        <input type="text" name="headline" class="input" required placeholder="e.g. Fast daily payouts & smooth UI">
      </div>
      <div class="form-group">
        <label class="form-label">Review</label>
        <textarea name="comment" class="textarea" rows="3" required placeholder="Share your experience with Coinza..."></textarea>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Submit Review</button>
    </form>
  </div>
</div>

<?php include __DIR__ . '/includes/chat_widget.php'; ?>
<script src="<?= e(url('assets/js/charts.js')) ?>"></script>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
<script>
  // Mobile Navigation Toggle
  const lpDrawer = document.getElementById('lpMobileDrawer');
  document.getElementById('lpMobileMenuBtn')?.addEventListener('click', () => {
    lpDrawer?.classList.toggle('open');
  });
  window.closeMobileMenu = function () {
    lpDrawer?.classList.remove('open');
  };

  // Hero Micro-Element Parallax Engine (Mouse Depth + Scroll Parallax, GPU-accelerated)
  (function () {
    const hero = document.getElementById('lpHeroSection');
    const items = Array.from(document.querySelectorAll('.lp-parallax-el'));
    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!hero || items.length === 0 || prefersReduced) return;

    let mouseNX = 0, mouseNY = 0, scrollY = window.scrollY || 0, rafPending = false;

    function updateTransforms() {
      rafPending = false;
      const clampedScroll = Math.min(scrollY, 900);
      items.forEach((el) => {
        const dx = parseFloat(el.dataset.depthX || '0');
        const dy = parseFloat(el.dataset.depthY || '0');
        const sc = parseFloat(el.dataset.scroll || '0');
        const tx = mouseNX * dx;
        const ty = mouseNY * dy + (clampedScroll * sc);
        el.style.transform = `translate3d(${tx.toFixed(2)}px, ${ty.toFixed(2)}px, 0)`;
      });
    }

    function schedule() {
      if (!rafPending) {
        rafPending = true;
        requestAnimationFrame(updateTransforms);
      }
    }

    hero.addEventListener('pointermove', (e) => {
      if (e.pointerType !== 'mouse') return;
      const rect = hero.getBoundingClientRect();
      mouseNX = ((e.clientX - rect.left) / Math.max(1, rect.width) - 0.5) * 2;
      mouseNY = ((e.clientY - rect.top) / Math.max(1, rect.height) - 0.5) * 2;
      schedule();
    });

    hero.addEventListener('pointerleave', () => {
      mouseNX = 0;
      mouseNY = 0;
      schedule();
    });

    window.addEventListener('scroll', () => {
      scrollY = window.scrollY || 0;
      schedule();
    }, { passive: true });
  })();

  // Scroll-Reveal Micro-Animations
  (function () {
    const revealEls = document.querySelectorAll('[data-reveal]');
    if (!('IntersectionObserver' in window)) {
      revealEls.forEach((el) => el.classList.add('revealed'));
      return;
    }
    const io = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('revealed');
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.08 });
    revealEls.forEach((el) => io.observe(el));
  })();

  // Portfolio Chart + Timeframe Switch
  const tfSeries = {
    '7d':  <?= json_encode($series7) ?>,
    '30d': <?= json_encode($series30) ?>,
    '90d': <?= json_encode($series90) ?>
  };
  renderCoinzaAreaChart('generalPortfolioChart', tfSeries['30d'].labels, tfSeries['30d'].values, '$');

  document.querySelectorAll('.lp-tf-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.querySelectorAll('.lp-tf-btn').forEach(function (b) {
        b.classList.remove('btn-primary');
        b.classList.add('btn-outline');
      });
      btn.classList.remove('btn-outline');
      btn.classList.add('btn-primary');
      const d = tfSeries[btn.dataset.tf];
      if (d) renderCoinzaAreaChart('generalPortfolioChart', d.labels, d.values, '$');
    });
  });

  // Live Package Daily Yield Slider
  const slider = document.getElementById('calcSlider');
  const amtLabel = document.getElementById('calcAmtLabel');
  function updateCalc(val) {
    const num = parseFloat(val) || 0;
    if (amtLabel) amtLabel.textContent = '$' + num.toLocaleString();
    document.querySelectorAll('.pkg-live-daily').forEach(function (el) {
      const roi = parseFloat(el.dataset.roi) || 0;
      const daily = (num * roi / 100).toFixed(2);
      el.textContent = '+$' + Number(daily).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '/day';
    });
  }
  slider?.addEventListener('input', function () { updateCalc(slider.value); });
  document.querySelectorAll('.lp-preset-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (slider) slider.value = btn.dataset.amt;
      updateCalc(btn.dataset.amt);
    });
  });

  // Market Table Asset Filter
  document.querySelectorAll('.lp-mkt-filter').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.querySelectorAll('.lp-mkt-filter').forEach(function (b) {
        b.classList.remove('btn-primary');
        b.classList.add('btn-outline');
      });
      btn.classList.remove('btn-outline');
      btn.classList.add('btn-primary');
      const f = btn.dataset.filter;
      document.querySelectorAll('#lpMarketTable tbody tr').forEach(function (row) {
        row.style.display = (f === 'all' || row.dataset.assetType === f) ? '' : 'none';
      });
    });
  });

  // Reviews Category Filter
  document.querySelectorAll('.lp-rev-filter').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.querySelectorAll('.lp-rev-filter').forEach(function (b) {
        b.classList.remove('btn-primary');
        b.classList.add('btn-outline');
      });
      btn.classList.remove('btn-outline');
      btn.classList.add('btn-primary');
      const cat = btn.dataset.revCat;
      document.querySelectorAll('.lp-review-card').forEach(function (card) {
        card.style.display = (cat === 'all' || card.dataset.revCat === cat) ? 'flex' : 'none';
      });
    });
  });

  // Review Star Picker & AJAX Submission
  const starInput = document.getElementById('reviewRatingInput');
  document.querySelectorAll('#reviewStarPicker .lp-star-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const val = parseInt(btn.dataset.star || '5', 10);
      if (starInput) starInput.value = String(val);
      document.querySelectorAll('#reviewStarPicker .lp-star-btn').forEach(function (b) {
        b.classList.toggle('active', parseInt(b.dataset.star || '0', 10) <= val);
      });
    });
  });

  document.getElementById('reviewSubmitForm')?.addEventListener('submit', function (e) {
    e.preventDefault();
    const form = e.target;
    const alertBox = document.getElementById('reviewAlert');
    const payload = {
      csrf_token: form.querySelector('input[name="csrf_token"]').value,
      rating: parseInt(form.rating.value, 10),
      reviewer_name: form.reviewer_name.value,
      category: form.category.value,
      headline: form.headline.value,
      comment: form.comment.value
    };
    fetch((window.COINZA_BASE_URL || '') + '/api/reviews.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    })
      .then((r) => r.json())
      .then((data) => {
        if (!alertBox) return;
        alertBox.style.display = 'flex';
        if (data && data.ok) {
          alertBox.className = 'alert alert-success';
          alertBox.textContent = data.message;
          form.reset();
        } else {
          alertBox.className = 'alert alert-error';
          alertBox.textContent = (data && data.error) || 'Could not submit review.';
        }
      })
      .catch(() => {
        if (alertBox) {
          alertBox.style.display = 'flex';
          alertBox.className = 'alert alert-error';
          alertBox.textContent = 'Network error submitting review.';
        }
      });
  });
</script>
</body>
</html>
