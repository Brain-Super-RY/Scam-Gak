<?php

declare(strict_types=1);

/** Muat file .env sederhana (KEY=VALUE) ke $_ENV. */
function load_env(string $path): void
{
    if (!is_file($path)) {
        return;
    }
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $value = trim($value);
        if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[-1] === $value[0]) {
            $value = substr($value, 1, -1);
        }
        $_ENV[trim($key)] = $value;
    }
}

function env(string $key, ?string $default = null): ?string
{
    if (array_key_exists($key, $_ENV)) {
        return (string) $_ENV[$key];
    }
    $val = getenv($key);
    if ($val !== false) {
        return $val;
    }
    return isset($_SERVER[$key]) && is_string($_SERVER[$key]) ? $_SERVER[$key] : $default;
}

function config(string $file): array
{
    static $cache = [];
    return $cache[$file] ??= require BASE_PATH . '/config/' . $file . '.php';
}

/**
 * Direktori penyimpanan yang dapat ditulisi.
 * Pada serverless Vercel (/var/task read-only), otomatis diarahkan ke /tmp/scamgak_storage.
 */
function storage_dir(string $sub = ''): string
{
    $base = (env('VERCEL') !== null)
        ? rtrim(sys_get_temp_dir(), '/\\') . '/scamgak_storage'
        : BASE_PATH . '/storage';
    if (!is_dir($base)) {
        @mkdir($base, 0775, true);
    }
    $sub = ltrim($sub, '/\\');
    return $sub !== '' ? $base . '/' . $sub : $base;
}
