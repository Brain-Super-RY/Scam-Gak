<?php

declare(strict_types=1);

/**
 * Uji Tampilan & Integritas IMK (Interaksi Manusia dan Komputer) di Seluruh Halaman
 *
 * Menguji rendering, responsivitas semantik, aksesibilitas, dan prinsip-prinsip IMK
 * untuk seluruh halaman publik, otentikasi, akun pengguna, dan panel admin Scam Gak?.
 *
 * Jalankan: php tests/test_all_pages_imk.php
 */

require_once __DIR__ . '/../app/bootstrap.php';

use App\Core\Database;
use App\Helpers\AdminGatekeeper;
use App\Models\User;

$baseUrl = 'http://127.0.0.1:8000';

echo "========================================================\n";
echo "    AUDIT TAMPILAN & INTEGRITAS IMK SELURUH HALAMAN    \n";
echo "========================================================\n\n";

$passCount = 0;
$failCount = 0;

function reportPass(string $label, string $detail = ''): void {
    global $passCount;
    $passCount++;
    echo "  [PASS] {$label}" . ($detail ? " ({$detail})" : "") . "\n";
}

function reportFail(string $label, string $error): void {
    global $failCount;
    $failCount++;
    echo "  [FAIL] {$label}: {$error}\n";
}

/**
 * Helper cURL sederhana dengan dukungan Cookie jar dalam memori
 */
class PageTester {
    private string $baseUrl;
    private ?string $cookieFile = null;

    public function __construct(string $baseUrl) {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->cookieFile = tempnam(sys_get_temp_dir(), 'scamgak_cookie_');
    }

    public function __destruct() {
        if ($this->cookieFile && file_exists($this->cookieFile)) {
            @unlink($this->cookieFile);
        }
    }

    public function request(string $method, string $path, array $postData = [], array $headers = []): array {
        $url = $this->baseUrl . $path;
        $ch = curl_init();

        $reqHeaders = array_merge([
            'User-Agent: ScamGak-IMK-Auditor/1.0',
            'X-Admin-Gate-Key: ' . AdminGatekeeper::gateKey(),
            'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            'Accept-Language: id-ID,id;q=0.9,en-US;q=0.8,en;q=0.7'
        ], $headers);

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_COOKIEJAR, $this->cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $this->cookieFile);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $reqHeaders);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
        }

        $startTime = microtime(true);
        $raw = curl_exec($ch);
        $durationMs = (microtime(true) - $startTime) * 1000;

        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);

        $headerStr = substr((string)$raw, 0, $headerSize);
        $body = substr((string)$raw, $headerSize);

        // Ambil header Location jika redirect 302/303
        $redirectUrl = null;
        if (preg_match('/^Location:\s*([^\r\n]+)/mi', $headerStr, $m)) {
            $redirectUrl = trim($m[1]);
        }

        return [
            'status' => $code,
            'duration' => $durationMs,
            'body' => $body,
            'headers' => $headerStr,
            'redirect' => $redirectUrl,
        ];
    }

    public function extractCsrf(string $html): ?string {
        if (preg_match('/<input[^>]+name=["\']_csrf["\'][^>]+value=["\']([^"\']+)["\']/i', $html, $m)) {
            return $m[1];
        }
        return null;
    }
}

// Periksa koneksi ke server dev
$tester = new PageTester($baseUrl);
$checkPing = @$tester->request('GET', '/');
if ($checkPing['status'] === 0) {
    echo "ERROR: Server dev pada {$baseUrl} tidak merespons.\n";
    echo "Pastikan server aktif di port 8000.\n";
    exit(1);
}

// ----------------------------------------------------
// 1. UJI TAMPILAN HALAMAN PUBLIK & SEMANTIK IMK
// ----------------------------------------------------
echo "1. AUDITING TAMPILAN HALAMAN PUBLIK (HCI & SEMANTIC STANDARDS)\n";

$publicPages = [
    '/' => [
        'name' => 'Beranda (Home & Check Form)',
        'contains' => ['Ini scam gak?', 'data-check-form', 'id="message"', 'sample-bar', 'victim-callout', 'id="upload-img-btn"'],
        'role' => 'Hero & Input Form'
    ],
    '/panduan' => [
        'name' => 'Panduan Darurat & Ensiklopedia Modus',
        'contains' => ['Saya sudah tertipu, harus apa?', 'guide-nav-pills', 'id="darurat"', 'id="modus"', 'id="kanal-pelaporan"', 'Hubungi bank'],
        'role' => 'Emergency Guide & Catalog'
    ],
    '/asisten' => [
        'name' => 'Asisten Panduan Darurat (Interactive Bot)',
        'contains' => ['Asisten Panduan Darurat', 'chat-thread', 'role="log"'],
        'role' => 'Emergency Interactive Assistant'
    ],
    '/tentang' => [
        'name' => 'Tentang Layanan & Metodologi Riset',
        'contains' => ['Tentang Scam Gak?', 'proyek penelitian', 'Cara kerja', 'Privasi'],
        'role' => 'Research & Ethics'
    ],
    '/survei' => [
        'name' => 'Kuesioner Usability SUS (10 Butir Likert)',
        'contains' => ['Kuesioner Kemudahan Penggunaan', 'user_group', 'sus-scale', 'sus-item', 'consent'],
        'role' => 'SUS Survey Instrument'
    ],
    '/masuk' => [
        'name' => 'Masuk Customer (Opsional)',
        'contains' => ['Masuk', 'id="username"', 'id="password"'],
        'role' => 'User Authentication'
    ],
    '/daftar' => [
        'name' => 'Daftar Akun Customer (Privasi Tanpa Email)',
        'contains' => ['Daftar akun', 'id="username"', 'id="password"', 'id="password_confirm"'],
        'role' => 'User Registration'
    ],
    '/halaman-ngawur-404' => [
        'name' => 'Halaman Tidak Ditemukan (404 Fallback)',
        'status' => 404,
        'contains' => ['Halaman tidak ditemukan', 'Kembali ke beranda'],
        'role' => 'Error Recovery 404'
    ],
];

foreach ($publicPages as $route => $meta) {
    $expectedStatus = $meta['status'] ?? 200;
    $res = $tester->request('GET', $route);

    if ($res['status'] === $expectedStatus) {
        reportPass("Halaman {$meta['name']} [{$route}] status {$res['status']}", sprintf("%.1f ms", $res['duration']));
    } else {
        reportFail("Halaman {$meta['name']} [{$route}]", "Status HTTP {$res['status']}, diharapkan {$expectedStatus}");
        continue;
    }

    // Kecepatan render < 35ms
    if ($res['duration'] < 35.0) {
        reportPass("  -> Kecepatan render optimal (< 35ms) pada {$route}", sprintf("%.1f ms", $res['duration']));
    } else {
        reportFail("  -> Kecepatan render lambat (> 35ms) pada {$route}", sprintf("%.1f ms", $res['duration']));
    }

    $body = $res['body'];

    // Validasi Invarian IMK
    // A. Skip link untuk pembaca layar & keyboard nav
    if (strpos($body, 'class="skip-link"') !== false && strpos($body, 'href="#main"') !== false) {
        reportPass("  -> Skip link navigasi keyboard hadir pada {$route}");
    } else {
        reportFail("  -> Skip link hilang pada {$route}", "Elemen skip-link wajib ada untuk a11y");
    }

    // B. Strict CSP: Zero inline CSS & inline JS
    $inlineStyle = (bool) preg_match('/<[^>]+style\s*=\s*["\'][^"\']+["\']/i', $body);
    $inlineScript = (bool) preg_match('/<script(?![^>]*src=)[^>]*>[\s\S]*?<\/script>/i', $body);
    $inlineEvent = (bool) preg_match('/\son[a-z]+\s*=\s*["\']/i', $body);

    if (!$inlineStyle && !$inlineScript && !$inlineEvent) {
        reportPass("  -> 100% Bebas inline style/script/event pada {$route} (Strict CSP)");
    } else {
        reportFail("  -> Pelanggaran inline code pada {$route}", "style: {$inlineStyle}, script: {$inlineScript}, event: {$inlineEvent}");
    }

    // C. Verifikasi elemen kunci
    foreach ($meta['contains'] as $token) {
        if (strpos($body, $token) !== false) {
            reportPass("  -> Konten kunci '{$token}' tampil sempurna");
        } else {
            reportFail("  -> Konten kunci hilang", "'{$token}' tidak ditemukan di respon HTML {$route}");
        }
    }
}

// ----------------------------------------------------
// 2. UJI ALUR PERIKSA & HALAMAN HASIL DENGAN IMK
// ----------------------------------------------------
echo "\n2. AUDITING TAMPILAN HALAMAN HASIL & FITUR ENTITAS CERDAS\n";

// A. Pengecekan Pesan Scam Nyata (Malware APK + Rekening + Tautan)
$homeRes = $tester->request('GET', '/');
$csrf = $tester->extractCsrf($homeRes['body']);

$scamMsg = "Paket Anda tertahan di kantor kurir JNT. Silakan verifikasi resi dan buka lampiran foto di Paket_JNT_Express.apk atau hubungi CS via wa.me/628123456789 transfer ongkir Rp15.000 ke rekening BCA 1234567890.";
$postCheck = $tester->request('POST', '/periksa', [
    '_csrf' => $csrf,
    'message' => $scamMsg,
    'consent' => '1'
]);

if ($postCheck['status'] === 303 && strpos($postCheck['redirect'] ?? '', '/hasil') !== false) {
    reportPass("Pengiriman form periksa berhasil (PRG Pattern 303 -> /hasil)");
} else {
    reportFail("Pengiriman form periksa", "Respon bukan redirect 303 ke /hasil: " . $postCheck['status']);
}

// Buka halaman hasil
$resultRes = $tester->request('GET', '/hasil');
$resultHtml = $resultRes['body'];

if ($resultRes['status'] === 200) {
    reportPass("Halaman /hasil berhasil dirender", sprintf("%.1f ms", $resultRes['duration']));
} else {
    reportFail("Halaman /hasil", "Status " . $resultRes['status']);
}

// Cek komponen IMK di halaman hasil
$imkResultTokens = [
    'Hasil Pemeriksaan' => 'Kicker hasil',
    'Kemungkinan scam' => 'Tingkat risiko (badge bahaya)',
    'risk-meter' => 'Meteran visual risiko interaktif',
    'apk-emergency-card' => 'Kartu darurat malware .APK 3 langkah',
    'Aktifkan Mode Pesawat' => 'Langkah darurat 1 APK',
    'Hapus Aplikasi di Pengaturan' => 'Langkah darurat 2 APK',
    'Hubungi Call Center Bank' => 'Langkah darurat 3 APK',
    'entities-card' => 'Kartu entitas spesifik yang terdeteksi',
    'Cek di CekRekening.id' => 'Tombol 1-klik verifikasi rekening Komdigi',
    'Cek di Kredibel' => 'Tombol 1-klik verifikasi komunitas Kredibel',
    'data-copy-summary' => 'Tombol 1-klik salin ringkasan ke WA',
    'feedback-bar' => 'Bar umpan balik pengguna (thumb up/down)',
];

foreach ($imkResultTokens as $token => $label) {
    if (strpos($resultHtml, $token) !== false) {
        reportPass("  -> [IMK] {$label} terpasang ('{$token}')");
    } else {
        reportFail("  -> [IMK] {$label} hilang", "'{$token}' tidak ditemukan di /hasil");
    }
}

// Cek Uji Kirim Umpan Balik (Feedback)
$fbCsrf = $tester->extractCsrf($resultHtml);
$postFb = $tester->request('POST', '/umpan-balik', [
    '_csrf' => $fbCsrf,
    'helpful' => '1'
]);

if ($postFb['status'] === 303) {
    reportPass("Pengiriman umpan balik pengguna (Helpful=1) berhasil (PRG 303)");
    $reloadedResult = $tester->request('GET', '/hasil');
    if (strpos($reloadedResult['body'], 'Terima kasih atas masukanmu!') !== false) {
        reportPass("  -> Pesan konfirmasi feedback positif tampil ramah");
    } else {
        reportFail("  -> Pesan konfirmasi feedback", "Teks terima kasih tidak muncul");
    }
} else {
    reportFail("Pengiriman umpan balik", "Status HTTP " . $postFb['status']);
}

// ----------------------------------------------------
// 3. UJI TAMPILAN PANEL AKUN PENGGUNA (CUSTOMER PORTAL)
// ----------------------------------------------------
echo "\n3. AUDITING TAMPILAN PANEL AKUN PENGGUNA (CUSTOMER EXPERIENCE)\n";

// Registrasi pengguna sementara
$tempUser = 'imk_tester_' . bin2hex(random_bytes(3));
$tempPass = 'SuperPassword123!';

$regPage = $tester->request('GET', '/daftar');
$regCsrf = $tester->extractCsrf($regPage['body']);

$doReg = $tester->request('POST', '/daftar', [
    '_csrf' => $regCsrf,
    'username' => $tempUser,
    'password' => $tempPass,
    'password_confirm' => $tempPass,
]);

if ($doReg['status'] === 303) {
    reportPass("Registrasi pengguna uji '{$tempUser}' berhasil");
} else {
    reportFail("Registrasi pengguna uji", "Status HTTP " . $doReg['status']);
}

// Akses halaman /akun (Riwayat)
$akunRes = $tester->request('GET', '/akun');
if ($akunRes['status'] === 200 && strpos($akunRes['body'], "Halo, {$tempUser}") !== false) {
    reportPass("Halaman /akun (Dasbor & Riwayat Pengguna) dirender ramah", sprintf("%.1f ms", $akunRes['duration']));
    if (strpos($akunRes['body'], 'Total pemeriksaan') !== false) {
        reportPass("  -> Kartu metrik riwayat pemeriksaan hadir");
    }
} else {
    reportFail("Halaman /akun", "Gagal memuat dasbor pengguna: " . $akunRes['status']);
}

// Akses halaman /akun/pengaturan
$settingsRes = $tester->request('GET', '/akun/pengaturan');
if ($settingsRes['status'] === 200 && strpos($settingsRes['body'], 'Pengaturan akun') !== false) {
    reportPass("Halaman /akun/pengaturan (Ganti sandi & Hapus akun) dirender rapi");
    if (strpos($settingsRes['body'], 'Hapus akun') !== false) {
        reportPass("  -> Dropdown/details konfirmasi tindakan bahaya (Error Prevention) hadir");
    }
} else {
    reportFail("Halaman /akun/pengaturan", "Status " . $settingsRes['status']);
}

// ----------------------------------------------------
// 4. UJI TAMPILAN PANEL ADMIN (MANAGEMENT CONSOLE)
// ----------------------------------------------------
echo "\n4. AUDITING TAMPILAN PANEL ADMIN (MANAGEMENT & CONTROL)\n";

$adminTester = new PageTester($baseUrl);

// Halaman login admin
$adminLoginPage = $adminTester->request('GET', '/admin/masuk');
if ($adminLoginPage['status'] === 200 && strpos($adminLoginPage['body'], 'Masuk admin') !== false) {
    reportPass("Halaman /admin/masuk dirender dengan form kredensial aman");
} else {
    reportFail("Halaman /admin/masuk", "Status " . $adminLoginPage['status']);
}

// Pastikan admin_uji tersedia di database
try {
    $pdo = Database::connection();
    $stmt = $pdo->prepare('SELECT id FROM admins WHERE username = ?');
    $stmt->execute(['admin_uji']);
    if (!$stmt->fetch()) {
        $hash = password_hash('admin-uji-12345', PASSWORD_DEFAULT);
        $ins = $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)');
        $ins->execute(['admin_uji', $hash]);
    }
} catch (\Throwable $e) {
    // Abaikan jika DB belum aktif
}

// Login admin dengan kredensial admin_uji
$adminCsrf = $adminTester->extractCsrf($adminLoginPage['body']);
$doAdminLogin = $adminTester->request('POST', '/admin/masuk', [
    '_csrf' => $adminCsrf,
    'username' => 'admin_uji',
    'password' => 'admin-uji-12345',
]);

if ($doAdminLogin['status'] === 303) {
    reportPass("Otentikasi admin berhasil (Redirect ke /admin)");
} else {
    reportFail("Otentikasi admin", "Status login " . $doAdminLogin['status']);
}

$adminPages = [
    '/admin' => [
        'name' => 'Dasbor Utama Admin (Metrik Sistem & SUS)',
        'contains' => ['Dasbor admin', 'Total pemeriksaan', 'Rata-rata skor SUS'],
    ],
    '/admin/aturan' => [
        'name' => 'Daftar Aturan Red Flag Heuristik',
        'contains' => ['Aturan red flag', 'Tambah aturan', 'Kode'],
    ],
    '/admin/aturan/baru' => [
        'name' => 'Form Tambah Aturan Red Flag',
        'contains' => ['Tambah aturan', 'id="code"', 'id="pattern"'],
    ],
    '/admin/uji' => [
        'name' => 'Playground Uji Coba Regex & ReDoS Guard',
        'contains' => ['Uji aturan', 'Teks uji', 'Pola kandidat'],
    ],
    '/admin/dataset' => [
        'name' => 'Manajemen Dataset & Ekspor CSV',
        'contains' => ['Dataset', 'Ekspor CSV', 'Tambah sampel'],
    ],
    '/admin/survei' => [
        'name' => 'Analisis Statistik Usability (SUS Stats)',
        'contains' => ['Kuesioner SUS', 'Kelompok pengguna', 'Ekspor CSV'],
    ],
    '/admin/cek' => [
        'name' => 'Log Riwayat Pemeriksaan Anonim',
        'contains' => ['Riwayat pemeriksaan', 'Skor', 'Umpan balik', 'Ekspor CSV'],
    ],
    '/admin/pengguna' => [
        'name' => 'Manajemen Pengguna Terdaftar',
        'contains' => ['Pengguna', 'Nama pengguna', 'Status'],
    ],
    '/admin/sandi' => [
        'name' => 'Ganti Kata Sandi Admin',
        'contains' => ['Ganti kata sandi', 'Kata sandi saat ini', 'Kata sandi baru'],
    ],
];

foreach ($adminPages as $route => $meta) {
    $res = $adminTester->request('GET', $route);
    if ($res['status'] === 200) {
        reportPass("Panel Admin {$meta['name']} [{$route}] status 200", sprintf("%.1f ms", $res['duration']));
    } else {
        reportFail("Panel Admin {$meta['name']} [{$route}]", "Status HTTP " . $res['status']);
        continue;
    }

    $body = $res['body'];

    // Invarian layout admin
    if (strpos($body, 'class="admin-shell"') !== false && strpos($body, 'class="admin-side"') !== false) {
        reportPass("  -> Layout admin shell responsif aktif pada {$route}");
    } else {
        reportFail("  -> Layout admin shell", "Sidebar/shell admin tidak ditemukan pada {$route}");
    }

    // Strict CSP
    $hasInlineCss = (bool) preg_match('/<[^>]+style\s*=\s*["\'][^"\']+["\']/i', $body);
    $hasInlineJs = (bool) preg_match('/<script(?![^>]*src=)[^>]*>[\s\S]*?<\/script>/i', $body);
    if (!$hasInlineCss && !$hasInlineJs) {
        reportPass("  -> Zero inline CSS/JS pada panel admin {$route}");
    } else {
        reportFail("  -> Inline styles/scripts terdeteksi pada panel admin {$route}", "CSS: {$hasInlineCss}, JS: {$hasInlineJs}");
    }

    // Cek token spesifik
    foreach ($meta['contains'] as $token) {
        if (strpos($body, $token) !== false) {
            reportPass("  -> Elemen kunci '{$token}' tampil");
        } else {
            reportFail("  -> Elemen kunci hilang", "'{$token}' tidak ditemukan di {$route}");
        }
    }
}

// ----------------------------------------------------
// RINGKASAN AKHIR
// ----------------------------------------------------
echo "\n========================================================\n";
echo "AUDIT SELESAI: {$passCount} PASSED, {$failCount} FAILED\n";
echo "========================================================\n";

exit($failCount === 0 ? 0 : 1);
