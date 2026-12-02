<?php

require_once __DIR__ . '/../config/database.php';

class DosenBimbinganSemproModel
{
    private PDO $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function dosenIdForUser(string $userId): ?string
    {
        $stmt = $this->db->prepare('SELECT id FROM dosen WHERE user_id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$userId]);
        $id = $stmt->fetchColumn();
        return $id ? (string) $id : null;
    }

    public function getList(string $dosenId, array $filters = []): array
    {
        $sql = "SELECT b.id, b.tahapan, b.status, b.tanggal_bimbingan, b.lokasi, b.tujuan, b.hasil, b.biaya,
                       m.nama_lengkap AS mahasiswa_nama, m.nim, m.kelas, ta.judul AS judul_penelitian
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
        if (($filters['tanggal'] ?? '') !== '') {
            $sql .= ' AND DATE(b.tanggal_bimbingan) = ?';
            $params[] = $filters['tanggal'];
        }
        if (($filters['tahapan'] ?? '') !== '') {
            $sql .= ' AND b.tahapan = ?';
            $params[] = $filters['tahapan'];
        }
        $sql .= ' ORDER BY b.tanggal_bimbingan DESC, b.created_at DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getDetail(string $id, string $dosenId): ?array
    {
        $stmt = $this->db->prepare("SELECT b.*, m.nama_lengkap AS mahasiswa_nama, m.nim, m.kelas,
                    ta.judul AS judul_penelitian
            FROM bimbingan b JOIN pembimbing p ON p.id = b.pembimbing_id AND p.deleted_at IS NULL
            JOIN tugas_akhir ta ON ta.id = b.tugas_akhir_id AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            WHERE b.id = ? AND p.dosen_id = ? AND b.tipe = 'sempro' AND b.deleted_at IS NULL
              AND (ta.dosen_pembimbing_id IS NULL OR ta.dosen_pembimbing_id = p.dosen_id) LIMIT 1");
        $stmt->execute([$id, $dosenId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function decide(string $id, string $dosenId, string $status, ?array $data = null): bool
    {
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
                    AND (ta.dosen_pembimbing_id IS NULL OR ta.dosen_pembimbing_id = p.dosen_id)
              )");
        $stmt->execute($params);
        return $stmt->rowCount() > 0;
    }

    public function update(string $id, string $dosenId, array $data): bool
    {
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
}
