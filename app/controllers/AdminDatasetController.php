<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Models\DatasetSample;

/** Kelola dataset berlabel untuk penelitian, plus ekspor CSV. */
final class AdminDatasetController extends AdminBaseController
{
    private const PER_PAGE = 20;

    public function index(): void
    {
        $label = (string) ($_GET['label'] ?? '');
        $label = isset(DatasetSample::LABELS[$label]) ? $label : '';

        $counts = DatasetSample::countsByLabel();
        $total = $label !== '' ? $counts[$label] : ($counts['scam'] + $counts['bukan_scam']);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($this->page(), $pages);

        $this->render('admin/dataset/index', [
            'title'  => 'Dataset',
            'items'  => DatasetSample::page($label, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'label'  => $label,
            'total'  => $total,
            'counts' => $counts,
            'page'   => $page,
            'pages'  => $pages,
        ]);
    }

    public function create(): void
    {
        $this->form(null, ['text' => '', 'label' => 'scam', 'category' => '', 'source' => '', 'annotator' => ''], []);
    }

    public function store(): void
    {
        $this->guardPost('/admin/dataset');
        $d = $this->input();
        $errors = DatasetSample::validate($d);
        if ($errors) {
            http_response_code(422);
            $this->form(null, $d, $errors);
            return;
        }
        DatasetSample::create($d);
        flash_set('ok', 'Sampel ditambahkan (nomor, rekening, dan email otomatis disamarkan).');
        View::redirect('/admin/dataset');
    }

    public function edit(int $id): void
    {
        $row = DatasetSample::find($id);
        if ($row === null) {
            http_response_code(404);
            View::render('404', ['title' => 'Tidak ditemukan']);
            return;
        }
        $this->form($id, [
            'text' => (string) $row['text_masked'], 'label' => (string) $row['label'],
            'category' => (string) $row['category'], 'source' => (string) $row['source'], 'annotator' => (string) $row['annotator'],
        ], []);
    }

    public function update(int $id): void
    {
        $this->guardPost("/admin/dataset/{$id}/ubah");
        $d = $this->input();
        $errors = DatasetSample::validate($d);
        if ($errors) {
            http_response_code(422);
            $this->form($id, $d, $errors);
            return;
        }
        DatasetSample::update($id, $d);
        flash_set('ok', 'Sampel diperbarui.');
        View::redirect('/admin/dataset');
    }

    public function destroy(int $id): void
    {
        $this->guardPost('/admin/dataset');
        DatasetSample::delete($id);
        flash_set('ok', 'Sampel dihapus.');
        View::redirect('/admin/dataset');
    }

    /**
     * Format kolom sama dengan yang dibaca skrip di tests/ (text,label,category,source,annotator).
     * Default: csv_safe() aktif agar aman dibuka di Excel/Spreadsheet.
     * Mode evaluasi (?raw=1): nilai asli tanpa prefix tanda kutip agar teks yang diawali +62/- tidak berubah saat dievaluasi CLI.
     */
    public function export(): void
    {
        $raw = ($_GET['raw'] ?? '') === '1';
        $suffix = $raw ? '-raw' : '';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="dataset-scamgak' . $suffix . '-' . date('Ymd') . '.csv"');
        $out = fopen('php://output', 'wb');
        fputcsv($out, ['text', 'label', 'category', 'source', 'annotator'], ',', '"', '');
        foreach (DatasetSample::each() as $r) {
            if ($raw) {
                fputcsv($out, [
                    (string) $r['text_masked'],
                    (string) $r['label'],
                    (string) $r['category'],
                    (string) $r['source'],
                    (string) $r['annotator'],
                ], ',', '"', '');
            } else {
                fputcsv($out, [
                    csv_safe($r['text_masked']),
                    csv_safe($r['label']),
                    csv_safe($r['category']),
                    csv_safe($r['source']),
                    csv_safe($r['annotator']),
                ], ',', '"', '');
            }
        }
        fclose($out);
        exit;
    }

    /** @return array<string, string> */
    private function input(): array
    {
        $label = $this->text('label', 20);
        return [
            'text'      => $this->text('text', 2000),
            'label'     => $label,
            'category'  => strtolower($this->text('category', 50)),
            'source'    => $this->text('source', 120),
            'annotator' => $this->text('annotator', 60),
        ];
    }

    /** @param array<string, string> $values @param array<int, string> $errors */
    private function form(?int $id, array $values, array $errors): void
    {
        $this->render('admin/dataset/form', [
            'title' => $id === null ? 'Tambah sampel' : 'Ubah sampel', 'id' => $id, 'v' => $values, 'errors' => $errors,
        ]);
    }
}
