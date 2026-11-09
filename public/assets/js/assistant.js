/**
 * Asisten Panduan Darurat - Interaktivitas Klien & Progressive Enhancement AI Hibrida
 *
 * Mengelola navigasi interaktif percakapan asisten darurat berbasis AJAX/Fetch.
 * Mengusung conversational UI responsif layaknya aplikasi pesan modern (WhatsApp/Telegram).
 * Menampilkan indikator pengetikan dan pengiriman gelembung pesan satu per satu secara organik.
 * Mendukung input teks bebas (free-text messaging) dan navigasi tombol cepat (quick chips).
 * Mengintegrasikan Chrome Built-in Gemini Nano AI (window.LanguageModel / window.ai.languageModel)
 * sebagai lapisan progressive enhancement opsional 100% lokal di perangkat pengguna.
 * Mendukung progressive enhancement (fallback mulus ke form submit bila koneksi terputus).
 * Mematuhi prinsip Strict CSP (nol inline handler) dan standar aksesibilitas WCAG AA.
 */
(function () {
  'use strict';

  var SYSTEM_PROMPT =
    'Anda adalah Asisten Panduan Darurat "Scam Gak?" untuk korban penipuan siber di Indonesia. ' +
    'Jawab dengan bahasa Indonesia yang empatik, tenang, jelas, dan ringkas (maksimal 2-3 kalimat). ' +
    'ATURAN WAJIB: (1) Dilarang keras menggunakan kata "Aman", gunakan "Belum ditemukan tanda scam" jika membahas tingkat risiko rendah. ' +
    '(2) Jangan pernah mengarang nomor telepon palsu; gunakan hanya kontak resmi: Halo BCA 1500888, Mandiri Call 14000, Contact BRI 1500017, BNI Call 1500046, BSI Call 14040, OJK 157 (WA OJK 081-157-157-157 hanya chat teks), Portal IASC OJK https://iasc.ojk.go.id, CekRekening https://cekrekening.id, dan Polri 110.';

  var cachedBrowserSession = null;
  var browserAiReady = false;

  function sanitizeBrowserAiOutput(rawText) {
    if (!rawText || typeof rawText !== 'string') {
      return '';
    }
    var cleaned = rawText
      .replace(/```[\s\S]*?```/g, '')
      .replace(/\baman\b/gi, 'terlindungi')
      .trim();
    return cleaned;
  }

  function isBrowserAiSupported() {
    if (typeof window === 'undefined') {
      return false;
    }
    if (window.LanguageModel && typeof window.LanguageModel.create === 'function') {
      return true;
    }
    if (window.ai && window.ai.languageModel && typeof window.ai.languageModel.create === 'function') {
      return true;
    }
    if (window.model && typeof window.model.createTextSession === 'function') {
      return true;
    }
    return false;
  }

  function checkBrowserAiAvailability() {
    return new Promise(function (resolve) {
      try {
        if (!isBrowserAiSupported()) {
          resolve(false);
          return;
        }

        if (window.LanguageModel) {
          if (typeof window.LanguageModel.availability === 'function') {
            window.LanguageModel.availability()
              .then(function (status) {
                var ok = status === 'available' || status === 'readily' || status === 'after-download';
                browserAiReady = status === 'available' || status === 'readily';
                resolve(ok);
              })
              .catch(function () {
                resolve(false);
              });
            return;
          }
          if (typeof window.LanguageModel.capabilities === 'function') {
            window.LanguageModel.capabilities()
              .then(function (caps) {
                var avail = caps && caps.available ? caps.available : 'no';
                browserAiReady = avail === 'readily' || avail === 'available';
                resolve(avail !== 'no' && avail !== 'unavailable');
              })
              .catch(function () {
                resolve(false);
              });
            return;
          }
          resolve(true);
          return;
        }

        if (window.ai && window.ai.languageModel) {
          if (typeof window.ai.languageModel.capabilities === 'function') {
            window.ai.languageModel.capabilities()
              .then(function (caps) {
                var avail = caps && caps.available ? caps.available : 'no';
                browserAiReady = avail === 'readily' || avail === 'available';
                resolve(avail !== 'no' && avail !== 'unavailable');
              })
              .catch(function () {
                resolve(false);
              });
            return;
          }
          if (typeof window.ai.languageModel.availability === 'function') {
            window.ai.languageModel.availability()
              .then(function (status) {
                browserAiReady = status === 'available' || status === 'readily';
                resolve(status !== 'no' && status !== 'unavailable');
              })
              .catch(function () {
                resolve(false);
              });
            return;
          }
          resolve(true);
          return;
        }

        resolve(false);
      } catch (err) {
        resolve(false);
      }
    });
  }

  function getOrCreateBrowserAiSession() {
    if (cachedBrowserSession) {
      return Promise.resolve(cachedBrowserSession);
    }
    try {
      if (window.LanguageModel && typeof window.LanguageModel.create === 'function') {
        return window.LanguageModel.create({ systemPrompt: SYSTEM_PROMPT }).then(function (session) {
          cachedBrowserSession = session;
          return session;
        });
      }
      if (window.ai && window.ai.languageModel && typeof window.ai.languageModel.create === 'function') {
        return window.ai.languageModel.create({ systemPrompt: SYSTEM_PROMPT }).then(function (session) {
          cachedBrowserSession = session;
          return session;
        });
      }
      if (window.model && typeof window.model.createTextSession === 'function') {
        return window.model.createTextSession().then(function (session) {
          cachedBrowserSession = session;
          return session;
        });
      }
    } catch (e) {
      return Promise.reject(e);
    }
    return Promise.reject(new Error('Browser AI API unavailable'));
  }

  function generateGroundedReply(userMessage, serverNode) {
    if (!isBrowserAiSupported() || !userMessage) {
      return Promise.resolve(null);
    }

    var contextTitle = (serverNode && serverNode.title) ? String(serverNode.title) : 'Panduan Darurat Siber';
    var serverGuidance = '';
    if (serverNode && Array.isArray(serverNode.bot_messages) && serverNode.bot_messages.length > 0) {
      serverGuidance = serverNode.bot_messages.slice(0, 2).join(' ');
    } else if (serverNode && Array.isArray(serverNode.bot_bubbles) && serverNode.bot_bubbles.length > 0) {
      serverGuidance = serverNode.bot_bubbles.slice(0, 2).join(' ');
    }

    var groundedPrompt =
      'Pesan pengguna: "' + String(userMessage).slice(0, 400) + '"\n' +
      'Konteks triase resmi server: ' + contextTitle + '. ' + serverGuidance + '\n' +
      'Berikan penguatan tambahan yang empatik, menenangkan, dan praktis dalam 2 kalimat singkat sesuai konteks di atas tanpa mengarang nomor kontak di luar daftar resmi.';

    var timeoutPromise = new Promise(function (resolve) {
      setTimeout(function () {
        resolve(null);
      }, 4000);
    });

    var inferencePromise = getOrCreateBrowserAiSession()
      .then(function (session) {
        if (!session || typeof session.prompt !== 'function') {
          return null;
        }
        return session.prompt(groundedPrompt);
      })
      .then(function (rawReply) {
        var sanitized = sanitizeBrowserAiOutput(rawReply);
        return sanitized.length > 0 ? sanitized : null;
      })
      .catch(function () {
        cachedBrowserSession = null;
        return null;
      });

    return Promise.race([inferencePromise, timeoutPromise]);
  }

  if (typeof window !== 'undefined') {
    window.ScamGakBrowserAI = {
      isSupported: isBrowserAiSupported,
      checkAvailability: checkBrowserAiAvailability,
      generateGroundedReply: generateGroundedReply,
      sanitizeOutput: sanitizeBrowserAiOutput
    };
  }

  /**
   * Pengingat Penanganan Darurat (Golden Recovery Window 2 Jam)
   * Menghitung mundur waktu secara dinamis detik demi detik (mis. 01:59:40 -> 01:59:39).
   * Nilai target waktu (deadline) disimpan di sessionStorage agar waktu tetap berdetak akurat
   * dan tidak ter-reset saat pengguna berpindah menu/navbar.
   * Saat tab/browser ditutup, sesi otomatis berakhir dan bersih.
   */
  function initRescueCountdownTimer() {
    var timerEls = document.querySelectorAll('.rescue-hero-time');
    if (!timerEls || timerEls.length === 0) {
      return;
    }

    var STORAGE_KEY = 'scamgak_rescue_deadline_2h';
    var DEFAULT_SECONDS = 7200; // 02:00:00 (tepat 2 jam penuh = 7.200 detik)
    var deadline = null;

    try {
      if (typeof window !== 'undefined' && window.sessionStorage) {
        window.sessionStorage.removeItem('scamgak_rescue_deadline');
        var saved = window.sessionStorage.getItem(STORAGE_KEY);
        if (saved) {
          var parsed = parseInt(saved, 10);
          if (!isNaN(parsed) && parsed > 0) {
            deadline = parsed;
          }
        }
      }
    } catch (e) {
      // Abaikan bila sessionStorage dibatasi oleh peramban
    }

    var now = Date.now();
    // Jika belum tersimpan atau nilai kadaluarsa > 24 jam lalu / anomali > 3 jam ke depan, buat deadline baru
    if (!deadline || deadline < (now - (24 * 3600 * 1000)) || deadline > (now + (7200 * 1000) + 60000)) {
      deadline = now + (DEFAULT_SECONDS * 1000);
      try {
        if (typeof window !== 'undefined' && window.sessionStorage) {
          window.sessionStorage.setItem(STORAGE_KEY, String(deadline));
        }
      } catch (e) {}
    }

    function formatNumber(num) {
      return num < 10 ? '0' + num : String(num);
    }

    function updateDisplay() {
      var currentTime = Date.now();
      var remainingSec = Math.max(0, Math.floor((deadline - currentTime) / 1000));

      var hours = Math.floor(remainingSec / 3600);
      var minutes = Math.floor((remainingSec % 3600) / 60);
      var seconds = remainingSec % 60;

      var timeString = formatNumber(hours) + ':' + formatNumber(minutes) + ':' + formatNumber(seconds);
      var isoDuration = 'PT' + hours + 'H' + minutes + 'M' + seconds + 'S';
      var accessibleLabel = 'Sisa waktu pengingat penanganan: ' + hours + ' jam ' + minutes + ' menit ' + seconds + ' detik';

      for (var i = 0; i < timerEls.length; i++) {
        var el = timerEls[i];
        if (el.textContent !== timeString) {
          el.textContent = timeString;
        }
        el.setAttribute('datetime', isoDuration);
        el.setAttribute('aria-label', accessibleLabel);
        if (remainingSec === 0) {
          el.classList.add('rescue-hero-time--expired');
          el.setAttribute('title', 'Batas 2 jam penanganan terlampaui — tetap segera hubungi bank resmi dan buat laporan');
        }
      }

      return remainingSec;
    }

    // Pembaruan langsung saat inisialisasi
    updateDisplay();

    // Pastikan tidak ada duplikasi interval pada window
    if (typeof window !== 'undefined') {
      if (window._scamgakRescueTimerInterval) {
        clearInterval(window._scamgakRescueTimerInterval);
      }
      window._scamgakRescueTimerInterval = setInterval(function () {
        var remaining = updateDisplay();
        if (remaining <= 0) {
          clearInterval(window._scamgakRescueTimerInterval);
          window._scamgakRescueTimerInterval = null;
        }
      }, 1000);
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initRescueCountdownTimer);
  } else {
    initRescueCountdownTimer();
  }

  var app = document.querySelector('[data-chat-app]');
  if (!app) {
    return;
  }

  var thread = app.querySelector('#chat-thread') || app.querySelector('.chat-thread');
  var form = app.querySelector('[data-chat-form]');
  if (!thread || !form) {
    return;
  }

  var headerStatus = app.querySelector('.chat-header-status');
  var DEFAULT_STATUS_TEXT = headerStatus ? headerStatus.textContent : 'Online • Siaga Membantu';
  var defaultHeaderStatusText = DEFAULT_STATUS_TEXT;
  var currentNodeInput = form.querySelector('input[name="current_node"]');
  var optionsContainer = form.querySelector('.chat-options');
  var userInput = form.querySelector('#user-message-input') || form.querySelector('input[name="user_message"]');
  var sendBtn = form.querySelector('#chat-send-btn') || form.querySelector('.chat-send-btn');

  checkBrowserAiAvailability().then(function (available) {
    if (available && browserAiReady) {
      DEFAULT_STATUS_TEXT = 'Online • AI Hibrida + Gemini Browser Aktif';
      defaultHeaderStatusText = DEFAULT_STATUS_TEXT;
      if (headerStatus && activeRenderTimers.length === 0) {
        headerStatus.textContent = DEFAULT_STATUS_TEXT;
      }
    }
  });

  var ICONS = {
    'shield': '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />',
    'phone': '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" />',
    'link': '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71" /><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71" />',
    'alert-circle': '<circle cx="12" cy="12" r="10" /><line x1="12" y1="8" x2="12" y2="12" /><line x1="12" y1="16" x2="12.01" y2="16" />',
    'arrow-right': '<line x1="5" y1="12" x2="19" y2="12" /><polyline points="12 5 19 12 12 19" />',
    'arrow-left': '<line x1="19" y1="12" x2="5" y2="12" /><polyline points="12 19 5 12 12 5" />',
    'credit-card': '<rect x="1" y="4" width="22" height="16" rx="2" ry="2" /><line x1="1" y1="10" x2="23" y2="10" />',
    'file': '<path d="M13 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z" /><polyline points="13 2 13 9 20 9" />',
    'lock': '<rect x="3" y="11" width="18" height="11" rx="2" ry="2" /><path d="M7 11V7a5 5 0 0 1 10 0v4" />',
    'help': '<circle cx="12" cy="12" r="10" /><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3" /><line x1="12" y1="17" x2="12.01" y2="17" />',
    'briefcase': '<rect x="2" y="7" width="20" height="14" rx="2" ry="2" /><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16" />',
    'package': '<line x1="16.5" y1="9.4" x2="7.5" y2="4.21" /><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z" /><polyline points="3.27 6.96 12 12.01 20.73 6.96" /><line x1="12" y1="22.08" x2="12" y2="12" />',
    'gift': '<polyline points="20 12 20 22 4 22 4 12" /><rect x="2" y="7" width="20" height="5" /><line x1="12" y1="22" x2="12" y2="7" /><path d="M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7z" /><path d="M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z" />',
    'refresh': '<polyline points="23 4 23 10 17 10" /><polyline points="1 20 1 14 7 14" /><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15" />'
  };

  function renderIcon(name, size) {
    var s = size || 16;
    var body = ICONS[name] || ICONS['arrow-right'];
    return '<svg class="icon" width="' + s + '" height="' + s + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' + body + '</svg>';
  }

  function escapeHtml(str) {
    if (str === null || str === undefined) {
      return '';
    }
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function formatMessage(msg) {
    var escaped = escapeHtml(msg);
    return escaped.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
  }

  var activeRenderTimers = [];
  var pendingGreetingNodes = [];

  function scheduleTimer(fn, delayMs) {
    var id = setTimeout(fn, delayMs);
    activeRenderTimers.push(id);
    return id;
  }

  function setHeaderTyping(isTyping, customText) {
    if (!headerStatus) {
      return;
    }
    if (!isTyping) {
      headerStatus.textContent = defaultHeaderStatusText;
      return;
    }
    headerStatus.textContent = customText || 'Sedang mengetik pesan...';
  }

  function removeAllTypingIndicators() {
    var indicators = thread.querySelectorAll('.chat-typing-indicator');
    for (var i = 0; i < indicators.length; i++) {
      if (indicators[i].parentNode) {
        indicators[i].remove();
      }
    }
  }

  function clearRenderTimers() {
    while (activeRenderTimers.length > 0) {
      clearTimeout(activeRenderTimers.pop());
    }
    if (pendingGreetingNodes.length > 0) {
      removeAllTypingIndicators();
      while (pendingGreetingNodes.length > 0) {
        var el = pendingGreetingNodes.shift();
        thread.appendChild(el);
      }
      var promptLabel = form.querySelector('.chat-prompt-label');
      if (promptLabel) {
        promptLabel.hidden = false;
      }
      if (optionsContainer) {
        optionsContainer.hidden = false;
      }
    }
    setHeaderTyping(false);
  }

  function scrollToBottom() {
    try {
      if (typeof thread.scrollTo === 'function') {
        thread.scrollTo({
          top: thread.scrollHeight,
          behavior: 'smooth'
        });
      } else {
        thread.scrollTop = thread.scrollHeight;
      }
    } catch (e) {
      thread.scrollTop = thread.scrollHeight;
    }
  }

  function createUserBubble(text) {
    var bubble = document.createElement('div');
    bubble.className = 'chat-bubble chat-bubble--user';
    var textDiv = document.createElement('div');
    textDiv.className = 'chat-text';
    var p = document.createElement('p');
    p.textContent = text;
    textDiv.appendChild(p);
    var meta = document.createElement('time');
    meta.className = 'chat-meta';
    meta.textContent = 'Anda • Baru saja';
    textDiv.appendChild(meta);
    bubble.appendChild(textDiv);
    return bubble;
  }

  function createTypingIndicator() {
    var indicator = document.createElement('div');
    indicator.className = 'chat-bubble chat-bubble--bot chat-typing-indicator';
    indicator.setAttribute('aria-label', 'Asisten sedang mengetik pesan...');
    indicator.innerHTML =
      '<div class="chat-avatar" aria-hidden="true">' + renderIcon('shield', 18) + '</div>' +
      '<div class="chat-typing-dots" aria-hidden="true"><span></span><span></span><span></span></div>' +
      '<span class="chat-meta">Sedang mengetik...</span>';
    return indicator;
  }

  function createBotBubble(message, customMeta) {
    var metaLabel = customMeta || 'Asisten • Baru saja';
    var bubble = document.createElement('div');
    bubble.className = 'chat-bubble chat-bubble--bot';
    bubble.innerHTML =
      '<div class="chat-avatar" aria-hidden="true">' + renderIcon('shield', 18) + '</div>' +
      '<div class="chat-text">' +
        '<p>' + formatMessage(message) + '</p>' +
        '<time class="chat-meta">' + escapeHtml(metaLabel) + '</time>' +
      '</div>';
    return bubble;
  }

  function createStatusBar(title, badge) {
    var bar = document.createElement('div');
    bar.className = 'chat-status-bar';
    var h2 = document.createElement('h2');
    h2.className = 'chat-node-title';
    h2.textContent = title;
    bar.appendChild(h2);
    if (badge) {
      var span = document.createElement('span');
      span.className = 'badge badge--warning';
      span.textContent = badge;
      bar.appendChild(span);
    }
    return bar;
  }

  function createActionCard(actionCard) {
    if (!actionCard || typeof actionCard !== 'object') {
      return null;
    }
    var card = document.createElement('div');
    card.className = 'chat-action-card block';
    card.setAttribute('role', 'region');
    var title = actionCard.title || 'Tindakan Cepat & Kontak Resmi';
    card.setAttribute('aria-label', title);

    var contactsHtml = '';
    if (Array.isArray(actionCard.contacts) && actionCard.contacts.length > 0) {
      contactsHtml += '<ul class="emergency-contacts">';
      for (var i = 0; i < actionCard.contacts.length; i++) {
        var contact = actionCard.contacts[i];
        var href = contact.href || '#';
        var type = contact.type || '';
        var isTel = href.indexOf('tel:') === 0 || type === 'tel';
        var isExternal = href.indexOf('http://') === 0 || href.indexOf('https://') === 0;
        var label = contact.label || '';
        var value = contact.value || href;

        contactsHtml += '<li class="emergency-contact-item">';
        contactsHtml += '<span class="contact-label">' + escapeHtml(label) + ':</span>';

        if (isTel) {
          contactsHtml += '<a href="' + escapeHtml(href) + '" class="btn btn--secondary btn--small contact-link">';
          contactsHtml += renderIcon('phone', 14) + ' ' + escapeHtml(value);
          contactsHtml += '</a>';
        } else if (isExternal) {
          contactsHtml += '<a href="' + escapeHtml(href) + '" target="_blank" rel="noopener noreferrer" class="btn btn--secondary btn--small contact-link" data-external-link data-site-name="' + escapeHtml(label) + '">';
          contactsHtml += renderIcon('link', 14) + ' ' + escapeHtml(value);
          contactsHtml += '</a>';
        } else {
          contactsHtml += '<a href="' + escapeHtml(href) + '" class="btn btn--secondary btn--small contact-link">';
          contactsHtml += escapeHtml(value);
          contactsHtml += '</a>';
        }

        contactsHtml += '</li>';
      }
      contactsHtml += '</ul>';
    }

    var noteHtml = '';
    if (actionCard.note) {
      noteHtml = '<p class="action-note muted">' + renderIcon('alert-circle', 14) + ' ' + escapeHtml(actionCard.note) + '</p>';
    }

    card.innerHTML =
      '<div class="action-card-header">' +
        '<span class="action-card-icon" aria-hidden="true">' + renderIcon('phone', 20) + '</span>' +
        '<h3 class="action-card-title">' + escapeHtml(title) + '</h3>' +
      '</div>' +
      contactsHtml +
      noteHtml;

    return card;
  }

  function createStepsCard(steps) {
    if (!Array.isArray(steps) || steps.length === 0) {
      return null;
    }
    var bubble = document.createElement('div');
    bubble.className = 'chat-bubble chat-bubble--bot chat-steps-card';

    var itemsHtml = '';
    for (var i = 0; i < steps.length; i++) {
      itemsHtml += '<li><span>' + formatMessage(steps[i]) + '</span></li>';
    }

    bubble.innerHTML =
      '<div class="chat-avatar" aria-hidden="true">' + renderIcon('shield', 18) + '</div>' +
      '<div class="chat-text">' +
        '<h3 class="steps-heading">Langkah Penanganan Disarankan:</h3>' +
        '<ol class="steps steps--cards">' +
          itemsHtml +
        '</ol>' +
        '<time class="chat-meta">Asisten • Panduan Langkah</time>' +
      '</div>';

    return bubble;
  }

  function hideOptionsWhileTyping() {
    var promptLabel = form.querySelector('.chat-prompt-label');
    if (promptLabel) {
      promptLabel.hidden = true;
    }
    if (optionsContainer) {
      optionsContainer.hidden = true;
    }
  }

  function updateOptions(options) {
    var promptLabel = form.querySelector('.chat-prompt-label');
    if (!optionsContainer) {
      optionsContainer = document.createElement('div');
      optionsContainer.className = 'chat-options chat-chips';
      optionsContainer.setAttribute('aria-label', 'Pilihan Langkah');
      var resetWrap = form.querySelector('.chat-reset-wrap');
      if (resetWrap) {
        form.insertBefore(optionsContainer, resetWrap);
      } else {
        form.appendChild(optionsContainer);
      }
    }

    if (promptLabel) {
      promptLabel.hidden = false;
    }
    optionsContainer.hidden = false;

    if (!Array.isArray(options) || options.length === 0) {
      optionsContainer.innerHTML = '';
      if (promptLabel) {
        promptLabel.textContent = 'Panduan untuk skenario ini telah lengkap. Silakan mulai ulang jika ingin menanyakan kondisi lain.';
        promptLabel.className = 'chat-prompt-label chat-prompt-label--ended';
      }
      return;
    }

    if (promptLabel) {
      promptLabel.textContent = 'Atau pilih opsi cepat:';
      promptLabel.className = 'chat-prompt-label';
    }

    var html = '';
    for (var i = 0; i < options.length; i++) {
      var opt = options[i];
      var next = opt.next || 'root';
      var iconName = opt.icon || 'arrow-right';
      var label = opt.label || 'Lanjut';

      html += '<button type="submit" name="next_node" value="' + escapeHtml(next) + '" class="btn btn--secondary chat-option-btn chat-chip">';
      html += '<span class="btn-icon" aria-hidden="true">' + renderIcon(iconName, 16) + '</span>';
      html += '<span>' + escapeHtml(label) + '</span>';
      html += '</button>';
    }

    optionsContainer.innerHTML = html;
  }

  function setButtonsDisabled(disabled) {
    var buttons = form.querySelectorAll('.chat-option-btn');
    for (var i = 0; i < buttons.length; i++) {
      buttons[i].disabled = disabled;
    }
    if (sendBtn) {
      sendBtn.disabled = disabled;
    }
    if (userInput) {
      userInput.disabled = disabled;
    }
  }

  function fallbackSubmit(nextNode) {
    setButtonsDisabled(false);
    var nextInput = form.querySelector('input[name="next_node"]');
    if (!nextInput) {
      nextInput = document.createElement('input');
      nextInput.type = 'hidden';
      nextInput.name = 'next_node';
      form.appendChild(nextInput);
    }
    nextInput.value = nextNode;
    form.submit();
  }

  function computeTypingDuration(item) {
    if (!item || !item.el) {
      return 650;
    }
    if (item.type === 'action' || item.type === 'steps') {
      return 540;
    }
    var len = (item.el.textContent || '').length;
    return Math.min(900, Math.max(650, Math.round(len * 5.2)));
  }

  function renderNodeResponse(node, indicatorOrComplete, maybeComplete, maybeOptions) {
    if (!node) {
      if (typeof indicatorOrComplete === 'function') {
        indicatorOrComplete();
      } else if (typeof maybeComplete === 'function') {
        maybeComplete();
      }
      return;
    }

    clearRenderTimers();

    var indicator = null;
    var onComplete = null;
    var renderOptions = (maybeOptions && typeof maybeOptions === 'object') ? maybeOptions : {};

    if (typeof indicatorOrComplete === 'function') {
      onComplete = indicatorOrComplete;
    } else if (indicatorOrComplete && indicatorOrComplete.nodeType) {
      indicator = indicatorOrComplete;
      if (typeof maybeComplete === 'function') {
        onComplete = maybeComplete;
      } else if (maybeComplete && typeof maybeComplete === 'object') {
        renderOptions = maybeComplete;
      }
    } else if (indicatorOrComplete && typeof indicatorOrComplete === 'object') {
      renderOptions = indicatorOrComplete;
      if (renderOptions.indicator && renderOptions.indicator.nodeType) {
        indicator = renderOptions.indicator;
      }
      if (typeof maybeComplete === 'function') {
        onComplete = maybeComplete;
      } else if (typeof renderOptions.onComplete === 'function') {
        onComplete = renderOptions.onComplete;
      }
    } else if (typeof maybeComplete === 'function') {
      onComplete = maybeComplete;
    }

    var isFreeText = Boolean(renderOptions && renderOptions.isFreeText);
    var userMessageText = (renderOptions && renderOptions.userMessage) ? String(renderOptions.userMessage) : '';

    var resolvedNodeId = node.node_id || node.id || (currentNodeInput ? currentNodeInput.value : 'root') || 'root';
    if (currentNodeInput) {
      currentNodeInput.value = resolvedNodeId;
    }

    if (window.history && typeof window.history.pushState === 'function') {
      window.history.pushState(null, '', '/asisten?node=' + encodeURIComponent(resolvedNodeId));
    }

    if (node.title && resolvedNodeId !== 'root') {
      var statusBar = createStatusBar(node.title, node.badge);
      if (statusBar) {
        if (indicator && indicator.parentNode === thread) {
          thread.insertBefore(statusBar, indicator);
        } else {
          thread.appendChild(statusBar);
        }
      }
    }

    var isAiTakeover = Boolean(node && node.ai_takeover);

    var queue = [];
    var rawMessages = Array.isArray(node.bot_messages)
      ? node.bot_messages
      : (Array.isArray(node.bot_bubbles) ? node.bot_bubbles : []);

    for (var i = 0; i < rawMessages.length; i++) {
      var bubbleMeta = (isAiTakeover && i === 0) ? 'Asisten • AI Takeover Otomatis' : 'Asisten • Baru saja';
      var bubble = createBotBubble(rawMessages[i], bubbleMeta);
      if (bubble) {
        queue.push({ type: 'bubble', el: bubble, isTakeoverLead: Boolean(isAiTakeover && i === 0) });
      }
    }

    if (node.action_card) {
      var actionCard = createActionCard(node.action_card);
      if (actionCard) {
        queue.push({ type: 'action', el: actionCard });
      }
    }

    if (node.steps) {
      var stepsCard = createStepsCard(node.steps);
      if (stepsCard) {
        queue.push({ type: 'steps', el: stepsCard });
      }
    }

    var browserAiPromise = null;
    var browserAiChecked = false;
    if (isAiTakeover && isFreeText && userMessageText && isBrowserAiSupported()) {
      browserAiPromise = generateGroundedReply(userMessageText, node);
    }

    var stepIndex = 0;

    function finishSequence() {
      removeAllTypingIndicators();
      setHeaderTyping(false);
      updateOptions(node.options);
      setButtonsDisabled(false);
      scrollToBottom();

      if (typeof onComplete === 'function') {
        onComplete();
      } else {
        var firstOpt = form.querySelector('.chat-option-btn');
        if (firstOpt && typeof firstOpt.focus === 'function') {
          firstOpt.focus();
        } else if (userInput && typeof userInput.focus === 'function') {
          userInput.focus();
        }
      }
    }

    function tryAppendBrowserAiOrFinish() {
      if (!browserAiPromise || browserAiChecked) {
        finishSequence();
        return;
      }
      browserAiChecked = true;
      browserAiPromise
        .then(function (aiReply) {
          if (aiReply) {
            var aiBubble = createBotBubble(aiReply, 'Asisten • Gemini AI Browser Lokal');
            if (aiBubble) {
              queue.push({ type: 'bubble', el: aiBubble });
              scheduleTimer(deliverNextBubble, 240);
              return;
            }
          }
          finishSequence();
        })
        .catch(function () {
          finishSequence();
        });
    }

    function deliverNextBubble() {
      if (stepIndex >= queue.length) {
        tryAppendBrowserAiOrFinish();
        return;
      }

      var item = queue[stepIndex];
      stepIndex++;

      var activeInd = (stepIndex === 1 && indicator && indicator.parentNode === thread)
        ? indicator
        : null;

      if (!activeInd) {
        removeAllTypingIndicators();
        activeInd = createTypingIndicator();
        thread.appendChild(activeInd);
      } else {
        thread.appendChild(activeInd);
      }

      if (item && item.isTakeoverLead) {
        setHeaderTyping(true, 'AI sedang menganalisis kasus kompleks...');
        scheduleTimer(function () {
          if (activeRenderTimers.length > 0) {
            setHeaderTyping(true, 'Sedang mengetik pesan...');
          }
        }, Math.min(320, Math.floor(computeTypingDuration(item) / 2)));
      } else {
        setHeaderTyping(true, 'Sedang mengetik pesan...');
      }
      scrollToBottom();

      var typingDelay = computeTypingDuration(item);

      scheduleTimer(function () {
        if (activeInd && activeInd.parentNode) {
          activeInd.remove();
        }
        thread.appendChild(item.el);
        scrollToBottom();

        if (stepIndex < queue.length) {
          scheduleTimer(deliverNextBubble, 240);
        } else {
          tryAppendBrowserAiOrFinish();
        }
      }, typingDelay);
    }

    deliverNextBubble();
  }

  function adaptSupabaseNode(d) {
    if (!d) return null;
    var isEmergency = d.urgency === 'critical' || d.urgency === 'high' || Boolean(d.ai_takeover);
    var contacts = [];
    if (Array.isArray(d.official_contacts)) {
      for (var ci = 0; ci < d.official_contacts.length; ci++) {
        var c = d.official_contacts[ci];
        var val = c.contact || '';
        var isTel = /^[0-9\s\-\/\+]+$/.test(val);
        var isUrl = /^https?:\/\//i.test(val);
        contacts.push({
          label: c.entity || c.channel || 'Kontak',
          value: val,
          href: isTel ? ('tel:' + val.replace(/[^\d+]/g, '')) : val,
          type: isTel ? 'tel' : (isUrl ? 'link' : '')
        });
      }
    }

    var steps = [];
    if (Array.isArray(d.immediate_actions)) {
      for (var si = 0; si < d.immediate_actions.length; si++) {
        var a = d.immediate_actions[si];
        steps.push((a.title ? a.title + ': ' : '') + (a.detail || ''));
      }
    }

    var options = [];
    if (Array.isArray(d.quick_options)) {
      for (var oi = 0; oi < d.quick_options.length; oi++) {
        var o = d.quick_options[oi];
        options.push({
          label: o.label || 'Lanjut',
          next: o.target_node || o.next || 'root',
          icon: 'arrow-right'
        });
      }
    }

    return {
      id: d.node_id || 'root',
      title: d.ai_takeover ? 'AI Takeover Otomatis' : 'Asisten Panduan Darurat',
      badge: d.ai_takeover ? 'AI Takeover' : (isEmergency ? 'Darurat' : 'Siaga'),
      message: d.calm_message || d.reply || 'Silakan ikuti petunjuk tindakan cepat berikut.',
      meta_label: d.ai_takeover ? 'Asisten • AI Takeover Otomatis' : 'Asisten • Panduan Darurat',
      action_card: contacts.length > 0 ? {
        title: 'Kontak Resmi Penanganan',
        contacts: contacts,
        note: (d.official_contacts[0] && d.official_contacts[0].notes) || ''
      } : null,
      steps: steps.length > 0 ? steps : null,
      options: options
    };
  }

  function handleOptionSelect(nextNode, label) {
    clearRenderTimers();

    var userBubble = createUserBubble(label);
    thread.appendChild(userBubble);

    hideOptionsWhileTyping();
    setButtonsDisabled(true);
    scrollToBottom();

    var indicator = null;
    var reactionDone = false;
    var fetchedData = null;
    var fetchError = false;

    function tryProceed() {
      if (!reactionDone) {
        return;
      }
      if (fetchError) {
        clearRenderTimers();
        removeAllTypingIndicators();
        fallbackSubmit(nextNode);
        return;
      }
      if (fetchedData) {
        renderNodeResponse(fetchedData.node, indicator, function () {
          var firstOption = form.querySelector('.chat-option-btn');
          if (firstOption && typeof firstOption.focus === 'function') {
            firstOption.focus();
          } else if (userInput && typeof userInput.focus === 'function') {
            userInput.focus();
          }
        });
      }
    }

    scheduleTimer(function () {
      reactionDone = true;
      if (!fetchError) {
        indicator = createTypingIndicator();
        thread.appendChild(indicator);
        setHeaderTyping(true);
        scrollToBottom();
      }
      tryProceed();
    }, 220);

    var csrfEl = form.querySelector('input[name="_csrf"]');
    var csrf = csrfEl ? csrfEl.value : '';
    var currentNode = (currentNodeInput ? currentNodeInput.value : '') || 'root';

    var bodyParams = new URLSearchParams();
    bodyParams.append('_csrf', csrf);
    bodyParams.append('current_node', currentNode);
    bodyParams.append('next_node', nextNode);

    var isStaticHost = window.location.hostname.endsWith('netlify.app') || window.location.protocol === 'file:' || Boolean(window.__SCAM_GAK_STATIC);
    var endpoint = isStaticHost ? '/api/assistant' : '/asisten?format=json';

    var fetchHeaders = isStaticHost
      ? { 'Accept': 'application/json', 'Content-Type': 'application/json' }
      : { 'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' };

    var fetchBody = isStaticHost
      ? JSON.stringify({ node_id: nextNode, current_node: currentNode })
      : bodyParams.toString();

    fetch(endpoint, {
      method: 'POST',
      headers: fetchHeaders,
      body: fetchBody
    })
      .then(function (res) {
        if (!res.ok) {
          throw new Error('HTTP ' + res.status);
        }
        return res.json();
      })
      .then(function (data) {
        if (!data || !data.success) {
          throw new Error('Invalid payload');
        }
        if (!data.node && data.data) {
          data.node = adaptSupabaseNode(data.data);
        }
        if (!data.node) {
          throw new Error('Invalid node');
        }
        fetchedData = data;
        tryProceed();
      })
      .catch(function () {
        fetchError = true;
        tryProceed();
      });
  }

  function handleUserMessage(text) {
    var trimmed = String(text || '').trim();
    if (!trimmed) {
      return;
    }

    clearRenderTimers();

    var userBubble = createUserBubble(trimmed);
    thread.appendChild(userBubble);

    if (userInput) {
      userInput.value = '';
    }

    hideOptionsWhileTyping();
    setButtonsDisabled(true);
    scrollToBottom();

    var csrfEl = form.querySelector('input[name="_csrf"]');
    var csrf = csrfEl ? csrfEl.value : '';
    var currentNode = (currentNodeInput ? currentNodeInput.value : '') || 'root';

    var bodyParams = new URLSearchParams();
    bodyParams.append('_csrf', csrf);
    bodyParams.append('current_node', currentNode);
    bodyParams.append('user_message', trimmed);

    var indicator = null;
    var reactionDone = false;
    var fetchedData = null;
    var fetchError = false;

    function tryProceed() {
      if (!reactionDone) {
        return;
      }
      if (fetchError) {
        clearRenderTimers();
        removeAllTypingIndicators();
        setButtonsDisabled(false);
        if (userInput) {
          userInput.value = trimmed;
        }
        form.submit();
        return;
      }
      if (fetchedData) {
        renderNodeResponse(
          fetchedData.node,
          indicator,
          function () {
            if (userInput && typeof userInput.focus === 'function') {
              userInput.focus();
            }
          },
          { isFreeText: true, userMessage: trimmed }
        );
      }
    }

    scheduleTimer(function () {
      reactionDone = true;
      if (!fetchError) {
        indicator = createTypingIndicator();
        thread.appendChild(indicator);
        setHeaderTyping(true);
        scrollToBottom();
      }
      tryProceed();
    }, 220);

    var isStaticHost = window.location.hostname.endsWith('netlify.app') || window.location.protocol === 'file:' || Boolean(window.__SCAM_GAK_STATIC);
    var endpoint = isStaticHost ? '/api/assistant' : '/asisten?format=json';

    var fetchHeaders = isStaticHost
      ? { 'Accept': 'application/json', 'Content-Type': 'application/json' }
      : { 'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' };

    var fetchBody = isStaticHost
      ? JSON.stringify({ message: trimmed, node_id: currentNode, current_node: currentNode })
      : bodyParams.toString();

    fetch(endpoint, {
      method: 'POST',
      headers: fetchHeaders,
      body: fetchBody
    })
      .then(function (res) {
        if (!res.ok) {
          throw new Error('HTTP ' + res.status);
        }
        return res.json();
      })
      .then(function (data) {
        if (!data || !data.success) {
          throw new Error('Invalid payload');
        }
        if (!data.node && data.data) {
          data.node = adaptSupabaseNode(data.data);
        }
        if (!data.node) {
          throw new Error('Invalid node');
        }
        fetchedData = data;
        tryProceed();
      })
      .catch(function () {
        fetchError = true;
        tryProceed();
      });
  }

  var handleFreeTextSubmit = handleUserMessage;

  function runInitialGreetingAnimation() {
    if (thread.querySelector('.chat-history-group') || thread.querySelectorAll('.chat-bubble').length > 1) {
      scrollToBottom();
      return;
    }
    var initialItems = thread.querySelectorAll('.chat-bubble--bot, .chat-action-card, .chat-steps-card');
    if (initialItems.length < 2) {
      return;
    }

    for (var i = 0; i < initialItems.length; i++) {
      pendingGreetingNodes.push(initialItems[i]);
      initialItems[i].remove();
    }

    var promptLabel = form.querySelector('.chat-prompt-label');
    if (promptLabel) {
      promptLabel.hidden = true;
    }
    if (optionsContainer) {
      optionsContainer.hidden = true;
    }

    function playNextGreeting() {
      if (pendingGreetingNodes.length === 0) {
        removeAllTypingIndicators();
        setHeaderTyping(false);
        if (promptLabel) {
          promptLabel.hidden = false;
        }
        if (optionsContainer) {
          optionsContainer.hidden = false;
        }
        scrollToBottom();
        return;
      }

      var ind = createTypingIndicator();
      thread.appendChild(ind);
      setHeaderTyping(true);
      scrollToBottom();

      scheduleTimer(function () {
        if (ind && ind.parentNode) {
          ind.remove();
        }
        if (pendingGreetingNodes.length > 0) {
          var nextEl = pendingGreetingNodes.shift();
          thread.appendChild(nextEl);
          scrollToBottom();
        }

        if (pendingGreetingNodes.length > 0) {
          scheduleTimer(playNextGreeting, 200);
        } else {
          setHeaderTyping(false);
          if (promptLabel) {
            promptLabel.hidden = false;
          }
          if (optionsContainer) {
            optionsContainer.hidden = false;
          }
          scrollToBottom();
        }
      }, 550);
    }

    playNextGreeting();
  }

  if (userInput) {
    userInput.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        var val = userInput.value.trim();
        if (val) {
          handleUserMessage(val);
        }
      }
    });
  }

  var lastClickedBtn = null;

  form.addEventListener('click', function (e) {
    var btn = e.target.closest('button');
    if (btn) {
      lastClickedBtn = btn;
    }
  });

  form.addEventListener('submit', function (e) {
    var submitter = e.submitter || lastClickedBtn;
    lastClickedBtn = null;

    if (submitter && submitter.name === 'action' && submitter.value === 'reset') {
      clearRenderTimers();
      return;
    }

    if (submitter && (submitter === sendBtn || submitter.id === 'chat-send-btn' || submitter.classList.contains('chat-send-btn'))) {
      e.preventDefault();
      var msg = userInput ? userInput.value.trim() : '';
      if (msg) {
        handleUserMessage(msg);
      }
      return;
    }

    if (submitter && (submitter.name === 'next_node' || submitter.classList.contains('chat-option-btn'))) {
      e.preventDefault();
      var nextNode = submitter.value;
      if (!nextNode) {
        return;
      }
      var labelSpan = submitter.querySelector('span:not(.btn-icon)');
      var label = labelSpan ? labelSpan.textContent.trim() : submitter.textContent.trim();
      handleOptionSelect(nextNode, label);
      return;
    }

    // Default form submit fallback when Enter key triggers submit on text input
    if (userInput && userInput.value.trim() !== '') {
      e.preventDefault();
      handleUserMessage(userInput.value.trim());
    }
  });

  // Dukungan konfirmasi modal eksternal untuk tautan yang ditambahkan secara dinamis
  thread.addEventListener('click', function (e) {
    var link = e.target.closest('[data-external-link]');
    if (!link) {
      return;
    }
    var modal = document.getElementById('external-modal');
    if (modal && typeof modal.showModal === 'function') {
      e.preventDefault();
      var url = link.getAttribute('href') || '#';
      var siteName = link.getAttribute('data-site-name') || 'Layanan Eksternal';
      var modalSiteName = document.getElementById('modal-site-name');
      var modalTargetUrl = document.getElementById('modal-target-url');
      var modalConfirmBtn = document.getElementById('modal-confirm-btn');
      if (modalSiteName) {
        modalSiteName.textContent = siteName;
      }
      if (modalTargetUrl) {
        modalTargetUrl.textContent = url;
      }
      if (modalConfirmBtn) {
        modalConfirmBtn.setAttribute('href', url);
      }
      modal.showModal();
    }
  });

  if (thread.querySelector('.chat-history-group') || thread.querySelectorAll('.chat-bubble').length > 0) {
    scrollToBottom();
  }
  runInitialGreetingAnimation();
})();
