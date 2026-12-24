<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/layout.php';
require_once __DIR__ . '/report_query.php';
boot();
$admin = require_login('admin');
$style = 'assets/css/admin/reports.css';

try {
    $filters = report_filters($_GET);
    $page = report_page($_GET);
} catch (RuntimeException $exception) {
    flash($exception->getMessage(), 'error');
    redirect('admin/reports/index.php');
}

$perPage = 25;
$totals = report_totals($filters);
$totalPages = max(1, (int) ceil($totals['count'] / $perPage));
$page = min($page, $totalPages);
$orders = report_rows($filters, $perPage, ($page - 1) * $perPage);
$activeFilters = array_filter($filters, static fn (string $value): bool => $value !== '');

$reportUrl = static function (array $params, string $path = 'admin/reports/index.php'): string {
    $query = http_build_query($params);
    return url($path) . ($query !== '' ? '?' . $query : '');
};
$exportUrl = $reportUrl($activeFilters, 'admin/reports/export.php');
$resetUrl = url('admin/reports/index.php');
$prevUrl = $page > 1
    ? $reportUrl($activeFilters + ($page - 1 > 1 ? ['page' => $page - 1] : []))
    : '';
$nextUrl = $page < $totalPages
    ? $reportUrl($activeFilters + ['page' => $page + 1])
    : '';
$firstOrder = $orders === [] ? 0 : (($page - 1) * $perPage) + 1;
$lastOrder = $orders === [] ? 0 : $firstOrder + count($orders) - 1;
$statuses = order_statuses();
$methods = payment_method_base();

doc_head('Laporan penjualan', '', [$style]);
app_nav('reports');
?>
<main class="site-main">
    <div class="wrap">
        <section class="page-head">
            <div>
                <p class="eyebrow">Laporan penjualan</p>
                <h1>Laporan penjualan.</h1>
                <p>Tinjau transaksi pesanan berdasarkan tanggal, status, pembayaran, voucher, dan kata kunci. Unduh hasil filter sebagai CSV.</p>
            </div>
            <div class="page-head__actions">
                <a class="btn btn--accent" href="<?= e($exportUrl) ?>">Unduh CSV</a>
            </div>
        </section>
        <?= flash_html() ?>

        <section class="panel report-filters" aria-labelledby="report-filter-title">
            <div class="report-filters__head">
                <div>
                    <h2 id="report-filter-title">Filter laporan</h2>
                    <p>Rentang tanggal memakai tanggal pesanan dibuat. Biarkan kosong untuk semua data.</p>
                </div>
                <?php if ($activeFilters !== []): ?>
                    <a class="btn btn--ghost btn--sm" href="<?= e($resetUrl) ?>">Reset filter</a>
                <?php endif; ?>
            </div>
            <form class="report-filter-form" action="<?= e(url('admin/reports/index.php')) ?>" method="get">
                <div class="field">
                    <label for="report-from">Dari tanggal</label>
                    <input id="report-from" type="date" name="from" value="<?= e($filters['from']) ?>">
                </div>
                <div class="field">
                    <label for="report-to">Sampai tanggal</label>
                    <input id="report-to" type="date" name="to" value="<?= e($filters['to']) ?>">
                </div>
                <div class="field">
                    <label for="report-status">Status</label>
                    <select id="report-status" name="status">
                        <option value="">Semua status</option>
                        <?php foreach ($statuses as $key => $label): ?>
                            <option value="<?= e($key) ?>"<?= $filters['status'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="report-payment">Metode pembayaran</label>
                    <select id="report-payment" name="payment_method">
                        <option value="">Semua metode</option>
                        <?php foreach ($methods as $key => $_label): ?>
                            <option value="<?= e($key) ?>"<?= $filters['payment_method'] === $key ? ' selected' : '' ?>><?= e(payment_method_label($key)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field report-filter-form__voucher">
                    <label for="report-voucher">Kode voucher</label>
                    <input id="report-voucher" type="text" name="voucher" value="<?= e($filters['voucher']) ?>" maxlength="32" placeholder="Contoh: HEMAT10" autocomplete="off" spellcheck="false">
                </div>
                <div class="field report-filter-form__query">
                    <label for="report-query">Cari</label>
                    <input id="report-query" type="search" name="q" value="<?= e($filters['q']) ?>" maxlength="100" placeholder="Invoice, nama, email, ID game, atau pengguna" autocomplete="off">
                </div>
                <div class="report-filter-form__actions">
                    <button class="btn btn--accent" type="submit">Terapkan</button>
                    <a class="btn btn--ghost" href="<?= e($resetUrl) ?>">Bersihkan</a>
                </div>
            </form>
        </section>

        <section class="report-summary" aria-label="Ringkasan laporan penjualan">
            <article class="report-summary__card">
                <span class="report-summary__label">Jumlah pesanan</span>
                <strong><?= e(number_format($totals['count'], 0, ',', '.')) ?></strong>
                <small>Pesanan sesuai filter</small>
            </article>
            <article class="report-summary__card">
                <span class="report-summary__label">Subtotal</span>
                <strong><?= e(rupiah($totals['gross'])) ?></strong>
                <small>Sebelum diskon</small>
            </article>
            <article class="report-summary__card">
                <span class="report-summary__label">Diskon</span>
                <strong><?= e(rupiah($totals['discount'])) ?></strong>
                <small>Total potongan voucher</small>
            </article>
            <article class="report-summary__card report-summary__card--net">
                <span class="report-summary__label">Pendapatan bersih</span>
                <strong><?= e(rupiah($totals['net'])) ?></strong>
                <small>Total setelah diskon</small>
            </article>
        </section>

        <section class="table-card" aria-labelledby="report-table-title">
            <div class="report-table-head">
                <div>
                    <h2 id="report-table-title">Rincian transaksi</h2>
                    <p>
                        <?php if ($orders === []): ?>
                            Tidak ada pesanan yang ditampilkan.
                        <?php else: ?>
                            Menampilkan <?= e(number_format($firstOrder, 0, ',', '.')) ?>–<?= e(number_format($lastOrder, 0, ',', '.')) ?> dari <?= e(number_format($totals['count'], 0, ',', '.')) ?> pesanan.
                        <?php endif; ?>
                    </p>
                </div>
                <a class="btn btn--ghost btn--sm" href="<?= e($exportUrl) ?>">Unduh CSV</a>
            </div>

            <?php if ($orders === []): ?>
                <div class="table-empty">
                    <strong>Tidak ada pesanan yang cocok</strong>
                    <p>Coba ubah rentang tanggal atau bersihkan filter untuk melihat semua transaksi.</p>
                    <a class="btn btn--ghost btn--sm" href="<?= e($resetUrl) ?>">Reset filter</a>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data-table data-table--reports" data-server-pagination>
                        <thead>
                            <tr>
                                <th>Pesanan</th>
                                <th>Tanggal</th>
                                <th>Produk &amp; paket</th>
                                <th>Pelanggan</th>
                                <th>Pembayaran</th>
                                <th>Voucher</th>
                                <th>Total</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <?php
                                $orderId = (int) $order['ID_TOPUP'];
                                $statusKey = order_status_key($order['status'] ?? null);
                                $variantLabel = order_variant_label($order);
                                $subtotal = order_subtotal($order);
                                $discount = order_discount_amount($order);
                                $voucherCode = trim((string) ($order['voucher_code'] ?? ''));
                                $username = trim((string) ($order['Username'] ?? ''));
                                $email = trim((string) ($order['Email'] ?? ''));
                                $isGuest = $order['account_id'] === null;
                                ?>
                                <tr>
                                    <td>
                                        <span class="cell-mono cell-strong">#<?= $orderId ?></span>
                                        <span class="report-sub"><?= e($order['invoice_code'] ?? '-') ?></span>
                                    </td>
                                    <td class="cell-mono"><?= e(tgl($order['Tanggal_Pembelian'] ?? null)) ?></td>
                                    <td>
                                        <strong class="report-product"><?= e($order['Nama']) ?></strong>
                                        <span class="report-sub">Paket: <?= e($variantLabel) ?></span>
                                        <span class="report-sub"><?= e($order['Quantity']) ?> item</span>
                                    </td>
                                    <td>
                                        <strong class="report-product"><?= e($isGuest ? 'Tamu' : ($username !== '' ? $username : 'Pengguna #' . (int) $order['account_id'])) ?></strong>
                                        <span class="report-sub">ID Game: <?= e($order['User_ID']) ?></span>
                                        <?php if ($email !== ''): ?>
                                            <span class="report-sub"><?= e($email) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= e(payment_method_label($order['payment_method'] ?? null)) ?></td>
                                    <td class="cell-mono"><?= e($voucherCode !== '' ? $voucherCode : '-') ?></td>
                                    <td>
                                        <strong class="report-amount"><?= e(rupiah($order['Price'])) ?></strong>
                                        <span class="report-sub">Subtotal <?= e(rupiah($subtotal)) ?></span>
                                        <?php if ($discount > 0): ?>
                                            <span class="report-sub report-sub--discount">Diskon -<?= e(rupiah($discount)) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge badge--<?= e($statusKey) ?>"><?= e($statuses[$statusKey] ?? order_status_label($statusKey)) ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <?php if ($totalPages > 1): ?>
            <nav class="report-pagination" aria-label="Navigasi halaman laporan">
                <?php if ($prevUrl !== ''): ?>
                    <a class="btn btn--ghost btn--sm" href="<?= e($prevUrl) ?>" rel="prev">Sebelumnya</a>
                <?php else: ?>
                    <span class="btn btn--ghost btn--sm is-disabled" aria-disabled="true">Sebelumnya</span>
                <?php endif; ?>
                <span class="report-pagination__status">Halaman <?= e(number_format($page, 0, ',', '.')) ?> dari <?= e(number_format($totalPages, 0, ',', '.')) ?></span>
                <?php if ($nextUrl !== ''): ?>
                    <a class="btn btn--ghost btn--sm" href="<?= e($nextUrl) ?>" rel="next">Berikutnya</a>
                <?php else: ?>
                    <span class="btn btn--ghost btn--sm is-disabled" aria-disabled="true">Berikutnya</span>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>
</main>
<?php app_foot(); ?>
