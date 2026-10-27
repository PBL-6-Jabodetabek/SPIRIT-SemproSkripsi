<?php

require_once __DIR__ . '/../models/LoginModel.php';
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
        $this->load->view('views/login/index.php', [
            'error' => Auth::pullFlash('login_error'),
        ]);
    }

    public function authenticate(): void
    {
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $this->fail('Email dan password wajib diisi dengan format yang valid.', 422);
            return;
        }

        $user = $this->model->findActiveUserByEmail($email);

        if (
            $user === null
            || !password_verify($password, $user['password_hash'])
            || !Auth::isSupportedRole((string) $user['role'])
        ) {
            $this->fail('Email atau password salah.', 401);
            return;
        }

        $user['role'] = strtolower((string) $user['role']);

        Auth::login([
            'id'    => $user['id'],
            'email' => $user['email'],
            'role'  => $user['role'],
        ]);

        if ($this->wantsJson()) {
            $this->json([
                'message' => 'Login berhasil.',
                'user'    => Auth::user(),
            ]);
            return;
        }

        header('Location: ' . BASE_URL . '/');
        exit;
    }

    public function logout(): void
    {
        Auth::logout();

        header('Location: ' . BASE_URL . '/login');
        exit;
    }

    private function fail(string $message, int $status): void
    {
        if ($this->wantsJson()) {
            $this->json(['message' => $message], $status);
            return;
        }

        Auth::flash('login_error', $message);
        header('Location: ' . BASE_URL . '/login');
        exit;
    }

    private function wantsJson(): bool
    {
        return strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
    }

    private function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_THROW_ON_ERROR);
    }
}
