<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

// Ekstensi PHP yang dibutuhkan (aktif secara bawaan di XAMPP/Laragon)
foreach (['mbstring', 'pdo', 'session'] as $ext) {
    if (!extension_loaded($ext)) {
        http_response_code(500);
        exit("Ekstensi PHP '{$ext}' belum aktif. Aktifkan di php.ini lalu muat ulang.");
    }
}

// Autoloader native (tanpa Composer): App\Controllers\HomeController -> app/controllers/HomeController.php
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $parts = explode('\\', substr($class, strlen($prefix)));
    $file = array_pop($parts);
    $dir = $parts ? strtolower(implode('/', $parts)) . '/' : '';
    $path = BASE_PATH . '/app/' . $dir . $file . '.php';
    if (is_file($path)) {
        require $path;
    }
});

require BASE_PATH . '/app/helpers/env.php';
require BASE_PATH . '/app/helpers/sanitize.php';
require BASE_PATH . '/app/helpers/mask.php';
require BASE_PATH . '/app/helpers/BotShield.php';
require BASE_PATH . '/app/helpers/csrf.php';
require BASE_PATH . '/app/helpers/icons.php';
require BASE_PATH . '/app/helpers/flash.php';
require BASE_PATH . '/app/helpers/pagination.php';
require BASE_PATH . '/app/helpers/ui.php';
require BASE_PATH . '/app/helpers/RateLimiter.php';
require BASE_PATH . '/app/helpers/FileValidator.php';
require BASE_PATH . '/app/helpers/AdminGatekeeper.php';
require BASE_PATH . '/app/helpers/assistant.php';

load_env(BASE_PATH . '/.env');

$debug = filter_var(env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN);
error_reporting(E_ALL);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', storage_dir('php-error.log'));

// Batasi backtracking regex (perlindungan ReDoS untuk aturan yang bisa diubah admin)
ini_set('pcre.backtrack_limit', '200000');

if (PHP_SAPI !== 'cli') {
    $useDbSession = env('VERCEL') !== null || env('SESSION_DRIVER') === 'database';
    if ($useDbSession && config('app')['db_enabled']) {
        session_set_save_handler(new \App\Helpers\DbSessionHandler(), true);
    } else {
        // Gunakan direktori sesi lokal proyek agar tidak gagal izin pada path default sistem
        $sessionPath = BASE_PATH . '/storage/sessions';
        if (!is_dir($sessionPath)) {
            @mkdir($sessionPath, 0777, true);
        }
        if (is_dir($sessionPath)) {
            session_save_path($sessionPath);
        }
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';

    // Sesi aman (strict mode mencegah session fixation)
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $isHttps,
    ]);
    // Inisialisasi sesi dengan toleransi terhadap berkas sesi korup di disk
    if (session_status() === PHP_SESSION_NONE) {
        $started = @session_start();
        // Jika decode gagal atau sesi dihancurkan PHP, buat ID sesi baru yang bersih
        if (!$started || session_status() === PHP_SESSION_NONE) {
            session_id(session_create_id());
            @session_start();
        }
    }

    \App\Helpers\Auth::boot();
}

// Kesalahan tak terduga: catat di log, tampilkan pesan umum (detail hanya saat APP_DEBUG=true)
set_exception_handler(static function (Throwable $e) use ($debug): void {
    error_log((string) $e);
    if (!headers_sent()) {
        http_response_code(500);
    }
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, ($debug ? (string) $e : 'Kesalahan: ' . $e->getMessage()) . "\n");
        return;
    }
    if ($e instanceof PDOException && !$debug) {
        http_response_code(503);
        echo 'Layanan akun dan panel sedang tidak tersedia (database tidak dapat dihubungi). '
           . 'Pengecekan pesan di beranda tetap bisa dipakai. Silakan coba lagi nanti.';
        return;
    }
    echo $debug ? '<pre>' . htmlspecialchars((string) $e, ENT_QUOTES, 'UTF-8') . '</pre>'
                : 'Terjadi kesalahan pada server. Silakan coba lagi nanti.';
});

if (PHP_SAPI !== 'cli') {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self'; script-src 'self'; base-uri 'self'; form-action 'self'");
}
