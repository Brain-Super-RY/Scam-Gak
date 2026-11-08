<?php

declare(strict_types=1);

/**
 * Gabungkan lembar anotasi A & B: hitung kesepakatan (Cohen's kappa), estimasi noise label,
 * dan hasilkan berkas label final untuk evaluasi ulang.
 *
 * Pemakaian:
 *   php tests/relabel_merge.php                       # default --dir=tests/relabel
 *   php tests/relabel_merge.php --dir=tests/relabel
 *   php tests/relabel_merge.php --dir=tests/relabel --keputusan=tests/relabel/keputusan.csv
 *
 * Berkas masukan : kunci.csv (id,text,label_lama,category), lembar_A.csv, lembar_B.csv,
 *                  opsional keputusan.csv (id,label_baru) untuk baris yang berbeda pendapat.
 * Berkas keluaran: gabungan.csv  -> siap dipakai `php tests/kappa.php tests/relabel/gabungan.csv`
 *                  perbedaan.csv -> daftar baris yang perlu adjudikasi
 *                  label_baru.csv-> id,label_lama,label_baru (dipakai evaluate_relabeled.php)
 */

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/lib.php';

[$pos, $opt] = parse_args($argv);
$dir = $opt['dir'] ?? __DIR__ . '/relabel';
$keputusanPath = $opt['keputusan'] ?? $dir . '/keputusan.csv';

[$kunci] = read_csv_rows($dir . '/kunci.csv');
[$sheetA] = read_csv_rows($dir . '/lembar_A.csv');
[$sheetB] = read_csv_rows($dir . '/lembar_B.csv');

$index = [];
foreach ($kunci as $r) {
    $index[$r['id']] = $r;
}

$la = [];
foreach ($sheetA as $r) {
    $v = strtolower(trim($r['label_a'] ?? ''));
    if ($v !== '') {
        $la[$r['id']] = $v;
    }
}
$lb = [];
foreach ($sheetB as $r) {
    $v = strtolower(trim($r['label_b'] ?? ''));
    if ($v !== '') {
        $lb[$r['id']] = $v;
    }
}

$idsA = array_keys($la);
$idsB = array_keys($lb);
sort($idsA);
sort($idsB);
if ($idsA !== $idsB) {
    $onlyA = array_diff($idsA, $idsB);
    $onlyB = array_diff($idsB, $idsA);
    fwrite(STDERR, "Lembar A dan B tidak lengkap/simetris.\n");
    if ($onlyA) {
        fwrite(STDERR, "  hanya di A (" . count($onlyA) . "): " . implode(',', array_slice($onlyA, 0, 15)) . "\n");
    }
    if ($onlyB) {
        fwrite(STDERR, "  hanya di B (" . count($onlyB) . "): " . implode(',', array_slice($onlyB, 0, 15)) . "\n");
    }
    exit(1);
}

$valid = ['scam', 'bukan_scam'];
$bad = [];
foreach ($idsA as $id) {
    foreach ([$la[$id], $lb[$id]] as $v) {
        if (!in_array($v, $valid, true)) {
            $bad[$id] = $v;
        }
    }
}
if ($bad) {
    fwrite(STDERR, "Label tidak dikenal (pakai 'scam' atau 'bukan_scam'):\n");
    foreach (array_slice($bad, 0, 15, true) as $id => $v) {
        fwrite(STDERR, "  id {$id}: '{$v}'\n");
    }
    exit(1);
}

$n = count($idsA);
$agree = 0;
$ma = ['scam' => 0, 'bukan_scam' => 0];
$mb = ['scam' => 0, 'bukan_scam' => 0];
$gabungan = [];
$perbedaan = [];
foreach ($idsA as $id) {
    $a = $la[$id];
    $b = $lb[$id];
    $ma[$a]++;
    $mb[$b]++;
    $agree += $a === $b ? 1 : 0;
    $text = $index[$id]['text'] ?? '';
    $old = $index[$id]['label_lama'] ?? '';
    $gabungan[] = ['text' => $text, 'label_a' => $a, 'label_b' => $b];
    if ($a !== $b) {
        $perbedaan[] = ['id' => $id, 'text' => $text, 'label_lama' => $old, 'label_a' => $a, 'label_b' => $b];
    }
}
$po = $n > 0 ? $agree / $n : 0.0;
$pe = 0.0;
foreach ($valid as $c) {
    $pe += ($ma[$c] / max(1, $n)) * ($mb[$c] / max(1, $n));
}
$kappa = $pe >= 1.0 ? 1.0 : ($po - $pe) / (1 - $pe);
$k2 = round($kappa, 2);
$interp = match (true) {
    $k2 < 0.0   => 'lebih buruk dari kebetulan',
    $k2 <= 0.20 => 'sangat rendah (slight)',
    $k2 <= 0.40 => 'rendah (fair)',
    $k2 <= 0.60 => 'sedang (moderate)',
    $k2 <= 0.80 => 'substansial (substantial)',
    default     => 'hampir sempurna (almost perfect)',
};

echo "======================================================================\n";
echo "GABUNG ANOTASI & ESTIMASI NOISE LABEL\n";
echo "======================================================================\n";
printf("Baris dinilai          : %d dari %d baris lembar\n", $n, count($kunci));
printf("Kesepakatan A-B        : %.1f%% (%d/%d)\n", 100 * $po, $agree, $n);
printf("Cohen's kappa          : %.3f (%s)\n", $kappa, $interp);

write_csv_rows($dir . '/gabungan.csv', ['text', 'label_a', 'label_b'], $gabungan);
write_csv_rows($dir . '/perbedaan.csv', ['id', 'text', 'label_lama', 'label_a', 'label_b'], $perbedaan);
if ($perbedaan) {
    printf("Baris perlu adjudikasi : %d -> %s/perbedaan.csv\n", count($perbedaan), $dir);
}

// --- Label final: sepakat, atau hasil adjudikasi pada keputusan.csv --------------
$keputusan = [];
if (is_file($keputusanPath)) {
    [$kepRows] = read_csv_rows($keputusanPath);
    foreach ($kepRows as $r) {
        $v = strtolower(trim($r['label_baru'] ?? ''));
        if (in_array($v, $valid, true)) {
            $keputusan[$r['id']] = $v;
        }
    }
}

$final = [];
$pending = [];
$noise = ['scam' => 0, 'bukan_scam' => 0];
$noiseRows = [];
foreach ($idsA as $id) {
    $a = $la[$id];
    $b = $lb[$id];
    $old = $index[$id]['label_lama'] ?? '';
    if ($a === $b) {
        $new = $a;
    } elseif (isset($keputusan[$id])) {
        $new = $keputusan[$id];
    } else {
        $pending[] = $id;
        continue;
    }
    $final[] = ['id' => $id, 'label_lama' => $old, 'label_baru' => $new];
    if ($old !== '' && $new !== $old) {
        $noise[$old] = ($noise[$old] ?? 0) + 1;
        $noiseRows[] = $id;
    }
}

write_csv_rows($dir . '/label_baru.csv', ['id', 'label_lama', 'label_baru'], $final);

// --- Ringkasan noise label -------------------------------------------------------
$oldScam = 0;
$oldNon = 0;
foreach ($final as $r) {
    if ($r['label_lama'] === 'scam') {
        $oldScam++;
    } elseif ($r['label_lama'] === 'bukan_scam') {
        $oldNon++;
    }
}
echo "\n--- Estimasi noise label (label lama vs label final) ---\n";
printf("Label final tersedia  : %d baris\n", count($final));
if ($oldScam > 0) {
    printf("Lama 'scam' -> 'bukan_scam'      : %d dari %d (%.1f%%)\n",
        $noise['scam'], $oldScam, 100 * $noise['scam'] / $oldScam);
}
if ($oldNon > 0) {
    printf("Lama 'bukan_scam' -> 'scam'      : %d dari %d (%.1f%%)\n",
        $noise['bukan_scam'], $oldNon, 100 * $noise['bukan_scam'] / $oldNon);
}
if ($noiseRows) {
    echo "  id baris berubah label: " . implode(',', array_slice($noiseRows, 0, 30))
        . (count($noiseRows) > 30 ? ', ...' : '') . "\n";
}
if ($pending) {
    printf("\nPERINGATAN: %d baris masih berbeda pendapat dan belum ada di keputusan.csv:\n  %s\n",
        count($pending), implode(',', array_slice($pending, 0, 25)));
}

echo "\nLangkah berikutnya:\n";
echo "  php tests/kappa.php {$dir}/gabungan.csv\n";
echo "  (setelah adjudikasi) php tests/evaluate_relabeled.php --labels={$dir}/label_baru.csv\n";
