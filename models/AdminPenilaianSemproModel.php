<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/DosenPenilaianSemproModel.php';
require_once __DIR__ . '/LogTugasAkhirModel.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class AdminPenilaianSemproModel
{
    public const TIMEZONE = DosenPenilaianSemproModel::TIMEZONE;
    public const EVENT_SESSION_STARTED = DosenPenilaianSemproModel::EVENT_SESSION_STARTED;
    public const EVENT_RESULT_ACCEPTED = DosenPenilaianSemproModel::EVENT_RESULT_ACCEPTED;
    public const EVENT_RESULT_REJECTED = DosenPenilaianSemproModel::EVENT_RESULT_REJECTED;
    public const EVENT_DRAFT_NOTE = DosenPenilaianSemproModel::EVENT_DRAFT_NOTE;

    private const LOCKED_POST_SEMPRO_STATUSES = [
        'bimbingan_skripsi',
        'sidang_skripsi',
        'revisi_skripsi',
        'lulus',
        'tidak_lulus',
    ];

    private PDO $db;
    private DosenPenilaianSemproModel $dosenModel;

    /**
     * Inisialisasi koneksi database dan model penilaian seminar proposal dosen.
     */
    public function __construct()
    {
        global $conn;
        $this->db = $conn;
        $this->dosenModel = new DosenPenilaianSemproModel();
    }

    /**
     * Ambil ringkasan dan daftar jadwal/penilaian sempro untuk halaman index admin.
     * Catatan: skor dan status kelulusan mahasiswa hanya ditampilkan di halaman detail.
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
              AND j.type = 'sempro'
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
                if ($this->isChairRole((string) ($ex['peran'] ?? ''))) {
                    $chairName = $this->formatDosenName($ex['nama_lengkap'] ?? null, $ex['gelar_depan'] ?? null, $ex['gelar_belakang'] ?? null);
                    break;
                }
            }

            $members = $this->fetchSessionMembers($row, $jadwalId, $isClosed);
            $memberSummaries = array_map(static fn (array $m): array => [
                'mahasiswa_id'   => (string) $m['mahasiswa_id'],
                'tugas_akhir_id' => (string) $m['tugas_akhir_id'],
                'nama'           => (string) $m['nama_lengkap'],
                'nim'            => (string) $m['nim'],
            ], $members);

            $academicYearLabel = $this->formatAcademicYear(
                isset($row['tahun_akademik_tahun']) ? (int) $row['tahun_akademik_tahun'] : null,
                $row['tahun_akademik_semester'] ?? null
            );

            $item = [
                'id'                   => $jadwalId,
                'tanggal'              => (string) $row['tanggal'],
                'waktu_mulai'          => (string) $row['waktu_mulai'],
                'waktu_selesai'        => (string) $row['waktu_selesai'],
                'judul'                => (string) ($row['judul'] ?? '-'),
                'tahun_akademik'       => $academicYearLabel,
                'lokasi'               => $this->formatLocationLabel($row),
                'ketua_penguji'        => $chairName,
                'members'              => $memberSummaries,
                'is_group'             => count($memberSummaries) > 1 || !empty($row['kelompok_id']),
                'assessment_key'       => $assessmentKey,
                'assessment_label'     => $assessmentLabel,
                'has_assessment_data'  => $assessmentKey !== 'belum',
                'is_closed'            => $isClosed,
                'can_delete'           => $assessmentKey !== 'belum' && !$this->hasLockedPostSemproStudent($members),
            ];

            if ($statusFilter !== '' && $item['assessment_key'] !== $statusFilter) {
                continue;
            }

            if ($search !== '') {
                $haystackParts = [
                    $item['judul'],
                    $item['ketua_penguji'],
                    $item['tahun_akademik'],
                    $item['tanggal'],
                ];
                foreach ($memberSummaries as $ms) {
                    $haystackParts[] = $ms['nama'];
                    $haystackParts[] = $ms['nim'];
                }
                $haystack = strtolower(implode(' ', $haystackParts));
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
     * Ambil seluruh baris export Excel untuk halaman Penilaian Seminar Proposal Admin.
     *
     * Technical Sketch:
     * - Reuses `getSummaryAndList($filters)` so active `q` and `status` (`selesai`, `draft`, `belum`) filters apply identically.
     * - Hydrates each schedule via `getDetailByJadwalId()` to obtain per-member scores, `status_hasil`, `pembimbing`, `lokasi`, and examiners.
     * - Emits one row per student member (including group Sempro members) with `penguji_1..3` ordered chair-first.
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
            $jadwalId = (string) ($item['id'] ?? '');
            $detail = $this->getDetailByJadwalId($jadwalId);
            if ($detail === null) {
                continue;
            }

            $examinerNames = [];
            foreach (($detail['examiners'] ?? []) as $ex) {
                if (stripos((string) ($ex['peran'] ?? ''), 'pembimbing') !== false) {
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
                $statusKelulusan = ($isClosed && !empty($member['status_hasil']))
                    ? (string) $member['status_hasil']
                    : $fallbackStatus;
                $hasScore = $isClosed || ((int) ($member['filled_count'] ?? 0) > 0);
                $nilaiTotal = $hasScore ? round((float) ($member['total_score'] ?? 0), 2) : null;

                $rows[] = [
                    'nim'              => (string) ($member['nim'] ?? '-'),
                    'tahun_ajaran'     => $tahunAjaran,
                    'nama'             => (string) ($member['nama'] ?? '-'),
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
     * Ambil daftar jadwal sempro yang belum selesai dinilai untuk pilihan pada form Tambah Penilaian.
     */
    public function getCreatableScheduleOptions(): array
    {
        $data = $this->getSummaryAndList();
        return array_values(array_filter(
            $data['items'],
            static fn (array $item): bool => !$item['is_closed']
        ));
    }

    /**
     * Ambil detail lengkap penilaian seminar proposal berdasarkan jadwal_id (termasuk skor & hasil).
     */
    public function getDetailByJadwalId(string $jadwalId): ?array
    {
        if (!Uuid::isValid($jadwalId)) {
            return null;
        }

        $schedule = $this->fetchSchedule($jadwalId);
        if ($schedule === null) {
            return null;
        }

        $examiners = $this->fetchExaminers((string) $schedule['tugas_akhir_id']);
        $chairDosenId = null;
        $chairName = '-';
        foreach ($examiners as $ex) {
            if ($this->isChairRole((string) ($ex['peran'] ?? ''))) {
                $chairDosenId = (string) $ex['dosen_id'];
                $chairName = $this->formatDosenName($ex['nama_lengkap'] ?? null, $ex['gelar_depan'] ?? null, $ex['gelar_belakang'] ?? null);
                break;
            }
        }

        $logs = $this->getSessionLogs($jadwalId, (string) $schedule['tugas_akhir_id']);
        $startedAt = $logs['started_at'];
        $closedAt = $logs['closed_at'];
        $isClosed = $closedAt !== null;
        $isStarted = $startedAt !== null || $isClosed;

        $rubrik = $this->fetchSemproRubrik((string) $schedule['tahun_akademik_id']);
        $components = $rubrik !== null ? $this->fetchRubrikComponents((string) $rubrik['id']) : [];

        $maxScore = 0.0;
        foreach ($components as $comp) {
            $maxScore += 5.0 * $this->resolveEffectiveBobot($comp);
        }

        $minSemproRaw = $schedule['min_sempro'] ?? null;
        $minimumConfigured = $minSemproRaw !== null && $minSemproRaw !== '';
        $minimumScore = $minimumConfigured
            ? (float) $minSemproRaw
            : ($maxScore > 0 ? round($maxScore * 0.8, 2) : 0.0);

        $memberRows = $this->fetchSessionMembers($schedule, $jadwalId, $isClosed);
        $closedSnapshots = $isClosed
            ? $this->getClosedSnapshotsByTask($jadwalId, array_column($memberRows, 'tugas_akhir_id'))
            : [];

        $hasAnyScore = false;
        $members = [];

        foreach ($memberRows as $memberRow) {
            $memberTaId = (string) $memberRow['tugas_akhir_id'];
            $memberTahunId = (string) ($memberRow['tahun_akademik_id'] ?: $schedule['tahun_akademik_id']);
            $snapshot = $closedSnapshots[$memberTaId] ?? null;

            $bimbinganSebelum = $snapshot !== null && isset($snapshot['bimbingan_sebelum'])
                ? (int) $snapshot['bimbingan_sebelum']
                : $this->countAcceptedSemproBimbingan($memberTaId, $memberTahunId);

            $scores = [];
            $revision = '';
            $statusHasil = null;
            $keputusanFinal = '';
            $minBimbinganBaru = null;

            if ($isClosed && $snapshot !== null) {
                $snapScores = is_array($snapshot['scores'] ?? null) ? $snapshot['scores'] : [];
                foreach ($components as $comp) {
                    $compId = (string) $comp['id'];
                    if (isset($snapScores[$compId]) && isset($snapScores[$compId]['skor'])) {
                        $scores[$compId] = $this->formatScoreNumber((float) $snapScores[$compId]['skor']);
                        $hasAnyScore = true;
                    }
                }
                $revision = (string) ($snapshot['catatan_revisi'] ?? '');
                $statusHasil = (string) ($snapshot['status'] ?? '');
                $keputusanFinal = trim((string) ($snapshot['keputusan_final'] ?? $statusHasil));
                $minBimbinganBaru = isset($snapshot['min_bimbingan_baru']) ? (int) $snapshot['min_bimbingan_baru'] : null;
            } elseif ($chairDosenId !== null) {
                $chairPengujiId = $this->findExaminerRowId($memberTaId, $chairDosenId);
                $scoreRows = $chairPengujiId !== null
                    ? $this->fetchActiveScoresForExaminer($chairPengujiId, $startedAt)
                    : [];

                $extracted = $this->extractSimpleScoresFromRows($scoreRows, $components);
                foreach ($extracted['scores'] as $compId => $val) {
                    $scores[(string) $compId] = $this->formatScoreNumber((float) $val);
                    $hasAnyScore = true;
                }
                if ($revision === '' && $extracted['note'] !== '') {
                    $revision = $extracted['note'];
                }

                if ($revision === '') {
                    $draftNote = $this->fetchLatestDraftNote($memberTaId, $jadwalId);
                    if ($draftNote !== null) {
                        $revision = $draftNote;
                    }
                }
            }

            $totalScore = 0.0;
            $filledCount = 0;
            foreach ($components as $comp) {
                $compId = (string) $comp['id'];
                if (isset($scores[$compId]) && $scores[$compId] !== '') {
                    $totalScore += $this->computeWeightedComponentScore((float) $scores[$compId], $comp);
                    $filledCount++;
                }
            }
            $totalScore = round($totalScore, 2);

            $allFilled = count($components) > 0 && $filledCount === count($components);
            if ($statusHasil === null && $isClosed && $allFilled) {
                $statusHasil = $totalScore >= $minimumScore ? 'Diterima' : 'Tidak Diterima';
                if ($statusHasil === 'Tidak Diterima') {
                    $minBimbinganBaru = $bimbinganSebelum + 1;
                }
            }
            if ($keputusanFinal === '' && $isClosed && $statusHasil !== null) {
                $keputusanFinal = $statusHasil;
            }

            $members[] = [
                'mahasiswa_id'       => (string) $memberRow['mahasiswa_id'],
                'tugas_akhir_id'     => $memberTaId,
                'nama'               => (string) $memberRow['nama_lengkap'],
                'nim'                => (string) $memberRow['nim'],
                'prodi'              => (string) ($memberRow['nama_prodi'] ?? '-'),
                'status_ta'          => (string) ($memberRow['status_ta'] ?? ''),
                'bimbingan_sebelum'  => $bimbinganSebelum,
                'min_bimbingan_baru' => $minBimbinganBaru ?? ($bimbinganSebelum + 1),
                'scores'             => $scores,
                'revision'           => $revision,
                'total_score'        => $totalScore,
                'filled_count'       => $filledCount,
                'component_count'    => count($components),
                'all_filled'         => $allFilled,
                'meets_minimum'      => $allFilled && $totalScore >= $minimumScore,
                'status_hasil'       => $statusHasil,
                'keputusan_final'    => $keputusanFinal,
            ];
        }

        if ($isClosed) {
            $assessmentKey = 'selesai';
            $assessmentLabel = 'Selesai Dinilai';
        } elseif ($isStarted || $hasAnyScore) {
            $assessmentKey = 'draft';
            $assessmentLabel = 'Sedang Dinilai / Draft';
        } else {
            $assessmentKey = 'belum';
            $assessmentLabel = 'Belum Dinilai';
        }

        return [
            'id'                 => $jadwalId,
            'tugas_akhir_id'     => (string) $schedule['tugas_akhir_id'],
            'tahun_akademik_id'  => (string) $schedule['tahun_akademik_id'],
            'tahun_akademik'     => $this->formatAcademicYear(
                isset($schedule['tahun_akademik_tahun']) ? (int) $schedule['tahun_akademik_tahun'] : null,
                $schedule['tahun_akademik_semester'] ?? null
            ),
            'tanggal'            => (string) $schedule['tanggal'],
            'waktu_mulai'        => (string) $schedule['waktu_mulai'],
            'waktu_selesai'      => (string) $schedule['waktu_selesai'],
            'judul'              => (string) ($schedule['judul'] ?? '-'),
            'pembimbing'         => $this->formatDosenName(
                $schedule['pembimbing_nama'] ?? null,
                $schedule['pembimbing_gelar_depan'] ?? null,
                $schedule['pembimbing_gelar_belakang'] ?? null
            ),
            'lokasi'             => $this->formatLocationLabel($schedule),
            'jenis_pelaksanaan'  => strtolower((string) ($schedule['jenis_pelaksanaan'] ?? '')),
            'lokasi_link'        => (string) ($schedule['lokasi_link'] ?? ''),
            'chair_dosen_id'     => $chairDosenId,
            'ketua_penguji'      => $chairName,
            'examiners'          => array_map(fn (array $ex): array => [
                'dosen_id' => (string) $ex['dosen_id'],
                'nama'     => $this->formatDosenName($ex['nama_lengkap'] ?? null, $ex['gelar_depan'] ?? null, $ex['gelar_belakang'] ?? null),
                'peran'    => $this->isChairRole((string) ($ex['peran'] ?? '')) ? 'Ketua Penguji' : 'Anggota Penguji',
                'is_chair' => $this->isChairRole((string) ($ex['peran'] ?? '')),
            ], $examiners),
            'rubrik_id'          => $rubrik['id'] ?? null,
            'rubrik_nama'        => $rubrik['nama'] ?? null,
            'components'         => $components,
            'max_score'          => $maxScore,
            'minimum_score'      => $minimumScore,
            'minimum_configured' => $minimumConfigured,
            'started_at'         => $startedAt,
            'closed_at'          => $closedAt,
            'is_started'         => $isStarted,
            'is_closed'          => $isClosed,
            'status_penilaian'   => $isClosed ? 'final' : 'draft',
            'assessment_key'     => $assessmentKey,
            'assessment_label'   => $assessmentLabel,
            'has_assessment_data' => $assessmentKey !== 'belum',
            'can_delete'         => $assessmentKey !== 'belum' && !$this->hasLockedPostSemproStudent($memberRows),
            'is_group'           => count($members) > 1 || !empty($schedule['kelompok_id']),
            'members'            => $members,
        ];
    }

    /**
     * Simpan penilaian baru atau perbarui penilaian yang sudah ada oleh Admin.
     *
     * @param string $mode 'draft' atau 'final'
     */
    public function saveAssessment(
        string $jadwalId,
        string $adminUserId,
        array $scoresInput,
        array $revisionsInput,
        string $mode = 'final',
        bool $isCreate = false,
        array $decisionsInput = []
    ): array {
        if (!Uuid::isValid($jadwalId) || !Uuid::isValid($adminUserId)) {
            throw new RuntimeException('Data jadwal atau pengguna tidak valid.');
        }

        $mode = strtolower(trim($mode)) === 'draft' ? 'draft' : 'final';

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $schedule = $this->lockSchedule($jadwalId);
            if ($schedule === null) {
                throw new RuntimeException('Jadwal seminar proposal tidak ditemukan.', 404);
            }

            $examiners = $this->fetchExaminers((string) $schedule['tugas_akhir_id']);
            $chairDosenId = null;
            foreach ($examiners as $ex) {
                if ($this->isChairRole((string) ($ex['peran'] ?? ''))) {
                    $chairDosenId = (string) $ex['dosen_id'];
                    break;
                }
            }
            if ($chairDosenId === null) {
                throw new RuntimeException('Ketua Penguji belum ditetapkan pada jadwal ini. Tetapkan penguji melalui menu Penjadwalan Sempro terlebih dahulu.');
            }

            $logs = $this->getSessionLogs($jadwalId, (string) $schedule['tugas_akhir_id']);
            $wasClosed = $logs['closed_at'] !== null;
            $wasStarted = $logs['started_at'] !== null || $wasClosed;

            if ($isCreate && $wasClosed) {
                throw new RuntimeException('Jadwal ini sudah memiliki penilaian final. Gunakan menu Edit Penilaian untuk memperbarui nilai.');
            }

            $rubrik = $this->fetchSemproRubrik((string) $schedule['tahun_akademik_id']);
            $components = $rubrik !== null ? $this->fetchRubrikComponents((string) $rubrik['id']) : [];
            if (empty($components)) {
                throw new RuntimeException('Rubrik penilaian seminar proposal belum memiliki komponen penilaian.');
            }

            $maxScore = 0.0;
            foreach ($components as $comp) {
                $maxScore += 5.0 * $this->resolveEffectiveBobot($comp);
            }
            $minSemproRaw = $schedule['min_sempro'] ?? null;
            $minimumScore = ($minSemproRaw !== null && $minSemproRaw !== '')
                ? (float) $minSemproRaw
                : round($maxScore * 0.8, 2);

            $memberRows = $this->fetchSessionMembers($schedule, $jadwalId, $wasClosed);
            if (empty($memberRows)) {
                throw new RuntimeException('Tidak ada mahasiswa terdaftar pada jadwal seminar proposal ini.');
            }

            if ($wasClosed && $this->hasLockedPostSemproStudent($memberRows)) {
                throw new RuntimeException('Penilaian tidak dapat diubah karena salah satu mahasiswa sudah memasuki tahap skripsi atau kelulusan.');
            }

            $existingSnapshots = $wasClosed
                ? $this->getClosedSnapshotsByTask($jadwalId, array_column($memberRows, 'tugas_akhir_id'))
                : [];

            // Validasi seluruh input sebelum mutasi
            $validated = [];
            foreach ($memberRows as $memberRow) {
                $memberTaId = (string) $memberRow['tugas_akhir_id'];
                $memberName = (string) $memberRow['nama_lengkap'];
                $memberScores = is_array($scoresInput[$memberTaId] ?? null) ? $scoresInput[$memberTaId] : [];
                $revisionNote = trim((string) ($revisionsInput[$memberTaId] ?? ''));
                $decision = trim((string) ($decisionsInput[$memberTaId] ?? ''));

                if ($mode === 'final' && !in_array($decision, ['', 'Diterima', 'Tidak Diterima'], true)) {
                    throw new RuntimeException("Status hasil sempro untuk mahasiswa {$memberName} tidak valid.");
                }

                $parsedScores = [];
                $totalScore = 0.0;

                foreach ($components as $comp) {
                    $compId = (string) $comp['id'];
                    $maxNilai = (float) $comp['max_nilai'];
                    $raw = isset($memberScores[$compId]) ? trim((string) $memberScores[$compId]) : '';

                    if ($raw === '') {
                        if ($mode === 'final') {
                            throw new RuntimeException(
                                "Nilai komponen \"{$comp['nama']}\" untuk mahasiswa {$memberName} wajib diisi untuk memfinalisasi penilaian."
                            );
                        }
                        continue;
                    }

                    $val = $this->parseValidatedScore($raw, 5.0, $memberName, (string) $comp['nama']);
                    $effBobot = $this->resolveEffectiveBobot($comp);
                    $weightedVal = $this->computeWeightedComponentScore($val, $comp);
                    $parsedScores[$compId] = [
                        'nama'      => (string) $comp['nama'],
                        'skor'      => $val,
                        'bobot'     => $effBobot,
                        'nilai'     => $weightedVal,
                        'max_nilai' => 5,
                    ];
                    $totalScore += $weightedVal;
                }

                $validated[$memberTaId] = [
                    'row'           => $memberRow,
                    'scores'        => $parsedScores,
                    'total_score'   => round($totalScore, 2),
                    'revision_note' => $revisionNote,
                    'decision'      => $decision,
                ];
            }

            $timezone = new DateTimeZone(self::TIMEZONE);
            $nowIso = (new DateTimeImmutable('now', $timezone))->format('Y-m-d H:i:sP');

            // Pastikan sesi tercatat sudah dimulai
            $linkedJadwalIds = $this->dosenModel->getLinkedJadwalIds($jadwalId, array_column($memberRows, 'tugas_akhir_id'), $schedule);

            if (!$wasStarted) {
                $startPlaceholders = implode(',', array_fill(0, count($linkedJadwalIds), '?'));
                $startJadwal = $this->db->prepare("
                    UPDATE jadwal
                    SET session_started = COALESCE(session_started, CURRENT_TIMESTAMP),
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id IN ($startPlaceholders)
                ");
                $startJadwal->execute($linkedJadwalIds);

                foreach ($memberRows as $memberRow) {
                    $chairPengujiId = $this->syncExaminersForMember((string) $memberRow['tugas_akhir_id'], $examiners, $chairDosenId);
                    $this->softDeleteStaleScores($chairPengujiId);
                }

                $startPayload = json_encode([
                    'event'               => 'session_started',
                    'jadwal_id'           => $jadwalId,
                    'started_by_dosen_id' => $chairDosenId,
                    'started_by_admin_id' => $adminUserId,
                    'started_at'          => $nowIso,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                $taIdStart = (string) $schedule['tugas_akhir_id'];
                $taCtxStart = LogTugasAkhirModel::getTugasAkhirContext($this->db, $taIdStart);
                $recipientsStart = [];
                if ($taCtxStart && !empty($taCtxStart['mahasiswa_user_id'])) {
                    $recipientsStart[] = ['user_id' => $taCtxStart['mahasiswa_user_id'], 'role' => 'mahasiswa', 'url' => '/mahasiswa/sempro/jadwal'];
                }
                if ($taCtxStart && !empty($taCtxStart['pembimbing_user_id'])) {
                    $recipientsStart[] = ['user_id' => $taCtxStart['pembimbing_user_id'], 'role' => 'dosen', 'url' => '/dosen/sempro/penilaian'];
                }
                foreach (LogTugasAkhirModel::getExaminerRecipients($this->db, $taIdStart, 'sempro', '/dosen/sempro/penilaian') as $ex) {
                    $recipientsStart[] = $ex;
                }
                LogTugasAkhirModel::notify(
                    $this->db,
                    $taIdStart,
                    $adminUserId,
                    'sempro',
                    'Sesi Seminar Proposal dimulai oleh admin',
                    (string) $schedule['status_ta'],
                    (string) $schedule['status_ta'],
                    $recipientsStart,
                    $startPayload
                );
            }

            $lockTaStmt = $this->db->prepare('SELECT id, status, tahun_akademik_id, COALESCE(sempro_rejection_count, 0) AS sempro_rejection_count FROM tugas_akhir WHERE id = ? AND deleted_at IS NULL FOR UPDATE');
            $updateTaStmt = $this->db->prepare("
                UPDATE tugas_akhir
                SET status = ?,
                    sempro_approval_status = CASE WHEN ? = 'bimbingan_proposal' THEN 'belum_diajukan'::enum_type_tugas_akhir_approval_status ELSE 'disetujui'::enum_type_tugas_akhir_approval_status END,
                    sempro_approval_note = CASE WHEN ? = 'bimbingan_proposal' THEN NULL ELSE sempro_approval_note END,
                    sempro_registered_at = CASE WHEN ? = 'bimbingan_proposal' THEN NULL ELSE COALESCE(sempro_registered_at, CURRENT_TIMESTAMP) END,
                    sempro_last_rejected_at = CASE WHEN ? = 'bimbingan_proposal' THEN CURRENT_TIMESTAMP ELSE sempro_last_rejected_at END,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $closePlaceholders = implode(',', array_fill(0, count($linkedJadwalIds), '?'));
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

            $results = [];

            foreach ($validated as $memberTaId => $item) {
                $memberRow = $item['row'];
                $chairPengujiId = $this->syncExaminersForMember($memberTaId, $examiners, $chairDosenId);

                $scoredByCompId = [];
                foreach ($components as $comp) {
                    $compId = (string) $comp['id'];
                    if (isset($item['scores'][$compId])) {
                        $scoredByCompId[$compId] = (float) $item['scores'][$compId]['skor'];
                    }
                }
                $this->saveSingleScoreRow(
                    $chairPengujiId,
                    $components,
                    $scoredByCompId,
                    $item['revision_note']
                );

                if ($mode === 'draft') {
                    if (empty($item['scores']) && $item['revision_note'] !== '') {
                        $latestDraftNote = $this->fetchLatestDraftNote($memberTaId, $jadwalId);
                        if ($latestDraftNote !== $item['revision_note']) {
                            $this->insertDraftNoteLog($memberTaId, $adminUserId, (string) $memberRow['status_ta'], $jadwalId, $item['revision_note']);
                        }
                    }

                    $results[] = [
                        'tugas_akhir_id' => $memberTaId,
                        'nama'           => (string) $memberRow['nama_lengkap'],
                        'mode'           => 'draft',
                        'total_score'    => $item['total_score'],
                    ];
                    continue;
                }

                // Mode final: tentukan Diterima / Tidak Diterima, perbarui tugas_akhir, simpan/perbarui snapshot
                $lockTaStmt->execute([$memberTaId]);
                $lockedTa = $lockTaStmt->fetch(PDO::FETCH_ASSOC);
                if (!$lockedTa) {
                    continue;
                }

                $oldStatus = (string) $lockedTa['status'];
                $memberTahunId = (string) ($lockedTa['tahun_akademik_id'] ?: $schedule['tahun_akademik_id']);
                $prevSnap = $existingSnapshots[$memberTaId] ?? null;

                $bimbinganSebelum = ($prevSnap !== null && isset($prevSnap['bimbingan_sebelum']))
                    ? (int) $prevSnap['bimbingan_sebelum']
                    : $this->countAcceptedSemproBimbingan($memberTaId, $memberTahunId);

                $totalScore = (float) $item['total_score'];
                $decision = (string) ($item['decision'] ?? '');
                if ($decision === 'Diterima') {
                    $accepted = true;
                } elseif ($decision === 'Tidak Diterima') {
                    $accepted = false;
                } else {
                    $accepted = $totalScore >= $minimumScore;
                }
                $statusLabel = $accepted ? 'Diterima' : 'Tidak Diterima';
                $newStatus = $accepted ? 'revisi_proposal' : 'bimbingan_proposal';
                $minBimbinganBaru = $accepted ? null : ($bimbinganSebelum + 1);

                $advisorRejectionsBefore = ($prevSnap !== null && isset($prevSnap['advisor_rejections_before']))
                    ? (int) $prevSnap['advisor_rejections_before']
                    : (int) ($lockedTa['sempro_rejection_count'] ?? 0);

                $updateTaStmt->execute([$newStatus, $newStatus, $newStatus, $newStatus, $newStatus, $memberTaId]);

                $snapshotPayload = json_encode([
                    'event'                     => 'session_closed',
                    'jadwal_id'                 => $jadwalId,
                    'jadwal_ids'                => $linkedJadwalIds,
                    'status'                    => $statusLabel,
                    'keputusan_final'           => $statusLabel,
                    'total_score'               => $totalScore,
                    'minimum_score'             => $minimumScore,
                    'max_score'                 => $maxScore,
                    'bimbingan_sebelum'         => $bimbinganSebelum,
                    'min_bimbingan_baru'        => $minBimbinganBaru,
                    'advisor_rejections_before' => $advisorRejectionsBefore,
                    'catatan_revisi'            => $item['revision_note'],
                    'scores'                    => $item['scores'],
                    'closed_by_dosen_id'        => $chairDosenId,
                    'updated_by_admin_id'       => $adminUserId,
                    'closed_at'                 => $prevSnap['closed_at'] ?? $nowIso,
                    'updated_at'                => $nowIso,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                $updMemberJadwal->execute(array_merge([
                    $accepted ? 'lulus_revisi' : 'tidak_lulus',
                    $totalScore,
                    $snapshotPayload,
                    $accepted ? 'false' : 'true',
                    $memberTaId,
                ], $linkedJadwalIds));

                $aktivitas = $accepted ? self::EVENT_RESULT_ACCEPTED : self::EVENT_RESULT_REJECTED;
                $existingLogId = $this->findClosedResultLogId($memberTaId, $jadwalId);

                if ($existingLogId !== null) {
                    $updLog = $this->db->prepare('
                        UPDATE log_tugas_akhir
                        SET aktivitas = ?,
                            status_baru = ?,
                            keterangan = ?
                        WHERE id = ?
                    ');
                    $updLog->execute([$aktivitas, $newStatus, $snapshotPayload, $existingLogId]);
                } else {
                    $taCtx = LogTugasAkhirModel::getTugasAkhirContext($this->db, $memberTaId);
                    $hasilLabel = $newStatus === 'bimbingan_proposal' ? 'Tidak Lulus' : 'Lulus (Revisi Proposal)';
                    $msg = 'Admin memfinalisasi hasil Seminar Proposal (' . $hasilLabel . ')';
                    $recipients = [];
                    if ($taCtx && !empty($taCtx['mahasiswa_user_id'])) {
                        $recipients[] = ['user_id' => $taCtx['mahasiswa_user_id'], 'role' => 'mahasiswa', 'url' => '/mahasiswa/sempro/hasil'];
                    }
                    if ($taCtx && !empty($taCtx['pembimbing_user_id'])) {
                        $recipients[] = ['user_id' => $taCtx['pembimbing_user_id'], 'role' => 'dosen', 'url' => '/dosen/sempro/penilaian'];
                    }
                    LogTugasAkhirModel::notify(
                        $this->db,
                        $memberTaId,
                        $adminUserId,
                        'sempro',
                        $msg,
                        $oldStatus,
                        $newStatus,
                        $recipients,
                        $snapshotPayload
                    );
                }

                $results[] = [
                    'tugas_akhir_id' => $memberTaId,
                    'nama'           => (string) $memberRow['nama_lengkap'],
                    'mode'           => 'final',
                    'total_score'    => $totalScore,
                    'status'         => $statusLabel,
                ];
            }

            if ($mode === 'final') {
                $closeJadwal = $this->db->prepare("
                    UPDATE jadwal
                    SET status = FALSE,
                        session_started = COALESCE(session_started, CURRENT_TIMESTAMP),
                        session_closed = COALESCE(session_closed, CURRENT_TIMESTAMP),
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id IN ($closePlaceholders)
                ");
                $closeJadwal->execute($linkedJadwalIds);
            } elseif ($wasClosed) {
                $restoreTaStmt = $this->db->prepare("
                    UPDATE tugas_akhir
                    SET status = 'seminar_proposal',
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = ?
                      AND deleted_at IS NULL
                      AND status IN ('revisi_proposal', 'bimbingan_proposal', 'seminar_proposal')
                ");
                foreach ($memberRows as $memberRow) {
                    $restoreTaStmt->execute([(string) $memberRow['tugas_akhir_id']]);
                }

                $this->deleteMatchingSessionLogs($linkedJadwalIds, $memberRows, [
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
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id IN ($reopenPlaceholders)
                ");
                $reopenJadwal->execute($linkedJadwalIds);

            }

            if (!$hasOuterTx) {
                $this->db->commit();
            }

            return $results;
        } catch (Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Hapus data penilaian seminar proposal untuk satu jadwal dan kembalikan status
     * jadwal serta tugas akhir mahasiswa ke tahap seminar_proposal.
     */
    public function deleteAssessment(string $jadwalId, string $adminUserId): bool
    {
        if (!Uuid::isValid($jadwalId) || !Uuid::isValid($adminUserId)) {
            return false;
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $schedule = $this->lockSchedule($jadwalId);
            if ($schedule === null) {
                if (!$hasOuterTx && $this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                return false;
            }

            $logs = $this->getSessionLogs($jadwalId, (string) $schedule['tugas_akhir_id']);
            $isClosed = $logs['closed_at'] !== null;
            $hasAny = $isClosed || $logs['started_at'] !== null || $this->hasAnyScoresForSchedule($schedule, $logs['started_at']);

            if (!$hasAny) {
                throw new RuntimeException('Jadwal ini belum memiliki data penilaian untuk dihapus.');
            }

            $memberRows = $this->fetchSessionMembers($schedule, $jadwalId, $isClosed);
            if ($this->hasLockedPostSemproStudent($memberRows)) {
                throw new RuntimeException('Penilaian tidak dapat dihapus karena salah satu mahasiswa sudah memasuki tahap skripsi atau kelulusan.');
            }

            $examiners = $this->fetchExaminers((string) $schedule['tugas_akhir_id']);
            $chairDosenId = null;
            foreach ($examiners as $ex) {
                if ($this->isChairRole((string) ($ex['peran'] ?? ''))) {
                    $chairDosenId = (string) $ex['dosen_id'];
                    break;
                }
            }

            $oldSnapshots = $this->getClosedSnapshotsByTask($jadwalId, array_column($memberRows, 'tugas_akhir_id'));
            $restoreTaStmt = $this->db->prepare("
                UPDATE tugas_akhir
                SET status = 'seminar_proposal',
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
                  AND deleted_at IS NULL
                  AND status IN ('revisi_proposal', 'bimbingan_proposal', 'seminar_proposal')
            ");

            foreach ($memberRows as $memberRow) {
                $memberTaId = (string) $memberRow['tugas_akhir_id'];

                if ($chairDosenId !== null) {
                    $chairPengujiId = $this->findExaminerRowId($memberTaId, $chairDosenId);
                    if ($chairPengujiId !== null) {
                        $this->softDeleteStaleScores($chairPengujiId);
                    }
                }

                if ($isClosed) {
                    $restoreTaStmt->execute([$memberTaId]);
                }
            }

            // Hapus log sesi penilaian yang terikat pada jadwal ini (dan saudara satu kelompok) agar status kembali Belum Dinilai
            $linkedJadwalIds = $this->dosenModel->getLinkedJadwalIds($jadwalId, array_column($memberRows, 'tugas_akhir_id'), $schedule);
            $this->deleteMatchingSessionLogs($linkedJadwalIds, $memberRows, [
                self::EVENT_SESSION_STARTED,
                self::EVENT_RESULT_ACCEPTED,
                self::EVENT_RESULT_REJECTED,
                self::EVENT_DRAFT_NOTE,
            ]);

            // Aktifkan kembali jadwal agar bisa dinilai ulang
            $reopenPlaceholders = implode(',', array_fill(0, count($linkedJadwalIds), '?'));
            $reopenJadwal = $this->db->prepare("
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
                WHERE id IN ($reopenPlaceholders)
            ");
            $reopenJadwal->execute($linkedJadwalIds);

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

    private function fetchSchedule(string $jadwalId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT j.id AS jadwal_id,
                   j.tugas_akhir_id,
                   j.lokasi_id,
                   j.status AS jadwal_aktif,
                   j.type,
                   j.tahun_akademik_id,
                   j.tanggal,
                   j.waktu_mulai,
                   j.waktu_selesai,
                   ta.judul,
                   ta.status AS status_ta,
                   ta.mahasiswa_id,
                   m.kelompok_id,
                   tak.tahun AS tahun_akademik_tahun,
                   tak.semester AS tahun_akademik_semester,
                   tak.min_sempro,
                   dp.nama_lengkap AS pembimbing_nama,
                   dp.gelar_depan AS pembimbing_gelar_depan,
                   dp.gelar_belakang AS pembimbing_gelar_belakang,
                   l.gedung,
                   l.ruangan,
                   l.jenis_pelaksanaan,
                   l.link AS lokasi_link
            FROM jadwal j
            JOIN tugas_akhir ta ON ta.id = j.tugas_akhir_id AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = j.tahun_akademik_id AND tak.deleted_at IS NULL
            LEFT JOIN dosen dp ON dp.id = ta.dosen_pembimbing_id AND dp.deleted_at IS NULL
            LEFT JOIN lokasi l ON l.id = j.lokasi_id AND l.deleted_at IS NULL
            WHERE j.id = ?
              AND j.type = 'sempro'
              AND j.deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([$jadwalId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    private function lockSchedule(string $jadwalId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT j.id AS jadwal_id,
                   j.tugas_akhir_id,
                   j.lokasi_id,
                   j.status AS jadwal_aktif,
                   j.type,
                   j.tahun_akademik_id,
                   j.tanggal,
                   j.waktu_mulai,
                   j.waktu_selesai,
                   ta.judul,
                   ta.status AS status_ta,
                   ta.mahasiswa_id,
                   m.kelompok_id,
                   tak.min_sempro
            FROM jadwal j
            JOIN tugas_akhir ta ON ta.id = j.tugas_akhir_id AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = j.tahun_akademik_id AND tak.deleted_at IS NULL
            WHERE j.id = ?
              AND j.type = 'sempro'
              AND j.deleted_at IS NULL
            FOR UPDATE OF j
        ");
        $stmt->execute([$jadwalId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    private function fetchExaminers(string $tugasAkhirId): array
    {
        $stmt = $this->db->prepare("
            SELECT pg.id AS penguji_id,
                   pg.dosen_id,
                   pg.peran,
                   pg.kategori,
                   d.nama_lengkap,
                   d.gelar_depan,
                   d.gelar_belakang
            FROM penguji pg
            JOIN dosen d ON d.id = pg.dosen_id AND d.deleted_at IS NULL
            WHERE pg.tugas_akhir_id = ?
              AND pg.kategori = 'sempro'
              AND pg.deleted_at IS NULL
            ORDER BY CASE WHEN LOWER(pg.peran) LIKE '%ketua%' THEN 0 ELSE 1 END, pg.created_at ASC
        ");
        $stmt->execute([$tugasAkhirId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    private function syncExaminersForMember(string $memberTaId, array $scheduleExaminers, string $chairDosenId): string
    {
        $findStmt = $this->db->prepare("
            SELECT id
            FROM penguji
            WHERE tugas_akhir_id = ?
              AND dosen_id = ?
              AND kategori = 'sempro'
              AND deleted_at IS NULL
            ORDER BY created_at ASC
            LIMIT 1
        ");
        $insertStmt = $this->db->prepare("
            INSERT INTO penguji (id, dosen_id, peran, kategori, tugas_akhir_id, created_at)
            VALUES (?, ?, ?, 'sempro', ?, CURRENT_TIMESTAMP)
        ");

        $chairPengujiId = null;

        foreach ($scheduleExaminers as $ex) {
            $exDosenId = (string) $ex['dosen_id'];
            $role = $this->isChairRole((string) ($ex['peran'] ?? '')) ? 'ketua' : 'anggota';

            $findStmt->execute([$memberTaId, $exDosenId]);
            $existingId = $findStmt->fetchColumn();

            if ($existingId) {
                $rowId = (string) $existingId;
            } else {
                $rowId = Uuid::uuid4()->toString();
                $insertStmt->execute([$rowId, $exDosenId, $role, $memberTaId]);
            }

            if ($exDosenId === $chairDosenId) {
                $chairPengujiId = $rowId;
            }
        }

        if ($chairPengujiId === null) {
            $chairPengujiId = Uuid::uuid4()->toString();
            $insertStmt->execute([$chairPengujiId, $chairDosenId, 'ketua', $memberTaId]);
        }

        return $chairPengujiId;
    }

    private function findExaminerRowId(string $tugasAkhirId, string $dosenId): ?string
    {
        $stmt = $this->db->prepare("
            SELECT id
            FROM penguji
            WHERE tugas_akhir_id = ?
              AND dosen_id = ?
              AND kategori = 'sempro'
              AND deleted_at IS NULL
            ORDER BY created_at ASC
            LIMIT 1
        ");
        $stmt->execute([$tugasAkhirId, $dosenId]);
        $id = $stmt->fetchColumn();

        return $id ? (string) $id : null;
    }

    private function fetchSemproRubrik(string $tahunAkademikId): ?array
    {
        if (Uuid::isValid($tahunAkademikId)) {
            $stmt = $this->db->prepare("
                SELECT id, nama, tipe, tahun_akademik_id
                FROM rubrik
                WHERE tipe = 'sempro'
                  AND tahun_akademik_id = ?
                  AND deleted_at IS NULL
                ORDER BY created_at DESC
                LIMIT 1
            ");
            $stmt->execute([$tahunAkademikId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                return $row;
            }
        }

        $fallback = $this->db->query("
            SELECT id, nama, tipe, tahun_akademik_id
            FROM rubrik
            WHERE tipe = 'sempro'
              AND deleted_at IS NULL
            ORDER BY created_at DESC
            LIMIT 1
        ");
        $row = $fallback ? $fallback->fetch(PDO::FETCH_ASSOC) : false;

        return $row ?: null;
    }

    private function fetchRubrikComponents(string $rubrikId): array
    {
        $stmt = $this->db->prepare('
            SELECT id, nama, bobot, max_nilai
            FROM komponen_penilaian
            WHERE rubrik_id = ?
              AND deleted_at IS NULL
            ORDER BY created_at ASC, nama ASC
        ');
        $stmt->execute([$rubrikId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return array_map(static function (array $row): array {
            $rawBobot = (float) ($row['bobot'] ?? 0);
            $effBobot = ($rawBobot > 0 && $rawBobot <= 1.0) ? round($rawBobot * 100.0, 2) : ($rawBobot > 0 ? round($rawBobot, 2) : 1.0);
            return [
                'id'              => (string) $row['id'],
                'nama'            => (string) $row['nama'],
                'bobot'           => $effBobot,
                'effective_bobot' => $effBobot,
                'max_nilai'       => 5,
                'max_weighted'    => round(5.0 * $effBobot, 2),
            ];
        }, $rows);
    }

    private function fetchSessionMembers(array $schedule, string $jadwalId, bool $isClosed): array
    {
        $sql = "
            SELECT m.id AS mahasiswa_id,
                   m.nama_lengkap,
                   m.nim,
                   p.nama_prodi,
                   ta.id AS tugas_akhir_id,
                   ta.status AS status_ta,
                   ta.tahun_akademik_id
            FROM mahasiswa m
            JOIN tugas_akhir ta ON ta.mahasiswa_id = m.id AND ta.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            WHERE m.deleted_at IS NULL
        ";

        if (!empty($schedule['kelompok_id'])) {
            $sql .= ' AND m.kelompok_id = ?';
            $params = [(string) $schedule['kelompok_id']];
        } else {
            $sql .= ' AND ta.id = ?';
            $params = [(string) $schedule['tugas_akhir_id']];
        }

        $sql .= ' ORDER BY m.nama_lengkap ASC, ta.created_at DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $byStudent = [];
        foreach ($rows as $row) {
            $mhsId = (string) $row['mahasiswa_id'];
            if (!isset($byStudent[$mhsId])) {
                $byStudent[$mhsId] = $row;
            }
        }

        if (empty($schedule['kelompok_id']) || count($byStudent) <= 1) {
            return array_values($byStudent);
        }

        $ownerTaId = (string) $schedule['tugas_akhir_id'];
        $taskIds = array_column($byStudent, 'tugas_akhir_id');

        if ($isClosed) {
            $snapshots = $this->getClosedSnapshotsByTask($jadwalId, $taskIds);
            return array_values(array_filter($byStudent, static function (array $member) use ($ownerTaId, $snapshots): bool {
                $taId = (string) $member['tugas_akhir_id'];
                return $taId === $ownerTaId || isset($snapshots[$taId]);
            }));
        }

        return array_values(array_filter($byStudent, static function (array $member) use ($ownerTaId): bool {
            $taId = (string) $member['tugas_akhir_id'];
            $status = (string) ($member['status_ta'] ?? '');
            return $taId === $ownerTaId || $status === 'seminar_proposal';
        }));
    }

    private function hasAnyScoresForSchedule(array $schedule, ?string $startedAt): bool
    {
        $sql = "
            SELECT 1
            FROM nilai_sempro ns
            JOIN penguji pg ON pg.id = ns.penguji_id AND pg.deleted_at IS NULL
            WHERE pg.tugas_akhir_id = ?
              AND pg.kategori = 'sempro'
              AND ns.deleted_at IS NULL
        ";
        $params = [(string) $schedule['tugas_akhir_id']];
        if ($startedAt !== null) {
            $sql .= ' AND COALESCE(ns.updated_at, ns.created_at) >= ?';
            $params[] = $startedAt;
        }
        $sql .= ' LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    private function hasLockedPostSemproStudent(array $memberRows): bool
    {
        foreach ($memberRows as $row) {
            $status = (string) ($row['status_ta'] ?? '');
            if (in_array($status, self::LOCKED_POST_SEMPRO_STATUSES, true)) {
                return true;
            }
        }

        return false;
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

        $actPlaceholders = implode(',', array_fill(0, count($activities), '?'));
        $taPlaceholders = implode(',', array_fill(0, count($validTaskIds), '?'));
        $stmt = $this->db->prepare("
            SELECT id, keterangan
            FROM log_tugas_akhir
            WHERE tipe = 'sempro'
              AND aktivitas IN ($actPlaceholders)
              AND tugas_akhir_id IN ($taPlaceholders)
        ");
        $stmt->execute(array_merge(array_values($activities), $validTaskIds));
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $idsToDelete = [];
        foreach ($rows as $row) {
            $decoded = $this->decodeJson((string) ($row['keterangan'] ?? ''));
            if ($this->dosenModel->payloadMatchesJadwalIds($decoded, $linkedJadwalIds)) {
                $idsToDelete[] = (string) $row['id'];
            }
        }

        if (!empty($idsToDelete)) {
            $delPlaceholders = implode(',', array_fill(0, count($idsToDelete), '?'));
            $delStmt = $this->db->prepare("DELETE FROM log_tugas_akhir WHERE id IN ($delPlaceholders)");
            $delStmt->execute($idsToDelete);
        }
    }

    /**
     * @return array{started_at: ?string, closed_at: ?string}
     */
    private function getSessionLogs(string $jadwalId, string $primaryTugasAkhirId): array
    {
        $linkedIds = $this->dosenModel->getLinkedJadwalIds($jadwalId);
        if (empty($linkedIds)) {
            return ['started_at' => null, 'closed_at' => null];
        }

        $placeholders = implode(', ', array_fill(0, count($linkedIds), '?'));
        $stmt = $this->db->prepare("
            SELECT MAX(session_started) AS started_at,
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
        $taskIds = array_values(array_unique(array_filter(array_map('strval', $taskIds), static fn (string $id): bool => Uuid::isValid($id))));
        if (empty($taskIds)) {
            return [];
        }

        $linkedIds = $this->dosenModel->getLinkedJadwalIds($jadwalId, $taskIds);
        $taPlaceholders = implode(', ', array_fill(0, count($taskIds), '?'));
        $jPlaceholders = implode(', ', array_fill(0, count($linkedIds), '?'));
        $stmt = $this->db->prepare("
            SELECT tugas_akhir_id, result_snapshot, session_closed
            FROM jadwal
            WHERE tugas_akhir_id IN ({$taPlaceholders})
              AND id IN ({$jPlaceholders})
              AND type = 'sempro'
              AND session_closed IS NOT NULL
              AND deleted_at IS NULL
            ORDER BY session_closed DESC
        ");
        $stmt->execute(array_merge($taskIds, $linkedIds));
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $snapshots = [];
        foreach ($rows as $row) {
            $taId = (string) $row['tugas_akhir_id'];
            if (isset($snapshots[$taId])) {
                continue;
            }
            $decoded = $this->decodeJson((string) ($row['result_snapshot'] ?? ''));
            if (empty($decoded)) {
                continue;
            }
            $decoded['closed_at'] = $decoded['closed_at'] ?? (string) $row['session_closed'];
            $snapshots[$taId] = $decoded;
        }

        return $snapshots;
    }

    private function findClosedResultLogId(string $tugasAkhirId, string $jadwalId): ?string
    {
        $linkedIds = $this->dosenModel->getLinkedJadwalIds($jadwalId);
        $stmt = $this->db->prepare("
            SELECT id, keterangan
            FROM log_tugas_akhir
            WHERE tugas_akhir_id = ?
              AND tipe = 'sempro'
              AND aktivitas IN (?, ?)
            ORDER BY created_at DESC
        ");
        $stmt->execute([$tugasAkhirId, self::EVENT_RESULT_ACCEPTED, self::EVENT_RESULT_REJECTED]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($rows as $row) {
            $decoded = $this->decodeJson((string) ($row['keterangan'] ?? ''));
            if ($this->dosenModel->payloadMatchesJadwalIds($decoded, $linkedIds)) {
                return (string) $row['id'];
            }
        }

        return null;
    }

    private function fetchActiveScoresForExaminer(string $pengujiId, ?string $startedAt): array
    {
        $sql = '
            SELECT id, komponen_penilaian_id, skor, skor_rata, catatan, created_at, updated_at
            FROM nilai_sempro
            WHERE penguji_id = ?
              AND deleted_at IS NULL
        ';
        $params = [$pengujiId];
        if ($startedAt !== null) {
            $sql .= ' AND COALESCE(updated_at, created_at) >= ?';
            $params[] = $startedAt;
        }
        $sql .= ' ORDER BY COALESCE(updated_at, created_at) DESC';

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

        $decoded = $this->decodeJson((string) $raw);
        if (isset($decoded['draft_note']) && is_array($decoded['draft_note'])) {
            return (string) ($decoded['draft_note']['catatan_revisi'] ?? '');
        }
        if (($decoded['event'] ?? '') === 'draft_note') {
            return (string) ($decoded['catatan_revisi'] ?? '');
        }

        return null;
    }

    private function insertDraftNoteLog(string $tugasAkhirId, string $userId, string $statusTa, string $jadwalId, string $note): void
    {
        $payload = json_encode([
            'event'          => 'draft_note',
            'jadwal_id'      => $jadwalId,
            'catatan_revisi' => $note,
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
        if ($taCtx && !empty($taCtx['mahasiswa_user_id'])) {
            $recipients[] = ['user_id' => $taCtx['mahasiswa_user_id'], 'role' => 'mahasiswa', 'url' => '/mahasiswa/sempro/hasil'];
        }
        if ($taCtx && !empty($taCtx['pembimbing_user_id'])) {
            $recipients[] = ['user_id' => $taCtx['pembimbing_user_id'], 'role' => 'dosen', 'url' => '/dosen/sempro/penilaian'];
        }
        LogTugasAkhirModel::notify(
            $this->db,
            $tugasAkhirId,
            $userId,
            'sempro',
            'Admin menyimpan draf catatan Seminar Proposal',
            $statusTa,
            $statusTa,
            $recipients,
            $payload
        );
    }

    private function softDeleteStaleScores(string $pengujiId): void
    {
        $stmt = $this->db->prepare('
            UPDATE nilai_sempro
            SET deleted_at = CURRENT_TIMESTAMP,
                updated_at = CURRENT_TIMESTAMP
            WHERE penguji_id = ?
              AND deleted_at IS NULL
        ');
        $stmt->execute([$pengujiId]);
    }

    private function countAcceptedSemproBimbingan(string $tugasAkhirId, string $tahunAkademikId): int
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM bimbingan
            WHERE tugas_akhir_id = ?
              AND tahun_akademik_id = ?
              AND tipe = 'sempro'
              AND status = 'diterima'
              AND deleted_at IS NULL
        ");
        $stmt->execute([$tugasAkhirId, $tahunAkademikId]);

        return (int) $stmt->fetchColumn();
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

    private function computeWeightedComponentScore(float $rawScore, array $component): float
    {
        return round($rawScore * $this->resolveEffectiveBobot($component), 2);
    }

    private function parseValidatedScore(string $raw, float $maxNilai, string $memberName, string $componentName): float
    {
        $normalized = str_replace(',', '.', $raw);
        if (!is_numeric($normalized)) {
            throw new RuntimeException("Skor komponen \"{$componentName}\" untuk {$memberName} harus berupa angka.");
        }

        $value = (float) $normalized;
        if (!is_finite($value) || $value < 1 || $value > 5 || floor($value) !== $value) {
            throw new RuntimeException(
                "Skor komponen \"{$componentName}\" untuk {$memberName} harus berupa pilihan skala 1 hingga 5."
            );
        }

        return round($value, 2);
    }

    private function isChairRole(string $peran): bool
    {
        return str_contains(strtolower(trim($peran)), 'ketua');
    }

    private function decodeJson(string $raw): array
    {
        if ($raw === '' || $raw[0] !== '{') {
            return [];
        }

        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    private function formatScoreNumber(float $value): string
    {
        if (abs($value - round($value)) < 0.0001) {
            return (string) (int) round($value);
        }

        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    private function formatLocationLabel(array $schedule): string
    {
        $jenis = strtolower((string) ($schedule['jenis_pelaksanaan'] ?? ''));
        $link = trim((string) ($schedule['lokasi_link'] ?? ''));
        $base = trim((string) ($schedule['gedung'] ?? '') . ' - ' . (string) ($schedule['ruangan'] ?? ''), ' -');

        if ($jenis === 'daring') {
            if ($base !== '' && $link !== '') {
                return $base . ' (Daring)';
            }
            return $link !== '' ? $link : ($base !== '' ? $base : 'Daring');
        }

        return $base !== '' ? $base : '-';
    }

    private function formatAcademicYear(?int $tahun, ?string $semester): string
    {
        if ($tahun === null || $tahun <= 0) {
            return '-';
        }

        $next = $tahun + 1;
        $sem = $semester !== null && trim($semester) !== '' ? ' · ' . ucfirst(strtolower(trim($semester))) : '';

        return "{$tahun}/{$next}{$sem}";
    }

    private function formatDosenName(?string $name, ?string $prefix, ?string $suffix): string
    {
        if ($name === null || trim($name) === '') {
            return '-';
        }

        return trim(
            (($prefix !== null && trim($prefix) !== '') ? trim($prefix) . ' ' : '')
            . trim($name)
            . (($suffix !== null && trim($suffix) !== '') ? ', ' . trim($suffix) : '')
        );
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
            $weightedVal = $this->computeWeightedComponentScore($val, $comp);
            $entries[$compId] = [
                'skor'      => $val,
                'skor_rata' => $weightedVal,
            ];
        }

        if (empty($entries)) {
            $this->softDeleteStaleScores($pengujiId);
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
                SET deleted_at = CURRENT_TIMESTAMP,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id IN ($ph)
                  AND deleted_at IS NULL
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
                $updStmt->execute([
                    $entry['skor'],
                    $entry['skor_rata'],
                    $normalizedNote,
                    (string) $keepRow['id'],
                ]);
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
}
