<?php
declare(strict_types=1);

function bf_config(?string $key = null, $default = null)
{
    static $config = null;
    if ($config === null) {
        $config = require __DIR__ . '/config.php';
    }
    if ($key === null) {
        return $config;
    }
    return $config[$key] ?? $default;
}

function bf_now(): string
{
    return gmdate('Y-m-d H:i:s');
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function bf_settings(bool $fresh = false): array
{
    static $cache = null;
    if ($cache === null || $fresh) {
        $cache = [];
        foreach (DB::all('SELECT skey, svalue FROM settings') as $row) {
            $cache[$row['skey']] = $row['svalue'];
        }
    }
    return $cache;
}

function bf_setting(string $key, ?string $default = ''): string
{
    $s = bf_settings();
    return isset($s[$key]) && $s[$key] !== '' ? (string) $s[$key] : (string) $default;
}

function bf_set_setting(string $key, string $value): void
{
    $exists = DB::value('SELECT COUNT(*) FROM settings WHERE skey = ?', [$key]);
    if ($exists) {
        DB::q('UPDATE settings SET svalue = ? WHERE skey = ?', [$value, $key]);
    } else {
        DB::q('INSERT INTO settings (skey, svalue) VALUES (?, ?)', [$key, $value]);
    }
    bf_settings(true);
}

function bf_money($amount, ?string $currency = null): string
{
    $currency = $currency ?: bf_setting('currency', 'AUD');
    $amount = (float) $amount;
    $decimals = fmod($amount, 1.0) > 0 ? 2 : 0;
    return $currency . ' $' . number_format($amount, $decimals);
}

function bf_price_value($amount): string
{
    $amount = (float) $amount;
    return number_format($amount, fmod($amount, 1.0) > 0 ? 2 : 0);
}

function bf_url(string $path = ''): string
{
    $base = rtrim(bf_setting('site_url'), '/');
    if ($base === '') {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $base = ($https ? 'https' : 'http') . '://' . $host;
    }
    return $base . '/' . ltrim($path, '/');
}

function bf_asset(string $path): string
{
    $path = ltrim($path, '/');
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    $file = dirname(__DIR__) . '/' . $path;
    $version = is_file($file) ? (string) filemtime($file) : '1';
    return bf_url($path) . '?v=' . $version;
}

/** Normalises a stored image path (assets/... or uploads/...) into a URL. */
function bf_image(?string $path, string $fallback = 'assets/img/sea.jpg'): string
{
    $path = trim((string) $path);
    if ($path === '') {
        $path = $fallback;
    }
    return bf_asset($path);
}

function bf_redirect(string $path): void
{
    header('Location: ' . (preg_match('#^https?://#i', $path) ? $path : bf_url($path)));
    exit;
}

function bf_json(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function bf_csrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function bf_csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(bf_csrf()) . '">';
}

function bf_csrf_ok(?string $token): bool
{
    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function bf_random_password(int $length = 16): string
{
    $alphabet = 'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $max = strlen($alphabet) - 1;
    $out = '';
    for ($i = 0; $i < $length; $i++) {
        $out .= $alphabet[random_int(0, $max)];
    }
    return $out;
}

function bf_flash(?string $message = null, string $type = 'success'): ?array
{
    if ($message !== null) {
        $_SESSION['flash'] = ['message' => $message, 'type' => $type];
        return null;
    }
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function bf_log(?int $adminId, string $action, string $detail = ''): void
{
    try {
        DB::insert('activity', [
            'admin_id' => $adminId,
            'action' => $action,
            'detail' => mb_substr($detail, 0, 250),
            'created_at' => bf_now(),
        ]);
    } catch (Throwable $e) {
        // logging must never break a request
    }
}

function bf_ip(): string
{
    return mb_substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 60);
}

function bf_post(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function bf_get(string $key, string $default = ''): string
{
    $v = $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function bf_int($value, int $default = 0): int
{
    return is_numeric($value) ? (int) $value : $default;
}

function bf_valid_email(string $email): bool
{
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
}

function bf_safe_filename(string $name): string
{
    $name = strtolower($name);
    $name = preg_replace('/[^a-z0-9._-]+/', '-', $name) ?? 'file';
    return trim($name, '-.') ?: 'file';
}

/**
 * Handles an uploaded image and returns a path relative to the web root.
 */
function bf_handle_upload(string $field, ?string $prefix = 'img'): ?string
{
    if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload failed (code ' . $file['error'] . ').');
    }
    $max = (int) bf_config('max_upload_mb', 6) * 1024 * 1024;
    if ($file['size'] > $max) {
        throw new RuntimeException('Image is larger than ' . bf_config('max_upload_mb', 6) . ' MB.');
    }
    $info = @getimagesize($file['tmp_name']);
    if ($info === false) {
        throw new RuntimeException('That file is not a valid image.');
    }
    $allowed = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_WEBP => 'webp',
        IMAGETYPE_GIF => 'gif',
    ];
    if (!isset($allowed[$info[2]])) {
        throw new RuntimeException('Use a JPG, PNG, WEBP or GIF image.');
    }
    $ext = $allowed[$info[2]];
    $dir = bf_config('uploads_dir');
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        throw new RuntimeException('Upload folder is not writable.');
    }
    $name = sprintf('%s-%s-%s.%s', $prefix, date('Ymd-His'), bin2hex(random_bytes(4)), $ext);
    $target = rtrim($dir, '/') . '/' . $name;
    if (!move_uploaded_file($file['tmp_name'], $target)) {
        throw new RuntimeException('Could not save the uploaded file.');
    }
    @chmod($target, 0644);
    return 'uploads/' . $name;
}

function bf_delete_upload(?string $path): void
{
    $path = trim((string) $path);
    if ($path === '' || !str_starts_with($path, 'uploads/')) {
        return;
    }
    $file = dirname(__DIR__) . '/' . $path;
    if (is_file($file)) {
        @unlink($file);
    }
}

function bf_highlights(?string $json): array
{
    if (!$json) {
        return [];
    }
    $data = json_decode($json, true);
    return is_array($data) ? array_values(array_filter(array_map('trim', $data))) : [];
}

function bf_highlights_from_text(string $text): string
{
    $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];
    $lines = array_values(array_filter(array_map('trim', $lines)));
    return json_encode($lines);
}

function bf_date_human(?string $date): string
{
    if (!$date) {
        return '';
    }
    $ts = strtotime($date);
    return $ts ? date('j M Y', $ts) : (string) $date;
}

function bf_excerpt(string $text, int $limit = 120): string
{
    $text = trim(strip_tags($text));
    if (mb_strlen($text) <= $limit) {
        return $text;
    }
    return mb_substr($text, 0, $limit - 1) . '…';
}

function bf_today(): string
{
    return date('Y-m-d');
}

/** Simple per-IP throttle for the public form. */
function bf_rate_limited(string $bucket, int $limit, int $minutes = 60): bool
{
    $dir = bf_config('data_dir');
    $file = $dir . '/rate-' . preg_replace('/[^a-z0-9_-]/i', '', $bucket) . '.json';
    $now = time();
    $hits = [];
    if (is_file($file)) {
        $hits = json_decode((string) file_get_contents($file), true) ?: [];
        $hits = array_values(array_filter($hits, fn($t) => is_int($t) && $t > $now - $minutes * 60));
    }
    if (count($hits) >= $limit) {
        return true;
    }
    $hits[] = $now;
    @file_put_contents($file, json_encode($hits), LOCK_EX);
    return false;
}

function bf_active(string $page, string $current): string
{
    return $page === $current ? ' active' : '';
}

/** Images available to the admin picker (bundled assets + uploads). */
function bf_image_library(): array
{
    $root = dirname(__DIR__);
    $out = [];
    foreach (['assets/img' => 'Bundled', 'uploads' => 'Uploaded'] as $dir => $label) {
        $path = $root . '/' . $dir;
        if (!is_dir($path)) {
            continue;
        }
        $files = glob($path . '/*.{jpg,jpeg,png,webp,gif}', GLOB_BRACE) ?: [];
        sort($files);
        foreach ($files as $file) {
            $out[] = [
                'path' => $dir . '/' . basename($file),
                'label' => $label . ' · ' . basename($file),
            ];
        }
    }
    return $out;
}
