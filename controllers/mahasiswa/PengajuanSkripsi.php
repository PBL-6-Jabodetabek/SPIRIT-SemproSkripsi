<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/MahasiswaPengajuanJudulModel.php';

/** Menampilkan form pengajuan Skripsi untuk mahasiswa. */
class PengajuanSkripsi
{
    private MahasiswaPengajuanJudulModel $model;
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

        $this->model = new MahasiswaPengajuanJudulModel();
        $this->load = new Loader();
    }

    public function index(): void
    {
        $user = Auth::user() ?? [];
        $mahasiswaId = $this->model->mahasiswaIdForUser((string) ($user['id'] ?? ''));

        if ($mahasiswaId === null) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            return;
        }

        $academicYear = $this->model->getCurrentAcademicYear();
        $submission = $this->model->getSubmissionForMahasiswa($mahasiswaId);
        $groupContext = $submission === null ? $this->model->getGroupContext($mahasiswaId) : null;

        $this->load->view('views/mahasiswa/skripsi/pengajuan.php', [
            'mahasiswaId' => $mahasiswaId,
            'hasSubmitted' => $submission !== null,
            'submission' => $submission ?? [],
            'academicYear' => $academicYear,
            'topics' => $academicYear ? $this->model->getTopics($academicYear['id']) : [],
            'dosenOptions' => $this->model->getDosen(),
            'mahasiswaOptions' => $this->model->getMahasiswaOptions($mahasiswaId),
            'groupMembers' => $this->model->getGroupMembers($mahasiswaId),
            'groupContext' => $groupContext,
            'errors' => json_decode((string) Auth::pullFlash('errors'), true) ?: [],
            'error' => Auth::pullFlash('error'),
            'success' => Auth::pullFlash('success'),
            'old' => json_decode((string) Auth::pullFlash('old'), true) ?: [],
            'currentUser' => $user,
        ]);
    }
}
