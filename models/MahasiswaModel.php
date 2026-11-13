<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AuditTrailModel.php';

use Ramsey\Uuid\Uuid;

class MahasiswaModel
{
    private PDO $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Mengambil semua data mahasiswa aktif beserta info akun user dan prodi.
     */
    public function getAll(?string $search = null): array
    {
        $sql = '
            SELECT 
                m.id,
                m.nim,
                m.nama_lengkap,
                m.kelas,
                m.angkatan,
                m.alamat,
                m.no_telp,
                m.nama_ortu,
                m.no_telp_ortu,
                m.prodi_id,
                m.user_id,
                m.sertifikat,
                m.kelompok_id,
                m.created_at,
                m.updated_at,
                u.email,
                u.is_active,
                u.role,
                p.kode_prodi,
                p.nama_prodi,
                p.jenjang
            FROM mahasiswa m
            JOIN users u ON m.user_id = u.id
            LEFT JOIN prodi p ON m.prodi_id = p.id
            WHERE m.deleted_at IS NULL 
              AND u.deleted_at IS NULL
        ';

        $params = [];
        if ($search !== null && trim($search) !== '') {
            $keyword = '%' . trim($search) . '%';
            $sql .= ' AND (
                m.nama_lengkap ILIKE ? OR
                m.nim ILIKE ? OR
                m.kelas ILIKE ? OR
                m.angkatan ILIKE ? OR
                m.nama_ortu ILIKE ? OR
                m.no_telp_ortu ILIKE ? OR
                u.email ILIKE ? OR
                p.nama_prodi ILIKE ?
            )';
            $params = [$keyword, $keyword, $keyword, $keyword, $keyword, $keyword, $keyword, $keyword];
        }

        $sql .= ' ORDER BY m.nama_lengkap ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Menghitung total data mahasiswa aktif untuk pagination.
     */
    public function countAll(?string $search = null): int
    {
        $sql = '
            SELECT COUNT(*)
            FROM mahasiswa m
            JOIN users u ON m.user_id = u.id
            LEFT JOIN prodi p ON m.prodi_id = p.id
            WHERE m.deleted_at IS NULL 
              AND u.deleted_at IS NULL
        ';

        $params = [];
        if ($search !== null && trim($search) !== '') {
            $keyword = '%' . trim($search) . '%';
            $sql .= ' AND (
                m.nama_lengkap ILIKE ? OR
                m.nim ILIKE ? OR
                m.kelas ILIKE ? OR
                m.angkatan ILIKE ? OR
                m.nama_ortu ILIKE ? OR
                m.no_telp_ortu ILIKE ? OR
                u.email ILIKE ? OR
                p.nama_prodi ILIKE ?
            )';
            $params = [$keyword, $keyword, $keyword, $keyword, $keyword, $keyword, $keyword, $keyword];
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Mengambil data mahasiswa aktif dengan pagination dan pencarian.
     */
    public function getPaginated(?string $search = null, int $page = 1, int $perPage = 10): array
    {
        $offset = max(0, ($page - 1) * $perPage);

        $sql = '
            SELECT 
                m.id,
                m.nim,
                m.nama_lengkap,
                m.kelas,
                m.angkatan,
                m.alamat,
                m.no_telp,
                m.nama_ortu,
                m.no_telp_ortu,
                m.prodi_id,
                m.user_id,
                m.sertifikat,
                m.kelompok_id,
                m.created_at,
                m.updated_at,
                u.email,
                u.is_active,
                u.role,
                p.kode_prodi,
                p.nama_prodi,
                p.jenjang
            FROM mahasiswa m
            JOIN users u ON m.user_id = u.id
            LEFT JOIN prodi p ON m.prodi_id = p.id
            WHERE m.deleted_at IS NULL 
              AND u.deleted_at IS NULL
        ';

        $params = [];
        if ($search !== null && trim($search) !== '') {
            $keyword = '%' . trim($search) . '%';
            $sql .= ' AND (
                m.nama_lengkap ILIKE ? OR
                m.nim ILIKE ? OR
                m.kelas ILIKE ? OR
                m.angkatan ILIKE ? OR
                m.nama_ortu ILIKE ? OR
                m.no_telp_ortu ILIKE ? OR
                u.email ILIKE ? OR
                p.nama_prodi ILIKE ?
            )';
            $params = [$keyword, $keyword, $keyword, $keyword, $keyword, $keyword, $keyword, $keyword];
        }

        $sql .= ' ORDER BY m.nama_lengkap ASC LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil satu data mahasiswa berdasarkan ID.
     */
    public function getById(string $id): ?array
    {
        if (!Uuid::isValid($id)) {
            return null;
        }
        $stmt = $this->db->prepare('
            SELECT 
                m.id,
                m.nim,
                m.nama_lengkap,
                m.kelas,
                m.angkatan,
                m.alamat,
                m.no_telp,
                m.nama_ortu,
                m.no_telp_ortu,
                m.prodi_id,
                m.user_id,
                m.sertifikat,
                m.kelompok_id,
                m.created_at,
                m.updated_at,
                u.email,
                u.is_active,
                u.role,
                p.kode_prodi,
                p.nama_prodi,
                p.jenjang
            FROM mahasiswa m
            JOIN users u ON m.user_id = u.id
            LEFT JOIN prodi p ON m.prodi_id = p.id
            WHERE m.id = ? 
              AND m.deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /**
     * Mengambil semua daftar program studi untuk dropdown form.
     */
    public function getAllProdi(): array
    {
        $stmt = $this->db->query('
            SELECT id, kode_prodi, nama_prodi, jenjang
            FROM prodi
            WHERE deleted_at IS NULL
            ORDER BY nama_prodi ASC
        ');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Cek apakah email sudah terdaftar di tabel users.
     */
    public function isEmailExists(string $email, ?string $excludeUserId = null): bool
    {
        if ($excludeUserId === null) {
            $stmt = $this->db->prepare('
                SELECT 1 FROM users
                WHERE LOWER(email) = LOWER(?)
                  AND deleted_at IS NULL
                LIMIT 1
            ');
            $stmt->execute([trim($email)]);
        } else {
            $stmt = $this->db->prepare('
                SELECT 1 FROM users
                WHERE LOWER(email) = LOWER(?)
                  AND deleted_at IS NULL
                  AND id != ?
                LIMIT 1
            ');
            $stmt->execute([trim($email), $excludeUserId]);
        }

        return (bool) $stmt->fetchColumn();
    }

    /**
     * Cek apakah NIM sudah terdaftar di tabel mahasiswa.
     */
    public function isNimExists(string $nim, ?string $excludeMahasiswaId = null): bool
    {
        if ($excludeMahasiswaId === null) {
            $stmt = $this->db->prepare('
                SELECT 1 FROM mahasiswa
                WHERE LOWER(nim) = LOWER(?)
                  AND deleted_at IS NULL
                LIMIT 1
            ');
            $stmt->execute([trim($nim)]);
        } else {
            $stmt = $this->db->prepare('
                SELECT 1 FROM mahasiswa
                WHERE LOWER(nim) = LOWER(?)
                  AND deleted_at IS NULL
                  AND id != ?
                LIMIT 1
            ');
            $stmt->execute([trim($nim), $excludeMahasiswaId]);
        }

        return (bool) $stmt->fetchColumn();
    }

    /**
     * Membuat akun user dan data mahasiswa dalam 1 transaksi.
     */
    public function create(array $data): string
    {
        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $userId = Uuid::uuid4()->toString();
            $passwordHash = password_hash($data['password'], PASSWORD_BCRYPT);
            $isActive = !empty($data['is_active']);

            // Insert ke tabel users
            $userStmt = $this->db->prepare("
                INSERT INTO users (id, email, password_hash, role, is_active, created_at)
                VALUES (?, ?, ?, 'mahasiswa', ?, CURRENT_TIMESTAMP)
            ");
            $userStmt->execute([
                $userId,
                strtolower(trim($data['email'])),
                $passwordHash,
                $isActive ? 'true' : 'false',
            ]);

            // Insert ke tabel mahasiswa
            $mahasiswaId = Uuid::uuid4()->toString();
            $mahasiswaStmt = $this->db->prepare('
                INSERT INTO mahasiswa (
                    id, user_id, prodi_id, nim, nama_lengkap, kelas, angkatan, alamat, no_telp, nama_ortu, no_telp_ortu, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
            ');
            $mahasiswaStmt->execute([
                $mahasiswaId,
                $userId,
                $data['prodi_id'],
                trim($data['nim']),
                trim($data['nama_lengkap']),
                trim($data['kelas']),
                trim($data['angkatan']),
                isset($data['alamat']) && trim($data['alamat']) !== '' ? trim($data['alamat']) : null,
                isset($data['no_telp']) && trim($data['no_telp']) !== '' ? trim($data['no_telp']) : null,
                trim($data['nama_ortu']),
                trim($data['no_telp_ortu']),
            ]);

            AuditTrailModel::log('INSERT', 'users', [
                'id'        => $userId,
                'email'     => strtolower(trim($data['email'])),
                'role'      => 'mahasiswa',
                'is_active' => $isActive,
            ], [], null, $this->db);

            AuditTrailModel::log('INSERT', 'mahasiswa', [
                'id'           => $mahasiswaId,
                'user_id'      => $userId,
                'prodi_id'     => $data['prodi_id'],
                'nim'          => trim($data['nim']),
                'nama_lengkap' => trim($data['nama_lengkap']),
                'kelas'        => trim($data['kelas']),
                'angkatan'     => trim($data['angkatan']),
                'alamat'       => isset($data['alamat']) && trim($data['alamat']) !== '' ? trim($data['alamat']) : null,
                'no_telp'      => isset($data['no_telp']) && trim($data['no_telp']) !== '' ? trim($data['no_telp']) : null,
                'nama_ortu'    => trim($data['nama_ortu']),
                'no_telp_ortu' => trim($data['no_telp_ortu']),
            ], [], null, $this->db);

            if (!$hasOuterTx) {
                $this->db->commit();
            }
            return $mahasiswaId;
        } catch (Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Memperbarui data mahasiswa dan akun user dalam 1 transaksi.
     */
    public function update(string $id, array $data): bool
    {
        $current = $this->getById($id);
        if ($current === null) {
            return false;
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            // Update data mahasiswa
            $mhsStmt = $this->db->prepare('
                UPDATE mahasiswa
                SET prodi_id = ?,
                    nim = ?,
                    nama_lengkap = ?,
                    kelas = ?,
                    angkatan = ?,
                    alamat = ?,
                    no_telp = ?,
                    nama_ortu = ?,
                    no_telp_ortu = ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ');
            $mhsStmt->execute([
                $data['prodi_id'],
                trim($data['nim']),
                trim($data['nama_lengkap']),
                trim($data['kelas']),
                trim($data['angkatan']),
                isset($data['alamat']) && trim($data['alamat']) !== '' ? trim($data['alamat']) : null,
                isset($data['no_telp']) && trim($data['no_telp']) !== '' ? trim($data['no_telp']) : null,
                trim($data['nama_ortu']),
                trim($data['no_telp_ortu']),
                $id,
            ]);

            // Update user
            $isActive = !empty($data['is_active']);

            if (!empty($data['password'])) {
                $passwordHash = password_hash($data['password'], PASSWORD_BCRYPT);
                $userStmt = $this->db->prepare('
                    UPDATE users
                    SET email = ?,
                        password_hash = ?,
                        is_active = ?,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = ?
                ');
                $userStmt->execute([
                    strtolower(trim($data['email'])),
                    $passwordHash,
                    $isActive ? 'true' : 'false',
                    $current['user_id'],
                ]);
            } else {
                $userStmt = $this->db->prepare('
                    UPDATE users
                    SET email = ?,
                        is_active = ?,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = ?
                ');
                $userStmt->execute([
                    strtolower(trim($data['email'])),
                    $isActive ? 'true' : 'false',
                    $current['user_id'],
                ]);
            }

            AuditTrailModel::log('UPDATE', 'mahasiswa', [
                'id'           => $id,
                'prodi_id'     => $data['prodi_id'],
                'nim'          => trim($data['nim']),
                'nama_lengkap' => trim($data['nama_lengkap']),
                'kelas'        => trim($data['kelas']),
                'angkatan'     => trim($data['angkatan']),
                'alamat'       => isset($data['alamat']) && trim($data['alamat']) !== '' ? trim($data['alamat']) : null,
                'no_telp'      => isset($data['no_telp']) && trim($data['no_telp']) !== '' ? trim($data['no_telp']) : null,
                'nama_ortu'    => trim($data['nama_ortu']),
                'no_telp_ortu' => trim($data['no_telp_ortu']),
            ], [
                'id'           => $id,
                'prodi_id'     => $current['prodi_id'],
                'nim'          => $current['nim'],
                'nama_lengkap' => $current['nama_lengkap'],
                'kelas'        => $current['kelas'],
                'angkatan'     => $current['angkatan'],
                'alamat'       => $current['alamat'],
                'no_telp'      => $current['no_telp'],
                'nama_ortu'    => $current['nama_ortu'],
                'no_telp_ortu' => $current['no_telp_ortu'],
            ], null, $this->db);

            AuditTrailModel::log('UPDATE', 'users', [
                'id'        => $current['user_id'],
                'email'     => strtolower(trim($data['email'])),
                'is_active' => $isActive,
            ], [
                'id'        => $current['user_id'],
                'email'     => $current['email'],
                'is_active' => !empty($current['is_active']),
            ], null, $this->db);

            if (!$hasOuterTx) {
                $this->db->commit();
            }
            return true;
        } catch (Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Soft delete data mahasiswa dan akun user terkait.
     */
    public function delete(string $id): bool
    {
        $current = $this->getById($id);
        if ($current === null) {
            return false;
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $mhsStmt = $this->db->prepare('
                UPDATE mahasiswa
                SET deleted_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ');
            $mhsStmt->execute([$id]);

            $userStmt = $this->db->prepare('
                UPDATE users
                SET deleted_at = CURRENT_TIMESTAMP,
                    is_active = FALSE
                WHERE id = ?
            ');
            $userStmt->execute([$current['user_id']]);

            AuditTrailModel::log('DELETE', 'mahasiswa', [
                'deleted_at' => date('Y-m-d H:i:s'),
            ], $current, null, $this->db);

            AuditTrailModel::log('DELETE', 'users', [
                'deleted_at' => date('Y-m-d H:i:s'),
                'is_active'  => false,
            ], [
                'id' => $current['user_id'],
            ], null, $this->db);

            if (!$hasOuterTx) {
                $this->db->commit();
            }
            return true;
        } catch (Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}

