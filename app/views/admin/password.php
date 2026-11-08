<div class="admin-header">
    <div>
        <h1>Ganti kata sandi</h1>
        <p class="admin-header-subtitle">Perbarui kredensial akun administrator Anda untuk menjaga keamanan panel kontrol.</p>
    </div>
</div>

<div class="admin-panel admin-panel--narrow">
    <div class="admin-tip-card">
        <p><strong>Standar Keamanan:</strong> Gunakan minimal 10 karakter dengan kombinasi huruf besar, huruf kecil, angka, dan simbol unik. Jangan pernah membagikan kredensial admin kepada siapapun.</p>
    </div>

    <form method="post" action="<?= e(admin_url('/sandi')) ?>" class="stack">
        <?= csrf_field() ?>
        <div>
            <label for="current_password">Kata sandi saat ini</label>
            <div class="password-wrapper">
                <input type="password" id="current_password" name="current_password" required maxlength="200" autocomplete="current-password" placeholder="Masukkan kata sandi saat ini">
                <button type="button" class="password-toggle" data-password-toggle aria-label="Lihat kata sandi saat ini" aria-pressed="false">
                    <span class="icon-eye"><?= icon('eye', 20) ?></span>
                    <span class="icon-eye-off" hidden><?= icon('eye-off', 20) ?></span>
                </button>
            </div>
        </div>

        <div>
            <label for="new_password">Kata sandi baru</label>
            <div class="password-wrapper">
                <input type="password" id="new_password" name="new_password" required minlength="10" maxlength="200" autocomplete="new-password" placeholder="Minimal 10 karakter unik">
                <button type="button" class="password-toggle" data-password-toggle aria-label="Lihat kata sandi baru" aria-pressed="false">
                    <span class="icon-eye"><?= icon('eye', 20) ?></span>
                    <span class="icon-eye-off" hidden><?= icon('eye-off', 20) ?></span>
                </button>
            </div>
            <p class="admin-form-hint">Minimal 10 karakter untuk admin.</p>
        </div>

        <div>
            <label for="new_password_confirm">Ulangi kata sandi baru</label>
            <div class="password-wrapper">
                <input type="password" id="new_password_confirm" name="new_password_confirm" required minlength="10" maxlength="200" autocomplete="new-password" placeholder="Ketik ulang kata sandi baru">
                <button type="button" class="password-toggle" data-password-toggle aria-label="Lihat konfirmasi kata sandi baru" aria-pressed="false">
                    <span class="icon-eye"><?= icon('eye', 20) ?></span>
                    <span class="icon-eye-off" hidden><?= icon('eye-off', 20) ?></span>
                </button>
            </div>
        </div>

        <div class="admin-form-actions">
            <button type="submit" class="btn btn--primary">Simpan</button>
            <a class="btn btn--secondary" href="<?= e(admin_url()) ?>">Batal</a>
        </div>
    </form>
</div>
