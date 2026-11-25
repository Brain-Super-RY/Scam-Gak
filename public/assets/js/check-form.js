/* JavaScript vanilla. Halaman tetap berfungsi tanpa JS (progressive enhancement). */
(() => {
  'use strict';

  // Toast feedback interaktif
  const toast = document.getElementById('toast');
  let toastTimer = null;
  const showToast = (msg) => {
    if (!toast) return;
    toast.textContent = msg;
    toast.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
      toast.hidden = true;
    }, 2800);
  };

  const form = document.querySelector('[data-check-form]');
  if (form) {
    const textarea = form.querySelector('textarea');
    const counter = document.getElementById('counter');
    const submit = form.querySelector('[data-submit]');
    const pasteBtn = document.getElementById('paste-btn');
    const clearBtn = document.getElementById('clear-btn');

    const DRAFT_KEY = 'scamgak_draft';
    const saveDraft = (val) => {
      try {
        if (val) sessionStorage.setItem(DRAFT_KEY, val);
        else sessionStorage.removeItem(DRAFT_KEY);
      } catch (e) { /* abaikan bila sessionStorage diblokir */ }
    };

    // Pulihkan draf bila server belum mengisi ulang dan pengguna sempat terputus koneksi/refresh
    try {
      if (!textarea.value) {
        const saved = sessionStorage.getItem(DRAFT_KEY);
        if (saved) textarea.value = saved.slice(0, Number(counter?.dataset.max || 2000));
      }
    } catch (e) { /* abaikan */ }

    const consoleCharStatus = document.getElementById('console-char-status');
    const consoleInputStatus = document.getElementById('console-input-status');

    const updateCounter = () => {
      const len = textarea.value.length;
      if (counter) {
        counter.textContent = String(len);
        if (len >= 1800) counter.classList.add('counter--warn');
        else counter.classList.remove('counter--warn');
      }
      if (consoleCharStatus) {
        consoleCharStatus.textContent = `${len} karakter`;
      }
      if (consoleInputStatus) {
        consoleInputStatus.textContent = len === 0 ? 'Belum ada input' : 'Siap diperiksa';
      }
      if (clearBtn) clearBtn.hidden = len === 0;
      saveDraft(textarea.value);
    };
    textarea.addEventListener('input', updateCounter);
    updateCounter();

    if (clearBtn) {
      clearBtn.addEventListener('click', () => {
        textarea.value = '';
        updateCounter();
        textarea.focus();
        showToast('Kolom pesan telah dibersihkan');
      });
    }

    // Tombol contoh pesan sekali sentuh (memudahkan pengguna awam/lansia mencoba)
    document.querySelectorAll('[data-sample]').forEach((chip) => {
      chip.addEventListener('click', () => {
        const sample = chip.getAttribute('data-sample') || '';
        textarea.value = sample.slice(0, Number(counter?.dataset.max || 2000));
        updateCounter();
        textarea.focus();
        showToast('Contoh pesan dimuat ke kolom teks');
      });
    });

    // Tombol "Tempel dari clipboard" hanya muncul bila browser mendukung
    if (pasteBtn && navigator.clipboard && typeof navigator.clipboard.readText === 'function') {
      pasteBtn.hidden = false;
      pasteBtn.addEventListener('click', async () => {
        try {
          const text = await navigator.clipboard.readText();
          if (text) {
            textarea.value = text.slice(0, Number(counter?.dataset.max || 2000));
            updateCounter();
            textarea.focus();
            showToast('Pesan berhasil ditempel');
          }
        } catch (err) {
          textarea.focus(); // izin ditolak: pengguna tempel manual
        }
      });
    }

    // Fitur Unggah & Tempel Gambar Screenshot
    const uploadImgBtn = document.getElementById('upload-img-btn');
    const seniorUploadBtn = document.getElementById('senior-upload-btn');
    const screenshotInput = document.getElementById('screenshot-input');
    const screenshotPreview = document.getElementById('screenshot-preview');
    const screenshotThumb = document.getElementById('screenshot-thumb');
    const screenshotFilename = document.getElementById('screenshot-filename');
    const screenshotStatus = document.getElementById('screenshot-status');
    const cancelScreenshotBtn = document.getElementById('cancel-screenshot-btn');

    const MAX_UPLOAD_BYTES = 25 * 1024 * 1024; // Batas maksimal 25 MB
    let isOcrProcessing = false;
    let hasAttachedImage = false;

    const readPreviewDataUrl = (file) => new Promise((resolve) => {
      try {
        const reader = new FileReader();
        reader.onload = () => resolve(typeof reader.result === 'string' ? reader.result : '');
        reader.onerror = () => resolve('');
        reader.readAsDataURL(file);
      } catch (e) {
        resolve('');
      }
    });

    const handleImageFile = async (file) => {
      if (!file || !file.type.startsWith('image/')) return;

      if (file.size > MAX_UPLOAD_BYTES) {
        showToast('Ukuran gambar melebihi batas maksimal 25 MB');
        if (screenshotInput) screenshotInput.value = '';
        return;
      }

      hasAttachedImage = true;
      isOcrProcessing = true;
      textarea.required = false;
      if (submit) submit.disabled = true;

      if (screenshotPreview && screenshotThumb && screenshotFilename && screenshotStatus) {
        let previewUrl = await readPreviewDataUrl(file);
        if (!previewUrl) {
          try {
            previewUrl = URL.createObjectURL(file);
          } catch (e) {
            previewUrl = '';
          }
        }
        if (previewUrl) screenshotThumb.src = previewUrl;
        screenshotFilename.textContent = file.name || 'tangkapan-layar.png';
        screenshotPreview.hidden = false;
        if (consoleInputStatus) consoleInputStatus.textContent = 'Memindai gambar…';
        screenshotStatus.textContent = 'Sedang memindai teks dari gambar…';

        try {
          form.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        } catch (e) { /* abaikan */ }

        try {
          // Coba ekstraksi OCR native browser (Android Chrome, Edge, Chromium TextDetector)
          let extracted = '';
          let serverMessage = '';

          if ('TextDetector' in window && previewUrl) {
            try {
              screenshotStatus.textContent = 'Membaca teks dari gambar…';
              const detector = new window.TextDetector();
              const img = new Image();
              img.src = previewUrl;
              await img.decode();
              const detected = await detector.detect(img);
              if (detected && detected.length > 0) {
                extracted = detected.map(d => d.rawValue).join(' ').trim();
              }
            } catch (e) { /* abaikan jika TextDetector gagal */ }
          }

          // Jika TextDetector tidak didukung peramban atau belum menghasilkan teks, kirim ke endpoint OCR server
          if (!extracted) {
            try {
              screenshotStatus.textContent = 'Sedang memindai teks dari gambar…';
              const fd = new FormData();
              fd.append('image', file);
              const csrfInput = form?.querySelector('input[name="_csrf"]');
              if (csrfInput?.value) {
                fd.append('_csrf', csrfInput.value);
              }
              const res = await fetch('/api/ocr', {
                method: 'POST',
                body: fd,
                headers: {
                  'Accept': 'application/json',
                  'X-Requested-With': 'XMLHttpRequest',
                },
              });
              let data = null;
              try {
                data = await res.json();
              } catch (_) {
                data = null;
              }
              if (res.ok && data && data.success && data.text) {
                extracted = String(data.text).trim();
              } else if (data && (data.error || data.message)) {
                serverMessage = String(data.error || data.message);
              } else if (!res.ok) {
                serverMessage = `Gagal memproses gambar (HTTP ${res.status}).`;
              }
            } catch (err) {
              console.warn('OCR request error:', err);
              serverMessage = 'Koneksi OCR bermasalah. Anda dapat langsung klik Periksa Sekarang untuk mencoba ulang di server.';
            }
          }

          if (extracted) {
            textarea.value = extracted.slice(0, Number(counter?.dataset.max || 2000));
            updateCounter();
            if (consoleInputStatus) consoleInputStatus.textContent = 'Teks gambar siap';
            screenshotStatus.textContent = 'Teks berhasil diekstrak dari gambar — siap diperiksa.';
            showToast('Teks berhasil diekstrak dari gambar');
            if (submit) submit.focus();
            else textarea.focus();
            return;
          }

          screenshotStatus.textContent = serverMessage || 'Teks belum terbaca otomatis. Anda dapat langsung klik Periksa Sekarang untuk mencoba ulang di server, atau ketik/tempel pesan secara manual.';
          if (consoleInputStatus && textarea.value.trim() === '') {
            consoleInputStatus.textContent = 'Gambar siap diperiksa';
          }
          showToast('Gambar dimuat, teks belum terbaca otomatis');
        } finally {
          isOcrProcessing = false;
          if (submit) submit.disabled = false;
        }
      } else {
        isOcrProcessing = false;
        if (submit) submit.disabled = false;
      }
    };

    if (uploadImgBtn && screenshotInput) {
      uploadImgBtn.addEventListener('click', () => {
        screenshotInput.click();
      });
      screenshotInput.addEventListener('change', () => {
        if (screenshotInput.files && screenshotInput.files[0]) {
          handleImageFile(screenshotInput.files[0]);
        }
      });
    }

    if (seniorUploadBtn && screenshotInput) {
      seniorUploadBtn.addEventListener('click', () => {
        screenshotInput.click();
      });
    }

    if (cancelScreenshotBtn) {
      cancelScreenshotBtn.addEventListener('click', () => {
        hasAttachedImage = false;
        textarea.required = true;
        if (screenshotPreview) screenshotPreview.hidden = true;
        if (screenshotInput) screenshotInput.value = '';
        updateCounter();
        showToast('Pratinjau screenshot dihapus');
      });
    }

    // Dukung tempel gambar langsung (Ctrl+V screenshot dari clipboard)
    window.addEventListener('paste', (e) => {
      const items = e.clipboardData?.items;
      if (!items) return;
      for (let i = 0; i < items.length; i++) {
        if (items[i].type.indexOf('image') !== -1) {
          const file = items[i].getAsFile();
          if (file) {
            handleImageFile(file);
            break;
          }
        }
      }
    });

    // Cegah kirim ganda dan beri tanda sedang memeriksa
    form.addEventListener('submit', (e) => {
      if (isOcrProcessing) {
        e.preventDefault();
        showToast('Mohon tunggu, gambar sedang dipindai…');
        return;
      }
      const hasImageFile = hasAttachedImage || Boolean(screenshotInput?.files && screenshotInput.files.length > 0);
      if (!textarea.value.trim() && !hasImageFile) {
        e.preventDefault();
        textarea.required = true;
        textarea.focus();
        showToast('Silakan tempel pesan atau unggah foto/screenshot terlebih dahulu.');
        return;
      }
      if (submit) {
        submit.disabled = true;
        submit.textContent = 'Memeriksa…';
      }
    });
  }

  // Halaman hasil: pindahkan fokus ke judul hasil agar pembaca layar langsung membacanya & bersihkan draf
  const resultTitle = document.getElementById('result-title');
  if (resultTitle) {
    resultTitle.focus();
    try { sessionStorage.removeItem('scamgak_draft'); } catch (e) { /* abaikan */ }
  }

  // Tombol salin ringkasan hasil untuk dibagikan ke WhatsApp/keluarga
  document.querySelectorAll('[data-copy-summary]').forEach((btn) => {
    if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
      btn.hidden = false;
      btn.addEventListener('click', async () => {
        const summary = btn.getAttribute('data-copy-summary') || '';
        try {
          await navigator.clipboard.writeText(summary);
          showToast('Ringkasan disalin. Siap dibagikan ke WhatsApp');
          const orig = btn.textContent;
          btn.textContent = 'Berhasil disalin ke clipboard';
          setTimeout(() => {
            btn.textContent = orig;
          }, 2500);
        } catch (err) {
          // abaikan bila clipboard gagal
        }
      });
    }
  });

  // Modal Dialog Konfirmasi Tautan Eksternal (CekRekening.id / Kredibel)
  const externalModal = document.getElementById('external-modal');
  if (externalModal && typeof externalModal.showModal === 'function') {
    const modalSiteName = document.getElementById('modal-site-name');
    const modalTargetUrl = document.getElementById('modal-target-url');
    const modalConfirmBtn = document.getElementById('modal-confirm-btn');
    const modalCancelBtn = document.getElementById('modal-cancel-btn');

    document.querySelectorAll('[data-external-link]').forEach((link) => {
      link.addEventListener('click', (e) => {
        e.preventDefault();
        const url = link.getAttribute('href');
        const siteName = link.getAttribute('data-site-name') || 'Layanan Eksternal';
        if (modalSiteName) modalSiteName.textContent = siteName;
        if (modalTargetUrl) modalTargetUrl.textContent = url;
        if (modalConfirmBtn) modalConfirmBtn.setAttribute('href', url);
        externalModal.showModal();
      });
    });

    if (modalConfirmBtn) {
      modalConfirmBtn.addEventListener('click', () => {
        externalModal.close();
      });
    }
    if (modalCancelBtn) {
      modalCancelBtn.addEventListener('click', () => {
        externalModal.close();
      });
    }
    externalModal.addEventListener('click', (e) => {
      if (e.target === externalModal) {
        externalModal.close();
      }
    });
  }

  // Tombol cetak (CSP melarang onclick inline)
  document.querySelectorAll('[data-print]').forEach((btn) => {
    btn.addEventListener('click', () => window.print());
  });

  // Toggle Lihat / Sembunyikan Kata Sandi
  document.querySelectorAll('[data-password-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const wrapper = btn.closest('.password-wrapper');
      if (!wrapper) return;
      const input = wrapper.querySelector('input');
      if (!input) return;

      const isPassword = input.type === 'password';
      input.type = isPassword ? 'text' : 'password';
      btn.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
      btn.setAttribute('aria-label', isPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi');

      const eyeIcon = btn.querySelector('.icon-eye');
      const eyeOffIcon = btn.querySelector('.icon-eye-off');
      if (eyeIcon && eyeOffIcon) {
        eyeIcon.hidden = isPassword;
        eyeOffIcon.hidden = !isPassword;
      }
      input.focus();
    });
  });

  // Switcher Tema (Light Mode / Dark Mode) & Deteksi Langsung Perangkat
  const themeApi = window.__scamgakTheme;
  if (themeApi) {
    const currentTheme = document.documentElement.getAttribute('data-theme') || themeApi.getDevice();
    themeApi.apply(currentTheme);

    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
      btn.addEventListener('click', () => {
        themeApi.toggle();
      });
    });

    // Pantau perubahan tema sistem perangkat secara real-time (Android, iOS, Windows, macOS)
    try {
      if (window.matchMedia) {
        const mql = window.matchMedia('(prefers-color-scheme: dark)');
        const onDeviceThemeChange = (e) => {
          themeApi.syncFromDevice(Boolean(e.matches));
        };
        if (typeof mql.addEventListener === 'function') {
          mql.addEventListener('change', onDeviceThemeChange);
        } else if (typeof mql.addListener === 'function') {
          // Kompatibilitas Safari iOS lama & Android WebView lama
          mql.addListener(onDeviceThemeChange);
        }
      }
    } catch (e) {
      // Abaikan bila perangkat tidak mendukung event matchMedia
    }

    // Sinkronisasi tema antar-tab browser
    window.addEventListener('storage', (e) => {
      if (e.key === 'scamgak_theme') {
        themeApi.apply(e.newValue || themeApi.getDevice());
      }
    });
  }
})();
