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

$errors = [];
$username = '';
$email = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_post_csrf();
    $username = field('Username');
    $email = field('Email');
    $password = isset($_POST['Password']) && is_string($_POST['Password']) ? $_POST['Password'] : '';
    $password2 = isset($_POST['Password2']) && is_string($_POST['Password2']) ? $_POST['Password2'] : '';
    $emailNorm = normalize_email($email);

    $throttleBuckets = [['register-ip:' . client_ip(), 10, 900]];
    if ($emailNorm !== '' && text_len($emailNorm) <= 150) {
        $throttleBuckets[] = ['register-account:' . $emailNorm, 5, 900];
    }
    if (!auth_throttle_consume_many($throttleBuckets)) {
        $errors[] = 'Terlalu banyak percobaan pendaftaran. Coba lagi beberapa menit lagi.';
    } else {
        if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
            $errors[] = 'Username harus 3–30 karakter dan hanya berisi huruf, angka, atau garis bawah.';
        }
        if (!filter_var($emailNorm, FILTER_VALIDATE_EMAIL) || text_len($emailNorm) > 150) {
            $errors[] = 'Masukkan alamat email yang valid.';
        }
        if (text_len($password) < 6) {
            $errors[] = 'Password minimal 6 karakter.';
        }
        if (strlen($password) > 72) {
            $errors[] = 'Password maksimal 72 byte.';
        }
        if ($password !== $password2) {
            $errors[] = 'Konfirmasi password tidak cocok.';
        }

        if ($errors === []) {
            $existing = row('SELECT ID FROM pengguna WHERE Username = ? OR Email = ? LIMIT 1', [$username, $emailNorm]);
            if ($existing) {
                $errors[] = 'Username atau email sudah digunakan.';
            } else {
                try {
                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                    if (!is_string($passwordHash)) {
                        throw new RuntimeException('Password gagal diproses.');
                    }
                    [$newUserId, $rawToken] = run_in_transaction(
                        static function () use ($username, $passwordHash, $emailNorm): array {
                            $newUserId = exec_sql(
                                'INSERT INTO pengguna (Username, Password, Email, Level, email_verified_at) VALUES (?, ?, ?, ?, NULL)',
                                [$username, $passwordHash, $emailNorm, 'user']
                            );
                            return [$newUserId, auth_token_issue($newUserId, 'verify_email', $emailNorm)];
                        }
                    );
                    $_SESSION['verify_email'] = $emailNorm;
                    $sent = send_verification_email($emailNorm, $rawToken);
                    if ($sent) {
                        flash('Akun berhasil dibuat. Periksa email Anda untuk tautan verifikasi sebelum masuk.');
                    } else {
                        flash('Akun berhasil dibuat, tetapi email verifikasi belum dapat dikirim. Gunakan halaman verifikasi untuk mengirim ulang.', 'error');
                    }
                    redirect('auth/verify.php');
                } catch (mysqli_sql_exception $exception) {
                    if ((int) $exception->getCode() === 1062) {
                        $errors[] = 'Username atau email sudah digunakan.';
                    } else {
                        error_log('Pendaftaran gagal: ' . $exception->getMessage());
                        $errors[] = 'Pendaftaran gagal. Silakan coba lagi.';
                    }
                } catch (Throwable $exception) {
                    error_log('Pendaftaran gagal: ' . $exception->getMessage());
                    $errors[] = 'Pendaftaran gagal. Silakan coba lagi.';
                }
            }
        }
    }
}

doc_head('Daftar', 'auth-page', ['assets/css/auth.css', 'assets/css/register.css']);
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
            <p class="auth-kicker">Satu akun untuk semuanya</p>
            <h1>Mulai dari katalog, lanjut ke top up.</h1>
            <p class="auth-brand__copy">Buat akun untuk menyimpan pesanan dan memberi penilaian pada game favoritmu.</p>
        </div>
        <ol class="auth-brand__meta auth-steps" aria-hidden="true">
            <li>Pilih game</li>
            <li>Isi ID</li>
            <li>Konfirmasi</li>
        </ol>
    </section>
    <section class="auth-panel">
        <div class="auth-card auth-card--wide">
            <p class="eyebrow">Akun baru</p>
            <h2>Daftar ke <?= e($siteName) ?></h2>
            <p class="auth-intro">Isi data di bawah, lalu masuk dengan email yang sama.</p>
            <?php foreach ($errors as $error): ?>
                <div class="form-error" role="alert"><?= e($error) ?></div>
            <?php endforeach; ?>
            <form class="form" action="<?= e(url('auth/register.php')) ?>" method="post">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="field field--full">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="Username" value="<?= e($username) ?>" minlength="3" maxlength="30" pattern="[A-Za-z0-9_]{3,30}" autocomplete="username" required>
                        <small>3–30 karakter: huruf, angka, atau garis bawah.</small>
                    </div>
                    <div class="field field--full">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="Email" value="<?= e($email) ?>" maxlength="150" autocomplete="email" required>
                    </div>
                    <div class="field">
                        <label for="pass">Password</label>
                        <input type="password" id="pass" name="Password" minlength="6" maxlength="72" autocomplete="new-password" required>
                    </div>
                    <div class="field">
                        <label for="pass2">Ulangi password</label>
                        <input type="password" id="pass2" name="Password2" minlength="6" maxlength="72" autocomplete="new-password" required>
                    </div>
                </div>
                <button class="btn btn--block" type="submit">Buat akun</button>
            </form>
            <p class="auth-footer">Sudah punya akun? <a href="<?= e(url('auth/login.php')) ?>">Masuk di sini</a></p>
        </div>
    </section>
</main>
<?php app_foot(false); ?>
