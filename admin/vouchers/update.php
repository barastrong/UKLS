<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/layout.php';
boot();
$admin = require_login('admin');
require_post_csrf();

$idRaw = field('id');
$voucherId = ctype_digit($idRaw) ? (int) $idRaw : 0;
if ($voucherId < 1) {
    flash('Voucher tidak ditemukan.', 'error');
    redirect('admin/vouchers/index.php');
}

$voucher = [
    'code' => strtoupper(field('code')),
    'discount_type' => field('discount_type', 'fixed'),
    'discount_value' => field('discount_value'),
    'max_discount' => field('max_discount'),
    'min_order' => field('min_order', '0'),
    'quota' => field('quota'),
    'starts_at' => field('starts_at'),
    'expires_at' => field('expires_at'),
    'is_active' => field('is_active', '0'),
];

try {
    $savedCode = run_in_transaction(static function () use ($voucher, $voucherId): string {
        $locked = row('SELECT id, used_count FROM vouchers WHERE id = ? LIMIT 1 FOR UPDATE', [$voucherId]);
        if (!$locked) {
            throw new RuntimeException('Voucher tidak ditemukan.');
        }
        $valid = voucher_input($voucher, (int) $locked['used_count']);
        exec_sql(
            'UPDATE vouchers
             SET code = ?, discount_type = ?, discount_value = ?, max_discount = ?, min_order = ?,
                 quota = ?, starts_at = ?, expires_at = ?, is_active = ?
             WHERE id = ?',
            [
                $valid['code'],
                $valid['discount_type'],
                number_format($valid['discount_value'], 2, '.', ''),
                $valid['max_discount'] !== null ? number_format($valid['max_discount'], 2, '.', '') : null,
                number_format($valid['min_order'], 2, '.', ''),
                $valid['quota'],
                $valid['starts_at'],
                $valid['expires_at'],
                $valid['is_active'],
                $voucherId,
            ]
        );
        return (string) $valid['code'];
    });
    audit_admin((int) $admin['id'], 'voucher.update', 'voucher', $voucherId, 'Memperbarui voucher #' . $voucherId . ' ("' . $savedCode . '").');
    flash('Voucher berhasil diperbarui.');
} catch (RuntimeException|mysqli_sql_exception $exception) {
    $message = (int) $exception->getCode() === 1062
        ? 'Kode voucher sudah digunakan.'
        : $exception->getMessage();
    flash($message, 'error');
}
redirect('admin/vouchers/index.php');
