<?php
declare(strict_types=1);

require_once __DIR__ . '/app/layout.php';
boot();

$user = current_user();
if ($user) {
    redirect($user['level'] === 'admin' ? 'admin/dashboard.php' : 'user/catalog.php');
}

$siteName = site_setting('site_name', 'UKLS');
$featured = rows(
    'SELECT ID_PIC, Nama, Penjelasan, Image_path, Price
     FROM images
     ORDER BY ID_PIC ASC
     LIMIT 3'
);
doc_head('Top up game tanpa ribet', 'landing-page', ['assets/css/landing.css', 'assets/css/user/catalog.css']);
app_nav('home');
?>
<main class="site-main landing-main">
    <section class="landing-hero" aria-labelledby="landing-title">
        <div class="wrap landing-hero__inner">
            <div class="landing-hero__copy">
                <p class="landing-kicker">Top up game · tanpa daftar</p>
                <h1 id="landing-title">Top up game favorit, langsung dari halaman ini.</h1>
                <p>Pilih game, isi ID, lalu bayar. Di <?= e($siteName) ?> kamu bisa mulai top up tanpa membuat akun lebih dulu.</p>
                <div class="landing-actions">
                    <a class="btn" href="<?= e(url('user/catalog.php')) ?>">Top up sekarang</a>
                    <a class="btn btn--ghost" href="<?= e(url('auth/login.php')) ?>">Masuk ke akun</a>
                </div>
                <ul class="landing-points" aria-label="Keunggulan singkat">
                    <li>Tanpa register</li>
                    <li>Bayar QRIS &amp; e-wallet</li>
                    <li>Pesanan langsung tercatat</li>
                </ul>
            </div>
            <aside class="landing-ticket" aria-label="Alur top up">
                <p class="landing-ticket__tag">Alur singkat</p>
                <h2>Tiga langkah, selesai.</h2>
                <ol class="landing-ticket__steps">
                    <li><span>01</span><div><strong>Pilih game</strong><p>Buka katalog dan cek harga top up.</p></div></li>
                    <li><span>02</span><div><strong>Isi data pesanan</strong><p>Masukkan ID game, jumlah, dan email.</p></div></li>
                    <li><span>03</span><div><strong>Bayar</strong><p>Ikuti panduan pembayaran di halaman pesanan.</p></div></li>
                </ol>
                <a class="btn landing-ticket__cta" href="<?= e(url('user/catalog.php')) ?>">Buka katalog</a>
            </aside>
        </div>
    </section>

    <?php if ($featured !== []): ?>
        <section class="wrap landing-section" aria-labelledby="landing-games-title">
            <div class="landing-section__head">
                <div>
                    <p class="eyebrow">Katalog pilihan</p>
                    <h2 id="landing-games-title">Game yang bisa kamu top up.</h2>
                </div>
                <a class="btn btn--ghost btn--sm" href="<?= e(url('user/catalog.php')) ?>">Lihat semua game</a>
            </div>
            <div class="game-grid">
                <?php foreach ($featured as $product): ?>
                    <?php
                    $id = (int) $product['ID_PIC'];
                    $image = image_url($product['Image_path'] ?? '');
                    $detailUrl = url('user/game.php?id=' . $id);
                    $buyUrl = url('user/checkout/index.php?id=' . $id);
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
                                <span class="rating-chip rating-chip--empty">Top up instan</span>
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
            </div>
        </section>
    <?php endif; ?>

    <section class="landing-how" aria-labelledby="landing-how-title">
        <div class="wrap landing-section">
            <div class="landing-section__head">
                <div>
                    <p class="eyebrow">Cara kerja</p>
                    <h2 id="landing-how-title">Dari pilih game sampai bayar.</h2>
                </div>
            </div>
            <ol class="landing-steps">
                <li class="landing-step">
                    <span class="landing-step__num">01</span>
                    <h3>Pilih game dan paket</h3>
                    <p>Buka katalog, pilih game yang kamu butuhkan, lalu lihat detail harga dan deskripsinya.</p>
                </li>
                <li class="landing-step">
                    <span class="landing-step__num">02</span>
                    <h3>Isi pesanan</h3>
                    <p>Masukkan ID akun game, jumlah item, dan email. Kamu bisa lanjut tanpa daftar akun.</p>
                </li>
                <li class="landing-step">
                    <span class="landing-step__num">03</span>
                    <h3>Selesaikan pembayaran</h3>
                    <p>Pilih QRIS atau metode lain yang tersedia, lalu ikuti langkah pembayaran di halaman pesanan.</p>
                </li>
            </ol>
        </div>
    </section>

    <section class="wrap landing-section">
        <div class="landing-guest">
            <div>
                <p class="eyebrow">Tanpa akun</p>
                <h2>Mau cepat? Langsung top up.</h2>
                <p>Kamu tidak wajib register untuk membuat pesanan. Setelah checkout, simpan nomor pesanan dan email untuk membuka struk kapan saja. Punya akun tetap berguna untuk menyimpan riwayat top up.</p>
            </div>
            <div class="landing-guest__actions">
                <a class="btn" href="<?= e(url('user/catalog.php')) ?>">Mulai top up</a>
                <a class="btn btn--ghost" href="<?= e(url('user/checkout/lookup.php')) ?>">Cek pesanan</a>
                <a class="btn btn--ghost" href="<?= e(url('auth/register.php')) ?>">Daftar akun</a>
            </div>
        </div>
    </section>
</main>
<?php app_foot(); ?>
