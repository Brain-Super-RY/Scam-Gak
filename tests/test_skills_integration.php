<?php

declare(strict_types=1);

/**
 * Uji Integrasi Keterampilan (Skills Integration Test)
 *
 * Menguji implementasi nyata dari keahlian yang dipasang:
 * 1. Cybersecurity & Threat Triage (LinkScanner: APK payload, @ masking, high-risk TLDs)
 * 2. Strict Invariant: Zero "Aman" claims (wajib "Belum Ditemukan Indikasi Mencurigakan")
 * 3. Web Quality & Accessibility (Skip-link, CSS Preload Core Web Vitals, BotShield A11y)
 * 4. Human-Centered Ergonomics (Anti-slop copywriting, zero techno-babble)
 */

require_once __DIR__ . '/../app/bootstrap.php';

use App\Helpers\BotShield;
use App\Helpers\LinkScanner;

$passed = 0;
$failed = 0;

function assert_skill(bool $condition, string $description): void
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
echo "   UJI INTEGRASI SKILLS & IMPLEMENTASI SISTEM (PHP " . PHP_VERSION . ")\n";
echo "========================================================================\n\n";

// -----------------------------------------------------------------------------
// [1] Analisis Ancaman Tautan Tingkat Lanjut (Cybersecurity Threat Skills)
// -----------------------------------------------------------------------------
echo "[1] Cybersecurity & Heuristik Tautan Phishing/Malware (LinkScanner)\n";

// A. Deteksi Tautan Unduhan Berkas APK Langsung
$scanApk = LinkScanner::scanSingle([
    'url'          => 'https://undangan-nikah.site/download/surat_undangan.apk',
    'host'         => 'undangan-nikah.site',
    'is_shortener' => false,
    'is_spoof'     => false,
    'is_official'  => false,
]);
assert_skill(
    $scanApk['threat_score'] === 95
    && $scanApk['badge_class'] === 'danger'
    && $scanApk['threat_verdict'] === 'Tautan Pengunduh APK Berbahaya',
    'LinkScanner mendeteksi tautan unduhan langsung .APK berbahaya (Skor 95)'
);

// B. Deteksi Trik Userinfo Masking (@ Trick)
$scanMask = LinkScanner::scanSingle([
    'url'          => 'https://klikbca.com@penipu-ulung.com/update-rekening',
    'host'         => 'penipu-ulung.com',
    'is_shortener' => false,
    'is_spoof'     => false,
    'is_official'  => false,
]);
assert_skill(
    $scanMask['threat_score'] === 85
    && $scanMask['badge_class'] === 'danger'
    && $scanMask['threat_verdict'] === 'Tautan Menyesatkan (Userinfo Masking)',
    'LinkScanner mendeteksi manipulasi URL userinfo (@) trick (Skor 85)'
);

// C. Deteksi TLD Berisiko Tinggi (Burner / Phishing TLDs)
$scanTld = LinkScanner::scanSingle([
    'url'          => 'https://promo-gebyar-hadiah.buzz/login',
    'host'         => 'promo-gebyar-hadiah.buzz',
    'is_shortener' => false,
    'is_spoof'     => false,
    'is_official'  => false,
]);
assert_skill(
    $scanTld['threat_score'] === 65
    && $scanTld['badge_class'] === 'warn'
    && $scanTld['threat_verdict'] === 'Domain Berisiko Tinggi (TLD Rawan Phishing)',
    'LinkScanner menandai domain ber-TLD rawan phishing (.buzz, .top, dll) (Skor 65)'
);

// D. Invarian Mutlak: Tidak Menggunakan Kata "Aman" pada Tautan Netral
$scanNeutral = LinkScanner::scanSingle([
    'url'          => 'https://github.com/project',
    'host'         => 'github.com',
    'is_shortener' => false,
    'is_spoof'     => false,
    'is_official'  => false,
]);
assert_skill(
    $scanNeutral['threat_verdict'] === 'Belum Ditemukan Indikasi Mencurigakan'
    && !str_contains(strtolower($scanNeutral['threat_verdict']), 'aman'),
    'LinkScanner mematuhi invarian: Tidak mengklaim "Aman", melainkan "Belum Ditemukan Indikasi Mencurigakan"'
);

// -----------------------------------------------------------------------------
// [2] Web Quality & Kepatuhan Aksesibilitas WCAG (Addy Osmani Skills)
// -----------------------------------------------------------------------------
echo "\n[2] Aksesibilitas WCAG 2.1 & Core Web Vitals (Addy Osmani Web Quality)\n";

$publicLayout = (string) file_get_contents(BASE_PATH . '/app/views/layout.php');
$adminLayout = (string) file_get_contents(BASE_PATH . '/app/views/admin/layout.php');

// A. Skip Link Navigasi Keyboard
assert_skill(
    str_contains($publicLayout, '<a class="skip-link" href="#main">Langsung ke isi halaman</a>')
    && str_contains($adminLayout, '<a class="skip-link" href="#main">Langsung ke isi halaman</a>'),
    'Skip-link hadir pada tata letak publik dan panel admin untuk aksesibilitas keyboard'
);

// B. CSS Preload Hint untuk Core Web Vitals (FCP/LCP)
assert_skill(
    (bool) preg_match('/<link rel="preload" href="\/assets\/css\/app\.min\.css(?:\?v=[^"]+)?" as="style">/', $publicLayout)
    && (bool) preg_match('/<link rel="preload" href="\/assets\/css\/app\.min\.css(?:\?v=[^"]+)?" as="style">/', $adminLayout),
    'Preload hint CSS terpasang untuk mempercepat First Contentful Paint'
);

// C. Aksesibilitas BotShield Honeypot untuk Pembaca Layar (Screen Reader)
$botField = BotShield::field();
assert_skill(
    str_contains($botField, 'aria-hidden="true"')
    && str_contains($botField, 'tabindex="-1"')
    && str_contains($botField, 'autocomplete="off"'),
    'BotShield honeypot disembunyikan dari screen reader (aria-hidden=true, tabindex=-1) agar ramah disabilitas'
);

// -----------------------------------------------------------------------------
// [3] Ergonomi Teks & Anti-Slop IMK (Humanizer & Impeccable Skills)
// -----------------------------------------------------------------------------
echo "\n[3] Ergonomi Bahasa & Kognitif Manusia (Humanizer & Impeccable)\n";

$homeView = (string) file_get_contents(BASE_PATH . '/app/views/home.php');
assert_skill(
    str_contains($homeView, 'Privasi Data')
    && str_contains($homeView, 'Zero-PII')
    && !str_contains(strtolower($homeView), 'privasi aman'),
    'Teks Beranda menggunakan diksi privasi jelas ("Privasi Data" & "Zero-PII") tanpa overpromising kata "aman"'
);

$resultView = (string) file_get_contents(BASE_PATH . '/app/views/result.php');
assert_skill(
    str_contains($resultView, 'apk-emergency-card')
    && str_contains($resultView, 'Aktifkan Mode Pesawat')
    && str_contains($resultView, 'Hapus Aplikasi di Pengaturan')
    && str_contains($resultView, 'Hubungi Call Center Bank'),
    'Kartu tanggap darurat APK menyajikan 3 langkah visual berurutan yang mudah dipahami orang awam'
);

// -----------------------------------------------------------------------------
// Ringkasan
// -----------------------------------------------------------------------------
echo "\n========================================================================\n";
echo "RINGKASAN UJI INTEGRASI SKILLS: {$passed} PASS, {$failed} FAIL\n";
echo "========================================================================\n";

if ($failed > 0) {
    exit(1);
}
