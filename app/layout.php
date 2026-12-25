<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

function asset_url(string $path): string
{
    $path = ltrim($path, '/');
    $file = dirname(__DIR__) . '/' . $path;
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
    <meta name="theme-color" content="#FECE14">
    <link rel="manifest" href="<?= e(url('manifest.php')) ?>">
    <link rel="apple-touch-icon" href="<?= e(url('assets/images/pwa-192.png')) ?>">
    <script>
    (() => {
        try {
            const saved = localStorage.getItem('ukls-theme');
            if (saved === 'dark' || saved === 'light') document.documentElement.dataset.theme = saved;
        } catch (error) {}
    })();
    </script>
    <title><?= e($fullTitle) ?></title>
    <meta name="description" content="<?= e(site_setting('site_description', 'UKLS — katalog, top up, dan pesanan game dalam satu tempat.')) ?>">
    <link rel="icon" type="image/svg+xml" href="<?= e(url('assets/images/logo.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/base.css')) ?>">
    <?php foreach ($styles as $style): ?>
        <?php if ($style !== '' && $style !== null): ?>
            <link rel="stylesheet" href="<?= e(asset_url($style)) ?>">
        <?php endif; ?>
    <?php endforeach; ?>
    <script src="<?= e(asset_url('assets/js/ui.js')) ?>" defer></script>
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
        $home = $user['level'] === 'admin' ? 'admin/dashboard.php' : 'user/catalog.php';
        $links = $user['level'] === 'admin'
            ? [
                'dashboard' => ['Dasbor', 'admin/dashboard.php'],
                'catalog' => ['Katalog', 'admin/catalog.php'],
                'products' => ['Kelola produk', 'admin/products/index.php'],
                'vouchers' => ['Voucher', 'admin/vouchers/index.php'],
                'orders' => ['Pesanan', 'admin/orders/index.php'],
                'reports' => ['Laporan', 'admin/reports/index.php'],
                'users' => ['Pengguna', 'admin/users/index.php'],
                'audit' => ['Audit', 'admin/audit/index.php'],
                'settings' => ['Pengaturan', 'admin/settings/index.php'],
                'profile' => ['Profil', 'admin/profile.php'],
            ]
            : [
                'catalog' => ['Katalog', 'user/catalog.php'],
                'orders' => ['Pesanan', 'user/orders/index.php'],
                'profile' => ['Profil', 'user/profile.php'],
            ];
        $roleLabel = $user['level'] === 'admin' ? 'Admin' : 'User';
    } else {
        $home = 'index.php';
        $links = [
            'home' => ['Beranda', 'index.php'],
            'catalog' => ['Katalog', 'user/catalog.php'],
            'lookup' => ['Cek pesanan', 'user/checkout/lookup.php'],
        ];
        $roleLabel = '';
    }
    ?>
    <header class="site-head">
        <div class="site-head__inner">
            <a class="brand" href="<?= e(url($home)) ?>" aria-label="<?= e($siteName) ?>, kembali ke beranda">
                <span class="brand__mark"><img src="<?= e(url('assets/images/logo.svg')) ?>" alt="" width="32" height="32"></span>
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
                    <form class="inline-form" action="<?= e(url('auth/logout.php')) ?>" method="post">
                        <?= csrf_field() ?>
                        <button class="link-btn" type="submit">Keluar</button>
                    </form>
                </div>
            <?php else: ?>
                <div class="site-head__account site-head__guest">
                    <a class="link-btn" href="<?= e(url('auth/login.php')) ?>">Masuk</a>
                    <a class="btn btn--sm" href="<?= e(url('auth/register.php')) ?>">Daftar</a>
                </div>
            <?php endif; ?>
            <button class="theme-toggle" type="button" data-theme-toggle aria-label="Aktifkan mode gelap" hidden>
                <svg class="theme-toggle__sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.42-1.42M17.66 6.34l1.41-1.41"/></svg>
                <svg class="theme-toggle__moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
            </button>
        </div>
    </header>
    <?php
}

function order_transition_error_message(string $reason): string
{
    return match ($reason) {
        'expired' => 'Pesanan sudah kedaluwarsa.',
        'note_required' => 'Catatan wajib diisi untuk perubahan status ini.',
        'note_too_long' => 'Catatan maksimal 255 karakter.',
        'not_found' => 'Pesanan tidak ditemukan.',
        'forbidden' => 'Akses ditolak.',
        'invalid_file' => 'File bukti tidak valid.',
        default => 'Perubahan status tidak diizinkan.',
    };
}

function render_order_proof_panel(array $order, ?array $user, bool $showAudit = false): void
{
    $orderId = (int) $order['ID_TOPUP'];
    $statusKey = order_status_key($order['status'] ?? null);
    $isAdmin = $user !== null && ($user['level'] ?? '') === 'admin';
    $proofUrl = payment_proof_url($order);
    $ownsOrder = $user !== null
        ? ($order['ID'] !== null && (int) $order['ID'] === (int) ($user['id'] ?? 0))
        : $order['ID'] === null;
    $canUpload = !$isAdmin && $ownsOrder && $statusKey === 'pending';
    $note = trim((string) ($order['payment_note'] ?? ''));
    $history = [];
    if ($showAudit) {
        $history = rows(
            'SELECT h.*, p.Username
             FROM topup_status_history h
             LEFT JOIN pengguna p ON p.ID = h.changed_by
             WHERE h.ID_TOPUP = ?
             ORDER BY h.ID_HISTORY ASC',
            [$orderId]
        );
    }
    ?>
    <section class="order-proof" id="bukti-pembayaran" aria-labelledby="proof-title-<?= $orderId ?>">
        <div class="order-proof__head">
            <div>
                <p class="eyebrow">Pembayaran manual</p>
                <h2 id="proof-title-<?= $orderId ?>">Bukti &amp; verifikasi</h2>
            </div>
            <span class="badge badge--<?= e($statusKey) ?>"><?= e(order_status_label($order['status'] ?? null)) ?></span>
        </div>
        <dl class="order-proof__meta">
            <div>
                <dt>Invoice</dt>
                <dd class="cell-mono"><?= e($order['invoice_code'] ?? '-') ?></dd>
            </div>
            <div>
                <dt>Batas pembayaran</dt>
                <dd><?= e(!empty($order['expires_at']) ? tgl($order['expires_at']) : '-') ?></dd>
            </div>
            <?php if ($note !== ''): ?>
                <div class="order-proof__note">
                    <dt>Catatan</dt>
                    <dd><?= e($note) ?></dd>
                </div>
            <?php endif; ?>
        </dl>
        <?php if ($proofUrl !== ''): ?>
            <p class="order-proof__file"><a class="btn btn--ghost btn--sm" href="<?= e($proofUrl) ?>" target="_blank" rel="noopener">Lihat bukti pembayaran</a></p>
        <?php endif; ?>
        <?php if ($canUpload): ?>
            <form class="order-proof__upload" action="<?= e(url('user/checkout/proof.php')) ?>" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="Id_TOPUP" value="<?= $orderId ?>">
                <div class="field">
                    <label for="proof-file-<?= $orderId ?>">Unggah bukti pembayaran</label>
                    <input id="proof-file-<?= $orderId ?>" type="file" name="bukti" accept="image/jpeg,image/png,image/webp" required>
                    <small>JPG, PNG, atau WebP. Maksimal 5 MB.</small>
                </div>
                <button class="btn" type="submit">Kirim bukti</button>
            </form>
        <?php endif; ?>
        <?php if ($showAudit): ?>
            <div class="order-proof__audit">
                <h3>Riwayat status</h3>
                <?php if ($history === []): ?>
                    <p class="muted">Belum ada riwayat status.</p>
                <?php else: ?>
                    <ol class="audit-list">
                        <?php foreach ($history as $event): ?>
                            <li>
                                <span class="badge badge--<?= e(order_status_key($event['from_status'] ?? null)) ?>"><?= e($event['from_status'] ? order_status_label($event['from_status']) : 'Baru') ?></span>
                                <span aria-hidden="true">&rarr;</span>
                                <span class="badge badge--<?= e(order_status_key($event['to_status'] ?? null)) ?>"><?= e(order_status_label($event['to_status'])) ?></span>
                                <small><?= e(tgl($event['created_at'] ?? null)) ?> &middot; <?= e($event['actor_type']) ?><?= !empty($event['Username']) ? ' (' . e($event['Username']) . ')' : '' ?></small>
                                <?php if (trim((string) ($event['note'] ?? '')) !== ''): ?>
                                    <p><?= e($event['note']) ?></p>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>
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
                    <span class="brand__mark"><img src="<?= e(url('assets/images/logo.svg')) ?>" alt="" width="32" height="32"></span>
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
