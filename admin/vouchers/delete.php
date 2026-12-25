<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/layout.php';
boot();
$admin = require_login('admin');
require_post_csrf();

$idRaw = field('id');
$voucherId = ctype_digit($idRaw) ? (int) $idRaw : 0;
$voucher = $voucherId > 0
    ? row('SELECT id, code, used_count FROM vouchers WHERE id = ? LIMIT 1', [$voucherId])
    : null;
if (!$voucher) {
    flash('Voucher tidak ditemukan.', 'error');
    redirect('admin/vouchers/index.php');
}
if ((int) $voucher['used_count'] > 0) {
    flash('Voucher yang sudah pernah dipakai tidak dapat dihapus. Nonaktifkan voucher ini sebagai gantinya.', 'error');
    redirect('admin/vouchers/index.php');
}

try {
    exec_sql('DELETE FROM vouchers WHERE id = ?', [$voucherId]);
    audit_admin((int) $admin['id'], 'voucher.delete', 'voucher', $voucherId, 'Menghapus voucher "' . (string) $voucher['code'] . '" (#' . $voucherId . ').');
    flash('Voucher berhasil dihapus.');
} catch (mysqli_sql_exception $exception) {
    flash('Voucher masih dirujuk pesanan sehingga tidak dapat dihapus. Nonaktifkan voucher ini sebagai gantinya.', 'error');
}
redirect('admin/vouchers/index.php');
