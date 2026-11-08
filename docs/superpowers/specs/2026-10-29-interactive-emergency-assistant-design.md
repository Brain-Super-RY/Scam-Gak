# Desain Teknis: Asisten Panduan Darurat & Konsultasi Modus Interaktif (Decision-Tree Bot)

**Dokumen:** Spesifikasi Desain Fitur Asisten Interaktif  
**Tanggal:** 2026-10-29  
**Status:** Usulan (Menunggu Persetujuan)  
**Tautan Rute:** `/asisten`

---

## 1. Latar Belakang & Tujuan (Intent & The Why)

Ketika seseorang menjadi korban atau hampir menjadi korban penipuan digital (scam), mereka berada dalam kondisi psikologis yang rentan: panik, bingung, malu, atau terburu-buru. Membaca teks dokumentasi statis yang panjang sering kali terasa melelahkan dan sulit dicerna saat darurat.

Fitur **Asisten Interaktif (*Decision-Tree Bot*)** dirancang untuk mendampingi pengguna melalui antarmuka percakapan terpandu (*guided triage*). Asisten menanyakan situasi spesifik korban secara bertahap dan memberikan instruksi tindakan darurat yang presisi, tenang, serta langsung dapat dieksekusi detik itu juga (seperti nomor *hotline* pemblokiran bank, pelaporan IASC OJK 157, dan isolasi perangkat dari malware .APK).

---

## 2. Sasaran, Non-Sasaran & Anti-Sasaran

### Sasaran (Goals)
1. **Pohon Keputusan Deterministik (100% Bebas Halusinasi):** Seluruh logika percakapan bersumber dari berkas konfigurasi lokal (`config/assistant_tree.php`), menjamin kepatuhan regulasi (OJK, Komdigi, perbankan nasional) tanpa risiko jawaban ngawur.
2. **Antarmuka Percakapan Ramah Aksesibilitas (WCAG AA/AAA):**
   - Area percakapan menggunakan penanda semantik `role="log"` dan `aria-live="polite"` agar ramah pembaca layar (*screen reader*).
   - Seluruh opsi pilihan berbentuk tombol ramah sentuhan (*tap target* $\ge 48\text{px}$).
   - Balon pesan bot dan pengguna kontras tinggi sesuai tema (Light & Dark mode).
3. **Progressive Enhancement & No-JS Fallback:**
   - Dengan JavaScript aktif: Percakapan berjalan mulus di sisi klien tanpa *page reload*.
   - Tanpa JavaScript (No-JS): Form standar `POST /asisten` mengirimkan `node_id` pilihan dan merender status pohon keputusan berikutnya secara native.
4. **Kecepatan & Privasi Mutlak:**
   - Waktu respons $< 5\text{ ms}$, berjalan 100% lokal di server tanpa melempar data ke API pihak ketiga.
   - Tanpa penyimpanan log percakapan pribadi.
5. **Integrasi Jalur Cepat:** Tautan langsung menuju `/asisten` dari Beranda, Halaman Hasil (terutama saat skor risiko Tinggi/Sedang atau APK terdeteksi), dan Halaman Panduan.

### Non-Sasaran (Non-Goals)
- Bukan integrasi LLM Generatif (OpenAI/Anthropic/Gemini) yang membutuhkan kuota API berbayar, koneksi internet keluar, dan latensi multi-detik.
- Bukan *floating bubble widget* di pojok kanan bawah yang menutupi konten formulir di layar ponsel.
- Tidak menggantikan kotak periksa utama di beranda (halaman muka tetap fokus pada *1-click check*).

### Anti-Sasaran (Anti-Goals)
- Dilarang menjanjikan "Uang pasti kembali 100%" atau memakai kata "Aman".
- Dilarang meminta data rahasia pengguna (PIN ATM, kata sandi m-banking, nomor kartu kredit/debit lengkap).

---

## 3. Batasan Teknis (Constraints)

1. **100% Native:** Tanpa Composer, tanpa framework JS/CSS, tanpa dependensi eksternal.
2. **Strict Content-Security-Policy:** Zero inline CSS (`style=`), zero inline JS (`onclick=`), zero `<script>` di dalam view.
3. **Anggaran CSS:** Ukuran berkas `public/assets/css/app.min.css` wajib tetap berada di bawah 25.000 byte.
4. **Integritas Pengujian:** Seluruh rangkaian pengujian (Unit, IMK 129 uji, No-JS 25 uji, E2E 136 uji, Challenger 75 uji) wajib tetap 100% PASS.

---

## 4. Evaluasi Pendekatan (Approaches)

| Pendekatan | Deskripsi | Kelebihan | Kekurangan | Status |
|---|---|---|---|:---:|
| **1. Halaman Terdedikasi (`/asisten`)** | Halaman percakapan terfokus satu layar penuh yang diakses via tautan navigasi dan kartu darurat. | Ruang baca tenang & luas di HP, sangat mudah diakses teknologi disabilitas, integrasi No-JS bersih, bebas tumpang-tindih antarmuka. | Memerlukan navigasi rute dari beranda/hasil. | **DIPILIH OLEH PENGGUNA** |
| **2. Bottom-Sheet / Modal Drawer** | Asisten muncul sebagai panel geser dari bawah saat tombol darurat ditekan. | Tidak berpindah halaman dari halaman hasil. | Ruang baca sempit di layar HP $\le 360\text{px}$, pengelolaan fokus keyboard & No-JS rumit. | Dieliminasi |
| **3. Floating Chat Bubble** | Tombol bulat mengambang di pojok layar kanan bawah. | Pola konvensional SaaS komersial. | Menutupi tombol formulir periksa, mengganggu ergonomi HP, anti-pattern slop. | Dieliminasi |

---

## 5. Arsitektur Pohon Keputusan (Decision Tree Structure)

Pohon keputusan didefinisikan secara terstruktur di `config/assistant_tree.php`:

```mermaid
graph TD
    Root["Node: root (Halo! Apa yang sedang Anda alami?)"]
    Root -->|1. Sudah transfer uang| Trf["Node: trf_emergency (Darurat Transfer Rekening)"]
    Root -->|2. Pasang file .APK| Apk["Node: apk_emergency (Darurat Malware APK)"]
    Root -->|3. Terlanjur beri OTP/PIN| Otp["Node: otp_emergency (Darurat Pembajakan Akun)"]
    Root -->|4. Konsultasi modus| Modus["Node: modus_menu (Pilih Modus Penipuan)"]

    Trf --> BankSelect["Pilih Bank Tujuan: BCA / Mandiri / BRI / BNI / BSI / Lainnya"]
    BankSelect --> BankAction["Tindakan: Call Center Resmi + Lapor IASC OJK 157 + Simpan Mutasi"]

    Apk --> ApkSteps["Langkah: 1. Mode Pesawat -> 2. Hapus APK di Pengaturan -> 3. Hubungi Bank"]

    Otp --> OtpSteps["Langkah: 1. Ganti Password/PIN segera -> 2. Putus sesi perangkat lain -> 3. Lapor CS"]

    Modus --> M1["Undian / Hadiah Palsu"]
    Modus --> M2["Kurir / Resi Paket"]
    Modus --> M3["Kerja Like Video / Freelance"]
    Modus --> M4["Telepon Aparat / Tilang Elektronik"]
    Modus --> M5["Salah Transfer / Pinjol Ilegal"]

    M1 --> Advice["Penjelasan Modus + Ciri Khas + Yang Harus Dilakukan"]
    M2 --> Advice
    M3 --> Advice
    M4 --> Advice
    M5 --> Advice
```

Setiap node memiliki struktur:
```php
[
    'id' => 'root',
    'bot_messages' => [
        'Halo! Saya Asisten Panduan Darurat Scam Gak?.',
        'Jangan panik, saya akan membantu Anda mengambil langkah mitigasi yang tepat. Apa yang sedang terjadi saat ini?'
    ],
    'options' => [
        ['label' => 'Saya baru saja transfer uang ke penipu', 'next' => 'trf_emergency', 'icon' => 'credit-card'],
        ['label' => 'Saya mengunduh/memasang file .APK mencurigakan', 'next' => 'apk_emergency', 'icon' => 'file'],
        ['label' => 'Saya terlanjur memberikan kode OTP / PIN', 'next' => 'otp_emergency', 'icon' => 'lock'],
        ['label' => 'Saya ingin tanya tentang modus penipuan tertentu', 'next' => 'modus_menu', 'icon' => 'help'],
    ]
]
```

---

## 6. Rencana Komponen & Berkas

1. **Konfigurasi & Logika Pohon Keputusan:**
   - `config/assistant_tree.php`: Basis data lokal seluruh node, pesan respons, aksi, dan opsi navigasi.
   - `app/helpers/assistant.php`: Fungsi pembantu untuk validasi state node, pemrosesan transisi, dan sanitasi.
2. **Pengontrol (Controller) & Routing:**
   - Tambahkan rute `GET /asisten` dan `POST /asisten` pada `public/index.php`.
   - `app/controllers/assistant.php`: Menangani permintaan GET/POST, state session jika No-JS, dan respons JSON opsional untuk klien JS.
3. **Tampilan (View) & Antarmuka:**
   - `app/views/assistant.php`: Tampilan percakapan interaktif dengan daftar balon obrolan, kartu aksi darurat, dan palet tombol opsi.
   - Komponen tombol pintas navigasi di `app/views/home.php`, `app/views/result.php`, dan `app/views/guide.php`.
4. **Gaya Visual (CSS) & Interaktivitas (JS):**
   - Tambahkan gaya `.chat-window`, `.chat-bubble`, `.chat-options`, `.chat-action-card` ke `public/assets/css/components.css` (tetap mematuhi batas ukuran `app.min.css` $< 25\text{ KB}$).
   - `public/assets/js/assistant.js`: Skrip ringan Vanilla JS untuk transisi percakapan mulus tanpa *reload*.
5. **Pengujian (Tests):**
   - `tests/unit/test_assistant_tree.php`: Uji integritas seluruh tautan node pohon keputusan (tidak ada node buntu / *broken references*).
   - `tests/test_assistant_nojs.php`: Uji fungsionalitas alur penuh tanpa JavaScript.
   - Pembaruan `tests/test_all_pages_imk.php` dan `tests/e2e/runner.php` untuk mencakup rute `/asisten`.

---

## 7. Verifikasi Keberhasilan

- `php tests/test_milestone4_ui_a11y.php` (Lolos WCAG AA/AAA, tap target $\ge 48$px).
- `php tests/test_all_pages_imk.php` (Rute `/asisten` lolos audit IMK $< 35$ms).
- `php tests/test_nojs_fallback.php` (Alur asisten terverifikasi berfungsi 100% tanpa JavaScript).
- `php build_css.php` (Ukuran `app.min.css` tetap berada di rentang 15.000–25.000 byte).
- `impeccable detect` pada `/asisten` menghasilkan 0 temuan.
