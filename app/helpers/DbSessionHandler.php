<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Core\Database;
use SessionHandlerInterface;
use Throwable;

/**
 * Handler sesi PHP persisten berbasis tabel `php_sessions` (PostgreSQL / MySQL).
 * Aktif otomatis pada lingkungan serverless (mis. Vercel) agar sesi CSRF, /hasil,
 * riwayat /asisten, login /masuk, dan gerbang /admin bertahan lintas invocation.
 */
final class DbSessionHandler implements SessionHandlerInterface
{
    private int $ttlSeconds;

    public function __construct(int $ttlSeconds = 7200)
    {
        $this->ttlSeconds = max(300, $ttlSeconds);
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        try {
            $pdo = Database::connection();
            $stmt = $pdo->prepare('SELECT payload FROM php_sessions WHERE id = :id AND expires_at >= :now LIMIT 1');
            $stmt->execute([
                ':id'  => $id,
                ':now' => time(),
            ]);
            $row = $stmt->fetch();
            if (is_array($row) && isset($row['payload']) && is_string($row['payload'])) {
                return $row['payload'];
            }
            return '';
        } catch (Throwable $e) {
            error_log('DbSessionHandler::read gagal: ' . $e->getMessage());
            return '';
        }
    }

    public function write(string $id, string $data): bool
    {
        try {
            $pdo = Database::connection();
            $expiresAt = time() + $this->ttlSeconds;
            if (Database::isPgsql()) {
                $sql = 'INSERT INTO php_sessions (id, payload, expires_at) VALUES (:id, :payload, :expires) '
                     . 'ON CONFLICT (id) DO UPDATE SET payload = EXCLUDED.payload, expires_at = EXCLUDED.expires_at';
            } else {
                $sql = 'INSERT INTO php_sessions (id, payload, expires_at) VALUES (:id, :payload, :expires) '
                     . 'ON DUPLICATE KEY UPDATE payload = VALUES(payload), expires_at = VALUES(expires_at)';
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':id'      => $id,
                ':payload' => $data,
                ':expires' => $expiresAt,
            ]);
            return true;
        } catch (Throwable $e) {
            error_log('DbSessionHandler::write gagal: ' . $e->getMessage());
            return true;
        }
    }

    public function destroy(string $id): bool
    {
        try {
            $pdo = Database::connection();
            $stmt = $pdo->prepare('DELETE FROM php_sessions WHERE id = :id');
            $stmt->execute([':id' => $id]);
            return true;
        } catch (Throwable $e) {
            error_log('DbSessionHandler::destroy gagal: ' . $e->getMessage());
            return true;
        }
    }

    public function gc(int $max_lifetime): int|false
    {
        try {
            $pdo = Database::connection();
            $stmt = $pdo->prepare('DELETE FROM php_sessions WHERE expires_at < :now');
            $stmt->execute([':now' => time()]);
            return $stmt->rowCount();
        } catch (Throwable $e) {
            error_log('DbSessionHandler::gc gagal: ' . $e->getMessage());
            return 0;
        }
    }
}
