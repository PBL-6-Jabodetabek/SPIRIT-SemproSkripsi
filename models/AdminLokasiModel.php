<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AuditTrailModel.php';

class AdminLokasiModel
{
    private PDO $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Membangun klausa WHERE untuk pencarian lokasi.
     */
    private function buildWhere(?string $search): array
    {
        $sql = ' WHERE deleted_at IS NULL';
        $params = [];

        if ($search !== null && trim($search) !== '') {
            $keyword = '%' . trim($search) . '%';
            $sql .= ' AND (
                gedung ILIKE ? OR
                ruangan ILIKE ? OR
                CAST(jenis_pelaksanaan AS TEXT) ILIKE ? OR
                link ILIKE ? OR
                CONCAT(gedung, \' \', ruangan) ILIKE ? OR
                CONCAT(gedung, \' - \', ruangan) ILIKE ?
            )';
            $params = [$keyword, $keyword, $keyword, $keyword, $keyword, $keyword];
        }

        return [$sql, $params];
    }

    /**
     * Mengambil semua data lokasi aktif.
     */
    public function getAll(?string $search = null): array
    {
        [$whereSql, $params] = $this->buildWhere($search);

        $sql = '
            SELECT 
                id,
                gedung,
                ruangan,
                jenis_pelaksanaan,
                link,
                CONCAT(gedung, \' - \', ruangan) AS nama,
                CASE WHEN jenis_pelaksanaan = \'daring\' THEN \'Online\' ELSE \'Offline\' END AS tipe,
                link AS keterangan,
                created_at,
                updated_at
            FROM lokasi
        ' . $whereSql . ' ORDER BY gedung ASC, ruangan ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Menghitung total data lokasi untuk pagination.
     */
    public function countAll(?string $search = null): int
    {
        [$whereSql, $params] = $this->buildWhere($search);

        $sql = 'SELECT COUNT(*) FROM lokasi' . $whereSql;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Mengambil data lokasi dengan pagination.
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
                gedung,
                ruangan,
                jenis_pelaksanaan,
                link,
                CONCAT(gedung, \' - \', ruangan) AS nama,
                CASE WHEN jenis_pelaksanaan = \'daring\' THEN \'Online\' ELSE \'Offline\' END AS tipe,
                link AS keterangan,
                created_at,
                updated_at
            FROM lokasi
        ' . $whereSql . ' ORDER BY gedung ASC, ruangan ASC LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil satu data lokasi berdasarkan ID.
     */
    public function getById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $stmt = $this->db->prepare('
            SELECT 
                id,
                gedung,
                ruangan,
                jenis_pelaksanaan,
                link,
                CONCAT(gedung, \' - \', ruangan) AS nama,
                CASE WHEN jenis_pelaksanaan = \'daring\' THEN \'Online\' ELSE \'Offline\' END AS tipe,
                link AS keterangan,
                created_at,
                updated_at
            FROM lokasi
            WHERE id = ? AND deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /**
     * Mengecek apakah kombinasi gedung dan ruangan sudah terdaftar.
     */
    public function isDuplicate(string $gedung, string $ruangan, ?int $excludeId = null): bool
    {
        $sql = '
            SELECT 1 FROM lokasi 
            WHERE LOWER(gedung) = LOWER(?) 
              AND LOWER(ruangan) = LOWER(?) 
              AND deleted_at IS NULL
        ';
        $params = [trim($gedung), trim($ruangan)];

        if ($excludeId !== null && $excludeId > 0) {
            $sql .= ' AND id != ?';
            $params[] = $excludeId;
        }

        $sql .= ' LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Menyimpan data lokasi baru.
     */
    public function create(array $data): int
    {
        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) {
            $this->db->beginTransaction();
        }

        try {
            $this->db->exec('LOCK TABLE lokasi IN EXCLUSIVE MODE');

            // Generate ID integer berikutnya secara otomatis jika tidak disediakan
            $id = isset($data['id']) && (int)$data['id'] > 0
                ? (int)$data['id']
                : (int)$this->db->query('SELECT COALESCE(MAX(id), 0) + 1 FROM lokasi')->fetchColumn();

            $gedung           = trim((string)($data['gedung'] ?? ''));
            $ruangan          = trim((string)($data['ruangan'] ?? ''));
            $jenisPelaksanaan = strtolower(trim((string)($data['jenis_pelaksanaan'] ?? 'daring')));
            $link             = isset($data['link']) && trim((string)$data['link']) !== '' ? trim((string)$data['link']) : null;

            $stmt = $this->db->prepare('
                INSERT INTO lokasi (
                    id,
                    gedung,
                    ruangan,
                    jenis_pelaksanaan,
                    link,
                    created_at
                ) VALUES (
                    :id,
                    :gedung,
                    :ruangan,
                    :jenis_pelaksanaan,
                    :link,
                    CURRENT_TIMESTAMP
                )
            ');

            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->bindValue(':gedung', $gedung, PDO::PARAM_STR);
            $stmt->bindValue(':ruangan', $ruangan, PDO::PARAM_STR);
            $stmt->bindValue(':jenis_pelaksanaan', $jenisPelaksanaan, PDO::PARAM_STR);

            if ($link === null) {
                $stmt->bindValue(':link', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindValue(':link', $link, PDO::PARAM_STR);
            }

            $stmt->execute();

            AuditTrailModel::log('INSERT', 'lokasi', [
                'id'                => $id,
                'gedung'            => $gedung,
                'ruangan'           => $ruangan,
                'jenis_pelaksanaan' => $jenisPelaksanaan,
                'link'              => $link,
            ], [], null, $this->db);

            if ($ownsTransaction && $this->db->inTransaction()) {
                $this->db->commit();
            }

            return $id;
        } catch (Throwable $e) {
            if ($ownsTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Memperbarui data lokasi.
     */
    public function update(int $id, array $data): bool
    {
        if ($id <= 0) {
            return false;
        }

        $old = $this->getById($id);
        if ($old === null) {
            return false;
        }

        $gedung           = trim((string)($data['gedung'] ?? ''));
        $ruangan          = trim((string)($data['ruangan'] ?? ''));
        $jenisPelaksanaan = strtolower(trim((string)($data['jenis_pelaksanaan'] ?? 'daring')));
        $link             = isset($data['link']) && trim((string)$data['link']) !== '' ? trim((string)$data['link']) : null;

        $stmt = $this->db->prepare('
            UPDATE lokasi SET
                gedung = :gedung,
                ruangan = :ruangan,
                jenis_pelaksanaan = :jenis_pelaksanaan,
                link = :link,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id AND deleted_at IS NULL
        ');

        $stmt->bindValue(':gedung', $gedung, PDO::PARAM_STR);
        $stmt->bindValue(':ruangan', $ruangan, PDO::PARAM_STR);
        $stmt->bindValue(':jenis_pelaksanaan', $jenisPelaksanaan, PDO::PARAM_STR);

        if ($link === null) {
            $stmt->bindValue(':link', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindValue(':link', $link, PDO::PARAM_STR);
        }

        $stmt->bindValue(':id', $id, PDO::PARAM_INT);

        $result = $stmt->execute();

        if ($result) {
            AuditTrailModel::log('UPDATE', 'lokasi', [
                'id'                => $id,
                'gedung'            => $gedung,
                'ruangan'           => $ruangan,
                'jenis_pelaksanaan' => $jenisPelaksanaan,
                'link'              => $link,
            ], $old, null, $this->db);
        }

        return $result;
    }

    /**
     * Menghapus (soft delete) data lokasi.
     */
    public function delete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        $old = $this->getById($id);
        if ($old === null) {
            return false;
        }

        $stmt = $this->db->prepare('
            UPDATE lokasi 
            SET deleted_at = CURRENT_TIMESTAMP 
            WHERE id = ? AND deleted_at IS NULL
        ');
        $result = $stmt->execute([$id]);

        if ($result) {
            AuditTrailModel::log('DELETE', 'lokasi', [
                'deleted_at' => date('Y-m-d H:i:s'),
            ], $old, null, $this->db);
        }

        return $result;
    }

    /**
     * Mengecek apakah lokasi sedang direferensikan pada tabel jadwal.
     */
    public function isReferenced(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        try {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM jadwal WHERE lokasi_id = ? AND deleted_at IS NULL');
            $stmt->execute([$id]);
            return ((int) $stmt->fetchColumn()) > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }
}

