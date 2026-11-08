<?php /** @var ?int $id @var array $v @var array $errors */
$action = $id === null ? admin_url('/dataset/simpan') : admin_url('/dataset/' . (int) $id . '/simpan');
$isNew = $id === null;
?>
<a href="<?= admin_url('/dataset') ?>" class="admin-back-link">
    <?= icon('chevron-left', 16) ?> Kembali ke dataset
</a>

<div class="admin-header">
    <div>
        <h1><?= $isNew ? 'Tambah sampel' : 'Ubah sampel' ?></h1>
        <p class="admin-header-subtitle">
            <?= $isNew ? 'Tambahkan sampel pesan baru ke korpus latih dan validasi model Naive Bayes.' : 'Perbarui data sampel korpus #' . (int) $id . '.' ?>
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
        <p><strong>Privasi & Masking PII Otomatis:</strong> Data teks yang disimpan ke dataset akan disaring. Nomor telepon, nomor rekening, dan alamat email pribadi otomatis disamarkan (PII masking) untuk mematuhi UU Pelindungan Data Pribadi.</p>
    </div>

    <form method="post" action="<?= e($action) ?>" class="stack">
        <?= csrf_field() ?>

        <div class="admin-form-full">
            <label for="text">Teks pesan</label>
            <textarea id="text" name="text" rows="6" required maxlength="2000" aria-describedby="text-hint" placeholder="Tempelkan isi teks pesan SMS / WhatsApp yang akan dianalisis..."><?= e($v['text']) ?></textarea>
            <p id="text-hint" class="admin-form-hint">Hapus nama orang dan alamat spesifik. Nomor kontak dan rekening akan disamarkan otomatis.</p>
        </div>

        <div class="admin-form-grid-3">
            <div>
                <label for="label">Label Klasifikasi</label>
                <select id="label" name="label" required>
                    <?php foreach (\App\Models\DatasetSample::LABELS as $key => $name): ?>
                        <option value="<?= e($key) ?>"<?= $v['label'] === $key ? ' selected' : '' ?>><?= e($name) ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="admin-form-hint">Label kebenaran dasar (Ground Truth).</p>
            </div>

            <div>
                <label for="category">Kategori (opsional)</label>
                <input type="text" id="category" name="category" value="<?= e($v['category']) ?>" maxlength="50" class="mono" placeholder="misal: kurir_apk, pinjol">
                <p class="admin-form-hint">Subkategori tipe penipuan.</p>
            </div>

            <div>
                <label for="source">Sumber Sampel</label>
                <input type="text" id="source" name="source" value="<?= e($v['source']) ?>" maxlength="120" placeholder="misal: WhatsApp Laporan Warga">
                <p class="admin-form-hint">Asal mula perolehan data.</p>
            </div>
        </div>

        <div>
            <label for="annotator">Nama Anotator</label>
            <input type="text" id="annotator" name="annotator" value="<?= e($v['annotator']) ?>" maxlength="60" placeholder="misal: Anotator 1 (Pakar Forensik)">
            <p class="admin-form-hint">Penanggung jawab anotasi data untuk audit kesepakatan Cohen's Kappa.</p>
        </div>

        <div class="admin-form-actions">
            <button type="submit" class="btn btn--primary">Simpan</button>
            <a class="btn btn--secondary" href="<?= admin_url('/dataset') ?>">Batal</a>
        </div>
    </form>
</div>
