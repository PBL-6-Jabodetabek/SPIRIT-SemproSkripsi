<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/S3.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/LogTugasAkhirModel.php';

use Ramsey\Uuid\Uuid;

class DosenRevisiSemproModel
{
    private PDO $db;

    /**
     * Menginisialisasi koneksi database untuk model revisi seminar proposal dosen.
     */
    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Mengambil ID dosen berdasarkan ID akun pengguna yang aktif.
     *
     * @param string $userId ID pengguna (UUID).
     * @return string|null ID dosen jika ditemukan dan valid, atau null jika tidak ditemukan.
     */
    public function dosenIdForUser(string $userId): ?string
    {
        if (!Uuid::isValid($userId)) {
            return null;
        }

        $stmt = $this->db->prepare('SELECT id FROM dosen WHERE user_id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? (string) $row['id'] : null;
    }

    /** Ambil daftar revisi proposal mahasiswa bimbingan (presigned URL dilewati secara default via `$withFileUrls = false`). */
    public function getDaftarRevisi(string $dosenId, array $filters = [], bool $withFileUrls = false): array
    {
        if (!Uuid::isValid($dosenId)) {
            return [];
        }

        $sql = "
            SELECT r.id AS revisi_id,
                   r.tugas_akhir_id,
                   r.dosen_id,
                   r.status AS revisi_status,
                   r.catatan AS catatan_mahasiswa,
                   r.catatan_dosen,
                   r.file_path,
                   r.created_at AS tanggal_pengajuan,
                   ta.judul AS judul_proposal,
                   ta.status AS status_ta,
                   m.id AS mahasiswa_id,
                   m.nama_lengkap AS nama_mahasiswa,
                   m.nim,
                   p.nama_prodi
            FROM revisi_sempro r
            JOIN tugas_akhir ta ON ta.id = r.tugas_akhir_id AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            WHERE r.dosen_id = ?
              AND ta.dosen_pembimbing_id = ?
        ";

        $params = [$dosenId, $dosenId];

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $sql .= ' AND (m.nama_lengkap ILIKE ? OR m.nim ILIKE ? OR ta.judul ILIKE ?)';
            $keyword = '%' . $search . '%';
            $params[] = $keyword;
            $params[] = $keyword;
            $params[] = $keyword;
        }

        $statusFilter = trim((string) ($filters['status'] ?? ''));
        if ($statusFilter === 'disetujui') {
            $sql .= ' AND r.status = TRUE';
        } elseif ($statusFilter === 'ditolak') {
            $sql .= ' AND r.status = FALSE AND r.catatan_dosen IS NOT NULL';
        } elseif ($statusFilter === 'menunggu') {
            $sql .= ' AND r.status = FALSE AND r.catatan_dosen IS NULL';
        }

        $sql .= ' ORDER BY r.created_at DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $result = [];
        foreach ($rows as $row) {
            $isAccepted = (bool) $row['revisi_status'];
            $hasNotes   = !empty($row['catatan_dosen']);

            if ($isAccepted) {
                $statusLabel = 'Diterima';
                $statusBadge = 'border-emerald-200 bg-emerald-50 text-emerald-800';
                $statusCode  = 'disetujui';
            } elseif ($hasNotes) {
                $statusLabel = 'Perlu Perbaikan';
                $statusBadge = 'border-red-200 bg-red-50 text-red-800';
                $statusCode  = 'ditolak';
            } else {
                $statusLabel = 'Menunggu Review';
                $statusBadge = 'border-amber-200 bg-amber-50 text-amber-800';
                $statusCode  = 'menunggu';
            }

            $row['status_label']   = $statusLabel;
            $row['status_badge']   = $statusBadge;
            $row['status_code']    = $statusCode;
            $row['file_url']       = $withFileUrls ? $this->buildFileUrl($row['file_path'] ?? null) : null;
            $row['tanggal_format'] = !empty($row['tanggal_pengajuan']) ? date('d F Y H:i', strtotime((string) $row['tanggal_pengajuan'])) : '-';

            $result[] = $row;
        }

        return $result;
    }

    /**
     * Ambil detail pengajuan revisi proposal untuk review dosen.
     */
    public function getDetail(string $revisiId, string $dosenId): ?array
    {
        if (!Uuid::isValid($revisiId) || !Uuid::isValid($dosenId)) {
            return null;
        }

        $stmt = $this->db->prepare("
            SELECT r.id AS revisi_id,
                   r.tugas_akhir_id,
                   r.dosen_id,
                   r.status AS revisi_status,
                   r.catatan AS catatan_mahasiswa,
                   r.catatan_dosen,
                   r.file_path,
                   r.created_at AS tanggal_pengajuan,
                   ta.judul AS judul_proposal,
                   ta.status AS status_ta,
                   m.id AS mahasiswa_id,
                   m.nama_lengkap AS nama_mahasiswa,
                   m.nim,
                   p.nama_prodi
            FROM revisi_sempro r
            JOIN tugas_akhir ta ON ta.id = r.tugas_akhir_id AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            WHERE r.id = ? AND r.dosen_id = ? AND ta.dosen_pembimbing_id = ?
            LIMIT 1
        ");
        $stmt->execute([$revisiId, $dosenId, $dosenId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $isAccepted = (bool) $row['revisi_status'];
        $hasNotes   = !empty($row['catatan_dosen']);

        if ($isAccepted) {
            $row['status_label'] = 'Diterima';
            $row['status_badge'] = 'border-emerald-200 bg-emerald-50 text-emerald-800';
            $row['status_code']  = 'disetujui';
        } elseif ($hasNotes) {
            $row['status_label'] = 'Perlu Perbaikan';
            $row['status_badge'] = 'border-red-200 bg-red-50 text-red-800';
            $row['status_code']  = 'ditolak';
        } else {
            $row['status_label'] = 'Menunggu Review';
            $row['status_badge'] = 'border-amber-200 bg-amber-50 text-amber-800';
            $row['status_code']  = 'menunggu';
        }

        $row['file_url']       = $this->buildFileUrl($row['file_path'] ?? null);
        $row['tanggal_format'] = !empty($row['tanggal_pengajuan']) ? date('d F Y H:i', strtotime((string) $row['tanggal_pengajuan'])) : '-';

        // Ambil catatan revisi penguji saat seminar proposal
        $logStmt = $this->db->prepare("
            SELECT j.result_snapshot AS keterangan, COALESCE(j.session_closed, j.updated_at, j.created_at) AS created_at
            FROM jadwal j
            WHERE j.tugas_akhir_id = ?
              AND j.type = 'sempro'
              AND j.deleted_at IS NULL
              AND j.result_snapshot IS NOT NULL
              AND (j.session_closed IS NOT NULL OR jsonb_exists(j.result_snapshot, 'catatan_revisi'))
            ORDER BY COALESCE(j.session_closed, j.updated_at, j.created_at) DESC
            LIMIT 1
        ");
        $logStmt->execute([(string) $row['tugas_akhir_id']]);
        $log = $logStmt->fetch(PDO::FETCH_ASSOC);

        $row['catatan_penguji'] = '-';
        if ($log && !empty($log['keterangan'])) {
            $decoded = json_decode((string) $log['keterangan'], true);
            if (is_array($decoded) && !empty($decoded['catatan_revisi'])) {
                $row['catatan_penguji'] = (string) $decoded['catatan_revisi'];
            }
        }

        return $row;
    }

    /**
     * Dosen pembimbing menerima hasil revisi proposal mahasiswa (mahasiswa lanjut skripsi).
     */
    public function terimaRevisi(string $revisiId, string $dosenId, string $userId, ?string $catatanDosen = null): bool
    {
        if (!Uuid::isValid($revisiId) || !Uuid::isValid($dosenId)) {
            throw new InvalidArgumentException('ID revisi atau dosen tidak valid.');
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            // Lock record revisi & tugas akhir dengan guard soft-delete dan pembimbing aktif
            $stmt = $this->db->prepare('
                SELECT r.id, r.tugas_akhir_id, r.status, ta.status AS status_ta
                FROM revisi_sempro r
                JOIN tugas_akhir ta ON ta.id = r.tugas_akhir_id AND ta.deleted_at IS NULL
                JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
                WHERE r.id = ?
                  AND r.dosen_id = ?
                  AND ta.dosen_pembimbing_id = ?
                FOR UPDATE OF r, ta
            ');
            $stmt->execute([$revisiId, $dosenId, $dosenId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                throw new RuntimeException('Data pengajuan revisi tidak ditemukan atau Anda bukan dosen pembimbing tugas akhir ini.');
            }

            if ($this->toBool($row['status'])) {
                throw new RuntimeException('Pengajuan revisi proposal ini sudah disetujui sebelumnya dan tidak dapat diproses ulang.');
            }

            $tugasAkhirId = (string) $row['tugas_akhir_id'];
            $oldTaStatus  = (string) $row['status_ta'];
            if ($oldTaStatus !== 'revisi_proposal') {
                throw new RuntimeException("Status tugas akhir tidak valid untuk aksi ini ({$oldTaStatus}). Persetujuan hanya dapat dilakukan pada tahap revisi_proposal.");
            }

            $note         = trim((string) ($catatanDosen ?? 'Revisi proposal disetujui oleh dosen pembimbing.'));

            // 1. Update status revisi_sempro menjadi TRUE (hanya jika masih pending)
            $updRev = $this->db->prepare('
                UPDATE revisi_sempro
                SET status = TRUE,
                    catatan_dosen = ?
                WHERE id = ?
                  AND status = FALSE
            ');
            $updRev->execute([$note, $revisiId]);
            if ($updRev->rowCount() !== 1) {
                throw new RuntimeException('Pengajuan revisi proposal tidak berada pada status menunggu review.');
            }

            // 2. Update status tugas_akhir menjadi bimbingan_skripsi
            $newTaStatus = 'bimbingan_skripsi';
            $updTa = $this->db->prepare("
                UPDATE tugas_akhir
                SET status = ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
                  AND deleted_at IS NULL
                  AND status = 'revisi_proposal'
            ");
            $updTa->execute([$newTaStatus, $tugasAkhirId]);
            if ($updTa->rowCount() !== 1) {
                throw new RuntimeException('Status tugas akhir berubah sebelum revisi dapat disetujui.');
            }

            // 3. #12 & #14: Log & notifikasi penerimaan + penyelesaian sempro ke Mahasiswa
            $dosenInfo = LogTugasAkhirModel::getDosenById($this->db, $dosenId);
            $taCtx = LogTugasAkhirModel::getTugasAkhirContext($this->db, $tugasAkhirId);
            $dosenNama = (string) ($dosenInfo['nama_lengkap'] ?? 'Dosen Pembimbing');
            $mhsNama = (string) ($taCtx['mahasiswa_nama'] ?? 'Mahasiswa');
            $recipients = !empty($taCtx['mahasiswa_user_id'])
                ? [['user_id' => (string) $taCtx['mahasiswa_user_id'], 'role' => 'mahasiswa', 'url' => '/mahasiswa/sempro/revisi']]
                : [];
            LogTugasAkhirModel::notify(
                $this->db,
                $tugasAkhirId,
                $userId,
                'sempro',
                "{$dosenNama} menerima revisi seminar proposal {$mhsNama}. Seminar proposal selesai",
                $oldTaStatus,
                $newTaStatus,
                $recipients,
                $note
            );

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
     * Dosen pembimbing menolak hasil revisi proposal mahasiswa (memberikan catatan perbaikan).
     */
    public function tolakRevisi(string $revisiId, string $dosenId, string $userId, string $catatanDosen): bool
    {
        if (!Uuid::isValid($revisiId) || !Uuid::isValid($dosenId)) {
            throw new InvalidArgumentException('ID revisi atau dosen tidak valid.');
        }

        $note = trim($catatanDosen);
        if ($note === '') {
            throw new InvalidArgumentException('Catatan perbaikan wajib diisi saat menolak revisi proposal.');
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare('
                SELECT r.id, r.tugas_akhir_id, r.status, ta.status AS status_ta
                FROM revisi_sempro r
                JOIN tugas_akhir ta ON ta.id = r.tugas_akhir_id AND ta.deleted_at IS NULL
                JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
                WHERE r.id = ?
                  AND r.dosen_id = ?
                  AND ta.dosen_pembimbing_id = ?
                FOR UPDATE OF r, ta
            ');
            $stmt->execute([$revisiId, $dosenId, $dosenId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                throw new RuntimeException('Data pengajuan revisi tidak ditemukan atau Anda bukan dosen pembimbing tugas akhir ini.');
            }

            if ($this->toBool($row['status'])) {
                throw new RuntimeException('Pengajuan revisi proposal yang sudah disetujui tidak dapat ditolak kembali.');
            }

            $tugasAkhirId = (string) $row['tugas_akhir_id'];
            $taStatus     = (string) $row['status_ta'];
            if ($taStatus !== 'revisi_proposal') {
                throw new RuntimeException("Status tugas akhir tidak valid untuk aksi ini ({$taStatus}). Penolakan hanya dapat dilakukan pada tahap revisi_proposal.");
            }

            // 1. Update revisi_sempro: status = FALSE, catatan_dosen = $note
            $updRev = $this->db->prepare('
                UPDATE revisi_sempro
                SET status = FALSE,
                    catatan_dosen = ?
                WHERE id = ?
                  AND status = FALSE
            ');
            $updRev->execute([$note, $revisiId]);
            if ($updRev->rowCount() !== 1) {
                throw new RuntimeException('Pengajuan revisi proposal tidak berada pada status menunggu review.');
            }

            // Status tugas akhir tetap revisi_proposal
            $updTa = $this->db->prepare("UPDATE tugas_akhir SET updated_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL AND status = 'revisi_proposal'");
            $updTa->execute([$tugasAkhirId]);

            // 2. #12: Log & notifikasi penolakan revisi sempro ke Mahasiswa
            $dosenInfo = LogTugasAkhirModel::getDosenById($this->db, $dosenId);
            $taCtx = LogTugasAkhirModel::getTugasAkhirContext($this->db, $tugasAkhirId);
            $dosenNama = (string) ($dosenInfo['nama_lengkap'] ?? 'Dosen Pembimbing');
            $mhsNama = (string) ($taCtx['mahasiswa_nama'] ?? 'Mahasiswa');
            $recipients = !empty($taCtx['mahasiswa_user_id'])
                ? [['user_id' => (string) $taCtx['mahasiswa_user_id'], 'role' => 'mahasiswa', 'url' => '/mahasiswa/sempro/revisi']]
                : [];
            LogTugasAkhirModel::notify(
                $this->db,
                $tugasAkhirId,
                $userId,
                'sempro',
                "{$dosenNama} menolak revisi seminar proposal {$mhsNama}",
                $taStatus,
                'revisi_proposal',
                $recipients,
                $note
            );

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

    private function toBool(mixed $val): bool
    {
        if (is_bool($val)) {
            return $val;
        }
        $str = strtolower(trim((string) $val));

        return in_array($str, ['1', 'true', 't', 'yes'], true);
    }

    private function buildFileUrl(?string $key): ?string
    {
        if ($key === null || trim($key) === '') {
            return null;
        }

        $clean = trim($key);
        if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            return $clean;
        }

        try {
            return S3::getPresignedUrl($clean);
        } catch (Throwable $e) {
            error_log('DosenRevisiSemproModel::buildFileUrl error: ' . $e->getMessage());
            return null;
        }
    }
}
