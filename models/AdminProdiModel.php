<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AuditTrailModel.php';

use Ramsey\Uuid\Uuid;

class AdminProdiModel
{
    private PDO $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Mengambil semua data program studi aktif.
     */
    public function getAll(?string $search = null): array
    {
        $sql = '
            SELECT 
                p.id,
                p.kode_prodi,
                p.nama_prodi,
                p.jenjang,
                p.created_at,
                p.updated_at,
                (SELECT COUNT(*) FROM mahasiswa m WHERE m.prodi_id = p.id AND m.deleted_at IS NULL) AS total_mahasiswa,
                (SELECT COUNT(*) FROM dosen d WHERE d.prodi_id = p.id AND d.deleted_at IS NULL) AS total_dosen
            FROM prodi p
            WHERE p.deleted_at IS NULL
        ';

        $params = [];
        if ($search !== null && trim($search) !== '') {
            $keyword = '%' . trim($search) . '%';
            $sql .= ' AND (
                p.kode_prodi ILIKE ? OR
                p.nama_prodi ILIKE ? OR
                p.jenjang ILIKE ?
            )';
            $params = [$keyword, $keyword, $keyword];
        }

        $sql .= ' ORDER BY p.nama_prodi ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Menghitung total data program studi aktif untuk pagination.
     */
    public function countAll(?string $search = null): int
    {
        $sql = '
            SELECT COUNT(*)
            FROM prodi p
            WHERE p.deleted_at IS NULL
        ';

        $params = [];
        if ($search !== null && trim($search) !== '') {
            $keyword = '%' . trim($search) . '%';
            $sql .= ' AND (
                p.kode_prodi ILIKE ? OR
                p.nama_prodi ILIKE ? OR
                p.jenjang ILIKE ?
            )';
            $params = [$keyword, $keyword, $keyword];
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Mengambil data program studi aktif dengan pagination.
     */
    public function getPaginated(?string $search = null, int $page = 1, int $perPage = 10): array
    {
        $offset = ($page - 1) * $perPage;
        $sql = '
            SELECT 
                p.id,
                p.kode_prodi,
                p.nama_prodi,
                p.jenjang,
                p.created_at,
                p.updated_at,
                (SELECT COUNT(*) FROM mahasiswa m WHERE m.prodi_id = p.id AND m.deleted_at IS NULL) AS total_mahasiswa,
                (SELECT COUNT(*) FROM dosen d WHERE d.prodi_id = p.id AND d.deleted_at IS NULL) AS total_dosen
            FROM prodi p
            WHERE p.deleted_at IS NULL
        ';

        $params = [];
        if ($search !== null && trim($search) !== '') {
            $keyword = '%' . trim($search) . '%';
            $sql .= ' AND (
                p.kode_prodi ILIKE ? OR
                p.nama_prodi ILIKE ? OR
                p.jenjang ILIKE ?
            )';
            $params = [$keyword, $keyword, $keyword];
        }

        $sql .= ' ORDER BY p.nama_prodi ASC LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil detail satu data program studi berdasarkan ID.
     */
    public function getById(string $id): ?array
    {
        if (!Uuid::isValid($id)) {
            return null;
        }
        $stmt = $this->db->prepare('
            SELECT 
                p.id,
                p.kode_prodi,
                p.nama_prodi,
                p.jenjang,
                p.created_at,
                p.updated_at,
                (SELECT COUNT(*) FROM mahasiswa m WHERE m.prodi_id = p.id AND m.deleted_at IS NULL) AS total_mahasiswa,
                (SELECT COUNT(*) FROM dosen d WHERE d.prodi_id = p.id AND d.deleted_at IS NULL) AS total_dosen
            FROM prodi p
            WHERE p.id = ? 
              AND p.deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /**
     * Cek apakah kode_prodi sudah terdaftar pada tabel prodi.
     */
    public function isKodeProdiExists(string $kodeProdi, ?string $excludeId = null): bool
    {
        if ($excludeId === null) {
            $stmt = $this->db->prepare('
                SELECT 1 FROM prodi
                WHERE LOWER(kode_prodi) = LOWER(?)
                  AND deleted_at IS NULL
                LIMIT 1
            ');
            $stmt->execute([trim($kodeProdi)]);
        } else {
            $stmt = $this->db->prepare('
                SELECT 1 FROM prodi
                WHERE LOWER(kode_prodi) = LOWER(?)
                  AND deleted_at IS NULL
                  AND id != ?
                LIMIT 1
            ');
            $stmt->execute([trim($kodeProdi), $excludeId]);
        }

        return (bool) $stmt->fetchColumn();
    }

    /**
     * Membuat data program studi baru.
     */
    public function create(array $data): string
    {
        $id = Uuid::uuid4()->toString();
        $kodeProdi = strtoupper(trim($data['kode_prodi']));
        $namaProdi = trim($data['nama_prodi']);
        $jenjang   = trim($data['jenjang']);

        $stmt = $this->db->prepare('
            INSERT INTO prodi (id, kode_prodi, nama_prodi, jenjang, created_at)
            VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP)
        ');
        $stmt->execute([
            $id,
            $kodeProdi,
            $namaProdi,
            $jenjang,
        ]);

        AuditTrailModel::log('INSERT', 'prodi', [
            'id'         => $id,
            'kode_prodi' => $kodeProdi,
            'nama_prodi' => $namaProdi,
            'jenjang'    => $jenjang,
        ], [], null, $this->db);

        return $id;
    }

    /**
     * Memperbarui data program studi.
     */
    public function update(string $id, array $data): bool
    {
        $old = $this->getById($id);

        $kodeProdi = strtoupper(trim($data['kode_prodi']));
        $namaProdi = trim($data['nama_prodi']);
        $jenjang   = trim($data['jenjang']);

        $stmt = $this->db->prepare('
            UPDATE prodi
            SET kode_prodi = ?,
                nama_prodi = ?,
                jenjang = ?,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
              AND deleted_at IS NULL
        ');

        $result = $stmt->execute([
            $kodeProdi,
            $namaProdi,
            $jenjang,
            $id,
        ]);

        if ($result) {
            AuditTrailModel::log('UPDATE', 'prodi', [
                'id'         => $id,
                'kode_prodi' => $kodeProdi,
                'nama_prodi' => $namaProdi,
                'jenjang'    => $jenjang,
            ], $old ?: [], null, $this->db);
        }

        return $result;
    }

    /**
     * Soft delete program studi.
     */
    public function delete(string $id): bool
    {
        $old = $this->getById($id);

        $stmt = $this->db->prepare('
            UPDATE prodi
            SET deleted_at = CURRENT_TIMESTAMP
            WHERE id = ?
              AND deleted_at IS NULL
        ');
        $result = $stmt->execute([$id]);

        if ($result) {
            AuditTrailModel::log('DELETE', 'prodi', [
                'deleted_at' => date('Y-m-d H:i:s'),
            ], $old ?: ['id' => $id], null, $this->db);
        }

        return $result;
    }

    /**
     * Menghitung relasi mahasiswa dan dosen yang masih aktif terdaftar pada prodi ini.
     */
    public function countRelations(string $id): array
    {
        $mhsStmt = $this->db->prepare('
            SELECT COUNT(*) FROM mahasiswa
            WHERE prodi_id = ? AND deleted_at IS NULL
        ');
        $mhsStmt->execute([$id]);
        $mhsCount = (int)$mhsStmt->fetchColumn();

        $dsnStmt = $this->db->prepare('
            SELECT COUNT(*) FROM dosen
            WHERE prodi_id = ? AND deleted_at IS NULL
        ');
        $dsnStmt->execute([$id]);
        $dsnCount = (int)$dsnStmt->fetchColumn();

        return [
            'mahasiswa' => $mhsCount,
            'dosen'     => $dsnCount,
        ];
    }
}

