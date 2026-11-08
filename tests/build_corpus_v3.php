<?php

declare(strict_types=1);

/**
 * Script untuk membangun Dataset Korpus v3 (Komposit):
 * Menggabungkan Korpus SMS v2 (1.143 sampel) + Dataset WhatsApp Modern 2024-2026 (200 sampel).
 * Total korpus v3 = 1.343 sampel.
 * 
 * Melakukan pembagian dev/test set secara stratified deterministik (seed 42, rasio 70:30):
 * - dataset.real_indo_sms_v3.csv (1.343 sampel)
 * - dataset.real_indo_sms_v3.dev.csv (940 sampel untuk data latih / dev)
 * - dataset.real_indo_sms_v3.test.csv (403 sampel untuk evaluasi / test)
 * 
 * Memperbarui model cache produksi di storage/nb.cache.php.
 */

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/lib.php';

use App\Helpers\NaiveBayes;

$v2File = __DIR__ . '/dataset.real_indo_sms_v2.csv';
$waFile = __DIR__ . '/dataset.external_wa_2026.csv';

$outPrefix = __DIR__ . '/dataset.real_indo_sms_v3';

[$v2Rows] = read_csv_rows($v2File);
[$waRows] = read_csv_rows($waFile);

echo "Membaca data sumber:\n";
echo "- SMS v2        : " . count($v2Rows) . " sampel\n";
echo "- WA Modern 2026: " . count($waRows) . " sampel\n";

$combinedRows = [];
foreach ($v2Rows as $r) {
    $combinedRows[] = [
        'text'      => $r['text'],
        'label'     => $r['label'],
        'category'  => $r['category'] ?? 'umum',
        'source'    => $r['source'] ?? 'sms_v2',
        'annotator' => $r['annotator'] ?? 'publik_terverifikasi',
    ];
}

foreach ($waRows as $r) {
    $combinedRows[] = [
        'text'      => $r['text'],
        'label'     => $r['label'],
        'category'  => $r['category'] ?? 'wa_modern',
        'source'    => $r['source'] ?? 'laporan_wa_2024_2026',
        'annotator' => 'tim_peneliti_scamgak',
    ];
}

$totalCombined = count($combinedRows);
echo "Total Korpus Gabungan v3: {$totalCombined} sampel\n";

// Stratified Split 70% Dev, 30% Test deterministik (seed 42)
[$devIdx, $testIdx] = stratified_split($combinedRows, 0.3, 42);

$devRows = [];
foreach ($devIdx as $i) {
    $devRows[] = $combinedRows[$i];
}

$testRows = [];
foreach ($testIdx as $i) {
    $testRows[] = $combinedRows[$i];
}

echo "Pembagian Split:\n";
echo "- Dev (Training Set) : " . count($devRows) . " sampel\n";
echo "- Test (Evaluation)  : " . count($testRows) . " sampel\n";

$headers = ['text', 'label', 'category', 'source', 'annotator'];

write_csv_rows($outPrefix . '.csv', $headers, $combinedRows);
write_csv_rows($outPrefix . '.dev.csv', $headers, $devRows);
write_csv_rows($outPrefix . '.test.csv', $headers, $testRows);

echo "\nBerkas berhasil dibuat:\n";
echo "- {$outPrefix}.csv\n";
echo "- {$outPrefix}.dev.csv\n";
echo "- {$outPrefix}.test.csv\n";

// Pelatihan Ulang Model Naive Bayes untuk Produksi
echo "\nMelatih model Naive Bayes pada dataset latih dev (n=" . count($devRows) . ")...\n";
$trainSamples = [];
foreach ($devRows as $r) {
    $trainSamples[] = ['text' => $r['text'], 'label' => $r['label']];
}

$nb = new NaiveBayes(1.0, true);
$nb->train($trainSamples);

// Simpan ke storage/nb.cache.php
$cacheFile = BASE_PATH . '/storage/nb.cache.php';
$payload = "<?php\nreturn " . var_export([
    'tokenCount' => (function() use ($nb) {
        $ref = new ReflectionProperty($nb, 'tokenCount');
        return $ref->getValue($nb);
    })(),
    'tokenTotal' => (function() use ($nb) {
        $ref = new ReflectionProperty($nb, 'tokenTotal');
        return $ref->getValue($nb);
    })(),
    'docCount'   => (function() use ($nb) {
        $ref = new ReflectionProperty($nb, 'docCount');
        return $ref->getValue($nb);
    })(),
    'vocab'      => (function() use ($nb) {
        $ref = new ReflectionProperty($nb, 'vocab');
        return $ref->getValue($nb);
    })(),
], true) . ";\n";

file_put_contents($cacheFile, $payload, LOCK_EX);
echo "Model produksi tersimpan di {$cacheFile} (" . strlen($payload) . " byte).\n";
