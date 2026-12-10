<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/LogTugasAkhirModel.php';

use Ramsey\Uuid\Uuid;

class MahasiswaRevisiSkripsiModel
{
    private PDO $db;

    /**
     * Inisialisasi koneksi database untuk model revisi skripsi mahasiswa.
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
        if (!Uuid::isValid($userId)) {
            return null;
        }

        $stmt = $this->db->prepare('SELECT id FROM mahasiswa WHERE user_id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? (string) $row['id'] : null;
    }

    /**
     * Ambil data tugas akhir aktif mahasiswa untuk skripsi.
     */
    public function getTugasAkhir(string $mahasiswaId): ?array
    {
        if (!Uuid::isValid($mahasiswaId)) {
            return null;
        }

        $stmt = $this->db->prepare('
            SELECT ta.id AS tugas_akhir_id,
                   ta.status AS status_ta,
                   ta.judul,
                   ta.draft_proposal,
                   ta.dosen_pembimbing_id,
                   ta.tahun_akademik_id,
                   m.id AS mahasiswa_id,
                   m.nim,
                   m.nama_lengkap AS nama_mahasiswa,
                   p.nama_prodi,
                   d.id AS pembimbing_id,
                   d.nama_lengkap AS pembimbing_nama,
                   d.gelar_depan AS pembimbing_gelar_depan,
                   d.gelar_belakang AS pembimbing_gelar_belakang,
                   tak.tahun AS tahun_akademik_tahun,
                   tak.semester AS tahun_akademik_semester
            FROM tugas_akhir ta
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            LEFT JOIN dosen d ON d.id = ta.dosen_pembimbing_id AND d.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = ta.tahun_akademik_id AND tak.deleted_at IS NULL
            WHERE ta.mahasiswa_id = ?
              AND ta.deleted_at IS NULL
            ORDER BY ta.created_at DESC
            LIMIT 1
        ');
        $stmt->execute([$mahasiswaId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $row['pembimbing_lengkap'] = trim(
            (!empty($row['pembimbing_gelar_depan']) ? $row['pembimbing_gelar_depan'] . ' ' : '')
            . (string) ($row['pembimbing_nama'] ?? '-')
            . (!empty($row['pembimbing_gelar_belakang']) ? ', ' . $row['pembimbing_gelar_belakang'] : '')
        );

        $ketuaPenguji = $this->getKetuaPenguji((string) $row['tugas_akhir_id']);
        $row['ketua_penguji_id'] = $ketuaPenguji['dosen_id'] ?? null;
        $row['ketua_penguji_lengkap'] = $ketuaPenguji['nama_lengkap'] ?? '-';

        return $row;
    }

    /**
     * Ambil informasi Dosen Ketua Penguji untuk sidang skripsi tugas akhir ini.
     */
    public function getKetuaPenguji(string $tugasAkhirId): ?array
    {
        if (!Uuid::isValid($tugasAkhirId)) {
            return null;
        }

        $stmt = $this->db->prepare("
            SELECT pg.dosen_id,
                   pg.peran,
                   d.nama_lengkap,
                   d.gelar_depan,
                   d.gelar_belakang
            FROM penguji pg
            JOIN dosen d ON d.id = pg.dosen_id AND d.deleted_at IS NULL
            JOIN tugas_akhir ta_pg ON ta_pg.id = pg.tugas_akhir_id AND ta_pg.deleted_at IS NULL
            JOIN mahasiswa m_pg ON m_pg.id = ta_pg.mahasiswa_id AND m_pg.deleted_at IS NULL
            JOIN tugas_akhir ta_cur ON ta_cur.id = ? AND ta_cur.deleted_at IS NULL
            JOIN mahasiswa m_cur ON m_cur.id = ta_cur.mahasiswa_id AND m_cur.deleted_at IS NULL
            WHERE pg.kategori = 'skripsi'
              AND pg.deleted_at IS NULL
              AND LOWER(pg.peran) LIKE '%ketua%'
              AND (
                  pg.tugas_akhir_id = ta_cur.id
                  OR (m_cur.kelompok_id IS NOT NULL AND m_pg.kelompok_id = m_cur.kelompok_id)
              )
            ORDER BY CASE WHEN pg.tugas_akhir_id = ta_cur.id THEN 0 ELSE 1 END, pg.created_at ASC
            LIMIT 1
        ");
        $stmt->execute([$tugasAkhirId]);
        $chair = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$chair) {
            return null;
        }

        $chairName = trim(
            (!empty($chair['gelar_depan']) ? $chair['gelar_depan'] . ' ' : '')
            . (string) $chair['nama_lengkap']
            . (!empty($chair['gelar_belakang']) ? ', ' . $chair['gelar_belakang'] : '')
        );

        return [
            'dosen_id'     => (string) $chair['dosen_id'],
            'peran'        => (string) ($chair['peran'] ?? 'Ketua Penguji'),
            'nama_lengkap' => $chairName !== '' ? $chairName : 'Ketua Penguji',
        ];
    }

    /**
     * Ambil seluruh catatan revisi dari masing-masing dosen (Ketua Penguji, Penguji 2, Penguji 3, Dosen Pembimbing).
     */
    public function getCatatanPenguji(string $tugasAkhirId): array
    {
        if (!Uuid::isValid($tugasAkhirId)) {
            return [];
        }

        $panel = $this->getPanelDosen($tugasAkhirId);

        $stmt = $this->db->prepare("
            SELECT j.result_snapshot AS keterangan,
                   COALESCE(j.session_closed, j.draft_sent_at, j.updated_at, j.created_at) AS created_at
            FROM jadwal j
            WHERE j.tugas_akhir_id = ?
              AND j.type = 'skripsi'
              AND j.deleted_at IS NULL
              AND j.result_snapshot IS NOT NULL
              AND (j.session_closed IS NOT NULL OR j.draft_sent_at IS NOT NULL OR jsonb_exists(j.result_snapshot, 'catatan_revisi'))
            ORDER BY COALESCE(j.session_closed, j.draft_sent_at, j.updated_at, j.created_at) DESC
            LIMIT 1
        ");
        $stmt->execute([$tugasAkhirId]);
        $log = $stmt->fetch(PDO::FETCH_ASSOC);

        $tanggal = $log && !empty($log['created_at']) ? date('d F Y', strtotime((string) $log['created_at'])) : '';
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
                        $roleKey = strtolower(trim((string) ($a['role_key'] ?? ($a['peran'] ?? ''))));
                        $noteVal = trim((string) ($a['catatan_revisi'] ?? ''));
                        if ($dId !== '' && $noteVal !== '') {
                            $notesByDosenId[$dId] = $noteVal;
                        }
                        if ($roleKey !== '' && $noteVal !== '') {
                            $notesByRole[$roleKey] = $noteVal;
                        }
                    }
                }

                if (!empty($decoded['revisions']) && is_array($decoded['revisions'])) {
                    foreach ($decoded['revisions'] as $revItem) {
                        $roleKey = strtolower(trim((string) ($revItem['role'] ?? '')));
                        $noteVal = trim((string) ($revItem['note'] ?? ''));
                        if ($roleKey !== '' && $noteVal !== '' && !isset($notesByRole[$roleKey])) {
                            $notesByRole[$roleKey] = $noteVal;
                        }
                    }
                }
            }
        }

        $notes = [];
        foreach ($panel as $member) {
            $dId = (string) $member['dosen_id'];
            $roleLabelLower = strtolower($member['peran_label']);
            $roleKey = strtolower($member['role_key']);

            $note = $notesByDosenId[$dId]
                ?? $notesByRole[$roleKey]
                ?? $notesByRole[$roleLabelLower]
                ?? ($roleKey === 'ketua_penguji' ? $fallbackChairNote : '');

            $notes[] = [
                'dosen_id' => $dId,
                'penguji'  => $member['nama_lengkap'],
                'peran'    => $member['peran_label'],
                'tanggal'  => $tanggal,
                'catatan'  => $note !== '' ? $note : 'Tidak ada catatan revisi khusus.',
                'has_note' => $note !== '',
            ];
        }

        if (empty($notes) && $fallbackChairNote !== '') {
            $chair = $this->getKetuaPenguji($tugasAkhirId);
            $notes[] = [
                'dosen_id' => $chair['dosen_id'] ?? '',
                'penguji'  => $chair['nama_lengkap'] ?? 'Ketua Penguji',
                'peran'    => 'Ketua Penguji',
                'tanggal'  => $tanggal,
                'catatan'  => $fallbackChairNote,
                'has_note' => true,
            ];
        }

        return $notes;
    }

    /**
     * Ambil daftar 4 dosen penilai revisi skripsi (Ketua Penguji, Penguji 2, Penguji 3, Dosen Pembimbing).
     *
     * @return array<int, array{dosen_id: string, role_key: string, peran_label: string, nama_lengkap: string, is_examiner: bool}>
     */
    public function getPanelDosen(string $tugasAkhirId): array
    {
        if (!Uuid::isValid($tugasAkhirId)) {
            return [];
        }

        $taStmt = $this->db->prepare("
            SELECT ta.id,
                   ta.dosen_pembimbing_id,
                   m.kelompok_id,
                   d.nama_lengkap AS pembimbing_nama,
                   d.gelar_depan AS pembimbing_gelar_depan,
                   d.gelar_belakang AS pembimbing_gelar_belakang
            FROM tugas_akhir ta
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN dosen d ON d.id = ta.dosen_pembimbing_id AND d.deleted_at IS NULL
            WHERE ta.id = ? AND ta.deleted_at IS NULL
            LIMIT 1
        ");
        $taStmt->execute([$tugasAkhirId]);
        $ta = $taStmt->fetch(PDO::FETCH_ASSOC);
        if (!$ta) {
            return [];
        }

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

        $panel = [];
        $examinerIdx = 0;
        foreach ($pgRows as $pg) {
            $isChair = str_contains(strtolower((string) ($pg['peran'] ?? '')), 'ketua');
            if ($isChair) {
                $roleKey = 'ketua_penguji';
                $peranLabel = 'Ketua Penguji';
            } else {
                $examinerIdx++;
                $roleKey = 'penguji_' . ($examinerIdx + 1);
                $peranLabel = 'Penguji ' . ($examinerIdx + 1);
            }

            $panel[] = [
                'dosen_id'     => (string) $pg['dosen_id'],
                'role_key'     => $roleKey,
                'peran_label'  => $peranLabel,
                'nama_lengkap' => $this->formatDosenFullName($pg['nama_lengkap'] ?? null, $pg['gelar_depan'] ?? null, $pg['gelar_belakang'] ?? null),
                'is_examiner'  => true,
            ];
        }

        if (!empty($ta['dosen_pembimbing_id'])) {
            $panel[] = [
                'dosen_id'     => (string) $ta['dosen_pembimbing_id'],
                'role_key'     => 'pembimbing',
                'peran_label'  => 'Dosen Pembimbing',
                'nama_lengkap' => $this->formatDosenFullName($ta['pembimbing_nama'] ?? null, $ta['pembimbing_gelar_depan'] ?? null, $ta['pembimbing_gelar_belakang'] ?? null),
                'is_examiner'  => false,
            ];
        }

        return $panel;
    }

    /**
     * Ambil data revisi skripsi aktif/terbaru beserta status persetujuan 3 penguji & pembimbing.
     */
    public function getRevisiSkripsi(string $tugasAkhirId): ?array
    {
        if (!Uuid::isValid($tugasAkhirId)) {
            return null;
        }

        $stmt = $this->db->prepare('
            SELECT r.*,
                   d.nama_lengkap AS pembimbing_nama,
                   d.gelar_depan AS pembimbing_gelar_depan,
                   d.gelar_belakang AS pembimbing_gelar_belakang
            FROM revisi_skripsi r
            JOIN dosen d ON d.id = r.dosen_id AND d.deleted_at IS NULL
            WHERE r.tugas_akhir_id = ?
            ORDER BY r.created_at DESC
        ');
        $stmt->execute([$tugasAkhirId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        if (empty($rows)) {
            return null;
        }

        $byDosen = [];
        foreach ($rows as $r) {
            $dId = (string) $r['dosen_id'];
            if (!isset($byDosen[$dId])) {
                $byDosen[$dId] = $r;
            }
        }

        $panel = $this->getPanelDosen($tugasAkhirId);

        $approvals = [];
        $examinerTotal = 0;
        $examinerApproved = 0;
        $pembimbingApproved = false;
        $activeRejections = [];

        foreach ($panel as $member) {
            $dId = $member['dosen_id'];
            $peranLabel = $member['peran_label'];
            $revRow = $byDosen[$dId] ?? null;
            $approvalStatus = $revRow !== null ? trim((string) ($revRow['approval_status'] ?? 'menunggu')) : 'menunggu';
            $approved = $revRow !== null && ($approvalStatus === 'disetujui' || $this->toBool($revRow['status']));
            $rejected = !$approved && $revRow !== null && $approvalStatus === 'ditolak';

            $rejectionNote = '';
            if ($rejected) {
                $rejectionNote = trim((string) ($revRow['catatan_penolakan'] ?? ''));
                if ($rejectionNote === '') {
                    $rejectionNote = "Revisi skripsi ditolak oleh {$peranLabel}. Mahasiswa wajib mengirim ulang catatan revisi.";
                }
                $activeRejections[] = [
                    'dosen_id'     => $dId,
                    'peran_label'  => $peranLabel,
                    'nama_lengkap' => $member['nama_lengkap'],
                    'aktivitas'    => "Penolakan Revisi Skripsi ({$peranLabel})",
                    'keterangan'   => $rejectionNote,
                    'created_at'   => (string) ($revRow['updated_at'] ?? $revRow['created_at'] ?? ''),
                ];
            }

            if ($member['is_examiner']) {
                $examinerTotal++;
                if ($approved) {
                    $examinerApproved++;
                }
            } else {
                $pembimbingApproved = $approved;
            }

            $approvals[] = [
                'dosen_id'       => $dId,
                'role_key'       => $member['role_key'],
                'peran_label'    => $peranLabel,
                'nama_lengkap'   => $member['nama_lengkap'],
                'is_examiner'    => $member['is_examiner'],
                'approved'       => $approved,
                'rejected'       => $rejected,
                'rejection_note' => $rejectionNote,
            ];
        }

        $allExaminersApproved = $examinerTotal > 0 && $examinerApproved >= $examinerTotal;
        $allApproved = $allExaminersApproved && $pembimbingApproved;

        $primary = $rows[0];
        $primary['approvals'] = $approvals;
        $primary['examiner_approved_count'] = $examinerApproved;
        $primary['examiner_total_count'] = $examinerTotal;
        $primary['all_examiners_approved'] = $allExaminersApproved;
        $primary['pembimbing_approved'] = $pembimbingApproved;
        $primary['is_accepted'] = $allApproved;
        $primary['has_rejection'] = !empty($activeRejections);
        $primary['rejections'] = $activeRejections;

        if (!empty($activeRejections)) {
            $primary['catatan_dosen'] = implode("\n", array_map(
                static fn (array $rj): string => trim((string) ($rj['peran_label'] ?? '') . ': ' . (string) ($rj['keterangan'] ?? '')),
                $activeRejections
            ));
        } else {
            $primary['catatan_dosen'] = '';
        }

        if ($allApproved) {
            $primary['status_label'] = 'Disetujui Semua (Lulus)';
            $primary['status_badge'] = 'border-emerald-200 bg-emerald-50 text-emerald-800';
            $primary['status_code']  = 'disetujui';
        } elseif (!empty($activeRejections)) {
            $primary['status_label'] = 'Ditolak (' . count($activeRejections) . ' Dosen) - Perlu Kirim Ulang';
            $primary['status_badge'] = 'border-red-200 bg-red-50 text-red-800';
            $primary['status_code']  = 'ditolak';
        } elseif ($allExaminersApproved) {
            $primary['status_label'] = 'Menunggu Pembimbing (Penutup)';
            $primary['status_badge'] = 'border-blue-200 bg-blue-50 text-blue-800';
            $primary['status_code']  = 'menunggu_pembimbing';
        } else {
            $primary['status_label'] = "Menunggu Review Penguji ({$examinerApproved}/{$examinerTotal})";
            $primary['status_badge'] = 'border-amber-200 bg-amber-50 text-amber-800';
            $primary['status_code']  = 'menunggu_review';
        }

        $primary['tanggal_submit'] = !empty($primary['created_at']) ? date('d F Y H:i', strtotime((string) $primary['created_at'])) : '-';

        return $primary;
    }

    /**
     * Ajukan hasil revisi skripsi oleh mahasiswa untuk keempat dosen (Ketua Penguji, Penguji 2, Penguji 3, Pembimbing).
     * Mengirim ulang hanya memperbarui entri dosen yang belum menyetujui (status = FALSE), tanpa memengaruhi status dosen yang sudah menyetujui.
     */
    public function ajukanRevisi(
        string $tugasAkhirId,
        string $catatan,
        string $userId
    ): bool {
        if (!Uuid::isValid($tugasAkhirId)) {
            throw new InvalidArgumentException('ID tugas akhir tidak valid.');
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $taStmt = $this->db->prepare('SELECT status FROM tugas_akhir WHERE id = ? AND deleted_at IS NULL FOR UPDATE');
            $taStmt->execute([$tugasAkhirId]);
            $taStatus = (string) ($taStmt->fetchColumn() ?: '');
            if ($taStatus !== 'revisi_skripsi') {
                throw new RuntimeException('Revisi skripsi tidak dapat diajukan pada status tugas akhir saat ini.');
            }

            $panel = $this->getPanelDosen($tugasAkhirId);
            if (empty($panel)) {
                throw new RuntimeException('Dewan penguji atau dosen pembimbing tugas akhir ini belum lengkap.');
            }
            $findStmt = $this->db->prepare('
                SELECT id, status, approval_status
                FROM revisi_skripsi
                WHERE tugas_akhir_id = ?
                  AND dosen_id = ?
                ORDER BY created_at DESC
                LIMIT 1
                FOR UPDATE
            ');
            $updStmt = $this->db->prepare("
                UPDATE revisi_skripsi
                SET catatan = ?,
                    approval_status = 'menunggu',
                    catatan_penolakan = NULL,
                    created_at = CURRENT_TIMESTAMP,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
                  AND status = FALSE
                  AND approval_status <> 'disetujui'
            ");
            $insStmt = $this->db->prepare("
                INSERT INTO revisi_skripsi (
                    id, dosen_id, tugas_akhir_id, status, approval_status, catatan_penolakan, catatan, created_at, updated_at
                ) VALUES (
                    ?, ?, ?, FALSE, 'menunggu', NULL, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
                )
            ");

            $affectedIds = [];
            $isResubmit = false;
            $rejectedExaminerDosenIds = [];
            $rejectedPembimbingDosenId = null;
            $initialExaminerDosenIds = [];
            $resubmitFallbackDosenIds = [];
            foreach ($panel as $member) {
                $dosenId = (string) $member['dosen_id'];
                if (!Uuid::isValid($dosenId)) {
                    continue;
                }

                $findStmt->execute([$tugasAkhirId, $dosenId]);
                $existing = $findStmt->fetch(PDO::FETCH_ASSOC);

                if ($existing) {
                    $isResubmit = true;
                    // Pertahankan baris dosen yang sudah menyetujui (status = TRUE) tanpa diubah
                    if (($existing['approval_status'] ?? '') === 'disetujui' || $this->toBool($existing['status'])) {
                        continue;
                    }
                    if (($existing['approval_status'] ?? '') === 'ditolak') {
                        if (!empty($member['is_examiner'])) {
                            $rejectedExaminerDosenIds[] = $dosenId;
                        } else {
                            $rejectedPembimbingDosenId = $dosenId;
                        }
                    }
                    $revisiId = (string) $existing['id'];
                    $updStmt->execute([$catatan, $revisiId]);
                    $resubmitFallbackDosenIds[] = $dosenId;
                } else {
                    if (!empty($member['is_examiner'])) {
                        $initialExaminerDosenIds[] = $dosenId;
                    }
                    $revisiId = Uuid::uuid4()->toString();
                    $insStmt->execute([$revisiId, $dosenId, $tugasAkhirId, $catatan]);
                    $resubmitFallbackDosenIds[] = $dosenId;
                }
                $affectedIds[] = $revisiId;
            }

            if (empty($affectedIds)) {
                throw new RuntimeException('Seluruh catatan revisi skripsi sudah disetujui atau tidak ada revisi yang perlu diajukan.');
            }

            $taCtx = LogTugasAkhirModel::getTugasAkhirContext($this->db, $tugasAkhirId);
            $mhsNama = (string) ($taCtx['mahasiswa_nama'] ?? 'Mahasiswa');

            if (!$isResubmit) {
                // #24: Pengajuan revisi skripsi awal -> ke Ketua Penguji, Penguji 2, Penguji 3
                $recipients = [];
                foreach ($initialExaminerDosenIds as $exDosenId) {
                    $dInfo = LogTugasAkhirModel::getDosenById($this->db, $exDosenId);
                    if ($dInfo !== null && !empty($dInfo['user_id'])) {
                        $recipients[] = ['user_id' => (string) $dInfo['user_id'], 'role' => 'dosen', 'url' => '/dosen/skripsi/revisi'];
                    }
                }
                LogTugasAkhirModel::notify(
                    $this->db,
                    $tugasAkhirId,
                    $userId,
                    'skripsi',
                    "{$mhsNama} mengajukan revisi skripsi",
                    'revisi_skripsi',
                    'revisi_skripsi',
                    $recipients,
                    $catatan
                );
            } else {
                // #26: Kirim ulang ke dosen penguji yang menolak
                if (!empty($rejectedExaminerDosenIds)) {
                    $exRecipients = [];
                    foreach ($rejectedExaminerDosenIds as $exDosenId) {
                        $dInfo = LogTugasAkhirModel::getDosenById($this->db, $exDosenId);
                        if ($dInfo !== null && !empty($dInfo['user_id'])) {
                            $exRecipients[] = ['user_id' => (string) $dInfo['user_id'], 'role' => 'dosen', 'url' => '/dosen/skripsi/revisi'];
                        }
                    }
                    LogTugasAkhirModel::notify(
                        $this->db,
                        $tugasAkhirId,
                        $userId,
                        'skripsi',
                        "{$mhsNama} mengirim ulang revisi skripsi",
                        'revisi_skripsi',
                        'revisi_skripsi',
                        $exRecipients,
                        $catatan
                    );
                }

                // #30: Kirim ulang ke dosen pembimbing jika sebelumnya ditolak pembimbing
                if ($rejectedPembimbingDosenId !== null) {
                    $pInfo = LogTugasAkhirModel::getDosenById($this->db, $rejectedPembimbingDosenId);
                    $pRecipients = ($pInfo !== null && !empty($pInfo['user_id']))
                        ? [['user_id' => (string) $pInfo['user_id'], 'role' => 'dosen', 'url' => '/dosen/skripsi/revisi']]
                        : [];
                    LogTugasAkhirModel::notify(
                        $this->db,
                        $tugasAkhirId,
                        $userId,
                        'skripsi',
                        "{$mhsNama} mengirim ulang revisi skripsi ke dosen pembimbing",
                        'revisi_skripsi',
                        'revisi_skripsi',
                        $pRecipients,
                        $catatan
                    );
                }

                // Fallback: kirim notifikasi ke seluruh slot yang ter-update/ter-insert jika tidak ada slot berstatus ditolak
                if (empty($rejectedExaminerDosenIds) && $rejectedPembimbingDosenId === null && !empty($resubmitFallbackDosenIds)) {
                    $fallbackRecipients = [];
                    foreach (array_unique($resubmitFallbackDosenIds) as $fDosenId) {
                        $dInfo = LogTugasAkhirModel::getDosenById($this->db, (string) $fDosenId);
                        if ($dInfo !== null && !empty($dInfo['user_id'])) {
                            $fallbackRecipients[] = ['user_id' => (string) $dInfo['user_id'], 'role' => 'dosen', 'url' => '/dosen/skripsi/revisi'];
                        }
                    }
                    LogTugasAkhirModel::notify(
                        $this->db,
                        $tugasAkhirId,
                        $userId,
                        'skripsi',
                        "{$mhsNama} memperbarui pengajuan revisi skripsi",
                        'revisi_skripsi',
                        'revisi_skripsi',
                        $fallbackRecipients,
                        $catatan
                    );
                }
            }

            if (!$hasOuterTx) {
                $this->db->commit();
            }

            return $isResubmit;
        } catch (Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function formatDosenFullName(?string $name, ?string $prefix, ?string $suffix): string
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
