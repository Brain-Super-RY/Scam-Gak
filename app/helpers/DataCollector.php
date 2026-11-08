<?php

declare(strict_types=1);

/**
 * Pipa Otomasi Kurasi & Impor Data Masuk (User Submissions Pipeline):
 * Menyerap pesan-pesan yang dikirimkan oleh pengguna (tabel checks dengan input_masked)
 * dan memasukkannya ke dalam tabel dataset_samples serta file training korpus.
 * 
 * Filter Keamanan & Kualitas:
 * - Menghindari duplikasi teks
 * - Menyaring panjang teks (minimal 20 karakter)
 * - Pemetaan label berdasarkan tingkat keyakinan (high -> scam, low -> bukan_scam)
 * - Teks otomatis disamarkan (PII safe)
 */

namespace App\Helpers;

use App\Core\Database;
use PDO;

final class DataCollector
{
    /**
     * Memproses pesan-pesan dari tabel checks yang belum diolah menjadi dataset_samples.
     * 
     * @return array{imported:int, skipped:int, total:int}
     */
    public static function harvestUserSubmissions(): array
    {
        if (!config('app')['db_enabled']) {
            return ['imported' => 0, 'skipped' => 0, 'total' => 0];
        }

        $pdo = Database::connection();

        // Ambil semua check yang memiliki input_masked
        $stmt = $pdo->query('
            SELECT c.id, c.input_masked, c.score, c.level, c.created_at,
                   (SELECT COUNT(*) FROM feedback f WHERE f.check_id = c.id AND f.helpful = 1) AS is_verified
            FROM checks c
            WHERE c.input_masked IS NOT NULL
              AND CHAR_LENGTH(TRIM(c.input_masked)) >= 20
            ORDER BY c.id ASC
        ');
        $checks = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $imported = 0;
        $skipped = 0;

        $checkExist = $pdo->prepare('SELECT COUNT(*) FROM dataset_samples WHERE text_masked = ?');
        $insertStmt = $pdo->prepare('
            INSERT INTO dataset_samples (text_masked, label, category, source, annotator, created_at)
            VALUES (?, ?, ?, ?, ?, ?)
        ');

        foreach ($checks as $c) {
            $text = trim((string) $c['input_masked']);
            $score = (int) $c['score'];
            $level = (string) $c['level'];

            // Tentukan label dengan ambang batas keyakinan tinggi
            $label = match ($level) {
                'high' => 'scam',
                'low'  => ($score <= 15 ? 'bukan_scam' : null),
                default => null, // medium diabaikan untuk mencegah ambiguous training noise
            };

            if ($label === null) {
                $skipped++;
                continue;
            }

            // Cek duplikasi
            $checkExist->execute([$text]);
            if ((int) $checkExist->fetchColumn() > 0) {
                $skipped++;
                continue;
            }

            $category = $label === 'scam' ? 'laporan_pengguna_scam' : 'laporan_pengguna_sah';
            $source = 'user_submission_check_' . $c['id'];
            $annotator = ((int) $c['is_verified'] > 0) ? 'user_feedback_verified' : 'auto_consensus';

            $insertStmt->execute([
                $text,
                $label,
                $category,
                $source,
                $annotator,
                $c['created_at'],
            ]);

            $imported++;
        }

        return [
            'imported' => $imported,
            'skipped'  => $skipped,
            'total'    => count($checks),
        ];
    }
}
