<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/S3.php';
require_once __DIR__ . '/AuditTrailModel.php';

use Ramsey\Uuid\Uuid;

class MahasiswaPendaftaranSemproModel
{
    private PDO $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Dapatkan mahasiswa_id dari user_id yang sedang login.
     */
    public function mahasiswaIdForUser(string $userId): ?string
    {
        if (!Uuid::isValid($userId)) {
            return null;
        }

        $stmt = $this->db->prepare('
            SELECT id
            FROM mahasiswa
            WHERE user_id = ? AND deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? (string) $row['id'] : null;
    }

    /**
     * Ambil data tugas akhir utama milik mahasiswa beserta informasi tahun akademik, pembimbing, dan kelompok.
     */
    public function getTugasAkhirByMahasiswa(string $mahasiswaId): ?array
    {
        if (!Uuid::isValid($mahasiswaId)) {
            return null;
        }

        $stmt = $this->db->prepare('
            SELECT ta.*,
                   m.nim,
                   m.nama_lengkap AS mahasiswa_nama,
                   m.kelompok_id,
                   tak.tahun AS tahun_akademik_tahun,
                   tak.semester AS tahun_akademik_semester,
                   tak.open_sempro,
                   tak.close_sempro,
                   tak.min_sempro,
                   td.judul AS topik_judul,
                   d.nama_lengkap AS dosen_nama,
                   d.gelar_depan,
                   d.gelar_belakang
            FROM tugas_akhir ta
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = ta.tahun_akademik_id AND tak.deleted_at IS NULL
            LEFT JOIN topik_dosen td ON td.id = ta.topik_dosen_id AND td.deleted_at IS NULL
            LEFT JOIN dosen d ON d.id = ta.dosen_pembimbing_id AND d.deleted_at IS NULL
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

        $row['draft_proposal_url'] = $this->buildDraftUrl($row['draft_proposal'] ?? null);

        return $row;
    }

    /**
     * Ambil jadwal seminar proposal aktif milik mahasiswa atau kelompoknya.
     */
    public function getJadwalSemproByMahasiswa(string $mahasiswaId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT j.id AS jadwal_id,
                   j.tugas_akhir_id AS jadwal_tugas_akhir_id,
                   j.status AS jadwal_aktif,
                   j.type,
                   j.tanggal,
                   j.waktu_mulai,
                   j.waktu_selesai,
                   ta.id AS tugas_akhir_id,
                   ta.judul,
                   ta.status AS status_tugas_akhir,
                   dp.nama_lengkap AS pembimbing_nama,
                   dp.gelar_depan AS pembimbing_gelar_depan,
                   dp.gelar_belakang AS pembimbing_gelar_belakang,
                   l.gedung,
                   l.ruangan,
                   l.jenis_pelaksanaan,
                   l.link AS lokasi_link
            FROM mahasiswa m
            JOIN LATERAL (
                SELECT ta_sub.id, ta_sub.status, ta_sub.judul, ta_sub.dosen_pembimbing_id
                FROM tugas_akhir ta_sub
                WHERE ta_sub.mahasiswa_id = m.id
                  AND ta_sub.deleted_at IS NULL
                ORDER BY ta_sub.created_at DESC
                LIMIT 1
            ) member_ta ON TRUE
            LEFT JOIN kelompok k
                   ON k.id = m.kelompok_id
                  AND k.deleted_at IS NULL
            JOIN jadwal j
                  ON j.deleted_at IS NULL
                 AND j.status = TRUE
                 AND j.type = 'sempro'
                 AND (
                     j.tugas_akhir_id = member_ta.id 
                     OR (k.tugas_akhir_id IS NOT NULL AND j.tugas_akhir_id = k.tugas_akhir_id)
                     OR (m.kelompok_id IS NOT NULL AND EXISTS (
                         SELECT 1 FROM tugas_akhir ta_grp
                         JOIN mahasiswa m_grp ON m_grp.id = ta_grp.mahasiswa_id AND m_grp.deleted_at IS NULL
                         WHERE ta_grp.id = j.tugas_akhir_id AND m_grp.kelompok_id = m.kelompok_id AND ta_grp.deleted_at IS NULL
                     ))
                 )
            JOIN tugas_akhir ta
                  ON ta.id = j.tugas_akhir_id
                 AND ta.deleted_at IS NULL
            LEFT JOIN dosen dp
                   ON dp.id = ta.dosen_pembimbing_id
                  AND dp.deleted_at IS NULL
            LEFT JOIN lokasi l
                   ON l.id = j.lokasi_id
                  AND l.deleted_at IS NULL
            WHERE m.id = ?
              AND m.deleted_at IS NULL
            ORDER BY j.tanggal DESC, j.waktu_mulai DESC, j.created_at DESC
            LIMIT 1
        ");
        $stmt->execute([$mahasiswaId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        // Ambil data penguji
        $taskIds = array_values(array_unique(array_filter([
            (string) $row['jadwal_tugas_akhir_id'],
            (string) ($row['tugas_akhir_id'] ?? ''),
        ])));
        $placeholders = implode(', ', array_fill(0, count($taskIds), '?'));
        $pengujiStmt = $this->db->prepare("
            SELECT pg.tugas_akhir_id,
                   pg.kategori,
                   pg.peran,
                   d.id AS dosen_id,
                   d.nama_lengkap,
                   d.gelar_depan,
                   d.gelar_belakang
            FROM penguji pg
            JOIN dosen d ON d.id = pg.dosen_id AND d.deleted_at IS NULL
            WHERE pg.tugas_akhir_id IN ({$placeholders})
              AND pg.deleted_at IS NULL
              AND pg.kategori = 'sempro'
            ORDER BY CASE WHEN LOWER(pg.peran) LIKE '%ketua%' THEN 0 ELSE 1 END,
                     pg.created_at ASC
        ");
        $pengujiStmt->execute($taskIds);
        $pengujiRows = $pengujiStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $seenExaminers = [];
        $row['penguji'] = [];
        foreach ($pengujiRows as $examiner) {
            $dosenId = (string) $examiner['dosen_id'];
            if (isset($seenExaminers[$dosenId])) {
                continue;
            }
            $seenExaminers[$dosenId] = true;
            $name = trim(
                (!empty($examiner['gelar_depan']) ? $examiner['gelar_depan'] . ' ' : '')
                . (string) $examiner['nama_lengkap']
                . (!empty($examiner['gelar_belakang']) ? ', ' . $examiner['gelar_belakang'] : '')
            );
            $row['penguji'][] = [
                'nama'  => $name,
                'peran' => (string) ($examiner['peran'] ?? 'Penguji'),
            ];
        }

        $row['pembimbing'] = trim(
            (!empty($row['pembimbing_gelar_depan']) ? $row['pembimbing_gelar_depan'] . ' ' : '')
            . (string) ($row['pembimbing_nama'] ?? '')
            . (!empty($row['pembimbing_gelar_belakang']) ? ', ' . $row['pembimbing_gelar_belakang'] : '')
        );

        $row['lokasi_label'] = trim((string) ($row['gedung'] ?? '') . ' - ' . (string) ($row['ruangan'] ?? ''), ' -');

        return $row;
    }

    /**
     * Buat presigned URL untuk file draft proposal di S3.
     */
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
            error_log('MahasiswaPendaftaranSemproModel::buildDraftUrl error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Ambil daftar anggota (1 orang jika individu, atau seluruh anggota jika kelompok)
     * beserta status verifikasi masing-masing pada tahun akademik yang sama.
     */
    public function getGroupMembersWithVerification(string $mahasiswaId, ?string $kelompokId, string $tahunAkademikId): array
    {
        if ($kelompokId !== null && Uuid::isValid($kelompokId)) {
            $stmt = $this->db->prepare('
                SELECT m.id AS mahasiswa_id,
                       m.user_id,
                       m.nim,
                       m.nama_lengkap
                FROM mahasiswa m
                WHERE m.kelompok_id = ?
                  AND m.deleted_at IS NULL
                ORDER BY m.nama_lengkap ASC
            ');
            $stmt->execute([$kelompokId]);
        } else {
            $stmt = $this->db->prepare('
                SELECT m.id AS mahasiswa_id,
                       m.user_id,
                       m.nim,
                       m.nama_lengkap
                FROM mahasiswa m
                WHERE m.id = ?
                  AND m.deleted_at IS NULL
                LIMIT 1
            ');
            $stmt->execute([$mahasiswaId]);
        }

        $members = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $result  = [];

        foreach ($members as $member) {
            $taStmt = $this->db->prepare('
                SELECT id, status, draft_proposal, tahun_akademik_id, updated_at
                FROM tugas_akhir
                WHERE mahasiswa_id = ?
                  AND deleted_at IS NULL
                ORDER BY created_at DESC
                LIMIT 1
            ');
            $taStmt->execute([$member['mahasiswa_id']]);
            $memberTa = $taStmt->fetch(PDO::FETCH_ASSOC);

            if (!$memberTa) {
                $result[] = [
                    'mahasiswa_id'             => (string) $member['mahasiswa_id'],
                    'tugas_akhir_id'           => null,
                    'nama'                     => (string) $member['nama_lengkap'],
                    'nim'                      => (string) $member['nim'],
                    'status_ta'                => null,
                    'jumlah_bimbingan'         => 0,
                    'min_bimbingan'            => 3,
                    'jumlah_penolakan'         => 0,
                    'jumlah_penolakan_dosen'   => 0,
                    'jumlah_penolakan_penguji' => 0,
                    'pernah_ditolak'           => false,
                    'pernah_ditolak_dosen'     => false,
                    'pernah_ditolak_penguji'   => false,
                    'bimbingan_cukup'          => false,
                    'draft_proposal'           => null,
                    'draft_proposal_url'       => null,
                    'draft_tersedia'           => false,
                    'draft_terbaru'            => false,
                    'status_persetujuan_dosen' => 'belum_diajukan',
                    'sudah_daftar'             => false,
                    'terverifikasi'            => false,
                    'siap_daftar'              => false,
                    'alasan_belum_siap'        => 'Belum mengajukan tugas akhir.',
                ];
                continue;
            }

            $taId         = (string) $memberTa['id'];
            $taStatus     = (string) $memberTa['status'];
            $taTahunId    = (string) ($memberTa['tahun_akademik_id'] ?: $tahunAkademikId);
            $draftKey     = !empty($memberTa['draft_proposal']) ? (string) $memberTa['draft_proposal'] : null;

            // 1. Hitung jumlah bimbingan sempro yang diterima pada tahun akademik yang sama
            $bimStmt = $this->db->prepare("
                SELECT COUNT(*)
                FROM bimbingan
                WHERE tugas_akhir_id = ?
                  AND tahun_akademik_id = ?
                  AND tipe = 'sempro'
                  AND status = 'diterima'
                  AND deleted_at IS NULL
            ");
            $bimStmt->execute([$taId, $taTahunId]);
            $jumlahBimbingan = (int) $bimStmt->fetchColumn();

            // 2. Cek histori penolakan (baik oleh dosen pembimbing maupun penguji) di tahun akademik yang sama
            $rejectionInfo = $this->getRejectionHistory($taId, $taTahunId, $taStatus);
            $jumlahPenolakan = $rejectionInfo['count'];
            $jumlahPenolakanDosen = $rejectionInfo['advisor_count'];
            $jumlahPenolakanPenguji = $rejectionInfo['examiner_count'];
            $lastRejectionAt = $rejectionInfo['last_at'];
            $lastExaminerRejectionAt = $rejectionInfo['examiner_last_at'];
            $pernahDitolak = ($jumlahPenolakan > 0);
            $pernahDitolakDosen = ($jumlahPenolakanDosen > 0);
            $pernahDitolakPenguji = ($jumlahPenolakanPenguji > 0);

            // Minimum 3 kali + penolakan, atau jumlah bimbingan sebelum seminar + 1 jika tidak diterima penguji
            $minBimbingan = (int) ($rejectionInfo['min_bimbingan'] ?? (3 + $jumlahPenolakan));
            $bimbinganCukup = ($jumlahBimbingan >= $minBimbingan);

            // 3. Cek ketersediaan dan kebaruan draft proposal
            $draftTersedia = ($draftKey !== null);
            $draftTerbaru  = $this->isDraftLatest($taId, $draftKey, $lastRejectionAt, $memberTa['updated_at'] ?? null);

            // 4. Cek status persetujuan dosen pembimbing dan status pendaftaran seminar
            [$statusPersetujuan, $sudahDaftar] = $this->resolveApprovalAndRegistrationStatus(
                $taId,
                $taTahunId,
                $taStatus,
                $lastRejectionAt,
                $lastExaminerRejectionAt
            );

            $terverifikasi = $bimbinganCukup && $draftTersedia && $draftTerbaru;
            $siapDaftar    = $terverifikasi && ($statusPersetujuan === 'disetujui') && !$sudahDaftar;

            $reasons = [];
            if (!$bimbinganCukup) {
                $reasons[] = "Bimbingan {$jumlahBimbingan}/{$minBimbingan}";
            }
            if (!$draftTersedia) {
                $reasons[] = 'Draft belum diunggah';
            } elseif (!$draftTerbaru) {
                $reasons[] = 'Draft terbaru belum diunggah';
            }
            if ($statusPersetujuan === 'menunggu') {
                $reasons[] = 'Menunggu persetujuan pembimbing';
            } elseif ($statusPersetujuan === 'ditolak') {
                $reasons[] = 'Pengajuan ditolak pembimbing';
            } elseif ($statusPersetujuan === 'belum_diajukan') {
                $reasons[] = 'Belum diajukan ke pembimbing';
            }

            $result[] = [
                'mahasiswa_id'             => (string) $member['mahasiswa_id'],
                'tugas_akhir_id'           => $taId,
                'nama'                     => (string) $member['nama_lengkap'],
                'nim'                      => (string) $member['nim'],
                'status_ta'                => $taStatus,
                'jumlah_bimbingan'         => $jumlahBimbingan,
                'min_bimbingan'            => $minBimbingan,
                'jumlah_penolakan'         => $jumlahPenolakan,
                'jumlah_penolakan_dosen'   => $jumlahPenolakanDosen,
                'jumlah_penolakan_penguji' => $jumlahPenolakanPenguji,
                'pernah_ditolak'           => $pernahDitolak,
                'pernah_ditolak_dosen'     => $pernahDitolakDosen,
                'pernah_ditolak_penguji'   => $pernahDitolakPenguji,
                'bimbingan_cukup'          => $bimbinganCukup,
                'draft_proposal'           => $draftKey,
                'draft_proposal_url'       => $this->buildDraftUrl($draftKey),
                'draft_tersedia'           => $draftTersedia,
                'draft_terbaru'            => $draftTerbaru,
                'status_persetujuan_dosen' => $statusPersetujuan,
                'sudah_daftar'             => $sudahDaftar,
                'terverifikasi'            => $terverifikasi,
                'siap_daftar'              => $siapDaftar,
                'alasan_belum_siap'        => implode(', ', $reasons),
            ];
        }

        return $result;
    }

    /**
     * Membandingkan dua timestamp secara presisi (termasuk mikrodetik PostgreSQL).
     */
    private function isAfterTimestamp(string $later, string $earlier): bool
    {
        try {
            return new \DateTimeImmutable($later) > new \DateTimeImmutable($earlier);
        } catch (\Throwable $e) {
            return strtotime($later) > strtotime($earlier);
        }
    }

    /**
     * Menghitung jumlah penolakan (baik dari dosen pembimbing maupun penguji) pada tahun akademik yang sama.
     */
    private function getRejectionHistory(string $tugasAkhirId, string $tahunAkademikId, string $currentStatus): array
    {
        // 1. Hitung penolakan oleh dosen pembimbing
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

        // 2. Hitung penolakan oleh penguji (dari log_tugas_akhir & jadwal terdahulu)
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

    /**
     * Mengecek apakah draft proposal sudah diperbarui setelah penolakan terakhir (pembimbing/penguji).
     */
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

        // Fallback apabila update dilakukan langsung tanpa log unggah
        if ($taUpdatedAt !== null) {
            return $this->isAfterTimestamp($taUpdatedAt, $lastRejectionAt);
        }

        return false;
    }

    /**
     * Menentukan status persetujuan dosen pembimbing dan status pendaftaran seminar.
     *
     * @return array{0: string, 1: bool} [$statusPersetujuan, $sudahDaftar]
     */
    private function resolveApprovalAndRegistrationStatus(
        string $tugasAkhirId,
        string $tahunAkademikId,
        string $taStatus,
        ?string $lastRejectionAt,
        ?string $lastExaminerRejectionAt
    ): array {
        // Cek apakah sudah pernah terdaftar di sesi/jadwal aktif sejak penolakan terakhir
        $regParams = [$tugasAkhirId];
        $regSql = "
            SELECT 1
            FROM log_tugas_akhir
            WHERE tugas_akhir_id = ?
              AND tipe = 'sempro'
              AND aktivitas = 'Pendaftaran Seminar Proposal'
        ";
        if ($lastRejectionAt !== null) {
            $regSql .= ' AND created_at > ?';
            $regParams[] = $lastRejectionAt;
        }
        $regSql .= ' LIMIT 1';
        $regStmt = $this->db->prepare($regSql);
        $regStmt->execute($regParams);
        $hasRegisterLog = (bool) $regStmt->fetchColumn();

        $jadwalStmt = $this->db->prepare("
            SELECT 1
            FROM jadwal
            WHERE tugas_akhir_id = ?
              AND tahun_akademik_id = ?
              AND type = 'sempro'
              AND status = TRUE
              AND deleted_at IS NULL
            LIMIT 1
        ");
        $jadwalStmt->execute([$tugasAkhirId, $tahunAkademikId]);
        $hasActiveJadwal = (bool) $jadwalStmt->fetchColumn();

        if (in_array($taStatus, ['revisi_proposal', 'bimbingan_skripsi', 'sidang_skripsi', 'revisi_skripsi', 'lulus'], true)) {
            return ['disetujui', true];
        }

        if ($taStatus === 'seminar_proposal') {
            return ['disetujui', $hasRegisterLog || $hasActiveJadwal];
        }

        // Ambil histori pengajuan & keputusan pembimbing setelah penolakan penguji terakhir (jika ada)
        $logParams = [$tugasAkhirId];
        $logSql = "
            SELECT aktivitas, status_lama, status_baru, created_at
            FROM log_tugas_akhir
            WHERE tugas_akhir_id = ?
              AND tipe = 'sempro'
        ";
        if ($lastExaminerRejectionAt !== null) {
            $logSql .= ' AND created_at > ?';
            $logParams[] = $lastExaminerRejectionAt;
        }
        $logSql .= ' ORDER BY created_at DESC';
        $logStmt = $this->db->prepare($logSql);
        $logStmt->execute($logParams);
        $logs = $logStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $latestDecision = null;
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
            if ($latestDecision === 'disetujui') {
                return ['disetujui', false];
            }
            if ($latestDecision === 'ditolak') {
                return ['ditolak', false];
            }
            if ($sawDraftUpload) {
                return ['belum_diajukan', false];
            }
            return ['menunggu', false];
        }

        // Status masih bimbingan_proposal
        if ($latestDecision === 'ditolak') {
            return ['ditolak', false];
        }

        return ['belum_diajukan', false];
    }

    /**
     * Memperbarui draft_proposal pada tugas_akhir mahasiswa (atau anggota kelompok pada tahap persiapan).
     * Mengembalikan daftar key draft lama yang tidak lagi direferensikan agar dapat dibersihkan dari S3.
     */
    public function uploadDraftProposal(string $mahasiswaId, ?string $kelompokId, string $userId, string $s3Key): array
    {
        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            if ($kelompokId !== null && Uuid::isValid($kelompokId)) {
                $stmt = $this->db->prepare("
                    SELECT ta.id, ta.mahasiswa_id, ta.tahun_akademik_id, ta.status, ta.draft_proposal
                    FROM tugas_akhir ta
                    JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
                    WHERE m.kelompok_id = ?
                      AND ta.deleted_at IS NULL
                      AND ta.status IN ('bimbingan_proposal', 'pengajuan_seminar')
                    FOR UPDATE OF ta
                ");
                $stmt->execute([$kelompokId]);
            } else {
                $stmt = $this->db->prepare("
                    SELECT ta.id, ta.mahasiswa_id, ta.tahun_akademik_id, ta.status, ta.draft_proposal
                    FROM tugas_akhir ta
                    WHERE ta.mahasiswa_id = ?
                      AND ta.deleted_at IS NULL
                      AND ta.status IN ('bimbingan_proposal', 'pengajuan_seminar')
                    FOR UPDATE OF ta
                ");
                $stmt->execute([$mahasiswaId]);
            }

            $targets = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            if (empty($targets)) {
                if (!$hasOuterTx && $this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                throw new RuntimeException('Data tugas akhir tidak ditemukan atau sudah melewati tahap pengajuan sempro.');
            }

            $eligibleTargets = [];
            $hasLockedApproval = false;
            foreach ($targets as $target) {
                $taId      = (string) $target['id'];
                $taStatus  = (string) $target['status'];
                $taTahunId = (string) $target['tahun_akademik_id'];
                $rejection = $this->getRejectionHistory($taId, $taTahunId, $taStatus);
                [$statusPersetujuan, $sudahDaftar] = $this->resolveApprovalAndRegistrationStatus(
                    $taId,
                    $taTahunId,
                    $taStatus,
                    $rejection['last_at'],
                    $rejection['examiner_last_at']
                );

                if ($sudahDaftar) {
                    continue;
                }
                if (in_array($statusPersetujuan, ['menunggu', 'disetujui'], true)) {
                    $hasLockedApproval = true;
                    if ((string) $target['mahasiswa_id'] === $mahasiswaId) {
                        if (!$hasOuterTx && $this->db->inTransaction()) {
                            $this->db->rollBack();
                        }
                        throw new DomainException('Draft proposal tidak dapat diganti karena pengajuan Anda sedang menunggu persetujuan atau telah disetujui dosen pembimbing.');
                    }
                    continue;
                }

                $eligibleTargets[] = $target;
            }

            if (empty($eligibleTargets)) {
                if (!$hasOuterTx && $this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                if ($hasLockedApproval) {
                    throw new DomainException('Draft proposal tidak dapat diganti karena pengajuan sedang menunggu persetujuan atau telah disetujui dosen pembimbing.');
                }
                throw new RuntimeException('Tidak ada anggota dalam tahap persiapan seminar yang perlu diperbarui draft proposalnya.');
            }

            $updateStmt = $this->db->prepare("
                UPDATE tugas_akhir
                SET draft_proposal = ?,
                    status = 'bimbingan_proposal',
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");

            $logStmt = $this->db->prepare("
                INSERT INTO log_tugas_akhir (
                    id, tugas_akhir_id, user_id, tipe, aktivitas,
                    status_lama, status_baru, keterangan, created_at
                ) VALUES (?, ?, ?, 'sempro', 'Unggah draft proposal', ?, 'bimbingan_proposal', ?, CURRENT_TIMESTAMP)
            ");

            $oldKeysCandidate = [];
            foreach ($eligibleTargets as $target) {
                $taId      = (string) $target['id'];
                $taStatus  = (string) $target['status'];
                $oldKey    = !empty($target['draft_proposal']) ? (string) $target['draft_proposal'] : null;

                if ($oldKey !== null && $oldKey !== $s3Key) {
                    $oldKeysCandidate[] = $oldKey;
                }

                $updateStmt->execute([$s3Key, $taId]);
                $logStmt->execute([
                    Uuid::uuid4()->toString(),
                    $taId,
                    $userId,
                    $taStatus,
                    'Mahasiswa mengunggah draft proposal seminar terbaru ke penyimpanan S3.',
                ]);

                AuditTrailModel::log('UPDATE', 'tugas_akhir', [
                    'id'             => $taId,
                    'draft_proposal' => $s3Key,
                    'status'         => 'bimbingan_proposal',
                ], [
                    'id'             => $taId,
                    'draft_proposal' => $oldKey,
                    'status'         => $taStatus,
                ], $userId, $this->db);
            }

            // Pastikan old key hanya dihapus jika tidak lagi direferensikan baris tugas_akhir lain
            $keysToDelete = [];
            $checkRefStmt = $this->db->prepare('
                SELECT COUNT(*) FROM tugas_akhir WHERE draft_proposal = ? AND deleted_at IS NULL
            ');
            foreach (array_unique($oldKeysCandidate) as $candidateKey) {
                $checkRefStmt->execute([$candidateKey]);
                if (((int) $checkRefStmt->fetchColumn()) === 0) {
                    $keysToDelete[] = $candidateKey;
                }
            }

            if (!$hasOuterTx) {
                $this->db->commit();
            }

            return $keysToDelete;
        } catch (\Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Mengirim pengajuan maju seminar proposal ke dosen pembimbing (status -> pengajuan_seminar).
     */
    public function ajukanSeminar(array $tugasAkhirIds, string $userId): bool
    {
        if (empty($tugasAkhirIds)) {
            return false;
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $lockStmt = $this->db->prepare("
                SELECT id, tahun_akademik_id, status, draft_proposal, updated_at, dosen_pembimbing_id
                FROM tugas_akhir
                WHERE id = ?
                  AND deleted_at IS NULL
                  AND status IN ('bimbingan_proposal', 'pengajuan_seminar')
                FOR UPDATE
            ");

            $bimStmt = $this->db->prepare("
                SELECT COUNT(*)
                FROM bimbingan
                WHERE tugas_akhir_id = ?
                  AND tahun_akademik_id = ?
                  AND tipe = 'sempro'
                  AND status = 'diterima'
                  AND deleted_at IS NULL
            ");

            $updateStmt = $this->db->prepare("
                UPDATE tugas_akhir
                SET status = 'pengajuan_seminar', updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");

            $logStmt = $this->db->prepare("
                INSERT INTO log_tugas_akhir (
                    id, tugas_akhir_id, user_id, tipe, aktivitas,
                    status_lama, status_baru, keterangan, created_at
                ) VALUES (?, ?, ?, 'sempro', 'Pengajuan Mau Seminar Proposal', ?, 'pengajuan_seminar', ?, CURRENT_TIMESTAMP)
            ");

            $updatedCount = 0;
            foreach ($tugasAkhirIds as $taId) {
                if (!Uuid::isValid((string) $taId)) {
                    continue;
                }

                $lockStmt->execute([$taId]);
                $row = $lockStmt->fetch(PDO::FETCH_ASSOC);
                if (!$row || empty($row['dosen_pembimbing_id'])) {
                    continue;
                }

                $oldStatus  = (string) $row['status'];
                $taTahunId  = (string) $row['tahun_akademik_id'];
                $draftKey   = !empty($row['draft_proposal']) ? (string) $row['draft_proposal'] : null;
                $rejection  = $this->getRejectionHistory((string) $taId, $taTahunId, $oldStatus);
                [$statusPersetujuan, $sudahDaftar] = $this->resolveApprovalAndRegistrationStatus(
                    (string) $taId,
                    $taTahunId,
                    $oldStatus,
                    $rejection['last_at'],
                    $rejection['examiner_last_at']
                );

                if ($sudahDaftar || in_array($statusPersetujuan, ['menunggu', 'disetujui'], true)) {
                    continue;
                }

                $bimStmt->execute([$taId, $taTahunId]);
                $jumlahBimbingan = (int) $bimStmt->fetchColumn();
                $minBimbingan    = (int) ($rejection['min_bimbingan'] ?? (3 + $rejection['count']));
                if ($jumlahBimbingan < $minBimbingan || $draftKey === null) {
                    continue;
                }
                if (!$this->isDraftLatest((string) $taId, $draftKey, $rejection['last_at'], $row['updated_at'] ?? null)) {
                    continue;
                }

                $updateStmt->execute([$taId]);

                $logStmt->execute([
                    Uuid::uuid4()->toString(),
                    $taId,
                    $userId,
                    $oldStatus,
                    'Pengajuan Mau Seminar Proposal dikirim ke dosen pembimbing.',
                ]);

                AuditTrailModel::log('UPDATE', 'tugas_akhir', [
                    'id'     => $taId,
                    'status' => 'pengajuan_seminar',
                ], [
                    'id'     => $taId,
                    'status' => $oldStatus,
                ], $userId, $this->db);

                $updatedCount++;
            }

            if ($updatedCount === 0) {
                if (!$hasOuterTx && $this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                return false;
            }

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
     * Mendaftarkan peserta yang dipilih ke tahap seminar proposal (status -> seminar_proposal).
     */
    public function daftarSeminar(array $tugasAkhirIds, string $userId): bool
    {
        if (empty($tugasAkhirIds)) {
            return false;
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $lockStmt = $this->db->prepare("
                SELECT id, tahun_akademik_id, status, draft_proposal, updated_at
                FROM tugas_akhir
                WHERE id = ?
                  AND deleted_at IS NULL
                  AND status IN ('bimbingan_proposal', 'pengajuan_seminar', 'seminar_proposal')
                FOR UPDATE
            ");

            $bimStmt = $this->db->prepare("
                SELECT COUNT(*)
                FROM bimbingan
                WHERE tugas_akhir_id = ?
                  AND tahun_akademik_id = ?
                  AND tipe = 'sempro'
                  AND status = 'diterima'
                  AND deleted_at IS NULL
            ");

            $updateStmt = $this->db->prepare("
                UPDATE tugas_akhir
                SET status = 'seminar_proposal', updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");

            $logStmt = $this->db->prepare("
                INSERT INTO log_tugas_akhir (
                    id, tugas_akhir_id, user_id, tipe, aktivitas,
                    status_lama, status_baru, keterangan, created_at
                ) VALUES (?, ?, ?, 'sempro', 'Pendaftaran Seminar Proposal', ?, 'seminar_proposal', ?, CURRENT_TIMESTAMP)
            ");

            $registeredCount = 0;
            foreach ($tugasAkhirIds as $taId) {
                if (!Uuid::isValid((string) $taId)) {
                    continue;
                }

                $lockStmt->execute([$taId]);
                $row = $lockStmt->fetch(PDO::FETCH_ASSOC);
                if (!$row) {
                    continue;
                }

                $oldStatus = (string) $row['status'];
                $taTahunId = (string) $row['tahun_akademik_id'];
                $draftKey  = !empty($row['draft_proposal']) ? (string) $row['draft_proposal'] : null;
                $rejection = $this->getRejectionHistory((string) $taId, $taTahunId, $oldStatus);
                [$statusPersetujuan, $sudahDaftar] = $this->resolveApprovalAndRegistrationStatus(
                    (string) $taId,
                    $taTahunId,
                    $oldStatus,
                    $rejection['last_at'],
                    $rejection['examiner_last_at']
                );

                $bimStmt->execute([$taId, $taTahunId]);
                $jumlahBimbingan = (int) $bimStmt->fetchColumn();
                $minBimbingan    = (int) ($rejection['min_bimbingan'] ?? (3 + $rejection['count']));
                $draftTerbaru    = $this->isDraftLatest((string) $taId, $draftKey, $rejection['last_at'], $row['updated_at'] ?? null);

                if ($sudahDaftar || $statusPersetujuan !== 'disetujui' || $jumlahBimbingan < $minBimbingan || $draftKey === null || !$draftTerbaru) {
                    if (!$hasOuterTx && $this->db->inTransaction()) {
                        $this->db->rollBack();
                    }
                    throw new DomainException('Pendaftaran tidak dapat diproses karena verifikasi atau persetujuan pembimbing belum terpenuhi.');
                }

                $updateStmt->execute([$taId]);

                $logStmt->execute([
                    Uuid::uuid4()->toString(),
                    $taId,
                    $userId,
                    $oldStatus,
                    'Mahasiswa mendaftarkan sesi seminar proposal setelah seluruh verifikasi terpenuhi.',
                ]);

                AuditTrailModel::log('UPDATE', 'tugas_akhir', [
                    'id'     => $taId,
                    'status' => 'seminar_proposal',
                ], [
                    'id'     => $taId,
                    'status' => $oldStatus,
                ], $userId, $this->db);

                $registeredCount++;
            }

            if ($registeredCount === 0) {
                if (!$hasOuterTx && $this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                return false;
            }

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
}

