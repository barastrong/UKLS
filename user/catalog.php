<?php
declare(strict_types=1);

$requiredLevel = $requiredLevel ?? 'user';
require_once __DIR__ . '/../app/layout.php';
boot();
$user = $requiredLevel === 'admin' ? require_login('admin') : current_user();
$style = $style ?? 'assets/css/user/catalog.css';

$products = catalog_cache_remember('catalog-products', 60, static fn (): array => rows(
    'SELECT i.ID_PIC, i.Nama, i.Penjelasan, i.Image_path, i.Price,
            COUNT(r.ID) AS rating_count, AVG(r.rating) AS avg_rating
     FROM images i
     LEFT JOIN ratings r ON r.ID_PIC = i.ID_PIC
     GROUP BY i.ID_PIC
     ORDER BY i.ID_PIC ASC'
));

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
                <span class="catalog-count" data-catalog-count aria-live="polite"><?= count($products) ?> judul tersedia</span>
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
            <section class="list-tools list-tools--catalog" data-catalog-tools hidden aria-label="Cari dan filter katalog">
                <div class="field list-tools__search">
                    <label for="catalog-search">Cari game</label>
                    <input id="catalog-search" type="search" placeholder="Cari nama atau deskripsi" data-catalog-search autocomplete="off">
                </div>
                <div class="field">
                    <label for="catalog-rating">Penilaian</label>
                    <select id="catalog-rating" data-catalog-rating>
                        <option value="all">Semua penilaian</option>
                        <option value="rated">Sudah dinilai</option>
                        <option value="unrated">Belum dinilai</option>
                        <option value="good">Rating 4.0+</option>
                    </select>
                </div>
                <div class="field">
                    <label for="catalog-sort">Urutkan</label>
                    <select id="catalog-sort" data-catalog-sort>
                        <option value="default">Urutan awal</option>
                        <option value="price-asc">Harga terendah</option>
                        <option value="price-desc">Harga tertinggi</option>
                        <option value="rating-desc">Rating tertinggi</option>
                        <option value="name-asc">Nama A-Z</option>
                    </select>
                </div>
            </section>
            <section class="game-grid" data-catalog-grid aria-label="Daftar game">
                <?php foreach ($products as $product): ?>
                    <?php
                    $id = (int) $product['ID_PIC'];
                    $image = image_url($product['Image_path'] ?? '');
                    $detailUrl = url($base . '/game.php?id=' . $id);
                    $buyUrl = url($base . '/checkout/index.php?id=' . $id);
                    $ratingCount = (int) $product['rating_count'];
                    $ratingValue = $ratingCount > 0 ? number_format(round((float) $product['avg_rating'], 1), 1, '.', '') : '0';
                    ?>
                    <article class="game-card" data-catalog-item data-name="<?= e($product['Nama']) ?>" data-desc="<?= e($product['Penjelasan']) ?>" data-price="<?= (int) $product['Price'] ?>" data-rating="<?= e($ratingValue) ?>" data-rating-count="<?= $ratingCount ?>">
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
            <section class="empty-state catalog-empty" data-catalog-empty hidden>
                <h2>Tidak ada game yang cocok</h2>
                <p>Coba kata kunci lain atau ubah filter penilaian yang dipilih.</p>
                <button class="btn" type="button" data-catalog-reset>Reset pencarian</button>
            </section>
        <?php endif; ?>
    </div>
</main>
<?php app_foot(); ?>
