<?php

class Auth
{
    public const ROLES = ['admin', 'mahasiswa', 'dosen'];

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $rawForwardedProto = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
        $forwardedProto = trim(explode(',', $rawForwardedProto)[0]);
        $isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || $forwardedProto === 'https';

        session_set_cookie_params([
            'httponly' => true,
            'secure'   => $isHttps,
            'samesite' => 'Lax',
            'path'     => '/',
        ]);

        session_start();
    }

    public static function generateCsrfToken(): string
    {
        self::startSession();
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }

    public static function validateCsrfToken(?string $token): bool
    {
        self::startSession();
        return !empty($token) && hash_equals($_SESSION['_csrf_token'] ?? '', $token);
    }

    public static function csrfField(): string
    {
        return '<input type="hidden" name="_csrf_token" value="' . htmlspecialchars(self::generateCsrfToken(), ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function login(array $user): void
    {
        self::startSession();
        session_regenerate_id(true);
        unset($_SESSION['_csrf_token']);
        self::generateCsrfToken();
        if (isset($user['password_hash'])) {
            $user['hash_fp'] = substr(hash('sha256', (string) $user['password_hash']), 0, 16);
            unset($user['password_hash']);
        }
        $_SESSION['auth'] = $user;
    }

    public static function logout(): void
    {
        self::startSession();
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'] ?? '',
                (bool) $params['secure'],
                (bool) $params['httponly']
            );
        }

        session_destroy();
    }

    public static function check(): bool
    {
        self::startSession();
        if (!isset($_SESSION['auth']['id'])) {
            return false;
        }

        global $conn;
        $userId = (string) $_SESSION['auth']['id'];
        $isValidUuid = (bool) preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $userId);

        if ($conn instanceof PDO && $isValidUuid) {
            try {
                $stmt = $conn->prepare('
                    SELECT is_active, deleted_at, password_hash
                    FROM users
                    WHERE id = ?
                    LIMIT 1
                ');
                $stmt->execute([$userId]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($user !== false) {
                    if (empty($user['is_active']) || $user['deleted_at'] !== null) {
                        self::logout();
                        return false;
                    }

                    if (isset($_SESSION['auth']['hash_fp'])) {
                        $currentFp = substr(hash('sha256', (string) $user['password_hash']), 0, 16);
                        if (!hash_equals((string) $_SESSION['auth']['hash_fp'], $currentFp)) {
                            self::logout();
                            return false;
                        }
                    }
                } elseif (PHP_SAPI !== 'cli') {
                    self::logout();
                    return false;
                }
            } catch (Throwable $e) {
                error_log('Auth::check DB lookup error: ' . $e->getMessage());
                if (PHP_SAPI !== 'cli') {
                    return false;
                }
            }
        }

        return true;
    }

    public static function user(): ?array
    {
        self::startSession();
        return $_SESSION['auth'] ?? null;
    }

    public static function hasRole(string ...$roles): bool
    {
        $user = self::user();

        if ($user === null || !isset($user['role'])) {
            return false;
        }

        $role = strtolower((string) $user['role']);
        return in_array($role, array_map('strtolower', $roles), true);
    }

    public static function isSupportedRole(string $role): bool
    {
        return in_array(strtolower($role), self::ROLES, true);
    }

    public static function flash(string $key, string $message): void
    {
        self::startSession();
        $_SESSION['_flash'][$key] = $message;
    }

    public static function pullFlash(string $key): ?string
    {
        self::startSession();
        $message = $_SESSION['_flash'][$key] ?? null;
        unset($_SESSION['_flash'][$key]);

        return $message;
    }
}
