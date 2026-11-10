<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';

class PengajuanSempro
{
    private Loader $load;
    private array $requests = [
        1 => [
            'id' => 1,
            'nama' => 'Alya Putri',
            'nim' => '23.11.0001',
            'judul' => 'Sistem Informasi Monitoring dan Evaluasi Kinerja Akademik Mahasiswa',
            'tanggal' => '10 Nov 2026',
            'tahun_akademik' => '2026/2027 Ganjil',
            'jumlah_bimbingan' => 3,
            'histori_seminar' => 'Belum pernah seminar',
            'status' => 'Menunggu Tinjauan',
        ],
        2 => [
            'id' => 2,
            'nama' => 'Bima Pratama',
            'nim' => '23.11.0002',
            'judul' => 'Rancang Bangun Aplikasi Pengelolaan Dokumen Akademik',
            'tanggal' => '08 Nov 2026',
            'tahun_akademik' => '2026/2027 Ganjil',
            'jumlah_bimbingan' => 4,
            'histori_seminar' => 'Belum pernah seminar',
            'status' => 'Menunggu Tinjauan',
        ],
    ];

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
    }

    public function index(): void
    {
        $this->load->view('views/dosen/sempro/pengajuan/index.php', [
            'requests' => array_values($this->requests),
            'currentUser' => Auth::user(),
        ]);
    }

    public function detail(string $id): void
    {
        $request = $this->requests[(int) $id] ?? null;
        if ($request === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }
        $this->load->view('views/dosen/sempro/pengajuan/detail.php', [
            'request' => $request,
            'currentUser' => Auth::user(),
        ]);
    }
}
