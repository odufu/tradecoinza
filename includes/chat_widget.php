<?php
declare(strict_types=1);
?>
<button id="chatLauncher" type="button" class="chat-launcher" aria-label="Open live support chat">
  <span class="chat-status-dot"></span>
  <span>Chat</span>
  <span class="chat-launcher-bubble">
    <?= icon('chat', 'w-5 h-5') ?>
  </span>
</button>

<div id="chatPanel" class="chat-panel" role="dialog" aria-label="Coinza Support Chat">
  <div class="chat-panel-header">
    <div style="display:flex;align-items:center;gap:0.75rem;">
      <div style="width:40px;height:40px;border-radius:999px;background:rgba(255,255,255,0.2);display:flex;align-items:center;justify-content:center;font-weight:800;">
        C
      </div>
      <div>
        <div style="font-weight:800;font-size:0.98rem;">How can we help?</div>
        <div style="font-size:0.76rem;opacity:0.92;display:flex;align-items:center;gap:0.35rem;">
          <span style="width:8px;height:8px;border-radius:999px;background:#5df902;display:inline-block;"></span>
          We reply immediately
        </div>
      </div>
    </div>
    <button id="chatCloseBtn" type="button" style="background:transparent;border:none;color:#fff;cursor:pointer;padding:4px;" aria-label="Close chat">
      <?= icon('chevron-down', 'w-5 h-5') ?>
    </button>
  </div>
  <div id="chatMessages" class="chat-messages">
    <div class="chat-msg admin">
      <div>Loading messages...</div>
    </div>
  </div>
  <form id="chatForm" class="chat-input-bar">
    <?= csrf_field() ?>
    <input id="chatInput" type="text" placeholder="Type your message here" maxlength="1000" autocomplete="off">
    <button type="submit" class="btn btn-primary btn-sm" style="border-radius:999px;padding:0.5rem 0.85rem;" aria-label="Send message">
      <?= icon('send', 'w-4 h-4') ?>
    </button>
  </form>
</div>
