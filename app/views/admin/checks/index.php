<?php /** @var array $items @var string $level @var int $total @var int $page @var int $pages */ ?>
<div class="admin-header">
    <div>
        <h1>Riwayat pemeriksaan</h1>
        <p class="admin-header-subtitle">Log audit pemeriksaan pesan anonim dan pengguna terdaftar.</p>
    </div>
    <div class="admin-quick-actions">
        <a class="btn btn--secondary btn--small" href="<?= admin_url('/cek/ekspor' . ($level !== '' ? '?level=' . urlencode($level) : '')) ?>">
            <?= icon('file', 14) ?> Ekspor CSV (<?= number_format((int) $total, 0, ',', '.') ?> baris)
        </a>
    </div>
</div>

<div class="admin-panel">
    <div class="admin-panel-head">
        <div>
            <h2>Log Aktivitas Pengecekan</h2>
            <p class="admin-section-desc">Pesan pengguna hanya tersimpan jika ada izin *consent*, dan data pribadi (PII) otomatis disamarkan.</p>
        </div>
        <span class="admin-stat-sub">Total <?= number_format((int) $total, 0, ',', '.') ?> data</span>
    </div>

    <ul class="filters" aria-label="Filter hasil">
        <li><a href="<?= admin_url('/cek') ?>"<?= $level === '' ? ' aria-current="page"' : '' ?>>Semua Tingkat</a></li>
        <li><a href="<?= admin_url('/cek?level=low') ?>"<?= $level === 'low' ? ' aria-current="page"' : '' ?>>Belum ditemukan tanda</a></li>
        <li><a href="<?= admin_url('/cek?level=medium') ?>"<?= $level === 'medium' ? ' aria-current="page"' : '' ?>>Waspada</a></li>
        <li><a href="<?= admin_url('/cek?level=high') ?>"<?= $level === 'high' ? ' aria-current="page"' : '' ?>>Kemungkinan scam</a></li>
    </ul>

    <?php if (!$items): ?>
        <p class="muted">Belum ada data pemeriksaan untuk filter yang dipilih.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <caption class="visually-hidden">Riwayat pemeriksaan</caption>
                <thead>
                    <tr>
                        <th scope="col" class="th-col-id">ID</th>
                        <th scope="col">Waktu Pemeriksaan</th>
                        <th scope="col">Tipe Input</th>
                        <th scope="col">Hasil Deteksi</th>
                        <th scope="col" class="num">Skor</th>
                        <th scope="col">Identitas Akun</th>
                        <th scope="col">Umpan balik</th>
                        <th scope="col" class="th-col-msg">Cuplikan Pesan (Masked)</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $r): ?>
                    <tr>
                        <td class="muted"><?= (int) $r['id'] ?></td>
                        <td><small><?= e(fmt_date($r['created_at'])) ?></small></td>
                        <td><span class="badge badge--neutral"><?= e($r['input_type']) ?></span></td>
                        <td><?= level_badge($r['level']) ?></td>
                        <td class="num">
                            <span class="diag-pill <?= (int) $r['score'] >= 60 ? 'diag-pill--danger' : ((int) $r['score'] >= 30 ? 'diag-pill--warn' : 'diag-pill--safe') ?>">
                                <?= (int) $r['score'] ?>/100
                            </span>
                        </td>
                        <td>
                            <?= $r['username'] !== null
                                ? '<strong>' . e($r['username']) . '</strong>'
                                : '<span class="muted">Anonim (Tamu)</span>' ?>
                        </td>
                        <td>
                            <?php if ($r['helpful'] === null): ?>
                                <span class="muted">–</span>
                            <?php elseif ((int) $r['helpful'] === 1): ?>
                                <span class="badge badge--low"><?= icon('thumb-up', 12) ?> Membantu</span>
                            <?php else: ?>
                                <span class="badge badge--high"><?= icon('thumb-down', 12) ?> Tidak</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= $r['input_masked'] !== null
                                ? excerpt($r['input_masked'], 80)
                                : '<span class="muted">Tidak disimpan (tanpa izin)</span>' ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= pagination($page, $pages, admin_url('/cek'), ['level' => $level]) ?>
    <?php endif; ?>
</div>
