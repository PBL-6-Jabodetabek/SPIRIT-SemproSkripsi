<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../core/S3.php';
require_once __DIR__ . '/AuditTrailModel.php';

use Ramsey\Uuid\Uuid;

class ProfileModel
{
    private PDO $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Mengambil detail profil user berdasarkan user_id dan role.
     */
    public function getProfile(string $userId): ?array
    {
        if (!Uuid::isValid($userId)) {
            return null;
        }
        $userStmt = $this->db->prepare('
            SELECT id AS user_id, email, role, is_active, created_at, updated_at
            FROM users
            WHERE id = ? AND deleted_at IS NULL
            LIMIT 1
        ');
        $userStmt->execute([$userId]);
        $user = $userStmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            return null;
        }

        $role = strtolower((string)$user['role']);

        if ($role === 'admin') {
            $adminStmt = $this->db->prepare('
                SELECT id AS admin_id, nama_lengkap
                FROM admin
                WHERE user_id = ? AND deleted_at IS NULL
                LIMIT 1
            ');
            $adminStmt->execute([$userId]);
            $admin = $adminStmt->fetch(PDO::FETCH_ASSOC);

            $user['admin_id'] = $admin['admin_id'] ?? null;
            $user['nama_lengkap'] = $admin['nama_lengkap'] ?? 'Administrator';
        } elseif ($role === 'dosen') {
            $dosenStmt = $this->db->prepare('
                SELECT 
                    d.id AS dosen_id,
                    d.nip,
                    d.nidn,
                    d.nama_lengkap,
                    d.gelar_depan,
                    d.gelar_belakang,
                    d.peminatan,
                    d.prodi_id,
                    p.nama_prodi,
                    p.kode_prodi,
                    p.jenjang
                FROM dosen d
                LEFT JOIN prodi p ON d.prodi_id = p.id
                WHERE d.user_id = ? AND d.deleted_at IS NULL
                LIMIT 1
            ');
            $dosenStmt->execute([$userId]);
            $dosen = $dosenStmt->fetch(PDO::FETCH_ASSOC);

            if ($dosen) {
                $user = array_merge($user, $dosen);
            } else {
                $user['dosen_id'] = null;
                $user['nama_lengkap'] = 'Dosen';
                $user['nip'] = '';
                $user['nidn'] = '';
                $user['gelar_depan'] = '';
                $user['gelar_belakang'] = '';
                $user['peminatan'] = '';
                $user['prodi_id'] = null;
                $user['nama_prodi'] = '-';
            }
        } elseif ($role === 'mahasiswa') {
            $mhsStmt = $this->db->prepare('
                SELECT 
                    m.id AS mahasiswa_id,
                    m.nim,
                    m.nama_lengkap,
                    m.kelas,
                    m.angkatan,
                    m.alamat,
                    m.no_telp,
                    m.nama_ortu,
                    m.no_telp_ortu,
                    m.prodi_id,
                    m.sertifikat,
                    m.foto_profile,
                    m.kelompok_id,
                    p.nama_prodi,
                    p.kode_prodi,
                    p.jenjang
                FROM mahasiswa m
                LEFT JOIN prodi p ON m.prodi_id = p.id
                WHERE m.user_id = ? AND m.deleted_at IS NULL
                LIMIT 1
            ');
            $mhsStmt->execute([$userId]);
            $mhs = $mhsStmt->fetch(PDO::FETCH_ASSOC);

            if ($mhs) {
                // Sertifikat list
                if (!empty($mhs['sertifikat'])) {
                    if (is_string($mhs['sertifikat'])) {
                        $mhs['sertifikat_list'] = json_decode($mhs['sertifikat'], true) ?: [];
                    } elseif (is_array($mhs['sertifikat'])) {
                        $mhs['sertifikat_list'] = $mhs['sertifikat'];
                    } else {
                        $mhs['sertifikat_list'] = [];
                    }
                } else {
                    $mhs['sertifikat_list'] = [];
                }

                // URL foto bersifat sementara dan dibuat saat profil terautentikasi dimuat.
                if (!empty($mhs['foto_profile'])) {
                    $fotoKey = (string) $mhs['foto_profile'];
                    if (str_starts_with($fotoKey, 'http')) {
                        $fotoPath = parse_url($fotoKey, PHP_URL_PATH);
                        $fotoKey = is_string($fotoPath) ? ltrim($fotoPath, '/') : '';
                        if (str_starts_with($fotoKey, S3::bucket() . '/')) {
                            $fotoKey = substr($fotoKey, strlen(S3::bucket()) + 1);
                        }
                    }
                    $mhs['foto_profile_url'] = $fotoKey !== '' ? S3::getPresignedUrl($fotoKey) : null;
                } else {
                    $mhs['foto_profile_url'] = null;
                }

                // Sertifikat disimpan dengan object key; abaikan URL publik lama dari database.
                foreach ($mhs['sertifikat_list'] as &$sertifikat) {
                    if (is_array($sertifikat) && !empty($sertifikat['key'])) {
                        $sertifikat['url'] = S3::getPresignedUrl((string) $sertifikat['key']);
                    } else {
                        $sertifikat['url'] = null;
                    }
                }
                unset($sertifikat);

                $user = array_merge($user, $mhs);
            } else {
                $user['mahasiswa_id'] = null;
                $user['nama_lengkap'] = 'Mahasiswa';
                $user['nim'] = '';
                $user['kelas'] = '';
                $user['angkatan'] = '';
                $user['alamat'] = '';
                $user['no_telp'] = '';
                $user['nama_ortu'] = '';
                $user['no_telp_ortu'] = '';
                $user['prodi_id'] = null;
                $user['nama_prodi'] = '-';
                $user['sertifikat'] = null;
                $user['sertifikat_list'] = [];
                $user['foto_profile'] = null;
                $user['foto_profile_url'] = null;
            }
        }

        return $user;
    }

    /**
     * Mencari user aktif berdasarkan email (untuk sinkronisasi sesi).
     */
    public function findUserByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('
            SELECT id, email, role, is_active
            FROM users
            WHERE LOWER(email) = LOWER(?) AND deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([trim($email)]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        return $res ?: null;
    }

    /**
     * Memeriksa apakah email sudah digunakan user lain.
     */
    public function isEmailExists(string $email, string $excludeUserId): bool
    {
        $stmt = $this->db->prepare('
            SELECT 1 FROM users
            WHERE LOWER(email) = LOWER(?)
              AND id != ?
              AND deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([trim($email), $excludeUserId]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Memeriksa apakah NIP sudah digunakan dosen lain.
     */
    public function isNipExists(string $nip, ?string $excludeDosenId = null): bool
    {
        if ($excludeDosenId === null || $excludeDosenId === '') {
            $stmt = $this->db->prepare('
                SELECT 1 FROM dosen
                WHERE nip = ? AND deleted_at IS NULL
                LIMIT 1
            ');
            $stmt->execute([trim($nip)]);
        } else {
            $stmt = $this->db->prepare('
                SELECT 1 FROM dosen
                WHERE nip = ? AND id != ? AND deleted_at IS NULL
                LIMIT 1
            ');
            $stmt->execute([trim($nip), $excludeDosenId]);
        }
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Memeriksa apakah NIDN sudah digunakan dosen lain.
     */
    public function isNidnExists(string $nidn, ?string $excludeDosenId = null): bool
    {
        if ($excludeDosenId === null || $excludeDosenId === '') {
            $stmt = $this->db->prepare('
                SELECT 1 FROM dosen
                WHERE nidn = ? AND deleted_at IS NULL
                LIMIT 1
            ');
            $stmt->execute([trim($nidn)]);
        } else {
            $stmt = $this->db->prepare('
                SELECT 1 FROM dosen
                WHERE nidn = ? AND id != ? AND deleted_at IS NULL
                LIMIT 1
            ');
            $stmt->execute([trim($nidn), $excludeDosenId]);
        }
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Memeriksa apakah NIM sudah digunakan mahasiswa lain.
     */
    public function isNimExists(string $nim, ?string $excludeMahasiswaId = null): bool
    {
        if ($excludeMahasiswaId === null || $excludeMahasiswaId === '') {
            $stmt = $this->db->prepare('
                SELECT 1 FROM mahasiswa
                WHERE nim = ? AND deleted_at IS NULL
                LIMIT 1
            ');
            $stmt->execute([trim($nim)]);
        } else {
            $stmt = $this->db->prepare('
                SELECT 1 FROM mahasiswa
                WHERE nim = ? AND id != ? AND deleted_at IS NULL
                LIMIT 1
            ');
            $stmt->execute([trim($nim), $excludeMahasiswaId]);
        }
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Mengambil ID prodi default pertama (untuk fallback).
     */
    public function getDefaultProdiId(): ?string
    {
        $stmt = $this->db->query('SELECT id FROM prodi WHERE deleted_at IS NULL LIMIT 1');
        $id = $stmt->fetchColumn();
        return $id ?: null;
    }

    /**
     * Mengambil password_hash user untuk keperluan verifikasi.
     */
    public function getPasswordHash(string $userId): ?string
    {
        if (!Uuid::isValid($userId)) {
            return null;
        }
        $stmt = $this->db->prepare('
            SELECT password_hash
            FROM users
            WHERE id = ? AND deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([$userId]);
        $hash = $stmt->fetchColumn();
        return $hash === false ? null : (string) $hash;
    }

    /**
     * Memverifikasi password user saat ini.
     */
    public function verifyPassword(string $userId, string $password): bool
    {
        $hash = $this->getPasswordHash($userId);
        if ($hash === null || $hash === '') {
            return false;
        }
        return password_verify($password, $hash);
    }

    /**
     * Memperbarui profil user beserta tabel detail yang sesuai (admin, dosen, mahasiswa).
     */
    public function updateProfile(string $userId, array $data): bool
    {
        $current = $this->getProfile($userId);
        if ($current === null) {
            return false;
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $email = strtolower(trim((string)$data['email']));
            $password = (string)($data['password'] ?? '');

            // 1. Update tabel users
            if ($password !== '') {
                $passwordHash = password_hash($password, PASSWORD_BCRYPT);
                $stmtUser = $this->db->prepare('
                    UPDATE users
                    SET email = ?,
                        password_hash = ?,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = ?
                ');
                $stmtUser->execute([$email, $passwordHash, $userId]);
            } else {
                $stmtUser = $this->db->prepare('
                    UPDATE users
                    SET email = ?,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = ?
                ');
                $stmtUser->execute([$email, $userId]);
            }

            // Catat audit trail untuk perubahan tabel users
            AuditTrailModel::log('UPDATE', 'users', [
                'id'    => $userId,
                'email' => $email,
            ], [
                'id'    => $userId,
                'email' => $current['email'] ?? '',
            ], $userId, $this->db);

            $role = strtolower((string)$current['role']);

            // 2. Update tabel detail sesuai role
            if ($role === 'admin') {
                $namaLengkap = trim((string)($data['nama_lengkap'] ?? ''));

                $checkAdmin = $this->db->prepare('
                    SELECT id FROM admin WHERE user_id = ? AND deleted_at IS NULL LIMIT 1
                ');
                $checkAdmin->execute([$userId]);
                $existingAdminId = $checkAdmin->fetchColumn();

                if ($existingAdminId) {
                    $stmtAdmin = $this->db->prepare('
                        UPDATE admin
                        SET nama_lengkap = ?,
                            updated_at = CURRENT_TIMESTAMP
                        WHERE user_id = ?
                    ');
                    $stmtAdmin->execute([$namaLengkap, $userId]);

                    AuditTrailModel::log('UPDATE', 'admin', [
                        'user_id'      => $userId,
                        'nama_lengkap' => $namaLengkap,
                    ], [
                        'user_id'      => $userId,
                        'nama_lengkap' => $current['nama_lengkap'] ?? '',
                    ], $userId, $this->db);
                } else {
                    $stmtAdmin = $this->db->prepare('
                        INSERT INTO admin (id, user_id, nama_lengkap, created_at)
                        VALUES (?, ?, ?, CURRENT_TIMESTAMP)
                    ');
                    $stmtAdmin->execute([Uuid::uuid4()->toString(), $userId, $namaLengkap]);

                    AuditTrailModel::log('INSERT', 'admin', [
                        'user_id'      => $userId,
                        'nama_lengkap' => $namaLengkap,
                    ], [], $userId, $this->db);
                }
            } elseif ($role === 'dosen') {
                $nip = trim((string)($data['nip'] ?? $current['nip'] ?? ''));
                $nidn = trim((string)($data['nidn'] ?? $current['nidn'] ?? ''));
                $namaLengkap = trim((string)($data['nama_lengkap'] ?? $current['nama_lengkap'] ?? ''));
                $gelarDepan = isset($data['gelar_depan']) && trim($data['gelar_depan']) !== '' ? trim($data['gelar_depan']) : null;
                $gelarBelakang = isset($data['gelar_belakang']) && trim($data['gelar_belakang']) !== '' ? trim($data['gelar_belakang']) : null;
                $peminatan = isset($data['peminatan']) && trim($data['peminatan']) !== '' ? trim($data['peminatan']) : null;

                $checkDosen = $this->db->prepare('
                    SELECT id FROM dosen WHERE user_id = ? AND deleted_at IS NULL LIMIT 1
                ');
                $checkDosen->execute([$userId]);
                $existingDosenId = $checkDosen->fetchColumn();

                if ($existingDosenId) {
                    $stmtDosen = $this->db->prepare('
                        UPDATE dosen
                        SET nip = ?,
                            nidn = ?,
                            nama_lengkap = ?,
                            gelar_depan = ?,
                            gelar_belakang = ?,
                            peminatan = ?,
                            updated_at = CURRENT_TIMESTAMP
                        WHERE user_id = ?
                    ');
                    $stmtDosen->execute([$nip, $nidn, $namaLengkap, $gelarDepan, $gelarBelakang, $peminatan, $userId]);

                    AuditTrailModel::log('UPDATE', 'dosen', [
                        'user_id'        => $userId,
                        'nip'            => $nip,
                        'nidn'           => $nidn,
                        'nama_lengkap'   => $namaLengkap,
                        'gelar_depan'    => $gelarDepan,
                        'gelar_belakang' => $gelarBelakang,
                        'peminatan'      => $peminatan,
                    ], [
                        'user_id'        => $userId,
                        'nip'            => $current['nip'] ?? '',
                        'nidn'           => $current['nidn'] ?? '',
                        'nama_lengkap'   => $current['nama_lengkap'] ?? '',
                        'gelar_depan'    => $current['gelar_depan'] ?? null,
                        'gelar_belakang' => $current['gelar_belakang'] ?? null,
                        'peminatan'      => $current['peminatan'] ?? null,
                    ], $userId, $this->db);
                } else {
                    $prodiId = $current['prodi_id'] ?? $this->getDefaultProdiId();
                    $stmtDosen = $this->db->prepare('
                        INSERT INTO dosen (id, nip, nidn, nama_lengkap, gelar_depan, gelar_belakang, peminatan, prodi_id, user_id, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
                    ');
                    $newDosenId = Uuid::uuid4()->toString();
                    $stmtDosen->execute([
                        $newDosenId,
                        $nip,
                        $nidn,
                        $namaLengkap,
                        $gelarDepan,
                        $gelarBelakang,
                        $peminatan,
                        $prodiId,
                        $userId
                    ]);

                    AuditTrailModel::log('INSERT', 'dosen', [
                        'id'             => $newDosenId,
                        'user_id'        => $userId,
                        'nip'            => $nip,
                        'nidn'           => $nidn,
                        'nama_lengkap'   => $namaLengkap,
                        'gelar_depan'    => $gelarDepan,
                        'gelar_belakang' => $gelarBelakang,
                        'peminatan'      => $peminatan,
                        'prodi_id'       => $prodiId,
                    ], [], $userId, $this->db);
                }
            } elseif ($role === 'mahasiswa') {
                $nim = trim((string)($data['nim'] ?? $current['nim'] ?? ''));
                $namaLengkap = trim((string)($data['nama_lengkap'] ?? $current['nama_lengkap'] ?? ''));
                $kelas = trim((string)($data['kelas'] ?? $current['kelas'] ?? ''));
                $angkatan = trim((string)($data['angkatan'] ?? $current['angkatan'] ?? ''));
                $alamat = isset($data['alamat']) && trim($data['alamat']) !== '' ? trim($data['alamat']) : null;
                $noTelp = isset($data['no_telp']) && trim($data['no_telp']) !== '' ? trim($data['no_telp']) : null;
                $namaOrtu = trim((string)($data['nama_ortu'] ?? $current['nama_ortu'] ?? ''));
                $noTelpOrtu = trim((string)($data['no_telp_ortu'] ?? $current['no_telp_ortu'] ?? ''));

                $fotoProfile = array_key_exists('foto_profile', $data) ? $data['foto_profile'] : ($current['foto_profile'] ?? null);

                $sertifikat = null;
                if (array_key_exists('sertifikat', $data)) {
                    $sertifikat = is_array($data['sertifikat']) ? json_encode($data['sertifikat']) : $data['sertifikat'];
                } elseif (isset($current['sertifikat'])) {
                    $sertifikat = is_array($current['sertifikat']) ? json_encode($current['sertifikat']) : $current['sertifikat'];
                }

                $checkMhs = $this->db->prepare('
                    SELECT id FROM mahasiswa WHERE user_id = ? AND deleted_at IS NULL LIMIT 1
                ');
                $checkMhs->execute([$userId]);
                $existingMhsId = $checkMhs->fetchColumn();

                if ($existingMhsId) {
                    $stmtMhs = $this->db->prepare('
                        UPDATE mahasiswa
                        SET nim = ?,
                            nama_lengkap = ?,
                            kelas = ?,
                            angkatan = ?,
                            alamat = ?,
                            no_telp = ?,
                            nama_ortu = ?,
                            no_telp_ortu = ?,
                            foto_profile = ?,
                            sertifikat = ?,
                            updated_at = CURRENT_TIMESTAMP
                        WHERE user_id = ?
                    ');
                    $stmtMhs->execute([
                        $nim,
                        $namaLengkap,
                        $kelas,
                        $angkatan,
                        $alamat,
                        $noTelp,
                        $namaOrtu,
                        $noTelpOrtu,
                        $fotoProfile,
                        $sertifikat,
                        $userId
                    ]);

                    AuditTrailModel::log('UPDATE', 'mahasiswa', [
                        'user_id'      => $userId,
                        'nim'          => $nim,
                        'nama_lengkap' => $namaLengkap,
                        'kelas'        => $kelas,
                        'angkatan'     => $angkatan,
                        'alamat'       => $alamat,
                        'no_telp'      => $noTelp,
                        'nama_ortu'    => $namaOrtu,
                        'no_telp_ortu' => $noTelpOrtu,
                        'foto_profile' => $fotoProfile,
                        'sertifikat'   => $sertifikat,
                    ], [
                        'user_id'      => $userId,
                        'nim'          => $current['nim'] ?? '',
                        'nama_lengkap' => $current['nama_lengkap'] ?? '',
                        'kelas'        => $current['kelas'] ?? '',
                        'angkatan'     => $current['angkatan'] ?? '',
                        'alamat'       => $current['alamat'] ?? null,
                        'no_telp'      => $current['no_telp'] ?? null,
                        'nama_ortu'    => $current['nama_ortu'] ?? '',
                        'no_telp_ortu' => $current['no_telp_ortu'] ?? '',
                        'foto_profile' => $current['foto_profile'] ?? null,
                        'sertifikat'   => $current['sertifikat'] ?? null,
                    ], $userId, $this->db);
                } else {
                    $prodiId = $current['prodi_id'] ?? $this->getDefaultProdiId();
                    $stmtMhs = $this->db->prepare('
                        INSERT INTO mahasiswa (id, user_id, prodi_id, nim, nama_lengkap, kelas, angkatan, alamat, no_telp, nama_ortu, no_telp_ortu, foto_profile, sertifikat, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
                    ');
                    $newMhsId = Uuid::uuid4()->toString();
                    $stmtMhs->execute([
                        $newMhsId,
                        $userId,
                        $prodiId,
                        $nim,
                        $namaLengkap,
                        $kelas,
                        $angkatan,
                        $alamat,
                        $noTelp,
                        $namaOrtu,
                        $noTelpOrtu,
                        $fotoProfile,
                        $sertifikat
                    ]);

                    AuditTrailModel::log('INSERT', 'mahasiswa', [
                        'id'           => $newMhsId,
                        'user_id'      => $userId,
                        'prodi_id'     => $prodiId,
                        'nim'          => $nim,
                        'nama_lengkap' => $namaLengkap,
                        'kelas'        => $kelas,
                        'angkatan'     => $angkatan,
                        'alamat'       => $alamat,
                        'no_telp'      => $noTelp,
                        'nama_ortu'    => $namaOrtu,
                        'no_telp_ortu' => $noTelpOrtu,
                        'foto_profile' => $fotoProfile,
                        'sertifikat'   => $sertifikat,
                    ], [], $userId, $this->db);
                }
            }

            if (!$hasOuterTx && $this->db->inTransaction()) {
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
