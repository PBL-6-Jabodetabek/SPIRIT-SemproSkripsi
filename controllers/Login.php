<?php

require_once __DIR__ . '/../models/LoginModel.php';
require_once __DIR__ . '/../models/AuditTrailModel.php';
require_once __DIR__ . '/../core/Auth.php';

class Login
{
    private LoginModel $model;
    private Loader $load;

    public function __construct()
    {
        Auth::startSession();
        $this->model = new LoginModel();
        $this->load  = new Loader();
    }

    public function index(): void
    {
        if (Auth::check()) {
            header('Location: ' . BASE_URL . '/dashboard');
            exit;
        }

        $this->load->view('views/login/index.php', [
            'error' => Auth::pullFlash('login_error'),
        ]);
    }

    public function authenticate(): void
    {
        $attemptKey = $this->loginAttemptKey();
        $attempt = $_SESSION['_login_attempts'][$attemptKey] ?? null;
        if (is_array($attempt) && ($attempt['locked_until'] ?? 0) > time()) {
            $remaining = (int) $attempt['locked_until'] - time();
            AuditTrailModel::logAuthEvent(
                'LOGIN_FAILED',
                null,
                ['email' => trim((string) ($_POST['email'] ?? '')), 'reason' => 'rate_limited'],
                "Percobaan login ditolak karena batas percobaan terlampaui ({$remaining}s tersisa).",
                'failed'
            );
            $this->fail("Terlalu banyak percobaan login. Coba lagi dalam {$remaining} detik.");
        }

        // Hapus lock yang sudah kedaluwarsa sebelum memulai rangkaian baru.
        if (is_array($attempt) && ($attempt['locked_until'] ?? 0) > 0) {
            unset($_SESSION['_login_attempts'][$attemptKey]);
        }

        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $this->recordFailedAttempt($attemptKey);
            AuditTrailModel::logAuthEvent(
                'LOGIN_FAILED',
                null,
                ['email' => $email, 'reason' => 'invalid_input'],
                'Gagal login: format email atau password tidak valid.',
                'failed'
            );
            $this->fail('Email dan password wajib diisi dengan format yang valid.');
        }

        $user = $this->model->findActiveUserByEmail($email);
        if (
            $user === null
            || !password_verify($password, $user['password_hash'])
            || !Auth::isSupportedRole((string) $user['role'])
        ) {
            $this->recordFailedAttempt($attemptKey);
            AuditTrailModel::logAuthEvent(
                'LOGIN_FAILED',
                isset($user['id']) ? (string) $user['id'] : null,
                ['email' => $email, 'reason' => $user === null ? 'user_not_found' : 'invalid_credentials'],
                'Gagal login: email atau password salah.',
                'failed'
            );
            $this->fail('Email atau password salah.');
        }

        unset($_SESSION['_login_attempts'][$attemptKey]);
        $user['role'] = strtolower((string) $user['role']);

        Auth::login([
            'id'            => $user['id'],
            'email'         => $user['email'],
            'role'          => $user['role'],
            'password_hash' => $user['password_hash'],
        ]);

        AuditTrailModel::logAuthEvent(
            'LOGIN',
            (string) $user['id'],
            ['email' => $user['email'], 'role' => $user['role']],
            'User berhasil login ke sistem.',
            'success'
        );

        header('Location: ' . BASE_URL . '/dashboard');
        exit;
    }

    private function fail(string $message): void
    {
        Auth::flash('login_error', $message);
        header('Location: ' . BASE_URL . '/login');
        exit;
    }

    /** Kunci state per alamat IP tanpa menyimpan IP mentah di sesi. */
    private function loginAttemptKey(): string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        return hash('sha256', $ip);
    }

    private function recordFailedAttempt(string $key): void
    {
        $attempt = $_SESSION['_login_attempts'][$key] ?? ['count' => 0, 'locked_until' => 0];
        $count = (int) ($attempt['count'] ?? 0) + 1;
        $_SESSION['_login_attempts'][$key] = [
            'count' => $count,
            'locked_until' => $count >= 5 ? time() + 300 : 0,
        ];
    }
}