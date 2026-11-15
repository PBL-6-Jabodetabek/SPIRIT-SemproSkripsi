<?php

declare(strict_types=1);

/**
 * Helper Assertion & Registry untuk Backend Test Suite SPIRIT Academic.
 */
class BackendTestCase
{
    public static function resetState(): PDO
    {
        global $conn;
        if ($conn instanceof PDO && method_exists($conn, 'resetSeedData')) {
            $conn->resetSeedData();
        }
        Auth::startSession();
        $_SESSION = [];
        $_POST    = [];
        $_GET     = [];
        $_SERVER['REQUEST_METHOD'] = 'GET';
        TestRuntime::reset();
        return $conn;
    }

    public static function loginAs(string $role): array
    {
        Auth::startSession();
        $map = [
            'admin' => [
                'id'    => '22222222-2222-4222-8222-222222222201',
                'email' => 'admin@spirit.ac.id',
                'role'  => 'admin',
            ],
            'dosen' => [
                'id'    => '22222222-2222-4222-8222-222222222202',
                'email' => 'dosen@spirit.ac.id',
                'role'  => 'dosen',
            ],
            'mahasiswa' => [
                'id'    => '22222222-2222-4222-8222-222222222204',
                'email' => 'mahasiswa@spirit.ac.id',
                'role'  => 'mahasiswa',
            ],
        ];
        $user = $map[strtolower($role)] ?? $map['admin'];
        $mockDb = $GLOBALS['conn'] ?? null;
        if (isset($mockDb->tables['users'][$user['id']]['password_hash'])) {
            $user['hash_fp'] = substr(hash('sha256', (string) $mockDb->tables['users'][$user['id']]['password_hash']), 0, 16);
        }
        $_SESSION['auth'] = $user;
        return $user;
    }

    public static function assertTrue(bool $condition, string $message = 'Expected condition to be true'): void
    {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    public static function assertFalse(bool $condition, string $message = 'Expected condition to be false'): void
    {
        if ($condition) {
            throw new RuntimeException($message);
        }
    }

    public static function assertEquals(mixed $expected, mixed $actual, string $message = ''): void
    {
        if ($expected !== $actual) {
            $expStr = var_export($expected, true);
            $actStr = var_export($actual, true);
            throw new RuntimeException(($message !== '' ? $message . ' | ' : '') . "Expected {$expStr}, got {$actStr}");
        }
    }

    public static function assertNull(mixed $actual, string $message = ''): void
    {
        if ($actual !== null) {
            $actStr = var_export($actual, true);
            throw new RuntimeException(($message !== '' ? $message . ' | ' : '') . "Expected null, got {$actStr}");
        }
    }

    public static function assertNotNull(mixed $actual, string $message = ''): void
    {
        if ($actual === null) {
            throw new RuntimeException(($message !== '' ? $message . ' | ' : '') . "Expected non-null value, got null");
        }
    }

    public static function assertContainsString(string $needle, string $haystack, string $message = ''): void
    {
        if (strpos($haystack, $needle) === false) {
            throw new RuntimeException(($message !== '' ? $message . ' | ' : '') . "Expected string '{$needle}' to be found in '{$haystack}'");
        }
    }

    public static function assertInArray(mixed $needle, array $haystack, string $message = ''): void
    {
        if (!in_array($needle, $haystack, true)) {
            throw new RuntimeException(($message !== '' ? $message . ' | ' : '') . "Expected '" . (string)$needle . "' in array: " . json_encode($haystack));
        }
    }
}

