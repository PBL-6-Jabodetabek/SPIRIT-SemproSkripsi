<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../core/SkPdfGenerator.php';
require_once __DIR__ . '/../../core/BeritaAcaraSkripsiPdfGenerator.php';
require_once __DIR__ . '/../../models/DosenPenilaianSkripsiModel.php';
require_once __DIR__ . '/../../models/SuratKeputusanModel.php';
require_once __DIR__ . '/../../models/BeritaAcaraSkripsiModel.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class HasilSkripsi
{
    private DosenPenilaianSkripsiModel $model;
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

        $this->model = new DosenPenilaianSkripsiModel();
        $this->load = new Loader();
    }

    /**
     * Halaman hasil Sidang Skripsi mahasiswa.
     * Hasil baru tampil setelah Ketua Penguji menutup sesi sidang.
     */
    public function index(): void
    {
        $user = Auth::user();
        $mahasiswaId = $this->model->mahasiswaIdForUser((string) ($user['id'] ?? ''));

        if ($mahasiswaId !== null) {
            $taInfo = $this->model->getLatestTugasAkhirStatus($mahasiswaId);
            $unlockedStages = ['bimbingan_skripsi', 'sidang_skripsi', 'revisi_skripsi', 'lulus', 'tidak_lulus'];
            $statusTa = (string) ($taInfo['status'] ?? '');
            if ($taInfo === null || !in_array($statusTa, $unlockedStages, true)) {
                $this->load->view('views/mahasiswa/skripsi-gate.php', [
                    'page'          => 'hasil-skripsi',
                    'title'         => 'Hasil Sidang Skripsi Terkunci - SPIRIT Academic',
                    'gateTitle'     => 'Hasil Sidang Skripsi Belum Tersedia',
                    'currentStatus' => $statusTa,
                    'judul'         => (string) ($taInfo['judul'] ?? ''),
                ]);
                return;
            }
        }

        $data = $mahasiswaId !== null
            ? $this->model->getStudentSkripsiResult($mahasiswaId)
            : null;

        if ($data === null) {
            $data = [
                'result' => [
                    'id'              => $mahasiswaId ?? '',
                    'tugas_akhir_id'  => '',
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
                    'topic'           => 'Belum ada jadwal Sidang Skripsi',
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

        $this->load->view('views/mahasiswa/hasil-skripsi/index.php', [
            'result'           => $data['result'],
            'members'          => $data['members'],
            'selectedMemberId' => $data['selectedMemberId'],
            'ownMahasiswaId'   => $mahasiswaId ?? '',
            'sessionId'        => $data['sessionId'],
            'sessionClosed'    => $data['sessionClosed'],
            'currentUser'      => $user,
        ]);
    }

    /**
     * Konfirmasi penerimaan / penolakan hasil Sidang Skripsi oleh mahasiswa.
     * POST /mahasiswa/skripsi/hasil/konfirmasi
     */
    public function konfirmasi(): void
    {
        $user = Auth::user();
        $userId = (string) ($user['id'] ?? '');
        $mahasiswaId = $this->model->mahasiswaIdForUser($userId);

        if ($mahasiswaId === null) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }

        $actionType = strtolower(trim((string) ($_POST['action_type'] ?? '')));
        $taIdInput = trim((string) ($_POST['ta_id'] ?? ''));

        // Ambil tugas akhir milik mahasiswa login sendiri (abaikan / tolak ta_id milik mahasiswa lain)
        $studentData = $this->model->getStudentSkripsiResult($mahasiswaId);
        $ownResult = is_array($studentData['result'] ?? null) ? $studentData['result'] : [];
        $ownTaId = (($ownResult['id'] ?? '') === $mahasiswaId)
            ? (string) ($ownResult['tugas_akhir_id'] ?? '')
            : '';

        if ($taIdInput !== '') {
            if (!Uuid::isValid($taIdInput) || $taIdInput !== $ownTaId) {
                Auth::flash('error', 'Data tugas akhir tidak valid atau Anda tidak memiliki akses ke tugas akhir ini.');
                header('Location: ' . BASE_URL . '/mahasiswa/skripsi/hasil');
                exit;
            }
            $taId = $taIdInput;
        } else {
            $taId = $ownTaId;
        }

        if ($taId === '' || !Uuid::isValid($taId)) {
            Auth::flash('error', 'Data tugas akhir tidak valid atau tidak ditemukan.');
            header('Location: ' . BASE_URL . '/mahasiswa/skripsi/hasil');
            exit;
        }

        $result = $this->model->confirmStudentSkripsiResult($taId, $mahasiswaId, $userId, $actionType);

        if ($result['success']) {
            Auth::flash('success', $result['message']);
            if ($actionType === 'terima' && !empty($result['requires_revisi'])) {
                header('Location: ' . BASE_URL . '/mahasiswa/skripsi/revisi');
                exit;
            }
        } else {
            Auth::flash('error', $result['message']);
        }

        header('Location: ' . BASE_URL . '/mahasiswa/skripsi/hasil');
        exit;
    }

    /**
     * Mengunduh / menampilkan PDF Surat Keputusan (SK) Sidang Skripsi milik mahasiswa login.
     * GET /mahasiswa/skripsi/hasil/sk
     */
    public function downloadSk(): void
    {
        $user = Auth::user();
        $mahasiswaId = $this->model->mahasiswaIdForUser((string) ($user['id'] ?? ''));
        if ($mahasiswaId === null) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            return;
        }

        $taInfo = $this->model->getLatestTugasAkhirStatus($mahasiswaId);
        $taId = (string) ($taInfo['id'] ?? '');
        if ($taId === '' || !Uuid::isValid($taId)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $skModel = new SuratKeputusanModel();
        if (!$skModel->canMahasiswaAccessSk($taId, $mahasiswaId)) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            return;
        }

        $jadwalId = trim((string) ($_GET['jadwal_id'] ?? ''));
        $skData = $skModel->getSkDataForTask($taId, $jadwalId !== '' ? $jadwalId : null);
        if ($skData === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $forceDownload = !empty($_GET['download']) && (string) $_GET['download'] !== '0';
        SkPdfGenerator::streamSkPdf($skData, $forceDownload);
    }

    /**
     * Streams or downloads the generated Berita Acara Sidang Skripsi PDF for the logged-in student.
     *
     * Technical Sketch:
     * - Route: `GET /mahasiswa/skripsi/hasil/berita-acara` (`?download=1` for attachment, default inline preview).
     * - Access Control: Requires authenticated `mahasiswa` session and verifies task ownership via
     *   `BeritaAcaraSkripsiModel::canMahasiswaAccessBeritaAcara()` to prevent IDOR.
     * - Data & Output: Loads closed Skripsi session data and streams PDF via `BeritaAcaraSkripsiPdfGenerator::streamPdf()`.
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

        $baModel = new BeritaAcaraSkripsiModel();
        $taId = $baModel->findLatestClosedSkripsiTaskForMahasiswa($mahasiswaId);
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
        BeritaAcaraSkripsiPdfGenerator::streamPdf($baData, $forceDownload);
    }
}
