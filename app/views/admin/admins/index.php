<?php
/**
 * @var array<int, array<string, mixed>> $admins
 * @var array<string, mixed> $currentAdmin
 * @var bool $isSuperAdmin
 */
?>
<div class="admin-header">
    <div>
        <h1>Kelola Administrator</h1>
        <p class="admin-header-subtitle">Manajemen multi-admin, pembagian peran operasional (Superadmin & Admin), dan pencegahan kelelahan tim (*single point of failure*).</p>
    </div>
    <div class="actions">
        <?php if ($isSuperAdmin): ?>
            <a class="btn btn--primary btn--small" href="<?= e(admin_url('/kelola-admin/baru')) ?>">+ Tambah admin baru</a>
        <?php endif; ?>
    </div>
</div>

<div class="admin-stat-grid mb-6">
    <div class="admin-stat-card">
        <div class="admin-stat-top">
            <span class="admin-stat-label">Total Admin</span>
            <span class="admin-stat-icon"><?= icon('shield', 20) ?></span>
        </div>
        <div class="admin-stat-val"><?= count($admins) ?></div>
        <p class="admin-stat-sub">Petugas terdaftar di sistem</p>
    </div>

    <div class="admin-stat-card">
        <div class="admin-stat-top">
            <span class="admin-stat-label">Peran Anda</span>
            <span class="admin-stat-icon"><?= icon('check', 20) ?></span>
        </div>
        <div class="admin-stat-val">
            <span class="badge <?= ($currentAdmin['role'] ?? '') === 'superadmin' ? 'badge--high' : 'badge--low' ?>">
                <?= strtoupper(e((string) ($currentAdmin['role'] ?? 'admin'))) ?>
            </span>
        </div>
        <p class="admin-stat-sub">Masuk sebagai <strong><?= e((string) $currentAdmin['username']) ?></strong></p>
    </div>
</div>

<div class="admin-panel">
    <div class="admin-panel-head">
        <div>
            <h2>Daftar Administrator Sistem</h2>
            <p class="admin-section-desc">Superadmin memiliki wewenang penuh membuat, mengubah peran, menonaktifkan, atau menghapus akun administrator lain.</p>
        </div>
    </div>

    <div class="table-wrap">
        <table class="table">
            <caption class="visually-hidden">Daftar Administrator</caption>
            <thead>
                <tr>
                    <th scope="col">Nama pengguna</th>
                    <th scope="col">Email Resmi</th>
                    <th scope="col">Peran / Otoritas</th>
                    <th scope="col">Status Akun</th>
                    <th scope="col">Waktu Dibuat</th>
                    <th scope="col">Terakhir Masuk</th>
                    <th scope="col" class="num">Aksi Akun</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($admins as $adm): ?>
                <?php
                $isSelf = (int) $adm['id'] === (int) $currentAdmin['id'];
                $roleLabel = ($adm['role'] ?? 'admin') === 'superadmin' ? 'Superadmin' : 'Admin Operasional';
                ?>
                <tr>
                    <td>
                        <strong class="mono"><?= e((string) $adm['username']) ?></strong>
                        <?php if ($isSelf): ?>
                            <span class="badge badge--low">Akun Anda</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!empty($adm['email'])): ?>
                            <span class="mono"><?= e((string) $adm['email']) ?></span>
                        <?php else: ?>
                            <span class="muted">– (Belum disetel)</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge <?= ($adm['role'] ?? '') === 'superadmin' ? 'badge--high' : 'badge--neutral' ?>">
                            <?= e($roleLabel) ?>
                        </span>
                    </td>
                    <td>
                        <?= (int) ($adm['is_active'] ?? 1)
                            ? '<span class="badge badge--low">Aktif</span>'
                            : '<span class="badge badge--off">Nonaktif</span>' ?>
                    </td>
                    <td><small class="muted"><?= e(fmt_date($adm['created_at'])) ?></small></td>
                    <td><small class="muted"><?= !empty($adm['last_login_at']) ? e(fmt_date($adm['last_login_at'])) : '–' ?></small></td>
                    <td class="actions-cell num">
                        <?php if ($isSuperAdmin): ?>
                            <a href="<?= e(admin_url('/kelola-admin/' . (int) $adm['id'] . '/ubah')) ?>" class="btn btn--secondary btn--small">Ubah</a>

                            <?php if (!$isSelf): ?>
                                <form method="post" action="<?= e(admin_url('/kelola-admin/' . (int) $adm['id'] . '/toggle')) ?>" class="inline-form">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn--secondary btn--small">
                                        <?= (int) ($adm['is_active'] ?? 1) ? 'Nonaktifkan' : 'Aktifkan' ?>
                                    </button>
                                </form>

                                <details class="confirm">
                                    <summary>Hapus</summary>
                                    <form method="post" action="<?= e(admin_url('/kelola-admin/' . (int) $adm['id'] . '/hapus')) ?>">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn--danger btn--small">Ya, hapus</button>
                                    </form>
                                </details>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="muted">Hanya baca</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
