<?php /** @var array $rules */
$activeCount = count(array_filter($rules, fn($r) => (int) $r['is_active'] === 1));
$totalHits = array_sum(array_column($rules, 'hits'));
?>
<div class="admin-header">
    <div>
        <h1>Aturan red flag</h1>
        <p class="admin-header-subtitle">Mesin deteksi heuristik berbasis pola regex dan pembobotan risiko.</p>
    </div>
    <div class="admin-quick-actions">
        <a class="btn btn--primary btn--small" href="<?= admin_url('/aturan/baru') ?>">+ Tambah aturan</a>
        <a class="btn btn--secondary btn--small" href="<?= admin_url('/uji') ?>"><?= icon('zap', 14) ?> Uji aturan</a>
    </div>
</div>

<div class="admin-stat-grid admin-section">
    <div class="admin-stat-card">
        <div class="admin-stat-top">
            <span class="admin-stat-label">Total Aturan</span>
            <span class="admin-stat-icon"><?= icon('file', 18) ?></span>
        </div>
        <div class="admin-stat-val"><?= count($rules) ?></div>
        <p class="admin-stat-sub">Aturan heuristik terdaftar</p>
    </div>
    <div class="admin-stat-card">
        <div class="admin-stat-top">
            <span class="admin-stat-label">Status Aktif</span>
            <span class="admin-stat-icon"><?= icon('check', 18) ?></span>
        </div>
        <div class="admin-stat-val"><?= $activeCount ?> <span class="admin-stat-sub">/ <?= count($rules) ?></span></div>
        <p class="admin-stat-sub">Beroperasi di mesin analisis</p>
    </div>
    <div class="admin-stat-card">
        <div class="admin-stat-top">
            <span class="admin-stat-label">Total Kecocokan</span>
            <span class="admin-stat-icon"><?= icon('warning', 18) ?></span>
        </div>
        <div class="admin-stat-val"><?= number_format($totalHits, 0, ',', '.') ?></div>
        <p class="admin-stat-sub">Pelanggaran yang terdeteksi</p>
    </div>
</div>

<div class="admin-sandbox-banner admin-sandbox-banner--compact">
    <div class="admin-sandbox-banner-icon"><?= icon('zap', 20) ?></div>
    <div class="admin-sandbox-banner-content">
        <strong class="admin-sandbox-banner-title">Simulator Regex Terintegrasi:</strong>
        <span class="admin-sandbox-banner-desc">Uji efektivitas pola baru terhadap serangan ReDoS dan evaluasi false positive secara instan.</span>
    </div>
    <div class="admin-sandbox-banner-action">
        <a class="btn btn--secondary btn--small" href="<?= admin_url('/uji') ?>"><?= icon('zap', 14) ?> Uji di Sandbox</a>
    </div>
</div>

<div class="admin-panel">
    <div class="admin-panel-head">
        <div>
            <h2>Daftar Aturan Aktif & Bobot</h2>
            <p class="admin-section-desc">Pola regex dan bobot dievaluasi otomatis tanpa ditampilkan ke publik.</p>
        </div>
    </div>

    <div class="table-wrap">
        <table class="table">
            <caption class="visually-hidden">Daftar aturan red flag</caption>
            <thead>
                <tr>
                    <th scope="col">Kode</th>
                    <th scope="col">Kategori</th>
                    <th scope="col">Nama Indikator</th>
                    <th scope="col" class="num">Bobot</th>
                    <th scope="col" class="num">Kecocokan</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="num">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rules as $r): ?>
                <tr>
                    <td>
                        <div class="admin-rule-code-cell">
                            <code class="entity-code"><?= e($r['code']) ?></code>
                            <?= (int) $r['id'] <= 20
                                ? '<span class="badge-mini badge-mini--cyan">CORE</span>'
                                : '<span class="badge-mini badge-mini--purple">CUSTOM</span>' ?>
                        </div>
                    </td>
                    <td><span class="badge badge-cat badge-cat--<?= e(strtolower($r['category'] ?? 'neutral')) ?>"><?= e($r['category']) ?></span></td>
                    <td><strong><?= e($r['label']) ?></strong></td>
                    <td class="num">
                        <span class="diag-pill <?= (int) $r['weight'] >= 40 ? 'diag-pill--danger' : ((int) $r['weight'] >= 25 ? 'diag-pill--warn' : 'diag-pill--neutral') ?>">
                            +<?= (int) $r['weight'] ?>
                        </span>
                    </td>
                    <td class="num"><strong><?= number_format((int) $r['hits'], 0, ',', '.') ?></strong></td>
                    <td>
                        <?= (int) $r['is_active']
                            ? '<span class="badge badge--low">Aktif</span>'
                            : '<span class="badge badge--off">Nonaktif</span>' ?>
                    </td>
                    <td class="actions-cell num">
                        <a href="<?= admin_url('/aturan/' . (int) $r['id'] . '/ubah') ?>" class="btn btn--secondary btn--small">Ubah</a>
                        <form method="post" action="<?= admin_url('/aturan/' . (int) $r['id'] . '/toggle') ?>" class="inline-form">
                            <?= csrf_field() ?>
                            <button type="submit" class="link-button"><?= (int) $r['is_active'] ? 'Matikan' : 'Nyalakan' ?></button>
                        </form>
                        <details class="confirm">
                            <summary>Hapus</summary>
                            <form method="post" action="<?= admin_url('/aturan/' . (int) $r['id'] . '/hapus') ?>">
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
</div>
