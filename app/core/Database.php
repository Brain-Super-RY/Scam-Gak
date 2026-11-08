<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use RuntimeException;

final class Database
{
    private static ?PDO $pdo = null;

    /** Koneksi PDO (lazy). Selalu gunakan prepared statements. Mendukung MySQL/MariaDB dan PostgreSQL (Supabase). */
    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            $c = config('database');
            $driver = $c['driver'] ?? 'mysql';

            if ($driver === 'pgsql') {
                $dsn = sprintf(
                    'pgsql:host=%s;port=%s;dbname=%s;sslmode=%s',
                    $c['host'],
                    $c['port'],
                    $c['name'],
                    $c['sslmode'] ?? 'require'
                );

                $options = [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::ATTR_TIMEOUT            => max(1, (int) $c['timeout']),
                ];

                self::$pdo = new PDO($dsn, $c['user'], $c['pass'], $options);
            } else {
                $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $c['host'], $c['port'], $c['name'], $c['charset']);

                $options = [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::ATTR_TIMEOUT            => max(1, (int) $c['timeout']),
                ];

                if ($c['ssl']) {
                    $ca = self::resolveCa((string) $c['ssl_ca']);
                    if ($ca === null) {
                        throw new RuntimeException(
                            'DB_SSL=true tetapi berkas sertifikat CA tidak ditemukan. '
                            . 'Isi DB_SSL_CA dengan path berkas CA (lihat README bagian database online).'
                        );
                    }
                    $options[PDO::MYSQL_ATTR_SSL_CA] = $ca;
                    $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = (bool) $c['ssl_verify'];
                }

                self::$pdo = new PDO($dsn, $c['user'], $c['pass'], $options);
            }
        }
        return self::$pdo;
    }

    public static function driver(): string
    {
        return config('database')['driver'] ?? 'mysql';
    }

    public static function isPgsql(): bool
    {
        return self::driver() === 'pgsql';
    }

    /** Path CA: dari DB_SSL_CA (relatif terhadap folder proyek bila bukan path absolut), atau bundel CA bawaan sistem. */
    private static function resolveCa(string $configured): ?string
    {
        if ($configured !== '') {
            $isAbsolute = preg_match('~^([A-Za-z]:)?[\\/\\\\]~', $configured) === 1;
            $path = $isAbsolute ? $configured : BASE_PATH . '/' . $configured;
            return is_file($path) ? $path : null;
        }

        $candidates = [];
        if (function_exists('openssl_get_cert_locations')) {
            $candidates[] = (string) (openssl_get_cert_locations()['default_cert_file'] ?? '');
        }
        $candidates[] = (string) ini_get('openssl.cafile');
        $candidates[] = (string) ini_get('curl.cainfo');
        array_push($candidates, '/etc/ssl/certs/ca-certificates.crt', '/etc/pki/tls/certs/ca-bundle.crt', '/etc/ssl/cert.pem');

        foreach ($candidates as $path) {
            if ($path !== '' && is_file($path)) {
                return $path;
            }
        }
        return null;
    }
}
