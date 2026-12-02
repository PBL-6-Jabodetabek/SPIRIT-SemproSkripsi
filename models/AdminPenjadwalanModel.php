<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AuditTrailModel.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class AdminPenjadwalanModel
{
    private PDO $db;

    public const VALID_TYPES = ['sempro', 'skripsi'];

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

    public function getDosenOptions(): array
    {
        $yearStmt = $this->db->query('
            SELECT id, kuota_bimbingan_dosen
            FROM tahun_akademik
            WHERE is_active = TRUE AND deleted_at IS NULL
            ORDER BY tahun DESC
            LIMIT 1
        ');
        $activeYear = $yearStmt->fetch(PDO::FETCH_ASSOC);
        $quotaMax = (int) ($activeYear['kuota_bimbingan_dosen'] ?? 0);

        $stmt = $this->db->query('
            SELECT id, nama_lengkap, gelar_depan, gelar_belakang, nidn
            FROM dosen
            WHERE deleted_at IS NULL
            ORDER BY nama_lengkap ASC
        ');
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $usageByDosen = [];
        if ($activeYear !== false && $quotaMax > 0) {
            $usageStmt = $this->db->prepare("
                SELECT dosen_pembimbing_id, COUNT(DISTINCT mahasiswa_id) AS bimbingan_terpakai
                FROM tugas_akhir
                WHERE tahun_akademik_id = ?
                  AND deleted_at IS NULL
                  AND status NOT IN ('lulus', 'tidak_lulus')
                  AND dosen_pembimbing_id IS NOT NULL
                GROUP BY dosen_pembimbing_id
            ");
            $usageStmt->execute([(string) $activeYear['id']]);
            foreach ($usageStmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $usage) {
                $usageByDosen[(string) $usage['dosen_pembimbing_id']] = (int) $usage['bimbingan_terpakai'];
            }
        }

        return array_map(function (array $row) use ($quotaMax, $usageByDosen): array {
            $id = (string) $row['id'];
            return [
                'id' => $id,
                'nama' => $this->formatDosenName($row['nama_lengkap'] ?? null, $row['gelar_depan'] ?? null, $row['gelar_belakang'] ?? null),
                'nidn' => (string) ($row['nidn'] ?? ''),
                'bimbingan_terpakai' => $usageByDosen[$id] ?? 0,
                'kuota_bimbingan' => $quotaMax,
            ];
        }, $rows);
    }

    /**
     * Ambil seluruh jadwal aktif untuk daftar penjadwalan admin.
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
                   l.link AS lokasi_link
            FROM jadwal j
            JOIN tugas_akhir ta ON ta.id = j.tugas_akhir_id AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN users u ON u.id = m.user_id AND u.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            LEFT JOIN dosen d ON d.id = ta.dosen_pembimbing_id AND d.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = j.tahun_akademik_id AND tak.deleted_at IS NULL
            LEFT JOIN lokasi l ON l.id = j.lokasi_id AND l.deleted_at IS NULL
            WHERE j.deleted_at IS NULL
        ";

        $params = [];
        $trimmedSearch = trim($search);
        if ($trimmedSearch !== '') {
            $sql .= ' AND (m.nama_lengkap ILIKE ? OR m.nim ILIKE ? OR ta.judul ILIKE ? OR p.nama_prodi ILIKE ?)';
            $like = '%' . $trimmedSearch . '%';
            $params = [$like, $like, $like, $like];
        }

        $sql .= ' ORDER BY j.tanggal DESC, j.waktu_mulai DESC, j.created_at DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $result = [];
        foreach ($rows as $row) {
            $schedule = $this->hydrateScheduleRow($row);
            $schedule['penguji_ids'] = $this->getScheduleExaminerIds((string) $row['tugas_akhir_id'], (string) $row['type']);
            $result[] = $schedule;
        }

        return $result;
    }

    /**
     * Ambil jadwal berdasarkan tipe spesifik (sempro / skripsi).
     * Digunakan oleh subclass agar tidak duplikasi query utama.
     */
    public function getAllByType(string $type, string $search = ''): array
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
                   l.link AS lokasi_link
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

        $params = [$type];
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
            $schedule['penguji_ids'] = $this->getScheduleExaminerIds((string) $row['tugas_akhir_id'], $type);
            $result[] = $schedule;
        }

        return $result;
    }

    /**
     * Ambil daftar mahasiswa yang relevan untuk tipe tertentu.
     * sempro  : status bukan termasuk jalur skripsi
     * skripsi : status termasuk jalur skripsi
     */
    public function getStudentOptionsByType(string $type): array
    {
        if ($type === 'sempro') {
            $statuses = "('seminar_proposal')";
            $orderCase = "WHEN ta.status = 'seminar_proposal' THEN 0 ELSE 1";
        } else {
            $statuses = "('sidang_skripsi')";
            $orderCase = "WHEN ta.status = 'sidang_skripsi' THEN 0 ELSE 1";
        }

        $stmt = $this->db->query("
            SELECT ta.id AS tugas_akhir_id,
                   ta.status AS status_ta,
                   ta.judul,
                   ta.tahun_akademik_id,
                   m.id AS mahasiswa_id,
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
              AND ta.status IN {$statuses}
            ORDER BY CASE {$orderCase} END, m.nama_lengkap ASC
        ");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $options = [];
        foreach ($rows as $row) {
            $statusTa = (string) ($row['status_ta'] ?? '');
            $options[] = [
                'tugas_akhir_id' => (string) $row['tugas_akhir_id'],
                'nama'           => (string) $row['nama'],
                'nim'            => (string) $row['nim'],
                'prodi'          => (string) ($row['prodi'] ?? '-'),
                'judul'          => (string) ($row['judul'] ?? '-'),
                'pembimbing'     => $this->formatDosenName($row['dosen_nama'] ?? null, $row['gelar_depan'] ?? null, $row['gelar_belakang'] ?? null),
                'status_ta'      => $statusTa,
                'suggested_type' => $type,
                'penguji_ids'    => $this->getHistoricalExaminerIds((string) $row['tugas_akhir_id']),
            ];
        }

        return $options;
    }

    /**
     * Ambil daftar lokasi berdasarkan jenis pelaksanaan sesuai tipe jadwal.
     * sempro  → daring
     * skripsi → luring
     */
    public function getLokasiOptionsByType(string $type): array
    {
        $jenisFilter = $type === 'sempro' ? "= 'daring'" : "= 'luring'";

        $stmt = $this->db->query("
            SELECT id, gedung, ruangan, jenis_pelaksanaan, link
            FROM lokasi
            WHERE deleted_at IS NULL
              AND jenis_pelaksanaan {$jenisFilter}
            ORDER BY gedung ASC, ruangan ASC
        ");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $options = [];
        foreach ($rows as $row) {
            $jenis = strtolower((string) ($row['jenis_pelaksanaan'] ?? 'luring'));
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
                   l.link AS lokasi_link
            FROM jadwal j
            JOIN tugas_akhir ta ON ta.id = j.tugas_akhir_id AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN users u ON u.id = m.user_id AND u.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            LEFT JOIN dosen d ON d.id = ta.dosen_pembimbing_id AND d.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = j.tahun_akademik_id AND tak.deleted_at IS NULL
            LEFT JOIN lokasi l ON l.id = j.lokasi_id AND l.deleted_at IS NULL
            WHERE j.id = ?
              AND j.deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $detail = $this->hydrateScheduleRow($row);

        // Daftar penguji (jika ada)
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

        // Anggota kelompok pada tugas akhir yang sama (jika ada)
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
     * Ambil daftar mahasiswa / tugas akhir untuk dropdown "Nama Lengkap".
     */
    public function getStudentOptions(): array
    {
        $stmt = $this->db->query("
            SELECT ta.id AS tugas_akhir_id,
                   ta.status AS status_ta,
                   ta.judul,
                   ta.tahun_akademik_id,
                   m.id AS mahasiswa_id,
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
              AND ta.status <> 'tidak_lulus'
            ORDER BY CASE
                WHEN ta.status IN ('seminar_proposal', 'sidang_skripsi') THEN 0
                WHEN ta.status IN ('pengajuan_seminar', 'bimbingan_skripsi') THEN 1
                ELSE 2
            END, m.nama_lengkap ASC
        ");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $options = [];
        foreach ($rows as $row) {
            $statusTa = (string) ($row['status_ta'] ?? '');
            $options[] = [
                'tugas_akhir_id' => (string) $row['tugas_akhir_id'],
                'nama'           => (string) $row['nama'],
                'nim'            => (string) $row['nim'],
                'prodi'          => (string) ($row['prodi'] ?? '-'),
                'judul'          => (string) ($row['judul'] ?? '-'),
                'pembimbing'     => $this->formatDosenName($row['dosen_nama'] ?? null, $row['gelar_depan'] ?? null, $row['gelar_belakang'] ?? null),
                'status_ta'      => $statusTa,
                'suggested_type' => in_array($statusTa, ['bimbingan_skripsi', 'sidang_skripsi', 'revisi_skripsi'], true) ? 'skripsi' : 'sempro',
                'penguji_ids'    => $this->getHistoricalExaminerIds((string) $row['tugas_akhir_id']),
            ];
        }

        return $options;
    }

    /**
     * Ambil daftar lokasi aktif dari tabel lokasi untuk dropdown "Lokasi".
     */
    public function getLokasiOptions(): array
    {
        $stmt = $this->db->query('
            SELECT id, gedung, ruangan, jenis_pelaksanaan, link
            FROM lokasi
            WHERE deleted_at IS NULL
            ORDER BY gedung ASC, ruangan ASC
        ');
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $options = [];
        foreach ($rows as $row) {
            $jenis = strtolower((string) ($row['jenis_pelaksanaan'] ?? 'luring'));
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
     * Simpan jadwal baru ke tabel jadwal.
     */
    public function create(array $data, string $userId): string
    {
        $taId = (string) ($data['tugas_akhir_id'] ?? '');
        $type = (string) ($data['type'] ?? 'sempro');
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

            $stmt = $this->db->prepare('
                INSERT INTO jadwal (
                    id, tugas_akhir_id, lokasi_id, status, type, tahun_akademik_id,
                    tanggal, waktu_mulai, waktu_selesai, created_at
                ) VALUES (?, ?, ?, TRUE, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
            ');
            $stmt->execute([
                $id,
                $taId,
                $lokasiId,
                $type,
                $tahunAkademikId,
                $tanggal,
                $waktuMulai,
                $waktuSelesai,
            ]);

            $this->saveExaminers($taId, $type, (array) ($data['penguji_ids'] ?? []), false);
            $this->assertNoDosenScheduleConflicts($taId, $type, $tanggal, $waktuMulai, $waktuSelesai, $id);

            $logStmt = $this->db->prepare("
                INSERT INTO log_tugas_akhir (
                    id, tugas_akhir_id, user_id, tipe, aktivitas,
                    status_lama, status_baru, keterangan, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
            ");
            $logStmt->execute([
                Uuid::uuid4()->toString(),
                $taId,
                $userId,
                $type,
                $type === 'sempro' ? 'Penjadwalan Seminar Proposal' : 'Penjadwalan Sidang Skripsi',
                (string) $ta['status'],
                (string) $ta['status'],
                "Jadwal ditentukan pada {$tanggal} pukul {$waktuMulai}-{$waktuSelesai}.",
            ]);

            AuditTrailModel::log('CREATE', 'jadwal', [
                'id'                => $id,
                'tugas_akhir_id'    => $taId,
                'lokasi_id'         => $lokasiId,
                'type'              => $type,
                'tahun_akademik_id' => $tahunAkademikId,
                'tanggal'           => $tanggal,
                'waktu_mulai'       => $waktuMulai,
                'waktu_selesai'     => $waktuSelesai,
            ], [], $userId, $this->db);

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

        $taId = (string) ($data['tugas_akhir_id'] ?? '');
        $type = (string) ($data['type'] ?? 'sempro');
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
                WHERE id = ? AND deleted_at IS NULL
                FOR UPDATE
            ');
            $curStmt->execute([$id]);
            $current = $curStmt->fetch(PDO::FETCH_ASSOC);

            if (!$current) {
                if (!$hasOuterTx && $this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                return false;
            }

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
                SET tugas_akhir_id = ?,
                    lokasi_id = ?,
                    type = ?,
                    tahun_akademik_id = ?,
                    tanggal = ?,
                    waktu_mulai = ?,
                    waktu_selesai = ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ');
            $upd->execute([
                $taId,
                $lokasiId,
                $type,
                $tahunAkademikId,
                $tanggal,
                $waktuMulai,
                $waktuSelesai,
                $id,
            ]);

            $this->saveExaminers($taId, $type, (array) ($data['penguji_ids'] ?? []), true);
            $this->assertNoDosenScheduleConflicts($taId, $type, $tanggal, $waktuMulai, $waktuSelesai, $id);

            $logStmt = $this->db->prepare("
                INSERT INTO log_tugas_akhir (
                    id, tugas_akhir_id, user_id, tipe, aktivitas,
                    status_lama, status_baru, keterangan, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
            ");
            $logStmt->execute([
                Uuid::uuid4()->toString(),
                $taId,
                $userId,
                $type,
                $type === 'sempro' ? 'Pembaruan Jadwal Seminar Proposal' : 'Pembaruan Jadwal Sidang Skripsi',
                (string) $ta['status'],
                (string) $ta['status'],
                "Jadwal diperbarui ke {$tanggal} pukul {$waktuMulai}-{$waktuSelesai}.",
            ]);

            AuditTrailModel::log('UPDATE', 'jadwal', [
                'id'                => $id,
                'tugas_akhir_id'    => $taId,
                'lokasi_id'         => $lokasiId,
                'type'              => $type,
                'tahun_akademik_id' => $tahunAkademikId,
                'tanggal'           => $tanggal,
                'waktu_mulai'       => $waktuMulai,
                'waktu_selesai'     => $waktuSelesai,
            ], [
                'id'                => $id,
                'tugas_akhir_id'    => $current['tugas_akhir_id'],
                'lokasi_id'         => $current['lokasi_id'],
                'type'              => $current['type'],
                'tahun_akademik_id' => $current['tahun_akademik_id'],
                'tanggal'           => $current['tanggal'],
                'waktu_mulai'       => $current['waktu_mulai'],
                'waktu_selesai'     => $current['waktu_selesai'],
            ], $userId, $this->db);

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
                WHERE j.id = ? AND j.deleted_at IS NULL
                FOR UPDATE OF j
            ');
            $curStmt->execute([$id]);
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
            $del->execute([$id]);

            if (!empty($current['tugas_akhir_id'])) {
                $logStmt = $this->db->prepare("
                    INSERT INTO log_tugas_akhir (
                        id, tugas_akhir_id, user_id, tipe, aktivitas,
                        status_lama, status_baru, keterangan, created_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
                ");
                $logStmt->execute([
                    Uuid::uuid4()->toString(),
                    (string) $current['tugas_akhir_id'],
                    $userId,
                    (string) ($current['type'] ?? 'sempro'),
                    'Penghapusan Jadwal',
                    (string) ($current['ta_status'] ?? 'seminar_proposal'),
                    (string) ($current['ta_status'] ?? 'seminar_proposal'),
                    'Jadwal pada tanggal ' . ($current['tanggal'] ?? '-') . ' dihapus oleh admin.',
                ]);
            }

            AuditTrailModel::log('DELETE', 'jadwal', [
                'id'         => $id,
                'deleted_at' => date('Y-m-d H:i:s'),
            ], [
                'id'             => $id,
                'tugas_akhir_id' => $current['tugas_akhir_id'],
                'lokasi_id'      => $current['lokasi_id'],
                'type'           => $current['type'],
                'tanggal'        => $current['tanggal'],
                'waktu_mulai'    => $current['waktu_mulai'],
                'waktu_selesai'  => $current['waktu_selesai'],
            ], $userId, $this->db);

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

    private function resolveLocationId(array $data, string $type): int
    {
        if ($type !== 'sempro') {
            $locationId = (int) ($data['ruangan'] ?? $data['lokasi_id'] ?? 0);
            if ($locationId <= 0) {
                throw new RuntimeException('Ruangan sidang wajib dipilih.');
            }
            return $locationId;
        }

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

        // Skema menyimpan link pada lokasi, sementara jadwal hanya menyimpan lokasi_id.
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
        $dosenStmt = $this->db->prepare("SELECT COUNT(*) FROM dosen WHERE deleted_at IS NULL AND id IN ({$placeholders})");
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

        $expectedStatus = $type === 'sempro' ? 'seminar_proposal' : 'sidang_skripsi';
        if ((string) $ta['status'] !== $expectedStatus) {
            throw new RuntimeException(
                $type === 'sempro'
                    ? 'Mahasiswa belum berada pada tahap seminar proposal yang siap dijadwalkan.'
                    : 'Mahasiswa belum berada pada tahap sidang skripsi yang siap dijadwalkan.'
            );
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
        if ($type === 'sempro' && $locationType !== 'daring') {
            throw new RuntimeException('Seminar proposal harus menggunakan lokasi daring dengan link rapat.');
        }
        if ($type === 'skripsi' && $locationType !== 'luring') {
            throw new RuntimeException('Sidang skripsi harus menggunakan ruangan luring.');
        }
        if ($locationType === 'daring') {
            $link = trim((string) ($lokasi['link'] ?? ''));
            $parts = parse_url($link);
            if (!filter_var($link, FILTER_VALIDATE_URL) || !in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)) {
                throw new RuntimeException('Lokasi daring harus memiliki link http atau https yang valid.');
            }
        }

        // Cek bentrok jadwal di lokasi & tanggal yang sama
        $roomSql = '
            SELECT id, waktu_mulai, waktu_selesai
            FROM jadwal
            WHERE lokasi_id = ?
              AND tanggal = ?
              AND status = TRUE
              AND deleted_at IS NULL
              AND waktu_mulai < ?
              AND waktu_selesai > ?
        ';
        $roomParams = [$lokasiId, $tanggal, $waktuSelesai, $waktuMulai];
        if ($excludeId !== null) {
            $roomSql .= ' AND id <> ?';
            $roomParams[] = $excludeId;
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

        // Cek apakah mahasiswa sudah memiliki jadwal aktif pada tipe yang sama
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
            throw new RuntimeException(
                'Mahasiswa ini sudah memiliki jadwal aktif untuk '
                . ($type === 'sempro' ? 'Seminar Proposal' : 'Sidang Skripsi')
                . ' pada tanggal ' . $dupRow['tanggal'] . '.'
            );
        }

        return $ta;
    }

    /**
     * Memastikan tidak ada dosen pembimbing maupun penguji yang bentrok jadwal
     * pada tanggal dan rentang waktu yang sama (termasuk di lokasi berbeda),
     * kecuali untuk mahasiswa dalam kelompok yang sama.
     */
    private function assertNoDosenScheduleConflicts(
        string $taId,
        string $type,
        string $tanggal,
        string $waktuMulai,
        string $waktuSelesai,
        ?string $excludeJadwalId = null
    ): void {
        $dosenIds = array_values(array_unique(array_filter(
            array_merge(
                $this->getAdvisorIdsForTugasAkhir($taId),
                $this->getScheduleExaminerIds($taId, $type)
            ),
            static fn($v): bool => trim((string) $v) !== ''
        )));

        if (empty($dosenIds)) {
            return;
        }

        $kelompokStmt = $this->db->prepare('
            SELECT m.kelompok_id
            FROM tugas_akhir ta
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            WHERE ta.id = ? AND ta.deleted_at IS NULL
            LIMIT 1
        ');
        $kelompokStmt->execute([$taId]);
        $kelompokId = $kelompokStmt->fetchColumn();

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
        $type = strtolower((string) ($row['type'] ?? 'sempro'));
        $isActive = !empty($row['status']);

        $now = new \DateTimeImmutable('now', new \DateTimeZone('Asia/Jakarta'));
        $endDt = \DateTimeImmutable::createFromFormat(
            'Y-m-d H:i',
            (string) $row['tanggal'] . ' ' . (string) $row['waktu_selesai'],
            new \DateTimeZone('Asia/Jakarta')
        );

        if (!$isActive) {
            $statusLabel = 'Nonaktif';
        } elseif ($endDt !== false && $endDt <= $now) {
            $statusLabel = 'Terlaksana';
        } else {
            $statusLabel = 'Belum Terlaksana';
        }

        $jenis = strtolower((string) ($row['jenis_pelaksanaan'] ?? 'luring'));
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
            'tipe'              => $type === 'skripsi' ? 'Sidang Skripsi' : 'Seminar Proposal',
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
}

