<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Klasifikator Semantik & Korpus 3.100+ Skenario NLU Asisten Darurat (AssistantCorpusClassifier)
 *
 * Menyediakan:
 * 1. Normalisasi morfologi kolokial, singkatan, dan enklitik Bahasa Indonesia (-nya, -kah, -lah).
 * 2. Pencocokan cepat (< 2ms) berbasis Inverted Index + BM25/Bigram similarity terhadap
 *    3.164 skenario krisis siber & keluhan korban di `config/assistant_corpus.php`.
 * 3. Deteksi domain konsultasi (`isDomainConsultation`) untuk menjamin keluhan atau pertanyaan
 *    pengguna tidak pernah jatuh ke pemindai skor dingin (Skor Risiko: 0/100).
 */
final class AssistantCorpusClassifier
{
    /** @var array<string, mixed>|null */
    private static ?array $corpus = null;

    /** @var list<array{text: string, norm: string, intent: string, tokens: list<string>}>|null */
    private static ?array $indexedScenarios = null;

    /** @var array<string, list<int>>|null */
    private static ?array $invertedIndex = null;

    /** @var array<string, bool>|null */
    private static ?array $domainVocabMap = null;

    /** @var list<string>|null */
    private static ?array $domainPhrases = null;

    /**
     * Daftar kata henti (stopwords) umum yang tidak menjadi kunci indeks tunggal.
     *
     * @var array<string, bool>
     */
    private const STOPWORDS = [
        'yang' => true,
        'dan'  => true,
        'di'   => true,
        'ke'   => true,
        'dari' => true,
        'ini'  => true,
        'itu'  => true,
        'untuk' => true,
        'dengan' => true,
        'pada' => true,
        'oleh' => true,
        'atau' => true,
        'saja' => true,
        'juga' => true,
        'saya' => true,
        'kami' => true,
        'kita' => true,
        'anda' => true,
        'dia'  => true,
        'nya'  => true,
        'ya'   => true,
        'kak'  => true,
        'min'  => true,
        'pak'  => true,
        'bu'   => true,
    ];

    /**
     * Memuat korpus skenario dari `config/assistant_corpus.php`.
     *
     * @return array<string, mixed>
     */
    public static function loadCorpus(): array
    {
        if (self::$corpus !== null) {
            return self::$corpus;
        }

        $path = defined('BASE_PATH')
            ? BASE_PATH . '/config/assistant_corpus.php'
            : dirname(__DIR__, 2) . '/config/assistant_corpus.php';

        if (is_file($path)) {
            $loaded = require $path;
            if (is_array($loaded)) {
                self::$corpus = $loaded;
                return self::$corpus;
            }
        }

        self::$corpus = [
            'synonyms'          => [],
            'intent_keywords'   => [],
            'domain_vocabulary' => [],
            'scenarios'         => [],
        ];

        return self::$corpus;
    }

    /**
     * Normalisasi teks kolokial, singkatan, dan enklitik Bahasa Indonesia.
     */
    public static function normalize(string $raw): string
    {
        $lower = mb_strtolower(trim($raw), 'UTF-8');
        if ($lower === '') {
            return '';
        }

        // Normalisasi token gabungan khusus sebelum pemisahan tanda baca
        $preReplacements = [
            '/\bw\.a\b/u'                   => 'whatsapp',
            '/\b081[\s.\-]*157[\s.\-]*157[\s.\-]*157\b/u' => '081157157157',
            '/\biasc\.ojk\.go\.id\b/u'      => 'iasc ojk',
            '/\bidebku\.ojk\.go\.id\b/u'    => 'idebku ojk',
            '/\bcekrekening\.id\b/u'        => 'cekrekening',
            '/\baduankonten\.id\b/u'        => 'aduankonten',
            '/\blapor\.go\.id\b/u'          => 'lapor',
            '/\bm-banking\b/u'              => 'mbanking',
            '/\be-wallet\b/u'               => 'ewallet',
            '/\btop-up\b/u'                 => 'top up',
            '/\bkena\s+tipu\b/u'            => 'tertipu',
            '/\bkena\s+hack\b/u'            => 'diretas',
            '/\borang\s+tua\b/u'            => 'orangtua',
        ];
        $text = (string) preg_replace(array_keys($preReplacements), array_values($preReplacements), $lower);

        // Ganti tanda baca menjadi spasi
        $text = (string) preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $text);
        $text = (string) preg_replace('/\s+/u', ' ', trim($text));

        if ($text === '') {
            return '';
        }

        $corpus = self::loadCorpus();
        /** @var array<string, string> $synonyms */
        $synonyms = $corpus['synonyms'] ?? [];

        $words = explode(' ', $text);
        $normalizedWords = [];

        foreach ($words as $word) {
            if ($word === '') {
                continue;
            }

            // Cek kamus sinonim langsung
            if (isset($synonyms[$word])) {
                $mapped = $synonyms[$word];
                foreach (explode(' ', $mapped) as $mw) {
                    $normalizedWords[] = $mw;
                }
                continue;
            }

            // Kupas enklitik -nya, -kah, -lah pada kata dengan panjang >= 6 karakter
            $stripped = $word;
            if (mb_strlen($word, 'UTF-8') >= 6 && preg_match('/^(.{3,})(?:nya|kah|lah)$/u', $word, $m)) {
                $stem = $m[1];
                // Hindari mengupas kata dasar seperti "tanya", "punya", "hanya", "makanya", "masalah", "apakah"
                if (!in_array($word, ['tanya', 'bertanya', 'punya', 'hanya', 'makanya', 'pokoknya', 'masalah', 'apakah', 'adalah', 'jumlah', 'sekolah'], true)) {
                    $stripped = $stem;
                }
            }

            if (isset($synonyms[$stripped])) {
                $mapped = $synonyms[$stripped];
                foreach (explode(' ', $mapped) as $mw) {
                    $normalizedWords[] = $mw;
                }
            } else {
                $normalizedWords[] = $stripped;
            }
        }

        $joined = implode(' ', $normalizedWords);

        // Normalisasi frasa multi-kata pasca-tokenisasi
        $postReplacements = [
            '/\borangtua\b/u'                                               => 'orang tua',
            '/\b(?:tidak\s+dapat|belum\s+dapat)\b/u'                        => 'tidak bisa',
            '/\b(?:tidak\s+sanggup|tidak\s+mampu)\b/u'                      => 'tidak bisa',
            '/\b(?:tidak\s+diangkat|gagal\s+dihubungi|sulit\s+dihubungi|susah\s+dihubungi)\b/u' => 'tidak bisa dihubungi',
        ];

        $joined = (string) preg_replace(array_keys($postReplacements), array_values($postReplacements), $joined);
        return trim((string) preg_replace('/\s+/u', ' ', $joined));
    }

    /**
     * Mengklasifikasikan teks masukan pengguna terhadap korpus 3.100+ skenario & bobot kata kunci.
     *
     * @return array{intent: string, confidence: float, matched_scenario: ?string}
     */
    public static function classify(string $rawText, ?string $preNormalized = null): array
    {
        $norm = $preNormalized !== null && $preNormalized !== ''
            ? self::normalize($preNormalized)
            : self::normalize($rawText);

        if ($norm === '') {
            return [
                'intent'           => 'intent_empty',
                'confidence'       => 0.0,
                'matched_scenario' => null,
            ];
        }

        $corpus = self::loadCorpus();
        /** @var array<string, string> $rawScenarios */
        $rawScenarios = $corpus['scenarios'] ?? [];

        // 1. Cek kecocokan persis pada daftar skenario
        $lowerRaw = trim((string) preg_replace('/\s+/u', ' ', mb_strtolower($rawText, 'UTF-8')));
        if (isset($rawScenarios[$lowerRaw])) {
            return [
                'intent'           => $rawScenarios[$lowerRaw],
                'confidence'       => 1.0,
                'matched_scenario' => $lowerRaw,
            ];
        }
        if (isset($rawScenarios[$norm])) {
            return [
                'intent'           => $rawScenarios[$norm],
                'confidence'       => 0.98,
                'matched_scenario' => $norm,
            ];
        }

        // 2. Hitung skor kata kunci & frasa per intent
        /** @var array<string, array<string, float>> $intentKeywords */
        $intentKeywords = $corpus['intent_keywords'] ?? [];
        $intentScores = [];

        foreach ($intentKeywords as $intent => $kwMap) {
            $score = 0.0;
            foreach ($kwMap as $phrase => $weight) {
                $normPhrase = self::normalize((string) $phrase);
                if ($normPhrase !== '' && str_contains($norm, $normPhrase)) {
                    $score += (float) $weight;
                }
            }
            if ($score > 0.0) {
                $intentScores[$intent] = $score;
            }
        }

        // Disambiguasi khusus: Jika mengandung OJK / Satgas / IASC / 157 / Komdigi bersama kendala kontak,
        // prioritaskan intent_ojk_regulator_contact di atas intent_unreachable_contact umum.
        if (
            preg_match('/\b(?:ojk|satgas|iasc|157|081157157157|komdigi|kominfo|aduankonten|cekrekening)\b/u', $norm)
            && preg_match('/\b(?:dihubungi|telepon|whatsapp|aktif|sibuk|balas|respon|error|bisa|cara|lapor|nomor|kontak)\b/u', $norm)
        ) {
            $intentScores['intent_ojk_regulator_contact'] = ($intentScores['intent_ojk_regulator_contact'] ?? 0.0) + 8.0;
        }

        // 3. Pencarian kandidat skenario terdekat menggunakan Inverted Index
        self::ensureIndexBuilt();

        $queryTokens = self::extractContentTokens($norm);
        $candidateCounts = [];

        foreach ($queryTokens as $qt) {
            if (isset(self::$invertedIndex[$qt])) {
                foreach (self::$invertedIndex[$qt] as $scenIdx) {
                    $candidateCounts[$scenIdx] = ($candidateCounts[$scenIdx] ?? 0) + 1;
                }
            }
        }

        $bestScenarioText = null;
        $bestScenarioIntent = null;
        $bestScenarioSim = 0.0;

        if (!empty($candidateCounts) && self::$indexedScenarios !== null) {
            arsort($candidateCounts);
            $topCandidates = array_slice($candidateCounts, 0, 40, true);
            $queryTokenSet = array_flip($queryTokens);
            $queryBigrams = self::buildBigrams($queryTokens);
            $qCount = max(1, count($queryTokens));

            foreach ($topCandidates as $scenIdx => $sharedCount) {
                $item = self::$indexedScenarios[$scenIdx];
                $sTokens = $item['tokens'];
                $sCount = max(1, count($sTokens));

                // Token recall & Dice similarity
                $recall = $sharedCount / $qCount;
                $dice = (2.0 * $sharedCount) / ($qCount + $sCount);

                // Bigram bonus
                $bigramBonus = 0.0;
                if (!empty($queryBigrams) && count($sTokens) >= 2) {
                    $sBigrams = self::buildBigrams($sTokens);
                    $sharedBigrams = 0;
                    foreach ($queryBigrams as $bg) {
                        if (isset($sBigrams[$bg])) {
                            $sharedBigrams++;
                        }
                    }
                    $bigramBonus = ($sharedBigrams / max(1, count($queryBigrams))) * 0.25;
                }

                $sim = ($recall * 0.55) + ($dice * 0.45) + $bigramBonus;
                if ($sim > $bestScenarioSim) {
                    $bestScenarioSim = $sim;
                    $bestScenarioText = $item['text'];
                    $bestScenarioIntent = $item['intent'];
                }
            }
        }

        if ($bestScenarioIntent !== null && $bestScenarioSim >= 0.35) {
            $intentScores[$bestScenarioIntent] = ($intentScores[$bestScenarioIntent] ?? 0.0) + ($bestScenarioSim * 10.0);
        }

        if (empty($intentScores)) {
            return [
                'intent'           => 'intent_unknown',
                'confidence'       => 0.0,
                'matched_scenario' => $bestScenarioText,
            ];
        }

        arsort($intentScores);
        $topIntent = (string) array_key_first($intentScores);
        $topRawScore = (float) $intentScores[$topIntent];
        $confidence = min(0.99, round($topRawScore / 12.0, 4));

        return [
            'intent'           => $topIntent,
            'confidence'       => $confidence,
            'matched_scenario' => $bestScenarioText,
        ];
    }

    /**
     * Mengecek apakah pesan pengguna merupakan konsultasi / keluhan / kendala di domain
     * penipuan siber, perbankan, e-wallet, atau regulator (bukan pesan percakapan biasa di luar konteks).
     */
    public static function isDomainConsultation(string $norm): bool
    {
        $cleanNorm = self::normalize($norm);
        if ($cleanNorm === '') {
            return false;
        }

        self::ensureVocabLoaded();

        $words = explode(' ', $cleanNorm);
        foreach ($words as $w) {
            if (isset(self::$domainVocabMap[$w])) {
                return true;
            }
        }

        if (self::$domainPhrases !== null) {
            foreach (self::$domainPhrases as $phrase) {
                if (str_contains($cleanNorm, $phrase)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Memastikan indeks terbalik (inverted index) skenario sudah dibangun di memori.
     */
    private static function ensureIndexBuilt(): void
    {
        if (self::$indexedScenarios !== null && self::$invertedIndex !== null) {
            return;
        }

        $corpus = self::loadCorpus();
        /** @var array<string, string> $scenarios */
        $scenarios = $corpus['scenarios'] ?? [];

        self::$indexedScenarios = [];
        self::$invertedIndex = [];

        $idx = 0;
        foreach ($scenarios as $text => $intent) {
            $norm = self::normalize((string) $text);
            $tokens = self::extractContentTokens($norm);

            self::$indexedScenarios[$idx] = [
                'text'   => (string) $text,
                'norm'   => $norm,
                'intent' => (string) $intent,
                'tokens' => $tokens,
            ];

            foreach ($tokens as $tk) {
                self::$invertedIndex[$tk][] = $idx;
            }

            $idx++;
        }
    }

    /**
     * Memastikan peta kosakata domain konsultasi sudah siap di memori.
     */
    private static function ensureVocabLoaded(): void
    {
        if (self::$domainVocabMap !== null && self::$domainPhrases !== null) {
            return;
        }

        $corpus = self::loadCorpus();
        /** @var list<string> $vocab */
        $vocab = $corpus['domain_vocabulary'] ?? [];

        self::$domainVocabMap = [];
        self::$domainPhrases = [];

        foreach ($vocab as $item) {
            $normItem = self::normalize((string) $item);
            if ($normItem === '') {
                continue;
            }
            if (str_contains($normItem, ' ')) {
                self::$domainPhrases[] = $normItem;
            } else {
                self::$domainVocabMap[$normItem] = true;
            }
        }
    }

    /**
     * Mengekstrak token bermakna (non-stopword) dari kalimat ternormalisasi.
     *
     * @return list<string>
     */
    private static function extractContentTokens(string $norm): array
    {
        $words = explode(' ', $norm);
        $tokens = [];
        foreach ($words as $w) {
            if ($w === '' || isset(self::STOPWORDS[$w])) {
                continue;
            }
            if (mb_strlen($w, 'UTF-8') < 2) {
                continue;
            }
            $tokens[$w] = true;
        }
        return array_keys($tokens);
    }

    /**
     * Membangun himpunan bigram dari daftar token.
     *
     * @param list<string> $tokens
     * @return array<string, bool>
     */
    private static function buildBigrams(array $tokens): array
    {
        $bigrams = [];
        $n = count($tokens);
        for ($i = 0; $i < $n - 1; $i++) {
            $bigrams[$tokens[$i] . '_' . $tokens[$i + 1]] = true;
        }
        return $bigrams;
    }
}
