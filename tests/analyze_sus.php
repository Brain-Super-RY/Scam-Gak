<?php

declare(strict_types=1);

/**
 * Skrip Analisis Statistik System Usability Scale (SUS) untuk Penelitian (RQ2).
 *
 * Menghitung:
 * 1. Statistik Deskriptif Keseluruhan & Per Kelompok (N, Mean, SD, Median, IQR, 95% CI, Grade).
 * 2. Reliabilitas Konsistensi Internal: Cronbach's Alpha (α) pada 10 butir SUS.
 * 3. Uji Satu Sampel terhadap Ambang Standar Internasional (μ0 = 68,0; Sauro & Lewis, 2016).
 * 4. Uji Non-Parametrik Antar-Kelompok: Kruskal-Wallis H-test (koreksi ikatan / tie-corrected).
 *
 * Cara pakai:
 *   php tests/analyze_sus.php                  (ambil dari tabel sus_responses di database)
 *   php tests/analyze_sus.php path/survei.csv  (ambil dari berkas CSV hasil ekspor admin)
 *   php tests/analyze_sus.php --demo           (simulasi 32 responden 4 kelompok untuk verifikasi pipa statistik)
 */

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/lib.php';

use App\Core\Database;
use App\Models\SusResponse;

[$pos, $opt] = parse_args($argv);
$isDemo = isset($opt['demo']);
$csvPath = $pos[0] ?? null;

/**
 * Hitung kuantil (persentil) dengan interpolasi linear.
 * @param array<int, float> $sorted
 */
function quantile_sorted(array $sorted, float $p): float
{
    $n = count($sorted);
    if ($n === 0) {
        return 0.0;
    }
    if ($n === 1) {
        return $sorted[0];
    }
    $pos = $p * ($n - 1);
    $lo = (int) floor($pos);
    $hi = (int) ceil($pos);
    $frac = $pos - $lo;
    return $sorted[$lo] + $frac * ($sorted[$hi] - $sorted[$lo]);
}

/**
 * Nilai kritis t (dua sisi, alpha=0.05) untuk derajat bebas df (aproksimasi Cornu/Peizer-Pratt akurat).
 */
function t_crit_95(int $df): float
{
    if ($df <= 0) {
        return 1.96;
    }
    $table = [
        1 => 12.706, 2 => 4.303, 3 => 3.182, 4 => 2.776, 5 => 2.571,
        6 => 2.447,  7 => 2.365, 8 => 2.306, 9 => 2.262, 10 => 2.228,
        12 => 2.179, 15 => 2.131, 20 => 2.086, 25 => 2.060, 30 => 2.042,
        40 => 2.021, 60 => 2.000, 120 => 1.980,
    ];
    if (isset($table[$df])) {
        return $table[$df];
    }
    $z = 1.959964;
    return $z + ($z ** 3 + $z) / (4 * $df) + (5 * ($z ** 5) + 16 * ($z ** 3) + 3 * $z) / (96 * ($df ** 2));
}

/**
 * Log-gamma (Lanczos approximation, Numerical Recipes).
 */
function lgamma_num(float $x): float
{
    if ($x <= 0.0) return 0.0;
    $g = 7;
    $p = [0.99999999999980993, 676.5203681218851, -1259.1392167224028,
        771.32342877765313, -176.61502916214059, 12.507343278686905,
        -0.13857109526572012, 9.9843695780195716e-6, 1.5056327351493116e-7];
    if ($x < 0.5) {
        return log(M_PI / sin(M_PI * $x)) - lgamma_num(1.0 - $x);
    }
    $x -= 1.0;
    $a = $p[0];
    $t = $x + $g + 0.5;
    for ($i = 1; $i <= $g + 1; $i++) {
        $a += $p[$i] / ($x + $i);
    }
    return 0.5 * log(2.0 * M_PI) + ($x + 0.5) * log($t) - $t + log($a);
}

/**
 * Incomplete beta function (regularized) via continued fraction (Numerical Recipes).
 * @return float I_x(a,b)
 */
function betainc(float $x, float $a, float $b): float
{
    if ($x <= 0.0) return 0.0;
    if ($x >= 1.0) return 1.0;
    // Simetri: I_x(a,b) = 1 - I_{1-x}(b,a) untuk x dekat ke 1 agar konvergen
    if ($x > ($a + 1.0) / ($a + $b + 2.0)) {
        return 1.0 - betainc(1.0 - $x, $b, $a);
    }
    $maxIter = 200;
    $eps = 3e-7;
    $am = 1.0;
    $bm = 1.0;
    $az = 1.0;
    $qab = $a + $b;
    $qap = $a + 1.0;
    $qam = $a - 1.0;
    $c = 1.0;
    $d = 1.0 - $qab * $x / $qap;
    if (abs($d) < 1e-12) $d = 1e-12;
    $d = 1.0 / $d;
    $h = $d;
    for ($m = 1; $m <= $maxIter; $m++) {
        $m2 = 2 * $m;
        $aa = $m * ($b - $m) * $x / (($qam + $m2) * ($a + $m2));
        $d = 1.0 + $aa * $d;
        if (abs($d) < 1e-12) $d = 1e-12;
        $c = 1.0 + $aa / $c;
        if (abs($c) < 1e-12) $c = 1e-12;
        $d = 1.0 / $d;
        $h *= $d * $c;
        $aa = -($a + $m) * ($qab + $m) * $x / (($a + $m2) * ($qap + $m2));
        $d = 1.0 + $aa * $d;
        if (abs($d) < 1e-12) $d = 1e-12;
        $c = 1.0 + $aa / $c;
        if (abs($c) < 1e-12) $c = 1e-12;
        $d = 1.0 / $d;
        $del = $d * $c;
        $h *= $del;
        if (abs($del - 1.0) < $eps) break;
    }
    $lnBeta = lgamma_num($a) + lgamma_num($b) - lgamma_num($a + $b);
    $beta = exp($a * log($x) + $b * log(1.0 - $x) - $lnBeta);
    return $beta * $h;
}

/**
 * Two-sided p-value for Student's t distribution using incomplete beta.
 * @return float p-value (two-sided)
 */
function t_dist_p_value(float $tStat, int $df): float
{
    if ($df <= 0) return 1.0;
    $x = $df / ($df + $tStat * $tStat);
    $p = betainc($x, $df / 2.0, 0.5);
    return $p; // already two-sided for this parameterization
}

/**
 * Aproksimasi p-value chi-square (ekor kanan) dengan transformasi Wilson-Hilferty.
 */
function chi2_p_value(float $x, int $df): float
{
    if ($x <= 0.0 || $df <= 0) {
        return 1.0;
    }
    $k = (float) $df;
    $z = ((($x / $k) ** (1.0 / 3.0)) - (1.0 - 2.0 / (9.0 * $k))) / sqrt(2.0 / (9.0 * $k));
    return 0.5 * erfc_approx($z / sqrt(2.0));
}

/**
 * Interpretasi skor SUS berdasarkan Bangor et al. (2009) & Sauro-Lewis (2016).
 */
function sus_grade(float $score): string
{
    if ($score >= 80.3) {
        return 'Grade A (Excellent / Sangat Baik)';
    }
    if ($score >= 68.0) {
        return 'Grade B (Good / Di Atas Standar 68)';
    }
    if ($score >= 51.0) {
        return 'Grade C (OK / Perlu Perbaikan Minor)';
    }
    return 'Grade D/F (Poor / Perlu Perombakan)';
}

/**
 * Hitung Cronbach's Alpha (α) pada matriks kontribusi butir (baris = responden, kolom = 1..10).
 * @param array<int, array<int, float>> $itemMatrix
 */
function cronbach_alpha(array $itemMatrix): float
{
    $n = count($itemMatrix);
    $k = 10;
    if ($n < 2) {
        return 0.0;
    }
    $itemVars = [];
    for ($j = 1; $j <= $k; $j++) {
        $col = array_map(static fn (array $r): float => $r[$j], $itemMatrix);
        [, $sd] = mean_sd($col);
        $itemVars[$j] = $sd * $sd;
    }
    $totals = array_map(static fn (array $r): float => array_sum($r), $itemMatrix);
    [, $sdTotal] = mean_sd($totals);
    $varTotal = $sdTotal * $sdTotal;
    if ($varTotal <= 1e-9) {
        return 0.0;
    }
    return ($k / ($k - 1.0)) * (1.0 - (array_sum($itemVars) / $varTotal));
}

/**
 * Uji Kruskal-Wallis H dengan koreksi ikatan (tie correction).
 * @param array<string, array<int, float>> $groups
 * @return array{H:float, df:int, p:float}
 */
function kruskal_wallis(array $groups): array
{
    $nonEmpty = array_filter($groups, static fn (array $g): bool => count($g) > 0);
    $k = count($nonEmpty);
    if ($k < 2) {
        return ['H' => 0.0, 'df' => 0, 'p' => 1.0];
    }

    $all = [];
    foreach ($nonEmpty as $gName => $vals) {
        foreach ($vals as $v) {
            $all[] = ['val' => $v, 'group' => $gName];
        }
    }
    $N = count($all);
    if ($N < 3) {
        return ['H' => 0.0, 'df' => $k - 1, 'p' => 1.0];
    }

    usort($all, static fn (array $a, array $b): int => $a['val'] <=> $b['val']);

    // Beri peringkat rata-rata untuk nilai kembar (ties)
    $ranksByGroup = [];
    $tieCorrectionSum = 0.0;
    $i = 0;
    while ($i < $N) {
        $j = $i;
        while ($j + 1 < $N && abs($all[$j + 1]['val'] - $all[$i]['val']) < 1e-9) {
            $j++;
        }
        $tieCount = $j - $i + 1;
        $avgRank = ($i + 1 + $j + 1) / 2.0;
        if ($tieCount > 1) {
            $tieCorrectionSum += ($tieCount ** 3) - $tieCount;
        }
        for ($m = $i; $m <= $j; $m++) {
            $g = $all[$m]['group'];
            $ranksByGroup[$g][] = $avgRank;
        }
        $i = $j + 1;
    }

    $sumR2OverN = 0.0;
    foreach ($ranksByGroup as $rList) {
        $ni = count($rList);
        $Ri = array_sum($rList);
        $sumR2OverN += ($Ri * $Ri) / $ni;
    }

    $H = (12.0 / ($N * ($N + 1.0))) * $sumR2OverN - 3.0 * ($N + 1.0);
    $tieFactor = 1.0 - ($tieCorrectionSum / (($N ** 3) - $N));
    if ($tieFactor > 1e-9) {
        $H /= $tieFactor;
    }
    $df = $k - 1;
    return ['H' => max(0.0, $H), 'df' => $df, 'p' => chi2_p_value(max(0.0, $H), $df)];
}

// -------------------------------------------------------------------------
// Muat data responden dari CSV, Database, atau Mode Demo (--demo)
// -------------------------------------------------------------------------
$records = [];
$sourceDesc = '';

if ($csvPath !== null && is_file($csvPath)) {
    [$rows] = read_csv_rows($csvPath);
    foreach ($rows as $r) {
        $ans = [];
        for ($i = 1; $i <= 10; $i++) {
            $ans[$i] = (int) ($r['q' . $i] ?? 3);
        }
        $records[] = [
            'user_group' => (string) ($r['user_group'] ?? 'lainnya'),
            'answers'    => $ans,
            'sus_score'  => isset($r['sus_score']) ? (float) $r['sus_score'] : SusResponse::calculateScore($ans),
        ];
    }
    $sourceDesc = "Berkas CSV ({$csvPath})";
} elseif (!$isDemo && config('app')['db_enabled']) {
    try {
        foreach (SusResponse::each() as $r) {
            $ans = [];
            for ($i = 1; $i <= 10; $i++) {
                $ans[$i] = (int) $r['q' . $i];
            }
            $records[] = [
                'user_group' => (string) $r['user_group'],
                'answers'    => $ans,
                'sus_score'  => (float) $r['sus_score'],
            ];
        }
        $sourceDesc = 'Database MySQL (tabel sus_responses)';
    } catch (Throwable $e) {
        $sourceDesc = 'Database tidak terjangkau (' . $e->getMessage() . ')';
    }
}

if ($isDemo || count($records) === 0) {
    $sourceDesc = $isDemo
        ? 'Simulasi Pilot/Demo (--demo, N=32 lintas 4 kelompok demografi)'
        : 'Simulasi Contoh (Database belum berisi >=1 responden nyata; gunakan --demo atau isi /survei)';
    mt_srand(2026);
    $demoGroups = ['mahasiswa', 'ibu_rumah_tangga', 'pekerja_umkm', 'lansia_awam'];
    $records = [];
    foreach ($demoGroups as $gIdx => $gKey) {
        for ($p = 0; $p < 8; $p++) {
            $ans = [];
            // Faktor laten responden (agar korelasi antar-butir realistis untuk uji Cronbach's alpha)
            $latent = ($p % 3) - 1; // -1, 0, +1
            for ($q = 1; $q <= 10; $q++) {
                $noise = (mt_rand(0, 3) === 0) ? (mt_rand(0, 1) ? 1 : -1) : 0;
                $contrib = min(4, max(1, 3 + $latent + $noise));
                $ans[$q] = ($q % 2 === 1) ? ($contrib + 1) : (5 - $contrib);
            }
            $records[] = [
                'user_group' => $gKey,
                'answers'    => $ans,
                'sus_score'  => SusResponse::calculateScore($ans),
            ];
        }
    }
}

echo "========================================================================\n";
echo "LAPORAN ANALISIS USABILITY (SUS) — PERTANYAAN PENELITIAN 2 (RQ2)\n";
echo "========================================================================\n";
echo "Sumber Data : {$sourceDesc}\n";
echo "Total N     : " . count($records) . " responden\n\n";

$scores = [];
$itemMatrix = [];
$groupScores = [];
foreach (SusResponse::GROUPS as $gKey => $_) {
    $groupScores[$gKey] = [];
}

foreach ($records as $rec) {
    $s = (float) $rec['sus_score'];
    $scores[] = $s;
    $g = $rec['user_group'];
    if (!isset($groupScores[$g])) {
        $groupScores[$g] = [];
    }
    $groupScores[$g][] = $s;

    $contrib = [];
    for ($i = 1; $i <= 10; $i++) {
        $val = (int) ($rec['answers'][$i] ?? 3);
        $contrib[$i] = (float) (($i % 2 === 1) ? ($val - 1) : (5 - $val));
    }
    $itemMatrix[] = $contrib;
}

sort($scores);
[$mean, $sd] = mean_sd($scores);
$n = count($scores);
$se = $n > 1 ? $sd / sqrt($n) : 0.0;
$tCrit = t_crit_95(max(1, $n - 1));
$ciLo = max(0.0, $mean - $tCrit * $se);
$ciHi = min(100.0, $mean + $tCrit * $se);
$median = quantile_sorted($scores, 0.50);
$q25 = quantile_sorted($scores, 0.25);
$q75 = quantile_sorted($scores, 0.75);
$iqr = $q75 - $q25;
$alpha = cronbach_alpha($itemMatrix);

echo "1. STATISTIK KESELURUHAN & RELIABILITAS INSTRUMEN\n";
echo "------------------------------------------------------------------------\n";
printf("Rata-rata (Mean) ± SD : %.2f ± %.2f\n", $mean, $sd);
printf("Interval Kepercayaan  : 95%% CI [%.2f, %.2f]\n", $ciLo, $ciHi);
printf("Median (IQR Q1-Q3)    : %.2f (IQR %.2f; Q1=%.2f, Q3=%.2f)\n", $median, $iqr, $q25, $q75);
printf("Rentang (Min - Max)   : %.2f - %.2f\n", min($scores), max($scores));
printf("Interpretasi Skor     : %s\n", sus_grade($mean));
printf("Cronbach's Alpha (α)  : %.3f (%s)\n\n", $alpha, $alpha >= 0.70 ? 'Reliabel / Konsistensi Internal Baik >= 0.70' : 'Perlu sampel lebih beragam');

// Uji t satu sampel terhadap ambang standar 68.0
$benchmark = 68.0;
$tStat = $se > 1e-9 ? ($mean - $benchmark) / $se : 0.0;
$df = max(1, $n - 1);
$pValue = t_dist_p_value($tStat, $df);
echo "2. UJI HIPOTESIS TERHADAP AMBANG STANDAR INTERNASIONAL (μ0 = 68,0)\n";
echo "------------------------------------------------------------------------\n";
printf("Selisih terhadap 68,0 : %+.2f poin\n", $mean - $benchmark);
printf("One-sample t-test     : t(df=%d) = %.3f, p = %.4f (%s pada α = 0,05) [distribusi-t, bukan aproksimasi normal]\n\n",
    $df,
    $tStat,
    $pValue,
    ($mean > $benchmark && $pValue < 0.05) ? 'Signifikan di atas standar 68' : 'Tidak berbeda signifikan / belum cukup sampel'
);

echo "3. STATISTIK PER KELOMPOK PENGGUNA (DEMOGRAFI)\n";
echo "------------------------------------------------------------------------\n";
printf("%-28s %4s %9s %9s %17s %9s\n", 'Kelompok Responden', 'n', 'Mean', 'SD', '95% CI', 'Median');
foreach (SusResponse::GROUPS as $gKey => $gLabel) {
    $gVals = $groupScores[$gKey] ?? [];
    $gn = count($gVals);
    if ($gn === 0) {
        printf("%-28s %4d %9s %9s %17s %9s\n", $gLabel, 0, '-', '-', '-', '-');
        continue;
    }
    sort($gVals);
    [$gm, $gsd] = mean_sd($gVals);
    $gse = $gn > 1 ? $gsd / sqrt($gn) : 0.0;
    $gt = t_crit_95(max(1, $gn - 1));
    $glo = max(0.0, $gm - $gt * $gse);
    $ghi = min(100.0, $gm + $gt * $gse);
    $gmed = quantile_sorted($gVals, 0.50);
    printf("%-28s %4d %9.2f %9.2f [%6.2f, %6.2f] %9.2f\n", $gLabel, $gn, $gm, $gsd, $glo, $ghi, $gmed);
}

$kw = kruskal_wallis($groupScores);
echo "\n4. UJI PERBEDAAN ANTAR-KELOMPOK (KRUSKAL-WALLIS H-TEST)\n";
echo "------------------------------------------------------------------------\n";
printf("Kruskal-Wallis H(df=%d) = %.3f, p = %.4f\n", $kw['df'], $kw['H'], $kw['p']);
printf("Kesimpulan              : %s\n",
    $kw['p'] >= 0.05
        ? 'Tidak ada perbedaan bermakna antar-kelompok (p >= 0,05) -> kemudahan penggunaan merata lintas demografi.'
        : 'Terdapat perbedaan signifikan antar-kelompok (p < 0,05) -> periksa kelompok dengan skor terendah.'
);
