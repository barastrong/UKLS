<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/layout.php';
boot();
require_login('admin');
$style = 'assets/css/admin/settings.css';

$fields = site_settings_fields();
$baseMethods = payment_method_base();
$saved = site_settings();
$qrisImage = payment_qris_image_url();

$old = $_SESSION['settings_old'] ?? null;
unset($_SESSION['settings_old']);
$hasOld = is_array($old);
$value = static function (string $key, string $default = '') use ($saved, $old, $hasOld): string {
    if ($hasOld) {
        $raw = $old[$key] ?? '';
        return is_string($raw) ? $raw : '';
    }
    return $saved[$key] ?? $default;
};
$isActive = static function (string $key) use ($saved, $old, $hasOld): bool {
    if ($hasOld) {
        return ($old[$key] ?? '') === '1';
    }
    return ($saved[$key] ?? '1') === '1';
};
$inputId = static fn(string $key): string => 'set-' . str_replace('_', '-', $key);

$renderField = static function (string $key) use ($fields, $value, $inputId): void {
    $meta = $fields[$key];
    $id = $inputId($key);
    $hintId = $id . '-hint';
    $type = $meta['type'];
    $full = $type === 'textarea' || $key === 'footer_text';
    ?>
    <div class="field<?= $full ? ' field--full' : '' ?>">
        <label for="<?= e($id) ?>"><?= e($meta['label']) ?><?= $meta['required'] ? '' : ' (opsional)' ?></label>
        <?php if ($type === 'textarea'): ?>
            <textarea id="<?= e($id) ?>" name="<?= e($key) ?>" rows="3" maxlength="<?= (int) $meta['max'] ?>"<?= $meta['required'] ? ' required' : '' ?> aria-describedby="<?= e($hintId) ?>"><?= e($value($key)) ?></textarea>
        <?php else: ?>
            <input id="<?= e($id) ?>" type="<?= $type === 'email' ? 'email' : 'text' ?>" name="<?= e($key) ?>" value="<?= e($value($key)) ?>" maxlength="<?= (int) $meta['max'] ?>"<?= $meta['required'] ? ' required' : '' ?> aria-describedby="<?= e($hintId) ?>">
        <?php endif; ?>
        <small id="<?= e($hintId) ?>"><?= e($meta['hint']) ?></small>
    </div>
    <?php
};

doc_head('Pengaturan situs', '', [$style]);
app_nav('settings');
?>
<main class="site-main">
    <div class="wrap">
        <section class="page-head">
            <div>
                <p class="eyebrow">CMS toko</p>
                <h1>Pengaturan situs.</h1>
                <p>Ubah identitas, teks halaman, dan metode pembayaran tanpa menyentuh kode.</p>
            </div>
            <div class="page-head__actions">
                <a class="btn btn--ghost btn--sm" href="<?= e(url('admin/dashboard.php')) ?>">Kembali ke dasbor</a>
            </div>
        </section>
        <?= flash_html() ?>

        <form class="settings-form" action="<?= e(url('admin/settings/update.php')) ?>" method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <section class="form-section" aria-labelledby="settings-identity">
                <div class="form-section__head">
                    <h2 id="settings-identity">Identitas &amp; kontak</h2>
                    <p>Nama, tagline, deskripsi mesin pencari, dan informasi kontak di footer.</p>
                </div>
                <div class="form-grid">
                    <?php foreach (['site_name', 'site_tagline', 'site_description', 'footer_text', 'contact_email', 'contact_whatsapp'] as $key): ?>
                        <?php $renderField($key); ?>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="form-section" aria-labelledby="settings-catalog">
                <div class="form-section__head">
                    <h2 id="settings-catalog">Katalog &amp; checkout</h2>
                    <p>Teks pembuka katalog dan catatan yang tampil di ringkasan checkout.</p>
                </div>
                <div class="form-grid">
                    <?php foreach (['catalog_eyebrow', 'catalog_heading', 'catalog_intro', 'checkout_note'] as $key): ?>
                        <?php $renderField($key); ?>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="form-section" aria-labelledby="settings-payments">
                <div class="form-section__head">
                    <h2 id="settings-payments">Metode pembayaran</h2>
                    <p>Matikan metode yang sedang tidak dipakai. Minimal satu metode harus aktif. Langkah kosong memakai panduan bawaan.</p>
                </div>
                <div class="pay-grid">
                    <?php foreach ($baseMethods as $key => $defaultLabel): ?>
                        <?php
                        $prefix = 'payment_' . $key . '_';
                        $labelId = 'pay-' . $key . '-label';
                        $destId = 'pay-' . $key . '-destination';
                        $stepsId = 'pay-' . $key . '-steps';
                        ?>
                        <section class="pay-card" aria-labelledby="pay-<?= e($key) ?>-title">
                            <div class="pay-card__head">
                                <div>
                                    <h3 id="pay-<?= e($key) ?>-title"><?= e($defaultLabel) ?></h3>
                                    <span class="pay-card__key"><?= e($key) ?></span>
                                </div>
                                <label class="pay-toggle" for="pay-<?= e($key) ?>-active">
                                    <input id="pay-<?= e($key) ?>-active" type="checkbox" name="<?= e($prefix) ?>active" value="1"<?= $isActive($prefix . 'active') ? ' checked' : '' ?>>
                                    <span>Aktif</span>
                                </label>
                            </div>
                            <div class="field">
                                <label for="<?= e($labelId) ?>">Nama metode</label>
                                <input id="<?= e($labelId) ?>" type="text" name="<?= e($prefix) ?>label" value="<?= e($value($prefix . 'label', $defaultLabel)) ?>" maxlength="40" placeholder="<?= e($defaultLabel) ?>">
                                <small>Kosongkan untuk memakai nama bawaan.</small>
                            </div>
                            <div class="field">
                                <label for="<?= e($destId) ?>">Tujuan pembayaran (opsional)</label>
                                <input id="<?= e($destId) ?>" type="text" name="<?= e($prefix) ?>destination" value="<?= e($value($prefix . 'destination')) ?>" maxlength="200" placeholder="Nomor tujuan, rekening, atau nama merchant">
                            </div>
                            <?php if ($key === 'qris'): ?>
                                <div class="field field--full">
                                    <label for="pay-qris-image">Gambar QRIS</label>
                                    <?php if ($qrisImage !== ''): ?>
                                        <div class="qr-preview">
                                            <img src="<?= e($qrisImage) ?>" alt="Pratinjau kode QRIS" width="160" height="160">
                                        </div>
                                    <?php endif; ?>
                                    <input id="pay-qris-image" type="file" name="payment_qris_image" accept="image/jpeg,image/png,image/webp">
                                    <small>Unggah gambar QRIS merchant (PNG/JPG/WebP, maks. 2 MB, otomatis dikonversi ke WebP). Gambar tampil di checkout dan halaman pembayaran.</small>
                                </div>
                                <?php if ($qrisImage !== ''): ?>
                                    <label class="qr-remove">
                                        <input type="checkbox" name="payment_qris_image_remove" value="1">
                                        <span>Hapus gambar QRIS saat ini</span>
                                    </label>
                                <?php endif; ?>
                            <?php endif; ?>
                            <div class="field">
                                <label for="<?= e($stepsId) ?>">Langkah pembayaran</label>
                                <textarea id="<?= e($stepsId) ?>" name="<?= e($prefix) ?>steps" rows="5" maxlength="1200"><?= e($value($prefix . 'steps')) ?></textarea>
                                <small>Satu langkah per baris, maksimal 8 baris. Kosongkan untuk panduan bawaan.</small>
                            </div>
                        </section>
                    <?php endforeach; ?>
                </div>
            </section>

            <div class="settings-save">
                <p>Perubahan langsung dipakai di seluruh halaman setelah disimpan.</p>
                <button class="btn" type="submit">Simpan pengaturan</button>
            </div>
        </form>
    </div>
</main>
<?php app_foot(); ?>
