<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/report_query.php';
boot();
require_login('admin');

try {
    $filters = report_filters($_GET);
} catch (RuntimeException $exception) {
    http_response_code(422);
    header('Content-Type: text/plain; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo $exception->getMessage();
    exit;
}

$orders = report_rows($filters);
$statuses = order_statuses();

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="laporan-penjualan-' . date('Ymd-His') . '.csv"');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

$output = fopen('php://output', 'wb');
if ($output === false) {
    exit;
}
fwrite($output, "\xEF\xBB\xBF");
fputcsv($output, [
    'ID Pesanan',
    'Invoice',
    'Tanggal',
    'Produk',
    'Paket',
    'Pelanggan',
    'Email',
    'ID Game',
    'Jumlah',
    'Metode Pembayaran',
    'Voucher',
    'Subtotal',
    'Diskon',
    'Total',
    'Status',
], ',', '"', '');

foreach ($orders as $order) {
    $statusKey = order_status_key($order['status'] ?? null);
    $username = trim((string) ($order['Username'] ?? ''));
    $isGuest = $order['account_id'] === null;
    $customer = $isGuest
        ? 'Tamu'
        : ($username !== '' ? $username : 'Pengguna #' . (int) $order['account_id']);
    $subtotal = order_subtotal($order);
    $discount = order_discount_amount($order);

    $line = [
        (string) (int) $order['ID_TOPUP'],
        (string) ($order['invoice_code'] ?? ''),
        (string) ($order['Tanggal_Pembelian'] ?? ''),
        (string) ($order['Nama'] ?? ''),
        order_variant_label($order),
        $customer,
        (string) ($order['Email'] ?? ''),
        (string) $order['User_ID'],
        (string) ($order['Quantity'] ?? ''),
        payment_method_label($order['payment_method'] ?? null),
        (string) ($order['voucher_code'] ?? ''),
        number_format($subtotal, 2, '.', ''),
        number_format($discount, 2, '.', ''),
        number_format((float) ($order['Price'] ?? 0), 2, '.', ''),
        $statuses[$statusKey] ?? order_status_label($statusKey),
    ];
    fputcsv($output, array_map('report_csv_safe', $line), ',', '"', '');
}
fclose($output);
