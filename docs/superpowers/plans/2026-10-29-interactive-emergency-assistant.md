# Asisten Panduan Darurat & Konsultasi Modus (Decision-Tree Bot) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Membangun asisten panduan darurat dan konsultasi modus penipuan berbasis pohon keputusan (*decision tree*) 100% native pada rute `/asisten` yang ramah aksesibilitas, deterministik, instan ($< 5\text{ ms}$), dan mendukung *progressive enhancement* (No-JS fallback).

**Architecture:** Pohon keputusan didefinisikan secara deklaratif di `config/assistant_tree.php`. Pengontrol `app/controllers/assistant.php` melayani permintaan HTML dan respons JSON untuk navigasi antar-node. Tampilan `app/views/assistant.php` menyajikan antarmuka percakapan ramah pembaca layar (`role="log"`, `aria-live="polite"`), didukung skrip Vanilla JS `public/assets/js/assistant.js` untuk interaksi mulus di peramban dan form POST native untuk peramban tanpa JavaScript.

**Tech Stack:** Native PHP 8.5.12 (tanpa Composer/framework), Vanilla CSS dengan variabel token (`tokens.css`, `components.css`), Vanilla JavaScript (ES2022 murni tanpa framework/bundler).

**Spec:** [`docs/superpowers/specs/2026-10-29-interactive-emergency-assistant-design.md`](../specs/2026-10-29-interactive-emergency-assistant-design.md)

## Global Constraints

- 100% Native: Tanpa Composer, tanpa framework backend/frontend, tanpa CDN eksternal.
- Strict Content-Security-Policy: Dilarang menggunakan inline CSS (`style=`), inline JS (`onclick=`), atau tag `<script>` di dalam template view.
- Aturan Risiko Terendah: Wajib menggunakan diksi "Belum ditemukan tanda scam", dilarang keras memakai kata "Aman" atau menjanjikan uang korban pasti kembali 100%.
- Anggaran CSS: Ukuran berkas `public/assets/css/app.min.css` wajib strictly berada di antara 15.000 dan 25.000 byte.
- Target Sentuh Aksesibilitas: Seluruh elemen interaktif (tombol opsi, tautan hotline) wajib memiliki target sentuh minimal 48px (`min-height: var(--tap)`).
- Tingkat Kelulusan Uji: Seluruh test suite yang ada (Unit, IMK, No-JS, E2E, Challenger, Runtime Integrity) wajib tetap 100% PASS tanpa regresi.

## Review Focus

1. **Node Tak Dikenal / Manipulasi Parameter:** Pengunjung mengirimkan `node_id` yang tidak terdaftar di konfigurasi (misal `?node=hacked_state` atau form post invalid). Perilaku yang diharapkan: Sistem dengan anggun mengembalikan state ke `root` tanpa error PHP atau crash.
2. **Navigasi Melompat Ilegal (*Invalid Transition*):** Pengguna No-JS mengirimkan form transisi langsung dari `root` ke sub-node level 3 tanpa melalui node perantara. Perilaku yang diharapkan: Transisi divalidasi oleh helper; jika tidak sah, diarahkan kembali ke node awal.
3. **Penyalahgunaan CSRF pada Transisi No-JS:** Pengiriman form `POST /asisten` tanpa token CSRF atau dengan token usang. Perilaku yang diharapkan: Sistem mencegat form dengan aman dan menampilkan pesan sesi kedaluwarsa atau merender ulang node root.
4. **Keterbacaan Pembaca Layar (*Screen Reader Accessibility*):** Ketika balon percakapan baru muncul secara dinamis via JavaScript, screen reader harus membacakannya secara otomatis tanpa merebut fokus pengguna secara kasar. Perilaku yang diharapkan: Kontainer menggunakan `role="log"` dan `aria-live="polite"`.
5. **Ukuran Layar Ponsel Sempit (320px):** Tombol opsi keputusan dan kartu kontak hotline bank tidak boleh meluap secara horizontal (*no horizontal overflow*). Perilaku yang diharapkan: Opsi tersusun vertikal secara responsif dengan pembungkus kata yang aman.

---

### Task 1: Konfigurasi & Engine Pohon Keputusan (Decision Tree)

**Files:**
- Create: `config/assistant_tree.php`
- Create: `app/helpers/assistant.php`
- Test: `tests/unit/test_assistant_tree.php`

**Interfaces:**
- Consumes: `app/helpers/security.php` (fungsi `e()`)
- Produces: 
  - `assistant_tree(): array`
  - `assistant_node(string $id): ?array`
  - `assistant_validate_transition(string $fromId, string $toId): bool`

- [ ] **Step 1: Tulis tes unit yang gagal (`tests/unit/test_assistant_tree.php`)**

```php
<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/helpers/assistant.php';

// Uji 1: Root node ada dan memiliki pesan bot serta opsi
$tree = assistant_tree();
assert(!empty($tree['root']), 'Root node harus ada');
assert(!empty($tree['root']['bot_messages']), 'Root node harus memiliki pesan pembuka');
assert(count($tree['root']['options']) >= 3, 'Root node harus memiliki minimal 3 opsi');

// Uji 2: Validasi integritas seluruh referensi opsi (tidak boleh ada broken next ID)
foreach ($tree as $nodeId => $node) {
    if (!empty($node['options'])) {
        foreach ($node['options'] as $opt) {
            assert(isset($tree[$opt['next']]), "Opsi '{$opt['label']}' pada node '{$nodeId}' mengarah ke node tidak valid: {$opt['next']}");
        }
    }
}

// Uji 3: Validasi transisi yang sah vs tidak sah
assert(assistant_validate_transition('root', 'trf_emergency') === true, 'Transisi dari root ke trf_emergency harus sah');
assert(assistant_validate_transition('root', 'non_existent_node') === false, 'Transisi ke node fiktif harus gagal');
assert(assistant_validate_transition('root', 'bank_bca') === false, 'Lompatan langsung ke sub-node harus ditolak jika bukan opsi langsung');

// Uji 4: Node darurat keuangan memuat kontak hotline bank resmi
$trfNode = assistant_node('trf_emergency');
assert($trfNode !== null, 'Node trf_emergency harus ditemukan');
assert(!empty($trfNode['options']), 'Node trf_emergency harus memiliki opsi pilihan bank');

echo "PASS test_assistant_tree\n";
```

- [ ] **Step 2: Jalankan tes untuk memverifikasi kegagalan awal**

Jalankan: `php tests/unit/test_assistant_tree.php`  
Ekspektasi: Gagal karena `app/helpers/assistant.php` belum dibuat.

- [ ] **Step 3: Implementasikan `config/assistant_tree.php`**

Definisikan pohon percakapan lengkap:
- `root`: Sapaan awal & 4 cabang opsi (Transfer uang, Pasang APK, Terlanjur beri OTP, Konsultasi modus).
- `trf_emergency`: Pilihan bank tujuan (BCA, Mandiri, BRI, BNI, BSI, Bank Lain).
- `trf_bank_bca`, `trf_bank_mandiri`, `trf_bank_bri`, `trf_bank_bni`, `trf_bank_bsi`, `trf_bank_other`: Instruksi *call center* resmi, laporan IASC OJK 157, CekRekening.id.
- `apk_emergency`: 3 langkah darurat (Mode Pesawat $\to$ Hapus aplikasi $\to$ Amankan m-banking).
- `otp_emergency`: Langkah pengamanan akun (Ganti sandi $\to$ Putus sesi $\to$ CS resmi).
- `modus_menu`: Daftar modus (Undian, Kurir paket, Like video, Polisi/aparat, Salah transfer).
- `modus_*`: Penjelasan spesifik per modus beserta tindakan pencegahan.

- [ ] **Step 4: Implementasikan `app/helpers/assistant.php`**

Fungsi:
- `assistant_tree(): array`: Mengembalikan array konfigurasi yang di-cache di memori static.
- `assistant_node(string $id): ?array`: Mengembalikan data node berdasarkan ID atau null bila tidak ada.
- `assistant_validate_transition(string $fromId, string $toId): bool`: Memeriksa apakah `toId` ada dalam daftar `options` milik `fromId`.
- `assistant_resolve_node(string $requestedId): array`: Mengembalikan node yang diminta atau fallback ke `root` jika tidak ditemukan.

- [ ] **Step 5: Jalankan tes unit untuk memastikan lulus**

Jalankan: `php tests/unit/test_assistant_tree.php`  
Ekspektasi: `PASS test_assistant_tree` dengan 0 error.

---

### Task 2: Controller & Integrasi Rute (`/asisten`)

**Files:**
- Create: `app/controllers/assistant.php`
- Modify: `public/index.php` (tambahkan rute `GET /asisten` dan `POST /asisten`)
- Test: `tests/test_assistant_controller.php`

**Interfaces:**
- Consumes: `app/helpers/assistant.php`, `app/helpers/security.php`
- Produces: Endpoint HTTP `GET /asisten` dan `POST /asisten`

- [ ] **Step 1: Tulis tes controller (`tests/test_assistant_controller.php`)**

```php
<?php
declare(strict_types=1);

// Uji 1: GET /asisten menghasilkan HTTP 200 dengan judul Asisten
// Uji 2: GET /asisten?node=apk_emergency merender konten darurat APK
// Uji 3: GET /asisten?node=invalid_id kembali ke root secara anggun
// Uji 4: GET /asisten?format=json mengembalikan header application/json dengan payload node
// Uji 5: POST /asisten dengan CSRF valid dan node_id valid mengembalikan redirect/respons sukses
// Uji 6: POST /asisten dengan CSRF rusak ditolak (HTTP 403 / redirect error)
```

- [ ] **Step 2: Jalankan tes untuk memverifikasi kegagalan awal**

Jalankan: `php tests/test_assistant_controller.php`  
Ekspektasi: Gagal karena rute `/asisten` belum terdaftar di `public/index.php`.

- [ ] **Step 3: Tambahkan rute di `public/index.php`**

Daftarkan rute di `public/index.php`:
- `GET /asisten` $\to$ panggil handler `assistant_index()`.
- `POST /asisten` $\to$ panggil handler `assistant_submit()`.

- [ ] **Step 4: Implementasikan `app/controllers/assistant.php`**

- `assistant_index()`:
  - Ambil parameter `$_GET['node']` (default `'root'`).
  - Ambil riwayat percakapan dari session `$_SESSION['assistant_history']` (jika mode No-JS).
  - Jika permintaan meminta JSON (`$_GET['format'] === 'json'` atau header `Accept: application/json`):
    - Kirim JSON response: `['success' => true, 'node' => $nodeData]`.
  - Jika permintaan browser biasa:
    - Render view `app/views/assistant.php` dengan layout utama.
- `assistant_submit()`:
  - Validasi CSRF token (`verify_csrf()`).
  - Tangani tombol reset: jika `$_POST['action'] === 'reset'`, bersihkan session history dan redirect ke `/asisten`.
  - Validasi transisi node dari `$_POST['current_node']` ke `$_POST['next_node']`.
  - Simpan riwayat interaksi di session No-JS.
  - Redirect 303 PRG ke `/asisten?node=...`.

- [ ] **Step 5: Jalankan tes controller untuk memastikan lulus**

Jalankan: `php tests/test_assistant_controller.php`  
Ekspektasi: PASS seluruh uji controller.

---

### Task 3: Tampilan Antarmuka Semantik (`app/views/assistant.php`) & Tautan Masuk

**Files:**
- Create: `app/views/assistant.php`
- Modify: `app/views/home.php` (tambahkan kartu panduan darurat interaktif)
- Modify: `app/views/result.php` (tambahkan tombol navigasi asisten di kartu hasil)
- Modify: `app/views/guide.php` (tambahkan chip navigasi ke `/asisten`)
- Test: `tests/test_assistant_view.php`

**Interfaces:**
- Consumes: `$node`, `$history`, `$appName`, icon helper
- Produces: HTML semantik bebas inline style/script

- [ ] **Step 1: Tulis tes view semantik (`tests/test_assistant_view.php`)**

Verifikasi:
- Tag `<section aria-labelledby="page-title">` dan `<h1 id="page-title">Asisten Panduan Darurat</h1>`.
- Area obrolan `<div class="chat-thread" role="log" aria-live="polite">`.
- Kehadiran form No-JS `<form method="post" action="/asisten">` dengan token CSRF.
- Tombol reset/mulai ulang percakapan.
- Bebas 100% dari inline `style=`, `<script>`, dan `on*=` (Strict CSP).

- [ ] **Step 2: Jalankan tes untuk memverifikasi kegagalan**

Jalankan: `php tests/test_assistant_view.php`  
Ekspektasi: Gagal karena `app/views/assistant.php` belum ada.

- [ ] **Step 3: Implementasikan `app/views/assistant.php`**

Struktur template:
- Header asisten dengan ikon perisai dan pengingat privasi.
- Kontainer percakapan:
  - Balon pesan bot (`.chat-bubble .chat-bubble--bot`).
  - Balon pesan riwayat pengguna (`.chat-bubble .chat-bubble--user`).
  - Kartu tindakan nyata bila node memiliki aksi (`.chat-action-card`, seperti tombol `tel:1500888` untuk hubungi BCA).
  - Formulir No-JS dengan tombol-tombol pilihan (`.chat-option-btn`).
  - Tombol Mulai Ulang / Reset (`.btn--secondary`).
- Data atribut JSON (`data-node-id="..."`, `data-chat-app`) untuk hidrasi Vanilla JS.

- [ ] **Step 4: Integrasikan tautan masuk pada Beranda, Hasil, dan Panduan**

- Di `app/views/home.php`: Tambahkan tombol/tautan sekunder di kartu darurat korban (`.victim-callout`): *"Atau butuh panduan bertahap? Tanya Asisten Darurat"*.
- Di `app/views/result.php`: Pada kartu darurat APK dan kartu tingkat risiko Sedang/Tinggi, tambahkan tautan bantuan asisten.
- Di `app/views/guide.php`: Tambahkan chip navigasi di atas: `<a href="/asisten" class="chip"><?= icon('message', 15) ?> Asisten Interaktif</a>`.

- [ ] **Step 5: Jalankan tes view semantik**

Jalankan: `php tests/test_assistant_view.php`  
Ekspektasi: PASS 100%.

---

### Task 4: Logika Interaktivitas Klien (`public/assets/js/assistant.js`)

**Files:**
- Create: `public/assets/js/assistant.js`
- Modify: `app/views/layout.php` (muat `assistant.js` secara kondisional jika pada rute `/asisten`)
- Test: Lint via `node .agents/skills/taste-skill/scripts/lint.mjs public/assets/js/assistant.js`

**Interfaces:**
- Consumes: Data attribute `[data-chat-app]`, endpoint `/asisten?format=json&node=...`
- Produces: Interaktivitas dinamis mulus tanpa *page reload*

- [ ] **Step 1: Implementasikan `public/assets/js/assistant.js`**

Fitur skrip:
- Mendeteksi keberadaan elemen container `[data-chat-app]`.
- Mencegah *default submit* form tombol opsi saat JS aktif (`e.preventDefault()`).
- Menambahkan balon pilihan pengguna ke thread chat seketika.
- Menampilkan indikator pengetikan halus singkat ($< 200\text{ ms}$) untuk kenyamanan persepsi manusia.
- Mengambil data node berikutnya via `fetch('/asisten?format=json&node=' + nextNodeId)`.
- Merender pesan balasan bot, kartu aksi (bila ada), dan tombol-tombol opsi baru.
- Memindahkan fokus keyboard secara wajar ke tombol opsi pertama untuk aksesibilitas.
- Menggulung tampilan obrolan secara mulus ke pesan terbaru (`scrollIntoView({ behavior: 'smooth' })`).
- Menangani tombol Reset untuk mengembalikan state ke root.

- [ ] **Step 2: Muat skrip pada tata letak view**

Di `app/views/layout.php`, tambahkan pemuatan skrip deferred hanya saat berada di rute asisten:
```php
<?php if (str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/asisten')): ?>
    <script src="/assets/js/assistant.js" defer></script>
<?php endif; ?>
```

- [ ] **Step 3: Uji lint kualitas JS dengan Taste-Skill**

Jalankan: `node .agents/skills/taste-skill/scripts/lint.mjs public/assets/js/assistant.js`  
Ekspektasi: `0 FAIL, 0 WARN`.

---

### Task 5: Penataan Gaya Komponen CSS & Kompilasi Ukuran

**Files:**
- Modify: `public/assets/css/components.css`
- Modify: `database/build_css.php` (rebuild `public/assets/css/app.min.css`)
- Test: `php build_css.php` & verifikasi ukuran $< 25\text{ KB}$

**Interfaces:**
- Consumes: Design tokens di `tokens.css` (`--color-surface`, `--color-card`, `--tap`, `--radius-lg`, dll.)
- Produces: Kelas antarmuka obrolan `.chat-thread`, `.chat-bubble`, `.chat-options`, `.chat-action-card`

- [ ] **Step 1: Tambahkan gaya CSS di `public/assets/css/components.css`**

Tulis kelas CSS modern-minimalis tanpa dekorasi berlebih:
- `.chat-thread`: Tampilan kolom fleksibel dengan jeda antar-balon (`gap: var(--space-3)`).
- `.chat-bubble`: Balon percakapan dengan `padding: var(--space-3) var(--space-4)`, `border-radius: var(--radius-lg)`.
- `.chat-bubble--bot`: `background: var(--color-surface); border: 1px solid var(--color-border); align-self: flex-start; max-width: 90%;`.
- `.chat-bubble--user`: `background: var(--color-primary-soft); color: var(--color-primary); border: 1px solid var(--color-border); align-self: flex-end; max-width: 85%; font-weight: 500;`.
- `.chat-options`: Grid / flex-wrap daftar tombol aksi pilihan dengan `min-height: var(--tap)` untuk memenuhi target sentuh 48px.
- `.chat-action-card`: Kartu sorotan tindakan darurat (tombol panggilan telepon bank, link OJK).

- [ ] **Step 2: Kompilasi CSS dengan `php build_css.php`**

Jalankan: `php build_css.php`  
Ekspektasi: Berkas `app.min.css` terkompilasi sukses dengan ukuran antara 15.000 dan 25.000 byte.

- [ ] **Step 3: Uji kepatuhan Impeccable & Taste-Skill pada berkas CSS**

Jalankan:
- `& ".agents\skills\impeccable\scripts\impeccable.cmd" detect --json public/assets/css/`
- `node .agents/skills/taste-skill/scripts/lint.mjs public/assets/css/*.css`
Ekspektasi: 0 temuan / 0 FAIL.

---

### Task 6: Audit Komprehensif & Verifikasi Menyeluruh

**Files:**
- Modify: `tests/test_all_pages_imk.php` (tambahkan rute `/asisten` ke pengujian kecepatan dan semantik)
- Modify: `tests/test_nojs_fallback.php` (tambahkan pengujian navigasi pohon keputusan tanpa JavaScript)
- Run: Seluruh 9 pengujian integrasi

- [ ] **Step 1: Tambahkan rute `/asisten` pada `tests/test_all_pages_imk.php`**

Tambahkan `/asisten` ke daftar rute publik yang diaudit:
- Status HTTP 200.
- Waktu render $< 35\text{ ms}$.
- 100% bebas inline style/script.
- Kehadiran elemen kunci (judul asisten, chat thread, tombol opsi).

- [ ] **Step 2: Tambahkan pengujian No-JS asisten pada `tests/test_nojs_fallback.php`**

Uji transisi form POST native:
1. `GET /asisten` $\to$ verifikasi form opsi.
2. `POST /asisten` dengan `current_node=root` dan `next_node=trf_emergency` $\to$ verifikasi redirect 303 ke `/asisten?node=trf_emergency`.
3. `GET /asisten?node=trf_emergency` $\to$ verifikasi opsi bank tampil utuh.

- [ ] **Step 3: Jalankan uji Impeccable pada rute live `/asisten`**

Jalankan:
- `& ".agents\skills\impeccable\scripts\impeccable.cmd" detect --json http://localhost:8000/asisten`
- `& ".agents\skills\impeccable\scripts\impeccable.cmd" detect --json --viewport 390x844 http://localhost:8000/asisten`
Ekspektasi: 0 temuan.

- [ ] **Step 4: Jalankan seluruh rangkaian test suite repositori**

Jalankan:
1. `php tests/test_milestone4_ui_a11y.php`
2. `php tests/test_all_pages_imk.php`
3. `php tests/unit/run_unit_tests.php`
4. `php tests/test_skills_integration.php`
5. `php tests/test_admin_stealth_gatekeeper.php`
6. `php tests/test_nojs_fallback.php`
7. `php tests/test_challenger_m4_m5_adversarial.php`
8. `php tests/test_runtime_integrity.php`
9. `php tests/e2e/runner.php`
Ekspektasi: 100% PASS across all suites.
