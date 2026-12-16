<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class MahasiswaModel
{
    private PDO $db;

    /**
     * Inisialisasi koneksi database untuk model data mahasiswa.
     */
    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Membangun klausa filter SQL dinamis (pencarian teks, status aktif user, dan program studi).
     *
     * Technical Sketch:
     * - Menggunakan prepared statement placeholder `?` agar seluruh input filter aman dari SQL injection.
     * - Filter status: `'aktif'` membatasi `u.is_active = TRUE`, `'nonaktif'` membatasi `u.is_active = FALSE`, dan `'semua'`/`null` tanpa filter status.
     * - Filter prodi: hanya diterapkan jika `$prodiId` adalah UUID v4 yang valid.
     *
     * @param ?string $search Kata kunci pencarian (nama, NIM, orang tua, no_telp_ortu, email, nama prodi).
     * @param ?string $status Status akun (`'aktif'`, `'nonaktif'`, `'semua'`, atau `null`).
     * @param ?string $prodiId ID UUID program studi atau `null`.
     * @return array{sql: string, params: array<int, string>} Fragmen SQL beserta daftar parameter terikat.
     */
    private function buildListFilters(?string $search = null, ?string $status = null, ?string $prodiId = null): array
    {
        $sql = '';
        $params = [];

        if ($search !== null && trim($search) !== '') {
            $keyword = '%' . trim($search) . '%';
            $sql .= ' AND (
                m.nama_lengkap ILIKE ? OR
                m.nim ILIKE ? OR
                m.nama_ortu ILIKE ? OR
                m.no_telp_ortu ILIKE ? OR
                u.email ILIKE ? OR
                p.nama_prodi ILIKE ?
            )';
            $params = array_merge($params, [$keyword, $keyword, $keyword, $keyword, $keyword, $keyword]);
        }

        $normalizedStatus = $status !== null ? strtolower(trim($status)) : '';
        if ($normalizedStatus === 'aktif') {
            $sql .= ' AND u.is_active = TRUE';
        } elseif ($normalizedStatus === 'nonaktif') {
            $sql .= ' AND u.is_active = FALSE';
        }

        if ($prodiId !== null && Uuid::isValid($prodiId)) {
            $sql .= ' AND m.prodi_id = ?';
            $params[] = $prodiId;
        }

        return ['sql' => $sql, 'params' => $params];
    }

    /**
     * Mengambil semua data mahasiswa (non-deleted) beserta info akun user dan prodi.
     *
     * Technical Sketch:
     * - Tables: `mahasiswa m` JOIN `users u` (`m.user_id = u.id`) LEFT JOIN `prodi p` (`m.prodi_id = p.id`), difilter `deleted_at IS NULL`.
     * - Filter Strategy: Menerapkan kondisi dinamis dari `buildListFilters($search, $status, $prodiId)` dengan pengurutan `m.nama_lengkap ASC`.
     *
     * @param ?string $search Kata kunci pencarian opsional.
     * @param ?string $status Filter status akun (`'aktif'`, `'nonaktif'`, `'semua'`, atau `null`).
     * @param ?string $prodiId Filter UUID program studi opsional.
     * @return array Daftar baris mahasiswa terurut alfabetis.
     */
    public function getAll(?string $search = null, ?string $status = null, ?string $prodiId = null): array
    {
        $filters = $this->buildListFilters($search, $status, $prodiId);
        $sql = '
            SELECT 
                m.id,
                m.nim,
                m.nama_lengkap,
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
        ' . $filters['sql'] . ' ORDER BY m.nama_lengkap ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($filters['params']);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Menghitung total data mahasiswa untuk kebutuhan pagination sesuai filter aktif.
     *
     * Technical Sketch:
     * - Tables: `mahasiswa m` JOIN `users u` LEFT JOIN `prodi p` dengan filter `deleted_at IS NULL`.
     * - Filter Strategy: Menggunakan `buildListFilters($search, $status, $prodiId)` agar selaras dengan `getPaginated()`.
     *
     * @param ?string $search Kata kunci pencarian opsional.
     * @param ?string $status Filter status akun (`'aktif'`, `'nonaktif'`, `'semua'`, atau `null`).
     * @param ?string $prodiId Filter UUID program studi opsional.
     * @return int Total baris mahasiswa yang cocok dengan filter.
     */
    public function countAll(?string $search = null, ?string $status = null, ?string $prodiId = null): int
    {
        $filters = $this->buildListFilters($search, $status, $prodiId);
        $sql = '
            SELECT COUNT(*)
            FROM mahasiswa m
            JOIN users u ON m.user_id = u.id
            LEFT JOIN prodi p ON m.prodi_id = p.id
            WHERE m.deleted_at IS NULL 
              AND u.deleted_at IS NULL
        ' . $filters['sql'];

        $stmt = $this->db->prepare($sql);
        $stmt->execute($filters['params']);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Mengambil data mahasiswa dengan pagination, pencarian, filter status akun, dan filter prodi.
     *
     * Technical Sketch:
     * - Tables: `mahasiswa m` JOIN `users u` LEFT JOIN `prodi p` (`deleted_at IS NULL`).
     * - Pagination & Filter: Menggunakan `LIMIT` & `OFFSET` berdasarkan `$page` dan `$perPage` bersama klausa dari `buildListFilters()`.
     *
     * @param ?string $search Kata kunci pencarian opsional.
     * @param int $page Nomor halaman (1-based).
     * @param int $perPage Jumlah baris per halaman.
     * @param ?string $status Filter status akun (`'aktif'`, `'nonaktif'`, `'semua'`, atau `null`).
     * @param ?string $prodiId Filter UUID program studi opsional.
     * @return array Daftar mahasiswa pada halaman terpilih.
     */
    public function getPaginated(?string $search = null, int $page = 1, int $perPage = 10, ?string $status = null, ?string $prodiId = null): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        $filters = $this->buildListFilters($search, $status, $prodiId);

        $sql = '
            SELECT 
                m.id,
                m.nim,
                m.nama_lengkap,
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
        ' . $filters['sql'] . ' ORDER BY m.nama_lengkap ASC LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($filters['params']);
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
            JOIN users u ON m.user_id = u.id AND u.deleted_at IS NULL
            LEFT JOIN prodi p ON m.prodi_id = p.id AND p.deleted_at IS NULL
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
     * Mengambil pemetaan kode program studi (uppercase) ke ID UUID prodi aktif.
     *
     * @return array<string, string> Pemetaan `KODE_PRODI => prodi_id`.
     */
    public function getProdiMapByKode(): array
    {
        $stmt = $this->db->query('
            SELECT id, kode_prodi
            FROM prodi
            WHERE deleted_at IS NULL
        ');
        $map = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $kode = strtoupper(trim((string) ($row['kode_prodi'] ?? '')));
            if ($kode !== '') {
                $map[$kode] = (string) $row['id'];
            }
        }
        return $map;
    }

    /**
     * Mengimpor banyak akun user (`is_active = true`) dan data mahasiswa sekaligus dalam 1 transaksi atomik.
     *
     * @param array<int, array<string, mixed>> $rows Daftar baris mahasiswa tervalidasi hasil parsing CSV.
     * @return int Jumlah data mahasiswa yang berhasil dimasukkan.
     */
    public function importBatch(array $rows): int
    {
        if (empty($rows)) {
            return 0;
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $userStmt = $this->db->prepare("
                INSERT INTO users (id, email, password_hash, role, is_active, created_at)
                VALUES (?, ?, ?, 'mahasiswa', TRUE, CURRENT_TIMESTAMP)
            ");

            $mahasiswaStmt = $this->db->prepare('
                INSERT INTO mahasiswa (
                    id, user_id, prodi_id, nim, nama_lengkap, alamat, no_telp, nama_ortu, no_telp_ortu, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
            ');

            $inserted = 0;
            foreach ($rows as $row) {
                $userId = Uuid::uuid4()->toString();
                $passwordHash = password_hash((string) $row['password'], PASSWORD_BCRYPT, ['cost' => 10]);

                $userStmt->execute([
                    $userId,
                    strtolower(trim((string) $row['email'])),
                    $passwordHash,
                ]);

                $mahasiswaId = Uuid::uuid4()->toString();
                $alamat = isset($row['alamat']) && trim((string) $row['alamat']) !== '' ? trim((string) $row['alamat']) : null;
                $noTelp = isset($row['no_telp']) && trim((string) $row['no_telp']) !== '' ? trim((string) $row['no_telp']) : null;

                $mahasiswaStmt->execute([
                    $mahasiswaId,
                    $userId,
                    $row['prodi_id'],
                    trim((string) $row['nim']),
                    trim((string) $row['nama_lengkap']),
                    $alamat,
                    $noTelp,
                    trim((string) $row['nama_ortu']),
                    trim((string) $row['no_telp_ortu']),
                ]);

                $inserted++;
            }

            if (!$hasOuterTx) {
                $this->db->commit();
            }

            return $inserted;
        } catch (Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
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
                    id, user_id, prodi_id, nim, nama_lengkap, alamat, no_telp, nama_ortu, no_telp_ortu, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
            ');
            $mahasiswaStmt->execute([
                $mahasiswaId,
                $userId,
                $data['prodi_id'],
                trim($data['nim']),
                trim($data['nama_lengkap']),
                isset($data['alamat']) && trim($data['alamat']) !== '' ? trim($data['alamat']) : null,
                isset($data['no_telp']) && trim($data['no_telp']) !== '' ? trim($data['no_telp']) : null,
                trim($data['nama_ortu']),
                trim($data['no_telp_ortu']),
            ]);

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

