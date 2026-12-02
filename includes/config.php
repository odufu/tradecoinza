<?php
declare(strict_types=1);

// Load deployment-specific overrides on live hosting (create includes/config.local.php per site)
if (file_exists(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
}

defined('APP_NAME')     || define('APP_NAME', 'Coinza');
defined('APP_TAGLINE')  || define('APP_TAGLINE', 'Your Crypto. Your Control.');
defined('SESSION_NAME') || define('SESSION_NAME', 'COINZA_LOCAL_SESS');

defined('DB_HOST') || define('DB_HOST', getenv('COINZA_DB_HOST') ?: '127.0.0.1');
defined('DB_PORT') || define('DB_PORT', getenv('COINZA_DB_PORT') ?: '3306');
defined('DB_NAME') || define('DB_NAME', getenv('COINZA_DB_NAME') ?: 'tradecoinza');
defined('DB_USER') || define('DB_USER', getenv('COINZA_DB_USER') ?: 'root');
defined('DB_PASS') || define('DB_PASS', getenv('COINZA_DB_PASS') ?: '');

define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'uploads');

// Auto-detect base path ('' when deployed to domain/subdomain root, or '/tradecoinza' under XAMPP htdocs)
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$docRoot    = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
$appRoot    = str_replace('\\', '/', realpath(ROOT_PATH) ?: ROOT_PATH);

$detectedBase = '';
if ($docRoot !== '' && str_starts_with(strtolower($appRoot), strtolower($docRoot))) {
    $detectedBase = rtrim(substr($appRoot, strlen($docRoot)), '/');
} elseif (preg_match('#^(/tradecoinza)(?:/|$)#i', $scriptName, $m)) {
    $detectedBase = $m[1];
}
define('BASE_URL', $detectedBase);
