<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Core\View;
use App\Models\Admin;
use App\Models\User;

/**
 * Autentikasi berbasis sesi untuk dua peran terpisah: "user" (customer) dan "admin".
 * Sesi di-regenerate saat masuk/keluar, dan kedaluwarsa bila tidak aktif.
 */
final class Auth
{
    private const IDLE = ['user' => 43200, 'admin' => 1800]; // detik: 12 jam / 30 menit

    /** @var array<string, ?array<string, mixed>> */
    private static array $cache = [];

    /** Panggil sekali setelah session_start(): hapus peran yang sudah kedaluwarsa, perbarui penanda aktif. */
    public static function boot(): void
    {
        foreach (self::IDLE as $role => $limit) {
            $auth = $_SESSION['auth'][$role] ?? null;
            if (!is_array($auth)) {
                continue;
            }
            if (time() - (int) ($auth['seen'] ?? 0) > $limit) {
                unset($_SESSION['auth'][$role]);
                flash_set('info', 'Sesi berakhir karena lama tidak aktif. Silakan masuk lagi.');
                continue;
            }
            $_SESSION['auth'][$role]['seen'] = time();
        }
    }

    public static function login(string $role, int $id): void
    {
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }
        unset($_SESSION['csrf']);
        $_SESSION['auth'][$role] = ['id' => $id, 'seen' => time()];
        self::$cache = [];
    }

    public static function logout(string $role): void
    {
        unset($_SESSION['auth'][$role]);
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }
        unset($_SESSION['csrf']);
        self::$cache = [];
    }

    public static function userId(): ?int
    {
        return isset($_SESSION['auth']['user']['id']) ? (int) $_SESSION['auth']['user']['id'] : null;
    }

    public static function adminId(): ?int
    {
        return isset($_SESSION['auth']['admin']['id']) ? (int) $_SESSION['auth']['admin']['id'] : null;
    }

    /** Pengguna aktif saat ini, atau redirect ke halaman masuk. */
    public static function requireUser(): array
    {
        $id = self::userId();
        $user = $id !== null ? (self::$cache['user'] ??= User::find($id)) : null;
        if ($user === null || !(int) $user['is_active']) {
            if ($id !== null) {
                self::logout('user');
            }
            flash_set('info', 'Silakan masuk dulu untuk membuka halaman ini.');
            View::redirect('/masuk');
        }
        return $user;
    }

    public static function requireAdmin(): array
    {
        $id = self::adminId();
        $admin = $id !== null ? (self::$cache['admin'] ??= Admin::find($id)) : null;
        if ($admin === null) {
            if ($id !== null) {
                self::logout('admin');
            }
            flash_set('info', 'Silakan masuk sebagai admin.');
            View::redirect('/admin/masuk');
        }
        return $admin;
    }
}
