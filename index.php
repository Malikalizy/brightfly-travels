<?php
declare(strict_types=1);

require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/ui.php';

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
$script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
$base = basename($script) === 'index.php' ? rtrim(dirname($script), '/') : '';
if ($base !== '' && $base !== '/' && str_starts_with($uri, $base)) {
    $uri = substr($uri, strlen($base));
}
$page = trim($uri, '/');
if ($page === '') {
    $page = 'home';
}

if ($page === 'signup') {
    header('Location: ' . bf_url('quote'), true, 301);
    exit;
}

$allowed = ['home', 'packages', 'cruises', 'flights', 'offers', 'quote', 'contact', 'thank-you', 'terms'];
if (!in_array($page, $allowed, true)) {
    http_response_code(404);
    $page = '404';
}

$view = __DIR__ . '/views/' . $page . '.php';
if (!is_file($view)) {
    $view = __DIR__ . '/views/404.php';
}

require $view;
