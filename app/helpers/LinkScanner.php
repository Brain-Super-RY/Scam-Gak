<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Pemindai dan penguji tautan mencurigakan tingkat lanjut:
 * - Layer 1: Heuristik Statis & Typosquatting (cepat, offline)
 * - Layer 2: Penelusuran URL Pemendek Aman (Unshortener tanpa mengunduh konten bodi)
 * - Layer 3: Verifikasi DNS & Resolusi Host (memastikan domain aktif/fiktif)
 * - Layer 4: Integrasi API Keamanan (Google Safe Browsing v4 & VirusTotal v3)
 *
 * Murni native PHP 8.5+, 0 dependensi luar, timeout ketat & aman dari SSRF/ReDoS.
 */
final class LinkScanner
{
    /** Daftar IP privat / lokal yang dilarang (Proteksi SSRF) */
    private const BLOCKED_IP_RANGES = [
        '10.0.0.0/8',
        '172.16.0.0/12',
        '192.168.0.0/16',
        '127.0.0.0/8',
        '0.0.0.0/8',
        '169.254.0.0/16',
        '::1/128',
        'fc00::/7',
        'fe80::/10',
    ];

    /**
     * Memeriksa daftar tautan yang diekstrak dari EntityExtractor.
     *
     * @param array<int, array{url:string, host:string, is_shortener:bool, is_spoof:bool, is_official:bool, target_brand:?string, official_domain:?string, warning:?string, label:string}> $urls
     * @return array<int, array{
     *   original_url: string,
     *   expanded_url: ?string,
     *   host: string,
     *   is_shortener: bool,
     *   is_spoof: bool,
     *   is_official: bool,
     *   target_brand: ?string,
     *   official_domain: ?string,
     *   dns_active: bool,
     *   threat_verdict: string,
     *   threat_score: int,
     *   threat_source: string,
     *   details: string,
     *   badge_class: string
     * }>
     */
    public static function scanAll(array $urls): array
    {
        $results = [];
        foreach ($urls as $u) {
            $results[] = self::scanSingle($u);
        }
        return $results;
    }

    /**
     * Memeriksa satu entri URL secara mendalam.
     *
     * @param array{url:string, host:string, is_shortener:bool, is_spoof:bool, is_official:bool, target_brand:?string, official_domain:?string, warning:?string, label:string} $u
     * @return array{
     *   original_url: string,
     *   expanded_url: ?string,
     *   host: string,
     *   is_shortener: bool,
     *   is_spoof: bool,
     *   is_official: bool,
     *   target_brand: ?string,
     *   official_domain: ?string,
     *   dns_active: bool,
     *   threat_verdict: string,
     *   threat_score: int,
     *   threat_source: string,
     *   details: string,
     *   badge_class: string
     * }
     */
    public static function scanSingle(array $u): array
    {
        $origUrl = $u['url'];
        $host = $u['host'];
        $isShortener = $u['is_shortener'] ?? false;
        $isSpoof = $u['is_spoof'] ?? false;
        $isOfficial = $u['is_official'] ?? false;
        $targetBrand = $u['target_brand'] ?? null;
        $officialDomain = $u['official_domain'] ?? null;

        $expandedUrl = null;
        $expandedHost = null;

        // 1. Jika ini URL pemendek, bongkar URL aslinya secara aman (Head-Only)
        if ($isShortener) {
            $expandedUrl = self::safeUnshorten($origUrl);
            if ($expandedUrl !== null) {
                $pHost = parse_url($expandedUrl, PHP_URL_HOST);
                if (is_string($pHost)) {
                    $expandedHost = strtolower($pHost);
                    // Periksa apakah URL yang dibongkar adalah domain tiruan
                    $spoofCheck = EntityExtractor::checkDomainSpoof($expandedHost);
                    if ($spoofCheck !== null) {
                        $isSpoof = $spoofCheck['is_spoof'];
                        $isOfficial = $spoofCheck['is_official'];
                        $targetBrand = $spoofCheck['target_brand'];
                        $officialDomain = $spoofCheck['official_domain'];
                    }
                }
            }
        }

        $activeHost = $expandedHost ?: $host;

        // 2. DNS Resolution: Periksa apakah host aktif
        $dnsActive = self::checkDnsActive($activeHost);

        // 3. Layer Threat Intel API (Google Safe Browsing / VirusTotal) bila API Key tersedia
        $effectiveUrl = $expandedUrl ?: $origUrl;
        $apiThreat = self::queryThreatIntelApi($effectiveUrl);

        // 4. Sintesis Skor & Keputusan (Verdict)
        $threatVerdict = 'Belum Ditemukan Indikasi Mencurigakan';
        $threatScore = 0;
        $threatSource = 'Heuristik Lokal';
        $details = 'Tautan tidak menunjukkan tanda-tanda mencurigakan.';
        $badgeClass = 'neutral';

        // Deteksi trik manipulasi URL: Userinfo Masking (@ trick)
        $hasUserInfoMask = (bool) preg_match('#^https?://[^/]+@[^/]+#i', $origUrl);

        // Deteksi unduhan langsung berkas aplikasi APK Android berbahaya
        $hasApkPayload = (bool) preg_match('/(\.apk(\?|#|$)|[\?&](?:file|download|apk|app)=[^&]+\.apk)/i', $effectiveUrl);

        // Deteksi Top-Level Domain (TLD) berisiko tinggi yang sering disalahgunakan untuk phishing/scam
        $highRiskTldPattern = '/\.(top|buzz|rest|kim|fit|click|work|monster|sbs|bond|icu|quest|mom|bar|cfd|gq|cf|ml|tk|ga)$/i';
        $hasHighRiskTld = (bool) preg_match($highRiskTldPattern, $activeHost);

        // Deteksi tautan situs judi online, taruhan, atau slot gacor
        $judolUrlPattern = '/(slot|gacor|maxwin|judol|sbobet|pragmatic|olympus|zeus|mahjong|scatter|poker88|togel|casino|depo\d+|bet\d+|agen\d+|bandar\d+)/i';
        $isJudolLink = (bool) preg_match($judolUrlPattern, $activeHost . '/' . ($effectiveUrl ? (string) parse_url($effectiveUrl, PHP_URL_PATH) : ''));

        if ($apiThreat !== null && $apiThreat['is_threat']) {
            $threatVerdict = 'Berbahaya (' . $apiThreat['type'] . ')';
            $threatScore = 95;
            $threatSource = $apiThreat['source'];
            $details = $apiThreat['details'];
            $badgeClass = 'danger';
        } elseif ($hasApkPayload) {
            $threatVerdict = 'Tautan Pengunduh APK Berbahaya';
            $threatScore = 95;
            $threatSource = 'Inspeksi Payload Ekstensi APK';
            $details = 'Tautan mengarah langsung ke pengunduhan file aplikasi Android (.APK) yang berisiko tinggi menyadap SMS/OTP.';
            $badgeClass = 'danger';
        } elseif ($hasUserInfoMask) {
            $threatVerdict = 'Tautan Menyesatkan (Userinfo Masking)';
            $threatScore = 85;
            $threatSource = 'Inspeksi Struktur URL';
            $details = 'Tautan menyembunyikan alamat server asli menggunakan tanda @ untuk mengelabui pembaca seolah-olah situs resmi.';
            $badgeClass = 'danger';
        } elseif ($isSpoof) {
            $threatVerdict = 'Domain Penyamaran (Phishing)';
            $threatScore = 90;
            $threatSource = 'Heuristik Typosquatting';
            $details = "Domain menyamar sebagai {$targetBrand}. Alamat resmi seharusnya adalah {$officialDomain}.";
            $badgeClass = 'danger';
        } elseif ($isJudolLink && !$isOfficial) {
            $threatVerdict = 'Tautan Situs Judi Online / Slot Gacor';
            $threatScore = 80;
            $threatSource = 'Heuristik Domain Perjudian';
            $details = 'Tautan mengarah ke situs judi online, taruhan ilegal, atau mesin slot gacor.';
            $badgeClass = 'danger';
        } elseif ($isShortener) {
            if ($expandedUrl !== null) {
                $threatVerdict = 'Tautan Pendek Terbongkar';
                $threatScore = 40;
                $threatSource = 'Unshortener Sandboxing';
                $details = "Tautan pendek mengarah ke: {$expandedUrl}";
                $badgeClass = 'warn';
            } else {
                $threatVerdict = 'Tautan Pendek Berisiko';
                $threatScore = 50;
                $threatSource = 'Heuristik Tautan';
                $details = 'Tautan penyingkat menyembunyikan alamat tujuan sebenarnya dan gagal diurai.';
                $badgeClass = 'warn';
            }
        } elseif ($isOfficial) {
            $threatVerdict = 'Domain Resmi Terverifikasi';
            $threatScore = 0;
            $threatSource = 'Daftar Otoritas Brand';
            $details = "Domain resmi yang terdaftar sah milik {$targetBrand}.";
            $badgeClass = 'safe';
        } elseif ($hasHighRiskTld) {
            $threatVerdict = 'Domain Berisiko Tinggi (TLD Rawan Phishing)';
            $threatScore = 65;
            $threatSource = 'Heuristik Reputasi TLD';
            $details = 'Domain menggunakan ekstensi yang sangat sering disalahgunakan dalam kampanye penipuan dan malware.';
            $badgeClass = 'warn';
        } elseif (!$dnsActive && $activeHost !== '') {
            $threatVerdict = 'Domain Tidak Aktif / Fiktif';
            $threatScore = 35;
            $threatSource = 'Verifikasi DNS';
            $details = 'Domain tidak memiliki catatan DNS A yang valid (mungkin domain sekali pakai atau sudah diblokir).';
            $badgeClass = 'warn';
        }

        return [
            'original_url'    => $origUrl,
            'expanded_url'    => $expandedUrl,
            'host'            => $activeHost,
            'is_shortener'    => $isShortener,
            'is_spoof'        => $isSpoof,
            'is_official'     => $isOfficial,
            'target_brand'    => $targetBrand,
            'official_domain' => $officialDomain,
            'dns_active'      => $dnsActive,
            'threat_verdict'  => $threatVerdict,
            'threat_score'    => $threatScore,
            'threat_source'   => $threatSource,
            'details'         => $details,
            'badge_class'     => $badgeClass,
        ];
    }

    /**
     * Membongkar URL pemendek secara aman:
     * - Hanya membaca header Location (tanpa unduh bodi)
     * - Timeout ketat 2 detik
     * - Validasi anti-SSRF pada target IP
     */
    public static function safeUnshorten(string $url): ?string
    {
        static $cache = [];
        if (isset($cache[$url])) {
            return $cache[$url];
        }

        $rawUrl = str_starts_with($url, 'http://') || str_starts_with($url, 'https://')
            ? $url
            : 'https://' . $url;

        $host = parse_url($rawUrl, PHP_URL_HOST);
        if (!is_string($host) || self::isPrivateHost($host)) {
            return $cache[$url] = null;
        }

        $ctx = stream_context_create([
            'http' => [
                'method'          => 'HEAD',
                'timeout'         => 0.6,
                'follow_location' => 0,
                'max_redirects'   => 0,
                'user_agent'      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'ignore_errors'   => true,
            ],
            'ssl' => [
                'verify_peer'      => false,
                'verify_peer_name' => false,
            ],
        ]);

        $headers = @get_headers($rawUrl, false, $ctx);
        if (!is_array($headers) || empty($headers)) {
            return $cache[$url] = null;
        }

        foreach ($headers as $header) {
            if (stripos($header, 'Location:') === 0) {
                $target = trim(substr($header, 9));
                if ($target !== '' && (str_starts_with($target, 'http://') || str_starts_with($target, 'https://'))) {
                    $targetHost = parse_url($target, PHP_URL_HOST);
                    if (is_string($targetHost) && !self::isPrivateHost($targetHost)) {
                        return $cache[$url] = $target;
                    }
                }
            }
        }

        return $cache[$url] = null;
    }

    /**
     * Memeriksa keberadaan catatan DNS A untuk host tertentu.
     */
    public static function checkDnsActive(string $host): bool
    {
        if ($host === '' || self::isPrivateHost($host)) {
            return false;
        }

        try {
            $records = @dns_get_record($host, DNS_A);
            return is_array($records) && !empty($records);
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Memanggil Google Safe Browsing Lookup API v4 atau VirusTotal v3 jika API Key dikonfigurasi.
     *
     * @return array{is_threat:bool, type:string, source:string, details:string}|null
     */
    public static function queryThreatIntelApi(string $url): ?array
    {
        $gsbKey = env('SAFE_BROWSING_API_KEY');
        if (!empty($gsbKey) && is_string($gsbKey) && $gsbKey !== 'your_api_key_here') {
            $res = self::queryGoogleSafeBrowsing($url, $gsbKey);
            if ($res !== null) {
                return $res;
            }
        }

        $vtKey = env('VIRUSTOTAL_API_KEY');
        if (!empty($vtKey) && is_string($vtKey) && $vtKey !== 'your_api_key_here') {
            $res = self::queryVirusTotal($url, $vtKey);
            if ($res !== null) {
                return $res;
            }
        }

        return null;
    }

    /**
     * Integrasi Google Safe Browsing v4
     */
    private static function queryGoogleSafeBrowsing(string $url, string $apiKey): ?array
    {
        $endpoint = 'https://safebrowsing.googleapis.com/v4/threatMatches:find?key=' . urlencode($apiKey);

        $payload = json_encode([
            'client' => [
                'clientId'      => 'scamgak-app',
                'clientVersion' => '1.0.0',
            ],
            'threatInfo' => [
                'threatTypes'      => ['MALWARE', 'SOCIAL_ENGINEERING', 'UNWANTED_SOFTWARE', 'POTENTIALLY_HARMFUL_APPLICATION'],
                'platformTypes'    => ['ANY_PLATFORM'],
                'threatEntryTypes' => ['URL'],
                'threatEntries'    => [['url' => $url]],
            ],
        ], JSON_THROW_ON_ERROR);

        $ctx = stream_context_create([
            'http' => [
                'method'        => 'POST',
                'header'        => "Content-Type: application/json\r\nConnection: close\r\n",
                'content'       => $payload,
                'timeout'       => 2.5,
                'ignore_errors' => true,
            ],
        ]);

        $rawResponse = @file_get_contents($endpoint, false, $ctx);
        if ($rawResponse === false) {
            return null;
        }

        try {
            $json = json_decode($rawResponse, true, 512, JSON_THROW_ON_ERROR);
            if (!empty($json['matches'])) {
                $match = $json['matches'][0];
                $type = $match['threatType'] ?? 'SOCIAL_ENGINEERING';
                $friendlyType = match ($type) {
                    'MALWARE' => 'Perangkat Perusak / Malware',
                    'SOCIAL_ENGINEERING' => 'Situs Penipuan / Phishing',
                    'POTENTIALLY_HARMFUL_APPLICATION' => 'Aplikasi Berbahaya',
                    default => 'Ancaman Keamanan Web'
                };
                return [
                    'is_threat' => true,
                    'type'      => $friendlyType,
                    'source'    => 'Google Safe Browsing API',
                    'details'   => "Teridentifikasi dalam basis data ancaman global Google sebagai {$friendlyType}.",
                ];
            }
            return [
                'is_threat' => false,
                'type'      => 'Clean',
                'source'    => 'Google Safe Browsing API',
                'details'   => 'Tidak terdaftar dalam daftar hitam Google Safe Browsing.',
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Integrasi VirusTotal API v3
     */
    private static function queryVirusTotal(string $url, string $apiKey): ?array
    {
        // URL ID di VirusTotal v3 adalah base64 string tanpa padding '='
        $urlId = rtrim(strtr(base64_encode($url), '+/', '-_'), '=');
        $endpoint = 'https://www.virustotal.com/api/v3/urls/' . $urlId;

        $ctx = stream_context_create([
            'http' => [
                'method'        => 'GET',
                'header'        => "x-apikey: {$apiKey}\r\nConnection: close\r\n",
                'timeout'       => 2.5,
                'ignore_errors' => true,
            ],
        ]);

        $rawResponse = @file_get_contents($endpoint, false, $ctx);
        if ($rawResponse === false) {
            return null;
        }

        try {
            $json = json_decode($rawResponse, true, 512, JSON_THROW_ON_ERROR);
            $stats = $json['data']['attributes']['last_analysis_stats'] ?? null;
            if (is_array($stats)) {
                $malicious = (int) ($stats['malicious'] ?? 0);
                $suspicious = (int) ($stats['suspicious'] ?? 0);
                if ($malicious > 0 || $suspicious >= 2) {
                    return [
                        'is_threat' => true,
                        'type'      => 'Terdeteksi Berbahaya',
                        'source'    => 'VirusTotal Intelligence API',
                        'details'   => "Sebanyak {$malicious} vendor keamanan menandai tautan ini sebagai berbahaya/phishing.",
                    ];
                }
                return [
                    'is_threat' => false,
                    'type'      => 'Clean',
                    'source'    => 'VirusTotal Intelligence API',
                    'details'   => '0 vendor menandai tautan ini sebagai berbahaya di VirusTotal.',
                ];
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    /**
     * Memeriksa apakah host merupakan IP lokal/privat untuk mencegah SSRF.
     */
    public static function isPrivateHost(string $host): bool
    {
        $h = strtolower(trim($host));
        // Buang tanda kurung siku IPv6 standar URI (misal: [::1] -> ::1)
        $h = trim($h, '[]');

        if ($h === '' || $h === 'localhost' || $h === '127.0.0.1' || $h === '::1' || $h === '::' || $h === '0.0.0.0') {
            return true;
        }

        // Tangani alamat IPv4-mapped IPv6 (misal: ::ffff:127.0.0.1 -> 127.0.0.1)
        if (str_starts_with($h, '::ffff:')) {
            $mappedIp = substr($h, 7);
            if (filter_var($mappedIp, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                $h = $mappedIp;
            }
        }

        // Cek langsung jika ini adalah format IP numerik (v4 atau v6)
        if (filter_var($h, FILTER_VALIDATE_IP)) {
            $flags = FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE;
            return filter_var($h, FILTER_VALIDATE_IP, $flags) === false;
        }

        // Resolusi hostname ke alamat IP
        $ip = @gethostbyname($h);
        if ($ip === false || $ip === $h) {
            return false;
        }

        $flags = FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE;
        return filter_var($ip, FILTER_VALIDATE_IP, $flags) === false;
    }
}
