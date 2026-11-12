<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';

class HasilSempro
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

        if (!Auth::hasRole('mahasiswa')) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }

        $this->load = new Loader();
    }

    /** Halaman hasil Sempro statis untuk pratinjau sebelum integrasi BE. */
    public function index(): void
    {
        $scores = [
            ['name' => 'Presentasi', 'score' => 85],
            ['name' => 'Penguasaan Materi', 'score' => 85],
            ['name' => 'Metodologi', 'score' => 75],
            ['name' => 'Tanya Jawab', 'score' => 80],
            ['name' => 'Kontribusi & Kebaruan', 'score' => 85],
        ];
        $total = array_sum(array_column($scores, 'score'));
        $minimumScore = 400;
        $sessionClosed = (($_GET['preview_status'] ?? 'ditutup') === 'ditutup');

        $result = [
            'student' => 'Muhammad Islami Kaffah',
            'nim' => '2507411004',
            'class' => 'TI - 3A',
            'academic_year' => '2025/2026',
            'topic' => 'Implementasi Machine Learning untuk Deteksi Anomali Jaringan pada Infrastruktur Enterprise',
            'date' => '2 November 2026',
            'time' => '09.00 WIB',
            'location' => 'Ruang A-303',
            'scores' => $scores,
            'total' => $total,
            'minimum_score' => $minimumScore,
            'status' => $total >= $minimumScore ? 'Diterima' : 'Tidak Diterima',
            'revision' => 'Perbaiki latar belakang masalah pada Bab I dan tambahkan data kuantitatif tentang dampak anomali jaringan dari sumber primer.',
            'reviewer' => 'Bambang Warsuta, M.T.I.',
            'reviewer_role' => 'Ketua Penguji',
        ];

        $this->load->view('views/mahasiswa/sempro/hasil.php', [
            'result' => $result,
            'sessionClosed' => $sessionClosed,
            'currentUser' => Auth::user(),
        ]);
    }
}
