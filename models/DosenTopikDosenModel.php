<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AuditTrailModel.php';

use Ramsey\Uuid\Uuid;

class DosenTopikDosenModel
{
    private PDO $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function dosenIdForUser(string $userId): ?string
    {
        if (!Uuid::isValid($userId)) return null;
        $stmt = $this->db->prepare('SELECT id FROM dosen WHERE user_id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$userId]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (string) $id;
    }

    public function getAllForDosen(string $dosenId): array
    {
        $stmt = $this->db->prepare('
            SELECT td.id, td.judul, td.uraian, td.kuota_min, td.kuota_max,
                   td.created_at, td.updated_at, ta.tahun, ta.semester,
                   (SELECT COUNT(DISTINCT kt.mahasiswa_id) FROM kuota_topik kt WHERE kt.topik_dosen_id = td.id) AS kuota_terisi
            FROM topik_dosen td
            JOIN tahun_akademik ta ON ta.id = td.tahun_akademik_id
            WHERE td.dosen_id = ? AND td.deleted_at IS NULL
            ORDER BY ta.tahun DESC, ta.semester, td.judul
        ');
        $stmt->execute([$dosenId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getByIdForDosen(string $id, string $dosenId): ?array
    {
        if (!Uuid::isValid($id)) return null;
        $stmt = $this->db->prepare('
            SELECT td.id, td.dosen_id, td.tahun_akademik_id, td.judul, td.uraian,
                   td.kuota_min, td.kuota_max, td.created_at, td.updated_at,
                   ta.tahun, ta.semester,
                   (SELECT COUNT(DISTINCT kt.mahasiswa_id) FROM kuota_topik kt WHERE kt.topik_dosen_id = td.id) AS kuota_terisi
            FROM topik_dosen td
            JOIN tahun_akademik ta ON ta.id = td.tahun_akademik_id
            WHERE td.id = ? AND td.dosen_id = ? AND td.deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([$id, $dosenId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) return null;
        $students = $this->db->prepare('
            SELECT DISTINCT m.id, m.nama_lengkap, m.nim, m.kelas, p.nama_prodi
            FROM kuota_topik kt
            JOIN mahasiswa m ON m.id = kt.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id
            WHERE kt.topik_dosen_id = ?
            ORDER BY m.nama_lengkap, m.nim
        ');
        $students->execute([$id]);
        $row['mahasiswa_topik'] = $students->fetchAll(PDO::FETCH_ASSOC);
        return $row;
    }

    public function getAcademicYears(): array
    {
        return $this->db->query('SELECT id, tahun, semester, is_active FROM tahun_akademik WHERE deleted_at IS NULL ORDER BY tahun DESC, semester')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function academicYearExists(string $id): bool
    {
        if (!Uuid::isValid($id)) return false;
        $stmt = $this->db->prepare('SELECT 1 FROM tahun_akademik WHERE id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }

    public function create(string $dosenId, array $data): string
    {
        $id = Uuid::uuid4()->toString();
        $stmt = $this->db->prepare('INSERT INTO topik_dosen (id, dosen_id, tahun_akademik_id, judul, uraian, kuota_min, kuota_max, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)');
        $stmt->execute([$id, $dosenId, $data['tahun_akademik_id'], $data['judul'], $data['uraian'], $data['kuota_min'], $data['kuota_max']]);
        AuditTrailModel::log('INSERT', 'topik_dosen', ['id' => $id, 'dosen_id' => $dosenId] + $data);
        return $id;
    }

    public function updateForDosen(string $id, string $dosenId, array $data): bool
    {
        $old = $this->getByIdForDosen($id, $dosenId);
        if ($old === null) return false;
        $stmt = $this->db->prepare('UPDATE topik_dosen SET tahun_akademik_id = ?, judul = ?, uraian = ?, kuota_min = ?, kuota_max = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND dosen_id = ? AND deleted_at IS NULL');
        $ok = $stmt->execute([$data['tahun_akademik_id'], $data['judul'], $data['uraian'], $data['kuota_min'], $data['kuota_max'], $id, $dosenId]);
        if ($ok) AuditTrailModel::log('UPDATE', 'topik_dosen', ['id' => $id, 'dosen_id' => $dosenId] + $data, $old);
        return $ok;
    }

    public function deleteForDosen(string $id, string $dosenId): bool
    {
        $old = $this->getByIdForDosen($id, $dosenId);
        if ($old === null) return false;
        $stmt = $this->db->prepare('UPDATE topik_dosen SET deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND dosen_id = ? AND deleted_at IS NULL');
        $ok = $stmt->execute([$id, $dosenId]);
        if ($ok) AuditTrailModel::log('DELETE', 'topik_dosen', ['deleted_at' => date('Y-m-d H:i:s')], $old);
        return $ok;
    }

    public function isUsed(string $id): bool
    {
        $stmt = $this->db->prepare('SELECT EXISTS (SELECT 1 FROM tugas_akhir WHERE topik_dosen_id = ? AND deleted_at IS NULL) OR EXISTS (SELECT 1 FROM kuota_topik WHERE topik_dosen_id = ?)');
        $stmt->execute([$id, $id]);
        return (bool) $stmt->fetchColumn();
    }
}
