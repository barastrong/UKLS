<?php
declare(strict_types=1);

$requiredLevel = $requiredLevel ?? 'user';
require_once __DIR__ . '/../../layout.php';
boot();
$user = require_login($requiredLevel);
require_post_csrf();

$base = $user['level'] === 'admin' ? 'Admin' : 'User';
$idRaw = field('Id_TOPUP');
$orderId = ctype_digit($idRaw) ? (int) $idRaw : 0;

if ($orderId < 1) {
    flash('Pesanan tidak ditemukan.', 'error');
    redirect($base . '/Topup/index.php');
}
$deleted = delete_order_with_proof($orderId, $user);
if ($deleted) {
    if ((int) ($_SESSION['last_order'] ?? 0) === $orderId) {
        unset($_SESSION['last_order'], $_SESSION['last_order_guest']);
    }
    flash('Pesanan berhasil dihapus.');
} else {
    flash('Pesanan tidak ditemukan.', 'error');
}
redirect($base . '/Topup/index.php');
