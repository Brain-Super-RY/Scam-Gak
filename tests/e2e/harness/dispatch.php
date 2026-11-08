<?php

declare(strict_types=1);

namespace Tests\E2E\Harness {
    final class HeaderStore
    {
        /** @var array<string, string> */
        public static array $headers = [];
        /** @var array<int, string> */
        public static array $setCookies = [];
        public static ?string $redirectUrl = null;
        public static int $statusCode = 200;

        public static function reset(): void
        {
            self::$headers = [];
            self::$setCookies = [];
            self::$redirectUrl = null;
            self::$statusCode = 200;
        }

        public static function add(string $header, int $responseCode = 0): void
        {
            if ($responseCode > 0) {
                self::$statusCode = $responseCode;
            }
            $parts = explode(':', $header, 2);
            if (count($parts) === 2) {
                $name = trim($parts[0]);
                $val = trim($parts[1]);
                self::$headers[$name] = $val;
                if (strtolower($name) === 'set-cookie') {
                    self::$setCookies[] = $val;
                }
                if (strtolower($name) === 'location') {
                    self::$redirectUrl = $val;
                    if ($responseCode === 0) {
                        self::$statusCode = 303;
                    }
                }
            }
        }

        public static function setCode(int $code): void
        {
            if ($code > 0) {
                self::$statusCode = $code;
            }
        }
    }
}

namespace App\Core {
    function header(string $header, bool $replace = true, int $response_code = 0): void
    {
        \Tests\E2E\Harness\HeaderStore::add($header, $response_code);
    }

    function http_response_code(int $response_code = 0)
    {
        if ($response_code > 0) {
            \Tests\E2E\Harness\HeaderStore::setCode($response_code);
            return \http_response_code($response_code);
        }
        return \Tests\E2E\Harness\HeaderStore::$statusCode;
    }
}

namespace App\Controllers {
    function header(string $header, bool $replace = true, int $response_code = 0): void
    {
        \Tests\E2E\Harness\HeaderStore::add($header, $response_code);
    }

    function http_response_code(int $response_code = 0)
    {
        if ($response_code > 0) {
            \Tests\E2E\Harness\HeaderStore::setCode($response_code);
            return \http_response_code($response_code);
        }
        return \Tests\E2E\Harness\HeaderStore::$statusCode;
    }
}

namespace {
    \Tests\E2E\Harness\HeaderStore::reset();

    // Capture request definition from STDIN
    $rawInput = file_get_contents('php://stdin');
    if ($rawInput === false || $rawInput === '') {
        $rawInput = $argv[1] ?? '{}';
    }

    $req = json_decode($rawInput, true) ?: [];

    $method = strtoupper((string) ($req['method'] ?? 'GET'));
    $path = (string) ($req['path'] ?? '/');
    $postData = (array) ($req['data'] ?? []);
    $customHeaders = (array) ($req['headers'] ?? []);
    $cookies = (array) ($req['cookies'] ?? []);
    $sessionSavePath = (string) ($req['session_path'] ?? '');

    // Configure session directory if provided
    if ($sessionSavePath !== '' && is_dir($sessionSavePath)) {
        ini_set('session.save_path', $sessionSavePath);
    }

    // Prepare environment globals
    $parsedUrl = parse_url($path);
    $uriPath = $parsedUrl['path'] ?? '/';
    $queryString = $parsedUrl['query'] ?? '';

    parse_str($queryString, $queryParams);

    $_SERVER['REQUEST_METHOD'] = $method;
    $_SERVER['REQUEST_URI'] = $path;
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    $_SERVER['PHP_SELF'] = '/index.php';
    $_SERVER['DOCUMENT_ROOT'] = realpath(__DIR__ . '/../../../public');
    $_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
    $_SERVER['SERVER_NAME'] = 'localhost';
    $_SERVER['SERVER_PORT'] = '8000';
    $_SERVER['HTTP_HOST'] = 'localhost:8000';
    $_SERVER['REMOTE_ADDR'] = '127.0.0.1';

    foreach ($customHeaders as $hKey => $hVal) {
        $serverKey = 'HTTP_' . strtoupper(str_replace('-', '_', (string) $hKey));
        $_SERVER[$serverKey] = (string) $hVal;
    }

    $_GET = $queryParams;
    $_POST = ($method === 'POST') ? $postData : [];
    $_COOKIE = $cookies;
    $_REQUEST = array_merge($_GET, $_POST);

    if (isset($cookies['PHPSESSID'])) {
        session_id($cookies['PHPSESSID']);
    }

    // Default security headers matching app/bootstrap.php
    \Tests\E2E\Harness\HeaderStore::add("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; base-uri 'self'; form-action 'self'");
    \Tests\E2E\Harness\HeaderStore::add('X-Content-Type-Options: nosniff');
    \Tests\E2E\Harness\HeaderStore::add('X-Frame-Options: DENY');
    \Tests\E2E\Harness\HeaderStore::add('Referrer-Policy: same-origin');

    // Ensure session is active for stateful request tracking in CLI
    if (session_status() !== PHP_SESSION_ACTIVE) {
        ini_set('session.use_strict_mode', '0');
        $started = @session_start();
        if (!$started || session_status() === PHP_SESSION_NONE) {
            session_id(session_create_id());
            @session_start();
        }
    }

    // Start output buffering
    ob_start();

    // Shutdown handler to capture response on exit or completion
    register_shutdown_function(static function () {
        $body = (string) ob_get_clean();
        $statusCode = \Tests\E2E\Harness\HeaderStore::$statusCode;

        $headers = \Tests\E2E\Harness\HeaderStore::$headers;
        $setCookies = \Tests\E2E\Harness\HeaderStore::$setCookies;
        $redirectUrl = \Tests\E2E\Harness\HeaderStore::$redirectUrl;

        // Capture active session ID if session was started
        $sessionId = session_status() === PHP_SESSION_ACTIVE ? session_id() : null;
        $sessionData = session_status() === PHP_SESSION_ACTIVE ? ($_SESSION ?? []) : [];

        $output = [
            'status'       => $statusCode,
            'headers'      => $headers,
            'set_cookies'  => $setCookies,
            'redirect_url' => $redirectUrl,
            'session_id'   => $sessionId,
            'session'      => $sessionData,
            'body'         => $body,
        ];

        echo "---E2E_DISPATCH_BEGIN---\n";
        echo json_encode($output, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        echo "\n---E2E_DISPATCH_END---\n";
    });

    // Execute the application front controller
    require __DIR__ . '/../../../public/index.php';
}
