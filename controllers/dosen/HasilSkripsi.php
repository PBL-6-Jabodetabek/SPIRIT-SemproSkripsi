<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/DosenPenilaianSkripsiModel.php';

class HasilSkripsi
{
    private Loader $load;
    private DosenPenilaianSkripsiModel $model;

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

        $this->load = new Loader();
        $this->model = new DosenPenilaianSkripsiModel();
    }

    /** Menampilkan rekap hasil sidang skripsi untuk dosen penguji. */
    public function index(): void
    {
        $user = Auth::user();
        $dosenId = $this->model->dosenIdForUser((string) ($user['id'] ?? ''));
        $search = trim((string) ($_GET['q'] ?? ''));

        $results = $dosenId !== null
            ? $this->model->getExaminerResultsList($dosenId, ['q' => $search])
            : [];

        $this->load->view('views/dosen/hasil-skripsi/index.php', [
            'results'     => $results,
            'search'      => $search,
            'currentUser' => $user,
        ]);
    }
}
