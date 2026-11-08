# Pedoman Dataset dan Evaluasi — Scam Gak?

Dokumen ini menjadi dasar bagian metodologi jurnal untuk rumusan masalah 1 (akurasi detektor). Semua angka bertanda **[Usulan]** perlu disepakati tim dan pembimbing.

## 1. Tujuan

Membangun dataset pesan berbahasa Indonesia berlabel **scam / bukan scam** untuk (a) mengkalibrasi aturan red flag, (b) melatih Naive Bayes pembanding, dan (c) mengevaluasi semua metode secara adil pada data uji yang tidak pernah dilihat saat penyusunan aturan.

## 2. Definisi Label

| Label | Definisi |
|-------|----------|
| `scam` | Pesan yang berniat menipu penerima agar menyerahkan uang, data, kode rahasia, atau akses (mis. hadiah palsu, loker palsu, phishing, mengaku kenalan/instansi, investasi atau pinjol palsu). |
| `bukan_scam` | Pesan yang sah atau tidak berniat menipu, **termasuk yang memuat kata sensitif secara wajar** (OTP asli dari layanan, peringatan anti-penipuan, tagihan, promosi toko resmi, obrolan biasa). |

Kasus abu-abu (mis. promosi agresif, MLM, spam) ditulis di kolom catatan dan diputuskan lewat diskusi. Putuskan aturan konsisten sebelum anotasi dimulai.

**Kategori (opsional, kolom `category`)** [Usulan]: hadiah_undian, lowongan_palsu, phishing_bank, impersonasi_kenalan, investasi, pinjol, paket_kurir, belanja_online, pesan_biasa, notifikasi_sah.

## 3. Sumber Data dan Etika

- Gunakan sumber yang boleh dipakai: contoh yang dipublikasikan di laporan/edukasi resmi, kontribusi sukarela anggota tim dan responden **dengan persetujuan tertulis**, serta contoh yang ditulis ulang.
- **Jangan** mengambil pesan dari grup atau percakapan pribadi tanpa izin, dan jangan mengambil data lewat scraping yang melanggar ketentuan layanan.
- **Samarkan semua data pribadi sebelum disimpan**: nomor telepon, rekening, email, nama orang, alamat, dan tautan unik. Skrip `database/import_dataset.php` menyamarkan nomor/rekening/email secara otomatis, tetapi **nama dan alamat harus dihapus manual**.
- Urus persetujuan etik atau surat keterangan sesuai ketentuan kampus bila melibatkan responden manusia.
- Catat `source` untuk setiap baris agar bisa ditelusuri.

## 4. Komposisi Target [Usulan]

- Minimal **300** sampel total untuk laporan awal; idealnya 500+.
- Seimbang: sekitar 50% scam dan 50% bukan scam.
- Setiap kategori scam utama minimal 20 sampel.
- Sertakan cukup banyak `bukan_scam` yang **sulit** (OTP asli, peringatan scam, tagihan sah), karena itu penyebab false positive terbesar. Dataset yang hanya berisi "pesan biasa" akan membuat akurasi tampak terlalu bagus.

## 5. Proses Anotasi

1. Siapkan CSV dengan kolom `text, label, category, source, label_a, label_b` (lihat `tests/dataset.template.csv`).
2. Dua anotator **independen** mengisi `label_a` dan `label_b` tanpa saling melihat.
3. Hitung kesepakatan: `php tests/kappa.php data.csv`.
4. Selesaikan baris yang berbeda lewat diskusi atau anotator ketiga, lalu isi kolom `label` final.
5. Laporkan kappa di jurnal. Sebagai acuan umum (Landis & Koch), nilai ≥ 0,61 dianggap substansial.

## 6. Pemisahan Data (Mencegah Kebocoran)

Aturan red flag ditulis oleh manusia yang sudah melihat contoh. Jika aturan disetel dengan data yang sama dengan data uji, hasilnya **terlalu optimistis**.

1. Setelah label final, pisahkan data **sekali saja**: `php tests/split.php data.csv --test=0.3 --seed=42`.
2. `data.dev.csv` dipakai untuk membaca error, menyetel bobot/ambang, dan memilih konfigurasi.
3. `data.test.csv` **dikunci**. Jangan dibaca atau dipakai menyetel apa pun sampai konfigurasi final dibekukan.
4. Lakukan evaluasi akhir **satu kali** pada data uji, dan laporkan hasil itu.

## 7. Eksperimen

- **Metode**: (1) aturan, (2) Naive Bayes, (3) gabungan aturan ATAU Naive Bayes.
- **Pengembangan**: `php tests/compare.php data.dev.csv --k=5` (stratified k-fold, seed tetap agar bisa direproduksi).
- **Evaluasi akhir (sekali saja)**: `php tests/compare.php data.dev.csv --test=data.test.csv`. Naive Bayes dilatih pada seluruh data dev, lalu ketiga metode diuji pada data test.
- **Metrik**: accuracy, precision, recall, F1 (kelas positif = scam), confusion matrix.
- **Uji signifikansi**: McNemar (aturan vs Naive Bayes).
- Catat di laporan: ambang yang dipakai, versi `config/rules.php`, seed, jumlah sampel per kelas.

## 8. Yang Perlu Dilaporkan di Jurnal

- Sumber, jumlah, komposisi, dan distribusi kategori dataset.
- Prosedur anotasi dan nilai kappa.
- Prosedur pemisahan dev/test dan bukti data uji tidak dipakai menyetel aturan.
- Tabel metrik, confusion matrix, dan hasil uji McNemar.
- Analisis kesalahan: contoh false positive dan false negative, beserta penyebabnya.
- **Keterbatasan**: ukuran dataset, sumber yang mungkin bias, modus scam yang terus berubah, bahasa campuran/slang, dan fakta bahwa detektor aturan bisa dihindari pelaku.

## 9. Dokumentasi Korpus Aktual (`dataset.real_indo_sms`)

Korpus evaluasi di repositori: **`tests/dataset.real_indo_sms_v2.csv`** (**1.143 pesan**, rekonstruksi
dari sumber asli), dipisah menjadi `.v2.dev.csv` (800) dan `.v2.test.csv` (343). Semua baris
bertanda `source = yudi_wbs_upi_sms` dan `annotator = publik_terverifikasi`. Korpus lama
`tests/dataset.real_indo_sms*.csv` tetap disimpan untuk reproduksi angka historis (43 barisnya
rusak termasker; lihat bagian *Rekonstruksi teks*).

> [!NOTE]
> **Provenans sudah terverifikasi (25 Okt 2026).** Sumber asli: `dataset_sms_spam_v1.csv` karya
> Rahmi & Wibisono (2016), lisensi **CC BY-SA 4.0**, diarsipkan di `tests/source/` beserta
> `penjelasan.txt` dan SHA-256. Pemetaan label: `1 (penipuan) -> scam`, `0 (normal) -> bukan_scam/pesan_biasa`,
> `2 (promo) -> bukan_scam/promo_resmi`. Bukti baris-per-baris: `php tests/provenance_check.php`
> (12/12 PASS). Rincian lengkap ada di [`docs/dataset-provenance.md`](dataset-provenance.md).

### Rekonstruksi teks (v2)
Skrip konversi lama menyamarkan nama dengan pola terlalu luas sehingga **43 baris kehilangan
sebagian isi** (mis. `Yuk INTERNET-an NGEBUT utk akses FB, Twitter,` menjadi
`Yuk INTERNET-an [nama]ter,`) dan 2 baris berbeda cara masking angka. Korpus dibangun ulang
langsung dari sumber asli dengan `mask_text()` saat ini:

```bash
php tests/rebuild_corpus.php     # -> tests/dataset.real_indo_sms_v2{,.dev,.test}.csv
```

Label dan keanggotaan dev/test **tidak berubah** (split direproduksi dengan seed 42). Hasil
aturan identik; hanya 1 false positive Naive Bayes yang hilang. `php tests/audit_dataset.php`
kini memakai v2 secara default; tambahkan `--dataset=tests/dataset.real_indo_sms` untuk angka
historis.

> [!CAUTION]
> **Ada indikasi noise label.** 59 dari 335 baris berlabel `scam` tidak memicu satu pun aturan
> (32 dev, 27 test). Dari 27 baris test itu, sekitar 7 tampak promo/iklan sah dan ~3 abu-abu —
> ini **pratinjau AI**, bukan anotasi resmi. Alur relabel sudah siap:
> `php tests/relabel_export.php` → (dua anotator mengisi lembar A & B) →
> `php tests/relabel_merge.php` (kappa + estimasi noise) →
> `php tests/evaluate_relabeled.php --labels=tests/relabel/label_baru.csv`.

### Pemetaan Label ("Spam" vs "Scam") — terverifikasi
Komposisi kategori (sesuai label asli sumber):
- `scam` / `sms_penipuan`: 234 di dev, 101 di test (total 335) — label asli `1` (penipuan).
- `bukan_scam` / `promo_resmi`: 167 di dev, 72 di test (total 239) — label asli `2` (promo).
- `bukan_scam` / `pesan_biasa`: 399 di dev, 170 di test (total 569) — label asli `0` (normal).

Konsekuensi penting: korpus ini **tidak** punya kelas "spam" terpisah. Promo sah sudah masuk
`bukan_scam`, sehingga detektor yang menandai promo sebagai scam akan terhitung *false positive*.

### Verifikasi Privasi, Duplikat, dan Evaluasi Akhir
Jalankan skrip audit otomatis:
```bash
php tests/provenance_check.php   # provenans + integritas teks (12 pemeriksaan)
php tests/audit_dataset.php      # audit duplikat, PII, 5-fold CV, evaluasi test, kurva ambang
```
- **Penyamaran PII**: seluruh 1.143 baris lolos `mask_text()` idempoten (0 kebocoran nomor telepon, rekening, atau email) pada korpus v1 maupun v2.
- **Duplikat Lintas Split**: 0 duplikat eksak (0,0%) antara `dev` dan `test`; hanya 10 pesan (2,9%) yang memiliki kemiripan template `Jaccard >= 0,80`.
- **Status data uji**: evaluasi akhir sudah dijalankan (25 Okt 2026) dan daftar false negative-nya sudah dibaca untuk analisis kesalahan. Aturan **tidak boleh** disetel ulang berdasarkan daftar itu. Kalau aturan diubah lagi, siapkan data uji baru.
- **Analisis Statistik SUS (RQ2)**: Jalankan `php tests/analyze_sus.php` (atau `php tests/analyze_sus.php --demo`) untuk menghitung Mean, SD, 95% CI, Cronbach's Alpha ($\alpha$), uji-$t$ terhadap ambang 68,0, dan uji Kruskal-Wallis antar-kelompok.
