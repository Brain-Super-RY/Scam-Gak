<?php
/**
 * @var array<string, mixed> $summary
 * @var array<int, array<string, mixed>> $items
 * @var string $group
 * @var int $total
 * @var int $page
 * @var int $pages
 */
use App\Models\SusResponse;

$fmt = static fn (?float $v): string => $v !== null ? number_format($v, 2, ',', '.') : '–';
$meanScore = (float) ($summary['mean'] ?? 0);
$grade = $meanScore >= 80.3 ? 'Grade A (Excellent)' : ($meanScore >= 68.0 ? 'Grade B (Good)' : ($meanScore >= 51.0 ? 'Grade C (OK)' : 'Grade F (Poor)'));
?>
<div class="admin-header">
    <div>
        <h1>Kuesioner SUS</h1>
        <p class="admin-header-subtitle">Evaluasi empiris kegunaan sistem menggunakan instrumen baku System Usability Scale (SUS 10 butir).</p>
    </div>
    <div class="actions">
        <a class="btn btn--secondary btn--small" href="/survei" target="_blank" rel="noopener">
            <?= icon('link', 16) ?> Lihat form publik
        </a>
        <a class="btn btn--primary btn--small" href="<?= e(admin_url('/survei/ekspor')) ?>">
            <?= icon('download', 16) ?> Ekspor CSV
        </a>
    </div>
</div>

<!-- Grid Metrik Statistik SUS -->
<div class="admin-stat-grid mb-6">
    <div class="admin-stat-card">
        <div class="admin-stat-top">
            <span class="admin-stat-label">Total Responden</span>
            <span class="admin-stat-icon"><?= icon('users', 20) ?></span>
        </div>
        <div class="admin-stat-val"><?= (int) $summary['n'] ?></div>
        <p class="admin-stat-sub">Target validasi riset: min. 30 responden</p>
    </div>

    <div class="admin-stat-card">
        <div class="admin-stat-top">
            <span class="admin-stat-label">Rata-rata Skor SUS</span>
            <span class="admin-stat-icon"><?= icon('star', 20) ?></span>
        </div>
        <div class="admin-stat-val"><?= e($fmt($summary['mean'])) ?></div>
        <p class="admin-stat-sub"><?= e($grade) ?> · Acuan pasar ≥ 68,00</p>
    </div>

    <div class="admin-stat-card">
        <div class="admin-stat-top">
            <span class="admin-stat-label">Simpangan Baku (SD)</span>
            <span class="admin-stat-icon"><?= icon('layers', 20) ?></span>
        </div>
        <div class="admin-stat-val"><?= e($fmt($summary['sd'])) ?></div>
        <p class="admin-stat-sub">Tingkat variansi jawaban antar responden</p>
    </div>

    <div class="admin-stat-card">
        <div class="admin-stat-top">
            <span class="admin-stat-label">Rentang Skor</span>
            <span class="admin-stat-icon"><?= icon('check', 20) ?></span>
        </div>
        <div class="admin-stat-val"><?= e($fmt($summary['min'])) ?> – <?= e($fmt($summary['max'])) ?></div>
        <p class="admin-stat-sub">Batas bawah (Min) hingga batas atas (Maks)</p>
    </div>
</div>

<!-- Panel 1: Ringkasan per kelompok pengguna -->
<div class="admin-panel mb-6">
    <div class="admin-panel-head">
        <h2>Ringkasan per kelompok pengguna (Rumusan Masalah 2)</h2>
    </div>
    <div class="table-wrap">
        <table class="table">
            <caption class="visually-hidden">Ringkasan skor SUS per kelompok pengguna</caption>
            <thead>
                <tr>
                    <th scope="col">Kelompok pengguna</th>
                    <th scope="col" class="num">Responden (n)</th>
                    <th scope="col" class="num">Rata-rata SUS</th>
                    <th scope="col" class="num">Min</th>
                    <th scope="col" class="num">Maks</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($summary['by_group'] as $gKey => $gData): ?>
                <tr>
                    <td><strong><?= e((string) $gData['label']) ?></strong></td>
                    <td class="num font-bold"><?= (int) $gData['n'] ?></td>
                    <td class="num">
                        <span class="badge badge--low font-bold"><?= e($fmt($gData['mean'])) ?></span>
                    </td>
                    <td class="num font-mono"><?= e($fmt($gData['min'])) ?></td>
                    <td class="num font-mono"><?= e($fmt($gData['max'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Panel 2: Log Respons Individu -->
<div class="admin-panel">
    <div class="admin-panel-head">
        <h2>Daftar respons</h2>
    </div>

    <ul class="filters" aria-label="Filter kelompok pengguna">
        <li><a href="<?= e(admin_url('/survei')) ?>"<?= $group === '' ? ' aria-current="page"' : '' ?>>Semua (<?= (int) $summary['n'] ?>)</a></li>
        <?php foreach (SusResponse::GROUPS as $gKey => $gLabel): ?>
            <li>
                <a href="<?= e(admin_url('/survei') . '?kelompok=' . urlencode($gKey)) ?>"<?= $group === $gKey ? ' aria-current="page"' : '' ?>>
                    <?= e($gLabel) ?> (<?= (int) ($summary['by_group'][$gKey]['n'] ?? 0) ?>)
                </a>
            </li>
        <?php endforeach; ?>
    </ul>

    <?php if (!$items): ?>
        <div class="admin-empty-state">
            <span class="admin-empty-icon"><?= icon('help', 24) ?></span>
            <p><strong>Belum ada respons kuesioner</strong></p>
            <p class="muted">Belum ada respons kuesioner SUS yang tercatat pada kelompok ini.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <caption class="visually-hidden">Daftar respons kuesioner SUS</caption>
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Waktu</th>
                        <th scope="col">Kelompok</th>
                        <th scope="col">Usia</th>
                        <th scope="col">Q1–Q10</th>
                        <th scope="col" class="num">Skor SUS</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $r): ?>
                    <?php
                    $qList = [];
                    for ($i = 1; $i <= 10; $i++) {
                        $qList[] = (int) $r['q' . $i];
                    }
                    $score = (float) $r['sus_score'];
                    $badgeClass = $score >= 68.0 ? 'badge--low' : ($score >= 50.0 ? 'badge--medium' : 'badge--high');
                    ?>
                    <tr>
                        <td class="num font-bold">#<?= (int) $r['id'] ?></td>
                        <td><?= e((string) $r['created_at']) ?></td>
                        <td><?= e(SusResponse::GROUPS[$r['user_group']] ?? (string) $r['user_group']) ?></td>
                        <td><?= e((string) ($r['age_range'] ?: '–')) ?></td>
                        <td class="mono font-bold"><?= e(implode(', ', $qList)) ?></td>
                        <td class="num"><span class="badge <?= e($badgeClass) ?>"><?= e(number_format($score, 1, ',', '.')) ?></span></td>
                        <td class="actions-cell">
                            <details class="confirm">
                                <summary>Hapus</summary>
                                <form method="post" action="<?= e(admin_url('/survei/' . (int) $r['id'] . '/hapus')) ?>">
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
        <?= pagination($page, $pages, admin_url('/survei'), ['kelompok' => $group]) ?>
    <?php endif; ?>
</div>
