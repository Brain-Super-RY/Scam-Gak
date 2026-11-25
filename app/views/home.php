<?php /** @var int $maxInput @var bool $dbEnabled @var string $oldMessage @var array $stats */ ?>
<section class="hero" aria-labelledby="page-title">
    <aside class="victim-callout" aria-labelledby="callout-title">
        <div class="victim-callout-inner">
            <div class="victim-callout-left">
                <div class="victim-callout-icon" aria-hidden="true">
                    <?= icon('alert-triangle', 20) ?>
                </div>
                <div class="victim-callout-text">
                    <h2 id="callout-title">Uang terlanjur ditransfer atau instal berkas APK?</h2>
                    <p class="victim-callout-desc">Segera ikuti langkah pengamanan rekening dan perangkat dalam 2 jam pertama.</p>
                </div>
            </div>
            <div class="victim-callout-actions">
                <a href="/asisten" class="btn btn--danger victim-callout-btn" aria-label="Buka Asisten Darurat Interaktif">
                    <span>Pusat Bantuan Darurat</span> <?= icon('arrow-right', 16) ?>
                </a>
            </div>
        </div>
    </aside>

    <div class="bento-grid">
        <div class="bento-main">
            <div class="hero-intro">
                <h1 id="page-title"><span class="visually-hidden">Ini scam gak? </span>Cek Pesan dan Transaksi Mencurigakan</h1>
                <p class="lead">Periksa indikasi penipuan pada pesan WhatsApp, SMS, tautan, nomor rekening, atau berkas APK secara instan.</p>
            </div>

            <div class="senior-scan-card" role="region" aria-label="Pemeriksaan Cepat Foto Tangkapan Layar">
                <div class="senior-scan-left">
                    <div class="senior-scan-icon" aria-hidden="true">
                        <?= icon('camera', 20) ?>
                    </div>
                    <div class="senior-scan-text">
                        <strong>Punya screenshot chat atau struk transfer?</strong>
                        <p class="senior-scan-desc">Unggah foto layar untuk dipindai otomatis tanpa mengetik ulang.</p>
                    </div>
                </div>
                <button type="button" class="btn btn--secondary senior-upload-btn" id="senior-upload-btn" aria-label="Unggah foto atau tangkapan layar untuk diperiksa otomatis">
                    <?= icon('camera', 16) ?> <span>Cek Foto / Screenshot</span>
                </button>
            </div>

            <div class="check-card">
                <form class="check-form" method="post" action="/periksa" enctype="multipart/form-data" data-check-form id="scanner-form">
                    <?= csrf_field() ?>
                    <div class="field-header">
                        <label for="message" class="field-label"><?= icon('message', 16) ?> Input Pesan atau Tautan</label>
                        <div class="field-tools">
                            <div class="privacy-badge" role="status" aria-live="polite">
                                <span class="pulse-dot-green" aria-hidden="true"></span>
                                <?= icon('lock', 12) ?>
                                <span>Diproses di memori</span>
                            </div>
                        </div>
                    </div>
                    <div class="console-textarea-wrap">
                        <div class="console-textarea-inner">
                            <textarea id="message" name="message" rows="5" maxlength="<?= (int) $maxInput ?>" required
                                      placeholder="Tempel naskah pesan SMS, chat WhatsApp, nomor rekening, tautan APK, atau URL mencurigakan di sini..."
                                      aria-describedby="message-help character-count"><?= e($oldMessage ?? '') ?></textarea>
                            <span class="visually-hidden" id="message-help">Masukkan pesan, tautan, nomor kontak, atau URL yang ingin diperiksa.</span>
                        </div>
                        <div class="console-textarea-footer">
                            <div class="console-status-text">
                                <span id="console-char-status" class="muted">0 karakter</span>
                                <span class="muted" aria-hidden="true">&middot;</span>
                                <span id="console-input-status" class="console-status-pill">Belum ada input</span>
                                <span id="counter" data-max="<?= (int) $maxInput ?>" class="visually-hidden">0</span>
                                <span id="character-count" class="visually-hidden">0 karakter</span>
                            </div>
                            <div class="actions-inline">
                                <button type="button" class="btn btn--small btn--subtle" id="clear-btn" hidden>
                                    <?= icon('trash', 14) ?> Hapus
                                </button>
                                <button type="button" class="btn btn--small btn--secondary" id="paste-btn" hidden>
                                    <?= icon('paste', 14) ?> Tempel
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="console-action-row">
                        <button type="button" class="btn btn--secondary btn--ocr" id="upload-img-btn">
                            <?= icon('camera', 16) ?> Pindai Gambar (OCR)
                        </button>
                        <input type="file" id="screenshot-input" name="screenshot" accept="image/png,image/jpeg,image/webp" class="visually-hidden" aria-label="Pilih berkas gambar atau screenshot pesan">
                        <button type="submit" class="btn btn--primary btn--hero-inspect" data-submit>
                            <span>Periksa Sekarang</span> <?= icon('check', 16) ?>
                        </button>
                    </div>

                    <div id="screenshot-preview" class="screenshot-box" hidden>
                        <div class="screenshot-info">
                            <img id="screenshot-thumb" alt="Pratinjau tangkapan layar" class="screenshot-thumb" src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg'/%3E">
                            <div>
                                <strong id="screenshot-filename">screenshot.png</strong>
                                <p id="screenshot-status" class="muted">Tangkapan layar dimuat.</p>
                            </div>
                        </div>
                        <button type="button" class="link-button link-button--danger" id="cancel-screenshot-btn"><?= icon('trash', 14) ?> Hapus Gambar</button>
                    </div>

                    <div class="sample-section">
                        <div class="sample-header">
                            <span class="sample-label"><?= icon('sparkles', 14) ?> Coba contoh pesan:</span>
                        </div>
                        <div class="sample-bar" aria-label="Coba contoh pesan">
                            <button type="button" class="chip" data-sample="Surat Tilang Elektronik ETLE: Kendaraan Anda tertangkap kamera melanggar lalu lintas. Unduh rincian bukti surat tilang di lampiran: Tilang_Surat_Resmi.apk"><span class="chip-dot chip-dot--danger" aria-hidden="true"></span> Tagihan APK</button>
                            <button type="button" class="chip" data-sample="Selamat! Nomor Anda terpilih menang undian berhadiah Rp50.000.000. Klaim hadiah sekarang juga di bit.ly/hadiah-resmi dan sebutkan kode OTP Anda."><span class="chip-dot chip-dot--danger" aria-hidden="true"></span> Undian Palsu</button>
                            <button type="button" class="chip" data-sample="Halo mas, tolong isikan pulsa 100rb dulu ke nomor ini ya sangat darurat sedang di jalan, nanti sore pas nyampe rumah langsung saya transfer balik."><span class="chip-dot chip-dot--warn" aria-hidden="true"></span> Pinjam Saldo</button>
                            <button type="button" class="chip chip--safe" data-sample="PERINGATAN RESMI: JANGAN bagikan kode OTP 583921 ini kepada siapa pun termasuk staf bank atau pihak keamanan. Transaksi login Anda sedang diverifikasi."><span class="chip-dot chip-dot--safe" aria-hidden="true"></span> OTP Bank</button>
                        </div>
                    </div>

                    <div class="trust-banner">
                        <div class="trust-banner-content">
                            <?= icon('shield', 16) ?>
                            <div>
                                <strong class="trust-badge">Privasi Data</strong>
                                <p class="trust-desc">Tanpa pencatatan identitas &middot; Data dihapus setelah pemeriksaan</p>
                            </div>
                        </div>
                        <span class="trust-pdp-pill"><?= icon('lock', 12) ?> UU PDP No. 27/2022</span>
                    </div>

                    <?php if ($dbEnabled): ?>
                        <label class="checkbox consent-checkbox">
                            <input type="checkbox" name="consent" value="1" checked>
                            <span>Anonimkan otomatis (Zero-PII)</span>
                        </label>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <aside class="bento-side" aria-label="Informasi pola penipuan dan telemetri">
            <div class="card bento-card">
                <div class="bento-card-head">
                    <h2 class="bento-card-title"><?= icon('alert-triangle', 16) ?> Pola Penipuan 2025&ndash;2026</h2>
                    <span class="badge badge--high">Waspada</span>
                </div>
                <p class="bento-card-stat-lead">83% modus rekayasa sosial memanfaatkan desakan waktu untuk memicu kepanikan.</p>
                <div class="bento-breakdown-box">
                    <div class="bento-breakdown-header">
                        <strong>Proporsi Modus Terlapor</strong>
                        <span class="muted">IASC &amp; Patroli OJK</span>
                    </div>
                    <div class="bento-donut-wrap">
                        <svg width="76" height="76" viewBox="0 0 72 72" class="bento-donut-svg" aria-label="Diagram lingkaran jenis modus penipuan">
                            <circle cx="36" cy="36" r="28" fill="none" stroke="var(--color-border-subtle, #EAE6DF)" stroke-width="9"/>
                            <circle cx="36" cy="36" r="28" fill="none" stroke="#BE123C" stroke-width="9" stroke-dasharray="77.4 98.5" stroke-dashoffset="0" transform="rotate(-90 36 36)"/>
                            <circle cx="36" cy="36" r="28" fill="none" stroke="#D97706" stroke-width="9" stroke-dasharray="56.3 119.6" stroke-dashoffset="-77.4" transform="rotate(-90 36 36)"/>
                            <circle cx="36" cy="36" r="28" fill="none" stroke="#047857" stroke-width="9" stroke-dasharray="42.2 133.7" stroke-dashoffset="-133.7" transform="rotate(-90 36 36)"/>
                        </svg>
                        <div class="bento-legend-col">
                            <div class="bento-breakdown-row">
                                <div class="bento-breakdown-item">
                                    <span class="chip-dot chip-dot--danger" aria-hidden="true"></span>
                                    <span class="bento-legend-label">Malware APK</span>
                                </div>
                                <strong class="bento-legend-val">44%</strong>
                            </div>
                            <div class="bento-breakdown-row">
                                <div class="bento-breakdown-item">
                                    <span class="chip-dot chip-dot--warn" aria-hidden="true"></span>
                                    <span class="bento-legend-label">Web Phishing</span>
                                </div>
                                <strong class="bento-legend-val">32%</strong>
                            </div>
                            <div class="bento-breakdown-row">
                                <div class="bento-breakdown-item">
                                    <span class="chip-dot chip-dot--safe" aria-hidden="true"></span>
                                    <span class="bento-legend-label">Social Engineering</span>
                                </div>
                                <strong class="bento-legend-val">24%</strong>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bento-alert-pill">
                    <div class="bento-alert-icon"><?= icon('warning', 15) ?></div>
                    <div>
                        <strong>Hindari berkas <code class="code-pill">.apk</code> / <code class="code-pill">.exe</code>:</strong>
                        <p>Undangan atau surat tilang asli tidak pernah dikirim sebagai aplikasi.</p>
                    </div>
                </div>
            </div>

            <div class="card bento-card">
                <div class="bento-card-head">
                    <h2 class="bento-card-title"><span class="pulse-dot-green" aria-hidden="true"></span> Statistik Verifikasi</h2>
                    <span class="badge badge--low">Aktif 24/7</span>
                </div>
                <?php
                    $totalAnalyzed = (int) (($stats['checks_total'] ?? 0) + ($stats['dataset_total'] ?? 1343));
                    $rulesActive = (int) ($stats['rules_active'] ?? 20);
                ?>
                <div class="bento-big-stat">
                    <strong class="bento-stat-num"><?= $dbEnabled ? e(number_format($totalAnalyzed, 0, ',', '.')) : e((string) $rulesActive . '+') ?></strong>
                    <span class="muted bento-stat-sub"><?= $dbEnabled ? 'Total pesan teranalisis &amp; korpus uji' : 'Aturan inti &amp; AI hibrida aktif' ?></span>
                </div>
                <div class="bento-feed-list" aria-label="Contoh pola yang sering diperiksa">
                    <div class="bento-feed-item">
                        <span class="bento-feed-text">Undian WA / Minta OTP</span>
                        <span class="bento-feed-badge bento-feed-badge--danger">Indikasi Tinggi</span>
                    </div>
                    <div class="bento-feed-item">
                        <span class="bento-feed-text">Tautan bansos palsu</span>
                        <span class="bento-feed-badge bento-feed-badge--danger">Phishing</span>
                    </div>
                    <div class="bento-feed-item">
                        <span class="bento-feed-text">Peringatan resmi jaga OTP</span>
                        <span class="bento-feed-badge bento-feed-badge--safe">Belum ditemukan tanda scam</span>
                    </div>
                </div>
                <div class="bento-contact-box">
                    <span class="bento-contact-left"><?= icon('phone', 14) ?> Kontak darurat:</span>
                    <strong class="bento-contact-hotline">Hotline OJK 157</strong>
                </div>
            </div>
        </aside>
    </div>

    <div class="bottom-features-grid">
        <article class="feature-card">
            <h2 class="feature-title"><?= icon('shield', 18) ?> <span>Privasi Data</span></h2>
            <p class="muted">Bebas registrasi, tanpa pelacakan data pribadi (Zero-PII).</p>
        </article>
        <article class="feature-card">
            <h2 class="feature-title"><?= icon('database', 18) ?> <span>Data Referensi</span></h2>
            <p class="muted">Referensi entitas tautan, APK berbahaya, dan verifikasi rekening bank.</p>
        </article>
        <article class="feature-card">
            <h2 class="feature-title"><?= icon('book', 18) ?> <span>Panduan Penanganan</span></h2>
            <p class="muted">Langkah pengamanan darurat dan kontak pelaporan resmi IASC OJK.</p>
        </article>
    </div>
</section>
