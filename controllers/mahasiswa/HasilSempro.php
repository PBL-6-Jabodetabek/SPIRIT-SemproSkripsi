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
        $minimumScore = 400;
        $sessionClosed = (($_GET['preview_status'] ?? 'ditutup') === 'ditutup');
        $members = [
            [
                'id' => 'MHS-001', 'storage_index' => '0', 'student' => 'Muhammad Islami Kaffah', 'nim' => '2507411004',
                'class' => 'TI - 3A', 'guidance_before' => 5,
                'scores' => [
                    ['name' => 'Presentasi', 'score' => 85], ['name' => 'Penguasaan Materi', 'score' => 85],
                    ['name' => 'Metodologi', 'score' => 75], ['name' => 'Tanya Jawab', 'score' => 80],
                    ['name' => 'Kontribusi & Kebaruan', 'score' => 85],
                ],
                'revision' => 'Perbaiki latar belakang masalah pada Bab I dan tambahkan data kuantitatif tentang dampak anomali jaringan dari sumber primer.',
            ],
            [
                'id' => 'MHS-002', 'storage_index' => '1', 'student' => 'Nadia Putri', 'nim' => '2507411019',
                'class' => 'TI - 3A', 'guidance_before' => 4,
                'scores' => [
                    ['name' => 'Presentasi', 'score' => 70], ['name' => 'Penguasaan Materi', 'score' => 75],
                    ['name' => 'Metodologi', 'score' => 75], ['name' => 'Tanya Jawab', 'score' => 80],
                    ['name' => 'Kontribusi & Kebaruan', 'score' => 75],
                ],
                'revision' => '',
            ],
        ];

        $members = array_map(static function (array $member) use ($minimumScore): array {
            $member['total'] = array_sum(array_column($member['scores'], 'score'));
            $member['minimum_score'] = $minimumScore;
            $member['status'] = $member['total'] >= $minimumScore ? 'Diterima' : 'Tidak Diterima';
            $member['reviewer'] = 'Bambang Warsuta, M.T.I.';
            $member['reviewer_role'] = 'Ketua Penguji';
            return $member;
        }, $members);

        $selectedId = trim((string) ($_GET['mahasiswa'] ?? 'MHS-001'));
        $result = $members[0];
        foreach ($members as $member) {
            if ($member['id'] === $selectedId) {
                $result = $member;
                break;
            }
        }
        $result['academic_year'] = '2025/2026';
        $result['topic'] = 'Implementasi Machine Learning untuk Deteksi Anomali Jaringan pada Infrastruktur Enterprise';
        $result['date'] = '2 November 2026';
        $result['time'] = '09.00 WIB';
        $result['location'] = 'Ruang A-303';

        $this->load->view('views/mahasiswa/sempro/hasil.php', [
            'result' => $result,
            'members' => $members,
            'selectedMemberId' => $result['id'],
            'sessionId' => 'JDL-SEM-2026-1102',
            'sessionClosed' => $sessionClosed,
            'currentUser' => Auth::user(),
        ]);
    }
}
