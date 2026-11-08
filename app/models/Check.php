<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use Generator;
use PDO;
use Throwable;

final class Check
{
    /**
     * Simpan hasil cek. Mengembalikan id, atau null bila DB nonaktif/gagal.
     * $maskedInput hanya diisi bila pengguna memberi persetujuan, dan sudah disamarkan.
     * $userId terisi bila pengguna sedang masuk (riwayat pribadi).
     *
     * @param array<int, array{code:string}> $flags
     */
    public static function save(string $inputType, ?string $maskedInput, int $score, string $level, array $flags, ?int $userId = null): ?int
    {
        if (!config('app')['db_enabled']) {
            return null;
        }
        try {
            $pdo = Database::connection();
            $sessionHash = hash_hmac('sha256', session_id(), (string) env('APP_KEY', 'kunci-dev-ganti-di-produksi'));
            $stmt = $pdo->prepare(
                'INSERT INTO checks (input_type, input_masked, score, level, session_hash, user_id) VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$inputType, $maskedInput, $score, $level, $sessionHash, $userId]);
            $id = (int) $pdo->lastInsertId();

            if ($flags) {
                $directIds = array_values(array_filter(array_column($flags, 'id')));
                if (count($directIds) === count($flags)) {
                    $placeholders = implode(', ', array_fill(0, count($directIds), '(?, ?)'));
                    $params = [];
                    foreach ($directIds as $rfId) {
                        $params[] = $id;
                        $params[] = (int) $rfId;
                    }
                    if (Database::isPgsql()) {
                        $pdo->prepare("INSERT INTO check_flags (check_id, red_flag_id) VALUES {$placeholders} ON CONFLICT DO NOTHING")
                            ->execute($params);
                    } else {
                        $pdo->prepare("INSERT IGNORE INTO check_flags (check_id, red_flag_id) VALUES {$placeholders}")
                            ->execute($params);
                    }
                } else {
                    if (Database::isPgsql()) {
                        $link = $pdo->prepare(
                            'INSERT INTO check_flags (check_id, red_flag_id) SELECT ?, id FROM red_flags WHERE code = ? ON CONFLICT DO NOTHING'
                        );
                    } else {
                        $link = $pdo->prepare(
                            'INSERT IGNORE INTO check_flags (check_id, red_flag_id) SELECT ?, id FROM red_flags WHERE code = ?'
                        );
                    }
                    foreach ($flags as $flag) {
                        $link->execute([$id, $flag['code']]);
                    }
                }
            }
            return $id;
        } catch (Throwable $e) {
            error_log('Check::save gagal: ' . $e->getMessage());
            return null;
        }
    }

    public static function saveFeedback(int $checkId, bool $helpful, ?string $note): bool
    {
        if (!config('app')['db_enabled']) {
            return false;
        }
        try {
            $stmt = Database::connection()->prepare('INSERT INTO feedback (check_id, helpful, note) VALUES (?, ?, ?)');
            return $stmt->execute([$checkId, (int) $helpful, $note]);
        } catch (Throwable $e) {
            error_log('Check::saveFeedback gagal: ' . $e->getMessage());
            return false;
        }
    }

    // ---------- Panel customer ----------

    public static function countForUser(int $userId): int
    {
        $stmt = Database::connection()->prepare('SELECT COUNT(*) FROM checks WHERE user_id = ?');
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    /** @return array<string, int> level => jumlah */
    public static function levelCountsForUser(int $userId): array
    {
        $stmt = Database::connection()->prepare('SELECT level, COUNT(*) AS n FROM checks WHERE user_id = ? GROUP BY level');
        $stmt->execute([$userId]);
        $out = ['low' => 0, 'medium' => 0, 'high' => 0];
        foreach ($stmt->fetchAll() as $r) {
            $out[$r['level']] = (int) $r['n'];
        }
        return $out;
    }

    /** @return array<int, array<string, mixed>> */
    public static function pageForUser(int $userId, int $limit, int $offset): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT id, input_type, input_masked, score, level, created_at FROM checks
             WHERE user_id = :u ORDER BY id DESC LIMIT :l OFFSET :o'
        );
        $stmt->bindValue(':u', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':l', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':o', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Hanya mengembalikan cek milik pengguna tsb (cegah akses data orang lain). @return array<string, mixed>|null */
    public static function findForUser(int $id, int $userId): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM checks WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
        return $stmt->fetch() ?: null;
    }

    /** @return array<int, array<string, mixed>> */
    public static function flagsFor(int $checkId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT rf.label, rf.reason, rf.weight FROM check_flags cf
             JOIN red_flags rf ON rf.id = cf.red_flag_id WHERE cf.check_id = ? ORDER BY rf.weight DESC'
        );
        $stmt->execute([$checkId]);
        return $stmt->fetchAll();
    }

    public static function deleteForUser(int $id, int $userId): void
    {
        Database::connection()->prepare('DELETE FROM checks WHERE id = ? AND user_id = ?')->execute([$id, $userId]);
    }

    public static function deleteAllForUser(int $userId): int
    {
        $stmt = Database::connection()->prepare('DELETE FROM checks WHERE user_id = ?');
        $stmt->execute([$userId]);
        return $stmt->rowCount();
    }

    // ---------- Panel admin ----------

    public static function countFiltered(string $level): int
    {
        $sql = 'SELECT COUNT(*) FROM checks' . ($level !== '' ? ' WHERE level = ?' : '');
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($level !== '' ? [$level] : []);
        return (int) $stmt->fetchColumn();
    }

    /** @return array<int, array<string, mixed>> */
    public static function pageFiltered(string $level, int $limit, int $offset): array
    {
        $sql = 'SELECT c.id, c.input_type, c.input_masked, c.score, c.level, c.created_at, u.username,
                       (SELECT f.helpful FROM feedback f WHERE f.check_id = c.id ORDER BY f.id DESC LIMIT 1) AS helpful
                FROM checks c LEFT JOIN users u ON u.id = c.user_id'
            . ($level !== '' ? ' WHERE c.level = :lv' : '')
            . ' ORDER BY c.id DESC LIMIT :l OFFSET :o';
        $stmt = Database::connection()->prepare($sql);
        if ($level !== '') {
            $stmt->bindValue(':lv', $level);
        }
        $stmt->bindValue(':l', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':o', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Generator untuk ekspor CSV riwayat pemeriksaan secara hemat memori.
     * @return Generator<int, array<string, mixed>>
     */
    public static function eachFiltered(string $level = ''): Generator
    {
        $sql = 'SELECT c.id, c.input_type, c.input_masked, c.score, c.level, c.created_at, u.username,
                       (SELECT f.helpful FROM feedback f WHERE f.check_id = c.id ORDER BY f.id DESC LIMIT 1) AS helpful
                FROM checks c LEFT JOIN users u ON u.id = c.user_id'
            . ($level !== '' ? ' WHERE c.level = :lv' : '')
            . ' ORDER BY c.id ASC';
        $stmt = Database::connection()->prepare($sql);
        if ($level !== '') {
            $stmt->bindValue(':lv', $level);
        }
        $stmt->execute();
        while (($row = $stmt->fetch()) !== false) {
            yield $row;
        }
    }
}
