<?php

declare(strict_types=1);

/**
 * Bandingkan metode deteksi dengan stratified k-fold cross-validation.
 *   1) Aturan (rule-based)      : tanpa pelatihan, aturan dari config/rules.php
 *   2) Naive Bayes              : dilatih ulang pada tiap fold
 *   3) Gabungan (aturan ATAU NB): scam bila salah satu menyatakan scam
 * Uji signifikansi: McNemar (aturan vs Naive Bayes) pada prediksi gabungan seluruh fold.
 *
 * Pakai (pengembangan) : php tests/compare.php data.dev.csv [--k=5] [--seed=42] [--no-bigrams]
 * Pakai (evaluasi akhir): php tests/compare.php data.dev.csv --test=data.test.csv [--no-bigrams]
 *   -> melatih Naive Bayes pada SELURUH data dev, lalu menguji semua metode pada data test.
 *      Jalankan HANYA SEKALI setelah konfigurasi dibekukan.
 * CSV: kolom text, label (scam | bukan_scam).
 *
 * PENTING: pakai file DEV untuk iterasi. Laporkan hasil akhir pada file TEST yang tidak pernah dipakai
 * untuk menyusun/menyetel aturan (lihat tests/split.php dan docs/dataset-guidelines.md).
 */

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/lib.php';

use App\Helpers\Metrics;
use App\Helpers\NaiveBayes;
use App\Helpers\Scoring;

[$pos, $opt] = parse_args($argv);
$path = $pos[0] ?? __DIR__ . '/dataset.sample.csv';
$k = (int) ($opt['k'] ?? 5);
$seed = (int) ($opt['seed'] ?? 42);
$bigrams = !isset($opt['no-bigrams']);

[$rows] = read_csv_rows($path);
$samples = [];
foreach ($rows as $r) {
    $label = $r['label'] ?? '';
    if (!in_array($label, ['scam', 'bukan_scam'], true) || trim($r['text'] ?? '') === '') {
        continue;
    }
    $samples[] = ['text' => $r['text'], 'label' => $label, 'actual' => $label === 'scam'];
}

// ---------- Mode evaluasi akhir: latih pada dev, uji pada test ----------
if (isset($opt['test'])) {
    [$testRows] = read_csv_rows($opt['test']);
    $testSamples = [];
    foreach ($testRows as $r) {
        $label = $r['label'] ?? '';
        if (in_array($label, ['scam', 'bukan_scam'], true) && trim($r['text'] ?? '') !== '') {
            $testSamples[] = ['text' => $r['text'], 'actual' => $label === 'scam'];
        }
    }
    if (count($testSamples) === 0 || count($samples) === 0) {
        fwrite(STDERR, "Data dev atau test kosong.\n");
        exit(1);
    }

    $cfg = config('app');
    $scoring = new Scoring(config('rules'), $cfg['threshold_warn'], $cfg['threshold_danger']);
    $nb = new NaiveBayes(1.0, $bigrams);
    $nb->train(array_map(fn (array $s): array => ['text' => $s['text'], 'label' => $s['label']], $samples));

    $methods = ['rule' => 'Aturan (rule-based)', 'nb' => 'Naive Bayes', 'hybrid' => 'Gabungan (aturan ATAU NB)'];
    $actual = [];
    $pred = ['rule' => [], 'nb' => [], 'hybrid' => []];
    foreach ($testSamples as $i => $t) {
        $rule = $scoring->analyze($t['text'])['level'] !== 'low';
        $nbPred = $nb->predict($t['text'])['label'] === 'scam';
        $actual[$i] = $t['actual'];
        $pred['rule'][$i] = $rule;
        $pred['nb'][$i] = $nbPred;
        $pred['hybrid'][$i] = $rule || $nbPred;
    }

    printf("EVALUASI AKHIR (latih: %s, uji: %s)\n", $path, $opt['test']);
    printf("Sampel dev: %d | sampel test: %d | bigram %s\n\n", count($samples), count($testSamples), $bigrams ? 'ya' : 'tidak');
    printf("%-28s %8s %9s %7s %7s\n", 'Metode', 'Accuracy', 'Precision', 'Recall', 'F1');
    foreach ($methods as $m => $name) {
        $res = Metrics::binary($actual, $pred[$m]);
        printf("%-28s %8.3f %9.3f %7.3f %7.3f\n", $name, $res['accuracy'], $res['precision'], $res['recall'], $res['f1']);
    }
    echo "\nConfusion matrix (TP / FP / FN / TN)\n";
    foreach ($methods as $m => $name) {
        $r = Metrics::binary($actual, $pred[$m]);
        printf("  %-28s %d / %d / %d / %d\n", $name, $r['tp'], $r['fp'], $r['fn'], $r['tn']);
    }
    $b = $c = 0;
    foreach ($actual as $i => $a) {
        $ruleOk = $pred['rule'][$i] === $a;
        $nbOk = $pred['nb'][$i] === $a;
        if ($ruleOk && !$nbOk) { $b++; } elseif (!$ruleOk && $nbOk) { $c++; }
    }
    $p = mcnemar_p($b, $c);
    printf("\nUji McNemar (aturan vs Naive Bayes)\n  hanya aturan benar: %d, hanya NB benar: %d, p = %.4f\n", $b, $c, $p);
    echo "\nIngat: jangan menyetel aturan/ambang berdasarkan hasil ini lalu mengulang. Itu membuat data test tidak lagi independen.\n";
    exit(0);
}

$idxScam = $idxNon = [];
foreach ($samples as $i => $s) {
    $s['actual'] ? $idxScam[] = $i : $idxNon[] = $i;
}
$kMax = min(count($idxScam), count($idxNon));
if ($kMax < 2) {
    fwrite(STDERR, "Butuh minimal 2 sampel di tiap kelas. Scam: " . count($idxScam) . ", bukan scam: " . count($idxNon) . "\n");
    exit(1);
}
if ($k > $kMax) {
    fwrite(STDERR, "Peringatan: k diturunkan dari {$k} menjadi {$kMax} (sampel per kelas terbatas).\n");
    $k = $kMax;
}
if ($k < 2) {
    $k = 2;
}

// Stratified fold, deterministik berdasarkan seed
mt_srand($seed);
shuffle($idxScam);
shuffle($idxNon);
$foldOf = [];
foreach ([$idxScam, $idxNon] as $group) {
    foreach ($group as $pos2 => $idx) {
        $foldOf[$idx] = $pos2 % $k;
    }
}

$cfg = config('app');
$scoring = new Scoring(config('rules'), $cfg['threshold_warn'], $cfg['threshold_danger']);

$methods = ['rule' => 'Aturan (rule-based)', 'nb' => 'Naive Bayes', 'hybrid' => 'Gabungan (aturan ATAU NB)'];
$actualAll = [];
$predAll = ['rule' => [], 'nb' => [], 'hybrid' => []];
$foldF1 = ['rule' => [], 'nb' => [], 'hybrid' => []];

for ($f = 0; $f < $k; $f++) {
    $train = $testIdx = [];
    foreach ($samples as $i => $s) {
        if ($foldOf[$i] === $f) {
            $testIdx[] = $i;
        } else {
            $train[] = ['text' => $s['text'], 'label' => $s['label']];
        }
    }
    $nb = new NaiveBayes(1.0, $bigrams);
    $nb->train($train);

    $actualFold = [];
    $predFold = ['rule' => [], 'nb' => [], 'hybrid' => []];
    foreach ($testIdx as $i) {
        $text = $samples[$i]['text'];
        $rule = $scoring->analyze($text)['level'] !== 'low';
        $nbPred = $nb->predict($text)['label'] === 'scam';

        $actualAll[$i] = $samples[$i]['actual'];
        $actualFold[$i] = $samples[$i]['actual'];
        foreach (['rule' => $rule, 'nb' => $nbPred, 'hybrid' => $rule || $nbPred] as $m => $p) {
            $predAll[$m][$i] = $p;
            $predFold[$m][$i] = $p;
        }
    }
    foreach (array_keys($methods) as $m) {
        $foldF1[$m][] = Metrics::binary($actualFold, $predFold[$m])['f1'];
    }
}

printf("Berkas   : %s\n", $path);
printf("Sampel   : %d (scam %d, bukan scam %d)\n", count($samples), count($idxScam), count($idxNon));
printf("Validasi : stratified %d-fold, seed %d, bigram %s\n\n", $k, $seed, $bigrams ? 'ya' : 'tidak');

printf("%-28s %8s %9s %7s %7s   %s\n", 'Metode', 'Accuracy', 'Precision', 'Recall', 'F1', 'F1 per fold (rata-rata ± SD)');
foreach ($methods as $m => $name) {
    $res = Metrics::binary($actualAll, $predAll[$m]);
    [$mean, $sd] = mean_sd($foldF1[$m]);
    printf("%-28s %8.3f %9.3f %7.3f %7.3f   %.3f ± %.3f\n", $name, $res['accuracy'], $res['precision'], $res['recall'], $res['f1'], $mean, $sd);
}

echo "\nConfusion matrix gabungan seluruh fold (TP / FP / FN / TN)\n";
foreach ($methods as $m => $name) {
    $r = Metrics::binary($actualAll, $predAll[$m]);
    printf("  %-28s %d / %d / %d / %d\n", $name, $r['tp'], $r['fp'], $r['fn'], $r['tn']);
}

// McNemar: aturan vs Naive Bayes
$b = $c = 0; // b: aturan benar & NB salah; c: aturan salah & NB benar
foreach ($actualAll as $i => $a) {
    $ruleOk = $predAll['rule'][$i] === $a;
    $nbOk = $predAll['nb'][$i] === $a;
    if ($ruleOk && !$nbOk) { $b++; }
    elseif (!$ruleOk && $nbOk) { $c++; }
}
$p = mcnemar_p($b, $c);
printf("\nUji McNemar (aturan vs Naive Bayes)\n  hanya aturan benar: %d, hanya NB benar: %d, p = %.4f (%s pada α = 0,05)\n",
    $b, $c, $p, $p < 0.05 ? 'berbeda signifikan' : 'tidak berbeda signifikan');

if (count($samples) < 200) {
    echo "\nCatatan: sampel < 200. Hasil belum stabil dan tidak layak dilaporkan sebagai temuan akhir.\n";
}
