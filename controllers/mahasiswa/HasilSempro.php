<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/DosenPenilaianSemproModel.php';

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

        $this->load->view('views/mahasiswa/hasil-sempro/index.php', [
            'result'           => $data['result'],
            'members'          => $data['members'],
            'selectedMemberId' => $data['selectedMemberId'],
            'sessionId'        => $data['sessionId'],
            'sessionClosed'    => $data['sessionClosed'],
            'currentUser'      => $user,
        ]);
    }
}
