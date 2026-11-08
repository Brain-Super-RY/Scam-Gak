# agent.md — Instruksi untuk AI Coding Agent

Dokumen ini dibaca pertama oleh agent (Claude Code, Cursor, Antigravity, dsb.) sebelum mengubah kode di repo **Scam Gak?**.
- **Wajib baca juga**: `CLAUDE.md`, `docs/HANDOVER.md`, `docs/PRD.md`, `docs/design.md`, dan `docs/dataset-guidelines.md`.

## 1. Tentang Proyek

Scam Gak? adalah website sederhana untuk memeriksa pesan/nomor/tautan yang mencurigakan dan memberi penilaian risiko penipuan berbasis aturan yang sadar konteks (*context-aware rule engine*, 18 aturan) ditambah sinyal pendamping *Naive Bayes* dari korpus SMS Indonesia nyata (`1.143` pesan). Ini juga bahan penelitian jurnal (RQ1: akurasi detektor; RQ2: *usability* SUS lintas kelompok), sehingga **akurasi, keterbacaan hasil untuk literasi rendah/semua usia, dan privasi data** lebih penting daripada fitur tambahan.

## 2. Stack dan Batasan

- Runtime aktif: **PHP 8.5.12 NTS x64** (`C:\Program Files\PHP\current\php.exe`, bebas CVE Windows PHP 8.2) + MariaDB/MySQL (XAMPP port 3306).
- Frontend: HTML5 semantik, **CSS native** (arsitektur token 3 lapis di `tokens.css` → dikompilasi lewat `php build_css.php` ke `public/assets/css/app.min.css` < 25 KB; mendukung **Light Mode & Dark Mode** + deteksi tema perangkat real-time; tanpa Bootstrap/Tailwind/CDN), **JavaScript vanilla** (`theme-init.js` dan `check-form.js`; tanpa jQuery atau framework JS).
- Aset: font memakai system font stack, ikon memakai **SVG inline** (`app/helpers/icons.php`). Tidak ada aset atau emoji yang dimuat dari CDN/pihak ketiga.
- Backend: PHP 8.x native, pola MVC ringan buatan sendiri. **Tanpa framework dan tanpa Composer**.
- Database: MySQL/MariaDB/TiDB via **PDO**.
- **Jangan** menambah dependency, build tool eksternal, atau library besar tanpa persetujuan eksplisit.
- Setiap kali mengubah file sumber CSS di `public/assets/css/{tokens,base,layout,components,utilities,admin}.css`, **wajib** jalankan `php build_css.php` agar `public/assets/css/app.min.css` diperbarui.

## 3. Struktur Folder

```
scamgak/
├── public/              # document root: index.php (front controller + passthrough cli-server), assets/
│   ├── index.php
│   └── assets/{css,js,img}
├── app/
│   ├── bootstrap.php    # autoloader, env, sesi (storage/sessions), header keamanan & CSP ketat
│   ├── controllers/     # Home, Check, Survey, Page, Auth, Account, Admin*
│   ├── models/          # RedFlag (atomic cache), Check, DatasetSample, SusResponse, User, Admin, LoginThrottle
│   ├── views/           # layout, home, result, guide, about, survey, auth/*, account/*, admin/*, partials/*
│   ├── core/            # Router, View, Controller (dasar), Database
│   └── helpers/         # Scoring, NaiveBayes (atomic cache), Metrics, Auth; sanitize, mask, csrf, flash, pagination, ui, icons, env
├── config/              # app.php, database.php, rules.php (18 aturan red flag yang sudah dibekukan)
├── database/            # schema.sql, migrate.php, seed.php, seed_rules.php, create_admin.php, import_dataset.php
├── design-system/       # design-system/scam-gak/MASTER.md (dokumentasi sistem desain Zinc/Slate + Semantic)
├── docs/                # PRD.md, design.md, dataset-guidelines.md, HANDOVER.md
├── storage/             # sessions/, rules.cache.php, nb.cache.php, php-error.log (jangan di-deploy ke publik)
├── tests/               # audit_dataset.php, analyze_sus.php, compare.php, evaluate.php, unit/, e2e/
├── build_css.php        # kompilator & minifier CSS native ke public/assets/css/app.min.css
├── CLAUDE.md            # konteks cepat untuk perpindahan antar-model AI (Claude / lainnya)
├── agent.md
└── README.md
```

## 4. Perintah Umum

- Jalankan lokal (PHP 8.5.12): `php -S localhost:8000 -t public public/index.php`
- Kompilasi CSS setelah edit: `php build_css.php`
- Impor & seed database: `php database/migrate.php` lalu `php database/seed.php`
- Suite pengujian otomatis lengkap:
  - `php tests/test_runtime_integrity.php` (6 pemeriksaan integritas runtime & 109 file PHP)
  - `php tests/unit/run_unit_tests.php` (16 unit test murni & property testing `mask_text`)
  - `php tests/test_milestone4_ui_a11y.php` (42 pemeriksaan UI, aksesibilitas WCAG AA/AAA, touch target 48px, dark/light mode)
  - `php tests/test_challenger_m4_m5_adversarial.php` (75 pemeriksaan adversarial, ReDoS, XSS, OTP suppression)
  - `php tests/e2e/runner.php` (136 pemeriksaan E2E lintas 4 tier)
- Skrip riset & jurnal:
  - `php tests/audit_dataset.php` (audit PII, duplikat dev/test, evaluasi 5-fold dev & one-shot test + 95% CI Wilson/Bootstrap + kurva Precision-Recall)
  - `php tests/analyze_sus.php` (atau `--demo`; analisis SUS per kelompok, Cronbach's alpha, one-sample t-test vs 68, Kruskal-Wallis H-test)
  - `php tests/compare.php tests/dataset.real_indo_sms.dev.csv --test=tests/dataset.real_indo_sms.test.csv`

## 5. Aturan Kode

- Ikuti PSR-12 untuk gaya PHP; indentasi 4 spasi.
- Satu tanggung jawab per file/kelas. Logika skor berada di `app/helpers/Scoring.php` (aturan red flag di `config/rules.php`), **bukan** di view.
- View hanya menampilkan data; tanpa query database di view.
- Gunakan `declare(strict_types=1);` pada file PHP baru.
- Nama tabel/kolom: `snake_case`. Kelas: `PascalCase`. Fungsi/variabel: `camelCase` atau `snake_case` konsisten.
- Fungsi pendek dan bernama jelas; hindari duplikasi.
- Tambahkan komentar hanya untuk "mengapa", bukan "apa".

## 6. Keamanan (Wajib, Tidak Boleh Dilanggar)

- **Selalu** pakai prepared statements PDO. Dilarang menyambung variabel ke string SQL.
- Escape semua output ke HTML (`htmlspecialchars($v, ENT_QUOTES, 'UTF-8')`).
- Lindungi semua form POST dengan token CSRF.
- Validasi dan batasi panjang input (mis. maksimal 2.000 karakter untuk teks cek).
- Hash password admin dengan `password_hash()` / `password_verify()`.
- Rahasia (kredensial DB) hanya dari `.env`; jangan di-commit. Pastikan `.env` ada di `.gitignore`.
- Sesi admin: `session_regenerate_id(true)` saat login, cookie `HttpOnly` dan `SameSite`.
- Jangan pernah mengeksekusi, mengunduh, atau membuka tautan yang dimasukkan pengguna. Tautan hanya dianalisis sebagai teks.

### Autentikasi dan panel (wajib diikuti)

- Semua controller admin **harus** meng-extend `AdminBaseController` (konstruktornya memaksa DB aktif dan admin login). Jangan membuat halaman admin tanpa itu.
- Controller customer yang butuh login memanggil `Auth::requireUser()` di konstruktor.
- Setiap aksi POST memanggil `guardPost()` (CSRF). Tidak ada aksi mengubah data lewat GET.
- Akses data milik pengguna **selalu** lewat metode berfilter pemilik (mis. `Check::findForUser($id, $userId)`), tidak pernah `find($id)` saja.
- Login/daftar wajib melewati `LoginThrottle`. Simpan hanya hash (HMAC) IP dan identitas, jangan nilai mentah.
- Database bisa lokal atau **online (TLS)**: konfigurasi hanya lewat `.env` (`DB_*`, `DB_SSL*`). Jangan hardcode host/kredensial, jangan mematikan `DB_SSL_VERIFY`, dan jangan menulis SQL yang bergantung pada fitur khusus MariaDB/MySQL saja (skema harus tetap jalan di TiDB).
- Skema tidak membuat database dan setiap tabel menulis collation `utf8mb4_unicode_ci` secara eksplisit. Pertahankan ini pada tabel baru.
- Kata sandi: `password_hash`/`password_verify`, tidak pernah dicatat atau ditampilkan. Admin tidak dibuat lewat web, hanya `php database/create_admin.php`.
- Setelah login/ganti sandi/keluar, ID sesi di-regenerate (`Auth::login`/`Auth::logout`).
- Pola regex dari admin harus lolos `RedFlag::validate()` sebelum disimpan.
- Output tabel/daftar selalu di-escape (`e()`, `excerpt()`, `level_badge()`); tanpa atribut `style` dan tanpa `<script>` inline (CSP).

## 7. Privasi Data

- Masker nomor telepon, rekening, email, dan identitas sebelum disimpan (`app/helpers/mask.php`).
- Jangan menyimpan pesan mentah kecuali pengguna memberi persetujuan untuk penelitian.
- Jangan mencatat IP atau data pribadi yang tidak diperlukan. Gunakan `session_hash` anonim.
- Jangan menaruh data pengguna nyata di repo, seed, atau log.

## 8. Aturan Perilaku Produk

- Label level: **"Belum ditemukan tanda scam"** / **"Waspada"** / **"Kemungkinan scam"**. Jangan pernah memakai label "Aman" atau menjanjikan kepastian.
- Nama produk pada teks tampilan selalu ditulis **"Scam Gak?"**; identifier teknis (folder, database, domain) memakai `scamgak`.
- Nada bahasa: santai tapi hormat dan **tidak menghakimi** pengguna (lihat `docs/design.md` bagian Brand dan Nada Suara).
- Setiap hasil harus menampilkan alasan (red flag yang cocok) dan langkah saran.
- Disclaimer ("tidak ada pemeriksaan yang 100% akurat") wajib tampil di halaman hasil.
- Ikuti `docs/design.md`: teks dasar ≥ 18px, hasil tidak bergantung warna saja, bahasa awam.
- Jangan menampilkan daftar aturan red flag lengkap/pola regex kepada publik.

## 9. Alur Kerja

1. Baca PRD dan `design.md` yang relevan sebelum mengerjakan tugas.
2. Kerjakan perubahan kecil dan fokus; satu tujuan per commit.
3. Pesan commit mengikuti format: `tipe: ringkasan singkat` (mis. `feat: tambah skor red flag OTP`, `fix: escape output hasil`).
4. Gunakan branch fitur: `feat/<nama>`, `fix/<nama>`. Jangan langsung ke `main`.
5. Sebelum selesai, jalankan cek sintaks dan uji manual halaman yang terpengaruh.

## 10. Definition of Done

- Fitur berjalan sesuai PRD (rujuk ID FR/NFR).
- Lolos `php -l` dan tidak ada warning/notice PHP.
- Input di-validasi, output di-escape, query memakai PDO prepared statements.
- Tampilan dicek di lebar layar HP (≈ 375px) dan desktop.
- Dokumentasi diperbarui bila struktur atau perintah berubah.

## 11. Yang Tidak Boleh Dilakukan Agent

- Mengubah struktur folder, skema database, atau dependency tanpa persetujuan.
- Menghapus atau menimpa `docs/`, `database/seed.sql`, atau dataset tanpa konfirmasi.
- Menambahkan pelacakan pengguna, analitik pihak ketiga, atau iklan.
- Melakukan klaim akurasi/efektivitas yang tidak didukung hasil evaluasi.
- Membuat data dummy yang menyerupai data pribadi nyata.
- Membaca, memakai, atau menyetel aturan/ambang berdasarkan berkas `*.test.csv`. Data uji dikunci untuk evaluasi akhir (lihat `docs/dataset-guidelines.md`).
- Menyajikan hasil pada `tests/dataset.sample.csv` sebagai temuan; itu data sintetis untuk menguji skrip.

## 12. Kalau Ragu

Tanyakan ke tim sebelum melakukan perubahan besar. Jika tugas bertentangan dengan PRD atau aturan keamanan/privasi di atas, hentikan dan laporkan konfliknya.
