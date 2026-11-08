<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

echo "Testing Supabase connections...\n";

$host = (string) env('DB_HOST', 'aws-0-ap-northeast-1.pooler.supabase.com');
$port = (string) env('DB_PORT', '5432');
$dbname = (string) env('DB_NAME', 'postgres');
$user = (string) env('DB_USER', 'scamgak_app');
$pass = (string) env('DB_PASS', '');
$sslmode = (string) env('DB_SSLMODE', 'require');

try {
    $dsnPool = "pgsql:host={$host};port={$port};dbname={$dbname};sslmode={$sslmode}";
    $pdo = new PDO($dsnPool, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 5,
    ]);
    $stmt = $pdo->query('SELECT COUNT(*) FROM red_flags');
    echo "[OK] Connected to Supabase! Active red_flags count: " . $stmt->fetchColumn() . "\n";
    exit(0);
} catch (Throwable $e) {
    echo "[ERROR] Connection failed: " . $e->getMessage() . "\n";
    exit(1);
}
