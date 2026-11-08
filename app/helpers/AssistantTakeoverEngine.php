<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Mesin AI Takeover Otomatis Kasus Kompleks (AssistantTakeoverEngine)
 *
 * Modul dalam (Deep Module) 100% Built-In yang aktif secara otomatis di sisi server
 * tanpa memerlukan konfigurasi chrome://flags atau ketergantungan API eksternal wajib.
 *
 * Kapabilitas utama:
 * 1. Deteksi Otomatis Kasus Kompleks (`shouldTakeover()`):
 *    - Kondisi A (Krisis Majemuk / Multi-Intent): Pesan pengguna memicu >= 2 sinyal
 *      krisis/kendala berbeda secara bersamaan (contoh: OTP bocor + saldo BCA terkuras
 *      5 juta + nomor penipu tidak bisa dihubungi, atau Ibu instal APK + WA dibajak).
 *    - Kondisi B (Kendala Lanjutan di Dalam Simpul Darurat Aktif): Pengguna sedang berada
 *      di simpul darurat aktif (otp_emergency, apk_emergency, trf_bca, dsb.) dan melaporkan
 *      hambatan sekunder (WA Satgas OJK tidak bisa dihubungi, call center sibuk, STPL, dll.).
 *    - Kondisi C (Narasi Panjang / Kasus Kompleks Tak Terstruktur): Pesan narasi panjang
 *      (>= 12 kata) yang memerlukan sintesis fakta dan langkah penyelamatan terpadu.
 * 2. Ekstraksi Fakta & Entitas Kasus (`extractCaseFacts()`):
 *    - Mengenali nama bank spesifik (BCA, Mandiri, BRI, BNI, BSI), E-Wallet (DANA, GoPay,
 *      OVO, ShopeePay, LinkAja), platform (WhatsApp, Instagram, Telegram, TikTok, YouTube),
 *      regulator (OJK 157, Satgas PASTI, IASC, Komdigi, Polri), serta nominal kerugian Rupiah.
 * 3. Sintesis Respons Multi-Lapis Terprioritas (`synthesizeTakeoverResponse()`):
 *    - Menyusun gelembung diagnosis kasus empatik, menggabungkan panduan penanganan
 *      tanpa redundansi berdasarkan urutan urgensi keselamatan dana/perangkat,
 *      serta menggabungkan langkah prioritas (maks. 5 langkah) dan kontak darurat resmi.
 *
 * Catatan: seluruh sintesis berbasis aturan (rule-based) di PHP, tanpa LLM/API eksternal.
 */
final class AssistantTakeoverEngine
{
    /**
     * Daftar simpul darurat aktif untuk deteksi pergeseran konteks (Condition B).
     *
     * @var list<string>
     */
    private const ACTIVE_EMERGENCY_NODES = [
        'otp_emergency',
        'apk_emergency',
        'trf_bca',
        'trf_mandiri',
        'trf_bri',
        'trf_bni',
        'trf_bsi',
        'trf_other',
        'trf_emergency',
    ];

    /**
     * Daftar intent kendala lanjutan / tindak lanjut yang memicu AI Takeover
     * saat pengguna sedang berada di dalam simpul darurat aktif.
     *
     * @var list<string>
     */
    private const FOLLOW_UP_OBSTACLE_INTENTS = [
        'intent_ojk_regulator_contact',
        'intent_unreachable_contact',
        'intent_recovery_chance',
        'intent_police_report',
        'intent_next_steps',
        'intent_ktp_leak',
        'intent_ewallet_dispute',
        'intent_fake_recovery_service',
        'intent_check_account_number',
        'intent_general_consultation',
    ];

    /**
     * Peta keluarga sinyal krisis untuk membedakan kasus majemuk sejati (multi-domain)
     * dari variasi kalimat dalam satu domain yang sama.
     *
     * @var array<string, string>
     */
    private const INTENT_FAMILY_MAP = [
        'intent_emergency_apk'         => 'family_apk',
        'intent_apk_symptoms'          => 'family_apk',
        'intent_emergency_otp'         => 'family_otp',
        'intent_emergency_transfer'    => 'family_transfer',
        'intent_ewallet_dispute'       => 'family_transfer',
        'intent_account_hijack'        => 'family_hijack',
        'intent_advance_fee'           => 'family_advance_fee',
        'intent_modus_like'            => 'family_advance_fee',
        'intent_ojk_regulator_contact' => 'family_ojk',
        'intent_unreachable_contact'   => 'family_unreachable',
        'intent_ktp_leak'              => 'family_ktp',
        'intent_pinjol_terror'         => 'family_pinjol',
        'intent_extortion_romance'     => 'family_extortion',
        'intent_shopping_cod'          => 'family_shopping',
        'intent_fake_recovery_service' => 'family_fake_hacker',
        'intent_police_report'         => 'family_police_recovery',
        'intent_recovery_chance'       => 'family_police_recovery',
        'intent_next_steps'            => 'family_police_recovery',
        'intent_check_account_number'  => 'family_police_recovery',
        'intent_modus_undian'          => 'family_lottery',
    ];

    /**
     * Mendeteksi seluruh sinyal intent krisis dan kendala yang muncul secara simultan
     * di dalam pesan pengguna, diurutkan berdasarkan prioritas penyelamatan.
     *
     * @param array<string, mixed>|null $entities
     * @return list<string>
     */
    public static function detectAllSignals(string $lower, string $norm, ?array $entities = null): array
    {
        $signals = [];

        // 1. Malware File .APK & Gejala Penyadapan Perangkat (RAT) — Prioritas Tertinggi
        $hasApkSymptoms = (bool) preg_match(
            '/(?:hp|ponsel|layar)(?:\s+saya)?\s+(?:tiba\s*tiba\s+)?(?:panas\s+sendiri|gerak\s+sendiri|berkedip\s+sendiri|terkontrol\s+sendiri)|\b(?:layar\s+gerak\s+sendiri|hp\s+panas\s+sendiri|sms\s+terkirim\s+sendiri|muncul\s+pop\s*up\s+sendiri|baterai\s+cepat\s+kuras)\b/iu',
            $norm
        );
        $hasApkFile = (bool) preg_match(
            '/(?:(?:file\s+)?(?:\.apk|\bapk\b)|undangan(?:\s+pernikahan|\s+nikah)?|surat\s+tilang|foto\s+paket|resi\s+kurir|pps\s+pemilu|tagihan\s+pln|aksesibilitas|aplikasi\s+tidak\s+dikenal|file\s+berbahaya|instal\s+aplikasi|instal\s+file|pasang\s+aplikasi|pasang\s+file)/iu',
            $lower
        );
        if ($hasApkSymptoms && !$hasApkFile) {
            $signals[] = 'intent_apk_symptoms';
        } elseif ($hasApkFile || $hasApkSymptoms) {
            $signals[] = 'intent_emergency_apk';
        }

        // 2. Kebocoran Kode OTP / PIN / Password / CVV / Link Phishing
        $hasOtp = (bool) preg_match(
            '/(?:\b(?:otp|kode\s+otp)\b|kode\s+verifikasi|kode\s+rahasia|kode\s+6\s+digit|kode\s+sms|\bpin\b|password|kata\s+sandi|kasih\s+kode|berikan\s+kode|sebutkan\s+kode|\bcvv\b|3\s+angka\s+belakang\s+kartu|klik\s+link\s+phis(?:h)?ing|isi\s+form\s+link)/iu',
            $lower
        );
        if ($hasOtp) {
            $signals[] = 'intent_emergency_otp';
        }

        // 3. Penipuan Tugas Like / Saldo Investasi Tertahan / Advance-Fee (Bayar Pajak/Deposit Lagi)
        $hasLottery = (bool) preg_match(
            '/\b(?:undian|menang\s+undian|hadiah|pajak\s+hadiah|pajak\s+pemenang|klaim\s+hadiah|pemenang\s+undian|gebyar|tebus\s+murah|giveaway)\b/iu',
            $lower
        );
        $hasAdvanceFee = !$hasLottery && (
            (bool) preg_match(
                '/\b(?:tidak\s+bisa\s+withdraw|gagal\s+withdraw|saldo\s+investasi\s+tertahan|saldo\s+tertahan|deposit\s+tertahan|disuruh\s+top\s*up\s+lagi|disuruh\s+transfer\s+lagi|skor\s+kredit\s+kurang|akun\s+dibekukan\s+sistem|investasi\s+bodong|trading\s+palsu|grup\s+telegram\s+investasi)\b/iu',
                $norm
            )
            || (bool) preg_match('/(?:withdraw|pencairan|tarik\s+saldo)\s+(?:tertahan|tidak\s+bisa|harus\s+bayar|disuruh\s+bayar)/iu', $norm)
            || (bool) preg_match('/disuruh\s+bayar\s+(?:pajak|biaya\s+admin|deposit)(?:\s+lagi)?(?!\s+hadiah|\s+undian)/iu', $norm)
        );
        $hasJobTask = (bool) preg_match(
            '/\b(?:freelance|komisi|like\s+video|like\s+youtube|tugas\s+youtube|tugas\s+tiktok|follow\s+tiktok|tugas\s+like|tugas\s+berbayar|misi\s+top\s*up|paruh\s+waktu|deposit\s+tugas|review\s+google\s+maps)\b/iu',
            $lower
        );

        // 4. Teror Pinjol & Pemerasan VCS (dicek sebelum transfer agar kata "ditransfer pinjol" / "transfer tebusan" tidak salah masuk transfer murni)
        $hasPinjol = (bool) preg_match(
            '/\b(?:pinjol|pinjaman\s+online|debt\s*collector|diteror\s+dc|diteror\s+pinjol|sebar\s+data|diancam\s+sebar\s+kontak|tiba\s*tiba\s+ditransfer|jebakan\s+pinjol)\b/iu',
            $norm
        ) || (bool) preg_match('/\btidak\s+pernah\s+(?:pinjam|mengajukan\s+pinjaman)\b/iu', $norm);

        $hasExtortion = !$hasPinjol && (
            (bool) preg_match(
                '/\b(?:vcs|video\s+call\s+sex|diperas|pemerasan|uang\s+tutup\s+mulut|love\s+scam|romance\s+scam|pacar\s+online|tertahan\s+bea\s+cukai)\b/iu',
                $norm
            ) || (bool) preg_match('/(?:diancam|ancaman)\s+sebar\s+(?:video|foto|rekaman)/iu', $norm)
        );

        // 5. Langkah Lanjutan / Peluang Uang Kembali / Lapor Polisi
        $hasNextSteps = (bool) preg_match(
            '/(?:sudah|telah)\s+(?:telepon|hubungi|lapor|melapor)(?:\s+ke)?\s+(?:bank|halo\s*bca|mandiri|bri|bni|bsi|ojk|cs|call\s*center)|(?:sudah|telah)\s+(?:blokir|memblokir|bekukan)\s+(?:rekening|kartu|akun|m-?banking)|\b(?:terus\s+bagaimana|terus\s+harus\s+bagaimana|lalu\s+bagaimana|langkah\s+selanjutnya|setelah\s+itu\s+apa|harus\s+ngapain\s+lagi|apa\s+lagi\s+yang\s+harus)\b/iu',
            $norm
        );
        $hasRecoveryChance = (bool) preg_match(
            '/(?:uang|dana|saldo)(?:nya|\s+saya|\s+kami|\s+yang\s+sudah\s+ditransfer)?\s+(?:masih\s+)?(?:bisa|dapat|mungkin)\s+(?:kembali|balik|ditarik|dicairkan|direfund|diambil|diselamatkan)|\b(?:bisa\s+balik|bisa\s+kembali|bisa\s+direfund|uang\s+kembali|dana\s+kembali|peluang\s+(?:uang|dana|saldo)|(?:berapa\s+lama|kapan)\s+(?:proses\s+bank|uang(?:\s+saya)?\s+kembali|dana\s+kembali|investigasi\s+bank))\b/iu',
            $norm
        );
        $hasPoliceReport = (bool) preg_match(
            '/\b(?:lapor\s+polisi|laporan\s+polisi|laporan\s+kepolisian|lapor\s+ke\s+polisi|stpl|spkt|ke\s+polsek|ke\s+polres|ke\s+polda|syarat\s+lapor|biaya\s+lapor\s+polisi|bawa\s+apa\s+saja\s+ke\s+polisi)\b/iu',
            $norm
        );

        $hasShoppingCod = (bool) preg_match(
            '/\b(?:ketipu\s+belanja|ketipu\s+olshop|belanja\s+online|belanja\s+di\s+instagram|belanja\s+di\s+tiktok|belanja\s+di\s+facebook|penjual\s+hilang|penjual\s+menghilang|barang\s+tidak\s+dikirim|paket\s+cod|cod\s+fiktif|transaksi\s+di\s+luar\s+aplikasi)\b/iu',
            $norm
        );

        // 6. Transfer Dana Darurat / Saldo Bank Terkuras
        $hasTransfer = (bool) preg_match(
            '/(?:(?:baru(?:\s+saja)?|terlanjur|sudah)\s+(?:transfer|mentransfer|kirim\s+uang|bayar)|(?:saldo|uang|dana|rekening)(?:\s+(?:saya|kami|bca|mandiri|bri|bni|bsi|bank|tabungan)){0,3}\s+(?:hilang|berkurang|terkuras|dikuras|dibobol|habis|lenyap|terpotong)|ketipu\s+transfer|transfer\s+ke\s+(?:rekening\s+)?penipu|qris\s+palsu|scan\s+qris)/iu',
            $norm
        );
        // Hindari menandai premis "dana yang sudah ditransfer masih bisa kembali", "bayar paket cod", atau "kalau tidak transfer" sebagai sinyal transfer kedua
        if ($hasTransfer && !$hasExtortion && !$hasPinjol && !$hasRecoveryChance && !$hasNextSteps && !$hasAdvanceFee && !$hasShoppingCod) {
            $signals[] = 'intent_emergency_transfer';
        } elseif (
            !$hasExtortion && !$hasPinjol && !$hasRecoveryChance && !$hasNextSteps && !$hasAdvanceFee
            && (bool) preg_match('/\b(?:saldo|rekening)\s+(?:bca|mandiri|bri|bni|bsi)(?:\s+saya)?\s+(?:terkuras|dikuras|hilang|berkurang|dibobol)\b/iu', $norm)
        ) {
            $signals[] = 'intent_emergency_transfer';
        }

        // 7. Sengketa E-Wallet (DANA, GoPay, OVO, ShopeePay, LinkAja)
        $hasEwallet = (
            (bool) preg_match('/\b(?:dana\s+protection|diana|gopay|ovo|shopeepay|linkaja|e-?wallet|dompet\s+digital|saldo\s+dana|akun\s+dana|aplikasi\s+dana|cs\s+dana|call\s+center\s+dana)\b/iu', $norm)
            && (bool) preg_match('/\b(?:hilang|dikuras|terkuras|berkurang|terpotong|dibobol|diretas|diambil\s+alih|jaminan\s+saldo|klaim|proteksi|diana|cs|customer\s+service|call\s+center|lapor|sengketa|tidak\s+dikenal|bekukan|blokir)\b/iu', $norm)
            && !preg_match('/\b(?:saya|aku)\s+(?:baru(?:\s+saja)?|terlanjur)\s+transfer\s+lewat\s+dana\b/iu', $norm)
        );
        if ($hasEwallet) {
            $signals[] = 'intent_ewallet_dispute';
        }

        if ($hasAdvanceFee) {
            $signals[] = 'intent_advance_fee';
        }
        if ($hasJobTask && !$hasAdvanceFee) {
            $signals[] = 'intent_modus_like';
        }

        // 8. Pembajakan Akun WhatsApp / Instagram / Media Sosial
        $hasAccountHijack = (bool) preg_match(
            '/(?:akun\s+)?(?:whatsapp|instagram|telegram|facebook|sosmed|media\s+sosial)(?:\s+(?:saya|nya|ibu|bapak|orang\s+tua|kami))?\s+(?:dibajak|diretas|kena\s+hack|diambil\s+alih|keluar\s+sendiri)/iu',
            $norm
        )
            || (bool) preg_match('/\b(?:whatsapp\s+dibajak|whatsapp\s+diretas|instagram\s+dibajak|instagram\s+diretas|akun\s+diambil\s+alih)\b/iu', $norm)
            || (bool) preg_match('/(?:dipakai|digunakan| untuk)\s+(?:minjam|pinjam|meminjam)\s+uang\s+(?:ke\s+teman|ke\s+kontak|ke\s+keluarga|ke\s+saudara|ke\s+grup)/iu', $norm);
        if ($hasAccountHijack) {
            $signals[] = 'intent_account_hijack';
        }

        // 9. Anggota Keluarga / Orang Tua Menjadi Korban
        $hasFamilyVictim = (bool) preg_match(
            '/\b(?:orang\s+tua|ibu|mama|mamah|bunda|bapak|ayah|papa|papah|nenek|kakek|suami|istri|anak|kakak|adik|teman|sahabat|keluarga|saudara|mertua|paman|bibi)\s+(?:saya|kami|aku)\s+(?:baru(?:\s+saja)?\s+|habis\s+|terlanjur\s+|sudah\s+|kena\s+|sedang\s+)?(?:ketipu|tertipu|tipu|transfer|kirim\s+uang|instal|pasang|download|klik|kasih\s+otp|kasih\s+kode|dibobol|dikuras|panik|hipnotis|terjebak)/iu',
            $norm
        );
        if ($hasFamilyVictim) {
            $signals[] = 'intent_family_victim';
        }

        // 10. Kendala Kontak Regulator OJK 157 / WA Satgas PASTI (081-157-157-157) / IASC / Komdigi
        $normWithoutSlik = (string) preg_replace('/\b(?:cek\s+)?slik\s+ojk\b|\bidebku(?:\.ojk\.go\.id)?\b/iu', ' ', $norm);
        $hasRegulatorMention = (bool) preg_match(
            '/\b(?:ojk|satgas(?:\s+pasti|\s+ojk|\s+investasi)?|iasc|157|081157157157|081-157-157-157|komdigi|kominfo|aduankonten|lapor\.go\.id|konsumen@ojk|waspadainvestasi@ojk)\b/iu',
            $normWithoutSlik
        );
        $hasOjkContactIssue = $hasRegulatorMention && (bool) preg_match(
            '/\b(?:nomor|whatsapp|telepon|kontak|dihubungi|hubungi|menghubungi|aktif|sibuk|antre|antri|error|gagal|susah|sulit|tidak\s+bisa|belum\s+bisa|cara|bagaimana|lapor|pengaduan|aduan|bot|chatbot|email|link|web|situs|portal|jam\s+kerja|pulsa|ditolak|diangkat)\b/iu',
            $normWithoutSlik
        );
        if ($hasOjkContactIssue && !$hasNextSteps && !$hasPinjol) {
            $signals[] = 'intent_ojk_regulator_contact';
        }

        // 11. Nomor Penipu Tidak Bisa Dihubungi / WA Diblokir / Call Center Bank Sibuk
        // Pastikan klausa "nomor wa satgas ojk tidak bisa dihubungi" tidak dihitung ganda sebagai nomor penipu
        $normWithoutOjk = (string) preg_replace(
            '/(?:nomor\s+)?(?:whatsapp\s+|telepon\s+|kontak\s+)?(?:satgas(?:\s+pasti)?\s+)?(?:ojk|iasc|157|081157157157|081-157-157-157)(?:\s+tidak\s+bisa\s+(?:dihubungi|telepon))?/iu',
            ' ',
            $norm
        );
        $hasUnreachable = (bool) preg_match(
            '/(?:nomor(?:\s*nya)?|kontak(?:\s*nya)?|telepon(?:\s*nya)?|orang(?:\s*nya)?|pelaku|penipu)\s+(?:tidak\s+bisa|belum\s+bisa|susah|sulit|gagal)\s+(?:dihubungi|telepon)/iu',
            $normWithoutOjk
        )
            || (bool) preg_match('/(?:nomor(?:\s*nya)?|kartu(?:\s*nya)?|hp(?:\s*nya)?)\s+(?:tidak\s+aktif|mati|palsu|bodong|hilang|di\s+luar\s+jangkauan)/iu', $normWithoutOjk)
            || (bool) preg_match('/(?:whatsapp(?:\s*nya)?|nomor(?:\s*nya)?|kontak(?:\s*nya)?|saya)\s+(?:sudah\s+)?(?:diblokir|memblokir|terblokir)|\bdiblokir\s+(?:penipu|pelaku|dia|orangnya|penjual)\b/iu', $normWithoutOjk)
            || (bool) preg_match('/(?:call\s*center|hotline|customer\s*service|\bcs\b|telepon\s+bank|halo\s*bca|mandiri\s*call|contact\s*bri|bni\s*call|bsi\s*call)(?:\s+bank)?\s+(?:sibuk|antre|antri|penuh|lama|tidak\s+diangkat|susah|sulit|tidak\s+bisa)/iu', $normWithoutOjk)
            || (bool) preg_match('/\b(?:sibuk\s+terus|tidak\s+diangkat|tidak\s+ada\s+pulsa|habis\s+pulsa|kurang\s+pulsa|tanpa\s+pulsa|centang\s+satu|ceklis\s+satu|ceklist\s+satu|chat(?:\s*nya)?\s+dihapus)\b/iu', $normWithoutOjk);
        if ($hasUnreachable) {
            $signals[] = 'intent_unreachable_contact';
        }

        // 12. Kebocoran Foto KTP / Selfie KTP / NIK
        $hasKtpLeak = (bool) preg_match(
            '/\b(?:foto\s+ktp|selfie\s+(?:memegang\s+)?ktp|data\s+ktp|nik\s+ktp|kk\s+dan\s+ktp|ktp\s+dan\s+kk|ktp\s+saya|kirim\s+ktp|kasih\s+ktp|berikan\s+ktp|ktp\s+tersebar|ktp\s+bocor|disalahgunakan\s+pinjol|slik\s+ojk|idebku)\b/iu',
            $norm
        );
        if ($hasKtpLeak) {
            $signals[] = 'intent_ktp_leak';
        }

        // 13. Teror Pinjol, Pemerasan VCS, Olshop/COD, Jasa Hacker Palsu, Lapor Polisi, Recovery, Cek Rekening
        if ($hasPinjol) {
            $signals[] = 'intent_pinjol_terror';
        }
        if ($hasExtortion) {
            $signals[] = 'intent_extortion_romance';
        }

        $hasShoppingCod = (bool) preg_match(
            '/\b(?:ketipu\s+belanja|ketipu\s+olshop|belanja\s+online|belanja\s+di\s+instagram|belanja\s+di\s+tiktok|belanja\s+di\s+facebook|penjual\s+hilang|penjual\s+menghilang|barang\s+tidak\s+dikirim|paket\s+cod|cod\s+fiktif|transaksi\s+di\s+luar\s+aplikasi)\b/iu',
            $norm
        );
        if ($hasShoppingCod) {
            $signals[] = 'intent_shopping_cod';
        }

        $hasFakeHacker = (bool) preg_match(
            '/\b(?:jasa\s+hacker|hacker\s+balikin|hacker\s+pemulihan|jasa\s+balikin\s+uang|jasa\s+kembalikan\s+uang|jasa\s+lacak\s+penipu|jasa\s+tarik\s+saldo|bantu\s+tarik\s+saldo\s+penipu)\b/iu',
            $norm
        );
        if ($hasFakeHacker) {
            $signals[] = 'intent_fake_recovery_service';
        }

        if ($hasRecoveryChance) {
            $signals[] = 'intent_recovery_chance';
        }
        if ($hasPoliceReport) {
            $signals[] = 'intent_police_report';
        }
        if ($hasNextSteps) {
            $signals[] = 'intent_next_steps';
        }

        $hasCheckAccount = (bool) preg_match(
            '/\b(?:cek\s+nomor\s+rekening|cek\s+rekening\s+penipu|mengecek\s+nomor\s+rekening|mengecek\s+nomor\s+hp\s+penipu|periksa\s+rekening\s+penipu)\b/iu',
            $norm
        );
        if ($hasCheckAccount) {
            $signals[] = 'intent_check_account_number';
        }

        if ($hasLottery) {
            $signals[] = 'intent_modus_undian';
        }

        return array_values(array_unique($signals));
    }

    /**
     * Menghitung jumlah keluarga krisis teknis yang berbeda di dalam daftar intent terdeteksi.
     *
     * @param list<string> $detectedIntents
     * @return list<string>
     */
    public static function getDistinctCrisisFamilies(array $detectedIntents): array
    {
        $families = [];
        foreach ($detectedIntents as $intent) {
            if (isset(self::INTENT_FAMILY_MAP[$intent])) {
                $families[] = self::INTENT_FAMILY_MAP[$intent];
            }
        }
        return array_values(array_unique($families));
    }

    /**
     * Mengekstrak fakta spesifik dari narasi korban (nama bank, e-wallet, platform, regulator, nominal uang).
     *
     * @param array<string, mixed>|null $entities
     * @return array{
     *     banks: list<string>,
     *     bank_node: ?string,
     *     ewallets: list<string>,
     *     platforms: list<string>,
     *     regulators: list<string>,
     *     money_amounts: list<string>,
     *     word_count: int
     * }
     */
    public static function extractCaseFacts(string $cleaned, string $lower, string $norm, ?array $entities = null): array
    {
        $banks = [];
        $bankNode = null;

        if (preg_match('/\b(?:bca|klikbca|mybca|halo\s*bca)\b/iu', $lower)) {
            $banks[] = 'BCA';
            $bankNode ??= 'trf_bca';
        }
        if (preg_match('/\b(?:mandiri|livin|mandiri\s*call)\b/iu', $lower)) {
            $banks[] = 'Mandiri';
            $bankNode ??= 'trf_mandiri';
        }
        if (preg_match('/\b(?:bri|brimo|contact\s*bri)\b/iu', $lower)) {
            $banks[] = 'BRI';
            $bankNode ??= 'trf_bri';
        }
        if (preg_match('/\b(?:bni|bni\s*call|bni\s*mobile|wondr)\b/iu', $lower)) {
            $banks[] = 'BNI';
            $bankNode ??= 'trf_bni';
        }
        if (preg_match('/\b(?:bsi|bank\s*syariah\s*indonesia|byond|bsi\s*mobile|bsi\s*call)\b/iu', $lower)) {
            $banks[] = 'BSI';
            $bankNode ??= 'trf_bsi';
        }

        $ewallets = [];
        if (preg_match('/\b(?:dana|diana)\b/iu', $lower) && !preg_match('/\b(?:transfer\s+dana|pencairan\s+dana|pemulihan\s+dana|aliran\s+dana|sisa\s+dana|dana\s+kembali|dana\s+yang)\b/iu', $lower)) {
            $ewallets[] = 'DANA';
        }
        if (preg_match('/\bgopay\b/iu', $lower)) {
            $ewallets[] = 'GoPay';
        }
        if (preg_match('/\bovo\b/iu', $lower)) {
            $ewallets[] = 'OVO';
        }
        if (preg_match('/\bshopeepay\b/iu', $lower)) {
            $ewallets[] = 'ShopeePay';
        }
        if (preg_match('/\blinkaja\b/iu', $lower)) {
            $ewallets[] = 'LinkAja';
        }

        $platforms = [];
        if (preg_match('/\b(?:whatsapp|wa)\b/iu', $lower)) {
            $platforms[] = 'WhatsApp';
        }
        if (preg_match('/\b(?:instagram|ig)\b/iu', $lower)) {
            $platforms[] = 'Instagram';
        }
        if (preg_match('/\btelegram\b/iu', $lower)) {
            $platforms[] = 'Telegram';
        }
        if (preg_match('/\btiktok\b/iu', $lower)) {
            $platforms[] = 'TikTok';
        }
        if (preg_match('/\byoutube\b/iu', $lower)) {
            $platforms[] = 'YouTube';
        }
        if (preg_match('/\bfacebook\b/iu', $lower)) {
            $platforms[] = 'Facebook';
        }

        $regulators = [];
        if (preg_match('/\b(?:ojk|satgas(?:\s+pasti)?|157|081157157157|081-157-157-157)\b/iu', $norm)) {
            $regulators[] = 'OJK / Satgas PASTI';
        }
        if (preg_match('/\biasc\b/iu', $norm)) {
            $regulators[] = 'IASC OJK';
        }
        if (preg_match('/\b(?:polisi|polres|polsek|polda|spkt|stpl)\b/iu', $norm)) {
            $regulators[] = 'Kepolisian (SPKT)';
        }
        if (preg_match('/\b(?:komdigi|kominfo|cekrekening|aduankonten)\b/iu', $norm)) {
            $regulators[] = 'Komdigi';
        }

        $moneyAmounts = [];
        if (preg_match_all('/\b(?:rp\.?\s*)?(\d+(?:[.,]\d+)?)\s*(juta|jt|ribu|rb|miliar)\b/iu', $cleaned, $m, PREG_SET_ORDER)) {
            foreach ($m as $match) {
                $unit = mb_strtolower($match[2], 'UTF-8');
                $unitNorm = match ($unit) {
                    'jt' => 'juta',
                    'rb' => 'ribu',
                    default => $unit,
                };
                $moneyAmounts[] = 'Rp ' . $match[1] . ' ' . $unitNorm;
            }
        } elseif (preg_match_all('/\brp\.?\s*(\d{1,3}(?:[.,]\d{3})+)\b/iu', $cleaned, $mRp)) {
            foreach ($mRp[1] as $val) {
                $moneyAmounts[] = 'Rp ' . $val;
            }
        }

        $words = preg_split('/\s+/u', trim($cleaned), -1, PREG_SPLIT_NO_EMPTY);
        $wordCount = is_array($words) ? count($words) : 0;

        return [
            'banks'         => array_values(array_unique($banks)),
            'bank_node'     => $bankNode,
            'ewallets'      => array_values(array_unique($ewallets)),
            'platforms'     => array_values(array_unique($platforms)),
            'regulators'    => array_values(array_unique($regulators)),
            'money_amounts' => array_values(array_unique($moneyAmounts)),
            'word_count'    => $wordCount,
        ];
    }

    /**
     * Menentukan apakah kasus memerlukan aktivasi Mode AI Takeover Otomatis.
     *
     * @param array<string, mixed> $context
     */
    public static function shouldTakeover(array $context): bool
    {
        return self::resolveTakeoverReason($context) !== null;
    }

    /**
     * Mengembalikan alasan teknis mengapa AI Takeover aktif, atau null jika kasus sederhana.
     *
     * @param array<string, mixed> $context
     */
    public static function resolveTakeoverReason(array $context): ?string
    {
        $detectedIntents = isset($context['detected_intents']) && is_array($context['detected_intents'])
            ? $context['detected_intents']
            : [];
        $currentNodeId = (string) ($context['current_node'] ?? 'root');
        $primaryIntent = (string) ($context['primary_intent'] ?? '');
        $wordCount = (int) ($context['word_count'] ?? 0);

        $distinctFamilies = self::getDistinctCrisisFamilies($detectedIntents);

        // Kondisi A: Krisis Majemuk / Multi-Intent (>= 2 keluarga sinyal krisis/kendala berbeda sekaligus)
        if (count($distinctFamilies) >= 2) {
            return 'compound_multi_intent';
        }

        // Kondisi B: Kendala Lanjutan (Context-Shift Obstacle) saat pengguna berada di simpul darurat aktif
        if (
            in_array($currentNodeId, self::ACTIVE_EMERGENCY_NODES, true)
            && (
                in_array($primaryIntent, self::FOLLOW_UP_OBSTACLE_INTENTS, true)
                || count(array_intersect($detectedIntents, self::FOLLOW_UP_OBSTACLE_INTENTS)) > 0
            )
        ) {
            return 'context_shift_emergency_obstacle';
        }

        // Kondisi C: Narasi Panjang (>= 12 kata) atau Konsultasi Domain Kompleks
        if (
            $wordCount >= 12
            && (
                count($detectedIntents) >= 1
                || $primaryIntent === 'intent_general_consultation'
            )
        ) {
            return 'complex_narrative_consultation';
        }

        return null;
    }

    /**
     * Mengecek apakah kasus merupakan Krisis Majemuk (Multi-Intent) yang membutuhkan
     * sintesis respons gabungan lintas-intent oleh `synthesizeTakeoverResponse()`.
     *
     * @param list<string> $detectedIntents
     */
    public static function isCompoundMultiIntentCase(array $detectedIntents): bool
    {
        $distinctFamilies = self::getDistinctCrisisFamilies($detectedIntents);
        return count($distinctFamilies) >= 2;
    }

    /**
     * Menyusun respons terpadu multi-lapis untuk kasus kompleks majemuk (100% Built-In & Zero Setup).
     *
     * @param string $cleaned
     * @param string $lower
     * @param string $norm
     * @param string $currentNodeId
     * @param array<string, mixed> $resolvedCurrent
     * @param array<string, mixed>|null $entities
     * @param list<string> $detectedIntents
     * @param array<string, mixed> $facts
     * @return array<string, mixed>
     */
    public static function synthesizeTakeoverResponse(
        string $cleaned,
        string $lower,
        string $norm,
        string $currentNodeId,
        array $resolvedCurrent,
        ?array $entities,
        array $detectedIntents,
        array $facts
    ): array {
        $activeIntents = array_slice($detectedIntents, 0, 5);
        $hasApk = in_array('intent_emergency_apk', $activeIntents, true) || in_array('intent_apk_symptoms', $activeIntents, true);
        $hasOtp = in_array('intent_emergency_otp', $activeIntents, true);
        $hasTransfer = in_array('intent_emergency_transfer', $activeIntents, true);
        $hasEwallet = in_array('intent_ewallet_dispute', $activeIntents, true);
        $hasAdvanceFee = in_array('intent_advance_fee', $activeIntents, true) || in_array('intent_modus_like', $activeIntents, true);
        $hasHijack = in_array('intent_account_hijack', $activeIntents, true);
        $hasFamily = in_array('intent_family_victim', $activeIntents, true);
        $hasOjkContact = in_array('intent_ojk_regulator_contact', $activeIntents, true);
        $hasUnreachable = in_array('intent_unreachable_contact', $activeIntents, true);
        $hasKtpLeak = in_array('intent_ktp_leak', $activeIntents, true);
        $hasPinjol = in_array('intent_pinjol_terror', $activeIntents, true);
        $hasExtortion = in_array('intent_extortion_romance', $activeIntents, true);
        $hasShopping = in_array('intent_shopping_cod', $activeIntents, true);
        $hasFakeHacker = in_array('intent_fake_recovery_service', $activeIntents, true);
        $hasPoliceOrRecovery = in_array('intent_police_report', $activeIntents, true)
            || in_array('intent_recovery_chance', $activeIntents, true)
            || in_array('intent_next_steps', $activeIntents, true);

        $banks = isset($facts['banks']) && is_array($facts['banks']) ? $facts['banks'] : [];
        $bankNode = isset($facts['bank_node']) && is_string($facts['bank_node']) ? $facts['bank_node'] : null;
        $ewallets = isset($facts['ewallets']) && is_array($facts['ewallets']) ? $facts['ewallets'] : [];
        $moneyAmounts = isset($facts['money_amounts']) && is_array($facts['money_amounts']) ? $facts['money_amounts'] : [];

        $primaryBankName = !empty($banks) ? (string) $banks[0] : self::inferBankNameFromNode($currentNodeId);
        $amountSuffix = !empty($moneyAmounts) ? ' (' . implode(', ', array_slice($moneyAmounts, 0, 2)) . ')' : '';

        // -----------------------------------------------------------------
        // Step 1: Susun Label Diagnosis Kasus Gabungan (Bubble 1)
        // -----------------------------------------------------------------
        $diagnosisLabels = [];
        if ($hasFamily) {
            $diagnosisLabels[] = '**Pendampingan Keluarga/Kerabat Korban**';
        }
        if ($hasApk) {
            $diagnosisLabels[] = '**Infeksi File Malware .APK / Penyadapan Perangkat**';
        }
        if ($hasOtp) {
            $diagnosisLabels[] = '**Kebocoran Kode OTP/PIN Akses**';
        }
        if ($hasTransfer) {
            $bankLabel = $primaryBankName !== '' ? "Rekening {$primaryBankName}" : 'Rekening Bank';
            $diagnosisLabels[] = "**Kehilangan Dana {$bankLabel}{$amountSuffix}**";
        }
        if ($hasEwallet) {
            $ewLabel = !empty($ewallets) ? implode('/', $ewallets) : 'E-Wallet';
            $diagnosisLabels[] = "**Pembobolan Saldo {$ewLabel}{$amountSuffix}**";
        }
        if ($hasAdvanceFee) {
            $diagnosisLabels[] = "**Jebakan Deposit Tugas/Investasi Tertahan{$amountSuffix}**";
        }
        if ($hasHijack) {
            $diagnosisLabels[] = '**Pembajakan Akun WhatsApp/Media Sosial**';
        }
        if ($hasOjkContact) {
            $diagnosisLabels[] = '**Kendala Kontak Pengaduan Satgas PASTI / OJK 157**';
        }
        if ($hasUnreachable) {
            $diagnosisLabels[] = '**Kendala Nomor Pelaku Tidak Aktif / Call Center Sibuk**';
        }
        if ($hasKtpLeak) {
            $diagnosisLabels[] = '**Kebocoran Identitas Foto KTP/NIK**';
        }
        if ($hasPinjol) {
            $diagnosisLabels[] = '**Teror Pinjol Ilegal**';
        }
        if ($hasExtortion) {
            $diagnosisLabels[] = '**Pemerasan Siber (VCS / Ancaman Konten)**';
        }
        if ($hasShopping) {
            $diagnosisLabels[] = '**Penipuan Belanja Online / Paket COD**';
        }
        if ($hasFakeHacker) {
            $diagnosisLabels[] = '**Peringatan Jasa Hacker Pemulihan Palsu**';
        }
        if ($hasPoliceOrRecovery && count($diagnosisLabels) < 3) {
            $diagnosisLabels[] = '**Prosedur Pelaporan Kepolisian (STPL) & Pelacakan Dana**';
        }

        $joinedDiagnosis = implode(', ', array_slice($diagnosisLabels, 0, 4));
        $botMessages = [
            "🤖 **Mode AI Takeover (Analisis Kasus Kompleks Aktif):** Kami mendeteksi kasus gabungan yang melibatkan {$joinedDiagnosis}. Berikut urutan penyelamatan terpadu dari yang paling mendesak:",
        ];

        // -----------------------------------------------------------------
        // Step 2: Sintesis Gelembung Solusi Berlapis Tanpa Redundansi
        // -----------------------------------------------------------------
        $steps = [];
        $contacts = [];

        // Lapis 1: Isolasi Malware APK / RAT
        if ($hasApk) {
            $victimPhoneLabel = $hasFamily ? 'HP anggota keluarga/korban yang menginstal file `.APK`' : 'HP Anda';
            $botMessages[] = "📴 **1. Putus Koneksi Internet & Isolasi Malware .APK:** Segera nyalakan **Mode Pesawat (Airplane Mode)** dan matikan Wi-Fi pada {$victimPhoneLabel} detik ini juga untuk menghentikan sadap SMS OTP dan kendali jarak jauh (*Remote Access Trojan*). Buka **Pengaturan HP -> Aksesibilitas (Accessibility) & Aplikasi**, cabut izin mencurigakan, lalu **Hapus (Uninstall)** aplikasi berbahaya tersebut.";
            $steps[] = 'Nyalakan Mode Pesawat (Airplane Mode) segera pada HP yang terinfeksi file .APK, cabut izin Aksesibilitas, dan Hapus (Uninstall) aplikasi mencurigakan.';
        }

        // Lapis 2: Pemblokiran Bank / E-Wallet & Penguncian OTP/PIN
        if ($hasTransfer || $hasOtp || $hasEwallet) {
            $bankInfo = self::getBankHotlineMetadata($primaryBankName, $ewallets);
            foreach ($bankInfo['contacts'] as $bc) {
                self::appendUniqueContact($contacts, $bc);
            }

            if ($hasOtp && ($hasTransfer || $primaryBankName !== '')) {
                $botMessages[] = "🔒 **Pengamanan Darurat OTP & Blokir Rekening ({$bankInfo['display_name']}):** Karena kode OTP/PIN sempat bocor dan saldo terkuras{$amountSuffix}, segera hubungi **{$bankInfo['hotline_summary']}** (gunakan HP lain jika perangkat utama terinfeksi) untuk meminta **pemblokiran darurat rekening & m-Banking**, **memutus seluruh sesi perangkat asing (Log out all sessions)**, mengubah PIN/password, serta mencatat Nomor Tiket Laporan.";
                $steps[] = "Hubungi segera {$bankInfo['hotline_summary']} untuk membekukan sementara akun/rekening, memutus seluruh sesi perangkat aktif, dan mengganti PIN/password.";
            } elseif ($hasOtp) {
                $botMessages[] = "🔒 **Kunci Akun & Putus Sesi Perangkat (OTP/PIN Bocor):** Segera ubah PIN atau kata sandi utama akun Anda, buka menu Pengaturan Keamanan untuk **memutus seluruh sesi perangkat lain (Log out all sessions)**, dan hubungi **{$bankInfo['hotline_summary']}** guna meminta pembekuan sementara.";
                $steps[] = 'Ubah PIN/kata sandi segera, putus seluruh sesi perangkat lain (Log out all sessions), dan minta Customer Service membekukan akun sementara.';
            } elseif ($hasEwallet) {
                $botMessages[] = "📱 **Klaim Proteksi & Blokir Akun E-Wallet:** Segera ubah PIN dan putuskan tautan perangkat/pembayaran otomatis di aplikasi e-wallet Anda. Ajukan sengketa transaksi langsung melalui menu **Pusat Bantuan resmi di dalam aplikasi (seperti DIANA untuk DANA Protection)** atau hubungi **{$bankInfo['hotline_summary']}**. Jangan pernah menghubungi akun CS palsu di WhatsApp/Telegram.";
                $steps[] = "Laporkan transaksi tidak sah melalui Pusat Bantuan di dalam aplikasi resmi e-wallet ({$bankInfo['hotline_summary']}) dan ubah PIN keamanan.";
            } else {
                $speakerNote = $hasFamily ? ' bersama pemilik rekening menggunakan *speakerphone*' : '';
                $botMessages[] = "🏦 **Pemblokiran Cepat Rekening Tujuan ({$bankInfo['display_name']}):** Saya memahami Anda baru saja mentransfer dana{$amountSuffix} ke pihak mencurigakan. Segera hubungi **{$bankInfo['hotline_summary']}**{$speakerNote} dalam masa *Golden Hour* untuk mengajukan pemblokiran rekening penampung pelaku dan catat Nomor Tiket Pengaduan.";
                $steps[] = "Hubungi {$bankInfo['hotline_summary']}{$speakerNote} untuk meminta pemblokiran darurat rekening tujuan dan catat Nomor Tiket Laporan.";
            }
        }

        // Lapis 3: Penghentian Setoran Advance-Fee / Task Scam / Pinjol / Pemerasan
        if ($hasAdvanceFee) {
            $botMessages[] = "🛑 **BERHENTI! JANGAN TRANSFER UANG TAMBAHAN SEPESER PUN:** Alasan bahwa komisi/deposit tugas{$amountSuffix} tertahan tidak bisa *withdraw* dan Anda disuruh membayar *pajak*, *biaya admin*, atau *top-up deposit lagi* adalah **100% rekayasa layar web palsu (Advance-Fee Scam)**. Setoran tambahan tidak akan pernah mencairkan dana.";
            $steps[] = 'Hentikan seluruh setoran uang tambahan sekarang juga; jangan membayar pajak/deposit pencairan apa pun kepada admin tugas/investasi.';
        }
        if ($hasPinjol || $hasExtortion) {
            $botMessages[] = "🛡️ **Jangan Bayar Tebusan / Tagihan Pemerasan Ilegal:** Jangan mentransfer uang tutup mulut atau membayar tagihan pinjol ilegal yang tidak pernah Anda ajukan. Amankan tangkapan layar ancaman, kunci privasi akun media sosial Anda, dan cabut izin akses Kontak/Galeri dari aplikasi tidak resmi.";
            $steps[] = 'Jangan membayar uang tebusan/tagihan ilegal; simpan screenshot bukti ancaman dan kunci privasi media sosial.';
        }

        // Lapis 4: Pemulihan Pembajakan Akun WhatsApp / Media Sosial
        if ($hasHijack) {
            $hijackTarget = $hasFamily ? 'nomor WhatsApp anggota keluarga yang dibajak' : 'nomor WhatsApp/akun media sosial Anda';
            $botMessages[] = "📲 **Ambil Alih Kembali Akun WhatsApp & Peringatkan Keluarga/Kontak:** Segera masuk (*login*) ulang menggunakan {$hijackTarget} untuk memutus sesi perangkat pembajak secara paksa. Buka **Pengaturan WhatsApp -> Perangkat Tertaut (Linked Devices)** untuk mengeluarkan semua perangkat asing, aktifkan **Verifikasi Dua Langkah (PIN 2FA 6 digit)**, dan segera umumkan ke keluarga/grup agar mengabaikan pesan pinjam uang dari akun tersebut.";
            $steps[] = 'Login ulang ke akun WhatsApp yang dibajak, keluarkan semua sesi di menu Perangkat Tertaut, aktifkan PIN Verifikasi Dua Langkah (2FA), dan peringatkan keluarga/kontak.';
        }

        // Lapis 5: Penanganan Nomor Penipu Tidak Bisa Dihubungi / Call Center Sibuk
        if ($hasUnreachable) {
            $botMessages[] = "📸 **Solusi Nomor Penipu Tidak Bisa Dihubungi / WA Diblokir:** Nomor pelaku yang mati, centang satu, atau memblokir Anda adalah modus standar setelah pelaku menerima uang — **jangan hapus riwayat chat!** Segera **screenshot** seluruh bukti chat, profil nomor pelaku, dan bukti mutasi transfer. Pelaporan ke Bank dan **Portal IASC OJK (`https://iasc.ojk.go.id`)** melacak **Nomor Rekening / E-Wallet tujuan**, sehingga pemblokiran rekening pelaku **tetap diproses walaupun nomor HP penipu sudah tidak aktif** (jika Call Center bank antre/habis pulsa, gunakan fitur blokir sementara langsung di aplikasi **m-Banking** atau aplikasi bebas pulsa **Halo BCA**).";
            $steps[] = 'Tangkap layar (screenshot) seluruh bukti chat, nomor telepon pelaku, dan resi mutasi transfer, lalu gunakan fitur blokir di m-Banking jika telepon bank sibuk.';
        }

        // Lapis 6: Penjelasan Kontak Resmi Satgas PASTI OJK (081-157-157-157) & Portal IASC 24 Jam
        if ($hasOjkContact) {
            $botMessages[] = "🏛️ **Penjelasan Kontak Resmi Satgas PASTI OJK (`081-157-157-157` & `157`):** Jika nomor WhatsApp Satgas OJK terasa tidak dapat dihubungi, perlu diketahui bahwa **WhatsApp Resmi OJK (`081-157-157-157`) hanya menerima chat teks otomatis (chatbot) dan TIDAK dapat menerima panggilan telepon/suara WhatsApp**. Untuk berbicara dengan petugas via telepon gunakan nomor **`157`**, atau langsung laporkan rekening pelaku 24 jam tanpa antre melalui web resmi **Indonesia Anti-Scam Centre (IASC) OJK di `https://iasc.ojk.go.id`** serta email **`konsumen@ojk.go.id`** / **`waspadainvestasi@ojk.go.id`**.";
            $steps[] = 'Jangan menelepon suara ke WA OJK (081-157-157-157); kirimkan chat teks, telepon ke 157, atau lapor langsung 24 jam di Portal IASC OJK (https://iasc.ojk.go.id).';
        }

        // Lapis 7: Kebocoran KTP / Jasa Hacker Palsu / Pendampingan Keluarga / Lapor Polisi STPL
        if ($hasKtpLeak) {
            $botMessages[] = "🪪 **Perlindungan Kebocoran Foto KTP / NIK:** Foto KTP saja tidak dapat menguras rekening bank tanpa OTP/PIN, namun pantau catatan kredit NIK Anda secara berkala di portal resmi **SLIK OJK (`https://idebku.ojk.go.id`)** untuk mencegah penyalahgunaan pinjol dan selalu gunakan *watermark* pada foto KTP.";
            $steps[] = 'Periksa catatan kredit NIK secara berkala di portal resmi SLIK OJK (https://idebku.ojk.go.id) dan tambahkan watermark pada dokumen KTP.';
            self::appendUniqueContact($contacts, [
                'label' => 'Portal Resmi SLIK OJK (iDebKu)',
                'value' => 'https://idebku.ojk.go.id',
                'href'  => 'https://idebku.ojk.go.id',
                'type'  => 'link',
            ]);
        }

        if ($hasFakeHacker) {
            $botMessages[] = "🚨 **Awas Penipuan Berlapis Jasa Hacker:** Jangan pernah membayar akun media sosial yang menawarkan *\"Jasa Hacker Balikin Uang Ketipu\"* — itu adalah **100% penipuan berlapis**. Pembekuan rekening hanya sah melalui Bank, OJK (`https://iasc.ojk.go.id`), dan Kepolisian.";
        }

        if ($hasFamily && count($steps) < 5) {
            $steps[] = 'Dampingi korban saat menelepon Call Center Bank menggunakan speakerphone dan bantu simpan seluruh bukti screenshot sebelum melapor ke IASC OJK (https://iasc.ojk.go.id).';
        }

        // Pastikan pelaporan IASC OJK, CekRekening.id, dan STPL Kepolisian selalu menjadi langkah penutup terpadu
        $steps[] = 'Laporkan kronologi dan nomor rekening/akun pelaku ke Portal IASC OJK (https://iasc.ojk.go.id), CekRekening.id (https://cekrekening.id), serta urus surat STPL gratis di SPKT Kepolisian terdekat.';

        // Deduplikasi dan penomoran rapi maksimal 5 langkah
        $uniqueSteps = array_slice(array_values(array_unique($steps)), 0, 5);
        $numberedSteps = [];
        foreach ($uniqueSteps as $idx => $stepText) {
            $cleanStep = (string) preg_replace('/^\d+\.\s*/u', '', $stepText);
            $numberedSteps[] = ($idx + 1) . '. ' . $cleanStep;
        }

        // Pastikan kontak regulator nasional tersedia di Action Card
        self::appendUniqueContact($contacts, [
            'label' => 'Portal Pelaporan 24 Jam IASC OJK',
            'value' => 'https://iasc.ojk.go.id',
            'href'  => 'https://iasc.ojk.go.id',
            'type'  => 'link',
        ]);
        self::appendUniqueContact($contacts, [
            'label' => 'Kontak OJK 157 (Telepon Resmi)',
            'value' => '157',
            'href'  => 'tel:157',
            'type'  => 'tel',
        ]);
        self::appendUniqueContact($contacts, [
            'label' => 'WhatsApp Chatbot Satgas PASTI OJK (Chat Teks)',
            'value' => '081-157-157-157',
            'href'  => 'tel:081157157157',
            'type'  => 'tel',
        ]);
        self::appendUniqueContact($contacts, [
            'label' => 'Portal Lapor CekRekening Komdigi',
            'value' => 'https://cekrekening.id',
            'href'  => 'https://cekrekening.id',
            'type'  => 'link',
        ]);
        if ($hasOjkContact || $hasHijack || $hasApk || $hasPinjol) {
            self::appendUniqueContact($contacts, [
                'label' => 'Portal AduanKonten Komdigi',
                'value' => 'https://aduankonten.id',
                'href'  => 'https://aduankonten.id',
                'type'  => 'link',
            ]);
        }

        // -----------------------------------------------------------------
        // Step 3: Resolusi Node ID Kontekstual (id === node_id selalu identik)
        // -----------------------------------------------------------------
        $targetNodeId = self::resolvePriorityNodeId(
            $currentNodeId,
            $bankNode,
            $hasApk,
            $hasOtp,
            $hasTransfer,
            $hasEwallet,
            $hasHijack,
            $hasAdvanceFee
        );
        $targetNode = assistant_resolve_node($targetNodeId);
        $canonicalId = (string) ($targetNode['id'] ?? $targetNodeId);

        // Jika node saat ini memiliki kontak bank spesifik (mis. trf_bca), pastikan kontak bank tersebut ada di urutan teratas
        if (isset($targetNode['action_card']['contacts']) && is_array($targetNode['action_card']['contacts'])) {
            $mergedContacts = [];
            foreach ($targetNode['action_card']['contacts'] as $nc) {
                if (is_array($nc)) {
                    self::appendUniqueContact($mergedContacts, $nc);
                }
            }
            foreach ($contacts as $c) {
                self::appendUniqueContact($mergedContacts, $c);
            }
            $contacts = $mergedContacts;
        }

        $actionCard = [
            'title'    => 'Tindakan Cepat & Kontak Darurat Terpadu (AI Takeover)',
            'contacts' => array_slice($contacts, 0, 6),
            'note'     => 'WA Resmi OJK (081-157-157-157) hanya menerima chat teks. Gunakan telepon 157, hotline bank, atau situs 24 jam https://iasc.ojk.go.id.',
        ];

        $primaryIntent = $activeIntents[0] ?? 'intent_ai_takeover';
        if ($hasFamily && $primaryIntent !== 'intent_family_victim') {
            // Simpan intent primer paling spesifik sembari mencatat seluruh intent di detected_intents
            $primaryIntent = $activeIntents[0];
        }

        $options = !empty($targetNode['options']) && is_array($targetNode['options'])
            ? $targetNode['options']
            : (!empty($resolvedCurrent['options']) && is_array($resolvedCurrent['options'])
                ? $resolvedCurrent['options']
                : []);

        $payload = [
            'id'                 => $canonicalId,
            'node_id'            => $canonicalId,
            'title'              => (string) ($targetNode['title'] ?? 'Analisis Kasus Kompleks (AI Takeover)'),
            'badge'              => 'AI Takeover Aktif',
            'intent'             => $primaryIntent,
            'ai_takeover'        => true,
            'takeover_reason'    => 'compound_multi_intent',
            'detected_intents'   => $activeIntents,
            'case_facts'         => $facts,
            'user_text'          => $cleaned,
            'bot_messages'       => $botMessages,
            'bot_bubbles'        => $botMessages,
            'action_card'        => $actionCard,
            'contacts'           => $actionCard['contacts'],
            'steps'              => $numberedSteps,
            'entities'           => $entities,
            'extracted_entities' => $entities,
            'risk_summary'       => null,
            'options'            => $options,
        ];

        return $payload;
    }

    /**
     * Memperkaya payload respons dengan metadata AI Takeover (`ai_takeover`, `takeover_reason`,
     * `detected_intents`, `case_facts`) untuk seluruh jalur keluar `AssistantEngine`.
     *
     * @param array<string, mixed> $response
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public static function applyTakeoverMetadata(array $response, array $context): array
    {
        $detectedIntents = isset($context['detected_intents']) && is_array($context['detected_intents'])
            ? $context['detected_intents']
            : [];
        $primaryIntent = (string) ($response['intent'] ?? ($context['primary_intent'] ?? ''));
        if ($primaryIntent !== '' && !in_array($primaryIntent, ['intent_empty', 'intent_greeting', 'intent_benign', 'intent_pasted_scam', 'intent_gratitude'], true)) {
            if (!in_array($primaryIntent, $detectedIntents, true)) {
                array_unshift($detectedIntents, $primaryIntent);
            }
        }

        $context['detected_intents'] = $detectedIntents;
        $context['primary_intent'] = $primaryIntent;

        $reason = self::resolveTakeoverReason($context);
        $isTakeover = $reason !== null;

        $response['ai_takeover'] = $isTakeover;
        $response['takeover_reason'] = $reason;
        $response['detected_intents'] = $detectedIntents;
        $response['case_facts'] = $context['facts'] ?? null;

        return $response;
    }

    /**
     * Menentukan ID node prioritas tertinggi dengan menjaga konsistensi konteks.
     */
    private static function resolvePriorityNodeId(
        string $currentNodeId,
        ?string $bankNode,
        bool $hasApk,
        bool $hasOtp,
        bool $hasTransfer,
        bool $hasEwallet,
        bool $hasHijack,
        bool $hasAdvanceFee
    ): string {
        if ($bankNode !== null) {
            return $bankNode;
        }
        if (in_array($currentNodeId, ['trf_bca', 'trf_mandiri', 'trf_bri', 'trf_bni', 'trf_bsi'], true)) {
            return $currentNodeId;
        }
        if ($hasApk) {
            return 'apk_emergency';
        }
        if ($hasOtp || $hasHijack) {
            return 'otp_emergency';
        }
        if ($hasTransfer || $hasEwallet) {
            return 'trf_emergency';
        }
        if ($currentNodeId !== 'root' && $currentNodeId !== '') {
            return $currentNodeId;
        }
        if ($hasAdvanceFee) {
            return 'modus_like';
        }
        return 'root';
    }

    /**
     * Mengambil nama bank dari ID simpul saat ini bila ada.
     */
    private static function inferBankNameFromNode(string $nodeId): string
    {
        return match ($nodeId) {
            'trf_bca'     => 'BCA',
            'trf_mandiri' => 'Mandiri',
            'trf_bri'     => 'BRI',
            'trf_bni'     => 'BNI',
            'trf_bsi'     => 'BSI',
            default       => '',
        };
    }

    /**
     * Mengembalikan metadata kontak hotline resmi berdasarkan bank atau e-wallet yang terdeteksi.
     *
     * @param list<string> $ewallets
     * @return array{
     *     display_name: string,
     *     hotline_summary: string,
     *     contacts: list<array{label: string, value: string, href: string, type: string}>
     * }
     */
    private static function getBankHotlineMetadata(string $bankName, array $ewallets): array
    {
        return match (strtoupper($bankName)) {
            'BCA' => [
                'display_name'    => 'Bank BCA',
                'hotline_summary' => 'Halo BCA di 1500888 (atau fitur Blokir di aplikasi BCA mobile / myBCA)',
                'contacts'        => [
                    [
                        'label' => 'Call Center Halo BCA (24 Jam)',
                        'value' => '1500888',
                        'href'  => 'tel:1500888',
                        'type'  => 'tel',
                    ],
                ],
            ],
            'MANDIRI' => [
                'display_name'    => 'Bank Mandiri',
                'hotline_summary' => 'Mandiri Call di 14000 (atau fitur Blokir di aplikasi Livin\' by Mandiri)',
                'contacts'        => [
                    [
                        'label' => 'Mandiri Call (24 Jam)',
                        'value' => '14000',
                        'href'  => 'tel:14000',
                        'type'  => 'tel',
                    ],
                ],
            ],
            'BRI' => [
                'display_name'    => 'Bank BRI',
                'hotline_summary' => 'Contact BRI di 1500017 (atau fitur Blokir di aplikasi BRImo)',
                'contacts'        => [
                    [
                        'label' => 'Contact BRI (24 Jam)',
                        'value' => '1500017',
                        'href'  => 'tel:1500017',
                        'type'  => 'tel',
                    ],
                ],
            ],
            'BNI' => [
                'display_name'    => 'Bank BNI',
                'hotline_summary' => 'BNI Call di 1500046 (atau aplikasi wondr / BNI Mobile)',
                'contacts'        => [
                    [
                        'label' => 'BNI Call (24 Jam)',
                        'value' => '1500046',
                        'href'  => 'tel:1500046',
                        'type'  => 'tel',
                    ],
                ],
            ],
            'BSI' => [
                'display_name'    => 'Bank Syariah Indonesia (BSI)',
                'hotline_summary' => 'BSI Call di 14040 (atau aplikasi BYOND / BSI Mobile)',
                'contacts'        => [
                    [
                        'label' => 'BSI Call (24 Jam)',
                        'value' => '14040',
                        'href'  => 'tel:14040',
                        'type'  => 'tel',
                    ],
                ],
            ],
            default => !empty($ewallets) ? [
                'display_name'    => 'E-Wallet (' . implode('/', $ewallets) . ')',
                'hotline_summary' => 'DANA 1500445 (DIANA), GoPay 1500729, OVO 1500696, ShopeePay 1500702',
                'contacts'        => [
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
                ],
            ] : [
                'display_name'    => 'Bank / E-Wallet Anda',
                'hotline_summary' => 'Call Center Resmi Bank (BCA 1500888, Mandiri 14000, BRI 1500017, BNI 1500046, BSI 14040)',
                'contacts'        => [
                    [
                        'label' => 'Halo BCA',
                        'value' => '1500888',
                        'href'  => 'tel:1500888',
                        'type'  => 'tel',
                    ],
                    [
                        'label' => 'Mandiri Call',
                        'value' => '14000',
                        'href'  => 'tel:14000',
                        'type'  => 'tel',
                    ],
                    [
                        'label' => 'Contact BRI',
                        'value' => '1500017',
                        'href'  => 'tel:1500017',
                        'type'  => 'tel',
                    ],
                ],
            ],
        };
    }

    /**
     * Menambahkan kontak ke daftar tanpa duplikasi berdasarkan `href` atau `value`.
     *
     * @param list<array{label: string, value: string, href: string, type: string}> $contacts
     * @param array<string, mixed> $newContact
     */
    private static function appendUniqueContact(array &$contacts, array $newContact): void
    {
        $newHref = (string) ($newContact['href'] ?? '');
        $newVal = (string) ($newContact['value'] ?? '');
        foreach ($contacts as $existing) {
            if (
                ($newHref !== '' && ($existing['href'] ?? '') === $newHref)
                || ($newVal !== '' && ($existing['value'] ?? '') === $newVal)
            ) {
                return;
            }
        }
        $contacts[] = [
            'label' => (string) ($newContact['label'] ?? 'Kontak Resmi'),
            'value' => $newVal,
            'href'  => $newHref,
            'type'  => (string) ($newContact['type'] ?? (str_starts_with($newHref, 'tel:') ? 'tel' : 'link')),
        ];
    }
}
