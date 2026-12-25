<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/layout.php';
boot();
$admin = require_login('admin');
require_post_csrf();

$idRaw = field('id');
$accountId = ctype_digit($idRaw) ? (int) $idRaw : 0;
$back = 'admin/users/edit.php?id=' . $accountId;

if ($accountId < 1) {
    flash('Pengguna tidak ditemukan.', 'error');
    redirect('admin/users/index.php');
}
$account = row('SELECT ID, Username, Email, Level, auth_version FROM pengguna WHERE ID = ? LIMIT 1', [$accountId]);
if (!$account) {
    flash('Pengguna tidak ditemukan.', 'error');
    redirect('admin/users/index.php');
}

$username = field('username');
$email = normalize_email(field('email'));
$level = field('level');
$currentPassword = isset($_POST['current_password']) && is_string($_POST['current_password']) ? $_POST['current_password'] : '';
$password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
$isSelf = $accountId === (int) $admin['id'];

try {
    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
        throw new RuntimeException('Username harus 3-30 karakter dan hanya memakai huruf, angka, atau garis bawah.');
    }
    if (text_len($username) > 255) {
        throw new RuntimeException('Username terlalu panjang.');
    }
    if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || text_len($email) > 150)) {
        throw new RuntimeException('Format email tidak valid atau lebih dari 150 karakter.');
    }
    $storedEmail = normalize_email((string) ($account['Email'] ?? ''));
    if ($storedEmail !== '' && $email === '') {
        throw new RuntimeException('Email yang sudah terdaftar tidak dapat dikosongkan.');
    }
    if (!in_array($level, ['admin', 'user'], true)) {
        throw new RuntimeException('Level pengguna tidak valid.');
    }
    if ($isSelf && $level !== 'admin') {
        throw new RuntimeException('Anda tidak dapat menurunkan level akun sendiri.');
    }

    $emailChanged = $email !== $storedEmail;
    $passwordChanged = $password !== '';
    $levelChanged = $level !== (string) $account['Level'];
    if ($emailChanged || $passwordChanged || $levelChanged) {
        if ($currentPassword === '') {
            throw new RuntimeException('Masukkan kata sandi Anda saat ini untuk mengubah email, level, atau kata sandi.');
        }
        $adminRow = row('SELECT Password FROM pengguna WHERE ID = ? LIMIT 1', [(int) $admin['id']]);
        $adminHash = (string) ($adminRow['Password'] ?? '');
        if ($adminHash === '' || !password_verify($currentPassword, $adminHash)) {
            throw new RuntimeException('Kata sandi Anda saat ini tidak sesuai.');
        }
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

    $newHash = null;
    if ($passwordChanged) {
        if (text_len($password) < 6) {
            throw new RuntimeException('Kata sandi baru minimal 6 karakter.');
        }
        if (strlen($password) > 72) {
            throw new RuntimeException('Kata sandi baru maksimal 72 byte.');
        }
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        if (!is_string($newHash)) {
            throw new RuntimeException('Kata sandi baru gagal diproses.');
        }
    }

    $emailValue = $email === '' ? null : $email;
    $versionBumped = $emailChanged || $passwordChanged || $levelChanged;
    $rawToken = null;
    $newVersion = (int) $account['auth_version'];

    if ($versionBumped) {
        $saved = run_in_transaction(
            static function () use ($accountId, $username, $emailValue, $level, $newHash, $emailChanged, $passwordChanged): array {
                $sets = ['Username = ?', 'Email = ?', 'Level = ?'];
                $params = [$username, $emailValue, $level];
                if ($newHash !== null) {
                    $sets[] = 'Password = ?';
                    $params[] = $newHash;
                }
                if ($emailChanged) {
                    $sets[] = 'email_verified_at = NULL';
                }
                $sets[] = 'auth_version = auth_version + 1';
                $params[] = $accountId;
                exec_sql('UPDATE pengguna SET ' . implode(', ', $sets) . ' WHERE ID = ?', $params);
                if ($emailChanged || $passwordChanged) {
                    auth_tokens_invalidate_user($accountId);
                }
                $token = $emailChanged ? auth_token_issue($accountId, 'verify_email', (string) $emailValue) : null;
                $versionRow = row('SELECT auth_version FROM pengguna WHERE ID = ? LIMIT 1', [$accountId]);
                if ($versionRow === null) {
                    throw new RuntimeException('Pengguna tidak ditemukan.');
                }
                return ['version' => (int) $versionRow['auth_version'], 'token' => $token];
            }
        );
        $newVersion = (int) $saved['version'];
        $rawToken = $saved['token'];
    } else {
        exec_sql(
            'UPDATE pengguna SET Username = ?, Email = ?, Level = ? WHERE ID = ?',
            [$username, $emailValue, $level, $accountId]
        );
    }

    if ($isSelf && $versionBumped && !$emailChanged) {
        authenticate_session($accountId, $newVersion);
    }

    $sent = null;
    if ($emailChanged) {
        $sent = send_verification_email((string) $emailValue, (string) $rawToken);
    }

    $changes = [];
    if ($emailChanged) {
        $changes[] = 'email diubah';
    }
    if ($passwordChanged) {
        $changes[] = 'kata sandi diatur ulang';
    }
    if ($levelChanged) {
        $changes[] = 'level ' . (string) $account['Level'] . ' menjadi ' . $level;
    }
    audit_admin(
        (int) $admin['id'],
        'user.update',
        'user',
        $accountId,
        'Memperbarui pengguna "' . $username . '" (#' . $accountId . '): ' . implode(', ', $changes ?: ['data akun'])
    );

    if ($isSelf && $emailChanged) {
        $_SESSION = [];
        session_regenerate_id(true);
        flash(
            $sent
                ? 'Email Anda berhasil diperbarui. Tautan verifikasi telah dikirim ke alamat baru. Silakan verifikasi lalu masuk kembali.'
                : 'Email Anda berhasil diperbarui, tetapi tautan verifikasi gagal dikirim. Silakan masuk lalu kirim ulang dari halaman verifikasi.',
            $sent ? 'ok' : 'error'
        );
        redirect('auth/login.php');
    }

    if ($emailChanged) {
        flash(
            $sent
                ? 'Pengguna berhasil diperbarui. Tautan verifikasi telah dikirim ke email baru.'
                : 'Pengguna berhasil diperbarui, tetapi email verifikasi gagal dikirim. Pengguna dapat meminta kirim ulang dari halaman verifikasi.',
            $sent ? 'ok' : 'error'
        );
    } else {
        flash('Pengguna berhasil diperbarui.');
    }
    redirect('admin/users/index.php');
} catch (mysqli_sql_exception $exception) {
    if ((int) $exception->getCode() === 1062) {
        flash('Username atau email sudah dipakai akun lain.', 'error');
    } else {
        error_log('Pembaruan pengguna gagal: ' . $exception->getMessage());
        flash('Pengguna gagal diperbarui. Silakan coba lagi.', 'error');
    }
    redirect($back);
} catch (RuntimeException $exception) {
    flash($exception->getMessage(), 'error');
    redirect($back);
} catch (Throwable $exception) {
    error_log('Pembaruan pengguna gagal: ' . $exception->getMessage());
    flash('Pengguna gagal diperbarui. Silakan coba lagi.', 'error');
    redirect($back);
}
