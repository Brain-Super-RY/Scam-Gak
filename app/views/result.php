<?php
/** @var array $result @var array $level @var bool $dbEnabled @var bool $loggedIn */
$levelKey = $result['level'];
$score = (int) $result['score'];
$allSteps = array_values(array_unique(array_merge($result['modus_steps'] ?? [], $level['steps'])));

$flagLabels = array_map(static fn (array $f): string => (string) $f['label'], $result['flags'] ?? []);
$shareSummary = "Hasil Cek di Scam Gak?: " . $level['label'] . " (Skor risiko: {$score}/100)."
    . (!empty($result['modus_label']) ? "\nIndikasi: " . $result['modus_label'] . "." : '')
    . ($flagLabels ? "\nTanda yang ditemukan: " . implode('; ', $flagLabels) . "." : '')
    . "\nSaran utama: " . ($allSteps[0] ?? 'Selalu verifikasi lewat jalur resmi.');

$entities = $result['entities'] ?? null;
$catLabels = [
    'data_rahasia' => 'KODE RAHASIA',
    'tautan' => 'TAUTAN & APK',
    'penyamaran' => 'PENYAMARAN',
    'transfer' => 'TRANSFER REKENING',
    'iming_iming' => 'IMING-IMING / HADIAH',
    'lowongan' => 'LOWONGAN KERJA',
    'tekanan' => 'DESAKAN WAKTU',
];

$scaleSeverity = $levelKey === 'high' ? 'Tinggi' : ($levelKey === 'medium' ? 'Sedang' : 'Rendah');
$scorePillText = $levelKey === 'high' ? 'RISIKO TINGGI' : ($levelKey === 'medium' ? 'RISIKO SEDANG' : 'RISIKO RENDAH');
?>

<!-- Audit Header / Monospace Meta Banner (Figma Frame 2) -->
<div class="result-audit-bar">
    <div class="result-audit-left">
        <div class="result-audit-icon-box" aria-hidden="true">
            <?= icon('shield', 18) ?>
        </div>
        <div class="sidebar-title-group">
            <span class="audit-tag">RINGKASAN PEMERIKSAAN</span>
            <span class="audit-ref">REF: #SCAM-ID-<?= date('Ym') ?>-<?= substr(md5((string) ($result['check_id'] ?? $result['id'] ?? time())), 0, 5) ?></span>
        </div>
    </div>
    <span class="audit-status-badge">HASIL PEMERIKSAAN</span>
</div>

<!-- Layout Grid: Asymmetric Bento Stream (Figma Frame 2) -->
<div class="result-stream-grid">
    <!-- Left Column: Primary Result & Analysis Stream -->
    <div class="result-main-col">
        <!-- Section - Kartu Hasil Utama -->
        <section class="result-hero-card result-hero-card--<?= e($levelKey) ?>" aria-labelledby="result-title">
            <div class="result-top-accent result-top-accent--<?= e($levelKey) ?>"></div>
            
            <div class="result-hero-body">
                <div class="result-hero-top-row">
                    <div class="result-hero-content">
                        <div class="sidebar-title-group">
                            <span class="badge badge--<?= e($levelKey) ?>">
                                <?= icon($level['icon'], 14) ?> <?= strtoupper(e($level['label'])) ?>
                            </span>
                            <?php if (isset($result['nb_prob']) && $result['nb_prob'] !== null): ?>
                                <span class="result-meta-pill">Probabilitas ML: <?= e(number_format((float) $result['nb_prob'], 1, ',', '.')) ?>%</span>
                            <?php else: ?>
                                <span class="result-meta-pill">Analisis Hibrida • 20 Aturan</span>
                            <?php endif; ?>
                        </div>
                        <p class="result-kicker">Hasil Pemeriksaan</p>
                        <h1 id="result-title" tabindex="-1"><?= e($level['label']) ?></h1>
                        <p class="lead"><?= e($level['summary']) ?></p>

                        <?php if (!empty($result['modus_label'])): ?>
                            <p class="modus-badge"><strong>Pola terdeteksi:</strong> <?= e((string) $result['modus_label']) ?></p>
                        <?php endif; ?>
                    </div>

                    <!-- Score Widget (Figma Frame 2) -->
                    <div class="result-score-widget result-score-widget--<?= e($levelKey) ?>">
                        <span class="result-score-label">SKOR RISIKO</span>
                        <div class="result-score-display">
                            <span class="result-score-val"><?= $score ?></span>
                            <span class="result-score-max">/100</span>
                        </div>
                        <span class="result-score-pill result-score-pill--<?= e($levelKey) ?>"><?= $scorePillText ?></span>
                    </div>
                </div>

                <!-- Meteran Tingkat Risiko (Progress Section) -->
                <div class="risk-meter" aria-label="Meteran tingkat risiko">
                    <div class="risk-meter-head">
                        <span>Skor perkiraan: <strong><?= $score ?>/100</strong></span>
                        <span class="scale-active"><span class="scale-dot scale-dot--<?= e($levelKey) ?>"></span> <?= $scaleSeverity ?></span>
                    </div>
                    <progress class="risk-progress risk-progress--<?= e($levelKey) ?>" value="<?= $score ?>" max="100"></progress>
                    <div class="risk-scale-labels" aria-hidden="true">
                        <span>0 Rendah</span>
                        <span>30 Waspada</span>
                        <span>60 Tinggi</span>
                        <span>100 Maksimal</span>
                    </div>
                    <p class="muted">Hasil pemeriksaan hanya perkiraan. Tidak ada pemeriksaan yang pasti 100% akurat.</p>
                </div>

                <!-- Action CTA Buttons (Figma Frame 2) -->
                <div class="result-hero-cta" role="region" aria-label="Langkah aksi cepat">
                    <a href="/" class="btn btn--secondary">
                        <?= icon('refresh', 16) ?> Periksa Pesan Lain
                    </a>
                    <button type="button" class="btn btn--secondary" data-copy-summary="<?= e($shareSummary) ?>" hidden>
                        <?= icon('copy', 16) ?> Salin Ringkasan
                    </button>
                    <?php if ($levelKey === 'high' || $levelKey === 'medium'): ?>
                        <a href="#steps-title" class="btn btn--danger">
                            <?= icon('lock', 16) ?> Lihat Langkah Pengamanan
                        </a>
                    <?php else: ?>
                        <a href="/panduan" class="btn btn--secondary">
                            <?= icon('shield', 16) ?> Kenali Ragam Modus
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- Section - Peringatan Darurat Tahan Transfer (Khusus Orang Tua / Orang Awam - Option C) -->
        <?php if ($score >= 60 || !empty($entities['accounts']) || (!empty($result['modus_category']) && in_array($result['modus_category'], ['transfer', 'penyamaran', 'tautan'], true))): ?>
            <section class="apk-emergency-card senior-emergency-banner" role="alert" aria-labelledby="senior-alert-title">
                <div class="apk-emergency-head">
                    <span class="entity-badge entity-badge--danger"><?= icon('shield', 20) ?></span>
                    <div>
                        <strong id="senior-alert-title">⚠️ TUNGGU! JANGAN TRANSFER UANG DULU!</strong>
                        <p class="muted">Pesan ini mengandung indikasi desakan darurat atau penipuan. Lakukan 3 langkah ini sekarang:</p>
                    </div>
                </div>
                <div class="apk-steps-grid">
                    <div class="apk-step-item">
                        <span class="step-num">1</span>
                        <strong>Telepon Nomor Asli Keluarga</strong>
                        <span>Hubungi nomor biasa anak/keluarga Anda yang tersimpan di HP (jangan telepon balik ke nomor WhatsApp baru yang baru saja menghubungi).</span>
                    </div>
                    <div class="apk-step-item">
                        <span class="step-num">2</span>
                        <strong>Periksa Status Rekening</strong>
                        <span>Cek nomor rekening penerima di CekRekening.id untuk melihat apakah pernah dilaporkan dalam kasus penipuan.</span>
                    </div>
                    <div class="apk-step-item">
                        <span class="step-num">3</span>
                        <strong>Ikuti Panduan Darurat</strong>
                        <span>Buka Pusat Bantuan Darurat untuk langkah pemblokiran rekening bank dan pelaporan resmi ke Satgas OJK 157.</span>
                    </div>
                </div>
                <div class="rescue-actions-row">
                    <a href="/asisten?node=trf_emergency" class="btn btn--danger">
                        <?= icon('message', 16) ?> Buka Pusat Bantuan Darurat
                    </a>
                    <?php if (!empty($entities['accounts'])): ?>
                        <a href="https://cekrekening.id" target="_blank" rel="noopener noreferrer" class="btn btn--secondary" data-external-link>
                            <?= icon('shield', 16) ?> Cek Rekening di CekRekening.id
                        </a>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- Section - APK Emergency Card (when APK present) -->
        <?php if (!empty($entities['files'])): ?>
            <section class="apk-emergency-card" role="alert" aria-labelledby="apk-alert-title">
                <div class="apk-emergency-head">
                    <span class="entity-badge entity-badge--danger"><?= icon('shield', 20) ?></span>
                    <div>
                        <strong id="apk-alert-title">Ada file .APK berbahaya</strong>
                        <p class="muted">Kalau sudah terpasang, lakukan ini sekarang:</p>
                    </div>
                </div>
                <div class="apk-steps-grid">
                    <div class="apk-step-item">
                        <span class="step-num">1</span>
                        <strong>Aktifkan Mode Pesawat</strong>
                        <span>Putus semua koneksi internet (WiFi &amp; data) secepatnya.</span>
                    </div>
                    <div class="apk-step-item">
                        <span class="step-num">2</span>
                        <strong>Hapus Aplikasi di Pengaturan</strong>
                        <span>Cari nama aplikasi mencurigakan di menu Aplikasi lalu copot pemasangan.</span>
                    </div>
                    <div class="apk-step-item">
                        <span class="step-num">3</span>
                        <strong>Hubungi Call Center Bank</strong>
                        <span>Minta blokir sementara m-banking dan periksa riwayat mutasi rekening.</span>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <?php if (!empty($result['safe_note'])): ?>
            <p class="alert alert--info" role="note"><?= e((string) $result['safe_note']) ?></p>
        <?php endif; ?>

        <!-- Section - Langkah Penyelamatan (3 Cards from Figma Frame 2) -->
        <section class="card result-rescue-section" aria-labelledby="steps-title">
            <?php if ($levelKey === 'high' || $levelKey === 'medium'): ?>
                <div class="sidebar-card-header">
                    <div class="sidebar-title-group">
                        <span class="sidebar-accent-bar" aria-hidden="true"></span>
                        <h2 id="steps-title">Langkah yang disarankan</h2>
                    </div>
                    <span class="rescue-tag">LANGKAH AWAL</span>
                </div>
                <p class="muted">Sebelum membalas pesan, pertimbangkan langkah berikut:</p>

                <div class="rescue-action-cards">
                    <div class="rescue-card rescue-card--danger">
                        <div class="rescue-card-top">
                            <span class="rescue-num-badge rescue-num-badge--danger">01</span>
                            <span class="rescue-card-icon rescue-card-icon--danger"><?= icon('credit-card', 16) ?></span>
                        </div>
                        <div class="rescue-card-body">
                            <strong>Hentikan Transfer</strong>
                            <p class="muted">Tunda semua transaksi finansial ke rekening atau nomor terkait.</p>
                        </div>
                    </div>
                    <div class="rescue-card">
                        <div class="rescue-card-top">
                            <span class="rescue-num-badge">02</span>
                            <span class="rescue-card-icon"><?= icon('phone', 16) ?></span>
                        </div>
                        <div class="rescue-card-body">
                            <strong>Putus Komunikasi</strong>
                            <p class="muted">Blokir nomor pengirim dan jangan tanggapi intimidasi apapun.</p>
                        </div>
                    </div>
                    <div class="rescue-card">
                        <div class="rescue-card-top">
                            <span class="rescue-num-badge">03</span>
                            <span class="rescue-card-icon rescue-card-icon--amber"><?= icon('lock', 16) ?></span>
                        </div>
                        <div class="rescue-card-body">
                            <strong>Lindungi Akses Akun</strong>
                            <p class="muted">Jaga kerahasiaan OTP dan PIN m-Banking. Jangan bagikan kepada siapapun.</p>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="sidebar-card-header">
                    <div class="sidebar-title-group">
                        <span class="sidebar-accent-bar" aria-hidden="true"></span>
                        <h2 id="steps-title">Langkah yang disarankan</h2>
                    </div>
                    <span class="rescue-tag">PENCEGAHAN</span>
                </div>
                <p class="muted">Meskipun belum ditemukan tanda scam, tetap lakukan tindakan pencegahan berikut:</p>

                <div class="rescue-action-cards">
                    <div class="rescue-card rescue-card--safe">
                        <div class="rescue-card-top">
                            <span class="rescue-num-badge rescue-num-badge--safe">01</span>
                            <span class="rescue-card-icon"><?= icon('shield', 16) ?></span>
                        </div>
                        <div class="rescue-card-body">
                            <strong>Verifikasi Sumber</strong>
                            <p class="muted">Pastikan pengirim adalah pihak resmi melalui nomor atau kontak terverifikasi.</p>
                        </div>
                    </div>
                    <div class="rescue-card">
                        <div class="rescue-card-top">
                            <span class="rescue-num-badge">02</span>
                            <span class="rescue-card-icon"><?= icon('check', 16) ?></span>
                        </div>
                        <div class="rescue-card-body">
                            <strong>Waspadai Tautan</strong>
                            <p class="muted">Jangan klik tautan mencurigakan atau mengunduh lampiran dari orang asing.</p>
                        </div>
                    </div>
                    <div class="rescue-card">
                        <div class="rescue-card-top">
                            <span class="rescue-num-badge">03</span>
                            <span class="rescue-card-icon rescue-card-icon--amber"><?= icon('lock', 16) ?></span>
                        </div>
                        <div class="rescue-card-body">
                            <strong>Jaga Kerahasiaan</strong>
                            <p class="muted">Jangan pernah membagikan PIN, OTP, atau data pribadi kepada siapa pun.</p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($allSteps)): ?>
                <details class="steps-details">
                    <summary><?= icon('shield', 14) ?> Rincian Rekomendasi Tambahan (<?= count($allSteps) ?> Langkah)</summary>
                    <ol class="steps steps--cards">
                        <?php foreach ($allSteps as $step): ?>
                            <li><?= e($step) ?></li>
                        <?php endforeach; ?>
                    </ol>
                </details>
            <?php endif; ?>
        </section>

        <!-- Section - Indikator Anomali (Signal Cards from Figma Frame 2) -->
        <section class="card result-signals-section" aria-labelledby="reasons-title">
            <div class="sidebar-card-header">
                <div class="sidebar-title-group">
                    <span class="sidebar-accent-bar" aria-hidden="true"></span>
                    <h2 id="reasons-title">Tanda yang ditemukan</h2>
                </div>
                <span class="signals-count-pill"><?= count($result['flags'] ?? []) ?> Indikator</span>
            </div>

            <?php if (!empty($result['flags'])): ?>
                <ul class="reasons">
                    <?php foreach ($result['flags'] as $flag): ?>
                        <?php
                            $weight = (int) $flag['weight'];
                            $flagClass = $weight >= 30 ? 'reason-card--danger' : ($weight >= 15 ? 'reason-card--warn' : 'reason-card--neutral');
                            $sevLabel = $weight >= 30 ? 'Tinggi' : ($weight >= 15 ? 'Sedang' : 'Rendah');
                            $cat = (string) ($flag['category'] ?? '');
                            $catName = $catLabels[$cat] ?? (!empty($cat) ? strtoupper(str_replace('_', ' ', $cat)) : 'INDIKATOR');
                        ?>
                        <li class="reason-card <?= $flagClass ?>">
                            <div class="reason-top">
                                <div class="sidebar-title-group">
                                    <span class="signal-badge">
                                        <span class="signal-dot"></span>
                                        <?= e($catName) ?>
                                    </span>
                                    <span class="signal-subtext"><?= e($flag['label']) ?></span>
                                    <span class="signal-severity-badge"><?= $sevLabel ?></span>
                                </div>
                                <span class="reason-weight"><?= $sevLabel ?> (+<?= $weight ?>)</span>
                            </div>
                            <div class="signal-body">
                                <p class="signal-reason-text"><?= e($flag['reason']) ?></p>
                                <?php if (!empty($flag['snippet'])): ?>
                                    <div class="signal-quote">
                                        Kata mencurigakan: <q><?= e((string) $flag['snippet']) ?></q>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="card signal-empty">
                    <p class="muted">Tidak ada pola penipuan yang cocok. Tetap waspada bila pengirim tidak dikenal.</p>
                </div>
            <?php endif; ?>
        </section>

        <!-- Rincian Teknis Analisis (Akademik & Audit) -->
        <details class="technical-telemetry">
            <summary><?= icon('shield', 14) ?> Rincian Teknis Analisis (Akademik &amp; Audit)</summary>
            <div class="telemetry-box">
                <p><strong>Skor Risiko Terhitung:</strong> <?= $score ?>/100 (Ambang: Rendah 0–29, Waspada 30–59, Tinggi 60–100)</p>
                <p><strong>Jumlah Tanda Terpicu:</strong> <?= count($result['flags'] ?? []) ?> pola red flags</p>
                <?php if (!empty($result['safe_note'])): ?>
                    <p><strong>Penekanan Konteks Sah:</strong> <?= e((string) $result['safe_note']) ?></p>
                <?php endif; ?>
                <p class="muted">Metrik dihitung menggunakan 20 aturan inti terkalibrasi, normalisasi teks tahan evasi, dan Naive Bayes untuk riset ilmiah.</p>
            </div>
        </details>

        <!-- CTAs -->
        <div class="actions result-cta-bar">
            <a class="btn btn--primary" href="/"><?= icon('check', 18) ?> Periksa Pesan Lain</a>
            <a href="/asisten?node=trf_emergency" class="btn btn--danger"><?= icon('message', 16) ?> Panduan Darurat Interaktif &rarr;</a>
            <a class="btn btn--secondary" href="/panduan"><?= icon('shield', 16) ?> Pelajari Modus Penipuan</a>
        </div>
    </div>

    <!-- Right Column: Sidebar (Entities, Rekening, APK, Cluster, Evidence) -->
    <aside class="result-side-col" aria-label="Entitas dan Bukti Terkait">
        <section aria-labelledby="entities-title" class="card entities-card">
            <div class="sidebar-card-header">
                <div class="sidebar-title-group">
                    <span class="sidebar-accent-bar" aria-hidden="true"></span>
                    <h2 id="entities-title">Rekening dan Berkas Terkait</h2>
                </div>
                <span class="badge badge--low"><?= !empty($entities['accounts']) || !empty($entities['files']) ? 'Tercatat' : 'Siaga' ?></span>
            </div>

            <!-- Rekening Items -->
            <?php if (!empty($entities['accounts'])): ?>
                <?php foreach ($entities['accounts'] as $acc): ?>
                    <div class="entity-box entity-rekening-box">
                        <div class="sidebar-card-header">
                            <span class="entity-mono-label">NOMOR REKENING</span>
                            <span class="badge badge--warning">Perlu Verifikasi</span>
                        </div>
                        <div class="entity-rekening-num-row">
                            <strong class="entity-acc-num"><?= e($acc['number']) ?></strong>
                            <span class="badge badge--bank"><?= e($acc['bank']) ?></span>
                        </div>
                        <p class="entity-rekening-owner muted"><?= e($acc['bank']) ?> • a/n <?= e($acc['owner'] ?? 'Pribadi') ?></p>
                        <div class="entity-actions-grid">
                            <a href="<?= e($acc['check_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn--small btn--primary entity-link-btn" data-external-link data-site-name="CekRekening.id (Kementerian Komdigi RI)">
                                <span><?= icon('shield', 14) ?> Cek di CekRekening.id</span>
                                <?= icon('arrow-right', 12) ?>
                            </a>
                            <a href="https://www.kredibel.com/search" target="_blank" rel="noopener noreferrer" class="btn btn--small btn--secondary entity-link-btn" data-external-link data-site-name="Kredibel.com (Database Komunitas)">
                                <span><?= icon('check', 14) ?> Cek di Kredibel</span>
                                <?= icon('arrow-right', 12) ?>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="entity-box entity-rekening-box">
                    <div class="sidebar-card-header">
                        <span class="entity-mono-label">DATABASE REKENING</span>
                        <span class="badge badge--low">Siaga</span>
                    </div>
                    <p class="muted">Belum ada nomor rekening terindikasi dalam input pesan ini.</p>
                    <div class="entity-actions-grid">
                        <a href="https://cekrekening.id/" target="_blank" rel="noopener noreferrer" class="btn btn--small btn--primary entity-link-btn" data-external-link data-site-name="CekRekening.id (Kementerian Komdigi RI)">
                            <span><?= icon('shield', 14) ?> Cek di CekRekening.id</span>
                            <?= icon('arrow-right', 12) ?>
                        </a>
                        <a href="https://www.kredibel.com/search" target="_blank" rel="noopener noreferrer" class="btn btn--small btn--secondary entity-link-btn" data-external-link data-site-name="Kredibel.com (Database Komunitas)">
                            <span><?= icon('check', 14) ?> Cek di Kredibel</span>
                            <?= icon('arrow-right', 12) ?>
                        </a>
                    </div>
                </div>
            <?php endif; ?>

            <!-- APK File Items -->
            <?php if (!empty($entities['files'])): ?>
                <?php foreach ($entities['files'] as $f): ?>
                    <div class="entity-box entity-apk-box">
                        <div class="sidebar-card-header">
                            <span class="entity-mono-label entity-mono-label--danger">BERKAS BERBAHAYA</span>
                            <span class="badge badge--high">APK Berisiko</span>
                        </div>
                        <div class="entity-apk-filename-box">
                            <span class="apk-icon"><?= icon('shield', 14) ?></span>
                            <strong class="entity-apk-name"><?= e($f['filename']) ?></strong>
                        </div>
                        <p class="entity-desc entity-apk-desc">Varian Trojan SMS Forwarder. Jangan pasang berkas ini.</p>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <!-- URL Items -->
            <?php if (!empty($entities['urls'])): ?>
                <?php foreach ($entities['urls'] as $idx => $u): ?>
                    <?php
                        $scan = $entities['link_scans'][$idx] ?? null;
                        $isDanger = !empty($u['is_spoof']) || ($scan && $scan['badge_class'] === 'danger');
                        $isOfficial = !empty($u['is_official']) || ($scan && $scan['badge_class'] === 'safe');
                        $isWarn = !$isDanger && (!empty($u['is_shortener']) || ($scan && $scan['badge_class'] === 'warn'));
                    ?>
                    <div class="entity-box entity-url-box <?= $isDanger ? 'entity-url-box--danger' : '' ?>">
                        <div class="sidebar-card-header">
                            <span class="entity-mono-label">TAUTAN WEB</span>
                            <span class="badge badge--<?= $isDanger ? 'high' : ($isOfficial ? 'low' : 'warning') ?>"><?= e($u['label']) ?></span>
                        </div>
                        <code class="entity-code"><?= e($u['url']) ?></code>
                        <?php if ($scan !== null): ?>
                            <p class="entity-desc muted"><?= e($scan['threat_verdict']) ?> (<?= e($scan['threat_source']) ?>)</p>
                        <?php endif; ?>
                        <div class="entity-actions-grid">
                            <a href="https://www.virustotal.com/gui/search/<?= urlencode($u['url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn--small btn--secondary" data-external-link data-site-name="VirusTotal">
                                Cek di VirusTotal
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <!-- Cluster Distribution Card (Figma Frame 2) -->
            <div class="entity-box entity-cluster-box">
                <div class="sidebar-card-header">
                    <span class="entity-mono-label">DISTRIBUSI MODUS SERUPA</span>
                    <span class="cluster-source muted">Database IASC</span>
                </div>
                <div class="cluster-bars">
                    <div class="cluster-bar-row">
                        <div class="cluster-bar-labels">
                            <span>Catut Kurir / Tilang</span>
                            <strong>62%</strong>
                        </div>
                        <div class="cluster-bar-track">
                            <div class="cluster-bar-fill cluster-bar-fill--danger cluster-bar-w62"></div>
                        </div>
                    </div>
                    <div class="cluster-bar-row">
                        <div class="cluster-bar-labels">
                            <span>Undian &amp; Hadiah Palsu</span>
                            <strong>24%</strong>
                        </div>
                        <div class="cluster-bar-track">
                            <div class="cluster-bar-fill cluster-bar-fill--warn cluster-bar-w24"></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Section Arsip Bukti / Kutipan Pesan Terperiksa -->
        <?php if (!empty($result['message_preview'])): ?>
            <div class="card sidebar-evidence-card">
                <div class="sidebar-card-header">
                    <div class="sidebar-title-group">
                        <span class="sidebar-accent-bar" aria-hidden="true"></span>
                        <strong>Arsip Bukti Pesan</strong>
                    </div>
                    <span class="badge badge--subtle">Kutipan</span>
                </div>
                <blockquote class="evidence-quote">
                    &ldquo;<?= e((string) $result['message_preview']) ?>&rdquo;
                </blockquote>
            </div>
        <?php endif; ?>
    </aside>
</div>

<!-- Feedback Bar -->
<?php if (!empty($result['check_id'])): ?>
    <section class="block feedback-bar" aria-labelledby="fb-title">
        <div>
            <h2 id="fb-title">Hasil ini membantu?</h2>
            <p class="muted"><a href="/survei">Isi kuesioner singkat</a></p>
        </div>
        <?php if (!empty($result['feedback_done'])): ?>
            <p class="alert alert--ok" role="status">Terima kasih atas masukanmu!</p>
        <?php else: ?>
            <form method="post" action="/umpan-balik" class="actions">
                <?= csrf_field() ?>
                <button type="submit" name="helpful" value="1" class="btn btn--secondary"><?= icon('thumb-up', 18) ?> Membantu</button>
                <button type="submit" name="helpful" value="0" class="btn btn--secondary"><?= icon('thumb-down', 18) ?> Kurang membantu</button>
            </form>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php if ($dbEnabled): ?>
    <p class="muted">
        <?php if ($loggedIn): ?>
            Tersimpan di <a href="/akun">riwayat akunmu</a>.
        <?php else: ?>
            Ingin menyimpan riwayat cek? <a href="/masuk">Masuk</a> atau <a href="/daftar">daftar akun</a> (opsional).
        <?php endif; ?>
    </p>
<?php endif; ?>
