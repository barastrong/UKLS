<?php
declare(strict_types=1);

$requiredLevel = $requiredLevel ?? 'user';
require_once __DIR__ . '/../../layout.php';
boot();
$user = $requiredLevel === 'admin' ? require_login('admin') : current_user();
$style = $style ?? 'User/Pembelian/index.css';
$base = $user && $user['level'] === 'admin' ? 'Admin' : 'User';

$idRaw = isset($_GET['id']) && is_string($_GET['id']) ? $_GET['id'] : '';
$id = ctype_digit($idRaw) ? (int) $idRaw : 0;

if ($id < 1) {
    flash('Produk tidak ditemukan.', 'error');
    redirect($base . '/nextpage.php');
}

$product = row('SELECT ID_PIC, Nama, Penjelasan, Image_path, Price FROM images WHERE ID_PIC = ? LIMIT 1', [$id]);
if (!$product) {
    flash('Produk tidak ditemukan.', 'error');
    redirect($base . '/nextpage.php');
}

$image = image_url($product['Image_path'] ?? '');
$detailUrl = url($base . '/Penjelasan/flapybird.php?id=' . $id);
$catalogUrl = url($base . '/nextpage.php');
$methods = payment_methods();
$instructions = payment_instructions();
$destinations = payment_destinations();
$qrisImage = payment_qris_image_url();
$defaultMethod = (string) array_key_first($methods);

doc_head('Top up ' . $product['Nama'], 'checkout-page', [$style]);
app_nav('catalog');
?>
<main class="site-main">
    <div class="wrap">
        <a class="backlink" href="<?= e($detailUrl) ?>">Kembali ke detail game</a>
        <section class="page-head">
            <div>
                <p class="eyebrow">Konfirmasi pesanan</p>
                <h1>Top up <?= e($product['Nama']) ?></h1>
                <p>Isi ID game tujuan dan jumlah item. Total harga dihitung otomatis oleh sistem dari harga produk.</p>
            </div>
        </section>
        <?= flash_html() ?>

        <form class="checkout-grid" action="<?= e(url($base . '/Pembelian/proses.php')) ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="id_produk" value="<?= $id ?>">

            <section class="form-section">
                <div class="form-section__head">
                    <h2>Data pesanan</h2>
                    <p>Periksa kembali sebelum pesanan dibuat.</p>
                </div>
                <div class="form-grid">
                    <div class="field">
                        <label for="game_id">ID Game</label>
                        <input type="number" id="game_id" name="Id_Game" min="1" max="2147483647" step="1" inputmode="numeric" required>
                        <small>Masukkan ID akun game tujuan.</small>
                    </div>
                    <div class="field">
                        <label for="qty">Jumlah</label>
                        <input type="number" id="qty" name="jumlah" min="1" max="99" step="1" inputmode="numeric" value="1" required>
                        <small>Antara 1 sampai 99 item.</small>
                    </div>
                    <div class="field field--full">
                        <label for="email">Email<?= $user ? ' (opsional)' : '' ?></label>
                        <input type="email" id="email" name="email" maxlength="250" value="<?= e($user['email'] ?? '') ?>" placeholder="nama@email.com"<?= $user ? '' : ' required' ?>>
                        <small><?= $user ? 'Kosongkan untuk memakai email akun: ' . e($user['email'] !== '' ? $user['email'] : '-') : 'Wajib diisi supaya pesanan tanpa akun bisa dikonfirmasi.' ?></small>
                    </div>
                    <div class="field field--full">
                        <span class="label" id="metode-label">Metode pembayaran</span>
                        <div class="pay-grid" role="radiogroup" aria-labelledby="metode-label">
                            <?php foreach ($methods as $key => $label): ?>
                                <label class="pay-option">
                                    <input type="radio" name="metode" value="<?= e($key) ?>"<?= $key === $defaultMethod ? ' checked' : '' ?> required>
                                    <span><?= e($label) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <div class="pay-detail" aria-live="polite">
                            <?php foreach ($methods as $key => $label): ?>
                                <div class="pay-detail__panel" data-pay-panel="<?= e($key) ?>"<?= $key === $defaultMethod ? '' : ' hidden' ?>>
                                    <?php if ($key === 'qris'): ?>
                                        <div class="qr-pay">
                                            <div class="qr-pay__head">
                                                <span class="qr-pay__brand">QRIS</span>
                                                <span>Scan untuk membayar</span>
                                            </div>
                                            <?php if ($qrisImage !== ''): ?>
                                                <img class="qr-pay__image" src="<?= e($qrisImage) ?>" alt="Kode QRIS pembayaran" width="220" height="220">
                                                <p class="qr-pay__note">Scan dengan aplikasi e-wallet atau mobile banking.</p>
                                            <?php else: ?>
                                                <p class="qr-pay__missing">Kode QRIS belum tersedia. Hubungi admin untuk menyelesaikan pembayaran.</p>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                    <strong>Cara bayar dengan <?= e($label) ?></strong>
                                    <?php if (($destinations[$key] ?? '') !== ''): ?>
                                        <p class="pay-destination"><span>Tujuan pembayaran</span><strong><?= e($destinations[$key]) ?></strong></p>
                                    <?php endif; ?>
                                    <ol>
                                        <?php foreach ($instructions[$key] ?? [] as $step): ?>
                                            <li><?= e($step) ?></li>
                                        <?php endforeach; ?>
                                    </ol>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <small>Pilih salah satu metode untuk menyelesaikan pesanan.</small>
                    </div>
                </div>
                <div class="form-actions">
                    <button class="btn" type="submit">Buat pesanan</button>
                    <a class="btn btn--ghost" href="<?= e($detailUrl) ?>">Batal</a>
                </div>
            </section>

            <aside class="checkout-summary" aria-label="Ringkasan produk">
                <div class="summary-card">
                    <p class="eyebrow">Ringkasan</p>
                    <?php if ($image !== ''): ?>
                        <img class="summary-media" src="<?= e($image) ?>" alt="Gambar <?= e($product['Nama']) ?>" width="480" height="300">
                    <?php endif; ?>
                    <h2><?= e($product['Nama']) ?></h2>
                    <dl class="summary-list">
                        <div>
                            <dt>Harga satuan</dt>
                            <dd><?= e(rupiah($product['Price'])) ?></dd>
                        </div>
                        <div>
                            <dt>ID produk</dt>
                            <dd>#<?= $id ?></dd>
                        </div>
                    </dl>
                    <div class="summary-total">
                        <span>Harga</span>
                        <strong><?= e(rupiah($product['Price'])) ?></strong>
                    </div>
                    <p class="summary-note"><?= e($user !== null ? site_setting('checkout_note', 'Total akhir = harga × jumlah. Pesanan akan tercatat di daftar pesanan akunmu.') : 'Total akhir = harga × jumlah. Pesanan tanpa akun tidak muncul di riwayat; simpan nomor pesanan setelah checkout.') ?></p>
                </div>
            </aside>
        </form>
    </div>
</main>
<script>
(() => {
    const form = document.querySelector('.checkout-grid');
    if (!form) return;
    const panels = form.querySelectorAll('[data-pay-panel]');
    const sync = () => {
        const selected = form.querySelector('input[name="metode"]:checked');
        const value = selected ? selected.value : '';
        panels.forEach((panel) => {
            panel.hidden = panel.dataset.payPanel !== value;
        });
    };
    form.addEventListener('change', (event) => {
        if (event.target.name === 'metode') sync();
    });
    sync();
})();
</script>
<?php app_foot(); ?>
