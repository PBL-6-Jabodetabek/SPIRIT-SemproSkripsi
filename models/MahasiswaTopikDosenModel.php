<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class MahasiswaTopikDosenModel
{
    private PDO $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function mahasiswaIdForUser(string $userId): ?string
    {
        if (!Uuid::isValid($userId)) return null;
        $stmt = $this->db->prepare('SELECT id FROM mahasiswa WHERE user_id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$userId]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (string) $id;
    }

    public function getCurrentAcademicYear(): ?array
    {
        $stmt = $this->db->query('SELECT id, tahun, semester FROM tahun_akademik WHERE is_active = TRUE AND deleted_at IS NULL ORDER BY tahun DESC LIMIT 1');
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    public function getTopics(string $academicYearId): array
    {
        $stmt = $this->db->prepare('
            SELECT td.id, td.judul, td.dosen_id, td.kuota_min, td.kuota_max,
                   d.gelar_depan, d.gelar_belakang,
                   (SELECT COUNT(DISTINCT kt.mahasiswa_id) FROM kuota_topik kt WHERE kt.topik_dosen_id = td.id) AS kuota_terpakai,
                   d.nama_lengkap AS dosen_nama
            FROM topik_dosen td
            JOIN dosen d ON d.id = td.dosen_id AND d.deleted_at IS NULL
            JOIN users u ON u.id = d.user_id AND u.deleted_at IS NULL
            WHERE td.tahun_akademik_id = ? AND td.deleted_at IS NULL
            ORDER BY td.judul
        ');
        $stmt->execute([$academicYearId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTopicDetail(string $topicId, string $academicYearId): ?array
    {
        if (!Uuid::isValid($topicId) || !Uuid::isValid($academicYearId)) return null;
        $stmt = $this->db->prepare('SELECT td.id, td.judul, td.uraian, td.kuota_min, td.kuota_max, d.nama_lengkap, d.gelar_depan, d.gelar_belakang, d.nip, d.nidn, p.nama_prodi, ta.tahun, ta.semester, (SELECT COUNT(DISTINCT kt.mahasiswa_id) FROM kuota_topik kt WHERE kt.topik_dosen_id = td.id) AS kuota_terisi FROM topik_dosen td JOIN dosen d ON d.id = td.dosen_id JOIN users u ON u.id = d.user_id AND u.deleted_at IS NULL LEFT JOIN prodi p ON p.id = d.prodi_id JOIN tahun_akademik ta ON ta.id = td.tahun_akademik_id WHERE td.id = ? AND td.tahun_akademik_id = ? AND td.deleted_at IS NULL AND d.deleted_at IS NULL AND ta.is_active = TRUE AND ta.deleted_at IS NULL LIMIT 1');
        $stmt->execute([$topicId, $academicYearId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    public function hasSubmitted(string $mahasiswaId): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM tugas_akhir WHERE mahasiswa_id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$mahasiswaId]);
        return (bool) $stmt->fetchColumn();
    }
}
