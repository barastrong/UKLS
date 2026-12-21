<?php
declare(strict_types=1);

$requiredLevel = $requiredLevel ?? 'user';
require_once __DIR__ . '/../../layout.php';
boot();
$user = require_login($requiredLevel);
$style = $style ?? 'User/Pembelian/index.css';
$base = $user['level'] === 'admin' ? 'Admin' : 'User';

$orderId = isset($_SESSION['last_order']) ? (int) $_SESSION['last_order'] : 0;
if ($orderId < 1) {
    flash('Tidak ada pesanan untuk ditampilkan.', 'info');
    redirect($base . '/Topup/index.php');
}

$order = row('SELECT * FROM topup WHERE ID_TOPUP = ? AND ID = ? LIMIT 1', [$orderId, (int) $user['id']]);
if (!$order) {
    flash('Pesanan tidak ditemukan.', 'error');
    redirect($base . '/Topup/index.php');
}

$image = image_url($order['Image_path'] ?? '');
$ordersUrl = url($base . '/Topup/index.php');
$catalogUrl = url($base . '/nextpage.php');
$detailUrl = url($base . '/Penjelasan/flapybird.php?id=' . (int) $order['ID_PIC']);
$statusKey = order_status_key($order['status'] ?? null);
$payKey = (string) ($order['payment_method'] ?? '');
$payLabel = payment_method_label($payKey);
$payDestination = array_key_exists($payKey, payment_method_base()) ? trim(site_setting('payment_' . $payKey . '_destination', '')) : '';
$paySteps = payment_steps_for($payKey);

doc_head('Pesanan berhasil', 'checkout-page', [$style]);
app_nav('orders');
?>
<main class="site-main">
    <div class="wrap">
        <section class="receipt">
            <div class="receipt-head">
                <p class="eyebrow">Pesanan tercatat</p>
                <h1>Terima kasih, pesananmu sudah masuk.</h1>
                <p class="lead">Simpan nomor pesanan berikut. Kamu bisa melihat riwayat lengkap di halaman pesanan.</p>
            </div>
            <?= flash_html() ?>
            <div class="receipt-grid">
                <div class="receipt-card">
                    <div class="receipt-product">
                        <?php if ($image !== ''): ?>
                            <img src="<?= e($image) ?>" alt="Gambar <?= e($order['Nama']) ?>" width="120" height="76">
                        <?php endif; ?>
                        <div>
                            <span>Game</span>
                            <h2><a href="<?= e($detailUrl) ?>"><?= e($order['Nama']) ?></a></h2>
                        </div>
                    </div>
                    <dl class="receipt-list">
                        <div>
                            <dt>Nomor pesanan</dt>
                            <dd class="cell-mono">#<?= (int) $order['ID_TOPUP'] ?></dd>
                        </div>
                        <div>
                            <dt>Status</dt>
                            <dd><span class="badge badge--<?= e($statusKey) ?>"><?= e(order_status_label($order['status'] ?? null)) ?></span></dd>
                        </div>
                        <div>
                            <dt>ID Game</dt>
                            <dd class="cell-mono"><?= e($order['User_ID']) ?></dd>
                        </div>
                        <div>
                            <dt>Email</dt>
                            <dd><?= e($order['Email'] !== null && $order['Email'] !== '' ? $order['Email'] : '-') ?></dd>
                        </div>
                        <div>
                            <dt>Jumlah</dt>
                            <dd><?= e($order['Quantity']) ?> item</dd>
                        </div>
                        <div>
                            <dt>Metode pembayaran</dt>
                            <dd><?= e(payment_method_label($order['payment_method'] ?? null)) ?></dd>
                        </div>
                        <div>
                            <dt>Tanggal</dt>
                            <dd><?= e(tgl($order['Tanggal_Pembelian'] ?? null)) ?></dd>
                        </div>
                    </dl>
                    <div class="receipt-total">
                        <span>Total</span>
                        <strong><?= e(rupiah($order['Price'])) ?></strong>
                    </div>
                </div>
                <aside class="receipt-aside">
                    <p class="eyebrow">Langkah berikutnya</p>
                    <h2>Pesanan tersimpan di akunmu.</h2>
                    <p>Detail pesanan dapat dilihat kapan saja dari halaman pesanan. Untuk top up game lain, kembali ke katalog.</p>
                    <?php if ($statusKey === 'pending' && $payKey !== '' && $paySteps !== []): ?>
                        <div class="receipt-payment">
                            <p class="eyebrow">Pembayaran</p>
                            <h3><?= e($payLabel) ?></h3>
                            <?php if ($payDestination !== ''): ?>
                                <div class="receipt-destination">
                                    <span>Tujuan pembayaran</span>
                                    <strong><?= e($payDestination) ?></strong>
                                </div>
                            <?php endif; ?>
                            <ol>
                                <?php foreach ($paySteps as $step): ?>
                                    <li><?= e($step) ?></li>
                                <?php endforeach; ?>
                            </ol>
                        </div>
                    <?php endif; ?>
                    <div class="receipt-actions">
                        <a class="btn btn--block" href="<?= e($ordersUrl) ?>">Lihat semua pesanan</a>
                        <a class="btn btn--ghost btn--block" href="<?= e($catalogUrl) ?>">Kembali ke katalog</a>
                    </div>
                </aside>
            </div>
        </section>
    </div>
</main>
<?php app_foot(); ?>
