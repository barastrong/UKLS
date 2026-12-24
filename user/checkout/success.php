<?php
declare(strict_types=1);

$requiredLevel = $requiredLevel ?? 'user';
require_once __DIR__ . '/../../app/layout.php';
boot();
$user = $requiredLevel === 'admin' ? require_login('admin') : current_user();
$style = $style ?? 'assets/css/user/checkout.css';
$base = $user && $user['level'] === 'admin' ? 'admin' : 'user';
$fallbackPath = $user !== null ? $base . '/orders/index.php' : $base . '/catalog.php';

$orderId = isset($_SESSION['last_order']) ? (int) $_SESSION['last_order'] : 0;
if ($orderId < 1) {
    flash('Tidak ada pesanan untuk ditampilkan.', 'info');
    redirect($fallbackPath);
}

expire_stale_orders();
$order = $orderId > 0 ? find_order_for_viewer($orderId, $user, $_SESSION, true) : null;
if (!$order) {
    flash('Pesanan tidak ditemukan.', 'error');
    redirect($fallbackPath);
}

$image = image_url($order['Image_path'] ?? '');
$ordersUrl = url($base . '/orders/index.php');
$catalogUrl = url($base . '/catalog.php');
$receiptUrl = url($base . '/receipt/index.php?id=' . $orderId);
$detailUrl = url($base . '/game.php?id=' . (int) $order['ID_PIC']);
$statusKey = order_status_key($order['status'] ?? null);
$payKey = (string) ($order['payment_method'] ?? '');
$payLabel = payment_method_label($payKey);
$payDestination = array_key_exists($payKey, payment_method_base()) ? trim(site_setting('payment_' . $payKey . '_destination', '')) : '';
$paySteps = payment_steps_for($payKey);
$payQrisImage = $payKey === 'qris' ? payment_qris_image_url() : '';
$voucherCode = trim((string) ($order['voucher_code'] ?? ''));
$discountAmount = order_discount_amount($order);
$hasVoucher = $voucherCode !== '' || $discountAmount > 0;
$subtotal = order_subtotal($order);
$accountData = order_account_data($order);
$history = order_history($orderId);

doc_head('Pesanan berhasil', 'checkout-page', [$style]);
app_nav('orders');
?>
<main class="site-main">
    <div class="wrap">
        <section class="receipt">
            <div class="receipt-head">
                <p class="eyebrow">Pesanan tercatat</p>
                <h1>Terima kasih, pesananmu sudah masuk.</h1>
                <p class="lead"><?= $user !== null ? 'Simpan nomor pesanan berikut. Kamu bisa melihat riwayat lengkap di halaman pesanan.' : 'Simpan nomor pesanan berikut untuk konfirmasi ke admin. Pesanan tanpa akun tidak tersimpan di riwayat.' ?></p>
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
                            <dt>Invoice</dt>
                            <dd class="cell-mono"><?= e($order['invoice_code'] ?? '-') ?></dd>
                        </div>
                        <div>
                            <dt>Status</dt>
                            <dd><span class="badge badge--<?= e($statusKey) ?>"><?= e(order_status_label($order['status'] ?? null)) ?></span></dd>
                        </div>
                        <div>
                            <dt>Batas pembayaran</dt>
                            <dd><?= e(!empty($order['expires_at']) ? tgl($order['expires_at']) : '-') ?></dd>
                        </div>
                        <div>
                            <dt>Paket</dt>
                            <dd><?= e(order_variant_label($order)) ?></dd>
                        </div>
                        <div>
                            <dt>ID Game</dt>
                            <dd class="cell-mono"><?= e($order['User_ID']) ?></dd>
                        </div>
                        <?php foreach ($accountData as $account): ?>
                            <div>
                                <dt><?= e($account['label']) ?></dt>
                                <dd><?= e($account['value']) ?></dd>
                            </div>
                        <?php endforeach; ?>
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
                        <?php if ($hasVoucher): ?>
                            <div>
                                <dt>Subtotal</dt>
                                <dd><?= e(rupiah($subtotal)) ?></dd>
                            </div>
                            <div>
                                <dt>Diskon voucher<?= $voucherCode !== '' ? ' (' . e($voucherCode) . ')' : '' ?></dt>
                                <dd>-<?= e(rupiah($discountAmount)) ?></dd>
                            </div>
                        <?php endif; ?>
                    </dl>
                    <div class="receipt-total">
                        <span>Total</span>
                        <strong><?= e(rupiah($order['Price'])) ?></strong>
                    </div>
                </div>
                <aside class="receipt-aside">
                    <p class="eyebrow">Langkah berikutnya</p>
                    <h2><?= $user !== null ? 'Pesanan tersimpan di akunmu.' : 'Pesananmu sudah tercatat.' ?></h2>
                    <p><?= $user !== null ? 'Detail pesanan dapat dilihat kapan saja dari halaman pesanan.' : 'Simpan nomor pesanan ini untuk konfirmasi ke admin.' ?> Untuk top up game lain, kembali ke katalog.</p>
                    <?php if ($statusKey === 'pending' && $payKey !== '' && $paySteps !== []): ?>
                        <div class="receipt-payment">
                            <p class="eyebrow">Pembayaran</p>
                            <h3><?= e($payLabel) ?></h3>
                            <?php if ($payKey === 'qris'): ?>
                                <div class="qr-pay qr-pay--receipt">
                                    <div class="qr-pay__head">
                                        <span class="qr-pay__brand">QRIS</span>
                                        <span>Scan untuk membayar</span>
                                    </div>
                                    <?php if ($payQrisImage !== ''): ?>
                                        <img class="qr-pay__image" src="<?= e($payQrisImage) ?>" alt="Kode QRIS pembayaran pesanan #<?= (int) $order['ID_TOPUP'] ?>" width="220" height="220">
                                        <dl class="qr-pay__meta">
                                            <div>
                                                <dt>Total bayar</dt>
                                                <dd><?= e(rupiah($order['Price'])) ?></dd>
                                            </div>
                                            <div>
                                                <dt>Nomor pesanan</dt>
                                                <dd class="cell-mono">#<?= (int) $order['ID_TOPUP'] ?></dd>
                                            </div>
                                        </dl>
                                        <p class="qr-pay__note">Nominal sudah sesuai total pesanan. Scan dengan aplikasi e-wallet atau mobile banking.</p>
                                    <?php else: ?>
                                        <p class="qr-pay__missing">Kode QRIS belum tersedia. Hubungi admin untuk menyelesaikan pembayaran.</p>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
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
                        <a class="btn btn--block" href="<?= e($receiptUrl) ?>">Lihat struk</a>
                        <?php if ($user !== null): ?>
                            <a class="btn btn--ghost btn--block" href="<?= e($ordersUrl) ?>">Lihat semua pesanan</a>
                            <a class="btn btn--ghost btn--block" href="<?= e($catalogUrl) ?>">Kembali ke katalog</a>
                        <?php else: ?>
                            <a class="btn btn--ghost btn--block" href="<?= e(url('user/checkout/lookup.php')) ?>">Cek pesanan tamu</a>
                            <a class="btn btn--ghost btn--block" href="<?= e($catalogUrl) ?>">Top up lagi</a>
                        <?php endif; ?>
                    </div>
                </aside>
            </div>
            <?php render_order_timeline($history); ?>
            <?php render_order_proof_panel($order, $user, false); ?>
        </section>
    </div>
</main>
<?php app_foot(); ?>
