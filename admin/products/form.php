<?php
if (!defined('UKLS_PRODUCT_FORM')) {
    http_response_code(404);
    exit;
}
?>
<form class="product-form" action="<?= e(url($formAction)) ?>" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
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
