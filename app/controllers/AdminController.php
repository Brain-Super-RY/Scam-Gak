<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Models\Admin;
use App\Models\Stats;

final class AdminController extends AdminBaseController
{
    public function dashboard(): void
    {
        $this->render('admin/dashboard', ['title' => 'Dasbor', 'stats' => Stats::overview()]);
    }

    public function password(): void
    {
        $this->render('admin/password', ['title' => 'Ganti kata sandi']);
    }

    public function changePassword(): void
    {
        $this->guardPost('/admin/sandi');
        $current = $this->secret('current_password');
        $new = $this->secret('new_password');
        $confirm = $this->secret('new_password_confirm');

        if (!password_verify($current, (string) $this->admin['password_hash'])) {
            flash_set('error', 'Kata sandi saat ini salah.');
        } elseif (mb_strlen($new) < 10 || mb_strlen($new) > 200) {
            flash_set('error', 'Kata sandi baru admin minimal 10 karakter.');
        } elseif ($new !== $confirm) {
            flash_set('error', 'Konfirmasi kata sandi baru tidak sama.');
        } else {
            Admin::updatePassword((int) $this->admin['id'], $new);
            \App\Helpers\Auth::login('admin', (int) $this->admin['id']);
            flash_set('ok', 'Kata sandi admin berhasil diubah.');
        }
        View::redirect('/admin/sandi');
    }
}
