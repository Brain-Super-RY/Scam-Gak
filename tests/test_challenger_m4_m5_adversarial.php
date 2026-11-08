<?php

declare(strict_types=1);

/**
 * Challenger Adversarial Stress Test Suite: Milestones 4 & 5
 * 
 * Verifies:
 * 1. UI/UX, Mobile Touch Targets across viewports (320px, 480px, 768px, 1024px),
 *    320px mobile viewport horizontal scroll immunity, and CSP Zero Inline compliance.
 * 2. Legitimate OTP Suppression vs Adversarial Phishing Evasion.
 * 3. Risk Presentation: XSS Escaping, UTF-8 Multibyte Snippet Truncation,
 *    Modus Badges, and Naive Bayes Probability Bounding [0%, 100%].
 */

$rootDir = dirname(__DIR__);
require_once $rootDir . '/app/bootstrap.php';

use App\Helpers\Scoring;
use App\Helpers\NaiveBayes;

$passed = 0;
$failed = 0;
$findings = [];

function testAssert(bool $condition, string $title, string $details = ''): void {
    global $passed, $failed, $findings;
    if ($condition) {
        $passed++;
        echo "  [PASS] {$title}\n";
    } else {
        $failed++;
        $findings[] = "FAIL: {$title} - {$details}";
        echo "  [FAIL] {$title}: {$details}\n";
    }
}

echo "====================================================================\n";
echo "   ADVERSARIAL CHALLENGER TEST SUITE: MILESTONES 4 & 5\n";
echo "====================================================================\n\n";

// =========================================================================
// 1. UI/UX, TOUCH TARGETS ACROSS VIEWPORTS, 320PX OVERFLOW, ZERO INLINE
// =========================================================================
echo ">>> AREA 1: UI/UX, Touch Targets & Mobile Viewport Constraints <<<\n";

$tokensCss = (string) file_get_contents($rootDir . '/public/assets/css/tokens.css');
$layoutCss = (string) file_get_contents($rootDir . '/public/assets/css/layout.css');
$componentsCss = (string) file_get_contents($rootDir . '/public/assets/css/components.css');
$adminCss = (string) file_get_contents($rootDir . '/public/assets/css/admin.css');
$appMinCss = (string) file_get_contents($rootDir . '/public/assets/css/app.min.css');

// 1.1 Check token definition
preg_match('/--tap:\s*([^;]+);/', $tokensCss, $tapMatch);
$tapValue = trim($tapMatch[1] ?? '');
testAssert($tapValue === '48px', "Design token --tap is strictly 48px", "Found: '{$tapValue}'");

// 1.2 Viewport Cascade Analysis for required selectors:
// .theme-toggle, .nav-list a, .chip, .link-button, .btn--small
$targetSelectors = [
    '.theme-toggle' => ['file' => 'layout.css', 'content' => $layoutCss],
    '.nav-list a'   => ['file' => 'layout.css', 'content' => $layoutCss],
    '.chip'         => ['file' => 'components.css', 'content' => $componentsCss],
    '.link-button'  => ['file' => 'components.css', 'content' => $componentsCss],
    '.btn--small'   => ['file' => 'components.css', 'content' => $componentsCss],
];

$viewports = [320, 480, 768, 1024];

foreach ($targetSelectors as $sel => $info) {
    // Check base rule (desktop >= 1024px)
    $hasBaseTap = (bool) preg_match('/' . preg_quote($sel, '/') . '\s*\{[^}]*min-height:\s*var\(--tap\)/s', $info['content']);
    testAssert($hasBaseTap, "{$sel} has min-height: var(--tap) at 1024px desktop");

    // Check media queries for viewports 320px, 480px, 768px
    // Find all media queries in file
    preg_match_all('/@media[^{]+\{([^}]+\{[^}]+\}[^}]*)\}/s', $info['content'], $mqMatches);
    $overriddenBelowTap = false;
    foreach ($mqMatches[0] as $mqBlock) {
        if (strpos($mqBlock, $sel) !== false) {
            // Check if min-height is set to something other than var(--tap) or >= 48px
            if (preg_match('/' . preg_quote($sel, '/') . '\s*\{[^}]*min-height:\s*(\d+)px/s', $mqBlock, $subMatch)) {
                $val = (int) $subMatch[1];
                if ($val < 48) {
                    $overriddenBelowTap = true;
                }
            }
        }
    }
    testAssert(!$overriddenBelowTap, "{$sel} maintains >= 48px touch target across 320px, 480px, 768px");
}

// 1.3 Horizontal Scrollbar Check on 320px Viewport
// Check that layout containers do not exceed 320px or have rigid non-responsive dimensions
$hasContainerPadding = (bool) preg_match('/\.container\s*\{[^}]*padding-inline:\s*var\(--space-[34]\)/s', $layoutCss);
testAssert($hasContainerPadding, ".container defines flexible fluid padding");

$hasOverflowWrap = (bool) (strpos($appMinCss, 'box-sizing:border-box') !== false);
testAssert($hasOverflowWrap, "Global box-sizing: border-box prevents padding from exceeding viewport");

// Check table responsiveness
testAssert(
    strpos($componentsCss, '.table-wrap { overflow-x: auto;') !== false ||
    strpos($componentsCss, '.table-wrap { overflow-x:auto;') !== false ||
    strpos($appMinCss, '.table-wrap{overflow-x:auto') !== false,
    "Data tables are wrapped with .table-wrap overflow-x: auto to prevent 320px horizontal page blowout"
);

// Check button flex wrap in .actions and .sample-bar
testAssert(
    strpos($componentsCss, '.actions { display: flex; flex-wrap: wrap;') !== false ||
    strpos($appMinCss, '.actions{display:flex;flex-wrap:wrap') !== false,
    ".actions uses flex-wrap: wrap to prevent horizontal overflow on narrow screens"
);
testAssert(
    strpos($componentsCss, '.sample-bar { display: flex; flex-wrap: wrap;') !== false ||
    strpos($appMinCss, '.sample-bar{display:flex;flex-wrap:wrap') !== false,
    ".sample-bar uses flex-wrap: wrap to prevent chip overflow on 320px"
);

// 1.4 Zero inline style=, zero inline <script>, zero inline on*=
$viewFiles = [];
$iter = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($rootDir . '/app/views'));
foreach ($iter as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $viewFiles[] = $file->getPathname();
    }
}

$styleViolations = [];
$scriptViolations = [];
$eventViolations = [];

foreach ($viewFiles as $vf) {
    $content = (string) file_get_contents($vf);
    $rel = str_replace($rootDir . '/', '', str_replace('\\', '/', $vf));
    if (preg_match('/<[^>]*\bstyle\s*=/i', $content)) {
        $styleViolations[] = $rel;
    }
    if (preg_match('/<script(?![^>]*\bsrc\s*=)[^>]*>/i', $content)) {
        $scriptViolations[] = $rel;
    }
    if (preg_match('/<[^>]*\bon[a-z]+\s*=/i', $content)) {
        $eventViolations[] = $rel;
    }
}

testAssert(count($styleViolations) === 0, "Zero inline style= across all " . count($viewFiles) . " views", implode(', ', $styleViolations));
testAssert(count($scriptViolations) === 0, "Zero inline <script> blocks across all " . count($viewFiles) . " views", implode(', ', $scriptViolations));
testAssert(count($eventViolations) === 0, "Zero inline on* event handlers across all " . count($viewFiles) . " views", implode(', ', $eventViolations));


// =========================================================================
// 2. LEGITIMATE OTP SUPPRESSION VS ADVERSARIAL PHISHING EVASION
// =========================================================================
echo "\n>>> AREA 2: Legitimate OTP Suppression vs Adversarial Evasion <<<\n";

$rules = require $rootDir . '/config/rules.php';
$scoring = new Scoring($rules, 30, 60);

// 2.1 Genuine Banking, Telco & E-Wallet OTP Notifications
$legitimateOtps = [
    'Mandiri OTP' => 'Kode OTP Mandiri Anda adalah 839201. JANGAN PERNAH BERIKAN KODE INI KEPADA SIAPAPUN termasuk pihak Bank.',
    'BCA OneKlik OTP' => 'KODE OTP BCA OneKlik Anda 749201. JANGAN BERIKAN KODE OTP INI KEPADA SIAPAPUN. Berlaku 5 menit.',
    'BRI SMS OTP' => 'Kode OTP BRImo Anda adalah 394819. Waspadai penipuan, jangan pernah memberikan kode ini kepada siapa pun.',
    'BNI OTP' => 'Kode OTP BNI Anda: 928410. JANGAN PERNAH BERIKAN KODE KEPADA SIAPAPUN termasuk petugas BNI.',
    'CIMB Niaga OCTO' => 'Kode OTP OCTO Mobile adalah 194820. Hati-hati penipuan! Jangan bagikan kode rahasia ini kepada siapa pun.',
    'Telkomsel MyTelkomsel' => 'KODE RAHASIA MyTelkomsel Anda: 120934. Berlaku 5 menit. Jangan bagikan kode ini kepada siapapun demi keamanan akun.',
    'Indosat MyIM3' => 'Kode verifikasi MyIM3 Anda: 582910. Jangan pernah bagikan kode rahasia ini kepada pihak manapun.',
    'XL myXL' => 'Kode rahasia myXL: 481902. Jangan pernah berikan kode ini kepada siapa pun demi keamanan akun Anda.',
    'DANA OTP' => 'Kode OTP DANA kamu adalah 482913 (berlaku 5 menit). JANGAN BAGIKAN kode ini kepada siapa pun, termasuk pihak yang mengaku petugas DANA.',
    'GoPay / Gojek OTP' => 'Kode OTP Gojek kamu adalah 8291. JANGAN KASIH KODE INI KE SIAPA PUN, termasuk tim Gojek.',
    'ShopeePay OTP' => 'Kode verifikasi ShopeePay kamu: 384910. Jangan berikan kode ini kepada siapa pun termasuk tim Shopee.',
    'Telkomsel One-Way OTP' => 'Nomor OTP anda adalah [8874] -Telkomsel-',
];

foreach ($legitimateOtps as $desc => $msg) {
    $res = $scoring->analyze($msg);
    $suppressed = ($res['safe_note'] !== null);
    $isLow = ($res['level'] === 'low');
    $levelLabel = config('app')['levels'][$res['level']]['label'] ?? '';
    $noAman = ($levelLabel !== 'Aman' && $res['level'] !== 'aman');
    
    testAssert(
        $suppressed && $isLow && $noAman && $levelLabel === 'Belum ditemukan tanda scam',
        "Legitimate OTP: {$desc} is suppressed to 'low' (score {$res['score']}) with safe note and strictly label '{$levelLabel}'",
        "Score: {$res['score']}, Level: {$res['level']}, Label: '{$levelLabel}'"
    );
}

// 2.2 Adversarial Phishing Evasion Attempts (Attacker mixing OTP with malicious links or payloads)
$adversarialPhishing = [
    'Phishing bit.ly link with OTP warning' => [
        'msg' => 'Mandiri: Kode OTP Anda adalah 482918. Jangan berikan kepada siapapun. Batalkan transaksi mencurigakan di http://bit.ly/mandiri-batal-trx',
        'expect_not_suppressed' => true,
        'min_score' => 30,
    ],
    'Phishing .xyz domain with OTP warning' => [
        'msg' => 'Bank BCA: Jangan berikan kode ini kepada siapa pun. Masukkan kode OTP 829103 dan PIN Anda di https://bca-klik-verifikasi.xyz/login',
        'expect_not_suppressed' => true,
        'min_score' => 60,
    ],
    'APK malware download with OTP warning' => [
        'msg' => 'MyTelkomsel: Kode rahasia Anda 99281. Jangan bagikan ke siapapun. Unduh aplikasi keamanan http://mytelkomsel-update.top/app.apk',
        'expect_not_suppressed' => true,
        'min_score' => 60,
    ],
    'Social engineering WhatsApp redirect (wa.me)' => [
        'msg' => 'Petugas bank: Jangan bagikan kode ini kepada siapapun selain nomor resmi kami di wa.me/628123456789. Kode OTP Anda 5829.',
        'expect_not_suppressed' => true,
        'min_score' => 30,
    ],
    'Telegram redirect link (t.me) for OTP' => [
        'msg' => 'DANA: Kode OTP 492019. Jangan berikan ke pihak lain. Hubungi bantuan resmi kami melalui t.me/dana_help_bot',
        'expect_not_suppressed' => true,
        'min_score' => 30,
    ],
    'Free blogspot host claiming OTP verification' => [
        'msg' => 'Pemberitahuan resmi: Kode verifikasi Anda 819201. Jangan berikan kepada siapa pun. Konfirmasi pembatalan di http://bank-bni-resmi.blogspot.com',
        'expect_not_suppressed' => true,
        'min_score' => 30,
    ],
    'Shortener s.id link with urgent cancellation' => [
        'msg' => 'BRI: Transaksi Rp 5.000.000 sedang diproses. Kode OTP 918231. JANGAN BAGIKAN KODE INI. Jika bukan Anda, klik https://s.id/batal-bri sekarang',
        'expect_not_suppressed' => true,
        'min_score' => 30,
    ],
    'Shortener t.ly link with OTP' => [
        'msg' => 'Shopee: Kode OTP 123456. Jangan pernah bagikan. Batalkan segera melalui https://t.ly/shopee-batal',
        'expect_not_suppressed' => true,
        'min_score' => 30,
    ],
    'Direct transfer instruction mixed with OTP' => [
        'msg' => 'Rekening error! Jangan pernah bagikan kode OTP Anda. Uangnya segera transfer ke rekening BNI 1234567890 an Bapak Budi',
        'expect_not_suppressed' => true,
        'min_score' => 60,
    ],
];

foreach ($adversarialPhishing as $name => $case) {
    $res = $scoring->analyze($case['msg']);
    $notSuppressed = ($res['safe_note'] === null);
    $sufficientRisk = ($res['score'] >= $case['min_score']);
    $notLow = ($res['level'] !== 'low');

    testAssert(
        $notSuppressed && $sufficientRisk && $notLow,
        "Adversarial Evasion [{$name}]: NOT suppressed, score {$res['score']} >= {$case['min_score']}, level '{$res['level']}'",
        "Score: {$res['score']}, Level: {$res['level']}, SafeNote: " . ($res['safe_note'] ?? 'NULL')
    );
}


// =========================================================================
// 3. RISK PRESENTATION: XSS ESCAPING, MODUS BADGES, NAIVE BAYES BOUNDING
// =========================================================================
echo "\n>>> AREA 3: Risk Presentation, XSS Escaping, Modus Badges & Naive Bayes Bounding <<<\n";

// 3.1 XSS Attack Vectors in message input & snippet rendering
$xssVectors = [
    'Vector 1: Script tag' => 'Selamat Anda menang undian 100jt <script>alert("XSS")</script> http://bit.ly/undian',
    'Vector 2: Image tag with onerror' => 'Kode OTP Anda <img src=x onerror=alert(1)> segera hubungi kami',
    'Vector 3: SVG onload payload' => 'Pemenang hadiah mobil <svg/onload=alert(document.cookie)>',
    'Vector 4: Breaking quotes and attributes' => 'Selamat menang " onfocus="alert(1)" autofocus=" http://bit.ly/test',
    'Vector 5: Iframe injection' => 'Dana tunai cair <iframe src="javascript:alert(1)"></iframe> hubungi wa.me/628123',
];

foreach ($xssVectors as $vName => $payload) {
    $res = $scoring->analyze($payload);
    
    // Simulate what app/views/result.php renders
    $escapedSnippets = [];
    foreach ($res['flags'] as $f) {
        $escapedSnippets[] = e((string) $f['snippet']);
    }
    $renderedHtml = implode("\n", $escapedSnippets);
    
    // Check that rendered output contains NO raw executable tags
    $hasRawScript = (bool) preg_match('/<script[^>]*>/i', $renderedHtml);
    $hasRawImg = (bool) preg_match('/<img[^>]*>/i', $renderedHtml);
    $hasRawSvg = (bool) preg_match('/<svg[^>]*>/i', $renderedHtml);
    $hasRawIframe = (bool) preg_match('/<iframe[^>]*>/i', $renderedHtml);
    $hasRawOnHandler = (bool) preg_match('/\bon[a-z]+\s*=/i', $renderedHtml);

    $isXssSafe = !$hasRawScript && !$hasRawImg && !$hasRawSvg && !$hasRawIframe && !$hasRawOnHandler;

    testAssert($isXssSafe, "XSS Protection [{$vName}]: All snippet outputs strictly escaped with e()");
}

// 3.2 UTF-8 Multibyte Snippet Truncation Safety
$longMultibyteString = 'SELAMAT!! 🚨 Anda terpilih mendapatkan hadiah uang tunai sebesar Rp 100.000.000 dari program undian spesial kemerdekaan RI 🇮🇩🎉 segara klaim';
$resMb = $scoring->analyze($longMultibyteString);
$snippetChecked = false;
foreach ($resMb['flags'] as $f) {
    if (!empty($f['snippet'])) {
        $snip = $f['snippet'];
        $len = mb_strlen($snip, 'UTF-8');
        $validEncoding = mb_check_encoding($snip, 'UTF-8');
        $snippetChecked = true;
        testAssert($validEncoding, "Snippet has valid UTF-8 encoding without broken multi-byte sequences");
        testAssert($len <= 65, "Snippet length ({$len} chars) is safely truncated to <= 65 chars");
    }
}
testAssert($snippetChecked, "Evidence snippet generated for multibyte test string");

// 3.3 Modus Operandi Badges Validation
// Verify each known category produces valid human-readable label
$expectedModus = [
    'data_rahasia' => 'Modus Pencurian Kode Rahasia / Phishing Akun',
    'tautan'       => 'Modus Tautan Phishing / Aplikasi APK Berbahaya',
    'penyamaran'   => 'Modus Penyamaran Kenalan / Instansi (Impersonasi)',
    'transfer'     => 'Modus Instruksi Transfer Rekening / Biaya di Muka',
    'iming_iming'  => 'Modus Undian Palsu / Pinjaman / Investasi Mencurigakan',
    'lowongan'     => 'Modus Lowongan Kerja / Perekrutan Mencurigakan',
    'tekanan'      => 'Modus Tekanan Psikologis & Ancaman Darurat',
];

$testModusMessages = [
    'data_rahasia' => 'Masukkan kode OTP dan PIN akun mobile banking Anda',
    'tautan'       => 'Silakan unduh file .apk di link https://update-aplikasi.top',
    'penyamaran'   => 'Ini nomor baru bapak, tolong transfer pulsa 50 ribu ke nomor ini',
    'transfer'     => 'Uangnya transfer saja ke rek BNI 1234567890 an Budi Santoso',
    'iming_iming'  => 'Selamat Anda pemenang undian hadiah cek tunai 75 juta rupiah',
    'lowongan'     => 'Lowongan kerja santai dari rumah tanpa interview like subscribe',
    'tekanan'      => 'Akun Anda akan diblokir permanen hari ini juga batas waktu 1 jam',
];

foreach ($testModusMessages as $cat => $text) {
    $res = $scoring->analyze($text);
    $actualLabel = $res['modus_label'];
    $expected = $expectedModus[$cat];
    testAssert(
        $actualLabel === $expected,
        "Modus Badge for [{$cat}]: '{$actualLabel}' === '{$expected}'",
        "Found: " . ($actualLabel ?? 'NULL')
    );
    testAssert(!empty($res['modus_steps']), "Modus steps are provided for [{$cat}]");
}

// Test unknown category handling (graceful fallback without PHP notice)
$customRules = [
    [
        'code' => 'custom_crypto', 'category' => 'kripto_asing', 'weight' => 50,
        'label' => 'Kripto mencurigakan', 'reason' => 'Pola kripto',
        'pattern' => '~/crypto/~u'
    ]
];
$scoringCustom = new Scoring($customRules, 30, 60);
$resCustom = $scoringCustom->analyze('/crypto/');
testAssert($resCustom['modus_label'] === null, "Unknown category gracefully resolves to null modus_label without notice");
testAssert($resCustom['modus_steps'] === [], "Unknown category returns empty modus_steps array");


// 3.4 Naive Bayes Probability Bounding [0%, 100%]
$nb = NaiveBayes::cached();
testAssert($nb !== null, "NaiveBayes model loaded from cached corpus");

if ($nb !== null) {
    $edgeCases = [
        'Empty text' => '',
        'Whitespace only' => "   \t\n   ",
        'Single character' => 'a',
        'Special characters only' => '!!! @@@ ### $$$ %%% ^^^ &&& ***',
        'Indonesian non-scam normal text' => 'Halo apa kabar, besok kuliah algoritma jam 8 pagi di ruang 302 ya.',
        'High scam text' => 'Selamat Anda menang undian 100 juta rupiah hubungi pin bb dan transfer biaya pendaftaran',
        'Repeated spam words (1000 times)' => str_repeat('menang undian hadiah ', 500),
        'All Out-of-Vocabulary gibberish' => 'qwertyuiop asdfghjkl zxcvbnm qwazxedc',
        'Mixed code and URLs' => 'https://example.com/test?id=12345&token=abcdef987654321',
    ];

    foreach ($edgeCases as $eName => $eText) {
        $pred = $nb->predict($eText);
        $prob = $pred['prob_scam'];
        $percentage = round($prob * 100, 1);
        
        $isBounded = ($prob >= 0.0 && $prob <= 1.0);
        $isFinite = is_finite($prob) && !is_nan($prob);
        $pctBounded = ($percentage >= 0.0 && $percentage <= 100.0);

        testAssert(
            $isBounded && $isFinite && $pctBounded,
            "Naive Bayes Probability Bounded [{$eName}]: {$prob} ({$percentage}%) in [0, 1]",
            "Prob: {$prob}, Percent: {$percentage}"
        );
    }

    // Stress test: 100 synthetic diverse sentences
    $stressPass = true;
    for ($i = 0; $i < 100; $i++) {
        $tokens = [];
        $len = rand(1, 30);
        for ($j = 0; $j < $len; $j++) {
            $tokens[] = 'word_' . rand(1, 1000);
        }
        $synthText = implode(' ', $tokens);
        $pred = $nb->predict($synthText);
        if ($pred['prob_scam'] < 0.0 || $pred['prob_scam'] > 1.0 || !is_finite($pred['prob_scam'])) {
            $stressPass = false;
            break;
        }
    }
    testAssert($stressPass, "Stress Test: 100 synthetic randomized sentences all stay bounded in [0.0, 1.0]");
}


// =========================================================================
// SUMMARY
// =========================================================================
echo "\n====================================================================\n";
echo "CHALLENGER AUDIT SUMMARY: {$passed} PASSED, {$failed} FAILED\n";
echo "====================================================================\n";

if ($failed > 0) {
    echo "Failures encountered:\n";
    foreach ($findings as $f) {
        echo " - {$f}\n";
    }
    exit(1);
} else {
    echo "ALL EMPIRICAL CHALLENGES PASSED!\n";
    exit(0);
}
