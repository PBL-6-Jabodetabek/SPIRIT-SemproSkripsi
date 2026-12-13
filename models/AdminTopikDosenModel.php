<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class AdminTopikDosenModel
{
    private PDO $db;

    /**
     * Inisialisasi koneksi database pada model topik dosen admin.
     */
    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Membangun klausa WHERE dan parameter untuk pencarian dan filter topik dosen.
     */
    private function buildWhere(?string $search, ?string $dosenId, ?string $tahunAkademikId): array
    {
        $sql = ' WHERE td.deleted_at IS NULL';
        $params = [];

        if ($search !== null && trim($search) !== '') {
            $keyword = '%' . trim($search) . '%';
            $sql .= ' AND (
                td.judul ILIKE ? OR
                td.uraian ILIKE ? OR
                d.nama_lengkap ILIKE ? OR
                d.nip ILIKE ? OR
                d.nidn ILIKE ?
            )';
            $params[] = $keyword;
            $params[] = $keyword;
            $params[] = $keyword;
            $params[] = $keyword;
            $params[] = $keyword;
        }

        if ($dosenId !== null && trim($dosenId) !== '' && Uuid::isValid($dosenId)) {
            $sql .= ' AND td.dosen_id = ?';
            $params[] = trim($dosenId);
        }

        if ($tahunAkademikId !== null && trim($tahunAkademikId) !== '' && Uuid::isValid($tahunAkademikId)) {
            $sql .= ' AND td.tahun_akademik_id = ?';
            $params[] = trim($tahunAkademikId);
        }

        return [$sql, $params];
    }

    /**
     * Mengambil semua data topik dosen aktif dengan filter pencarian.
     */
    public function getAll(?string $search = null, ?string $dosenId = null, ?string $tahunAkademikId = null): array
    {
        [$whereSql, $params] = $this->buildWhere($search, $dosenId, $tahunAkademikId);

        $sql = '
            SELECT 
                td.id,
                td.dosen_id,
                td.tahun_akademik_id,
                td.judul,
                td.uraian,
                td.kuota_min,
                td.kuota_max,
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
                ) AS kuota_terisi,
                td.created_at,
                td.updated_at,
                d.nama_lengkap,
                d.gelar_depan,
                d.gelar_belakang,
                d.nip,
                d.nidn,
                d.peminatan,
                p.nama_prodi,
                p.kode_prodi,
                ta.tahun AS tahun_akademik,
                ta.semester AS semester_akademik,
                ta.is_active AS ta_is_active
            FROM topik_dosen td
            JOIN dosen d ON td.dosen_id = d.id
            LEFT JOIN prodi p ON d.prodi_id = p.id
            JOIN tahun_akademik ta ON td.tahun_akademik_id = ta.id
        ' . $whereSql . ' ORDER BY td.created_at DESC, td.judul ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Menghitung total data topik dosen untuk pagination.
     */
    public function countAll(?string $search = null, ?string $dosenId = null, ?string $tahunAkademikId = null): int
    {
        [$whereSql, $params] = $this->buildWhere($search, $dosenId, $tahunAkademikId);

        $sql = '
            SELECT COUNT(*)
            FROM topik_dosen td
            JOIN dosen d ON td.dosen_id = d.id
            LEFT JOIN prodi p ON d.prodi_id = p.id
            JOIN tahun_akademik ta ON td.tahun_akademik_id = ta.id
        ' . $whereSql;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Mengambil data topik dosen berpaginasi.
     */
    public function getPaginated(
        ?string $search = null,
        int $page = 1,
        int $perPage = 10,
        ?string $dosenId = null,
        ?string $tahunAkademikId = null
    ): array {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        [$whereSql, $params] = $this->buildWhere($search, $dosenId, $tahunAkademikId);

        $sql = '
            SELECT 
                td.id,
                td.dosen_id,
                td.tahun_akademik_id,
                td.judul,
                td.uraian,
                td.kuota_min,
                td.kuota_max,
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
                ) AS kuota_terisi,
                td.created_at,
                td.updated_at,
                d.nama_lengkap,
                d.gelar_depan,
                d.gelar_belakang,
                d.nip,
                d.nidn,
                d.peminatan,
                p.nama_prodi,
                p.kode_prodi,
                ta.tahun AS tahun_akademik,
                ta.semester AS semester_akademik,
                ta.is_active AS ta_is_active
            FROM topik_dosen td
            JOIN dosen d ON td.dosen_id = d.id
            LEFT JOIN prodi p ON d.prodi_id = p.id
            JOIN tahun_akademik ta ON td.tahun_akademik_id = ta.id
        ' . $whereSql . ' ORDER BY td.created_at DESC, td.judul ASC LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil satu data topik dosen berdasarkan ID.
     */
    public function getById(string $id): ?array
    {
        if (!Uuid::isValid($id)) {
            return null;
        }

        $stmt = $this->db->prepare('
            SELECT 
                td.id,
                td.dosen_id,
                td.tahun_akademik_id,
                td.judul,
                td.uraian,
                td.kuota_min,
                td.kuota_max,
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
                ) AS kuota_terisi,
                td.created_at,
                td.updated_at,
                d.nama_lengkap,
                d.gelar_depan,
                d.gelar_belakang,
                d.nip,
                d.nidn,
                d.peminatan,
                p.nama_prodi,
                p.kode_prodi,
                ta.tahun AS tahun_akademik,
                ta.semester AS semester_akademik,
                ta.is_active AS ta_is_active
            FROM topik_dosen td
            JOIN dosen d ON td.dosen_id = d.id
            LEFT JOIN prodi p ON d.prodi_id = p.id
            JOIN tahun_akademik ta ON td.tahun_akademik_id = ta.id
            WHERE td.id = ? AND td.deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /**
     * Menyimpan data topik dosen baru.
     */
    public function create(array $data): string
    {
        $id = Uuid::uuid4()->toString();

        $stmt = $this->db->prepare('
            INSERT INTO topik_dosen (
                id,
                dosen_id,
                tahun_akademik_id,
                judul,
                uraian,
                kuota_min,
                kuota_max,
                created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
        ');

        $stmt->bindValue(1, $id);
        $stmt->bindValue(2, $data['dosen_id']);
        $stmt->bindValue(3, $data['tahun_akademik_id']);
        $stmt->bindValue(4, $data['judul']);
        $stmt->bindValue(5, $data['uraian']);
        $stmt->bindValue(6, (int) $data['kuota_min'], PDO::PARAM_INT);
        $stmt->bindValue(7, (int) $data['kuota_max'], PDO::PARAM_INT);

        $stmt->execute();

        return $id;
    }

    /**
     * Memperbarui data topik dosen.
     */
    public function update(string $id, array $data): bool
    {
        if (!Uuid::isValid($id)) {
            return false;
        }

        $old = $this->getById($id);

        $stmt = $this->db->prepare('
            UPDATE topik_dosen SET
                dosen_id = ?,
                tahun_akademik_id = ?,
                judul = ?,
                uraian = ?,
                kuota_min = ?,
                kuota_max = ?,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = ? AND deleted_at IS NULL
        ');

        $stmt->bindValue(1, $data['dosen_id']);
        $stmt->bindValue(2, $data['tahun_akademik_id']);
        $stmt->bindValue(3, $data['judul']);
        $stmt->bindValue(4, $data['uraian']);
        $stmt->bindValue(5, (int) $data['kuota_min'], PDO::PARAM_INT);
        $stmt->bindValue(6, (int) $data['kuota_max'], PDO::PARAM_INT);
        $stmt->bindValue(7, $id);

        $result = $stmt->execute();

        if ($result) {
        }

        return $result;
    }

    /**
     * Menghapus (soft delete) data topik dosen.
     */
    public function delete(string $id): bool
    {
        if (!Uuid::isValid($id)) {
            return false;
        }

        $old = $this->getById($id);

        $stmt = $this->db->prepare('
            UPDATE topik_dosen
            SET deleted_at = CURRENT_TIMESTAMP
            WHERE id = ? AND deleted_at IS NULL
        ');
        $result = $stmt->execute([$id]);

        if ($result) {
        }

        return $result;
    }

    /**
     * Mengambil daftar dosen aktif untuk dropdown pilihan.
     */
    public function getAllDosen(): array
    {
        $stmt = $this->db->query('
            SELECT 
                d.id,
                d.nip,
                d.nidn,
                d.nama_lengkap,
                d.gelar_depan,
                d.gelar_belakang,
                p.nama_prodi
            FROM dosen d
            JOIN users u ON d.user_id = u.id
            LEFT JOIN prodi p ON d.prodi_id = p.id
            WHERE d.deleted_at IS NULL 
              AND u.deleted_at IS NULL
            ORDER BY d.nama_lengkap ASC
        ');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil daftar tahun akademik untuk dropdown pilihan.
     */
    public function getAllTahunAkademik(): array
    {
        $stmt = $this->db->query('
            SELECT 
                id,
                tahun,
                semester,
                is_active
            FROM tahun_akademik
            WHERE deleted_at IS NULL
            ORDER BY tahun DESC, semester ASC
        ');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengecek keberadaan data dosen aktif berdasarkan ID.
     */
    public function isDosenExists(string $dosenId): bool
    {
        if (!Uuid::isValid($dosenId)) {
            return false;
        }

        $stmt = $this->db->prepare('
            SELECT 1 FROM dosen WHERE id = ? AND deleted_at IS NULL LIMIT 1
        ');
        $stmt->execute([$dosenId]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Mengecek keberadaan data tahun akademik aktif berdasarkan ID.
     */
    public function isTahunAkademikExists(string $tahunAkademikId): bool
    {
        if (!Uuid::isValid($tahunAkademikId)) {
            return false;
        }

        $stmt = $this->db->prepare('
            SELECT 1 FROM tahun_akademik WHERE id = ? AND deleted_at IS NULL LIMIT 1
        ');
        $stmt->execute([$tahunAkademikId]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Mengecek apakah topik dosen sedang digunakan dalam tabel tugas_akhir aktif atau kuota_topik.
     */
    public function isReferencedInTugasAkhir(string $id): bool
    {
        if (!Uuid::isValid($id)) {
            return false;
        }

        $stmt = $this->db->prepare('
            SELECT (
                EXISTS (SELECT 1 FROM tugas_akhir WHERE topik_dosen_id = ? AND deleted_at IS NULL)
                OR EXISTS (SELECT 1 FROM kuota_topik WHERE topik_dosen_id = ?)
            ) AS is_used
        ');
        $stmt->execute([$id, $id]);
        return (bool) $stmt->fetchColumn();
    }
}
