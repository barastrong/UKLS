<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/layout.php';
boot();

$user = current_user();
if (!$user) {
    redirect('auth/login.php');
}
redirect($user['level'] === 'admin' ? 'admin/dashboard.php' : 'user/catalog.php');
