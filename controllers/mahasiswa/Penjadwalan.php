<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/MahasiswaPenjadwalanModel.php';

class Penjadwalan
{
    private MahasiswaPenjadwalanModel $model;
    private Loader $load;

    public function __construct()
    {
        Auth::startSession();

        if (!Auth::check()) {
            Auth::flash('login_error', 'Silakan login terlebih dahulu.');
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        if (!Auth::hasRole('mahasiswa')) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }

        $this->model = new MahasiswaPenjadwalanModel();
        $this->load = new Loader();
    }

    public function index(): void
    {
        $user = Auth::user();
        $student = $this->model->getMahasiswaByUserId((string) ($user['id'] ?? ''));

        if ($student === null) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            return;
        }

        $this->load->view('views/mahasiswa/penjadwalan/index.php', [
            'student' => $student,
            'schedules' => $this->model->getSchedulesForStudent((string) $student['id']),
            'currentUser' => $user,
        ]);
    }
}
