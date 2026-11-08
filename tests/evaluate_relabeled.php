<?php

declare(strict_types=1);

/**
 * Evaluasi ulang detektor dengan label hasil anotasi baru (relabeling).
 *
 * Aturan red flag TIDAK diubah (config/rules.php tetap beku). Yang berubah hanya label acuan,
 * sehingga terlihat berapa besar dampak noise label terhadap metrik yang dilaporkan.
 * Naive Bayes dilatih ulang pada dev dengan label baru; keanggotaan dev/test tetap sama
 * (split dihitung dari label LAMA agar pembagian data tidak bergeser).
 *
 * Pemakaian:
 *   php tests/evaluate_relabeled.php --labels=tests/relabel/label_baru.csv
 *   php tests/evaluate_relabeled.php --dataset=tests/dataset.real_indo_sms_v2 --labels=...
 *
 * Berkas label: id,label_lama,label_baru  (id = nomor baris korpus gabungan, 1-based)
 */

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/lib.php';

use App\Helpers\Metrics;
use App\Helpers\NaiveBayes;
use App\Helpers\Scoring;

[$pos, $opt] = parse_args($argv);
$labelsPath = $opt['labels'] ?? '';
if ($labelsPath === '' || !is_file($labelsPath)) {
    fwrite(STDERR, "Pakai: php tests/evaluate_relabeled.php --labels=tests/relabel/label_baru.csv\n");
    exit(1);
}
$corpusOpt = $opt['dataset'] ?? '';
$prefix = $corpusOpt === ''
    ? __DIR__ . '/dataset.real_indo_sms_v2'
    : (is_file($corpusOpt . '.csv') ? $corpusOpt : __DIR__ . '/' . $corpusOpt);
$seed = (int) ($opt['seed'] ?? 42);
$ratio = (float) ($opt['test'] ?? 0.3);

[$rows] = read_csv_rows($prefix . '.csv');
[$labelRows] = read_csv_rows($labelsPath);

$valid = ['scam', 'bukan_scam'];
$newLabel = [];
$unknown = 0;
$conflict = 0;
foreach ($labelRows as $r) {
    $id = (int) ($r['id'] ?? 0);
    $v = strtolower(trim($r['label_baru'] ?? ''));
    if ($id < 1 || $id > count($rows) || !in_array($v, $valid, true)) {
        $unknown++;
        continue;
    }
    if (($r['label_lama'] ?? '') !== '' && $r['label_lama'] !== $rows[$id - 1]['label']) {
        $conflict++;
    }
    $newLabel[$id - 1] = $v;
}

// Keanggotaan split dihitung dari label LAMA supaya identik dengan evaluasi sebelumnya.
[$devIdx, $testIdx] = stratified_split($rows, $ratio, $seed);

$changedDev = 0;
$changedTest = 0;
foreach ($newLabel as $i => $v) {
    if ($v === $rows[$i]['label']) {
        continue;
    }
    if (in_array($i, $testIdx, true)) {
        $changedTest++;
    } else {
        $changedDev++;
    }
}

echo "======================================================================\n";
echo "EVALUASI ULANG DENGAN LABEL HASIL ANOTASI\n";
echo "======================================================================\n";
printf("Korpus            : %s (%d baris)\n", basename($prefix), count($rows));
printf("Berkas label      : %s (%d baris terbaca)\n", $labelsPath, count($labelRows));
printf("Label baru dipakai: %d baris (%.1f%% korpus)\n", count($newLabel), 100 * count($newLabel) / count($rows));
printf("Label berubah     : %d baris (dev %d, test %d)\n", $changedDev + $changedTest, $changedDev, $changedTest);
if ($unknown > 0) {
    printf("PERINGATAN: %d baris label tidak valid / id di luar rentang (dilewati)\n", $unknown);
}
if ($conflict > 0) {
    printf("PERINGATAN: %d baris punya label_lama tidak cocok dengan korpus\n", $conflict);
}

// Baris yang belum punya label baru memakai label lama.
$oldRows = $rows;
$newRows = $rows;
foreach ($newLabel as $i => $v) {
    $newRows[$i]['label'] = $v;
}

$cfg = config('app');
$scoring = new Scoring(config('rules'), $cfg['threshold_warn'], $cfg['threshold_danger']);

// Prediksi aturan tidak bergantung label -> dihitung sekali.
$rulePred = [];
foreach ($rows as $i => $r) {
    $res = $scoring->analyze($r['text']);
    $rulePred[$i] = ['pred' => $res['level'] !== 'low', 'level' => $res['level'], 'safe' => !empty($res['safe_note'])];
}

$trainFor = static function (array $src, array $idx): array {
    $out = [];
    foreach ($idx as $i) {
        $out[] = ['text' => $src[$i]['text'], 'label' => $src[$i]['label']];
    }
    return $out;
};

$nbOld = new NaiveBayes(1.0, true);
$nbOld->train($trainFor($oldRows, $devIdx));
$nbNew = new NaiveBayes(1.0, true);
$nbNew->train($trainFor($newRows, $devIdx));

$results = [];
foreach ([['lama', $oldRows, $nbOld], ['baru', $newRows, $nbNew]] as [$tag, $src, $nb]) {
    $actual = $predRule = $predNb = $predHyb = [];
    foreach ($testIdx as $i) {
        $actual[$i] = $src[$i]['label'] === 'scam';
        $full = $nb->predict($src[$i]['text']);
        $nbPred = $full['label'] === 'scam';
        $predRule[$i] = $rulePred[$i]['pred'];
        $predNb[$i] = $nbPred;
        $predHyb[$i] = $rulePred[$i]['pred']
            || ($rulePred[$i]['level'] === 'low' && !$rulePred[$i]['safe'] && $nbPred && $full['prob_scam'] >= 0.85);
    }
    $results[$tag] = [
        'Aturan' => ['m' => Metrics::binary($actual, $predRule), 'a' => $actual, 'p' => $predRule],
        'Naive Bayes' => ['m' => Metrics::binary($actual, $predNb), 'a' => $actual, 'p' => $predNb],
        'Hibrida' => ['m' => Metrics::binary($actual, $predHyb), 'a' => $actual, 'p' => $predHyb],
    ];
}

printf("\nKelas pada test set: lama scam=%d, baru scam=%d\n",
    count(array_filter($testIdx, fn (int $i): bool => $oldRows[$i]['label'] === 'scam')),
    count(array_filter($testIdx, fn (int $i): bool => $newRows[$i]['label'] === 'scam')));

printf("\n%-26s %8s %9s %8s %8s %14s %12s\n", 'Metode / Label', 'Acc', 'Precision', 'Recall', 'F1', 'Acc 95% CI', 'TP/FP/FN/TN');
echo str_repeat('-', 96) . "\n";
foreach (['lama', 'baru'] as $tag) {
    foreach ($results[$tag] as $name => $r) {
        $m = $r['m'];
        $n = count($r['a']);
        $ci = wilson_ci($m['tp'] + $m['tn'], $n);
        printf(
            "%-26s %8.3f %9.3f %8.3f %8.3f [%.3f,%.3f] %3d/%2d/%2d/%3d\n",
            $name . ' (' . $tag . ')',
            $m['accuracy'], $m['precision'], $m['recall'], $m['f1'], $ci[0], $ci[1],
            $m['tp'], $m['fp'], $m['fn'], $m['tn']
        );
    }
}

foreach (['lama', 'baru'] as $tag) {
    $b = $c = 0;
    foreach ($results[$tag]['Aturan']['a'] as $i => $a) {
        $rOk = $results[$tag]['Aturan']['p'][$i] === $a;
        $nOk = $results[$tag]['Naive Bayes']['p'][$i] === $a;
        if ($rOk && !$nOk) {
            $b++;
        } elseif (!$rOk && $nOk) {
            $c++;
        }
    }
    printf("Uji McNemar Aturan vs Naive Bayes (%s): b=%d, c=%d, p=%.4f\n", $tag, $b, $c, mcnemar_p($b, $c));
}

echo "\nCatatan: aturan red flag tidak diubah. Bila label_baru.csv hanya mencakup sebagian baris,\n";
echo "baris lain tetap memakai label lama (lihat jumlah 'Label baru dipakai').\n";
