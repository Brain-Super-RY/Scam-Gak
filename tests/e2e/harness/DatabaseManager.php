<?php

declare(strict_types=1);

namespace Tests\E2E\Harness;

use App\Core\Database;
use PDO;
use Throwable;

/**
 * Manages database state and fixtures for E2E testing.
 */
final class DatabaseManager
{
    private static ?bool $isAvailable = null;

    /**
     * Checks if the configured database (MariaDB/MySQL) is accessible.
     */
    public static function isConnected(): bool
    {
        if (self::$isAvailable !== null) {
            return self::$isAvailable;
        }

        if (!config('app')['db_enabled']) {
            self::$isAvailable = false;
            return false;
        }

        try {
            $pdo = Database::connection();
            $pdo->query('SELECT 1');
            self::$isAvailable = true;
        } catch (Throwable) {
            self::$isAvailable = false;
        }

        return self::$isAvailable;
    }

    /**
     * Resets connection cache.
     */
    public static function resetStatus(): void
    {
        self::$isAvailable = null;
    }

    /**
     * Ensures test seed data is present in database if connected.
     */
    public static function ensureFixtures(): void
    {
        if (!self::isConnected()) {
            return;
        }

        try {
            $pdo = Database::connection();

            // Ensure test admin exists
            $stmt = $pdo->prepare('SELECT id FROM admins WHERE username = ?');
            $stmt->execute(['admin_uji']);
            if (!$stmt->fetch()) {
                $hash = password_hash('admin-uji-12345', PASSWORD_DEFAULT);
                $ins = $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)');
                $ins->execute(['admin_uji', $hash]);
            }

            // Ensure default rules exist
            $rulesCount = (int) $pdo->query('SELECT COUNT(*) FROM red_flags')->fetchColumn();
            if ($rulesCount === 0) {
                $rules = config('rules');
                $ins = $pdo->prepare(
                    'INSERT IGNORE INTO red_flags (code, category, label, reason, pattern, weight, is_active)
                     VALUES (?, ?, ?, ?, ?, ?, 1)'
                );
                foreach ($rules as $r) {
                    $ins->execute([
                        $r['code'],
                        $r['category'],
                        $r['label'],
                        $r['reason'],
                        $r['pattern'],
                        $r['weight'],
                    ]);
                }
            }
        } catch (Throwable $e) {
            error_log('DatabaseManager::ensureFixtures notice: ' . $e->getMessage());
        }
    }

    public static function clearLoginAttempts(): void
    {
        if (!self::isConnected()) {
            return;
        }

        try {
            Database::connection()->exec('DELETE FROM login_attempts');
        } catch (Throwable) {
        }
    }

    /**
     * Cleans up transient test records from database.
     */
    public static function cleanupTestData(): void
    {
        if (!self::isConnected()) {
            return;
        }

        try {
            $pdo = Database::connection();
            $pdo->exec("DELETE FROM users WHERE username LIKE '%_test' OR username LIKE '%_uji' OR username LIKE 'flow1_%'");
            $pdo->exec("DELETE FROM red_flags WHERE code LIKE 'test_%' OR code LIKE 'uji_%'");
            $pdo->exec("DELETE FROM dataset_samples WHERE source = 'test_e2e' OR annotator = 'test_runner' OR source = 'test_formula'");
            $pdo->exec("DELETE FROM login_attempts");
        } catch (Throwable) {
            // Ignore cleanup errors
        }
    }
}
