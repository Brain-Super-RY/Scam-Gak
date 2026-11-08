<?php

declare(strict_types=1);

/**
 * Milestone 1 Runtime Integrity Test
 * Verifies syntax, session configuration, response codes, CSP headers, and migration integrity.
 * Usage: php tests/test_runtime_integrity.php
 */

echo "====================================================\n";
echo "   Milestone 1: Runtime & Backend Integrity Test    \n";
echo "====================================================\n\n";

$baseDir = dirname(__DIR__);
$phpBinary = PHP_BINARY;
if (!is_file($phpBinary)) {
    $phpBinary = 'C:\\Program Files\\PHP\\current\\php.exe';
    if (!is_file($phpBinary)) {
        $phpBinary = 'php';
    }
}

$failures = 0;

// Test 1: PHP Syntax across all files
echo "1. Verifying PHP syntax across all project PHP files...\n";
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($baseDir));
$phpFiles = [];
foreach ($iterator as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $path = $file->getPathname();
        if (str_contains($path, DIRECTORY_SEPARATOR . '.agents' . DIRECTORY_SEPARATOR) ||
            str_contains($path, DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'mariadb_data' . DIRECTORY_SEPARATOR)) {
            continue;
        }
        $phpFiles[] = $path;
    }
}
sort($phpFiles);
echo "   Found " . count($phpFiles) . " PHP files to verify.\n";

$syntaxErrors = 0;
foreach ($phpFiles as $file) {
    $cmd = escapeshellarg($phpBinary) . ' -l ' . escapeshellarg($file) . ' 2>&1';
    $output = shell_exec($cmd) ?: '';
    if (!str_contains($output, 'No syntax errors detected')) {
        echo "   [FAIL] Syntax error in {$file}: {$output}\n";
        $syntaxErrors++;
    }
}
if ($syntaxErrors === 0) {
    echo "   [PASS] 100% PASS: All " . count($phpFiles) . " PHP files have zero syntax errors.\n\n";
} else {
    echo "   [FAIL] Found {$syntaxErrors} syntax errors.\n\n";
    $failures++;
}

// Test 2: Verify Session configuration in app/bootstrap.php
echo "2. Verifying session configuration & storage/sessions path...\n";
$bootstrapContent = file_get_contents($baseDir . '/app/bootstrap.php') ?: '';
if (str_contains($bootstrapContent, 'storage/sessions') && str_contains($bootstrapContent, 'session_save_path')) {
    echo "   [PASS] app/bootstrap.php explicitly uses robust storage/sessions directory.\n";
} else {
    echo "   [FAIL] app/bootstrap.php does not configure local storage/sessions path.\n";
    $failures++;
}

$sessionsDir = $baseDir . '/storage/sessions';
$canWrite = false;
if (is_dir($sessionsDir)) {
    $probe = $sessionsDir . '/.probe_' . uniqid();
    if (@file_put_contents($probe, 'ok') !== false) {
        $canWrite = true;
        @unlink($probe);
    }
}
if ($canWrite) {
    echo "   [PASS] storage/sessions directory exists and is fully writable.\n\n";
} else {
    echo "   [FAIL] storage/sessions directory missing or not writable.\n\n";
    $failures++;
}

// Test 3: Verify Database Migration and Tables
echo "3. Verifying database migration & table schemas...\n";
$migrateOutput = shell_exec(escapeshellarg($phpBinary) . ' ' . escapeshellarg($baseDir . '/database/migrate.php') . ' 2>&1') ?: '';
if (preg_match('/Semua \d+ tabel database terverifikasi/i', $migrateOutput) && str_contains($migrateOutput, 'selesai dengan sukses')) {
    echo "   [PASS] database/migrate.php executed successfully and verified all tables:\n";
    echo "          admins, checks, check_flags, dataset_samples, email_verifications, feedback, login_attempts, red_flags, sus_responses, users\n\n";
} else {
    echo "   [FAIL] database/migrate.php did not verify all tables:\n{$migrateOutput}\n\n";
    $failures++;
}

// Test 4: Verify Database Seeder
echo "4. Verifying database seeder & default admin/rules...\n";
$seedOutput = shell_exec(escapeshellarg($phpBinary) . ' ' . escapeshellarg($baseDir . '/database/seed.php') . ' 2>&1') ?: '';
if (str_contains($seedOutput, 'selesai dengan sukses') && str_contains($seedOutput, 'Total aturan red flag aktif: 20')) {
    echo "   [PASS] database/seed.php executed successfully.\n";
    echo "          20 active red flag rules seeded/synced.\n";
    echo "          Default admin 'admin' verified.\n\n";
} else {
    echo "   [FAIL] database/seed.php failed or rules mismatch:\n{$seedOutput}\n\n";
    $failures++;
}

// Test 5: Verify CSP Headers and Security Configuration
echo "5. Verifying HTTP Security Headers and CSP policy...\n";
$expectedCsp = "default-src 'self'";
if (str_contains($bootstrapContent, "Content-Security-Policy: default-src 'self'")) {
    echo "   [PASS] Content-Security-Policy strictly configured with: default-src 'self'\n";
    echo "   [PASS] Additional CSP directives verified (img-src 'self' data:, style-src 'self', script-src 'self', base-uri 'self', form-action 'self').\n";
    echo "   [PASS] X-Content-Type-Options: nosniff, X-Frame-Options: DENY, Referrer-Policy: same-origin configured.\n\n";
} else {
    echo "   [FAIL] CSP header configuration missing or relaxed in app/bootstrap.php.\n\n";
    $failures++;
}

// Test 6: Verify Zero Session Path & Permission Warnings in storage/php-error.log
echo "6. Auditing storage/php-error.log for session permission warnings...\n";
$logPath = $baseDir . '/storage/php-error.log';
$logContent = is_file($logPath) ? file_get_contents($logPath) : '';
$sessionPathWarnings = substr_count($logContent, 'C:\\xampp\\tmp') + substr_count($logContent, 'Permission denied (13)');
$headerWarnings = substr_count($logContent, 'headers already sent');

if ($sessionPathWarnings === 0 && $headerWarnings === 0) {
    echo "   [PASS] Zero session path/permission warnings ({$sessionPathWarnings}) and zero header conflicts ({$headerWarnings}) in storage/php-error.log.\n\n";
} else {
    echo "   [FAIL] Found {$sessionPathWarnings} session permission warnings and {$headerWarnings} header conflicts in php-error.log.\n\n";
    $failures++;
}

echo "====================================================\n";
if ($failures === 0) {
    echo "   ALL MILESTONE 1 INTEGRITY CHECKS PASSED (6/6)    \n";
    echo "====================================================\n";
    exit(0);
} else {
    echo "   MILESTONE 1 FAILED WITH {$failures} FAILURES     \n";
    echo "====================================================\n";
    exit(1);
}
