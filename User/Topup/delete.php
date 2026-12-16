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

$deleted = exec_sql(
    'DELETE FROM topup WHERE ID_TOPUP = ? AND ID = ?',
    [$orderId, (int) $user['id']]
);

if ($deleted > 0) {
    if ((int) ($_SESSION['last_order'] ?? 0) === $orderId) {
        unset($_SESSION['last_order']);
    }
    flash('Pesanan berhasil dihapus.');
} else {
    flash('Pesanan tidak ditemukan.', 'error');
}

redirect($base . '/Topup/index.php');
