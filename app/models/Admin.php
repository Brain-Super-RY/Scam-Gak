<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class Admin
{
    /** @return array<string, mixed>|null */
    public static function findByUsername(string $username): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM admins WHERE username = ?');
        $stmt->execute([$username]);
        return $stmt->fetch() ?: null;
    }

    /** @return array<string, mixed>|null */
    public static function findByEmail(string $email): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM admins WHERE email = ?');
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM admins WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function create(string $username, string $password, ?string $email = null, string $role = 'admin'): int
    {
        $stmt = Database::connection()->prepare('INSERT INTO admins (username, email, password_hash, role, is_active) VALUES (?, ?, ?, ?, 1)');
        $stmt->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
        return (int) Database::connection()->lastInsertId();
    }

    public static function updatePassword(int $id, string $password): void
    {
        $stmt = Database::connection()->prepare('UPDATE admins SET password_hash = ? WHERE id = ?');
        $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
    }

    public static function update(int $id, ?string $email, string $role, ?string $newPassword = null): void
    {
        if ($newPassword !== null && $newPassword !== '') {
            $stmt = Database::connection()->prepare('UPDATE admins SET email = ?, role = ?, password_hash = ? WHERE id = ?');
            $stmt->execute([$email, $role, password_hash($newPassword, PASSWORD_DEFAULT), $id]);
        } else {
            $stmt = Database::connection()->prepare('UPDATE admins SET email = ?, role = ? WHERE id = ?');
            $stmt->execute([$email, $role, $id]);
        }
    }

    public static function setActive(int $id, bool $active): void
    {
        Database::connection()->prepare('UPDATE admins SET is_active = ? WHERE id = ?')->execute([(int) $active, $id]);
    }

    public static function touchLogin(int $id): void
    {
        Database::connection()->prepare('UPDATE admins SET last_login_at = NOW() WHERE id = ?')->execute([$id]);
    }

    public static function delete(int $id): void
    {
        Database::connection()->prepare('DELETE FROM admins WHERE id = ?')->execute([$id]);
    }

    public static function count(): int
    {
        return (int) Database::connection()->query('SELECT COUNT(*) FROM admins')->fetchColumn();
    }

    /** @return array<int, array<string, mixed>> */
    public static function all(): array
    {
        return Database::connection()->query('SELECT id, username, email, role, is_active, created_at, last_login_at FROM admins ORDER BY id ASC')->fetchAll();
    }
}

