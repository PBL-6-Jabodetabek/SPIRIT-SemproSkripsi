<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';

class PendaftaranSempro
{
    private Loader $load;

    private array $registrations = [
        [
            'nama' => 'Alya Putri',
            'nim' => '2507411000',
            'anggota' => '1',
            'judul' => 'Sistem Informasi Monitoring dan Evaluasi Kinerja Akademik Mahasiswa',
            'pembimbing' => 'Dr. Ratna Wulandari, M.Kom.',
            'tahun_akademik' => '2026/2027 Ganjil',
            'bimbingan' => '3 kali (terverifikasi)',
            'persetujuan' => 'Disetujui',
            'status' => 'Siap Dijadwalkan',
        ],
        [
            'nama' => 'Bima Pratama',
            'nim' => '2507411999',
            'anggota' => '1',
            'judul' => 'Rancang Bangun Aplikasi Pengelolaan Dokumen Akademik',
            'pembimbing' => 'Ir. Dedi Saputra, M.T.',
            'tahun_akademik' => '2026/2027 Ganjil',
            'bimbingan' => '4 kali (terverifikasi)',
            'persetujuan' => 'Disetujui',
            'status' => 'Menunggu Verifikasi',
        ],
        [
            'nama' => 'Citra Lestari',
            'nim' => '23.11.0003',
            'anggota' => '',
            'judul' => 'Analisis Usability pada Layanan Akademik Berbasis Web',
            'pembimbing' => 'Dr. Ratna Wulandari, M.Kom.',
            'tahun_akademik' => '2026/2027 Ganjil',
            'bimbingan' => '5 kali (terverifikasi)',
            'persetujuan' => 'Disetujui',
            'status' => 'Jadwal Ditentukan',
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
        if (!Auth::hasRole('admin')) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }
        $this->load = new Loader();
    }

    public function index(): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $selectedStatus = trim((string) ($_GET['status'] ?? ''));
        $registrations = array_values(array_filter($this->registrations, static function (array $item) use ($search, $selectedStatus): bool {
            $matchesSearch = $search === '' || stripos(implode(' ', [$item['nama'], $item['nim'], $item['judul']]), $search) !== false;
            $matchesStatus = $selectedStatus === '' || $item['status'] === $selectedStatus;
            return $matchesSearch && $matchesStatus;
        }));

        $this->load->view('views/admin/sempro/pendaftaran/index.php', [
            'registrations' => $registrations,
            'search' => $search,
            'selectedStatus' => $selectedStatus,
            'currentUser' => Auth::user(),
        ]);
    }
}
