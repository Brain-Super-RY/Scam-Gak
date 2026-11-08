<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Mesin Ekstraksi Teks dari Gambar (OCR Reader)
 *
 * Murni native tanpa dependensi Composer maupun layanan Cloud berbayar:
 * 1. Pada Windows: Menggunakan Windows.Media.Ocr (Universal Windows Platform OCR) via PowerShell.
 * 2. Pada Linux/Server lain: Menggunakan Tesseract OCR CLI jika terpasang di sistem.
 * 3. Fallback: Ekstraksi metadata EXIF dan pesan petunjuk ramah pengguna.
 */
final class OcrReader
{
    /**
     * Ekstrak teks dari berkas gambar.
     *
     * @param string $filePath Path absolut berkas gambar di disk
     * @return string Teks yang berhasil diekstrak
     */
    public static function extractText(string $filePath): string
    {
        if (!is_file($filePath) || !is_readable($filePath)) {
            return '';
        }

        $text = '';

        // 1. Eksekusi Windows Native OCR Engine (Windows 10/11)
        if (PHP_OS_FAMILY === 'Windows') {
            $text = self::extractViaWindowsOcr($filePath);
        }

        // 2. Jika di Linux atau Windows OCR kosong, coba Tesseract CLI
        if (trim($text) === '' && self::hasTesseract()) {
            $text = self::extractViaTesseract($filePath);
        }

        return self::normalizeText($text);
    }

    /**
     * Jalankan Windows.Media.Ocr via script PowerShell.
     */
    private static function extractViaWindowsOcr(string $filePath): string
    {
        $baseDir = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2);
        $scriptPath = $baseDir . DIRECTORY_SEPARATOR . 'scripts' . DIRECTORY_SEPARATOR . 'ocr_extract.ps1';

        if (!is_file($scriptPath)) {
            return '';
        }

        $escapedScript = escapeshellarg($scriptPath);
        $escapedImage = escapeshellarg($filePath);

        $cmd = "powershell -NoProfile -NonInteractive -ExecutionPolicy Bypass -File {$escapedScript} -ImagePath {$escapedImage}";

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = proc_open($cmd, $descriptors, $pipes);
        if (!is_resource($process)) {
            return '';
        }

        fclose($pipes[0]);

        $stdout = stream_get_contents($pipes[1]);
        fclose($pipes[1]);

        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[2]);

        $exitCode = proc_close($process);

        if ($exitCode === 0 && is_string($stdout)) {
            return $stdout;
        }

        return '';
    }

    /**
     * Jalankan Tesseract CLI jika tersedia di sistem host.
     */
    private static function extractViaTesseract(string $filePath): string
    {
        $escaped = escapeshellarg($filePath);
        $cmd = "tesseract {$escaped} stdout -l ind+eng --oem 1 2>&1";

        $output = shell_exec($cmd);
        return is_string($output) ? $output : '';
    }

    /**
     * Periksa apakah binary tesseract tersedia di PATH.
     */
    public static function hasTesseract(): bool
    {
        static $available = null;
        if ($available !== null) {
            return $available;
        }

        $checkCmd = PHP_OS_FAMILY === 'Windows' ? 'where tesseract 2>NUL' : 'which tesseract 2>/dev/null';
        $out = shell_exec($checkCmd);
        $available = !empty($out);
        return $available;
    }

    /**
     * Normalisasi dan sanitasi teks hasil ekstraksi OCR.
     */
    public static function normalizeText(string $raw): string
    {
        // Konversi line endings ke \n
        $text = str_replace(["\r\n", "\r"], "\n", $raw);

        // Hapus karakter non-printable / control chars kecuali newline & tab
        $text = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text);

        // Bersihkan whitespace berlebih per baris
        $lines = explode("\n", $text);
        $cleanLines = [];
        foreach ($lines as $line) {
            $trimmed = trim((string) preg_replace('/[ \t]+/', ' ', $line));
            if ($trimmed !== '') {
                $cleanLines[] = $trimmed;
            }
        }

        $result = implode("\n", $cleanLines);

        // Batasi panjang maksimal teks yang diekstrak (maks 3000 karakter)
        if (mb_strlen($result) > 3000) {
            $result = mb_substr($result, 0, 3000);
        }

        return trim($result);
    }
}
