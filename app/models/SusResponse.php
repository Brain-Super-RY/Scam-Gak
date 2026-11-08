<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use Generator;
use PDO;

/** Model untuk kuesioner System Usability Scale (SUS) 10 butir (Brooke, 1996). */
final class SusResponse
{
    public const GROUPS = [
        'mahasiswa'        => 'Mahasiswa / Pencari kerja',
        'ibu_rumah_tangga' => 'Ibu rumah tangga',
        'pekerja_umkm'     => 'Pekerja / Pelaku UMKM',
        'lansia_awam'      => 'Lansia / Pengguna awam',
        'lainnya'          => 'Lainnya',
    ];

    public const AGE_RANGES = [
        '< 18 tahun',
        '18-24 tahun',
        '25-34 tahun',
        '35-44 tahun',
        '45-54 tahun',
        '55+ tahun',
    ];

    public const QUESTIONS = [
        1  => 'Saya rasa saya akan sering menggunakan Scam Gak? saat menerima pesan mencurigakan.',
        2  => 'Saya merasa tampilan Scam Gak? terlalu rumit padahal bisa dibuat lebih sederhana.',
        3  => 'Saya merasa Scam Gak? mudah digunakan.',
        4  => 'Saya rasa saya membutuhkan bantuan orang yang paham teknologi untuk bisa menggunakan Scam Gak?.',
        5  => 'Saya merasa berbagai bagian di Scam Gak? (cek pesan, alasan, langkah saran) berjalan dengan baik dan saling terhubung.',
        6  => 'Saya merasa ada terlalu banyak hal yang tidak konsisten di dalam Scam Gak?.',
        7  => 'Saya membayangkan kebanyakan orang akan cepat belajar menggunakan Scam Gak?.',
        8  => 'Saya merasa Scam Gak? membingungkan atau merepotkan untuk digunakan.',
        9  => 'Saya merasa percaya diri saat menggunakan Scam Gak?.',
        10 => 'Saya perlu mempelajari banyak hal terlebih dahulu sebelum bisa menggunakan Scam Gak?.',
    ];

    public const SCALE_LABELS = [
        1 => 'Sangat tidak setuju',
        2 => 'Tidak setuju',
        3 => 'Ragu-ragu / Netral',
        4 => 'Setuju',
        5 => 'Sangat setuju',
    ];

    /**
     * Hitung skor SUS standar (0-100):
     * Butir ganjil (1,3,5,7,9): nilai - 1
     * Butir genap (2,4,6,8,10): 5 - nilai
     * Jumlah kontribusi dikali 2,5.
     *
     * @param array<int, int> $answers indeks 1..10 bernilai 1..5
     */
    public static function calculateScore(array $answers): float
    {
        $sum = 0;
        for ($i = 1; $i <= 10; $i++) {
            $val = (int) ($answers[$i] ?? 3);
            $sum += ($i % 2 === 1) ? ($val - 1) : (5 - $val);
        }
        return round($sum * 2.5, 2);
    }

    /**
     * Validasi input kuesioner SUS.
     *
     * @param array<string, mixed> $d
     * @return array<int, string>
     */
    public static function validate(array $d): array
    {
        $errors = [];
        $group = (string) ($d['user_group'] ?? '');
        if (!isset(self::GROUPS[$group])) {
            $errors[] = 'Silakan pilih kelompok pengguna yang paling sesuai.';
        }

        $ageRange = (string) ($d['age_range'] ?? '');
        if ($ageRange !== '' && !in_array($ageRange, self::AGE_RANGES, true)) {
            $errors[] = 'Rentang usia tidak valid.';
        }

        $answers = $d['answers'] ?? [];
        for ($i = 1; $i <= 10; $i++) {
            $v = (int) ($answers[$i] ?? 0);
            if ($v < 1 || $v > 5) {
                $errors[] = "Pertanyaan nomor {$i} wajib dijawab (pilih skala 1 sampai 5).";
            }
        }

        if (empty($d['consent'])) {
            $errors[] = 'Kamu perlu mencentang persetujuan partisipasi penelitian sebelum mengirim kuesioner.';
        }

        return $errors;
    }

    /**
     * Simpan respons baru dan kembalikan skor SUS yang dihitung.
     *
     * @param array<string, mixed> $d
     */
    public static function create(array $d): float
    {
        /** @var array<int, int> $answers */
        $answers = $d['answers'];
        $score = self::calculateScore($answers);

        $stmt = Database::connection()->prepare(
            'INSERT INTO sus_responses
             (user_group, age_range, q1, q2, q3, q4, q5, q6, q7, q8, q9, q10, sus_score)
             VALUES (:ug, :ar, :q1, :q2, :q3, :q4, :q5, :q6, :q7, :q8, :q9, :q10, :score)'
        );
        $age = (string) ($d['age_range'] ?? '');
        $stmt->execute([
            ':ug'    => (string) $d['user_group'],
            ':ar'    => $age !== '' ? $age : null,
            ':q1'    => (int) $answers[1],
            ':q2'    => (int) $answers[2],
            ':q3'    => (int) $answers[3],
            ':q4'    => (int) $answers[4],
            ':q5'    => (int) $answers[5],
            ':q6'    => (int) $answers[6],
            ':q7'    => (int) $answers[7],
            ':q8'    => (int) $answers[8],
            ':q9'    => (int) $answers[9],
            ':q10'   => (int) $answers[10],
            ':score' => $score,
        ]);

        return $score;
    }

    public static function count(string $group = ''): int
    {
        $pdo = Database::connection();
        if ($group !== '' && isset(self::GROUPS[$group])) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM sus_responses WHERE user_group = :g');
            $stmt->execute([':g' => $group]);
            return (int) $stmt->fetchColumn();
        }
        return (int) $pdo->query('SELECT COUNT(*) FROM sus_responses')->fetchColumn();
    }

    /** @return array<int, array<string, mixed>> */
    public static function page(string $group, int $limit, int $offset): array
    {
        $pdo = Database::connection();
        if ($group !== '' && isset(self::GROUPS[$group])) {
            $stmt = $pdo->prepare(
                'SELECT * FROM sus_responses WHERE user_group = :g ORDER BY id DESC LIMIT :lim OFFSET :off'
            );
            $stmt->bindValue(':g', $group, PDO::PARAM_STR);
        } else {
            $stmt = $pdo->prepare('SELECT * FROM sus_responses ORDER BY id DESC LIMIT :lim OFFSET :off');
        }
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Ringkasan statistik SUS keseluruhan dan per kelompok pengguna.
     *
     * @return array<string, mixed>
     */
    public static function summary(): array
    {
        $pdo = Database::connection();
        $overall = $pdo->query(
            'SELECT COUNT(*) AS n, AVG(sus_score) AS mean_score,
                    MIN(sus_score) AS min_score, MAX(sus_score) AS max_score,
                    STDDEV_SAMP(sus_score) AS sd_score
             FROM sus_responses'
        )->fetch() ?: ['n' => 0, 'mean_score' => null, 'min_score' => null, 'max_score' => null, 'sd_score' => null];

        $byGroup = [];
        foreach (self::GROUPS as $key => $label) {
            $byGroup[$key] = [
                'label' => $label,
                'n'     => 0,
                'mean'  => null,
                'min'   => null,
                'max'   => null,
            ];
        }

        $rows = $pdo->query(
            'SELECT user_group, COUNT(*) AS n, AVG(sus_score) AS mean_score,
                    MIN(sus_score) AS min_score, MAX(sus_score) AS max_score
             FROM sus_responses
             GROUP BY user_group'
        )->fetchAll();

        foreach ($rows as $r) {
            $g = (string) $r['user_group'];
            if (isset($byGroup[$g])) {
                $byGroup[$g]['n']    = (int) $r['n'];
                $byGroup[$g]['mean'] = $r['mean_score'] !== null ? round((float) $r['mean_score'], 2) : null;
                $byGroup[$g]['min']  = $r['min_score'] !== null ? round((float) $r['min_score'], 2) : null;
                $byGroup[$g]['max']  = $r['max_score'] !== null ? round((float) $r['max_score'], 2) : null;
            }
        }

        return [
            'n'        => (int) $overall['n'],
            'mean'     => $overall['mean_score'] !== null ? round((float) $overall['mean_score'], 2) : null,
            'min'      => $overall['min_score'] !== null ? round((float) $overall['min_score'], 2) : null,
            'max'      => $overall['max_score'] !== null ? round((float) $overall['max_score'], 2) : null,
            'sd'       => $overall['sd_score'] !== null ? round((float) $overall['sd_score'], 2) : null,
            'by_group' => $byGroup,
        ];
    }

    public static function delete(int $id): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM sus_responses WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    /** @return Generator<int, array<string, mixed>> */
    public static function each(): Generator
    {
        $stmt = Database::connection()->query('SELECT * FROM sus_responses ORDER BY id ASC');
        while ($row = $stmt->fetch()) {
            yield $row;
        }
    }
}
