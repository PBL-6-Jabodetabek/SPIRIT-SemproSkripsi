<?php

require_once __DIR__ . '/../config/database.php';

class DosenPenjadwalanModel
{
    private PDO $db;

    /**
     * Menginisialisasi koneksi database untuk model penjadwalan dosen penguji.
     */
    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Mengambil ID dosen berdasarkan ID akun pengguna yang aktif.
     *
     * @param string $userId ID pengguna.
     * @return string|null ID dosen jika ditemukan, atau null jika tidak ditemukan.
     */
    public function dosenIdForUser(string $userId): ?string
    {
        $stmt = $this->db->prepare('SELECT id FROM dosen WHERE user_id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$userId]);
        $id = $stmt->fetchColumn();

        return $id ? (string) $id : null;
    }

    /**
     * Mengambil seluruh jadwal menguji aktif (seminar proposal dan sidang skripsi) untuk dosen penguji,
     * lengkap dengan informasi pembimbing, lokasi, mahasiswa, dan label tipe jadwal.
     *
     * @param string $dosenId ID dosen penguji.
     * @return array Daftar jadwal menguji yang terurut berdasarkan tanggal dan waktu mulai.
     */
    public function getSchedulesForExaminer(string $dosenId): array
    {
        if ($dosenId === '') {
            return [];
        }

        $stmt = $this->db->prepare("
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
              AND j.status = TRUE
            ORDER BY j.tanggal ASC, j.waktu_mulai ASC
        ");
        $stmt->execute([$dosenId]);
        $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($schedules as &$schedule) {
            $schedule['pembimbing'] = $this->formatDosenName(
                $schedule['pembimbing_nama'] ?? null,
                $schedule['pembimbing_gelar_depan'] ?? null,
                $schedule['pembimbing_gelar_belakang'] ?? null
            );
            $schedule['lokasi_label'] = trim((string) ($schedule['gedung'] ?? '') . ' - ' . (string) ($schedule['ruangan'] ?? ''), ' -');
            $schedule['mahasiswa'] = $this->getScheduledStudents($schedule);
            $schedule['tipe_label'] = ($schedule['type'] ?? '') === 'skripsi' ? 'Sidang Skripsi' : 'Seminar Proposal';
        }
        unset($schedule);

        return $schedules;
    }

    /**
     * Mengambil daftar jadwal menguji aktif untuk dosen penguji berdasarkan tipe jadwal tertentu.
     *
     * @param string $dosenId ID dosen penguji.
     * @param string $type Tipe jadwal (misalnya 'sempro' atau 'skripsi').
     * @return array Daftar jadwal menguji sesuai tipe yang diminta.
     */
    public function getSchedulesForExaminerByType(string $dosenId, string $type): array
    {
        if ($dosenId === '') {
            return [];
        }

        $stmt = $this->db->prepare("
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
              AND j.status = TRUE
              AND j.type = ?
            ORDER BY j.tanggal ASC, j.waktu_mulai ASC
        ");
        $stmt->execute([$dosenId, $type]);
        $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($schedules as &$schedule) {
            $schedule['pembimbing'] = $this->formatDosenName(
                $schedule['pembimbing_nama'] ?? null,
                $schedule['pembimbing_gelar_depan'] ?? null,
                $schedule['pembimbing_gelar_belakang'] ?? null
            );
            $schedule['lokasi_label'] = trim((string) ($schedule['gedung'] ?? '') . ' - ' . (string) ($schedule['ruangan'] ?? ''), ' -');
            $schedule['mahasiswa'] = $this->getScheduledStudents($schedule);
            $schedule['tipe_label'] = ($schedule['type'] ?? '') === 'skripsi' ? 'Sidang Skripsi' : 'Seminar Proposal';
        }
        unset($schedule);

        return $schedules;
    }

    protected function getScheduledStudents(array $schedule): array
    {
        $studentSql = "
            SELECT m.id AS mahasiswa_id, m.nama_lengkap, m.nim, u.email,
                   p.nama_prodi, ta.id AS tugas_akhir_id, ta.status
            FROM mahasiswa m
            JOIN tugas_akhir ta ON ta.mahasiswa_id = m.id AND ta.deleted_at IS NULL
            LEFT JOIN users u ON u.id = m.user_id AND u.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            WHERE m.deleted_at IS NULL
        ";

        if (!empty($schedule['kelompok_id'])) {
            $studentSql .= ' AND m.kelompok_id = ?';
            $params = [(string) $schedule['kelompok_id']];
        } else {
            $studentSql .= ' AND m.id = ?';
            $params = [(string) $schedule['mahasiswa_id']];
        }

        $studentSql .= ' ORDER BY m.nama_lengkap ASC, ta.created_at DESC';
        $stmt = $this->db->prepare($studentSql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // Only include group members whose task history/status shows registration
        // for the scheduled presentation. The schedule owner always appears.
        $membersById = [];
        foreach ($rows as $row) {
            $id = (string) $row['mahasiswa_id'];
            if (!isset($membersById[$id])) {
                $membersById[$id] = $row;
            }
        }

        if (!empty($schedule['kelompok_id'])) {
            $registered = $this->registeredGroupMemberIds(array_column($rows, 'tugas_akhir_id'), (string) $schedule['type']);
            $ownerId = (string) $schedule['mahasiswa_id'];
            $membersById = array_filter($membersById, static function (array $member) use ($registered, $ownerId): bool {
                return (string) $member['mahasiswa_id'] === $ownerId || isset($registered[(string) $member['tugas_akhir_id']]);
            });
        }

        return array_values(array_map(static function (array $member): array {
            return [
                'nama' => (string) $member['nama_lengkap'],
                'nim' => (string) $member['nim'],
                'email' => (string) ($member['email'] ?? ''),
                'prodi' => (string) ($member['nama_prodi'] ?? '-'),
            ];
        }, $membersById));
    }

    protected function registeredGroupMemberIds(array $taskIds, string $type): array
    {
        $taskIds = array_values(array_unique(array_filter(array_map('strval', $taskIds))));
        if (!$taskIds) {
            return [];
        }

        $regCol = $type === 'skripsi' ? 'ta.skripsi_registered_at' : 'ta.sempro_registered_at';
        $placeholders = implode(', ', array_fill(0, count($taskIds), '?'));
        $stmt = $this->db->prepare("
            SELECT ta.id
            FROM tugas_akhir ta
            WHERE ta.id IN ({$placeholders})
              AND (
                CAST(ta.status AS TEXT) IN (?, ?, ?, ?)
                OR {$regCol} IS NOT NULL
              )
        ");
        $statuses = $type === 'skripsi'
            ? ['sidang_skripsi', 'revisi_skripsi', 'lulus', 'tidak_lulus']
            : ['seminar_proposal', 'revisi_proposal', 'seminar_ditolak', 'seminar_proposal'];
        $stmt->execute(array_merge($taskIds, $statuses));

        return array_fill_keys(array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []), true);
    }

    protected function formatDosenName(?string $name, ?string $prefix, ?string $suffix): string
    {
        if (!$name) {
            return '-';
        }

        return trim((($prefix !== null && $prefix !== '') ? $prefix . ' ' : '') . $name . (($suffix !== null && $suffix !== '') ? ', ' . $suffix : ''));
    }
}
