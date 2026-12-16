<?php
declare(strict_types=1);

$requiredLevel = $requiredLevel ?? 'user';
require_once __DIR__ . '/../../layout.php';
boot();
$user = require_login($requiredLevel);
require_post_csrf();

$base = $user['level'] === 'admin' ? 'Admin' : 'User';
$idRaw = field('id');
$id = ctype_digit($idRaw) ? (int) $idRaw : 0;
$ratingRaw = field('rating');
$rating = ctype_digit($ratingRaw) ? (int) $ratingRaw : 0;

if ($id < 1) {
    flash('Produk tidak ditemukan.', 'error');
    redirect($base . '/nextpage.php');
}

$product = row('SELECT ID_PIC FROM images WHERE ID_PIC = ? LIMIT 1', [$id]);
if (!$product) {
    flash('Produk tidak ditemukan.', 'error');
    redirect($base . '/nextpage.php');
}

if ($rating < 1 || $rating > 5) {
    flash('Penilaian harus berupa angka antara 1 dan 5.', 'error');
    redirect($base . '/Penjelasan/flapybird.php?id=' . $id);
}

try {
    save_rating($id, (int) $user['id'], $rating);
    flash('Penilaian berhasil disimpan.');
} catch (RuntimeException $exception) {
    flash($exception->getMessage(), 'error');
} catch (mysqli_sql_exception $exception) {
    flash('Penilaian gagal disimpan. Silakan coba lagi.', 'error');
}

redirect($base . '/Penjelasan/flapybird.php?id=' . $id);
