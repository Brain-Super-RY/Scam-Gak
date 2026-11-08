<?php /** @var array $items @var string $label @var int $total @var array $counts @var int $page @var int $pages */
$allCount = (int) ($counts['scam'] + $counts['bukan_scam']);
?>
<div class="admin-header">
    <div>
        <h1>Dataset penelitian</h1>
        <p class="admin-header-subtitle">Kelola dan kurasi korpus pesan penipuan untuk bahan pelatihan model Naive Bayes.</p>
    </div>
    <div class="admin-quick-actions">
        <a class="btn btn--primary btn--small" href="<?= admin_url('/dataset/baru') ?>">+ Tambah sampel</a>
        <a class="btn btn--secondary btn--small" href="<?= admin_url('/dataset/ekspor') ?>"><?= icon('file', 14) ?> Ekspor CSV (Excel)</a>
        <a class="btn btn--secondary btn--small" href="<?= admin_url('/dataset/ekspor?raw=1') ?>"><?= icon('copy', 14) ?> Ekspor CSV Mentah</a>
    </div>
</div>

<div class="admin-stat-grid admin-section">
    <div class="admin-stat-card">
        <div class="admin-stat-top">
            <span class="admin-stat-label">Total Sampel</span>
            <span class="admin-stat-icon"><?= icon('file', 18) ?></span>
        </div>
        <div class="admin-stat-val"><?= number_format($allCount, 0, ',', '.') ?></div>
        <p class="admin-stat-sub">Sampel korpus teranotasi</p>
    </div>
    <div class="admin-stat-card">
        <div class="admin-stat-top">
            <span class="admin-stat-label">Label Scam</span>
            <span class="admin-stat-icon"><?= icon('cross', 18) ?></span>
        </div>
        <div class="admin-stat-val admin-stat-val--danger"><?= number_format((int) $counts['scam'], 0, ',', '.') ?></div>
        <p class="admin-stat-sub"><?= $allCount > 0 ? round(($counts['scam'] / $allCount) * 100, 1) : 0 ?>% dari total korpus</p>
    </div>
    <div class="admin-stat-card">
        <div class="admin-stat-top">
            <span class="admin-stat-label">Bukan Scam</span>
            <span class="admin-stat-icon"><?= icon('check', 18) ?></span>
        </div>
        <div class="admin-stat-val admin-stat-val--safe"><?= number_format((int) $counts['bukan_scam'], 0, ',', '.') ?></div>
        <p class="admin-stat-sub"><?= $allCount > 0 ? round(($counts['bukan_scam'] / $allCount) * 100, 1) : 0 ?>% dari total korpus</p>
    </div>
</div>

<div class="admin-panel">
    <div class="admin-panel-head">
        <div>
            <h2>Daftar Sampel Terdaftar</h2>
            <p class="admin-section-desc">Nomor telepon, NIK, dan rekening otomatis disamarkan untuk perlindungan privasi PII.</p>
        </div>
    </div>

    <ul class="filters" aria-label="Filter label">
        <li><a href="<?= admin_url('/dataset') ?>"<?= $label === '' ? ' aria-current="page"' : '' ?>>Semua (<?= number_format($allCount, 0, ',', '.') ?>)</a></li>
        <li><a href="<?= admin_url('/dataset?label=scam') ?>"<?= $label === 'scam' ? ' aria-current="page"' : '' ?>>Scam (<?= number_format((int) $counts['scam'], 0, ',', '.') ?>)</a></li>
        <li><a href="<?= admin_url('/dataset?label=bukan_scam') ?>"<?= $label === 'bukan_scam' ? ' aria-current="page"' : '' ?>>Bukan scam (<?= number_format((int) $counts['bukan_scam'], 0, ',', '.') ?>)</a></li>
    </ul>

    <?php if (!$items): ?>
        <p class="muted">Belum ada sampel data untuk filter yang dipilih.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <caption class="visually-hidden">Sampel dataset</caption>
                <thead>
                    <tr>
                        <th scope="col" class="th-col-dataset-msg">Teks Pesan (Tersanitasi PII)</th>
                        <th scope="col">Label Klasifikasi</th>
                        <th scope="col">Kategori Modus</th>
                        <th scope="col">Sumber Sampel</th>
                        <th scope="col" class="num">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $r): ?>
                    <tr>
                        <td><?= excerpt($r['text_masked'], 120) ?></td>
                        <td>
                            <?= $r['label'] === 'scam'
                                ? '<span class="badge badge--high">' . icon('cross', 12) . ' Scam</span>'
                                : '<span class="badge badge--low">' . icon('check', 12) . ' Bukan scam</span>' ?>
                        </td>
                        <td><span class="badge badge--neutral"><?= e((string) $r['category']) ?></span></td>
                        <td><span class="muted"><?= e((string) $r['source']) ?></span></td>
                        <td class="actions-cell num">
                            <a href="<?= admin_url('/dataset/' . (int) $r['id'] . '/ubah') ?>" class="btn btn--secondary btn--small">Ubah</a>
                            <details class="confirm">
                                <summary>Hapus</summary>
                                <form method="post" action="<?= admin_url('/dataset/' . (int) $r['id'] . '/hapus') ?>">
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
        <?= pagination($page, $pages, admin_url('/dataset'), ['label' => $label]) ?>
    <?php endif; ?>
</div>
