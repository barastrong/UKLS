<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/layout.php';
boot();
$admin = require_login('admin');
$style = 'assets/css/admin/product-form.css';

$voucher = [
    'code' => '',
    'discount_type' => 'fixed',
    'discount_value' => '',
    'max_discount' => '',
    'min_order' => '0',
    'quota' => '',
    'starts_at' => '',
    'expires_at' => '',
    'is_active' => '1',
];
$usedCount = 0;
$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_post_csrf();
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
        $data = voucher_input($voucher);
        $newVoucherId = exec_sql(
            'INSERT INTO vouchers (code, discount_type, discount_value, max_discount, min_order, quota, starts_at, expires_at, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $data['code'],
                $data['discount_type'],
                number_format($data['discount_value'], 2, '.', ''),
                $data['max_discount'] !== null ? number_format($data['max_discount'], 2, '.', '') : null,
                number_format($data['min_order'], 2, '.', ''),
                $data['quota'],
                $data['starts_at'],
                $data['expires_at'],
                $data['is_active'],
            ]
        );
        audit_admin((int) $admin['id'], 'voucher.create', 'voucher', $newVoucherId, 'Menambah voucher "' . $data['code'] . '" (#' . $newVoucherId . ').');
        flash('Voucher berhasil ditambahkan.');
        redirect('admin/vouchers/index.php');
    } catch (RuntimeException|mysqli_sql_exception $exception) {
        $error = (int) $exception->getCode() === 1062
            ? 'Kode voucher sudah digunakan.'
            : $exception->getMessage();
    }
}

doc_head('Tambah voucher', '', [$style]);
app_nav('vouchers');
?>
<main class="site-main">
    <div class="wrap">
        <a class="backlink" href="<?= e(url('admin/vouchers/index.php')) ?>">&larr; Kembali ke kelola voucher</a>
        <section class="page-head">
            <div>
                <p class="eyebrow">Voucher baru</p>
                <h1>Tambah voucher.</h1>
                <p>Atur kode, jenis potongan, periode, dan kuota pemakaian. Voucher langsung bisa dipakai saat aktif.</p>
            </div>
        </section>
        <?= flash_html() ?>
        <?php if ($error !== ''): ?>
            <p class="form-error" role="alert"><?= e($error) ?></p>
        <?php endif; ?>
        <?php
        define('UKLS_VOUCHER_FORM', true);
        $formAction = 'admin/vouchers/create.php';
        $formHeading = 'Detail voucher';
        $submitLabel = 'Simpan voucher';
        $voucherId = 0;
        require __DIR__ . '/form.php';
        ?>
    </div>
</main>
<?php app_foot(); ?>
