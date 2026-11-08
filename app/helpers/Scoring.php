<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Detektor penipuan berbasis aturan yang sadar konteks (context-aware rule engine).
 * - Menghitung skor dari aturan red flag yang cocok (maks 100).
 * - Mengekstrak kutipan bukti (snippet) yang memicu setiap aturan.
 * - Mengenali konteks pesan sah (OTP satu arah, USSD resmi, edukasi keamanan) untuk menekan false positive.
 * - Mengidentifikasi modus operandi spesifik beserta langkah saran yang relevan.
 */
final class Scoring
{
    private const MODUS_INFO = [
        'data_rahasia' => [
            'label' => 'Modus Pencurian Kode Rahasia / Phishing Akun',
            'steps' => [
                'Jangan pernah memberikan kode OTP, PIN, CVV, atau kata sandi meskipun pengirim mengaku petugas bank atau e-wallet.',
                'Jika sempat memasukkan password atau PIN di tautan tersebut, segera buka aplikasi resmi dan ganti password/PIN sekarang juga.',
            ],
        ],
        'tautan' => [
            'label' => 'Modus Tautan Phishing / Aplikasi APK Berbahaya',
            'steps' => [
                'Jangan mengklik tautan atau mengunduh file .apk dari pesan ini karena dapat menyadap SMS dan membobol mobile banking.',
                'Bila terlanjur memasang file APK dari luar Play Store, segera matikan koneksi internet (mode pesawat), hapus aplikasi tersebut, dan hubungi bank.',
            ],
        ],
        'penyamaran' => [
            'label' => 'Modus Penyamaran Kenalan / Instansi (Impersonasi)',
            'steps' => [
                'Jangan langsung mengirim pulsa atau mentransfer uang ke nomor baru meskipun mengaku keluarga, orang tua, atau teman dekat.',
                'Telepon langsung ke nomor lama kerabat tersebut atau tanyakan ke anggota keluarga lain untuk memastikan kebenarannya.',
            ],
        ],
        'transfer' => [
            'label' => 'Modus Instruksi Transfer Rekening / Biaya di Muka',
            'steps' => [
                'Jangan mentransfer uang muka, biaya admin, pajak hadiah, atau pembayaran ke rekening pribadi yang tidak kamu kenal.',
                'Cek riwayat nomor rekening di situs resmi pemerintah (seperti CekRekening.id) sebelum melakukan transaksi.',
            ],
        ],
        'iming_iming' => [
            'label' => 'Modus Undian Palsu / Pinjaman / Investasi Mencurigakan',
            'steps' => [
                'Abaikan klaim hadiah/undian yang meminta biaya tebusan atau mengarahkan ke blog gratisan (.blogspot, .jimdo, .weebly, dsb.).',
                'Untuk tawaran pinjaman atau investasi, pastikan penyelenggara terdaftar resmi di OJK (hubungi Kontak OJK 157).',
            ],
        ],
        'lowongan' => [
            'label' => 'Modus Lowongan Kerja / Perekrutan Mencurigakan',
            'steps' => [
                'Perusahaan yang sah tidak pernah meminta pelamar membayar biaya administrasi, pelatihan, atau tiket travel di muka.',
                'Periksa pengumuman rekrutmen hanya melalui situs web atau kanal karier resmi perusahaan.',
            ],
        ],
        'tekanan' => [
            'label' => 'Modus Tekanan Psikologis & Ancaman Darurat',
            'steps' => [
                'Ambil napas dan jangan bertindak terburu-buru; penipu sengaja menciptakan rasa panik agar kamu tidak sempat berpikir jernih.',
                'Konfirmasi dulu ke pihak resmi atau keluarga sebelum mengikuti instruksi apa pun di pesan ini.',
            ],
        ],
    ];

    /** @param array<int, array<string, mixed>> $rules */
    public function __construct(
        private array $rules,
        private int $warnAt = 30,
        private int $dangerAt = 60,
    ) {
    }

    /**
     * @return array{
     *   score:int,
     *   level:string,
     *   flags: array<int, array{id:?int,code:string,category:string,label:string,reason:string,weight:int,snippet:string}>,
     *   modus_label:?string,
     *   modus_steps:array<int, string>,
     *   safe_note:?string
     * }
     */
    public function analyze(string $text): array
    {
        $normalized = $this->normalize($text);
        $score = 0;
        $flags = [];
        $categoryWeights = [];

        foreach ($this->rules as $rule) {
            if (array_key_exists('active', $rule) && !$rule['active']) {
                continue;
            }
            $matches = [];
            $matched = @preg_match((string) $rule['pattern'], $normalized, $matches);
            if ($matched === 1) {
                $weight = (int) $rule['weight'];
                $cat = (string) ($rule['category'] ?? 'lainnya');
                $score += $weight;
                $categoryWeights[$cat] = ($categoryWeights[$cat] ?? 0) + $weight;

                $snippet = trim((string) ($matches[0] ?? ''));
                if (mb_strlen($snippet, 'UTF-8') > 65) {
                    $snippet = mb_substr($snippet, 0, 62, 'UTF-8') . '…';
                }

                $flags[] = [
                    'id'       => isset($rule['id']) ? (int) $rule['id'] : null,
                    'code'     => (string) $rule['code'],
                    'category' => $cat,
                    'label'    => (string) $rule['label'],
                    'reason'   => (string) $rule['reason'],
                    'weight'   => $weight,
                    'snippet'  => $snippet,
                ];
            }
        }

        // Penyesuaian konteks pesan sah (menekan false positive pada OTP satu arah / USSD resmi / edukasi anti-scam)
        $safeNote = null;
        if ($score > 0 && $this->isLegitimateContext($normalized, $flags)) {
            $score = max(0, $score - 35);
            $safeNote = 'Pesan ini menyebut istilah sensitif (seperti OTP, PIN, atau promo), tetapi memiliki ciri notifikasi resmi satu arah atau pesan edukasi keamanan tanpa tautan pencurian data.';
        }

        usort($flags, static fn (array $a, array $b): int => $b['weight'] <=> $a['weight']);
        $score = min(100, $score);
        $level = $this->levelFor($score);

        $modusLabel = null;
        $modusSteps = [];
        if ($level !== 'low' && $categoryWeights) {
            // Utamakan kategori modus spesifik dibanding taktik pendukung ('tekanan')
            $specificWeights = $categoryWeights;
            if (count($specificWeights) > 1) {
                unset($specificWeights['tekanan']);
            }
            arsort($specificWeights);
            $topCat = (string) array_key_first($specificWeights);
            if (isset(self::MODUS_INFO[$topCat])) {
                $modusLabel = self::MODUS_INFO[$topCat]['label'];
                $modusSteps = self::MODUS_INFO[$topCat]['steps'];
            }
        }

        return [
            'score'       => $score,
            'level'       => $level,
            'flags'       => $flags,
            'modus_label' => $modusLabel,
            'modus_steps' => $modusSteps,
            'safe_note'   => $safeNote,
        ];
    }

    public function levelFor(int $score): string
    {
        if ($score >= $this->dangerAt) {
            return 'high';
        }
        if ($score >= $this->warnAt) {
            return 'medium';
        }
        return 'low';
    }

    /**
     * Deteksi apakah pesan yang memicu kata kunci sebenarnya adalah notifikasi resmi satu arah
     * (mis. SMS pengiriman OTP asli, instruksi USSD operator *363#/*247#, atau edukasi anti-penipuan).
     *
     * @param array<int, array<string, mixed>> $flags
     */
    private function isLegitimateContext(string $normalized, array $flags): bool
    {
        // Bila ada tautan mencurigakan, file APK, atau instruksi transfer rekening pribadi, BUKAN pesan sah
        foreach ($flags as $f) {
            if (in_array($f['code'], ['domain_mencurigakan', 'tautan_pendek', 'apk_aplikasi', 'instruksi_transfer_rekening', 'minta_pinjam_kenalan', 'modus_survei_properti'], true)) {
                return false;
            }
        }
        if (preg_match('~(https?://|www\.|bit\.ly|s\.id|t\.ly|wa\.me|t\.me|blogspot|jimdo|weebly|webs\.com)~u', $normalized) === 1) {
            return false;
        }

        // 1. Peringatan keamanan resmi ("jangan bagikan kode ini kepada siapa pun", "hati-hati penipuan")
        if (preg_match('~(jangan (pernah )?(bagikan|berikan|kasih|sebar)|hati-?hati.{0,30}penipuan|waspadai penipuan)~u', $normalized) === 1) {
            return true;
        }

        // 2. Pengiriman OTP/PIN satu arah atau USSD resmi (*247#, *363#, *123#) tanpa meminta dikirim balik
        if (
            preg_match('~(\b(nomor|kode) otp (anda|kamu) (adalah )?\[?\d{4,8}\]?|\bpin baru \w+ anda adalah \d+|masukkan pin:\s*\d{4}\s*jika diminta|melalui \*\d{3}# menggunakan pin|tcash tap anda telah aktif|poin senyum anda)~u', $normalized) === 1
            && preg_match('~(kirim|bagikan|sebutkan|balas|hubungi|transfer)~u', $normalized) !== 1
        ) {
            return true;
        }

        return false;
    }

    public function normalize(string $text): string
    {
        // 1. Hapus karakter tak terlihat (zero-width, soft-hyphen, directional marks)
        $text = preg_replace('/[\x{00AD}\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2060}-\x{2064}\x{FEFF}]/u', '', $text) ?? $text;
        // 2. Normalisasi huruf homoglyph (Cyrillic/Fullwidth mirip Latin) yang sering dipakai evasi phishing
        $text = strtr($text, [
            'А' => 'a', 'а' => 'a', 'Е' => 'e', 'е' => 'e', 'О' => 'o', 'о' => 'o',
            'Р' => 'p', 'р' => 'p', 'С' => 'c', 'с' => 'c', 'Т' => 't', 'т' => 't',
            'Х' => 'x', 'х' => 'x', 'У' => 'y', 'у' => 'y', 'І' => 'i', 'і' => 'i',
        ]);
        $text = mb_strtolower($text, 'UTF-8');
        // 3. Bersihkan format tebal/miring WhatsApp (*kata* atau _kata_) tanpa merusak USSD (*363#) atau URL
        $text = preg_replace('/(?<!\S)\*(\p{L}[^*\n]{0,60}\p{L})\*(?!\S)/u', '$1', $text) ?? $text;
        // 4. Normalisasi evasi ejaan spasi/angka pada kata kunci sensitif ("0tp", "o t p", "k o d e", "p i n")
        $text = preg_replace('/\b0tp\b/u', 'otp', $text) ?? $text;
        $text = preg_replace('/\bo[\s.\-_]+t[\s.\-_]+p\b/u', 'otp', $text) ?? $text;
        $text = preg_replace('/\bp[\s.\-_]+i[\s.\-_]+n\b/u', 'pin', $text) ?? $text;
        $text = preg_replace('/\bk[\s.\-_]+o[\s.\-_]+d[\s.\-_]+e\b/u', 'kode', $text) ?? $text;

        return preg_replace('/\s+/u', ' ', $text) ?? $text;
    }
}
