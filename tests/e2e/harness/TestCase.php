<?php

declare(strict_types=1);

namespace Tests\E2E\Harness;

use AssertionError;
use RuntimeException;

class TestSkippedException extends RuntimeException
{
}

/**
 * Base test case providing assertion library and test execution lifecycle.
 */
abstract class TestCase
{
    protected TestClientInterface $client;

    public function __construct(TestClientInterface $client)
    {
        $this->client = $client;
    }

    public function setUp(): void
    {
    }

    public function tearDown(): void
    {
    }

    public function markTestSkipped(string $reason = 'Test skipped'): never
    {
        throw new TestSkippedException($reason);
    }

    public function requireDatabase(string $reason = 'Active MariaDB database connection required'): void
    {
        if (!DatabaseManager::isConnected()) {
            $this->markTestSkipped($reason);
        }
    }

    // -------------------------------------------------------------
    // Assertion Methods
    // -------------------------------------------------------------

    public function assertStatus(int $expected, Response $response, string $message = ''): void
    {
        $actual = $response->status();
        if ($actual !== $expected) {
            $msg = $message !== '' ? "{$message}: " : '';
            $this->fail("{$msg}Expected HTTP status {$expected}, got {$actual}.\nResponse body excerpt: " . mb_substr($response->body(), 0, 300));
        }
    }

    public function assertRedirect(string $expectedPath, Response $response, string $message = ''): void
    {
        if (!$response->isRedirect()) {
            $this->fail("Expected redirect status (301, 302, 303), got {$response->status()}");
        }
        $loc = (string) $response->redirectLocation();
        if (!str_contains($loc, $expectedPath)) {
            $msg = $message !== '' ? "{$message}: " : '';
            $this->fail("{$msg}Expected redirect location to contain '{$expectedPath}', got '{$loc}'");
        }
    }

    public function assertContains(string $needle, string $haystack, string $message = ''): void
    {
        if (!str_contains($haystack, $needle)) {
            $msg = $message !== '' ? "{$message}: " : '';
            $this->fail("{$msg}Failed asserting that '{$haystack}' contains '{$needle}'.");
        }
    }

    public function assertNotContains(string $needle, string $haystack, string $message = ''): void
    {
        if (str_contains($haystack, $needle)) {
            $msg = $message !== '' ? "{$message}: " : '';
            $this->fail("{$msg}Failed asserting that string does not contain forbidden '{$needle}'.");
        }
    }

    public function assertMatches(string $pattern, string $subject, string $message = ''): void
    {
        if (preg_match($pattern, $subject) !== 1) {
            $msg = $message !== '' ? "{$message}: " : '';
            $this->fail("{$msg}Failed asserting that '{$subject}' matches pattern '{$pattern}'.");
        }
    }

    public function assertTrue(bool $condition, string $message = ''): void
    {
        if (!$condition) {
            $this->fail($message !== '' ? $message : 'Failed asserting that condition is true.');
        }
    }

    public function assertFalse(bool $condition, string $message = ''): void
    {
        if ($condition) {
            $this->fail($message !== '' ? $message : 'Failed asserting that condition is false.');
        }
    }

    public function assertEquals(mixed $expected, mixed $actual, string $message = ''): void
    {
        if ($expected !== $actual) {
            $expStr = var_export($expected, true);
            $actStr = var_export($actual, true);
            $msg = $message !== '' ? "{$message}: " : '';
            $this->fail("{$msg}Expected {$expStr}, got {$actStr}.");
        }
    }

    public function assertNotEquals(mixed $expected, mixed $actual, string $message = ''): void
    {
        if ($expected === $actual) {
            $msg = $message !== '' ? "{$message}: " : '';
            $this->fail("{$msg}Expected values to differ, both are " . var_export($expected, true));
        }
    }

    public function assertNull(mixed $actual, string $message = ''): void
    {
        if ($actual !== null) {
            $this->fail($message !== '' ? $message : 'Expected value to be null, got ' . var_export($actual, true));
        }
    }

    public function assertNotNull(mixed $actual, string $message = ''): void
    {
        if ($actual === null) {
            $this->fail($message !== '' ? $message : 'Expected value not to be null.');
        }
    }

    public function assertEmpty(mixed $actual, string $message = ''): void
    {
        if (!empty($actual)) {
            $msg = $message !== '' ? "{$message}: " : '';
            $this->fail("{$msg}Expected empty value, got " . var_export($actual, true));
        }
    }

    public function assertNotEmpty(mixed $actual, string $message = ''): void
    {
        if (empty($actual)) {
            $msg = $message !== '' ? "{$message}: " : '';
            $this->fail("{$msg}Expected non-empty value, got empty.");
        }
    }

    public function assertGreaterThanOrEqual(int|float $expected, int|float $actual, string $message = ''): void
    {
        if ($actual < $expected) {
            $msg = $message !== '' ? "{$message}: " : '';
            $this->fail("{$msg}Expected value {$actual} to be >= {$expected}.");
        }
    }

    public function assertLessThanOrEqual(int|float $expected, int|float $actual, string $message = ''): void
    {
        if ($actual > $expected) {
            $msg = $message !== '' ? "{$message}: " : '';
            $this->fail("{$msg}Expected value {$actual} to be <= {$expected}.");
        }
    }

    public function assertHasText(string $text, Response $response, string $message = ''): void
    {
        if (!$response->hasText($text)) {
            $msg = $message !== '' ? "{$message}: " : '';
            $this->fail("{$msg}Response body does not contain expected text: '{$text}'.\nExcerpt: " . mb_substr($response->body(), 0, 400));
        }
    }

    public function assertHasNotText(string $text, Response $response, string $message = ''): void
    {
        if ($response->hasText($text)) {
            $msg = $message !== '' ? "{$message}: " : '';
            $this->fail("{$msg}Response body unexpectedly contains forbidden text: '{$text}'.");
        }
    }

    public function assertCspHeader(Response $response, string $message = ''): void
    {
        $csp = $response->cspHeader();
        if ($csp === null || !str_contains($csp, "default-src 'self'")) {
            $this->fail("Expected Content-Security-Policy header containing \"default-src 'self'\", got: " . var_export($csp, true));
        }
    }

    public function assertNoInlineStylesOrScripts(Response $response, string $message = ''): void
    {
        if ($response->hasInlineStyles()) {
            $this->fail("Response contains prohibited inline style attributes (style=).");
        }
        if ($response->hasInlineScripts()) {
            $this->fail("Response contains prohibited inline <script> blocks.");
        }
    }

    /**
     * Enforces PRD Section 8 & agent.md invariant:
     * The word "Aman" is strictly forbidden as a risk level label or certainty claim.
     */
    public function assertInvariantNoAman(Response $response, string $message = ''): void
    {
        $body = $response->body();
        // Check for "Aman" used as badge, status, or standalone assurance
        if (preg_match('~<[^>]*class="[^"]*(badge|risk|level)[^"]*"[^>]*>\s*Aman\s*<~i', $body) === 1
            || preg_match('~Tingkat risiko:\s*Aman~i', $body) === 1
            || preg_match('~>Pesan ini aman<~i', $body) === 1) {
            $this->fail("PRD Invariant Violation: Found prohibited word 'Aman' in risk presentation.");
        }
    }

    protected function fail(string $message): never
    {
        throw new AssertionError($message);
    }
}
