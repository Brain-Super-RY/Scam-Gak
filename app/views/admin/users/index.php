<?php /** @var array $items @var int $total @var int $page @var int $pages */ ?>
<div class="admin-header">
    <div>
        <h1>Pengguna</h1>
        <p class="admin-header-subtitle">Manajemen akun terdaftar dan pemulihan kata sandi darurat.</p>
    </div>
    <span class="admin-badge-live">Total <?= number_format((int) $total, 0, ',', '.') ?> Akun</span>
</div>

<div class="admin-panel">
    <div class="admin-panel-head">
        <div>
            <h2>Daftar Akun Pengguna</h2>
            <p class="admin-section-desc">Karena sistem mengutamakan privasi tanpa meminta email, lupa sandi diatur ulang oleh admin melalui sandi sementara.</p>
        </div>
    </div>

    <?php if (!$items): ?>
        <div class="admin-empty-state">
            <span class="admin-empty-icon"><?= icon('user', 24) ?></span>
            <p><strong>Belum ada akun pengguna</strong></p>
            <p class="muted">Belum ada akun pengguna terdaftar di sistem.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <caption class="visually-hidden">Daftar pengguna</caption>
                <thead>
                    <tr>
                        <th scope="col">Nama pengguna</th>
                        <th scope="col">Email & Verifikasi</th>
                        <th scope="col">Status</th>
                        <th scope="col">Waktu Bergabung</th>
                        <th scope="col">Terakhir Masuk</th>
                        <th scope="col" class="num">Riwayat Cek</th>
                        <th scope="col" class="num">Aksi Akun</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $u): ?>
                    <tr>
                        <td><strong class="mono"><?= e($u['username']) ?></strong></td>
                        <td>
                            <?php if (!empty($u['email'])): ?>
                                <span class="mono"><?= e((string) $u['email']) ?></span><br>
                                <small class="muted"><span class="badge badge--low">Terverifikasi</span></small>
                            <?php else: ?>
                                <span class="muted">– (Tanpa email)</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= (int) $u['is_active']
                                ? '<span class="badge badge--low">Aktif</span>'
                                : '<span class="badge badge--off">Nonaktif</span>' ?>
                        </td>
                        <td><small class="muted"><?= e(fmt_date($u['created_at'])) ?></small></td>
                        <td><small class="muted"><?= e(fmt_date($u['last_login_at'])) ?></small></td>
                        <td class="num"><strong><?= (int) $u['check_count'] ?></strong> kali</td>
                        <td class="actions-cell num">
                            <form method="post" action="<?= e(admin_url('/pengguna/' . (int) $u['id'] . '/toggle')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn--secondary btn--small">
                                    <?= (int) $u['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>
                                </button>
                            </form>
                            <details class="confirm">
                                <summary>Atur ulang sandi</summary>
                                <form method="post" action="<?= e(admin_url('/pengguna/' . (int) $u['id'] . '/reset')) ?>">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn--danger btn--small">Buat sandi sementara</button>
                                </form>
                            </details>
                            <details class="confirm">
                                <summary>Hapus</summary>
                                <form method="post" action="<?= e(admin_url('/pengguna/' . (int) $u['id'] . '/hapus')) ?>">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn--danger btn--small">Ya, hapus</button>
                                </form>
                            </details>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= pagination($page, $pages, admin_url('/pengguna')) ?>
    <?php endif; ?>
</div>
