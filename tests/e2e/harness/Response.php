<?php

declare(strict_types=1);

namespace Tests\E2E\Harness;

/**
 * Encapsulates an HTTP response for assertion in E2E tests.
 */
final class Response
{
    private int $statusCode;
    /** @var array<string, string> */
    private array $headers;
    private string $body;
    /** @var array<string, string> */
    private array $cookies;
    private ?string $redirectUrl;

    /**
     * @param array<string, string> $headers
     * @param array<string, string> $cookies
     */
    public function __construct(int $statusCode, array $headers, string $body, array $cookies = [], ?string $redirectUrl = null)
    {
        $this->statusCode = $statusCode;
        $this->headers = [];
        foreach ($headers as $k => $v) {
            $this->headers[strtolower(trim((string) $k))] = trim((string) $v);
        }
        $this->body = $body;
        $this->cookies = $cookies;
        $this->redirectUrl = $redirectUrl ?? ($this->headers['location'] ?? null);
    }

    public function status(): int
    {
        return $this->statusCode;
    }

    public function body(): string
    {
        return $this->body;
    }

    /**
     * @return array<string, string>
     */
    public function headers(): array
    {
        return $this->headers;
    }

    public function header(string $name): ?string
    {
        return $this->headers[strtolower(trim($name))] ?? null;
    }

    public function isRedirect(): bool
    {
        return in_array($this->statusCode, [301, 302, 303, 307, 308], true);
    }

    public function redirectLocation(): ?string
    {
        return $this->redirectUrl;
    }

    /**
     * @return array<string, string>
     */
    public function cookies(): array
    {
        return $this->cookies;
    }

    public function cookie(string $name): ?string
    {
        return $this->cookies[$name] ?? null;
    }

    public function hasText(string $text): bool
    {
        return stripos($this->body, $text) !== false;
    }

    public function hasNotText(string $text): bool
    {
        return stripos($this->body, $text) === false;
    }

    public function matchesRegex(string $pattern): bool
    {
        return preg_match($pattern, $this->body) === 1;
    }

    /**
     * Extracts CSRF token from HTML body if present.
     */
    public function csrfToken(): ?string
    {
        if (preg_match('~name="_csrf"\s+value="([a-f0-9]{32,64})"~i', $this->body, $matches) === 1) {
            return $matches[1];
        }
        if (preg_match('~value="([a-f0-9]{32,64})"\s+name="_csrf"~i', $this->body, $matches) === 1) {
            return $matches[1];
        }
        return null;
    }

    public function cspHeader(): ?string
    {
        return $this->header('content-security-policy');
    }

    /**
     * Checks if HTML contains inline style attributes.
     */
    public function hasInlineStyles(): bool
    {
        return preg_match('~\s+style\s*=\s*["\']~i', $this->body) === 1;
    }

    /**
     * Checks if HTML contains inline <script> blocks (excluding external <script src="...">).
     */
    public function hasInlineScripts(): bool
    {
        // Finds <script> tags that don't have src= attribute and contain executable script
        return preg_match('~<script(?![^>]*\bsrc\s*=)[^>]*>(?!\s*<\/script>)(.*?)<\/script>~is', $this->body) === 1;
    }
}
