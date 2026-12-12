<?php

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/core/Env.php';

$base = PHP_SAPI === 'cli-server'
    ? ''
    : trim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
if (!defined('BASE_URL')) {
    define('BASE_URL', $base === '' ? '' : '/' . $base);
}

set_exception_handler(function (Throwable $exception) {
    http_response_code(500);

    if (strtolower((string) env('APP_ENV', 'production')) === 'local') {
        require __DIR__ . '/views/errors/crash.php';
        return;
    }

    require __DIR__ . '/views/errors/500.php';
});
// core runner, pls do not remove it.
if (PHP_SAPI === 'cli-server') {
    $uriPath = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $requestedFile = __DIR__ . $uriPath;
    if (!str_contains($uriPath, '..') && preg_match('#^/(assets/|favicon\.ico$)#', $uriPath) && is_file($requestedFile)) {
        return false;
    }
}

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/core/Loader.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/Router.php';
require_once __DIR__ . '/models/AuditTrailModel.php';
Auth::startSession();
AuditTrailModel::syncDbSessionContext($conn);

// parser URL, this line will divide the uri into several parts
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

if ($base !== '' && ($uri === '/' . $base || strpos($uri, '/' . $base . '/') === 0)) {
    $uri = substr($uri, strlen('/' . $base));
}

$path     = trim($uri, '/');
$segments = explode('/', $path);

// actions that must come from a form submission (POST), not a plain link/URL (GET)
$postOnlyActions = ['store', 'update', 'delete', 'authenticate', 'logout'];

// Muat konfigurasi rute terpusat
require_once __DIR__ . '/routes/web.php';

// Eksekusi penanganan rute terpusat
Router::dispatch($uri, $_SERVER['REQUEST_METHOD'] ?? 'GET');
