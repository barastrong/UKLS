<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/layout.php';
boot();

$siteName = site_setting('site_name', 'UKLS');
$siteTagline = site_setting('site_tagline', 'Game top up');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && isset($_GET['token']) && is_string($_GET['token']) && trim($_GET['token']) !== '') {
    $result = auth_complete_verification(trim($_GET['token']));
    if (($result['ok'] ?? false) === true) {
        unset($_SESSION['verify_email']);
        flash('Email berhasil diverifikasi. Silakan masuk.');
        redirect('auth/login.php');
    }
    flash(
        ($result['reason'] ?? '') === 'invalid'
            ? 'Tautan verifikasi tidak valid atau sudah kedaluwarsa. Minta tautan baru.'
            : 'Verifikasi belum dapat diproses saat ini. Coba lagi beberapa saat lagi.',
        'error'
    );
    redirect('auth/verify.php');
}

$user = current_user();
if ($user) {
    redirect($user['level'] === 'admin' ? 'admin/dashboard.php' : 'user/catalog.php');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_post_csrf();
    $email = normalize_email(field('Email'));
    $buckets = [['verify-ip:' . client_ip(), 10, 900]];
    if ($email !== '' && text_len($email) <= 150) {
        $buckets[] = ['verify-account:' . $email, 3, 900];
    }
    if (!auth_throttle_consume_many($buckets)) {
        flash('Terlalu banyak permintaan verifikasi. Coba lagi beberapa menit lagi.', 'error');
        redirect('auth/verify.php');
    }
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || text_len($email) > 150) {
        flash('Masukkan alamat email yang valid.', 'error');
        redirect('auth/verify.php');
    }

    $account = row('SELECT ID, Email, email_verified_at FROM pengguna WHERE Email = ? LIMIT 1', [$email]);
    if ($account !== null && $account['Email'] !== null && $account['email_verified_at'] === null) {
        try {
            $rawToken = run_in_transaction(
                static fn (): string => auth_token_issue((int) $account['ID'], 'verify_email', (string) $account['Email'])
            );
            send_verification_email((string) $account['Email'], $rawToken);
        } catch (Throwable $exception) {
            error_log('Permintaan verifikasi email gagal: ' . $exception->getMessage());
        }
    }
    flash('Jika email terdaftar dan belum terverifikasi, kami telah mengirim tautan verifikasi. Periksa juga folder spam.');
    redirect('auth/verify.php');
}

$prefill = isset($_SESSION['verify_email']) && is_string($_SESSION['verify_email']) ? $_SESSION['verify_email'] : '';
doc_head('Verifikasi Email', 'auth-page', 'assets/css/auth.css');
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
            <p class="auth-kicker">Verifikasi email</p>
            <h1>Satu langkah lagi sebelum mulai top up.</h1>
            <p class="auth-brand__copy">Buka tautan verifikasi yang kami kirim ke emailmu. Tautan berlaku selama 24 jam.</p>
        </div>
        <div class="auth-brand__meta" aria-hidden="true">
            <span>01 Daftar</span>
            <span>02 Verifikasi email</span>
            <span>03 Masuk</span>
        </div>
    </section>
    <section class="auth-panel">
        <div class="auth-card">
            <p class="eyebrow">Verifikasi email</p>
            <h2>Kirim ulang tautan verifikasi</h2>
            <p class="auth-intro">Belum menerima email atau tautannya sudah kedaluwarsa? Masukkan email akun untuk mendapatkan tautan baru.</p>
            <?= flash_html() ?>
            <form class="form" action="<?= e(url('auth/verify.php')) ?>" method="post">
                <?= csrf_field() ?>
                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="Email" value="<?= e($prefill) ?>" autocomplete="email" maxlength="150" required>
                </div>
                <button class="btn btn--block" type="submit">Kirim ulang tautan</button>
            </form>
            <p class="auth-footer">Sudah verifikasi? <a href="<?= e(url('auth/login.php')) ?>">Masuk di sini</a></p>
        </div>
    </section>
</main>
<?php app_foot(false); ?>
