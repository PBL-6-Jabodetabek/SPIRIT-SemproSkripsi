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
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $this->fail('Email dan password wajib diisi dengan format yang valid.');
            return;
        }

        $user = $this->model->findActiveUserByEmail($email);

        if (
            $user === null
            || !password_verify($password, $user['password_hash'])
            || !Auth::isSupportedRole((string) $user['role'])
        ) {
            $this->fail('Email atau password salah.');
            return;
        }

        $user['role'] = strtolower((string) $user['role']);

        Auth::login([
            'id'    => $user['id'],
            'email' => $user['email'],
            'role'  => $user['role'],
        ]);

        // Dashboard saat ini berisi ringkasan dan aksi khusus admin.
        // Pengguna non-admin diarahkan ke profil sebagai halaman awal yang tersedia.
        $defaultPath = $user['role'] === 'admin' ? '/dashboard' : '/profile';
        header('Location: ' . BASE_URL . $defaultPath);
        exit;
    }

    private function fail(string $message): void
    {
        Auth::flash('login_error', $message);
        header('Location: ' . BASE_URL . '/login');
        exit;
    }
}
