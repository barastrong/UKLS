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
    $fullTitle = $title === 'UKLS' ? 'UKLS' : $title . ' — UKLS';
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
    <meta name="description" content="UKLS — katalog, top up, dan pesanan game dalam satu tempat.">
    <link rel="icon" type="image/png" href="<?= e(url('logo.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Unbounded:wght@500;600;700;800;900&display=swap" rel="stylesheet">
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
    if ($user) {
        $home = $user['level'] === 'admin' ? 'Admin/nextpage.php' : 'User/nextpage.php';
        $links = $user['level'] === 'admin'
            ? [
                'catalog' => ['Katalog', 'Admin/nextpage.php'],
                'products' => ['Kelola produk', 'Admin/Produk/index.php'],
                'orders' => ['Pesanan', 'Admin/Topup/index.php'],
                'users' => ['Pengguna', 'Admin/Pengguna/index.php'],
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
        $links = [];
        $roleLabel = '';
    }
    ?>
    <header class="site-head">
        <div class="site-head__inner">
            <a class="brand" href="<?= e(url($home)) ?>" aria-label="UKLS, kembali ke beranda">
                <span class="brand__mark"><img src="<?= e(url('logo.png')) ?>" alt="" width="64" height="43"></span>
                <span class="brand__text">
                    <strong class="brand__name">UKLS</strong>
                    <span class="brand__sub">Game top up</span>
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
            <?php endif; ?>
        </div>
    </header>
    <?php
}

function app_foot(bool $withFooter = true): void
{
    ?>
    <?php if ($withFooter): ?>
        <footer class="site-foot">
            <div class="wrap site-foot__inner">
                <div class="site-foot__brand">
                    <span class="brand__mark"><img src="<?= e(url('logo.png')) ?>" alt="" width="64" height="43"></span>
                    <div>
                        <strong>UKLS</strong>
                        <span>Katalog, top up, pesanan. Selesai.</span>
                    </div>
                </div>
                <p>&copy; <?= date('Y') ?> UKLS. Semua harga dalam Rupiah.</p>
            </div>
        </footer>
    <?php endif; ?>
</body>
</html>
<?php
}
