<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/layout.php';
boot();
$user = current_user();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    $idRaw = isset($_GET['id']) && is_string($_GET['id']) ? $_GET['id'] : '';
    $orderId = ctype_digit($idRaw) ? (int) $idRaw : 0;
    if ($orderId < 1) {
        http_response_code(404);
        exit('Bukti pembayaran tidak ditemukan.');
    }
    expire_stale_orders();
    $order = find_order_for_viewer($orderId, $user, $_SESSION, true);
    $path = $order ? payment_proof_path(isset($order['payment_proof_path']) ? (string) $order['payment_proof_path'] : null) : null;
    if ($path === null) {
        http_response_code(404);
        exit('Bukti pembayaran tidak ditemukan.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        http_response_code(404);
        exit('Bukti pembayaran tidak ditemukan.');
    }
    $extension = pathinfo($path, PATHINFO_EXTENSION);
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . (string) filesize($path));
    header('Content-Disposition: inline; filename="bukti-' . $orderId . '.' . $extension . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store, max-age=0');
    readfile($path);
    exit;
}

require_post_csrf();
$orderId = ctype_digit(field('Id_TOPUP')) ? (int) field('Id_TOPUP') : 0;
if ($orderId < 1) {
    flash('Pesanan tidak ditemukan.', 'error');
    redirect('user/orders/index.php');
}
$redirectPath = 'user/receipt/index.php?id=' . $orderId;
if ($user !== null && $user['level'] === 'admin') {
    http_response_code(403);
    exit('Admin tidak dapat mengunggah bukti pembayaran.');
}
expire_stale_orders();
$order = find_order_for_viewer($orderId, $user, $_SESSION, false);
if (!$order) {
    flash('Pesanan tidak ditemukan.', 'error');
    redirect($redirectPath);
}
if (($order['status'] ?? '') !== 'pending') {
    flash('Bukti pembayaran hanya dapat diunggah untuk pesanan yang menunggu pembayaran.', 'error');
    redirect($redirectPath);
}
$actorType = $user === null ? 'guest' : 'customer';
$file = $_FILES['bukti'] ?? null;
$filename = null;
try {
    if (!is_array($file)) {
        throw new RuntimeException('Pilih file bukti pembayaran.');
    }
    $filename = save_payment_proof($file);
    $result = attach_payment_proof($orderId, $filename, $actorType, $user['id'] ?? null);
    if (!($result['ok'] ?? false)) {
        delete_payment_proof($filename);
        flash(order_transition_error_message((string) ($result['reason'] ?? '')), 'error');
        redirect($redirectPath);
    }
    if ($user !== null) {
        send_order_status_email($orderId);
    }
    flash('Bukti pembayaran terkirim. Pesanan menunggu verifikasi admin.');
} catch (RuntimeException $exception) {
    if ($filename !== null) {
        delete_payment_proof($filename);
    }
    flash($exception->getMessage(), 'error');
} catch (Throwable $exception) {
    if ($filename !== null) {
        delete_payment_proof($filename);
    }
    throw $exception;
}
redirect($redirectPath);
