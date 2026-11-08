<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\View;
use App\Helpers\Auth;
use App\Models\Admin;
use App\Models\LoginThrottle;
use App\Models\User;

final class AdminAuthController extends Controller
{
    /**
     * Gerbang Masuk Rahasia (Secret Knock Entrance).
     */
    public function secretKnock(): void
    {
        $key = $_GET['kunci'] ?? $_GET['key'] ?? null;
        if (is_string($key) && \App\Helpers\AdminGatekeeper::verifyKey($key)) {
            \App\Helpers\AdminGatekeeper::unlock();
            flash_set('ok', 'Gerbang admin berhasil dibuka. Silakan masuk.');
            View::redirect('/' . \App\Helpers\AdminGatekeeper::path() . '/masuk');
        }
        \App\Helpers\AdminGatekeeper::renderStealth404();
    }

    public function showLogin(): void
    {
        $this->requireDb();
        if (Auth::adminId() !== null) {
            View::redirect(admin_url());
        }
        View::render('admin/login', ['title' => 'Masuk admin']);
    }

    public function login(): void
    {
        $this->requireDb();
        $this->guardPost(admin_url('/masuk'));

        $username = trim($this->text('username', 50));
        $password = $this->secret('password');

        if (LoginThrottle::tooMany('admin', $username)) {
            flash_set('error', 'Terlalu banyak percobaan gagal. Coba lagi dalam 15 menit.');
            View::redirect(admin_url('/masuk'));
        }

        $admin = Admin::findByUsername($username);

        // Memakai verifikasi pengguna (dengan hash palsu) agar waktu respons seragam
        $ok = $admin !== null
            ? password_verify($password, (string) $admin['password_hash'])
            : User::verify(null, $password);

        if (!$ok) {
            LoginThrottle::fail('admin', $username);
            flash_set('error', 'Nama pengguna atau kata sandi salah.');
            View::redirect(admin_url('/masuk'));
        }

        if (isset($admin['is_active']) && !(int) $admin['is_active']) {
            flash_set('error', 'Akun administrator Anda sedang dinonaktifkan oleh Superadmin.');
            View::redirect(admin_url('/masuk'));
        }

        LoginThrottle::clear('admin', $username);
        Admin::touchLogin((int) $admin['id']);
        Auth::login('admin', (int) $admin['id']);
        View::redirect(admin_url());
    }

    public function logout(): void
    {
        $this->guardPost(admin_url('/masuk'));
        Auth::logout('admin');
        flash_set('ok', 'Kamu sudah keluar dari panel admin.');
        View::redirect(admin_url('/masuk'));
    }
}
