# Berkas Sumber Dataset (arsip provenans)

Direktori ini menyimpan **berkas asli** korpus SMS yang dipakai Scam Gak?, agar asal-usul data
bisa diverifikasi ulang kapan saja (Masalah Terbuka #2 di `CLAUDE.md`).

## Berkas

| Berkas | Keterangan |
|---|---|
| `dataset_sms_spam_v1.csv` | Dataset asli, 1.143 baris, kolom `Teks,label` (130.038 byte) |
| `penjelasan.txt` | Catatan lisensi, label, jumlah kelas, dan sitasi dari pembuat dataset |

- **SHA-256** `dataset_sms_spam_v1.csv`:
  `206e8cb15de401b499df4323c58527e9e6eb9e70608bafabeec3516a6d0d717c`
- **Sumber resmi (Google Drive, tautan dari daftar id-nlp-resource):**
  <https://drive.google.com/file/d/1-stKadfTgJLtYsHWqXhGO3nTjKVFxm_Q/view>
  (tautan ini juga tercantum di <https://github.com/kmkurn/id-nlp-resource> bagian *Text classification*)
- **Lisensi:** CC BY-SA 4.0 — <https://creativecommons.org/licenses/by-sa/4.0/>
- **Sitasi yang diminta pembuat dataset:**
  Rahmi, F. & Wibisono, Y. (2016). *Aplikasi SMS Spam Filtering pada Android menggunakan
  Naive Bayes.* Unpublished manuscript.

## Label asli

| Nilai | Arti | Jumlah | Pemetaan ke Scam Gak? |
|---|---|---|---|
| `0` | SMS normal | 569 | `bukan_scam` / `pesan_biasa` |
| `1` | fraud / penipuan | 335 | `scam` / `sms_penipuan` |
| `2` | promo | 239 | `bukan_scam` / `promo_resmi` |

Pembuat dataset sudah mengganti nama orang dengan `nama1` dan menghapus sebagian informasi
pribadi. Pipeline Scam Gak? menambahkan `mask_text()` untuk nomor telepon, rekening/angka
panjang, dan email.

## Cara mengunduh ulang

```powershell
# PowerShell
Invoke-WebRequest -Uri "https://drive.google.com/uc?export=download&id=1-stKadfTgJLtYsHWqXhGO3nTjKVFxm_Q" `
  -OutFile dataset_sms_spam_v1.zip
Expand-Archive dataset_sms_spam_v1.zip -DestinationPath .
```

Setelah diunduh, verifikasi:

```bash
php tests/provenance_check.php
```

## Kewajiban lisensi CC BY-SA 4.0

1. Cantumkan atribusi (Rahmi & Wibisono, 2016) dan tautan lisensi di laporan/README.
2. Turunan dataset (termasuk `tests/dataset.real_indo_sms_v2.csv` dan berkas split-nya)
   wajib dibagikan dengan lisensi yang sama (ShareAlike).
3. Jangan menambahkan pembatasan hukum/teknologi yang melarang pihak lain memakai ulang data.

## Peringatan operasional

- **Jangan** mengunggah direktori `tests/` (termasuk folder ini) ke document root produksi.
  Lihat daftar periksa deploy di `docs/HANDOVER.md` §6.
- Berkas ini hanya untuk penelitian/akademik; jangan dipakai untuk menelepon atau menghubungi
  nomor apa pun yang mungkin tersisa di dalam teks.
