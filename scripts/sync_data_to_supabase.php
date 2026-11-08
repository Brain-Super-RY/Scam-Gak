<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

use App\Core\Database;

echo "=== Syncing Data from Local MariaDB to Supabase Postgres ===\n";

// Local PDO (MariaDB)
$localPdo = Database::connection();

// Supabase PDO
$sbHost = (string) env('SUPABASE_DB_HOST', env('DB_HOST', 'aws-0-ap-northeast-1.pooler.supabase.com'));
$sbPort = (string) env('SUPABASE_DB_PORT', env('DB_PORT', '5432'));
$sbDb   = (string) env('SUPABASE_DB_NAME', env('DB_NAME', 'postgres'));
$sbUser = (string) env('SUPABASE_DB_USER', env('DB_USER', 'scamgak_app'));
$sbPass = (string) env('SUPABASE_DB_PASS', env('DB_PASS', ''));
$sbSsl  = (string) env('SUPABASE_DB_SSLMODE', env('DB_SSLMODE', 'require'));

$dsnSupabase = "pgsql:host={$sbHost};port={$sbPort};dbname={$sbDb};sslmode={$sbSsl}";
$supabasePdo = new PDO($dsnSupabase, $sbUser, $sbPass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_TIMEOUT => 15,
]);

echo "[OK] Connected to both Local MariaDB and Remote Supabase.\n";

// 1. Sync red_flags
$flags = $localPdo->query('SELECT * FROM red_flags')->fetchAll();
$stmtFlag = $supabasePdo->prepare(
    'INSERT INTO red_flags (code, category, label, reason, pattern, weight, is_active)
     VALUES (:code, :category, :label, :reason, :pattern, :weight, :is_active)
     ON CONFLICT (code) DO UPDATE SET
       category = EXCLUDED.category,
       label = EXCLUDED.label,
       reason = EXCLUDED.reason,
       pattern = EXCLUDED.pattern,
       weight = EXCLUDED.weight,
       is_active = EXCLUDED.is_active'
);
foreach ($flags as $f) {
    $stmtFlag->execute([
        ':code' => $f['code'],
        ':category' => $f['category'],
        ':label' => $f['label'],
        ':reason' => $f['reason'],
        ':pattern' => $f['pattern'],
        ':weight' => $f['weight'],
        ':is_active' => $f['is_active'],
    ]);
}
echo "[OK] " . count($flags) . " red_flags synced.\n";

// 2. Sync admins
$admins = $localPdo->query('SELECT * FROM admins')->fetchAll();
$stmtAdmin = $supabasePdo->prepare(
    'INSERT INTO admins (username, email, password_hash, role, is_active, created_at, last_login_at)
     VALUES (:username, :email, :password_hash, :role, :is_active, :created_at, :last_login_at)
     ON CONFLICT (username) DO UPDATE SET
       password_hash = EXCLUDED.password_hash,
       role = EXCLUDED.role,
       is_active = EXCLUDED.is_active'
);
foreach ($admins as $a) {
    $stmtAdmin->execute([
        ':username' => $a['username'],
        ':email' => $a['email'] ?? null,
        ':password_hash' => $a['password_hash'],
        ':role' => $a['role'],
        ':is_active' => $a['is_active'],
        ':created_at' => $a['created_at'],
        ':last_login_at' => $a['last_login_at'] ?? null,
    ]);
}
echo "[OK] " . count($admins) . " admins synced.\n";

// 3. Sync dataset_samples
$samples = $localPdo->query('SELECT text_masked, label, category, source, annotator, created_at FROM dataset_samples')->fetchAll();
if (!empty($samples)) {
    $supabasePdo->exec('DELETE FROM dataset_samples');
    $stmtSample = $supabasePdo->prepare(
        'INSERT INTO dataset_samples (text_masked, label, category, source, annotator, created_at)
         VALUES (:text_masked, :label, :category, :source, :annotator, :created_at)'
    );
    $count = 0;
    foreach ($samples as $s) {
        $stmtSample->execute([
            ':text_masked' => $s['text_masked'],
            ':label' => $s['label'],
            ':category' => $s['category'] ?? null,
            ':source' => $s['source'] ?? null,
            ':annotator' => $s['annotator'] ?? null,
            ':created_at' => $s['created_at'],
        ]);
        $count++;
    }
    echo "[OK] {$count} dataset_samples synced.\n";
}

// 4. Sync sus_responses
$susList = $localPdo->query('SELECT user_group, age_range, q1, q2, q3, q4, q5, q6, q7, q8, q9, q10, sus_score, created_at FROM sus_responses')->fetchAll();
if (!empty($susList)) {
    $supabasePdo->exec('DELETE FROM sus_responses');
    $stmtSus = $supabasePdo->prepare(
        'INSERT INTO sus_responses (user_group, age_range, q1, q2, q3, q4, q5, q6, q7, q8, q9, q10, sus_score, created_at)
         VALUES (:user_group, :age_range, :q1, :q2, :q3, :q4, :q5, :q6, :q7, :q8, :q9, :q10, :sus_score, :created_at)'
    );
    $countSus = 0;
    foreach ($susList as $surv) {
        $stmtSus->execute([
            ':user_group' => $surv['user_group'],
            ':age_range' => $surv['age_range'] ?? null,
            ':q1' => $surv['q1'],
            ':q2' => $surv['q2'],
            ':q3' => $surv['q3'],
            ':q4' => $surv['q4'],
            ':q5' => $surv['q5'],
            ':q6' => $surv['q6'],
            ':q7' => $surv['q7'],
            ':q8' => $surv['q8'],
            ':q9' => $surv['q9'],
            ':q10' => $surv['q10'],
            ':sus_score' => $surv['sus_score'],
            ':created_at' => $surv['created_at'],
        ]);
        $countSus++;
    }
    echo "[OK] {$countSus} sus_responses synced.\n";
}

echo "=== All data synced successfully to Supabase! ===\n";
