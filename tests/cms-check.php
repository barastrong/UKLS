<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../koneksi.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$statuses = order_statuses();
check(order_status_key('bukan-status') === 'pending', 'Status asing harus jatuh ke pending.');
check(order_status_key(null) === 'pending', 'Status kosong harus jatuh ke pending.');
check(isset($statuses['pending'], $statuses['diproses'], $statuses['selesai'], $statuses['dibatalkan']), 'Daftar status tidak lengkap.');

check(whatsapp_url('0812-3456-789') === 'https://wa.me/628123456789', 'Nomor lokal harus menjadi tautan wa.me.');
check(whatsapp_url('https://wa.me/62812') === 'https://wa.me/62812', 'URL WhatsApp utuh harus dipertahankan.');

$defaults = site_settings_defaults();
$saved = validated_site_settings($defaults);
check($saved['site_name'] === 'UKLS', 'Nama situs default harus lolos validasi.');
check(payment_methods() !== [], 'Harus ada metode pembayaran aktif.');
check(payment_steps_for('qris') !== [], 'Langkah QRIS tidak boleh kosong.');
check(payment_steps_for('tidak-ada') === [], 'Metode asing harus menghasilkan langkah kosong.');

$noActive = $defaults;
foreach (array_keys(payment_method_base()) as $key) {
    $noActive['payment_' . $key . '_active'] = '0';
}
$rejected = false;
try {
    validated_site_settings($noActive);
} catch (RuntimeException $exception) {
    $rejected = true;
}
check($rejected, 'Validasi harus menolak jika tidak ada metode aktif.');

echo "CMS checks passed.\n";
