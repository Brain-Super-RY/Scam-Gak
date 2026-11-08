<?php

declare(strict_types=1);

$baseUrl = 'http://localhost:8000';

// 1. GET /admin/masuk
$ch = curl_init($baseUrl . '/admin/masuk');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HEADER, true);
$resp = (string) curl_exec($ch);
$statusGet = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($statusGet !== 200) {
    echo "[FAIL] GET /admin/masuk returned HTTP {$statusGet}\n";
    exit(1);
}

preg_match('/Set-Cookie:\s*PHPSESSID=([^;]+)/i', $resp, $mCookie);
$cookie = $mCookie[1] ?? '';
preg_match('/name="_csrf"\s+value="([^"]+)"/', $resp, $mCsrf);
$csrf = $mCsrf[1] ?? '';

echo "[OK] GET /admin/masuk -> 200 OK\n";
echo "     Session Cookie: {$cookie}\n";
echo "     CSRF Token: {$csrf}\n";

// 2. POST /admin/masuk
$ch2 = curl_init($baseUrl . '/admin/masuk');
curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch2, CURLOPT_HEADER, true);
curl_setopt($ch2, CURLOPT_POST, true);
curl_setopt($ch2, CURLOPT_POSTFIELDS, http_build_query([
    '_csrf' => $csrf,
    'username' => 'admin',
    'password' => 'Admin@ScamGak2026!',
]));
if ($cookie !== '') {
    curl_setopt($ch2, CURLOPT_COOKIE, 'PHPSESSID=' . $cookie);
}
curl_setopt($ch2, CURLOPT_FOLLOWLOCATION, false);
$resp2 = (string) curl_exec($ch2);
$statusPost = (int) curl_getinfo($ch2, CURLINFO_HTTP_CODE);
curl_close($ch2);

preg_match('/Location:\s*([^\r\n]+)/i', $resp2, $mLoc);
$location = $mLoc[1] ?? 'None';

echo "[RESULT] POST /admin/masuk -> HTTP {$statusPost}\n";
echo "         Redirect Location: {$location}\n";

if ($statusPost === 303 && str_contains($location, '/admin')) {
    echo "[PASS] Admin authentication succeeded! HTTP 303 Redirect to {$location}\n";
    exit(0);
} else {
    echo "[FAIL] Expected HTTP 303 redirect to /admin, got HTTP {$statusPost} (Location: {$location})\n";
    echo "Response excerpt:\n" . substr($resp2, 0, 500) . "\n";
    exit(1);
}
