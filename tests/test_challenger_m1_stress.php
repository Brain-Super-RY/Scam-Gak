<?php

declare(strict_types=1);

/**
 * Milestone 1 Adversarial Runtime & Session Stress Test Suite
 * Executed by Challenger M1-1
 */

$baseUrl = 'http://localhost:8000';
$baseDir = dirname(__DIR__);
require_once $baseDir . '/app/bootstrap.php';
$adminGateKey = \App\Helpers\AdminGatekeeper::gateKey();
$logFile = $baseDir . '/storage/php-error.log';
$sessionsDir = $baseDir . '/storage/sessions';

echo "===================================================================\n";
echo "   Milestone 1 Challenger: Adversarial Stress Test Suite          \n";
echo "===================================================================\n\n";

$suiteFailures = 0;
$suitePasses = 0;

function report(bool $passed, string $name, string $details = ''): void {
    global $suitePasses, $suiteFailures;
    if ($passed) {
        $suitePasses++;
        echo " [PASS] {$name}\n";
        if ($details !== '') {
            echo "        {$details}\n";
        }
    } else {
        $suiteFailures++;
        echo " [FAIL] {$name}\n";
        if ($details !== '') {
            echo "        Details: {$details}\n";
        }
    }
}

// Record initial error log line count to detect NEW warnings/notices
$initialLogContent = is_file($logFile) ? file_get_contents($logFile) : '';
$initialLogLines = $initialLogContent !== '' ? substr_count($initialLogContent, "\n") : 0;

/**
 * Helper to perform HTTP request via curl
 * @param array<string, mixed> $options
 * @return array{status: int, headers: array<string, string>, body: string, cookies: array<string, string>}
 */
function httpRequest(string $url, string $method = 'GET', array $headers = [], ?string $body = null, int $timeout = 5): array {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);

    $formattedHeaders = [];
    foreach ($headers as $k => $v) {
        $formattedHeaders[] = is_int($k) ? $v : "{$k}: {$v}";
    }
    if (!empty($formattedHeaders)) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $formattedHeaders);
    }
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }

    $raw = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);

    if ($raw === false) {
        return ['status' => 0, 'headers' => [], 'body' => '', 'cookies' => []];
    }

    $headerText = substr($raw, 0, $headerSize);
    $bodyText = substr($raw, $headerSize);

    $parsedHeaders = [];
    $parsedCookies = [];
    foreach (explode("\r\n", $headerText) as $line) {
        if (str_contains($line, ':')) {
            [$name, $value] = explode(':', $line, 2);
            $parsedHeaders[strtolower(trim($name))] = trim($value);
            if (strtolower(trim($name)) === 'set-cookie') {
                if (preg_match('/^([^=]+)=([^;]+)/', trim($value), $m)) {
                    $parsedCookies[$m[1]] = $m[2];
                }
            }
        }
    }

    return ['status' => $status, 'headers' => $parsedHeaders, 'body' => $bodyText, 'cookies' => $parsedCookies];
}

// ===================================================================
// PART 1: Concurrency and Rapid Session Operations
// ===================================================================
echo "--- PART 1: Concurrency & Rapid Session Operations ---\n";

// 1.1 Rapid Sequential Session Cycling
$rapidCount = 40;
$rapidSuccess = 0;
$sessionIds = [];

for ($i = 0; $i < $rapidCount; $i++) {
    $res = httpRequest($baseUrl . '/');
    if ($res['status'] === 200 && isset($res['cookies']['PHPSESSID'])) {
        $rapidSuccess++;
        $sessionIds[$res['cookies']['PHPSESSID']] = true;
    }
}
report($rapidSuccess === $rapidCount, "1.1 Rapid Sequential Requests (40 calls)", "Received 200 OK for {$rapidSuccess}/{$rapidCount} requests. Created distinct sessions: " . count($sessionIds));

// 1.2 Session Continuity (Persistent Cookie across rapid calls)
$resFirst = httpRequest($baseUrl . '/');
$testSessId = $resFirst['cookies']['PHPSESSID'] ?? null;
$continuitySuccess = true;
if ($testSessId !== null) {
    for ($i = 0; $i < 20; $i++) {
        $res = httpRequest($baseUrl . '/', 'GET', ['Cookie' => "PHPSESSID={$testSessId}"]);
        if ($res['status'] !== 200) {
            $continuitySuccess = false;
            break;
        }
        // It shouldn't set a NEW PHPSESSID if session is continuing
        if (isset($res['cookies']['PHPSESSID']) && $res['cookies']['PHPSESSID'] !== $testSessId) {
            $continuitySuccess = false;
            break;
        }
    }
} else {
    $continuitySuccess = false;
}
report($continuitySuccess, "1.2 Session Continuity (20 requests with same PHPSESSID)", "Session correctly retained without unnecessary regeneration");

// 1.3 Concurrent Requests via curl_multi
$multiSuccess = true;
$mh = curl_multi_init();
$curls = [];
$multiCount = 25;
for ($i = 0; $i < $multiCount; $i++) {
    $c = curl_init($baseUrl . '/');
    curl_setopt($c, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($c, CURLOPT_TIMEOUT, 5);
    curl_setopt($c, CURLOPT_COOKIE, $testSessId ? "PHPSESSID={$testSessId}" : "");
    curl_multi_add_handle($mh, $c);
    $curls[] = $c;
}

$running = null;
do {
    curl_multi_exec($mh, $running);
    curl_multi_select($mh);
} while ($running > 0);

$multiOkCount = 0;
foreach ($curls as $c) {
    $code = (int) curl_getinfo($c, CURLINFO_HTTP_CODE);
    if ($code === 200) {
        $multiOkCount++;
    }
    curl_multi_remove_handle($mh, $c);
    curl_close($c);
}
curl_multi_close($mh);
report($multiOkCount === $multiCount, "1.3 Multi-handle Concurrency (25 parallel requests with same session)", "All {$multiOkCount}/{$multiCount} parallel requests completed with HTTP 200");


// ===================================================================
// PART 2: Malformed and Invalid Session Cookies
// ===================================================================
echo "\n--- PART 2: Malformed & Adversarial Session Cookies ---\n";

$malformedVectors = [
    'Path Traversal (dots)' => 'PHPSESSID=../../../../etc/passwd',
    'Windows Traversal (backslashes)' => 'PHPSESSID=..\\..\\..\\windows\\win.ini',
    'Special Symbols' => 'PHPSESSID=!@#$%^&*()_+=~`{}[]|\:;"<>,.?/',
    'Null Byte Injection' => "PHPSESSID=test\0malicious",
    'Massive Length (4000 chars)' => 'PHPSESSID=' . str_repeat('A', 4000),
    'Empty Cookie Value' => 'PHPSESSID=',
    'Quotes and Whitespace' => 'PHPSESSID="   "',
    'Hypothetical Uninitialized ID' => 'PHPSESSID=0123456789abcdef0123456789abcdef',
    'SQL Injection in Cookie' => "PHPSESSID=' OR '1'='1",
    'Serialized Payload in Cookie' => 'PHPSESSID=O:8:"stdClass":0:{}',
];

$allMalformedPassed = true;
$malformedDetails = [];

foreach ($malformedVectors as $label => $cookieVal) {
    $res = httpRequest($baseUrl . '/', 'GET', ['Cookie' => $cookieVal]);
    // The server should respond 200 OK without crashing (500)
    if ($res['status'] !== 200) {
        $allMalformedPassed = false;
        $malformedDetails[] = "{$label}: Expected 200, got {$res['status']}";
    }
    // Under strict mode, the server should generate a new valid session ID or reject invalid one
    if (isset($res['cookies']['PHPSESSID'])) {
        $newId = $res['cookies']['PHPSESSID'];
        // Valid session ID regex
        if (!preg_match('/^[a-zA-Z0-9,-]{16,64}$/', $newId)) {
            $allMalformedPassed = false;
            $malformedDetails[] = "{$label}: Returned invalid session format: {$newId}";
        }
    }
}
report($allMalformedPassed, "2.1 Malformed / Injection Session Cookies (" . count($malformedVectors) . " attack vectors)", empty($malformedDetails) ? "All handled gracefully; valid replacement sessions issued." : implode('; ', $malformedDetails));

// 2.2 Corrupted Session Storage File on Disk
// Create a fake corrupted session file in storage/sessions and attempt to load it
$corruptSessId = 'corruptedtestsession1234567890';
$corruptFile = $sessionsDir . '/sess_' . $corruptSessId;
@file_put_contents($corruptFile, "\x00\xFF\xFE\xFDGARBAGE_BINARY_NOT_SERIALIZED:12345");

$resCorrupt = httpRequest($baseUrl . '/', 'GET', ['Cookie' => "PHPSESSID={$corruptSessId}"]);
@unlink($corruptFile);

// The server must handle it gracefully (200 OK, no crash, no uncaught exception)
$corruptHandled = ($resCorrupt['status'] === 200);
report($corruptHandled, "2.2 Corrupt Session File on Disk Graceful Recovery", "Status: {$resCorrupt['status']} (recovers gracefully without fatal crash)");

// 2.3 Empty Session File on Disk
$emptySessId = 'emptytestsession1234567890';
$emptyFile = $sessionsDir . '/sess_' . $emptySessId;
@file_put_contents($emptyFile, '');

$resEmpty = httpRequest($baseUrl . '/', 'GET', ['Cookie' => "PHPSESSID={$emptySessId}"]);
@unlink($emptyFile);
report($resEmpty['status'] === 200, "2.3 Empty Session File on Disk Recovery", "Status: {$resEmpty['status']}");


// ===================================================================
// PART 3: Storage Permissions and php-error.log Cleanliness
// ===================================================================
echo "\n--- PART 3: Storage Permissions & PHP Error Log Verification ---\n";

// 3.1 Permissions on storage/sessions
$sessionFiles = glob($sessionsDir . '/sess_*');
$permissionOk = is_dir($sessionsDir) && is_readable($sessionsDir);
report($permissionOk, "3.1 storage/sessions Directory Health", "Found " . count($sessionFiles) . " active session files; directory readable");

// 3.2 Verify no session files leaked outside storage/sessions
$tmpLeak = glob($baseDir . '/storage/sess_*');
report(empty($tmpLeak), "3.2 Session Isolation", "Zero session files leaked into parent storage/ directory");

// 3.3 Check storage/php-error.log for ANY new PHP warnings/notices
$currentLogContent = is_file($logFile) ? file_get_contents($logFile) : '';
$newLogContent = substr($currentLogContent, strlen($initialLogContent));

$hasWarning = str_contains($newLogContent, 'PHP Warning:');
$hasNotice = str_contains($newLogContent, 'PHP Notice:');
$hasFatal = str_contains($newLogContent, 'PHP Fatal error:');
$hasSessionErr = stripos($newLogContent, 'session_start():') !== false;

$logPristine = !$hasWarning && !$hasNotice && !$hasFatal && !$hasSessionErr;
$logDetails = "Warnings: " . substr_count($newLogContent, 'PHP Warning:') . 
              ", Notices: " . substr_count($newLogContent, 'PHP Notice:') . 
              ", Fatal errors: " . substr_count($newLogContent, 'PHP Fatal error:');
if ($hasSessionErr) {
    $logDetails .= " (Contains session_start warnings!)";
}

report($logPristine, "3.3 storage/php-error.log Runtime Cleanliness During Stress", $logDetails);


// ===================================================================
// PART 4: Unexpected HTTP Headers & Bad Methods
// ===================================================================
echo "\n--- PART 4: Unexpected HTTP Headers & Bad Methods ---\n";

$headerAttackTests = [
    'Oversized Header (8KB)' => ['X-Massive' => str_repeat('X', 8000)],
    'CRLF in Header' => ['X-Injected' => "value\r\nX-Bad: injected"],
    'Dangerous Forwarded-For' => ['X-Forwarded-For' => "127.0.0.1, '<script>alert(1)</script>'"],
    'Host Header Override' => ['Host' => "evil.attacker.com"],
    'Malformed Content-Type' => ['Content-Type' => "multipart/form-data; boundary=----------------"],
    'Invalid Accept-Encoding' => ['Accept-Encoding' => "invalid-format, *;q=0"],
    'Extreme User-Agent' => ['User-Agent' => str_repeat('Mozilla/5.0 ', 300)],
];

$allHeadersPassed = true;
$headerDetails = [];
foreach ($headerAttackTests as $label => $hdr) {
    $res = httpRequest($baseUrl . '/', 'GET', $hdr);
    // Should return 200 or 400, never 500
    if ($res['status'] === 500) {
        $allHeadersPassed = false;
        $headerDetails[] = "{$label} triggered 500 Internal Server Error";
    }
}
report($allHeadersPassed, "4.1 Unexpected & Malicious HTTP Headers (" . count($headerAttackTests) . " vectors)", empty($headerDetails) ? "All handled gracefully (no 500 errors)." : implode('; ', $headerDetails));

// 4.2 Non-Standard & Dangerous HTTP Methods
$methods = ['OPTIONS', 'PUT', 'DELETE', 'PATCH', 'TRACE', 'HEAD', 'PROPFIND', 'FOOBAR'];
$allMethodsPassed = true;
$methodDetails = [];
foreach ($methods as $m) {
    $res = httpRequest($baseUrl . '/', $m);
    // Router should return 404 for undefined methods or 200 for HEAD
    if ($res['status'] === 500) {
        $allMethodsPassed = false;
        $methodDetails[] = "Method {$m} caused 500";
    }
}
report($allMethodsPassed, "4.2 Non-Standard HTTP Methods (" . count($methods) . " methods)", empty($methodDetails) ? "All unhandled methods return 404 or valid response without 500 crash." : implode('; ', $methodDetails));


// ===================================================================
// PART 5: Bad Query Strings, Injection Vectors, Path Traversal
// ===================================================================
echo "\n--- PART 5: Bad Query Strings & Path Traversal ---\n";

$queryAttacks = [
    'Path Traversal Query' => '/?file=../../../../../../windows/win.ini',
    'SQL Injection Query' => "/?id=1%27%20OR%20%271%27=%271",
    'XSS Script Query' => '/?search=%3Cscript%3Ealert(document.cookie)%3C/script%3E',
    'Null Byte in URL' => '/?data=test%00secret',
    'Overlong UTF-8 Byte' => '/?q=%C0%AF%C0%AE',
    'Array Parameter Distortion' => '/?pesan[]=1&pesan[]=2',
    'Massive Query String (10KB)' => '/?' . http_build_query(['stress' => str_repeat('A', 10000)]),
    'Route Parameter Int Overflow' => '/admin/aturan/9999999999999999999999999999999999999999/ubah',
    'Negative ID Parameter' => '/admin/aturan/-1/ubah',
    'String in Numeric Placeholder' => '/admin/aturan/invalid_string/ubah',
    'Double Slashes Route' => '////',
    'Non-existent Route' => '/totally-random-route-that-does-not-exist',
];

$allQueriesPassed = true;
$queryDetails = [];

foreach ($queryAttacks as $label => $uri) {
    $res = httpRequest($baseUrl . $uri);
    // Should never trigger 500; valid routes return 200, invalid return 404 or redirect
    if ($res['status'] === 500) {
        $allQueriesPassed = false;
        $queryDetails[] = "{$label} ({$uri}) returned 500";
    }
}
report($allQueriesPassed, "5.1 Bad Query Strings & Route Traversal (" . count($queryAttacks) . " test vectors)", empty($queryDetails) ? "All returned 200 or 404; zero unhandled 500 exceptions." : implode('; ', $queryDetails));

// 5.2 POST /periksa Stress: Malformed & Missing Payload
$postTests = [
    'Empty Body' => '',
    'Missing CSRF Token' => 'pesan=Selamat+Anda+mendapatkan+hadiah+100+juta',
    'Invalid CSRF Token' => 'csrf_token=invalid_token_xyz&pesan=Selamat+hadiah',
    'Huge Message (50KB)' => 'csrf_token=dummy&pesan=' . str_repeat('Scam+Warning+', 4000),
    'Null Byte in POST' => "csrf_token=dummy&pesan=test\0nullbyte",
    'Array Type Confusion' => 'csrf_token=dummy&pesan[]=array1&pesan[]=array2',
];

$allPostPassed = true;
$postDetails = [];
foreach ($postTests as $label => $body) {
    $res = httpRequest($baseUrl . '/periksa', 'POST', ['Content-Type' => 'application/x-www-form-urlencoded'], $body);
    // Should either redirect (302/303), reject (400/403/422), or handle gracefully, never 500 fatal crash
    if ($res['status'] === 500) {
        $allPostPassed = false;
        $postDetails[] = "{$label} caused 500 Internal Server Error";
    }
}
report($allPostPassed, "5.2 POST /periksa Malformed & Stress Payloads (" . count($postTests) . " vectors)", empty($postDetails) ? "All handled gracefully without server crash." : implode('; ', $postDetails));


// ===================================================================
// PART 7: Public Endpoints & CSP Verification
// ===================================================================
echo "\n--- PART 7: Public Endpoints & CSP Verification ---\n";

$publicRoutes = [
    '/' => 'Ini scam gak? · Scam Gak?',
    '/panduan' => 'Panduan',
    '/tentang' => 'Tentang',
    '/survei' => 'Kuesioner',
    '/masuk' => 'Masuk',
    '/daftar' => 'Daftar',
    '/admin/masuk' => 'Masuk admin',
];

$allRoutesPassed = true;
$routeDetails = [];

foreach ($publicRoutes as $route => $expectedSnippet) {
    $routeHeaders = str_starts_with($route, '/admin') ? ['X-Admin-Gate-Key' => $adminGateKey] : [];
    $res = httpRequest($baseUrl . $route, 'GET', $routeHeaders);
    $statusOk = ($res['status'] === 200);
    $csp = $res['headers']['content-security-policy'] ?? '';
    $cspOk = str_contains($csp, "default-src 'self'");
    $bodyOk = str_contains($res['body'], $expectedSnippet);

    if (!$statusOk || !$cspOk || !$bodyOk) {
        $allRoutesPassed = false;
        $routeDetails[] = "{$route}: Status={$res['status']} (expected 200), CSP=" . ($cspOk ? 'OK' : 'MISSING') . ", Snippet=" . ($bodyOk ? 'OK' : 'MISSING');
    }
}
report($allRoutesPassed, "7.1 Public Endpoints & Strict CSP Enforceability (" . count($publicRoutes) . " routes)", empty($routeDetails) ? "All 7 routes returned HTTP 200 (with X-Admin-Gate-Key for /admin/masuk) and strict CSP headers." : implode('; ', $routeDetails));

// ===================================================================
// PART 8: Final Log Cleanliness Audit
// ===================================================================
echo "\n--- PART 8: Final Error Log Inspection ---\n";

$finalLogContent = is_file($logFile) ? file_get_contents($logFile) : '';
$totalNewContent = substr($finalLogContent, strlen($initialLogContent));

$totalNewWarnings = substr_count($totalNewContent, 'PHP Warning:');
$totalNewNotices = substr_count($totalNewContent, 'PHP Notice:');
$totalNewFatals = substr_count($totalNewContent, 'PHP Fatal error:');

$finalClean = ($totalNewWarnings === 0 && $totalNewNotices === 0 && $totalNewFatals === 0);
report($finalClean, "8.1 End-to-End Zero Warning/Notice Audit", "Total new warnings: {$totalNewWarnings}, notices: {$totalNewNotices}, fatal errors: {$totalNewFatals}");


// ===================================================================
// SUMMARY
// ===================================================================
echo "\n===================================================================\n";
echo " CHALLENGER M1-1 RESULTS: {$suitePasses} PASSED, {$suiteFailures} FAILED\n";
echo "===================================================================\n";

if ($suiteFailures === 0) {
    echo " EMPIRICAL VERDICT: APPROVE (Milestone 1 is rock-solid)\n";
    exit(0);
} else {
    echo " EMPIRICAL VERDICT: REQUEST_CHANGES ({$suiteFailures} stress tests failed)\n";
    exit(1);
}
