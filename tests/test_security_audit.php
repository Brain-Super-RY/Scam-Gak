<?php

declare(strict_types=1);

/**
 * Suite Pengujian Audit Keamanan (Security Audit & Adversarial Invariant Suite)
 *
 * Menguji mitigasi kerentanan terhadap 6 vektor serangan:
 * 1. SSRF Protection: Blokir varian IPv6 bracket ([::1], [::], [::ffff:127.0.0.1]) di LinkScanner.
 * 2. Rate Limiting Spoofing: Pencegahan pemalsuan IP via header X-Forwarded-For / CF-Connecting-IP.
 * 3. Account Enumeration: Pencegahan oracle kebocoran eksistensi akun pada login umum dan login admin.
 * 4. Privilege Escalation & RBAC: Pengawalan Superadmin pada endpoint /admin/kelola-admin.
 * 5. Polyglot Malware Detection: Pemindaian payload PHP berbahaya melampaui batas 1MB di FileValidator.
 * 6. CSV Formula Injection: Pembersihan karakter pemicu DDE (|) pada fungsi csv_safe().
 */

require __DIR__ . '/../app/bootstrap.php';

use App\Helpers\FileValidator;
use App\Helpers\LinkScanner;
use App\Helpers\RateLimiter;
use App\Models\Admin;
use App\Models\User;

$passed = 0;
$failed = 0;

function assert_sec(bool $cond, string $name, string $details = ''): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "  [PASS] {$name}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$name}" . ($details !== '' ? " — {$details}" : '') . "\n";
    }
}

echo "========================================================================\n";
echo "   SUITE AUDIT KEAMANAN SISTEM & UJI ADVERSARIAL (PHP " . PHP_VERSION . ")\n";
echo "========================================================================\n\n";

// -------------------------------------------------------------------------
// 1. SSRF: Pencegahan Bypass IPv6 Bracket & Alternate Loopback
// -------------------------------------------------------------------------
echo "[1] Uji Ketahanan SSRF (LinkScanner::isPrivateHost)\n";
assert_sec(
    LinkScanner::isPrivateHost('127.0.0.1') === true,
    'LinkScanner memblokir host IPv4 loopback 127.0.0.1'
);
assert_sec(
    LinkScanner::isPrivateHost('localhost') === true,
    'LinkScanner memblokir hostname localhost'
);
assert_sec(
    LinkScanner::isPrivateHost('[::1]') === true,
    'LinkScanner memblokir IPv6 loopback berkurung siku [::1]'
);
assert_sec(
    LinkScanner::isPrivateHost('[::]') === true,
    'LinkScanner memblokir IPv6 unspecified berkurung siku [::]'
);
assert_sec(
    LinkScanner::isPrivateHost('[::ffff:127.0.0.1]') === true,
    'LinkScanner memblokir IPv4-mapped IPv6 loopback [::ffff:127.0.0.1]'
);
assert_sec(
    LinkScanner::isPrivateHost('169.254.169.254') === true,
    'LinkScanner memblokir alamat Cloud Metadata 169.254.169.254'
);
assert_sec(
    LinkScanner::isPrivateHost('google.com') === false,
    'LinkScanner mengizinkan domain publik yang sah (google.com)'
);

// -------------------------------------------------------------------------
// 2. Rate Limiting: Pencegahan Spoofing Header IP Klien
// -------------------------------------------------------------------------
echo "\n[2] Uji Pencegahan Spoofing Header IP (RateLimiter::clientIp)\n";
$_SERVER['REMOTE_ADDR'] = '203.0.113.195';
$_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.1';
$_SERVER['HTTP_CF_CONNECTING_IP'] = '198.51.100.2';

$ip = RateLimiter::clientIp();
assert_sec(
    $ip === '203.0.113.195',
    'RateLimiter mengabaikan header X-Forwarded-For/CF-Connecting-IP palsu jika proxy tidak tepercaya',
    "Mendapat IP: {$ip}"
);

// Bersihkan variabel lingkungan tiruan
unset($_SERVER['HTTP_X_FORWARDED_FOR'], $_SERVER['HTTP_CF_CONNECTING_IP']);
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

// -------------------------------------------------------------------------
// 3. User Enumeration: Pencegahan Kebocoran Eksistensi Akun
// -------------------------------------------------------------------------
echo "\n[3] Uji Kebocoran Akun & User Enumeration Oracle\n";
// Uji respon pada controller auth apakah membocorkan pesan beda
$authController = new \App\Controllers\AuthController();
$adminAuthController = new \App\Controllers\AdminAuthController();

// Refleksi method login untuk verifikasi string pesan galat yang seragam
$refUser = new ReflectionClass($authController);
$loginMethod = $refUser->getMethod('login');
$loginSource = file_get_contents($refUser->getFileName() ?: '');

$refAdmin = new ReflectionClass($adminAuthController);
$adminLoginSource = file_get_contents($refAdmin->getFileName() ?: '');

assert_sec(
    !str_contains((string) $adminLoginSource, 'adalah akun pengguna umum'),
    'Admin login tidak membocorkan keberadaan username pengguna umum'
);
assert_sec(
    !str_contains((string) $loginSource, 'adalah akun pengelola situs'),
    'User login tidak membocorkan keberadaan username akun administrator'
);

// -------------------------------------------------------------------------
// 4. Akses Kontrol RBAC: Superadmin Guard pada /admin/kelola-admin
// -------------------------------------------------------------------------
echo "\n[4] Uji Kontrol Akses Superadmin (/admin/kelola-admin)\n";
$refAdminManage = new ReflectionClass(\App\Controllers\AdminManageController::class);
$indexMethod = $refAdminManage->getMethod('index');
$manageSource = file_get_contents($refAdminManage->getFileName() ?: '');

// Verifikasi method index memanggil requireSuperAdmin
$indexBody = '';
$lines = explode("\n", (string) $manageSource);
$startLine = $indexMethod->getStartLine() - 1;
$endLine = $indexMethod->getEndLine();
$indexBody = implode("\n", array_slice($lines, $startLine, $endLine - $startLine));

assert_sec(
    str_contains($indexBody, 'requireSuperAdmin'),
    'AdminManageController::index() menerapkan requireSuperAdmin() sebelum merender daftar administrator'
);

// -------------------------------------------------------------------------
// 5. Polyglot Malware: Deteksi Melebihi Batas 1MB
// -------------------------------------------------------------------------
echo "\n[5] Uji Pemindaian Berkas Polyglot Melebihi Batas 1MB\n";
// Buat berkas gambar PNG valid berukuran 1.2 MB dengan payload PHP di bagian ekor (offset > 1MB)
$tmpDir = BASE_PATH . '/storage/tmp';
if (!is_dir($tmpDir)) {
    mkdir($tmpDir, 0777, true);
}
$dummyPng = $tmpDir . '/polyglot_test.png';
$validPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
$padding = str_repeat("A", 1024 * 1024 + 100); // 1MB + 100 byte
$maliciousPayload = "<?php system('whoami'); ?>";
file_put_contents($dummyPng, $validPng . $padding . $maliciousPayload);

$fakeFileItem = [
    'name'     => 'photo.png',
    'type'     => 'image/png',
    'tmp_name' => $dummyPng,
    'error'    => UPLOAD_ERR_OK,
    'size'     => filesize($dummyPng),
];

// Jalankan inspectUploadedFile
$inspectRes = FileValidator::inspectUploadedFile($fakeFileItem);
assert_sec(
    $inspectRes['safe'] === false && str_contains($inspectRes['reason'], 'kode berbahaya'),
    'FileValidator mendeteksi payload polyglot PHP yang disembunyikan melampaui batas 1MB',
    $inspectRes['reason']
);
@unlink($dummyPng);

// -------------------------------------------------------------------------
// 6. CSV Formula Injection: Pembersihan Karakter DDE (|)
// -------------------------------------------------------------------------
echo "\n[6] Uji Keamanan CSV Formula Injection (csv_safe)\n";
assert_sec(
    csv_safe("=1+1") === "'=1+1",
    'csv_safe memberi awalan kutip tunggal pada formula sama dengan (=)'
);
assert_sec(
    csv_safe("|cmd|' /C calc'!A0") === "'|cmd|' /C calc'!A0",
    'csv_safe memberi awalan kutip tunggal pada payload DDE LibreOffice (|)'
);
assert_sec(
    csv_safe("%1+1") === "'%1+1",
    'csv_safe memberi awalan kutip tunggal pada formula bertanda persen (%)'
);
assert_sec(
    csv_safe("Normal text 123") === "Normal text 123",
    'csv_safe mempertahankan teks normal tanpa modifikasi'
);

echo "\n========================================================================\n";
echo "RINGKASAN AUDIT KEAMANAN: {$passed} PASS, {$failed} FAIL\n";
echo "========================================================================\n";

exit($failed > 0 ? 1 : 0);
