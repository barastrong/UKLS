<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/layout.php';
boot();
require_login('admin');
$style = 'assets/css/admin/products.css';

$vouchers = rows(
    'SELECT v.*,
            (v.starts_at IS NOT NULL AND NOW() < v.starts_at) AS not_started,
            (v.expires_at IS NOT NULL AND NOW() > v.expires_at) AS expired
     FROM vouchers v
     ORDER BY v.id DESC'
);
$activeCount = 0;
$usedTotal = 0;
foreach ($vouchers as $voucher) {
    if ((int) $voucher['is_active'] === 1) {
        $activeCount++;
    }
    $usedTotal += (int) $voucher['used_count'];
}

doc_head('Kelola voucher', '', [$style]);
app_nav('vouchers');
?>
<main class="site-main">
    <div class="wrap">
        <section class="page-head">
            <div>
                <p class="eyebrow">Promo</p>
                <h1>Kelola voucher.</h1>
                <p>Buat kode diskon, atur masa berlaku dan kuota, lalu pantau pemakaiannya. Total pesanan tetap tercatat setelah diskon.</p>
            </div>
            <div class="page-head__actions">
                <div class="product-chips">
                    <span><strong><?= count($vouchers) ?></strong> voucher</span>
                    <span><strong><?= $activeCount ?></strong> aktif</span>
                    <span><strong><?= $usedTotal ?></strong> dipakai</span>
                </div>
                <a class="btn btn--accent" href="<?= e(url('admin/vouchers/create.php')) ?>">Tambah voucher</a>
            </div>
        </section>
        <?= flash_html() ?>

        <?php if ($vouchers === []): ?>
            <section class="empty-state">
                <h2>Belum ada voucher</h2>
                <p>Tambahkan voucher pertama agar pengguna bisa mendapatkan potongan harga saat checkout.</p>
                <a class="btn btn--accent" href="<?= e(url('admin/vouchers/create.php')) ?>">Tambah voucher</a>
            </section>
        <?php else: ?>
            <section class="list-tools" data-table-tools data-table-unit="voucher" hidden aria-label="Cari dan filter voucher">
                <div class="field list-tools__search">
                    <label for="admin-vouchers-search">Cari voucher</label>
                    <input id="admin-vouchers-search" type="search" placeholder="Cari kode atau ID voucher" data-table-search autocomplete="off">
                </div>
                <p class="list-tools__count" data-table-count aria-live="polite"><?= count($vouchers) ?> voucher</p>
                <div class="filter-group" role="group" aria-label="Filter status voucher">
                    <span class="filter-label">Status</span>
                    <div class="filter-pills">
                        <button class="filter-pill is-active" type="button" data-table-status="" aria-pressed="true">Semua</button>
                        <button class="filter-pill" type="button" data-table-status="aktif" aria-pressed="false">Aktif</button>
                        <button class="filter-pill" type="button" data-table-status="nonaktif" aria-pressed="false">Nonaktif</button>
                        <button class="filter-pill" type="button" data-table-status="terjadwal" aria-pressed="false">Terjadwal</button>
                        <button class="filter-pill" type="button" data-table-status="kedaluwarsa" aria-pressed="false">Kedaluwarsa</button>
                        <button class="filter-pill" type="button" data-table-status="kuota_habis" aria-pressed="false">Kuota habis</button>
                    </div>
                </div>
            </section>
            <section class="table-card">
                <div class="table-wrap" data-table-wrap>
                    <table class="data-table data-table--products">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Kode</th>
                                <th>Diskon</th>
                                <th>Min. belanja</th>
                                <th>Pemakaian</th>
                                <th>Periode</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($vouchers as $voucher): ?>
                                <?php
                                $voucherId = (int) $voucher['id'];
                                $code = (string) $voucher['code'];
                                $discountType = (string) $voucher['discount_type'];
                                $discountValue = (float) $voucher['discount_value'];
                                $maxDiscount = $voucher['max_discount'] !== null ? (float) $voucher['max_discount'] : null;
                                $minOrder = (float) $voucher['min_order'];
                                $usedCount = (int) $voucher['used_count'];
                                $quota = $voucher['quota'] !== null ? (int) $voucher['quota'] : null;
                                if ($discountType === 'percent') {
                                    $valueText = rtrim(rtrim(number_format($discountValue, 2, ',', '.'), '0'), ',') . '%';
                                    $discountText = $valueText . ($maxDiscount !== null ? ' maks. ' . rupiah($maxDiscount) : '');
                                } else {
                                    $discountText = rupiah($discountValue);
                                }
                                if ((int) $voucher['is_active'] !== 1) {
                                    $statusKey = 'nonaktif';
                                    $statusClass = 'badge--muted';
                                    $statusLabel = 'Nonaktif';
                                } elseif ((int) ($voucher['expired'] ?? 0) === 1) {
                                    $statusKey = 'kedaluwarsa';
                                    $statusClass = 'badge--kedaluwarsa';
                                    $statusLabel = 'Kedaluwarsa';
                                } elseif ((int) ($voucher['not_started'] ?? 0) === 1) {
                                    $statusKey = 'terjadwal';
                                    $statusClass = 'badge--pending';
                                    $statusLabel = 'Terjadwal';
                                } elseif ($quota !== null && $usedCount >= $quota) {
                                    $statusKey = 'kuota_habis';
                                    $statusClass = 'badge--gagal';
                                    $statusLabel = 'Kuota habis';
                                } else {
                                    $statusKey = 'aktif';
                                    $statusClass = 'badge--selesai';
                                    $statusLabel = 'Aktif';
                                }
                                $filterText = implode(' ', ['#' . $voucherId, $voucherId, $code, $statusLabel]);
                                ?>
                                <tr data-table-row data-filter-status="<?= e($statusKey) ?>" data-filter-text="<?= e($filterText) ?>">
                                    <td class="cell-mono">#<?= $voucherId ?></td>
                                    <td>
                                        <span class="cell-mono cell-strong"><?= e($code) ?></span>
                                        <div class="cell-muted"><?= $discountType === 'percent' ? 'Persentase' : 'Potongan tetap' ?></div>
                                    </td>
                                    <td class="cell-strong"><?= e($discountText) ?></td>
                                    <td><?= e($minOrder > 0 ? 'Min. ' . rupiah($minOrder) : 'Tanpa minimum') ?></td>
                                    <td class="cell-mono"><?= $usedCount ?> / <?= $quota !== null ? $quota : 'tanpa batas' ?></td>
                                    <td>
                                        <div>Mulai: <?= e(!empty($voucher['starts_at']) ? tgl((string) $voucher['starts_at']) : 'Sekarang') ?></div>
                                        <div class="cell-muted">Berakhir: <?= e(!empty($voucher['expires_at']) ? tgl((string) $voucher['expires_at']) : 'Tanpa batas') ?></div>
                                    </td>
                                    <td>
                                        <span class="badge <?= e($statusClass) ?>"><?= e($statusLabel) ?></span>
                                    </td>
                                    <td>
                                        <div class="row-actions">
                                            <a class="btn btn--ghost btn--sm" href="<?= e(url('admin/vouchers/edit.php?id=' . $voucherId)) ?>">Edit</a>
                                            <?php if ($usedCount === 0): ?>
                                                <form class="inline-form" action="<?= e(url('admin/vouchers/delete.php')) ?>" method="post">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="id" value="<?= $voucherId ?>">
                                                    <button class="btn btn--danger" type="submit">Hapus</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="table-empty" data-table-empty hidden>
                    <strong>Tidak ada voucher yang cocok</strong>
                    <p>Coba kata kunci lain atau ubah filter status.</p>
                    <button class="btn btn--ghost btn--sm" type="button" data-table-reset>Reset filter</button>
                </div>
                <p class="table-foot">Voucher yang sudah pernah dipakai tidak dapat dihapus agar riwayat pesanan tetap valid. Nonaktifkan voucher tersebut jika tidak ingin dipakai lagi.</p>
            </section>
        <?php endif; ?>
    </div>
</main>
<?php app_foot(); ?>
