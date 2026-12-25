<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/layout.php';
boot();

$user = current_user();
if ($user) {
    redirect($user['level'] === 'admin' ? 'admin/dashboard.php' : 'user/catalog.php');
}

$siteName = site_setting('site_name', 'UKLS');
$siteTagline = site_setting('site_tagline', 'Game top up');
doc_head('Masuk', 'auth-page', 'assets/css/auth.css');
?>
<main class="auth-shell">
    <section class="auth-brand" aria-label="Tentang <?= e($siteName) ?>">
        <a class="brand brand--light" href="<?= e(url('index.php')) ?>" aria-label="<?= e($siteName) ?>">
            <span class="brand__mark"><img src="<?= e(url('assets/images/logo.svg')) ?>" alt="" width="32" height="32"></span>
            <span class="brand__text">
                <strong class="brand__name"><?= e($siteName) ?></strong>
                <span class="brand__sub"><?= e($siteTagline) ?></span>
            </span>
        </a>
        <div class="auth-brand__main">
            <p class="auth-kicker">Katalog game · Top up · Pesanan</p>
            <h1>Top up game favoritmu, tanpa drama.</h1>
            <p class="auth-brand__copy">Lihat katalog, atur pesanan, dan simpan riwayat top up dalam satu akun.</p>
        </div>
        <div class="auth-brand__meta" aria-hidden="true">
            <span>01 Katalog</span>
            <span>02 Top up</span>
            <span>03 Rating</span>
        </div>
    </section>
    <section class="auth-panel">
        <div class="auth-card">
            <p class="eyebrow">Selamat datang kembali</p>
            <h2>Masuk ke <?= e($siteName) ?></h2>
            <p class="auth-intro">Gunakan email dan password yang terdaftar.</p>
            <?= flash_html() ?>
            <form class="form" action="<?= e(url('auth/authenticate.php')) ?>" method="post">
                <?= csrf_field() ?>
                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="Email" autocomplete="email" maxlength="150" required>
                </div>
                <div class="field">
                    <label for="pass">Password</label>
                    <input type="password" id="pass" name="Password" autocomplete="current-password" required>
                    <p class="auth-forgot"><a href="<?= e(url('auth/forgot.php')) ?>">Lupa password?</a></p>
                </div>
                <button class="btn btn--block" type="submit">Masuk</button>
            </form>
            <p class="auth-footer">Belum punya akun? <a href="<?= e(url('auth/register.php')) ?>">Daftar sekarang</a></p>
            <p class="auth-footer"><a href="<?= e(url('user/catalog.php')) ?>">Top up tanpa akun &rarr;</a></p>
        </div>
    </section>
</main>
<?php app_foot(false); ?>
