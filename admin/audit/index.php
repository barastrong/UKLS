<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/layout.php';
boot();
require_login('admin');
$style = ['assets/css/admin/users.css', 'assets/css/admin/reports.css'];

$pageRaw = $_GET['page'] ?? '1';
$page = is_string($pageRaw) && preg_match('/\A[1-9][0-9]{0,5}\z/', $pageRaw) === 1
    ? (int) $pageRaw
    : 1;
$perPage = 25;
$total = (int) (row('SELECT COUNT(*) AS total FROM admin_audit_log')['total'] ?? 0);
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$logs = $total > 0
    ? rows(
        'SELECT a.*, p.Username
         FROM admin_audit_log a
         LEFT JOIN pengguna p ON p.ID = a.admin_id
         ORDER BY a.ID DESC
         LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage)
    )
    : [];
$firstLog = $logs === [] ? 0 : (($page - 1) * $perPage) + 1;
$lastLog = $logs === [] ? 0 : $firstLog + count($logs) - 1;
$pageUrl = static function (int $target): string {
    return url('admin/audit/index.php') . ($target > 1 ? '?page=' . $target : '');
};
$prevUrl = $page > 1 ? $pageUrl($page - 1) : '';
$nextUrl = $page < $totalPages ? $pageUrl($page + 1) : '';
$actionLabels = [
    'settings.update' => 'Memperbarui pengaturan situs',
    'product.create' => 'Menambah produk',
    'product.update' => 'Memperbarui produk',
    'product.delete' => 'Menghapus produk',
    'voucher.create' => 'Menambah voucher',
    'voucher.update' => 'Memperbarui voucher',
    'voucher.delete' => 'Menghapus voucher',
    'order.status' => 'Mengubah status pesanan',
    'order.delete' => 'Menghapus pesanan',
    'user.update' => 'Memperbarui pengguna',
    'user.delete' => 'Menghapus pengguna',
];

doc_head('Audit admin', '', $style);
app_nav('audit');
?>
<main class="site-main">
    <div class="wrap">
        <section class="page-head">
            <div>
                <p class="eyebrow">Jejak aktivitas</p>
                <h1>Audit admin.</h1>
                <p>Catatan perubahan penting yang dilakukan admin, termasuk waktu, pelaku, objek, dan alamat IP. Kata sandi dan token tidak pernah dicatat.</p>
            </div>
            <div class="page-head__actions">
                <div class="user-chips">
                    <span><strong><?= e(number_format($total, 0, ',', '.')) ?></strong> aktivitas</span>
                </div>
            </div>
        </section>
        <?= flash_html() ?>

        <?php if ($logs === []): ?>
            <section class="empty-state">
                <h2>Belum ada aktivitas tercatat</h2>
                <p>Perubahan dari halaman pengguna, katalog, voucher, pesanan, dan pengaturan akan muncul di sini.</p>
            </section>
        <?php else: ?>
            <section class="table-card" aria-labelledby="audit-table-title">
                <div class="table-wrap">
                    <table class="data-table data-table--audit" data-server-pagination>
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Admin</th>
                                <th>Aksi</th>
                                <th>Objek</th>
                                <th>Ringkasan</th>
                                <th>IP</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log): ?>
                                <?php
                                $logId = (int) $log['ID'];
                                $action = (string) $log['action'];
                                $actionLabel = $actionLabels[$action] ?? $action;
                                $adminName = trim((string) ($log['Username'] ?? ''));
                                $adminId = $log['admin_id'] !== null ? (int) $log['admin_id'] : null;
                                $entityType = (string) $log['entity_type'];
                                $entityId = $log['entity_id'] !== null ? (int) $log['entity_id'] : null;
                                ?>
                                <tr>
                                    <td>
                                        <span class="cell-mono cell-strong">#<?= $logId ?></span>
                                        <span class="order-date"><?= e(tgl($log['created_at'] ?? null)) ?></span>
                                    </td>
                                    <td>
                                        <?php if ($adminId !== null): ?>
                                            <strong><?= e($adminName !== '' ? $adminName : 'Admin #' . $adminId) ?></strong>
                                            <span class="cell-muted">ID #<?= $adminId ?></span>
                                        <?php else: ?>
                                            <span class="cell-muted">Admin dihapus</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="audit-action"><?= e($actionLabel) ?></span>
                                        <span class="cell-mono cell-muted"><?= e($action) ?></span>
                                    </td>
                                    <td class="cell-mono">
                                        <?= e($entityType) ?><?= $entityId !== null ? ' #' . $entityId : '' ?>
                                    </td>
                                    <td class="audit-summary"><?= e($log['summary']) ?></td>
                                    <td class="cell-mono"><?= e($log['ip_address']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="table-foot">
                    Menampilkan <?= e(number_format($firstLog, 0, ',', '.')) ?>-<?= e(number_format($lastLog, 0, ',', '.')) ?>
                    dari <?= e(number_format($total, 0, ',', '.')) ?> aktivitas. Urutan terbaru lebih dulu.
                </p>
            </section>

            <?php if ($totalPages > 1): ?>
                <nav class="report-pagination" aria-label="Navigasi halaman audit">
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
        <?php endif; ?>
    </div>
</main>
<?php app_foot(); ?>
