<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/LogTugasAkhirModel.php';
require_once __DIR__ . '/DosenPenilaianSkripsiModel.php';

use Ramsey\Uuid\Uuid;

class AdminHasilPenilaianSkripsi
{
    private PDO $db;
    private DosenPenilaianSkripsiModel $calcHelper;

    /**
     * Menginisialisasi koneksi database PDO dan helper perhitungan penilaian skripsi.
     */
    public function __construct()
    {
        global $conn;
        $this->db = $conn;
        $this->calcHelper = new DosenPenilaianSkripsiModel();
    }

    /**
     * Mengambil daftar hasil penilaian sidang skripsi dengan dukungan pencarian dan filter status hasil.
     *
     * @param array $filters Filter opsional berisi kunci `q` (kata kunci pencarian) dan `status` (`Lulus`, `Tidak Lulus`, `Belum Dinilai`).
     * @return array Daftar data ringkasan hasil penilaian sidang skripsi yang telah diformat.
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
                    WHEN ta.status IN ('revisi_skripsi', 'lulus') THEN 'Lulus'
                    WHEN ta.status = 'tidak_lulus' THEN 'Tidak Lulus'
                    WHEN COALESCE(ns_agg.jumlah_nilai, 0) > 0 THEN
                        CASE WHEN COALESCE(tak.min_skripsi, 0) > 0 AND COALESCE(ns_agg.total_nilai, 0) < COALESCE(tak.min_skripsi, 0)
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
                tak.min_skripsi,
                j.tanggal AS tanggal_sidang,
                j.waktu_mulai,
                j.waktu_selesai,
                COALESCE(ns_agg.total_nilai, 0) AS total_nilai,
                COALESCE(ns_agg.jumlah_nilai, 0) AS jumlah_nilai,
                ns_agg.catatan_terakhir
            FROM tugas_akhir ta
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            LEFT JOIN dosen d ON d.id = ta.dosen_pembimbing_id AND d.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = ta.tahun_akademik_id AND tak.deleted_at IS NULL
            LEFT JOIN LATERAL (
                SELECT j1.tanggal, j1.waktu_mulai, j1.waktu_selesai
                FROM jadwal j1
                WHERE j1.tugas_akhir_id = ta.id
                  AND j1.type = 'skripsi'
                  AND j1.deleted_at IS NULL
                ORDER BY j1.status DESC, j1.created_at DESC
                LIMIT 1
            ) j ON TRUE
            LEFT JOIN LATERAL (
                SELECT
                    SUM(ns.skor) AS total_nilai,
                    COUNT(ns.id) AS jumlah_nilai,
                    MAX(NULLIF(TRIM(ns.catatan), '')) AS catatan_terakhir
                FROM penguji pg
                JOIN nilai_skripsi ns ON ns.penguji_id = pg.id AND ns.deleted_at IS NULL
                WHERE pg.tugas_akhir_id = ta.id
                  AND pg.kategori = 'skripsi'
                  AND pg.deleted_at IS NULL
            ) ns_agg ON TRUE
            WHERE ta.deleted_at IS NULL
              AND (
                  COALESCE(ns_agg.jumlah_nilai, 0) > 0
                  OR j.tanggal IS NOT NULL
                  OR ta.status IN ('sidang_skripsi', 'revisi_skripsi', 'lulus', 'tidak_lulus')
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
     * Mengambil daftar tugas akhir yang sudah memiliki penguji skripsi tetapi belum memiliki nilai skripsi.
     *
     * @return array Daftar opsi tugas akhir yang dapat dibuatkan penilaian sidang skripsi baru.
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
                  WHERE pg.tugas_akhir_id = ta.id AND pg.kategori = 'skripsi' AND pg.deleted_at IS NULL
              )
              AND NOT EXISTS (
                  SELECT 1 FROM penguji pg
                  JOIN nilai_skripsi ns ON ns.penguji_id = pg.id AND ns.deleted_at IS NULL
                  WHERE pg.tugas_akhir_id = ta.id AND pg.kategori = 'skripsi' AND pg.deleted_at IS NULL
              )
            ORDER BY m.nama_lengkap ASC
        ";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Mengambil detail lengkap hasil penilaian sidang skripsi berdasarkan ID tugas akhir, termasuk agregasi nilai panel (NRP, NRB, NS, dan mutu).
     *
     * @param string $taId ID UUID tugas akhir.
     * @return array|null Detail tugas akhir beserta komponen penilaian, daftar penguji, skor, dan agregasi mutu, atau null jika tidak ditemukan.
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
                tak.min_skripsi,
                j.tanggal AS tanggal_sidang,
                j.waktu_mulai,
                j.waktu_selesai,
                l.gedung,
                l.ruangan
            FROM tugas_akhir ta
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            LEFT JOIN dosen d ON d.id = ta.dosen_pembimbing_id AND d.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = ta.tahun_akademik_id AND tak.deleted_at IS NULL
            LEFT JOIN LATERAL (
                SELECT j1.tanggal, j1.waktu_mulai, j1.waktu_selesai, j1.lokasi_id
                FROM jadwal j1
                WHERE j1.tugas_akhir_id = ta.id AND j1.type = 'skripsi' AND j1.deleted_at IS NULL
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

        $jumlahNilai = 0;
        $catatanList = [];
        foreach ($assessors as $a) {
            $jumlahNilai += count($a['scores']);
            if ($a['catatan'] !== '') {
                $catatanList[] = $a['peran_label'] . ' (' . $a['dosen_nama'] . '): ' . $a['catatan'];
            }
        }

        $panelAgg = $this->calcHelper->calculatePanelAggregation($assessors);
        $row['total_nilai'] = $jumlahNilai > 0 ? $panelAgg['ns'] : 0.0;
        $row['jumlah_nilai'] = $jumlahNilai;
        $row['catatan_terakhir'] = implode("\n", $catatanList);

        $detail = $this->hydrateRow($row);
        $detail['sub_judul'] = (string) ($row['sub_judul'] ?? '');
        $detail['lokasi'] = trim((string) ($row['gedung'] ?? '') . ' - ' . (string) ($row['ruangan'] ?? ''), ' -') ?: '-';
        $detail['components'] = $components;
        $detail['assessors'] = $assessors;
        $detail['nrp'] = $panelAgg['nrp'];
        $detail['nrb'] = $panelAgg['nrb'];
        $detail['ns'] = $jumlahNilai > 0 ? $panelAgg['ns'] : 0.0;
        $detail['angka_mutu'] = $jumlahNilai > 0 ? $panelAgg['mutu']['angka'] : 0.0;
        $detail['huruf_mutu'] = $jumlahNilai > 0 ? $panelAgg['mutu']['huruf'] : '-';
        $detail['max_score'] = 100.0;

        return $detail;
    }

    /**
     * Menyimpan skor dan catatan penilaian sidang skripsi dari para penguji, menghitung ulang agregasi panel, serta memperbarui status dan snapshot jadwal.
     *
     * @param string $taId ID UUID tugas akhir.
     * @param array $scoresInput Peta skor per penguji dan komponen penilaian (`[penguji_id => [komponen_id => skor]]`).
     * @param array $notesInput Peta catatan per penguji (`[penguji_id => catatan]`).
     * @param string $keputusan Keputusan status opsional (`revisi_skripsi`, `lulus`, atau `tidak_lulus`).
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
            throw new \RuntimeException('Belum ada penguji skripsi yang ditetapkan untuk mahasiswa ini.');
        }
        if (empty($components)) {
            throw new \RuntimeException('Komponen penilaian skripsi belum tersedia untuk tahun akademik ini.');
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
                    $minNilai = (float) ($comp['min_nilai'] ?? 0);
                    $maxNilai = (float) ($comp['max_nilai'] ?? 100);
                    if ($score < $minNilai || $score > $maxNilai) {
                        throw new \InvalidArgumentException("Nilai komponen {$comp['nama']} harus di antara {$minNilai} dan {$maxNilai}.");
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

            $updatedAssessors = $this->getAssessorsAndScores($taId, $components);
            $panelAgg = $this->calcHelper->calculatePanelAggregation($updatedAssessors);
            $recalculatedTotal = $panelAgg['ns'];

            $jadwalRowStmt = $this->db->prepare("
                SELECT id, result_snapshot
                FROM jadwal
                WHERE tugas_akhir_id = ? AND type = 'skripsi' AND deleted_at IS NULL
                ORDER BY created_at DESC
                LIMIT 1
            ");
            $jadwalRowStmt->execute([$taId]);
            $targetJadwal = $jadwalRowStmt->fetch(PDO::FETCH_ASSOC) ?: null;

            $hasDecisionUpdate = in_array($keputusan, ['revisi_skripsi', 'lulus', 'tidak_lulus'], true);
            if ($hasDecisionUpdate) {
                $oldStatus = (string) $detail['status_ta'];
                if ($oldStatus !== $keputusan) {
                    $updTa = $this->db->prepare('UPDATE tugas_akhir SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
                    $updTa->execute([$keputusan, $taId]);

                    $taCtx = LogTugasAkhirModel::getTugasAkhirContext($this->db, (string) $taId);
                    $hasilLabel = $keputusan === 'tidak_lulus' ? 'Tidak Lulus' : 'Lulus';
                    $msg = 'Admin memperbarui hasil nilai Sidang Skripsi (' . $hasilLabel . ')';
                    $recipients = [];
                    if ($taCtx && !empty($taCtx['mahasiswa_user_id'])) {
                        $recipients[] = ['user_id' => $taCtx['mahasiswa_user_id'], 'role' => 'mahasiswa', 'url' => '/mahasiswa/skripsi/hasil'];
                    }
                    if ($taCtx && !empty($taCtx['pembimbing_user_id'])) {
                        $recipients[] = ['user_id' => $taCtx['pembimbing_user_id'], 'role' => 'dosen', 'url' => '/dosen/skripsi/penilaian'];
                    }
                    LogTugasAkhirModel::notify(
                        $this->db,
                        (string) $taId,
                        (string) $actorUserId,
                        'skripsi',
                        $msg,
                        (string) $oldStatus,
                        (string) $keputusan,
                        $recipients,
                        'Status hasil sidang skripsi diperbarui oleh admin.'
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
                $snap['ns'] = $panelAgg['ns'];
                $snap['nrp'] = $panelAgg['nrp'];
                $snap['nrb'] = $panelAgg['nrb'];
                $snap['angka_mutu'] = $panelAgg['mutu']['angka'];
                $snap['huruf_mutu'] = $panelAgg['mutu']['huruf'];
                $snap['max_score'] = 100.0;
                $snap['minimum_score'] = (float) ($detail['min_skripsi'] ?? 0);
                $snap['updated_at'] = date('c');

                if ($hasDecisionUpdate) {
                    $snap['status'] = $keputusan === 'tidak_lulus' ? 'Tidak Diterima' : 'Diterima';
                    $snap['keputusan_final'] = match ($keputusan) {
                        'lulus'          => 'Lulus',
                        'revisi_skripsi' => 'Lulus dengan Revisi',
                        default          => 'Tidak Lulus',
                    };
                    $snapshotJson = json_encode($snap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                    $updJadwal = $this->db->prepare("
                        UPDATE jadwal
                        SET status = FALSE,
                            session_closed = COALESCE(session_closed, CURRENT_TIMESTAMP),
                            final_decision = CASE
                                WHEN ? = 'lulus' THEN 'lulus'::enum_type_keputusan
                                WHEN ? = 'revisi_skripsi' THEN 'lulus_revisi'::enum_type_keputusan
                                ELSE 'tidak_lulus'::enum_type_keputusan
                            END,
                            needs_reschedule = (? = 'tidak_lulus'),
                            total_score = ?,
                            result_snapshot = CAST(? AS JSONB),
                            updated_at = CURRENT_TIMESTAMP
                        WHERE id = ?
                    ");
                    $updJadwal->execute([$keputusan, $keputusan, $keputusan, $recalculatedTotal, $snapshotJson, $targetJadwal['id']]);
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
     * Menghapus seluruh nilai sidang skripsi suatu tugas akhir secara lunak (soft delete) dan mereset hasil pada jadwal skripsi.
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
                UPDATE nilai_skripsi
                SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                WHERE deleted_at IS NULL
                  AND penguji_id IN (
                      SELECT id FROM penguji WHERE tugas_akhir_id = ? AND kategori = 'skripsi' AND deleted_at IS NULL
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
                      AND type = 'skripsi'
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
            SELECT kp.id, kp.nama, kp.parameter_uji, kp.bobot, kp.min_nilai, kp.max_nilai, r.nama AS rubrik_nama
            FROM rubrik r
            JOIN komponen_penilaian kp ON kp.rubrik_id = r.id AND kp.deleted_at IS NULL
            WHERE r.tahun_akademik_id = ? AND r.tipe = 'skripsi' AND r.deleted_at IS NULL
            ORDER BY kp.created_at ASC, kp.nama ASC
        ");
        $stmt->execute([$tahunAkademikId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    private function getAssessorsAndScores(string $taId, array $components = []): array
    {
        $pgStmt = $this->db->prepare("
            SELECT pg.id AS penguji_id, pg.peran, d.nama_lengkap, d.gelar_depan, d.gelar_belakang
            FROM penguji pg
            JOIN dosen d ON d.id = pg.dosen_id AND d.deleted_at IS NULL
            WHERE pg.tugas_akhir_id = ? AND pg.kategori = 'skripsi' AND pg.deleted_at IS NULL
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
            SELECT komponen_penilaian_id, komponen_nilai_skripsi, skor, catatan
            FROM nilai_skripsi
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
            $catatan = $extracted['note'];
            $naNb = $this->calcHelper->calculateNaNbTotal($components, $scores);
            $subtotal = !empty($scores)
                ? $naNb['total']
                : (!empty($scoreRows) ? (float) ($scoreRows[0]['skor'] ?? 0) : 0.0);

            $result[] = [
                'penguji_id'  => $pgId,
                'peran'       => (string) $pg['peran'],
                'peran_label' => $this->formatPeranLabel((string) $pg['peran']),
                'dosen_nama'  => $this->formatDosenName($pg['nama_lengkap'] ?? null, $pg['gelar_depan'] ?? null, $pg['gelar_belakang'] ?? null),
                'scores'      => $scores,
                'na'          => $naNb['na'],
                'nb'          => $naNb['nb'],
                'subtotal'    => $subtotal,
                'total_score' => $subtotal,
                'catatan'     => $catatan,
            ];
        }
        return $result;
    }

    private function hydrateRow(array $row): array
    {
        $statusTa = (string) ($row['status_ta'] ?? '');
        $jumlahNilai = (int) ($row['jumlah_nilai'] ?? 0);
        $totalNilai = (float) ($row['total_nilai'] ?? 0);
        $minSkripsi = (float) ($row['min_skripsi'] ?? 0);

        if (in_array($statusTa, ['revisi_skripsi', 'lulus'], true)) {
            $statusHasil = 'Lulus';
        } elseif ($statusTa === 'tidak_lulus') {
            $statusHasil = 'Tidak Lulus';
        } elseif ($jumlahNilai > 0) {
            $statusHasil = ($minSkripsi > 0 && $totalNilai < $minSkripsi) ? 'Tidak Lulus' : 'Lulus';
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
            'min_skripsi'     => $minSkripsi,
            'tanggal_sidang'  => !empty($row['tanggal_sidang']) ? date('d M Y', strtotime((string) $row['tanggal_sidang'])) : '-',
            'waktu_sidang'    => (!empty($row['waktu_mulai']) && !empty($row['waktu_selesai'])) ? ($row['waktu_mulai'] . ' - ' . $row['waktu_selesai']) : '-',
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

    private function saveSingleScoreRow(string $pengujiId, array $components, array $scoresByCompId, string $catatan): void
    {
        $items = [];
        $primaryKomponenId = null;
        $sumSkor = 0.0;

        foreach ($components as $comp) {
            $compId = (string) ($comp['id'] ?? '');
            if ($compId === '' || !isset($scoresByCompId[$compId]) || $scoresByCompId[$compId] === '') {
                continue;
            }
            $val = round((float) $scoresByCompId[$compId], 2);
            if ($primaryKomponenId === null) {
                $primaryKomponenId = $compId;
            }
            $items[] = [
                'nama' => (string) ($comp['nama'] ?? 'Komponen'),
                'skor' => $val,
            ];
            $sumSkor += $val;
        }

        if ($primaryKomponenId === null || empty($items)) {
            return;
        }

        $naNb = $this->calcHelper->calculateNaNbTotal($components, $scoresByCompId);
        $skor = $naNb['total'];
        $divisor = max(1, count($components));
        $skorRata = round($skor / $divisor, 2);
        $jsonPayload = json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
        $normalizedNote = $catatan !== '' ? $catatan : null;

        $findStmt = $this->db->prepare('
            SELECT id
            FROM nilai_skripsi
            WHERE penguji_id = ?
              AND deleted_at IS NULL
            ORDER BY COALESCE(updated_at, created_at) DESC
        ');
        $findStmt->execute([$pengujiId]);
        $existingIds = $findStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

        if (!empty($existingIds)) {
            $keepId = (string) $existingIds[0];
            if (count($existingIds) > 1) {
                $cleanupStmt = $this->db->prepare('
                    UPDATE nilai_skripsi
                    SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                    WHERE penguji_id = ? AND id <> ? AND deleted_at IS NULL
                ');
                $cleanupStmt->execute([$pengujiId, $keepId]);
            }

            $updStmt = $this->db->prepare('
                UPDATE nilai_skripsi
                SET komponen_penilaian_id = ?,
                    komponen_nilai_skripsi = ?,
                    skor = ?,
                    skor_rata = ?,
                    catatan = ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ');
            $updStmt->execute([$primaryKomponenId, $jsonPayload, $skor, $skorRata, $normalizedNote, $keepId]);
            return;
        }

        $insStmt = $this->db->prepare('
            INSERT INTO nilai_skripsi (
                id, penguji_id, komponen_penilaian_id, catatan, komponen_nilai_skripsi, skor, skor_rata, created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        ');
        $insStmt->execute([Uuid::uuid4()->toString(), $pengujiId, $primaryKomponenId, $normalizedNote, $jsonPayload, $skor, $skorRata]);
    }

    private function extractSimpleScoresFromRows(array $scoreRows, array $components): array
    {
        $compIdByName = [];
        foreach ($components as $comp) {
            $id = (string) ($comp['id'] ?? '');
            $nameKey = strtolower(trim((string) ($comp['nama'] ?? '')));
            if ($id !== '' && $nameKey !== '' && !isset($compIdByName[$nameKey])) {
                $compIdByName[$nameKey] = $id;
            }
        }

        $scores = [];
        $note = '';
        foreach ($scoreRows as $row) {
            if ($note === '' && isset($row['catatan']) && trim((string) $row['catatan']) !== '') {
                $note = trim((string) $row['catatan']);
            }
            $rawJson = $row['komponen_nilai_skripsi'] ?? null;
            $decoded = is_string($rawJson) ? json_decode($rawJson, true) : (is_array($rawJson) ? $rawJson : null);
            if (is_array($decoded) && !empty($decoded)) {
                foreach ($decoded as $entry) {
                    if (!is_array($entry)) {
                        continue;
                    }
                    $compId = !empty($entry['komponen_penilaian_id'])
                        ? (string) $entry['komponen_penilaian_id']
                        : ($compIdByName[strtolower(trim((string) ($entry['nama'] ?? '')))] ?? '');
                    if ($compId !== '' && array_key_exists('skor', $entry) && !isset($scores[$compId])) {
                        $scores[$compId] = (float) $entry['skor'];
                    }
                }
                continue;
            }
            $compId = (string) ($row['komponen_penilaian_id'] ?? '');
            if ($compId !== '' && !isset($scores[$compId])) {
                $scores[$compId] = (float) ($row['skor'] ?? 0);
            }
        }

        return ['scores' => $scores, 'note' => $note];
    }
}
