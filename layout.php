<?php
declare(strict_types=1);

require_once __DIR__ . '/koneksi.php';

function asset_url(string $path): string
{
    $path = ltrim($path, '/');
    $file = __DIR__ . '/' . $path;
    $version = is_file($file) ? filemtime($file) : false;
    return url($path) . ($version !== false ? '?v=' . $version : '');
}

function doc_head(string $title, string $bodyClass = '', array|string $styles = []): void
{
    $siteName = site_setting('site_name', 'UKLS');
    $fullTitle = ($title === 'UKLS' || $title === $siteName) ? $siteName : $title . ' — ' . $siteName;
    $styles = is_array($styles) ? $styles : [$styles];
    $user = current_user();
    if ($user && $user['level'] === 'admin') {
        $bodyClass = trim($bodyClass . ' admin-shell');
    }
    ?><!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($fullTitle) ?></title>
    <meta name="description" content="<?= e(site_setting('site_description', 'UKLS — katalog, top up, dan pesanan game dalam satu tempat.')) ?>">
    <link rel="icon" type="image/svg+xml" href="<?= e(url('logo.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset_url('base.css')) ?>">
    <?php foreach ($styles as $style): ?>
        <?php if ($style !== '' && $style !== null): ?>
            <link rel="stylesheet" href="<?= e(asset_url($style)) ?>">
        <?php endif; ?>
    <?php endforeach; ?>
</head>
<body<?= $bodyClass !== '' ? ' class="' . e($bodyClass) . '"' : '' ?>>
<?php
}

function app_nav(?string $active = null): void
{
    $user = current_user();
    $siteName = site_setting('site_name', 'UKLS');
    $siteTagline = site_setting('site_tagline', 'Game top up');
    if ($user) {
        $home = $user['level'] === 'admin' ? 'Admin/dashboard.php' : 'User/nextpage.php';
        $links = $user['level'] === 'admin'
            ? [
                'dashboard' => ['Dasbor', 'Admin/dashboard.php'],
                'catalog' => ['Katalog', 'Admin/nextpage.php'],
                'products' => ['Kelola produk', 'Admin/Produk/index.php'],
                'orders' => ['Pesanan', 'Admin/Topup/index.php'],
                'users' => ['Pengguna', 'Admin/Pengguna/index.php'],
                'settings' => ['Pengaturan', 'Admin/Pengaturan/index.php'],
                'profile' => ['Profil', 'Admin/profile.php'],
            ]
            : [
                'catalog' => ['Katalog', 'User/nextpage.php'],
                'orders' => ['Pesanan', 'User/Topup/index.php'],
                'profile' => ['Profil', 'User/profile.php'],
            ];
        $roleLabel = $user['level'] === 'admin' ? 'Admin' : 'User';
    } else {
        $home = 'index.php';
        $links = [
            'home' => ['Beranda', 'index.php'],
            'catalog' => ['Katalog', 'User/nextpage.php'],
        ];
        $roleLabel = '';
    }
    ?>
    <header class="site-head">
        <div class="site-head__inner">
            <a class="brand" href="<?= e(url($home)) ?>" aria-label="<?= e($siteName) ?>, kembali ke beranda">
                <span class="brand__mark"><img src="<?= e(url('logo.svg')) ?>" alt="" width="32" height="32"></span>
                <span class="brand__text">
                    <strong class="brand__name"><?= e($siteName) ?></strong>
                    <span class="brand__sub"><?= e($siteTagline) ?></span>
                </span>
            </a>
            <?php if ($links !== []): ?>
                <nav class="site-nav" aria-label="Navigasi utama">
                    <?php foreach ($links as $key => [$label, $path]): ?>
                        <a href="<?= e(url($path)) ?>"<?= $active === $key ? ' class="is-active" aria-current="page"' : '' ?>><?= e($label) ?></a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>
            <?php if ($user): ?>
                <div class="site-head__account">
                    <span class="avatar" aria-hidden="true"><?= e(initial($user['username'])) ?></span>
                    <span class="who">
                        <?= e($user['username']) ?>
                        <small><?= e($roleLabel) ?></small>
                    </span>
                    <form class="inline-form" action="<?= e(url('Logout.php')) ?>" method="post">
                        <?= csrf_field() ?>
                        <button class="link-btn" type="submit">Keluar</button>
                    </form>
                </div>
            <?php else: ?>
                <div class="site-head__account site-head__guest">
                    <a class="link-btn" href="<?= e(url('login.php')) ?>">Masuk</a>
                    <a class="btn btn--sm" href="<?= e(url('registers.php')) ?>">Daftar</a>
                </div>
            <?php endif; ?>
        </div>
    </header>
    <?php
}

function app_foot(bool $withFooter = true): void
{
    $siteName = site_setting('site_name', 'UKLS');
    $footerText = site_setting('footer_text', 'Katalog, top up, pesanan. Selesai.');
    $contactEmail = trim(site_setting('contact_email'));
    $whatsappText = trim(site_setting('contact_whatsapp'));
    $whatsappLink = whatsapp_url($whatsappText);
    ?>
    <?php if ($withFooter): ?>
        <footer class="site-foot">
            <div class="wrap site-foot__inner">
                <div class="site-foot__brand">
                    <span class="brand__mark"><img src="<?= e(url('logo.svg')) ?>" alt="" width="32" height="32"></span>
                    <div>
                        <strong><?= e($siteName) ?></strong>
                        <span><?= e($footerText) ?></span>
                    </div>
                </div>
                <div class="site-foot__meta">
                    <p>&copy; <?= date('Y') ?> <?= e($siteName) ?>. Semua harga dalam Rupiah.</p>
                    <?php if ($contactEmail !== '' || $whatsappText !== ''): ?>
                        <p class="site-foot__contact">
                            <?php if ($contactEmail !== ''): ?>
                                <a href="mailto:<?= e($contactEmail) ?>"><?= e($contactEmail) ?></a>
                            <?php endif; ?>
                            <?php if ($whatsappText !== ''): ?>
                                <?php if ($whatsappLink !== ''): ?>
                                    <a href="<?= e($whatsappLink) ?>" target="_blank" rel="noopener">WhatsApp <?= e($whatsappText) ?></a>
                                <?php else: ?>
                                    <span>WhatsApp <?= e($whatsappText) ?></span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </footer>
    <?php endif; ?>
    <script>
    (() => {
        document.querySelectorAll('input[type="password"]').forEach((input) => {
            if (input.dataset.passwordToggle === 'ready') return;
            input.dataset.passwordToggle = 'ready';
            const wrapper = document.createElement('div');
            wrapper.className = 'password-field';
            input.parentNode.insertBefore(wrapper, input);
            wrapper.appendChild(input);
            const eye = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>';
            const eyeOff = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/><path d="M3 3l18 18"/></svg>';
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'password-toggle';
            button.innerHTML = eye;
            button.setAttribute('aria-label', 'Tampilkan password');
            button.setAttribute('aria-pressed', 'false');
            if (input.id) button.setAttribute('aria-controls', input.id);
            button.addEventListener('click', () => {
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                button.innerHTML = show ? eyeOff : eye;
                button.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
                button.setAttribute('aria-pressed', show ? 'true' : 'false');
            });
            wrapper.appendChild(button);
        });
    })();
    </script>
</body>
</html>
<?php
}
