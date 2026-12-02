<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/accrual.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'httponly' => true,
        'secure'   => $isHttps,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Returns the authenticated user row (fresh from DB), or null.
 */
function current_user(bool $refresh = false): ?array
{
    static $cached = false;
    if (!$refresh && $cached !== false) {
        return $cached;
    }

    $uid = $_SESSION['user_id'] ?? null;
    if (!$uid) {
        $cached = null;
        return null;
    }

    $pdo = db();
    // Run automatic daily returns accrual whenever an authenticated user loads a page
    accrue_daily_returns($pdo, (int)$uid);

    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int)$uid]);
    $user = $stmt->fetch();

    if (!$user || $user['status'] !== 'active') {
        unset($_SESSION['user_id'], $_SESSION['user_role']);
        $cached = null;
        return null;
    }

    // Update last seen softly
    $upd = $pdo->prepare('UPDATE users SET last_seen_at = NOW() WHERE id = ?');
    $upd->execute([(int)$uid]);

    $cached = $user;
    return $user;
}

/**
 * Logs in a user securely.
 */
function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['theme'] = $user['theme_preference'] ?? 'dark';
}

/**
 * Logs out the current session cleanly.
 */
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

/**
 * Guards user-only or authenticated pages.
 */
function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('error', 'Please sign in to access your portfolio.');
        redirect('login.php');
    }
    return $user;
}

/**
 * Guards Admin Console routes with isolated admin login redirect.
 */
function require_admin(): array
{
    $user = current_user();
    if (!$user) {
        flash('error', 'Please sign in via the Admin Console portal.');
        redirect('admin/login.php');
    }
    if (($user['role'] ?? 'user') !== 'admin') {
        flash('error', 'Administrator access is required.');
        redirect('dashboard.php');
    }
    return $user;
}

/**
 * Resolves active theme ('dark' or 'light').
 */
function current_theme(?array $user = null): string
{
    if (!empty($_COOKIE['coinza_theme']) && in_array($_COOKIE['coinza_theme'], ['dark', 'light'], true)) {
        return $_COOKIE['coinza_theme'];
    }
    if ($user && !empty($user['theme_preference'])) {
        return $user['theme_preference'];
    }
    return $_SESSION['theme'] ?? 'dark';
}
