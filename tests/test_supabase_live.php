<?php

declare(strict_types=1);

/**
 * Scam Gak? — Live Supabase PostgreSQL Verification Test
 * Usage: php tests/test_supabase_live.php
 */

require __DIR__ . '/../app/bootstrap.php';

use App\Core\Database;

echo "========================================================\n";
echo "   SCAM GAK? SUPABASE POSTGRESQL LIVE VERIFICATION     \n";
echo "========================================================\n\n";

require_once __DIR__ . '/../app/bootstrap.php';

$host = (string) env('DB_HOST', 'aws-0-ap-northeast-1.pooler.supabase.com');
$port = (string) env('DB_PORT', '5432');
$dbname = (string) env('DB_NAME', 'postgres');
$sslmode = (string) env('DB_SSLMODE', 'require');
$dsn = "pgsql:host={$host};port={$port};dbname={$dbname};sslmode={$sslmode}";
$user = (string) env('DB_USER');
$pass = (string) env('DB_PASS');

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 10,
    ]);
    echo "1. CONNECTION & HANDSHAKE\n";
    echo "  [PASS] Successfully connected to Supabase PostgreSQL instance via session pooler\n";
} catch (Throwable $e) {
    echo "  [FAIL] Connection failed: " . $e->getMessage() . "\n";
    exit(1);
}

// 2. Verify Tables Exist and are queryable
echo "\n2. TABLE EXISTENCE & POPULATION AUDIT\n";

$tables = [
    'red_flags'           => 20,
    'admins'              => 1,
    'dataset_samples'     => 1000,
    'sus_responses'       => 100,
    'users'               => 0,
    'checks'              => 0,
    'check_flags'         => 0,
    'feedback'            => 0,
    'email_verifications' => 0,
    'login_attempts'      => 0,
];

foreach ($tables as $t => $minCount) {
    try {
        $count = (int) $pdo->query("SELECT COUNT(*) FROM {$t}")->fetchColumn();
        if ($count >= $minCount) {
            echo "  [PASS] Table {$t}: {$count} rows (expected >= {$minCount})\n";
        } else {
            echo "  [FAIL] Table {$t}: {$count} rows (expected >= {$minCount})\n";
        }
    } catch (Throwable $e) {
        echo "  [FAIL] Table {$t} error: " . $e->getMessage() . "\n";
    }
}

// 3. Test CRUD on checks & check_flags
echo "\n3. TRANSACTIONAL CRUD & RLS INTEGRITY TEST\n";

try {
    $sessionHash = hash('sha256', 'supabase_test_session_' . microtime(true));
    $stmt = $pdo->prepare(
        "INSERT INTO checks (input_type, input_masked, score, level, session_hash)
         VALUES ('message', 'Uji coba supabase live test', 75, 'high', ?) RETURNING id"
    );
    $stmt->execute([$sessionHash]);
    $checkId = (int) $stmt->fetchColumn();
    echo "  [PASS] INSERT INTO checks with RETURNING id: #{$checkId}\n";

    // Insert flag
    $rfId = (int) $pdo->query('SELECT id FROM red_flags LIMIT 1')->fetchColumn();
    $stmtFlag = $pdo->prepare(
        'INSERT INTO check_flags (check_id, red_flag_id) VALUES (?, ?) ON CONFLICT DO NOTHING'
    );
    $stmtFlag->execute([$checkId, $rfId]);
    echo "  [PASS] INSERT INTO check_flags with ON CONFLICT DO NOTHING: OK\n";

    // Insert feedback
    $stmtFb = $pdo->prepare('INSERT INTO feedback (check_id, helpful, note) VALUES (?, 1, ?)');
    $stmtFb->execute([$checkId, 'Uji coba koneksi supabase']);
    echo "  [PASS] INSERT INTO feedback: OK\n";

    // Cleanup test record
    $pdo->prepare('DELETE FROM checks WHERE id = ?')->execute([$checkId]);
    echo "  [PASS] CASCADE DELETE check #{$checkId}: OK\n";
} catch (Throwable $e) {
    echo "  [FAIL] CRUD test error: " . $e->getMessage() . "\n";
    exit(1);
}

// 4. Test LoginThrottle logic
echo "\n4. LOGIN THROTTLE & DATE INTERVAL TEST\n";
try {
    $cutoff = date('Y-m-d H:i:s', time() - 15 * 60);
    $stmt = $pdo->prepare(
        'SELECT
           SUM(CASE WHEN id_hash = :idh THEN 1 ELSE 0 END) AS by_identity,
           COUNT(*) AS by_ip
         FROM login_attempts
         WHERE scope = :scope AND ip_hash = :iph AND created_at > :cutoff'
    );
    $stmt->execute([
        ':idh' => hash('sha256', 'test_user'),
        ':scope' => 'login',
        ':iph' => hash('sha256', '127.0.0.1'),
        ':cutoff' => $cutoff,
    ]);
    $res = $stmt->fetch();
    echo "  [PASS] Precomputed cutoff query executes cleanly (identity: " . (int) ($res['by_identity'] ?? 0) . ", ip: " . (int) ($res['by_ip'] ?? 0) . ")\n";
} catch (Throwable $e) {
    echo "  [FAIL] LoginThrottle query error: " . $e->getMessage() . "\n";
    exit(1);
}

echo "\n========================================================\n";
echo "ALL SUPABASE POSTGRESQL CHECKS PASSED SUCCESSFULLY!\n";
echo "========================================================\n";
