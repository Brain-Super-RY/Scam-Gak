<section aria-labelledby="page-title" class="narrow">
    <h1 id="page-title">Masuk</h1>
    <p class="lead">Masuk untuk melihat riwayat pemeriksaanmu. Tanpa akun pun, pengecekan tetap bisa dipakai.</p>

    <form method="post" action="/masuk" class="stack">
        <?= csrf_field() ?>
        <div>
            <label for="username">Nama pengguna</label>
            <input type="text" id="username" name="username" required maxlength="30" autocomplete="username" autocapitalize="none" spellcheck="false">
        </div>
        <div>
            <label for="password">Kata sandi</label>
            <div class="password-wrapper">
                <input type="password" id="password" name="password" required maxlength="200" autocomplete="current-password">
                <button type="button" class="password-toggle" data-password-toggle aria-label="Lihat kata sandi" aria-pressed="false">
                    <span class="icon-eye"><?= icon('eye', 20) ?></span>
                    <span class="icon-eye-off" hidden><?= icon('eye-off', 20) ?></span>
                </button>
            </div>
        </div>
        <button type="submit" class="btn btn--primary">Masuk</button>
    </form>

    <p class="muted">Belum punya akun? <a href="/daftar">Daftar</a>.</p>
</section>
