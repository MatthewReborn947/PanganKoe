/* PanganKoe — chat.js: Chatbot AI Gizi interaktif (AJAX; API key dikelola penuh di sisi server). */
document.addEventListener('DOMContentLoaded', () => {
  const logEl = document.getElementById('log');
  const form = document.getElementById('chatForm');
  const msgInput = document.getElementById('message');
  const sendBtn = document.getElementById('sendBtn');
  const errEl = document.getElementById('chatError');
  const charCount = document.getElementById('charCount');
  const quotaRemaining = document.getElementById('quotaRemaining');

  if (!logEl || !form || !msgInput) return;

  const csrf = form.dataset.csrf || '';
  const endpoint = form.dataset.endpoint || 'chat.php';

  const escapeHtml = (str) =>
    str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

  /** Format teks balasan AI secara aman (bold + bullet + baris baru). */
  const formatAiText = (raw) => {
    let html = escapeHtml(raw);
    html = html.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
    html = html.replace(/^\s*[-*]\s+/gm, '• ');
    return html;
  };

  logEl.querySelectorAll('.bubble.ai[data-raw]').forEach((el) => {
    el.innerHTML = formatAiText(el.dataset.raw || el.textContent || '');
  });

  const scrollToBottom = () => {
    logEl.scrollTop = logEl.scrollHeight;
  };
  scrollToBottom();

  const updateCharCount = () => {
    if (charCount) charCount.textContent = `${msgInput.value.length} / 500`;
  };
  msgInput.addEventListener('input', updateCharCount);
  updateCharCount();

  msgInput.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault();
      if (!sendBtn.disabled) form.requestSubmit();
    }
  });

  const appendBubble = (type, text, isHtml = false) => {
    const empty = document.getElementById('chatEmpty');
    if (empty) empty.remove();
    const div = document.createElement('div');
    div.className = `bubble ${type}`;
    if (isHtml) div.innerHTML = text;
    else div.textContent = text;
    logEl.appendChild(div);
    scrollToBottom();
    return div;
  };

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const text = msgInput.value.trim();
    if (!text) return;

    if (errEl) errEl.textContent = '';

    appendBubble('me', text);
    const typingBubble = appendBubble(
      'ai typing',
      '<span class="typing-dots"><span></span><span></span><span></span></span> Asisten Gizi sedang mengetik...',
      true
    );

    msgInput.value = '';
    updateCharCount();
    sendBtn.disabled = true;
    sendBtn.textContent = 'Mengirim...';

    try {
      const fd = new FormData();
      fd.append('csrf', csrf);
      fd.append('ajax', '1');
      fd.append('message', text);

      const res = await fetch(endpoint, { method: 'POST', body: fd });
      const data = await res.json();
      typingBubble.remove();

      if (data.ok) {
        appendBubble('ai', formatAiText(data.reply), true);
        if (quotaRemaining && typeof data.remaining === 'number') {
          quotaRemaining.textContent = String(data.remaining);
          if (data.remaining <= 0) sendBtn.disabled = true;
        }
      } else {
        const msg = data.error || 'Gagal mengirim pesan.';
        appendBubble('ai err', msg);
        if (errEl) errEl.textContent = msg;
      }
    } catch {
      typingBubble.remove();
      const msg = 'Gagal terhubung ke server. Periksa koneksi lalu coba lagi.';
      appendBubble('ai err', msg);
      if (errEl) errEl.textContent = msg;
    } finally {
      const rem = quotaRemaining ? Number(quotaRemaining.textContent) : 1;
      sendBtn.disabled = rem <= 0;
      sendBtn.textContent = 'Kirim Pesan';
      msgInput.focus();
    }
  });
});
