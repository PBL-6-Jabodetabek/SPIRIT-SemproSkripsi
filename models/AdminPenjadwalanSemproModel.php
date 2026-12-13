<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/LogTugasAkhirModel.php';

use Ramsey\Uuid\Uuid;

/**
 * Model penjadwalan khusus Seminar Proposal (type = 'sempro').
 */
class AdminPenjadwalanSemproModel
{
    private PDO $db;

    public const TYPE = 'sempro';
    public const VALID_TYPES = ['sempro', 'skripsi'];

    /**
     * Inisialisasi koneksi database pada model penjadwalan seminar proposal admin.
     */
    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Ambil tahun akademik aktif untuk tampilan header.
     */
    public function getActiveTahunAkademik(): ?array
    {
        $stmt = $this->db->query('
            SELECT id, tahun, semester
            FROM tahun_akademik
            WHERE deleted_at IS NULL
            ORDER BY is_active DESC, created_at DESC
            LIMIT 1
        ');
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Mengambil daftar dosen aktif beserta kuota dan jumlah bimbingan terpakai untuk opsi pilihan.
     *
     * @return array<int, array<string, mixed>> Daftar opsi dosen aktif.
     */
    public function getDosenOptions(): array
    {
        $stmt = $this->db->query("
            SELECT d.id,
                   d.nama_lengkap,
                   d.gelar_depan,
                   d.gelar_belakang,
                   d.nidn,
                   d.nip,
                   COALESCE((
                       SELECT ta_cfg.kuota_bimbingan_dosen
                       FROM tahun_akademik ta_cfg
                       WHERE ta_cfg.is_active = TRUE AND ta_cfg.deleted_at IS NULL
                       ORDER BY ta_cfg.updated_at DESC
                       LIMIT 1
                   ), 0) AS kuota_bimbingan,
                   (
                       SELECT COUNT(DISTINCT b_used.mahasiswa_id)
                       FROM (
                           SELECT ta.mahasiswa_id
                           FROM tugas_akhir ta
                           WHERE ta.dosen_pembimbing_id = d.id
                             AND ta.deleted_at IS NULL
                             AND ta.status NOT IN ('lulus', 'tidak_lulus')
                           UNION
                           SELECT m_grp.id AS mahasiswa_id
                           FROM tugas_akhir ta
                           JOIN kelompok k ON k.tugas_akhir_id = ta.id AND k.deleted_at IS NULL
                           JOIN mahasiswa m_grp ON m_grp.kelompok_id = k.id AND m_grp.deleted_at IS NULL
                           WHERE ta.dosen_pembimbing_id = d.id
                             AND ta.deleted_at IS NULL
                             AND ta.status NOT IN ('lulus', 'tidak_lulus')
                           UNION
                           SELECT p.mahasiswa_id
                           FROM pembimbing p
                           JOIN mahasiswa m_p ON m_p.id = p.mahasiswa_id AND m_p.deleted_at IS NULL
                           WHERE p.dosen_id = d.id
                             AND p.deleted_at IS NULL
                             AND NOT EXISTS (
                                 SELECT 1 FROM tugas_akhir ta_done
                                 WHERE ta_done.mahasiswa_id = p.mahasiswa_id
                                   AND ta_done.deleted_at IS NULL
                                   AND ta_done.status IN ('lulus', 'tidak_lulus')
                             )
                       ) AS b_used
                   ) AS bimbingan_terpakai,
                   (
                       SELECT COUNT(DISTINCT pg.tugas_akhir_id)
                       FROM penguji pg
                       JOIN tugas_akhir ta_pg ON ta_pg.id = pg.tugas_akhir_id
                         AND ta_pg.deleted_at IS NULL
                         AND ta_pg.status NOT IN ('lulus', 'tidak_lulus')
                       WHERE pg.dosen_id = d.id
                         AND pg.kategori = 'sempro'
                         AND pg.deleted_at IS NULL
                   ) AS penguji_terpakai
            FROM dosen d
            JOIN users u ON u.id = d.user_id AND u.deleted_at IS NULL AND u.is_active = TRUE
            WHERE d.deleted_at IS NULL
            ORDER BY d.nama_lengkap ASC
        ");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return array_map(fn (array $row): array => [
            'id'                 => (string) $row['id'],
            'nama'               => $this->formatDosenName($row['nama_lengkap'] ?? null, $row['gelar_depan'] ?? null, $row['gelar_belakang'] ?? null),
            'nidn'               => (string) ($row['nidn'] ?? ''),
            'nip'                => (string) ($row['nip'] ?? ''),
            'kuota_bimbingan'    => (int) ($row['kuota_bimbingan'] ?? 0),
            'bimbingan_terpakai' => (int) ($row['bimbingan_terpakai'] ?? 0),
            'penguji_terpakai'   => (int) ($row['penguji_terpakai'] ?? 0),
        ], $rows);
    }

    /**
     * Ambil seluruh jadwal Seminar Proposal.
     */
    public function getAll(string $search = ''): array
    {
        $sql = "
            SELECT j.id,
                   j.tugas_akhir_id,
                   j.lokasi_id,
                   j.status,
                   j.type,
                   j.tahun_akademik_id,
                   j.tanggal,
                   j.waktu_mulai,
                   j.waktu_selesai,
                   j.created_at,
                   m.id AS mahasiswa_id,
                   m.nim,
                   m.nama_lengkap AS nama,
                   u.email,
                   p.nama_prodi AS prodi,
                   ta.judul,
                   d.nama_lengkap AS dosen_nama,
                   d.gelar_depan,
                   d.gelar_belakang,
                   tak.tahun AS tahun_akademik_tahun,
                   tak.semester AS tahun_akademik_semester,
                   l.gedung,
                   l.ruangan,
                   l.jenis_pelaksanaan,
                   l.link AS lokasi_link,
                   EXISTS (
                       SELECT 1
                       FROM penguji pg
                       JOIN nilai_sempro ns ON ns.penguji_id = pg.id AND ns.deleted_at IS NULL
                       WHERE pg.tugas_akhir_id = j.tugas_akhir_id
                         AND pg.kategori = 'sempro'
                         AND pg.deleted_at IS NULL
                   ) AS sudah_dinilai
            FROM jadwal j
            JOIN tugas_akhir ta ON ta.id = j.tugas_akhir_id AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN users u ON u.id = m.user_id AND u.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            LEFT JOIN dosen d ON d.id = ta.dosen_pembimbing_id AND d.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = j.tahun_akademik_id AND tak.deleted_at IS NULL
            LEFT JOIN lokasi l ON l.id = j.lokasi_id AND l.deleted_at IS NULL
            WHERE j.deleted_at IS NULL
              AND j.type = ?
        ";

        $params = [self::TYPE];
        $trimmedSearch = trim($search);
        if ($trimmedSearch !== '') {
            $sql .= ' AND (m.nama_lengkap ILIKE ? OR m.nim ILIKE ? OR ta.judul ILIKE ? OR p.nama_prodi ILIKE ?)';
            $like = '%' . $trimmedSearch . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql .= ' ORDER BY j.tanggal DESC, j.waktu_mulai DESC, j.created_at DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $result = [];
        foreach ($rows as $row) {
            $schedule = $this->hydrateScheduleRow($row);
            $schedule['penguji_ids'] = $this->getScheduleExaminerIds((string) $row['tugas_akhir_id'], self::TYPE);
            $result[] = $schedule;
        }

        return $result;
    }

    /**
     * Ambil daftar mahasiswa yang siap dijadwalkan Seminar Proposal (dikelompokkan per kelompok jika ada).
     */
    public function getStudentOptions(): array
    {
        $stmt = $this->db->query("
            SELECT ta.id AS tugas_akhir_id,
                   ta.status AS status_ta,
                   ta.judul,
                   ta.tahun_akademik_id,
                   m.id AS mahasiswa_id,
                   m.kelompok_id,
                   m.nama_lengkap AS nama,
                   m.nim,
                   p.nama_prodi AS prodi,
                   d.nama_lengkap AS dosen_nama,
                   d.gelar_depan,
                   d.gelar_belakang
            FROM tugas_akhir ta
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            LEFT JOIN dosen d ON d.id = ta.dosen_pembimbing_id AND d.deleted_at IS NULL
            WHERE ta.deleted_at IS NULL
              AND ta.status IN ('seminar_proposal')
            ORDER BY m.nama_lengkap ASC
        ");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return $this->buildGroupedStudentOptions($rows);
    }

    /**
     * Ambil daftar lokasi daring saja (untuk sempro).
     */
    public function getLokasiOptions(): array
    {
        $stmt = $this->db->query("
            SELECT id, gedung, ruangan, jenis_pelaksanaan, link
            FROM lokasi
            WHERE deleted_at IS NULL
              AND jenis_pelaksanaan = 'daring'
            ORDER BY gedung ASC, ruangan ASC
        ");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $options = [];
        foreach ($rows as $row) {
            $jenis = strtolower((string) ($row['jenis_pelaksanaan'] ?? 'daring'));
            $jenisLabel = $jenis === 'daring' ? 'Daring' : 'Luring';
            $baseLabel = trim((string) $row['gedung'] . ' - ' . (string) $row['ruangan'], ' -');

            $options[] = [
                'id'                => (int) $row['id'],
                'gedung'            => (string) $row['gedung'],
                'ruangan'           => (string) $row['ruangan'],
                'jenis_pelaksanaan' => $jenis,
                'link'              => $row['link'] ?? null,
                'label'             => $baseLabel . ' (' . $jenisLabel . ')',
            ];
        }

        return $options;
    }

    /**
     * Ambil detail satu jadwal beserta penguji dan anggota kelompok.
     */
    public function getById(string $id): ?array
    {
        if (!Uuid::isValid($id)) {
            return null;
        }

        $stmt = $this->db->prepare("
            SELECT j.*,
                   m.id AS mahasiswa_id,
                   m.nim,
                   m.nama_lengkap AS nama,
                   m.kelompok_id,
                   u.email,
                   p.nama_prodi AS prodi,
                   ta.judul,
                   d.nama_lengkap AS dosen_nama,
                   d.gelar_depan,
                   d.gelar_belakang,
                   tak.tahun AS tahun_akademik_tahun,
                   tak.semester AS tahun_akademik_semester,
                   l.gedung,
                   l.ruangan,
                   l.jenis_pelaksanaan,
                   l.link AS lokasi_link,
                   EXISTS (
                       SELECT 1
                       FROM penguji pg
                       JOIN nilai_sempro ns ON ns.penguji_id = pg.id AND ns.deleted_at IS NULL
                       WHERE pg.tugas_akhir_id = j.tugas_akhir_id
                         AND pg.kategori = 'sempro'
                         AND pg.deleted_at IS NULL
                   ) AS sudah_dinilai
            FROM jadwal j
            JOIN tugas_akhir ta ON ta.id = j.tugas_akhir_id AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN users u ON u.id = m.user_id AND u.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            LEFT JOIN dosen d ON d.id = ta.dosen_pembimbing_id AND d.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = j.tahun_akademik_id AND tak.deleted_at IS NULL
            LEFT JOIN lokasi l ON l.id = j.lokasi_id AND l.deleted_at IS NULL
            WHERE j.id = ?
              AND j.type = ?
              AND j.deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([$id, self::TYPE]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $detail = $this->hydrateScheduleRow($row);

        $pengujiStmt = $this->db->prepare("
            SELECT pg.dosen_id, pg.peran, pg.kategori, d.nama_lengkap, d.gelar_depan, d.gelar_belakang
            FROM penguji pg
            JOIN dosen d ON d.id = pg.dosen_id AND d.deleted_at IS NULL
            WHERE pg.tugas_akhir_id = ?
              AND pg.deleted_at IS NULL
              AND LOWER(pg.peran) <> 'pembimbing'
            ORDER BY CASE WHEN LOWER(pg.peran) LIKE '%ketua%' THEN 0 ELSE 1 END, pg.created_at ASC
        ");
        $pengujiStmt->execute([$row['tugas_akhir_id']]);
        $pengujiRows = $pengujiStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $detail['penguji'] = [];
        foreach ($pengujiRows as $pg) {
            if (!empty($pg['kategori']) && strtolower((string) $pg['kategori']) !== strtolower((string) $row['type'])) {
                continue;
            }
            $detail['penguji'][] = [
                'id'    => (string) $pg['dosen_id'],
                'nama'  => $this->formatDosenName($pg['nama_lengkap'] ?? null, $pg['gelar_depan'] ?? null, $pg['gelar_belakang'] ?? null),
                'peran' => (string) ($pg['peran'] ?? 'Penguji'),
            ];
        }

        $detail['anggota'] = [];
        if (!empty($row['kelompok_id'])) {
            $memberStmt = $this->db->prepare('
                SELECT m.nama_lengkap, m.nim
                FROM mahasiswa m
                WHERE m.kelompok_id = ?
                  AND m.deleted_at IS NULL
                ORDER BY m.nama_lengkap ASC
            ');
            $memberStmt->execute([$row['kelompok_id']]);
            foreach ($memberStmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $member) {
                $detail['anggota'][] = $member['nama_lengkap'] . ' (' . $member['nim'] . ')';
            }
        } else {
            $detail['anggota'][] = $detail['nama'] . ' (' . $detail['nim'] . ')';
        }

        return $detail;
    }

    /**
     * Simpan jadwal baru ke tabel jadwal.
     */
    public function create(array $data, string $userId): string
    {
        $taId = (string) ($data['tugas_akhir_id'] ?? '');
        $type = (string) ($data['type'] ?? self::TYPE);
        $tanggal = (string) ($data['tanggal'] ?? '');
        $waktuMulai = (string) ($data['waktu_mulai'] ?? '');
        $waktuSelesai = (string) ($data['waktu_selesai'] ?? '');

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $lokasiId = $this->resolveLocationId($data, $type);
            $ta = $this->validateEntitiesAndConflicts(
                $taId,
                $lokasiId,
                $type,
                $tanggal,
                $waktuMulai,
                $waktuSelesai,
                null
            );

            $id = Uuid::uuid4()->toString();
            $tahunAkademikId = (string) $ta['tahun_akademik_id'];
            $groupTaIds = $this->getGroupTugasAkhirIds($taId, 'seminar_proposal');
            if (!in_array($taId, $groupTaIds, true)) {
                array_unshift($groupTaIds, $taId);
            }

            $stmt = $this->db->prepare('
                INSERT INTO jadwal (
                    id, tugas_akhir_id, lokasi_id, status, type, tahun_akademik_id,
                    tanggal, waktu_mulai, waktu_selesai, created_at
                ) VALUES (?, ?, ?, TRUE, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
            ');
            $primaryJadwalId = $id;
            foreach ($groupTaIds as $idx => $memberTaId) {
                $memberJadwalId = $idx === 0 ? $id : Uuid::uuid4()->toString();
                $stmt->execute([
                    $memberJadwalId,
                    $memberTaId,
                    $lokasiId,
                    $type,
                    $tahunAkademikId,
                    $tanggal,
                    $waktuMulai,
                    $waktuSelesai,
                ]);

                $this->saveExaminers($memberTaId, $type, (array) ($data['penguji_ids'] ?? []), false);

                $taCtx = LogTugasAkhirModel::getTugasAkhirContext($this->db, $memberTaId);
                $mhsNama = (string) ($taCtx['mahasiswa_nama'] ?? 'Mahasiswa');
                $recipients = [];
                if (!empty($taCtx['mahasiswa_user_id'])) {
                    $recipients[] = ['user_id' => (string) $taCtx['mahasiswa_user_id'], 'role' => 'mahasiswa', 'url' => '/mahasiswa/sempro/pendaftaran'];
                }
                if (!empty($taCtx['pembimbing_user_id'])) {
                    $recipients[] = ['user_id' => (string) $taCtx['pembimbing_user_id'], 'role' => 'dosen', 'url' => '/dosen/sempro/penjadwalan'];
                }
                foreach (LogTugasAkhirModel::getExaminerRecipients($this->db, $memberTaId, 'sempro', '/dosen/sempro/penjadwalan') as $exRcp) {
                    $recipients[] = $exRcp;
                }

                LogTugasAkhirModel::notify(
                    $this->db,
                    $memberTaId,
                    $userId,
                    $type,
                    "Admin menjadwalkan seminar proposal {$mhsNama} pada {$tanggal} pukul {$waktuMulai}-{$waktuSelesai}",
                    (string) $ta['status'],
                    (string) $ta['status'],
                    $recipients
                );
            }

            $this->assertNoDosenScheduleConflicts($taId, $type, $tanggal, $waktuMulai, $waktuSelesai, $primaryJadwalId);

            if (!$hasOuterTx) {
                $this->db->commit();
            }

            return $id;
        } catch (\Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Perbarui data jadwal di tabel jadwal.
     */
    public function update(string $id, array $data, string $userId): bool
    {
        if (!Uuid::isValid($id)) {
            return false;
        }

        $type = self::TYPE;
        $tanggal = (string) ($data['tanggal'] ?? '');
        $waktuMulai = (string) ($data['waktu_mulai'] ?? '');
        $waktuSelesai = (string) ($data['waktu_selesai'] ?? '');

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $lokasiId = $this->resolveLocationId($data, $type);
            $curStmt = $this->db->prepare('
                SELECT * FROM jadwal
                WHERE id = ? AND type = ? AND deleted_at IS NULL
                FOR UPDATE
            ');
            $curStmt->execute([$id, self::TYPE]);
            $current = $curStmt->fetch(PDO::FETCH_ASSOC);

            if (!$current) {
                if (!$hasOuterTx && $this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                return false;
            }

            $taId = (string) $current['tugas_akhir_id'];
            $ta = $this->validateEntitiesAndConflicts(
                $taId,
                $lokasiId,
                $type,
                $tanggal,
                $waktuMulai,
                $waktuSelesai,
                $id
            );

            $tahunAkademikId = (string) $ta['tahun_akademik_id'];

            $upd = $this->db->prepare('
                UPDATE jadwal
                SET lokasi_id = ?,
                    type = ?,
                    tahun_akademik_id = ?,
                    tanggal = ?,
                    waktu_mulai = ?,
                    waktu_selesai = ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ');
            $groupJadwalRows = $this->getGroupJadwalRows((string) $current['tugas_akhir_id'], $type, $id);
            foreach ($groupJadwalRows as $gj) {
                $gjId = (string) $gj['id'];
                $gjTaId = (string) $gj['tugas_akhir_id'];
                $upd->execute([
                    $lokasiId,
                    $type,
                    $tahunAkademikId,
                    $tanggal,
                    $waktuMulai,
                    $waktuSelesai,
                    $gjId,
                ]);
                $this->saveExaminers($gjTaId, $type, (array) ($data['penguji_ids'] ?? []), true);

                $taCtx = LogTugasAkhirModel::getTugasAkhirContext($this->db, $gjTaId);
                $mhsNama = (string) ($taCtx['mahasiswa_nama'] ?? 'Mahasiswa');
                $recipients = [];
                if (!empty($taCtx['mahasiswa_user_id'])) {
                    $recipients[] = ['user_id' => (string) $taCtx['mahasiswa_user_id'], 'role' => 'mahasiswa', 'url' => '/mahasiswa/sempro/pendaftaran'];
                }
                if (!empty($taCtx['pembimbing_user_id'])) {
                    $recipients[] = ['user_id' => (string) $taCtx['pembimbing_user_id'], 'role' => 'dosen', 'url' => '/dosen/sempro/penjadwalan'];
                }
                foreach (LogTugasAkhirModel::getExaminerRecipients($this->db, $gjTaId, 'sempro', '/dosen/sempro/penjadwalan') as $exRcp) {
                    $recipients[] = $exRcp;
                }

                LogTugasAkhirModel::notify(
                    $this->db,
                    $gjTaId,
                    $userId,
                    $type,
                    "Admin memperbarui jadwal seminar proposal {$mhsNama} ke {$tanggal} pukul {$waktuMulai}-{$waktuSelesai}",
                    (string) $ta['status'],
                    (string) $ta['status'],
                    $recipients
                );
            }

            $this->assertNoDosenScheduleConflicts($taId, $type, $tanggal, $waktuMulai, $waktuSelesai, $id);

            if (!$hasOuterTx) {
                $this->db->commit();
            }

            return true;
        } catch (\Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Soft-delete jadwal dari tabel jadwal.
     */
    public function delete(string $id, string $userId): bool
    {
        if (!Uuid::isValid($id) || !Uuid::isValid($userId)) {
            return false;
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $curStmt = $this->db->prepare('
                SELECT j.*, ta.status AS ta_status
                FROM jadwal j
                LEFT JOIN tugas_akhir ta ON ta.id = j.tugas_akhir_id
                WHERE j.id = ? AND j.type = ? AND j.deleted_at IS NULL
                FOR UPDATE OF j
            ');
            $curStmt->execute([$id, self::TYPE]);
            $current = $curStmt->fetch(PDO::FETCH_ASSOC);

            if (!$current) {
                if (!$hasOuterTx && $this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                return false;
            }

            $del = $this->db->prepare('
                UPDATE jadwal
                SET status = FALSE,
                    deleted_at = CURRENT_TIMESTAMP,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ');
            $groupJadwalRows = !empty($current['tugas_akhir_id'])
                ? $this->getGroupJadwalRows((string) $current['tugas_akhir_id'], (string) ($current['type'] ?? self::TYPE), $id)
                : [['id' => $id, 'tugas_akhir_id' => '']];
            foreach ($groupJadwalRows as $gj) {
                $del->execute([(string) $gj['id']]);
            }

            if (!empty($current['tugas_akhir_id'])) {
                $delTaId = (string) $current['tugas_akhir_id'];
                $taCtx = LogTugasAkhirModel::getTugasAkhirContext($this->db, $delTaId);
                $mhsNama = (string) ($taCtx['mahasiswa_nama'] ?? 'Mahasiswa');
                $recipients = [];
                if (!empty($taCtx['mahasiswa_user_id'])) {
                    $recipients[] = ['user_id' => (string) $taCtx['mahasiswa_user_id'], 'role' => 'mahasiswa', 'url' => '/mahasiswa/sempro/pendaftaran'];
                }
                if (!empty($taCtx['pembimbing_user_id'])) {
                    $recipients[] = ['user_id' => (string) $taCtx['pembimbing_user_id'], 'role' => 'dosen', 'url' => '/dosen/sempro/penjadwalan'];
                }
                foreach (LogTugasAkhirModel::getExaminerRecipients($this->db, $delTaId, 'sempro', '/dosen/sempro/penjadwalan') as $exRcp) {
                    $recipients[] = $exRcp;
                }

                LogTugasAkhirModel::notify(
                    $this->db,
                    $delTaId,
                    $userId,
                    (string) ($current['type'] ?? self::TYPE),
                    "Admin menghapus jadwal seminar proposal {$mhsNama}",
                    (string) ($current['ta_status'] ?? 'seminar_proposal'),
                    (string) ($current['ta_status'] ?? 'seminar_proposal'),
                    $recipients
                );
            }

            if (!$hasOuterTx) {
                $this->db->commit();
            }

            return true;
        } catch (\Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /** @return array<int, string> */
    public function getHistoricalExaminerIds(string $taId): array
    {
        $stmt = $this->db->prepare("
            SELECT DISTINCT ON (pg.dosen_id) pg.dosen_id, pg.peran, pg.created_at
            FROM penguji pg
            JOIN tugas_akhir ta ON ta.id = pg.tugas_akhir_id AND ta.deleted_at IS NULL
            WHERE pg.tugas_akhir_id = ? AND pg.deleted_at IS NULL
              AND LOWER(pg.peran) <> 'pembimbing'
              AND (ta.dosen_pembimbing_id IS NULL OR pg.dosen_id <> ta.dosen_pembimbing_id)
              AND NOT EXISTS (
                  SELECT 1
                  FROM pembimbing pb
                  WHERE pb.mahasiswa_id = ta.mahasiswa_id
                    AND pb.dosen_id = pg.dosen_id
                    AND pb.deleted_at IS NULL
              )
            ORDER BY pg.dosen_id, CASE WHEN LOWER(pg.peran) = 'ketua' THEN 0 ELSE 1 END, pg.created_at ASC
        ");
        $stmt->execute([$taId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        usort($rows, static function (array $first, array $second): int {
            $firstIsChair = strtolower((string) $first['peran']) === 'ketua';
            $secondIsChair = strtolower((string) $second['peran']) === 'ketua';
            return (int) $secondIsChair <=> (int) $firstIsChair
                ?: strcmp((string) $first['created_at'], (string) $second['created_at']);
        });

        return array_slice(array_map(static fn (array $row): string => (string) $row['dosen_id'], $rows), 0, 3);
    }

    /**
     * Menggabungkan mahasiswa yang berada dalam satu kelompok menjadi satu opsi pada dropdown penjadwalan.
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    private function buildGroupedStudentOptions(array $rows): array
    {
        $grouped = [];

        foreach ($rows as $row) {
            $kelompokId = trim((string) ($row['kelompok_id'] ?? ''));
            $groupKey = $kelompokId !== '' ? 'grp:' . $kelompokId : 'ta:' . (string) $row['tugas_akhir_id'];

            $nama = trim((string) ($row['nama'] ?? ''));
            $nim = trim((string) ($row['nim'] ?? ''));
            $prodi = trim((string) ($row['prodi'] ?? ''));
            $pembimbing = $this->formatDosenName(
                $row['dosen_nama'] ?? null,
                $row['gelar_depan'] ?? null,
                $row['gelar_belakang'] ?? null
            );
            $statusTa = (string) ($row['status_ta'] ?? '');
            $taId = (string) $row['tugas_akhir_id'];

            if (!isset($grouped[$groupKey])) {
                $grouped[$groupKey] = [
                    'tugas_akhir_id'  => $taId,
                    'nama_list'       => [],
                    'nim_list'        => [],
                    'prodi_list'      => [],
                    'pembimbing_list' => [],
                    'judul'           => (string) ($row['judul'] ?? '-'),
                    'status_ta'       => $statusTa,
                    'suggested_type'  => self::TYPE,
                    'penguji_ids'     => $this->getHistoricalExaminerIds($taId),
                ];
            } elseif (empty($grouped[$groupKey]['penguji_ids'])) {
                $memberExaminers = $this->getHistoricalExaminerIds($taId);
                if (!empty($memberExaminers)) {
                    $grouped[$groupKey]['penguji_ids'] = $memberExaminers;
                }
            }

            if ($nama !== '' && !in_array($nama, $grouped[$groupKey]['nama_list'], true)) {
                $grouped[$groupKey]['nama_list'][] = $nama;
            }
            if ($nim !== '' && !in_array($nim, $grouped[$groupKey]['nim_list'], true)) {
                $grouped[$groupKey]['nim_list'][] = $nim;
            }
            if ($prodi !== '' && $prodi !== '-' && !in_array($prodi, $grouped[$groupKey]['prodi_list'], true)) {
                $grouped[$groupKey]['prodi_list'][] = $prodi;
            }
            if ($pembimbing !== '' && $pembimbing !== '-' && !in_array($pembimbing, $grouped[$groupKey]['pembimbing_list'], true)) {
                $grouped[$groupKey]['pembimbing_list'][] = $pembimbing;
            }
        }

        $options = [];
        foreach ($grouped as $item) {
            $options[] = [
                'tugas_akhir_id' => $item['tugas_akhir_id'],
                'nama'           => !empty($item['nama_list']) ? implode(', ', $item['nama_list']) : '-',
                'nim'            => !empty($item['nim_list']) ? implode(', ', $item['nim_list']) : '-',
                'prodi'          => !empty($item['prodi_list']) ? implode(', ', $item['prodi_list']) : '-',
                'judul'          => $item['judul'],
                'pembimbing'     => !empty($item['pembimbing_list']) ? implode(', ', $item['pembimbing_list']) : '-',
                'status_ta'      => $item['status_ta'],
                'suggested_type' => $item['suggested_type'],
                'penguji_ids'    => $item['penguji_ids'],
            ];
        }

        return $options;
    }

    private function resolveLocationId(array $data, string $type): int
    {
        $selectedLocationId = (int) ($data['lokasi_id'] ?? 0);
        if ($selectedLocationId > 0) {
            $find = $this->db->prepare("SELECT id, link FROM lokasi WHERE id = ? AND jenis_pelaksanaan = 'daring' AND deleted_at IS NULL LIMIT 1");
            $find->execute([$selectedLocationId]);
            $location = $find->fetch(PDO::FETCH_ASSOC);
            if (!$location) {
                throw new RuntimeException('Lokasi seminar daring tidak valid.');
            }

            $link = trim((string) ($location['link'] ?? ''));
            $parts = parse_url($link);
            if (!filter_var($link, FILTER_VALIDATE_URL) || !in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)) {
                throw new RuntimeException('Link seminar harus berupa URL http atau https yang valid.');
            }

            return (int) $location['id'];
        }

        $link = trim((string) ($data['link'] ?? $data['lokasi_link'] ?? ''));
        $parts = parse_url($link);
        if (!filter_var($link, FILTER_VALIDATE_URL) || !in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)) {
            throw new RuntimeException('Link seminar harus berupa URL http atau https yang valid.');
        }

        $this->db->exec('LOCK TABLE lokasi IN EXCLUSIVE MODE');
        $find = $this->db->prepare("SELECT id FROM lokasi WHERE jenis_pelaksanaan = 'daring' AND link = ? AND deleted_at IS NULL ORDER BY id ASC LIMIT 1");
        $find->execute([$link]);
        $existingId = $find->fetchColumn();
        if ($existingId !== false) {
            return (int) $existingId;
        }

        $locationId = (int) $this->db->query('SELECT COALESCE(MAX(id), 0) + 1 FROM lokasi')->fetchColumn();
        $insert = $this->db->prepare("INSERT INTO lokasi (id, gedung, ruangan, jenis_pelaksanaan, link, created_at) VALUES (?, 'Daring', 'Seminar Proposal', 'daring', ?, CURRENT_TIMESTAMP)");
        $insert->execute([$locationId, $link]);

        return $locationId;
    }

    /** @return array<int, string> */
    private function getScheduleExaminerIds(string $taId, string $type): array
    {
        $stmt = $this->db->prepare("
            SELECT dosen_id
            FROM penguji
            WHERE tugas_akhir_id = ?
              AND (kategori = ? OR kategori IS NULL)
              AND LOWER(peran) <> 'pembimbing'
              AND deleted_at IS NULL
            ORDER BY CASE WHEN LOWER(peran) = 'ketua' THEN 0 ELSE 1 END, created_at ASC
        ");
        $stmt->execute([$taId, $type]);

        return array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
    }

    /** @return array<int, string> */
    private function getAdvisorIdsForTugasAkhir(string $taId): array
    {
        $taStmt = $this->db->prepare('
            SELECT mahasiswa_id, dosen_pembimbing_id
            FROM tugas_akhir
            WHERE id = ? AND deleted_at IS NULL
            LIMIT 1
        ');
        $taStmt->execute([$taId]);
        $ta = $taStmt->fetch(PDO::FETCH_ASSOC);
        if (!$ta) {
            return [];
        }

        $advisorIds = [];
        if (!empty($ta['dosen_pembimbing_id'])) {
            $advisorIds[] = (string) $ta['dosen_pembimbing_id'];
        }

        $pbStmt = $this->db->prepare('
            SELECT dosen_id
            FROM pembimbing
            WHERE mahasiswa_id = ? AND deleted_at IS NULL
        ');
        $pbStmt->execute([(string) $ta['mahasiswa_id']]);
        foreach ($pbStmt->fetchAll(PDO::FETCH_COLUMN) as $pbDosenId) {
            $pbDosenId = trim((string) $pbDosenId);
            if ($pbDosenId !== '') {
                $advisorIds[] = $pbDosenId;
            }
        }

        return array_values(array_unique($advisorIds));
    }

    private function saveExaminers(string $taId, string $type, array $submittedIds, bool $isUpdate = false): void
    {
        $advisorIds = $this->getAdvisorIdsForTugasAkhir($taId);
        $cleanSubmittedIds = [];
        foreach ($submittedIds as $submittedId) {
            $submittedId = trim((string) $submittedId);
            if ($submittedId === '') {
                continue;
            }
            if (!Uuid::isValid($submittedId)) {
                throw new RuntimeException('Salah satu dosen penguji yang dipilih tidak valid.');
            }
            if (in_array($submittedId, $advisorIds, true)) {
                throw new RuntimeException('Dosen pembimbing mahasiswa tidak dapat ditetapkan sebagai dosen penguji.');
            }
            if (!in_array($submittedId, $cleanSubmittedIds, true)) {
                $cleanSubmittedIds[] = $submittedId;
            }
        }

        if ($isUpdate) {
            $selectedIds = array_slice($cleanSubmittedIds, 0, 3);
        } else {
            $historicalIds = $this->getHistoricalExaminerIds($taId);
            $selectedIds = $historicalIds;
            foreach ($cleanSubmittedIds as $submittedId) {
                if (!in_array($submittedId, $selectedIds, true)) {
                    $selectedIds[] = $submittedId;
                }
            }
            $selectedIds = array_slice($selectedIds, 0, 3);
        }

        if (count($selectedIds) !== 3 || count(array_unique($selectedIds)) !== 3) {
            throw new RuntimeException('Pilih tiga dosen penguji yang berbeda.');
        }

        if (array_intersect($selectedIds, $advisorIds) !== []) {
            throw new RuntimeException('Dosen pembimbing mahasiswa tidak dapat ditetapkan sebagai dosen penguji.');
        }

        $placeholders = implode(', ', array_fill(0, count($selectedIds), '?'));
        $dosenStmt = $this->db->prepare("SELECT COUNT(*) FROM dosen d JOIN users u ON u.id = d.user_id AND u.deleted_at IS NULL AND u.is_active = TRUE WHERE d.deleted_at IS NULL AND d.id IN ({$placeholders})");
        $dosenStmt->execute($selectedIds);
        if ((int) $dosenStmt->fetchColumn() !== 3) {
            throw new RuntimeException('Salah satu dosen penguji tidak ditemukan atau sudah nonaktif.');
        }

        $currentStmt = $this->db->prepare("SELECT dosen_id FROM penguji WHERE tugas_akhir_id = ? AND kategori = ? AND LOWER(peran) <> 'pembimbing' AND deleted_at IS NULL");
        $currentStmt->execute([$taId, $type]);
        $currentIds = array_map('strval', $currentStmt->fetchAll(PDO::FETCH_COLUMN) ?: []);

        $removedIds = array_values(array_diff($currentIds, $selectedIds));
        if ($removedIds) {
            $removedPlaceholders = implode(', ', array_fill(0, count($removedIds), '?'));
            $remove = $this->db->prepare("UPDATE penguji SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE tugas_akhir_id = ? AND kategori = ? AND LOWER(peran) <> 'pembimbing' AND dosen_id IN ({$removedPlaceholders}) AND deleted_at IS NULL");
            $remove->execute(array_merge([$taId, $type], $removedIds));
        }

        $insert = $this->db->prepare('INSERT INTO penguji (id, dosen_id, peran, kategori, tugas_akhir_id, created_at) VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP)');
        $updateRole = $this->db->prepare('UPDATE penguji SET peran = ?, updated_at = CURRENT_TIMESTAMP WHERE tugas_akhir_id = ? AND kategori = ? AND dosen_id = ? AND deleted_at IS NULL');
        foreach ($selectedIds as $index => $dosenId) {
            if (in_array($dosenId, $currentIds, true)) {
                $updateRole->execute([$index === 0 ? 'ketua' : 'anggota', $taId, $type, $dosenId]);
                continue;
            }
            $insert->execute([
                Uuid::uuid4()->toString(),
                $dosenId,
                $index === 0 ? 'ketua' : 'anggota',
                $type,
                $taId,
            ]);
        }
    }

    private function validateEntitiesAndConflicts(
        string $taId,
        int $lokasiId,
        string $type,
        string $tanggal,
        string $waktuMulai,
        string $waktuSelesai,
        ?string $excludeId
    ): array {
        if (!Uuid::isValid($taId)) {
            throw new RuntimeException('Mahasiswa / tugas akhir wajib dipilih.');
        }

        if (!in_array($type, self::VALID_TYPES, true)) {
            throw new RuntimeException('Tipe penjadwalan tidak valid.');
        }

        $taStmt = $this->db->prepare('
            SELECT id, tahun_akademik_id, status
            FROM tugas_akhir
            WHERE id = ? AND deleted_at IS NULL
            FOR UPDATE
        ');
        $taStmt->execute([$taId]);
        $ta = $taStmt->fetch(PDO::FETCH_ASSOC);

        if (!$ta) {
            throw new RuntimeException('Data tugas akhir mahasiswa tidak ditemukan.');
        }

        if ((string) $ta['status'] !== 'seminar_proposal') {
            throw new RuntimeException('Mahasiswa belum berada pada tahap seminar proposal yang siap dijadwalkan.');
        }

        if (empty($ta['tahun_akademik_id'])) {
            $activeTak = $this->getActiveTahunAkademik();
            if ($activeTak === null) {
                throw new RuntimeException('Tahun akademik belum tersedia.');
            }
            $ta['tahun_akademik_id'] = $activeTak['id'];
        }

        $lokStmt = $this->db->prepare('
            SELECT id, gedung, ruangan, jenis_pelaksanaan, link
            FROM lokasi
            WHERE id = ? AND deleted_at IS NULL
            LIMIT 1
        ');
        $lokStmt->execute([$lokasiId]);
        $lokasi = $lokStmt->fetch(PDO::FETCH_ASSOC);
        if (!$lokasi) {
            throw new RuntimeException('Lokasi yang dipilih tidak ditemukan.');
        }
        $locationType = strtolower((string) $lokasi['jenis_pelaksanaan']);
        if ($locationType !== 'daring') {
            throw new RuntimeException('Seminar proposal harus menggunakan lokasi daring dengan link rapat.');
        }
        $link = trim((string) ($lokasi['link'] ?? ''));
        $parts = parse_url($link);
        if (!filter_var($link, FILTER_VALIDATE_URL) || !in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)) {
            throw new RuntimeException('Lokasi daring harus memiliki link http atau https yang valid.');
        }

        $roomSql = '
            SELECT j.id, j.waktu_mulai, j.waktu_selesai
            FROM jadwal j
            JOIN tugas_akhir ta ON ta.id = j.tugas_akhir_id AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            WHERE j.lokasi_id = ?
              AND j.tanggal = ?
              AND j.status = TRUE
              AND j.deleted_at IS NULL
              AND j.waktu_mulai < ?
              AND j.waktu_selesai > ?
        ';
        $roomParams = [$lokasiId, $tanggal, $waktuSelesai, $waktuMulai];
        if ($excludeId !== null) {
            $roomSql .= ' AND j.id <> ?';
            $roomParams[] = $excludeId;
            $kelompokId = $this->getKelompokIdForTa($taId);
            if ($kelompokId !== null) {
                $roomSql .= ' AND (m.kelompok_id IS NULL OR m.kelompok_id <> ?)';
                $roomParams[] = $kelompokId;
            }
        }
        $roomSql .= ' LIMIT 1';

        $roomStmt = $this->db->prepare($roomSql);
        $roomStmt->execute($roomParams);
        $conflictRoom = $roomStmt->fetch(PDO::FETCH_ASSOC);
        if ($conflictRoom) {
            throw new RuntimeException(
                'Bentrok jadwal di lokasi ' . $lokasi['gedung'] . ' - ' . $lokasi['ruangan']
                . ' pada tanggal ' . $tanggal . ' (' . $conflictRoom['waktu_mulai'] . '-' . $conflictRoom['waktu_selesai'] . ').'
            );
        }

        $dupSql = '
            SELECT id, tanggal
            FROM jadwal
            WHERE tugas_akhir_id = ?
              AND type = ?
              AND status = TRUE
              AND deleted_at IS NULL
        ';
        $dupParams = [$taId, $type];
        if ($excludeId !== null) {
            $dupSql .= ' AND id <> ?';
            $dupParams[] = $excludeId;
        }
        $dupSql .= ' LIMIT 1';

        $dupStmt = $this->db->prepare($dupSql);
        $dupStmt->execute($dupParams);
        $dupRow = $dupStmt->fetch(PDO::FETCH_ASSOC);
        if ($dupRow) {
            throw new RuntimeException('Mahasiswa ini sudah memiliki jadwal aktif untuk Seminar Proposal pada tanggal ' . $dupRow['tanggal'] . '.');
        }

        return $ta;
    }

    private function assertNoDosenScheduleConflicts(
        string $taId,
        string $type,
        string $tanggal,
        string $waktuMulai,
        string $waktuSelesai,
        ?string $excludeJadwalId = null
    ): void {
        $kelompokStmt = $this->db->prepare('
            SELECT m.kelompok_id
            FROM tugas_akhir ta
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            WHERE ta.id = ? AND ta.deleted_at IS NULL
            LIMIT 1
        ');
        $kelompokStmt->execute([$taId]);
        $kelompokId = $kelompokStmt->fetchColumn();

        $groupTaIds = [$taId];
        if (!empty($kelompokId)) {
            $grpStmt = $this->db->prepare('
                SELECT ta.id
                FROM tugas_akhir ta
                JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
                WHERE m.kelompok_id = ? AND ta.deleted_at IS NULL
            ');
            $grpStmt->execute([$kelompokId]);
            $fetchedTaIds = $grpStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
            if (!empty($fetchedTaIds)) {
                $groupTaIds = array_values(array_unique(array_merge([$taId], $fetchedTaIds)));
            }
        }

        $collectedDosenIds = [];
        foreach ($groupTaIds as $memberTaId) {
            foreach ($this->getAdvisorIdsForTugasAkhir((string) $memberTaId) as $dId) {
                $collectedDosenIds[] = $dId;
            }
            foreach ($this->getScheduleExaminerIds((string) $memberTaId, $type) as $dId) {
                $collectedDosenIds[] = $dId;
            }
        }

        $dosenIds = array_values(array_unique(array_filter(
            $collectedDosenIds,
            static fn ($v): bool => trim((string) $v) !== ''
        )));

        if (empty($dosenIds)) {
            return;
        }

        $placeholders = implode(', ', array_fill(0, count($dosenIds), '?'));
        $params = array_merge($dosenIds, [$tanggal, $waktuSelesai, $waktuMulai]);

        $sql = "
            SELECT
                d.nama_lengkap,
                d.gelar_depan,
                d.gelar_belakang,
                j.type AS conflict_type,
                j.tanggal,
                j.waktu_mulai,
                j.waktu_selesai
            FROM jadwal j
            JOIN tugas_akhir ta ON ta.id = j.tugas_akhir_id AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            JOIN dosen d ON d.deleted_at IS NULL
                AND d.id IN ({$placeholders})
                AND (
                    ta.dosen_pembimbing_id = d.id
                    OR EXISTS (
                        SELECT 1 FROM pembimbing pb
                        WHERE pb.mahasiswa_id = ta.mahasiswa_id
                          AND pb.dosen_id = d.id
                          AND pb.deleted_at IS NULL
                    )
                    OR EXISTS (
                        SELECT 1 FROM penguji pg
                        WHERE pg.tugas_akhir_id = ta.id
                          AND pg.kategori = CAST(j.type AS TEXT)
                          AND LOWER(pg.peran) <> 'pembimbing'
                          AND pg.dosen_id = d.id
                          AND pg.deleted_at IS NULL
                    )
                )
            WHERE j.status = TRUE
              AND j.deleted_at IS NULL
              AND j.tanggal = ?
              AND j.waktu_mulai < ?
              AND j.waktu_selesai > ?
        ";

        if ($excludeJadwalId !== null && trim($excludeJadwalId) !== '') {
            $sql .= ' AND j.id <> ?';
            $params[] = $excludeJadwalId;
        }

        if ($kelompokId !== false && $kelompokId !== null && trim((string) $kelompokId) !== '') {
            $sql .= ' AND (m.kelompok_id IS NULL OR m.kelompok_id <> ?)';
            $params[] = (string) $kelompokId;
        }

        $sql .= ' LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $conflict = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($conflict) {
            $dosenName = $this->formatDosenName(
                $conflict['nama_lengkap'] ?? null,
                $conflict['gelar_depan'] ?? null,
                $conflict['gelar_belakang'] ?? null
            );
            $conflictTypeLabel = strtolower((string) ($conflict['conflict_type'] ?? '')) === 'skripsi'
                ? 'Sidang Skripsi'
                : 'Seminar Proposal';

            throw new \RuntimeException(
                "Bentrok jadwal dosen {$dosenName} yang sudah terjadwal pada {$conflictTypeLabel} "
                . "tanggal {$conflict['tanggal']} ({$conflict['waktu_mulai']}-{$conflict['waktu_selesai']})."
            );
        }
    }

    private function hydrateScheduleRow(array $row): array
    {
        $type = strtolower((string) ($row['type'] ?? self::TYPE));
        $isActive = !empty($row['status']);
        $sudahDinilai = !empty($row['sudah_dinilai']);

        if (!$isActive) {
            $statusLabel = 'Nonaktif';
        } elseif ($sudahDinilai) {
            $statusLabel = 'Terlaksana';
        } else {
            $statusLabel = 'Belum Terlaksana';
        }

        $jenis = strtolower((string) ($row['jenis_pelaksanaan'] ?? 'daring'));
        $lokasiText = trim((string) ($row['gedung'] ?? '') . ' - ' . (string) ($row['ruangan'] ?? ''), ' -');
        $lokasiDisplay = $jenis === 'daring' && !empty($row['lokasi_link'])
            ? (string) $row['lokasi_link']
            : ($lokasiText !== '' ? $lokasiText : '-');

        $sem = !empty($row['tahun_akademik_semester']) ? ' ' . ucfirst((string) $row['tahun_akademik_semester']) : '';
        $tahunAkademikLabel = !empty($row['tahun_akademik_tahun'])
            ? trim((string) $row['tahun_akademik_tahun'] . $sem)
            : '-';

        $pembimbing = $this->formatDosenName(
            $row['dosen_nama'] ?? null,
            $row['gelar_depan'] ?? null,
            $row['gelar_belakang'] ?? null
        );

        $tanggalTs = strtotime((string) $row['tanggal']);

        return [
            'id'                => (string) $row['id'],
            'short_id'          => strtoupper(substr((string) $row['id'], 0, 8)),
            'tugas_akhir_id'    => (string) $row['tugas_akhir_id'],
            'lokasi_id'         => (int) $row['lokasi_id'],
            'nama'              => (string) $row['nama'],
            'nim'               => (string) $row['nim'],
            'email'             => (string) ($row['email'] ?? '-'),
            'prodi'             => (string) ($row['prodi'] ?? '-'),
            'judul'             => (string) ($row['judul'] ?? '-'),
            'pembimbing'        => $pembimbing,
            'tahun_akademik'    => $tahunAkademikLabel,
            'tanggal'           => (string) $row['tanggal'],
            'tanggal_formatted' => $tanggalTs ? date('d M Y', $tanggalTs) : (string) $row['tanggal'],
            'mulai'             => (string) $row['waktu_mulai'],
            'selesai'           => (string) $row['waktu_selesai'],
            'type'              => $type,
            'tipe'              => 'Seminar Proposal',
            'jenis_pelaksanaan' => $jenis,
            'lokasi_nama'       => $lokasiText !== '' ? $lokasiText : '-',
            'lokasi_link'       => $row['lokasi_link'] ?? null,
            'lokasi'            => $lokasiDisplay,
            'status_bool'       => $isActive,
            'status'            => $statusLabel,
        ];
    }

    private function formatDosenName(?string $nama, ?string $depan, ?string $belakang): string
    {
        if ($nama === null || trim($nama) === '') {
            return '-';
        }

        return trim(
            (!empty($depan) ? $depan . ' ' : '')
            . $nama
            . (!empty($belakang) ? ', ' . $belakang : '')
        );
    }

    private function getKelompokIdForTa(string $taId): ?string
    {
        $stmt = $this->db->prepare('
            SELECT m.kelompok_id
            FROM tugas_akhir ta
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            WHERE ta.id = ? AND ta.deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([$taId]);
        $val = $stmt->fetchColumn();
        return ($val !== false && $val !== null && trim((string) $val) !== '') ? (string) $val : null;
    }

    /** @return array<int, string> */
    private function getGroupTugasAkhirIds(string $taId, string $expectedStatus): array
    {
        $kelompokId = $this->getKelompokIdForTa($taId);
        if ($kelompokId === null) {
            return [$taId];
        }

        $stmt = $this->db->prepare('
            SELECT ta.id
            FROM tugas_akhir ta
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            WHERE m.kelompok_id = ?
              AND ta.status = ?
              AND ta.deleted_at IS NULL
            ORDER BY CASE WHEN ta.id = ? THEN 0 ELSE 1 END, m.nama_lengkap ASC
        ');
        $stmt->execute([$kelompokId, $expectedStatus, $taId]);
        return array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [$taId]);
    }

    /** @return array<int, array<string, mixed>> */
    private function getGroupJadwalRows(string $taId, string $type, string $fallbackJadwalId): array
    {
        $kelompokId = $this->getKelompokIdForTa($taId);
        if ($kelompokId === null) {
            return [['id' => $fallbackJadwalId, 'tugas_akhir_id' => $taId]];
        }

        $stmt = $this->db->prepare('
            SELECT j.id, j.tugas_akhir_id
            FROM jadwal j
            JOIN tugas_akhir ta ON ta.id = j.tugas_akhir_id AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            WHERE m.kelompok_id = ?
              AND j.type = ?
              AND j.status = TRUE
              AND j.deleted_at IS NULL
        ');
        $stmt->execute([$kelompokId, $type]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        return !empty($rows) ? $rows : [['id' => $fallbackJadwalId, 'tugas_akhir_id' => $taId]];
    }
}
