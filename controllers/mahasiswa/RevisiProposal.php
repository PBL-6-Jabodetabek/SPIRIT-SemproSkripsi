<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/DosenPenilaianSempro.php';

class RevisiProposal
{
    private DosenPenilaianSempro $model;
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

        $this->model = new DosenPenilaianSempro();
        $this->load = new Loader();
    }

    /** Menampilkan halaman revisi proposal mahasiswa. */
    public function index(): void
    {
        $user = Auth::user();
        $mahasiswaId = $this->model->mahasiswaIdForUser((string) ($user['id'] ?? ''));

        $semproResult = $mahasiswaId !== null ? $this->model->getStudentSemproResult($mahasiswaId) : null;
        $resultData = is_array($semproResult['result'] ?? null) ? $semproResult['result'] : [];
        $isPassed = ($resultData['status'] ?? '') === 'Diterima';

        $this->load->view('views/mahasiswa/sempro/revisi.php', [
            'currentUser'  => $user,
            'semproResult' => $semproResult,
            'result'       => $resultData,
            'isPassed'     => $isPassed,
        ]);
    }
}
