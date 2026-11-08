<?php
/**
 * @var array $user
 * @var int $total
 * @var array $levels
 * @var array $items
 * @var int $page
 * @var int $pages
 */
$userInitial = strtoupper(substr((string) ($user['username'] ?? 'U'), 0, 1));
?>
<section aria-labelledby="page-title">
    <div class="field-header mb-5">
        <div>
            <span class="badge badge--low font-bold"><?= icon('shield', 14) ?> Akun Terverifikasi</span>
            <h1 id="page-title" class="mt-2 mb-1">Halo, <?= e((string) $user['username']) ?></h1>
            <p class="lead mb-0">Ini riwayat pemeriksaan yang kamu lakukan saat masuk. Privasi tetap diutamakan.</p>
        </div>
        <div class="actions">
            <a class="btn btn--primary" href="/"><?= icon('check', 16) ?> Periksa pesan baru</a>
            <a class="btn btn--secondary" href="/akun/pengaturan"><?= icon('user', 16) ?> Pengaturan akun</a>
        </div>
    </div>

    <!-- Metrik Pemeriksaan Akun -->
    <div class="cards mb-6">
        <div class="card">
            <span class="big"><?= (int) $total ?></span>
            <span class="small">Total pemeriksaan</span>
        </div>
        <div class="card">
            <span class="big"><?= (int) $levels['low'] ?></span>
            <span class="small">Belum ditemukan tanda scam</span>
        </div>
        <div class="card">
            <span class="big"><?= (int) $levels['medium'] ?></span>
            <span class="small">Waspada</span>
        </div>
        <div class="card">
            <span class="big"><?= (int) $levels['high'] ?></span>
            <span class="small">Kemungkinan scam</span>
        </div>
    </div>

    <div class="field-header mb-3">
        <div>
            <h2>Riwayat Pemeriksaan</h2>
            <p class="muted">Daftar pesan atau nomor yang pernah kamu periksa dalam keadaan masuk.</p>
        </div>
    </div>

    <?php if (!$items): ?>
        <div class="card text-center mb-5">
            <p><strong>Belum ada riwayat pemeriksaan</strong></p>
            <p class="muted">Pemeriksaan yang kamu lakukan setelah masuk akan otomatis muncul di sini untuk memudahkan pemantauan.</p>
            <div class="actions mt-3">
                <a class="btn btn--primary" href="/">Coba periksa pesan pertama</a>
            </div>
        </div>
    <?php else: ?>
        <div class="table-wrap mb-4">
            <table class="table">
                <caption class="visually-hidden">Riwayat pemeriksaan</caption>
                <thead>
                    <tr>
                        <th scope="col">Waktu</th>
                        <th scope="col">Hasil</th>
                        <th scope="col" class="num">Skor</th>
                        <th scope="col">Pesan</th>
                        <th scope="col" class="num">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $row): ?>
                    <tr>
                        <td><small class="muted"><?= e(fmt_date($row['created_at'])) ?></small></td>
                        <td><?= level_badge($row['level']) ?></td>
                        <td class="num font-bold"><?= (int) $row['score'] ?></td>
                        <td>
                            <?php if ($row['input_masked'] !== null): ?>
                                <span class="mono"><?= excerpt($row['input_masked'], 60) ?></span>
                            <?php else: ?>
                                <span class="muted">– tidak disimpan –</span>
                            <?php endif; ?>
                        </td>
                        <td class="actions-cell num">
                            <a href="/akun/riwayat/<?= (int) $row['id'] ?>" class="btn btn--secondary btn--small">Detail</a>
                            <form method="post" action="/akun/riwayat/<?= (int) $row['id'] ?>/hapus" class="inline-form">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn--danger btn--small">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= pagination($page, $pages, '/akun') ?>

        <details class="danger mt-5">
            <summary>Hapus seluruh riwayat</summary>
            <p>Seluruh riwayat pemeriksaanmu akan dihapus permanen dan tidak bisa dikembalikan.</p>
            <form method="post" action="/akun/riwayat/hapus-semua">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--danger">Ya, hapus semua riwayat</button>
            </form>
        </details>
    <?php endif; ?>

    <p class="muted mt-4">Yang tersimpan hanya skor, tingkat hasil, dan tanda yang cocok. Teks pesan tidak disimpan kecuali kamu mencentang persetujuan saat memeriksa.</p>
</section>
