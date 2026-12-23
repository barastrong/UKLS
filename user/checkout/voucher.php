<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
boot();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$respond = static function (int $status, array $payload): never {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
};

if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'POST'], true)) {
    $respond(405, ['ok' => false, 'message' => 'Metode tidak diizinkan.']);
}

$source = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
try {
    $idRaw = field('id_produk', '', $source);
    $productId = ctype_digit($idRaw) ? (int) $idRaw : 0;
    $product = $productId > 0 ? row('SELECT ID_PIC, Price FROM images WHERE ID_PIC = ? LIMIT 1', [$productId]) : null;
    if (!$product) {
        $respond(422, ['ok' => false, 'message' => 'Produk tidak ditemukan.']);
    }
    $qtyRaw = field('jumlah', '', $source);
    if (!ctype_digit($qtyRaw) || (int) $qtyRaw < 1 || (int) $qtyRaw > 99) {
        $respond(422, ['ok' => false, 'message' => 'Jumlah pembelian harus antara 1 dan 99.']);
    }
    $qty = (int) $qtyRaw;
    $subtotal = round((float) $product['Price'] * $qty, 2);
    if ($subtotal > 99999999.99) {
        $respond(422, ['ok' => false, 'message' => 'Total pesanan melebihi batas harga.']);
    }
    $code = voucher_code_input(field('voucher', '', $source));
    $discount = 0.0;
    if ($code !== '') {
        $voucher = resolve_voucher($code, $subtotal);
        $code = $voucher['code'];
        $discount = $voucher['discount'];
    }
    $total = round($subtotal - $discount, 2);
    $respond(200, [
        'ok' => true,
        'code' => $code,
        'subtotal' => $subtotal,
        'discount' => $discount,
        'total' => $total,
        'subtotal_formatted' => rupiah($subtotal),
        'discount_formatted' => rupiah($discount),
        'total_formatted' => rupiah($total),
    ]);
} catch (RuntimeException $exception) {
    $respond(422, ['ok' => false, 'message' => $exception->getMessage()]);
} catch (mysqli_sql_exception $exception) {
    $respond(500, ['ok' => false, 'message' => 'Voucher gagal diperiksa. Silakan coba lagi.']);
}
