<?php
declare(strict_types=1);

$requiredLevel = $requiredLevel ?? 'user';
require_once __DIR__ . '/../../layout.php';
boot();
$user = $requiredLevel === 'admin' ? require_login('admin') : current_user();
$style = $style ?? 'User/Struk/index.css';
$base = $user && $user['level'] === 'admin' ? 'Admin' : 'User';

$idRaw = isset($_GET['id']) && is_string($_GET['id']) ? $_GET['id'] : '';
$orderId = ctype_digit($idRaw) ? (int) $idRaw : 0;
$fallbackPath = $user !== null ? $base . '/Topup/index.php' : $base . '/nextpage.php';

if ($orderId < 1) {
    flash('Struk tidak ditemukan.', 'error');
    redirect($fallbackPath);
}

$order = null;
if ($user !== null && $user['level'] === 'admin') {
    $order = row(
        'SELECT t.*, p.Username
         FROM topup t
         LEFT JOIN pengguna p ON p.ID = t.ID
         WHERE t.ID_TOPUP = ?
         LIMIT 1',
        [$orderId]
    );
} elseif ($user !== null) {
    $order = row(
        'SELECT t.*, p.Username
         FROM topup t
         LEFT JOIN pengguna p ON p.ID = t.ID
         WHERE t.ID_TOPUP = ? AND t.ID = ?
         LIMIT 1',
        [$orderId, (int) $user['id']]
    );
} elseif (!empty($_SESSION['last_order_guest']) && (int) ($_SESSION['last_order'] ?? 0) === $orderId) {
    $order = row(
        'SELECT t.*, p.Username
         FROM topup t
         LEFT JOIN pengguna p ON p.ID = t.ID
         WHERE t.ID_TOPUP = ? AND t.ID IS NULL
         LIMIT 1',
        [$orderId]
    );
}

if (!$order) {
    flash('Struk tidak ditemukan.', 'error');
    redirect($fallbackPath);
}

$isGuest = $order['ID'] === null;
$customerName = $isGuest
    ? 'Tamu'
    : ((string) ($order['Username'] ?? '') !== '' ? (string) $order['Username'] : 'Pengguna #' . (int) $order['ID']);
$image = image_url($order['Image_path'] ?? '');
$statusKey = order_status_key($order['status'] ?? null);
$backPath = $base === 'Admin'
    ? 'Admin/Topup/index.php'
    : ($user !== null ? 'User/Topup/index.php' : 'User/Pembelian/success.php');
$backUrl = url($backPath);
$siteName = site_setting('site_name', 'UKLS');
$siteTagline = site_setting('site_tagline', 'Game top up');
$contactEmail = trim(site_setting('contact_email'));
$whatsappText = trim(site_setting('contact_whatsapp'));
$whatsappLink = whatsapp_url($whatsappText);

doc_head('Struk #' . $orderId, 'receipt-page', [$style]);
app_nav('orders');
?>
<main class="site-main receipt-main">
    <div class="wrap receipt-wrap">
        <div class="receipt-toolbar">
            <a class="backlink" href="<?= e($backUrl) ?>">Kembali</a>
            <button class="btn" type="button" id="print-receipt">Cetak struk</button>
        </div>

        <article class="paper-receipt" aria-labelledby="receipt-title">
            <header class="paper-head">
                <div class="paper-brand">
                    <img src="<?= e(url('logo.png')) ?>" alt="" width="64" height="43">
                    <div>
                        <strong><?= e($siteName) ?></strong>
                        <span><?= e($siteTagline) ?></span>
                    </div>
                </div>
                <div class="paper-title">
                    <p class="eyebrow">Struk transaksi</p>
                    <h1 id="receipt-title">#<?= $orderId ?></h1>
                    <span class="badge badge--<?= e($statusKey) ?>"><?= e(order_status_label($order['status'] ?? null)) ?></span>
                </div>
            </header>

            <dl class="paper-meta">
                <div>
                    <dt>Tanggal</dt>
                    <dd><?= e(tgl($order['Tanggal_Pembelian'] ?? null)) ?></dd>
                </div>
                <div>
                    <dt>Pelanggan</dt>
                    <dd><?= e($customerName) ?></dd>
                </div>
                <div>
                    <dt>Email</dt>
                    <dd><?= e($order['Email']) ?></dd>
                </div>
            </dl>

            <section class="paper-items" aria-label="Detail pesanan">
                <div class="paper-item">
                    <?php if ($image !== ''): ?>
                        <img src="<?= e($image) ?>" alt="Gambar <?= e($order['Nama']) ?>" width="72" height="48">
                    <?php endif; ?>
                    <div class="paper-item__body">
                        <span>Game</span>
                        <strong><?= e($order['Nama']) ?></strong>
                        <small>ID Game <?= e($order['User_ID']) ?></small>
                    </div>
                    <div class="paper-item__qty">
                        <span>Jumlah</span>
                        <strong><?= e($order['Quantity']) ?>x</strong>
                    </div>
                </div>
                <dl class="paper-lines">
                    <div>
                        <dt>Metode pembayaran</dt>
                        <dd><?= e(payment_method_label($order['payment_method'] ?? null)) ?></dd>
                    </div>
                </dl>
            </section>

            <div class="paper-total">
                <span>Total</span>
                <strong><?= e(rupiah($order['Price'])) ?></strong>
            </div>

            <footer class="paper-foot">
                <p>Terima kasih sudah top up di <?= e($siteName) ?>.</p>
                <?php if ($contactEmail !== '' || $whatsappText !== ''): ?>
                    <p class="paper-contact">
                        <?php if ($contactEmail !== ''): ?>
                            <a href="mailto:<?= e($contactEmail) ?>"><?= e($contactEmail) ?></a>
                        <?php endif; ?>
                        <?php if ($whatsappText !== ''): ?>
                            <?php if ($whatsappLink !== ''): ?>
                                <a href="<?= e($whatsappLink) ?>" target="_blank" rel="noopener">WhatsApp <?= e($whatsappText) ?></a>
                            <?php else: ?>
                                <span>WhatsApp <?= e($whatsappText) ?></span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
                <small>Simpan struk ini sebagai bukti pesanan. Status dapat berubah setelah diproses admin.</small>
            </footer>
        </article>
    </div>
</main>
<script>
(() => {
    const button = document.getElementById('print-receipt');
    if (button) button.addEventListener('click', () => window.print());
})();
</script>
<?php app_foot(); ?>