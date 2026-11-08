<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Validator email & deteksi domain email bodong / sekali pakai (disposable).
 * Mencegah bot membuat jutaan akun dengan domain sampah.
 */
final class EmailValidator
{
    /**
     * Daftar domain email sementara / burner / disposable populer yang biasa dipakai bot.
     */
    private const DISPOSABLE_DOMAINS = [
        'mailinator.com', 'tempmail.com', '10minutemail.com', 'guerrillamail.com',
        'sharklasers.com', 'yopmail.com', 'trashmail.com', 'dispostable.com',
        'getairmail.com', 'mohmal.com', 'throwawaymail.com', 'nada.ltd',
        'mytemp.email', 'tempail.com', 'fakeinbox.com', 'crazymailing.com',
        'temp-mail.org', 'dropmail.me', 'inboxkitten.com', 'burnermail.io',
    ];

    /**
     * Validasi format, sanitasi, dan keaslian domain email.
     *
     * @return array{valid: bool, error: ?string, sanitized: string}
     */
    public static function validate(?string $email, bool $checkDns = true): array
    {
        $email = trim((string) $email);

        if ($email === '') {
            return [
                'valid' => false,
                'error' => 'Alamat email wajib diisi.',
                'sanitized' => '',
            ];
        }

        if (mb_strlen($email) > 190) {
            return [
                'valid' => false,
                'error' => 'Alamat email terlalu panjang (maksimal 190 karakter).',
                'sanitized' => '',
            ];
        }

        // 1. Validasi sintaks baku RFC
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'valid' => false,
                'error' => 'Format alamat email tidak valid (contoh: nama@domain.com).',
                'sanitized' => '',
            ];
        }

        $parts = explode('@', $email);
        if (count($parts) !== 2) {
            return [
                'valid' => false,
                'error' => 'Format alamat email tidak valid.',
                'sanitized' => '',
            ];
        }

        $domain = strtolower(trim($parts[1]));

        // 2. Blokir domain email sekali pakai (disposable / burner email)
        if (in_array($domain, self::DISPOSABLE_DOMAINS, true)) {
            return [
                'valid' => false,
                'error' => 'Domain email sementara/disposable (' . htmlspecialchars($domain, ENT_QUOTES, 'UTF-8') . ') tidak diizinkan untuk mencegah bot spam.',
                'sanitized' => '',
            ];
        }

        // 3. Verifikasi keberadaan DNS MX/A domain (jika koneksi tersedia)
        if ($checkDns && !in_array($domain, ['localhost', 'example.com', 'example.org'], true)) {
            $hasMx = @checkdnsrr($domain, 'MX');
            $hasA = $hasMx ? true : @checkdnsrr($domain, 'A');

            if (!$hasMx && !$hasA) {
                return [
                    'valid' => false,
                    'error' => 'Domain email "@' . htmlspecialchars($domain, ENT_QUOTES, 'UTF-8') . '" tidak aktif atau tidak memiliki Mail Server (MX). Gunakan email aktif Anda.',
                    'sanitized' => '',
                ];
            }
        }

        return [
            'valid' => true,
            'error' => null,
            'sanitized' => strtolower($email),
        ];
    }
}
