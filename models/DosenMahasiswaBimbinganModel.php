<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class DosenMahasiswaBimbinganModel
{
    private PDO $db;

    /**
     * Menginisialisasi koneksi database untuk model mahasiswa bimbingan dosen.
     */
    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Mengambil ID dosen berdasarkan ID akun pengguna yang valid dan aktif.
     *
     * @param string $userId UUID akun pengguna.
     * @return string|null UUID dosen jika ditemukan, atau null jika tidak valid atau tidak ada.
     */
    public function dosenIdForUser(string $userId): ?string
    {
        if (!Uuid::isValid($userId)) {
            return null;
        }

        $stmt = $this->db->prepare('SELECT id FROM dosen WHERE user_id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$userId]);
        $id = $stmt->fetchColumn();

        return $id ? (string) $id : null;
    }

    /**
     * Ambil daftar seluruh mahasiswa bimbingan aktif milik dosen.
     */
    public function getStudentsByDosen(string $dosenId, array $filters = []): array
    {
        if (!Uuid::isValid($dosenId)) {
            return [];
        }

        $sql = "
            SELECT ta.id AS tugas_akhir_id,
                   ta.judul,
                   ta.sub_judul,
                   ta.type AS topik_type,
                   ta.status AS status_ta,
                   m.kelompok_id,
                   ta.created_at,
                   m.id AS mahasiswa_id,
                   m.nama_lengkap,
                   m.nim,
                   u.email,
                   p.nama_prodi,
                   tak.tahun AS tahun_akademik,
                   tak.semester AS tahun_semester,
                   3 AS min_sempro_bimbingan,
                   (
                       SELECT COUNT(*)
                       FROM bimbingan b1
                       WHERE b1.tugas_akhir_id = ta.id
                         AND b1.tipe = 'sempro'
                         AND b1.status = 'diterima'
                         AND b1.deleted_at IS NULL
                   ) AS sempro_bimbingan_count,
                   (
                       SELECT COUNT(*)
                       FROM bimbingan b2
                       WHERE b2.tugas_akhir_id = ta.id
                         AND b2.tipe = 'skripsi'
                         AND b2.status = 'diterima'
                         AND b2.deleted_at IS NULL
                   ) AS skripsi_bimbingan_count
            FROM tugas_akhir ta
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN users u ON u.id = m.user_id AND u.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = ta.tahun_akademik_id AND tak.deleted_at IS NULL
            WHERE ta.deleted_at IS NULL
              AND ta.dosen_pembimbing_id = ?
        ";

        $params = [$dosenId];

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $sql .= ' AND (m.nama_lengkap ILIKE ? OR m.nim ILIKE ? OR ta.judul ILIKE ?)';
            $like = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '') {
            $sql .= ' AND ta.status::text = ?';
            $params[] = $status;
        }

        $sql .= ' ORDER BY ta.created_at DESC, m.nama_lengkap ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return $rows;
    }
}
