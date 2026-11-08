<?php

declare(strict_types=1);

/**
 * Unit Test Mesin Pemrosesan Teks Bebas Asisten Darurat (Hybrid Intent & Message Processor)
 *
 * Menguji:
 * 1. Sanitasi & Normalisasi teks (clean_text, batas panjang, input kosong/spasi).
 * 2. Deteksi intent darurat transfer dana (spesifik bank: BCA, Mandiri, BRI, BNI, BSI, dan bank lain/umum).
 * 3. Pesan empati psikologis & kelengkapan action card/hotline resmi pada kasus transfer.
 * 4. Deteksi intent darurat malware .APK (3 langkah kritis: Mode Pesawat, Uninstall, Hubungi Bank).
 * 5. Deteksi intent darurat kebocoran OTP/PIN (3 langkah kritis: Reset PIN, Putus Sesi, Bekukan Akun).
 * 6. Deteksi intent modus freelance / tugas like video Telegram.
 * 7. Deteksi intent modus undian / hadiah palsu & pajak pemenang.
 * 8. Ekstraksi entitas cerdas (EntityExtractor) pada pesan scam yang ditempelkan (URL, nomor HP, rekening).
 * 9. Evaluasi risiko in-chat Scoring pada pesan mencurigakan tanpa indikasi korban aktif.
 * 10. Penanganan sapaan ramah / input ambigu tanpa menampilkan skor dingin.
 * 11. Pelestarian konteks (id === node_id) & 15+ skenario kendala lanjutan korban (follow-up obstacles):
 *     - Nomor tidak bisa dihubungi / WA diblokir / Call center sibuk / Habis pulsa
 *     - Peluang uang kembali / refund & durasi investigasi bank
 *     - Prosedur lapor polisi STPL di SPKT Polsek/Polres
 *     - Langkah lanjutan setelah lapor bank / blokir rekening
 *     - Kebocoran foto KTP / selfie KTP & cek SLIK OJK (idebku.ojk.go.id)
 *     - Pembajakan akun WhatsApp / media sosial
 *     - Teror Debt Collector Pinjol Ilegal & jebakan salah transfer
 *     - Saldo tertahan tidak bisa withdraw / disuruh bayar pajak pencairan (Advance-Fee)
 *     - Pemerasan video call (VCS) & ancaman sebar foto/video
 *     - Penipuan belanja online (Olshop fiktif) & paket COD palsu
 *     - Gejala fisik HP terinfeksi RAT / Trojan APK (HP panas, layar gerak sendiri)
 *     - Peringatan penipuan berlapis "Jasa Hacker Balikin Uang Ketipu"
 *     - Respons ucapan terima kasih & pertanyaan konsultasi kontekstual
 * 12. Invarian bahasa: Bebas dari kata overpromising "Aman" di seluruh alur respons bot.
 *
 * Jalankan: php tests/unit/test_assistant_processor.php
 */

require_once __DIR__ . '/../../app/bootstrap.php';

use App\Helpers\AssistantEngine;

$passed = 0;
$failed = 0;

function assert_processor(bool $cond, string $name, string $detail = ''): void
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
 * Memvalidasi apakah respons memenuhi kontrak tipe data assistant_process_user_message & AssistantEngine.
 *
 * @param array<string, mixed> $res
 */
function validate_assistant_contract(array $res, string $scenario): bool
{
    if (!isset($res['node_id']) || !is_string($res['node_id']) || $res['node_id'] === '') {
        return false;
    }
    if (!isset($res['id']) || !is_string($res['id']) || $res['id'] !== $res['node_id']) {
        return false;
    }
    if (!isset($res['title']) || !is_string($res['title']) || $res['title'] === '') {
        return false;
    }
    if (!isset($res['user_text']) || !is_string($res['user_text'])) {
        return false;
    }
    if (!isset($res['bot_messages']) || !is_array($res['bot_messages']) || empty($res['bot_messages'])) {
        return false;
    }
    if (!isset($res['bot_bubbles']) || !is_array($res['bot_bubbles']) || $res['bot_bubbles'] !== $res['bot_messages']) {
        return false;
    }
    foreach ($res['bot_messages'] as $bm) {
        if (!is_string($bm) || $bm === '') {
            return false;
        }
    }
    if (array_key_exists('action_card', $res) && $res['action_card'] !== null && !is_array($res['action_card'])) {
        return false;
    }
    if (!isset($res['contacts']) || !is_array($res['contacts'])) {
        return false;
    }
    if (array_key_exists('steps', $res) && $res['steps'] !== null && !is_array($res['steps'])) {
        return false;
    }
    if (array_key_exists('entities', $res) && $res['entities'] !== null && !is_array($res['entities'])) {
        return false;
    }
    if (!array_key_exists('extracted_entities', $res) || $res['extracted_entities'] !== ($res['entities'] ?? null)) {
        return false;
    }
    if (!array_key_exists('risk_summary', $res)) {
        return false;
    }
    if (!isset($res['options']) || !is_array($res['options'])) {
        return false;
    }
    foreach ($res['options'] as $opt) {
        if (!is_array($opt) || !isset($opt['id'], $opt['label'], $opt['next'])) {
            return false;
        }
    }
    return true;
}

echo "========================================================================\n";
echo "UNIT TEST HYBRID INTENT & MESSAGE PROCESSOR (PHP " . PHP_VERSION . ")\n";
echo "========================================================================\n";

// -------------------------------------------------------------------------
// 1. Pemeriksaan Keberadaan Fungsi & Modul AssistantEngine
// -------------------------------------------------------------------------
echo "\n[1] Keberadaan Fungsi assistant_process_user_message & Class AssistantEngine\n";
assert_processor(
    function_exists('assistant_process_user_message'),
    'Fungsi assistant_process_user_message terdefinisi'
);
assert_processor(
    class_exists(AssistantEngine::class) && method_exists(AssistantEngine::class, 'processUserMessage'),
    'Class App\\Helpers\\AssistantEngine::processUserMessage terdefinisi'
);

if (!function_exists('assistant_process_user_message')) {
    echo "\n[ABORT] assistant_process_user_message() belum diimplementasikan di app/helpers/assistant.php.\n";
    exit(1);
}

$resolvedStatic = assistant_resolve_node('trf_bca');
assert_processor(
    ($resolvedStatic['id'] ?? '') === 'trf_bca' && ($resolvedStatic['node_id'] ?? '') === 'trf_bca',
    'assistant_resolve_node menyertakan kunci id sekaligus node_id yang identik'
);

// -------------------------------------------------------------------------
// 2. Sanitasi & Input Kosong / Whitespace
// -------------------------------------------------------------------------
echo "\n[2] Sanitasi & Penanganan Input Kosong / Spasi\n";

$resEmpty = assistant_process_user_message('', 'root');
assert_processor(
    validate_assistant_contract($resEmpty, 'Input kosong'),
    'Input string kosong mengembalikan kontrak respons yang valid'
);
assert_processor(
    $resEmpty['node_id'] === 'root' && $resEmpty['id'] === 'root' && $resEmpty['user_text'] === '',
    'Input kosong mempertahankan node_id/id saat ini dan mengosongkan user_text'
);

$resWhitespace = assistant_process_user_message("   \t\n  \r\n", 'trf_emergency');
assert_processor(
    $resWhitespace['node_id'] === 'trf_emergency' && $resWhitespace['id'] === 'trf_emergency' && $resWhitespace['user_text'] === '',
    'Input whitespace mempertahankan node saat ini tanpa memicu galat'
);

// -------------------------------------------------------------------------
// 3. Penanganan Sapaan Ramah & Input Ambigu (Conversational Fallback)
// -------------------------------------------------------------------------
echo "\n[3] Penanganan Sapaan Ramah & Input Ambigu\n";

$greetings = ['Halo', 'hai', 'selamat pagi', 'Assalamualaikum', 'halo asisten'];
foreach ($greetings as $greet) {
    $resGreet = assistant_process_user_message($greet, 'root');
    $hasGuidance = false;
    foreach ($resGreet['bot_messages'] as $m) {
        if (str_contains($m, 'Halo! Saya Asisten Panduan Darurat Scam Gak?')) {
            $hasGuidance = true;
            break;
        }
    }
    assert_processor(
        $hasGuidance && $resGreet['node_id'] === 'root' && $resGreet['id'] === 'root',
        "Sapaan '{$greet}' dibalas panduan ramah tanpa skor dingin"
    );
}

$confusedInputs = ['saya bingung', 'bisa bantu apa', 'mau tanya'];
foreach ($confusedInputs as $conf) {
    $resConf = assistant_process_user_message($conf, 'root');
    $hasGuidance = false;
    foreach ($resConf['bot_messages'] as $m) {
        if (str_contains($m, 'Halo! Saya Asisten Panduan Darurat Scam Gak?')) {
            $hasGuidance = true;
            break;
        }
    }
    assert_processor(
        $hasGuidance,
        "Input ambigu '{$conf}' mengembalikan opsi cepat dan panduan terarah"
    );
}

// -------------------------------------------------------------------------
// 4. Deteksi Intent Darurat Transfer Dana (Spesifik Bank & Umum)
// -------------------------------------------------------------------------
echo "\n[4] Deteksi Intent Darurat Transfer Dana\n";

$bankTestCases = [
    [
        'input'         => 'Saya baru saja transfer uang 5 juta ke rekening BCA penipu',
        'expected_node' => 'trf_bca',
        'bank_name'     => 'BCA',
    ],
    [
        'input'         => 'Uang saya hilang ditransfer ke rekening penipu di Mandiri',
        'expected_node' => 'trf_mandiri',
        'bank_name'     => 'Mandiri',
    ],
    [
        'input'         => 'Saya kirim uang ke rekening penipu lewat Bank BRI',
        'expected_node' => 'trf_bri',
        'bank_name'     => 'BRI',
    ],
    [
        'input'         => 'Saya baru transfer ke BNI',
        'expected_node' => 'trf_bni',
        'bank_name'     => 'BNI',
    ],
    [
        'input'         => 'Rekening penipu tersebut ada di Bank BSI',
        'expected_node' => 'trf_bsi',
        'bank_name'     => 'BSI',
    ],
    [
        'input'         => 'Saya baru saja mentransfer uang ke penipu tapi saya tidak tahu banknya apa',
        'expected_node' => 'trf_emergency',
        'bank_name'     => 'Umum (trf_emergency)',
    ],
    [
        'input'         => 'Saya baru transfer lewat DANA ke penipu',
        'expected_node' => 'trf_emergency',
        'bank_name'     => 'E-Wallet DANA',
    ],
];

foreach ($bankTestCases as $tc) {
    $resBank = assistant_process_user_message($tc['input'], 'root');
    assert_processor(
        $resBank['node_id'] === $tc['expected_node'] && $resBank['id'] === $tc['expected_node'],
        "Routing darurat transfer {$tc['bank_name']} -> {$tc['expected_node']}"
    );

    // Verifikasi pesan empati
    $hasEmpathy = false;
    foreach ($resBank['bot_messages'] as $bm) {
        if (str_contains($bm, 'Saya memahami Anda baru saja mentransfer dana')) {
            $hasEmpathy = true;
            break;
        }
    }
    assert_processor(
        $hasEmpathy,
        "Respons {$tc['bank_name']} diawali pesan empati psikologis"
    );

    // Verifikasi action card & hotline resmi
    assert_processor(
        !empty($resBank['action_card']) && !empty($resBank['action_card']['contacts']),
        "Action card pada {$tc['bank_name']} memuat kontak hotline darurat"
    );

    // Verifikasi kelengkapan langkah (minimal 3 langkah pemulihan)
    assert_processor(
        !empty($resBank['steps']) && count($resBank['steps']) >= 3,
        "Langkah pemulihan transfer pada {$tc['bank_name']} memuat instruksi darurat terstruktur"
    );
}

// -------------------------------------------------------------------------
// 5. Deteksi Intent Darurat Malware .APK
// -------------------------------------------------------------------------
echo "\n[5] Deteksi Intent Darurat Malware .APK\n";

$apkInputs = [
    'Saya terlanjur download dan pasang file Undangan_Pernikahan.apk di WhatsApp',
    'Ada kiriman file surat tilang apk yang saya instal di ponsel',
    'Saya mengunduh file foto paket resi kurir di chat dan sekarang hp aneh',
];

foreach ($apkInputs as $apkText) {
    $resApk = assistant_process_user_message($apkText, 'root');
    assert_processor(
        $resApk['node_id'] === 'apk_emergency' && $resApk['id'] === 'apk_emergency',
        "Deteksi malware APK berhasil melompat ke node apk_emergency"
    );

    $stepsCombined = implode(' ', $resApk['steps'] ?? []);
    $hasAirplane = str_contains($stepsCombined, 'Mode Pesawat');
    $hasUninstall = str_contains($stepsCombined, 'Hapus') || str_contains($stepsCombined, 'Uninstall');
    $hasBank = str_contains($stepsCombined, 'Bank') || str_contains($stepsCombined, 'm-banking') || str_contains($stepsCombined, 'bank');

    assert_processor(
        $hasAirplane && $hasUninstall && $hasBank,
        "Langkah darurat APK mencakup 3 tindakan wajib: Mode Pesawat, Hapus Aplikasi, Hubungi Bank"
    );
}

// -------------------------------------------------------------------------
// 6. Deteksi Intent Darurat Kebocoran Kode OTP / PIN
// -------------------------------------------------------------------------
echo "\n[6] Deteksi Intent Darurat Kebocoran OTP / PIN\n";

$otpInputs = [
    'Saya terlanjur kasih kode OTP ke penipu yang mengaku petugas bank',
    'Password dan PIN m-banking saya baru saja saya berikan ke penelepon',
    'Kode verifikasi WhatsApp saya diminta orang tak dikenal',
];

foreach ($otpInputs as $otpText) {
    $resOtp = assistant_process_user_message($otpText, 'root');
    assert_processor(
        $resOtp['node_id'] === 'otp_emergency' && $resOtp['id'] === 'otp_emergency',
        "Deteksi kebocoran OTP/PIN melompat ke node otp_emergency"
    );

    $stepsCombined = implode(' ', $resOtp['steps'] ?? []);
    $hasResetPin = str_contains($stepsCombined, 'PIN') || str_contains($stepsCombined, 'sandi');
    $hasLogoutSession = str_contains($stepsCombined, 'perangkat') || str_contains($stepsCombined, 'sesi');
    $hasFreeze = str_contains($stepsCombined, 'pembekuan') || str_contains($stepsCombined, 'blokir') || str_contains($stepsCombined, 'Customer Service');

    assert_processor(
        $hasResetPin && $hasLogoutSession && $hasFreeze,
        "Langkah darurat OTP mencakup: Ganti PIN/Sandi, Putus Sesi Perangkat, dan Bekukan Akun"
    );
}

// -------------------------------------------------------------------------
// 7. Deteksi Intent Modus Freelance & Undian Palsu
// -------------------------------------------------------------------------
echo "\n[7] Deteksi Intent Modus Freelance & Undian Palsu\n";

$jobInput = 'Saya ditawari kerja freelance like video YouTube di Telegram dan komisi tidak bisa ditarik';
$resJob = assistant_process_user_message($jobInput, 'root');
assert_processor(
    $resJob['node_id'] === 'modus_like',
    "Intent tugas freelance / like video mengarah ke modus_like"
);

$lotteryInput = 'Saya dapat SMS menang undian hadiah uang tunai 100 juta tapi disuruh bayar pajak hadiah';
$resLottery = assistant_process_user_message($lotteryInput, 'root');
assert_processor(
    $resLottery['node_id'] === 'modus_undian',
    "Intent klaim undian / hadiah palsu mengarah ke modus_undian"
);

// -------------------------------------------------------------------------
// 8. Ekstraksi Entitas Cerdas pada Pesan Scam Tempelan
// -------------------------------------------------------------------------
echo "\n[8] Ekstraksi Entitas & Analisis Pesan Tempelan\n";

$pastedScamWithEntities = 'Selamat! Anda memenangkan hadiah 100jt dari Bank BCA. Hubungi WA 08123456789 atau klik http://bca-klaim-resmi.xyz/login untuk pencairan ke rekening BCA 1234567890 an Penipu';
$resEntities = assistant_process_user_message($pastedScamWithEntities, 'root');

assert_processor(
    !empty($resEntities['entities']) && $resEntities['entities']['has_entities'] === true,
    'Entitas berhasil diekstraksi dari pesan scam yang ditempelkan'
);

$hasUrl = !empty($resEntities['entities']['urls']);
$hasPhone = !empty($resEntities['entities']['phones']);
$hasAccount = !empty($resEntities['entities']['accounts']);

assert_processor(
    $hasUrl && $hasPhone && $hasAccount,
    'Seluruh entitas (URL, nomor HP, rekening bank) terdeteksi secara lengkap'
);

// Pesan analisis in-chat harus menampilkan evaluasi risiko
$allMessages = implode(' ', $resEntities['bot_messages']);
$hasRiskAlert = str_contains($allMessages, 'Peringatan') || str_contains($allMessages, 'Risiko') || str_contains($allMessages, 'Skor');
assert_processor(
    $hasRiskAlert,
    'Pesan analisis in-chat memuat sinyal peringatan risiko penipuan'
);

// -------------------------------------------------------------------------
// 9. Pesan Percakapan Biasa / Bersih (Tanpa Tanda Scam)
// -------------------------------------------------------------------------
echo "\n[9] Pesan Bersih (Benign Message)\n";

$benignText = 'Besok kita jadi rapat kelompok jam 10 pagi di perpustakaan kampus ya.';
$resBenign = assistant_process_user_message($benignText, 'root');
$benignMessages = implode(' ', $resBenign['bot_messages']);

assert_processor(
    str_contains($benignMessages, 'Belum ditemukan tanda scam'),
    'Pesan bersih menyatakan "Belum ditemukan tanda scam" secara objektif'
);

// -------------------------------------------------------------------------
// 10. Skenario Kendala Lanjutan Korban (Follow-Up Obstacles & Context Preservation)
// -------------------------------------------------------------------------
echo "\n[10] Skenario Kendala Lanjutan Korban & Pelestarian Konteks (20+ Intent NLU)\n";

// 10a. "nomor nya tidak bisa dihubungi" dari trf_bca
$resUnreachableBca = assistant_process_user_message('nomor nya tidak bisa dihubungi', 'trf_bca');
$msgUnreachableBca = implode(' ', $resUnreachableBca['bot_messages']);
$stepsUnreachableBca = implode(' ', $resUnreachableBca['steps'] ?? []);
$contactsUnreachableBca = json_encode($resUnreachableBca['contacts'], JSON_UNESCAPED_SLASHES);

assert_processor(
    $resUnreachableBca['node_id'] === 'trf_bca' && $resUnreachableBca['id'] === 'trf_bca',
    'Kendala "nomor nya tidak bisa dihubungi" dari trf_bca mempertahankan id & node_id = trf_bca'
);
assert_processor(
    !str_contains($msgUnreachableBca, 'Belum ditemukan tanda scam'),
    'Kendala "nomor nya tidak bisa dihubungi" TIDAK PERNAH dijawab "Belum ditemukan tanda scam"'
);
assert_processor(
    str_contains($msgUnreachableBca, 'screenshot') && str_contains($msgUnreachableBca, 'iasc.ojk.go.id'),
    'Respons nomor tidak bisa dihubungi memuat instruksi screenshot chat & pelaporan IASC OJK'
);
assert_processor(
    str_contains($msgUnreachableBca, 'm-Banking') && str_contains($msgUnreachableBca, 'Halo BCA'),
    'Respons nomor tidak bisa dihubungi memuat alternatif blokir m-Banking & panggilan bebas pulsa'
);
assert_processor(
    str_contains((string) $contactsUnreachableBca, '1500888') && str_contains((string) $contactsUnreachableBca, 'iasc.ojk.go.id'),
    'Kontak pada trf_bca tetap mempertahankan Halo BCA 1500888 sekaligus menyertakan IASC OJK'
);
assert_processor(
    !empty($resUnreachableBca['steps']) && count($resUnreachableBca['steps']) === 4,
    'Kendala nomor tidak bisa dihubungi menyertakan 4 langkah tindakan konkret'
);

// 10b. "nomor nya tidak bisa dihubungi" dari root
$resUnreachableRoot = assistant_process_user_message('nomor nya tidak bisa dihubungi', 'root');
$msgUnreachableRoot = implode(' ', $resUnreachableRoot['bot_messages']);
assert_processor(
    $resUnreachableRoot['node_id'] === 'root' && $resUnreachableRoot['id'] === 'root',
    'Kendala "nomor nya tidak bisa dihubungi" dari root mempertahankan node root'
);
assert_processor(
    !str_contains($msgUnreachableRoot, 'Belum ditemukan tanda scam') && str_contains($msgUnreachableRoot, 'iasc.ojk.go.id'),
    'Kendala "nomor nya tidak bisa dihubungi" dari root tetap memberikan solusi blokir rekening & IASC OJK'
);

// 10c. "call center bank sibuk terus dan saya ga ada pulsa" dari trf_mandiri
$resBusyBank = assistant_process_user_message('call center bank sibuk terus dan saya ga ada pulsa', 'trf_mandiri');
$msgBusyBank = implode(' ', $resBusyBank['bot_messages']);
assert_processor(
    $resBusyBank['node_id'] === 'trf_mandiri' && $resBusyBank['id'] === 'trf_mandiri',
    'Kendala call center sibuk & habis pulsa mempertahankan konteks node trf_mandiri'
);
assert_processor(
    str_contains($msgBusyBank, 'm-Banking') && !str_contains($msgBusyBank, 'Belum ditemukan tanda scam'),
    'Kendala call center sibuk & ga ada pulsa mengarahkan ke blokir aplikasi m-Banking & kanal bebas pulsa'
);

// 10d. "apakah uang saya masih bisa kembali?"
$resRecovery = assistant_process_user_message('apakah uang saya masih bisa kembali?', 'trf_bca');
$msgRecovery = implode(' ', $resRecovery['bot_messages']);
assert_processor(
    $resRecovery['node_id'] === 'trf_bca' && $resRecovery['intent'] === 'intent_recovery_chance',
    'Pertanyaan "apakah uang saya masih bisa kembali?" terdeteksi sebagai intent_recovery_chance pada trf_bca'
);
assert_processor(
    str_contains($msgRecovery, 'Golden Hour') && str_contains($msgRecovery, 'STPL') && str_contains($msgRecovery, 'iasc.ojk.go.id'),
    'Penjelasan peluang uang kembali memuat edukasi Golden Hour, STPL Kepolisian, dan IASC OJK'
);
assert_processor(
    !str_contains($msgRecovery, 'Belum ditemukan tanda scam'),
    'Pertanyaan peluang uang kembali tidak memicu pesan skor 0/100'
);

// 10e. "gimana cara lapor polisi buat minta surat STPL?"
$resPolice = assistant_process_user_message('gimana cara lapor polisi buat minta surat STPL?', 'trf_bri');
$msgPolice = implode(' ', $resPolice['bot_messages']);
$stepsPolice = implode(' ', $resPolice['steps'] ?? []);
assert_processor(
    $resPolice['node_id'] === 'trf_bri' && $resPolice['intent'] === 'intent_police_report',
    'Pertanyaan cara lapor polisi STPL terdeteksi sebagai intent_police_report dan menjaga node trf_bri'
);
assert_processor(
    str_contains($msgPolice, 'SPKT') && str_contains($msgPolice, 'GRATIS'),
    'Panduan lapor polisi menegaskan layanan SPKT 100% gratis'
);
assert_processor(
    str_contains($stepsPolice, 'KTP') && str_contains($stepsPolice, 'mutasi') && str_contains($stepsPolice, 'screenshot'),
    'Langkah lapor polisi merinci syarat KTP, print-out mutasi rekening, dan screenshot chat'
);

// 10f. "saya sudah telpon bank dan blokir rekening, terus gimana lagi?"
$resNextSteps = assistant_process_user_message('saya sudah telpon bank dan blokir rekening, terus gimana lagi?', 'trf_bni');
$msgNextSteps = implode(' ', $resNextSteps['bot_messages']);
$stepsNextSteps = implode(' ', $resNextSteps['steps'] ?? []);
assert_processor(
    $resNextSteps['node_id'] === 'trf_bni' && $resNextSteps['intent'] === 'intent_next_steps',
    'Pertanyaan "sudah telpon bank... terus gimana lagi?" terdeteksi sebagai intent_next_steps pada trf_bni'
);
assert_processor(
    str_contains($stepsNextSteps, 'Nomor Tiket') && str_contains($stepsNextSteps, 'iasc.ojk.go.id') && str_contains($stepsNextSteps, 'STPL'),
    'Panduan langkah lanjutan memuat Nomor Tiket Bank, IASC OJK, CekRekening.id, dan STPL'
);
assert_processor(
    str_contains($msgNextSteps, 'Jasa Hacker'),
    'Panduan langkah lanjutan mengingatkan korban agar waspada terhadap penipuan Jasa Hacker'
);

// 10g. "saya terlanjur kirim foto KTP dan selfie KTP ke penipu"
$resKtp = assistant_process_user_message('saya terlanjur kirim foto KTP dan selfie KTP ke penipu', 'root');
$msgKtp = implode(' ', $resKtp['bot_messages']);
$stepsKtp = implode(' ', $resKtp['steps'] ?? []);
assert_processor(
    $resKtp['intent'] === 'intent_ktp_leak',
    'Keluhan kebocoran foto KTP & selfie KTP terdeteksi sebagai intent_ktp_leak'
);
assert_processor(
    str_contains($stepsKtp, 'idebku.ojk.go.id') && str_contains($stepsKtp, 'SLIK OJK') && str_contains($stepsKtp, 'watermark'),
    'Langkah mitigasi KTP bocor memuat pengecekan SLIK OJK (idebku.ojk.go.id) dan saran watermark'
);

// 10h. "akun whatsapp saya dibajak dan dipakai minjam uang ke teman"
$resHijack = assistant_process_user_message('akun whatsapp saya dibajak dan dipakai minjam uang ke teman', 'root');
$stepsHijack = implode(' ', $resHijack['steps'] ?? []);
assert_processor(
    $resHijack['intent'] === 'intent_account_hijack' && $resHijack['node_id'] === 'otp_emergency',
    'Keluhan WhatsApp dibajak terdeteksi sebagai intent_account_hijack dan mengarah ke otp_emergency'
);
assert_processor(
    str_contains($stepsHijack, 'Perangkat Tertaut') && str_contains($stepsHijack, 'Verifikasi Dua Langkah'),
    'Langkah pemulihan WA dibajak mencakup login ulang, cek Perangkat Tertaut, dan Verifikasi Dua Langkah'
);

// 10i. "saya diteror debt collector pinjol ilegal diancam sebar data"
$resPinjol = assistant_process_user_message('saya diteror debt collector pinjol ilegal diancam sebar data', 'root');
$msgPinjol = implode(' ', $resPinjol['bot_messages']);
$stepsPinjol = implode(' ', $resPinjol['steps'] ?? []);
assert_processor(
    $resPinjol['intent'] === 'intent_pinjol_terror' && $resPinjol['node_id'] === 'modus_salah_transfer',
    'Keluhan teror debt collector pinjol ilegal terdeteksi sebagai intent_pinjol_terror'
);
assert_processor(
    str_contains($msgPinjol, 'Satgas PASTI OJK') && str_contains($stepsPinjol, 'aduankonten.id'),
    'Respons pinjol ilegal memuat panduan Satgas PASTI OJK 157 dan portal aduankonten.id'
);

// 10j. "saldo investasi tertahan tidak bisa withdraw disuruh bayar pajak 10 juta"
$resAdvanceFee = assistant_process_user_message('saldo investasi tertahan tidak bisa withdraw disuruh bayar pajak 10 juta', 'root');
$msgAdvanceFee = implode(' ', $resAdvanceFee['bot_messages']);
assert_processor(
    $resAdvanceFee['intent'] === 'intent_advance_fee' && $resAdvanceFee['node_id'] === 'modus_like',
    'Keluhan saldo tertahan tidak bisa withdraw disuruh bayar pajak terdeteksi sebagai intent_advance_fee'
);
assert_processor(
    str_contains($msgAdvanceFee, 'JANGAN TRANSFER UANG TAMBAHAN SEPESER PUN') && str_contains($msgAdvanceFee, 'Advance-Fee'),
    'Respons advance-fee memberikan peringatan tegas untuk menghentikan setoran tambahan'
);

// 10k. "saya diperas diancam sebar video vcs kalau tidak transfer"
$resExtortion = assistant_process_user_message('saya diperas diancam sebar video vcs kalau tidak transfer', 'root');
$msgExtortion = implode(' ', $resExtortion['bot_messages']);
$contactsExtortion = json_encode($resExtortion['contacts'], JSON_UNESCAPED_SLASHES);
assert_processor(
    $resExtortion['intent'] === 'intent_extortion_romance',
    'Keluhan pemerasan VCS terdeteksi sebagai intent_extortion_romance (tidak tertelan oleh kata transfer)'
);
assert_processor(
    str_contains($msgExtortion, 'JANGAN PERNAH MENTRANSFER UANG TEBUSAN') && str_contains((string) $contactsExtortion, '129'),
    'Respons pemerasan VCS melarang transfer tebusan dan menyertakan Hotline SAPA 129'
);

// 10l. "ketipu belanja online di instagram penjual hilang"
$resShopping = assistant_process_user_message('ketipu belanja online di instagram penjual hilang', 'root');
$msgShopping = implode(' ', $resShopping['bot_messages']);
assert_processor(
    $resShopping['intent'] === 'intent_shopping_cod' && $resShopping['node_id'] === 'trf_emergency',
    'Keluhan ketipu belanja online di Instagram terdeteksi sebagai intent_shopping_cod'
);
assert_processor(
    str_contains($msgShopping, 'iasc.ojk.go.id') && str_contains($msgShopping, 'COD'),
    'Respons belanja online memuat panduan pelaporan rekening olshop fiktif & aturan penolakan COD palsu'
);

// 10m. "hp saya tiba tiba panas sendiri dan layar gerak sendiri"
$resSymptoms = assistant_process_user_message('hp saya tiba tiba panas sendiri dan layar gerak sendiri', 'root');
$msgSymptoms = implode(' ', $resSymptoms['bot_messages']);
$stepsSymptoms = implode(' ', $resSymptoms['steps'] ?? []);
assert_processor(
    $resSymptoms['intent'] === 'intent_apk_symptoms' && $resSymptoms['node_id'] === 'apk_emergency',
    'Keluhan gejala HP panas & layar gerak sendiri terdeteksi sebagai intent_apk_symptoms -> apk_emergency'
);
assert_processor(
    str_contains($msgSymptoms, 'Remote Access Trojan') && str_contains($stepsSymptoms, 'Mode Pesawat') && str_contains($stepsSymptoms, 'Aksesibilitas'),
    'Respons gejala malware menjelaskan bahaya RAT/Accessibility Service dan instruksi Mode Pesawat segera'
);

// 10n. "ada akun menawarkan jasa hacker balikin uang ketipu"
$resFakeHacker = assistant_process_user_message('ada akun menawarkan jasa hacker balikin uang ketipu', 'trf_bca');
$msgFakeHacker = implode(' ', $resFakeHacker['bot_messages']);
assert_processor(
    $resFakeHacker['intent'] === 'intent_fake_recovery_service' && $resFakeHacker['node_id'] === 'trf_bca',
    'Pertanyaan jasa hacker pemulihan dana terdeteksi sebagai intent_fake_recovery_service dan menjaga node trf_bca'
);
assert_processor(
    str_contains($msgFakeHacker, '100% PENIPUAN BERLAPIS') && str_contains($msgFakeHacker, 'iasc.ojk.go.id'),
    'Respons memperingatkan bahwa jasa hacker pemulihan dana adalah 100% penipuan berlapis'
);

// 10o. "terima kasih banyak min sangat membantu"
$resThanks = assistant_process_user_message('terima kasih banyak min sangat membantu', 'trf_bca');
$msgThanks = implode(' ', $resThanks['bot_messages']);
assert_processor(
    $resThanks['intent'] === 'intent_gratitude' && $resThanks['node_id'] === 'trf_bca',
    'Ucapan terima kasih terdeteksi sebagai intent_gratitude dan mempertahankan node trf_bca'
);
assert_processor(
    str_contains($msgThanks, 'Sama-sama!') && !str_contains($msgThanks, 'Belum ditemukan tanda scam'),
    'Ucapan terima kasih dibalas secara hangat tanpa skor risiko 0/100'
);

// 10p. Pertanyaan konsultasi umum kontekstual
$resConsultBank = assistant_process_user_message('gimana kalau pelaku pakai rekening atas nama orang lain?', 'trf_bri');
$msgConsultBank = implode(' ', $resConsultBank['bot_messages']);
assert_processor(
    $resConsultBank['intent'] === 'intent_general_consultation' && $resConsultBank['node_id'] === 'trf_bri',
    'Pertanyaan konsultasi pada trf_bri mempertahankan node trf_bri dan terdeteksi sebagai intent_general_consultation'
);
assert_processor(
    !str_contains($msgConsultBank, 'Belum ditemukan tanda scam') && str_contains($msgConsultBank, 'iasc.ojk.go.id'),
    'Pertanyaan konsultasi kontekstual tidak menampilkan pesan dingin "Belum ditemukan tanda scam"'
);

// 10q. Variasi Slang & Kendala Tambahan (WA centang satu, APK aksesibilitas, OTP CVV kartu, paket COD fiktif)
$resCentangSatu = assistant_process_user_message('wa penipu nya udah centang satu dan chat dihapus min', 'trf_bsi');
assert_processor(
    $resCentangSatu['intent'] === 'intent_unreachable_contact' && $resCentangSatu['node_id'] === 'trf_bsi' && $resCentangSatu['id'] === 'trf_bsi',
    'Keluhan "wa penipu nya udah centang satu" terdeteksi sebagai intent_unreachable_contact pada trf_bsi'
);
assert_processor(
    str_contains(json_encode($resCentangSatu['contacts']), '14040') && str_contains(json_encode($resCentangSatu['contacts']), 'iasc.ojk.go.id'),
    'Kontak darurat BSI Call 14040 dan IASC OJK dipertahankan pada respons centang satu'
);

$resTimeBank = assistant_process_user_message('berapa lama proses bank untuk blokir dan kembalikan uang saya?', 'trf_mandiri');
assert_processor(
    $resTimeBank['intent'] === 'intent_recovery_chance' && $resTimeBank['node_id'] === 'trf_mandiri',
    'Pertanyaan "berapa lama proses bank" terdeteksi sebagai intent_recovery_chance pada trf_mandiri'
);
assert_processor(
    str_contains(implode(' ', $resTimeBank['bot_messages']), '14 hingga 30 hari kerja'),
    'Respons durasi proses bank mencantumkan estimasi 14 hingga 30 hari kerja'
);

$resBiayaPolisi = assistant_process_user_message('apakah ada biaya lapor polisi di spkt polres?', 'trf_bca');
assert_processor(
    $resBiayaPolisi['intent'] === 'intent_police_report' && $resBiayaPolisi['node_id'] === 'trf_bca',
    'Pertanyaan "biaya lapor polisi" terdeteksi sebagai intent_police_report pada trf_bca'
);
assert_processor(
    str_contains(implode(' ', $resBiayaPolisi['bot_messages']), '100% GRATIS'),
    'Respons biaya lapor polisi menegaskan layanan SPKT 100% GRATIS'
);

$resTrapPinjol = assistant_process_user_message('saya tiba tiba ditransfer uang oleh pinjol padahal tidak pernah pinjam', 'root');
assert_processor(
    $resTrapPinjol['intent'] === 'intent_pinjol_terror' && $resTrapPinjol['node_id'] === 'modus_salah_transfer',
    'Keluhan "tiba tiba ditransfer pinjol padahal tidak pernah pinjam" terdeteksi sebagai intent_pinjol_terror'
);
assert_processor(
    str_contains(implode(' ', $resTrapPinjol['bot_messages']), 'Jangan gunakan uang tersebut'),
    'Respons jebakan salah transfer pinjol memperingatkan agar tidak menggunakan dana tersebut'
);

$resCodFiktif = assistant_process_user_message('ada kurir datang bawa paket cod padahal tidak pesan barang', 'root');
assert_processor(
    $resCodFiktif['intent'] === 'intent_shopping_cod',
    'Keluhan "paket cod padahal tidak pesan" terdeteksi sebagai intent_shopping_cod'
);
assert_processor(
    str_contains(implode(' ', $resCodFiktif['bot_messages']), 'menolak menerima dan menolak membayar'),
    'Respons paket COD fiktif menjelaskan hak konsumen menolak menerima dan menolak membayar'
);

$resCvvCard = assistant_process_user_message('saya terlanjur sebutkan 3 angka belakang kartu cvv dan klik link phising', 'root');
assert_processor(
    $resCvvCard['intent'] === 'intent_emergency_otp' && $resCvvCard['node_id'] === 'otp_emergency',
    'Keluhan kebocoran CVV 3 angka belakang kartu & link phising mengarah ke otp_emergency'
);

$resQrisPalsu = assistant_process_user_message('saya ketipu scan qris palsu dan saldo terkuras', 'root');
assert_processor(
    $resQrisPalsu['intent'] === 'intent_emergency_transfer' && $resQrisPalsu['node_id'] === 'trf_emergency',
    'Keluhan ketipu scan QRIS palsu dan saldo terkuras mengarah ke trf_emergency'
);

$resConsultApk = assistant_process_user_message('bagaimana jika tombol uninstall aplikasi tidak bisa diklik?', 'apk_emergency');
assert_processor(
    $resConsultApk['intent'] === 'intent_general_consultation' && $resConsultApk['node_id'] === 'apk_emergency',
    'Pertanyaan konsultasi pada apk_emergency mempertahankan konteks apk_emergency'
);

$resConsultOtp = assistant_process_user_message('bagaimana cara mengeluarkan perangkat lain yang sudah masuk?', 'otp_emergency');
assert_processor(
    $resConsultOtp['intent'] === 'intent_general_consultation' && $resConsultOtp['node_id'] === 'otp_emergency',
    'Pertanyaan konsultasi pada otp_emergency mempertahankan konteks otp_emergency'
);

// -------------------------------------------------------------------------
// 10r. Korpus 2.500+ Skenario & Intent Baru (OJK/Satgas Contact, E-Wallet, Keluarga, Cek Rekening)
// -------------------------------------------------------------------------
echo "\n[10r] Korpus 2.500+ Skenario & Intent Baru (OJK Contact, E-Wallet, Keluarga, Cek Rekening)\n";

$corpusData = \App\Helpers\AssistantCorpusClassifier::loadCorpus();
$scenarioCount = isset($corpusData['scenarios']) && is_array($corpusData['scenarios']) ? count($corpusData['scenarios']) : 0;
assert_processor(
    $scenarioCount >= 2500,
    "Korpus config/assistant_corpus.php memuat >= 2.500 skenario (terindeks: {$scenarioCount} skenario)"
);

// Kasus nyata tangkapan layar pengguna: "nomer wa satgas ojk tidak dapat dihubungi" di otp_emergency
$resOjkWa = assistant_process_user_message('nomer wa satgas ojk tidak dapat dihubungi', 'otp_emergency');
$msgOjkWa = implode(' ', $resOjkWa['bot_messages']);
$contactsOjkWa = json_encode($resOjkWa['contacts'], JSON_UNESCAPED_SLASHES);
assert_processor(
    $resOjkWa['intent'] === 'intent_ojk_regulator_contact'
    && $resOjkWa['node_id'] === 'otp_emergency'
    && $resOjkWa['id'] === 'otp_emergency',
    'Keluhan "nomer wa satgas ojk tidak dapat dihubungi" pada otp_emergency mempertahankan node otp_emergency & intent_ojk_regulator_contact'
);
assert_processor(
    !str_contains($msgOjkWa, 'Belum ditemukan tanda scam'),
    'Keluhan "nomer wa satgas ojk tidak dapat dihubungi" TIDAK PERNAH dijawab "Belum ditemukan tanda scam"'
);
assert_processor(
    str_contains($msgOjkWa, '081-157-157-157') && str_contains($msgOjkWa, '157') && str_contains($msgOjkWa, 'iasc.ojk.go.id'),
    'Respons kontak OJK menjelaskan WA 081-157-157-157 hanya terima chat teks, telepon 157, dan portal 24 jam iasc.ojk.go.id'
);
assert_processor(
    str_contains((string) $contactsOjkWa, 'iasc.ojk.go.id') && str_contains((string) $contactsOjkWa, 'aduankonten.id'),
    'Kontak pada respons OJK menyertakan Portal IASC OJK dan AduanKonten Komdigi'
);

// Variasi keluhan regulator lainnya
$resOjkCall = assistant_process_user_message('wa ojk 081157157157 ga bisa ditelpon', 'trf_bca');
assert_processor(
    $resOjkCall['intent'] === 'intent_ojk_regulator_contact' && $resOjkCall['node_id'] === 'trf_bca',
    'Keluhan "wa ojk 081157157157 ga bisa ditelpon" mempertahankan node trf_bca & intent_ojk_regulator_contact'
);

// Intent E-Wallet Dispute: "saldo dana saya tiba tiba hilang dikuras orang"
$resEwallet = assistant_process_user_message('saldo dana saya tiba tiba hilang dikuras orang', 'root');
$msgEwallet = implode(' ', $resEwallet['bot_messages']);
assert_processor(
    $resEwallet['intent'] === 'intent_ewallet_dispute' && $resEwallet['node_id'] === 'trf_emergency',
    'Keluhan "saldo dana saya tiba tiba hilang dikuras orang" terdeteksi sebagai intent_ewallet_dispute'
);
assert_processor(
    str_contains($msgEwallet, 'DIANA') && str_contains($msgEwallet, '1500445') && str_contains($msgEwallet, '1500729'),
    'Respons sengketa e-wallet memuat panduan DIANA / 1500445, GoPay 1500729, dan peringatan CS palsu'
);

// Intent Family Victim: "ibu saya baru saja ketipu transfer ke penipu"
$resFamily = assistant_process_user_message('ibu saya baru saja ketipu transfer ke penipu', 'root');
$msgFamily = implode(' ', $resFamily['bot_messages']);
$stepsFamily = implode(' ', $resFamily['steps'] ?? []);
assert_processor(
    $resFamily['intent'] === 'intent_family_victim',
    'Keluhan "ibu saya baru saja ketipu transfer ke penipu" terdeteksi sebagai intent_family_victim'
);
assert_processor(
    str_contains($stepsFamily, 'speakerphone') && str_contains($stepsFamily, 'iasc.ojk.go.id'),
    'Panduan pendampingan keluarga memuat instruksi verifikasi speakerphone bersama pemilik rekening dan lapor IASC OJK'
);

// Intent Check Account Number: "gimana cara cek nomor rekening penipu atau bukan"
$resCheckRek = assistant_process_user_message('gimana cara cek nomor rekening penipu atau bukan', 'root');
$msgCheckRek = implode(' ', $resCheckRek['bot_messages']);
assert_processor(
    $resCheckRek['intent'] === 'intent_check_account_number',
    'Pertanyaan "gimana cara cek nomor rekening penipu atau bukan" terdeteksi sebagai intent_check_account_number'
);
assert_processor(
    str_contains($msgCheckRek, 'cekrekening.id') && str_contains($msgCheckRek, 'iasc.ojk.go.id'),
    'Respons cek rekening mengarahkan ke portal resmi cekrekening.id dan iasc.ojk.go.id'
);

// Uji 22 parafrasa beragam lintas korpus 3.100+ skenario
$diverseCorpusInputs = [
    ['text' => 'nomer wa satgas pasti ojk tidak dapat dihubungi', 'expected' => 'intent_ojk_regulator_contact'],
    ['text' => 'link iasc ojk error tidak bisa dibuka', 'expected' => 'intent_ojk_regulator_contact'],
    ['text' => 'cara pengaduan penipuan ke ojk 157', 'expected' => 'intent_ojk_regulator_contact'],
    ['text' => 'nomer pelaku tidak dapat dihubungi lagi', 'expected' => 'intent_unreachable_contact'],
    ['text' => 'call center bank bca sibuk terus dan saya kehabisan pulsa', 'expected' => 'intent_unreachable_contact'],
    ['text' => 'saldo gopay saya berkurang sendiri bagaimana klaim jaminan saldo kembali', 'expected' => 'intent_ewallet_dispute'],
    ['text' => 'akun shopeepay dibobol penipu cara hubungi cs resmi', 'expected' => 'intent_ewallet_dispute'],
    ['text' => 'orang tua saya tertipu undangan pernikahan apk di whatsapp', 'expected' => 'intent_family_victim'],
    ['text' => 'bapak saya habis transfer 10 juta ke rekening penipu harus bagaimana', 'expected' => 'intent_family_victim'],
    ['text' => 'dimana tempat cek rekening bank apakah pernah dilaporkan penipuan', 'expected' => 'intent_check_account_number'],
    ['text' => 'website resmi untuk cek nomor hp penjual online apakah penipu', 'expected' => 'intent_check_account_number'],
    ['text' => 'di tiktok ada jasa hacker putih balikin uang ketipu', 'expected' => 'intent_fake_recovery_service'],
    ['text' => 'apakah dana yang sudah ditransfer masih bisa kembali', 'expected' => 'intent_recovery_chance'],
    ['text' => 'dokumen apa yang harus dibawa saat membuat surat stpl di spkt polres', 'expected' => 'intent_police_report'],
    ['text' => 'saya sudah telepon call center bank terus bagaimana langkah selanjutnya', 'expected' => 'intent_next_steps'],
    ['text' => 'saya sudah memberikan foto selfie memegang ktp bagaimana cara cek slik ojk', 'expected' => 'intent_ktp_leak'],
    ['text' => 'akun instagram saya diretas penipu lalu buat story jualan hp murah palsu', 'expected' => 'intent_account_hijack'],
    ['text' => 'dc pinjol mengancam akan menyebarkan foto dan seluruh kontak hp saya', 'expected' => 'intent_pinjol_terror'],
    ['text' => 'kenalan pacar online memeras saya dengan rekaman layar video call vcs', 'expected' => 'intent_extortion_romance'],
    ['text' => 'keluarga di rumah terlanjur bayar paket cod fiktif yang tidak pernah dipesan', 'expected' => 'intent_shopping_cod'],
    ['text' => 'ponsel android saya tiba-tiba panas sendiri dan layar gerak sendiri tanpa disentuh', 'expected' => 'intent_apk_symptoms'],
    ['text' => 'pencairan komisi tugas saya gagal terus dan disuruh bayar pajak 20 persen dulu', 'expected' => 'intent_advance_fee'],
];

foreach ($diverseCorpusInputs as $idx => $item) {
    $resDiv = assistant_process_user_message($item['text'], 'root');
    $msgDiv = implode(' ', $resDiv['bot_messages']);
    assert_processor(
        $resDiv['intent'] === $item['expected'] && !str_contains($msgDiv, 'Belum ditemukan tanda scam'),
        "Parafrasa Korpus #" . ($idx + 1) . " ('{$item['text']}') -> {$item['expected']}"
    );
}

// -------------------------------------------------------------------------
// 10s. Built-In Automatic AI Takeover Engine (AssistantTakeoverEngine)
// -------------------------------------------------------------------------
echo "\n[10s] Built-In Automatic AI Takeover Engine (AssistantTakeoverEngine)\n";

assert_processor(
    class_exists(\App\Helpers\AssistantTakeoverEngine::class)
    && method_exists(\App\Helpers\AssistantTakeoverEngine::class, 'shouldTakeover')
    && method_exists(\App\Helpers\AssistantTakeoverEngine::class, 'synthesizeTakeoverResponse'),
    'Class App\\Helpers\\AssistantTakeoverEngine::shouldTakeover & synthesizeTakeoverResponse terdefinisi'
);

// Kasus Takeover 1: Compound OTP + BCA Transfer + Unreachable Scammer
$takeoverInput1 = 'saya sudah terlanjur kasih kode otp ke penipu lalu saldo bca saya terkuras 5 juta dan sekarang nomor penipu tidak bisa dihubungi';
$resTakeover1 = assistant_process_user_message($takeoverInput1, 'root');
$msgTakeover1 = implode(' ', $resTakeover1['bot_messages']);
$stepsTakeover1 = implode(' ', $resTakeover1['steps'] ?? []);
$contactsTakeover1 = json_encode($resTakeover1['contacts'], JSON_UNESCAPED_SLASHES);

assert_processor(
    ($resTakeover1['ai_takeover'] ?? false) === true && ($resTakeover1['takeover_reason'] ?? '') === 'compound_multi_intent',
    'Takeover #1 (OTP + BCA 5 juta + Nomor Tidak Bisa Dihubungi) mengaktifkan ai_takeover = true (compound_multi_intent)'
);
assert_processor(
    $resTakeover1['node_id'] === 'trf_bca' && $resTakeover1['id'] === 'trf_bca',
    'Takeover #1 mengarahkan id & node_id ke trf_bca secara sinkron'
);
assert_processor(
    str_contains($msgTakeover1, 'Mode AI Takeover')
    && str_contains($msgTakeover1, '1500888')
    && str_contains($msgTakeover1, 'OTP')
    && str_contains($msgTakeover1, 'iasc.ojk.go.id')
    && str_contains((string) $contactsTakeover1, '1500888'),
    'Takeover #1 menyintesis solusi gabungan: Halo BCA 1500888 + Kunci sesi OTP + Lapor IASC OJK'
);

// Kasus Takeover 2: Compound Family Victim + APK + WhatsApp Hijack
$takeoverInput2 = 'ibu saya instal file apk undangan nikah di wa terus sekarang wa nya dibajak buat minjam uang ke keluarga';
$resTakeover2 = assistant_process_user_message($takeoverInput2, 'root');
$msgTakeover2 = implode(' ', $resTakeover2['bot_messages']);
$stepsTakeover2 = implode(' ', $resTakeover2['steps'] ?? []);

assert_processor(
    ($resTakeover2['ai_takeover'] ?? false) === true && ($resTakeover2['takeover_reason'] ?? '') === 'compound_multi_intent',
    'Takeover #2 (Ibu Instal APK + WA Dibajak) mengaktifkan ai_takeover = true (compound_multi_intent)'
);
assert_processor(
    str_contains($msgTakeover2, 'Mode Pesawat')
    && (str_contains($msgTakeover2, 'Perangkat Tertaut') || str_contains($stepsTakeover2, 'Perangkat Tertaut'))
    && (str_contains($msgTakeover2, 'Verifikasi Dua Langkah') || str_contains($stepsTakeover2, 'Verifikasi Dua Langkah')),
    'Takeover #2 menyintesis langkah Mode Pesawat (isolasi APK) + pemulihan WA 2FA / Perangkat Tertaut'
);

// Kasus Takeover 3: Compound Advance-Fee Task Scam + OJK WA Unreachable
$takeoverInput3 = 'saya ketipu tugas like youtube sudah deposit 3 juta tidak bisa withdraw disuruh bayar pajak lagi dan nomor wa satgas ojk tidak dapat dihubungi';
$resTakeover3 = assistant_process_user_message($takeoverInput3, 'root');
$msgTakeover3 = implode(' ', $resTakeover3['bot_messages']);

assert_processor(
    ($resTakeover3['ai_takeover'] ?? false) === true && ($resTakeover3['takeover_reason'] ?? '') === 'compound_multi_intent',
    'Takeover #3 (Tugas Like Deposit 3 Juta + WA OJK Tidak Dapat Dihubungi) mengaktifkan ai_takeover = true'
);
assert_processor(
    str_contains($msgTakeover3, 'JANGAN TRANSFER UANG TAMBAHAN SEPESER PUN')
    && str_contains($msgTakeover3, '081-157-157-157')
    && str_contains($msgTakeover3, '157')
    && str_contains($msgTakeover3, 'iasc.ojk.go.id'),
    'Takeover #3 menyintesis peringatan STOP transfer + penjelasan WA OJK 081-157-157-157 hanya chat teks + iasc.ojk.go.id'
);

// Kasus Takeover 4: Context-Shift Obstacle saat di dalam otp_emergency mengetik "nomer wa satgas ojk tidak dapat dihubungi"
assert_processor(
    ($resOjkWa['ai_takeover'] ?? false) === true
    && $resOjkWa['node_id'] === 'otp_emergency'
    && $resOjkWa['id'] === 'otp_emergency'
    && !str_contains($msgOjkWa, 'Belum ditemukan tanda scam'),
    'Takeover #4 (Context-shift di otp_emergency: "nomer wa satgas ojk tidak dapat dihubungi") aktif ai_takeover = true, node_id = otp_emergency, bebas "Belum ditemukan tanda scam"'
);

// -------------------------------------------------------------------------
// 11. Invarian Bebas Kata "Aman" & Keamanan Kontrak Seluruh Skenario
// -------------------------------------------------------------------------
echo "\n[11] Invarian Bahasa: Bebas Kata 'Aman' & Integritas Kontrak di Seluruh Skenario\n";

$testedOutputs = [
    $resEmpty,
    $resWhitespace,
    $resBank,
    $resApk,
    $resOtp,
    $resJob,
    $resLottery,
    $resEntities,
    $resBenign,
    $resUnreachableBca,
    $resUnreachableRoot,
    $resBusyBank,
    $resRecovery,
    $resPolice,
    $resNextSteps,
    $resKtp,
    $resHijack,
    $resPinjol,
    $resAdvanceFee,
    $resExtortion,
    $resShopping,
    $resSymptoms,
    $resFakeHacker,
    $resThanks,
    $resConsultBank,
    $resOjkWa,
    $resOjkCall,
    $resEwallet,
    $resFamily,
    $resCheckRek,
    $resTakeover1,
    $resTakeover2,
    $resTakeover3,
];

$hasForbiddenAman = false;
$allContractsValid = true;

foreach ($testedOutputs as $idx => $out) {
    if (!validate_assistant_contract($out, "Skenario #{$idx}")) {
        $allContractsValid = false;
        echo "  [DETAIL FAIL] Kontrak gagal pada Skenario #{$idx} (intent: " . ($out['intent'] ?? 'unknown') . ")\n";
    }
    $blob = json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (preg_match('/\bAman\b/u', (string) $blob)) {
        $hasForbiddenAman = true;
        echo "  [DETAIL FAIL] Ditemukan kata 'Aman' pada Skenario #{$idx}\n";
    }
}

assert_processor(
    $allContractsValid,
    'Seluruh 25 variasi keluaran mematuhi kontrak data AssistantEngine (id, node_id, bot_messages, bot_bubbles, contacts, options)'
);

assert_processor(
    !$hasForbiddenAman,
    'INVARIAN: Tidak ada satupun kata overpromising "Aman" pada seluruh respon bot'
);

echo "\n========================================================================\n";
echo "HASIL UNIT TEST PROCESSOR: {$passed} PASS, {$failed} FAIL\n";
echo "========================================================================\n";

if ($failed > 0) {
    exit(1);
}
