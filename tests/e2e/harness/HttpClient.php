<?php

declare(strict_types=1);

namespace Tests\E2E\Harness;

use App\Helpers\AdminGatekeeper;
use RuntimeException;

/**
 * Native PHP cURL / stream HTTP client for testing live servers (http://localhost:8000).
 */
final class HttpClient implements TestClientInterface
{
    private string $baseUrl;
    private SessionCookieJar $cookieJar;
    private bool $followRedirects = false;
    private ?Response $lastResponse = null;

    public function __construct(string $baseUrl = 'http://127.0.0.1:8000')
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->cookieJar = new SessionCookieJar();
    }

    public function followRedirects(bool $follow): void
    {
        $this->followRedirects = $follow;
    }

    public function cookieJar(): SessionCookieJar
    {
        return $this->cookieJar;
    }

    public function lastResponse(): ?Response
    {
        return $this->lastResponse;
    }

    public function resetSession(): void
    {
        $this->cookieJar->clear();
        $this->lastResponse = null;
    }

    public function getCsrfToken(string $path = '/'): string
    {
        $res = $this->get($path);
        $token = $res->csrfToken();
        if ($token === null) {
            throw new RuntimeException("CSRF token not found in GET {$path}");
        }
        return $token;
    }

    public function get(string $path, array $headers = []): Response
    {
        return $this->request('GET', $path, null, $headers);
    }

    public function post(string $path, array $data = [], array $headers = []): Response
    {
        return $this->request('POST', $path, $data, $headers);
    }

    /**
     * @param array<string, mixed>|null $data
     * @param array<string, string> $headers
     */
    private function request(string $method, string $path, ?array $data = null, array $headers = []): Response
    {
        $url = $this->baseUrl . '/' . ltrim($path, '/');

        if (function_exists('curl_init')) {
            return $this->requestViaCurl($method, $url, $data, $headers);
        }

        return $this->requestViaStream($method, $url, $data, $headers);
    }

    /**
     * @param array<string, mixed>|null $data
     * @param array<string, string> $headers
     */
    private function requestViaCurl(string $method, string $url, ?array $data, array $headers): Response
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, $this->followRedirects);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);

        $reqHeaders = [];
        $hasUa = false;
        $hasGateKey = false;
        foreach ($headers as $k => $v) {
            $reqHeaders[] = "{$k}: {$v}";
            if (strcasecmp($k, 'User-Agent') === 0) {
                $hasUa = true;
            }
            if (strcasecmp($k, 'X-Admin-Gate-Key') === 0) {
                $hasGateKey = true;
            }
        }
        if (!$hasUa) {
            $reqHeaders[] = 'User-Agent: ScamGak-E2E-Runner/1.0';
        }
        if (!$hasGateKey) {
            $reqHeaders[] = 'X-Admin-Gate-Key: ' . AdminGatekeeper::gateKey();
        }

        $cookieHeader = $this->cookieJar->toHeaderString();
        if ($cookieHeader !== '') {
            curl_setopt($ch, CURLOPT_COOKIE, $cookieHeader);
        }

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            $body = is_array($data) ? http_build_query($data) : (string) $data;
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
            if (!isset($headers['Content-Type'])) {
                $reqHeaders[] = 'Content-Type: application/x-www-form-urlencoded';
            }
        } else {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        }

        if ($reqHeaders) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $reqHeaders);
        }

        $raw = curl_exec($ch);
        if ($raw === false) {
            $err = curl_error($ch);
            unset($ch);
            throw new RuntimeException("cURL request failed to {$url}: {$err}");
        }

        $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $redirectUrl = (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL);
        unset($ch);

        $rawHeader = substr((string) $raw, 0, $headerSize);
        $body = substr((string) $raw, $headerSize);

        $parsedHeaders = [];
        $headerLines = explode("\r\n", $rawHeader);
        $setCookies = [];

        foreach ($headerLines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, 'HTTP/')) {
                continue;
            }
            $p = explode(':', $line, 2);
            if (count($p) === 2) {
                $hName = trim($p[0]);
                $hVal = trim($p[1]);
                $parsedHeaders[$hName] = $hVal;
                if (strtolower($hName) === 'set-cookie') {
                    $setCookies[] = $hVal;
                }
            }
        }

        $this->cookieJar->extractFromHeaders($setCookies);

        $response = new Response(
            $statusCode,
            $parsedHeaders,
            $body,
            $this->cookieJar->all(),
            $redirectUrl !== '' ? $redirectUrl : ($parsedHeaders['Location'] ?? null)
        );

        $this->lastResponse = $response;
        return $response;
    }

    /**
     * @param array<string, mixed>|null $data
     * @param array<string, string> $headers
     */
    private function requestViaStream(string $method, string $url, ?array $data, array $headers): Response
    {
        $opts = [
            'http' => [
                'method'          => $method,
                'ignore_errors'   => true,
                'follow_location' => $this->followRedirects ? 1 : 0,
                'timeout'         => 15,
            ]
        ];

        $reqHeaders = [];
        $hasUa = false;
        $hasGateKey = false;
        foreach ($headers as $k => $v) {
            $reqHeaders[] = "{$k}: {$v}";
            if (strcasecmp($k, 'User-Agent') === 0) {
                $hasUa = true;
            }
            if (strcasecmp($k, 'X-Admin-Gate-Key') === 0) {
                $hasGateKey = true;
            }
        }
        if (!$hasUa) {
            $reqHeaders[] = 'User-Agent: ScamGak-E2E-Runner/1.0';
        }
        if (!$hasGateKey) {
            $reqHeaders[] = 'X-Admin-Gate-Key: ' . AdminGatekeeper::gateKey();
        }

        $cookieHeader = $this->cookieJar->toHeaderString();
        if ($cookieHeader !== '') {
            $reqHeaders[] = "Cookie: {$cookieHeader}";
        }

        if ($method === 'POST') {
            $body = is_array($data) ? http_build_query($data) : (string) $data;
            $opts['http']['content'] = $body;
            if (!isset($headers['Content-Type'])) {
                $reqHeaders[] = 'Content-Type: application/x-www-form-urlencoded';
            }
        }

        if ($reqHeaders) {
            $opts['http']['header'] = implode("\r\n", $reqHeaders);
        }

        $context = stream_context_create($opts);
        $fp = @fopen($url, 'rb', false, $context);
        if (!$fp) {
            $err = error_get_last()['message'] ?? 'Unknown network error';
            throw new RuntimeException("Stream request failed to {$url}: {$err}");
        }

        $meta = stream_get_meta_data($fp);
        $body = (string) stream_get_contents($fp);
        fclose($fp);

        $wrapperData = $meta['wrapper_data'] ?? [];
        $statusCode = 200;
        $parsedHeaders = [];
        $setCookies = [];
        $redirectUrl = null;

        foreach ($wrapperData as $line) {
            if (preg_match('~^HTTP/\d\.\d\s+(\d+)~i', $line, $m)) {
                $statusCode = (int) $m[1];
                continue;
            }
            $p = explode(':', $line, 2);
            if (count($p) === 2) {
                $hName = trim($p[0]);
                $hVal = trim($p[1]);
                $parsedHeaders[$hName] = $hVal;
                if (strtolower($hName) === 'set-cookie') {
                    $setCookies[] = $hVal;
                }
                if (strtolower($hName) === 'location') {
                    $redirectUrl = $hVal;
                }
            }
        }

        $this->cookieJar->extractFromHeaders($setCookies);

        $response = new Response(
            $statusCode,
            $parsedHeaders,
            $body,
            $this->cookieJar->all(),
            $redirectUrl
        );

        $this->lastResponse = $response;
        return $response;
    }
}
