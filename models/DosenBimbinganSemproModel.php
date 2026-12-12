<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/LogTugasAkhirModel.php';

class DosenBimbinganSemproModel
{
    private PDO $db;

    /**
     * Menginisialisasi koneksi database untuk model bimbingan seminar proposal dosen.
     */
    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Mengambil ID dosen berdasarkan ID akun pengguna yang aktif.
     *
     * @param string $userId UUID akun pengguna.
     * @return string|null UUID dosen jika ditemukan, atau null jika tidak ada.
     */
    public function dosenIdForUser(string $userId): ?string
    {
        $stmt = $this->db->prepare('SELECT id FROM dosen WHERE user_id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$userId]);
        $id = $stmt->fetchColumn();
        return $id ? (string) $id : null;
    }

    /**
     * Mengambil daftar log bimbingan seminar proposal milik mahasiswa bimbingan dosen dengan filter opsional.
     *
     * @param string $dosenId UUID dosen pembimbing.
     * @param array $filters Filter pencarian opsional (nama/NIM, tanggal, tahapan).
     * @return array Daftar data bimbingan seminar proposal.
     */
    public function getList(string $dosenId, array $filters = []): array
    {
        $sql = "SELECT b.id, b.tahapan, b.status, b.tanggal_bimbingan, b.lokasi, b.tujuan, b.hasil, b.biaya,
                       m.nama_lengkap AS mahasiswa_nama, m.nim, ta.judul AS judul_penelitian
                FROM bimbingan b
                JOIN pembimbing p ON p.id = b.pembimbing_id AND p.deleted_at IS NULL
                JOIN tugas_akhir ta ON ta.id = b.tugas_akhir_id AND ta.deleted_at IS NULL
                JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
                WHERE p.dosen_id = ? AND b.tipe = 'sempro' AND b.deleted_at IS NULL
                  AND (ta.dosen_pembimbing_id IS NULL OR ta.dosen_pembimbing_id = p.dosen_id)";
        $params = [$dosenId];
        if (($filters['nama'] ?? '') !== '') {
            $sql .= ' AND (m.nama_lengkap LIKE ? OR m.nim LIKE ?)';
            $params[] = '%' . $filters['nama'] . '%';
            $params[] = '%' . $filters['nama'] . '%';
        }
        $rawTanggal = trim((string) ($filters['tanggal'] ?? ''));
        $tanggalObj = $rawTanggal !== '' ? \DateTimeImmutable::createFromFormat('!Y-m-d', $rawTanggal) : false;
        if ($tanggalObj instanceof \DateTimeImmutable && $tanggalObj->format('Y-m-d') === $rawTanggal) {
            $sql .= ' AND DATE(b.tanggal_bimbingan) = ?';
            $params[] = $rawTanggal;
        }
        $rawTahapan = trim((string) ($filters['tahapan'] ?? ''));
        $tahapanInt = $rawTahapan !== '' ? filter_var($rawTahapan, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
        if ($tahapanInt !== false) {
            $sql .= ' AND b.tahapan = ?';
            $params[] = (int) $tahapanInt;
        }
        $sql .= ' ORDER BY b.tanggal_bimbingan DESC, b.created_at DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Mengambil daftar tugas akhir mahasiswa bimbingan dosen yang berada pada tahap bimbingan atau revisi proposal.
     *
     * @param string $dosenId UUID dosen pembimbing.
     * @return array Daftar tugas akhir beserta informasi mahasiswa.
     */
    public function getTasksForDosen(string $dosenId): array
    {
        if (!\Ramsey\Uuid\Uuid::isValid($dosenId)) {
            return [];
        }
        $stmt = $this->db->prepare("SELECT ta.id, ta.mahasiswa_id, ta.dosen_pembimbing_id, ta.tahun_akademik_id,
                    ta.judul, m.nama_lengkap AS mahasiswa_nama, m.nim
            FROM tugas_akhir ta
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            WHERE ta.deleted_at IS NULL
              AND ta.status IN ('bimbingan_proposal', 'revisi_proposal')
              AND (
                  ta.dosen_pembimbing_id = ?
                  OR (
                      ta.dosen_pembimbing_id IS NULL
                      AND EXISTS (
                          SELECT 1 FROM pembimbing p
                          WHERE p.mahasiswa_id = ta.mahasiswa_id AND p.dosen_id = ? AND p.deleted_at IS NULL
                      )
                  )
              )
            ORDER BY m.nama_lengkap, ta.created_at DESC");
        $stmt->execute([$dosenId, $dosenId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Menghitung nomor tahapan bimbingan seminar proposal berikutnya untuk suatu tugas akhir milik dosen.
     *
     * @param string $taId UUID tugas akhir.
     * @param string $dosenId UUID dosen pembimbing.
     * @return int Nomor tahapan bimbingan berikutnya (minimal 1).
     */
    public function getNextTahapan(string $taId, string $dosenId = ''): int
    {
        if (!\Ramsey\Uuid\Uuid::isValid($taId) || !\Ramsey\Uuid\Uuid::isValid($dosenId)) {
            return 1;
        }
        $ownStmt = $this->db->prepare("SELECT 1
            FROM tugas_akhir ta
            WHERE ta.id = ? AND ta.deleted_at IS NULL
              AND (
                  ta.dosen_pembimbing_id = ?
                  OR (
                      ta.dosen_pembimbing_id IS NULL
                      AND EXISTS (
                          SELECT 1 FROM pembimbing p
                          WHERE p.mahasiswa_id = ta.mahasiswa_id AND p.dosen_id = ? AND p.deleted_at IS NULL
                      )
                  )
              )
            LIMIT 1");
        $ownStmt->execute([$taId, $dosenId, $dosenId]);
        if (!$ownStmt->fetchColumn()) {
            return 1;
        }
        $stmt = $this->db->prepare("SELECT COALESCE(MAX(tahapan), 0) + 1 FROM bimbingan WHERE tugas_akhir_id = ? AND tipe = 'sempro' AND deleted_at IS NULL");
        $stmt->execute([$taId]);
        return max(1, (int) $stmt->fetchColumn());
    }

    /**
     * Membuat entri log bimbingan seminar proposal baru dengan status diterima serta mengirim notifikasi ke mahasiswa.
     *
     * @param string $dosenId UUID dosen pembimbing.
     * @param array $data Data bimbingan (tugas_akhir_id, tanggal_bimbingan, lokasi, tujuan, hasil, biaya).
     * @return string UUID entri bimbingan yang baru dibuat.
     */
    public function create(string $dosenId, array $data): string
    {
        $taId = (string) ($data['tugas_akhir_id'] ?? '');
        if (!\Ramsey\Uuid\Uuid::isValid($taId) || !\Ramsey\Uuid\Uuid::isValid($dosenId)) {
            throw new \InvalidArgumentException('Tugas akhir tidak valid.');
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $taStmt = $this->db->prepare("SELECT ta.id, ta.mahasiswa_id, ta.tahun_akademik_id, ta.status
                FROM tugas_akhir ta
                JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
                WHERE ta.id = ? AND ta.deleted_at IS NULL
                  AND (
                      ta.dosen_pembimbing_id = ?
                      OR (
                          ta.dosen_pembimbing_id IS NULL
                          AND EXISTS (
                              SELECT 1 FROM pembimbing p
                              WHERE p.mahasiswa_id = ta.mahasiswa_id AND p.dosen_id = ? AND p.deleted_at IS NULL
                          )
                      )
                  )
                LIMIT 1
                FOR UPDATE OF ta");
            $taStmt->execute([$taId, $dosenId, $dosenId]);
            $task = $taStmt->fetch(PDO::FETCH_ASSOC);
            if (!$task) {
                throw new \InvalidArgumentException('Tugas akhir tidak ditemukan atau bukan bimbingan Anda.');
            }
            if (!in_array((string) ($task['status'] ?? ''), ['bimbingan_proposal', 'revisi_proposal'], true)) {
                throw new \InvalidArgumentException('Status tugas akhir tidak berada pada tahap bimbingan proposal.');
            }

            $pStmt = $this->db->prepare('SELECT id FROM pembimbing WHERE mahasiswa_id = ? AND dosen_id = ? AND deleted_at IS NULL ORDER BY created_at DESC LIMIT 1');
            $pStmt->execute([$task['mahasiswa_id'], $dosenId]);
            $pembimbingId = $pStmt->fetchColumn();
            if ($pembimbingId === false) {
                $pembimbingId = \Ramsey\Uuid\Uuid::uuid4()->toString();
                $insP = $this->db->prepare('INSERT INTO pembimbing (id, dosen_id, mahasiswa_id, created_at) VALUES (?, ?, ?, CURRENT_TIMESTAMP)');
                $insP->execute([$pembimbingId, $dosenId, $task['mahasiswa_id']]);
            }

            $tahapanStmt = $this->db->prepare("SELECT COALESCE(MAX(tahapan), 0) + 1 FROM bimbingan WHERE tugas_akhir_id = ? AND tipe = 'sempro' AND deleted_at IS NULL");
            $tahapanStmt->execute([$task['id']]);
            $nextTahapan = max(1, (int) $tahapanStmt->fetchColumn());

            $id = \Ramsey\Uuid\Uuid::uuid4()->toString();
            $stmt = $this->db->prepare("INSERT INTO bimbingan
                (id, pembimbing_id, tugas_akhir_id, tahun_akademik_id, tahapan, status, tipe, tanggal_bimbingan, lokasi, tujuan, hasil, biaya, created_at)
                VALUES (?, ?, ?, ?, ?, 'diterima'::enum_status_bimbingan, 'sempro'::enum_type_bimbingan, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)");
            $stmt->execute([
                $id,
                (string) $pembimbingId,
                $task['id'],
                $task['tahun_akademik_id'],
                $nextTahapan,
                $data['tanggal_bimbingan'],
                $data['lokasi'],
                $data['tujuan'],
                $data['hasil'],
                $data['biaya'],
            ]);

            $dosenInfo = LogTugasAkhirModel::getDosenById($this->db, $dosenId);
            $taCtx = LogTugasAkhirModel::getTugasAkhirContext($this->db, (string) $task['id']);
            if ($dosenInfo !== null && !empty($dosenInfo['user_id']) && $taCtx !== null) {
                $dosenNama = (string) ($dosenInfo['nama_lengkap'] ?? 'Dosen Pembimbing');
                $mhsNama = (string) ($taCtx['mahasiswa_nama'] ?? 'Mahasiswa');
                $taStatus = (string) ($taCtx['status'] ?? 'bimbingan_proposal');
                $recipients = !empty($taCtx['mahasiswa_user_id'])
                    ? [['user_id' => (string) $taCtx['mahasiswa_user_id'], 'role' => 'mahasiswa', 'url' => '/mahasiswa/sempro/bimbingan']]
                    : [];
                LogTugasAkhirModel::notify(
                    $this->db,
                    (string) $task['id'],
                    (string) $dosenInfo['user_id'],
                    'sempro',
                    "{$dosenNama} menerima log bimbingan proposal {$mhsNama}",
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
     * Mengambil detail satu entri bimbingan seminar proposal milik dosen pembimbing.
     *
     * @param string $id UUID entri bimbingan.
     * @param string $dosenId UUID dosen pembimbing.
     * @return array|null Data detail bimbingan jika ditemukan, atau null jika tidak ada.
     */
    public function getDetail(string $id, string $dosenId): ?array
    {
        if (!\Ramsey\Uuid\Uuid::isValid($id) || !\Ramsey\Uuid\Uuid::isValid($dosenId)) {
            return null;
        }
        $stmt = $this->db->prepare("SELECT b.*, m.nama_lengkap AS mahasiswa_nama, m.nim,
                    ta.judul AS judul_penelitian
            FROM bimbingan b JOIN pembimbing p ON p.id = b.pembimbing_id AND p.deleted_at IS NULL
            JOIN tugas_akhir ta ON ta.id = b.tugas_akhir_id AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            WHERE b.id = ? AND p.dosen_id = ? AND b.tipe = 'sempro' AND b.deleted_at IS NULL
              AND (ta.dosen_pembimbing_id IS NULL OR ta.dosen_pembimbing_id = p.dosen_id) LIMIT 1");
        $stmt->execute([$id, $dosenId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Menentukan keputusan status bimbingan seminar proposal yang berstatus pending serta memperbarui detailnya jika diberikan.
     *
     * @param string $id UUID entri bimbingan.
     * @param string $dosenId UUID dosen pembimbing.
     * @param string $status Status keputusan baru ('diterima' atau 'pending').
     * @param array|null $data Data bimbingan opsional untuk diperbarui bersamaan (tanggal_bimbingan, lokasi, tujuan, hasil, biaya).
     * @return bool True jika data berhasil diperbarui, false jika tidak.
     */
    public function decide(string $id, string $dosenId, string $status, ?array $data = null): bool
    {
        if (!\Ramsey\Uuid\Uuid::isValid($id) || !\Ramsey\Uuid\Uuid::isValid($dosenId)) {
            return false;
        }
        if (!in_array($status, ['diterima', 'pending'], true)) {
            return false;
        }
        $setClause = 'status = ?, updated_at = CURRENT_TIMESTAMP';
        $params = [$status];
        if ($data !== null) {
            $setClause = 'tanggal_bimbingan = ?, lokasi = ?, tujuan = ?, hasil = ?, biaya = ?, ' . $setClause;
            $params = [
                $data['tanggal_bimbingan'],
                $data['lokasi'],
                $data['tujuan'],
                $data['hasil'],
                $data['biaya'],
                $status,
            ];
        }
        $params[] = $id;
        $params[] = $dosenId;

        $stmt = $this->db->prepare("UPDATE bimbingan SET {$setClause}
            WHERE id = ? AND tipe = 'sempro' AND deleted_at IS NULL AND status = 'pending'
              AND EXISTS (
                  SELECT 1 FROM pembimbing p
                  JOIN tugas_akhir ta ON ta.id = bimbingan.tugas_akhir_id AND ta.deleted_at IS NULL
                  WHERE p.id = bimbingan.pembimbing_id AND p.dosen_id = ? AND p.deleted_at IS NULL
                    AND ta.status = 'bimbingan_proposal'
                    AND (ta.dosen_pembimbing_id IS NULL OR ta.dosen_pembimbing_id = p.dosen_id)
              )");
        $stmt->execute($params);
        $updated = $stmt->rowCount() > 0;
        if ($updated && $status === 'diterima') {
            $this->notifyBimbinganAccepted($id, $dosenId);
        }
        return $updated;
    }

    private function notifyBimbinganAccepted(string $bimbinganId, string $dosenId): void
    {
        $bStmt = $this->db->prepare('SELECT tugas_akhir_id, tahapan FROM bimbingan WHERE id = ? LIMIT 1');
        $bStmt->execute([$bimbinganId]);
        $bRow = $bStmt->fetch(PDO::FETCH_ASSOC);
        if (!$bRow) {
            return;
        }
        $dosenInfo = LogTugasAkhirModel::getDosenById($this->db, $dosenId);
        $taCtx = LogTugasAkhirModel::getTugasAkhirContext($this->db, (string) $bRow['tugas_akhir_id']);
        if ($dosenInfo === null || empty($dosenInfo['user_id']) || $taCtx === null) {
            return;
        }
        $dosenNama = (string) ($dosenInfo['nama_lengkap'] ?? 'Dosen Pembimbing');
        $mhsNama = (string) ($taCtx['mahasiswa_nama'] ?? 'Mahasiswa');
        $taStatus = (string) ($taCtx['status'] ?? 'bimbingan_proposal');
        $recipients = !empty($taCtx['mahasiswa_user_id'])
            ? [['user_id' => (string) $taCtx['mahasiswa_user_id'], 'role' => 'mahasiswa', 'url' => '/mahasiswa/sempro/bimbingan']]
            : [];
        LogTugasAkhirModel::notify(
            $this->db,
            (string) $bRow['tugas_akhir_id'],
            (string) $dosenInfo['user_id'],
            'sempro',
            "{$dosenNama} menerima log bimbingan proposal {$mhsNama}",
            $taStatus,
            $taStatus,
            $recipients
        );
    }

    /**
     * Memperbarui data entri bimbingan seminar proposal yang termasuk bimbingan dosen.
     *
     * @param string $id UUID entri bimbingan.
     * @param string $dosenId UUID dosen pembimbing.
     * @param array $data Data pembaruan bimbingan (tahapan, tanggal_bimbingan, lokasi, tujuan, hasil, biaya, status).
     * @return bool True jika data berhasil diperbarui, false jika tidak.
     */
    public function update(string $id, string $dosenId, array $data): bool
    {
        if (!\Ramsey\Uuid\Uuid::isValid($id) || !\Ramsey\Uuid\Uuid::isValid($dosenId)) {
            return false;
        }
        $status = (string) ($data['status'] ?? 'pending');
        if (!in_array($status, ['pending', 'diterima'], true)) {
            return false;
        }
        $statusLiteral = $status === 'diterima' ? 'diterima' : 'pending';
        $stmt = $this->db->prepare("UPDATE bimbingan
            SET tahapan = ?,
                tanggal_bimbingan = ?,
                lokasi = ?,
                tujuan = ?,
                hasil = ?,
                biaya = ?,
                status = '{$statusLiteral}'::enum_status_bimbingan,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = ? AND tipe = 'sempro' AND deleted_at IS NULL
              AND EXISTS (
                  SELECT 1 FROM pembimbing p
                  JOIN tugas_akhir ta ON ta.id = bimbingan.tugas_akhir_id AND ta.deleted_at IS NULL
                  WHERE p.id = bimbingan.pembimbing_id AND p.dosen_id = ? AND p.deleted_at IS NULL
                    AND ta.status = 'bimbingan_proposal'
                    AND (ta.dosen_pembimbing_id IS NULL OR ta.dosen_pembimbing_id = p.dosen_id)
              )");
        $stmt->execute([
            (int) $data['tahapan'],
            $data['tanggal_bimbingan'],
            $data['lokasi'],
            $data['tujuan'],
            $data['hasil'],
            $data['biaya'],
            $id,
            $dosenId,
        ]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Melakukan soft delete pada entri bimbingan seminar proposal milik dosen pembimbing.
     *
     * @param string $id UUID entri bimbingan.
     * @param string $dosenId UUID dosen pembimbing.
     * @return bool True jika data berhasil dihapus secara lunak, false jika tidak.
     */
    public function delete(string $id, string $dosenId): bool
    {
        if (!\Ramsey\Uuid\Uuid::isValid($id) || !\Ramsey\Uuid\Uuid::isValid($dosenId)) {
            return false;
        }
        $stmt = $this->db->prepare("UPDATE bimbingan
            SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
            WHERE id = ? AND tipe = 'sempro' AND deleted_at IS NULL
              AND EXISTS (
                  SELECT 1 FROM pembimbing p
                  JOIN tugas_akhir ta ON ta.id = bimbingan.tugas_akhir_id AND ta.deleted_at IS NULL
                  WHERE p.id = bimbingan.pembimbing_id AND p.dosen_id = ? AND p.deleted_at IS NULL
                    AND ta.status = 'bimbingan_proposal'
                    AND (ta.dosen_pembimbing_id IS NULL OR ta.dosen_pembimbing_id = p.dosen_id)
              )");
        $stmt->execute([$id, $dosenId]);
        return $stmt->rowCount() > 0;
    }
}
