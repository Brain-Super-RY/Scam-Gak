# design.md — Panduan Desain Antarmuka Terpadu & Standar IMK (Scam Gak?)

**Versi:** 1.3 (Disinkronkan dengan PRD v1.2, HANDOVER Fase 11, dan Evaluasi SUS 164 Responden)  
**Status:** Dokumen Resmi Acuan Desain Antarmuka (Single Source of Truth)  
**Stack Teknis:** 100% Native — HTML5 Semantik, CSS Native Token 3-Lapis (< 25 KB), Vanilla JavaScript (No Framework, Zero CDN, Zero External Library), Progressive Enhancement 100% No-JS.

---

## 1. Visi Produk & Filosofi Desain

**Scam Gak?** (`scamgak`) adalah aplikasi web perlindungan konsumen dan instrumen penelitian ilmiah interaksi manusia dan komputer (IMK/HCI) yang dirancang untuk membantu masyarakat umum, pekerja/UMKM, ibu rumah tangga, dan lansia memeriksa potensi penipuan pesan (terutama WhatsApp yang mendominasi 89% kejahatan siber pesan di Indonesia).

### Prinsip Inti Antarmuka:
1. **Satu Aksi Utama per Halaman (*Action-First*):** Pengecekan instan di baris depan tanpa hambatan login, tanpa instalasi aplikasi, dan tanpa onboarding yang bertele-tele.
2. **Bahasa Empatik & Tidak Menghakimi (*Non-Judgmental Tone*):** Menyalahkan trik dan modus penipuan, bukan korban yang sedang panik atau malu ("Pesan ini memang dirancang untuk menipu", bukan "Kamu ceroboh").
3. **Multi-Modal Feedback (Lolos WCAG AAA):** Penilaian tidak pernah bergantung pada warna semata. Wajib selalu memadukan **Ikon Vektor SVG Inline + Label Teks Tegas + Warna Semantik Kontras Tinggi**.
4. **Jujur Soal Batas (*Honesty & Integrity*):** Dilarang keras memakai kata **"Aman"**. Level terendah selalu berbunyi: **"Belum ditemukan tanda scam"** agar tidak memberikan rasa aman palsu.
5. **Aksesibilitas Universal & Ramah Lansia (*Gerontotechnology*):** Ukuran teks dasar $\ge 18\text{px}$, target sentuh interaktif $\ge 48 \times 48\text{px}$, kontras teks $> 12:1$, dan **0 emoji** (seluruh ikon wajib SVG lokal).
6. **Performa Super Ringan (< 25 KB CSS Terkompilasi):** Waktu muat $< 35\text{ms}$, tanpa beban CDN eksternal, bekerja instan pada ponsel Android berspesifikasi rendah dengan jaringan seluler 3G/pedesaan.

---

## 2. Sistem Token Desain (Light & Dark Mode)

Sistem token 3-lapis didefinisikan secara native pada `public/assets/css/tokens.css` dan dikompilasi ke `public/assets/css/app.min.css` melalui `php build_css.php` (< 25.000 bytes).

### A. Palet Warna Inti & Latar

| Peran Token | Variabel CSS | Light Mode (Default) | Dark Mode (`[data-theme="dark"]`) | Kegunaan & Rasio Kontras |
|---|---|---|---|---|
| **Latar Dasar** | `--color-bg` | `#F8FAFC` (Slate 50) | `#090D16` (Midnight Navy) | Mencegah silau di luar ruangan |
| **Permukaan Kartu** | `--color-surface` | `#FFFFFF` (Putih murni) | `#131B2E` (Navy Slate) | Wadah kartu, form, & dialog modal |
| **Permukaan Sekunder** | `--color-surface-muted` | `#F1F5F9` (Slate 100) | `#1E293B` (Slate 800) | Baki quick-chips, snippet entitas |
| **Garis Tepi (Border)** | `--color-border` | `#CBD5E1` (Slate 300) | `#2E3D59` (Slate 700) | Hairline 1px pembatas kontur kartu |
| **Teks Utama** | `--color-text` | `#0F172A` (Slate 900) | `#F8FAFC` (Slate 50) | Kontras $> 12:1$ (sangat terbaca lansia) |
| **Teks Sekunder** | `--color-text-muted` | `#475569` (Slate 600) | `#94A3B8` (Slate 400) | Kontras $> 5.5:1$ (microcopy & keterangan) |
| **Brand Accent (Awas)** | `--color-brand` | `#D97706` (Amber 600) | `#FBBF24` (Amber 400) | Aksen tanda tanya, badge sorotan |
| **Brand Tint** | `--color-brand-surface` | `#FEF3C7` (Amber 100) | `#362507` (Amber Deep) | Latar chip contoh pesan |
| **Tautan & Fokus Ring** | `--color-link` | `#2563EB` (Blue 600) | `#60A5FA` (Blue 400) | Tautan aktif & ring fokus `3px solid` |

### B. Tiga Tingkat Risiko Penilaian (Semantik & Inklusif)

| Tingkat Risiko | Skor | Token CSS | Hex (Light) | Hex (Dark) | Latar Tint | Ikon SVG | Label Resmi (Wajib) |
|---|---|---|---|---|---|---|---|
| **Rendah** | 0–29 | `--color-safe` | `#15803D` | `#4ADE80` | `#ECFDF5` | Centang Lingkar | **Belum ditemukan tanda scam** |
| **Sedang** | 30–59 | `--color-warn` | `#B45309` | `#FBBF24` | `#FFFBEB` | Segitiga Tanda Seru | **Waspada** |
| **Tinggi** | 60–100 | `--color-danger` | `#BE123C` | `#FB7185` | `#FFF1F2` | Silang Lingkaran | **Kemungkinan scam** |

> **Invarian Ketat:** Teks label risiko tidak boleh hanya berupa teks biasa atau warna pudar. Wajib dikemas dalam lencana pil (`.level-badge`) dengan kontras teks terhadap latar tint minimal 5.8:1.

---

## 3. Tipografi Sistem (Modern Native Stack, Zero-CDN)

Menghindari unduhan webfont eksternal (Google Fonts) demi kecepatan rendering tanpa pergeseran tata letak (*zero layout shift / no FOUT*):

```css
:root {
  --font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
  --font-mono: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
  --font-size-base: 18px; /* Ramah lansia & literasi rendah */
  --line-height-base: 1.6;
}
```

### Skala Tipografi:
- **Heading 1 (Hero Title):** `clamp(28px, 4vw, 34px)` | Bobot: 700 | *Tracking:* `-0.025em`
- **Heading 2 (Card / Section):** `clamp(22px, 3vw, 26px)` | Bobot: 600
- **Heading 3 (Langkah / Alasan):** `18px – 20px` | Bobot: 600
- **Teks Utama & Input:** `18px` | Bobot: 400 & 500 | *Line-height:* 1.6
- **Keterangan / Badge / Meta:** `14px – 15px` | Bobot: 500

---

## 4. Spasi, Radius, & Ergonomi Fisik (Hukum Fitts)

- **Skala Spasi:** 4px (`--space-xs`), 8px (`--space-sm`), 12px (`--space-md`), 16px (`--space-base`), 24px (`--space-lg`), 32px (`--space-xl`), 48px (`--space-2xl`).
- **Border Radius:**
  - Kartu Konten, Textarea, Panel Chat: `14px`
  - Chip Contoh Cepat: `8px`
  - Tombol Utama & Badge Status: `9999px` (Full rounded, mudah dipahami sebagai elemen sentuh)
- **Target Sentuh Interaktif:** Minimal **$48 \times 48\text{ px}$** untuk setiap tombol, chip, dan tautan navigasi.
- **Lebar Konten Maksimal:** 720px di layar tengah (satu kolom terfokus) untuk meminimalkan gerakan mata horizontal.

---

## 5. Rincian Antarmuka Layar Utama

### 5.1 Beranda (`/`) — Action-First & Masukan Fleksibel
1. **Kotak Masukan Multi-Metode (`.check-box`)**:
   - Kotak `<textarea>` besar (minimal 6 baris / 160px) dengan label jelas: *"Tempel pesan, nomor, atau tautan yang mencurigakan"*.
   - **Bilah Alat Atas (`.field-tools`)**: Label input di kiri, tombol **"Hapus"** dan penghitung karakter real-time (`counter--warn` saat $\ge 1.800$ karakter) di kanan.
   - **Tiga Metode Input Sekaligus**:
     - Tombol **"Periksa Sekarang"** (primer 52px full-width di mobile).
     - Tombol cepat **"Tempel Teks"** (Clipboard API dengan fallback mulus).
     - Tombol **"Pindai Tangkapan Layar / OCR"** (unggah foto, drag-and-drop, atau shortcut `Ctrl+V` tangkapan layar WA Web dengan deteksi OCR lokal di browser via `window.TextDetector`).
2. **Keping Contoh Cepat (*Quick Chips*)**:
   - Disediakan tepat di baki bawah kartu: *Undian Berhadiah Palsu*, *Kurir Surat Tilang APK*, *Minta Pulsa Teman*, dan *OTP Resmi Bank (Contoh Sah)*. Satu ketukan langsung mengisi teks dan mengedukasi format pesan penipuan.
3. **Kartu Panggilan Darurat Korban (`.victim-callout`)**:
   - Berada tepat di bawah form utama, langsung mengarahkan korban yang sedang panik ke `/asisten` atau `/panduan`.
4. **Pemulihan Data Gagal Kirim**:
   - Jika koneksi terputus atau sesi kedaluwarsa, teks masukan tidak hilang berkat pemulihan otomatis via `$_SESSION['old_message']` dan `sessionStorage`.

### 5.2 Halaman Hasil (`/hasil`) — Langkah Tindakan Lebih Dulu
1. **Kartu Utama Hasil (*Primary Result Card*)**:
   - Lencana status besar (Ikon SVG + Label Resmi).
   - Meter skor risiko berbasis elemen semantik `<progress value="..." max="100">`.
   - Ringkasan 1 kalimat yang menenangkan serta 3 tombol aksi langsung:
     - **Periksa pesan lain** (kembali ke beranda).
     - **Salin ringkasan hasil** (format teks ramah dibagikan ke grup keluarga WhatsApp).
     - **Saya sudah terlanjur tertipu** (akses instan ke panduan penyelamatan).
2. **Langkah yang Disarankan (`.steps--cards`) Diprioritaskan**:
   - Diletakkan di urutan pertama sebelum analisis teknis, dalam kartu bernomor 1–2–3 padat (contoh: *1. Jangan balas atau klik tautan*, *2. Blokir nomor pengirim*, *3. Jangan bagikan kode SMS apapun*).
3. **Deteksi Ekstraksi Entitas Cerdas (`EntityExtractor`)**:
   - Kartu khusus bila pesan mengandung nomor rekening bank, e-wallet, link pemendek URL, atau file APK.
   - Dilengkapi tombol 1-klik verifikasi langsung ke portal resmi **CekRekening.id** (Komdigi) dan **Kredibel.com** melalui modal konfirmasi aman native.
4. **Tanda yang Ditemukan (`.snippet-tag`)**:
   - Menampilkan kutipan kata pemicu (*red flag badge*) bersanding dengan penjelasan alasan berbahasa awam (bebas istilah asing).
5. **Disclaimer Tegas**:
   - Menyatakan secara transparan bahwa penilaian adalah perkiraan sistem berdasarkan pola penipuan yang dikenali, bukan jaminan mutlak.

### 5.3 Asisten Panduan Darurat Interaktif (`/asisten`) — Conversational Messenger UI
Antarmuka bantuan darurat dirancang menyerupai aplikasi pesan instan modern (WhatsApp / ChatGPT) untuk menenangkan korban di saat krisis:
1. **Header Siaga (`.chat-header`)**:
   - Titik status online real-time (`.chat-header-status`): *"Online • Siaga Membantu"*, bertransisi dinamis menjadi *"AI sedang menganalisis kasus kompleks..."* saat AI Takeover aktif, dan *"Sedang mengetik pesan..."* saat bot membalas.
   - Tombol mulai ulang percakapan (*Reset*) di kanan atas.
2. **Thread Percakapan Asimetris (`.chat-thread`)**:
   - Gelembung bot di sisi kiri (`.chat-bubble--bot`) dengan avatar perisai pelindung.
   - Gelembung korban di sisi kanan (`.chat-bubble--user`) berlatar warna primer.
   - Meta label waktu di bawah gelembung, menampilkan penanda khusus seperti *"Asisten • AI Takeover Otomatis"* saat kasus krisis gabungan dianalisis.
3. **Pengalaman Pengetikan Bertahap Manusiawi (*Sequential Typing*)**:
   - Gelembung indikator mengetik (`.chat-typing-indicator`) dengan 3 titik animasi muncul sebelum balon pesan atau kartu tindakan ditampilkan.
   - Animasi luncur halus `@keyframes chatSlideUp` (durasi 0.32s) tanpa lonjakan layar mendadak (*no sudden dump*).
4. **Dock Masukan & Keping Navigasi Darurat (`.chat-input-dock`)**:
   - Kotak masukan pesan bebas terintegrasi dengan tombol kirim SVG.
   - Keping navigasi darurat 1-klik (Bank BCA, Mandiri, BRI, BNI, BSI, Malware APK, Kebocoran OTP) untuk melompat langsung ke langkah darurat tanpa harus mengetik panjang.
5. **Built-in Automatic AI Takeover Engine**:
   - Mengambil alih otomatis saat pengguna menceritakan kasus majemuk (misal: saldo rekening bank terkuras + nomor WA penipu tidak aktif + kontak OJK sibuk) untuk menyintesis solusi penyelamatan terintegrasi (Halo BCA `1500888`, penjelasan kanal teks WA OJK `081-157-157-157`, dan pelaporan portal IASC OJK `https://iasc.ojk.go.id`).
6. **Progressive Enhancement No-JS Penuh**:
   - Form berbasis PRG (Post/Redirect/Get 303) dengan `name="current_node"` dan `name="user_message"` yang menjamin 100% fungsional tanpa JavaScript.

### 5.4 Panduan Darurat Cetak Cepat (`/panduan`)
- Halaman statis berkecepatan tinggi yang dapat dicetak rapi (*print stylesheet* ramah kertas).
- Memuat 12 kartu visual ringkas modus penipuan populer, 5 langkah darurat 1 kalimat, serta tabel kontak resmi call center perbankan dan otoritas regulator (OJK IASC, Kepolisian SPKT, Komdigi).

---

## 6. Aksesibilitas, Etika, & Penerapan Prinsip IMK

1. **Prinsip Nielsen & Shneiderman**:
   - *Visibility of Status*: Penghitung karakter dinamis, status tombol saat mengirim, dan feedback visual status chat.
   - *Recognition over Recall*: Kartu entitas spesifik, keping contoh sekali sentuh, dan badge visual terstruktur.
   - *Error Prevention & Recovery*: Modal konfirmasi sebelum keluar ke tautan eksternal, konfirmasi native `<details>` sebelum menghapus riwayat, dan pemulihan teks saat koneksi gagal.
2. **Pola Gerak & Motion Terkendali**:
   - Durasi transisi halus antara 150ms – 320ms.
   - Mematuhi `@media (prefers-reduced-motion: reduce)` secara ketat dengan mematikan seluruh animasi transform dan efek pengetikan otomatis bagi pengguna yang sensitif terhadap gerak.
3. **Audit Kepatuhan Keamanan & CSP**:
   - **Strict Content-Security-Policy**: Nol inline style (`style="..."`), nol inline script, dan nol inline event handler (`onclick="..."`).
   - Seluruh interaktivitas dipicu melalui file aset terpisah (`check-form.js`, `theme-init.js`, `assistant.js`).

---

## 7. Anti-Pattern (Pantangan Keras Desain)

1. ❌ **Dilarang Menggunakan Kata "Aman":** Selalu gunakan diksi: *"Belum ditemukan tanda scam, tetap waspada."*
2. ❌ **Dilarang Menggunakan Emoji Sebagai Ikon Antarmuka:** Emoji merusak konsistensi antar-perangkat OS dan ambigu untuk screen-reader. Gunakan vektor SVG inline.
3. ❌ **Dilarang Bergaya "Terminal Hacker / Dark IDE":** Scam Gak? adalah fasilitas pelayanan publik yang ramah. Light Mode adalah mode utama yang nyaman dibaca di bawah terik matahari.
4. ❌ **Dilarang Menyalahkan Pengguna:** Hilangkan diksi yang menghakimi seperti *"Kamu ceroboh"* atau *"Kamu kurang waspada"*.
5. ❌ **Dilarang Menyembunyikan Hasil di Balik Login:** Pengecekan pesan publik wajib 100% terbuka tanpa syarat pendaftaran akun.
6. ❌ **Dilarang Memakai Library Eksternal atau CDN:** Seluruh CSS dan JavaScript wajib native, terpusat, dan dapat bekerja secara lokal/offline.
