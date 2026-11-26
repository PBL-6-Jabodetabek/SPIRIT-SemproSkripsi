<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/S3.php';
require_once __DIR__ . '/AuditTrailModel.php';

use Ramsey\Uuid\Uuid;

class DosenPengajuanSemproModel
{
    private PDO $db;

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
                   ta.created_at,
                   ta.updated_at,
                   m.nim,
                   m.nama_lengkap AS nama,
                   m.kelas,
                   m.kelompok_id,
                   tak.tahun AS tahun_akademik_tahun,
                   tak.semester AS tahun_akademik_semester,
                   td.judul AS topik_judul,
                   (
                       SELECT MAX(l.created_at)
                       FROM log_tugas_akhir l
                       WHERE l.tugas_akhir_id = ta.id
                         AND l.tipe = 'sempro'
                         AND l.aktivitas = 'Pengajuan Mau Seminar Proposal'
                   ) AS submitted_at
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
                  OR EXISTS (
                      SELECT 1
                      FROM log_tugas_akhir l2
                      WHERE l2.tugas_akhir_id = ta.id
                        AND l2.tipe = 'sempro'
                        AND (
                            l2.aktivitas = 'Pengajuan Mau Seminar Proposal'
                            OR l2.aktivitas ILIKE '%pembimbing%'
                        )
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
        $enriched = [];

        foreach ($rows as $row) {
            $item = $this->hydrateRequest($row);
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
                   ta.created_at,
                   ta.updated_at,
                   m.nim,
                   m.nama_lengkap AS nama,
                   m.kelas,
                   m.kelompok_id,
                   tak.tahun AS tahun_akademik_tahun,
                   tak.semester AS tahun_akademik_semester,
                   td.judul AS topik_judul,
                   (
                       SELECT MAX(l.created_at)
                       FROM log_tugas_akhir l
                       WHERE l.tugas_akhir_id = ta.id
                         AND l.tipe = 'sempro'
                         AND l.aktivitas = 'Pengajuan Mau Seminar Proposal'
                   ) AS submitted_at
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
                       m.kelas,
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
            $rejection = $this->getRejectionHistory($tugasAkhirId, $tahunId, (string) $ta['status']);
            $jumlahPenolakan = $rejection['count'];
            $lastRejectionAt = $rejection['last_at'];
            $lastExaminerRejectionAt = $rejection['examiner_last_at'];
            $minBimbingan = (int) ($rejection['min_bimbingan'] ?? (3 + $jumlahPenolakan));
            $jumlahBimbingan = $this->countAcceptedSemproBimbingan($tugasAkhirId, $tahunId);

            if ($jumlahBimbingan < $minBimbingan) {
                throw new RuntimeException("Jumlah bimbingan mahasiswa belum memenuhi syarat minimum ({$jumlahBimbingan}/{$minBimbingan} kali).");
            }

            $draftKey = !empty($ta['draft_proposal']) ? (string) $ta['draft_proposal'] : null;
            if ($jumlahPenolakan > 0 && !$this->isDraftLatest($tugasAkhirId, $draftKey, $lastRejectionAt, $ta['updated_at'] ?? null)) {
                throw new RuntimeException('Mahasiswa memiliki riwayat penolakan sebelumnya sehingga wajib mengunggah draft proposal terbaru terlebih dahulu.');
            }

            $decisionInfo = $this->resolveDecisionInfo($tugasAkhirId, $tahunId, (string) $ta['status'], $lastExaminerRejectionAt);
            if ($decisionInfo['status_key'] !== 'menunggu') {
                throw new RuntimeException('Pengajuan ini sudah ditinjau sebelumnya.');
            }

            $upd = $this->db->prepare('
                UPDATE tugas_akhir
                SET updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ');
            $upd->execute([$tugasAkhirId]);

            $note = trim((string) $catatan);
            $logMessage = $note !== ''
                ? $note
                : 'Dosen pembimbing menyetujui pengajuan seminar proposal.';

            $logStmt = $this->db->prepare("
                INSERT INTO log_tugas_akhir (
                    id, tugas_akhir_id, user_id, tipe, aktivitas,
                    status_lama, status_baru, keterangan, created_at
                ) VALUES (?, ?, ?, 'sempro', 'Pengajuan seminar disetujui pembimbing', 'pengajuan_seminar', 'pengajuan_seminar', ?, CURRENT_TIMESTAMP)
            ");
            $logStmt->execute([
                Uuid::uuid4()->toString(),
                $tugasAkhirId,
                $userId,
                $logMessage,
            ]);

            AuditTrailModel::log('UPDATE', 'tugas_akhir', [
                'id'     => $tugasAkhirId,
                'status' => 'pengajuan_seminar',
                'keputusan_pembimbing' => 'disetujui',
            ], [
                'id'     => $tugasAkhirId,
                'status' => (string) $ta['status'],
            ], $userId, $this->db);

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
            $rejection = $this->getRejectionHistory($tugasAkhirId, $tahunId, (string) $ta['status']);
            $decisionInfo = $this->resolveDecisionInfo($tugasAkhirId, $tahunId, (string) $ta['status'], $rejection['examiner_last_at']);

            if ($decisionInfo['status_key'] !== 'menunggu') {
                throw new RuntimeException('Pengajuan ini sudah ditinjau sebelumnya.');
            }

            $upd = $this->db->prepare("
                UPDATE tugas_akhir
                SET status = 'bimbingan_proposal',
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $upd->execute([$tugasAkhirId]);

            $logStmt = $this->db->prepare("
                INSERT INTO log_tugas_akhir (
                    id, tugas_akhir_id, user_id, tipe, aktivitas,
                    status_lama, status_baru, keterangan, created_at
                ) VALUES (?, ?, ?, 'sempro', 'Pengajuan seminar ditolak pembimbing', 'pengajuan_seminar', 'bimbingan_proposal', ?, CURRENT_TIMESTAMP)
            ");
            $logStmt->execute([
                Uuid::uuid4()->toString(),
                $tugasAkhirId,
                $userId,
                $note,
            ]);

            AuditTrailModel::log('UPDATE', 'tugas_akhir', [
                'id'     => $tugasAkhirId,
                'status' => 'bimbingan_proposal',
                'keputusan_pembimbing' => 'ditolak',
            ], [
                'id'     => $tugasAkhirId,
                'status' => 'pengajuan_seminar',
            ], $userId, $this->db);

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
            SELECT ta.id, ta.mahasiswa_id, ta.tahun_akademik_id, ta.status, ta.draft_proposal, ta.updated_at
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

    private function hydrateRequest(array $row): array
    {
        $taId = (string) $row['id'];
        $taStatus = (string) $row['status_ta'];
        $tahunId = (string) ($row['tahun_akademik_id'] ?? '');

        $jumlahBimbingan = $tahunId !== ''
            ? $this->countAcceptedSemproBimbingan($taId, $tahunId)
            : 0;

        $rejection = $tahunId !== ''
            ? $this->getRejectionHistory($taId, $tahunId, $taStatus)
            : ['count' => 0, 'advisor_count' => 0, 'examiner_count' => 0, 'last_at' => null, 'examiner_last_at' => null];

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
        $draftTerbaru = $this->isDraftLatest($taId, $draftKey, $lastRejectionAt, $row['updated_at'] ?? null);

        $decisionInfo = $this->resolveDecisionInfo($taId, $tahunId, $taStatus, $lastExaminerRejectionAt);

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
            'kelas'                  => (string) ($row['kelas'] ?? '-'),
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

    private function resolveDecisionInfo(
        string $tugasAkhirId,
        string $tahunAkademikId,
        string $taStatus,
        ?string $lastExaminerRejectionAt
    ): array {
        if (in_array($taStatus, ['seminar_proposal', 'revisi_proposal', 'bimbingan_skripsi', 'sidang_skripsi', 'revisi_skripsi', 'lulus'], true)) {
            return [
                'status_key'   => 'terdaftar',
                'status_label' => 'Disetujui',
                'catatan'      => null,
                'decided_at'   => null,
            ];
        }

        $params = [$tugasAkhirId];
        $sql = "
            SELECT aktivitas, status_lama, status_baru, keterangan, created_at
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
        $catatan = null;
        $decidedAt = null;
        $sawDraftUpload = false;

        foreach ($logs as $log) {
            $aktivitas = strtolower((string) $log['aktivitas']);
            if ($aktivitas === 'pengajuan mau seminar proposal') {
                break;
            }
            if ($aktivitas === 'unggah draft proposal') {
                $sawDraftUpload = true;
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
                $catatan = $log['keterangan'] ?? null;
                $decidedAt = $log['created_at'] ?? null;
                break;
            }
            if (str_contains($aktivitas, 'pembimbing') && str_contains($aktivitas, 'ditolak')) {
                $latestDecision = 'ditolak';
                $catatan = $log['keterangan'] ?? null;
                $decidedAt = $log['created_at'] ?? null;
                break;
            }
            if ((string) $log['status_lama'] === 'pengajuan_seminar' && (string) $log['status_baru'] === 'bimbingan_proposal') {
                $latestDecision = 'ditolak';
                $catatan = $log['keterangan'] ?? null;
                $decidedAt = $log['created_at'] ?? null;
                break;
            }
        }

        if ($taStatus === 'pengajuan_seminar') {
            if ($latestDecision === 'disetujui') {
                return [
                    'status_key'   => 'disetujui',
                    'status_label' => 'Disetujui',
                    'catatan'      => $catatan,
                    'decided_at'   => $decidedAt,
                ];
            }
            if ($latestDecision === 'ditolak') {
                return [
                    'status_key'   => 'ditolak',
                    'status_label' => 'Ditolak Pembimbing',
                    'catatan'      => $catatan,
                    'decided_at'   => $decidedAt,
                ];
            }
            if ($sawDraftUpload) {
                return [
                    'status_key'   => 'belum',
                    'status_label' => 'Belum Diajukan',
                    'catatan'      => null,
                    'decided_at'   => null,
                ];
            }
            return [
                'status_key'   => 'menunggu',
                'status_label' => 'Menunggu Tinjauan',
                'catatan'      => null,
                'decided_at'   => null,
            ];
        }

        if ($latestDecision === 'ditolak') {
            return [
                'status_key'   => 'ditolak',
                'status_label' => 'Ditolak Pembimbing',
                'catatan'      => $catatan,
                'decided_at'   => $decidedAt,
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

