<?php

require_once __DIR__ . '/Auth.php';

/**
 * Class Router
 *
 * Front Router terpusat untuk menangani routing HTTP, parameter dinamis,
 * grouping prefix, serta resolusi controller dan method secara fleksibel.
 */
class Router
{
    /** @var array<int, array> Daftar seluruh rute terdaftar */
    private static array $routes = [];

    /** @var string Prefix grup aktif saat ini */
    private static string $groupPrefix = '';

    /** @var callable|null Handler khusus ketika rute tidak ditemukan (404) */
    private static $fallbackHandler = null;

    /** @var array|null Rute yang sedang dieksekusi */
    private static ?array $currentRoute = null;

    /** @var bool Status verifikasi CSRF */
    private static bool $verifyCsrf = true;

    /**
     * Daftarkan rute HTTP GET
     */
    public static function get(string $path, $handler): void
    {
        self::addRoute(['GET', 'HEAD'], $path, $handler);
    }

    /**
     * Daftarkan rute HTTP POST
     */
    public static function post(string $path, $handler): void
    {
        self::addRoute(['POST'], $path, $handler);
    }

    /**
     * Daftarkan rute HTTP PUT
     */
    public static function put(string $path, $handler): void
    {
        self::addRoute(['PUT'], $path, $handler);
    }

    /**
     * Daftarkan rute HTTP PATCH
     */
    public static function patch(string $path, $handler): void
    {
        self::addRoute(['PATCH'], $path, $handler);
    }

    /**
     * Daftarkan rute HTTP DELETE
     */
    public static function delete(string $path, $handler): void
    {
        self::addRoute(['DELETE'], $path, $handler);
    }

    /**
     * Daftarkan rute untuk beberapa metode HTTP tertentu
     */
    public static function match(array $methods, string $path, $handler): void
    {
        $normalized = array_map('strtoupper', $methods);
        self::addRoute($normalized, $path, $handler);
    }

    /**
     * Daftarkan rute untuk semua metode HTTP standar
     */
    public static function any(string $path, $handler): void
    {
        self::addRoute(['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE'], $path, $handler);
    }

    /**
     * Daftarkan pengalihan URL (Redirect)
     */
    public static function redirect(string $from, string $to, int $status = 302): void
    {
        self::get($from, function () use ($to, $status) {
            $isAbsolute = strpos($to, 'http://') === 0 || strpos($to, 'https://') === 0;
            $target = $isAbsolute
                ? $to
                : (defined('BASE_URL') ? BASE_URL : '') . '/' . ltrim($to, '/');

            header('Location: ' . $target, true, $status);
            exit;
        });
    }

    /**
     * Daftarkan rute resource CRUD konvensional
     */
    public static function resource(string $uri, string $controller): void
    {
        $base = '/' . trim($uri, '/');

        self::get($base, "{$controller}@index");
        self::get("{$base}/create", "{$controller}@create");
        self::post("{$base}/store", "{$controller}@store");

        // Pola {action}/{id} dan {id}/{action} didukung penuh
        self::get("{$base}/detail/{id}", "{$controller}@detail");
        self::get("{$base}/{id}/detail", "{$controller}@detail");
        self::get("{$base}/edit/{id}", "{$controller}@edit");
        self::get("{$base}/{id}/edit", "{$controller}@edit");
        self::post("{$base}/update/{id}", "{$controller}@update");
        self::post("{$base}/{id}/update", "{$controller}@update");
        self::post("{$base}/delete/{id}", "{$controller}@delete");
        self::post("{$base}/{id}/delete", "{$controller}@delete");

        // Pola default /resource/{id} menuju detail
        self::get("{$base}/{id}", "{$controller}@detail");
    }

    /**
     * Kelompokkan rute berdasarkan prefix URI
     */
    public static function group($attributes, callable $callback): void
    {
        $prefix = is_array($attributes) ? ($attributes['prefix'] ?? '') : $attributes;

        $previousPrefix = self::$groupPrefix;
        self::$groupPrefix = rtrim($previousPrefix, '/') . '/' . trim($prefix, '/');

        $callback();

        self::$groupPrefix = $previousPrefix;
    }

    /**
     * Tentukan handler khusus fallback jika rute tidak ditemukan (404)
     */
    public static function fallback(callable $handler): void
    {
        self::$fallbackHandler = $handler;
    }

    /**
     * Dapatkan rute aktif saat ini
     */
    public static function current(): ?array
    {
        return self::$currentRoute;
    }

    /**
     * Reset seluruh rute (berguna untuk pengujian)
     */
    public static function setVerifyCsrf(bool $verify): void
    {
        self::$verifyCsrf = $verify;
    }

    public static function clear(): void
    {
        self::$verifyCsrf = true;
        self::$routes = [];
        self::$groupPrefix = '';
        self::$fallbackHandler = null;
        self::$currentRoute = null;
    }

    /**
     * Ambil seluruh rute yang terdaftar
     */
    public static function getRoutes(): array
    {
        return self::$routes;
    }

    /**
     * Tambahkan rute ke dalam registri
     */
    private static function addRoute(array $methods, string $path, $handler): void
    {
        $fullPath = self::$groupPrefix !== ''
            ? rtrim(self::$groupPrefix, '/') . '/' . ltrim($path, '/')
            : $path;

        $normalizedPath = '/' . trim($fullPath, '/');

        self::$routes[] = [
            'methods' => $methods,
            'path'    => $normalizedPath,
            'pattern' => self::compilePattern($normalizedPath),
            'handler' => $handler,
        ];
    }

    /**
     * Kompilasi path pola URL menjadi regex matcher
     */
    private static function compilePattern(string $path): string
    {
        $trimmed = trim($path, '/');
        if ($trimmed === '') {
            return '#^/?$#';
        }

        // Tangkap placeholder dinamis {param} menjadi named capture group regex
        $pattern = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_-]*)\}/', '(?P<$1>[^/]+)', $trimmed);

        return '#^/' . $pattern . '/?$#';
    }

    /**
     * Cocokkan URI dan Method saat ini dengan daftar rute dan jalankan handler
     */
    public static function dispatch(?string $uri = null, ?string $method = null): void
    {
        if ($uri === null) {
            $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

            if (defined('BASE_URL') && BASE_URL !== '') {
                $base = trim(BASE_URL, '/');
                if ($uri === '/' . $base || strpos($uri, '/' . $base . '/') === 0) {
                    $uri = substr($uri, strlen('/' . $base));
                }
            }
        }

        if ($method === null) {
            $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        }

        $method = strtoupper($method);
        $cleanUri = '/' . trim(parse_url($uri, PHP_URL_PATH), '/');

        $allowedMethods = [];

        foreach (self::$routes as $route) {
            if (preg_match($route['pattern'], $cleanUri, $matches)) {
                // Rute cocok dengan path
                if (in_array($method, $route['methods'], true)) {
                    self::$currentRoute = $route;

                    // Proteksi Anti-CSRF untuk request mutasi data (POST, PUT, PATCH, DELETE)
                    if (self::$verifyCsrf && in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
                        $token = $_POST['_csrf_token'] ?? $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
                        if (!Auth::validateCsrfToken(is_string($token) ? $token : null)) {
                            self::handleForbidden();
                            return;
                        }
                    }

                    // Filter parameter bernama (abaikan index numerik dari preg_match)
                    $params = array_filter($matches, function ($key) {
                        return !is_int($key);
                    }, ARRAY_FILTER_USE_KEY);

                    self::executeHandler($route['handler'], $params);
                    return;
                }

                $allowedMethods = array_merge($allowedMethods, $route['methods']);
            }
        }

        // Jika URI dikenal tetapi metodenya tidak didukung, kembalikan 405.
        if ($allowedMethods !== []) {
            self::handleMethodNotAllowed($allowedMethods);
            return;
        }

        self::handleNotFound();
    }

    /**
     * Jalankan handler rute (Closure, Callable, atau Controller@method)
     */
    private static function executeHandler($handler, array $params = []): void
    {
        // 1. Handler berbentuk Callable / Closure
        if ($handler instanceof \Closure || (is_callable($handler) && !is_string($handler))) {
            call_user_func_array($handler, array_values($params));
            return;
        }

        // 2. Handler berbentuk Controller string ("Controller@action" atau "sub/Controller@action")
        $target = $handler;
        $action = 'index';

        if (is_string($handler)) {
            if (strpos($handler, '@') !== false) {
                [$target, $action] = explode('@', $handler, 2);
            }
        } elseif (is_array($handler)) {
            $target = $handler[0] ?? null;
            $action = $handler[1] ?? 'index';
        }

        // 3. Resolusi Class Controller
        if (is_object($target)) {
            $controller = $target;
        } elseif (is_string($target)) {
            $normalizedTarget = str_replace('\\', '/', trim($target, '/'));
            $className = basename($normalizedTarget);
            $controllerFile = self::resolveControllerFile($normalizedTarget, $className);

            if ($controllerFile !== null && file_exists($controllerFile)) {
                require_once $controllerFile;
            }

            if (!class_exists($className)) {
                self::handleNotFound();
                return;
            }

            $controller = new $className();
        } else {
            self::handleNotFound();
            return;
        }

        // 4. Verifikasi Method di Controller
        if (!method_exists($controller, $action)) {
            self::handleNotFound();
            return;
        }

        // 5. Eksekusi action controller dengan argumen parameter rute
        call_user_func_array([$controller, $action], array_values($params));
    }

    /**
     * Cari lokasi file controller pada folder controllers/
     */
    private static function resolveControllerFile(string $target, string $className): ?string
    {
        $baseDir = dirname(__DIR__) . '/controllers';

        // 1. Cek path langsung sesuai target (misal: "admin/Dosen" -> controllers/admin/Dosen.php)
        $directFile = $baseDir . '/' . $target . '.php';
        if (file_exists($directFile)) {
            return $directFile;
        }

        // 2. Cek langsung di root controllers (misal: "Dashboard" -> controllers/Dashboard.php)
        $rootFile = $baseDir . '/' . $className . '.php';
        if (file_exists($rootFile)) {
            return $rootFile;
        }

        // 3. Cari di subdirektori controllers
        $matches = glob($baseDir . '/*/' . $className . '.php');
        if (!empty($matches)) {
            return $matches[0];
        }

        return null;
    }

    /**
     * Tampilkan respons 404 ketika rute atau action tidak ditemukan
     */
    /**
     * Tampilkan respons 403 ketika akses ditolak (misal: CSRF token tidak valid)
     */
    public static function handleForbidden(): void
    {
        if (class_exists('TestRuntime', false)) {
            \TestRuntime::httpResponseCode(403);
            \TestRuntime::terminate(403);
        }

        http_response_code(403);
        $errorFile = dirname(__DIR__) . '/views/errors/403.php';
        if (file_exists($errorFile)) {
            require $errorFile;
        } else {
            echo '<h1>403 - Akses Ditolak</h1>';
        }
        exit;
    }

    public static function handleMethodNotAllowed(array $allowedMethods): void
    {
        $allowedMethods = array_values(array_unique($allowedMethods));
        if (class_exists('TestRuntime', false)) {
            \TestRuntime::header('Allow: ' . implode(', ', $allowedMethods));
            \TestRuntime::httpResponseCode(405);
            \TestRuntime::terminate(405);
        }

        header('Allow: ' . implode(', ', $allowedMethods));
        http_response_code(405);
        $errorFile = dirname(__DIR__) . '/views/errors/405.php';
        if (file_exists($errorFile)) {
            require $errorFile;
        } else {
            echo '<h1>405 - Method Not Allowed</h1>';
        }
        exit;
    }

    public static function handleNotFound(): void
    {
        if (is_callable(self::$fallbackHandler)) {
            call_user_func(self::$fallbackHandler);
            return;
        }

        http_response_code(404);
        $errorFile = dirname(__DIR__) . '/views/errors/404.php';
        if (file_exists($errorFile)) {
            require $errorFile;
        } else {
            echo '<h1>404 - Halaman Tidak Ditemukan</h1>';
        }
        exit;
    }
}

/**
 * Alias Route untuk kemudahan penggunaan seperti framework modern:
 * Route::get(...), Route::post(...), Route::group(...)
 */
class Route extends Router
{
}

