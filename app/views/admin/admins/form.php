<?php
/**
 * @var ?int $id
 * @var array<string, mixed> $v
 * @var array<int, string> $errors
 */
$isNew = $id === null;
$action = $isNew ? admin_url('/kelola-admin/simpan') : admin_url('/kelola-admin/' . (int) $id . '/simpan');
?>
<a href="<?= e(admin_url('/kelola-admin')) ?>" class="admin-back-link">
    <?= icon('chevron-left', 16) ?> Kembali ke daftar admin
</a>

<div class="admin-header">
    <div>
        <h1><?= $isNew ? 'Tambah Administrator Baru' : 'Ubah Data Administrator' ?></h1>
        <p class="admin-header-subtitle">
            <?= $isNew
                ? 'Buat kredensial akun administrator baru agar pengelolaan sistem tidak bergantung pada satu orang saja.'
                : 'Perbarui email, hak akses peran, atau setel kata sandi baru untuk akun administrator #' . (int) $id . '.' ?>
        </p>
    </div>
</div>

<?php if ($errors): ?>
    <div class="alert alert--error" role="alert">
        <ul class="error-list">
            <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="admin-panel admin-panel--narrow">
    <div class="admin-tip-card">
        <p><strong>Hierarki Wewenang:</strong> <em>Superadmin</em> memiliki kendali penuh (tambah/hapus admin dan seluruh modul), sedangkan <em>Admin Operasional</em> bertugas mengawasi aturan, dataset, dan log cek.</p>
    </div>

    <form method="post" action="<?= e($action) ?>" class="stack">
        <?= csrf_field() ?>

        <div>
            <label for="username">Nama pengguna admin</label>
            <input type="text" id="username" name="username" value="<?= e($v['username']) ?>" required minlength="3" maxlength="30"
                   class="mono" autocomplete="username" spellcheck="false" <?= !$isNew ? 'readonly' : '' ?>
                   placeholder="misal: admin_ops2">
            <p class="admin-form-hint">3–30 karakter alfanumerik. Nama pengguna tidak dapat diubah setelah dibuat.</p>
        </div>

        <div>
            <label for="email">Alamat email resmi</label>
            <input type="email" id="email" name="email" value="<?= e($v['email']) ?>" maxlength="190"
                   autocomplete="email" spellcheck="false" placeholder="admin@instansi.go.id">
            <p class="admin-form-hint">Email aktif untuk korespondensi resmi dan audit keamanan.</p>
        </div>

        <div>
            <label for="role">Peran & Tingkat Wewenang</label>
            <select id="role" name="role" required>
                <option value="admin" <?= ($v['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin Operasional (Pengawasan Aturan, Dataset & Cek)</option>
                <option value="superadmin" <?= ($v['role'] ?? '') === 'superadmin' ? 'selected' : '' ?>>Superadmin (Akses Penuh Termasuk Manajemen Admin)</option>
            </select>
        </div>

        <?php if ($isNew): ?>
            <div>
                <label for="password">Kata sandi</label>
                <div class="password-wrapper">
                    <input type="password" id="password" name="password" required minlength="10" maxlength="200" autocomplete="new-password" placeholder="Minimal 10 karakter unik">
                    <button type="button" class="password-toggle" data-password-toggle aria-label="Lihat kata sandi" aria-pressed="false">
                        <span class="icon-eye"><?= icon('eye', 20) ?></span>
                        <span class="icon-eye-off" hidden><?= icon('eye-off', 20) ?></span>
                    </button>
                </div>
                <p class="admin-form-hint">Minimal 10 karakter (kombinasi huruf besar, kecil, angka, dan simbol).</p>
            </div>

            <div>
                <label for="password_confirm">Ulangi kata sandi</label>
                <div class="password-wrapper">
                    <input type="password" id="password_confirm" name="password_confirm" required minlength="10" maxlength="200" autocomplete="new-password" placeholder="Ketik ulang kata sandi">
                    <button type="button" class="password-toggle" data-password-toggle aria-label="Lihat konfirmasi kata sandi" aria-pressed="false">
                        <span class="icon-eye"><?= icon('eye', 20) ?></span>
                        <span class="icon-eye-off" hidden><?= icon('eye-off', 20) ?></span>
                    </button>
                </div>
            </div>
        <?php else: ?>
            <div>
                <label for="new_password">Kata sandi baru (kosongkan jika tidak ingin diubah)</label>
                <div class="password-wrapper">
                    <input type="password" id="new_password" name="new_password" minlength="10" maxlength="200" autocomplete="new-password" placeholder="Kosongkan jika tidak diganti">
                    <button type="button" class="password-toggle" data-password-toggle aria-label="Lihat kata sandi baru" aria-pressed="false">
                        <span class="icon-eye"><?= icon('eye', 20) ?></span>
                        <span class="icon-eye-off" hidden><?= icon('eye-off', 20) ?></span>
                    </button>
                </div>
                <p class="admin-form-hint">Isi hanya jika ingin mengganti kata sandi admin ini (minimal 10 karakter).</p>
            </div>

            <div>
                <label for="new_password_confirm">Ulangi kata sandi baru</label>
                <div class="password-wrapper">
                    <input type="password" id="new_password_confirm" name="new_password_confirm" minlength="10" maxlength="200" autocomplete="new-password" placeholder="Ketik ulang kata sandi baru">
                    <button type="button" class="password-toggle" data-password-toggle aria-label="Lihat konfirmasi kata sandi baru" aria-pressed="false">
                        <span class="icon-eye"><?= icon('eye', 20) ?></span>
                        <span class="icon-eye-off" hidden><?= icon('eye-off', 20) ?></span>
                    </button>
                </div>
            </div>
        <?php endif; ?>

        <div class="admin-form-actions">
            <button type="submit" class="btn btn--primary">Simpan Administrator</button>
            <a class="btn btn--secondary" href="<?= e(admin_url('/kelola-admin')) ?>">Batal</a>
        </div>
    </form>
</div>
