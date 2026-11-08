<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Helpers\EmailValidator;
use App\Models\Admin;

final class AdminManageController extends AdminBaseController
{
    public function index(): void
    {
        $this->requireSuperAdmin();
        $currentAdmin = $this->admin;
        $admins = Admin::all();

        $this->render('admin/admins/index', [
            'title'        => 'Kelola Administrator',
            'admins'       => $admins,
            'currentAdmin' => $currentAdmin,
            'isSuperAdmin' => ($currentAdmin['role'] ?? '') === 'superadmin',
        ]);
    }

    public function create(): void
    {
        $this->requireSuperAdmin();
        $this->render('admin/admins/form', [
            'title'  => 'Tambah Administrator Baru',
            'id'     => null,
            'v'      => ['username' => '', 'email' => '', 'role' => 'admin'],
            'errors' => [],
        ]);
    }

    public function store(): void
    {
        $this->requireSuperAdmin();
        $this->guardPost('/admin/kelola-admin');

        $username = trim($this->text('username', 50));
        $emailRaw = trim($this->text('email', 190));
        $password = $this->secret('password');
        $confirm  = $this->secret('password_confirm');
        $role     = $this->text('role', 20) === 'superadmin' ? 'superadmin' : 'admin';

        $errors = [];
        if (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $username)) {
            $errors[] = 'Nama pengguna admin harus 3–30 karakter (huruf, angka, titik, atau garis bawah).';
        }
        if (Admin::findByUsername($username) !== null) {
            $errors[] = 'Nama pengguna administrator sudah terdaftar.';
        }

        $sanitizedEmail = null;
        if ($emailRaw !== '') {
            $check = EmailValidator::validate($emailRaw);
            if (!$check['valid']) {
                $errors[] = $check['error'];
            } else {
                $sanitizedEmail = $check['sanitized'];
                if (Admin::findByEmail($sanitizedEmail) !== null) {
                    $errors[] = 'Alamat email ini sudah dipakai oleh akun admin lain.';
                }
            }
        }

        if (mb_strlen($password) < 10) {
            $errors[] = 'Kata sandi administrator minimal 10 karakter.';
        }
        if ($password !== $confirm) {
            $errors[] = 'Konfirmasi kata sandi tidak cocok.';
        }

        if ($errors) {
            http_response_code(422);
            $this->render('admin/admins/form', [
                'title'  => 'Tambah Administrator Baru',
                'id'     => null,
                'v'      => ['username' => $username, 'email' => $emailRaw, 'role' => $role],
                'errors' => $errors,
            ]);
            return;
        }

        Admin::create($username, $password, $sanitizedEmail, $role);
        flash_set('ok', 'Administrator baru "' . $username . '" (' . ucfirst($role) . ') berhasil dibuat.');
        View::redirect('/admin/kelola-admin');
    }

    public function edit(int $id): void
    {
        $this->requireSuperAdmin();
        $target = Admin::find($id);
        if ($target === null) {
            $this->notFound();
            return;
        }

        $this->render('admin/admins/form', [
            'title'  => 'Ubah Data Administrator',
            'id'     => $id,
            'v'      => [
                'username' => (string) $target['username'],
                'email'    => (string) ($target['email'] ?? ''),
                'role'     => (string) ($target['role'] ?? 'admin'),
            ],
            'errors' => [],
        ]);
    }

    public function update(int $id): void
    {
        $this->requireSuperAdmin();
        $this->guardPost('/admin/kelola-admin');

        $target = Admin::find($id);
        if ($target === null) {
            $this->notFound();
            return;
        }

        $emailRaw = trim($this->text('email', 190));
        $role     = $this->text('role', 20) === 'superadmin' ? 'superadmin' : 'admin';
        $newPass  = $this->secret('new_password');
        $confirm  = $this->secret('new_password_confirm');

        $errors = [];
        $sanitizedEmail = null;
        if ($emailRaw !== '') {
            $check = EmailValidator::validate($emailRaw);
            if (!$check['valid']) {
                $errors[] = $check['error'];
            } else {
                $sanitizedEmail = $check['sanitized'];
                $existing = Admin::findByEmail($sanitizedEmail);
                if ($existing !== null && (int) $existing['id'] !== $id) {
                    $errors[] = 'Alamat email ini sudah dipakai oleh akun admin lain.';
                }
            }
        }

        if ($newPass !== '') {
            if (mb_strlen($newPass) < 10) {
                $errors[] = 'Kata sandi baru administrator minimal 10 karakter.';
            }
            if ($newPass !== $confirm) {
                $errors[] = 'Konfirmasi kata sandi baru tidak cocok.';
            }
        }

        // Cegah superadmin mencopot peran diri sendiri jika ia satu-satunya superadmin aktif
        if ($id === (int) $this->admin['id'] && $role !== 'superadmin') {
            $errors[] = 'Anda tidak dapat menurunkan peran Superadmin akun Anda sendiri.';
        }

        if ($errors) {
            http_response_code(422);
            $this->render('admin/admins/form', [
                'title'  => 'Ubah Data Administrator',
                'id'     => $id,
                'v'      => ['username' => (string) $target['username'], 'email' => $emailRaw, 'role' => $role],
                'errors' => $errors,
            ]);
            return;
        }

        Admin::update($id, $sanitizedEmail, $role, $newPass !== '' ? $newPass : null);
        flash_set('ok', 'Data administrator "' . $target['username'] . '" berhasil diperbarui.');
        View::redirect('/admin/kelola-admin');
    }

    public function toggle(int $id): void
    {
        $this->requireSuperAdmin();
        $this->guardPost('/admin/kelola-admin');

        if ($id === (int) $this->admin['id']) {
            flash_set('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
            View::redirect('/admin/kelola-admin');
            return;
        }

        $target = Admin::find($id);
        if ($target !== null) {
            $newStatus = !(int) ($target['is_active'] ?? 1);
            Admin::setActive($id, $newStatus);
            flash_set('ok', 'Akun admin "' . $target['username'] . '" ' . ($newStatus ? 'diaktifkan.' : 'dinonaktifkan.'));
        }

        View::redirect('/admin/kelola-admin');
    }

    public function destroy(int $id): void
    {
        $this->requireSuperAdmin();
        $this->guardPost('/admin/kelola-admin');

        if ($id === (int) $this->admin['id']) {
            flash_set('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
            View::redirect('/admin/kelola-admin');
            return;
        }

        $target = Admin::find($id);
        if ($target !== null) {
            Admin::delete($id);
            flash_set('ok', 'Administrator "' . $target['username'] . '" berhasil dihapus dari sistem.');
        }

        View::redirect('/admin/kelola-admin');
    }

    private function requireSuperAdmin(): void
    {
        if (($this->admin['role'] ?? '') !== 'superadmin') {
            flash_set('error', 'Akses ditolak: Hanya Superadmin yang berwenang mengelola data administrator.');
            View::redirect('/admin');
            exit;
        }
    }
}
