<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/layout.php';
boot();
$admin = require_login('admin');
$style = 'assets/css/admin/dashboard.css';

expire_stale_orders();
$stats = row(
    'SELECT
        (SELECT COUNT(*) FROM images) AS products,
        (SELECT COUNT(*) FROM pengguna) AS users,
        (SELECT COUNT(*) FROM topup) AS orders,
        (SELECT COALESCE(SUM(Price), 0) FROM topup) AS revenue,
        (SELECT COUNT(*) FROM ratings) AS ratings,
        (SELECT COUNT(*) FROM topup WHERE status = ?) AS pending',
    ['pending']
) ?? [];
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

doc_head('Dasbor', '', [$style]);
app_nav('dashboard');
?>
<main class="site-main">
    <div class="wrap">
        <section class="page-head">
            <div>
                <p class="eyebrow">Ringkasan toko</p>
                <h1>Dasbor.</h1>
                <p>Pantau produk, pengguna, dan pesanan terbaru di <?= e(site_setting('site_name', 'UKLS')) ?>.</p>
            </div>
            <div class="page-head__actions">
                <div class="order-stats">
                    <span><strong><?= (int) ($stats['pending'] ?? 0) ?></strong> perlu diproses</span>
                    <span><strong><?= (int) ($stats['ratings'] ?? 0) ?></strong> ulasan</span>
                </div>
            </div>
        </section>
        <?= flash_html() ?>

        <section class="dash-stats" aria-label="Statistik situs">
            <a class="dash-stat" href="<?= e(url('admin/products/index.php')) ?>">
                <span class="dash-stat__label">Produk</span>
                <strong><?= (int) ($stats['products'] ?? 0) ?></strong>
                <small>Game di katalog</small>
            </a>
            <a class="dash-stat" href="<?= e(url('admin/users/index.php')) ?>">
                <span class="dash-stat__label">Pengguna</span>
                <strong><?= (int) ($stats['users'] ?? 0) ?></strong>
                <small>Akun terdaftar</small>
            </a>
            <a class="dash-stat" href="<?= e(url('admin/orders/index.php')) ?>">
                <span class="dash-stat__label">Pesanan</span>
                <strong><?= (int) ($stats['orders'] ?? 0) ?></strong>
                <small><?= (int) ($stats['pending'] ?? 0) ?> menunggu pembayaran</small>
            </a>
            <div class="dash-stat dash-stat--total">
                <span class="dash-stat__label">Nilai pesanan</span>
                <strong><?= e(rupiah($stats['revenue'] ?? 0)) ?></strong>
                <small>Akumulasi semua pesanan</small>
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
                        <table class="data-table dash-orders">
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
