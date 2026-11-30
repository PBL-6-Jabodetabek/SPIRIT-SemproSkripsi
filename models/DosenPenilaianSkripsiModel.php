<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AuditTrailModel.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class DosenPenilaianSkripsiModel
{
    public const TIMEZONE = 'Asia/Jakarta';
    public const NON_CHAIR_VIEW_DELAY_SECONDS = 10;

    public const EVENT_SESSION_STARTED = 'Mulai Sesi Sidang Skripsi';
    public const EVENT_RESULT_ACCEPTED = 'Hasil Sidang Skripsi: Diterima';
    public const EVENT_RESULT_REJECTED = 'Hasil Sidang Skripsi: Tidak Diterima';
    public const EVENT_DRAFT_NOTE = 'Draft Catatan Revisi Skripsi';

    private const LOCKED_POST_SKRIPSI_STATUSES = [
        'lulus',
        'tidak_lulus',
    ];

    private PDO $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function dosenIdForUser(string $userId): ?string
    {
        if (!Uuid::isValid($userId)) {
            return null;
        }

        $stmt = $this->db->prepare('SELECT id FROM dosen WHERE user_id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$userId]);
        $id = $stmt->fetchColumn();

        return $id ? (string) $id : null;
    }

    public function mahasiswaIdForUser(string $userId): ?string
    {
        if (!Uuid::isValid($userId)) {
            return null;
        }

        $stmt = $this->db->prepare('SELECT id FROM mahasiswa WHERE user_id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$userId]);
        $id = $stmt->fetchColumn();

        return $id ? (string) $id : null;
    }

    /**
     * Ambil seluruh data sesi penilaian sidang skripsi untuk halaman form penilaian dosen penguji.
     * Mengembalikan null jika jadwal tidak ditemukan, atau ['authorized' => false] jika dosen bukan penguji.
     */
    public function getGradingSession(string $jadwalId, string $dosenId): ?array
    {
        if (!Uuid::isValid($jadwalId) || !Uuid::isValid($dosenId)) {
            return null;
        }

        $schedule = $this->fetchSchedule($jadwalId);
        if ($schedule === null) {
            return null;
        }

        $examiners = $this->fetchExaminers((string) $schedule['tugas_akhir_id']);
        $currentExaminer = null;
        $chairExaminer = null;

        foreach ($examiners as $examiner) {
            if ((string) $examiner['dosen_id'] === $dosenId) {
                $currentExaminer = $examiner;
            }
            if ($chairExaminer === null && $this->isChairRole((string) ($examiner['peran'] ?? ''))) {
                $chairExaminer = $examiner;
            }
        }

        if ($currentExaminer === null) {
            return ['authorized' => false];
        }

        $isChair = $this->isChairRole((string) ($currentExaminer['peran'] ?? ''));
        $chairDosenId = $chairExaminer !== null ? (string) $chairExaminer['dosen_id'] : null;

        $timezone = new DateTimeZone(self::TIMEZONE);
        $now = new DateTimeImmutable('now', $timezone);
        $nowTs = $now->getTimestamp();

        $sessionLogs = $this->getSessionLogs($jadwalId, (string) $schedule['tugas_akhir_id']);
        $startedAt = $sessionLogs['started_at'];
        $closedAt = $sessionLogs['closed_at'];
        $isClosed = $closedAt !== null;
        $isStarted = $startedAt !== null || $isClosed;

        $jadwalActive = $this->toBool($schedule['jadwal_aktif'] ?? false);
        $scheduledStart = DateTimeImmutable::createFromFormat(
            '!Y-m-d H:i',
            (string) $schedule['tanggal'] . ' ' . (string) $schedule['waktu_mulai'],
            $timezone
        );
        $timeReached = $scheduledStart instanceof DateTimeImmutable && $now >= $scheduledStart;
        $canStart = $isChair && $jadwalActive && !$isStarted && !$isClosed && $timeReached;

        $rubrik = $this->fetchSkripsiRubrik((string) $schedule['tahun_akademik_id']);
        $components = $rubrik !== null ? $this->fetchRubrikComponents((string) $rubrik['id']) : [];

        $maxScore = 0.0;
        foreach ($components as $component) {
            $maxScore += (float) $component['max_nilai'];
        }

        $minSkripsiRaw = $schedule['min_skripsi'] ?? null;
        $minimumConfigured = $minSkripsiRaw !== null && $minSkripsiRaw !== '';
        $minimumScore = $minimumConfigured
            ? (float) $minSkripsiRaw
            : ($maxScore > 0 ? round($maxScore * 0.8, 2) : 0.0);

        $memberRows = $this->fetchSessionMembers($schedule, $jadwalId, $isClosed);
        $closedSnapshots = $isClosed ? $this->getClosedSnapshotsByTask($jadwalId, array_column($memberRows, 'tugas_akhir_id')) : [];

        $delayPending = false;
        $delayRemainingSeconds = 0;

        $members = [];
        foreach ($memberRows as $memberRow) {
            $memberTaId = (string) $memberRow['tugas_akhir_id'];
            $memberTahunId = (string) ($memberRow['tahun_akademik_id'] ?: $schedule['tahun_akademik_id']);
            $snapshot = $closedSnapshots[$memberTaId] ?? null;

            $bimbinganSebelum = $snapshot !== null && isset($snapshot['bimbingan_sebelum'])
                ? (int) $snapshot['bimbingan_sebelum']
                : $this->countAcceptedSkripsiBimbingan($memberTaId, $memberTahunId);

            $scores = [];
            $hiddenScoreComponents = [];
            $revision = '';
            $revisionHiddenByDelay = false;
            $statusHasil = null;
            $keputusanFinal = null;
            $minBimbinganBaru = null;

            if ($snapshot !== null) {
                if (isset($snapshot['scores']) && is_array($snapshot['scores'])) {
                    foreach ($snapshot['scores'] as $compId => $scoreInfo) {
                        $scores[(string) $compId] = isset($scoreInfo['skor']) ? (string) $scoreInfo['skor'] : (string) $scoreInfo;
                    }
                }
                $revision = (string) ($snapshot['catatan_revisi'] ?? '');
                $statusHasil = (string) ($snapshot['status'] ?? '');
                $keputusanFinal = isset($snapshot['keputusan_final']) ? (string) $snapshot['keputusan_final'] : null;
                if (isset($snapshot['min_bimbingan_baru'])) {
                    $minBimbinganBaru = (int) $snapshot['min_bimbingan_baru'];
                }
            } else {
                $scoreRows = $this->fetchScoresForMember($memberTaId, $chairDosenId);
                $latestNote = '';
                $latestNoteAge = null;

                foreach ($scoreRows as $row) {
                    $compId = (string) $row['komponen_penilaian_id'];
                    $scoreAge = isset($row['updated_at'])
                        ? ($nowTs - (new DateTimeImmutable((string) $row['updated_at'], $timezone))->getTimestamp())
                        : 0;

                    $scoreDelayed = !$isChair
                        && !$isClosed
                        && $scoreAge < self::NON_CHAIR_VIEW_DELAY_SECONDS;

                    if ($scoreDelayed) {
                        $delayPending = true;
                        $remaining = max(1, self::NON_CHAIR_VIEW_DELAY_SECONDS - max(0, $scoreAge));
                        if ($remaining > $delayRemainingSeconds) {
                            $delayRemainingSeconds = $remaining;
                        }
                        $hiddenScoreComponents[] = $compId;
                    } else {
                        $scores[$compId] = (string) $row['skor'];
                    }

                    if (!empty($row['catatan'])) {
                        $latestNote = (string) $row['catatan'];
                        $latestNoteAge = $scoreAge;
                    }
                }

                if ($latestNote === '') {
                    $draftNoteRow = $this->fetchLatestDraftNote($memberTaId, $jadwalId);
                    if ($draftNoteRow !== null) {
                        $latestNote = $draftNoteRow['note'];
                        $latestNoteAge = $draftNoteRow['age_seconds'];
                    }
                }

                if ($latestNote !== '') {
                    $noteDelayed = !$isChair
                        && $latestNoteAge !== null
                        && $latestNoteAge < self::NON_CHAIR_VIEW_DELAY_SECONDS;
                    if ($noteDelayed) {
                        $delayPending = true;
                        $remaining = max(1, self::NON_CHAIR_VIEW_DELAY_SECONDS - max(0, $latestNoteAge));
                        if ($remaining > $delayRemainingSeconds) {
                            $delayRemainingSeconds = $remaining;
                        }
                        $revisionHiddenByDelay = true;
                    } else {
                        $revision = $latestNote;
                    }
                }
            }

            $totalScore = 0.0;
            $filledCount = 0;
            foreach ($components as $component) {
                $compId = (string) $component['id'];
                if (isset($scores[$compId]) && $scores[$compId] !== '') {
                    $totalScore += (float) $scores[$compId];
                    $filledCount++;
                }
            }

            $allFilled = count($components) > 0 && $filledCount === count($components);
            if ($statusHasil === null && $isClosed && $allFilled && !$delayPending) {
                $statusHasil = $totalScore >= $minimumScore ? 'Diterima' : 'Tidak Diterima';
                if ($statusHasil === 'Tidak Diterima') {
                    $minBimbinganBaru = $bimbinganSebelum + 1;
                }
            }

            $members[] = [
                'mahasiswa_id'             => (string) $memberRow['mahasiswa_id'],
                'tugas_akhir_id'           => $memberTaId,
                'name'                     => (string) $memberRow['nama_lengkap'],
                'nim'                      => (string) $memberRow['nim'],
                'class'                    => (string) ($memberRow['kelas'] ?? '-'),
                'prodi'                    => (string) ($memberRow['nama_prodi'] ?? '-'),
                'status_ta'                => (string) ($memberRow['status_ta'] ?? ''),
                'bimbingan_sebelum'        => $bimbinganSebelum,
                'min_bimbingan_baru'       => $minBimbinganBaru ?? ($bimbinganSebelum + 1),
                'scores'                   => $scores,
                'hidden_score_components'  => $hiddenScoreComponents,
                'revision'                 => $revision,
                'revision_hidden_by_delay' => $revisionHiddenByDelay,
                'total_score'              => $totalScore,
                'filled_count'             => $filledCount,
                'component_count'          => count($components),
                'all_filled'               => $allFilled,
                'meets_minimum'            => $allFilled && $totalScore >= $minimumScore,
                'status_hasil'             => $statusHasil,
                'keputusan_final'          => $keputusanFinal,
            ];
        }

        $lokasiLabel = $this->formatLocationLabel($schedule);
        $academicYearLabel = $this->formatAcademicYear(
            isset($schedule['tahun_akademik_tahun']) ? (int) $schedule['tahun_akademik_tahun'] : null,
            $schedule['tahun_akademik_semester'] ?? null
        );

        return [
            'authorized' => true,
            'session' => [
                'id'                 => (string) $schedule['jadwal_id'],
                'tugas_akhir_id'     => (string) $schedule['tugas_akhir_id'],
                'tahun_akademik_id'  => (string) $schedule['tahun_akademik_id'],
                'date'               => (string) $schedule['tanggal'],
                'start'              => (string) $schedule['waktu_mulai'],
                'end'                => (string) $schedule['waktu_selesai'],
                'room'               => $lokasiLabel,
                'jenis_pelaksanaan'  => strtolower((string) ($schedule['jenis_pelaksanaan'] ?? '')),
                'link'               => (string) ($schedule['lokasi_link'] ?? ''),
                'title'              => (string) ($schedule['judul'] ?? '-'),
                'pembimbing'         => $this->formatDosenName(
                    $schedule['pembimbing_nama'] ?? null,
                    $schedule['pembimbing_gelar_depan'] ?? null,
                    $schedule['pembimbing_gelar_belakang'] ?? null
                ),
                'academic_year'      => $academicYearLabel,
                'rubrik_id'          => $rubrik['id'] ?? null,
                'rubrik_nama'        => $rubrik['nama'] ?? null,
                'minimum_score'      => $minimumScore,
                'minimum_configured' => $minimumConfigured,
                'max_score'          => $maxScore,
                'members'            => $members,
                'examiners'          => array_map(function (array $ex): array {
                    return [
                        'dosen_id' => (string) $ex['dosen_id'],
                        'nama'     => $this->formatDosenName($ex['nama_lengkap'] ?? null, $ex['gelar_depan'] ?? null, $ex['gelar_belakang'] ?? null),
                        'peran'    => (string) ($ex['peran'] ?? 'Penguji'),
                        'is_chair' => $this->isChairRole((string) ($ex['peran'] ?? '')),
                    ];
                }, $examiners),
            ],
            'components'            => $components,
            'isChair'               => $isChair,
            'examinerRoleLabel'     => (string) ($currentExaminer['peran'] ?? ($isChair ? 'Ketua Penguji' : 'Anggota Penguji')),
            'isStarted'             => $isStarted,
            'isClosed'              => $isClosed,
            'canStart'              => $canStart,
            'timeReached'           => $timeReached,
            'viewDelaySeconds'      => self::NON_CHAIR_VIEW_DELAY_SECONDS,
            'delayPending'          => $delayPending,
            'delayRemainingSeconds' => $delayRemainingSeconds,
        ];
    }

    /**
     * Memulai sesi sidang skripsi.
     * Khusus dilakukan oleh Ketua Penguji saat jadwal aktif dan sudah mencapai waktu_mulai.
     */
    public function startSession(string $jadwalId, string $dosenId, string $userId): void
    {
        if (!Uuid::isValid($jadwalId) || !Uuid::isValid($dosenId) || !Uuid::isValid($userId)) {
            throw new RuntimeException('Data tidak valid untuk memulai sesi sidang skripsi.');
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

            $this->assertChairExaminer((string) $schedule['tugas_akhir_id'], $dosenId);

            if (!$this->toBool($schedule['jadwal_aktif'] ?? false)) {
                throw new RuntimeException('Jadwal sidang skripsi tidak aktif.');
            }

            $timezone = new DateTimeZone(self::TIMEZONE);
            $scheduledStart = DateTimeImmutable::createFromFormat(
                '!Y-m-d H:i',
                (string) $schedule['tanggal'] . ' ' . (string) $schedule['waktu_mulai'],
                $timezone
            );
            $now = new DateTimeImmutable('now', $timezone);

            if ($scheduledStart instanceof DateTimeImmutable && $now < $scheduledStart) {
                throw new RuntimeException('Sesi sidang skripsi belum dapat dimulai sebelum waktu mulai jadwal (' . $schedule['waktu_mulai'] . ' WIB).');
            }

            $logs = $this->getSessionLogs($jadwalId, (string) $schedule['tugas_akhir_id']);
            if ($logs['closed_at'] !== null) {
                throw new RuntimeException('Sesi sidang skripsi sudah pernah ditutup.');
            }
            if ($logs['started_at'] !== null) {
                if (!$hasOuterTx) {
                    $this->db->commit();
                }
                return;
            }

            $memberRows = $this->fetchSessionMembers($schedule, $jadwalId, false);
            $examiners = $this->fetchExaminers((string) $schedule['tugas_akhir_id']);

            foreach ($memberRows as $member) {
                $mTaId = (string) $member['tugas_akhir_id'];
                $chairPengujiId = $this->syncExaminersForMember($mTaId, $examiners, $dosenId);
                $this->softDeleteStaleScores($chairPengujiId);
            }

            $stmt = $this->db->prepare("
                INSERT INTO log_tugas_akhir (
                    id, tugas_akhir_id, user_id, tipe, aktivitas,
                    status_lama, status_baru, keterangan, created_at
                ) VALUES (?, ?, ?, 'skripsi', ?, ?, ?, ?, CURRENT_TIMESTAMP)
            ");

            foreach ($memberRows as $member) {
                $mTaId = (string) $member['tugas_akhir_id'];
                $stmt->execute([
                    Uuid::uuid4()->toString(),
                    $mTaId,
                    $userId,
                    self::EVENT_SESSION_STARTED,
                    (string) $member['status_ta'],
                    (string) $member['status_ta'],
                    json_encode([
                        'event'               => 'session_started',
                        'jadwal_id'           => $jadwalId,
                        'started_by_dosen_id' => $dosenId,
                        'started_at'          => $now->format('Y-m-d H:i:sP'),
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ]);
            }

            AuditTrailModel::log('INSERT', 'jadwal', [
                'jadwal_id' => $jadwalId,
                'action'    => 'start_session',
            ], [], $userId, $this->db);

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

    /**
     * Menyimpan draft nilai & catatan revisi oleh Ketua Penguji.
     */
    public function saveDraftScores(
        string $jadwalId,
        string $dosenId,
        string $userId,
        array $scoresInput,
        array $revisionsInput
    ): void {
        if (!Uuid::isValid($jadwalId) || !Uuid::isValid($dosenId) || !Uuid::isValid($userId)) {
            throw new RuntimeException('Data penilaian tidak valid.');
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

            $this->assertChairExaminer((string) $schedule['tugas_akhir_id'], $dosenId);

            $logs = $this->getSessionLogs($jadwalId, (string) $schedule['tugas_akhir_id']);
            if ($logs['closed_at'] !== null || !$this->toBool($schedule['jadwal_aktif'] ?? false)) {
                throw new RuntimeException('Sesi sidang skripsi sudah ditutup sehingga penilaian tidak dapat diubah.');
            }
            if ($logs['started_at'] === null) {
                throw new RuntimeException('Sesi sidang skripsi belum dimulai. Mulai sesi terlebih dahulu sebelum mengisi penilaian.');
            }

            $rubrik = $this->fetchSkripsiRubrik((string) $schedule['tahun_akademik_id']);
            $components = $rubrik !== null ? $this->fetchRubrikComponents((string) $rubrik['id']) : [];
            if (empty($components)) {
                throw new RuntimeException('Rubrik penilaian sidang skripsi belum tersedia atau belum memiliki komponen. Silakan hubungi Admin untuk memperbaiki rubrik penilaian.');
            }

            $memberRows = $this->fetchSessionMembers($schedule, $jadwalId, false);
            $examiners = $this->fetchExaminers((string) $schedule['tugas_akhir_id']);

            $savedSummary = [];
            foreach ($memberRows as $memberRow) {
                $memberTaId = (string) $memberRow['tugas_akhir_id'];
                $memberName = (string) $memberRow['nama_lengkap'];
                $chairPengujiId = $this->syncExaminersForMember($memberTaId, $examiners, $dosenId);

                $memberScores = is_array($scoresInput[$memberTaId] ?? null) ? $scoresInput[$memberTaId] : [];
                $revisionNote = trim((string) ($revisionsInput[$memberTaId] ?? ''));

                $filledCount = 0;
                foreach ($components as $component) {
                    $compId = (string) $component['id'];
                    $maxNilai = (float) $component['max_nilai'];
                    $raw = isset($memberScores[$compId]) ? trim((string) $memberScores[$compId]) : '';

                    if ($raw === '') {
                        $this->softDeleteScoreRow($chairPengujiId, $compId);
                        continue;
                    }

                    $scoreValue = $this->parseValidatedScore($raw, $maxNilai, $memberName, (string) $component['nama']);
                    $this->upsertScoreRow($chairPengujiId, $compId, $scoreValue, $revisionNote);
                    $filledCount++;
                }

                if ($filledCount === 0 && $revisionNote !== '') {
                    $latestDraftNote = $this->fetchLatestDraftNote($memberTaId, $jadwalId);
                    if ($latestDraftNote === null || $latestDraftNote['note'] !== $revisionNote) {
                        $this->insertDraftNoteLog($memberTaId, $userId, (string) $memberRow['status_ta'], $jadwalId, $revisionNote);
                    }
                }

                $savedSummary[$memberTaId] = [
                    'filled_components' => $filledCount,
                    'has_revision'      => $revisionNote !== '',
                ];
            }

            AuditTrailModel::log('UPDATE', 'nilai_skripsi', [
                'jadwal_id' => $jadwalId,
                'mode'      => 'draft',
                'members'   => $savedSummary,
            ], [], $userId, $this->db);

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

    /**
     * Menutup sesi sidang skripsi, menyimpan seluruh nilai final & catatan revisi,
     * menentukan status Diterima/Tidak Diterima berdasarkan nilai minimum min_skripsi,
     * memperbarui status tugas akhir (Lulus -> revisi_skripsi, Tidak Lulus -> bimbingan_skripsi),
     * dan mengirimkan hasil langsung ke mahasiswa.
     */
    public function closeSession(
        string $jadwalId,
        string $dosenId,
        string $userId,
        array $scoresInput,
        array $revisionsInput,
        array $decisionsInput = []
    ): array {
        if (!Uuid::isValid($jadwalId) || !Uuid::isValid($dosenId) || !Uuid::isValid($userId)) {
            throw new RuntimeException('Data penilaian tidak valid.');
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

            $this->assertChairExaminer((string) $schedule['tugas_akhir_id'], $dosenId);

            $logs = $this->getSessionLogs($jadwalId, (string) $schedule['tugas_akhir_id']);
            if ($logs['closed_at'] !== null || !$this->toBool($schedule['jadwal_aktif'] ?? false)) {
                throw new RuntimeException('Sesi sidang skripsi sudah ditutup sebelumnya.');
            }
            if ($logs['started_at'] === null) {
                throw new RuntimeException('Sesi sidang skripsi belum dimulai.');
            }

            $rubrik = $this->fetchSkripsiRubrik((string) $schedule['tahun_akademik_id']);
            $components = $rubrik !== null ? $this->fetchRubrikComponents((string) $rubrik['id']) : [];
            if (empty($components)) {
                throw new RuntimeException('Rubrik penilaian sidang skripsi belum memiliki komponen penilaian. Silakan hubungi Admin untuk memperbaiki rubrik penilaian.');
            }

            $maxScore = 0.0;
            foreach ($components as $component) {
                $maxScore += (float) $component['max_nilai'];
            }

            $minSkripsiRaw = $schedule['min_skripsi'] ?? null;
            $minimumScore = ($minSkripsiRaw !== null && $minSkripsiRaw !== '')
                ? (float) $minSkripsiRaw
                : round($maxScore * 0.8, 2);

            $memberRows = $this->fetchSessionMembers($schedule, $jadwalId, false);
            if (empty($memberRows)) {
                throw new RuntimeException('Tidak ada mahasiswa terdaftar pada sesi sidang skripsi ini.');
            }

            $linkedJadwalIds = $this->getLinkedJadwalIds($jadwalId, array_column($memberRows, 'tugas_akhir_id'), $schedule);

            $examiners = $this->fetchExaminers((string) $schedule['tugas_akhir_id']);
            $timezone = new DateTimeZone(self::TIMEZONE);
            $closedAtIso = (new DateTimeImmutable('now', $timezone))->format('Y-m-d H:i:sP');

            // Validasi terlebih dahulu seluruh nilai setiap mahasiswa
            $validatedByMember = [];
            foreach ($memberRows as $memberRow) {
                $memberTaId = (string) $memberRow['tugas_akhir_id'];
                $memberName = (string) $memberRow['nama_lengkap'];
                $memberScores = is_array($scoresInput[$memberTaId] ?? null) ? $scoresInput[$memberTaId] : [];
                $revisionNote = trim((string) ($revisionsInput[$memberTaId] ?? ''));
                $rawDecision = isset($decisionsInput[$memberTaId]) ? trim((string) $decisionsInput[$memberTaId]) : '';
                if (!empty($decisionsInput) && $rawDecision === '') {
                    throw new RuntimeException(
                        "Keputusan sidang untuk mahasiswa {$memberName} wajib dipilih sebelum menutup sesi."
                    );
                }
                if ($rawDecision !== '' && !in_array($rawDecision, ['Lulus', 'Lulus dengan Revisi', 'Tidak Lulus'], true)) {
                    throw new RuntimeException("Keputusan sidang untuk mahasiswa {$memberName} tidak valid.");
                }

                $parsedScores = [];
                $totalScore = 0.0;

                foreach ($components as $component) {
                    $compId = (string) $component['id'];
                    $maxNilai = (float) $component['max_nilai'];
                    $raw = isset($memberScores[$compId]) ? trim((string) $memberScores[$compId]) : '';

                    if ($raw === '') {
                        throw new RuntimeException(
                            "Nilai komponen \"{$component['nama']}\" untuk mahasiswa {$memberName} wajib diisi sebelum menutup sesi."
                        );
                    }

                    $scoreValue = $this->parseValidatedScore($raw, $maxNilai, $memberName, (string) $component['nama']);
                    $parsedScores[$compId] = [
                        'nama'          => (string) $component['nama'],
                        'parameter_uji' => $component['parameter_uji'] ?? null,
                        'skor'          => $scoreValue,
                        'max_nilai'     => (int) $component['max_nilai'],
                    ];
                    $totalScore += $scoreValue;
                }

                $validatedByMember[$memberTaId] = [
                    'row'           => $memberRow,
                    'scores'        => $parsedScores,
                    'total_score'   => round($totalScore, 2),
                    'revision_note' => $revisionNote,
                    'decision'      => $rawDecision,
                ];
            }

            $lockTaStmt = $this->db->prepare('SELECT id, status, tahun_akademik_id FROM tugas_akhir WHERE id = ? AND deleted_at IS NULL FOR UPDATE');
            $updateTaStmt = $this->db->prepare('UPDATE tugas_akhir SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
            $insertLogStmt = $this->db->prepare("
                INSERT INTO log_tugas_akhir (
                    id, tugas_akhir_id, user_id, tipe, aktivitas,
                    status_lama, status_baru, keterangan, created_at
                ) VALUES (?, ?, ?, 'skripsi', ?, ?, ?, ?, CURRENT_TIMESTAMP)
            ");

            $resultsSummary = [];
            foreach ($validatedByMember as $memberTaId => $item) {
                $memberRow = $item['row'];
                $lockTaStmt->execute([$memberTaId]);
                $lockedTa = $lockTaStmt->fetch(PDO::FETCH_ASSOC);
                if (!$lockedTa) {
                    continue;
                }

                $oldStatus = (string) $lockedTa['status'];
                if (in_array($oldStatus, self::LOCKED_POST_SKRIPSI_STATUSES, true)) {
                    throw new RuntimeException('Penilaian tidak dapat difinalisasi karena salah satu mahasiswa sudah berstatus lulus atau tidak lulus.');
                }
                if ($oldStatus !== 'sidang_skripsi') {
                    throw new RuntimeException("Status tugas akhir mahasiswa ({$oldStatus}) tidak berada pada tahap sidang_skripsi.");
                }
                $memberTahunId = (string) ($lockedTa['tahun_akademik_id'] ?: $schedule['tahun_akademik_id']);
                $chairPengujiId = $this->syncExaminersForMember($memberTaId, $examiners, $dosenId);

                foreach ($item['scores'] as $compId => $compScore) {
                    $this->upsertScoreRow($chairPengujiId, $compId, (float) $compScore['skor'], $item['revision_note']);
                }

                $totalScore = (float) $item['total_score'];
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
                    $accepted = $totalScore >= $minimumScore;
                    $statusLabel = $accepted ? 'Diterima' : 'Tidak Diterima';
                    // Jika diterima -> revisi_skripsi. Jika ditolak -> bimbingan_skripsi (kembali bimbingan)
                    $newStatus = $accepted ? 'revisi_skripsi' : 'bimbingan_skripsi';
                    $keputusanFinal = $accepted ? 'Lulus dengan Revisi' : 'Tidak Lulus';
                }
                $bimbinganSebelum = $this->countAcceptedSkripsiBimbingan($memberTaId, $memberTahunId);
                $minBimbinganBaru = $accepted ? null : ($bimbinganSebelum + 1);

                $updateTaStmt->execute([$newStatus, $memberTaId]);

                $snapshotPayload = json_encode([
                    'event'              => 'session_closed',
                    'jadwal_id'          => $jadwalId,
                    'jadwal_ids'         => $linkedJadwalIds,
                    'status'             => $statusLabel,
                    'keputusan_final'    => $keputusanFinal,
                    'total_score'        => $totalScore,
                    'minimum_score'      => $minimumScore,
                    'max_score'          => $maxScore,
                    'bimbingan_sebelum'  => $bimbinganSebelum,
                    'min_bimbingan_baru' => $minBimbinganBaru,
                    'catatan_revisi'     => $item['revision_note'],
                    'scores'             => $item['scores'],
                    'closed_by_dosen_id' => $dosenId,
                    'closed_at'          => $closedAtIso,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                $insertLogStmt->execute([
                    Uuid::uuid4()->toString(),
                    $memberTaId,
                    $userId,
                    $accepted ? self::EVENT_RESULT_ACCEPTED : self::EVENT_RESULT_REJECTED,
                    $oldStatus,
                    $newStatus,
                    $snapshotPayload,
                ]);

                AuditTrailModel::log('UPDATE', 'tugas_akhir', [
                    'id'                 => $memberTaId,
                    'status'             => $newStatus,
                    'hasil_skripsi'      => $statusLabel,
                    'total_nilai'        => $totalScore,
                    'min_bimbingan_baru' => $minBimbinganBaru,
                ], [
                    'id'     => $memberTaId,
                    'status' => $oldStatus,
                ], $userId, $this->db);

                $resultsSummary[$memberTaId] = [
                    'nama'         => (string) $memberRow['nama_lengkap'],
                    'nim'          => (string) $memberRow['nim'],
                    'status'       => $statusLabel,
                    'total_score'  => $totalScore,
                    'new_status'   => $newStatus,
                ];
            }

            // Tandai jadwal dan jadwal anggota kelompok terkait selesai (status = false agar sesi terkunci)
            $closePlaceholders = implode(',', array_fill(0, count($linkedJadwalIds), '?'));
            $updateJadwalStmt = $this->db->prepare("UPDATE jadwal SET status = FALSE, updated_at = CURRENT_TIMESTAMP WHERE id IN ($closePlaceholders)");
            $updateJadwalStmt->execute($linkedJadwalIds);

            AuditTrailModel::log('UPDATE', 'jadwal', [
                'id'          => $jadwalId,
                'status'      => false,
                'action'      => 'close_session',
                'results'     => $resultsSummary,
            ], [
                'id'     => $jadwalId,
                'status' => $schedule['jadwal_aktif'],
            ], $userId, $this->db);

            if (!$hasOuterTx) {
                $this->db->commit();
            }

            return [
                'success'         => true,
                'results'         => $resultsSummary,
                'minimum_score'   => $minimumScore,
                'max_score'       => $maxScore,
            ];
        } catch (Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Ambil hasil sidang skripsi untuk mahasiswa.
     */
    public function getStudentSkripsiResult(string $mahasiswaId, ?string $selectedMemberId = null): ?array
    {
        if (!Uuid::isValid($mahasiswaId)) {
            return null;
        }

        $mhsStmt = $this->db->prepare("
            SELECT m.id AS mahasiswa_id, m.nama_lengkap, m.nim, m.kelas, m.kelompok_id,
                   ta.id AS tugas_akhir_id, ta.judul, ta.tahun_akademik_id, ta.status AS status_ta,
                   tak.tahun AS tahun_akademik_tahun, tak.semester AS tahun_akademik_semester,
                   tak.min_skripsi
            FROM mahasiswa m
            JOIN tugas_akhir ta ON ta.mahasiswa_id = m.id AND ta.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = ta.tahun_akademik_id AND tak.deleted_at IS NULL
            WHERE m.id = ? AND m.deleted_at IS NULL
            ORDER BY ta.created_at DESC
            LIMIT 1
        ");
        $mhsStmt->execute([$mahasiswaId]);
        $student = $mhsStmt->fetch(PDO::FETCH_ASSOC);
        if (!$student) {
            return null;
        }

        $jadwalStmt = $this->db->prepare("
            SELECT j.id AS jadwal_id, j.tugas_akhir_id, j.status AS jadwal_aktif,
                   j.tanggal, j.waktu_mulai, j.waktu_selesai, j.tahun_akademik_id,
                   l.gedung, l.ruangan, l.jenis_pelaksanaan, l.link AS lokasi_link,
                   ta.judul,
                   tak.tahun AS tahun_akademik_tahun, tak.semester AS tahun_akademik_semester, tak.min_skripsi
            FROM jadwal j
            JOIN tugas_akhir ta ON ta.id = j.tugas_akhir_id AND ta.deleted_at IS NULL
            LEFT JOIN mahasiswa m_owner ON m_owner.id = ta.mahasiswa_id AND m_owner.deleted_at IS NULL
            LEFT JOIN lokasi l ON l.id = j.lokasi_id AND l.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = j.tahun_akademik_id AND tak.deleted_at IS NULL
            WHERE j.deleted_at IS NULL
              AND j.type = 'skripsi'
              AND (
                  j.tugas_akhir_id = ?
                  OR (?::uuid IS NOT NULL AND m_owner.kelompok_id = ?::uuid)
              )
            ORDER BY j.tanggal DESC, j.waktu_mulai DESC, j.created_at DESC
            LIMIT 1
        ");
        $kelompokId = !empty($student['kelompok_id']) ? (string) $student['kelompok_id'] : null;
        $jadwalStmt->execute([(string) $student['tugas_akhir_id'], $kelompokId, $kelompokId]);
        $schedule = $jadwalStmt->fetch(PDO::FETCH_ASSOC);

        if (!$schedule) {
            return null;
        }

        $jadwalId = (string) $schedule['jadwal_id'];
        $logs = $this->getSessionLogs($jadwalId, (string) $schedule['tugas_akhir_id']);
        $sessionClosed = $logs['closed_at'] !== null;

        $examiners = $this->fetchExaminers((string) $schedule['tugas_akhir_id']);
        $chairName = '-';
        foreach ($examiners as $ex) {
            if ($this->isChairRole((string) ($ex['peran'] ?? ''))) {
                $chairName = $this->formatDosenName($ex['nama_lengkap'] ?? null, $ex['gelar_depan'] ?? null, $ex['gelar_belakang'] ?? null);
                break;
            }
        }

        $memberRows = $this->fetchSessionMembers($schedule + [
            'mahasiswa_id' => $student['mahasiswa_id'],
            'kelompok_id'  => $kelompokId,
        ], $jadwalId, $sessionClosed);

        $closedSnapshots = $sessionClosed
            ? $this->getClosedSnapshotsByTask($jadwalId, array_column($memberRows, 'tugas_akhir_id'))
            : [];

        $rubrik = $this->fetchSkripsiRubrik((string) $schedule['tahun_akademik_id']);
        $components = $rubrik !== null ? $this->fetchRubrikComponents((string) $rubrik['id']) : [];
        $maxScore = 0.0;
        foreach ($components as $comp) {
            $maxScore += (float) $comp['max_nilai'];
        }
        $minSkripsi = ($schedule['min_skripsi'] !== null && $schedule['min_skripsi'] !== '')
            ? (float) $schedule['min_skripsi']
            : ($maxScore > 0 ? round($maxScore * 0.8, 2) : 0.0);

        $members = [];
        foreach ($memberRows as $index => $memberRow) {
            $mTaId = (string) $memberRow['tugas_akhir_id'];
            $mId = (string) $memberRow['mahasiswa_id'];
            $snap = $closedSnapshots[$mTaId] ?? null;

            $bimbinganSebelum = $snap !== null && isset($snap['bimbingan_sebelum'])
                ? (int) $snap['bimbingan_sebelum']
                : $this->countAcceptedSkripsiBimbingan($mTaId, (string) ($memberRow['tahun_akademik_id'] ?: $schedule['tahun_akademik_id']));

            $scoresList = [];
            $totalScore = 0.0;
            $statusLabel = 'Menunggu';
            $catatanRevisi = '';
            $minBimbinganBaru = $bimbinganSebelum + 1;

            if ($snap !== null) {
                $statusLabel = (string) ($snap['status'] ?? 'Menunggu');
                $catatanRevisi = (string) ($snap['catatan_revisi'] ?? '');
                $totalScore = (float) ($snap['total_score'] ?? 0);
                if (isset($snap['min_bimbingan_baru'])) {
                    $minBimbinganBaru = (int) $snap['min_bimbingan_baru'];
                }
                if (isset($snap['scores']) && is_array($snap['scores'])) {
                    $compParamMap = [];
                    $compMaxMap = [];
                    $compBobotMap = [];
                    foreach ($components as $comp) {
                        $cId = (string) $comp['id'];
                        $compParamMap[$cId] = $comp['parameter_uji'] ?? null;
                        $compMaxMap[$cId] = (float) ($comp['max_nilai'] ?? 100);
                        $compBobotMap[$cId] = (float) ($comp['bobot'] ?? 0);
                    }
                    foreach ($snap['scores'] as $compId => $sInfo) {
                        $cKey = (string) $compId;
                        $compName = is_array($sInfo) ? ($sInfo['nama'] ?? 'Komponen') : 'Komponen';
                        $paramUji = is_array($sInfo)
                            ? ($sInfo['parameter_uji'] ?? ($compParamMap[$cKey] ?? null))
                            : ($compParamMap[$cKey] ?? null);
                        $skorVal = is_array($sInfo) ? ($sInfo['skor'] ?? 0) : (float) $sInfo;
                        $maxVal = is_array($sInfo) && isset($sInfo['max_nilai'])
                            ? (float) $sInfo['max_nilai']
                            : ($compMaxMap[$cKey] ?? 100);
                        $bobotVal = $compBobotMap[$cKey] ?? ((100 / max(1, count($snap['scores']))) . '%');
                        $scoresList[] = [
                            'name'          => $compName,
                            'parameter_uji' => $paramUji,
                            'score'         => $skorVal,
                            'max_score'     => $maxVal,
                            'bobot'         => $bobotVal,
                        ];
                    }
                    usort($scoresList, static function (array $a, array $b): int {
                        $pa = trim((string) ($a['parameter_uji'] ?? ''));
                        $pb = trim((string) ($b['parameter_uji'] ?? ''));
                        if ($pa === '' && $pb !== '') return 1;
                        if ($pa !== '' && $pb === '') return -1;
                        $cmp = strcasecmp($pa, $pb);
                        return $cmp !== 0 ? $cmp : strcasecmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? ''));
                    });
                }
            }

            $members[] = [
                'id'              => $mId,
                'tugas_akhir_id'  => $mTaId,
                'storage_index'   => (string) $index,
                'student'         => (string) $memberRow['nama_lengkap'],
                'nim'             => (string) $memberRow['nim'],
                'class'           => (string) ($memberRow['kelas'] ?? '-'),
                'guidance_before' => $bimbinganSebelum,
                'min_bimbingan'   => $minBimbinganBaru,
                'scores'          => $scoresList,
                'total'           => $totalScore,
                'minimum_score'   => $minSkripsi,
                'max_score'       => $maxScore,
                'status'          => $statusLabel,
                'keputusan_final' => $snap !== null ? (string) ($snap['keputusan_final'] ?? '') : '',
                'revision'        => $catatanRevisi,
                'reviewer'        => $chairName,
                'reviewer_role'   => 'Ketua Penguji',
                'academic_year'   => $this->formatAcademicYear(
                    isset($schedule['tahun_akademik_tahun']) ? (int) $schedule['tahun_akademik_tahun'] : null,
                    $schedule['tahun_akademik_semester'] ?? null
                ),
                'topic'           => (string) ($schedule['judul'] ?? '-'),
                'date'            => (string) $schedule['tanggal'],
                'time'            => (string) $schedule['waktu_mulai'] . ' WIB',
                'location'        => $this->formatLocationLabel($schedule),
            ];
        }

        // Tentukan mahasiswa terpilih
        $activeTarget = null;
        if ($selectedMemberId !== null && Uuid::isValid($selectedMemberId)) {
            foreach ($members as $m) {
                if ($m['id'] === $selectedMemberId) {
                    $activeTarget = $m;
                    break;
                }
            }
        }
        if ($activeTarget === null) {
            foreach ($members as $m) {
                if ($m['id'] === $mahasiswaId) {
                    $activeTarget = $m;
                    break;
                }
            }
        }
        if ($activeTarget === null && !empty($members)) {
            $activeTarget = $members[0];
        }

        return [
            'result'           => $activeTarget,
            'members'          => $members,
            'selectedMemberId' => $activeTarget['id'] ?? $mahasiswaId,
            'sessionId'        => $jadwalId,
            'sessionClosed'    => $sessionClosed,
        ];
    }

    /**
     * Ambil status sesi untuk daftar jadwal skripsi.
     */
    public function getSessionStatusesForSchedules(array $jadwalIds): array
    {
        $validIds = array_values(array_unique(array_filter($jadwalIds, static fn ($id) => is_string($id) && Uuid::isValid($id))));
        if (empty($validIds)) {
            return [];
        }

        $linkedMap = $this->resolveLinkedJadwalIdsMap($validIds);
        $reverseIndex = [];
        foreach ($linkedMap as $targetId => $linkedIds) {
            foreach ($linkedIds as $lId) {
                $reverseIndex[$lId][$targetId] = true;
            }
        }

        $stmt = $this->db->prepare("
            SELECT aktivitas, created_at, keterangan
            FROM log_tugas_akhir
            WHERE tipe = 'skripsi'
              AND aktivitas IN (?, ?, ?)
            ORDER BY created_at ASC
        ");
        $stmt->execute([
            self::EVENT_SESSION_STARTED,
            self::EVENT_RESULT_ACCEPTED,
            self::EVENT_RESULT_REJECTED,
        ]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $map = [];
        foreach ($validIds as $id) {
            $map[$id] = ['status' => 'belum_dimulai', 'started_at' => null, 'closed_at' => null];
        }

        foreach ($rows as $row) {
            $keterangan = (string) ($row['keterangan'] ?? '');
            $payload = json_decode($keterangan, true);
            if (!is_array($payload)) {
                continue;
            }

            $payloadIds = $this->extractPayloadJadwalIds($payload);
            if (empty($payloadIds)) {
                continue;
            }

            $targets = [];
            foreach ($payloadIds as $pId) {
                if (isset($reverseIndex[$pId])) {
                    foreach ($reverseIndex[$pId] as $targetId => $_true) {
                        $targets[$targetId] = true;
                    }
                }
            }
            if (empty($targets)) {
                continue;
            }

            $act = (string) $row['aktivitas'];
            foreach ($targets as $jId => $_true) {
                if ($act === self::EVENT_SESSION_STARTED && $map[$jId]['status'] === 'belum_dimulai') {
                    $map[$jId]['status'] = 'berlangsung';
                    $map[$jId]['started_at'] = (string) $row['created_at'];
                } elseif ($act === self::EVENT_RESULT_ACCEPTED || $act === self::EVENT_RESULT_REJECTED) {
                    $map[$jId]['status'] = 'ditutup';
                    $map[$jId]['closed_at'] = (string) $row['created_at'];
                }
            }
        }

        return $map;
    }

    /**
     * Petakan setiap jadwal skripsi ke seluruh jadwal saudara satu kelompok pada sesi yang sama.
     *
     * @param array<int, string> $jadwalIds
     * @return array<string, array<int, string>>
     */
    public function resolveLinkedJadwalIdsMap(array $jadwalIds): array
    {
        $validIds = array_values(array_unique(array_filter($jadwalIds, static fn ($id) => is_string($id) && Uuid::isValid($id))));
        if (empty($validIds)) {
            return [];
        }

        $linked = [];
        foreach ($validIds as $id) {
            $linked[$id] = [$id => true];
        }

        $placeholders = implode(',', array_fill(0, count($validIds), '?'));
        $metaStmt = $this->db->prepare("
            SELECT j.id AS jadwal_id, j.tugas_akhir_id, j.tanggal, j.waktu_mulai, j.waktu_selesai, j.created_at,
                   m.kelompok_id
            FROM jadwal j
            JOIN tugas_akhir ta ON ta.id = j.tugas_akhir_id AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            WHERE j.id IN ($placeholders)
              AND j.type = 'skripsi'
              AND j.deleted_at IS NULL
        ");
        $metaStmt->execute($validIds);
        $metaRows = $metaStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $groupIds = [];
        foreach ($metaRows as $row) {
            $kId = (string) ($row['kelompok_id'] ?? '');
            if ($kId !== '' && Uuid::isValid($kId)) {
                $groupIds[$kId] = true;
            }
        }

        if (empty($groupIds)) {
            return array_map(static fn (array $set): array => array_keys($set), $linked);
        }

        $gPlaceholders = implode(',', array_fill(0, count($groupIds), '?'));
        $siblingStmt = $this->db->prepare("
            SELECT j.id AS jadwal_id, j.tugas_akhir_id, j.tanggal, j.waktu_mulai, j.waktu_selesai, j.created_at,
                   m.kelompok_id
            FROM jadwal j
            JOIN tugas_akhir ta ON ta.id = j.tugas_akhir_id AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            WHERE m.kelompok_id IN ($gPlaceholders)
              AND j.type = 'skripsi'
              AND j.deleted_at IS NULL
            ORDER BY j.created_at ASC, j.tanggal ASC, j.waktu_mulai ASC
        ");
        $siblingStmt->execute(array_keys($groupIds));
        $siblingRows = $siblingStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $bySlot = [];
        $byGroupTa = [];
        $groupByJadwal = [];
        $groupByTa = [];
        $allTaIds = [];

        foreach ($siblingRows as $sRow) {
            $sJid = (string) $sRow['jadwal_id'];
            $sTaId = (string) $sRow['tugas_akhir_id'];
            $sKId = (string) ($sRow['kelompok_id'] ?? '');
            $slotKey = $sKId . '|' . ($sRow['tanggal'] ?? '') . '|' . ($sRow['waktu_mulai'] ?? '') . '|' . ($sRow['waktu_selesai'] ?? '');

            $bySlot[$slotKey][] = $sJid;
            $byGroupTa[$sKId . '|' . $sTaId][] = $sRow;
            $groupByJadwal[$sJid] = $sKId;
            $groupByTa[$sTaId] = $sKId;
            $allTaIds[$sTaId] = true;
        }

        foreach ($metaRows as $row) {
            $jId = (string) $row['jadwal_id'];
            $kId = (string) ($row['kelompok_id'] ?? '');
            $slotKey = $kId . '|' . ($row['tanggal'] ?? '') . '|' . ($row['waktu_mulai'] ?? '') . '|' . ($row['waktu_selesai'] ?? '');
            foreach ($bySlot[$slotKey] ?? [] as $sibId) {
                $linked[$jId][$sibId] = true;
            }
        }

        if (!empty($allTaIds)) {
            $taPlaceholders = implode(',', array_fill(0, count($allTaIds), '?'));
            $logStmt = $this->db->prepare("
                SELECT tugas_akhir_id, created_at, keterangan
                FROM log_tugas_akhir
                WHERE tipe = 'skripsi'
                  AND aktivitas IN (?, ?, ?)
                  AND tugas_akhir_id IN ($taPlaceholders)
                ORDER BY created_at ASC
            ");
            $logStmt->execute(array_merge([
                self::EVENT_SESSION_STARTED,
                self::EVENT_RESULT_ACCEPTED,
                self::EVENT_RESULT_REJECTED,
            ], array_keys($allTaIds)));
            $logRows = $logStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            foreach ($logRows as $lRow) {
                $payload = json_decode((string) ($lRow['keterangan'] ?? ''), true);
                if (!is_array($payload)) {
                    continue;
                }
                $lTaId = (string) $lRow['tugas_akhir_id'];
                $lGroupId = $groupByTa[$lTaId] ?? '';
                $pIds = $this->extractPayloadJadwalIds($payload);
                $candRows = $byGroupTa[$lGroupId . '|' . $lTaId] ?? [];
                if ($lGroupId === '' || empty($pIds) || empty($candRows)) {
                    continue;
                }

                // Pilih jadwal untuk tugas_akhir ini yang sesuai dengan waktu log
                $logTs = strtotime((string) $lRow['created_at']);
                $matchedCandId = (string) $candRows[0]['jadwal_id'];
                foreach ($candRows as $cand) {
                    $candTs = strtotime((string) ($cand['created_at'] ?? ''));
                    if ($candTs === false || $logTs === false || $candTs <= $logTs) {
                        $matchedCandId = (string) $cand['jadwal_id'];
                    }
                }

                foreach ($pIds as $pId) {
                    if (($groupByJadwal[$pId] ?? '') !== $lGroupId) {
                        continue;
                    }
                    if (isset($linked[$matchedCandId])) {
                        $linked[$matchedCandId][$pId] = true;
                    }
                    if (isset($linked[$pId])) {
                        $linked[$pId][$matchedCandId] = true;
                    }
                }
            }
        }

        return array_map(static fn (array $set): array => array_keys($set), $linked);
    }

    /**
     * Ambil daftar ID jadwal terkait untuk satu sesi (termasuk anggota sekelompok bila ada).
     *
     * @param array<int, string> $memberTaIds
     * @return array<int, string>
     */
    public function getLinkedJadwalIds(string $jadwalId, array $memberTaIds = [], ?array $schedule = null): array
    {
        if (!Uuid::isValid($jadwalId)) {
            return [];
        }

        $linked = $this->resolveLinkedJadwalIdsMap([$jadwalId])[$jadwalId] ?? [$jadwalId];
        $set = array_fill_keys($linked, true);

        $validMemberIds = array_values(array_unique(array_filter($memberTaIds, static fn ($id): bool => is_string($id) && Uuid::isValid($id))));
        if (!empty($validMemberIds) && $schedule !== null) {
            $placeholders = implode(',', array_fill(0, count($validMemberIds), '?'));
            $stmt = $this->db->prepare("
                SELECT id, tugas_akhir_id, tanggal, waktu_mulai, waktu_selesai
                FROM jadwal
                WHERE tugas_akhir_id IN ($placeholders)
                  AND type = 'skripsi'
                  AND deleted_at IS NULL
                ORDER BY created_at DESC
            ");
            $stmt->execute($validMemberIds);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $byTa = [];
            foreach ($rows as $row) {
                $byTa[(string) $row['tugas_akhir_id']][] = $row;
            }

            foreach ($byTa as $taRows) {
                $matched = null;
                foreach ($taRows as $r) {
                    if (
                        (string) ($r['tanggal'] ?? '') === (string) ($schedule['tanggal'] ?? '')
                        && (string) ($r['waktu_mulai'] ?? '') === (string) ($schedule['waktu_mulai'] ?? '')
                        && (string) ($r['waktu_selesai'] ?? '') === (string) ($schedule['waktu_selesai'] ?? '')
                    ) {
                        $matched = (string) $r['id'];
                        break;
                    }
                }
                if ($matched === null && count($taRows) === 1) {
                    $matched = (string) $taRows[0]['id'];
                }
                if ($matched !== null) {
                    $set[$matched] = true;
                }
            }
        }

        return array_keys($set);
    }

    /**
     * Cek apakah payload JSON log menunjuk ke salah satu ID jadwal yang terhubung.
     *
     * @param array<int, string> $linkedIds
     */
    public function payloadMatchesJadwalIds(array $payload, array $linkedIds): bool
    {
        $payloadIds = $this->extractPayloadJadwalIds($payload);
        if (empty($payloadIds) || empty($linkedIds)) {
            return false;
        }

        return !empty(array_intersect($payloadIds, $linkedIds));
    }

    /**
     * @return array<int, string>
     */
    private function extractPayloadJadwalIds(array $payload): array
    {
        $ids = [];
        $single = trim((string) ($payload['jadwal_id'] ?? ''));
        if ($single !== '') {
            $ids[$single] = true;
        }
        if (isset($payload['jadwal_ids']) && is_array($payload['jadwal_ids'])) {
            foreach ($payload['jadwal_ids'] as $id) {
                $str = trim((string) $id);
                if ($str !== '') {
                    $ids[$str] = true;
                }
            }
        }

        return array_keys($ids);
    }

    /**
     * Mengambil daftar hasil sidang skripsi untuk dosen penguji.
     */
    public function getExaminerResultsList(string $dosenId, array $filters = []): array
    {
        if (!Uuid::isValid($dosenId)) {
            return [];
        }

        $stmt = $this->db->prepare("
            SELECT j.id AS jadwal_id, j.tanggal, j.waktu_mulai, j.waktu_selesai,
                   ta.id AS tugas_akhir_id, ta.judul, ta.status AS status_ta,
                   m.id AS mahasiswa_id, m.nama_lengkap, m.nim, m.kelas,
                   p.nama_prodi,
                   tak.tahun AS tahun_akademik_tahun, tak.semester AS tahun_akademik_semester, tak.min_skripsi,
                   peng.peran AS examiner_role
            FROM jadwal j
            JOIN tugas_akhir ta ON ta.id = j.tugas_akhir_id AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = j.tahun_akademik_id AND tak.deleted_at IS NULL
            JOIN penguji peng ON peng.tugas_akhir_id = ta.id AND peng.deleted_at IS NULL AND peng.kategori = 'skripsi'
            WHERE j.deleted_at IS NULL
              AND j.type = 'skripsi'
              AND peng.dosen_id = ?
            ORDER BY j.tanggal DESC, j.waktu_mulai DESC
        ");
        $stmt->execute([$dosenId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return $this->formatResultsRows($rows, $filters);
    }

    /**
     * Mengambil daftar hasil sidang skripsi untuk admin (seluruh data).
     */
    public function getAllResultsList(array $filters = []): array
    {
        $stmt = $this->db->query("
            SELECT j.id AS jadwal_id, j.tanggal, j.waktu_mulai, j.waktu_selesai,
                   ta.id AS tugas_akhir_id, ta.judul, ta.status AS status_ta,
                   m.id AS mahasiswa_id, m.nama_lengkap, m.nim, m.kelas,
                   p.nama_prodi,
                   tak.tahun AS tahun_akademik_tahun, tak.semester AS tahun_akademik_semester, tak.min_skripsi
            FROM jadwal j
            JOIN tugas_akhir ta ON ta.id = j.tugas_akhir_id AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = j.tahun_akademik_id AND tak.deleted_at IS NULL
            WHERE j.deleted_at IS NULL
              AND j.type = 'skripsi'
            ORDER BY j.tanggal DESC, j.waktu_mulai DESC
        ");
        $rows = $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];

        return $this->formatResultsRows($rows, $filters);
    }

    private function formatResultsRows(array $rows, array $filters = []): array
    {
        if (empty($rows)) {
            return [];
        }

        $jadwalIds = array_unique(array_map(static fn (array $r): string => (string) $r['jadwal_id'], $rows));
        $sessionMap = $this->getSessionStatusesForSchedules($jadwalIds);
        $taskIds = array_unique(array_map(static fn (array $r): string => (string) $r['tugas_akhir_id'], $rows));

        $placeholders = implode(',', array_fill(0, count($taskIds), '?'));
        $snapStmt = $this->db->prepare("
            SELECT tugas_akhir_id, aktivitas, keterangan, created_at
            FROM log_tugas_akhir
            WHERE tipe = 'skripsi'
              AND aktivitas IN (?, ?)
              AND tugas_akhir_id IN ($placeholders)
            ORDER BY created_at DESC
        ");
        $snapStmt->execute(array_merge([self::EVENT_RESULT_ACCEPTED, self::EVENT_RESULT_REJECTED], $taskIds));
        $snapRows = $snapStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $snapshotsByTask = [];
        foreach ($snapRows as $sr) {
            $tId = (string) $sr['tugas_akhir_id'];
            if (!isset($snapshotsByTask[$tId])) {
                $payload = json_decode((string) ($sr['keterangan'] ?? ''), true);
                if (is_array($payload)) {
                    $snapshotsByTask[$tId] = $payload;
                }
            }
        }

        $q = strtolower(trim((string) ($filters['q'] ?? '')));
        $tahunFilter = trim((string) ($filters['tahun'] ?? ''));

        $results = [];
        foreach ($rows as $row) {
            $jId = (string) $row['jadwal_id'];
            $tId = (string) $row['tugas_akhir_id'];
            $sessionInfo = $sessionMap[$jId] ?? ['status' => 'belum_dimulai'];
            $snap = $snapshotsByTask[$tId] ?? null;

            $statusSession = $sessionInfo['status'];
            $isClosed = $statusSession === 'ditutup' || $snap !== null;

            $totalScore = $snap !== null ? (float) ($snap['total_score'] ?? 0) : 0;
            $statusLabel = $snap !== null ? (string) ($snap['status'] ?? 'Menunggu') : ($isClosed ? 'Selesai' : 'Belum Ditutup');
            $catatan = $snap !== null ? (string) ($snap['catatan_revisi'] ?? '-') : '-';

            $tahunLabel = $this->formatAcademicYear(
                isset($row['tahun_akademik_tahun']) ? (int) $row['tahun_akademik_tahun'] : null,
                $row['tahun_akademik_semester'] ?? null
            );

            if ($tahunFilter !== '' && $tahunLabel !== $tahunFilter && (string) $row['tahun_akademik_tahun'] !== $tahunFilter) {
                continue;
            }

            $nama = (string) $row['nama_lengkap'];
            $nim = (string) $row['nim'];
            $judul = (string) $row['judul'];

            if ($q !== '') {
                $haystack = strtolower($nama . ' ' . $nim . ' ' . $judul);
                if (!str_contains($haystack, $q)) {
                    continue;
                }
            }

            $snapDecision = $snap !== null ? trim((string) ($snap['keputusan_final'] ?? '')) : '';
            $results[] = [
                'jadwal_id'       => $jId,
                'tugas_akhir_id'  => $tId,
                'nama'            => $nama,
                'nim'             => $nim,
                'kelas'           => (string) ($row['kelas'] ?? '-'),
                'prodi'           => (string) ($row['nama_prodi'] ?? '-'),
                'judul'           => $judul,
                'jadwal'          => ($row['tanggal'] ?? '-') . ' · ' . ($row['waktu_mulai'] ?? '-') . ' WIB',
                'nilai'           => $totalScore,
                'status'          => $snapDecision !== '' ? $snapDecision : ($statusLabel === 'Diterima' ? 'Lulus dengan Revisi' : ($statusLabel === 'Tidak Diterima' ? 'Tidak Lulus' : $statusLabel)),
                'tahun'           => $tahunLabel,
                'catatan'         => $catatan,
                'is_closed'       => $isClosed,
            ];
        }

        return $results;
    }

    // -------------------------------------------------------------------------
    // Helper Methods
    // -------------------------------------------------------------------------

    private function fetchSchedule(string $jadwalId): ?array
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
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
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

    public function fetchExaminers(string $tugasAkhirId): array
    {
        $stmt = $this->db->prepare("
            SELECT peng.id AS penguji_id,
                   peng.dosen_id,
                   peng.peran,
                   peng.kategori,
                   d.nama_lengkap,
                   d.gelar_depan,
                   d.gelar_belakang
            FROM penguji peng
            JOIN dosen d ON d.id = peng.dosen_id AND d.deleted_at IS NULL
            WHERE peng.tugas_akhir_id = ?
              AND peng.deleted_at IS NULL
              AND peng.kategori = 'skripsi'
            ORDER BY peng.created_at ASC
        ");
        $stmt->execute([$tugasAkhirId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function isChairRole(string $peran): bool
    {
        return str_contains(strtolower($peran), 'ketua');
    }

    private function assertChairExaminer(string $tugasAkhirId, string $dosenId): void
    {
        $examiners = $this->fetchExaminers($tugasAkhirId);
        foreach ($examiners as $examiner) {
            if ((string) $examiner['dosen_id'] === $dosenId && $this->isChairRole((string) ($examiner['peran'] ?? ''))) {
                return;
            }
        }

        throw new RuntimeException('Hanya Ketua Penguji yang berwenang untuk melakukan aksi ini pada sidang skripsi.', 403);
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
            SELECT id, rubrik_id, nama, parameter_uji, max_nilai, bobot
            FROM komponen_penilaian
            WHERE rubrik_id = ? AND deleted_at IS NULL
            ORDER BY parameter_uji ASC NULLS LAST, created_at ASC, nama ASC
        ");
        $stmt->execute([$rubrikId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function fetchSessionMembers(array $schedule, string $jadwalId, bool $isClosed): array
    {
        $sql = "
            SELECT ta.id AS tugas_akhir_id,
                   ta.mahasiswa_id,
                   ta.tahun_akademik_id,
                   ta.status AS status_ta,
                   m.nama_lengkap,
                   m.nim,
                   m.kelas,
                   p.nama_prodi
            FROM mahasiswa m
            JOIN tugas_akhir ta ON ta.mahasiswa_id = m.id AND ta.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            WHERE m.deleted_at IS NULL
        ";

        $kelompokId = !empty($schedule['kelompok_id']) ? (string) $schedule['kelompok_id'] : null;
        if ($kelompokId !== null && Uuid::isValid($kelompokId)) {
            $sql .= ' AND m.kelompok_id = ?';
            $params = [$kelompokId];
        } else {
            $sql .= ' AND ta.id = ?';
            $params = [(string) $schedule['tugas_akhir_id']];
        }

        $sql .= ' ORDER BY m.nim ASC, ta.created_at DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // Deduplikasi per mahasiswa (ambil tugas_akhir terbaru)
        $byStudent = [];
        foreach ($rows as $row) {
            $mhsId = (string) $row['mahasiswa_id'];
            if (!isset($byStudent[$mhsId])) {
                $byStudent[$mhsId] = $row;
            }
        }

        if ($kelompokId === null || !Uuid::isValid($kelompokId) || count($byStudent) <= 1) {
            return array_values($byStudent);
        }

        $ownerTaId = (string) $schedule['tugas_akhir_id'];
        $taskIds = array_column($byStudent, 'tugas_akhir_id');

        if ($isClosed) {
            $snapshots = $this->getClosedSnapshotsByTask($jadwalId, $taskIds);
            $filtered = array_filter($byStudent, static function (array $member) use ($ownerTaId, $snapshots): bool {
                $taId = (string) $member['tugas_akhir_id'];
                return $taId === $ownerTaId || isset($snapshots[$taId]);
            });
            return array_values($filtered);
        }

        // Sesi belum ditutup: hanya sertakan pemilik jadwal + rekan sekelompok yang berada di tahap sidang_skripsi
        $filtered = array_filter($byStudent, static function (array $member) use ($ownerTaId): bool {
            $taId = (string) $member['tugas_akhir_id'];
            $status = (string) ($member['status_ta'] ?? '');
            return $taId === $ownerTaId || $status === 'sidang_skripsi';
        });

        return array_values($filtered);
    }

    private function countAcceptedSkripsiBimbingan(string $tugasAkhirId, string $tahunAkademikId): int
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

    private function getSessionLogs(string $jadwalId, string $tugasAkhirId): array
    {
        $linkedIds = $this->getLinkedJadwalIds($jadwalId);
        $stmt = $this->db->prepare("
            SELECT aktivitas, created_at, keterangan
            FROM log_tugas_akhir
            WHERE tipe = 'skripsi'
              AND aktivitas IN (?, ?, ?)
            ORDER BY created_at ASC
        ");
        $stmt->execute([
            self::EVENT_SESSION_STARTED,
            self::EVENT_RESULT_ACCEPTED,
            self::EVENT_RESULT_REJECTED,
        ]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $startedAt = null;
        $closedAt = null;

        foreach ($rows as $row) {
            $keterangan = (string) ($row['keterangan'] ?? '');
            $payload = json_decode($keterangan, true);
            if (!is_array($payload) || !$this->payloadMatchesJadwalIds($payload, $linkedIds)) {
                continue;
            }

            $aktivitas = (string) $row['aktivitas'];
            if ($aktivitas === self::EVENT_SESSION_STARTED && $startedAt === null) {
                $startedAt = (string) $row['created_at'];
            } elseif ($aktivitas === self::EVENT_RESULT_ACCEPTED || $aktivitas === self::EVENT_RESULT_REJECTED) {
                $closedAt = (string) $row['created_at'];
            }
        }

        return [
            'started_at' => $startedAt,
            'closed_at'  => $closedAt,
        ];
    }

    private function getClosedSnapshotsByTask(string $jadwalId, array $taskIds): array
    {
        $validTaskIds = array_values(array_filter($taskIds, static fn ($id) => is_string($id) && Uuid::isValid($id)));
        if (empty($validTaskIds)) {
            return [];
        }

        $linkedIds = $this->getLinkedJadwalIds($jadwalId);
        $placeholders = implode(',', array_fill(0, count($validTaskIds), '?'));
        $stmt = $this->db->prepare("
            SELECT tugas_akhir_id, keterangan, created_at
            FROM log_tugas_akhir
            WHERE tipe = 'skripsi'
              AND aktivitas IN (?, ?)
              AND tugas_akhir_id IN ($placeholders)
            ORDER BY created_at DESC
        ");
        $stmt->execute(array_merge([self::EVENT_RESULT_ACCEPTED, self::EVENT_RESULT_REJECTED], $validTaskIds));
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $snapshots = [];
        foreach ($rows as $row) {
            $tId = (string) $row['tugas_akhir_id'];
            if (isset($snapshots[$tId])) {
                continue;
            }
            $payload = json_decode((string) ($row['keterangan'] ?? ''), true);
            if (is_array($payload) && $this->payloadMatchesJadwalIds($payload, $linkedIds)) {
                $snapshots[$tId] = $payload;
            }
        }

        return $snapshots;
    }

    private function fetchScoresForMember(string $tugasAkhirId, ?string $chairDosenId): array
    {
        if (!Uuid::isValid($tugasAkhirId)) {
            return [];
        }

        $sql = "
            SELECT ns.komponen_penilaian_id,
                   ns.skor,
                   ns.catatan,
                   ns.updated_at,
                   peng.dosen_id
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

        $sql .= ' ORDER BY ns.updated_at DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    private function fetchLatestDraftNote(string $tugasAkhirId, string $jadwalId): ?array
    {
        if (!Uuid::isValid($tugasAkhirId)) {
            return null;
        }

        $stmt = $this->db->prepare("
            SELECT keterangan, created_at
            FROM log_tugas_akhir
            WHERE tipe = 'skripsi'
              AND aktivitas = ?
              AND tugas_akhir_id = ?
            ORDER BY created_at DESC
            LIMIT 1
        ");
        $stmt->execute([self::EVENT_DRAFT_NOTE, $tugasAkhirId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        $payload = json_decode((string) ($row['keterangan'] ?? ''), true);
        if (!is_array($payload) || ($payload['jadwal_id'] ?? null) !== $jadwalId) {
            return null;
        }

        $timezone = new DateTimeZone(self::TIMEZONE);
        $createdTs = (new DateTimeImmutable((string) $row['created_at'], $timezone))->getTimestamp();
        $nowTs = (new DateTimeImmutable('now', $timezone))->getTimestamp();

        return [
            'note'        => (string) ($payload['note'] ?? ''),
            'age_seconds' => max(0, $nowTs - $createdTs),
        ];
    }

    private function insertDraftNoteLog(
        string $tugasAkhirId,
        string $userId,
        string $statusTa,
        string $jadwalId,
        string $note
    ): void {
        $stmt = $this->db->prepare("
            INSERT INTO log_tugas_akhir (
                id, tugas_akhir_id, user_id, tipe, aktivitas,
                status_lama, status_baru, keterangan, created_at
            ) VALUES (?, ?, ?, 'skripsi', ?, ?, ?, ?, CURRENT_TIMESTAMP)
        ");
        $stmt->execute([
            Uuid::uuid4()->toString(),
            $tugasAkhirId,
            $userId,
            self::EVENT_DRAFT_NOTE,
            $statusTa,
            $statusTa,
            json_encode([
                'event'     => 'draft_note',
                'jadwal_id' => $jadwalId,
                'note'      => $note,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }

    private function syncExaminersForMember(string $targetTaId, array $sourceExaminers, string $chairDosenId): string
    {
        $existing = $this->fetchExaminers($targetTaId);
        $chairPengujiId = null;

        foreach ($existing as $ex) {
            if ((string) $ex['dosen_id'] === $chairDosenId && $this->isChairRole((string) ($ex['peran'] ?? ''))) {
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

    private function upsertScoreRow(string $pengujiId, string $komponenId, float $score, string $catatan): void
    {
        $stmt = $this->db->prepare('SELECT id FROM nilai_skripsi WHERE penguji_id = ? AND komponen_penilaian_id = ? LIMIT 1');
        $stmt->execute([$pengujiId, $komponenId]);
        $existingId = $stmt->fetchColumn();

        if ($existingId) {
            $update = $this->db->prepare("
                UPDATE nilai_skripsi
                SET skor = ?, catatan = ?, deleted_at = NULL, updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $update->execute([$score, $catatan, $existingId]);
        } else {
            $insert = $this->db->prepare("
                INSERT INTO nilai_skripsi (id, penguji_id, komponen_penilaian_id, skor, catatan, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
            ");
            $insert->execute([
                Uuid::uuid4()->toString(),
                $pengujiId,
                $komponenId,
                $score,
                $catatan,
            ]);
        }
    }

    private function softDeleteScoreRow(string $pengujiId, string $komponenId): void
    {
        $stmt = $this->db->prepare("
            UPDATE nilai_skripsi
            SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
            WHERE penguji_id = ? AND komponen_penilaian_id = ? AND deleted_at IS NULL
        ");
        $stmt->execute([$pengujiId, $komponenId]);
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

    private function parseValidatedScore(string $raw, float $maxNilai, string $studentName, string $componentName): float
    {
        $sanitized = str_replace(',', '.', trim($raw));
        if (!is_numeric($sanitized)) {
            throw new RuntimeException("Nilai untuk {$studentName} pada \"{$componentName}\" harus berupa angka yang valid.");
        }

        $val = (float) $sanitized;
        if ($val < 0) {
            throw new RuntimeException("Nilai untuk {$studentName} pada \"{$componentName}\" tidak boleh bernilai negatif.");
        }
        if ($maxNilai > 0 && $val > $maxNilai) {
            throw new RuntimeException("Nilai untuk {$studentName} pada \"{$componentName}\" ({$val}) melebihi batas maksimum ({$maxNilai}).");
        }

        return round($val, 2);
    }

    public function formatDosenName(?string $nama, ?string $depan, ?string $belakang): string
    {
        $nama = trim((string) $nama);
        if ($nama === '') {
            return '-';
        }
        $depan = trim((string) $depan);
        $belakang = trim((string) $belakang);

        $result = $depan !== '' ? $depan . ' ' . $nama : $nama;
        if ($belakang !== '') {
            $result .= ', ' . $belakang;
        }

        return $result;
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

    private function toBool($val): bool
    {
        if (is_bool($val)) {
            return $val;
        }
        $str = strtolower(trim((string) $val));

        return in_array($str, ['1', 'true', 't', 'yes'], true);
    }

    /**
     * Konfirmasi penerimaan / penolakan hasil Sidang Skripsi oleh mahasiswa.
     *
     * @return array{success: bool, message: string}
     */
    public function confirmStudentSkripsiResult(string $tugasAkhirId, string $mahasiswaId, string $userId, string $actionType): array
    {
        if (!Uuid::isValid($tugasAkhirId) || !Uuid::isValid($mahasiswaId) || !Uuid::isValid($userId)) {
            return ['success' => false, 'message' => 'Parameter tidak valid.'];
        }

        $actionType = strtolower(trim($actionType));
        if (!in_array($actionType, ['terima', 'tolak'], true)) {
            return ['success' => false, 'message' => 'Pilihan konfirmasi tidak valid.'];
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            // 1. Validasi mahasiswa login aktif
            $mhsStmt = $this->db->prepare('SELECT id FROM mahasiswa WHERE id = ? AND deleted_at IS NULL');
            $mhsStmt->execute([$mahasiswaId]);
            $student = $mhsStmt->fetch(PDO::FETCH_ASSOC);

            if (!$student) {
                if (!$hasOuterTx && $this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                return ['success' => false, 'message' => 'Data mahasiswa tidak ditemukan.'];
            }

            // 2. Lock & validasi kepemilikan tugas_akhir secara ketat (mencegah horizontal IDOR antar rekan sekelompok)
            $lockSql = '
                SELECT ta.id, ta.status, ta.judul, ta.mahasiswa_id, ta.tahun_akademik_id
                FROM tugas_akhir ta
                WHERE ta.id = ?
                  AND ta.mahasiswa_id = ?
                  AND ta.deleted_at IS NULL
                FOR UPDATE
            ';
            $stmt = $this->db->prepare($lockSql);
            $stmt->execute([$tugasAkhirId, $mahasiswaId]);
            $tugasAkhir = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$tugasAkhir) {
                if (!$hasOuterTx && $this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                return ['success' => false, 'message' => 'Data tugas akhir tidak valid atau Anda tidak memiliki akses ke tugas akhir ini.'];
            }

            $statusLama = (string) $tugasAkhir['status'];

            // 3. Validasi status tugas akhir (mencegah bypass dari tahap seperti bimbingan_proposal, pengajuan_judul, dsb)
            $allowedStatuses = ['revisi_skripsi', 'sidang_skripsi'];
            if (!in_array($statusLama, $allowedStatuses, true)) {
                if (!$hasOuterTx && $this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                if ($statusLama === 'lulus') {
                    return ['success' => false, 'message' => 'Hasil sidang skripsi sudah dikonfirmasi sebelumnya (status sudah Lulus).'];
                }
                return ['success' => false, 'message' => "Konfirmasi hasil sidang tidak dapat dilakukan pada status tugas akhir saat ini ({$statusLama})."];
            }

            // 4. Validasi status penutupan sidang skripsi oleh dewan penguji
            $logStmt = $this->db->prepare("
                SELECT aktivitas, created_at, keterangan
                FROM log_tugas_akhir
                WHERE tugas_akhir_id = ?
                  AND tipe = 'skripsi'
                  AND aktivitas IN (?, ?)
                ORDER BY created_at DESC
                LIMIT 1
            ");
            $logStmt->execute([
                $tugasAkhirId,
                self::EVENT_RESULT_ACCEPTED,
                self::EVENT_RESULT_REJECTED,
            ]);
            $closureLog = $logStmt->fetch(PDO::FETCH_ASSOC);

            if (!$closureLog) {
                if (!$hasOuterTx && $this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                return ['success' => false, 'message' => 'Sesi sidang skripsi belum ditutup atau hasil penilaian belum disahkan oleh dewan penguji.'];
            }

            // Jika mahasiswa ingin menerima hasil, pastikan keputusan penguji adalah Diterima (bukan Tidak Diterima)
            if ($actionType === 'terima' && $closureLog['aktivitas'] !== self::EVENT_RESULT_ACCEPTED) {
                if (!$hasOuterTx && $this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                return ['success' => false, 'message' => 'Anda tidak dapat menerima hasil karena sidang skripsi dinyatakan Tidak Diterima oleh dewan penguji.'];
            }

            // 5. Tentukan status baru & aktivitas log
            if ($actionType === 'terima') {
                $statusBaru = 'lulus';
                $aktivitas = 'Mahasiswa menerima hasil sidang skripsi. Status dinyatakan Lulus.';
                $flashMsg = 'Hasil sidang skripsi berhasil diterima. Selamat, Anda dinyatakan Lulus Sidang Skripsi!';
            } else { // tolak
                $statusBaru = 'bimbingan_skripsi';
                $aktivitas = 'Mahasiswa menolak hasil sidang skripsi. Status dikembalikan ke Bimbingan Skripsi.';
                $flashMsg = 'Anda telah menolak hasil sidang. Status Anda dikembalikan ke tahap Bimbingan Skripsi.';
            }

            // 6. Update status tugas akhir
            $updStmt = $this->db->prepare('UPDATE tugas_akhir SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
            $updStmt->execute([$statusBaru, $tugasAkhirId]);

            // 7. Catat ke log_tugas_akhir
            $insertLog = $this->db->prepare("
                INSERT INTO log_tugas_akhir (
                    id, tugas_akhir_id, user_id, tipe, aktivitas,
                    status_lama, status_baru, keterangan, created_at
                ) VALUES (?, ?, ?, 'skripsi', ?, ?, ?, ?, CURRENT_TIMESTAMP)
            ");
            $insertLog->execute([
                Uuid::uuid4()->toString(),
                $tugasAkhirId,
                $userId,
                $aktivitas,
                $statusLama,
                $statusBaru,
                $aktivitas
            ]);

            if (!$hasOuterTx) {
                $this->db->commit();
            }

            return ['success' => true, 'message' => $flashMsg];
        } catch (\Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('confirmStudentSkripsiResult error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Terjadi kesalahan sistem saat memproses konfirmasi hasil sidang.'];
        }
    }
}
