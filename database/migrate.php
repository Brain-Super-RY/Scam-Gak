<?php

declare(strict_types=1);

/**
 * Scam Gak? Database Migration Runner
 * Usage: php database/migrate.php
 */

require __DIR__ . '/../app/bootstrap.php';

use App\Core\Database;

echo "=== Scam Gak? Database Migration ===\n";

$cfg = config('database');
$host = $cfg['host'];
$port = $cfg['port'];
$dbName = $cfg['name'];
$user = $cfg['user'];
$pass = $cfg['pass'];
$charset = $cfg['charset'] ?? 'utf8mb4';

$expectedTables = [
    'admins',
    'checks',
    'check_flags',
    'dataset_samples',
    'email_verifications',
    'feedback',
    'login_attempts',
    'red_flags',
    'sus_responses',
    'users',
];

$pdo = null;

// 1. Coba koneksi PDO standar
if (!Database::isPgsql()) {
    try {
        $dsnServer = sprintf('mysql:host=%s;port=%s;charset=%s', $host, $port, $charset);
        $pdoServer = new PDO($dsnServer, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 3,
        ]);
        $pdoServer->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        echo "[OK] Database '{$dbName}' terverifikasi/dibuat di {$host}:{$port}.\n";
    } catch (PDOException $e) {
        echo "[INFO] Handshake server DSN: " . $e->getMessage() . "\n";
    }
}

try {
    $pdo = Database::connection();
    echo "[OK] Terhubung ke database '{$dbName}' via PDO.\n";
} catch (PDOException $e) {
    fwrite(STDERR, "[GAGAL] Tidak dapat terhubung ke database via PDO: " . $e->getMessage() . "\n");
    exit(1);
}

// 2. Jalankan schema.sql atau schema_supabase.sql
$schemaFile = Database::isPgsql() ? __DIR__ . '/schema_supabase.sql' : __DIR__ . '/schema.sql';
if (!is_file($schemaFile)) {
    fwrite(STDERR, "[GAGAL] Berkas skema tidak ditemukan di {$schemaFile}\n");
    exit(1);
}

$sql = file_get_contents($schemaFile);
if ($sql === false) {
    fwrite(STDERR, "[GAGAL] Gagal membaca berkas skema\n");
    exit(1);
}

$lines = explode("\n", $sql);
$cleanSql = '';
foreach ($lines as $line) {
    $trimmed = trim($line);
    if (str_starts_with($trimmed, '--') || str_starts_with($trimmed, '#')) {
        continue;
    }
    $cleanSql .= $line . "\n";
}

$statements = array_filter(array_map('trim', explode(';', $cleanSql)));
$executedCount = 0;
foreach ($statements as $stmt) {
    if ($stmt === '') {
        continue;
    }
    try {
        $pdo->exec($stmt);
        $executedCount++;
    } catch (PDOException $e) {
        fwrite(STDERR, "[PERINGATAN] " . $e->getMessage() . "\n");
    }
}
echo "[OK] {$executedCount} pernyataan skema berhasil dieksekusi.\n";

// 3. Jalankan migrasi tambahan di folder database/migrations (hanya untuk MySQL)
if (!Database::isPgsql()) {
    $migrationsDir = __DIR__ . '/migrations';
    if (is_dir($migrationsDir)) {
        $migrationFiles = glob($migrationsDir . '/*.sql') ?: [];
        sort($migrationFiles);
        foreach ($migrationFiles as $mFile) {
            $mSql = file_get_contents($mFile);
            if ($mSql === false) {
                continue;
            }
            $mStatements = array_filter(array_map('trim', explode(';', $mSql)));
            foreach ($mStatements as $mStmt) {
                if ($mStmt === '') {
                    continue;
                }
                try {
                    $pdo->exec($mStmt);
                } catch (PDOException $e) {
                    // Abaikan kesalahan bila kolom sudah ada (idempotensi)
                }
            }
            echo "[OK] Migrasi " . basename($mFile) . " berhasil diproses.\n";
        }
    }
}

// 4. Verifikasi tabel aktif
if (Database::isPgsql()) {
    $stmt = $pdo->query("SELECT table_name FROM information_schema.tables WHERE table_schema = 'public'");
} else {
    $stmt = $pdo->query('SHOW TABLES');
}
$existingTables = $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];
$existingLower = array_map('strtolower', $existingTables);

$missing = [];
foreach ($expectedTables as $expected) {
    if (!in_array(strtolower($expected), $existingLower, true)) {
        $missing[] = $expected;
    }
}

if (!empty($missing)) {
    fwrite(STDERR, "[GAGAL] Tabel berikut belum ada di DB: " . implode(', ', $missing) . "\n");
    exit(1);
}

echo "[SUKSES] Semua " . count($expectedTables) . " tabel database terverifikasi:\n";
foreach ($expectedTables as $t) {
    echo "  - {$t}\n";
}
echo "Migrasi database selesai dengan sukses.\n";
exit(0);
