<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/layout.php';
boot();
require_login('admin');
$style = 'assets/css/admin/products.css';

$products = rows(
    'SELECT i.*,
            (SELECT COUNT(*) FROM ratings r WHERE r.ID_PIC = i.ID_PIC) AS rating_count,
            (SELECT AVG(r.rating) FROM ratings r WHERE r.ID_PIC = i.ID_PIC) AS rating_avg
     FROM images i
     ORDER BY i.ID_PIC ASC'
);
$ratingTotal = 0;
foreach ($products as $data) {
    $ratingTotal += (int) ($data['rating_count'] ?? 0);
}

doc_head('Kelola produk', '', [$style]);
app_nav('products');
?>
<main class="site-main">
    <div class="wrap">
        <section class="page-head">
            <div>
                <p class="eyebrow">Katalog</p>
                <h1>Kelola produk.</h1>
                <p>Tambah, edit, atau hapus game yang tampil di katalog. Rating dihitung dari penilaian pengguna.</p>
            </div>
            <div class="page-head__actions">
                <div class="product-chips">
                    <span><strong><?= count($products) ?></strong> produk</span>
                    <span><strong><?= $ratingTotal ?></strong> penilaian</span>
                </div>
                <a class="btn btn--accent" href="<?= e(url('admin/products/create.php')) ?>">Tambah produk</a>
            </div>
        </section>
        <?= flash_html() ?>

        <?php if ($products === []): ?>
            <section class="empty-state">
                <h2>Belum ada produk</h2>
                <p>Tambahkan game pertama agar pengguna bisa melihat katalog dan melakukan top up.</p>
                <a class="btn btn--accent" href="<?= e(url('admin/products/create.php')) ?>">Tambah produk</a>
            </section>
        <?php else: ?>
            <section class="table-card">
                <div class="table-wrap">
                    <table class="data-table data-table--products" data-table-unit="produk">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Produk</th>
                                <th>Harga</th>
                                <th>Rating</th>
                                <th>Editorial</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $data): ?>
                                <?php
                                $picId = (int) $data['ID_PIC'];
                                $image = image_url($data['Image_path'] ?? null);
                                $ratingCount = (int) ($data['rating_count'] ?? 0);
                                $sections = 0;
                                foreach ([['display', 'Penjelasan2'], ['display2', 'Penjelasan3'], ['display3', 'Penjelasan4']] as [$labelKey, $textKey]) {
                                    if (trim((string) ($data[$labelKey] ?? '')) !== '' || trim((string) ($data[$textKey] ?? '')) !== '') {
                                        $sections++;
                                    }
                                }
                                ?>
                                <tr>
                                    <td class="cell-mono">#<?= $picId ?></td>
                                    <td>
                                        <div class="table-product product-table__main">
                                            <?php if ($image !== ''): ?>
                                                <img class="table-thumb" src="<?= e($image) ?>" alt="" width="56" height="40" loading="lazy">
                                            <?php endif; ?>
                                            <div>
                                                <strong><?= e($data['Nama']) ?></strong>
                                                <small><?= e($data['Penjelasan'] ?? '') ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="cell-strong"><?= e(rupiah($data['Price'])) ?></td>
                                    <td>
                                        <?php if ($ratingCount > 0 && $data['rating_avg'] !== null): ?>
                                            <span class="product-rating__score"><?= e(number_format((float) $data['rating_avg'], 1, ',', '.')) ?> / 5</span>
                                            <span class="cell-muted product-rating__count"><?= $ratingCount ?> penilaian</span>
                                        <?php else: ?>
                                            <span class="cell-muted">Belum ada</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $sections ?>/3 bagian</td>
                                    <td>
                                        <div class="row-actions">
                                            <a class="btn btn--ghost btn--sm" href="<?= e(url('admin/products/edit.php?id=' . $picId)) ?>">Edit</a>
                                            <form class="inline-form" action="<?= e(url('admin/products/delete.php')) ?>" method="post">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="id" value="<?= $picId ?>">
                                                <button class="btn btn--danger" type="submit">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="table-foot">Produk yang masih memiliki pesanan atau penilaian tidak dapat dihapus sampai datanya dibersihkan.</p>
            </section>
        <?php endif; ?>
    </div>
</main>
<?php app_foot(); ?>
