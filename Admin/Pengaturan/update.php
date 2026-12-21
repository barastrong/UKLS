<?php
declare(strict_types=1);

require_once __DIR__ . '/../../koneksi.php';
boot();
require_login('admin');
require_post_csrf();

try {
    save_site_settings(validated_site_settings($_POST));
    flash('Pengaturan situs disimpan.');
} catch (RuntimeException $exception) {
    $old = $_POST;
    unset($old['csrf']);
    $_SESSION['settings_old'] = $old;
    flash($exception->getMessage(), 'error');
} catch (Throwable $exception) {
    error_log('Simpan pengaturan gagal: ' . $exception->getMessage());
    flash('Pengaturan gagal disimpan. Coba lagi beberapa saat lagi.', 'error');
}

redirect('Admin/Pengaturan/index.php');
