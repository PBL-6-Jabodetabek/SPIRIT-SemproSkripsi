<?php

require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Loader.php';
require_once __DIR__ . '/../models/ProfileModel.php';

class Dashboard
{
    private Loader $load;
    private ProfileModel $profileModel;

    public function __construct()
    {
        Auth::startSession();
        $this->load = new Loader();
        $this->profileModel = new ProfileModel();
    }

    public function index(): void
    {
        if (!Auth::check()) {
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        $user = Auth::user();
        $role = strtolower((string)($user['role'] ?? ''));
        $profile = $this->profileModel->getProfile((string)($user['id'] ?? ''));
        $namaUser = trim((string)($profile['nama_lengkap'] ?? ''));
        if ($namaUser === '') {
            $namaUser = $role === 'dosen' ? 'Nama Dosen' : ($role === 'mahasiswa' ? 'Nama Mahasiswa' : 'Administrator');
        }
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
            'namaUser' => $namaUser,
            'title' => 'Dashboard ' . ucfirst($role) . ' - SPIRIT Academic',
        ]);
    }
}
