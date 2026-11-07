<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/MahasiswaPengajuanJudulModel.php';

class MahasiswaTopikDosen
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
        $year = $this->model->getCurrentAcademicYear();
        $user = Auth::user();
        $mahasiswaId = $this->model->mahasiswaIdForUser((string) ($user['id'] ?? ''));
        $this->load->view('views/mahasiswa/topik-dosen/index.php', [
            'academicYear' => $year,
            'topics' => $year ? $this->model->getTopics($year['id']) : [],
            'hasSubmitted' => $mahasiswaId === null || $this->model->hasSubmitted($mahasiswaId),
            'currentUser' => $user,
        ]);
    }

    public function detail(string $id): void
    {
        $year = $this->model->getCurrentAcademicYear();
        $topic = $year ? $this->model->getTopicDetail($id, $year['id']) : null;
        if ($topic === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }
        $mahasiswaId = $this->model->mahasiswaIdForUser((string) (Auth::user()['id'] ?? ''));
        $this->load->view('views/mahasiswa/topik-dosen/detail.php', [
            'topic' => $topic,
            'hasSubmitted' => $mahasiswaId === null || $this->model->hasSubmitted($mahasiswaId),
            'currentUser' => Auth::user(),
        ]);
    }
}
