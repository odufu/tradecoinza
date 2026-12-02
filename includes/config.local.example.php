<?php
/**
 * Deployment-specific configuration template for Namecheap Stellar Plus / cPanel.
 * Copy this file to `includes/config.local.php` inside EACH site folder
 * (e.g., one inside `public_html` for www.tradecoinza.com and one inside `app.tradecoinza.com`).
 */
declare(strict_types=1);

define('APP_NAME', 'Coinza');
define('APP_TAGLINE', 'Your Crypto. Your Control.');

// Use a UNIQUE session name per site so www.tradecoinza.com and app.tradecoinza.com stay 100% isolated
define('SESSION_NAME', 'COINZA_WWW_SESS'); // Change to 'COINZA_APP_SESS' on app.tradecoinza.com

// MySQL credentials created in cPanel -> MySQL Databases
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'cpaneluser_wwwdb');   // e.g. 'cpaneluser_appdb' for app.tradecoinza.com
define('DB_USER', 'cpaneluser_wwwuser'); // e.g. 'cpaneluser_appuser' for app.tradecoinza.com
define('DB_PASS', 'YOUR_STRONG_DB_PASSWORD');
