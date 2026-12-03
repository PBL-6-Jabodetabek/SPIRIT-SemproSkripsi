<?php

require_once __DIR__ . '/DosenPenjadwalanModel.php';
require_once __DIR__ . '/DosenPenilaianSkripsiModel.php';

/**
 * Model penjadwalan khusus Dosen Penguji Sidang Skripsi (type = 'skripsi').
 */
class DosenPenjadwalanSkripsiModel extends DosenPenjadwalanModel
{
    public const TYPE = 'skripsi';

    private PDO $skripsiDb;
    private DosenPenilaianSkripsiModel $penilaianModel;

    public function __construct()
    {
        parent::__construct();
        global $conn;
        $this->skripsiDb = $conn;
        $this->penilaianModel = new DosenPenilaianSkripsiModel();
    }

    /**
     * Ambil jadwal menguji khusus Sidang Skripsi (aktif maupun yang sudah ditutup dengan hasil),
     * lengkap dengan status sesi penilaian dan hak aksi Ketua Penguji.
     */
    public function getSchedulesForExaminer(string $dosenId): array
    {
        if ($dosenId === '') {
            return [];
        }

        $stmt = $this->skripsiDb->prepare("
            SELECT DISTINCT j.id AS jadwal_id,
                   j.tugas_akhir_id,
                   j.type,
                   j.status AS jadwal_aktif,
                   j.tanggal,
                   j.waktu_mulai,
                   j.waktu_selesai,
                   ta.judul,
                   ta.mahasiswa_id,
                   ta.dosen_pembimbing_id,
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
                   pg.peran AS peran_penguji,
                   (
                       SELECT COUNT(*)
                       FROM penguji pg_prev
                       WHERE pg_prev.tugas_akhir_id = ta.id
                         AND pg_prev.kategori = CAST(j.type AS TEXT)
                         AND pg_prev.deleted_at IS NULL
                         AND LOWER(pg_prev.peran) <> 'pembimbing'
                         AND LOWER(pg_prev.peran) NOT LIKE '%ketua%'
                         AND pg.id IS NOT NULL
                         AND (pg_prev.created_at < pg.created_at OR (pg_prev.created_at = pg.created_at AND pg_prev.id < pg.id))
                   ) AS anggota_order
            FROM jadwal j
            JOIN tugas_akhir ta ON ta.id = j.tugas_akhir_id AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN users u ON u.id = m.user_id AND u.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            LEFT JOIN dosen dp ON dp.id = ta.dosen_pembimbing_id AND dp.deleted_at IS NULL
            LEFT JOIN lokasi l ON l.id = j.lokasi_id AND l.deleted_at IS NULL
            LEFT JOIN penguji pg ON pg.tugas_akhir_id = ta.id
                                AND pg.dosen_id = ?
                                AND pg.kategori = CAST(j.type AS TEXT)
                                AND LOWER(pg.peran) <> 'pembimbing'
                                AND pg.deleted_at IS NULL
            WHERE j.deleted_at IS NULL
              AND j.type = ?
              AND (
                  pg.id IS NOT NULL
                  OR ta.dosen_pembimbing_id = ?
              )
              AND (
                  j.status = TRUE
                  OR EXISTS (
                      SELECT 1
                      FROM log_tugas_akhir lt
                      WHERE lt.tipe = 'skripsi'
                        AND lt.aktivitas IN (?, ?)
                        AND lt.keterangan LIKE '%' || CAST(j.id AS TEXT) || '%'
                  )
              )
            ORDER BY j.status DESC, j.tanggal ASC, j.waktu_mulai ASC
        ");
        $stmt->execute([
            $dosenId,
            self::TYPE,
            $dosenId,
            DosenPenilaianSkripsiModel::EVENT_RESULT_ACCEPTED,
            DosenPenilaianSkripsiModel::EVENT_RESULT_REJECTED,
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

        $timezone = new DateTimeZone(DosenPenilaianSkripsiModel::TIMEZONE);
        $now = new DateTimeImmutable('now', $timezone);

        foreach ($schedules as &$schedule) {
            $jadwalId = (string) $schedule['jadwal_id'];
            $sessionInfo = $sessionMap[$jadwalId] ?? ['status' => 'belum_dimulai', 'started_at' => null, 'closed_at' => null];

            $rawPeran = trim((string) ($schedule['peran_penguji'] ?? ''));
            $isChair = $rawPeran !== '' && str_contains(strtolower($rawPeran), 'ketua');
            $isSupervisor = $rawPeran === '' && (string) ($schedule['dosen_pembimbing_id'] ?? '') === $dosenId;
            if ($isChair) {
                $peranLabel = 'Ketua Penguji';
            } elseif ($isSupervisor) {
                $peranLabel = 'Dosen Pembimbing';
            } else {
                $anggotaNum = (int) ($schedule['anggota_order'] ?? 0) + 2;
                $peranLabel = 'Penguji ' . $anggotaNum;
            }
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
            $schedule['tipe_label'] = 'Sidang Skripsi';
            $schedule['is_chair'] = $isChair;
            $schedule['is_supervisor'] = $isSupervisor;
            $schedule['peran_label'] = $peranLabel;
            $schedule['session_status'] = $sessionStatus;
            $schedule['time_reached'] = $timeReached;
            $schedule['can_start'] = $isChair && $isActive && $sessionStatus === 'belum_dimulai' && $timeReached;
        }
        unset($schedule);

        return $schedules;
    }
}
