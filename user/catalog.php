<?php
declare(strict_types=1);

$requiredLevel = $requiredLevel ?? 'user';
require_once __DIR__ . '/../app/layout.php';
boot();
$user = $requiredLevel === 'admin' ? require_login('admin') : current_user();
$style = $style ?? 'assets/css/user/catalog.css';

$products = rows(
    'SELECT i.ID_PIC, i.Nama, i.Penjelasan, i.Image_path, i.Price,
            COUNT(r.ID) AS rating_count, AVG(r.rating) AS avg_rating
     FROM images i
     LEFT JOIN ratings r ON r.ID_PIC = i.ID_PIC
     GROUP BY i.ID_PIC
     ORDER BY i.ID_PIC ASC'
);

$base = $user && $user['level'] === 'admin' ? 'admin' : 'user';

doc_head('Katalog', '', [$style]);
app_nav('catalog');
?>
<main class="site-main">
    <div class="wrap">
        <section class="page-head">
            <div>
                <p class="eyebrow"><?= e(site_setting('catalog_eyebrow', 'Katalog game')) ?></p>
                <h1><?= e(site_setting('catalog_heading', 'Pilih game, lalu top up.')) ?></h1>
                <p><?= e(site_setting('catalog_intro', 'Daftar game yang tersedia di UKLS. Buka detail untuk membaca deskripsi, atau langsung isi pesanan.')) ?></p>
            </div>
            <div class="page-head__actions">
                <span class="catalog-count"><?= count($products) ?> judul tersedia</span>
            </div>
        </section>

        <?php if ($products === []): ?>
            <section class="empty-state">
                <h2>Belum ada game</h2>
                <p>Katalog masih kosong.<?= $user && $user['level'] === 'admin' ? ' Tambahkan produk pertama dari halaman kelola produk.' : ' Silakan kembali lagi nanti.' ?></p>
                <?php if ($user && $user['level'] === 'admin'): ?>
                    <a class="btn" href="<?= e(url('admin/products/index.php')) ?>">Kelola produk</a>
                <?php endif; ?>
            </section>
        <?php else: ?>
            <section class="game-grid" aria-label="Daftar game">
                <?php foreach ($products as $product): ?>
                    <?php
                    $id = (int) $product['ID_PIC'];
                    $image = image_url($product['Image_path'] ?? '');
                    $detailUrl = url($base . '/game.php?id=' . $id);
                    $buyUrl = url($base . '/checkout/index.php?id=' . $id);
                    $ratingCount = (int) $product['rating_count'];
                    ?>
                    <article class="game-card">
                        <a class="game-card__media" href="<?= e($detailUrl) ?>" aria-label="Detail <?= e($product['Nama']) ?>">
                            <?php if ($image !== ''): ?>
                                <img src="<?= e($image) ?>" alt="Gambar <?= e($product['Nama']) ?>" loading="lazy" width="640" height="400">
                            <?php else: ?>
                                <span class="game-card__placeholder">Belum ada gambar</span>
                            <?php endif; ?>
                            <span class="price-tag"><?= e(rupiah($product['Price'])) ?></span>
                        </a>
                        <div class="game-card__body">
                            <div class="game-card__meta">
                                <span>ID #<?= $id ?></span>
                                <?php if ($ratingCount > 0): ?>
                                    <span class="rating-chip"><strong><?= e(number_format((float) $product['avg_rating'], 1)) ?></strong>/5 · <?= $ratingCount ?> ulasan</span>
                                <?php else: ?>
                                    <span class="rating-chip rating-chip--empty">Belum dinilai</span>
                                <?php endif; ?>
                            </div>
                            <h2><a href="<?= e($detailUrl) ?>"><?= e($product['Nama']) ?></a></h2>
                            <p class="game-card__desc"><?= e($product['Penjelasan']) ?></p>
                            <div class="game-card__actions">
                                <a class="btn btn--sm" href="<?= e($buyUrl) ?>">Top up</a>
                                <a class="btn btn--ghost btn--sm" href="<?= e($detailUrl) ?>">Lihat detail</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </div>
</main>
<?php app_foot(); ?>
