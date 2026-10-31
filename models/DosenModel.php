<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AuditTrailModel.php';

use Ramsey\Uuid\Uuid;

class DosenModel
{
    private PDO $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Mengambil semua data dosen aktif beserta akun user dan info prodi.
     */
    public function getAll(?string $search = null): array
    {
        $sql = '
            SELECT 
                d.id,
                d.nip,
                d.nidn,
                d.nama_lengkap,
                d.gelar_depan,
                d.gelar_belakang,
                d.peminatan,
                d.prodi_id,
                d.user_id,
                d.created_at,
                d.updated_at,
                u.email,
                u.is_active,
                u.role,
                p.kode_prodi,
                p.nama_prodi,
                p.jenjang
            FROM dosen d
            JOIN users u ON d.user_id = u.id
            LEFT JOIN prodi p ON d.prodi_id = p.id
            WHERE d.deleted_at IS NULL 
              AND u.deleted_at IS NULL
        ';

        $params = [];
        if ($search !== null && trim($search) !== '') {
            $keyword = '%' . trim($search) . '%';
            $sql .= ' AND (
                d.nama_lengkap ILIKE ? OR
                d.nip ILIKE ? OR
                d.nidn ILIKE ? OR
                u.email ILIKE ? OR
                p.nama_prodi ILIKE ?
            )';
            $params = [$keyword, $keyword, $keyword, $keyword, $keyword];
        }

        $sql .= ' ORDER BY d.nama_lengkap ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Menghitung total data dosen aktif untuk keperluan pagination.
     */
    public function countAll(?string $search = null): int
    {
        $sql = '
            SELECT COUNT(*)
            FROM dosen d
            JOIN users u ON d.user_id = u.id
            LEFT JOIN prodi p ON d.prodi_id = p.id
            WHERE d.deleted_at IS NULL 
              AND u.deleted_at IS NULL
        ';

        $params = [];
        if ($search !== null && trim($search) !== '') {
            $keyword = '%' . trim($search) . '%';
            $sql .= ' AND (
                d.nama_lengkap ILIKE ? OR
                d.nip ILIKE ? OR
                d.nidn ILIKE ? OR
                u.email ILIKE ? OR
                p.nama_prodi ILIKE ?
            )';
            $params = [$keyword, $keyword, $keyword, $keyword, $keyword];
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Mengambil data dosen aktif dengan pagination dan pencarian.
     */
    public function getPaginated(?string $search = null, int $page = 1, int $perPage = 10): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $sql = '
            SELECT 
                d.id,
                d.nip,
                d.nidn,
                d.nama_lengkap,
                d.gelar_depan,
                d.gelar_belakang,
                d.peminatan,
                d.prodi_id,
                d.user_id,
                d.created_at,
                d.updated_at,
                u.email,
                u.is_active,
                u.role,
                p.kode_prodi,
                p.nama_prodi,
                p.jenjang
            FROM dosen d
            JOIN users u ON d.user_id = u.id
            LEFT JOIN prodi p ON d.prodi_id = p.id
            WHERE d.deleted_at IS NULL 
              AND u.deleted_at IS NULL
        ';

        $params = [];
        if ($search !== null && trim($search) !== '') {
            $keyword = '%' . trim($search) . '%';
            $sql .= ' AND (
                d.nama_lengkap ILIKE ? OR
                d.nip ILIKE ? OR
                d.nidn ILIKE ? OR
                u.email ILIKE ? OR
                p.nama_prodi ILIKE ?
            )';
            $params = [$keyword, $keyword, $keyword, $keyword, $keyword];
        }

        $sql .= ' ORDER BY d.nama_lengkap ASC LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil satu data dosen berdasarkan ID.
     */
    public function getById(string $id): ?array
    {
        if (!Uuid::isValid($id)) {
            return null;
        }
        $stmt = $this->db->prepare('
            SELECT 
                d.id,
                d.nip,
                d.nidn,
                d.nama_lengkap,
                d.gelar_depan,
                d.gelar_belakang,
                d.peminatan,
                d.prodi_id,
                d.user_id,
                d.created_at,
                d.updated_at,
                u.email,
                u.is_active,
                u.role,
                p.kode_prodi,
                p.nama_prodi,
                p.jenjang
            FROM dosen d
            JOIN users u ON d.user_id = u.id
            LEFT JOIN prodi p ON d.prodi_id = p.id
            WHERE d.id = ? 
              AND d.deleted_at IS NULL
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
     * Cek apakah NIP sudah terdaftar di tabel dosen.
     */
    public function isNipExists(string $nip, ?string $excludeDosenId = null): bool
    {
        if ($excludeDosenId === null) {
            $stmt = $this->db->prepare('
                SELECT 1 FROM dosen
                WHERE nip = ?
                  AND deleted_at IS NULL
                LIMIT 1
            ');
            $stmt->execute([trim($nip)]);
        } else {
            $stmt = $this->db->prepare('
                SELECT 1 FROM dosen
                WHERE nip = ?
                  AND deleted_at IS NULL
                  AND id != ?
                LIMIT 1
            ');
            $stmt->execute([trim($nip), $excludeDosenId]);
        }

        return (bool) $stmt->fetchColumn();
    }

    /**
     * Cek apakah NIDN sudah terdaftar di tabel dosen.
     */
    public function isNidnExists(string $nidn, ?string $excludeDosenId = null): bool
    {
        if ($excludeDosenId === null) {
            $stmt = $this->db->prepare('
                SELECT 1 FROM dosen
                WHERE nidn = ?
                  AND deleted_at IS NULL
                LIMIT 1
            ');
            $stmt->execute([trim($nidn)]);
        } else {
            $stmt = $this->db->prepare('
                SELECT 1 FROM dosen
                WHERE nidn = ?
                  AND deleted_at IS NULL
                  AND id != ?
                LIMIT 1
            ');
            $stmt->execute([trim($nidn), $excludeDosenId]);
        }

        return (bool) $stmt->fetchColumn();
    }

    /**
     * Membuat akun user dan data dosen sekaligus dalam 1 transaksi.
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

            $userStmt = $this->db->prepare('
                INSERT INTO users (id, email, password_hash, role, is_active, created_at)
                VALUES (?, ?, ?, \'dosen\', ?, CURRENT_TIMESTAMP)
            ');
            $userStmt->execute([
                $userId,
                strtolower(trim($data['email'])),
                $passwordHash,
                $isActive ? 'true' : 'false',
            ]);

            $dosenId = Uuid::uuid4()->toString();
            $dosenStmt = $this->db->prepare('
                INSERT INTO dosen (
                    id, nip, nidn, nama_lengkap, gelar_depan, gelar_belakang, peminatan, prodi_id, user_id, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
            ');
            $dosenStmt->execute([
                $dosenId,
                trim($data['nip']),
                trim($data['nidn']),
                trim($data['nama_lengkap']),
                isset($data['gelar_depan']) && trim($data['gelar_depan']) !== '' ? trim($data['gelar_depan']) : null,
                isset($data['gelar_belakang']) && trim($data['gelar_belakang']) !== '' ? trim($data['gelar_belakang']) : null,
                isset($data['peminatan']) && trim($data['peminatan']) !== '' ? trim($data['peminatan']) : null,
                $data['prodi_id'],
                $userId,
            ]);

            AuditTrailModel::log('INSERT', 'users', [
                'id'        => $userId,
                'email'     => strtolower(trim($data['email'])),
                'role'      => 'dosen',
                'is_active' => $isActive,
            ], [], null, $this->db);

            AuditTrailModel::log('INSERT', 'dosen', [
                'id'             => $dosenId,
                'nip'            => trim($data['nip']),
                'nidn'           => trim($data['nidn']),
                'nama_lengkap'   => trim($data['nama_lengkap']),
                'gelar_depan'    => isset($data['gelar_depan']) && trim($data['gelar_depan']) !== '' ? trim($data['gelar_depan']) : null,
                'gelar_belakang' => isset($data['gelar_belakang']) && trim($data['gelar_belakang']) !== '' ? trim($data['gelar_belakang']) : null,
                'peminatan'      => isset($data['peminatan']) && trim($data['peminatan']) !== '' ? trim($data['peminatan']) : null,
                'prodi_id'       => $data['prodi_id'],
                'user_id'        => $userId,
            ], [], null, $this->db);

            if (!$hasOuterTx) {
                $this->db->commit();
            }
            return $dosenId;
        } catch (Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Memperbarui data dosen dan akun user sekaligus dalam 1 transaksi.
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
            // Update Dosen
            $dosenStmt = $this->db->prepare('
                UPDATE dosen
                SET nip = ?,
                    nidn = ?,
                    nama_lengkap = ?,
                    gelar_depan = ?,
                    gelar_belakang = ?,
                    peminatan = ?,
                    prodi_id = ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ');
            $dosenStmt->execute([
                trim($data['nip']),
                trim($data['nidn']),
                trim($data['nama_lengkap']),
                isset($data['gelar_depan']) && trim($data['gelar_depan']) !== '' ? trim($data['gelar_depan']) : null,
                isset($data['gelar_belakang']) && trim($data['gelar_belakang']) !== '' ? trim($data['gelar_belakang']) : null,
                isset($data['peminatan']) && trim($data['peminatan']) !== '' ? trim($data['peminatan']) : null,
                $data['prodi_id'],
                $id,
            ]);

            // Update User (email, isActive, dan password jika diisi)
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

            AuditTrailModel::log('UPDATE', 'dosen', [
                'id'             => $id,
                'nip'            => trim($data['nip']),
                'nidn'           => trim($data['nidn']),
                'nama_lengkap'   => trim($data['nama_lengkap']),
                'gelar_depan'    => isset($data['gelar_depan']) && trim($data['gelar_depan']) !== '' ? trim($data['gelar_depan']) : null,
                'gelar_belakang' => isset($data['gelar_belakang']) && trim($data['gelar_belakang']) !== '' ? trim($data['gelar_belakang']) : null,
                'peminatan'      => isset($data['peminatan']) && trim($data['peminatan']) !== '' ? trim($data['peminatan']) : null,
                'prodi_id'       => $data['prodi_id'],
            ], [
                'id'             => $id,
                'nip'            => $current['nip'],
                'nidn'           => $current['nidn'],
                'nama_lengkap'   => $current['nama_lengkap'],
                'gelar_depan'    => $current['gelar_depan'],
                'gelar_belakang' => $current['gelar_belakang'],
                'peminatan'      => $current['peminatan'],
                'prodi_id'       => $current['prodi_id'],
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
     * Soft delete data dosen dan akun user terkait.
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
            $dosenStmt = $this->db->prepare('
                UPDATE dosen
                SET deleted_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ');
            $dosenStmt->execute([$id]);

            $userStmt = $this->db->prepare('
                UPDATE users
                SET deleted_at = CURRENT_TIMESTAMP,
                    is_active = FALSE
                WHERE id = ?
            ');
            $userStmt->execute([$current['user_id']]);

            AuditTrailModel::log('DELETE', 'dosen', [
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

    /**
     * Helper untuk memformat nama lengkap dengan gelar depan dan gelar belakang.
     */
    public static function formatNamaGelar(array $dosen): string
    {
        $nama = trim($dosen['nama_lengkap'] ?? '');
        $depan = trim($dosen['gelar_depan'] ?? '');
        $belakang = trim($dosen['gelar_belakang'] ?? '');

        $result = '';
        if ($depan !== '') {
            $result .= $depan . ' ';
        }
        $result .= $nama;
        if ($belakang !== '') {
            $result .= ', ' . $belakang;
        }

        return $result;
    }
}
