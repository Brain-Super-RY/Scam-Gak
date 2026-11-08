<?php

declare(strict_types=1);

/**
 * Audit Validitas Dataset & Evaluasi Statistik Lengkap untuk Publikasi Jurnal (RQ1).
 *
 * Mencakup:
 * 1. Audit Provenance, Pemetaan Label (Spam/Penipuan vs Promo Iklan vs Normal), & Kebocoran PII.
 * 2. Audit Duplikat Eksak & Near-Duplicate (Kemiripan Template Jaccard >= 0.80) antara dev.csv dan test.csv.
 * 3. Evaluasi 5-Fold Cross-Validation pada dev.csv (n=800) + Interval Kepercayaan 95% (Wilson & Bootstrap).
 * 4. Evaluasi Akhir Satu Kali pada test.csv (n=343) — Penuh & Tanpa Near-Duplicate Template + Uji McNemar.
 * 5. Kurva Precision-Recall lintas ambang batas skor (Threshold 15 s.d. 60).
 *
 * Jalankan: php tests/audit_dataset.php
 */

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/lib.php';

use App\Helpers\Metrics;
use App\Helpers\NaiveBayes;
use App\Helpers\Scoring;

[$_pos, $opt] = parse_args($argv ?? []);
$corpusOpt = $opt['dataset'] ?? '';
// Default: korpus hasil rekonstruksi (teks utuh). Pakai --dataset=tests/dataset.real_indo_sms
// untuk mereproduksi angka historis dari korpus lama yang 43 barisnya rusak termasker.
$prefix = $corpusOpt === ''
    ? __DIR__ . '/dataset.real_indo_sms_v2'
    : (is_file($corpusOpt . '.dev.csv') ? $corpusOpt : __DIR__ . '/' . $corpusOpt);
$devPath  = $prefix . '.dev.csv';
$testPath = $prefix . '.test.csv';
$tsvPath  = __DIR__ . '/source/dataset_sms_spam_v1.csv';

[$devRows]  = read_csv_rows($devPath);
[$testRows] = read_csv_rows($testPath);

/**
 * Tokenisasi kata untuk mengukur kemiripan template (Jaccard similarity).
 * @return array<string, true>
 */
function token_set(string $text): array
{
    $norm = mb_strtolower($text, 'UTF-8');
    $norm = preg_replace('~\[(?:nomor-telepon|angka-panjang|nomor|rekening|email)\]~u', ' ', $norm) ?? $norm;
    $norm = preg_replace('~\d+~u', ' ', $norm) ?? $norm;
    $words = preg_split('~[^\p{L}]+~u', $norm, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $set = [];
    foreach ($words as $w) {
        if (mb_strlen($w, 'UTF-8') >= 3) {
            $set[$w] = true;
        }
    }
    return $set;
}

/**
 * @param array<string, true> $a
 * @param array<string, true> $b
 */
function jaccard_sim(array $a, array $b): float
{
    if (!$a || !$b) {
        return 0.0;
    }
    $inter = count(array_intersect_key($a, $b));
    $union = count($a) + count($b) - $inter;
    return $union > 0 ? $inter / $union : 0.0;
}

echo "========================================================================\n";
echo "LAPORAN AUDIT VALIDITAS DATASET & EVALUASI STATISTIK JURNAL (SCAM GAK?)\n";
echo "========================================================================\n";
echo "Runtime PHP     : " . PHP_VERSION . " (" . PHP_SAPI . ")\n";
echo "Korpus          : " . basename($prefix) . " (dev=" . count($devRows) . ", test=" . count($testRows) . ")\n";
echo "Aturan dibekukan: " . count(config('rules')) . " aturan (config/rules.php)\n\n";

// -------------------------------------------------------------------------
// 1. AUDIT PROVENANCE, PEMETAAN LABEL, & KEBOCORAN PII
// -------------------------------------------------------------------------
echo "1. AUDIT SUMBER DATA, PEMETAAN LABEL, & PENYAMARAN DATA PRIBADI (PII)\n";
echo "------------------------------------------------------------------------\n";
if (is_file($tsvPath)) {
    [$rawRows] = read_csv_rows($tsvPath);
    $tsvLabels = [];
    foreach ($rawRows as $r) {
        $lbl = $r['label'];
        $tsvLabels[$lbl] = ($tsvLabels[$lbl] ?? 0) + 1;
    }
    ksort($tsvLabels);
    echo "Sumber korpus        : tests/source/dataset_sms_spam_v1.csv (Google Drive, tautan resmi)\n";
    echo "Sitasi               : Rahmi, F. & Wibisono, Y. (2016). Aplikasi SMS Spam Filtering\n";
    echo "                       pada Android menggunakan Naive Bayes. Unpublished manuscript.\n";
    echo "Lisensi              : CC BY-SA 4.0\n";
    echo "Distribusi label asli: " . json_encode($tsvLabels) . " (0=normal, 1=penipuan, 2=promo)\n";
    echo "Pemetaan ke Scam Gak?: 1 -> 'scam' | 0 & 2 -> 'bukan_scam'\n";
} else {
    echo "PERINGATAN: berkas sumber tests/source/dataset_sms_spam_v1.csv tidak ditemukan.\n";
}

$devCats = [];
$testCats = [];
$piiLeaks = 0;
foreach ($devRows as $r) {
    $key = $r['label'] . ':' . ($r['category'] ?? '');
    $devCats[$key] = ($devCats[$key] ?? 0) + 1;
    if (mask_text($r['text']) !== $r['text']) {
        $piiLeaks++;
    }
}
foreach ($testRows as $r) {
    $key = $r['label'] . ':' . ($r['category'] ?? '');
    $testCats[$key] = ($testCats[$key] ?? 0) + 1;
    if (mask_text($r['text']) !== $r['text']) {
        $piiLeaks++;
    }
}
ksort($devCats);
ksort($testCats);
echo "Komposisi dev.csv  (n=" . count($devRows) . ") : " . json_encode($devCats) . "\n";
echo "Komposisi test.csv (n=" . count($testRows) . ") : " . json_encode($testCats) . "\n";
echo "Cek kebocoran PII (mask_text idempotency pada 1.143 baris): {$piiLeaks} baris bocor\n\n";

// -------------------------------------------------------------------------
// 2. AUDIT DUPLIKAT EKSAK & NEAR-DUPLICATE ANTARA DEV DAN TEST
// -------------------------------------------------------------------------
echo "2. AUDIT DUPLIKAT EKSAK & KEMIRIPAN TEMPLATE (DEV vs TEST)\n";
echo "------------------------------------------------------------------------\n";
$devNormMap = [];
$devTokenSets = [];
$exactInDev = 0;
foreach ($devRows as $i => $r) {
    $norm = mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $r['text'])), 'UTF-8');
    if (isset($devNormMap[$norm])) {
        $exactInDev++;
    }
    $devNormMap[$norm] = true;
    $devTokenSets[$i] = token_set($r['text']);
}

$testNormMap = [];
$exactInTest = 0;
$exactCross = 0;
$nearDup80 = 0;
$nearDup70 = 0;
$nonNearDupIndices = [];

foreach ($testRows as $j => $r) {
    $norm = mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $r['text'])), 'UTF-8');
    if (isset($testNormMap[$norm])) {
        $exactInTest++;
    }
    $testNormMap[$norm] = true;
    $isCrossExact = isset($devNormMap[$norm]);
    if ($isCrossExact) {
        $exactCross++;
    }

    $tSet = token_set($r['text']);
    $maxSim = 0.0;
    foreach ($devTokenSets as $dSet) {
        $sim = jaccard_sim($tSet, $dSet);
        if ($sim > $maxSim) {
            $maxSim = $sim;
        }
    }
    if ($maxSim >= 0.80 || $isCrossExact) {
        $nearDup80++;
    } else {
        $nonNearDupIndices[] = $j;
    }
    if ($maxSim >= 0.70 || $isCrossExact) {
        $nearDup70++;
    }
}

printf("Duplikat eksak internal dev.csv          : %d dari %d (%.1f%%)\n", $exactInDev, count($devRows), 100 * $exactInDev / count($devRows));
printf("Duplikat eksak internal test.csv         : %d dari %d (%.1f%%)\n", $exactInTest, count($testRows), 100 * $exactInTest / count($testRows));
printf("Duplikat eksak lintas dev <-> test       : %d dari %d (%.1f%%)\n", $exactCross, count($testRows), 100 * $exactCross / count($testRows));
printf("Near-duplicate (Jaccard >= 0.80) di test : %d dari %d (%.1f%%)\n", $nearDup80, count($testRows), 100 * $nearDup80 / count($testRows));
printf("Near-duplicate (Jaccard >= 0.70) di test : %d dari %d (%.1f%%)\n", $nearDup70, count($testRows), 100 * $nearDup70 / count($testRows));
printf("Sampel test unik (Jaccard < 0.80)        : %d sampel\n\n", count($nonNearDupIndices));

// -------------------------------------------------------------------------
// 2B. EVALUASI 5-FOLD STRATIFIED CROSS-VALIDATION PADA DEV SET (n=800)
// -------------------------------------------------------------------------
echo "2B. EVALUASI 5-FOLD STRATIFIED CROSS-VALIDATION PADA DEV SET (n=" . count($devRows) . ", seed=42)\n";
echo "------------------------------------------------------------------------\n";
$cfg = config('app');
$scoring = new Scoring(config('rules'), $cfg['threshold_warn'], $cfg['threshold_danger']);

$idxScam = $idxNon = [];
foreach ($devRows as $i => $r) {
    ($r['label'] === 'scam') ? $idxScam[] = $i : $idxNon[] = $i;
}
mt_srand(42);
shuffle($idxScam);
shuffle($idxNon);
$foldOf = [];
foreach ([$idxScam, $idxNon] as $grp) {
    foreach ($grp as $pos2 => $idx) {
        $foldOf[$idx] = $pos2 % 5;
    }
}

$actualDev = [];
$predDev = ['rule' => [], 'nb' => [], 'hybrid' => []];
for ($f = 0; $f < 5; $f++) {
    $train = $testIdx = [];
    foreach ($devRows as $i => $r) {
        if ($foldOf[$i] === $f) {
            $testIdx[] = $i;
        } else {
            $train[] = ['text' => $r['text'], 'label' => $r['label']];
        }
    }
    $nbFold = new NaiveBayes(1.0, true);
    $nbFold->train($train);
    foreach ($testIdx as $i) {
        $text = $devRows[$i]['text'];
        $res = $scoring->analyze($text);
        $rulePred = $res['level'] !== 'low';
        $nbFull = $nbFold->predict($text);
        $nbPred = $nbFull['label'] === 'scam';
        $prodHybrid = $rulePred || ($res['level'] === 'low' && empty($res['safe_note']) && $nbPred && $nbFull['prob_scam'] >= 0.85);

        $actualDev[$i] = $devRows[$i]['label'] === 'scam';
        $predDev['rule'][$i] = $rulePred;
        $predDev['nb'][$i] = $nbPred;
        $predDev['hybrid'][$i] = $prodHybrid;
    }
}

$methods = [
    'rule'   => 'Aturan (Rule-Based)',
    'nb'     => 'Naive Bayes (Bigram)',
    'hybrid' => 'Hibrida Produksi (Rule+NB>=85%)',
];

printf("%-32s %18s %18s %18s %18s %13s\n", 'Metode (Dev 5-Fold CV n=800)', 'Accuracy (95% CI)', 'Precision (95% CI)', 'Recall (95% CI)', 'F1 (Boot 95% CI)', 'TP/FP/FN/TN');
foreach ($methods as $m => $label) {
    $res = Metrics::binary($actualDev, $predDev[$m]);
    $accCi = wilson_ci($res['tp'] + $res['tn'], count($actualDev));
    $precCi = wilson_ci($res['tp'], $res['tp'] + $res['fp']);
    $recCi = wilson_ci($res['tp'], $res['tp'] + $res['fn']);
    $f1Ci = bootstrap_f1_ci($actualDev, $predDev[$m]);
    printf(
        "%-32s %.3f [%.3f,%.3f] %.3f [%.3f,%.3f] %.3f [%.3f,%.3f] %.3f [%.3f,%.3f] %3d/%2d/%2d/%3d\n",
        $label,
        $res['accuracy'], $accCi[0], $accCi[1],
        $res['precision'], $precCi[0], $precCi[1],
        $res['recall'], $recCi[0], $recCi[1],
        $res['f1'], $f1Ci[0], $f1Ci[1],
        $res['tp'], $res['fp'], $res['fn'], $res['tn']
    );
}
$bDev = $cDev = $bDevH = $cDevH = 0;
foreach ($actualDev as $i => $a) {
    $rOk = $predDev['rule'][$i] === $a;
    $nOk = $predDev['nb'][$i] === $a;
    $hOk = $predDev['hybrid'][$i] === $a;
    if ($rOk && !$nOk) { $bDev++; } elseif (!$rOk && $nOk) { $cDev++; }
    if ($rOk && !$hOk) { $bDevH++; } elseif (!$rOk && $hOk) { $cDevH++; }
}
printf("Uji McNemar Dev 5-Fold (Aturan vs Naive Bayes)     : b=%d, c=%d, p=%.4f\n", $bDev, $cDev, mcnemar_p($bDev, $cDev));
printf("Uji McNemar Dev 5-Fold (Aturan vs Hibrida Produksi): b=%d, c=%d, p=%.4f\n\n", $bDevH, $cDevH, mcnemar_p($bDevH, $cDevH));

// -------------------------------------------------------------------------
// 3. EVALUASI AKHIR PADA TEST SET (n=343 PENUH vs UNIK TANPA NEAR-DUPLICATE)
// -------------------------------------------------------------------------
echo "3. EVALUASI AKHIR PADA DATA TEST (n=" . count($testRows) . ") + INTERVAL KEPERCAYAAN 95%\n";
echo "------------------------------------------------------------------------\n";

$nb = new NaiveBayes(1.0, true);
$nb->train(array_map(fn (array $r): array => ['text' => $r['text'], 'label' => $r['label']], $devRows));

$actualTest = [];
$predTest = ['rule' => [], 'nb' => [], 'hybrid' => []];
foreach ($testRows as $i => $r) {
    $actual = $r['label'] === 'scam';
    $res = $scoring->analyze($r['text']);
    $rulePred = $res['level'] !== 'low';
    $nbPred = $nb->predict($r['text'])['label'] === 'scam';

    // Sinyal pendamping yang dipakai di aplikasi produksi (CheckController):
    // Aturan utama ATAU (level low tanpa safe_note & NB prob_scam >= 0.85)
    $nbFull = $nb->predict($r['text']);
    $prodHybrid = $rulePred || ($res['level'] === 'low' && empty($res['safe_note']) && $nbFull['label'] === 'scam' && $nbFull['prob_scam'] >= 0.85);

    $actualTest[$i] = $actual;
    $predTest['rule'][$i] = $rulePred;
    $predTest['nb'][$i] = $nbPred;
    $predTest['hybrid'][$i] = $prodHybrid;
}

$methods = [
    'rule'   => 'Aturan (Rule-Based)',
    'nb'     => 'Naive Bayes (Bigram)',
    'hybrid' => 'Hibrida Produksi (Rule+NB>=85%)',
];

printf("%-32s %18s %18s %18s %18s %13s\n", 'Metode (Test Set Penuh n=343)', 'Accuracy (95% CI)', 'Precision (95% CI)', 'Recall (95% CI)', 'F1 (Boot 95% CI)', 'TP/FP/FN/TN');
foreach ($methods as $m => $label) {
    $res = Metrics::binary($actualTest, $predTest[$m]);
    $accCi = wilson_ci($res['tp'] + $res['tn'], count($actualTest));
    $precCi = wilson_ci($res['tp'], $res['tp'] + $res['fp']);
    $recCi = wilson_ci($res['tp'], $res['tp'] + $res['fn']);
    $f1Ci = bootstrap_f1_ci($actualTest, $predTest[$m]);
    printf(
        "%-32s %.3f [%.3f,%.3f] %.3f [%.3f,%.3f] %.3f [%.3f,%.3f] %.3f [%.3f,%.3f] %3d/%2d/%2d/%3d\n",
        $label,
        $res['accuracy'], $accCi[0], $accCi[1],
        $res['precision'], $precCi[0], $precCi[1],
        $res['recall'], $recCi[0], $recCi[1],
        $res['f1'], $f1Ci[0], $f1Ci[1],
        $res['tp'], $res['fp'], $res['fn'], $res['tn']
    );
}

$b = $c = 0;
$bHyb = $cHyb = 0;
foreach ($actualTest as $i => $a) {
    $rOk = $predTest['rule'][$i] === $a;
    $nOk = $predTest['nb'][$i] === $a;
    $hOk = $predTest['hybrid'][$i] === $a;
    if ($rOk && !$nOk) { $b++; } elseif (!$rOk && $nOk) { $c++; }
    if ($rOk && !$hOk) { $bHyb++; } elseif (!$rOk && $hOk) { $cHyb++; }
}
printf("Uji McNemar Test Set (Aturan vs Naive Bayes)     : b=%d, c=%d, p=%.4f\n", $b, $c, mcnemar_p($b, $c));
printf("Uji McNemar Test Set (Aturan vs Hibrida Produksi): b=%d, c=%d, p=%.4f\n\n", $bHyb, $cHyb, mcnemar_p($bHyb, $cHyb));

// Evaluasi pada subset Test Unik (tanpa near-duplicate Jaccard >= 0.80)
$actualUniq = [];
$predUniq = ['rule' => [], 'nb' => [], 'hybrid' => []];
foreach ($nonNearDupIndices as $idx) {
    $actualUniq[$idx] = $actualTest[$idx];
    $predUniq['rule'][$idx] = $predTest['rule'][$idx];
    $predUniq['nb'][$idx] = $predTest['nb'][$idx];
    $predUniq['hybrid'][$idx] = $predTest['hybrid'][$idx];
}

printf("Evaluasi Subset Test Unik (Tanpa Near-Duplicate Jaccard >= 0.80, n=%d):\n", count($actualUniq));
printf("%-32s %10s %10s %10s %10s %13s\n", 'Metode', 'Accuracy', 'Precision', 'Recall', 'F1-score', 'TP/FP/FN/TN');
foreach ($methods as $m => $label) {
    $res = Metrics::binary($actualUniq, $predUniq[$m]);
    printf(
        "%-32s %10.3f %10.3f %10.3f %10.3f %3d/%2d/%2d/%3d\n",
        $label,
        $res['accuracy'], $res['precision'], $res['recall'], $res['f1'],
        $res['tp'], $res['fp'], $res['fn'], $res['tn']
    );
}
echo "\n";

// -------------------------------------------------------------------------
// 4. KURVA PRECISION-RECALL LINTAS AMBANG SKOR (THRESHOLD ANALYSIS)
// -------------------------------------------------------------------------
echo "4. ANALISIS SENSITIVITAS AMBANG SKOR (PRECISION-RECALL CURVE PADA DEV & TEST)\n";
echo "------------------------------------------------------------------------\n";
echo "Ambang | Dev Precision | Dev Recall | Dev F1  | Test Precision | Test Recall | Test F1 | Test FN (Lolos)\n";
foreach ([15, 20, 25, 30, 35, 40, 45, 50, 60] as $th) {
    $sc = new Scoring(config('rules'), $th, max($th + 20, 60));
    $aD = $pD = [];
    foreach ($devRows as $i => $r) {
        $aD[$i] = $r['label'] === 'scam';
        $pD[$i] = $sc->analyze($r['text'])['score'] >= $th;
    }
    $mD = Metrics::binary($aD, $pD);

    $aT = $pT = [];
    foreach ($testRows as $i => $r) {
        $aT[$i] = $r['label'] === 'scam';
        $pT[$i] = $sc->analyze($r['text'])['score'] >= $th;
    }
    $mT = Metrics::binary($aT, $pT);

    $marker = $th === (int) $cfg['threshold_warn'] ? ' <-- default' : '';
    printf(
        "  >=%2d |     %.3f     |   %.3f    |  %.3f  |      %.3f     |    %.3f    |  %.3f  | %3d dari %d%s\n",
        $th,
        $mD['precision'], $mD['recall'], $mD['f1'],
        $mT['precision'], $mT['recall'], $mT['f1'],
        $mT['fn'], $mT['tp'] + $mT['fn'],
        $marker
    );
}
echo "\n";
