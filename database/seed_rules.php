<?php

declare(strict_types=1);

/**
 * Isi tabel red_flags dari config/rules.php.
 * Jalankan: php database/seed_rules.php   (setelah schema.sql diimpor dan .env diisi)
 */

require __DIR__ . '/../app/bootstrap.php';

use App\Core\Database;
use App\Models\RedFlag;

$pdo = Database::connection();
$stmt = $pdo->prepare(
    'INSERT INTO red_flags (code, category, label, reason, pattern, weight)
     VALUES (:code, :category, :label, :reason, :pattern, :weight)
     ON DUPLICATE KEY UPDATE category = VALUES(category), label = VALUES(label),
       reason = VALUES(reason), pattern = VALUES(pattern), weight = VALUES(weight)'
);

$count = 0;
foreach (config('rules') as $rule) {
    $stmt->execute([
        ':code' => $rule['code'], ':category' => $rule['category'], ':label' => $rule['label'],
        ':reason' => $rule['reason'], ':pattern' => $rule['pattern'], ':weight' => $rule['weight'],
    ]);
    $count++;
}
RedFlag::clearCache();
echo "Selesai: {$count} aturan red flag disimpan.\n";
