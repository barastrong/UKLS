<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/layout.php';
boot();
require_login('admin');

$style = ['assets/css/user/orders.css', 'assets/css/admin/orders.css'];
expire_stale_orders();
$statuses = order_statuses();
$dbNow = row('SELECT NOW() AS now_time');
$now = strtotime((string) ($dbNow['now_time'] ?? '')) ?: null;
$orders = rows(
    'SELECT t.*, p.Username
     FROM topup t
     LEFT JOIN pengguna p ON p.ID = t.ID
     ORDER BY t.Tanggal_Pembelian DESC, t.ID_TOPUP DESC'
);
$total = 0.0;
foreach ($orders as $item) {
    $total += (float) $item['Price'];
}

doc_head('Pesanan', '', $style);
app_nav('orders');
?>
<main class="site-main">
    <div class="wrap">
        <section class="page-head">
            <div>
                <p class="eyebrow">Semua transaksi</p>
                <h1>Pesanan masuk.</h1>
                <p>Pantau seluruh top up yang tercatat, termasuk pesanan tamu tanpa akun, ID game tujuan, dan total harga.</p>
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
                <p>Pesanan dari semua pengguna akan muncul di halaman ini.</p>
                <a class="btn" href="<?= e(url('admin/catalog.php')) ?>">Kembali ke katalog</a>
            </section>
        <?php else: ?>
            <section class="list-tools" data-table-tools data-table-unit="pesanan" hidden aria-label="Cari dan filter pesanan">
                <div class="field list-tools__search">
                    <label for="admin-orders-search">Cari pesanan</label>
                    <input id="admin-orders-search" type="search" placeholder="Cari invoice, game, atau akun" data-table-search autocomplete="off">
                </div>
                <p class="list-tools__count" data-table-count aria-live="polite"><?= count($orders) ?> pesanan</p>
                <div class="filter-group" role="group" aria-label="Filter status atau SLA pesanan">
                    <span class="filter-label">Filter</span>
                    <div class="filter-pills">
                        <button class="filter-pill is-active" type="button" data-table-status="" aria-pressed="true">Semua</button>
                        <button class="filter-pill" type="button" data-table-status="overdue" aria-pressed="false">Lewat SLA</button>
                        <?php foreach ($statuses as $key => $label): ?>
                            <button class="filter-pill" type="button" data-table-status="<?= e($key) ?>" aria-pressed="false"><?= e($label) ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
            <section class="table-card">
                <div class="table-wrap" data-table-wrap>
                    <table class="data-table data-table--admin-orders">
                        <thead>
                            <tr>
                                <th>Pesanan</th>
                                <th>Invoice</th>
                                <th>Batas bayar</th>
                                <th>Game</th>
                                <th>Akun</th>
                                <th>ID Game</th>
                                <th>Jumlah</th>
                                <th>Metode</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <?php
                                $orderId = (int) $order['ID_TOPUP'];
                                $image = image_url($order['Image_path'] ?? '');
                                $detailUrl = url('admin/game.php?id=' . (int) $order['ID_PIC']);
                                $username = (string) ($order['Username'] ?? '');
                                $isGuest = $order['ID'] === null;
                                $statusKey = order_status_key($order['status'] ?? null);
                                $overdue = order_sla_overdue($order, $now);
                                $filterStatus = $overdue ? $statusKey . ' overdue' : $statusKey;
                                $actions = order_admin_actions($statusKey);
                                $voucherCode = trim((string) ($order['voucher_code'] ?? ''));
                                $discountAmount = order_discount_amount($order);
                                $invoiceCode = (string) ($order['invoice_code'] ?? '');
                                $variantLabel = order_variant_label($order);
                                $accountData = order_account_data($order);
                                $filterParts = [
                                    '#' . $orderId,
                                    $invoiceCode,
                                    $order['Nama'],
                                    $order['User_ID'],
                                    $isGuest ? 'Tamu' : $username,
                                    (string) ($order['Email'] ?? ''),
                                    $isGuest ? '' : 'ID akun #' . (int) $order['ID'],
                                    $variantLabel,
                                ];
                                foreach ($accountData as $account) {
                                    $filterParts[] = $account['label'] . ' ' . $account['value'];
                                }
                                $filterText = implode(' ', $filterParts);
                                ?>
                                <tr data-table-row data-filter-status="<?= e($filterStatus) ?>" data-filter-text="<?= e($filterText) ?>">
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
                                    <td>
                                        <strong class="order-user"><?= e($isGuest ? 'Tamu' : ($username !== '' ? $username : 'Pengguna #' . (int) $order['ID'])) ?></strong>
                                        <span class="order-date"><?= $isGuest ? 'Tanpa akun · ' . e($order['Email']) : 'ID akun #' . (int) $order['ID'] ?></span>
                                    </td>
                                    <td class="cell-mono">
                                        <?= e($order['User_ID']) ?>
                                        <?php foreach ($accountData as $account): ?>
                                            <?php if ($account['key'] === 'game_id' || $account['key'] === '') { continue; } ?>
                                            <span class="order-date"><?= e($account['label']) ?>: <?= e($account['value']) ?></span>
                                        <?php endforeach; ?>
                                    </td>
                                    <td><?= e($order['Quantity']) ?> item</td>
                                    <td><?= e(payment_method_label($order['payment_method'] ?? null)) ?></td>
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
                                        <div class="order-status">
                                            <span class="badge badge--<?= e($statusKey) ?>"><?= e($statuses[$statusKey]) ?></span>
                                            <?php if ($overdue): ?>
                                                <span class="badge badge--overdue" title="Menunggu verifikasi lebih dari 1 jam atau diproses lebih dari 24 jam.">Lewat SLA</span>
                                            <?php endif; ?>
                                            <?php if (!empty($order['payment_note'])): ?>
                                                <p class="order-note"><?= e($order['payment_note']) ?></p>
                                            <?php endif; ?>
                                            <?php foreach ($actions as $target => $label): ?>
                                                <?php $needsNote = ($statusKey === 'menunggu_verifikasi' && $target === 'pending') || ($statusKey === 'diproses' && $target === 'gagal'); ?>
                                                <form class="status-form" action="<?= e(url('admin/orders/status.php')) ?>" method="post">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="Id_TOPUP" value="<?= $orderId ?>">
                                                    <input type="hidden" name="status" value="<?= e($target) ?>">
                                                    <div class="field">
                                                        <input type="text" name="note" maxlength="255" placeholder="<?= $needsNote ? 'Catatan wajib diisi' : 'Catatan (opsional)' ?>" aria-label="Catatan untuk status <?= e($label) ?> pesanan #<?= $orderId ?>"<?= $needsNote ? ' required' : '' ?>>
                                                    </div>
                                                    <button class="btn btn--ghost btn--sm" type="submit"><?= e($label) ?></button>
                                                </form>
                                            <?php endforeach; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="order-actions">
                                            <a class="btn btn--ghost btn--sm" href="<?= e(url('admin/orders/receipt.php?id=' . $orderId)) ?>">Struk</a>
                                            <form class="inline-form" action="<?= e(url('admin/orders/delete.php')) ?>" method="post">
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
                <p class="table-foot">Pesanan berstatus Menunggu verifikasi lebih dari 1 jam atau Diproses lebih dari 24 jam ditandai Lewat SLA. Menghapus pesanan bersifat permanen dan berlaku untuk semua akun.</p>
            </section>
        <?php endif; ?>
    </div>
</main>
<?php app_foot(); ?>
