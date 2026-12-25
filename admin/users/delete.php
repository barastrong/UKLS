<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/layout.php';
boot();
$admin = require_login('admin');
require_post_csrf();

$idRaw = field('id');
$accountId = ctype_digit($idRaw) ? (int) $idRaw : 0;
if ($accountId < 1) {
    flash('Pengguna tidak ditemukan.', 'error');
    redirect('admin/users/index.php');
}
if ($accountId === (int) $admin['id']) {
    flash('Anda tidak dapat menghapus akun sendiri.', 'error');
    redirect('admin/users/index.php');
}
$account = row('SELECT ID, Username FROM pengguna WHERE ID = ? LIMIT 1', [$accountId]);
if (!$account) {
    flash('Pengguna tidak ditemukan.', 'error');
    redirect('admin/users/index.php');
}

try {
    exec_sql('DELETE FROM pengguna WHERE ID = ?', [$accountId]);
    audit_admin(
        (int) $admin['id'],
        'user.delete',
        'user',
        $accountId,
        'Menghapus pengguna "' . (string) $account['Username'] . '" (#' . $accountId . ').'
    );
    flash('Pengguna "' . $account['Username'] . '" berhasil dihapus.');
} catch (mysqli_sql_exception $exception) {
    flash('Pengguna tidak dapat dihapus karena masih memiliki pesanan atau penilaian.', 'error');
}
redirect('admin/users/index.php');
