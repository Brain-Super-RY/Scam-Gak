<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\View;
use App\Helpers\Auth;
use App\Models\LoginThrottle;
use App\Models\User;
use PDOException;

/** Daftar, masuk, dan keluar untuk pelanggan (panel customer). */
final class AuthController extends Controller
{
    public function showRegister(): void
    {
        $this->requireDb();
        if (Auth::userId() !== null) {
            View::redirect('/akun');
        }
        View::render('auth/register', ['title' => 'Daftar', 'errors' => [], 'old' => '', 'old_email' => '']);
    }

    public function register(): void
    {
        $this->requireDb();
        $this->guardPost('/daftar');

        $username = trim($this->text('username', 100));
        $emailRaw = trim($this->text('email', 190));
        $password = $this->secret('password');
        $confirm = $this->secret('password_confirm');

        if (LoginThrottle::tooMany('register', $username)) {
            flash_set('error', 'Terlalu banyak percobaan. Coba lagi dalam 15 menit.');
            View::redirect('/daftar');
        }
        LoginThrottle::fail('register', $username); // setiap percobaan dihitung

        $errors = [];
        if (!User::usernameValid($username)) {
            $errors[] = 'Nama pengguna 3–30 karakter: huruf, angka, titik, atau garis bawah.';
        }

        // Validasi Email Aktif & Anti-Bot
        $sanitizedEmail = null;
        if ($emailRaw !== '') {
            $emailCheck = \App\Helpers\EmailValidator::validate($emailRaw);
            if (!$emailCheck['valid']) {
                $errors[] = $emailCheck['error'];
            } else {
                $sanitizedEmail = $emailCheck['sanitized'];
                if (User::findByEmail($sanitizedEmail) !== null) {
                    $errors[] = 'Alamat email ini sudah terdaftar di sistem. Silakan gunakan email lain atau masuk.';
                }
            }
        }

        if (mb_strlen($password) < 8 || mb_strlen($password) > 200) {
            $errors[] = 'Kata sandi minimal 8 karakter.';
        }
        if ($password !== $confirm) {
            $errors[] = 'Konfirmasi kata sandi tidak sama.';
        }
        if (!$errors && User::findByUsername($username) !== null) {
            $errors[] = 'Nama pengguna sudah dipakai. Pilih yang lain.';
        }

        if (!$errors) {
            try {
                $id = User::create($username, $password, $sanitizedEmail);
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') {
                    throw $e;
                }
                $errors[] = 'Nama pengguna atau email sudah dipakai. Pilih yang lain.';
            }
        }

        if ($errors) {
            http_response_code(422);
            View::render('auth/register', [
                'title' => 'Daftar',
                'errors' => $errors,
                'old' => $username,
                'old_email' => $emailRaw,
            ]);
            return;
        }

        LoginThrottle::clear('register', $username);
        Auth::login('user', $id);
        flash_set('ok', 'Akun berhasil dibuat. Selamat datang!');
        View::redirect('/akun');
    }

    public function showLogin(): void
    {
        $this->requireDb();
        if (Auth::userId() !== null) {
            View::redirect('/akun');
        }
        View::render('auth/login', ['title' => 'Masuk']);
    }

    public function login(): void
    {
        $this->requireDb();
        $this->guardPost('/masuk');

        $username = trim($this->text('username', 30));
        $password = $this->secret('password');

        if (LoginThrottle::tooMany('user', $username)) {
            flash_set('error', 'Terlalu banyak percobaan gagal. Coba lagi dalam 15 menit.');
            View::redirect('/masuk');
        }

        $user = User::findByUsername($username);

        if (!User::verify($user, $password) || !(int) $user['is_active']) {
            LoginThrottle::fail('user', $username);
            flash_set('error', 'Nama pengguna atau kata sandi salah.');
            View::redirect('/masuk');
        }

        if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
            User::updatePassword((int) $user['id'], $password);
        }
        LoginThrottle::clear('user', $username);
        User::touchLogin((int) $user['id']);
        Auth::login('user', (int) $user['id']);
        View::redirect('/akun');
    }

    public function logout(): void
    {
        $this->guardPost('/');
        Auth::logout('user');
        flash_set('ok', 'Kamu sudah keluar.');
        View::redirect('/');
    }
}
