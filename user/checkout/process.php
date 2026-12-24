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

$variantRaw = field('variant_id');
$variantId = ctype_digit($variantRaw) && (int) $variantRaw > 0 ? (int) $variantRaw : null;
$checkoutUrl = $base . '/checkout/index.php?id=' . $productId . ($variantId !== null ? '&variant_id=' . $variantId : '');
if ($variantRaw !== '' && $variantId === null) {
    flash('Varian tidak ditemukan atau tidak aktif.', 'error');
    redirect($base . '/checkout/index.php?id=' . $productId);
}
if ($variantId !== null && !product_variant_find($productId, $variantId, true)) {
    flash('Varian tidak ditemukan atau tidak aktif.', 'error');
    redirect($base . '/checkout/index.php?id=' . $productId);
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
    redirect($checkoutUrl);
}
if (!ctype_digit($qtyRaw)) {
    flash('Jumlah pembelian harus berupa angka bulat.', 'error');
    redirect($checkoutUrl);
}
if (!array_key_exists($paymentMethod, payment_methods())) {
    flash('Pilih metode pembayaran yang tersedia.', 'error');
    redirect($checkoutUrl);
}

$accountPosted = isset($_POST['account']) && is_array($_POST['account']);
$accountValues = null;
$gameId = 0;
if ($accountPosted) {
    $accountValues = [];
    foreach ($_POST['account'] as $key => $value) {
        if (is_string($key) && is_scalar($value)) {
            $accountValues[$key] = trim((string) $value);
        }
    }
    $hasGameKey = false;
    foreach (product_account_fields($productId) as $fieldDefinition) {
        if ($fieldDefinition['field_key'] === 'game_id') {
            $hasGameKey = true;
            break;
        }
    }
    if (!$hasGameKey) {
        if (!ctype_digit($gameIdRaw) || (int) $gameIdRaw < 1) {
            flash('ID Game harus berupa angka bulat positif.', 'error');
            redirect($checkoutUrl);
        }
        $gameId = (int) $gameIdRaw;
    }
} else {
    if (!ctype_digit($gameIdRaw) || (int) $gameIdRaw < 1) {
        flash('ID Game harus berupa angka bulat positif.', 'error');
        redirect($checkoutUrl);
    }
    $gameId = (int) $gameIdRaw;
}

try {
    $orderId = place_order(
        $user !== null ? (int) $user['id'] : null,
        $productId,
        $gameId,
        (int) $qtyRaw,
        $email,
        $paymentMethod,
        $voucherCode,
        $variantId,
        $accountValues
    );
    $_SESSION['last_order'] = $orderId;
    $_SESSION['last_order_guest'] = $user === null;
    flash('Pesanan berhasil dibuat.');
    redirect($base . '/checkout/success.php');
} catch (RuntimeException $exception) {
    flash($exception->getMessage(), 'error');
    redirect($checkoutUrl);
} catch (mysqli_sql_exception $exception) {
    flash('Pesanan gagal disimpan. Silakan coba lagi.', 'error');
    redirect($checkoutUrl);
}
