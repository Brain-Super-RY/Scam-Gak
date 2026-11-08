<?php

declare(strict_types=1);

/**
 * Rekonstruksi korpus dari sumber asli (perbaikan kerusakan masking nama).
 *
 * Latar belakang: korpus `dataset.real_indo_sms.csv` dibuat oleh skrip konversi lama yang
 * menyamarkan nama dengan pola terlalu agresif, sehingga 43 baris kehilangan sebagian isi
 * (mis. "Yuk INTERNET-an [nama]ter," alih-alih "Yuk INTERNET-an NGEBUT utk akses FB, Twitter,").
 * Skrip ini membangun ulang teks langsung dari berkas asli memakai `mask_text()` saat ini:
 *   - urutan baris, label, kategori, source, dan annotator TIDAK berubah;
 *   - pembagian dev/test memakai algoritma & seed yang sama dengan `tests/split.php`;
 *   - tidak ada aturan/ambang yang diubah (config/rules.php tetap beku).
 *
 * Pemakaian:
 *   php tests/rebuild_corpus.php [--out=tests/dataset.real_indo_sms_v2]
 *
 * Keluaran: <out>.csv, <out>.dev.csv, <out>.test.csv
 */

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/lib.php';

[$pos, $opt] = parse_args($argv);
$rawPath = $opt['source'] ?? __DIR__ . '/source/dataset_sms_spam_v1.csv';
$outPrefix = $opt['out'] ?? __DIR__ . '/dataset.real_indo_sms_v2';
$v1Prefix = __DIR__ . '/dataset.real_indo_sms';
$ratio = 0.3;
$seed = 42;

const LABEL_MAP = [
    '0' => ['label' => 'bukan_scam', 'category' => 'pesan_biasa'],
    '1' => ['label' => 'scam',       'category' => 'sms_penipuan'],
    '2' => ['label' => 'bukan_scam', 'category' => 'promo_resmi'],
];

$norm = fn (string $s): string => trim(preg_replace('~\s+~u', ' ', $s) ?? $s);

/** Pisah stratified deterministik â€” lihat stratified_split() di tests/lib.php. */

echo "======================================================================\n";
echo "REKONSTRUKSI KORPUS DARI SUMBER ASLI\n";
echo "======================================================================\n";

[$v1Rows] = read_csv_rows($v1Prefix . '.csv');
[$v1Dev] = read_csv_rows($v1Prefix . '.dev.csv');
[$v1Test] = read_csv_rows($v1Prefix . '.test.csv');

// --- 1. Baca sumber asli ---------------------------------------------------------
$rawRows = [];
$fh = fopen($rawPath, 'rb');
if (!$fh) {
    fwrite(STDERR, "Tidak bisa membuka {$rawPath}\n");
    exit(1);
}
fgetcsv($fh, 0, ',', '"', '');
while (($r = fgetcsv($fh, 0, ',', '"', '')) !== false) {
    if ($r === [null] || count($r) < 2) {
        continue;
    }
    $rawRows[] = ['text' => (string) $r[0], 'label' => trim((string) $r[1])];
}
fclose($fh);

if (count($rawRows) !== count($v1Rows)) {
    fwrite(STDERR, "Jumlah baris sumber (" . count($rawRows) . ") != korpus (" . count($v1Rows) . ")\n");
    exit(1);
}

// --- 2. Bangun korpus v2 ---------------------------------------------------------
$v2 = [];
foreach ($rawRows as $i => $r) {
    $map = LABEL_MAP[$r['label']] ?? null;
    if ($map === null) {
        fwrite(STDERR, "Label asli tidak dikenal pada baris " . ($i + 1) . ": {$r['label']}\n");
        exit(1);
    }
    $text = trim(mask_text($r['text']));
    if ($text === '') {
        fwrite(STDERR, "Teks kosong pada baris " . ($i + 1) . "\n");
        exit(1);
    }
    $v2[] = [
        'text' => $text,
        'label' => $map['label'],
        'category' => $map['category'],
        'source' => $v1Rows[$i]['source'] ?? 'yudi_wbs_upi_sms',
        'annotator' => $v1Rows[$i]['annotator'] ?? 'publik_terverifikasi',
    ];
}

// --- 3. Verifikasi: label per baris tidak berubah --------------------------------
$labelChanged = [];
foreach ($v2 as $i => $r) {
    if ($r['label'] !== $v1Rows[$i]['label'] || $r['category'] !== $v1Rows[$i]['category']) {
        $labelChanged[] = $i + 1;
    }
}
printf("Baris sumber              : %d\n", count($rawRows));
printf("Label berubah             : %d baris\n", count($labelChanged));
if ($labelChanged) {
    echo "  baris: " . implode(',', array_slice($labelChanged, 0, 20)) . "\n";
}

// --- 4. Reproduksi pembagian dev/test v1 (bukti split deterministik) -------------
[$devIdxV1, $testIdxV1] = stratified_split($v1Rows, $ratio, $seed);
$actualDev = [];
foreach ($v1Dev as $r) {
    $actualDev[$norm($r['text'])] = ($actualDev[$norm($r['text'])] ?? 0) + 1;
}
$reproduced = 0;
$reproMismatch = 0;
foreach ($devIdxV1 as $i) {
    $k = $norm($v1Rows[$i]['text']);
    if (($actualDev[$k] ?? 0) > 0) {
        $actualDev[$k]--;
        $reproduced++;
    } else {
        $reproMismatch++;
    }
}
$reproOk = $reproMismatch === 0 && $reproduced === count($v1Dev);
printf("Reproduksi split v1       : %s (%d/%d baris dev cocok)\n",
    $reproOk ? 'COCOK' : 'TIDAK COCOK', $reproduced, count($v1Dev));

// --- 5. Bangun split v2 dengan algoritma yang sama ------------------------------
[$devIdxV2, $testIdxV2] = stratified_split($v2, $ratio, $seed);
$splitSame = ($devIdxV1 === $devIdxV2) && ($testIdxV1 === $testIdxV2);
printf("Keanggotaan split v1==v2  : %s\n", $splitSame ? 'SAMA (indeks baris identik)' : 'BERBEDA');

$devRows = $testRows = [];
foreach ($devIdxV2 as $i) {
    $devRows[] = $v2[$i];
}
foreach ($testIdxV2 as $i) {
    $testRows[] = $v2[$i];
}

// --- 6. Ringkasan perubahan teks -------------------------------------------------
$changed = [];
foreach ($v2 as $i => $r) {
    if ($norm($r['text']) !== $norm($v1Rows[$i]['text'])) {
        $changed[] = $i + 1;
    }
}

// --- 7. Pemeriksaan integritas ---------------------------------------------------
$piiLeaks = 0;
$namaLeft = 0;
foreach ($v2 as $r) {
    if (mask_text($r['text']) !== $r['text']) {
        $piiLeaks++;
    }
    if (str_contains($r['text'], '[nama]')) {
        $namaLeft++;
    }
}
printf("Teks berubah vs v1        : %d baris (%s)\n", count($changed),
    count($changed) > 0 ? implode(',', array_slice($changed, 0, 15)) . (count($changed) > 15 ? ', ...' : '') : '-');
printf("Placeholder [nama] sisa   : %d baris\n", $namaLeft);
printf("Kebocoran PII (mask idempotent): %d baris\n", $piiLeaks);

$ok = $labelChanged === [] && $reproOk && $piiLeaks === 0 && $namaLeft === 0;
if (!$ok) {
    fwrite(STDERR, "\nGAGAL: integritas korpus v2 tidak terpenuhi. Berkas tidak ditulis.\n");
    exit(1);
}

$header = ['text', 'label', 'category', 'source', 'annotator'];
write_csv_rows($outPrefix . '.csv', $header, $v2);
write_csv_rows($outPrefix . '.dev.csv', $header, $devRows);
write_csv_rows($outPrefix . '.test.csv', $header, $testRows);

echo "\n----------------------------------------------------------------------\n";
printf("Tulis: %s.csv (%d baris)\n", $outPrefix, count($v2));
printf("Tulis: %s.dev.csv (%d baris)\n", $outPrefix, count($devRows));
printf("Tulis: %s.test.csv (%d baris)\n", $outPrefix, count($testRows));
echo "Catatan: config/rules.php TIDAK diubah; evaluasi v2 memakai aturan yang sama.\n";
