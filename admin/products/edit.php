<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/layout.php';
boot();
require_login('admin');
$style = 'assets/css/admin/product-form.css';

$idRaw = field('id', '', $_GET);
$productId = ctype_digit($idRaw) ? (int) $idRaw : 0;
$data = $productId > 0
    ? row('SELECT * FROM images WHERE ID_PIC = ? LIMIT 1', [$productId])
    : null;

if (!$data) {
    flash('Produk tidak ditemukan.', 'error');
    redirect('admin/products/index.php');
}

$product = [
    'nama' => (string) $data['Nama'],
    'penjelasan' => (string) ($data['Penjelasan'] ?? ''),
    'penjelasan0' => (string) ($data['Penjelasan0'] ?? ''),
    'display' => (string) ($data['display'] ?? ''),
    'penjelasan2' => (string) ($data['Penjelasan2'] ?? ''),
    'display2' => (string) ($data['display2'] ?? ''),
    'penjelasan3' => (string) ($data['Penjelasan3'] ?? ''),
    'display3' => (string) ($data['display3'] ?? ''),
    'penjelasan4' => (string) ($data['Penjelasan4'] ?? ''),
    'price' => (string) $data['Price'],
];
$currentImage = image_url($data['Image_path'] ?? '');
$preview = product_configuration_preview([], $productId);
$variants = $preview['variants'];
$accountFields = $preview['account_fields'];
if ($variants === []) {
    $variants = product_configuration_default_variants();
    $variants[0]['price'] = (string) $data['Price'];
}

doc_head('Edit produk', '', [$style]);
app_nav('products');
?>
<main class="site-main">
    <div class="wrap">
        <a class="backlink" href="<?= e(url('admin/products/index.php')) ?>">&larr; Kembali ke kelola produk</a>
        <section class="page-head">
            <div>
                <p class="eyebrow">Produk #<?= $productId ?></p>
                <h1>Edit produk.</h1>
                <p>Perbarui detail, harga, atau gambar untuk <?= e($data['Nama']) ?>.</p>
            </div>
        </section>
        <?= flash_html() ?>
        <?php
        define('UKLS_PRODUCT_FORM', true);
        $formAction = 'admin/products/update.php';
        $formHeading = 'Detail produk';
        $submitLabel = 'Simpan perubahan';
        $imageRequired = false;
        require __DIR__ . '/form.php';
        ?>
    </div>
</main>
<?php app_foot(); ?>
