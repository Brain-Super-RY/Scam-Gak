<?php

declare(strict_types=1);

/**
 * Evaluasi Ketahanan Detektor pada Kumpulan Data Eksternal WhatsApp & Modus Modern (2024–2026).
 *
 * Menguji 3 metode pada 100 sampel nyata modern (50 scam modern + 50 bukan scam / kontrol):
 * 1. Aturan Heuristik (18 aturan dibekukan)
 * 2. Model Naive Bayes (korpus Indonesia)
 * 3. Hibrida Produksi (Aturan + NB >= 0.85 elevasi)
 *
 * Menghitung Akurasi, Presisi, Recall, F1-Score (dengan 95% Bootstrap CI), dan McNemar test.
 *
 * Jalankan: php tests/evaluate_external_wa.php
 */

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/lib.php';

use App\Helpers\Metrics;
use App\Helpers\NaiveBayes;
use App\Helpers\Scoring;
use App\Models\RedFlag;

$csvPath = __DIR__ . '/dataset.external_wa_2026.csv';
[$rows, $header] = read_csv_rows($csvPath);

echo "========================================================================\n";
echo "EVALUASI KETAHANAN PADA MODUS SCAM MODERN (WHATSAPP/TELEGRAM 2024-2026)\n";
echo "========================================================================\n";
echo "Berkas Uji Eksternal : {$csvPath}\n";
$nScam = count(array_filter($rows, fn($r) => $r['label'] === 'scam'));
$nBukan = count($rows) - $nScam;
echo "Total Sampel Uji     : " . count($rows) . " sampel nyata ({$nScam} scam, {$nBukan} bukan_scam)\n\n";

$cfg = config('app');
$rules = RedFlag::active();
$scoring = new Scoring($rules, $cfg['threshold_warn'], $cfg['threshold_danger']);
$nb = NaiveBayes::cached();

$yTrue = [];
$yPredRules = [];
$yPredNb = [];
$yPredHybrid = [];

$categoryStats = [];

foreach ($rows as $r) {
    $text = $r['text'];
    $actual = ($r['label'] === 'scam');
    $cat = $r['category'] ?? 'umum';
    $yTrue[] = $actual;

    if (!isset($categoryStats[$cat])) {
        $categoryStats[$cat] = ['total' => 0, 'rules_correct' => 0, 'nb_correct' => 0, 'hybrid_correct' => 0];
    }
    $categoryStats[$cat]['total']++;

    // 1. Scoring Aturan
    $resRules = $scoring->analyze($text);
    $predRule = ($resRules['level'] === 'medium' || $resRules['level'] === 'high');
    $yPredRules[] = $predRule;
    if ($predRule === $actual) {
        $categoryStats[$cat]['rules_correct']++;
    }

    // 2. Naive Bayes
    $predNbVal = false;
    $nbProb = 0.0;
    if ($nb !== null) {
        $nbRes = $nb->predict($text);
        $predNbVal = ($nbRes['label'] === 'scam');
        $nbProb = $nbRes['prob_scam'];
    }
    $yPredNb[] = $predNbVal;
    if ($predNbVal === $actual) {
        $categoryStats[$cat]['nb_correct']++;
    }

    // 3. Hibrida Produksi (Aturan + NB elevasi bila level low & prob >= 0.85 & tanpa safe note)
    $predHybrid = $predRule;
    if (!$predRule && empty($resRules['safe_note']) && $nbProb >= 0.85) {
        $predHybrid = true;
    }
    $yPredHybrid[] = $predHybrid;
    if ($predHybrid === $actual) {
        $categoryStats[$cat]['hybrid_correct']++;
    }
}

// Hitung metrik biner
$mRules = Metrics::binary($yTrue, $yPredRules);
$mNb = Metrics::binary($yTrue, $yPredNb);
$mHybrid = Metrics::binary($yTrue, $yPredHybrid);

$ciF1Rules = bootstrap_f1_ci($yTrue, $yPredRules, 1000, 42);
$ciF1Nb = bootstrap_f1_ci($yTrue, $yPredNb, 1000, 42);
$ciF1Hybrid = bootstrap_f1_ci($yTrue, $yPredHybrid, 1000, 42);

// Tampilkan Tabel Hasil
printf("%-20s | %-6s | %-6s | %-6s | %-24s | %-12s\n", "Metode Deteksi", "Akurasi", "Presisi", "Recall", "F1-Score [95% CI]", "TP/FP/FN/TN");
echo str_repeat("-", 85) . "\n";

printf(
    "%-20s | %6.3f | %6.3f | %6.3f | %6.3f [%.3f, %.3f] | %d/%d/%d/%d\n",
    "Aturan Heuristik",
    $mRules['accuracy'],
    $mRules['precision'],
    $mRules['recall'],
    $mRules['f1'],
    $ciF1Rules[0],
    $ciF1Rules[1],
    $mRules['tp'],
    $mRules['fp'],
    $mRules['fn'],
    $mRules['tn']
);

printf(
    "%-20s | %6.3f | %6.3f | %6.3f | %6.3f [%.3f, %.3f] | %d/%d/%d/%d\n",
    "Naive Bayes",
    $mNb['accuracy'],
    $mNb['precision'],
    $mNb['recall'],
    $mNb['f1'],
    $ciF1Nb[0],
    $ciF1Nb[1],
    $mNb['tp'],
    $mNb['fp'],
    $mNb['fn'],
    $mNb['tn']
);

printf(
    "%-20s | %6.3f | %6.3f | %6.3f | %6.3f [%.3f, %.3f] | %d/%d/%d/%d\n",
    "Hibrida Produksi",
    $mHybrid['accuracy'],
    $mHybrid['precision'],
    $mHybrid['recall'],
    $mHybrid['f1'],
    $ciF1Hybrid[0],
    $ciF1Hybrid[1],
    $mHybrid['tp'],
    $mHybrid['fp'],
    $mHybrid['fn'],
    $mHybrid['tn']
);

// Uji McNemar
$b1 = 0; $c1 = 0;
$b2 = 0; $c2 = 0;
for ($i = 0; $i < count($yTrue); $i++) {
    $rCorrect = ($yPredRules[$i] === $yTrue[$i]);
    $nbCorrect = ($yPredNb[$i] === $yTrue[$i]);
    $hyCorrect = ($yPredHybrid[$i] === $yTrue[$i]);

    if ($rCorrect && !$nbCorrect) $b1++;
    if (!$rCorrect && $nbCorrect) $c1++;

    if ($rCorrect && !$hyCorrect) $b2++;
    if (!$rCorrect && $hyCorrect) $c2++;
}
$pMcNemarNb = mcnemar_p($b1, $c1);
$pMcNemarHy = mcnemar_p($b2, $c2);

echo "\nUji Signifikansi (McNemar Test):\n";
echo "- Aturan vs Naive Bayes : b={$b1}, c={$c1}, p = " . number_format($pMcNemarNb, 4) . "\n";
echo "- Aturan vs Hibrida     : b={$b2}, c={$c2}, p = " . number_format($pMcNemarHy, 4) . "\n";

// Rincian Akurasi per Kategori
echo "\nRINCIAN TINGKAT AKURASI PER KATEGORI MODUS:\n";
echo str_repeat("-", 70) . "\n";
printf("%-24s | %-6s | %-12s | %-12s | %-12s\n", "Kategori Modus", "Jumlah", "Aturan", "Naive Bayes", "Hibrida");
echo str_repeat("-", 70) . "\n";
foreach ($categoryStats as $cat => $st) {
    $rPct = round(($st['rules_correct'] / $st['total']) * 100, 1);
    $nbPct = round(($st['nb_correct'] / $st['total']) * 100, 1);
    $hyPct = round(($st['hybrid_correct'] / $st['total']) * 100, 1);
    printf("%-24s | %-6d | %5.1f%% (%d/%d) | %5.1f%% (%d/%d) | %5.1f%% (%d/%d)\n",
        $cat, $st['total'],
        $rPct, $st['rules_correct'], $st['total'],
        $nbPct, $st['nb_correct'], $st['total'],
        $hyPct, $st['hybrid_correct'], $st['total']
    );
}
echo str_repeat("-", 70) . "\n";
