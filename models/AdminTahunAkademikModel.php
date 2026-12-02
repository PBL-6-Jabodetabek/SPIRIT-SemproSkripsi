<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AuditTrailModel.php';

use Ramsey\Uuid\Uuid;

class AdminTahunAkademikModel
{
    private PDO $db;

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
                semester ILIKE ? OR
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

        return $row === false ? null : $row;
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

        AuditTrailModel::log('INSERT', 'tahun_akademik', [
            'id'                    => $id,
            'tahun'                 => (int) $data['tahun'],
            'semester'              => trim($data['semester']),
            'is_active'             => $isActive,
            'open_sempro'           => $data['open_sempro'] ?? null,
            'close_sempro'          => $data['close_sempro'] ?? null,
            'open_skripsi'          => $data['open_skripsi'] ?? null,
            'close_skripsi'         => $data['close_skripsi'] ?? null,
            'kuota_bimbingan_dosen' => (int) ($data['kuota_bimbingan_dosen'] ?? 0),
            'min_sempro'            => isset($data['min_sempro']) && $data['min_sempro'] !== '' ? (int) $data['min_sempro'] : null,
            'min_skripsi'           => isset($data['min_skripsi']) && $data['min_skripsi'] !== '' ? (float) $data['min_skripsi'] : null,
        ], [], null, $this->db);

        return $id;
    }

    /**
     * Memperbarui data tahun akademik.
     */
    public function update(string $id, array $data): bool
    {
        if (!Uuid::isValid($id)) {
            return false;
        }

        $old = $this->getById($id);
        $isActive = !empty($data['is_active']);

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

        if ($result) {
            AuditTrailModel::log('UPDATE', 'tahun_akademik', [
                'id'                    => $id,
                'tahun'                 => (int) $data['tahun'],
                'semester'              => trim($data['semester']),
                'is_active'             => $isActive,
                'open_sempro'           => $data['open_sempro'] ?? null,
                'close_sempro'          => $data['close_sempro'] ?? null,
                'open_skripsi'          => $data['open_skripsi'] ?? null,
                'close_skripsi'         => $data['close_skripsi'] ?? null,
                'kuota_bimbingan_dosen' => (int) ($data['kuota_bimbingan_dosen'] ?? 0),
                'min_sempro'            => isset($data['min_sempro']) && $data['min_sempro'] !== '' ? (int) $data['min_sempro'] : null,
                'min_skripsi'           => isset($data['min_skripsi']) && $data['min_skripsi'] !== '' ? (float) $data['min_skripsi'] : null,
            ], $old ?: [], null, $this->db);
        }

        return $result;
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
            AuditTrailModel::log('DELETE', 'tahun_akademik', [
                'deleted_at' => date('Y-m-d H:i:s'),
            ], $old ?: ['id' => $id], null, $this->db);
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

