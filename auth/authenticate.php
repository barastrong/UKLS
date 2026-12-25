<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
boot();
require_post_csrf();

$email = normalize_email(field('Email'));
$password = isset($_POST['Password']) && is_string($_POST['Password']) ? $_POST['Password'] : '';

if ($email === '' || $password === '') {
    flash('Email dan password wajib diisi.', 'error');
    redirect('auth/login.php');
}

$accountBucket = 'login-account:' . $email;
if (!auth_throttle_consume_many([
    [$accountBucket, 5, 900],
    ['login-ip:' . client_ip(), 20, 900],
])) {
    flash('Terlalu banyak percobaan masuk. Coba lagi beberapa menit lagi.', 'error');
    redirect('auth/login.php');
}

$user = row(
    'SELECT ID, Username, Password, Email, Level, email_verified_at, auth_version FROM pengguna WHERE Email = ? LIMIT 1',
    [$email]
);

if (!$user || $user['Password'] === null || !in_array($user['Level'], ['admin', 'user'], true)) {
    flash('Email atau password salah.', 'error');
    redirect('auth/login.php');
}

$stored = (string) $user['Password'];

if (!password_verify($password, $stored)) {
    flash('Email atau password salah.', 'error');
    redirect('auth/login.php');
}

auth_throttle_clear($accountBucket);

if ($user['email_verified_at'] === null) {
    $_SESSION['verify_email'] = normalize_email((string) $user['Email']);
    flash('Email Anda belum diverifikasi. Kirim ulang tautan verifikasi untuk melanjutkan.', 'info');
    redirect('auth/verify.php');
}

if (password_needs_rehash($stored, PASSWORD_DEFAULT)) {
    exec_sql('UPDATE pengguna SET Password = ? WHERE ID = ?', [password_hash($password, PASSWORD_DEFAULT), (int) $user['ID']]);
}

unset($_SESSION['verify_email']);
authenticate_session((int) $user['ID'], (int) $user['auth_version']);
flash('Selamat datang, ' . $user['Username'] . '.');
redirect($user['Level'] === 'admin' ? 'admin/dashboard.php' : 'user/catalog.php');
