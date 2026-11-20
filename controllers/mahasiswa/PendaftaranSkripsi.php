<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';

/** Menangani halaman pendaftaran Sidang Skripsi mahasiswa. */
class PendaftaranSkripsi
{
    private Loader $load;
    private string $baseRoute = '/mahasiswa/skripsi/pendaftaran';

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

        $this->load = new Loader();
    }

    public function index(): void
    {
        $user = Auth::user() ?? [];

        $this->load->view('views/mahasiswa/skripsi/pendaftaran.php', [
            'currentUser' => $user,
            'mahasiswa' => [
                'nama_lengkap' => $user['nama_lengkap'] ?? 'Bagas Wicaksono',
                'nim' => $user['nim'] ?? '2300010001',
            ],
            'tugasAkhir' => [
                'judul' => 'Implementasi Sistem Informasi Akademik untuk Pengelolaan Tugas Akhir',
            ],
            'jumlahBimbingan' => 10,
            'isCertificateVerified' => ($_GET['sertifikat'] ?? 'terverifikasi') !== 'belum',
            'baseRoute' => $this->baseRoute,
            'success' => Auth::pullFlash('success'),
            'error' => Auth::pullFlash('error'),
        ]);
    }

    /**
     * Penyimpanan belum tersedia pada mockup ini. Beri umpan balik yang jujur
     * kepada pengguna sampai alur pendaftaran tersambung ke backend.
     */
    public function store(): void
    {
        Auth::flash('error', 'Pengajuan sidang belum dapat dikirim dari halaman ini.');
        header('Location: ' . BASE_URL . $this->baseRoute);
        exit;
    }
}
