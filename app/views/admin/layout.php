<?php
/** @var string $content @var string $title @var string $appName @var array $admin */
$flashes = flash_pull();
$userInitial = strtoupper(substr((string) ($admin['username'] ?? 'A'), 0, 1));
$roleLabel = ($admin['role'] ?? '') === 'superadmin' ? 'Superadmin' : 'Administrator';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" content="#ffffff" id="meta-theme-color">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($title) ?> · Admin · <?= e($appName) ?></title>
    <link rel="icon" href="/assets/img/favicon.svg" type="image/svg+xml">
    <?php
        $vTheme = (int) @filemtime(BASE_PATH . '/public/assets/js/theme-init.js');
        $vAppCss = (int) @filemtime(BASE_PATH . '/public/assets/css/app.min.css');
        $vAdminCss = (int) @filemtime(BASE_PATH . '/public/assets/css/admin.css');
        $vCheckJs = (int) @filemtime(BASE_PATH . '/public/assets/js/check-form.js');
    ?>
    <script src="/assets/js/theme-init.js?v=<?= $vTheme ?>"></script>
    <link rel="preload" href="/assets/css/app.min.css?v=<?= $vAppCss ?>" as="style">
    <link rel="stylesheet" href="/assets/css/app.min.css?v=<?= $vAppCss ?>">
    <link rel="stylesheet" href="/assets/css/admin.css?v=<?= $vAdminCss ?>">
    <script src="/assets/js/check-form.js?v=<?= $vCheckJs ?>" defer></script>
</head>
<body class="admin">
    <a class="skip-link" href="#main">Langsung ke isi halaman</a>

    <div class="admin-shell">
        <aside class="admin-side">
            <div class="admin-brand-wrap">
                <a class="brand" href="<?= admin_url() ?>" aria-label="Dasbor admin">
                    <?php require BASE_PATH . '/app/views/partials/logo.php'; ?>
                </a>
                <span class="admin-tag">CIVIC CLEARANCE</span>
            </div>

            <div class="admin-node-status" aria-label="Status Node Sistem">
                <span class="admin-status-dot" aria-hidden="true"></span>
                <span>Node GovTech ID · <strong class="admin-status-text">TERHUBUNG</strong></span>
            </div>

            <nav aria-label="Menu admin">
                <div class="admin-nav-group">
                    <span class="admin-nav-heading">1. Dasbor &amp; Analitik</span>
                    <ul>
                        <li><a href="<?= admin_url() ?>"<?= nav_current(admin_url(), true) ?>><?= icon('shield', 18) ?> Dasbor</a></li>
                    </ul>
                </div>

                <div class="admin-nav-group">
                    <span class="admin-nav-heading">2. Manajemen Aturan</span>
                    <ul>
                        <li><a href="<?= admin_url('/aturan') ?>"<?= nav_current(admin_url('/aturan')) ?>><?= icon('warning', 18) ?> <span>Aturan red flag</span> <span class="admin-nav-counter">20+</span></a></li>
                        <li><a href="<?= admin_url('/uji') ?>"<?= nav_current(admin_url('/uji')) ?>><?= icon('zap', 18) ?> <span>Uji aturan</span> <span class="admin-nav-counter admin-nav-counter--accent">Sandbox</span></a></li>
                    </ul>
                </div>

                <div class="admin-nav-group">
                    <span class="admin-nav-heading">3. Triase &amp; Verifikasi</span>
                    <ul>
                        <li><a href="<?= admin_url('/cek') ?>"<?= nav_current(admin_url('/cek')) ?>><?= icon('check', 18) ?> <span>Riwayat cek</span> <span class="admin-nav-counter">Live</span></a></li>
                        <li><a href="<?= admin_url('/dataset') ?>"<?= nav_current(admin_url('/dataset')) ?>><?= icon('file', 18) ?> <span>Dataset</span> <span class="admin-nav-counter">1.3k</span></a></li>
                        <li><a href="<?= admin_url('/survei') ?>"<?= nav_current(admin_url('/survei')) ?>><?= icon('help', 18) ?> Kuesioner SUS</a></li>
                    </ul>
                </div>

                <div class="admin-nav-group">
                    <span class="admin-nav-heading">4. Akses &amp; Pengguna</span>
                    <ul>
                        <li><a href="<?= admin_url('/pengguna') ?>"<?= nav_current(admin_url('/pengguna')) ?>><?= icon('user', 18) ?> Pengguna</a></li>
                        <li><a href="<?= admin_url('/kelola-admin') ?>"<?= nav_current(admin_url('/kelola-admin')) ?>><?= icon('users', 18) ?> Administrator</a></li>
                        <li><a href="<?= admin_url('/sandi') ?>"<?= nav_current(admin_url('/sandi')) ?>><?= icon('lock', 18) ?> Ganti kata sandi</a></li>
                    </ul>
                </div>
            </nav>

            <div class="admin-user-profile">
                <div class="admin-user-avatar-wrap">
                    <div class="admin-avatar-circle" aria-hidden="true"><?= e($userInitial) ?></div>
                    <div class="admin-user-meta">
                        <strong><?= e((string) $admin['username']) ?></strong>
                        <div class="admin-user-sub">
                            <span class="admin-user-role-badge"><?= e($roleLabel) ?></span>
                            <span class="admin-session-active"><span class="admin-mini-dot" aria-hidden="true"></span> Sesi Aktif</span>
                        </div>
                    </div>
                </div>
                <div class="admin-footer-actions">
                    <?php require BASE_PATH . '/app/views/partials/theme-toggle.php'; ?>
                    <form method="post" action="<?= admin_url('/keluar') ?>" class="admin-logout-form">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn--secondary btn--small" aria-label="Keluar dari akun admin">
                            <?= icon('logout', 16) ?> Keluar
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <main id="main" class="admin-main">
            <?php foreach ($flashes as [$type, $message]): ?>
                <p class="alert alert--<?= e($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>"><?= e($message) ?></p>
            <?php endforeach; ?>
            <?= $content ?>
        </main>
    </div>
</body>
</html>
