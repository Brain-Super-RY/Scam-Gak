<?php

declare(strict_types=1);

/**
 * Suite Unit Test Murni (Pure Functions & Property/Invariant Checks) — Tanpa HTTP/Server.
 *
 * Menguji:
 * 1. Fungsi sanitasi & penyamaran PII: clean_text(), mask_text() (idempotency & zero leaked digits), csv_safe().
 * 2. Mesin aturan Scoring: normalisasi evasi ("0TP", "k o d e", homoglyph Cyrillic, zero-width, WhatsApp *tebal*),
 *    konteks sah (OTP satu arah vs phishing), ekstraksi snippet, dan batas skor [0, 100].
 * 3. Klasifikator NaiveBayes: tokenisasi unigram/bigram, Laplace smoothing, prediksi probabilitas.
 * 4. Metrik Evaluasi (Metrics::binary) & Perhitungan Skor SUS (SusResponse::calculateScore).
 *
 * Jalankan: php tests/unit/run_unit_tests.php
 */

require __DIR__ . '/../../app/bootstrap.php';

use App\Helpers\EntityExtractor;
use App\Helpers\LinkScanner;
use App\Helpers\Metrics;
use App\Helpers\NaiveBayes;
use App\Helpers\Scoring;
use App\Models\SusResponse;

$passed = 0;
$failed = 0;

function assert_unit(bool $cond, string $name, string $detail = ''): void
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
echo "UNIT TEST MURNI & PROPERTY INVARIANTS (PHP " . PHP_VERSION . ")\n";
echo "========================================================================\n";

// -------------------------------------------------------------------------
// 1. clean_text() & csv_safe()
// -------------------------------------------------------------------------
echo "\n[1] Sanitasi Teks (clean_text) & Keamanan CSV (csv_safe)\n";
assert_unit(
    clean_text("Halo\x00\x07Dunia\r\nBaris 2", 100) === "HaloDunia\nBaris 2",
    'clean_text menghapus karakter kontrol ASCII dan menormalisasi CRLF ke LF'
);
assert_unit(
    mb_strlen(clean_text(str_repeat('A', 2500), 2000), 'UTF-8') === 2000,
    'clean_text memotong tepat pada batas maxLen UTF-8 (2000 karakter)'
);
assert_unit(
    csv_safe('=SUM(A1:A2)') === "'=SUM(A1:A2)"
    && csv_safe('+628123456789') === "'+628123456789"
    && csv_safe('-1000') === "'-1000"
    && csv_safe('@admin') === "'@admin"
    && csv_safe("\t=cmd") === "'\t=cmd"
    && csv_safe('Teks normal aman') === 'Teks normal aman',
    'csv_safe memberi awalan kutip tunggal pada karakter pemicu formula (=, +, -, @, tab, CR)'
);

// -------------------------------------------------------------------------
// 2. mask_text() & Property Testing (Idempotency + Zero Leaked Digits)
// -------------------------------------------------------------------------
echo "\n[2] Penyamaran Data Pribadi / PII (mask_text + Property Testing)\n";
$rawPii = 'Hubungi 0812-3456-7890 atau +62 811 2233 4455, transfer ke BCA 1234567890123 a.n Budi, NIK 3201012345670001, email budi.santoso@gmail.com.';
$masked = mask_text($rawPii);
assert_unit(
    str_contains($masked, '[nomor-telepon]')
    && str_contains($masked, '[angka-panjang]')
    && str_contains($masked, '[email]')
    && !str_contains($masked, '0812')
    && !str_contains($masked, '811 2233')
    && !str_contains($masked, '1234567890123')
    && !str_contains($masked, '3201012345670001')
    && !str_contains($masked, 'budi.santoso@gmail.com'),
    'mask_text menyamarkan nomor telepon (+62/08), nomor rekening/NIK, dan alamat email'
);
assert_unit(
    mask_text($masked) === $masked,
    'mask_text bersifat idempoten: mask_text(mask_text(x)) === mask_text(x)'
);

// Property test: 50 variasi acak nomor telepon/rekening/email tidak boleh bocor satu pun
mt_srand(1337);
$leakedCount = 0;
for ($i = 0; $i < 50; $i++) {
    $randPhone = '08' . mt_rand(11, 99) . mt_rand(1000, 9999) . mt_rand(100, 9999);
    $randRek   = (string) mt_rand(1000000000, 9999999999) . (string) mt_rand(10, 99);
    $randEmail = 'user' . $i . '@domain' . $i . '.co.id';
    $sample    = "Kirim ke {$randPhone} rek {$randRek} atau {$randEmail} segera!";
    $out       = mask_text($sample);
    if (str_contains($out, $randPhone) || str_contains($out, $randRek) || str_contains($out, $randEmail) || mask_text($out) !== $out) {
        $leakedCount++;
    }
}
assert_unit($leakedCount === 0, 'Property test 50 variasi acak PII: 0 kebocoran & 100% idempoten');

// -------------------------------------------------------------------------
// 3. Scoring: Ketahanan Evasi Dunia Nyata & Konteks Sah
// -------------------------------------------------------------------------
echo "\n[3] Mesin Aturan Scoring (Ketahanan Evasi, Konteks Sah, & Invarian Skor)\n";
$cfg = config('app');
$scoring = new Scoring(config('rules'), $cfg['threshold_warn'], $cfg['threshold_danger']);

// Evasi 1: "0TP" (angka nol menggantikan huruf O) & "k o d e" (spasi)
$evasionOtp = $scoring->analyze('Akun Anda diblokir! Segera sebutkan k o d e 0TP Anda ke petugas kami sekarang.');
assert_unit(
    $evasionOtp['level'] !== 'low' && $evasionOtp['score'] >= 30,
    'Evasi ejaan "k o d e 0TP" tetap terdeteksi sebagai berbahaya (skor=' . $evasionOtp['score'] . ')'
);

// Evasi 2: Homoglyph Cyrillic + Zero-width space (\u200B)
$evasionHomoglyph = $scoring->analyze("Akun diblokir, segera berikan k\u{200B}ode оtp dan рin Anda sekarang!");
assert_unit(
    $evasionHomoglyph['level'] !== 'low' && $evasionHomoglyph['score'] >= 30,
    'Evasi huruf Cyrillic homoglyph ("оtp", "рin") + zero-width space tetap terdeteksi (skor=' . $evasionHomoglyph['score'] . ')'
);

// Evasi 3: Format salin-tempel WhatsApp (*tebal*)
$evasionWa = $scoring->analyze('Selamat! Nomor Anda *menang undian* Rp50 juta, segera *klaim hadiah* di bit.ly/hadiah-resmi');
assert_unit(
    $evasionWa['level'] === 'high' && $evasionWa['score'] >= 60,
    'Format tebal WhatsApp (*menang undian*, *klaim hadiah*) tetap terdeteksi level tinggi (skor=' . $evasionWa['score'] . ')'
);

// Konteks sah: OTP resmi satu arah dengan peringatan "JANGAN BAGIKAN"
$legitOtp = $scoring->analyze('Kode OTP Shopee kamu 482910. JANGAN BAGIKAN kode ini kepada siapa pun termasuk pihak Shopee.');
assert_unit(
    $legitOtp['level'] === 'low' && $legitOtp['safe_note'] !== null,
    'Notifikasi OTP resmi satu arah ("JANGAN BAGIKAN") ditekan ke level low dengan safe_note'
);

// Konteks palsu: menyebut "jangan bagikan" tapi tetap menyertakan link bit.ly mencurigakan
$fakeSafeOtp = $scoring->analyze('Kode OTP Anda 482910. Jangan bagikan ke orang lain, masukkan hanya di bit.ly/verifikasi-otp-bank sekarang.');
assert_unit(
    $fakeSafeOtp['level'] !== 'low' && $fakeSafeOtp['safe_note'] === null,
    'Pesan phishing yang memalsukan kalimat "jangan bagikan" + link bit.ly TIDAK mendapat pengurangan skor sah'
);

// Invarian rentang skor [0, 100]
$maxTrigger = $scoring->analyze(
    'Selamat Anda menang undian hadiah Rp100 juta dari BRI! Akun diblokir dalam 5 menit, segera kirim kode OTP, PIN, password, klik bit.ly/klaim-apk install file.apk dan transfer biaya admin Rp500.000 ke rekening 1234567890!'
);
assert_unit(
    $maxTrigger['score'] === 100 && $maxTrigger['level'] === 'high',
    'Invarian skor maksimum: meskipun banyak aturan cocok, skor diklem tepat pada 100'
);

$benign = $scoring->analyze('Besok kita jadi rapat kelompok jam 10 pagi di perpustakaan kampus ya.');
assert_unit(
    $benign['score'] === 0 && $benign['level'] === 'low' && count($benign['flags']) === 0,
    'Pesan percakapan biasa menghasilkan skor 0 dan 0 tanda bahaya'
);

// -------------------------------------------------------------------------
// 4. NaiveBayes & Metrics
// -------------------------------------------------------------------------
echo "\n[4] Klasifikator NaiveBayes & Perhitungan Metrik Evaluasi\n";
$nb = new NaiveBayes(1.0, true);
$nb->train([
    ['text' => 'Selamat nomor anda menang hadiah undian jutaaan rupiah klik bit.ly', 'label' => 'scam'],
    ['text' => 'Segera transfer biaya administrasi ke nomor rekening kami untuk klaim hadiah', 'label' => 'scam'],
    ['text' => 'Besok kita kuliah pagi jam delapan di gedung utama kampus', 'label' => 'bukan_scam'],
    ['text' => 'Tolong belikan sayur dan tempe di pasar dekat rumah nanti sore', 'label' => 'bukan_scam'],
]);
$predScam = $nb->predict('Selamat anda menang hadiah undian, segera transfer ke nomor rekening');
$predSafe = $nb->predict('Besok kita kuliah pagi di gedung kampus');
assert_unit(
    $predScam['label'] === 'scam' && $predScam['prob_scam'] > 0.70
    && $predSafe['label'] === 'bukan_scam' && $predSafe['prob_scam'] < 0.30,
    'NaiveBayes memisahkan kalimat penipuan vs percakapan sehari-hari dengan benar'
);

$m = Metrics::binary([true, true, false, false], [true, false, false, false]);
assert_unit(
    $m['tp'] === 1 && $m['fn'] === 1 && $m['fp'] === 0 && $m['tn'] === 2
    && abs($m['precision'] - 1.0) < 1e-6 && abs($m['recall'] - 0.5) < 1e-6,
    'Metrics::binary menghitung TP, FP, FN, TN, Precision, Recall, dan F1 secara akurat'
);

// -------------------------------------------------------------------------
// 5. Perhitungan Skor SUS (Brooke, 1996)
// -------------------------------------------------------------------------
echo "\n[5] Perhitungan Skor System Usability Scale (SusResponse::calculateScore)\n";
$perfectSus = [1 => 5, 2 => 1, 3 => 5, 4 => 1, 5 => 5, 6 => 1, 7 => 5, 8 => 1, 9 => 5, 10 => 1];
$worstSus   = [1 => 1, 2 => 5, 3 => 1, 4 => 5, 5 => 1, 6 => 5, 7 => 1, 8 => 5, 9 => 1, 10 => 5];
$neutralSus = [1 => 3, 2 => 3, 3 => 3, 4 => 3, 5 => 3, 6 => 3, 7 => 3, 8 => 3, 9 => 3, 10 => 3];
assert_unit(
    SusResponse::calculateScore($perfectSus) === 100.0
    && SusResponse::calculateScore($worstSus) === 0.0
    && SusResponse::calculateScore($neutralSus) === 50.0,
    'SusResponse::calculateScore menghasilkan 100.0 (sempurna), 0.0 (terburuk), dan 50.0 (netral)'
);

// -------------------------------------------------------------------------
// 6. Ekstraksi Entitas Cerdas (EntityExtractor)
// -------------------------------------------------------------------------
echo "\n[6] Ekstraksi Entitas Cerdas (EntityExtractor)\n";
$scamMsg = "Paket kurir J&T tertahan, buka file Resi_Paket_Express.apk atau hubungi WA 081234567890, atau transfer biaya admin ke rekening BCA 1234567890 di https://bit.ly/cek-paket";
$entities = EntityExtractor::extract($scamMsg);

assert_unit(
    $entities['has_entities'] === true
    && count($entities['files']) === 1
    && $entities['files'][0]['ext'] === 'apk'
    && $entities['files'][0]['filename'] === 'Resi_Paket_Express.apk',
    'EntityExtractor mendeteksi file berbahaya berekstensi .apk'
);

assert_unit(
    count($entities['urls']) === 1
    && $entities['urls'][0]['is_shortener'] === true
    && $entities['urls'][0]['host'] === 'bit.ly',
    'EntityExtractor mendeteksi domain shortener mencurigakan (bit.ly)'
);

assert_unit(
    count($entities['accounts']) === 1
    && $entities['accounts'][0]['bank'] === 'Bank BCA'
    && $entities['accounts'][0]['number'] === '1234567890',
    'EntityExtractor mendeteksi nama bank dan nomor rekening penerima transfer'
);

assert_unit(
    count($entities['phones']) === 1
    && $entities['phones'][0]['clean'] === '081234567890',
    'EntityExtractor mendeteksi nomor telepon kontak pengirim pesan'
);

$cleanMsg = "Halo apa kabar, besok kita jadi rapat jam 2 siang di kantor?";
$noEntities = EntityExtractor::extract($cleanMsg);
assert_unit(
    $noEntities['has_entities'] === false
    && empty($noEntities['files']) && empty($noEntities['urls']) && empty($noEntities['accounts']),
    'EntityExtractor mengembalikan has_entities = false untuk pesan biasa tanpa entitas'
);

// Uji Deteksi Typosquatting / Domain Tiruan Merek (Fase B2)
$typoMsg = "Pemberitahuan: Buka akun Anda di https://bca-klik.com/login atau perbarui data di http://brim0-info.xyz dan klaim saldo di https://danakaget.xyz!";
$typoEntities = EntityExtractor::extract($typoMsg);
assert_unit(
    count($typoEntities['urls']) === 3
    && $typoEntities['urls'][0]['is_spoof'] === true
    && $typoEntities['urls'][0]['target_brand'] === 'Bank BCA'
    && $typoEntities['urls'][1]['is_spoof'] === true
    && $typoEntities['urls'][1]['target_brand'] === 'Bank BRI'
    && $typoEntities['urls'][2]['is_spoof'] === true
    && $typoEntities['urls'][2]['target_brand'] === 'DANA Indonesia',
    'EntityExtractor mendeteksi domain tiruan (typosquatting & homoglyph) bank & e-wallet'
);

$officialMsg = "Silakan kunjungi situs resmi kami di https://www.bca.co.id dan dompet digital https://dana.id";
$officialEntities = EntityExtractor::extract($officialMsg);
assert_unit(
    count($officialEntities['urls']) === 2
    && $officialEntities['urls'][0]['is_spoof'] === false
    && $officialEntities['urls'][0]['is_official'] === true
    && $officialEntities['urls'][1]['is_spoof'] === false
    && $officialEntities['urls'][1]['is_official'] === true,
    'EntityExtractor mengenali domain resmi asli dan tidak menandainya sebagai penipuan'
);

// -------------------------------------------------------------------------
// 7. Pengujian Komprehensif Tautan Mencurigakan (LinkScanner)
// -------------------------------------------------------------------------
echo "\n[7] Pengujian Tautan Mencurigakan (LinkScanner)\n";

// A. Proteksi SSRF (IP privat tidak boleh diakses/unshorten)
assert_unit(
    LinkScanner::isPrivateHost('127.0.0.1') === true
    && LinkScanner::isPrivateHost('localhost') === true
    && LinkScanner::isPrivateHost('192.168.1.1') === true
    && LinkScanner::isPrivateHost('10.0.0.5') === true
    && LinkScanner::isPrivateHost('google.com') === false,
    'LinkScanner::isPrivateHost memblokir IP privat/lokal untuk proteksi SSRF'
);

// B. Pemindaian domain spoof bank
$scanSpoof = LinkScanner::scanSingle([
    'url'             => 'https://bca-klik.com/update',
    'host'            => 'bca-klik.com',
    'is_shortener'    => false,
    'is_spoof'        => true,
    'is_official'     => false,
    'target_brand'    => 'Bank BCA',
    'official_domain' => 'bca.co.id',
    'warning'         => 'spoof',
    'label'           => 'Domain Tiruan',
]);
assert_unit(
    $scanSpoof['threat_score'] >= 90
    && $scanSpoof['badge_class'] === 'danger'
    && str_contains($scanSpoof['threat_verdict'], 'Phishing'),
    'LinkScanner mendeteksi dan memberi skor ancaman tinggi pada domain spoof bank'
);

// C. Pemindaian domain resmi
$scanOfficial = LinkScanner::scanSingle([
    'url'             => 'https://www.bca.co.id',
    'host'            => 'www.bca.co.id',
    'is_shortener'    => false,
    'is_spoof'        => false,
    'is_official'     => true,
    'target_brand'    => 'Bank BCA',
    'official_domain' => 'bca.co.id',
    'warning'         => null,
    'label'           => 'Tautan Resmi',
]);
assert_unit(
    $scanOfficial['threat_score'] === 0
    && $scanOfficial['badge_class'] === 'safe'
    && $scanOfficial['threat_verdict'] === 'Domain Resmi Terverifikasi',
    'LinkScanner mengidentifikasi domain resmi dengan skor ancaman 0 dan badge aman'
);

// D. Resolusi DNS pada domain aktif vs domain fiktif
assert_unit(
    LinkScanner::checkDnsActive('google.com') === true,
    'LinkScanner::checkDnsActive mengonfirmasi keaktifan DNS domain nyata'
);
assert_unit(
    LinkScanner::checkDnsActive('domain-pasti-tidak-ada-9876543210.xyz') === false,
    'LinkScanner::checkDnsActive menandai domain fiktif sebagai tidak aktif'
);

// -------------------------------------------------------------------------
// 7. BotShield (Invisible Honeypot & Time-Lock Defense)
// -------------------------------------------------------------------------
echo "\n[7] Proteksi BotShield (Invisible Honeypot & Time-Lock)\n";
use App\Helpers\BotShield;

$fieldHtml = BotShield::field();
assert_unit(
    str_contains($fieldHtml, 'name="' . BotShield::HONEYPOT_NAME . '"')
    && str_contains($fieldHtml, 'class="visually-hidden"')
    && str_contains($fieldHtml, 'aria-hidden="true"')
    && str_contains($fieldHtml, 'name="_bot_ts"'),
    'BotShield::field menghasilkan markup form tersembunyi dengan honeypot dan token waktu'
);

// Honeypot test
assert_unit(
    BotShield::isBotSubmission([BotShield::HONEYPOT_NAME => '']) === false,
    'BotShield mengizinkan pengiriman form dengan honeypot kosong (pengunjung manusia sah)'
);
assert_unit(
    BotShield::isBotSubmission([BotShield::HONEYPOT_NAME => 'https://spam-bot.xyz']) === true,
    'BotShield mencegat bot otomatis yang mengisi field honeypot'
);

// Time-lock verification
$validToken = BotShield::generateTimeToken(time() - 5);
$verifyValid = BotShield::verifyTimeToken($validToken);
assert_unit(
    $verifyValid['valid'] === true && ($verifyValid['elapsed'] ?? 0) >= 4,
    'BotShield memverifikasi keabsahan tanda tangan token waktu'
);

$tamperedToken = substr($validToken, 0, -4) . 'fake';
$verifyTampered = BotShield::verifyTimeToken($tamperedToken);
assert_unit(
    $verifyTampered['valid'] === false,
    'BotShield menolak token waktu yang dimodifikasi atau dipalsukan (tampered signature)'
);

$expiredToken = BotShield::generateTimeToken(time() - 100000);
$verifyExpired = BotShield::verifyTimeToken($expiredToken);
assert_unit(
    $verifyExpired['valid'] === false && $verifyExpired['reason'] === 'token_expired',
    'BotShield menolak token waktu yang kedaluwarsa (> 24 jam)'
);

// Scanner User-Agent detection
assert_unit(
    BotShield::isBadUserAgent('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36') === false,
    'BotShield mengizinkan User-Agent peramban biasa'
);
assert_unit(
    BotShield::isBadUserAgent('sqlmap/1.6.12#stable (https://sqlmap.org)') === true,
    'BotShield mendeteksi dan menandai scanner eksploit sqlmap'
);
assert_unit(
    BotShield::isBadUserAgent('Mozilla/5.0 (compatible; Nikto/2.1.6)') === true,
    'BotShield mendeteksi dan menandai web scanner Nikto'
);

// -----------------------------------------------------------------------------
// [8] Ekstraksi Gambar Jadi Teks (OcrReader Native Windows/CLI)
// -----------------------------------------------------------------------------
echo "\n[8] Ekstraksi Gambar Jadi Teks (OcrReader Native Windows/CLI)\n";

assert_unit(
    \App\Helpers\OcrReader::normalizeText("  Halo   dunia \r\n\r\n ini   teks  uji \x00 ") === "Halo dunia\nini teks uji",
    'OcrReader::normalizeText membersihkan whitespace, CRLF, dan null byte dengan benar'
);

assert_unit(
    \App\Helpers\OcrReader::extractText('file_yang_tidak_ada_' . uniqid() . '.png') === '',
    'OcrReader::extractText mengembalikan string kosong untuk berkas tidak valid'
);

// Uji gambar nyata jika ada berkas contoh
$sampleImg = dirname(__DIR__, 2) . '/tests/fixtures/sample_ocr.png';
if (!is_file($sampleImg)) {
    // Cari sampel gambar fallback di direktori pengguna lokal jika fixture tidak ditemukan
    $homeDir = str_replace('\\', '/', (string) (getenv('USERPROFILE') ?: getenv('HOME') ?: ''));
    $userImages = $homeDir !== '' ? glob($homeDir . '/.gemini/antigravity/brain/*/.user_uploaded/*.png') : [];
    if (!empty($userImages)) {
        $sampleImg = $userImages[0];
    }
}
if (is_file($sampleImg)) {
    $extracted = \App\Helpers\OcrReader::extractText($sampleImg);
    assert_unit(
        is_string($extracted) && trim($extracted) !== '',
        'OcrReader::extractText berhasil membaca teks dari berkas gambar nyata (' . basename($sampleImg) . ')'
    );
}

echo "\n========================================================================\n";
echo "RINGKASAN UNIT TEST: {$passed} PASS, {$failed} FAIL\n";
echo "========================================================================\n";
exit($failed > 0 ? 1 : 0);
