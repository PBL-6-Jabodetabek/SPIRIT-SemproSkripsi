<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../core/BeritaAcaraSemproPdfGenerator.php';
require_once __DIR__ . '/../../models/DosenPenilaianSemproModel.php';
require_once __DIR__ . '/../../models/BeritaAcaraSemproModel.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class HasilSempro
{
    private DosenPenilaianSemproModel $model;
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

        $this->model = new DosenPenilaianSemproModel();
        $this->load = new Loader();
    }

    /**
     * Halaman hasil Seminar Proposal mahasiswa.
     * Hasil baru tampil setelah Ketua Penguji menutup sesi seminar.
     */
    public function index(): void
    {
        $user = Auth::user();
        $mahasiswaId = $this->model->mahasiswaIdForUser((string) ($user['id'] ?? ''));
        $selectedMemberId = trim((string) ($_GET['mahasiswa'] ?? ''));

        $data = $mahasiswaId !== null
            ? $this->model->getStudentSemproResult($mahasiswaId, $selectedMemberId !== '' ? $selectedMemberId : null)
            : null;

        if ($data === null) {
            $data = [
                'result' => [
                    'id'              => $mahasiswaId ?? '',
                    'storage_index'   => '0',
                    'student'         => (string) ($user['nama_lengkap'] ?? 'Mahasiswa'),
                    'nim'             => '-',
                    'class'           => '-',
                    'guidance_before' => 0,
                    'scores'          => [],
                    'total'           => 0,
                    'minimum_score'   => 0,
                    'max_score'       => 0,
                    'status'          => 'Menunggu',
                    'revision'        => '',
                    'reviewer'        => '-',
                    'reviewer_role'   => 'Ketua Penguji',
                    'academic_year'   => '-',
                    'topic'           => 'Belum ada jadwal Seminar Proposal',
                    'date'            => '-',
                    'time'            => '-',
                    'location'        => '-',
                ],
                'members'          => [],
                'selectedMemberId' => $mahasiswaId ?? '',
                'sessionId'        => '',
                'sessionClosed'    => false,
            ];
        }

        $baModel = new BeritaAcaraSemproModel();
        $ownClosedTaId = $mahasiswaId !== null ? $baModel->findLatestClosedSemproTaskForMahasiswa($mahasiswaId) : null;
        $hasBeritaAcara = !empty($data['sessionClosed']) && $ownClosedTaId !== null;

        $this->load->view('views/mahasiswa/hasil-sempro/index.php', [
            'result'           => $data['result'],
            'members'          => $data['members'],
            'selectedMemberId' => $data['selectedMemberId'],
            'sessionId'        => $data['sessionId'],
            'sessionClosed'    => $data['sessionClosed'],
            'hasBeritaAcara'   => $hasBeritaAcara,
            'currentUser'      => $user,
        ]);
    }

    /**
     * Streams or downloads the generated Berita Acara Proposal Skripsi (Form F3) PDF for the logged-in student.
     *
     * Technical Sketch:
     * - Route: `GET /mahasiswa/sempro/hasil/berita-acara` (`?download=1` forces attachment download, default inline preview).
     * - Access Control: Requires authenticated `mahasiswa` session (enforced in `__construct()`) and verifies task ownership
     *   via `BeritaAcaraSemproModel::canMahasiswaAccessBeritaAcara()` to prevent IDOR.
     * - Data & Output: Loads closed Sempro session data via `BeritaAcaraSemproModel::getBeritaAcaraDataForTask()` and
     *   streams binary PDF via `BeritaAcaraSemproPdfGenerator::streamPdf()`.
     *
     * @return void Streams PDF bytes or renders HTTP 403/404 error page
     */
    public function downloadBeritaAcara(): void
    {
        $user = Auth::user();
        $mahasiswaId = $this->model->mahasiswaIdForUser((string) ($user['id'] ?? ''));
        if ($mahasiswaId === null) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            return;
        }

        $baModel = new BeritaAcaraSemproModel();
        $taId = $baModel->findLatestClosedSemproTaskForMahasiswa($mahasiswaId);
        if ($taId === null || !Uuid::isValid($taId)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        if (!$baModel->canMahasiswaAccessBeritaAcara($taId, $mahasiswaId)) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            return;
        }

        $jadwalId = trim((string) ($_GET['jadwal_id'] ?? ''));
        $baData = $baModel->getBeritaAcaraDataForTask($taId, $jadwalId !== '' ? $jadwalId : null);
        if ($baData === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $forceDownload = !empty($_GET['download']) && (string) $_GET['download'] !== '0';
        BeritaAcaraSemproPdfGenerator::streamPdf($baData, $forceDownload);
    }
}
