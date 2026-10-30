<?php

// catch any real error (not our own 404s) and show it as a meme instead of
// a raw PHP fatal-error dump
set_exception_handler(function (Throwable $exception) {
    http_response_code(500);
    require __DIR__ . '/views/errors/crash.php';
});

// core runner, pls do not remove it.
if (PHP_SAPI === 'cli-server') {
    $requestedFile = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($requestedFile)) {
        return false;
    }
}

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/core/Loader.php';
require_once __DIR__ . '/core/Auth.php';
Auth::startSession();

// parser URL, this line will divide the uri into several parts
$uri  = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$base = trim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');

if ($base !== '' && ($uri === '/' . $base || strpos($uri, '/' . $base . '/') === 0)) {
    $uri = substr($uri, strlen('/' . $base));
}

$path     = trim($uri, '/');
$segments = explode('/', $path);

define('BASE_URL', $base === '' ? '' : '/' . $base);

// this is sample guys, when ure accessing the yourwebsite.com/account/id-account-1/edit
// base will contain yourwebsite.com
// path will contain /account/id-account-1/edit
// segment will contain  [0] -> account, [1] -> id-account-1, [2] -> edit,

$noIdActions = ['create', 'store', 'authenticate', 'logout'];

$subDir = '';
$routePrefix = '';
$isNestedRoute = false;

if (isset($segments[0], $segments[1], $segments[2]) && strtolower($segments[0]) === 'admin' && strtolower($segments[1]) === 'dosen' && strtolower($segments[2]) === 'topik') {
    $subDir = 'admin';
    $routePrefix = '/' . strtolower($segments[0]) . '/' . strtolower($segments[1]) . '/' . strtolower($segments[2]);
    $page = 'admin-topik-dosen';
    $actionSegments = array_slice($segments, 3);
    $isNestedRoute = true;
} elseif (isset($segments[0]) && $segments[0] !== '' && is_dir(__DIR__ . '/controllers/' . $segments[0])) {
    $subDir = strtolower($segments[0]);
    $routePrefix = '/' . $subDir;
    if (!isset($segments[1]) || $segments[1] === '') {
        header('Location: ' . BASE_URL . $routePrefix . '/dosen');
        exit;
    }
    $page = $segments[1];
    $actionSegments = array_slice($segments, 2);
} else {
    $page = $segments[0] ?: 'dashboard'; // Default controller setelah root/login
    $actionSegments = array_slice($segments, 1);
}

if ($page === 'logout') {
    $id     = null;
    $action = 'logout';
} elseif (!isset($actionSegments[0]) || $actionSegments[0] === '') {
    $id     = null;
    $action = 'index';
} elseif (in_array($actionSegments[0], $noIdActions, true)) {
    $id     = null;
    $action = $actionSegments[0];
} elseif (in_array($actionSegments[0], ['edit', 'update', 'delete', 'detail'], true) && isset($actionSegments[1])) {
    $action = $actionSegments[0];
    $id     = $actionSegments[1];
} elseif (in_array($actionSegments[0], ['edit', 'update'], true) && !isset($actionSegments[1])) {
    $id     = null;
    $action = $actionSegments[0];
} else {
    $id     = $actionSegments[0];
    $action = $actionSegments[1] ?? 'detail';
}

$method = $_SERVER['REQUEST_METHOD'];

// actions that must come from a form submission (POST), not a plain link/URL (GET)
$postOnlyActions = ['store', 'update', 'delete', 'authenticate', 'logout'];
$expectsPost     = in_array($action, $postOnlyActions, true);

$controllerFile = null;
$controllerName = null;
$squashedPage   = strtolower(str_replace('-', '', $page));

$searchPattern = $subDir !== ''
    ? __DIR__ . '/controllers/' . $subDir . '/*.php'
    : __DIR__ . '/controllers/*.php';

foreach (glob($searchPattern) as $candidate) {
    $candidateName = basename($candidate, '.php');
    if (strtolower($candidateName) === $squashedPage) {
        $controllerFile = $candidate;
        $controllerName = $candidateName;
        break;
    }
}

if ($controllerFile === null) {
    http_response_code(404);
    require __DIR__ . '/views/errors/404.php';
    exit;
}

$canonicalPage = strtolower(preg_replace('/(?<!^)([A-Z])/', '-$1', $controllerName));

if (!$isNestedRoute && $page !== $canonicalPage) {
    $rest     = implode('/', $actionSegments);
    $location = BASE_URL . $routePrefix . '/' . $canonicalPage . ($rest !== '' ? '/' . $rest : '');
    if (!empty($_SERVER['QUERY_STRING'])) {
        $location .= '?' . $_SERVER['QUERY_STRING'];
    }
    header('Location: ' . $location, true, $method === 'GET' ? 301 : 307);
    exit;
}

require_once $controllerFile;

if (!class_exists($controllerName)) {
    http_response_code(404);
    require __DIR__ . '/views/errors/404.php';
    exit;
}

if (($expectsPost && $method !== 'POST') || (!$expectsPost && $method !== 'GET')) {
    http_response_code(404);
    require __DIR__ . '/views/errors/404.php';
    exit;
}

$controller = new $controllerName();

if (!method_exists($controller, $action)) {
    http_response_code(404);
    require __DIR__ . '/views/errors/404.php';
    exit;
}

if ($id === null) {
    $controller->$action();
} else {
    $controller->$action($id);
}
