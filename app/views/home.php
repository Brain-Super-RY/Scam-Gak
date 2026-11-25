<?php /** @var int $maxInput @var bool $dbEnabled @var string $oldMessage @var array $stats */ ?>
<section class="hero" aria-labelledby="page-title">
    <!-- Section - Victim Fast-Track Callout Banner (Top Placement from Figma Frame 1) -->
    <aside class="victim-callout" aria-labelledby="callout-title">
        <div class="victim-callout-inner">
            <div class="victim-callout-left">
                <div class="victim-callout-icon" aria-hidden="true">
                    <svg width="18" height="22" viewBox="0 0 18 22" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M7.583 9.75H9.75V4.333H7.583V9.75zM8.667 14.083a1.08 1.08 0 001.083-1.083 1.08 1.08 0 00-1.083-1.083 1.08 1.08 0 00-1.084 1.083c0 .598.486 1.083 1.084 1.083zM8.667 18.796c2.202-2.022 3.836-3.86 4.902-5.512C14.634 11.632 15.167 10.165 15.167 8.883c0-1.968-.628-3.58-1.883-4.834C12.03 2.794 10.49 2.167 8.667 2.167s-3.363.627-4.618 1.882C2.794 5.304 2.167 6.915 2.167 8.883c0 1.282.532 2.75 1.598 4.401 1.065 1.652 2.7 3.49 4.902 5.512zM8.667 21.667C5.76 19.193 3.589 16.896 2.153 14.774.718 12.652 0 10.689 0 8.883 0 6.175.871 4.017 2.614 2.41 4.356.803 6.374 0 8.667 0s4.31.803 6.053 2.41C16.462 4.017 17.333 6.175 17.333 8.883c0 1.806-.718 3.769-2.153 5.891-1.436 2.122-3.607 4.419-6.513 6.893z" fill="currentColor"/>
                    </svg>
                </div>
                <div class="victim-callout-text">
                    <div class="victim-callout-meta">
                        <span class="victim-callout-badge">BANTUAN CEPAT</span>
                        <span class="victim-callout-sub">• Langkah awal</span>
                    </div>
                    <h2 id="callout-title">Uang terlanjur ditransfer atau instal berkas APK?</h2>
                    <p class="victim-callout-desc">Lihat langkah pengamanan rekening dan perangkat.</p>
                </div>
            </div>
            <div class="victim-callout-actions">
                <a href="/asisten" class="btn btn--danger victim-callout-btn" aria-label="Buka Asisten Darurat Interaktif">
                    <span>Pusat Bantuan Darurat</span> <?= icon('arrow-right', 16) ?>
                </a>
            </div>
        </div>
    </aside>
    <!-- Main Action Stage: Bento Grid Layout (Figma Frame 1) -->
    <div class="bento-grid">
        <!-- Left & Center 8-Cols: Main Inspection Console -->
        <div class="bento-main">
            <div class="hero-intro">
                <div class="hero-kicker-pill"><span class="pulse-dot-green" aria-hidden="true"></span> <?= icon('shield', 14) ?> <span>PEMERIKSAAN PESAN DIGITAL</span></div>
                <h1 id="page-title"><span class="visually-hidden">Ini scam gak? </span>Cek Pesan dan Transaksi Mencurigakan</h1>
                <p class="lead">Periksa indikasi penipuan pada pesan, tautan, nomor rekening, atau berkas APK.</p>
            </div>
            <!-- Dual-Hero Card: Cek Foto / Tangkapan Layar Cepat Ramah Orang Tua & Orang Awam (Option C) -->
            <div class="victim-callout senior-scan-card" role="region" aria-label="Pemeriksaan Cepat Foto Tangkapan Layar">
                <div class="victim-callout-inner">
                    <div class="victim-callout-left">
                        <div class="victim-callout-icon" aria-hidden="true">
                            <?= icon('camera', 22) ?>
                        </div>
                        <div class="victim-callout-text">
                            <div class="victim-callout-meta">
                                <span class="victim-callout-badge">MODE CEPAT FOTO</span>
                                <span class="victim-callout-sub">• Ramah Orang Tua &amp; Awam</span>
                            </div>
                            <h2>Takut pesan penipuan? Cukup unggah foto layar chat</h2>
                            <p class="victim-callout-desc">Tahan diri, jangan transfer dulu. Unggah screenshot chat atau struk WhatsApp yang mencurigakan.</p>
                        </div>
                    </div>
                    <div class="victim-callout-actions">
                        <button type="button" class="btn btn--primary victim-callout-btn" id="senior-upload-btn" aria-label="Unggah foto atau tangkapan layar untuk diperiksa otomatis">
                            <span><?= icon('camera', 16) ?> Cek Foto / Screenshot</span>
                        </button>
                    </div>
                </div>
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
                                <span>DIPROSES DI MEMORI</span>
                            </div>
                        </div>
                    </div>
                    <div class="console-textarea-wrap">
                        <div class="console-textarea-inner">
                            <textarea id="message" name="message" rows="5" maxlength="<?= (int) $maxInput ?>" required
                                      placeholder="Tempel naskah pesan SMS, chat WhatsApp, nomor kontak, tautan APK, atau URL rekening mencurigakan di sini..."
                                      aria-describedby="message-help character-count"><?= e($oldMessage ?? '') ?></textarea>
                            <span class="visually-hidden" id="message-help">Masukkan pesan, tautan, nomor kontak, atau URL yang ingin diperiksa.</span>
                        </div>
                        <div class="console-textarea-footer">
                            <div class="console-status-text">
                                <span id="console-char-status" class="muted">0 karakter</span>
                                <span class="muted" aria-hidden="true">•</span>
                                <span id="console-input-status" class="console-status-pill">BELUM ADA INPUT</span>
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
                    <!-- Action row: OCR on left, Submit on right -->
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
                    <!-- Examples row -->
                    <div class="sample-section">
                        <div class="sample-header">
                            <div class="sample-title-group">
                                <?= icon('sparkles', 14) ?>
                                <span class="sample-label">CONTOH PESAN:</span>
                            </div>
                            <span class="sample-hint">Pilih contoh untuk diperiksa</span>
                        </div>
                        <div class="sample-bar" aria-label="Coba contoh pesan">
                            <button type="button" class="chip" data-sample="Surat Tilang Elektronik ETLE: Kendaraan Anda tertangkap kamera melanggar lalu lintas. Unduh rincian bukti surat tilang di lampiran: Tilang_Surat_Resmi.apk"><span class="chip-dot chip-dot--danger" aria-hidden="true"></span> Tagihan APK</button>
                            <button type="button" class="chip" data-sample="Selamat! Nomor Anda terpilih menang undian berhadiah Rp50.000.000. Klaim hadiah sekarang juga di bit.ly/hadiah-resmi dan sebutkan kode OTP Anda."><span class="chip-dot chip-dot--danger" aria-hidden="true"></span> Undian Palsu</button>
                            <button type="button" class="chip" data-sample="Halo mas, tolong isikan pulsa 100rb dulu ke nomor ini ya sangat darurat sedang di jalan, nanti sore pas nyampe rumah langsung saya transfer balik."><span class="chip-dot chip-dot--warn" aria-hidden="true"></span> Pinjam Saldo</button>
                            <button type="button" class="chip chip--safe" data-sample="PERINGATAN RESMI: JANGAN bagikan kode OTP 583921 ini kepada siapa pun termasuk staf bank atau pihak keamanan. Transaksi login Anda sedang diverifikasi."><span class="chip-dot chip-dot--safe" aria-hidden="true"></span> OTP Bank</button>
                        </div>
                    </div>
                    <!-- Privacy strip from Figma Frame 1 -->
                    <div class="trust-banner">
                        <div class="trust-banner-content">
                            <?= icon('shield', 16) ?>
                            <div>
                                <strong class="trust-badge">PRIVASI DATA</strong>
                                <p class="trust-desc">Tanpa pencatatan identitas • Data dihapus setelah pemeriksaan</p>
                            </div>
                        </div>
                        <div class="trust-banner-badge">
                            <span class="trust-pdp-pill">UU PDP #27/2022</span>
                            <?= icon('lock', 12) ?>
                        </div>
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
        <!-- Aside - Right 4-Cols: Visual Intelligence, Recent Anatomy & Civic Telemetry -->
        <aside class="bento-side" aria-label="Informasi pola penipuan dan telemetri">
            <!-- Card 1: Pola Penipuan 2025 -->
            <div class="card bento-card">
                <div class="bento-card-head">
                    <h2 class="bento-card-title"><?= icon('alert-triangle', 16) ?> POLA PENIPUAN 2025&ndash;2026</h2>
                    <span class="badge badge--high">PERLU DIWASPADAI</span>
                </div>
                <p class="bento-card-stat-lead">83% modus rekayasa sosial menggunakan desakan waktu terkait keuangan.</p>
                <div class="bento-breakdown-box">
                    <div class="bento-breakdown-header">
                        <strong>Jenis Modus Penipuan</strong>
                        <span class="muted">IASC &amp; Patroli OJK</span>
                    </div>
                    <div class="bento-donut-wrap">
                        <svg width="80" height="80" viewBox="0 0 72 72" class="bento-donut-svg" aria-label="Diagram lingkaran jenis modus penipuan">
                            <circle cx="36" cy="36" r="28" fill="none" stroke="var(--color-border-subtle, #E2E7FF)" stroke-width="9.6"/>
                            <circle cx="36" cy="36" r="28" fill="none" stroke="#B80938" stroke-width="9.6" stroke-dasharray="77.4 98.5" stroke-dashoffset="0" transform="rotate(-90 36 36)"/>
                            <circle cx="36" cy="36" r="28" fill="none" stroke="#8D4B00" stroke-width="9.6" stroke-dasharray="56.3 119.6" stroke-dashoffset="-77.4" transform="rotate(-90 36 36)"/>
                            <circle cx="36" cy="36" r="28" fill="none" stroke="#006D30" stroke-width="9.6" stroke-dasharray="42.2 133.7" stroke-dashoffset="-133.7" transform="rotate(-90 36 36)"/>
                        </svg>
                        <div class="bento-legend-col">
                            <div class="bento-breakdown-row">
                                <div class="bento-breakdown-item">
                                    <span class="chip-dot chip-dot--danger" aria-hidden="true"></span>
                                    <span class="bento-legend-label bento-legend-label--danger">Malware APK</span>
                                </div>
                                <strong class="bento-legend-val">44%</strong>
                            </div>
                            <div class="bento-breakdown-row">
                                <div class="bento-breakdown-item">
                                    <span class="chip-dot chip-dot--warn" aria-hidden="true"></span>
                                    <span class="bento-legend-label bento-legend-label--warn">Web Phishing</span>
                                </div>
                                <strong class="bento-legend-val">32%</strong>
                            </div>
                            <div class="bento-breakdown-row">
                                <div class="bento-breakdown-item">
                                    <span class="chip-dot chip-dot--safe" aria-hidden="true"></span>
                                    <span class="bento-legend-label bento-legend-label--safe">Social Engineering</span>
                                </div>
                                <strong class="bento-legend-val">24%</strong>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bento-alert-pill">
                    <div class="bento-alert-icon"><?= icon('warning', 16) ?></div>
                    <div>
                        <strong>Berkas yang Perlu Diwaspadai:</strong>
                        <p class="muted">Hindari unduhan berekstensi <code class="code-pill">.apk</code> atau <code class="code-pill">.exe</code>.</p>
                    </div>
                </div>
                <div class="bento-alert-pill">
                    <div class="bento-alert-icon"><?= icon('clock', 16) ?></div>
                    <div>
                        <strong>Desakan Waktu:</strong>
                        <p class="muted">Hitung mundur dapat mendorong orang bertindak tanpa memeriksa lebih dulu.</p>
                    </div>
                </div>
            </div>
            <!-- Card 2: Statistik Verifikasi & Contoh Pola -->
            <div class="card bento-card">
                <div class="bento-card-head">
                    <h2 class="bento-card-title"><span class="pulse-dot-green" aria-hidden="true"></span> STATISTIK VERIFIKASI</h2>
                    <span class="badge badge--low">Aktif 24/7</span>
                </div>
                <?php
                    $totalAnalyzed = (int) (($stats['checks_total'] ?? 0) + ($stats['dataset_total'] ?? 1343));
                    $rulesActive = (int) ($stats['rules_active'] ?? 20);
                ?>
                <div class="bento-big-stat">
                    <strong class="bento-stat-num"><?= $dbEnabled ? e(number_format($totalAnalyzed, 0, ',', '.')) : e((string) $rulesActive . '+') ?></strong>
                    <span class="muted bento-stat-sub"><?= $dbEnabled ? 'Total Pesan Teranalisis &amp; Korpus Uji' : 'Aturan Inti &amp; AI Hibrida Aktif' ?></span>
                </div>
                <div class="bento-feed-list" aria-label="Contoh pola yang sering diperiksa">
                    <div class="bento-feed-item">
                        <span class="bento-feed-text">Contoh: Undian WA / Minta OTP</span>
                        <span class="bento-feed-badge bento-feed-badge--danger">Indikasi Tinggi</span>
                    </div>
                    <div class="bento-feed-item">
                        <span class="bento-feed-text">Contoh: s.id/bantuan-sosial-bansos</span>
                        <span class="bento-feed-badge bento-feed-badge--danger">Phishing</span>
                    </div>
                    <div class="bento-feed-item">
                        <span class="bento-feed-text">Contoh: Peringatan Resmi Jaga OTP</span>
                        <span class="bento-feed-badge bento-feed-badge--safe">Belum ditemukan tanda scam</span>
                    </div>
                </div>
                <div class="bento-contact-box">
                    <div class="bento-contact-left">
                        <?= icon('phone', 14) ?>
                        <span>Kontak Bantuan:</span>
                    </div>
                    <strong class="bento-contact-hotline">Hotline OJK 157</strong>
                </div>
            </div>
        </aside>
    </div>
    <!-- Section - Informative Bottom Grid: Why Zero-Log & How We Work (Figma Frame 1) -->
    <div class="bottom-features-grid">
        <article class="card feature-card">
            <div class="feature-icon-box"><?= icon('shield', 22) ?></div>
            <h2>Privasi Data</h2>
            <p class="muted">Bebas registrasi, tanpa pelacakan data pribadi (Zero-PII).</p>
        </article>
        <article class="card feature-card">
            <div class="feature-icon-box"><?= icon('database', 22) ?></div>
            <h2>Data Referensi</h2>
            <p class="muted">Referensi entitas dan laporan terkait rekening bank.</p>
        </article>
        <article class="card feature-card">
            <div class="feature-icon-box"><?= icon('book', 22) ?></div>
            <h2>Panduan Penanganan</h2>
            <p class="muted">Langkah pengamanan dan kontak pelaporan resmi.</p>
        </article>
    </div>
</section>
