<?php /** @var array $errors @var string $old @var string $old_email */ ?>
<section aria-labelledby="page-title" class="narrow">
    <h1 id="page-title">Daftar akun</h1>
    <p class="lead">Akun itu opsional. Dengan akun, kamu bisa menyimpan riwayat pemeriksaan pribadi dan menghapusnya kapan saja.</p>
    <p class="muted">Gunakan nama pengguna unik dan email aktif untuk validasi kepemilikan akun serta mencegah registrasi otomatis bot.</p>

    <?php if ($errors): ?>
        <div class="alert alert--error" role="alert">
            <ul class="error-list">
                <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="/daftar" class="stack">
        <?= csrf_field() ?>
        <div>
            <label for="username">Nama pengguna</label>
            <input type="text" id="username" name="username" value="<?= e($old) ?>" required minlength="3" maxlength="30"
                   autocomplete="username" autocapitalize="none" spellcheck="false" aria-describedby="username-hint">
            <p id="username-hint" class="hint">3–30 karakter: huruf, angka, titik, atau garis bawah. Jangan pakai nama asli bila kamu ingin anonim.</p>
        </div>
        <div>
            <label for="email">Alamat email valid (opsional / verifikasi bot)</label>
            <input type="email" id="email" name="email" value="<?= e($old_email ?? '') ?>" maxlength="190"
                   autocomplete="email" spellcheck="false" placeholder="nama@gmail.com" aria-describedby="email-hint">
            <p id="email-hint" class="hint">Email aktif untuk verifikasi keaslian pengguna. Domain email sekali pakai (disposable/burner) otomatis ditolak.</p>
        </div>
        <div>
            <label for="password">Kata sandi</label>
            <div class="password-wrapper">
                <input type="password" id="password" name="password" required minlength="8" maxlength="200" autocomplete="new-password">
                <button type="button" class="password-toggle" data-password-toggle aria-label="Lihat kata sandi" aria-pressed="false">
                    <span class="icon-eye"><?= icon('eye', 20) ?></span>
                    <span class="icon-eye-off" hidden><?= icon('eye-off', 20) ?></span>
                </button>
            </div>
            <p class="hint">Minimal 8 karakter.</p>
        </div>
        <div>
            <label for="password_confirm">Ulangi kata sandi</label>
            <div class="password-wrapper">
                <input type="password" id="password_confirm" name="password_confirm" required minlength="8" maxlength="200" autocomplete="new-password">
                <button type="button" class="password-toggle" data-password-toggle aria-label="Lihat konfirmasi kata sandi" aria-pressed="false">
                    <span class="icon-eye"><?= icon('eye', 20) ?></span>
                    <span class="icon-eye-off" hidden><?= icon('eye-off', 20) ?></span>
                </button>
            </div>
        </div>
        <button type="submit" class="btn btn--primary">Buat akun</button>
    </form>

    <p class="muted">Sudah punya akun? <a href="/masuk">Masuk di sini</a>.</p>
</section>
