<?php
declare(strict_types=1);

$requiredLevel = $requiredLevel ?? 'user';
require_once __DIR__ . '/../app/layout.php';
boot();
$user = $requiredLevel === 'admin' ? require_login('admin') : current_user();
$style = $style ?? 'assets/css/user/game.css';
$isAdmin = $user !== null && $user['level'] === 'admin';
$base = $isAdmin ? 'admin' : 'user';

$idRaw = isset($_GET['id']) && is_string($_GET['id']) ? $_GET['id'] : '';
$id = ctype_digit($idRaw) ? (int) $idRaw : 0;

if ($id < 1) {
    flash('Produk tidak ditemukan.', 'error');
    redirect($base . '/catalog.php');
}

$product = row('SELECT * FROM images WHERE ID_PIC = ? LIMIT 1', [$id]);
if (!$product) {
    flash('Produk tidak ditemukan.', 'error');
    redirect($base . '/catalog.php');
}

$variants = product_variants($id, true);
$stats = rating_stats($id, $user !== null ? (int) $user['id'] : null);
$sections = [];
foreach ([['display', 'Penjelasan2'], ['display2', 'Penjelasan3'], ['display3', 'Penjelasan4']] as [$labelKey, $textKey]) {
    $label = trim((string) ($product[$labelKey] ?? ''));
    $text = trim((string) ($product[$textKey] ?? ''));
    if ($label !== '' || $text !== '') {
        $sections[] = ['label' => $label !== '' ? $label : 'Detail', 'text' => $text];
    }
}

$image = image_url($product['Image_path'] ?? '');
$detailUrl = url($base . '/game.php?id=' . $id);
$buyUrl = url($base . '/checkout/index.php?id=' . $id . ($variants !== [] ? '&variant_id=' . (int) $variants[0]['id'] : ''));
$catalogUrl = url($base . '/catalog.php');
$ratingAction = url($base . '/rating/process.php');

doc_head((string) $product['Nama'], 'detail-page', [$style]);
app_nav('catalog');
?>
<main class="site-main detail-page">
    <div class="wrap">
        <a class="backlink" href="<?= e($catalogUrl) ?>">Kembali ke katalog</a>
        <?= flash_html() ?>

        <section class="detail-hero">
            <div class="detail-media">
                <?php if ($image !== ''): ?>
                    <a class="detail-media__zoom" href="<?= e($image) ?>" target="_blank" rel="noopener" data-lightbox-trigger data-lightbox-src="<?= e($image) ?>" data-lightbox-alt="Gambar <?= e($product['Nama']) ?>" aria-label="Perbesar gambar <?= e($product['Nama']) ?>" aria-haspopup="dialog">
                        <img src="<?= e($image) ?>" alt="Gambar <?= e($product['Nama']) ?>" width="720" height="450">
                        <span class="detail-media__hint" aria-hidden="true">Perbesar</span>
                    </a>
                <?php else: ?>
                    <span class="detail-placeholder">Belum ada gambar</span>
                <?php endif; ?>
            </div>
            <div class="detail-info">
                <p class="eyebrow">Game · ID #<?= $id ?></p>
                <h1><?= e($product['Nama']) ?></h1>
                <p class="detail-lead"><?= nl2br(e($product['Penjelasan'])) ?></p>
                <div class="detail-price-row">
                    <div>
                        <span>Harga</span>
                        <strong><?= e(rupiah($product['Price'])) ?></strong>
                    </div>
                    <div class="detail-rating">
                        <?php if ($stats['avg'] !== null): ?>
                            <span>Penilaian</span>
                            <strong><?= e(number_format((float) $stats['avg'], 1)) ?> / 5</strong>
                            <small><?= (int) $stats['count'] ?> ulasan</small>
                        <?php else: ?>
                            <span>Penilaian</span>
                            <strong>Belum ada</strong>
                            <small>Jadi yang pertama menilai</small>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if (!$isAdmin && $variants !== []): ?>
                    <div class="detail-variants">
                        <p class="eyebrow">Pilihan paket</p>
                        <div class="variant-list">
                            <?php foreach ($variants as $variant): ?>
                                <a class="variant-card" href="<?= e(url($base . '/checkout/index.php?id=' . $id . '&variant_id=' . (int) $variant['id'])) ?>">
                                    <span><?= e($variant['name']) ?></span>
                                    <strong><?= e(rupiah($variant['price'])) ?></strong>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                <div class="detail-actions">
                    <?php if (!$isAdmin): ?>
                        <a class="btn" href="<?= e($buyUrl) ?>">Top up sekarang</a>
                    <?php endif; ?>
                    <a class="btn btn--ghost" href="<?= e($catalogUrl) ?>">Lihat game lain</a>
                    <?php if ($isAdmin): ?>
                        <a class="btn btn--accent" href="<?= e(url('admin/products/edit.php?id=' . $id)) ?>">Edit produk</a>
                        <a class="btn btn--ghost" href="<?= e(url('admin/products/index.php')) ?>">Kelola produk</a>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <div class="detail-layout">
            <article class="detail-sections">
                <section class="detail-intro">
                    <p class="eyebrow">Tentang game</p>
                    <p class="lead"><?= nl2br(e($product['Penjelasan0'])) ?></p>
                </section>
                <?php foreach ($sections as $section): ?>
                    <section class="detail-section">
                        <h2><?= e($section['label']) ?></h2>
                        <?php if ($section['text'] !== ''): ?>
                            <p class="lead"><?= nl2br(e($section['text'])) ?></p>
                        <?php endif; ?>
                    </section>
                <?php endforeach; ?>
            </article>

            <aside class="rating-panel" aria-label="Penilaian game">
                <p class="eyebrow">Penilaian komunitas</p>
                <div class="rating-summary">
                    <?php if ($stats['avg'] !== null): ?>
                        <strong class="rating-average"><?= e(number_format((float) $stats['avg'], 1)) ?></strong>
                        <span>/ 5</span>
                        <small><?= (int) $stats['count'] ?> ulasan dari pengguna</small>
                    <?php else: ?>
                        <small class="rating-empty">Belum ada penilaian untuk game ini.</small>
                    <?php endif; ?>
                </div>
                <?php if (!$user): ?>
                    <p class="form-hint">Masuk untuk memberi penilaian pada game ini. <a href="<?= e(url('auth/login.php')) ?>">Masuk</a></p>
                <?php elseif (!$isAdmin): ?>
                    <form class="rating-form" action="<?= e($ratingAction) ?>" method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= $id ?>">
                        <p class="rating-form__title"><?= $stats['mine'] !== null ? 'Perbarui penilaianmu' : 'Beri penilaian' ?></p>
                        <div class="rating-scale" role="radiogroup" aria-label="Pilih nilai 1 sampai 5">
                            <?php for ($value = 1; $value <= 5; $value++): ?>
                                <label class="rating-option">
                                    <input type="radio" name="rating" value="<?= $value ?>"<?= $stats['mine'] === $value ? ' checked' : '' ?> required>
                                    <span><?= $value ?></span>
                                </label>
                            <?php endfor; ?>
                        </div>
                        <p class="form-hint">1 = kurang, 5 = sangat baik. Satu akun punya satu nilai per game.</p>
                        <?php if ($stats['mine'] !== null): ?>
                            <p class="rating-mine">Penilaian kamu saat ini: <strong><?= (int) $stats['mine'] ?>/5</strong></p>
                        <?php endif; ?>
                        <button class="btn btn--block" type="submit"><?= $stats['mine'] !== null ? 'Simpan perubahan' : 'Kirim penilaian' ?></button>
                    </form>
                <?php else: ?>
                    <p class="form-hint">Penilaian hanya dapat diubah oleh pengguna.</p>
                <?php endif; ?>
            </aside>
        </div>
    </div>
</main>
<?php if ($image !== ''): ?>
    <dialog class="lightbox" data-lightbox aria-labelledby="lightbox-caption">
        <div class="lightbox__frame">
            <button class="lightbox__close" type="button" data-lightbox-close aria-label="Tutup pratinjau gambar">&times;</button>
            <img class="lightbox__image" src="<?= e($image) ?>" alt="Gambar <?= e($product['Nama']) ?>" data-lightbox-image>
            <p class="lightbox__caption" id="lightbox-caption"><?= e($product['Nama']) ?></p>
        </div>
    </dialog>
<?php endif; ?>
<?php app_foot(); ?>
