<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/layout.php';
boot();
$admin = require_login('admin');
$style = 'assets/css/admin/users.css';

$idRaw = field('id', '', $_GET);
$accountId = ctype_digit($idRaw) ? (int) $idRaw : 0;
$account = $accountId > 0
    ? row('SELECT ID, Username, Email, Level, Tanggal_Register, email_verified_at FROM pengguna WHERE ID = ? LIMIT 1', [$accountId])
    : null;

if (!$account) {
    flash('Pengguna tidak ditemukan.', 'error');
    redirect('admin/users/index.php');
}

$isSelf = (int) $account['ID'] === (int) $admin['id'];
$level = (string) ($account['Level'] ?? '');
if ($isSelf) {
    $level = 'admin';
}

doc_head('Edit pengguna', '', [$style]);
app_nav('users');
?>
<main class="site-main">
    <div class="wrap">
        <a class="backlink" href="<?= e(url('admin/users/index.php')) ?>">&larr; Kembali ke daftar pengguna</a>
        <section class="page-head">
            <div>
                <p class="eyebrow">Edit akun #<?= (int) $account['ID'] ?></p>
                <h1><?= e($account['Username']) ?>.</h1>
                <p>Perbarui identitas, level, atau kata sandi akun. Perubahan email, level, atau kata sandi memerlukan konfirmasi kata sandi Anda.</p>
            </div>
            <div class="page-head__actions">
                <span class="badge <?= $account['email_verified_at'] !== null ? 'badge--selesai' : 'badge--pending' ?>"><?= $account['email_verified_at'] !== null ? 'Terverifikasi' : 'Belum terverifikasi' ?></span>
                <span class="badge <?= $level === 'admin' ? 'badge--admin' : 'badge--user' ?>"><?= e($level !== '' ? $level : 'user') ?></span>
                <?php if ($isSelf): ?>
                    <span class="badge badge--muted">Akun Anda</span>
                <?php endif; ?>
            </div>
        </section>
        <?= flash_html() ?>

        <div class="user-form-wrap">
            <form class="form-section" action="<?= e(url('admin/users/update.php')) ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $account['ID'] ?>">
                <div class="form-section__head">
                    <h2>Informasi akun</h2>
                    <p>Username dan email harus unik. Mengubah email menandai akun belum terverifikasi, mengakhiri semua sesi, dan mengirim tautan verifikasi baru.</p>
                </div>
                <div class="form-grid">
                    <div class="field">
                        <label for="username">Username</label>
                        <input id="username" name="username" type="text" value="<?= e($account['Username']) ?>" minlength="3" maxlength="30" pattern="[A-Za-z0-9_]{3,30}" autocomplete="off" required>
                        <small>3–30 karakter: huruf, angka, atau garis bawah.</small>
                    </div>
                    <div class="field">
                        <label for="email">Email</label>
                        <input id="email" name="email" type="email" value="<?= e($account['Email'] ?? '') ?>" maxlength="150" autocomplete="off"<?= (string) ($account['Email'] ?? '') !== '' ? ' required' : '' ?>>
                        <small><?= (string) ($account['Email'] ?? '') !== '' ? 'Email tidak dapat dikosongkan.' : 'Akun lama tanpa email dapat diisi alamat email baru.' ?></small>
                    </div>
                    <div class="field">
                        <label for="level">Level</label>
                        <?php if ($isSelf): ?>
                            <select id="level" disabled>
                                <option value="admin" selected>Admin</option>
                            </select>
                            <input type="hidden" name="level" value="admin">
                            <small>Level akun sendiri tidak dapat diturunkan.</small>
                        <?php else: ?>
                            <select id="level" name="level" required>
                                <option value="user"<?= $level !== 'admin' ? ' selected' : '' ?>>User</option>
                                <option value="admin"<?= $level === 'admin' ? ' selected' : '' ?>>Admin</option>
                            </select>
                            <small>Admin dapat mengelola produk, pesanan, dan pengguna.</small>
                        <?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="password">Kata sandi baru</label>
                        <input id="password" name="password" type="password" minlength="6" maxlength="72" autocomplete="new-password">
                        <small>Kosongkan jika kata sandi tidak diubah. Minimal 6 karakter.</small>
                    </div>
                    <div class="field field--full">
                        <label for="current_password">Kata sandi Anda saat ini</label>
                        <input id="current_password" name="current_password" type="password" autocomplete="current-password">
                        <small>Wajib diisi untuk mengubah email, level, atau kata sandi pengguna.</small>
                    </div>
                </div>
                <div class="form-actions">
                    <button class="btn btn--accent" type="submit">Simpan perubahan</button>
                    <a class="btn btn--ghost" href="<?= e(url('admin/users/index.php')) ?>">Batal</a>
                </div>
            </form>
        </div>
    </div>
</main>
<?php app_foot(); ?>
