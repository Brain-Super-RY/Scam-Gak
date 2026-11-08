/* Inisialisasi tema (Light / Dark Mode) sebelum render untuk mencegah kedipan layar (FOUC). */
(() => {
  'use strict';

  const STORAGE_KEY = 'scamgak_theme';
  const root = document.documentElement;

  const getDeviceTheme = () => {
    try {
      if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
        return 'dark';
      }
    } catch (e) {
      // Abaikan jika browser lama tidak mendukung matchMedia
    }
    return 'light';
  };

  const getSavedTheme = () => {
    try {
      const val = window.localStorage.getItem(STORAGE_KEY);
      if (val === 'dark' || val === 'light') return val;
    } catch (e) {
      // Mode privat / WebView tanpa akses localStorage
    }
    return null;
  };

  const applyTheme = (theme) => {
    const resolved = theme === 'dark' ? 'dark' : 'light';
    root.setAttribute('data-theme', resolved);
    const metaTheme = document.getElementById('meta-theme-color');
    if (metaTheme) {
      metaTheme.setAttribute('content', resolved === 'dark' ? '#09090b' : '#fafafa');
    }
    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
      const isDark = resolved === 'dark';
      btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
      btn.setAttribute(
        'aria-label',
        isDark
          ? 'Mode Gelap aktif. Klik untuk beralih ke Mode Terang'
          : 'Mode Terang aktif. Klik untuk beralih ke Mode Gelap'
      );
    });
  };

  // Terapkan langsung di <head> sebelum body digambar
  const initialTheme = getSavedTheme() || getDeviceTheme();
  applyTheme(initialTheme);

  // Ekspos helper ke window agar dapat dipakai saat DOM siap
  window.__scamgakTheme = {
    apply: applyTheme,
    getDevice: getDeviceTheme,
    toggle: () => {
      const current = root.getAttribute('data-theme') || getDeviceTheme();
      const next = current === 'dark' ? 'light' : 'dark';
      try {
        window.localStorage.setItem(STORAGE_KEY, next);
      } catch (e) {
        // Abaikan bila localStorage diblokir
      }
      applyTheme(next);
    },
    syncFromDevice: (isDark) => {
      const next = isDark ? 'dark' : 'light';
      try {
        window.localStorage.removeItem(STORAGE_KEY);
      } catch (e) {
        // Abaikan
      }
      applyTheme(next);
    }
  };
})();
