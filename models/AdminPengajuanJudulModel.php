<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/LogTugasAkhirModel.php';

use Ramsey\Uuid\Uuid;

class AdminPengajuanJudulModel
{
    private const STATUS_RANK = [
        'pengajuan_judul'    => 0,
        'bimbingan_proposal' => 1,
        'pengajuan_seminar'  => 1,
        'seminar_ditolak'    => 1,
        'seminar_proposal'   => 2,
        'revisi_proposal'    => 3,
        'bimbingan_skripsi'  => 4,
        'sidang_skripsi'     => 5,
        'revisi_skripsi'     => 6,
        'lulus'              => 7,
        'tidak_lulus'        => 8,
    ];

    private PDO $db;

    /**
     * Menginisialisasi koneksi database PDO untuk model pengajuan judul admin.
     */
    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Menghitung total entri pengajuan judul unik (dikelompokkan berdasarkan kelompok atau tugas akhir) sesuai kata kunci pencarian.
     *
     * @param string|null $search Kata kunci pencarian opsional untuk judul, nama mahasiswa, NIM, atau judul topik dosen.
     * @return int Jumlah total pengajuan judul.
     */
    public function countAll(?string $search = null): int
    {
        [$where, $params] = $this->buildWhere($search);
        $stmt = $this->db->prepare('
            SELECT COUNT(DISTINCT COALESCE(m.kelompok_id::TEXT, ta.id::TEXT))
            FROM tugas_akhir ta
            LEFT JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN topik_dosen td ON td.id = ta.topik_dosen_id AND td.deleted_at IS NULL
            WHERE ta.deleted_at IS NULL ' . $where
        );
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Mengambil daftar pengajuan judul secara berhalaman beserta informasi anggota kelompok masing-masing.
     *
     * @param string|null $search Kata kunci pencarian opsional.
     * @param int $page Nomor halaman yang diminta (minimal 1).
     * @param int $perPage Jumlah data per halaman (antara 1 hingga 100).
     * @return array Daftar baris pengajuan judul beserta array `anggota_kelompok`.
     */
    public function getPaginated(?string $search = null, int $page = 1, int $perPage = 10): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;
        [$where, $params] = $this->buildWhere($search);

        $stmt = $this->db->prepare('
            SELECT * FROM (
                SELECT DISTINCT ON (COALESCE(m.kelompok_id::TEXT, ta.id::TEXT))
                       ta.id, ta.judul, ta.type, ta.status, ta.created_at,
                       m.nama_lengkap AS mahasiswa_nama, m.nim, m.kelompok_id,
                       td.judul AS topik_dosen_judul,
                       th.tahun, th.semester
                FROM tugas_akhir ta
                LEFT JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
                LEFT JOIN topik_dosen td ON td.id = ta.topik_dosen_id AND td.deleted_at IS NULL
                LEFT JOIN tahun_akademik th ON th.id = ta.tahun_akademik_id AND th.deleted_at IS NULL
                WHERE ta.deleted_at IS NULL ' . $where . '
                ORDER BY COALESCE(m.kelompok_id::TEXT, ta.id::TEXT), ta.created_at ASC, ta.id ASC
            ) grouped
            ORDER BY grouped.created_at DESC, grouped.judul ASC
            LIMIT ' . $perPage . ' OFFSET ' . $offset
        );
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $memberStmt = $this->db->prepare('
            SELECT m.nama_lengkap AS mahasiswa_nama, m.nim
            FROM mahasiswa m
            WHERE m.kelompok_id = ? AND m.deleted_at IS NULL
            ORDER BY m.nama_lengkap ASC
        ');
        foreach ($rows as &$row) {
            if (!empty($row['kelompok_id'])) {
                $memberStmt->execute([$row['kelompok_id']]);
                $row['anggota_kelompok'] = $memberStmt->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $row['anggota_kelompok'] = [[
                    'mahasiswa_nama' => $row['mahasiswa_nama'] ?? 'Mahasiswa tidak tersedia',
                    'nim' => $row['nim'] ?? '-',
                ]];
            }
        }
        unset($row);

        return $rows;
    }

    private function buildWhere(?string $search): array
    {
        if ($search === null || trim($search) === '') {
            return ['', []];
        }
        $keyword = '%' . trim($search) . '%';
        return [
            'AND (ta.judul ILIKE ? OR m.nama_lengkap ILIKE ? OR m.nim ILIKE ? OR td.judul ILIKE ?)',
            [$keyword, $keyword, $keyword, $keyword],
        ];
    }

    /**
     * Mengambil detail lengkap satu pengajuan judul berdasarkan ID UUID, termasuk dosen pilihan, anggota kelompok, dan pengajuan tiap anggota.
     *
     * @param string $id ID UUID tugas akhir.
     * @return array|null Data detail pengajuan judul atau null jika ID tidak valid atau tidak ditemukan.
     */
    public function getById(string $id): ?array
    {
        if (!Uuid::isValid($id)) return null;
        $stmt = $this->db->prepare('
            SELECT ta.id, ta.mahasiswa_id, ta.topik_dosen_id, ta.judul, ta.type,
                   ta.dosen_pembimbing_id, ta.tahun_akademik_id, ta.status,
                   ta.sub_judul, ta.abstrak,
                   ta.sumber_referensi::TEXT AS sumber_referensi_json,
                   ta.created_at, ta.updated_at,
                   m.nama_lengkap AS mahasiswa_nama, m.nim, m.kelompok_id,
                   u.email, p.nama_prodi,
                   td.judul AS topik_dosen_judul,
                   d.nama_lengkap AS pembimbing_nama,
                   th.tahun, th.semester
            FROM tugas_akhir ta
            LEFT JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN users u ON u.id = m.user_id AND u.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            LEFT JOIN topik_dosen td ON td.id = ta.topik_dosen_id AND td.deleted_at IS NULL
            LEFT JOIN dosen d ON d.id = ta.dosen_pembimbing_id AND d.deleted_at IS NULL
            LEFT JOIN tahun_akademik th ON th.id = ta.tahun_akademik_id AND th.deleted_at IS NULL
            WHERE ta.id = ? AND ta.deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) return null;
        $choices = $this->db->prepare('
            SELECT pd.urutan, pd.status, d.nama_lengkap AS dosen_nama
            FROM pembimbing_diajukan pd
            JOIN dosen d ON d.id = pd.dosen_id
            WHERE pd.tugas_akhir_id = ? AND pd.deleted_at IS NULL
            ORDER BY pd.urutan ASC
        ');
        $choices->execute([$id]);
        $row['dosen_pilihan'] = $choices->fetchAll(PDO::FETCH_ASSOC);
        $members = $this->db->prepare('
            SELECT anggota.id, anggota.nama_lengkap, anggota.nim
            FROM mahasiswa pemilik
            JOIN mahasiswa anggota ON anggota.kelompok_id = pemilik.kelompok_id
            WHERE pemilik.id = ? AND pemilik.kelompok_id IS NOT NULL
              AND pemilik.deleted_at IS NULL AND anggota.deleted_at IS NULL
            ORDER BY anggota.nama_lengkap ASC
        ');
        $members->execute([$row['mahasiswa_id']]);
        $row['anggota_kelompok'] = $members->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($row['kelompok_id'])) {
            $memberSubmissions = $this->db->prepare('
                SELECT m.id AS mahasiswa_id, m.nama_lengkap AS mahasiswa_nama, m.nim, p.nama_prodi, u.email,
                       ta.id AS pengajuan_id, ta.sub_judul, ta.abstrak,
                       ta.sumber_referensi::TEXT AS sumber_referensi_json, ta.created_at,
                       ta.status AS status_tugas_akhir
                FROM mahasiswa m
                LEFT JOIN users u ON u.id = m.user_id AND u.deleted_at IS NULL
                LEFT JOIN prodi p ON p.id = m.prodi_id
                LEFT JOIN tugas_akhir ta ON ta.mahasiswa_id = m.id AND ta.deleted_at IS NULL
                WHERE m.kelompok_id = ? AND m.deleted_at IS NULL
                ORDER BY m.nama_lengkap ASC
            ');
            $memberSubmissions->execute([$row['kelompok_id']]);
            $row['anggota_pengajuan'] = $memberSubmissions->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $row['anggota_pengajuan'] = [[
                'mahasiswa_id' => $row['mahasiswa_id'],
                'mahasiswa_nama' => $row['mahasiswa_nama'],
                'nim' => $row['nim'],
                'nama_prodi' => $row['nama_prodi'],
                'email' => $row['email'],
                'pengajuan_id' => $row['id'],
                'sub_judul' => $row['sub_judul'],
                'abstrak' => $row['abstrak'],
                'sumber_referensi_json' => $row['sumber_referensi_json'],
                'created_at' => $row['created_at'],
                'status_tugas_akhir' => $row['status'],
            ]];
        }
        return $row;
    }

    /**
     * Mengambil daftar mahasiswa aktif yang belum tergabung dalam kelompok dan belum memiliki tugas akhir.
     *
     * @return array Daftar mahasiswa yang tersedia untuk ditambahkan sebagai anggota kelompok.
     */
    public function getAvailableGroupMemberOptions(): array
    {
        return $this->db->query('
            SELECT m.id, m.nim, m.nama_lengkap
            FROM mahasiswa m
            JOIN users u ON u.id = m.user_id AND u.deleted_at IS NULL AND u.is_active = TRUE
            WHERE m.deleted_at IS NULL
              AND m.kelompok_id IS NULL
              AND NOT EXISTS (
                  SELECT 1
                  FROM tugas_akhir ta
                  WHERE ta.mahasiswa_id = m.id
                    AND ta.deleted_at IS NULL
              )
            ORDER BY m.nama_lengkap ASC
        ')->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Menambahkan mahasiswa baru ke dalam kelompok tugas akhir dengan validasi kuota topik atau batas maksimal anggota.
     *
     * @param string $taId ID UUID tugas akhir acuan.
     * @param string $newMahasiswaId ID UUID mahasiswa yang akan ditambahkan ke kelompok.
     * @param string|null $adminUserId ID UUID user admin yang melakukan aksi (opsional).
     * @return bool True jika mahasiswa berhasil ditambahkan, false jika ID tidak valid atau tugas akhir tidak ditemukan.
     */
    public function addGroupMember(string $taId, string $newMahasiswaId, ?string $adminUserId = null): bool
    {
        if (!Uuid::isValid($taId) || !Uuid::isValid($newMahasiswaId)) return false;

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) $this->db->beginTransaction();
        try {
            $taStmt = $this->db->prepare('
                SELECT ta.id, ta.mahasiswa_id, ta.topik_dosen_id, m.kelompok_id
                FROM tugas_akhir ta
                JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
                WHERE ta.id = ? AND ta.deleted_at IS NULL
                FOR UPDATE OF ta, m
            ');
            $taStmt->execute([$taId]);
            $ta = $taStmt->fetch(PDO::FETCH_ASSOC);
            if ($ta === false) {
                if (!$hasOuterTx && $this->db->inTransaction()) $this->db->rollBack();
                return false;
            }

            $candStmt = $this->db->prepare('
                SELECT m.id, m.kelompok_id
                FROM mahasiswa m
                JOIN users u ON u.id = m.user_id AND u.deleted_at IS NULL AND u.is_active = TRUE
                WHERE m.id = ? AND m.deleted_at IS NULL
                FOR UPDATE OF m
            ');
            $candStmt->execute([$newMahasiswaId]);
            $candidate = $candStmt->fetch(PDO::FETCH_ASSOC);
            if ($candidate === false) {
                throw new DomainException('Mahasiswa tidak ditemukan atau akun tidak aktif.');
            }
            if ($candidate['kelompok_id'] !== null) {
                throw new DomainException('Mahasiswa tersebut sudah tergabung dalam kelompok lain.');
            }
            $hasTaStmt = $this->db->prepare('SELECT 1 FROM tugas_akhir WHERE mahasiswa_id = ? AND deleted_at IS NULL LIMIT 1');
            $hasTaStmt->execute([$newMahasiswaId]);
            if ($hasTaStmt->fetchColumn()) {
                throw new DomainException('Mahasiswa tersebut sudah memiliki pengajuan tugas akhir.');
            }

            if (!empty($ta['topik_dosen_id'])) {
                $topicStmt = $this->db->prepare('SELECT kuota_max FROM topik_dosen WHERE id = ? AND deleted_at IS NULL FOR UPDATE');
                $topicStmt->execute([$ta['topik_dosen_id']]);
                $kuotaMax = $topicStmt->fetchColumn();
                if ($kuotaMax !== false) {
                    $existingQuota = $this->db->prepare('SELECT topik_dosen_id FROM kuota_topik WHERE mahasiswa_id = ? LIMIT 1');
                    $existingQuota->execute([$newMahasiswaId]);
                    $candTopicId = $existingQuota->fetchColumn();
                    if ($candTopicId !== false && (string) $candTopicId !== (string) $ta['topik_dosen_id']) {
                        throw new DomainException('Mahasiswa tersebut sudah tercatat pada kuota topik lain.');
                    }
                    if ($candTopicId === false) {
                        $usedStmt = $this->db->prepare('SELECT COUNT(DISTINCT mahasiswa_id) FROM kuota_topik WHERE topik_dosen_id = ?');
                        $usedStmt->execute([$ta['topik_dosen_id']]);
                        $used = (int) $usedStmt->fetchColumn();
                        if ($used + 1 > (int) $kuotaMax) {
                            throw new DomainException('Kuota topik dosen sudah penuh.');
                        }
                        $insQuota = $this->db->prepare('INSERT INTO kuota_topik (id, mahasiswa_id, topik_dosen_id, created_at) VALUES (?, ?, ?, CURRENT_TIMESTAMP)');
                        $insQuota->execute([Uuid::uuid4()->toString(), $newMahasiswaId, $ta['topik_dosen_id']]);
                    }
                }
            } else {
                $currentCount = 1;
                if (!empty($ta['kelompok_id'])) {
                    $cntStmt = $this->db->prepare('SELECT COUNT(*) FROM mahasiswa WHERE kelompok_id = ? AND deleted_at IS NULL');
                    $cntStmt->execute([$ta['kelompok_id']]);
                    $currentCount = (int) $cntStmt->fetchColumn();
                }
                if ($currentCount >= 3) {
                    throw new DomainException('Jumlah anggota kelompok untuk topik sendiri maksimal 3 mahasiswa.');
                }
            }

            $groupId = !empty($ta['kelompok_id']) ? (string) $ta['kelompok_id'] : null;
            if ($groupId === null) {
                $groupId = Uuid::uuid4()->toString();
                $insGroup = $this->db->prepare('INSERT INTO kelompok (id, tugas_akhir_id, created_at) VALUES (?, ?, CURRENT_TIMESTAMP)');
                $insGroup->execute([$groupId, $ta['id']]);

                $updOwner = $this->db->prepare('UPDATE mahasiswa SET kelompok_id = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
                $updOwner->execute([$groupId, $ta['mahasiswa_id']]);
            }

            $updCand = $this->db->prepare('UPDATE mahasiswa SET kelompok_id = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
            $updCand->execute([$groupId, $newMahasiswaId]);

            if (!$hasOuterTx) $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Mengeluarkan seorang mahasiswa dari kelompok tugas akhir dan membubarkan kelompok jika anggota tersisa kurang dari dua.
     *
     * @param string $taId ID UUID tugas akhir acuan.
     * @param string $targetMahasiswaId ID UUID mahasiswa yang akan dikeluarkan dari kelompok.
     * @param string|null $adminUserId ID UUID user admin yang melakukan aksi (opsional).
     * @return bool True jika mahasiswa berhasil dikeluarkan, false jika ID tidak valid atau tugas akhir tidak memiliki kelompok.
     */
    public function removeGroupMember(string $taId, string $targetMahasiswaId, ?string $adminUserId = null): bool
    {
        if (!Uuid::isValid($taId) || !Uuid::isValid($targetMahasiswaId)) return false;

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) $this->db->beginTransaction();
        try {
            $taStmt = $this->db->prepare('
                SELECT ta.id, m.kelompok_id
                FROM tugas_akhir ta
                JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
                WHERE ta.id = ? AND ta.deleted_at IS NULL
                FOR UPDATE OF ta, m
            ');
            $taStmt->execute([$taId]);
            $ta = $taStmt->fetch(PDO::FETCH_ASSOC);
            if ($ta === false || empty($ta['kelompok_id'])) {
                if (!$hasOuterTx && $this->db->inTransaction()) $this->db->rollBack();
                return false;
            }
            $groupId = (string) $ta['kelompok_id'];

            $membersStmt = $this->db->prepare('
                SELECT m.id AS mahasiswa_id, ta.id AS tugas_akhir_id
                FROM mahasiswa m
                LEFT JOIN tugas_akhir ta ON ta.mahasiswa_id = m.id AND ta.deleted_at IS NULL
                WHERE m.kelompok_id = ? AND m.deleted_at IS NULL
                ORDER BY ta.created_at ASC NULLS LAST, m.nama_lengkap ASC
                FOR UPDATE OF m
            ');
            $membersStmt->execute([$groupId]);
            $members = $membersStmt->fetchAll(PDO::FETCH_ASSOC);

            $targetMember = null;
            $remaining = [];
            foreach ($members as $member) {
                if ((string) $member['mahasiswa_id'] === $targetMahasiswaId) {
                    $targetMember = $member;
                } else {
                    $remaining[] = $member;
                }
            }
            if ($targetMember === null) {
                throw new DomainException('Mahasiswa tidak terdaftar dalam kelompok ini.');
            }

            $updTarget = $this->db->prepare('UPDATE mahasiswa SET kelompok_id = NULL, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
            $updTarget->execute([$targetMahasiswaId]);

            if (empty($targetMember['tugas_akhir_id'])) {
                $delQuota = $this->db->prepare('DELETE FROM kuota_topik WHERE mahasiswa_id = ?');
                $delQuota->execute([$targetMahasiswaId]);
            }

            $remainingTasks = array_values(array_filter($remaining, static fn(array $r): bool => !empty($r['tugas_akhir_id'])));
            if (count($remaining) < 2 || empty($remainingTasks)) {
                $resetRemaining = $this->db->prepare('UPDATE mahasiswa SET kelompok_id = NULL, updated_at = CURRENT_TIMESTAMP WHERE kelompok_id = ?');
                $resetRemaining->execute([$groupId]);

                foreach ($remaining as $rem) {
                    if (empty($rem['tugas_akhir_id'])) {
                        $delQuota = $this->db->prepare('DELETE FROM kuota_topik WHERE mahasiswa_id = ?');
                        $delQuota->execute([$rem['mahasiswa_id']]);
                    }
                }

                $delGroup = $this->db->prepare('UPDATE kelompok SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL');
                $delGroup->execute([$groupId]);
            } else {
                $updAnchor = $this->db->prepare('UPDATE kelompok SET tugas_akhir_id = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL');
                $updAnchor->execute([$remainingTasks[0]['tugas_akhir_id'], $groupId]);
            }

            if (!$hasOuterTx) $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Mengambil daftar seluruh mahasiswa aktif sebagai opsi pilihan formulir.
     *
     * @return array Daftar mahasiswa berisi `id`, `nim`, dan `nama_lengkap`.
     */
    public function getMahasiswaOptions(): array
    {
        return $this->db->query('
            SELECT m.id, m.nim, m.nama_lengkap
            FROM mahasiswa m
            JOIN users u ON u.id = m.user_id AND u.deleted_at IS NULL AND u.is_active = TRUE
            WHERE m.deleted_at IS NULL
            ORDER BY m.nama_lengkap
        ')->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil daftar topik dosen yang aktif beserta nama dosen dan tahun akademiknya.
     *
     * @return array Daftar opsi topik dosen.
     */
    public function getTopikOptions(): array
    {
        return $this->db->query('
            SELECT td.id, td.judul, d.nama_lengkap AS dosen_nama, ta.tahun, ta.semester
            FROM topik_dosen td
            JOIN dosen d ON d.id = td.dosen_id
            JOIN users u ON u.id = d.user_id AND u.deleted_at IS NULL
            JOIN tahun_akademik ta ON ta.id = td.tahun_akademik_id
            WHERE td.deleted_at IS NULL AND d.deleted_at IS NULL AND ta.deleted_at IS NULL
            ORDER BY td.judul
        ')->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil daftar dosen aktif beserta kuota bimbingan dan jumlah bimbingan yang sedang terpakai.
     *
     * @return array Daftar opsi dosen pembimbing.
     */
    public function getDosenOptions(): array
    {
        return $this->db->query("
            SELECT d.id,
                   d.nama_lengkap,
                   d.nip,
                   d.nidn,
                   COALESCE((
                       SELECT ta_cfg.kuota_bimbingan_dosen
                       FROM tahun_akademik ta_cfg
                       WHERE ta_cfg.is_active = TRUE AND ta_cfg.deleted_at IS NULL
                       ORDER BY ta_cfg.updated_at DESC
                       LIMIT 1
                   ), 0) AS kuota_bimbingan,
                   (
                       SELECT COUNT(DISTINCT b_used.mahasiswa_id)
                       FROM (
                           SELECT ta.mahasiswa_id
                           FROM tugas_akhir ta
                           WHERE ta.dosen_pembimbing_id = d.id
                             AND ta.deleted_at IS NULL
                             AND ta.status NOT IN ('lulus', 'tidak_lulus')
                           UNION
                           SELECT m_grp.id AS mahasiswa_id
                           FROM tugas_akhir ta
                           JOIN kelompok k ON k.tugas_akhir_id = ta.id AND k.deleted_at IS NULL
                           JOIN mahasiswa m_grp ON m_grp.kelompok_id = k.id AND m_grp.deleted_at IS NULL
                           WHERE ta.dosen_pembimbing_id = d.id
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
                       ) AS b_used
                   ) AS bimbingan_terpakai
            FROM dosen d
            JOIN users u ON u.id = d.user_id AND u.deleted_at IS NULL AND u.is_active = TRUE
            WHERE d.deleted_at IS NULL
            ORDER BY d.nama_lengkap
        ")->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil daftar tahun akademik yang tersedia diurutkan dari yang terbaru.
     *
     * @return array Daftar opsi tahun akademik berisi `id`, `tahun`, dan `semester`.
     */
    public function getTahunAkademikOptions(): array
    {
        return $this->db->query('
            SELECT id, tahun, semester
            FROM tahun_akademik
            WHERE deleted_at IS NULL
            ORDER BY tahun DESC, semester
        ')->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Memeriksa apakah data mahasiswa aktif dengan ID tertentu tersedia di database.
     *
     * @param string $id ID UUID mahasiswa.
     * @return bool True jika mahasiswa aktif ditemukan, false jika tidak.
     */
    public function mahasiswaExists(string $id): bool
    {
        return $this->activeRecordExists('mahasiswa', $id);
    }

    /**
     * Memeriksa apakah data topik dosen dengan ID tertentu tersedia dan belum dihapus.
     *
     * @param string $id ID UUID topik dosen.
     * @return bool True jika topik dosen ditemukan, false jika tidak.
     */
    public function topikExists(string $id): bool
    {
        return $this->activeRecordExists('topik_dosen', $id);
    }

    /**
     * Memeriksa apakah data dosen aktif dengan ID tertentu tersedia di database.
     *
     * @param string $id ID UUID dosen.
     * @return bool True jika dosen aktif ditemukan, false jika tidak.
     */
    public function dosenExists(string $id): bool
    {
        return $this->activeRecordExists('dosen', $id);
    }

    /**
     * Memeriksa apakah data tahun akademik dengan ID tertentu tersedia dan belum dihapus.
     *
     * @param string $id ID UUID tahun akademik.
     * @return bool True jika tahun akademik ditemukan, false jika tidak.
     */
    public function tahunAkademikExists(string $id): bool
    {
        return $this->activeRecordExists('tahun_akademik', $id);
    }

    /**
     * Memeriksa apakah topik dosen sesuai dengan tahun akademik yang dipilih.
     *
     * @param string $topicId ID UUID topik dosen.
     * @param string $academicYearId ID UUID tahun akademik.
     * @return bool True jika topik cocok dengan tahun akademik tersebut, false jika tidak.
     */
    public function topicMatchesAcademicYear(string $topicId, string $academicYearId): bool
    {
        if (!Uuid::isValid($topicId) || !Uuid::isValid($academicYearId)) return false;
        $stmt = $this->db->prepare('
            SELECT 1 FROM topik_dosen
            WHERE id = ? AND tahun_akademik_id = ? AND deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([$topicId, $academicYearId]);
        return (bool) $stmt->fetchColumn();
    }

    private function activeRecordExists(string $table, string $id): bool
    {
        $allowedTables = ['mahasiswa', 'topik_dosen', 'dosen', 'tahun_akademik'];
        if (!in_array($table, $allowedTables, true) || !Uuid::isValid($id)) return false;
        if ($table === 'mahasiswa') {
            $stmt = $this->db->prepare('SELECT 1 FROM mahasiswa m JOIN users u ON u.id = m.user_id AND u.deleted_at IS NULL AND u.is_active = TRUE WHERE m.id = ? AND m.deleted_at IS NULL LIMIT 1');
        } elseif ($table === 'dosen') {
            $stmt = $this->db->prepare('SELECT 1 FROM dosen d JOIN users u ON u.id = d.user_id AND u.deleted_at IS NULL AND u.is_active = TRUE WHERE d.id = ? AND d.deleted_at IS NULL LIMIT 1');
        } else {
            $stmt = $this->db->prepare("SELECT 1 FROM {$table} WHERE id = ? AND deleted_at IS NULL LIMIT 1");
        }
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Membuat data pengajuan judul tugas akhir baru sekaligus menyinkronkan kuota topik dan data pembimbing.
     *
     * @param array $data Data tugas akhir meliputi `mahasiswa_id`, `topik_dosen_id`, `judul`, `type`, `dosen_pembimbing_id`, `tahun_akademik_id`, `status`, `sub_judul`, `abstrak`, dan `sumber_referensi`.
     * @return string ID UUID tugas akhir yang baru dibuat.
     */
    public function create(array $data): string
    {
        $id = Uuid::uuid4()->toString();
        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }
        try {
            $stmt = $this->db->prepare('
                INSERT INTO tugas_akhir (
                    id, mahasiswa_id, topik_dosen_id, judul, type, dosen_pembimbing_id,
                    tahun_akademik_id, status, sub_judul, abstrak,
                    sumber_referensi, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CAST(? AS JSONB), CURRENT_TIMESTAMP)
            ');
            $stmt->execute([
                $id, $data['mahasiswa_id'], $data['topik_dosen_id'] ?: null, $data['judul'], $data['type'],
                $data['dosen_pembimbing_id'] ?: null, $data['tahun_akademik_id'], $data['status'],
                $data['sub_judul'], $data['abstrak'], $data['sumber_referensi'],
            ]);

            // Sinkronkan kuota_topik jika menggunakan topik dosen
            if (!empty($data['topik_dosen_id'])) {
                $delQuota = $this->db->prepare('DELETE FROM kuota_topik WHERE mahasiswa_id = ? AND topik_dosen_id != ?');
                $delQuota->execute([$data['mahasiswa_id'], $data['topik_dosen_id']]);

                $insQuota = $this->db->prepare('
                    INSERT INTO kuota_topik (id, mahasiswa_id, topik_dosen_id, created_at)
                    SELECT ?, ?, ?, CURRENT_TIMESTAMP
                    WHERE NOT EXISTS (
                        SELECT 1 FROM kuota_topik WHERE mahasiswa_id = ? AND topik_dosen_id = ?
                    )
                ');
                $insQuota->execute([Uuid::uuid4()->toString(), $data['mahasiswa_id'], $data['topik_dosen_id'], $data['mahasiswa_id'], $data['topik_dosen_id']]);
            }

            // Sinkronkan pembimbing jika dosen pembimbing ditentukan
            if (!empty($data['dosen_pembimbing_id'])) {
                $softDelOldPembimbing = $this->db->prepare('
                    UPDATE pembimbing
                    SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                    WHERE mahasiswa_id = ? AND dosen_id != ? AND deleted_at IS NULL
                ');
                $softDelOldPembimbing->execute([$data['mahasiswa_id'], $data['dosen_pembimbing_id']]);

                $insPembimbing = $this->db->prepare('
                    INSERT INTO pembimbing (id, dosen_id, mahasiswa_id, created_at)
                    SELECT ?, ?, ?, CURRENT_TIMESTAMP
                    WHERE NOT EXISTS (
                        SELECT 1 FROM pembimbing WHERE dosen_id = ? AND mahasiswa_id = ? AND deleted_at IS NULL
                    )
                ');
                $insPembimbing->execute([Uuid::uuid4()->toString(), $data['dosen_pembimbing_id'], $data['mahasiswa_id'], $data['dosen_pembimbing_id'], $data['mahasiswa_id']]);
            }

            if (!$hasOuterTx) {
                $this->db->commit();
            }
            return $id;
        } catch (Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Memperbarui data pengajuan judul tugas akhir beserta sinkronisasi tahun akademik, kuota topik, pembimbing, dan tabel siklus hidup status.
     *
     * @param string $id ID UUID tugas akhir yang akan diperbarui.
     * @param array $data Data pembaruan tugas akhir.
     * @param string|null $adminUserId ID UUID user admin yang melakukan perubahan untuk pencatatan log dan notifikasi.
     * @return bool True jika pembaruan berhasil, false jika data tidak ditemukan atau eksekusi gagal.
     */
    public function update(string $id, array $data, ?string $adminUserId = null): bool
    {
        $old = $this->getById($id);
        if ($old === null) return false;

        $oldStatus = (string) ($old['status'] ?? 'pengajuan_judul');
        $newStatus = (string) ($data['status'] ?? $oldStatus);

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }
        try {
            $stmt = $this->db->prepare('
                UPDATE tugas_akhir SET
                    mahasiswa_id = ?, topik_dosen_id = ?, judul = ?, type = ?,
                    dosen_pembimbing_id = ?, tahun_akademik_id = ?, status = ?,
                    sub_judul = ?, abstrak = ?,
                    sumber_referensi = CAST(? AS JSONB), updated_at = CURRENT_TIMESTAMP
                WHERE id = ? AND deleted_at IS NULL
            ');
            $ok = $stmt->execute([
                $data['mahasiswa_id'], $data['topik_dosen_id'] ?: null, $data['judul'], $data['type'],
                $data['dosen_pembimbing_id'] ?: null, $data['tahun_akademik_id'], $newStatus,
                $data['sub_judul'], $data['abstrak'], $data['sumber_referensi'], $id,
            ]);

            if (!$ok) {
                if (!$hasOuterTx && $this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                return false;
            }

            $oldTopicId = !empty($old['topik_dosen_id']) ? (string) $old['topik_dosen_id'] : null;
            $newTopicId = !empty($data['topik_dosen_id']) ? (string) $data['topik_dosen_id'] : null;
            $oldMhsId   = !empty($old['mahasiswa_id']) ? (string) $old['mahasiswa_id'] : null;
            $newMhsId   = (string) $data['mahasiswa_id'];
            $oldTahunId = !empty($old['tahun_akademik_id']) ? (string) $old['tahun_akademik_id'] : null;
            $newTahunId = (string) $data['tahun_akademik_id'];

            // Sinkronkan tahun_akademik_id pada bimbingan & jadwal aktif bila berubah
            if ($oldTahunId && $oldTahunId !== $newTahunId) {
                $updBimTahun = $this->db->prepare('UPDATE bimbingan SET tahun_akademik_id = ?, updated_at = CURRENT_TIMESTAMP WHERE tugas_akhir_id = ? AND deleted_at IS NULL');
                $updBimTahun->execute([$newTahunId, $id]);

                $updJadwalTahun = $this->db->prepare('UPDATE jadwal SET tahun_akademik_id = ?, updated_at = CURRENT_TIMESTAMP WHERE tugas_akhir_id = ? AND deleted_at IS NULL');
                $updJadwalTahun->execute([$newTahunId, $id]);
            }

            // Jika mahasiswa berubah
            if ($oldMhsId && $oldMhsId !== $newMhsId) {
                $delOldMhsQuota = $this->db->prepare('DELETE FROM kuota_topik WHERE mahasiswa_id = ?');
                $delOldMhsQuota->execute([$oldMhsId]);

                $delOldMhsPembimbing = $this->db->prepare('
                    UPDATE pembimbing SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                    WHERE mahasiswa_id = ? AND deleted_at IS NULL
                ');
                $delOldMhsPembimbing->execute([$oldMhsId]);

                $updDiajukanMhs = $this->db->prepare('
                    UPDATE pembimbing_diajukan SET mahasiswa_id = ?, updated_at = CURRENT_TIMESTAMP
                    WHERE tugas_akhir_id = ? AND deleted_at IS NULL
                ');
                $updDiajukanMhs->execute([$newMhsId, $id]);
            }

            // Sinkronisasi kuota_topik
            if ($newTopicId === null) {
                $delQuota = $this->db->prepare('DELETE FROM kuota_topik WHERE mahasiswa_id = ?');
                $delQuota->execute([$newMhsId]);
            } else {
                if ($oldTopicId !== null && $oldTopicId !== $newTopicId) {
                    $delOldTopic = $this->db->prepare('DELETE FROM kuota_topik WHERE mahasiswa_id = ? AND topik_dosen_id = ?');
                    $delOldTopic->execute([$newMhsId, $oldTopicId]);
                }
                $delOtherTopic = $this->db->prepare('DELETE FROM kuota_topik WHERE mahasiswa_id = ? AND topik_dosen_id != ?');
                $delOtherTopic->execute([$newMhsId, $newTopicId]);

                $insQuota = $this->db->prepare('
                    INSERT INTO kuota_topik (id, mahasiswa_id, topik_dosen_id, created_at)
                    SELECT ?, ?, ?, CURRENT_TIMESTAMP
                    WHERE NOT EXISTS (
                        SELECT 1 FROM kuota_topik WHERE mahasiswa_id = ? AND topik_dosen_id = ?
                    )
                ');
                $insQuota->execute([Uuid::uuid4()->toString(), $newMhsId, $newTopicId, $newMhsId, $newTopicId]);
            }

            // Sinkronisasi pembimbing & pembimbing_diajukan
            $newDosenId = !empty($data['dosen_pembimbing_id']) ? (string) $data['dosen_pembimbing_id'] : null;
            $previousDosenId = !empty($old['dosen_pembimbing_id']) ? (string) $old['dosen_pembimbing_id'] : null;
            $this->syncAdvisorState($id, $newMhsId, $newStatus, $newDosenId, $previousDosenId);

            // Jika pembimbing diganti saat status revisi_proposal, sinkronkan dosen_id pada revisi_sempro yang masih pending
            if ($newDosenId !== null && $newStatus === 'revisi_proposal') {
                $updRevSemproDosen = $this->db->prepare('
                    UPDATE revisi_sempro SET dosen_id = ?
                    WHERE tugas_akhir_id = ? AND status = FALSE AND dosen_id <> ?
                ');
                $updRevSemproDosen->execute([$newDosenId, $id, $newDosenId]);
            }

            // Sinkronisasi seluruh data turunan sesuai tahap status baru
            $this->syncLifecycleTablesOnStatusChange($id, $oldStatus, $newStatus, $adminUserId);

            if (!$hasOuterTx) {
                $this->db->commit();
            }
            return true;
        } catch (Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function syncAdvisorState(string $taId, string $mahasiswaId, string $newStatus, ?string $newDosenId, ?string $previousDosenId = null): void
    {
        if ($newStatus === 'pengajuan_judul' && $newDosenId === null) {
            $softDelAll = $this->db->prepare('
                UPDATE pembimbing SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                WHERE mahasiswa_id = ? AND deleted_at IS NULL
            ');
            $softDelAll->execute([$mahasiswaId]);

            $resetDiajukan = $this->db->prepare("
                UPDATE pembimbing_diajukan
                SET status = 'pending'::status_pembimbing_diajukan, updated_at = CURRENT_TIMESTAMP
                WHERE tugas_akhir_id = ? AND deleted_at IS NULL
            ");
            $resetDiajukan->execute([$taId]);

            if ($resetDiajukan->rowCount() === 0 && $previousDosenId !== null && Uuid::isValid($previousDosenId)) {
                $cntStmt = $this->db->prepare('SELECT COUNT(*) FROM pembimbing_diajukan WHERE tugas_akhir_id = ? AND deleted_at IS NULL');
                $cntStmt->execute([$taId]);
                if ((int) $cntStmt->fetchColumn() === 0) {
                    $insCandidate = $this->db->prepare("
                        INSERT INTO pembimbing_diajukan (id, dosen_id, mahasiswa_id, tugas_akhir_id, urutan, status, created_at)
                        VALUES (?, ?, ?, ?, 1, 'pending'::status_pembimbing_diajukan, CURRENT_TIMESTAMP)
                    ");
                    $insCandidate->execute([Uuid::uuid4()->toString(), $previousDosenId, $mahasiswaId, $taId]);
                }
            }
            return;
        }

        if ($newDosenId === null) {
            $softDelAll = $this->db->prepare('
                UPDATE pembimbing SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                WHERE mahasiswa_id = ? AND deleted_at IS NULL
            ');
            $softDelAll->execute([$mahasiswaId]);
            return;
        }

        $softDelDiff = $this->db->prepare('
            UPDATE pembimbing SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
            WHERE mahasiswa_id = ? AND dosen_id != ? AND deleted_at IS NULL
        ');
        $softDelDiff->execute([$mahasiswaId, $newDosenId]);

        $insPembimbing = $this->db->prepare('
            INSERT INTO pembimbing (id, dosen_id, mahasiswa_id, created_at)
            SELECT ?, ?, ?, CURRENT_TIMESTAMP
            WHERE NOT EXISTS (
                SELECT 1 FROM pembimbing WHERE dosen_id = ? AND mahasiswa_id = ? AND deleted_at IS NULL
            )
        ');
        $insPembimbing->execute([Uuid::uuid4()->toString(), $newDosenId, $mahasiswaId, $newDosenId, $mahasiswaId]);

        $syncDiajukan = $this->db->prepare("
            UPDATE pembimbing_diajukan
            SET status = CASE
                    WHEN dosen_id = ? THEN 'diterima'::status_pembimbing_diajukan
                    ELSE 'ditolak'::status_pembimbing_diajukan
                END,
                updated_at = CURRENT_TIMESTAMP
            WHERE tugas_akhir_id = ? AND deleted_at IS NULL
        ");
        $syncDiajukan->execute([$newDosenId, $taId]);
    }

    private function syncLifecycleTablesOnStatusChange(string $taId, string $oldStatus, string $newStatus, ?string $adminUserId): void
    {
        if ($oldStatus === $newStatus) {
            return;
        }

        $oldRank = self::STATUS_RANK[$oldStatus] ?? 0;
        $newRank = self::STATUS_RANK[$newStatus] ?? 0;

        // 1. Jika status diturunkan ke sebelum revisi_skripsi -> bersihkan revisi_skripsi
        if ($newRank < 6) {
            $delRevSkripsi = $this->db->prepare('DELETE FROM revisi_skripsi WHERE tugas_akhir_id = ?');
            $delRevSkripsi->execute([$taId]);
        }

        // 1b. Jika diturunkan dari lulus/tidak_lulus kembali ke revisi_skripsi -> kembalikan revisi_skripsi & hapus log keputusannya
        if ($newStatus === 'revisi_skripsi' && $oldRank >= 7) {
            $reopenRevSkripsi = $this->db->prepare("
                UPDATE revisi_skripsi
                SET status = FALSE,
                    approval_status = 'menunggu',
                    catatan_penolakan = NULL,
                    updated_at = CURRENT_TIMESTAMP
                WHERE tugas_akhir_id = ?
                  AND (status = TRUE OR approval_status = 'disetujui')
            ");
            $reopenRevSkripsi->execute([$taId]);

            $delRevSkripsiDecisionLogs = $this->db->prepare("
                DELETE FROM log_tugas_akhir
                WHERE tugas_akhir_id = ? AND tipe = 'skripsi'
                  AND (
                      aktivitas IN ('Persetujuan Revisi Skripsi', 'Penolakan Revisi Skripsi')
                      OR aktivitas ILIKE '%revisi skripsi%'
                      OR aktivitas ILIKE '%penyelesaian skripsi%'
                  )
            ");
            $delRevSkripsiDecisionLogs->execute([$taId]);
        }

        // 2. Jika berada di sidang_skripsi dari tahap sesudahnya -> buka ulang jadwal & bersihkan nilai/log hasil sidang skripsi
        if ($newStatus === 'sidang_skripsi' && $oldRank >= 6) {
            $this->softDeleteAssessmentScores($taId, 'skripsi');
            $reopenSkripsiJadwal = $this->db->prepare("
                UPDATE jadwal
                SET status = TRUE,
                    session_started = NULL,
                    session_closed = NULL,
                    draft_sent_at = NULL,
                    draft_decision = NULL,
                    student_confirmation_action = NULL,
                    student_confirmed_at = NULL,
                    final_decision = NULL,
                    total_score = NULL,
                    result_snapshot = NULL,
                    needs_reschedule = FALSE,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = (
                    SELECT id FROM jadwal
                    WHERE tugas_akhir_id = ? AND type = 'skripsi' AND deleted_at IS NULL
                    ORDER BY created_at DESC
                    LIMIT 1
                )
            ");
            $reopenSkripsiJadwal->execute([$taId]);
            $this->clearStageLogs($taId, 'skripsi', false);
        }

        // 3. Jika target berada sebelum sidang_skripsi (rank < 5) -> bersihkan jadwal, penguji, nilai, revisi, dan reset kolom registrasi skripsi
        if ($newRank < 5) {
            $this->softDeleteAssessmentScores($taId, 'skripsi');
            $this->softDeleteExaminers($taId, 'skripsi');
            $this->softDeleteSchedules($taId, 'skripsi');
            $delRevSkripsi = $this->db->prepare('DELETE FROM revisi_skripsi WHERE tugas_akhir_id = ?');
            $delRevSkripsi->execute([$taId]);
            $resetSkripsiCols = $this->db->prepare("
                UPDATE tugas_akhir
                SET skripsi_approval_status = 'belum_diajukan',
                    skripsi_approval_note = NULL,
                    skripsi_registered_at = NULL,
                    skripsi_rejection_count = CASE WHEN ? < 4 THEN 0 ELSE skripsi_rejection_count END,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $resetSkripsiCols->execute([$newRank, $taId]);
            $this->clearStageLogs($taId, 'skripsi', true);
        }

        // 4. Jika target berada di tahap proposal/judul (rank < 4) -> soft-delete bimbingan skripsi
        if ($newRank < 4) {
            $softDelBimSkripsi = $this->db->prepare("
                UPDATE bimbingan SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                WHERE tugas_akhir_id = ? AND tipe = 'skripsi' AND deleted_at IS NULL
            ");
            $softDelBimSkripsi->execute([$taId]);
        }

        // 5. Jika target berada sebelum revisi_proposal (rank < 3) -> hapus revisi_sempro
        if ($newRank < 3) {
            $delRevSempro = $this->db->prepare('DELETE FROM revisi_sempro WHERE tugas_akhir_id = ?');
            $delRevSempro->execute([$taId]);
        }

        // 5b. Jika diturunkan dari tahap sesudahnya kembali ke revisi_proposal -> kembalikan revisi_sempro & hapus log keputusannya
        if ($newStatus === 'revisi_proposal' && $oldRank >= 4) {
            $reopenRevSempro = $this->db->prepare('UPDATE revisi_sempro SET status = FALSE, catatan_dosen = NULL WHERE tugas_akhir_id = ?');
            $reopenRevSempro->execute([$taId]);

            $delRevSemproDecisionLogs = $this->db->prepare("
                DELETE FROM log_tugas_akhir
                WHERE tugas_akhir_id = ? AND tipe = 'sempro'
                  AND (
                      aktivitas IN ('Persetujuan Revisi Proposal', 'Penolakan Revisi Proposal')
                      OR aktivitas ILIKE '%revisi sempro%'
                      OR aktivitas ILIKE '%revisi proposal%'
                      OR aktivitas ILIKE '%penyelesaian sempro%'
                  )
            ");
            $delRevSemproDecisionLogs->execute([$taId]);
        }

        // 6. Jika target berada di seminar_proposal dari tahap sesudahnya -> buka ulang jadwal sempro & bersihkan nilai/log hasil sempro
        if ($newStatus === 'seminar_proposal' && $oldRank >= 3) {
            $this->softDeleteAssessmentScores($taId, 'sempro');
            $reopenSemproJadwal = $this->db->prepare("
                UPDATE jadwal
                SET status = TRUE,
                    session_started = NULL,
                    session_closed = NULL,
                    draft_sent_at = NULL,
                    draft_decision = NULL,
                    student_confirmation_action = NULL,
                    student_confirmed_at = NULL,
                    final_decision = NULL,
                    total_score = NULL,
                    result_snapshot = NULL,
                    needs_reschedule = FALSE,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = (
                    SELECT id FROM jadwal
                    WHERE tugas_akhir_id = ? AND type = 'sempro' AND deleted_at IS NULL
                    ORDER BY created_at DESC
                    LIMIT 1
                )
            ");
            $reopenSemproJadwal->execute([$taId]);
            $this->clearStageLogs($taId, 'sempro', false);
        }

        // 7. Jika target berada sebelum seminar_proposal (rank < 2) -> bersihkan jadwal, penguji, nilai, revisi, dan reset kolom pendaftaran/persetujuan sempro
        if ($newRank < 2) {
            $this->softDeleteAssessmentScores($taId, 'sempro');
            $this->softDeleteExaminers($taId, 'sempro');
            $this->softDeleteSchedules($taId, 'sempro');
            $delRevSempro = $this->db->prepare('DELETE FROM revisi_sempro WHERE tugas_akhir_id = ?');
            $delRevSempro->execute([$taId]);
            $resetSemproCols = $this->db->prepare("
                UPDATE tugas_akhir
                SET sempro_approval_status = ?,
                    sempro_approval_note = NULL,
                    sempro_registered_at = NULL,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $resetSemproCols->execute([
                $newStatus === 'pengajuan_seminar' ? 'menunggu' : 'belum_diajukan',
                $taId,
            ]);
            $this->clearStageLogs($taId, 'sempro', $newStatus !== 'pengajuan_seminar');
        }

        // 8. Jika target kembali ke pengajuan_judul -> soft-delete bimbingan sempro & kosongkan draft_proposal
        if ($newStatus === 'pengajuan_judul') {
            $softDelBimSempro = $this->db->prepare("
                UPDATE bimbingan SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                WHERE tugas_akhir_id = ? AND tipe = 'sempro' AND deleted_at IS NULL
            ");
            $softDelBimSempro->execute([$taId]);

            $clearDraft = $this->db->prepare('
                UPDATE tugas_akhir
                SET draft_proposal = NULL,
                    draft_proposal_updated_at = NULL,
                    sempro_rejection_count = 0,
                    sempro_last_rejected_at = NULL,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ');
            $clearDraft->execute([$taId]);
        }

        // 9. Sinkronisasi maju (forward): tutup jadwal aktif & tandai revisi selesai jika dilompati
        if ($newRank >= 3 && $newRank !== 8) {
            $closeSemproJadwal = $this->db->prepare("
                UPDATE jadwal SET status = FALSE, updated_at = CURRENT_TIMESTAMP
                WHERE tugas_akhir_id = ? AND type = 'sempro' AND status = TRUE AND deleted_at IS NULL
            ");
            $closeSemproJadwal->execute([$taId]);
        }
        if ($newRank >= 4 && $newRank !== 8) {
            $approveRevSempro = $this->db->prepare('UPDATE revisi_sempro SET status = TRUE WHERE tugas_akhir_id = ? AND status = FALSE');
            $approveRevSempro->execute([$taId]);
        }
        if ($newRank >= 6 && $newRank !== 8) {
            $closeSkripsiJadwal = $this->db->prepare("
                UPDATE jadwal SET status = FALSE, updated_at = CURRENT_TIMESTAMP
                WHERE tugas_akhir_id = ? AND type = 'skripsi' AND status = TRUE AND deleted_at IS NULL
            ");
            $closeSkripsiJadwal->execute([$taId]);
        }
        if ($newStatus === 'lulus') {
            $approveRevSkripsi = $this->db->prepare("
                UPDATE revisi_skripsi
                SET status = TRUE,
                    approval_status = 'disetujui',
                    catatan_penolakan = NULL,
                    updated_at = CURRENT_TIMESTAMP
                WHERE tugas_akhir_id = ?
                  AND (status = FALSE OR approval_status <> 'disetujui')
            ");
            $approveRevSkripsi->execute([$taId]);
        }
        if ($newStatus === 'tidak_lulus') {
            $closeAllJadwal = $this->db->prepare('
                UPDATE jadwal SET status = FALSE, updated_at = CURRENT_TIMESTAMP
                WHERE tugas_akhir_id = ? AND status = TRUE AND deleted_at IS NULL
            ');
            $closeAllJadwal->execute([$taId]);
        }

        // 10. Jika Admin memajukan status melewati registrasi sempro/skripsi, catat notifikasi perubahan status
        if ($adminUserId !== null && Uuid::isValid($adminUserId)) {
            $regStateStmt = $this->db->prepare('SELECT sempro_registered_at, skripsi_registered_at FROM tugas_akhir WHERE id = ? LIMIT 1');
            $regStateStmt->execute([$taId]);
            $regState = $regStateStmt->fetch(PDO::FETCH_ASSOC) ?: [];

            if ($oldRank < 2 && $newRank >= 2 && $newRank !== 8) {
                $syncSemproCols = $this->db->prepare("
                    UPDATE tugas_akhir
                    SET sempro_approval_status = 'disetujui',
                        sempro_registered_at = COALESCE(sempro_registered_at, CURRENT_TIMESTAMP),
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = ?
                ");
                $syncSemproCols->execute([$taId]);
            }

            if ($oldRank < 5 && $newRank >= 5 && $newRank !== 8) {
                $syncSkripsiCols = $this->db->prepare("
                    UPDATE tugas_akhir
                    SET skripsi_approval_status = 'disetujui',
                        skripsi_registered_at = COALESCE(skripsi_registered_at, CURRENT_TIMESTAMP),
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = ?
                ");
                $syncSkripsiCols->execute([$taId]);
            }

            $taCtx = LogTugasAkhirModel::getTugasAkhirContext($this->db, $taId);
            $mhsNama = (string) ($taCtx['mahasiswa_nama'] ?? 'Mahasiswa');
            $recipients = [];
            if (!empty($taCtx['mahasiswa_user_id'])) {
                $recipients[] = ['user_id' => (string) $taCtx['mahasiswa_user_id'], 'role' => 'mahasiswa', 'url' => '/dashboard'];
            }
            if (!empty($taCtx['pembimbing_user_id'])) {
                $recipients[] = ['user_id' => (string) $taCtx['pembimbing_user_id'], 'role' => 'dosen', 'url' => '/dosen/bimbingan'];
            }

            LogTugasAkhirModel::notify(
                $this->db,
                $taId,
                $adminUserId,
                'lainnya',
                "Admin mengubah status tugas akhir {$mhsNama} menjadi {$newStatus}",
                $oldStatus,
                $newStatus,
                $recipients
            );
        }
    }

    private function softDeleteAssessmentScores(string $taId, string $category): void
    {
        $table = $category === 'skripsi' ? 'nilai_skripsi' : 'nilai_sempro';
        $stmt = $this->db->prepare("
            UPDATE {$table}
            SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
            WHERE penguji_id IN (
                SELECT id FROM penguji WHERE tugas_akhir_id = ? AND kategori = ?
            ) AND deleted_at IS NULL
        ");
        $stmt->execute([$taId, $category]);
    }

    private function softDeleteExaminers(string $taId, string $category): void
    {
        $stmt = $this->db->prepare('
            UPDATE penguji
            SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
            WHERE tugas_akhir_id = ? AND kategori = ? AND deleted_at IS NULL
        ');
        $stmt->execute([$taId, $category]);
    }

    private function softDeleteSchedules(string $taId, string $type): void
    {
        // Soft-delete jadwal milik TA yang diturunkan (hindari reassign ke TA lain yang
        // bisa memicu pelanggaran partial unique index uq_jadwal_ta_type_active).
        $stmt = $this->db->prepare('
            UPDATE jadwal
            SET status = FALSE, deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
            WHERE tugas_akhir_id = ? AND type = ? AND deleted_at IS NULL
        ');
        $stmt->execute([$taId, $type]);
    }

    private function clearStageLogs(string $taId, string $tipe, bool $clearAllForTipe): void
    {
        if ($clearAllForTipe) {
            $stmt = $this->db->prepare('DELETE FROM log_tugas_akhir WHERE tugas_akhir_id = ? AND tipe = ?');
            $stmt->execute([$taId, $tipe]);
            return;
        }

        // Hanya hapus log sesi penilaian/hasil sidang/revisi agar siap dinilai ulang tanpa menghapus log persetujuan & pendaftaran awal
        if ($tipe === 'sempro') {
            $stmt = $this->db->prepare("
                DELETE FROM log_tugas_akhir
                WHERE tugas_akhir_id = ?
                  AND tipe = 'sempro'
                  AND (
                      aktivitas IN (
                          'Mulai Sesi Seminar Proposal',
                          'Hasil Seminar Proposal: Diterima',
                          'Hasil Seminar Proposal: Tidak Diterima',
                          'Draft Catatan Revisi Sempro',
                          'Pengajuan Revisi Proposal',
                          'Persetujuan Revisi Proposal',
                          'Penolakan Revisi Proposal'
                      )
                      OR aktivitas ILIKE '%sesi seminar proposal%'
                      OR aktivitas ILIKE '%hasil nilai seminar proposal%'
                      OR aktivitas ILIKE '%revisi sempro%'
                      OR aktivitas ILIKE '%revisi proposal%'
                      OR aktivitas ILIKE '%penyelesaian sempro%'
                      OR status_lama IN ('seminar_proposal', 'revisi_proposal')
                  )
            ");
        } else {
            $stmt = $this->db->prepare("
                DELETE FROM log_tugas_akhir
                WHERE tugas_akhir_id = ?
                  AND tipe = 'skripsi'
                  AND (
                      aktivitas IN (
                          'Mulai Sesi Sidang Skripsi',
                          'Hasil Sidang Skripsi: Diterima',
                          'Hasil Sidang Skripsi: Tidak Diterima',
                          'Draft Catatan Revisi Skripsi',
                          'Pengajuan Revisi Skripsi',
                          'Persetujuan Revisi Skripsi',
                          'Penolakan Revisi Skripsi'
                      )
                      OR aktivitas ILIKE '%hasil sidang%'
                      OR aktivitas ILIKE '%sesi sidang skripsi%'
                      OR aktivitas ILIKE '%hasil nilai sidang skripsi%'
                      OR aktivitas ILIKE '%revisi skripsi%'
                      OR aktivitas ILIKE '%penyelesaian skripsi%'
                      OR status_lama IN ('sidang_skripsi', 'revisi_skripsi', 'lulus')
                  )
            ");
        }
        $stmt->execute([$taId]);
    }

    /**
     * Menghapus data pengajuan judul tugas akhir secara lunak (soft delete) serta membersihkan relasi kelompok, kuota topik, dan pembimbing terkait.
     *
     * @param string $id ID UUID tugas akhir yang akan dihapus.
     * @return bool True jika penghapusan berhasil, false jika data tidak ditemukan atau gagal.
     */
    public function delete(string $id): bool
    {
        $old = $this->getById($id);
        if ($old === null) return false;

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }
        try {
            $stmt = $this->db->prepare('UPDATE tugas_akhir SET deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL');
            $ok = $stmt->execute([$id]);
            if (!$ok) {
                if (!$hasOuterTx && $this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                return false;
            }

            $mahasiswaId = !empty($old['mahasiswa_id']) ? (string) $old['mahasiswa_id'] : null;
            $groupId = !empty($old['kelompok_id']) ? (string) $old['kelompok_id'] : null;

            if ($mahasiswaId !== null) {
                $resetSingle = $this->db->prepare('UPDATE mahasiswa SET kelompok_id = NULL, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
                $resetSingle->execute([$mahasiswaId]);

                $delQuota = $this->db->prepare('DELETE FROM kuota_topik WHERE mahasiswa_id = ?');
                $delQuota->execute([$mahasiswaId]);

                $delPembimbing = $this->db->prepare('
                    UPDATE pembimbing
                    SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                    WHERE mahasiswa_id = ? AND deleted_at IS NULL
                ');
                $delPembimbing->execute([$mahasiswaId]);
            }

            if ($groupId !== null) {
                $remainingStmt = $this->db->prepare('
                    SELECT m.id AS mahasiswa_id, ta.id AS tugas_akhir_id
                    FROM mahasiswa m
                    LEFT JOIN tugas_akhir ta ON ta.mahasiswa_id = m.id AND ta.deleted_at IS NULL
                    WHERE m.kelompok_id = ? AND m.deleted_at IS NULL
                    ORDER BY ta.created_at ASC NULLS LAST, m.nama_lengkap ASC
                ');
                $remainingStmt->execute([$groupId]);
                $remaining = $remainingStmt->fetchAll(PDO::FETCH_ASSOC);

                $remainingTasks = array_values(array_filter($remaining, static fn(array $r): bool => !empty($r['tugas_akhir_id'])));
                if (count($remaining) < 2 || empty($remainingTasks)) {
                    $resetRemaining = $this->db->prepare('UPDATE mahasiswa SET kelompok_id = NULL, updated_at = CURRENT_TIMESTAMP WHERE kelompok_id = ?');
                    $resetRemaining->execute([$groupId]);

                    $delGroup = $this->db->prepare('UPDATE kelompok SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL');
                    $delGroup->execute([$groupId]);

                    $remainingMhsIds = array_values(array_filter(array_map(
                        static fn(array $r): string => empty($r['tugas_akhir_id']) ? (string) ($r['mahasiswa_id'] ?? '') : '',
                        $remaining
                    )));
                    if (!empty($remainingMhsIds)) {
                        $ph = implode(',', array_fill(0, count($remainingMhsIds), '?'));
                        $delKuota = $this->db->prepare("DELETE FROM kuota_topik WHERE mahasiswa_id IN ($ph)");
                        $delKuota->execute($remainingMhsIds);
                    }
                } else {
                    $updAnchor = $this->db->prepare('UPDATE kelompok SET tugas_akhir_id = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND tugas_akhir_id = ? AND deleted_at IS NULL');
                    $updAnchor->execute([$remainingTasks[0]['tugas_akhir_id'], $groupId, $id]);
                }
            }

            // Soft-delete pembimbing_diajukan
            $delDiajukan = $this->db->prepare('
                UPDATE pembimbing_diajukan
                SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                WHERE tugas_akhir_id = ? AND deleted_at IS NULL
            ');
            $delDiajukan->execute([$id]);

            if (!$hasOuterTx) {
                $this->db->commit();
            }
            return true;
        } catch (Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
