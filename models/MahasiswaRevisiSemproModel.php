<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/S3.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/LogTugasAkhirModel.php';

use Ramsey\Uuid\Uuid;

class MahasiswaRevisiSemproModel
{
    private PDO $db;

    /**
     * Inisialisasi koneksi database untuk model revisi seminar proposal mahasiswa.
     */
    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Mengambil ID mahasiswa aktif berdasarkan user_id akun yang login.
     *
     * @param string $userId UUID pengguna pada tabel users.
     * @return string|null UUID mahasiswa atau null jika tidak valid/tidak ditemukan.
     */
    public function mahasiswaIdForUser(string $userId): ?string
    {
        if (!Uuid::isValid($userId)) {
            return null;
        }

        $stmt = $this->db->prepare('SELECT id FROM mahasiswa WHERE user_id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? (string) $row['id'] : null;
    }

    /**
     * Ambil data tugas akhir aktif mahasiswa.
     */
    public function getTugasAkhir(string $mahasiswaId): ?array
    {
        if (!Uuid::isValid($mahasiswaId)) {
            return null;
        }

        $stmt = $this->db->prepare('
            SELECT ta.id AS tugas_akhir_id,
                   ta.status AS status_ta,
                   ta.judul,
                   ta.draft_proposal,
                   ta.dosen_pembimbing_id,
                   ta.tahun_akademik_id,
                   m.id AS mahasiswa_id,
                   m.nim,
                   m.nama_lengkap AS nama_mahasiswa,
                   p.nama_prodi,
                   d.id AS pembimbing_id,
                   d.nama_lengkap AS pembimbing_nama,
                   d.gelar_depan AS pembimbing_gelar_depan,
                   d.gelar_belakang AS pembimbing_gelar_belakang,
                   tak.tahun AS tahun_akademik_tahun,
                   tak.semester AS tahun_akademik_semester
            FROM tugas_akhir ta
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            LEFT JOIN dosen d ON d.id = ta.dosen_pembimbing_id AND d.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = ta.tahun_akademik_id AND tak.deleted_at IS NULL
            WHERE ta.mahasiswa_id = ?
              AND ta.deleted_at IS NULL
            ORDER BY ta.created_at DESC
            LIMIT 1
        ');
        $stmt->execute([$mahasiswaId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $row['pembimbing_lengkap'] = trim(
            (!empty($row['pembimbing_gelar_depan']) ? $row['pembimbing_gelar_depan'] . ' ' : '')
            . (string) ($row['pembimbing_nama'] ?? '-')
            . (!empty($row['pembimbing_gelar_belakang']) ? ', ' . $row['pembimbing_gelar_belakang'] : '')
        );

        return $row;
    }

    /**
     * Ambil catatan revisi dari dewan penguji seminar proposal.
     */
    public function getCatatanPenguji(string $tugasAkhirId): array
    {
        if (!Uuid::isValid($tugasAkhirId)) {
            return [];
        }

        $stmt = $this->db->prepare("
            SELECT j.result_snapshot AS keterangan,
                   COALESCE(j.session_closed, j.updated_at, j.created_at) AS created_at
            FROM jadwal j
            WHERE j.tugas_akhir_id = ?
              AND j.type = 'sempro'
              AND j.deleted_at IS NULL
              AND j.result_snapshot IS NOT NULL
              AND (j.session_closed IS NOT NULL OR jsonb_exists(j.result_snapshot, 'catatan_revisi'))
            ORDER BY COALESCE(j.session_closed, j.updated_at, j.created_at) DESC
            LIMIT 1
        ");
        $stmt->execute([$tugasAkhirId]);
        $log = $stmt->fetch(PDO::FETCH_ASSOC);

        $notes = [];
        if ($log && !empty($log['keterangan'])) {
            $decoded = json_decode((string) $log['keterangan'], true);
            if (is_array($decoded) && !empty($decoded['catatan_revisi'])) {
                // Ambil info ketua penguji
                $chairStmt = $this->db->prepare("
                    SELECT d.nama_lengkap, d.gelar_depan, d.gelar_belakang, pg.peran
                    FROM penguji pg
                    JOIN dosen d ON d.id = pg.dosen_id AND d.deleted_at IS NULL
                    WHERE pg.tugas_akhir_id = ?
                      AND pg.kategori = 'sempro'
                      AND pg.deleted_at IS NULL
                    ORDER BY CASE WHEN LOWER(pg.peran) LIKE '%ketua%' THEN 0 ELSE 1 END, pg.created_at ASC
                    LIMIT 1
                ");
                $chairStmt->execute([$tugasAkhirId]);
                $chair = $chairStmt->fetch(PDO::FETCH_ASSOC);

                $chairName = 'Ketua Penguji';
                if ($chair) {
                    $chairName = trim(
                        (!empty($chair['gelar_depan']) ? $chair['gelar_depan'] . ' ' : '')
                        . (string) $chair['nama_lengkap']
                        . (!empty($chair['gelar_belakang']) ? ', ' . $chair['gelar_belakang'] : '')
                    );
                }

                $notes[] = [
                    'penguji' => $chairName,
                    'peran'   => (string) ($chair['peran'] ?? 'Ketua Penguji'),
                    'tanggal' => date('d F Y', strtotime((string) $log['created_at'])),
                    'catatan' => (string) $decoded['catatan_revisi'],
                ];
            }
        }

        return $notes;
    }

    /**
     * Ambil data revisi proposal aktif/terbaru.
     */
    public function getRevisiSempro(string $tugasAkhirId): ?array
    {
        if (!Uuid::isValid($tugasAkhirId)) {
            return null;
        }

        $stmt = $this->db->prepare('
            SELECT r.*,
                   d.nama_lengkap AS pembimbing_nama,
                   d.gelar_depan AS pembimbing_gelar_depan,
                   d.gelar_belakang AS pembimbing_gelar_belakang
            FROM revisi_sempro r
            JOIN dosen d ON d.id = r.dosen_id AND d.deleted_at IS NULL
            WHERE r.tugas_akhir_id = ?
            ORDER BY r.created_at DESC
            LIMIT 1
        ');
        $stmt->execute([$tugasAkhirId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $row['file_url'] = $this->buildFileUrl($row['file_path'] ?? null);
        $row['is_accepted'] = (bool) $row['status'];

        if ($row['is_accepted']) {
            $row['status_label'] = 'Diterima';
            $row['status_badge'] = 'border-emerald-200 bg-emerald-50 text-emerald-800';
            $row['status_code']  = 'disetujui';
        } elseif (!empty($row['catatan_dosen'])) {
            $row['status_label'] = 'Perlu Perbaikan';
            $row['status_badge'] = 'border-red-200 bg-red-50 text-red-800';
            $row['status_code']  = 'ditolak';
        } else {
            $row['status_label'] = 'Menunggu Review';
            $row['status_badge'] = 'border-amber-200 bg-amber-50 text-amber-800';
            $row['status_code']  = 'menunggu_review';
        }

        $row['tanggal_submit'] = !empty($row['created_at']) ? date('d F Y H:i', strtotime((string) $row['created_at'])) : '-';

        return $row;
    }

    /**
     * Ajukan hasil revisi proposal oleh mahasiswa.
     * Jika sebelumnya pernah ditolak, replace draft lama di S3.
     */
    public function ajukanRevisi(
        string $tugasAkhirId,
        string $dosenId,
        string $filePath,
        string $catatan,
        string $userId
    ): ?string {
        if (!Uuid::isValid($tugasAkhirId) || !Uuid::isValid($dosenId)) {
            throw new InvalidArgumentException('ID tugas akhir atau dosen tidak valid.');
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $taStmt = $this->db->prepare('SELECT status FROM tugas_akhir WHERE id = ? AND deleted_at IS NULL FOR UPDATE');
            $taStmt->execute([$tugasAkhirId]);
            $taStatus = (string) ($taStmt->fetchColumn() ?: '');
            if ($taStatus !== 'revisi_proposal') {
                throw new RuntimeException('Revisi seminar proposal tidak dapat diajukan pada status tugas akhir saat ini.');
            }

            // Ambil data revisi existing jika ada
            $checkStmt = $this->db->prepare('
                SELECT id, file_path, status, catatan_dosen
                FROM revisi_sempro
                WHERE tugas_akhir_id = ?
                ORDER BY created_at DESC
                LIMIT 1
                FOR UPDATE
            ');
            $checkStmt->execute([$tugasAkhirId]);
            $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);

            $oldFilePath = null;
            $revisiId = null;

            if ($existing) {
                $isApproved = $existing['status'] === true || $existing['status'] === 't' || $existing['status'] === 1 || $existing['status'] === '1';
                if ($isApproved) {
                    throw new RuntimeException('Revisi seminar proposal sudah disetujui dan tidak dapat diajukan ulang.');
                }

                $revisiId = (string) $existing['id'];
                $oldFilePath = (string) $existing['file_path'];

                // Update data revisi yang sudah ada (reset catatan_dosen dan status = false)
                $updStmt = $this->db->prepare('
                    UPDATE revisi_sempro
                    SET file_path = ?,
                        catatan = ?,
                        catatan_dosen = NULL,
                        status = FALSE,
                        created_at = CURRENT_TIMESTAMP
                    WHERE id = ?
                      AND status = FALSE
                ');
                $updStmt->execute([$filePath, $catatan, $revisiId]);
            } else {
                $revisiId = Uuid::uuid4()->toString();
                $insStmt = $this->db->prepare("
                    INSERT INTO revisi_sempro (
                        id, dosen_id, tugas_akhir_id, status, catatan, catatan_dosen, file_path, created_at
                    ) VALUES (
                        ?, ?, ?, FALSE, ?, NULL, ?, CURRENT_TIMESTAMP
                    )
                ");
                $insStmt->execute([$revisiId, $dosenId, $tugasAkhirId, $catatan, $filePath]);
            }

            // #11 & #13: Catat log & notifikasi ke Dosen Pembimbing
            $taCtx = LogTugasAkhirModel::getTugasAkhirContext($this->db, $tugasAkhirId);
            $mhsNama = (string) ($taCtx['mahasiswa_nama'] ?? 'Mahasiswa');
            $dosenInfo = LogTugasAkhirModel::getDosenById($this->db, $dosenId);
            $dosenUserId = (string) ($dosenInfo['user_id'] ?? ($taCtx['pembimbing_user_id'] ?? ''));
            $recipients = $dosenUserId !== ''
                ? [['user_id' => $dosenUserId, 'role' => 'dosen', 'url' => '/dosen/sempro/revisi']]
                : [];
            $message = $existing
                ? "{$mhsNama} mengirim ulang revisi seminar proposal"
                : "{$mhsNama} mengirimkan revisi seminar proposal";
            LogTugasAkhirModel::notify(
                $this->db,
                $tugasAkhirId,
                $userId,
                'sempro',
                $message,
                'revisi_proposal',
                'revisi_proposal',
                $recipients,
                $catatan
            );

            if (!$hasOuterTx) {
                $this->db->commit();
            }

            return ($oldFilePath !== null && $oldFilePath !== $filePath) ? $oldFilePath : null;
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
            error_log('MahasiswaRevisiSemproModel::buildFileUrl error: ' . $e->getMessage());
            return null;
        }
    }
}
