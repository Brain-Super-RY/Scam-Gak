<?php

declare(strict_types=1);

namespace Tests\E2E\Harness;

use ReflectionClass;
use ReflectionMethod;
use Throwable;

/**
 * Master test runner coordinator for E2E test suites.
 */
final class TestRunner
{
    /** @var array<int, class-string<TestCase>> */
    private array $suiteClasses = [];

    /** @var array<string, mixed> */
    private array $options = [];

    private TestClientInterface $client;

    /**
     * @param array<int, string> $argv
     */
    public function __construct(array $argv = [])
    {
        $this->parseOptions($argv);
        $this->initializeClient();
    }

    /**
     * @param class-string<TestCase> $suiteClass
     */
    public function registerSuite(string $suiteClass): void
    {
        $this->suiteClasses[] = $suiteClass;
    }

    public function run(): int
    {
        $startTime = microtime(true);
        $startMem = memory_get_usage();

        $this->printHeader();

        DatabaseManager::ensureFixtures();

        $totalTests = 0;
        $passed = 0;
        $failed = 0;
        $skipped = 0;
        /** @var array<int, array{suite: string, method: string, error: string, trace: string}> $failures */
        $failures = [];
        /** @var array<int, array{suite: string, method: string, reason: string}> $skips */
        $skips = [];

        foreach ($this->suiteClasses as $suiteClass) {
            $ref = new ReflectionClass($suiteClass);
            $suiteName = $ref->getShortName();

            // Check Tier filter
            if (!empty($this->options['tier'])) {
                $tierNum = $this->extractTierNumber($suiteName);
                if ($tierNum !== null && !in_array($tierNum, $this->options['tier'], true)) {
                    continue;
                }
            }

            $methods = $ref->getMethods(ReflectionMethod::IS_PUBLIC);
            $testMethods = array_filter($methods, static fn (ReflectionMethod $m) => str_starts_with($m->getName(), 'test_'));

            if (empty($testMethods)) {
                continue;
            }

            DatabaseManager::clearLoginAttempts();

            echo "\n\033[1;36m▶ Suite: {$suiteName}\033[0m\n";

            /** @var TestCase $suiteInstance */
            $suiteInstance = new $suiteClass($this->client);

            foreach ($testMethods as $method) {
                $methodName = $method->getName();

                // Check filter option
                if (!empty($this->options['filter'])) {
                    if (!preg_match($this->options['filter'], $methodName)) {
                        continue;
                    }
                }

                $totalTests++;
                $testLabel = str_replace('_', ' ', substr($methodName, 5));

                try {
                    $this->client->resetSession();
                    $suiteInstance->setUp();
                    $suiteInstance->$methodName();
                    $suiteInstance->tearDown();

                    $passed++;
                    echo "  \033[32m✔ PASS\033[0m  {$methodName}\n";
                } catch (TestSkippedException $e) {
                    $skipped++;
                    $reason = $e->getMessage() ?: 'Test skipped';
                    echo "  \033[33m⚡ SKIP\033[0m  {$methodName} ({$reason})\n";
                    $skips[] = [
                        'suite'  => $suiteName,
                        'method' => $methodName,
                        'reason' => $reason,
                    ];
                } catch (Throwable $e) {
                    $failed++;
                    echo "  \033[31m✘ FAIL\033[0m  {$methodName}\n";
                    if ($this->options['verbose']) {
                        echo "         \033[33mError: {$e->getMessage()}\033[0m\n";
                    }
                    $failures[] = [
                        'suite'  => $suiteName,
                        'method' => $methodName,
                        'error'  => $e->getMessage(),
                        'trace'  => $e->getTraceAsString(),
                    ];
                }
            }
        }

        DatabaseManager::cleanupTestData();

        $duration = microtime(true) - $startTime;
        $peakMem = (memory_get_peak_usage() - $startMem) / (1024 * 1024);

        $this->printSummary($totalTests, $passed, $failed, $skipped, $duration, $peakMem, $failures, $skips);

        if (!empty($this->options['requireDb']) && ($skipped > 0 || !DatabaseManager::isConnected())) {
            return 1;
        }

        return $failed === 0 ? 0 : 1;
    }

    /**
     * @param array<int, string> $argv
     */
    private function parseOptions(array $argv): void
    {
        $this->options = [
            'mode'    => 'auto',
            'url'     => 'http://127.0.0.1:8000',
            'tier'    => [],
            'filter'  => null,
            'verbose' => false,
        ];

        foreach (array_slice($argv, 1) as $arg) {
            if ($arg === '-v' || $arg === '--verbose') {
                $this->options['verbose'] = true;
            } elseif ($arg === '--require-db') {
                $this->options['requireDb'] = true;
            } elseif (str_starts_with($arg, '--mode=')) {
                $this->options['mode'] = substr($arg, 7);
            } elseif (str_starts_with($arg, '--url=')) {
                $this->options['url'] = substr($arg, 6);
            } elseif (str_starts_with($arg, '--filter=')) {
                $pattern = substr($arg, 9);
                if (!str_starts_with($pattern, '~') && !str_starts_with($pattern, '/')) {
                    $pattern = '~' . preg_quote($pattern, '~') . '~i';
                }
                $this->options['filter'] = $pattern;
            } elseif (str_starts_with($arg, '--tier=')) {
                $val = substr($arg, 7);
                $tiers = explode(',', $val);
                $this->options['tier'] = array_map('intval', $tiers);
            }
        }
    }

    private function initializeClient(): void
    {
        $mode = strtolower((string) $this->options['mode']);

        if ($mode === 'http') {
            $this->client = new HttpClient($this->options['url']);
            return;
        }

        if ($mode === 'direct') {
            $this->client = new DirectClient();
            return;
        }

        // Auto mode: probe HTTP server first
        if ($this->probeHttpServer($this->options['url'])) {
            $this->client = new HttpClient($this->options['url']);
            $this->options['mode'] = 'http (detected live server)';
        } else {
            $this->client = new DirectClient();
            $this->options['mode'] = 'direct (isolated engine dispatch)';
        }
    }

    private function probeHttpServer(string $url): bool
    {
        if (!function_exists('curl_init')) {
            return false;
        }
        $ch = @curl_init($url . '/');
        if (!$ch) {
            return false;
        }
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT_MS, 500);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT_MS, 500);
        curl_setopt($ch, CURLOPT_NOBODY, true);
        $res = @curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        unset($ch);
        return $res !== false && $code >= 200 && $code < 500;
    }

    private function extractTierNumber(string $suiteName): ?int
    {
        if (preg_match('~Tier(\d)~i', $suiteName, $m) === 1) {
            return (int) $m[1];
        }
        return null;
    }

    private function printHeader(): void
    {
        echo "====================================================================\n";
        echo "  Scam Gak? — Native PHP End-to-End Test Suite Runner\n";
        echo "====================================================================\n";
        echo "  Mode        : {$this->options['mode']}\n";
        echo "  Database    : " . (DatabaseManager::isConnected() ? 'Connected (MariaDB)' : 'Offline (Simulated/Fallback)') . "\n";
        echo "  PHP Binary  : " . PHP_BINARY . " (" . PHP_VERSION . ")\n";
        if (!empty($this->options['tier'])) {
            echo "  Active Tiers: " . implode(', ', $this->options['tier']) . "\n";
        }
        if (!empty($this->options['filter'])) {
            echo "  Filter      : {$this->options['filter']}\n";
        }
        echo "--------------------------------------------------------------------\n";
    }

    /**
     * @param array<int, array{suite: string, method: string, error: string, trace: string}> $failures
     * @param array<int, array{suite: string, method: string, reason: string}> $skips
     */
    private function printSummary(
        int $total,
        int $passed,
        int $failed,
        int $skipped,
        float $duration,
        float $memoryMb,
        array $failures,
        array $skips = []
    ): void {
        echo "\n====================================================================\n";
        echo "  TEST SUMMARY\n";
        echo "====================================================================\n";

        if ($failed === 0 && $skipped === 0) {
            echo "  \033[1;32mALL TESTS PASSED! (100% Success Rate, 0 Skipped)\033[0m\n\n";
        } elseif ($failed === 0 && $skipped > 0) {
            echo "  \033[1;33mTEST SUITE COMPLETED WITH {$skipped} SKIPPED TESTS ({$passed} passed, 0 failed)\033[0m\n\n";
            echo "  Skipped Tests Detail:\n";
            foreach ($skips as $i => $s) {
                $num = $i + 1;
                echo "    {$num}) {$s['suite']}::{$s['method']} — {$s['reason']}\n";
            }
            echo "\n";
        } else {
            echo "  \033[1;31mTEST FAILURES DETECTED! ({$failed} failed, {$skipped} skipped)\033[0m\n\n";
            echo "  Failures Detail:\n";
            foreach ($failures as $i => $f) {
                $num = $i + 1;
                echo "    {$num}) {$f['suite']}::{$f['method']}\n";
                echo "       \033[31m{$f['error']}\033[0m\n";
            }
            echo "\n";
        }

        printf("  Total Tests : %d\n", $total);
        printf("  Passed      : \033[32m%d\033[0m\n", $passed);
        printf("  Failed      : \033[%sm%d\033[0m\n", $failed > 0 ? '31' : '32', $failed);
        printf("  Skipped     : \033[%sm%d\033[0m\n", $skipped > 0 ? '33' : '32', $skipped);
        printf("  Duration    : %.3f seconds\n", $duration);
        printf("  Memory Peak : %.2f MB\n", $memoryMb);
        echo "====================================================================\n";
    }
}
