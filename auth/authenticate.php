<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
boot();
require_post_csrf();

$email = field('Email');
$password = isset($_POST['Password']) && is_string($_POST['Password']) ? $_POST['Password'] : '';

if ($email === '' || $password === '') {
    flash('Email dan password wajib diisi.', 'error');
    redirect('auth/login.php');
}

$user = row('SELECT ID, Username, Password, Level FROM pengguna WHERE Email = ? LIMIT 1', [$email]);

if (!$user || $user['Password'] === null || !in_array($user['Level'], ['admin', 'user'], true)) {
    flash('Email atau password salah.', 'error');
    redirect('auth/login.php');
}

$stored = (string) $user['Password'];

if (!password_verify($password, $stored)) {
    flash('Email atau password salah.', 'error');
    redirect('auth/login.php');
}

if (password_needs_rehash($stored, PASSWORD_DEFAULT)) {
    exec_sql('UPDATE pengguna SET Password = ? WHERE ID = ?', [password_hash($password, PASSWORD_DEFAULT), (int) $user['ID']]);
}

session_regenerate_id(true);
$_SESSION['user'] = ['id' => (int) $user['ID']];
flash('Selamat datang, ' . $user['Username'] . '.');
redirect($user['Level'] === 'admin' ? 'admin/dashboard.php' : 'user/catalog.php');
