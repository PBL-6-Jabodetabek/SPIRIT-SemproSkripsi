<?php

require_once __DIR__ . '/DosenPenjadwalanModel.php';
require_once __DIR__ . '/DosenPenilaianSemproModel.php';

/**
 * Model penjadwalan khusus Dosen Penguji Seminar Proposal (type = 'sempro').
 */
class DosenPenjadwalanSemproModel extends DosenPenjadwalanModel
{
    public const TYPE = 'sempro';

    private PDO $semproDb;
    private DosenPenilaianSemproModel $penilaianModel;

    /**
     * Menginisialisasi koneksi database dan model penilaian seminar proposal.
     */
    public function __construct()
    {
        parent::__construct();
        global $conn;
        $this->semproDb = $conn;
        $this->penilaianModel = new DosenPenilaianSemproModel();
    }

    /**
     * Ambil jadwal menguji khusus Seminar Proposal (aktif maupun yang sudah ditutup dengan hasil),
     * lengkap dengan status sesi penilaian dan hak aksi Ketua Penguji.
     */
    public function getSchedulesForExaminer(string $dosenId): array
    {
        if ($dosenId === '') {
            return [];
        }

        $stmt = $this->semproDb->prepare("
            SELECT DISTINCT j.id AS jadwal_id,
                   j.tugas_akhir_id,
                   j.type,
                   j.status AS jadwal_aktif,
                   j.tanggal,
                   j.waktu_mulai,
                   j.waktu_selesai,
                   ta.judul,
                   ta.mahasiswa_id,
                   m.nama_lengkap,
                   m.nim,
                   m.kelompok_id,
                   p.nama_prodi,
                   dp.nama_lengkap AS pembimbing_nama,
                   dp.gelar_depan AS pembimbing_gelar_depan,
                   dp.gelar_belakang AS pembimbing_gelar_belakang,
                   l.gedung,
                   l.ruangan,
                   l.jenis_pelaksanaan,
                   l.link,
                   pg.peran AS peran_penguji
            FROM jadwal j
            JOIN tugas_akhir ta ON ta.id = j.tugas_akhir_id AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN users u ON u.id = m.user_id AND u.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            LEFT JOIN dosen dp ON dp.id = ta.dosen_pembimbing_id AND dp.deleted_at IS NULL
            LEFT JOIN lokasi l ON l.id = j.lokasi_id AND l.deleted_at IS NULL
            JOIN penguji pg ON pg.tugas_akhir_id = ta.id
                           AND pg.dosen_id = ?
                           AND pg.kategori = CAST(j.type AS TEXT)
                           AND pg.deleted_at IS NULL
            WHERE j.deleted_at IS NULL
              AND j.type = ?
              AND (
                  j.status = TRUE
                  OR j.session_closed IS NOT NULL
                  OR j.final_decision IS NOT NULL
              )
            ORDER BY j.status DESC, j.tanggal ASC, j.waktu_mulai ASC
        ");
        $stmt->execute([
            $dosenId,
            self::TYPE,
        ]);
        $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $jadwalIds = array_map(static fn (array $row): string => (string) $row['jadwal_id'], $schedules);
        $sessionMap = $this->penilaianModel->getSessionStatusesForSchedules($jadwalIds);

        // Gabungkan jadwal yang berasal dari kelompok yang sama menjadi 1 jadwal saja
        $deduped = [];
        foreach ($schedules as $row) {
            $kelompokId = trim((string) ($row['kelompok_id'] ?? ''));
            $jId = (string) $row['jadwal_id'];
            $key = $kelompokId !== '' ? 'grp:' . $kelompokId : 'jadwal:' . $jId;
            $status = (string) ($sessionMap[$jId]['status'] ?? 'belum_dimulai');
            $isRowActive = in_array($row['jadwal_aktif'] ?? null, [true, 1, '1', 't', 'true', 'TRUE'], true);

            if (!isset($deduped[$key])) {
                $deduped[$key] = $row;
            } else {
                $existingActive = in_array($deduped[$key]['jadwal_aktif'] ?? null, [true, 1, '1', 't', 'true', 'TRUE'], true);
                if (!$existingActive && $isRowActive) {
                    $deduped[$key] = $row;
                } elseif ($existingActive === $isRowActive
                    && ($sessionMap[(string) $deduped[$key]['jadwal_id']]['status'] ?? 'belum_dimulai') === 'belum_dimulai'
                    && $status !== 'belum_dimulai'
                ) {
                    $deduped[$key] = $row;
                }
            }
        }
        $schedules = array_values($deduped);

        $timezone = new DateTimeZone(DosenPenilaianSemproModel::TIMEZONE);
        $now = new DateTimeImmutable('now', $timezone);

        foreach ($schedules as &$schedule) {
            $jadwalId = (string) $schedule['jadwal_id'];
            $sessionInfo = $sessionMap[$jadwalId] ?? ['status' => 'belum_dimulai', 'started_at' => null, 'closed_at' => null];

            $isChair = str_contains(strtolower(trim((string) ($schedule['peran_penguji'] ?? ''))), 'ketua');
            $isActive = in_array($schedule['jadwal_aktif'] ?? null, [true, 1, '1', 't', 'true', 'TRUE'], true);

            $startDt = DateTimeImmutable::createFromFormat(
                '!Y-m-d H:i',
                (string) ($schedule['tanggal'] ?? '') . ' ' . (string) ($schedule['waktu_mulai'] ?? '00:00'),
                $timezone
            );
            $timeReached = $startDt instanceof DateTimeImmutable && $now >= $startDt;

            $sessionStatus = (string) $sessionInfo['status'];
            if (!$isActive && $sessionStatus !== 'ditutup') {
                $sessionStatus = 'dibatalkan';
            }

            $schedule['pembimbing'] = $this->formatDosenName(
                $schedule['pembimbing_nama'] ?? null,
                $schedule['pembimbing_gelar_depan'] ?? null,
                $schedule['pembimbing_gelar_belakang'] ?? null
            );
            $schedule['lokasi_label'] = trim((string) ($schedule['gedung'] ?? '') . ' - ' . (string) ($schedule['ruangan'] ?? ''), ' -');
            $schedule['mahasiswa'] = $this->getScheduledStudents($schedule);
            $schedule['tipe_label'] = 'Seminar Proposal';
            $schedule['is_chair'] = $isChair;
            $schedule['peran_label'] = $isChair ? 'Ketua Penguji' : 'Anggota Penguji';
            $schedule['session_status'] = $sessionStatus;
            $schedule['time_reached'] = $timeReached;
            $schedule['can_start'] = $isChair && $isActive && $sessionStatus === 'belum_dimulai' && $timeReached;
        }
        unset($schedule);

        return $schedules;
    }
}
