<?php

require_once __DIR__ . '/../config/database.php';

class MahasiswaPenjadwalanModel
{
    private PDO $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function getMahasiswaByUserId(string $userId): ?array
    {
        $stmt = $this->db->prepare('
            SELECT m.id, m.nama_lengkap, m.nim, m.kelas, m.kelompok_id,
                   p.nama_prodi AS prodi
            FROM mahasiswa m
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            WHERE m.user_id = ? AND m.deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Ambil jadwal langsung mahasiswa atau jadwal kelompok yang diikuti mahasiswa.
     * Anggota kelompok hanya menerima jadwal Sempro jika pernah mendaftar sebagai peserta.
     */
    public function getSchedulesForStudent(string $mahasiswaId): array
    {
        $stmt = $this->db->prepare("
            SELECT j.id AS jadwal_id,
                   j.tugas_akhir_id AS jadwal_tugas_akhir_id,
                   j.status AS jadwal_aktif,
                   j.type,
                   j.tanggal,
                   j.waktu_mulai,
                   j.waktu_selesai,
                   ta.judul,
                   ta.status AS status_tugas_akhir,
                   member_ta.id AS mahasiswa_tugas_akhir_id,
                   member_ta.status AS status_mahasiswa,
                   m.kelompok_id,
                   tak.tahun,
                   tak.semester,
                   l.gedung,
                   l.ruangan,
                   l.jenis_pelaksanaan,
                   l.link AS lokasi_link
            FROM mahasiswa m
            JOIN LATERAL (
                SELECT ta.id, ta.status
                FROM tugas_akhir ta
                WHERE ta.mahasiswa_id = m.id
                  AND ta.deleted_at IS NULL
                ORDER BY ta.created_at DESC
                LIMIT 1
            ) member_ta ON TRUE
            LEFT JOIN kelompok k
                   ON k.id = m.kelompok_id
                  AND k.deleted_at IS NULL
            JOIN jadwal j
                  ON j.deleted_at IS NULL
                 AND (j.tugas_akhir_id = member_ta.id OR j.tugas_akhir_id = k.tugas_akhir_id)
            JOIN tugas_akhir ta
                  ON ta.id = j.tugas_akhir_id
                 AND ta.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak
                   ON tak.id = j.tahun_akademik_id
                  AND tak.deleted_at IS NULL
            LEFT JOIN lokasi l
                   ON l.id = j.lokasi_id
                  AND l.deleted_at IS NULL
            WHERE m.id = ?
              AND (
                    (j.type = 'sempro' AND (
                        member_ta.status IN ('seminar_proposal', 'revisi_proposal')
                        OR EXISTS (
                            SELECT 1
                            FROM log_tugas_akhir log_ta
                            WHERE log_ta.tugas_akhir_id = member_ta.id
                              AND log_ta.status_baru = 'seminar_proposal'
                        )
                    ))
                    OR
                    (j.type = 'skripsi' AND (
                        member_ta.status IN ('sidang_skripsi', 'revisi_skripsi', 'lulus', 'tidak_lulus')
                        OR EXISTS (
                            SELECT 1
                            FROM log_tugas_akhir log_ta
                            WHERE log_ta.tugas_akhir_id = member_ta.id
                              AND log_ta.status_baru = 'sidang_skripsi'
                        )
                    ))
              )
            ORDER BY j.tanggal DESC, j.waktu_mulai DESC, j.created_at DESC
        ");
        $stmt->execute([$mahasiswaId]);
        $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        if (!$schedules) {
            return [];
        }

        $taskIds = [];
        foreach ($schedules as $schedule) {
            $taskIds[] = (string) $schedule['jadwal_tugas_akhir_id'];
            $taskIds[] = (string) $schedule['mahasiswa_tugas_akhir_id'];
        }
        $taskIds = array_values(array_unique(array_filter($taskIds)));
        $placeholders = implode(', ', array_fill(0, count($taskIds), '?'));
        $examinerStmt = $this->db->prepare("
            SELECT pg.tugas_akhir_id,
                   pg.kategori,
                   pg.peran,
                   d.id AS dosen_id,
                   d.nama_lengkap,
                   d.gelar_depan,
                   d.gelar_belakang
            FROM penguji pg
            JOIN dosen d ON d.id = pg.dosen_id AND d.deleted_at IS NULL
            WHERE pg.tugas_akhir_id IN ({$placeholders})
              AND pg.deleted_at IS NULL
            ORDER BY CASE WHEN LOWER(pg.peran) LIKE '%ketua%' THEN 0 ELSE 1 END,
                     pg.created_at ASC
        ");
        $examinerStmt->execute($taskIds);
        $examinerRows = $examinerStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $examinersByTask = [];
        foreach ($examinerRows as $examiner) {
            $taskId = (string) $examiner['tugas_akhir_id'];
            $category = strtolower((string) $examiner['kategori']);
            $examinersByTask[$taskId][$category][] = $examiner;
        }

        foreach ($schedules as &$schedule) {
            $type = strtolower((string) $schedule['type']);
            $taskIdsForSchedule = [
                (string) $schedule['jadwal_tugas_akhir_id'],
                (string) $schedule['mahasiswa_tugas_akhir_id'],
            ];
            $seenExaminers = [];
            $schedule['penguji'] = [];

            foreach ($taskIdsForSchedule as $taskId) {
                foreach ($examinersByTask[$taskId][$type] ?? [] as $examiner) {
                    $examinerId = (string) $examiner['dosen_id'];
                    if (isset($seenExaminers[$examinerId])) {
                        continue;
                    }
                    $seenExaminers[$examinerId] = true;
                    $name = trim(
                        (!empty($examiner['gelar_depan']) ? $examiner['gelar_depan'] . ' ' : '')
                        . (string) $examiner['nama_lengkap']
                        . (!empty($examiner['gelar_belakang']) ? ', ' . $examiner['gelar_belakang'] : '')
                    );
                    $schedule['penguji'][] = [
                        'nama' => $name,
                        'peran' => (string) ($examiner['peran'] ?? 'Penguji'),
                    ];
                }
            }
            usort($schedule['penguji'], static function (array $first, array $second): int {
                $firstIsChair = stripos($first['peran'], 'ketua') !== false;
                $secondIsChair = stripos($second['peran'], 'ketua') !== false;
                return (int) $secondIsChair <=> (int) $firstIsChair;
            });

            $schedule['tipe_label'] = $type === 'skripsi' ? 'Sidang Skripsi' : 'Seminar Proposal';
            $schedule['lokasi_label'] = trim((string) ($schedule['gedung'] ?? '') . ' - ' . (string) ($schedule['ruangan'] ?? ''), ' -');
            $schedule['is_group_schedule'] = !empty($schedule['kelompok_id']);
        }
        unset($schedule);

        return $schedules;
    }
}
