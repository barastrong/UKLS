<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/layout.php';
boot();
$admin = require_login('admin');
$style = 'assets/css/admin/product-form.css';

$product = [
    'nama' => '',
    'penjelasan' => '',
    'penjelasan0' => '',
    'display' => '',
    'penjelasan2' => '',
    'display2' => '',
    'penjelasan3' => '',
    'display3' => '',
    'penjelasan4' => '',
    'price' => '',
];
$error = '';
$imagePath = '';
$preview = product_configuration_preview($_POST);
$variants = $preview['variants'];
$accountFields = $preview['account_fields'];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_post_csrf();
    try {
        $product = product_input($_POST);
        $config = product_configuration_input($_POST);
        $file = $_FILES['gambar'] ?? ['error' => UPLOAD_ERR_NO_FILE, 'size' => 0, 'name' => '', 'tmp_name' => ''];
        $imagePath = upload_image(is_array($file) ? $file : []);
        if ($imagePath === '') {
            throw new RuntimeException('Gambar produk wajib diunggah.');
        }
        $newProductId = run_in_transaction(static function () use ($product, $config, $imagePath): int {
            $newProductId = exec_sql(
                'INSERT INTO images (Nama, Penjelasan, Image_path, Price, Penjelasan0, display, display2, display3, Penjelasan2, Penjelasan3, Penjelasan4)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $product['nama'],
                    $product['penjelasan'],
                    $imagePath,
                    number_format($product['price'], 2, '.', ''),
                    $product['penjelasan0'],
                    $product['display'],
                    $product['display2'],
                    $product['display3'],
                    $product['penjelasan2'],
                    $product['penjelasan3'],
                    $product['penjelasan4'],
                ]
            );
            if ($newProductId < 1) {
                throw new RuntimeException('Produk gagal disimpan.');
            }
            save_product_configuration($newProductId, $config);
            return $newProductId;
        });
        catalog_cache_forget();
        audit_admin((int) $admin['id'], 'product.create', 'product', $newProductId, 'Menambah produk "' . $product['nama'] . '" (#' . $newProductId . ').');
        flash('Produk berhasil ditambahkan.');
        redirect('admin/products/index.php');
    } catch (RuntimeException|mysqli_sql_exception $exception) {
        if ($imagePath !== '') {
            delete_upload($imagePath);
        }
        $error = $exception->getMessage();
    }
}

doc_head('Tambah produk', '', [$style]);
app_nav('products');
?>
<main class="site-main">
    <div class="wrap">
        <a class="backlink" href="<?= e(url('admin/products/index.php')) ?>">&larr; Kembali ke kelola produk</a>
        <section class="page-head">
            <div>
                <p class="eyebrow">Produk baru</p>
                <h1>Tambah produk.</h1>
                <p>Lengkapi detail game, harga, dan gambar. Produk langsung tampil di katalog setelah disimpan.</p>
            </div>
        </section>
        <?= flash_html() ?>
        <?php if ($error !== ''): ?>
            <p class="form-error" role="alert"><?= e($error) ?></p>
        <?php endif; ?>
        <?php
        define('UKLS_PRODUCT_FORM', true);
        $formAction = 'admin/products/create.php';
        $formHeading = 'Detail produk';
        $submitLabel = 'Simpan produk';
        $productId = 0;
        $currentImage = '';
        $imageRequired = true;
        require __DIR__ . '/form.php';
        ?>
    </div>
</main>
<?php app_foot(); ?>
