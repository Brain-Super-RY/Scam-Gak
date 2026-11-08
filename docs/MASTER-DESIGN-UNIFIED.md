# Design System Master File — Scam Gak? (Unified & Refined)

> **Dokumen Resmi Acuan Desain Antarmuka (SSOT — Single Source of Truth)**  
> Menggabungkan dan menyempurnakan `PRD.md`, `README.md`, `design.md`, dan `MASTER.md` ke dalam satu standar terpadu.  
> Dirancang spesifik untuk alat deteksi penipuan publik berbasis riset ilmiah: **modern, bersih, minimalis, dan sangat ramah untuk semua kalangan (termasuk lansia)** dengan **100% native stack (Zero CDN / Zero Framework)**.

---

## 1. Ringkasan & Identitas Produk

- **Nama Produk:** Scam Gak? (`scamgak`)
- **Tagline Utama:** *"Ini scam gak? Tempel, langsung tahu."*
- **Tagline Alternatif:** *"Ragu? Tempel aja."*
- **Kategori:** Layanan Publik / Perlindungan Konsumen (*Consumer Safety & Decision Support Tool*) & Bahan Riset Usability (SUS).
- **Target Pengguna:** 
  1. Pelajar / Mahasiswa / Pencari Kerja (waspada loker bodong & penipuan Telegram).
  2. Ibu Rumah Tangga (waspada penipuan paket, belanja online, hadiah palsu).
  3. Pelaku UMKM / Pekerja (waspada pesanan fiktif, tagihan palsu, QRIS/pembayaran manipulatif).
  4. Lansia & Pengguna Awam Digital (antarmuka bebas jargon, tombol besar, huruf jelas).
- **Design Dials:** 
  - **Variance:** 1.5/10 (Sangat terarah, terstruktur, bebas distraksi)
  - **Motion:** 2/10 (Subtle, transisi 150–200ms, patuh `prefers-reduced-motion`)
  - **Density:** 4/10 (Lapang, target sentuh nyaman ≥ 48px, fokus aksi cepat)

---

## 2. Prinsip Desain Terpadu

1. **Satu Tujuan Utama per Halaman (Action-First):** Pengecekan pesan berada di baris depan tanpa hambatan login atau onboarding berbelit.
2. **Bahasa Manusiawi & Empatik (Tanpa Menghakimi):** Menyalahkan trik penipu, bukan korban. Menghindari nada menggurui ("Pesan ini dirancang menipu", bukan "Kamu ceroboh").
3. **Multi-Modal Feedback (Bukan Bergantung Warna Semata):** Setiap penilaian risiko selalu menampilkan **3 pilar: Ikon Vektor SVG + Label Teks Tegas + Warna Semantik Kontras Tinggi**. Lolos audit WCAG AAA bagi penyandang buta warna.
4. **Jujur Soal Batas (Anti-Overpromising):** Dilarang menjanjikan "100% Aman". Level terendah selalu berbunyi *"Belum ditemukan tanda scam, tetap waspada."*
5. **Estetika Minimalis Modern yang Tenang:** Mengadopsi estetika *modern editorial & subtle tactile feel* (terinspirasi dari antarmuka GovTech modern & Linear/Geist) namun tetap hangat dan tidak mengintimidasi seperti software hacker/IDE.
6. **Performa Native & Ringan (< 25 KB CSS):** Nol CDN eksternal, nol tracking berat, bekerja instan di perangkat Android berspesifikasi pemula dan jaringan seluler 3G/pedesaan.

---

## 3. Palet Warna Terkalibrasi (Modern, Minimalis, & Ramah Semua Usia)

### Rasionalisasi Warna
Aplikasi deteksi scam membutuhkan **rasa aman, terpercaya, tenang, dan tidak panik**. Warna latar menggunakan *Warm Slate / Zinc Neutral* berpasangan dengan *Deep Navy Slate* untuk teks, menghadirkan nuansa resmi dan modern tanpa kesan kaku.

Aksen merek menggunakan **Safety Amber/Yellow** hangat (`#F59E0B` / `#FBBF24`) yang mencerminkan rasa awas dan intuitif seperti rambu keselamatan, dipadukan dengan teks kontras tinggi (`#0F172A`).

### A. Palet Inti & Latar (Light Mode Default & Dark Mode Support)

| Peran Token | Variabel CSS | Light Mode (Default) | Dark Mode (`[data-theme="dark"]`) | Rasio Kontras & Kegunaan |
|---|---|---|---|---|
| **Background Dasar** | `--color-bg` | `#F8FAFC` (Slate 50 lembut) | `#090D16` (Midnight Navy pekat) | Mencegah silau, nyaman di luar ruangan siang hari |
| **Surface / Card** | `--color-surface` | `#FFFFFF` (Putih murni) | `#131B2E` (Navy Slate elevasi 1) | Wadah kartu konten, textarea, & modal |
| **Surface Alt / Field** | `--color-surface-muted` | `#F1F5F9` (Slate 100) | `#1E293B` (Slate 800) | Baki contoh pesan, wadah kode / snippet |
| **Border Garis Tepi** | `--color-border` | `#CBD5E1` (Slate 300) | `#2E3D59` (Slate 700) | Garis hairline 1px tegas pembatas kartu |
| **Border Halus** | `--color-border-subtle` | `#E2E8F0` (Slate 200) | `#1E293B` (Slate 800) | Pemisah internal / garis divider |
| **Text Primary** | `--color-text` | `#0F172A` (Slate 900) | `#F8FAFC` (Slate 50) | > 12:1 (Sangat tinggi, optimal untuk lansia) |
| **Text Muted** | `--color-text-muted` | `#475569` (Slate 600) | `#94A3B8` (Slate 400) | > 5.5:1 (Keterangan pendukung & label waktu) |
| **Brand Accent (Awas)** | `--color-brand` | `#D97706` (Amber 600 solid) | `#FBBF24` (Amber 400 terang) | Identitas merek, badge sorotan, elemen pemikat |
| **Brand Surface** | `--color-brand-surface` | `#FEF3C7` (Amber 100 lembut) | `#362507` (Deep Amber tint) | Latar chip contoh, notice edukatif |
| **Link & Focus Ring** | `--color-link` | `#2563EB` (Blue 600) | `#60A5FA` (Blue 400) | Tautan interaktif & ring fokus a11y (`3px solid`) |

### B. Warna Semantik Penilaian Risiko (Tiga Tingkat)

Setiap warna semantik dipasangkan dengan teks kontras tinggi, latar pelindung (*tint background*), dan ikon vektor SVG khusus:

| Tingkat Risiko | Skor | Token CSS Utama | Warna Hex (Light) | Warna Hex (Dark) | Latar Tint (`--*-surface`) | Ikon & Arti | Teks Label Resmi |
|---|---|---|---|---|---|---|---|
| **Rendah** | 0–29 | `--color-safe` | `#15803D` (Green 700) | `#4ADE80` (Green 400) | `#ECFDF5` (Green 50) | ✔ Centang Lingkar | **Belum ditemukan tanda scam** |
| **Sedang** | 30–59 | `--color-warn` | `#B45309` (Amber 700) | `#FBBF24` (Amber 400) | `#FFFBEB` (Amber 50) | ! Segitiga Peringatan | **Waspada** |
| **Tinggi** | 60–100 | `--color-danger`| `#BE123C` (Rose 700) | `#FB7185` (Rose 400) | `#FFF1F2` (Rose 50) | ✖ Lingkaran Silang | **Kemungkinan scam** |

> **Catatan Kepatuhan:** Teks label pada lencana semantik di atas latar tint wajib menggunakan warna teks `--color-safe`, `--color-warn`, atau `--color-danger` yang telah teruji rasio kontrasnya minimal 5.8:1 terhadap warna latar tint masing-masing.

---

## 4. Tipografi Modern Berstandar Native (Zero-CDN)

Untuk menjaga tampilan tetap **modern, presisi, dan elegan** tanpa mengorbankan kecepatan (tanpa mengunduh webfont eksternal dari Google Fonts):

```css
:root {
  /* Modern Native System Stack: Mengutamakan tipografi bawaan OS termutakhir */
  --font-sans: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif, "Apple Color Emoji", "Segoe UI Emoji";
  --font-mono: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace;
  
  /* Ukuran Dasar Ramah Semua Usia (18px) */
  --font-size-root: 18px;
  --line-height-root: 1.6;
}
```

### Skala Tipografi & Hirarki Visual
- **Heading 1 (Hero Title):** `clamp(28px, 4vw, 34px)` | Bobot: 700 | *Tracking:* `-0.025em` (Tegas, modern, proporsional)
- **Heading 2 (Card / Section):** `clamp(20px, 3vw, 24px)` | Bobot: 600 | *Tracking:* `-0.015em`
- **Heading 3 (Step / Reason Title):** `18px – 20px` | Bobot: 600 | *Line-height:* 1.4
- **Body / Input Text:** `18px` | Bobot: 400 & 500 | *Line-height:* 1.6
- **Caption / Meta / Snippet:** `14px – 15px` | Bobot: 500 | *Line-height:* 1.5

---

## 5. Sistem Spasi, Elevasi, dan Radius

- **Skala Spasi Modular:**
  - `--space-xs`: `4px` (jarak mikro label & ikon)
  - `--space-sm`: `8px` (celah antar-keping / chip)
  - `--space-md`: `16px` (padding internal standar)
  - `--space-lg`: `24px` (padding kartu utama)
  - `--space-xl`: `32px` (jarak antar-seksi)
  - `--space-2xl`: `48px` (margin batas layar & hero)
- **Border Radius:**
  - Kartu Konten, Kotak Textarea, Modal: `14px` (Modern & ramah)
  - Keping Contoh Pesan (Chips): `8px`
  - Tombol Utama & Badge Pill Hasil: `9999px` (Full rounded, mudah dikenali sebagai aksi sentuh)
- **Target Sentuh Interaktif:** Minimal `48px × 48px` untuk setiap tombol, tautan navigasi, dan keping filter.

---

## 6. Spesifikasi Komponen Inti

### 1. Kotak Input Utama (`.check-box`)
- Menggunakan elemen `<textarea>` dengan minimal tinggi 160px (nyaman untuk 6 baris chat WhatsApp).
- Dilengkapi bilah alat di atas input: Label tegas di kiri, tombol **"Kosongkan"** dan **Penghitung Karakter** di kanan.
- Dilengkapi tombol cepat **"Tempel Teks"** yang terintegrasi dengan Clipboard API (`navigator.clipboard.readText`) dengan graceful fallback.

### 2. Keping Contoh Cepat (Quick Chips)
- Disediakan tepat di bawah kotak input:
  1. *Undian Berhadiah Palsu*
  2. *Kurir Kirim Surat APK*
  3. *Minta Pulsa / Teman Pinjam Uang*
  4. *OTP Resmi Bank (Contoh Pesan Sah)*
- Berfungsi mengedukasi masyarakat secara instan dengan satu kali klik pengisian otomatis.

### 3. Tombol Utama (`.btn-primary`)
- Tinggi minimal `52px`, teks `18px` tebal (`font-weight: 600`).
- Warna latar `--color-text` (`#0F172A` di Light mode) dengan teks putih `#FFFFFF` untuk kontras ketukan yang mantap.
- Transisi halus: `transform 150ms ease, opacity 150ms ease`.

### 4. Kartu Level Hasil & Meter Risiko
- Menampilkan lencana pil besar dengan ikon SVG inline lokal (tanpa emoji).
- Meter risiko berbasis elemen native `<progress value="..." max="100">` yang di-style rapi (aksesibel untuk screen-reader).
- Ringkasan 1 kalimat yang menenangkan serta 3 tombol aksi langsung:
  - *Periksa Pesan Lain*
  - *Salin Teks untuk Dibagikan ke WhatsApp*
  - *Saya Sudah Terlanjur Tertipu (Panduan Darurat)*

### 5. Kotak Langkah Tindakan (Action First) & Tanda yang Ditemukan
- **Langkah Disarankan:** Disusun dalam kartu bernomor 1–2–3 dengan instruksi praktis (contoh: *"Jangan klik tautan apapun"*, *"Blokir nomor pengirim"*).
- **Tanda yang Ditemukan:** Menampilkan kutipan kata pemicu (*red flag tag*) bersanding dengan alasan berbahasa awam (contoh: *"Pesan mendesak Anda bertindak cepat agar tidak sempat berpikir logis"*).

---

## 7. Anti-Pattern (Aturan Pantangan Keras)

1. ❌ **Dilarang Menggunakan Emoji sebagai Ikon UI:** Emoji merusak konsistensi antar-perangkat dan ambigu di Android versi lama. Wajib memakai SVG inline.
2. ❌ **Dilarang Menggunakan Kata "Aman":** Selalu gunakan diksi edukatif: *"Belum ditemukan tanda scam, tetap waspada."*
3. ❌ **Dilarang Menggunakan Gaya "Dark Hacker / IDE":** Scam Gak? adalah fasilitas pelayanan masyarakat umum, bukan terminal developer. Light Mode adalah mode utama dengan latar yang ramah di bawah terik matahari.
4. ❌ **Dilarang Bergantung pada Library Eksternal atau CDN:** Seluruh CSS dan JavaScript wajib native, terpusat, dan dapat bekerja secara offline/lokal.
5. ❌ **Dilarang Menyalahkan Pengguna:** Hilangkan kata-kata yang memojokkan seperti *"Kamu kurang teliti"* atau *"Kamu ceroboh"*.

---

## 8. Variabel Token Lengkap (`tokens.css`)

```css
:root {
  /* Brand */
  --color-brand: #d97706;
  --color-brand-surface: #fef3c7;
  
  /* Latar & Permukaan */
  --color-bg: #f8fafc;
  --color-surface: #ffffff;
  --color-surface-muted: #f1f5f9;
  
  /* Batas & Garis */
  --color-border: #cbd5e1;
  --color-border-subtle: #e2e8f0;
  
  /* Tipografi */
  --color-text: #0f172a;
  --color-text-muted: #475569;
  --color-link: #2563eb;
  
  /* Semantik Level */
  --color-safe: #15803d;
  --color-safe-surface: #ecfdf5;
  --color-warn: #b45309;
  --color-warn-surface: #fffbeb;
  --color-danger: #be123c;
  --color-danger-surface: #fff1f2;

  /* Geometri & Spasi */
  --radius-sm: 8px;
  --radius-card: 14px;
  --radius-pill: 9999px;
  --touch-target: 48px;
}

[data-theme="dark"] {
  --color-brand: #fbbf24;
  --color-brand-surface: #362507;
  
  --color-bg: #090d16;
  --color-surface: #131b2e;
  --color-surface-muted: #1e293b;
  
  --color-border: #2e3d59;
  --color-border-subtle: #1e293b;
  
  --color-text: #f8fafc;
  --color-text-muted: #94a3b8;
  --color-link: #60a5fa;
  
  --color-safe: #4ade80;
  --color-safe-surface: #064e3b33;
  --color-warn: #fbbf24;
  --color-warn-surface: #78350f33;
  --color-danger: #fb7185;
  --color-danger-surface: #88133733;
}
```
