<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/LogTugasAkhirModel.php';
require_once __DIR__ . '/../core/XlsxExporter.php';

use Ramsey\Uuid\Uuid;

class AdminHasilPenilaianSempro
{
    private PDO $db;

    /**
     * Menginisialisasi koneksi database PDO untuk model hasil penilaian sempro admin.
     */
    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Mengambil daftar hasil penilaian seminar proposal dengan dukungan pencarian dan filter status hasil.
     *
     * @param array $filters Filter opsional berisi kunci `q` (kata kunci pencarian) dan `status` (`Lulus`, `Tidak Lulus`, `Belum Dinilai`).
     * @return array Daftar data ringkasan hasil penilaian sempro yang telah diformat.
     */
    public function getList(array $filters = []): array
    {
        $search = trim((string) ($filters['q'] ?? ''));
        $statusFilter = trim((string) ($filters['status'] ?? ''));
        $params = [];
        $searchSql = '';
        if ($search !== '') {
            $kw = '%' . $search . '%';
            $searchSql = ' AND (m.nama_lengkap ILIKE ? OR m.nim ILIKE ? OR ta.judul ILIKE ? OR COALESCE(d.nama_lengkap, \'\') ILIKE ?)';
            $params = [$kw, $kw, $kw, $kw];
        }
        $statusSql = '';
        if ($statusFilter !== '') {
            $statusSql = " AND (
                CASE
                    WHEN ta.status IN ('revisi_proposal', 'bimbingan_skripsi', 'sidang_skripsi', 'revisi_skripsi', 'lulus') THEN 'Lulus'
                    WHEN ta.status = 'tidak_lulus' OR (COALESCE(ns_agg.jumlah_nilai, 0) > 0 AND ta.status = 'bimbingan_proposal') THEN 'Tidak Lulus'
                    WHEN COALESCE(ns_agg.jumlah_nilai, 0) > 0 THEN
                        CASE WHEN COALESCE(tak.min_sempro, 0) > 0 AND COALESCE(ns_agg.total_nilai, 0) < COALESCE(tak.min_sempro, 0)
                            THEN 'Tidak Lulus'
                            ELSE 'Lulus'
                        END
                    ELSE 'Belum Dinilai'
                END
            ) = ?";
            $params[] = $statusFilter;
        }

        $sql = "
            SELECT
                ta.id AS tugas_akhir_id,
                ta.judul,
                ta.status AS status_ta,
                ta.tahun_akademik_id,
                m.nama_lengkap AS mahasiswa_nama,
                m.nim,
                p.nama_prodi,
                d.nama_lengkap AS pembimbing_nama,
                d.gelar_depan AS pembimbing_gelar_depan,
                d.gelar_belakang AS pembimbing_gelar_belakang,
                tak.tahun AS tahun_akademik_tahun,
                tak.semester AS tahun_akademik_semester,
                tak.min_sempro,
                j.tanggal AS tanggal_sidang,
                j.waktu_mulai,
                j.waktu_selesai,
                l.gedung AS lokasi_gedung,
                l.ruangan AS lokasi_ruangan,
                l.jenis_pelaksanaan AS lokasi_jenis,
                l.link AS lokasi_link,
                COALESCE(j.total_score, ns_agg.total_nilai, 0) AS total_nilai,
                COALESCE(ns_agg.jumlah_nilai, 0) AS jumlah_nilai,
                ns_agg.catatan_terakhir
            FROM tugas_akhir ta
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            LEFT JOIN dosen d ON d.id = ta.dosen_pembimbing_id AND d.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = ta.tahun_akademik_id AND tak.deleted_at IS NULL
            LEFT JOIN LATERAL (
                SELECT j1.tanggal, j1.waktu_mulai, j1.waktu_selesai, j1.lokasi_id, j1.total_score
                FROM jadwal j1
                WHERE j1.tugas_akhir_id = ta.id
                  AND j1.type = 'sempro'
                  AND j1.deleted_at IS NULL
                ORDER BY j1.status DESC, j1.created_at DESC
                LIMIT 1
            ) j ON TRUE
            LEFT JOIN lokasi l ON l.id = j.lokasi_id AND l.deleted_at IS NULL
            LEFT JOIN LATERAL (
                SELECT
                    SUM(ns.skor_rata) AS total_nilai,
                    COUNT(ns.id) AS jumlah_nilai,
                    MAX(NULLIF(TRIM(ns.catatan), '')) AS catatan_terakhir
                FROM penguji pg
                JOIN nilai_sempro ns ON ns.penguji_id = pg.id AND ns.deleted_at IS NULL
                WHERE pg.tugas_akhir_id = ta.id
                  AND pg.kategori = 'sempro'
                  AND pg.deleted_at IS NULL
            ) ns_agg ON TRUE
            WHERE ta.deleted_at IS NULL
              AND (
                  COALESCE(ns_agg.jumlah_nilai, 0) > 0
                  OR j.tanggal IS NOT NULL
                  OR ta.status IN ('seminar_proposal', 'revisi_proposal', 'bimbingan_skripsi', 'sidang_skripsi', 'revisi_skripsi', 'lulus', 'tidak_lulus')
              )
              {$searchSql}
              {$statusSql}
            ORDER BY j.tanggal DESC NULLS LAST, m.nama_lengkap ASC
            LIMIT 500
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $items = [];
        foreach ($rows as $row) {
            $item = $this->hydrateRow($row);
            if ($statusFilter !== '' && $item['status_hasil'] !== $statusFilter) {
                continue;
            }
            $items[] = $item;
        }

        return $items;
    }

    /**
     * Mengambil data baris export Excel hasil seminar proposal dengan filter pencarian dan status aktif.
     *
     * Technical Sketch:
     * - Queries filtered Sempro results via `getList($filters)` (reusing search `q`, `status`, and `deleted_at IS NULL` filters).
     * - Batch-fetches up to 3 examiners (`penguji` JOIN `dosen`) per `tugas_akhir_id` in one `IN (...)` query,
     *   ordered by role priority (`ketua`/`penguji_1` -> `penguji_2` -> `penguji_3`, then `created_at ASC`).
     * - Produces standardized associative rows for `XlsxExporter::buildSemproExportRows()`.
     *
     * @param array{q?: string, status?: string} $filters Active index filters (`q`, `status`)
     * @return array<int, array{nim: string, tahun_ajaran: string, nama: string, prodi: string, pembimbing: string, judul: string, status_kelulusan: string, nilai_total: ?float, lokasi: string, jadwal: string, penguji_1: string, penguji_2: string, penguji_3: string}> Normalized export records
     */
    public function getExportRows(array $filters = []): array
    {
        $items = $this->getList($filters);
        if (empty($items)) {
            return [];
        }

        $taIds = array_values(array_unique(array_filter(array_column($items, 'tugas_akhir_id'))));
        $examinerMap = $this->fetchExaminersByTaskIds($taIds);

        $rows = [];
        foreach ($items as $item) {
            $taId = (string) ($item['tugas_akhir_id'] ?? '');
            $examiners = $examinerMap[$taId] ?? [];

            $tanggalSidang = (string) ($item['tanggal_sidang'] ?? '-');
            $waktuSidang = (string) ($item['waktu_sidang'] ?? '-');
            if ($tanggalSidang !== '-' && $waktuSidang !== '-') {
                $jadwalLabel = $tanggalSidang . ', ' . $waktuSidang . ' WIB';
            } elseif ($tanggalSidang !== '-') {
                $jadwalLabel = $tanggalSidang;
            } else {
                $jadwalLabel = '-';
            }

            $hasScore = ((int) ($item['jumlah_nilai'] ?? 0) > 0) || ((float) ($item['total_nilai'] ?? 0) > 0);

            $rows[] = [
                'nim'              => (string) ($item['nim'] ?? '-'),
                'tahun_ajaran'     => (string) ($item['tahun_ajaran'] ?? '-'),
                'nama'             => (string) ($item['mahasiswa_nama'] ?? '-'),
                'prodi'            => (string) ($item['nama_prodi'] ?? '-'),
                'pembimbing'       => (string) ($item['pembimbing_nama'] ?? '-'),
                'judul'            => (string) ($item['judul'] ?? '-'),
                'status_kelulusan' => (string) ($item['status_hasil'] ?? 'Belum Dinilai'),
                'nilai_total'      => $hasScore ? round((float) ($item['total_nilai'] ?? 0), 2) : null,
                'lokasi'           => (string) ($item['lokasi'] ?? '-'),
                'jadwal'           => $jadwalLabel,
                'penguji_1'        => $examiners[0] ?? '-',
                'penguji_2'        => $examiners[1] ?? '-',
                'penguji_3'        => $examiners[2] ?? '-',
            ];
        }

        return $rows;
    }

    /**
     * Mengambil daftar tugas akhir yang sudah memiliki penguji sempro tetapi belum memiliki nilai sempro.
     *
     * @return array Daftar opsi tugas akhir yang dapat dibuatkan penilaian sempro baru.
     */
    public function getCreatableOptions(): array
    {
        $sql = "
            SELECT
                ta.id AS tugas_akhir_id,
                ta.judul,
                m.nama_lengkap AS mahasiswa_nama,
                m.nim
            FROM tugas_akhir ta
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            WHERE ta.deleted_at IS NULL
              AND EXISTS (
                  SELECT 1 FROM penguji pg
                  WHERE pg.tugas_akhir_id = ta.id AND pg.kategori = 'sempro' AND pg.deleted_at IS NULL
              )
              AND NOT EXISTS (
                  SELECT 1 FROM penguji pg
                  JOIN nilai_sempro ns ON ns.penguji_id = pg.id AND ns.deleted_at IS NULL
                  WHERE pg.tugas_akhir_id = ta.id AND pg.kategori = 'sempro' AND pg.deleted_at IS NULL
              )
            ORDER BY m.nama_lengkap ASC
        ";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Mengambil detail lengkap hasil penilaian seminar proposal berdasarkan ID tugas akhir.
     *
     * @param string $taId ID UUID tugas akhir.
     * @return array|null Detail tugas akhir beserta komponen penilaian, daftar penguji, skor, dan ketua penguji, atau null jika tidak ditemukan.
     */
    public function getById(string $taId): ?array
    {
        if (!Uuid::isValid($taId)) {
            return null;
        }

        $stmt = $this->db->prepare("
            SELECT
                ta.id AS tugas_akhir_id,
                ta.judul,
                ta.sub_judul,
                ta.status AS status_ta,
                ta.tahun_akademik_id,
                m.nama_lengkap AS mahasiswa_nama,
                m.nim,
                p.nama_prodi,
                d.nama_lengkap AS pembimbing_nama,
                d.gelar_depan AS pembimbing_gelar_depan,
                d.gelar_belakang AS pembimbing_gelar_belakang,
                tak.tahun AS tahun_akademik_tahun,
                tak.semester AS tahun_akademik_semester,
                tak.min_sempro,
                j.tanggal AS tanggal_sidang,
                j.waktu_mulai,
                j.waktu_selesai,
                j.total_score AS jadwal_total_score,
                j.result_snapshot,
                l.gedung,
                l.ruangan
            FROM tugas_akhir ta
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            LEFT JOIN dosen d ON d.id = ta.dosen_pembimbing_id AND d.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = ta.tahun_akademik_id AND tak.deleted_at IS NULL
            LEFT JOIN LATERAL (
                SELECT j1.tanggal, j1.waktu_mulai, j1.waktu_selesai, j1.lokasi_id, j1.total_score, j1.result_snapshot
                FROM jadwal j1
                WHERE j1.tugas_akhir_id = ta.id AND j1.type = 'sempro' AND j1.deleted_at IS NULL
                ORDER BY j1.status DESC, j1.created_at DESC
                LIMIT 1
            ) j ON TRUE
            LEFT JOIN lokasi l ON l.id = j.lokasi_id AND l.deleted_at IS NULL
            WHERE ta.id = ? AND ta.deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([$taId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        $components = $this->getComponentsForTahun((string) ($row['tahun_akademik_id'] ?? ''));
        $assessors = $this->getAssessorsAndScores($taId, $components);
        $snapshot = !empty($row['result_snapshot'])
            ? json_decode((string) $row['result_snapshot'], true)
            : null;
        if (!is_array($snapshot)) {
            $snapshot = null;
        }

        $ketuaIndex = null;
        foreach ($assessors as $idx => $a) {
            if (in_array(strtolower(trim((string) $a['peran'])), ['ketua', 'ketua penguji'], true)) {
                $ketuaIndex = $idx;
                break;
            }
        }
        if ($ketuaIndex === null && !empty($assessors)) {
            $ketuaIndex = 0;
        }

        if ($ketuaIndex !== null && $snapshot !== null) {
            $assessors[$ketuaIndex] = $this->hydrateKetuaFromSnapshot($assessors[$ketuaIndex], $components, $snapshot);
        }

        $ketuaAssessor = $ketuaIndex !== null ? $assessors[$ketuaIndex] : null;

        $totalNilai = 0.0;
        $jumlahNilai = 0;
        $catatanList = [];
        foreach ($assessors as $a) {
            $totalNilai += $a['subtotal'];
            $jumlahNilai += count($a['scores']);
            if ($a['catatan'] !== '') {
                $catatanList[] = $a['peran_label'] . ' (' . $a['dosen_nama'] . '): ' . $a['catatan'];
            }
        }
        if ($jumlahNilai === 0 && isset($row['jadwal_total_score']) && $row['jadwal_total_score'] !== null) {
            $totalNilai = (float) $row['jadwal_total_score'];
        } elseif ($snapshot !== null && isset($snapshot['total_score']) && $ketuaAssessor !== null && empty($ketuaAssessor['scores'])) {
            $totalNilai = (float) $snapshot['total_score'];
        }

        $row['total_nilai'] = round($totalNilai, 2);
        $row['jumlah_nilai'] = $jumlahNilai;
        $row['catatan_terakhir'] = implode("\n", $catatanList);

        $detail = $this->hydrateRow($row);
        $detail['sub_judul'] = (string) ($row['sub_judul'] ?? '');
        $detail['lokasi'] = trim((string) ($row['gedung'] ?? '') . ' - ' . (string) ($row['ruangan'] ?? ''), ' -') ?: '-';
        $detail['components'] = $components;
        $detail['assessors'] = $assessors;
        $detail['ketua_assessor'] = $ketuaAssessor;
        $detail['max_score'] = round(array_reduce(
            $components,
            fn (float $c, array $k): float => $c + (5.0 * $this->resolveEffectiveBobot($k)),
            0.0
        ), 2);

        return $detail;
    }

    /**
     * Menyimpan skor dan catatan penilaian sempro dari para penguji serta memperbarui keputusan status dan snapshot jadwal.
     *
     * @param string $taId ID UUID tugas akhir.
     * @param array $scoresInput Peta skor per penguji dan komponen penilaian (`[penguji_id => [komponen_id => skor]]`).
     * @param array $notesInput Peta catatan per penguji (`[penguji_id => catatan]`).
     * @param string $keputusan Keputusan status opsional (`revisi_proposal` atau `bimbingan_proposal`).
     * @param string|null $actorUserId ID UUID user admin yang melakukan perubahan untuk pencatatan log dan notifikasi.
     * @return void
     */
    public function save(string $taId, array $scoresInput, array $notesInput, string $keputusan = '', ?string $actorUserId = null): void
    {
        $detail = $this->getById($taId);
        if (!$detail) {
            throw new \RuntimeException('Data tugas akhir tidak ditemukan.');
        }

        $assessors = $detail['assessors'];
        $components = $detail['components'];
        if (empty($assessors)) {
            throw new \RuntimeException('Belum ada penguji sempro yang ditetapkan untuk mahasiswa ini.');
        }
        if (empty($components)) {
            throw new \RuntimeException('Komponen penilaian sempro belum tersedia untuk tahun akademik ini.');
        }

        $compMap = [];
        foreach ($components as $c) {
            $compMap[$c['id']] = $c;
        }

        $this->db->beginTransaction();
        try {
            $savedAnyScore = false;
            foreach ($assessors as $assessor) {
                $pgId = $assessor['penguji_id'];
                $pgScores = is_array($scoresInput[$pgId] ?? null) ? $scoresInput[$pgId] : [];
                $pgNote = trim((string) ($notesInput[$pgId] ?? ''));
                $scoredByCompId = [];

                foreach ($compMap as $compId => $comp) {
                    if (!array_key_exists($compId, $pgScores) || trim((string) $pgScores[$compId]) === '') {
                        continue;
                    }
                    $rawScore = str_replace(',', '.', trim((string) $pgScores[$compId]));
                    if (!is_numeric($rawScore)) {
                        throw new \InvalidArgumentException("Nilai komponen {$comp['nama']} harus berupa angka.");
                    }
                    $score = (float) $rawScore;
                    if (!is_finite($score) || $score < 1 || $score > 5 || floor($score) !== $score) {
                        throw new \InvalidArgumentException("Nilai komponen {$comp['nama']} harus berupa pilihan skala 1 hingga 5.");
                    }
                    $scoredByCompId[(string) $compId] = $score;
                }

                if (!empty($scoredByCompId)) {
                    $this->saveSingleScoreRow($pgId, $components, $scoredByCompId, $pgNote);
                    $savedAnyScore = true;
                }
            }
            if (!$savedAnyScore) {
                throw new \InvalidArgumentException('Minimal satu nilai komponen penguji wajib diisi.');
            }

            $sumStmt = $this->db->prepare("
                SELECT COALESCE(SUM(ns.skor), 0) AS total_nilai
                FROM penguji pg
                JOIN nilai_sempro ns ON ns.penguji_id = pg.id AND ns.deleted_at IS NULL
                WHERE pg.tugas_akhir_id = ?
                  AND pg.kategori = 'sempro'
                  AND pg.deleted_at IS NULL
            ");
            $sumStmt->execute([$taId]);
            $recalculatedTotal = round((float) ($sumStmt->fetchColumn() ?: 0), 2);

            $jadwalRowStmt = $this->db->prepare("
                SELECT id, result_snapshot
                FROM jadwal
                WHERE tugas_akhir_id = ? AND type = 'sempro' AND deleted_at IS NULL
                ORDER BY created_at DESC
                LIMIT 1
            ");
            $jadwalRowStmt->execute([$taId]);
            $targetJadwal = $jadwalRowStmt->fetch(PDO::FETCH_ASSOC) ?: null;

            $hasDecisionUpdate = in_array($keputusan, ['revisi_proposal', 'bimbingan_proposal'], true);
            if ($hasDecisionUpdate) {
                $oldStatus = (string) $detail['status_ta'];
                if ($oldStatus !== $keputusan) {
                    $updTa = $this->db->prepare("
                        UPDATE tugas_akhir
                        SET status = ?,
                            sempro_approval_status = CASE WHEN ? = 'bimbingan_proposal' THEN 'belum_diajukan'::enum_type_tugas_akhir_approval_status ELSE 'disetujui'::enum_type_tugas_akhir_approval_status END,
                            sempro_approval_note = CASE WHEN ? = 'bimbingan_proposal' THEN NULL ELSE sempro_approval_note END,
                            sempro_registered_at = CASE WHEN ? = 'bimbingan_proposal' THEN NULL ELSE COALESCE(sempro_registered_at, CURRENT_TIMESTAMP) END,
                            sempro_last_rejected_at = CASE WHEN ? = 'bimbingan_proposal' THEN CURRENT_TIMESTAMP ELSE sempro_last_rejected_at END,
                            updated_at = CURRENT_TIMESTAMP
                        WHERE id = ?
                    ");
                    $updTa->execute([$keputusan, $keputusan, $keputusan, $keputusan, $keputusan, $taId]);

                    $taCtx = LogTugasAkhirModel::getTugasAkhirContext($this->db, (string) $taId);
                    $hasilLabel = $keputusan === 'revisi_proposal' ? 'Lulus (Revisi Proposal)' : 'Tidak Lulus';
                    $msg = 'Admin memperbarui hasil nilai Seminar Proposal (' . $hasilLabel . ')';
                    $recipients = [];
                    if ($taCtx && !empty($taCtx['mahasiswa_user_id'])) {
                        $recipients[] = ['user_id' => $taCtx['mahasiswa_user_id'], 'role' => 'mahasiswa', 'url' => '/mahasiswa/sempro/hasil'];
                    }
                    if ($taCtx && !empty($taCtx['pembimbing_user_id'])) {
                        $recipients[] = ['user_id' => $taCtx['pembimbing_user_id'], 'role' => 'dosen', 'url' => '/dosen/sempro/penilaian'];
                    }
                    LogTugasAkhirModel::notify(
                        $this->db,
                        (string) $taId,
                        (string) $actorUserId,
                        'sempro',
                        $msg,
                        (string) $oldStatus,
                        (string) $keputusan,
                        $recipients,
                        'Status hasil seminar proposal diperbarui oleh admin.'
                    );
                }
            }

            if ($targetJadwal) {
                $snap = json_decode((string) ($targetJadwal['result_snapshot'] ?? ''), true);
                if (!is_array($snap)) {
                    $snap = [];
                }
                $snap['event'] = $snap['event'] ?? 'session_closed';
                $snap['jadwal_id'] = $snap['jadwal_id'] ?? (string) $targetJadwal['id'];
                $snap['total_score'] = $recalculatedTotal;
                $snap['max_score'] = (float) ($detail['max_score'] ?? 0);
                $snap['minimum_score'] = (float) ($detail['min_sempro'] ?? 0);
                $snap['updated_at'] = date('c');

                if ($hasDecisionUpdate) {
                    $snap['status'] = $keputusan === 'revisi_proposal' ? 'Diterima' : 'Tidak Diterima';
                    $snap['keputusan_final'] = $snap['status'];
                    $snapshotJson = json_encode($snap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                    $updJadwal = $this->db->prepare("
                        UPDATE jadwal
                        SET status = FALSE,
                            session_closed = COALESCE(session_closed, CURRENT_TIMESTAMP),
                            final_decision = CASE WHEN ? = 'revisi_proposal' THEN 'lulus'::enum_type_keputusan ELSE 'tidak_lulus'::enum_type_keputusan END,
                            needs_reschedule = (? = 'bimbingan_proposal'),
                            total_score = ?,
                            result_snapshot = CAST(? AS JSONB),
                            updated_at = CURRENT_TIMESTAMP
                        WHERE id = ?
                    ");
                    $updJadwal->execute([$keputusan, $keputusan, $recalculatedTotal, $snapshotJson, $targetJadwal['id']]);
                } else {
                    $snapshotJson = json_encode($snap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    $updJadwal = $this->db->prepare("
                        UPDATE jadwal
                        SET total_score = ?,
                            result_snapshot = CAST(? AS JSONB),
                            updated_at = CURRENT_TIMESTAMP
                        WHERE id = ?
                    ");
                    $updJadwal->execute([$recalculatedTotal, $snapshotJson, $targetJadwal['id']]);
                }
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Menghapus seluruh nilai seminar proposal suatu tugas akhir secara lunak (soft delete) dan mereset hasil pada jadwal sempro.
     *
     * @param string $taId ID UUID tugas akhir.
     * @param string|null $actorUserId ID UUID user admin yang melakukan penghapusan (opsional).
     * @return bool True jika ada data nilai yang dihapus, false jika ID tidak valid, status final, atau tidak ada nilai yang dihapus.
     */
    public function delete(string $taId, ?string $actorUserId = null): bool
    {
        if (!Uuid::isValid($taId)) {
            return false;
        }
        $taStmt = $this->db->prepare('SELECT status FROM tugas_akhir WHERE id = ? AND deleted_at IS NULL LIMIT 1');
        $taStmt->execute([$taId]);
        $taStatus = (string) ($taStmt->fetchColumn() ?: '');
        if (in_array($taStatus, ['lulus', 'tidak_lulus'], true)) {
            return false;
        }
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("
                UPDATE nilai_sempro
                SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                WHERE deleted_at IS NULL
                  AND penguji_id IN (
                      SELECT id FROM penguji WHERE tugas_akhir_id = ? AND kategori = 'sempro' AND deleted_at IS NULL
                  )
            ");
            $stmt->execute([$taId]);
            $affected = $stmt->rowCount() > 0;
            if ($affected) {
                $resetJadwal = $this->db->prepare("
                    UPDATE jadwal
                    SET status = CASE WHEN session_closed IS NOT NULL THEN TRUE ELSE status END,
                        session_closed = NULL,
                        final_decision = NULL,
                        total_score = NULL,
                        result_snapshot = NULL,
                        needs_reschedule = FALSE,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE tugas_akhir_id = ?
                      AND type = 'sempro'
                      AND deleted_at IS NULL
                ");
                $resetJadwal->execute([$taId]);
            }
            $this->db->commit();
            return $affected;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function getComponentsForTahun(string $tahunAkademikId): array
    {
        if (!Uuid::isValid($tahunAkademikId)) {
            return [];
        }
        $stmt = $this->db->prepare("
            SELECT kp.id, kp.nama, kp.parameter_uji, kp.bobot, kp.max_nilai, r.nama AS rubrik_nama
            FROM rubrik r
            JOIN komponen_penilaian kp ON kp.rubrik_id = r.id AND kp.deleted_at IS NULL
            WHERE r.tahun_akademik_id = ? AND r.tipe = 'sempro' AND r.deleted_at IS NULL
            ORDER BY kp.created_at ASC, kp.nama ASC
        ");
        $stmt->execute([$tahunAkademikId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        return array_map(function (array $row): array {
            $effBobot = $this->resolveEffectiveBobot($row);
            $row['effective_bobot'] = $effBobot;
            $row['max_weighted'] = round(5.0 * $effBobot, 2);
            return $row;
        }, $rows);
    }

    private function getAssessorsAndScores(string $taId, array $components = []): array
    {
        $pgStmt = $this->db->prepare("
            SELECT pg.id AS penguji_id, pg.peran, d.nama_lengkap, d.gelar_depan, d.gelar_belakang
            FROM penguji pg
            JOIN dosen d ON d.id = pg.dosen_id AND d.deleted_at IS NULL
            WHERE pg.tugas_akhir_id = ? AND pg.kategori = 'sempro' AND pg.deleted_at IS NULL
            ORDER BY CASE LOWER(pg.peran)
                WHEN 'ketua' THEN 1
                WHEN 'ketua penguji' THEN 1
                WHEN 'penguji_2' THEN 2
                WHEN 'penguji 2' THEN 2
                WHEN 'penguji_3' THEN 3
                WHEN 'penguji 3' THEN 3
                WHEN 'pembimbing' THEN 4
                ELSE 5
            END, pg.created_at ASC
        ");
        $pgStmt->execute([$taId]);
        $pgRows = $pgStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $scoreStmt = $this->db->prepare('
            SELECT komponen_penilaian_id, skor, skor_rata, catatan
            FROM nilai_sempro
            WHERE penguji_id = ? AND deleted_at IS NULL
            ORDER BY COALESCE(updated_at, created_at) DESC
        ');

        $result = [];
        foreach ($pgRows as $pg) {
            $pgId = (string) $pg['penguji_id'];
            $scoreStmt->execute([$pgId]);
            $scoreRows = $scoreStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $extracted = $this->extractSimpleScoresFromRows($scoreRows, $components);
            $scores = $extracted['scores'];
            $weightedScores = $extracted['weighted_scores'];
            $catatan = $extracted['note'];
            $subtotal = !empty($weightedScores)
                ? round(array_sum($weightedScores), 2)
                : (!empty($scoreRows) ? (float) ($scoreRows[0]['skor'] ?? 0) : 0.0);

            $result[] = [
                'penguji_id'      => $pgId,
                'peran'           => (string) $pg['peran'],
                'peran_label'     => $this->formatPeranLabel((string) $pg['peran']),
                'dosen_nama'      => $this->formatDosenName($pg['nama_lengkap'] ?? null, $pg['gelar_depan'] ?? null, $pg['gelar_belakang'] ?? null),
                'scores'          => $scores,
                'weighted_scores' => $weightedScores,
                'subtotal'        => $subtotal,
                'catatan'         => $catatan,
            ];
        }
        return $result;
    }

    private function hydrateRow(array $row): array
    {
        $statusTa = (string) ($row['status_ta'] ?? '');
        $jumlahNilai = (int) ($row['jumlah_nilai'] ?? 0);
        $totalNilai = (float) ($row['total_nilai'] ?? 0);
        $minSempro = (float) ($row['min_sempro'] ?? 0);

        if (in_array($statusTa, ['revisi_proposal', 'bimbingan_skripsi', 'sidang_skripsi', 'revisi_skripsi', 'lulus'], true)) {
            $statusHasil = 'Lulus';
        } elseif ($statusTa === 'tidak_lulus' || ($jumlahNilai > 0 && $statusTa === 'bimbingan_proposal')) {
            $statusHasil = 'Tidak Lulus';
        } elseif ($jumlahNilai > 0) {
            $statusHasil = ($minSempro > 0 && $totalNilai < $minSempro) ? 'Tidak Lulus' : 'Lulus';
        } else {
            $statusHasil = 'Belum Dinilai';
        }

        $sem = !empty($row['tahun_akademik_semester']) ? ' ' . ucfirst((string) $row['tahun_akademik_semester']) : '';
        return [
            'tugas_akhir_id'  => (string) $row['tugas_akhir_id'],
            'mahasiswa_nama'  => (string) ($row['mahasiswa_nama'] ?? '-'),
            'nim'             => (string) ($row['nim'] ?? '-'),
            'nama_prodi'      => (string) ($row['nama_prodi'] ?? '-'),
            'judul'           => (string) ($row['judul'] ?? '-'),
            'status_ta'       => $statusTa,
            'pembimbing_nama' => $this->formatDosenName($row['pembimbing_nama'] ?? null, $row['pembimbing_gelar_depan'] ?? null, $row['pembimbing_gelar_belakang'] ?? null),
            'tahun_akademik'  => !empty($row['tahun_akademik_tahun']) ? trim((string) $row['tahun_akademik_tahun'] . $sem) : '-',
            'tahun_ajaran'    => XlsxExporter::formatTahunAjaran(
                $row['tahun_akademik_tahun'] ?? null,
                isset($row['tahun_akademik_semester']) ? (string) $row['tahun_akademik_semester'] : null
            ),
            'min_sempro'      => $minSempro,
            'tanggal_sidang'  => !empty($row['tanggal_sidang']) ? date('d M Y', strtotime((string) $row['tanggal_sidang'])) : '-',
            'waktu_sidang'    => (!empty($row['waktu_mulai']) && !empty($row['waktu_selesai'])) ? ($row['waktu_mulai'] . ' - ' . $row['waktu_selesai']) : '-',
            'lokasi'          => $this->formatLocationLabel($row),
            'total_nilai'     => $totalNilai,
            'jumlah_nilai'    => $jumlahNilai,
            'status_hasil'    => $statusHasil,
            'catatan'         => (string) ($row['catatan_terakhir'] ?? ''),
        ];
    }

    private function formatPeranLabel(string $peran): string
    {
        return match (strtolower(trim($peran))) {
            'ketua', 'ketua penguji' => 'Ketua Penguji',
            'penguji_2', 'penguji 2' => 'Penguji 2',
            'penguji_3', 'penguji 3' => 'Penguji 3',
            'pembimbing'             => 'Pembimbing',
            default                  => ucwords(str_replace('_', ' ', $peran)),
        };
    }

    private function formatDosenName(?string $nama, ?string $depan, ?string $belakang): string
    {
        if ($nama === null || trim($nama) === '') {
            return '-';
        }
        return trim((!empty($depan) ? $depan . ' ' : '') . $nama . (!empty($belakang) ? ', ' . $belakang : ''));
    }

    private function formatLocationLabel(array $row): string
    {
        $jenis = strtolower(trim((string) ($row['lokasi_jenis'] ?? '')));
        $link = trim((string) ($row['lokasi_link'] ?? ''));
        $base = trim((string) ($row['lokasi_gedung'] ?? '') . ' - ' . (string) ($row['lokasi_ruangan'] ?? ''), ' -');

        if ($jenis === 'daring') {
            if ($base !== '' && $link !== '') {
                return $base . ' (Daring)';
            }
            return $link !== '' ? $link : ($base !== '' ? $base : 'Daring');
        }

        return $base !== '' ? $base : '-';
    }

    /**
     * Batch-fetches formatted Sempro examiner names per `tugas_akhir_id` ordered by panel role priority.
     *
     * @param array<int, string> $taIds List of `tugas_akhir.id` UUIDs
     * @return array<string, array<int, string>> Map of `tugas_akhir_id` => up to 3 formatted examiner names
     */
    private function fetchExaminersByTaskIds(array $taIds): array
    {
        if (empty($taIds)) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($taIds), '?'));
        $stmt = $this->db->prepare("
            SELECT pg.tugas_akhir_id, pg.peran, d.nama_lengkap, d.gelar_depan, d.gelar_belakang
            FROM penguji pg
            JOIN dosen d ON d.id = pg.dosen_id AND d.deleted_at IS NULL
            WHERE pg.tugas_akhir_id IN ({$placeholders})
              AND pg.kategori = 'sempro'
              AND LOWER(TRIM(pg.peran)) <> 'pembimbing'
              AND pg.deleted_at IS NULL
            ORDER BY CASE LOWER(TRIM(pg.peran))
                WHEN 'ketua' THEN 1
                WHEN 'ketua penguji' THEN 1
                WHEN 'penguji_1' THEN 1
                WHEN 'penguji 1' THEN 1
                WHEN 'penguji_2' THEN 2
                WHEN 'penguji 2' THEN 2
                WHEN 'penguji_3' THEN 3
                WHEN 'penguji 3' THEN 3
                ELSE 4
            END, pg.created_at ASC
        ");
        $stmt->execute(array_values($taIds));
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $grouped = [];
        foreach ($rows as $row) {
            $taId = (string) ($row['tugas_akhir_id'] ?? '');
            if ($taId === '') {
                continue;
            }
            if (!isset($grouped[$taId])) {
                $grouped[$taId] = [];
            }
            if (count($grouped[$taId]) >= 3) {
                continue;
            }
            $grouped[$taId][] = $this->formatDosenName(
                $row['nama_lengkap'] ?? null,
                $row['gelar_depan'] ?? null,
                $row['gelar_belakang'] ?? null
            );
        }

        return $grouped;
    }

    private function resolveEffectiveBobot(array $component): float
    {
        if (isset($component['effective_bobot']) && (float) $component['effective_bobot'] > 0) {
            return (float) $component['effective_bobot'];
        }
        $rawBobot = (float) ($component['bobot'] ?? 0);
        if ($rawBobot > 0 && $rawBobot <= 1.0) {
            return round($rawBobot * 100.0, 2);
        }
        return $rawBobot > 0 ? round($rawBobot, 2) : 1.0;
    }

    private function saveSingleScoreRow(string $pengujiId, array $components, array $scoresByCompId, string $catatan): void
    {
        $entries = [];
        foreach ($components as $comp) {
            $compId = (string) ($comp['id'] ?? '');
            if ($compId === '' || !isset($scoresByCompId[$compId]) || $scoresByCompId[$compId] === '') {
                continue;
            }
            $val = round((float) $scoresByCompId[$compId], 2);
            $effBobot = $this->resolveEffectiveBobot($comp);
            $weightedVal = round($val * $effBobot, 2);
            $entries[$compId] = [
                'skor'      => $val,
                'skor_rata' => $weightedVal,
            ];
        }

        if (empty($entries)) {
            $delStmt = $this->db->prepare('
                UPDATE nilai_sempro
                SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                WHERE penguji_id = ? AND deleted_at IS NULL
            ');
            $delStmt->execute([$pengujiId]);
            return;
        }

        $normalizedNote = $catatan !== '' ? $catatan : null;

        $findStmt = $this->db->prepare('
            SELECT id, komponen_penilaian_id, skor, skor_rata, catatan
            FROM nilai_sempro
            WHERE penguji_id = ?
              AND deleted_at IS NULL
            ORDER BY COALESCE(updated_at, created_at) DESC
        ');
        $findStmt->execute([$pengujiId]);
        $existingRows = $findStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $existingByComp = [];
        $obsoleteIds = [];
        foreach ($existingRows as $row) {
            $cid = (string) ($row['komponen_penilaian_id'] ?? '');
            if ($cid !== '' && isset($entries[$cid]) && !isset($existingByComp[$cid])) {
                $existingByComp[$cid] = $row;
            } else {
                $obsoleteIds[] = (string) $row['id'];
            }
        }

        if (!empty($obsoleteIds)) {
            $ph = implode(',', array_fill(0, count($obsoleteIds), '?'));
            $cleanupStmt = $this->db->prepare("
                UPDATE nilai_sempro
                SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                WHERE id IN ($ph) AND deleted_at IS NULL
            ");
            $cleanupStmt->execute($obsoleteIds);
        }

        $updStmt = $this->db->prepare('
            UPDATE nilai_sempro
            SET skor = ?,
                skor_rata = ?,
                catatan = ?,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ');

        $insStmt = $this->db->prepare('
            INSERT INTO nilai_sempro (
                id, penguji_id, komponen_penilaian_id, catatan, skor, skor_rata, created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        ');

        foreach ($entries as $compId => $entry) {
            if (isset($existingByComp[$compId])) {
                $keepRow = $existingByComp[$compId];
                $sameSkor = abs((float) ($keepRow['skor'] ?? -1) - $entry['skor']) < 0.005;
                $sameRata = abs((float) ($keepRow['skor_rata'] ?? -1) - $entry['skor_rata']) < 0.005;
                $sameNote = ($keepRow['catatan'] ?? null) === $normalizedNote;
                if ($sameSkor && $sameRata && $sameNote) {
                    continue;
                }
                $updStmt->execute([$entry['skor'], $entry['skor_rata'], $normalizedNote, (string) $keepRow['id']]);
            } else {
                $insStmt->execute([
                    Uuid::uuid4()->toString(),
                    $pengujiId,
                    $compId,
                    $normalizedNote,
                    $entry['skor'],
                    $entry['skor_rata'],
                ]);
            }
        }
    }

    private function extractSimpleScoresFromRows(array $scoreRows, array $components): array
    {
        $compById = [];
        foreach ($components as $comp) {
            $id = (string) ($comp['id'] ?? '');
            if ($id !== '') {
                $compById[$id] = $comp;
            }
        }

        $scores = [];
        $weightedScores = [];
        $note = '';
        foreach ($scoreRows as $row) {
            if ($note === '' && isset($row['catatan']) && trim((string) $row['catatan']) !== '') {
                $note = trim((string) $row['catatan']);
            }
            $compId = (string) ($row['komponen_penilaian_id'] ?? '');
            if ($compId !== '' && !isset($scores[$compId])) {
                $rawVal = (float) ($row['skor'] ?? 0);
                $scores[$compId] = $rawVal;
                $effBobot = isset($compById[$compId]) ? $this->resolveEffectiveBobot($compById[$compId]) : 1.0;
                $weightedScores[$compId] = ($rawVal >= 1.0 && $rawVal <= 5.0)
                    ? round($rawVal * $effBobot, 2)
                    : round($rawVal, 2);
            }
        }

        return ['scores' => $scores, 'weighted_scores' => $weightedScores, 'note' => $note];
    }

    private function hydrateKetuaFromSnapshot(array $ketuaAssessor, array $components, array $snapshot): array
    {
        if (empty($components) || empty($snapshot['scores']) || !is_array($snapshot['scores'])) {
            return $ketuaAssessor;
        }

        $existingScores = is_array($ketuaAssessor['scores'] ?? null) ? $ketuaAssessor['scores'] : [];
        $needsHydration = count($existingScores) < count($components);
        if (!$needsHydration) {
            foreach ($existingScores as $val) {
                if ((float) $val > 5.0 || (float) $val < 1.0) {
                    $needsHydration = true;
                    break;
                }
            }
        }
        if (!$needsHydration) {
            return $ketuaAssessor;
        }

        $byId = [];
        $byName = [];
        foreach ($snapshot['scores'] as $key => $entry) {
            if (is_array($entry)) {
                $compKey = (string) ($entry['komponen_id'] ?? $entry['id'] ?? (!is_int($key) ? $key : ''));
                $nameKey = strtolower(trim((string) ($entry['nama'] ?? '')));
                if ($compKey !== '') {
                    $byId[$compKey] = $entry;
                }
                if ($nameKey !== '') {
                    $byName[$nameKey] = $entry;
                }
            } elseif (!is_int($key) && is_numeric($entry)) {
                $byId[(string) $key] = ['skor' => (float) $entry];
            }
        }

        $hydratedScores = [];
        $hydratedWeighted = [];
        $subtotal = 0.0;
        foreach ($components as $comp) {
            $cid = (string) ($comp['id'] ?? '');
            $cname = strtolower(trim((string) ($comp['nama'] ?? '')));
            $matched = $byId[$cid] ?? ($cname !== '' ? ($byName[$cname] ?? null) : null);
            if ($matched === null) {
                continue;
            }

            $effBobot = $this->resolveEffectiveBobot($comp);
            $rawVal = isset($matched['skor']) && is_numeric($matched['skor'])
                ? (float) $matched['skor']
                : (isset($matched['nilai']) && is_numeric($matched['nilai']) && $effBobot > 0
                    ? round((float) $matched['nilai'] / $effBobot, 2)
                    : null);
            if ($rawVal === null) {
                continue;
            }
            if ($rawVal > 5.0 && $effBobot > 0) {
                $rawVal = round($rawVal / $effBobot, 2);
            }

            $weightedVal = isset($matched['nilai']) && is_numeric($matched['nilai']) && $rawVal >= 1.0 && $rawVal <= 5.0
                ? round((float) $matched['nilai'], 2)
                : round($rawVal * $effBobot, 2);

            $hydratedScores[$cid] = $rawVal;
            $hydratedWeighted[$cid] = $weightedVal;
            $subtotal += $weightedVal;
        }

        if (!empty($hydratedScores)) {
            $ketuaAssessor['scores'] = $hydratedScores;
            $ketuaAssessor['weighted_scores'] = $hydratedWeighted;
            $ketuaAssessor['subtotal'] = round($subtotal, 2);
        } elseif (isset($snapshot['total_score']) && is_numeric($snapshot['total_score'])) {
            $ketuaAssessor['subtotal'] = round((float) $snapshot['total_score'], 2);
        }

        if (trim((string) ($ketuaAssessor['catatan'] ?? '')) === '' && !empty($snapshot['catatan_revisi'])) {
            $ketuaAssessor['catatan'] = trim((string) $snapshot['catatan_revisi']);
        }

        return $ketuaAssessor;
    }
}
