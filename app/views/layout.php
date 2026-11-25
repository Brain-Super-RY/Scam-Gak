<?php
/** @var string $content @var string $title @var string $appName */
$dbOn = config('app')['db_enabled'];
$flashes = flash_pull();
$vTheme = (int) @filemtime(BASE_PATH . '/public/assets/js/theme-init.js');
$vAppCss = (int) @filemtime(BASE_PATH . '/public/assets/css/app.min.css');
$vCheckJs = (int) @filemtime(BASE_PATH . '/public/assets/js/check-form.js');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" content="#ffffff" id="meta-theme-color">
    <title><?= e($title) ?> · <?= e($appName) ?></title>
    <meta name="description" content="Tempel pesan, nomor, atau tautan yang mencurigakan. Scam Gak? membantu mengenali tanda-tanda scam dengan bahasa yang mudah dipahami.">
    <link rel="icon" href="/assets/img/favicon.svg" type="image/svg+xml">
    <script src="/assets/js/theme-init.js?v=<?= $vTheme ?>"></script>
    <link rel="preload" href="/assets/css/app.min.css?v=<?= $vAppCss ?>" as="style">
    <link rel="stylesheet" href="/assets/css/app.min.css?v=<?= $vAppCss ?>">
    <script src="/assets/js/check-form.js?v=<?= $vCheckJs ?>" defer></script>
    <?php $reqUri = $_SERVER['REQUEST_URI'] ?? ''; $reqPath = parse_url($reqUri, PHP_URL_PATH) ?: '/'; ?>
    <?php if ($reqPath === '/' || $reqPath === '/periksa'): ?>
        <link rel="stylesheet" href="/assets/css/home.css?v=<?= filemtime(BASE_PATH . '/public/assets/css/home.css') ?>">
    <?php endif; ?>
    <?php if (str_starts_with($reqUri, '/hasil')): ?>
        <link rel="stylesheet" href="/assets/css/result.css?v=<?= filemtime(BASE_PATH . '/public/assets/css/result.css') ?>">
    <?php endif; ?>
    <?php if (str_starts_with($reqUri, '/survei')): ?>
        <link rel="stylesheet" href="/assets/css/survey.css?v=<?= filemtime(BASE_PATH . '/public/assets/css/survey.css') ?>">
    <?php endif; ?>
    <?php if (str_starts_with($reqUri, '/asisten') || str_starts_with($reqUri, '/panduan')): ?>
        <link rel="stylesheet" href="/assets/css/emergency.css?v=<?= filemtime(BASE_PATH . '/public/assets/css/emergency.css') ?>">
    <?php endif; ?>
    <?php if (str_starts_with($reqUri, '/asisten') || str_starts_with($reqUri, '/panduan')): ?>
        <script src="/assets/js/assistant.js?v=<?= filemtime(BASE_PATH . '/public/assets/js/assistant.js') ?>" defer></script>
    <?php endif; ?>
</head>
<body>
    <a class="skip-link" href="#main">Langsung ke isi halaman</a>

    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="/" aria-label="<?= e($appName) ?>, ke beranda">
                <?php require BASE_PATH . '/app/views/partials/logo.php'; ?>
            </a>
            <nav aria-label="Navigasi utama">
                <ul class="nav-list">
                    <li><a href="/"<?= nav_current('/', true) ?>>Cek Pesan</a></li>
                    <li><a href="/hasil"<?= nav_current('/hasil') ?>>Hasil Analisis</a></li>
                    <li><a href="/asisten"<?= (str_starts_with($reqUri, '/asisten') || str_starts_with($reqUri, '/panduan')) ? ' aria-current="page"' : '' ?>>Pusat Darurat</a></li>
                </ul>
            </nav>
            <div class="header-actions">
                <?php require BASE_PATH . '/app/views/partials/theme-toggle.php'; ?>
                <?php if ($dbOn && \App\Helpers\Auth::userId() !== null): ?>
                    <a href="/akun" class="header-user-btn"<?= nav_current('/akun') ?> aria-label="Buka profil pengguna" title="Akun Saya">
                        <?= icon('user', 16) ?>
                        <span class="header-user-label">Akun</span>
                    </a>
                    <form method="post" action="/keluar" class="inline-form">
                        <?= csrf_field() ?>
                        <button type="submit" class="header-logout-btn">Keluar</button>
                    </form>
                <?php else: ?>
                    <a href="<?= $dbOn ? '/masuk' : '/panduan' ?>" class="header-user-btn"<?= $dbOn ? nav_current('/masuk') : '' ?> aria-label="<?= $dbOn ? 'Masuk ke akun' : 'Buka panduan pengguna' ?>" title="<?= $dbOn ? 'Masuk Akun' : 'Panduan Pengguna' ?>">
                        <?= icon($dbOn ? 'user' : 'book', 16) ?>
                        <span class="header-user-label"><?= $dbOn ? 'Masuk' : 'Panduan' ?></span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main id="main" class="container">
        <?php foreach ($flashes as [$type, $message]): ?>
            <p class="alert alert--<?= e($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>"><?= e($message) ?></p>
        <?php endforeach; ?>
        <?= $content ?>
    </main>

    <footer class="site-footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col">
                    <div class="footer-brand">
                        <span class="logo-accent-bar" aria-hidden="true"></span>
                        <span class="footer-brand-name">Scam Gak<span class="logo-qmark">?</span></span>
                    </div>
                    <p class="footer-desc">Layanan untuk memeriksa indikasi penipuan digital secara cepat dan terbuka.</p>
                    <nav class="footer-nav" aria-label="Tautan informasi">
                        <a href="/panduan">Panduan Darurat</a>
                        <a href="/tentang">Tentang</a>
                        <a href="/survei">Survei SUS</a>
                    </nav>
                </div>
                <div class="footer-col">
                    <h2 class="footer-kicker">Privasi &amp; Tata Kelola</h2>
                    <p class="footer-desc">Protokol Zero-Log: data diproses di memori tanpa penyimpanan identitas pengguna. Sesuai UU PDP No. 27/2022.</p>
                </div>
                <div class="footer-col">
                    <h2 class="footer-kicker">Kanal Darurat</h2>
                    <div class="footer-emergency-card" aria-label="Kanal pengaduan darurat cepat">
                        <span class="footer-emergency-title">IASC OJK &amp; Patroli Siber</span>
                        <a href="tel:157" class="footer-hotline">Hotline: 157 / Satgas PASTI</a>
                        <span class="footer-links">
                            <a href="https://cekrekening.id" target="_blank" rel="noopener noreferrer" data-external-link data-site-name="CekRekening.id (Kementerian Komdigi RI)">cekrekening.id</a>
                            <span aria-hidden="true">&middot;</span>
                            <a href="https://aduankonten.id" target="_blank" rel="noopener noreferrer" data-external-link data-site-name="AduanKonten.id (Kementerian Komdigi RI)">aduankonten.id</a>
                        </span>
                    </div>
                </div>
            </div>
            <div class="footer-bottom">
                <p class="footer-copy">&copy; 2025&ndash;2026 <?= e($appName) ?> &mdash; Inisiatif Keselamatan Digital Publik Indonesia.</p>
                <div class="footer-status">
                    <span class="footer-status-dot" aria-hidden="true"></span>
                    <span>Sistem pemantau aktif</span>
                    <span class="footer-version">v2.4.0</span>
                </div>
            </div>
        </div>
    </footer>

    <dialog id="external-modal" class="modal-dialog" aria-labelledby="modal-title">
        <div class="modal-head">
            <span class="entity-badge entity-badge--neutral"><?= icon('shield', 20) ?></span>
            <h2 id="modal-title">Konfirmasi Menuju Kanal Resmi</h2>
        </div>
        <div class="modal-body">
            <p>Anda akan membuka portal verifikasi eksternal:</p>
            <p><strong id="modal-site-name">Situs Eksternal</strong></p>
            <code id="modal-target-url" class="entity-code"></code>
            <p class="muted"><strong>Pengingat Penting:</strong> Pastikan Anda tidak pernah memasukkan PIN m-banking, kata sandi akun, atau kode OTP di situs mana pun.</p>
        </div>
        <div class="modal-actions">
            <button type="button" id="modal-cancel-btn" class="btn btn--secondary">Kembali</button>
            <a id="modal-confirm-btn" href="#" target="_blank" rel="noopener noreferrer" class="btn btn--primary">Lanjutkan Membuka Situs</a>
        </div>
    </dialog>
    <div id="toast" role="status" aria-live="polite" class="toast" hidden></div>
</body>
</html>
