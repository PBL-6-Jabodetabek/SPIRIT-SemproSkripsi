<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/S3.php';
require_once __DIR__ . '/AuditTrailModel.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class AdminPendaftaranSkripsiModel
{
    private PDO $db;

    public const STAGES = [
        'menunggu_verifikasi_sertifikat',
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
     * Ambil ringkasan status dan daftar pendaftaran sidang skripsi mahasiswa.
     *
     * @param array{q?: string, status?: string} $filters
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
                   ta.skripsi_approval_status,
                   ta.skripsi_approval_note,
                   ta.skripsi_registered_at,
                   ta.skripsi_rejection_count,
                   ta.created_at,
                   ta.updated_at,
                   m.nim,
                   m.nama_lengkap AS nama,
                   m.kelompok_id,
                   m.sertifikat AS mahasiswa_sertifikat_raw,
                   p.nama_prodi,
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
                         AND j.type = 'skripsi'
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
            WHERE ta.deleted_at IS NULL
              AND (
                  ta.status IN ('bimbingan_skripsi', 'sidang_skripsi')
                  OR EXISTS (
                      SELECT 1
                      FROM jadwal j2
                      WHERE j2.tugas_akhir_id = ta.id
                        AND j2.type = 'skripsi'
                        AND j2.deleted_at IS NULL
                        AND j2.status = TRUE
                  )
                  OR ta.skripsi_approval_status <> 'belum_diajukan'
                  OR ta.skripsi_registered_at IS NOT NULL
              )
        ";

        $params = [];
        $querySearch = trim((string) ($filters['q'] ?? ''));
        if ($querySearch !== '') {
            $sql .= ' AND (m.nama_lengkap ILIKE ? OR m.nim ILIKE ? OR ta.judul ILIKE ? OR d.nama_lengkap ILIKE ?)';
            $like = '%' . $querySearch . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql .= ' ORDER BY ta.updated_at DESC, ta.created_at DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $registrations = [];
        $summary = [
            'total'                           => 0,
            'Siap Dijadwalkan'                => 0,
            'Belum Daftar Sidang'             => 0,
            'Menunggu Verifikasi Sertifikat'  => 0,
            'Menunggu Persetujuan Pembimbing' => 0,
            'Jadwal Ditentukan'               => 0,
        ];

        $selectedStatus = trim((string) ($filters['status'] ?? ''));

        $bimbinganCountMap = [];
        $taIds = array_values(array_unique(array_filter(array_column($rows, 'id'))));
        if (!empty($taIds)) {
            $placeholders = implode(',', array_fill(0, count($taIds), '?'));

            $bimStmt = $this->db->prepare("
                SELECT tugas_akhir_id, COUNT(*) AS total
                FROM bimbingan
                WHERE tugas_akhir_id IN ({$placeholders})
                  AND tipe = 'skripsi'
                  AND status = 'diterima'
                  AND deleted_at IS NULL
                GROUP BY tugas_akhir_id
            ");
            $bimStmt->execute($taIds);
            foreach ($bimStmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $bRow) {
                $bimbinganCountMap[(string) $bRow['tugas_akhir_id']] = (int) $bRow['total'];
            }
        }

        foreach ($rows as $row) {
            $taId = (string) $row['id'];
            $taStatus = (string) ($row['status_ta'] ?? '');
            $hasActiveJadwal = !empty($row['jadwal_aktif_id']);

            // Parse sertifikat (tanpa presigned URL S3 pada halaman daftar)
            $certs = $this->parseSertifikat($row['mahasiswa_sertifikat_raw'] ?? null, false);
            $certSummary = $this->getSertifikatSummary($certs);

            // Hitung bimbingan skripsi dari batch map
            $bimbinganCount = $bimbinganCountMap[$taId] ?? 0;

            // Status pembimbing dari kolom tugas_akhir
            $decisionInfo = $this->resolveDecisionInfo($taId, $taStatus, null, $row['skripsi_approval_status'] ?? null);

            // Tentukan status tampilan pendaftaran
            $statusPendaftaran = $this->resolveDisplayStatus($hasActiveJadwal, $taStatus, $certSummary, $decisionInfo);

            $summary['total']++;
            if (isset($summary[$statusPendaftaran])) {
                $summary[$statusPendaftaran]++;
            }

            if ($selectedStatus !== '' && $statusPendaftaran !== $selectedStatus) {
                continue;
            }

            $pembimbingNama = trim((string) ($row['dosen_nama'] ?? ''));
            if ($pembimbingNama !== '') {
                $gelarDepan = trim((string) ($row['gelar_depan'] ?? ''));
                $gelarBelakang = trim((string) ($row['gelar_belakang'] ?? ''));
                $pembimbingFull = ($gelarDepan !== '' ? $gelarDepan . ' ' : '') . $pembimbingNama . ($gelarBelakang !== '' ? ', ' . $gelarBelakang : '');
            } else {
                $pembimbingFull = 'Belum Ditentukan';
            }

            $tahunAkademikLabel = trim((string) ($row['tahun_akademik_tahun'] ?? ''));
            if ($tahunAkademikLabel !== '') {
                $semester = ucfirst((string) ($row['tahun_akademik_semester'] ?? ''));
                $tahunAkademikLabel .= ($semester !== '' ? ' ' . $semester : '');
            } else {
                $tahunAkademikLabel = '-';
            }

            $registrations[] = array_merge($row, [
                'status'                 => $statusPendaftaran,
                'pembimbing_nama_lengkap'=> $pembimbingFull,
                'tahun_akademik'         => $tahunAkademikLabel,
                'bimbingan_count'        => $bimbinganCount,
                'sertifikat_count'       => $certSummary['total'],
                'sertifikat_valid_count' => $certSummary['valid_count'],
                'sertifikat_status_label'=> $certSummary['status_label'],
                'sertifikat_summary'     => $certSummary,
                'status_pembimbing'      => $decisionInfo['label'],
                'has_active_jadwal'      => $hasActiveJadwal,
            ]);
        }

        return [
            'summary'       => $summary,
            'registrations' => $registrations,
        ];
    }

    /**
     * Ambil detail lengkap pendaftaran sidang skripsi mahasiswa untuk admin.
     */
    public function getRegistrationDetail(string $tugasAkhirId): ?array
    {
        if (!Uuid::isValid($tugasAkhirId)) {
            return null;
        }

        $stmt = $this->db->prepare("
            SELECT ta.*,
                   m.id AS mahasiswa_id,
                   m.nim,
                   m.nama_lengkap AS nama,
                   m.no_telp,
                   m.alamat,
                   m.nama_ortu,
                   m.no_telp_ortu,
                   m.kelompok_id,
                   m.sertifikat AS mahasiswa_sertifikat_raw,
                   p.nama_prodi,
                   p.kode_prodi,
                   p.jenjang,
                   tak.tahun AS tahun_akademik_tahun,
                   tak.semester AS tahun_akademik_semester,
                   td.judul AS topik_judul,
                   d.id AS dosen_id,
                   d.nama_lengkap AS dosen_nama,
                   d.gelar_depan,
                   d.gelar_belakang,
                   d.nip AS dosen_nip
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
        $stmt->execute([$tugasAkhirId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $taId = (string) $row['id'];
        $mahasiswaId = (string) $row['mahasiswa_id'];

        // Daftar sertifikat mahasiswa
        $certs = $this->parseSertifikat($row['mahasiswa_sertifikat_raw'] ?? null);
        $certSummary = $this->getSertifikatSummary($certs);

        // Riwayat bimbingan skripsi
        $bimStmt = $this->db->prepare("
            SELECT b.*,
                   b.tanggal_bimbingan AS tanggal,
                   b.tujuan AS bab,
                   d.nama_lengkap AS dosen_nama,
                   d.gelar_depan,
                   d.gelar_belakang
            FROM bimbingan b
            LEFT JOIN pembimbing pb ON pb.id = b.pembimbing_id AND pb.deleted_at IS NULL
            LEFT JOIN dosen d ON d.id = pb.dosen_id AND d.deleted_at IS NULL
            WHERE b.tugas_akhir_id = ?
              AND b.tipe = 'skripsi'
              AND b.deleted_at IS NULL
            ORDER BY b.tahapan ASC, b.tanggal_bimbingan ASC
        ");
        $bimStmt->execute([$taId]);
        $bimbinganList = $bimStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $diterimaCount = 0;
        foreach ($bimbinganList as $bim) {
            if (($bim['status'] ?? '') === 'diterima') {
                $diterimaCount++;
            }
        }

        // Histori penolakan
        $rejectionInfo = $this->getRejectionHistory($taId);
        $minBimbingan = 10 + $rejectionInfo['count'];

        // Status pembimbing
        $decisionInfo = $this->resolveDecisionInfo($taId, (string) $row['status']);

        // Jadwal sidang skripsi
        $jadwalStmt = $this->db->prepare("
            SELECT j.*,
                   l.gedung,
                   l.ruangan,
                   l.jenis_pelaksanaan,
                   l.link AS lokasi_link
            FROM jadwal j
            LEFT JOIN lokasi l ON l.id = j.lokasi_id AND l.deleted_at IS NULL
            WHERE j.tugas_akhir_id = ?
              AND j.type = 'skripsi'
              AND j.deleted_at IS NULL
              AND j.status = TRUE
            ORDER BY j.tanggal DESC, j.waktu_mulai DESC
            LIMIT 1
        ");
        $jadwalStmt->execute([$taId]);
        $jadwal = $jadwalStmt->fetch(PDO::FETCH_ASSOC) ?: null;

        if ($jadwal) {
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
                ORDER BY CASE WHEN p.peran = 'ketua_penguji' THEN 0 ELSE 1 END, d.nama_lengkap ASC
            ");
            $pengujiStmt->execute([(string) $jadwal['tugas_akhir_id']]);
            $jadwal['penguji'] = $pengujiStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        // Status umum pendaftaran
        $statusPendaftaran = $this->resolveDisplayStatus($jadwal !== null, (string) ($row['status'] ?? ''), $certSummary, $decisionInfo);

        // Log Aktivitas Skripsi
        $logStmt = $this->db->prepare("
            SELECT l.*,
                   COALESCE(m.nama_lengkap, d.nama_lengkap, u.email) AS user_name,
                   u.email AS user_email,
                   u.role AS user_role
            FROM log_tugas_akhir l
            LEFT JOIN users u ON u.id = l.user_id AND u.deleted_at IS NULL
            LEFT JOIN mahasiswa m ON m.user_id = u.id AND m.deleted_at IS NULL
            LEFT JOIN dosen d ON d.user_id = u.id AND d.deleted_at IS NULL
            WHERE l.tugas_akhir_id = ?
              AND l.tipe = 'skripsi'
            ORDER BY l.created_at DESC
        ");
        $logStmt->execute([$taId]);
        $logs = $logStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $pembimbingNama = trim((string) ($row['dosen_nama'] ?? ''));
        if ($pembimbingNama !== '') {
            $gelarDepan = trim((string) ($row['gelar_depan'] ?? ''));
            $gelarBelakang = trim((string) ($row['gelar_belakang'] ?? ''));
            $pembimbingFull = ($gelarDepan !== '' ? $gelarDepan . ' ' : '') . $pembimbingNama . ($gelarBelakang !== '' ? ', ' . $gelarBelakang : '');
        } else {
            $pembimbingFull = 'Belum Ditentukan';
        }

        $tahunAkademikLabel = trim((string) ($row['tahun_akademik_tahun'] ?? ''));
        if ($tahunAkademikLabel !== '') {
            $semester = ucfirst((string) ($row['tahun_akademik_semester'] ?? ''));
            $tahunAkademikLabel .= ($semester !== '' ? ' ' . $semester : '');
        } else {
            $tahunAkademikLabel = '-';
        }

        $row['status']                  = $statusPendaftaran;
        $row['pembimbing_nama_lengkap'] = $pembimbingFull;
        $row['tahun_akademik']          = $tahunAkademikLabel;
        $row['bimbingan_list']          = $bimbinganList;
        $row['bimbingan_count']         = $diterimaCount;
        $row['min_bimbingan']           = $minBimbingan;
        $row['bimbingan_cukup']         = ($diterimaCount >= $minBimbingan);
        $row['sertifikat_list']         = $certs;
        $row['sertifikat_summary']      = $certSummary;
        $row['sertifikat_count']        = $certSummary['total'];
        $row['status_pembimbing']       = $decisionInfo['label'];
        $row['jadwal']                  = $jadwal;
        $row['has_active_jadwal']       = ($jadwal !== null);
        $row['logs']                    = $logs;

        return $row;
    }

    /**
     * Memvalidasi sertifikat mahasiswa oleh admin (terima / tolak dengan catatan).
     *
     * @param string $mahasiswaId
     * @param string $certKey
     * @param string $status 'valid'|'tidak_valid'
     * @param string|null $catatan
     * @param string $adminUserId
     * @return bool
     */
    public function verifySertifikat(
        string $mahasiswaId,
        string $certKey,
        string $status,
        ?string $catatan,
        string $adminUserId
    ): bool {
        if (!Uuid::isValid($mahasiswaId) || !Uuid::isValid($adminUserId)) {
            return false;
        }

        $status = strtolower(trim($status));
        if (!in_array($status, ['valid', 'tidak_valid'], true)) {
            throw new InvalidArgumentException('Status verifikasi hanya boleh "valid" atau "tidak_valid".');
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare('
                SELECT id, sertifikat
                FROM mahasiswa
                WHERE id = ? AND deleted_at IS NULL
                FOR UPDATE
            ');
            $stmt->execute([$mahasiswaId]);
            $mhs = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$mhs) {
                throw new RuntimeException('Data mahasiswa tidak ditemukan.');
            }

            $raw = $mhs['sertifikat'] ?? null;
            $list = [];
            if (is_string($raw)) {
                $decoded = json_decode($raw, true);
                $list = is_array($decoded) ? $decoded : [];
            } elseif (is_array($raw)) {
                $list = $raw;
            }

            $found = false;
            $certName = 'Sertifikat';
            foreach ($list as &$item) {
                if (is_array($item) && ($item['key'] ?? '') === $certKey) {
                    $item['status']      = $status;
                    $item['catatan']     = !empty($catatan) ? trim($catatan) : null;
                    $item['verified_at'] = date('Y-m-d H:i:s');
                    $item['verified_by'] = $adminUserId;
                    $certName            = (string) ($item['name'] ?? 'Sertifikat');
                    $found               = true;
                    break;
                }
            }
            unset($item);

            if (!$found) {
                throw new RuntimeException('Sertifikat yang dipilih tidak ditemukan pada profil mahasiswa.');
            }

            $newJson = json_encode($list, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

            $upd = $this->db->prepare('
                UPDATE mahasiswa
                SET sertifikat = ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ');
            $upd->execute([$newJson, $mahasiswaId]);

            // Dapatkan tugas akhir aktif mahasiswa untuk dicatat di log tugas akhir
            $taStmt = $this->db->prepare('
                SELECT id, status
                FROM tugas_akhir
                WHERE mahasiswa_id = ? AND deleted_at IS NULL
                ORDER BY created_at DESC
                LIMIT 1
            ');
            $taStmt->execute([$mahasiswaId]);
            $ta = $taStmt->fetch(PDO::FETCH_ASSOC);

            if ($ta) {
                $taId = (string) $ta['id'];
                $statusTa = (string) $ta['status'];
                $aktivitasLog = 'Verifikasi Sertifikat: ' . ($status === 'valid' ? 'Valid (Diterima)' : 'Tidak Valid (Ditolak)');
                $keteranganLog = 'Berkas "' . $certName . '" diverifikasi oleh admin.' . (!empty($catatan) ? ' Catatan: ' . trim($catatan) : '');

                $logStmt = $this->db->prepare("
                    INSERT INTO log_tugas_akhir (
                        id, tugas_akhir_id, user_id, tipe, aktivitas,
                        status_lama, status_baru, keterangan, created_at
                    ) VALUES (?, ?, ?, 'skripsi', ?, ?, ?, ?, CURRENT_TIMESTAMP)
                ");
                $logStmt->execute([
                    Uuid::uuid4()->toString(),
                    $taId,
                    $adminUserId,
                    $aktivitasLog,
                    $statusTa,
                    $statusTa,
                    $keteranganLog,
                ]);
            }

            AuditTrailModel::log('UPDATE', 'mahasiswa', [
                'id'                  => $mahasiswaId,
                'sertifikat_key'      => $certKey,
                'status_verifikasi'   => $status,
                'catatan_verifikasi'  => $catatan,
            ], [
                'id' => $mahasiswaId,
            ], $adminUserId, $this->db);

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
     * Dapatkan daftar mahasiswa yang eligible untuk pendaftaran baru skripsi (untuk modal / form admin).
     */
    public function getStudentOptions(): array
    {
        $stmt = $this->db->query("
            SELECT ta.id AS tugas_akhir_id,
                   ta.status AS status_ta,
                   ta.judul,
                   m.id AS mahasiswa_id,
                   m.nama_lengkap AS nama,
                   m.nim,
                   p.nama_prodi AS prodi,
                   d.nama_lengkap AS dosen_nama,
                   d.gelar_depan,
                   d.gelar_belakang
            FROM tugas_akhir ta
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            LEFT JOIN dosen d ON d.id = ta.dosen_pembimbing_id AND d.deleted_at IS NULL
            WHERE ta.deleted_at IS NULL
              AND ta.status IN ('bimbingan_skripsi', 'sidang_skripsi')
            ORDER BY m.nama_lengkap ASC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Dapatkan daftar dosen untuk form admin.
     */
    public function getDosenOptions(): array
    {
        $stmt = $this->db->query("
            SELECT id, nama_lengkap, gelar_depan, gelar_belakang, nip
            FROM dosen
            WHERE deleted_at IS NULL
            ORDER BY nama_lengkap ASC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Parse JSONB sertifikat mahasiswa.
     */
    public function parseSertifikat(mixed $raw, bool $withUrls = true): array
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
            $verifiedAt = !empty($item['verified_at']) ? (string) $item['verified_at'] : null;

            $url = null;
            if ($withUrls) {
                try {
                    $url = S3::getPresignedUrl($key);
                } catch (\Throwable $e) {
                    error_log('AdminPendaftaranSkripsiModel::parseSertifikat presigned URL warning: ' . $e->getMessage());
                }
            }

            $result[] = [
                'key'         => $key,
                'name'        => $name,
                'uploaded_at' => $uploadedAt,
                'status'      => $status,
                'catatan'     => $catatan,
                'verified_at' => $verifiedAt,
                'url'         => $url,
            ];
        }

        return $result;
    }

    /**
     * Dapatkan ringkasan sertifikat mahasiswa.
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
        } elseif ($validCount > 0) {
            $statusLabel = 'Valid (' . $validCount . ' diterima)';
        } elseif ($rejectedCount > 0 && $pendingCount === 0) {
            $statusLabel = 'Ditolak (' . $rejectedCount . ' ditolak)';
        } else {
            $statusLabel = 'Menunggu Validasi Admin';
        }

        return [
            'total'          => $total,
            'has_minimum'    => $hasMinimum,
            'valid_count'    => $validCount,
            'rejected_count' => $rejectedCount,
            'pending_count'  => $pendingCount,
            'is_valid'       => $isValid,
            'status_label'   => $statusLabel,
        ];
    }

    /**
     * Histori penolakan sidang skripsi.
     */
    public function getRejectionHistory(string $tugasAkhirId): array
    {
        $stmt = $this->db->prepare('
            SELECT COALESCE(skripsi_rejection_count, 0)
            FROM tugas_akhir
            WHERE id = ? AND deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([$tugasAkhirId]);
        $count = max(0, (int) ($stmt->fetchColumn() ?: 0));

        return ['count' => $count];
    }

    /**
     * Tentukan label status pendaftaran sidang skripsi untuk tampilan admin.
     */
    private function resolveDisplayStatus(bool $hasActiveJadwal, string $taStatus, array $certSummary, array $decisionInfo): string
    {
        if ($hasActiveJadwal || in_array($taStatus, ['revisi_skripsi', 'lulus'], true)) {
            return 'Jadwal Ditentukan';
        }
        if ($taStatus === 'sidang_skripsi') {
            return 'Siap Dijadwalkan';
        }
        if ($certSummary['total'] === 0 || $certSummary['pending_count'] > 0 || ($certSummary['rejected_count'] > 0 && $certSummary['valid_count'] === 0)) {
            return 'Menunggu Verifikasi Sertifikat';
        }
        if ($decisionInfo['status_key'] === 'menunggu' || $decisionInfo['status_key'] === 'belum_diajukan') {
            return 'Menunggu Persetujuan Pembimbing';
        }
        if ($decisionInfo['status_key'] === 'disetujui' && $certSummary['valid_count'] > 0) {
            return 'Belum Daftar Sidang';
        }

        return 'Menunggu Verifikasi';
    }

    /**
     * Dapatkan status keputusan pembimbing.
     */
    public function resolveDecisionInfo(
        string $tugasAkhirId,
        string $statusTa,
        ?array $preloadedLogs = null,
        ?string $skripsiApprovalStatus = null
    ): array {
        if (in_array($statusTa, ['sidang_skripsi', 'revisi_skripsi', 'lulus'], true)) {
            return [
                'status_key' => 'disetujui',
                'label'      => 'Disetujui Pembimbing',
            ];
        }

        if ($skripsiApprovalStatus === null) {
            $stmt = $this->db->prepare('
                SELECT skripsi_approval_status
                FROM tugas_akhir
                WHERE id = ? AND deleted_at IS NULL
                LIMIT 1
            ');
            $stmt->execute([$tugasAkhirId]);
            $skripsiApprovalStatus = (string) ($stmt->fetchColumn() ?: 'belum_diajukan');
        }

        $approval = trim((string) $skripsiApprovalStatus);

        if ($approval === 'disetujui') {
            return [
                'status_key' => 'disetujui',
                'label'      => 'Disetujui Pembimbing',
            ];
        }

        if ($approval === 'ditolak') {
            return [
                'status_key' => 'ditolak',
                'label'      => 'Ditolak Pembimbing',
            ];
        }

        if ($approval === 'menunggu') {
            return [
                'status_key' => 'menunggu',
                'label'      => 'Menunggu Persetujuan',
            ];
        }

        return [
            'status_key' => 'belum_diajukan',
            'label'      => 'Belum Mengajukan',
        ];
    }

    /**
     * Admin mendaftarkan tugas akhir ke sidang skripsi secara manual.
     */
    public function createRegistration(array $data, string $adminUserId): string
    {
        $taId = trim((string) ($data['tugas_akhir_id'] ?? ''));
        if (!Uuid::isValid($taId) || !Uuid::isValid($adminUserId)) {
            throw new InvalidArgumentException('ID tugas akhir tidak valid.');
        }

        $dosenId = !empty($data['dosen_pembimbing_id']) && Uuid::isValid($data['dosen_pembimbing_id'])
            ? (string) $data['dosen_pembimbing_id']
            : null;
        $catatan = trim((string) ($data['catatan'] ?? ''));

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare("
                SELECT id, mahasiswa_id, status, dosen_pembimbing_id
                FROM tugas_akhir
                WHERE id = ? AND deleted_at IS NULL
                FOR UPDATE
            ");
            $stmt->execute([$taId]);
            $ta = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$ta) {
                throw new RuntimeException('Tugas akhir tidak ditemukan.');
            }

            if ((string) $ta['status'] === 'lulus') {
                throw new RuntimeException('Data pendaftaran tidak dapat diubah karena tugas akhir sudah berstatus lulus.');
            }

            $currentStatus = (string) $ta['status'];
            if ($currentStatus === 'lulus') {
                throw new RuntimeException('Tugas akhir mahasiswa sudah berstatus lulus dan tidak dapat didaftarkan kembali.');
            }
            if ($currentStatus === 'sidang_skripsi') {
                throw new RuntimeException('Mahasiswa sudah terdaftar pada tahap sidang skripsi.');
            }
            if ($currentStatus !== 'bimbingan_skripsi') {
                throw new RuntimeException("Status tugas akhir ({$currentStatus}) belum berada pada tahap bimbingan_skripsi untuk pendaftaran sidang skripsi.");
            }
            $newStatus = 'sidang_skripsi';

            $upd = $this->db->prepare("
                UPDATE tugas_akhir
                SET status = ?,
                    dosen_pembimbing_id = COALESCE(?, dosen_pembimbing_id),
                    skripsi_approval_status = 'disetujui',
                    skripsi_approval_note = COALESCE(NULLIF(?, ''), skripsi_approval_note),
                    skripsi_registered_at = COALESCE(skripsi_registered_at, CURRENT_TIMESTAMP),
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $upd->execute([$newStatus, $dosenId, $catatan, $taId]);

            if ($dosenId !== null) {
                $this->syncActivePembimbing((string) $ta['mahasiswa_id'], $dosenId);
            }

            $logStmt = $this->db->prepare("
                INSERT INTO log_tugas_akhir (
                    id, tugas_akhir_id, user_id, tipe, aktivitas,
                    status_lama, status_baru, keterangan, created_at
                ) VALUES (?, ?, ?, 'skripsi', 'Pendaftaran Sidang Skripsi dicatat admin', ?, ?, ?, CURRENT_TIMESTAMP)
            ");
            $logStmt->execute([
                Uuid::uuid4()->toString(),
                $taId,
                $adminUserId,
                $currentStatus,
                $newStatus,
                $catatan !== '' ? $catatan : 'Admin mencatatkan pendaftaran sidang skripsi mahasiswa.',
            ]);

            AuditTrailModel::log('UPDATE', 'tugas_akhir', [
                'id'     => $taId,
                'status' => $newStatus,
            ], [
                'id'     => $taId,
                'status' => $currentStatus,
            ], $adminUserId, $this->db);

            if (!$hasOuterTx) {
                $this->db->commit();
            }

            return $taId;
        } catch (\Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Admin memperbarui data pendaftaran skripsi.
     */
    public function updateRegistration(string $tugasAkhirId, array $data, string $adminUserId): bool
    {
        if (!Uuid::isValid($tugasAkhirId) || !Uuid::isValid($adminUserId)) {
            return false;
        }

        $dosenId = !empty($data['dosen_pembimbing_id']) && Uuid::isValid($data['dosen_pembimbing_id'])
            ? (string) $data['dosen_pembimbing_id']
            : null;
        $catatan = trim((string) ($data['catatan'] ?? ''));

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare("
                SELECT id, mahasiswa_id, status, dosen_pembimbing_id
                FROM tugas_akhir
                WHERE id = ? AND deleted_at IS NULL
                FOR UPDATE
            ");
            $stmt->execute([$tugasAkhirId]);
            $ta = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$ta) {
                throw new RuntimeException('Tugas akhir tidak ditemukan.');
            }

            if ((string) $ta['status'] === 'lulus') {
                throw new RuntimeException('Data pendaftaran tidak dapat diubah karena tugas akhir sudah berstatus lulus.');
            }

            $upd = $this->db->prepare("
                UPDATE tugas_akhir
                SET dosen_pembimbing_id = COALESCE(?, dosen_pembimbing_id),
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $upd->execute([$dosenId, $tugasAkhirId]);

            if ($dosenId !== null) {
                $this->syncActivePembimbing((string) $ta['mahasiswa_id'], $dosenId);
            }

            if ($catatan !== '') {
                $logStmt = $this->db->prepare("
                    INSERT INTO log_tugas_akhir (
                        id, tugas_akhir_id, user_id, tipe, aktivitas,
                        status_lama, status_baru, keterangan, created_at
                    ) VALUES (?, ?, ?, 'skripsi', 'Pembaruan pendaftaran sidang skripsi oleh admin', ?, ?, ?, CURRENT_TIMESTAMP)
                ");
                $logStmt->execute([
                    Uuid::uuid4()->toString(),
                    $tugasAkhirId,
                    $adminUserId,
                    (string) $ta['status'],
                    (string) $ta['status'],
                    $catatan,
                ]);
            }

            AuditTrailModel::log('UPDATE', 'tugas_akhir', [
                'id'                  => $tugasAkhirId,
                'dosen_pembimbing_id' => $dosenId,
            ], [
                'id'                  => $tugasAkhirId,
                'dosen_pembimbing_id' => $ta['dosen_pembimbing_id'],
            ], $adminUserId, $this->db);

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

    private function syncActivePembimbing(string $mahasiswaId, string $dosenId): void
    {
        $softDelDiff = $this->db->prepare('
            UPDATE pembimbing
            SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
            WHERE mahasiswa_id = ? AND dosen_id != ? AND deleted_at IS NULL
        ');
        $softDelDiff->execute([$mahasiswaId, $dosenId]);

        $insPembimbing = $this->db->prepare('
            INSERT INTO pembimbing (id, dosen_id, mahasiswa_id, created_at)
            SELECT ?, ?, ?, CURRENT_TIMESTAMP
            WHERE NOT EXISTS (
                SELECT 1 FROM pembimbing WHERE dosen_id = ? AND mahasiswa_id = ? AND deleted_at IS NULL
            )
        ');
        $insPembimbing->execute([Uuid::uuid4()->toString(), $dosenId, $mahasiswaId, $dosenId, $mahasiswaId]);
    }

    /**
     * Admin membatalkan / menghapus pendaftaran sidang skripsi.
     */
    public function deleteRegistration(string $tugasAkhirId, string $adminUserId): bool
    {
        if (!Uuid::isValid($tugasAkhirId) || !Uuid::isValid($adminUserId)) {
            return false;
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare('
                SELECT id, status
                FROM tugas_akhir
                WHERE id = ? AND deleted_at IS NULL
                FOR UPDATE
            ');
            $stmt->execute([$tugasAkhirId]);
            $ta = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$ta) {
                throw new RuntimeException('Tugas akhir tidak ditemukan.');
            }

            $currentStatus = (string) $ta['status'];
            if ($currentStatus !== 'sidang_skripsi') {
                throw new RuntimeException('Pendaftaran sidang skripsi hanya dapat dibatalkan apabila tugas akhir berada pada tahap sidang_skripsi.');
            }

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
                throw new RuntimeException('Pendaftaran yang sudah memiliki jadwal sidang skripsi aktif tidak dapat dibatalkan.');
            }

            $newStatus = 'bimbingan_skripsi';

            $upd = $this->db->prepare("
                UPDATE tugas_akhir
                SET status = ?,
                    skripsi_approval_status = 'belum_diajukan',
                    skripsi_approval_note = NULL,
                    skripsi_registered_at = NULL,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
                  AND status = 'sidang_skripsi'
            ");
            $upd->execute([$newStatus, $tugasAkhirId]);

            $logStmt = $this->db->prepare("
                INSERT INTO log_tugas_akhir (
                    id, tugas_akhir_id, user_id, tipe, aktivitas,
                    status_lama, status_baru, keterangan, created_at
                ) VALUES (?, ?, ?, 'skripsi', 'Pendaftaran Sidang Skripsi dibatalkan oleh admin', ?, ?, ?, CURRENT_TIMESTAMP)
            ");
            $logStmt->execute([
                Uuid::uuid4()->toString(),
                $tugasAkhirId,
                $adminUserId,
                $currentStatus,
                $newStatus,
                'Admin membatalkan status pendaftaran sidang skripsi dan mengembalikan status ke bimbingan skripsi.',
            ]);

            AuditTrailModel::log('UPDATE', 'tugas_akhir', [
                'id'     => $tugasAkhirId,
                'status' => $newStatus,
            ], [
                'id'     => $tugasAkhirId,
                'status' => $currentStatus,
            ], $adminUserId, $this->db);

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
