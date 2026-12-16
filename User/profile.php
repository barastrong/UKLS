<?php
declare(strict_types=1);

$requiredLevel = $requiredLevel ?? 'user';
require_once __DIR__ . '/../layout.php';
boot();
$user = require_login($requiredLevel);
$style = $style ?? 'User/profile.css';
$base = $user['level'] === 'admin' ? 'Admin' : 'User';

$error = '';
$values = [
    'username' => $user['username'],
    'email' => $user['email'],
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_post_csrf();
    $values['username'] = field('username');
    $values['email'] = field('email');
    $currentPassword = (string) ($_POST['current_password'] ?? '');
    $newPassword = (string) ($_POST['new_password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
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
        if ($wantsPassword) {
            $passwordRow = row('SELECT Password FROM pengguna WHERE ID = ? LIMIT 1', [(int) $user['id']]);
            $storedHash = (string) ($passwordRow['Password'] ?? '');
            $currentOk = false;
            if ($storedHash !== '') {
                if (password_get_info($storedHash)['algoName'] !== 'unknown' && password_verify($currentPassword, $storedHash)) {
                    $currentOk = true;
                } elseif (hash_equals($storedHash, $currentPassword)) {
                    $currentOk = true;
                }
            }
            if (!$currentOk) {
                throw new RuntimeException('Kata sandi saat ini tidak sesuai.');
            }
            if (text_len($newPassword) < 6) {
                throw new RuntimeException('Kata sandi baru minimal 6 karakter.');
            }
            if (text_len($newPassword) > 72) {
                throw new RuntimeException('Kata sandi baru maksimal 72 karakter.');
            }
            if ($newPassword !== $confirmPassword) {
                throw new RuntimeException('Konfirmasi kata sandi baru tidak cocok.');
            }
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        $emailValue = $values['email'] === '' ? null : $values['email'];
        if ($newHash !== null) {
            exec_sql(
                'UPDATE pengguna SET Username = ?, Email = ?, Password = ? WHERE ID = ?',
                [$values['username'], $emailValue, $newHash, (int) $user['id']]
            );
            session_regenerate_id(true);
            flash('Profil dan kata sandi berhasil diperbarui.');
        } else {
            exec_sql(
                'UPDATE pengguna SET Username = ?, Email = ? WHERE ID = ?',
                [$values['username'], $emailValue, (int) $user['id']]
            );
            flash('Profil berhasil diperbarui.');
        }
        redirect($base . '/profile.php');
    } catch (RuntimeException $exception) {
        $error = $exception->getMessage();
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
                <p>Perbarui informasi akun dan kata sandi yang dipakai untuk masuk ke UKLS.</p>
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
                        <dt>Terdaftar</dt>
                        <dd><?= e(tgl($user['joined'])) ?></dd>
                    </div>
                </dl>
                <p class="profile-note">Username dan email dipakai untuk mengenali akun dan menghubungimu terkait pesanan.</p>
            </aside>

            <form class="form-section profile-form" action="<?= e(url($base . '/profile.php')) ?>" method="post">
                <?= csrf_field() ?>
                <div class="form-section__head">
                    <h2>Informasi akun</h2>
                    <p>Kosongkan email bila akun lama belum memilikinya. Email harus unik jika diisi.</p>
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
                        <input id="email" name="email" type="email" value="<?= e($values['email']) ?>" maxlength="150" autocomplete="email">
                        <small>Boleh dikosongkan untuk akun lama.</small>
                    </div>
                </div>

                <div class="section-block">
                    <h3>Ubah kata sandi</h3>
                    <p class="form-hint">Opsional. Isi ketiga kolom di bawah hanya jika ingin mengganti kata sandi.</p>
                    <div class="form-grid">
                        <div class="field field--full">
                            <label for="current_password">Kata sandi saat ini</label>
                            <input id="current_password" name="current_password" type="password" autocomplete="current-password">
                        </div>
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
                    <a class="btn btn--ghost" href="<?= e(url($base . '/nextpage.php')) ?>">Kembali ke katalog</a>
                </div>
            </form>
        </div>
    </div>
</main>
<?php app_foot(); ?>
