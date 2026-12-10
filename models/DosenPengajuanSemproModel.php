<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../core/S3.php';
require_once __DIR__ . '/LogTugasAkhirModel.php';

use Ramsey\Uuid\Uuid;

class DosenPengajuanSemproModel
{
    private PDO $db;

    /**
     * Menginisialisasi koneksi database untuk model pengajuan seminar proposal dosen.
     */
    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Ambil ID dosen dari user_id yang sedang login.
     */
    public function dosenIdForUser(string $userId): ?string
    {
        if (!Uuid::isValid($userId)) {
            return null;
        }

        $stmt = $this->db->prepare('
            SELECT id
            FROM dosen
            WHERE user_id = ? AND deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? (string) $row['id'] : null;
    }

    /**
     * Ambil daftar pengajuan seminar proposal dari mahasiswa yang dibimbing oleh dosen.
     */
    public function getRequestsForDosen(string $dosenId, array $filters = []): array
    {
        if (!Uuid::isValid($dosenId)) {
            return [];
        }

        $sql = "
            SELECT ta.id,
                   ta.mahasiswa_id,
                   ta.tahun_akademik_id,
                   ta.judul,
                   ta.status AS status_ta,
                   ta.draft_proposal,
                   ta.draft_proposal_updated_at,
                   ta.sempro_approval_status,
                   ta.sempro_approval_note,
                   ta.sempro_registered_at,
                   ta.sempro_rejection_count,
                   ta.sempro_last_rejected_at,
                   ta.created_at,
                   ta.updated_at,
                   m.nim,
                   m.nama_lengkap AS nama,
                   m.kelompok_id,
                   tak.tahun AS tahun_akademik_tahun,
                   tak.semester AS tahun_akademik_semester,
                   td.judul AS topik_judul,
                   COALESCE(ta.updated_at, ta.created_at) AS submitted_at
            FROM tugas_akhir ta
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = ta.tahun_akademik_id AND tak.deleted_at IS NULL
            LEFT JOIN topik_dosen td ON td.id = ta.topik_dosen_id AND td.deleted_at IS NULL
            WHERE ta.deleted_at IS NULL
              AND (
                  ta.dosen_pembimbing_id = ?
                  OR (
                      ta.dosen_pembimbing_id IS NULL
                      AND EXISTS (
                          SELECT 1
                          FROM pembimbing p
                          WHERE p.mahasiswa_id = ta.mahasiswa_id
                            AND p.dosen_id = ?
                            AND p.deleted_at IS NULL
                      )
                  )
              )
              AND (
                  ta.status = 'pengajuan_seminar'
                  OR ta.sempro_approval_status <> 'belum_diajukan'
                  OR ta.sempro_registered_at IS NOT NULL
                  OR EXISTS (
                      SELECT 1
                      FROM jadwal j2
                      WHERE j2.tugas_akhir_id = ta.id
                        AND j2.type = 'sempro'
                        AND j2.deleted_at IS NULL
                  )
              )
        ";

        $params = [$dosenId, $dosenId];

        $namaFilter = trim((string) ($filters['nama'] ?? ''));
        if ($namaFilter !== '') {
            $sql .= ' AND (m.nama_lengkap ILIKE ? OR m.nim ILIKE ? OR ta.judul ILIKE ?)';
            $like = '%' . $namaFilter . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql .= ' ORDER BY COALESCE(ta.updated_at, ta.created_at) DESC, m.nama_lengkap ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $statusFilter = trim((string) ($filters['status'] ?? ''));
        $preloaded = $this->preloadRequestRelations($rows);
        $enriched = [];

        foreach ($rows as $row) {
            $item = $this->hydrateRequest($row, $preloaded);
            if ($statusFilter !== '' && $item['status_key'] !== $statusFilter) {
                continue;
            }
            $enriched[] = $item;
        }

        // Prioritaskan pengajuan yang menunggu tinjauan pembimbing di bagian atas
        $priority = [
            'menunggu'  => 0,
            'ulang'     => 1,
            'disetujui' => 2,
            'ditolak'   => 3,
            'terdaftar' => 4,
            'belum'     => 5,
        ];

        usort($enriched, static function (array $a, array $b) use ($priority): int {
            $pa = $priority[$a['status_key']] ?? 99;
            $pb = $priority[$b['status_key']] ?? 99;
            if ($pa !== $pb) {
                return $pa <=> $pb;
            }

            return strcmp((string) ($b['sort_time'] ?? ''), (string) ($a['sort_time'] ?? ''));
        });

        return $enriched;
    }

    /**
     * Ambil detail satu pengajuan seminar proposal milik mahasiswa bimbingan.
     */
    public function getRequestDetail(string $tugasAkhirId, string $dosenId): ?array
    {
        if (!Uuid::isValid($tugasAkhirId) || !Uuid::isValid($dosenId)) {
            return null;
        }

        $stmt = $this->db->prepare("
            SELECT ta.id,
                   ta.mahasiswa_id,
                   ta.tahun_akademik_id,
                   ta.judul,
                   ta.sub_judul,
                   ta.status AS status_ta,
                   ta.draft_proposal,
                   ta.draft_proposal_updated_at,
                   ta.sempro_approval_status,
                   ta.sempro_approval_note,
                   ta.sempro_registered_at,
                   ta.sempro_rejection_count,
                   ta.sempro_last_rejected_at,
                   ta.created_at,
                   ta.updated_at,
                   m.nim,
                   m.nama_lengkap AS nama,
                   m.kelompok_id,
                   tak.tahun AS tahun_akademik_tahun,
                   tak.semester AS tahun_akademik_semester,
                   td.judul AS topik_judul,
                   COALESCE(ta.updated_at, ta.created_at) AS submitted_at
            FROM tugas_akhir ta
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = ta.tahun_akademik_id AND tak.deleted_at IS NULL
            LEFT JOIN topik_dosen td ON td.id = ta.topik_dosen_id AND td.deleted_at IS NULL
            WHERE ta.id = ?
              AND ta.deleted_at IS NULL
              AND (
                  ta.dosen_pembimbing_id = ?
                  OR (
                      ta.dosen_pembimbing_id IS NULL
                      AND EXISTS (
                          SELECT 1
                          FROM pembimbing p
                          WHERE p.mahasiswa_id = ta.mahasiswa_id
                            AND p.dosen_id = ?
                            AND p.deleted_at IS NULL
                      )
                  )
              )
            LIMIT 1
        ");
        $stmt->execute([$tugasAkhirId, $dosenId, $dosenId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $detail = $this->hydrateRequest($row);
        $detail['draft_proposal_url'] = $this->buildDraftUrl($row['draft_proposal'] ?? null);
        $detail['anggota_kelompok'] = [];

        if (!empty($row['kelompok_id'])) {
            $memberStmt = $this->db->prepare('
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
            $memberStmt->execute([$row['kelompok_id']]);
            $detail['anggota_kelompok'] = $memberStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        return $detail;
    }

    /**
     * Menyetujui pengajuan "Pengajuan Mau Seminar Proposal" dari mahasiswa bimbingan.
     * Status tetap `pengajuan_seminar` dengan log persetujuan pembimbing agar mahasiswa
     * dapat melanjutkan pendaftaran jadwal seminar proposal.
     */
    public function approveSubmission(string $tugasAkhirId, string $dosenId, string $userId, ?string $catatan = null): bool
    {
        if (!Uuid::isValid($tugasAkhirId) || !Uuid::isValid($dosenId) || !Uuid::isValid($userId)) {
            return false;
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $ta = $this->lockMentoredTugasAkhir($tugasAkhirId, $dosenId);
            if ($ta === null) {
                throw new RuntimeException('Pengajuan mahasiswa bimbingan tidak ditemukan.');
            }

            if ((string) $ta['status'] !== 'pengajuan_seminar') {
                throw new RuntimeException('Pengajuan tidak berada pada status menunggu persetujuan pembimbing.');
            }

            $tahunId = (string) $ta['tahun_akademik_id'];
            $rejection = $this->getRejectionHistory(
                $tugasAkhirId,
                $tahunId,
                (string) $ta['status'],
                (int) ($ta['sempro_rejection_count'] ?? 0),
                !empty($ta['sempro_last_rejected_at']) ? (string) $ta['sempro_last_rejected_at'] : null
            );
            $jumlahPenolakan = $rejection['count'];
            $lastRejectionAt = $rejection['last_at'];
            $lastExaminerRejectionAt = $rejection['examiner_last_at'];
            $minBimbingan = (int) ($rejection['min_bimbingan'] ?? (3 + $jumlahPenolakan));
            $jumlahBimbingan = $this->countAcceptedSemproBimbingan($tugasAkhirId, $tahunId);

            if ($jumlahBimbingan < $minBimbingan) {
                throw new RuntimeException("Jumlah bimbingan mahasiswa belum memenuhi syarat minimum ({$jumlahBimbingan}/{$minBimbingan} kali).");
            }

            $draftKey = !empty($ta['draft_proposal']) ? (string) $ta['draft_proposal'] : null;
            $draftUpdatedAt = !empty($ta['draft_proposal_updated_at']) ? (string) $ta['draft_proposal_updated_at'] : null;
            if ($jumlahPenolakan > 0 && !$this->isDraftLatest($draftKey, $lastRejectionAt, $draftUpdatedAt, $ta['updated_at'] ?? null)) {
                throw new RuntimeException('Mahasiswa memiliki riwayat penolakan sebelumnya sehingga wajib mengunggah draft proposal terbaru terlebih dahulu.');
            }

            $decisionInfo = $this->resolveDecisionInfo(
                (string) $ta['status'],
                $ta['sempro_approval_status'] ?? null,
                $ta['sempro_approval_note'] ?? null,
                $ta['updated_at'] ?? null,
                $lastExaminerRejectionAt
            );
            if ($decisionInfo['status_key'] !== 'menunggu') {
                throw new RuntimeException('Pengajuan ini sudah ditinjau sebelumnya.');
            }

            $note = trim((string) $catatan);
            $upd = $this->db->prepare("
                UPDATE tugas_akhir
                SET sempro_approval_status = 'disetujui',
                    sempro_approval_note = ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $upd->execute([$note !== '' ? $note : null, $tugasAkhirId]);

            $logMessage = $note !== ''
                ? $note
                : 'Dosen pembimbing menyetujui pengajuan seminar proposal.';

            $dosenInfo = LogTugasAkhirModel::getDosenById($this->db, $dosenId);
            $taCtx = LogTugasAkhirModel::getTugasAkhirContext($this->db, $tugasAkhirId);
            $dosenNama = (string) ($dosenInfo['nama_lengkap'] ?? 'Dosen Pembimbing');
            $mhsNama = (string) ($taCtx['mahasiswa_nama'] ?? 'Mahasiswa');
            $recipients = !empty($taCtx['mahasiswa_user_id'])
                ? [['user_id' => (string) $taCtx['mahasiswa_user_id'], 'role' => 'mahasiswa', 'url' => '/mahasiswa/sempro/pendaftaran']]
                : [];
            LogTugasAkhirModel::notify(
                $this->db,
                $tugasAkhirId,
                $userId,
                'sempro',
                "{$dosenNama} menyetujui persetujuan pendaftaran sempro {$mhsNama}",
                'pengajuan_seminar',
                'pengajuan_seminar',
                $recipients,
                $logMessage
            );

            if (!$hasOuterTx) {
                $this->db->commit();
            }

            return true;
        } catch (\Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Menolak pengajuan mau Seminar Proposal dari mahasiswa bimbingan.
     * Status dikembalikan ke `bimbingan_proposal`; tindak lanjut dilakukan di luar sistem
     * dan mahasiswa dapat mengajukan ulang setelah siap.
     */
    public function rejectSubmission(string $tugasAkhirId, string $dosenId, string $userId, string $catatan): bool
    {
        if (!Uuid::isValid($tugasAkhirId) || !Uuid::isValid($dosenId) || !Uuid::isValid($userId)) {
            return false;
        }

        $note = trim($catatan);
        if ($note === '') {
            throw new RuntimeException('Catatan penolakan wajib diisi.');
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $ta = $this->lockMentoredTugasAkhir($tugasAkhirId, $dosenId);
            if ($ta === null) {
                throw new RuntimeException('Pengajuan mahasiswa bimbingan tidak ditemukan.');
            }

            if ((string) $ta['status'] !== 'pengajuan_seminar') {
                throw new RuntimeException('Pengajuan tidak berada pada status menunggu persetujuan pembimbing.');
            }

            $tahunId = (string) $ta['tahun_akademik_id'];
            $rejection = $this->getRejectionHistory(
                $tugasAkhirId,
                $tahunId,
                (string) $ta['status'],
                (int) ($ta['sempro_rejection_count'] ?? 0),
                !empty($ta['sempro_last_rejected_at']) ? (string) $ta['sempro_last_rejected_at'] : null
            );
            $decisionInfo = $this->resolveDecisionInfo(
                (string) $ta['status'],
                $ta['sempro_approval_status'] ?? null,
                $ta['sempro_approval_note'] ?? null,
                $ta['updated_at'] ?? null,
                $rejection['examiner_last_at']
            );

            if ($decisionInfo['status_key'] !== 'menunggu') {
                throw new RuntimeException('Pengajuan ini sudah ditinjau sebelumnya.');
            }

            $upd = $this->db->prepare("
                UPDATE tugas_akhir
                SET status = 'bimbingan_proposal',
                    sempro_approval_status = 'ditolak',
                    sempro_approval_note = ?,
                    sempro_rejection_count = sempro_rejection_count + 1,
                    sempro_last_rejected_at = CURRENT_TIMESTAMP,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $upd->execute([$note, $tugasAkhirId]);

            $dosenInfo = LogTugasAkhirModel::getDosenById($this->db, $dosenId);
            $taCtx = LogTugasAkhirModel::getTugasAkhirContext($this->db, $tugasAkhirId);
            $dosenNama = (string) ($dosenInfo['nama_lengkap'] ?? 'Dosen Pembimbing');
            $mhsNama = (string) ($taCtx['mahasiswa_nama'] ?? 'Mahasiswa');
            $recipients = !empty($taCtx['mahasiswa_user_id'])
                ? [['user_id' => (string) $taCtx['mahasiswa_user_id'], 'role' => 'mahasiswa', 'url' => '/mahasiswa/sempro/pendaftaran']]
                : [];
            LogTugasAkhirModel::notify(
                $this->db,
                $tugasAkhirId,
                $userId,
                'sempro',
                "{$dosenNama} menolak persetujuan pendaftaran sempro {$mhsNama}",
                'pengajuan_seminar',
                'bimbingan_proposal',
                $recipients,
                $note
            );

            if (!$hasOuterTx) {
                $this->db->commit();
            }

            return true;
        } catch (\Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function lockMentoredTugasAkhir(string $tugasAkhirId, string $dosenId): ?array
    {
        $stmt = $this->db->prepare('
            SELECT ta.id, ta.mahasiswa_id, ta.tahun_akademik_id, ta.status, ta.draft_proposal, ta.draft_proposal_updated_at, ta.updated_at,
                   ta.sempro_approval_status, ta.sempro_approval_note, ta.sempro_registered_at,
                   ta.sempro_rejection_count, ta.sempro_last_rejected_at
            FROM tugas_akhir ta
            WHERE ta.id = ?
              AND ta.deleted_at IS NULL
              AND (
                  ta.dosen_pembimbing_id = ?
                  OR (
                      ta.dosen_pembimbing_id IS NULL
                      AND EXISTS (
                          SELECT 1
                          FROM pembimbing p
                          WHERE p.mahasiswa_id = ta.mahasiswa_id
                            AND p.dosen_id = ?
                            AND p.deleted_at IS NULL
                      )
                  )
              )
            FOR UPDATE OF ta
        ');
        $stmt->execute([$tugasAkhirId, $dosenId, $dosenId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /** Muat relasi bimbingan dan jadwal ditolak secara batch untuk daftar pengajuan. */
    private function preloadRequestRelations(array $rows): array
    {
        $bimbinganCounts = [];
        $rejectedJadwals = [];

        $taIds = [];
        foreach ($rows as $row) {
            $taId = trim((string) ($row['id'] ?? ''));
            if ($taId !== '') {
                $taIds[$taId] = $taId;
            }
        }

        if (!empty($taIds)) {
            $taList = array_values($taIds);
            $placeholders = implode(', ', array_fill(0, count($taList), '?'));

            $bimStmt = $this->db->prepare("
                SELECT tugas_akhir_id, tahun_akademik_id, COUNT(*) AS total
                FROM bimbingan
                WHERE tugas_akhir_id IN ({$placeholders})
                  AND tipe = 'sempro'
                  AND status = 'diterima'
                  AND deleted_at IS NULL
                GROUP BY tugas_akhir_id, tahun_akademik_id
            ");
            $bimStmt->execute($taList);
            foreach ($bimStmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $bRow) {
                $key = (string) ($bRow['tugas_akhir_id'] ?? '') . '|' . (string) ($bRow['tahun_akademik_id'] ?? '');
                $bimbinganCounts[$key] = (int) ($bRow['total'] ?? 0);
            }

            $jStmt = $this->db->prepare("
                SELECT id, tugas_akhir_id, tahun_akademik_id, status, final_decision, needs_reschedule,
                       result_snapshot, session_closed, updated_at, created_at
                FROM jadwal
                WHERE tugas_akhir_id IN ({$placeholders})
                  AND type = 'sempro'
                  AND deleted_at IS NULL
                  AND (
                      final_decision = 'tidak_lulus'
                      OR needs_reschedule = TRUE
                      OR (status = FALSE AND final_decision IS NULL)
                  )
                ORDER BY COALESCE(session_closed, updated_at, created_at) DESC
            ");
            $jStmt->execute($taList);
            foreach ($jStmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $jRow) {
                $key = (string) ($jRow['tugas_akhir_id'] ?? '') . '|' . (string) ($jRow['tahun_akademik_id'] ?? '');
                $rejectedJadwals[$key][] = $jRow;
            }
        }

        return [
            'bimbingan_counts' => $bimbinganCounts,
            'rejected_jadwals' => $rejectedJadwals,
        ];
    }

    private function hydrateRequest(array $row, ?array $preloaded = null): array
    {
        $taId = (string) $row['id'];
        $taStatus = (string) $row['status_ta'];
        $tahunId = (string) ($row['tahun_akademik_id'] ?? '');

        if ($tahunId !== '') {
            if ($preloaded !== null) {
                $jumlahBimbingan = (int) ($preloaded['bimbingan_counts']["{$taId}|{$tahunId}"] ?? 0);
                $rawJadwals = $preloaded['rejected_jadwals']["{$taId}|{$tahunId}"] ?? [];
                $preloadedRejectedJadwals = [];
                foreach ($rawJadwals as $jRow) {
                    $fd = $jRow['final_decision'] ?? null;
                    $nr = filter_var($jRow['needs_reschedule'] ?? false, FILTER_VALIDATE_BOOLEAN);
                    $st = filter_var($jRow['status'] ?? false, FILTER_VALIDATE_BOOLEAN);
                    if (
                        $fd === 'tidak_lulus'
                        || $nr
                        || (!$st && $fd === null && in_array($taStatus, ['bimbingan_proposal', 'pengajuan_seminar', 'seminar_proposal'], true))
                    ) {
                        $preloadedRejectedJadwals[] = $jRow;
                    }
                }
            } else {
                $jumlahBimbingan = $this->countAcceptedSemproBimbingan($taId, $tahunId);
                $preloadedRejectedJadwals = null;
            }

            $rejection = $this->getRejectionHistory(
                $taId,
                $tahunId,
                $taStatus,
                (int) ($row['sempro_rejection_count'] ?? 0),
                !empty($row['sempro_last_rejected_at']) ? (string) $row['sempro_last_rejected_at'] : null,
                $preloadedRejectedJadwals
            );
        } else {
            $jumlahBimbingan = 0;
            $rejection = ['count' => 0, 'advisor_count' => 0, 'examiner_count' => 0, 'last_at' => null, 'examiner_last_at' => null];
        }

        $jumlahPenolakan = $rejection['count'];
        $jumlahPenolakanDosen = $rejection['advisor_count'];
        $jumlahPenolakanPenguji = $rejection['examiner_count'];
        $lastRejectionAt = $rejection['last_at'];
        $lastExaminerRejectionAt = $rejection['examiner_last_at'];
        $pernahDitolak = ($jumlahPenolakan > 0);
        $pernahDitolakDosen = ($jumlahPenolakanDosen > 0);
        $pernahDitolakPenguji = ($jumlahPenolakanPenguji > 0);
        $minBimbingan = (int) ($rejection['min_bimbingan'] ?? (3 + $jumlahPenolakan));
        $bimbinganCukup = ($jumlahBimbingan >= $minBimbingan);

        $draftKey = !empty($row['draft_proposal']) ? (string) $row['draft_proposal'] : null;
        $draftTersedia = ($draftKey !== null);
        $draftTerbaru = $this->isDraftLatest(
            $draftKey,
            $lastRejectionAt,
            !empty($row['draft_proposal_updated_at']) ? (string) $row['draft_proposal_updated_at'] : null,
            !empty($row['updated_at']) ? (string) $row['updated_at'] : null
        );

        $decisionInfo = $this->resolveDecisionInfo(
            $taStatus,
            $row['sempro_approval_status'] ?? null,
            $row['sempro_approval_note'] ?? null,
            $row['updated_at'] ?? null,
            $lastExaminerRejectionAt
        );

        if ($pernahDitolak) {
            $historiSeminar = "Pernah ditolak {$jumlahPenolakan}x ({$jumlahPenolakanDosen}x dosen pembimbing, {$jumlahPenolakanPenguji}x penguji) · syarat bimbingan menjadi {$minBimbingan}x, wajib draft terbaru & pengajuan ulang";
        } else {
            $historiSeminar = 'Belum pernah ditolak (pembimbing maupun penguji)';
        }

        $tahunAkademikLabel = '-';
        if (!empty($row['tahun_akademik_tahun'])) {
            $semester = !empty($row['tahun_akademik_semester']) ? ' ' . ucfirst((string) $row['tahun_akademik_semester']) : '';
            $tahunAkademikLabel = trim((string) $row['tahun_akademik_tahun'] . $semester);
        }

        $submittedRaw = $row['submitted_at'] ?? ($row['updated_at'] ?? $row['created_at']);
        $tanggalLabel = '-';
        if (!empty($submittedRaw)) {
            $ts = strtotime((string) $submittedRaw);
            $tanggalLabel = $ts ? date('d M Y', $ts) : '-';
        }

        return [
            'id'                     => $taId,
            'mahasiswa_id'           => (string) $row['mahasiswa_id'],
            'nama'                   => (string) $row['nama'],
            'nim'                    => (string) $row['nim'],
            'kelompok_id'            => !empty($row['kelompok_id']) ? (string) $row['kelompok_id'] : null,
            'judul'                  => (string) ($row['judul'] ?? '-'),
            'sub_judul'              => (string) ($row['sub_judul'] ?? ''),
            'topik_judul'            => (string) ($row['topik_judul'] ?? ''),
            'tahun_akademik'         => $tahunAkademikLabel,
            'tanggal'                => $tanggalLabel,
            'sort_time'              => (string) ($submittedRaw ?? ''),
            'status_ta'              => $taStatus,
            'status'                 => $decisionInfo['status_label'],
            'status_key'             => $decisionInfo['status_key'],
            'catatan_keputusan'      => $decisionInfo['catatan'],
            'tanggal_keputusan'      => $decisionInfo['decided_at'],
            'jumlah_bimbingan'       => $jumlahBimbingan,
            'min_bimbingan'          => $minBimbingan,
            'bimbingan_cukup'        => $bimbinganCukup,
            'jumlah_penolakan'         => $jumlahPenolakan,
            'jumlah_penolakan_dosen'   => $jumlahPenolakanDosen,
            'jumlah_penolakan_penguji' => $jumlahPenolakanPenguji,
            'pernah_ditolak'           => $pernahDitolak,
            'pernah_ditolak_dosen'     => $pernahDitolakDosen,
            'pernah_ditolak_penguji'   => $pernahDitolakPenguji,
            'histori_seminar'          => $historiSeminar,
            'draft_proposal'           => $draftKey,
            'draft_tersedia'           => $draftTersedia,
            'draft_terbaru'            => $draftTerbaru,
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

    private function getRejectionHistory(
        string $tugasAkhirId,
        string $tahunAkademikId,
        string $currentStatus,
        ?int $advisorCount = null,
        ?string $taLastRejectedAt = null,
        ?array $preloadedRejectedJadwals = null
    ): array {
        if ($advisorCount === null) {
            $taStmt = $this->db->prepare('
                SELECT COALESCE(sempro_rejection_count, 0) AS sempro_rejection_count,
                       sempro_last_rejected_at
                FROM tugas_akhir
                WHERE id = ? AND deleted_at IS NULL
                LIMIT 1
            ');
            $taStmt->execute([$tugasAkhirId]);
            $taRow = $taStmt->fetch(PDO::FETCH_ASSOC) ?: [];
            $advisorCount = max(0, (int) ($taRow['sempro_rejection_count'] ?? 0));
            $taLastRejectedAt = !empty($taRow['sempro_last_rejected_at']) ? (string) $taRow['sempro_last_rejected_at'] : null;
        } else {
            $advisorCount = max(0, $advisorCount);
        }

        if ($preloadedRejectedJadwals !== null) {
            $rejectedJadwals = $preloadedRejectedJadwals;
        } else {
            $jadwalStmt = $this->db->prepare("
                SELECT id, result_snapshot, session_closed, updated_at, created_at
                FROM jadwal
                WHERE tugas_akhir_id = ?
                  AND tahun_akademik_id = ?
                  AND type = 'sempro'
                  AND deleted_at IS NULL
                  AND (
                      final_decision = 'tidak_lulus'
                      OR needs_reschedule = TRUE
                      OR (
                          status = FALSE
                          AND final_decision IS NULL
                          AND ? IN ('bimbingan_proposal', 'pengajuan_seminar', 'seminar_proposal')
                      )
                  )
                ORDER BY COALESCE(session_closed, updated_at, created_at) DESC
            ");
            $jadwalStmt->execute([$tugasAkhirId, $tahunAkademikId, $currentStatus]);
            $rejectedJadwals = $jadwalStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        $examinerCount = count($rejectedJadwals);
        $examinerLastAt = null;
        if ($examinerCount > 0) {
            $latestJadwal = $rejectedJadwals[0];
            $examinerLastAt = (string) ($latestJadwal['session_closed'] ?? $latestJadwal['updated_at'] ?? $latestJadwal['created_at'] ?? '');
            if ($examinerLastAt === '') {
                $examinerLastAt = null;
            }
        }

        $lastAt = $taLastRejectedAt;
        if ($examinerLastAt !== null && ($lastAt === null || $this->isAfterTimestamp($examinerLastAt, $lastAt))) {
            $lastAt = $examinerLastAt;
        }

        $examinerMinBimbingan = 0;
        if ($examinerCount > 0 && $examinerLastAt !== null) {
            $latestJadwal = $rejectedJadwals[0];
            $decoded = json_decode((string) ($latestJadwal['result_snapshot'] ?? ''), true);
            $advisorRejectionsBefore = null;
            if (is_array($decoded)) {
                if (isset($decoded['min_bimbingan_baru']) && (int) $decoded['min_bimbingan_baru'] > 0) {
                    $examinerMinBimbingan = (int) $decoded['min_bimbingan_baru'];
                }
                if (array_key_exists('advisor_rejections_before', $decoded) && $decoded['advisor_rejections_before'] !== null) {
                    $advisorRejectionsBefore = max(0, (int) $decoded['advisor_rejections_before']);
                }
            }

            if ($examinerMinBimbingan === 0) {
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
                $beforeStmt->execute([$tugasAkhirId, $tahunAkademikId, $examinerLastAt]);
                $examinerMinBimbingan = ((int) $beforeStmt->fetchColumn()) + 1;
            }

            if ($examinerMinBimbingan > 0) {
                if ($advisorRejectionsBefore !== null) {
                    $advAfter = max(0, $advisorCount - $advisorRejectionsBefore);
                } elseif ($advisorCount > 0 && $taLastRejectedAt !== null && $this->isAfterTimestamp($taLastRejectedAt, $examinerLastAt)) {
                    $advAfter = 1;
                } else {
                    $advAfter = 0;
                }
                $examinerMinBimbingan += $advAfter;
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

    private function isDraftLatest(?string $draftKey, ?string $lastRejectionAt, ?string $draftUpdatedAt, ?string $taUpdatedAt): bool
    {
        if ($draftKey === null || trim($draftKey) === '') {
            return false;
        }

        if ($lastRejectionAt === null) {
            return true;
        }

        if ($draftUpdatedAt !== null && trim($draftUpdatedAt) !== '') {
            return $this->isAfterTimestamp($draftUpdatedAt, $lastRejectionAt);
        }

        if ($taUpdatedAt !== null && trim($taUpdatedAt) !== '') {
            return $this->isAfterTimestamp($taUpdatedAt, $lastRejectionAt);
        }

        return false;
    }

    private function resolveDecisionInfo(
        string $taStatus,
        ?string $semproApprovalStatus,
        ?string $semproApprovalNote,
        ?string $taUpdatedAt,
        ?string $lastExaminerRejectionAt
    ): array {
        if (in_array($taStatus, ['seminar_proposal', 'revisi_proposal', 'bimbingan_skripsi', 'sidang_skripsi', 'revisi_skripsi', 'lulus'], true)) {
            return [
                'status_key'   => 'terdaftar',
                'status_label' => 'Disetujui',
                'catatan'      => $semproApprovalNote,
                'decided_at'   => $taUpdatedAt,
            ];
        }

        $approval = trim((string) ($semproApprovalStatus ?? 'belum_diajukan'));
        if (!in_array($approval, ['belum_diajukan', 'menunggu', 'disetujui', 'ditolak'], true)) {
            $approval = 'belum_diajukan';
        }

        if ($taStatus === 'pengajuan_seminar') {
            if ($approval === 'disetujui') {
                return [
                    'status_key'   => 'disetujui',
                    'status_label' => 'Disetujui',
                    'catatan'      => $semproApprovalNote,
                    'decided_at'   => $taUpdatedAt,
                ];
            }
            if ($approval === 'ditolak') {
                return [
                    'status_key'   => 'ditolak',
                    'status_label' => 'Ditolak Pembimbing',
                    'catatan'      => $semproApprovalNote,
                    'decided_at'   => $taUpdatedAt,
                ];
            }
            return [
                'status_key'   => 'menunggu',
                'status_label' => 'Menunggu Tinjauan',
                'catatan'      => null,
                'decided_at'   => null,
            ];
        }

        if ($approval === 'ditolak') {
            return [
                'status_key'   => 'ditolak',
                'status_label' => 'Ditolak Pembimbing',
                'catatan'      => $semproApprovalNote,
                'decided_at'   => $taUpdatedAt,
            ];
        }

        if ($lastExaminerRejectionAt !== null) {
            return [
                'status_key'   => 'ulang',
                'status_label' => 'Perlu Pengajuan Ulang',
                'catatan'      => null,
                'decided_at'   => null,
            ];
        }

        return [
            'status_key'   => 'belum',
            'status_label' => 'Belum Diajukan',
            'catatan'      => null,
            'decided_at'   => null,
        ];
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
            error_log('DosenPengajuanSemproModel::buildDraftUrl error: ' . $e->getMessage());
            return null;
        }
    }
}

