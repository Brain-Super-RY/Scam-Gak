<?php /** @var ?int $id @var array $v @var array $errors */
$action = $id === null ? admin_url('/aturan/simpan') : admin_url('/aturan/' . (int) $id . '/simpan');
$isNew = $id === null;
?>
<a href="<?= admin_url('/aturan') ?>" class="admin-back-link">
    <?= icon('chevron-left', 16) ?> Kembali ke daftar aturan
</a>

<div class="admin-header">
    <div>
        <h1><?= $isNew ? 'Tambah aturan' : 'Ubah aturan' ?></h1>
        <p class="admin-header-subtitle">
            <?= $isNew ? 'Definisikan pola ekspresi reguler (PCRE) baru untuk mendeteksi indikasi scam.' : 'Perbarui konfigurasi dan bobot skor aturan heuristik #' . (int) $id . '.' ?>
        </p>
    </div>
</div>

<?php if ($errors): ?>
    <div class="alert alert--error" role="alert">
        <ul class="error-list"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<div class="admin-panel">
    <div class="admin-tip-card">
        <p><strong>Panduan Regex & ReDoS Guard:</strong> Pola regex diuji secara otomatis terhadap batas eksekusi 50ms untuk mencegah serangan <em>catastrophic backtracking</em>. Selalu gunakan penanda batas kata <code>\b</code> dan kelompok atomik atau modifier <code>u</code>.</p>
    </div>

    <form method="post" action="<?= e($action) ?>" class="stack">
        <?= csrf_field() ?>

        <div class="admin-form-grid">
            <div>
                <label for="code">Kode</label>
                <input type="text" id="code" name="code" value="<?= e($v['code']) ?>" required maxlength="50" class="mono" aria-describedby="code-hint" placeholder="misal: otp_pin_urgensi">
                <p id="code-hint" class="admin-form-hint">Format huruf kecil, angka, garis bawah (<span class="mono">a-z0-9_</span>).</p>
            </div>
            <div>
                <label for="category">Kategori</label>
                <input type="text" id="category" name="category" value="<?= e($v['category']) ?>" required maxlength="50" class="mono" placeholder="misal: credentials / urgent">
                <p class="admin-form-hint">Kategori pengelompokan taksonomi scam.</p>
            </div>

            <div class="admin-form-full">
                <label for="label">Judul singkat (tampil ke pengguna)</label>
                <input type="text" id="label" name="label" value="<?= e($v['label']) ?>" required maxlength="120" placeholder="misal: Meminta Kode OTP / PIN Rahasia">
                <p class="admin-form-hint">Ditampilkan pada ringkasan red flag di hasil pemeriksaan publik.</p>
            </div>

            <div class="admin-form-full">
                <label for="reason">Penjelasan untuk pengguna</label>
                <textarea id="reason" name="reason" rows="3" required maxlength="500" aria-describedby="reason-hint" placeholder="Jelaskan alasan bahaya pesan ini dengan nada netral dan edukatif..."><?= e($v['reason']) ?></textarea>
                <p id="reason-hint" class="admin-form-hint">Gunakan bahasa awam yang jelas dan solutif. Hindari menyalahkan korban.</p>
            </div>

            <div class="admin-form-full">
                <label for="pattern">Pola regex (PCRE)</label>
                <input type="text" id="pattern" name="pattern" value="<?= e($v['pattern']) ?>" required maxlength="500" class="mono" aria-describedby="pattern-hint" placeholder="~\b(kode\s+otp|pin\s+atm)\b~ui">
                <p id="pattern-hint" class="admin-form-hint">Pola regex valid dengan pembatas (<span class="mono">~...~ui</span>). Teks masukan telah dinormalisasi huruf kecil.</p>
            </div>

            <div>
                <label for="weight">Bobot (1–100)</label>
                <input type="number" id="weight" name="weight" value="<?= e($v['weight']) ?>" required min="1" max="100" inputmode="numeric">
                <p class="admin-form-hint">Semakin tinggi bobot, semakin kuat indikasi scam (1-30: waspada, 31-70: curiga, 71+: bahaya tinggi).</p>
            </div>

            <div>
                <label class="form-label">Status Aturan</label>
                <label class="checkbox">
                    <input type="checkbox" name="is_active" value="1" <?= ($v['is_active'] ?? '1') === '1' ? 'checked' : '' ?>>
                    <span>Aturan aktif (langsung diterapkan pada mesin deteksi)</span>
                </label>
            </div>
        </div>

        <div class="admin-form-actions">
            <button type="submit" class="btn btn--primary">Simpan</button>
            <a class="btn btn--secondary" href="<?= admin_url('/aturan') ?>">Batal</a>
        </div>
    </form>
</div>
