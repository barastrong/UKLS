<?php
declare(strict_types=1);

require_once __DIR__ . '/../layout.php';
boot();

$user = current_user();
if (!$user) {
    redirect('login.php');
}
redirect($user['level'] === 'admin' ? 'Admin/dashboard.php' : 'User/nextpage.php');
