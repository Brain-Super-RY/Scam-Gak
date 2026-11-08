<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use Throwable;

final class RedFlag
{
    private static ?array $activeCache = null;

    /**
     * Aturan aktif untuk detektor. DB_ENABLED=true -> dari cache/tabel red_flags (fallback ke config/rules.php bila gagal).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function active(): array
    {
        if (self::$activeCache !== null) {
            return self::$activeCache;
        }
        if (config('app')['db_enabled']) {
            $cacheFile = BASE_PATH . '/storage/rules.cache.php';
            if (is_file($cacheFile)) {
                $cached = @include $cacheFile;
                if (is_array($cached) && $cached) {
                    return self::$activeCache = $cached;
                }
            }
            try {
                $rows = Database::connection()
                    ->query('SELECT id, code, category, label, reason, pattern, weight FROM red_flags WHERE is_active = 1')
                    ->fetchAll();
                if ($rows) {
                    $tmpFile = $cacheFile . '.' . uniqid('tmp_', true);
                    if (@file_put_contents($tmpFile, "<?php\nreturn " . var_export($rows, true) . ";\n", LOCK_EX) !== false) {
                        @rename($tmpFile, $cacheFile);
                    } else {
                        @unlink($tmpFile);
                    }
                    return self::$activeCache = $rows;
                }
            } catch (Throwable $e) {
                error_log('RedFlag::active gagal: ' . $e->getMessage());
            }
        }
        return self::$activeCache = config('rules');
    }

    public static function clearCache(): void
    {
        self::$activeCache = null;
        $cacheFile = BASE_PATH . '/storage/rules.cache.php';
        if (is_file($cacheFile)) {
            @unlink($cacheFile);
        }
    }

    /** Semua aturan (admin) beserta jumlah kecocokan pada riwayat cek. @return array<int, array<string, mixed>> */
    public static function all(): array
    {
        return Database::connection()->query(
            'SELECT rf.*, COUNT(cf.check_id) AS hits
             FROM red_flags rf LEFT JOIN check_flags cf ON cf.red_flag_id = rf.id
             GROUP BY rf.id ORDER BY rf.category, rf.code'
        )->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM red_flags WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Validasi input admin. Mengembalikan daftar pesan galat (kosong = valid).
     * @param array<string, string> $d
     * @return array<int, string>
     */
    public static function validate(array $d, ?int $exceptId = null): array
    {
        $errors = [];
        if (preg_match('/^[a-z0-9_]{3,50}$/', $d['code']) !== 1) {
            $errors[] = 'Kode harus 3–50 karakter: huruf kecil, angka, atau garis bawah.';
        } else {
            $stmt = Database::connection()->prepare('SELECT id FROM red_flags WHERE code = ?');
            $stmt->execute([$d['code']]);
            $existing = $stmt->fetchColumn();
            if ($existing !== false && (int) $existing !== $exceptId) {
                $errors[] = 'Kode sudah dipakai aturan lain.';
            }
        }
        if (preg_match('/^[a-z0-9_]{2,50}$/', $d['category']) !== 1) {
            $errors[] = 'Kategori harus 2–50 karakter: huruf kecil, angka, atau garis bawah.';
        }
        if (mb_strlen($d['label']) < 3 || mb_strlen($d['label']) > 120) {
            $errors[] = 'Judul singkat harus 3–120 karakter.';
        }
        if (mb_strlen($d['reason']) < 10 || mb_strlen($d['reason']) > 500) {
            $errors[] = 'Penjelasan untuk pengguna harus 10–500 karakter.';
        }
        if (!ctype_digit($d['weight']) || (int) $d['weight'] < 1 || (int) $d['weight'] > 100) {
            $errors[] = 'Bobot harus bilangan bulat 1–100.';
        }
        $errors = array_merge($errors, self::patternErrors($d['pattern']));
        return $errors;
    }

    /** @return array<int, string> */
    public static function patternErrors(string $pattern): array
    {
        if ($pattern === '') {
            return ['Pola regex wajib diisi.'];
        }
        if (@preg_match($pattern, 'uji') === false) {
            return ['Pola regex tidak valid. Contoh format: ~\\b(otp|pin)\\b~u (delimiter ~, flag u).'];
        }
        // Uji beban: pola yang memicu backtracking berlebihan ditolak
        $stress = str_repeat('a', 4000) . ' ' . str_repeat('1 ', 800) . str_repeat('x', 2000);
        preg_match($pattern, $stress);
        if (preg_last_error() !== PREG_NO_ERROR) {
            return ['Pola terlalu berat (risiko backtracking berlebihan). Sederhanakan pola.'];
        }
        return [];
    }

    /** @param array<string, string> $d */
    public static function create(array $d): int
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO red_flags (code, category, label, reason, pattern, weight, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$d['code'], $d['category'], $d['label'], $d['reason'], $d['pattern'], (int) $d['weight'], (int) ($d['is_active'] ?? 1)]);
        self::clearCache();
        return (int) Database::connection()->lastInsertId();
    }

    /** @param array<string, string> $d */
    public static function update(int $id, array $d): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE red_flags SET code = ?, category = ?, label = ?, reason = ?, pattern = ?, weight = ?, is_active = ? WHERE id = ?'
        );
        $stmt->execute([$d['code'], $d['category'], $d['label'], $d['reason'], $d['pattern'], (int) $d['weight'], (int) ($d['is_active'] ?? 1), $id]);
        self::clearCache();
    }

    public static function setActive(int $id, bool $active): void
    {
        Database::connection()->prepare('UPDATE red_flags SET is_active = ? WHERE id = ?')->execute([(int) $active, $id]);
        self::clearCache();
    }

    public static function delete(int $id): void
    {
        Database::connection()->prepare('DELETE FROM red_flags WHERE id = ?')->execute([$id]);
        self::clearCache();
    }
}
