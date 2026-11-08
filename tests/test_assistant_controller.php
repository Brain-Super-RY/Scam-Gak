<?php

declare(strict_types=1);

/**
 * Suite Pengujian Unit & Integrasi AssistantController & Rute /asisten
 *
 * Menguji:
 * 1. GET /asisten (Render HTML default, node root, judul, opsi form, bebas kata "Aman").
 * 2. GET /asisten?node=trf_emergency (Resolusi node spesifik).
 * 3. GET /asisten?format=json (Payload API JSON format query).
 * 4. GET /asisten dengan Accept: application/json (Header content negotiation).
 * 5. POST /asisten Penolakan CSRF (token kosong atau salah -> redirect /asisten?error=csrf).
 * 6. POST /asisten Transisi Sah (root -> trf_emergency -> trf_bca dengan PRG 303 & session history).
 * 7. POST /asisten Transisi Ilegal (root -> trf_bca ditolak -> redirect kembali ke current_node).
 * 8. POST /asisten Aksi Reset (action=reset membersihkan session history & redirect ke /asisten).
 * 9. Integritas pemanggilan Controller langsung & wrapper prosedural (assistant_index / assistant_submit).
 * 10. POST /asisten Penolakan CSRF pada Pesan Teks Bebas (Missing / Invalid Token).
 * 11. POST /asisten Curhat Korban Transfer BCA via HTML Form (PRG 303 & History View).
 * 12. POST /asisten Pesan Scam Tempelan via JSON Negotiation (HTTP 200 & Extracted Entities).
 * 13. POST /asisten Sapaan Ramah / Teks Ambigu (Tetap di Node Saat Ini).
 * 14. Multi-turn History Persistence (Kombinasi Pesan Teks Bebas & Pilihan Opsi).
 * 15. Reset Clears Multi-turn Free-text History.
 *
 * Jalankan: php tests/test_assistant_controller.php
 */

$rootDir = dirname(__DIR__);

spl_autoload_register(static function (string $class) use ($rootDir): void {
    $prefix = 'Tests\\E2E\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $parts = explode('\\', $relative);
    $file = array_pop($parts);
    $subDir = strtolower(implode('/', $parts));
    $dir = $subDir !== '' ? '/' . $subDir : '';

    $path = $rootDir . '/tests/e2e' . $dir . '/' . $file . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

require_once $rootDir . '/app/bootstrap.php';
require_once $rootDir . '/app/controllers/assistant.php';

use App\Controllers\AssistantController;
use Tests\E2E\Harness\DirectClient;

$passed = 0;
$failed = 0;

function assert_test(bool $condition, string $name, string $detail = ''): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  [PASS] {$name}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$name}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}

echo "========================================================================\n";
echo "   PENGUJIAN ASSISTANT CONTROLLER & RUTE /asisten (PHP " . PHP_VERSION . ")\n";
echo "========================================================================\n\n";

$client = new DirectClient(PHP_BINARY);

// -------------------------------------------------------------------------
// [1] GET /asisten — Tampilan HTML Standar & Node Default root
// -------------------------------------------------------------------------
echo "[1] GET /asisten (Tampilan HTML Standar & Node Root)\n";

$resRoot = $client->get('/asisten');
$htmlRoot = $resRoot->body();

assert_test($resRoot->status() === 200, 'GET /asisten menghasilkan HTTP 200 OK');
assert_test(str_contains($htmlRoot, 'Asisten Panduan Darurat'), 'Halaman memuat judul "Asisten Panduan Darurat"');
assert_test(str_contains($htmlRoot, 'Panduan'), 'Halaman memuat elemen kontainer panduan');
assert_test(str_contains($htmlRoot, 'insiden mencurigakan'), 'Halaman memuat pesan pembuka node root');
assert_test(str_contains($htmlRoot, 'name="current_node" value="root"'), 'Form No-JS memuat current_node = root');
assert_test(str_contains($htmlRoot, 'name="next_node" value="trf_emergency"'), 'Form No-JS memuat opsi menuju trf_emergency');
assert_test(str_contains($htmlRoot, 'name="next_node" value="apk_emergency"'), 'Form No-JS memuat opsi menuju apk_emergency');
assert_test(str_contains($htmlRoot, 'name="next_node" value="otp_emergency"'), 'Form No-JS memuat opsi menuju otp_emergency');
assert_test(str_contains($htmlRoot, 'name="next_node" value="modus_menu"'), 'Form No-JS memuat opsi menuju modus_menu');
assert_test(str_contains($htmlRoot, 'name="_csrf"'), 'Form memuat token proteksi CSRF');
assert_test(!str_contains(strtolower($htmlRoot), 'jaminan aman') && !str_contains($htmlRoot, '>Aman<'), 'Halaman bebas jaminan kata "Aman"');

$csrfToken = $resRoot->csrfToken() ?? '';
assert_test(!empty($csrfToken), 'Token CSRF berhasil diekstrak dari respon');

// -------------------------------------------------------------------------
// [2] GET /asisten?node=trf_emergency — Resolusi Node Spesifik
// -------------------------------------------------------------------------
echo "\n[2] GET /asisten?node=trf_emergency (Resolusi Node Spesifik)\n";

$resTrf = $client->get('/asisten?node=trf_emergency');
$htmlTrf = $resTrf->body();

assert_test($resTrf->status() === 200, 'GET /asisten?node=trf_emergency menghasilkan HTTP 200 OK');
assert_test(str_contains($htmlTrf, 'Uang Terlanjur Ditransfer'), 'Node transfer memuat judul spesifik');
assert_test(str_contains($htmlTrf, 'name="next_node" value="trf_bca"'), 'Memuat opsi transfer bank BCA');
assert_test(str_contains($htmlTrf, 'name="next_node" value="trf_mandiri"'), 'Memuat opsi transfer bank Mandiri');

// -------------------------------------------------------------------------
// [3] GET /asisten?format=json — Format Respons JSON API
// -------------------------------------------------------------------------
echo "\n[3] GET /asisten?format=json (API Endpoint JSON)\n";

$resJson = $client->get('/asisten?format=json');
$rawJson = $resJson->body();
$dataJson = json_decode($rawJson, true);

assert_test($resJson->status() === 200, 'GET /asisten?format=json menghasilkan HTTP 200 OK');
assert_test(str_contains($resJson->header('Content-Type') ?? '', 'application/json'), 'Header Content-Type adalah application/json');
assert_test(is_array($dataJson) && ($dataJson['success'] ?? false) === true, 'JSON response memuat "success": true');
assert_test(isset($dataJson['node']['id']) && $dataJson['node']['id'] === 'root', 'JSON node root terkonfirmasi');
assert_test(isset($dataJson['node']['options']) && count($dataJson['node']['options']) === 4, 'Node root memuat 4 opsi');

// -------------------------------------------------------------------------
// [4] GET /asisten dengan Accept: application/json (Content Negotiation)
// -------------------------------------------------------------------------
echo "\n[4] GET /asisten dengan Accept: application/json\n";

$resNegotiate = $client->get('/asisten?node=apk_emergency', ['Accept' => 'application/json']);
$dataNegotiate = json_decode($resNegotiate->body(), true);

assert_test($resNegotiate->status() === 200, 'Content negotiation menghasilkan HTTP 200 OK');
assert_test(str_contains($resNegotiate->header('Content-Type') ?? '', 'application/json'), 'Respon dinegosiasi menjadi JSON');
assert_test(($dataNegotiate['node']['id'] ?? '') === 'apk_emergency', 'Node apk_emergency berhasil diambil via JSON negotiation');

// -------------------------------------------------------------------------
// [5] POST /asisten Penolakan CSRF
// -------------------------------------------------------------------------
echo "\n[5] POST /asisten Penolakan CSRF (Missing / Invalid Token)\n";

// Tanpa token CSRF
$resNoCsrf = $client->post('/asisten', [
    'current_node' => 'root',
    'next_node'    => 'trf_emergency',
]);
assert_test($resNoCsrf->status() === 303, 'POST tanpa CSRF token mengembalikan HTTP 303 Redirect');
assert_test(str_contains($resNoCsrf->header('Location') ?? '', '/asisten?error=csrf'), 'Redirect diarahkan ke /asisten?error=csrf');

// Token CSRF salah
$resBadCsrf = $client->post('/asisten', [
    '_csrf'        => 'invalid_csrf_token_scamgak',
    'current_node' => 'root',
    'next_node'    => 'trf_emergency',
]);
assert_test($resBadCsrf->status() === 303, 'POST dengan token CSRF salah mengembalikan HTTP 303 Redirect');
assert_test(str_contains($resBadCsrf->header('Location') ?? '', '/asisten?error=csrf'), 'Token palsu diarahkan ke /asisten?error=csrf');

// -------------------------------------------------------------------------
// [6] POST /asisten Transisi Sah (No-JS PRG Flow)
// -------------------------------------------------------------------------
echo "\n[6] POST /asisten Transisi Sah & Riwayat Sesi (No-JS PRG Flow)\n";

// Langkah 1: root -> trf_emergency
$resStep1 = $client->post('/asisten', [
    '_csrf'        => $csrfToken,
    'current_node' => 'root',
    'next_node'    => 'trf_emergency',
]);

assert_test($resStep1->status() === 303, 'Transisi sah menghasilkan HTTP 303 See Other');
assert_test($resStep1->header('Location') === '/asisten?node=trf_emergency', 'Location mengarah ke /asisten?node=trf_emergency');

// Ikuti redirect langkah 1
$resAfterStep1 = $client->get('/asisten?node=trf_emergency');
$htmlStep1 = $resAfterStep1->body();
assert_test($resAfterStep1->status() === 200, 'Mengakses halaman langkah 1 berhasil HTTP 200 OK');
assert_test(str_contains($htmlStep1, 'Riwayat Percakapan'), 'Riwayat navigasi tampil setelah transisi');
assert_test(str_contains($htmlStep1, 'mentransfer uang ke penipu'), 'Riwayat mencatat pilihan pengguna');

$csrfToken2 = $resAfterStep1->csrfToken() ?? $csrfToken;

// Langkah 2: trf_emergency -> trf_bca
$resStep2 = $client->post('/asisten', [
    '_csrf'        => $csrfToken2,
    'current_node' => 'trf_emergency',
    'next_node'    => 'trf_bca',
]);

assert_test($resStep2->status() === 303, 'Transisi langkah 2 menghasilkan HTTP 303');
assert_test($resStep2->header('Location') === '/asisten?node=trf_bca', 'Location mengarah ke /asisten?node=trf_bca');

// Ikuti redirect langkah 2
$resAfterStep2 = $client->get('/asisten?node=trf_bca');
$htmlStep2 = $resAfterStep2->body();
assert_test(str_contains($htmlStep2, 'Halo BCA'), 'Halaman memuat kontak darurat bank BCA');
assert_test(str_contains($htmlStep2, '1500888'), 'Nomor call center Halo BCA tertera');
assert_test(str_contains($htmlStep2, 'BCA'), 'Riwayat percakapan merekam pilihan bank');

// -------------------------------------------------------------------------
// [7] POST /asisten Transisi Ilegal / Tidak Sah
// -------------------------------------------------------------------------
echo "\n[7] POST /asisten Transisi Ilegal (Validasi Keamanan Transisi)\n";

$csrfToken3 = $resAfterStep2->csrfToken() ?? $csrfToken;

// Coba melompat langsung dari root ke trf_bca secara ilegal
$resIllegal = $client->post('/asisten', [
    '_csrf'        => $csrfToken3,
    'current_node' => 'root',
    'next_node'    => 'trf_bca', // Ilegal: harus melalui trf_emergency
]);

assert_test($resIllegal->status() === 303, 'Transisi ilegal menghasilkan HTTP 303 Redirect');
assert_test($resIllegal->header('Location') === '/asisten?node=root', 'Transisi ilegal dialihkan kembali ke current_node (root)');

// -------------------------------------------------------------------------
// [8] POST /asisten Aksi Reset (Mulai Ulang)
// -------------------------------------------------------------------------
echo "\n[8] POST /asisten Aksi Reset (Mulai Ulang)\n";

$resReset = $client->post('/asisten', [
    '_csrf'   => $csrfToken3,
    'action'  => 'reset',
]);

assert_test($resReset->status() === 303, 'Aksi reset menghasilkan HTTP 303');
assert_test($resReset->header('Location') === '/asisten', 'Aksi reset mengarahkan kembali ke /asisten');

$resAfterReset = $client->get('/asisten');
$htmlReset = $resAfterReset->body();
assert_test(!str_contains($htmlReset, 'Riwayat Percakapan'), 'Riwayat percakapan bersih setelah aksi reset');

// -------------------------------------------------------------------------
// [9] Pengujian Unit AssistantController & Procedural Wrappers
// -------------------------------------------------------------------------
echo "\n[9] Pengujian Unit Langsung AssistantController & Procedural Wrappers\n";

assert_test(class_exists(AssistantController::class), 'Class App\\Controllers\\AssistantController terdefinisi');
assert_test(method_exists(AssistantController::class, 'index'), 'Metode AssistantController::index() terdefinisi');
assert_test(method_exists(AssistantController::class, 'submit'), 'Metode AssistantController::submit() terdefinisi');
assert_test(function_exists('assistant_index'), 'Fungsi procedural assistant_index() terdefinisi');
assert_test(function_exists('assistant_submit'), 'Fungsi procedural assistant_submit() terdefinisi');
assert_test(function_exists('verify_csrf'), 'Fungsi verify_csrf() terdefinisi');

// -------------------------------------------------------------------------
// [10] POST /asisten Penolakan CSRF pada Pesan Teks Bebas
// -------------------------------------------------------------------------
echo "\n[10] POST /asisten Penolakan CSRF pada Pesan Teks Bebas (Missing / Invalid Token)\n";

$csrfClient = new DirectClient(PHP_BINARY);

$resNoCsrfText = $csrfClient->post('/asisten', [
    'current_node' => 'root',
    'user_message' => 'Saya baru saja mentransfer sejumlah uang ke penipu',
]);
assert_test($resNoCsrfText->status() === 303, 'Free-text POST tanpa token CSRF mengembalikan HTTP 303 Redirect');
assert_test(str_contains($resNoCsrfText->header('Location') ?? '', '/asisten?error=csrf'), 'Redirect diarahkan ke /asisten?error=csrf');

$resBadCsrfText = $csrfClient->post('/asisten', [
    '_csrf'        => 'invalid_csrf_free_text_token',
    'current_node' => 'root',
    'user_message' => 'Saya baru saja mentransfer sejumlah uang ke penipu',
]);
assert_test($resBadCsrfText->status() === 303, 'Free-text POST dengan token CSRF salah mengembalikan HTTP 303 Redirect');
assert_test(str_contains($resBadCsrfText->header('Location') ?? '', '/asisten?error=csrf'), 'Token palsu diarahkan ke /asisten?error=csrf');

// -------------------------------------------------------------------------
// [11] POST /asisten Curhat Korban Transfer BCA via HTML Form (PRG 303)
// -------------------------------------------------------------------------
echo "\n[11] POST /asisten Curhat Korban Transfer BCA via HTML Form (PRG 303 & History View)\n";

$ftClient = new DirectClient(PHP_BINARY);
$csrfFt = $ftClient->getCsrfToken('/asisten');

$resHtmlBca = $ftClient->post('/asisten', [
    '_csrf'        => $csrfFt,
    'current_node' => 'root',
    'user_message' => 'Saya baru saja transfer uang ke penipu lewat rekening BCA',
]);

assert_test($resHtmlBca->status() === 303, 'POST user_message transfer BCA menghasilkan HTTP 303 See Other');
assert_test($resHtmlBca->header('Location') === '/asisten?node=trf_bca', 'Redirect diarahkan tepat ke /asisten?node=trf_bca');

$resAfterBca = $ftClient->get('/asisten?node=trf_bca');
$htmlBca = $resAfterBca->body();
assert_test($resAfterBca->status() === 200, 'GET /asisten?node=trf_bca menghasilkan HTTP 200 OK');
assert_test(str_contains($htmlBca, 'transfer uang ke penipu lewat rekening BCA'), 'Halaman memuat teks pesan pengguna dalam riwayat percakapan');
assert_test(str_contains($htmlBca, 'Halo BCA'), 'Halaman memuat kontak darurat Halo BCA');
assert_test(str_contains($htmlBca, '1500888'), 'Halaman memuat nomor call center resmi BCA 1500888');

// -------------------------------------------------------------------------
// [12] POST /asisten Pesan Scam Tempelan via JSON Negotiation
// -------------------------------------------------------------------------
echo "\n[12] POST /asisten Pesan Scam Tempelan via JSON Negotiation (HTTP 200 & Extracted Entities)\n";

$jsonClient = new DirectClient(PHP_BINARY);
$csrfJson = $jsonClient->getCsrfToken('/asisten');

$scamPasted = 'Selamat Anda menang undian 100jt cek link https://bit.ly/klaim-bca atau hubungi 08123456789 transfer rek BCA 1234567890';
$resScamJson = $jsonClient->post('/asisten?format=json', [
    '_csrf'        => $csrfJson,
    'current_node' => 'root',
    'user_message' => $scamPasted,
]);

assert_test($resScamJson->status() === 200, 'POST user_message JSON format menghasilkan HTTP 200 OK');
assert_test(str_contains($resScamJson->header('Content-Type') ?? '', 'application/json'), 'Header Content-Type respon adalah application/json');

$dataScam = json_decode($resScamJson->body(), true);
assert_test(is_array($dataScam) && ($dataScam['success'] ?? false) === true, 'Payload JSON memuat success = true');
assert_test(isset($dataScam['node'], $dataScam['turn']), 'Payload JSON memuat objek node dan turn');
assert_test(!empty($dataScam['node']['entities']), 'Entitas berhasil diekstraksi pada objek node');
assert_test(!empty($dataScam['node']['entities']['urls']), 'Entitas tautan berbahaya terdeteksi');
assert_test(!empty($dataScam['node']['entities']['phones']), 'Entitas nomor telepon pengirim terdeteksi');
assert_test(!empty($dataScam['node']['entities']['accounts']), 'Entitas nomor rekening terdeteksi');
assert_test(!empty($dataScam['node']['action_card']), 'Objek node memuat action card kontak pengaduan/verifikasi');
assert_test(($dataScam['turn']['user_text'] ?? '') === $scamPasted, 'Objek turn memuat teks pesan pengguna secara utuh');
assert_test(!empty($dataScam['turn']['bot_messages']), 'Objek turn memuat pesan tanggapan bot');
assert_test(isset($dataScam['turn']['created_at']) && is_int($dataScam['turn']['created_at']), 'Turn memiliki timestamp created_at');

// -------------------------------------------------------------------------
// [13] POST /asisten Sapaan Ramah / Teks Ambigu (Tetap di Node Saat Ini)
// -------------------------------------------------------------------------
echo "\n[13] POST /asisten Sapaan Ramah / Teks Ambigu (Tetap di Node Saat Ini)\n";

$resGreetJson = $jsonClient->post('/asisten', [
    '_csrf'        => $csrfJson,
    'current_node' => 'root',
    'user_message' => 'Halo selamat pagi asisten',
], ['Accept' => 'application/json']);

assert_test($resGreetJson->status() === 200, 'POST sapaan ramah dengan Accept: application/json menghasilkan HTTP 200 OK');
$dataGreet = json_decode($resGreetJson->body(), true);
assert_test(is_array($dataGreet) && ($dataGreet['success'] ?? false) === true, 'Respon JSON sapaan memuat success = true');
assert_test(($dataGreet['node']['node_id'] ?? '') === 'root', 'Sapaan ramah mempertahankan posisi pada node root');
assert_test(!empty($dataGreet['node']['bot_messages']), 'Bot memberikan pesan sambutan bersahabat');
assert_test(!empty($dataGreet['node']['options']), 'Opsi cepat tetap disediakan untuk memandu pengguna');

// -------------------------------------------------------------------------
// [14] Multi-turn History Persistence (Kombinasi Pesan Teks Bebas & Pilihan Opsi)
// -------------------------------------------------------------------------
echo "\n[14] Multi-turn History Persistence (Kombinasi Pesan Teks Bebas & Pilihan Opsi)\n";

$flowClient = new DirectClient(PHP_BINARY);
$csrfFlow = $flowClient->getCsrfToken('/asisten');

// Turn 1: Free-text kronologi APK
$resTurn1 = $flowClient->post('/asisten', [
    '_csrf'        => $csrfFlow,
    'current_node' => 'root',
    'user_message' => 'kemarin saya tidak sengaja mengunduh file surat undangan pernikahan apk',
]);
assert_test($resTurn1->status() === 303, 'Turn 1 (Free-text APK) menghasilkan HTTP 303');
assert_test($resTurn1->header('Location') === '/asisten?node=apk_emergency', 'Turn 1 mengarahkan ke apk_emergency');

$resFollow1 = $flowClient->get('/asisten?node=apk_emergency');
$csrfFlow2 = $resFollow1->csrfToken() ?? $csrfFlow;

// Turn 2: Pilihan Opsi tombol dari apk_emergency menuju trf_emergency
$resTurn2 = $flowClient->post('/asisten', [
    '_csrf'        => $csrfFlow2,
    'current_node' => 'apk_emergency',
    'next_node'    => 'trf_emergency',
]);
assert_test($resTurn2->status() === 303, 'Turn 2 (Option Click) menghasilkan HTTP 303');
assert_test($resTurn2->header('Location') === '/asisten?node=trf_emergency', 'Turn 2 mengarahkan ke trf_emergency');

$resFollow2 = $flowClient->get('/asisten?node=trf_emergency');
$csrfFlow3 = $resFollow2->csrfToken() ?? $csrfFlow;

// Turn 3: Free-text curhat rekening bank Mandiri
$resTurn3 = $flowClient->post('/asisten', [
    '_csrf'        => $csrfFlow3,
    'current_node' => 'trf_emergency',
    'user_message' => 'saya baru saja transfer uang ke rekening mandiri penipu',
]);
assert_test($resTurn3->status() === 303, 'Turn 3 (Free-text Mandiri) menghasilkan HTTP 303');
assert_test($resTurn3->header('Location') === '/asisten?node=trf_mandiri', 'Turn 3 mengarahkan ke trf_mandiri');

// Verifikasi persistensi riwayat multi-turn pada halaman akhir
$resFinal = $flowClient->get('/asisten?node=trf_mandiri');
$htmlFinal = $resFinal->body();
assert_test($resFinal->status() === 200, 'GET /asisten?node=trf_mandiri menghasilkan HTTP 200 OK');
assert_test(str_contains($htmlFinal, 'surat undangan pernikahan apk'), 'Riwayat sesi menyimpan teks Turn 1 (APK)');
assert_test(str_contains($htmlFinal, 'transfer uang ke rekening mandiri penipu'), 'Riwayat sesi menyimpan teks Turn 3 (Mandiri)');
assert_test(str_contains($htmlFinal, 'Mandiri Call') || str_contains($htmlFinal, '14000'), 'Halaman akhir menampilkan hotline darurat Bank Mandiri');

// -------------------------------------------------------------------------
// [15] Reset Clears Multi-turn Free-text History
// -------------------------------------------------------------------------
echo "\n[15] Reset Clears Multi-turn Free-text History\n";

$csrfReset = $resFinal->csrfToken() ?? $csrfFlow;
$resResetMulti = $flowClient->post('/asisten', [
    '_csrf'   => $csrfReset,
    'action'  => 'reset',
]);
assert_test($resResetMulti->status() === 303, 'Aksi reset multi-turn menghasilkan HTTP 303');
assert_test($resResetMulti->header('Location') === '/asisten', 'Reset mengarahkan ke /asisten');

$resAfterResetMulti = $flowClient->get('/asisten');
$htmlAfterResetMulti = $resAfterResetMulti->body();
assert_test(!str_contains($htmlAfterResetMulti, 'Riwayat Percakapan'), 'Label Riwayat Percakapan hilang setelah reset');
assert_test(!str_contains($htmlAfterResetMulti, 'surat undangan pernikahan apk'), 'Riwayat Turn 1 terhapus dari sesi');
assert_test(!str_contains($htmlAfterResetMulti, 'rekening mandiri'), 'Riwayat Turn 3 terhapus dari sesi');

// -------------------------------------------------------------------------
// [16] Navigasi Lintas Menu Navbar (GET /asisten Tanpa Query Param) Mempertahankan Sesi
// -------------------------------------------------------------------------
echo "\n[16] Navigasi Lintas Menu Navbar (/asisten Tanpa Query Param) Mempertahankan Sesi & Node Aktif\n";

$navClient = new DirectClient(PHP_BINARY);
$csrfNav = $navClient->getCsrfToken('/asisten');

// Langkah 1: Berinteraksi dengan Asisten (curhat transfer BCA)
$resNavTurn = $navClient->post('/asisten', [
    '_csrf'        => $csrfNav,
    'current_node' => 'root',
    'user_message' => 'tolong saya sudah transfer 5 juta ke penipu bca',
]);
assert_test($resNavTurn->status() === 303, 'Interaksi awal berhasil redirect 303');
assert_test(str_contains($resNavTurn->header('Location') ?? '', '/asisten'), 'Target redirect mengarah ke asisten');

// Langkah 2: Simulasi pengguna berpindah ke navbar lain (mis. Beranda '/' dan Panduan '/panduan')
$resNavHome = $navClient->get('/');
assert_test($resNavHome->status() === 200, 'Pengguna membuka navbar Beranda (GET /) dengan sukses');

$resNavPanduan = $navClient->get('/panduan');
assert_test($resNavPanduan->status() === 200, 'Pengguna membuka navbar Panduan (GET /panduan) dengan sukses');

// Langkah 3: Pengguna kembali mengklik navbar "Pusat Darurat" (GET /asisten murni tanpa ?node=)
$resNavBack = $navClient->get('/asisten');
$htmlNavBack = $resNavBack->body();

assert_test($resNavBack->status() === 200, 'Kembali ke Pusat Darurat (GET /asisten) menghasilkan HTTP 200 OK');
assert_test(str_contains($htmlNavBack, 'Riwayat Percakapan'), 'Riwayat percakapan tetap tersimpan dan ditampilkan saat kembali dari menu lain');
assert_test(str_contains($htmlNavBack, 'tolong saya sudah transfer 5 juta ke penipu bca'), 'Pesan curhat pengguna tersimpan utuh di riwayat');
assert_test(str_contains($htmlNavBack, 'Halo BCA') || str_contains($htmlNavBack, '1500888'), 'Instruksi kontak darurat perbankan tetap aktif');
assert_test(!str_contains($htmlNavBack, 'Halo! Saya Asisten Panduan Tanggap Darurat'), 'Pesan sambutan root tidak diduplikasi di akhir percakapan');
assert_test(str_contains($htmlNavBack, 'name="current_node" value="trf_bca"'), 'Hidden input current_node mempertahankan node aktif (trf_bca) bukan tereset ke root');

echo "\n========================================================================\n";
echo "RINGKASAN UJI: {$passed} PASS, {$failed} FAIL\n";
echo "========================================================================\n";

exit($failed > 0 ? 1 : 0);
