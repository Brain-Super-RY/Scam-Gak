<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Check;

/** Riwayat seluruh pemeriksaan (anonim + akun), untuk pemantauan. */
final class AdminCheckController extends AdminBaseController
{
    private const PER_PAGE = 25;

    public function index(): void
    {
        $level = (string) ($_GET['level'] ?? '');
        $level = in_array($level, ['low', 'medium', 'high'], true) ? $level : '';

        $total = Check::countFiltered($level);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($this->page(), $pages);

        $this->render('admin/checks/index', [
            'title' => 'Riwayat pemeriksaan',
            'items' => Check::pageFiltered($level, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'level' => $level,
            'total' => $total,
            'page'  => $page,
            'pages' => $pages,
        ]);
    }

    /** Ekspor seluruh riwayat pemeriksaan ke CSV dengan proteksi CSV formula injection. */
    public function export(): void
    {
        $level = (string) ($_GET['level'] ?? '');
        $level = in_array($level, ['low', 'medium', 'high'], true) ? $level : '';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="checks-scamgak-' . date('Ymd') . '.csv"');
        $out = fopen('php://output', 'wb');
        fputcsv($out, ['id', 'created_at', 'input_type', 'level', 'score', 'username', 'helpful', 'input_masked'], ',', '"', '');
        foreach (Check::eachFiltered($level) as $r) {
            fputcsv($out, [
                $r['id'],
                $r['created_at'],
                csv_safe((string) $r['input_type']),
                csv_safe((string) $r['level']),
                $r['score'],
                csv_safe((string) ($r['username'] ?? 'anonim')),
                $r['helpful'] === null ? '' : ((int) $r['helpful'] ? '1' : '0'),
                csv_safe((string) ($r['input_masked'] ?? '')),
            ], ',', '"', '');
        }
        fclose($out);
        exit;
    }
}
