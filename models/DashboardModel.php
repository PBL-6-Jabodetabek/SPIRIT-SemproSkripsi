<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class DashboardModel
{
    private PDO $db;

    /**
     * Inisialisasi koneksi database untuk model dashboard.
     */
    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Data dashboard untuk role Admin.
     */
    public function getAdminData(): array
    {
        $totalMahasiswa = (int) $this->db->query("
            SELECT COUNT(*)
            FROM mahasiswa m
            JOIN users u ON u.id = m.user_id AND u.deleted_at IS NULL
            WHERE m.deleted_at IS NULL
        ")->fetchColumn();

        $totalPenguji = (int) $this->db->query("
            SELECT COUNT(DISTINCT p.dosen_id)
            FROM penguji p
            JOIN dosen d ON d.id = p.dosen_id AND d.deleted_at IS NULL
            WHERE p.deleted_at IS NULL
        ")->fetchColumn();

        $menungguVerifikasi = (int) $this->db->query("
            SELECT COUNT(*)
            FROM tugas_akhir ta
            WHERE ta.deleted_at IS NULL
              AND (
                  ta.status IN ('pengajuan_judul', 'pengajuan_seminar')
                  OR (
                      ta.status = 'seminar_proposal'
                      AND NOT EXISTS (
                          SELECT 1 FROM jadwal j
                          WHERE j.tugas_akhir_id = ta.id AND j.type = 'sempro' AND j.status = TRUE AND j.deleted_at IS NULL
                      )
                  )
                  OR (
                      ta.status = 'sidang_skripsi'
                      AND NOT EXISTS (
                          SELECT 1 FROM jadwal j
                          WHERE j.tugas_akhir_id = ta.id AND j.type = 'skripsi' AND j.status = TRUE AND j.deleted_at IS NULL
                      )
                  )
              )
        ")->fetchColumn();

        $totalJadwal = (int) $this->db->query("
            SELECT COUNT(*)
            FROM jadwal j
            WHERE j.deleted_at IS NULL
              AND j.status = TRUE
        ")->fetchColumn();

        $recentRows = $this->db->query("
            SELECT ta.id,
                   ta.judul,
                   ta.status,
                   ta.updated_at,
                   m.nama_lengkap,
                   m.nim
            FROM tugas_akhir ta
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            WHERE ta.deleted_at IS NULL
              AND ta.status IN ('pengajuan_seminar', 'seminar_proposal', 'revisi_proposal', 'bimbingan_skripsi', 'sidang_skripsi', 'revisi_skripsi')
            ORDER BY COALESCE(ta.updated_at, ta.created_at) DESC
            LIMIT 5
        ")->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $recentRegistrations = [];
        foreach ($recentRows as $r) {
            $status = (string) ($r['status'] ?? '');
            $isSkripsi = in_array($status, ['bimbingan_skripsi', 'sidang_skripsi', 'revisi_skripsi'], true);
            $recentRegistrations[] = [
                'id'           => (string) $r['id'],
                'nama'         => (string) $r['nama_lengkap'],
                'nim'          => (string) $r['nim'],
                'judul'        => (string) $r['judul'],
                'jenis'        => $isSkripsi ? 'Skripsi' : 'Sempro',
                'status_label' => $this->formatStageLabel($status),
                'is_approved'  => in_array($status, ['seminar_proposal', 'revisi_proposal', 'sidang_skripsi', 'revisi_skripsi'], true),
                'detail_url'   => BASE_URL . ($isSkripsi ? '/admin/skripsi/pendaftaran/' : '/admin/sempro/pendaftaran/') . rawurlencode((string) $r['id']),
            ];
        }

        $scheduleRows = $this->db->query("
            SELECT j.id,
                   j.type,
                   j.tanggal,
                   j.waktu_mulai,
                   j.waktu_selesai,
                   m.nama_lengkap AS mahasiswa_nama,
                   l.gedung,
                   l.ruangan,
                   l.jenis_pelaksanaan,
                   (
                       SELECT TRIM(CONCAT_WS(' ', d.gelar_depan, d.nama_lengkap, NULLIF(d.gelar_belakang, '')))
                       FROM penguji pg
                       JOIN dosen d ON d.id = pg.dosen_id AND d.deleted_at IS NULL
                       WHERE pg.tugas_akhir_id = j.tugas_akhir_id
                         AND pg.kategori::text = j.type::text
                         AND pg.deleted_at IS NULL
                       ORDER BY CASE WHEN LOWER(pg.peran) LIKE '%ketua%' THEN 0 ELSE 1 END, pg.created_at ASC
                       LIMIT 1
                   ) AS ketua_penguji
            FROM jadwal j
            JOIN tugas_akhir ta ON ta.id = j.tugas_akhir_id AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN lokasi l ON l.id = j.lokasi_id AND l.deleted_at IS NULL
            WHERE j.deleted_at IS NULL
              AND j.status = TRUE
              AND j.tanggal >= CURRENT_DATE
            ORDER BY j.tanggal ASC, j.waktu_mulai ASC
            LIMIT 4
        ")->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $upcomingSchedules = [];
        foreach ($scheduleRows as $s) {
            $upcomingSchedules[] = [
                'tanggal'  => !empty($s['tanggal']) ? date('d M Y', strtotime((string) $s['tanggal'])) : '-',
                'waktu'    => substr((string) ($s['waktu_mulai'] ?? ''), 0, 5) . ' - ' . substr((string) ($s['waktu_selesai'] ?? ''), 0, 5) . ' WIB',
                'lokasi'   => $this->formatLocation($s),
                'nama'     => (string) ($s['mahasiswa_nama'] ?? '-'),
                'penguji'  => trim((string) ($s['ketua_penguji'] ?? '')) !== '' ? (string) $s['ketua_penguji'] : 'Belum ditentukan',
                'tipe'     => ($s['type'] ?? '') === 'skripsi' ? 'Skripsi' : 'Sempro',
                'is_today' => ((string) ($s['tanggal'] ?? '')) === date('Y-m-d'),
            ];
        }

        return [
            'stats' => [
                'total_mahasiswa'     => $totalMahasiswa,
                'dosen_penguji'       => $totalPenguji,
                'menunggu_verifikasi' => $menungguVerifikasi,
                'jadwal_sidang'       => $totalJadwal,
            ],
            'recent_registrations' => $recentRegistrations,
            'upcoming_schedules'   => $upcomingSchedules,
        ];
    }

    /**
     * Data dashboard untuk role Dosen.
     */
    public function getDosenData(string $userId): array
    {
        $dosenId = null;
        if (Uuid::isValid($userId)) {
            $dStmt = $this->db->prepare('SELECT id FROM dosen WHERE user_id = ? AND deleted_at IS NULL LIMIT 1');
            $dStmt->execute([$userId]);
            $val = $dStmt->fetchColumn();
            if ($val !== false) {
                $dosenId = (string) $val;
            }
        }

        if ($dosenId === null) {
            return [
                'stats' => [
                    'total_bimbingan'     => 0,
                    'log_menunggu_review' => 0,
                    'jadwal_menguji'      => 0,
                    'mahasiswa_selesai'   => 0,
                ],
                'recent_logs'        => [],
                'upcoming_schedules' => [],
            ];
        }

        $totalBimStmt = $this->db->prepare("
            SELECT COUNT(DISTINCT ta.id)
            FROM tugas_akhir ta
            WHERE ta.dosen_pembimbing_id = ?
              AND ta.deleted_at IS NULL
              AND ta.status NOT IN ('lulus', 'tidak_lulus')
        ");
        $totalBimStmt->execute([$dosenId]);
        $totalBimbingan = (int) $totalBimStmt->fetchColumn();

        $pendingLogStmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM bimbingan b
            JOIN pembimbing p ON p.id = b.pembimbing_id AND p.deleted_at IS NULL
            WHERE p.dosen_id = ?
              AND b.status = 'pending'
              AND b.deleted_at IS NULL
        ");
        $pendingLogStmt->execute([$dosenId]);
        $pendingLogs = (int) $pendingLogStmt->fetchColumn();

        $jadwalCountStmt = $this->db->prepare("
            SELECT COUNT(DISTINCT j.id)
            FROM jadwal j
            JOIN penguji pg ON pg.tugas_akhir_id = j.tugas_akhir_id
                           AND pg.kategori::text = j.type::text
                           AND pg.deleted_at IS NULL
            WHERE pg.dosen_id = ?
              AND j.status = TRUE
              AND j.deleted_at IS NULL
        ");
        $jadwalCountStmt->execute([$dosenId]);
        $jadwalMenguji = (int) $jadwalCountStmt->fetchColumn();

        $doneStmt = $this->db->prepare("
            SELECT COUNT(DISTINCT ta.id)
            FROM tugas_akhir ta
            WHERE ta.dosen_pembimbing_id = ?
              AND ta.status = 'lulus'
              AND ta.deleted_at IS NULL
        ");
        $doneStmt->execute([$dosenId]);
        $mahasiswaSelesai = (int) $doneStmt->fetchColumn();

        $logsStmt = $this->db->prepare("
            SELECT b.id,
                   b.tipe,
                   b.status,
                   b.tujuan,
                   m.nama_lengkap,
                   m.nim
            FROM bimbingan b
            JOIN pembimbing p ON p.id = b.pembimbing_id AND p.deleted_at IS NULL
            JOIN tugas_akhir ta ON ta.id = b.tugas_akhir_id AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            WHERE p.dosen_id = ?
              AND b.deleted_at IS NULL
            ORDER BY CASE WHEN b.status = 'pending' THEN 0 ELSE 1 END, b.created_at DESC
            LIMIT 5
        ");
        $logsStmt->execute([$dosenId]);
        $recentLogs = [];
        foreach ($logsStmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $log) {
            $tipe = (string) ($log['tipe'] ?? 'sempro');
            $st = (string) ($log['status'] ?? 'pending');
            $recentLogs[] = [
                'id'         => (string) $log['id'],
                'nama'       => (string) $log['nama_lengkap'],
                'nim'        => (string) $log['nim'],
                'tujuan'     => (string) ($log['tujuan'] ?? '-'),
                'tipe'       => $tipe,
                'status'     => $st,
                'detail_url' => BASE_URL . ($tipe === 'skripsi' ? '/dosen/skripsi/bimbingan/' : '/dosen/sempro/bimbingan/') . rawurlencode((string) $log['id']),
            ];
        }

        $schedStmt = $this->db->prepare("
            SELECT DISTINCT ON (j.id)
                   j.id,
                   j.type,
                   j.tanggal,
                   j.waktu_mulai,
                   j.waktu_selesai,
                   m.nama_lengkap AS mahasiswa_nama,
                   pg.peran,
                   l.gedung,
                   l.ruangan,
                   l.jenis_pelaksanaan
            FROM jadwal j
            JOIN tugas_akhir ta ON ta.id = j.tugas_akhir_id AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            JOIN penguji pg ON pg.tugas_akhir_id = j.tugas_akhir_id
                           AND pg.kategori::text = j.type::text
                           AND pg.deleted_at IS NULL
            LEFT JOIN lokasi l ON l.id = j.lokasi_id AND l.deleted_at IS NULL
            WHERE pg.dosen_id = ?
              AND j.status = TRUE
              AND j.deleted_at IS NULL
              AND j.tanggal >= CURRENT_DATE
            ORDER BY j.id, j.tanggal ASC, j.waktu_mulai ASC
        ");
        $schedStmt->execute([$dosenId]);
        $schedRows = $schedStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        usort($schedRows, static fn (array $a, array $b): int => strcmp(
            ($a['tanggal'] ?? '') . ($a['waktu_mulai'] ?? ''),
            ($b['tanggal'] ?? '') . ($b['waktu_mulai'] ?? '')
        ));
        $schedRows = array_slice($schedRows, 0, 4);

        $upcomingSchedules = [];
        foreach ($schedRows as $s) {
            $upcomingSchedules[] = [
                'tanggal' => !empty($s['tanggal']) ? date('d M Y', strtotime((string) $s['tanggal'])) : '-',
                'waktu'   => substr((string) ($s['waktu_mulai'] ?? ''), 0, 5) . ' - ' . substr((string) ($s['waktu_selesai'] ?? ''), 0, 5) . ' WIB',
                'lokasi'  => $this->formatLocation($s),
                'nama'    => (string) ($s['mahasiswa_nama'] ?? '-'),
                'peran'   => (string) ($s['peran'] ?? 'Penguji'),
                'tipe'    => ($s['type'] ?? '') === 'skripsi' ? 'Skripsi' : 'Sempro',
            ];
        }

        return [
            'stats' => [
                'total_bimbingan'     => $totalBimbingan,
                'log_menunggu_review' => $pendingLogs,
                'jadwal_menguji'      => $jadwalMenguji,
                'mahasiswa_selesai'   => $mahasiswaSelesai,
            ],
            'recent_logs'        => $recentLogs,
            'upcoming_schedules' => $upcomingSchedules,
        ];
    }

    /**
     * Data dashboard untuk role Mahasiswa.
     */
    public function getMahasiswaData(string $userId): array
    {
        $ta = null;
        if (Uuid::isValid($userId)) {
            $stmt = $this->db->prepare("
                SELECT ta.id AS tugas_akhir_id,
                       ta.judul,
                       ta.status,
                       m.id AS mahasiswa_id,
                       m.kelompok_id
                FROM mahasiswa m
                LEFT JOIN tugas_akhir ta ON ta.mahasiswa_id = m.id AND ta.deleted_at IS NULL
                WHERE m.user_id = ? AND m.deleted_at IS NULL
                ORDER BY ta.created_at DESC
                LIMIT 1
            ");
            $stmt->execute([$userId]);
            $ta = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        }

        $status = (string) ($ta['status'] ?? '');
        $progressMap = [
            ''                   => 0,
            'pengajuan_judul'    => 15,
            'bimbingan_proposal' => 30,
            'pengajuan_seminar'  => 40,
            'seminar_ditolak'    => 35,
            'seminar_proposal'   => 50,
            'revisi_proposal'    => 60,
            'bimbingan_skripsi'  => 75,
            'sidang_skripsi'     => 88,
            'revisi_skripsi'     => 94,
            'lulus'              => 100,
            'tidak_lulus'        => 75,
        ];
        $progress = $progressMap[$status] ?? 0;
        $stageLabel = $status !== '' ? $this->formatStageLabel($status) : 'Belum Mengajukan Judul';

        $stageOrder = [
            'pengajuan_judul'    => 1,
            'bimbingan_proposal' => 2,
            'pengajuan_seminar'  => 2,
            'seminar_ditolak'    => 2,
            'seminar_proposal'   => 3,
            'revisi_proposal'    => 4,
            'bimbingan_skripsi'  => 5,
            'sidang_skripsi'     => 6,
            'revisi_skripsi'     => 7,
            'lulus'              => 8,
            'tidak_lulus'        => 5,
        ];
        $ord = $stageOrder[$status] ?? 0;

        $milestones = [
            [
                'label' => 'Pengajuan Judul',
                'state' => $ord >= 2 ? 'selesai' : ($ord === 1 ? 'berjalan' : 'belum'),
                'badge' => $ord >= 2 ? 'Disetujui' : ($ord === 1 ? 'Menunggu' : 'Belum'),
            ],
            [
                'label' => 'Bimbingan & Seminar Proposal',
                'state' => $ord >= 5 ? 'selesai' : ($ord >= 2 ? 'berjalan' : 'belum'),
                'badge' => $ord >= 5 ? 'Lulus' : ($ord >= 2 ? $this->formatStageLabel($status) : 'Belum'),
            ],
            [
                'label' => 'Bimbingan Skripsi',
                'state' => $ord >= 6 ? 'selesai' : ($ord === 5 ? 'berjalan' : 'belum'),
                'badge' => $ord >= 6 ? 'Selesai' : ($ord === 5 ? 'Berjalan' : 'Belum'),
            ],
            [
                'label' => 'Sidang & Revisi Skripsi',
                'state' => $ord >= 8 ? 'selesai' : ($ord >= 6 ? 'berjalan' : 'belum'),
                'badge' => $ord >= 8 ? 'Lulus' : ($ord >= 6 ? $this->formatStageLabel($status) : 'Belum'),
            ],
        ];

        $upcomingSchedule = null;
        $recentActivities = [];
        $taId = (string) ($ta['tugas_akhir_id'] ?? '');
        $kelompokId = !empty($ta['kelompok_id']) ? (string) $ta['kelompok_id'] : null;

        if ($taId !== '' && Uuid::isValid($taId)) {
            $schedSql = "
                SELECT j.id,
                       j.tugas_akhir_id,
                       j.type,
                       j.tanggal,
                       j.waktu_mulai,
                       j.waktu_selesai,
                       l.gedung,
                       l.ruangan,
                       l.jenis_pelaksanaan,
                       l.link
                FROM jadwal j
                JOIN tugas_akhir ta ON ta.id = j.tugas_akhir_id AND ta.deleted_at IS NULL
                JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
                LEFT JOIN lokasi l ON l.id = j.lokasi_id AND l.deleted_at IS NULL
                WHERE j.deleted_at IS NULL
                  AND j.status = TRUE
                  AND j.tanggal >= CURRENT_DATE
                  AND (
                      j.tugas_akhir_id = ?
                      " . ($kelompokId !== null && Uuid::isValid($kelompokId) ? ' OR m.kelompok_id = ?' : '') . "
                  )
                ORDER BY CASE WHEN j.tugas_akhir_id = ? THEN 0 ELSE 1 END, j.tanggal ASC, j.waktu_mulai ASC
                LIMIT 1
            ";
            $schedParams = [$taId];
            if ($kelompokId !== null && Uuid::isValid($kelompokId)) {
                $schedParams[] = $kelompokId;
            }
            $schedParams[] = $taId;

            $schedStmt = $this->db->prepare($schedSql);
            $schedStmt->execute($schedParams);
            $sched = $schedStmt->fetch(PDO::FETCH_ASSOC);

            if ($sched) {
                $pgStmt = $this->db->prepare("
                    SELECT d.nama_lengkap, d.gelar_depan, d.gelar_belakang, pg.peran
                    FROM penguji pg
                    JOIN dosen d ON d.id = pg.dosen_id AND d.deleted_at IS NULL
                    WHERE pg.tugas_akhir_id = ?
                      AND pg.kategori::text = ?
                      AND pg.deleted_at IS NULL
                    ORDER BY CASE WHEN LOWER(pg.peran) LIKE '%ketua%' THEN 0 ELSE 1 END, pg.created_at ASC
                ");
                $pgStmt->execute([(string) $sched['tugas_akhir_id'], (string) $sched['type']]);
                $examiners = [];
                foreach ($pgStmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $pg) {
                    $name = trim(
                        (!empty($pg['gelar_depan']) ? trim((string) $pg['gelar_depan']) . ' ' : '')
                        . trim((string) $pg['nama_lengkap'])
                        . (!empty($pg['gelar_belakang']) ? ', ' . trim((string) $pg['gelar_belakang']) : '')
                    );
                    $examiners[] = $name;
                }

                $upcomingSchedule = [
                    'tahap'     => ($sched['type'] ?? '') === 'skripsi' ? 'Sidang Skripsi' : 'Seminar Proposal',
                    'lokasi'    => $this->formatLocation($sched),
                    'tanggal'   => !empty($sched['tanggal']) ? date('d-m-Y', strtotime((string) $sched['tanggal'])) . ', ' . substr((string) ($sched['waktu_mulai'] ?? ''), 0, 5) . ' WIB' : '-',
                    'examiners' => $examiners,
                ];
            }

            $actStmt = $this->db->prepare("
                SELECT aktivitas, status_baru, created_at
                FROM (
                    SELECT DISTINCT ON (aktivitas, status_baru, date_trunc('minute', created_at))
                           aktivitas, status_baru, created_at
                    FROM log_tugas_akhir
                    WHERE tugas_akhir_id = ?
                    ORDER BY aktivitas, status_baru, date_trunc('minute', created_at) DESC, created_at DESC
                ) AS deduped_recent_activities
                ORDER BY created_at DESC
                LIMIT 5
            ");
            $actStmt->execute([$taId]);
            foreach ($actStmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $act) {
                $recentActivities[] = [
                    'waktu'     => !empty($act['created_at']) ? date('H:i | d M Y', strtotime((string) $act['created_at'])) : '-',
                    'aktivitas' => (string) ($act['aktivitas'] ?? '-'),
                    'status'    => $this->formatStageLabel((string) ($act['status_baru'] ?? '')),
                ];
            }
        }

        return [
            'progress_percent'  => $progress,
            'stage_label'       => $stageLabel,
            'milestones'        => $milestones,
            'upcoming_schedule' => $upcomingSchedule,
            'recent_activities' => $recentActivities,
        ];
    }

    private function formatStageLabel(string $status): string
    {
        return match ($status) {
            'pengajuan_judul'    => 'Pengajuan Judul',
            'bimbingan_proposal' => 'Bimbingan Proposal',
            'pengajuan_seminar'  => 'Pengajuan Seminar',
            'seminar_ditolak'    => 'Seminar Ditolak',
            'seminar_proposal'   => 'Seminar Proposal',
            'revisi_proposal'    => 'Revisi Proposal',
            'bimbingan_skripsi'  => 'Bimbingan Skripsi',
            'sidang_skripsi'     => 'Sidang Skripsi',
            'revisi_skripsi'     => 'Revisi Skripsi',
            'lulus'              => 'Lulus',
            'tidak_lulus'        => 'Tidak Lulus',
            default              => ucwords(str_replace('_', ' ', $status)),
        };
    }

    private function formatLocation(array $row): string
    {
        $jenis = strtolower((string) ($row['jenis_pelaksanaan'] ?? ''));
        $gedung = trim((string) ($row['gedung'] ?? ''));
        $ruangan = trim((string) ($row['ruangan'] ?? ''));
        if ($gedung !== '' || $ruangan !== '') {
            return trim($gedung . ' - ' . $ruangan, ' -');
        }
        return $jenis === 'daring' ? 'Daring (Online)' : '-';
    }
}
