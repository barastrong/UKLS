<?php
declare(strict_types=1);

require_once __DIR__ . '/../../layout.php';
boot();
require_login('admin');
require_post_csrf();

$idRaw = field('Id_TOPUP');
$orderId = ctype_digit($idRaw) ? (int) $idRaw : 0;

if ($orderId < 1) {
    flash('Pesanan tidak ditemukan.', 'error');
    redirect('Admin/Topup/index.php');
}

$deleted = exec_sql('DELETE FROM topup WHERE ID_TOPUP = ?', [$orderId]);
flash($deleted > 0 ? 'Pesanan berhasil dihapus.' : 'Pesanan tidak ditemukan.', $deleted > 0 ? 'ok' : 'error');
redirect('Admin/Topup/index.php');
