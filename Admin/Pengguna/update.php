<?php
declare(strict_types=1);

require_once __DIR__ . '/../../layout.php';
boot();
$admin = require_login('admin');
require_post_csrf();

$idRaw = field('id');
$accountId = ctype_digit($idRaw) ? (int) $idRaw : 0;
$back = 'Admin/Pengguna/edit.php?id=' . $accountId;

if ($accountId < 1) {
    flash('Pengguna tidak ditemukan.', 'error');
    redirect('Admin/Pengguna/index.php');
}
$account = row('SELECT ID, Username, Email, Level FROM pengguna WHERE ID = ? LIMIT 1', [$accountId]);
if (!$account) {
    flash('Pengguna tidak ditemukan.', 'error');
    redirect('Admin/Pengguna/index.php');
}

$username = field('username');
$email = field('email');
$level = field('level');
$password = (string) ($_POST['password'] ?? '');
$isSelf = $accountId === (int) $admin['id'];

try {
    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
        throw new RuntimeException('Username harus 3–30 karakter dan hanya memakai huruf, angka, atau garis bawah.');
    }
    if (text_len($username) > 255) {
        throw new RuntimeException('Username terlalu panjang.');
    }
    if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || text_len($email) > 150)) {
        throw new RuntimeException('Format email tidak valid atau lebih dari 150 karakter.');
    }
    if (!in_array($level, ['admin', 'user'], true)) {
        throw new RuntimeException('Level pengguna tidak valid.');
    }
    if ($isSelf && $level !== 'admin') {
        throw new RuntimeException('Anda tidak dapat menurunkan level akun sendiri.');
    }

    $duplicate = row(
        'SELECT ID FROM pengguna WHERE Username = ? AND ID <> ? LIMIT 1',
        [$username, $accountId]
    );
    if ($duplicate) {
        throw new RuntimeException('Username sudah dipakai akun lain.');
    }
    if ($email !== '') {
        $duplicateEmail = row(
            'SELECT ID FROM pengguna WHERE Email = ? AND ID <> ? LIMIT 1',
            [$email, $accountId]
        );
        if ($duplicateEmail) {
            throw new RuntimeException('Email sudah dipakai akun lain.');
        }
    }

    $emailValue = $email === '' ? null : $email;
    if ($password !== '') {
        if (text_len($password) < 6) {
            throw new RuntimeException('Kata sandi baru minimal 6 karakter.');
        }
        if (text_len($password) > 72) {
            throw new RuntimeException('Kata sandi baru maksimal 72 karakter.');
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        exec_sql(
            'UPDATE pengguna SET Username = ?, Email = ?, Level = ?, Password = ? WHERE ID = ?',
            [$username, $emailValue, $level, $hash, $accountId]
        );
        if ($isSelf) {
            session_regenerate_id(true);
        }
    } else {
        exec_sql(
            'UPDATE pengguna SET Username = ?, Email = ?, Level = ? WHERE ID = ?',
            [$username, $emailValue, $level, $accountId]
        );
    }
    flash('Pengguna berhasil diperbarui.');
    redirect('Admin/Pengguna/index.php');
} catch (RuntimeException|mysqli_sql_exception $exception) {
    flash($exception->getMessage(), 'error');
    redirect($back);
}
