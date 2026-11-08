<?php

declare(strict_types=1);

namespace Tests\E2E\Harness;

use RuntimeException;

/**
 * Direct in-process/sub-process engine client for isolated E2E testing without external network sockets.
 */
final class DirectClient implements TestClientInterface
{
    private SessionCookieJar $cookieJar;
    private bool $followRedirects = false;
    private ?Response $lastResponse = null;
    private string $sessionPath;
    private string $phpBinary;

    public function __construct(?string $phpBinary = null)
    {
        $this->cookieJar = new SessionCookieJar();
        $this->phpBinary = $phpBinary ?? (defined('PHP_BINARY') && PHP_BINARY ? PHP_BINARY : 'C:\\xampp\\php\\php.exe');
        $this->sessionPath = sys_get_temp_dir() . '/scamgak_e2e_sessions_' . bin2hex(random_bytes(4));
        if (!is_dir($this->sessionPath)) {
            @mkdir($this->sessionPath, 0777, true);
        }
    }

    public function __destruct()
    {
        // Clean up session directory
        if (is_dir($this->sessionPath)) {
            $files = glob($this->sessionPath . '/*');
            if ($files) {
                foreach ($files as $f) {
                    @unlink($f);
                }
            }
            @rmdir($this->sessionPath);
        }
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
        $payload = [
            'method'       => $method,
            'path'         => $path,
            'data'         => $data ?? [],
            'headers'      => $headers,
            'cookies'      => $this->cookieJar->all(),
            'session_path' => $this->sessionPath,
        ];

        $jsonPayload = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $dispatchScript = __DIR__ . '/dispatch.php';

        $descriptors = [
            0 => ['pipe', 'r'], // stdin
            1 => ['pipe', 'w'], // stdout
            2 => ['pipe', 'w'], // stderr
        ];

        $cmd = escapeshellarg($this->phpBinary) . ' ' . escapeshellarg($dispatchScript);
        $process = proc_open($cmd, $descriptors, $pipes, dirname(__DIR__, 2));

        if (!is_resource($process)) {
            throw new RuntimeException("Failed to spawn PHP dispatch process: {$cmd}");
        }

        fwrite($pipes[0], (string) $jsonPayload);
        fclose($pipes[0]);

        $stdout = (string) stream_get_contents($pipes[1]);
        fclose($pipes[1]);

        $stderr = (string) stream_get_contents($pipes[2]);
        fclose($pipes[2]);

        $exitCode = proc_close($process);

        $startTag = "---E2E_DISPATCH_BEGIN---\n";
        $endTag = "\n---E2E_DISPATCH_END---";
        $startPos = strpos($stdout, $startTag);
        $endPos = strrpos($stdout, $endTag);

        if ($startPos === false || $endPos === false) {
            throw new RuntimeException(
                "DirectClient dispatch returned invalid envelope (exit code {$exitCode}):\nSTDOUT: {$stdout}\nSTDERR: {$stderr}"
            );
        }

        $jsonStr = substr($stdout, $startPos + strlen($startTag), $endPos - ($startPos + strlen($startTag)));
        $resData = json_decode($jsonStr, true);

        if (!is_array($resData)) {
            throw new RuntimeException("DirectClient JSON decode error: " . json_last_error_msg() . "\nPayload: {$jsonStr}");
        }

        // Update cookie jar
        if (!empty($resData['set_cookies']) && is_array($resData['set_cookies'])) {
            $this->cookieJar->extractFromHeaders($resData['set_cookies']);
        }
        if (!empty($resData['session_id'])) {
            $this->cookieJar->set('PHPSESSID', (string) $resData['session_id']);
        }

        $response = new Response(
            (int) ($resData['status'] ?? 200),
            (array) ($resData['headers'] ?? []),
            (string) ($resData['body'] ?? ''),
            $this->cookieJar->all(),
            $resData['redirect_url'] ?? null
        );

        $this->lastResponse = $response;

        // Auto-follow redirect if requested
        if ($this->followRedirects && $response->isRedirect() && $response->redirectLocation()) {
            return $this->get((string) $response->redirectLocation());
        }

        return $response;
    }
}
