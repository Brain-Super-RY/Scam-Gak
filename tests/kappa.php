<?php

declare(strict_types=1);

/**
 * Kesepakatan antar-anotator (Cohen's kappa) untuk dua anotator.
 * Pakai: php tests/kappa.php data.csv   (kolom: text, label_a, label_b)
 * Menampilkan persentase kesepakatan, kappa, interpretasi (Landis & Koch), dan daftar baris yang berbeda.
 */

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/lib.php';

[$pos] = parse_args($argv);
[$rows] = read_csv_rows($pos[0] ?? '');

$pairs = [];
foreach ($rows as $i => $r) {
    $a = trim($r['label_a'] ?? '');
    $b = trim($r['label_b'] ?? '');
    if ($a !== '' && $b !== '') {
        $pairs[] = [$a, $b, $r['text'] ?? '', $i + 2];
    }
}
$n = count($pairs);
if ($n === 0) {
    fwrite(STDERR, "Tidak ada baris dengan label_a dan label_b terisi.\n");
    exit(1);
}

$cats = [];
foreach ($pairs as [$a, $b]) {
    $cats[$a] = $cats[$b] = true;
}
$cats = array_keys($cats);

$agree = 0;
$ma = $mb = array_fill_keys($cats, 0);
foreach ($pairs as [$a, $b]) {
    $agree += $a === $b ? 1 : 0;
    $ma[$a]++;
    $mb[$b]++;
}
$po = $agree / $n;
$pe = 0.0;
foreach ($cats as $c) {
    $pe += ($ma[$c] / $n) * ($mb[$c] / $n);
}
$kappa = $pe >= 1.0 ? 1.0 : ($po - $pe) / (1 - $pe);

// Pembulatan 2 desimal agar batas kategori tidak meleset oleh galat float (Landis & Koch, 1977)
$k2 = round($kappa, 2);
$interp = match (true) {
    $k2 < 0.0   => 'lebih buruk dari kebetulan',
    $k2 <= 0.20 => 'sangat rendah (slight)',
    $k2 <= 0.40 => 'rendah (fair)',
    $k2 <= 0.60 => 'sedang (moderate)',
    $k2 <= 0.80 => 'substansial (substantial)',
    default     => 'hampir sempurna (almost perfect)',
};

printf("Baris dinilai      : %d\n", $n);
printf("Kesepakatan        : %.1f%% (%d dari %d)\n", $po * 100, $agree, $n);
printf("Kesepakatan acak   : %.3f\n", $pe);
printf("Cohen's kappa      : %.3f  (%s)\n", $kappa, $interp);

$diff = array_filter($pairs, fn (array $p): bool => $p[0] !== $p[1]);
if ($diff) {
    echo "\nBaris yang berbeda (selesaikan lewat diskusi/anotator ketiga):\n";
    foreach ($diff as [$a, $b, $text, $line]) {
        printf("  baris %d  A=%s  B=%s : %s\n", $line, $a, $b, mb_strimwidth($text, 0, 70, '…'));
    }
}
