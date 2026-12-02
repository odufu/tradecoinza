<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';

/**
 * Idempotently installs the schema and populates rich initial seed data.
 * Safe to execute multiple times from CLI or web bootstrap.
 */
function seed_tradecoinza(): array
{
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $rootPdo = new PDO(
        sprintf('mysql:host=%s;port=%s;charset=utf8mb4', DB_HOST, DB_PORT),
        DB_USER,
        DB_PASS,
        $options
    );

    $schemaSql = file_get_contents(__DIR__ . '/schema.sql');
    if ($schemaSql === false) {
        throw new RuntimeException('Unable to load database/schema.sql');
    }
    $rootPdo->exec($schemaSql);

    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME),
        DB_USER,
        DB_PASS,
        $options
    );

    $seeded = [];

    // 1. Users (Admin + Demo Investor)
    $existingUsers = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($existingUsers === 0) {
        $stmt = $pdo->prepare(
            'INSERT INTO users (full_name, username, email, password_hash, role, status, kyc_status, phone, country, balance, total_deposited, total_withdrawn, total_profit, referral_code, theme_preference, last_seen_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
        );

        // Dedicated Admin Console account: cz_root_admin / console@coinza.io / CoinzaAdmin!2026#94
        $stmt->execute([
            'Coinza Administrator',
            'cz_root_admin',
            'console@coinza.io',
            password_hash('CoinzaAdmin!2026#94', PASSWORD_DEFAULT),
            'admin',
            'active',
            'verified',
            '+1 (800) 555-0199',
            'United States',
            50000.00,
            50000.00,
            0.00,
            0.00,
            'COINZAADMIN',
            'dark',
        ]);

        // Demo investor account: joel@coinza.io / Trader@12345
        $stmt->execute([
            'Joel Ekowoicho Odufu',
            'joelodufu',
            'joel@coinza.io',
            password_hash('Trader@12345', PASSWORD_DEFAULT),
            'user',
            'active',
            'verified',
            '+1 (415) 890-2214',
            'United States',
            4850.00,
            6000.00,
            750.00,
            920.50,
            'JOEL2026',
            'dark',
        ]);

        $seeded[] = 'users';
    }

    // 2. Payment Methods
    if ((int)$pdo->query('SELECT COUNT(*) FROM payment_methods')->fetchColumn() === 0) {
        $stmt = $pdo->prepare(
            'INSERT INTO payment_methods (name, symbol, network, wallet_address, min_deposit, min_withdrawal, icon_color, supports_deposit, supports_withdrawal, is_active, sort_order)
             VALUES (?, ?, ?, ?, ?, ?, ?, 1, 1, 1, ?)'
        );
        $methods = [
            ['USDT', 'USDT', 'TRC20 / ERC20', 'TY7kR8x9qP4vNm2Lp6Wc5Zs3Bn8Md9Q2Kx', 50.00, 20.00, '#14B8A6', 1],
            ['Ethereum', 'ETH', 'ERC20', '0x742d35Cc6634C0532925a3b844Bc454e4438f44e', 100.00, 30.00, '#6366F1', 2],
            ['Bitcoin', 'BTC', 'Bitcoin Network', 'bc1qxy2kgdygjrsqtzq2n0yrf2493p83kkfjhx0wlh', 100.00, 50.00, '#F59E0B', 3],
        ];
        foreach ($methods as $m) {
            $stmt->execute($m);
        }
        $seeded[] = 'payment_methods';
    }

    // 3. Trading Packages
    if ((int)$pdo->query('SELECT COUNT(*) FROM packages')->fetchColumn() === 0) {
        $stmt = $pdo->prepare(
            'INSERT INTO packages (name, slug, badge, description, min_amount, max_amount, daily_roi, duration_days, return_capital, risk_level, features_json, is_featured, is_active, sort_order)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?, 1, ?)'
        );
        $packages = [
            [
                'Starter Vault',
                'starter-vault',
                'Entry Tier',
                'Low-volatility stablecoin yield and blue-chip spot momentum engineered for steady daily compounding.',
                100.00, 2499.00, 1.80, 14, 'Low',
                json_encode(['Automated daily profit accrual', 'Principal returned on maturity', '24/7 portfolio dashboard tracking', 'Instant portfolio liquidity view']),
                0, 1,
            ],
            [
                'Momentum Pro',
                'momentum-pro',
                'Most Popular',
                'Balanced multi-asset strategy combining BTC/ETH swing execution and high-conviction tech equities.',
                2500.00, 14999.00, 2.65, 21, 'Moderate',
                json_encode(['Priority execution routing', 'Daily ROI payouts every 24h', 'AI volatility hedging protection', 'Dedicated support priority']),
                1, 2,
            ],
            [
                'Quant Elite',
                'quant-elite',
                'High Yield',
                'Institutional algorithmic arbitrage across spot, perpetual funding rates, and algorithmic equity baskets.',
                15000.00, 49999.00, 3.40, 30, 'Moderate',
                json_encode(['Multi-venue quantitative arbitrage', 'Real-time daily return telemetry', 'Zero platform management fee', 'Priority withdrawal processing']),
                0, 3,
            ],
            [
                'Institutional Apex',
                'institutional-apex',
                'VIP Desk',
                'Bespoke high-frequency portfolio mandate with full quantitative bot allocation and private account concierge.',
                50000.00, 500000.00, 4.50, 45, 'High',
                json_encode(['Custom algorithmic execution desk', 'Highest daily yield allocation', 'VIP account & concierge support', 'Full capital protection reserve']),
                0, 4,
            ],
        ];
        foreach ($packages as $p) {
            $stmt->execute($p);
        }
        $seeded[] = 'packages';
    }

    // 4. AI Trading Bots
    if ((int)$pdo->query('SELECT COUNT(*) FROM trading_bots')->fetchColumn() === 0) {
        $stmt = $pdo->prepare(
            'INSERT INTO trading_bots (name, strategy, description, daily_roi, win_rate, min_amount, max_amount, duration_days, active_users_count)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $bots = [
            ['Coinza Grid Scalper v4', 'Spot Range Grid', 'Captures high-frequency micro-swings on BTC/USDT and ETH/USDT inside dynamic volatility bands.', 2.10, 91.40, 250.00, 25000.00, 20, 482],
            ['Delta Arbitrage Neural', 'Funding Rate Arb', 'Market-neutral delta-hedged engine harvesting positive perpetual funding spreads automatically.', 2.85, 94.20, 1000.00, 75000.00, 30, 319],
            ['Apex Momentum AI', 'Cross-Asset Trend', 'Deep-learning breakout execution across top crypto pairs and NASDAQ momentum tickers.', 3.60, 87.80, 3000.00, 150000.00, 30, 195],
        ];
        foreach ($bots as $b) {
            $stmt->execute($b);
        }
        $seeded[] = 'trading_bots';
    }

    // 5. Copy Traders
    if ((int)$pdo->query('SELECT COUNT(*) FROM copy_traders')->fetchColumn() === 0) {
        $stmt = $pdo->prepare(
            'INSERT INTO copy_traders (name, handle, specialty, win_rate, daily_roi, monthly_return, followers_count, min_amount, duration_days, risk_score)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $traders = [
            ['Elena Vance', '@elenavance_fx', 'BTC & Tech Equities', 88.50, 2.30, 44.20, 1240, 250.00, 30, 2],
            ['Marcus Sterling', '@sterling_quant', 'Crypto Perpetuals', 85.20, 3.10, 58.90, 890, 500.00, 30, 3],
            ['Kenji Takahashi', '@kenji_alpha', 'AI Basket & Commodities', 91.00, 1.95, 36.40, 1510, 200.00, 21, 1],
        ];
        foreach ($traders as $t) {
            $stmt->execute($t);
        }
        $seeded[] = 'copy_traders';
    }

    // 6. Market Assets (Stocks & Crypto)
    if ((int)$pdo->query('SELECT COUNT(*) FROM market_assets')->fetchColumn() === 0) {
        $stmt = $pdo->prepare(
            'INSERT INTO market_assets (symbol, name, asset_type, price, change_24h, market_cap, sector) VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $assets = [
            ['BTC', 'Bitcoin', 'crypto', 94820.50, 3.42, '$1.87T', 'Digital Gold'],
            ['ETH', 'Ethereum', 'crypto', 3485.20, 4.18, '$419B', 'Smart Contracts'],
            ['SOL', 'Solana', 'crypto', 218.40, 6.25, '$103B', 'Layer 1'],
            ['BNB', 'BNB Chain', 'crypto', 642.10, 1.85, '$93B', 'Exchange Token'],
            ['AAPL', 'Apple Inc.', 'stock', 234.80, 1.42, '$3.55T', 'Consumer Tech'],
            ['NVDA', 'NVIDIA Corp.', 'stock', 142.65, 3.94, '$3.49T', 'Semiconductors'],
            ['TSLA', 'Tesla Inc.', 'stock', 348.20, 2.75, '$1.11T', 'EV & Robotics'],
            ['MSFT', 'Microsoft Corp.', 'stock', 428.90, 1.15, '$3.18T', 'Cloud & AI'],
        ];
        foreach ($assets as $a) {
            $stmt->execute($a);
        }
        $seeded[] = 'market_assets';
    }

    // 7. Sample Demo User Investment + Daily Profit History
    if ((int)$pdo->query('SELECT COUNT(*) FROM user_investments')->fetchColumn() === 0) {
        $traderId = (int)$pdo->query("SELECT id FROM users WHERE username = 'joelodufu' LIMIT 1")->fetchColumn();
        $pkg = $pdo->query("SELECT * FROM packages WHERE slug = 'momentum-pro' LIMIT 1")->fetch();
        if ($traderId && $pkg) {
            $amount = 2500.00;
            $dailyProfit = round($amount * (float)$pkg['daily_roi'] / 100, 2);
            $startedAt = (new DateTimeImmutable('-5 days'))->format('Y-m-d H:i:s');
            $lastPayout = (new DateTimeImmutable('-12 hours'))->format('Y-m-d H:i:s');
            $maturesAt = (new DateTimeImmutable('+' . ((int)$pkg['duration_days'] - 5) . ' days'))->format('Y-m-d H:i:s');

            $insInv = $pdo->prepare(
                'INSERT INTO user_investments (user_id, investment_type, reference_id, plan_name, amount, daily_roi, duration_days, days_credited, earned_amount, return_capital, status, started_at, last_payout_at, matures_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insInv->execute([
                $traderId, 'package', (int)$pkg['id'], $pkg['name'], $amount,
                (float)$pkg['daily_roi'], (int)$pkg['duration_days'], 5, $dailyProfit * 5, 1, 'active',
                $startedAt, $lastPayout, $maturesAt,
            ]);
            $invId = (int)$pdo->lastInsertId();

            $insProf = $pdo->prepare(
                'INSERT INTO profit_logs (user_id, investment_id, day_number, amount, roi_percent, note, credited_at) VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $insTx = $pdo->prepare(
                'INSERT INTO transactions (user_id, category, amount, payment_mode, status, reference_code, description, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );

            // Initial deposit transaction
            $insDep = $pdo->prepare(
                'INSERT INTO deposits (user_id, payment_method_id, method_name, amount, tracking_number, tracking_step, tx_reference, proof_note, status, reviewed_at, created_at) VALUES (?, 1, ?, ?, ?, 4, ?, ?, ?, ?, ?)'
            );
            $insDep->execute([$traderId, 'USDT', 6000.00, '1352980860', 'TRC20-99184720A', 'Initial portfolio funding', 'approved', $startedAt, $startedAt]);
            $insTx->execute([$traderId, 'deposit', 6000.00, 'USDT (TRC20)', 'approved', 'DEP-261201-INIT01', 'Approved USDT deposit', $startedAt]);
            $insTx->execute([$traderId, 'investment', $amount, $pkg['name'], 'completed', 'INV-261201-PLAN01', 'Subscribed to ' . $pkg['name'], $startedAt]);

            for ($d = 1; $d <= 5; $d++) {
                $dt = (new DateTimeImmutable('-' . (5 - $d) . ' days'))->format('Y-m-d H:i:s');
                $note = sprintf('%s — Day %d/%d (%s%% ROI)', $pkg['name'], $d, (int)$pkg['duration_days'], $pkg['daily_roi']);
                $insProf->execute([$traderId, $invId, $d, $dailyProfit, (float)$pkg['daily_roi'], $note, $dt]);
                $insTx->execute([$traderId, 'profit', $dailyProfit, $pkg['name'], 'completed', 'PRF-26120' . $d . '-AUTO0' . $d, $note, $dt]);
            }

            // Sample support chat greeting
            $insChat = $pdo->prepare('INSERT INTO support_messages (user_id, sender_role, sender_name, message, is_read) VALUES (?, ?, ?, ?, 1)');
            $insChat->execute([$traderId, 'admin', 'Coinza Support Desk', 'Welcome to Coinza! Ask us anytime about packages, deposits, or daily returns.']);

            $seeded[] = 'demo_portfolio';
        }
    }

    // 8. Landing Page CMS Settings
    if ((int)$pdo->query('SELECT COUNT(*) FROM landing_settings')->fetchColumn() === 0) {
        $stmt = $pdo->prepare(
            'INSERT INTO landing_settings (setting_key, setting_value, setting_type, label, section) VALUES (?, ?, ?, ?, ?)'
        );
        $settings = [
            ['site_name', 'Coinza', 'text', 'Platform Brand Name', 'brand'],
            ['site_tagline', 'Your Crypto. Your Control.', 'text', 'Brand Tagline', 'brand'],
            ['support_email', 'support@coinza.io', 'text', 'Support Email', 'brand'],
            ['footer_copyright', 'All Rights Reserved © Coinza 2026', 'text', 'Footer Copyright Text', 'brand'],
            ['hero_badge', 'LIVE INSTITUTIONAL PORTFOLIO & DAILY YIELD ENGINE', 'text', 'Hero Top Badge', 'hero'],
            ['hero_title', 'Trade Smarter. Watch Daily Returns Compound.', 'text', 'Hero Headline', 'hero'],
            ['hero_subtitle', 'Track the live Coinza general portfolio, select curated algorithmic trading packages, deploy AI trading bots, and monitor real-time daily returns from one unified dark & light workspace.', 'textarea', 'Hero Subheadline', 'hero'],
            ['hero_cta_primary', 'Start Investing Now', 'text', 'Primary CTA Button Text', 'hero'],
            ['hero_cta_secondary', 'Explore Trading Packages', 'text', 'Secondary CTA Button Text', 'hero'],
            ['hero_image', 'assets/branding/hero-dashboard.svg', 'image', 'Hero Showcase Image', 'hero'],
            ['stat_aum', '$148.6M+', 'text', 'General Portfolio AUM', 'portfolio'],
            ['stat_investors', '42,800+', 'text', 'Active Traders', 'portfolio'],
            ['stat_daily_payout', '$612,400', 'text', '24h Returns Distributed', 'portfolio'],
            ['stat_win_rate', '94.2%', 'text', 'Algorithmic Win Rate', 'portfolio'],
            ['portfolio_section_title', 'General Portfolio Performance', 'text', 'Portfolio Section Title', 'portfolio'],
            ['portfolio_section_subtitle', 'Live multi-asset allocation across Crypto Spot, AI Quant Bots, Blue-Chip Equities, and Master Copy Traders.', 'textarea', 'Portfolio Section Subtitle', 'portfolio'],
            ['packages_section_title', 'Curated Trading Packages', 'text', 'Packages Section Title', 'packages'],
            ['packages_section_subtitle', 'Choose a risk-calibrated strategy, fund your account with USDT, ETH, or BTC, and monitor transparent daily returns.', 'textarea', 'Packages Section Subtitle', 'packages'],
            ['features_section_title', 'Everything You Need to Control Your Crypto & Equities', 'text', 'Features Section Title', 'features'],
        ];
        foreach ($settings as $s) {
            $stmt->execute($s);
        }
        $seeded[] = 'landing_settings';
    }

    // 9. Landing Items (Features, Testimonials, FAQs)
    if ((int)$pdo->query('SELECT COUNT(*) FROM landing_items')->fetchColumn() === 0) {
        $stmt = $pdo->prepare(
            'INSERT INTO landing_items (item_type, title, subtitle, body, icon, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)'
        );
        $items = [
            ['feature', 'Daily Return Packages', 'Automated 24h Cycles', 'Select transparent fixed-duration trading packages with clear daily ROI rates and automatic profit ledger payouts.', 'trending-up', 1],
            ['feature', 'AI Trading Bots', '24/7 Neural Execution', 'Deploy quantitative grid scalpers and delta-neutral arbitrage bots without writing a single line of code.', 'cpu', 2],
            ['feature', 'Purchase Global Stocks', 'Fractional Equity Access', 'Diversify crypto returns directly into top-performing global equities like AAPL, NVDA, TSLA, and MSFT.', 'bar-chart-2', 3],
            ['feature', 'Copy Pro Traders', 'Mirror Proven Alpha', 'Follow verified master strategists with transparent win rates and automated proportional position sizing.', 'users', 4],
            ['feature', 'Multi-Rail Funding', 'USDT, ETH & BTC', 'Fund your account seamlessly via USDT, Ethereum, or Bitcoin with real-time transaction records and tracking.', 'wallet', 5],
            ['feature', 'Secure Area Withdrawals', 'Protected Payouts', 'Every withdrawal is safeguarded by password identity confirmation, optional PIN security, and full audit logs.', 'shield', 6],
            ['testimonial', 'David K.', 'Quant Elite Investor', 'The daily profit tracker and clean dark/light portfolio dashboard make monitoring active packages effortless.', 'star', 1],
            ['testimonial', 'Amara O.', 'Momentum Pro Member', 'Being able to hold stocks alongside my USDT trading packages in one interface is a game changer.', 'star', 2],
            ['testimonial', 'Sophia L.', 'AI Bot User', 'Support replies right inside the live chat widget and every deposit and return shows clearly in Transactions.', 'star', 3],
            ['faq', 'How do daily returns work on Coinza?', 'Daily Accrual Cycle', 'Once you select and activate a trading package from your balance, returns are calculated every 24 hours based on the package daily ROI and credited automatically to your balance and Profit History.', 'help-circle', 1],
            ['faq', 'How do I fund my account and withdraw?', 'Crypto Rails', 'Navigate to Fund Account to deposit via USDT, Ethereum, or Bitcoin. Withdrawals pass through the Secure Area password check and are tracked in Transaction Records.', 'help-circle', 2],
            ['faq', 'Can I switch between Dark and Light mode?', 'Adaptive Theme', 'Yes! Click the Moon/Sun icon in the top navigation bar on any public, user, or admin page to toggle between Coinza Dark and Light mode.', 'help-circle', 3],
        ];
        foreach ($items as $it) {
            $stmt->execute($it);
        }
        $seeded[] = 'landing_items';
    }

    // 10. Verified Platform Reviews
    if ((int)$pdo->query('SELECT COUNT(*) FROM reviews')->fetchColumn() === 0) {
        $stmt = $pdo->prepare(
            'INSERT INTO reviews (reviewer_name, reviewer_role, category, rating, headline, comment, is_verified, status, created_at)
             VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?)'
        );
        $reviews = [
            ['Daniel Mensah', 'Quant Elite Investor', 'Packages', 5, 'Consistent daily accruals with zero friction', 'I started with Momentum Pro and scaled up to Quant Elite after watching five straight daily return cycles hit my ledger on schedule.', 'approved', date('Y-m-d H:i:s', strtotime('-12 days'))],
            ['Rachel Chen', 'AI Bot Trader', 'AI Bots', 5, 'Delta Arbitrage Neural performs smoothly', 'Deploying the arbitrage bot took two clicks from my USDT balance. Both dark mode and mobile profit tracking feel genuinely institutional.', 'approved', date('Y-m-d H:i:s', strtotime('-9 days'))],
            ['Tunde Adeyemi', 'Equity & Crypto Holder', 'Stocks', 5, 'Love holding fractional NVDA & AAPL alongside BTC', 'Most crypto platforms ignore stocks. Having NVDA, AAPL, and daily trading packages inside one Coinza wallet saves hours every week.', 'approved', date('Y-m-d H:i:s', strtotime('-6 days'))],
            ['Claire Beaumont', 'Copy Trading Member', 'Copy Trading', 5, 'Transparent master trader statistics', 'Following Elena Vance has been effortless. Every daily payout and transaction shows up cleanly in Transaction Records.', 'approved', date('Y-m-d H:i:s', strtotime('-4 days'))],
            ['Mateo Silva', 'Starter Vault User', 'Packages', 4, 'Clean UI and responsive live support', 'Asked a question in the live chat before depositing via USDT TRC20 and got an instant reply right inside the widget.', 'approved', date('Y-m-d H:i:s', strtotime('-2 days'))],
            ['Hannah Brooks', 'Institutional Apex Client', 'Packages', 5, 'Secure Area withdrawals give real peace of mind', 'Requiring password confirmation and a personal withdrawal PIN before funds move makes Coinza feel rock solid.', 'approved', date('Y-m-d H:i:s', strtotime('-1 days'))],
        ];
        foreach ($reviews as $rv) {
            $stmt->execute($rv);
        }
        $seeded[] = 'reviews';
    }

    return $seeded;
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $res = seed_tradecoinza();
    echo "Coinza database initialized. Newly seeded tables: " . ($res ? implode(', ', $res) : 'already seeded') . PHP_EOL;
}
