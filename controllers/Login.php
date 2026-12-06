<?php

require_once __DIR__ . '/../models/LoginModel.php';
require_once __DIR__ . '/../models/AuditTrailModel.php';
require_once __DIR__ . '/../core/Auth.php';

class Login
{
    private const DUMMY_BCRYPT_HASH = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';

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
        $ipAddress = AuditTrailModel::extractClientIp();
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $remaining = $this->model->getLoginRateLimitRemainingSeconds($ipAddress, $email);
        if ($remaining > 0) {
            AuditTrailModel::logAuthEvent(
                'LOGIN_FAILED',
                null,
                ['email' => $email, 'reason' => 'rate_limited'],
                "Percobaan login ditolak karena batas percobaan terlampaui ({$remaining}s tersisa).",
                'failed'
            );
            $this->fail("Terlalu banyak percobaan login. Coba lagi dalam {$remaining} detik.");
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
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
        $hashToVerify = ($user !== null && !empty($user['password_hash']))
            ? (string) $user['password_hash']
            : self::DUMMY_BCRYPT_HASH;
        $passwordValid = password_verify($password, $hashToVerify);

        if (
            $user === null
            || !$passwordValid
            || !Auth::isSupportedRole((string) $user['role'])
        ) {
            AuditTrailModel::logAuthEvent(
                'LOGIN_FAILED',
                isset($user['id']) ? (string) $user['id'] : null,
                ['email' => $email, 'reason' => $user === null ? 'user_not_found' : 'invalid_credentials'],
                'Gagal login: email atau password salah.',
                'failed'
            );
            $this->fail('Email atau password salah.');
        }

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
}