<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class BeritaAcaraSemproModel
{
    private PDO $db;

    /**
     * Initializes PDO connection for Seminar Proposal Berita Acara retrieval and access guards.
     */
    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Resolves complete Berita Acara Proposal Skripsi (Form F3) data for a closed Sempro session.
     *
     * Technical Sketch:
     * - Tables: `jadwal`, `tugas_akhir`, `mahasiswa`, `prodi`, `tahun_akademik`, `dosen`, `penguji`, `pembimbing`
     * - Resolution Rules:
     *   - Only matches `jadwal` rows where `type = 'sempro'`, `session_closed IS NOT NULL`, and `deleted_at IS NULL`.
     *   - Supports both individual and group (`kelompok_id`) schedules by matching `j.tugas_akhir_id = $taId`
     *     or the schedule owner's `mahasiswa.kelompok_id = m.kelompok_id`.
     *   - When `$jadwalId` is omitted, selects the latest closed Sempro session (`ORDER BY j.session_closed DESC, j.created_at DESC`).
     *   - Fetches Sempro examiners (`penguji.kategori = 'sempro'`) ordered with Ketua Penguji first, then by `created_at ASC`.
     *   - Resolves Pembimbing 1 from `tugas_akhir.dosen_pembimbing_id`, falling back to active `pembimbing` table row.
     *
     * @param string $taId Tugas Akhir UUID
     * @param string|null $jadwalId Optional specific Sempro `jadwal.id` UUID
     * @return array|null Complete Berita Acara payload for `BeritaAcaraSemproPdfGenerator`, or `null` when unavailable
     */
    public function getBeritaAcaraDataForTask(string $taId, ?string $jadwalId = null): ?array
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
                   j.tugas_akhir_id AS jadwal_tugas_akhir_id,
                   j.tanggal AS jadwal_tanggal,
                   j.waktu_mulai,
                   j.waktu_selesai,
                   j.session_closed,
                   ta.id AS tugas_akhir_id,
                   ta.judul,
                   ta.dosen_pembimbing_id,
                   m.id AS mahasiswa_id,
                   m.nama_lengkap AS mahasiswa_nama,
                   m.nim AS mahasiswa_nim,
                   m.prodi_id,
                   p.kode_prodi,
                   p.nama_prodi,
                   tak.tahun AS tahun_akademik_tahun,
                   tak.semester AS tahun_akademik_semester,
                   dp.nama_lengkap AS pembimbing_nama,
                   dp.gelar_depan AS pembimbing_gelar_depan,
                   dp.gelar_belakang AS pembimbing_gelar_belakang
            FROM jadwal j
            JOIN tugas_akhir ta ON ta.id = ? AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = COALESCE(j.tahun_akademik_id, ta.tahun_akademik_id) AND tak.deleted_at IS NULL
            LEFT JOIN dosen dp ON dp.id = ta.dosen_pembimbing_id AND dp.deleted_at IS NULL
            LEFT JOIN mahasiswa m_owner ON m_owner.id = (
                SELECT ta_own.mahasiswa_id FROM tugas_akhir ta_own WHERE ta_own.id = j.tugas_akhir_id LIMIT 1
            )
            WHERE j.deleted_at IS NULL
              AND j.type = 'sempro'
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

        $examiners = $this->fetchSemproExaminers($taId);
        if (empty($examiners) && !empty($row['jadwal_tugas_akhir_id']) && (string) $row['jadwal_tugas_akhir_id'] !== $taId) {
            $examiners = $this->fetchSemproExaminers((string) $row['jadwal_tugas_akhir_id']);
        }

        $ketua = $examiners[0] ?? null;
        $penguji2 = $examiners[1] ?? null;
        $penguji3 = $examiners[2] ?? null;

        $ketuaNama = $ketua !== null
            ? $this->formatDosenName($ketua['nama_lengkap'] ?? null, $ketua['gelar_depan'] ?? null, $ketua['gelar_belakang'] ?? null)
            : '';
        $ketuaNip = $ketua !== null && trim((string) ($ketua['nip'] ?? '')) !== ''
            ? trim((string) $ketua['nip'])
            : '';

        $penguji2Nama = $penguji2 !== null
            ? $this->formatDosenName($penguji2['nama_lengkap'] ?? null, $penguji2['gelar_depan'] ?? null, $penguji2['gelar_belakang'] ?? null)
            : '';
        $penguji3Nama = $penguji3 !== null
            ? $this->formatDosenName($penguji3['nama_lengkap'] ?? null, $penguji3['gelar_depan'] ?? null, $penguji3['gelar_belakang'] ?? null)
            : '';

        $pembimbingNama = $this->formatDosenName(
            $row['pembimbing_nama'] ?? null,
            $row['pembimbing_gelar_depan'] ?? null,
            $row['pembimbing_gelar_belakang'] ?? null
        );
        if ($pembimbingNama === '') {
            $fallbackPembimbing = $this->fetchFallbackPembimbing((string) $row['mahasiswa_id']);
            if ($fallbackPembimbing !== null) {
                $pembimbingNama = $this->formatDosenName(
                    $fallbackPembimbing['nama_lengkap'] ?? null,
                    $fallbackPembimbing['gelar_depan'] ?? null,
                    $fallbackPembimbing['gelar_belakang'] ?? null
                );
            }
        }

        $jadwalTanggal = trim((string) ($row['jadwal_tanggal'] ?? ''));
        $tahun = $this->resolveYear(
            $row['tahun_akademik_tahun'] ?? null,
            $row['tahun_akademik_semester'] ?? null,
            $jadwalTanggal
        );

        return [
            'jadwal_id'       => (string) $row['jadwal_id'],
            'tugas_akhir_id'  => $taId,
            'mahasiswa_id'    => (string) $row['mahasiswa_id'],
            'nama_mahasiswa'  => (string) ($row['mahasiswa_nama'] ?? '-'),
            'nim_mahasiswa'   => (string) ($row['mahasiswa_nim'] ?? '-'),
            'kode_prodi'      => strtoupper(trim((string) ($row['kode_prodi'] ?? ''))),
            'nama_prodi'      => (string) ($row['nama_prodi'] ?? '-'),
            'judul_skripsi'   => (string) ($row['judul'] ?? '-'),
            'jadwal_tanggal'  => $jadwalTanggal,
            'session_closed'  => (string) ($row['session_closed'] ?? ''),
            'tahun'           => $tahun,
            'ketua_nama'      => $ketuaNama,
            'ketua_nip'       => $ketuaNip,
            'penguji_2_nama'  => $penguji2Nama,
            'penguji_3_nama'  => $penguji3Nama,
            'pembimbing_nama' => $pembimbingNama,
        ];
    }

    /**
     * Checks whether a closed Sempro session exists for a given `tugas_akhir_id`.
     *
     * Technical Sketch:
     * - Delegates to `getBeritaAcaraDataForTask()` so group schedule matching and `session_closed IS NOT NULL` rules remain unified.
     *
     * @param string $taId Tugas Akhir UUID
     * @return bool `true` when Berita Acara Sempro is ready to view/download
     */
    public function hasClosedBeritaAcara(string $taId): bool
    {
        return $this->getBeritaAcaraDataForTask($taId) !== null;
    }

    /**
     * Checks whether a lecturer is authorized to view/download the Berita Acara Sempro for `$taId`.
     *
     * Technical Sketch:
     * - Authorized roles: any Sempro examiner (`penguji` with `kategori = 'sempro'` on `$taId` or on `$jadwalId`'s owner task)
     *   OR the student's advisor (`tugas_akhir.dosen_pembimbing_id` / `pembimbing`).
     *
     * @param string $taId Tugas Akhir UUID
     * @param string $dosenId Lecturer UUID
     * @param string|null $jadwalId Optional Sempro `jadwal.id` UUID (used when invoked from grading session route)
     * @return bool `true` when lecturer is related to the student's Sempro panel or supervision
     */
    public function canDosenAccessBeritaAcara(string $taId, string $dosenId, ?string $jadwalId = null): bool
    {
        if (!Uuid::isValid($taId) || !Uuid::isValid($dosenId)) {
            return false;
        }
        if ($jadwalId !== null && $jadwalId !== '' && !Uuid::isValid($jadwalId)) {
            return false;
        }

        $jadwalExaminerClause = '';
        $params = [$taId, $dosenId, $dosenId, $dosenId];
        if ($jadwalId !== null && $jadwalId !== '') {
            $jadwalExaminerClause = "
                  OR EXISTS (
                      SELECT 1
                      FROM jadwal j
                      JOIN penguji pgj ON pgj.tugas_akhir_id = j.tugas_akhir_id
                                      AND pgj.kategori = 'sempro'
                                      AND pgj.dosen_id = ?
                                      AND pgj.deleted_at IS NULL
                      WHERE j.id = ? AND j.type = 'sempro' AND j.deleted_at IS NULL
                  )";
            $params[] = $dosenId;
            $params[] = $jadwalId;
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
                      WHERE pg.tugas_akhir_id = ta.id AND pg.kategori = 'sempro' AND pg.dosen_id = ? AND pg.deleted_at IS NULL
                  )
                  {$jadwalExaminerClause}
              )
            LIMIT 1
        ");
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Checks whether a student owns the given `tugas_akhir_id` (Anti-IDOR guard).
     *
     * Technical Sketch:
     * - Queries `tugas_akhir` for `id = $taId AND mahasiswa_id = $mahasiswaId AND deleted_at IS NULL`.
     *
     * @param string $taId Tugas Akhir UUID
     * @param string $mahasiswaId Student UUID
     * @return bool `true` when the student owns `$taId`
     */
    public function canMahasiswaAccessBeritaAcara(string $taId, string $mahasiswaId): bool
    {
        if (!Uuid::isValid($taId) || !Uuid::isValid($mahasiswaId)) {
            return false;
        }

        $stmt = $this->db->prepare('SELECT 1 FROM tugas_akhir WHERE id = ? AND mahasiswa_id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$taId, $mahasiswaId]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Resolves the latest `tugas_akhir.id` for a student that has a closed Sempro session.
     *
     * Technical Sketch:
     * - Queries `tugas_akhir` owned by `$mahasiswaId` joined with closed `jadwal` (`type = 'sempro'`, `session_closed IS NOT NULL`).
     * - Returns `null` when the student has no closed Sempro session yet.
     *
     * @param string $mahasiswaId Student UUID
     * @return string|null Tugas Akhir UUID or `null`
     */
    public function findLatestClosedSemproTaskForMahasiswa(string $mahasiswaId): ?string
    {
        if (!Uuid::isValid($mahasiswaId)) {
            return null;
        }

        $stmt = $this->db->prepare("
            SELECT ta.id
            FROM tugas_akhir ta
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            JOIN jadwal j ON j.type = 'sempro'
                         AND j.deleted_at IS NULL
                         AND j.session_closed IS NOT NULL
                         AND (
                             j.tugas_akhir_id = ta.id
                             OR (
                                 m.kelompok_id IS NOT NULL
                                 AND EXISTS (
                                     SELECT 1
                                     FROM tugas_akhir ta_own
                                     JOIN mahasiswa m_own ON m_own.id = ta_own.mahasiswa_id
                                     WHERE ta_own.id = j.tugas_akhir_id
                                       AND m_own.kelompok_id = m.kelompok_id
                                 )
                             )
                         )
            WHERE ta.mahasiswa_id = ?
              AND ta.deleted_at IS NULL
            ORDER BY j.session_closed DESC, ta.created_at DESC
            LIMIT 1
        ");
        $stmt->execute([$mahasiswaId]);
        $val = $stmt->fetchColumn();
        return $val ? (string) $val : null;
    }

    /**
     * Fetches Sempro examiners ordered with Ketua Penguji first, then Penguji 2 and Penguji 3.
     */
    private function fetchSemproExaminers(string $taId): array
    {
        $stmt = $this->db->prepare("
            SELECT pg.id,
                   pg.dosen_id,
                   pg.peran,
                   d.nip,
                   d.nama_lengkap,
                   d.gelar_depan,
                   d.gelar_belakang
            FROM penguji pg
            JOIN dosen d ON d.id = pg.dosen_id AND d.deleted_at IS NULL
            WHERE pg.tugas_akhir_id = ?
              AND pg.kategori = 'sempro'
              AND pg.deleted_at IS NULL
            ORDER BY CASE
                WHEN LOWER(TRIM(COALESCE(pg.peran, ''))) LIKE '%ketua%' THEN 0
                WHEN LOWER(TRIM(COALESCE(pg.peran, ''))) LIKE '%1%' THEN 1
                WHEN LOWER(TRIM(COALESCE(pg.peran, ''))) LIKE '%2%' THEN 2
                WHEN LOWER(TRIM(COALESCE(pg.peran, ''))) LIKE '%3%' THEN 3
                ELSE 4
            END, pg.created_at ASC
        ");
        $stmt->execute([$taId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Fetches primary advisor from `pembimbing` table when `tugas_akhir.dosen_pembimbing_id` is empty.
     */
    private function fetchFallbackPembimbing(string $mahasiswaId): ?array
    {
        if (!Uuid::isValid($mahasiswaId)) {
            return null;
        }

        $stmt = $this->db->prepare("
            SELECT d.nama_lengkap, d.gelar_depan, d.gelar_belakang
            FROM pembimbing pb
            JOIN dosen d ON d.id = pb.dosen_id AND d.deleted_at IS NULL
            WHERE pb.mahasiswa_id = ?
              AND pb.deleted_at IS NULL
            ORDER BY pb.created_at ASC
            LIMIT 1
        ");
        $stmt->execute([$mahasiswaId]);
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
        return $full;
    }

    private function resolveYear(?string $taTahun, ?string $taSemester, string $fallbackDate): int
    {
        if ($fallbackDate !== '' && preg_match('/^(\d{4})-\d{2}-\d{2}/', $fallbackDate, $m)) {
            return (int) $m[1];
        }
        $tahunStr = trim((string) ($taTahun ?? ''));
        if ($tahunStr !== '' && preg_match('/(\d{4})/', $tahunStr, $m)) {
            $baseYear = (int) $m[1];
            return strtolower(trim((string) ($taSemester ?? ''))) === 'genap'
                ? $baseYear + 1
                : $baseYear;
        }
        return (int) date('Y');
    }
}
