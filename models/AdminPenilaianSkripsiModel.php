<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/DosenPenilaianSkripsiModel.php';
require_once __DIR__ . '/LogTugasAkhirModel.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class AdminPenilaianSkripsiModel
{
    public const TIMEZONE = DosenPenilaianSkripsiModel::TIMEZONE;
    public const EVENT_SESSION_STARTED = DosenPenilaianSkripsiModel::EVENT_SESSION_STARTED;
    public const EVENT_RESULT_ACCEPTED = DosenPenilaianSkripsiModel::EVENT_RESULT_ACCEPTED;
    public const EVENT_RESULT_REJECTED = DosenPenilaianSkripsiModel::EVENT_RESULT_REJECTED;
    public const EVENT_DRAFT_NOTE = DosenPenilaianSkripsiModel::EVENT_DRAFT_NOTE;

    private const LOCKED_POST_SKRIPSI_STATUSES = [
        'lulus',
        'tidak_lulus',
    ];

    private PDO $db;
    private DosenPenilaianSkripsiModel $dosenModel;

    /**
     * Inisialisasi koneksi database dan model penilaian sidang skripsi dosen.
     */
    public function __construct()
    {
        global $conn;
        $this->db = $conn;
        $this->dosenModel = new DosenPenilaianSkripsiModel();
    }

    /**
     * Ambil ringkasan dan daftar jadwal/penilaian skripsi untuk halaman index admin.
     */
    public function getSummaryAndList(array $filters = []): array
    {
        $stmt = $this->db->query("
            SELECT j.id AS jadwal_id,
                   j.tugas_akhir_id,
                   j.status AS jadwal_aktif,
                   j.tahun_akademik_id,
                   j.tanggal,
                   j.waktu_mulai,
                   j.waktu_selesai,
                   j.created_at,
                   ta.judul,
                   ta.status AS status_ta,
                   ta.mahasiswa_id,
                   m.kelompok_id,
                   tak.tahun AS tahun_akademik_tahun,
                   tak.semester AS tahun_akademik_semester,
                   l.gedung,
                   l.ruangan,
                   l.jenis_pelaksanaan,
                   l.link AS lokasi_link
            FROM jadwal j
            JOIN tugas_akhir ta ON ta.id = j.tugas_akhir_id AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = j.tahun_akademik_id AND tak.deleted_at IS NULL
            LEFT JOIN lokasi l ON l.id = j.lokasi_id AND l.deleted_at IS NULL
            WHERE j.deleted_at IS NULL
              AND j.type = 'skripsi'
            ORDER BY j.tanggal DESC, j.waktu_mulai DESC, j.created_at DESC
        ");
        $rows = $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];

        $jadwalIds = array_map(static fn (array $row): string => (string) $row['jadwal_id'], $rows);
        $sessionMap = $this->dosenModel->getSessionStatusesForSchedules($jadwalIds);

        $summary = [
            'total'   => 0,
            'selesai' => 0,
            'draft'   => 0,
            'belum'   => 0,
        ];

        $search = strtolower(trim((string) ($filters['q'] ?? '')));
        $statusFilter = trim((string) ($filters['status'] ?? ''));

        $items = [];
        foreach ($rows as $row) {
            $jadwalId = (string) $row['jadwal_id'];
            $sessionInfo = $sessionMap[$jadwalId] ?? ['status' => 'belum_dimulai', 'started_at' => null, 'closed_at' => null];
            $sessionStatus = (string) $sessionInfo['status'];
            $isClosed = $sessionStatus === 'ditutup';
            $hasDraftScores = !$isClosed && $this->hasAnyScoresForSchedule($row, $sessionInfo['started_at']);

            if ($isClosed) {
                $assessmentKey = 'selesai';
                $assessmentLabel = 'Selesai Dinilai';
            } elseif ($sessionStatus === 'berlangsung' || $hasDraftScores) {
                $assessmentKey = 'draft';
                $assessmentLabel = 'Sedang Dinilai / Draft';
            } else {
                $assessmentKey = 'belum';
                $assessmentLabel = 'Belum Dinilai';
            }

            $summary['total']++;
            $summary[$assessmentKey]++;

            $examiners = $this->fetchExaminers((string) $row['tugas_akhir_id']);
            $chairName = '-';
            foreach ($examiners as $ex) {
                if ($this->dosenModel->isChairRole((string) ($ex['peran'] ?? ''))) {
                    $chairName = $this->dosenModel->formatDosenName($ex['nama_lengkap'] ?? null, $ex['gelar_depan'] ?? null, $ex['gelar_belakang'] ?? null);
                    break;
                }
            }

            $members = $this->dosenModel->fetchSessionMembers($row, $jadwalId, $isClosed);
            $memberSummaries = array_map(static fn (array $m): array => [
                'mahasiswa_id'   => (string) $m['mahasiswa_id'],
                'tugas_akhir_id' => (string) $m['tugas_akhir_id'],
                'nama'           => (string) $m['nama_lengkap'],
                'nim'            => (string) $m['nim'],
                'prodi'          => (string) ($m['nama_prodi'] ?? '-'),
            ], $members);

            $academicYearLabel = $this->formatAcademicYear(
                isset($row['tahun_akademik_tahun']) ? (int) $row['tahun_akademik_tahun'] : null,
                $row['tahun_akademik_semester'] ?? null
            );

            $locationLabel = $this->formatLocationLabel($row);

            $item = [
                'jadwal_id'         => $jadwalId,
                'tugas_akhir_id'    => (string) $row['tugas_akhir_id'],
                'tanggal'           => (string) $row['tanggal'],
                'waktu_mulai'       => (string) $row['waktu_mulai'],
                'waktu_selesai'     => (string) $row['waktu_selesai'],
                'lokasi'            => $locationLabel,
                'judul'             => (string) $row['judul'],
                'tahun_akademik'    => $academicYearLabel,
                'chair_name'        => $chairName,
                'member_count'      => count($members),
                'members'           => $memberSummaries,
                'assessment_key'    => $assessmentKey,
                'assessment_label'  => $assessmentLabel,
                'session_status'    => $sessionStatus,
                'is_closed'         => $isClosed,
                'has_assessment'    => $isClosed || $hasDraftScores,
            ];

            if ($statusFilter !== '' && $assessmentKey !== $statusFilter) {
                continue;
            }

            if ($search !== '') {
                $memberText = implode(' ', array_map(static fn ($m) => $m['nama'] . ' ' . $m['nim'], $memberSummaries));
                $haystack = strtolower($row['judul'] . ' ' . $chairName . ' ' . $memberText);
                if (!str_contains($haystack, $search)) {
                    continue;
                }
            }

            $items[] = $item;
        }

        return [
            'summary' => $summary,
            'items'   => $items,
        ];
    }

    /**
     * Ambil seluruh baris export Excel untuk halaman Penilaian Sidang Skripsi Admin.
     *
     * Technical Sketch:
     * - Reuses `getSummaryAndList($filters)` so active `q` and `status` (`selesai`, `draft`, `belum`) filters apply identically.
     * - Hydrates each schedule via `getDetailByJadwalId()` to retrieve `NS`/`total_score`, `keputusan_final`/`status_hasil`,
     *   `pembimbing`, `lokasi`, `tahun_akademik`, and examiners.
     * - Filters out the `pembimbing` panel entry so `penguji_1..3` strictly reflect the 3 examiners (Ketua first).
     *
     * @param array{q?: string, status?: string} $filters Active index filter criteria
     * @return array<int, array{nim: string, tahun_ajaran: string, nama: string, prodi: string, pembimbing: string, judul: string, status_kelulusan: string, nilai_total: ?float, lokasi: string, jadwal: string, penguji_1: string, penguji_2: string, penguji_3: string}> Normalized export rows
     */
    public function getExportRows(array $filters = []): array
    {
        $data = $this->getSummaryAndList($filters);
        $items = $data['items'] ?? [];
        if (empty($items)) {
            return [];
        }

        $rows = [];
        foreach ($items as $item) {
            $jadwalId = (string) ($item['jadwal_id'] ?? $item['id'] ?? '');
            if ($jadwalId === '') {
                continue;
            }
            $detail = $this->getDetailByJadwalId($jadwalId);
            if ($detail === null) {
                continue;
            }

            $examinerNames = [];
            foreach (($detail['examiners'] ?? []) as $ex) {
                $roleKey = strtolower(trim((string) ($ex['role_key'] ?? '')));
                $peran = strtolower(trim((string) ($ex['peran'] ?? '')));
                if ($roleKey === 'pembimbing' || str_contains($peran, 'pembimbing')) {
                    continue;
                }
                $examinerNames[] = (string) ($ex['nama'] ?? '-');
                if (count($examinerNames) >= 3) {
                    break;
                }
            }

            $tanggalRaw = trim((string) ($detail['tanggal'] ?? ''));
            $dateLabel = $tanggalRaw !== '' ? date('d M Y', strtotime($tanggalRaw)) : '-';
            $waktuMulai = trim((string) ($detail['waktu_mulai'] ?? ''));
            $waktuSelesai = trim((string) ($detail['waktu_selesai'] ?? ''));
            if ($dateLabel !== '-' && $waktuMulai !== '' && $waktuSelesai !== '') {
                $jadwalLabel = $dateLabel . ', ' . $waktuMulai . ' - ' . $waktuSelesai . ' WIB';
            } else {
                $jadwalLabel = $dateLabel;
            }

            $isClosed = !empty($detail['is_closed']);
            $fallbackStatus = (string) ($detail['assessment_label'] ?? 'Belum Dinilai');
            $tahunAjaran = str_replace(' · ', ' ', (string) ($detail['tahun_akademik'] ?? '-'));

            foreach (($detail['members'] ?? []) as $member) {
                if ($isClosed) {
                    $statusKelulusan = trim((string) ($member['keputusan_final'] ?? ''));
                    if ($statusKelulusan === '') {
                        $statusKelulusan = trim((string) ($member['status_hasil'] ?? ''));
                    }
                    if ($statusKelulusan === '') {
                        $statusKelulusan = $fallbackStatus;
                    }
                } else {
                    $statusKelulusan = $fallbackStatus;
                }

                $nsVal = (float) ($member['ns'] ?? 0);
                $totalScoreVal = (float) ($member['total_score'] ?? 0);
                $hasScore = $isClosed || ((int) ($member['filled_count'] ?? 0) > 0) || $nsVal > 0;
                $nilaiTotal = $hasScore
                    ? round($nsVal > 0 ? $nsVal : $totalScoreVal, 2)
                    : null;

                $rows[] = [
                    'nim'              => (string) ($member['nim'] ?? '-'),
                    'tahun_ajaran'     => $tahunAjaran,
                    'nama'             => (string) ($member['name'] ?? '-'),
                    'prodi'            => (string) ($member['prodi'] ?? '-'),
                    'pembimbing'       => (string) ($detail['pembimbing'] ?? '-'),
                    'judul'            => (string) ($detail['judul'] ?? '-'),
                    'status_kelulusan' => $statusKelulusan,
                    'nilai_total'      => $nilaiTotal,
                    'lokasi'           => (string) ($detail['lokasi'] ?? '-'),
                    'jadwal'           => $jadwalLabel,
                    'penguji_1'        => $examinerNames[0] ?? '-',
                    'penguji_2'        => $examinerNames[1] ?? '-',
                    'penguji_3'        => $examinerNames[2] ?? '-',
                ];
            }
        }

        return $rows;
    }

    /**
     * Jadwal skripsi yang belum memiliki penilaian final untuk dropdown create form.
     */
    public function getCreatableScheduleOptions(): array
    {
        $all = $this->getSummaryAndList();
        $options = [];

        foreach ($all['items'] as $item) {
            if ($item['assessment_key'] !== 'selesai') {
                $options[] = [
                    'id'             => $item['jadwal_id'],
                    'tanggal'        => $item['tanggal'],
                    'waktu_mulai'    => $item['waktu_mulai'],
                    'judul'          => $item['judul'],
                    'members'        => $item['members'],
                    'chair_name'     => $item['chair_name'],
                    'tahun_akademik' => $item['tahun_akademik'],
                    'assessment_key' => $item['assessment_key'],
                ];
            }
        }

        return $options;
    }

    /**
     * Mengambil detail lengkap sesi penilaian sidang skripsi berdasarkan jadwal_id untuk admin.
     */
    public function getDetailByJadwalId(string $jadwalId): ?array
    {
        if (!Uuid::isValid($jadwalId)) {
            return null;
        }

        $stmt = $this->db->prepare("
            SELECT j.id AS jadwal_id,
                   j.tugas_akhir_id,
                   j.status AS jadwal_aktif,
                   j.tahun_akademik_id,
                   j.tanggal,
                   j.waktu_mulai,
                   j.waktu_selesai,
                   ta.judul,
                   ta.status AS status_ta,
                   ta.dosen_pembimbing_id,
                   ta.mahasiswa_id,
                   m.kelompok_id,
                   p.nama_lengkap AS pembimbing_nama,
                   p.gelar_depan AS pembimbing_gelar_depan,
                   p.gelar_belakang AS pembimbing_gelar_belakang,
                   tak.tahun AS tahun_akademik_tahun,
                   tak.semester AS tahun_akademik_semester,
                   tak.min_skripsi,
                   l.gedung,
                   l.ruangan,
                   l.jenis_pelaksanaan,
                   l.link AS lokasi_link
            FROM jadwal j
            JOIN tugas_akhir ta ON ta.id = j.tugas_akhir_id AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN dosen p ON p.id = ta.dosen_pembimbing_id AND p.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = j.tahun_akademik_id AND tak.deleted_at IS NULL
            LEFT JOIN lokasi l ON l.id = j.lokasi_id AND l.deleted_at IS NULL
            WHERE j.id = ? AND j.deleted_at IS NULL AND j.type = 'skripsi'
            LIMIT 1
        ");
        $stmt->execute([$jadwalId]);
        $schedule = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$schedule) {
            return null;
        }

        $sessionLogs = $this->getSessionLogs($jadwalId);
        $isClosed = $sessionLogs['closed_at'] !== null;
        $isStarted = $sessionLogs['started_at'] !== null || $isClosed;

        $examiners = $this->fetchExaminers((string) $schedule['tugas_akhir_id']);
        $chairExaminer = null;
        foreach ($examiners as $ex) {
            if ($this->dosenModel->isChairRole((string) ($ex['peran'] ?? ''))) {
                $chairExaminer = $ex;
                break;
            }
        }
        $chairDosenId = $chairExaminer !== null ? (string) $chairExaminer['dosen_id'] : null;

        $rubrik = $this->fetchSkripsiRubrik((string) $schedule['tahun_akademik_id']);
        $components = $rubrik !== null ? $this->fetchRubrikComponents((string) $rubrik['id']) : [];

        $maxScore = $this->dosenModel->getNormalizedMaxScore($components);

        $minSkripsiRaw = $schedule['min_skripsi'] ?? null;
        $minimumScore = ($minSkripsiRaw !== null && $minSkripsiRaw !== '')
            ? (float) $minSkripsiRaw
            : round($maxScore * 0.8, 2);

        $panelAssessors = $this->dosenModel->fetchPanelAssessors($schedule, (string) $schedule['tugas_akhir_id']);

        $memberRows = $this->dosenModel->fetchSessionMembers($schedule, $jadwalId, $isClosed);
        $closedSnapshots = $isClosed
            ? $this->getClosedSnapshotsByTask($jadwalId, array_column($memberRows, 'tugas_akhir_id'))
            : [];

        $members = [];
        $hasAnyScoreInDb = false;

        foreach ($memberRows as $memberRow) {
            $mTaId = (string) $memberRow['tugas_akhir_id'];
            $snapshot = $closedSnapshots[$mTaId] ?? null;

            $scores = [];
            $revision = '';
            $statusHasil = null;
            $keputusanFinal = '';
            $minBimbinganBaru = null;
            $memberAssessors = [];
            $assessorsSum = 0.0;
            $revisions = [];

            if ($snapshot !== null) {
                if (isset($snapshot['scores']) && is_array($snapshot['scores'])) {
                    foreach ($snapshot['scores'] as $compId => $scoreInfo) {
                        $scores[(string) $compId] = is_array($scoreInfo) && isset($scoreInfo['skor'])
                            ? (string) $scoreInfo['skor']
                            : (string) $scoreInfo;
                    }
                }
                $revision = (string) ($snapshot['catatan_revisi'] ?? '');
                $statusHasil = (string) ($snapshot['status'] ?? '');
                $keputusanFinal = trim((string) ($snapshot['keputusan_final'] ?? ''));
                if (isset($snapshot['min_bimbingan_baru'])) {
                    $minBimbinganBaru = (int) $snapshot['min_bimbingan_baru'];
                }
                if (is_array($snapshot['assessors'] ?? null)) {
                    $memberAssessors = $snapshot['assessors'];
                    foreach ($memberAssessors as $ma) {
                        $assessorsSum += (float) ($ma['total_score'] ?? 0);
                    }
                }
                if (isset($snapshot['total_sum_4_assessors'])) {
                    $assessorsSum = (float) $snapshot['total_sum_4_assessors'];
                }
                if (is_array($snapshot['revisions'] ?? null)) {
                    $revisions = $snapshot['revisions'];
                }
                $hasAnyScoreInDb = true;
            } else {
                $memberPanel = $this->dosenModel->fetchPanelAssessors($schedule, $mTaId, $memberRow);
                foreach ($memberPanel as $assessor) {
                    $aDosenId = (string) $assessor['dosen_id'];
                    $aScoreRows = $this->fetchScoresForMember($mTaId, $aDosenId);
                    $extracted = $this->extractSimpleScoresFromRows($aScoreRows, $components);
                    $aScores = [];
                    foreach ($extracted['scores'] as $compId => $val) {
                        $aScores[(string) $compId] = (string) $val;
                        $hasAnyScoreInDb = true;
                    }
                    $aNote = $extracted['note'];

                    $aFilled = 0;
                    foreach ($components as $comp) {
                        if (isset($aScores[(string) $comp['id']]) && $aScores[(string) $comp['id']] !== '') {
                            $aFilled++;
                        }
                    }

                    $aTotal = $this->dosenModel->calculateWeightedScore($components, $aScores);
                    $assessorsSum += $aTotal;
                    $memberAssessors[] = [
                        'dosen_id'       => $aDosenId,
                        'nama'           => (string) $assessor['nama'],
                        'peran'          => (string) $assessor['peran'],
                        'role_key'       => (string) $assessor['role_key'],
                        'is_chair'       => !empty($assessor['is_chair']),
                        'total_score'    => round($aTotal, 2),
                        'all_filled'     => count($components) > 0 && $aFilled === count($components),
                        'catatan_revisi' => $aNote,
                    ];

                    if ($aDosenId === $chairDosenId) {
                        $scores = $aScores;
                        $revision = $aNote;
                    }
                }

                if ($revision === '') {
                    $draftNote = $this->fetchLatestDraftNote($mTaId, $jadwalId);
                    if ($draftNote !== null) {
                        $revision = $draftNote;
                        $hasAnyScoreInDb = true;
                    }
                }
            }

            $filledCount = 0;
            foreach ($components as $component) {
                $compId = (string) $component['id'];
                if (isset($scores[$compId]) && $scores[$compId] !== '') {
                    $filledCount++;
                }
            }
            $ownBreakdown = $this->dosenModel->calculateNaNbTotal($components, $scores);
            $totalScore = $snapshot !== null && isset($snapshot['total_score'])
                ? (float) $snapshot['total_score']
                : $ownBreakdown['total'];
            $assessorsSum = round($assessorsSum, 2);
            $panelAgg = $this->dosenModel->calculatePanelAggregation($memberAssessors);
            $nsScore = $snapshot !== null && isset($snapshot['ns'])
                ? (float) $snapshot['ns']
                : (!empty($memberAssessors) ? $panelAgg['ns'] : $totalScore);
            $nrpScore = $snapshot !== null && isset($snapshot['nrp']) ? (float) $snapshot['nrp'] : $panelAgg['nrp'];
            $nrbScore = $snapshot !== null && isset($snapshot['nrb']) ? (float) $snapshot['nrb'] : $panelAgg['nrb'];
            $mutuInfo = DosenPenilaianSkripsiModel::calculateMutu($nsScore);
            $assessorsAverage = $nsScore;

            $allFilled = count($components) > 0 && $filledCount === count($components);
            $effectiveCompareScore = $nsScore;
            if ($statusHasil === null && $isClosed && $allFilled) {
                $statusHasil = $effectiveCompareScore >= $minimumScore ? 'Diterima' : 'Tidak Diterima';
            }

            if ($keputusanFinal === '' && $isClosed && $statusHasil !== null) {
                if ((string) ($memberRow['status_ta'] ?? '') === 'lulus') {
                    $keputusanFinal = 'Lulus';
                } elseif ($statusHasil === 'Diterima') {
                    $keputusanFinal = 'Lulus dengan Revisi';
                } elseif ($statusHasil === 'Tidak Diterima') {
                    $keputusanFinal = 'Tidak Lulus';
                }
            }

            if ($isClosed && empty($snapshot['updated_at'])) {
                $confirmSql = "
                    SELECT student_confirmation_action
                    FROM jadwal
                    WHERE tugas_akhir_id = ?
                      AND type = 'skripsi'
                      AND student_confirmed_at IS NOT NULL
                      AND deleted_at IS NULL
                ";
                $confirmParams = [$mTaId];
                if ($sessionLogs['closed_at'] !== null) {
                    $confirmSql .= ' AND student_confirmed_at >= ?';
                    $confirmParams[] = $sessionLogs['closed_at'];
                }
                $confirmSql .= ' ORDER BY student_confirmed_at DESC LIMIT 1';
                $confirmStmt = $this->db->prepare($confirmSql);
                $confirmStmt->execute($confirmParams);
                $confirmAction = strtolower(trim((string) ($confirmStmt->fetchColumn() ?: '')));
                if ($confirmAction === 'tolak') {
                    $statusHasil = 'Tidak Diterima';
                    $keputusanFinal = 'Tidak Lulus';
                }
            }

            $members[] = [
                'mahasiswa_id'          => (string) $memberRow['mahasiswa_id'],
                'tugas_akhir_id'        => $mTaId,
                'name'                  => (string) $memberRow['nama_lengkap'],
                'nim'                   => (string) $memberRow['nim'],
                'prodi'                 => (string) ($memberRow['nama_prodi'] ?? '-'),
                'status_ta'             => (string) ($memberRow['status_ta'] ?? ''),
                'scores'                => $scores,
                'revision'              => $revision,
                'revisions'             => $revisions,
                'assessors'             => $memberAssessors,
                'total_sum_4_assessors' => $assessorsSum,
                'assessors_average'     => $assessorsAverage,
                'na'                    => $ownBreakdown['na'],
                'nb'                    => $ownBreakdown['nb'],
                'nrp'                   => $nrpScore,
                'nrb'                   => $nrbScore,
                'ns'                    => $nsScore,
                'angka_mutu'            => $snapshot !== null && isset($snapshot['angka_mutu']) ? (float) $snapshot['angka_mutu'] : $mutuInfo['angka'],
                'huruf_mutu'            => $snapshot !== null && isset($snapshot['huruf_mutu']) ? (string) $snapshot['huruf_mutu'] : $mutuInfo['huruf'],
                'total_score'           => $totalScore,
                'filled_count'          => $filledCount,
                'component_count'       => count($components),
                'all_filled'            => $allFilled,
                'meets_minimum'         => $effectiveCompareScore >= $minimumScore,
                'status_hasil'          => $statusHasil,
                'keputusan_final'       => $keputusanFinal,
                'min_bimbingan_baru'    => $minBimbinganBaru,
            ];
        }

        if ($isClosed) {
            $assessmentKey = 'selesai';
            $assessmentLabel = 'Selesai Dinilai';
        } elseif ($isStarted || $hasAnyScoreInDb) {
            $assessmentKey = 'draft';
            $assessmentLabel = 'Sedang Dinilai / Draft';
        } else {
            $assessmentKey = 'belum';
            $assessmentLabel = 'Belum Dinilai';
        }

        $canDelete = $hasAnyScoreInDb && $this->canDeleteAssessment($memberRows);

        return [
            'id'                  => $jadwalId,
            'tugas_akhir_id'      => (string) $schedule['tugas_akhir_id'],
            'tahun_akademik_id'   => (string) $schedule['tahun_akademik_id'],
            'tanggal'             => (string) $schedule['tanggal'],
            'waktu_mulai'         => (string) $schedule['waktu_mulai'],
            'waktu_selesai'       => (string) $schedule['waktu_selesai'],
            'lokasi'              => $this->formatLocationLabel($schedule),
            'jenis_pelaksanaan'   => strtolower((string) ($schedule['jenis_pelaksanaan'] ?? '')),
            'link'                => (string) ($schedule['lokasi_link'] ?? ''),
            'judul'               => (string) ($schedule['judul'] ?? '-'),
            'pembimbing'          => $this->dosenModel->formatDosenName(
                $schedule['pembimbing_nama'] ?? null,
                $schedule['pembimbing_gelar_depan'] ?? null,
                $schedule['pembimbing_gelar_belakang'] ?? null
            ),
            'tahun_akademik'      => $this->formatAcademicYear(
                isset($schedule['tahun_akademik_tahun']) ? (int) $schedule['tahun_akademik_tahun'] : null,
                $schedule['tahun_akademik_semester'] ?? null
            ),
            'rubrik_id'           => $rubrik['id'] ?? null,
            'rubrik_nama'         => $rubrik['nama'] ?? null,
            'max_score'           => $maxScore,
            'minimum_score'       => $minimumScore,
            'is_closed'           => $isClosed,
            'is_started'          => $isStarted,
            'status_penilaian'    => $isClosed ? 'final' : 'draft',
            'assessment_key'      => $assessmentKey,
            'assessment_label'    => $assessmentLabel,
            'has_assessment_data' => $hasAnyScoreInDb,
            'can_delete'          => $canDelete,
            'components'          => $components,
            'members'             => $members,
            'examiners'           => $panelAssessors,
        ];
    }

    /**
     * Simpan penilaian skripsi oleh admin (mode draft atau final).
     */
    public function saveAssessment(
        string $jadwalId,
        string $adminUserId,
        array $scoresInput,
        array $revisionsInput,
        string $mode = 'final',
        bool $isCreate = false,
        array $decisionsInput = [],
        array $assessorRevisionsInput = []
    ): void {
        if (!Uuid::isValid($jadwalId) || !Uuid::isValid($adminUserId)) {
            throw new RuntimeException('Data penilaian tidak valid.');
        }

        $mode = strtolower(trim($mode)) === 'draft' ? 'draft' : 'final';

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $schedule = $this->lockSchedule($jadwalId);
            if ($schedule === null) {
                throw new RuntimeException('Jadwal sidang skripsi tidak ditemukan.', 404);
            }

            $examiners = $this->fetchExaminers((string) $schedule['tugas_akhir_id']);
            $chairDosenId = null;
            foreach ($examiners as $ex) {
                if ($this->dosenModel->isChairRole((string) ($ex['peran'] ?? ''))) {
                    $chairDosenId = (string) $ex['dosen_id'];
                    break;
                }
            }

            if ($chairDosenId === null) {
                throw new RuntimeException('Ketua Penguji belum ditetapkan pada jadwal ini. Tetapkan penguji melalui menu Penjadwalan Skripsi terlebih dahulu.');
            }

            $logs = $this->getSessionLogs($jadwalId);
            $wasClosed = $logs['closed_at'] !== null;
            $wasStarted = $logs['started_at'] !== null || $wasClosed;

            if ($isCreate && $wasClosed) {
                throw new RuntimeException('Jadwal ini sudah memiliki penilaian final. Gunakan menu Edit Penilaian untuk memperbarui nilai.');
            }

            $rubrik = $this->fetchSkripsiRubrik((string) $schedule['tahun_akademik_id']);
            $components = $rubrik !== null ? $this->fetchRubrikComponents((string) $rubrik['id']) : [];
            if (empty($components)) {
                throw new RuntimeException('Rubrik penilaian sidang skripsi belum memiliki komponen penilaian.');
            }

            $maxScore = $this->dosenModel->getNormalizedMaxScore($components);

            $minSkripsiRaw = $schedule['min_skripsi'] ?? null;
            $minimumScore = ($minSkripsiRaw !== null && $minSkripsiRaw !== '')
                ? (float) $minSkripsiRaw
                : round($maxScore * 0.8, 2);

            $memberRows = $this->dosenModel->fetchSessionMembers($schedule, $jadwalId, $wasClosed);
            if (empty($memberRows)) {
                throw new RuntimeException('Tidak ada mahasiswa terdaftar pada jadwal ini.');
            }
            if ($this->hasLockedPostSkripsiStudent($memberRows)) {
                throw new RuntimeException('Penilaian tidak dapat diubah karena salah satu mahasiswa sudah berstatus lulus atau tidak lulus.');
            }

            $timezone = new DateTimeZone(self::TIMEZONE);
            $nowIso = (new DateTimeImmutable('now', $timezone))->format('Y-m-d H:i:sP');

            $linkedJadwalIds = $this->dosenModel->getLinkedJadwalIds($jadwalId, array_column($memberRows, 'tugas_akhir_id'), $schedule);
            $startPlaceholders = implode(',', array_fill(0, count($linkedJadwalIds), '?'));
            $startJadwal = $this->db->prepare("
                UPDATE jadwal
                SET session_started = COALESCE(session_started, CURRENT_TIMESTAMP),
                    updated_at = CURRENT_TIMESTAMP
                WHERE id IN ($startPlaceholders)
            ");
            $startJadwal->execute($linkedJadwalIds);

            if (!$wasStarted) {
                foreach ($memberRows as $memberRow) {
                    $mTaId = (string) $memberRow['tugas_akhir_id'];
                    $chairPengujiId = $this->syncExaminersForMember($mTaId, $examiners, $chairDosenId);
                    $this->softDeleteStaleScoresForTask($mTaId);

                    $taCtxStart = LogTugasAkhirModel::getTugasAkhirContext($this->db, $mTaId);
                    $recipientsStart = [];
                    if ($taCtxStart && !empty($taCtxStart['mahasiswa_user_id'])) {
                        $recipientsStart[] = ['user_id' => $taCtxStart['mahasiswa_user_id'], 'role' => 'mahasiswa', 'url' => '/mahasiswa/skripsi/jadwal'];
                    }
                    if ($taCtxStart && !empty($taCtxStart['pembimbing_user_id'])) {
                        $recipientsStart[] = ['user_id' => $taCtxStart['pembimbing_user_id'], 'role' => 'dosen', 'url' => '/dosen/skripsi/penilaian'];
                    }
                    foreach (LogTugasAkhirModel::getExaminerRecipients($this->db, $mTaId, 'skripsi', '/dosen/skripsi/penilaian') as $ex) {
                        $recipientsStart[] = $ex;
                    }
                    LogTugasAkhirModel::notify(
                        $this->db,
                        $mTaId,
                        $adminUserId,
                        'skripsi',
                        'Sesi Sidang Skripsi dimulai oleh admin',
                        (string) $memberRow['status_ta'],
                        (string) $memberRow['status_ta'],
                        $recipientsStart,
                        json_encode([
                            'event'               => 'session_started',
                            'jadwal_id'           => $jadwalId,
                            'started_by_dosen_id' => $chairDosenId,
                            'started_by_admin_id' => $adminUserId,
                            'started_at'          => $nowIso,
                        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                    );
                }
            }

            $context = [
                'schedule'      => $schedule,
                'components'    => $components,
                'members'       => $memberRows,
                'max_score'     => $maxScore,
                'minimum_score' => $minimumScore,
                'was_closed'    => $wasClosed,
                'now_iso'       => $nowIso,
            ];

            if ($mode === 'final') {
                $this->saveFinalAssessmentByAdmin($context, $adminUserId, $chairDosenId, $examiners, $scoresInput, $revisionsInput, $decisionsInput, $assessorRevisionsInput);
            } else {
                $this->saveDraftAssessmentByAdmin($context, $adminUserId, $chairDosenId, $examiners, $scoresInput, $revisionsInput, $assessorRevisionsInput);
                if ($wasClosed) {
                    $this->reopenClosedSessionToDraft($jadwalId, $memberRows, $adminUserId);
                }
            }

            if (!$hasOuterTx) {
                $this->db->commit();
            }
        } catch (Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function saveDraftAssessmentByAdmin(
        array $context,
        string $adminUserId,
        string $chairDosenId,
        array $examiners,
        array $scoresInput,
        array $revisionsInput,
        array $assessorRevisionsInput = []
    ): void {
        $schedule = $context['schedule'];
        $jadwalId = (string) $schedule['jadwal_id'];
        $components = $context['components'];
        $memberRows = $context['members'];

        $savedSummary = [];
        foreach ($memberRows as $member) {
            $memberTaId = (string) $member['tugas_akhir_id'];
            $memberName = (string) $member['nama_lengkap'];
            $chairPengujiId = $this->syncExaminersForMember($memberTaId, $examiners, $chairDosenId);

            $memberScores = is_array($scoresInput[$memberTaId] ?? null) ? $scoresInput[$memberTaId] : [];
            $memberAssessorNotes = is_array($assessorRevisionsInput[$memberTaId] ?? null) ? $assessorRevisionsInput[$memberTaId] : [];
            $revisionNote = trim((string) ($revisionsInput[$memberTaId] ?? ''));
            if ($revisionNote === '' && isset($memberAssessorNotes[$chairDosenId])) {
                $revisionNote = trim((string) $memberAssessorNotes[$chairDosenId]);
            }

            $filledCount = 0;
            $scoredByCompId = [];
            foreach ($components as $component) {
                $compId = (string) $component['id'];
                $maxNilai = (float) $component['max_nilai'];
                $raw = isset($memberScores[$compId]) ? trim((string) $memberScores[$compId]) : '';

                if ($raw === '') {
                    continue;
                }

                $minNilai = (float) ($component['min_nilai'] ?? 0);
                $scoreVal = $this->parseScore($raw, $maxNilai, $memberName, (string) $component['nama'], $minNilai);
                $scoredByCompId[$compId] = $scoreVal;
                $filledCount++;
            }

            $this->saveSingleScoreRow(
                $chairPengujiId,
                $components,
                $scoredByCompId,
                $revisionNote
            );

            if ($filledCount === 0 && $revisionNote !== '') {
                $this->insertDraftNoteLog($memberTaId, $adminUserId, (string) $member['status_ta'], $jadwalId, $revisionNote);
            }

            $savedSummary[$memberTaId] = [
                'filled_components' => $filledCount,
                'has_revision'      => $revisionNote !== '',
            ];
        }

    }

    private function hasLockedPostSkripsiStudent(array $memberRows): bool
    {
        foreach ($memberRows as $member) {
            $status = (string) ($member['status_ta'] ?? '');
            if (in_array($status, self::LOCKED_POST_SKRIPSI_STATUSES, true)) {
                return true;
            }
        }
        return false;
    }

    private function reopenClosedSessionToDraft(string $jadwalId, array $memberRows, string $adminUserId): void
    {
        $linkedJadwalIds = $this->dosenModel->getLinkedJadwalIds($jadwalId, array_column($memberRows, 'tugas_akhir_id'));
        $lockTaStmt = $this->db->prepare('SELECT id, status FROM tugas_akhir WHERE id = ? AND deleted_at IS NULL FOR UPDATE');
        $resetTaStmt = $this->db->prepare("
            UPDATE tugas_akhir
            SET status = 'sidang_skripsi', updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
              AND deleted_at IS NULL
              AND status IN ('revisi_skripsi', 'bimbingan_skripsi', 'sidang_skripsi')
        ");

        foreach ($memberRows as $member) {
            $memberTaId = (string) $member['tugas_akhir_id'];
            $lockTaStmt->execute([$memberTaId]);
            $lockedTa = $lockTaStmt->fetch(PDO::FETCH_ASSOC);
            if ($lockedTa) {
                if (in_array((string) $lockedTa['status'], self::LOCKED_POST_SKRIPSI_STATUSES, true)) {
                    throw new RuntimeException('Penilaian tidak dapat dibuka kembali karena salah satu mahasiswa sudah berstatus lulus atau tidak lulus.');
                }
                $resetTaStmt->execute([$memberTaId]);
            }
        }

        $this->deleteMatchingSessionLogs($linkedJadwalIds, $memberRows, [
            self::EVENT_SESSION_STARTED,
            self::EVENT_RESULT_ACCEPTED,
            self::EVENT_RESULT_REJECTED,
        ]);

        $reopenPlaceholders = implode(',', array_fill(0, count($linkedJadwalIds), '?'));
        $reopenJadwal = $this->db->prepare("
            UPDATE jadwal
            SET status = TRUE,
                session_closed = NULL,
                final_decision = NULL,
                total_score = NULL,
                result_snapshot = NULL,
                needs_reschedule = FALSE,
                draft_sent_at = NULL,
                draft_decision = NULL,
                student_confirmation_action = NULL,
                student_confirmed_at = NULL,
                updated_at = CURRENT_TIMESTAMP
            WHERE id IN ($reopenPlaceholders)
        ");
        $reopenJadwal->execute($linkedJadwalIds);

    }

    private function saveFinalAssessmentByAdmin(
        array $context,
        string $adminUserId,
        string $chairDosenId,
        array $examiners,
        array $scoresInput,
        array $revisionsInput,
        array $decisionsInput = [],
        array $assessorRevisionsInput = []
    ): void {
        $schedule = $context['schedule'];
        $jadwalId = (string) $schedule['jadwal_id'];
        $components = $context['components'];
        $memberRows = $context['members'];
        $minimumScore = (float) $context['minimum_score'];
        $maxScore = (float) $context['max_score'];
        $wasClosed = (bool) $context['was_closed'];
        $nowIso = (string) $context['now_iso'];
        $linkedJadwalIds = $this->dosenModel->getLinkedJadwalIds($jadwalId, array_column($memberRows, 'tugas_akhir_id'), $schedule);

        $existingSnapshots = $wasClosed
            ? $this->getClosedSnapshotsByTask($jadwalId, array_column($memberRows, 'tugas_akhir_id'))
            : [];

        $validated = [];
        foreach ($memberRows as $member) {
            $memberTaId = (string) $member['tugas_akhir_id'];
            $memberName = (string) $member['nama_lengkap'];
            $memberScores = is_array($scoresInput[$memberTaId] ?? null) ? $scoresInput[$memberTaId] : [];
            $memberAssessorNotes = is_array($assessorRevisionsInput[$memberTaId] ?? null) ? $assessorRevisionsInput[$memberTaId] : [];
            $revisionNote = trim((string) ($revisionsInput[$memberTaId] ?? ''));
            if ($revisionNote === '' && isset($memberAssessorNotes[$chairDosenId])) {
                $revisionNote = trim((string) $memberAssessorNotes[$chairDosenId]);
            }
            $decision = trim((string) ($decisionsInput[$memberTaId] ?? ''));

            $allowedDecisions = ['', 'Lulus', 'Lulus dengan Revisi', 'Tidak Lulus'];
            if (!in_array($decision, $allowedDecisions, true)) {
                throw new RuntimeException("Keputusan sidang untuk mahasiswa {$memberName} tidak valid.");
            }

            $parsedScores = [];
            $rawScoreMap = [];

            foreach ($components as $component) {
                $compId = (string) $component['id'];
                $maxNilai = (float) $component['max_nilai'];
                $raw = isset($memberScores[$compId]) ? trim((string) $memberScores[$compId]) : '';

                if ($raw === '') {
                    throw new RuntimeException("Nilai \"{$component['nama']}\" untuk {$memberName} wajib diisi.");
                }

                $minNilai = (float) ($component['min_nilai'] ?? 0);
                $scoreVal = $this->parseScore($raw, $maxNilai, $memberName, (string) $component['nama'], $minNilai);
                $parsedScores[$compId] = [
                    'nama'          => (string) $component['nama'],
                    'parameter_uji' => $component['parameter_uji'] ?? null,
                    'skor'          => $scoreVal,
                    'max_nilai'     => (float) $component['max_nilai'],
                ];
                $rawScoreMap[$compId] = $scoreVal;
            }

            $totalScore = $this->dosenModel->calculateWeightedScore($components, $rawScoreMap);

            $validated[$memberTaId] = [
                'member'        => $member,
                'scores'        => $parsedScores,
                'total_score'   => $totalScore,
                'revision_note' => $revisionNote,
                'decision'      => $decision,
            ];
        }

        $lockTaStmt = $this->db->prepare('SELECT id, status, tahun_akademik_id FROM tugas_akhir WHERE id = ? AND deleted_at IS NULL FOR UPDATE');
        $updateTaStmt = $this->db->prepare("
            UPDATE tugas_akhir
            SET status = ?,
                skripsi_approval_status = CASE WHEN ? = 'bimbingan_skripsi' THEN 'belum_diajukan'::enum_type_tugas_akhir_approval_status ELSE 'disetujui'::enum_type_tugas_akhir_approval_status END,
                skripsi_approval_note = CASE WHEN ? = 'bimbingan_skripsi' THEN NULL ELSE skripsi_approval_note END,
                skripsi_registered_at = CASE WHEN ? = 'bimbingan_skripsi' THEN NULL ELSE COALESCE(skripsi_registered_at, CURRENT_TIMESTAMP) END,
                skripsi_rejection_count = CASE WHEN ? = 'bimbingan_skripsi' AND status = 'sidang_skripsi' THEN skripsi_rejection_count + 1 ELSE skripsi_rejection_count END,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ");

        $allowedStatuses = $wasClosed
            ? ['sidang_skripsi', 'revisi_skripsi', 'bimbingan_skripsi']
            : ['sidang_skripsi'];

        foreach ($validated as $memberTaId => $item) {
            $lockTaStmt->execute([$memberTaId]);
            $lockedTa = $lockTaStmt->fetch(PDO::FETCH_ASSOC);
            if (!$lockedTa) {
                continue;
            }

            $oldStatus = (string) $lockedTa['status'];
            if (in_array($oldStatus, self::LOCKED_POST_SKRIPSI_STATUSES, true)) {
                throw new RuntimeException('Penilaian tidak dapat difinalisasi karena salah satu mahasiswa sudah berstatus lulus atau tidak lulus.');
            }
            if (!in_array($oldStatus, $allowedStatuses, true)) {
                throw new RuntimeException("Status tugas akhir mahasiswa ({$oldStatus}) tidak valid untuk penilaian sidang skripsi.");
            }

            $chairPengujiId = $this->syncExaminersForMember($memberTaId, $examiners, $chairDosenId);

            $scoredByCompId = [];
            foreach ($item['scores'] as $compId => $compScore) {
                $scoredByCompId[(string) $compId] = (float) $compScore['skor'];
            }
            $this->saveSingleScoreRow(
                $chairPengujiId,
                $components,
                $scoredByCompId,
                $item['revision_note']
            );

            $total = (float) $item['total_score'];
            $decision = (string) ($item['decision'] ?? '');
            if ($decision === 'Lulus') {
                $accepted = true;
                $statusLabel = 'Diterima';
                $newStatus = 'lulus';
                $keputusanFinal = 'Lulus';
            } elseif ($decision === 'Lulus dengan Revisi') {
                $accepted = true;
                $statusLabel = 'Diterima';
                $newStatus = 'revisi_skripsi';
                $keputusanFinal = 'Lulus dengan Revisi';
            } elseif ($decision === 'Tidak Lulus') {
                $accepted = false;
                $statusLabel = 'Tidak Diterima';
                $newStatus = 'bimbingan_skripsi';
                $keputusanFinal = 'Tidak Lulus';
            } else {
                $accepted = $total >= $minimumScore;
                $statusLabel = $accepted ? 'Diterima' : 'Tidak Diterima';
                // Lulus -> revisi_skripsi. Tidak Lulus -> bimbingan_skripsi
                $newStatus = $accepted ? 'revisi_skripsi' : 'bimbingan_skripsi';
                $keputusanFinal = $accepted ? 'Lulus dengan Revisi' : 'Tidak Lulus';
            }

            $prevSnap = $existingSnapshots[$memberTaId] ?? null;
            $preservePanelBreakdown = false;
            if ($prevSnap !== null && !empty($prevSnap['assessors']) && is_array($prevSnap['scores'] ?? null)) {
                $preservePanelBreakdown = true;
                foreach ($item['scores'] as $compId => $compScore) {
                    $prevSkor = isset($prevSnap['scores'][$compId]['skor']) ? (float) $prevSnap['scores'][$compId]['skor'] : null;
                    if ($prevSkor === null || abs($prevSkor - (float) $compScore['skor']) > 0.01) {
                        $preservePanelBreakdown = false;
                        break;
                    }
                }
            }

            if ($preservePanelBreakdown) {
                $total = (float) ($prevSnap['ns'] ?? ($prevSnap['total_score'] ?? $total));
                if ($decision === '') {
                    $accepted = $total >= $minimumScore;
                    $statusLabel = $accepted ? 'Diterima' : 'Tidak Diterima';
                    $newStatus = $accepted ? 'revisi_skripsi' : 'bimbingan_skripsi';
                    $keputusanFinal = $accepted ? 'Lulus dengan Revisi' : 'Tidak Lulus';
                }
            }

            $bimbinganSebelum = ($prevSnap !== null && isset($prevSnap['bimbingan_sebelum']))
                ? (int) $prevSnap['bimbingan_sebelum']
                : $this->countBimbinganSkripsi($memberTaId);
            $minBimbinganBaru = $accepted ? null : ($bimbinganSebelum + 1);

            $updateTaStmt->execute([$newStatus, $newStatus, $newStatus, $newStatus, $newStatus, $memberTaId]);

            $mutuInfo = DosenPenilaianSkripsiModel::calculateMutu($total);
            $snapshotData = [
                'event'               => 'session_closed',
                'jadwal_id'           => $jadwalId,
                'jadwal_ids'          => $linkedJadwalIds,
                'status'              => $statusLabel,
                'keputusan_final'     => $keputusanFinal,
                'total_score'         => $total,
                'nrp'                 => $preservePanelBreakdown ? ($prevSnap['nrp'] ?? null) : null,
                'nrb'                 => $preservePanelBreakdown ? ($prevSnap['nrb'] ?? null) : null,
                'ns'                  => $total,
                'angka_mutu'          => $mutuInfo['angka'],
                'huruf_mutu'          => $mutuInfo['huruf'],
                'minimum_score'       => $minimumScore,
                'max_score'           => $maxScore,
                'bimbingan_sebelum'   => $bimbinganSebelum,
                'min_bimbingan_baru'  => $minBimbinganBaru,
                'catatan_revisi'      => $item['revision_note'],
                'scores'              => $item['scores'],
                'closed_by_dosen_id'  => $chairDosenId,
                'closed_by_user_id'   => $adminUserId,
                'closed_at'           => $prevSnap['closed_at'] ?? $nowIso,
                'updated_at'          => $nowIso,
            ];
            if ($preservePanelBreakdown) {
                $snapshotData['total_sum_4_assessors'] = $prevSnap['total_sum_4_assessors'] ?? null;
                $snapshotData['assessor_count'] = $prevSnap['assessor_count'] ?? 4;
                $memberAssessorNotes = is_array($assessorRevisionsInput[$memberTaId] ?? null) ? $assessorRevisionsInput[$memberTaId] : [];
                $updatedAssessors = $prevSnap['assessors'];
                if (!empty($memberAssessorNotes)) {
                    foreach ($updatedAssessors as &$ua) {
                        $uaDosenId = (string) ($ua['dosen_id'] ?? '');
                        if ($uaDosenId !== '' && array_key_exists($uaDosenId, $memberAssessorNotes)) {
                            $ua['catatan_revisi'] = trim((string) $memberAssessorNotes[$uaDosenId]);
                        }
                    }
                    unset($ua);
                }
                $snapshotData['assessors'] = $updatedAssessors;
                if (is_array($prevSnap['revisions'] ?? null)) {
                    $snapshotData['revisions'] = $prevSnap['revisions'];
                }
            }
            $snapshot = json_encode($snapshotData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            $closePlaceholders = implode(',', array_fill(0, count($linkedJadwalIds), '?'));
            $finalDecisionEnum = match ($keputusanFinal) {
                'Lulus'               => 'lulus',
                'Lulus dengan Revisi' => 'lulus_revisi',
                default               => 'tidak_lulus',
            };
            $updMemberJadwal = $this->db->prepare("
                UPDATE jadwal
                SET status = FALSE,
                    session_started = COALESCE(session_started, CURRENT_TIMESTAMP),
                    session_closed = COALESCE(session_closed, CURRENT_TIMESTAMP),
                    final_decision = ?,
                    total_score = ?,
                    result_snapshot = CAST(? AS JSONB),
                    needs_reschedule = ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE tugas_akhir_id = ?
                  AND id IN ($closePlaceholders)
            ");
            $updMemberJadwal->execute(array_merge([
                $finalDecisionEnum,
                $total,
                $snapshot,
                $accepted ? 'false' : 'true',
                $memberTaId,
            ], $linkedJadwalIds));

            $aktivitas = $accepted ? self::EVENT_RESULT_ACCEPTED : self::EVENT_RESULT_REJECTED;
            $existingLogId = $wasClosed ? $this->findClosedResultLogId($memberTaId, $jadwalId) : null;

            if ($existingLogId !== null) {
                $updLog = $this->db->prepare('
                    UPDATE log_tugas_akhir
                    SET aktivitas = ?,
                        status_baru = ?,
                        keterangan = ?
                    WHERE id = ?
                ');
                $updLog->execute([$aktivitas, $newStatus, $snapshot, $existingLogId]);
            } else {
                $taCtx = LogTugasAkhirModel::getTugasAkhirContext($this->db, $memberTaId);
                $msg = 'Admin memfinalisasi hasil Sidang Skripsi (' . $keputusanFinal . ')';
                $recipients = [];
                if ($taCtx && !empty($taCtx['mahasiswa_user_id'])) {
                    $recipients[] = ['user_id' => $taCtx['mahasiswa_user_id'], 'role' => 'mahasiswa', 'url' => '/mahasiswa/skripsi/hasil'];
                }
                if ($taCtx && !empty($taCtx['pembimbing_user_id'])) {
                    $recipients[] = ['user_id' => $taCtx['pembimbing_user_id'], 'role' => 'dosen', 'url' => '/dosen/skripsi/penilaian'];
                }
                LogTugasAkhirModel::notify(
                    $this->db,
                    $memberTaId,
                    $adminUserId,
                    'skripsi',
                    $msg,
                    $oldStatus,
                    $newStatus,
                    $recipients,
                    $snapshot
                );
            }

        }

        // Kunci jadwal dan jadwal saudara satu kelompok agar berstatus selesai
        $closePlaceholders = implode(',', array_fill(0, count($linkedJadwalIds), '?'));
        $updateJadwal = $this->db->prepare("UPDATE jadwal SET status = FALSE, session_started = COALESCE(session_started, CURRENT_TIMESTAMP), session_closed = COALESCE(session_closed, CURRENT_TIMESTAMP), updated_at = CURRENT_TIMESTAMP WHERE id IN ($closePlaceholders)");
        $updateJadwal->execute($linkedJadwalIds);
    }

    /**
     * Hapus data penilaian skripsi oleh admin.
     */
    public function deleteAssessment(string $jadwalId, string $adminUserId): void
    {
        if (!Uuid::isValid($jadwalId) || !Uuid::isValid($adminUserId)) {
            throw new RuntimeException('Jadwal tidak valid.');
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }
        try {
            $schedule = $this->lockSchedule($jadwalId);
            if ($schedule === null) {
                throw new RuntimeException('Jadwal sidang skripsi tidak ditemukan.', 404);
            }

            $logs = $this->getSessionLogs($jadwalId);
            $isClosed = $logs['closed_at'] !== null;
            $hasAny = $isClosed || $logs['started_at'] !== null || $this->hasAnyScoresForSchedule($schedule, $logs['started_at']);

            if (!$hasAny) {
                throw new RuntimeException('Jadwal ini belum memiliki data penilaian untuk dihapus.');
            }

            $memberRows = $this->dosenModel->fetchSessionMembers($schedule, $jadwalId, $isClosed);
            if (!$this->canDeleteAssessment($memberRows)) {
                throw new RuntimeException('Penilaian ini tidak dapat dihapus karena mahasiswa telah melanjutkan ke tahapan berikutnya.');
            }

            $lockTaStmt = $this->db->prepare('SELECT id, status FROM tugas_akhir WHERE id = ? AND deleted_at IS NULL FOR UPDATE');
            $delScores = $this->db->prepare("
                UPDATE nilai_skripsi
                SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                WHERE penguji_id IN (
                    SELECT id FROM penguji WHERE tugas_akhir_id = ? AND kategori = 'skripsi' AND deleted_at IS NULL
                ) AND deleted_at IS NULL
            ");
            $resetTa = $this->db->prepare("
                UPDATE tugas_akhir
                SET status = 'sidang_skripsi', updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
                  AND deleted_at IS NULL
                  AND status IN ('revisi_skripsi', 'bimbingan_skripsi', 'sidang_skripsi')
            ");

            foreach ($memberRows as $member) {
                $memberTaId = (string) $member['tugas_akhir_id'];

                $lockTaStmt->execute([$memberTaId]);
                $lockedTa = $lockTaStmt->fetch(PDO::FETCH_ASSOC);
                if ($lockedTa && in_array((string) $lockedTa['status'], self::LOCKED_POST_SKRIPSI_STATUSES, true)) {
                    throw new RuntimeException('Penilaian ini tidak dapat dihapus karena mahasiswa telah berstatus lulus atau tidak lulus.');
                }

                $delScores->execute([$memberTaId]);

                if ($isClosed) {
                    $resetTa->execute([$memberTaId]);
                }
            }

            $linkedJadwalIds = $this->dosenModel->getLinkedJadwalIds($jadwalId, array_column($memberRows, 'tugas_akhir_id'), $schedule);
            $this->deleteMatchingSessionLogs($linkedJadwalIds, $memberRows, [
                self::EVENT_SESSION_STARTED,
                self::EVENT_RESULT_ACCEPTED,
                self::EVENT_RESULT_REJECTED,
                self::EVENT_DRAFT_NOTE,
            ]);

            // Aktifkan kembali status jadwal (termasuk jadwal saudara satu kelompok)
            $reopenPlaceholders = implode(',', array_fill(0, count($linkedJadwalIds), '?'));
            $reopenJadwal = $this->db->prepare("UPDATE jadwal SET status = TRUE, updated_at = CURRENT_TIMESTAMP WHERE id IN ($reopenPlaceholders)");
            $reopenJadwal->execute($linkedJadwalIds);

            if (!$hasOuterTx) {
                $this->db->commit();
            }
        } catch (Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function canDeleteAssessment(array $members): bool
    {
        foreach ($members as $m) {
            $status = (string) ($m['status_ta'] ?? '');
            if (in_array($status, self::LOCKED_POST_SKRIPSI_STATUSES, true)) {
                return false;
            }
        }
        return true;
    }

    private function hasAnyScoresForSchedule(array $row, ?string $startedAt): bool
    {
        $taId = (string) $row['tugas_akhir_id'];
        $stmt = $this->db->prepare("
            SELECT 1
            FROM nilai_skripsi ns
            JOIN penguji peng ON peng.id = ns.penguji_id AND peng.deleted_at IS NULL AND peng.kategori = 'skripsi'
            WHERE peng.tugas_akhir_id = ? AND ns.deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([$taId]);

        return (bool) $stmt->fetchColumn();
    }

    private function fetchExaminers(string $tugasAkhirId): array
    {
        return $this->dosenModel->fetchExaminers($tugasAkhirId);
    }

    private function lockSchedule(string $jadwalId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT j.id AS jadwal_id,
                   j.tugas_akhir_id,
                   j.status AS jadwal_aktif,
                   j.tahun_akademik_id,
                   j.tanggal,
                   j.waktu_mulai,
                   j.waktu_selesai,
                   ta.judul,
                   ta.status AS status_ta,
                   ta.dosen_pembimbing_id,
                   ta.mahasiswa_id,
                   m.kelompok_id,
                   tak.tahun AS tahun_akademik_tahun,
                   tak.semester AS tahun_akademik_semester,
                   tak.min_skripsi
            FROM jadwal j
            JOIN tugas_akhir ta ON ta.id = j.tugas_akhir_id AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = j.tahun_akademik_id AND tak.deleted_at IS NULL
            WHERE j.id = ? AND j.deleted_at IS NULL AND j.type = 'skripsi'
            FOR UPDATE OF j
        ");
        $stmt->execute([$jadwalId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    private function deleteMatchingSessionLogs(array $linkedJadwalIds, array $memberRows, array $activities): void
    {
        $validTaskIds = array_values(array_unique(array_filter(
            array_column($memberRows, 'tugas_akhir_id'),
            static fn ($id): bool => is_string($id) && Uuid::isValid($id)
        )));
        if (empty($linkedJadwalIds) || empty($validTaskIds) || empty($activities)) {
            return;
        }

        if (in_array(self::EVENT_SESSION_STARTED, $activities, true)) {
            $jPlaceholders = implode(',', array_fill(0, count($linkedJadwalIds), '?'));
            $resetJadwal = $this->db->prepare("
                UPDATE jadwal
                SET status = TRUE,
                    session_started = NULL,
                    session_closed = NULL,
                    draft_sent_at = NULL,
                    draft_decision = NULL,
                    student_confirmation_action = NULL,
                    student_confirmed_at = NULL,
                    final_decision = NULL,
                    total_score = NULL,
                    result_snapshot = NULL,
                    needs_reschedule = FALSE,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id IN ($jPlaceholders)
            ");
            $resetJadwal->execute($linkedJadwalIds);
        }

        $actPlaceholders = implode(',', array_fill(0, count($activities), '?'));
        $taPlaceholders = implode(',', array_fill(0, count($validTaskIds), '?'));
        $stmt = $this->db->prepare("
            SELECT id, keterangan
            FROM log_tugas_akhir
            WHERE tipe = 'skripsi'
              AND aktivitas IN ($actPlaceholders)
              AND tugas_akhir_id IN ($taPlaceholders)
        ");
        $stmt->execute(array_merge(array_values($activities), $validTaskIds));
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $idsToDelete = [];
        foreach ($rows as $row) {
            $payload = json_decode((string) ($row['keterangan'] ?? ''), true);
            if (is_array($payload) && $this->dosenModel->payloadMatchesJadwalIds($payload, $linkedJadwalIds)) {
                $idsToDelete[] = (string) $row['id'];
            }
        }

        if (!empty($idsToDelete)) {
            $delPlaceholders = implode(',', array_fill(0, count($idsToDelete), '?'));
            $delStmt = $this->db->prepare("DELETE FROM log_tugas_akhir WHERE id IN ($delPlaceholders)");
            $delStmt->execute($idsToDelete);
        }
    }

    private function findClosedResultLogId(string $tugasAkhirId, string $jadwalId): ?string
    {
        $linkedIds = $this->dosenModel->getLinkedJadwalIds($jadwalId);
        $stmt = $this->db->prepare("
            SELECT id, keterangan
            FROM log_tugas_akhir
            WHERE tugas_akhir_id = ?
              AND tipe = 'skripsi'
              AND aktivitas IN (?, ?)
            ORDER BY created_at DESC
        ");
        $stmt->execute([
            $tugasAkhirId,
            self::EVENT_RESULT_ACCEPTED,
            self::EVENT_RESULT_REJECTED,
        ]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($rows as $row) {
            $payload = json_decode((string) ($row['keterangan'] ?? ''), true);
            if (is_array($payload) && $this->dosenModel->payloadMatchesJadwalIds($payload, $linkedIds)) {
                return (string) $row['id'];
            }
        }

        return null;
    }

    private function softDeleteStaleScores(string $pengujiId): void
    {
        $stmt = $this->db->prepare("
            UPDATE nilai_skripsi
            SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
            WHERE penguji_id = ? AND deleted_at IS NULL
        ");
        $stmt->execute([$pengujiId]);
    }

    private function softDeleteStaleScoresForTask(string $tugasAkhirId): void
    {
        $stmt = $this->db->prepare("
            UPDATE nilai_skripsi
            SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
            WHERE penguji_id IN (
                SELECT id FROM penguji WHERE tugas_akhir_id = ? AND kategori = 'skripsi' AND deleted_at IS NULL
            )
              AND deleted_at IS NULL
        ");
        $stmt->execute([$tugasAkhirId]);
    }

    private function fetchSkripsiRubrik(string $tahunAkademikId): ?array
    {
        if (Uuid::isValid($tahunAkademikId)) {
            $stmt = $this->db->prepare("
                SELECT id, nama, tahun_akademik_id
                FROM rubrik
                WHERE tahun_akademik_id = ?
                  AND deleted_at IS NULL
                  AND LOWER(tipe::text) = 'skripsi'
                ORDER BY CASE WHEN EXISTS (
                    SELECT 1 FROM komponen_penilaian kp
                    WHERE kp.rubrik_id = rubrik.id AND kp.deleted_at IS NULL
                ) THEN 0 ELSE 1 END, created_at DESC
                LIMIT 1
            ");
            $stmt->execute([$tahunAkademikId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $comps = $this->fetchRubrikComponents((string) $row['id']);
                if (!empty($comps)) {
                    return $row;
                }
            }
        }

        $fallbackStmt = $this->db->query("
            SELECT id, nama, tahun_akademik_id
            FROM rubrik
            WHERE deleted_at IS NULL
              AND LOWER(tipe::text) = 'skripsi'
            ORDER BY CASE WHEN EXISTS (
                SELECT 1 FROM komponen_penilaian kp
                WHERE kp.rubrik_id = rubrik.id AND kp.deleted_at IS NULL
            ) THEN 0 ELSE 1 END, created_at DESC
            LIMIT 1
        ");
        $row = $fallbackStmt ? $fallbackStmt->fetch(PDO::FETCH_ASSOC) : null;

        return $row ?: null;
    }

    private function fetchRubrikComponents(string $rubrikId): array
    {
        if (!Uuid::isValid($rubrikId)) {
            return [];
        }

        $stmt = $this->db->prepare("
            SELECT id, rubrik_id, nama, parameter_uji, min_nilai, max_nilai, bobot
            FROM komponen_penilaian
            WHERE rubrik_id = ? AND deleted_at IS NULL
            ORDER BY parameter_uji ASC NULLS LAST, created_at ASC, nama ASC
        ");
        $stmt->execute([$rubrikId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    private function countBimbinganSkripsi(string $tugasAkhirId): int
    {
        if (!Uuid::isValid($tugasAkhirId)) {
            return 0;
        }

        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM bimbingan
            WHERE tugas_akhir_id = ?
              AND deleted_at IS NULL
              AND tipe = 'skripsi'
              AND status = 'diterima'
        ");
        $stmt->execute([$tugasAkhirId]);

        return (int) $stmt->fetchColumn();
    }

    private function getSessionLogs(string $jadwalId): array
    {
        $linkedIds = $this->dosenModel->getLinkedJadwalIds($jadwalId);
        $placeholders = implode(',', array_fill(0, count($linkedIds), '?'));
        $stmt = $this->db->prepare("
            SELECT MIN(session_started) AS started_at,
                   MAX(session_closed) AS closed_at
            FROM jadwal
            WHERE id IN ({$placeholders})
              AND deleted_at IS NULL
        ");
        $stmt->execute($linkedIds);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'started_at' => !empty($row['started_at']) ? (string) $row['started_at'] : null,
            'closed_at'  => !empty($row['closed_at']) ? (string) $row['closed_at'] : null,
        ];
    }

    private function getClosedSnapshotsByTask(string $jadwalId, array $taskIds): array
    {
        $validTaskIds = array_values(array_filter($taskIds, static fn ($id) => is_string($id) && Uuid::isValid($id)));
        if (empty($validTaskIds)) {
            return [];
        }

        $linkedIds = $this->dosenModel->getLinkedJadwalIds($jadwalId, $validTaskIds);
        $taPlaceholders = implode(',', array_fill(0, count($validTaskIds), '?'));
        $jPlaceholders = implode(',', array_fill(0, count($linkedIds), '?'));
        $stmt = $this->db->prepare("
            SELECT tugas_akhir_id, result_snapshot, session_closed
            FROM jadwal
            WHERE tugas_akhir_id IN ($taPlaceholders)
              AND id IN ($jPlaceholders)
              AND type = 'skripsi'
              AND session_closed IS NOT NULL
              AND deleted_at IS NULL
            ORDER BY session_closed DESC
        ");
        $stmt->execute(array_merge($validTaskIds, $linkedIds));
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $snapshots = [];
        foreach ($rows as $row) {
            $tId = (string) $row['tugas_akhir_id'];
            if (isset($snapshots[$tId])) {
                continue;
            }
            $payload = json_decode((string) ($row['result_snapshot'] ?? ''), true);
            if (is_array($payload) && !empty($payload)) {
                $payload['closed_at'] = $payload['closed_at'] ?? (string) $row['session_closed'];
                $snapshots[$tId] = $payload;
            }
        }

        return $snapshots;
    }

    private function fetchScoresForMember(string $tugasAkhirId, ?string $chairDosenId): array
    {
        $stStmt = $this->db->prepare("
            SELECT session_started
            FROM jadwal
            WHERE tugas_akhir_id = ? AND type = 'skripsi' AND deleted_at IS NULL
            ORDER BY status DESC, created_at DESC
            LIMIT 1
        ");
        $stStmt->execute([$tugasAkhirId]);
        $latestJadwal = $stStmt->fetch(PDO::FETCH_ASSOC);
        if (!$latestJadwal || empty($latestJadwal['session_started'])) {
            return [];
        }
        $startedAt = (string) $latestJadwal['session_started'];

        $sql = "
            SELECT ns.komponen_penilaian_id,
                   ns.skor,
                   ns.skor_rata,
                   ns.catatan
            FROM nilai_skripsi ns
            JOIN penguji peng ON peng.id = ns.penguji_id AND peng.deleted_at IS NULL AND peng.kategori = 'skripsi'
            WHERE peng.tugas_akhir_id = ?
              AND ns.deleted_at IS NULL
        ";
        $params = [$tugasAkhirId];

        if ($chairDosenId !== null && Uuid::isValid($chairDosenId)) {
            $sql .= ' AND peng.dosen_id = ?';
            $params[] = $chairDosenId;
        }

        if ($startedAt !== null) {
            $sql .= ' AND ns.updated_at >= ?';
            $params[] = $startedAt;
        }

        $sql .= ' ORDER BY ns.updated_at DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    private function fetchLatestDraftNote(string $tugasAkhirId, string $jadwalId): ?string
    {
        $linkedIds = $this->dosenModel->getLinkedJadwalIds($jadwalId, [$tugasAkhirId]);
        $ph = implode(',', array_fill(0, count($linkedIds), '?'));
        $stmt = $this->db->prepare("
            SELECT result_snapshot
            FROM jadwal
            WHERE tugas_akhir_id = ?
              AND id IN ($ph)
              AND deleted_at IS NULL
            ORDER BY COALESCE(updated_at, created_at) DESC
            LIMIT 1
        ");
        $stmt->execute(array_merge([$tugasAkhirId], $linkedIds));
        $raw = $stmt->fetchColumn();
        if (!$raw) {
            return null;
        }

        $payload = json_decode((string) $raw, true);
        if (!is_array($payload)) {
            return null;
        }
        if (isset($payload['draft_note']) && is_array($payload['draft_note'])) {
            return (string) ($payload['draft_note']['note'] ?? '');
        }
        if (($payload['event'] ?? '') === 'draft_note') {
            return (string) ($payload['note'] ?? '');
        }

        return null;
    }

    private function insertDraftNoteLog(
        string $tugasAkhirId,
        string $userId,
        string $statusTa,
        string $jadwalId,
        string $note
    ): void {
        $payload = json_encode([
            'event'     => 'draft_note',
            'jadwal_id' => $jadwalId,
            'note'      => $note,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $linkedIds = $this->dosenModel->getLinkedJadwalIds($jadwalId, [$tugasAkhirId]);
        $ph = implode(',', array_fill(0, count($linkedIds), '?'));
        $updJadwal = $this->db->prepare("
            UPDATE jadwal
            SET result_snapshot = CASE
                    WHEN result_snapshot IS NOT NULL AND session_closed IS NOT NULL
                        THEN jsonb_set(result_snapshot, '{draft_note}', CAST(? AS JSONB), true)
                    ELSE CAST(? AS JSONB)
                END,
                updated_at = CURRENT_TIMESTAMP
            WHERE tugas_akhir_id = ? AND id IN ($ph) AND deleted_at IS NULL
        ");
        $updJadwal->execute(array_merge([$payload, $payload, $tugasAkhirId], $linkedIds));

        $taCtx = LogTugasAkhirModel::getTugasAkhirContext($this->db, $tugasAkhirId);
        $recipients = [];
        if ($taCtx && !empty($taCtx['pembimbing_user_id'])) {
            $recipients[] = ['user_id' => $taCtx['pembimbing_user_id'], 'role' => 'dosen', 'url' => '/dosen/skripsi/penilaian'];
        }
        LogTugasAkhirModel::notify(
            $this->db,
            $tugasAkhirId,
            $userId,
            'skripsi',
            'Admin menyimpan draf catatan Sidang Skripsi',
            $statusTa,
            $statusTa,
            $recipients,
            json_encode([
                'event'     => 'admin_draft_note',
                'jadwal_id' => $jadwalId,
                'note'      => $note,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );
    }

    private function syncExaminersForMember(string $targetTaId, array $sourceExaminers, string $chairDosenId): string
    {
        $existing = $this->fetchExaminers($targetTaId);
        $chairPengujiId = null;

        foreach ($existing as $ex) {
            if ((string) $ex['dosen_id'] === $chairDosenId && $this->dosenModel->isChairRole((string) ($ex['peran'] ?? ''))) {
                $chairPengujiId = (string) $ex['penguji_id'];
                break;
            }
        }

        if ($chairPengujiId !== null) {
            return $chairPengujiId;
        }

        $insertPengujiStmt = $this->db->prepare("
            INSERT INTO penguji (id, dosen_id, peran, kategori, tugas_akhir_id, created_at, updated_at)
            VALUES (?, ?, ?, 'skripsi', ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        ");

        foreach ($sourceExaminers as $source) {
            $dId = (string) $source['dosen_id'];
            $alreadyExists = false;
            foreach ($existing as $ex) {
                if ((string) $ex['dosen_id'] === $dId) {
                    $alreadyExists = true;
                    if ($dId === $chairDosenId && $chairPengujiId === null) {
                        $chairPengujiId = (string) $ex['penguji_id'];
                    }
                    break;
                }
            }

            if (!$alreadyExists) {
                $newId = Uuid::uuid4()->toString();
                $insertPengujiStmt->execute([
                    $newId,
                    $dId,
                    (string) ($source['peran'] ?? 'Penguji'),
                    $targetTaId,
                ]);
                if ($dId === $chairDosenId) {
                    $chairPengujiId = $newId;
                }
            }
        }

        if ($chairPengujiId === null) {
            $newId = Uuid::uuid4()->toString();
            $insertPengujiStmt->execute([
                $newId,
                $chairDosenId,
                'Ketua Penguji',
                $targetTaId,
            ]);
            $chairPengujiId = $newId;
        }

        return $chairPengujiId;
    }

    private function parseScore(string $raw, float $maxNilai, string $studentName, string $componentName, float $minNilai = 0.0): float
    {
        $sanitized = str_replace(',', '.', trim($raw));
        if (!is_numeric($sanitized)) {
            throw new RuntimeException("Nilai untuk {$studentName} pada \"{$componentName}\" harus berupa angka yang valid.");
        }

        $val = (float) $sanitized;
        if ($val < 0 || ($minNilai > 0 && $val < $minNilai)) {
            throw new RuntimeException("Nilai untuk {$studentName} pada \"{$componentName}\" ({$val}) di bawah batas minimum ({$minNilai}).");
        }
        if ($maxNilai > 0 && $val > $maxNilai) {
            throw new RuntimeException("Nilai untuk {$studentName} pada \"{$componentName}\" ({$val}) melebihi batas ({$maxNilai}).");
        }

        return round($val, 2);
    }

    private function formatLocationLabel(array $schedule): string
    {
        $jenis = strtolower((string) ($schedule['jenis_pelaksanaan'] ?? ''));
        $gedung = trim((string) ($schedule['gedung'] ?? ''));
        $ruangan = trim((string) ($schedule['ruangan'] ?? ''));

        if ($gedung !== '' || $ruangan !== '') {
            return trim($gedung . ' - ' . $ruangan, ' -');
        }

        return $jenis === 'online' ? 'Online' : '-';
    }

    private function formatAcademicYear(?int $tahun, ?string $semester): string
    {
        if ($tahun === null || $tahun <= 0) {
            return '-';
        }

        $sem = strtolower((string) $semester) === 'genap' ? 'Genap' : 'Ganjil';
        $next = $tahun + 1;

        return "{$tahun}/{$next} - {$sem}";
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
            $entries[$compId] = [
                'skor'      => $val,
                'skor_rata' => $val,
            ];
        }

        if (empty($entries)) {
            $this->softDeleteStaleScores($pengujiId);
            return;
        }

        $normalizedNote = $catatan !== '' ? $catatan : null;

        $findStmt = $this->db->prepare('
            SELECT id, komponen_penilaian_id, skor, skor_rata, catatan
            FROM nilai_skripsi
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
                UPDATE nilai_skripsi
                SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                WHERE id IN ($ph) AND deleted_at IS NULL
            ");
            $cleanupStmt->execute($obsoleteIds);
        }

        $updStmt = $this->db->prepare('
            UPDATE nilai_skripsi
            SET skor = ?,
                skor_rata = ?,
                catatan = ?,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ');

        $insStmt = $this->db->prepare('
            INSERT INTO nilai_skripsi (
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
        $scores = [];
        $note = '';
        foreach ($scoreRows as $row) {
            if ($note === '' && isset($row['catatan']) && trim((string) $row['catatan']) !== '') {
                $note = trim((string) $row['catatan']);
            }
            $compId = (string) ($row['komponen_penilaian_id'] ?? '');
            if ($compId !== '' && !isset($scores[$compId])) {
                $scores[$compId] = (float) ($row['skor'] ?? 0);
            }
        }

        return ['scores' => $scores, 'note' => $note];
    }

    private function normalizeScoreItems(array $items): array
    {
        $out = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $out[] = [
                'nama' => (string) ($item['nama'] ?? ''),
                'skor' => number_format((float) ($item['skor'] ?? 0), 2, '.', ''),
            ];
        }
        return $out;
    }
}
