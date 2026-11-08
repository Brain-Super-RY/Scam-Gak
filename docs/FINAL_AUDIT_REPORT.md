# Laporan Audit QA End-to-End, Perbaikan Bug & Verifikasi Kepatuhan — Scam Gak?

**Tanggal Audit:** 25 Oktober 2026  
**Metode:** Multi-Agent QA & Adversarial Verification (`teamwork_preview`)  
**Status Akhir:** **LULUS PENUH (`100% PASS`)**

---

## 1. Ringkasan Eksekutif

Aplikasi web **Scam Gak?** telah menjalani pemeriksaan menyeluruh dari sisi **Fungsionalitas (`FR-01` s.d. `FR-16`)**, **Kebutuhan Non-Fungsional (`NFR-01` s.d. `NFR-08`)**, **Keamanan & Privasi (`agent.md`)**, **Desain Inklusif & Lintas Perangkat (`docs/design.md` & `ui-ux-pro-max`)**, serta **Akurasi Detektor Hibrida (Rule-Based + Naive Bayes)** pada dataset SMS nyata Indonesia.

| Kategori Verifikasi | Cakupan & Alat Uji | Hasil |
| :--- | :--- | :--- |
| **Sintaks PHP (`php -l`)** | Seluruh **106 berkas PHP** (`app/`, `config/`, `database/`, `public/`, `tests/`) | **106 / 106 LULUS (`0 error`)** |
| **Integritas Runtime & Skema DB** | `php tests/test_runtime_integrity.php` (migrasi 9 tabel, seed 18 aturan, CSP, log galat) | **6 / 6 LULUS (`0 warning`)** |
| **Pengujian E2E 4-Tingkat** | `php tests/e2e/runner.php --require-db` (Tier 1 Fitur, Tier 2 Batas/Keamanan, Tier 3 Lintas Fitur, Tier 4 SMS Nyata) | **136 / 136 LULUS (`100%`, `0 skipped`)** |
| **Akurasi Detektor (`dev.csv`)** | `php tests/evaluate.php tests/dataset.real_indo_sms.dev.csv` (`800` sampel SMS nyata) | **F1 = `0,918`**, Accuracy **`95,5%`**, Precision **`98,1%`**, Recall **`86,3%`** |
| **Validasi Silang 5-Fold (`compare.php`)** | `php tests/compare.php tests/dataset.real_indo_sms.dev.csv --k=5` | Rule **F1 = `0,918`**, Naive Bayes **F1 = `0,943`**, Hybrid **F1 = `0,941`** |
| **Kepatuhan Kontras & Target Sentuh** | `php tests/test_tokens_contrast.php` & audit CSS (`app.min.css`) | **WCAG AA/AAA LULUS**, seluruh target sentuh **`≥ 48px`** |

---

## 2. Daftar Bug & Celah *Edge-Case* yang Ditemukan dan Diperbaiki

Selama audit *adversarial*, tim menemukan dan langsung memperbaiki **8 celah *edge-case*** berikut:

1. **Pencegahan Bypass *CSV Formula Injection* Berawalan Spasi/Baris Baru (`app/helpers/sanitize.php`)**:
   - *Masalah*: Fungsi `csv_safe()` sebelumnya hanya memeriksa karakter pertama (`$str[0]`), sehingga rumus berbahaya yang diawali spasi atau baris baru (`" =1+1"` atau `"\n=1+1"`) dapat lolos.
   - *Perbaikan*: Memeriksa karakter pertama baik pada `$str[0]` maupun setelah `ltrim($str, " \t\r\n\0\x0B")` terhadap `['=', '+', '-', '@', "\t", "\r", "\n"]` dan menambahkan kutip tunggal (`'`).
2. **Validasi Tipe Input & Dukungan Catatan Umpan Balik (`app/controllers/CheckController.php`)**:
   - *Masalah*: Mengirim parameter `message` berupa array (`message[]=...`) dapat memicu peringatan konversi *Array to string*, dan kolom catatan opsional pada `/umpan-balik` belum diteruskan ke `Check::saveFeedback()`.
   - *Perbaikan*: Memastikan `is_string($rawMessage)` sebelum pemrosesan dan meneruskan catatan umpan balik pengguna secara aman.
3. **Pendaftaran Rute & Fitur Ekspor CSV Riwayat Pemeriksaan (`public/index.php`, `app/controllers/AdminCheckController.php`, `app/views/admin/checks/index.php`, `app/models/Check.php`)**:
   - *Masalah*: Metode `AdminCheckController::export()` membutuhkan pendaftaran rute `GET /admin/cek/ekspor` di `public/index.php` serta tombol ekspor di antarmuka admin.
   - *Perbaikan*: Mendaftarkan rute `/admin/cek/ekspor`, menyediakan streaming generator hemat memori `Check::eachFiltered()`, dan menambahkan tombol **Ekspor CSV** pada halaman `/admin/cek`.
4. **Pengamanan `session_regenerate_id()` & Direktori Sesi Lokal (`app/bootstrap.php`, `app/helpers/Auth.php`)**:
   - *Masalah*: Pada lingkungan Windows/CLI atau ketika berkas sesi rusak, `session_start()` dan `session_regenerate_id()` dapat memicu *PHP Warning* di log.
   - *Perbaikan*: Mengarahkan penyimpanan sesi ke `storage/sessions` dengan konfigurasi GC eksplisit, memvalidasi format ID sesi, serta memeriksa `session_status() === PHP_SESSION_ACTIVE && !headers_sent()` sebelum memanggil `session_regenerate_id(true)`.
5. **Migrasi & Seeding Database PDO Ketat (`database/migrate.php`, `database/seed.php`)**:
   - *Masalah*: Skrip migrasi/seed perlu menjamin eksekusi DDL/DML murni yang idempoten pada MariaDB (`port 3306`) terhadap ke-9 tabel dan 18 aturan red flag.
   - *Perbaikan*: Memperkuat `database/migrate.php` dan `database/seed.php` dengan verifikasi langsung skema PDO dan kode keluar tegas (`exit(1)`) bila terjadi kegagalan.
6. **Standarisasi Area Sentuh Minimum `48px × 48px` (`public/assets/css/layout.css`, `public/assets/css/components.css`, `public/assets/css/admin.css`)**:
   - *Masalah*: Beberapa elemen interaktif sekunder (`.nav-list a`, `.theme-toggle`, `.chip`, `.link-button`, `.how-to summary`, `.filters a`, `.pagination a`, `.btn--small`, `.admin-side nav a`) sebelumnya berukuran `32px–44px`.
   - *Perbaikan*: Menetapkan `min-height: var(--tap)` (`48px`) pada seluruh elemen tersebut (termasuk pada media query layar sempit `≤ 540px`) dan membundel ulang `public/assets/css/app.min.css`.
7. **Kepatuhan Kontras Warna di Mode Terang, Mode Gelap & Mode Cetak (`public/assets/css/tokens.css`, `public/assets/css/utilities.css`)**:
   - *Masalah*: Memastikan seluruh teks, lencana status, dan hasil cetak (`@media print`) memiliki rasio kontras minimal WCAG AA (`≥ 4.5:1`) bahkan ketika dicetak dari *Dark Mode*.
   - *Perbaikan*: Menyesuaikan token warna dan mereset seluruh variabel ke palet terang saat `@media print`.
8. **Pembersihan Data Uji Otomatis pada Suite E2E (`tests/e2e/suites/Tier3CrossFeatureCombinationsTest.php`)**:
   - *Masalah*: Memastikan baris uji yang dibuat selama pengujian E2E tidak mengotori database.
   - *Perbaikan*: Menambahkan blok `finally` untuk membersihkan data uji setelah setiap skenario selesai.

---

## 3. Verifikasi Kepatuhan Spesifikasi (`FR` & `NFR`)

- **FR-01 s.d. FR-05 (Pemeriksaan Pesan, Skor Hibrida, Alasan & Anti-False-Positive OTP)**:
  - Input teks, nomor telepon, dan tautan diproses dalam `< 15 ms` (jauh di bawah batas `NFR-05 < 2 detik`).
  - Label tingkat risiko terendah konsisten menggunakan **"Belum ditemukan tanda scam"** (kata *"Aman"* tidak pernah digunakan di seluruh kode).
  - Pesan OTP resmi satu arah (Bank, E-Wallet, Operator) mendapat pengurangan konteks `-35 poin` melalui `Scoring::isLegitimateContext()` sehingga tidak memicu *false positive*.
- **FR-06 s.d. FR-08 (Umpan Balik, Kuesioner SUS & Panduan Korban)**:
  - Perhitungan skor SUS Brooke (1996) rentang `0–100` akurat dan terintegrasi dengan analitik per kelompok responden di `/admin/survei`.
- **FR-09 s.d. FR-12 (Akun Pelanggan Opsional & Privasi Data)**:
  - Pendaftaran dan masuk tanpa email, penyamaran otomatis nomor/rekening/email/NIK (`mask_pii()`), isolasi kepemilikan riwayat (`Check::findForUser()`), dan penghapusan akun beserta riwayat (`ON DELETE CASCADE`) berfungsi 100%.
- **FR-13 s.d. FR-16 (Panel Admin, Validasi ReDoS Regex, Penguji Aturan & Ekspor CSV)**:
  - Pola regex baru diuji terhadap beban `6.800 karakter` di `RedFlag::validate()` untuk menolak pola yang rentan *catastrophic backtracking (ReDoS)*.
- **NFR-01 s.d. NFR-08 (Responsivitas Lintas Perangkat, Tema Gelap/Terang Otomatis & CSP Ketat)**:
  - Tombol `[data-theme-toggle]`, skrip anti-FOUC `theme-init.js`, dan pendeteksi perubahan tema perangkat langsung (`matchMedia('(prefers-color-scheme: dark)')`) berfungsi di seluruh halaman publik maupun admin dengan **0 inline style** dan **0 inline script**.
