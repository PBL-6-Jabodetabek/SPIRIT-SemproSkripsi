<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/DosenPenjadwalanSkripsiModel.php';

class PenjadwalanSkripsi
{
    private DosenPenjadwalanSkripsiModel $model;
    private Loader $load;

    public function __construct()
    {
        Auth::startSession();
        if (!Auth::check()) {
            Auth::flash('login_error', 'Silakan login terlebih dahulu.');
            header('Location: ' . BASE_URL . '/login');
            exit;
        }
        if (!Auth::hasRole('dosen')) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }

        $this->model = new DosenPenjadwalanSkripsiModel();
        $this->load = new Loader();
    }

    public function index(): void
    {
        $user = Auth::user();
        $dosenId = $this->model->dosenIdForUser((string) ($user['id'] ?? ''));
        $this->load->view('views/dosen/penjadwalan-skripsi/index.php', [
            'schedules'   => $this->model->getSchedulesForExaminer($dosenId ?? ''),
            'success'     => Auth::pullFlash('success'),
            'error'       => Auth::pullFlash('error'),
            'currentUser' => $user,
        ]);
    }
}
