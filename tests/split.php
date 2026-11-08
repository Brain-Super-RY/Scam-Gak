<?php

declare(strict_types=1);

/**
 * Pisahkan dataset menjadi DEV dan TEST (stratified, deterministik).
 * Pakai: php tests/split.php data.csv [--test=0.3] [--seed=42]
 * Hasil: data.dev.csv dan data.test.csv di folder yang sama.
 * Aturan emas: jangan melihat/menyetel apa pun berdasarkan data.test.csv sampai evaluasi akhir.
 */

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/lib.php';

[$pos, $opt] = parse_args($argv);
$path = $pos[0] ?? null;
if ($path === null) {
    fwrite(STDERR, "Pakai: php tests/split.php data.csv [--test=0.3] [--seed=42]\n");
    exit(1);
}
$ratio = (float) ($opt['test'] ?? 0.3);
$seed = (int) ($opt['seed'] ?? 42);
if ($ratio <= 0 || $ratio >= 1) {
    fwrite(STDERR, "--test harus di antara 0 dan 1.\n");
    exit(1);
}

[$rows, $header] = read_csv_rows($path);
$groups = ['scam' => [], 'bukan_scam' => []];
foreach ($rows as $r) {
    if (isset($groups[$r['label'] ?? ''])) {
        $groups[$r['label']][] = $r;
    }
}

mt_srand($seed);
$dev = $test = [];
foreach ($groups as $items) {
    shuffle($items);
    $nTest = (int) round(count($items) * $ratio);
    $test = array_merge($test, array_slice($items, 0, $nTest));
    $dev = array_merge($dev, array_slice($items, $nTest));
}
shuffle($dev);
shuffle($test);

$base = preg_replace('/\.csv$/i', '', $path);
write_csv_rows($base . '.dev.csv', $header, $dev);
write_csv_rows($base . '.test.csv', $header, $test);
printf("DEV : %d baris -> %s.dev.csv\nTEST: %d baris -> %s.test.csv\n", count($dev), $base, count($test), $base);
