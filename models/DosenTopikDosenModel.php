<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class DosenTopikDosenModel
{
    private PDO $db;

    /**
     * Menginisialisasi koneksi database untuk model topik dosen.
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
        if (!Uuid::isValid($userId)) return null;
        $stmt = $this->db->prepare('SELECT id FROM dosen WHERE user_id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$userId]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (string) $id;
    }

    /**
     * Mengambil seluruh daftar topik milik dosen beserta informasi tahun akademik dan jumlah kuota terisi.
     *
     * @param string $dosenId ID dosen pemilik topik.
     * @return array Daftar topik dosen yang terurut berdasarkan tahun akademik terbaru, semester, dan judul.
     */
    public function getAllForDosen(string $dosenId): array
    {
        $stmt = $this->db->prepare('
            SELECT td.id, td.judul, td.uraian, td.kuota_min, td.kuota_max,
                   td.created_at, td.updated_at, ta.tahun, ta.semester,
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
                   ) AS kuota_terisi
            FROM topik_dosen td
            JOIN tahun_akademik ta ON ta.id = td.tahun_akademik_id
            WHERE td.dosen_id = ? AND td.deleted_at IS NULL
            ORDER BY ta.tahun DESC, ta.semester, td.judul
        ');
        $stmt->execute([$dosenId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil detail satu topik berdasarkan ID topik dan ID dosen, termasuk daftar mahasiswa yang mengambil topik tersebut.
     *
     * @param string $id ID topik dosen (UUID).
     * @param string $dosenId ID dosen pemilik topik.
     * @return array|null Data detail topik beserta daftar mahasiswa pada kunci `mahasiswa_topik`, atau null jika tidak ditemukan.
     */
    public function getByIdForDosen(string $id, string $dosenId): ?array
    {
        if (!Uuid::isValid($id)) return null;
        $stmt = $this->db->prepare('
            SELECT td.id, td.dosen_id, td.tahun_akademik_id, td.judul, td.uraian,
                   td.kuota_min, td.kuota_max, td.created_at, td.updated_at,
                   ta.tahun, ta.semester,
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
                   ) AS kuota_terisi
            FROM topik_dosen td
            JOIN tahun_akademik ta ON ta.id = td.tahun_akademik_id
            WHERE td.id = ? AND td.dosen_id = ? AND td.deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([$id, $dosenId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) return null;
        $students = $this->db->prepare('
            SELECT DISTINCT m.id, m.nama_lengkap, m.nim, p.nama_prodi
            FROM (
                SELECT kt.mahasiswa_id
                FROM kuota_topik kt
                WHERE kt.topik_dosen_id = ?
                UNION
                SELECT ta.mahasiswa_id
                FROM tugas_akhir ta
                WHERE ta.topik_dosen_id = ?
                  AND ta.deleted_at IS NULL
                UNION
                SELECT m_grp.id AS mahasiswa_id
                FROM tugas_akhir ta
                JOIN kelompok k ON k.tugas_akhir_id = ta.id AND k.deleted_at IS NULL
                JOIN mahasiswa m_grp ON m_grp.kelompok_id = k.id AND m_grp.deleted_at IS NULL
                WHERE ta.topik_dosen_id = ?
                  AND ta.deleted_at IS NULL
            ) AS u_kt
            JOIN mahasiswa m ON m.id = u_kt.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id
            ORDER BY m.nama_lengkap, m.nim
        ');
        $students->execute([$id, $id, $id]);
        $row['mahasiswa_topik'] = $students->fetchAll(PDO::FETCH_ASSOC);
        return $row;
    }

    /**
     * Mengambil seluruh daftar tahun akademik yang aktif (belum dihapus).
     *
     * @return array Daftar tahun akademik terurut berdasarkan tahun terbaru dan semester.
     */
    public function getAcademicYears(): array
    {
        return $this->db->query('SELECT id, tahun, semester, is_active FROM tahun_akademik WHERE deleted_at IS NULL ORDER BY tahun DESC, semester')->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Memeriksa apakah tahun akademik dengan ID tertentu tersedia dan belum dihapus.
     *
     * @param string $id ID tahun akademik (UUID).
     * @return bool True jika tahun akademik valid dan ditemukan, false jika tidak.
     */
    public function academicYearExists(string $id): bool
    {
        if (!Uuid::isValid($id)) return false;
        $stmt = $this->db->prepare('SELECT 1 FROM tahun_akademik WHERE id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Membuat data topik dosen baru dan menyimpannya ke database.
     *
     * @param string $dosenId ID dosen pemilik topik.
     * @param array $data Data topik (tahun_akademik_id, judul, uraian, kuota_min, kuota_max).
     * @return string UUID topik dosen yang baru dibuat.
     */
    public function create(string $dosenId, array $data): string
    {
        $id = Uuid::uuid4()->toString();
        $stmt = $this->db->prepare('INSERT INTO topik_dosen (id, dosen_id, tahun_akademik_id, judul, uraian, kuota_min, kuota_max, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)');
        $stmt->execute([$id, $dosenId, $data['tahun_akademik_id'], $data['judul'], $data['uraian'], $data['kuota_min'], $data['kuota_max']]);
        return $id;
    }

    /**
     * Memperbarui data topik dosen milik dosen tertentu.
     *
     * @param string $id ID topik dosen yang akan diperbarui.
     * @param string $dosenId ID dosen pemilik topik.
     * @param array $data Data pembaruan topik (tahun_akademik_id, judul, uraian, kuota_min, kuota_max).
     * @return bool True jika pembaruan berhasil, false jika topik tidak ditemukan atau gagal diperbarui.
     */
    public function updateForDosen(string $id, string $dosenId, array $data): bool
    {
        $old = $this->getByIdForDosen($id, $dosenId);
        if ($old === null) return false;
        $stmt = $this->db->prepare('UPDATE topik_dosen SET tahun_akademik_id = ?, judul = ?, uraian = ?, kuota_min = ?, kuota_max = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND dosen_id = ? AND deleted_at IS NULL');
        $ok = $stmt->execute([$data['tahun_akademik_id'], $data['judul'], $data['uraian'], $data['kuota_min'], $data['kuota_max'], $id, $dosenId]);
        return $ok;
    }

    /**
     * Menghapus secara lunak (soft delete) topik dosen milik dosen tertentu.
     *
     * @param string $id ID topik dosen yang akan dihapus.
     * @param string $dosenId ID dosen pemilik topik.
     * @return bool True jika penghapusan berhasil, false jika topik tidak ditemukan atau gagal dihapus.
     */
    public function deleteForDosen(string $id, string $dosenId): bool
    {
        $old = $this->getByIdForDosen($id, $dosenId);
        if ($old === null) return false;
        $stmt = $this->db->prepare('UPDATE topik_dosen SET deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND dosen_id = ? AND deleted_at IS NULL');
        $ok = $stmt->execute([$id, $dosenId]);
        return $ok;
    }

    /**
     * Memeriksa apakah topik dosen sudah digunakan pada tugas akhir atau kuota topik mahasiswa.
     *
     * @param string $id ID topik dosen.
     * @return bool True jika topik sudah digunakan, false jika belum.
     */
    public function isUsed(string $id): bool
    {
        $stmt = $this->db->prepare('SELECT EXISTS (SELECT 1 FROM tugas_akhir WHERE topik_dosen_id = ? AND deleted_at IS NULL) OR EXISTS (SELECT 1 FROM kuota_topik WHERE topik_dosen_id = ?)');
        $stmt->execute([$id, $id]);
        return (bool) $stmt->fetchColumn();
    }
}
