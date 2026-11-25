<?php /** @var bool $dbEnabled */ ?>
<section aria-labelledby="page-title">
    <p class="result-kicker">Transparansi &amp; Metodologi Riset</p>
    <h1 id="page-title">Tentang Scam Gak?</h1>
    <p class="lead">Layanan edukasi dan deteksi dini gratis untuk membantu masyarakat mengenali tanda penipuan (<em>scam</em> dan <em>phishing</em>) di WhatsApp, SMS, dan media sosial. Privasi terjaga tanpa perlu registrasi.</p>

    <div class="quick-steps">
        <div class="quick-step">
            <span class="step-num"><?= icon('shield', 16) ?></span>
            <div>
                <strong>Tujuan</strong>
                <span>Bagian dari proyek penelitian akademik interaksi manusia-komputer (IMK) untuk melindungi masyarakat luas dari kejahatan siber.</span>
            </div>
        </div>
        <div class="quick-step">
            <span class="step-num"><?= icon('zap', 16) ?></span>
            <div>
                <strong>Cara kerja</strong>
                <span>Mencocokkan pesan dengan pola penipuan yang umum melalui 20 aturan red flag heuristik dan Naive Bayes secara instan.</span>
            </div>
        </div>
        <div class="quick-step">
            <span class="step-num"><?= icon('lock', 16) ?></span>
            <div>
                <strong>Privasi</strong>
                <span><?= $dbEnabled ? 'Data sensitif (nomor HP, NIK, rekening bank) otomatis disensor dan disamarkan di memori sebelum diproses.' : 'Pesan tidak disimpan ke basis data.' ?></span>
            </div>
        </div>
    </div>

    <!-- Diagram Alur Kerja Deteksi Cerdas -->
    <div class="block">
        <h2>Bagaimana Scam Gak? Bekerja</h2>
        <p class="muted">Sistem memadukan analisis heuristik berbasis aturan baku dan kecerdasan probabilistik untuk memberikan hasil dalam hitungan milidetik:</p>
        <div class="quick-steps">
            <div class="quick-step">
                <span class="step-num">1</span>
                <div>
                    <strong>Normalisasi Teks</strong>
                    <span>Pembersihan karakter kontrol, penanganan homoglyph, dan pemisahan tautan mencurigakan.</span>
                </div>
            </div>
            <div class="quick-step">
                <span class="step-num">2</span>
                <div>
                    <strong>Sensor Privasi (PII)</strong>
                    <span>Penyamaran nomor kontak dan rekening bank secara idempoten sebelum masuk tahap analisis.</span>
                </div>
            </div>
            <div class="quick-step">
                <span class="step-num">3</span>
                <div>
                    <strong>Scoring Hibrida</strong>
                    <span>Pencocokan 20 aturan red flag heuristik regex aman + pemeringkatan probabilitas Naive Bayes.</span>
                </div>
            </div>
            <div class="quick-step">
                <span class="step-num">4</span>
                <div>
                    <strong>Panduan Tindakan</strong>
                    <span>Penyajian tingkat risiko, verifikasi tautan resmi, dan 3 langkah darurat korban jika terdapat file .APK.</span>
                </div>
            </div>
        </div>
    </div>

    <div class="card block">
        <h2>Komitmen Integritas &amp; Batasan Layanan</h2>
        <ul>
            <li><strong>Bukan vonis mutlak:</strong> Hasil analisis merupakan estimasi risiko ilmiah berbasis indikator pesan, selalu lakukan konfirmasi ganda ke institusi resmi.</li>
            <li><strong>Keamanan tautan:</strong> Sistem kami tidak pernah membuka atau mengeksekusi tautan secara langsung di peramban server untuk menjaga keamanan infrastruktur.</li>
            <li><strong>Kontribusi riset:</strong> Dukung evaluasi kegunaan sistem dengan <a href="/survei">mengisi kuesioner SUS (2&nbsp;menit)</a>.</li>
        </ul>
    </div>
</section>
