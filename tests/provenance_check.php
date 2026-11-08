<?php

declare(strict_types=1);

/**
 * Verifikasi Provenans Dataset (RQ1).
 *
 * Membuktikan bahwa korpus evaluasi `tests/dataset.real_indo_sms.csv` diturunkan dari
 * berkas asli "Dataset SMS Spam Bahasa Indonesia v1.0" (Rahmi & Wibisono, 2016;
 * lisensi CC BY-SA 4.0) dan memverifikasi pemetaan label 0/1/2 -> bukan_scam/scam.
 *
 * Selain itu skrip mengklasifikasikan setiap perbedaan teks terhadap sumber asli:
 *   exact       : identik setelah mask_text()
 *   overmask    : teks repo kehilangan sebagian isi karena masking nama lama ([nama])
 *   maskvariant : hanya berbeda pada cara penyamaran deret angka
 *   unexplained : perbedaan lain (harus 0)
 *
 * Pemakaian:
 *   php tests/provenance_check.php                    # tests/source/dataset_sms_spam_v1.csv
 *   php tests/provenance_check.php path/mentah.csv
 *
 * Kode keluar 0 = lolos, 1 = gagal.
 */

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/lib.php';

[$pos] = parse_args($argv);
$rawPath = $pos[0] ?? __DIR__ . '/source/dataset_sms_spam_v1.csv';
$corpusPrefix = $pos[1] ?? __DIR__ . '/dataset.real_indo_sms';
$corpusPath = $corpusPrefix . '.csv';
$devPath = $corpusPrefix . '.dev.csv';
$testPath = $corpusPrefix . '.test.csv';

const RAW_EXPECTED_COUNTS = ['0' => 569, '1' => 335, '2' => 239];
const LABEL_MAP = [
    '0' => ['label' => 'bukan_scam', 'category' => 'pesan_biasa'],
    '1' => ['label' => 'scam',       'category' => 'sms_penipuan'],
    '2' => ['label' => 'bukan_scam', 'category' => 'promo_resmi'],
];

$fail = 0;
$checks = 0;
function check(bool $ok, string $desc, string $detail = ''): void
{
    global $fail, $checks;
    $checks++;
    if (!$ok) {
        $fail++;
    }
    printf("[%s] %s%s\n", $ok ? 'PASS' : 'FAIL', $desc, $detail !== '' ? ' — ' . $detail : '');
}

/** Normalisasi longgar: entitas HTML, spasi berlebih, tanda kutip tipografis. */
function norm_text(string $s): string
{
    $s = html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $s = str_replace(["\u{2018}", "\u{2019}", "\u{201C}", "\u{201D}", "\u{00A0}"], ["'", "'", '"', '"', ' '], $s);
    return trim(preg_replace('~\s+~u', ' ', $s) ?? $s);
}

/** Apakah $needle muncul sebagai subsequence $hay (mengabaikan spasi)? */
function is_subsequence(string $needle, string $hay): bool
{
    $needle = preg_replace('~\s+~u', '', $needle) ?? $needle;
    $hay = preg_replace('~\s+~u', '', $hay) ?? $hay;
    $p = 0;
    $len = strlen($needle);
    $h = strlen($hay);
    for ($i = 0; $i < $h && $p < $len; $i++) {
        if ($hay[$i] === $needle[$p]) {
            $p++;
        }
    }
    return $p === $len;
}

/** Buang penanda penyamaran ([nama], [nomor-telepon], …) beserta seluruh isinya. */
function strip_placeholders(string $s): string
{
    return preg_replace('~\[(?:nama|nomor-telepon|angka-panjang|email)\]~u', ' ', $s) ?? $s;
}

/** Bandingkan hanya huruf (mengabaikan angka, spasi, tanda baca, dan penanda). */
function letters_only(string $s): string
{
    return preg_replace('~[^\p{L}]+~u', '', mb_strtolower(strip_placeholders($s), 'UTF-8')) ?? '';
}

echo "======================================================================\n";
echo "VERIFIKASI PROVENANS, PEMETAAN LABEL, & INTEGRITAS TEKS DATASET\n";
echo "======================================================================\n";
echo "Berkas mentah : {$rawPath}" . (is_file($rawPath) ? '' : '  (TIDAK ADA)') . "\n";
echo "Korpus repo   : {$corpusPath}\n\n";

if (!is_file($rawPath)) {
    fwrite(STDERR, "Berkas mentah tidak ditemukan. Unduh dari:\n"
        . "  https://drive.google.com/file/d/1-stKadfTgJLtYsHWqXhGO3nTjKVFxm_Q/view\n"
        . "lalu simpan sebagai tests/source/dataset_sms_spam_v1.csv (lihat tests/source/README.md).\n");
    exit(1);
}

// --- Baca berkas mentah (CSV "Teks,label" atau TSV "text<TAB>label") --------------
$rawRows = [];
$fh = fopen($rawPath, 'rb');
$first = fgets($fh);
rewind($fh);
$isTsv = $first !== false && !str_contains($first, ',') && str_contains($first, "\t");
while (($line = fgetcsv($fh, 0, $isTsv ? "\t" : ',', '"', '')) !== false) {
    if ($line === [null] || count($line) < 2) {
        continue;
    }
    $rawRows[] = ['text' => (string) $line[0], 'label' => trim((string) $line[1])];
}
fclose($fh);
if ($rawRows && in_array(mb_strtolower($rawRows[0]['label']), ['label', 'label_asli'], true)) {
    array_shift($rawRows);
}

[$corpusRows] = read_csv_rows($corpusPath);
[$devRows] = read_csv_rows($devPath);
[$testRows] = read_csv_rows($testPath);

// --- 1. Jumlah baris & distribusi label asli -------------------------------------
$rawCounts = [];
foreach ($rawRows as $r) {
    $rawCounts[$r['label']] = ($rawCounts[$r['label']] ?? 0) + 1;
}
ksort($rawCounts);
check(count($rawRows) === 1143, 'Jumlah baris berkas mentah = 1.143', 'didapat ' . count($rawRows));
check($rawCounts === RAW_EXPECTED_COUNTS, 'Distribusi label asli 0/1/2 = 569/335/239', json_encode($rawCounts));
check(count($corpusRows) === 1143, 'Jumlah baris korpus = 1.143', 'didapat ' . count($corpusRows));
check(count($devRows) + count($testRows) === count($corpusRows),
    'dev.csv + test.csv = korpus penuh', count($devRows) . ' + ' . count($testRows));

// --- 2. Kecocokan teks baris-per-baris -------------------------------------------
$exact = 0;
$overmask = [];
$maskVariant = [];
$unexplained = [];
foreach ($corpusRows as $i => $row) {
    $masked = norm_text(mask_text($rawRows[$i]['text'] ?? ''));
    $got = norm_text($row['text']);
    if ($masked === $got) {
        $exact++;
        continue;
    }
    if (str_contains($got, '[nama]') && is_subsequence(strip_placeholders($got), strip_placeholders($masked))) {
        $overmask[] = $i + 1;
        continue;
    }
    if (letters_only($masked) === letters_only($got)) {
        $maskVariant[] = $i + 1;
        continue;
    }
    $unexplained[] = $i + 1;
}
if ($unexplained) {
    printf("  baris tak terjelaskan: %s\n", implode(',', array_slice($unexplained, 0, 20)));
}
check($unexplained === [], 'Tidak ada perbedaan teks yang tak terjelaskan terhadap sumber asli',
    sprintf('%d identik, %d overmask, %d varian masking', $exact, count($overmask), count($maskVariant)));
check($exact + count($overmask) + count($maskVariant) === count($corpusRows),
    'Seluruh 1.143 baris dapat ditelusuri ke sumber asli');

// --- 3. Pemetaan label 0/1/2 -> scam/bukan_scam ----------------------------------
$mapWrong = 0;
$catCounts = [];
foreach ($corpusRows as $i => $row) {
    $src = $rawRows[$i]['label'] ?? '?';
    $want = LABEL_MAP[$src] ?? null;
    if ($want === null || $row['label'] !== $want['label'] || ($row['category'] ?? '') !== $want['category']) {
        $mapWrong++;
    }
    $key = $row['label'] . ':' . ($row['category'] ?? '');
    $catCounts[$key] = ($catCounts[$key] ?? 0) + 1;
}
ksort($catCounts);
check($mapWrong === 0, 'Pemetaan label: 1->scam/sms_penipuan, 0->bukan_scam/pesan_biasa, 2->bukan_scam/promo_resmi',
    $mapWrong . ' baris tidak sesuai');
check(($catCounts['scam:sms_penipuan'] ?? 0) === 335, 'Jumlah kelas scam = 335 (label asli 1)', json_encode($catCounts));

// --- 4. dev + test benar-benar partisi dari korpus penuh -------------------------
$corpusSet = [];
foreach ($corpusRows as $r) {
    $k = norm_text($r['text']);
    $corpusSet[$k] = ($corpusSet[$k] ?? 0) + 1;
}
$splitMissing = 0;
foreach ([$devRows, $testRows] as $set) {
    foreach ($set as $r) {
        $k = norm_text($r['text']);
        if (!isset($corpusSet[$k])) {
            $splitMissing++;
            continue;
        }
        $corpusSet[$k]--;
        if ($corpusSet[$k] === 0) {
            unset($corpusSet[$k]);
        }
    }
}
$splitExtra = array_sum($corpusSet);
check($splitMissing === 0 && $splitExtra === 0,
    'dev.csv dan test.csv adalah partisi tepat dari korpus (tanpa baris hilang/ganda)',
    "hilang={$splitMissing}, sisa={$splitExtra}");

// --- 5. Metadata sumber & lisensi -------------------------------------------------
$srcNote = __DIR__ . '/source/penjelasan.txt';
if (is_file($srcNote)) {
    $note = (string) file_get_contents($srcNote);
    check(str_contains($note, '1143'), 'Catatan sumber menyebut 1.143 baris');
    check(stripos($note, 'by-sa/4.0') !== false, 'Catatan sumber mencantumkan lisensi CC BY-SA 4.0');
    check(stripos($note, 'Rahmi') !== false && stripos($note, 'Wibisono') !== false,
        'Catatan sumber mencantumkan sitasi Rahmi & Wibisono (2016)');
} else {
    check(false, 'Catatan sumber tests/source/penjelasan.txt tersedia');
}

// --- Ringkasan -------------------------------------------------------------------
echo "\n----------------------------------------------------------------------\n";
printf("%d pemeriksaan, %d gagal\n", $checks, $fail);
if ($overmask) {
    printf("PERINGATAN: %d baris kehilangan sebagian isi karena masking nama lama ([nama]).\n", count($overmask));
    printf("            Baris: %s\n", implode(',', array_slice($overmask, 0, 30)) . (count($overmask) > 30 ? ', …' : ''));
    echo "            Perbaiki dengan: php tests/rebuild_corpus.php\n";
}
if ($fail === 0) {
    echo "KESIMPULAN: provenans terverifikasi. Korpus = dataset_sms_spam_v1.csv\n";
    echo "            (Rahmi & Wibisono, 2016; CC BY-SA 4.0) + penyamaran PII + pemetaan label.\n";
}
exit($fail === 0 ? 0 : 1);
