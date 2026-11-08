<?php

declare(strict_types=1);

/**
 * Masker data pribadi sebelum disimpan ke database.
 * Nomor telepon, rekening/angka panjang, dan email diganti penanda.
 */
function mask_text(string $text): string
{
    $text = preg_replace('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', '[email]', $text) ?? $text;
    $text = preg_replace('/(?:\+?62[\s\-]?|0)8[\d\s\-]{7,15}\d/', '[nomor-telepon]', $text) ?? $text;
    $text = preg_replace('/\b\d[\d\s\-]{8,}\d\b/', '[angka-panjang]', $text) ?? $text;
    return $text;
}
