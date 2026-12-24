<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/layout.php';
boot();
$admin = require_login('admin');
$style = 'assets/css/admin/dashboard.css';

expire_stale_orders();

$rangeOptions = [
    '7d' => '7 hari',
    '30d' => '30 hari',
    'month' => 'Bulan ini',
    'all' => 'Semua',
];
$range = field('range', '30d', $_GET);
if (!array_key_exists($range, $rangeOptions)) {
    $range = '30d';
}

$today = (string) ((row('SELECT CURDATE() AS today')['today'] ?? '') ?: date('Y-m-d'));
$todayDate = new DateTimeImmutable($today);
$currentStart = null;
$currentEnd = null;
$previousStart = null;
$previousEnd = null;
if ($range !== 'all') {
    $currentEnd = $todayDate->modify('+1 day')->format('Y-m-d');
    if ($range === 'month') {
        $monthStart = $todayDate->modify('first day of this month');
        $currentStart = $monthStart->format('Y-m-d');
        $previousStart = $monthStart->modify('-1 month')->format('Y-m-d');
        $previousEnd = $currentStart;
    } else {
        $days = $range === '7d' ? 7 : 30;
        $currentStart = $todayDate->modify('-' . ($days - 1) . ' days')->format('Y-m-d');
        $previousStart = (new DateTimeImmutable($currentStart))->modify('-' . $days . ' days')->format('Y-m-d');
        $previousEnd = $currentStart;
    }
}
$hasPrevious = $previousStart !== null && $previousEnd !== null;

$windowSql = static function (?string $start, ?string $end): array {
    $conditions = [];
    $params = [];
    if ($start !== null) {
        $conditions[] = 't.Tanggal_Pembelian >= ?';
        $params[] = $start . ' 00:00:00';
    }
    if ($end !== null) {
        $conditions[] = 't.Tanggal_Pembelian < ?';
        $params[] = $end . ' 00:00:00';
    }
    return [$conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions), $params];
};

$validSql = "t.status IN ('diproses', 'selesai')";
$periodMetrics = static function (?string $start, ?string $end) use ($windowSql, $validSql): array {
    [$where, $params] = $windowSql($start, $end);
    $result = row(
        "SELECT COUNT(*) AS total_orders,
                COALESCE(SUM(CASE WHEN {$validSql} THEN 1 ELSE 0 END), 0) AS valid_orders,
                COALESCE(SUM(CASE WHEN {$validSql} THEN t.Price ELSE 0 END), 0) AS valid_revenue,
                COALESCE(SUM(t.discount_amount), 0) AS discounts
         FROM topup t
         {$where}",
        $params
    ) ?? [];
    $validOrders = (int) ($result['valid_orders'] ?? 0);
    $validRevenue = (float) ($result['valid_revenue'] ?? 0);
    return [
        'total_orders' => (int) ($result['total_orders'] ?? 0),
        'valid_orders' => $validOrders,
        'valid_revenue' => $validRevenue,
        'average_valid' => $validOrders > 0 ? $validRevenue / $validOrders : 0.0,
        'discounts' => (float) ($result['discounts'] ?? 0),
    ];
};

$current = $periodMetrics($currentStart, $currentEnd);
$previous = $hasPrevious ? $periodMetrics($previousStart, $previousEnd) : null;

$delta = static function (float $value, float $previousValue, bool $positiveIsGood = true) use ($hasPrevious): ?array {
    if (!$hasPrevious) {
        return null;
    }
    if ($previousValue == 0.0) {
        if ($value == 0.0) {
            return ['label' => '0,0%', 'class' => 'is-flat'];
        }
        return ['label' => 'Baru', 'class' => $positiveIsGood ? 'is-good' : 'is-bad'];
    }
    $percent = (($value - $previousValue) / $previousValue) * 100;
    $class = $percent > 0
        ? ($positiveIsGood ? 'is-good' : 'is-bad')
        : ($percent < 0 ? ($positiveIsGood ? 'is-bad' : 'is-good') : 'is-flat');
    return [
        'label' => ($percent > 0 ? '+' : ($percent < 0 ? '-' : '')) . number_format(abs($percent), 1, ',', '.') . '%',
        'class' => $class,
    ];
};

$stats = row(
    'SELECT
        (SELECT COUNT(*) FROM images) AS products,
        (SELECT COUNT(*) FROM pengguna) AS users,
        (SELECT COUNT(*) FROM topup) AS orders,
        (SELECT COUNT(*) FROM ratings) AS ratings,
        (SELECT COUNT(*) FROM topup WHERE status = ?) AS pending',
    ['pending']
) ?? [];

$monthShort = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
$monthFull = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];

$trend = [];
if ($range === 'all') {
    $firstRaw = row('SELECT MIN(Tanggal_Pembelian) AS first_order FROM topup')['first_order'] ?? null;
    $firstDate = $firstRaw ? new DateTimeImmutable(substr((string) $firstRaw, 0, 10)) : new DateTimeImmutable($today);
    if ($firstDate > $todayDate) {
        $firstDate = $todayDate;
    }
    $cursor = $firstDate->modify('first day of this month');
    $lastMonth = $todayDate->modify('first day of this month');
    $trendRows = rows(
        "SELECT DATE_FORMAT(t.Tanggal_Pembelian, '%Y-%m') AS bucket,
                COALESCE(SUM(CASE WHEN {$validSql} THEN t.Price ELSE 0 END), 0) AS valid_revenue,
                COUNT(*) AS total_orders
         FROM topup t
         WHERE t.Tanggal_Pembelian IS NOT NULL
         GROUP BY bucket"
    );
    $trendMap = [];
    foreach ($trendRows as $trendRow) {
        $trendMap[(string) $trendRow['bucket']] = [
            'value' => (float) $trendRow['valid_revenue'],
            'orders' => (int) $trendRow['total_orders'],
        ];
    }
    while ($cursor <= $lastMonth) {
        $key = $cursor->format('Y-m');
        $month = (int) $cursor->format('n');
        $trend[] = [
            'label' => $monthShort[$month] . ' ' . $cursor->format('Y'),
            'full' => $monthFull[$month] . ' ' . $cursor->format('Y'),
            'value' => $trendMap[$key]['value'] ?? 0.0,
            'orders' => $trendMap[$key]['orders'] ?? 0,
        ];
        $cursor = $cursor->modify('+1 month');
    }
} else {
    [$where, $params] = $windowSql($currentStart, $currentEnd);
    $trendRows = rows(
        "SELECT DATE(t.Tanggal_Pembelian) AS bucket,
                COALESCE(SUM(CASE WHEN {$validSql} THEN t.Price ELSE 0 END), 0) AS valid_revenue,
                COUNT(*) AS total_orders
         FROM topup t
         {$where}
         GROUP BY bucket",
        $params
    );
    $trendMap = [];
    foreach ($trendRows as $trendRow) {
        $trendMap[(string) $trendRow['bucket']] = [
            'value' => (float) $trendRow['valid_revenue'],
            'orders' => (int) $trendRow['total_orders'],
        ];
    }
    $cursor = new DateTimeImmutable((string) $currentStart);
    $lastDay = new DateTimeImmutable($today);
    while ($cursor <= $lastDay) {
        $key = $cursor->format('Y-m-d');
        $month = (int) $cursor->format('n');
        $trend[] = [
            'label' => $cursor->format('d/m'),
            'full' => $cursor->format('j') . ' ' . $monthFull[$month] . ' ' . $cursor->format('Y'),
            'value' => $trendMap[$key]['value'] ?? 0.0,
            'orders' => $trendMap[$key]['orders'] ?? 0,
        ];
        $cursor = $cursor->modify('+1 day');
    }
}
$trendMax = 0.0;
foreach ($trend as $point) {
    $trendMax = max($trendMax, $point['value']);
}
$labelStep = max(1, (int) ceil(count($trend) / 6));
$lastTrendIndex = count($trend) - 1;
foreach ($trend as $index => &$point) {
    $point['height'] = $trendMax > 0 ? ($point['value'] / $trendMax) * 100 : 0.0;
    $point['show_label'] = ($index % $labelStep === 0) || $index === $lastTrendIndex;
}
unset($point);

[$windowWhere, $windowParams] = $windowSql($currentStart, $currentEnd);
$topProducts = rows(
    "SELECT COALESCE(NULLIF(TRIM(t.Nama), ''), 'Tanpa nama') AS product_name,
            COALESCE(SUM(CASE WHEN {$validSql} THEN 1 ELSE 0 END), 0) AS valid_orders,
            COALESCE(SUM(CASE WHEN {$validSql} THEN t.Price ELSE 0 END), 0) AS valid_revenue
     FROM topup t
     {$windowWhere}
     GROUP BY product_name
     ORDER BY valid_revenue DESC, valid_orders DESC, product_name ASC
     LIMIT 5",
    $windowParams
);
$voucherWhere = ($windowWhere === '' ? 'WHERE ' : $windowWhere . ' AND ')
    . "TRIM(COALESCE(t.voucher_code, '')) <> ''";
$topVouchers = rows(
    "SELECT UPPER(TRIM(t.voucher_code)) AS voucher_code,
            COUNT(*) AS uses,
            COALESCE(SUM(t.discount_amount), 0) AS discount,
            COALESCE(SUM(CASE WHEN {$validSql} THEN t.Price ELSE 0 END), 0) AS valid_revenue
     FROM topup t
     {$voucherWhere}
     GROUP BY UPPER(TRIM(t.voucher_code))
     ORDER BY uses DESC, voucher_code ASC
     LIMIT 5",
    $windowParams
);

$recentOrders = rows(
    'SELECT t.ID_TOPUP, t.ID, t.Nama, t.Price, t.Tanggal_Pembelian, t.status, p.Username
     FROM topup t
     LEFT JOIN pengguna p ON p.ID = t.ID
     ORDER BY t.Tanggal_Pembelian DESC, t.ID_TOPUP DESC
     LIMIT 5'
);
$recentUsers = rows(
    'SELECT ID, Username, Email, Level, Tanggal_Register
     FROM pengguna
     ORDER BY Tanggal_Register DESC, ID DESC
     LIMIT 5'
);

$revenueDelta = $delta($current['valid_revenue'], $previous['valid_revenue'] ?? 0.0);
$ordersDelta = $delta((float) $current['total_orders'], (float) ($previous['total_orders'] ?? 0));
$averageDelta = $delta($current['average_valid'], $previous['average_valid'] ?? 0.0);
$discountDelta = $delta($current['discounts'], $previous['discounts'] ?? 0.0, false);
$rangeLabel = $rangeOptions[$range];

doc_head('Dasbor', '', [$style]);
app_nav('dashboard');
?>
<main class="site-main">
    <div class="wrap">
        <section class="page-head">
            <div>
                <p class="eyebrow">Ringkasan toko</p>
                <h1>Dasbor.</h1>
                <p>Pantau performa penjualan, produk, dan pesanan terbaru di <?= e(site_setting('site_name', 'UKLS')) ?>.</p>
            </div>
            <div class="page-head__actions">
                <div class="order-stats">
                    <span><strong><?= (int) ($stats['pending'] ?? 0) ?></strong> perlu diproses</span>
                    <span><strong><?= (int) ($stats['ratings'] ?? 0) ?></strong> ulasan</span>
                    <span><strong><?= (int) ($stats['products'] ?? 0) ?></strong> produk</span>
                    <span><strong><?= (int) ($stats['users'] ?? 0) ?></strong> pengguna</span>
                </div>
            </div>
        </section>
        <?= flash_html() ?>

        <section class="dash-range-bar" aria-label="Periode analitik">
            <div>
                <span class="dash-range-bar__label">Periode</span>
                <strong><?= e($rangeLabel) ?></strong>
            </div>
            <nav class="filter-pills" aria-label="Pilih periode">
                <?php foreach ($rangeOptions as $key => $label): ?>
                    <a class="filter-pill<?= $range === $key ? ' is-active' : '' ?>" href="<?= e(url('admin/dashboard.php?range=' . rawurlencode($key))) ?>"<?= $range === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
                <?php endforeach; ?>
            </nav>
        </section>

        <section class="dash-kpis" aria-label="Indikator utama">
            <article class="dash-kpi dash-kpi--primary">
                <div class="dash-kpi__head">
                    <span class="dash-kpi__label">Pendapatan valid</span>
                    <?php if ($revenueDelta !== null): ?>
                        <span class="dash-delta <?= e($revenueDelta['class']) ?>"><?= e($revenueDelta['label']) ?></span>
                    <?php endif; ?>
                </div>
                <strong><?= e(rupiah($current['valid_revenue'])) ?></strong>
                <small><?= $hasPrevious ? 'Sebelumnya ' . e(rupiah($previous['valid_revenue'])) : 'Seluruh riwayat pesanan' ?></small>
            </article>
            <article class="dash-kpi">
                <div class="dash-kpi__head">
                    <span class="dash-kpi__label">Pesanan</span>
                    <?php if ($ordersDelta !== null): ?>
                        <span class="dash-delta <?= e($ordersDelta['class']) ?>"><?= e($ordersDelta['label']) ?></span>
                    <?php endif; ?>
                </div>
                <strong><?= (int) $current['total_orders'] ?></strong>
                <small><?= (int) $current['valid_orders'] ?> valid<?= $hasPrevious ? ' · sebelumnya ' . (int) $previous['total_orders'] : '' ?></small>
            </article>
            <article class="dash-kpi">
                <div class="dash-kpi__head">
                    <span class="dash-kpi__label">Rata-rata valid</span>
                    <?php if ($averageDelta !== null): ?>
                        <span class="dash-delta <?= e($averageDelta['class']) ?>"><?= e($averageDelta['label']) ?></span>
                    <?php endif; ?>
                </div>
                <strong><?= e(rupiah($current['average_valid'])) ?></strong>
                <small><?= $hasPrevious ? 'Sebelumnya ' . e(rupiah($previous['average_valid'])) : 'Per pesanan valid' ?></small>
            </article>
            <article class="dash-kpi">
                <div class="dash-kpi__head">
                    <span class="dash-kpi__label">Diskon</span>
                    <?php if ($discountDelta !== null): ?>
                        <span class="dash-delta <?= e($discountDelta['class']) ?>"><?= e($discountDelta['label']) ?></span>
                    <?php endif; ?>
                </div>
                <strong><?= e(rupiah($current['discounts'])) ?></strong>
                <small><?= $hasPrevious ? 'Sebelumnya ' . e(rupiah($previous['discounts'])) : 'Total potongan voucher' ?></small>
            </article>
        </section>

        <section class="dash-analytics">
            <section class="panel dash-trend" aria-labelledby="trend-title">
                <div class="dash-card-head">
                    <div>
                        <h2 id="trend-title">Tren pendapatan valid</h2>
                        <p><?= $range === 'all' ? 'Agregat bulanan' : 'Agregat harian' ?> dari pesanan berstatus diproses dan selesai.</p>
                    </div>
                    <strong class="dash-trend__total"><?= e(rupiah($current['valid_revenue'])) ?></strong>
                </div>
                <div class="dash-chart-scroll">
                    <div class="dash-chart" role="img" aria-label="Tren pendapatan valid <?= e($rangeLabel) ?>, total <?= e(rupiah($current['valid_revenue'])) ?>">
                        <?php foreach ($trend as $point): ?>
                            <div class="dash-chart__item" title="<?= e($point['full'] . ': ' . rupiah($point['value']) . ' · ' . $point['orders'] . ' pesanan') ?>">
                                <div class="dash-chart__track">
                                    <?php if ($point['value'] > 0): ?>
                                        <span class="dash-chart__bar" style="--h: <?= number_format($point['height'], 1, '.', '') ?>%"></span>
                                    <?php endif; ?>
                                </div>
                                <span class="dash-chart__label"><?= $point['show_label'] ? e($point['label']) : '&nbsp;' ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

            <div class="dash-side">
                <section class="panel dash-panel">
                    <div class="dash-panel__head">
                        <h2>Produk teratas</h2>
                        <a href="<?= e(url('admin/reports/index.php')) ?>">Laporan</a>
                    </div>
                    <?php if ($topProducts === []): ?>
                        <p class="dash-muted">Belum ada pesanan pada periode ini.</p>
                    <?php else: ?>
                        <ol class="dash-rank">
                            <?php foreach ($topProducts as $index => $product): ?>
                                <li>
                                    <span class="dash-rank__num"><?= $index + 1 ?></span>
                                    <div>
                                        <strong><?= e($product['product_name']) ?></strong>
                                        <small><?= (int) $product['valid_orders'] ?> pesanan valid</small>
                                    </div>
                                    <span class="dash-rank__value"><?= e(rupiah($product['valid_revenue'])) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    <?php endif; ?>
                </section>

                <section class="panel dash-panel">
                    <div class="dash-panel__head">
                        <h2>Voucher terpakai</h2>
                    </div>
                    <?php if ($topVouchers === []): ?>
                        <p class="dash-muted">Belum ada voucher yang digunakan pada periode ini.</p>
                    <?php else: ?>
                        <ol class="dash-rank">
                            <?php foreach ($topVouchers as $index => $voucher): ?>
                                <li>
                                    <span class="dash-rank__num"><?= $index + 1 ?></span>
                                    <div>
                                        <strong class="cell-mono"><?= e($voucher['voucher_code']) ?></strong>
                                        <small><?= (int) $voucher['uses'] ?> pakai · diskon <?= e(rupiah($voucher['discount'])) ?></small>
                                    </div>
                                    <span class="dash-rank__value"><?= e(rupiah($voucher['valid_revenue'])) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    <?php endif; ?>
                </section>
            </div>
        </section>

        <div class="dash-columns">
            <section class="table-card">
                <div class="dash-card-head">
                    <div>
                        <h2>Pesanan terbaru</h2>
                        <p>Lima transaksi terakhir yang masuk.</p>
                    </div>
                    <a class="btn btn--ghost btn--sm" href="<?= e(url('admin/orders/index.php')) ?>">Semua pesanan</a>
                </div>
                <?php if ($recentOrders === []): ?>
                    <div class="dash-empty">
                        <p>Belum ada pesanan masuk.</p>
                        <a class="btn btn--sm" href="<?= e(url('admin/products/create.php')) ?>">Tambah produk</a>
                    </div>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data-table dash-orders" data-table-unit="pesanan">
                            <thead>
                                <tr>
                                    <th>Pesanan</th>
                                    <th>Game</th>
                                    <th>Akun</th>
                                    <th>Status</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentOrders as $order): ?>
                                    <?php
                                    $status = order_status_key(isset($order['status']) ? (string) $order['status'] : null);
                                    $username = (string) ($order['Username'] ?? '');
                                    $isGuest = $order['ID'] === null;
                                    ?>
                                    <tr>
                                        <td>
                                            <span class="cell-mono cell-strong">#<?= (int) $order['ID_TOPUP'] ?></span>
                                            <span class="order-date"><?= e(tgl($order['Tanggal_Pembelian'] ?? null)) ?></span>
                                        </td>
                                        <td><strong class="dash-row-title"><?= e($order['Nama']) ?></strong></td>
                                        <td><?= e($isGuest ? 'Tamu' : ($username !== '' ? $username : 'Pengguna #' . (int) $order['ID'])) ?></td>
                                        <td><span class="badge badge--<?= e($status) ?>"><?= e(order_status_label($status)) ?></span></td>
                                        <td class="cell-strong"><?= e(rupiah($order['Price'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>

            <div class="dash-side">
                <section class="panel dash-panel">
                    <h2>Akses cepat</h2>
                    <div class="dash-links">
                        <a href="<?= e(url('admin/products/index.php')) ?>">
                            <strong>Kelola produk</strong>
                            <small>Ubah harga, gambar, dan deskripsi game</small>
                        </a>
                        <a href="<?= e(url('admin/products/create.php')) ?>">
                            <strong>Tambah produk</strong>
                            <small>Masukkan game baru ke katalog</small>
                        </a>
                        <a href="<?= e(url('admin/settings/index.php')) ?>">
                            <strong>Pengaturan situs</strong>
                            <small>Identitas, teks, dan metode pembayaran</small>
                        </a>
                        <a href="<?= e(url('admin/reports/index.php')) ?>">
                            <strong>Laporan penjualan</strong>
                            <small>Ringkasan transaksi dan unduh CSV</small>
                        </a>
                        <a href="<?= e(url('admin/catalog.php')) ?>">
                            <strong>Lihat katalog</strong>
                            <small>Buka tampilan publik toko</small>
                        </a>
                    </div>
                </section>

                <section class="panel dash-panel">
                    <h2>Pengguna terbaru</h2>
                    <?php if ($recentUsers === []): ?>
                        <p>Belum ada pengguna terdaftar.</p>
                    <?php else: ?>
                        <ul class="dash-users">
                            <?php foreach ($recentUsers as $account): ?>
                                <?php $level = (string) ($account['Level'] ?? 'user'); ?>
                                <li>
                                    <span class="avatar" aria-hidden="true"><?= e(initial((string) $account['Username'])) ?></span>
                                    <div>
                                        <strong><?= e($account['Username']) ?></strong>
                                        <small><?= e(($account['Email'] ?? '') !== '' ? $account['Email'] : 'Email belum diisi') ?></small>
                                    </div>
                                    <span class="badge <?= $level === 'admin' ? 'badge--admin' : 'badge--user' ?>"><?= e($level) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </section>
            </div>
        </div>
    </div>
</main>
<?php app_foot(); ?>
