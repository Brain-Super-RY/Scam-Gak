<?php

declare(strict_types=1);

namespace Tests\E2E\Harness;

/**
 * Manages HTTP cookies across sequential requests for a simulated user session.
 */
final class SessionCookieJar
{
    /** @var array<string, string> */
    private array $cookies = [];

    /**
     * @return array<string, string>
     */
    public function all(): array
    {
        return $this->cookies;
    }

    public function get(string $name): ?string
    {
        return $this->cookies[$name] ?? null;
    }

    public function set(string $name, string $value): void
    {
        $this->cookies[$name] = $value;
    }

    public function remove(string $name): void
    {
        unset($this->cookies[$name]);
    }

    public function clear(): void
    {
        $this->cookies = [];
    }

    /**
     * Parses Set-Cookie headers from an array of header lines.
     *
     * @param array<int|string, string> $headerLines
     */
    public function extractFromHeaders(array $headerLines): void
    {
        foreach ($headerLines as $k => $line) {
            $str = is_string($k) && strtolower($k) === 'set-cookie' ? $line : (string) $line;
            if (stripos($str, 'set-cookie:') === 0) {
                $str = substr($str, 11);
            } elseif (!is_string($k) && stripos($str, 'set-cookie') !== 0 && !str_contains($str, '=')) {
                continue;
            }
            $parts = explode(';', $str);
            $main = trim($parts[0] ?? '');
            if ($main === '') {
                continue;
            }
            $eq = strpos($main, '=');
            if ($eq !== false) {
                $cName = trim(substr($main, 0, $eq));
                $cVal = trim(substr($main, $eq + 1));
                if ($cVal === '' || strtolower($cVal) === 'deleted') {
                    unset($this->cookies[$cName]);
                } else {
                    $this->cookies[$cName] = $cVal;
                }
            }
        }
    }

    /**
     * Returns Cookie header value for HTTP requests.
     */
    public function toHeaderString(): string
    {
        $items = [];
        foreach ($this->cookies as $name => $val) {
            $items[] = "{$name}={$val}";
        }
        return implode('; ', $items);
    }
}
