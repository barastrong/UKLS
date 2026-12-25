<?php
declare(strict_types=1);

$requiredLevel = $requiredLevel ?? 'user';
require_once __DIR__ . '/../app/layout.php';
boot();
$user = require_login($requiredLevel);
$style = $style ?? 'assets/css/user/profile.css';
$base = $user['level'] === 'admin' ? 'admin' : 'user';

$error = '';
$values = [
    'username' => $user['username'],
    'email' => $user['email'],
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_post_csrf();
    $values['username'] = field('username');
    $values['email'] = normalize_email(field('email'));
    $currentPassword = isset($_POST['current_password']) && is_string($_POST['current_password']) ? $_POST['current_password'] : '';
    $newPassword = isset($_POST['new_password']) && is_string($_POST['new_password']) ? $_POST['new_password'] : '';
    $confirmPassword = isset($_POST['confirm_password']) && is_string($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
    $wantsPassword = $currentPassword !== '' || $newPassword !== '' || $confirmPassword !== '';

    try {
        if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $values['username'])) {
            throw new RuntimeException('Username harus 3–30 karakter dan hanya memakai huruf, angka, atau garis bawah.');
        }
        if (text_len($values['username']) > 255) {
            throw new RuntimeException('Username terlalu panjang.');
        }
        if ($values['email'] !== '' && (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || text_len($values['email']) > 150)) {
            throw new RuntimeException('Format email tidak valid atau lebih dari 150 karakter.');
        }
        $storedEmail = normalize_email((string) $user['email']);
        if ($storedEmail !== '' && $values['email'] === '') {
            throw new RuntimeException('Email yang sudah terdaftar tidak dapat dikosongkan.');
        }
        $emailChanged = $values['email'] !== $storedEmail;

        $duplicate = row(
            'SELECT ID FROM pengguna WHERE Username = ? AND ID <> ? LIMIT 1',
            [$values['username'], (int) $user['id']]
        );
        if ($duplicate) {
            throw new RuntimeException('Username sudah dipakai akun lain.');
        }
        if ($values['email'] !== '') {
            $duplicateEmail = row(
                'SELECT ID FROM pengguna WHERE Email = ? AND ID <> ? LIMIT 1',
                [$values['email'], (int) $user['id']]
            );
            if ($duplicateEmail) {
                throw new RuntimeException('Email sudah dipakai akun lain.');
            }
        }

        $newHash = null;
        if ($emailChanged || $wantsPassword) {
            if ($currentPassword === '') {
                throw new RuntimeException('Masukkan kata sandi saat ini untuk mengubah email atau kata sandi.');
            }
            $passwordRow = row('SELECT Password FROM pengguna WHERE ID = ? LIMIT 1', [(int) $user['id']]);
            $storedHash = (string) ($passwordRow['Password'] ?? '');
            if ($storedHash === '' || !password_verify($currentPassword, $storedHash)) {
                throw new RuntimeException('Kata sandi saat ini tidak sesuai.');
            }
        }
        if ($wantsPassword) {
            if (text_len($newPassword) < 6) {
                throw new RuntimeException('Kata sandi baru minimal 6 karakter.');
            }
            if (strlen($newPassword) > 72) {
                throw new RuntimeException('Kata sandi baru maksimal 72 byte.');
            }
            if ($newPassword !== $confirmPassword) {
                throw new RuntimeException('Konfirmasi kata sandi baru tidak cocok.');
            }
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            if (!is_string($newHash)) {
                throw new RuntimeException('Kata sandi baru gagal diproses.');
            }
        }

        $accountId = (int) $user['id'];
        $emailValue = $values['email'] === '' ? null : $values['email'];
        if ($emailChanged) {
            $rawToken = run_in_transaction(
                static function () use ($accountId, $values, $emailValue, $newHash): string {
                    if ($newHash !== null) {
                        exec_sql(
                            'UPDATE pengguna
                             SET Username = ?, Email = ?, Password = ?, email_verified_at = NULL, auth_version = auth_version + 1
                             WHERE ID = ?',
                            [$values['username'], $emailValue, $newHash, $accountId]
                        );
                    } else {
                        exec_sql(
                            'UPDATE pengguna
                             SET Username = ?, Email = ?, email_verified_at = NULL, auth_version = auth_version + 1
                             WHERE ID = ?',
                            [$values['username'], $emailValue, $accountId]
                        );
                    }
                    auth_tokens_invalidate_user($accountId);
                    return auth_token_issue($accountId, 'verify_email', (string) $emailValue);
                }
            );
            $sent = send_verification_email((string) $emailValue, $rawToken);
            $_SESSION = [];
            session_regenerate_id(true);
            flash(
                $sent
                    ? 'Email berhasil diperbarui. Kami telah mengirim tautan verifikasi ke alamat baru. Silakan verifikasi lalu masuk kembali.'
                    : 'Email berhasil diperbarui, tetapi email verifikasi belum dapat dikirim. Silakan masuk lalu kirim ulang dari halaman verifikasi.',
                $sent ? 'ok' : 'error'
            );
            redirect('auth/login.php');
        }

        if ($newHash !== null) {
            $newVersion = run_in_transaction(
                static function () use ($accountId, $values, $emailValue, $newHash): int {
                    exec_sql(
                        'UPDATE pengguna
                         SET Username = ?, Email = ?, Password = ?, auth_version = auth_version + 1
                         WHERE ID = ?',
                        [$values['username'], $emailValue, $newHash, $accountId]
                    );
                    auth_tokens_invalidate_user($accountId);
                    $versionRow = row('SELECT auth_version FROM pengguna WHERE ID = ? LIMIT 1', [$accountId]);
                    if ($versionRow === null) {
                        throw new RuntimeException('Akun tidak ditemukan.');
                    }
                    return (int) $versionRow['auth_version'];
                }
            );
            authenticate_session($accountId, $newVersion);
            flash('Profil dan kata sandi berhasil diperbarui.');
        } else {
            exec_sql(
                'UPDATE pengguna SET Username = ?, Email = ? WHERE ID = ?',
                [$values['username'], $emailValue, $accountId]
            );
            flash('Profil berhasil diperbarui.');
        }
        redirect($base . '/profile.php');
    } catch (mysqli_sql_exception $exception) {
        if ((int) $exception->getCode() === 1062) {
            $error = 'Username atau email sudah dipakai akun lain.';
        } else {
            error_log('Pembaruan profil gagal: ' . $exception->getMessage());
            $error = 'Profil gagal diperbarui. Silakan coba lagi.';
        }
    } catch (RuntimeException $exception) {
        $error = $exception->getMessage();
    } catch (Throwable $exception) {
        error_log('Pembaruan profil gagal: ' . $exception->getMessage());
        $error = 'Profil gagal diperbarui. Silakan coba lagi.';
    }
}

doc_head('Profil', '', [$style]);
app_nav('profile');
?>
<main class="site-main">
    <div class="wrap">
        <section class="page-head">
            <div>
                <p class="eyebrow">Akun</p>
                <h1>Profil kamu.</h1>
                <p>Perbarui informasi akun dan kata sandi yang dipakai untuk masuk ke <?= e(site_setting('site_name', 'UKLS')) ?>.</p>
            </div>
            <div class="page-head__actions">
                <span class="badge <?= $user['level'] === 'admin' ? 'badge--admin' : 'badge--user' ?>"><?= e($user['level']) ?></span>
            </div>
        </section>
        <?= flash_html() ?>

        <div class="profile-layout">
            <aside class="profile-card" aria-label="Ringkasan akun">
                <div class="profile-card__top">
                    <span class="profile-avatar" aria-hidden="true"><?= e(initial((string) $user['username'])) ?></span>
                    <div>
                        <h2><?= e($user['username']) ?></h2>
                        <p><?= $user['email'] !== '' ? e($user['email']) : 'Email belum diisi' ?></p>
                    </div>
                </div>
                <dl class="profile-meta">
                    <div>
                        <dt>Peran</dt>
                        <dd><?= $user['level'] === 'admin' ? 'Administrator' : 'Pengguna' ?></dd>
                    </div>
                    <div>
                        <dt>ID akun</dt>
                        <dd class="cell-mono">#<?= (int) $user['id'] ?></dd>
                    </div>
                    <div>
                        <dt>Verifikasi</dt>
                        <dd><span class="badge <?= $user['email_verified'] ? 'badge--selesai' : 'badge--pending' ?>"><?= $user['email_verified'] ? 'Terverifikasi' : 'Belum terverifikasi' ?></span></dd>
                    </div>
                    <div>
                        <dt>Terdaftar</dt>
                        <dd><?= e(tgl($user['joined'])) ?></dd>
                    </div>
                </dl>
                <p class="profile-note">Email dipakai untuk verifikasi dan pemulihan akun. Mengubah email atau kata sandi memerlukan konfirmasi kata sandi saat ini.</p>
            </aside>

            <form class="form-section profile-form" action="<?= e(url($base . '/profile.php')) ?>" method="post">
                <?= csrf_field() ?>
                <div class="form-section__head">
                    <h2>Informasi akun</h2>
                    <p>Email harus unik dan tidak dapat dikosongkan bila sudah terdaftar. Mengubah email mengirim verifikasi ke alamat baru dan mengakhiri semua sesi.</p>
                </div>
                <?php if ($error !== ''): ?>
                    <p class="form-error" role="alert"><?= e($error) ?></p>
                <?php endif; ?>
                <div class="form-grid">
                    <div class="field">
                        <label for="username">Username</label>
                        <input id="username" name="username" type="text" value="<?= e($values['username']) ?>" minlength="3" maxlength="30" pattern="[A-Za-z0-9_]{3,30}" autocomplete="username" required>
                        <small>3–30 karakter: huruf, angka, atau garis bawah.</small>
                    </div>
                    <div class="field">
                        <label for="email">Email</label>
                        <input id="email" name="email" type="email" value="<?= e($values['email']) ?>" maxlength="150" autocomplete="email"<?= $user['email'] !== '' ? ' required' : '' ?>>
                        <small>Akun lama tanpa email dapat mengisi alamatnya di sini.</small>
                    </div>
                    <div class="field field--full">
                        <label for="current_password">Kata sandi saat ini</label>
                        <input id="current_password" name="current_password" type="password" autocomplete="current-password">
                        <small>Wajib untuk mengubah email atau mengganti kata sandi.</small>
                    </div>
                </div>

                <div class="section-block">
                    <h3>Ubah kata sandi</h3>
                    <p class="form-hint">Opsional. Isi kedua kolom di bawah dan kata sandi saat ini di atas hanya jika ingin mengganti kata sandi. Semua sesi lain akan dikeluarkan.</p>
                    <div class="form-grid">
                        <div class="field">
                            <label for="new_password">Kata sandi baru</label>
                            <input id="new_password" name="new_password" type="password" minlength="6" maxlength="72" autocomplete="new-password">
                        </div>
                        <div class="field">
                            <label for="confirm_password">Ulangi kata sandi baru</label>
                            <input id="confirm_password" name="confirm_password" type="password" minlength="6" maxlength="72" autocomplete="new-password">
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <button class="btn btn--accent" type="submit">Simpan perubahan</button>
                    <a class="btn btn--ghost" href="<?= e(url($base . '/catalog.php')) ?>">Kembali ke katalog</a>
                </div>
            </form>
        </div>
    </div>
</main>
<?php app_foot(); ?>
