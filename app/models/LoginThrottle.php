<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Pembatasan percobaan masuk/daftar. Yang disimpan hanya hash (HMAC) IP dan identitas.
 * Batas: 5 gagal per identitas, 20 gagal per IP, dalam 15 menit.
 */
final class LoginThrottle
{
    private const WINDOW_MIN = 15;
    private const MAX_PER_IDENTITY = 5;
    private const MAX_PER_IP = 20;

    public static function tooMany(string $scope, string $identity): bool
    {
        $pdo = Database::connection();
        $cutoff = date('Y-m-d H:i:s', time() - self::WINDOW_MIN * 60);
        $stmt = $pdo->prepare(
            'SELECT
               SUM(CASE WHEN id_hash = :idh THEN 1 ELSE 0 END) AS by_identity,
               COUNT(*) AS by_ip
             FROM login_attempts
             WHERE scope = :scope AND ip_hash = :iph AND created_at > :cutoff'
        );
        $stmt->execute([':idh' => self::hash($identity), ':scope' => $scope, ':iph' => self::hash(self::ip()), ':cutoff' => $cutoff]);
        $row = $stmt->fetch();
        $maxPerIp = $scope === 'survey' ? 120 : self::MAX_PER_IP;
        if ((int) ($row['by_identity'] ?? 0) >= self::MAX_PER_IDENTITY || (int) ($row['by_ip'] ?? 0) >= $maxPerIp) {
            return true;
        }

        // Identitas yang diserang dari banyak IP
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE scope = ? AND id_hash = ? AND created_at > ?'
        );
        $stmt->execute([$scope, self::hash($identity), $cutoff]);
        return (int) $stmt->fetchColumn() >= self::MAX_PER_IDENTITY * 4;
    }

    public static function fail(string $scope, string $identity): void
    {
        $pdo = Database::connection();
        $pdo->prepare('INSERT INTO login_attempts (scope, ip_hash, id_hash) VALUES (?, ?, ?)')
            ->execute([$scope, self::hash(self::ip()), self::hash($identity)]);
        if (random_int(1, 50) === 1) {
            $dayCutoff = date('Y-m-d H:i:s', time() - 86400);
            $pdo->prepare('DELETE FROM login_attempts WHERE created_at < ?')->execute([$dayCutoff]);
        }
    }

    /**
     * Pembatas laju ringan berbasis sesi untuk aksi publik (/periksa, /umpan-balik)
     * agar tidak membebani database di setiap pemeriksaan.
     */
    public static function checkRateLimit(string $scope, int $maxPerMinute = 30): bool
    {
        $now = time();
        $bucket = $_SESSION['rate_limit'][$scope] ?? ['reset' => $now + 60, 'hits' => 0];
        if ($now >= (int) $bucket['reset']) {
            $bucket = ['reset' => $now + 60, 'hits' => 0];
        }
        $bucket['hits'] = (int) $bucket['hits'] + 1;
        $_SESSION['rate_limit'][$scope] = $bucket;
        return $bucket['hits'] > $maxPerMinute;
    }

    public static function clear(string $scope, string $identity): void
    {
        Database::connection()
            ->prepare('DELETE FROM login_attempts WHERE scope = ? AND ip_hash = ? AND id_hash = ?')
            ->execute([$scope, self::hash(self::ip()), self::hash($identity)]);
    }

    private static function ip(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? 'cli');
    }

    private static function hash(string $value): string
    {
        return hash_hmac('sha256', mb_strtolower($value, 'UTF-8'), (string) env('APP_KEY', 'kunci-dev-ganti-di-produksi'));
    }
}
