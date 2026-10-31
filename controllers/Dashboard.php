<?php

require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Loader.php';

class Dashboard
{
    private Loader $load;

    public function __construct()
    {
        Auth::startSession();
        $this->load = new Loader();
    }

    public function index(): void
    {
        if (!Auth::check()) {
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        $user = Auth::user();
        $role = strtolower((string)($user['role'] ?? ''));
        $dashboardViews = [
            'admin' => 'views/dashboard/index.php',
            'dosen' => 'views/dashboard/dosen.php',
            'mahasiswa' => 'views/dashboard/mahasiswa.php',
        ];

        if (!isset($dashboardViews[$role])) {
            http_response_code(403);
            require dirname(__DIR__) . '/views/errors/403.php';
            exit;
        }

        $this->load->view($dashboardViews[$role], [
            'user'  => $user,
            'title' => 'Dashboard ' . ucfirst($role) . ' - SPIRIT Academic',
        ]);
    }
}
