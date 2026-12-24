<?php
declare(strict_types=1);

function report_filter_input(array $source, string $key, string $label): string
{
    if (!array_key_exists($key, $source) || $source[$key] === null) {
        return '';
    }
    if (!is_string($source[$key])) {
        throw new RuntimeException($label . ' tidak valid.');
    }
    return trim($source[$key]);
}

function report_date_filter(string $value, string $message): string
{
    if ($value === '') {
        return '';
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    $errors = DateTimeImmutable::getLastErrors();
    if (!$date
        || ($errors && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
        || $date->format('Y-m-d') !== $value
        || (int) $date->format('Y') < 1000) {
        throw new RuntimeException($message);
    }
    return $value;
}

function report_filters(array $source): array
{
    $from = report_date_filter(
        report_filter_input($source, 'from', 'Tanggal mulai'),
        'Tanggal mulai tidak valid.'
    );
    $to = report_date_filter(
        report_filter_input($source, 'to', 'Tanggal akhir'),
        'Tanggal akhir tidak valid.'
    );
    if ($from !== '' && $to !== '' && $from > $to) {
        throw new RuntimeException('Tanggal mulai tidak boleh setelah tanggal akhir.');
    }

    $status = report_filter_input($source, 'status', 'Filter status');
    if ($status !== '' && !array_key_exists($status, order_statuses())) {
        throw new RuntimeException('Filter status tidak valid.');
    }

    $paymentMethod = report_filter_input($source, 'payment_method', 'Filter metode pembayaran');
    if ($paymentMethod !== '' && !array_key_exists($paymentMethod, payment_method_base())) {
        throw new RuntimeException('Filter metode pembayaran tidak valid.');
    }

    $voucherRaw = report_filter_input($source, 'voucher', 'Filter voucher');
    $voucher = $voucherRaw === '' ? '' : voucher_code_input($voucherRaw);

    $query = report_filter_input($source, 'q', 'Kata kunci pencarian');
    if (text_len($query) > 100) {
        throw new RuntimeException('Kata kunci pencarian maksimal 100 karakter.');
    }

    return [
        'from' => $from,
        'to' => $to,
        'status' => $status,
        'payment_method' => $paymentMethod,
        'voucher' => $voucher,
        'q' => $query,
    ];
}

function report_page(array $source): int
{
    $value = report_filter_input($source, 'page', 'Halaman laporan');
    if ($value === '') {
        return 1;
    }
    if (preg_match('/\A[1-9][0-9]{0,5}\z/', $value) !== 1) {
        throw new RuntimeException('Halaman laporan tidak valid.');
    }
    return (int) $value;
}

function report_where(array $filters): array
{
    $conditions = [];
    $params = [];

    if ($filters['from'] !== '') {
        $conditions[] = 't.Tanggal_Pembelian >= ?';
        $params[] = $filters['from'] . ' 00:00:00';
    }
    if ($filters['to'] !== '') {
        $nextDay = (new DateTimeImmutable($filters['to']))->modify('+1 day')->format('Y-m-d');
        $conditions[] = 't.Tanggal_Pembelian < ?';
        $params[] = $nextDay . ' 00:00:00';
    }
    if ($filters['status'] !== '') {
        $conditions[] = 't.status = ?';
        $params[] = $filters['status'];
    }
    if ($filters['payment_method'] !== '') {
        $conditions[] = 't.payment_method = ?';
        $params[] = $filters['payment_method'];
    }
    if ($filters['voucher'] !== '') {
        $conditions[] = "UPPER(COALESCE(t.voucher_code, '')) = ?";
        $params[] = $filters['voucher'];
    }
    if ($filters['q'] !== '') {
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $filters['q']) . '%';
        $conditions[] = "(t.invoice_code LIKE ? ESCAPE '\\\\'
            OR t.Nama LIKE ? ESCAPE '\\\\'
            OR t.Email LIKE ? ESCAPE '\\\\'
            OR CAST(t.User_ID AS CHAR) LIKE ? ESCAPE '\\\\'
            OR p.Username LIKE ? ESCAPE '\\\\'
            OR COALESCE(t.variant_name, '') LIKE ? ESCAPE '\\\\'
            OR COALESCE(t.voucher_code, '') LIKE ? ESCAPE '\\\\')";
        array_push($params, $like, $like, $like, $like, $like, $like, $like);
    }

    return [$conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions), $params];
}

function report_totals(array $filters): array
{
    [$where, $params] = report_where($filters);
    $totals = row(
        "SELECT COUNT(*) AS order_count,
                COALESCE(SUM(CASE WHEN t.subtotal > 0 THEN t.subtotal ELSE t.Price END), 0) AS gross,
                COALESCE(SUM(t.discount_amount), 0) AS discount,
                COALESCE(SUM(t.Price), 0) AS net
         FROM topup t
         LEFT JOIN pengguna p ON p.ID = t.ID
         {$where}",
        $params
    ) ?? [];

    return [
        'count' => (int) ($totals['order_count'] ?? 0),
        'gross' => (float) ($totals['gross'] ?? 0),
        'discount' => (float) ($totals['discount'] ?? 0),
        'net' => (float) ($totals['net'] ?? 0),
    ];
}

function report_rows(array $filters, ?int $limit = null, int $offset = 0): array
{
    [$where, $params] = report_where($filters);
    $sql = "SELECT t.ID_TOPUP, t.Tanggal_Pembelian, t.invoice_code, t.Nama, t.Email,
                   t.User_ID, t.ID AS account_id, p.Username, t.variant_name,
                   t.Quantity, t.payment_method, t.voucher_code, t.subtotal,
                   t.discount_amount, t.Price, t.status
            FROM topup t
            LEFT JOIN pengguna p ON p.ID = t.ID
            {$where}
            ORDER BY t.Tanggal_Pembelian DESC, t.ID_TOPUP DESC";
    if ($limit !== null) {
        $sql .= ' LIMIT ' . max(0, $limit) . ' OFFSET ' . max(0, $offset);
    }
    return rows($sql, $params);
}

function report_csv_safe(mixed $value): string
{
    $text = (string) $value;
    if ($text === '') {
        return '';
    }
    $first = $text[0];
    $trimmed = ltrim($text, " \t\r\n");
    $trimmedFirst = $trimmed !== '' ? $trimmed[0] : '';
    $dangerous = ['=', '+', '-', '@'];
    if (in_array($first, ['=', '+', '-', '@', "\t", "\r"], true)
        || ($trimmedFirst !== '' && in_array($trimmedFirst, $dangerous, true))) {
        return "'" . $text;
    }
    return $text;
}
