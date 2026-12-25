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
$product = row('SELECT ID_PIC, Nama, Image_path FROM images WHERE ID_PIC = ? LIMIT 1', [$productId]);
if (!$product) {
    flash('Produk tidak ditemukan.', 'error');
    redirect('admin/products/index.php');
}

try {
    exec_sql('DELETE FROM images WHERE ID_PIC = ?', [$productId]);
    catalog_cache_forget();
    delete_upload((string) ($product['Image_path'] ?? ''));
    audit_admin((int) $admin['id'], 'product.delete', 'product', $productId, 'Menghapus produk "' . (string) $product['Nama'] . '" (#' . $productId . ').');
    flash('Produk berhasil dihapus.');
} catch (mysqli_sql_exception $exception) {
    flash('Produk tidak dapat dihapus karena masih memiliki pesanan atau penilaian.', 'error');
}
redirect('admin/products/index.php');
