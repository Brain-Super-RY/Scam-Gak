<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Helpers\Scoring;
use App\Models\RedFlag;

/** Kelola aturan red flag (CRUD, aktif/nonaktif) dan uji aturan. */
final class AdminRuleController extends AdminBaseController
{
    public function index(): void
    {
        $this->render('admin/rules/index', ['title' => 'Aturan red flag', 'rules' => RedFlag::all()]);
    }

    public function create(): void
    {
        $this->form(null, ['code' => '', 'category' => '', 'label' => '', 'reason' => '', 'pattern' => '', 'weight' => '20', 'is_active' => '1'], []);
    }

    public function store(): void
    {
        $this->guardPost('/admin/aturan');
        $d = $this->input();
        $errors = RedFlag::validate($d);
        if ($errors) {
            http_response_code(422);
            $this->form(null, $d, $errors);
            return;
        }
        RedFlag::create($d);
        flash_set('ok', 'Aturan ditambahkan.');
        View::redirect('/admin/aturan');
    }

    public function edit(int $id): void
    {
        $rule = RedFlag::find($id);
        if ($rule === null) {
            $this->notFound();
            return;
        }
        $this->form($id, array_map('strval', $rule), []);
    }

    public function update(int $id): void
    {
        $this->guardPost("/admin/aturan/{$id}/ubah");
        if (RedFlag::find($id) === null) {
            $this->notFound();
            return;
        }
        $d = $this->input();
        $errors = RedFlag::validate($d, $id);
        if ($errors) {
            http_response_code(422);
            $this->form($id, $d, $errors);
            return;
        }
        RedFlag::update($id, $d);
        flash_set('ok', 'Aturan diperbarui.');
        View::redirect('/admin/aturan');
    }

    public function toggle(int $id): void
    {
        $this->guardPost('/admin/aturan');
        $rule = RedFlag::find($id);
        if ($rule !== null) {
            RedFlag::setActive($id, !(int) $rule['is_active']);
            flash_set('ok', 'Status aturan "' . $rule['code'] . '" diubah.');
        }
        View::redirect('/admin/aturan');
    }

    public function destroy(int $id): void
    {
        $this->guardPost('/admin/aturan');
        RedFlag::delete($id);
        flash_set('ok', 'Aturan dihapus.');
        View::redirect('/admin/aturan');
    }

    /** GET/POST /admin/uji: coba teks pada aturan aktif, dan (opsional) uji satu pola kandidat. */
    public function playground(): void
    {
        $data = ['title' => 'Uji aturan', 'text' => '', 'pattern' => '', 'result' => null, 'patternInfo' => null];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->guardPost('/admin/uji');
            $text = $this->text('text', config('app')['max_input']);
            $pattern = $this->text('pattern', 500);
            $cfg = config('app');

            $data['text'] = $text;
            $data['pattern'] = $pattern;
            $data['result'] = (new Scoring(RedFlag::active(), $cfg['threshold_warn'], $cfg['threshold_danger']))->analyze($text);

            if ($pattern !== '') {
                $errors = RedFlag::patternErrors($pattern);
                $data['patternInfo'] = $errors
                    ? ['error' => $errors[0]]
                    : ['error' => null, 'matched' => preg_match($pattern, mb_strtolower($text, 'UTF-8')) === 1];
            }
        }
        $this->render('admin/playground', $data);
    }

    /** @return array<string, string> */
    private function input(): array
    {
        return [
            'code'      => strtolower($this->text('code', 50)),
            'category'  => strtolower($this->text('category', 50)),
            'label'     => $this->text('label', 120),
            'reason'    => $this->text('reason', 500),
            'pattern'   => $this->text('pattern', 500),
            'weight'    => $this->text('weight', 3),
            'is_active' => isset($_POST['is_active']) ? '1' : '0',
        ];
    }

    /** @param array<string, string> $values @param array<int, string> $errors */
    private function form(?int $id, array $values, array $errors): void
    {
        $this->render('admin/rules/form', [
            'title'  => $id === null ? 'Tambah aturan' : 'Ubah aturan',
            'id'     => $id,
            'v'      => $values,
            'errors' => $errors,
        ]);
    }

    private function notFound(): void
    {
        http_response_code(404);
        View::render('404', ['title' => 'Tidak ditemukan']);
    }
}
