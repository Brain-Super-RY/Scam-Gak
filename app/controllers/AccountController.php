<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\View;
use App\Helpers\Auth;
use App\Models\Check;
use App\Models\User;

/** Panel customer: riwayat cek pribadi dan pengaturan akun. */
final class AccountController extends Controller
{
    private const PER_PAGE = 15;

    /** @var array<string, mixed> */
    private array $user = [];

    public function __construct()
    {
        $this->requireDb();
        $this->user = Auth::requireUser();
    }

    public function index(): void
    {
        $uid = (int) $this->user['id'];
        $total = Check::countForUser($uid);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($this->page(), $pages);

        View::render('account/index', [
            'title'  => 'Akun saya',
            'user'   => $this->user,
            'total'  => $total,
            'levels' => Check::levelCountsForUser($uid),
            'items'  => Check::pageForUser($uid, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'page'   => $page,
            'pages'  => $pages,
        ]);
    }

    public function show(int $id): void
    {
        $check = Check::findForUser($id, (int) $this->user['id']);
        if ($check === null) {
            http_response_code(404);
            View::render('404', ['title' => 'Tidak ditemukan']);
            return;
        }
        View::render('account/detail', [
            'title' => 'Detail pemeriksaan',
            'check' => $check,
            'flags' => Check::flagsFor($id),
            'level' => config('app')['levels'][$check['level']],
        ]);
    }

    public function destroy(int $id): void
    {
        $this->guardPost('/akun');
        Check::deleteForUser($id, (int) $this->user['id']);
        flash_set('ok', 'Riwayat pemeriksaan dihapus.');
        View::redirect('/akun');
    }

    public function destroyAll(): void
    {
        $this->guardPost('/akun');
        $n = Check::deleteAllForUser((int) $this->user['id']);
        flash_set('ok', "Seluruh riwayat dihapus ({$n} pemeriksaan).");
        View::redirect('/akun');
    }

    public function settings(): void
    {
        // Ambil data user paling baru dari DB untuk memastikan profil terkini
        $freshUser = User::find((int) $this->user['id']) ?? $this->user;
        $totalChecks = Check::countForUser((int) $freshUser['id']);
        $levels = Check::levelCountsForUser((int) $freshUser['id']);

        View::render('account/settings', [
            'title'       => 'Pengaturan Akun & Profil',
            'user'        => $freshUser,
            'totalChecks' => $totalChecks,
            'levels'      => $levels,
        ]);
    }

    public function updateProfile(): void
    {
        $this->guardPost('/akun/pengaturan');

        $fullName = trim($this->text('full_name', 100));
        $bio = trim($this->text('bio', 250));
        $emailRaw = trim($this->text('email', 190));

        $sanitizedEmail = null;
        if ($emailRaw !== '') {
            $check = \App\Helpers\EmailValidator::validate($emailRaw);
            if (!$check['valid']) {
                flash_set('error', $check['error']);
                View::redirect('/akun/pengaturan');
                return;
            }
            $sanitizedEmail = $check['sanitized'];

            $existing = User::findByEmail($sanitizedEmail);
            if ($existing !== null && (int) $existing['id'] !== (int) $this->user['id']) {
                flash_set('error', 'Alamat email ini sudah terdaftar oleh akun pengguna lain.');
                View::redirect('/akun/pengaturan');
                return;
            }
        }

        User::updateProfile(
            (int) $this->user['id'],
            $fullName !== '' ? $fullName : null,
            $bio !== '' ? $bio : null,
            $sanitizedEmail
        );

        flash_set('ok', 'Data profil Anda berhasil diperbarui.');
        View::redirect('/akun/pengaturan');
    }

    public function changePassword(): void
    {
        $this->guardPost('/akun/pengaturan');
        $current = $this->secret('current_password');
        $new = $this->secret('new_password');
        $confirm = $this->secret('new_password_confirm');

        if (!User::verify($this->user, $current)) {
            flash_set('error', 'Kata sandi saat ini salah.');
        } elseif (mb_strlen($new) < 8 || mb_strlen($new) > 200) {
            flash_set('error', 'Kata sandi baru minimal 8 karakter.');
        } elseif ($new !== $confirm) {
            flash_set('error', 'Konfirmasi kata sandi baru tidak sama.');
        } else {
            User::updatePassword((int) $this->user['id'], $new);
            Auth::login('user', (int) $this->user['id']); // putar ID sesi
            flash_set('ok', 'Kata sandi berhasil diubah.');
        }
        View::redirect('/akun/pengaturan');
    }

    public function deleteAccount(): void
    {
        $this->guardPost('/akun/pengaturan');
        if (!User::verify($this->user, $this->secret('password'))) {
            flash_set('error', 'Kata sandi salah. Akun tidak dihapus.');
            View::redirect('/akun/pengaturan');
        }
        User::delete((int) $this->user['id']);
        Auth::logout('user');
        flash_set('ok', 'Akunmu dan seluruh riwayatnya sudah dihapus.');
        View::redirect('/');
    }
}
