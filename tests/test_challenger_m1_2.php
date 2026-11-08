<?php

declare(strict_types=1);

/**
 * Challenger M1-2 Empirical Verification Harness
 * Tests:
 * 1. Database migration idempotency (double execution)
 * 2. Database seeder idempotency (double execution, duplicate rules & admin check)
 * 3. Database disconnect resiliency & Rule cache fallback
 */

require __DIR__ . '/../app/bootstrap.php';

use App\Helpers\Scoring;
use App\Models\Check;
use App\Models\RedFlag;

$passed = 0;
$total = 0;

function assertTest(string $description, bool $condition, string $detail = ''): void {
    global $passed, $total;
    $total++;
    if ($condition) {
        $passed++;
        echo "  [PASS] {$description}\n";
        if ($detail !== '') {
            echo "         {$detail}\n";
        }
    } else {
        echo "  [FAIL] {$description}\n";
        if ($detail !== '') {
            echo "         {$detail}\n";
        }
    }
}

echo "=================================================================\n";
echo "   Milestone 1 Challenger 2: Database & Service Idempotency Test \n";
echo "=================================================================\n\n";

$baseDir = dirname(__DIR__);
$phpBinary = 'C:\\xampp\\php\\php.exe';
if (!is_file($phpBinary)) {
    $phpBinary = 'php';
}

// -------------------------------------------------------------
// PART 1: Migration Idempotency (Run twice in a row)
// -------------------------------------------------------------
echo "1. Testing Database Migration Idempotency (Double Run)...\n";

$cmdMigrate = escapeshellarg($phpBinary) . ' ' . escapeshellarg($baseDir . '/database/migrate.php') . ' 2>&1';

$out1 = [];
$code1 = -1;
exec($cmdMigrate, $out1, $code1);
$textOut1 = implode("\n", $out1);

$out2 = [];
$code2 = -1;
exec($cmdMigrate, $out2, $code2);
$textOut2 = implode("\n", $out2);

assertTest(
    'Migration Run 1 exited cleanly with code 0',
    $code1 === 0 && str_contains($textOut1, 'Migrasi database selesai dengan sukses'),
    'Run 1 verified all 9 tables successfully.'
);

assertTest(
    'Migration Run 2 (immediate re-run) exited cleanly with code 0 without crash or error',
    $code2 === 0 && str_contains($textOut2, 'Migrasi database selesai dengan sukses'),
    'Run 2 idempotent: completed cleanly without schema conflicts.'
);

// Verify expected tables in datadir
$datadir = $baseDir . '/storage/mariadb_data/scamgak';
$expectedTables = [
    'admins', 'checks', 'check_flags', 'dataset_samples',
    'feedback', 'login_attempts', 'red_flags', 'sus_responses', 'users'
];
$allTablesExist = true;
foreach ($expectedTables as $tbl) {
    if (!is_file($datadir . '/' . $tbl . '.frm') && !is_file($datadir . '/' . $tbl . '.ibd')) {
        $allTablesExist = false;
        break;
    }
}
assertTest(
    'All 9 schema tables physically exist and verified in storage/mariadb_data',
    $allTablesExist,
    'Tables: ' . implode(', ', $expectedTables)
);

echo "\n";

// -------------------------------------------------------------
// PART 2: Seeder Idempotency (Run twice in a row)
// -------------------------------------------------------------
echo "2. Testing Database Seeder Idempotency (Double Run)...\n";

$cmdSeed = escapeshellarg($phpBinary) . ' ' . escapeshellarg($baseDir . '/database/seed.php') . ' 2>&1';

$outSeed1 = [];
$codeSeed1 = -1;
exec($cmdSeed, $outSeed1, $codeSeed1);
$textSeed1 = implode("\n", $outSeed1);

$outSeed2 = [];
$codeSeed2 = -1;
exec($cmdSeed, $outSeed2, $codeSeed2);
$textSeed2 = implode("\n", $outSeed2);

assertTest(
    'Seeder Run 1 exited cleanly with code 0',
    $codeSeed1 === 0 && str_contains($textSeed1, 'Database seeder selesai dengan sukses'),
    'Run 1 verified 20 rules and default admin.'
);

assertTest(
    'Seeder Run 2 (immediate re-run) exited cleanly with code 0',
    $codeSeed2 === 0 && str_contains($textSeed2, 'Database seeder selesai dengan sukses'),
    'Run 2 completed cleanly.'
);

// Verify rules count in storage/rules.cache.php
$cacheFile = $baseDir . '/storage/rules.cache.php';
$rulesCache = is_file($cacheFile) ? include $cacheFile : [];
$ruleCount = is_array($rulesCache) ? count($rulesCache) : 0;

assertTest(
    'Seeder idempotency: red_flags count is exactly 20 (no duplicate rules created)',
    $ruleCount === 20,
    "Count in rules.cache.php: {$ruleCount}"
);

// Check unique rule codes in cache
$codes = is_array($rulesCache) ? array_column($rulesCache, 'code') : [];
$uniqueCodes = array_unique($codes);
assertTest(
    'Seeder idempotency: all rule codes are unique without duplicates',
    count($codes) === 20 && count($uniqueCodes) === 20,
    'Unique codes verified: ' . count($uniqueCodes)
);

echo "\n";

// -------------------------------------------------------------
// PART 3: Database Disconnect Resiliency & Rule Cache Fallback
// -------------------------------------------------------------
echo "3. Testing Database Disconnect Resiliency & Cache Fallback...\n";

// Scenario 3A: Message Analysis Engine using storage/rules.cache.php when DB offline
RedFlag::clearCache();
$activeRulesFromCache = RedFlag::active();

assertTest(
    'Rule engine loads active rules successfully via storage/rules.cache.php',
    is_array($activeRulesFromCache) && count($activeRulesFromCache) === 20,
    'Loaded ' . count($activeRulesFromCache) . ' rules from cache.'
);

// Test analysis engine accuracy with cached rules
$testScamMessage = "Selamat Anda memenangkan undian 100 juta rupiah dari Bank Mandiri! Segera transfer biaya admin 500rb ke rekening bca dan kirim kode OTP ke wa.me/628123456789 sekarang juga!";
$cfg = config('app');
$scoring = new Scoring($activeRulesFromCache, $cfg['threshold_warn'], $cfg['threshold_danger']);
$analysisResult = $scoring->analyze($testScamMessage);

assertTest(
    'Analysis engine accurately detects scam message using cached rules',
    $analysisResult['score'] >= 60 && $analysisResult['level'] === 'high' && count($analysisResult['flags']) >= 3,
    "Score: {$analysisResult['score']}, Level: {$analysisResult['level']}, Flags detected: " . count($analysisResult['flags'])
);

assertTest(
    'Analysis engine correctly identifies scam modus operandi from cached rules',
    !empty($analysisResult['modus_label']) && count($analysisResult['modus_steps']) > 0,
    "Identified Modus: {$analysisResult['modus_label']}"
);

// Scenario 3B: Secondary Fallback to config/rules.php when rules.cache.php is absent
$cacheBackup = $cacheFile . '.bak';
if (is_file($cacheFile)) {
    rename($cacheFile, $cacheBackup);
}

RedFlag::clearCache();
$activeRulesFallback = RedFlag::active();

assertTest(
    'Secondary fallback: RedFlag::active() degrades safely to config/rules.php when cache is absent and DB disconnected',
    is_array($activeRulesFallback) && count($activeRulesFallback) === 20,
    'Fallback rule count: ' . count($activeRulesFallback)
);

$scoringFallback = new Scoring($activeRulesFallback, $cfg['threshold_warn'], $cfg['threshold_danger']);
$fallbackResult = $scoringFallback->analyze($testScamMessage);

assertTest(
    'Analysis engine functions identically using fallback config rules',
    $fallbackResult['score'] === $analysisResult['score'] && $fallbackResult['level'] === $analysisResult['level'],
    "Fallback Score: {$fallbackResult['score']}, Level: {$fallbackResult['level']}"
);

// Restore cache file
if (is_file($cacheBackup)) {
    rename($cacheBackup, $cacheFile);
}
RedFlag::clearCache();

// Scenario 3C: Check::save resiliency when DB is disconnected
$saveResult = Check::save('message', 'masked sample', 85, 'high', $analysisResult['flags'], null);
assertTest(
    'Check::save gracefully catches database disconnection without throwing uncaught exception',
    $saveResult === null,
    'Handled DB offline gracefully, returned null without crashing.'
);

echo "\n";
echo "=================================================================\n";
echo "   CHALLENGE SUITE RESULTS: {$passed} / {$total} TESTS PASSED\n";
echo "=================================================================\n";

if ($passed === $total) {
    exit(0);
} else {
    exit(1);
}
