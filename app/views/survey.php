<?php
/**
 * @var array<string, mixed> $values
 * @var array<int, string> $errors
 * @var float|null $doneScore
 */
use App\Models\SusResponse;

$answers = $values['answers'] ?? [];
?>
<section aria-labelledby="page-title">
    <h1 id="page-title">Kuesioner Kemudahan Penggunaan</h1>
    <p class="lead">Bantu kami menilai seberapa mudah <strong>Scam Gak?</strong> digunakan oleh berbagai kalangan. Pengisian hanya memakan waktu sekitar 2 menit dan bersifat anonim.</p>

    <?php if ($doneScore !== null): ?>
        <div class="result result--low" role="status" aria-labelledby="thanks-title">
            <div class="result-head">
                <span class="result-icon"><?= icon('check', 36) ?></span>
                <div>
                    <p class="result-kicker">Kuesioner terkirim</p>
                    <h2 id="thanks-title">Terima kasih atas partisipasimu!</h2>
                </div>
            </div>
            <p class="lead">Skor System Usability Scale (SUS) dari jawabanmu: <strong><?= e(number_format((float) $doneScore, 1, ',', '.')) ?></strong> dari 100.</p>
            <p class="muted">Data anonim ini sangat membantu penelitian kami untuk membuat alat cek penipuan yang ramah bagi semua kalangan.</p>
            <div class="actions">
                <a class="btn btn--primary" href="/">Kembali ke beranda</a>
            </div>
        </div>
    <?php else: ?>
        <?php if ($errors): ?>
            <div class="alert alert--error" role="alert">
                <p><strong>Mohon periksa kembali isian berikut:</strong></p>
                <ul class="error-list">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="/survei" class="stack stack--wide" novalidate>
            <?= csrf_field() ?>

            <div>
                <label for="user_group">Kelompok pengguna yang paling menggambarkan dirimu <span aria-hidden="true">*</span></label>
                <select id="user_group" name="user_group" required>
                    <option value="">— Pilih kelompok pengguna —</option>
                    <?php foreach (SusResponse::GROUPS as $key => $label): ?>
                        <option value="<?= e($key) ?>"<?= ($values['user_group'] ?? '') === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="age_range">Rentang usia (opsional)</label>
                <select id="age_range" name="age_range">
                    <option value="">— Pilih rentang usia —</option>
                    <?php foreach (SusResponse::AGE_RANGES as $age): ?>
                        <option value="<?= e($age) ?>"<?= ($values['age_range'] ?? '') === $age ? ' selected' : '' ?>><?= e($age) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <p class="muted">Pilih angka <strong>1 (Sangat tidak setuju)</strong> sampai <strong>5 (Sangat setuju)</strong> sesuai pengalamanmu setelah mencoba Scam Gak?.</p>

            <?php foreach (SusResponse::QUESTIONS as $num => $questionText): ?>
                <?php $selectedVal = (int) ($answers[$num] ?? 0); ?>
                <fieldset class="sus-item">
                    <legend class="sus-legend"><span class="sus-num"><?= (int) $num ?>.</span> <?= e($questionText) ?></legend>
                    <div class="sus-scale">
                        <?php foreach (SusResponse::SCALE_LABELS as $scoreVal => $scoreLabel): ?>
                            <label class="sus-option">
                                <input
                                    type="radio"
                                    name="q<?= (int) $num ?>"
                                    value="<?= (int) $scoreVal ?>"
                                    <?= $selectedVal === $scoreVal ? 'checked' : '' ?>
                                    required
                                >
                                <span class="sus-val"><?= (int) $scoreVal ?></span>
                                <span class="sus-label"><?= e($scoreLabel) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
            <?php endforeach; ?>

            <label class="checkbox">
                <input type="checkbox" name="consent" value="1"<?= !empty($values['consent']) ? ' checked' : '' ?> required>
                <span>Saya berpartisipasi secara sukarela dan menyetujui jawaban anonim ini digunakan untuk keperluan penelitian akademik (tanpa nama, email, atau data pribadi).</span>
            </label>

            <div class="actions">
                <button type="submit" class="btn btn--primary">Kirim Jawaban Kuesioner</button>
                <a class="btn btn--secondary" href="/">Kembali ke beranda</a>
            </div>
        </form>
    <?php endif; ?>
</section>
