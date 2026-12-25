<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/layout.php';
boot();
$user = require_login('admin');
require_post_csrf();

$idRaw = field('Id_TOPUP');
$orderId = ctype_digit($idRaw) ? (int) $idRaw : 0;

if ($orderId < 1) {
    flash('Pesanan tidak ditemukan.', 'error');
    redirect('admin/orders/index.php');
}
$deleted = delete_order_with_proof($orderId, $user);
if ($deleted) {
    audit_admin((int) $user['id'], 'order.delete', 'order', $orderId, 'Menghapus pesanan #' . $orderId . '.');
}
if ($deleted && (int) ($_SESSION['last_order'] ?? 0) === $orderId) {
    unset($_SESSION['last_order'], $_SESSION['last_order_guest']);
}
flash($deleted ? 'Pesanan berhasil dihapus.' : 'Pesanan tidak ditemukan.', $deleted ? 'ok' : 'error');
redirect('admin/orders/index.php');
