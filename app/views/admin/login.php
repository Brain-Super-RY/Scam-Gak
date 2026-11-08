<section aria-labelledby="page-title" class="narrow">
    <div class="field-header mb-4">
        <div>
            <span class="admin-badge-live"><?= icon('shield', 14) ?> Portal Terautentikasi</span>
            <h1 id="page-title" class="mt-2">Masuk Pengelola</h1>
            <p class="muted">Panel kendali operasional, dataset heuristik, dan metrik riset Scam Gak?.</p>
        </div>
    </div>

    <form method="post" action="<?= admin_url('/masuk') ?>" class="stack">
        <?= csrf_field() ?>
        <div>
            <label for="username">Nama pengguna admin</label>
            <input type="text" id="username" name="username" required maxlength="50" autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="Ketik nama pengguna pengelola" class="mono">
        </div>
        <div>
            <label for="password">Kata sandi</label>
            <div class="password-wrapper">
                <input type="password" id="password" name="password" required maxlength="200" autocomplete="current-password" placeholder="Masukkan kata sandi admin">
                <button type="button" class="password-toggle" data-password-toggle aria-label="Lihat kata sandi" aria-pressed="false">
                    <span class="icon-eye"><?= icon('eye', 20) ?></span>
                    <span class="icon-eye-off" hidden><?= icon('eye-off', 20) ?></span>
                </button>
            </div>
        </div>
        <button type="submit" class="btn btn--primary">Masuk ke Panel Pengelola</button>
    </form>

    <div class="admin-tip-card mt-5">
        <p><strong>Privasi & Keamanan:</strong> Percobaan masuk dipantau dan dibatasi (throttled). Akses tanpa izin tercatat dalam log audit keamanan.</p>
    </div>
</section>
