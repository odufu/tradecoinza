<?php
declare(strict_types=1);

define('APP_NAME', 'Coinza');
define('APP_TAGLINE', 'Your Crypto. Your Control.');

define('DB_HOST', getenv('COINZA_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('COINZA_DB_PORT') ?: '3306');
define('DB_NAME', getenv('COINZA_DB_NAME') ?: 'tradecoinza');
define('DB_USER', getenv('COINZA_DB_USER') ?: 'root');
define('DB_PASS', getenv('COINZA_DB_PASS') ?: '');

define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'uploads');

// Auto-detect base path (e.g. '/tradecoinza' under XAMPP htdocs or '' on custom vhost / php -S)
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
