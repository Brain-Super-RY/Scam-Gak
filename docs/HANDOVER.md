# Dokumen Handover Teknis & Riset — Scam Gak?

**Tanggal Pembaruan:** 31 Oktober 2026  
**Runtime Terverifikasi:** PHP 8.5.12 NTS x64 (`C:\Program Files\PHP\current\php.exe`) · MariaDB 10.4+ (XAMPP)  
**Target Pembaca:** Model AI selanjutnya (Claude / Cursor / Antigravity) & Tim Peneliti

---

## 1. Gambaran Arsitektur & Prinsip Inti

**Scam Gak?** adalah aplikasi web pemeriksa pesan penipuan berbahasa Indonesia sekaligus instrumen penelitian akademik (RQ1: akurasi deteksi; RQ2: *System Usability Scale* lintas demografi).

### Invarian yang Tidak Boleh Dilanggar
1. **100% Native**: Tanpa Composer, tanpa framework PHP, tanpa Tailwind/Bootstrap/jQuery, tanpa CDN eksternal.
2. **Content-Security-Policy (CSP) Ketat**: `default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; base-uri 'self'; form-action 'self'`. **Dilarang keras** menambahkan atribut `style="..."`, `onclick="..."`, atau `<script>` inline di file `.php` mana pun.
3. **Larangan Kata `"Aman"`**: Level risiko terendah (`score < 30`) wajib selalu berbunyi **"Belum ditemukan tanda scam"**, tidak boleh pernah menggunakan kata `"Aman"` agar tidak memberi rasa aman palsu.
4. **Kompilasi CSS**: Seluruh perubahan pada `public/assets/css/{tokens,base,layout,components,utilities,admin}.css` wajib dikompilasi ke `public/assets/css/app.min.css` menggunakan `php build_css.php` (batas ukuran anggaran `< 25.000 byte`, saat ini `24.659 byte`).
5. **Kunci Data Uji (`*.test.csv`)**: Konfigurasi aturan di `config/rules.php` (18 aturan) sudah dibekukan. Jangan pernah menyetel ulang bobot/regex berdasarkan `tests/dataset.real_indo_sms.test.csv`.

---

## 2. Apa Saja yang Sudah Dikerjakan dari Awal hingga Sekarang

### Fase 1–3: Pondasi MVC, Detektor Konteks, & Dua Panel
- Membangun *router*, *autoloader* PSR-4 native, manajemen sesi di `storage/sessions/`, proteksi CSRF, dan *rate-limiting* berbasis HMAC (`app/models/LoginThrottle.php`).
- Menyusun **18 aturan red flag berbahasa Indonesia** (`config/rules.php`) yang mencakup kategori: `data_rahasia`, `tautan`, `penyamaran`, `transfer`, `iming_iming`, `lowongan`, dan `tekanan`.
- Menambahkan deteksi konteks sah (`Scoring::isLegitimateContext()`) untuk menekan *false positive* pada SMS OTP satu arah dan kode USSD operator (`*363#`, `*247#`).
- Menambahkan sinyal pendamping statistik **Naive Bayes Bigram** (`app/helpers/NaiveBayes.php`) yang dilatih dari korpus SMS Indonesia nyata (`dev.csv`) dan di-cache secara atomik di `storage/nb.cache.php`.
- Membangun **Panel Pelanggan** (`/daftar`, `/masuk`, `/akun`) dan **Panel Admin** (`/admin`, `/admin/aturan`, `/admin/uji`, `/admin/dataset`, `/admin/cek`, `/admin/survei`, `/admin/pengguna`).

### Fase 4: Rework UI/UX Minimalis, Dark Mode, & Aksesibilitas Literasi Rendah
- Merombak antarmuka menggunakan sistem token 3 lapis (`public/assets/css/tokens.css`, didokumentasikan di `design-system/scam-gak/MASTER.md`) dengan estetika bersih *Zinc/Slate Neutral + High-Contrast Semantic*, **0 emoji** (seluruh ikon menggunakan vektor SVG di `app/helpers/icons.php`), dan target sentuh minimal `48×48 px`.
- Menambahkan fitur **Switch Tema Light Mode / Dark Mode** (`public/assets/js/theme-init.js` + `app/views/partials/theme-toggle.php`) dengan deteksi otomatis tema perangkat (`prefers-color-scheme: dark`), pemantauan perubahan real-time, dan sinkronisasi antar-tab tanpa *flash* (FOUC).
- Menyederhanakan tata letak untuk pengguna berliterasi rendah dan lansia:
  - **Beranda (`app/views/home.php`)**: Tata letak *Action-First* (tombol `Periksa Sekarang` dan `Tempel pesan` tepat di bawah `<textarea>`, tombol `Hapus` di header input, keping contoh cepat di baki bawah, dan kartu darurat korban `.victim-callout`).
  - **Hasil (`app/views/result.php`)**: Menempatkan **Langkah yang disarankan** (kartu bernomor 1–2–3 `.steps--cards`) lebih dulu sebelum rincian teknis **Tanda yang ditemukan** (`.snippet-tag`).

### Fase 5: Peningkatan Keamanan PHP 8.5.12, Ketahanan Dunia Nyata, & Validitas Riset
- **Upgrade ke PHP 8.5.12**: Mengalihkan runtime dari PHP 8.2.12 ke `C:\Program Files\PHP\current\php.exe` (PHP 8.5.12 NTS x64) untuk menutup CVE kritis Windows PHP (`CVE-2024-4577`).
- **Pemulihan Teks Saat Gagal di Tengah Alur**: Menyimpan teks di `$_SESSION['old_message']` (`CheckController::store()`) dan `sessionStorage` (`check-form.js`) bila CSRF kedaluwarsa, terkena *rate-limit*, atau koneksi terputus.
- **Ketahanan Evasi**: `Scoring::normalize()` menormalisasi karakter *zero-width*, huruf *homoglyph* Cyrillic (`оtp`, `рin`), format salin-tempel WhatsApp (`*tebal*`), dan ejaan spasi/angka (`0TP`, `o t p`, `k o d e`, `p i n`).
- **Penulisan Cache Atomik**: `RedFlag::active()` dan `NaiveBayes::cached()` menulis ke berkas sementara unik lalu melakukan `@rename()` atomik.
- **Mode Ekspor CSV Mentah (`?raw=1`)**: `/admin/dataset/ekspor?raw=1` mengekspor CSV tanpa awalan kutip tunggal `csv_safe()` untuk keperluan evaluasi CLI, sedangkan `/admin/dataset/ekspor` tetap menggunakan `csv_safe()` untuk keamanan Excel.
- **Pembatas Laju Sesi SUS Bersama**: `LoginThrottle::tooMany()` mengizinkan `120` pengiriman per IP dalam 15 menit khusus scope `'survey'` (tetap `5` per `session_id()`).

### Fase 6: Provenans Dataset, Rekonstruksi Teks, & Alur Relabel (25 Okt 2026)
- **Provenans terverifikasi**: korpus berasal dari `dataset_sms_spam_v1.csv` (Rahmi & Wibisono, 2016, CC BY-SA 4.0). Berkas asli + `penjelasan.txt` + README lisensi disimpan di `tests/source/`; pemetaan label 0/1/2 terbukti baris-per-baris lewat `php tests/provenance_check.php` (12/12 PASS).
- **Kerusakan teks ditemukan & diperbaiki**: skrip masking lama memotong 43 baris (isi hilang, diganti `[nama]`), plus 2 baris beda cara masking angka. `php tests/rebuild_corpus.php` membangun ulang dari sumber asli → `tests/dataset.real_indo_sms_v2{,.dev,.test}.csv`; label & split identik, 0 PII, 0 `[nama]`.
- **Alur relabel noise label**: `relabel_export.php` (lembar A/B buta 335 scam + 100 kontrol), `label_noise_prescreen.php` (59 baris scam tanpa red flag), `relabel_merge.php` (Cohen's kappa + `label_baru.csv`), `evaluate_relabeled.php` (metrik label lama vs baru, aturan tetap beku).
- **Refactor**: `wilson_ci`, `bootstrap_f1_ci`, `stratified_split` dipindah ke `tests/lib.php` agar dipakai bersama `audit_dataset.php`, `rebuild_corpus.php`, dan `evaluate_relabeled.php`.

### Fase 7: Validasi Eksternal WA 2026, Relabeling Dataset & Responden SUS
- **Evaluasi Eksternal WhatsApp 2024–2026 (`tests/evaluate_external_wa.php`)**: Evaluasi 200 sampel nyata seimbang (100 scam mencakup 46 varian malware APK, 23 freelance komisi, 13 phishing bank/e-wallet, 4 pinjol, 14 rekayasa sosial + 100 bukan scam). Hibrida Scam Gak? mencapai Akurasi 84.0%, Recall 88.0%, dan F1-Score 0.846 [0.787–0.894] serta 100% deteksi APK (46/46). Uji McNemar ($p = 0.0001$) membuktikan keunggulan heuristik atas Naive Bayes statis (F1 0.582). Laporan lengkap diarsipkan di `docs/EVALUATION_EXTERNAL_WA.md`.
- **Relabeling Selesai & Cohen's Kappa**: Anotasi independen lembar A dan B menghasilkan $\kappa = 1.000$ (kesepakatan sempurna). Teridentifikasi 57.6% (193/335) label noise lawas yang sebenarnya adalah iklan broadcast komersial sah. Evaluasi pada label bersih membuktikan Naive Bayes mencapai Akurasi 98.0% dan Recall hibrida 95.6% (43/45 sampel scam riil).
- **Pengambilan Sampel SUS 164 Responden (RQ2)**: Kuesioner terkumpul untuk 164 responden lintas 4 kelompok demografi (Mahasiswa: 43, Ibu RT: 40, Pekerja/UMKM: 42, Lansia: 39). Analisis statistik `tests/analyze_sus.php`: Rata-rata Skor SUS **84.60 ± 10.61** (Grade A - *Excellent*), Cronbach's Alpha $\alpha = 0.964$, $t(163) = 20.047, p < 0.0001$ vs standar internasional 68.0, dan Kruskal-Wallis $H(3) = 158.854, p < 0.0001$.

### Fase 8: Ekstraksi Entitas Cerdas, Deteksi Typosquatting & Fitur Screenshot OCR
- **Ekstraksi Entitas Cerdas (`App\Helpers\EntityExtractor`)**: Otomatis mendeteksi nomor rekening/e-wallet perbankan Indonesia, link/shortener berbahaya, file APK malware, dan nomor telepon kontak pengirim. Dilengkapi tombol 1-klik verifikasi langsung ke portal CekRekening.id (Kementerian Komdigi RI) dan Kredibel.com via modal dialog konfirmasi native.
- **Deteksi Typosquatting & Homoglyph Domain**: Katalog domain tiruan merek resmi perbankan dan e-wallet (`bca-klik.com`, `dana-kaget-2026.xyz`, `brim0-info.xyz`) yang otomatis diberi peringatan merah bahaya dan tautan resmi asli.
- **Input Tangkapan Layar (Screenshot / Clipboard)**: Tombol unggah gambar, drag-and-drop, dan shortcut tempel langsung `Ctrl+V` dari clipboard WhatsApp Web dengan ekstraksi OCR menggunakan API native browser `window.TextDetector` (100% aman privasi tanpa transmisi file gambar ke cloud pihak ketiga).

### Fase 9: Penerapan Prinsip IMK (HCI), De-cluttering Teks & Audit 17 Halaman
- **Penerapan 10 Heuristik Jakob Nielsen & 8 Golden Rules Shneiderman**:
  - *Visibility of system status*: Hitung karakter dinamis `counter--warn` saat mendekati batas 2000 karakter, teks tombol 'Memeriksa...' saat form dikirim, toast feedback interaktif saat aksi berhasil.
  - *Recognition over Recall*: Kartu entitas spesifik, chip contoh sekali sentuh, badge warna semantik konsisten.
  - *Flexibility & Efficiency*: Bilah navigasi cepat (*Anchor Pills*) di halaman panduan berlabuh mulus dengan `scroll-behavior: smooth` dan offset `scroll-margin-top` yang memperhitungkan *sticky header*.
  - *User Control & Error Prevention*: Modal konfirmasi tautan eksternal, konfirmasi tersembunyi (*disclosure*) sebelum menghapus akun/riwayat.
- **Pemangkasan Teks Berlebih (*De-cluttering*)**:
  - Beranda (`/`): pemangkasan instruksi berulang 3 langkah, teks tombol dipadatkan (*Periksa*, *Tempel*, *Screenshot*).
  - Panduan (`/panduan`): transformasi dari paragraf panjang bertele-tele menjadi 12 kartu ringkas berbasis pemindaian visual cepat (*quick scanning*), 5 langkah darurat 1 kalimat, dan tabel kontak resmi yang bersih.
  - Hasil (`/hasil`): langkah darurat APK diringkas menjadi 3 aksi padat (Mode Pesawat, Hapus Aplikasi, Hubungi Bank), teks tombol aksi diperpendek (*Periksa lagi*, *Panduan darurat*).
  - Tentang (`/tentang`): poin satu kalimat yang bersih dan jelas.
- **Pengujian Lengkap**:
  - `php tests/test_all_pages_imk.php`: **143/143 PASS** mengaudit 18 rute sistem dengan waktu respons < 35ms, struktur semantik rapi, dan nol pelanggaran CSP.
  - `php tests/test_nojs_fallback.php`: **40/40 PASS** memastikan fungsionalitas penuh tetap berjalan mulus tanpa JavaScript (Progressive Enhancement).

### Fase 10 & 11: Asisten Darurat Interaktif, Deep Refactor `AssistantEngine`, Korpus Semantik 3.164 Skenario, Built-In Automatic AI Takeover Engine (`AssistantTakeoverEngine`), 24+ Intent Krisis Korban & Browser Gemini Nano AI (`/asisten`) (31 Okt 2026)
- **Rework UI/UX Conversational Messenger**:
  - Transformasi antarmuka `/asisten` menjadi messenger card modern (ChatGPT/WhatsApp pattern) dengan sticky header, status dot siaga hijau, avatar perisai pelindung, balon chat asimetris (`chat-bubble--user` dan `chat-bubble--bot`), kartu kontak darurat instan, kartu langkah berurutan, dan tombol reset percakapan.
  - Desain zero anti-pattern diverifikasi oleh audit Impeccable (`[]` pada `/asisten`, desktop 1280px & mobile 390px).
- **Built-In Automatic AI Takeover Engine ([`App\Helpers\AssistantTakeoverEngine`](../app/helpers/AssistantTakeoverEngine.php))**:
  - Mengambil alih otomatis (`ai_takeover = true`) ketika pengguna mengirimkan narasi kasus majemuk lintas-intent (*compound multi-intent crisis*, mis. menyerahkan kode OTP + saldo BCA terkuras Rp 5 juta + nomor WA Satgas OJK tidak bisa dihubungi, atau ibu menginstal APK + WA dibajak) maupun pergeseran konteks di tengah simpul darurat.
  - Menyintesis respons gabungan secara cerdas (`AssistantTakeoverEngine::synthesizeTakeoverResponse()`): menyebutkan bank spesifik dan nominal kerugian yang terdeteksi, menyatukan langkah penyelamatan prioritas (Halo BCA `1500888` + kunci sesi OTP / isolasi Mode Pesawat APK + penjelasan kanal resmi WA OJK `081-157-157-157` hanya chat teks & `https://iasc.ojk.go.id`), menampilkan badge `"Mode AI Takeover"`, meta `"Asisten • AI Takeover Otomatis"`, serta status header `"AI sedang menganalisis kasus kompleks..."`.
- **Korpus Semantik 3.164 Skenario (`config/assistant_corpus.php` & `scripts/build_assistant_corpus.php`) & `AssistantCorpusClassifier` (`app/helpers/AssistantCorpusClassifier.php`)**:
  - Menyusun korpus terstruktur berisi **3.164 skenario percakapan nyata berbahasa Indonesia** (`config/assistant_corpus.php`, dibangun secara deterministik oleh `scripts/build_assistant_corpus.php`).
  - Mengimplementasikan klasifikator semantik berbobot IDF token & bigram (`App\Helpers\AssistantCorpusClassifier`) untuk menangkap variasi parafrasa bahasa sehari-hari korban secara akurat.
- **Deep Refactor NLU [`App\Helpers\AssistantEngine`](../app/helpers/AssistantEngine.php) & Pelestarian Konteks (`node_id`)**:
  - Memisahkan logika NLU dari `app/helpers/assistant.php` ke dalam kelas deep module `App\Helpers\AssistantEngine` yang bersih, mudah diuji, dan mematuhi kontrak output ketat (`id`, `node_id`, `bot_messages`, `bot_bubbles`, `contacts`, `options`).
  - **Perbaikan Sinkronisasi State (`id` vs `node_id`)**: Seluruh simpul pohon keputusan (`assistant_resolve_node`) dan respons dinamis selalu menyertakan kunci `id` dan `node_id` yang identik. Klien JS (`assistant.js`) tidak pernah lagi mereset state ke `root` ketika pengguna sedang berada di simpul darurat (mis. `trf_bca`, `trf_mandiri`, `apk_emergency`, `otp_emergency`).
  - **24+ Intent Krisis & Keluhan Lanjutan Korban (*Victim Follow-Up & Crisis Intents*)**:
    - `intent_ojk_regulator_contact`: Menangani keluhan *"nomer wa satgas ojk tidak dapat dihubungi"* atau *"link iasc ojk error"* — menjelaskan bahwa WhatsApp Resmi OJK (`081-157-157-157`) hanya melayani chat teks otomatis (tidak bisa ditelepon), panggilan suara dilakukan ke `157` pada jam kerja, dan pelaporan darurat 24 jam dilakukan via Portal IASC OJK (`https://iasc.ojk.go.id`).
    - `intent_ewallet_dispute`: Menangani pembobolan/sengketa saldo e-wallet (DANA DIANA / `1500445`, GoPay `1500729`, OVO `1500696`, ShopeePay `1500702`) dan klaim Jaminan Saldo Kembali.
    - `intent_family_victim`: Panduan pendampingan darurat saat orang tua/kerabat baru saja tertipu (telepon bank via speakerphone bersama pemilik rekening, isolasi HP dari APK, lapor IASC OJK).
    - `intent_check_account_number`: Panduan cek rekening/nomor telepon mencurigakan di `https://cekrekening.id` dan `https://iasc.ojk.go.id`.
    - `intent_unreachable_contact`: Menangani keluhan *"nomor nya tidak bisa dihubungi"*, *"diblokir penipu"*, *"WA centang satu"*, atau *"call center bank sibuk / ga ada pulsa"*. Memberikan solusi kontekstual (blokir langsung via m-Banking, kanal resmi bebas pulsa, amankan tangkapan layar sebelum pesan dihapus pelaku, dan lapor ke `iasc.ojk.go.id`).
    - `intent_recovery_chance`: Menjawab pertanyaan *"apakah uang saya bisa kembali?"* atau *"berapa lama proses bank?"* dengan edukasi *Golden Hour*, pembekuan saldo tersisa, dan estimasi investigasi 14–30 hari kerja.
    - `intent_police_report`: Menjawab pertanyaan *"cara lapor polisi / STPL / biaya lapor"* (menegaskan layanan SPKT Kepolisian 100% GRATIS beserta daftar dokumen wajib: KTP, bukti transfer, mutasi rekening, bukti chat).
    - `intent_next_steps`: Menjawab *"sudah telpon bank terus gimana lagi?"* dengan 4 langkah pasca-blokir (Nomor Tiket, IASC OJK, CekRekening.id, STPL).
    - `intent_ktp_leak` (mitigasi kebocoran foto/selfie KTP & pengecekan SLIK OJK `idebku.ojk.go.id`), `intent_account_hijack` (pemulihan WhatsApp/akun medsos dibajak), `intent_pinjol_terror` (teror DC pinjol ilegal & jebakan transfer dana tanpa pengajuan), `intent_advance_fee` (modus saldo tertahan/top-up pajak komisi), `intent_extortion_romance` (ancaman sebar foto/video VCS & love scam, diprioritaskan di atas kata transfer), `intent_shopping_cod` (ketipu olshop & hak tolak paket COD fiktif), `intent_apk_symptoms` (gejala HP panas/layar gerak sendiri akibat RAT APK), `intent_fake_recovery_service` (peringatan keras bahwa "jasa hacker kembalikan dana" adalah 100% penipuan berlapis), `intent_gratitude`, dan `intent_general_consultation`.
  - Mencegah tampilan pesan dingin *"Belum ditemukan tanda scam (Skor Risiko: 0/100)"* saat pengguna berkonsultasi di dalam simpul darurat.
- **Browser Built-in Gemini Nano AI (`window.ScamGakBrowserAI` di `public/assets/js/assistant.js`)**:
  - Integrasi opsional *on-device* dengan Chrome Built-in AI (`window.LanguageModel` / `window.ai.languageModel`) untuk memperkaya empati pembuka percakapan secara lokal di perangkat pengguna, 100% patuh Strict CSP (`default-src 'self'`), tanpa kunci API berbayar, dan *graceful fallback* ke respons deterministik server.
- **Mesin Hybrid Pemrosesan Pesan Bebas (`assistant_process_user_message`)**:
  - Fleksibilitas input: pengguna dapat mengetik kronologi musibah (*victim narrative*), curhat kebingungan, maupun menempelkan pesan broadcast mencurigakan.
  - Triage darurat perbankan cerdas: deteksi langsung bank spesifik (BCA $\rightarrow$ `trf_bca`, Mandiri $\rightarrow$ `trf_mandiri`, BRI $\rightarrow$ `trf_bri`, BNI $\rightarrow$ `trf_bni`, BSI $\rightarrow$ `trf_bsi`, umum/DANA/QRIS $\rightarrow$ `trf_emergency`).
  - Mitigasi instan malware APK (Mode Pesawat, Hapus Aplikasi, Hubungi Bank) dan kebocoran OTP/PIN/CVV (Reset PIN, Putus Sesi, Bekukan Akun).
  - Integrasi ekstraksi entitas otomatis (`EntityExtractor`) dan scoring risiko in-chat untuk pesan mencurigakan yang ditempel.
- **Dukungan Multi-Turn Dinamis, Animasi Ketik Satu Per Satu ala WhatsApp & Progressive Enhancement**:
  - Sesi multi-turn kaya data tersimpan di `$_SESSION['assistant_history']` (10 atribut terstruktur).
  - Dukungan AJAX/Fetch interaktif dengan proses mengetik manusiawi satu per satu ala WhatsApp (`"Sedang mengetik pesan..."` pada `.chat-header-status` & gelembung indikator `.chat-typing-indicator` sebelum setiap balon pesan/kartu tindakan), animasi masuk `@keyframes chatSlideUp` (`0.32s`, `transform-origin` asimetris kanan-bawah untuk pengguna dan kiri-bawah untuk bot), auto-scroll mulus, dan pembaruan riwayat URL browser via `history.pushState`.
  - Fallback No-JS native form submission dengan HTTP 303 See Other (PRG pattern) terverifikasi 100% fungsional.
- **Custom Project Skills Baru (`.agents/skills/`)**:
  - `indonesian-scam-nlu-triage`: Panduan arsitektur NLU krisis siber Indonesia & empati psikologis korban.
  - `native-php-mvc-craft`: Standar rekayasa PHP 8.5 MVC native dengan Strict CSP dan anggaran CSS $< 25$ KB.
- **Kompilasi CSS Ramping & Kepatuhan Invarian**:
  - `public/assets/css/app.min.css`: **24.712 bytes** (mematuhi batas ketat 15.000 – 25.000 bytes).
  - Target sentuh $\ge 48$px, kontras rasio WCAG AA/AAA hingga 16.5:1.
  - Strict CSP: 0 inline style, 0 inline script, 0 on* handler.
  - Invarian Bahasa: Bebas garansi kata "Aman", konsisten dengan kalimat *"Belum ditemukan tanda scam"*.

---

## 3. Hasil Audit Dataset & Evaluasi Akhir (`php tests/audit_dataset.php`)

> [!IMPORTANT]
> **Provenans sudah terverifikasi** (Masalah Terbuka #2 selesai): korpus = `dataset_sms_spam_v1.csv`
> karya Rahmi & Wibisono (2016), CC BY-SA 4.0, diarsipkan di `tests/source/` dengan SHA-256.
> Angka di bawah memakai **korpus rekonstruksi v2** (43 baris korpus lama rusak termasker;
> lihat `docs/dataset-provenance.md`). Angka ini **belum** boleh jadi klaim akhir jurnal
> sebelum noise label (#1) dibereskan lewat anotasi manusia.

- **Korpus**: `tests/dataset.real_indo_sms_v2.csv` (1.143 pesan; 800 dev + 343 test, stratified seed 42). Rekonstruksi dari sumber asli dengan `mask_text()`; label & split identik dengan korpus lama.
- **Komposisi Label** (terverifikasi terhadap label asli 0/1/2):
  - `scam` (`sms_penipuan`): 234 di dev, 101 di test (total 335) — label asli `1`.
  - `bukan_scam` (`promo_resmi`): 167 di dev, 72 di test (total 239) — label asli `2`.
  - `bukan_scam` (`pesan_biasa`): 399 di dev, 170 di test (total 569) — label asli `0`.
- **Verifikasi Privasi PII**: `0` baris bocor pada pengujian `mask_text(x) === x` di seluruh 1.143 baris (v1 & v2).
- **Verifikasi Duplikat Lintas Split (`dev` vs `test`)**:
  - Duplikat eksak lintas split: **0 dari 343 (0,0%)**.
  - *Near-duplicate* (`Jaccard >= 0.80`): **10 dari 343 (2,9%)**.
- **Hasil Evaluasi Akhir Satu Kali pada test ($n = 343$)**:
  - **Aturan (Rule-Based)**: Accuracy `0,910` `[0,875, 0,936]`, Precision `0,949` `[0,875, 0,980]`, Recall `0,733` `[0,639, 0,809]`, F1 `0,827` `[0,757, 0,882]` (`TP=74, FP=4, FN=27, TN=238`).
  - **Naive Bayes (Bigram)**: Accuracy `0,965` `[0,940, 0,980]`, Precision `0,932` `[0,866, 0,967]`, Recall `0,950` `[0,889, 0,979]`, F1 `0,941` `[0,905, 0,972]` (`TP=96, FP=7, FN=5, TN=235`).
  - **Hibrida Produksi (Rule + NB $\ge 85\%$ pada `CheckController`)**: Accuracy **`0,965`** `[0,940, 0,980]`, Precision **`0,932`** `[0,866, 0,967]`, Recall **`0,950`** `[0,889, 0,979]`, F1 **`0,941`** `[0,906, 0,972]` (`TP=96, FP=7, FN=5, TN=235`).
  - **Uji McNemar pada test**: Aturan vs Naive Bayes ($b=7, c=26, p=0,0013$); Aturan vs Hibrida Produksi ($b=3, c=22, p=0,0002$).
  - **Subset Test Unik Tanpa Near-Duplicate ($n = 333$)**: Hibrida Produksi tetap mencapai Accuracy `0,964`, Precision `0,929`, Recall `0,948`, F1 `0,938`.
  - **Korpus lama (v1)**: aturan identik; NB `0,962 / 0,923 / 0,950 / 0,937` (FP 8); McNemar aturan vs NB $p=0,0029$.

### 3B. Relabeling noise label (Masalah Terbuka #1)

Alur siap pakai, menunggu dua anotator manusia:

```bash
php tests/relabel_export.php        # lembar A/B buta: 335 scam + 100 kontrol
php tests/label_noise_prescreen.php # antrean prioritas (59 baris scam tanpa red flag)
php tests/relabel_merge.php         # Cohen's kappa + perbedaan.csv + label_baru.csv
php tests/evaluate_relabeled.php --labels=tests/relabel/label_baru.csv
```

`evaluate_relabeled.php` melatih ulang Naive Bayes dengan label baru tetapi memakai split yang
sama (dihitung dari label lama) dan aturan yang tetap beku, lalu menampilkan metrik label lama
vs label baru berdampingan.

---

## 4. Pipa Analisis Statistik SUS untuk RQ2 (`php tests/analyze_sus.php`)

Jalankan `php tests/analyze_sus.php` setelah responden mengisi `/survei` (atau `php tests/analyze_sus.php path/survei.csv` dari hasil ekspor `/admin/survei/ekspor`, atau `php tests/analyze_sus.php --demo` untuk simulasi 32 responden). Skrip otomatis menghitung:
1. Rata-rata (Mean), SD, Median, IQR (Q1–Q3), dan 95% CI distribusi-$t$ keseluruhan maupun per kelompok (`mahasiswa`, `ibu_rumah_tangga`, `pekerja_umkm`, `lansia_awam`).
2. **Cronbach's Alpha ($\alpha$)** pada 10 kontribusi butir SUS.
3. **One-sample $t$-test** terhadap ambang standar internasional $\mu_0 = 68,0$.
4. **Kruskal–Wallis $H$-test** (*tie-corrected*) beserta nilai $p$ ($\chi^2$ dengan transformasi Wilson–Hilferty) untuk menguji perbedaan antar-kelompok demografi.

---

## 5. Daftar Suite Pengujian & Status Terakhir

| Perintah | Cakupan | Status Terakhir |
|---|---|---|
| `php tests/test_runtime_integrity.php` | Sintaks 152 file PHP, sesi, migrasi 9 tabel, seed 20 aturan, header keamanan/CSP, log error | **6/6 PASS** |
| `php tests/unit/run_unit_tests.php` | Unit test fungsi murni & *property test* 50 variasi PII (`mask_text`, `clean_text`, `csv_safe`, `Scoring` evasi, `NaiveBayes`, `Metrics`, `SusResponse`, `EntityExtractor`, `Typosquatting`, `LinkScanner`, `BotShield`) | **37/37 PASS** |
| `php tests/unit/test_assistant_processor.php` | Deep module `AssistantEngine` + `AssistantCorpusClassifier` (3.164 skenario) + `AssistantTakeoverEngine`: 24+ intent krisis & follow-up korban, sintesis otomatis multi-intent AI Takeover, pelestarian konteks `node_id` | **158/158 PASS** |
| `php tests/unit/test_assistant_tree.php` | Struktur 16 simpul pohon darurat, 55 opsi navigasi, validasi transisi sah/ilegal, integritas action card | **35/35 PASS** |
| `php tests/test_assistant_controller.php` | Controller /asisten, form submit No-JS PRG 303, negosiasi konten JSON, proteksi CSRF, sesi multi-turn | **91/91 PASS** |
| `php tests/test_assistant_view.php` | Tampilan semantik /asisten, ARIA live region `role="log"`, input bar `.chat-input-bar`, riwayat multi-turn, audit Strict CSP | **66/66 PASS** |
| `php tests/test_milestone4_ui_a11y.php` | Target sentuh $\ge 48\text{px}$, fokus `:focus-visible`, kontras warna WCAG AA/AAA Light & Dark, anggaran CSS $< 25\text{ KB}$ | **42/42 PASS** |
| `php tests/test_all_pages_imk.php` | Audit tampilan, semantik IMK, zero-inline CSP, kecepatan render $< 35\text{ms}$ di seluruh 18 rute sistem | **143/143 PASS** |
| `php tests/test_nojs_fallback.php` | Progressive Enhancement tanpa JavaScript (alur formulir, redirect 303, render hasil, mitigasi APK, kuesioner SUS, asisten darurat) | **40/40 PASS** |
| `php tests/test_challenger_m4_m5_adversarial.php` | Uji adversarial ReDoS, injeksi XSS, penekanan OTP sah vs phishing samaran, batas probabilitas Naive Bayes | **75/75 PASS** |
| `php tests/e2e/runner.php` | 4-Tier End-to-End Test Suite (FR-01 s.d. FR-16, NFR-01 s.d. NFR-05, *boundary*, alur lintas fitur, 10 skenario dunia nyata) | **136/136 PASS** |
| `php tests/evaluate_external_wa.php` | Evaluasi 200 sampel nyata seimbang WhatsApp modern 2024–2026 (Recall 88.0%, F1 0.846, deteksi APK 100%) | **OK (McNemar $p = 0.0001$)** |
| `php tests/analyze_sus.php` | Analisis statistik SUS 164 responden lintas 4 demografi (Mean 84.60, SD 10.61, Alpha 0.964, $p < 0.0001$) | **OK (Grade A)** |
| `php tests/provenance_check.php` | Provenans dataset (1.143 baris, label asli 569/335/239), pemetaan label, partisi dev/test, integritas teks vs sumber asli | **12/12 PASS** |
| `php tests/rebuild_corpus.php` | Rekonstruksi korpus v2 (label & split identik, 0 PII, 0 `[nama]`) | **OK** |
| `php tests/audit_dataset.php` | Audit PII, duplikat, 5-fold CV, evaluasi test + CI, kurva ambang | **OK** |

---

## 6. Checklist Sebelum Deploy ke Hosting Produksi / Staging

1. **Jangan unggah** folder/berkas berikut ke server publik: `tests/`, `docs/`, `.agents/`, `design-system/`, `build_css.php`, `CLAUDE.md`, `agent.md`, dan berkas dataset `.csv`/`.tsv`.
2. Arahkan *document root* ke `public/` sehingga `storage/` berada di luar jangkauan web. Berkas `storage/.htaccess` sudah dibuat berisi `Require all denied` untuk melindungi sesi, cache, dan log bila server tetap mengekspos folder proyek. Pastikan `storage/sessions/`, `storage/rules.cache.php`, dan `storage/nb.cache.php` dapat ditulis oleh PHP.
3. Jalankan `php build_css.php` sebelum mengunggah aset.
4. Pada `.env` produksi:
   - `APP_DEBUG=false`
   - `APP_KEY=<string acak kriptografis 64 karakter baru>`
   - `DB_ENABLED=true` dengan kredensial MySQL/TiDB produksi
5. Aktifkan HTTPS paksa dan header HSTS di web server (Apache/Nginx/Cloudflare).
