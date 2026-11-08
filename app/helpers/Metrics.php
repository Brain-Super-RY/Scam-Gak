<?php

declare(strict_types=1);

namespace App\Helpers;

/** Metrik klasifikasi biner. Kelas positif = scam (true). */
final class Metrics
{
    /**
     * @param array<int, bool> $actual
     * @param array<int, bool> $pred   indeks sama dengan $actual
     * @return array{n:int,tp:int,fp:int,fn:int,tn:int,accuracy:float,precision:float,recall:float,f1:float}
     */
    public static function binary(array $actual, array $pred): array
    {
        $tp = $fp = $fn = $tn = 0;
        foreach ($actual as $i => $a) {
            $p = $pred[$i];
            if ($p && $a) { $tp++; }
            elseif ($p && !$a) { $fp++; }
            elseif (!$p && $a) { $fn++; }
            else { $tn++; }
        }
        $n = $tp + $fp + $fn + $tn;
        $div = static fn (float $x, float $y): float => $y > 0 ? $x / $y : 0.0;
        $precision = $div($tp, $tp + $fp);
        $recall = $div($tp, $tp + $fn);

        return [
            'n' => $n, 'tp' => $tp, 'fp' => $fp, 'fn' => $fn, 'tn' => $tn,
            'accuracy'  => $div($tp + $tn, $n),
            'precision' => $precision,
            'recall'    => $recall,
            'f1'        => $div(2 * $precision * $recall, $precision + $recall),
        ];
    }
}
