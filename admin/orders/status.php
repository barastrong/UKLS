<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/layout.php';
boot();
$admin = require_login('admin');
require_post_csrf();

$idRaw = field('Id_TOPUP');
$orderId = ctype_digit($idRaw) ? (int) $idRaw : 0;
$status = field('status');
$note = field('note');
$statuses = order_statuses();

if ($orderId < 1) {
    flash('Pesanan tidak ditemukan.', 'error');
    redirect('admin/orders/index.php');
}
expire_stale_orders();
if (!array_key_exists($status, $statuses)) {
    flash('Status pesanan tidak valid.', 'error');
    redirect('admin/orders/index.php');
}
$result = transition_order_status($orderId, $status, 'admin', (int) $admin['id'], $note);
if ($result['ok'] ?? false) {
    audit_admin((int) $admin['id'], 'order.status', 'order', $orderId, 'Mengubah status pesanan #' . $orderId . ' menjadi "' . $statuses[$status] . '".');
    send_order_status_email($orderId);
    flash('Status pesanan #' . $orderId . ' disimpan: ' . $statuses[$status] . '.');
} else {
    flash(order_transition_error_message((string) ($result['reason'] ?? '')), 'error');
}
redirect('admin/orders/index.php');
