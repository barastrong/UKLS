<?php
declare(strict_types=1);

function load_env_file(string $path): void
{
    if (!is_file($path) || !is_readable($path)) {
        return;
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }
    foreach ($lines as $line) {
        $line = trim($line);
        if (str_starts_with($line, "\xEF\xBB\xBF")) {
            $line = substr($line, 3);
        }
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key) !== 1 || getenv($key) !== false) {
            continue;
        }
        $value = trim($value);
        $length = strlen($value);
        if ($length >= 2 && (($value[0] === '"' && $value[$length - 1] === '"') || ($value[0] === "'" && $value[$length - 1] === "'"))) {
            $value = substr($value, 1, -1);
        }
        putenv($key . '=' . $value);
    }
}
load_env_file(dirname(__DIR__) . '/.env');
$dbConfig = [
    'host' => (string) (getenv('UKLS_DB_HOST') ?: 'localhost'),
    'user' => (string) (getenv('UKLS_DB_USER') ?: ''),
    'pass' => (string) (getenv('UKLS_DB_PASS') ?: ''),
    'name' => (string) (getenv('UKLS_DB_NAME') ?: 'ukl'),
];
if ($dbConfig['user'] === '') {
    throw new RuntimeException('Konfigurasi database belum tersedia.');
}
$mailTransport = strtolower(trim((string) (getenv('UKLS_MAIL_TRANSPORT') ?: '')));
if (!in_array($mailTransport, ['mail', 'smtp', 'log'], true)) {
    $mailHost = strtolower(trim((string) ($_SERVER['SERVER_NAME'] ?? 'localhost')));
    $mailTransport = PHP_SAPI !== 'cli' && !in_array($mailHost, ['', 'localhost', '127.0.0.1', '::1'], true) ? 'mail' : 'log';
}
$smtpHost = trim((string) (getenv('UKLS_SMTP_HOST') ?: ''));
if ($smtpHost !== '' && preg_match('/[\x00-\x20\x7f\/\\\\@?#]/', $smtpHost)) {
    $smtpHost = '';
}
$smtpPortRaw = trim((string) (getenv('UKLS_SMTP_PORT') ?: ''));
if ($smtpPortRaw === '') {
    $smtpPort = 587;
} elseif (ctype_digit($smtpPortRaw) && (int) $smtpPortRaw >= 1 && (int) $smtpPortRaw <= 65535) {
    $smtpPort = (int) $smtpPortRaw;
} else {
    $smtpPort = 0;
}
$smtpSecure = strtolower(trim((string) (getenv('UKLS_SMTP_SECURE') ?: '')));
if ($smtpSecure === '') {
    $smtpSecure = $smtpPort === 465 ? 'ssl' : 'tls';
} elseif (!in_array($smtpSecure, ['tls', 'ssl', 'none'], true)) {
    $smtpSecure = 'invalid';
}
$smtpUser = (string) (getenv('UKLS_SMTP_USER') ?: '');
$smtpUser = trim($smtpUser);
$smtpPass = (string) (getenv('UKLS_SMTP_PASS') ?: '');
$smtpCafile = trim((string) (getenv('UKLS_SMTP_CAFILE') ?: ''));
$mailFrom = trim((string) (getenv('UKLS_MAIL_FROM') ?: ''));
if (($mailFrom === '' || filter_var($mailFrom, FILTER_VALIDATE_EMAIL) === false)
    && $smtpUser !== '' && filter_var($smtpUser, FILTER_VALIDATE_EMAIL) !== false) {
    $mailFrom = $smtpUser;
}
if ($mailFrom === '' || filter_var($mailFrom, FILTER_VALIDATE_EMAIL) === false) {
    $mailFrom = 'no-reply@localhost';
}
$appUrl = trim((string) (getenv('UKLS_APP_URL') ?: ''));
if ($appUrl !== '' && (preg_match('~^https?://~i', $appUrl) !== 1 || filter_var($appUrl, FILTER_VALIDATE_URL) === false || strpbrk($appUrl, '?#') !== false)) {
    $appUrl = '';
}
$appUrl = rtrim($appUrl, '/');
define('DB_HOST', $dbConfig['host']);
define('DB_USER', $dbConfig['user']);
define('DB_PASS', $dbConfig['pass']);
define('DB_NAME', $dbConfig['name']);
define('MAIL_TRANSPORT', $mailTransport);
define('MAIL_FROM', $mailFrom);
define('SMTP_HOST', $smtpHost);
define('SMTP_PORT', $smtpPort);
define('SMTP_SECURE', $smtpSecure);
define('SMTP_USER', $smtpUser);
define('SMTP_PASS', $smtpPass);
define('SMTP_CAFILE', $smtpCafile);
define('APP_URL', $appUrl);
unset($dbConfig, $mailTransport, $mailHost, $mailFrom, $smtpHost, $smtpPortRaw, $smtpPort, $smtpSecure, $smtpUser, $smtpPass, $smtpCafile, $appUrl);

function db(): mysqli
{
    static $connection = null;
    if (!$connection instanceof mysqli) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        $connection->set_charset('utf8mb4');
    }
    return $connection;
}

function catalog_cache_remember(string $key, int $ttl, callable $resolver): array
{
    $path = dirname(__DIR__) . '/storage/cache/' . preg_replace('/[^a-z0-9_-]/i', '', $key) . '.json';
    $raw = @file_get_contents($path);
    if ($raw !== false) {
        $cached = json_decode($raw, true);
        if (is_array($cached)
            && (int) ($cached['expires_at'] ?? 0) > time()
            && is_array($cached['data'] ?? null)) {
            return $cached['data'];
        }
    }
    $data = $resolver();
    $dir = dirname($path);
    if (is_dir($dir) || @mkdir($dir, 0755, true)) {
        @file_put_contents(
            $path,
            json_encode(['expires_at' => time() + $ttl, 'data' => $data], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            LOCK_EX
        );
    }
    return $data;
}

function catalog_cache_forget(): void
{
    foreach (glob(dirname(__DIR__) . '/storage/cache/catalog-*.json') ?: [] as $file) {
        @unlink($file);
    }
}

function boot(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function text_len(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function base_url(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $root = str_replace('\\', '/', dirname(__DIR__));
    $script = str_replace('\\', '/', (string) (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: ($_SERVER['SCRIPT_FILENAME'] ?? '')));
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
    $base = '';
    if ($script !== '' && stripos($script, $root . '/') === 0) {
        $relative = substr($script, strlen($root));
        $depth = substr_count(trim($relative, '/'), '/');
        $dir = str_replace('\\', '/', dirname($scriptName));
        for ($i = 0; $i < $depth; $i++) {
            $dir = str_replace('\\', '/', dirname($dir));
        }
        $dir = rtrim($dir, '/');
        if ($dir !== '' && $dir !== '.') {
            $base = '/' . ltrim($dir, '/');
        }
    }
    return $base;
}

function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    if ($path === '') {
        return base_url() !== '' ? base_url() : '/';
    }
    $parts = explode('?', $path, 2);
    $encoded = implode('/', array_map(
        static fn (string $segment): string => rawurlencode($segment),
        explode('/', $parts[0])
    ));
    $result = base_url() . '/' . $encoded;
    if (isset($parts[1])) {
        $result .= '?' . $parts[1];
    }
    return $result;
}

function app_origin(): string
{
    static $origin = null;
    if ($origin !== null) {
        return $origin;
    }
    if (APP_URL !== '') {
        $parts = parse_url(APP_URL);
        if (is_array($parts) && isset($parts['scheme'], $parts['host'])) {
            $origin = strtolower($parts['scheme']) . '://' . $parts['host'] . (isset($parts['port']) ? ':' . (int) $parts['port'] : '');
            return $origin;
        }
    }
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $secure ? 'https' : 'http';
    $host = strtolower(trim((string) ($_SERVER['SERVER_NAME'] ?? 'localhost')));
    if ($host === '' || (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false
        && filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false)) {
        $host = 'localhost';
    }
    $port = (int) ($_SERVER['SERVER_PORT'] ?? 0);
    $defaultPort = $scheme === 'https' ? 443 : 80;
    $origin = $scheme . '://' . $host . ($port > 0 && $port <= 65535 && $port !== $defaultPort ? ':' . $port : '');
    return $origin;
}

function absolute_url(string $path = ''): string
{
    if (APP_URL === '') {
        return app_origin() . url($path);
    }
    $relative = url($path);
    $base = base_url();
    if ($base !== '' && ($relative === $base || str_starts_with($relative, $base . '/'))) {
        $relative = substr($relative, strlen($base));
    }
    return APP_URL . '/' . ltrim($relative, '/');
}

function normalize_email(string $email): string
{
    return strtolower(trim($email));
}

function redirect(string $path): never
{
    $location = preg_match('~^https?://~i', $path) ? $path : url($path);
    header('Location: ' . $location);
    exit;
}

function field(string $key, string $default = '', ?array $source = null): string
{
    $source = $source ?? $_POST;
    $value = $source[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

function csrf(): string
{
    if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf()) . '">';
}

function require_post_csrf(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        http_response_code(405);
        exit('Metode tidak diizinkan.');
    }
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals(csrf(), $token)) {
        http_response_code(403);
        exit('Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
    }
}

function flash(string $message, string $type = 'ok'): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        boot();
    }
    $_SESSION['flash'][] = ['msg' => $message, 'type' => $type];
}

function flash_html(): string
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    if (!is_array($items) || $items === []) {
        return '';
    }
    $html = '<div class="flash-stack" aria-live="polite">';
    foreach ($items as $item) {
        $type = in_array($item['type'] ?? '', ['ok', 'error', 'info'], true) ? $item['type'] : 'info';
        $role = $type === 'error' ? 'alert' : 'status';
        $html .= '<div class="flash flash--' . $type . '" role="' . $role . '">' . e($item['msg'] ?? '') . '</div>';
    }
    return $html . '</div>';
}

function current_user(): ?array
{
    static $loaded = false;
    static $user = null;
    if ($loaded) {
        return $user;
    }
    $loaded = true;
    $id = $_SESSION['user']['id'] ?? null;
    if (!is_int($id) && !(is_string($id) && ctype_digit($id))) {
        return null;
    }
    $row = row(
        'SELECT ID, Username, Email, Level, Tanggal_Register, email_verified_at, auth_version FROM pengguna WHERE ID = ? LIMIT 1',
        [(int) $id]
    );
    if (!$row) {
        unset($_SESSION['user']);
        return null;
    }
    $sessionVersion = $_SESSION['user']['auth_version'] ?? null;
    if ((!is_int($sessionVersion) && !(is_string($sessionVersion) && ctype_digit($sessionVersion)))
        || (int) $sessionVersion !== (int) $row['auth_version']) {
        unset($_SESSION['user']);
        return null;
    }
    $user = [
        'id' => (int) $row['ID'],
        'username' => (string) $row['Username'],
        'email' => $row['Email'] !== null ? (string) $row['Email'] : '',
        'level' => (string) $row['Level'],
        'joined' => (string) ($row['Tanggal_Register'] ?? ''),
        'email_verified' => $row['email_verified_at'] !== null,
        'auth_version' => (int) $row['auth_version'],
    ];
    return $user;
}

function require_login(?string $level = null): array
{
    $user = current_user();
    if (!$user) {
        flash('Silakan masuk terlebih dahulu.', 'error');
        redirect('auth/login.php');
    }
    if ($level !== null && $user['level'] !== $level) {
        flash('Anda tidak memiliki akses ke halaman tersebut.', 'error');
        redirect($user['level'] === 'admin' ? 'admin/dashboard.php' : 'user/catalog.php');
    }
    return $user;
}

function rupiah(float|int|string $amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function tgl(?string $datetime): string
{
    if (!$datetime) {
        return '-';
    }
    $timestamp = strtotime($datetime);
    if ($timestamp === false) {
        return '-';
    }
    $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return date('j', $timestamp) . ' ' . $months[(int) date('n', $timestamp) - 1] . ' ' . date('Y, H:i', $timestamp);
}

function initial(string $name): string
{
    $name = trim($name);
    if ($name === '') {
        return '?';
    }
    $char = function_exists('mb_substr') ? mb_substr($name, 0, 1, 'UTF-8') : substr($name, 0, 1);
    return strtoupper($char);
}

function image_url(?string $path): string
{
    if ($path === null || trim($path) === '') {
        return '';
    }
    $name = basename(str_replace('\\', '/', $path));
    if ($name === '' || $name === '.' || $name === '..') {
        return '';
    }
    return url('assets/uploads/products/' . rawurlencode($name));
}

function upload_image(array $file): string
{
    if (!isset($file['error']) || is_array($file['error'])) {
        throw new RuntimeException('Berkas gambar tidak valid.');
    }
    $code = (int) $file['error'];
    if ($code === UPLOAD_ERR_NO_FILE) {
        return '';
    }
    if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) {
        throw new RuntimeException('Ukuran gambar melebihi 2 MB.');
    }
    if ($code !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Gambar gagal diunggah. Coba lagi.');
    }
    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > 2 * 1024 * 1024) {
        throw new RuntimeException('Ukuran gambar harus antara 1 byte dan 2 MB.');
    }
    $original = (string) ($file['name'] ?? '');
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        throw new RuntimeException('Format gambar harus JPG, JPEG, PNG, atau WebP.');
    }
    $tmp = (string) ($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        throw new RuntimeException('Berkas gambar tidak valid.');
    }
    $info = @getimagesize($tmp);
    if ($info === false || !in_array($info[2] ?? 0, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
        throw new RuntimeException('Berkas yang diunggah bukan gambar JPG, PNG, atau WebP yang valid.');
    }
    if (!function_exists('imagewebp')) {
        throw new RuntimeException('Konversi WebP tidak tersedia di server.');
    }
    $image = match ($info[2]) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($tmp),
        IMAGETYPE_PNG => @imagecreatefrompng($tmp),
        IMAGETYPE_WEBP => @imagecreatefromwebp($tmp),
        default => false,
    };
    if (!$image) {
        throw new RuntimeException('Gambar gagal dibaca untuk dikonversi.');
    }
    if (!imageistruecolor($image)) {
        imagepalettetotruecolor($image);
    }
    if ($info[2] === IMAGETYPE_PNG || $info[2] === IMAGETYPE_WEBP) {
        imagealphablending($image, false);
        imagesavealpha($image, true);
    }
    $dir = dirname(__DIR__) . '/assets/uploads/products';
    if (!is_dir($dir) && !mkdir($dir, 0775, true)) {
        imagedestroy($image);
        throw new RuntimeException('Folder upload tidak tersedia.');
    }
    $filename = bin2hex(random_bytes(8)) . '.webp';
    $target = $dir . '/' . $filename;
    $saved = @imagewebp($image, $target, 82);
    imagedestroy($image);
    if (!$saved || !is_file($target)) {
        @unlink($target);
        throw new RuntimeException('Gambar gagal dikonversi ke WebP.');
    }
    return 'uploads/' . $filename;
}

function delete_upload(?string $path): void
{
    if ($path === null || trim($path) === '') {
        return;
    }
    $base = realpath(dirname(__DIR__) . '/assets/uploads/products');
    $name = basename(str_replace('\\', '/', $path));
    $full = $base !== false && $name !== '' && $name !== '.' && $name !== '..'
        ? realpath($base . DIRECTORY_SEPARATOR . $name)
        : false;
    if ($base !== false && $full !== false && strcasecmp(dirname($full), $base) === 0 && is_file($full)) {
        @unlink($full);
    }
}

function stmt(string $sql, array $params = []): mysqli_stmt
{
    $statement = db()->prepare($sql);
    if ($params === []) {
        $statement->execute();
    } else {
        $statement->execute($params);
    }
    return $statement;
}

function rows(string $sql, array $params = []): array
{
    $statement = stmt($sql, $params);
    $result = $statement->get_result();
    $data = $result->fetch_all(MYSQLI_ASSOC);
    $statement->close();
    return $data;
}

function row(string $sql, array $params = []): ?array
{
    $statement = stmt($sql, $params);
    $result = $statement->get_result();
    $data = $result->fetch_assoc();
    $statement->close();
    return $data ?: null;
}

function exec_sql(string $sql, array $params = []): int
{
    $statement = stmt($sql, $params);
    $insertId = (int) $statement->insert_id;
    $affected = (int) $statement->affected_rows;
    $statement->close();
    return $insertId > 0 ? $insertId : $affected;
}

function run_in_transaction(callable $callback): mixed
{
    $db = db();
    $probe = 'ukls_probe_' . bin2hex(random_bytes(6));
    $nested = false;
    try {
        $db->query('SAVEPOINT ' . $probe);
        $db->query('RELEASE SAVEPOINT ' . $probe);
        $nested = true;
    } catch (mysqli_sql_exception) {
    }
    if ($nested) {
        return $callback();
    }
    $db->begin_transaction();
    try {
        $result = $callback();
        $db->commit();
        return $result;
    } catch (Throwable $exception) {
        try {
            $db->rollback();
        } catch (Throwable) {
        }
        throw $exception;
    }
}

function client_ip(): string
{
    $ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    return filter_var($ip, FILTER_VALIDATE_IP) !== false ? $ip : 'unknown';
}

function authenticate_session(int $userId, int $authVersion): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = ['id' => $userId, 'auth_version' => $authVersion];
}

function auth_throttle_consume_many(array $buckets): bool
{
    if ($buckets === []) {
        return true;
    }
    $db = db();
    $db->begin_transaction();
    try {
        $allowed = true;
        foreach ($buckets as $bucket) {
            $name = (string) ($bucket[0] ?? '');
            $limit = (int) ($bucket[1] ?? 0);
            $window = max(1, (int) ($bucket[2] ?? 900));
            if ($name === '' || $limit < 1) {
                $allowed = false;
                continue;
            }
            $bucketKey = hash('sha256', $name);
            $insert = stmt(
                'INSERT IGNORE INTO auth_attempts (bucket_key, attempts, window_started_at) VALUES (?, 1, NOW())',
                [$bucketKey]
            );
            $inserted = (int) $insert->affected_rows === 1;
            $insert->close();
            if ($inserted) {
                $attempts = 1;
            } else {
                $state = row(
                    'SELECT attempts, (TIMESTAMPDIFF(SECOND, window_started_at, NOW()) >= ?) AS expired
                     FROM auth_attempts
                     WHERE bucket_key = ?
                     FOR UPDATE',
                    [$window, $bucketKey]
                );
                if ($state !== null && (int) $state['expired'] === 1) {
                    exec_sql(
                        'UPDATE auth_attempts SET attempts = 1, window_started_at = NOW() WHERE bucket_key = ?',
                        [$bucketKey]
                    );
                    $attempts = 1;
                } else {
                    exec_sql(
                        'UPDATE auth_attempts SET attempts = attempts + 1 WHERE bucket_key = ?',
                        [$bucketKey]
                    );
                    $attempts = (int) ($state['attempts'] ?? 0) + 1;
                }
            }
            if ($attempts > $limit) {
                $allowed = false;
            }
        }
        $db->commit();
    } catch (Throwable $exception) {
        $db->rollback();
        throw $exception;
    }
    if (random_int(1, 100) === 1) {
        try {
            exec_sql('DELETE FROM auth_attempts WHERE window_started_at < DATE_SUB(NOW(), INTERVAL 1 DAY) LIMIT 1000');
        } catch (Throwable) {
        }
    }
    return $allowed;
}

function auth_throttle_clear(string $bucket): void
{
    if ($bucket !== '') {
        exec_sql('DELETE FROM auth_attempts WHERE bucket_key = ?', [hash('sha256', $bucket)]);
    }
}

function auth_token_ttl(string $purpose): int
{
    return match ($purpose) {
        'verify_email' => 86400,
        'reset_password' => 3600,
        default => throw new InvalidArgumentException('Tujuan token tidak dikenal.'),
    };
}

function auth_token_issue(int $userId, string $purpose, string $email): string
{
    $ttl = auth_token_ttl($purpose);
    $email = normalize_email($email);
    if ($userId < 1 || $email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false || text_len($email) > 150) {
        throw new InvalidArgumentException('Penerima token tidak valid.');
    }
    $rawToken = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $rawToken);
    exec_sql(
        'UPDATE auth_tokens SET used_at = NOW() WHERE user_id = ? AND purpose = ? AND used_at IS NULL',
        [$userId, $purpose]
    );
    exec_sql(
        'INSERT INTO auth_tokens (user_id, purpose, email, token_hash, expires_at)
         VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ' . $ttl . ' SECOND))',
        [$userId, $purpose, $email, $tokenHash]
    );
    if (random_int(1, 100) === 1) {
        try {
            exec_sql('DELETE FROM auth_tokens WHERE expires_at < DATE_SUB(NOW(), INTERVAL 1 DAY) LIMIT 1000');
        } catch (Throwable) {
        }
    }
    return $rawToken;
}

function auth_tokens_invalidate_user(int $userId, ?string $purpose = null): void
{
    if ($purpose === null) {
        exec_sql('UPDATE auth_tokens SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL', [$userId]);
        return;
    }
    exec_sql(
        'UPDATE auth_tokens SET used_at = NOW() WHERE user_id = ? AND purpose = ? AND used_at IS NULL',
        [$userId, $purpose]
    );
}

function auth_token_is_valid(string $rawToken, string $purpose): bool
{
    try {
        auth_token_ttl($purpose);
    } catch (InvalidArgumentException) {
        return false;
    }
    if (preg_match('/\A[a-f0-9]{64}\z/', $rawToken) !== 1) {
        return false;
    }
    $token = row(
        'SELECT p.Email AS current_email, t.email AS token_email
         FROM auth_tokens t
         INNER JOIN pengguna p ON p.ID = t.user_id
         WHERE t.token_hash = ?
           AND t.purpose = ?
           AND t.used_at IS NULL
           AND t.expires_at > NOW()
           AND t.email <> \'\'
         LIMIT 1',
        [hash('sha256', $rawToken), $purpose]
    );
    $currentEmail = normalize_email((string) ($token['current_email'] ?? ''));
    $tokenEmail = normalize_email((string) ($token['token_email'] ?? ''));
    return $currentEmail !== '' && hash_equals($tokenEmail, $currentEmail);
}

function auth_token_consume(string $rawToken, string $purpose, callable $callback): array
{
    if (preg_match('/\A[a-f0-9]{64}\z/', $rawToken) !== 1) {
        return ['ok' => false, 'reason' => 'invalid'];
    }
    $tokenHash = hash('sha256', $rawToken);
    try {
        return run_in_transaction(static function () use ($tokenHash, $purpose, $callback): array {
            $token = row(
                'SELECT ID, user_id, purpose, email, used_at, (used_at IS NULL AND expires_at > NOW()) AS is_live
                 FROM auth_tokens
                 WHERE token_hash = ? AND purpose = ?
                 LIMIT 1
                 FOR UPDATE',
                [$tokenHash, $purpose]
            );
            if ($token === null || (int) $token['is_live'] !== 1) {
                return ['ok' => false, 'reason' => 'invalid'];
            }
            $user = row(
                'SELECT ID, Username, Email, Level, auth_version, email_verified_at
                 FROM pengguna
                 WHERE ID = ?
                 LIMIT 1
                 FOR UPDATE',
                [(int) $token['user_id']]
            );
            $currentEmail = normalize_email((string) ($user['Email'] ?? ''));
            if ($user === null || $currentEmail === '' || !hash_equals(normalize_email((string) $token['email']), $currentEmail)) {
                return ['ok' => false, 'reason' => 'invalid'];
            }
            $callback($user, $token);
            exec_sql('UPDATE auth_tokens SET used_at = NOW() WHERE ID = ? AND used_at IS NULL', [(int) $token['ID']]);
            return ['ok' => true, 'user' => $user];
        });
    } catch (Throwable $exception) {
        error_log('Konsumsi token gagal: ' . $exception->getMessage());
        return ['ok' => false, 'reason' => 'error'];
    }
}

function auth_complete_verification(string $rawToken): array
{
    return auth_token_consume($rawToken, 'verify_email', static function (array $user): void {
        exec_sql(
            'UPDATE pengguna SET email_verified_at = COALESCE(email_verified_at, NOW()) WHERE ID = ?',
            [(int) $user['ID']]
        );
    });
}

function auth_complete_password_reset(string $rawToken, string $newPassword): array
{
    if (text_len($newPassword) < 6 || strlen($newPassword) > 72) {
        return ['ok' => false, 'reason' => 'password'];
    }
    $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
    if (!is_string($passwordHash)) {
        return ['ok' => false, 'reason' => 'error'];
    }
    return auth_token_consume($rawToken, 'reset_password', static function (array $user) use ($passwordHash): void {
        exec_sql(
            'UPDATE pengguna
             SET Password = ?, email_verified_at = COALESCE(email_verified_at, NOW()), auth_version = auth_version + 1
             WHERE ID = ?',
            [$passwordHash, (int) $user['ID']]
        );
        auth_tokens_invalidate_user((int) $user['ID']);
    });
}

function auth_mail_log(string $to, string $subject, string $body): bool
{
    $dir = dirname(__DIR__) . '/storage/mail';
    if (!is_dir($dir) && !@mkdir($dir, 0770, true) && !is_dir($dir)) {
        error_log('Direktori log email tidak dapat dibuat: ' . $subject);
        return false;
    }
    $path = $dir . '/' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.log';
    $record = 'Date: ' . gmdate('c') . "\n"
        . 'To: ' . $to . "\n"
        . 'From: ' . MAIL_FROM . "\n"
        . 'Subject: ' . $subject . "\n\n"
        . $body . "\n";
    $written = @file_put_contents($path, $record, LOCK_EX);
    if ($written === false) {
        error_log('Email gagal ditulis ke log: ' . $subject);
        return false;
    }
    @chmod($path, 0640);
    return true;
}

function auth_smtp_read_response($socket): array
{
    $lines = [];
    while (count($lines) < 100) {
        $line = @fgets($socket, 4096);
        if ($line === false || !str_ends_with($line, "\n")) {
            return [0, 'Respons SMTP tidak lengkap atau timeout.'];
        }
        $line = rtrim($line, "\r\n");
        $lines[] = $line;
        if (strlen($line) < 3 || !ctype_digit(substr($line, 0, 3))) {
            return [0, 'Respons SMTP tidak valid.'];
        }
        if (strlen($line) === 3 || $line[3] !== '-') {
            return [(int) substr($line, 0, 3), implode("\n", $lines)];
        }
    }
    return [0, 'Respons SMTP terlalu panjang.'];
}

function auth_smtp_write_all($socket, string $data): bool
{
    $length = strlen($data);
    $offset = 0;
    while ($offset < $length) {
        $written = @fwrite($socket, substr($data, $offset));
        if ($written === false || $written === 0) {
            return false;
        }
        $offset += $written;
    }
    return true;
}

function auth_smtp_command($socket, string $command, array $expectedCodes, string $label): array
{
    if (!auth_smtp_write_all($socket, $command . "\r\n")) {
        error_log('SMTP: gagal mengirim perintah ' . $label . '.');
        return [false, ''];
    }
    [$code, $text] = auth_smtp_read_response($socket);
    if (!in_array($code, $expectedCodes, true)) {
        error_log('SMTP ' . $label . ' gagal (' . $code . '): ' . substr(str_replace(["\r", "\n"], ' ', $text), 0, 300));
        return [false, $text];
    }
    return [true, $text];
}

function auth_smtp_send(string $to, string $subject, string $body): bool
{
    if (SMTP_HOST === '' || SMTP_PORT < 1 || !in_array(SMTP_SECURE, ['tls', 'ssl', 'none'], true)) {
        error_log('Konfigurasi SMTP belum lengkap atau tidak valid.');
        return false;
    }
    if (filter_var(MAIL_FROM, FILTER_VALIDATE_EMAIL) === false) {
        error_log('Alamat pengirim email tidak valid.');
        return false;
    }
    $host = trim(SMTP_HOST, '[]');
    $isLoopback = in_array(strtolower($host), ['localhost', '127.0.0.1', '::1'], true);
    if (SMTP_USER !== '' && SMTP_PASS === '') {
        error_log('Password SMTP belum diatur.');
        return false;
    }
    if (SMTP_USER !== '' && SMTP_SECURE === 'none' && !$isLoopback) {
        error_log('Kredensial SMTP hanya diizinkan melalui TLS atau loopback.');
        return false;
    }
    $socketHost = str_contains($host, ':') ? '[' . $host . ']' : $host;
    $sslOptions = [
        'verify_peer' => true,
        'verify_peer_name' => true,
        'peer_name' => $host,
        'SNI_enabled' => true,
    ];
    if (SMTP_CAFILE !== '') {
        if (!is_file(SMTP_CAFILE) || !is_readable(SMTP_CAFILE)) {
            error_log('Berkas CA SMTP tidak dapat dibaca.');
            return false;
        }
        $sslOptions['cafile'] = SMTP_CAFILE;
    }
    $context = stream_context_create(['ssl' => $sslOptions]);
    $remote = (SMTP_SECURE === 'ssl' ? 'ssl://' : 'tcp://') . $socketHost . ':' . SMTP_PORT;
    $errno = 0;
    $errstr = '';
    $socket = @stream_socket_client($remote, $errno, $errstr, 10, STREAM_CLIENT_CONNECT, $context);
    if (!is_resource($socket)) {
        error_log('Koneksi SMTP gagal: ' . $errstr . ' (' . $errno . ')');
        return false;
    }
    stream_set_timeout($socket, 10);
    try {
        [$code, $response] = auth_smtp_read_response($socket);
        if ($code !== 220) {
            error_log('Salam awal SMTP gagal (' . $code . '): ' . substr($response, 0, 300));
            return false;
        }
        $appHost = parse_url(APP_URL, PHP_URL_HOST);
        $ehloName = preg_replace('/[^A-Za-z0-9.-]/', '', is_string($appHost) ? $appHost : '');
        $ehloName = is_string($ehloName) && $ehloName !== '' ? $ehloName : 'localhost';
        [$ok, $response] = auth_smtp_command($socket, 'EHLO ' . $ehloName, [250], 'EHLO');
        if (!$ok) {
            return false;
        }
        if (SMTP_SECURE === 'tls') {
            if (preg_match('/(?:^|\n)250[ -][^\n]*\bSTARTTLS\b/i', $response) !== 1) {
                error_log('SMTP: server tidak menawarkan STARTTLS.');
                return false;
            }
            [$ok] = auth_smtp_command($socket, 'STARTTLS', [220], 'STARTTLS');
            if (!$ok) {
                return false;
            }
            $cryptoMethod = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
            if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
                $cryptoMethod |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
            }
            if (@stream_socket_enable_crypto($socket, true, $cryptoMethod) !== true) {
                error_log('SMTP: negosiasi TLS gagal.');
                return false;
            }
            [$ok, $response] = auth_smtp_command($socket, 'EHLO ' . $ehloName, [250], 'EHLO setelah STARTTLS');
            if (!$ok) {
                return false;
            }
        }
        if (SMTP_USER !== '') {
            if (preg_match('/(?:^|\n)250[ -][^\n]*\bAUTH[ =][^\n]*\bLOGIN\b/i', $response) === 1) {
                [$ok] = auth_smtp_command($socket, 'AUTH LOGIN', [334], 'AUTH LOGIN');
                if (!$ok) {
                    return false;
                }
                [$ok] = auth_smtp_command($socket, base64_encode(SMTP_USER), [334], 'AUTH username');
                if (!$ok) {
                    return false;
                }
                [$ok] = auth_smtp_command($socket, base64_encode(SMTP_PASS), [235], 'AUTH password');
                if (!$ok) {
                    return false;
                }
            } elseif (preg_match('/(?:^|\n)250[ -][^\n]*\bAUTH[ =][^\n]*\bPLAIN\b/i', $response) === 1) {
                [$ok] = auth_smtp_command($socket, 'AUTH PLAIN ' . base64_encode("\0" . SMTP_USER . "\0" . SMTP_PASS), [235], 'AUTH PLAIN');
                if (!$ok) {
                    return false;
                }
            } else {
                error_log('SMTP: server tidak menawarkan AUTH LOGIN atau PLAIN.');
                return false;
            }
        }
        [$ok] = auth_smtp_command($socket, 'MAIL FROM:<' . MAIL_FROM . '>', [250], 'MAIL FROM');
        if (!$ok) {
            return false;
        }
        [$ok] = auth_smtp_command($socket, 'RCPT TO:<' . $to . '>', [250, 251], 'RCPT TO');
        if (!$ok) {
            return false;
        }
        [$ok] = auth_smtp_command($socket, 'DATA', [354], 'DATA');
        if (!$ok) {
            return false;
        }
        $domain = preg_replace('/[^A-Za-z0-9.-]/', '', is_string($appHost) ? $appHost : '');
        $domain = is_string($domain) && $domain !== '' ? $domain : 'localhost';
        $headers = [
            'Date: ' . date(DATE_RFC2822),
            'From: ' . MAIL_FROM,
            'To: ' . $to,
            'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
            'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . $domain . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
        ];
        $normalizedBody = str_replace(["\r\n", "\r"], "\n", $body);
        $normalizedBody = str_replace("\n", "\r\n", $normalizedBody);
        $normalizedBody = preg_replace('/^\./m', '..', $normalizedBody) ?? $normalizedBody;
        $normalizedBody = rtrim($normalizedBody, "\r\n") . "\r\n";
        $message = implode("\r\n", $headers) . "\r\n\r\n" . $normalizedBody . ".\r\n";
        if (!auth_smtp_write_all($socket, $message)) {
            error_log('SMTP: gagal mengirim isi email.');
            return false;
        }
        [$code, $response] = auth_smtp_read_response($socket);
        if ($code !== 250) {
            error_log('SMTP DATA ditolak (' . $code . '): ' . substr($response, 0, 300));
            return false;
        }
        @fwrite($socket, "QUIT\r\n");
        return true;
    } finally {
        @fclose($socket);
    }
}

function auth_send_mail(string $to, string $subject, string $body): bool
{
    if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
        return false;
    }
    $subject = trim(str_replace(["\r", "\n"], ' ', $subject));
    if (MAIL_TRANSPORT === 'log') {
        return auth_mail_log($to, $subject, $body);
    }
    if (APP_URL === '') {
        error_log('Pengiriman email memerlukan APP_URL yang valid.');
        return false;
    }
    if (MAIL_TRANSPORT === 'smtp') {
        if (auth_smtp_send($to, $subject, $body)) {
            return true;
        }
        auth_mail_log($to, $subject, $body);
        error_log('Email gagal dikirim via SMTP ke ' . $to);
        return false;
    }
    $headers = 'From: ' . MAIL_FROM . "\r\n"
        . "MIME-Version: 1.0\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: 8bit";
    $sent = function_exists('mail') && @mail($to, $subject, $body, $headers);
    if ($sent) {
        return true;
    }
    auth_mail_log($to, $subject, $body);
    error_log('Email gagal dikirim ke ' . $to);
    return false;
}

function send_verification_email(string $to, string $rawToken): bool
{
    try {
        $siteName = trim((string) site_setting('site_name', 'UKLS'));
        $siteName = $siteName !== '' ? $siteName : 'UKLS';
        $link = absolute_url('auth/verify.php?token=' . rawurlencode($rawToken));
        $body = "Halo,\n\nTerima kasih telah mendaftar di {$siteName}. Verifikasi email Anda dengan membuka tautan berikut:\n\n"
            . "{$link}\n\n"
            . "Tautan berlaku selama 24 jam. Jika Anda tidak merasa membuat akun, abaikan email ini.\n";
        return auth_send_mail($to, 'Verifikasi email - ' . $siteName, $body);
    } catch (Throwable $exception) {
        error_log('Email verifikasi gagal diproses: ' . $exception->getMessage());
        return false;
    }
}

function send_password_reset_email(string $to, string $rawToken): bool
{
    try {
        $siteName = trim((string) site_setting('site_name', 'UKLS'));
        $siteName = $siteName !== '' ? $siteName : 'UKLS';
        $link = absolute_url('auth/reset.php?token=' . rawurlencode($rawToken));
        $body = "Halo,\n\nKami menerima permintaan untuk mengatur ulang kata sandi akun {$siteName} Anda. Buka tautan berikut:\n\n"
            . "{$link}\n\n"
            . "Tautan berlaku selama 1 jam dan hanya dapat digunakan sekali. Jika Anda tidak meminta pengaturan ulang, abaikan email ini.\n";
        return auth_send_mail($to, 'Atur ulang kata sandi - ' . $siteName, $body);
    } catch (Throwable $exception) {
        error_log('Email reset password gagal diproses: ' . $exception->getMessage());
        return false;
    }
}

function audit_admin(?int $adminId, string $action, string $entityType, ?int $entityId, string $summary): void
{
    try {
        $summary = trim((string) preg_replace('/\s+/', ' ', $summary));
        if (text_len($summary) > 500) {
            $summary = function_exists('mb_substr') ? mb_substr($summary, 0, 500, 'UTF-8') : substr($summary, 0, 500);
        }
        exec_sql(
            'INSERT INTO admin_audit_log (admin_id, action, entity_type, entity_id, summary, ip_address)
             VALUES (?, ?, ?, ?, ?, ?)',
            [
                $adminId !== null && $adminId > 0 ? $adminId : null,
                $action,
                $entityType,
                $entityId !== null && $entityId > 0 ? $entityId : null,
                $summary,
                client_ip(),
            ]
        );
    } catch (Throwable $exception) {
        error_log('Audit admin gagal ditulis: ' . $exception->getMessage());
    }
}

function price_input(mixed $raw): float
{
    $value = is_string($raw) || is_numeric($raw) ? trim((string) $raw) : '';
    if ($value === '' || !is_numeric($value)) {
        throw new RuntimeException('Harga harus berupa angka.');
    }
    $price = (float) $value;
    if ($price <= 0) {
        throw new RuntimeException('Harga harus lebih dari 0.');
    }
    if ($price > 99999999.99) {
        throw new RuntimeException('Harga maksimal Rp 99.999.999,99.');
    }
    return round($price, 2);
}

function product_input(array $source): array
{
    $product = [
        'nama' => field('nama', '', $source),
        'penjelasan' => field('penjelasan', '', $source),
        'penjelasan0' => field('penjelasan0', '', $source),
        'display' => field('display', '', $source),
        'penjelasan2' => field('penjelasan2', '', $source),
        'display2' => field('display2', '', $source),
        'penjelasan3' => field('penjelasan3', '', $source),
        'display3' => field('display3', '', $source),
        'penjelasan4' => field('penjelasan4', '', $source),
    ];
    $required = [
        'nama' => ['Nama game', 255],
        'penjelasan' => ['Deskripsi singkat', 550],
        'penjelasan0' => ['Paragraf pembuka', 550],
    ];
    foreach ($required as $key => [$label, $limit]) {
        if ($product[$key] === '') {
            throw new RuntimeException($label . ' wajib diisi.');
        }
        if (text_len($product[$key]) > $limit) {
            throw new RuntimeException($label . ' maksimal ' . $limit . ' karakter.');
        }
    }
    $optional = [
        'display' => ['Label bagian 1', 150],
        'display2' => ['Label bagian 2', 150],
        'display3' => ['Label bagian 3', 150],
        'penjelasan2' => ['Isi bagian 1', 550],
        'penjelasan3' => ['Isi bagian 2', 550],
        'penjelasan4' => ['Isi bagian 3', 550],
    ];
    foreach ($optional as $key => [$label, $limit]) {
        if (text_len($product[$key]) > $limit) {
            throw new RuntimeException($label . ' maksimal ' . $limit . ' karakter.');
        }
    }
    $product['price'] = price_input($source['price'] ?? '');
    return $product;
}

function product_variants(int $productId, bool $activeOnly = false): array
{
    return rows(
        'SELECT id, product_id, name, price, is_active, sort_order
         FROM product_variants
         WHERE product_id = ?' . ($activeOnly ? ' AND is_active = 1' : '') . '
         ORDER BY sort_order ASC, id ASC',
        [$productId]
    );
}

function product_account_fields(int $productId): array
{
    return rows(
        'SELECT id, product_id, field_key, label, placeholder, help_text, is_required, sort_order
         FROM product_account_fields
         WHERE product_id = ?
         ORDER BY sort_order ASC, id ASC',
        [$productId]
    );
}

function product_variant_find(int $productId, int $variantId, bool $activeOnly = true): ?array
{
    if ($productId < 1 || $variantId < 1) {
        return null;
    }
    return row(
        'SELECT id, product_id, name, price, is_active, sort_order
         FROM product_variants
         WHERE product_id = ? AND id = ?' . ($activeOnly ? ' AND is_active = 1' : '') . '
         LIMIT 1',
        [$productId, $variantId]
    );
}

function product_configuration_has_submission(array $source): bool
{
    return ($source['product_config_submitted'] ?? '') === '1';
}

function product_configuration_default_variants(): array
{
    return [[
        'id' => 0,
        'name' => 'Paket Standar',
        'price' => '',
        'is_active' => 1,
        'sort_order' => 0,
    ]];
}

function product_configuration_default_fields(): array
{
    return [[
        'id' => 0,
        'field_key' => 'game_id',
        'label' => 'ID Game',
        'placeholder' => 'Masukkan ID akun game tujuan',
        'help_text' => 'ID akun game tujuan.',
        'is_required' => 1,
        'sort_order' => 0,
    ]];
}

function product_configuration_preview(array $source, ?int $productId = null): array
{
    if (!product_configuration_has_submission($source)) {
        if ($productId !== null && $productId > 0) {
            return [
                'variants' => array_map(static fn (array $row): array => [
                    'id' => (int) $row['id'],
                    'name' => (string) $row['name'],
                    'price' => (string) $row['price'],
                    'is_active' => (int) $row['is_active'] === 1 ? 1 : 0,
                    'sort_order' => (int) $row['sort_order'],
                ], product_variants($productId)),
                'account_fields' => array_map(static fn (array $row): array => [
                    'id' => (int) $row['id'],
                    'field_key' => (string) $row['field_key'],
                    'label' => (string) $row['label'],
                    'placeholder' => (string) $row['placeholder'],
                    'help_text' => (string) $row['help_text'],
                    'is_required' => (int) $row['is_required'] === 1 ? 1 : 0,
                    'sort_order' => (int) $row['sort_order'],
                ], product_account_fields($productId)),
                'submitted' => false,
            ];
        }
        return [
            'variants' => product_configuration_default_variants(),
            'account_fields' => product_configuration_default_fields(),
            'submitted' => false,
        ];
    }

    $variants = [];
    $rawVariants = $source['variants'] ?? [];
    if (is_array($rawVariants)) {
        foreach ($rawVariants as $index => $item) {
            if (!is_array($item)) {
                continue;
            }
            $rawId = trim((string) ($item['id'] ?? ''));
            $variants[] = [
                'id' => ctype_digit($rawId) ? (int) $rawId : 0,
                'name' => is_string($item['name'] ?? null) ? trim($item['name']) : '',
                'price' => is_scalar($item['price'] ?? null) ? trim((string) $item['price']) : '',
                'is_active' => (string) ($item['is_active'] ?? '0') === '1' ? 1 : 0,
                'sort_order' => (int) $index,
            ];
        }
    }
    $fields = [];
    $rawFields = $source['account_fields'] ?? [];
    if (is_array($rawFields)) {
        foreach ($rawFields as $index => $item) {
            if (!is_array($item)) {
                continue;
            }
            $rawId = trim((string) ($item['id'] ?? ''));
            $fields[] = [
                'id' => ctype_digit($rawId) ? (int) $rawId : 0,
                'field_key' => is_string($item['field_key'] ?? null) ? trim($item['field_key']) : '',
                'label' => is_string($item['label'] ?? null) ? trim($item['label']) : '',
                'placeholder' => is_string($item['placeholder'] ?? null) ? trim($item['placeholder']) : '',
                'help_text' => is_string($item['help_text'] ?? null) ? trim($item['help_text']) : '',
                'is_required' => (string) ($item['is_required'] ?? '0') === '1' ? 1 : 0,
                'sort_order' => (int) $index,
            ];
        }
    }
    return ['variants' => $variants, 'account_fields' => $fields, 'submitted' => true];
}

function product_configuration_input(array $source): array
{
    if (!product_configuration_has_submission($source)) {
        return ['variants' => [], 'account_fields' => [], 'submitted' => false];
    }
    $preview = product_configuration_preview($source);
    if (count($preview['variants']) > 50) {
        throw new RuntimeException('Maksimal 50 paket per produk.');
    }
    if (count($preview['account_fields']) > 50) {
        throw new RuntimeException('Maksimal 50 kolom data akun per produk.');
    }

    $variants = [];
    $seenIds = [];
    $activeCount = 0;
    foreach ($preview['variants'] as $index => $item) {
        $name = $item['name'];
        if ($name === '') {
            throw new RuntimeException('Nama paket wajib diisi.');
        }
        if (text_len($name) > 100) {
            throw new RuntimeException('Nama paket maksimal 100 karakter.');
        }
        $id = (int) $item['id'];
        if ($id > 0) {
            if (in_array($id, $seenIds, true)) {
                throw new RuntimeException('Paket duplikat terdeteksi.');
            }
            $seenIds[] = $id;
        }
        $isActive = (int) $item['is_active'] === 1 ? 1 : 0;
        $activeCount += $isActive;
        $variants[] = [
            'id' => $id,
            'name' => $name,
            'price' => price_input($item['price']),
            'is_active' => $isActive,
            'sort_order' => $index,
        ];
    }
    if ($activeCount < 1) {
        throw new RuntimeException('Minimal satu varian harus aktif.');
    }

    $fields = [];
    $seenKeys = [];
    foreach ($preview['account_fields'] as $index => $item) {
        $label = $item['label'];
        if ($label === '') {
            throw new RuntimeException('Label kolom wajib diisi.');
        }
        if (text_len($label) > 100) {
            throw new RuntimeException('Label kolom maksimal 100 karakter.');
        }
        $key = strtolower(trim($item['field_key']));
        if ($key === '') {
            $derived = strtolower($label);
            $derived = trim((string) preg_replace('/[^a-z0-9]+/', '_', $derived), '_');
            if ($derived === '' || !ctype_alpha($derived[0])) {
                $derived = 'field_' . $derived;
            }
            $key = substr($derived, 0, 64);
        }
        if (preg_match('/\A[a-z][a-z0-9_]{0,63}\z/', $key) !== 1) {
            throw new RuntimeException('Kunci kolom harus diawali huruf dan hanya berisi huruf kecil, angka, atau garis bawah (maksimal 64 karakter).');
        }
        if (in_array($key, $seenKeys, true)) {
            throw new RuntimeException('Kunci kolom tidak boleh duplikat.');
        }
        $seenKeys[] = $key;
        $placeholder = $item['placeholder'];
        $helpText = $item['help_text'];
        if (text_len($placeholder) > 150) {
            throw new RuntimeException('Placeholder kolom maksimal 150 karakter.');
        }
        if (text_len($helpText) > 255) {
            throw new RuntimeException('Teks bantuan kolom maksimal 255 karakter.');
        }
        $fields[] = [
            'id' => (int) $item['id'],
            'field_key' => $key,
            'label' => $label,
            'placeholder' => $placeholder,
            'help_text' => $helpText,
            'is_required' => (int) $item['is_required'] === 1 ? 1 : 0,
            'sort_order' => $index,
        ];
    }

    return ['variants' => $variants, 'account_fields' => $fields, 'submitted' => true];
}

function save_product_configuration(int $productId, array $config): void
{
    if ($productId < 1 || empty($config['submitted'])) {
        return;
    }
    run_in_transaction(static function () use ($productId, $config): void {
        if (!row('SELECT ID_PIC FROM images WHERE ID_PIC = ? LIMIT 1 FOR UPDATE', [$productId])) {
            throw new RuntimeException('Produk tidak ditemukan.');
        }
        $existing = rows('SELECT id FROM product_variants WHERE product_id = ? FOR UPDATE', [$productId]);
        $existingIds = array_map('intval', array_column($existing, 'id'));
        $kept = [];
        foreach ($config['variants'] as $variant) {
            $id = (int) $variant['id'];
            if ($id > 0) {
                if (!in_array($id, $existingIds, true)) {
                    throw new RuntimeException('Varian tidak ditemukan pada produk ini.');
                }
                exec_sql(
                    'UPDATE product_variants
                     SET name = ?, price = ?, is_active = ?, sort_order = ?
                     WHERE id = ? AND product_id = ?',
                    [
                        $variant['name'],
                        number_format((float) $variant['price'], 2, '.', ''),
                        (int) $variant['is_active'],
                        (int) $variant['sort_order'],
                        $id,
                        $productId,
                    ]
                );
                $kept[] = $id;
                continue;
            }
            $newId = exec_sql(
                'INSERT INTO product_variants (product_id, name, price, is_active, sort_order)
                 VALUES (?, ?, ?, ?, ?)',
                [
                    $productId,
                    $variant['name'],
                    number_format((float) $variant['price'], 2, '.', ''),
                    (int) $variant['is_active'],
                    (int) $variant['sort_order'],
                ]
            );
            if ($newId < 1) {
                throw new RuntimeException('Paket gagal disimpan.');
            }
        }
        foreach ($existingIds as $existingId) {
            if (!in_array($existingId, $kept, true)) {
                exec_sql('DELETE FROM product_variants WHERE id = ? AND product_id = ?', [$existingId, $productId]);
            }
        }

        exec_sql('DELETE FROM product_account_fields WHERE product_id = ?', [$productId]);
        foreach ($config['account_fields'] as $field) {
            exec_sql(
                'INSERT INTO product_account_fields
                    (product_id, field_key, label, placeholder, help_text, is_required, sort_order)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                [
                    $productId,
                    $field['field_key'],
                    $field['label'],
                    $field['placeholder'],
                    $field['help_text'],
                    (int) $field['is_required'],
                    (int) $field['sort_order'],
                ]
            );
        }

        $minimum = null;
        foreach ($config['variants'] as $variant) {
            if ((int) $variant['is_active'] === 1) {
                $price = (float) $variant['price'];
                $minimum = $minimum === null ? $price : min($minimum, $price);
            }
        }
        if ($minimum !== null) {
            exec_sql(                'UPDATE images SET Price = ? WHERE ID_PIC = ?', [number_format($minimum, 2, '.', ''), $productId]);
        }
    });
    catalog_cache_forget();
}

function product_order_account_data(int $productId, array $values, ?int &$gameId): array
{
    $snapshots = [];
    foreach (product_account_fields($productId) as $definition) {
        $key = (string) $definition['field_key'];
        $label = (string) $definition['label'];
        $raw = $values[$key] ?? '';
        $value = is_scalar($raw) ? trim((string) $raw) : '';
        if ((int) $definition['is_required'] === 1 && $value === '') {
            throw new RuntimeException($label . ' wajib diisi.');
        }
        if (text_len($value) > 150) {
            throw new RuntimeException($label . ' maksimal 150 karakter.');
        }
        if ($key === 'game_id') {
            if ($value === '') {
                throw new RuntimeException($label . ' wajib diisi.');
            }
            if (!ctype_digit($value) || (int) $value < 1 || (int) $value > 2147483647) {
                throw new RuntimeException($label . ' harus berupa angka antara 1 dan 2147483647.');
            }
            $gameId = (int) $value;
        }
        $snapshots[] = ['key' => $key, 'label' => $label, 'value' => $value];
    }
    return $snapshots;
}

function order_account_data(array $order): array
{
    $raw = $order['account_data'] ?? null;
    if (!is_string($raw) || $raw === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return [];
    }
    $result = [];
    foreach ($decoded as $item) {
        if (!is_array($item)) {
            continue;
        }
        $label = trim((string) ($item['label'] ?? ''));
        $value = trim((string) ($item['value'] ?? ''));
        if ($label === '' || $value === '') {
            continue;
        }
        $result[] = ['key' => (string) ($item['key'] ?? ''), 'label' => $label, 'value' => $value];
    }
    return $result;
}

function order_variant_label(array $order): string
{
    $name = trim((string) ($order['variant_name'] ?? ''));
    return $name !== '' ? $name : 'Paket Standar';
}

function voucher_code_input(mixed $raw): string
{
    $code = is_string($raw) ? trim($raw) : '';
    if ($code === '') {
        return '';
    }
    $code = strtoupper($code);
    if (preg_match('/\A[A-Z0-9]{6,32}\z/', $code) !== 1) {
        throw new RuntimeException('Kode voucher harus 6-32 karakter berupa huruf atau angka.');
    }
    return $code;
}

function voucher_amount_input(mixed $raw, string $label, bool $allowZero = false): float
{
    $value = is_string($raw) || is_int($raw) || is_float($raw) ? trim((string) $raw) : '';
    if ($value === '' || !is_numeric($value) || !is_finite((float) $value)) {
        throw new RuntimeException($label . ' harus berupa angka.');
    }
    $amount = round((float) $value, 2);
    if ($allowZero ? $amount < 0 : $amount <= 0) {
        throw new RuntimeException($allowZero ? $label . ' tidak boleh negatif.' : $label . ' harus lebih dari 0.');
    }
    if ($amount > 99999999.99) {
        throw new RuntimeException($label . ' maksimal Rp 99.999.999,99.');
    }
    return $amount;
}

function voucher_datetime_input(mixed $raw, string $label): ?string
{
    $value = is_string($raw) ? trim($raw) : '';
    if ($value === '') {
        return null;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value);
    $errors = DateTimeImmutable::getLastErrors();
    if (!$date || ($errors && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
        || $date->format('Y-m-d\TH:i') !== $value || (int) $date->format('Y') < 1000) {
        throw new RuntimeException($label . ' tidak valid.');
    }
    return $date->format('Y-m-d H:i:s');
}

function voucher_input(array $source, int $usedCount = 0): array
{
    $code = voucher_code_input(field('code', '', $source));
    if ($code === '') {
        throw new RuntimeException('Kode voucher wajib diisi.');
    }
    $discountType = field('discount_type', '', $source);
    if (!in_array($discountType, ['fixed', 'percent'], true)) {
        throw new RuntimeException('Jenis diskon tidak valid.');
    }
    $discountValue = voucher_amount_input(field('discount_value', '', $source), 'Nilai diskon');
    if ($discountType === 'percent' && $discountValue > 100) {
        throw new RuntimeException('Diskon persen maksimal 100.');
    }
    $maxDiscount = null;
    if ($discountType === 'percent' && field('max_discount', '', $source) !== '') {
        $maxDiscount = voucher_amount_input(field('max_discount', '', $source), 'Maksimal diskon');
    }
    $minOrderRaw = field('min_order', '', $source);
    $minOrder = $minOrderRaw === '' ? 0.0 : voucher_amount_input($minOrderRaw, 'Minimal belanja', true);
    $quota = null;
    $quotaRaw = field('quota', '', $source);
    if ($quotaRaw !== '') {
        if (!ctype_digit($quotaRaw) || (int) $quotaRaw < 1 || (float) $quotaRaw > 4294967295) {
            throw new RuntimeException('Kuota harus berupa bilangan bulat antara 1 dan 4294967295.');
        }
        $quota = (int) $quotaRaw;
        if ($quota < $usedCount) {
            throw new RuntimeException('Kuota tidak boleh kurang dari jumlah pemakaian saat ini (' . $usedCount . ').');
        }
    }
    $startsAt = voucher_datetime_input(field('starts_at', '', $source), 'Waktu mulai');
    $expiresAt = voucher_datetime_input(field('expires_at', '', $source), 'Waktu berakhir');
    if ($startsAt !== null && $expiresAt !== null && $expiresAt <= $startsAt) {
        throw new RuntimeException('Waktu berakhir harus setelah waktu mulai.');
    }
    return [
        'code' => $code,
        'discount_type' => $discountType,
        'discount_value' => $discountValue,
        'max_discount' => $maxDiscount,
        'min_order' => $minOrder,
        'quota' => $quota,
        'starts_at' => $startsAt,
        'expires_at' => $expiresAt,
        'is_active' => field('is_active', '', $source) === '1' ? 1 : 0,
    ];
}

function voucher_discount_for(array $voucher, float $subtotal): float
{
    $subtotal = max(0.0, round($subtotal, 2));
    $value = (float) ($voucher['discount_value'] ?? 0);
    if (($voucher['discount_type'] ?? '') === 'percent') {
        $discount = round($subtotal * $value / 100, 2);
        if (isset($voucher['max_discount']) && $voucher['max_discount'] !== null && $voucher['max_discount'] !== '') {
            $discount = min($discount, (float) $voucher['max_discount']);
        }
    } else {
        $discount = $value;
    }
    return max(0.0, min(round($discount, 2), max(0.0, round($subtotal - 1.00, 2))));
}

function resolve_voucher(string $code, float $subtotal, bool $lock = false): array
{
    $code = voucher_code_input($code);
    $sql = 'SELECT id, code, discount_type, discount_value, max_discount, min_order, quota, used_count, is_active,
                   (starts_at IS NOT NULL AND NOW() < starts_at) AS not_started,
                   (expires_at IS NOT NULL AND NOW() > expires_at) AS expired
            FROM vouchers WHERE code = ? LIMIT 1' . ($lock ? ' FOR UPDATE' : '');
    $voucher = row($sql, [$code]);
    if (!$voucher) {
        throw new RuntimeException('Kode voucher tidak ditemukan.');
    }
    if ((int) $voucher['is_active'] !== 1) {
        throw new RuntimeException('Voucher tidak aktif.');
    }
    if ((int) ($voucher['not_started'] ?? 0) === 1) {
        throw new RuntimeException('Voucher belum berlaku.');
    }
    if ((int) ($voucher['expired'] ?? 0) === 1) {
        throw new RuntimeException('Voucher sudah kedaluwarsa.');
    }
    if ($voucher['quota'] !== null && (int) $voucher['used_count'] >= (int) $voucher['quota']) {
        throw new RuntimeException('Kuota voucher sudah habis.');
    }
    if (round($subtotal, 2) < (float) $voucher['min_order']) {
        throw new RuntimeException('Minimal belanja untuk voucher ini adalah ' . rupiah($voucher['min_order']) . '.');
    }
    $discount = voucher_discount_for($voucher, $subtotal);
    if ($discount <= 0) {
        throw new RuntimeException('Voucher tidak memberikan potongan untuk pesanan ini.');
    }
    return ['id' => (int) $voucher['id'], 'code' => (string) $voucher['code'], 'discount' => $discount];
}

function order_subtotal(array $order): float
{
    $stored = isset($order['subtotal']) ? (float) $order['subtotal'] : 0.0;
    return $stored > 0 ? round($stored, 2) : round((float) ($order['Price'] ?? 0), 2);
}

function order_discount_amount(array $order): float
{
    return round(max(0.0, (float) ($order['discount_amount'] ?? 0.0)), 2);
}

function order_history(int $orderId): array
{
    if ($orderId < 1) {
        return [];
    }
    return rows(
        'SELECT h.ID_HISTORY, h.ID_TOPUP, h.from_status, h.to_status, h.actor_type, h.changed_by,
                h.note, h.created_at, u.username
         FROM topup_status_history h
         LEFT JOIN pengguna u ON u.ID = h.changed_by
         WHERE h.ID_TOPUP = ?
         ORDER BY h.ID_HISTORY ASC',
        [$orderId]
    );
}

function order_histories(array $orderIds): array
{
    $ids = [];
    foreach ($orderIds as $id) {
        $id = (int) $id;
        if ($id > 0) {
            $ids[$id] = $id;
        }
    }
    if ($ids === []) {
        return [];
    }
    $ids = array_values($ids);
    $placeholders = implode(', ', array_fill(0, count($ids), '?'));
    $records = rows(
        'SELECT h.ID_HISTORY, h.ID_TOPUP, h.from_status, h.to_status, h.actor_type, h.changed_by,
                h.note, h.created_at, u.username
         FROM topup_status_history h
         LEFT JOIN pengguna u ON u.ID = h.changed_by
         WHERE h.ID_TOPUP IN (' . $placeholders . ')
         ORDER BY h.ID_TOPUP ASC, h.ID_HISTORY ASC',
        $ids
    );
    $grouped = [];
    foreach ($records as $record) {
        $grouped[(int) $record['ID_TOPUP']][] = $record;
    }
    return $grouped;
}

function order_actor_label(?string $actorType): string
{
    return match ($actorType) {
        'customer' => 'Pengguna',
        'guest' => 'Tamu',
        'admin' => 'Admin',
        'system' => 'Sistem',
        default => 'Sistem',
    };
}

function render_order_timeline(array $events, string $heading = 'Riwayat status'): void
{
    echo '<section class="order-timeline" aria-label="' . e($heading !== '' ? $heading : 'Riwayat status') . '">';
    if ($heading !== '') {
        echo '<h2 class="order-timeline__title">' . e($heading) . '</h2>';
    }
    if ($events === []) {
        echo '<p class="order-timeline__empty">Belum ada riwayat status.</p></section>';
        return;
    }
    echo '<ol class="order-timeline__list">';
    foreach ($events as $event) {
        $fromRaw = trim((string) ($event['from_status'] ?? ''));
        $fromKey = $fromRaw !== '' ? order_status_key($fromRaw) : '';
        $toKey = order_status_key((string) ($event['to_status'] ?? ''));
        $actor = order_actor_label((string) ($event['actor_type'] ?? ''));
        $username = trim((string) ($event['username'] ?? ''));
        $note = trim((string) ($event['note'] ?? ''));
        $createdAt = !empty($event['created_at']) ? tgl((string) $event['created_at']) : '-';
        echo '<li class="timeline-item">';
        echo '<div class="timeline-item__flow">';
        if ($fromKey === '') {
            echo '<span class="badge badge--muted">Pesanan dibuat</span>';
        } else {
            echo '<span class="badge badge--' . e($fromKey) . '">' . e(order_status_label($fromKey)) . '</span>';
        }
        echo '<span class="timeline-arrow" aria-hidden="true">&rarr;</span>';
        echo '<span class="badge badge--' . e($toKey) . '">' . e(order_status_label($toKey)) . '</span>';
        echo '</div>';
        echo '<div class="timeline-item__meta">';
        echo '<span>' . e($createdAt) . '</span>';
        echo '<span>' . e($actor) . ($username !== '' ? ' &middot; ' . e($username) : '') . '</span>';
        echo '</div>';
        if ($note !== '') {
            echo '<p class="timeline-item__note">' . e($note) . '</p>';
        }
        echo '</li>';
    }
    echo '</ol></section>';
}

function rating_stats(int $picId, ?int $userId = null): array
{
    $summary = row('SELECT COUNT(*) AS total, AVG(rating) AS avg_rating FROM ratings WHERE ID_PIC = ?', [$picId]);
    $count = (int) ($summary['total'] ?? 0);
    $average = $count > 0 ? (float) $summary['avg_rating'] : null;
    $mine = null;
    if ($userId !== null) {
        $mineRow = row('SELECT rating FROM ratings WHERE ID_PIC = ? AND ID = ? LIMIT 1', [$picId, $userId]);
        if ($mineRow) {
            $mine = (int) $mineRow['rating'];
        }
    }
    return ['avg' => $average, 'count' => $count, 'mine' => $mine];
}

function save_rating(int $picId, int $userId, int $rating): void
{
    if ($rating < 1 || $rating > 5) {
        throw new RuntimeException('Penilaian harus antara 1 dan 5.');
    }
    exec_sql(
        'INSERT INTO ratings (ID_PIC, ID, rating) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE rating = VALUES(rating)',
        [$picId, $userId, $rating]
    );
    catalog_cache_forget();
}

function order_statuses(): array
{
    return [
        'pending' => 'Menunggu pembayaran',
        'menunggu_verifikasi' => 'Menunggu verifikasi',
        'diproses' => 'Diproses',
        'selesai' => 'Selesai',
        'gagal' => 'Gagal diproses',
        'dibatalkan' => 'Dibatalkan',
        'kedaluwarsa' => 'Kedaluwarsa',
    ];
}

function order_status_key(?string $status): string
{
    $key = $status ?? '';
    return array_key_exists($key, order_statuses()) ? $key : 'pending';
}

function order_status_label(?string $status): string
{
    $statuses = order_statuses();
    return $statuses[order_status_key($status)];
}

function order_transition_targets(string $actorType, string $fromStatus): array
{
    $transitions = match ($actorType) {
        'customer', 'guest' => [
            'pending' => ['menunggu_verifikasi'],
        ],
        'admin' => [
            'pending' => ['diproses', 'dibatalkan'],
            'menunggu_verifikasi' => ['diproses', 'pending'],
            'diproses' => ['selesai', 'gagal'],
        ],
        'system' => [
            'pending' => ['kedaluwarsa'],
        ],
        default => [],
    };
    return $transitions[$fromStatus] ?? [];
}

function order_admin_actions(string $fromStatus): array
{
    return match ($fromStatus) {
        'pending' => [
            'diproses' => 'Pembayaran diterima',
            'dibatalkan' => 'Batalkan',
        ],
        'menunggu_verifikasi' => [
            'diproses' => 'Setujui bukti',
            'pending' => 'Tolak bukti',
        ],
        'diproses' => [
            'selesai' => 'Selesaikan',
            'gagal' => 'Gagal diproses',
        ],
        default => [],
    };
}

function order_invoice_code(): string
{
    return 'INV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
}

function order_is_expired(array $order): bool
{
    return array_key_exists('is_expired', $order)
        ? (int) $order['is_expired'] === 1
        : (!empty($order['expires_at']) && strtotime((string) $order['expires_at']) <= time());
}

function order_apply_transition(int $orderId, string $fromStatus, string $toStatus, string $actorType, ?int $changedBy, ?string $note, array $metadata = []): bool
{
    $changedBy = in_array($actorType, ['system', 'guest'], true) ? null : ($changedBy !== null && $changedBy > 0 ? $changedBy : null);
    $sets = ['status = ?', 'payment_note = ?'];
    $params = [$toStatus, $note];
    $allowed = [
        'payment_proof_path' => 'payment_proof_path = ?',
        'payment_proof_mime' => 'payment_proof_mime = ?',
        'payment_proof_at' => 'payment_proof_at = NOW()',
    ];
    foreach ($allowed as $key => $assignment) {
        if (!array_key_exists($key, $metadata)) {
            continue;
        }
        $sets[] = $assignment;
        if ($key !== 'payment_proof_at') {
            $params[] = $metadata[$key];
        }
    }
    if ($toStatus === 'diproses') {
        $sets[] = 'verified_at = NOW()';
    } elseif ($toStatus === 'selesai') {
        $sets[] = 'completed_at = NOW()';
    }
    $params[] = $orderId;
    $params[] = $fromStatus;
    $updated = exec_sql(
        'UPDATE topup SET ' . implode(', ', $sets) . ' WHERE ID_TOPUP = ? AND status = ?',
        $params
    );
    if ($updated !== 1) {
        return false;
    }
    exec_sql(
        'INSERT INTO topup_status_history (ID_TOPUP, from_status, to_status, actor_type, changed_by, note, created_at)
         VALUES (?, ?, ?, ?, ?, ?, NOW())',
        [$orderId, $fromStatus, $toStatus, $actorType, $changedBy, $note]
    );
    return true;
}

function expire_locked_order(array $order): bool
{
    return order_apply_transition((int) $order['ID_TOPUP'], 'pending', 'kedaluwarsa', 'system', null, null);
}

function expire_stale_orders(): int
{
    return run_in_transaction(static function (): int {
        $stale = rows(
            "SELECT ID_TOPUP FROM topup
             WHERE status = 'pending' AND expires_at IS NOT NULL AND expires_at <= NOW()
             FOR UPDATE"
        );
        $count = 0;
        foreach ($stale as $order) {
            if (order_apply_transition((int) $order['ID_TOPUP'], 'pending', 'kedaluwarsa', 'system', null, null)) {
                $count++;
            }
        }
        return $count;
    });
}

function order_transition_note(string $fromStatus, string $toStatus, ?string $note): array
{
    $note = $note === null ? '' : trim($note);
    $required = ($fromStatus === 'menunggu_verifikasi' && $toStatus === 'pending')
        || ($fromStatus === 'diproses' && $toStatus === 'gagal');
    if ($required && $note === '') {
        return [null, 'note_required'];
    }
    if (text_len($note) > 255) {
        return [null, 'note_too_long'];
    }
    return [$note === '' ? null : $note, null];
}

function transition_order_status(int $orderId, string $toStatus, string $actorType, ?int $changedBy = null, ?string $note = null): array
{
    if (!in_array($actorType, ['system', 'customer', 'guest', 'admin'], true)) {
        return ['ok' => false, 'reason' => 'invalid_actor'];
    }
    return run_in_transaction(static function () use ($orderId, $toStatus, $actorType, $changedBy, $note): array {
        $order = row(
            'SELECT *, (expires_at IS NOT NULL AND expires_at <= NOW()) AS is_expired
             FROM topup WHERE ID_TOPUP = ? LIMIT 1 FOR UPDATE',
            [$orderId]
        );
        if (!$order) {
            return ['ok' => false, 'reason' => 'not_found'];
        }
        $fromStatus = order_status_key($order['status'] ?? null);
        if ($fromStatus === 'pending' && order_is_expired($order)) {
            expire_locked_order($order);
            if ($actorType === 'system' && $toStatus === 'kedaluwarsa') {
                return ['ok' => true, 'reason' => null, 'status' => 'kedaluwarsa'];
            }
            return ['ok' => false, 'reason' => 'expired', 'status' => 'kedaluwarsa'];
        }
        if (!in_array($toStatus, order_transition_targets($actorType, $fromStatus), true)) {
            return ['ok' => false, 'reason' => 'invalid_transition'];
        }
        [$cleanNote, $noteError] = order_transition_note($fromStatus, $toStatus, $note);
        if ($noteError !== null) {
            return ['ok' => false, 'reason' => $noteError];
        }
        if (!order_apply_transition($orderId, $fromStatus, $toStatus, $actorType, $changedBy, $cleanNote)) {
            return ['ok' => false, 'reason' => 'invalid_transition'];
        }
        return ['ok' => true, 'reason' => null, 'status' => $toStatus];
    });
}

function order_sla_overdue(array $order, ?int $now = null): bool
{
    if ($now === null) {
        $dbNow = row('SELECT NOW() AS now_time');
        $now = strtotime((string) ($dbNow['now_time'] ?? ''));
        if ($now === false) {
            return false;
        }
    }
    [$column, $seconds] = match (order_status_key($order['status'] ?? null)) {
        'menunggu_verifikasi' => ['payment_proof_at', 3600],
        'diproses' => ['verified_at', 86400],
        default => [null, 0],
    };
    if ($column === null || empty($order[$column])) {
        return false;
    }
    $timestamp = strtotime((string) $order[$column]);
    return $timestamp !== false && $timestamp <= $now - $seconds;
}

function order_notification_email(array $order): string
{
    $raw = ($order['ID'] ?? null) !== null ? ($order['account_email'] ?? '') : ($order['Email'] ?? '');
    $email = normalize_email((string) $raw);
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false ? $email : '';
}

function send_order_status_email(int $orderId): bool
{
    try {
        $order = row(
            'SELECT t.*, p.Email AS account_email
             FROM topup t
             LEFT JOIN pengguna p ON p.ID = t.ID
             WHERE t.ID_TOPUP = ? LIMIT 1',
            [$orderId]
        );
        if (!$order || ($to = order_notification_email($order)) === '') {
            return false;
        }
        $siteName = trim((string) site_setting('site_name', 'UKLS'));
        $siteName = $siteName !== '' ? $siteName : 'UKLS';
        $statusLabel = order_status_label($order['status'] ?? null);
        $orderNumber = (int) $order['ID_TOPUP'];
        $isAccount = ($order['ID'] ?? null) !== null;
        $product = trim((string) ($order['Nama'] ?? ''));
        $variant = order_variant_label($order);
        $invoice = trim((string) ($order['invoice_code'] ?? ''));
        $note = trim((string) ($order['payment_note'] ?? ''));
        $link = absolute_url($isAccount ? 'user/orders/index.php' : 'user/checkout/lookup.php');
        $body = "Halo,\n\nStatus pesanan Anda di {$siteName} telah diperbarui.\n\n"
            . "Nomor pesanan: #{$orderNumber}\n"
            . 'Invoice: ' . ($invoice !== '' ? $invoice : '-') . "\n"
            . 'Produk: ' . ($product !== '' ? $product : '-') . ' - ' . $variant . "\n"
            . "Status: {$statusLabel}\n";
        if ($note !== '') {
            $body .= "Catatan: {$note}\n";
        }
        $body .= "\n{$link}\n\n";
        $body .= $isAccount
            ? "Buka halaman pesanan setelah masuk ke akun Anda untuk melihat detail terbaru.\n\n"
            : "Buka halaman cek pesanan, lalu masukkan nomor pesanan dan email yang Anda gunakan saat memesan.\n\n";
        $body .= "Jika Anda tidak merasa melakukan pemesanan, abaikan email ini.\n";
        return auth_send_mail($to, 'Status pesanan #' . $orderNumber . ' - ' . $siteName, $body);
    } catch (Throwable $exception) {
        error_log('Email status pesanan gagal diproses: ' . $exception->getMessage());
        return false;
    }
}

function payment_proof_dir(): string
{
    return dirname(__DIR__) . '/storage/payment-proofs';
}

function payment_proof_path(?string $filename): ?string
{
    if ($filename === null || preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/D', $filename) !== 1) {
        return null;
    }
    $dir = realpath(payment_proof_dir());
    if ($dir === false) {
        return null;
    }
    $path = $dir . DIRECTORY_SEPARATOR . $filename;
    if (is_link($path) || !is_file($path)) {
        return null;
    }
    $real = realpath($path);
    if ($real === false || strcasecmp(dirname($real), $dir) !== 0) {
        return null;
    }
    return $real;
}

function payment_proof_url(?array $order): string
{
    $orderId = (int) ($order['ID_TOPUP'] ?? 0);
    if ($orderId < 1 || payment_proof_path(isset($order['payment_proof_path']) ? (string) $order['payment_proof_path'] : null) === null) {
        return '';
    }
    return url('user/checkout/proof.php?id=' . $orderId);
}

function save_payment_proof(array $file): string
{
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE
            ? 'Ukuran bukti pembayaran terlalu besar.'
            : 'Pilih file bukti pembayaran.');
    }
    $tmp = $file['tmp_name'] ?? null;
    if (!is_string($tmp) || $tmp === '' || !is_uploaded_file($tmp)) {
        throw new RuntimeException('File bukti pembayaran tidak valid.');
    }
    $size = filesize($tmp);
    if ($size === false || $size < 1 || $size > 5 * 1024 * 1024) {
        throw new RuntimeException('Ukuran bukti pembayaran maksimal 5 MB.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!is_string($mime) || !isset($extensions[$mime])) {
        throw new RuntimeException('Format bukti harus JPG, PNG, atau WebP.');
    }
    $image = getimagesize($tmp);
    if ($image === false || ($image['mime'] ?? '') !== $mime) {
        throw new RuntimeException('File bukti bukan gambar yang valid.');
    }
    $dir = payment_proof_dir();
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        throw new RuntimeException('Penyimpanan bukti pembayaran belum siap.');
    }
    do {
        $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
        $target = $dir . DIRECTORY_SEPARATOR . $filename;
    } while (file_exists($target) || is_link($target));
    if (!move_uploaded_file($tmp, $target)) {
        throw new RuntimeException('Bukti pembayaran gagal disimpan.');
    }
    @chmod($target, 0640);
    return $filename;
}

function delete_payment_proof(?string $filename): void
{
    $path = payment_proof_path($filename);
    if ($path !== null) {
        @unlink($path);
    }
}

function attach_payment_proof(int $orderId, string $filename, string $actorType, ?int $changedBy = null): array
{
    if (!in_array($actorType, ['customer', 'guest'], true)) {
        return ['ok' => false, 'reason' => 'forbidden'];
    }
    $path = payment_proof_path($filename);
    if ($path === null) {
        return ['ok' => false, 'reason' => 'invalid_file'];
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        return ['ok' => false, 'reason' => 'invalid_file'];
    }
    $result = run_in_transaction(static function () use ($orderId, $filename, $mime, $actorType, $changedBy): array {
        $order = row(
            'SELECT *, (expires_at IS NOT NULL AND expires_at <= NOW()) AS is_expired
             FROM topup WHERE ID_TOPUP = ? LIMIT 1 FOR UPDATE',
            [$orderId]
        );
        if (!$order) {
            return ['ok' => false, 'reason' => 'not_found'];
        }
        $ownsOrder = $actorType === 'customer'
            ? ($order['ID'] !== null && $changedBy !== null && (int) $order['ID'] === (int) $changedBy)
            : $order['ID'] === null;
        if (!$ownsOrder) {
            return ['ok' => false, 'reason' => 'forbidden'];
        }
        $fromStatus = order_status_key($order['status'] ?? null);
        if ($fromStatus === 'pending' && order_is_expired($order)) {
            expire_locked_order($order);
            return ['ok' => false, 'reason' => 'expired'];
        }
        if (!in_array('menunggu_verifikasi', order_transition_targets($actorType, $fromStatus), true)) {
            return ['ok' => false, 'reason' => 'invalid_status'];
        }
        $updated = order_apply_transition($orderId, $fromStatus, 'menunggu_verifikasi', $actorType, $changedBy, null, [
            'payment_proof_path' => $filename,
            'payment_proof_mime' => $mime,
            'payment_proof_at' => true,
        ]);
        if (!$updated) {
            return ['ok' => false, 'reason' => 'invalid_status'];
        }
        return ['ok' => true, 'old_path' => isset($order['payment_proof_path']) ? (string) $order['payment_proof_path'] : null];
    });
    if ($result['ok'] ?? false) {
        if (!empty($result['old_path']) && $result['old_path'] !== $filename) {
            delete_payment_proof($result['old_path']);
        }
    }
    return $result;
}

function find_order_for_viewer(int $orderId, ?array $user = null, ?array $session = null, bool $allowGuestWithUser = false): ?array
{
    if ($orderId < 1 || $orderId > 2147483647) {
        return null;
    }
    $session ??= $_SESSION ?? [];
    $isAdmin = $user !== null && ($user['level'] ?? '') === 'admin';
    if ($isAdmin) {
        return row(
            'SELECT t.*, p.Username FROM topup t LEFT JOIN pengguna p ON p.ID = t.ID WHERE t.ID_TOPUP = ? LIMIT 1',
            [$orderId]
        );
    }
    if ($user !== null) {
        $order = row(
            'SELECT t.*, p.Username FROM topup t LEFT JOIN pengguna p ON p.ID = t.ID
             WHERE t.ID_TOPUP = ? AND t.ID = ? LIMIT 1',
            [$orderId, (int) ($user['id'] ?? 0)]
        );
        if ($order || !$allowGuestWithUser) {
            return $order;
        }
    }
    if (!empty($session['last_order_guest']) && (int) ($session['last_order'] ?? 0) === $orderId) {
        return row(
            'SELECT t.*, p.Username FROM topup t LEFT JOIN pengguna p ON p.ID = t.ID
             WHERE t.ID_TOPUP = ? AND t.ID IS NULL LIMIT 1',
            [$orderId]
        );
    }
    return null;
}

function delete_order_with_proof(int $orderId, array $user): bool
{
    $isAdmin = ($user['level'] ?? '') === 'admin';
    $path = run_in_transaction(static function () use ($orderId, $user, $isAdmin): ?string {
        $order = row(
            'SELECT ID, payment_proof_path FROM topup WHERE ID_TOPUP = ? LIMIT 1 FOR UPDATE',
            [$orderId]
        );
        if (!$order || (!$isAdmin && (int) $order['ID'] !== (int) ($user['id'] ?? 0))) {
            return null;
        }
        exec_sql('DELETE FROM topup WHERE ID_TOPUP = ?', [$orderId]);
        return isset($order['payment_proof_path']) ? (string) $order['payment_proof_path'] : '';
    });
    if ($path === null) {
        return false;
    }
    delete_payment_proof($path);
    return true;
}

function payment_method_base(): array
{
    return [
        'qris' => 'QRIS',
        'dana' => 'DANA',
        'ovo' => 'OVO',
        'gopay' => 'GoPay',
        'shopeepay' => 'ShopeePay',
        'va' => 'Virtual Account Bank',
        'alfamart' => 'Alfamart / Indomaret',
        'pulsa' => 'Pulsa / Telkomsel',
    ];
}

function payment_default_instructions(): array
{
    return [
        'qris' => [
            'Scan kode QRIS di atas menggunakan aplikasi e-wallet atau mobile banking.',
            'Pastikan nominal yang dibayar sama dengan total pesanan.',
            'Simpan bukti pembayaran sampai pesanan diproses.',
        ],
        'dana' => [
            'Buat pesanan terlebih dahulu untuk mendapatkan nomor pesanan.',
            'Kirim nominal sesuai total pesanan ke nomor DANA yang dikirim admin.',
            'Cantumkan nomor pesanan pada berita transfer.',
            'Simpan bukti transfer sampai pesanan diproses.',
        ],
        'ovo' => [
            'Buat pesanan terlebih dahulu untuk mendapatkan nomor pesanan.',
            'Kirim nominal sesuai total pesanan ke nomor OVO yang dikirim admin.',
            'Cantumkan nomor pesanan pada berita transfer.',
            'Simpan bukti transfer sampai pesanan diproses.',
        ],
        'gopay' => [
            'Buat pesanan terlebih dahulu untuk mendapatkan nomor pesanan.',
            'Kirim nominal sesuai total pesanan ke nomor GoPay yang dikirim admin.',
            'Cantumkan nomor pesanan pada berita transfer.',
            'Simpan bukti transfer sampai pesanan diproses.',
        ],
        'shopeepay' => [
            'Buat pesanan terlebih dahulu untuk mendapatkan nomor pesanan.',
            'Kirim nominal sesuai total pesanan ke nomor ShopeePay yang dikirim admin.',
            'Cantumkan nomor pesanan pada berita transfer.',
            'Simpan bukti transfer sampai pesanan diproses.',
        ],
        'va' => [
            'Buat pesanan terlebih dahulu untuk mendapatkan nomor pesanan.',
            'Gunakan nomor Virtual Account yang dikirim admin.',
            'Bayar lewat mobile banking atau ATM dengan nominal sesuai total pesanan.',
            'Simpan bukti pembayaran sampai pesanan diproses.',
        ],
        'alfamart' => [
            'Buat pesanan terlebih dahulu untuk mendapatkan nomor pesanan.',
            'Tunjukkan kode pembayaran yang dikirim admin ke kasir Alfamart atau Indomaret.',
            'Bayar tunai sesuai total pesanan.',
            'Simpan struk sampai pesanan diproses.',
        ],
        'pulsa' => [
            'Buat pesanan terlebih dahulu untuk mendapatkan nomor pesanan.',
            'Pastikan pulsa Telkomsel mencukupi total pesanan.',
            'Konfirmasi pembayaran pulsa ke admin dengan menyebut nomor pesanan.',
            'Simpan bukti transaksi sampai pesanan diproses.',
        ],
    ];
}

function site_settings_fields(): array
{
    return [
        'site_name' => ['label' => 'Nama situs', 'max' => 60, 'required' => true, 'type' => 'text', 'hint' => 'Dipakai di judul halaman, navigasi, dan footer.'],
        'site_tagline' => ['label' => 'Tagline', 'max' => 80, 'required' => true, 'type' => 'text', 'hint' => 'Teks kecil di bawah nama situs.'],
        'site_description' => ['label' => 'Deskripsi meta', 'max' => 200, 'required' => true, 'type' => 'textarea', 'hint' => 'Dipakai mesin pencari untuk menjelaskan situs.'],
        'footer_text' => ['label' => 'Teks footer', 'max' => 160, 'required' => true, 'type' => 'text', 'hint' => 'Kalimat singkat di samping logo footer.'],
        'contact_email' => ['label' => 'Email kontak', 'max' => 150, 'required' => false, 'type' => 'email', 'hint' => 'Opsional. Tampil di footer jika diisi.'],
        'contact_whatsapp' => ['label' => 'WhatsApp', 'max' => 40, 'required' => false, 'type' => 'text', 'hint' => 'Opsional. Nomor atau tautan WhatsApp untuk footer.'],
        'catalog_eyebrow' => ['label' => 'Eyebrow katalog', 'max' => 60, 'required' => true, 'type' => 'text', 'hint' => 'Label kecil di atas judul halaman katalog.'],
        'catalog_heading' => ['label' => 'Judul katalog', 'max' => 120, 'required' => true, 'type' => 'text', 'hint' => 'Judul utama halaman katalog.'],
        'catalog_intro' => ['label' => 'Intro katalog', 'max' => 300, 'required' => true, 'type' => 'textarea', 'hint' => 'Paragraf pembuka di bawah judul katalog.'],
        'checkout_note' => ['label' => 'Catatan checkout', 'max' => 250, 'required' => true, 'type' => 'textarea', 'hint' => 'Catatan di ringkasan produk pada halaman checkout.'],
    ];
}

function site_settings_defaults(): array
{
    static $defaults = null;
    if ($defaults !== null) {
        return $defaults;
    }
    $defaults = [
        'site_name' => 'UKLS',
        'site_tagline' => 'Game top up',
        'site_description' => 'UKLS — katalog, top up, dan pesanan game dalam satu tempat.',
        'footer_text' => 'Katalog, top up, pesanan. Selesai.',
        'contact_email' => '',
        'contact_whatsapp' => '',
        'catalog_eyebrow' => 'Katalog game',
        'catalog_heading' => 'Pilih game, lalu top up.',
        'catalog_intro' => 'Daftar game yang tersedia di UKLS. Buka detail untuk membaca deskripsi, atau langsung isi pesanan.',
        'checkout_note' => 'Total akhir = harga × jumlah. Pesanan akan tercatat di daftar pesanan akunmu.',
    ];
    $instructions = payment_default_instructions();
    foreach (payment_method_base() as $key => $label) {
        $defaults['payment_' . $key . '_label'] = $label;
        $defaults['payment_' . $key . '_active'] = '1';
        $defaults['payment_' . $key . '_destination'] = '';
        $defaults['payment_' . $key . '_steps'] = implode("\n", $instructions[$key] ?? []);
    }
    $defaults['payment_qris_image'] = '';
    return $defaults;
}

function site_settings(bool $refresh = false): array
{
    static $settings = null;
    if ($settings !== null && !$refresh) {
        return $settings;
    }
    $settings = site_settings_defaults();
    try {
        foreach (rows('SELECT setting_key, setting_value FROM site_settings') as $item) {
            $key = (string) ($item['setting_key'] ?? '');
            if (array_key_exists($key, $settings)) {
                $settings[$key] = (string) ($item['setting_value'] ?? '');
            }
        }
    } catch (mysqli_sql_exception) {
        // Tabel site_settings belum ada: anggap semua pengaturan masih default.
    }
    return $settings;
}

function site_setting(string $key, ?string $default = null): string
{
    $settings = site_settings();
    if (array_key_exists($key, $settings)) {
        return $settings[$key];
    }
    return $default ?? '';
}

function whatsapp_url(string $value): string
{
    $value = trim($value);
    if ($value === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $value) === 1) {
        return $value;
    }
    $digits = preg_replace('/\D+/', '', $value);
    if (!is_string($digits) || $digits === '') {
        return '';
    }
    if (str_starts_with($digits, '0')) {
        $digits = '62' . substr($digits, 1);
    }
    return 'https://wa.me/' . $digits;
}

function validated_site_settings(array $source): array
{
    $values = [];
    foreach (site_settings_fields() as $key => $meta) {
        $value = field($key, '', $source);
        if ($meta['required'] && $value === '') {
            throw new RuntimeException($meta['label'] . ' wajib diisi.');
        }
        if (text_len($value) > $meta['max']) {
            throw new RuntimeException($meta['label'] . ' maksimal ' . $meta['max'] . ' karakter.');
        }
        if ($meta['type'] === 'email' && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Format email kontak tidak valid.');
        }
        $values[$key] = $value;
    }

    $instructions = payment_default_instructions();
    $activeCount = 0;
    foreach (payment_method_base() as $key => $defaultLabel) {
        $prefix = 'payment_' . $key . '_';
        $label = field($prefix . 'label', '', $source);
        if ($label === '') {
            $label = $defaultLabel;
        }
        if (text_len($label) > 40) {
            throw new RuntimeException('Nama metode ' . $defaultLabel . ' maksimal 40 karakter.');
        }
        $destination = field($prefix . 'destination', '', $source);
        if (text_len($destination) > 200) {
            throw new RuntimeException('Tujuan pembayaran ' . $defaultLabel . ' maksimal 200 karakter.');
        }
        $stepsRaw = $source[$prefix . 'steps'] ?? '';
        $stepsRaw = is_string($stepsRaw) ? trim(str_replace(["\r\n", "\r"], "\n", $stepsRaw)) : '';
        if ($stepsRaw === '') {
            $stepsRaw = implode("\n", $instructions[$key] ?? []);
        }
        if (text_len($stepsRaw) > 1200) {
            throw new RuntimeException('Langkah pembayaran ' . $defaultLabel . ' maksimal 1200 karakter.');
        }
        $lines = [];
        foreach (explode("\n", $stepsRaw) as $line) {
            $line = trim($line);
            if ($line !== '') {
                $lines[] = $line;
            }
        }
        if ($lines === [] || count($lines) > 8) {
            throw new RuntimeException('Langkah pembayaran ' . $defaultLabel . ' harus 1 sampai 8 baris.');
        }
        $active = (($source[$prefix . 'active'] ?? '') === '1') ? '1' : '0';
        if ($active === '1') {
            $activeCount++;
        }
        $values[$prefix . 'label'] = $label;
        $values[$prefix . 'active'] = $active;
        $values[$prefix . 'destination'] = $destination;
        $values[$prefix . 'steps'] = implode("\n", $lines);
    }
    if ($activeCount === 0) {
        throw new RuntimeException('Pilih minimal satu metode pembayaran aktif.');
    }
    return $values;
}

function save_site_settings(array $values): void
{
    db()->begin_transaction();
    try {
        foreach ($values as $key => $value) {
            $statement = stmt(
                'INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
                [(string) $key, (string) $value]
            );
            $statement->close();
        }
        db()->commit();
    } catch (Throwable $exception) {
        db()->rollback();
        throw $exception;
    }
    site_settings(true);
}

function payment_methods(): array
{
    $base = payment_method_base();
    $active = [];
    foreach ($base as $key => $defaultLabel) {
        $label = site_setting('payment_' . $key . '_label', $defaultLabel);
        $label = $label !== '' ? $label : $defaultLabel;
        if (site_setting('payment_' . $key . '_active', '1') === '1') {
            $active[$key] = $label;
        }
    }
    if ($active === []) {
        foreach ($base as $key => $defaultLabel) {
            $label = site_setting('payment_' . $key . '_label', $defaultLabel);
            $active[$key] = $label !== '' ? $label : $defaultLabel;
        }
    }
    return $active;
}

function payment_method_label(?string $key): string
{
    $base = payment_method_base();
    if ($key === null || !isset($base[$key])) {
        return '-';
    }
    $label = site_setting('payment_' . $key . '_label', $base[$key]);
    return $label !== '' ? $label : $base[$key];
}

function payment_steps_for(string $key): array
{
    if (!array_key_exists($key, payment_method_base())) {
        return [];
    }
    $defaults = payment_default_instructions();
    $raw = str_replace(["\r\n", "\r"], "\n", site_setting('payment_' . $key . '_steps', ''));
    $steps = [];
    foreach (explode("\n", $raw) as $line) {
        $line = trim($line);
        if ($line !== '') {
            $steps[] = $line;
        }
    }
    return $steps !== [] ? $steps : ($defaults[$key] ?? []);
}

function payment_instructions(): array
{
    $result = [];
    foreach (array_keys(payment_methods()) as $key) {
        $result[$key] = payment_steps_for($key);
    }
    return $result;
}

function payment_destinations(): array
{
    $result = [];
    foreach (payment_methods() as $key => $label) {
        $result[$key] = trim(site_setting('payment_' . $key . '_destination', ''));
    }
    return $result;
}

function payment_qris_image_url(): string
{
    return image_url(site_setting('payment_qris_image', ''));
}

function place_order(?int $userId, int $picId, int $gameId, int $qty, string $email, string $paymentMethod, string $voucherCode = '', ?int $variantId = null, ?array $accountValues = null): int
{
    if ($qty < 1 || $qty > 99) {
        throw new RuntimeException('Jumlah pembelian harus antara 1 dan 99.');
    }
    if (!array_key_exists($paymentMethod, payment_methods())) {
        throw new RuntimeException('Metode pembayaran tidak valid.');
    }
    $email = trim($email);
    if ($userId === null && $email === '') {
        throw new RuntimeException('Email wajib diisi untuk pesanan tanpa akun.');
    }
    if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || text_len($email) > 250)) {
        throw new RuntimeException('Format email tidak valid.');
    }
    $voucherCode = voucher_code_input($voucherCode);
    return run_in_transaction(static function () use ($userId, $picId, $gameId, $qty, $email, $paymentMethod, $voucherCode, $variantId, $accountValues): int {
        $product = row('SELECT ID_PIC, Nama, Image_path, Price FROM images WHERE ID_PIC = ? LIMIT 1', [$picId]);
        if (!$product) {
            throw new RuntimeException('Produk tidak ditemukan.');
        }
        $variant = null;
        if ($variantId !== null) {
            if ($variantId < 1) {
                throw new RuntimeException('Varian tidak ditemukan atau tidak aktif.');
            }
            $variant = product_variant_find($picId, $variantId, true);
            if (!$variant) {
                throw new RuntimeException('Varian tidak ditemukan atau tidak aktif.');
            }
        } else {
            $variant = row(
                'SELECT id, product_id, name, price, is_active, sort_order
                 FROM product_variants
                 WHERE product_id = ? AND is_active = 1
                 ORDER BY price ASC, id ASC
                 LIMIT 1',
                [$picId]
            );
        }
        $unitPrice = $variant ? (float) $variant['price'] : (float) $product['Price'];
        $variantName = $variant ? (string) $variant['name'] : 'Paket Standar';
        $storedVariantId = $variant ? (int) $variant['id'] : null;
        if ($accountValues !== null) {
            $accountSnapshots = product_order_account_data($picId, $accountValues, $gameId);
            $accountData = json_encode($accountSnapshots, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        } else {
            $accountData = null;
        }
        if ($gameId < 1 || $gameId > 2147483647) {
            throw new RuntimeException('ID Game harus berupa angka antara 1 dan 2147483647.');
        }

        $subtotal = round($unitPrice * $qty, 2);
        if ($subtotal > 99999999.99) {
            throw new RuntimeException('Total pesanan melebihi batas harga.');
        }
        $voucherId = null;
        $voucherCodeStored = null;
        $discountAmount = 0.0;
        if ($voucherCode !== '') {
            $voucher = resolve_voucher($voucherCode, $subtotal, true);
            $voucherId = $voucher['id'];
            $voucherCodeStored = $voucher['code'];
            $discountAmount = $voucher['discount'];
            $claimed = exec_sql(
                'UPDATE vouchers SET used_count = used_count + 1 WHERE id = ? AND is_active = 1 AND (quota IS NULL OR used_count < quota)',
                [$voucherId]
            );
            if ($claimed !== 1) {
                throw new RuntimeException('Kuota voucher sudah habis.');
            }
        }
        $total = round($subtotal - $discountAmount, 2);
        if ($discountAmount > 0 && $total < 1.00) {
            throw new RuntimeException('Total pembayaran minimal Rp 1.');
        }
        $orderId = 0;
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            try {
                $orderId = exec_sql(
                    'INSERT INTO topup (ID_PIC, variant_id, variant_name, account_data, Nama, User_ID, Email, Quantity, Image_path, ID, Price, subtotal, discount_amount, voucher_id, voucher_code, payment_method, invoice_code, expires_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR))',
                    [
                        $picId,
                        $storedVariantId,
                        $variantName,
                        $accountData,
                        $product['Nama'],
                        $gameId,
                        $email,
                        (string) $qty,
                        (string) ($product['Image_path'] ?? ''),
                        $userId,
                        number_format($total, 2, '.', ''),
                        number_format($subtotal, 2, '.', ''),
                        number_format($discountAmount, 2, '.', ''),
                        $voucherId,
                        $voucherCodeStored,
                        $paymentMethod,
                        order_invoice_code(),
                    ]
                );
                break;
            } catch (mysqli_sql_exception $exception) {
                if ((int) $exception->getCode() === 1062 && str_contains($exception->getMessage(), 'uq_topup_invoice') && $attempt < 3) {
                    continue;
                }
                throw $exception;
            }
        }
        if ($orderId <= 0) {
            throw new RuntimeException('Pesanan gagal disimpan.');
        }
        $actorType = $userId === null ? 'guest' : 'customer';
        exec_sql(
            'INSERT INTO topup_status_history (ID_TOPUP, from_status, to_status, actor_type, changed_by, note, created_at)
             VALUES (?, NULL, ?, ?, ?, NULL, NOW())',
            [$orderId, 'pending', $actorType, $userId]
        );
        return $orderId;
    });
}

function consume_order_lookup_attempt(string $ip, ?int $orderId, string $email): bool
{
    $ip = trim($ip);
    if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
        $ip = 'unknown';
    }
    $email = strtolower(trim($email));
    $buckets = [['ip:' . $ip, 15]];
    if ($orderId !== null && $orderId >= 1 && $orderId <= 2147483647) {
        $buckets[] = ['order:' . $orderId, 8];
    }
    if ($email !== '' && text_len($email) <= 250) {
        $buckets[] = ['email:' . $email, 8];
    }

    $db = db();
    $db->begin_transaction();
    try {
        $allowed = true;
        foreach ($buckets as [$bucket, $limit]) {
            $bucketKey = hash('sha256', $bucket);
            $insert = stmt(
                'INSERT IGNORE INTO order_lookup_attempts (bucket_key, attempts, window_started_at) VALUES (?, 1, NOW())',
                [$bucketKey]
            );
            $inserted = (int) $insert->affected_rows === 1;
            $insert->close();
            if ($inserted) {
                $attempts = 1;
            } else {
                $state = row(
                    'SELECT attempts, (window_started_at <= DATE_SUB(NOW(), INTERVAL 900 SECOND)) AS expired
                     FROM order_lookup_attempts
                     WHERE bucket_key = ?
                     FOR UPDATE',
                    [$bucketKey]
                );
                if ($state !== null && (int) $state['expired'] === 1) {
                    exec_sql(
                        'UPDATE order_lookup_attempts SET attempts = 1, window_started_at = NOW() WHERE bucket_key = ?',
                        [$bucketKey]
                    );
                    $attempts = 1;
                } else {
                    exec_sql(
                        'UPDATE order_lookup_attempts SET attempts = attempts + 1 WHERE bucket_key = ?',
                        [$bucketKey]
                    );
                    $attempts = (int) ($state['attempts'] ?? 0) + 1;
                }
            }
            if ($attempts > $limit) {
                $allowed = false;
            }
        }
        $db->commit();
    } catch (Throwable $exception) {
        $db->rollback();
        throw $exception;
    }

    if (random_int(1, 100) === 1) {
        try {
            exec_sql('DELETE FROM order_lookup_attempts WHERE window_started_at < DATE_SUB(NOW(), INTERVAL 1 DAY) LIMIT 1000');
        } catch (mysqli_sql_exception) {
        }
    }
    return $allowed;
}

function find_guest_order_for_lookup(int $orderId, string $email): ?array
{
    $email = strtolower(trim($email));
    if ($orderId < 1 || $orderId > 2147483647 || $email === '' || text_len($email) > 250 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        return null;
    }
    return row(
        'SELECT * FROM topup WHERE ID_TOPUP = ? AND ID IS NULL AND LOWER(Email) = ? LIMIT 1',
        [$orderId, $email]
    );
}
