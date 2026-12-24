<?php
declare(strict_types=1);

$requiredLevel = $requiredLevel ?? 'user';
require_once __DIR__ . '/../../app/layout.php';
boot();
$user = $requiredLevel === 'admin' ? require_login('admin') : current_user();
$style = $style ?? 'assets/css/user/checkout.css';
$base = $user && $user['level'] === 'admin' ? 'admin' : 'user';

$idRaw = isset($_GET['id']) && is_string($_GET['id']) ? $_GET['id'] : '';
$id = ctype_digit($idRaw) ? (int) $idRaw : 0;

if ($id < 1) {
    flash('Produk tidak ditemukan.', 'error');
    redirect($base . '/catalog.php');
}

$product = row('SELECT ID_PIC, Nama, Penjelasan, Image_path, Price FROM images WHERE ID_PIC = ? LIMIT 1', [$id]);
if (!$product) {
    flash('Produk tidak ditemukan.', 'error');
    redirect($base . '/catalog.php');
}

$variants = product_variants($id, true);
$accountFields = product_account_fields($id);
$hasConfiguredGameId = false;
foreach ($accountFields as $accountField) {
    if ($accountField['field_key'] === 'game_id') {
        $hasConfiguredGameId = true;
        break;
    }
}
$selectedVariant = null;
$requestedVariantRaw = isset($_GET['variant_id']) && is_string($_GET['variant_id']) ? $_GET['variant_id'] : '';
if ($variants !== []) {
    if (ctype_digit($requestedVariantRaw) && (int) $requestedVariantRaw > 0) {
        foreach ($variants as $variantOption) {
            if ((int) $variantOption['id'] === (int) $requestedVariantRaw) {
                $selectedVariant = $variantOption;
                break;
            }
        }
    }
    if ($selectedVariant === null) {
        $selectedVariant = $variants[0];
    }
}
$packageLabel = $selectedVariant ? (string) $selectedVariant['name'] : 'Paket Standar';
$unitPrice = $selectedVariant ? (float) $selectedVariant['price'] : (float) $product['Price'];

$image = image_url($product['Image_path'] ?? '');
$detailUrl = url($base . '/game.php?id=' . $id);
$catalogUrl = url($base . '/catalog.php');
$methods = payment_methods();
$instructions = payment_instructions();
$destinations = payment_destinations();
$qrisImage = payment_qris_image_url();
$defaultMethod = (string) array_key_first($methods);

doc_head('Top up ' . $product['Nama'], 'checkout-page', [$style]);
app_nav('catalog');
?>
<main class="site-main">
    <div class="wrap">
        <a class="backlink" href="<?= e($detailUrl) ?>">Kembali ke detail game</a>
        <section class="page-head">
            <div>
                <p class="eyebrow">Konfirmasi pesanan</p>
                <h1>Top up <?= e($product['Nama']) ?></h1>
                <p>Isi data tujuan dan jumlah item. Harga dihitung otomatis dari paket yang dipilih.</p>
            </div>
        </section>
        <?= flash_html() ?>

        <form class="checkout-grid" action="<?= e(url($base . '/checkout/process.php')) ?>" method="post" data-checkout-form data-product-id="<?= $id ?>" data-price="<?= e(number_format($unitPrice, 2, '.', '')) ?>" data-voucher-url="<?= e(url('user/checkout/voucher.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id_produk" value="<?= $id ?>">

            <section class="form-section">
                <div class="form-section__head">
                    <h2>Data pesanan</h2>
                    <p>Periksa kembali sebelum pesanan dibuat.</p>
                </div>
                <div class="form-grid">
                    <?php if ($variants !== []): ?>
                        <div class="field field--full">
                            <span class="label" id="paket-label">Pilih paket</span>
                            <div class="pay-grid" role="radiogroup" aria-labelledby="paket-label" data-variant-group>
                                <?php foreach ($variants as $variantOption): ?>
                                    <label class="pay-option">
                                        <input type="radio" name="variant_id" value="<?= (int) $variantOption['id'] ?>" data-price="<?= e(number_format((float) $variantOption['price'], 2, '.', '')) ?>" data-label="<?= e($variantOption['name']) ?>"<?= $selectedVariant !== null && (int) $selectedVariant['id'] === (int) $variantOption['id'] ? ' checked' : '' ?> required>
                                        <span><?= e($variantOption['name']) ?> · <?= e(rupiah($variantOption['price'])) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <small>Harga mengikuti paket yang dipilih.</small>
                        </div>
                    <?php endif; ?>
                    <?php if (!$hasConfiguredGameId): ?>
                        <div class="field">
                            <label for="game_id">ID Game</label>
                            <input type="number" id="game_id" name="Id_Game" min="1" max="2147483647" step="1" inputmode="numeric" required>
                            <small>Masukkan ID akun game tujuan.</small>
                        </div>
                    <?php endif; ?>
                    <div class="field">
                        <label for="qty">Jumlah</label>
                        <input type="number" id="qty" name="jumlah" min="1" max="99" step="1" inputmode="numeric" value="1" required>
                        <small>Antara 1 sampai 99 item.</small>
                    </div>
                    <?php foreach ($accountFields as $accountField): ?>
                        <?php
                        $fieldKey = (string) $accountField['field_key'];
                        $fieldInputId = 'account_' . preg_replace('/[^a-z0-9_]/', '_', $fieldKey);
                        $isRequired = (int) $accountField['is_required'] === 1;
                        ?>
                        <div class="field">
                            <label for="<?= e($fieldInputId) ?>"><?= e($accountField['label']) ?><?= $isRequired ? '' : ' (opsional)' ?></label>
                            <?php if ($fieldKey === 'game_id'): ?>
                                <input type="number" id="<?= e($fieldInputId) ?>" name="account[<?= e($fieldKey) ?>]" min="1" max="2147483647" step="1" inputmode="numeric"<?= $isRequired ? ' required' : '' ?>>
                            <?php else: ?>
                                <input type="text" id="<?= e($fieldInputId) ?>" name="account[<?= e($fieldKey) ?>]" maxlength="150" autocomplete="off" placeholder="<?= e($accountField['placeholder'] ?? '') ?>"<?= $isRequired ? ' required' : '' ?>>
                            <?php endif; ?>
                            <?php if (trim((string) ($accountField['help_text'] ?? '')) !== ''): ?>
                                <small><?= e($accountField['help_text']) ?></small>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                    <div class="field field--full">
                        <label for="email">Email<?= $user ? ' (opsional)' : '' ?></label>
                        <input type="email" id="email" name="email" maxlength="250" value="<?= e($user['email'] ?? '') ?>" placeholder="nama@email.com"<?= $user ? '' : ' required' ?>>
                        <small><?= $user ? 'Kosongkan untuk memakai email akun: ' . e($user['email'] !== '' ? $user['email'] : '-') : 'Wajib diisi supaya pesanan tanpa akun bisa dikonfirmasi.' ?></small>
                    </div>
                    <div class="field field--full">
                        <label for="voucher">Kode voucher (opsional)</label>
                        <input class="voucher-input" type="text" id="voucher" name="voucher" maxlength="32" autocomplete="off" autocapitalize="characters" spellcheck="false" aria-describedby="voucher-help" placeholder="Contoh: HEMAT10">
                        <small id="voucher-help" class="voucher-help" aria-live="polite">Masukkan kode voucher jika ada. Diskon dihitung otomatis oleh sistem.</small>
                    </div>
                    <div class="field field--full">
                        <span class="label" id="metode-label">Metode pembayaran</span>
                        <div class="pay-grid" role="radiogroup" aria-labelledby="metode-label">
                            <?php foreach ($methods as $key => $label): ?>
                                <label class="pay-option">
                                    <input type="radio" name="metode" value="<?= e($key) ?>"<?= $key === $defaultMethod ? ' checked' : '' ?> required>
                                    <span><?= e($label) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <div class="pay-detail" aria-live="polite">
                            <?php foreach ($methods as $key => $label): ?>
                                <div class="pay-detail__panel" data-pay-panel="<?= e($key) ?>"<?= $key === $defaultMethod ? '' : ' hidden' ?>>
                                    <?php if ($key === 'qris'): ?>
                                        <div class="qr-pay">
                                            <div class="qr-pay__head">
                                                <span class="qr-pay__brand">QRIS</span>
                                                <span>Scan untuk membayar</span>
                                            </div>
                                            <?php if ($qrisImage !== ''): ?>
                                                <img class="qr-pay__image" src="<?= e($qrisImage) ?>" alt="Kode QRIS pembayaran" width="220" height="220">
                                                <p class="qr-pay__note">Scan dengan aplikasi e-wallet atau mobile banking.</p>
                                            <?php else: ?>
                                                <p class="qr-pay__missing">Kode QRIS belum tersedia. Hubungi admin untuk menyelesaikan pembayaran.</p>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                    <strong>Cara bayar dengan <?= e($label) ?></strong>
                                    <?php if (($destinations[$key] ?? '') !== ''): ?>
                                        <p class="pay-destination"><span>Tujuan pembayaran</span><strong><?= e($destinations[$key]) ?></strong></p>
                                    <?php endif; ?>
                                    <ol>
                                        <?php foreach ($instructions[$key] ?? [] as $step): ?>
                                            <li><?= e($step) ?></li>
                                        <?php endforeach; ?>
                                    </ol>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <small>Pilih salah satu metode untuk menyelesaikan pesanan.</small>
                    </div>
                </div>
                <div class="form-actions">
                    <button class="btn" type="submit">Buat pesanan</button>
                    <a class="btn btn--ghost" href="<?= e($detailUrl) ?>">Batal</a>
                </div>
            </section>

            <aside class="checkout-summary" aria-label="Ringkasan produk">
                <div class="summary-card">
                    <p class="eyebrow">Ringkasan</p>
                    <?php if ($image !== ''): ?>
                        <img class="summary-media" src="<?= e($image) ?>" alt="Gambar <?= e($product['Nama']) ?>" width="480" height="300">
                    <?php endif; ?>
                    <h2><?= e($product['Nama']) ?></h2>
                    <dl class="summary-list">
                        <?php if ($variants !== []): ?>
                            <div>
                                <dt>Paket</dt>
                                <dd id="summary-variant"><?= e($packageLabel) ?></dd>
                            </div>
                        <?php endif; ?>
                        <div>
                            <dt>Harga satuan</dt>
                            <dd id="summary-price"><?= e(rupiah($unitPrice)) ?></dd>
                        </div>
                        <div>
                            <dt>Jumlah</dt>
                            <dd id="summary-qty">1 item</dd>
                        </div>
                        <div>
                            <dt>ID produk</dt>
                            <dd>#<?= $id ?></dd>
                        </div>
                        <div>
                            <dt>Subtotal</dt>
                            <dd id="summary-subtotal"><?= e(rupiah($unitPrice)) ?></dd>
                        </div>
                        <div id="summary-discount-row" hidden>
                            <dt id="summary-discount-label">Diskon voucher</dt>
                            <dd id="summary-discount">-</dd>
                        </div>
                    </dl>
                    <div class="summary-total">
                        <span>Total</span>
                        <strong id="summary-total"><?= e(rupiah($unitPrice)) ?></strong>
                    </div>
                    <p class="summary-note"><?= e($user !== null ? site_setting('checkout_note', 'Total akhir dihitung sistem dari harga × jumlah dan voucher yang valid. Pesanan akan tercatat di daftar pesanan akunmu.') : 'Total akhir dihitung sistem dari harga × jumlah dan voucher yang valid. Pesanan tanpa akun tidak muncul di riwayat; simpan nomor pesanan setelah checkout.') ?></p>
                </div>
            </aside>
        </form>
    </div>
</main>
<script>
(() => {
    const form = document.querySelector('.checkout-grid');
    if (!form) return;
    const panels = form.querySelectorAll('[data-pay-panel]');
    const sync = () => {
        const selected = form.querySelector('input[name="metode"]:checked');
        const value = selected ? selected.value : '';
        panels.forEach((panel) => {
            panel.hidden = panel.dataset.payPanel !== value;
        });
    };
    form.addEventListener('change', (event) => {
        if (event.target.name === 'metode') sync();
    });
    sync();
})();
(() => {
    const form = document.querySelector('[data-checkout-form]');
    if (!form) return;
    const qty = form.querySelector('#qty');
    const voucher = form.querySelector('#voucher');
    const help = form.querySelector('#voucher-help');
    const defaultHelp = help ? help.textContent : '';
    const qtySummary = form.querySelector('#summary-qty');
    const variantGroup = form.querySelector('[data-variant-group]');
    const summaryVariant = form.querySelector('#summary-variant');
    const summaryPrice = form.querySelector('#summary-price');
    const subtotalEl = form.querySelector('#summary-subtotal');
    const totalEl = form.querySelector('#summary-total');
    const discountRow = form.querySelector('#summary-discount-row');
    const discountLabel = form.querySelector('#summary-discount-label');
    const discountEl = form.querySelector('#summary-discount');
    let price = Number(form.dataset.price) || 0;
    let timer = null;
    let sequence = 0;
    let controller = null;

    const formatRupiah = (value) => 'Rp ' + Math.round(Number(value) || 0).toLocaleString('id-ID');
    const selectedVariant = () => variantGroup ? variantGroup.querySelector('input[name="variant_id"]:checked') : null;
    const syncVariant = () => {
        const selected = selectedVariant();
        if (!variantGroup) return;
        price = selected ? Number(selected.dataset.price) || 0 : Number(form.dataset.price) || 0;
        if (summaryVariant) summaryVariant.textContent = selected ? (selected.dataset.label || '') : '';
        if (summaryPrice) summaryPrice.textContent = formatRupiah(price);
    };
    const setHelp = (text, isError) => {
        if (!help) return;
        help.textContent = text;
        help.classList.toggle('is-error', isError);
    };
    const setDiscount = (amount, code) => {
        if (!discountRow || !discountEl || !discountLabel) return;
        const active = Number(amount) > 0;
        discountRow.hidden = !active;
        discountLabel.textContent = active && code ? 'Diskon voucher (' + code + ')' : 'Diskon voucher';
        discountEl.textContent = active ? '-' + formatRupiah(amount) : '-';
    };
    const cancelPending = () => {
        sequence += 1;
        if (timer) window.clearTimeout(timer);
        timer = null;
        if (controller) controller.abort();
        controller = null;
    };
    const validQty = () => {
        const count = Number(qty ? qty.value : 0);
        return Number.isInteger(count) && count >= 1 && count <= 99 ? count : 0;
    };
    const updateLocal = () => {
        syncVariant();
        const count = validQty();
        const subtotal = count * price;
        if (qtySummary) qtySummary.textContent = count + ' item';
        if (subtotalEl) subtotalEl.textContent = formatRupiah(subtotal);
        if (totalEl) totalEl.textContent = formatRupiah(subtotal);
        setDiscount(0, '');
        return count;
    };
    const preview = async () => {
        const count = validQty();
        if (count < 1) {
            setHelp(defaultHelp, false);
            return;
        }
        const code = voucher && voucher.value ? voucher.value.trim() : '';
        if (code === '') {
            setHelp(defaultHelp, false);
            return;
        }
        const current = ++sequence;
        if (controller) controller.abort();
        controller = new AbortController();
        setHelp('Memeriksa voucher...', false);
        try {
            const body = new URLSearchParams({
                id_produk: form.dataset.productId || '',
                jumlah: String(count),
                voucher: code,
            });
            const selected = selectedVariant();
            if (selected) body.set('variant_id', selected.value);
            const response = await fetch(form.dataset.voucherUrl, {
                method: 'POST',
                headers: {Accept: 'application/json'},
                body,
                signal: controller.signal,
            });
            const data = await response.json().catch(() => null);
            if (current !== sequence) return;
            if (!response.ok || !data || !data.ok) {
                setDiscount(0, '');
                if (subtotalEl) subtotalEl.textContent = formatRupiah(count * price);
                if (totalEl) totalEl.textContent = formatRupiah(count * price);
                setHelp(data && data.message ? data.message : 'Voucher tidak valid.', true);
                return;
            }
            if (subtotalEl) subtotalEl.textContent = data.subtotal_formatted || formatRupiah(data.subtotal);
            if (totalEl) totalEl.textContent = data.total_formatted || formatRupiah(data.total);
            setDiscount(data.discount, data.code);
            setHelp(defaultHelp, false);
        } catch (error) {
            if (error && error.name === 'AbortError') return;
            if (current !== sequence) return;
            setDiscount(0, '');
            if (subtotalEl) subtotalEl.textContent = formatRupiah(count * price);
            if (totalEl) totalEl.textContent = formatRupiah(count * price);
            setHelp('Voucher tidak dapat diperiksa saat ini.', true);
        }
    };
    const schedule = () => {
        cancelPending();
        const count = updateLocal();
        if (count < 1) {
            setHelp(defaultHelp, false);
            return;
        }
        const code = voucher && voucher.value ? voucher.value.trim() : '';
        if (code === '') {
            setHelp(defaultHelp, false);
            return;
        }
        timer = window.setTimeout(preview, 350);
    };

    if (qty) qty.addEventListener('input', schedule);
    if (voucher) voucher.addEventListener('input', schedule);
    if (variantGroup) variantGroup.addEventListener('change', schedule);
    updateLocal();
})();
</script>
<?php app_foot(); ?>
