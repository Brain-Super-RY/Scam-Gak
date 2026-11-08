<?php

declare(strict_types=1);

/**
 * Unit Test Pohon Keputusan Asisten Panduan Darurat Scam Gak?
 *
 * Menguji:
 * 1. Integritas struktur node 'root' dan cabang utama.
 * 2. Konsistensi referensi 'next' (Zero broken node references di seluruh pohon).
 * 3. Validasi transisi sah vs tidak sah antar-node.
 * 4. Resolusi node & mekanisme fallback aman ke 'root'.
 * 5. Invarian bahasa: Tidak ada kata "Aman" overpromising/penjaminan.
 * 6. Kelengkapan action card, kontak darurat tel:, dan langkah pemulihan.
 *
 * Jalankan: php tests/unit/test_assistant_tree.php
 */

require __DIR__ . '/../../app/bootstrap.php';

$passed = 0;
$failed = 0;

function assert_tree(bool $cond, string $name, string $detail = ''): void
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

echo "========================================================================\n";
echo "UNIT TEST POHON KEPUTUSAN ASISTEN DARURAT (PHP " . PHP_VERSION . ")\n";
echo "========================================================================\n";

// -------------------------------------------------------------------------
// 1. Integritas Pemuatan & Node Root
// -------------------------------------------------------------------------
echo "\n[1] Integritas Pemuatan & Node Root\n";

$tree = assistant_tree();
assert_tree(is_array($tree) && !empty($tree), 'assistant_tree() mengembalikan array konfigurasi tidak kosong');
assert_tree(isset($tree['root']), 'Node "root" terdaftar dalam konfigurasi pohon');

$root = assistant_node('root');
assert_tree($root !== null && $root['id'] === 'root', 'assistant_node("root") mengembalikan node root');
assert_tree(!empty($root['bot_messages']) && is_array($root['bot_messages']), 'Node root memiliki pesan sambutan (bot_messages)');
assert_tree(!empty($root['options']) && is_array($root['options']), 'Node root memiliki daftar opsi cabang');

$rootOptionIds = array_column($root['options'], 'id');
$expectedRootBranches = ['trf_emergency', 'apk_emergency', 'otp_emergency', 'modus_menu'];
$hasAllBranches = count(array_intersect($expectedRootBranches, $rootOptionIds)) === count($expectedRootBranches);
assert_tree($hasAllBranches, 'Node root mencakup 4 cabang utama: trf_emergency, apk_emergency, otp_emergency, modus_menu');

// -------------------------------------------------------------------------
// 2. Zero Broken References (Seluruh opsi mengarah ke node valid)
// -------------------------------------------------------------------------
echo "\n[2] Pemeriksaan Referensi 'next' (Zero Broken References)\n";

$totalNodes = count($tree);
$totalOptions = 0;
$brokenReferences = [];

foreach ($tree as $nodeId => $nodeData) {
    if (!isset($nodeData['options']) || !is_array($nodeData['options'])) {
        continue;
    }
    foreach ($nodeData['options'] as $opt) {
        $totalOptions++;
        $target = $opt['next'] ?? null;
        if (!is_string($target) || !isset($tree[$target])) {
            $brokenReferences[] = "Node '{$nodeId}' -> Opsi '{$opt['label']}' merujuk ke target tidak valid '{$target}'";
        }
    }
}

assert_tree(
    empty($brokenReferences),
    "Zero broken references: Seluruh {$totalOptions} opsi lintas {$totalNodes} node mengarah ke node valid",
    implode('; ', $brokenReferences)
);

// -------------------------------------------------------------------------
// 3. Validasi Transisi Sah vs Tidak Sah
// -------------------------------------------------------------------------
echo "\n[3] Validasi Transisi (assistant_validate_transition)\n";

// Transisi sah langsung
assert_tree(
    assistant_validate_transition('root', 'trf_emergency') === true,
    'Transisi sah: root -> trf_emergency'
);
assert_tree(
    assistant_validate_transition('root', 'apk_emergency') === true,
    'Transisi sah: root -> apk_emergency'
);
assert_tree(
    assistant_validate_transition('trf_emergency', 'trf_bca') === true,
    'Transisi sah: trf_emergency -> trf_bca'
);
assert_tree(
    assistant_validate_transition('modus_menu', 'modus_kurir') === true,
    'Transisi sah: modus_menu -> modus_kurir'
);

// Transisi kembali ke root selalu sah
assert_tree(
    assistant_validate_transition('trf_bca', 'root') === true,
    'Transisi sah: trf_bca -> root (kembali ke menu utama selalu sah)'
);
assert_tree(
    assistant_validate_transition('modus_like', 'root') === true,
    'Transisi sah: modus_like -> root'
);
assert_tree(
    assistant_validate_transition('non_existent', 'root') === true,
    'Transisi sah: unknown_node -> root'
);

// Transisi ilegal (melompat cabang tanpa izin atau ke node asing)
assert_tree(
    assistant_validate_transition('root', 'trf_bca') === false,
    'Transisi ditolak: root -> trf_bca (tidak boleh melompati menu pemilihan bank)'
);
assert_tree(
    assistant_validate_transition('apk_emergency', 'trf_mandiri') === false,
    'Transisi ditolak: apk_emergency -> trf_mandiri'
);
assert_tree(
    assistant_validate_transition('modus_undian', 'trf_bni') === false,
    'Transisi ditolak: modus_undian -> trf_bni'
);
assert_tree(
    assistant_validate_transition('root', 'hacker_node') === false,
    'Transisi ditolak: root -> hacker_node'
);
assert_tree(
    assistant_validate_transition('', 'trf_emergency') === false,
    'Transisi ditolak: node asal kosong'
);
assert_tree(
    assistant_validate_transition('root', '') === false,
    'Transisi ditolak: node tujuan kosong'
);

// -------------------------------------------------------------------------
// 4. Resolusi Node & Fallback Aman
// -------------------------------------------------------------------------
echo "\n[4] Resolusi Node & Fallback Aman (assistant_resolve_node)\n";

$resolvedBca = assistant_resolve_node('trf_bca');
assert_tree($resolvedBca['id'] === 'trf_bca', 'assistant_resolve_node("trf_bca") mengembalikan node trf_bca');

$resolvedUnknown = assistant_resolve_node('node_yang_tidak_pernah_ada');
assert_tree($resolvedUnknown['id'] === 'root', 'assistant_resolve_node(invalid) fallback aman ke "root"');

$resolvedEmpty = assistant_resolve_node('');
assert_tree($resolvedEmpty['id'] === 'root', 'assistant_resolve_node("") fallback aman ke "root"');

assert_tree(assistant_node('invalid_node') === null, 'assistant_node(invalid) mengembalikan null');

// Label opsi helper
assert_tree(
    assistant_option_label('trf_emergency', 'trf_bca') === 'Bank BCA (Halo BCA: 1500888)',
    'assistant_option_label mengembalikan label yang tepat untuk opsi'
);
assert_tree(
    assistant_option_label('any_node', 'root') === 'Kembali ke Menu Utama',
    'assistant_option_label fallback ke "Kembali ke Menu Utama" untuk root'
);

// -------------------------------------------------------------------------
// 5. Invarian Teks: Bebas Kata "Aman" sebagai Jaminan / Overpromising
// -------------------------------------------------------------------------
echo "\n[5] Invarian Teks Bebas Jaminan Kata 'Aman'\n";

$guaranteeViolations = [];

/**
 * Rekursif mencari teks string di seluruh pohon untuk mendeteksi kata "aman"
 * yang berpotensi menjadi janji jaminan palsu (seperti "pasti aman", "dijamin aman", "akun aman").
 */
function scan_text_invariants(mixed $value, string $context, array &$violations): void
{
    if (is_string($value)) {
        // Cek pola jaminan: "pasti aman", "dijamin aman", "dibuat aman", "kondisi aman", "sudah aman", atau kata "aman" berdiri sendiri
        if (preg_match('/\b(pasti\s+aman|dijamin\s+aman|sudah\s+aman|sangat\s+aman|pasti\s+selamat)\b/i', $value, $m)) {
            $violations[] = "{$context}: Ditemukan klaim jaminan berlebih '{$m[0]}'";
        }
        // Pastikan tidak ada kata "Aman" yang berdiri sendiri sebagai label status keselamatan
        if (preg_match('/\bAman\b/', $value)) {
            $violations[] = "{$context}: Ditemukan kata bertuliskan 'Aman'";
        }
    } elseif (is_array($value)) {
        foreach ($value as $k => $v) {
            scan_text_invariants($v, "{$context}.{$k}", $violations);
        }
    }
}

scan_text_invariants($tree, 'assistant_tree', $guaranteeViolations);

assert_tree(
    empty($guaranteeViolations),
    'Zero overpromising guarantee violations: Tidak ada kata "Aman" atau klaim garansi di seluruh pohon keputusan',
    implode('; ', $guaranteeViolations)
);

// -------------------------------------------------------------------------
// 6. Kelengkapan Action Card, Kontak Darurat & Langkah Kritis
// -------------------------------------------------------------------------
echo "\n[6] Kelengkapan Action Card & Langkah Tanggap Darurat\n";

$bankNodes = ['trf_bca', 'trf_mandiri', 'trf_bri', 'trf_bni', 'trf_bsi', 'trf_other'];
foreach ($bankNodes as $bNode) {
    $data = assistant_node($bNode);
    $hasActionCard = !empty($data['action_card']) && !empty($data['action_card']['contacts']);
    $hasSteps = !empty($data['steps']) && count($data['steps']) >= 3;
    assert_tree(
        $hasActionCard && $hasSteps,
        "Node {$bNode} memiliki action_card dengan kontak darurat dan minimal 3 langkah penanganan"
    );
}

// Uji spesifik node APK
$apk = assistant_node('apk_emergency');
$hasAirplaneStep = false;
$hasUninstallStep = false;
$hasBankStep = false;
foreach ($apk['steps'] ?? [] as $st) {
    if (stripos($st, 'Airplane') !== false || stripos($st, 'Pesawat') !== false) {
        $hasAirplaneStep = true;
    }
    if (stripos($st, 'Uninstall') !== false || stripos($st, 'Hapus') !== false) {
        $hasUninstallStep = true;
    }
    if (stripos($st, 'bank') !== false || stripos($st, 'PIN') !== false) {
        $hasBankStep = true;
    }
}
assert_tree(
    $hasAirplaneStep && $hasUninstallStep && $hasBankStep,
    'Node apk_emergency mencakup 3 langkah kritis: Mode Pesawat, Uninstall APK, dan Pengamanan Bank'
);

// Uji spesifik node OTP
$otp = assistant_node('otp_emergency');
$hasPinReset = false;
$hasLogoutStep = false;
$hasCsFreeze = false;
foreach ($otp['steps'] ?? [] as $st) {
    if (stripos($st, 'PIN') !== false || stripos($st, 'kata sandi') !== false) {
        $hasPinReset = true;
    }
    if (stripos($st, 'Keluar') !== false || stripos($st, 'perangkat lain') !== false) {
        $hasLogoutStep = true;
    }
    if (stripos($st, 'Customer Service') !== false || stripos($st, 'pembekuan') !== false || stripos($st, 'bank') !== false) {
        $hasCsFreeze = true;
    }
}
assert_tree(
    $hasPinReset && $hasLogoutStep && $hasCsFreeze,
    'Node otp_emergency mencakup 3 langkah kritis: Ganti PIN/Password, Putus Sesi Perangkat Lain, dan Bekukan Akun'
);

// Ringkasan
echo "\n========================================================================\n";
echo "HASIL UNIT TEST: {$passed} PASS, {$failed} FAIL\n";
echo "========================================================================\n";

if ($failed > 0) {
    exit(1);
}
exit(0);
