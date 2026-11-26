<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AuditTrailModel.php';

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

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function countAll(?string $search = null): int
    {
        [$where, $params] = $this->buildWhere($search);
        $stmt = $this->db->prepare('
            SELECT COUNT(*)
            FROM tugas_akhir ta
            LEFT JOIN mahasiswa m ON m.id = ta.mahasiswa_id
            LEFT JOIN topik_dosen td ON td.id = ta.topik_dosen_id
            WHERE ta.deleted_at IS NULL ' . $where
        );
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getPaginated(?string $search = null, int $page = 1, int $perPage = 10): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;
        [$where, $params] = $this->buildWhere($search);

        $stmt = $this->db->prepare('
            SELECT ta.id, ta.judul, ta.type, ta.status, ta.created_at,
                   m.nama_lengkap AS mahasiswa_nama, m.nim,
                   td.judul AS topik_dosen_judul,
                   th.tahun, th.semester
            FROM tugas_akhir ta
            LEFT JOIN mahasiswa m ON m.id = ta.mahasiswa_id
            LEFT JOIN topik_dosen td ON td.id = ta.topik_dosen_id
            LEFT JOIN tahun_akademik th ON th.id = ta.tahun_akademik_id
            WHERE ta.deleted_at IS NULL ' . $where . '
            ORDER BY ta.created_at DESC, ta.judul ASC
            LIMIT ' . $perPage . ' OFFSET ' . $offset
        );
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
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

    public function getById(string $id): ?array
    {
        if (!Uuid::isValid($id)) return null;
        $stmt = $this->db->prepare('
            SELECT ta.id, ta.mahasiswa_id, ta.topik_dosen_id, ta.judul, ta.type,
                   ta.dosen_pembimbing_id, ta.tahun_akademik_id, ta.status,
                   ta.sub_judul, ta.abstrak,
                   ta.sumber_referensi::TEXT AS sumber_referensi_json,
                   ta.created_at, ta.updated_at,
                   m.nama_lengkap AS mahasiswa_nama, m.nim,
                   td.judul AS topik_dosen_judul,
                   d.nama_lengkap AS pembimbing_nama,
                   th.tahun, th.semester
            FROM tugas_akhir ta
            LEFT JOIN mahasiswa m ON m.id = ta.mahasiswa_id
            LEFT JOIN topik_dosen td ON td.id = ta.topik_dosen_id
            LEFT JOIN dosen d ON d.id = ta.dosen_pembimbing_id
            LEFT JOIN tahun_akademik th ON th.id = ta.tahun_akademik_id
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
        return $row;
    }

    public function getMahasiswaOptions(): array
    {
        return $this->db->query('
            SELECT m.id, m.nim, m.nama_lengkap
            FROM mahasiswa m
            JOIN users u ON u.id = m.user_id AND u.deleted_at IS NULL
            WHERE m.deleted_at IS NULL
            ORDER BY m.nama_lengkap
        ')->fetchAll(PDO::FETCH_ASSOC);
    }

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

    public function getDosenOptions(): array
    {
        return $this->db->query('
            SELECT d.id, d.nama_lengkap, d.nip, d.nidn
            FROM dosen d
            JOIN users u ON u.id = d.user_id AND u.deleted_at IS NULL
            WHERE d.deleted_at IS NULL
            ORDER BY d.nama_lengkap
        ')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTahunAkademikOptions(): array
    {
        return $this->db->query('
            SELECT id, tahun, semester
            FROM tahun_akademik
            WHERE deleted_at IS NULL
            ORDER BY tahun DESC, semester
        ')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function mahasiswaExists(string $id): bool
    {
        return $this->activeRecordExists('mahasiswa', $id);
    }

    public function topikExists(string $id): bool
    {
        return $this->activeRecordExists('topik_dosen', $id);
    }

    public function dosenExists(string $id): bool
    {
        return $this->activeRecordExists('dosen', $id);
    }

    public function tahunAkademikExists(string $id): bool
    {
        return $this->activeRecordExists('tahun_akademik', $id);
    }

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
            $stmt = $this->db->prepare('SELECT 1 FROM mahasiswa m JOIN users u ON u.id = m.user_id AND u.deleted_at IS NULL WHERE m.id = ? AND m.deleted_at IS NULL LIMIT 1');
        } elseif ($table === 'dosen') {
            $stmt = $this->db->prepare('SELECT 1 FROM dosen d JOIN users u ON u.id = d.user_id AND u.deleted_at IS NULL WHERE d.id = ? AND d.deleted_at IS NULL LIMIT 1');
        } else {
            $stmt = $this->db->prepare("SELECT 1 FROM {$table} WHERE id = ? AND deleted_at IS NULL LIMIT 1");
        }
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }

    public function create(array $data): string
    {
        if (($data['status'] ?? '') === 'pengajuan_judul') {
            $data['dosen_pembimbing_id'] = '';
        }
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

            AuditTrailModel::log('INSERT', 'tugas_akhir', ['id' => $id] + $data, [], null, $this->db);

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

    public function update(string $id, array $data, ?string $adminUserId = null): bool
    {
        $old = $this->getById($id);
        if ($old === null) return false;

        $oldStatus = (string) ($old['status'] ?? 'pengajuan_judul');
        $newStatus = (string) ($data['status'] ?? $oldStatus);
        if ($newStatus === 'pengajuan_judul') {
            $data['dosen_pembimbing_id'] = '';
        }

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

            AuditTrailModel::log('UPDATE', 'tugas_akhir', ['id' => $id] + $data, $old, $adminUserId, $this->db);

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
        if ($newStatus === 'pengajuan_judul') {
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
            $reopenRevSkripsi = $this->db->prepare('UPDATE revisi_skripsi SET status = FALSE WHERE tugas_akhir_id = ? AND status = TRUE');
            $reopenRevSkripsi->execute([$taId]);

            $delRevSkripsiDecisionLogs = $this->db->prepare("
                DELETE FROM log_tugas_akhir
                WHERE tugas_akhir_id = ? AND tipe = 'skripsi'
                  AND aktivitas IN ('Persetujuan Revisi Skripsi', 'Penolakan Revisi Skripsi')
            ");
            $delRevSkripsiDecisionLogs->execute([$taId]);
        }

        // 2. Jika berada di sidang_skripsi dari tahap sesudahnya -> buka ulang jadwal & bersihkan nilai/log hasil sidang skripsi
        if ($newStatus === 'sidang_skripsi' && $oldRank >= 6) {
            $this->softDeleteAssessmentScores($taId, 'skripsi');
            $reopenSkripsiJadwal = $this->db->prepare("
                UPDATE jadwal SET status = TRUE, updated_at = CURRENT_TIMESTAMP
                WHERE tugas_akhir_id = ? AND type = 'skripsi' AND deleted_at IS NULL
            ");
            $reopenSkripsiJadwal->execute([$taId]);
            $this->clearStageLogs($taId, 'skripsi', false);
        }

        // 3. Jika target berada sebelum sidang_skripsi (rank < 5) -> bersihkan jadwal, penguji, nilai, revisi, dan log pendaftaran/sidang skripsi
        if ($newRank < 5) {
            $this->softDeleteAssessmentScores($taId, 'skripsi');
            $this->softDeleteExaminers($taId, 'skripsi');
            $this->softDeleteSchedules($taId, 'skripsi');
            $delRevSkripsi = $this->db->prepare('DELETE FROM revisi_skripsi WHERE tugas_akhir_id = ?');
            $delRevSkripsi->execute([$taId]);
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
                  AND aktivitas IN ('Persetujuan Revisi Proposal', 'Penolakan Revisi Proposal')
            ");
            $delRevSemproDecisionLogs->execute([$taId]);
        }

        // 6. Jika target berada di seminar_proposal dari tahap sesudahnya -> buka ulang jadwal sempro & bersihkan nilai/log hasil sempro
        if ($newStatus === 'seminar_proposal' && $oldRank >= 3) {
            $this->softDeleteAssessmentScores($taId, 'sempro');
            $reopenSemproJadwal = $this->db->prepare("
                UPDATE jadwal SET status = TRUE, updated_at = CURRENT_TIMESTAMP
                WHERE tugas_akhir_id = ? AND type = 'sempro' AND deleted_at IS NULL
            ");
            $reopenSemproJadwal->execute([$taId]);
            $this->clearStageLogs($taId, 'sempro', false);
        }

        // 7. Jika target berada sebelum seminar_proposal (rank < 2) -> bersihkan jadwal, penguji, nilai, revisi, dan log pendaftaran/persetujuan sempro
        if ($newRank < 2) {
            $this->softDeleteAssessmentScores($taId, 'sempro');
            $this->softDeleteExaminers($taId, 'sempro');
            $this->softDeleteSchedules($taId, 'sempro');
            $delRevSempro = $this->db->prepare('DELETE FROM revisi_sempro WHERE tugas_akhir_id = ?');
            $delRevSempro->execute([$taId]);
            $this->clearStageLogs($taId, 'sempro', $newStatus !== 'pengajuan_seminar');
        }

        // 8. Jika target kembali ke pengajuan_judul -> soft-delete bimbingan sempro & kosongkan draft_proposal
        if ($newStatus === 'pengajuan_judul') {
            $softDelBimSempro = $this->db->prepare("
                UPDATE bimbingan SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                WHERE tugas_akhir_id = ? AND tipe = 'sempro' AND deleted_at IS NULL
            ");
            $softDelBimSempro->execute([$taId]);

            $clearDraft = $this->db->prepare('UPDATE tugas_akhir SET draft_proposal = NULL, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND draft_proposal IS NOT NULL');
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
            $approveRevSkripsi = $this->db->prepare('UPDATE revisi_skripsi SET status = TRUE WHERE tugas_akhir_id = ? AND status = FALSE');
            $approveRevSkripsi->execute([$taId]);
        }
        if ($newStatus === 'tidak_lulus') {
            $closeAllJadwal = $this->db->prepare('
                UPDATE jadwal SET status = FALSE, updated_at = CURRENT_TIMESTAMP
                WHERE tugas_akhir_id = ? AND status = TRUE AND deleted_at IS NULL
            ');
            $closeAllJadwal->execute([$taId]);
        }

        // 10. Jika Admin memajukan status melewati registrasi sempro/skripsi, pastikan log persetujuan & registrasi tercatat
        if ($adminUserId !== null && Uuid::isValid($adminUserId)) {
            $logStmt = $this->db->prepare('
                INSERT INTO log_tugas_akhir (
                    id, tugas_akhir_id, user_id, tipe, aktivitas,
                    status_lama, status_baru, keterangan, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
            ');

            if ($oldRank < 2 && $newRank >= 2 && $newRank !== 8) {
                $hasSemproReg = $this->db->prepare("SELECT 1 FROM log_tugas_akhir WHERE tugas_akhir_id = ? AND tipe = 'sempro' AND aktivitas = 'Pendaftaran Seminar Proposal' LIMIT 1");
                $hasSemproReg->execute([$taId]);
                if (!$hasSemproReg->fetchColumn()) {
                    $logStmt->execute([Uuid::uuid4()->toString(), $taId, $adminUserId, 'sempro', 'Pengajuan seminar disetujui pembimbing', $oldStatus, $newStatus, 'Persetujuan pembimbing dicatat otomatis oleh admin saat perubahan status.']);
                    $logStmt->execute([Uuid::uuid4()->toString(), $taId, $adminUserId, 'sempro', 'Pendaftaran Seminar Proposal', $oldStatus, $newStatus, 'Pendaftaran seminar proposal dicatat otomatis oleh admin saat perubahan status.']);
                }
            }

            if ($oldRank < 5 && $newRank >= 5 && $newRank !== 8) {
                $hasSkripsiReg = $this->db->prepare("SELECT 1 FROM log_tugas_akhir WHERE tugas_akhir_id = ? AND tipe = 'skripsi' AND aktivitas IN ('Pendaftaran Sidang Skripsi terkirim', 'Pendaftaran Sidang Skripsi dicatat admin') LIMIT 1");
                $hasSkripsiReg->execute([$taId]);
                if (!$hasSkripsiReg->fetchColumn()) {
                    $logStmt->execute([Uuid::uuid4()->toString(), $taId, $adminUserId, 'skripsi', 'Pengajuan sidang disetujui pembimbing', $oldStatus, $newStatus, 'Persetujuan pembimbing sidang dicatat otomatis oleh admin saat perubahan status.']);
                    $logStmt->execute([Uuid::uuid4()->toString(), $taId, $adminUserId, 'skripsi', 'Pendaftaran Sidang Skripsi dicatat admin', $oldStatus, $newStatus, 'Pendaftaran sidang skripsi dicatat otomatis oleh admin saat perubahan status.']);
                }
            }

            // Catat perubahan status admin pada log_tugas_akhir
            $logStmt->execute([
                Uuid::uuid4()->toString(),
                $taId,
                $adminUserId,
                'lainnya',
                'Status Tugas Akhir Diubah Admin',
                $oldStatus,
                $newStatus,
                "Admin mengubah status tugas akhir dari {$oldStatus} menjadi {$newStatus} beserta sinkronisasi data terkait.",
            ]);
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
        $activeGroupStatuses = $type === 'sempro'
            ? "('seminar_proposal')"
            : "('sidang_skripsi')";

        $otherActiveStmt = $this->db->prepare("
            SELECT ta_other.id
            FROM tugas_akhir ta_self
            JOIN mahasiswa m_self ON m_self.id = ta_self.mahasiswa_id AND m_self.deleted_at IS NULL
            JOIN mahasiswa m_other ON m_other.kelompok_id = m_self.kelompok_id AND m_other.deleted_at IS NULL
            JOIN tugas_akhir ta_other ON ta_other.mahasiswa_id = m_other.id AND ta_other.deleted_at IS NULL
            WHERE ta_self.id = ?
              AND m_self.kelompok_id IS NOT NULL
              AND ta_other.id <> ?
              AND ta_other.status IN {$activeGroupStatuses}
            ORDER BY ta_other.created_at ASC
            LIMIT 1
        ");
        $otherActiveStmt->execute([$taId, $taId]);
        $otherActiveTaId = $otherActiveStmt->fetchColumn();

        if ($otherActiveTaId !== false && Uuid::isValid((string) $otherActiveTaId)) {
            $reassign = $this->db->prepare('
                UPDATE jadwal
                SET tugas_akhir_id = ?, updated_at = CURRENT_TIMESTAMP
                WHERE tugas_akhir_id = ? AND type = ? AND deleted_at IS NULL
            ');
            $reassign->execute([(string) $otherActiveTaId, $taId, $type]);
            return;
        }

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
                      OR status_lama IN ('sidang_skripsi', 'revisi_skripsi', 'lulus')
                  )
            ");
        }
        $stmt->execute([$taId]);
    }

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

            $mahasiswaIds = !empty($old['mahasiswa_id']) ? [(string) $old['mahasiswa_id']] : [];

            // Cari kelompok yang terhubung dengan tugas_akhir ini
            $groupStmt = $this->db->prepare('SELECT id FROM kelompok WHERE tugas_akhir_id = ?');
            $groupStmt->execute([$id]);
            $groupIds = $groupStmt->fetchAll(PDO::FETCH_COLUMN);

            // Periksa juga apakah pemilik memiliki kelompok_id di tabel mahasiswa
            if (!empty($old['mahasiswa_id'])) {
                $mhsGroupStmt = $this->db->prepare('SELECT kelompok_id FROM mahasiswa WHERE id = ? AND kelompok_id IS NOT NULL');
                $mhsGroupStmt->execute([$old['mahasiswa_id']]);
                $mhsGroupId = $mhsGroupStmt->fetchColumn();
                if ($mhsGroupId && !in_array($mhsGroupId, $groupIds, true)) {
                    $groupIds[] = $mhsGroupId;
                }
            }

            if (!empty($groupIds)) {
                $gPlaceholders = implode(',', array_fill(0, count($groupIds), '?'));

                // Ambil semua mahasiswa anggota kelompok
                $memberStmt = $this->db->prepare("SELECT id FROM mahasiswa WHERE kelompok_id IN ($gPlaceholders)");
                $memberStmt->execute($groupIds);
                $memberIds = $memberStmt->fetchAll(PDO::FETCH_COLUMN);
                $mahasiswaIds = array_values(array_unique(array_merge($mahasiswaIds, $memberIds)));

                // Reset mahasiswa.kelompok_id = NULL
                $resetMhs = $this->db->prepare("UPDATE mahasiswa SET kelompok_id = NULL, updated_at = CURRENT_TIMESTAMP WHERE kelompok_id IN ($gPlaceholders)");
                $resetMhs->execute($groupIds);

                // Soft-delete kelompok
                $delGroup = $this->db->prepare("UPDATE kelompok SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id IN ($gPlaceholders) AND deleted_at IS NULL");
                $delGroup->execute($groupIds);
            } elseif (!empty($old['mahasiswa_id'])) {
                // Pastikan mahasiswa pemilik direset kelompok_id-nya
                $resetSingle = $this->db->prepare('UPDATE mahasiswa SET kelompok_id = NULL, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
                $resetSingle->execute([$old['mahasiswa_id']]);
            }

            // Bersihkan reservasi kuota_topik
            if (!empty($mahasiswaIds)) {
                $mPlaceholders = implode(',', array_fill(0, count($mahasiswaIds), '?'));
                $delQuota = $this->db->prepare("DELETE FROM kuota_topik WHERE mahasiswa_id IN ($mPlaceholders)");
                $delQuota->execute($mahasiswaIds);

                // Soft-delete baris pembimbing aktif untuk mahasiswa terkait
                $delPembimbing = $this->db->prepare("
                    UPDATE pembimbing
                    SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                    WHERE mahasiswa_id IN ($mPlaceholders) AND deleted_at IS NULL
                ");
                $delPembimbing->execute($mahasiswaIds);
            }

            // Soft-delete pembimbing_diajukan
            $delDiajukan = $this->db->prepare('
                UPDATE pembimbing_diajukan
                SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                WHERE tugas_akhir_id = ? AND deleted_at IS NULL
            ');
            $delDiajukan->execute([$id]);

            AuditTrailModel::log('DELETE', 'tugas_akhir', ['deleted_at' => date('Y-m-d H:i:s')], $old, null, $this->db);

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
