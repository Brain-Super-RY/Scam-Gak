# Desain Sistem: Asisten Darurat Full Hybrid Engine (Curhat Kronologi & Deteksi Pesan Chat)

**Tanggal:** 2026-10-30  
**Status:** Menunggu Persetujuan Pengguna  
**Tujuan Dokumen:** Merancang arsitektur pengetikan bebas (*free-text input*) pada Asisten Panduan Darurat (`/asisten`) agar pengguna dapat menceritakan kronologi penipuan yang dialami (*curhat korban*) atau menempelkan pesan mencurigakan secara langsung di dalam ruang obrolan, tanpa menghilangkan kemudahan tombol opsi cepat (*guided quick chips*).

---

## 1. Konteks & Latar Belakang (Intent & The Why)
Pengguna merasa antarmuka asisten darurat saat ini hanya menyediakan opsi tombol terbatas (*restricted choices*) sehingga membatasi korban yang ingin menceritakan kronologi spesifik yang baru saja mereka alami, atau menanyakan hal yang belum tercakup di menu utama.

Dengan menghadirkan **Full Hybrid Engine**:
- Korban yang panik dan butuh navigasi cepat tetap bisa mengklik tombol *quick chips* 1-klik.
- Korban yang ingin mengetik bebas atau menempelkan kronologi/chat penipu dapat langsung mengetik di kolom pesan, dan sistem secara cerdas mengenali situasi darurat mereka serta memberikan solusi yang tepat dan menenangkan.

---

## 2. Tujuan, Batasan & Anti-Goals

### Tujuan (Goals)
1. **Kolom Input Percakapan Terpadu**: Menyediakan *text input bar* responsif di dock bawah chatbot (`<input type="text" name="user_message">`) dengan target sentuh $\ge 48$px.
2. **Pendeteksi Kronologi & Kebutuhan Korban (*Emergency Intent Parser*)**:
   - Mendeteksi konteks darurat transfer uang (*"saya baru transfer ke rekening penipu"*, *"uang saya hilang ditransfer ke BCA"*) $\rightarrow$ Langsung melompat ke panduan darurat bank bersangkutan dengan hotline resmi (Halo BCA 1500888, OJK 157, CekRekening.id).
   - Mendeteksi konteks malware APK (*"terlanjur instal file apk undangan / resi"* ) $\rightarrow$ Memberikan 3 langkah darurat (Mode Pesawat, Hapus Aplikasi, Hubungi Bank).
   - Mendeteksi konteks kebocoran OTP (*"saya kasih kode otp / pin"* ) $\rightarrow$ Memandu pemutusan sesi perangkat dan pembekuan akun.
   - Mendeteksi modus freelance / tugas like video / undian / pinjol ilegal $\rightarrow$ Memberikan edukasi dan langkah pencegahan.
3. **Analisis Pesan & Entitas Langsung di Chat (*In-Chat Entity & Scam Detection*)**:
   - Jika pengguna menempelkan isi pesan mencurigakan, link tiruan, nomor WhatsApp penipu, atau nomor rekening bank, asisten langsung menjalankan `EntityExtractor` & `Scoring` dan menampilkan hasil analisis risiko serta kartu entitas di dalam aliran chat.
4. **Respon Berempati & Menenangkan (*Psychological First Aid*)**:
   - Respon bot diawali dengan validasi empati (*"Tetap tenang, kami siap membantu langkah penyelamatan Anda..."*), mengurangi kepanikan korban.
5. **Dukungan Penuh No-JS (Progressive Enhancement)**:
   - Formulir HTML native tetap berfungsi 100% saat JavaScript dimatikan (melalui PRG 303 Redirect dan perekaman riwayat sesi).
6. **Strict Invariants**:
   - 100% Native: Bebas ketergantungan pihak ketiga / API berbayar luar (semua komputasi dilakukan secara lokal di server PHP).
   - Strict CSP: Nol inline styles (`style="..."`), nol inline scripts (`onclick="..."`).
   - Invarian Bahasa: Dilarang keras memakai kata overpromising **"Aman"**, wajib menggunakan **"Belum ditemukan tanda scam"** atau **"privasi terjaga"**.
   - Anggaran Ukuran CSS: `app.min.css` tetap berada di rentang ketat 15.000 – 25.000 byte.

### Non-Goals
- Tidak menggantikan halaman `/periksa` utama (halaman beranda tetap menjadi pusat audit pesan lengkap).
- Tidak menggunakan model LLM cloud berbayar (OpenAI/Claude API) guna menjamin privasi data korban dan menghindari biaya per panggilan token.

### Anti-Goals
- Tidak boleh membuat pengguna bingung dengan respons bot yang panjang dan bertele-tele (tetap padat, ringkas, dan fokus pada tindakan penyelamatan).
- Tidak boleh memberikan harapan palsu atau janji uang pasti kembali (selalu arahkan ke kanal resmi bank, OJK, dan kepolisian).

---

## 3. Pendekatan yang Dipertimbangkan (Approaches)

1. **Opsi 1: Intent Router Sederhana (Fast-Path Only)**:
   - Hanya memetakan kata kunci ke 16 node pohon keputusan yang ada.
   - *Kelemahan:* Tidak bisa menganalisis isi pesan atau entitas rekening jika pengguna menempelkan pesan scam di chat.
2. **Opsi 2: Full Hybrid Engine (Dipilih Pengguna)**:
   - Memadukan pemetaan *intent* darurat, ekstraksi entitas (`EntityExtractor`), *scoring* heuristik, dan navigasi pohon keputusan.
   - Mampu menangani curhat kronologi korban sekaligus analisis pesan mencurigakan langsung di ruang obrolan.
3. **Opsi 3: API Generatif Cloud (Ditolak)**:
   - Menggunakan API pihak ketiga.
   - *Kelemahan:* Melanggar aturan 100% native, risiko privasi PII korban bocor ke luar negeri, dependensi internet & biaya token.

---

## 4. Rincian Teknis Implementasi & Keputusan Arsitektur (Architecture & Decisions)

```
                       +----------------------------------+
                       | Pengguna Mengetik Pesan / Curhat |
                       +-----------------+----------------+
                                         |
                                         v
                      +-------------------------------------+
                      |   app/helpers/assistant.php:        |
                      |   assistant_process_user_message()  |
                      +------------------+------------------+
                                         |
             +---------------------------+---------------------------+
             |                                                       |
             v                                                       v
  [1. Deteksi Kronologi Darurat]                            [2. Deteksi Pesan Scam / Entitas]
  - Kata Kunci: transfer, uang hilang, bank              - EntityExtractor: rekening, link, APK
  - Kata Kunci: instal apk, undangan, resi               - Scoring Heuristik (18 aturan red flag)
  - Kata Kunci: kode otp, pin dibagikan                  - LinkScanner (deteksi domain tiruan)
             |                                                       |
             +---------------------------+---------------------------+
                                         |
                                         v
                      +-------------------------------------+
                      | Hasilkan Pesan Bot Berempati,      |
                      | Kartu Kontak Darurat Resmi,          |
                      | dan Rekomendasi Tombol Opsi Cepat    |
                      +------------------+------------------+
                                         |
                                         v
                      +-------------------------------------+
                      | Respon JSON (AJAX) / HTML PRG (No-JS)|
                      +-------------------------------------+
```

### 4.1. Keputusan Teknis Berdasarkan Hasil Review Arsitektur
1. **Presidensi Triage vs Analisis Pesan (Prioritas Penyelamatan Korban)**:
   - **Jika terdeteksi indikator korban aktif** (*"sudah transfer"*, *"uang hilang"*, *"terlanjur instal apk"*, *"akun dibobol"*): Tindakan darurat pemblokiran rekening/perangkat mengambil prioritas utama demi mengamankan *golden recovery window*.
   - **Komposit Cerdas**: Jika dalam curhat tersebut pengguna juga mencantumkan nomor rekening atau tautan penipu, entitas tersebut otomatis diekstraksi dan disertakan dalam kartu pelaporan (CekRekening.id & OJK) agar korban tidak perlu mengetik ulang saat melapor ke bank.
   - **Jika hanya menempelkan pesan/tautan tanpa indikasi korban**: Sistem menjalankan analisis risiko scam penuh (skor, red flag, verifikasi domain).
2. **Struktur Penyimpanan Riwayat Sesi Dinamis (No-JS PRG & JSON)**:
   - `$_SESSION['assistant_history']` diperluas agar dapat menyimpan *rich payload* mandiri per giliran percakapan:
     ```php
     [
         'user_text'    => string,
         'bot_messages' => list<string>,
         'action_card'  => array|null,
         'entities'     => array|null,
         'node_id'      => string,
         'created_at'   => int,
     ]
     ```
   - Dengan struktur ini, redirect No-JS `303 See Other` tetap menampilkan analisis dan kartu aksi dinamis secara utuh pada `GET /asisten`.
3. **Navigasi Global untuk Input Teks Bebas**:
   - Berbeda dengan klik tombol chip (yang divalidasi ketat *parent-to-child* via `assistant_validate_transition`), pengetikan teks bebas memberikan kebebasan navigasi global (*global intent routing*). Pengguna yang tiba-tiba berganti topik (misal dari transfer ke APK) langsung dialihkan ke node penanganan yang relevan.
4. **Penanganan Fallback untuk Input Percakapan Umum / Sapaan**:
   - Jika pesan pengguna berupa sapaan (*"Halo"*, *"Pagi"*), ungkapan bingung (*"Saya bingung mau ngapain"*), atau di luar konteks:
   - Sistem **TIDAK** menampilkan teks dingin *"Skor risiko: 0 (Belum ditemukan tanda scam)"*.
   - Sebaliknya, bot merespons secara bersahabat: *"Halo! Saya Asisten Panduan Darurat Scam Gak?. Ceritakan apa yang Anda alami (misalnya: baru saja mentransfer uang ke penipu, mengklik file .APK, atau menerima chat mencurigakan), atau pilih salah satu opsi cepat di bawah:"* sambil tetap mempertahankan posisi node saat ini dan menyediakan tombol *quick chips* utama.

### 4.2. Modul Baru: `assistant_process_user_message(string $text, string $currentNode)`
Diletakkan di `app/helpers/assistant.php`:
- **Pembersihan & Normalisasi**: Menjalankan `clean_text()`.
- **Ekstraksi Entitas Cerdas**: Memanggil `EntityExtractor::extract($text)` untuk menangkap nama bank, nomor rekening, nomor kontak, tautan, dan file berbahaya.
- **Pencocokan Intent Kronologi**:
  - `intent_transfer`: kata kunci `transfer`, `kirim uang`, `ketipu uang`, `sudah bayar`, `rekening`, nama bank (`bca`, `mandiri`, `bri`, `bni`, `bsi`).
  - `intent_apk`: kata kunci `apk`, `undangan`, `surat tilang`, `foto paket`, `resi`, `instal`.
  - `intent_otp`: kata kunci `otp`, `pin`, `kode verifikasi`, `password`, `login akun`.
  - `intent_freelance`: kata kunci `freelance`, `komisi`, `like video`, `tugas youtube`, `telegram`.
  - `intent_undian`: kata kunci `undian`, `menang`, `hadiah`, `pajak pemenang`.
  - `intent_polisi_palsu`: kata kunci `polisi`, `surat panggilan`, `polda`, `bareskrim`, `video call`.
- **Penyusunan Node Dinamis**:
  - Jika cocok dengan salah satu bank darurat (misal BCA), bot melompat ke node `trf_bca`, menambahkan kalimat respons empati: *"Saya memahami Anda baru saja mentransfer dana ke pihak yang mencurigakan. Jangan tunda, segera amankan rekening Anda:"*, disertai action card hotline resmi Halo BCA 1500888 dan OJK 157.
  - Jika terdeteksi entitas rekening penipu atau tautan mencurigakan, bot menampilkan kartu info entitas dan tautan cek resmi ke *CekRekening.id*.
  - Menyiapkan tombol-tombol opsi tindak lanjut yang relevan di bawah balon obrolan.

### 4.2. Penyesuaian `AssistantController`
- `POST /asisten`:
  - Menerima parameter opsional `user_message`.
  - Jika `user_message` terisi, panggil `assistant_process_user_message()`, simpan pertukaran pesan ke dalam `$_SESSION['assistant_history']`, dan alihkan via PRG 303 ke URL node yang relevan atau kirimkan payload JSON jika request berasal dari Fetch/AJAX.
  - Jika `next_node` yang diklik, pertahankan alur transisi tombol seperti sebelumnya.

### 4.3. Penyesuaian Antarmuka `app/views/assistant.php`
- Menambahkan baris input teks pada `.chat-dock`:
  ```html
  <div class="chat-input-bar">
      <label for="user-message-input" class="visually-hidden">Ketik kronologi atau pesan</label>
      <input type="text" id="user-message-input" name="user_message" class="chat-input"
             placeholder="Ceritakan kronologi Anda atau tempel pesan penipuan di sini..."
             maxlength="1000" autocomplete="off">
      <button type="submit" class="btn btn--primary chat-send-btn" id="chat-send-btn" aria-label="Kirim pesan">
          <?= icon('arrow-right', 18) ?> <span>Kirim</span>
      </button>
  </div>
  ```
- Menjaga target sentuh $\ge 48$px dan kontras WCAG AA/AAA.
- Di bawah baris input, tetap tampilkan kontainer chip tombol opsi cepat (`.chat-options.chat-chips`).

### 4.4. Penyesuaian JavaScript Klien `public/assets/js/assistant.js`
- Menangani form submit saat pengguna mengetik teks di input bar:
  - Mencegah *empty submission*.
  - Menampilkan balon pengguna (*user bubble*) secara instan dengan teks yang diketik.
  - Mengosongkan kolom input teks.
  - Menampilkan animasi indikator mengetik (*typing indicator*).
  - Melakukan `fetch('/asisten?format=json', ...)` dengan payload POST.
  - Merender pesan balasan bot, kartu entitas/hotline, serta memperbarui tombol *quick chips* di bawahnya.
  - Menggulirkan tampilan secara mulus ke bawah (*auto-scroll*).

### 4.5. Pengujian & Verifikasi Mutu
1. **Unit Test**: Membuat pengujian untuk `assistant_process_user_message()` untuk menguji berbagai variasi kalimat curhat kronologi (transfer bank, APK, OTP) dan memastikan penanganan teks bebas tidak memicu error.
2. **Controller Test**: Memperbarui `tests/test_assistant_controller.php` untuk memvalidasi submission POST `user_message` baik mode HTML maupun JSON negotiation.
3. **View & HCI Test**: Memastikan `tests/test_assistant_view.php`, `tests/test_milestone4_ui_a11y.php`, dan `tests/test_all_pages_imk.php` tetap 100% PASS.
4. **No-JS Test**: Memastikan `tests/test_nojs_fallback.php` berhasil mengirim pesan teks via form native tanpa JavaScript.
5. **CSS Budget**: Menjalankan `php build_css.php` dan memastikan `app.min.css` tetap berada di bawah 25.000 byte.
