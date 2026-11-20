<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/S3.php';
require_once __DIR__ . '/AuditTrailModel.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class AdminRevisiSemproModel
{
    private PDO $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Ambil seluruh daftar revisi proposal untuk tabel Admin.
     */
    public function getAll(array $filters = []): array
    {
        $sql = "
            SELECT r.id AS revisi_id,
                   r.tugas_akhir_id,
                   r.dosen_id,
                   r.status AS revisi_status,
                   r.catatan AS catatan_mahasiswa,
                   r.catatan_dosen,
                   r.deadline,
                   r.file_path,
                   r.created_at AS tanggal_pengajuan,
                   ta.judul AS judul_proposal,
                   ta.status AS status_ta,
                   m.id AS mahasiswa_id,
                   m.nama_lengkap AS nama_mahasiswa,
                   m.nim,
                   m.kelas,
                   p.nama_prodi,
                   d.nama_lengkap AS nama_dosen,
                   d.gelar_depan,
                   d.gelar_belakang,
                   tak.tahun AS tahun_akademik_tahun,
                   tak.semester AS tahun_akademik_semester
            FROM revisi_sempro r
            JOIN tugas_akhir ta ON ta.id = r.tugas_akhir_id AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            JOIN dosen d ON d.id = r.dosen_id AND d.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = ta.tahun_akademik_id AND tak.deleted_at IS NULL
            WHERE 1=1
        ";

        $params = [];

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $sql .= ' AND (m.nama_lengkap ILIKE ? OR m.nim ILIKE ? OR ta.judul ILIKE ? OR d.nama_lengkap ILIKE ?)';
            $keyword = '%' . $search . '%';
            $params[] = $keyword;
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

        $prodiFilter = trim((string) ($filters['prodi_id'] ?? ''));
        if ($prodiFilter !== '' && Uuid::isValid($prodiFilter)) {
            $sql .= ' AND m.prodi_id = ?';
            $params[] = $prodiFilter;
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
            } elseif ($hasNotes) {
                $statusLabel = 'Perlu Perbaikan';
                $statusBadge = 'border-red-200 bg-red-50 text-red-800';
            } else {
                $statusLabel = 'Menunggu Review';
                $statusBadge = 'border-amber-200 bg-amber-50 text-amber-800';
            }

            $row['status_label'] = $statusLabel;
            $row['status_badge'] = $statusBadge;
            $row['dosen_lengkap'] = trim(
                (!empty($row['gelar_depan']) ? $row['gelar_depan'] . ' ' : '')
                . (string) $row['nama_dosen']
                . (!empty($row['gelar_belakang']) ? ', ' . $row['gelar_belakang'] : '')
            );
            $row['file_url'] = $this->buildFileUrl($row['file_path'] ?? null);
            $row['tanggal_format'] = !empty($row['tanggal_pengajuan']) ? date('d M Y H:i', strtotime((string) $row['tanggal_pengajuan'])) : '-';
            $row['deadline_format'] = !empty($row['deadline']) ? date('d M Y H:i', strtotime((string) $row['deadline'])) : '-';

            $result[] = $row;
        }

        return $result;
    }

    /**
     * Ambil data revisi by ID untuk detail dan edit.
     */
    public function getById(string $id): ?array
    {
        if (!Uuid::isValid($id)) {
            return null;
        }

        $stmt = $this->db->prepare("
            SELECT r.*,
                   ta.judul AS judul_proposal,
                   ta.status AS status_ta,
                   m.id AS mahasiswa_id,
                   m.nama_lengkap AS nama_mahasiswa,
                   m.nim,
                   m.kelas,
                   p.nama_prodi,
                   d.id AS dosen_id,
                   d.nama_lengkap AS nama_dosen,
                   d.gelar_depan,
                   d.gelar_belakang,
                   tak.tahun AS tahun_akademik_tahun,
                   tak.semester AS tahun_akademik_semester
            FROM revisi_sempro r
            JOIN tugas_akhir ta ON ta.id = r.tugas_akhir_id AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            JOIN dosen d ON d.id = r.dosen_id AND d.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = ta.tahun_akademik_id AND tak.deleted_at IS NULL
            WHERE r.id = ?
            LIMIT 1
        ");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $row['is_accepted'] = (bool) $row['status'];
        $row['dosen_lengkap'] = trim(
            (!empty($row['gelar_depan']) ? $row['gelar_depan'] . ' ' : '')
            . (string) $row['nama_dosen']
            . (!empty($row['gelar_belakang']) ? ', ' . $row['gelar_belakang'] : '')
        );
        $row['file_url'] = $this->buildFileUrl($row['file_path'] ?? null);

        return $row;
    }

    /**
     * Ambil opsi tugas akhir yang berstatus revisi_proposal dan daftar dosen untuk form create.
     */
    public function getCreatableOptions(): array
    {
        // Tugas akhir yang sedang dalam tahap revisi_proposal atau bimbingan_skripsi
        $taStmt = $this->db->prepare("
            SELECT ta.id, ta.judul, ta.status, ta.dosen_pembimbing_id,
                   m.nama_lengkap AS nama_mahasiswa, m.nim,
                   d.nama_lengkap AS nama_dosen, d.gelar_depan, d.gelar_belakang
            FROM tugas_akhir ta
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN dosen d ON d.id = ta.dosen_pembimbing_id AND d.deleted_at IS NULL
            WHERE ta.deleted_at IS NULL
              AND ta.status IN ('revisi_proposal', 'bimbingan_skripsi')
            ORDER BY m.nama_lengkap ASC
        ");
        $taStmt->execute();
        $taList = $taStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // Daftar dosen
        $dosenStmt = $this->db->prepare('
            SELECT id, nama_lengkap, gelar_depan, gelar_belakang
            FROM dosen
            WHERE deleted_at IS NULL
            ORDER BY nama_lengkap ASC
        ');
        $dosenStmt->execute();
        $dosenList = $dosenStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return [
            'tugas_akhir' => $taList,
            'dosen'       => $dosenList,
        ];
    }

    /**
     * Tambah record revisi sempro baru oleh Admin.
     */
    public function create(array $data, string $adminUserId): string
    {
        $tugasAkhirId = trim((string) ($data['tugas_akhir_id'] ?? ''));
        $dosenId      = trim((string) ($data['dosen_id'] ?? ''));
        $catatan      = trim((string) ($data['catatan'] ?? ''));
        $catatanDosen = trim((string) ($data['catatan_dosen'] ?? ''));
        $status       = !empty($data['status']) && ($data['status'] === '1' || $data['status'] === true);
        $filePath     = trim((string) ($data['file_path'] ?? ''));
        $deadlineRaw  = trim((string) ($data['deadline'] ?? ''));

        if (!Uuid::isValid($tugasAkhirId) || !Uuid::isValid($dosenId)) {
            throw new InvalidArgumentException('Tugas akhir dan dosen pembimbing wajib dipilih.');
        }

        if ($filePath === '') {
            $filePath = 'mahasiswa/revisi-sempro/draft_' . time() . '.pdf';
        }

        $deadline = !empty($deadlineRaw) ? date('Y-m-d H:i:s', strtotime($deadlineRaw)) : date('Y-m-d H:i:s', strtotime('+14 days'));
        $newId = Uuid::uuid4()->toString();

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare("
                INSERT INTO revisi_sempro (
                    id, dosen_id, tugas_akhir_id, status, catatan, catatan_dosen, deadline, file_path, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
            ");
            $stmt->execute([
                $newId,
                $dosenId,
                $tugasAkhirId,
                $status ? 'true' : 'false',
                $catatan !== '' ? $catatan : null,
                $catatanDosen !== '' ? $catatanDosen : null,
                $deadline,
                $filePath,
            ]);

            if ($status) {
                $updTa = $this->db->prepare("UPDATE tugas_akhir SET status = 'bimbingan_skripsi', updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                $updTa->execute([$tugasAkhirId]);
            }

            AuditTrailModel::log('INSERT', 'revisi_sempro', [
                'id'             => $newId,
                'tugas_akhir_id' => $tugasAkhirId,
                'dosen_id'       => $dosenId,
                'status'         => $status,
            ], [], $adminUserId, $this->db);

            if (!$hasOuterTx) {
                $this->db->commit();
            }

            return $newId;
        } catch (Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Update data revisi sempro oleh Admin.
     */
    public function update(string $id, array $data, string $adminUserId): bool
    {
        if (!Uuid::isValid($id)) {
            throw new InvalidArgumentException('ID revisi tidak valid.');
        }

        $existing = $this->getById($id);
        if (!$existing) {
            throw new RuntimeException('Data revisi tidak ditemukan.');
        }

        $status       = !empty($data['status']) && ($data['status'] === '1' || $data['status'] === true);
        $catatan      = trim((string) ($data['catatan'] ?? ''));
        $catatanDosen = trim((string) ($data['catatan_dosen'] ?? ''));
        $deadlineRaw  = trim((string) ($data['deadline'] ?? ''));
        $deadline     = !empty($deadlineRaw) ? date('Y-m-d H:i:s', strtotime($deadlineRaw)) : (string) $existing['deadline'];
        $filePath     = !empty($data['file_path']) ? trim((string) $data['file_path']) : (string) $existing['file_path'];

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare('
                UPDATE revisi_sempro
                SET status = ?,
                    catatan = ?,
                    catatan_dosen = ?,
                    deadline = ?,
                    file_path = ?
                WHERE id = ?
            ');
            $stmt->execute([
                $status ? 'true' : 'false',
                $catatan !== '' ? $catatan : null,
                $catatanDosen !== '' ? $catatanDosen : null,
                $deadline,
                $filePath,
                $id,
            ]);

            $taId = (string) $existing['tugas_akhir_id'];
            if ($status && (string) $existing['status_ta'] === 'revisi_proposal') {
                $updTa = $this->db->prepare("UPDATE tugas_akhir SET status = 'bimbingan_skripsi', updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                $updTa->execute([$taId]);
            } elseif (!$status && (string) $existing['status_ta'] === 'bimbingan_skripsi' && (bool) $existing['status']) {
                $updTa = $this->db->prepare("UPDATE tugas_akhir SET status = 'revisi_proposal', updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                $updTa->execute([$taId]);
            }

            AuditTrailModel::log('UPDATE', 'revisi_sempro', [
                'id'            => $id,
                'status'        => $status,
                'catatan'       => $catatan,
                'catatan_dosen' => $catatanDosen,
                'deadline'      => $deadline,
            ], [
                'id'            => $id,
                'status'        => $existing['status'],
                'catatan'       => $existing['catatan'],
                'catatan_dosen' => $existing['catatan_dosen'],
                'deadline'      => $existing['deadline'],
            ], $adminUserId, $this->db);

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
     * Hapus record revisi sempro oleh Admin.
     */
    public function delete(string $id, string $adminUserId): bool
    {
        if (!Uuid::isValid($id)) {
            throw new InvalidArgumentException('ID revisi tidak valid.');
        }

        $existing = $this->getById($id);
        if (!$existing) {
            throw new RuntimeException('Data revisi tidak ditemukan.');
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare('DELETE FROM revisi_sempro WHERE id = ?');
            $stmt->execute([$id]);

            if (!empty($existing['file_path'])) {
                try {
                    S3::delete((string) $existing['file_path']);
                } catch (Throwable $cleanupErr) {
                    error_log('AdminRevisiSemproModel::delete S3 cleanup error: ' . $cleanupErr->getMessage());
                }
            }

            AuditTrailModel::log('DELETE', 'revisi_sempro', [
                'id' => $id,
            ], [
                'id'             => $id,
                'tugas_akhir_id' => $existing['tugas_akhir_id'],
                'dosen_id'       => $existing['dosen_id'],
                'status'         => $existing['status'],
            ], $adminUserId, $this->db);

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
            error_log('AdminRevisiSemproModel::buildFileUrl error: ' . $e->getMessage());
            return null;
        }
    }
}
