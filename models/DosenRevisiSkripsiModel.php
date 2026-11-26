<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AuditTrailModel.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class DosenRevisiSkripsiModel
{
    private PDO $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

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

    /**
     * Ambil daftar pengajuan revisi skripsi mahasiswa di mana dosen ini adalah Ketua Penguji.
     */
    public function getDaftarRevisi(string $dosenId, array $filters = []): array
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
                   r.deadline,
                   r.created_at AS tanggal_pengajuan,
                   ta.judul AS judul_skripsi,
                   ta.status AS status_ta,
                   m.id AS mahasiswa_id,
                   m.nama_lengkap AS nama_mahasiswa,
                   m.nim,
                   m.kelas,
                   p.nama_prodi
            FROM revisi_skripsi r
            JOIN tugas_akhir ta ON ta.id = r.tugas_akhir_id AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            WHERE EXISTS (
                SELECT 1
                FROM penguji pg
                JOIN tugas_akhir ta_pg ON ta_pg.id = pg.tugas_akhir_id AND ta_pg.deleted_at IS NULL
                JOIN mahasiswa m_pg ON m_pg.id = ta_pg.mahasiswa_id AND m_pg.deleted_at IS NULL
                WHERE pg.dosen_id = ?
                  AND pg.kategori = 'skripsi'
                  AND pg.deleted_at IS NULL
                  AND LOWER(pg.peran) LIKE '%ketua%'
                  AND (
                      pg.tugas_akhir_id = ta.id
                      OR (m.kelompok_id IS NOT NULL AND m_pg.kelompok_id = m.kelompok_id)
                  )
            )
        ";

        $params = [$dosenId];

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
        } elseif ($statusFilter === 'menunggu') {
            $sql .= ' AND r.status = FALSE';
        }

        $sql .= ' ORDER BY r.created_at DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $result = [];
        foreach ($rows as $row) {
            $isAccepted = (bool) $row['revisi_status'];

            if ($isAccepted) {
                $statusLabel = 'Diterima';
                $statusBadge = 'border-emerald-200 bg-emerald-50 text-emerald-800';
                $statusCode  = 'disetujui';
            } else {
                $statusLabel = 'Menunggu Review';
                $statusBadge = 'border-amber-200 bg-amber-50 text-amber-800';
                $statusCode  = 'menunggu';
            }

            $row['status_label']   = $statusLabel;
            $row['status_badge']   = $statusBadge;
            $row['status_code']    = $statusCode;
            $row['tanggal_format'] = !empty($row['tanggal_pengajuan']) ? date('d F Y H:i', strtotime((string) $row['tanggal_pengajuan'])) : '-';

            $result[] = $row;
        }

        return $result;
    }

    /**
     * Ambil detail pengajuan revisi skripsi untuk review Dosen Ketua Penguji.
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
                   r.deadline,
                   r.created_at AS tanggal_pengajuan,
                   ta.judul AS judul_skripsi,
                   ta.status AS status_ta,
                   m.id AS mahasiswa_id,
                   m.nama_lengkap AS nama_mahasiswa,
                   m.nim,
                   m.kelas,
                   p.nama_prodi
            FROM revisi_skripsi r
            JOIN tugas_akhir ta ON ta.id = r.tugas_akhir_id AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            WHERE r.id = ?
              AND EXISTS (
                  SELECT 1
                  FROM penguji pg
                  JOIN tugas_akhir ta_pg ON ta_pg.id = pg.tugas_akhir_id AND ta_pg.deleted_at IS NULL
                  JOIN mahasiswa m_pg ON m_pg.id = ta_pg.mahasiswa_id AND m_pg.deleted_at IS NULL
                  WHERE pg.dosen_id = ?
                    AND pg.kategori = 'skripsi'
                    AND pg.deleted_at IS NULL
                    AND LOWER(pg.peran) LIKE '%ketua%'
                    AND (
                        pg.tugas_akhir_id = ta.id
                        OR (m.kelompok_id IS NOT NULL AND m_pg.kelompok_id = m.kelompok_id)
                    )
              )
            LIMIT 1
        ");
        $stmt->execute([$revisiId, $dosenId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $isAccepted = (bool) $row['revisi_status'];

        if ($isAccepted) {
            $row['status_label'] = 'Diterima';
            $row['status_badge'] = 'border-emerald-200 bg-emerald-50 text-emerald-800';
            $row['status_code']  = 'disetujui';
        } else {
            $row['status_label'] = 'Menunggu Review';
            $row['status_badge'] = 'border-amber-200 bg-amber-50 text-amber-800';
            $row['status_code']  = 'menunggu';
        }

        $row['tanggal_format'] = !empty($row['tanggal_pengajuan']) ? date('d F Y H:i', strtotime((string) $row['tanggal_pengajuan'])) : '-';

        // Ambil catatan revisi penguji saat sidang skripsi
        $logStmt = $this->db->prepare("
            SELECT l.keterangan, l.created_at
            FROM log_tugas_akhir l
            WHERE l.tugas_akhir_id = ?
              AND l.tipe = 'skripsi'
              AND (
                  l.aktivitas ILIKE '%Hasil Sidang Skripsi%'
                  OR l.aktivitas ILIKE '%Sidang Skripsi%'
                  OR l.keterangan ILIKE '%catatan_revisi%'
              )
            ORDER BY l.created_at DESC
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
     * Dosen Ketua Penguji menerima hasil revisi skripsi mahasiswa (Mahasiswa resmi lulus).
     */
    public function terimaRevisi(string $revisiId, string $dosenId, string $userId): bool
    {
        if (!Uuid::isValid($revisiId) || !Uuid::isValid($dosenId)) {
            throw new InvalidArgumentException('ID revisi atau dosen tidak valid.');
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare("
                SELECT r.id, r.tugas_akhir_id, r.status, ta.status AS status_ta
                FROM revisi_skripsi r
                JOIN tugas_akhir ta ON ta.id = r.tugas_akhir_id AND ta.deleted_at IS NULL
                JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
                WHERE r.id = ?
                  AND EXISTS (
                      SELECT 1
                      FROM penguji pg
                      JOIN tugas_akhir ta_pg ON ta_pg.id = pg.tugas_akhir_id AND ta_pg.deleted_at IS NULL
                      JOIN mahasiswa m_pg ON m_pg.id = ta_pg.mahasiswa_id AND m_pg.deleted_at IS NULL
                      WHERE pg.dosen_id = ?
                        AND pg.kategori = 'skripsi'
                        AND pg.deleted_at IS NULL
                        AND LOWER(pg.peran) LIKE '%ketua%'
                        AND (
                            pg.tugas_akhir_id = ta.id
                            OR (m.kelompok_id IS NOT NULL AND m_pg.kelompok_id = m.kelompok_id)
                        )
                  )
                FOR UPDATE OF r, ta
            ");
            $stmt->execute([$revisiId, $dosenId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                throw new RuntimeException('Data pengajuan revisi tidak ditemukan atau Anda bukan Dosen Ketua Penguji tugas akhir ini.');
            }

            if ($this->toBool($row['status'])) {
                throw new RuntimeException('Pengajuan revisi skripsi ini sudah disetujui sebelumnya dan tidak dapat diproses ulang.');
            }

            $tugasAkhirId = (string) $row['tugas_akhir_id'];
            $oldTaStatus  = (string) $row['status_ta'];
            if ($oldTaStatus !== 'revisi_skripsi') {
                throw new RuntimeException("Status tugas akhir tidak valid untuk aksi ini ({$oldTaStatus}). Persetujuan hanya dapat dilakukan pada tahap revisi_skripsi.");
            }

            $note         = 'Revisi skripsi disetujui oleh Dosen Ketua Penguji.';

            // 1. Update status revisi_skripsi menjadi TRUE dan catat dosen Ketua Penguji
            $updRev = $this->db->prepare('
                UPDATE revisi_skripsi
                SET status = TRUE,
                    dosen_id = ?
                WHERE id = ?
                  AND status = FALSE
            ');
            $updRev->execute([$dosenId, $revisiId]);
            if ($updRev->rowCount() !== 1) {
                throw new RuntimeException('Pengajuan revisi skripsi tidak berada pada status menunggu review.');
            }

            // 2. Update status tugas_akhir menjadi lulus
            $newTaStatus = 'lulus';
            $updTa = $this->db->prepare("
                UPDATE tugas_akhir
                SET status = ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
                  AND deleted_at IS NULL
                  AND status = 'revisi_skripsi'
            ");
            $updTa->execute([$newTaStatus, $tugasAkhirId]);
            if ($updTa->rowCount() !== 1) {
                throw new RuntimeException('Status tugas akhir berubah sebelum revisi dapat disetujui.');
            }

            // 3. Log ke log_tugas_akhir
            $logStmt = $this->db->prepare("
                INSERT INTO log_tugas_akhir (
                    id, tugas_akhir_id, user_id, tipe, aktivitas, status_lama, status_baru, keterangan, created_at
                ) VALUES (?, ?, ?, 'skripsi', 'Persetujuan Revisi Skripsi', ?, ?, ?, CURRENT_TIMESTAMP)
            ");
            $logStmt->execute([
                Uuid::uuid4()->toString(),
                $tugasAkhirId,
                $userId,
                $oldTaStatus,
                $newTaStatus,
                $note,
            ]);

            AuditTrailModel::log('UPDATE', 'revisi_skripsi', [
                'id'        => $revisiId,
                'status'    => true,
                'ta_status' => $newTaStatus,
            ], [
                'id'        => $revisiId,
                'status'    => $row['status'],
                'ta_status' => $oldTaStatus,
            ], $userId, $this->db);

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
     * Dosen Ketua Penguji menolak hasil revisi skripsi mahasiswa.
     */
    public function tolakRevisi(string $revisiId, string $dosenId, string $userId): bool
    {
        if (!Uuid::isValid($revisiId) || !Uuid::isValid($dosenId)) {
            throw new InvalidArgumentException('ID revisi atau dosen tidak valid.');
        }

        $note = 'Revisi skripsi belum disetujui oleh Dosen Ketua Penguji.';

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare("
                SELECT r.id, r.tugas_akhir_id, r.status, ta.status AS status_ta
                FROM revisi_skripsi r
                JOIN tugas_akhir ta ON ta.id = r.tugas_akhir_id AND ta.deleted_at IS NULL
                JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
                WHERE r.id = ?
                  AND EXISTS (
                      SELECT 1
                      FROM penguji pg
                      JOIN tugas_akhir ta_pg ON ta_pg.id = pg.tugas_akhir_id AND ta_pg.deleted_at IS NULL
                      JOIN mahasiswa m_pg ON m_pg.id = ta_pg.mahasiswa_id AND m_pg.deleted_at IS NULL
                      WHERE pg.dosen_id = ?
                        AND pg.kategori = 'skripsi'
                        AND pg.deleted_at IS NULL
                        AND LOWER(pg.peran) LIKE '%ketua%'
                        AND (
                            pg.tugas_akhir_id = ta.id
                            OR (m.kelompok_id IS NOT NULL AND m_pg.kelompok_id = m.kelompok_id)
                        )
                  )
                FOR UPDATE OF r, ta
            ");
            $stmt->execute([$revisiId, $dosenId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                throw new RuntimeException('Data pengajuan revisi tidak ditemukan atau Anda bukan Dosen Ketua Penguji tugas akhir ini.');
            }

            if ($this->toBool($row['status'])) {
                throw new RuntimeException('Pengajuan revisi skripsi yang sudah disetujui tidak dapat ditolak kembali.');
            }

            $tugasAkhirId = (string) $row['tugas_akhir_id'];
            $taStatus     = (string) $row['status_ta'];
            if ($taStatus !== 'revisi_skripsi') {
                throw new RuntimeException("Status tugas akhir tidak valid untuk aksi ini ({$taStatus}). Penolakan hanya dapat dilakukan pada tahap revisi_skripsi.");
            }

            // 1. Update revisi_skripsi: status = FALSE dan catat dosen Ketua Penguji
            $updRev = $this->db->prepare('
                UPDATE revisi_skripsi
                SET status = FALSE,
                    dosen_id = ?
                WHERE id = ?
                  AND status = FALSE
            ');
            $updRev->execute([$dosenId, $revisiId]);
            if ($updRev->rowCount() !== 1) {
                throw new RuntimeException('Pengajuan revisi skripsi tidak berada pada status menunggu review.');
            }

            // Status tugas akhir tetap revisi_skripsi
            $updTa = $this->db->prepare("UPDATE tugas_akhir SET updated_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL AND status = 'revisi_skripsi'");
            $updTa->execute([$tugasAkhirId]);

            // 2. Log ke log_tugas_akhir
            $logStmt = $this->db->prepare("
                INSERT INTO log_tugas_akhir (
                    id, tugas_akhir_id, user_id, tipe, aktivitas, status_lama, status_baru, keterangan, created_at
                ) VALUES (?, ?, ?, 'skripsi', 'Penolakan Revisi Skripsi', ?, 'revisi_skripsi', ?, CURRENT_TIMESTAMP)
            ");
            $logStmt->execute([
                Uuid::uuid4()->toString(),
                $tugasAkhirId,
                $userId,
                $taStatus,
                $note,
            ]);

            AuditTrailModel::log('UPDATE', 'revisi_skripsi', [
                'id'     => $revisiId,
                'status' => false,
            ], [
                'id'     => $revisiId,
                'status' => $row['status'],
            ], $userId, $this->db);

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
}
