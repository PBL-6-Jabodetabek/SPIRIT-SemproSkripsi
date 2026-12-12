<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/LogTugasAkhirModel.php';

use Ramsey\Uuid\Uuid;

class MahasiswaBimbinganSkripsiModel
{
    private PDO $db;

    /**
     * Inisialisasi koneksi database untuk model bimbingan skripsi mahasiswa.
     */
    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Dapatkan mahasiswa_id dari user_id akun yang sedang login
     */
    public function mahasiswaIdForUser(string $userId): ?string
    {
        $stmt = $this->db->prepare('SELECT id FROM mahasiswa WHERE user_id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? (string) $row['id'] : null;
    }

    /**
     * Ambil data tugas akhir aktif milik mahasiswa beserta tahun akademik & dosen pembimbing
     */
    public function getTugasAkhirByMahasiswa(string $mahasiswaId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT ta.*,
                   tak.tahun AS tahun_akademik_tahun,
                   tak.semester AS tahun_akademik_semester,
                   d.nama_lengkap AS dosen_nama,
                   d.gelar_depan,
                   d.gelar_belakang,
                   d.nidn AS dosen_nidn,
                   d.nip AS dosen_nip
            FROM tugas_akhir ta
            LEFT JOIN tahun_akademik tak ON tak.id = ta.tahun_akademik_id
            LEFT JOIN dosen d ON d.id = ta.dosen_pembimbing_id AND d.deleted_at IS NULL
            WHERE ta.mahasiswa_id = ?
              AND ta.deleted_at IS NULL
            ORDER BY ta.created_at DESC
            LIMIT 1
        ");
        $stmt->execute([$mahasiswaId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Dapatkan atau buat ID pembimbing untuk foreign key tabel bimbingan
     */
    public function getPembimbingId(string $mahasiswaId, ?string $dosenId = null): ?string
    {
        if (!empty($dosenId)) {
            // 1. Cek apakah sudah ada record di tabel pembimbing dengan dosen_id yang sesuai
            $stmt = $this->db->prepare("
                SELECT id FROM pembimbing
                WHERE mahasiswa_id = ? AND dosen_id = ? AND deleted_at IS NULL
                ORDER BY created_at DESC
                LIMIT 1
            ");
            $stmt->execute([$mahasiswaId, $dosenId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                return (string) $row['id'];
            }

            // 2. Jika belum ada di tabel pembimbing tapi dosen_pembimbing_id diketahui dari tugas_akhir
            $newId = Uuid::uuid4()->toString();
            $insert = $this->db->prepare("
                INSERT INTO pembimbing (id, dosen_id, mahasiswa_id, created_at)
                VALUES (?, ?, ?, CURRENT_TIMESTAMP)
            ");
            $insert->execute([$newId, $dosenId, $mahasiswaId]);
            return $newId;
        }

        // Jika dosenId tidak diberikan, cari pembimbing aktif apapun milik mahasiswa
        $stmt = $this->db->prepare("
            SELECT id FROM pembimbing
            WHERE mahasiswa_id = ? AND deleted_at IS NULL
            ORDER BY created_at DESC
            LIMIT 1
        ");
        $stmt->execute([$mahasiswaId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? (string) $row['id'] : null;
    }

    /**
     * Ambil daftar bimbingan milik tugas akhir mahasiswa berdasarkan tipe (sempro / skripsi)
     * Diurutkan dari tanggal_bimbingan terbaru (descending)
     */
    public function getBimbinganList(string $tugasAkhirId, string $tipe): array
    {
        $stmt = $this->db->prepare("
            SELECT b.*,
                   d.nama_lengkap AS dosen_nama,
                   d.gelar_depan,
                   d.gelar_belakang
            FROM bimbingan b
            LEFT JOIN pembimbing p ON p.id = b.pembimbing_id
            LEFT JOIN dosen d ON d.id = p.dosen_id AND d.deleted_at IS NULL
            WHERE b.tugas_akhir_id = ?
              AND b.tipe = ?
              AND b.deleted_at IS NULL
            ORDER BY b.tanggal_bimbingan DESC, b.created_at DESC
        ");
        $stmt->execute([$tugasAkhirId, $tipe]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Hitung tahapan bimbingan berikutnya (otomatis bertambah 1)
     */
    public function getNextTahapan(string $tugasAkhirId, string $tipe): int
    {
        $stmt = $this->db->prepare("
            SELECT COALESCE(MAX(tahapan), 0) + 1 AS next_tahapan
            FROM bimbingan
            WHERE tugas_akhir_id = ?
              AND tipe = ?
              AND deleted_at IS NULL
        ");
        $stmt->execute([$tugasAkhirId, $tipe]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int) ($row['next_tahapan'] ?? 1);
    }

    /**
     * Ambil detail bimbingan berdasarkan ID lengkap dengan tugas_akhir dan tahun_akademik
     */
    public function getBimbinganById(string $id, string $tipe, string $mahasiswaId): ?array
    {
        if (!Uuid::isValid($id) || !Uuid::isValid($mahasiswaId)) {
            return null;
        }

        try {
            $stmt = $this->db->prepare("
                SELECT b.*,
                       d.nama_lengkap AS dosen_nama,
                       d.gelar_depan,
                       d.gelar_belakang,
                       d.nidn AS dosen_nidn,
                       d.nip AS dosen_nip,
                       ta.judul AS tugas_akhir_judul,
                       ta.sub_judul AS tugas_akhir_sub_judul,
                       ta.abstrak AS tugas_akhir_abstrak,
                       ta.status AS tugas_akhir_status,
                       tak.tahun AS tahun_akademik_tahun,
                       tak.semester AS tahun_akademik_semester
                FROM bimbingan b
                JOIN tugas_akhir ta ON ta.id = b.tugas_akhir_id AND ta.deleted_at IS NULL
                LEFT JOIN tahun_akademik tak ON tak.id = b.tahun_akademik_id
                LEFT JOIN pembimbing p ON p.id = b.pembimbing_id
                LEFT JOIN dosen d ON d.id = p.dosen_id AND d.deleted_at IS NULL
                WHERE b.id = ?
                  AND b.tipe = ?
                  AND ta.mahasiswa_id = ?
                  AND b.deleted_at IS NULL
                LIMIT 1
            ");
            $stmt->execute([$id, $tipe, $mahasiswaId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (\Throwable $e) {
            error_log('MahasiswaBimbinganSkripsiModel::getBimbinganById error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Simpan catatan bimbingan skripsi baru dan reset persetujuan sidang bila perlu.
     */
    public function create(array $data): string
    {
        $taId = (string) ($data['tugas_akhir_id'] ?? '');
        $tipe = (string) ($data['tipe'] ?? 'skripsi');
        if (!Uuid::isValid($taId)) {
            throw new \InvalidArgumentException('Tugas akhir tidak valid.');
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $lockStmt = $this->db->prepare('SELECT id, status, skripsi_approval_status, skripsi_registered_at FROM tugas_akhir WHERE id = ? AND deleted_at IS NULL FOR UPDATE');
            $lockStmt->execute([$taId]);
            $lockedTa = $lockStmt->fetch(PDO::FETCH_ASSOC);
            if (!$lockedTa) {
                throw new \RuntimeException('Tugas akhir tidak ditemukan.');
            }

            $pendingStmt = $this->db->prepare("
                SELECT id FROM bimbingan
                WHERE tugas_akhir_id = ? AND tipe = ? AND status != 'diterima' AND deleted_at IS NULL
                LIMIT 1
            ");
            $pendingStmt->execute([$taId, $tipe]);
            if ($pendingStmt->fetch(PDO::FETCH_ASSOC)) {
                throw new \RuntimeException('Masih terdapat pengajuan bimbingan yang belum diterima.');
            }

            $tahapan = $this->getNextTahapan($taId, $tipe);
            $id = Uuid::uuid4()->toString();
            $stmt = $this->db->prepare("
                INSERT INTO bimbingan (
                    id,
                    pembimbing_id,
                    tugas_akhir_id,
                    tahun_akademik_id,
                    tahapan,
                    status,
                    tipe,
                    tanggal_bimbingan,
                    lokasi,
                    tujuan,
                    hasil,
                    biaya,
                    created_at
                ) VALUES (?, ?, ?, ?, ?, 'pending', ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
            ");
            $stmt->execute([
                $id,
                $data['pembimbing_id'],
                $taId,
                $data['tahun_akademik_id'],
                $tahapan,
                $tipe,
                $data['tanggal_bimbingan'],
                $data['lokasi'],
                $data['tujuan'],
                $data['hasil'],
                $data['biaya'],
            ]);

            // Jika mahasiswa menambah bimbingan skripsi saat sudah di-ACC pembimbing (siap daftar, belum daftar),
            // reset persetujuan skripsi agar mahasiswa wajib meminta persetujuan ulang dosen pembimbing sebelum mendaftar sidang.
            if (
                $tipe === 'skripsi'
                && (string) ($lockedTa['status'] ?? '') === 'bimbingan_skripsi'
                && (string) ($lockedTa['skripsi_approval_status'] ?? '') === 'disetujui'
                && empty($lockedTa['skripsi_registered_at'])
            ) {
                $resetStmt = $this->db->prepare("
                    UPDATE tugas_akhir
                    SET skripsi_approval_status = 'belum_diajukan',
                        skripsi_approval_note = NULL,
                        skripsi_registered_at = NULL,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = ?
                ");
                $resetStmt->execute([$taId]);
            }

            $taCtx = LogTugasAkhirModel::getTugasAkhirContext($this->db, $taId);
            if ($taCtx !== null && !empty($taCtx['mahasiswa_user_id'])) {
                $mhsNama = (string) ($taCtx['mahasiswa_nama'] ?? 'Mahasiswa');
                $taStatus = (string) ($taCtx['status'] ?? 'bimbingan_skripsi');
                $recipients = [];
                if (!empty($taCtx['pembimbing_user_id'])) {
                    $recipients[] = [
                        'user_id' => (string) $taCtx['pembimbing_user_id'],
                        'role'    => 'dosen',
                        'url'     => '/dosen/skripsi/bimbingan',
                    ];
                }
                LogTugasAkhirModel::notify(
                    $this->db,
                    $taId,
                    (string) $taCtx['mahasiswa_user_id'],
                    'skripsi',
                    "{$mhsNama} mengajukan log bimbingan skripsi tahap {$tahapan}",
                    $taStatus,
                    $taStatus,
                    $recipients
                );
            }

            if (!$hasOuterTx) {
                $this->db->commit();
            }

            return $id;
        } catch (\Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Update data bimbingan (hanya jika status masih 'pending').
     */
    public function update(string $id, array $data, string $currentStatus): bool
    {
        if (!Uuid::isValid($id)) {
            return false;
        }

        $fields = [
            'lokasi = ?',
            'tujuan = ?',
            'hasil = ?',
            'biaya = ?',
            'tanggal_bimbingan = ?',
            'status = ?',
            'updated_at = CURRENT_TIMESTAMP',
        ];
        $params = [
            $data['lokasi'],
            $data['tujuan'],
            $data['hasil'],
            $data['biaya'],
            $data['tanggal_bimbingan'],
            $currentStatus,
        ];

        $params[] = $id;

        $sql = "UPDATE bimbingan SET " . implode(', ', $fields) . " WHERE id = ? AND status <> 'diterima' AND deleted_at IS NULL";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params) && $stmt->rowCount() === 1;
    }

    /**
     * Soft delete bimbingan
     */
    public function delete(string $id): bool
    {
        if (!Uuid::isValid($id)) {
            return false;
        }

        $stmt = $this->db->prepare("UPDATE bimbingan SET deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND status = 'pending' AND deleted_at IS NULL");
        return $stmt->execute([$id]) && $stmt->rowCount() === 1;
    }

    /**
     * Cek apakah ada bimbingan yang belum diterima (status pending atau ditolak).
     * Mahasiswa tidak dapat menambah bimbingan baru sampai seluruh bimbingan sebelumnya berstatus 'diterima'.
     *
     * @param string $tugasAkhirId
     * @param string $tipe
     * @return array|null Mengembalikan data bimbingan yang belum diterima jika ada, atau null jika tidak ada.
     */
    public function getUnacceptedBimbingan(string $tugasAkhirId, string $tipe): ?array
    {
        $stmt = $this->db->prepare("
            SELECT id, tahapan, status, lokasi, tujuan, hasil, biaya, tanggal_bimbingan
            FROM bimbingan
            WHERE tugas_akhir_id = ?
              AND tipe = ?
              AND deleted_at IS NULL
              AND status != 'diterima'
            ORDER BY tahapan DESC, created_at DESC
            LIMIT 1
        ");
        $stmt->execute([$tugasAkhirId, $tipe]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Cek apakah status bimbingan dapat diubah / diedit (hanya jika belum 'diterima')
     */
    public static function canModify(string $status): bool
    {
        return $status !== 'diterima';
    }

    /**
     * Cek apakah bimbingan dapat dihapus (hanya jika masih 'pending', bimbingan 'ditolak' harus diedit)
     */
    public static function canDelete(string $status): bool
    {
        return $status === 'pending';
    }

    /**
     * Hitung target minimum bimbingan skripsi (10 + jumlah penolakan pembimbing/penguji/hasil sidang).
     */
    public function getMinimumBimbingan(string $tugasAkhirId, int $baseMinimum = 10): int
    {
        if (!Uuid::isValid($tugasAkhirId)) {
            return $baseMinimum;
        }

        $stmt = $this->db->prepare("
            SELECT COALESCE(skripsi_rejection_count, 0)
            FROM tugas_akhir
            WHERE id = ?
              AND deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([$tugasAkhirId]);
        $rejectCount = (int) ($stmt->fetchColumn() ?: 0);

        return $baseMinimum + max(0, $rejectCount);
    }
}



