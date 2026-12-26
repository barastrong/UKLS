<?php
declare(strict_types=1);

$requiredLevel = $requiredLevel ?? 'user';
require_once __DIR__ . '/../../app/layout.php';
boot();
$user = require_login($requiredLevel);
$style = $style ?? 'assets/css/user/orders.css';
$base = $user['level'] === 'admin' ? 'admin' : 'user';

expire_stale_orders();
$orders = rows(
    'SELECT t.*, (i.ID_PIC IS NOT NULL) AS product_available
     FROM topup t
     LEFT JOIN images i ON i.ID_PIC = t.ID_PIC
     WHERE t.ID = ?
     ORDER BY t.Tanggal_Pembelian DESC, t.ID_TOPUP DESC',
    [(int) $user['id']]
);
$total = 0.0;
foreach ($orders as $item) {
    $total += (float) $item['Price'];
}
$statuses = order_statuses();
$histories = order_histories(array_map(static fn(array $order): int => (int) $order['ID_TOPUP'], $orders));

doc_head('Pesanan', '', [$style]);
app_nav('orders');
?>
<main class="site-main">
    <div class="wrap">
        <section class="page-head">
            <div>
                <p class="eyebrow">Riwayat transaksi</p>
                <h1>Pesananmu.</h1>
                <p>Semua top up yang pernah dibuat dari akun ini, lengkap dengan ID game dan total harga.</p>
            </div>
            <div class="page-head__actions">
                <div class="order-stats">
                    <span><strong><?= count($orders) ?></strong> pesanan</span>
                    <span><strong><?= e(rupiah($total)) ?></strong> total</span>
                </div>
            </div>
        </section>
        <?= flash_html() ?>

        <?php if ($orders === []): ?>
            <section class="empty-state">
                <h2>Belum ada pesanan</h2>
                <p>Pesanan yang kamu buat akan muncul di sini. Mulai dengan memilih game di katalog.</p>
                <a class="btn" href="<?= e(url($base . '/catalog.php')) ?>">Buka katalog</a>
            </section>
        <?php else: ?>
            <section class="list-tools" data-table-tools data-table-unit="pesanan" hidden aria-label="Cari dan filter pesanan">
                <div class="field list-tools__search">
                    <label for="user-orders-search">Cari pesanan</label>
                    <input id="user-orders-search" type="search" placeholder="Cari invoice, game, atau ID" data-table-search autocomplete="off">
                </div>
                <p class="list-tools__count" data-table-count aria-live="polite"><?= count($orders) ?> pesanan</p>
                <div class="filter-group" role="group" aria-label="Filter status pesanan">
                    <span class="filter-label">Status</span>
                    <div class="filter-pills">
                        <button class="filter-pill is-active" type="button" data-table-status="" aria-pressed="true">Semua</button>
                        <?php foreach ($statuses as $key => $label): ?>
                            <button class="filter-pill" type="button" data-table-status="<?= e($key) ?>" aria-pressed="false"><?= e($label) ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
            <section class="table-card">
                <div class="table-wrap" data-table-wrap>
                    <table class="data-table data-table--orders">
                        <thead>
                            <tr>
                                <th>Pesanan</th>
                                <th>Invoice</th>
                                <th>Batas bayar</th>
                                <th>Game</th>
                                <th>ID Game</th>
                                <th>Jumlah</th>
                                <th>Metode</th>
                                <th>Status</th>
                                <th>Total</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <?php
                                $orderId = (int) $order['ID_TOPUP'];
                                $image = image_url($order['Image_path'] ?? '');
                                $detailUrl = url($base . '/game.php?id=' . (int) $order['ID_PIC']);
                                $statusKey = order_status_key($order['status'] ?? null);
                                $voucherCode = trim((string) ($order['voucher_code'] ?? ''));
                                $discountAmount = order_discount_amount($order);
                                $invoiceCode = (string) ($order['invoice_code'] ?? '');
                                $variantLabel = order_variant_label($order);
                                $accountData = order_account_data($order);
                                $filterParts = ['#' . $orderId, $invoiceCode, $order['Nama'], $order['User_ID'], $variantLabel];
                                foreach ($accountData as $account) {
                                    $filterParts[] = $account['label'] . ' ' . $account['value'];
                                }
                                $filterText = implode(' ', $filterParts);
                                $canReorder = (int) ($order['product_available'] ?? 0) === 1
                                    && in_array($statusKey, ['selesai', 'gagal', 'dibatalkan', 'kedaluwarsa'], true);
                                $reorderUrl = url($base . '/checkout/index.php?id=' . (int) $order['ID_PIC']
                                    . ((int) ($order['variant_id'] ?? 0) > 0 ? '&variant_id=' . (int) $order['variant_id'] : ''));
                                ?>
                                <tr data-table-row data-filter-status="<?= e($statusKey) ?>" data-filter-text="<?= e($filterText) ?>">
                                    <td>
                                        <span class="cell-mono cell-strong">#<?= $orderId ?></span>
                                        <span class="order-date"><?= e(tgl($order['Tanggal_Pembelian'] ?? null)) ?></span>
                                    </td>
                                    <td class="cell-mono"><?= e($order['invoice_code'] ?? '-') ?></td>
                                    <td><?= e(!empty($order['expires_at']) ? tgl($order['expires_at']) : '-') ?></td>
                                    <td>
                                        <div class="table-product">
                                            <?php if ($image !== ''): ?>
                                                <img class="table-thumb" src="<?= e($image) ?>" alt="" width="56" height="40" loading="lazy">
                                            <?php endif; ?>
                                            <div>
                                                <strong><?= e($order['Nama']) ?></strong>
                                                <span class="order-date">Paket: <?= e($variantLabel) ?></span>
                                                <a class="order-link" href="<?= e($detailUrl) ?>">Lihat game</a>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="cell-mono"><?= e($order['User_ID']) ?></td>
                                    <td><?= e($order['Quantity']) ?> item</td>
                                    <td><?= e(payment_method_label($order['payment_method'] ?? null)) ?></td>
                                    <td>
                                        <span class="badge badge--<?= e($statusKey) ?>"><?= e(order_status_label($order['status'] ?? null)) ?></span>
                                        <?php if (!empty($order['payment_note'])): ?>
                                            <span class="order-note"><?= e($order['payment_note']) ?></span>
                                        <?php endif; ?>
                                        <details class="order-history">
                                            <summary>Riwayat</summary>
                                            <div class="order-history__body">
                                                <?php if ($accountData !== []): ?>
                                                    <dl class="order-account">
                                                        <?php foreach ($accountData as $account): ?>
                                                            <div>
                                                                <dt><?= e($account['label']) ?></dt>
                                                                <dd><?= e($account['value']) ?></dd>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </dl>
                                                <?php endif; ?>
                                                <?php render_order_timeline($histories[$orderId] ?? [], ''); ?>
                                            </div>
                                        </details>
                                    </td>
                                    <td class="cell-strong">
                                        <?= e(rupiah($order['Price'])) ?>
                                        <?php if ($discountAmount > 0): ?>
                                            <span class="order-breakdown">
                                                <span>Subtotal <?= e(rupiah(order_subtotal($order))) ?></span>
                                                <span class="order-breakdown__discount">Voucher <?= e($voucherCode !== '' ? $voucherCode : 'diskon') ?> -<?= e(rupiah($discountAmount)) ?></span>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="order-actions">
                                            <?php if ($canReorder): ?>
                                                <a class="btn btn--sm" href="<?= e($reorderUrl) ?>">Pesan lagi</a>
                                            <?php endif; ?>
                                            <a class="btn btn--ghost btn--sm" href="<?= e(url($base . '/receipt/index.php?id=' . $orderId)) ?>">Struk</a>
                                            <form class="inline-form" action="<?= e(url($base . '/orders/delete.php')) ?>" method="post">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="Id_TOPUP" value="<?= $orderId ?>">
                                                <button class="btn btn--danger" type="submit">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="table-empty" data-table-empty hidden>
                    <strong>Tidak ada pesanan yang cocok</strong>
                    <p>Coba kata kunci lain atau ubah filter status.</p>
                    <button class="btn btn--ghost btn--sm" type="button" data-table-reset>Reset filter</button>
                </div>
                <p class="table-foot">Menghapus pesanan bersifat permanen dan tidak bisa dibatalkan.</p>
            </section>
        <?php endif; ?>
    </div>
</main>
<?php app_foot(); ?>
