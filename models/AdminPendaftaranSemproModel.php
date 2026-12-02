<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/S3.php';
require_once __DIR__ . '/AuditTrailModel.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class AdminPendaftaranSemproModel
{
    private PDO $db;

    public const STAGES = [
        'menunggu_verifikasi',
        'menunggu_pembimbing',
        'disetujui_pembimbing',
        'siap_dijadwalkan',
    ];

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Ambil ringkasan status dan daftar pendaftaran seminar proposal mahasiswa.
     *
     * @return array{summary: array<string, int>, registrations: array<int, array<string, mixed>>}
     */
    public function getSummaryAndList(array $filters = []): array
    {
        $sql = "
            SELECT ta.id,
                   ta.mahasiswa_id,
                   ta.tahun_akademik_id,
                   ta.dosen_pembimbing_id,
                   ta.judul,
                   ta.sub_judul,
                   ta.status AS status_ta,
                   ta.draft_proposal,
                   ta.created_at,
                   ta.updated_at,
                   m.nim,
                   m.nama_lengkap AS nama,
                   m.kelompok_id,
                   tak.tahun AS tahun_akademik_tahun,
                   tak.semester AS tahun_akademik_semester,
                   td.judul AS topik_judul,
                   d.nama_lengkap AS dosen_nama,
                   d.gelar_depan,
                   d.gelar_belakang,
                   (
                       SELECT j.id
                       FROM jadwal j
                       WHERE j.tugas_akhir_id = ta.id
                         AND j.type = 'sempro'
                         AND j.deleted_at IS NULL
                         AND j.status = TRUE
                       ORDER BY j.tanggal DESC, j.waktu_mulai DESC
                       LIMIT 1
                   ) AS jadwal_aktif_id,
                   (
                       SELECT l_last.aktivitas
                       FROM log_tugas_akhir l_last
                       WHERE l_last.tugas_akhir_id = ta.id
                         AND l_last.tipe = 'sempro'
                       ORDER BY l_last.created_at DESC
                       LIMIT 1
                   ) AS latest_sempro_log
            FROM tugas_akhir ta
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = ta.tahun_akademik_id AND tak.deleted_at IS NULL
            LEFT JOIN topik_dosen td ON td.id = ta.topik_dosen_id AND td.deleted_at IS NULL
            LEFT JOIN dosen d ON d.id = ta.dosen_pembimbing_id AND d.deleted_at IS NULL
            WHERE ta.deleted_at IS NULL
              AND (
                  ta.status IN ('pengajuan_seminar', 'seminar_proposal')
                  OR EXISTS (
                      SELECT 1
                      FROM jadwal j2
                      WHERE j2.tugas_akhir_id = ta.id
                        AND j2.type = 'sempro'
                        AND j2.deleted_at IS NULL
                        AND j2.status = TRUE
                  )
                  OR (
                      ta.status = 'bimbingan_proposal'
                      AND COALESCE((
                          SELECT l_chk.aktivitas
                          FROM log_tugas_akhir l_chk
                          WHERE l_chk.tugas_akhir_id = ta.id
                            AND l_chk.tipe = 'sempro'
                          ORDER BY l_chk.created_at DESC
                          LIMIT 1
                      ), '') <> 'Pendaftaran Seminar Proposal dihapus oleh admin'
                      AND EXISTS (
                          SELECT 1
                          FROM log_tugas_akhir l_any
                          WHERE l_any.tugas_akhir_id = ta.id
                            AND l_any.tipe = 'sempro'
                            AND (
                                l_any.aktivitas = 'Pengajuan Mau Seminar Proposal'
                                OR l_any.aktivitas ILIKE '%ditolak pembimbing%'
                                OR l_any.aktivitas ILIKE '%ditolak penguji%'
                                OR l_any.aktivitas ILIKE '%tidak diterima%'
                                OR l_any.aktivitas ILIKE 'Pendaftaran Seminar Proposal dicatat admin%'
                                OR (l_any.status_lama = 'seminar_proposal' AND l_any.status_baru IN ('bimbingan_proposal', 'tidak_lulus'))
                            )
                      )
                  )
              )
            ORDER BY COALESCE(ta.updated_at, ta.created_at) DESC, m.nama_lengkap ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $summary = [
            'total'               => 0,
            'Siap Dijadwalkan'    => 0,
            'Belum Daftar Sempro' => 0,
            'Menunggu Verifikasi' => 0,
            'Jadwal Ditentukan'   => 0,
        ];

        $search = trim((string) ($filters['q'] ?? ''));
        $selectedStatus = trim((string) ($filters['status'] ?? ''));
        $filtered = [];

        foreach ($rows as $row) {
            $item = $this->hydrateRow($row);
            $summary['total']++;
            if (isset($summary[$item['status']])) {
                $summary[$item['status']]++;
            }

            if ($search !== '') {
                $haystack = implode(' ', [
                    $item['nama'],
                    $item['nim'],
                    $item['judul'],
                    $item['pembimbing'],
                    $item['tahun_akademik'],
                ]);
                if (stripos($haystack, $search) === false) {
                    continue;
                }
            }

            if ($selectedStatus !== '' && $item['status'] !== $selectedStatus) {
                continue;
            }

            $filtered[] = $item;
        }

        $priority = [
            'Siap Dijadwalkan'    => 0,
            'Belum Daftar Sempro' => 1,
            'Menunggu Verifikasi' => 2,
            'Jadwal Ditentukan'   => 3,
        ];

        usort($filtered, static function (array $a, array $b) use ($priority): int {
            $pa = $priority[$a['status']] ?? 9;
            $pb = $priority[$b['status']] ?? 9;
            if ($pa !== $pb) {
                return $pa <=> $pb;
            }

            return strcmp((string) ($b['sort_time'] ?? ''), (string) ($a['sort_time'] ?? ''));
        });

        return [
            'summary'       => $summary,
            'registrations' => $filtered,
        ];
    }

    /**
     * Ambil detail lengkap pendaftaran seminar proposal berdasarkan tugas_akhir_id.
     */
    public function getById(string $id): ?array
    {
        if (!Uuid::isValid($id)) {
            return null;
        }

        $stmt = $this->db->prepare("
            SELECT ta.*,
                   ta.status AS status_ta,
                   m.nim,
                   m.nama_lengkap AS nama,
                   m.kelompok_id,
                   p.nama_prodi,
                   tak.tahun AS tahun_akademik_tahun,
                   tak.semester AS tahun_akademik_semester,
                   td.judul AS topik_judul,
                   d.nama_lengkap AS dosen_nama,
                   d.gelar_depan,
                   d.gelar_belakang,
                   d.nidn AS dosen_nidn,
                   (
                       SELECT j.id
                       FROM jadwal j
                       WHERE j.tugas_akhir_id = ta.id
                         AND j.type = 'sempro'
                         AND j.deleted_at IS NULL
                         AND j.status = TRUE
                       ORDER BY j.tanggal DESC, j.waktu_mulai DESC
                       LIMIT 1
                   ) AS jadwal_aktif_id
            FROM tugas_akhir ta
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = ta.tahun_akademik_id AND tak.deleted_at IS NULL
            LEFT JOIN topik_dosen td ON td.id = ta.topik_dosen_id AND td.deleted_at IS NULL
            LEFT JOIN dosen d ON d.id = ta.dosen_pembimbing_id AND d.deleted_at IS NULL
            WHERE ta.id = ?
              AND ta.deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $detail = $this->hydrateRow($row);
        $detail['nama_prodi'] = (string) ($row['nama_prodi'] ?? '-');
        $detail['sub_judul'] = (string) ($row['sub_judul'] ?? '');
        $detail['topik_judul'] = (string) ($row['topik_judul'] ?? '');
        $detail['dosen_pembimbing_id'] = !empty($row['dosen_pembimbing_id']) ? (string) $row['dosen_pembimbing_id'] : '';
        $detail['draft_proposal_url'] = $this->buildDraftUrl($row['draft_proposal'] ?? null);

        // Ambil informasi jadwal sempro jika ada
        $detail['jadwal'] = null;
        if (!empty($row['jadwal_aktif_id'])) {
            $jStmt = $this->db->prepare('
                SELECT j.*, l.gedung, l.ruangan, l.jenis_pelaksanaan, l.link
                FROM jadwal j
                LEFT JOIN lokasi l ON l.id = j.lokasi_id AND l.deleted_at IS NULL
                WHERE j.id = ?
                LIMIT 1
            ');
            $jStmt->execute([$row['jadwal_aktif_id']]);
            $detail['jadwal'] = $jStmt->fetch(PDO::FETCH_ASSOC) ?: null;
        }

        // Ambil anggota kelompok jika ada
        $detail['anggota_kelompok'] = [];
        if (!empty($row['kelompok_id'])) {
            $mStmt = $this->db->prepare('
                SELECT m.id AS mahasiswa_id,
                       m.nama_lengkap AS nama,
                       m.nim,
                       ta.id AS tugas_akhir_id,
                       ta.status AS status_ta
                FROM mahasiswa m
                LEFT JOIN tugas_akhir ta ON ta.mahasiswa_id = m.id AND ta.deleted_at IS NULL
                WHERE m.kelompok_id = ?
                  AND m.deleted_at IS NULL
                ORDER BY m.nama_lengkap ASC
            ');
            $mStmt->execute([$row['kelompok_id']]);
            $detail['anggota_kelompok'] = $mStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        // Ambil log histori sempro
        $lStmt = $this->db->prepare("
            SELECT l.*, u.email AS actor_email
            FROM log_tugas_akhir l
            LEFT JOIN users u ON u.id = l.user_id
            WHERE l.tugas_akhir_id = ?
              AND l.tipe = 'sempro'
            ORDER BY l.created_at DESC
            LIMIT 20
        ");
        $lStmt->execute([$id]);
        $detail['logs'] = $lStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // Stage form default
        $detail['form_stage'] = $this->mapToFormStage(
            (string) $row['status_ta'],
            $detail['status_persetujuan_dosen']
        );

        return $detail;
    }

    /**
     * Daftar tugas akhir yang tersedia untuk ditambahkan ke pendaftaran sempro oleh admin.
     */
    public function getEligibleTugasAkhirOptions(?string $includeId = null): array
    {
        $sql = "
            SELECT ta.id,
                   ta.judul,
                   ta.status,
                   m.nama_lengkap AS mahasiswa_nama,
                   m.nim,
                   m.kelompok_id,
                   tak.tahun AS tahun_akademik_tahun,
                   tak.semester AS tahun_akademik_semester,
                   d.nama_lengkap AS dosen_nama,
                   d.gelar_depan,
                   d.gelar_belakang
            FROM tugas_akhir ta
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = ta.tahun_akademik_id AND tak.deleted_at IS NULL
            LEFT JOIN dosen d ON d.id = ta.dosen_pembimbing_id AND d.deleted_at IS NULL
            WHERE ta.deleted_at IS NULL
              AND (
                  ta.status IN ('pengajuan_judul', 'bimbingan_proposal', 'pengajuan_seminar', 'seminar_proposal')
        ";
        $params = [];
        if ($includeId !== null && Uuid::isValid($includeId)) {
            $sql .= ' OR ta.id = ?';
            $params[] = $includeId;
        }
        $sql .= ') ORDER BY m.nama_lengkap ASC, ta.created_at DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($rows as &$row) {
            $row['dosen_label'] = $this->formatDosenName($row['dosen_nama'] ?? null, $row['gelar_depan'] ?? null, $row['gelar_belakang'] ?? null);
            $sem = !empty($row['tahun_akademik_semester']) ? ' ' . ucfirst((string) $row['tahun_akademik_semester']) : '';
            $row['tahun_akademik_label'] = trim((string) ($row['tahun_akademik_tahun'] ?? '-') . $sem);
        }
        unset($row);

        return $rows;
    }

    /**
     * Daftar dosen aktif untuk pilihan pembimbing pada form admin.
     */
    public function getDosenOptions(): array
    {
        $stmt = $this->db->query('
            SELECT d.id,
                   d.nama_lengkap,
                   d.gelar_depan,
                   d.gelar_belakang,
                   d.nidn,
                   COALESCE(ay.kuota_bimbingan_dosen, 0) AS kuota_bimbingan,
                   COUNT(DISTINCT ta.mahasiswa_id) AS bimbingan_terpakai
            FROM dosen d
            LEFT JOIN (
                SELECT id, kuota_bimbingan_dosen
                FROM tahun_akademik
                WHERE is_active = TRUE AND deleted_at IS NULL
                ORDER BY tahun DESC
                LIMIT 1
            ) ay ON TRUE
            LEFT JOIN tugas_akhir ta
                ON ta.dosen_pembimbing_id = d.id
                AND ta.tahun_akademik_id = ay.id
                AND ta.deleted_at IS NULL
                AND ta.status NOT IN (\'lulus\', \'tidak_lulus\')
            WHERE d.deleted_at IS NULL
            GROUP BY d.id, d.nama_lengkap, d.gelar_depan, d.gelar_belakang, d.nidn, ay.kuota_bimbingan_dosen
            ORDER BY d.nama_lengkap ASC
        ');
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($rows as &$row) {
            $row['label'] = $this->formatDosenName($row['nama_lengkap'] ?? null, $row['gelar_depan'] ?? null, $row['gelar_belakang'] ?? null);
        }
        unset($row);

        return $rows;
    }

    /**
     * Tambah / daftarkan tugas akhir ke proses pendaftaran seminar proposal oleh admin.
     *
     * @return array{id: string, old_s3_keys: array<int, string>}
     */
    public function createRegistration(array $data, string $userId): array
    {
        $taId = (string) ($data['tugas_akhir_id'] ?? '');
        if (!Uuid::isValid($taId) || !Uuid::isValid($userId)) {
            throw new RuntimeException('Data tugas akhir atau pengguna tidak valid.');
        }

        return $this->applyRegistrationChange($taId, $data, $userId, true);
    }

    /**
     * Perbarui data pendaftaran seminar proposal oleh admin.
     *
     * @return array{id: string, old_s3_keys: array<int, string>}
     */
    public function updateRegistration(string $taId, array $data, string $userId): array
    {
        if (!Uuid::isValid($taId) || !Uuid::isValid($userId)) {
            throw new RuntimeException('ID pendaftaran tidak valid.');
        }

        return $this->applyRegistrationChange($taId, $data, $userId, false);
    }

    /**
     * Menghapus pendaftaran seminar proposal (mengembalikan status ke bimbingan_proposal
     * dan membersihkan draft jika tidak memiliki jadwal/penilaian seminar).
     *
     * @return array{old_s3_keys: array<int, string>}
     */
    public function deleteRegistration(string $taId, string $userId): array
    {
        if (!Uuid::isValid($taId) || !Uuid::isValid($userId)) {
            throw new RuntimeException('ID pendaftaran tidak valid.');
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare('
                SELECT id, status, draft_proposal
                FROM tugas_akhir
                WHERE id = ? AND deleted_at IS NULL
                FOR UPDATE
            ');
            $stmt->execute([$taId]);
            $ta = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$ta) {
                throw new RuntimeException('Data pendaftaran tidak ditemukan.');
            }

            if (in_array((string) $ta['status'], ['revisi_proposal', 'bimbingan_skripsi', 'sidang_skripsi', 'revisi_skripsi', 'lulus'], true)) {
                throw new RuntimeException('Pendaftaran yang sudah melewati tahap seminar proposal tidak dapat dihapus.');
            }

            $jStmt = $this->db->prepare("
                SELECT 1
                FROM jadwal
                WHERE tugas_akhir_id = ?
                  AND type = 'sempro'
                  AND deleted_at IS NULL
                LIMIT 1
            ");
            $jStmt->execute([$taId]);
            if ($jStmt->fetchColumn()) {
                throw new RuntimeException('Pendaftaran yang sudah memiliki jadwal seminar proposal tidak dapat dihapus.');
            }

            $oldDraft = !empty($ta['draft_proposal']) ? (string) $ta['draft_proposal'] : null;
            $oldStatus = (string) $ta['status'];

            $upd = $this->db->prepare("
                UPDATE tugas_akhir
                SET status = 'bimbingan_proposal',
                    draft_proposal = NULL,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $upd->execute([$taId]);

            $logStmt = $this->db->prepare("
                INSERT INTO log_tugas_akhir (
                    id, tugas_akhir_id, user_id, tipe, aktivitas,
                    status_lama, status_baru, keterangan, created_at
                ) VALUES (?, ?, ?, 'sempro', 'Pendaftaran Seminar Proposal dihapus oleh admin', ?, 'bimbingan_proposal', ?, CURRENT_TIMESTAMP)
            ");
            $logStmt->execute([
                Uuid::uuid4()->toString(),
                $taId,
                $userId,
                $oldStatus,
                'Admin menghapus data pendaftaran seminar proposal.',
            ]);

            AuditTrailModel::log('DELETE', 'pendaftaran_sempro', [
                'id'     => $taId,
                'status' => 'bimbingan_proposal',
            ], [
                'id'             => $taId,
                'status'         => $oldStatus,
                'draft_proposal' => $oldDraft,
            ], $userId, $this->db);

            $oldKeysToDelete = [];
            if ($oldDraft !== null) {
                $refStmt = $this->db->prepare('SELECT COUNT(*) FROM tugas_akhir WHERE draft_proposal = ? AND deleted_at IS NULL');
                $refStmt->execute([$oldDraft]);
                if (((int) $refStmt->fetchColumn()) === 0) {
                    $oldKeysToDelete[] = $oldDraft;
                }
            }

            if (!$hasOuterTx) {
                $this->db->commit();
            }

            return ['old_s3_keys' => $oldKeysToDelete];
        } catch (\Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function applyRegistrationChange(string $taId, array $data, string $userId, bool $isCreate): array
    {
        $stage = (string) ($data['stage'] ?? 'menunggu_verifikasi');
        if (!in_array($stage, self::STAGES, true)) {
            throw new RuntimeException('Status tahapan pendaftaran tidak valid.');
        }

        $newDosenId = isset($data['dosen_pembimbing_id']) && Uuid::isValid((string) $data['dosen_pembimbing_id'])
            ? (string) $data['dosen_pembimbing_id']
            : null;
        $newS3Key = isset($data['s3_key']) && trim((string) $data['s3_key']) !== ''
            ? trim((string) $data['s3_key'])
            : null;
        $hapusDraft = !empty($data['hapus_draft']);
        $applyToGroup = !empty($data['apply_to_group']);
        $catatan = trim((string) ($data['catatan'] ?? ''));

        $targetStatus = match ($stage) {
            'menunggu_pembimbing', 'disetujui_pembimbing' => 'pengajuan_seminar',
            'siap_dijadwalkan'                           => 'seminar_proposal',
            default                                      => 'bimbingan_proposal',
        };

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $primaryStmt = $this->db->prepare('
                SELECT ta.id, ta.mahasiswa_id, ta.status, ta.dosen_pembimbing_id, ta.draft_proposal, m.kelompok_id
                FROM tugas_akhir ta
                JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
                WHERE ta.id = ? AND ta.deleted_at IS NULL
                FOR UPDATE OF ta
            ');
            $primaryStmt->execute([$taId]);
            $primary = $primaryStmt->fetch(PDO::FETCH_ASSOC);

            if (!$primary) {
                throw new RuntimeException('Data tugas akhir tidak ditemukan.');
            }

            if ($isCreate && in_array((string) $primary['status'], ['seminar_proposal', 'revisi_proposal', 'bimbingan_skripsi', 'sidang_skripsi', 'revisi_skripsi', 'lulus'], true)) {
                throw new RuntimeException('Mahasiswa sudah terdaftar pada tahap seminar proposal atau tahap selanjutnya.');
            }

            if (in_array((string) $primary['status'], ['revisi_proposal', 'bimbingan_skripsi', 'sidang_skripsi', 'revisi_skripsi', 'lulus'], true)) {
                throw new RuntimeException('Tugas akhir yang sudah melewati tahap seminar proposal tidak dapat diubah melalui modul ini.');
            }

            $targets = [$primary];
            if ($applyToGroup && !empty($primary['kelompok_id'])) {
                $groupStmt = $this->db->prepare("
                    SELECT ta.id, ta.mahasiswa_id, ta.status, ta.dosen_pembimbing_id, ta.draft_proposal, m.kelompok_id
                    FROM tugas_akhir ta
                    JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
                    WHERE m.kelompok_id = ?
                      AND ta.id <> ?
                      AND ta.deleted_at IS NULL
                      AND ta.status IN ('pengajuan_judul', 'bimbingan_proposal', 'pengajuan_seminar', 'seminar_proposal')
                    FOR UPDATE OF ta
                ");
                $groupStmt->execute([$primary['kelompok_id'], $taId]);
                $groupRows = $groupStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
                $targets = array_merge($targets, $groupRows);
            }

            $oldKeysCandidate = [];
            $updStmt = $this->db->prepare('
                UPDATE tugas_akhir
                SET status = ?,
                    dosen_pembimbing_id = ?,
                    draft_proposal = ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ');

            $softDelAllPembimbing = $this->db->prepare('
                UPDATE pembimbing
                SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                WHERE mahasiswa_id = ? AND deleted_at IS NULL
            ');

            $softDelDiffPembimbing = $this->db->prepare('
                UPDATE pembimbing
                SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                WHERE mahasiswa_id = ? AND dosen_id != ? AND deleted_at IS NULL
            ');

            $insPembimbing = $this->db->prepare('
                INSERT INTO pembimbing (id, dosen_id, mahasiswa_id, created_at)
                SELECT ?, ?, ?, CURRENT_TIMESTAMP
                WHERE NOT EXISTS (
                    SELECT 1 FROM pembimbing WHERE dosen_id = ? AND mahasiswa_id = ? AND deleted_at IS NULL
                )
            ');

            $logStmt = $this->db->prepare("
                INSERT INTO log_tugas_akhir (
                    id, tugas_akhir_id, user_id, tipe, aktivitas,
                    status_lama, status_baru, keterangan, created_at
                ) VALUES (?, ?, ?, 'sempro', ?, ?, ?, ?, CURRENT_TIMESTAMP)
            ");

            foreach ($targets as $target) {
                $curTaId = (string) $target['id'];
                $oldStatus = (string) $target['status'];
                $oldDosen = !empty($target['dosen_pembimbing_id']) ? (string) $target['dosen_pembimbing_id'] : null;
                $oldDraft = !empty($target['draft_proposal']) ? (string) $target['draft_proposal'] : null;

                // Cek jadwal sempro aktif
                $jStmt = $this->db->prepare("
                    SELECT 1 FROM jadwal
                    WHERE tugas_akhir_id = ? AND type = 'sempro' AND status = TRUE AND deleted_at IS NULL
                    LIMIT 1
                ");
                $jStmt->execute([$curTaId]);
                if ($jStmt->fetchColumn() && $targetStatus !== 'seminar_proposal') {
                    throw new RuntimeException('Mahasiswa sudah memiliki jadwal seminar proposal aktif sehingga status tidak dapat diturunkan.');
                }

                $finalDosen = $newDosenId ?? $oldDosen;
                if ($targetStatus !== 'bimbingan_proposal' && $finalDosen === null) {
                    throw new RuntimeException('Dosen pembimbing wajib ditetapkan sebelum memajukan status pendaftaran seminar.');
                }

                $finalDraft = $oldDraft;
                if ($hapusDraft && $newS3Key === null) {
                    $finalDraft = null;
                    if ($oldDraft !== null) {
                        $oldKeysCandidate[] = $oldDraft;
                    }
                }
                if ($newS3Key !== null) {
                    $finalDraft = $newS3Key;
                    if ($oldDraft !== null && $oldDraft !== $newS3Key) {
                        $oldKeysCandidate[] = $oldDraft;
                    }
                }

                $updStmt->execute([$targetStatus, $finalDosen, $finalDraft, $curTaId]);

                $curMahasiswaId = (string) $target['mahasiswa_id'];
                if ($finalDosen === null) {
                    $softDelAllPembimbing->execute([$curMahasiswaId]);
                } else {
                    $softDelDiffPembimbing->execute([$curMahasiswaId, $finalDosen]);
                    $insPembimbing->execute([Uuid::uuid4()->toString(), $finalDosen, $curMahasiswaId, $finalDosen, $curMahasiswaId]);
                }

                if ($newS3Key !== null) {
                    $logStmt->execute([
                        Uuid::uuid4()->toString(),
                        $curTaId,
                        $userId,
                        'Unggah draft proposal',
                        $oldStatus,
                        $targetStatus,
                        'Admin mengunggah/memperbarui draft proposal seminar ke S3.',
                    ]);
                }

                $notePrefix = $catatan !== '' ? $catatan : ($isCreate ? 'Pendaftaran seminar proposal dibuat oleh admin.' : 'Pendaftaran seminar proposal diperbarui oleh admin.');

                if ($stage === 'menunggu_pembimbing') {
                    $logStmt->execute([
                        Uuid::uuid4()->toString(),
                        $curTaId,
                        $userId,
                        'Pengajuan Mau Seminar Proposal',
                        $oldStatus,
                        $targetStatus,
                        $notePrefix,
                    ]);
                } elseif ($stage === 'disetujui_pembimbing') {
                    $logStmt->execute([
                        Uuid::uuid4()->toString(),
                        $curTaId,
                        $userId,
                        'Pengajuan seminar disetujui pembimbing',
                        $oldStatus,
                        $targetStatus,
                        $notePrefix,
                    ]);
                } elseif ($stage === 'siap_dijadwalkan') {
                    $logStmt->execute([
                        Uuid::uuid4()->toString(),
                        $curTaId,
                        $userId,
                        'Pengajuan seminar disetujui pembimbing',
                        $oldStatus,
                        $targetStatus,
                        'Verifikasi pembimbing dicatat oleh admin.',
                    ]);
                    $logStmt->execute([
                        Uuid::uuid4()->toString(),
                        $curTaId,
                        $userId,
                        'Pendaftaran Seminar Proposal',
                        $oldStatus,
                        $targetStatus,
                        $notePrefix,
                    ]);
                } else {
                    $logStmt->execute([
                        Uuid::uuid4()->toString(),
                        $curTaId,
                        $userId,
                        'Pendaftaran Seminar Proposal dicatat admin (menunggu verifikasi)',
                        $oldStatus,
                        $targetStatus,
                        $notePrefix,
                    ]);
                }

                AuditTrailModel::log($isCreate ? 'CREATE' : 'UPDATE', 'pendaftaran_sempro', [
                    'id'                  => $curTaId,
                    'status'              => $targetStatus,
                    'dosen_pembimbing_id' => $finalDosen,
                    'draft_proposal'      => $finalDraft,
                    'stage'               => $stage,
                ], [
                    'id'                  => $curTaId,
                    'status'              => $oldStatus,
                    'dosen_pembimbing_id' => $oldDosen,
                    'draft_proposal'      => $oldDraft,
                ], $userId, $this->db);
            }

            $keysToDelete = [];
            $refStmt = $this->db->prepare('SELECT COUNT(*) FROM tugas_akhir WHERE draft_proposal = ? AND deleted_at IS NULL');
            foreach (array_unique($oldKeysCandidate) as $candidate) {
                $refStmt->execute([$candidate]);
                if (((int) $refStmt->fetchColumn()) === 0) {
                    $keysToDelete[] = $candidate;
                }
            }

            if (!$hasOuterTx) {
                $this->db->commit();
            }

            return [
                'id'          => $taId,
                'old_s3_keys' => $keysToDelete,
            ];
        } catch (\Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function hydrateRow(array $row): array
    {
        $taId = (string) $row['id'];
        $taStatus = (string) $row['status_ta'];
        $tahunId = (string) ($row['tahun_akademik_id'] ?? '');
        $kelompokId = !empty($row['kelompok_id']) ? (string) $row['kelompok_id'] : null;

        $jumlahBimbingan = $tahunId !== ''
            ? $this->countAcceptedSemproBimbingan($taId, $tahunId)
            : 0;

        $rejection = $tahunId !== ''
            ? $this->getRejectionHistory($taId, $tahunId, $taStatus)
            : ['count' => 0, 'advisor_count' => 0, 'examiner_count' => 0, 'last_at' => null, 'examiner_last_at' => null];

        $jumlahPenolakan = $rejection['count'];
        $minBimbingan = (int) ($rejection['min_bimbingan'] ?? (3 + $jumlahPenolakan));
        $bimbinganCukup = ($jumlahBimbingan >= $minBimbingan);

        $draftKey = !empty($row['draft_proposal']) ? (string) $row['draft_proposal'] : null;
        $draftTersedia = ($draftKey !== null);
        $draftTerbaru = $this->isDraftLatest($taId, $draftKey, $rejection['last_at'], $row['updated_at'] ?? null);

        $statusPersetujuanDosen = $this->resolveApprovalStatus($taId, $taStatus, $rejection['examiner_last_at']);

        $anggotaCount = 0;
        if ($kelompokId !== null) {
            $cStmt = $this->db->prepare('SELECT COUNT(*) FROM mahasiswa WHERE kelompok_id = ? AND id <> ? AND deleted_at IS NULL');
            $cStmt->execute([$kelompokId, $row['mahasiswa_id']]);
            $anggotaCount = (int) $cStmt->fetchColumn();
        }

        $hasActiveJadwal = !empty($row['jadwal_aktif_id']);

        if ($hasActiveJadwal || in_array($taStatus, ['revisi_proposal', 'bimbingan_skripsi', 'sidang_skripsi', 'revisi_skripsi', 'lulus'], true)) {
            $displayStatus = 'Jadwal Ditentukan';
        } elseif ($taStatus === 'seminar_proposal') {
            $displayStatus = 'Siap Dijadwalkan';
        } elseif ($taStatus === 'pengajuan_seminar' && $statusPersetujuanDosen === 'disetujui' && $bimbinganCukup && $draftTersedia && $draftTerbaru) {
            $displayStatus = 'Belum Daftar Sempro';
        } else {
            $displayStatus = 'Menunggu Verifikasi';
        }

        $bimbinganText = $bimbinganCukup
            ? "{$jumlahBimbingan}/{$minBimbingan} kali (terverifikasi)"
            : "{$jumlahBimbingan}/{$minBimbingan} kali (belum cukup)";

        $persetujuanText = match ($statusPersetujuanDosen) {
            'disetujui' => 'Disetujui',
            'menunggu'  => 'Menunggu Pembimbing',
            'ditolak'   => 'Ditolak Pembimbing',
            default     => 'Belum Diajukan',
        };

        $sem = !empty($row['tahun_akademik_semester']) ? ' ' . ucfirst((string) $row['tahun_akademik_semester']) : '';
        $tahunAkademikLabel = !empty($row['tahun_akademik_tahun'])
            ? trim((string) $row['tahun_akademik_tahun'] . $sem)
            : '-';

        $pembimbingLabel = $this->formatDosenName(
            $row['dosen_nama'] ?? null,
            $row['gelar_depan'] ?? null,
            $row['gelar_belakang'] ?? null
        );

        return [
            'id'                       => $taId,
            'mahasiswa_id'             => (string) $row['mahasiswa_id'],
            'nama'                     => (string) $row['nama'],
            'nim'                      => (string) $row['nim'],
            'kelompok_id'              => $kelompokId,
            'anggota'                  => $anggotaCount > 0 ? (string) $anggotaCount : '',
            'judul'                    => (string) ($row['judul'] ?? '-'),
            'pembimbing'               => $pembimbingLabel,
            'tahun_akademik'           => $tahunAkademikLabel,
            'bimbingan'                => $bimbinganText,
            'persetujuan'              => $persetujuanText,
            'status'                   => $displayStatus,
            'status_ta'                => $taStatus,
            'status_persetujuan_dosen' => $statusPersetujuanDosen,
            'jumlah_bimbingan'         => $jumlahBimbingan,
            'min_bimbingan'            => $minBimbingan,
            'bimbingan_cukup'          => $bimbinganCukup,
            'jumlah_penolakan'         => $jumlahPenolakan,
            'jumlah_penolakan_dosen'   => $rejection['advisor_count'],
            'jumlah_penolakan_penguji' => $rejection['examiner_count'],
            'draft_proposal'           => $draftKey,
            'draft_tersedia'           => $draftTersedia,
            'draft_terbaru'            => $draftTerbaru,
            'has_active_jadwal'        => $hasActiveJadwal,
            'sort_time'                => (string) ($row['updated_at'] ?? $row['created_at'] ?? ''),
        ];
    }

    private function countAcceptedSemproBimbingan(string $tugasAkhirId, string $tahunAkademikId): int
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM bimbingan
            WHERE tugas_akhir_id = ?
              AND tahun_akademik_id = ?
              AND tipe = 'sempro'
              AND status = 'diterima'
              AND deleted_at IS NULL
        ");
        $stmt->execute([$tugasAkhirId, $tahunAkademikId]);

        return (int) $stmt->fetchColumn();
    }

    private function isAfterTimestamp(string $later, string $earlier): bool
    {
        try {
            return new \DateTimeImmutable($later) > new \DateTimeImmutable($earlier);
        } catch (\Throwable $e) {
            return strtotime($later) > strtotime($earlier);
        }
    }

    private function getRejectionHistory(string $tugasAkhirId, string $tahunAkademikId, string $currentStatus): array
    {
        $advisorStmt = $this->db->prepare("
            SELECT COUNT(*) AS cnt, MAX(created_at) AS last_at
            FROM log_tugas_akhir
            WHERE tugas_akhir_id = ?
              AND tipe = 'sempro'
              AND (
                  aktivitas ILIKE '%ditolak pembimbing%'
                  OR (status_lama = 'pengajuan_seminar' AND status_baru = 'bimbingan_proposal')
              )
        ");
        $advisorStmt->execute([$tugasAkhirId]);
        $advisorRow = $advisorStmt->fetch(PDO::FETCH_ASSOC);
        $advisorCount = (int) ($advisorRow['cnt'] ?? 0);
        $advisorLastAt = !empty($advisorRow['last_at']) ? (string) $advisorRow['last_at'] : null;

        $logStmt = $this->db->prepare("
            SELECT COUNT(*) AS cnt, MAX(created_at) AS last_at
            FROM log_tugas_akhir
            WHERE tugas_akhir_id = ?
              AND tipe = 'sempro'
              AND (
                  (status_lama = 'seminar_proposal' AND status_baru IN ('bimbingan_proposal', 'tidak_lulus'))
                  OR aktivitas ILIKE '%ditolak penguji%'
                  OR aktivitas ILIKE '%tidak diterima%'
              )
        ");
        $logStmt->execute([$tugasAkhirId]);
        $logRow = $logStmt->fetch(PDO::FETCH_ASSOC);
        $logCount = (int) ($logRow['cnt'] ?? 0);
        $logLastAt = !empty($logRow['last_at']) ? (string) $logRow['last_at'] : null;

        $jadwalSql = "
            SELECT COUNT(*) AS cnt, MAX(created_at) AS last_at
            FROM jadwal
            WHERE tugas_akhir_id = ?
              AND tahun_akademik_id = ?
              AND type = 'sempro'
              AND deleted_at IS NULL
        ";
        if (!in_array($currentStatus, ['bimbingan_proposal', 'pengajuan_seminar'], true)) {
            $jadwalSql .= ' AND status = FALSE';
        }

        $jadwalStmt = $this->db->prepare($jadwalSql);
        $jadwalStmt->execute([$tugasAkhirId, $tahunAkademikId]);
        $jadwalRow = $jadwalStmt->fetch(PDO::FETCH_ASSOC);
        $jadwalCount = (int) ($jadwalRow['cnt'] ?? 0);
        $jadwalLastAt = !empty($jadwalRow['last_at']) ? (string) $jadwalRow['last_at'] : null;

        $examinerCount = max($logCount, $jadwalCount);
        $examinerLastAt = $logLastAt;
        if ($jadwalLastAt !== null && ($examinerLastAt === null || $this->isAfterTimestamp($jadwalLastAt, $examinerLastAt))) {
            $examinerLastAt = $jadwalLastAt;
        }

        $lastAt = $advisorLastAt;
        if ($examinerLastAt !== null && ($lastAt === null || $this->isAfterTimestamp($examinerLastAt, $lastAt))) {
            $lastAt = $examinerLastAt;
        }

        $examinerMinBimbingan = 0;
        if ($examinerCount > 0 && $examinerLastAt !== null) {
            $latestRejStmt = $this->db->prepare("
                SELECT keterangan, created_at
                FROM log_tugas_akhir
                WHERE tugas_akhir_id = ?
                  AND tipe = 'sempro'
                  AND (
                      (status_lama = 'seminar_proposal' AND status_baru IN ('bimbingan_proposal', 'tidak_lulus'))
                      OR aktivitas ILIKE '%ditolak penguji%'
                      OR aktivitas ILIKE '%tidak diterima%'
                  )
                ORDER BY created_at DESC
                LIMIT 1
            ");
            $latestRejStmt->execute([$tugasAkhirId]);
            $latestRej = $latestRejStmt->fetch(PDO::FETCH_ASSOC);
            if ($latestRej) {
                $decoded = json_decode((string) ($latestRej['keterangan'] ?? ''), true);
                if (is_array($decoded) && isset($decoded['min_bimbingan_baru']) && (int) $decoded['min_bimbingan_baru'] > 0) {
                    $examinerMinBimbingan = (int) $decoded['min_bimbingan_baru'];
                } else {
                    $beforeStmt = $this->db->prepare("
                        SELECT COUNT(*)
                        FROM bimbingan
                        WHERE tugas_akhir_id = ?
                          AND tahun_akademik_id = ?
                          AND tipe = 'sempro'
                          AND status = 'diterima'
                          AND deleted_at IS NULL
                          AND COALESCE(updated_at, created_at) <= ?
                    ");
                    $beforeStmt->execute([$tugasAkhirId, $tahunAkademikId, (string) $latestRej['created_at']]);
                    $examinerMinBimbingan = ((int) $beforeStmt->fetchColumn()) + 1;
                }
            }

            if ($examinerMinBimbingan > 0) {
                $advAfterStmt = $this->db->prepare("
                    SELECT COUNT(*)
                    FROM log_tugas_akhir
                    WHERE tugas_akhir_id = ?
                      AND tipe = 'sempro'
                      AND created_at > ?
                      AND (
                          aktivitas ILIKE '%ditolak pembimbing%'
                          OR (status_lama = 'pengajuan_seminar' AND status_baru = 'bimbingan_proposal')
                      )
                ");
                $advAfterStmt->execute([$tugasAkhirId, $examinerLastAt]);
                $examinerMinBimbingan += (int) $advAfterStmt->fetchColumn();
            }
        }

        $minBimbingan = max(3 + $advisorCount + $examinerCount, $examinerMinBimbingan);

        return [
            'count'            => $advisorCount + $examinerCount,
            'advisor_count'    => $advisorCount,
            'examiner_count'   => $examinerCount,
            'last_at'          => $lastAt,
            'examiner_last_at' => $examinerLastAt,
            'min_bimbingan'    => $minBimbingan,
        ];
    }

    private function isDraftLatest(string $tugasAkhirId, ?string $draftKey, ?string $lastRejectionAt, ?string $taUpdatedAt): bool
    {
        if ($draftKey === null || trim($draftKey) === '') {
            return false;
        }

        if ($lastRejectionAt === null) {
            return true;
        }

        $uploadStmt = $this->db->prepare("
            SELECT MAX(created_at)
            FROM log_tugas_akhir
            WHERE tugas_akhir_id = ?
              AND tipe = 'sempro'
              AND aktivitas = 'Unggah draft proposal'
        ");
        $uploadStmt->execute([$tugasAkhirId]);
        $lastUploadAt = $uploadStmt->fetchColumn();

        if ($lastUploadAt !== false && $lastUploadAt !== null) {
            return $this->isAfterTimestamp((string) $lastUploadAt, $lastRejectionAt);
        }

        if ($taUpdatedAt !== null) {
            return $this->isAfterTimestamp($taUpdatedAt, $lastRejectionAt);
        }

        return false;
    }

    private function resolveApprovalStatus(string $tugasAkhirId, string $taStatus, ?string $lastExaminerRejectionAt): string
    {
        if (in_array($taStatus, ['seminar_proposal', 'revisi_proposal', 'bimbingan_skripsi', 'sidang_skripsi', 'revisi_skripsi', 'lulus'], true)) {
            return 'disetujui';
        }

        $params = [$tugasAkhirId];
        $sql = "
            SELECT aktivitas, status_lama, status_baru
            FROM log_tugas_akhir
            WHERE tugas_akhir_id = ?
              AND tipe = 'sempro'
        ";
        if ($lastExaminerRejectionAt !== null) {
            $sql .= ' AND created_at > ?';
            $params[] = $lastExaminerRejectionAt;
        }
        $sql .= ' ORDER BY created_at DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $latestDecision = null;
        foreach ($logs as $log) {
            $aktivitas = strtolower((string) $log['aktivitas']);
            if ($aktivitas === 'pengajuan mau seminar proposal') {
                break;
            }
            if ((string) $log['status_lama'] === 'seminar_proposal' && in_array((string) $log['status_baru'], ['bimbingan_proposal', 'tidak_lulus'], true)) {
                break;
            }
            if (str_contains($aktivitas, 'ditolak penguji') || str_contains($aktivitas, 'tidak diterima')) {
                break;
            }
            if (str_contains($aktivitas, 'pembimbing') && (str_contains($aktivitas, 'disetujui') || str_contains($aktivitas, 'setuju'))) {
                $latestDecision = 'disetujui';
                break;
            }
            if (str_contains($aktivitas, 'pembimbing') && str_contains($aktivitas, 'ditolak')) {
                $latestDecision = 'ditolak';
                break;
            }
            if ((string) $log['status_lama'] === 'pengajuan_seminar' && (string) $log['status_baru'] === 'bimbingan_proposal') {
                $latestDecision = 'ditolak';
                break;
            }
        }

        if ($taStatus === 'pengajuan_seminar') {
            return $latestDecision ?? 'menunggu';
        }

        return $latestDecision === 'ditolak' ? 'ditolak' : 'belum_diajukan';
    }

    private function mapToFormStage(string $taStatus, string $approvalStatus): string
    {
        if ($taStatus === 'seminar_proposal') {
            return 'siap_dijadwalkan';
        }
        if ($taStatus === 'pengajuan_seminar') {
            return $approvalStatus === 'disetujui' ? 'disetujui_pembimbing' : 'menunggu_pembimbing';
        }

        return 'menunggu_verifikasi';
    }

    private function formatDosenName(?string $nama, ?string $depan, ?string $belakang): string
    {
        if ($nama === null || trim($nama) === '') {
            return '-';
        }

        return trim(
            (!empty($depan) ? $depan . ' ' : '')
            . $nama
            . (!empty($belakang) ? ', ' . $belakang : '')
        );
    }

    private function buildDraftUrl(?string $key): ?string
    {
        if ($key === null || trim($key) === '') {
            return null;
        }

        $cleanKey = trim($key);
        if (str_starts_with($cleanKey, 'http://') || str_starts_with($cleanKey, 'https://')) {
            return $cleanKey;
        }

        try {
            return S3::getPresignedUrl($cleanKey);
        } catch (\Throwable $e) {
            error_log('AdminPendaftaranSemproModel::buildDraftUrl error: ' . $e->getMessage());
            return null;
        }
    }
}

