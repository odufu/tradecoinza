-- MariaDB dump 10.19  Distrib 10.11.19-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: tradecoinza
-- ------------------------------------------------------
-- Server version	10.11.19-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `copy_traders`
--

DROP TABLE IF EXISTS `copy_traders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `copy_traders` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `handle` varchar(60) NOT NULL,
  `specialty` varchar(100) NOT NULL,
  `win_rate` decimal(5,2) NOT NULL DEFAULT 84.00,
  `daily_roi` decimal(6,2) NOT NULL DEFAULT 2.40,
  `monthly_return` decimal(6,2) NOT NULL DEFAULT 42.50,
  `followers_count` int(10) unsigned NOT NULL DEFAULT 410,
  `min_amount` decimal(16,2) NOT NULL DEFAULT 200.00,
  `duration_days` int(10) unsigned NOT NULL DEFAULT 30,
  `risk_score` tinyint(3) unsigned NOT NULL DEFAULT 3,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `copy_traders`
--

LOCK TABLES `copy_traders` WRITE;
/*!40000 ALTER TABLE `copy_traders` DISABLE KEYS */;
INSERT INTO `copy_traders` VALUES
(1,'Elena Vance','@elenavance_fx','BTC & Tech Equities',88.50,2.30,44.20,1240,250.00,30,2,1,'2026-12-02 02:18:39'),
(2,'Marcus Sterling','@sterling_quant','Crypto Perpetuals',85.20,3.10,58.90,890,500.00,30,3,1,'2026-12-02 02:18:39'),
(3,'Kenji Takahashi','@kenji_alpha','AI Basket & Commodities',91.00,1.95,36.40,1510,200.00,21,1,1,'2026-12-02 02:18:39');
/*!40000 ALTER TABLE `copy_traders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `deposits`
--

DROP TABLE IF EXISTS `deposits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `deposits` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `payment_method_id` int(10) unsigned DEFAULT NULL,
  `target_package_id` int(10) unsigned DEFAULT NULL,
  `method_name` varchar(60) NOT NULL,
  `amount` decimal(16,2) NOT NULL,
  `tracking_number` varchar(24) NOT NULL DEFAULT '',
  `tracking_step` tinyint(3) unsigned NOT NULL DEFAULT 2,
  `tx_reference` varchar(160) DEFAULT NULL,
  `proof_note` varchar(255) DEFAULT NULL,
  `proof_file_path` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `admin_note` varchar(255) DEFAULT NULL,
  `reviewed_by` int(10) unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_dep_user` (`user_id`),
  CONSTRAINT `fk_dep_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `deposits`
--

LOCK TABLES `deposits` WRITE;
/*!40000 ALTER TABLE `deposits` DISABLE KEYS */;
INSERT INTO `deposits` VALUES
(1,2,1,NULL,'USDT',6000.00,'1352980860',4,'TRC20-99184720A','Initial portfolio funding',NULL,'approved',NULL,NULL,'2026-11-27 02:18:39','2026-11-27 02:18:39');
/*!40000 ALTER TABLE `deposits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `landing_items`
--

DROP TABLE IF EXISTS `landing_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `landing_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `item_type` enum('feature','faq','testimonial') NOT NULL,
  `title` varchar(160) NOT NULL,
  `subtitle` varchar(160) DEFAULT NULL,
  `body` text NOT NULL,
  `icon` varchar(60) DEFAULT 'shield',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `landing_items`
--

LOCK TABLES `landing_items` WRITE;
/*!40000 ALTER TABLE `landing_items` DISABLE KEYS */;
INSERT INTO `landing_items` VALUES
(1,'feature','Daily Return Packages','Automated 24h Cycles','Select transparent fixed-duration trading packages with clear daily ROI rates and automatic profit ledger payouts.','trending-up',1,1),
(2,'feature','AI Trading Bots','24/7 Neural Execution','Deploy quantitative grid scalpers and delta-neutral arbitrage bots without writing a single line of code.','cpu',2,1),
(3,'feature','Purchase Global Stocks','Fractional Equity Access','Diversify crypto returns directly into top-performing global equities like AAPL, NVDA, TSLA, and MSFT.','bar-chart-2',3,1),
(4,'feature','Copy Pro Traders','Mirror Proven Alpha','Follow verified master strategists with transparent win rates and automated proportional position sizing.','users',4,1),
(5,'feature','Multi-Rail Funding','USDT, ETH & BTC','Fund your account seamlessly via USDT, Ethereum, or Bitcoin with real-time transaction records and tracking.','wallet',5,1),
(6,'feature','Secure Area Withdrawals','Protected Payouts','Every withdrawal is safeguarded by password identity confirmation, optional PIN security, and full audit logs.','shield',6,1),
(7,'testimonial','David K.','Quant Elite Investor','The daily profit tracker and clean dark/light portfolio dashboard make monitoring active packages effortless.','star',1,1),
(8,'testimonial','Amara O.','Momentum Pro Member','Being able to hold stocks alongside my USDT trading packages in one interface is a game changer.','star',2,1),
(9,'testimonial','Sophia L.','AI Bot User','Support replies right inside the live chat widget and every deposit and return shows clearly in Transactions.','star',3,1),
(10,'faq','How do daily returns work on Coinza?','Daily Accrual Cycle','Once you select and activate a trading package from your balance, returns are calculated every 24 hours based on the package daily ROI and credited automatically to your balance and Profit History.','help-circle',1,1),
(11,'faq','How do I fund my account and withdraw?','Crypto Rails','Navigate to Fund Account to deposit via USDT, Ethereum, or Bitcoin. Withdrawals pass through the Secure Area password check and are tracked in Transaction Records.','help-circle',2,1),
(12,'faq','Can I switch between Dark and Light mode?','Adaptive Theme','Yes! Click the Moon/Sun icon in the top navigation bar on any public, user, or admin page to toggle between Coinza Dark and Light mode.','help-circle',3,1);
/*!40000 ALTER TABLE `landing_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `landing_settings`
--

DROP TABLE IF EXISTS `landing_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `landing_settings` (
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text NOT NULL,
  `setting_type` enum('text','textarea','image','number','boolean') NOT NULL DEFAULT 'text',
  `label` varchar(120) NOT NULL,
  `section` varchar(60) NOT NULL DEFAULT 'hero',
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `landing_settings`
--

LOCK TABLES `landing_settings` WRITE;
/*!40000 ALTER TABLE `landing_settings` DISABLE KEYS */;
INSERT INTO `landing_settings` VALUES
('features_section_title','Everything You Need to Control Your Crypto & Equities','text','Features Section Title','features','2026-12-02 02:18:39'),
('footer_copyright','All Rights Reserved © Coinza 2026','text','Footer Copyright Text','brand','2026-12-02 02:18:39'),
('hero_badge','LIVE INSTITUTIONAL PORTFOLIO & DAILY YIELD ENGINE','text','Hero Top Badge','hero','2026-12-02 02:18:39'),
('hero_cta_primary','Start Investing Now','text','Primary CTA Button Text','hero','2026-12-02 02:18:39'),
('hero_cta_secondary','Explore Trading Packages','text','Secondary CTA Button Text','hero','2026-12-02 02:18:39'),
('hero_image','assets/branding/hero-dashboard.svg','image','Hero Showcase Image','hero','2026-12-02 02:18:39'),
('hero_subtitle','Track the live Coinza general portfolio, select curated algorithmic trading packages, deploy AI trading bots, and monitor real-time daily returns from one unified dark & light workspace.','textarea','Hero Subheadline','hero','2026-12-02 02:18:39'),
('hero_title','Trade Smarter. Watch Daily Returns Compound.','text','Hero Headline','hero','2026-12-02 04:20:11'),
('packages_section_subtitle','Choose a risk-calibrated strategy, fund your account with USDT, ETH, or BTC, and monitor transparent daily returns.','textarea','Packages Section Subtitle','packages','2026-12-02 02:18:39'),
('packages_section_title','Curated Trading Packages','text','Packages Section Title','packages','2026-12-02 02:18:39'),
('portfolio_section_subtitle','Live multi-asset allocation across Crypto Spot, AI Quant Bots, Blue-Chip Equities, and Master Copy Traders.','textarea','Portfolio Section Subtitle','portfolio','2026-12-02 02:18:39'),
('portfolio_section_title','General Portfolio Performance','text','Portfolio Section Title','portfolio','2026-12-02 02:18:39'),
('site_name','Coinza','text','Platform Brand Name','brand','2026-12-02 02:18:39'),
('site_tagline','Your Crypto. Your Control.','text','Brand Tagline','brand','2026-12-02 02:18:39'),
('stat_aum','$148.6M+','text','General Portfolio AUM','portfolio','2026-12-02 02:18:39'),
('stat_daily_payout','$612,400','text','24h Returns Distributed','portfolio','2026-12-02 02:18:39'),
('stat_investors','42,800+','text','Active Traders','portfolio','2026-12-02 02:18:39'),
('stat_win_rate','94.2%','text','Algorithmic Win Rate','portfolio','2026-12-02 02:18:39'),
('support_email','support@coinza.io','text','Support Email','brand','2026-12-02 02:18:39');
/*!40000 ALTER TABLE `landing_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `market_assets`
--

DROP TABLE IF EXISTS `market_assets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `market_assets` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `symbol` varchar(20) NOT NULL,
  `name` varchar(100) NOT NULL,
  `asset_type` enum('stock','crypto') NOT NULL DEFAULT 'stock',
  `price` decimal(16,2) NOT NULL,
  `change_24h` decimal(6,2) NOT NULL DEFAULT 0.00,
  `market_cap` varchar(40) DEFAULT NULL,
  `sector` varchar(60) DEFAULT 'Technology',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `symbol` (`symbol`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `market_assets`
--

LOCK TABLES `market_assets` WRITE;
/*!40000 ALTER TABLE `market_assets` DISABLE KEYS */;
INSERT INTO `market_assets` VALUES
(1,'BTC','Bitcoin','crypto',94820.50,3.42,'$1.87T','Digital Gold',1,'2026-12-02 02:18:39'),
(2,'ETH','Ethereum','crypto',3485.20,4.18,'$419B','Smart Contracts',1,'2026-12-02 02:18:39'),
(3,'SOL','Solana','crypto',218.40,6.25,'$103B','Layer 1',1,'2026-12-02 02:18:39'),
(4,'BNB','BNB Chain','crypto',642.10,1.85,'$93B','Exchange Token',1,'2026-12-02 02:18:39'),
(5,'AAPL','Apple Inc.','stock',234.80,1.42,'$3.55T','Consumer Tech',1,'2026-12-02 02:18:39'),
(6,'NVDA','NVIDIA Corp.','stock',142.65,3.94,'$3.49T','Semiconductors',1,'2026-12-02 02:18:39'),
(7,'TSLA','Tesla Inc.','stock',348.20,2.75,'$1.11T','EV & Robotics',1,'2026-12-02 02:18:39'),
(8,'MSFT','Microsoft Corp.','stock',428.90,1.15,'$3.18T','Cloud & AI',1,'2026-12-02 02:18:39');
/*!40000 ALTER TABLE `market_assets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `packages`
--

DROP TABLE IF EXISTS `packages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `packages` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `badge` varchar(50) DEFAULT 'Popular',
  `description` text DEFAULT NULL,
  `min_amount` decimal(16,2) NOT NULL,
  `max_amount` decimal(16,2) NOT NULL,
  `daily_roi` decimal(6,2) NOT NULL,
  `duration_days` int(10) unsigned NOT NULL,
  `return_capital` tinyint(1) NOT NULL DEFAULT 1,
  `risk_level` enum('Low','Moderate','High') NOT NULL DEFAULT 'Moderate',
  `features_json` text DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `packages`
--

LOCK TABLES `packages` WRITE;
/*!40000 ALTER TABLE `packages` DISABLE KEYS */;
INSERT INTO `packages` VALUES
(1,'Starter Vault','starter-vault','Entry Tier','Low-volatility stablecoin yield and blue-chip spot momentum engineered for steady daily compounding.',100.00,2499.00,1.80,14,1,'Low','[\"Automated daily profit accrual\",\"Principal returned on maturity\",\"24\\/7 portfolio dashboard tracking\",\"Instant portfolio liquidity view\"]',0,1,1,'2026-12-02 02:18:39'),
(2,'Momentum Pro','momentum-pro','Most Popular','Balanced multi-asset strategy combining BTC/ETH swing execution and high-conviction tech equities.',2500.00,14999.00,2.65,21,1,'Moderate','[\"Priority execution routing\",\"Daily ROI payouts every 24h\",\"AI volatility hedging protection\",\"Dedicated support priority\"]',1,1,2,'2026-12-02 02:18:39'),
(3,'Quant Elite','quant-elite','High Yield','Institutional algorithmic arbitrage across spot, perpetual funding rates, and algorithmic equity baskets.',15000.00,49999.00,3.40,30,1,'Moderate','[\"Multi-venue quantitative arbitrage\",\"Real-time daily return telemetry\",\"Zero platform management fee\",\"Priority withdrawal processing\"]',0,1,3,'2026-12-02 02:18:39'),
(4,'Institutional Apex','institutional-apex','VIP Desk','Bespoke high-frequency portfolio mandate with full quantitative bot allocation and private account concierge.',50000.00,500000.00,4.50,45,1,'High','[\"Custom algorithmic execution desk\",\"Highest daily yield allocation\",\"VIP account & concierge support\",\"Full capital protection reserve\"]',0,1,4,'2026-12-02 02:18:39');
/*!40000 ALTER TABLE `packages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payment_methods`
--

DROP TABLE IF EXISTS `payment_methods`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `payment_methods` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(60) NOT NULL,
  `symbol` varchar(20) NOT NULL,
  `network` varchar(60) NOT NULL DEFAULT 'ERC20',
  `wallet_address` varchar(255) NOT NULL,
  `min_deposit` decimal(16,2) NOT NULL DEFAULT 50.00,
  `min_withdrawal` decimal(16,2) NOT NULL DEFAULT 20.00,
  `icon_color` varchar(24) NOT NULL DEFAULT '#16A34A',
  `supports_deposit` tinyint(1) NOT NULL DEFAULT 1,
  `supports_withdrawal` tinyint(1) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payment_methods`
--

LOCK TABLES `payment_methods` WRITE;
/*!40000 ALTER TABLE `payment_methods` DISABLE KEYS */;
INSERT INTO `payment_methods` VALUES
(1,'USDT','USDT','TRC20 / ERC20','TY7kR8x9qP4vNm2Lp6Wc5Zs3Bn8Md9Q2Kx',50.00,20.00,'#14B8A6',1,1,1,1),
(2,'Ethereum','ETH','ERC20','0x742d35Cc6634C0532925a3b844Bc454e4438f44e',100.00,30.00,'#6366F1',1,1,1,2),
(3,'Bitcoin','BTC','Bitcoin Network','bc1qxy2kgdygjrsqtzq2n0yrf2493p83kkfjhx0wlh',100.00,50.00,'#F59E0B',1,1,1,3);
/*!40000 ALTER TABLE `payment_methods` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `profit_logs`
--

DROP TABLE IF EXISTS `profit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `profit_logs` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `investment_id` int(10) unsigned NOT NULL,
  `day_number` int(10) unsigned NOT NULL,
  `amount` decimal(16,2) NOT NULL,
  `roi_percent` decimal(6,2) NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `credited_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_profit_user` (`user_id`),
  KEY `fk_profit_inv` (`investment_id`),
  CONSTRAINT `fk_profit_inv` FOREIGN KEY (`investment_id`) REFERENCES `user_investments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_profit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `profit_logs`
--

LOCK TABLES `profit_logs` WRITE;
/*!40000 ALTER TABLE `profit_logs` DISABLE KEYS */;
INSERT INTO `profit_logs` VALUES
(1,2,1,1,66.25,2.65,'Momentum Pro — Day 1/21 (2.65% ROI)','2026-11-28 02:18:39'),
(2,2,1,2,66.25,2.65,'Momentum Pro — Day 2/21 (2.65% ROI)','2026-11-29 02:18:39'),
(3,2,1,3,66.25,2.65,'Momentum Pro — Day 3/21 (2.65% ROI)','2026-11-30 02:18:39'),
(4,2,1,4,66.25,2.65,'Momentum Pro — Day 4/21 (2.65% ROI)','2026-12-01 02:18:39'),
(5,2,1,5,66.25,2.65,'Momentum Pro — Day 5/21 (2.65% ROI)','2026-12-02 02:18:39');
/*!40000 ALTER TABLE `profit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reviews`
--

DROP TABLE IF EXISTS `reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `reviews` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `reviewer_name` varchar(100) NOT NULL,
  `reviewer_role` varchar(100) NOT NULL DEFAULT 'Verified Trader',
  `category` varchar(60) NOT NULL DEFAULT 'Packages',
  `rating` tinyint(3) unsigned NOT NULL DEFAULT 5,
  `headline` varchar(160) NOT NULL,
  `comment` text NOT NULL,
  `is_verified` tinyint(1) NOT NULL DEFAULT 1,
  `status` enum('approved','pending','hidden') NOT NULL DEFAULT 'approved',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_reviews_user` (`user_id`),
  CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reviews`
--

LOCK TABLES `reviews` WRITE;
/*!40000 ALTER TABLE `reviews` DISABLE KEYS */;
INSERT INTO `reviews` VALUES
(1,NULL,'Daniel Mensah','Quant Elite Investor','Packages',5,'Consistent daily accruals with zero friction','I started with Momentum Pro and scaled up to Quant Elite after watching five straight daily return cycles hit my ledger on schedule.',1,'approved','2026-11-20 03:59:53'),
(2,NULL,'Rachel Chen','AI Bot Trader','AI Bots',5,'Delta Arbitrage Neural performs smoothly','Deploying the arbitrage bot took two clicks from my USDT balance. Both dark mode and mobile profit tracking feel genuinely institutional.',1,'approved','2026-11-23 03:59:53'),
(3,NULL,'Tunde Adeyemi','Equity & Crypto Holder','Stocks',5,'Love holding fractional NVDA & AAPL alongside BTC','Most crypto platforms ignore stocks. Having NVDA, AAPL, and daily trading packages inside one Coinza wallet saves hours every week.',1,'approved','2026-11-26 03:59:53'),
(4,NULL,'Claire Beaumont','Copy Trading Member','Copy Trading',5,'Transparent master trader statistics','Following Elena Vance has been effortless. Every daily payout and transaction shows up cleanly in Transaction Records.',1,'approved','2026-11-28 03:59:53'),
(5,NULL,'Mateo Silva','Starter Vault User','Packages',4,'Clean UI and responsive live support','Asked a question in the live chat before depositing via USDT TRC20 and got an instant reply right inside the widget.',1,'approved','2026-11-30 03:59:53'),
(6,NULL,'Hannah Brooks','Institutional Apex Client','Packages',5,'Secure Area withdrawals give real peace of mind','Requiring password confirmation and a personal withdrawal PIN before funds move makes Coinza feel rock solid.',1,'approved','2026-12-01 03:59:53');
/*!40000 ALTER TABLE `reviews` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `support_messages`
--

DROP TABLE IF EXISTS `support_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `support_messages` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `guest_session_id` varchar(100) DEFAULT NULL,
  `sender_role` enum('user','admin') NOT NULL DEFAULT 'user',
  `sender_name` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_chat_user` (`user_id`),
  CONSTRAINT `fk_chat_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `support_messages`
--

LOCK TABLES `support_messages` WRITE;
/*!40000 ALTER TABLE `support_messages` DISABLE KEYS */;
INSERT INTO `support_messages` VALUES
(1,2,NULL,'admin','Coinza Support Desk','Welcome to Coinza! Ask us anytime about packages, deposits, or daily returns.',1,'2026-12-02 02:18:39'),
(5,NULL,'guest_7f7cbf1714ec1c3b','user','Visitor','Hello',1,'2026-12-02 03:07:08'),
(6,NULL,'guest_7f7cbf1714ec1c3b','user','Visitor','how far',1,'2026-12-02 03:07:09'),
(7,NULL,'guest_7f7cbf1714ec1c3b','user','Visitor','whats up today',1,'2026-12-02 03:08:48'),
(11,5,NULL,'admin','Coinza Support Desk','Welcome to Coinza! Fund your account or select a trading package to start watching daily returns.',0,'2026-12-02 03:31:15'),
(15,5,NULL,'user','JOEL ODUFU','hello',1,'2026-12-02 03:39:38');
/*!40000 ALTER TABLE `support_messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `trading_bots`
--

DROP TABLE IF EXISTS `trading_bots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `trading_bots` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `strategy` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `daily_roi` decimal(6,2) NOT NULL,
  `win_rate` decimal(5,2) NOT NULL DEFAULT 89.50,
  `min_amount` decimal(16,2) NOT NULL DEFAULT 250.00,
  `max_amount` decimal(16,2) NOT NULL DEFAULT 50000.00,
  `duration_days` int(10) unsigned NOT NULL DEFAULT 30,
  `active_users_count` int(10) unsigned NOT NULL DEFAULT 120,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `trading_bots`
--

LOCK TABLES `trading_bots` WRITE;
/*!40000 ALTER TABLE `trading_bots` DISABLE KEYS */;
INSERT INTO `trading_bots` VALUES
(1,'Coinza Grid Scalper v4','Spot Range Grid','Captures high-frequency micro-swings on BTC/USDT and ETH/USDT inside dynamic volatility bands.',2.10,91.40,250.00,25000.00,20,482,1,'2026-12-02 02:18:39'),
(2,'Delta Arbitrage Neural','Funding Rate Arb','Market-neutral delta-hedged engine harvesting positive perpetual funding spreads automatically.',2.85,94.20,1000.00,75000.00,30,319,1,'2026-12-02 02:18:39'),
(3,'Apex Momentum AI','Cross-Asset Trend','Deep-learning breakout execution across top crypto pairs and NASDAQ momentum tickers.',3.60,87.80,3000.00,150000.00,30,195,1,'2026-12-02 02:18:39');
/*!40000 ALTER TABLE `trading_bots` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `transactions`
--

DROP TABLE IF EXISTS `transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `transactions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `category` enum('deposit','withdrawal','investment','profit','stock_buy','stock_sell','referral','adjustment') NOT NULL,
  `amount` decimal(16,2) NOT NULL,
  `payment_mode` varchar(100) NOT NULL,
  `status` enum('pending','completed','approved','rejected','cancelled') NOT NULL DEFAULT 'completed',
  `reference_code` varchar(64) NOT NULL,
  `tracking_number` varchar(24) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_tx_user` (`user_id`),
  CONSTRAINT `fk_tx_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=87 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transactions`
--

LOCK TABLES `transactions` WRITE;
/*!40000 ALTER TABLE `transactions` DISABLE KEYS */;
INSERT INTO `transactions` VALUES
(1,2,'deposit',6000.00,'USDT (TRC20)','approved','DEP-261201-INIT01','1352980860','Approved USDT deposit','2026-11-27 02:18:39'),
(2,2,'investment',2500.00,'Momentum Pro','completed','INV-261201-PLAN01',NULL,'Subscribed to Momentum Pro','2026-11-27 02:18:39'),
(3,2,'profit',66.25,'Momentum Pro','completed','PRF-261201-AUTO01',NULL,'Momentum Pro — Day 1/21 (2.65% ROI)','2026-11-28 02:18:39'),
(4,2,'profit',66.25,'Momentum Pro','completed','PRF-261202-AUTO02',NULL,'Momentum Pro — Day 2/21 (2.65% ROI)','2026-11-29 02:18:39'),
(5,2,'profit',66.25,'Momentum Pro','completed','PRF-261203-AUTO03',NULL,'Momentum Pro — Day 3/21 (2.65% ROI)','2026-11-30 02:18:39'),
(6,2,'profit',66.25,'Momentum Pro','completed','PRF-261204-AUTO04',NULL,'Momentum Pro — Day 4/21 (2.65% ROI)','2026-12-01 02:18:39'),
(7,2,'profit',66.25,'Momentum Pro','completed','PRF-261205-AUTO05',NULL,'Momentum Pro — Day 5/21 (2.65% ROI)','2026-12-02 02:18:39'),
(73,5,'adjustment',300.00,'Admin Credit','completed','ADM-261202-7D22D4',NULL,'Admin balance adjustment','2026-12-02 04:12:22');
/*!40000 ALTER TABLE `transactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_holdings`
--

DROP TABLE IF EXISTS `user_holdings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_holdings` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `asset_id` int(10) unsigned NOT NULL,
  `shares` decimal(16,6) NOT NULL DEFAULT 0.000000,
  `avg_buy_price` decimal(16,2) NOT NULL DEFAULT 0.00,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_asset` (`user_id`,`asset_id`),
  KEY `fk_holdings_asset` (`asset_id`),
  CONSTRAINT `fk_holdings_asset` FOREIGN KEY (`asset_id`) REFERENCES `market_assets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_holdings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_holdings`
--

LOCK TABLES `user_holdings` WRITE;
/*!40000 ALTER TABLE `user_holdings` DISABLE KEYS */;
/*!40000 ALTER TABLE `user_holdings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_investments`
--

DROP TABLE IF EXISTS `user_investments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_investments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `investment_type` enum('package','bot','copy_trade') NOT NULL DEFAULT 'package',
  `reference_id` int(10) unsigned NOT NULL,
  `plan_name` varchar(120) NOT NULL,
  `amount` decimal(16,2) NOT NULL,
  `daily_roi` decimal(6,2) NOT NULL,
  `duration_days` int(10) unsigned NOT NULL,
  `days_credited` int(10) unsigned NOT NULL DEFAULT 0,
  `earned_amount` decimal(16,2) NOT NULL DEFAULT 0.00,
  `return_capital` tinyint(1) NOT NULL DEFAULT 1,
  `status` enum('active','paused','completed','cancelled') NOT NULL DEFAULT 'active',
  `started_at` datetime NOT NULL DEFAULT current_timestamp(),
  `last_payout_at` datetime NOT NULL DEFAULT current_timestamp(),
  `matures_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_inv_user` (`user_id`),
  CONSTRAINT `fk_inv_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_investments`
--

LOCK TABLES `user_investments` WRITE;
/*!40000 ALTER TABLE `user_investments` DISABLE KEYS */;
INSERT INTO `user_investments` VALUES
(1,2,'package',2,'Momentum Pro',2500.00,2.65,21,5,331.25,1,'active','2026-11-27 02:18:39','2026-12-02 04:20:10','2026-12-18 02:18:39');
/*!40000 ALTER TABLE `user_investments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `full_name` varchar(120) NOT NULL,
  `username` varchar(60) NOT NULL,
  `email` varchar(160) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `withdrawal_pin_hash` varchar(255) DEFAULT NULL,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `status` enum('active','suspended') NOT NULL DEFAULT 'active',
  `kyc_status` enum('unverified','pending','verified','rejected') NOT NULL DEFAULT 'unverified',
  `kyc_id_type` varchar(60) DEFAULT NULL,
  `kyc_id_number` varchar(100) DEFAULT NULL,
  `kyc_document_path` varchar(255) DEFAULT NULL,
  `kyc_note` varchar(255) DEFAULT NULL,
  `phone` varchar(40) DEFAULT NULL,
  `country` varchar(80) DEFAULT 'United States',
  `avatar_path` varchar(255) DEFAULT NULL,
  `balance` decimal(16,2) NOT NULL DEFAULT 0.00,
  `total_deposited` decimal(16,2) NOT NULL DEFAULT 0.00,
  `total_withdrawn` decimal(16,2) NOT NULL DEFAULT 0.00,
  `total_profit` decimal(16,2) NOT NULL DEFAULT 0.00,
  `referral_code` varchar(32) NOT NULL,
  `referred_by` int(10) unsigned DEFAULT NULL,
  `theme_preference` enum('dark','light') NOT NULL DEFAULT 'dark',
  `last_seen_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `referral_code` (`referral_code`),
  KEY `fk_users_referrer` (`referred_by`),
  CONSTRAINT `fk_users_referrer` FOREIGN KEY (`referred_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES
(1,'Coinza Administrator','cz_root_admin','console@coinza.io','$2y$12$G./onvjnb1xhl9qwF22//uqwWyZnS588TentThPp.fo1xo75SYeNi',NULL,'admin','active','verified',NULL,NULL,NULL,NULL,'+1 (800) 555-0199','United States',NULL,50000.00,50000.00,0.00,0.00,'COINZAADMIN',NULL,'dark','2026-12-02 04:20:11','2026-12-02 02:18:39'),
(2,'Joel Ekowoicho Odufu','joelodufu','joel@coinza.io','$2y$12$NUDLVAjGhIdpoKQHOEm4E.on3eORicEmS05rd0tawRT9TxBhp31rG',NULL,'user','active','verified',NULL,NULL,NULL,NULL,'+1 (415) 890-2214','United States',NULL,4850.00,6000.00,750.00,920.50,'JOEL2026',NULL,'dark','2026-12-02 02:18:39','2026-12-02 02:18:39'),
(5,'JOEL ODUFU','joellee','joelodufu@gmail.com','$2y$12$Oq5xDXf/ZZgxne05JR.6YOpEjBqFOBvSefuAJvjH7HuuSLtMmGoee',NULL,'user','active','unverified',NULL,NULL,NULL,NULL,'','Nigeria','uploads/avatars/9f09210dda5a205719ffd040.png',300.00,0.00,0.00,0.00,'JOELLA53B',NULL,'light','2026-12-02 04:29:01','2026-12-02 03:31:15');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `withdrawals`
--

DROP TABLE IF EXISTS `withdrawals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `withdrawals` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `payment_method_id` int(10) unsigned DEFAULT NULL,
  `method_name` varchar(60) NOT NULL,
  `amount` decimal(16,2) NOT NULL,
  `tracking_number` varchar(24) NOT NULL DEFAULT '',
  `tracking_step` tinyint(3) unsigned NOT NULL DEFAULT 2,
  `wallet_address` varchar(255) NOT NULL,
  `tx_hash` varchar(160) DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `admin_note` varchar(255) DEFAULT NULL,
  `reviewed_by` int(10) unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_wd_user` (`user_id`),
  CONSTRAINT `fk_wd_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `withdrawals`
--

LOCK TABLES `withdrawals` WRITE;
/*!40000 ALTER TABLE `withdrawals` DISABLE KEYS */;
/*!40000 ALTER TABLE `withdrawals` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-02  4:31:18
