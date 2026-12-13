<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/LogTugasAkhirModel.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../core/S3.php';

use Ramsey\Uuid\Uuid;

class ProfileModel
{
    private PDO $db;

    /**
     * Inisialisasi koneksi database untuk model profil pengguna.
     */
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
            WHERE id = ? AND deleted_at IS NULL AND is_active = TRUE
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
            SELECT id, email, role, is_active, password_hash
            FROM users
            WHERE LOWER(email) = LOWER(?) AND deleted_at IS NULL AND is_active = TRUE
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
                    WHERE id = ? AND deleted_at IS NULL AND is_active = TRUE
                ');
                $stmtUser->execute([$email, $passwordHash, $userId]);
            } else {
                $stmtUser = $this->db->prepare('
                    UPDATE users
                    SET email = ?,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = ? AND deleted_at IS NULL AND is_active = TRUE
                ');
                $stmtUser->execute([$email, $userId]);
            }

            // Catat audit trail untuk perubahan tabel users

            $role = strtolower((string)$current['role']);

            // 2. Update tabel detail sesuai role (tolak jika profil telah di-soft-delete; identitas akademik tidak diubah oleh user)
            if ($role === 'admin') {
                $namaLengkap = trim((string)($data['nama_lengkap'] ?? ''));

                $checkAdmin = $this->db->prepare('
                    SELECT id FROM admin WHERE user_id = ? AND deleted_at IS NULL LIMIT 1 FOR UPDATE
                ');
                $checkAdmin->execute([$userId]);
                $existingAdminId = $checkAdmin->fetchColumn();

                if ($existingAdminId) {
                    $stmtAdmin = $this->db->prepare('
                        UPDATE admin
                        SET nama_lengkap = ?,
                            updated_at = CURRENT_TIMESTAMP
                        WHERE id = ? AND user_id = ? AND deleted_at IS NULL
                    ');
                    $stmtAdmin->execute([$namaLengkap, $existingAdminId, $userId]);

                } else {
                    throw new RuntimeException('Profil admin tidak ditemukan atau telah dihapus.');
                }
            } elseif ($role === 'dosen') {
                $namaLengkap = trim((string)($data['nama_lengkap'] ?? $current['nama_lengkap'] ?? ''));
                $gelarDepan = isset($data['gelar_depan']) && trim($data['gelar_depan']) !== '' ? trim($data['gelar_depan']) : null;
                $gelarBelakang = isset($data['gelar_belakang']) && trim($data['gelar_belakang']) !== '' ? trim($data['gelar_belakang']) : null;
                $peminatan = isset($data['peminatan']) && trim($data['peminatan']) !== '' ? trim($data['peminatan']) : null;

                $checkDosen = $this->db->prepare('
                    SELECT id FROM dosen WHERE user_id = ? AND deleted_at IS NULL LIMIT 1 FOR UPDATE
                ');
                $checkDosen->execute([$userId]);
                $existingDosenId = $checkDosen->fetchColumn();

                if (!$existingDosenId) {
                    throw new RuntimeException('Profil dosen tidak ditemukan atau telah dihapus.');
                }

                $stmtDosen = $this->db->prepare('
                    UPDATE dosen
                    SET nama_lengkap = ?,
                        gelar_depan = ?,
                        gelar_belakang = ?,
                        peminatan = ?,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = ? AND user_id = ? AND deleted_at IS NULL
                ');
                $stmtDosen->execute([$namaLengkap, $gelarDepan, $gelarBelakang, $peminatan, $existingDosenId, $userId]);

            } elseif ($role === 'mahasiswa') {
                $namaLengkap = trim((string)($data['nama_lengkap'] ?? $current['nama_lengkap'] ?? ''));
                $alamat = isset($data['alamat']) && trim($data['alamat']) !== '' ? trim($data['alamat']) : null;
                $noTelp = isset($data['no_telp']) && trim($data['no_telp']) !== '' ? trim($data['no_telp']) : null;
                $namaOrtu = trim((string)($data['nama_ortu'] ?? $current['nama_ortu'] ?? ''));
                $noTelpOrtu = trim((string)($data['no_telp_ortu'] ?? $current['no_telp_ortu'] ?? ''));

                $fotoProfile = array_key_exists('foto_profile', $data) ? $data['foto_profile'] : ($current['foto_profile'] ?? null);

                $sertifikat = null;
                if (array_key_exists('sertifikat', $data)) {
                    $sertifikat = $this->sanitizeCertificatesForStorage($data['sertifikat']);
                } elseif (isset($current['sertifikat'])) {
                    $sertifikat = $this->sanitizeCertificatesForStorage($current['sertifikat']);
                }

                $checkMhs = $this->db->prepare('
                    SELECT id FROM mahasiswa WHERE user_id = ? AND deleted_at IS NULL LIMIT 1 FOR UPDATE
                ');
                $checkMhs->execute([$userId]);
                $existingMhsId = $checkMhs->fetchColumn();

                if (!$existingMhsId) {
                    throw new RuntimeException('Profil mahasiswa tidak ditemukan atau telah dihapus.');
                }

                $stmtMhs = $this->db->prepare('
                    UPDATE mahasiswa
                    SET nama_lengkap = ?,
                        alamat = ?,
                        no_telp = ?,
                        nama_ortu = ?,
                        no_telp_ortu = ?,
                        foto_profile = ?,
                        sertifikat = ?,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = ? AND user_id = ? AND deleted_at IS NULL
                ');
                $stmtMhs->execute([
                    $namaLengkap,
                    $alamat,
                    $noTelp,
                    $namaOrtu,
                    $noTelpOrtu,
                    $fotoProfile,
                    $sertifikat,
                    $existingMhsId,
                    $userId
                ]);

                // #17: Jika mahasiswa mengunggah/memperbarui sertifikat -> notifikasi ke Admin
                $oldNorm = $this->normalizeCertificatesForCompare($current['sertifikat'] ?? null);
                $newNorm = $this->normalizeCertificatesForCompare($data['sertifikat'] ?? null);
                if (array_key_exists('sertifikat', $data) && !empty($newNorm) && $newNorm !== $oldNorm) {
                    $taStmt = $this->db->prepare('SELECT id, status FROM tugas_akhir WHERE mahasiswa_id = ? AND deleted_at IS NULL ORDER BY created_at DESC LIMIT 1');
                    $taStmt->execute([$existingMhsId]);
                    $taRow = $taStmt->fetch(PDO::FETCH_ASSOC);
                    if ($taRow) {
                        $adminRecipients = LogTugasAkhirModel::getAdminRecipients($this->db, '/admin/verifikasi-berkas');
                        LogTugasAkhirModel::notify(
                            $this->db,
                            (string) $taRow['id'],
                            $userId,
                            'skripsi',
                            "{$namaLengkap} mengunggah sertifikat untuk verifikasi",
                            (string) $taRow['status'],
                            (string) $taRow['status'],
                            $adminRecipients
                        );
                    }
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

    /**
     * Memperbarui daftar sertifikat mahasiswa secara atomik dan mengirim notifikasi verifikasi ke Admin.
     *
     * Technical Sketch:
     * - Tables: `mahasiswa` (id, user_id, nama_lengkap, sertifikat, updated_at) & `tugas_akhir` / `log_tugas_akhir` (via `LogTugasAkhirModel::notify`)
     * - Transaction Strategy:
     *     Starts `$this->db->beginTransaction()` if no outer transaction is active;
     *     fetches active `mahasiswa` row by `user_id` (`deleted_at IS NULL`), sanitizes ephemeral `url` keys via
     *     `sanitizeCertificatesForStorage()`, updates `mahasiswa.sertifikat`, and notifies Admin recipients when
     *     new certificates are added or replaced; rolls back on any `Throwable`.
     * - Invariant: Never stores ephemeral S3 presigned URLs in `mahasiswa.sertifikat`.
     *
     * @param string $userId UUID pengguna akun mahasiswa
     * @param array<int, array<string, mixed>> $certificates Daftar metadata sertifikat kanonis (kosong jika seluruh berkas dihapus)
     * @return bool True jika baris `mahasiswa` ditemukan dan diperbarui, false jika UUID tidak valid atau profil tidak ditemukan
     * @throws Throwable Melempar ulang exception PDO/database setelah rollback transaksi
     */
    public function updateStudentCertificates(string $userId, array $certificates): bool
    {
        if (!Uuid::isValid($userId)) {
            return false;
        }

        $current = $this->getProfile($userId);
        if (!$current || strtolower((string) ($current['role'] ?? '')) !== 'mahasiswa') {
            return false;
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $curStmt = $this->db->prepare('SELECT id FROM mahasiswa WHERE user_id = ? AND deleted_at IS NULL LIMIT 1 FOR UPDATE');
            $curStmt->execute([$userId]);
            $mahasiswaId = $curStmt->fetchColumn();

            if (!$mahasiswaId) {
                if (!$hasOuterTx && $this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                return false;
            }

            $mahasiswaId = (string) $mahasiswaId;
            $namaLengkap = (string) ($current['nama_lengkap'] ?? 'Mahasiswa');
            $sanitizedJson = empty($certificates) ? null : $this->sanitizeCertificatesForStorage($certificates);

            $updStmt = $this->db->prepare('UPDATE mahasiswa SET sertifikat = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL');
            $updStmt->execute([$sanitizedJson, $mahasiswaId]);

            $oldNorm = $this->normalizeCertificatesForCompare($current['sertifikat'] ?? null);
            $newNorm = $this->normalizeCertificatesForCompare($certificates);
            if (!empty($newNorm) && count($newNorm) >= count($oldNorm) && $newNorm !== $oldNorm) {
                $taStmt = $this->db->prepare('SELECT id, status FROM tugas_akhir WHERE mahasiswa_id = ? AND deleted_at IS NULL ORDER BY created_at DESC LIMIT 1');
                $taStmt->execute([$mahasiswaId]);
                $taRow = $taStmt->fetch(PDO::FETCH_ASSOC);
                if ($taRow) {
                    $adminRecipients = LogTugasAkhirModel::getAdminRecipients($this->db, '/admin/verifikasi-berkas');
                    LogTugasAkhirModel::notify(
                        $this->db,
                        (string) $taRow['id'],
                        $userId,
                        'skripsi',
                        "{$namaLengkap} mengunggah sertifikat untuk verifikasi",
                        (string) $taRow['status'],
                        (string) $taRow['status'],
                        $adminRecipients
                    );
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

    /**
     * Hapus field ephemeral (seperti presigned URL) dari daftar sertifikat sebelum disimpan ke JSONB.
     */
    private function sanitizeCertificatesForStorage(mixed $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
                return $raw;
            }
            $items = $decoded;
        } elseif (is_array($raw)) {
            $items = $raw;
        } else {
            return null;
        }

        $sanitized = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            unset($item['url']);
            $sanitized[] = $item;
        }

        $encoded = json_encode($sanitized, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return $encoded !== false ? $encoded : '[]';
    }

    /**
     * Normalisasi daftar sertifikat dengan membuang field ephemeral (mis. presigned URL) sebelum dibandingkan.
     */
    private function normalizeCertificatesForCompare(mixed $raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $items = is_array($decoded) ? $decoded : [];
        } elseif (is_array($raw)) {
            $items = $raw;
        } else {
            return [];
        }

        $normalized = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            unset($item['url']);
            ksort($item);
            $normalized[] = $item;
        }
        return $normalized;
    }
}
