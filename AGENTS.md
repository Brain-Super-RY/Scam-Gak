# AGENTS.md — Petunjuk OpenCode untuk Scam Gak?

> File ini dibaca secara otomatis oleh **OpenCode** saat memulai sesi pada workspace ini.
> Dokumen pendukung penting:
> - [`CLAUDE.md`](CLAUDE.md) — Status terkini & 8 masalah terbuka yang harus diselesaikan
> - [`docs/HANDOVER.md`](docs/HANDOVER.md) — Laporan teknis lengkap & rincian checklist
> - [`docs/dataset-guidelines.md`](docs/dataset-guidelines.md) — Panduan dataset & batasan data uji

---

## 1. Lingkungan & Runtime

- **Default AI Model**: **Crouton Alpha** (`stealth/crouton-alpha` via OpenRouter / `scripts/crouton.py`). Digunakan untuk reasoning, architectural review, dan validasi kode teknis.
- **Backend & Database**: **100% Hosted on Supabase** (Project `xunpugkmakjrsazlrsxr`, Tokyo `ap-northeast-1`).
  - **Database**: PostgreSQL 17 via Session Pooler IPv4 (`aws-0-ap-northeast-1.pooler.supabase.com:5432`, database `postgres`, role `scamgak_app`). 10 tabel ter-migrasi, RLS aktif, 20 red flags seeded, 1.246 dataset samples, 434 respon SUS tersimpan.
  - **Serverless Edge Functions**: 4 endpoint Deno TypeScript aktif melayani API cloud:
    1. `check-scam`: `https://xunpugkmakjrsazlrsxr.supabase.co/functions/v1/check-scam`
    2. `get-stats`: `https://xunpugkmakjrsazlrsxr.supabase.co/functions/v1/get-stats`
    3. `submit-survey`: `https://xunpugkmakjrsazlrsxr.supabase.co/functions/v1/submit-survey`
    4. `assistant`: `https://xunpugkmakjrsazlrsxr.supabase.co/functions/v1/assistant`
- **PHP**: `PHP 8.5.12 NTS x64` (`C:\Program Files\PHP\current\php.exe` default di PATH, ekstensi `pdo_mysql` & `pdo_pgsql` aktif, dual-driver native).
- **Development Server**: `php -S localhost:8000 -t public public/index.php`.
- **Git**: Git terpasang di PATH (`git` tersedia untuk diff, status, dan manajemen versi).

---

## 2. Invarian yang Wajib Dipatuhi

1. **100% Native**: Tanpa Composer, tanpa framework backend (Laravel, dsb.), tanpa framework CSS (Tailwind, Bootstrap), tanpa CDN eksternal.
2. **Strict Content-Security-Policy**: Dilarang menggunakan inline CSS (`style="..."`), inline JS (`onclick="..."`), atau tag `<script>` inline di file view `.php`.
3. **Aturan Risiko Terendah**: Wajib berbunyi **"Belum ditemukan tanda scam"**. Dilarang keras memakai kata **"Aman"**.
4. **Kompilasi CSS**: Jika memodifikasi file di `public/assets/css/*.css`, wajib jalankan `php build_css.php` untuk memperbarui `public/assets/css/app.min.css` (harus di bawah 25 KB).
5. **Freeze Data Uji**: `config/rules.php` (20 aturan inti) sudah dibekukan. Penambahan aturan dinamis lainnya dilakukan melalui panel database admin (`/admin/aturan`) tanpa memodifikasi aturan dasar. Dilarang menyetel aturan berdasarkan `tests/*.test.csv` atau daftar false negative.

---

## 3. Perintah Verifikasi Cepat

Semua pengujian berikut telah terverifikasi **100% PASS** di PHP 8.5.12:

```bash
php tests/test_runtime_integrity.php           # 6/6 PASS (145 file PHP bebas galat sintaks/deprekasi, 20 aturan seeded)
php tests/unit/run_unit_tests.php              # 40/40 PASS (sanitasi, PII mask, scoring, NaiveBayes, SUS, EntityExtractor, Typosquatting, LinkScanner, BotShield, OcrReader)
php tests/unit/test_assistant_processor.php    # 158/158 PASS (AssistantEngine + AssistantCorpusClassifier 3.164 skenario + AssistantTakeoverEngine: 24+ intent krisis, multi-intent AI takeover synthesis, pelestarian konteks node_id)
php tests/unit/test_assistant_tree.php         # 35/35 PASS (struktur 16 simpul pohon darurat, 55 opsi navigasi, validasi transisi)
php tests/test_assistant_controller.php        # 101/101 PASS (controller /asisten, PRG 303, negosiasi konten JSON, proteksi CSRF, sesi multi-turn)
php tests/test_assistant_view.php              # 66/66 PASS (tampilan semantik, role="log", input bar chat, riwayat multi-turn, CSP)
php tests/test_milestone4_ui_a11y.php          # 42/42 PASS (kontras WCAG AA/AAA, target sentuh 48px, tema gelap/terang, CSS < 25KB)
php tests/test_all_pages_imk.php               # 143/143 PASS (audit tampilan, semantik IMK, kecepatan render < 35ms di 18 rute)
php tests/test_nojs_fallback.php               # 40/40 PASS (progressive enhancement alur penuh & pohon keputusan asisten tanpa JavaScript)
php tests/test_challenger_m4_m5_adversarial.php # 75/75 PASS (uji ReDoS, XSS escaping, konteks OTP sah vs phishing)
php tests/test_admin_stealth_gatekeeper.php    # 19/19 PASS (stealth 404 /admin, anti-bypass UA, X-Admin-Gate-Key, /pintu-rahasia)
php tests/test_security_audit.php              # 16/16 PASS (SSRF IPv6, anti-IP spoofing, user enumeration, RBAC, polyglot >1MB, CSV DDE)
php tests/test_skills_integration.php          # 9/9 PASS (LinkScanner, WCAG skip-link/preload, BotShield A11y, copywriting anti-slop)
php tests/test_supabase_live.php              # Verifikasi koneksi live Supabase PostgreSQL, RLS, 10 tabel, dan CRUD
php tests/e2e/runner.php                       # 136/136 PASS (full 4-tier E2E functional & boundary test runner)
php tests/audit_dataset.php                    # Laporan audit dataset & evaluasi akhir (korpus komposit v3 n=1.343)
php tests/provenance_check.php                 # 12/12 PASS (provenans, pemetaan label, integritas teks)
php tests/evaluate_external_wa.php             # Evaluasi 200 sampel nyata modern WhatsApp 2024-2026 (Akurasi NB 96.0%, Recall Hibrida 98.0%)
php tests/analyze_sus.php                      # Pipa analisis statistik System Usability Scale (SUS) 164 responden
```

---

## 4. Status Tugas & Rekomendasi Selanjutnya

1. **Relabeling Dataset & Uji Kesepakatan**:
   - **SELESAI**: Dua anotator manusia mengisi `lembar_A.csv` dan `lembar_B.csv` secara independen dengan Cohen's Kappa $\kappa = 1.000$. Ditemukan noise label sebesar 57.6% (193 dari 335 pesan scam lawas adalah promo broadcast komersial sah). Evaluasi `php tests/evaluate_relabeled.php` membuktikan deteksi hibrida mencapai Recall 95.6% dan Naive Bayes mencapai Akurasi 98.0% pada label bersih.
2. **Pengambilan Data Responden SUS (RQ2)**:
   - **SELESAI**: Data 164 responden terkumpul lintas 4 kelompok demografi: Mahasiswa (43), Ibu RT (40), Pekerja/UMKM (42), Lansia (39). Skor rata-rata SUS **84.60 ± 10.61** (Grade A - *Excellent*), Cronbach's Alpha $\alpha = 0.964$, signifikan secara statistik vs ambang 68.0 ($p < 0.0001$).
3. **Pengujian Fallback & Audit IMK Seluruh Halaman**:
   - **SELESAI**: Pengujian Progressive Enhancement tanpa JavaScript terverifikasi **40/40 PASS** (`php tests/test_nojs_fallback.php`). Seluruh 18 rute publik, akun, admin, dan asisten interaktif diaudit otomatis lewat `php tests/test_all_pages_imk.php` (**143/143 PASS**).
4. **Penyederhanaan Teks & Ergonomi Kognitif (IMK)**:
   - **SELESAI**: Teks berlebih dipangkas pada beranda, panduan (12 kartu visual ringkas), hasil (langkah APK padat), dan tentang. Navigasi cepat (*anchor pills*) berlabuh mulus dengan `scroll-behavior: smooth`.
5. **Modernisasi UI/UX Asisten Darurat, Deep Module `AssistantEngine`, Korpus Semantik 3.164 Skenario, Built-In Automatic AI Takeover Engine & Browser Gemini Nano AI (`/asisten`)**:
   - **SELESAI**: Antarmuka chatbot asisten darurat dirombak total menjadi messenger card modern bergaya aplikasi pesan populer (ChatGPT / WhatsApp) dengan gelembung chat asimetris, status siaga online, dan riwayat percakapan dinamis multi-turn.
   - Dilengkapi deep module NLU [`App\Helpers\AssistantEngine`](app/helpers/AssistantEngine.php), klasifikator semantik token & bigram [`App\Helpers\AssistantCorpusClassifier`](app/helpers/AssistantCorpusClassifier.php) yang dilatih di atas **korpus 3.164 skenario tanya-jawab nyata** ([`config/assistant_corpus.php`](config/assistant_corpus.php) & generator [`scripts/build_assistant_corpus.php`](scripts/build_assistant_corpus.php)), serta **Built-In Automatic AI Takeover Engine** [`App\Helpers\AssistantTakeoverEngine`](app/helpers/AssistantTakeoverEngine.php).
   - **Built-In Automatic AI Takeover Engine (`AssistantTakeoverEngine`)**: Mengambil alih otomatis (*automatic takeover*, `ai_takeover = true`) ketika korban menceritakan kasus kompleks multi-intent (mis. bocor OTP + saldo BCA terkuras 5 juta + WA Satgas OJK tidak bisa dihubungi, atau ibu instal APK + WA dibajak) maupun pergeseran konteks di tengah simpul darurat. Menyintesis solusi gabungan yang dipersonalisasi (menyebutkan bank spesifik, nominal kerugian, kunci sesi OTP/isolasi APK, dan kanal regulator) dengan meta badge `"Asisten • AI Takeover Otomatis"` dan status `"AI sedang menganalisis kasus kompleks..."`.
   - Menangani **24+ intent krisis & keluhan lanjutan korban berbahasa Indonesia** (`intent_ojk_regulator_contact` seperti *"nomer wa satgas ojk tidak dapat dihubungi"* yang menjelaskan bahwa WA OJK `081-157-157-157` hanya menerima chat teks + telepon `157` + Portal IASC `https://iasc.ojk.go.id`, `intent_ewallet_dispute`, `intent_family_victim`, `intent_check_account_number`, `intent_unreachable_contact` seperti *"nomor nya tidak bisa dihubungi"* / *"call center sibuk"*, `intent_recovery_chance`, `intent_police_report`, `intent_next_steps`, `intent_ktp_leak`, `intent_account_hijack`, `intent_pinjol_terror`, `intent_advance_fee`, `intent_extortion_romance`, `intent_shopping_cod`, `intent_apk_symptoms`, `intent_fake_recovery_service`, `intent_gratitude`, `intent_general_consultation`, serta triage bank BCA/Mandiri/BRI/BNI/BSI/DANA, APK, dan OTP).
   - Sinkronisasi state kontekstual (`id` dan `node_id` selalu identik) sehingga saat pengguna berada di simpul darurat (mis. `trf_bca` atau `otp_emergency`) dan menanyakan kendala lanjutan, asisten **tidak pernah** mereset state ke `root` dan **tidak pernah** menampilkan pesan dingin *"Belum ditemukan tanda scam (Skor Risiko: 0/100)"*.
   - **Integrasi Browser Built-in Gemini Nano AI (`window.ScamGakBrowserAI`)**: Menggunakan Chrome Prompt API lokal (`window.LanguageModel` / `window.ai.languageModel` di [`public/assets/js/assistant.js`](public/assets/js/assistant.js)) untuk pengayaan empati percakapan secara on-device tanpa ketergantungan API eksternal berbayar dan 100% patuh Strict CSP.
   - Bilah input `.chat-input-bar` terintegrasi dengan tombol pilihan cepat (*quick chips*), auto-scroll, proses mengetik satu per satu ala WhatsApp (`"Sedang mengetik pesan..."` pada header dan gelembung indikator `.chat-typing-indicator` sebelum tiap gelembung pesan/kartu), animasi masuk `@keyframes chatSlideUp` (`0.32s`), dan fallback 100% No-JS (PRG 303).
   - Dilengkapi project skills khusus di `.agents/skills/`: `indonesian-scam-nlu-triage` dan `native-php-mvc-craft`.
   - Terverifikasi 0 anti-pattern Impeccable (desktop & mobile) dan CSS terkompilasi 24.946 bytes (< 25 KB).
6. **Tugas Tersisa**:
   - Pengujian HP fisik melalui IP LAN (`http://192.168.101.6:8000`).
   - Persiapan staging / hosting publik (`storage/.htaccess` sudah aktif `Require all denied`).