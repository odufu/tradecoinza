<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$raw = json_decode(file_get_contents('php://input') ?: '{}', true);
$token = $raw['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!verify_csrf(is_string($token) ? $token : '')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Invalid security token. Please refresh the page.']);
    exit;
}

$user = current_user();
$name = trim((string)($raw['reviewer_name'] ?? ($user['full_name'] ?? '')));
$role = trim((string)($raw['reviewer_role'] ?? 'Coinza Investor'));
$category = trim((string)($raw['category'] ?? 'Packages'));
$rating = max(1, min(5, (int)($raw['rating'] ?? 5)));
$headline = trim((string)($raw['headline'] ?? ''));
$comment = trim((string)($raw['comment'] ?? ''));

$allowedCats = ['Packages', 'AI Bots', 'Stocks', 'Copy Trading'];
if (!in_array($category, $allowedCats, true)) {
    $category = 'Packages';
}

if (mb_strlen($name) < 2 || mb_strlen($headline) < 4 || mb_strlen($comment) < 10) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Please enter your name, a short headline, and a review comment (min 10 chars).']);
    exit;
}

$stmt = db()->prepare(
    'INSERT INTO reviews (user_id, reviewer_name, reviewer_role, category, rating, headline, comment, is_verified, status)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$stmt->execute([
    $user ? (int)$user['id'] : null,
    mb_substr($name, 0, 100),
    mb_substr($role ?: 'Coinza Investor', 0, 100),
    $category,
    $rating,
    mb_substr($headline, 0, 160),
    mb_substr($comment, 0, 1000),
    $user ? 1 : 0,
    'pending',
]);

echo json_encode([
    'ok' => true,
    'message' => 'Thank you! Your review has been submitted and awaits admin approval.',
]);
