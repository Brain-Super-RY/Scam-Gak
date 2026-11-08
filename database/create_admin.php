<?php

declare(strict_types=1);

/**
 * Buat akun admin (hanya lewat CLI; tidak ada pendaftaran admin lewat web).
 * Pakai: php database/create_admin.php <username>
 * Kata sandi diminta lewat prompt (min. 10 karakter). Untuk otomasi, set env ADMIN_PASSWORD.
 */

require __DIR__ . '/../app/bootstrap.php';

use App\Models\Admin;

if (PHP_SAPI !== 'cli') {
    exit("Hanya untuk CLI.\n");
}

$username = $argv[1] ?? '';
if (preg_match('/^[A-Za-z0-9_.]{3,50}$/', $username) !== 1) {
    fwrite(STDERR, "Pakai: php database/create_admin.php <username>   (3-50 karakter: huruf, angka, titik, garis bawah)\n");
    exit(1);
}
if (Admin::findByUsername($username) !== null) {
    fwrite(STDERR, "Admin \"{$username}\" sudah ada. Ganti kata sandi lewat panel admin.\n");
    exit(1);
}

$password = getenv('ADMIN_PASSWORD') ?: '';
if ($password === '') {
    $isWin = stripos(PHP_OS, 'WIN') === 0;
    $prompt = static function (string $label) use ($isWin): string {
        echo $label;
        if (!$isWin) {
            shell_exec('stty -echo 2>/dev/null');
        }
        $value = rtrim((string) fgets(STDIN), "\r\n");
        if (!$isWin) {
            shell_exec('stty echo 2>/dev/null');
            echo "\n";
        }
        return $value;
    };
    $password = $prompt('Kata sandi (min. 10 karakter): ');
    if ($prompt('Ulangi kata sandi: ') !== $password) {
        fwrite(STDERR, "Kata sandi tidak sama.\n");
        exit(1);
    }
}
if (mb_strlen($password) < 10) {
    fwrite(STDERR, "Kata sandi minimal 10 karakter.\n");
    exit(1);
}

$id = Admin::create($username, $password);
echo "Admin \"{$username}\" dibuat (id {$id}). Masuk di /admin/masuk\n";
