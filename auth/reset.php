<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/layout.php';
boot();

$siteName = site_setting('site_name', 'UKLS');
$siteTagline = site_setting('site_tagline', 'Game top up');
$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$token = $isPost
    ? field('Token')
    : (isset($_GET['token']) && is_string($_GET['token']) ? trim($_GET['token']) : '');
$errors = [];
$tokenValid = auth_token_is_valid($token, 'reset_password');

if ($isPost) {
    require_post_csrf();
    $password = isset($_POST['Password']) && is_string($_POST['Password']) ? $_POST['Password'] : '';
    $password2 = isset($_POST['Password2']) && is_string($_POST['Password2']) ? $_POST['Password2'] : '';

    if (!$tokenValid) {
        $errors[] = 'Tautan reset tidak valid atau sudah kedaluwarsa. Minta tautan baru.';
    } else {
        if (text_len($password) < 6) {
            $errors[] = 'Password minimal 6 karakter.';
        }
        if (strlen($password) > 72) {
            $errors[] = 'Password maksimal 72 byte.';
        }
        if ($password !== $password2) {
            $errors[] = 'Konfirmasi password tidak cocok.';
        }
    }

    if ($errors === []) {
        $result = auth_complete_password_reset($token, $password);
        if (($result['ok'] ?? false) === true) {
            unset($_SESSION['user']);
            session_regenerate_id(true);
            flash('Password berhasil diatur ulang. Silakan masuk dengan password baru.');
            redirect('auth/login.php');
        }
        $tokenValid = false;
        $errors[] = ($result['reason'] ?? '') === 'invalid'
            ? 'Tautan reset tidak valid atau sudah kedaluwarsa. Minta tautan baru.'
            : 'Tautan reset belum dapat diproses saat ini. Coba lagi beberapa saat lagi.';
    }
} elseif (!$tokenValid) {
    $errors[] = 'Tautan reset tidak valid atau sudah kedaluwarsa. Minta tautan baru.';
}

doc_head('Atur Ulang Password', 'auth-page', 'assets/css/auth.css');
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
            <h1>Buat password baru untuk akunmu.</h1>
            <p class="auth-brand__copy">Setelah password diubah, semua sesi lama akan diakhiri dan kamu dapat masuk dengan password baru.</p>
        </div>
        <div class="auth-brand__meta" aria-hidden="true">
            <span>01 Verifikasi tautan</span>
            <span>02 Password baru</span>
            <span>03 Masuk kembali</span>
        </div>
    </section>
    <section class="auth-panel">
        <div class="auth-card">
            <p class="eyebrow">Atur ulang password</p>
            <h2>Password baru</h2>
            <?php if ($tokenValid): ?>
                <p class="auth-intro">Masukkan password baru minimal 6 karakter, lalu ulangi untuk konfirmasi.</p>
            <?php else: ?>
                <p class="auth-intro">Tautan ini tidak dapat digunakan. Minta tautan reset baru untuk melanjutkan.</p>
            <?php endif; ?>
            <?php foreach ($errors as $error): ?>
                <div class="form-error" role="alert"><?= e($error) ?></div>
            <?php endforeach; ?>
            <?php if ($tokenValid): ?>
                <form class="form" action="<?= e(url('auth/reset.php')) ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="Token" value="<?= e($token) ?>">
                    <div class="field">
                        <label for="pass">Password baru</label>
                        <input type="password" id="pass" name="Password" minlength="6" maxlength="72" autocomplete="new-password" required>
                    </div>
                    <div class="field">
                        <label for="pass2">Ulangi password baru</label>
                        <input type="password" id="pass2" name="Password2" minlength="6" maxlength="72" autocomplete="new-password" required>
                    </div>
                    <button class="btn btn--block" type="submit">Simpan password baru</button>
                </form>
            <?php endif; ?>
            <p class="auth-footer"><a href="<?= e(url('auth/forgot.php')) ?>">Minta tautan reset baru</a></p>
            <p class="auth-footer">Ingat password? <a href="<?= e(url('auth/login.php')) ?>">Masuk di sini</a></p>
        </div>
    </section>
</main>
<?php app_foot(false); ?>
