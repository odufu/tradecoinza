<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

$admin = current_user();
if (!$admin || ($admin['role'] ?? 'user') !== 'admin') {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit;
}

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw = json_decode(file_get_contents('php://input') ?: '{}', true);
    $token = $raw['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!verify_csrf(is_string($token) ? $token : '')) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token']);
        exit;
    }

    $threadKey = trim((string)($raw['thread_key'] ?? ''));
    $reply = trim((string)($raw['reply'] ?? ''));
    if ($threadKey === '' || $reply === '' || mb_strlen($reply) > 1500) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Reply must be 1–1500 characters.']);
        exit;
    }

    if (str_starts_with($threadKey, 'u:')) {
        $uid = (int)substr($threadKey, 2);
        $pdo->prepare('INSERT INTO support_messages (user_id, sender_role, sender_name, message, is_read) VALUES (?, ?, ?, ?, 1)')
            ->execute([$uid, 'admin', 'Coinza Support Desk', $reply]);
    } elseif (str_starts_with($threadKey, 'g:')) {
        $gid = substr($threadKey, 2);
        $pdo->prepare('INSERT INTO support_messages (guest_session_id, sender_role, sender_name, message, is_read) VALUES (?, ?, ?, ?, 1)')
            ->execute([$gid, 'admin', 'Coinza Support Desk', $reply]);
    }
}

$threadParam = trim((string)($_GET['thread'] ?? $_POST['thread_key'] ?? ''));

$threads = $pdo->query(
    "SELECT
      CASE WHEN sm.user_id IS NOT NULL THEN CONCAT('u:', sm.user_id) ELSE CONCAT('g:', sm.guest_session_id) END AS thread_key,
      CASE WHEN sm.user_id IS NOT NULL THEN 'account' ELSE 'anonymous' END AS visitor_type,
      COALESCE(u.full_name, 'Anonymous Visitor') AS display_name,
      COALESCE(u.username, CONCAT('guest_', RIGHT(sm.guest_session_id, 6))) AS handle,
      u.avatar_path,
      (SELECT sm2.message FROM support_messages sm2
       WHERE sm2.user_id <=> sm.user_id AND sm2.guest_session_id <=> sm.guest_session_id
       ORDER BY sm2.id DESC LIMIT 1) AS last_message,
      MAX(sm.created_at) AS last_at,
      SUM(CASE WHEN sm.sender_role = 'user' AND sm.is_read = 0 THEN 1 ELSE 0 END) AS unread_count
     FROM support_messages sm
     LEFT JOIN users u ON u.id = sm.user_id
     GROUP BY thread_key, visitor_type, display_name, handle, u.avatar_path
     ORDER BY last_at DESC"
)->fetchAll();

$messages = [];
if ($threadParam !== '') {
    if (str_starts_with($threadParam, 'u:')) {
        $uid = (int)substr($threadParam, 2);
        $pdo->prepare("UPDATE support_messages SET is_read = 1 WHERE user_id = ? AND sender_role = 'user'")->execute([$uid]);
        $mStmt = $pdo->prepare('SELECT id, sender_role, sender_name, message, created_at FROM support_messages WHERE user_id = ? ORDER BY id ASC');
        $mStmt->execute([$uid]);
        $messages = $mStmt->fetchAll();
    } elseif (str_starts_with($threadParam, 'g:')) {
        $gid = substr($threadParam, 2);
        $pdo->prepare("UPDATE support_messages SET is_read = 1 WHERE guest_session_id = ? AND sender_role = 'user'")->execute([$gid]);
        $mStmt = $pdo->prepare('SELECT id, sender_role, sender_name, message, created_at FROM support_messages WHERE guest_session_id = ? ORDER BY id ASC');
        $mStmt->execute([$gid]);
        $messages = $mStmt->fetchAll();
    }
}

foreach ($messages as &$m) {
    $m['time_label'] = date('M j, H:i', strtotime($m['created_at']));
}
unset($m);

$totalUnread = 0;
foreach ($threads as &$t) {
    $t['unread_count'] = (int)$t['unread_count'];
    $totalUnread += $t['unread_count'];
    $t['last_time'] = date('M j, H:i', strtotime($t['last_at']));
    $t['avatar_url'] = !empty($t['avatar_path']) ? asset_url($t['avatar_path']) : '';
    $t['initials'] = initials($t['display_name']);
}
unset($t);

echo json_encode([
    'ok' => true,
    'total_unread' => $totalUnread,
    'threads' => $threads,
    'messages' => $messages,
]);
