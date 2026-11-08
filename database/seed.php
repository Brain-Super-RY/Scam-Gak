<?php

declare(strict_types=1);

/**
 * Scam Gak? Database Seeder
 * Usage: php database/seed.php
 */

require __DIR__ . '/../app/bootstrap.php';

use App\Core\Database;
use App\Models\Admin;
use App\Models\RedFlag;

echo "=== Scam Gak? Database Seeder ===\n";

try {
    $pdo = Database::connection();
    echo "[OK] Terhubung ke database via PDO.\n";
} catch (PDOException $e) {
    fwrite(STDERR, "[GAGAL] Tidak dapat terhubung ke database via PDO: " . $e->getMessage() . "\n");
    exit(1);
}

$rules = config('rules');
$ruleCount = count($rules);

// 1. Seed Aturan Red Flag ke tabel MySQL / PostgreSQL
if (Database::isPgsql()) {
    $stmtRule = $pdo->prepare(
        'INSERT INTO red_flags (code, category, label, reason, pattern, weight, is_active)
         VALUES (:code, :category, :label, :reason, :pattern, :weight, 1)
         ON CONFLICT (code) DO UPDATE SET
           category = EXCLUDED.category,
           label = EXCLUDED.label,
           reason = EXCLUDED.reason,
           pattern = EXCLUDED.pattern,
           weight = EXCLUDED.weight,
           is_active = 1'
    );
} else {
    $stmtRule = $pdo->prepare(
        'INSERT INTO red_flags (code, category, label, reason, pattern, weight)
         VALUES (:code, :category, :label, :reason, :pattern, :weight)
         ON DUPLICATE KEY UPDATE
           category = VALUES(category),
           label = VALUES(label),
           reason = VALUES(reason),
           pattern = VALUES(pattern),
           weight = VALUES(weight),
           is_active = 1'
    );
}

$inserted = 0;
foreach ($rules as $rule) {
    $stmtRule->execute([
        ':code'     => $rule['code'],
        ':category' => $rule['category'],
        ':label'    => $rule['label'],
        ':reason'   => $rule['reason'],
        ':pattern'  => $rule['pattern'],
        ':weight'   => $rule['weight'],
    ]);
    $inserted++;
}

RedFlag::clearCache();
RedFlag::active();
echo "[OK] {$inserted} aturan red flag berhasil di-seed ke tabel database.\n";

// 2. Seed Default Admin ke tabel MySQL
$defaultAdminUsername = (string) env('ADMIN_DEFAULT_USER', 'admin');
$defaultAdminPassword = (string) env('ADMIN_PASSWORD', 'admin123');

$existingAdmin = Admin::findByUsername($defaultAdminUsername);
if ($existingAdmin === null) {
    $adminId = Admin::create($defaultAdminUsername, $defaultAdminPassword);
    echo "[OK] Admin default '{$defaultAdminUsername}' berhasil dibuat dengan ID: {$adminId}.\n";
} else {
    Admin::updatePassword((int) $existingAdmin['id'], $defaultAdminPassword);
    echo "[OK] Admin '{$defaultAdminUsername}' (ID: {$existingAdmin['id']}) kata sandi diperbarui ke default.\n";
}

// 3. Verifikasi langsung ke tabel database
$ruleCheck = (int) $pdo->query('SELECT COUNT(*) FROM red_flags WHERE is_active = 1')->fetchColumn();
$adminCheck = (int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();

if ($ruleCheck === 0 || $adminCheck === 0) {
    fwrite(STDERR, "[GAGAL] Verifikasi seeder database gagal (aturan: {$ruleCheck}, admin: {$adminCheck})\n");
    exit(1);
}

echo "[SUKSES] Verifikasi database seeder:\n";
echo "  - Total aturan red flag aktif: {$ruleCheck}\n";
echo "  - Status akun admin default: OK (tersedia {$adminCheck} akun)\n";
echo "Database seeder selesai dengan sukses.\n";
exit(0);
