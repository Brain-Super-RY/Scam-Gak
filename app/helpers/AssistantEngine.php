<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Mesin Inti NLU & Orkestrasi Percakapan Asisten Darurat (AssistantEngine)
 *
 * Modul dalam (Deep Module) yang menangani:
 * 1. Normalisasi bahasa percakapan & slang Bahasa Indonesia sehari-hari (ReDoS-safe).
 * 2. Pelestarian konteks percakapan multi-turn (Context-Preserving Node Resolution).
 * 3. Klasifikasi 20+ intent krisis, kendala lanjutan korban (follow-up obstacles),
 *    gejala infeksi malware perangkat, pemerasan, kebocoran data KTP, hingga pembajakan akun.
 * 4. Analisis pesan tempelan (In-Chat Risk Scoring & Entity Extraction).
 * 5. Penyeragaman kontrak keluaran ('id' dan 'node_id', 'bot_messages' dan 'bot_bubbles', dll.)
 *    serta kepatuhan ketat terhadap invarian bebas kata garansi "Aman".
 */
final class AssistantEngine
{
    /**
     * Daftar ID node darurat perbankan untuk pelestarian konteks kontak bank.
     *
     * @var list<string>
     */
    private const BANK_NODES = [
        'trf_bca',
        'trf_mandiri',
        'trf_bri',
        'trf_bni',
        'trf_bsi',
        'trf_other',
        'trf_emergency',
    ];

    /**
     * Memproses pesan teks bebas dari pengguna dengan kesadaran konteks node saat ini.
     *
     * @param string $rawText
     * @param string $currentNode
     * @return array<string, mixed>
     */
    public static function processUserMessage(string $rawText, string $currentNode = 'root'): array
    {
        $cleaned = clean_text($rawText, 1000);
        $resolvedCurrent = assistant_resolve_node($currentNode);
        $currentNodeId = (string) ($resolvedCurrent['id'] ?? 'root');

        // 1. Penanganan Input Kosong atau Whitespace Murni
        if ($cleaned === '') {
            return self::buildResponse(
                nodeId: $currentNodeId,
                userText: '',
                botMessages: [
                    'Silakan ketik pertanyaan, ceritakan kejadian yang sedang Anda alami, atau tempel pesan mencurigakan yang ingin Anda periksa.',
                ],
                actionCard: $resolvedCurrent['action_card'] ?? null,
                steps: $resolvedCurrent['steps'] ?? null,
                entities: null,
                options: $resolvedCurrent['options'] ?? [],
                intent: 'intent_empty',
                riskSummary: null
            );
        }

        // 2. Ekstraksi Entitas & Normalisasi Teks Bahasa Indonesia
        $entities = EntityExtractor::extract($cleaned);
        $hasEntities = !empty($entities['has_entities']);
        $lower = mb_strtolower($cleaned, 'UTF-8');
        $norm = self::normalizeColloquial($lower);

        // 3. Deteksi Sapaan Ramah & Input Pembuka Ambigu
        $isPureGreeting = (bool) preg_match(
            '/^(?:halo|hai|hi|hey|hei|pagi|siang|sore|malam|selamat\s+(?:pagi|siang|sore|malam)|assalamu\s*[\'’]?\s*alaikum(?:\s+wr\s+wb)?|assalamualaikum|permisi|tes|test|ping)(?:\s+(?:asisten|admin|kak|min|bot|pak|bu))*$/iu',
            trim($cleaned)
        );
        $isPureConfusion = (bool) preg_match(
            '/^(?:saya\s+)?(?:bingung(?:\s+mau\s+ngapain)?|ga\s+tahu|nggak\s+tahu|tidak\s+tahu|bisa\s+bantu\s+apa|bisa\s+bantu|mau\s+tanya|tolong(?:\s+saya)?|help|gimana\s+caranya|apa\s+ini)$/iu',
            trim($cleaned)
        );

        if ($isPureGreeting || $isPureConfusion) {
            return self::buildResponse(
                nodeId: $currentNodeId,
                userText: $cleaned,
                botMessages: [
                    'Halo! Saya Asisten Panduan Darurat Scam Gak?. Ceritakan apa yang Anda alami (misalnya: baru saja mentransfer uang ke penipu, mengklik file .APK, atau menerima chat mencurigakan), atau pilih opsi cepat di bawah:',
                ],
                actionCard: null,
                steps: null,
                entities: null,
                options: $resolvedCurrent['options'] ?? [],
                intent: 'intent_greeting',
                riskSummary: null
            );
        }

        // 4. Deteksi Sinyal Utama & Konteks Pesan Tempelan vs Keluhan Korban
        $isActiveVictim = self::matchesActiveVictim($lower, $norm);
        $isPastedBroadcastWithEntities = $hasEntities && !$isActiveVictim && self::looksLikeBroadcast($lower);

        // Jika teks jelas merupakan pesan broadcast scam yang ditempelkan (memiliki URL/rekening/nomor HP
        // dan bergaya pengumuman pihak ketiga), langsung arahkan ke pemindai in-chat.
        if ($isPastedBroadcastWithEntities) {
            return self::buildPastedMessageAnalysis($cleaned, $lower, $currentNodeId, $resolvedCurrent, $entities);
        }

        // 4b. Evaluasi AI Takeover Otomatis untuk Kasus Kompleks / Multi-Intent
        $detectedSignals = AssistantTakeoverEngine::detectAllSignals($lower, $norm, $hasEntities ? $entities : null);
        $caseFacts = AssistantTakeoverEngine::extractCaseFacts($cleaned, $lower, $norm, $hasEntities ? $entities : null);

        if (AssistantTakeoverEngine::isCompoundMultiIntentCase($detectedSignals)) {
            return AssistantTakeoverEngine::synthesizeTakeoverResponse(
                $cleaned,
                $lower,
                $norm,
                $currentNodeId,
                $resolvedCurrent,
                $hasEntities ? $entities : null,
                $detectedSignals,
                $caseFacts
            );
        }

        $singleResponse = self::routeSingleIntent(
            $cleaned,
            $lower,
            $norm,
            $currentNodeId,
            $resolvedCurrent,
            $entities,
            $hasEntities,
            $isActiveVictim
        );

        return AssistantTakeoverEngine::applyTakeoverMetadata($singleResponse, [
            'cleaned'          => $cleaned,
            'lower'            => $lower,
            'norm'             => $norm,
            'current_node'     => $currentNodeId,
            'detected_intents' => $detectedSignals,
            'primary_intent'   => $singleResponse['intent'] ?? '',
            'word_count'       => $caseFacts['word_count'] ?? 0,
            'facts'            => $caseFacts,
        ]);
    }

    /**
     * Merutekan pesan dengan intent tunggal atau konsultasi domain ke handler yang relevan.
     *
     * @param array<string, mixed> $resolvedCurrent
     * @param array<string, mixed> $entities
     * @return array<string, mixed>
     */
    private static function routeSingleIntent(
        string $cleaned,
        string $lower,
        string $norm,
        string $currentNodeId,
        array $resolvedCurrent,
        array $entities,
        bool $hasEntities,
        bool $isActiveVictim
    ): array {

        // ---------------------------------------------------------------------
        // 5. Klasifikasi Intent Kendala Lanjutan (Follow-Up Obstacles) & Kasus Khusus
        // ---------------------------------------------------------------------

        // Intent Baru 16: Kendala Kontak & Pertanyaan Kanal Resmi OJK 157 / WA Satgas PASTI / IASC / Komdigi
        if (
            self::matchesOjkRegulatorContact($lower, $norm)
            && !self::matchesNextSteps($lower, $norm)
            && !self::matchesKtpLeak($lower, $norm)
            && !self::matchesPinjolTerror($lower, $norm)
        ) {
            return self::handleOjkRegulatorContact($cleaned, $currentNodeId, $resolvedCurrent, $hasEntities ? $entities : null);
        }

        // Intent 1: Nomor Tidak Bisa Dihubungi / WA Diblokir Pelaku / Call Center Bank Sibuk / Habis Pulsa
        if (self::matchesUnreachableContact($lower, $norm)) {
            return self::handleUnreachableContact($cleaned, $currentNodeId, $resolvedCurrent, $hasEntities ? $entities : null);
        }

        // Intent Baru 19: Cara Cek Nomor Rekening / Nomor HP Penipu (CekRekening & IASC)
        if (self::matchesCheckAccountNumber($lower, $norm)) {
            return self::handleCheckAccountNumber($cleaned, $currentNodeId, $resolvedCurrent, $hasEntities ? $entities : null);
        }

        // Intent 13: Peringatan Jasa Hacker Pemulihan Dana Palsu (Recovery Scam)
        if (self::matchesFakeRecoveryService($lower, $norm)) {
            return self::handleFakeRecoveryService($cleaned, $currentNodeId, $resolvedCurrent, $hasEntities ? $entities : null);
        }

        // Intent Baru 18: Bantuan untuk Orang Tua / Keluarga / Teman yang Menjadi Korban
        if (self::matchesFamilyVictim($lower, $norm)) {
            return self::handleFamilyVictim($cleaned, $lower, $currentNodeId, $resolvedCurrent, $hasEntities ? $entities : null);
        }

        // Intent Baru 17: Sengketa & Klaim Proteksi Saldo E-Wallet (DANA, GoPay, OVO, ShopeePay, LinkAja)
        if (self::matchesEwalletDispute($lower, $norm)) {
            return self::handleEwalletDispute($cleaned, $currentNodeId, $resolvedCurrent, $hasEntities ? $entities : null);
        }

        // Intent 2: Peluang Uang Kembali / Refund & Estimasi Waktu Investigasi Bank
        if (self::matchesRecoveryChance($lower, $norm)) {
            return self::handleRecoveryChance($cleaned, $lower, $currentNodeId, $resolvedCurrent, $hasEntities ? $entities : null);
        }

        // Intent 3: Prosedur Lapor Polisi / Pembuatan STPL di SPKT Polsek/Polres
        if (self::matchesPoliceReport($lower, $norm)) {
            return self::handlePoliceReport($cleaned, $currentNodeId, $resolvedCurrent, $hasEntities ? $entities : null);
        }

        // Intent 4: Langkah Selanjutnya Setelah Lapor Bank / Blokir Rekening
        if (self::matchesNextSteps($lower, $norm)) {
            return self::handleNextSteps($cleaned, $currentNodeId, $resolvedCurrent, $hasEntities ? $entities : null);
        }

        // Intent 5: Kebocoran Foto KTP / Selfie KTP / NIK Data Pribadi
        if (self::matchesKtpLeak($lower, $norm)) {
            return self::handleKtpLeak($cleaned, $currentNodeId, $resolvedCurrent, $hasEntities ? $entities : null);
        }

        // Intent 6: Akun WhatsApp / Instagram / Media Sosial Dibajak
        if (self::matchesAccountHijack($lower, $norm)) {
            return self::handleAccountHijack($cleaned, $currentNodeId, $resolvedCurrent, $hasEntities ? $entities : null);
        }

        // Intent 7: Teror Pinjol Ilegal / Debt Collector / Jebakan Salah Transfer Pinjol
        if (self::matchesPinjolTerror($lower, $norm)) {
            return self::handlePinjolTerror($cleaned, $currentNodeId, $resolvedCurrent, $hasEntities ? $entities : null);
        }

        // Intent 11: Pemerasan Video Call (VCS) / Ancaman Sebar Foto / Love Scam
        if (self::matchesExtortionRomance($lower, $norm)) {
            return self::handleExtortionRomance($cleaned, $currentNodeId, $resolvedCurrent, $hasEntities ? $entities : null);
        }

        // Intent 12: Penipuan Belanja Online (Olshop Fiktif) / Paket COD Palsu
        if (self::matchesShoppingCod($lower, $norm)) {
            return self::handleShoppingCod($cleaned, $currentNodeId, $resolvedCurrent, $hasEntities ? $entities : null);
        }

        // Intent 2A-Gejala: Gejala HP Terinfeksi Malware / RAT APK (HP Panas, Layar Gerak Sendiri, SMS Terkirim Sendiri)
        if (self::matchesDeviceMalwareSymptoms($lower, $norm)) {
            return self::handleDeviceMalwareSymptoms($cleaned, $hasEntities ? $entities : null);
        }

        // Intent 8: Saldo Tertahan / Tidak Bisa Withdraw / Disuruh Topup atau Bayar Pajak Pencairan (Advance-Fee)
        $isLottery = self::matchesLottery($lower, $norm);
        if (self::matchesAdvanceFee($lower, $norm) && !$isLottery) {
            return self::handleAdvanceFee($cleaned, $currentNodeId, $hasEntities ? $entities : null);
        }

        // Intent 14: Ucapan Terima Kasih / Penutup Percakapan
        if (self::matchesGratitude($lower, $norm)) {
            return self::handleGratitude($cleaned, $currentNodeId, $resolvedCurrent);
        }

        // ---------------------------------------------------------------------
        // 6. Klasifikasi Intent Darurat Primer (Transfer, Malware APK, OTP/PIN, Modus)
        // ---------------------------------------------------------------------
        $isTransferSignal = self::matchesTransferSignal($lower, $norm);
        $isApk = self::matchesApk($lower, $norm);
        $isOtp = self::matchesOtp($lower, $norm);
        $isJob = self::matchesJob($lower, $norm);

        // Cabang Darurat 1: Transfer Uang / Kehilangan Dana Perbankan & E-Wallet
        if (($isTransferSignal || $isActiveVictim) && !$isApk && !$isOtp && (!($isLottery || $isJob) || $isActiveVictim)) {
            return self::handleEmergencyTransfer($cleaned, $lower, $hasEntities ? $entities : null);
        }

        // Cabang Darurat 2: Mengunduh / Memasang File Malware .APK
        if ($isApk) {
            return self::handleEmergencyApk($cleaned, $hasEntities ? $entities : null);
        }

        // Cabang Darurat 3: Kebocoran Kode OTP / PIN / Password / CVV Kartu
        if ($isOtp) {
            return self::handleEmergencyOtp($cleaned, $hasEntities ? $entities : null);
        }

        // Cabang Edukasi Modus 4: Freelance / Like Video / Tugas Berbayar
        if ($isJob && !$hasEntities) {
            return self::handleModusJob($cleaned);
        }

        // Cabang Edukasi Modus 5: Undian & Hadiah Palsu
        if ($isLottery && !$hasEntities) {
            return self::handleModusLottery($cleaned);
        }

        // ---------------------------------------------------------------------
        // 7. Klasifikasi Semantik Korpus 3.100+ Skenario & Konsultasi Domain
        //    (Mencegah keluhan/pertanyaan pengguna dijawab "Skor Risiko: 0/100")
        // ---------------------------------------------------------------------
        if (!$hasEntities) {
            $corpusMatch = AssistantCorpusClassifier::classify($cleaned, $norm);
            if ($corpusMatch['confidence'] >= 0.65 && $corpusMatch['intent'] !== 'intent_unknown') {
                $dispatched = self::dispatchCorpusIntent(
                    $corpusMatch['intent'],
                    $cleaned,
                    $lower,
                    $currentNodeId,
                    $resolvedCurrent,
                    null
                );
                if ($dispatched !== null) {
                    return $dispatched;
                }
            }
        }

        // Balasan pendek ("ok", "iya", "aman ga sih link ini") adalah percakapan, bukan pesan tempelan untuk diskor.
        $isShortReply = count(explode(' ', $norm)) < 6;
        if (!$hasEntities && ($isShortReply || self::matchesConversationalQuestion($lower, $norm) || AssistantCorpusClassifier::isDomainConsultation($norm))) {
            return self::handleGeneralConsultation($cleaned, $currentNodeId, $resolvedCurrent);
        }

        // ---------------------------------------------------------------------
        // 8. Pemindaian Pesan Tempelan (In-Chat Risk Scoring & Fallback Objektif)
        // ---------------------------------------------------------------------
        return self::buildPastedMessageAnalysis($cleaned, $lower, $currentNodeId, $resolvedCurrent, $entities);
    }

    /**
     * Normalisasi kata tidak baku / singkatan Bahasa Indonesia menjadi bentuk standar.
     */
    private static function normalizeColloquial(string $lower): string
    {
        $replacements = [
            '/\b(?:gak|ga|nggak|ngga|enggak|tdk|tak|gk|kagak|ndak)\b/u' => 'tidak',
            '/\b(?:dapat|sanggup|mampu|bs)\b/u'                         => 'bisa',
            '/\b(?:udah|sdh|udh|dah)\b/u'                               => 'sudah',
            '/\b(?:blm|blom|belom)\b/u'                                 => 'belum',
            '/\b(?:gimana|gmn|bgmn|bagemana)\b/u'                       => 'bagaimana',
            '/\b(?:knp|kenapa)\b/u'                                     => 'mengapa',
            '/\b(?:tlp|telp|telpon|nelpon|telfon|ditelpon|ditelfon|ditelepon|menelpon|call)\b/u' => 'telepon',
            '/\b(?:dihubungin|hubungin|tersambung|nyambung|terhubung|merespon|merespons|dibalas|dibales)\b/u' => 'dihubungi',
            '/\b(?:wa|w\.a)\b/u'                                        => 'whatsapp',
            '/\b(?:ig)\b/u'                                             => 'instagram',
            '/\b(?:tf|trf)\b/u'                                         => 'transfer',
            '/\b(?:rek|norek|rekeningnya)\b/u'                          => 'rekening',
            '/\b(?:wd)\b/u'                                             => 'withdraw',
            '/\b(?:nomer|nmr|no|nomornya|nomernya)\b/u'                 => 'nomor',
            '/\b(?:klo|kl|kalo)\b/u'                                    => 'kalau',
            '/\b(?:org)\b/u'                                            => 'orang',
            '/\b(?:yg)\b/u'                                             => 'yang',
            '/\b(?:dgn|dg)\b/u'                                         => 'dengan',
            '/\b(?:utk|buat)\b/u'                                       => 'untuk',
            '/\b(?:aja|aj)\b/u'                                         => 'saja',
            '/\b(?:bgt)\b/u'                                            => 'banget',
            '/\b(?:ortu)\b/u'                                           => 'orang tua',
        ];

        $norm = preg_replace(array_keys($replacements), array_values($replacements), $lower);
        $norm = preg_replace('/\s+/u', ' ', (string) $norm);
        return trim((string) $norm);
    }

    /**
     * Mengecek apakah teks merupakan pengumuman broadcast pihak ketiga (bukan keluhan korban).
     */
    private static function looksLikeBroadcast(string $lower): bool
    {
        return (bool) preg_match(
            '/(?:selamat\s*!?\s*anda|anda\s+terpilih|anda\s+memenangkan|info\s+resmi|pemberitahuan\s+resmi|klik\s+link|klik\s+tautan|hubungi\s+wa\b|untuk\s+klaim|pencairan\s+ke\s+rekening)/iu',
            $lower
        );
    }

    /**
     * Mengecek apakah pengguna menceritakan insiden sebagai korban aktif (sudut pandang orang pertama).
     */
    private static function matchesActiveVictim(string $lower, string $norm): bool
    {
        return (bool) preg_match(
            '/(?:saya|aku|kami)\s+(?:baru(?:\s+saja)?\s+)?(?:transfer|mentransfer|kirim|mengirim|sudah|terlanjur|pasang|instal|menginstal|download|mengunduh|buka|klik|kasih|berikan|sebutkan|ikut|terjebak|ketipu)/iu',
            $norm
        )
            || (bool) preg_match('/(?:uang|saldo|dana)\s+(?:saya|kami)?\s*(?:hilang|berkurang|dikuras|dibobol|terpotong|lenyap|habis)/iu', $norm)
            || (bool) preg_match('/(?:terlanjur|sudah)\s+(?:transfer|kirim|bayar|pasang|instal|download|kasih|berikan)/iu', $norm)
            || (bool) preg_match('/(?:rekening|hp|ponsel|akun)\s+(?:saya|kami)?\s*(?:dibobol|disadap|kena\s+hack|diretas)/iu', $norm)
            || (bool) preg_match('/\b(?:tertipu|ketipu|kena\s+tipu|kebobolan|jadi\s+korban)\b/iu', $norm);
    }

    /**
     * Intent 16: Kendala & Pertanyaan Kontak Regulator Resmi (OJK 157 / WA Satgas PASTI / IASC / Komdigi).
     */
    private static function matchesOjkRegulatorContact(string $lower, string $norm): bool
    {
        $hasRegulator = (bool) preg_match(
            '/\b(?:ojk|satgas(?:\s+pasti|\s+ojk|\s+investasi)?|iasc|157|081157157157|081-157-157-157|komdigi|kominfo|aduankonten|lapor\.go\.id|konsumen@ojk|waspadainvestasi@ojk)\b/iu',
            $norm
        );
        if (!$hasRegulator) {
            return false;
        }

        return (bool) preg_match(
            '/\b(?:nomor|whatsapp|telepon|kontak|dihubungi|hubungi|menghubungi|aktif|sibuk|antre|antri|error|gagal|susah|sulit| tidak\s+bisa|belum\s+bisa|cara|bagaimana|lapor|pengaduan|aduan|bot|chatbot|email|link|web|situs|portal|jam\s+kerja|pulsa|ditolak|diangkat)\b/iu',
            $norm
        );
    }

    /**
     * Intent 17: Sengketa & Klaim Proteksi Saldo E-Wallet (DANA, GoPay, OVO, ShopeePay, LinkAja).
     */
    private static function matchesEwalletDispute(string $lower, string $norm): bool
    {
        $hasEwallet = (bool) preg_match(
            '/\b(?:dana\s+protection|diana|gopay|ovo|shopeepay|linkaja|e-?wallet|dompet\s+digital)\b/iu',
            $norm
        ) || (bool) preg_match(
            '/\b(?:saldo\s+dana|akun\s+dana|aplikasi\s+dana|cs\s+dana|call\s+center\s+dana)\b/iu',
            $norm
        );

        if (!$hasEwallet) {
            return false;
        }

        // Jika pengguna secara eksplisit mengatakan "baru saja transfer lewat DANA ke penipu",
        // biarkan ditangani oleh handleEmergencyTransfer agar konsisten dengan alur transfer darurat.
        if (preg_match('/\b(?:saya|aku)\s+(?:baru(?:\s+saja)?|terlanjur)\s+transfer\s+lewat\s+dana\b/iu', $norm)) {
            return false;
        }

        return (bool) preg_match(
            '/\b(?:hilang|dikuras|terkuras|berkurang|terpotong|dibobol|diretas|diambil\s+alih|jaminan\s+saldo|klaim|proteksi|diana|cs|customer\s+service|call\s+center|lapor|sengketa|tidak\s+dikenal|bekukan|blokir)\b/iu',
            $norm
        );
    }

    /**
     * Intent 18: Membantu Orang Tua / Keluarga / Teman yang Menjadi Korban Penipuan.
     */
    private static function matchesFamilyVictim(string $lower, string $norm): bool
    {
        return (bool) preg_match(
            '/\b(?:orang\s+tua|ibu|mama|mamah|bunda|bapak|ayah|papa|papah|nenek|kakek|suami|istri|anak|kakak|adik|teman|sahabat|keluarga|saudara|mertua|paman|bibi)\s+(?:saya|kami|aku)\s+(?:baru(?:\s+saja)?\s+|habis\s+|terlanjur\s+|sudah\s+|kena\s+|sedang\s+)?(?:ketipu|tertipu|tipu|transfer|kirim\s+uang|instal|pasang|download|klik|kasih\s+otp|kasih\s+kode|dibobol|dikuras|panik|hipnotis|terjebak)/iu',
            $norm
        );
    }

    /**
     * Intent 19: Cara Mengecek Nomor Rekening / Nomor HP Penipu (CekRekening & IASC).
     */
    private static function matchesCheckAccountNumber(string $lower, string $norm): bool
    {
        return (bool) preg_match(
            '/(?:bagaimana\s+cara|cara|dimana(?:\s+tempat)?|tempat|situs|website|web|link|mau|ingin|bisa|tolong(?:\s+beritahu)?)\s+(?:cara\s+)?(?:mengecek|cek|periksa|memeriksa|lacak|melacak|lihat)\s+(?:riwayat\s+|status\s+|keaslian\s+|rekam\s+jejak\s+|daftar\s+)?(?:nomor\s+)?(?:rekening|telepon|hp|whatsapp|penipu|pelaku|scammer)/iu',
            $norm
        )
            || (bool) preg_match(
                '/\b(?:cek\s+nomor\s+rekening|cek\s+rekening\s+penipu|mengecek\s+nomor\s+rekening|mengecek\s+nomor\s+hp\s+penipu|apakah\s+(?:nomor\s+)?rekening\s+ini\s+penipu|periksa\s+rekening\s+penipu)\b/iu',
                $norm
            );
    }

    /**
     * Intent 1: Nomor tidak bisa dihubungi / WA diblokir / Call center sibuk / Kendala pulsa.
     */
    private static function matchesUnreachableContact(string $lower, string $norm): bool
    {
        return (bool) preg_match(
            '/(?:nomor(?:\s*nya)?|kontak(?:\s*nya)?|telepon(?:\s*nya)?|orang(?:\s*nya)?|pelaku|penipu)\s+(?:tidak\s+bisa|belum\s+bisa|susah|sulit|gagal)\s+(?:dihubungi|telepon)/iu',
            $norm
        )
            || (bool) preg_match('/\b(?:tidak\s+bisa|belum\s+bisa|susah|sulit|gagal)\s+(?:dihubungi|telepon)\b/iu', $norm)
            || (bool) preg_match('/(?:nomor(?:\s*nya)?|kartu(?:\s*nya)?|hp(?:\s*nya)?)\s+(?:tidak\s+aktif|mati|palsu|bodong|hilang|di\s+luar\s+jangkauan)/iu', $norm)
            || (bool) preg_match('/(?:whatsapp(?:\s*nya)?|nomor(?:\s*nya)?|kontak(?:\s*nya)?|saya)\s+(?:sudah\s+)?(?:diblokir|memblokir|terblokir)/iu', $norm)
            || (bool) preg_match('/\bdiblokir\s+(?:penipu|pelaku|dia|orangnya|penjual)\b/iu', $norm)
            || (bool) preg_match('/(?:call\s*center|hotline|customer\s*service|\bcs\b|telepon\s+bank|halo\s*bca|mandiri\s*call|contact\s*bri|bni\s*call|bsi\s*call)(?:\s+bank)?\s+(?:sibuk|antre|antri|penuh|lama|tidak\s+diangkat|susah|sulit|tidak\s+bisa)/iu', $norm)
            || (bool) preg_match('/\b(?:sibuk\s+terus|tidak\s+diangkat|tidak\s+ada\s+pulsa|habis\s+pulsa|kurang\s+pulsa|tanpa\s+pulsa|centang\s+satu|ceklis\s+satu|ceklist\s+satu|chat(?:\s*nya)?\s+dihapus)\b/iu', $norm);
    }

    /**
     * Intent 2: Peluang uang kembali / Refund & durasi proses bank.
     */
    private static function matchesRecoveryChance(string $lower, string $norm): bool
    {
        return (bool) preg_match(
            '/(?:uang|dana|saldo)(?:nya|\s+saya|\s+kami|\s+yang\s+sudah\s+ditransfer)?\s+(?:masih\s+)?(?:bisa|dapat|mungkin)\s+(?:kembali|balik|ditarik|dicairkan|direfund|diambil|diselamatkan)/iu',
            $norm
        )
            || (bool) preg_match('/\b(?:bisa\s+balik|bisa\s+kembali|bisa\s+direfund|uang\s+kembali|dana\s+kembali)\b/iu', $norm)
            || (bool) preg_match('/\bpeluang\s+(?:uang|dana|saldo)(?:\s+kembali|\s+balik)?\b/iu', $norm)
            || (bool) preg_match('/\b(?:berapa\s+lama|kapan)\s+(?:proses\s+bank|uang(?:\s+saya)?\s+kembali|dana\s+kembali|investigasi\s+bank)\b/iu', $norm);
    }

    /**
     * Intent 3: Prosedur Lapor Polisi / Surat STPL / SPKT.
     */
    private static function matchesPoliceReport(string $lower, string $norm): bool
    {
        return (bool) preg_match(
            '/\b(?:lapor\s+polisi|laporan\s+polisi|laporan\s+kepolisian|lapor\s+ke\s+polisi|stpl|spkt|ke\s+polsek|ke\s+polres|ke\s+polda|syarat\s+lapor|biaya\s+lapor\s+polisi|bawa\s+apa\s+saja\s+ke\s+polisi)\b/iu',
            $norm
        );
    }

    /**
     * Intent 4: Langkah selanjutnya setelah menelepon bank / memblokir rekening.
     */
    private static function matchesNextSteps(string $lower, string $norm): bool
    {
        return (bool) preg_match(
            '/(?:sudah|telah)\s+(?:telepon|hubungi|lapor|melapor)(?:\s+ke)?\s+(?:bank|halo\s*bca|mandiri|bri|bni|bsi|ojk|cs|call\s*center)/iu',
            $norm
        )
            || (bool) preg_match('/(?:sudah|telah)\s+(?:blokir|memblokir|bekukan)\s+(?:rekening|kartu|akun|m-?banking)/iu', $norm)
            || (bool) preg_match('/\b(?:terus\s+bagaimana|terus\s+harus\s+bagaimana|lalu\s+bagaimana|langkah\s+selanjutnya|setelah\s+itu\s+apa|harus\s+ngapain\s+lagi|apa\s+lagi\s+yang\s+harus)\b/iu', $norm);
    }

    /**
     * Intent 5: Kebocoran Foto KTP / Selfie KTP / NIK.
     */
    private static function matchesKtpLeak(string $lower, string $norm): bool
    {
        return (bool) preg_match(
            '/\b(?:foto\s+ktp|selfie\s+(?:memegang\s+)?ktp|data\s+ktp|nik\s+ktp|kk\s+dan\s+ktp|ktp\s+dan\s+kk|ktp\s+saya|kirim\s+ktp|kasih\s+ktp|berikan\s+ktp|ktp\s+tersebar|ktp\s+bocor|disalahgunakan\s+pinjol|slik\s+ojk|idebku)\b/iu',
            $norm
        );
    }

    /**
     * Intent 6: Akun WhatsApp / Instagram / Media Sosial Dibajak.
     */
    private static function matchesAccountHijack(string $lower, string $norm): bool
    {
        return (bool) preg_match(
            '/(?:akun\s+)?(?:whatsapp|instagram|telegram|facebook|sosmed|media\s+sosial)(?:\s+saya)?\s+(?:dibajak|diretas|kena\s+hack|diambil\s+alih|keluar\s+sendiri)/iu',
            $norm
        )
            || (bool) preg_match('/\b(?:whatsapp\s+dibajak|whatsapp\s+diretas|instagram\s+dibajak|instagram\s+diretas|akun\s+diambil\s+alih)\b/iu', $norm)
            || (bool) preg_match('/(?:dipakai|digunakan)\s+(?:minjam|pinjam|meminjam)\s+uang\s+(?:ke\s+teman|ke\s+kontak)/iu', $norm);
    }

    /**
     * Intent 7: Teror Pinjol Ilegal / Debt Collector / Jebakan Transfer Pinjol.
     */
    private static function matchesPinjolTerror(string $lower, string $norm): bool
    {
        return (bool) preg_match(
            '/\b(?:pinjol|pinjaman\s+online|debt\s*collector|diteror\s+dc|diteror\s+pinjol|sebar\s+data|diancam\s+sebar\s+kontak|tiba\s*tiba\s+ditransfer|jebakan\s+pinjol)\b/iu',
            $norm
        )
            || (bool) preg_match('/\btidak\s+pernah\s+(?:pinjam|mengajukan\s+pinjaman)\b/iu', $norm);
    }

    /**
     * Intent 8: Saldo Tertahan / Tidak Bisa Withdraw / Disuruh Bayar Pajak atau Topup Lagi.
     */
    private static function matchesAdvanceFee(string $lower, string $norm): bool
    {
        return (bool) preg_match(
            '/\b(?:tidak\s+bisa\s+withdraw|gagal\s+withdraw|saldo\s+investasi\s+tertahan|saldo\s+tertahan|deposit\s+tertahan|disuruh\s+top\s*up\s+lagi|disuruh\s+transfer\s+lagi|skor\s+kredit\s+kurang|akun\s+dibekukan\s+sistem|investasi\s+bodong|trading\s+palsu|grup\s+telegram\s+investasi)\b/iu',
            $norm
        )
            || (bool) preg_match('/(?:withdraw|pencairan|tarik\s+saldo)\s+(?:tertahan|tidak\s+bisa|harus\s+bayar|disuruh\s+bayar)/iu', $norm)
            || (bool) preg_match('/disuruh\s+bayar\s+(?:pajak|biaya\s+admin|deposit)(?!\s+hadiah|\s+undian)/iu', $norm);
    }

    /**
     * Intent 11: Pemerasan VCS / Ancaman Sebar Video atau Foto Pribadi / Love Scam.
     */
    private static function matchesExtortionRomance(string $lower, string $norm): bool
    {
        return (bool) preg_match(
            '/\b(?:vcs|video\s+call\s+sex|diperas|pemerasan|uang\s+tutup\s+mulut|love\s+scam|romance\s+scam|pacar\s+online|tertahan\s+bea\s+cukai)\b/iu',
            $norm
        )
            || (bool) preg_match('/(?:diancam|ancaman)\s+sebar\s+(?:video|foto|rekaman)/iu', $norm);
    }

    /**
     * Intent 12: Penipuan Belanja Online (Olshop) / Kurir Paket COD Fiktif.
     */
    private static function matchesShoppingCod(string $lower, string $norm): bool
    {
        return (bool) preg_match(
            '/\b(?:ketipu\s+belanja|ketipu\s+olshop|belanja\s+online|belanja\s+di\s+instagram|belanja\s+di\s+tiktok|belanja\s+di\s+facebook|penjual\s+hilang|penjual\s+menghilang|barang\s+tidak\s+dikirim|paket\s+cod|cod\s+fiktif|transaksi\s+di\s+luar\s+aplikasi)\b/iu',
            $norm
        );
    }

    /**
     * Intent 13: Peringatan Jasa Hacker Pemulihan Dana Palsu.
     */
    private static function matchesFakeRecoveryService(string $lower, string $norm): bool
    {
        return (bool) preg_match(
            '/\b(?:jasa\s+hacker|hacker\s+balikin|hacker\s+pemulihan|jasa\s+balikin\s+uang|jasa\s+kembalikan\s+uang|jasa\s+lacak\s+penipu|jasa\s+tarik\s+saldo|bantu\s+tarik\s+saldo\s+penipu)\b/iu',
            $norm
        );
    }

    /**
     * Intent 14: Ucapan Terima Kasih / Penutup.
     */
    private static function matchesGratitude(string $lower, string $norm): bool
    {
        return (bool) preg_match(
            '/\b(?:terima\s+kasih|makasih|trims|thanks|thank\s+you|matur\s+nuwun|syukron)\b/iu',
            $lower
        )
            || (bool) preg_match('/^(?:oke\s+siap|baik\s+min|baik\s+kak|paham|mengerti|sangat\s+membantu|alhamdulillah)(?:\s+(?:min|kak|asisten))*$/iu', trim($lower));
    }

    /**
     * Sub-Intent Malware: Gejala fisik HP terinfeksi RAT / Trojan APK.
     */
    private static function matchesDeviceMalwareSymptoms(string $lower, string $norm): bool
    {
        return (bool) preg_match(
            '/(?:hp|ponsel|layar)(?:\s+saya)?\s+(?:tiba\s*tiba\s+)?(?:panas\s+sendiri|gerak\s+sendiri|berkedip\s+sendiri|terkontrol\s+sendiri)/iu',
            $norm
        )
            || (bool) preg_match('/\b(?:layar\s+gerak\s+sendiri|hp\s+panas\s+sendiri|sms\s+terkirim\s+sendiri|muncul\s+pop\s*up\s+sendiri|baterai\s+cepat\s+kuras)\b/iu', $norm);
    }

    /**
     * Sinyal Transfer Dana Darurat.
     */
    private static function matchesTransferSignal(string $lower, string $norm): bool
    {
        return (bool) preg_match(
            '/(?:transfer|mentransfer|ditransfer|kirim\s+uang|mengirim\s+uang|sudah\s+bayar|terlanjur\s+bayar|terlanjur\s+transfer|terlanjur\s+kirim|uang\s+hilang|uang\s+saya|saldo\s+hilang|saldo\s+berkurang|saldo\s+terkuras|rekening\s+saya|rekening\s+penipu|rekening\s+pelaku|rekening\s+tujuan|ketipu\s+uang|uang\s+ketipu|tertipu\s+uang|blokir\s+rekening|call\s+center\s+bank|qris\s+palsu|scan\s+qris|kenaikan\s+tarif|tarif\s+150)/iu',
            $norm
        );
    }

    /**
     * Sinyal Malware File .APK.
     */
    private static function matchesApk(string $lower, string $norm): bool
    {
        return (bool) preg_match(
            '/(?:(?:file\s+)?(?:\.apk|\bapk\b)|undangan(?:\s+pernikahan|\s+nikah)?|surat\s+tilang|foto\s+paket|resi\s+kurir|pps\s+pemilu|tagihan\s+pln|aksesibilitas|aplikasi\s+tidak\s+dikenal|file\s+berbahaya|instal\s+aplikasi|menginstal|pasang\s+aplikasi|pasang\s+file)/iu',
            $lower
        );
    }

    /**
     * Sinyal Kebocoran Kode OTP / PIN / Password / CVV.
     */
    private static function matchesOtp(string $lower, string $norm): bool
    {
        return (bool) preg_match(
            '/(?:\b(?:otp|kode\s+otp)\b|kode\s+verifikasi|kode\s+rahasia|kode\s+6\s+digit|kode\s+sms|\bpin\b|password|kata\s+sandi|kasih\s+kode|berikan\s+kode|sebutkan\s+kode|\bcvv\b|3\s+angka\s+belakang\s+kartu|klik\s+link\s+phis(?:h)?ing|isi\s+form\s+link)/iu',
            $lower
        );
    }

    /**
     * Sinyal Modus Kerja Paruh Waktu / Freelance Like-Subscribe.
     */
    private static function matchesJob(string $lower, string $norm): bool
    {
        return (bool) preg_match(
            '/\b(?:freelance|komisi|like\s+video|like\s+youtube|tugas\s+youtube|tugas\s+tiktok|follow\s+tiktok|telegram|tugas\s+like|tugas\s+berbayar|misi\s+top\s*up|paruh\s+waktu|deposit\s+tugas|review\s+google\s+maps)\b/iu',
            $lower
        );
    }

    /**
     * Sinyal Modus Undian / Hadiah / Giveaway Palsu.
     */
    private static function matchesLottery(string $lower, string $norm): bool
    {
        return (bool) preg_match(
            '/\b(?:undian|menang\s+undian|hadiah|pajak\s+hadiah|pajak\s+pemenang|klaim\s+hadiah|pemenang\s+undian|gebyar|tebus\s+murah|giveaway)\b/iu',
            $lower
        );
    }

    /**
     * Sinyal Pertanyaan Konsultasi / Kendala Umum.
     */
    private static function matchesConversationalQuestion(string $lower, string $norm): bool
    {
        return (bool) preg_match(
            '/(?:\?|\b(?:bagaimana\s+kalau|bagaimana\s+jika|bagaimana\s+cara|mengapa|apakah|kok\s+|tidak\s+bisa|belum\s+bisa|saya\s+bingung|tolong\s+bantu|apa\s+yang\s+harus|minta\s+saran|solusinya|harus\s+kemana|harus\s+ke\s+mana)\b)/iu',
            $norm
        );
    }

    /**
     * Merutekan intent hasil klasifikasi semantik korpus 3.100+ skenario ke handler terkait.
     *
     * @param array<string, mixed> $resolvedCurrent
     * @param array<string, mixed>|null $entities
     * @return array<string, mixed>|null
     */
    private static function dispatchCorpusIntent(
        string $intent,
        string $cleaned,
        string $lower,
        string $currentNodeId,
        array $resolvedCurrent,
        ?array $entities
    ): ?array {
        return match ($intent) {
            'intent_ojk_regulator_contact' => self::handleOjkRegulatorContact($cleaned, $currentNodeId, $resolvedCurrent, $entities),
            'intent_unreachable_contact'   => self::handleUnreachableContact($cleaned, $currentNodeId, $resolvedCurrent, $entities),
            'intent_ewallet_dispute'       => self::handleEwalletDispute($cleaned, $currentNodeId, $resolvedCurrent, $entities),
            'intent_family_victim'         => self::handleFamilyVictim($cleaned, $lower, $currentNodeId, $resolvedCurrent, $entities),
            'intent_check_account_number'  => self::handleCheckAccountNumber($cleaned, $currentNodeId, $resolvedCurrent, $entities),
            'intent_fake_recovery_service' => self::handleFakeRecoveryService($cleaned, $currentNodeId, $resolvedCurrent, $entities),
            'intent_recovery_chance'       => self::handleRecoveryChance($cleaned, $lower, $currentNodeId, $resolvedCurrent, $entities),
            'intent_police_report'         => self::handlePoliceReport($cleaned, $currentNodeId, $resolvedCurrent, $entities),
            'intent_next_steps'            => self::handleNextSteps($cleaned, $currentNodeId, $resolvedCurrent, $entities),
            'intent_ktp_leak'              => self::handleKtpLeak($cleaned, $currentNodeId, $resolvedCurrent, $entities),
            'intent_account_hijack'        => self::handleAccountHijack($cleaned, $currentNodeId, $resolvedCurrent, $entities),
            'intent_pinjol_terror'         => self::handlePinjolTerror($cleaned, $currentNodeId, $resolvedCurrent, $entities),
            'intent_extortion_romance'     => self::handleExtortionRomance($cleaned, $currentNodeId, $resolvedCurrent, $entities),
            'intent_shopping_cod'          => self::handleShoppingCod($cleaned, $currentNodeId, $resolvedCurrent, $entities),
            'intent_apk_symptoms'          => self::handleDeviceMalwareSymptoms($cleaned, $entities),
            'intent_advance_fee'           => self::handleAdvanceFee($cleaned, $currentNodeId, $entities),
            'intent_emergency_transfer'    => self::handleEmergencyTransfer($cleaned, $lower, $entities),
            'intent_emergency_apk'         => self::handleEmergencyApk($cleaned, $entities),
            'intent_emergency_otp'         => self::handleEmergencyOtp($cleaned, $entities),
            'intent_modus_like'            => self::handleModusJob($cleaned),
            'intent_modus_undian'          => self::handleModusLottery($cleaned),
            'intent_gratitude'             => self::handleGratitude($cleaned, $currentNodeId, $resolvedCurrent),
            default                        => null,
        };
    }

    /**
     * Handler Intent 16: Kendala Kontak & Panduan Kanal Resmi OJK 157 / WA Satgas PASTI / IASC / Komdigi.
     *
     * @param array<string, mixed> $resolvedCurrent
     * @param array<string, mixed>|null $entities
     * @return array<string, mixed>
     */
    private static function handleOjkRegulatorContact(
        string $cleaned,
        string $currentNodeId,
        array $resolvedCurrent,
        ?array $entities
    ): array {
        $actionCard = self::buildContextualActionCard(
            $currentNodeId,
            $resolvedCurrent,
            'Kanal Resmi Satgas PASTI OJK 157, IASC & Komdigi'
        );

        // Pastikan AduanKonten Komdigi juga tersedia di daftar kontak
        $hasAduanKonten = false;
        foreach ($actionCard['contacts'] as $c) {
            if (str_contains((string) ($c['href'] ?? ''), 'aduankonten.id')) {
                $hasAduanKonten = true;
                break;
            }
        }
        if (!$hasAduanKonten) {
            $actionCard['contacts'][] = [
                'label' => 'Portal AduanKonten Komdigi',
                'value' => 'https://aduankonten.id',
                'href'  => 'https://aduankonten.id',
                'type'  => 'link',
            ];
        }

        $botMessages = [
            'ℹ️ **Penjelasan Penting Terkait Kontak Resmi Satgas PASTI / Kontak OJK 157:** Jika nomor WhatsApp OJK atau saluran pengaduan terasa tidak dapat dihubungi, perhatikan panduan kanal resmi berikut:',
            '1️⃣ **WhatsApp Resmi OJK (081-157-157-157) Hanya Menerima Chat Teks**: Nomor WA resmi OJK adalah layanan *chatbot* otomatis dan **tidak dapat menerima panggilan telepon/suara WhatsApp**. Untuk berbicara langsung dengan petugas melalui telepon, hubungi **157** (menggunakan pulsa telepon biasa pada jam kerja).',
            '2️⃣ **Gunakan Portal Pelaporan 24 Jam Tanpa Antre (IASC OJK)**: Untuk melaporkan penipuan transaksi keuangan, pembobolan OTP/akun, atau nomor rekening pelaku secara cepat 24 jam, langsung buka situs resmi **Indonesia Anti-Scam Centre (IASC) OJK di https://iasc.ojk.go.id** atau kirim email kronologi ke **konsumen@ojk.go.id** dan **waspadainvestasi@ojk.go.id**.',
        ];

        $steps = [
            '1. Jangan menelepon nomor WA OJK (081-157-157-157); kirimkan pesan teks chat atau hubungi telepon resmi 157.',
            '2. Laporkan kronologi & nomor rekening/akun pelaku langsung lewat web Portal IASC OJK (https://iasc.ojk.go.id) yang aktif 24 jam.',
            '3. Jika Anda berada dalam kondisi darurat pembobolan OTP/rekening saat ini, hubungi Call Center Bank/E-Wallet Anda terlebih dahulu untuk memblokir rekening seketika sebelum melapor ke regulator.',
            '4. Laporkan juga nomor rekening/telepon pelaku ke CekRekening Komdigi (https://cekrekening.id) dan AduanKonten (https://aduankonten.id).',
        ];

        $options = !empty($resolvedCurrent['options']) ? $resolvedCurrent['options'] : self::defaultFollowUpOptions();

        return self::buildResponse(
            nodeId: $currentNodeId,
            userText: $cleaned,
            botMessages: $botMessages,
            actionCard: $actionCard,
            steps: $steps,
            entities: $entities,
            options: $options,
            intent: 'intent_ojk_regulator_contact',
            riskSummary: null
        );
    }

    /**
     * Handler Intent 17: Sengketa & Klaim Proteksi Saldo E-Wallet (DANA, GoPay, OVO, ShopeePay, LinkAja).
     *
     * @param array<string, mixed> $resolvedCurrent
     * @param array<string, mixed>|null $entities
     * @return array<string, mixed>
     */
    private static function handleEwalletDispute(
        string $cleaned,
        string $currentNodeId,
        array $resolvedCurrent,
        ?array $entities
    ): array {
        $targetNodeId = $currentNodeId === 'root' ? 'trf_emergency' : $currentNodeId;
        $targetNode = assistant_resolve_node($targetNodeId);

        $actionCard = [
            'title'    => 'Saluran Resmi Pusat Bantuan E-Wallet & IASC OJK',
            'contacts' => [
                [
                    'label' => 'Call Center Resmi DANA',
                    'value' => '1500445',
                    'href'  => 'tel:1500445',
                    'type'  => 'tel',
                ],
                [
                    'label' => 'Call Center Resmi GoPay',
                    'value' => '1500729',
                    'href'  => 'tel:1500729',
                    'type'  => 'tel',
                ],
                [
                    'label' => 'Call Center Resmi OVO',
                    'value' => '1500696',
                    'href'  => 'tel:1500696',
                    'type'  => 'tel',
                ],
                [
                    'label' => 'Call Center Resmi ShopeePay',
                    'value' => '1500702',
                    'href'  => 'tel:1500702',
                    'type'  => 'tel',
                ],
                [
                    'label' => 'Portal Pelaporan IASC OJK',
                    'value' => 'https://iasc.ojk.go.id',
                    'href'  => 'https://iasc.ojk.go.id',
                    'type'  => 'link',
                ],
            ],
            'note'     => 'WASPADA: DANA, GoPay, OVO, dan ShopeePay TIDAK memiliki Customer Service via WhatsApp atau Telegram pribadi.',
        ];

        $botMessages = [
            '📱 **Panduan Darurat Penanganan Saldo E-Wallet (DANA / GoPay / OVO / ShopeePay) yang Hilang atau Dibobol:**',
            '1️⃣ **Gunakan Fitur Pusat Bantuan di Dalam Aplikasi Resmi**: Untuk klaim proteksi (seperti **DANA Protection via asisten DIANA** atau **Jaminan Saldo Kembali GoPay**), wajib diajukan langsung dari menu **Pusat Bantuan (Help Center)** di dalam aplikasi resmi atau hubungi hotline telepon resmi (**DANA 1500445**, **GoPay 1500729**, **OVO 1500696**, **ShopeePay 1500702**).',
            '2️⃣ **Awas Akun CS E-Wallet Palsu di Medsos/WA/Telegram**: Jangan pernah menghubungi nomor WhatsApp, Telegram, atau akun Instagram/X yang mengaku *"CS Resmi DANA/GoPay"* dari hasil pencarian internet — akun tersebut adalah penipu yang akan menguras sisa saldo Anda.',
        ];

        $steps = [
            '1. Buka menu Pengaturan Keamanan di aplikasi e-wallet Anda -> ubah PIN segera dan putuskan koneksi perangkat/merchant tertaut (SmartPay/Auto-debit) yang tidak dikenal.',
            '2. Ajukan laporan transaksi tidak sah langsung melalui Pusat Bantuan di dalam aplikasi resmi (DIANA untuk DANA, Halaman Bantuan untuk GoPay/OVO/ShopeePay) atau telepon Call Center resmi.',
            '3. Laporkan nomor akun e-wallet/rekening tujuan penipu ke Portal IASC OJK (https://iasc.ojk.go.id) dan CekRekening.id (https://cekrekening.id).',
            '4. Urus surat laporan kepolisian (STPL) di SPKT terdekat karena klaim proteksi saldo e-wallet umumnya mewajibkan lampiran STPL.',
        ];

        return self::buildResponse(
            nodeId: $targetNodeId,
            userText: $cleaned,
            botMessages: $botMessages,
            actionCard: $actionCard,
            steps: $steps,
            entities: $entities,
            options: $targetNode['options'] ?? self::defaultFollowUpOptions(),
            intent: 'intent_ewallet_dispute',
            riskSummary: null
        );
    }

    /**
     * Handler Intent 18: Panduan Menolong Orang Tua / Keluarga / Teman yang Menjadi Korban Penipuan.
     *
     * @param array<string, mixed> $resolvedCurrent
     * @param array<string, mixed>|null $entities
     * @return array<string, mixed>
     */
    private static function handleFamilyVictim(
        string $cleaned,
        string $lower,
        string $currentNodeId,
        array $resolvedCurrent,
        ?array $entities
    ): array {
        $detectedBankNode = self::detectBankNodeFromText($lower);
        $targetNodeId = $detectedBankNode ?? ($currentNodeId === 'root' ? 'trf_emergency' : $currentNodeId);
        if (preg_match('/\bapk\b/iu', $lower)) {
            $targetNodeId = 'apk_emergency';
        } elseif (preg_match('/\botp\b/iu', $lower)) {
            $targetNodeId = 'otp_emergency';
        }
        $targetNode = assistant_resolve_node($targetNodeId);

        $actionCard = self::buildContextualActionCard(
            $targetNodeId,
            $targetNode,
            'Kontak Darurat Pendampingan Korban & IASC OJK'
        );

        $botMessages = [
            '🤝 **Panduan Cepat Mendampingi Orang Tua / Keluarga / Teman yang Baru Saja Tertipu:** Korban penipuan sering berada dalam kondisi syok atau panik (*panic freeze*), sehingga peran Anda untuk mengambil alih langkah teknis secara tenang sangat krusial.',
            'Segera dampingi korban dan lakukan **4 tindakan penyelamatan darurat** berikut bersama pemilik rekening/HP:',
        ];

        $steps = [
            '1. Ambil alih pengamanan HP korban: jika korban baru menginstal file .APK dari WhatsApp, langsung nyalakan Mode Pesawat (Airplane Mode) dan hapus aplikasi mencurigakan tersebut.',
            '2. Hubungi Call Center Bank/E-Wallet bersama korban menggunakan speakerphone (petugas bank wajib memverifikasi suara pemilik rekening asli untuk memblokir rekening segera).',
            '3. Bantu korban menyimpan seluruh bukti tangkapan layar (screenshot) chat penipu, nomor telepon pelaku, dan resi mutasi transfer sebelum dihapus.',
            '4. Daftarkan laporan kronologi dan nomor rekening pelaku di Portal IASC OJK (https://iasc.ojk.go.id), CekRekening.id, lalu temani korban membuat laporan STPL di SPKT Kepolisian terdekat.',
        ];

        return self::buildResponse(
            nodeId: $targetNodeId,
            userText: $cleaned,
            botMessages: $botMessages,
            actionCard: $actionCard,
            steps: $steps,
            entities: $entities,
            options: $targetNode['options'] ?? self::defaultFollowUpOptions(),
            intent: 'intent_family_victim',
            riskSummary: null
        );
    }

    /**
     * Handler Intent 19: Cara Mengecek Nomor Rekening / Nomor HP Mencurigakan.
     *
     * @param array<string, mixed> $resolvedCurrent
     * @param array<string, mixed>|null $entities
     * @return array<string, mixed>
     */
    private static function handleCheckAccountNumber(
        string $cleaned,
        string $currentNodeId,
        array $resolvedCurrent,
        ?array $entities
    ): array {
        $actionCard = [
            'title'    => 'Portal Resmi Pengecekan & Pelaporan Rekening / Nomor HP',
            'contacts' => [
                [
                    'label' => 'Portal CekRekening Komdigi',
                    'value' => 'https://cekrekening.id',
                    'href'  => 'https://cekrekening.id',
                    'type'  => 'link',
                ],
                [
                    'label' => 'Portal IASC OJK (Indonesia Anti-Scam Centre)',
                    'value' => 'https://iasc.ojk.go.id',
                    'href'  => 'https://iasc.ojk.go.id',
                    'type'  => 'link',
                ],
                [
                    'label' => 'Portal AduanKonten Komdigi',
                    'value' => 'https://aduankonten.id',
                    'href'  => 'https://aduankonten.id',
                    'type'  => 'link',
                ],
            ],
            'note'     => 'Rekening yang belum tercatat di daftar hitam bukan berarti bebas risiko jika penjual menawarkan harga tidak wajar.',
        ];

        $botMessages = [
            '🔍 **Cara Resmi Mengecek Nomor Rekening Bank atau Nomor HP yang Mencurigakan:**',
            '1️⃣ **Periksa di Portal Resmi CekRekening Komdigi (`https://cekrekening.id`)**: Masukkan nama bank dan nomor rekening tujuan pada menu *Periksa Rekening* untuk melihat apakah nomor tersebut pernah dilaporkan terkait tindak pidana penipuan.',
            '2️⃣ **Tempelkan Isi Chat di Sini atau Lapor ke IASC OJK (`https://iasc.ojk.go.id`)**: Anda juga dapat langsung **menempelkan (*paste*) teks chat lengkap beserta nomor rekening/tautan mencurigakan ke kolom chat ini** agar sistem mendeteksi pola risikonya secara otomatis.',
        ];

        $steps = [
            '1. Buka situs resmi https://cekrekening.id milik Kementerian Komunikasi dan Digital (Komdigi), pilih jenis Bank/E-Wallet, dan masukkan nomor rekening.',
            '2. Tempelkan (paste) isi pesan penawaran atau tagihan mencurigakan ke kolom chat Asisten Scam Gak? ini untuk dianalisis indikator bahayanya.',
            '3. Jangan berpatokan pada rekening yang belum memiliki riwayat laporan semata, karena komplotan penipu sering menggunakan rekening penampung baru setiap hari.',
            '4. Jika Anda menemukan bukti penipuan, segera daftarkan rekening tersebut di https://cekrekening.id dan https://iasc.ojk.go.id.',
        ];

        return self::buildResponse(
            nodeId: $currentNodeId,
            userText: $cleaned,
            botMessages: $botMessages,
            actionCard: $actionCard,
            steps: $steps,
            entities: $entities,
            options: !empty($resolvedCurrent['options']) ? $resolvedCurrent['options'] : self::defaultFollowUpOptions(),
            intent: 'intent_check_account_number',
            riskSummary: null
        );
    }

    /**
     * Handler Intent 1: Nomor Tidak Bisa Dihubungi / WA Diblokir / Call Center Sibuk.
     *
     * @param array<string, mixed> $resolvedCurrent
     * @param array<string, mixed>|null $entities
     * @return array<string, mixed>
     */
    private static function handleUnreachableContact(
        string $cleaned,
        string $currentNodeId,
        array $resolvedCurrent,
        ?array $entities
    ): array {
        $actionCard = self::buildContextualActionCard(
            $currentNodeId,
            $resolvedCurrent,
            'Kanal Pelaporan & Pemblokiran Alternatif (Tanpa Bergantung Nomor Pelaku)'
        );

        $botMessages = [
            '⚠️ Jangan panik jika nomor telepon tersebut tidak bisa dihubungi, tidak aktif, atau memblokir Anda. Berikut solusi cepat sesuai kendala yang Anda hadapi:',
            '1️⃣ **Jika Nomor Pelaku / Penipu Tidak Aktif atau Memblokir WhatsApp Anda**: Ini adalah pola standar penipu setelah menerima dana. **Jangan hapus riwayat chat!** Segera tangkap layar (*screenshot*) seluruh percakapan, profil nomor telepon pelaku, dan bukti resi transfer. Pelaporan ke Bank dan **Portal IASC OJK (iasc.ojk.go.id)** melacak **Nomor Rekening / E-Wallet tujuan**, sehingga proses blokir rekening pelaku **tetap berjalan walaupun nomor HP penipu sudah mati**.',
            '2️⃣ **Jika Call Center Bank Sibuk atau Anda Terkendala Pulsa**: Jangan menunggu antrean telepon biasa. Gunakan fitur **Blokir Kartu / Bekukan Rekening sementara langsung di aplikasi m-Banking**, gunakan aplikasi telepon internet bebas pulsa (seperti **aplikasi Halo BCA** untuk nasabah BCA), hubungi kanal resmi pengaduan bank, atau langsung datangi kantor cabang bank & SPKT Kepolisian terdekat.',
        ];

        $steps = [
            '1. Tangkap layar (screenshot) seluruh bukti chat, nomor telepon pelaku, dan resi mutasi transfer sebelum dihapus pelaku.',
            '2. Buka aplikasi m-Banking Anda untuk melakukan pemblokiran darurat sementara atau gunakan kanal panggilan bebas pulsa resmi bank.',
            '3. Laporkan nomor rekening pelaku secara daring ke Portal IASC OJK (https://iasc.ojk.go.id) dan CekRekening.id (https://cekrekening.id).',
            '4. Bawa bukti tangkapan layar dan mutasi rekening ke SPKT Polsek/Polres terdekat untuk membuat laporan STPL.',
        ];

        $options = !empty($resolvedCurrent['options']) ? $resolvedCurrent['options'] : self::defaultFollowUpOptions();

        return self::buildResponse(
            nodeId: $currentNodeId,
            userText: $cleaned,
            botMessages: $botMessages,
            actionCard: $actionCard,
            steps: $steps,
            entities: $entities,
            options: $options,
            intent: 'intent_unreachable_contact',
            riskSummary: null
        );
    }

    /**
     * Handler Intent 2: Peluang Uang Kembali & Garis Waktu Investigasi Bank.
     *
     * @param array<string, mixed> $resolvedCurrent
     * @param array<string, mixed>|null $entities
     * @return array<string, mixed>
     */
    private static function handleRecoveryChance(
        string $cleaned,
        string $lower,
        string $currentNodeId,
        array $resolvedCurrent,
        ?array $entities
    ): array {
        $detectedBankNode = self::detectBankNodeFromText($lower);
        $targetNodeId = $detectedBankNode ?? $currentNodeId;
        $targetNode = assistant_resolve_node($targetNodeId);

        $actionCard = self::buildContextualActionCard(
            $targetNodeId,
            $targetNode,
            'Kontak Pelaporan Cepat & Pelacakan Dana (IASC OJK)'
        );

        $botMessages = [
            'ℹ️ **Apakah dana yang sudah ditransfer bisa kembali?** Secara jujur dan sesuai prosedur hukum perbankan di Indonesia, peluang kembalinya dana sangat bergantung pada **kecepatan pelaporan (*Golden Hour* < 1 hingga 6 jam pertama)** sebelum pelaku memindahkan atau menarik tunai saldo tersebut (*layering* ke rekening penampung lain).',
            'Ketika Anda melapor ke Call Center Bank dan **Portal IASC OJK (https://iasc.ojk.go.id)**, pihak bank dapat melakukan **pemblokiran sementara (*freeze*)** terhadap rekening tujuan. Jika saldo di rekening pelaku masih tersisa, dana tersebut akan ditahan.',
            'Untuk mencairkan atau mengembalikan sisa dana yang berhasil dibekukan, bank mewajibkan dokumen resmi **STPL (Surat Tanda Penerimaan Laporan)** dari Kepolisian. Proses verifikasi dan investigasi bank umumnya memakan waktu **14 hingga 30 hari kerja**.',
        ];

        $steps = [
            '1. Pastikan Anda sudah menghubungi Call Center Bank pengirim & bank tujuan untuk meminta pemblokiran darurat dan mencatat Nomor Tiket Laporan.',
            '2. Segera kirimkan laporan kronologi dan nomor rekening pelaku di Portal IASC OJK (https://iasc.ojk.go.id) untuk pelacakan lintas bank dan e-wallet.',
            '3. Buat laporan resmi STPL di SPKT Kepolisian terdekat dengan membawa KTP, cetakan mutasi rekening, dan tangkapan layar chat penipu.',
            '4. Serahkan dokumen STPL Kepolisian ke kantor cabang bank agar pemblokiran rekening pelaku dipermanenkan dan proses klaim sisa saldo dapat diproses.',
        ];

        return self::buildResponse(
            nodeId: $targetNodeId,
            userText: $cleaned,
            botMessages: $botMessages,
            actionCard: $actionCard,
            steps: $steps,
            entities: $entities,
            options: $targetNode['options'] ?? self::defaultFollowUpOptions(),
            intent: 'intent_recovery_chance',
            riskSummary: null
        );
    }

    /**
     * Handler Intent 3: Prosedur Lapor Polisi / Pembuatan STPL di SPKT.
     *
     * @param array<string, mixed> $resolvedCurrent
     * @param array<string, mixed>|null $entities
     * @return array<string, mixed>
     */
    private static function handlePoliceReport(
        string $cleaned,
        string $currentNodeId,
        array $resolvedCurrent,
        ?array $entities
    ): array {
        $actionCard = self::buildContextualActionCard(
            $currentNodeId,
            $resolvedCurrent,
            'Kontak Pendukung Pelaporan Bank & Satgas OJK'
        );

        $botMessages = [
            '📋 **Panduan Lengkap Membuat Laporan Polisi (STPL) untuk Kasus Penipuan Online:** Anda dapat melapor ke bagian **SPKT (Sentra Pelayanan Kepolisian Terpadu)** di Polsek, Polres, atau Polda terdekat. **Pembuatan laporan polisi 100% GRATIS (tidak dipungut biaya).**',
            'Pastikan Anda meminta dokumen **STPL (Surat Tanda Penerimaan Laporan)** resmi setelah pemeriksaan awal selesai, karena dokumen STPL inilah yang menjadi syarat mutlak bagi pihak Bank untuk memblokir permanen rekening penipu.',
        ];

        $steps = [
            '1. Siapkan KTP asli beserta fotokopinya, serta Nomor Tiket Pengaduan dari Call Center Bank Anda.',
            '2. Cetak (print-out) bukti struk transfer dan rekening koran / mutasi transaksi dari aplikasi m-Banking.',
            '3. Cetak (print-out) tangkapan layar (screenshot) percakapan WhatsApp/media sosial yang memperlihatkan bujuk rayu/ancaman serta nomor rekening pelaku.',
            '4. Datangi ruang SPKT Polres/Polsek terdekat, sampaikan kronologi secara ringkas, ambil dokumen STPL, lalu serahkan salinan STPL ke kantor cabang bank.',
        ];

        return self::buildResponse(
            nodeId: $currentNodeId,
            userText: $cleaned,
            botMessages: $botMessages,
            actionCard: $actionCard,
            steps: $steps,
            entities: $entities,
            options: $resolvedCurrent['options'] ?? self::defaultFollowUpOptions(),
            intent: 'intent_police_report',
            riskSummary: null
        );
    }

    /**
     * Handler Intent 4: Langkah Selanjutnya Setelah Lapor Bank / Blokir Rekening.
     *
     * @param array<string, mixed> $resolvedCurrent
     * @param array<string, mixed>|null $entities
     * @return array<string, mixed>
     */
    private static function handleNextSteps(
        string $cleaned,
        string $currentNodeId,
        array $resolvedCurrent,
        ?array $entities
    ): array {
        $actionCard = self::buildContextualActionCard(
            $currentNodeId,
            $resolvedCurrent,
            'Portal Pelaporan Nasional Tahap Lanjutan'
        );

        $botMessages = [
            '👍 **Langkah awal yang sangat tepat!** Jika Anda sudah menghubungi pihak bank atau memblokir akses rekening, segera lanjutkan **4 langkah tahap kedua** berikut agar pelacakan dana lintas bank berjalan maksimal:',
            '⚠️ **Peringatan Penting:** Selama masa tunggu ini, **jangan pernah percaya** pada akun Instagram/TikTok/Telegram yang menawarkan *"Jasa Hacker Balikin Uang Ketipu"*. Seluruh tawaran hacker pemulihan dana yang meminta biaya di muka adalah **100% penipuan berlapis**.',
        ];

        $steps = [
            '1. Pastikan Anda telah menyimpan Nomor Tiket Pengaduan resmi dari Call Center Bank yang baru saja Anda hubungi.',
            '2. Laporkan nomor rekening pelaku beserta bukti transfer ke Portal IASC OJK (https://iasc.ojk.go.id) untuk mengejar aliran dana antarbank.',
            '3. Daftarkan nomor rekening dan nomor telepon penipu ke portal CekRekening Komdigi (https://cekrekening.id) agar ditandai sebagai rekening penampung kejahatan.',
            '4. Bawa Nomor Tiket Bank dan cetakan bukti ke SPKT Kepolisian terdekat untuk mengurus STPL, lalu serahkan STPL ke kantor cabang bank Anda.',
        ];

        return self::buildResponse(
            nodeId: $currentNodeId,
            userText: $cleaned,
            botMessages: $botMessages,
            actionCard: $actionCard,
            steps: $steps,
            entities: $entities,
            options: $resolvedCurrent['options'] ?? self::defaultFollowUpOptions(),
            intent: 'intent_next_steps',
            riskSummary: null
        );
    }

    /**
     * Handler Intent 5: Kebocoran Foto KTP / Selfie KTP / Data Pribadi.
     *
     * @param array<string, mixed> $resolvedCurrent
     * @param array<string, mixed>|null $entities
     * @return array<string, mixed>
     */
    private static function handleKtpLeak(
        string $cleaned,
        string $currentNodeId,
        array $resolvedCurrent,
        ?array $entities
    ): array {
        $actionCard = [
            'title'    => 'Layanan Pengecekan SLIK & Pengaduan Identitas OJK',
            'contacts' => [
                [
                    'label' => 'Portal Resmi SLIK OJK (iDebKu)',
                    'value' => 'https://idebku.ojk.go.id',
                    'href'  => 'https://idebku.ojk.go.id',
                    'type'  => 'link',
                ],
                [
                    'label' => 'Kontak OJK 157 (Bebas Pulsa)',
                    'value' => '157',
                    'href'  => 'tel:157',
                    'type'  => 'tel',
                ],
                [
                    'label' => 'WhatsApp Resmi Satgas PASTI OJK',
                    'value' => '081-157-157-157',
                    'href'  => 'tel:081157157157',
                    'type'  => 'tel',
                ],
            ],
            'note'     => 'Foto KTP saja tidak dapat menarik saldo bank tanpa kode OTP/PIN, namun wajib dipantau di SLIK OJK.',
        ];

        $botMessages = [
            '🛡️ **Langkah Perlindungan Jika Terlanjur Mengirim Foto KTP / Selfie KTP ke Penipu:** Tetap tenang. Foto KTP saja **tidak dapat digunakan untuk menguras rekening bank Anda** selama Anda tidak memberikan kode OTP, PIN, atau kata sandi m-Banking.',
            'Namun, data KTP dan swafoto (*selfie*) berisiko disalahgunakan pelaku untuk mendaftar pinjaman online (*pinjol* / *paylater*) atau digunakan untuk menelepon Anda kembali sambil berpura-pura menjadi petugas resmi yang mengetahui NIK Anda.',
        ];

        $steps = [
            '1. Periksa catatan kredit atas nama NIK Anda secara berkala melalui situs resmi SLIK OJK di https://idebku.ojk.go.id untuk memastikan tidak ada pinjaman liar.',
            '2. Hubungi Kontak OJK 157 atau buat surat laporan pengaduan di kantor polisi terdekat jika Anda menemukan indikasi penyalahgunaan identitas.',
            '3. Waspadai telepon/WhatsApp dari pihak yang menyebutkan NIK Anda dan meminta kode OTP — petugas resmi tidak pernah meminta OTP.',
            '4. Untuk keperluan verifikasi di masa mendatang, selalu tambahkan tulisan watermark melintang pada foto KTP (contoh: "VERIFIKASI BANK - TANGGAL").',
        ];

        return self::buildResponse(
            nodeId: $currentNodeId,
            userText: $cleaned,
            botMessages: $botMessages,
            actionCard: $actionCard,
            steps: $steps,
            entities: $entities,
            options: $resolvedCurrent['options'] ?? self::defaultFollowUpOptions(),
            intent: 'intent_ktp_leak',
            riskSummary: null
        );
    }

    /**
     * Handler Intent 6: Akun WhatsApp / Instagram / Media Sosial Dibajak.
     *
     * @param array<string, mixed> $resolvedCurrent
     * @param array<string, mixed>|null $entities
     * @return array<string, mixed>
     */
    private static function handleAccountHijack(
        string $cleaned,
        string $currentNodeId,
        array $resolvedCurrent,
        ?array $entities
    ): array {
        $targetNodeId = $currentNodeId === 'root' ? 'otp_emergency' : $currentNodeId;
        $targetNode = assistant_resolve_node($targetNodeId);

        $actionCard = [
            'title'    => 'Saluran Pengaduan Peretasan Akun & Konten',
            'contacts' => [
                [
                    'label' => 'Portal AduanKonten Komdigi',
                    'value' => 'https://aduankonten.id',
                    'href'  => 'https://aduankonten.id',
                    'type'  => 'link',
                ],
                [
                    'label' => 'Satgas PASTI OJK (Telepon 157)',
                    'value' => '157',
                    'href'  => 'tel:157',
                    'type'  => 'tel',
                ],
                [
                    'label' => 'Portal Lapor CekRekening.id',
                    'value' => 'https://cekrekening.id',
                    'href'  => 'https://cekrekening.id',
                    'type'  => 'link',
                ],
            ],
            'note'     => 'Segera beri tahu keluarga & teman dekat agar tidak mentransfer uang ke akun Anda yang sedang diretas.',
        ];

        $botMessages = [
            '🚨 **Tindakan Darurat Pemulihan Akun WhatsApp / Media Sosial yang Dibajak:** Penipu yang membajak WhatsApp atau Instagram biasanya langsung mengirim pesan meminjam uang atau menjual barang murah kepada seluruh kontak dan grup Anda.',
            'Lakukan langkah pengambilalihan kembali dan peringatan kontak berikut **detik ini juga**:',
        ];

        $steps = [
            '1. Segera buka aplikasi WhatsApp dan masuk (login) kembali menggunakan nomor HP Anda untuk memutus sesi perangkat pembajak secara paksa.',
            '2. Segera umumkan lewat SMS, status media sosial lain, atau HP anggota keluarga ke seluruh grup/teman: "Abaikan jika ada pesan dari akun saya yang meminjam uang, akun sedang dibajak."',
            '3. Setelah akun kembali, buka Pengaturan WhatsApp -> Perangkat Tertaut (Linked Devices) -> Keluarkan semua perangkat yang tidak dikenal.',
            '4. Aktifkan fitur Verifikasi Dua Langkah (Two-Step Verification PIN 6 digit) pada pengaturan keamanan aplikasi Anda.',
        ];

        return self::buildResponse(
            nodeId: $targetNodeId,
            userText: $cleaned,
            botMessages: $botMessages,
            actionCard: $actionCard,
            steps: $steps,
            entities: $entities,
            options: $targetNode['options'] ?? self::defaultFollowUpOptions(),
            intent: 'intent_account_hijack',
            riskSummary: null
        );
    }

    /**
     * Handler Intent 7: Teror Pinjol Ilegal / Debt Collector / Jebakan Transfer.
     *
     * @param array<string, mixed> $resolvedCurrent
     * @param array<string, mixed>|null $entities
     * @return array<string, mixed>
     */
    private static function handlePinjolTerror(
        string $cleaned,
        string $currentNodeId,
        array $resolvedCurrent,
        ?array $entities
    ): array {
        $targetNodeId = $currentNodeId === 'root' ? 'modus_salah_transfer' : $currentNodeId;
        $targetNode = assistant_resolve_node($targetNodeId);

        $actionCard = [
            'title'    => 'Saluran Resmi Pengaduan Pinjol Ilegal (Satgas PASTI OJK)',
            'contacts' => [
                [
                    'label' => 'Kontak OJK 157 (Bebas Pulsa)',
                    'value' => '157',
                    'href'  => 'tel:157',
                    'type'  => 'tel',
                ],
                [
                    'label' => 'WhatsApp Resmi Satgas PASTI OJK',
                    'value' => '081-157-157-157',
                    'href'  => 'tel:081157157157',
                    'type'  => 'tel',
                ],
                [
                    'label' => 'Portal AduanKonten Komdigi',
                    'value' => 'https://aduankonten.id',
                    'href'  => 'https://aduankonten.id',
                    'type'  => 'link',
                ],
            ],
            'note'     => 'Jangan pernah mengambil pinjaman baru untuk menutup teror pinjol ilegal (gali lubang tutup lubang).',
        ];

        $botMessages = [
            '🛡️ **Protokol Resmi Menghadapi Pinjol Ilegal, Teror Debt Collector, atau Jebakan Salah Transfer:**',
            '• **Jika Anda tiba-tiba menerima transfer uang dari pinjol yang tidak pernah Anda ajukan**: Jangan gunakan uang tersebut sepeser pun. Segera hubungi bank Anda untuk prosedur pengembalian dana ke rekening asal, atau laporkan ke **Satgas PASTI OJK (157 / waspadainvestasi@ojk.go.id)**.',
            '• **Jika Anda diteror atau diancam sebar data/kontak**: Jangan membayar tagihan pemerasan dari pinjol ilegal. Kumpulkan tangkapan layar ancaman, hapus izin akses kontak/galeri dari aplikasi tidak resmi di HP Anda, beri tahu kerabat agar mengabaikan pesan fitnah, dan laporkan ke Satgas PASTI OJK 157 serta Kepolisian.',
        ];

        $steps = [
            '1. Simpan seluruh bukti tangkapan layar (screenshot) ancaman chat, nomor telepon penagih, dan bukti mutasi rekening.',
            '2. Buka Pengaturan HP -> Aplikasi -> Cabut izin akses Kontak, SMS, dan Penyimpanan dari aplikasi pinjaman yang mencurigakan, lalu hapus aplikasinya.',
            '3. Laporkan nomor telepon dan nama aplikasi pinjol ilegal ke Kontak OJK 157 (WhatsApp 081-157-157-157) dan https://aduankonten.id.',
            '4. Blokir nomor peneror dan buat laporan pengancaman/pemerasan di SPKT Kepolisian terdekat bila intimidasi berlanjut.',
        ];

        return self::buildResponse(
            nodeId: $targetNodeId,
            userText: $cleaned,
            botMessages: $botMessages,
            actionCard: $actionCard,
            steps: $steps,
            entities: $entities,
            options: $targetNode['options'] ?? self::defaultFollowUpOptions(),
            intent: 'intent_pinjol_terror',
            riskSummary: null
        );
    }

    /**
     * Handler Intent 8: Saldo Tertahan / Tidak Bisa Withdraw / Disuruh Bayar Pajak atau Admin (Advance-Fee Scam).
     *
     * @param array<string, mixed>|null $entities
     * @return array<string, mixed>
     */
    private static function handleAdvanceFee(
        string $cleaned,
        string $currentNodeId,
        ?array $entities
    ): array {
        $targetNodeId = in_array($currentNodeId, self::BANK_NODES, true) ? $currentNodeId : 'modus_like';
        $targetNode = assistant_resolve_node($targetNodeId);

        $actionCard = self::buildContextualActionCard(
            $targetNodeId,
            $targetNode,
            'Pelaporan Rekening Penampung Deposit / Investasi Palsu'
        );

        $botMessages = [
            '🛑 **BERHENTI! JANGAN TRANSFER UANG TAMBAHAN SEPESER PUN!**',
            'Alasan bahwa *"saldo tertahan tidak bisa withdraw"*, *"skor kredit kurang"*, *"salah ketik nominal misi"*, atau *"wajib bayar pajak/biaya admin 10–20% agar dana cair"* adalah **100% rekayasa layar web palsu (*Advance-Fee / Pig Butchering Scam*)**.',
            'Angka saldo keuntungan di layar situs/aplikasi tersebut dikendalikan secara manual oleh penipu. Uang tambahan yang Anda setorkan **tidak akan pernah mencairkan saldo**, melainkan langsung dikuras oleh pelaku.',
        ];

        $steps = [
            '1. Hentikan seluruh setoran uang sekarang juga. Jangan percaya janji mentor, admin, atau anggota grup Telegram (banyak di antaranya adalah akun komplotan pelaku).',
            '2. Tangkap layar (screenshot) seluruh bukti mutasi transfer yang sudah terlanjur dikirim, profil admin, dan alamat situs palsu tersebut.',
            '3. Segera hubungi Call Center Bank Anda dan laporkan rekening tujuan ke Portal IASC OJK (https://iasc.ojk.go.id) serta CekRekening.id (https://cekrekening.id).',
            '4. Buat laporan kepolisian (STPL) di kantor polisi terdekat untuk memproses pemblokiran rekening penampung pelaku.',
        ];

        return self::buildResponse(
            nodeId: $targetNodeId,
            userText: $cleaned,
            botMessages: $botMessages,
            actionCard: $actionCard,
            steps: $steps,
            entities: $entities,
            options: $targetNode['options'] ?? self::defaultFollowUpOptions(),
            intent: 'intent_advance_fee',
            riskSummary: null
        );
    }

    /**
     * Handler Intent 11: Pemerasan VCS / Ancaman Sebar Video atau Foto / Love Scam.
     *
     * @param array<string, mixed> $resolvedCurrent
     * @param array<string, mixed>|null $entities
     * @return array<string, mixed>
     */
    private static function handleExtortionRomance(
        string $cleaned,
        string $currentNodeId,
        array $resolvedCurrent,
        ?array $entities
    ): array {
        $actionCard = [
            'title'    => 'Layanan Perlindungan Korban Pemerasan Siber & SAPA 129',
            'contacts' => [
                [
                    'label' => 'Hotline SAPA 129 (KemenPPPA)',
                    'value' => '129',
                    'href'  => 'tel:129',
                    'type'  => 'tel',
                ],
                [
                    'label' => 'WhatsApp SAPA 129',
                    'value' => '08111-129-129',
                    'href'  => 'tel:08111129129',
                    'type'  => 'tel',
                ],
                [
                    'label' => 'Portal AduanKonten Komdigi',
                    'value' => 'https://aduankonten.id',
                    'href'  => 'https://aduankonten.id',
                    'type'  => 'link',
                ],
            ],
            'note'     => 'Jangan pernah mengirim uang tebusan kepada pelaku pemerasan.',
        ];

        $botMessages = [
            '🛡️ **Panduan Darurat Menghadapi Pemerasan Video/Foto (VCS) & Love Scam:** Tetap tenang, Anda adalah korban kejahatan pemerasan dan Anda dilindungi hukum.',
            '🛑 **JANGAN PERNAH MENTRANSFER UANG TEBUSAN!** Berdasarkan pola kasus siber, membayar uang tutup mulut tidak akan membuat pelaku menghapus rekaman — pelaku justru akan menandai Anda sebagai target yang patuh dan terus memeras berulang kali.',
        ];

        $steps = [
            '1. Jangan menuruti permintaan uang atau kiriman tambahan apa pun dari pelaku. Putuskan komunikasi dan blokir seluruh kontak pelaku.',
            '2. Segera ubah pengaturan seluruh akun media sosial Anda (Instagram, TikTok, Facebook, LinkedIn) menjadi Privat (Private) atau nonaktifkan sementara agar pelaku tidak dapat melihat daftar kontak Anda.',
            '3. Simpan bukti tangkapan layar ancaman dan nomor rekening pelaku (jika ada) untuk dilaporkan ke CekRekening.id.',
            '4. Laporkan tindak pidana pemerasan dan pengancaman siber ini ke SPKT Kepolisian terdekat atau hubungi Hotline SAPA 129.',
        ];

        return self::buildResponse(
            nodeId: $currentNodeId,
            userText: $cleaned,
            botMessages: $botMessages,
            actionCard: $actionCard,
            steps: $steps,
            entities: $entities,
            options: $resolvedCurrent['options'] ?? self::defaultFollowUpOptions(),
            intent: 'intent_extortion_romance',
            riskSummary: null
        );
    }

    /**
     * Handler Intent 12: Penipuan Belanja Online (Olshop Fiktif) / Paket COD Palsu.
     *
     * @param array<string, mixed> $resolvedCurrent
     * @param array<string, mixed>|null $entities
     * @return array<string, mixed>
     */
    private static function handleShoppingCod(
        string $cleaned,
        string $currentNodeId,
        array $resolvedCurrent,
        ?array $entities
    ): array {
        $targetNodeId = $currentNodeId === 'root' ? 'trf_emergency' : $currentNodeId;
        $targetNode = assistant_resolve_node($targetNodeId);

        $actionCard = self::buildContextualActionCard(
            $targetNodeId,
            $targetNode,
            'Pelaporan Rekening Toko Online Fiktif'
        );

        $botMessages = [
            '📦 **Panduan Penanganan Penipuan Belanja Online (Olshop) & Paket COD Fiktif:**',
            '• **Jika Anda terlanjur transfer langsung ke rekening penjual fiktif (di luar rekening bersama marketplace)**: Segera hubungi Call Center Bank Anda untuk melaporkan penipuan transaksi, serta daftarkan nomor rekening penjual ke **Portal IASC OJK (https://iasc.ojk.go.id)** dan **CekRekening.id (https://cekrekening.id)**.',
            '• **Jika Anda menerima paket COD (Bayar di Tempat) yang tidak pernah Anda pesan**: Anda berhak **menolak menerima dan menolak membayar** paket tersebut secara baik-baik kepada kurir sebelum kemasan dibuka.',
        ];

        $steps = [
            '1. Simpan tangkapan layar akun toko online pelaku, katalog barang, riwayat chat, dan bukti resi transfer bank.',
            '2. Hubungi Call Center Bank pengirim untuk membuat tiket laporan penipuan terhadap nomor rekening penjual.',
            '3. Laporkan nomor rekening dan nomor telepon penjual ke https://iasc.ojk.go.id serta https://cekrekening.id agar diblokir.',
            '4. Jika transaksi dilakukan di dalam aplikasi e-commerce resmi, segera tekan tombol "Ajukan Pengembalian / Komplain" sebelum masa garansi selesai.',
        ];

        return self::buildResponse(
            nodeId: $targetNodeId,
            userText: $cleaned,
            botMessages: $botMessages,
            actionCard: $actionCard,
            steps: $steps,
            entities: $entities,
            options: $targetNode['options'] ?? self::defaultFollowUpOptions(),
            intent: 'intent_shopping_cod',
            riskSummary: null
        );
    }

    /**
     * Handler Intent 13: Peringatan Jasa Hacker Pemulihan Dana Palsu.
     *
     * @param array<string, mixed> $resolvedCurrent
     * @param array<string, mixed>|null $entities
     * @return array<string, mixed>
     */
    private static function handleFakeRecoveryService(
        string $cleaned,
        string $currentNodeId,
        array $resolvedCurrent,
        ?array $entities
    ): array {
        $actionCard = self::buildContextualActionCard(
            $currentNodeId,
            $resolvedCurrent,
            'Kanal Resmi Pemblokiran Rekening (100% Tanpa Biaya Jasa)'
        );

        $botMessages = [
            '🚨 **PERINGATAN KERAS: "Jasa Hacker Balikin Uang Ketipu" Adalah 100% PENIPUAN BERLAPIS!**',
            'Akun di Instagram, TikTok, Facebook, maupun Telegram yang mengklaim sebagai *"Hacker Putih / Tim Cyber Pemulihan Dana"* dan meminta biaya pembelian software atau biaya admin di muka adalah **komplotan penipu kedua** yang memanfaatkan kepanikan korban.',
            'Secara sistem perbankan nasional, **tidak ada pihak luar yang bisa menarik paksa saldo antarbank**. Hanya **Bank Resmi, OJK (https://iasc.ojk.go.id), dan Kepolisian** yang memiliki wewenang hukum untuk membekukan rekening penampung kejahatan.',
        ];

        $steps = [
            '1. Jangan pernah mentransfer biaya admin, biaya software, atau memberikan data akun kepada akun "jasa hacker" mana pun.',
            '2. Gunakan jalur resmi bebas biaya: hubungi Call Center Bank Anda dan lapor melalui Portal IASC OJK (https://iasc.ojk.go.id).',
            '3. Laporkan nomor rekening penipu awal ke https://cekrekening.id dan buat laporan STPL di SPKT Kepolisian terdekat.',
        ];

        return self::buildResponse(
            nodeId: $currentNodeId,
            userText: $cleaned,
            botMessages: $botMessages,
            actionCard: $actionCard,
            steps: $steps,
            entities: $entities,
            options: $resolvedCurrent['options'] ?? self::defaultFollowUpOptions(),
            intent: 'intent_fake_recovery_service',
            riskSummary: null
        );
    }

    /**
     * Handler Intent 14: Ucapan Terima Kasih / Penutup.
     *
     * @param array<string, mixed> $resolvedCurrent
     * @return array<string, mixed>
     */
    private static function handleGratitude(
        string $cleaned,
        string $currentNodeId,
        array $resolvedCurrent
    ): array {
        $botMessages = [
            'Sama-sama! Kami senang panduan ini dapat membantu Anda. Tetap tenang, simpan seluruh bukti dokumentasi Anda dengan baik, dan jangan ragu untuk kembali berkonsultasi di **Asisten Panduan Darurat Scam Gak?** kapan saja (siaga 24 jam).',
        ];

        return self::buildResponse(
            nodeId: $currentNodeId,
            userText: $cleaned,
            botMessages: $botMessages,
            actionCard: null,
            steps: null,
            entities: null,
            options: $resolvedCurrent['options'] ?? self::defaultFollowUpOptions(),
            intent: 'intent_gratitude',
            riskSummary: null
        );
    }

    /**
     * Handler Sub-Intent Gejala Perangkat Terinfeksi Malware / RAT APK.
     *
     * @param array<string, mixed>|null $entities
     * @return array<string, mixed>
     */
    private static function handleDeviceMalwareSymptoms(string $cleaned, ?array $entities): array
    {
        $targetNode = assistant_resolve_node('apk_emergency');

        $botMessages = [
            '🚨 **PERINGATAN DARURAT PERANGKAT:** Gejala **HP tiba-tiba panas sendiri, layar bergerak sendiri, muncul pop-up aneh, atau SMS terkirim sendiri** adalah tanda klasik ponsel Anda sedang dikendalikan dari jarak jauh oleh **Malware RAT (*Remote Access Trojan*) / File .APK Berbahaya** yang menyalahgunakan fitur *Accessibility Service* Android!',
            'Jangan tunggu semenit pun! Segera putus koneksi internet ponsel Anda sekarang juga dengan melakukan langkah penyelamatan berikut:',
        ];

        $steps = [
            '1. Nyalakan Mode Pesawat (Airplane Mode) dan matikan Wi-Fi SEKARANG JUGA untuk memutus kendali jarak jauh peretas seketika.',
            '2. Buka Pengaturan HP -> Aksesibilitas (Accessibility) & Admin Perangkat (Device Admin) -> Matikan izin aplikasi mencurigakan, lalu buka Pengaturan -> Aplikasi -> Hapus (Uninstall) aplikasi yang tidak dikenal.',
            '3. Gunakan HP lain yang bersih untuk segera menghubungi Call Center Bank guna memblokir sementara m-Banking dan mengganti seluruh PIN/password.',
            '4. Jika layar masih bergerak sendiri saat luring, lakukan Reset Pabrik (Factory Reset) setelah mencadangkan data penting.',
        ];

        return self::buildResponse(
            nodeId: 'apk_emergency',
            userText: $cleaned,
            botMessages: $botMessages,
            actionCard: $targetNode['action_card'] ?? null,
            steps: $steps,
            entities: $entities,
            options: $targetNode['options'] ?? [],
            intent: 'intent_apk_symptoms',
            riskSummary: null
        );
    }

    /**
     * Handler Darurat Primer 1: Transfer Uang ke Penipu.
     *
     * @param array<string, mixed>|null $entities
     * @return array<string, mixed>
     */
    private static function handleEmergencyTransfer(string $cleaned, string $lower, ?array $entities): array
    {
        $targetNodeId = self::detectBankNodeFromText($lower) ?? 'trf_emergency';
        $targetNode = assistant_resolve_node($targetNodeId);

        $empathy = 'Saya memahami Anda baru saja mentransfer dana ke pihak mencurigakan. Segera lakukan langkah darurat pemblokiran berikut:';
        $botMessages = array_merge([$empathy], $targetNode['bot_messages'] ?? []);

        $actionCard = $targetNode['action_card'] ?? [
            'title'    => 'Kontak Darurat Pemblokiran & Laporan Rekening',
            'contacts' => [
                [
                    'label' => 'Portal Lapor IASC OJK',
                    'value' => 'https://iasc.ojk.go.id',
                    'href'  => 'https://iasc.ojk.go.id',
                    'type'  => 'link',
                ],
                [
                    'label' => 'Satgas PASTI IASC OJK (Telepon 157)',
                    'value' => '157',
                    'href'  => 'tel:157',
                    'type'  => 'tel',
                ],
                [
                    'label' => 'WhatsApp Resmi Satgas OJK',
                    'value' => '081-157-157-157',
                    'href'  => 'tel:081157157157',
                    'type'  => 'tel',
                ],
                [
                    'label' => 'Portal Lapor CekRekening.id',
                    'value' => 'https://cekrekening.id',
                    'href'  => 'https://cekrekening.id',
                    'type'  => 'link',
                ],
            ],
            'note'     => 'Hubungi segera bank penerbit kartu/rekening Anda untuk pemblokiran transaksi.',
        ];

        $steps = $targetNode['steps'] ?? [
            '1. Segera hubungi call center bank yang Anda gunakan dan minta blokir rekening tujuan.',
            '2. Simpan semua bukti mutasi transfer dan riwayat percakapan.',
            '3. Laporkan nomor rekening penipu ke Portal IASC OJK (https://iasc.ojk.go.id), CekRekening.id, dan Kontak OJK 157.',
            '4. Buat laporan kepolisian (STPL) di kantor polisi terdekat.',
        ];

        return self::buildResponse(
            nodeId: $targetNodeId,
            userText: $cleaned,
            botMessages: $botMessages,
            actionCard: $actionCard,
            steps: $steps,
            entities: $entities,
            options: $targetNode['options'] ?? [],
            intent: 'intent_emergency_transfer',
            riskSummary: null
        );
    }

    /**
     * Handler Darurat Primer 2: Pemasangan File Malware .APK.
     *
     * @param array<string, mixed>|null $entities
     * @return array<string, mixed>
     */
    private static function handleEmergencyApk(string $cleaned, ?array $entities): array
    {
        $targetNode = assistant_resolve_node('apk_emergency');
        $empathy = 'Tetap tenang. Jika Anda mengunduh atau memasang file .APK mencurigakan, segera lakukan 3 tindakan darurat berikut secara berurutan:';
        $botMessages = array_merge([$empathy], $targetNode['bot_messages'] ?? []);

        return self::buildResponse(
            nodeId: 'apk_emergency',
            userText: $cleaned,
            botMessages: $botMessages,
            actionCard: $targetNode['action_card'] ?? null,
            steps: $targetNode['steps'] ?? [
                '1. Nyalakan Mode Pesawat (Airplane Mode) secepatnya untuk memutus koneksi internet dan jaringan seluler seketika.',
                '2. Buka Pengaturan HP -> Aplikasi -> Cari aplikasi yang baru dipasang -> Hapus (Uninstall).',
                '3. Gunakan HP lain untuk segera hubungi pihak bank dan ganti PIN/password m-banking.',
            ],
            entities: $entities,
            options: $targetNode['options'] ?? [],
            intent: 'intent_emergency_apk',
            riskSummary: null
        );
    }

    /**
     * Handler Darurat Primer 3: Kebocoran Kode OTP / PIN / Password.
     *
     * @param array<string, mixed>|null $entities
     * @return array<string, mixed>
     */
    private static function handleEmergencyOtp(string $cleaned, ?array $entities): array
    {
        $targetNode = assistant_resolve_node('otp_emergency');
        $empathy = 'Jangan panik. Jika Anda terlanjur membagikan kode OTP atau PIN, segera lakukan 3 tindakan penghentian akses berikut:';
        $botMessages = array_merge([$empathy], $targetNode['bot_messages'] ?? []);

        return self::buildResponse(
            nodeId: 'otp_emergency',
            userText: $cleaned,
            botMessages: $botMessages,
            actionCard: $targetNode['action_card'] ?? null,
            steps: $targetNode['steps'] ?? [
                '1. Segera ubah PIN atau kata sandi utama akun yang terdampak (aplikasi m-banking, e-wallet, email).',
                '2. Buka menu Pengaturan Keamanan pada aplikasi terkait -> Putus sesi perangkat lain (Log out all sessions).',
                '3. Hubungi Customer Service resmi penyedia layanan atau bank Anda untuk meminta pembekuan akun sementara.',
            ],
            entities: $entities,
            options: $targetNode['options'] ?? [],
            intent: 'intent_emergency_otp',
            riskSummary: null
        );
    }

    /**
     * Handler Edukasi Modus 9: Kerja Paruh Waktu / Freelance Like Video.
     *
     * @return array<string, mixed>
     */
    private static function handleModusJob(string $cleaned): array
    {
        $targetNode = assistant_resolve_node('modus_like');

        return self::buildResponse(
            nodeId: 'modus_like',
            userText: $cleaned,
            botMessages: $targetNode['bot_messages'] ?? [],
            actionCard: [
                'title'    => 'Kontak Bantuan & Pelaporan Modus Freelance',
                'contacts' => [
                    [
                        'label' => 'Satgas PASTI IASC OJK (Telepon 157)',
                        'value' => '157',
                        'href'  => 'tel:157',
                        'type'  => 'tel',
                    ],
                    [
                        'label' => 'Portal Lapor CekRekening.id',
                        'value' => 'https://cekrekening.id',
                        'href'  => 'https://cekrekening.id',
                        'type'  => 'link',
                    ],
                ],
                'note'     => 'Pekerjaan resmi tidak pernah meminta deposit uang dari pekerja.',
            ],
            steps: [
                '1. Hentikan setoran uang apa pun dan jangan percaya alasan komisi tertahan.',
                '2. Simpan semua riwayat percakapan Telegram/WhatsApp dan bukti transfer.',
                '3. Jika sudah mentransfer deposit, segera hubungi bank Anda untuk pemblokiran darurat.',
            ],
            entities: null,
            options: $targetNode['options'] ?? [],
            intent: 'intent_modus_like',
            riskSummary: null
        );
    }

    /**
     * Handler Edukasi Modus 10: Undian & Hadiah Palsu.
     *
     * @return array<string, mixed>
     */
    private static function handleModusLottery(string $cleaned): array
    {
        $targetNode = assistant_resolve_node('modus_undian');

        return self::buildResponse(
            nodeId: 'modus_undian',
            userText: $cleaned,
            botMessages: $targetNode['bot_messages'] ?? [],
            actionCard: [
                'title'    => 'Kontak Verifikasi & Pengaduan Undian',
                'contacts' => [
                    [
                        'label' => 'Satgas PASTI IASC OJK (Telepon 157)',
                        'value' => '157',
                        'href'  => 'tel:157',
                        'type'  => 'tel',
                    ],
                    [
                        'label' => 'Portal Lapor CekRekening.id',
                        'value' => 'https://cekrekening.id',
                        'href'  => 'https://cekrekening.id',
                        'type'  => 'link',
                    ],
                ],
                'note'     => 'Pajak undian resmi dipotong langsung dari hadiah atau ditanggung penyelenggara.',
            ],
            steps: [
                '1. Jangan pernah mentransfer uang dengan alasan pajak hadiah atau biaya administrasi.',
                '2. Abaikan pesan atau nomor pengirim yang mengatasnamakan undian tersebut.',
                '3. Verifikasi ke situs resmi penyelenggara undian melalui nomor telepon resmi perusahaan.',
            ],
            entities: null,
            options: $targetNode['options'] ?? [],
            intent: 'intent_modus_undian',
            riskSummary: null
        );
    }

    /**
     * Handler Intent 15: Konsultasi Umum / Pertanyaan Percakapan Kontekstual.
     *
     * @param array<string, mixed> $resolvedCurrent
     * @return array<string, mixed>
     */
    private static function handleGeneralConsultation(
        string $cleaned,
        string $currentNodeId,
        array $resolvedCurrent
    ): array {
        if (in_array($currentNodeId, self::BANK_NODES, true)) {
            $actionCard = self::buildContextualActionCard(
                $currentNodeId,
                $resolvedCurrent,
                'Kontak Bantuan Darurat Perbankan & OJK'
            );

            $botMessages = [
                'Saya mencatat kendala yang Anda sampaikan terkait penanganan transfer dana ini. Dalam situasi darurat perbankan, kunci utamanya adalah **mengamankan bukti tangkapan layar (screenshot)** dan memastikan laporan Anda tercatat di **Call Center Bank** serta **Portal IASC OJK (https://iasc.ojk.go.id)**.',
                'Jika Anda mengalami kendala spesifik (seperti nomor pelaku tidak aktif, call center sibuk, atau ingin tahu syarat lapor polisi STPL), silakan ketik detailnya atau gunakan kontak resmi di bawah:',
            ];

            $steps = [
                '1. Amankan seluruh bukti chat, profil nomor pelaku, dan struk mutasi transfer.',
                '2. Hubungi Call Center Bank Anda atau gunakan fitur blokir sementara di aplikasi m-Banking.',
                '3. Laporkan nomor rekening tujuan ke https://iasc.ojk.go.id dan https://cekrekening.id.',
                '4. Urus Surat Tanda Penerimaan Laporan (STPL) di SPKT Kepolisian terdekat.',
            ];

            return self::buildResponse(
                nodeId: $currentNodeId,
                userText: $cleaned,
                botMessages: $botMessages,
                actionCard: $actionCard,
                steps: $steps,
                entities: null,
                options: $resolvedCurrent['options'] ?? self::defaultFollowUpOptions(),
                intent: 'intent_general_consultation',
                riskSummary: null
            );
        }

        if ($currentNodeId === 'apk_emergency') {
            return self::buildResponse(
                nodeId: 'apk_emergency',
                userText: $cleaned,
                botMessages: [
                    'Terkait penanganan infeksi file .APK berbahaya, pastikan **Mode Pesawat (Airplane Mode)** tetap menyala sampai aplikasi mencurigakan benar-benar berhasil dihapus dari menu Pengaturan Aplikasi dan Admin Perangkat.',
                    'Gunakan perangkat lain yang bersih untuk menghubungi pihak bank dan mengganti seluruh PIN/password m-Banking Anda.',
                ],
                actionCard: $resolvedCurrent['action_card'] ?? null,
                steps: $resolvedCurrent['steps'] ?? null,
                entities: null,
                options: $resolvedCurrent['options'] ?? [],
                intent: 'intent_general_consultation',
                riskSummary: null
            );
        }

        if ($currentNodeId === 'otp_emergency') {
            return self::buildResponse(
                nodeId: 'otp_emergency',
                userText: $cleaned,
                botMessages: [
                    'Terkait kebocoran kode OTP atau PIN, langkah terpenting adalah **segera mengubah PIN/password**, memilih fitur **Keluar dari semua perangkat lain (Log out all sessions)**, dan meminta Customer Service bank membekukan akses akun sementara.',
                ],
                actionCard: $resolvedCurrent['action_card'] ?? null,
                steps: $resolvedCurrent['steps'] ?? null,
                entities: null,
                options: $resolvedCurrent['options'] ?? [],
                intent: 'intent_general_consultation',
                riskSummary: null
            );
        }

        return self::buildResponse(
            nodeId: $currentNodeId,
            userText: $cleaned,
            botMessages: [
                'Halo! Saya Asisten Panduan Darurat Scam Gak?. Agar saya dapat memberikan langkah penyelamatan yang paling tepat untuk kendala Anda, apakah situasi yang Anda alami berkaitan dengan **transfer uang ke penipu**, **file .APK berbahaya**, **kebocoran kode OTP/PIN**, atau **modus penipuan lainnya**? Silakan ceritakan lebih spesifik atau pilih opsi di bawah:',
            ],
            actionCard: null,
            steps: null,
            entities: null,
            options: $resolvedCurrent['options'] ?? [],
            intent: 'intent_general_consultation',
            riskSummary: null
        );
    }

    /**
     * Menganalisis pesan tempelan (In-Chat Scoring & Entity Analysis) atau mengembalikan fallback benign.
     *
     * @param array<string, mixed> $resolvedCurrent
     * @param array<string, mixed> $entities
     * @return array<string, mixed>
     */
    private static function buildPastedMessageAnalysis(
        string $cleaned,
        string $lower,
        string $currentNodeId,
        array $resolvedCurrent,
        array $entities
    ): array {
        $hasEntities = !empty($entities['has_entities']);
        $norm = self::normalizeColloquial($lower);

        $rules = class_exists(\App\Models\RedFlag::class)
            ? \App\Models\RedFlag::active()
            : (function_exists('config') ? config('rules') : []);

        $warnAt = 30;
        $dangerAt = 60;
        if (function_exists('config')) {
            $appCfg = config('app');
            if (is_array($appCfg)) {
                $warnAt = (int) ($appCfg['threshold_warn'] ?? 30);
                $dangerAt = (int) ($appCfg['threshold_danger'] ?? 60);
            }
        }

        $scoring = new Scoring($rules, $warnAt, $dangerAt);
        $scoreResult = $scoring->analyze($cleaned);

        if ($scoreResult['score'] > 0 || $hasEntities) {
            $botMessages = [];

            if ($scoreResult['score'] >= $dangerAt) {
                $botMessages[] = "⚠️ **Peringatan Risiko Tinggi!** Pesan yang Anda tempelkan memiliki indikasi kuat penipuan (Skor Risiko: {$scoreResult['score']}/100).";
            } elseif ($scoreResult['score'] >= $warnAt) {
                $botMessages[] = "⚠️ **Perhatian Risiko Sedang!** Pesan yang Anda tempelkan memiliki indikasi mencurigakan (Skor Risiko: {$scoreResult['score']}/100).";
            } elseif ($scoreResult['score'] > 0) {
                $botMessages[] = "ℹ️ **Perhatian:** Pesan ini memiliki skor risiko ({$scoreResult['score']}/100). Tetap waspada terhadap instruksi yang meminta data pribadi atau transfer uang.";
            } else {
                $botMessages[] = "ℹ️ **Belum ditemukan tanda scam** yang mencurigakan pada isi pesan ini (Skor: 0/100). Namun tetap berhati-hati jika ada entitas atau instruksi yang meragukan.";
            }

            if (!empty($scoreResult['flags'])) {
                $flagLabels = array_unique(array_column(array_slice($scoreResult['flags'], 0, 3), 'label'));
                $botMessages[] = 'Tanda bahaya yang terdeteksi: ' . implode(', ', $flagLabels) . '.';
            }

            if (!empty($scoreResult['modus_label'])) {
                $botMessages[] = "Indikasi modus: **{$scoreResult['modus_label']}**.";
            }

            if (!empty($entities['accounts'])) {
                $botMessages[] = 'Nomor rekening terdeteksi pada pesan. Periksa nomor rekening tersebut di portal resmi CekRekening.id sebelum melakukan transfer.';
            }

            if (!empty($entities['urls'])) {
                $botMessages[] = 'Tautan situs web terdeteksi. Jangan mengklik tautan atau mengisi data pribadi sensitif.';
            }

            $targetNodeId = 'modus_menu';
            if (self::matchesLottery($lower, $norm)) {
                $targetNodeId = 'modus_undian';
            } elseif (self::matchesJob($lower, $norm)) {
                $targetNodeId = 'modus_like';
            } elseif (self::matchesApk($lower, $norm)) {
                $targetNodeId = 'apk_emergency';
            }

            $actionCard = [
                'title'    => 'Verifikasi Legalitas & Lapor Mandiri',
                'contacts' => [
                    [
                        'label' => 'Portal Lapor CekRekening.id',
                        'value' => 'https://cekrekening.id',
                        'href'  => 'https://cekrekening.id',
                        'type'  => 'link',
                    ],
                    [
                        'label' => 'Satgas PASTI IASC OJK (Telepon 157)',
                        'value' => '157',
                        'href'  => 'tel:157',
                        'type'  => 'tel',
                    ],
                    [
                        'label' => 'WhatsApp Resmi Satgas OJK',
                        'value' => '081-157-157-157',
                        'href'  => 'tel:081157157157',
                        'type'  => 'tel',
                    ],
                ],
                'note'     => 'Jangan mentransfer dana atau memberikan data pribadi ke pihak yang mencurigakan.',
            ];

            $steps = !empty($scoreResult['modus_steps']) ? $scoreResult['modus_steps'] : [
                '1. Jangan menuruti instruksi pada pesan tersebut (jangan klik tautan, jangan transfer uang, jangan berikan OTP).',
                '2. Laporkan nomor rekening atau nomor pengirim ke portal CekRekening.id dan Kontak OJK 157.',
                '3. Blokir nomor pengirim di ponsel Anda.',
            ];

            $options = [
                [
                    'id'    => 'to_trf',
                    'label' => 'Saya Terlanjur Transfer Uang',
                    'desc'  => 'Panduan blokir rekening darurat.',
                    'icon'  => 'credit-card',
                    'next'  => 'trf_emergency',
                ],
                [
                    'id'    => 'to_apk',
                    'label' => 'Saya Terlanjur Pasang File APK',
                    'desc'  => 'Langkah pengamanan ponsel malware.',
                    'icon'  => 'file',
                    'next'  => 'apk_emergency',
                ],
                [
                    'id'    => 'to_modus',
                    'label' => 'Pelajari Modus Penipuan Lain',
                    'desc'  => 'Katalog modus & pola penipuan.',
                    'icon'  => 'help',
                    'next'  => 'modus_menu',
                ],
                [
                    'id'    => 'back_root',
                    'label' => 'Kembali ke Menu Utama',
                    'desc'  => 'Pilih kondisi darurat lain.',
                    'icon'  => 'arrow-left',
                    'next'  => 'root',
                ],
            ];

            return self::buildResponse(
                nodeId: $targetNodeId,
                userText: $cleaned,
                botMessages: $botMessages,
                actionCard: $actionCard,
                steps: $steps,
                entities: $entities,
                options: $options,
                intent: 'intent_pasted_scam',
                riskSummary: [
                    'score'       => $scoreResult['score'],
                    'level'       => $scoreResult['level'] ?? 'low',
                    'modus_label' => $scoreResult['modus_label'] ?? null,
                ]
            );
        }

        // Fallback Objektif: Teks Percakapan Biasa Tanpa Tanda Scam
        return self::buildResponse(
            nodeId: $currentNodeId,
            userText: $cleaned,
            botMessages: [
                'ℹ️ **Belum ditemukan tanda scam** pada teks ini (Skor Risiko: 0/100). Pesan ini tampak seperti percakapan biasa tanpa indikasi penipuan.',
                'Jika ada hal lain yang Anda rasa mencurigakan atau ingin dikonsultasikan, ceritakan lebih lanjut atau pilih opsi cepat di bawah:',
            ],
            actionCard: null,
            steps: null,
            entities: null,
            options: $resolvedCurrent['options'] ?? [],
            intent: 'intent_benign',
            riskSummary: [
                'score'       => 0,
                'level'       => 'low',
                'modus_label' => null,
            ]
        );
    }

    /**
     * Mendeteksi node bank spesifik dari teks pengguna.
     */
    private static function detectBankNodeFromText(string $lower): ?string
    {
        if (preg_match('/\b(?:bca|klikbca|mybca|halo\s*bca)\b/iu', $lower)) {
            return 'trf_bca';
        }
        if (preg_match('/\b(?:mandiri|livin|mandiri\s*call)\b/iu', $lower)) {
            return 'trf_mandiri';
        }
        if (preg_match('/\b(?:bri|brimo|contact\s*bri)\b/iu', $lower)) {
            return 'trf_bri';
        }
        if (preg_match('/\b(?:bni|bni\s*call|bni\s*mobile|wondr)\b/iu', $lower)) {
            return 'trf_bni';
        }
        if (preg_match('/\b(?:bsi|bank\s*syariah\s*indonesia|byond|bsi\s*mobile|bsi\s*call)\b/iu', $lower)) {
            return 'trf_bsi';
        }
        return null;
    }

    /**
     * Membangun Action Card kontekstual yang mempertahankan kontak bank saat ini
     * sekaligus menambahkan Portal IASC OJK & CekRekening.id bila belum ada.
     *
     * @param array<string, mixed> $nodeData
     * @return array<string, mixed>
     */
    private static function buildContextualActionCard(string $nodeId, array $nodeData, string $defaultTitle): array
    {
        $existingCard = $nodeData['action_card'] ?? null;
        $contacts = [];
        if (is_array($existingCard) && !empty($existingCard['contacts']) && is_array($existingCard['contacts'])) {
            $contacts = $existingCard['contacts'];
        }

        $hasIascPortal = false;
        $hasOjk157 = false;
        $hasCekRekening = false;

        foreach ($contacts as $c) {
            $href = (string) ($c['href'] ?? '');
            $val = (string) ($c['value'] ?? '');
            if (str_contains($href, 'iasc.ojk.go.id') || str_contains($val, 'iasc.ojk.go.id')) {
                $hasIascPortal = true;
            }
            if ($href === 'tel:157' || $val === '157') {
                $hasOjk157 = true;
            }
            if (str_contains($href, 'cekrekening.id') || str_contains($val, 'cekrekening.id')) {
                $hasCekRekening = true;
            }
        }

        if (!$hasIascPortal) {
            $contacts[] = [
                'label' => 'Portal Pelaporan IASC OJK',
                'value' => 'https://iasc.ojk.go.id',
                'href'  => 'https://iasc.ojk.go.id',
                'type'  => 'link',
            ];
        }
        if (!$hasOjk157) {
            $contacts[] = [
                'label' => 'Kontak OJK 157 (Bebas Pulsa)',
                'value' => '157',
                'href'  => 'tel:157',
                'type'  => 'tel',
            ];
        }
        if (!$hasCekRekening) {
            $contacts[] = [
                'label' => 'Portal Lapor CekRekening.id',
                'value' => 'https://cekrekening.id',
                'href'  => 'https://cekrekening.id',
                'type'  => 'link',
            ];
        }

        $title = is_array($existingCard) && !empty($existingCard['title'])
            ? (string) $existingCard['title']
            : $defaultTitle;

        $note = is_array($existingCard) && !empty($existingCard['note'])
            ? (string) $existingCard['note']
            : 'Pelaporan rekening pelaku ke Bank dan IASC OJK tetap diproses meskipun nomor HP penipu sudah tidak aktif.';

        return [
            'title'    => $title,
            'contacts' => $contacts,
            'note'     => $note,
        ];
    }

    /**
     * Opsi navigasi default untuk tindak lanjut percakapan.
     *
     * @return list<array<string, string>>
     */
    private static function defaultFollowUpOptions(): array
    {
        return [
            [
                'id'    => 'to_trf',
                'label' => 'Panduan Blokir Rekening Bank',
                'desc'  => 'Daftar nomor darurat call center bank.',
                'icon'  => 'credit-card',
                'next'  => 'trf_emergency',
            ],
            [
                'id'    => 'to_apk',
                'label' => 'Darurat Malware File .APK',
                'desc'  => 'Langkah isolasi HP yang terinfeksi.',
                'icon'  => 'file',
                'next'  => 'apk_emergency',
            ],
            [
                'id'    => 'to_otp',
                'label' => 'Darurat Kode OTP / PIN Bocor',
                'desc'  => 'Pengamanan akun & pemutusan sesi.',
                'icon'  => 'lock',
                'next'  => 'otp_emergency',
            ],
            [
                'id'    => 'back_root',
                'label' => 'Kembali ke Menu Utama',
                'desc'  => 'Pilih kondisi darurat lain.',
                'icon'  => 'arrow-left',
                'next'  => 'root',
            ],
        ];
    }

    /**
     * Membangun payload respons terpadu yang menyertakan baik 'id' maupun 'node_id',
     * 'bot_messages' maupun 'bot_bubbles', 'entities' maupun 'extracted_entities', dll.
     *
     * @param list<string> $botMessages
     * @param array<string, mixed>|null $actionCard
     * @param list<string>|null $steps
     * @param array<string, mixed>|null $entities
     * @param list<array<string, string>> $options
     * @param array<string, mixed>|null $riskSummary
     * @return array<string, mixed>
     */
    private static function buildResponse(
        string $nodeId,
        string $userText,
        array $botMessages,
        ?array $actionCard,
        ?array $steps,
        ?array $entities,
        array $options,
        string $intent,
        ?array $riskSummary
    ): array {
        $resolvedNode = assistant_resolve_node($nodeId);
        $canonicalId = (string) ($resolvedNode['id'] ?? ($nodeId !== '' ? $nodeId : 'root'));
        $title = (string) ($resolvedNode['title'] ?? 'Asisten Panduan Darurat');
        $badge = isset($resolvedNode['badge']) ? (string) $resolvedNode['badge'] : null;
        $contacts = is_array($actionCard) && isset($actionCard['contacts']) && is_array($actionCard['contacts'])
            ? $actionCard['contacts']
            : [];

        return [
            'id'                 => $canonicalId,
            'node_id'            => $canonicalId,
            'title'              => $title,
            'badge'              => $badge,
            'intent'             => $intent,
            'ai_takeover'        => false,
            'takeover_reason'    => null,
            'detected_intents'   => [],
            'case_facts'         => null,
            'user_text'          => $userText,
            'bot_messages'       => $botMessages,
            'bot_bubbles'        => $botMessages,
            'action_card'        => $actionCard,
            'contacts'           => $contacts,
            'steps'              => $steps,
            'entities'           => $entities,
            'extracted_entities' => $entities,
            'risk_summary'       => $riskSummary,
            'options'            => $options,
        ];
    }
}
