<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Returns a shared PDO instance connected to the configured database.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        // On local dev (e.g. XAMPP root), try auto-creating the database from schema.sql
        if (DB_USER === 'root') {
            $rootDsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', DB_HOST, DB_PORT);
            $tempPdo = new PDO($rootDsn, DB_USER, DB_PASS, $options);
            $schemaSql = file_get_contents(ROOT_PATH . '/database/schema.sql');
            if ($schemaSql !== false) {
                $tempPdo->exec($schemaSql);
            }
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } else {
            throw new RuntimeException('Database connection failed. Check includes/config.local.php credentials.');
        }
    }

    return $pdo;
}
