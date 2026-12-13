<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/LogTugasAkhirModel.php';

use Ramsey\Uuid\Uuid;

class MahasiswaPengajuanJudulModel
{
    public const MAX_GROUP_MEMBERS = 3;

    private PDO $db;

    /**
     * Inisialisasi koneksi database untuk model pengajuan judul mahasiswa.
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
     * @return array|null Data tahun akademik aktif (id, tahun, semester, kuota_bimbingan_dosen) atau null jika tidak ada.
     */
    public function getCurrentAcademicYear(): ?array
    {
        $stmt = $this->db->query('SELECT id, tahun, semester, kuota_bimbingan_dosen FROM tahun_akademik WHERE is_active = TRUE AND deleted_at IS NULL ORDER BY tahun DESC LIMIT 1');
        $year = $stmt->fetch(PDO::FETCH_ASSOC);
        return $year === false ? null : $year;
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
     * Mengambil daftar dosen aktif beserta jumlah bimbingan terpakai dan status keterpenuhan kuota.
     *
     * @param string|null $academicYearId UUID tahun akademik opsional untuk menghitung bimbingan terpakai.
     * @param int $kuotaBimbingan Batas kuota bimbingan dosen pada tahun akademik tersebut.
     * @return array Daftar dosen lengkap dengan nama bergelar dan informasi kuota.
     */
    public function getDosen(?string $academicYearId = null, int $kuotaBimbingan = 0): array
    {
        if ($academicYearId !== null && Uuid::isValid($academicYearId)) {
            $stmt = $this->db->prepare("
                SELECT d.id,
                       d.nama_lengkap,
                       d.gelar_depan,
                       d.gelar_belakang,
                       d.nip,
                       d.nidn,
                       (
                           SELECT COUNT(DISTINCT b_used.mahasiswa_id)
                           FROM (
                               SELECT ta.mahasiswa_id
                               FROM tugas_akhir ta
                               WHERE ta.dosen_pembimbing_id = d.id
                                 AND ta.tahun_akademik_id = ?
                                 AND ta.deleted_at IS NULL
                                 AND ta.status NOT IN ('lulus', 'tidak_lulus')
                               UNION
                               SELECT m_grp.id AS mahasiswa_id
                               FROM tugas_akhir ta
                               JOIN kelompok k ON k.tugas_akhir_id = ta.id AND k.deleted_at IS NULL
                               JOIN mahasiswa m_grp ON m_grp.kelompok_id = k.id AND m_grp.deleted_at IS NULL
                               WHERE ta.dosen_pembimbing_id = d.id
                                 AND ta.tahun_akademik_id = ?
                                 AND ta.deleted_at IS NULL
                                 AND ta.status NOT IN ('lulus', 'tidak_lulus')
                               UNION
                               SELECT p.mahasiswa_id
                               FROM pembimbing p
                               JOIN mahasiswa m_p ON m_p.id = p.mahasiswa_id AND m_p.deleted_at IS NULL
                               WHERE p.dosen_id = d.id
                                 AND p.deleted_at IS NULL
                                 AND NOT EXISTS (
                                     SELECT 1 FROM tugas_akhir ta_done
                                     WHERE ta_done.mahasiswa_id = p.mahasiswa_id
                                       AND ta_done.deleted_at IS NULL
                                       AND ta_done.status IN ('lulus', 'tidak_lulus')
                                 )
                                 AND (
                                     EXISTS (
                                         SELECT 1 FROM tugas_akhir ta_yr
                                         WHERE ta_yr.mahasiswa_id = p.mahasiswa_id
                                           AND ta_yr.tahun_akademik_id = ?
                                           AND ta_yr.deleted_at IS NULL
                                     )
                                     OR NOT EXISTS (
                                         SELECT 1 FROM tugas_akhir ta_any
                                         WHERE ta_any.mahasiswa_id = p.mahasiswa_id
                                           AND ta_any.deleted_at IS NULL
                                     )
                                 )
                           ) AS b_used
                       ) AS bimbingan_terpakai
                FROM dosen d
                JOIN users u ON u.id = d.user_id AND u.deleted_at IS NULL
                WHERE d.deleted_at IS NULL
                ORDER BY d.nama_lengkap
            ");
            $stmt->execute([$academicYearId, $academicYearId, $academicYearId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $rows = $this->db->query('
                SELECT d.id, d.nama_lengkap, d.gelar_depan, d.gelar_belakang, d.nip, d.nidn, 0 AS bimbingan_terpakai
                FROM dosen d
                JOIN users u ON u.id = d.user_id AND u.deleted_at IS NULL
                WHERE d.deleted_at IS NULL
                ORDER BY d.nama_lengkap
            ')->fetchAll(PDO::FETCH_ASSOC);
        }

        foreach ($rows as &$row) {
            $terpakai = (int) ($row['bimbingan_terpakai'] ?? 0);
            $row['bimbingan_terpakai'] = $terpakai;
            $row['kuota_bimbingan'] = $kuotaBimbingan;
            $row['is_full'] = $kuotaBimbingan > 0 && $terpakai >= $kuotaBimbingan;
            $row['nama_gelar'] = trim(
                (!empty($row['gelar_depan']) ? trim((string) $row['gelar_depan']) . ' ' : '')
                . trim((string) ($row['nama_lengkap'] ?? ''))
                . (!empty($row['gelar_belakang']) ? ', ' . trim((string) $row['gelar_belakang']) : '')
            );
        }
        unset($row);

        return $rows;
    }

    /**
     * Memeriksa apakah kuota bimbingan seorang dosen sudah penuh pada tahun akademik tertentu.
     *
     * @param string $dosenId UUID dosen.
     * @param string $academicYearId UUID tahun akademik.
     * @return bool True jika jumlah bimbingan aktif dosen sudah mencapai atau melebihi kuota, false selainnya.
     */
    public function isDosenQuotaFull(string $dosenId, string $academicYearId): bool
    {
        if (!Uuid::isValid($dosenId) || !Uuid::isValid($academicYearId)) {
            return false;
        }

        $quotaStmt = $this->db->prepare('SELECT kuota_bimbingan_dosen FROM tahun_akademik WHERE id = ? AND deleted_at IS NULL LIMIT 1');
        $quotaStmt->execute([$academicYearId]);
        $kuota = (int) ($quotaStmt->fetchColumn() ?: 0);
        if ($kuota <= 0) {
            return false;
        }

        $countStmt = $this->db->prepare("
            SELECT COUNT(DISTINCT b_used.mahasiswa_id)
            FROM (
                SELECT ta.mahasiswa_id
                FROM tugas_akhir ta
                WHERE ta.dosen_pembimbing_id = ?
                  AND ta.tahun_akademik_id = ?
                  AND ta.deleted_at IS NULL
                  AND ta.status NOT IN ('lulus', 'tidak_lulus')
                UNION
                SELECT m_grp.id AS mahasiswa_id
                FROM tugas_akhir ta
                JOIN kelompok k ON k.tugas_akhir_id = ta.id AND k.deleted_at IS NULL
                JOIN mahasiswa m_grp ON m_grp.kelompok_id = k.id AND m_grp.deleted_at IS NULL
                WHERE ta.dosen_pembimbing_id = ?
                  AND ta.tahun_akademik_id = ?
                  AND ta.deleted_at IS NULL
                  AND ta.status NOT IN ('lulus', 'tidak_lulus')
                UNION
                SELECT p.mahasiswa_id
                FROM pembimbing p
                JOIN mahasiswa m_p ON m_p.id = p.mahasiswa_id AND m_p.deleted_at IS NULL
                WHERE p.dosen_id = ?
                  AND p.deleted_at IS NULL
                  AND NOT EXISTS (
                      SELECT 1 FROM tugas_akhir ta_done
                      WHERE ta_done.mahasiswa_id = p.mahasiswa_id
                        AND ta_done.deleted_at IS NULL
                        AND ta_done.status IN ('lulus', 'tidak_lulus')
                  )
                  AND (
                      EXISTS (
                          SELECT 1 FROM tugas_akhir ta_yr
                          WHERE ta_yr.mahasiswa_id = p.mahasiswa_id
                            AND ta_yr.tahun_akademik_id = ?
                            AND ta_yr.deleted_at IS NULL
                      )
                      OR NOT EXISTS (
                          SELECT 1 FROM tugas_akhir ta_any
                          WHERE ta_any.mahasiswa_id = p.mahasiswa_id
                            AND ta_any.deleted_at IS NULL
                      )
                  )
            ) AS b_used
        ");
        $countStmt->execute([$dosenId, $academicYearId, $dosenId, $academicYearId, $dosenId, $academicYearId]);

        return (int) $countStmt->fetchColumn() >= $kuota;
    }

    /**
     * Mengambil daftar mahasiswa aktif yang tersedia untuk diajak bergabung dalam kelompok pengajuan judul.
     *
     * @param string $currentId UUID mahasiswa yang sedang login (dikecualikan dari hasil).
     * @return array Daftar opsi mahasiswa yang belum memiliki kelompok maupun tugas akhir.
     */
    public function getMahasiswaOptions(string $currentId): array
    {
        $stmt = $this->db->prepare("SELECT m.id, m.nim, m.nama_lengkap FROM mahasiswa m JOIN users u ON u.id = m.user_id AND u.deleted_at IS NULL AND u.is_active = TRUE WHERE m.id <> ? AND m.deleted_at IS NULL AND m.kelompok_id IS NULL AND NOT EXISTS (SELECT 1 FROM tugas_akhir ta WHERE ta.mahasiswa_id = m.id AND ta.deleted_at IS NULL) ORDER BY m.nama_lengkap");
        $stmt->execute([$currentId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil batas kuota minimum dan maksimum untuk suatu topik dosen pada tahun akademik tertentu.
     *
     * @param string $topicId UUID topik dosen.
     * @param string $academicYearId UUID tahun akademik.
     * @return array|null Array berisi kunci kuota_min dan kuota_max, atau null jika tidak ditemukan.
     */
    public function getTopicQuota(string $topicId, string $academicYearId): ?array
    {
        if (!Uuid::isValid($topicId) || !Uuid::isValid($academicYearId)) return null;
        $stmt = $this->db->prepare('SELECT kuota_min, kuota_max FROM topik_dosen WHERE id = ? AND tahun_akademik_id = ? AND deleted_at IS NULL');
        $stmt->execute([$topicId, $academicYearId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) return null;
        return [
            'kuota_min' => (int) $row['kuota_min'],
            'kuota_max' => (int) $row['kuota_max'],
        ];
    }

    /**
     * Mengambil daftar seluruh anggota kelompok dari mahasiswa tertentu beserta status pengisian judulnya.
     *
     * @param string $mahasiswaId UUID mahasiswa.
     * @return array Daftar anggota kelompok dengan flag boolean sudah_mengisi.
     */
    public function getGroupMembers(string $mahasiswaId): array
    {
        $stmt = $this->db->prepare('
            SELECT m.id,
                   m.nama_lengkap,
                   m.nim,
                   CASE WHEN EXISTS (
                       SELECT 1
                       FROM tugas_akhir ta
                       WHERE ta.mahasiswa_id = m.id
                         AND ta.deleted_at IS NULL
                   ) THEN 1 ELSE 0 END AS sudah_mengisi
            FROM mahasiswa m
            WHERE m.kelompok_id = (SELECT kelompok_id FROM mahasiswa WHERE id = ?)
              AND m.kelompok_id IS NOT NULL
              AND m.deleted_at IS NULL
            ORDER BY m.nama_lengkap
        ');
        $stmt->execute([$mahasiswaId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) {
            $row['sudah_mengisi'] = (int) ($row['sudah_mengisi'] ?? 0) === 1;
        }
        unset($row);
        return $rows;
    }

    /**
     * Mengambil konteks pengajuan judul kelompok (topik, judul, pembimbing diajukan, dan anggota) milik mahasiswa.
     *
     * @param string $mahasiswaId UUID mahasiswa.
     * @return array|null Data konteks kelompok atau null jika mahasiswa tidak tergabung dalam kelompok.
     */
    public function getGroupContext(string $mahasiswaId): ?array
    {
        $stmt = $this->db->prepare('SELECT k.id AS kelompok_id, ta.id AS tugas_akhir_id, ta.judul, ta.topik_dosen_id, ta.type, ta.tahun_akademik_id, td.judul AS topik_dosen_judul, th.tahun, th.semester FROM mahasiswa m JOIN kelompok k ON k.id = m.kelompok_id AND k.deleted_at IS NULL JOIN tugas_akhir ta ON ta.id = k.tugas_akhir_id AND ta.deleted_at IS NULL LEFT JOIN topik_dosen td ON td.id = ta.topik_dosen_id LEFT JOIN tahun_akademik th ON th.id = ta.tahun_akademik_id WHERE m.id = ? AND m.deleted_at IS NULL LIMIT 1');
        $stmt->execute([$mahasiswaId]);
        $context = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($context === false) return null;
        $advisorStmt = $this->db->prepare('SELECT pd.dosen_id, d.nama_lengkap, d.gelar_depan, d.gelar_belakang, d.nidn, d.nip FROM pembimbing_diajukan pd JOIN dosen d ON d.id = pd.dosen_id WHERE pd.tugas_akhir_id = ? AND pd.deleted_at IS NULL ORDER BY pd.urutan');
        $advisorStmt->execute([$context['tugas_akhir_id']]);
        $advisors = $advisorStmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($advisors as &$advisor) {
            $advisor['nama_lengkap'] = $this->formatDosenName(
                $advisor['nama_lengkap'] ?? null,
                $advisor['gelar_depan'] ?? null,
                $advisor['gelar_belakang'] ?? null
            );
        }
        unset($advisor);
        $context['advisors'] = $advisors;
        $context['members'] = $this->getGroupMembers($mahasiswaId);
        return $context;
    }

    /**
     * Mengambil ID dosen pemilik suatu topik pada tahun akademik tertentu.
     *
     * @param string $topicId UUID topik dosen.
     * @param string $academicYearId UUID tahun akademik.
     * @return string|null UUID dosen pemilik topik atau null jika tidak ditemukan.
     */
    public function getTopicOwner(string $topicId, string $academicYearId): ?string
    {
        if (!Uuid::isValid($topicId)) return null;
        $stmt = $this->db->prepare('SELECT dosen_id FROM topik_dosen WHERE id = ? AND tahun_akademik_id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$topicId, $academicYearId]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (string) $id;
    }

    /**
     * Memeriksa apakah dosen dengan ID tertentu ada dan akunnya masih aktif.
     *
     * @param string $id UUID dosen.
     * @return bool True jika dosen valid dan aktif, false selainnya.
     */
    public function dosenExists(string $id): bool
    {
        if (!Uuid::isValid($id)) return false;
        $stmt = $this->db->prepare('
            SELECT 1 FROM dosen d JOIN users u ON u.id = d.user_id AND u.deleted_at IS NULL
            WHERE d.id = ? AND d.deleted_at IS NULL LIMIT 1
        ');
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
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

    /**
     * Mengambil detail pengajuan judul tugas akhir milik mahasiswa beserta daftar pembimbing yang diajukan.
     *
     * @param string $mahasiswaId UUID mahasiswa.
     * @return array|null Data pengajuan tugas akhir atau null jika belum mengajukan.
     */
    public function getSubmissionForMahasiswa(string $mahasiswaId): ?array
    {
        $stmt = $this->db->prepare('
            SELECT ta.id, ta.judul, ta.sub_judul, ta.abstrak, ta.sumber_referensi::TEXT AS sumber_referensi_json,
                   ta.type, ta.status, ta.created_at, ta.deleted_at, ta.dosen_pembimbing_id,
                   td.judul AS topik_dosen_judul, th.tahun, th.semester,
                   dp.nama_lengkap AS pembimbing_terpilih_nama,
                   dp.gelar_depan AS pembimbing_gelar_depan,
                   dp.gelar_belakang AS pembimbing_gelar_belakang
            FROM tugas_akhir ta
            LEFT JOIN topik_dosen td ON td.id = ta.topik_dosen_id
            LEFT JOIN tahun_akademik th ON th.id = ta.tahun_akademik_id
            LEFT JOIN dosen dp ON dp.id = ta.dosen_pembimbing_id AND dp.deleted_at IS NULL
            WHERE ta.mahasiswa_id = ? AND ta.deleted_at IS NULL
            ORDER BY ta.created_at ASC
            LIMIT 1
        ');
        $stmt->execute([$mahasiswaId]);
        $submission = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($submission === false) return null;

        if (!empty($submission['pembimbing_terpilih_nama'])) {
            $submission['pembimbing_terpilih_nama'] = $this->formatDosenName(
                $submission['pembimbing_terpilih_nama'],
                $submission['pembimbing_gelar_depan'] ?? null,
                $submission['pembimbing_gelar_belakang'] ?? null
            );
        }

        $advisorStmt = $this->db->prepare('
            SELECT d.nama_lengkap, d.gelar_depan, d.gelar_belakang
            FROM pembimbing_diajukan pd
            JOIN dosen d ON d.id = pd.dosen_id
            WHERE pd.tugas_akhir_id = ? AND pd.deleted_at IS NULL
            ORDER BY pd.urutan ASC
        ');
        $advisorStmt->execute([$submission['id']]);
        $submission['pembimbing'] = array_map(
            fn (array $row): string => $this->formatDosenName(
                $row['nama_lengkap'] ?? null,
                $row['gelar_depan'] ?? null,
                $row['gelar_belakang'] ?? null
            ),
            $advisorStmt->fetchAll(PDO::FETCH_ASSOC)
        );
        return $submission;
    }

    /**
     * Menyimpan pengajuan judul tugas akhir baru (individu maupun kelompok) beserta pilihan pembimbing, reservasi kuota topik, dan notifikasi.
     *
     * @param array $data Data pengajuan judul (mahasiswa_id, user_id, judul, sub_judul, abstrak, sumber_referensi, type, tahun_akademik_id, pembimbing_ids, serta opsional topik_dosen_id, group_id, member_ids).
     * @return string|null UUID tugas akhir yang berhasil dibuat, atau null jika mahasiswa tidak memenuhi syarat atau sudah mengajukan.
     */
    public function create(array $data): ?string
    {
        $id = Uuid::uuid4()->toString();
        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) $this->db->beginTransaction();
        try {
            $members = array_values(array_unique(array_merge([$data['mahasiswa_id']], $data['member_ids'] ?? [])));
            if (empty($data['group_id']) && empty($data['topik_dosen_id']) && count($members) > self::MAX_GROUP_MEMBERS) {
                if (!$hasOuterTx && $this->db->inTransaction()) $this->db->rollBack();
                throw new DomainException('Jumlah anggota kelompok untuk topik sendiri maksimal ' . self::MAX_GROUP_MEMBERS . ' mahasiswa.');
            }
            $lockStudent = $this->db->prepare($data['group_id']
                ? 'SELECT m.id FROM mahasiswa m JOIN users u ON u.id = m.user_id AND u.deleted_at IS NULL AND u.is_active = TRUE WHERE m.id = ? AND m.kelompok_id = ? AND m.deleted_at IS NULL FOR UPDATE OF m'
                : 'SELECT m.id FROM mahasiswa m JOIN users u ON u.id = m.user_id AND u.deleted_at IS NULL AND u.is_active = TRUE WHERE m.id = ? AND m.kelompok_id IS NULL AND m.deleted_at IS NULL FOR UPDATE OF m');
            $lockStudent->execute($data['group_id'] ? [$data['mahasiswa_id'], $data['group_id']] : [$data['mahasiswa_id']]);
            if (!$lockStudent->fetchColumn() || $this->hasSubmitted($data['mahasiswa_id'])) {
                if (!$hasOuterTx && $this->db->inTransaction()) $this->db->rollBack();
                return null;
            }
            if (!$data['group_id']) foreach ($members as $memberId) {
                if ($memberId === $data['mahasiswa_id']) continue;
                $lockStudent->execute([$memberId]);
                if (!$lockStudent->fetchColumn() || $this->hasSubmitted($memberId)) {
                    if (!$hasOuterTx && $this->db->inTransaction()) $this->db->rollBack();
                    throw new DomainException('Anggota kelompok tidak tersedia, tidak aktif, atau sudah memiliki pengajuan.');
                }
            }
            $inheritedAdvisorStatuses = [];
            $assignedAdvisorId = null;
            $taskStatus = 'pengajuan_judul';
            if ($data['group_id']) {
                $anchor = $this->db->prepare('SELECT ta.id, ta.dosen_pembimbing_id, ta.status FROM kelompok k JOIN tugas_akhir ta ON ta.id = k.tugas_akhir_id WHERE k.id = ? AND k.deleted_at IS NULL FOR UPDATE OF ta');
                $anchor->execute([$data['group_id']]);
                $anchorTask = $anchor->fetch(PDO::FETCH_ASSOC);
                if ($anchorTask === false) {
                    if (!$hasOuterTx && $this->db->inTransaction()) $this->db->rollBack();
                    return null;
                }
                $assignedAdvisorId = $anchorTask['dosen_pembimbing_id'];
                if ($assignedAdvisorId !== null) {
                    $taskStatus = 'bimbingan_proposal';
                }
                $inheritedStmt = $this->db->prepare('SELECT dosen_id, status FROM pembimbing_diajukan WHERE tugas_akhir_id = ? AND deleted_at IS NULL');
                $inheritedStmt->execute([$anchorTask['id']]);
                foreach ($inheritedStmt->fetchAll(PDO::FETCH_ASSOC) as $choice) $inheritedAdvisorStatuses[$choice['dosen_id']] = $choice['status'];
            }
            $quotaMembers = $members;
            if ($data['group_id']) {
                $groupStudents = $this->db->prepare('SELECT m.id FROM mahasiswa m JOIN users u ON u.id = m.user_id AND u.deleted_at IS NULL AND u.is_active = TRUE WHERE m.kelompok_id = ? AND m.deleted_at IS NULL ORDER BY m.id');
                $groupStudents->execute([$data['group_id']]);
                $quotaMembers = $groupStudents->fetchAll(PDO::FETCH_COLUMN);
            }
            if (!empty($data['topik_dosen_id'])) {
                $this->reserveTopicQuota($data['topik_dosen_id'], $data['tahun_akademik_id'], $quotaMembers);
            }
            $stmt = $this->db->prepare('
                INSERT INTO tugas_akhir (
                    id, mahasiswa_id, topik_dosen_id, judul, type, dosen_pembimbing_id,
                    tahun_akademik_id, status, sub_judul, abstrak,
                    sumber_referensi, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CAST(? AS JSONB), CURRENT_TIMESTAMP)
            ');
            $advisorStmt = $this->db->prepare('
                INSERT INTO pembimbing_diajukan (id, dosen_id, mahasiswa_id, tugas_akhir_id, urutan, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
            ');
            $memberId = $data['mahasiswa_id'];
            $stmt->execute([$id, $memberId, $data['topik_dosen_id'] ?: null, $data['judul'], $data['type'], $assignedAdvisorId, $data['tahun_akademik_id'], $taskStatus, $data['sub_judul'], $data['abstrak'], $data['sumber_referensi']]);
            $recipients = [];
            foreach ($data['pembimbing_ids'] as $advisorIndex => $advisorId) {
                $advisorStatus = $inheritedAdvisorStatuses[$advisorId] ?? 'pending';
                $advisorStmt->execute([Uuid::uuid4()->toString(), $advisorId, $memberId, $id, $advisorIndex + 1, $advisorStatus]);
                $dosenInfo = LogTugasAkhirModel::getDosenById($this->db, (string) $advisorId);
                if ($dosenInfo !== null && !empty($dosenInfo['user_id'])) {
                    $recipients[] = [
                        'user_id' => (string) $dosenInfo['user_id'],
                        'role'    => 'dosen',
                        'url'     => '/dosen/pengajuan-judul',
                    ];
                }
            }
            if ($assignedAdvisorId !== null) {
                $insertAssignedAdvisor = $this->db->prepare('INSERT INTO pembimbing (id, dosen_id, mahasiswa_id, created_at) SELECT ?, ?, ?, CURRENT_TIMESTAMP WHERE NOT EXISTS (SELECT 1 FROM pembimbing WHERE dosen_id = ? AND mahasiswa_id = ? AND deleted_at IS NULL)');
                $insertAssignedAdvisor->execute([Uuid::uuid4()->toString(), $assignedAdvisorId, $memberId, $assignedAdvisorId, $memberId]);
            }
            $taCtx = LogTugasAkhirModel::getTugasAkhirContext($this->db, $id);
            $mhsNama = (string) ($taCtx['mahasiswa_nama'] ?? 'Mahasiswa');
            $judul = trim((string) ($data['judul'] ?? ''));
            $message = "{$mhsNama} mengajukan pengajuan judul \"{$judul}\"";
            LogTugasAkhirModel::notify(
                $this->db,
                $id,
                (string) $data['user_id'],
                'lainnya',
                $message,
                'belum_ada',
                $taskStatus,
                $recipients
            );
            if (!$data['group_id'] && count($members) > 1) {
                $groupId = Uuid::uuid4()->toString();
                $groupStmt = $this->db->prepare('INSERT INTO kelompok (id, tugas_akhir_id, created_at) VALUES (?, ?, CURRENT_TIMESTAMP)');
                $groupStmt->execute([$groupId, $id]);
                $attach = $this->db->prepare('UPDATE mahasiswa SET kelompok_id = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
                foreach ($members as $memberId) $attach->execute([$groupId, $memberId]);
            }
            if (!$hasOuterTx) $this->db->commit();
            return $id;
        } catch (Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    private function userIdForMahasiswa(string $mahasiswaId): string
    {
        $stmt = $this->db->prepare('SELECT user_id FROM mahasiswa WHERE id = ?');
        $stmt->execute([$mahasiswaId]);
        return (string) $stmt->fetchColumn();
    }

    private function reserveTopicQuota(string $topicId, string $academicYearId, array $studentIds): void
    {
        $topicStmt = $this->db->prepare('SELECT kuota_min, kuota_max FROM topik_dosen WHERE id = ? AND tahun_akademik_id = ? AND deleted_at IS NULL FOR UPDATE');
        $topicStmt->execute([$topicId, $academicYearId]);
        $topic = $topicStmt->fetch(PDO::FETCH_ASSOC);
        if ($topic === false) throw new DomainException('Topik dosen tidak tersedia pada tahun akademik ini.');

        $studentIds = array_values(array_unique(array_map('strval', $studentIds)));
        $count = count($studentIds);
        if ($count < (int) $topic['kuota_min']) {
            throw new DomainException('Jumlah anggota kelompok untuk topik ini minimal ' . (int) $topic['kuota_min'] . ' mahasiswa.');
        }
        if ($count > (int) $topic['kuota_max']) {
            throw new DomainException('Jumlah anggota kelompok melebihi kuota maksimum topik (' . (int) $topic['kuota_max'] . ' mahasiswa).');
        }
        if ($studentIds === []) return;

        $placeholders = implode(',', array_fill(0, count($studentIds), '?'));
        $activeCheckStmt = $this->db->prepare("SELECT m.id FROM mahasiswa m JOIN users u ON u.id = m.user_id AND u.deleted_at IS NULL AND u.is_active = TRUE WHERE m.id IN ({$placeholders}) AND m.deleted_at IS NULL");
        $activeCheckStmt->execute($studentIds);
        $activeCount = count($activeCheckStmt->fetchAll(PDO::FETCH_COLUMN));
        if ($activeCount !== $count) {
            throw new DomainException('Terdapat anggota kelompok yang tidak aktif atau tidak valid.');
        }

        $existingStmt = $this->db->prepare("SELECT mahasiswa_id, topik_dosen_id FROM kuota_topik WHERE mahasiswa_id IN ({$placeholders})");
        $existingStmt->execute($studentIds);
        $existingByStudent = [];
        foreach ($existingStmt->fetchAll(PDO::FETCH_ASSOC) as $row) $existingByStudent[(string) $row['mahasiswa_id']] = (string) $row['topik_dosen_id'];

        foreach ($studentIds as $studentId) {
            if (isset($existingByStudent[$studentId]) && $existingByStudent[$studentId] !== $topicId) {
                throw new DomainException('Anggota kelompok sudah tercatat pada kuota topik lain.');
            }
        }

        $usedStmt = $this->db->prepare('SELECT COUNT(DISTINCT mahasiswa_id) FROM kuota_topik WHERE topik_dosen_id = ?');
        $usedStmt->execute([$topicId]);
        $used = (int) $usedStmt->fetchColumn();
        $missing = count(array_filter($studentIds, static fn($studentId) => !isset($existingByStudent[$studentId])));
        if ($used + $missing > (int) $topic['kuota_max']) {
            throw new DomainException('Kuota topik dosen sudah penuh. Sisa kuota: ' . max(0, (int) $topic['kuota_max'] - $used) . ' mahasiswa.');
        }

        $insert = $this->db->prepare('INSERT INTO kuota_topik (id, mahasiswa_id, topik_dosen_id, created_at) VALUES (?, ?, ?, CURRENT_TIMESTAMP)');
        foreach ($studentIds as $studentId) {
            if (!isset($existingByStudent[$studentId])) $insert->execute([Uuid::uuid4()->toString(), $studentId, $topicId]);
        }
    }

    private function formatDosenName(?string $nama, ?string $gelarDepan = null, ?string $gelarBelakang = null): string
    {
        $depan = trim((string) ($gelarDepan ?? ''));
        $inti = trim((string) ($nama ?? ''));
        $belakang = trim((string) ($gelarBelakang ?? ''));
        if ($inti === '') {
            return '-';
        }
        return trim(($depan !== '' ? $depan . ' ' : '') . $inti . ($belakang !== '' ? ', ' . $belakang : ''));
    }
}
