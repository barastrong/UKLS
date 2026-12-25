<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/layout.php';
boot();
$admin = require_login('admin');
require_post_csrf();

$idRaw = field('id');
$productId = ctype_digit($idRaw) ? (int) $idRaw : 0;
if ($productId < 1) {
    flash('Produk tidak ditemukan.', 'error');
    redirect('admin/products/index.php');
}
$existing = row('SELECT ID_PIC, Image_path FROM images WHERE ID_PIC = ? LIMIT 1', [$productId]);
if (!$existing) {
    flash('Produk tidak ditemukan.', 'error');
    redirect('admin/products/index.php');
}

$newImage = '';
try {
    $product = product_input($_POST);
    $config = product_configuration_input($_POST);
    $file = $_FILES['gambar'] ?? ['error' => UPLOAD_ERR_NO_FILE, 'size' => 0, 'name' => '', 'tmp_name' => ''];
    $newImage = upload_image(is_array($file) ? $file : []);

    run_in_transaction(static function () use ($product, $config, $newImage, $existing, $productId): void {
        if ($newImage !== '') {
            exec_sql(
                'UPDATE images
                 SET Nama = ?, Penjelasan = ?, Image_path = ?, Price = ?, Penjelasan0 = ?,
                     display = ?, display2 = ?, display3 = ?, Penjelasan2 = ?, Penjelasan3 = ?, Penjelasan4 = ?
                 WHERE ID_PIC = ?',
                [
                    $product['nama'],
                    $product['penjelasan'],
                    $newImage,
                    number_format($product['price'], 2, '.', ''),
                    $product['penjelasan0'],
                    $product['display'],
                    $product['display2'],
                    $product['display3'],
                    $product['penjelasan2'],
                    $product['penjelasan3'],
                    $product['penjelasan4'],
                    $productId,
                ]
            );
        } else {
            exec_sql(
                'UPDATE images
                 SET Nama = ?, Penjelasan = ?, Price = ?, Penjelasan0 = ?,
                     display = ?, display2 = ?, display3 = ?, Penjelasan2 = ?, Penjelasan3 = ?, Penjelasan4 = ?
                 WHERE ID_PIC = ?',
                [
                    $product['nama'],
                    $product['penjelasan'],
                    number_format($product['price'], 2, '.', ''),
                    $product['penjelasan0'],
                    $product['display'],
                    $product['display2'],
                    $product['display3'],
                    $product['penjelasan2'],
                    $product['penjelasan3'],
                    $product['penjelasan4'],
                    $productId,
                ]
            );
        }
        save_product_configuration($productId, $config);
    });
    catalog_cache_forget();
    if ($newImage !== '') {
        delete_upload((string) ($existing['Image_path'] ?? ''));
    }
    audit_admin((int) $admin['id'], 'product.update', 'product', $productId, 'Memperbarui produk "' . $product['nama'] . '" (#' . $productId . ').');
    flash('Produk berhasil diperbarui.');
    redirect('admin/products/index.php');
} catch (RuntimeException|mysqli_sql_exception $exception) {
    if ($newImage !== '') {
        delete_upload($newImage);
    }
    flash($exception->getMessage(), 'error');
    redirect('admin/products/edit.php?id=' . $productId);
}
