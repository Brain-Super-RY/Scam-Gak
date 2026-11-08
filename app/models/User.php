<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class User
{
    private static ?string $dummyHash = null;

    public static function usernameValid(string $username): bool
    {
        return preg_match('/^[A-Za-z0-9_.]{3,30}$/', $username) === 1;
    }

    public static function create(string $username, string $password, ?string $email = null): int
    {
        $stmt = Database::connection()->prepare('INSERT INTO users (username, email, email_verified_at, password_hash) VALUES (?, ?, NOW(), ?)');
        $stmt->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT)]);
        return (int) Database::connection()->lastInsertId();
    }

    /** @return array<string, mixed>|null */
    public static function findByEmail(string $email): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    /** @return array<string, mixed>|null */
    public static function findByUsername(string $username): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM users WHERE username = ?');
        $stmt->execute([$username]);
        return $stmt->fetch() ?: null;
    }

    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** Verifikasi kata sandi. Bila pengguna tidak ada, tetap menghitung hash agar waktu respons seragam. */
    public static function verify(?array $user, string $password): bool
    {
        if ($user === null) {
            self::$dummyHash ??= password_hash('kata-sandi-palsu', PASSWORD_DEFAULT);
            password_verify($password, self::$dummyHash);
            return false;
        }
        return password_verify($password, (string) $user['password_hash']);
    }

    public static function updatePassword(int $id, string $password): void
    {
        $stmt = Database::connection()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
    }

    public static function updateProfile(int $id, ?string $fullName, ?string $bio, ?string $email): void
    {
        $stmt = Database::connection()->prepare('UPDATE users SET full_name = ?, bio = ?, email = ? WHERE id = ?');
        $stmt->execute([$fullName, $bio, $email, $id]);
    }

    public static function touchLogin(int $id): void
    {
        Database::connection()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$id]);
    }

    public static function setActive(int $id, bool $active): void
    {
        Database::connection()->prepare('UPDATE users SET is_active = ? WHERE id = ?')->execute([(int) $active, $id]);
    }

    /** Hapus akun beserta seluruh riwayat cek miliknya (ON DELETE CASCADE). */
    public static function delete(int $id): void
    {
        Database::connection()->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
    }

    public static function count(): int
    {
        return (int) Database::connection()->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }

    /** @return array<int, array<string, mixed>> */
    public static function page(int $limit, int $offset): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT u.id, u.username, u.email, u.email_verified_at, u.is_active, u.created_at, u.last_login_at,
                    (SELECT COUNT(*) FROM checks c WHERE c.user_id = u.id) AS check_count
             FROM users u ORDER BY u.id DESC LIMIT :l OFFSET :o'
        );
        $stmt->bindValue(':l', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':o', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
