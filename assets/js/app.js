// Coinza Global UI Script: Theme Switcher, Mobile Nav, Modals, Live Chat & Countdown Timers
(function () {
  const html = document.documentElement;
  const baseUrl = window.COINZA_BASE_URL || '';

  // 1. Theme Toggle
  function applyTheme(theme) {
    html.setAttribute('data-theme', theme);
    document.cookie = 'coinza_theme=' + theme + ';path=/;max-age=31536000;SameSite=Lax';
    localStorage.setItem('coinza_theme', theme);
    document.querySelectorAll('[data-theme-icon-sun]').forEach((el) => {
      el.style.display = theme === 'dark' ? 'inline-flex' : 'none';
    });
    document.querySelectorAll('[data-theme-icon-moon]').forEach((el) => {
      el.style.display = theme === 'light' ? 'inline-flex' : 'none';
    });
  }

  const savedTheme = localStorage.getItem('coinza_theme') || html.getAttribute('data-theme') || 'dark';
  applyTheme(savedTheme);

  document.addEventListener('click', (e) => {
    const toggleBtn = e.target.closest('[data-toggle-theme]');
    if (toggleBtn) {
      const next = html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      applyTheme(next);
      fetch(baseUrl + '/api/theme.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ theme: next })
      }).catch(() => {});
    }

    // Sidebar toggle
    if (e.target.closest('[data-open-sidebar]')) {
      document.getElementById('appSidebar')?.classList.add('open');
      document.getElementById('sidebarBackdrop')?.classList.add('open');
    }
    if (e.target.closest('[data-close-sidebar]') || e.target.id === 'sidebarBackdrop') {
      document.getElementById('appSidebar')?.classList.remove('open');
      document.getElementById('sidebarBackdrop')?.classList.remove('open');
    }

    // Dropdown toggle
    const ddBtn = e.target.closest('[data-dropdown-btn]');
    if (ddBtn) {
      e.stopPropagation();
      const menu = ddBtn.parentElement?.querySelector('.dropdown-menu');
      document.querySelectorAll('.dropdown-menu.open').forEach((m) => {
        if (m !== menu) m.classList.remove('open');
      });
      menu?.classList.toggle('open');
    } else if (!e.target.closest('.dropdown-menu')) {
      document.querySelectorAll('.dropdown-menu.open').forEach((m) => m.classList.remove('open'));
    }

    // Copy text button
    const copyBtn = e.target.closest('[data-copy]');
    if (copyBtn) {
      const val = copyBtn.getAttribute('data-copy') || '';
      navigator.clipboard?.writeText(val).then(() => {
        const prev = copyBtn.textContent;
        copyBtn.textContent = 'Copied!';
        setTimeout(() => { copyBtn.textContent = prev; }, 1600);
      });
    }

    // Modal open/close
    const openModal = e.target.closest('[data-modal-open]');
    if (openModal) {
      const id = openModal.getAttribute('data-modal-open');
      document.getElementById(id)?.classList.add('open');
    }
    if (e.target.closest('[data-modal-close]') || e.target.classList.contains('modal-backdrop')) {
      e.target.closest('.modal-backdrop')?.classList.remove('open');
    }
  });

  // 2. Live Support Chat Widget
  const chatBtn = document.getElementById('chatLauncher');
  const chatPanel = document.getElementById('chatPanel');
  const chatClose = document.getElementById('chatCloseBtn');
  const chatForm = document.getElementById('chatForm');
  const chatInput = document.getElementById('chatInput');
  const chatBox = document.getElementById('chatMessages');
  let chatInterval = null;

  function renderChatMessages(msgs) {
    if (!chatBox) return;
    const htmlStr = msgs.map((m) => {
      const cls = m.sender_role === 'user' ? 'user' : 'admin';
      const safeText = m.message
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
      return `<div class="chat-msg ${cls}">
        <div>${safeText}</div>
        <div class="chat-msg-time">${m.sender_name} · ${m.time_label}</div>
      </div>`;
    }).join('');
    if (chatBox.dataset.lastHtml !== htmlStr) {
      chatBox.dataset.lastHtml = htmlStr;
      chatBox.innerHTML = htmlStr || '<div class="chat-msg admin"><div>Hi there! How can Coinza support help you today?</div></div>';
      chatBox.scrollTop = chatBox.scrollHeight;
    }
  }

  function loadChat() {
    if (!chatBox) return;
    fetch(baseUrl + '/api/chat.php')
      .then((r) => r.json())
      .then((data) => {
        if (data && data.ok && Array.isArray(data.messages)) {
          renderChatMessages(data.messages);
        }
      })
      .catch(() => {});
  }

  window.openCoinzaChat = function () {
    if (!chatPanel) return;
    chatPanel.classList.add('open');
    loadChat();
    if (!chatInterval) {
      chatInterval = setInterval(loadChat, 6000);
    }
  };

  chatBtn?.addEventListener('click', () => {
    if (chatPanel?.classList.contains('open')) {
      chatPanel.classList.remove('open');
      clearInterval(chatInterval);
      chatInterval = null;
    } else {
      window.openCoinzaChat();
    }
  });

  chatClose?.addEventListener('click', () => {
    chatPanel?.classList.remove('open');
    clearInterval(chatInterval);
    chatInterval = null;
  });

  chatForm?.addEventListener('submit', (e) => {
    e.preventDefault();
    const text = (chatInput?.value || '').trim();
    if (!text) return;
    const csrf = chatForm.querySelector('input[name="csrf_token"]')?.value || '';
    chatInput.value = '';
    fetch(baseUrl + '/api/chat.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
      body: JSON.stringify({ message: text, csrf_token: csrf })
    })
      .then((r) => r.json())
      .then((data) => {
        if (data && data.ok && Array.isArray(data.messages)) {
          renderChatMessages(data.messages);
        }
      })
      .catch(() => {});
  });

  // 3. Countdown Timers for Daily Returns
  function updateCountdowns() {
    const nowSec = Math.floor(Date.now() / 1000);
    document.querySelectorAll('[data-next-payout]').forEach((el) => {
      const target = parseInt(el.getAttribute('data-next-payout') || '0', 10);
      let diff = target - nowSec;
      if (diff <= 0) {
        el.textContent = 'Ready / Refresh';
        return;
      }
      const hrs = String(Math.floor(diff / 3600)).padStart(2, '0');
      const mins = String(Math.floor((diff % 3600) / 60)).padStart(2, '0');
      const secs = String(diff % 60).padStart(2, '0');
      el.textContent = `${hrs}h ${mins}m ${secs}s`;
    });
  }
  if (document.querySelector('[data-next-payout]')) {
    updateCountdowns();
    setInterval(updateCountdowns, 1000);
  }
})();
