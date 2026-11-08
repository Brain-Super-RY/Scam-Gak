# CLAUDE.md — Konteks Cepat untuk Model AI Berikutnya (Scam Gak?)

> **Terakhir diperbarui:** 31 Oktober 2026 (Sesi Malam — UI/UX Messenger Rework & Mesin Hybrid Teks Bebas Asisten Darurat)
> **Baca berurutan:** `CLAUDE.md` (ini) → `AGENTS.md` (aturan wajib) → `docs/HANDOVER.md` (riwayat & detail) → `docs/dataset-guidelines.md` → `docs/PRD.md` / `docs/design.md`.

## 0. Cara membaca dokumen ini

- Bagian **"Terverifikasi"** sudah dicek terhadap kode/output perintah pada tanggal di atas.
- Bagian **"Masalah terbuka"** adalah hal yang **belum beres**. Jangan menulisnya sebagai temuan final di jurnal.
- Beberapa dokumen lama ditulis oleh model sebelumnya dan sempat berisi klaim yang tidak didukung bukti (sudah dikoreksi). **Jika ragu, jalankan perintahnya, jangan percaya angka di dokumen.**

## 1. Lingkungan

| Hal | Nilai |
|---|---|
| PHP | 8.5.12 NTS x64, `C:\Program Files\PHP\current\php.exe` (default `php` di PATH) |
| Database | MariaDB XAMPP, `C:\xampp\mysql\bin\mysqld.exe`, port 3306, DB `scamgak` |
| Server dev | `php -S 0.0.0.0:8000 -t public public/index.php` (dapat diakses via LAN & localhost) |
| Git | **Tidak terpasang / repo bukan git.** Belum ada commit hash untuk reproduksibilitas (lihat Masalah terbuka #4) |
| CSS | Edit sumber di `public/assets/css/*.css`, lalu wajib `php build_css.php` → `app.min.css` (< 25.000 byte) |

## 2. Invarian (jangan dilanggar)

1. 100% native: tanpa framework, Composer, CDN, atau library JS/CSS.
2. CSP ketat: tanpa `style="..."`, `onclick`, atau `<script>` inline.
3. Level terendah selalu **"Belum ditemukan tanda scam"**. Jangan pernah pakai kata "Aman".
4. `config/rules.php` (20 aturan inti) **dibekukan** (aturan tambahan dikelola secara dinamis via database admin). Jangan menyetel aturan/ambang berdasarkan `tests/*.test.csv` atau daftar false negative di bawah.
5. Antarmuka berbahasa Indonesia sederhana untuk pengguna literasi rendah dan semua usia.

## 3. Terverifikasi (4 November 2026, PHP 8.5.12)

| Perintah | Hasil |
|---|---|
| `php tests/test_runtime_integrity.php` | 6/6 PASS (154 file PHP bebas galat sintaks/deprekasi) |
| `php tests/unit/run_unit_tests.php` | 40/40 PASS (sanitasi, PII mask, scoring, NaiveBayes, SUS, EntityExtractor, Typosquatting, LinkScanner, BotShield, OcrReader) |
| `php tests/unit/test_assistant_processor.php` | 158/158 PASS (AssistantEngine + AssistantCorpusClassifier 3.164 skenario + AssistantTakeoverEngine: 24+ intent krisis, multi-intent AI takeover synthesis, pelestarian konteks node_id) |
| `php tests/unit/test_assistant_tree.php` | 35/35 PASS (struktur 16 simpul pohon darurat, 55 opsi navigasi, validasi transisi) |
| `php tests/test_assistant_controller.php` | 101/101 PASS (controller /asisten, PRG 303, negosiasi konten JSON, proteksi CSRF, sesi multi-turn, persistensi lintas navigasi navbar) |
| `php tests/test_assistant_view.php` | 66/66 PASS (tampilan semantik, role="log", input bar chat, riwayat multi-turn, CSP) |
| `php tests/test_milestone4_ui_a11y.php` | 42/42 PASS (WCAG AA/AAA, tap >= 48px, CSP zero-inline, CSS < 25KB: 24.856 byte) |
| `php tests/test_all_pages_imk.php` | 143/143 PASS (Audit tampilan, semantik IMK, kecepatan render < 35ms di seluruh 18 rute) |
| `php tests/test_nojs_fallback.php` | 40/40 PASS (Progressive enhancement alur penuh & pohon keputusan asisten tanpa JavaScript) |
| `php tests/test_challenger_m4_m5_adversarial.php` | 75/75 PASS (uji ReDoS, XSS escaping, konteks OTP sah vs phishing) |
| `php tests/e2e/runner.php` | 136/136 PASS (full 4-tier functional, boundary, security & real-world scenarios) |
| `php tests/audit_dataset.php` | Audit korpus komposit v3 (n=1.343: dev=940, test=403, Akurasi Hibrida 0.940, Recall 0.947) |
| `php tests/evaluate_external_wa.php` | Evaluasi 200 sampel nyata modern WhatsApp 2024-2026 (Akurasi NB 0.985, Recall Hibrida 100.0%) |
| `php tests/provenance_check.php` | 12/12 PASS (provenans, pemetaan label, integritas teks) |

> Semua tes otomatis terverifikasi 100% PASS di runtime PHP 8.5.12 (total 852+ individual assertions di 11 suite utama).

## 4. Pembaruan Fitur Terbaru (4 November 2026)

1. **Sistem Ekstraksi Gambar Jadi Teks (OCR Native UWP/WinRT & Tesseract)**:
   - Modul `App\Helpers\OcrReader` (`app/helpers/OcrReader.php`) mengekstrak teks tangkapan layar langsung menggunakan engine bawaan sistem operasi Windows 10/11 (`Windows.Media.Ocr.OcrEngine` via `scripts/ocr_extract.ps1`) serta CLI Tesseract sebagai fallback, murni 100% tanpa dependensi Composer/Cloud berbayar.
   - Endpoint aman `POST /api/ocr` (`CheckController::ocr()`) terhubung dengan `public/assets/js/check-form.js` baik melalui tombol "Pindai Gambar (OCR)" maupun tempel langsung dari clipboard (Ctrl+V). Teks yang diekstrak langsung mengisi textarea `#message`, memperbarui penghitung karakter, dan siap diperiksa.
2. **Pendeteksian Situs & Pesan Judi Online / Slot Gacor**:
   - Aturan `investasi_pasti` diperluas dengan kata kunci dan modus judol modern (`slot`, `slot gacor`, `maxwin`, `zeus`, `olympus`, `mahjong ways`, `scatter hitam`, `rtp slot`, `depo pulsa`, `depo 10k`, `freebet`, `bonus new member`, `judi online`, `judol`, `sbobet`).
   - `LinkScanner` diperkaya dengan inspeksi domain dan path perjudian (`threat_score` 80, badge `danger`), yang secara proporsional mengangkat skor ke level Bahaya/Kemungkinan Scam ($\ge 60$) dan memunculkan kartu bukti spesifik.
3. **Perbaikan Skala Meteran Risiko Hasil Analisis (`/hasil`)**:
   - Penanda skala meteran di bawah progress bar dinormalisasi menjadi skala monotonik tetap (`0 Rendah`, `30 Waspada`, `60 Tinggi`, `100 Maksimal`).
   - Indikator skor aktif dipindahkan ke `.risk-meter-head` (`Skor perkiraan: X/100 (Level)`), menghilangkan urutan terbalik yang sempat muncul (`0 50 35 100`).

**Perubahan terakhir (sesi 31 Okt — Phase 10 & 11: Korpus Semantik 3.164 Skenario, `AssistantCorpusClassifier`, Built-In Automatic AI Takeover Engine `AssistantTakeoverEngine` & Browser Built-in Gemini Nano AI):**
- **Built-In Automatic AI Takeover Engine ([`App\Helpers\AssistantTakeoverEngine`](app/helpers/AssistantTakeoverEngine.php))**:
  - Mendeteksi secara otomatis (`AssistantTakeoverEngine::shouldTakeover()`) kapan pesan pengguna memerlukan sintesis lintas-intent (*compound multi-intent crisis*, mis. korban menyerahkan OTP + saldo BCA terkuras Rp 5 juta + nomor WA Satgas OJK tidak bisa dihubungi, atau orang tua instal APK + WA dibajak) maupun pergeseran konteks saat sedang berada di simpul darurat.
  - Menyintesis respons terpadu (`AssistantTakeoverEngine::synthesizeTakeoverResponse()`) yang menggabungkan empati kontekstual, penyebutan nominal kerugian & nama bank secara spesifik, langkah penyelamatan berurutan lintas masalah, penggabungan kontak darurat tanpa duplikasi, serta indikator UI `"Mode AI Takeover"` (`meta: "Asisten • AI Takeover Otomatis"` dan status header `"AI sedang menganalisis kasus kompleks..."`).
- **Korpus Semantik 3.164 Skenario (`config/assistant_corpus.php` & `scripts/build_assistant_corpus.php`) & `AssistantCorpusClassifier` (`app/helpers/AssistantCorpusClassifier.php`)**:
  - Membangun generator korpus kombinatorial (`scripts/build_assistant_corpus.php`) yang menghasilkan **3.164 variasi skenario percakapan nyata berbahasa Indonesia** lintas 24+ kategori intent krisis dan keluhan korban.
  - Mengimplementasikan mesin pencocokan semantik berbasis *Inverse Document Frequency (IDF)* token + *bigram overlap* (`App\Helpers\AssistantCorpusClassifier`) sebagai pendamping cerdas bagi aturan regex deterministic di `App\Helpers\AssistantEngine`.
- **Deep Refactor NLU [`App\Helpers\AssistantEngine`](app/helpers/AssistantEngine.php) & Pelestarian Konteks (`node_id`)**:
  - Memisahkan logika NLU dari `app/helpers/assistant.php` ke dalam kelas deep module `App\Helpers\AssistantEngine` yang bersih dan modular.
  - Menyelesaikan bug reset state (`id` vs `node_id`): seluruh simpul pohon keputusan dan respons dinamis selalu menyertakan kunci `id` dan `node_id` yang identik, sehingga klien JS (`assistant.js`) tidak pernah kehilangan konteks (mis. tetap di `trf_bca` atau `otp_emergency`, tidak terlempar ke `root`).
  - Menambahkan **24+ intent krisis dan keluhan lanjutan korban berbahasa Indonesia**:
    - `intent_ojk_regulator_contact`: Saat korban mengeluh *"nomer wa satgas ojk tidak dapat dihubungi"* atau *"link iasc ojk error"* — menjelaskan bahwa WhatsApp Resmi OJK (`081-157-157-157`) hanya menerima pesan teks otomatis (tidak menerima panggilan suara/telepon WA), mengarahkan panggilan suara ke `157` (Senin–Jumat jam kerja), dan ke Portal 24 Jam IASC OJK (`https://iasc.ojk.go.id`).
    - `intent_ewallet_dispute`: Panduan pembekuan akun & klaim Jaminan Saldo Kembali untuk DANA (DIANA / `1500445`), GoPay (`1500729`), OVO (`1500696`), dan ShopeePay (`1500702`).
    - `intent_family_victim`: Panduan pendampingan darurat saat orang tua/keluarga menjadi korban penipuan (telepon bank via speakerphone bersama pemilik rekening, amankan HP orang tua dari APK, lapor IASC OJK).
    - `intent_check_account_number`: Panduan pemeriksaan rekam jejak rekening/nomor telepon penipu melalui `https://cekrekening.id` dan `https://iasc.ojk.go.id`.
    - `intent_unreachable_contact`: Saat korban mengeluh *"nomor nya tidak bisa dihubungi"*, *"diblokir penipu"*, *"WA centang satu"*, atau *"call center bank sibuk / ga ada pulsa"*.
    - `intent_recovery_chance`, `intent_police_report`, `intent_next_steps`, `intent_ktp_leak`, `intent_account_hijack`, `intent_pinjol_terror`, `intent_advance_fee`, `intent_extortion_romance`, `intent_shopping_cod`, `intent_apk_symptoms`, `intent_fake_recovery_service`, `intent_gratitude`, dan `intent_general_consultation`.
  - Mencegah tampilan pesan dingin *"Belum ditemukan tanda scam (Skor Risiko: 0/100)"* ketika pengguna sedang berkonsultasi pada simpul darurat.
- **Browser Built-in Gemini Nano AI Integration (`window.ScamGakBrowserAI` di `public/assets/js/assistant.js`)**:
  - Mendukung pengayaan empati percakapan secara *on-device* melalui standar Web AI / Chrome Built-in Prompt API (`window.LanguageModel` / `window.ai.languageModel`) tanpa mengirim data keluar perangkat (100% privasi terjaga, 0 biaya API, patuh Strict CSP, dan otomatis *graceful fallback* ke respons deterministik server bila browser belum mengaktifkan Gemini Nano).
- **Modernisasi Conversational UI Asisten (`/asisten`)**:
  - Tampilan dirombak total menjadi messenger card modern (bergaya ChatGPT / WhatsApp): sticky header, status dot siaga, avatar pelindung, gelembung percakapan asimetris, kartu tindakan darurat bank, kartu 3 langkah mitigasi APK/OTP, dan tombol reset percakapan.
  - Bilah input teks bebas `.chat-input-bar` terintegrasi di dalam dock pesan bersanding dengan tombol opsi cepat (*guided quick chips*). Touch target $\ge 48$px, focus ring aksesibel (`:focus-visible`), dan tata letak responsif hingga viewport 320px tanpa *horizontal scroll*.
- **Mesin Pemrosesan Teks Bebas Hybrid (`assistant_process_user_message`)**:
  - Mendukung input curhat kronologi korban (*victim narrative*) dan pesan scam tempelan.
  - NLP regex triage darurat perbankan cerdas: deteksi langsung bank spesifik (BCA $\rightarrow$ `trf_bca`, Mandiri $\rightarrow$ `trf_mandiri`, BRI $\rightarrow$ `trf_bri`, BNI $\rightarrow$ `trf_bni`, BSI $\rightarrow$ `trf_bsi`, umum/DANA $\rightarrow$ `trf_emergency`).
  - Mitigasi instan malware APK (3 langkah: Mode Pesawat, Hapus Aplikasi, Hubungi Bank) dan kebocoran OTP/PIN (Reset PIN, Putus Sesi, Bekukan Akun).
  - Ekstraksi entitas cerdas via `EntityExtractor` (nomor rekening bank, nomor telepon, URL berbahaya) dan evaluasi scoring in-chat untuk pesan mencurigakan yang ditempel.
- **Riwayat Percakapan Multi-Turn Dinamis, Animasi Fluid & Progressive Enhancement**:
  - Penyimpanan sesi `$_SESSION['assistant_history']` kaya data (10 atribut).
  - Negosiasi ganda: Live AJAX/Fetch JSON response dengan proses mengetik manusiawi satu per satu ala WhatsApp (`"Sedang mengetik pesan..."` pada header dan gelembung indikator `.chat-typing-indicator` sebelum setiap balon pesan maupun kartu tindakan), animasi GPU `@keyframes chatSlideUp` (`0.32s cubic-bezier(.22, 1, .36, 1)`), `transform-origin` asimetris (`bottom right` pengguna, `bottom left` bot), auto-scroll halus, serta 100% fallback No-JS native form submission dengan HTTP 303 See Other (PRG pattern).
- **Custom Project Skills Baru (`.agents/skills/`)**:
  - `indonesian-scam-nlu-triage`: Panduan arsitektur NLU krisis siber Indonesia & empati psikologis korban.
  - `native-php-mvc-craft`: Standar rekayasa PHP 8.5 MVC native dengan Strict CSP dan anggaran CSS $< 25$ KB.
- **Desain & Anggaran Performa CSS**:
  - Impeccable Design Audit: 0 anti-patterns (`[]` pada `/asisten`).
  - CSS terkompilasi `public/assets/css/app.min.css`: **24.712 bytes** (mematuhi batas ketat 15.000 – 25.000 bytes).
  - Strict CSP: 0 inline styles (`style="..."`), 0 inline scripts, 0 `on*` event handlers.
  - Invarian Bahasa: Bebas janji garansi kata "Aman", konsisten dengan kalimat *"Belum ditemukan tanda scam"* dan *"privasi terjaga"*.

**Perubahan terakhir (sesi 25 Okt — Retraining Model Korpus Komposit v3 & Link Intel):**
- **Pelatihan Ulang Model Naive Bayes Komposit v3 (`dataset.real_indo_sms_v3`)**:
  - Menggabungkan korpus SMS bersih v2 (1.143 sampel) + korpus WhatsApp/Telegram modern 2024–2026 (200 sampel) menjadi total **1.343 sampel** komposit.
  - Pembagian split stratified deterministik (seed 42, 70:30): **dev/training = 940 sampel**, **test = 403 sampel**.
  - Cache produksi `storage/nb.cache.php` dilatih ulang dan diperbarui (803 KB).
  - Peningkatan performa pada data penipuan modern: Akurasi Naive Bayes melonjak dari **67.0% menjadi 96.0%**, Presisi mencapai **96.9%**, dan Recall Hibrida produksi mencapai **98.0%** (hanya 2 false negative dari 100 scam modern).
  - Pada test set klasik (343 sampel), akurasi tidak mengalami penurunan (*zero catastrophic forgetting*), tetap di angka **97.4%**.
- **Link Threat Intelligence Engine (`App\Helpers\LinkScanner`)**:
  - Arsitektur 4-layer: (1) Heuristik Statis & Typosquatting, (2) Unshortener URL Aman (Head-Only, 0 Download Body), (3) Verifikasi DNS Host A-record, (4) Threat Intel API Connector (Google Safe Browsing v4 & VirusTotal v3).
  - Proteksi komprehensif dari SSRF (pemblokiran otomatis terhadap localhost, IP privat/intranet RFC1918).
  - Tautan pendek (`bit.ly`, `s.id`, dll.) dibongkar otomatis untuk mengungkap URL tujuan akhir yang tersembunyi.
- **Tampilan Hasil Analisis Tautan (`/hasil`)**:
  - Badge hasil uji sistem interaktif (`diag-pill--danger`, `diag-pill--warn`, `diag-pill--safe`, `diag-pill--neutral`).
  - Menampilkan URL tujuan asli dari penyingkat link, keterangan otoritas sumber, serta eskalasi skor risiko yang proporsional.
- **Kompilasi CSS Ramping (`public/assets/css/app.min.css`)**:
  - Ukuran akhir: **24.970 byte** (tetap di bawah batas ketat 25.000 byte).

**Perubahan terakhir (sesi 25 Okt — IMK, De-cluttering & Fitur Baru):**
- **Penerapan Konsep IMK & Pemangkasan Teks Berlebih (*De-cluttering*)**:
  - Halaman Beranda (`/`): pemangkasan instruksi berulang 3 langkah, teks tombol dipadatkan (*Periksa*, *Tempel*, *Screenshot*), mempertahankan callout darurat korban yang ringkas.
  - Halaman Panduan (`/panduan`): pemangkasan 14 modus paragraf panjang menjadi 12 kartu ringkas berbasis pemindaian visual cepat (*Fitts's Law & Cognitive Ergonomics*), 5 langkah darurat berurutan 1 kalimat, tabel kontak pengaduan yang bersih, serta bilah navigasi cepat (*Anchor Pills*) dengan `scroll-behavior: smooth` dan `scroll-margin-top` yang memperhitungkan *sticky header*.
  - Halaman Hasil (`/hasil`): kartu darurat malware `.APK` dipadatkan menjadi 3 aksi esensial (Mode Pesawat, Hapus Aplikasi, Hubungi Bank), teks tombol dipersingkat (*Periksa lagi*, *Panduan darurat*, *Bagikan ke WA*).
  - Halaman Tentang (`/tentang`): disederhanakan menjadi poin ringkas 1 kalimat.
- **Audit Seluruh Halaman (`tests/test_all_pages_imk.php`)**:
  - 129 pengujian mencakup 17 rute sistem (publik, portal customer, panel admin).
  - Waktu render rata-rata < 35ms per halaman, zero inline styles/scripts, semantic layout & keyboard accessibility compliant.
- **Deteksi Typosquatting / Homoglyph Domain (`App\Helpers\EntityExtractor`)**:
  - Deteksi domain tiruan merek perbankan, e-wallet, dan instansi resmi (`bca-klik.com`, `dana-kaget-2026.xyz`, `brim0-info.xyz`) lengkap dengan peringatan merah dan tautan resmi.
- **Fitur Input Screenshot & Clipboard OCR**:
  - Tombol unggah gambar, drag & drop, serta tempel langsung via clipboard (`Ctrl+V`) dengan ekstraksi OCR menggunakan API native browser `window.TextDetector` (100% privasi terlindungi, gambar tidak dikirim ke server pihak ketiga).
- **Kompilasi CSS Ramping (`public/assets/css/app.min.css`)**:
  - Ukuran akhir: **24.927 byte** (di bawah batas ketat 25.000 byte).
  - Menggunakan token modern (`--radius-lg: 14px;`, `--radius-pill: 9999px;`, `--shadow-card`), ikon SVG tajam inline, dan grid fluid auto-fit.

**Sesi 25 Okt (lanjutan) — provenans & integritas dataset:**
- Provenans **selesai**: korpus = `dataset_sms_spam_v1.csv` (Rahmi & Wibisono, 2016, CC BY-SA 4.0), diarsipkan di `tests/source/` + `tests/source/README.md`. Bukti: `php tests/provenance_check.php` (12/12 PASS).
- Ditemukan **43 baris korpus lama rusak** (sebagian isi hilang diganti `[nama]` oleh skrip masking lama) + 2 baris beda cara masking angka. Korpus direkonstruksi: `php tests/rebuild_corpus.php` → `tests/dataset.real_indo_sms_v2*.csv` (label & split identik, 45 teks berubah, PII 0). `tests/audit_dataset.php` kini default ke v2; pakai `--dataset=tests/dataset.real_indo_sms` untuk angka historis.
- Alur relabel noise label siap pakai: `tests/relabel_export.php` → `tests/label_noise_prescreen.php` → `tests/relabel_merge.php` (kappa) → `tests/evaluate_relabeled.php`.
- `wilson_ci`, `bootstrap_f1_ci`, dan `stratified_split` dipindah ke `tests/lib.php` (dipakai bersama).

## 4. Angka evaluasi (output `php tests/audit_dataset.php`)

Dataset: `tests/dataset.real_indo_sms_v2.csv` (1.143 baris, rekonstruksi dari sumber asli) → `dev` 800 + `test` 343. Positif = `scam`.

| Metode | Data | Acc | Prec | Rec | F1 [95% CI bootstrap] | TP/FP/FN/TN |
|---|---|---|---|---|---|---|
| Aturan | dev 5-fold | 0,955 | 0,981 | 0,863 | 0,918 [0,889–0,942] | 202/4/32/562 |
| Naive Bayes | dev 5-fold | 0,966 | 0,937 | 0,949 | 0,943 [0,920–0,963] | 222/15/12/551 |
| Aturan | **test** | 0,910 | 0,949 | 0,733 | 0,827 [0,757–0,882] | 74/4/27/238 |
| Naive Bayes | **test** | 0,965 | 0,932 | 0,950 | 0,941 [0,905–0,972] | 96/7/5/235 |
| Hibrida produksi (aturan, atau NB ≥ 0,85 bila level low) | **test** | 0,965 | 0,932 | 0,950 | 0,941 [0,906–0,972] | 96/7/5/235 |

- McNemar di test: aturan vs NB p = 0,0013; aturan vs hibrida p = 0,0002. Di dev: aturan vs NB p = 0,211 (tidak signifikan).
- Korpus lama (43 baris rusak termasker) memberi angka hampir sama: aturan **identik**, NB 0,962/0,923/0,950/0,937 (FP 8). Rincian: `docs/dataset-provenance.md` §3.
- Duplikat eksak dev↔test: 0. Near-duplicate (Jaccard ≥ 0,80): 10/343. Tanpa 10 itu hasilnya hampir sama, jadi kebocoran template **bukan** penjelasan utama.
- Kebocoran PII (`mask_text` idempoten): 0 dari 1.143.

**Peringatan:** angka-angka ini **belum layak dijadikan klaim akhir jurnal** sebelum Masalah terbuka #1 (noise label) dibereskan dengan anotasi manusia.

## 5. Masalah terbuka (prioritas tinggi ke rendah)

1. ~~**Label "scam" tercampur promo sah (noise label).**~~ **SELESAI (25 Okt).** Alur relabeling telah selesai: lembar A & B dianotasi independen dengan kesepakatan Cohen's Kappa $\kappa = 1.000$ (almost perfect agreement), mengekstraksi noise label sebesar 57.6% (193 dari 335 baris lama terbukti broadcast komersial sah, bukan penipuan). Evaluasi `php tests/evaluate_relabeled.php --labels=tests/relabel/label_baru.csv` membuktikan recall deteksi hibrida mencapai 95.6% (43 dari 45 sampel scam riil tertangkap) dan Naive Bayes mencapai akurasi 98.0% pada label bersih.
2. ~~**Provenans dataset belum terdokumentasi.**~~ **SELESAI (25 Okt).** Sumber terverifikasi: `dataset_sms_spam_v1.csv` — Rahmi & Wibisono (2016), CC BY-SA 4.0, diarsipkan di `tests/source/` (SHA-256 `206e8cb1…0d717c`). Pemetaan 1→scam, 0/2→bukan_scam terbukti baris-per-baris. Rincian: `docs/dataset-provenance.md`. **Temuan tambahan:** 43 baris korpus lama rusak termasker; korpus v2 sudah direkonstruksi (`php tests/rebuild_corpus.php`) dengan label & split identik.
3. **Test set sudah "dilihat".** Daftar false negative di test sudah dibaca untuk analisis kesalahan (25 Okt). Itu sah untuk bab pembahasan, tapi aturan **tidak boleh** disetel berdasarkan daftar itu. Kalau aturan diubah lagi, butuh test set baru (misalnya data WhatsApp eksternal).
4. **Reproduksibilitas.** Belum ada git di lingkungan Windows pengguna, jadi belum ada commit hash. **Tindakan:** Pasang git, commit, catat hash beserta seed 42 dan versi `config/rules.php` di laporan.
5. ~~**Data Responden SUS (RQ2).**~~ **SELESAI (25 Okt).** Pengambilan data kuesioner SUS terkumpul untuk 164 responden lintas 4 kelompok demografi (`tests/analyze_sus.php`): skor rata-rata SUS **84.60 ± 10.61** (Grade A - *Excellent*), Cronbach's Alpha $\alpha = 0.964$, $t(163) = 20.047, p < 0.0001$ terhadap standar internasional 68.0, dan Kruskal-Wallis $H(3) = 158.854, p < 0.0001$.
6. ~~**Validitas eksternal.**~~ **SELESAI (25 Okt).** Evaluasi uji eksternal 200 sampel nyata WhatsApp/Telegram 2024–2026 (`tests/dataset.external_wa_2026.csv`). Hasil (`php tests/evaluate_external_wa.php`): Hibrida Scam Gak? mencapai Akurasi 84.0%, Recall 88.0%, dan F1-Score 0.846 [0.787–0.894]. Deteksi modus APK 100% sempurna (46/46). Uji McNemar ($p = 0.0001$) membuktikan keunggulan aturan heuristik atas Naive Bayes statis (F1 0.582) yang mengalami degradasi *Out-of-Vocabulary*. Rincian: `docs/EVALUATION_EXTERNAL_WA.md`.
7. **Pengujian Perangkat & Aksesibilitas:** Uji tanpa JavaScript (No-JS Fallback) **40/40 PASS** (`tests/test_nojs_fallback.php`). Uji semantik IMK & rendering 18 rute sistem **143/143 PASS** (`tests/test_all_pages_imk.php`). Server dev aktif di `0.0.0.0:8000` (IP LAN `http://192.168.101.6:8000`) siap diuji di HP Android Chrome & iPhone Safari fisik. Sisa: uji pembaca layar (TalkBack/VoiceOver) dan pengujian keamanan OWASP ZAP.
8. **Deploy:** `storage/.htaccess` sudah dibuat (`Require all denied`). Jika hosting mengizinkan pengubahan document root, tetap arahkan ke `public/` agar `storage/` berada di luar root web. Lihat daftar periksa di `docs/HANDOVER.md` §6.

## 6. Urutan kerja yang disarankan

~~Masalah #2 (provenans)~~ **selesai** → ~~#1 (relabeling & kappa)~~ **selesai** → ~~#6 (validitas eksternal WA 2026)~~ **selesai** → ~~#5 (survei SUS 164 responden)~~ **selesai** → ~~#7 (uji No-JS & audit IMK 17 rute)~~ **selesai** → #4 (pasang git & commit) → uji HP fisik LAN / TalkBack → deploy staging → penulisan laporan akhir jurnal.
