<?php

declare(strict_types=1);

namespace Tests\E2E\Harness;

interface TestClientInterface
{
    /**
     * Perform a GET request.
     *
     * @param array<string, string> $headers
     */
    public function get(string $path, array $headers = []): Response;

    /**
     * Perform a POST request.
     *
     * @param array<string, mixed> $data
     * @param array<string, string> $headers
     */
    public function post(string $path, array $data = [], array $headers = []): Response;

    /**
     * Follow redirects or return redirect response directly.
     */
    public function followRedirects(bool $follow): void;

    /**
     * Access the cookie jar.
     */
    public function cookieJar(): SessionCookieJar;

    /**
     * Get the most recent response.
     */
    public function lastResponse(): ?Response;

    /**
     * Reset session and cookies.
     */
    public function resetSession(): void;

    /**
     * Extract CSRF token from the specified path by performing a GET.
     */
    public function getCsrfToken(string $path = '/'): string;
}
