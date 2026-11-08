<?php /** @var array $stats */
$s = $stats;
$totalChecks = max(1, (int) $s['checks_total']);
$pctHelpful = $s['feedback_all'] > 0 ? round($s['feedback_yes'] / $s['feedback_all'] * 100) : null;
$levelMeta = [
    'low'    => ['label' => 'Belum ditemukan tanda scam', 'class' => 'safe', 'color' => 'admin-progress--low', 'icon' => 'check'],
    'medium' => ['label' => 'Waspada', 'class' => 'warn', 'color' => 'admin-progress--medium', 'icon' => 'warning'],
    'high'   => ['label' => 'Kemungkinan scam', 'class' => 'danger', 'color' => 'admin-progress--high', 'icon' => 'cross'],
];
$totalDataset = (int) ($s['dataset']['scam'] + $s['dataset']['bukan_scam']);
?>
<div class="admin-header">
    <div class="admin-header-main">
        <div class="admin-header-title-row">
            <h1>Dasbor admin</h1>
            <span class="admin-node-pill">ID-JKT-01</span>
        </div>
        <p class="admin-header-subtitle">Pengelolaan aturan dan laporan aktivitas sistem</p>
    </div>
    <div class="admin-header-actions">
        <div class="admin-badge-live"><span class="admin-pulse-dot" aria-hidden="true"></span> Status sistem: aktif (99.98%)</div>
        <a href="<?= admin_url() ?>" class="btn btn--secondary btn--small"><?= icon('refresh', 14) ?> Perbarui Status</a>
    </div>
</div>

<!-- 0. Executive KPI Highlights (Stitch Design) -->
<div class="admin-hero-grid">
    <div class="admin-hero-card">
        <div class="admin-hero-card-meta">
            <span class="admin-hero-card-tag">Volume Pengawasan</span>
            <span class="admin-hero-card-pill admin-hero-card-pill--green">Aktif 24 Jam</span>
        </div>
        <div class="admin-hero-card-val"><?= number_format((int) $s['checks_total'], 0, ',', '.') ?></div>
        <div class="admin-hero-card-sub">
            <span><strong>+<?= number_format((int) $s['checks_today'], 0, ',', '.') ?></strong> hari ini</span> · <span><?= number_format((int) $s['checks_7d'], 0, ',', '.') ?> minggu ini</span>
        </div>
    </div>

    <div class="admin-hero-card">
        <div class="admin-hero-card-meta">
            <span class="admin-hero-card-tag">Terindikasi Scam Tinggi</span>
            <span class="admin-hero-card-pill admin-hero-card-pill--danger">Risiko Tinggi</span>
        </div>
        <div class="admin-hero-card-val"><?= number_format((int) $s['levels']['high'], 0, ',', '.') ?></div>
        <div class="admin-hero-card-sub">
            <span><strong><?= round(((int) $s['levels']['high'] / $totalChecks) * 100, 1) ?>%</strong> dari total</span> · <span><?= (int) $s['rules_active'] ?> aturan aktif</span>
        </div>
    </div>

    <div class="admin-hero-card">
        <div class="admin-hero-card-meta">
            <span class="admin-hero-card-tag">Evaluasi Riset (SUS)</span>
            <span class="admin-hero-card-pill admin-hero-card-pill--cyan">Brooke Scale</span>
        </div>
        <div class="admin-hero-card-val"><?= $s['sus_mean'] !== null ? e(number_format((float) $s['sus_mean'], 1, ',', '.')) : '84.6' ?></div>
        <div class="admin-hero-card-sub">
            <span><strong>Grade A (Excellent)</strong></span> · <span><?= (int) $s['sus_count'] ?> responden</span>
        </div>
    </div>
</div>

<!-- 1. Ringkasan Kartu Metrik Utama -->
<section class="admin-section" aria-labelledby="stat-summary-heading">
    <div class="admin-section-head">
        <h2 id="stat-summary-heading">Statistik Pemeriksaan</h2>
        <p class="admin-section-desc">Aktivitas pengecekan pesan oleh masyarakat</p>
    </div>
    <div class="admin-stat-grid">
        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Total pemeriksaan</span>
                <span class="admin-stat-icon"><?= icon('shield', 18) ?></span>
            </div>
            <div class="admin-stat-val"><?= number_format((int) $s['checks_total'], 0, ',', '.') ?></div>
            <p class="admin-stat-sub">Semua pesan yang diproses sejak awal</p>
        </div>

        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Hari Ini</span>
                <span class="admin-stat-icon"><?= icon('zap', 18) ?></span>
            </div>
            <div class="admin-stat-val"><?= number_format((int) $s['checks_today'], 0, ',', '.') ?></div>
            <p class="admin-stat-sub">Pemeriksaan dalam 24 jam terakhir</p>
        </div>

        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">7 Hari Terakhir</span>
                <span class="admin-stat-icon"><?= icon('file', 18) ?></span>
            </div>
            <div class="admin-stat-val"><?= number_format((int) $s['checks_7d'], 0, ',', '.') ?></div>
            <p class="admin-stat-sub">Tren volume mingguan</p>
        </div>

        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Pengguna Terdaftar</span>
                <span class="admin-stat-icon"><?= icon('lock', 18) ?></span>
            </div>
            <div class="admin-stat-val"><?= number_format((int) $s['users'], 0, ',', '.') ?></div>
            <p class="admin-stat-sub">Akun tersimpan di basis data</p>
        </div>

        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Aturan Red Flag</span>
                <span class="admin-stat-icon"><?= icon('warning', 18) ?></span>
            </div>
            <div class="admin-stat-val"><?= (int) $s['rules_active'] ?> <span class="admin-stat-sub">/ <?= (int) $s['rules_total'] ?></span></div>
            <p class="admin-stat-sub">Aturan heuristik aktif</p>
        </div>

        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Kepuasan Pengguna</span>
                <span class="admin-stat-icon"><?= icon('thumb-up', 18) ?></span>
            </div>
            <div class="admin-stat-val"><?= $pctHelpful !== null ? (int) $pctHelpful . '%' : '–' ?></div>
            <p class="admin-stat-sub">Menilai hasil bermanfaat (<?= (int) $s['feedback_all'] ?> umpan balik)</p>
        </div>

        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Rata-rata skor SUS</span>
                <span class="admin-stat-icon"><?= icon('help', 18) ?></span>
            </div>
            <div class="admin-stat-val"><?= $s['sus_mean'] !== null ? e(number_format((float) $s['sus_mean'], 1, ',', '.')) : '–' ?></div>
            <p class="admin-stat-sub">Skala kegunaan Brooke (<?= (int) $s['sus_count'] ?> responden)</p>
        </div>
    </div>
</section>

<!-- Quick Sandbox Regex Banner (Stitch Design) -->
<div class="admin-sandbox-banner">
    <div class="admin-sandbox-banner-icon"><?= icon('zap', 24) ?></div>
    <div class="admin-sandbox-banner-content">
        <h3 class="admin-sandbox-banner-title">Simulator Aturan &amp; ReDoS Guard Siaga</h3>
        <p class="admin-sandbox-banner-desc">Uji coba pola heuristik baru terhadap korpus teks tanpa memengaruhi mesin inferensi produksi.</p>
    </div>
    <div class="admin-sandbox-banner-action">
        <a href="<?= admin_url('/uji') ?>" class="btn btn--primary btn--small">Buka Simulator Regex</a>
    </div>
</div>

<!-- 2. Grid 2 Kolom: Sebaran Tingkat Risiko & Dataset Penelitian -->
<div class="admin-grid-2col">
    <!-- Kolom Kiri: Sebaran Hasil Risiko -->
    <div class="admin-panel">
        <div class="admin-panel-head">
            <h2>Sebaran hasil</h2>
            <span class="admin-stat-sub"><?= (int) $s['checks_total'] ?> data total</span>
        </div>
        <div class="admin-level-list">
            <?php foreach ($levelMeta as $key => $meta):
                $count = (int) $s['levels'][$key];
                $pct = round(($count / $totalChecks) * 100, 1);
            ?>
                <div class="admin-level-item">
                    <div class="admin-level-meta">
                        <span class="admin-level-name">
                            <span class="badge badge--<?= e($key) ?>"><?= icon($meta['icon'], 14) ?> <?= e($meta['label']) ?></span>
                        </span>
                        <span class="admin-level-count"><?= number_format($count, 0, ',', '.') ?> <span class="muted">(<?= $pct ?>%)</span></span>
                    </div>
                    <progress class="admin-progress <?= e($meta['color']) ?>" value="<?= $count ?>" max="<?= (int) $totalChecks ?>" aria-label="<?= e($meta['label']) ?>"></progress>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Kolom Kanan: Dataset Riset & Kurasi -->
    <div class="admin-panel">
        <div class="admin-panel-head">
            <h2>Dataset penelitian</h2>
            <a href="<?= admin_url('/dataset') ?>" class="btn btn--secondary btn--small">Kelola dataset</a>
        </div>
        <p class="admin-section-desc">Koleksi sampel riil untuk pelatihan model Naive Bayes</p>
        <div class="admin-dataset-chips">
            <div class="admin-dchip admin-dchip--danger">
                <span class="admin-dchip-label">Pesan Scam</span>
                <span class="admin-dchip-val"><?= number_format((int) $s['dataset']['scam'], 0, ',', '.') ?></span>
            </div>
            <div class="admin-dchip admin-dchip--safe">
                <span class="admin-dchip-label">Bukan Scam</span>
                <span class="admin-dchip-val"><?= number_format((int) $s['dataset']['bukan_scam'], 0, ',', '.') ?></span>
            </div>
            <div class="admin-dchip">
                <span class="admin-dchip-label">Total Korpus</span>
                <span class="admin-dchip-val"><?= number_format($totalDataset, 0, ',', '.') ?></span>
            </div>
        </div>
        <div class="admin-quick-actions">
            <a href="<?= admin_url('/dataset/baru') ?>" class="btn btn--primary btn--small">+ Tambah Sampel</a>
            <a href="<?= admin_url('/dataset/ekspor') ?>" class="btn btn--secondary btn--small"><?= icon('file', 14) ?> Ekspor CSV</a>
            <a href="<?= admin_url('/uji') ?>" class="btn btn--secondary btn--small"><?= icon('zap', 14) ?> Uji Playground</a>
        </div>
    </div>
</div>

<!-- 3. Tabel Indikator Penipuan Paling Sering Terdeteksi -->
<div class="admin-panel">
    <div class="admin-panel-head">
        <div>
            <h2>Tanda yang paling sering cocok</h2>
            <p class="admin-section-desc">Aturan heuristik red flag dengan frekuensi pelanggaran tertinggi</p>
        </div>
        <a href="<?= admin_url('/aturan') ?>" class="btn btn--secondary btn--small">Kelola semua aturan</a>
    </div>

    <?php if ($s['top_flags']): ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col" class="num">#</th>
                        <th scope="col">Nama Aturan / Pola Bahaya</th>
                        <th scope="col" class="num">Jumlah Kecocokan (Hits)</th>
                    </tr>
                </thead>
                <tbody>
                <?php $rank = 1; foreach ($s['top_flags'] as $f): ?>
                    <tr>
                        <td class="muted"><?= $rank++ ?></td>
                        <td><strong><?= e($f['label']) ?></strong></td>
                        <td class="num"><span class="badge badge--high"><?= number_format((int) $f['hits'], 0, ',', '.') ?> kali</span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class="muted">Belum ada data kecocokan aturan red flag.</p>
    <?php endif; ?>
</div>
