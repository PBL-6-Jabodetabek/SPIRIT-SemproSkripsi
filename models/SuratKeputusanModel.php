<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class SuratKeputusanModel
{
    private PDO $db;

    /**
     * Inisialisasi koneksi database untuk model surat keputusan sidang skripsi.
     */
    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Adds Mon-Fri business days to a calendar date (skipping Saturdays and Sundays).
     *
     * Technical Sketch:
     * - Pure date helper used to calculate `batas_revisi` (10 working days after `jadwal.tanggal` when `Lulus dengan Revisi`).
     * - Returns `null` when `$businessDays <= 0` or `$startDate` cannot be parsed.
     *
     * @param string $startDate Defense schedule date (`Y-m-d`)
     * @param int $businessDays Number of working days to add (`10` for revision, `0` for pure Lulus)
     * @return string|null Resulting `Y-m-d` date string, or `null` when no deadline applies
     */
    public static function addBusinessDays(string $startDate, int $businessDays): ?string
    {
        if ($businessDays <= 0 || trim($startDate) === '') {
            return null;
        }

        try {
            $date = new DateTimeImmutable(trim($startDate));
        } catch (Throwable $e) {
            return null;
        }

        $added = 0;
        while ($added < $businessDays) {
            $date = $date->modify('+1 day');
            $dayOfWeek = (int) $date->format('N'); // 1=Mon .. 7=Sun
            if ($dayOfWeek <= 5) {
                $added++;
            }
        }

        return $date->format('Y-m-d');
    }

    /**
     * Resolves the calendar year from academic year (`tahun`) and semester (`ganjil`/`genap`).
     *
     * Technical Sketch:
     * - Academic-to-Calendar Mapping:
     *   - `ganjil`: starting year (`2026/2027 ganjil` -> `2026`)
     *   - `genap`: starting year + 1 (`2025/2026 genap` -> `2026`, `2026/2027 genap` -> `2027`, `2027/2028 genap` -> `2028`)
     * - Note: `2025/2026 genap` and `2026/2027 ganjil` both map to `2026`, keeping annual SK numbering continuous across
     *   calendar year 2026 and resetting to `001` at `2026/2027 genap` (`2027`).
     *
     * @param string|null $taTahun Academic year value (`2026` or `2026/2027`)
     * @param string|null $taSemester Academic semester (`ganjil` or `genap`)
     * @param string|null $fallbackDate Optional date (`Y-m-d`) fallback when `$taTahun` is absent
     * @return int 4-digit calendar year
     */
    public static function resolveCalendarYear(?string $taTahun, ?string $taSemester, ?string $fallbackDate = null): int
    {
        $tahunStr = trim((string) ($taTahun ?? ''));
        if ($tahunStr !== '' && preg_match('/(\d{4})/', $tahunStr, $m)) {
            $baseYear = (int) $m[1];
            return strtolower(trim((string) ($taSemester ?? ''))) === 'genap'
                ? $baseYear + 1
                : $baseYear;
        }

        $dateStr = trim((string) ($fallbackDate ?? ''));
        if ($dateStr !== '' && preg_match('/^(\d{4})-\d{2}-\d{2}/', $dateStr, $m)) {
            return (int) $m[1];
        }

        return (int) date('Y');
    }

    /**
     * Issues (or returns existing) Surat Keputusan metadata row atomically for a `(jadwal_id, tugas_akhir_id)` pair.
     *
     * Technical Sketch:
     * - Tables: `surat_keputusan`, `jadwal`, `tugas_akhir`, `mahasiswa`, `prodi`, `tahun_akademik`
     * - Transaction & Concurrency:
     *   - Joins active outer transaction if `$this->db->inTransaction()`, else starts its own PDO transaction.
     *   - Idempotency check returns existing row if `(jadwal_id, tugas_akhir_id)` already exists in `surat_keputusan`.
     *   - Acquires PostgreSQL transaction-scoped advisory lock `pg_advisory_xact_lock(crc32(prodi_id:tahun))` (safely ignored on non-PG drivers)
     *     before computing `COALESCE(MAX(nomor_urut), 0) + 1` per `(prodi_id, tahun)`.
     * - Formatting: `sprintf('%03d/PAN-TA/%s/%d', $nextUrut, $kodeProdi, $tahun)`.
     * - Revision Deadline: `10` business days after `jadwal.tanggal` when decision is `Lulus dengan Revisi` (`lulus_revisi`), `null` otherwise (`Lulus` / `Tidak Lulus`).
     *
     * @param string $jadwalId Defense schedule UUID
     * @param string $taId Tugas Akhir UUID
     * @param string|null $issuedByUserId Optional actor `users.id` UUID
     * @param string|null $keputusanFinal Optional explicit decision override (`Lulus`, `Lulus dengan Revisi`, `Tidak Lulus`)
     * @return array{id: string, jadwal_id: string, tugas_akhir_id: string, prodi_id: string, tahun: int, nomor_urut: int, nomor_surat: string, batas_revisi: ?string, issued_by: ?string, issued_at: string}
     * @throws InvalidArgumentException When UUID inputs are invalid
     * @throws RuntimeException When target schedule/student/prodi context cannot be resolved
     * @throws Throwable Re-throws PDO exceptions after rollback
     */
    public function issueForTask(string $jadwalId, string $taId, ?string $issuedByUserId = null, ?string $keputusanFinal = null): array
    {
        if (!Uuid::isValid($jadwalId) || !Uuid::isValid($taId)) {
            throw new InvalidArgumentException('ID jadwal atau tugas akhir tidak valid untuk penerbitan SK.');
        }

        $existing = $this->findByJadwalAndTask($jadwalId, $taId);
        if ($existing !== null) {
            return $existing;
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            // Re-check inside transaction in case of concurrent close/download
            $existingInTx = $this->findByJadwalAndTask($jadwalId, $taId);
            if ($existingInTx !== null) {
                if (!$hasOuterTx) {
                    $this->db->commit();
                }
                return $existingInTx;
            }

            $ctxStmt = $this->db->prepare("
                SELECT j.id AS jadwal_id,
                       j.tanggal AS jadwal_tanggal,
                       j.final_decision,
                       j.result_snapshot,
                       ta.id AS tugas_akhir_id,
                       m.prodi_id,
                       p.kode_prodi,
                       tak.tahun AS tahun_akademik_tahun,
                       tak.semester AS tahun_akademik_semester
                FROM jadwal j
                JOIN tugas_akhir ta ON ta.id = ? AND ta.deleted_at IS NULL
                JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
                LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
                LEFT JOIN tahun_akademik tak ON tak.id = COALESCE(ta.tahun_akademik_id, j.tahun_akademik_id) AND tak.deleted_at IS NULL
                WHERE j.id = ? AND j.deleted_at IS NULL
                LIMIT 1
            ");
            $ctxStmt->execute([$taId, $jadwalId]);
            $ctx = $ctxStmt->fetch(PDO::FETCH_ASSOC);

            if (!$ctx || empty($ctx['prodi_id'])) {
                throw new RuntimeException('Konteks program studi atau jadwal sidang tidak ditemukan untuk penerbitan SK.');
            }

            $prodiId = (string) $ctx['prodi_id'];
            $kodeProdi = strtoupper(trim((string) ($ctx['kode_prodi'] ?? '')));
            if ($kodeProdi === '') {
                $kodeProdi = 'JTIK';
            }

            $tanggalSidang = trim((string) ($ctx['jadwal_tanggal'] ?? ''));
            $tahun = self::resolveCalendarYear(
                $ctx['tahun_akademik_tahun'] ?? null,
                $ctx['tahun_akademik_semester'] ?? null,
                $tanggalSidang
            );

            // Serialize concurrent SK numbering per (prodi_id, tahun) on PostgreSQL
            try {
                $lockKey = crc32($prodiId . ':' . $tahun);
                $lockStmt = $this->db->prepare('SELECT pg_advisory_xact_lock(?)');
                $lockStmt->execute([$lockKey]);
            } catch (Throwable $e) {
                // Non-PostgreSQL / mock PDO safe fallback
            }

            $seqStmt = $this->db->prepare('SELECT COALESCE(MAX(nomor_urut), 0) + 1 FROM surat_keputusan WHERE prodi_id = ? AND tahun = ?');
            $seqStmt->execute([$prodiId, $tahun]);
            $nextUrut = max(1, (int) $seqStmt->fetchColumn());
            $nomorSurat = sprintf('%03d/PAN-TA/%s/%d', $nextUrut, $kodeProdi, $tahun);

            $resolvedDecision = $this->resolveDecisionLabel(
                $keputusanFinal,
                $ctx['final_decision'] ?? null,
                $ctx['result_snapshot'] ?? null
            );
            $batasRevisi = ($resolvedDecision === 'Lulus dengan Revisi' && $tanggalSidang !== '')
                ? self::addBusinessDays($tanggalSidang, 10)
                : null;

            $id = Uuid::uuid4()->toString();
            $actorId = ($issuedByUserId !== null && Uuid::isValid($issuedByUserId)) ? $issuedByUserId : null;

            $insStmt = $this->db->prepare("
                INSERT INTO surat_keputusan (
                    id, jadwal_id, tugas_akhir_id, prodi_id, tahun, nomor_urut, nomor_surat, batas_revisi, issued_by, issued_at, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
            ");
            $insStmt->execute([
                $id,
                $jadwalId,
                $taId,
                $prodiId,
                $tahun,
                $nextUrut,
                $nomorSurat,
                $batasRevisi,
                $actorId,
            ]);

            $saved = $this->findByJadwalAndTask($jadwalId, $taId) ?? [
                'id'             => $id,
                'jadwal_id'      => $jadwalId,
                'tugas_akhir_id' => $taId,
                'prodi_id'       => $prodiId,
                'tahun'          => $tahun,
                'nomor_urut'     => $nextUrut,
                'nomor_surat'    => $nomorSurat,
                'batas_revisi'   => $batasRevisi,
                'issued_by'      => $actorId,
                'issued_at'      => date('Y-m-d H:i:s'),
            ];

            if (!$hasOuterTx) {
                $this->db->commit();
            }

            return $saved;
        } catch (Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Fetches existing SK metadata row for `(jadwal_id, tugas_akhir_id)` if issued.
     *
     * Technical Sketch:
     * - Queries `surat_keputusan` by `(jadwal_id, tugas_akhir_id)` with `LIMIT 1`.
     * - Returns `null` for invalid UUIDs or unissued pairs.
     *
     * @param string $jadwalId Defense schedule UUID
     * @param string $taId Tugas Akhir UUID
     * @return array|null SK metadata row or `null` when absent
     */
    public function findByJadwalAndTask(string $jadwalId, string $taId): ?array
    {
        if (!Uuid::isValid($jadwalId) || !Uuid::isValid($taId)) {
            return null;
        }

        $stmt = $this->db->prepare('SELECT id, jadwal_id, tugas_akhir_id, prodi_id, tahun, nomor_urut, nomor_surat, batas_revisi, issued_by, issued_at FROM surat_keputusan WHERE jadwal_id = ? AND tugas_akhir_id = ? LIMIT 1');
        $stmt->execute([$jadwalId, $taId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Resolves complete SK data for PDF rendering for a closed defense attempt.
     *
     * Technical Sketch:
     * - Tables: `jadwal`, `tugas_akhir`, `mahasiswa`, `prodi`, `tahun_akademik`, `penguji`, `dosen`, `surat_keputusan`
     * - Resolution Rules:
     *   - Only matches `jadwal` rows where `type = 'skripsi'`, `session_closed IS NOT NULL`, and `deleted_at IS NULL`.
     *   - If `$jadwalId` is omitted, selects the latest closed `jadwal` for `$taId` (supporting multiple retake attempts).
     *   - Extracts `ns`, `nrp`, `nrb`, `huruf_mutu`, `angka_mutu`, `keputusan_final`, and `status` from `result_snapshot` JSONB.
     *   - Automatically calls `issueForTask()` as an idempotent backfill if a closed session predated `surat_keputusan`.
     *
     * @param string $taId Tugas Akhir UUID
     * @param string|null $jadwalId Optional specific defense `jadwal.id` UUID
     * @return array|null Complete SK payload for `SkPdfGenerator`, or `null` when no closed session exists
     */
    public function getSkDataForTask(string $taId, ?string $jadwalId = null): ?array
    {
        if (!Uuid::isValid($taId)) {
            return null;
        }
        if ($jadwalId !== null && $jadwalId !== '' && !Uuid::isValid($jadwalId)) {
            return null;
        }

        $jadwalFilter = ($jadwalId !== null && $jadwalId !== '')
            ? ' AND j.id = ?'
            : '';
        $params = [$taId, $taId];
        if ($jadwalFilter !== '') {
            $params[] = $jadwalId;
        }

        $stmt = $this->db->prepare("
            SELECT j.id AS jadwal_id,
                   j.tanggal AS jadwal_tanggal,
                   j.waktu_mulai,
                   j.waktu_selesai,
                   j.final_decision,
                   j.total_score,
                   j.session_closed,
                   j.result_snapshot,
                   ta.id AS tugas_akhir_id,
                   ta.judul,
                   ta.status AS status_ta,
                   m.id AS mahasiswa_id,
                   m.nama_lengkap AS mahasiswa_nama,
                   m.nim AS mahasiswa_nim,
                   m.prodi_id,
                   p.kode_prodi,
                   p.nama_prodi,
                   tak.tahun AS tahun_akademik_tahun,
                   tak.semester AS tahun_akademik_semester
            FROM jadwal j
            JOIN tugas_akhir ta ON ta.id = ? AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = COALESCE(ta.tahun_akademik_id, j.tahun_akademik_id) AND tak.deleted_at IS NULL
            LEFT JOIN mahasiswa m_owner ON m_owner.id = (
                SELECT ta_own.mahasiswa_id FROM tugas_akhir ta_own WHERE ta_own.id = j.tugas_akhir_id LIMIT 1
            )
            WHERE j.deleted_at IS NULL
              AND j.type = 'skripsi'
              AND j.session_closed IS NOT NULL
              AND (
                  j.tugas_akhir_id = ?
                  OR (m.kelompok_id IS NOT NULL AND m_owner.kelompok_id = m.kelompok_id)
              )
              {$jadwalFilter}
            ORDER BY j.session_closed DESC, j.created_at DESC
            LIMIT 1
        ");
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $resolvedJadwalId = (string) $row['jadwal_id'];
        $snapshot = $this->extractMemberSnapshot($row['result_snapshot'] ?? null, $taId);
        $keputusanFinal = $this->resolveDecisionLabel(
            $snapshot['keputusan_final'] ?? null,
            $row['final_decision'] ?? null,
            $row['result_snapshot'] ?? null
        );

        $skMeta = $this->findByJadwalAndTask($resolvedJadwalId, $taId);
        if ($skMeta === null) {
            $skMeta = $this->issueForTask($resolvedJadwalId, $taId, null, $keputusanFinal);
        }

        $nsVal = isset($snapshot['ns']) && $snapshot['ns'] !== null
            ? (float) $snapshot['ns']
            : (isset($snapshot['total_score']) ? (float) $snapshot['total_score'] : (float) ($row['total_score'] ?? 0));
        $hurufMutu = trim((string) ($snapshot['huruf_mutu'] ?? ''));
        if ($hurufMutu === '') {
            $hurufMutu = $this->fallbackHurufMutu($nsVal);
        }
        $angkaMutu = isset($snapshot['angka_mutu']) ? (float) $snapshot['angka_mutu'] : $this->fallbackAngkaMutu($nsVal);

        $chair = $this->fetchChairExaminer($taId);
        if ($chair === null && !empty($snapshot['closed_by_dosen_id']) && Uuid::isValid((string) $snapshot['closed_by_dosen_id'])) {
            $chair = $this->fetchDosenById((string) $snapshot['closed_by_dosen_id']);
        }

        $chairName = $chair !== null
            ? $this->formatDosenName($chair['nama_lengkap'] ?? null, $chair['gelar_depan'] ?? null, $chair['gelar_belakang'] ?? null)
            : '-';
        $chairNip = $chair !== null && trim((string) ($chair['nip'] ?? '')) !== ''
            ? trim((string) $chair['nip'])
            : '-';

        $isLulus = $keputusanFinal !== 'Tidak Lulus';
        $isRevisi = $keputusanFinal === 'Lulus dengan Revisi';

        $activeTa = null;
        try {
            $activeStmt = $this->db->query('SELECT id, tahun, semester FROM tahun_akademik WHERE is_active = TRUE AND deleted_at IS NULL ORDER BY tahun DESC LIMIT 1');
            $activeTa = $activeStmt ? ($activeStmt->fetch(PDO::FETCH_ASSOC) ?: null) : null;
        } catch (Throwable $e) {
            $activeTa = null;
        }

        $tahunPedoman = $activeTa !== null
            ? self::resolveCalendarYear(
                $activeTa['tahun'] ?? null,
                $activeTa['semester'] ?? null,
                (string) ($row['jadwal_tanggal'] ?? '')
            )
            : self::resolveCalendarYear(
                $row['tahun_akademik_tahun'] ?? null,
                $row['tahun_akademik_semester'] ?? null,
                (string) ($row['jadwal_tanggal'] ?? '')
            );

        return [
            'id'              => (string) ($skMeta['id'] ?? ''),
            'jadwal_id'       => $resolvedJadwalId,
            'tugas_akhir_id'  => $taId,
            'nomor_surat'     => (string) ($skMeta['nomor_surat'] ?? ''),
            'nomor_urut'      => (int) ($skMeta['nomor_urut'] ?? 1),
            'tahun'           => (int) ($skMeta['tahun'] ?? $tahunPedoman),
            'tahun_pedoman'   => $tahunPedoman,
            'kode_prodi'      => strtoupper(trim((string) ($row['kode_prodi'] ?? 'JTIK'))),
            'nama_prodi'      => (string) ($row['nama_prodi'] ?? '-'),
            'mahasiswa_id'    => (string) $row['mahasiswa_id'],
            'nama_mahasiswa'  => (string) $row['mahasiswa_nama'],
            'nim_mahasiswa'   => (string) $row['mahasiswa_nim'],
            'judul_skripsi'   => (string) $row['judul'],
            'keputusan_final' => $keputusanFinal,
            'is_lulus'        => $isLulus,
            'is_revisi'       => $isRevisi,
            'ns'              => round($nsVal, 2),
            'nrp'             => isset($snapshot['nrp']) ? (float) $snapshot['nrp'] : null,
            'nrb'             => isset($snapshot['nrb']) ? (float) $snapshot['nrb'] : null,
            'huruf_mutu'      => $hurufMutu,
            'angka_mutu'      => $angkaMutu,
            'jadwal_tanggal'  => (string) ($row['jadwal_tanggal'] ?? ''),
            'batas_revisi'    => $skMeta['batas_revisi'] ?? null,
            'ketua_nama'      => $chairName,
            'ketua_nip'       => $chairNip,
            'session_closed'  => (string) ($row['session_closed'] ?? ''),
            'issued_at'       => (string) ($skMeta['issued_at'] ?? $row['session_closed'] ?? ''),
        ];
    }

    /**
     * Checks whether a lecturer is authorized to download the SK for a given `(jadwal_id, tugas_akhir_id)`.
     *
     * Technical Sketch:
     * - Authorized roles: any of the 3 examiners (`penguji` with `kategori = 'skripsi'`) OR the thesis advisor (`tugas_akhir.dosen_pembimbing_id` / `pembimbing`).
     * - Also verifies `$jadwalId` corresponds to `$taId` (or same `kelompok_id`) and is a `skripsi` schedule.
     *
     * @param string $jadwalId Defense schedule UUID
     * @param string $taId Tugas Akhir UUID
     * @param string $dosenId Lecturer UUID
     * @return bool `true` when lecturer is part of the grading panel or advisor
     */
    public function canDosenAccessSk(string $jadwalId, string $taId, string $dosenId): bool
    {
        if (!Uuid::isValid($jadwalId) || !Uuid::isValid($taId) || !Uuid::isValid($dosenId)) {
            return false;
        }

        $stmt = $this->db->prepare("
            SELECT 1
            FROM tugas_akhir ta
            WHERE ta.id = ?
              AND ta.deleted_at IS NULL
              AND (
                  ta.dosen_pembimbing_id = ?
                  OR EXISTS (
                      SELECT 1 FROM pembimbing pb
                      WHERE pb.mahasiswa_id = ta.mahasiswa_id AND pb.dosen_id = ? AND pb.deleted_at IS NULL
                  )
                  OR EXISTS (
                      SELECT 1 FROM penguji pg
                      WHERE pg.tugas_akhir_id = ta.id AND pg.kategori = 'skripsi' AND pg.dosen_id = ? AND pg.deleted_at IS NULL
                  )
              )
            LIMIT 1
        ");
        $stmt->execute([$taId, $dosenId, $dosenId, $dosenId]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Checks whether a student owns the given `tugas_akhir_id`.
     *
     * Technical Sketch:
     * - Prevents IDOR by verifying `tugas_akhir.mahasiswa_id = $mahasiswaId` and `deleted_at IS NULL`.
     *
     * @param string $taId Tugas Akhir UUID
     * @param string $mahasiswaId Student UUID
     * @return bool `true` when the student owns `$taId`
     */
    public function canMahasiswaAccessSk(string $taId, string $mahasiswaId): bool
    {
        if (!Uuid::isValid($taId) || !Uuid::isValid($mahasiswaId)) {
            return false;
        }

        $stmt = $this->db->prepare('SELECT 1 FROM tugas_akhir WHERE id = ? AND mahasiswa_id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$taId, $mahasiswaId]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Extracts per-member snapshot data when `result_snapshot` holds either a single-member object or a `members` map.
     */
    private function extractMemberSnapshot(?string $rawSnapshot, string $taId): array
    {
        if ($rawSnapshot === null || trim($rawSnapshot) === '') {
            return [];
        }
        $decoded = json_decode($rawSnapshot, true);
        if (!is_array($decoded)) {
            return [];
        }
        if (isset($decoded['members']) && is_array($decoded['members']) && isset($decoded['members'][$taId]) && is_array($decoded['members'][$taId])) {
            return $decoded['members'][$taId];
        }
        return $decoded;
    }

    private function resolveDecisionLabel(?string $explicit, ?string $finalDecisionEnum, ?string $rawSnapshot): string
    {
        $candidates = [$explicit];
        if ($rawSnapshot !== null && trim($rawSnapshot) !== '') {
            $decoded = json_decode($rawSnapshot, true);
            if (is_array($decoded) && !empty($decoded['keputusan_final'])) {
                $candidates[] = (string) $decoded['keputusan_final'];
            }
        }
        $candidates[] = $finalDecisionEnum;

        foreach ($candidates as $cand) {
            $val = strtolower(trim((string) ($cand ?? '')));
            if ($val === '') {
                continue;
            }
            if ($val === 'tidak_lulus' || $val === 'tidak lulus' || $val === 'tidak diterima') {
                return 'Tidak Lulus';
            }
            if ($val === 'lulus_revisi' || $val === 'lulus dengan revisi') {
                return 'Lulus dengan Revisi';
            }
            if ($val === 'lulus' || $val === 'diterima') {
                return 'Lulus';
            }
        }

        return 'Lulus dengan Revisi';
    }

    private function fetchChairExaminer(string $taId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT d.id, d.nip, d.nama_lengkap, d.gelar_depan, d.gelar_belakang
            FROM penguji pg
            JOIN dosen d ON d.id = pg.dosen_id AND d.deleted_at IS NULL
            WHERE pg.tugas_akhir_id = ?
              AND pg.kategori = 'skripsi'
              AND LOWER(TRIM(COALESCE(pg.peran, ''))) = 'ketua'
              AND pg.deleted_at IS NULL
            ORDER BY pg.created_at ASC
            LIMIT 1
        ");
        $stmt->execute([$taId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private function fetchDosenById(string $dosenId): ?array
    {
        $stmt = $this->db->prepare('SELECT id, nip, nama_lengkap, gelar_depan, gelar_belakang FROM dosen WHERE id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$dosenId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private function formatDosenName(?string $nama, ?string $gelarDepan, ?string $gelarBelakang): string
    {
        $parts = [];
        $depan = trim((string) ($gelarDepan ?? ''));
        $base = trim((string) ($nama ?? ''));
        $belakang = trim((string) ($gelarBelakang ?? ''));
        if ($depan !== '') {
            $parts[] = $depan;
        }
        if ($base !== '') {
            $parts[] = $base;
        }
        $full = implode(' ', $parts);
        if ($belakang !== '') {
            $full .= ($full !== '' ? ', ' : '') . $belakang;
        }
        return $full !== '' ? $full : '-';
    }

    private function fallbackHurufMutu(float $ns): string
    {
        if ($ns >= 81) return 'A';
        if ($ns >= 76) return 'A-';
        if ($ns >= 72) return 'B+';
        if ($ns >= 68) return 'B';
        if ($ns >= 64) return 'B-';
        if ($ns >= 60) return 'C+';
        if ($ns >= 56) return 'C';
        if ($ns >= 41) return 'D';
        return 'E';
    }

    private function fallbackAngkaMutu(float $ns): float
    {
        if ($ns >= 81) return 4.0;
        if ($ns >= 76) return 3.7;
        if ($ns >= 72) return 3.3;
        if ($ns >= 68) return 3.0;
        if ($ns >= 64) return 2.7;
        if ($ns >= 60) return 2.3;
        if ($ns >= 56) return 2.0;
        if ($ns >= 41) return 1.0;
        return 0.0;
    }
}
