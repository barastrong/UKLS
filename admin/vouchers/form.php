<?php
if (!defined('UKLS_VOUCHER_FORM')) {
    http_response_code(404);
    exit;
}
$discountType = (string) ($voucher['discount_type'] ?? 'fixed');
$activeValue = (string) ($voucher['is_active'] ?? '1') === '1' ? '1' : '0';
?>
<form class="product-form" action="<?= e(url($formAction)) ?>" method="post">
    <?= csrf_field() ?>
    <?php if (!empty($voucherId)): ?>
        <input type="hidden" name="id" value="<?= (int) $voucherId ?>">
    <?php endif; ?>

    <div class="form-layout">
        <div class="form-section">
            <div class="form-section__head">
                <h2><?= e($formHeading) ?></h2>
                <p>Kode disimpan dalam huruf besar. Voucher dapat dinonaktifkan kapan saja tanpa menghapus riwayat pemakaian.</p>
            </div>

            <div class="form-grid">
                <div class="field field--full">
                    <label for="code">Kode voucher</label>
                    <input id="code" name="code" type="text" value="<?= e($voucher['code']) ?>" maxlength="32" pattern="[A-Za-z0-9]{6,32}" autocomplete="off" autocapitalize="characters" spellcheck="false" required>
                    <small>6-32 karakter, hanya huruf dan angka. Contoh: HEMAT50.</small>
                </div>
                <div class="field">
                    <label for="discount_type">Jenis diskon</label>
                    <select id="discount_type" name="discount_type">
                        <option value="fixed"<?= $discountType === 'fixed' ? ' selected' : '' ?>>Potongan tetap (Rupiah)</option>
                        <option value="percent"<?= $discountType === 'percent' ? ' selected' : '' ?>>Persentase</option>
                    </select>
                </div>
                <div class="field">
                    <label for="discount_value">Nilai diskon</label>
                    <input id="discount_value" name="discount_value" type="number" value="<?= e($voucher['discount_value']) ?>" min="0.01" max="99999999.99" step="0.01" inputmode="decimal" required>
                    <small>Nominal Rupiah, atau persen 1-100 untuk jenis persentase.</small>
                </div>
                <div class="field">
                    <label for="max_discount">Maksimal diskon <span class="field-optional">(opsional)</span></label>
                    <input id="max_discount" name="max_discount" type="number" value="<?= e($voucher['max_discount']) ?>" min="0.01" max="99999999.99" step="0.01" inputmode="decimal">
                    <small>Hanya untuk diskon persentase. Kosongkan jika tanpa batas.</small>
                </div>
                <div class="field">
                    <label for="min_order">Minimal belanja <span class="field-optional">(opsional)</span></label>
                    <input id="min_order" name="min_order" type="number" value="<?= e($voucher['min_order']) ?>" min="0" max="99999999.99" step="0.01" inputmode="decimal">
                    <small>Isi 0 jika tanpa minimal belanja.</small>
                </div>
            </div>

            <div class="form-actions">
                <button class="btn btn--accent" type="submit"><?= e($submitLabel) ?></button>
                <a class="btn btn--ghost" href="<?= e(url('admin/vouchers/index.php')) ?>">Batal</a>
            </div>
        </div>

        <aside class="form-aside">
            <div class="form-section">
                <div class="form-section__head">
                    <h2>Periode &amp; kuota</h2>
                    <p>Kosongkan waktu atau kuota jika voucher tidak dibatasi.</p>
                </div>
                <div class="field">
                    <label for="starts_at">Mulai berlaku <span class="field-optional">(opsional)</span></label>
                    <input id="starts_at" name="starts_at" type="datetime-local" value="<?= e($voucher['starts_at']) ?>" step="60">
                    <small>Kosongkan agar langsung berlaku.</small>
                </div>
                <div class="field">
                    <label for="expires_at">Berakhir pada <span class="field-optional">(opsional)</span></label>
                    <input id="expires_at" name="expires_at" type="datetime-local" value="<?= e($voucher['expires_at']) ?>" step="60">
                    <small>Kosongkan jika tanpa batas waktu.</small>
                </div>
                <div class="field">
                    <label for="quota">Kuota pemakaian <span class="field-optional">(opsional)</span></label>
                    <input id="quota" name="quota" type="number" value="<?= e($voucher['quota']) ?>" min="<?= max(1, (int) $usedCount) ?>" max="4294967295" step="1" inputmode="numeric">
                    <small>Kosongkan jika tanpa batas.<?= (int) $usedCount > 0 ? ' Sudah dipakai ' . (int) $usedCount . ' kali.' : '' ?></small>
                </div>
                <div class="field">
                    <label for="is_active">Status</label>
                    <select id="is_active" name="is_active">
                        <option value="1"<?= $activeValue === '1' ? ' selected' : '' ?>>Aktif</option>
                        <option value="0"<?= $activeValue === '0' ? ' selected' : '' ?>>Nonaktif</option>
                    </select>
                    <small>Voucher nonaktif tidak dapat dipakai saat checkout.</small>
                </div>
            </div>
        </aside>
    </div>
</form>
