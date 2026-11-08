# Laporan Evaluasi Eksternal: Modus Penipuan WhatsApp & Telegram Modern (2024–2026)

> **Tujuan Penelitian:** Menguji validitas eksternal (*out-of-distribution robustness*) dari detektor **Scam Gak?** terhadap pergeseran modus penipuan modern era 2024–2026 (seperti penyebaran malware APK kurir/undangan/tilang/surat polisi/pajak, lowongan freelance komisi like YouTube/TikTok/Maps di Telegram, manipulasi tarif perbankan, pinjol ilegal, dan impersonasi).

---

## 1. Komposisi Dataset Uji Eksternal (200 Sampel Riil)

Dataset disimpan di [`tests/dataset.external_wa_2026.csv`](file:///c:/Users/rizky/Documents/Projek%20PBW%20Scam%20Gak/tests/dataset.external_wa_2026.csv) dengan total **200 sampel nyata** yang telah disanitasi dan dianonimkan (PII safe):

| Kelas | Kelompok Kategori Modus | Jumlah | Karakteristik Utama |
|---|---|:---:|---|
| **Scam** | **Malware APK Android** (`kurir_apk`, `undangan_apk`, `tilang_apk`, `tagihan_apk`, `surat_panggilan_apk`, `surat_pajak_apk`, `kerusakan_apk`, `selingkuh_apk`, `bimtek_apk`, `tiket_apk`, `mbanking_apk`, `pengumuman_apk`, `pencairan_apk`, `pemilu_apk`, `promo_apk`, `voucher_apk`) | 46 | Modus manipulasi rekayasa sosial menyertakan berkas aplikasi berbahaya berformat `.apk` |
| **Scam** | **Freelance & Komisi Misi** (`freelance_komisi`, `investasi_bodong`) | 23 | Misi ulasan bintang 5 Google Maps, nonton/like video YouTube & TikTok, order fiktif Shopee/Tokopedia VIP dengan iming-iming deposit bertingkat |
| **Scam** | **Phishing Perbankan & E-Wallet** (`phishing_bank`, `phishing_ewallet`, `phishing_otp`) | 13 | Manipulasi tarif transaksi Rp150rb via shortlink (`bit.ly`, `s.id`, `cutt.ly`), pembaruan chip/kartu, serta ancaman pembekuan akun DANA/GoPay/ShopeePay |
| **Scam** | **Pinjol Ilegal & Teror Debt Collector** (`pinjol_ilegal`) | 4 | Salah transfer sepihak, tagihan bunga 100% per minggu, dan ancaman penyebaran data kontak |
| **Scam** | **Rekayasa Sosial & Lainnya** (`impersonasi`, `undian_palsu`, `love_scam`, `jual_beli_fiktif`) | 14 | Kerabat tertilang/kecelakaan minta pulsa/dana, hadiah palsu Indosat/Shopee/Telkomsel, love scam bea cukai, lelang sitaan iPhone |
| **Bukan Scam** | **Notifikasi Resmi & OTP Sah** (`notifikasi_sah`) | 50 | Notifikasi mutasi resmi BCA/Mandiri/BRI/BNI/Jago/SeaBank, OTP resmi Google/WA/BCA OneKlik/Gojek, status kurir J&T/SiCepat resmi, token PLN, PDAM, BPJS |
| **Bukan Scam** | **Percakapan Sehari-hari & Kerja** (`pesan_biasa`) | 50 | Koordinasi kantor, jadwal rapat, tugas kampus/sekolah, obrolan keluarga, konfirmasi iuran RT, chat santai rekan |
| **Total** | | **200** | **Seimbang: 100 scam (positif), 100 bukan_scam (negatif)** |

---

## 2. Hasil Evaluasi Perbandingan (200 Sampel)

Perintah eksekusi: `php tests/evaluate_external_wa.php`

| Metode Deteksi | Akurasi | Presisi | Recall | F1-Score [95% Bootstrap CI] | TP / FP / FN / TN |
|---|:---:|:---:|:---:|:---:|:---:|
| **Aturan Heuristik (18 aturan)** | 0,840 | **0,870** | 0,800 | **0,833** [0,772 – 0,885] | 80 / 12 / 20 / 88 |
| **Naive Bayes (Model SMS 2016)** | 0,670 | 0,793 | 0,460 | **0,582** [0,493 – 0,663] | 46 / 12 / 54 / 88 |
| **Hibrida Produksi (Scam Gak?)** | **0,840** | 0,815 | **0,880** | **0,846** [0,787 – 0,894] | **88 / 20 / 12 / 80** |

---

## 3. Uji Signifikansi Statistik (McNemar Test)

- **Aturan Heuristik vs Naive Bayes**: $b = 53$, $c = 19$, $p = 0,0001$ ($p < 0,001$).
  - Perbedaan performa **sangat signifikan secara statistik**. Model machine learning statis (Naive Bayes yang dilatih pada SMS lama) menderita *Out-of-Vocabulary breakdown* parah pada modus modern era WhatsApp, sementara mesin aturan sadar konteks tetap bertahan sangat tangguh.
- **Aturan Heuristik vs Hibrida Produksi**: $b = 8$, $c = 8$, $p = 1,0000$.

---

## 4. Analisis Kinerja per Kategori Modus Modern

```
Kategori Modus           | Jumlah | Aturan         | Naive Bayes    | Hibrida       
-------------------------------------------------------------------------------------
kurir_apk                | 11     | 100.0% (11/11) |   9.1% (1/11)  | 100.0% (11/11)
undangan_apk             | 9      | 100.0% (9/9)   |  22.2% (2/9)   | 100.0% (9/9)
tilang_apk               | 7      | 100.0% (7/7)   |  71.4% (5/7)   | 100.0% (7/7)
tagihan_apk              | 8      | 100.0% (8/8)   |  62.5% (5/8)   | 100.0% (8/8)
surat_panggilan_apk      | 2      | 100.0% (2/2)   | 100.0% (2/2)   | 100.0% (2/2)
surat_pajak_apk          | 1      | 100.0% (1/1)   | 100.0% (1/1)   | 100.0% (1/1)
kerusakan_apk            | 1      | 100.0% (1/1)   | 100.0% (1/1)   | 100.0% (1/1)
selingkuh_apk            | 1      | 100.0% (1/1)   |   0.0% (0/1)   | 100.0% (1/1)
bimtek_apk               | 1      | 100.0% (1/1)   | 100.0% (1/1)   | 100.0% (1/1)
tiket_apk                | 1      | 100.0% (1/1)   |   0.0% (0/1)   | 100.0% (1/1)
mbanking_apk             | 3      | 100.0% (3/3)   |  33.3% (1/3)   | 100.0% (3/3)
pengumuman_apk           | 1      | 100.0% (1/1)   | 100.0% (1/1)   | 100.0% (1/1)
pencairan_apk            | 1      | 100.0% (1/1)   | 100.0% (1/1)   | 100.0% (1/1)
pemilu_apk               | 1      | 100.0% (1/1)   |   0.0% (0/1)   | 100.0% (1/1)
promo_apk                | 1      | 100.0% (1/1)   |   0.0% (0/1)   | 100.0% (1/1)
voucher_apk              | 1      | 100.0% (1/1)   | 100.0% (1/1)   | 100.0% (1/1)
freelance_komisi         | 21     |  47.6% (10/21) |  33.3% (7/21)  |  57.1% (12/21)
investasi_bodong         | 2      |  50.0% (1/2)   |   0.0% (0/2)   |  50.0% (1/2)
phishing_bank            | 9      |  77.8% (7/9)   |  33.3% (3/9)   |  77.8% (7/9)
phishing_ewallet         | 3      |  33.3% (1/3)   | 100.0% (3/3)   | 100.0% (3/3)
phishing_otp             | 1      | 100.0% (1/1)   | 100.0% (1/1)   | 100.0% (1/1)
pinjol_ilegal            | 4      |  50.0% (2/4)   |  75.0% (3/4)   | 100.0% (4/4)
impersonasi              | 4      | 100.0% (4/4)   |  50.0% (2/4)   | 100.0% (4/4)
undian_palsu             | 4      |  75.0% (3/4)   | 100.0% (4/4)   | 100.0% (4/4)
love_scam                | 1      | 100.0% (1/1)   |   0.0% (0/1)   | 100.0% (1/1)
jual_beli_fiktif         | 1      |   0.0% (0/1)   | 100.0% (1/1)   | 100.0% (1/1)
notifikasi_sah           | 50     |  80.0% (40/50) |  76.0% (38/50) |  64.0% (32/50)
pesan_biasa              | 50     |  96.0% (48/50) | 100.0% (50/50) |  96.0% (48/50)
-------------------------------------------------------------------------------------
```

### Temuan Kunci untuk Pembahasan Jurnal:
1. **Deteksi Sempurna Modus Berkas APK (100% / 46 dari 46 sampel)**:
   Seluruh 16 variasi berkas `.apk` (mulai dari kurir, undangan nikah, tilang ETLE, tagihan PLN/BPJS/PDAM, surat panggilan kepolisian/DJP pajak, foto kerusakan/selingkuh, hingga update palsu m-banking) berhasil dideteksi dengan tingkat keberhasilan **100%** oleh aturan heuristik dan arsitektur hibrida Scam Gak?.
2. **Kerapuhan Model ML Tradisional (Naive Bayes) terhadap Out-of-Vocabulary**:
   Model Naive Bayes hanya menangkap **1 dari 11** modus kurir APK (9,1%) dan **2 dari 9** undangan APK (22,2%), menghasilkan Recall rendah sebesar 46,0% (54 kasus penipuan lolos/false negative). Hal ini menguatkan argumen bahwa model statis berbasis teks masa lalu rentan usang terhadap pergeseran modus (*concept drift*).
3. **Keunggulan Pendekatan Hibrida**:
   Pendekatan hibrida Scam Gak? mencapai Recall tertinggi (**88,0%**), menangkap 88 dari 100 scam modern tanpa pernah menggunakan kata "Aman" pada tingkat risiko rendah.
