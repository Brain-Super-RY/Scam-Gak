<?php

declare(strict_types=1);

/** Helper tampilan. Semua keluaran HTML sudah di-escape. */

function fmt_date(?string $ts): string
{
    $t = $ts ? strtotime($ts) : false;
    return $t ? date('d/m/Y H:i', $t) : '–';
}

function level_badge(string $level): string
{
    $cfg = config('app')['levels'][$level] ?? null;
    if ($cfg === null) {
        return '';
    }
    return '<span class="badge badge--' . e($level) . '">' . icon($cfg['icon'], 16) . ' ' . e($cfg['label']) . '</span>';
}

/** Atribut aria-current bila URL saat ini diawali $prefix ($exact: harus sama persis). */
function nav_current(string $prefix, bool $exact = false): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $on = $exact ? $path === $prefix : str_starts_with($path, $prefix);
    return $on ? ' aria-current="page"' : '';
}

/** Potong teks untuk tabel. */
function excerpt(?string $text, int $len = 80): string
{
    return e(mb_strimwidth((string) $text, 0, $len, '…', 'UTF-8'));
}

/** Hasilkan URL rute admin dinamis berdasarkan ADMIN_PATH */
function admin_url(string $subpath = ''): string
{
    $prefix = '/' . \App\Helpers\AdminGatekeeper::path();
    $sub = ltrim($subpath, '/');
    return $sub !== '' ? $prefix . '/' . $sub : $prefix;
}
