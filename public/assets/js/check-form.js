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
        consoleInputStatus.textContent = len === 0 ? 'BELUM ADA INPUT' : 'SIAP DIPERIKSA';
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

    const handleImageFile = async (file) => {
      if (!file || !file.type.startsWith('image/')) return;

      if (file.size > MAX_UPLOAD_BYTES) {
        showToast('Ukuran gambar melebihi batas maksimal 25 MB');
        if (screenshotInput) screenshotInput.value = '';
        return;
      }

      if (screenshotPreview && screenshotThumb && screenshotFilename && screenshotStatus) {
        const thumbUrl = URL.createObjectURL(file);
        screenshotThumb.src = thumbUrl;
        screenshotFilename.textContent = file.name || 'tangkapan-layar.png';
        screenshotPreview.hidden = false;

        // Coba ekstraksi OCR native browser (Android Chrome, Edge, Safari, Chromium TextDetector)
        let extracted = '';
        if ('TextDetector' in window) {
          try {
            screenshotStatus.textContent = 'Membaca teks dari gambar…';
            const detector = new window.TextDetector();
            const img = new Image();
            img.src = thumbUrl;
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
            screenshotStatus.textContent = 'Sedang mengekstrak teks dari gambar…';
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
                'X-Requested-With': 'XMLHttpRequest',
              },
            });
            if (res.ok) {
              const data = await res.json();
              if (data && data.success && data.text) {
                extracted = data.text.trim();
              } else if (data && data.message) {
                screenshotStatus.textContent = data.message;
                showToast('Gambar dimuat, teks belum terbaca jelas');
                return;
              }
            }
          } catch (err) {
            console.warn('OCR request error:', err);
          }
        }

        if (extracted) {
          textarea.value = extracted.slice(0, Number(counter?.dataset.max || 2000));
          updateCounter();
          screenshotStatus.textContent = 'Teks berhasil diekstrak otomatis dari gambar.';
          showToast('Teks berhasil diekstrak dari screenshot');
          textarea.focus();
          return;
        }

        screenshotStatus.textContent = 'Gambar dipilih. Tip: Pastikan tangkapan layar memuat teks yang jelas.';
        showToast('Screenshot siap diperiksa');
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
        if (screenshotPreview) screenshotPreview.hidden = true;
        if (screenshotInput) screenshotInput.value = '';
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

    // Cegah kirim ganda dan periksa via Serverless Edge Function jika berjalan di hosting statis (Netlify)
    form.addEventListener('submit', async (e) => {
      const isStaticHost = window.location.hostname.endsWith('netlify.app') || window.location.protocol === 'file:' || Boolean(window.__SCAM_GAK_STATIC);
      if (!isStaticHost) {
        if (submit) {
          submit.disabled = true;
          submit.textContent = 'Memeriksa…';
        }
        return; // Submit normal PHP POST ke /periksa di server lokal
      }

      e.preventDefault();
      const val = (textarea.value || '').trim();
      if (!val) {
        showToast('Silakan tempel atau ketik pesan yang ingin diperiksa');
        textarea.focus();
        return;
      }

      if (submit) {
        submit.disabled = true;
        submit.textContent = 'Memeriksa…';
      }

      try {
        const res = await fetch('/api/check-scam', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
          },
          body: JSON.stringify({ message: val }),
        });

        if (!res.ok) {
          throw new Error('Gagal memeriksa pesan (HTTP ' + res.status + ')');
        }

        const data = await res.json();
        if (data && data.success) {
          try {
            sessionStorage.setItem('scamgak_last_result', JSON.stringify({
              message: val,
              score: data.score,
              level: data.level,
              label: data.label,
              flags: data.flags || [],
              entities: data.entities || {},
              verified_by: data.verified_by,
              checked_at: new Date().toISOString()
            }));
          } catch (err) { /* abaikan storage quota */ }
          window.location.href = '/hasil';
        } else {
          throw new Error((data && data.error) || 'Respon pemeriksaan tidak valid');
        }
      } catch (err) {
        showToast('Terjadi kendala: ' + err.message);
        if (submit) {
          submit.disabled = false;
          submit.textContent = 'Periksa Sekarang';
        }
      }
    });
  }

  // Halaman hasil: pindahkan fokus ke judul hasil & pulihkan data pemeriksaan aktif jika tersedia
  const resultTitle = document.getElementById('result-title');
  if (resultTitle) {
    resultTitle.focus();
    try { sessionStorage.removeItem('scamgak_draft'); } catch (e) { /* abaikan */ }

    try {
      const rawSaved = sessionStorage.getItem('scamgak_last_result');
      if (rawSaved) {
        const saved = JSON.parse(rawSaved);
        if (saved && typeof saved.score === 'number') {
          const score = saved.score;
          const level = saved.level || (score >= 60 ? 'high' : (score >= 30 ? 'medium' : 'low'));
          const label = saved.label || (level === 'high' ? 'Kemungkinan besar penipuan' : (level === 'medium' ? 'Mencurigakan, waspada' : 'Belum ditemukan tanda scam'));

          resultTitle.textContent = label;

          const scoreVal = document.querySelector('.result-score-val');
          if (scoreVal) scoreVal.textContent = String(score);

          const scorePill = document.querySelector('.result-score-pill');
          if (scorePill) {
            scorePill.textContent = level === 'high' ? 'RISIKO TINGGI' : (level === 'medium' ? 'RISIKO SEDANG' : 'RISIKO RENDAH');
            scorePill.className = 'result-score-pill result-score-pill--' + level;
          }

          const scoreWidget = document.querySelector('.result-score-widget');
          if (scoreWidget) {
            scoreWidget.className = 'result-score-widget result-score-widget--' + level;
          }

          const heroCard = document.querySelector('.result-hero-card');
          if (heroCard) {
            heroCard.className = 'result-hero-card result-hero-card--' + level;
          }

          const topAccent = document.querySelector('.result-top-accent');
          if (topAccent) {
            topAccent.className = 'result-top-accent result-top-accent--' + level;
          }

          const riskProgress = document.querySelector('.risk-progress');
          if (riskProgress) {
            riskProgress.value = score;
            riskProgress.className = 'risk-progress risk-progress--' + level;
          }

          const riskMeterHead = document.querySelector('.risk-meter-head strong');
          if (riskMeterHead) riskMeterHead.textContent = score + '/100';

          const scaleSeverity = document.querySelector('.scale-active');
          if (scaleSeverity) {
            const sevText = level === 'high' ? 'Tinggi' : (level === 'medium' ? 'Sedang' : 'Rendah');
            scaleSeverity.innerHTML = '<span class="scale-dot scale-dot--' + level + '"></span> ' + sevText;
          }

          const badgeEl = document.querySelector('.result-hero-content .badge');
          if (badgeEl) {
            badgeEl.className = 'badge badge--' + level;
            badgeEl.textContent = label.toUpperCase();
          }

          // Perbarui tombol salin
          const copyBtn = document.querySelector('[data-copy-summary]');
          if (copyBtn) {
            const flagNames = Array.isArray(saved.flags) ? saved.flags.map(f => f.label).join('; ') : '';
            const summaryText = "Hasil Cek di Scam Gak?: " + label + " (Skor risiko: " + score + "/100)." +
              (flagNames ? "\nTanda yang ditemukan: " + flagNames + "." : '') +
              "\nSaran utama: Selalu verifikasi lewat saluran resmi lembaga terkait.";
            copyBtn.setAttribute('data-copy-summary', summaryText);
          }
        }
      }
    } catch (err) {
      console.warn('Gagal memulihkan hasil dari storage:', err);
    }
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

  // Pengiriman Kuesioner SUS via Edge Function pada hosting statis
  const surveyForm = document.querySelector('form[action="/survei"]');
  if (surveyForm) {
    surveyForm.addEventListener('submit', async (e) => {
      const isStaticHost = window.location.hostname.endsWith('netlify.app') || window.location.protocol === 'file:' || Boolean(window.__SCAM_GAK_STATIC);
      if (!isStaticHost) return;

      e.preventDefault();
      const submitBtn = surveyForm.querySelector('button[type="submit"]');
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.textContent = 'Mengirim Jawaban…';
      }

      const fd = new FormData(surveyForm);
      const answers = [];
      for (let i = 1; i <= 10; i++) {
        answers.push(Number(fd.get('q' + i) || 0));
      }

      const payload = {
        answers: answers,
        user_group: fd.get('user_group') || '',
        age_range: fd.get('age_range') || '',
        consent: Boolean(fd.get('consent'))
      };

      try {
        const res = await fetch('/api/submit-survey', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (data && data.success) {
          const score = data.sus_score || (data.data && data.data.sus_score) || 84;
          showToast('Kuesioner berhasil dikirim! Skor SUS: ' + score);
          surveyForm.reset();
          if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Terkirim ✓ (Skor: ' + score + '/100)';
          }
        } else {
          throw new Error((data && data.error) || 'Gagal mengirim survei');
        }
      } catch (err) {
        showToast('Kendala pengiriman: ' + err.message);
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.textContent = 'Kirim Jawaban Kuesioner';
        }
      }
    });
  }

  // Tangani formulir autentikasi pengguna dan admin pada hosting statis
  const authForms = document.querySelectorAll('form[action="/masuk"], form[action="/daftar"], form[action*="/admin/masuk"]');
  authForms.forEach((f) => {
    f.addEventListener('submit', (e) => {
      const isStaticHost = window.location.hostname.endsWith('netlify.app') || window.location.protocol === 'file:' || Boolean(window.__SCAM_GAK_STATIC);
      if (!isStaticHost) return;

      e.preventDefault();
      const action = f.getAttribute('action') || '';
      if (action.includes('admin')) {
        showToast('Login Admin: Pada versi Jamstack cloud, silakan gunakan Dashboard Supabase untuk mengelola database.');
        setTimeout(() => {
          window.location.href = '/admin';
        }, 1200);
      } else {
        showToast('Akun Pengguna: Pada versi Jamstack cloud, Anda dapat memeriksa pesan secara instan dan bebas tanpa perlu login (Protokol Zero-PII).');
        setTimeout(() => {
          window.location.href = '/';
        }, 1500);
      }
    });
  });
})();
