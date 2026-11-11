<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';

class Penjadwalan
{
    private Loader $load;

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

    /** Menampilkan halaman daftar dan mockup form jadwal, tanpa menyimpan data. */
    public function index(): void
    {
        $this->load->view('views/admin/penjadwalan/index.php', [
            'currentUser' => Auth::user(),
        ]);
    }

    public function detail(string $id): void
    {
        $details = [
            'JDL-4121' => [
                'id' => 'JDL-4121', 'nama' => 'Muhammad Kaffah', 'nim' => '2507411004',
                'prodi' => 'Teknik Informatika', 'kelas' => 'TI Reguler A', 'angkatan' => '2025', 'email' => 'kaffah@student.spirit.ac.id',
                'judul' => 'Sistem Informasi Monitoring Kinerja Akademik',
                'pembimbing' => 'Risna Sari, S.Kom., M.T.I.', 'tahun_akademik' => '2025/2026 Ganjil',
                'tipe' => 'Seminar Proposal', 'tanggal' => '20 November 2026',
                'mulai' => '08:00', 'selesai' => '09:30', 'lokasi' => 'https://meet.google.com/abc-defg-hij',
                'status' => 'Belum Terlaksana', 'penguji' => ['Dr. Ratna Wulandari, M.Kom.', 'Ir. Dedi Saputra, M.T.', 'Nina Kurnia, M.Cs.'],
                'anggota' => ['Muhammad Kaffah'],
            ],
            'JDL-4122' => [
                'id' => 'JDL-4122', 'nama' => 'Nadia Putri', 'nim' => '2507411019',
                'prodi' => 'Teknik Informatika', 'kelas' => 'TI Reguler A', 'angkatan' => '2025', 'email' => 'nadia.putri@student.spirit.ac.id',
                'judul' => 'Pengembangan Aplikasi Pendukung Layanan Akademik',
                'pembimbing' => 'Risna Sari, S.Kom., M.T.I.', 'tahun_akademik' => '2025/2026 Ganjil',
                'tipe' => 'Sidang Skripsi', 'tanggal' => '2 November 2026',
                'mulai' => '10:00', 'selesai' => '11:30', 'lokasi' => 'Ruang Sidang TIK',
                'status' => 'Terlaksana', 'penguji' => ['Dr. Ratna Wulandari, M.Kom.', 'Ir. Dedi Saputra, M.T.', 'Nina Kurnia, M.Cs.'],
                'anggota' => ['Nadia Putri'],
            ],
            'JDL-4123' => [
                'id' => 'JDL-4123', 'nama' => 'Rafi Akbar', 'nim' => '2507411088',
                'prodi' => 'Teknik Informatika', 'kelas' => 'TI Reguler B', 'angkatan' => '2025', 'email' => 'rafi.akbar@student.spirit.ac.id',
                'judul' => 'Sistem Rekomendasi Materi Pembelajaran',
                'pembimbing' => 'Dedi Saputra, M.T.', 'tahun_akademik' => '2025/2026 Ganjil',
                'tipe' => 'Seminar Proposal', 'tanggal' => '24 November 2026',
                'mulai' => '13:00', 'selesai' => '14:30', 'lokasi' => 'Ruang A-303',
                'status' => 'Belum Terlaksana', 'penguji' => ['Nina Kurnia, M.Cs.', 'Dr. Ratna Wulandari, M.Kom.', 'Ir. Dedi Saputra, M.T.'],
                'anggota' => ['Rafi Akbar', 'Dimas Prakoso'],
            ],
            'JDL-4124' => [
                'id' => 'JDL-4124', 'nama' => 'Salsa Aulia', 'nim' => '2507411112',
                'prodi' => 'Manajemen Informatika', 'kelas' => 'MI Reguler A', 'angkatan' => '2025', 'email' => 'salsa.aulia@student.spirit.ac.id',
                'judul' => 'Evaluasi Pengalaman Pengguna Portal Akademik',
                'pembimbing' => 'Nina Kurnia, M.Cs.', 'tahun_akademik' => '2025/2026 Ganjil',
                'tipe' => 'Sidang Skripsi', 'tanggal' => '27 November 2026',
                'mulai' => '09:00', 'selesai' => '10:30', 'lokasi' => 'Ruang B-205',
                'status' => 'Belum Terlaksana', 'penguji' => ['Dr. Ratna Wulandari, M.Kom.', 'Nina Kurnia, M.Cs.', 'Ir. Dedi Saputra, M.T.'],
                'anggota' => ['Salsa Aulia'],
            ],
        ];

        $schedule = $details[$id] ?? null;
        if ($schedule === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $this->load->view('views/admin/penjadwalan/detail.php', [
            'schedule' => $schedule,
            'currentUser' => Auth::user(),
        ]);
    }
}
