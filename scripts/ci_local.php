<?php

declare(strict_types=1);

/**
 * Scam Gak? Local CI Pipeline Runner
 *
 * Menjalankan seluruh pemeriksaan kualitas, keamanan, NLU, aksesibilitas,
 * dan anggaran CSS (< 25 KB) secara lokal sebelum `git push`.
 * Dipanggil otomatis oleh `.git/hooks/pre-push` atau manual via `php scripts/ci_local.php`.
 */

$root = dirname(__DIR__);
$php = PHP_BINARY;
$start = microtime(true);

function stepBanner(int $idx, int $total, string $title): void
{
    echo "\n[{$idx}/{$total}] {$title}\n";
    echo str_repeat('-', 64) . "\n";
}

function runSuite(string $php, string $scriptPath, string $label): void
{
    $cmd = escapeshellarg($php) . ' ' . escapeshellarg($scriptPath) . ' 2>&1';
    $out = [];
    $code = 0;
    exec($cmd, $out, $code);
    if ($code !== 0) {
        fwrite(STDERR, "  [FAIL] {$label} (exit {$code})\n");
        foreach (array_slice($out, -25) as $line) {
            fwrite(STDERR, "    {$line}\n");
        }
        exit($code);
    }
    $summaryLine = '';
    for ($i = count($out) - 1; $i >= 0; $i--) {
        $trimmed = trim($out[$i]);
        if ($trimmed !== '' && !preg_match('/^[-=]+$/', $trimmed)) {
            $summaryLine = $trimmed;
            break;
        }
    }
    echo "  [PASS] {$label}" . ($summaryLine !== '' ? " — {$summaryLine}" : '') . "\n";
}

echo "================================================================\n";
echo "   SCAM GAK? LOCAL CI PIPELINE (PHP " . PHP_VERSION . ")\n";
echo "================================================================\n";

$totalSteps = 6;

// 1. PHP Syntax Lint (app, config, database, public, scripts, tests)
stepBanner(1, $totalSteps, 'PHP Syntax Lint');
$dirs = ['api', 'app', 'config', 'database', 'public', 'scripts', 'tests'];
$phpFiles = [];
foreach ($dirs as $dir) {
    $fullDir = $root . DIRECTORY_SEPARATOR . $dir;
    if (!is_dir($fullDir)) {
        continue;
    }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($fullDir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        if ($file instanceof SplFileInfo && $file->isFile() && strtolower($file->getExtension()) === 'php') {
            $phpFiles[] = $file->getPathname();
        }
    }
}
sort($phpFiles);

// Fast parallel-ish lint using proc_open pool (8 workers) so 145+ files finish in ~2-3s on Windows
$maxWorkers = 8;
$queue = $phpFiles;
$running = [];
$lintErrors = [];
while ($queue !== [] || $running !== []) {
    while (count($running) < $maxWorkers && $queue !== []) {
        $file = array_shift($queue);
        $cmd = escapeshellarg($php) . ' -l ' . escapeshellarg($file);
        $proc = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (is_resource($proc)) {
            stream_set_blocking($pipes[1], false);
            stream_set_blocking($pipes[2], false);
            $running[] = ['file' => $file, 'proc' => $proc, 'pipes' => $pipes, 'out' => ''];
        }
    }
    foreach ($running as $k => &$job) {
        $job['out'] .= (string) stream_get_contents($job['pipes'][1]) . (string) stream_get_contents($job['pipes'][2]);
        $status = proc_get_status($job['proc']);
        if (!$status['running']) {
            $job['out'] .= (string) stream_get_contents($job['pipes'][1]) . (string) stream_get_contents($job['pipes'][2]);
            fclose($job['pipes'][1]);
            fclose($job['pipes'][2]);
            $exitCode = proc_close($job['proc']);
            if ($exitCode !== 0) {
                $lintErrors[] = $job['file'] . ': ' . trim($job['out']);
            }
            unset($running[$k]);
        }
    }
    unset($job);
    if ($running !== []) {
        usleep(10000);
    }
}
if ($lintErrors !== []) {
    foreach ($lintErrors as $err) {
        fwrite(STDERR, "  [FAIL] {$err}\n");
    }
    exit(1);
}
echo '  [PASS] ' . count($phpFiles) . " PHP files verified with 0 syntax errors\n";

// 2. Pure Unit Tests & Property Invariants
stepBanner(2, $totalSteps, 'Pure Unit Tests & Property Invariants');
runSuite($php, $root . '/tests/unit/run_unit_tests.php', 'tests/unit/run_unit_tests.php');

// 3. Assistant NLU & Crisis Tree
stepBanner(3, $totalSteps, 'Assistant NLU & Crisis Decision Tree');
runSuite($php, $root . '/tests/unit/test_assistant_processor.php', 'tests/unit/test_assistant_processor.php');
runSuite($php, $root . '/tests/unit/test_assistant_tree.php', 'tests/unit/test_assistant_tree.php');

// 4. Security, Adversarial & Skills Integration
stepBanner(4, $totalSteps, 'Security, Adversarial & Skills Integration');
runSuite($php, $root . '/tests/test_challenger_m4_m5_adversarial.php', 'tests/test_challenger_m4_m5_adversarial.php');
runSuite($php, $root . '/tests/test_security_audit.php', 'tests/test_security_audit.php');
runSuite($php, $root . '/tests/test_skills_integration.php', 'tests/test_skills_integration.php');
runSuite($php, $root . '/tests/provenance_check.php', 'tests/provenance_check.php');

// 5. CSS Compilation Budget (< 25,000 bytes) & UI Accessibility / Strict CSP
stepBanner(5, $totalSteps, 'CSS Budget (< 25 KB) & WCAG / Strict CSP Audit');
runSuite($php, $root . '/build_css.php', 'build_css.php');
$cssPath = $root . '/public/assets/css/app.min.css';
$cssSize = is_file($cssPath) ? (int) filesize($cssPath) : -1;
if ($cssSize <= 0 || $cssSize > 25000) {
    fwrite(STDERR, "  [FAIL] app.min.css size ({$cssSize} bytes) exceeds 25,000 bytes budget!\n");
    exit(1);
}
echo "  [PASS] app.min.css size: {$cssSize} / 25,000 bytes\n";
runSuite($php, $root . '/tests/test_milestone4_ui_a11y.php', 'tests/test_milestone4_ui_a11y.php');

// 6. Hygiene Guard (no tracked .env & no personal path leaks)
stepBanner(6, $totalSteps, 'Git Hygiene & Zero-Leak Guard');
$envTracked = [];
$envCode = 0;
exec('git -C ' . escapeshellarg($root) . ' ls-files --error-unmatch .env 2>&1', $envTracked, $envCode);
if ($envCode === 0) {
    fwrite(STDERR, "  [FAIL] .env is tracked in Git! Remove with: git rm --cached .env\n");
    exit(1);
}
echo "  [PASS] .env is not tracked in Git\n";

$pathLeaks = [];
$leakCode = 0;
exec('git -C ' . escapeshellarg($root) . ' grep -i -E "[A-Za-z]:[/\\\\]Users[/\\\\]" -- . ":!scripts/ci_local.php" 2>&1', $pathLeaks, $leakCode);
if ($leakCode === 0 && $pathLeaks !== []) {
    fwrite(STDERR, "  [FAIL] Personal local path leak detected in tracked files:\n");
    foreach (array_slice($pathLeaks, 0, 10) as $line) {
        fwrite(STDERR, "    {$line}\n");
    }
    exit(1);
}
echo "  [PASS] Zero personal path leaks in tracked files\n";

$elapsed = number_format(microtime(true) - $start, 2);
echo "\n================================================================\n";
echo "   ALL LOCAL CI CHECKS PASSED (6/6) in {$elapsed}s\n";
echo "================================================================\n";
exit(0);
