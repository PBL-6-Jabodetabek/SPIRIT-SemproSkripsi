<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AuditTrailModel.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class DosenRevisiSkripsiModel
{
    private PDO $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function dosenIdForUser(string $userId): ?string
    {
        if (!Uuid::isValid($userId)) {
            return null;
        }

        $stmt = $this->db->prepare('SELECT id FROM dosen WHERE user_id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? (string) $row['id'] : null;
    }

    /**
     * Ambil daftar pengajuan revisi skripsi mahasiswa untuk dosen penilai (Ketua Penguji, Penguji 2, Penguji 3, atau Dosen Pembimbing).
     */
    public function getDaftarRevisi(string $dosenId, array $filters = []): array
    {
        if (!Uuid::isValid($dosenId)) {
            return [];
        }

        $sql = "
            SELECT r.id AS revisi_id,
                   r.tugas_akhir_id,
                   r.dosen_id,
                   r.status AS revisi_status,
                   r.catatan AS catatan_mahasiswa,
                   r.created_at AS tanggal_pengajuan,
                   ta.judul AS judul_skripsi,
                   ta.status AS status_ta,
                   ta.dosen_pembimbing_id,
                   m.id AS mahasiswa_id,
                   m.nama_lengkap AS nama_mahasiswa,
                   m.nim,
                   p.nama_prodi
            FROM revisi_skripsi r
            JOIN tugas_akhir ta ON ta.id = r.tugas_akhir_id AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            WHERE r.dosen_id = ?
        ";

        $params = [$dosenId];

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $sql .= ' AND (m.nama_lengkap ILIKE ? OR m.nim ILIKE ? OR ta.judul ILIKE ?)';
            $keyword = '%' . $search . '%';
            $params[] = $keyword;
            $params[] = $keyword;
            $params[] = $keyword;
        }

        $statusFilter = trim((string) ($filters['status'] ?? ''));
        if ($statusFilter === 'disetujui') {
            $sql .= ' AND r.status = TRUE';
        } elseif ($statusFilter === 'menunggu') {
            $sql .= ' AND r.status = FALSE';
        }

        $sql .= ' ORDER BY r.created_at DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $result = [];
        foreach ($rows as $row) {
            $taId = (string) $row['tugas_akhir_id'];
            $panelSummary = $this->getApprovalSummaryForTask($taId, $dosenId);
            $isAccepted = $this->toBool($row['revisi_status']);
            $isRejected = !empty($panelSummary['current_rejected']);
            $isPembimbing = $panelSummary['current_is_pembimbing'];
            $allExaminersApproved = $panelSummary['all_examiners_approved'];
            $canApprove = !$isAccepted && !$isRejected && (!$isPembimbing || $allExaminersApproved);

            if ($isAccepted) {
                $statusLabel = 'Disetujui Anda';
                $statusBadge = 'border-emerald-200 bg-emerald-50 text-emerald-800';
                $statusCode  = 'disetujui';
            } elseif ($isRejected) {
                $statusLabel = 'Ditolak (Menunggu Kirim Ulang)';
                $statusBadge = 'border-red-200 bg-red-50 text-red-800';
                $statusCode  = 'ditolak';
            } elseif ($isPembimbing && !$allExaminersApproved) {
                $statusLabel = 'Menunggu 3 Penguji (' . $panelSummary['examiner_approved_count'] . '/' . $panelSummary['examiner_total_count'] . ')';
                $statusBadge = 'border-slate-200 bg-slate-100 text-slate-700';
                $statusCode  = 'menunggu_penguji';
            } else {
                $statusLabel = 'Menunggu Review Anda';
                $statusBadge = 'border-amber-200 bg-amber-50 text-amber-800';
                $statusCode  = 'menunggu';
            }

            $row['peran_label']             = $panelSummary['current_peran_label'];
            $row['is_pembimbing']           = $isPembimbing;
            $row['is_rejected']             = $isRejected;
            $row['examiner_approved_count'] = $panelSummary['examiner_approved_count'];
            $row['examiner_total_count']    = $panelSummary['examiner_total_count'];
            $row['all_examiners_approved']  = $allExaminersApproved;
            $row['can_approve']             = $canApprove;
            $row['status_label']            = $statusLabel;
            $row['status_badge']            = $statusBadge;
            $row['status_code']             = $statusCode;
            $row['tanggal_format']          = !empty($row['tanggal_pengajuan']) ? date('d F Y H:i', strtotime((string) $row['tanggal_pengajuan'])) : '-';

            $result[] = $row;
        }

        return $result;
    }

    /**
     * Ambil detail pengajuan revisi skripsi untuk review oleh penguji maupun pembimbing.
     */
    public function getDetail(string $revisiId, string $dosenId): ?array
    {
        if (!Uuid::isValid($revisiId) || !Uuid::isValid($dosenId)) {
            return null;
        }

        $stmt = $this->db->prepare("
            SELECT r.id AS revisi_id,
                   r.tugas_akhir_id,
                   r.dosen_id,
                   r.status AS revisi_status,
                   r.catatan AS catatan_mahasiswa,
                   r.created_at AS tanggal_pengajuan,
                   ta.judul AS judul_skripsi,
                   ta.status AS status_ta,
                   ta.dosen_pembimbing_id,
                   m.id AS mahasiswa_id,
                   m.nama_lengkap AS nama_mahasiswa,
                   m.nim,
                   p.nama_prodi
            FROM revisi_skripsi r
            JOIN tugas_akhir ta ON ta.id = r.tugas_akhir_id AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            WHERE r.id = ?
              AND r.dosen_id = ?
            LIMIT 1
        ");
        $stmt->execute([$revisiId, $dosenId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $taId = (string) $row['tugas_akhir_id'];
        $panelSummary = $this->getApprovalSummaryForTask($taId, $dosenId);
        $isAccepted = $this->toBool($row['revisi_status']);
        $isRejected = !empty($panelSummary['current_rejected']);
        $isPembimbing = $panelSummary['current_is_pembimbing'];
        $allExaminersApproved = $panelSummary['all_examiners_approved'];
        $canApprove = !$isAccepted && !$isRejected && (!$isPembimbing || $allExaminersApproved);

        if ($isAccepted) {
            $row['status_label'] = 'Disetujui Anda';
            $row['status_badge'] = 'border-emerald-200 bg-emerald-50 text-emerald-800';
            $row['status_code']  = 'disetujui';
        } elseif ($isRejected) {
            $row['status_label'] = 'Ditolak (Menunggu Kirim Ulang)';
            $row['status_badge'] = 'border-red-200 bg-red-50 text-red-800';
            $row['status_code']  = 'ditolak';
        } elseif ($isPembimbing && !$allExaminersApproved) {
            $row['status_label'] = 'Menunggu 3 Penguji (' . $panelSummary['examiner_approved_count'] . '/' . $panelSummary['examiner_total_count'] . ')';
            $row['status_badge'] = 'border-slate-200 bg-slate-100 text-slate-700';
            $row['status_code']  = 'menunggu_penguji';
        } else {
            $row['status_label'] = 'Menunggu Review Anda';
            $row['status_badge'] = 'border-amber-200 bg-amber-50 text-amber-800';
            $row['status_code']  = 'menunggu';
        }

        $row['peran_label']             = $panelSummary['current_peran_label'];
        $row['is_pembimbing']           = $isPembimbing;
        $row['is_rejected']             = $isRejected;
        $row['examiner_approved_count'] = $panelSummary['examiner_approved_count'];
        $row['examiner_total_count']    = $panelSummary['examiner_total_count'];
        $row['all_examiners_approved']  = $allExaminersApproved;
        $row['can_approve']             = $canApprove;
        $row['approvals']               = $panelSummary['approvals'];
        $row['tanggal_format']          = !empty($row['tanggal_pengajuan']) ? date('d F Y H:i', strtotime((string) $row['tanggal_pengajuan'])) : '-';
        $row['catatan_penguji_list']    = $this->getAllCatatanSidang($taId, $panelSummary['approvals']);
        $row['catatan_penguji']         = !empty($row['catatan_penguji_list'])
            ? (string) ($row['catatan_penguji_list'][0]['catatan'] ?? '-')
            : '-';

        return $row;
    }

    /**
     * Menyetujui revisi skripsi oleh Penguji (Ketua, Penguji 2, Penguji 3) atau Pembimbing (Penutup -> Lulus).
     *
     * @return array{graduated: bool, peran_label: string}
     */
    public function terimaRevisi(string $revisiId, string $dosenId, string $userId): array
    {
        if (!Uuid::isValid($revisiId) || !Uuid::isValid($dosenId)) {
            throw new InvalidArgumentException('ID revisi atau dosen tidak valid.');
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare("
                SELECT r.id, r.tugas_akhir_id, r.dosen_id, r.status, ta.status AS status_ta
                FROM revisi_skripsi r
                JOIN tugas_akhir ta ON ta.id = r.tugas_akhir_id AND ta.deleted_at IS NULL
                WHERE r.id = ?
                  AND r.dosen_id = ?
                FOR UPDATE OF r, ta
            ");
            $stmt->execute([$revisiId, $dosenId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                throw new RuntimeException('Data pengajuan revisi tidak ditemukan atau bukan milik Anda.');
            }

            if ($this->toBool($row['status'])) {
                throw new RuntimeException('Pengajuan revisi skripsi ini sudah Anda setujui sebelumnya.');
            }

            $tugasAkhirId = (string) $row['tugas_akhir_id'];
            $oldTaStatus  = (string) $row['status_ta'];
            if ($oldTaStatus !== 'revisi_skripsi') {
                throw new RuntimeException("Status tugas akhir tidak valid untuk aksi ini ({$oldTaStatus}). Persetujuan hanya dapat dilakukan pada tahap revisi_skripsi.");
            }

            $panelSummary = $this->getApprovalSummaryForTask($tugasAkhirId, $dosenId);
            $isPembimbing = $panelSummary['current_is_pembimbing'];
            $peranLabel   = $panelSummary['current_peran_label'];

            if (!empty($panelSummary['current_rejected'])) {
                throw new RuntimeException('Pengajuan revisi ini sedang berstatus ditolak. Mahasiswa harus mengirim ulang catatan revisi terlebih dahulu sebelum Anda dapat menyetujuinya.');
            }

            if ($isPembimbing && !$panelSummary['all_examiners_approved']) {
                throw new RuntimeException('Persetujuan penutup revisi oleh Dosen Pembimbing baru dapat dilakukan setelah Ketua Penguji, Penguji 2, dan Penguji 3 menyetujui revisi mahasiswa.');
            }

            $updRev = $this->db->prepare('
                UPDATE revisi_skripsi
                SET status = TRUE
                WHERE id = ?
                  AND dosen_id = ?
                  AND status = FALSE
            ');
            $updRev->execute([$revisiId, $dosenId]);
            if ($updRev->rowCount() !== 1) {
                throw new RuntimeException('Pengajuan revisi skripsi tidak berada pada status menunggu review.');
            }

            $graduated = false;
            $newTaStatus = 'revisi_skripsi';
            if ($isPembimbing) {
                $graduated = true;
                $newTaStatus = 'lulus';
                $updTa = $this->db->prepare("
                    UPDATE tugas_akhir
                    SET status = ?,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = ?
                      AND deleted_at IS NULL
                      AND status = 'revisi_skripsi'
                ");
                $updTa->execute([$newTaStatus, $tugasAkhirId]);
                if ($updTa->rowCount() !== 1) {
                    throw new RuntimeException('Status tugas akhir berubah sebelum revisi dapat disetujui.');
                }
            }

            $note = $isPembimbing
                ? 'Revisi skripsi disetujui oleh Dosen Pembimbing sebagai penutup revisi (Mahasiswa Lulus).'
                : "Revisi skripsi disetujui oleh {$peranLabel}.";

            $logStmt = $this->db->prepare("
                INSERT INTO log_tugas_akhir (
                    id, tugas_akhir_id, user_id, tipe, aktivitas, status_lama, status_baru, keterangan, created_at
                ) VALUES (?, ?, ?, 'skripsi', ?, ?, ?, ?, CURRENT_TIMESTAMP)
            ");
            $logStmt->execute([
                Uuid::uuid4()->toString(),
                $tugasAkhirId,
                $userId,
                $isPembimbing ? 'Persetujuan Revisi Skripsi (Penutup - Pembimbing)' : "Persetujuan Revisi Skripsi ({$peranLabel})",
                $oldTaStatus,
                $newTaStatus,
                $note,
            ]);

            AuditTrailModel::log('UPDATE', 'revisi_skripsi', [
                'id'        => $revisiId,
                'status'    => true,
                'peran'     => $peranLabel,
                'ta_status' => $newTaStatus,
            ], [
                'id'        => $revisiId,
                'status'    => $row['status'],
                'ta_status' => $oldTaStatus,
            ], $userId, $this->db);

            if (!$hasOuterTx) {
                $this->db->commit();
            }

            return [
                'graduated'   => $graduated,
                'peran_label' => $peranLabel,
            ];
        } catch (Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Menolak hasil revisi skripsi oleh salah satu penilai (status TA tetap revisi_skripsi).
     */
    public function tolakRevisi(string $revisiId, string $dosenId, string $userId): bool
    {
        if (!Uuid::isValid($revisiId) || !Uuid::isValid($dosenId)) {
            throw new InvalidArgumentException('ID revisi atau dosen tidak valid.');
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare("
                SELECT r.id, r.tugas_akhir_id, r.status, ta.status AS status_ta
                FROM revisi_skripsi r
                JOIN tugas_akhir ta ON ta.id = r.tugas_akhir_id AND ta.deleted_at IS NULL
                WHERE r.id = ?
                  AND r.dosen_id = ?
                FOR UPDATE OF r, ta
            ");
            $stmt->execute([$revisiId, $dosenId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                throw new RuntimeException('Data pengajuan revisi tidak ditemukan atau bukan milik Anda.');
            }

            if ($this->toBool($row['status'])) {
                throw new RuntimeException('Pengajuan revisi skripsi yang sudah disetujui tidak dapat ditolak kembali.');
            }

            $tugasAkhirId = (string) $row['tugas_akhir_id'];
            $taStatus     = (string) $row['status_ta'];
            if ($taStatus !== 'revisi_skripsi') {
                throw new RuntimeException("Status tugas akhir tidak valid untuk aksi ini ({$taStatus}). Penolakan hanya dapat dilakukan pada tahap revisi_skripsi.");
            }

            $panelSummary = $this->getApprovalSummaryForTask($tugasAkhirId, $dosenId);
            $peranLabel   = $panelSummary['current_peran_label'];
            if (!empty($panelSummary['current_rejected'])) {
                throw new RuntimeException('Pengajuan revisi ini sudah Anda tolak dan sedang menunggu mahasiswa mengirim ulang catatan revisi.');
            }
            $note         = "Revisi skripsi ditolak oleh {$peranLabel}. Mahasiswa wajib mengirim ulang catatan revisi.";

            $updRev = $this->db->prepare('
                UPDATE revisi_skripsi
                SET status = FALSE
                WHERE id = ?
                  AND dosen_id = ?
                  AND status = FALSE
            ');
            $updRev->execute([$revisiId, $dosenId]);
            if ($updRev->rowCount() !== 1) {
                throw new RuntimeException('Pengajuan revisi skripsi tidak berada pada status menunggu review.');
            }

            $updTa = $this->db->prepare("UPDATE tugas_akhir SET updated_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL AND status = 'revisi_skripsi'");
            $updTa->execute([$tugasAkhirId]);

            $logStmt = $this->db->prepare("
                INSERT INTO log_tugas_akhir (
                    id, tugas_akhir_id, user_id, tipe, aktivitas, status_lama, status_baru, keterangan, created_at
                ) VALUES (?, ?, ?, 'skripsi', ?, ?, 'revisi_skripsi', ?, CURRENT_TIMESTAMP)
            ");
            $logStmt->execute([
                Uuid::uuid4()->toString(),
                $tugasAkhirId,
                $userId,
                "Penolakan Revisi Skripsi ({$peranLabel})",
                $taStatus,
                $note,
            ]);

            AuditTrailModel::log('UPDATE', 'revisi_skripsi', [
                'id'     => $revisiId,
                'status' => false,
                'peran'  => $peranLabel,
            ], [
                'id'     => $revisiId,
                'status' => $row['status'],
            ], $userId, $this->db);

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

    /**
     * Ambil ringkasan panel (Ketua Penguji, Penguji 2, Penguji 3, Pembimbing) dan status persetujuan masing-masing.
     *
     * @return array{
     *     approvals: array<int, array<string, mixed>>,
     *     examiner_approved_count: int,
     *     examiner_total_count: int,
     *     all_examiners_approved: bool,
     *     pembimbing_approved: bool,
     *     current_is_pembimbing: bool,
     *     current_peran_label: string
     * }
     */
    private function getApprovalSummaryForTask(string $tugasAkhirId, string $currentDosenId): array
    {
        $taStmt = $this->db->prepare("
            SELECT ta.dosen_pembimbing_id,
                   d.nama_lengkap AS pembimbing_nama,
                   d.gelar_depan AS pembimbing_gelar_depan,
                   d.gelar_belakang AS pembimbing_gelar_belakang
            FROM tugas_akhir ta
            LEFT JOIN dosen d ON d.id = ta.dosen_pembimbing_id AND d.deleted_at IS NULL
            WHERE ta.id = ? AND ta.deleted_at IS NULL
            LIMIT 1
        ");
        $taStmt->execute([$tugasAkhirId]);
        $ta = $taStmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $pgStmt = $this->db->prepare("
            SELECT DISTINCT ON (pg.dosen_id)
                   pg.dosen_id,
                   pg.peran,
                   pg.created_at,
                   d.nama_lengkap,
                   d.gelar_depan,
                   d.gelar_belakang,
                   CASE WHEN pg.tugas_akhir_id = ta_cur.id THEN 0 ELSE 1 END AS priority
            FROM penguji pg
            JOIN dosen d ON d.id = pg.dosen_id AND d.deleted_at IS NULL
            JOIN tugas_akhir ta_pg ON ta_pg.id = pg.tugas_akhir_id AND ta_pg.deleted_at IS NULL
            JOIN mahasiswa m_pg ON m_pg.id = ta_pg.mahasiswa_id AND m_pg.deleted_at IS NULL
            JOIN tugas_akhir ta_cur ON ta_cur.id = ? AND ta_cur.deleted_at IS NULL
            JOIN mahasiswa m_cur ON m_cur.id = ta_cur.mahasiswa_id AND m_cur.deleted_at IS NULL
            WHERE pg.kategori = 'skripsi'
              AND pg.deleted_at IS NULL
              AND LOWER(pg.peran) <> 'pembimbing'
              AND (
                  pg.tugas_akhir_id = ta_cur.id
                  OR (m_cur.kelompok_id IS NOT NULL AND m_pg.kelompok_id = m_cur.kelompok_id)
              )
            ORDER BY pg.dosen_id, priority ASC, pg.created_at ASC
        ");
        $pgStmt->execute([$tugasAkhirId]);
        $pgRows = $pgStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        usort($pgRows, static function (array $a, array $b): int {
            $aChair = str_contains(strtolower((string) ($a['peran'] ?? '')), 'ketua');
            $bChair = str_contains(strtolower((string) ($b['peran'] ?? '')), 'ketua');
            if ($aChair !== $bChair) {
                return $bChair <=> $aChair;
            }
            return strcmp((string) ($a['created_at'] ?? ''), (string) ($b['created_at'] ?? ''));
        });

        $revStmt = $this->db->prepare('
            SELECT dosen_id, status, created_at
            FROM revisi_skripsi
            WHERE tugas_akhir_id = ?
            ORDER BY created_at DESC
        ');
        $revStmt->execute([$tugasAkhirId]);
        $revByDosen = [];
        foreach ($revStmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $rev) {
            $dId = (string) $rev['dosen_id'];
            if (!isset($revByDosen[$dId])) {
                $revByDosen[$dId] = [
                    'status'     => $this->toBool($rev['status']),
                    'created_at' => (string) ($rev['created_at'] ?? ''),
                ];
            }
        }

        $latestRejections = $this->getLatestRejectionsMap($tugasAkhirId);

        $approvals = [];
        $examinerApproved = 0;
        $examinerTotal = 0;
        $pembimbingApproved = false;
        $currentIsPembimbing = false;
        $currentRejected = false;
        $currentPeranLabel = 'Dosen Penilai';

        $examinerIdx = 0;
        foreach ($pgRows as $pg) {
            $dId = (string) $pg['dosen_id'];
            $isChair = str_contains(strtolower((string) ($pg['peran'] ?? '')), 'ketua');
            if ($isChair) {
                $peranLabel = 'Ketua Penguji';
                $roleKey = 'ketua_penguji';
            } else {
                $examinerIdx++;
                $peranLabel = 'Penguji ' . ($examinerIdx + 1);
                $roleKey = 'penguji_' . ($examinerIdx + 1);
            }

            $revInfo  = $revByDosen[$dId] ?? null;
            $approved = $revInfo !== null && !empty($revInfo['status']);
            $rejLog   = $latestRejections['by_dosen'][$dId]
                ?? $latestRejections['by_role'][strtolower($peranLabel)]
                ?? null;
            $rejected = !$approved
                && $revInfo !== null
                && $rejLog !== null
                && $this->isTimestampAfter((string) ($rejLog['created_at'] ?? ''), (string) ($revInfo['created_at'] ?? ''));

            $examinerTotal++;
            if ($approved) {
                $examinerApproved++;
            }

            if ($dId === $currentDosenId) {
                $currentIsPembimbing = false;
                $currentRejected = $rejected;
                $currentPeranLabel = $peranLabel;
            }

            $approvals[] = [
                'dosen_id'     => $dId,
                'role_key'     => $roleKey,
                'peran_label'  => $peranLabel,
                'nama_lengkap' => $this->formatDosenName($pg['nama_lengkap'] ?? null, $pg['gelar_depan'] ?? null, $pg['gelar_belakang'] ?? null),
                'is_examiner'  => true,
                'approved'     => $approved,
                'rejected'     => $rejected,
            ];
        }

        $pembimbingId = (string) ($ta['dosen_pembimbing_id'] ?? '');
        if ($pembimbingId !== '') {
            $revInfo = $revByDosen[$pembimbingId] ?? null;
            $pembimbingApproved = $revInfo !== null && !empty($revInfo['status']);
            $rejLog = $latestRejections['by_dosen'][$pembimbingId]
                ?? $latestRejections['by_role']['dosen pembimbing']
                ?? null;
            $pembimbingRejected = !$pembimbingApproved
                && $revInfo !== null
                && $rejLog !== null
                && $this->isTimestampAfter((string) ($rejLog['created_at'] ?? ''), (string) ($revInfo['created_at'] ?? ''));

            if ($pembimbingId === $currentDosenId) {
                $currentIsPembimbing = true;
                $currentRejected = $pembimbingRejected;
                $currentPeranLabel = 'Dosen Pembimbing';
            }
            $approvals[] = [
                'dosen_id'     => $pembimbingId,
                'role_key'     => 'pembimbing',
                'peran_label'  => 'Dosen Pembimbing',
                'nama_lengkap' => $this->formatDosenName($ta['pembimbing_nama'] ?? null, $ta['pembimbing_gelar_depan'] ?? null, $ta['pembimbing_gelar_belakang'] ?? null),
                'is_examiner'  => false,
                'approved'     => $pembimbingApproved,
                'rejected'     => $pembimbingRejected,
            ];
        }

        return [
            'approvals'               => $approvals,
            'examiner_approved_count' => $examinerApproved,
            'examiner_total_count'    => $examinerTotal,
            'all_examiners_approved'  => $examinerTotal > 0 && $examinerApproved >= $examinerTotal,
            'pembimbing_approved'     => $pembimbingApproved,
            'current_is_pembimbing'   => $currentIsPembimbing,
            'current_rejected'        => $currentRejected,
            'current_peran_label'     => $currentPeranLabel,
        ];
    }

    /**
     * Ambil log penolakan terbaru per dosen untuk satu tugas akhir.
     *
     * @return array{by_dosen: array<string, array<string, mixed>>, by_role: array<string, array<string, mixed>>}
     */
    private function getLatestRejectionsMap(string $tugasAkhirId): array
    {
        $stmt = $this->db->prepare("
            SELECT l.aktivitas,
                   l.keterangan,
                   l.created_at,
                   d.id AS dosen_id
            FROM log_tugas_akhir l
            LEFT JOIN dosen d ON d.user_id = l.user_id AND d.deleted_at IS NULL
            WHERE l.tugas_akhir_id = ?
              AND l.tipe = 'skripsi'
              AND l.aktivitas ILIKE 'Penolakan Revisi Skripsi%'
            ORDER BY l.created_at DESC
        ");
        $stmt->execute([$tugasAkhirId]);
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $byDosen = [];
        $byRole  = [];
        foreach ($logs as $log) {
            $dId = (string) ($log['dosen_id'] ?? '');
            if ($dId !== '' && !isset($byDosen[$dId])) {
                $byDosen[$dId] = $log;
            }
            if (preg_match('/\(([^)]+)\)/', (string) ($log['aktivitas'] ?? ''), $m)) {
                $roleKey = strtolower(trim($m[1]));
                if ($roleKey !== '' && !isset($byRole[$roleKey])) {
                    $byRole[$roleKey] = $log;
                }
            }
        }

        return [
            'by_dosen' => $byDosen,
            'by_role'  => $byRole,
        ];
    }

    private function isTimestampAfter(string $candidate, string $baseline): bool
    {
        if (trim($candidate) === '' || trim($baseline) === '') {
            return false;
        }
        try {
            return new DateTimeImmutable($candidate) > new DateTimeImmutable($baseline);
        } catch (Throwable) {
            return $candidate > $baseline;
        }
    }

    /**
     * Ambil seluruh catatan revisi sidang dari keempat dosen (Ketua Penguji, Penguji 2, Penguji 3, Dosen Pembimbing).
     *
     * @return array<int, array{peran: string, nama: string, catatan: string, has_note: bool}>
     */
    private function getAllCatatanSidang(string $tugasAkhirId, array $approvals): array
    {
        $logStmt = $this->db->prepare("
            SELECT j.result_snapshot AS keterangan
            FROM jadwal j
            WHERE j.tugas_akhir_id = ?
              AND j.type = 'skripsi'
              AND j.deleted_at IS NULL
              AND j.result_snapshot IS NOT NULL
              AND (j.session_closed IS NOT NULL OR j.draft_sent_at IS NOT NULL OR jsonb_exists(j.result_snapshot, 'catatan_revisi'))
            ORDER BY COALESCE(j.session_closed, j.draft_sent_at, j.updated_at, j.created_at) DESC
            LIMIT 1
        ");
        $logStmt->execute([$tugasAkhirId]);
        $log = $logStmt->fetch(PDO::FETCH_ASSOC);

        $notesByDosenId = [];
        $notesByRole = [];
        $fallbackChairNote = '';

        if ($log && !empty($log['keterangan'])) {
            $decoded = json_decode((string) $log['keterangan'], true);
            if (is_array($decoded)) {
                $fallbackChairNote = trim((string) ($decoded['catatan_revisi'] ?? ''));
                if (!empty($decoded['assessors']) && is_array($decoded['assessors'])) {
                    foreach ($decoded['assessors'] as $a) {
                        $dId = (string) ($a['dosen_id'] ?? '');
                        $rKey = strtolower(trim((string) ($a['role_key'] ?? ($a['peran'] ?? ''))));
                        $n = trim((string) ($a['catatan_revisi'] ?? ''));
                        if ($dId !== '' && $n !== '') {
                            $notesByDosenId[$dId] = $n;
                        }
                        if ($rKey !== '' && $n !== '') {
                            $notesByRole[$rKey] = $n;
                        }
                    }
                }
                if (!empty($decoded['revisions']) && is_array($decoded['revisions'])) {
                    foreach ($decoded['revisions'] as $rev) {
                        $rKey = strtolower(trim((string) ($rev['role'] ?? '')));
                        $n = trim((string) ($rev['note'] ?? ''));
                        if ($rKey !== '' && $n !== '' && !isset($notesByRole[$rKey])) {
                            $notesByRole[$rKey] = $n;
                        }
                    }
                }
            }
        }

        $list = [];
        foreach ($approvals as $member) {
            $dId = (string) ($member['dosen_id'] ?? '');
            $rKey = strtolower((string) ($member['role_key'] ?? ''));
            $pLabel = (string) ($member['peran_label'] ?? '');
            $note = $notesByDosenId[$dId]
                ?? $notesByRole[$rKey]
                ?? $notesByRole[strtolower($pLabel)]
                ?? ($rKey === 'ketua_penguji' ? $fallbackChairNote : '');

            $list[] = [
                'peran'    => $pLabel,
                'nama'     => (string) ($member['nama_lengkap'] ?? '-'),
                'catatan'  => $note !== '' ? $note : 'Tidak ada catatan revisi khusus.',
                'has_note' => $note !== '',
            ];
        }

        return $list;
    }

    private function formatDosenName(?string $name, ?string $prefix, ?string $suffix): string
    {
        if ($name === null || trim($name) === '') {
            return '-';
        }
        return trim(
            (!empty($prefix) ? trim($prefix) . ' ' : '')
            . trim($name)
            . (!empty($suffix) ? ', ' . trim($suffix) : '')
        );
    }

    private function toBool(mixed $val): bool
    {
        if (is_bool($val)) {
            return $val;
        }
        return in_array(strtolower(trim((string) $val)), ['1', 'true', 't', 'yes'], true);
    }
}
