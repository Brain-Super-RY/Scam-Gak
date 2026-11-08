<?php

declare(strict_types=1);

/**
 * Impor dataset berlabel dari CSV ke tabel dataset_samples (teks DISAMARKAN otomatis).
 * Pakai: php database/import_dataset.php data.csv
 * Kolom CSV: text, label (scam|bukan_scam); opsional: category, source, annotator.
 * Butuh DB aktif (schema.sql sudah diimpor). Mengimpor teks yang sudah dibersihkan dari data pribadi.
 */

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../tests/lib.php';

use App\Core\Database;

[$pos] = parse_args($argv);
[$rows] = read_csv_rows($pos[0] ?? '');

$pdo = Database::connection();
$stmt = $pdo->prepare(
    'INSERT INTO dataset_samples (text_masked, label, category, source, annotator) VALUES (?, ?, ?, ?, ?)'
);

$ok = $skip = 0;
$pdo->beginTransaction();
foreach ($rows as $r) {
    $label = $r['label'] ?? '';
    $text = trim($r['text'] ?? '');
    if ($text === '' || !in_array($label, ['scam', 'bukan_scam'], true)) {
        $skip++;
        continue;
    }
    $stmt->execute([
        mask_text($text), $label,
        ($r['category'] ?? '') ?: null, ($r['source'] ?? '') ?: null, ($r['annotator'] ?? '') ?: null,
    ]);
    $ok++;
    if ($ok % 500 === 0) {
        $pdo->commit();
        $pdo->beginTransaction();
    }
}
if ($pdo->inTransaction()) {
    $pdo->commit();
}
echo "Selesai: {$ok} baris diimpor, {$skip} dilewati.\n";
