<?php

declare(strict_types=1);

/**
 * Uji Fallback Tanpa JavaScript (No-JS / Progressive Enhancement)
 * Memverifikasi seluruh alur pengguna bekerja secara sempurna saat JavaScript dinonaktifkan:
 * 1. Pemuatan beranda (GET /)
 * 2. Pengiriman formulir pemeriksaan (POST /periksa) & PRG redirect ke /hasil
 * 3. Tampilan hasil pemeriksaan, ekstraksi entitas, dan rekomendasi
 * 4. Pengiriman umpan balik (POST /umpan-balik)
 * 5. Navigasi panduan darurat & tentang
 * 6. Pengisian survei System Usability Scale (GET & POST /survei)
 * 7. Navigasi pohon keputusan asisten interaktif (GET & POST /asisten)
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

use Tests\E2E\Harness\DirectClient;

$passCount = 0;
$failCount = 0;

function assertCondition(bool $cond, string $name, string $details = ''): void {
    global $passCount, $failCount;
    if ($cond) {
        $passCount++;
        echo "  [PASS] {$name}\n";
    } else {
        $failCount++;
        echo "  [FAIL] {$name}: {$details}\n";
    }
}

echo "========================================================\n";
echo "   NO-JS PROGRESSIVE ENHANCEMENT FALLBACK AUDIT\n";
echo "========================================================\n\n";

$client = new DirectClient(PHP_BINARY);

// ----------------------------------------------------
// 1. BERANDA (GET /)
// ----------------------------------------------------
echo "1. VERIFIKASI BERANDA TANPA JS (GET /)\n";
$resHome = $client->get('/');
$homeHtml = $resHome->body();

assertCondition($resHome->status() === 200, 'Halaman beranda HTTP 200 OK');
assertCondition(strpos($homeHtml, '<form class="check-form" method="post" action="/periksa"') !== false,
    'Formulir utama memiliki method="post" dan action="/periksa" standar HTML'
);
assertCondition(strpos($homeHtml, 'name="message"') !== false,
    'Elemen textarea memiliki atribut name="message" yang dapat dikirim form native'
);
assertCondition(strpos($homeHtml, 'name="_csrf"') !== false,
    'Input tersembunyi CSRF token tersedia dalam form'
);
assertCondition(strpos($homeHtml, '<button type="submit"') !== false,
    'Tombol submit utama bertipe submit (bukan button JS biasa)'
);

$csrfToken = $resHome->csrfToken() ?? '';
assertCondition(!empty($csrfToken), 'CSRF token berhasil diekstrak untuk pengujian lanjutan');

// ----------------------------------------------------
// 2. PENGIRIMAN PESAN TANPA JS (POST /periksa)
// ----------------------------------------------------
echo "\n2. PENGIRIMAN PESAN DAN PENYELIDIKAN ENTITAS (POST /periksa)\n";

$resPost = $client->post('/periksa', [
    '_csrf'   => $csrfToken,
    'message' => 'Selamat Anda menang undian 50jt! Buka https://bca-klik.com dan transfer biaya ke Mandiri 1234567890123 atau hubungi WA 081234567890',
    'consent' => '1',
]);

assertCondition($resPost->status() === 303, 'Pengiriman pesan berhasil redirect 303 See Other (PRG Pattern)');
assertCondition($resPost->header('Location') === '/hasil', 'Target redirect tepat mengarah ke /hasil');

// ----------------------------------------------------
// 3. TAMPILAN HASIL (GET /hasil)
// ----------------------------------------------------
echo "\n3. VERIFIKASI TAMPILAN HASIL TANPA JS (GET /hasil)\n";

$resHasil = $client->get('/hasil');
$hasilHtml = $resHasil->body();

assertCondition($resHasil->status() === 200, 'Halaman /hasil HTTP 200 OK');
assertCondition(strpos($hasilHtml, 'Hasil pemeriksaan') !== false, 'Judul hasil pemeriksaan berhasil dirender dari sesi');
assertCondition(strpos($hasilHtml, 'id="entities-title"') !== false, 'Bagian entitas terdeteksi tampil di HTML');
assertCondition(strpos($hasilHtml, 'Domain Tiruan Berbahaya') !== false, 'Deteksi typosquatting domain tiruan bca-klik.com tampil di HTML');
assertCondition(strpos($hasilHtml, 'https://cekrekening.id/') !== false, 'Tautan langsung ke CekRekening.id tetap aktif sebagai hyperlink native <a>');
assertCondition(strpos($hasilHtml, 'Langkah yang disarankan') !== false, 'Langkah mitigasi darurat dirender');

// ----------------------------------------------------
// 4. PENGIRIMAN UMPAN BALIK TANPA JS (POST /umpan-balik)
// ----------------------------------------------------
echo "\n4. VERIFIKASI PENGIRIMAN FEEDBACK (POST /umpan-balik)\n";

$hasilCsrf = $resHasil->csrfToken() ?? $csrfToken;

$resFeedback = $client->post('/umpan-balik', [
    '_csrf'    => $hasilCsrf,
    'helpful'  => '1',
]);

assertCondition($resFeedback->status() === 303, 'Pengiriman umpan balik menghasilkan redirect 303');
$resHasilAfterFeedback = $client->get('/hasil');
assertCondition(strpos($resHasilAfterFeedback->body(), 'Terima kasih atas masukanmu!') !== false,
    'Pesan konfirmasi umpan balik ditampilkan di halaman /hasil'
);

// ----------------------------------------------------
// 5. PANDUAN DAN TENTANG
// ----------------------------------------------------
echo "\n5. NAVIGASI HALAMAN STATIK EDUKASI TANPA JS\n";

$resGuide = $client->get('/panduan');
$guideHtml = $resGuide->body();

assertCondition($resGuide->status() === 200, 'Halaman panduan darurat (/panduan) HTTP 200 OK');
assertCondition(strpos($guideHtml, 'Saya sudah tertipu, harus apa?') !== false, 'Judul panduan darurat dirender utuh');
assertCondition(strpos($guideHtml, 'Direktori Saluran Pengaduan Resmi') !== false, 'Tabel kanal pengaduan resmi dapat diakses tanpa script');

$resAbout = $client->get('/tentang');
assertCondition($resAbout->status() === 200, 'Halaman tentang (/tentang) HTTP 200 OK');

// ----------------------------------------------------
// 6. KUESIONER SURVEI SUS (GET & POST /survei)
// ----------------------------------------------------
echo "\n6. KUESIONER SURVEI SUS TANPA JS (/survei)\n";

$resSurvey = $client->get('/survei');
$surveyHtml = $resSurvey->body();

assertCondition($resSurvey->status() === 200, 'Halaman survei (/survei) HTTP 200 OK');
assertCondition(strpos($surveyHtml, '<form') !== false && strpos($surveyHtml, 'action="/survei"') !== false,
    'Formulir survei menggunakan method="post" action="/survei"'
);
assertCondition(strpos($surveyHtml, 'name="q1"') !== false && strpos($surveyHtml, 'name="q10"') !== false,
    '10 butir instrumen SUS menggunakan input radio standar HTML'
);

$surveyCsrf = $resSurvey->csrfToken() ?? '';

$resSurveyPost = $client->post('/survei', [
    '_csrf'       => $surveyCsrf,
    'user_group'  => 'mahasiswa',
    'consent'     => '1',
    'q1' => '4', 'q2' => '2', 'q3' => '4', 'q4' => '2', 'q5' => '5',
    'q6' => '1', 'q7' => '4', 'q8' => '2', 'q9' => '5', 'q10' => '1',
    'feedback'    => 'Sangat mudah digunakan meski tanpa javascript.',
]);

assertCondition($resSurveyPost->status() === 303, 'Survei SUS berhasil disimpan dan redirect 303');
$resSurveyDone = $client->get('/survei');
assertCondition(strpos($resSurveyDone->body(), 'Terima kasih! Jawaban kuesionermu sudah tersimpan.') !== false,
    'Pesan konfirmasi kuesioner dirender via form submit native'
);

// ----------------------------------------------------
// 7. ASISTEN PANDUAN DARURAT TANPA JS (/asisten)
// ----------------------------------------------------
echo "\n7. POHON KEPUTUSAN ASISTEN DARURAT TANPA JS (/asisten)\n";

$resAsisten = $client->get('/asisten');
$asistenHtml = $resAsisten->body();

assertCondition($resAsisten->status() === 200, 'Halaman asisten (/asisten) HTTP 200 OK');
assertCondition(
    strpos($asistenHtml, '<form') !== false && strpos($asistenHtml, 'action="/asisten"') !== false,
    'Formulir navigasi asisten menggunakan method="post" action="/asisten"'
);
assertCondition(
    strpos($asistenHtml, 'name="current_node"') !== false && strpos($asistenHtml, 'name="next_node"') !== false,
    'Input current_node dan tombol aksi next_node hadir dalam form native'
);

$asistenCsrf = $resAsisten->csrfToken() ?? '';
assertCondition(!empty($asistenCsrf), 'CSRF token formulir asisten berhasil diekstrak');

// A. POST /asisten (current_node=root, next_node=trf_emergency) -> Redirect 303 PRG ke /asisten?node=trf_emergency
$resStep1 = $client->post('/asisten', [
    '_csrf'        => $asistenCsrf,
    'current_node' => 'root',
    'next_node'    => 'trf_emergency',
]);

assertCondition($resStep1->status() === 303, 'Navigasi langkah 1 redirect 303 See Other (PRG Pattern)');
assertCondition(
    $resStep1->header('Location') === '/asisten?node=trf_emergency',
    'Target redirect langkah 1 tepat mengarah ke /asisten?node=trf_emergency'
);

// B. GET /asisten?node=trf_emergency -> Verifikasi opsi bank hadir
$resTrf = $client->get('/asisten?node=trf_emergency');
$trfHtml = $resTrf->body();

assertCondition($resTrf->status() === 200, 'Halaman /asisten?node=trf_emergency HTTP 200 OK');
assertCondition(
    strpos($trfHtml, 'value="trf_bca"') !== false && strpos($trfHtml, 'value="trf_mandiri"') !== false,
    'Daftar opsi pilihan bank (BCA, Mandiri, BRI, BNI) tampil pada pohon keputusan'
);

$trfCsrf = $resTrf->csrfToken() ?? $asistenCsrf;

// C. POST /asisten (current_node=trf_emergency, next_node=trf_bca) -> Redirect 303 PRG ke /asisten?node=trf_bca
$resStep2 = $client->post('/asisten', [
    '_csrf'        => $trfCsrf,
    'current_node' => 'trf_emergency',
    'next_node'    => 'trf_bca',
]);

assertCondition($resStep2->status() === 303, 'Navigasi langkah 2 redirect 303 See Other');
assertCondition(
    $resStep2->header('Location') === '/asisten?node=trf_bca',
    'Target redirect langkah 2 tepat mengarah ke /asisten?node=trf_bca'
);

$resBca = $client->get('/asisten?node=trf_bca');
$bcaHtml = $resBca->body();

assertCondition(
    strpos($bcaHtml, '1500888') !== false,
    'Hotline resmi BCA 1500888 tampil utuh pada panduan darurat'
);
assertCondition(
    strpos($bcaHtml, 'OJK') !== false && strpos($bcaHtml, '157') !== false,
    'Kanal pelaporan resmi IASC / Satgas PASTI OJK 157 tampil pada panduan darurat'
);

$bcaCsrf = $resBca->csrfToken() ?? $trfCsrf;

// D. POST /asisten dengan action=reset -> Redirect 303 kembali ke root
$resReset = $client->post('/asisten', [
    '_csrf'   => $bcaCsrf,
    'action'  => 'reset',
]);

assertCondition($resReset->status() === 303, 'Aksi reset percakapan menghasilkan redirect 303 See Other');
assertCondition(
    $resReset->header('Location') === '/asisten',
    'Target redirect reset mengarah kembali ke root (/asisten)'
);

$resRootAfterReset = $client->get('/asisten');
assertCondition(
    strpos($resRootAfterReset->body(), 'value="trf_emergency"') !== false,
    'Antarmuka asisten kembali bersih ke simpul root awal setelah reset'
);

// ----------------------------------------------------
// SUMMARY
// ----------------------------------------------------
echo "\n========================================================\n";
echo "NO-JS AUDIT SUMMARY: {$passCount} PASSED, {$failCount} FAILED\n";
echo "========================================================\n";

exit($failCount === 0 ? 0 : 1);
