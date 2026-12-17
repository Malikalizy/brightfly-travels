<?php
declare(strict_types=1);

require __DIR__ . '/functions.php';
require __DIR__ . '/db.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/sheets.php';
require __DIR__ . '/xlsx.php';
require __DIR__ . '/setup.php';

date_default_timezone_set(bf_config('timezone', 'Australia/Sydney'));

if (session_status() !== PHP_SESSION_ACTIVE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    session_name(bf_config('session_name', 'bf_admin'));
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'secure' => $secure,
        'samesite' => 'Lax',
    ]);
    session_start();
}

try {
    DB::boot(bf_config());
    bf_setup();
} catch (Throwable $e) {
    error_log('[brightfly] database unavailable: ' . $e->getMessage());
    http_response_code(503);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><meta charset="utf-8"><title>Database unavailable</title>'
        . '<div style="font:16px/1.7 system-ui,sans-serif;max-width:34rem;margin:12vh auto;padding:0 1.5rem">'
        . '<h1 style="font-size:1.35rem;margin:0 0 .75rem">Database unavailable</h1>'
        . '<p>The site cannot reach its database. Check <code>inc/config.local.php</code>: '
        . 'Hostinger prefixes the database name and user with your account number, '
        . 'for example <code>u123456789_brightfly</code>.</p>'
        . '<p style="color:#666">The full error was written to the server error log.</p></div>';
    exit;
}

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https:; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com data:; script-src 'self' 'unsafe-inline'; form-action 'self'; frame-ancestors 'self'; base-uri 'self'");
}
