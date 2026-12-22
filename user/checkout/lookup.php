<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/layout.php';
boot();

$user = current_user();
if ($user !== null) {
    redirect($user['level'] === 'admin' ? 'admin/dashboard.php' : 'user/catalog.php');
}

$pageUrl = 'user/checkout/lookup.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_post_csrf();

    $orderRaw = field('order_id');
    $emailRaw = field('email');
    $orderId = strlen($orderRaw) <= 10 && ctype_digit($orderRaw) ? (int) $orderRaw : 0;
    $validOrder = $orderId >= 1 && $orderId <= 2147483647;
    $validEmail = text_len($emailRaw) <= 250 && filter_var($emailRaw, FILTER_VALIDATE_EMAIL) !== false;
    $email = $validEmail ? strtolower($emailRaw) : '';
    $ip = isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';

    try {
        if (!consume_order_lookup_attempt($ip, $validOrder ? $orderId : null, $email)) {
            flash('Terlalu banyak percobaan. Coba lagi beberapa menit lagi.', 'error');
            redirect($pageUrl);
        }

        if (!$validOrder || !$validEmail) {
            flash('Data pesanan tidak ditemukan. Periksa nomor pesanan dan email.', 'error');
            redirect($pageUrl);
        }

        $order = find_guest_order_for_lookup($orderId, $email);
        if ($order === null) {
            flash('Data pesanan tidak ditemukan. Periksa nomor pesanan dan email.', 'error');
            redirect($pageUrl);
        }

        session_regenerate_id(true);
        $_SESSION['last_order'] = (int) $order['ID_TOPUP'];
        $_SESSION['last_order_guest'] = true;
        redirect('user/receipt/index.php?id=' . (int) $order['ID_TOPUP']);
    } catch (mysqli_sql_exception $exception) {
        flash('Pencarian belum bisa diproses. Coba lagi beberapa saat lagi.', 'error');
        redirect($pageUrl);
    }
}

doc_head('Cek pesanan tamu', 'checkout-page', ['assets/css/user/checkout.css']);
app_nav('lookup');
?>
<main class="site-main">
    <div class="wrap">
        <a class="backlink" href="<?= e(url('index.php')) ?>">Kembali ke beranda</a>
        <section class="page-head">
            <div>
                <p class="eyebrow">Pesanan tanpa akun</p>
                <h1>Temukan struk pesanan tamu.</h1>
                <p>Masukkan nomor pesanan dan email yang dipakai saat checkout untuk membuka kembali strukmu.</p>
            </div>
        </section>
        <?= flash_html() ?>

        <form class="checkout-grid" action="<?= e(url($pageUrl)) ?>" method="post">
            <?= csrf_field() ?>
            <section class="form-section">
                <div class="form-section__head">
                    <h2>Data pencarian</h2>
                    <p>Kedua data harus sama dengan pesanan yang sudah dibuat.</p>
                </div>
                <div class="form-grid">
                    <div class="field field--full">
                        <label for="order_id">Nomor pesanan</label>
                        <input type="text" id="order_id" name="order_id" maxlength="10" inputmode="numeric" pattern="[0-9]{1,10}" autocomplete="off" placeholder="Contoh: 127" required>
                        <small>Nomor tanpa tanda #, sesuai yang tampil setelah checkout.</small>
                    </div>
                    <div class="field field--full">
                        <label for="email">Email checkout</label>
                        <input type="email" id="email" name="email" maxlength="250" autocomplete="email" placeholder="nama@email.com" required>
                        <small>Gunakan email yang diisi saat membuat pesanan tamu.</small>
                    </div>
                </div>
                <div class="form-actions">
                    <button class="btn" type="submit">Cari pesanan</button>
                    <a class="btn btn--ghost" href="<?= e(url('user/catalog.php')) ?>">Ke katalog</a>
                </div>
            </section>

            <aside class="checkout-summary" aria-label="Bantuan pencarian pesanan">
                <div class="summary-card">
                    <p class="eyebrow">Perlu diketahui</p>
                    <h2>Simpan nomor pesananmu.</h2>
                    <dl class="summary-list">
                        <div>
                            <dt>Nomor pesanan</dt>
                            <dd>Ditampilkan setelah checkout, misalnya #127.</dd>
                        </div>
                        <div>
                            <dt>Email</dt>
                            <dd>Email yang kamu isi pada formulir pembelian tamu.</dd>
                        </div>
                        <div>
                            <dt>Keamanan</dt>
                            <dd>Pencarian dibatasi untuk mencegah percobaan berulang.</dd>
                        </div>
                    </dl>
                    <p class="summary-note">Pesanan yang dibuat lewat akun tidak dicari di sini. Masuk ke akunmu untuk membuka riwayat pesanan.</p>
                </div>
            </aside>
        </form>
    </div>
</main>
<?php app_foot(); ?>
