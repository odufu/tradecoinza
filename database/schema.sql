-- Coinza Trading Platform Schema
-- Database: tradecoinza

CREATE DATABASE IF NOT EXISTS `tradecoinza`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `tradecoinza`;

-- 1. Users
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(120) NOT NULL,
  `username` VARCHAR(60) NOT NULL UNIQUE,
  `email` VARCHAR(160) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `withdrawal_pin_hash` VARCHAR(255) DEFAULT NULL,
  `role` ENUM('user','admin') NOT NULL DEFAULT 'user',
  `status` ENUM('active','suspended') NOT NULL DEFAULT 'active',
  `kyc_status` ENUM('unverified','pending','verified','rejected') NOT NULL DEFAULT 'unverified',
  `kyc_id_type` VARCHAR(60) DEFAULT NULL,
  `kyc_id_number` VARCHAR(100) DEFAULT NULL,
  `kyc_document_path` VARCHAR(255) DEFAULT NULL,
  `kyc_note` VARCHAR(255) DEFAULT NULL,
  `phone` VARCHAR(40) DEFAULT NULL,
  `country` VARCHAR(80) DEFAULT 'United States',
  `avatar_path` VARCHAR(255) DEFAULT NULL,
  `balance` DECIMAL(16,2) NOT NULL DEFAULT 0.00,
  `total_deposited` DECIMAL(16,2) NOT NULL DEFAULT 0.00,
  `total_withdrawn` DECIMAL(16,2) NOT NULL DEFAULT 0.00,
  `total_profit` DECIMAL(16,2) NOT NULL DEFAULT 0.00,
  `referral_code` VARCHAR(32) NOT NULL UNIQUE,
  `referred_by` INT UNSIGNED DEFAULT NULL,
  `theme_preference` ENUM('dark','light') NOT NULL DEFAULT 'dark',
  `last_seen_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_users_referrer` FOREIGN KEY (`referred_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 2. Payment Methods (Admin Managed Deposit & Withdrawal Methods)
CREATE TABLE IF NOT EXISTS `payment_methods` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(60) NOT NULL,
  `symbol` VARCHAR(20) NOT NULL,
  `network` VARCHAR(60) NOT NULL DEFAULT 'ERC20',
  `wallet_address` VARCHAR(255) NOT NULL,
  `min_deposit` DECIMAL(16,2) NOT NULL DEFAULT 50.00,
  `min_withdrawal` DECIMAL(16,2) NOT NULL DEFAULT 20.00,
  `icon_color` VARCHAR(24) NOT NULL DEFAULT '#16A34A',
  `supports_deposit` TINYINT(1) NOT NULL DEFAULT 1,
  `supports_withdrawal` TINYINT(1) NOT NULL DEFAULT 1,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- 3. Trading Packages / Investment Plans
CREATE TABLE IF NOT EXISTS `packages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(100) NOT NULL UNIQUE,
  `badge` VARCHAR(50) DEFAULT 'Popular',
  `description` TEXT,
  `min_amount` DECIMAL(16,2) NOT NULL,
  `max_amount` DECIMAL(16,2) NOT NULL,
  `daily_roi` DECIMAL(6,2) NOT NULL,
  `duration_days` INT UNSIGNED NOT NULL,
  `return_capital` TINYINT(1) NOT NULL DEFAULT 1,
  `risk_level` ENUM('Low','Moderate','High') NOT NULL DEFAULT 'Moderate',
  `features_json` TEXT,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 4. AI Trading Bots
CREATE TABLE IF NOT EXISTS `trading_bots` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `strategy` VARCHAR(120) NOT NULL,
  `description` TEXT,
  `daily_roi` DECIMAL(6,2) NOT NULL,
  `win_rate` DECIMAL(5,2) NOT NULL DEFAULT 89.50,
  `min_amount` DECIMAL(16,2) NOT NULL DEFAULT 250.00,
  `max_amount` DECIMAL(16,2) NOT NULL DEFAULT 50000.00,
  `duration_days` INT UNSIGNED NOT NULL DEFAULT 30,
  `active_users_count` INT UNSIGNED NOT NULL DEFAULT 120,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 5. Copy Traders
CREATE TABLE IF NOT EXISTS `copy_traders` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `handle` VARCHAR(60) NOT NULL,
  `specialty` VARCHAR(100) NOT NULL,
  `win_rate` DECIMAL(5,2) NOT NULL DEFAULT 84.00,
  `daily_roi` DECIMAL(6,2) NOT NULL DEFAULT 2.40,
  `monthly_return` DECIMAL(6,2) NOT NULL DEFAULT 42.50,
  `followers_count` INT UNSIGNED NOT NULL DEFAULT 410,
  `min_amount` DECIMAL(16,2) NOT NULL DEFAULT 200.00,
  `duration_days` INT UNSIGNED NOT NULL DEFAULT 30,
  `risk_score` TINYINT UNSIGNED NOT NULL DEFAULT 3,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 6. Market Assets (Crypto & Stocks for Portfolio / Purchase Stocks)
CREATE TABLE IF NOT EXISTS `market_assets` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `symbol` VARCHAR(20) NOT NULL UNIQUE,
  `name` VARCHAR(100) NOT NULL,
  `asset_type` ENUM('stock','crypto') NOT NULL DEFAULT 'stock',
  `price` DECIMAL(16,2) NOT NULL,
  `change_24h` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  `market_cap` VARCHAR(40) DEFAULT NULL,
  `sector` VARCHAR(60) DEFAULT 'Technology',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 7. User Stock Holdings
CREATE TABLE IF NOT EXISTS `user_holdings` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `asset_id` INT UNSIGNED NOT NULL,
  `shares` DECIMAL(16,6) NOT NULL DEFAULT 0.000000,
  `avg_buy_price` DECIMAL(16,2) NOT NULL DEFAULT 0.00,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uniq_user_asset` (`user_id`, `asset_id`),
  CONSTRAINT `fk_holdings_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_holdings_asset` FOREIGN KEY (`asset_id`) REFERENCES `market_assets`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 8. User Investments (Packages, AI Bots, Copy Trading)
CREATE TABLE IF NOT EXISTS `user_investments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `investment_type` ENUM('package','bot','copy_trade') NOT NULL DEFAULT 'package',
  `reference_id` INT UNSIGNED NOT NULL,
  `plan_name` VARCHAR(120) NOT NULL,
  `amount` DECIMAL(16,2) NOT NULL,
  `daily_roi` DECIMAL(6,2) NOT NULL,
  `duration_days` INT UNSIGNED NOT NULL,
  `days_credited` INT UNSIGNED NOT NULL DEFAULT 0,
  `earned_amount` DECIMAL(16,2) NOT NULL DEFAULT 0.00,
  `return_capital` TINYINT(1) NOT NULL DEFAULT 1,
  `status` ENUM('active','paused','completed','cancelled') NOT NULL DEFAULT 'active',
  `started_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_payout_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `matures_at` DATETIME NOT NULL,
  CONSTRAINT `fk_inv_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 9. Daily Profit Logs
CREATE TABLE IF NOT EXISTS `profit_logs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `investment_id` INT UNSIGNED NOT NULL,
  `day_number` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(16,2) NOT NULL,
  `roi_percent` DECIMAL(6,2) NOT NULL,
  `note` VARCHAR(255) DEFAULT NULL,
  `credited_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_profit_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_profit_inv` FOREIGN KEY (`investment_id`) REFERENCES `user_investments`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 10. Deposits
CREATE TABLE IF NOT EXISTS `deposits` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `payment_method_id` INT UNSIGNED DEFAULT NULL,
  `target_package_id` INT UNSIGNED DEFAULT NULL,
  `method_name` VARCHAR(60) NOT NULL,
  `amount` DECIMAL(16,2) NOT NULL,
  `tracking_number` VARCHAR(24) NOT NULL,
  `tracking_step` TINYINT UNSIGNED NOT NULL DEFAULT 2,
  `tx_reference` VARCHAR(160) DEFAULT NULL,
  `proof_note` VARCHAR(255) DEFAULT NULL,
  `proof_file_path` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `admin_note` VARCHAR(255) DEFAULT NULL,
  `reviewed_by` INT UNSIGNED DEFAULT NULL,
  `reviewed_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_dep_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 11. Withdrawals
CREATE TABLE IF NOT EXISTS `withdrawals` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `payment_method_id` INT UNSIGNED DEFAULT NULL,
  `method_name` VARCHAR(60) NOT NULL,
  `amount` DECIMAL(16,2) NOT NULL,
  `tracking_number` VARCHAR(24) NOT NULL,
  `tracking_step` TINYINT UNSIGNED NOT NULL DEFAULT 2,
  `wallet_address` VARCHAR(255) NOT NULL,
  `tx_hash` VARCHAR(160) DEFAULT NULL,
  `status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `admin_note` VARCHAR(255) DEFAULT NULL,
  `reviewed_by` INT UNSIGNED DEFAULT NULL,
  `reviewed_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_wd_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 12. Unified Transactions Ledger
CREATE TABLE IF NOT EXISTS `transactions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `category` ENUM('deposit','withdrawal','investment','profit','stock_buy','stock_sell','referral','adjustment') NOT NULL,
  `amount` DECIMAL(16,2) NOT NULL,
  `payment_mode` VARCHAR(100) NOT NULL,
  `status` ENUM('pending','completed','approved','rejected','cancelled') NOT NULL DEFAULT 'completed',
  `reference_code` VARCHAR(64) NOT NULL,
  `tracking_number` VARCHAR(24) DEFAULT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_tx_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 13. Support Chat Messages
CREATE TABLE IF NOT EXISTS `support_messages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `guest_session_id` VARCHAR(100) DEFAULT NULL,
  `sender_role` ENUM('user','admin') NOT NULL DEFAULT 'user',
  `sender_name` VARCHAR(100) NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_chat_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 14. Landing Page CMS Settings (Key-Value for Hero, Texts, Images, Portfolio Highlights)
CREATE TABLE IF NOT EXISTS `landing_settings` (
  `setting_key` VARCHAR(100) PRIMARY KEY,
  `setting_value` TEXT NOT NULL,
  `setting_type` ENUM('text','textarea','image','number','boolean') NOT NULL DEFAULT 'text',
  `label` VARCHAR(120) NOT NULL,
  `section` VARCHAR(60) NOT NULL DEFAULT 'hero',
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 15. Landing Page Repeatable Items (Features, Testimonials, FAQs)
CREATE TABLE IF NOT EXISTS `landing_items` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `item_type` ENUM('feature','faq','testimonial') NOT NULL,
  `title` VARCHAR(160) NOT NULL,
  `subtitle` VARCHAR(160) DEFAULT NULL,
  `body` TEXT NOT NULL,
  `icon` VARCHAR(60) DEFAULT 'shield',
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- 16. Platform Reviews & Ratings
CREATE TABLE IF NOT EXISTS `reviews` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `reviewer_name` VARCHAR(100) NOT NULL,
  `reviewer_role` VARCHAR(100) NOT NULL DEFAULT 'Verified Trader',
  `category` VARCHAR(60) NOT NULL DEFAULT 'Packages',
  `rating` TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `headline` VARCHAR(160) NOT NULL,
  `comment` TEXT NOT NULL,
  `is_verified` TINYINT(1) NOT NULL DEFAULT 1,
  `status` ENUM('approved','pending','hidden') NOT NULL DEFAULT 'approved',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;
