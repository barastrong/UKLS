<?php
if (!defined('UKLS_PRODUCT_FORM')) {
    http_response_code(404);
    exit;
}
?>
<form class="product-form" action="<?= e(url($formAction)) ?>" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="product_config_submitted" value="1">
    <?php if (!empty($productId)): ?>
        <input type="hidden" name="id" value="<?= (int) $productId ?>">
    <?php endif; ?>

    <div class="form-layout">
        <div class="form-section">
            <div class="form-section__head">
                <h2><?= e($formHeading) ?></h2>
                <p>Kolom bertanda wajib harus diisi. Bagian editorial boleh dikosongkan dan tidak akan ditampilkan di halaman detail.</p>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="nama">Nama game</label>
                    <input id="nama" name="nama" type="text" value="<?= e($product['nama']) ?>" maxlength="255" required>
                    <small>Maksimal 255 karakter.</small>
                </div>
                <div class="field">
                    <label for="price">Harga (Rupiah)</label>
                    <input id="price" name="price" type="number" value="<?= e($product['price']) ?>" min="0.01" max="99999999.99" step="0.01" inputmode="decimal" required>
                    <small>Lebih dari 0 dan maksimal Rp 99.999.999,99.</small>
                </div>
                <div class="field field--full">
                    <label for="penjelasan">Deskripsi singkat</label>
                    <textarea id="penjelasan" name="penjelasan" maxlength="550" required><?= e($product['penjelasan']) ?></textarea>
                    <small>Tampil di kartu katalog. Maksimal 550 karakter.</small>
                </div>
                <div class="field field--full">
                    <label for="penjelasan0">Paragraf pembuka</label>
                    <textarea id="penjelasan0" name="penjelasan0" maxlength="550" required><?= e($product['penjelasan0']) ?></textarea>
                    <small>Paragraf utama di halaman detail. Maksimal 550 karakter.</small>
                </div>
            </div>

            <div class="section-block">
                <h3>Bagian editorial 1</h3>
                <div class="section-block__grid">
                    <div class="field">
                        <label for="display">Label bagian 1 <span class="field-optional">(opsional)</span></label>
                        <input id="display" name="display" type="text" value="<?= e($product['display']) ?>" maxlength="150">
                    </div>
                    <div class="field">
                        <label for="penjelasan2">Isi bagian 1 <span class="field-optional">(opsional)</span></label>
                        <textarea id="penjelasan2" name="penjelasan2" maxlength="550"><?= e($product['penjelasan2']) ?></textarea>
                    </div>
                </div>
            </div>

            <div class="section-block">
                <h3>Bagian editorial 2</h3>
                <div class="section-block__grid">
                    <div class="field">
                        <label for="display2">Label bagian 2 <span class="field-optional">(opsional)</span></label>
                        <input id="display2" name="display2" type="text" value="<?= e($product['display2']) ?>" maxlength="150">
                    </div>
                    <div class="field">
                        <label for="penjelasan3">Isi bagian 2 <span class="field-optional">(opsional)</span></label>
                        <textarea id="penjelasan3" name="penjelasan3" maxlength="550"><?= e($product['penjelasan3']) ?></textarea>
                    </div>
                </div>
            </div>

            <div class="section-block">
                <h3>Bagian editorial 3</h3>
                <div class="section-block__grid">
                    <div class="field">
                        <label for="display3">Label bagian 3 <span class="field-optional">(opsional)</span></label>
                        <input id="display3" name="display3" type="text" value="<?= e($product['display3']) ?>" maxlength="150">
                    </div>
                    <div class="field">
                        <label for="penjelasan4">Isi bagian 3 <span class="field-optional">(opsional)</span></label>
                        <textarea id="penjelasan4" name="penjelasan4" maxlength="550"><?= e($product['penjelasan4']) ?></textarea>
                    </div>
                </div>
            </div>

            <div class="section-block config-section">
                <div class="config-section__head">
                    <div>
                        <h3>Paket &amp; harga</h3>
                        <p>Pelanggan memilih salah satu paket aktif saat checkout. Harga produk mengikuti paket aktif termurah.</p>
                    </div>
                    <button class="btn btn--ghost btn--sm" type="button" data-add-variant>Tambah paket</button>
                </div>
                <div class="config-list" data-config-list="variants" data-next-index="<?= count($variants) ?>">
                    <?php foreach ($variants as $i => $variant): ?>
                        <div class="config-row" data-config-row>
                            <input type="hidden" name="variants[<?= $i ?>][id]" value="<?= (int) $variant['id'] ?>">
                            <div class="field">
                                <label for="variant-name-<?= $i ?>">Nama paket</label>
                                <input id="variant-name-<?= $i ?>" name="variants[<?= $i ?>][name]" type="text" value="<?= e((string) $variant['name']) ?>" maxlength="100" required>
                            </div>
                            <div class="field">
                                <label for="variant-price-<?= $i ?>">Harga (Rupiah)</label>
                                <input id="variant-price-<?= $i ?>" name="variants[<?= $i ?>][price]" type="number" value="<?= e((string) $variant['price']) ?>" min="0.01" max="99999999.99" step="0.01" inputmode="decimal" required>
                            </div>
                            <div class="field config-check">
                                <span class="config-label">Status</span>
                                <input type="hidden" name="variants[<?= $i ?>][is_active]" value="0">
                                <label class="check-inline" for="variant-active-<?= $i ?>">
                                    <input id="variant-active-<?= $i ?>" name="variants[<?= $i ?>][is_active]" type="checkbox" value="1"<?= (int) $variant['is_active'] === 1 ? ' checked' : '' ?>>
                                    Aktif
                                </label>
                            </div>
                            <button class="btn btn--ghost btn--sm config-remove" type="button" data-remove-row>Hapus</button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p class="form-hint">Minimal satu paket harus aktif. Paket yang dihapus tetap tersimpan sebagai nama paket pada riwayat pesanan lama.</p>
            </div>

            <div class="section-block config-section">
                <div class="config-section__head">
                    <div>
                        <h3>Data akun tujuan</h3>
                        <p>Kolom ini ditampilkan di checkout dan disimpan bersama pesanan. Kunci <code>game_id</code> dipakai sebagai ID Game.</p>
                    </div>
                    <button class="btn btn--ghost btn--sm" type="button" data-add-field>Tambah kolom</button>
                </div>
                <div class="config-list" data-config-list="account_fields" data-next-index="<?= count($accountFields) ?>">
                    <?php foreach ($accountFields as $i => $fieldRow): ?>
                        <div class="config-row config-row--field" data-config-row>
                            <input type="hidden" name="account_fields[<?= $i ?>][id]" value="<?= (int) $fieldRow['id'] ?>">
                            <div class="field">
                                <label for="field-key-<?= $i ?>">Kunci <span class="field-optional">(opsional)</span></label>
                                <input id="field-key-<?= $i ?>" name="account_fields[<?= $i ?>][field_key]" type="text" value="<?= e((string) $fieldRow['field_key']) ?>" maxlength="64" pattern="[a-z][a-z0-9_]*" placeholder="otomatis dari label">
                            </div>
                            <div class="field">
                                <label for="field-label-<?= $i ?>">Label</label>
                                <input id="field-label-<?= $i ?>" name="account_fields[<?= $i ?>][label]" type="text" value="<?= e((string) $fieldRow['label']) ?>" maxlength="100" required>
                            </div>
                            <div class="field">
                                <label for="field-placeholder-<?= $i ?>">Placeholder <span class="field-optional">(opsional)</span></label>
                                <input id="field-placeholder-<?= $i ?>" name="account_fields[<?= $i ?>][placeholder]" type="text" value="<?= e((string) $fieldRow['placeholder']) ?>" maxlength="150">
                            </div>
                            <div class="field">
                                <label for="field-help-<?= $i ?>">Teks bantuan <span class="field-optional">(opsional)</span></label>
                                <input id="field-help-<?= $i ?>" name="account_fields[<?= $i ?>][help_text]" type="text" value="<?= e((string) $fieldRow['help_text']) ?>" maxlength="255">
                            </div>
                            <div class="field config-check">
                                <span class="config-label">Wajib</span>
                                <input type="hidden" name="account_fields[<?= $i ?>][is_required]" value="0">
                                <label class="check-inline" for="field-required-<?= $i ?>">
                                    <input id="field-required-<?= $i ?>" name="account_fields[<?= $i ?>][is_required]" type="checkbox" value="1"<?= (int) $fieldRow['is_required'] === 1 ? ' checked' : '' ?>>
                                    Wajib diisi
                                </label>
                            </div>
                            <button class="btn btn--ghost btn--sm config-remove" type="button" data-remove-row>Hapus</button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p class="form-hint">Maksimal 50 kolom per produk. Kunci hanya huruf kecil, angka, dan garis bawah, diawali huruf.</p>
            </div>

            <template id="variant-row-template">
                <div class="config-row" data-config-row>
                    <input type="hidden" name="variants[__INDEX__][id]" value="0">
                    <div class="field">
                        <label for="variant-name-__INDEX__">Nama paket</label>
                        <input id="variant-name-__INDEX__" name="variants[__INDEX__][name]" type="text" maxlength="100" required>
                    </div>
                    <div class="field">
                        <label for="variant-price-__INDEX__">Harga (Rupiah)</label>
                        <input id="variant-price-__INDEX__" name="variants[__INDEX__][price]" type="number" min="0.01" max="99999999.99" step="0.01" inputmode="decimal" required>
                    </div>
                    <div class="field config-check">
                        <span class="config-label">Status</span>
                        <input type="hidden" name="variants[__INDEX__][is_active]" value="0">
                        <label class="check-inline" for="variant-active-__INDEX__">
                            <input id="variant-active-__INDEX__" name="variants[__INDEX__][is_active]" type="checkbox" value="1" checked>
                            Aktif
                        </label>
                    </div>
                    <button class="btn btn--ghost btn--sm config-remove" type="button" data-remove-row>Hapus</button>
                </div>
            </template>

            <template id="field-row-template">
                <div class="config-row config-row--field" data-config-row>
                    <input type="hidden" name="account_fields[__INDEX__][id]" value="0">
                    <div class="field">
                        <label for="field-key-__INDEX__">Kunci <span class="field-optional">(opsional)</span></label>
                        <input id="field-key-__INDEX__" name="account_fields[__INDEX__][field_key]" type="text" maxlength="64" pattern="[a-z][a-z0-9_]*" placeholder="otomatis dari label">
                    </div>
                    <div class="field">
                        <label for="field-label-__INDEX__">Label</label>
                        <input id="field-label-__INDEX__" name="account_fields[__INDEX__][label]" type="text" maxlength="100" required>
                    </div>
                    <div class="field">
                        <label for="field-placeholder-__INDEX__">Placeholder <span class="field-optional">(opsional)</span></label>
                        <input id="field-placeholder-__INDEX__" name="account_fields[__INDEX__][placeholder]" type="text" maxlength="150">
                    </div>
                    <div class="field">
                        <label for="field-help-__INDEX__">Teks bantuan <span class="field-optional">(opsional)</span></label>
                        <input id="field-help-__INDEX__" name="account_fields[__INDEX__][help_text]" type="text" maxlength="255">
                    </div>
                    <div class="field config-check">
                        <span class="config-label">Wajib</span>
                        <input type="hidden" name="account_fields[__INDEX__][is_required]" value="0">
                        <label class="check-inline" for="field-required-__INDEX__">
                            <input id="field-required-__INDEX__" name="account_fields[__INDEX__][is_required]" type="checkbox" value="1" checked>
                            Wajib diisi
                        </label>
                    </div>
                    <button class="btn btn--ghost btn--sm config-remove" type="button" data-remove-row>Hapus</button>
                </div>
            </template>

            <div class="form-actions">
                <button class="btn btn--accent" type="submit"><?= e($submitLabel) ?></button>
                <a class="btn btn--ghost" href="<?= e(url('admin/products/index.php')) ?>">Batal</a>
            </div>
        </div>

        <aside class="form-aside">
            <div class="form-section product-media">
                <div class="form-section__head">
                    <h2>Gambar produk</h2>
                    <p>Gambar tampil di kartu katalog, halaman detail, dan riwayat pesanan.</p>
                </div>
                <?php if ($currentImage !== ''): ?>
                    <div class="current-image">
                        <img src="<?= e($currentImage) ?>" alt="Gambar <?= e($product['nama']) ?> saat ini">
                        <small>Gambar saat ini. Unggah berkas baru untuk menggantinya.</small>
                    </div>
                <?php endif; ?>
                <div class="field">
                    <label for="gambar"><?= $imageRequired ? 'Pilih gambar' : 'Ganti gambar (opsional)' ?></label>
                    <input id="gambar" name="gambar" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"<?= $imageRequired ? ' required' : '' ?>>
                    <small>Format JPG, PNG, atau WebP. Maksimal 2 MB, otomatis dikonversi ke WebP.</small>
                </div>
                <?php if (!$imageRequired): ?>
                    <p class="form-hint">Biarkan kosong jika gambar tidak diganti. Gambar lama akan dihapus setelah produk berhasil diperbarui.</p>
                <?php endif; ?>
            </div>
        </aside>
    </div>
</form>
<script>
(function () {
    var form = document.querySelector('.product-form');
    if (!form) return;
    function bindRemove(row) {
        var button = row.querySelector('[data-remove-row]');
        if (button) button.addEventListener('click', function () { row.remove(); });
    }
    form.querySelectorAll('[data-config-row]').forEach(bindRemove);
    function addRow(listName, templateId) {
        var list = form.querySelector('[data-config-list="' + listName + '"]');
        var template = document.getElementById(templateId);
        if (!list || !template) return;
        var index = parseInt(list.getAttribute('data-next-index') || '0', 10);
        list.setAttribute('data-next-index', String(index + 1));
        list.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(index)));
        bindRemove(list.lastElementChild);
    }
    var addVariant = form.querySelector('[data-add-variant]');
    var addField = form.querySelector('[data-add-field]');
    if (addVariant) addVariant.addEventListener('click', function () { addRow('variants', 'variant-row-template'); });
    if (addField) addField.addEventListener('click', function () { addRow('account_fields', 'field-row-template'); });
}());
</script>
