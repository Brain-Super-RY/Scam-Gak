<?php
declare(strict_types=1);

$rules = require __DIR__ . '/../config/rules.php';

$sql = "INSERT INTO red_flags (code, category, label, reason, pattern, weight, is_active)\nVALUES\n";

$rows = [];
foreach ($rules as $r) {
    $code = "'" . str_replace("'", "''", $r['code']) . "'";
    $cat = "'" . str_replace("'", "''", $r['category']) . "'";
    $label = "'" . str_replace("'", "''", $r['label']) . "'";
    $reason = "'" . str_replace("'", "''", $r['reason']) . "'";
    // Use dollar quoting with tag $pat$ to completely avoid regex escaping issues in PostgreSQL
    $pattern = "\$pat\$" . $r['pattern'] . "\$pat\$";
    $weight = (int) $r['weight'];
    $rows[] = "({$code}, {$cat}, {$label}, {$reason}, {$pattern}, {$weight}, 1)";
}

$sql .= implode(",\n", $rows);
$sql .= "\nON CONFLICT (code) DO UPDATE SET\n";
$sql .= "  category = EXCLUDED.category,\n";
$sql .= "  label = EXCLUDED.label,\n";
$sql .= "  reason = EXCLUDED.reason,\n";
$sql .= "  pattern = EXCLUDED.pattern,\n";
$sql .= "  weight = EXCLUDED.weight,\n";
$sql .= "  is_active = 1;\n\n";

// Admin default
$adminUser = 'admin';
$adminPassHash = password_hash('admin123', PASSWORD_BCRYPT);
$sql .= "INSERT INTO admins (username, email, password_hash, role, is_active)\n";
$sql .= "VALUES ('{$adminUser}', 'admin@scamgak.local', '{$adminPassHash}', 'superadmin', 1)\n";
$sql .= "ON CONFLICT (username) DO NOTHING;\n";

file_put_contents(__DIR__ . '/supabase_seed.sql', $sql);
echo "Generated supabase_seed.sql with " . strlen($sql) . " bytes\n";

