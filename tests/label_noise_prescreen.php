<?php

declare(strict_types=1);

/**
 * Pratinjau (prescreen) kandidat noise label — BUKAN pelabelan.
 *
 * Skrip ini menyusun antrean prioritas untuk anotator manusia: baris berlabel `scam`
 * yang TIDAK memicu satu pun aturan red flag (skor < ambang waspada), diurutkan menurut
 * kemiripannya dengan pola promosi/iklan sah. Tujuannya hanya membantu anotator menemukan
 * baris yang paling mungkin salah label, seperti yang dibahas pada Masalah Terbuka #1.
 *
 * Keluaran: tests/relabel/pratinjau_ai.csv (id, split, skor, indikasi, text)
 * Pemakaian: php tests/label_noise_prescreen.php [--dataset=prefix] [--out=dir]
 */

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/lib.php';

use App\Helpers\Scoring;

[$pos, $opt] = parse_args($argv);
$corpusOpt = $opt['dataset'] ?? '';
$prefix = $corpusOpt === ''
    ? __DIR__ . '/dataset.real_indo_sms_v2'
    : (is_file($corpusOpt . '.csv') ? $corpusOpt : __DIR__ . '/' . $corpusOpt);
$outDir = $opt['out'] ?? __DIR__ . '/relabel';

[$rows] = read_csv_rows($prefix . '.csv');
[$devIdx, $testIdx] = stratified_split($rows, 0.3, 42);
$isTest = array_fill_keys($testIdx, true);

$cfg = config('app');
$threshold = (int) $cfg['threshold_warn'];
$scoring = new Scoring(config('rules'), $cfg['threshold_warn'], $cfg['threshold_danger']);

// Penanda promosi/iklan sah (bukan bukti label benar, hanya untuk pengurutan antrean).
$promoHints = [
    'promo', 'diskon', 'disc', 'cashback', 'voucher', 'bonus', 'gratis', 'paket', 'kuota',
    'harga', 'murah', 'spesial', 'penawaran', 'beli', 'jual', 'toko', 'agen', 'reseller',
    'pulsa', 'internet', 'sms center', 'sms gateway', 'undangan', 'info lowongan',
];
// Penanda tipikal penipuan (kalau muncul, baris tetap perlu diperiksa tetapi bukan prioritas).
$scamHints = [
    'transfer', 'rekening', 'pin', 'otp', 'kode', 'hadiah', 'undian', 'menang', 'pemenang',
    'klik', 'www.', 'http', 'ktp', 'pinjaman', 'bpkb', 'investasi',
];

$queue = [];
foreach ($rows as $i => $r) {
    if ($r['label'] !== 'scam') {
        continue;
    }
    $res = $scoring->analyze($r['text']);
    if ($res['score'] >= $threshold) {
        continue;
    }
    $low = mb_strtolower($r['text'], 'UTF-8');
    $promo = 0;
    $scam = 0;
    foreach ($promoHints as $h) {
        if (str_contains($low, $h)) {
            $promo++;
        }
    }
    foreach ($scamHints as $h) {
        if (str_contains($low, $h)) {
            $scam++;
        }
    }
    $queue[] = [
        'id' => (string) ($i + 1),
        'split' => isset($isTest[$i]) ? 'test' : 'dev',
        'skor' => (string) $res['score'],
        'indikasi' => sprintf('promo=%d scam=%d', $promo, $scam),
        'text' => $r['text'],
        '_promo' => $promo,
        '_scam' => $scam,
    ];
}

usort($queue, static fn (array $a, array $b): int => [$b['_promo'], $a['_scam'], (int) $a['id']]
    <=> [$a['_promo'], $b['_scam'], (int) $b['id']]);

if (!is_dir($outDir) && !mkdir($outDir, 0777, true) && !is_dir($outDir)) {
    fwrite(STDERR, "Tidak bisa membuat direktori {$outDir}\n");
    exit(1);
}
$outPath = $outDir . '/pratinjau_ai.csv';
$out = [];
foreach ($queue as $q) {
    unset($q['_promo'], $q['_scam']);
    $out[] = $q;
}
write_csv_rows($outPath, ['id', 'split', 'skor', 'indikasi', 'text'], $out);

$scamTotal = 0;
foreach ($rows as $r) {
    $scamTotal += $r['label'] === 'scam' ? 1 : 0;
}
$nTest = count(array_filter($queue, static fn (array $q): bool => $q['split'] === 'test'));

echo "======================================================================\n";
echo "PRATINJAU KANDIDAT NOISE LABEL (BUKAN LABEL FINAL)\n";
echo "======================================================================\n";
printf("Korpus            : %s\n", basename($prefix));
printf("Ambang waspada    : %d\n", $threshold);
printf("Baris berlabel scam: %d\n", $scamTotal);
printf("Tidak memicu aturan: %d (dev %d, test %d)\n", count($queue), count($queue) - $nTest, $nTest);
printf("Antrean prioritas : %s\n", $outPath);
echo "\nUrutan teratas (paling mirip promosi sah, tanpa penanda penipuan):\n";
foreach (array_slice($queue, 0, 10) as $q) {
    printf("  id %-5s %-4s skor %-3s %-16s %s\n", $q['id'], $q['split'], $q['skor'], $q['indikasi'],
        mb_strimwidth($q['text'], 0, 68, '...'));
}
echo "\nCatatan: ini pratinjau heuristik oleh program, bukan anotasi. Dua anotator manusia\n";
echo "tetap harus mengisi lembar_A.csv dan lembar_B.csv secara independen.\n";
