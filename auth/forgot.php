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

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_post_csrf();
    $email = normalize_email(field('Email'));
    $buckets = [['forgot-ip:' . client_ip(), 10, 900]];
    if ($email !== '' && text_len($email) <= 150) {
        $buckets[] = ['forgot-account:' . $email, 3, 900];
    }
    if (!auth_throttle_consume_many($buckets)) {
        flash('Terlalu banyak permintaan atur ulang password. Coba lagi beberapa menit lagi.', 'error');
        redirect('auth/forgot.php');
    }
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || text_len($email) > 150) {
        flash('Masukkan alamat email yang valid.', 'error');
        redirect('auth/forgot.php');
    }

    $account = row('SELECT ID, Email FROM pengguna WHERE Email = ? LIMIT 1', [$email]);
    if ($account !== null && $account['Email'] !== null) {
        try {
            $rawToken = run_in_transaction(
                static fn (): string => auth_token_issue((int) $account['ID'], 'reset_password', (string) $account['Email'])
            );
            send_password_reset_email((string) $account['Email'], $rawToken);
        } catch (Throwable $exception) {
            error_log('Permintaan reset password gagal: ' . $exception->getMessage());
        }
    }
    flash('Jika email terdaftar, kami telah mengirim tautan untuk mengatur ulang password. Periksa juga folder spam.');
    redirect('auth/forgot.php');
}

doc_head('Lupa Password', 'auth-page', 'assets/css/auth.css');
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
            <p class="auth-kicker">Pemulihan akun</p>
            <h1>Lupa password? Masih bisa masuk lagi.</h1>
            <p class="auth-brand__copy">Masukkan email akunmu dan kami akan mengirim tautan untuk membuat password baru.</p>
        </div>
        <div class="auth-brand__meta" aria-hidden="true">
            <span>01 Email</span>
            <span>02 Tautan</span>
            <span>03 Password baru</span>
        </div>
    </section>
    <section class="auth-panel">
        <div class="auth-card">
            <p class="eyebrow">Atur ulang password</p>
            <h2>Lupa password?</h2>
            <p class="auth-intro">Masukkan email yang terdaftar. Tautan reset berlaku selama 1 jam.</p>
            <?= flash_html() ?>
            <form class="form" action="<?= e(url('auth/forgot.php')) ?>" method="post">
                <?= csrf_field() ?>
                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="Email" autocomplete="email" maxlength="150" required>
                </div>
                <button class="btn btn--block" type="submit">Kirim tautan reset</button>
            </form>
            <p class="auth-footer">Ingat password? <a href="<?= e(url('auth/login.php')) ?>">Masuk di sini</a></p>
            <p class="auth-footer">Belum punya akun? <a href="<?= e(url('auth/register.php')) ?>">Daftar sekarang</a></p>
        </div>
    </section>
</main>
<?php app_foot(false); ?>
