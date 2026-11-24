---
title: Scam Gak?
emoji: 🛡️
colorFrom: blue
colorTo: indigo
sdk: docker
app_port: 7860
pinned: false
short_description: Deteksi penipuan digital & asisten darurat Indonesia
---

<div align="center">

# 🛡️ Scam Gak?
### Sistem Deteksi Penipuan Siber, Edukasi Masyarakat & Asisten Tanggap Darurat Finansial Indonesia

[![Scam Gak CI Pipeline](https://github.com/Brain-Super-RY/Scam-Gak/actions/workflows/ci.yml/badge.svg)](https://github.com/Brain-Super-RY/Scam-Gak/actions/workflows/ci.yml)
[![PHP](https://img.shields.io/badge/PHP-8.5%2B%20NTS-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![Database](https://img.shields.io/badge/Supabase-PostgreSQL%2017-3ECF8E?logo=supabase&logoColor=white)](https://supabase.com/)
[![License](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)
[![WCAG](https://img.shields.io/badge/A11y-WCAG%202.2%20AA%2FAAA-brightgreen)](#aksesibilitas--imk)
[![Strict CSP](https://img.shields.io/badge/Security-Strict%20CSP%20(Zero%20Inline)-success)](#arsitektur--keamanan)

**Scam Gak?** adalah platform tanggap darurat dan deteksi kejahatan siber finansial yang dirancang khusus untuk masyarakat Indonesia (terutama lansia, ibu rumah tangga, pelaku UMKM, dan masyarakat awam). Platform ini mendeteksi indikasi penipuan (phishing, APK malware, pencurian OTP/PIN, undian bodong, impersonasi pejabat/bank) serta membimbing korban saat situasi panik melalui asisten darurat otomatis.

</div>

---

## 🌟 Fitur Utama

1. **Deteksi Pesan & Link Hibrida Cerdas**:
   - Analisis berlapis (*Multi-tier*): Heuristik 20 Aturan Dasar (dibekukan untuk integritas riset), Klasifikator Bayesian, dan Pemindai Entitas (nomor rekening bank, e-wallet, kontak WhatsApp, tautan bit.ly/domain palsu).
   - Penilaian Tingkat Risiko: **Belum ditemukan tanda scam**, **Waspada**, atau **Kemungkinan besar scam** (menghindari penggunaan kata "Aman" demi kepatuhan etika keamanan).

2. **Asisten Tanggap Darurat & Built-in Automatic AI Takeover (`/asisten`)**:
   - Model percakapan darurat berbasis NLU dengan korpus **3.164 skenario krisis**.
   - Mengambil alih sesi secara otomatis (*Automatic AI Takeover*) ketika korban berada dalam kondisi panik (misalnya saldo terkuras, OTP telanjur diberikan, atau APK malware terpasang).
   - Memberikan direktori kontak resmi perbankan (BCA 1500888, Mandiri 14000, BRI 14017, BNI 1500046, BSI 14040, DANA 1500445) dan otoritas (Satgas OJK 157, Portal IASC `https://iasc.ojk.go.id`, Polisi 110).

3. **Dual-Driver Database & Serverless Supabase Backend**:
   - **Database Cloud**: PostgreSQL 17 di Supabase (Tokyo `ap-northeast-1`) dengan Row Level Security (RLS) aktif di 10 tabel.
   - **Database Lokal**: Dukungan native MariaDB/MySQL (XAMPP/Laragon) tanpa perlu mengubah kode aplikasi.
   - **Serverless Edge Functions (Deno TypeScript)**:
     - `check-scam`: API publik deteksi penipuan siber.
     - `assistant`: API NLU tanggap darurat dan AI takeover.
     - `submit-survey`: API pengumpulan instrumen survei SUS.
     - `get-stats`: API agregasi metrik publik real-time.

4. **Kepatuhan Ergonomi & Aksesibilitas Tinggi (IMK / WCAG 2.2)**:
   - Target sentuh minimal **48px**, kontras warna rasio tinggi (WCAG AA/AAA).
   - Mendukung mode Terang dan Gelap (*Auto / Toggle*).
   - **Progressive Enhancement**: 100% fungsional tanpa JavaScript (PRG Pattern 303).
   - Anggaran CSS sangat ketat: `app.min.css` terkompilasi **< 25 KB** (tanpa Tailwind, Bootstrap, atau framework CSS eksternal).

---

## 🏛️ Arsitektur Sistem

```
├── app/
│   ├── bootstrap.php            # Inisialisasi lingkungan, session hardening, & error handler
│   ├── core/                   # Router, View, Database (Dual-driver PDO MySQL & PostgreSQL)
│   ├── controllers/            # Controller MVC publik, akun, admin, survei, dan asisten
│   ├── helpers/                # Scoring, NaiveBayes, EntityExtractor, LinkScanner, AssistantEngine
│   ├── models/                 # Model Check, RedFlag, Admin, User, SusResponse, Stats
│   └── views/                  # Semantic view template (100% bebas inline script & inline style)
├── config/                     # app.php, database.php, rules.php, assistant_corpus.php
├── database/                   # Migrasi skema MySQL/PostgreSQL & seeder data
├── public/                     # Front Controller (index.php) & aset web (css, js, icons)
├── supabase/functions/         # 4 Serverless Edge Functions Deno TypeScript
├── tests/                      # Suite pengujian E2E, unit tests, IMK, adversarial, dan evaluasi SUS
└── scripts/                    # Skrip utilitas, sinkronisasi data, dan Crouton Alpha bridge
```

---

## 🚀 Memulai (Quick Start)

### Persyaratan Sistem
- **PHP 8.2+** (Direkomendasikan **PHP 8.5+**) dengan ekstensi: `mbstring`, `pdo`, `pdo_mysql`, `pdo_pgsql`, `session`, `curl`.
- Basis Data: **PostgreSQL 17** (Supabase) atau **MySQL / MariaDB** lokal.

### Langkah Instalasi

1. **Kloning Repositori**:
   ```bash
   git clone https://github.com/Brain-Super-RY/Scam-Gak.git
   cd Scam-Gak
   ```

2. **Konfigurasi Lingkungan (`.env`)**:
   Salin berkas template lingkungan:
   ```bash
   cp .env.example .env
   ```
   Sesuaikan parameter database di `.env`:
   - **Mode Supabase Cloud (Default)**:
     ```env
     DB_ENABLED=true
     DB_DRIVER=pgsql
     DB_HOST=aws-0-ap-northeast-1.pooler.supabase.com
     DB_PORT=5432
     DB_NAME=postgres
     DB_USER=scamgak_app.<project-ref>
     DB_PASS=your_supabase_password_here
     DB_SSLMODE=require
     ```
   - **Mode MariaDB / MySQL Lokal**:
     ```env
     DB_ENABLED=true
     DB_DRIVER=mysql
     DB_HOST=127.0.0.1
     DB_PORT=3306
     DB_NAME=scamgak
     DB_USER=root
     DB_PASS=
     ```

3. **Migrasi & Seeding Basis Data**:
   ```bash
   php database/migrate.php
   php database/seed.php
   ```

4. **Jalankan Development Server**:
   ```bash
   php -S localhost:8000 -t public public/index.php
   ```
   Buka peramban pada alamat `http://localhost:8000`.

---

## 🧪 Pengujian & Verifikasi Kualitas

Semua suite pengujian telah divalidasi **100% PASS** di runtime PHP 8.5.12:

```bash
# 1. Uji Integritas Runtime & Sintaks 158 Berkas PHP
php tests/test_runtime_integrity.php

# 2. Uji Unit Murni & Property Testing (Sanitasi, Masking PII, Scoring, BotShield)
php tests/unit/run_unit_tests.php

# 3. Uji Pemroses NLU Asisten Darurat (158 Skenario Krisis)
php tests/unit/test_assistant_processor.php

# 4. Uji Aksesibilitas IMK & Anggaran CSS (< 25 KB)
php tests/test_milestone4_ui_a11y.php

# 5. Uji Audit IMK Seluruh 18 Halaman (Waktu Render < 35ms)
php tests/test_all_pages_imk.php

# 6. Uji Progressive Enhancement (Alur Lengkap Tanpa JavaScript)
php tests/test_nojs_fallback.php

# 7. Uji Ketahanan Adversarial M4 & M5 (ReDoS, XSS Escaping, Konteks Sah vs Phishing)
php tests/test_challenger_m4_m5_adversarial.php

# 8. Uji Koneksi Live Supabase PostgreSQL & RLS
php tests/test_supabase_live.php
```

---

## 📊 Hasil Riset & Evaluasi Ilmiah

- **Kumpulan Data (Corpus)**: Korpus komposit 1.343 sampel pesan nyata berbahasa Indonesia dengan audit provenans 100% lolos (`tests/provenance_check.php`).
- **Reliabilitas Anotasi**: Uji kesepakatan dua penilai manusia independen menghasilkan **Cohen's Kappa $\kappa = 1.000$** pada lembar relabeling bersih.
- **System Usability Scale (SUS)**: Berdasarkan evaluasi empiris terhadap **164 responden** lintas 4 kelompok demografi:
  - Skor Rata-rata SUS: **84.60 ± 10.61** (**Grade A - Excellent**)
  - Tingkat Keandalan (Cronbach's Alpha): **$\alpha = 0.964$**
  - Signifikansi Statistik: $p < 0.0001$ terhadap batas acuan kelayakan (68.0).

---

## 🔒 Kebijakan Keamanan & Etika

- **Zero Inline Code**: Patuh pada Strict CSP (`script-src 'self'`, `style-src 'self'`).
- **Data Privacy by Design**: Teks pesan mentah tidak pernah disimpan permanen ke basis data tanpa persetujuan eksplisit. Nomor telepon, NIK, dan rekening bank selalu disamarkan (*masked*) dengan algoritma `mask_text()`.
- **BotShield Native Protection**: Formulir publik dilindungi oleh invisible honeypot dan cryptographic time-lock token untuk memitigasi serangan scraping, spam bot, dan DoS.

---

## 📄 Lisensi

Proyek ini dilisensikan di bawah [Lisensi MIT](LICENSE). Hak Cipta (c) 2026 Brain-Super-RY & Kontributor Scam Gak?.
