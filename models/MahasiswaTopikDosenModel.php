<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class MahasiswaTopikDosenModel
{
    private PDO $db;

    /**
     * Inisialisasi koneksi database untuk model topik dosen mahasiswa.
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
        if (!Uuid::isValid($userId)) return null;
        $stmt = $this->db->prepare('SELECT id FROM mahasiswa WHERE user_id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$userId]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (string) $id;
    }

    /**
     * Mengambil data tahun akademik yang sedang aktif.
     *
     * @return array|null Data tahun akademik aktif (id, tahun, semester) atau null jika tidak ada.
     */
    public function getCurrentAcademicYear(): ?array
    {
        $stmt = $this->db->query('SELECT id, tahun, semester FROM tahun_akademik WHERE is_active = TRUE AND deleted_at IS NULL ORDER BY tahun DESC LIMIT 1');
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    /**
     * Mengambil daftar topik dosen yang tersedia pada tahun akademik tertentu beserta jumlah kuota terpakai.
     *
     * @param string $academicYearId UUID tahun akademik.
     * @return array Daftar topik dosen.
     */
    public function getTopics(string $academicYearId): array
    {
        $stmt = $this->db->prepare('
            SELECT td.id, td.judul, td.dosen_id, td.kuota_min, td.kuota_max,
                   d.gelar_depan, d.gelar_belakang,
                   (
                       SELECT COUNT(DISTINCT u_kt.mahasiswa_id)
                       FROM (
                           SELECT kt.mahasiswa_id
                           FROM kuota_topik kt
                           JOIN mahasiswa m_kt ON m_kt.id = kt.mahasiswa_id AND m_kt.deleted_at IS NULL
                           WHERE kt.topik_dosen_id = td.id
                           UNION
                           SELECT ta.mahasiswa_id
                           FROM tugas_akhir ta
                           JOIN mahasiswa m_ta ON m_ta.id = ta.mahasiswa_id AND m_ta.deleted_at IS NULL
                           WHERE ta.topik_dosen_id = td.id
                             AND ta.deleted_at IS NULL
                           UNION
                           SELECT m_grp.id AS mahasiswa_id
                           FROM tugas_akhir ta
                           JOIN kelompok k ON k.tugas_akhir_id = ta.id AND k.deleted_at IS NULL
                           JOIN mahasiswa m_grp ON m_grp.kelompok_id = k.id AND m_grp.deleted_at IS NULL
                           WHERE ta.topik_dosen_id = td.id
                             AND ta.deleted_at IS NULL
                       ) AS u_kt
                   ) AS kuota_terpakai,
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

    /**
     * Mengambil detail lengkap satu topik dosen pada tahun akademik aktif.
     *
     * @param string $topicId UUID topik dosen.
     * @param string $academicYearId UUID tahun akademik.
     * @return array|null Detail topik dosen beserta informasi dosen dan kuota terisi, atau null jika tidak ditemukan.
     */
    public function getTopicDetail(string $topicId, string $academicYearId): ?array
    {
        if (!Uuid::isValid($topicId) || !Uuid::isValid($academicYearId)) return null;
        $stmt = $this->db->prepare('SELECT td.id, td.judul, td.uraian, td.kuota_min, td.kuota_max, d.nama_lengkap, d.gelar_depan, d.gelar_belakang, d.nip, d.nidn, p.nama_prodi, ta.tahun, ta.semester, (SELECT COUNT(DISTINCT u_kt.mahasiswa_id) FROM (SELECT kt.mahasiswa_id FROM kuota_topik kt JOIN mahasiswa m_kt ON m_kt.id = kt.mahasiswa_id AND m_kt.deleted_at IS NULL WHERE kt.topik_dosen_id = td.id UNION SELECT ta.mahasiswa_id FROM tugas_akhir ta JOIN mahasiswa m_ta ON m_ta.id = ta.mahasiswa_id AND m_ta.deleted_at IS NULL WHERE ta.topik_dosen_id = td.id AND ta.deleted_at IS NULL UNION SELECT m_grp.id AS mahasiswa_id FROM tugas_akhir ta JOIN kelompok k ON k.tugas_akhir_id = ta.id AND k.deleted_at IS NULL JOIN mahasiswa m_grp ON m_grp.kelompok_id = k.id AND m_grp.deleted_at IS NULL WHERE ta.topik_dosen_id = td.id AND ta.deleted_at IS NULL) AS u_kt) AS kuota_terisi FROM topik_dosen td JOIN dosen d ON d.id = td.dosen_id JOIN users u ON u.id = d.user_id AND u.deleted_at IS NULL LEFT JOIN prodi p ON p.id = d.prodi_id JOIN tahun_akademik ta ON ta.id = td.tahun_akademik_id WHERE td.id = ? AND td.tahun_akademik_id = ? AND td.deleted_at IS NULL AND d.deleted_at IS NULL AND ta.is_active = TRUE AND ta.deleted_at IS NULL LIMIT 1');
        $stmt->execute([$topicId, $academicYearId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    /**
     * Memeriksa apakah mahasiswa sudah pernah mengajukan judul tugas akhir aktif.
     *
     * @param string $mahasiswaId UUID mahasiswa.
     * @return bool True jika sudah memiliki pengajuan tugas akhir, false selainnya.
     */
    public function hasSubmitted(string $mahasiswaId): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM tugas_akhir WHERE mahasiswa_id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$mahasiswaId]);
        return (bool) $stmt->fetchColumn();
    }
}
