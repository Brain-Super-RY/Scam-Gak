<?php

declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    /** Tolak POST tanpa token CSRF yang valid. */
    protected function guardPost(string $backTo): void
    {
        if (!csrf_valid($_POST['_csrf'] ?? null)) {
            flash_set('error', 'Sesi sudah kedaluwarsa. Silakan coba lagi.');
            View::redirect($backTo);
        }
    }

    /** Teks dari POST (sudah dibersihkan dan dipotong). Jangan dipakai untuk kata sandi. */
    protected function text(string $key, int $max = 255): string
    {
        return clean_text((string) ($_POST[$key] ?? ''), $max);
    }

    /** Kata sandi mentah (tidak di-trim). */
    protected function secret(string $key): string
    {
        return (string) ($_POST[$key] ?? '');
    }

    protected function page(): int
    {
        return max(1, (int) ($_GET['hal'] ?? 1));
    }

    /** Fitur panel memerlukan database aktif. */
    protected function requireDb(): void
    {
        if (!config('app')['db_enabled']) {
            View::render('needs-db', ['title' => 'Database belum aktif']);
            exit;
        }
    }
}
