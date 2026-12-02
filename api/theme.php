<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false]);
    exit;
}

$raw = json_decode(file_get_contents('php://input') ?: '{}', true);
$theme = ($raw['theme'] ?? 'dark') === 'light' ? 'light' : 'dark';

$_SESSION['theme'] = $theme;
setcookie('coinza_theme', $theme, [
    'expires'  => time() + 31536000,
    'path'     => '/',
    'samesite' => 'Lax',
]);

$uid = $_SESSION['user_id'] ?? null;
if ($uid) {
    $stmt = db()->prepare('UPDATE users SET theme_preference = ? WHERE id = ?');
    $stmt->execute([$theme, (int)$uid]);
}

echo json_encode(['ok' => true, 'theme' => $theme]);
