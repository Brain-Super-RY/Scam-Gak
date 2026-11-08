# Provenans Dataset & Evaluasi Ulang (RQ1)

**Diperbarui:** 25 Oktober 2026
**Status:** Masalah Terbuka #2 (provenans) **selesai**. Masalah Terbuka #1 (noise label)
**belum selesai** — alur anotasinya sudah siap dan menunggu dua anotator manusia.

---

## 1. Sumber data (terverifikasi)

| Hal | Nilai |
|---|---|
| Berkas asli | `tests/source/dataset_sms_spam_v1.csv` (1.143 baris, 130.038 byte) |
| SHA-256 | `206e8cb15de401b499df4323c58527e9e6eb9e70608bafabeec3516a6d0d717c` |
| Sumber | Google Drive: <https://drive.google.com/file/d/1-stKadfTgJLtYsHWqXhGO3nTjKVFxm_Q/view> (tertaut di <https://github.com/kmkurn/id-nlp-resource>, bagian *Text classification*) |
| Lisensi | CC BY-SA 4.0 |
| Sitasi | Rahmi, F. & Wibisono, Y. (2016). *Aplikasi SMS Spam Filtering pada Android menggunakan Naive Bayes.* Unpublished manuscript. |
| Catatan pembuat | `tests/source/penjelasan.txt` (label 0=normal, 1=penipuan, 2=promo; nama diganti `nama1`) |

Pemetaan label: `1 -> scam/sms_penipuan`, `0 -> bukan_scam/pesan_biasa`,
`2 -> bukan_scam/promo_resmi`. Jumlah per kelas cocok persis: 569 / 335 / 239.

Verifikasi otomatis (12 pemeriksaan, semua PASS):

```bash
php tests/provenance_check.php
```

Skrip memeriksa: jumlah baris, distribusi label asli, pemetaan label per baris, partisi
dev+test, keberadaan catatan lisensi/sitasi, dan **integritas teks baris-per-baris** terhadap
sumber asli.

---

## 2. Temuan audit: 43 baris korpus lama kehilangan sebagian teks

Saat mencocokkan korpus repo dengan berkas asli, ditemukan **45 baris berbeda**:

| Kategori | Jumlah | Penjelasan |
|---|---|---|
| `exact` | 1.098 | identik setelah `mask_text()` |
| `overmask` | 43 | sebagian isi hilang karena skrip masking nama lama mengganti potongan teks dengan `[nama]` |
| `maskvariant` | 2 | hanya berbeda cara menyamarkan deret angka (baris 155 & 325) |

Contoh kerusakan (kiri: sumber asli, kanan: korpus lama):

```
Yuk INTERNET-an NGEBUT utk akses FB, Twitter, & Chatting ...
Yuk INTERNET-an [nama]ter, & Chatting ...

Ass,maaf sy WAHYU.mengenai Mobil bpk yg mau di jual sy sudah lihat ...
Ass,maaf sy WAHYU.mengenai Mobil bpk [nama]ihat ...

Bpk/Ibu Mengenai Rekening Anda Terpilih Sebagai Pemenang ...
Bpk/Ibu [nama]rpilih Sebagai Pemenang ...
```

Penyebab: skrip konversi lama menyamarkan nama dengan pola yang terlalu luas, sehingga
memotong kata biasa. Kerusakan ini **menghapus** isi pesan (tidak menambah teks palsu) dan
lebih sering mengenai kelas `scam` (39 dari 45 baris).

---

## 3. Korpus rekonstruksi (`dataset.real_indo_sms_v2`)

Korpus dibangun ulang langsung dari berkas asli memakai `mask_text()` saat ini:

```bash
php tests/rebuild_corpus.php
```

Hasil yang diverifikasi skrip:

- 1.143 baris, label & kategori **tidak berubah satu pun** (0 baris).
- Pembagian dev/test **identik** dengan split lama (indeks baris sama; 800 dev + 343 test,
  stratified, seed 42). Skrip membuktikan hal ini dengan mereproduksi split lama lebih dulu.
- 45 teks berubah (33 di dev, 12 di test; 39 kelas `scam`, 6 `bukan_scam`).
- 0 placeholder `[nama]` tersisa, 0 kebocoran PII (`mask_text` idempoten).
- `config/rules.php` **tidak disentuh**.

Berkas: `tests/dataset.real_indo_sms_v2.csv`, `.v2.dev.csv`, `.v2.test.csv`.
Korpus lama tetap disimpan sebagai `tests/dataset.real_indo_sms*.csv` untuk reproduksi angka
historis (`php tests/audit_dataset.php --dataset=tests/dataset.real_indo_sms`).

### Dampak terhadap metrik (test set, n = 343, aturan beku)

| Metode | Korpus lama (v1) | Korpus rekonstruksi (v2) |
|---|---|---|
| Aturan | Acc 0,910 / P 0,949 / R 0,733 / F1 0,827 | **identik** (TP74/FP4/FN27/TN238) |
| Naive Bayes | Acc 0,962 / P 0,923 / R 0,950 / F1 0,937 (FP 8) | Acc 0,965 / P 0,932 / R 0,950 / F1 0,941 (FP 7) |
| Hibrida produksi | Acc 0,965 / P 0,932 / R 0,950 / F1 0,941 (FP 7) | Acc 0,965 / P 0,932 / R 0,950 / F1 0,941 (FP 7) |

Kesimpulan: perbaikan teks **tidak mengubah** hasil aturan maupun arah kesimpulan
(Naive Bayes tetap lebih tinggi secara signifikan; McNemar aturan vs NB p = 0,0013).
Pada dev 5-fold CV, hibrida bergeser tipis: 221/14/13 (v1: 222/15/12).

> Catatan metodologis: penggantian teks adalah **perbaikan integritas data**, bukan
> penyetelan aturan. Tidak ada bobot/regex/ambang yang diubah setelah melihat data uji.
> Karena itu angka v2 boleh dilaporkan, dengan menyebutkan versi korpus dan menyediakan v1
> sebagai pembanding (transparansi).

---

## 4. Alur relabeling & uji kesepakatan (Masalah Terbuka #1)

Empat langkah, semuanya CLI native:

```bash
# 1) Buat lembar anotasi buta (335 baris scam + 100 kontrol bukan_scam)
php tests/relabel_export.php
#    -> tests/relabel/kunci.csv      (koordinator saja)
#    -> tests/relabel/lembar_A.csv   (anotator A, urutan diacak)
#    -> tests/relabel/lembar_B.csv   (anotator B, urutan diacak berbeda)
#    -> tests/relabel/panduan.md     (definisi label & prosedur)

# 2) (opsional) antrean prioritas berbasis heuristik, BUKAN label
php tests/label_noise_prescreen.php
#    -> tests/relabel/pratinjau_ai.csv

# 3) Setelah dua anotator selesai: kesepakatan + estimasi noise label
php tests/relabel_merge.php
#    -> tests/relabel/gabungan.csv   (untuk php tests/kappa.php)
#    -> tests/relabel/perbedaan.csv  (baris yang perlu adjudikasi)
#    -> tests/relabel/label_baru.csv (label final: sepakat atau hasil adjudikasi)

# 4) Evaluasi ulang memakai label baru (aturan tetap beku)
php tests/evaluate_relabeled.php --labels=tests/relabel/label_baru.csv
```

Ketentuan main:

1. Dua anotator **independen**, tidak melihat `kunci.csv` maupun lembar anotator lain.
2. Baris yang berbeda pendapat diselesaikan lewat diskusi; tulis hasilnya di
   `tests/relabel/keputusan.csv` (kolom `id,label_baru`), lalu jalankan ulang langkah 3.
3. Laporkan **Cohen's kappa** (Landis & Koch: ≥ 0,61 substansial) beserta persentase
   kesepakatan, dan laporkan metrik dengan **label lama dan label baru**.
4. Lembar yang sudah terisi **jangan** di-commit dengan label karangan; label harus berasal
   dari anotator manusia yang tercatat namanya.

### Antrean prioritas (pratinjau heuristik, bukan label)

Dari 335 baris berlabel `scam`, **59 baris tidak memicu satu pun aturan** (skor < 30):
32 di dev dan 27 di test. Inilah 27 *false negative* pada test. `pratinjau_ai.csv`
mengurutkannya menurut kemiripan dengan pola promosi sah (mis. promo operator, iklan
penjualan, software SMS gateway) agar anotator memeriksa yang paling mencurigakan lebih dulu.

Pratinjau ini **tidak boleh** dilaporkan sebagai hasil anotasi. Fungsinya hanya memandu
urutan pemeriksaan.

---

## 5. Yang perlu ditulis di jurnal

1. Sumber, lisensi, sitasi, dan checksum dataset (bagian 1).
2. Prosedur penyamaran PII dan bukti 0 kebocoran.
3. Temuan kerusakan teks pada korpus lama + prosedur rekonstruksi + bukti split tidak berubah
   (bagian 2–3). Ini justru memperkuat bagian metodologi.
4. Prosedur split dev/test (stratified, seed 42, rasio 70/30) dan bukti tidak ada duplikat
   lintas split (0 duplikat eksak, 10 near-duplicate Jaccard ≥ 0,80).
5. Nilai kappa dan metrik dengan label lama vs label baru setelah relabeling.
6. Keterbatasan: korpus SMS 2013–2016, dominan bahasa informal, noise label bawaan sumber,
   dan modus scam yang terus berubah.

---

## 6. Perintah verifikasi terkait

```bash
php tests/provenance_check.php                  # 12 pemeriksaan provenans & integritas teks
php tests/rebuild_corpus.php                    # bangun ulang korpus v2 (idempoten)
php tests/audit_dataset.php                     # audit + evaluasi lengkap (default korpus v2)
php tests/label_noise_prescreen.php             # antrean prioritas relabel
php tests/relabel_export.php                    # lembar anotasi buta
php tests/relabel_merge.php                     # kappa + noise label + label_baru.csv
php tests/evaluate_relabeled.php --labels=...   # metrik dengan label baru
```
