<?php /** @var array $check @var array $flags @var array $level */ ?>
<section class="result result--<?= e($check['level']) ?>" aria-labelledby="page-title">
    <div class="result-head">
        <span class="result-icon"><?= icon($level['icon'], 36) ?></span>
        <div>
            <p class="result-kicker">Pemeriksaan <?= e(fmt_date($check['created_at'])) ?></p>
            <h1 id="page-title"><?= e($level['label']) ?></h1>
        </div>
    </div>
    <p class="lead"><?= e($level['summary']) ?></p>
    <p class="muted">Skor perkiraan: <?= (int) $check['score'] ?> dari 100</p>
</section>

<section class="block" aria-labelledby="reasons-title">
    <h2 id="reasons-title">Tanda yang cocok</h2>
    <?php if ($flags): ?>
        <ul class="reasons">
            <?php foreach ($flags as $flag): ?>
                <li><strong><?= e($flag['label']) ?></strong><span><?= e($flag['reason']) ?></span></li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p>Tidak ada tanda scam yang dikenali saat itu.</p>
    <?php endif; ?>
</section>

<?php if ($check['input_masked'] !== null): ?>
    <section class="block" aria-labelledby="msg-title">
        <h2 id="msg-title">Pesan (sudah disamarkan)</h2>
        <p class="mono"><?= nl2br(e((string) $check['input_masked'])) ?></p>
    </section>
<?php endif; ?>

<div class="actions mt-5">
    <a class="btn btn--primary" href="/akun"><?= icon('arrow-left', 16) ?> Kembali ke riwayat</a>
    <form method="post" action="/akun/riwayat/<?= (int) $check['id'] ?>/hapus" class="inline-form">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn--danger"><?= icon('trash', 14) ?> Hapus pemeriksaan ini</button>
    </form>
</div>
