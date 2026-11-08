# Panduan Anotasi Ulang Label (Scam Gak?)

## Tugas
Tentukan untuk setiap pesan: **scam** atau **bukan_scam**. Isi kolom `label_a`
(pada `lembar_A.csv`) atau `label_b` (pada `lembar_B.csv`). Jangan mengubah kolom lain.

## Definisi
- **scam**: pesan yang berniat menipu penerima agar menyerahkan **uang, data, kode rahasia,
  atau akses** (hadiah/undian palsu, loker palsu, phishing bank, mengaku kenalan/instansi,
  investasi/pinjol palsu, minta transfer, minta OTP/PIN).
- **bukan_scam**: pesan sah atau tidak berniat menipu, **termasuk** yang memuat kata sensitif
  secara wajar: OTP asli satu arah, peringatan anti-penipuan, tagihan resmi, promo toko/operator
  resmi, obrolan biasa, undangan, info kampus.

## Kasus abu-abu
Promosi agresif, MLM, atau spam iklan yang **tidak** meminta uang/data/kode rahasia:
beri label `bukan_scam` dan tulis alasan singkat di kolom `catatan`
(mis. `promo operator sah`, `iklan penjualan mobil`, `pinjol - perlu diskusi`).
Aturan penentu: apakah ada niat memperoleh uang/data/kode dengan cara menipu.

## Aturan main
1. Kerjakan sendiri, tanpa melihat lembar anotator lain atau `kunci.csv`.
2. Nilai berdasarkan isi pesan saja (bukan reputasi pengirim yang tidak terlihat).
3. Jangan mengosongkan baris. Kalau ragu, tetap pilih salah satu dan tandai di `catatan`.
4. Setelah selesai, serahkan berkas ke koordinator. Koordinator menjalankan:
   `php tests/relabel_merge.php`

## Komposisi lembar
- 335 pesan berlabel lama `scam`
- 100 pesan kontrol berlabel lama `bukan_scam`
- Total 335 + 100 baris; urutan sengaja diacak dan berbeda antar-anotator.
