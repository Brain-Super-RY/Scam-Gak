<?php

declare(strict_types=1);

/**
 * Ekspor lembar anotasi buta (blind) untuk relabeling + uji kesepakatan antar-anotator.
 *
 * Menyiapkan tiga berkas di direktori keluaran:
 *   kunci.csv      : id,text,label_lama,category  (HANYA untuk koordinator, jangan dibagikan)
 *   lembar_A.csv   : id,text,label_a,catatan      (untuk anotator A, urutan diacak)
 *   lembar_B.csv   : id,text,label_b,catatan      (untuk anotator B, urutan berbeda)
 *   panduan.md     : definisi label & prosedur
 *
 * Semua 335 baris berlabel `scam` disertakan (fokus noise label), ditambah sampel
 * acak kelas `bukan_scam` sebagai kontrol agar anotator tidak bisa menebak "semua scam".
 *
 * Pemakaian:
 *   php tests/relabel_export.php
 *   php tests/relabel_export.php --scam=100 --neg=50 --seed=42 --out=tests/relabel
 */

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/lib.php';

[$pos, $opt] = parse_args($argv);
$corpusOpt = $opt['dataset'] ?? '';
$prefix = $corpusOpt === ''
    ? __DIR__ . '/dataset.real_indo_sms_v2'
    : (is_file($corpusOpt . '.csv') ? $corpusOpt : __DIR__ . '/' . $corpusOpt);
$outDir = $opt['out'] ?? __DIR__ . '/relabel';
$negN = max(0, (int) ($opt['neg'] ?? 100));
$seed = (int) ($opt['seed'] ?? 42);

[$rows] = read_csv_rows($prefix . '.csv');

$scamIdx = [];
$nonIdx = [];
foreach ($rows as $i => $r) {
    if ($r['label'] === 'scam') {
        $scamIdx[] = $i;
    } elseif ($r['label'] === 'bukan_scam') {
        $nonIdx[] = $i;
    }
}

// Sampel kelas scam: --scam=all (default) atau jumlah tertentu (acak, seed tetap).
$scamPick = $scamIdx;
$scamOpt = strtolower((string) ($opt['scam'] ?? 'all'));
if ($scamOpt !== 'all') {
    $n = max(1, (int) $scamOpt);
    mt_srand($seed);
    shuffle($scamPick);
    $scamPick = array_slice($scamPick, 0, min($n, count($scamPick)));
}

mt_srand($seed);
shuffle($nonIdx);
$nonPick = array_slice($nonIdx, 0, min($negN, count($nonIdx)));

$picked = array_merge($scamPick, $nonPick);
sort($picked);

if (!is_dir($outDir) && !mkdir($outDir, 0777, true) && !is_dir($outDir)) {
    fwrite(STDERR, "Tidak bisa membuat direktori {$outDir}\n");
    exit(1);
}

$kunci = [];
foreach ($picked as $i) {
    $kunci[] = [
        'id' => (string) ($i + 1), // nomor baris pada korpus gabungan (1-based)
        'text' => $rows[$i]['text'],
        'label_lama' => $rows[$i]['label'],
        'category' => $rows[$i]['category'] ?? '',
    ];
}

// Urutan berbeda untuk A dan B agar posisi tidak bisa dicocokkan.
$orderA = $kunci;
$orderB = $kunci;
mt_srand($seed + 1);
shuffle($orderA);
mt_srand($seed + 2);
shuffle($orderB);

$sheetA = [];
foreach ($orderA as $r) {
    $sheetA[] = ['id' => $r['id'], 'text' => $r['text'], 'label_a' => '', 'catatan' => ''];
}
$sheetB = [];
foreach ($orderB as $r) {
    $sheetB[] = ['id' => $r['id'], 'text' => $r['text'], 'label_b' => '', 'catatan' => ''];
}

write_csv_rows($outDir . '/kunci.csv', ['id', 'text', 'label_lama', 'category'], $kunci);
write_csv_rows($outDir . '/lembar_A.csv', ['id', 'text', 'label_a', 'catatan'], $sheetA);
write_csv_rows($outDir . '/lembar_B.csv', ['id', 'text', 'label_b', 'catatan'], $sheetB);

$nScam = count($scamPick);
$nNon = count($nonPick);
$guide = <<<MD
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
- {$nScam} pesan berlabel lama `scam`
- {$nNon} pesan kontrol berlabel lama `bukan_scam`
- Total {$nScam} + {$nNon} baris; urutan sengaja diacak dan berbeda antar-anotator.

MD;
file_put_contents($outDir . '/panduan.md', $guide);

echo "Lembar anotasi dibuat di: {$outDir}\n";
printf("  kunci.csv     : %d baris (JANGAN dibagikan ke anotator)\n", count($kunci));
printf("  lembar_A.csv  : %d baris (label_a kosong)\n", count($sheetA));
printf("  lembar_B.csv  : %d baris (label_b kosong)\n", count($sheetB));
printf("  panduan.md    : definisi label & prosedur\n");
printf("Komposisi: %d scam + %d kontrol bukan_scam (seed=%d)\n", $nScam, $nNon, $seed);
echo "\nLangkah berikutnya setelah dua anotator selesai:\n";
echo "  php tests/relabel_merge.php --dir={$outDir}\n";
