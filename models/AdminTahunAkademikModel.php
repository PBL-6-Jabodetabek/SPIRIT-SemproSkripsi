<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class AdminTahunAkademikModel
{
    private PDO $db;

    /**
     * Inisialisasi koneksi database pada model tahun akademik admin.
     */
    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Helper untuk binding nilai timestamp yang nullable.
     */
    private function bindNullableTimestamp(\PDOStatement $stmt, string $param, ?string $value): void
    {
        if ($value === null || trim($value) === '') {
            $stmt->bindValue($param, null, PDO::PARAM_NULL);
        } else {
            $stmt->bindValue($param, trim($value), PDO::PARAM_STR);
        }
    }

    /**
     * Helper untuk binding nilai integer yang nullable.
     */
    private function bindNullableInt(\PDOStatement $stmt, string $param, mixed $value): void
    {
        if ($value === null || $value === '') {
            $stmt->bindValue($param, null, PDO::PARAM_NULL);
        } else {
            $stmt->bindValue($param, (int) $value, PDO::PARAM_INT);
        }
    }

    /**
     * Helper untuk binding nilai float yang nullable.
     */
    private function bindNullableFloat(\PDOStatement $stmt, string $param, mixed $value): void
    {
        if ($value === null || $value === '') {
            $stmt->bindValue($param, null, PDO::PARAM_NULL);
        } else {
            $stmt->bindValue($param, (float) $value, PDO::PARAM_STR);
        }
    }

    /**
     * Membangun klausa WHERE untuk pencarian data tahun akademik.
     */
    private function buildWhere(?string $search): array
    {
        $sql = ' WHERE deleted_at IS NULL';
        $params = [];

        if ($search !== null && trim($search) !== '') {
            $keyword = '%' . trim($search) . '%';
            $sql .= ' AND (
                CAST(tahun AS TEXT) ILIKE ? OR
                semester::text ILIKE ? OR
                CONCAT(CAST(tahun AS TEXT), \'/\', CAST(tahun + 1 AS TEXT)) ILIKE ?
            )';
            $params = [$keyword, $keyword, $keyword];
        }

        return [$sql, $params];
    }

    /**
     * Mengambil semua data tahun akademik aktif (tidak terhapus).
     */
    public function getAll(?string $search = null): array
    {
        [$whereSql, $params] = $this->buildWhere($search);

        $sql = '
            SELECT 
                id,
                tahun,
                semester,
                is_active,
                open_sempro,
                close_sempro,
                open_skripsi,
                close_skripsi,
                kuota_bimbingan_dosen,
                min_sempro,
                min_skripsi,
                open_sempro AS tanggal_buka_regis_sempro,
                close_sempro AS tanggal_tutup_regis_sempro,
                open_skripsi AS tanggal_buka_regis_skripsi,
                close_skripsi AS tanggal_tutup_regis_skripsi,
                min_sempro AS nilai_minimum_sempro,
                min_skripsi AS nilai_minimum_skripsi,
                created_at,
                updated_at
            FROM tahun_akademik
        ' . $whereSql . ' ORDER BY tahun DESC, semester ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Menghitung total data tahun akademik untuk pagination.
     */
    public function countAll(?string $search = null): int
    {
        [$whereSql, $params] = $this->buildWhere($search);

        $sql = 'SELECT COUNT(*) FROM tahun_akademik' . $whereSql;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Mengambil data tahun akademik dengan pagination.
     */
    public function getPaginated(?string $search = null, int $page = 1, int $perPage = 10): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        [$whereSql, $params] = $this->buildWhere($search);

        $sql = '
            SELECT 
                id,
                tahun,
                semester,
                is_active,
                open_sempro,
                close_sempro,
                open_skripsi,
                close_skripsi,
                kuota_bimbingan_dosen,
                min_sempro,
                min_skripsi,
                open_sempro AS tanggal_buka_regis_sempro,
                close_sempro AS tanggal_tutup_regis_sempro,
                open_skripsi AS tanggal_buka_regis_skripsi,
                close_skripsi AS tanggal_tutup_regis_skripsi,
                min_sempro AS nilai_minimum_sempro,
                min_skripsi AS nilai_minimum_skripsi,
                created_at,
                updated_at
            FROM tahun_akademik
        ' . $whereSql . ' ORDER BY tahun DESC, semester ASC LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil satu data tahun akademik berdasarkan ID.
     */
    public function getById(string $id): ?array
    {
        if (!Uuid::isValid($id)) {
            return null;
        }

        $stmt = $this->db->prepare('
            SELECT 
                id,
                tahun,
                semester,
                is_active,
                open_sempro,
                close_sempro,
                open_skripsi,
                close_skripsi,
                kuota_bimbingan_dosen,
                min_sempro,
                min_skripsi,
                open_sempro AS tanggal_buka_regis_sempro,
                close_sempro AS tanggal_tutup_regis_sempro,
                open_skripsi AS tanggal_buka_regis_skripsi,
                close_skripsi AS tanggal_tutup_regis_skripsi,
                min_sempro AS nilai_minimum_sempro,
                min_skripsi AS nilai_minimum_skripsi,
                created_at,
                updated_at
            FROM tahun_akademik
            WHERE id = ? AND deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        $assigned = $this->getAssignedRubriks($id);
        $row['rubrik_sempro_id']  = $assigned['sempro']['id'] ?? null;
        $row['rubrik_sempro']     = $assigned['sempro']['nama'] ?? null;
        $row['rubrik_skripsi_id'] = $assigned['skripsi']['id'] ?? null;
        $row['rubrik_skripsi']    = $assigned['skripsi']['nama'] ?? null;

        return $row;
    }

    /**
     * Mengambil daftar rubrik penilaian aktif berdasarkan tipe ('sempro' atau 'skripsi').
     *
     * Technical Sketch:
     * - Tables: `rubrik` (id, nama, tipe, tahun_akademik_id, created_at, deleted_at) joined with `tahun_akademik` (tahun, semester, is_active)
     * - Filtering: Excludes soft-deleted rubriks (`r.deleted_at IS NULL`) and matches `LOWER(r.tipe::text) = LOWER(?)`
     * - Ordering: Active academic year first (`ta.is_active DESC, ta.tahun DESC, r.created_at DESC, r.nama ASC`)
     *
     * @param string $tipe Tipe rubrik (`sempro` atau `skripsi`)
     * @return array<int, array<string, mixed>> Daftar opsi rubrik penilaian
     */
    public function getRubrikOptions(string $tipe): array
    {
        $stmt = $this->db->prepare('
            SELECT r.id, r.nama, r.tipe, r.tahun_akademik_id, ta.tahun, ta.semester, ta.is_active AS tahun_akademik_aktif
            FROM rubrik r
            JOIN tahun_akademik ta ON ta.id = r.tahun_akademik_id AND ta.deleted_at IS NULL
            WHERE r.deleted_at IS NULL
              AND LOWER(r.tipe::text) = LOWER(?)
            ORDER BY ta.is_active DESC, ta.tahun DESC, r.created_at DESC, r.nama ASC
        ');
        $stmt->execute([strtolower(trim($tipe))]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Mengambil rubrik Sempro dan Skripsi terbaru yang terhubung ke tahun akademik tertentu.
     *
     * Technical Sketch:
     * - Table: `rubrik` (`id, nama, tipe, tahun_akademik_id`) filtered by `tahun_akademik_id = ? AND deleted_at IS NULL`
     * - Resolution: Ordered by `created_at DESC`, selecting the first row per tipe (`sempro`, `skripsi`) to match grading model lookup semantics
     *
     * @param string $tahunAkademikId UUID v4 tahun akademik
     * @return array{sempro: ?array<string, mixed>, skripsi: ?array<string, mixed>} Pasangan rubrik sempro dan skripsi aktif
     */
    public function getAssignedRubriks(string $tahunAkademikId): array
    {
        $assigned = ['sempro' => null, 'skripsi' => null];
        if (!Uuid::isValid($tahunAkademikId)) {
            return $assigned;
        }

        $stmt = $this->db->prepare('
            SELECT id, nama, tipe, tahun_akademik_id
            FROM rubrik
            WHERE tahun_akademik_id = ?
              AND deleted_at IS NULL
            ORDER BY created_at DESC
        ');
        $stmt->execute([$tahunAkademikId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($rows as $row) {
            $tipe = strtolower(trim((string) ($row['tipe'] ?? '')));
            if (in_array($tipe, ['sempro', 'skripsi'], true) && $assigned[$tipe] === null) {
                $assigned[$tipe] = $row;
            }
        }

        return $assigned;
    }

    /**
     * Memvalidasi apakah rubrik aktif dengan ID dan tipe tertentu tersedia di database.
     *
     * Technical Sketch:
     * - Validation: Returns false immediately when `$rubrikId` is not a valid UUID v4
     * - Query: Prepared `SELECT 1 FROM rubrik WHERE id = ? AND LOWER(tipe::text) = LOWER(?) AND deleted_at IS NULL LIMIT 1`
     *
     * @param string $rubrikId UUID v4 rubrik penilaian
     * @param string $tipe Tipe rubrik (`sempro` atau `skripsi`)
     * @return bool True jika rubrik aktif ditemukan dengan tipe yang sesuai
     */
    public function rubrikExistsWithType(string $rubrikId, string $tipe): bool
    {
        if (!Uuid::isValid($rubrikId)) {
            return false;
        }

        $stmt = $this->db->prepare('
            SELECT 1
            FROM rubrik
            WHERE id = ?
              AND LOWER(tipe::text) = LOWER(?)
              AND deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([$rubrikId, strtolower(trim($tipe))]);

        return (bool) $stmt->fetchColumn();
    }

    /**
     * Menghubungkan rubrik terpilih ke tahun akademik tertentu dan memprioritaskannya sebagai rubrik aktif periode ini.
     *
     * Technical Sketch:
     * - Table: `rubrik` (`tahun_akademik_id`, `created_at`, `updated_at`)
     * - Strategy: Updates `tahun_akademik_id = ?`, `created_at = CURRENT_TIMESTAMP`, and `updated_at = CURRENT_TIMESTAMP`
     *   for the selected rubrik matching `id` and `tipe` so `ORDER BY created_at DESC LIMIT 1` in grading models resolves it deterministically.
     *
     * @param string $tahunAkademikId UUID v4 tahun akademik target
     * @param ?string $rubrikId UUID v4 rubrik terpilih atau null jika tidak diubah
     * @param string $tipe Tipe rubrik (`sempro` atau `skripsi`)
     * @return void
     */
    private function assignRubrikToAcademicYear(string $tahunAkademikId, ?string $rubrikId, string $tipe): void
    {
        if ($rubrikId === null || !Uuid::isValid($rubrikId)) {
            return;
        }

        $stmt = $this->db->prepare('
            UPDATE rubrik
            SET tahun_akademik_id = ?,
                created_at = CURRENT_TIMESTAMP,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
              AND LOWER(tipe::text) = LOWER(?)
              AND deleted_at IS NULL
        ');
        $stmt->execute([$tahunAkademikId, $rubrikId, strtolower(trim($tipe))]);
    }

    /**
     * Mengecek apakah kombinasi tahun dan semester sudah terdaftar.
     */
    public function isDuplicate(int $tahun, string $semester, ?string $excludeId = null): bool
    {
        $sql = '
            SELECT 1 FROM tahun_akademik 
            WHERE tahun = ? 
              AND LOWER(semester::text) = LOWER(?) 
              AND deleted_at IS NULL
        ';
        $params = [$tahun, trim($semester)];

        if ($excludeId !== null && Uuid::isValid($excludeId)) {
            $sql .= ' AND id != ?';
            $params[] = $excludeId;
        }

        $sql .= ' LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Menyimpan data tahun akademik baru.
     */
    public function create(array $data): string
    {
        $id = Uuid::uuid4()->toString();
        $isActive = !empty($data['is_active']);

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            // Jika diset sebagai aktif, nonaktifkan tahun akademik lain yang aktif
            if ($isActive) {
                $this->db->exec('
                    UPDATE tahun_akademik 
                    SET is_active = FALSE 
                    WHERE deleted_at IS NULL
                ');
            }

            $stmt = $this->db->prepare('
                INSERT INTO tahun_akademik (
                    id,
                    tahun,
                    semester,
                    is_active,
                    open_sempro,
                    close_sempro,
                    open_skripsi,
                    close_skripsi,
                    kuota_bimbingan_dosen,
                    min_sempro,
                    min_skripsi,
                    created_at
                ) VALUES (
                    :id,
                    :tahun,
                    :semester,
                    :is_active,
                    :open_sempro,
                    :close_sempro,
                    :open_skripsi,
                    :close_skripsi,
                    :kuota_bimbingan_dosen,
                    :min_sempro,
                    :min_skripsi,
                    CURRENT_TIMESTAMP
                )
            ');

            $stmt->bindValue(':id', $id);
            $stmt->bindValue(':tahun', (int) $data['tahun'], PDO::PARAM_INT);
            $stmt->bindValue(':semester', trim($data['semester']));
            $stmt->bindValue(':is_active', $isActive, PDO::PARAM_BOOL);
            $stmt->bindValue(':kuota_bimbingan_dosen', (int) ($data['kuota_bimbingan_dosen'] ?? 0), PDO::PARAM_INT);

            $this->bindNullableTimestamp($stmt, ':open_sempro', $data['open_sempro'] ?? null);
            $this->bindNullableTimestamp($stmt, ':close_sempro', $data['close_sempro'] ?? null);
            $this->bindNullableTimestamp($stmt, ':open_skripsi', $data['open_skripsi'] ?? null);
            $this->bindNullableTimestamp($stmt, ':close_skripsi', $data['close_skripsi'] ?? null);

            $stmt->bindValue(':min_sempro', (int) ($data['min_sempro'] ?? 0), PDO::PARAM_INT);
            $stmt->bindValue(':min_skripsi', (string) (float) ($data['min_skripsi'] ?? 0), PDO::PARAM_STR);

            $stmt->execute();

            $this->assignRubrikToAcademicYear($id, $data['rubrik_sempro_id'] ?? null, 'sempro');
            $this->assignRubrikToAcademicYear($id, $data['rubrik_skripsi_id'] ?? null, 'skripsi');

            if (!$hasOuterTx) {
                $this->db->commit();
            }

            return $id;
        } catch (Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Memperbarui data tahun akademik.
     */
    public function update(string $id, array $data): bool
    {
        if (!Uuid::isValid($id)) {
            return false;
        }

        $isActive = !empty($data['is_active']);

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            // Jika diset sebagai aktif, nonaktifkan tahun akademik lain yang aktif
            if ($isActive) {
                $deactStmt = $this->db->prepare('
                    UPDATE tahun_akademik 
                    SET is_active = FALSE 
                    WHERE id != ? AND deleted_at IS NULL
                ');
                $deactStmt->execute([$id]);
            }

            $stmt = $this->db->prepare('
                UPDATE tahun_akademik SET
                    tahun = :tahun,
                    semester = :semester,
                    is_active = :is_active,
                    open_sempro = :open_sempro,
                    close_sempro = :close_sempro,
                    open_skripsi = :open_skripsi,
                    close_skripsi = :close_skripsi,
                    kuota_bimbingan_dosen = :kuota_bimbingan_dosen,
                    min_sempro = :min_sempro,
                    min_skripsi = :min_skripsi,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = :id AND deleted_at IS NULL
            ');

            $stmt->bindValue(':tahun', (int) $data['tahun'], PDO::PARAM_INT);
            $stmt->bindValue(':semester', trim($data['semester']));
            $stmt->bindValue(':is_active', $isActive, PDO::PARAM_BOOL);
            $stmt->bindValue(':kuota_bimbingan_dosen', (int) ($data['kuota_bimbingan_dosen'] ?? 0), PDO::PARAM_INT);

            $this->bindNullableTimestamp($stmt, ':open_sempro', $data['open_sempro'] ?? null);
            $this->bindNullableTimestamp($stmt, ':close_sempro', $data['close_sempro'] ?? null);
            $this->bindNullableTimestamp($stmt, ':open_skripsi', $data['open_skripsi'] ?? null);
            $this->bindNullableTimestamp($stmt, ':close_skripsi', $data['close_skripsi'] ?? null);

            $stmt->bindValue(':min_sempro', (int) ($data['min_sempro'] ?? 0), PDO::PARAM_INT);
            $stmt->bindValue(':min_skripsi', (string) (float) ($data['min_skripsi'] ?? 0), PDO::PARAM_STR);

            $stmt->bindValue(':id', $id);

            $result = $stmt->execute();

            $this->assignRubrikToAcademicYear($id, $data['rubrik_sempro_id'] ?? null, 'sempro');
            $this->assignRubrikToAcademicYear($id, $data['rubrik_skripsi_id'] ?? null, 'skripsi');

            if (!$hasOuterTx) {
                $this->db->commit();
            }

            return $result;
        } catch (Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Menghapus (soft delete) data tahun akademik.
     */
    public function delete(string $id): bool
    {
        if (!Uuid::isValid($id)) {
            return false;
        }

        $old = $this->getById($id);

        $stmt = $this->db->prepare('
            UPDATE tahun_akademik 
            SET deleted_at = CURRENT_TIMESTAMP 
            WHERE id = ? AND deleted_at IS NULL
        ');
        $result = $stmt->execute([$id]);

        if ($result) {
        }

        return $result;
    }

    /**
     * Mengecek apakah tahun akademik sedang direferensikan pada tabel lain yang aktif.
     */
    public function isReferenced(string $id): bool
    {
        if (!Uuid::isValid($id)) {
            return false;
        }

        $tables = ['topik_dosen', 'tugas_akhir', 'jadwal', 'bimbingan', 'rubrik'];
        foreach ($tables as $table) {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM {$table} WHERE tahun_akademik_id = ? AND deleted_at IS NULL");
            $stmt->execute([$id]);
            if (((int) $stmt->fetchColumn()) > 0) {
                return true;
            }
        }

        return false;
    }
}

