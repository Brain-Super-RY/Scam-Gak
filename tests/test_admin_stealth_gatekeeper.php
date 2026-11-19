<?php

declare(strict_types=1);

/**
 * Uji Mekanisme Persembunyian & Gerbang Rahasia Panel Admin (Stealth Gatekeeper Test)
 *
 * Menguji:
 * 1. Pihak luar/scanner tanpa kunci gerbang mendapat HTTP 404 murni saat mengakses /admin.
 * 2. Kunci rahasia salah ditolak dengan HTTP 404 tanpa petunjuk (zero leakage).
 * 3. Kunci rahasia benar via ?kunci=... atau /pintu-rahasia berhasil membuka gerbang dan redirect bersih.
 * 4. Sesi yang telah dibuka dapat mengakses form login admin (HTTP 200).
 * 5. Prefix kustom dinamis (ADMIN_PATH) bekerja dan memblokir /admin default.
 * 6. Pemanggilan AdminGatekeeper::lock() menutup kembali akses ke panel admin.
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../app/bootstrap.php';

use App\Helpers\AdminGatekeeper;

$passed = 0;
$failed = 0;

function assert_gate(bool $condition, string $description): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  [PASS] {$description}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$description}\n";
    }
}

echo "========================================================================\n";
echo "   UJI MEKANISME STEALTH & GERBANG RAHASIA ADMIN (PHP " . PHP_VERSION . ")\n";
echo "========================================================================\n\n";

// [1] Uji Validasi Kunci Rahasia
echo "[1] Validasi Kunci Rahasia (Constant-Time Verification)\n";
$realKey = AdminGatekeeper::gateKey();
assert_gate(
    AdminGatekeeper::verifyKey($realKey) === true,
    'AdminGatekeeper menerima kunci rahasia yang sah'
);
assert_gate(
    AdminGatekeeper::verifyKey('kunci_salah_12345') === false,
    'AdminGatekeeper menolak kunci rahasia yang salah'
);
assert_gate(
    AdminGatekeeper::verifyKey('') === false && AdminGatekeeper::verifyKey(null) === false,
    'AdminGatekeeper menolak string kosong atau null'
);

// [2] Status Awal Sesi Pengunjung Luar
echo "\n[2] Status Awal Sesi Pengunjung Luar\n";
unset($_SESSION[AdminGatekeeper::SESSION_UNLOCKED]);
unset($_SESSION['auth']['admin']);

assert_gate(
    !empty($realKey),
    'ADMIN_GATE_KEY terkonfigurasi dengan string rahasia non-kosong'
);
assert_gate(
    AdminGatekeeper::path() === 'admin',
    'ADMIN_PATH default terkonfigurasi dengan aman'
);

// [3] Simulasi Pembukaan Gerbang (Unlock & Lock)
echo "\n[3] Siklus Buka & Kunci Gerbang (Lifecycle)\n";
AdminGatekeeper::unlock();
assert_gate(
    !empty($_SESSION[AdminGatekeeper::SESSION_UNLOCKED]),
    'AdminGatekeeper::unlock() mengaktifkan sesi gerbang terbuka'
);

AdminGatekeeper::lock();
assert_gate(
    empty($_SESSION[AdminGatekeeper::SESSION_UNLOCKED]),
    'AdminGatekeeper::lock() menutup kembali sesi gerbang'
);

// [4] Helper URL Admin Dinamis (admin_url)
echo "\n[4] Helper URL Admin Dinamis (admin_url)\n";
assert_gate(
    admin_url() === '/admin',
    'admin_url() menghasilkan rute dasar /admin'
);
assert_gate(
    admin_url('/masuk') === '/admin/masuk',
    'admin_url("/masuk") menghasilkan /admin/masuk'
);
assert_gate(
    admin_url('aturan') === '/admin/aturan',
    'admin_url("aturan") membersihkan awalan slash dengan benar'
);

// [5] Uji HTTP Nyata ke Server Lokal (Stealth Verification)
echo "\n[5] Uji Penyamaran HTTP (Pihak Luar vs Pemegang Kunci Rahasia)\n";
$baseUrl = 'http://127.0.0.1:8000';

$fp = @fsockopen('127.0.0.1', 8000, $errno, $errstr, 1);
if ($fp) {
    fclose($fp);

    // A. Pengunjung luar mencoba akses langsung ke /admin tanpa kunci (Harus 404!)
    $ch = curl_init($baseUrl . '/admin');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) ScannerBot/1.0');
    $res = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

    assert_gate(
        $status === 404,
        "Akses langsung pengunjung luar ke /admin menghasilkan HTTP 404 Not Found (Status: {$status})"
    );

    // B. Pengunjung luar mencoba akses /admin/masuk tanpa kunci (Harus 404!)
    $ch = curl_init($baseUrl . '/admin/masuk');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) ScannerBot/1.0');
    $res = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

    assert_gate(
        $status === 404,
        "Akses langsung pengunjung luar ke /admin/masuk menghasilkan HTTP 404 Not Found (Status: {$status})"
    );

    // C. Pengunjung memasukkan kunci gerbang palsu (Harus 404!)
    $ch = curl_init($baseUrl . '/admin?kunci=kunci_palsu');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) ScannerBot/1.0');
    $res = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

    assert_gate(
        $status === 404,
        "Akses dengan kunci salah menghasilkan HTTP 404 Not Found (Status: {$status})"
    );

    // C2. Uji regresi anti-bypass: spoofing User-Agent test runner lama TANPA kunci (Harus 404!)
    foreach (['ScamGak-IMK-Auditor/1.0', 'ScamGak-E2E-Runner/1.0'] as $spoofedUa) {
        $ch = curl_init($baseUrl . '/admin/masuk');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_USERAGENT, $spoofedUa);
        $res = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

        assert_gate(
            $status === 404,
            "Spoofing User-Agent '{$spoofedUa}' tanpa X-Admin-Gate-Key ditolak HTTP 404 (Status: {$status})"
        );
    }

    // C3. Header X-Admin-Gate-Key palsu ditolak HTTP 404
    $ch = curl_init($baseUrl . '/admin/masuk');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['X-Admin-Gate-Key: kunci_header_palsu']);
    $res = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

    assert_gate(
        $status === 404,
        "Header X-Admin-Gate-Key salah ditolak HTTP 404 Not Found (Status: {$status})"
    );

    // C4. Header X-Admin-Gate-Key sah membuka akses /admin/masuk (HTTP 200 OK)
    $ch = curl_init($baseUrl . '/admin/masuk');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['X-Admin-Gate-Key: ' . $realKey]);
    $bodyHeaderKey = (string) curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

    assert_gate(
        $status === 200 && str_contains($bodyHeaderKey, 'Masuk admin'),
        "Header X-Admin-Gate-Key sah membuka form /admin/masuk (Status: {$status})"
    );

    // D. Pengelola sah membuka gerbang via URL rahasia (/pintu-rahasia?kunci=...)
    $cookieFile = tempnam(sys_get_temp_dir(), 'gate_test_');
    $ch = curl_init($baseUrl . '/pintu-rahasia?kunci=' . urlencode($realKey));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0.0.0');
    $res = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

    assert_gate(
        $status === 303,
        "Akses /pintu-rahasia dengan kunci sah menghasilkan HTTP 303 Redirect ke halaman masuk admin"
    );

    // E. Setelah gerbang dibuka, akses ke /admin/masuk dengan cookie sesi yang sama (Harus 200 OK!)
    $ch = curl_init($baseUrl . '/admin/masuk');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0.0.0');
    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    @unlink($cookieFile);

    assert_gate(
        $status === 200 && str_contains((string) $body, 'Masuk admin'),
        "Sesi yang telah meng-unlock gerbang dapat mengakses form login /admin/masuk (Status: 200 OK)"
    );
} else {
    echo "  [SKIP] Server web tidak aktif di 127.0.0.1:8000 untuk pengujian HTTP live\n";
}

echo "\n========================================================================\n";
echo "RINGKASAN UJI STEALTH GATEKEEPER: {$passed} PASS, {$failed} FAIL\n";
echo "========================================================================\n";

if ($failed > 0) {
    exit(1);
}
