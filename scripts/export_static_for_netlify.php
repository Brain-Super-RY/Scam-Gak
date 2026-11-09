<?php

declare(strict_types=1);

/**
 * Generator Ekspor Halaman Statis untuk Netlify Deployment (Jamstack Mode).
 *
 * Merender seluruh view semantik MVC Scam Gak? menjadi file HTML statis berstandar
 * WCAG AA, bebas inline style/script (Strict CSP), dan siap disajikan via Netlify CDN
 * terhubung dengan Supabase Edge Functions.
 */

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\View;

function exportView(string $view, array $data, string $outputPath, string $reqUri = '/', string $layout = 'layout'): void
{
    $_SERVER['REQUEST_URI'] = $reqUri;
    $data['appName'] = config('app')['name'];

    ob_start();
    extract($data, EXTR_SKIP);
    require BASE_PATH . '/app/views/' . $view . '.php';
    $content = (string) ob_get_clean();

    ob_start();
    require BASE_PATH . '/app/views/' . $layout . '.php';
    $html = (string) ob_get_clean();

    // Pastikan folder tujuan ada
    $dir = dirname($outputPath);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    file_put_contents($outputPath, $html);
    echo "✓ Diekspor: {$outputPath} (" . strlen($html) . " bytes)\n";
}

echo "=== Memulai Ekspor Halaman Statis Scam Gak? untuk Netlify ===\n\n";

// 1. Beranda / Cek Pesan
exportView('home', [
    'title'      => 'Ini scam gak?',
    'maxInput'   => config('app')['max_input'],
    'dbEnabled'  => false,
    'oldMessage' => '',
], BASE_PATH . '/public/index.html', '/');

// 2. Panduan Cepat
exportView('guide', [
    'title' => 'Saya sudah tertipu, harus apa?',
], BASE_PATH . '/public/panduan.html', '/panduan');

// 3. Tentang
exportView('about', [
    'title'     => 'Tentang',
    'dbEnabled' => false,
], BASE_PATH . '/public/tentang.html', '/tentang');

// 4. Pusat Bantuan Darurat Asisten
exportView('assistant', [
    'title'   => 'Asisten Panduan Darurat',
    'node'    => assistant_resolve_node('root'),
    'history' => [],
], BASE_PATH . '/public/asisten.html', '/asisten');

// 5. Survei SUS
$surveyAnswers = [];
for ($i = 1; $i <= 10; $i++) {
    $surveyAnswers[$i] = 0;
}
exportView('survey', [
    'title'     => 'Kuesioner Kemudahan Penggunaan (SUS)',
    'values'    => [
        'user_group' => '',
        'age_range'  => '',
        'answers'    => $surveyAnswers,
        'consent'    => false,
    ],
    'errors'    => [],
    'doneScore' => null,
], BASE_PATH . '/public/survei.html', '/survei');

// 6. Hasil Analisis (Default Template / Ready for Client Hydration)
$defaultResult = [
    'id' => 1,
    'score' => 0,
    'level' => 'low',
    'label' => 'Belum ditemukan tanda scam',
    'modus_label' => '',
    'modus_steps' => [],
    'flags' => [],
    'entities' => [
        'urls' => [],
        'phones' => [],
        'accounts' => [],
        'rekening' => [],
    ],
];
$defaultLevel = [
    'label' => 'Belum ditemukan tanda scam',
    'summary' => 'Belum ditemukan pola penipuan umum pada teks yang diperiksa. Tetap berhati-hati dan jangan pernah membagikan kode OTP atau PIN kepada siapa pun.',
    'icon' => 'check-circle',
    'steps' => [
        'Tetap waspada dan jangan bagikan data perbankan (OTP, PIN, Password).',
        'Verifikasi keaslian kontak melalui saluran resmi instansi terkait.',
        'Jika mencurigakan, segera konsultasikan melalui Pusat Darurat Scam Gak.'
    ],
];

exportView('result', [
    'title'     => 'Hasil Analisis',
    'result'    => $defaultResult,
    'level'     => $defaultLevel,
    'dbEnabled' => false,
    'loggedIn'  => false,
], BASE_PATH . '/public/hasil.html', '/hasil');

// 7. Halaman Stealth 404 Not Found (Sesuai AdminGatekeeper)
exportView('404', [
    'title'   => 'Halaman tidak ditemukan',
    'appName' => config('app')['name'],
], BASE_PATH . '/public/404.html', '/404');

// 8. Masuk Akun Pengguna (/masuk)
exportView('auth/login', [
    'title'     => 'Masuk',
    'dbEnabled' => false,
], BASE_PATH . '/public/masuk.html', '/masuk');

// 9. Daftar Akun Pengguna (/daftar)
exportView('auth/register', [
    'title'     => 'Daftar Akun',
    'errors'    => [],
    'old'       => '',
    'old_email' => '',
    'dbEnabled' => false,
], BASE_PATH . '/public/daftar.html', '/daftar');

echo "\nSemua halaman statis berhasil diekspor ke folder public/!\n";
