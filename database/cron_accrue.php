<?php
declare(strict_types=1);

// CLI-only cron worker for cPanel automated daily return payouts
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI access only.');
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/accrual.php';

$credited = accrue_daily_returns(db(), null, 0);
echo date('Y-m-d H:i:s') . " — Daily returns accrued: {$credited}\n";
