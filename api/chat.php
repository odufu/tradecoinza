<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

$pdo = db();
$user = current_user();
if (empty($_SESSION['guest_chat_id'])) {
    $_SESSION['guest_chat_id'] = 'guest_' . bin2hex(random_bytes(8));
}
$guestId = $_SESSION['guest_chat_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw = json_decode(file_get_contents('php://input') ?: '{}', true);
    $token = $raw['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!verify_csrf(is_string($token) ? $token : '')) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token']);
        exit;
    }

    $msg = trim((string)($raw['message'] ?? ''));
    if ($msg === '' || mb_strlen($msg) > 1000) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Message must be 1–1000 characters.']);
        exit;
    }

    $ins = $pdo->prepare(
        'INSERT INTO support_messages (user_id, guest_session_id, sender_role, sender_name, message, is_read)
         VALUES (?, ?, ?, ?, ?, 0)'
    );
    $ins->execute([
        $user ? (int)$user['id'] : null,
        $user ? null : $guestId,
        'user',
        $user ? $user['full_name'] : 'Visitor',
        $msg,
    ]);
}

if ($user) {
    $stmt = $pdo->prepare(
        'SELECT id, sender_role, sender_name, message, created_at FROM support_messages WHERE user_id = ? ORDER BY id ASC LIMIT 80'
    );
    $stmt->execute([(int)$user['id']]);
} else {
    $stmt = $pdo->prepare(
        'SELECT id, sender_role, sender_name, message, created_at FROM support_messages WHERE guest_session_id = ? ORDER BY id ASC LIMIT 80'
    );
    $stmt->execute([$guestId]);
}

$messages = array_map(static function (array $row): array {
    $row['time_label'] = date('H:i', strtotime($row['created_at']));
    return $row;
}, $stmt->fetchAll());

echo json_encode(['ok' => true, 'messages' => $messages]);
