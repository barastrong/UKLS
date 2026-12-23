<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/layout.php';
boot();
require_login('admin');
$style = 'assets/css/admin/product-form.css';

$idRaw = field('id', '', $_GET);
$voucherId = ctype_digit($idRaw) ? (int) $idRaw : 0;
$data = $voucherId > 0
    ? row('SELECT * FROM vouchers WHERE id = ? LIMIT 1', [$voucherId])
    : null;
if (!$data) {
    flash('Voucher tidak ditemukan.', 'error');
    redirect('admin/vouchers/index.php');
}

$voucher = [
    'code' => (string) $data['code'],
    'discount_type' => (string) $data['discount_type'],
    'discount_value' => (string) $data['discount_value'],
    'max_discount' => $data['max_discount'] !== null ? (string) $data['max_discount'] : '',
    'min_order' => (string) $data['min_order'],
    'quota' => $data['quota'] !== null ? (string) $data['quota'] : '',
    'starts_at' => !empty($data['starts_at']) ? date('Y-m-d\TH:i', strtotime((string) $data['starts_at'])) : '',
    'expires_at' => !empty($data['expires_at']) ? date('Y-m-d\TH:i', strtotime((string) $data['expires_at'])) : '',
    'is_active' => (int) $data['is_active'] === 1 ? '1' : '0',
];
$usedCount = (int) $data['used_count'];

doc_head('Edit voucher', '', [$style]);
app_nav('vouchers');
?>
<main class="site-main">
    <div class="wrap">
        <a class="backlink" href="<?= e(url('admin/vouchers/index.php')) ?>">&larr; Kembali ke kelola voucher</a>
        <section class="page-head">
            <div>
                <p class="eyebrow">Voucher #<?= $voucherId ?></p>
                <h1>Edit voucher.</h1>
                <p>Perbarui aturan voucher <?= e($data['code']) ?>. Kuota tidak dapat diturunkan di bawah jumlah pemakaian saat ini.</p>
            </div>
        </section>
        <?= flash_html() ?>
        <?php
        define('UKLS_VOUCHER_FORM', true);
        $formAction = 'admin/vouchers/update.php';
        $formHeading = 'Detail voucher';
        $submitLabel = 'Simpan perubahan';
        require __DIR__ . '/form.php';
        ?>
    </div>
</main>
<?php app_foot(); ?>
