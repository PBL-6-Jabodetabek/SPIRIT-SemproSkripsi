<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/S3.php';
require_once __DIR__ . '/AuditTrailModel.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class MahasiswaPendaftaranSkripsiModel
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
     * Ambil data tugas akhir aktif milik mahasiswa beserta informasi tahun akademik, pembimbing, dan sertifikat.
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
                   m.sertifikat AS mahasiswa_sertifikat_raw,
                   tak.tahun AS tahun_akademik_tahun,
                   tak.semester AS tahun_akademik_semester,
                   tak.open_skripsi,
                   tak.close_skripsi,
                   tak.min_skripsi,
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

        $row['sertifikat_list'] = $this->parseSertifikat($row['mahasiswa_sertifikat_raw'] ?? null);

        return $row;
    }

    /**
     * Parse string / array JSONB sertifikat mahasiswa dan generate presigned URL.
     *
     * @return array<int, array{key: string, name: string, uploaded_at: ?string, status: string, catatan: ?string, url: ?string}>
     */
    public function parseSertifikat(mixed $raw): array
    {
        if (empty($raw)) {
            return [];
        }

        $list = [];
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $list = is_array($decoded) ? $decoded : [];
        } elseif (is_array($raw)) {
            $list = $raw;
        }

        $result = [];
        foreach ($list as $item) {
            if (!is_array($item)) {
                continue;
            }

            $key = trim((string) ($item['key'] ?? ''));
            if ($key === '') {
                continue;
            }

            $name = trim((string) ($item['name'] ?? 'Sertifikat'));
            $uploadedAt = !empty($item['uploaded_at']) ? (string) $item['uploaded_at'] : null;
            $status = strtolower(trim((string) ($item['status'] ?? 'menunggu')));
            if (!in_array($status, ['valid', 'tidak_valid', 'menunggu'], true)) {
                $status = 'menunggu';
            }
            $catatan = !empty($item['catatan']) ? trim((string) $item['catatan']) : null;

            $url = null;
            try {
                $url = S3::getPresignedUrl($key);
            } catch (\Throwable $e) {
                error_log('MahasiswaPendaftaranSkripsiModel::parseSertifikat presigned URL warning: ' . $e->getMessage());
            }

            $result[] = [
                'key'         => $key,
                'name'        => $name,
                'uploaded_at' => $uploadedAt,
                'status'      => $status,
                'catatan'     => $catatan,
                'url'         => $url,
            ];
        }

        return $result;
    }

    /**
     * Dapatkan ringkasan status sertifikat mahasiswa.
     *
     * @param array<int, array{status: string, ...}> $certs
     * @return array{
     *     total: int,
     *     has_minimum: bool,
     *     valid_count: int,
     *     rejected_count: int,
     *     pending_count: int,
     *     is_valid: bool,
     *     status_label: string,
     *     status_badge_class: string
     * }
     */
    public function getSertifikatSummary(array $certs): array
    {
        $total = count($certs);
        $validCount = 0;
        $rejectedCount = 0;
        $pendingCount = 0;

        foreach ($certs as $cert) {
            $status = $cert['status'] ?? 'menunggu';
            if ($status === 'valid') {
                $validCount++;
            } elseif ($status === 'tidak_valid') {
                $rejectedCount++;
            } else {
                $pendingCount++;
            }
        }

        $hasMinimum = ($total >= 1);
        $isValid = ($validCount > 0);

        if (!$hasMinimum) {
            $statusLabel = 'Belum Ada Sertifikat';
            $badgeClass  = 'border-red-200 bg-red-50 text-red-700';
        } elseif ($validCount > 0) {
            $statusLabel = 'Sertifikat Valid (' . $validCount . ' diterima)';
            $badgeClass  = 'border-emerald-200 bg-emerald-50 text-emerald-700';
        } elseif ($rejectedCount > 0 && $pendingCount === 0) {
            $statusLabel = 'Sertifikat Ditolak';
            $badgeClass  = 'border-red-200 bg-red-50 text-red-700';
        } else {
            $statusLabel = 'Menunggu Validasi Admin';
            $badgeClass  = 'border-amber-200 bg-amber-50 text-amber-800';
        }

        return [
            'total'              => $total,
            'has_minimum'        => $hasMinimum,
            'valid_count'        => $validCount,
            'rejected_count'     => $rejectedCount,
            'pending_count'      => $pendingCount,
            'is_valid'           => $isValid,
            'status_label'       => $statusLabel,
            'status_badge_class' => $badgeClass,
        ];
    }

    /**
     * Ambil histori penolakan sidang skripsi untuk tugas akhir pada tahun akademik tertentu.
     *
     * @return array{
     *     count: int,
     *     advisor_count: int,
     *     examiner_count: int,
     *     last_at: ?string,
     *     examiner_last_at: ?string,
     *     min_bimbingan: int
     * }
     */
    public function getRejectionHistory(string $tugasAkhirId, string $tahunAkademikId, string $currentStatus): array
    {
        $stmt = $this->db->prepare("
            SELECT l.aktivitas,
                   l.status_lama,
                   l.status_baru,
                   l.keterangan,
                   l.created_at
            FROM log_tugas_akhir l
            WHERE l.tugas_akhir_id = ?
              AND l.tipe = 'skripsi'
            ORDER BY l.created_at DESC
        ");
        $stmt->execute([$tugasAkhirId]);
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $advisorCount = 0;
        $examinerCount = 0;
        $lastAt = null;
        $examinerLastAt = null;

        foreach ($logs as $log) {
            $aktivitas = strtolower((string) ($log['aktivitas'] ?? ''));

            $isAdvisorReject = str_contains($aktivitas, 'ditolak pembimbing')
                || str_contains($aktivitas, 'pengajuan sidang ditolak pembimbing');

            $isExaminerReject = str_contains($aktivitas, 'tidak diterima')
                || str_contains($aktivitas, 'sidang ditolak penguji')
                || ((string) $log['status_lama'] === 'sidang_skripsi' && in_array((string) $log['status_baru'], ['bimbingan_skripsi', 'tidak_lulus'], true));

            if ($isAdvisorReject) {
                $advisorCount++;
                if ($lastAt === null) {
                    $lastAt = (string) $log['created_at'];
                }
            } elseif ($isExaminerReject) {
                $examinerCount++;
                if ($lastAt === null) {
                    $lastAt = (string) $log['created_at'];
                }
                if ($examinerLastAt === null) {
                    $examinerLastAt = (string) $log['created_at'];
                }
            }
        }

        $totalPenolakan = $advisorCount + $examinerCount;
        $minBimbingan = 8 + $totalPenolakan;

        return [
            'count'            => $totalPenolakan,
            'advisor_count'    => $advisorCount,
            'examiner_count'   => $examinerCount,
            'last_at'          => $lastAt,
            'examiner_last_at' => $examinerLastAt,
            'min_bimbingan'    => $minBimbingan,
        ];
    }

    /**
     * Dapatkan status persetujuan dosen pembimbing dan status registrasi skripsi saat ini.
     *
     * @return array{0: string, 1: bool} [status_persetujuan, sudah_daftar]
     */
    public function resolveApprovalStatus(string $tugasAkhirId, string $currentStatus): array
    {
        $stmt = $this->db->prepare("
            SELECT l.aktivitas,
                   l.status_lama,
                   l.status_baru,
                   l.created_at
            FROM log_tugas_akhir l
            WHERE l.tugas_akhir_id = ?
              AND l.tipe = 'skripsi'
            ORDER BY l.created_at DESC
        ");
        $stmt->execute([$tugasAkhirId]);
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $hasRegisterLog = false;
        $hasActiveJadwal = false;

        $jadwalStmt = $this->db->prepare("
            SELECT 1
            FROM jadwal
            WHERE tugas_akhir_id = ?
              AND type = 'skripsi'
              AND status = TRUE
              AND deleted_at IS NULL
            LIMIT 1
        ");
        $jadwalStmt->execute([$tugasAkhirId]);
        if ($jadwalStmt->fetchColumn()) {
            $hasActiveJadwal = true;
        }

        if (in_array($currentStatus, ['sidang_skripsi', 'revisi_skripsi', 'lulus'], true) || $hasActiveJadwal) {
            return ['disetujui', true];
        }

        if ($currentStatus !== 'bimbingan_skripsi') {
            return ['belum_diajukan', false];
        }

        $latestDecision = null;
        foreach ($logs as $log) {
            $aktivitas = strtolower((string) ($log['aktivitas'] ?? ''));

            if ((string) ($log['status_lama'] ?? '') === 'sidang_skripsi' && in_array((string) ($log['status_baru'] ?? ''), ['bimbingan_skripsi', 'tidak_lulus'], true)) {
                break;
            }
            if (str_contains($aktivitas, 'tidak diterima') || str_contains($aktivitas, 'sidang ditolak penguji')) {
                break;
            }

            if (str_contains($aktivitas, 'pendaftaran sidang skripsi') || str_contains($aktivitas, 'pendaftaran sidang')) {
                $hasRegisterLog = true;
            }

            if (str_contains($aktivitas, 'disetujui pembimbing')) {
                $latestDecision = 'disetujui';
                break;
            }

            if (str_contains($aktivitas, 'ditolak pembimbing')) {
                $latestDecision = 'ditolak';
                break;
            }

            if (str_contains($aktivitas, 'pengajuan mau sidang skripsi') || str_contains($aktivitas, 'pengajuan sidang')) {
                $latestDecision = 'menunggu';
                break;
            }
        }

        if ($latestDecision === 'disetujui') {
            return ['disetujui', $hasRegisterLog || $hasActiveJadwal];
        }

        if ($latestDecision === 'menunggu') {
            return ['menunggu', false];
        }

        if ($latestDecision === 'ditolak') {
            return ['ditolak', false];
        }

        return ['belum_diajukan', false];
    }

    /**
     * Ambil data anggota kelompok / diri sendiri beserta status verifikasi syarat pendaftaran skripsi.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getGroupMembersWithVerification(string $mahasiswaId, ?string $kelompokId, string $tahunAkademikId): array
    {
        if ($kelompokId !== null && trim($kelompokId) !== '' && Uuid::isValid($kelompokId)) {
            $stmt = $this->db->prepare('
                SELECT m.id AS mahasiswa_id,
                       m.nim,
                       m.nama_lengkap AS nama,
                       m.kelas,
                       m.kelompok_id,
                       m.sertifikat AS mahasiswa_sertifikat_raw,
                       ta.id AS tugas_akhir_id,
                       ta.judul,
                       ta.status AS status_ta,
                       ta.tahun_akademik_id,
                       ta.dosen_pembimbing_id,
                       ta.created_at,
                       ta.updated_at
                FROM mahasiswa m
                LEFT JOIN LATERAL (
                    SELECT ta_sub.id, ta_sub.judul, ta_sub.status, ta_sub.tahun_akademik_id,
                           ta_sub.dosen_pembimbing_id, ta_sub.created_at, ta_sub.updated_at
                    FROM tugas_akhir ta_sub
                    WHERE ta_sub.mahasiswa_id = m.id
                      AND ta_sub.deleted_at IS NULL
                    ORDER BY ta_sub.created_at DESC
                    LIMIT 1
                ) ta ON TRUE
                WHERE m.kelompok_id = ?
                  AND m.deleted_at IS NULL
                ORDER BY m.nama_lengkap ASC
            ');
            $stmt->execute([$kelompokId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } else {
            $stmt = $this->db->prepare('
                SELECT m.id AS mahasiswa_id,
                       m.nim,
                       m.nama_lengkap AS nama,
                       m.kelas,
                       m.kelompok_id,
                       m.sertifikat AS mahasiswa_sertifikat_raw,
                       ta.id AS tugas_akhir_id,
                       ta.judul,
                       ta.status AS status_ta,
                       ta.tahun_akademik_id,
                       ta.dosen_pembimbing_id,
                       ta.created_at,
                       ta.updated_at
                FROM mahasiswa m
                LEFT JOIN LATERAL (
                    SELECT ta_sub.id, ta_sub.judul, ta_sub.status, ta_sub.tahun_akademik_id,
                           ta_sub.dosen_pembimbing_id, ta_sub.created_at, ta_sub.updated_at
                    FROM tugas_akhir ta_sub
                    WHERE ta_sub.mahasiswa_id = m.id
                      AND ta_sub.deleted_at IS NULL
                    ORDER BY ta_sub.created_at DESC
                    LIMIT 1
                ) ta ON TRUE
                WHERE m.id = ?
                  AND m.deleted_at IS NULL
                LIMIT 1
            ');
            $stmt->execute([$mahasiswaId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        $members = [];

        foreach ($rows as $row) {
            $taId = !empty($row['tugas_akhir_id']) ? (string) $row['tugas_akhir_id'] : null;
            $taStatus = (string) ($row['status_ta'] ?? 'pengajuan_judul');
            $taTahunId = !empty($row['tahun_akademik_id']) ? (string) $row['tahun_akademik_id'] : $tahunAkademikId;

            $certs = $this->parseSertifikat($row['mahasiswa_sertifikat_raw'] ?? null);
            $certSummary = $this->getSertifikatSummary($certs);

            if ($taId === null) {
                $members[] = [
                    'mahasiswa_id'            => (string) $row['mahasiswa_id'],
                    'tugas_akhir_id'          => null,
                    'nama'                    => (string) $row['nama'],
                    'nim'                     => (string) $row['nim'],
                    'kelas'                   => (string) ($row['kelas'] ?? '-'),
                    'status_ta'               => null,
                    'jumlah_bimbingan'        => 0,
                    'min_bimbingan'           => 8,
                    'bimbingan_cukup'         => false,
                    'sertifikat_list'         => $certs,
                    'sertifikat_summary'      => $certSummary,
                    'sertifikat_cukup'        => $certSummary['has_minimum'],
                    'sertifikat_valid'        => $certSummary['is_valid'],
                    'status_persetujuan_dosen'=> 'belum_diajukan',
                    'sudah_daftar'            => false,
                    'siap_daftar'             => false,
                    'alasan_belum_siap'       => 'Belum memiliki tugas akhir aktif.',
                ];
                continue;
            }

            // 1. Hitung jumlah bimbingan skripsi yang diterima
            $bimStmt = $this->db->prepare("
                SELECT COUNT(*)
                FROM bimbingan
                WHERE tugas_akhir_id = ?
                  AND tahun_akademik_id = ?
                  AND tipe = 'skripsi'
                  AND status = 'diterima'
                  AND deleted_at IS NULL
            ");
            $bimStmt->execute([$taId, $taTahunId]);
            $jumlahBimbingan = (int) $bimStmt->fetchColumn();

            // 2. Histori penolakan
            $rejectionInfo = $this->getRejectionHistory($taId, $taTahunId, $taStatus);
            $jumlahPenolakan = $rejectionInfo['count'];
            $minBimbingan = (int) ($rejectionInfo['min_bimbingan'] ?? (8 + $jumlahPenolakan));
            $bimbinganCukup = ($jumlahBimbingan >= $minBimbingan);

            // 3. Status persetujuan pembimbing & status registrasi
            [$statusPersetujuanDosen, $sudahDaftar] = $this->resolveApprovalStatus($taId, $taStatus);

            // 4. Kelayakan Siap Daftar
            $siapDaftar = false;
            $alasanBelumSiap = null;

            if ($sudahDaftar) {
                $alasanBelumSiap = 'Sudah terdaftar sidang skripsi';
            } elseif ($taStatus !== 'bimbingan_skripsi') {
                $alasanBelumSiap = 'Tugas akhir belum berada pada tahap bimbingan skripsi';
            } elseif (!$bimbinganCukup) {
                $alasanBelumSiap = "Bimbingan skripsi belum memenuhi syarat minimum ({$jumlahBimbingan}/{$minBimbingan})";
            } elseif (!$certSummary['has_minimum']) {
                $alasanBelumSiap = 'Belum mengunggah sertifikat (minimum 1 sertifikat)';
            } elseif (!$certSummary['is_valid']) {
                $alasanBelumSiap = $certSummary['pending_count'] > 0
                    ? 'Menunggu verifikasi sertifikat oleh Admin'
                    : 'Sertifikat tidak valid / ditolak oleh admin. Silakan perbarui sertifikat di profil.';
            } elseif ($statusPersetujuanDosen !== 'disetujui') {
                if ($statusPersetujuanDosen === 'menunggu') {
                    $alasanBelumSiap = 'Menunggu persetujuan dosen pembimbing';
                } elseif ($statusPersetujuanDosen === 'ditolak') {
                    $alasanBelumSiap = 'Pengajuan ditolak dosen pembimbing, lakukan tindak lanjut pembimbingan';
                } else {
                    $alasanBelumSiap = 'Belum mengajukan persetujuan ke dosen pembimbing';
                }
            } else {
                $siapDaftar = true;
            }

            $members[] = [
                'mahasiswa_id'            => (string) $row['mahasiswa_id'],
                'tugas_akhir_id'          => $taId,
                'nama'                    => (string) $row['nama'],
                'nim'                     => (string) $row['nim'],
                'kelas'                   => (string) ($row['kelas'] ?? '-'),
                'status_ta'               => $taStatus,
                'jumlah_bimbingan'        => $jumlahBimbingan,
                'min_bimbingan'           => $minBimbingan,
                'jumlah_penolakan'        => $jumlahPenolakan,
                'jumlah_penolakan_dosen'  => $rejectionInfo['advisor_count'],
                'jumlah_penolakan_penguji'=> $rejectionInfo['examiner_count'],
                'pernah_ditolak'          => ($jumlahPenolakan > 0),
                'bimbingan_cukup'         => $bimbinganCukup,
                'sertifikat_list'         => $certs,
                'sertifikat_summary'      => $certSummary,
                'sertifikat_cukup'        => $certSummary['has_minimum'],
                'sertifikat_valid'        => $certSummary['is_valid'],
                'status_persetujuan_dosen'=> $statusPersetujuanDosen,
                'sudah_daftar'            => $sudahDaftar,
                'siap_daftar'             => $siapDaftar,
                'alasan_belum_siap'       => $alasanBelumSiap,
            ];
        }

        return $members;
    }

    /**
     * Ambil jadwal sidang skripsi aktif milik mahasiswa.
     */
    public function getJadwalSkripsiByMahasiswa(string $mahasiswaId): ?array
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
              ON (
                  j.tugas_akhir_id = member_ta.id
                  OR (
                      k.id IS NOT NULL
                      AND EXISTS (
                          SELECT 1
                          FROM mahasiswa m_other
                          JOIN tugas_akhir ta_other
                            ON ta_other.mahasiswa_id = m_other.id
                           AND ta_other.deleted_at IS NULL
                          WHERE m_other.kelompok_id = k.id
                            AND m_other.deleted_at IS NULL
                            AND j.tugas_akhir_id = ta_other.id
                      )
                  )
              )
             AND j.type = 'skripsi'
             AND j.status = TRUE
             AND j.deleted_at IS NULL
            LEFT JOIN tugas_akhir ta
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
            ORDER BY j.tanggal DESC, j.waktu_mulai DESC
            LIMIT 1
        ");
        $stmt->execute([$mahasiswaId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        // Ambil daftar penguji sidang skripsi
        $pengujiStmt = $this->db->prepare("
            SELECT p.peran,
                   d.nama_lengkap,
                   d.gelar_depan,
                   d.gelar_belakang
            FROM penguji p
            JOIN dosen d ON d.id = p.dosen_id AND d.deleted_at IS NULL
            WHERE p.tugas_akhir_id = ?
              AND p.kategori = 'skripsi'
              AND p.deleted_at IS NULL
            ORDER BY CASE WHEN LOWER(p.peran) = 'ketua' THEN 0 ELSE 1 END, d.nama_lengkap ASC
        ");
        $pengujiStmt->execute([(string) $row['jadwal_tugas_akhir_id']]);
        $row['penguji'] = $pengujiStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return $row;
    }

    /**
     * Mengirim notice "Pengajuan Mau Sidang Skripsi" ke dosen pembimbing.
     *
     * @param string[] $taIds
     */
    public function ajukanSidang(array $taIds, string $userId): bool
    {
        if (empty($taIds) || !Uuid::isValid($userId)) {
            return false;
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare("
                SELECT ta.id, ta.status, ta.tahun_akademik_id, ta.dosen_pembimbing_id, m.sertifikat AS mahasiswa_sertifikat_raw
                FROM tugas_akhir ta
                JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
                WHERE ta.id = ?
                  AND ta.deleted_at IS NULL
                  AND ta.status = 'bimbingan_skripsi'
                FOR UPDATE OF ta
            ");
            $bimStmt = $this->db->prepare("
                SELECT COUNT(*)
                FROM bimbingan
                WHERE tugas_akhir_id = ?
                  AND tahun_akademik_id = ?
                  AND tipe = 'skripsi'
                  AND status = 'diterima'
                  AND deleted_at IS NULL
            ");
            $logStmt = $this->db->prepare("
                INSERT INTO log_tugas_akhir (
                    id, tugas_akhir_id, user_id, tipe, aktivitas,
                    status_lama, status_baru, keterangan, created_at
                ) VALUES (?, ?, ?, 'skripsi', 'Pengajuan Mau Sidang Skripsi', ?, ?, ?, CURRENT_TIMESTAMP)
            ");

            $sentCount = 0;
            foreach ($taIds as $taId) {
                if (!Uuid::isValid($taId)) {
                    continue;
                }

                $stmt->execute([$taId]);
                $ta = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$ta || empty($ta['dosen_pembimbing_id'])) {
                    continue;
                }

                $currentStatus = (string) $ta['status'];
                $taTahunId = (string) $ta['tahun_akademik_id'];
                [$statusPersetujuanDosen, $sudahDaftar] = $this->resolveApprovalStatus($taId, $currentStatus);
                if ($sudahDaftar || in_array($statusPersetujuanDosen, ['menunggu', 'disetujui'], true)) {
                    continue;
                }

                $bimStmt->execute([$taId, $taTahunId]);
                $jumlahBimbingan = (int) $bimStmt->fetchColumn();
                $rejectionInfo = $this->getRejectionHistory($taId, $taTahunId, $currentStatus);
                $minBimbingan = (int) ($rejectionInfo['min_bimbingan'] ?? (8 + $rejectionInfo['count']));
                $certs = $this->parseSertifikat($ta['mahasiswa_sertifikat_raw'] ?? null);
                $certSummary = $this->getSertifikatSummary($certs);
                if ($jumlahBimbingan < $minBimbingan || !$certSummary['has_minimum'] || ($certSummary['rejected_count'] > 0 && $certSummary['valid_count'] === 0)) {
                    continue;
                }

                // Catat log pengajuan sidang skripsi
                $logStmt->execute([
                    Uuid::uuid4()->toString(),
                    $taId,
                    $userId,
                    $currentStatus,
                    $currentStatus,
                    'Mahasiswa mengajukan persetujuan maju sidang skripsi ke dosen pembimbing.',
                ]);

                AuditTrailModel::log('UPDATE', 'tugas_akhir', [
                    'id'               => $taId,
                    'pengajuan_sidang' => 'dikirim',
                ], [
                    'id'     => $taId,
                    'status' => $currentStatus,
                ], $userId, $this->db);

                $sentCount++;
            }

            if ($sentCount === 0) {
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
     * Memfinalisasi pendaftaran sidang skripsi mahasiswa.
     *
     * @param string[] $taIds
     */
    public function daftarSidang(array $taIds, string $userId): bool
    {
        if (empty($taIds) || !Uuid::isValid($userId)) {
            return false;
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare("
                SELECT ta.id, ta.status, ta.tahun_akademik_id, m.sertifikat AS mahasiswa_sertifikat_raw
                FROM tugas_akhir ta
                JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
                WHERE ta.id = ?
                  AND ta.deleted_at IS NULL
                  AND ta.status = 'bimbingan_skripsi'
                FOR UPDATE OF ta
            ");
            $bimStmt = $this->db->prepare("
                SELECT COUNT(*)
                FROM bimbingan
                WHERE tugas_akhir_id = ?
                  AND tahun_akademik_id = ?
                  AND tipe = 'skripsi'
                  AND status = 'diterima'
                  AND deleted_at IS NULL
            ");
            $updateStmt = $this->db->prepare("
                UPDATE tugas_akhir
                SET status = ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $logStmt = $this->db->prepare("
                INSERT INTO log_tugas_akhir (
                    id, tugas_akhir_id, user_id, tipe, aktivitas,
                    status_lama, status_baru, keterangan, created_at
                ) VALUES (?, ?, ?, 'skripsi', 'Pendaftaran Sidang Skripsi terkirim', ?, ?, ?, CURRENT_TIMESTAMP)
            ");

            $registeredCount = 0;
            foreach ($taIds as $taId) {
                if (!Uuid::isValid($taId)) {
                    continue;
                }

                $stmt->execute([$taId]);
                $ta = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$ta) {
                    throw new RuntimeException('Data tugas akhir tidak ditemukan atau belum berada pada tahap bimbingan skripsi.');
                }

                $currentStatus = (string) $ta['status'];
                $taTahunId = (string) $ta['tahun_akademik_id'];
                [$statusPersetujuanDosen, $sudahDaftar] = $this->resolveApprovalStatus($taId, $currentStatus);

                $bimStmt->execute([$taId, $taTahunId]);
                $jumlahBimbingan = (int) $bimStmt->fetchColumn();
                $rejectionInfo = $this->getRejectionHistory($taId, $taTahunId, $currentStatus);
                $minBimbingan = (int) ($rejectionInfo['min_bimbingan'] ?? (8 + $rejectionInfo['count']));
                $certs = $this->parseSertifikat($ta['mahasiswa_sertifikat_raw'] ?? null);
                $certSummary = $this->getSertifikatSummary($certs);

                if ($sudahDaftar || $statusPersetujuanDosen !== 'disetujui' || $jumlahBimbingan < $minBimbingan || !$certSummary['has_minimum'] || !$certSummary['is_valid']) {
                    throw new RuntimeException('Pendaftaran sidang tidak dapat diproses karena syarat bimbingan, verifikasi sertifikat Admin, atau persetujuan pembimbing belum terpenuhi.');
                }

                $newStatus = 'sidang_skripsi';

                $updateStmt->execute([$newStatus, $taId]);

                $logStmt->execute([
                    Uuid::uuid4()->toString(),
                    $taId,
                    $userId,
                    $currentStatus,
                    $newStatus,
                    'Mahasiswa menyelesaikan pendaftaran sidang skripsi dan menunggu penjadwalan admin.',
                ]);

                AuditTrailModel::log('UPDATE', 'tugas_akhir', [
                    'id'     => $taId,
                    'status' => $newStatus,
                ], [
                    'id'     => $taId,
                    'status' => $currentStatus,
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
