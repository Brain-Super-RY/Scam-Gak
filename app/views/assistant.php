<?php

declare(strict_types=1);

/**
 * Tampilan Antarmuka Semantik Asisten Panduan Darurat Scam Gak?
 *
 * Mengusung paradigma conversational UI modern (mirip ChatGPT / Claude / WhatsApp),
 * mendukung progressive enhancement No-JS fallback penuh & interaktivitas client-side Fetch,
 * mematuhi Strict CSP (nol inline style/script/event handler), dan aksesibilitas WCAG AA (role="log", aria-live).
 *
 * @var string $title
 * @var array<string, mixed> $node
 * @var list<array<string, mixed>> $history
 */
$rescueContacts = [
    ['BCA', 'Halo BCA', '1500888', 'bca'],
    ['BMRI', 'Mandiri Call', '14000', 'mandiri'],
    ['BRI', 'BRI Contact', '1500017', 'bri'],
    ['BNI', 'BNI Call', '1500046', 'bni'],
    ['DANA', 'DANA Care', '1500445', 'dana'],
];
?>
<div class="rescue-page">
<section class="rescue-hero" aria-labelledby="rescue-hero-title">
    <div class="rescue-hero-left">
        <span class="rescue-hero-tag">BANTUAN PENANGANAN PENIPUAN</span>
        <h2 id="rescue-hero-title">Langkah Pengamanan Rekening</h2>
        <p>Jika kejadian baru berlangsung dalam 2 jam terakhir, hubungi bank dan amankan perangkat. Pemulihan dana tidak dapat dijamin.</p>
    </div>
    <div class="rescue-hero-right">
        <span class="rescue-hero-label">PENGINGAT PENANGANAN</span>
        <time class="rescue-hero-time" datetime="PT2H">02:00:00</time>
        <a href="#rescue-steps-title" class="rescue-hero-cta">Lihat Panduan</a>
    </div>
</section>

<div class="rescue-grid">
<div class="rescue-left">
<section aria-labelledby="page-title" class="assistant-section" data-chat-app data-impeccable-ignore="nested-cards">
    <div class="chat-window card" data-impeccable-ignore="nested-cards">
        <header class="chat-header">
            <div class="chat-header-main">
                <div class="chat-header-identity">
                    <div class="chat-avatar-wrap">
                        <div class="chat-avatar chat-header-avatar" aria-hidden="true">
                            <?= icon('shield', 22) ?>
                        </div>
                        <span class="chat-status-dot" aria-hidden="true"></span>
                    </div>
                    <div class="chat-header-meta">
                        <div class="chat-title-row">
                            <h1 id="page-title" class="chat-header-title"><?= e($title ?? 'Asisten Panduan Darurat') ?></h1>
                            <span class="rescue-siaga-badge">Siaga</span>
                        </div>
                        <p class="chat-header-status">Online • Siaga Membantu</p>
                    </div>
                </div>
                <div class="chat-header-right">
                    <span class="rescue-chat-id">ID: 911-DARURAT</span>
                    <form method="post" action="/asisten" class="chat-header-actions">
                        <?= csrf_field() ?>
                        <button type="submit" name="action" value="reset" class="btn btn--subtle btn--small chat-reset-btn" title="Mulai ulang percakapan">
                            <?= icon('refresh', 14) ?>
                            <span class="chat-reset-text">Mulai Ulang</span>
                        </button>
                    </form>
                </div>
            </div>
            <div class="chat-security-note" role="note">
                <?= icon('lock', 14) ?>
                <span>Konsultasi lokal &amp; terenkripsi • privasi terjaga</span>
            </div>
        </header>

        <div class="chat-thread chat-feed" id="chat-thread" role="log" aria-live="polite">
            <?php if (!empty($node['title']) && ($node['id'] ?? '') !== 'root'): ?>
                <div class="chat-status-bar">
                    <h2 class="chat-node-title"><?= e((string) $node['title']) ?></h2>
                    <?php if (!empty($node['badge'])): ?>
                        <span class="badge badge--warning"><?= e((string) $node['badge']) ?></span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($history)): ?>
                <div class="chat-history-group" aria-label="Riwayat Percakapan">
                    <div class="chat-history-divider">
                        <span class="chat-history-label muted"><?= icon('history', 14) ?> Riwayat Percakapan</span>
                    </div>
                    <?php
                    $totalHistory = count($history);
                    foreach ($history as $idx => $step):
                        $historyTo = (string) ($step['to_node'] ?? $step['node_id'] ?? '');
                        $hasDynamicBot = !empty($step['bot_messages']) && is_array($step['bot_messages']);
                    ?>
                        <div class="chat-bubble chat-bubble--user">
                            <div class="chat-text">
                                <p><?= e((string) ($step['user_text'] ?? $step['user_choice'] ?? '')) ?></p>
                                <time class="chat-meta">Anda</time>
                            </div>
                        </div>
                        <?php if ($hasDynamicBot): ?>
                            <?php $isStepTakeover = !empty($step['ai_takeover']); ?>
                            <?php foreach (array_values($step['bot_messages']) as $bIdx => $bMsg): ?>
                                <div class="chat-bubble chat-bubble--bot">
                                    <div class="chat-avatar" aria-hidden="true"><?= icon('shield', 18) ?></div>
                                    <div class="chat-text">
                                        <p><?= assistant_format_message((string) $bMsg) ?></p>
                                        <time class="chat-meta"><?= ($isStepTakeover && $bIdx === 0) ? 'Asisten • AI Takeover Otomatis' : 'Asisten' ?></time>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            <?php if (!empty($step['action_card']) && is_array($step['action_card'])): ?>
                                <?php $card = $step['action_card']; ?>
                                <div class="chat-action-card block" role="region" aria-label="<?= e((string) ($card['title'] ?? 'Kontak Cepat')) ?>">
                                    <div class="action-card-header">
                                        <span class="action-card-icon" aria-hidden="true"><?= icon('phone', 20) ?></span>
                                        <h3 class="action-card-title"><?= e((string) ($card['title'] ?? 'Tindakan Cepat & Kontak Resmi')) ?></h3>
                                    </div>
                                    <?php if (!empty($card['contacts']) && is_array($card['contacts'])): ?>
                                        <ul class="emergency-contacts">
                                            <?php foreach ($card['contacts'] as $contact): ?>
                                                <?php
                                                $href = (string) ($contact['href'] ?? '#');
                                                $isTel = str_starts_with($href, 'tel:') || ($contact['type'] ?? '') === 'tel';
                                                $isExternal = str_starts_with($href, 'http://') || str_starts_with($href, 'https://');
                                                ?>
                                                <li class="emergency-contact-item">
                                                    <span class="contact-label"><?= e((string) ($contact['label'] ?? '')) ?>:</span>
                                                    <?php if ($isTel): ?>
                                                        <a href="<?= e($href) ?>" class="btn btn--secondary btn--small contact-link">
                                                            <?= icon('phone', 14) ?> <?= e((string) ($contact['value'] ?? $href)) ?>
                                                        </a>
                                                    <?php elseif ($isExternal): ?>
                                                        <a href="<?= e($href) ?>" target="_blank" rel="noopener noreferrer" class="btn btn--secondary btn--small contact-link" data-external-link data-site-name="<?= e((string) ($contact['label'] ?? '')) ?>">
                                                            <?= icon('link', 14) ?> <?= e((string) ($contact['value'] ?? $href)) ?>
                                                        </a>
                                                    <?php else: ?>
                                                        <a href="<?= e($href) ?>" class="btn btn--secondary btn--small contact-link">
                                                            <?= e((string) ($contact['value'] ?? $href)) ?>
                                                        </a>
                                                    <?php endif; ?>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                    <?php if (!empty($card['note'])): ?>
                                        <p class="action-note muted"><?= icon('alert-circle', 14) ?> <?= e((string) $card['note']) ?></p>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($step['steps']) && is_array($step['steps'])): ?>
                                <div class="chat-bubble chat-bubble--bot chat-steps-card">
                                    <div class="chat-avatar" aria-hidden="true"><?= icon('shield', 18) ?></div>
                                    <div class="chat-text">
                                        <h3 class="steps-heading">Langkah Penanganan Disarankan:</h3>
                                        <ol class="steps steps--cards">
                                            <?php foreach ($step['steps'] as $stepText): ?>
                                                <li><span><?= assistant_format_message((string) $stepText) ?></span></li>
                                            <?php endforeach; ?>
                                        </ol>
                                        <time class="chat-meta">Asisten • Panduan Langkah</time>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php elseif ($historyTo !== '' && $historyTo !== (string) ($node['id'] ?? '')): ?>
                            <?php
                            $histNode = assistant_node($historyTo);
                            if ($histNode !== null && !empty($histNode['bot_messages'])) {
                                foreach ($histNode['bot_messages'] as $hMsg) {
                                    ?>
                                    <div class="chat-bubble chat-bubble--bot">
                                        <div class="chat-avatar" aria-hidden="true"><?= icon('shield', 18) ?></div>
                                        <div class="chat-text">
                                            <p><?= assistant_format_message((string) $hMsg) ?></p>
                                            <time class="chat-meta">Asisten</time>
                                        </div>
                                    </div>
                                    <?php
                                }
                            }
                            ?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php
            $lastStep = !empty($history) ? end($history) : null;
            $historyRenderedCurrentNode = $lastStep !== null
                && !empty($lastStep['bot_messages'])
                && (string) ($lastStep['to_node'] ?? $lastStep['node_id'] ?? '') === (string) ($node['id'] ?? '');
            ?>
            <?php if (!$historyRenderedCurrentNode): ?>
                <?php if (!empty($node['bot_messages']) && is_array($node['bot_messages'])): ?>
                    <?php $isNodeTakeover = !empty($node['ai_takeover']); ?>
                    <?php foreach (array_values($node['bot_messages']) as $mIdx => $msg): ?>
                        <div class="chat-bubble chat-bubble--bot">
                            <div class="chat-avatar" aria-hidden="true"><?= icon('shield', 18) ?></div>
                            <div class="chat-text">
                                <p><?= assistant_format_message((string) $msg) ?></p>
                                <time class="chat-meta"><?= ($isNodeTakeover && $mIdx === 0) ? 'Asisten • AI Takeover Otomatis' : 'Asisten • Baru saja' ?></time>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <?php if (!empty($node['action_card']) && is_array($node['action_card'])): ?>
                    <div class="chat-action-card block" role="region" aria-label="<?= e((string) ($node['action_card']['title'] ?? 'Kontak Cepat')) ?>">
                        <div class="action-card-header">
                            <span class="action-card-icon" aria-hidden="true"><?= icon('phone', 20) ?></span>
                            <h3 class="action-card-title"><?= e((string) ($node['action_card']['title'] ?? 'Tindakan Cepat & Kontak Resmi')) ?></h3>
                        </div>
                        <?php if (!empty($node['action_card']['contacts']) && is_array($node['action_card']['contacts'])): ?>
                            <ul class="emergency-contacts">
                                <?php foreach ($node['action_card']['contacts'] as $contact): ?>
                                    <?php
                                    $href = (string) ($contact['href'] ?? '#');
                                    $isTel = str_starts_with($href, 'tel:') || ($contact['type'] ?? '') === 'tel';
                                    $isExternal = str_starts_with($href, 'http://') || str_starts_with($href, 'https://');
                                    ?>
                                    <li class="emergency-contact-item">
                                        <span class="contact-label"><?= e((string) ($contact['label'] ?? '')) ?>:</span>
                                        <?php if ($isTel): ?>
                                            <a href="<?= e($href) ?>" class="btn btn--secondary btn--small contact-link">
                                                <?= icon('phone', 14) ?> <?= e((string) ($contact['value'] ?? $href)) ?>
                                            </a>
                                        <?php elseif ($isExternal): ?>
                                            <a href="<?= e($href) ?>" target="_blank" rel="noopener noreferrer" class="btn btn--secondary btn--small contact-link" data-external-link data-site-name="<?= e((string) ($contact['label'] ?? '')) ?>">
                                                <?= icon('link', 14) ?> <?= e((string) ($contact['value'] ?? $href)) ?>
                                            </a>
                                        <?php else: ?>
                                            <a href="<?= e($href) ?>" class="btn btn--secondary btn--small contact-link">
                                                <?= e((string) ($contact['value'] ?? $href)) ?>
                                            </a>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                        <?php if (!empty($node['action_card']['note'])): ?>
                            <p class="action-note muted"><?= icon('alert-circle', 14) ?> <?= e((string) $node['action_card']['note']) ?></p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($node['steps']) && is_array($node['steps'])): ?>
                    <div class="chat-bubble chat-bubble--bot chat-steps-card">
                        <div class="chat-avatar" aria-hidden="true"><?= icon('shield', 18) ?></div>
                        <div class="chat-text">
                            <h3 class="steps-heading">Langkah Penanganan Disarankan:</h3>
                            <ol class="steps steps--cards">
                                <?php foreach ($node['steps'] as $stepText): ?>
                                    <li><span><?= assistant_format_message((string) $stepText) ?></span></li>
                                <?php endforeach; ?>
                            </ol>
                            <time class="chat-meta">Asisten • Panduan Langkah</time>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <form method="post" action="/asisten" class="chat-options-form chat-dock" data-chat-form>
            <?= csrf_field() ?>
            <input type="hidden" name="current_node" value="<?= e((string) ($node['id'] ?? 'root')) ?>">

            <div class="chat-input-bar">
                <label for="user-message-input" class="visually-hidden">Ketik kronologi atau pesan</label>
                <input type="text" id="user-message-input" name="user_message" class="chat-input"
                       placeholder="Ceritakan apa yang terjadi atau tempel pesan scam di sini..."
                       maxlength="1000" autocomplete="off">
                <button type="submit" class="btn btn--primary chat-send-btn" id="chat-send-btn" aria-label="Kirim pesan">
                    <?= icon('arrow-right', 18) ?> <span>Kirim</span>
                </button>
            </div>

            <?php if (!empty($node['options']) && is_array($node['options'])): ?>
                <div class="chat-prompt-label">Atau pilih opsi cepat:</div>
                <div class="chat-options chat-chips" aria-label="Pilihan Langkah">
                    <?php foreach ($node['options'] as $opt): ?>
                        <button type="submit" name="next_node" value="<?= e((string) ($opt['next'] ?? 'root')) ?>" class="btn btn--secondary chat-option-btn chat-chip">
                            <span class="btn-icon" aria-hidden="true"><?= icon((string) ($opt['icon'] ?? 'arrow-right'), 16) ?></span>
                            <span><?= e((string) ($opt['label'] ?? 'Lanjut')) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="chat-prompt-label chat-prompt-label--ended">Panduan untuk skenario ini telah lengkap. Silakan mulai ulang jika ingin menanyakan kondisi lain.</div>
            <?php endif; ?>

            <div class="chat-reset-wrap">
                <button type="submit" name="action" value="reset" class="link-button link-button--muted">
                    <?= icon('refresh', 14) ?> Mulai Ulang Percakapan
                </button>
            </div>
        </form>
    </div>
</section>

<section class="rescue-card" aria-labelledby="rescue-steps-title">
    <h2 id="rescue-steps-title" class="rescue-card-title">Tiga Langkah Pengamanan</h2>
    <p class="rescue-card-sub">Ikuti langkah berikut sesuai kondisi perangkat dan rekening Anda.</p>
    <ol class="rescue-steps">
        <li class="rescue-step rescue-step--safe"><strong><span class="rescue-num">01</span> Mode Pesawat</strong><span>Segera aktifkan mode pesawat untuk memutus akses jaringan dan kontrol malware APK.</span></li>
        <li class="rescue-step rescue-step--warn"><strong><span class="rescue-num">02</span> Hapus Aplikasi Berbahaya</strong><span>Hapus paket APK penipuan dari pengaturan aplikasi dan cabut seluruh izin akses SMS/aksesibilitas.</span></li>
        <li class="rescue-step rescue-step--danger"><strong><span class="rescue-num">03</span> Hubungi Bank Resmi</strong><span>Gunakan telepon lain untuk memblokir rekening dan kartu debit/kredit melalui kontak resmi.</span></li>
    </ol>
</section>
</div>

<aside class="rescue-right" aria-label="Informasi darurat">
    <section class="rescue-card" aria-labelledby="rescue-bank-title">
        <h2 id="rescue-bank-title" class="rescue-card-title"><span class="rescue-dot" aria-hidden="true"></span> Kontak Darurat Perbankan</h2>
        <p class="rescue-card-sub">Hubungi bank untuk meminta bantuan pengamanan rekening.</p>
        <ul class="rescue-banks">
            <?php foreach ($rescueContacts as [$code, $name, $tel, $mod]): ?>
                <li class="rescue-bank">
                    <span class="rescue-logo rescue-logo--<?= $mod ?>" aria-hidden="true"><?= $code ?></span>
                    <span class="rescue-bank-detail"><strong><?= $name ?></strong><span class="rescue-tel"><?= $tel ?></span></span>
                    <a href="tel:<?= $tel ?>" class="rescue-call" aria-label="Hubungi <?= $name ?> <?= $tel ?>">Hubungi</a>
                </li>
            <?php endforeach; ?>
            <li class="rescue-bank rescue-bank--ojk">
                <span class="rescue-logo rescue-logo--ojk" aria-hidden="true">IASC</span>
                <span class="rescue-bank-detail"><strong>OJK Satgas IASC</strong><span class="rescue-tel">Hotline: 157</span></span>
                <a href="tel:157" class="rescue-call rescue-call--danger" aria-label="Hubungi OJK Satgas IASC 157">Hubungi</a>
            </li>
        </ul>
        <p class="rescue-portal">Portal Anti-Scam OJK: <a href="https://iasc.ojk.go.id" target="_blank" rel="noopener noreferrer" data-external-link data-site-name="IASC OJK">iasc.ojk.go.id</a></p>
    </section>

    <section class="rescue-card" aria-labelledby="rescue-doc-title">
        <h2 id="rescue-doc-title" class="rescue-card-title">Dokumen BAP &amp; Lembar STPL</h2>
        <p class="rescue-card-sub">Formulir laporan polisi dan sanggahan transaksi bank dalam format A4.</p>
        <div class="rescue-file-info">
            <span class="rescue-file-icon" aria-hidden="true"><?= icon('file', 18) ?></span>
            <div class="rescue-file-meta">
                <strong>Dokumen PDF &middot; A4</strong>
                <span class="rescue-file-status"><span class="rescue-dot" aria-hidden="true"></span> Siap Cetak &middot; 284 KB</span>
            </div>
        </div>
        <div class="rescue-actions">
            <a href="/panduan#kanal-pelaporan" class="rescue-btn rescue-btn--primary"><?= icon('download', 16) ?> Unduh Format Laporan (PDF)</a>
            <button type="button" class="rescue-btn" data-print><?= icon('file', 16) ?> Cetak Formulir</button>
        </div>
    </section>
</aside>
</div>

<section class="rescue-card" aria-labelledby="rescue-evidence-title">
    <h2 id="rescue-evidence-title" class="rescue-card-title">Bukti yang Perlu Disimpan</h2>
    <p class="rescue-card-sub">Simpan bukti berikut untuk membantu pelaporan sebelum melakukan reset pabrik.</p>
    <ol class="rescue-evidence">
        <li><strong><span class="rescue-num">01</span> Tangkapan Layar</strong><span>Tangkapan layar chat utuh, nomor telepon pelaku, serta histori panggilan.</span></li>
        <li><strong><span class="rescue-num">02</span> Bukti Transfer / Mutasi</strong><span>Rekening koran, nomor transaksi, serta nomor rekening penampung.</span></li>
        <li><strong><span class="rescue-num">03</span> Tautan Mencurigakan</strong><span>Salinan alamat situs tautan asli atau nama berkas paket APK malware.</span></li>
        <li><strong><span class="rescue-num">04</span> Waktu Transaksi</strong><span>Catatan tanggal, jam, dan menit kejadian tepat sesuai riwayat mutasi.</span></li>
    </ol>
</section>
</div>
