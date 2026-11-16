<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';

class PenilaianSempro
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

        if (!Auth::hasRole('dosen')) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }

        $this->load = new Loader();
    }

    /** Pratinjau sesi penilaian; data berikut belum diambil dari jadwal atau database. */
    public function index(): void
    {
        $timezone = new DateTimeZone('Asia/Jakarta');
        $now = new DateTimeImmutable('now', $timezone);
        $scheduledStart = $now->setTime((int) $now->format('H'), (int) $now->format('i'), 0);
        $scheduledEnd = $scheduledStart->modify('+90 minutes');

        $session = [
            'id' => 'JDL-SEM-2026-1102',
            'date' => $scheduledStart->format('Y-m-d'),
            'start' => $scheduledStart->format('H:i'),
            'end' => $scheduledEnd->format('H:i'),
            'room' => 'Ruang A-303',
            'title' => 'Implementasi Machine Learning untuk Deteksi Anomali Jaringan pada Infrastruktur Enterprise',
            'minimum_score' => 400,
            'max_score' => 500,
            'academic_year' => '2025/2026',
            'members' => [
                ['id' => 'MHS-001', 'name' => 'Muhammad Islami Kaffah', 'nim' => '2507411004', 'class' => 'TI - 3A', 'bimbingan_sebelum' => 5, 'scores' => [], 'revision' => ''],
                ['id' => 'MHS-002', 'name' => 'Nadia Putri', 'nim' => '2507411019', 'class' => 'TI - 3A', 'bimbingan_sebelum' => 4, 'scores' => [], 'revision' => ''],
            ],
        ];

        $components = [
            ['id' => 'presentasi', 'name' => 'Presentasi', 'description' => 'Kejelasan penyampaian dan struktur presentasi.'],
            ['id' => 'penguasaan_materi', 'name' => 'Penguasaan Materi', 'description' => 'Pemahaman terhadap topik dan landasan penelitian.'],
            ['id' => 'metodologi', 'name' => 'Metodologi', 'description' => 'Ketepatan metode dan rancangan penelitian.'],
            ['id' => 'tanya_jawab', 'name' => 'Tanya Jawab', 'description' => 'Ketepatan dan kejelasan dalam menjawab pertanyaan.'],
            ['id' => 'kebaruan', 'name' => 'Kontribusi & Kebaruan', 'description' => 'Relevansi kontribusi serta kebaruan proposal.'],
        ];

        // Query parameter ini hanya untuk mencoba state tampilan sebelum integrasi backend.
        $previewRole = strtolower(trim((string) ($_GET['preview_role'] ?? 'ketua')));
        if (!in_array($previewRole, ['ketua', 'penguji', 'mahasiswa'], true)) {
            $previewRole = 'ketua';
        }
        $isChair = $previewRole === 'ketua';
        $isStarted = false;
        $isClosed = false;
        $canStart = $now >= $scheduledStart;

        $this->load->view('views/dosen/penilaian-sempro/index.php', [
            'session' => $session,
            'components' => $components,
            'isChair' => $isChair,
            'isStarted' => $isStarted,
            'isClosed' => $isClosed,
            'canStart' => $canStart,
            'previewRole' => $previewRole,
            'viewDelaySeconds' => 10,
            'currentUser' => Auth::user(),
        ]);
    }

    /** Halaman jadwal statis sebagai titik masuk preview penilaian dosen penguji. */
    public function schedule(): void
    {
        $timezone = new DateTimeZone('Asia/Jakarta');
        $start = new DateTimeImmutable('now', $timezone);
        $end = $start->modify('+90 minutes');

        $this->load->view('views/dosen/penjadwalan-sempro/index.php', [
            'schedules' => [[
                'id' => 'JDL-SEM-2026-1102',
                'date' => $start->format('Y-m-d'),
                'start' => $start->format('H:i'),
                'end' => $end->format('H:i'),
                'room' => 'Ruang A-303',
                'title' => 'Implementasi Machine Learning untuk Deteksi Anomali Jaringan pada Infrastruktur Enterprise',
                'members' => ['Muhammad Islami Kaffah', 'Nadia Putri'],
                'status' => 'Menunggu sesi',
            ]],
            'currentUser' => Auth::user(),
        ]);
    }
}
