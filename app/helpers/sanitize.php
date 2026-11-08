<?php

declare(strict_types=1);

/** Escape output ke HTML. Wajib dipakai di semua view. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Bersihkan input teks: buang karakter kontrol, rapikan spasi, batasi panjang. */
function clean_text(string $value, int $maxLength): string
{
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
    $value = str_replace(["\r\n", "\r"], "\n", $value);
    $value = trim($value);
    return mb_substr($value, 0, $maxLength, 'UTF-8');
}

/** Cegah CSV Formula Injection saat file dibuka di Excel/Calc. */
function csv_safe(?string $value): string
{
    $str = (string) $value;
    if ($str === '') {
        return '';
    }
    $trimmed = ltrim($str, " \t\r\n\0\x0B");
    if (
        in_array($str[0], ['=', '+', '-', '@', '|', '%', "\t", "\r", "\n"], true)
        || ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@', '|', '%'], true))
    ) {
        return "'" . $str;
    }
    return $str;
}
