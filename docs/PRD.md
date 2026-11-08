# PRD — Scam Gak?

**Versi:** 1.2 (Evaluasi Akurasi Hibrida, Analisis SUS 164 Responden, & Asisten Darurat AI Selesai) · **Tanggal:** 2 November 2026 · **Status:** Implementasi & Verifikasi Penuh Selesai (786+ Test Assertions 100% PASS)
**Stack:** HTML5, CSS3 (Light/Dark Mode, CSS < 25KB), Vanilla JavaScript (Zero Dependency, Progressive Enhancement No-JS), PHP 8.5.12, MySQL/MariaDB, semuanya 100% native (tanpa framework, tanpa library/CDN eksternal)

> Lihat `docs/HANDOVER.md` dan `CLAUDE.md` untuk ringkasan status teknis terkini, hasil evaluasi akhir pada `test.csv`, serta langkah kelanjutan riset.

---

## 1. Ringkasan

Scam Gak? adalah website sederhana tempat siapa saja bisa menempelkan pesan, nomor, atau tautan yang mencurigakan, lalu mendapat penilaian risiko (Belum ditemukan tanda scam / Waspada / Kemungkinan scam), alasan dalam bahasa sehari-hari, dan langkah yang disarankan. Tersedia juga panduan "Saya sudah tertipu, harus apa?".

Proyek ini dirancang sebagai **produk sekaligus bahan penelitian jurnal**: akurasi detektor diuji dengan dataset berlabel, dan usability diuji lintas kelompok pengguna.

### Identitas Brand

- **Nama:** Scam Gak? (identifier teknis/domain: `scamgak`, tanpa tanda tanya)
- **Tagline utama:** "Ini scam gak? Tempel, langsung tahu."
- **Tagline alternatif:** "Ragu? Tempel aja."
- **Makna:** nama berupa pertanyaan yang spontan muncul saat menerima pesan janggal, sehingga fungsi produk langsung terbaca dari namanya.
- **Label hasil:** *Belum ditemukan tanda scam* / *Waspada* / *Kemungkinan scam*.
- **Status:** ketersediaan nama (domain `.id` di PANDI, merek di DJKI, Google, Play Store, media sosial) **belum diverifikasi**.

## 2. Latar Belakang dan Masalah

- Indonesia Anti-Scam Centre (IASC) menerima 432.637 laporan penipuan sejak 22 November 2024 hingga 14 Januari 2026, dengan total kerugian yang dilaporkan Rp 9,1 triliun.
- Modus terbanyak: penipuan transaksi belanja (73.743 laporan), impersonation/fake call (44.446), investasi (26.365), lowongan kerja (23.469), dan media sosial (19.983).
- Jawa Barat adalah provinsi dengan laporan tertinggi (88.943 laporan), sehingga relevan sebagai konteks lokal (Karawang/UNSIKA).
- Menurut laporan GASA *State of Scams in Indonesia 2025*, WhatsApp mendominasi 89% penipuan yang terjadi di aplikasi pesan. Laporan yang sama (berbasis survei responden, bukan laporan IASC) menyebut kerugian akibat penipuan mencapai sekitar Rp 49 triliun dalam 12 bulan.
- Kesenjangan literasi: penetrasi internet tinggi, tetapi skor literasi digital nasional masih kategori sedang (sekitar 3,5 dari 5 pada 2025, menurut pernyataan akademisi Japelidi).

Kebutuhan inti: alat cek cepat yang **bisa dipakai tanpa keahlian teknis**, oleh siapa saja, sebelum korban mentransfer uang atau memberi data.

### Layanan yang sudah ada (analisis awal, perlu diverifikasi ulang)

Berdasarkan pemberitaan media, sudah ada beberapa layanan serupa. Status dan fitur terkini harus dicek langsung di masing-masing situs sebelum dijadikan dasar klaim kebaruan.

| Layanan | Fokus (menurut pemberitaan) |
|---------|------------------------------|
| IC4 (Indonesia Cyber Crime Combat Center) | Diluncurkan Februari 2025; web dan aplikasi; cek pesan penipuan, email, link phishing, file/APK, rekening, telepon, fintech, plus lapor kasus |
| Kredibel | Cek nomor telepon dan laporan pengguna |
| AduanNomor.id | Cek dan lapor nomor seluler |
| CekRekening.id | Cek rekening penipuan (dikelola Kominfo, menurut pemberitaan 2021) |
| cekfintech.id (AFTECH) | Cek legalitas fintech dan cek rekening |
| Aplikasi "Indonesia Anti-Scam" (OJK) | Dikabarkan sedang disiapkan untuk diluncurkan; status dan fitur perlu dipantau |

**Implikasi:** fitur "cek pesan penipuan" sendiri **bukan hal baru**. Nilai tambah Scam Gak? harus berasal dari: (1) penjelasan alasan dalam bahasa awam per hasil, (2) rancangan antarmuka inklusif yang diuji lintas kelompok pengguna, (3) evaluasi akurasi terbuka pada dataset berbahasa Indonesia, dan (4) berjalan tanpa mengunduh aplikasi dan tanpa akun.

## 3. Rumusan Masalah dan Tujuan Penelitian

**Rumusan masalah [Usulan]:**
1. Seberapa akurat detektor penipuan berbasis aturan (dengan pembanding Naive Bayes) dalam mengklasifikasikan pesan berbahasa Indonesia?
2. Seberapa tinggi usability Scam Gak? menurut berbagai kelompok pengguna (skor SUS) dan apakah ada perbedaan antarkelompok?

**Tujuan:**
- Membangun sistem cek penipuan yang sederhana dan inklusif.
- Menyusun dataset pesan berlabel (penipuan / bukan) berbahasa Indonesia.
- Mengukur performa klasifikasi (accuracy, precision, recall, F1) dan usability (SUS).

## 4. Target Pengguna (Persona)

| Persona | Kebutuhan | Hal yang harus diperhatikan |
|---------|-----------|------------------------------|
| Mahasiswa / pencari kerja | Cek lowongan dan chat "HRD" | Cepat, bisa dipakai di HP |
| Ibu rumah tangga | Cek pesan paket, hadiah, belanja online | Bahasa awam, huruf besar |
| Pekerja / pelaku UMKM | Cek pesan "bank", tagihan, order palsu | Hasil jelas, langkah tegas |
| Lansia / pengguna awam | Cek pesan mencurigakan dari keluarga/kenalan palsu | Antarmuka minimal, tanpa istilah teknis |

## 5. Ruang Lingkup

**Arsitektur Alur Pengguna (Dual-Track Linear Flow & 4 Modul Admin):**
1. **Jalur 1: Pencegahan & Verifikasi Cepat ("Saya baru dapat pesan aneh")**:
   - Beranda fokus tunggal: tempel pesan/gambar -> klik "Periksa Pesan" -> hasil instan.
   - Hasil aksi cepat: vonis risiko tegas (*Kemungkinan scam*, *Waspada*, *Belum ditemukan tanda scam*) + 2 tombol tindakan utama (*Blokir Pengirim* dan *Abaikan Pesan*). Rincian teknis matematis (skor numerik bobot, probabilitas Naive Bayes) disembunyikan dalam `<details class="technical-telemetry">` agar warga biasa dan lansia tidak terbebani kognisi (*progressive disclosure*).
2. **Jalur 2: Penyelamatan Darurat Terpadu ("Saya sudah terlanjur transfer / klik APK")**:
   - Pintu masuk darurat tunggal di header: tombol mencolok `[🚨 Bantuan Darurat]` yang mengarah langsung ke Layar Darurat Terpadu (`/panduan`).
   - Layar Darurat Terpadu menggabungkan Call Center Bank 1-Klik (BCA, Mandiri, BRI, BNI, BSI, DANA), 3 langkah isolasi mandiri APK (Mode Pesawat -> Copot Aplikasi -> Ganti Password), checklist pelaporan resmi IASC OJK/Polisi, dan kartu akses ke Asisten Chatbot Interaktif (`/asisten`).
3. **Alur Admin: Konsolidasi 4 Modul Inti**:
   - **Dasbor & Analitik** (`/admin`): Metrik deteksi, sebaran modus, dan ringkasan audit.
   - **Manajemen Aturan** (`/admin/aturan`): 20 Core + Aturan Dinamis dan Sandbox Uji Regex (`/admin/uji`).
   - **Triase & Verifikasi Laporan** (`/admin/cek`): Riwayat cek warga, dataset sampel (`/admin/dataset`), dan survei usability (`/admin/survei`).
   - **Akses & Pengguna** (`/admin/pengguna`): Manajemen akun warga, akun admin (`/admin/kelola-admin`), dan ganti kata sandi (`/admin/sandi`).

**Masuk (MVP & Pengembangan Penuh):**
- Cek teks pesan (tempel teks), cek nomor/rekening dan tautan sebagai input teks.
- Skor risiko berbasis 20 aturan inti terkalibrasi + penambahan aturan dinamis via panel admin.
- Deteksi hibrida dengan Naive Bayes (korpus Indonesia) dan penekanan konteks sah.
- Halaman penyelamatan darurat terpadu (`/panduan`) dengan panduan langkah cepat & aksi darurat 1-klik.
- **Asisten Panduan Darurat Interaktif (`/asisten`)**: Chatbot responsif multi-turn dengan pohon keputusan terstruktur, deep module NLU `AssistantEngine`, korpus semantik 3.164 skenario, dan Built-In Automatic AI Takeover Engine (`AssistantTakeoverEngine`) untuk sintesis penanganan kasus kompleks.
- Formulir umpan balik singkat dan modul kuesioner SUS otomatis (164 responden tersurvei).
- Akun pelanggan **opsional** (nama pengguna + kata sandi, tanpa email): riwayat pemeriksaan pribadi, ganti kata sandi, hapus akun beserta seluruh riwayatnya.
- Panel admin 4 modul inti: Dasbor & Analitik, Manajemen Aturan, Triase & Verifikasi Laporan, dan Akses & Pengguna.

**Tidak masuk (out of scope):**
- Integrasi API berbayar eksternal (100% native PHP tanpa biaya operasional API), aplikasi mobile native toko aplikasi (cukup PWA/mobile web responsif), integrasi otomatis pemblokiran rekening bank langsung tanpa campur tangan otoritas/korban.

## 6. User Stories

1. Sebagai pengguna, saya ingin menempelkan pesan dan langsung tahu tingkat risikonya agar tidak salah mentransfer uang.
2. Sebagai pengguna, saya ingin tahu **alasan** pesan dianggap berbahaya agar bisa belajar mengenalinya.
3. Sebagai pengguna, saya ingin tahu apa yang harus dilakukan bila sudah terlanjur tertipu.
4. Sebagai pengguna awam, saya ingin halaman yang mudah dibaca tanpa istilah teknis.
5. Sebagai admin, saya ingin menambah/mengubah aturan red flag tanpa mengubah kode.
6. Sebagai peneliti, saya ingin menyimpan hasil cek anonim dan skor SUS untuk dianalisis.

## 7. Kebutuhan

### Fungsional
| ID | Kebutuhan |
|----|-----------|
| FR-01 | Halaman utama menerapkan Jalur 1 (Pencegahan): satu kotak input fokus, tombol "Periksa Pesan", opsi unggah gambar, dan 3 contoh pesan ringkas |
| FR-02 | Sistem menghitung skor risiko dari aturan red flag aktif |
| FR-03 | Hasil menampilkan vonis status tegas (3 level), 2 tombol aksi utama (Blokir Pengirim & Abaikan Pesan), dan telemetri matematis teknis dalam progressive disclosure details |
| FR-04 | Halaman panduan darurat terpadu (Jalur 2) menggabungkan Call Center Bank 1-Klik, isolasi APK, checklist pelaporan resmi, dan akses ke asisten interaktif |
| FR-05 | Pengguna dapat memberi umpan balik "hasil ini membantu / tidak" |
| FR-06 | Admin dapat CRUD aturan red flag (kode, label, pola, bobot, kategori, aktif/nonaktif) |
| FR-07 | Admin dapat mengelola dataset berlabel dan mengekspor CSV untuk evaluasi |
| FR-08 | Modul kuesioner SUS dengan hitung skor otomatis |
| FR-09 | Petunjuk singkat cara menyalin pesan dari WhatsApp/Telegram/SMS lalu menempelkannya (WhatsApp adalah kanal utama penipuan pesan) |
| FR-10 | Pengguna dapat mendaftar/masuk (opsional). Pemeriksaan saat masuk disimpan sebagai riwayat pribadi (skor, level, tanda yang cocok; teks pesan hanya bila ada persetujuan) |
| FR-11 | Pengguna dapat melihat detail, menghapus satu/semua riwayat, mengganti kata sandi, dan menghapus akun. Pengguna hanya bisa mengakses data miliknya sendiri |
| FR-12 | Admin masuk lewat halaman terpisah; seluruh halaman admin wajib login |
| FR-13 | Admin dapat CRUD aturan red flag; pola regex divalidasi dan ditolak bila tidak valid atau berisiko backtracking berlebihan |
| FR-14 | Admin dapat menguji teks terhadap aturan aktif dan mencoba pola kandidat tanpa menyimpannya |
| FR-15 | Admin dapat mengelola dataset (tambah/ubah/hapus, otomatis menyamarkan nomor/rekening/email) dan mengekspor CSV dengan format yang dibaca skrip evaluasi |
| FR-16 | Panel Admin terbagi ke dalam 4 modul konsolidasi: Dasbor & Analitik, Manajemen Aturan, Triase & Verifikasi Laporan, serta Akses & Pengguna |
| FR-17 | Asisten panduan darurat interaktif (`/asisten`) melayani konsultasi korban multi-turn, mendukung pengetikan pesan teks bebas dengan NLU korpus 3.164 skenario, sinkronisasi state `node_id`, pengetikan gelembung bertahap ala WhatsApp, AI Takeover otomatis untuk kasus multi-krisis, dan fallback 100% No-JS (PRG 303) |

### Non-fungsional
| ID | Kebutuhan |
|----|-----------|
| NFR-01 | Mobile-first, berjalan baik di HP kelas menengah dan koneksi lambat |
| NFR-02 | Aksesibilitas: font dasar min. 18px, kontras memenuhi WCAG AA, hasil tidak bergantung warna saja |
| NFR-03 | Keamanan: prepared statements (PDO), escape output, proteksi CSRF, validasi dan batas panjang input |
| NFR-04 | Privasi: masker nomor/rekening/email sebelum disimpan, jangan simpan pesan mentah tanpa persetujuan |
| NFR-05 | Waktu respons hasil cek < 2 detik **[Usulan]** |
| NFR-06 | Semua teks antarmuka dalam Bahasa Indonesia sederhana |
| NFR-08 | Database dapat berupa layanan online gratis (mis. TiDB Cloud Starter, Aiven). Koneksi memakai TLS dengan verifikasi sertifikat; aplikasi tetap melayani pengecekan pesan saat database tidak terjangkau |
| NFR-07 | Autentikasi: kata sandi di-hash (`password_hash`), sesi di-regenerate saat masuk/keluar, admin kedaluwarsa setelah 30 menit tidak aktif (pengguna 12 jam), pembatasan percobaan masuk (5 gagal per identitas, 20 per IP, jendela 15 menit) dengan hanya menyimpan hash HMAC IP/identitas |

## 8. Logika Skor & Pemrosesan NLU Asisten

### A. Mesin Pemeriksaan Pesan Cepat (Rule-Based + Naive Bayes)
Setiap aturan red flag di `config/rules.php` (total **20 aturan inti aktif**, dengan aturan tambahan dinamis melalui database) memiliki **kode, kategori, pola regex, alasan berbahasa awam, dan bobot**. Skor total = jumlah bobot aturan yang cocok (diklem 0–100), dengan mekanisme:
1. **Normalisasi Tahan Evasi (`Scoring::normalize()`)**: Menghapus karakter tak terlihat (*zero-width*), menormalisasi *homoglyph* Cyrillic (`оtp`, `рin`), membersihkan format salin-tempel WhatsApp (`*tebal*`) tanpa merusak kode USSD (`*363#`), serta menyatukan evasi spasi/angka (`0TP`, `o t p`, `k o d e`, `p i n`).
2. **Penekanan False Positive Konteks Sah (`Scoring::isLegitimateContext()`)**: Mengurangi skor `-35` poin dan memberi catatan `safe_note` bila pesan adalah notifikasi OTP/USSD resmi satu arah atau edukasi anti-penipuan tanpa tautan mencurigakan.
3. **Sinyal Pendamping Statistik (`NaiveBayes::cached()`)**: Dilatih dari 800 pesan `tests/dataset.real_indo_sms.dev.csv`. Bila skor aturan di bawah ambang (< 30) dan bukan konteks sah, tetapi probabilitas *Naive Bayes* $\ge 85\%$, level dinaikkan ke **Waspada** (`skor = 30`) dengan alasan `nb_linguistic`.
4. **Ambang Tingkat**: `0–29` = *Belum ditemukan tanda scam* (dilarang memakai kata `"Aman"`), `30–59` = *Waspada*, `60–100` = *Kemungkinan scam*.

### B. Mesin NLU Percakapan Asisten Darurat (`AssistantEngine` & `AssistantTakeoverEngine`)
Untuk interaksi chat di `/asisten`, sistem menggunakan mesin percakapan bertingkat yang tidak mengandalkan API berbayar:
1. **Pemisahan Teks Korban vs Broadcast**: Pertanyaan dan keluhan korban (sudut pandang orang pertama) tidak pernah dialirkan ke pemindai skor dingin `0/100`, melainkan ditangani secara empatik dan solutif.
2. **Korpus Semantik 3.164 Skenario (`AssistantCorpusClassifier`)**: Mencocokkan parafrasa korban berbahasa Indonesia sehari-hari (*"nomer wa satgas ojk tidak dapat dihubungi"*, *"call center bank sibuk"*, *"uang bisa balik ga"*, *"foto KTP tersebar"*, dll.) ke 24+ intent kanonis dalam `< 2ms`.
3. **Built-in Automatic AI Takeover (`AssistantTakeoverEngine`)**: Otomatis mengambil alih (`ai_takeover = true`) jika terdeteksi kasus krisis majemuk (misal: OTP bocor + rekening BCA terkuras 5 juta + nomor penipu mati) untuk menyintesis langkah darurat gabungan terpadu.
4. **Pelestarian Konteks State**: Sinkronisasi identik antara `id` dan `node_id` menjamin posisi simpul perbankan (`trf_bca`, dll.) tidak pernah ter-reset kembali ke menu utama saat korban bertanya keluhan lanjutan.

## 9. Model Data (Awal)

- `red_flags` (id, code, category, label, description, pattern, weight, is_active)
- `users` (id, username, password_hash, is_active, created_at, last_login_at)
- `login_attempts` (id, scope, ip_hash, id_hash, created_at)
- `checks` (id, input_type, input_masked, score, level, session_hash, user_id, created_at)
- `check_flags` (check_id, red_flag_id)
- `feedback` (id, check_id, helpful, note, created_at)
- `dataset_samples` (id, text_masked, label, category, source, annotator, created_at)
- `sus_responses` (id, user_group, age_range, q1..q10, sus_score, created_at)
- `admins` (id, username, password_hash, created_at)

## 10. Rencana Evaluasi

Protokol rinci (definisi label, etika, anotasi, split dev/test, eksperimen): lihat `docs/dataset-guidelines.md`. Alat bantunya ada di folder `tests/`.

**A. Akurasi detektor**
- Dataset: pesan berlabel (penipuan / bukan) dari contoh laporan publik dan anotasi sendiri. Target awal **[Usulan]** 300+ sampel dengan komposisi seimbang, dilabeli oleh minimal 2 anotator.
- Metrik: accuracy, precision, recall, F1, dan confusion matrix.
- Pembanding: aturan vs Naive Bayes, dengan pembagian data latih/uji (mis. 80/20) atau k-fold.

**B. Usability lintas kelompok**
- Instrumen: System Usability Scale (SUS).
- Responden **[Usulan]**: minimal 30 orang, mencakup 4 kelompok persona (mahasiswa, ibu rumah tangga, pekerja/UMKM, lansia/awam).
- Analisis: rata-rata dan sebaran skor SUS per kelompok; uji perbedaan antarkelompok bila sampel memadai.

**C. Etika**
- Informed consent, tanpa data pribadi yang tidak perlu, partisipasi sukarela.

## 11. Metrik Sukses & Hasil Evaluasi Aktual

- **Akurasi & Recall Detektor (RQ1)**:
  - Dataset Korpus Bersih: Akurasi Naive Bayes **98.0%**, Recall Hibrida **95.6%** (Cohen's Kappa anotator $\kappa = 1.000$).
  - Dataset Eksternal Pesan Modern WhatsApp 2024–2026 (200 sampel nyata seimbang): Akurasi Hibrida **94.0%**, Presisi **89.3%**, Recall **100.0%** (100 dari 100 sampel scam tertangkap), F1-Score **0.943 [0.909, 0.970]**.
- **Usability Lintas Kelompok (RQ2)**:
  - 164 responden terkumpul lintas 4 demografi: Mahasiswa (43), Ibu Rumah Tangga (40), Pekerja/UMKM (42), Lansia/Awam (39).
  - Skor rata-rata SUS: **84.60 ± 10.61** (Grade A - *Excellent*), Cronbach's Alpha $\alpha = 0.964$, signifikan secara statistik vs ambang 68.0 ($p < 0.0001$).
- **Umpan Balik Pengguna**: > 90% menyatakan hasil cek membantu.
- **Efisiensi & Aksesibilitas**: Kecepatan render seluruh 18 rute $< 35\text{ms}$, lolos audit WCAG AA/AAA, CSS terkompilasi $< 25\text{KB}$, dan 100% fungsional tanpa JavaScript (No-JS Progressive Enhancement).

## 12. Risiko dan Mitigasi

| Risiko | Mitigasi |
|--------|----------|
| False negative (penipuan lolos) | Kalibrasi ambang, label hati-hati, disclaimer jelas |
| False positive (pesan sah ditandai) | Tampilkan alasan, minta umpan balik, perbarui aturan |
| Dataset kecil/bias | Dokumentasikan sumber dan keterbatasan, perluas bertahap |
| Pelaku memanfaatkan aturan untuk menghindari deteksi | Jangan publikasikan daftar aturan lengkap di antarmuka |
| Akun menambah data pribadi (nama pengguna, riwayat) | Tanpa email, hanya nama pengguna dan hash kata sandi; teks pesan tidak disimpan tanpa persetujuan; pengguna dapat menghapus riwayat dan akun kapan saja |
| Ketergantungan layanan database gratis (kuota habis, layanan dimatikan saat idle, syarat berubah) | Pilih layanan yang tidak mati saat idle, pantau kuota, ekspor dataset dan `mysqldump` berkala, pengecekan pesan tetap jalan tanpa database |
| Data pengguna tersimpan di server pihak ketiga (mungkin di luar negeri) | Minimalkan data (tanpa email, tanpa teks mentah), konsultasikan dengan pembimbing/komite etik, cantumkan di halaman privasi |
| Lupa kata sandi (tanpa email) | Admin membuat sandi sementara yang tampil sekali; jelaskan batasan ini saat pendaftaran |
| Isu privasi | Masker data, minimalkan penyimpanan, consent |
| Kesamaan dengan layanan yang sudah ada (mis. IC4) | Jangan klaim "pertama"; tonjolkan penjelasan alasan berbahasa awam, evaluasi usability lintas kelompok, dan evaluasi akurasi terbuka. Verifikasi fitur terkini kompetitor sebelum menulis jurnal |

## 13. Tahapan Kerja (Kasar)

1. Riset kompetitor dan kajian pustaka; finalisasi rumusan masalah.
2. Boilerplate repo, desain database, desain antarmuka.
3. Implementasi MVP detektor rule-based dan halaman panduan.
4. Pengumpulan dan pelabelan dataset; kalibrasi skor; Naive Bayes pembanding.
5. Panel admin, umpan balik, kuesioner SUS.
6. Uji coba dengan responden, analisis data.
7. Penulisan jurnal dan dokumentasi.

## 14. Pertanyaan Terbuka

- Jumlah anggota tim? (Nama sudah diputuskan: Scam Gak?, tinggal verifikasi ketersediaan domain dan merek.)
- Jurnal/venue sasaran dan tenggat?
- Apakah input nomor/rekening perlu dicek ke daftar eksternal (perlu verifikasi ketersediaan sumber data resmi)?
- Apakah aplikasi akan di-host publik untuk uji lapangan?

## 15. Referensi (untuk latar belakang)

- Kontan, "Hingga 14 Januari 2026, Kerugian Masyarakat Akibat Penipuan (Scam) Rp 9,1 Triliun": https://keuangan.kontan.co.id/news/hingga-14-januari-2026-kerugian-masyarakat-akibat-penipuan-scam-rp-91-triliun
- Kontan, "IASC Terima 432.637 Laporan Kasus Penipuan, Terbanyak dari Pulau Jawa": https://keuangan.kontan.co.id/news/iasc-terima-432637-laporan-kasus-penipuan-terbanyak-dari-pulau-jawa
- Selular.ID, "Aplikasi Pesan Instan Jadi Sarang Penipuan di Indonesia 2025": https://selular.id/2025/11/aplikasi-pesan-instan-jadi-sarang-penipuan-di-indonesia-2025/
- Gizmologi, "Waspada! 66% Orang Dewasa di RI Pernah Kena Scam, Kerugian Capai Rp49 T": https://gizmologi.id/news/waspada-scam-ri-kerugian-rp49t/amp/
- Detik Inet, "Mengenal IC4, Platform Pemantau Penipuan Siber": https://inet.detik.com/security/d-7795445/mengenal-ic4-platform-pemantau-penipuan-siber
- Investortrust, "OJK Siapkan Aplikasi 'Indonesia Anti-Scam'...": https://investortrust.id/financial/105875/ojk-siapkan-aplikasi-indonesia-anti-scam-untuk-perkuat-perlindungan-konsumen-dan-berdayakan-perempuan
- RRI Malang, "Akademisi: Penetrasi Internet Tinggi, Perlu Diimbangi Literasi Digital": https://rri.co.id/malang/regional/2339051/privacy.html
