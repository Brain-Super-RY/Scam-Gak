<?php /** @var string $text @var string $pattern @var ?array $result @var ?array $patternInfo */ ?>
<div class="admin-header">
    <div>
        <h1>Uji aturan</h1>
        <p class="admin-header-subtitle">
            Playground interaktif untuk menguji teks pesan terhadap aturan heuristik aktif atau mencoba regex baru sebelum disimpan ke basis data.
        </p>
    </div>
    <span class="admin-badge-live">ReDoS Protected | 50ms Limit</span>
</div>

<div class="admin-playground-grid">
    <!-- Panel Kiri: Form Input -->
    <div class="admin-panel">
        <div class="admin-panel-head">
            <h2>Parameter Pengujian</h2>
        </div>
        <p class="admin-form-hint">Tempel teks pesan yang ingin dianalisis. Hasil pengujian bersifat sementara di memori dan tidak disimpan ke basis data.</p>

        <form method="post" action="<?= e(admin_url('/uji')) ?>" class="stack">
            <?= csrf_field() ?>
            <div>
                <label for="text">Teks uji</label>
                <textarea id="text" name="text" rows="6" required placeholder="Ketik atau tempelkan teks pesan di sini untuk diuji..."><?= e($text) ?></textarea>
            </div>
            <div>
                <label for="pattern">Pola kandidat (opsional)</label>
                <input type="text" id="pattern" name="pattern" value="<?= e($pattern) ?>" maxlength="500" class="mono" placeholder="misal: ~\b(kurir|paket)\b~ui">
                <p class="admin-form-hint">Coba ekspresi reguler baru secara langsung terhadap teks masukan di atas.</p>
            </div>
            <button type="submit" class="btn btn--primary">Uji aturan sekarang</button>
        </form>
    </div>

    <!-- Panel Kanan: Hasil Evaluasi -->
    <div class="admin-result-card">
        <div class="admin-result-header">
            <h2>Hasil: <?= $result !== null ? level_badge($result['level']) : '<span class="badge badge--low">Siap Uji</span>' ?></h2>
        </div>

        <?php if ($result !== null): ?>
            <div class="admin-stat-card">
                <div class="admin-stat-top">
                    <span class="admin-stat-label">Total Skor Heuristik</span>
                    <span class="admin-stat-icon"><?= icon('shield', 20) ?></span>
                </div>
                <div class="admin-stat-val"><?= (int) $result['score'] ?></div>
                <p class="admin-stat-sub">Tingkat risiko: <strong><?= e($result['level']) ?></strong></p>
            </div>

            <?php if ($result['flags']): ?>
                <h3 class="mt-4">Aturan yang Cocok (<?= count($result['flags']) ?>)</h3>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th scope="col">Aturan</th>
                                <th scope="col" class="num">Bobot</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($result['flags'] as $f): ?>
                            <tr>
                                <td>
                                    <strong><?= e($f['label']) ?></strong><br>
                                    <span class="muted mono"><?= e($f['code']) ?></span>
                                </td>
                                <td class="num font-bold"><?= (int) $f['weight'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert--ok mt-4" role="status">
                    <p>Tidak ada aturan aktif yang cocok. Teks ini tidak memicu indikator red flag heuristik saat ini.</p>
                </div>
            <?php endif; ?>

            <?php if ($patternInfo !== null): ?>
                <h3 class="mt-4">Evaluasi Pola Kandidat</h3>
                <?php if ($patternInfo['error']): ?>
                    <div class="alert alert--error" role="alert">
                        <strong>Galat Regex:</strong> <?= e($patternInfo['error']) ?>
                    </div>
                <?php elseif ($patternInfo['matched']): ?>
                    <div class="alert alert--ok" role="status">
                        <strong>Kecocokan Ditemukan:</strong> Pola kandidat cocok dengan teks uji di atas.
                    </div>
                <?php else: ?>
                    <div class="alert alert--info" role="status">
                        <strong>Pola Valid:</strong> Sintaks regex benar, namun tidak ditemukan kecocokan pada teks uji.
                    </div>
                <?php endif; ?>
            <?php endif; ?>

        <?php else: ?>
            <p class="muted">Masukkan teks pada formulir di sebelah kiri dan klik tombol <strong>Uji aturan sekarang</strong> untuk melihat analisis heuristik secara langsung.</p>
        <?php endif; ?>
    </div>
</div>
