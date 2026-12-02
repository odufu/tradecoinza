<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin_layout.php';

$admin = require_admin();
$pdo = db();

$selectedThread = (string)($_GET['thread'] ?? '');
$filterType = (string)($_GET['type'] ?? 'all');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $threadKey = (string)($_POST['thread_key'] ?? '');
    $reply = trim((string)($_POST['reply'] ?? ''));
    if ($threadKey !== '' && $reply !== '') {
        if (str_starts_with($threadKey, 'u:')) {
            $uid = (int)substr($threadKey, 2);
            $pdo->prepare('INSERT INTO support_messages (user_id, sender_role, sender_name, message, is_read) VALUES (?, ?, ?, ?, 1)')
                ->execute([$uid, 'admin', 'Coinza Support Desk', $reply]);
        } elseif (str_starts_with($threadKey, 'g:')) {
            $gid = substr($threadKey, 2);
            $pdo->prepare('INSERT INTO support_messages (guest_session_id, sender_role, sender_name, message, is_read) VALUES (?, ?, ?, ?, 1)')
                ->execute([$gid, 'admin', 'Coinza Support Desk', $reply]);
        }
        flash('success', 'Support reply sent.');
    }
    redirect('admin/chat.php?thread=' . urlencode($threadKey) . '&type=' . urlencode($filterType));
}

$threads = $pdo->query(
    "SELECT
      CASE WHEN sm.user_id IS NOT NULL THEN CONCAT('u:', sm.user_id) ELSE CONCAT('g:', sm.guest_session_id) END AS thread_key,
      CASE WHEN sm.user_id IS NOT NULL THEN 'account' ELSE 'anonymous' END AS visitor_type,
      COALESCE(u.full_name, 'Anonymous Visitor') AS display_name,
      COALESCE(u.username, CONCAT('guest_', RIGHT(sm.guest_session_id, 6))) AS handle,
      u.avatar_path,
      MAX(sm.created_at) AS last_at,
      SUM(CASE WHEN sm.sender_role = 'user' AND sm.is_read = 0 THEN 1 ELSE 0 END) AS unread_count
     FROM support_messages sm
     LEFT JOIN users u ON u.id = sm.user_id
     GROUP BY thread_key, visitor_type, display_name, handle, u.avatar_path
     ORDER BY last_at DESC"
)->fetchAll();

if ($filterType === 'account') {
    $threads = array_values(array_filter($threads, static fn($t) => $t['visitor_type'] === 'account'));
} elseif ($filterType === 'anonymous') {
    $threads = array_values(array_filter($threads, static fn($t) => $t['visitor_type'] === 'anonymous'));
}

// On desktop auto-select first thread if none selected; on mobile allow inbox list view when ?thread= is empty
$activeThreadMeta = null;
foreach ($threads as $t) {
    if ($t['thread_key'] === $selectedThread) {
        $activeThreadMeta = $t;
        break;
    }
}
if ($selectedThread === '' && $threads && isset($_GET['auto'])) {
    $selectedThread = $threads[0]['thread_key'];
    $activeThreadMeta = $threads[0];
}

$messages = [];
if ($selectedThread !== '') {
    if (str_starts_with($selectedThread, 'u:')) {
        $uid = (int)substr($selectedThread, 2);
        $pdo->prepare("UPDATE support_messages SET is_read = 1 WHERE user_id = ? AND sender_role = 'user'")->execute([$uid]);
        $mStmt = $pdo->prepare('SELECT * FROM support_messages WHERE user_id = ? ORDER BY id ASC');
        $mStmt->execute([$uid]);
        $messages = $mStmt->fetchAll();
    } elseif (str_starts_with($selectedThread, 'g:')) {
        $gid = substr($selectedThread, 2);
        $pdo->prepare("UPDATE support_messages SET is_read = 1 WHERE guest_session_id = ? AND sender_role = 'user'")->execute([$gid]);
        $mStmt = $pdo->prepare('SELECT * FROM support_messages WHERE guest_session_id = ? ORDER BY id ASC');
        $mStmt->execute([$gid]);
        $messages = $mStmt->fetchAll();
    }
}

render_admin_header($admin, 'chat', 'Incoming Messages Console', 'Monitor and reply live to both Anonymous landing-page visitors and Logged-in Accounts');
?>

<style>
  .admin-inbox-grid {
    display: grid;
    grid-template-columns: minmax(0, 330px) minmax(0, 1fr);
    gap: 1.15rem;
  }
  .admin-inbox-grid > * { min-width: 0; }
  .mobile-back-btn { display: none; }
  @media (max-width: 980px) {
    .admin-inbox-grid { grid-template-columns: 1fr; }
    .admin-inbox-list.hidden-mobile { display: none; }
    .admin-inbox-thread.hidden-mobile { display: none; }
    .mobile-back-btn { display: inline-flex; }
  }
</style>

<div class="admin-inbox-grid">
  <!-- Inbox Threads List -->
  <div class="card card-pad admin-inbox-list <?= $selectedThread !== '' ? 'hidden-mobile' : '' ?>" style="padding:0.9rem;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.75rem;">
      <h3 style="margin:0;font-size:1rem;">Inbox Threads</h3>
      <span class="badge badge-green" id="inboxThreadCount"><?= count($threads) ?></span>
    </div>

    <div style="display:flex;gap:0.35rem;flex-wrap:wrap;margin-bottom:0.85rem;">
      <a href="<?= e(url('admin/chat.php?type=all')) ?>" class="btn <?= $filterType === 'all' ? 'btn-primary' : 'btn-outline' ?> btn-sm">All</a>
      <a href="<?= e(url('admin/chat.php?type=account')) ?>" class="btn <?= $filterType === 'account' ? 'btn-primary' : 'btn-outline' ?> btn-sm">Accounts</a>
      <a href="<?= e(url('admin/chat.php?type=anonymous')) ?>" class="btn <?= $filterType === 'anonymous' ? 'btn-primary' : 'btn-outline' ?> btn-sm">Anonymous</a>
    </div>

    <div id="adminThreadsList" style="display:flex;flex-direction:column;gap:0.4rem;max-height:520px;overflow-y:auto;">
      <?php if ($threads): foreach ($threads as $t): ?>
        <a href="<?= e(url('admin/chat.php?thread=' . urlencode($t['thread_key']) . '&type=' . urlencode($filterType))) ?>"
           class="nav-item <?= $selectedThread === $t['thread_key'] ? 'active' : '' ?>"
           style="justify-content:space-between;padding:0.65rem;border:1px solid var(--border);">
          <div style="display:flex;align-items:center;gap:0.65rem;min-width:0;">
            <?= user_avatar_html(['full_name' => $t['display_name'], 'avatar_path' => $t['avatar_path']], 'avatar-sm', false) ?>
            <div style="min-width:0;">
              <div style="font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e($t['display_name']) ?></div>
              <div style="font-size:0.74rem;color:var(--text-soft);display:flex;align-items:center;gap:0.35rem;">
                <span class="badge <?= $t['visitor_type'] === 'anonymous' ? 'badge-blue' : 'badge-green' ?>" style="padding:0.08rem 0.4rem;font-size:0.64rem;">
                  <?= $t['visitor_type'] === 'anonymous' ? 'Anonymous' : 'Account' ?>
                </span>
                <span class="mono">@<?= e($t['handle']) ?></span>
              </div>
            </div>
          </div>
          <?php if ((int)$t['unread_count'] > 0): ?>
            <span class="badge badge-amber"><?= (int)$t['unread_count'] ?></span>
          <?php endif; ?>
        </a>
      <?php endforeach; else: ?>
        <p style="color:var(--text-muted);font-size:0.86rem;padding:0.75rem;text-align:center;">No incoming messages in this view yet.</p>
      <?php endif; ?>
    </div>
  </div>

  <!-- Live Message Thread Panel -->
  <div class="card admin-inbox-thread <?= $selectedThread === '' ? 'hidden-mobile' : '' ?>" style="display:flex;flex-direction:column;min-height:500px;">
    <div class="card-pad" style="border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;gap:0.65rem;flex-wrap:wrap;">
      <div style="display:flex;align-items:center;gap:0.65rem;">
        <a href="<?= e(url('admin/chat.php?type=' . urlencode($filterType))) ?>" class="btn btn-outline btn-sm mobile-back-btn">
          &larr; Inbox
        </a>
        <?php if ($activeThreadMeta): ?>
          <?= user_avatar_html(['full_name' => $activeThreadMeta['display_name'], 'avatar_path' => $activeThreadMeta['avatar_path']], 'avatar-sm', false) ?>
          <div>
            <div style="font-weight:800;font-size:0.98rem;"><?= e($activeThreadMeta['display_name']) ?></div>
            <div style="font-size:0.76rem;color:var(--text-soft);">
              <?= $activeThreadMeta['visitor_type'] === 'anonymous' ? 'Anonymous Landing Page Visitor' : 'Logged-in Account (@' . e($activeThreadMeta['handle']) . ')' ?>
            </div>
          </div>
        <?php else: ?>
          <div>
            <h3 style="margin:0;font-size:1rem;">Select a Conversation</h3>
            <div style="font-size:0.78rem;color:var(--text-soft);">Choose any visitor or account thread to view &amp; reply live</div>
          </div>
        <?php endif; ?>
      </div>
      <span class="badge badge-green">Live Sync</span>
    </div>

    <div id="adminChatMessages" class="chat-messages" style="flex:1;min-height:330px;max-height:500px;">
      <?php if ($selectedThread === ''): ?>
        <div style="margin:auto;text-align:center;color:var(--text-muted);padding:2rem;">
          Select a thread from the Inbox to reply immediately from desktop or mobile.
        </div>
      <?php else: foreach ($messages as $m): ?>
        <div class="chat-msg <?= $m['sender_role'] === 'admin' ? 'user' : 'admin' ?>">
          <div><?= e($m['message']) ?></div>
          <div class="chat-msg-time"><?= e($m['sender_name']) ?> · <?= e(date('M j, H:i', strtotime($m['created_at']))) ?></div>
        </div>
      <?php endforeach; endif; ?>
    </div>

    <?php if ($selectedThread !== ''): ?>
      <form id="adminChatForm" method="post" action="<?= e(url('admin/chat.php?thread=' . urlencode($selectedThread) . '&type=' . urlencode($filterType))) ?>" class="chat-input-bar">
        <?= csrf_field() ?>
        <input type="hidden" name="thread_key" value="<?= e($selectedThread) ?>">
        <input id="adminReplyInput" type="text" name="reply" required placeholder="Type your reply..." autocomplete="off">
        <button type="submit" class="btn btn-primary btn-sm">
          <?= icon('send', 'w-4 h-4') ?>
          <span>Send</span>
        </button>
      </form>
    <?php endif; ?>
  </div>
</div>

<script>
(function () {
  const activeThread = <?= json_encode($selectedThread) ?>;
  const msgBox = document.getElementById('adminChatMessages');
  const form = document.getElementById('adminChatForm');
  const input = document.getElementById('adminReplyInput');
  const baseUrl = window.COINZA_BASE_URL || '';

  function escapeHtml(s) {
    return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
  }

  function renderMsgs(msgs) {
    if (!msgBox || !activeThread) return;
    const html = msgs.map((m) => {
      const cls = m.sender_role === 'admin' ? 'user' : 'admin';
      return `<div class="chat-msg ${cls}"><div>${escapeHtml(m.message)}</div><div class="chat-msg-time">${escapeHtml(m.sender_name)} · ${escapeHtml(m.time_label)}</div></div>`;
    }).join('');
    if (msgBox.dataset.lastHtml !== html) {
      msgBox.dataset.lastHtml = html;
      msgBox.innerHTML = html;
      msgBox.scrollTop = msgBox.scrollHeight;
    }
  }

  function pollInbox() {
    const q = activeThread ? '?thread=' + encodeURIComponent(activeThread) : '';
    fetch(baseUrl + '/api/admin_chat.php' + q)
      .then((r) => r.json())
      .then((data) => {
        if (!data || !data.ok) return;
        if (activeThread && Array.isArray(data.messages)) {
          renderMsgs(data.messages);
        }
      })
      .catch(() => {});
  }

  if (msgBox && activeThread) {
    msgBox.scrollTop = msgBox.scrollHeight;
  }
  setInterval(pollInbox, 4500);

  form?.addEventListener('submit', (e) => {
    e.preventDefault();
    const reply = (input?.value || '').trim();
    if (!reply) return;
    const csrf = form.querySelector('input[name="csrf_token"]')?.value || '';
    input.value = '';
    fetch(baseUrl + '/api/admin_chat.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
      body: JSON.stringify({ thread_key: activeThread, reply: reply, csrf_token: csrf })
    })
      .then((r) => r.json())
      .then((data) => {
        if (data && data.ok && Array.isArray(data.messages)) {
          renderMsgs(data.messages);
        }
      })
      .catch(() => form.submit());
  });
})();
</script>

<?php render_admin_footer(); ?>
