<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Models\SusResponse;

/** Rekapitulasi dan ekspor CSV kuesioner SUS untuk Rumusan Masalah 2. */
final class AdminSurveyController extends AdminBaseController
{
    private const PER_PAGE = 20;

    public function index(): void
    {
        $group = (string) ($_GET['kelompok'] ?? '');
        $group = isset(SusResponse::GROUPS[$group]) ? $group : '';

        $total = SusResponse::count($group);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($this->page(), $pages);

        $this->render('admin/survey/index', [
            'title'   => 'Kuesioner SUS',
            'summary' => SusResponse::summary(),
            'items'   => SusResponse::page($group, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'group'   => $group,
            'total'   => $total,
            'page'    => $page,
            'pages'   => $pages,
        ]);
    }

    public function destroy(int $id): void
    {
        $this->guardPost('/admin/survei');
        SusResponse::delete($id);
        flash_set('ok', 'Respons kuesioner SUS dihapus.');
        View::redirect('/admin/survei');
    }

    /** Ekspor seluruh data kuesioner SUS ke CSV untuk analisis statistik. */
    public function export(): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="sus-scamgak-' . date('Ymd') . '.csv"');
        $out = fopen('php://output', 'wb');
        fputcsv(
            $out,
            ['id', 'user_group', 'age_range', 'q1', 'q2', 'q3', 'q4', 'q5', 'q6', 'q7', 'q8', 'q9', 'q10', 'sus_score', 'created_at'],
            ',',
            '"',
            ''
        );
        foreach (SusResponse::each() as $r) {
            fputcsv($out, [
                $r['id'],
                csv_safe((string) $r['user_group']),
                csv_safe((string) $r['age_range']),
                $r['q1'], $r['q2'], $r['q3'], $r['q4'], $r['q5'],
                $r['q6'], $r['q7'], $r['q8'], $r['q9'], $r['q10'],
                $r['sus_score'],
                $r['created_at'],
            ], ',', '"', '');
        }
        fclose($out);
        exit;
    }
}
