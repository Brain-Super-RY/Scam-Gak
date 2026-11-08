<?php

declare(strict_types=1);

/**
 * Evaluasi detektor rule-based terhadap dataset berlabel.
 * Pakai: php tests/evaluate.php [path/ke/dataset.csv]
 * Format CSV: kolom "text" dan "label" (scam | bukan_scam). Teks wajib sudah disamarkan.
 *
 * Prediksi positif (scam) = level bukan "low" (skor >= ambang Waspada).
 * CATATAN: dataset.sample.csv hanya contoh sintetis untuk menguji skrip, BUKAN untuk dilaporkan di jurnal.
 */

require __DIR__ . '/../app/bootstrap.php';

use App\Helpers\Scoring;

$path = $argv[1] ?? __DIR__ . '/dataset.sample.csv';
if (!is_file($path)) {
    fwrite(STDERR, "Dataset tidak ditemukan: {$path}\n");
    exit(1);
}

$cfg = config('app');
$scoring = new Scoring(config('rules'), $cfg['threshold_warn'], $cfg['threshold_danger']);

$handle = fopen($path, 'rb');
$header = fgetcsv($handle, 0, ',', '"', '');
$textIdx = array_search('text', $header, true);
$labelIdx = array_search('label', $header, true);
if ($textIdx === false || $labelIdx === false) {
    fwrite(STDERR, "CSV harus punya kolom text dan label.\n");
    exit(1);
}

$tp = $fp = $fn = $tn = 0;
$wrong = [];
while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
    if (count($row) <= max($textIdx, $labelIdx)) {
        continue;
    }
    $actual = $row[$labelIdx] === 'scam';
    $res = $scoring->analyze($row[$textIdx]);
    $pred = $res['level'] !== 'low';

    if ($pred && $actual) { $tp++; }
    elseif ($pred && !$actual) { $fp++; $wrong[] = ['FP', $res['score'], $row[$textIdx]]; }
    elseif (!$pred && $actual) { $fn++; $wrong[] = ['FN', $res['score'], $row[$textIdx]]; }
    else { $tn++; }
}
fclose($handle);

$n = $tp + $fp + $fn + $tn;
$div = static fn (float $a, float $b): float => $b > 0 ? $a / $b : 0.0;
$accuracy = $div($tp + $tn, $n);
$precision = $div($tp, $tp + $fp);
$recall = $div($tp, $tp + $fn);
$f1 = $div(2 * $precision * $recall, $precision + $recall);

printf("Sampel     : %d\n", $n);
printf("Ambang     : Waspada >= %d, Kemungkinan scam >= %d\n\n", $cfg['threshold_warn'], $cfg['threshold_danger']);
printf("Confusion matrix (positif = scam)\n");
printf("             Prediksi scam | Prediksi bukan\n");
printf("Aktual scam  %13d | %14d\n", $tp, $fn);
printf("Aktual bukan %13d | %14d\n\n", $fp, $tn);
printf("Accuracy   : %.3f\n", $accuracy);
printf("Precision  : %.3f\n", $precision);
printf("Recall     : %.3f\n", $recall);
printf("F1-score   : %.3f\n", $f1);

if ($wrong) {
    echo "\nSalah klasifikasi:\n";
    foreach ($wrong as [$type, $score, $text]) {
        printf("  [%s] skor %3d : %s\n", $type, $score, mb_strimwidth($text, 0, 90, '…'));
    }
}
