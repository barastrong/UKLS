<?php
declare(strict_types=1);

require_once __DIR__ . '/../../layout.php';
boot();
require_login('admin');
require_post_csrf();

$idRaw = field('Id_TOPUP');
$orderId = ctype_digit($idRaw) ? (int) $idRaw : 0;
$status = field('status');
$statuses = order_statuses();

if ($orderId < 1) {
    flash('Pesanan tidak ditemukan.', 'error');
    redirect('Admin/Topup/index.php');
}
if (!array_key_exists($status, $statuses)) {
    flash('Status pesanan tidak valid.', 'error');
    redirect('Admin/Topup/index.php');
}
if (!row('SELECT ID_TOPUP FROM topup WHERE ID_TOPUP = ? LIMIT 1', [$orderId])) {
    flash('Pesanan tidak ditemukan.', 'error');
    redirect('Admin/Topup/index.php');
}

exec_sql('UPDATE topup SET status = ? WHERE ID_TOPUP = ?', [$status, $orderId]);
flash('Status pesanan #' . $orderId . ' disimpan: ' . $statuses[$status] . '.');
redirect('Admin/Topup/index.php');
