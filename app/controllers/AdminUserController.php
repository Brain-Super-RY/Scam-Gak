<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Models\User;

final class AdminUserController extends AdminBaseController
{
    private const PER_PAGE = 25;

    public function index(): void
    {
        $total = User::count();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($this->page(), $pages);

        $this->render('admin/users/index', [
            'title' => 'Pengguna',
            'items' => User::page(self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'total' => $total,
            'page'  => $page,
            'pages' => $pages,
        ]);
    }

    public function toggle(int $id): void
    {
        $this->guardPost('/admin/pengguna');
        $user = User::find($id);
        if ($user !== null) {
            User::setActive($id, !(int) $user['is_active']);
            flash_set('ok', 'Akun "' . $user['username'] . '" ' . ((int) $user['is_active'] ? 'dinonaktifkan.' : 'diaktifkan.'));
        }
        View::redirect('/admin/pengguna');
    }

    /** Atur ulang kata sandi: dibuatkan sandi sementara dan ditampilkan SEKALI. */
    public function resetPassword(int $id): void
    {
        $this->guardPost('/admin/pengguna');
        $user = User::find($id);
        if ($user !== null) {
            $temp = bin2hex(random_bytes(6));
            User::updatePassword($id, $temp);
            flash_set('info', 'Kata sandi sementara untuk "' . $user['username'] . '": ' . $temp . ' (hanya tampil sekali, sampaikan ke pengguna dan minta segera diganti).');
        }
        View::redirect('/admin/pengguna');
    }

    /** Hapus akun pengguna secara permanen oleh admin */
    public function destroy(int $id): void
    {
        $this->guardPost('/admin/pengguna');
        $user = User::find($id);
        if ($user !== null) {
            User::delete($id);
            flash_set('ok', 'Akun pengguna "' . $user['username'] . '" beserta riwayatnya berhasil dihapus secara permanen.');
        }
        View::redirect('/admin/pengguna');
    }
}
