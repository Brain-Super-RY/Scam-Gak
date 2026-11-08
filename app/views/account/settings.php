<?php
/**
 * @var array<string, mixed> $user
 * @var int $totalChecks
 * @var array<string, int> $levels
 */
?>
<section aria-labelledby="page-title" class="panel--wide">
    <div class="field-header">
        <div>
            <h1 id="page-title">Pengaturan akun</h1>
            <p class="muted">Kelola identitas profil publik, alamat email verifikasi, dan keamanan kata sandi akun Anda.</p>
        </div>
        <a href="/akun" class="btn btn--secondary btn--small">
            <?= icon('arrow-left', 16) ?> Kembali ke Dasbor Akun
        </a>
    </div>

    <!-- 1. KARTU PROFIL PENGGUNA (IDENTITAS & STATISTIK) -->
    <div class="card mb-6">
        <div class="field-header">
            <div>
                <p class="result-kicker">Profil Terdaftar</p>
                <h2 class="mt-0 mb-1">
                    <?= !empty($user['full_name']) ? e((string) $user['full_name']) : e((string) $user['username']) ?>
                </h2>
                <p class="muted mono mb-2">@<?= e((string) $user['username']) ?></p>
            </div>
            <div>
                <span class="badge badge--low font-bold">Pengguna Terverifikasi</span>
            </div>
        </div>

        <?php if (!empty($user['bio'])): ?>
            <p class="lead mb-4"><?= e((string) $user['bio']) ?></p>
        <?php else: ?>
            <p class="muted mb-4"><em>Belum ada bio singkat. Tuliskan bio Anda pada formulir profil di bawah ini.</em></p>
        <?php endif; ?>

        <div class="cards">
            <div class="card">
                <span class="small">Status Email</span>
                <?php if (!empty($user['email'])): ?>
                    <strong class="mono"><?= e((string) $user['email']) ?></strong>
                <?php else: ?>
                    <span class="muted">Belum ditautkan</span>
                <?php endif; ?>
            </div>

            <div class="card">
                <span class="small">Waktu Bergabung</span>
                <strong><?= e(fmt_date($user['created_at'])) ?></strong>
            </div>

            <div class="card">
                <span class="small">Total Pemeriksaan</span>
                <span class="big"><?= (int) ($totalChecks ?? 0) ?></span>
            </div>
        </div>
    </div>

    <!-- 2. FORMULIR UBAH PROFIL -->
    <div class="card mb-6">
        <h2>Perbarui data profil</h2>
        <p class="muted">Informasi nama lengkap dan bio bersifat opsional untuk melengkapi identitas akun Anda.</p>

        <form method="post" action="/akun/pengaturan/profil" class="stack stack--wide">
            <?= csrf_field() ?>

            <div>
                <label for="username_static">Nama pengguna (Username)</label>
                <input type="text" id="username_static" name="username_static" value="<?= e((string) $user['username']) ?>" readonly disabled class="mono">
                <p class="hint">Nama pengguna bersifat unik dan permanen.</p>
            </div>

            <div>
                <label for="full_name">Nama lengkap</label>
                <input type="text" id="full_name" name="full_name" value="<?= e((string) ($user['full_name'] ?? '')) ?>" maxlength="100" placeholder="misal: Budi Santoso">
            </div>

            <div>
                <label for="email">Alamat email</label>
                <input type="email" id="email" name="email" value="<?= e((string) ($user['email'] ?? '')) ?>" maxlength="190" placeholder="nama@gmail.com" autocomplete="email">
                <p class="hint">Email aktif untuk verifikasi keaslian dan perlindungan dari bot spam.</p>
            </div>

            <div>
                <label for="bio">Bio singkat</label>
                <textarea id="bio" name="bio" rows="2" maxlength="250" placeholder="Ceritakan sedikit tentang Anda atau aktivitas Anda..."><?= e((string) ($user['bio'] ?? '')) ?></textarea>
                <p class="hint">Maksimal 250 karakter.</p>
            </div>

            <button type="submit" class="btn btn--primary">Simpan perubahan profil</button>
        </form>
    </div>

    <!-- 3. FORMULIR GANTI KATA SANDI -->
    <div class="card mb-6">
        <h2>Ganti kata sandi</h2>
        <p class="muted">Gunakan kata sandi kuat minimal 8 karakter untuk melindungi akun dan riwayat Anda.</p>

        <form method="post" action="/akun/pengaturan/sandi" class="stack stack--wide">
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
                    <input type="password" id="new_password" name="new_password" required minlength="8" maxlength="200" autocomplete="new-password" placeholder="Minimal 8 karakter baru">
                    <button type="button" class="password-toggle" data-password-toggle aria-label="Lihat kata sandi baru" aria-pressed="false">
                        <span class="icon-eye"><?= icon('eye', 20) ?></span>
                        <span class="icon-eye-off" hidden><?= icon('eye-off', 20) ?></span>
                    </button>
                </div>
                <p class="hint">Minimal 8 karakter.</p>
            </div>
            <div>
                <label for="new_password_confirm">Ulangi kata sandi baru</label>
                <div class="password-wrapper">
                    <input type="password" id="new_password_confirm" name="new_password_confirm" required minlength="8" maxlength="200" autocomplete="new-password" placeholder="Ketik ulang kata sandi baru">
                    <button type="button" class="password-toggle" data-password-toggle aria-label="Lihat konfirmasi kata sandi baru" aria-pressed="false">
                        <span class="icon-eye"><?= icon('eye', 20) ?></span>
                        <span class="icon-eye-off" hidden><?= icon('eye-off', 20) ?></span>
                    </button>
                </div>
            </div>
            <button type="submit" class="btn btn--primary">Simpan kata sandi</button>
        </form>
    </div>

    <!-- 4. ZONA BAHAYA (HAPUS AKUN) -->
    <details class="danger">
        <summary>Hapus akun</summary>
        <p>Akun dan <strong>seluruh riwayat pemeriksaanmu</strong> akan dihapus permanen. Tindakan ini tidak bisa dibatalkan.</p>
        <form method="post" action="/akun/pengaturan/hapus" class="stack stack--wide">
            <?= csrf_field() ?>
            <div>
                <label for="password">Masukkan kata sandi untuk konfirmasi</label>
                <div class="password-wrapper">
                    <input type="password" id="password" name="password" required maxlength="200" autocomplete="current-password" placeholder="Ketik kata sandi konfirmasi">
                    <button type="button" class="password-toggle" data-password-toggle aria-label="Lihat kata sandi konfirmasi" aria-pressed="false">
                        <span class="icon-eye"><?= icon('eye', 20) ?></span>
                        <span class="icon-eye-off" hidden><?= icon('eye-off', 20) ?></span>
                    </button>
                </div>
            </div>
            <button type="submit" class="btn btn--danger">Hapus akun saya secara permanen</button>
        </form>
    </details>
</section>
