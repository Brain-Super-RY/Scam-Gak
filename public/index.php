<?php

declare(strict_types=1);

if (PHP_SAPI === 'cli-server') {
    $urlPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    if (is_string($urlPath) && $urlPath !== '/' && is_file(__DIR__ . $urlPath)) {
        $ext = strtolower(pathinfo($urlPath, PATHINFO_EXTENSION));
        if ($ext === 'css' || $ext === 'js') {
            header('Cache-Control: no-cache, no-store, must-revalidate');
            header('Pragma: no-cache');
            header('Expires: 0');
            header('Content-Type: ' . ($ext === 'css' ? 'text/css; charset=utf-8' : 'application/javascript; charset=utf-8'));
            readfile(__DIR__ . $urlPath);
            exit;
        }
        return false;
    }
}

require __DIR__ . '/../app/bootstrap.php';

use App\Controllers\AccountController;
use App\Controllers\AdminAuthController;
use App\Controllers\AdminCheckController;
use App\Controllers\AdminController;
use App\Controllers\AdminDatasetController;
use App\Controllers\AdminManageController;
use App\Controllers\AdminRuleController;
use App\Controllers\AdminSurveyController;
use App\Controllers\AdminUserController;
use App\Controllers\AssistantController;
use App\Controllers\AuthController;
use App\Controllers\CheckController;
use App\Controllers\HomeController;
use App\Controllers\PageController;
use App\Controllers\SurveyController;
use App\Core\Router;
use App\Core\View;
use App\Helpers\AdminGatekeeper;
use App\Helpers\BotShield;
use App\Helpers\FileValidator;
use App\Helpers\RateLimiter;

// Proteksi DDoS & Rate Limiting: batasi maksimal 120 request per menit per IP
RateLimiter::guard(120, 60);

// Proteksi Bot & Honeypot Trap: cegah bot otomatis di semua request & form
BotShield::guard();

// Proteksi Ukuran Upload File: tolak request yang melebihi batas 25 MB
if (!RateLimiter::checkUploadLimit(25 * 1024 * 1024)) {
    http_response_code(413);
    exit('Ukuran berkas yang diunggah melebihi batas maksimal 25 MB.');
}

// Proteksi Upload CVE & Polyglot: Pindai seluruh berkas unggahan dari kode jahat tertanam
FileValidator::guardAllUploads(25 * 1024 * 1024);

$router = new Router();

// Publik
$router->get('/', [HomeController::class, 'index']);
$router->post('/periksa', [CheckController::class, 'store']);
$router->post('/api/ocr', [CheckController::class, 'ocr']);
$router->get('/hasil', [CheckController::class, 'show']);
$router->post('/umpan-balik', [CheckController::class, 'feedback']);
$router->get('/panduan', [PageController::class, 'guide']);
$router->get('/panduan/formulir-bap.pdf', [PageController::class, 'downloadBapPdf']);
$router->get('/asisten', [AssistantController::class, 'index']);
$router->post('/asisten', [AssistantController::class, 'submit']);
$router->get('/tentang', [PageController::class, 'about']);
$router->get('/survei', [SurveyController::class, 'show']);
$router->post('/survei', [SurveyController::class, 'store']);

// Panel customer (opsional, butuh DB)
$router->get('/daftar', [AuthController::class, 'showRegister']);
$router->post('/daftar', [AuthController::class, 'register']);
$router->get('/masuk', [AuthController::class, 'showLogin']);
$router->post('/masuk', [AuthController::class, 'login']);
$router->post('/keluar', [AuthController::class, 'logout']);
$router->get('/akun', [AccountController::class, 'index']);
$router->get('/akun/riwayat/{id}', [AccountController::class, 'show']);
$router->post('/akun/riwayat/{id}/hapus', [AccountController::class, 'destroy']);
$router->post('/akun/riwayat/hapus-semua', [AccountController::class, 'destroyAll']);
$router->get('/akun/pengaturan', [AccountController::class, 'settings']);
$router->post('/akun/pengaturan/profil', [AccountController::class, 'updateProfile']);
$router->post('/akun/pengaturan/sandi', [AccountController::class, 'changePassword']);
$router->post('/akun/pengaturan/hapus', [AccountController::class, 'deleteAccount']);

// Gerbang Rahasia (Secret Knock Portal)
$router->get('/pintu-rahasia', [AdminAuthController::class, 'secretKnock']);

$adm = '/' . AdminGatekeeper::path();

// Panel admin (butuh DB; semua controller admin memaksa login di konstruktor)
$router->get($adm . '/masuk', [AdminAuthController::class, 'showLogin']);
$router->post($adm . '/masuk', [AdminAuthController::class, 'login']);
$router->post($adm . '/keluar', [AdminAuthController::class, 'logout']);
$router->get($adm, [AdminController::class, 'dashboard']);
$router->get($adm . '/sandi', [AdminController::class, 'password']);
$router->post($adm . '/sandi', [AdminController::class, 'changePassword']);

$router->get($adm . '/aturan', [AdminRuleController::class, 'index']);
$router->get($adm . '/aturan/baru', [AdminRuleController::class, 'create']);
$router->post($adm . '/aturan/simpan', [AdminRuleController::class, 'store']);
$router->get($adm . '/aturan/{id}/ubah', [AdminRuleController::class, 'edit']);
$router->post($adm . '/aturan/{id}/simpan', [AdminRuleController::class, 'update']);
$router->post($adm . '/aturan/{id}/toggle', [AdminRuleController::class, 'toggle']);
$router->post($adm . '/aturan/{id}/hapus', [AdminRuleController::class, 'destroy']);
$router->get($adm . '/uji', [AdminRuleController::class, 'playground']);
$router->post($adm . '/uji', [AdminRuleController::class, 'playground']);

$router->get($adm . '/dataset', [AdminDatasetController::class, 'index']);
$router->get($adm . '/dataset/baru', [AdminDatasetController::class, 'create']);
$router->get($adm . '/dataset/ekspor', [AdminDatasetController::class, 'export']);
$router->post($adm . '/dataset/simpan', [AdminDatasetController::class, 'store']);
$router->get($adm . '/dataset/{id}/ubah', [AdminDatasetController::class, 'edit']);
$router->post($adm . '/dataset/{id}/simpan', [AdminDatasetController::class, 'update']);
$router->post($adm . '/dataset/{id}/hapus', [AdminDatasetController::class, 'destroy']);

$router->get($adm . '/cek', [AdminCheckController::class, 'index']);
$router->get($adm . '/cek/ekspor', [AdminCheckController::class, 'export']);

$router->get($adm . '/survei', [AdminSurveyController::class, 'index']);
$router->get($adm . '/survei/ekspor', [AdminSurveyController::class, 'export']);
$router->post($adm . '/survei/{id}/hapus', [AdminSurveyController::class, 'destroy']);

$router->get($adm . '/pengguna', [AdminUserController::class, 'index']);
$router->post($adm . '/pengguna/{id}/toggle', [AdminUserController::class, 'toggle']);
$router->post($adm . '/pengguna/{id}/reset', [AdminUserController::class, 'resetPassword']);
$router->post($adm . '/pengguna/{id}/hapus', [AdminUserController::class, 'destroy']);

// Manajemen multi-admin
$router->get($adm . '/kelola-admin', [AdminManageController::class, 'index']);
$router->get($adm . '/kelola-admin/baru', [AdminManageController::class, 'create']);
$router->post($adm . '/kelola-admin/simpan', [AdminManageController::class, 'store']);
$router->get($adm . '/kelola-admin/{id}/ubah', [AdminManageController::class, 'edit']);
$router->post($adm . '/kelola-admin/{id}/simpan', [AdminManageController::class, 'update']);
$router->post($adm . '/kelola-admin/{id}/toggle', [AdminManageController::class, 'toggle']);
$router->post($adm . '/kelola-admin/{id}/hapus', [AdminManageController::class, 'destroy']);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// Proteksi Gerbang Rahasia Panel Admin (Stealth Mode)
AdminGatekeeper::guard($path);

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $path);
