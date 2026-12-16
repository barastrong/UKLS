<?php
declare(strict_types=1);

require_once __DIR__ . '/koneksi.php';
boot();
require_post_csrf();

$email = field('Email');
$password = isset($_POST['Password']) && is_string($_POST['Password']) ? $_POST['Password'] : '';

if ($email === '' || $password === '') {
    flash('Email dan password wajib diisi.', 'error');
    redirect('index.php');
}

$user = row('SELECT ID, Username, Password, Level FROM pengguna WHERE Email = ? LIMIT 1', [$email]);

if (!$user || $user['Password'] === null || !in_array($user['Level'], ['admin', 'user'], true)) {
    flash('Email atau password salah.', 'error');
    redirect('index.php');
}

$stored = (string) $user['Password'];
$info = password_get_info($stored);
$valid = false;
$needsRehash = false;

if (($info['algo'] ?? null) !== null && ($info['algo'] ?? 0) !== 0) {
    $valid = password_verify($password, $stored);
} elseif (hash_equals($stored, $password)) {
    $valid = true;
    $needsRehash = true;
}

if (!$valid) {
    flash('Email atau password salah.', 'error');
    redirect('index.php');
}

if ($needsRehash) {
    exec_sql('UPDATE pengguna SET Password = ? WHERE ID = ?', [password_hash($password, PASSWORD_DEFAULT), (int) $user['ID']]);
}

session_regenerate_id(true);
$_SESSION['user'] = ['id' => (int) $user['ID']];
flash('Selamat datang, ' . $user['Username'] . '.');
redirect($user['Level'] === 'admin' ? 'Admin/nextpage.php' : 'User/nextpage.php');
