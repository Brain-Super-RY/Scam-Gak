<?php

declare(strict_types=1);

/** Fungsi bantu untuk skrip evaluasi (CLI). */

/** @return array{0: array<int, array<string,string>>, 1: array<int,string>} [baris, header] */
function read_csv_rows(string $path): array
{
    if (!is_file($path)) {
        fwrite(STDERR, "File tidak ditemukan: {$path}\n");
        exit(1);
    }
    $h = fopen($path, 'rb');
    $header = fgetcsv($h, 0, ',', '"', '');
    if (!$header) {
        fwrite(STDERR, "CSV kosong: {$path}\n");
        exit(1);
    }
    $rows = [];
    while (($r = fgetcsv($h, 0, ',', '"', '')) !== false) {
        if ($r === [null] || count($r) < count($header)) {
            continue;
        }
        $rows[] = array_combine($header, array_slice($r, 0, count($header)));
    }
    fclose($h);
    return [$rows, $header];
}

/** @param array<int, array<string,string>> $rows */
function write_csv_rows(string $path, array $header, array $rows): void
{
    $h = fopen($path, 'wb');
    fputcsv($h, $header, ',', '"', '');
    foreach ($rows as $row) {
        fputcsv($h, array_map(fn ($c) => $row[$c] ?? '', $header), ',', '"', '');
    }
    fclose($h);
}

/** @param array<int,string> $argv @return array{0: array<int,string>, 1: array<string,string>} [posisional, opsi] */
function parse_args(array $argv): array
{
    $pos = [];
    $opt = [];
    foreach (array_slice($argv, 1) as $a) {
        if (str_starts_with($a, '--')) {
            $kv = explode('=', substr($a, 2), 2);
            $opt[$kv[0]] = $kv[1] ?? '1';
        } else {
            $pos[] = $a;
        }
    }
    return [$pos, $opt];
}

/** @param array<int,float> $xs @return array{0:float,1:float} [rata-rata, simpangan baku sampel] */
function mean_sd(array $xs): array
{
    $n = count($xs);
    if ($n === 0) {
        return [0.0, 0.0];
    }
    $mean = array_sum($xs) / $n;
    if ($n < 2) {
        return [$mean, 0.0];
    }
    $ss = 0.0;
    foreach ($xs as $x) {
        $ss += ($x - $mean) ** 2;
    }
    return [$mean, sqrt($ss / ($n - 1))];
}

/** erfc (aproksimasi Numerical Recipes, galat < 1.2e-7). */
function erfc_approx(float $x): float
{
    $z = abs($x);
    $t = 1.0 / (1.0 + 0.5 * $z);
    $r = $t * exp(-$z * $z - 1.26551223 + $t * (1.00002368 + $t * (0.37409196 + $t * (0.09678418
        + $t * (-0.18628806 + $t * (0.27886807 + $t * (-1.13520398 + $t * (1.48851587
        + $t * (-0.82215223 + $t * 0.17087277)))))))));
    return $x >= 0 ? $r : 2.0 - $r;
}

/**
 * Uji McNemar. $b = benar pada metode A saja, $c = benar pada metode B saja.
 * Uji binomial eksak dua sisi (n <= 1000), selain itu aproksimasi normal dengan koreksi kontinuitas.
 */
function mcnemar_p(int $b, int $c): float
{
    $n = $b + $c;
    if ($n === 0) {
        return 1.0;
    }
    if ($n > 1000) {
        $z = (abs($b - $c) - 1) / sqrt($n);
        return min(1.0, erfc_approx($z / sqrt(2)));
    }
    $k = min($b, $c);
    $term = 0.5 ** $n;
    $sum = $term;
    for ($i = 0; $i < $k; $i++) {
        $term = $term * ($n - $i) / ($i + 1);
        $sum += $term;
    }
    return min(1.0, 2 * $sum);
}

/** Interval kepercayaan 95% Wilson Score untuk proporsi binomial. @return array{0:float,1:float} */function wilson_ci(int $success, int $total, float $z = 1.959964): array
{
    if ($total <= 0) {
        return [0.0, 0.0];
    }
    $p = $success / $total;
    $z2 = $z * $z;
    $denom = 1.0 + $z2 / $total;
    $center = ($p + $z2 / (2.0 * $total)) / $denom;
    $half = ($z * sqrt(($p * (1.0 - $p) + $z2 / (4.0 * $total)) / $total)) / $denom;
    return [max(0.0, $center - $half), min(1.0, $center + $half)];
}

/**
 * Bootstrap 95% CI untuk F1-score (B = 1000 iterasi, seed deterministik).
 * @param array<int,bool> $actual
 * @param array<int,bool> $pred
 * @return array{0:float,1:float}
 */
function bootstrap_f1_ci(array $actual, array $pred, int $B = 1000, int $seed = 42): array
{
    mt_srand($seed);
    $keys = array_keys($actual);
    $n = count($keys);
    if ($n === 0) {
        return [0.0, 0.0];
    }
    $f1s = [];
    for ($b = 0; $b < $B; $b++) {
        $tp = $fp = $fn = 0;
        for ($i = 0; $i < $n; $i++) {
            $k = $keys[mt_rand(0, $n - 1)];
            $a = $actual[$k];
            $p = $pred[$k];
            if ($p && $a) {
                $tp++;
            } elseif ($p && !$a) {
                $fp++;
            } elseif (!$p && $a) {
                $fn++;
            }
        }
        $denom = 2 * $tp + $fp + $fn;
        $f1s[] = $denom > 0 ? (2.0 * $tp) / $denom : 0.0;
    }
    sort($f1s);
    $lo = $f1s[(int) floor(0.025 * ($B - 1))];
    $hi = $f1s[(int) ceil(0.975 * ($B - 1))];
    return [$lo, $hi];
}

/**
 * Pisah stratified deterministik (algoritma identik dengan tests/split.php).
 *
 * @param array<int, array<string,string>> $rows
 * @return array{0: array<int,int>, 1: array<int,int>} [indeks dev, indeks test]
 */
function stratified_split(array $rows, float $ratio = 0.3, int $seed = 42): array
{
    $groups = ['scam' => [], 'bukan_scam' => []];
    foreach ($rows as $i => $r) {
        if (isset($groups[$r['label'] ?? ''])) {
            $groups[$r['label']][] = $i;
        }
    }
    $previous = mt_rand();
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
    mt_srand($previous);
    return [$dev, $test];
}
