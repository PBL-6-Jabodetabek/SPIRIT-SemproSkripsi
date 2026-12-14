<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/S3.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/LogTugasAkhirModel.php';

use Ramsey\Uuid\Uuid;

class AdminVerifikasiBerkasModel
{
    private PDO $db;

    /**
     * Inisialisasi koneksi database pada model verifikasi berkas sertifikat admin.
     */
    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Mengambil semua daftar program studi aktif untuk dropdown filter verifikasi berkas.
     *
     * Technical Sketch:
     * - Table: `prodi` (`deleted_at IS NULL`), diurutkan berdasarkan `nama_prodi ASC`.
     *
     * @return array<int, array<string, mixed>> Daftar program studi aktif (`id`, `kode_prodi`, `nama_prodi`, `jenjang`).
     */
    public function getAllProdi(): array
    {
        $stmt = $this->db->query('
            SELECT id, kode_prodi, nama_prodi, jenjang
            FROM prodi
            WHERE deleted_at IS NULL
            ORDER BY nama_prodi ASC
        ');
        return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
    }

    /**
     * Susun klausa WHERE dan parameter untuk daftar mahasiswa yang sudah mengisi sertifikat.
     *
     * Technical Sketch:
     * - Memfilter `m.deleted_at IS NULL`, `u.deleted_at IS NULL`, dan `m.sertifikat` berupa JSONB array non-kosong.
     * - Mendukung filter pencarian `ILIKE`, status sertifikat (`valid`/`menunggu`/`tidak_valid`), filter `m.prodi_id = ?` (UUID valid), serta filter status akun (`u.is_active = TRUE/FALSE`).
     *
     * @param string|null $search Kata kunci pencarian (nama, NIM, email, nama prodi).
     * @param string|null $status Filter status verifikasi sertifikat (`valid`, `menunggu`, `tidak_valid`).
     * @param string|null $prodiId Filter UUID program studi opsional.
     * @param string|null $akunStatus Filter status akun user (`aktif`, `nonaktif`, `semua`, atau `null`).
     * @return array{0: string, 1: array<int, string>}
     */
    private function buildWhere(?string $search = null, ?string $status = null, ?string $prodiId = null, ?string $akunStatus = null): array
    {
        $conditions = [
            'm.deleted_at IS NULL',
            'u.deleted_at IS NULL',
            'm.sertifikat IS NOT NULL',
            "jsonb_typeof(m.sertifikat) = 'array'",
            'jsonb_array_length(m.sertifikat) > 0',
        ];
        $params = [];

        $search = trim((string) $search);
        if ($search !== '') {
            $conditions[] = '(m.nama_lengkap ILIKE ? OR m.nim ILIKE ? OR u.email ILIKE ? OR COALESCE(p.nama_prodi, \'\') ILIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $status = strtolower(trim((string) $status));
        if ($status === 'valid') {
            $conditions[] = "EXISTS (SELECT 1 FROM jsonb_array_elements(m.sertifikat) elem WHERE COALESCE(LOWER(elem->>'status'), 'menunggu') = 'valid')";
        } elseif ($status === 'menunggu') {
            $conditions[] = "NOT EXISTS (SELECT 1 FROM jsonb_array_elements(m.sertifikat) elem WHERE COALESCE(LOWER(elem->>'status'), 'menunggu') = 'valid')";
            $conditions[] = "EXISTS (SELECT 1 FROM jsonb_array_elements(m.sertifikat) elem WHERE COALESCE(LOWER(elem->>'status'), 'menunggu') = 'menunggu')";
        } elseif ($status === 'tidak_valid') {
            $conditions[] = "NOT EXISTS (SELECT 1 FROM jsonb_array_elements(m.sertifikat) elem WHERE COALESCE(LOWER(elem->>'status'), 'menunggu') IN ('valid', 'menunggu'))";
        }

        $akunStatus = strtolower(trim((string) $akunStatus));
        if ($akunStatus === 'aktif') {
            $conditions[] = 'u.is_active = TRUE';
        } elseif ($akunStatus === 'nonaktif') {
            $conditions[] = 'u.is_active = FALSE';
        }

        if ($prodiId !== null && Uuid::isValid($prodiId)) {
            $conditions[] = 'm.prodi_id = ?';
            $params[] = $prodiId;
        }

        return [implode(' AND ', $conditions), $params];
    }

    /**
     * Menghitung total mahasiswa yang memiliki sertifikat sesuai filter pencarian, status verifikasi, prodi, dan status akun.
     *
     * @param string|null $search Kata kunci pencarian berdasarkan nama, NIM, email, atau prodi.
     * @param string|null $status Filter status verifikasi sertifikat (valid, menunggu, tidak_valid).
     * @param string|null $prodiId Filter UUID program studi opsional.
     * @param string|null $akunStatus Filter status akun user (`aktif`, `nonaktif`, `semua`, atau `null`).
     * @return int Jumlah total mahasiswa yang cocok.
     */
    public function countAll(?string $search = null, ?string $status = null, ?string $prodiId = null, ?string $akunStatus = null): int
    {
        [$where, $params] = $this->buildWhere($search, $status, $prodiId, $akunStatus);
        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM mahasiswa m
            JOIN users u ON u.id = m.user_id
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            WHERE {$where}
        ");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Mengambil daftar mahasiswa bersertifikat beserta ringkasan sertifikatnya dengan pagination dan filter aktif.
     *
     * @param string|null $search Kata kunci pencarian berdasarkan nama, NIM, email, atau prodi.
     * @param string|null $status Filter status verifikasi sertifikat (valid, menunggu, tidak_valid).
     * @param int $page Nomor halaman saat ini (minimal 1).
     * @param int $perPage Jumlah data per halaman (1 hingga 100).
     * @param string|null $prodiId Filter UUID program studi opsional.
     * @param string|null $akunStatus Filter status akun user (`aktif`, `nonaktif`, `semua`, atau `null`).
     * @return array<int, array<string, mixed>> Daftar data mahasiswa beserta daftar dan ringkasan sertifikatnya.
     */
    public function getPaginated(?string $search = null, ?string $status = null, int $page = 1, int $perPage = 10, ?string $prodiId = null, ?string $akunStatus = null): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        [$where, $params] = $this->buildWhere($search, $status, $prodiId, $akunStatus);
        $params[] = $perPage;
        $params[] = $offset;

        $stmt = $this->db->prepare("
            SELECT m.id,
                   m.nim,
                   m.nama_lengkap,
                   m.sertifikat AS sertifikat_raw,
                   m.updated_at,
                   u.email,
                   u.is_active,
                   p.nama_prodi
            FROM mahasiswa m
            JOIN users u ON u.id = m.user_id
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            WHERE {$where}
            ORDER BY m.updated_at DESC, m.nama_lengkap ASC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($rows as &$row) {
            $certs = $this->parseSertifikat($row['sertifikat_raw'] ?? null, false);
            $summary = $this->getSertifikatSummary($certs);
            $row['sertifikat_list'] = $certs;
            $row['sertifikat_summary'] = $summary;
            $row['sertifikat_count'] = $summary['total'];
            unset($row['sertifikat_raw']);
        }
        unset($row);

        return $rows;
    }

    /**
     * Ringkasan status verifikasi sertifikat seluruh mahasiswa bersertifikat.
     *
     * @return array{total: int, valid: int, menunggu: int, tidak_valid: int}
     */
    public function getSummary(): array
    {
        $stmt = $this->db->query("
            SELECT
                COUNT(*) AS total,
                COUNT(*) FILTER (WHERE has_valid) AS valid,
                COUNT(*) FILTER (WHERE NOT has_valid AND has_pending) AS menunggu,
                COUNT(*) FILTER (WHERE NOT has_valid AND NOT has_pending) AS tidak_valid
            FROM (
                SELECT
                    BOOL_OR(COALESCE(LOWER(TRIM(elem->>'status')), 'menunggu') = 'valid') AS has_valid,
                    BOOL_OR(COALESCE(LOWER(TRIM(elem->>'status')), 'menunggu') NOT IN ('valid', 'tidak_valid')) AS has_pending
                FROM mahasiswa m
                JOIN users u ON u.id = m.user_id
                CROSS JOIN LATERAL jsonb_array_elements(m.sertifikat) AS elem
                WHERE m.deleted_at IS NULL
                  AND u.deleted_at IS NULL
                  AND m.sertifikat IS NOT NULL
                  AND jsonb_typeof(m.sertifikat) = 'array'
                  AND jsonb_array_length(m.sertifikat) > 0
                  AND jsonb_typeof(elem) = 'object'
                  AND TRIM(COALESCE(elem->>'key', '')) <> ''
                GROUP BY m.id
            ) AS cert_stats
        ");
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'total'       => (int) ($row['total'] ?? 0),
            'valid'       => (int) ($row['valid'] ?? 0),
            'menunggu'    => (int) ($row['menunggu'] ?? 0),
            'tidak_valid' => (int) ($row['tidak_valid'] ?? 0),
        ];
    }

    /**
     * Mengambil detail data mahasiswa beserta daftar sertifikat (dengan presigned URL) dan ringkasannya.
     *
     * @param string $mahasiswaId UUID mahasiswa.
     * @return array<string, mixed>|null Data detail mahasiswa dan sertifikatnya, atau null jika tidak ditemukan/tidak valid.
     */
    public function getByMahasiswaId(string $mahasiswaId): ?array
    {
        if (!Uuid::isValid($mahasiswaId)) {
            return null;
        }

        $stmt = $this->db->prepare("
            SELECT m.id,
                   m.user_id,
                   m.nim,
                   m.nama_lengkap,
                   m.sertifikat AS sertifikat_raw,
                   m.updated_at,
                   u.email,
                   u.is_active,
                   p.nama_prodi,
                   p.kode_prodi,
                   p.jenjang
            FROM mahasiswa m
            JOIN users u ON u.id = m.user_id AND u.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            WHERE m.id = ?
              AND m.deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([$mahasiswaId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $certs = $this->parseSertifikat($row['sertifikat_raw'] ?? null, true);
        $summary = $this->getSertifikatSummary($certs);

        $row['sertifikat_list'] = $certs;
        $row['sertifikat_summary'] = $summary;
        $row['sertifikat_count'] = $summary['total'];
        unset($row['sertifikat_raw']);

        return $row;
    }

    /**
     * Mengambil daftar opsi mahasiswa aktif beserta jumlah sertifikat yang dimiliki.
     *
     * @return array<int, array<string, mixed>> Daftar opsi mahasiswa aktif.
     */
    public function getMahasiswaOptions(): array
    {
        return $this->db->query("
            SELECT m.id,
                   m.nim,
                   m.nama_lengkap,
                   p.nama_prodi,
                   CASE
                       WHEN m.sertifikat IS NOT NULL AND jsonb_typeof(m.sertifikat) = 'array'
                       THEN jsonb_array_length(m.sertifikat)
                       ELSE 0
                   END AS cert_count
            FROM mahasiswa m
            JOIN users u ON u.id = m.user_id AND u.deleted_at IS NULL AND u.is_active = TRUE
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            WHERE m.deleted_at IS NULL
            ORDER BY cert_count ASC, m.nama_lengkap ASC
        ")->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Parse JSONB sertifikat mahasiswa.
     *
     * @return array<int, array<string, mixed>>
     */
    public function parseSertifikat(mixed $raw, bool $withUrls = true): array
    {
        if (empty($raw)) {
            return [];
        }

        $list = [];
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $list = is_array($decoded) ? $decoded : [];
        } elseif (is_array($raw)) {
            $list = $raw;
        }

        $result = [];
        foreach ($list as $item) {
            if (!is_array($item)) {
                continue;
            }

            $key = trim((string) ($item['key'] ?? ''));
            if ($key === '') {
                continue;
            }
            $isValidS3Key = str_starts_with($key, 'mahasiswa/sertifikat/')
                && !str_contains($key, '..')
                && !preg_match('#^https?://#i', $key);

            $name = trim((string) ($item['name'] ?? 'Sertifikat'));
            $uploadedAt = !empty($item['uploaded_at']) ? (string) $item['uploaded_at'] : null;
            $status = strtolower(trim((string) ($item['status'] ?? 'menunggu')));
            if (!in_array($status, ['valid', 'tidak_valid', 'menunggu'], true)) {
                $status = 'menunggu';
            }
            $verifiedAt = !empty($item['verified_at']) ? (string) $item['verified_at'] : null;
            $verifiedBy = !empty($item['verified_by']) ? (string) $item['verified_by'] : null;

            $url = null;
            if ($withUrls && $isValidS3Key) {
                try {
                    $url = S3::getPresignedUrl($key);
                } catch (\Throwable $e) {
                    error_log('AdminVerifikasiBerkasModel::parseSertifikat presigned URL warning: ' . $e->getMessage());
                }
            }

            $result[] = [
                'key'         => $key,
                'name'        => $name,
                'size'        => isset($item['size']) ? (int) $item['size'] : null,
                'mime'        => isset($item['mime']) ? (string) $item['mime'] : null,
                'uploaded_at' => $uploadedAt,
                'status'      => $status,
                'verified_at' => $verifiedAt,
                'verified_by' => $verifiedBy,
                'url'         => $url,
            ];
        }

        return $result;
    }

    /**
     * Ringkasan status sertifikat mahasiswa.
     *
     * @param array<int, array<string, mixed>> $certs
     * @return array{
     *     total: int,
     *     has_minimum: bool,
     *     valid_count: int,
     *     rejected_count: int,
     *     pending_count: int,
     *     is_valid: bool,
     *     status_key: string,
     *     status_label: string,
     *     status_badge_class: string
     * }
     */
    public function getSertifikatSummary(array $certs): array
    {
        $total = count($certs);
        $validCount = 0;
        $rejectedCount = 0;
        $pendingCount = 0;

        foreach ($certs as $cert) {
            $status = (string) ($cert['status'] ?? 'menunggu');
            if ($status === 'valid') {
                $validCount++;
            } elseif ($status === 'tidak_valid') {
                $rejectedCount++;
            } else {
                $pendingCount++;
            }
        }

        if ($total === 0) {
            $statusKey = 'kosong';
            $statusLabel = 'Belum Ada Sertifikat';
            $badgeClass = 'border-slate-200 bg-slate-50 text-slate-600';
        } elseif ($validCount > 0) {
            $statusKey = 'valid';
            $statusLabel = 'Valid (' . $validCount . ' diterima)';
            $badgeClass = 'border-emerald-200 bg-emerald-50 text-emerald-700';
        } elseif ($rejectedCount > 0 && $pendingCount === 0) {
            $statusKey = 'tidak_valid';
            $statusLabel = 'Ditolak (' . $rejectedCount . ')';
            $badgeClass = 'border-red-200 bg-red-50 text-red-700';
        } else {
            $statusKey = 'menunggu';
            $statusLabel = 'Menunggu Validasi';
            $badgeClass = 'border-amber-200 bg-amber-50 text-amber-800';
        }

        return [
            'total'              => $total,
            'has_minimum'        => $total >= 1,
            'valid_count'        => $validCount,
            'rejected_count'     => $rejectedCount,
            'pending_count'      => $pendingCount,
            'is_valid'           => $validCount > 0,
            'status_key'         => $statusKey,
            'status_label'       => $statusLabel,
            'status_badge_class' => $badgeClass,
        ];
    }

    /**
     * Tambahkan sertifikat baru ke mahasiswa tertentu (append ke daftar sertifikat).
     *
     * @param array<int, array<string, mixed>> $newCerts
     */
    public function addCertificates(string $mahasiswaId, array $newCerts, ?string $adminUserId = null): bool
    {
        if (!Uuid::isValid($mahasiswaId) || empty($newCerts)) {
            return false;
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare("
                SELECT m.id, m.sertifikat
                FROM mahasiswa m
                JOIN users u ON u.id = m.user_id AND u.deleted_at IS NULL AND u.is_active = TRUE
                WHERE m.id = ? AND m.deleted_at IS NULL
                FOR UPDATE OF m
            ");
            $stmt->execute([$mahasiswaId]);
            $mhs = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$mhs) {
                throw new RuntimeException('Data mahasiswa tidak ditemukan atau akun tidak aktif.');
            }

            $existing = $this->decodeRawList($mhs['sertifikat'] ?? null);
            $merged = array_merge($existing, $newCerts);
            $newJson = json_encode($merged, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

            $upd = $this->db->prepare('
                UPDATE mahasiswa
                SET sertifikat = ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ');
            $upd->execute([$newJson, $mahasiswaId]);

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
     * Perbarui daftar sertifikat mahasiswa (hapus yang ditandai, ubah status jika diubah, tambah file baru).
     *
     * @param string[] $removeKeys
     * @param array<string, string> $statusUpdates Map cert_key => status ('menunggu'|'valid'|'tidak_valid')
     * @param array<int, array<string, mixed>> $newCerts
     * @return string[] S3 keys yang dihapus untuk dibersihkan di controller
     */
    public function updateCertificates(
        string $mahasiswaId,
        array $removeKeys,
        array $statusUpdates,
        array $newCerts,
        ?string $adminUserId = null
    ): array {
        if (!Uuid::isValid($mahasiswaId)) {
            throw new InvalidArgumentException('ID mahasiswa tidak valid.');
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare('
                SELECT id, sertifikat
                FROM mahasiswa
                WHERE id = ? AND deleted_at IS NULL
                FOR UPDATE
            ');
            $stmt->execute([$mahasiswaId]);
            $mhs = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$mhs) {
                throw new RuntimeException('Data mahasiswa tidak ditemukan.');
            }

            $existing = $this->decodeRawList($mhs['sertifikat'] ?? null);
            $remaining = [];
            $deletedKeys = [];

            foreach ($existing as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $key = trim((string) ($item['key'] ?? ''));
                if ($key === '') {
                    continue;
                }

                if (in_array($key, $removeKeys, true)) {
                    $deletedKeys[] = $key;
                    continue;
                }

                if (isset($statusUpdates[$key]) && in_array($statusUpdates[$key], ['menunggu', 'valid', 'tidak_valid'], true)) {
                    $newStatus = $statusUpdates[$key];
                    $oldStatus = strtolower(trim((string) ($item['status'] ?? 'menunggu')));
                    $item['status'] = $newStatus;
                    $item['catatan'] = null;
                    if ($newStatus !== $oldStatus && in_array($newStatus, ['valid', 'tidak_valid'], true)) {
                        $item['verified_at'] = date('Y-m-d H:i:s');
                        $item['verified_by'] = $adminUserId;
                    } elseif ($newStatus === 'menunggu') {
                        unset($item['verified_at'], $item['verified_by']);
                    }
                }

                $remaining[] = $item;
            }

            $finalList = array_merge($remaining, $newCerts);
            if (empty($finalList)) {
                throw new DomainException('Minimal 1 sertifikat harus tersimpan. Gunakan tombol Hapus pada daftar jika ingin menghapus seluruh sertifikat.');
            }

            $newJson = json_encode($finalList, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $upd = $this->db->prepare('
                UPDATE mahasiswa
                SET sertifikat = ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ');
            $upd->execute([$newJson, $mahasiswaId]);

            if (!$hasOuterTx) {
                $this->db->commit();
            }

            return $deletedKeys;
        } catch (\Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Hapus seluruh sertifikat milik mahasiswa (reset kolom sertifikat menjadi NULL).
     *
     * @return string[] S3 keys yang perlu dihapus dari penyimpanan cloud
     */
    public function clearCertificates(string $mahasiswaId, ?string $adminUserId = null): array
    {
        if (!Uuid::isValid($mahasiswaId)) {
            return [];
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare('
                SELECT id, sertifikat
                FROM mahasiswa
                WHERE id = ? AND deleted_at IS NULL
                FOR UPDATE
            ');
            $stmt->execute([$mahasiswaId]);
            $mhs = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$mhs) {
                throw new RuntimeException('Data mahasiswa tidak ditemukan.');
            }

            $existing = $this->decodeRawList($mhs['sertifikat'] ?? null);
            $deletedKeys = [];
            foreach ($existing as $item) {
                if (is_array($item) && !empty($item['key'])) {
                    $deletedKeys[] = (string) $item['key'];
                }
            }

            $upd = $this->db->prepare('
                UPDATE mahasiswa
                SET sertifikat = NULL,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ');
            $upd->execute([$mahasiswaId]);

            if (!$hasOuterTx) {
                $this->db->commit();
            }

            return $deletedKeys;
        } catch (\Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Verifikasi sertifikat mahasiswa: Terima ('valid') atau Tolak ('tidak_valid') tanpa catatan admin.
     */
    public function verifySertifikat(string $mahasiswaId, string $certKey, string $status, string $adminUserId): bool
    {
        if (!Uuid::isValid($mahasiswaId) || !Uuid::isValid($adminUserId)) {
            return false;
        }

        $status = strtolower(trim($status));
        if (!in_array($status, ['valid', 'tidak_valid'], true)) {
            throw new InvalidArgumentException('Status verifikasi hanya boleh "valid" atau "tidak_valid".');
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare('
                SELECT id, sertifikat
                FROM mahasiswa
                WHERE id = ? AND deleted_at IS NULL
                FOR UPDATE
            ');
            $stmt->execute([$mahasiswaId]);
            $mhs = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$mhs) {
                throw new RuntimeException('Data mahasiswa tidak ditemukan.');
            }

            $list = $this->decodeRawList($mhs['sertifikat'] ?? null);
            $found = false;
            $certName = 'Sertifikat';

            foreach ($list as &$item) {
                if (is_array($item) && ($item['key'] ?? '') === $certKey) {
                    $item['status']      = $status;
                    $item['catatan']     = null;
                    $item['verified_at'] = date('Y-m-d H:i:s');
                    $item['verified_by'] = $adminUserId;
                    $certName            = (string) ($item['name'] ?? 'Sertifikat');
                    $found               = true;
                    break;
                }
            }
            unset($item);

            if (!$found) {
                throw new RuntimeException('Sertifikat yang dipilih tidak ditemukan pada profil mahasiswa.');
            }

            $newJson = json_encode($list, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

            $upd = $this->db->prepare('
                UPDATE mahasiswa
                SET sertifikat = ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ');
            $upd->execute([$newJson, $mahasiswaId]);

            $taStmt = $this->db->prepare('
                SELECT id, status
                FROM tugas_akhir
                WHERE mahasiswa_id = ? AND deleted_at IS NULL
                ORDER BY created_at DESC
                LIMIT 1
            ');
            $taStmt->execute([$mahasiswaId]);
            $ta = $taStmt->fetch(PDO::FETCH_ASSOC);

            if ($ta) {
                $taId = (string) $ta['id'];
                $statusTa = (string) $ta['status'];
                $taCtx = LogTugasAkhirModel::getTugasAkhirContext($this->db, $taId);
                $mhsNama = (string) ($taCtx['mahasiswa_nama'] ?? 'Mahasiswa');
                $recipients = !empty($taCtx['mahasiswa_user_id'])
                    ? [['user_id' => (string) $taCtx['mahasiswa_user_id'], 'role' => 'mahasiswa', 'url' => '/mahasiswa/skripsi/pendaftaran']]
                    : [];
                $message = $status === 'valid'
                    ? "Admin memverifikasi sertifikat {$mhsNama} (Diterima)"
                    : "Admin menolak sertifikat {$mhsNama}";

                LogTugasAkhirModel::notify(
                    $this->db,
                    $taId,
                    $adminUserId,
                    'skripsi',
                    $message,
                    $statusTa,
                    $statusTa,
                    $recipients,
                    'Berkas "' . $certName . '" diverifikasi oleh admin.'
                );
            }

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
     * @return array<int, array<string, mixed>>
     */
    private function decodeRawList(mixed $raw): array
    {
        if (empty($raw)) {
            return [];
        }
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            return is_array($decoded) ? $decoded : [];
        }
        if (is_array($raw)) {
            return $raw;
        }
        return [];
    }
}
