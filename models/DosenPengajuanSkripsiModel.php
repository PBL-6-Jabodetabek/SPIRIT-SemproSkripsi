<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/S3.php';
require_once __DIR__ . '/AuditTrailModel.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class DosenPengajuanSkripsiModel
{
    private PDO $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Ambil ID dosen dari user_id yang sedang login.
     */
    public function dosenIdForUser(string $userId): ?string
    {
        if (!Uuid::isValid($userId)) {
            return null;
        }

        $stmt = $this->db->prepare('
            SELECT id
            FROM dosen
            WHERE user_id = ? AND deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? (string) $row['id'] : null;
    }

    /**
     * Ambil daftar pengajuan sidang skripsi dari mahasiswa yang dibimbing oleh dosen.
     *
     * @param array{nama?: string, status?: string} $filters
     * @return array<int, array<string, mixed>>
     */
    public function getRequestsForDosen(string $dosenId, array $filters = []): array
    {
        if (!Uuid::isValid($dosenId)) {
            return [];
        }

        $sql = "
            SELECT ta.id,
                   ta.mahasiswa_id,
                   ta.tahun_akademik_id,
                   ta.judul,
                   ta.status AS status_ta,
                   ta.created_at,
                   ta.updated_at,
                   m.nim,
                   m.nama_lengkap AS nama,
                   m.kelompok_id,
                   m.sertifikat AS mahasiswa_sertifikat_raw,
                   p.nama_prodi,
                   tak.tahun AS tahun_akademik_tahun,
                   tak.semester AS tahun_akademik_semester,
                   td.judul AS topik_judul,
                   (
                       SELECT MAX(l.created_at)
                       FROM log_tugas_akhir l
                       WHERE l.tugas_akhir_id = ta.id
                         AND l.tipe = 'skripsi'
                         AND l.aktivitas = 'Pengajuan Mau Sidang Skripsi'
                   ) AS submitted_at
            FROM tugas_akhir ta
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = ta.tahun_akademik_id AND tak.deleted_at IS NULL
            LEFT JOIN topik_dosen td ON td.id = ta.topik_dosen_id AND td.deleted_at IS NULL
            WHERE ta.deleted_at IS NULL
              AND (
                  ta.dosen_pembimbing_id = ?
                  OR (
                      ta.dosen_pembimbing_id IS NULL
                      AND EXISTS (
                          SELECT 1
                          FROM pembimbing pb
                          WHERE pb.mahasiswa_id = ta.mahasiswa_id
                            AND pb.dosen_id = ?
                            AND pb.deleted_at IS NULL
                      )
                  )
              )
              AND (
                  ta.status IN ('bimbingan_skripsi', 'sidang_skripsi')
                  OR EXISTS (
                      SELECT 1
                      FROM log_tugas_akhir l2
                      WHERE l2.tugas_akhir_id = ta.id
                        AND l2.tipe = 'skripsi'
                  )
              )
        ";

        $params = [$dosenId, $dosenId];

        $namaFilter = trim((string) ($filters['nama'] ?? ''));
        if ($namaFilter !== '') {
            $sql .= ' AND (m.nama_lengkap ILIKE ? OR m.nim ILIKE ? OR ta.judul ILIKE ?)';
            $like = '%' . $namaFilter . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql .= ' ORDER BY ta.updated_at DESC, ta.created_at DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $statusFilter = trim((string) ($filters['status'] ?? ''));
        $result = [];

        $bimbinganCountMap = [];
        $logsByTa = [];
        $taIds = array_values(array_unique(array_filter(array_column($rows, 'id'))));
        if (!empty($taIds)) {
            $placeholders = implode(',', array_fill(0, count($taIds), '?'));

            $bimStmt = $this->db->prepare("
                SELECT tugas_akhir_id, COUNT(*) AS total
                FROM bimbingan
                WHERE tugas_akhir_id IN ({$placeholders})
                  AND tipe = 'skripsi'
                  AND status = 'diterima'
                  AND deleted_at IS NULL
                GROUP BY tugas_akhir_id
            ");
            $bimStmt->execute($taIds);
            foreach ($bimStmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $bRow) {
                $bimbinganCountMap[(string) $bRow['tugas_akhir_id']] = (int) $bRow['total'];
            }

            $logBatchStmt = $this->db->prepare("
                SELECT tugas_akhir_id, aktivitas, status_lama, status_baru, created_at
                FROM log_tugas_akhir
                WHERE tugas_akhir_id IN ({$placeholders})
                  AND tipe = 'skripsi'
                ORDER BY created_at DESC
            ");
            $logBatchStmt->execute($taIds);
            foreach ($logBatchStmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $lRow) {
                $logsByTa[(string) $lRow['tugas_akhir_id']][] = $lRow;
            }
        }

        foreach ($rows as $row) {
            $taId = (string) $row['id'];
            $taTahunId = (string) ($row['tahun_akademik_id'] ?? '');
            $taLogs = $logsByTa[$taId] ?? [];

            // Hitung bimbingan skripsi dari batch map
            $bimbinganCount = $bimbinganCountMap[$taId] ?? 0;

            // Histori penolakan dari batch map
            $rejectionInfo = $this->getRejectionHistory($taId, $taLogs);
            $minBimbingan = 10 + $rejectionInfo['count'];

            // Pengecekan Sertifikat (tanpa presigned URL S3 pada halaman daftar)
            $certs = $this->parseSertifikat($row['mahasiswa_sertifikat_raw'] ?? null, false);
            $certSummary = $this->getSertifikatSummary($certs);

            // Status Keputusan Pembimbing dari batch map
            $decisionInfo = $this->resolveDecisionInfo($taId, (string) $row['status_ta'], $taLogs);

            $item = array_merge($row, [
                'bimbingan_count'       => $bimbinganCount,
                'min_bimbingan'         => $minBimbingan,
                'bimbingan_cukup'       => ($bimbinganCount >= $minBimbingan),
                'penolakan_count'       => $rejectionInfo['count'],
                'sertifikat_count'      => $certSummary['total'],
                'sertifikat_valid_count'=> $certSummary['valid_count'],
                'sertifikat_cukup'      => $certSummary['has_minimum'],
                'sertifikat_status_label'=> $certSummary['status_label'],
                'status_persetujuan'    => $decisionInfo['status_key'],
                'status_label'          => $decisionInfo['label'],
                'status_badge_class'    => $decisionInfo['badge_class'],
                'can_approve'           => ($row['status_ta'] === 'bimbingan_skripsi' && $decisionInfo['status_key'] === 'menunggu' && $bimbinganCount >= $minBimbingan && $certSummary['has_minimum'] && $certSummary['is_valid']),
                'can_reject'            => ($row['status_ta'] === 'bimbingan_skripsi' && $decisionInfo['status_key'] === 'menunggu'),
            ]);

            if ($statusFilter !== '' && $decisionInfo['status_key'] !== $statusFilter) {
                continue;
            }

            $result[] = $item;
        }

        return $result;
    }

    /**
     * Ambil detail pengajuan sidang skripsi mahasiswa bimbingan.
     */
    public function getRequestDetail(string $tugasAkhirId, string $dosenId): ?array
    {
        if (!Uuid::isValid($tugasAkhirId) || !Uuid::isValid($dosenId)) {
            return null;
        }

        $stmt = $this->db->prepare("
            SELECT ta.*,
                   m.id AS mahasiswa_id,
                   m.nim,
                   m.nama_lengkap AS nama,
                   m.no_telp,
                   m.kelompok_id,
                   m.sertifikat AS mahasiswa_sertifikat_raw,
                   p.nama_prodi,
                   p.kode_prodi,
                   p.jenjang,
                   tak.tahun AS tahun_akademik_tahun,
                   tak.semester AS tahun_akademik_semester,
                   td.judul AS topik_judul,
                   d.nama_lengkap AS dosen_nama,
                   d.gelar_depan,
                   d.gelar_belakang
            FROM tugas_akhir ta
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = ta.tahun_akademik_id AND tak.deleted_at IS NULL
            LEFT JOIN topik_dosen td ON td.id = ta.topik_dosen_id AND td.deleted_at IS NULL
            LEFT JOIN dosen d ON d.id = ta.dosen_pembimbing_id AND d.deleted_at IS NULL
            WHERE ta.id = ?
              AND ta.deleted_at IS NULL
              AND (
                  ta.dosen_pembimbing_id = ?
                  OR (
                      ta.dosen_pembimbing_id IS NULL
                      AND EXISTS (
                          SELECT 1
                          FROM pembimbing pb
                          WHERE pb.mahasiswa_id = ta.mahasiswa_id
                            AND pb.dosen_id = ?
                            AND pb.deleted_at IS NULL
                      )
                  )
              )
            LIMIT 1
        ");
        $stmt->execute([$tugasAkhirId, $dosenId, $dosenId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $taId = (string) $row['id'];

        // Riwayat bimbingan skripsi
        $bimStmt = $this->db->prepare("
            SELECT b.*,
                   b.tanggal_bimbingan AS tanggal,
                   b.tujuan AS bab,
                   d.nama_lengkap AS dosen_nama,
                   d.gelar_depan,
                   d.gelar_belakang
            FROM bimbingan b
            LEFT JOIN pembimbing p ON p.id = b.pembimbing_id AND p.deleted_at IS NULL
            LEFT JOIN dosen d ON d.id = p.dosen_id AND d.deleted_at IS NULL
            WHERE b.tugas_akhir_id = ?
              AND b.tipe = 'skripsi'
              AND b.deleted_at IS NULL
            ORDER BY b.tahapan ASC, b.tanggal_bimbingan ASC
        ");
        $bimStmt->execute([$taId]);
        $bimbinganList = $bimStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $diterimaCount = 0;
        foreach ($bimbinganList as $bim) {
            if (($bim['status'] ?? '') === 'diterima') {
                $diterimaCount++;
            }
        }

        // Histori penolakan
        $rejectionInfo = $this->getRejectionHistory($taId);
        $minBimbingan = 10 + $rejectionInfo['count'];

        // Parse Sertifikat
        $certs = $this->parseSertifikat($row['mahasiswa_sertifikat_raw'] ?? null);
        $certSummary = $this->getSertifikatSummary($certs);

        // Status Keputusan Pembimbing
        $decisionInfo = $this->resolveDecisionInfo($taId, (string) $row['status']);

        // Log Aktivitas Skripsi
        $logStmt = $this->db->prepare("
            SELECT l.*,
                   COALESCE(m.nama_lengkap, d.nama_lengkap, u.email) AS user_name,
                   u.email AS user_email,
                   u.role AS user_role
            FROM log_tugas_akhir l
            LEFT JOIN users u ON u.id = l.user_id AND u.deleted_at IS NULL
            LEFT JOIN mahasiswa m ON m.user_id = u.id AND m.deleted_at IS NULL
            LEFT JOIN dosen d ON d.user_id = u.id AND d.deleted_at IS NULL
            WHERE l.tugas_akhir_id = ?
              AND l.tipe = 'skripsi'
            ORDER BY l.created_at DESC
        ");
        $logStmt->execute([$taId]);
        $logs = $logStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $row['bimbingan_list']           = $bimbinganList;
        $row['bimbingan_count']          = $diterimaCount;
        $row['min_bimbingan']            = $minBimbingan;
        $row['bimbingan_cukup']          = ($diterimaCount >= $minBimbingan);
        $row['penolakan_count']          = $rejectionInfo['count'];
        $row['sertifikat_list']          = $certs;
        $row['sertifikat_summary']       = $certSummary;
        $row['sertifikat_cukup']         = $certSummary['has_minimum'];
        $row['sertifikat_valid']         = $certSummary['is_valid'];
        $row['status_persetujuan']       = $decisionInfo['status_key'];
        $row['status_label']             = $decisionInfo['label'];
        $row['status_badge_class']       = $decisionInfo['badge_class'];
        $row['can_approve']              = ($row['status'] === 'bimbingan_skripsi' && $decisionInfo['status_key'] === 'menunggu' && $diterimaCount >= $minBimbingan && $certSummary['has_minimum'] && $certSummary['is_valid']);
        $row['can_reject']               = ($row['status'] === 'bimbingan_skripsi' && $decisionInfo['status_key'] === 'menunggu');
        $row['logs']                     = $logs;

        return $row;
    }

    /**
     * Menyetujui pengajuan maju sidang skripsi oleh dosen pembimbing.
     */
    public function approveSubmission(string $tugasAkhirId, string $dosenId, string $userId, ?string $catatan = null): bool
    {
        if (!Uuid::isValid($tugasAkhirId) || !Uuid::isValid($dosenId) || !Uuid::isValid($userId)) {
            return false;
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare("
                SELECT ta.id, ta.status, ta.mahasiswa_id, ta.dosen_pembimbing_id, m.sertifikat AS mahasiswa_sertifikat_raw
                FROM tugas_akhir ta
                JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
                WHERE ta.id = ?
                  AND ta.deleted_at IS NULL
                  AND (
                      ta.dosen_pembimbing_id = ?
                      OR (
                          ta.dosen_pembimbing_id IS NULL
                          AND EXISTS (
                              SELECT 1
                              FROM pembimbing pb
                              WHERE pb.mahasiswa_id = ta.mahasiswa_id
                                AND pb.dosen_id = ?
                                AND pb.deleted_at IS NULL
                          )
                      )
                  )
                FOR UPDATE OF ta
            ");
            $stmt->execute([$tugasAkhirId, $dosenId, $dosenId]);
            $ta = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$ta) {
                throw new RuntimeException('Pengajuan mahasiswa bimbingan tidak ditemukan.');
            }

            if ((string) $ta['status'] !== 'bimbingan_skripsi') {
                throw new RuntimeException('Pengajuan sidang skripsi hanya dapat disetujui pada tahap bimbingan skripsi.');
            }

            $decisionInfo = $this->resolveDecisionInfo($tugasAkhirId, (string) $ta['status']);
            if ($decisionInfo['status_key'] !== 'menunggu') {
                throw new RuntimeException('Pengajuan sidang skripsi ini belum diajukan atau sudah ditinjau.');
            }

            // Validasi bimbingan
            $bimStmt = $this->db->prepare("
                SELECT COUNT(*)
                FROM bimbingan
                WHERE tugas_akhir_id = ?
                  AND tipe = 'skripsi'
                  AND status = 'diterima'
                  AND deleted_at IS NULL
            ");
            $bimStmt->execute([$tugasAkhirId]);
            $jumlahBimbingan = (int) $bimStmt->fetchColumn();

            $rejectionInfo = $this->getRejectionHistory($tugasAkhirId);
            $minBimbingan = 10 + $rejectionInfo['count'];

            if ($jumlahBimbingan < $minBimbingan) {
                throw new RuntimeException("Jumlah bimbingan skripsi mahasiswa belum memenuhi syarat minimum ({$jumlahBimbingan}/{$minBimbingan} kali).");
            }

            // Validasi sertifikat minimum 1 dan sudah diverifikasi valid oleh Admin
            $certs = $this->parseSertifikat($ta['mahasiswa_sertifikat_raw'] ?? null);
            $certSummary = $this->getSertifikatSummary($certs);
            if (!$certSummary['has_minimum']) {
                throw new RuntimeException('Mahasiswa belum mengunggah sertifikat minimal 1.');
            }
            if (!$certSummary['is_valid']) {
                $certMsg = $certSummary['pending_count'] > 0
                    ? 'Sertifikat mahasiswa masih menunggu verifikasi Admin.'
                    : 'Belum ada sertifikat mahasiswa yang diverifikasi valid oleh Admin.';
                throw new RuntimeException($certMsg);
            }

            $updateTa = $this->db->prepare("
                UPDATE tugas_akhir
                SET updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $updateTa->execute([$tugasAkhirId]);

            $logNote = trim((string) $catatan);
            if ($logNote === '') {
                $logNote = 'Dosen pembimbing menyetujui pengajuan maju sidang skripsi.';
            }

            $logStmt = $this->db->prepare("
                INSERT INTO log_tugas_akhir (
                    id, tugas_akhir_id, user_id, tipe, aktivitas,
                    status_lama, status_baru, keterangan, created_at
                ) VALUES (?, ?, ?, 'skripsi', 'Pengajuan sidang disetujui pembimbing', ?, ?, ?, CURRENT_TIMESTAMP)
            ");
            $logStmt->execute([
                Uuid::uuid4()->toString(),
                $tugasAkhirId,
                $userId,
                (string) $ta['status'],
                (string) $ta['status'],
                $logNote,
            ]);

            AuditTrailModel::log('UPDATE', 'tugas_akhir', [
                'id'                   => $tugasAkhirId,
                'keputusan_pembimbing' => 'disetujui',
            ], [
                'id'     => $tugasAkhirId,
                'status' => (string) $ta['status'],
            ], $userId, $this->db);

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
     * Menolak pengajuan maju sidang skripsi oleh dosen pembimbing.
     */
    public function rejectSubmission(string $tugasAkhirId, string $dosenId, string $userId, string $catatan): bool
    {
        if (!Uuid::isValid($tugasAkhirId) || !Uuid::isValid($dosenId) || !Uuid::isValid($userId)) {
            return false;
        }

        $note = trim($catatan);
        if ($note === '') {
            throw new RuntimeException('Catatan penolakan wajib diisi.');
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare("
                SELECT ta.id, ta.status, ta.mahasiswa_id
                FROM tugas_akhir ta
                WHERE ta.id = ?
                  AND ta.deleted_at IS NULL
                  AND (
                      ta.dosen_pembimbing_id = ?
                      OR (
                          ta.dosen_pembimbing_id IS NULL
                          AND EXISTS (
                              SELECT 1
                              FROM pembimbing pb
                              WHERE pb.mahasiswa_id = ta.mahasiswa_id
                                AND pb.dosen_id = ?
                                AND pb.deleted_at IS NULL
                          )
                      )
                  )
                FOR UPDATE OF ta
            ");
            $stmt->execute([$tugasAkhirId, $dosenId, $dosenId]);
            $ta = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$ta) {
                throw new RuntimeException('Pengajuan mahasiswa bimbingan tidak ditemukan.');
            }

            $currentStatus = (string) $ta['status'];
            if ($currentStatus !== 'bimbingan_skripsi') {
                throw new RuntimeException('Pengajuan sidang skripsi hanya dapat ditolak pada tahap bimbingan skripsi.');
            }

            $decisionInfo = $this->resolveDecisionInfo($tugasAkhirId, $currentStatus);
            if ($decisionInfo['status_key'] !== 'menunggu') {
                throw new RuntimeException('Pengajuan sidang skripsi ini belum diajukan atau sudah ditinjau.');
            }

            $newStatus = 'bimbingan_skripsi';

            $updateTa = $this->db->prepare("
                UPDATE tugas_akhir
                SET status = ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $updateTa->execute([$newStatus, $tugasAkhirId]);

            $logStmt = $this->db->prepare("
                INSERT INTO log_tugas_akhir (
                    id, tugas_akhir_id, user_id, tipe, aktivitas,
                    status_lama, status_baru, keterangan, created_at
                ) VALUES (?, ?, ?, 'skripsi', 'Pengajuan sidang ditolak pembimbing', ?, ?, ?, CURRENT_TIMESTAMP)
            ");
            $logStmt->execute([
                Uuid::uuid4()->toString(),
                $tugasAkhirId,
                $userId,
                $currentStatus,
                $newStatus,
                $note,
            ]);

            AuditTrailModel::log('UPDATE', 'tugas_akhir', [
                'id'                   => $tugasAkhirId,
                'status'               => $newStatus,
                'keputusan_pembimbing' => 'ditolak',
            ], [
                'id'     => $tugasAkhirId,
                'status' => $currentStatus,
            ], $userId, $this->db);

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
     * Parse array / string JSONB sertifikat mahasiswa.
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
            $catatan = !empty($item['catatan']) ? trim((string) $item['catatan']) : null;

            $url = null;
            if ($withUrls) {
                try {
                    $url = S3::getPresignedUrl($key);
                } catch (\Throwable $e) {
                    error_log('DosenPengajuanSkripsiModel::parseSertifikat presigned URL warning: ' . $e->getMessage());
                }
            }

            $result[] = [
                'key'         => $key,
                'name'        => $name,
                'uploaded_at' => $uploadedAt,
                'status'      => $status,
                'catatan'     => $catatan,
                'url'         => $url,
            ];
        }

        return $result;
    }

    /**
     * Dapatkan ringkasan sertifikat mahasiswa.
     */
    public function getSertifikatSummary(array $certs): array
    {
        $total = count($certs);
        $validCount = 0;
        $rejectedCount = 0;
        $pendingCount = 0;

        foreach ($certs as $cert) {
            $status = $cert['status'] ?? 'menunggu';
            if ($status === 'valid') {
                $validCount++;
            } elseif ($status === 'tidak_valid') {
                $rejectedCount++;
            } else {
                $pendingCount++;
            }
        }

        $hasMinimum = ($total >= 1);
        $isValid = ($validCount > 0);

        if (!$hasMinimum) {
            $statusLabel = 'Belum Ada Sertifikat';
        } elseif ($validCount > 0) {
            $statusLabel = 'Sertifikat Valid (' . $validCount . ' diterima)';
        } elseif ($rejectedCount > 0 && $pendingCount === 0) {
            $statusLabel = 'Sertifikat Ditolak';
        } else {
            $statusLabel = 'Menunggu Validasi Admin';
        }

        return [
            'total'          => $total,
            'has_minimum'    => $hasMinimum,
            'valid_count'    => $validCount,
            'rejected_count' => $rejectedCount,
            'pending_count'  => $pendingCount,
            'is_valid'       => $isValid,
            'status_label'   => $statusLabel,
        ];
    }

    /**
     * Ambil histori penolakan sidang skripsi.
     */
    public function getRejectionHistory(string $tugasAkhirId, ?array $preloadedLogs = null): array
    {
        if ($preloadedLogs !== null) {
            $logs = $preloadedLogs;
        } else {
            $stmt = $this->db->prepare("
                SELECT l.aktivitas, l.status_lama, l.status_baru, l.created_at
                FROM log_tugas_akhir l
                WHERE l.tugas_akhir_id = ?
                  AND l.tipe = 'skripsi'
                ORDER BY l.created_at DESC
            ");
            $stmt->execute([$tugasAkhirId]);
            $logs = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        $advisorCount = 0;
        $examinerCount = 0;

        foreach ($logs as $log) {
            $aktivitas = strtolower((string) ($log['aktivitas'] ?? ''));

            if (str_contains($aktivitas, 'ditolak pembimbing')) {
                $advisorCount++;
            } elseif (str_contains($aktivitas, 'tidak diterima') || str_contains($aktivitas, 'ditolak penguji') || ((string) $log['status_lama'] === 'sidang_skripsi' && in_array((string) $log['status_baru'], ['bimbingan_skripsi', 'tidak_lulus'], true))) {
                $examinerCount++;
            }
        }

        return [
            'count'          => $advisorCount + $examinerCount,
            'advisor_count'  => $advisorCount,
            'examiner_count' => $examinerCount,
        ];
    }

    /**
     * Dapatkan status keputusan pembimbing untuk sidang skripsi.
     */
    public function resolveDecisionInfo(string $tugasAkhirId, string $statusTa, ?array $preloadedLogs = null): array
    {
        if (in_array($statusTa, ['sidang_skripsi', 'revisi_skripsi', 'lulus'], true)) {
            return [
                'status_key'  => 'disetujui',
                'label'       => 'Disetujui Pembimbing',
                'badge_class' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
            ];
        }

        if ($statusTa !== 'bimbingan_skripsi') {
            return [
                'status_key'  => 'belum_diajukan',
                'label'       => 'Belum Mengajukan',
                'badge_class' => 'border-slate-200 bg-slate-50 text-slate-700',
            ];
        }

        if ($preloadedLogs !== null) {
            $logs = $preloadedLogs;
        } else {
            $stmt = $this->db->prepare("
                SELECT l.aktivitas, l.status_lama, l.status_baru
                FROM log_tugas_akhir l
                WHERE l.tugas_akhir_id = ?
                  AND l.tipe = 'skripsi'
                ORDER BY l.created_at DESC
            ");
            $stmt->execute([$tugasAkhirId]);
            $logs = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        foreach ($logs as $log) {
            $aktivitas = strtolower((string) ($log['aktivitas'] ?? ''));

            if ((string) ($log['status_lama'] ?? '') === 'sidang_skripsi' && in_array((string) ($log['status_baru'] ?? ''), ['bimbingan_skripsi', 'tidak_lulus'], true)) {
                break;
            }
            if (str_contains($aktivitas, 'tidak diterima') || str_contains($aktivitas, 'ditolak penguji')) {
                break;
            }

            if (str_contains($aktivitas, 'disetujui pembimbing')) {
                return [
                    'status_key'  => 'disetujui',
                    'label'       => 'Disetujui Pembimbing',
                    'badge_class' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
                ];
            }

            if (str_contains($aktivitas, 'ditolak pembimbing')) {
                return [
                    'status_key'  => 'ditolak',
                    'label'       => 'Ditolak Pembimbing',
                    'badge_class' => 'border-red-200 bg-red-50 text-red-800',
                ];
            }

            if (str_contains($aktivitas, 'pengajuan mau sidang skripsi') || str_contains($aktivitas, 'pengajuan sidang')) {
                return [
                    'status_key'  => 'menunggu',
                    'label'       => 'Menunggu Persetujuan',
                    'badge_class' => 'border-amber-200 bg-amber-50 text-amber-800',
                ];
            }
        }

        return [
            'status_key'  => 'belum_diajukan',
            'label'       => 'Belum Mengajukan',
            'badge_class' => 'border-slate-200 bg-slate-50 text-slate-700',
        ];
    }
}
