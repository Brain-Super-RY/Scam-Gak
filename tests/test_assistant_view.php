<?php

declare(strict_types=1);

/**
 * Suite Pengujian Unit & Tampilan Antarmuka Asisten Panduan Darurat
 *
 * Menguji:
 * 1. Render HTML mandiri (standalone) app/views/assistant.php untuk berbagai status node (root, trf_bca, apk_emergency).
 * 2. Keberadaan & Aksesibilitas Chat Input Bar (.chat-input-bar, #user-message-input, #chat-send-btn, .visually-hidden label).
 * 3. Standar Semantik & Aksesibilitas IMK (data-chat-app, role="log", aria-live="polite", aria-hidden pada icon).
 * 4. Render balon obrolan (.chat-bubble--bot, avatar shield, balon riwayat .chat-bubble--user).
 * 5. Render riwayat multi-turn dinamis (user narrative, bot replies, action cards, steps).
 * 6. Render kartu tindakan darurat (.chat-action-card, tel: bank hotline, data-external-link OJK/CekRekening).
 * 7. Integritas formulir No-JS (data-chat-form, CSRF token, current_node, next_node submit buttons, reset button).
 * 8. Kepatuhan Strict CSP (0 inline style=, 0 <script> inline, 0 event on*= inline).
 * 9. Kepatuhan Invarian Bahasa (Bebas kata garansi "Aman", menggunakan "privasi terjaga").
 * 10. Kehadiran tautan masuk resmi (/asisten) pada home.php, result.php, dan guide.php.
 *
 * Jalankan: php tests/test_assistant_view.php
 */

$rootDir = dirname(__DIR__);

require_once $rootDir . '/app/bootstrap.php';
require_once $rootDir . '/app/helpers/assistant.php';

$passed = 0;
$failed = 0;

function assert_view(bool $cond, string $name, string $detail = ''): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "  [PASS] {$name}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$name}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}

/**
 * Helper untuk merender view assistant.php secara mandiri (in-memory buffer).
 *
 * @param array<string, mixed> $data
 * @return string
 */
function render_assistant_view(array $data): string
{
    global $rootDir;
    extract($data, EXTR_SKIP);
    ob_start();
    include $rootDir . '/app/views/assistant.php';
    return (string) ob_get_clean();
}

echo "========================================================================\n";
echo "   PENGUJIAN TAMPILAN SEMANTIK ASISTEN DARURAT (PHP " . PHP_VERSION . ")\n";
echo "========================================================================\n\n";

// -------------------------------------------------------------------------
// [1] Render Mandiri Node Root (Menu Utama Asisten & Input Bar)
// -------------------------------------------------------------------------
echo "[1] Render Mandiri Node Root (Menu Utama Asisten & Input Bar)\n";

$rootNode = assistant_resolve_node('root');
$htmlRoot = render_assistant_view([
    'title'   => 'Asisten Panduan Darurat',
    'node'    => $rootNode,
    'history' => [],
]);

assert_view($htmlRoot !== '', 'Render view assistant.php menghasilkan keluaran HTML tidak kosong');
assert_view(str_contains($htmlRoot, 'data-chat-app'), 'Kontainer utama memiliki atribut data-chat-app');
assert_view(str_contains($htmlRoot, 'class="assistant-section"'), 'Kontainer memiliki kelas assistant-section');
assert_view(str_contains($htmlRoot, 'id="chat-thread"'), 'Kontainer obrolan memiliki id="chat-thread"');
assert_view(str_contains($htmlRoot, 'role="log"'), 'Kontainer obrolan memiliki role="log" untuk screen reader');
assert_view(str_contains($htmlRoot, 'aria-live="polite"'), 'Kontainer obrolan memiliki aria-live="polite"');
assert_view(str_contains($htmlRoot, 'id="page-title"'), 'Heading utama memiliki id="page-title"');
assert_view(str_contains($htmlRoot, 'Asisten Panduan Darurat'), 'Heading memuat judul "Asisten Panduan Darurat"');
assert_view(str_contains($htmlRoot, 'privasi terjaga'), 'Pesan info memuat jaminan "privasi terjaga"');
assert_view(str_contains($htmlRoot, 'chat-bubble--bot'), 'Pesan bot dirender dengan kelas chat-bubble--bot');
assert_view(str_contains($htmlRoot, 'chat-avatar'), 'Pesan bot memuat avatar perisai pelindung');
assert_view(str_contains($htmlRoot, 'data-chat-form'), 'Form No-JS memuat atribut data-chat-form');
assert_view(str_contains($htmlRoot, 'name="current_node" value="root"'), 'Form No-JS memuat current_node = root');

// Verifikasi Input Bar & Komponen Pesan Bebas
assert_view(str_contains($htmlRoot, 'class="chat-input-bar"'), 'Dock memuat elemen .chat-input-bar untuk pengetikan pesan');
assert_view(str_contains($htmlRoot, 'id="user-message-input"'), 'Input teks memiliki id="user-message-input"');
assert_view(str_contains($htmlRoot, 'name="user_message"'), 'Input teks memiliki name="user_message"');
assert_view(str_contains($htmlRoot, 'id="chat-send-btn"'), 'Tombol kirim pesan memiliki id="chat-send-btn"');
assert_view(
    str_contains($htmlRoot, 'class="visually-hidden"') && str_contains($htmlRoot, 'for="user-message-input"'),
    'Label input teks disembunyikan secara visual (.visually-hidden) untuk pembaca layar'
);
assert_view(str_contains($htmlRoot, 'Atau pilih opsi cepat:'), 'Terdapat label opsi cepat di bawah input bar');

assert_view(str_contains($htmlRoot, 'name="next_node" value="trf_emergency"'), 'Opsi transfer uang tersedia');
assert_view(str_contains($htmlRoot, 'name="next_node" value="apk_emergency"'), 'Opsi darurat APK tersedia');
assert_view(str_contains($htmlRoot, 'name="next_node" value="otp_emergency"'), 'Opsi darurat OTP tersedia');
assert_view(str_contains($htmlRoot, 'name="action" value="reset"'), 'Tombol reset percakapan tersedia');
assert_view(!str_contains($htmlRoot, 'chat-bubble--user'), 'Node root tanpa history tidak memuat balon pengguna');

// -------------------------------------------------------------------------
// [2] Render Node Spesifik dengan Riwayat Percakapan (trf_emergency)
// -------------------------------------------------------------------------
echo "\n[2] Render Node Spesifik & Riwayat Percakapan (trf_emergency)\n";

$historyData = [
    [
        'user_choice' => 'Saya baru saja mentransfer uang ke penipu',
        'from_node'   => 'root',
        'to_node'     => 'trf_emergency',
    ],
];
$trfNode = assistant_resolve_node('trf_emergency');
$htmlTrf = render_assistant_view([
    'title'   => 'Darurat: Uang Terlanjur Ditransfer',
    'node'    => $trfNode,
    'history' => $historyData,
]);

assert_view(str_contains($htmlTrf, 'Riwayat Percakapan'), 'Riwayat percakapan tampil ketika sesi history ada');
assert_view(str_contains($htmlTrf, 'chat-bubble--user'), 'Balon pengguna dirender dengan kelas chat-bubble--user');
assert_view(str_contains($htmlTrf, 'Saya baru saja mentransfer uang ke penipu'), 'Pilihan langkah pengguna tercatat di balon riwayat');
assert_view(str_contains($htmlTrf, 'name="current_node" value="trf_emergency"'), 'Hidden current_node bernilai trf_emergency');
assert_view(str_contains($htmlTrf, 'name="next_node" value="trf_bca"'), 'Opsi Bank BCA tersedia');
assert_view(str_contains($htmlTrf, 'name="next_node" value="trf_mandiri"'), 'Opsi Bank Mandiri tersedia');

// -------------------------------------------------------------------------
// [3] Render Node dengan Action Card & Kontak Darurat (trf_bca)
// -------------------------------------------------------------------------
echo "\n[3] Render Node dengan Action Card & Kontak Darurat (trf_bca)\n";

$bcaNode = assistant_resolve_node('trf_bca');
$htmlBca = render_assistant_view([
    'title'   => 'Langkah Darurat Transfer — Bank BCA',
    'node'    => $bcaNode,
    'history' => $historyData,
]);

assert_view(str_contains($htmlBca, 'chat-action-card'), 'Kartu aksi darurat dirender dengan kelas chat-action-card');
assert_view(str_contains($htmlBca, 'role="region"'), 'Kartu aksi darurat memiliki role="region"');
assert_view(str_contains($htmlBca, 'Halo BCA'), 'Kontak resmi Halo BCA tercantum di kartu aksi');
assert_view(str_contains($htmlBca, 'href="tel:1500888"'), 'Hotline BCA menggunakan tautan tel:1500888');
assert_view(str_contains($htmlBca, 'href="tel:157"'), 'Hotline OJK 157 menggunakan tautan tel:157');
assert_view(str_contains($htmlBca, 'data-external-link'), 'Tautan portal eksternal memiliki atribut data-external-link');
assert_view(str_contains($htmlBca, 'https://cekrekening.id'), 'Tautan portal CekRekening.id tercantum');
assert_view(str_contains($htmlBca, 'Langkah Penanganan Disarankan'), 'Daftar langkah penanganan darurat dirender');
assert_view(str_contains($htmlBca, '<strong>Halo BCA di 1500888</strong>'), 'Format pesan bot **bold** diubah ke tag <strong>');

// -------------------------------------------------------------------------
// [4] Render Riwayat Multi-turn Dinamis (Free-Text Narrative & Dynamic Bot Replies)
// -------------------------------------------------------------------------
echo "\n[4] Render Riwayat Multi-turn Dinamis (Free-Text & Dynamic Bot Replies)\n";

$dynamicHistory = [
    [
        'user_text'    => 'Saya tidak sengaja mengklik file undangan pernikahan berformat apk di WhatsApp',
        'bot_messages' => [
            'Peringatan: File tersebut adalah malware peretas SMS dan OTP.',
            'Segera aktifkan Mode Pesawat sekarang juga untuk memutus koneksi peretas.',
        ],
        'action_card'  => [
            'title'    => 'Kontak Darurat Penanganan Malware',
            'contacts' => [
                [
                    'label' => 'Aduan Konten Kominfo',
                    'value' => 'aduankonten.id',
                    'href'  => 'https://aduankonten.id',
                ],
            ],
            'note'     => 'Segera periksa mutasi rekening dari perangkat lain yang terpercaya.',
        ],
        'steps'        => [
            'Aktifkan Mode Pesawat (Airplane Mode) segera',
            'Cari aplikasi mencurigakan di Pengaturan Aplikasi lalu Hapus/Uninstall',
        ],
        'from_node'    => 'root',
        'to_node'      => 'apk_emergency',
        'created_at'   => time() - 60,
    ],
    [
        'user_text'    => 'Saya juga sempat transfer uang 2 juta ke rekening BCA penipu',
        'bot_messages' => [
            'Kami memahami Anda baru saja mentransfer dana ke rekening penipu.',
            'Waktu sangat berharga, hubungi Halo BCA di 1500888 untuk meminta pemblokiran rekening tujuan.',
        ],
        'action_card'  => [
            'title'    => 'Tindakan Cepat & Kontak Resmi Halo BCA',
            'contacts' => [
                [
                    'label' => 'Halo BCA',
                    'value' => '1500888',
                    'href'  => 'tel:1500888',
                    'type'  => 'tel',
                ],
                [
                    'label' => 'Hotline OJK / Satgas PASTI',
                    'value' => '157',
                    'href'  => 'tel:157',
                    'type'  => 'tel',
                ],
            ],
            'note'     => 'Siapkan bukti mutasi/struk transfer dan nomor rekening tujuan.',
        ],
        'steps'        => [
            'Telepon Halo BCA 1500888 dan laporkan transaksi penipuan',
            'Buat laporan resmi ke Kepolisian / CekRekening.id',
        ],
        'from_node'    => 'apk_emergency',
        'to_node'      => 'trf_bca',
        'created_at'   => time(),
    ],
];

$htmlDynamic = render_assistant_view([
    'title'   => 'Langkah Darurat Transfer — Bank BCA',
    'node'    => assistant_resolve_node('trf_bca'),
    'history' => $dynamicHistory,
]);

// Turn 1 Verifikasi
assert_view(
    str_contains($htmlDynamic, 'Saya tidak sengaja mengklik file undangan pernikahan berformat apk di WhatsApp'),
    'Turn 1: Narasi bebas pengguna tertera pada balon pengguna'
);
assert_view(
    str_contains($htmlDynamic, 'File tersebut adalah malware peretas SMS dan OTP'),
    'Turn 1: Tanggapan bot dinamis malware APK tertera'
);
assert_view(
    str_contains($htmlDynamic, 'aduankonten.id'),
    'Turn 1: Kartu aksi dinamis aduankonten.id tertera'
);
assert_view(
    str_contains($htmlDynamic, 'Aktifkan Mode Pesawat (Airplane Mode) segera'),
    'Turn 1: Langkah penanganan darurat APK tertera'
);

// Turn 2 Verifikasi
assert_view(
    str_contains($htmlDynamic, 'Saya juga sempat transfer uang 2 juta ke rekening BCA penipu'),
    'Turn 2: Narasi bebas pengguna transfer BCA tertera pada balon pengguna'
);
assert_view(
    str_contains($htmlDynamic, 'Kami memahami Anda baru saja mentransfer dana ke rekening penipu'),
    'Turn 2: Tanggapan bot empati transfer tertera'
);
assert_view(
    str_contains($htmlDynamic, 'href="tel:1500888"'),
    'Turn 2: Hotline darurat Halo BCA tertera'
);
assert_view(
    str_contains($htmlDynamic, 'Telepon Halo BCA 1500888 dan laporkan transaksi penipuan'),
    'Turn 2: Langkah penanganan darurat transfer tertera'
);

// -------------------------------------------------------------------------
// [5] Audit Strict Content Security Policy (Zero Inline Styles / Scripts)
// -------------------------------------------------------------------------
echo "\n[5] Audit Strict Content Security Policy (CSP)\n";

$renderedSamples = [$htmlRoot, $htmlTrf, $htmlBca, $htmlDynamic];
foreach ($renderedSamples as $idx => $sampleHtml) {
    $hasInlineStyle = (bool) preg_match('/<[^>]*\bstyle\s*=/i', $sampleHtml);
    $hasInlineScript = (bool) preg_match('/<script(?![^>]*\bsrc\s*=)[^>]*>/i', $sampleHtml);
    $hasInlineEvent = (bool) preg_match('/<[^>]*\bon[a-z]+\s*=/i', $sampleHtml);

    assert_view(!$hasInlineStyle, "Sampel {$idx}: 0 inline style= attributes");
    assert_view(!$hasInlineScript, "Sampel {$idx}: 0 inline <script> blocks");
    assert_view(!$hasInlineEvent, "Sampel {$idx}: 0 inline on* event handler attributes");
}

// -------------------------------------------------------------------------
// [6] Audit Invarian Bahasa & Larangan Garansi "Aman"
// -------------------------------------------------------------------------
echo "\n[6] Audit Invarian Bahasa (Bebas Garansi Kata 'Aman')\n";

foreach ($renderedSamples as $idx => $sampleHtml) {
    $containsOverpromisingAman = str_contains(strtolower($sampleHtml), 'jaminan aman')
        || str_contains($sampleHtml, '>Aman<')
        || str_contains($sampleHtml, 'Pasti Aman');
    assert_view(!$containsOverpromisingAman, "Sampel {$idx}: Bebas dari kata overpromising 'Aman'");
}

// -------------------------------------------------------------------------
// [7] Verifikasi Tautan Masuk ke /asisten pada View Terkait
// -------------------------------------------------------------------------
echo "\n[7] Verifikasi Tautan Masuk ke /asisten pada Template View Terkait\n";

// 7a. app/views/home.php
$homeContent = (string) file_get_contents($rootDir . '/app/views/home.php');
assert_view(
    str_contains($homeContent, 'victim-callout')
    && str_contains($homeContent, 'href="/asisten"')
    && str_contains($homeContent, 'Buka Asisten Darurat Interaktif'),
    'app/views/home.php memuat tautan masuk ke /asisten di dalam .victim-callout'
);

// 7b. app/views/result.php
$resultContent = (string) file_get_contents($rootDir . '/app/views/result.php');
assert_view(
    str_contains($resultContent, 'href="/asisten?node=trf_emergency"')
    && str_contains($resultContent, 'Panduan Darurat Interaktif'),
    'app/views/result.php memuat tautan darurat interaktif ke /asisten?node=trf_emergency'
);

// 7c. app/views/guide.php
$guideContent = (string) file_get_contents($rootDir . '/app/views/guide.php');
assert_view(
    str_contains($guideContent, 'guide-nav-pills')
    && str_contains($guideContent, 'href="/asisten"')
    && str_contains($guideContent, 'Asisten Interaktif'),
    'app/views/guide.php memuat chip tautan masuk ke /asisten di dalam .guide-nav-pills'
);

// -------------------------------------------------------------------------
// Ringkasan Pengujian
// -------------------------------------------------------------------------
echo "\n========================================================================\n";
echo "RINGKASAN UJI TAMPILAN ASISTEN: {$passed} PASS, {$failed} FAIL\n";
echo "========================================================================\n";

exit($failed > 0 ? 1 : 0);
