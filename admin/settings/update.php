<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
boot();
$admin = require_login('admin');
require_post_csrf();

$qrisImage = '';
try {
    $values = validated_site_settings($_POST);
    $file = $_FILES['payment_qris_image'] ?? ['error' => UPLOAD_ERR_NO_FILE, 'size' => 0, 'name' => '', 'tmp_name' => ''];
    $qrisImage = upload_image(is_array($file) ? $file : []);
    $removeQris = (($_POST['payment_qris_image_remove'] ?? '') === '1');
    $currentQris = site_setting('payment_qris_image', '');
    if ($qrisImage !== '') {
        $values['payment_qris_image'] = $qrisImage;
    } elseif ($removeQris) {
        $values['payment_qris_image'] = '';
    }
    save_site_settings($values);
    if ($currentQris !== '' && ($qrisImage !== '' || $removeQris)) {
        delete_upload($currentQris);
    }
    audit_admin((int) $admin['id'], 'settings.update', 'settings', null, 'Memperbarui pengaturan situs.');
    flash('Pengaturan situs disimpan.');
} catch (RuntimeException $exception) {
    if ($qrisImage !== '') {
        delete_upload($qrisImage);
    }
    $old = $_POST;
    unset($old['csrf']);
    $_SESSION['settings_old'] = $old;
    flash($exception->getMessage(), 'error');
} catch (Throwable $exception) {
    if ($qrisImage !== '') {
        delete_upload($qrisImage);
    }
    error_log('Simpan pengaturan gagal: ' . $exception->getMessage());
    flash('Pengaturan gagal disimpan. Coba lagi beberapa saat lagi.', 'error');
}

redirect('admin/settings/index.php');
