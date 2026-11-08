<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Ekstraktor entitas dari teks pesan mencurigakan:
 * - Tautan / URL & domain penyingkat (shortener)
 * - Berkas aplikasi berbahaya (.apk / .exe / .zip)
 * - Nomor rekening bank / e-wallet Indonesia
 * - Nomor telepon / WhatsApp pengirim
 *
 * Murni tanpa dependensi eksternal, cepat, dan aman dari ReDoS.
 */
final class EntityExtractor
{
    /** Daftar domain pemendek tautan yang sering dipakai menyembunyikan alamat penipuan */
    private const SHORTENERS = [
        'bit.ly', 's.id', 'tinyurl.com', 't.co', 'cutt.ly', 'shorturl.at',
        'is.gd', 'v.gd', 'rb.gy', 't.me', 'wa.me', 'linktr.ee', 'taplink.cc'
    ];

    /** Kata kunci nama bank / e-wallet di Indonesia */
    private const BANK_KEYWORDS = [
        'bca'      => 'Bank BCA',
        'bri'      => 'Bank BRI',
        'bni'      => 'Bank BNI',
        'mandiri'  => 'Bank Mandiri',
        'bsi'      => 'Bank Syariah Indonesia (BSI)',
        'cimb'     => 'CIMB Niaga',
        'danamon'  => 'Bank Danamon',
        'permata'  => 'Bank Permata',
        'jago'     => 'Bank Jago',
        'seabank'  => 'SeaBank',
        'dana'     => 'DANA',
        'gopay'    => 'GoPay',
        'ovo'      => 'OVO',
        'shopeepay'=> 'ShopeePay',
        'linkaja'  => 'LinkAja',
    ];

    /**
     * Pemetaan domain resmi vs kata kunci merek yang sering dipalsukan (Typosquatting/Homoglyph)
     */
    private const BRAND_DOMAINS = [
        'bca' => [
            'name'             => 'Bank BCA',
            'official_domains' => ['bca.co.id', 'klikbca.com'],
            'patterns'         => ['bca', 'klikbca', 'mybca'],
        ],
        'bri' => [
            'name'             => 'Bank BRI',
            'official_domains' => ['bri.co.id'],
            'patterns'         => ['brimo', 'bri'],
        ],
        'mandiri' => [
            'name'             => 'Bank Mandiri',
            'official_domains' => ['bankmandiri.co.id', 'mandirikartukredit.com'],
            'patterns'         => ['mandiri', 'livin'],
        ],
        'bni' => [
            'name'             => 'Bank BNI',
            'official_domains' => ['bni.co.id'],
            'patterns'         => ['bni'],
        ],
        'bsi' => [
            'name'             => 'Bank BSI',
            'official_domains' => ['bankbsi.co.id'],
            'patterns'         => ['bsi', 'bankbsi'],
        ],
        'dana' => [
            'name'             => 'DANA Indonesia',
            'official_domains' => ['dana.id'],
            'patterns'         => ['dana', 'daget'],
        ],
        'gopay' => [
            'name'             => 'GoPay / Gojek',
            'official_domains' => ['gojek.com', 'gopay.co.id'],
            'patterns'         => ['gopay', 'gojek'],
        ],
        'ovo' => [
            'name'             => 'OVO',
            'official_domains' => ['ovo.id'],
            'patterns'         => ['ovo'],
        ],
        'shopee' => [
            'name'             => 'Shopee / ShopeePay',
            'official_domains' => ['shopee.co.id', 'shopee.com'],
            'patterns'         => ['shopee', 'shopeepay'],
        ],
        'tokopedia' => [
            'name'             => 'Tokopedia',
            'official_domains' => ['tokopedia.com'],
            'patterns'         => ['tokopedia'],
        ],
        'telkomsel' => [
            'name'             => 'Telkomsel',
            'official_domains' => ['telkomsel.com'],
            'patterns'         => ['telkomsel'],
        ],
        'indosat' => [
            'name'             => 'Indosat Ooredoo Hutchison',
            'official_domains' => ['ioh.co.id', 'indosatooredoo.com', 'im3.id'],
            'patterns'         => ['indosat', 'im3'],
        ],
        'pajak' => [
            'name'             => 'Direktorat Jenderal Pajak (DJP)',
            'official_domains' => ['pajak.go.id'],
            'patterns'         => ['djp', 'pajak'],
        ],
        'polri' => [
            'name'             => 'Kepolisian RI / Korlantas',
            'official_domains' => ['polri.go.id', 'patrolisiber.id', 'etle-pmj.info'],
            'patterns'         => ['etle', 'patrolisiber', 'korlantas'],
        ],
    ];

    /** Kata kunci aksi penipuan yang sering digabung dalam nama domain */
    private const SPOOF_KEYWORDS = [
        'kaget', 'daget', 'info', 'promo', 'update', 'login', 'bantuan',
        'cs', 'layanan', 'undian', 'hadiah', 'klaim', 'claim', 'daftar',
        'official', 'portal', 'mobile', 'tarif', 'verifikasi', 'point', 'poin'
    ];

    /** Ekstensi domain murah/mencurigakan yang sering dipakai kampanye phishing */
    private const SUSPICIOUS_TLDS = [
        'xyz', 'top', 'online', 'site', 'vip', 'live', 'club', 'space',
        'icu', 'buzz', 'cfd', 'sbs', 'rest', 'tk', 'ml', 'cf', 'ga', 'gq'
    ];

    /**
     * Mengekstrak seluruh entitas dari teks pesan.
     *
     * @return array{
     *   urls: array<int, array{url:string, host:string, is_shortener:bool, is_spoof:bool, is_official:bool, target_brand:?string, official_domain:?string, warning:?string, label:string}>,
     *   files: array<int, array{filename:string, ext:string, warning:string}>,
     *   accounts: array<int, array{bank:string, number:string, check_url:string}>,
     *   phones: array<int, array{number:string, clean:string, formatted:string}>,
     *   has_entities: bool
     * }
     */
    public static function extract(string $text): array
    {
        $urls = self::extractUrls($text);
        $files = self::extractFiles($text);
        $accounts = self::extractAccounts($text);
        $phones = self::extractPhones($text);

        $hasEntities = !empty($urls) || !empty($files) || !empty($accounts) || !empty($phones);

        return [
            'urls'         => $urls,
            'files'        => $files,
            'accounts'     => $accounts,
            'phones'       => $phones,
            'has_entities' => $hasEntities,
        ];
    }

    /**
     * @return array<int, array{url:string, host:string, is_shortener:bool, is_spoof:bool, is_official:bool, target_brand:?string, official_domain:?string, warning:?string, label:string}>
     */
    private static function extractUrls(string $text): array
    {
        $urls = [];
        // Tangkap URL http/https, www., pemendek tautan, dan nama domain mandiri ber-TLD umum
        $pattern = '#\b(?:https?://|www\.)[a-zA-Z0-9\-._~:/?\#\[\]@!$&\'()*+,;=%]+|\b(?:bit\.ly|s\.id|tinyurl\.com|t\.me|wa\.me|cutt\.ly|rb\.gy)/[a-zA-Z0-9\-._~/?=%]+|\b[a-zA-Z0-9\-]+(?:\.[a-zA-Z0-9\-]+)*\.(?:com|id|co\.id|xyz|top|online|site|club|vip|live|net|org|info)(?:/[a-zA-Z0-9\-._~:/?\#\[\]@!$&\'()*+,;=%]*)?#i';

        if (preg_match_all($pattern, $text, $matches)) {
            $seen = [];
            foreach ($matches[0] as $rawUrl) {
                $rawUrl = rtrim($rawUrl, '.,;:!?)"\'');
                $urlLower = strtolower($rawUrl);
                if (isset($seen[$urlLower])) {
                    continue;
                }
                $seen[$urlLower] = true;

                $parsedUrl = str_starts_with($rawUrl, 'http://') || str_starts_with($rawUrl, 'https://')
                    ? $rawUrl
                    : 'https://' . $rawUrl;

                $host = parse_url($parsedUrl, PHP_URL_HOST);
                $hostStr = is_string($host) ? strtolower($host) : '';
                $isShortener = false;

                foreach (self::SHORTENERS as $shortener) {
                    if ($hostStr === $shortener || str_ends_with($hostStr, '.' . $shortener)) {
                        $isShortener = true;
                        break;
                    }
                }

                $isSpoof = false;
                $isOfficial = false;
                $targetBrand = null;
                $officialDomain = null;
                $warning = null;
                $label = $isShortener ? 'Tautan Pendek Mencurigakan' : 'Tautan Situs Web';

                if (!$isShortener) {
                    $spoofCheck = self::checkDomainSpoof($hostStr);
                    if ($spoofCheck !== null) {
                        $isSpoof = $spoofCheck['is_spoof'];
                        $isOfficial = $spoofCheck['is_official'];
                        $targetBrand = $spoofCheck['target_brand'];
                        $officialDomain = $spoofCheck['official_domain'];
                        $warning = $spoofCheck['warning'];
                        $label = $spoofCheck['label'];
                    }
                }

                $urls[] = [
                    'url'             => $rawUrl,
                    'host'            => $hostStr,
                    'is_shortener'    => $isShortener,
                    'is_spoof'        => $isSpoof,
                    'is_official'     => $isOfficial,
                    'target_brand'    => $targetBrand,
                    'official_domain' => $officialDomain,
                    'warning'         => $warning,
                    'label'           => $label,
                ];
            }
        }

        return $urls;
    }

    /**
     * Memeriksa apakah host merupakan domain resmi atau domain tiruan (typosquatting/homoglyph).
     *
     * @return array{is_spoof:bool, is_official:bool, target_brand:string, official_domain:string, warning:?string, label:string}|null
     */
    public static function checkDomainSpoof(string $host): ?array
    {
        if ($host === '') {
            return null;
        }

        foreach (self::SHORTENERS as $s) {
            if ($host === $s || str_ends_with($host, '.' . $s)) {
                return null;
            }
        }

        $norm = strtolower($host);
        if (str_contains($norm, ':')) {
            $norm = explode(':', $norm, 2)[0];
        }
        $leet = str_replace(['0', '1'], ['o', 'l'], $norm);

        $hostParts = explode('.', $norm);
        $tld = end($hostParts);
        $isSuspiciousTld = in_array($tld, self::SUSPICIOUS_TLDS, true);
        $suffixRegex = implode('|', self::SPOOF_KEYWORDS);

        foreach (self::BRAND_DOMAINS as $brandKey => $info) {
            $isOff = false;
            foreach ($info['official_domains'] as $off) {
                if ($norm === $off || str_ends_with($norm, '.' . $off)) {
                    $isOff = true;
                    break;
                }
            }

            if ($isOff) {
                return [
                    'is_spoof'        => false,
                    'is_official'     => true,
                    'target_brand'    => $info['name'],
                    'official_domain' => implode(' / ', $info['official_domains']),
                    'warning'         => null,
                    'label'           => 'Tautan Resmi ' . $info['name'],
                ];
            }

            foreach ($info['patterns'] as $pat) {
                $re1 = '/(?:^|[\-\._0-9])' . preg_quote($pat, '/') . '(?:[\-\._0-9]|$)/i';
                $re2 = '/(?:^|[\-\._0-9])' . preg_quote($pat, '/') . '(?:' . $suffixRegex . ')/i';
                $re3 = '/(?:' . $suffixRegex . ')' . preg_quote($pat, '/') . '(?:[\-\._0-9]|$)/i';

                $matched = preg_match($re1, $norm) || preg_match($re1, $leet)
                    || preg_match($re2, $norm) || preg_match($re2, $leet)
                    || preg_match($re3, $norm) || preg_match($re3, $leet);

                if (!$matched && $isSuspiciousTld) {
                    $re4 = '/(?:^|[\-\._0-9])' . preg_quote($pat, '/') . '/i';
                    $matched = preg_match($re4, $norm) || preg_match($re4, $leet);
                }

                if ($matched) {
                    $offList = implode(' atau ', $info['official_domains']);
                    return [
                        'is_spoof'        => true,
                        'is_official'     => false,
                        'target_brand'    => $info['name'],
                        'official_domain' => $offList,
                        'warning'         => "Domain tiruan (typosquatting) yang menyamar sebagai {$info['name']}. Alamat resmi sebenarnya adalah {$offList}. Jangan buka atau masukkan data apapun!",
                        'label'           => "Domain Tiruan Berbahaya (Impersonasi {$info['name']})",
                    ];
                }
            }
        }

        return null;
    }

    /**
     * @return array<int, array{filename:string, ext:string, warning:string}>
     */
    private static function extractFiles(string $text): array
    {
        $files = [];
        // Deteksi nama file berbahaya misal: undangan.apk, paket-jnt.apk, invoice.exe, dsb.
        $pattern = '#\b([a-zA-Z0-9_\-\.]{1,40}\.(apk|exe|bat|scr|zip|rar))\b#i';

        if (preg_match_all($pattern, $text, $matches)) {
            $seen = [];
            foreach ($matches[1] as $idx => $filename) {
                $filename = trim($filename);
                $fnLower = strtolower($filename);
                if (isset($seen[$fnLower])) {
                    continue;
                }
                $seen[$fnLower] = true;

                $ext = strtolower($matches[2][$idx]);
                $warning = match ($ext) {
                    'apk' => 'Aplikasi Android berbahaya; berisiko menyadap SMS OTP dan membobol mobile banking.',
                    'exe', 'bat', 'scr' => 'Program komputer; berisiko memasang malware pencuri data.',
                    'zip', 'rar' => 'Arsip file terkompresi; sering menyembunyikan aplikasi jahat di dalamnya.',
                    default => 'File mencurigakan.'
                };

                $files[] = [
                    'filename' => $filename,
                    'ext'      => $ext,
                    'warning'  => $warning,
                ];
            }
        }

        return $files;
    }

    /**
     * @return array<int, array{bank:string, number:string, check_url:string}>
     */
    private static function extractAccounts(string $text): array
    {
        $accounts = [];

        // Pola: Nama Bank/E-wallet diikuti deretan nomor (8-18 digit)
        // Contoh: "rekening BCA 1234567890", "Mandiri no 1370001234567", "DANA 081234567890"
        $pattern = '#\b(bca|bri|bni|mandiri|bsi|cimb|danamon|permata|jago|seabank|dana|gopay|ovo|shopeepay|linkaja)\b[\s:.\-\/a-zA-Z]*(?:no(?:mor)?\.?|rek(?:ening)?\.?)?[\s:.\-]*([0-9]{8,18})\b#i';

        if (preg_match_all($pattern, $text, $matches, PREG_SET_ORDER)) {
            $seen = [];
            foreach ($matches as $m) {
                $bankKey = strtolower($m[1]);
                $bankName = self::BANK_KEYWORDS[$bankKey] ?? strtoupper($bankKey);
                $accNum = preg_replace('/\D/', '', $m[2]);

                if (strlen($accNum) < 8 || strlen($accNum) > 18) {
                    continue;
                }

                $key = $bankKey . ':' . $accNum;
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;

                $accounts[] = [
                    'bank'      => $bankName,
                    'number'    => $accNum,
                    'check_url' => 'https://cekrekening.id/',
                ];
            }
        }

        return $accounts;
    }

    /**
     * @return array<int, array{number:string, clean:string, formatted:string}>
     */
    private static function extractPhones(string $text): array
    {
        $phones = [];
        // Deteksi format nomor ponsel Indonesia: +62 8xx atau 08xx (10-14 digit)
        $pattern = '#\b(?:\+?62[\s\-]*)?0?8[1-9][0-9\s\-]{7,13}\b#';

        if (preg_match_all($pattern, $text, $matches)) {
            $seen = [];
            foreach ($matches[0] as $rawPhone) {
                $rawPhone = trim($rawPhone);
                $clean = preg_replace('/[\s\-]/', '', $rawPhone);
                if (str_starts_with($clean, '+62')) {
                    $clean = '0' . substr($clean, 3);
                } elseif (str_starts_with($clean, '62')) {
                    $clean = '0' . substr($clean, 2);
                }

                // Panjang nomor ponsel Indonesia valid umumnya 10 - 13 digit
                if (strlen($clean) < 10 || strlen($clean) > 13) {
                    continue;
                }

                if (isset($seen[$clean])) {
                    continue;
                }
                $seen[$clean] = true;

                // Format rapi: 0812-3456-7890
                $formatted = substr($clean, 0, 4) . '-' . substr($clean, 4, 4) . '-' . substr($clean, 8);

                $phones[] = [
                    'number'    => $rawPhone,
                    'clean'     => $clean,
                    'formatted' => $formatted,
                ];
            }
        }

        return $phones;
    }
}
