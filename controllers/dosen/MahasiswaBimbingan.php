<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/DosenMahasiswaBimbinganModel.php';

class MahasiswaBimbingan
{
    private DosenMahasiswaBimbinganModel $model;
    private Loader $load;
    private string $baseRoute = '/dosen/mahasiswa-bimbingan';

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

        $this->model = new DosenMahasiswaBimbinganModel();
        $this->load  = new Loader();
    }

    public function index(): void
    {
        $user = Auth::user();
        $dosenId = $this->model->dosenIdForUser((string) ($user['id'] ?? ''));

        if ($dosenId === null) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }

        $allowedStatuses = ['pengajuan_judul', 'bimbingan_proposal', 'pengajuan_seminar', 'seminar_ditolak', 'seminar_proposal', 'revisi_proposal', 'bimbingan_skripsi', 'sidang_skripsi', 'revisi_skripsi', 'lulus', 'tidak_lulus'];
        $status = trim((string) ($_GET['status'] ?? ''));
        if (!in_array($status, $allowedStatuses, true)) {
            $status = '';
        }
        $filters = [
            'q'      => trim((string) ($_GET['q'] ?? '')),
            'status' => $status,
        ];

        $students = $this->model->getStudentsByDosen($dosenId, $filters);

        $this->load->view('views/dosen/mahasiswa-bimbingan/index.php', [
            'students'    => $students,
            'filters'     => $filters,
            'baseRoute'   => $this->baseRoute,
            'currentUser' => $user,
        ]);
    }
}
