<?php

declare(strict_types=1);

/**
 * Scam Gak? — Native PHP End-to-End Test Suite Runner.
 *
 * Usage:
 *   php tests/e2e/runner.php                   # Run all tiers (auto mode)
 *   php tests/e2e/runner.php --tier=1          # Run Tier 1 only
 *   php tests/e2e/runner.php --tier=1,2        # Run Tiers 1 and 2
 *   php tests/e2e/runner.php --mode=http       # Force HTTP client against live server
 *   php tests/e2e/runner.php --mode=direct     # Force Direct Engine simulation
 *   php tests/e2e/runner.php --filter=fr01     # Run tests matching regex
 *   php tests/e2e/runner.php -v                # Verbose diagnostics
 */

require __DIR__ . '/../../app/bootstrap.php';

// E2E Test Suite Autoloader
spl_autoload_register(static function (string $class): void {
    $prefix = 'Tests\\E2E\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $parts = explode('\\', $relative);
    $file = array_pop($parts);
    $subDir = strtolower(implode('/', $parts));
    $dir = $subDir !== '' ? '/' . $subDir : '';

    $path = __DIR__ . $dir . '/' . $file . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

use Tests\E2E\Harness\TestRunner;
use Tests\E2E\Suites\Tier1FeatureCoverageTest;
use Tests\E2E\Suites\Tier2BoundaryCornerCaseTest;
use Tests\E2E\Suites\Tier3CrossFeatureCombinationsTest;
use Tests\E2E\Suites\Tier4RealWorldScenariosTest;

$runner = new TestRunner($argv);

// Register 4 Tiers
$runner->registerSuite(Tier1FeatureCoverageTest::class);
$runner->registerSuite(Tier2BoundaryCornerCaseTest::class);
$runner->registerSuite(Tier3CrossFeatureCombinationsTest::class);
$runner->registerSuite(Tier4RealWorldScenariosTest::class);

$exitCode = $runner->run();
exit($exitCode);
