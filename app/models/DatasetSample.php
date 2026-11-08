<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use Generator;
use PDO;

final class DatasetSample
{
    public const LABELS = ['scam' => 'Scam', 'bukan_scam' => 'Bukan scam'];

    public static function count(string $label = ''): int
    {
        $stmt = Database::connection()->prepare('SELECT COUNT(*) FROM dataset_samples' . ($label !== '' ? ' WHERE label = ?' : ''));
        $stmt->execute($label !== '' ? [$label] : []);
        return (int) $stmt->fetchColumn();
    }

    /** @return array{scam:int, bukan_scam:int} */
    public static function countsByLabel(): array
    {
        $out = ['scam' => 0, 'bukan_scam' => 0];
        foreach (Database::connection()->query('SELECT label, COUNT(*) AS n FROM dataset_samples GROUP BY label')->fetchAll() as $r) {
            if (isset($out[$r['label']])) {
                $out[$r['label']] = (int) $r['n'];
            }
        }
        return $out;
    }

    /** @return array<int, array<string, mixed>> */
    public static function page(string $label, int $limit, int $offset): array
    {
        $sql = 'SELECT * FROM dataset_samples' . ($label !== '' ? ' WHERE label = :lb' : '') . ' ORDER BY id DESC LIMIT :l OFFSET :o';
        $stmt = Database::connection()->prepare($sql);
        if ($label !== '') {
            $stmt->bindValue(':lb', $label);
        }
        $stmt->bindValue(':l', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':o', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM dataset_samples WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** @param array<string, string> $d @return array<int, string> */
    public static function validate(array $d): array
    {
        $errors = [];
        if (mb_strlen($d['text']) < 5 || mb_strlen($d['text']) > 2000) {
            $errors[] = 'Teks harus 5–2000 karakter.';
        }
        if (!isset(self::LABELS[$d['label']])) {
            $errors[] = 'Label tidak valid.';
        }
        foreach (['category' => 50, 'source' => 120, 'annotator' => 60] as $field => $max) {
            if (mb_strlen($d[$field]) > $max) {
                $errors[] = "Kolom {$field} maksimal {$max} karakter.";
            }
        }
        return $errors;
    }

    /** Teks disamarkan (nomor/rekening/email) sebelum disimpan. @param array<string, string> $d */
    public static function create(array $d): int
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO dataset_samples (text_masked, label, category, source, annotator) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([mask_text($d['text']), $d['label'], $d['category'] ?: null, $d['source'] ?: null, $d['annotator'] ?: null]);
        return (int) Database::connection()->lastInsertId();
    }

    /** @param array<string, string> $d */
    public static function update(int $id, array $d): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE dataset_samples SET text_masked = ?, label = ?, category = ?, source = ?, annotator = ? WHERE id = ?'
        );
        $stmt->execute([mask_text($d['text']), $d['label'], $d['category'] ?: null, $d['source'] ?: null, $d['annotator'] ?: null, $id]);
    }

    public static function delete(int $id): void
    {
        Database::connection()->prepare('DELETE FROM dataset_samples WHERE id = ?')->execute([$id]);
    }

    /** Untuk ekspor CSV: ambil baris satu per satu agar hemat memori. @return Generator<int, array<string, mixed>> */
    public static function each(): Generator
    {
        $stmt = Database::connection()->query('SELECT text_masked, label, category, source, annotator FROM dataset_samples ORDER BY id');
        while (($row = $stmt->fetch()) !== false) {
            yield $row;
        }
    }
}
