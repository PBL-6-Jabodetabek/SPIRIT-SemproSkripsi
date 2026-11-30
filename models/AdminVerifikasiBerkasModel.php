<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/S3.php';
require_once __DIR__ . '/AuditTrailModel.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class AdminVerifikasiBerkasModel
{
    private PDO $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Susun klausa WHERE dan parameter untuk daftar mahasiswa yang sudah mengisi sertifikat.
     *
     * @return array{0: string, 1: array<int, string>}
     */
    private function buildWhere(?string $search = null, ?string $status = null): array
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

        return [implode(' AND ', $conditions), $params];
    }

    public function countAll(?string $search = null, ?string $status = null): int
    {
        [$where, $params] = $this->buildWhere($search, $status);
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

    public function getPaginated(?string $search = null, ?string $status = null, int $page = 1, int $perPage = 10): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        [$where, $params] = $this->buildWhere($search, $status);
        $params[] = $perPage;
        $params[] = $offset;

        $stmt = $this->db->prepare("
            SELECT m.id,
                   m.nim,
                   m.nama_lengkap,
                   m.kelas,
                   m.angkatan,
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
            SELECT m.sertifikat AS sertifikat_raw
            FROM mahasiswa m
            JOIN users u ON u.id = m.user_id
            WHERE m.deleted_at IS NULL
              AND u.deleted_at IS NULL
              AND m.sertifikat IS NOT NULL
              AND jsonb_typeof(m.sertifikat) = 'array'
              AND jsonb_array_length(m.sertifikat) > 0
        ");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $summary = [
            'total'       => 0,
            'valid'       => 0,
            'menunggu'    => 0,
            'tidak_valid' => 0,
        ];

        foreach ($rows as $row) {
            $certs = $this->parseSertifikat($row['sertifikat_raw'] ?? null, false);
            if (empty($certs)) {
                continue;
            }
            $certSummary = $this->getSertifikatSummary($certs);
            $summary['total']++;
            if ($certSummary['valid_count'] > 0) {
                $summary['valid']++;
            } elseif ($certSummary['pending_count'] > 0) {
                $summary['menunggu']++;
            } else {
                $summary['tidak_valid']++;
            }
        }

        return $summary;
    }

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
                   m.kelas,
                   m.angkatan,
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

    public function getMahasiswaOptions(): array
    {
        return $this->db->query("
            SELECT m.id,
                   m.nim,
                   m.nama_lengkap,
                   m.kelas,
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

            $name = trim((string) ($item['name'] ?? 'Sertifikat'));
            $uploadedAt = !empty($item['uploaded_at']) ? (string) $item['uploaded_at'] : null;
            $status = strtolower(trim((string) ($item['status'] ?? 'menunggu')));
            if (!in_array($status, ['valid', 'tidak_valid', 'menunggu'], true)) {
                $status = 'menunggu';
            }
            $verifiedAt = !empty($item['verified_at']) ? (string) $item['verified_at'] : null;
            $verifiedBy = !empty($item['verified_by']) ? (string) $item['verified_by'] : null;

            $url = null;
            if ($withUrls) {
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

            AuditTrailModel::log('UPDATE', 'mahasiswa', [
                'id'               => $mahasiswaId,
                'added_sertifikat' => count($newCerts),
            ], [
                'id'               => $mahasiswaId,
                'prev_sertifikat'  => count($existing),
            ], $adminUserId, $this->db);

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

            AuditTrailModel::log('UPDATE', 'mahasiswa', [
                'id'                => $mahasiswaId,
                'total_sertifikat'  => count($finalList),
                'removed_count'     => count($deletedKeys),
                'added_count'       => count($newCerts),
            ], [
                'id' => $mahasiswaId,
            ], $adminUserId, $this->db);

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

            AuditTrailModel::log('DELETE', 'mahasiswa', [
                'id'                 => $mahasiswaId,
                'cleared_sertifikat' => count($deletedKeys),
            ], [
                'id' => $mahasiswaId,
            ], $adminUserId, $this->db);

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
                $aktivitasLog = 'Verifikasi Sertifikat: ' . ($status === 'valid' ? 'Valid (Diterima)' : 'Tidak Valid (Ditolak)');
                $keteranganLog = 'Berkas "' . $certName . '" diverifikasi oleh admin.';

                $logStmt = $this->db->prepare("
                    INSERT INTO log_tugas_akhir (
                        id, tugas_akhir_id, user_id, tipe, aktivitas,
                        status_lama, status_baru, keterangan, created_at
                    ) VALUES (?, ?, ?, 'skripsi', ?, ?, ?, ?, CURRENT_TIMESTAMP)
                ");
                $logStmt->execute([
                    Uuid::uuid4()->toString(),
                    $taId,
                    $adminUserId,
                    $aktivitasLog,
                    $statusTa,
                    $statusTa,
                    $keteranganLog,
                ]);
            }

            AuditTrailModel::log('UPDATE', 'mahasiswa', [
                'id'                => $mahasiswaId,
                'sertifikat_key'    => $certKey,
                'status_verifikasi' => $status,
            ], [
                'id' => $mahasiswaId,
            ], $adminUserId, $this->db);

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
