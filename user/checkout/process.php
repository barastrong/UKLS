<?php
declare(strict_types=1);

$requiredLevel = $requiredLevel ?? 'user';
require_once __DIR__ . '/../../app/layout.php';
boot();
$user = $requiredLevel === 'admin' ? require_login('admin') : current_user();
require_post_csrf();

$base = $user && $user['level'] === 'admin' ? 'admin' : 'user';
$idRaw = field('id_produk');
$productId = ctype_digit($idRaw) ? (int) $idRaw : 0;

if ($productId < 1) {
    flash('Produk tidak ditemukan.', 'error');
    redirect($base . '/catalog.php');
}

$product = row('SELECT ID_PIC FROM images WHERE ID_PIC = ? LIMIT 1', [$productId]);
if (!$product) {
    flash('Produk tidak ditemukan.', 'error');
    redirect($base . '/catalog.php');
}

$gameIdRaw = field('Id_Game');
$qtyRaw = field('jumlah');
$email = field('email');
$paymentMethod = field('metode');
$voucherCode = field('voucher');
if ($email === '') {
    $email = $user['email'] ?? '';
}
if ($user === null && $email === '') {
    flash('Email wajib diisi untuk pesanan tanpa akun.', 'error');
    redirect($base . '/checkout/index.php?id=' . $productId);
}

if (!ctype_digit($gameIdRaw)) {
    flash('ID Game harus berupa angka bulat positif.', 'error');
    redirect($base . '/checkout/index.php?id=' . $productId);
}
if (!ctype_digit($qtyRaw)) {
    flash('Jumlah pembelian harus berupa angka bulat.', 'error');
    redirect($base . '/checkout/index.php?id=' . $productId);
}

if (!array_key_exists($paymentMethod, payment_methods())) {
    flash('Pilih metode pembayaran yang tersedia.', 'error');
    redirect($base . '/checkout/index.php?id=' . $productId);
}

try {
    $orderId = place_order($user !== null ? (int) $user['id'] : null, $productId, (int) $gameIdRaw, (int) $qtyRaw, $email, $paymentMethod, $voucherCode);
    $_SESSION['last_order'] = $orderId;
    $_SESSION['last_order_guest'] = $user === null;
    flash('Pesanan berhasil dibuat.');
    redirect($base . '/checkout/success.php');
} catch (RuntimeException $exception) {
    flash($exception->getMessage(), 'error');
    redirect($base . '/checkout/index.php?id=' . $productId);
} catch (mysqli_sql_exception $exception) {
    flash('Pesanan gagal disimpan. Silakan coba lagi.', 'error');
    redirect($base . '/checkout/index.php?id=' . $productId);
}
