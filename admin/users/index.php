<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/layout.php';
boot();
$admin = require_login('admin');
$style = 'assets/css/admin/users.css';

$users = rows(
    'SELECT ID, Username, Email, Level, Tanggal_Register
     FROM pengguna
     ORDER BY ID ASC'
);
$adminCount = 0;
foreach ($users as $account) {
    if (($account['Level'] ?? '') === 'admin') {
        $adminCount++;
    }
}

doc_head('Kelola pengguna', '', [$style]);
app_nav('users');
?>
<main class="site-main">
    <div class="wrap">
        <section class="page-head">
            <div>
                <p class="eyebrow">Manajemen akses</p>
                <h1>Pengguna.</h1>
                <p>Kelola akun yang bisa masuk ke <?= e(site_setting('site_name', 'UKLS')) ?>. Kata sandi tidak pernah ditampilkan di daftar ini.</p>
            </div>
            <div class="page-head__actions">
                <div class="user-chips">
                    <span><strong><?= count($users) ?></strong> akun</span>
                    <span><strong><?= $adminCount ?></strong> admin</span>
                </div>
            </div>
        </section>
        <?= flash_html() ?>

        <?php if ($users === []): ?>
            <section class="empty-state">
                <h2>Belum ada pengguna</h2>
                <p>Akun yang terdaftar akan muncul di halaman ini.</p>
            </section>
        <?php else: ?>
            <section class="table-card">
                <div class="table-wrap">
                    <table class="data-table data-table--users">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Pengguna</th>
                                <th>Level</th>
                                <th>Terdaftar</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $account): ?>
                                <?php
                                $accountId = (int) $account['ID'];
                                $isSelf = $accountId === (int) $admin['id'];
                                $level = (string) ($account['Level'] ?? '');
                                $email = (string) ($account['Email'] ?? '');
                                ?>
                                <tr>
                                    <td class="cell-mono">#<?= $accountId ?></td>
                                    <td>
                                        <div class="table-user">
                                            <span class="avatar" aria-hidden="true"><?= e(initial((string) $account['Username'])) ?></span>
                                            <div>
                                                <strong><?= e($account['Username']) ?></strong>
                                                <small><?= $email !== '' ? e($email) : 'Email belum diisi' ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge <?= $level === 'admin' ? 'badge--admin' : 'badge--user' ?>"><?= e($level !== '' ? $level : 'user') ?></span>
                                        <?php if ($isSelf): ?>
                                            <span class="badge badge--muted">Akun Anda</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="cell-muted"><?= e(tgl($account['Tanggal_Register'] ?? null)) ?></td>
                                    <td>
                                        <div class="row-actions">
                                            <a class="btn btn--ghost btn--sm" href="<?= e(url('admin/users/edit.php?id=' . $accountId)) ?>">Edit</a>
                                            <?php if (!$isSelf): ?>
                                                <form class="inline-form" action="<?= e(url('admin/users/delete.php')) ?>" method="post">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="id" value="<?= $accountId ?>">
                                                    <button class="btn btn--danger" type="submit">Hapus</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="table-foot">Akun yang masih memiliki pesanan atau penilaian tidak dapat dihapus sampai datanya dibersihkan.</p>
            </section>
        <?php endif; ?>
    </div>
</main>
<?php app_foot(); ?>
