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
    private static ?string $lastError = null;

    public static function lastError(): ?string
    {
        return self::$lastError;
    }

    /**
     * Ekstrak teks dari berkas gambar.
     *
     * @param string $filePath Path absolut berkas gambar di disk
     * @return string Teks yang berhasil diekstrak
     */
    public static function extractText(string $filePath): string
    {
        self::$lastError = null;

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

        // 3. Fallback Cloud OCR (untuk lingkungan serverless Linux seperti Vercel yang tidak memiliki Tesseract/WinRT)
        if (trim($text) === '' && self::canUseCloudOcr($filePath)) {
            $text = self::extractViaCloudOcr($filePath);
        }

        return self::normalizeText($text);
    }

    /**
     * Periksa apakah fallback OCR berbasis API publik diizinkan & layak dipanggil.
     */
    private static function canUseCloudOcr(string $filePath): bool
    {
        if (!extension_loaded('curl')) {
            return false;
        }
        if (!filter_var(env('OCR_CLOUD_FALLBACK', 'true'), FILTER_VALIDATE_BOOLEAN)) {
            return false;
        }
        if (PHP_SAPI === 'cli' && env('OCR_CLOUD_ALLOW_CLI', 'false') !== 'true') {
            return false;
        }
        $size = @filesize($filePath);
        return is_int($size) && $size >= 100 && $size <= 5 * 1024 * 1024;
    }

    /**
     * Ekstrak teks melalui OCR.space public API sebagai fallback serverless.
     */
    private static function extractViaCloudOcr(string $filePath): string
    {
        $raw = @file_get_contents($filePath);
        if (!is_string($raw) || $raw === '') {
            return '';
        }

        $mime = 'image/png';
        if (class_exists(\finfo::class)) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $detected = $finfo->buffer($raw);
            if (is_string($detected) && str_starts_with($detected, 'image/')) {
                $mime = $detected;
            }
        }

        $apiKey = (string) env('OCR_SPACE_API_KEY', 'helloworld');
        $dataUri = 'data:' . $mime . ';base64,' . base64_encode($raw);

        foreach (['2', '1'] as $engine) {
            $payload = http_build_query([
                'apikey'            => $apiKey,
                'base64Image'       => $dataUri,
                'language'          => 'eng',
                'OCREngine'         => $engine,
                'isOverlayRequired' => 'false',
            ]);

            $ch = curl_init('https://api.ocr.space/parse/image');
            if ($ch === false) {
                return '';
            }

            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $payload,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT        => 10,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_USERAGENT      => 'ScamGak/2.4',
            ]);

            $resp = curl_exec($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode === 429) {
                self::$lastError = 'Layanan OCR awan sedang padat sementara. Coba lagi beberapa detik lagi atau tempel teks pesan secara manual.';
                return '';
            }

            if (!is_string($resp) || $resp === '' || $httpCode < 200 || $httpCode >= 300) {
                continue;
            }

            $json = json_decode($resp, true);
            if (!is_array($json) || !empty($json['IsErroredOnProcessing'])) {
                continue;
            }

            $parsed = (string) ($json['ParsedResults'][0]['ParsedText'] ?? '');
            $parsed = (string) preg_replace('/^\[Note:[^\]]*\]\s*/im', '', $parsed);
            if (trim($parsed) !== '') {
                return $parsed;
            }
        }

        return '';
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
