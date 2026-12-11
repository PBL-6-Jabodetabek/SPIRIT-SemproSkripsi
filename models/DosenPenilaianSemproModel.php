<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/LogTugasAkhirModel.php';

use Ramsey\Uuid\Uuid;

class DosenPenilaianSemproModel
{
    public const TIMEZONE = 'Asia/Jakarta';
    public const NON_CHAIR_VIEW_DELAY_SECONDS = 0;

    public const EVENT_SESSION_STARTED = 'Mulai Sesi Seminar Proposal';
    public const EVENT_RESULT_ACCEPTED = 'Hasil Seminar Proposal: Diterima';
    public const EVENT_RESULT_REJECTED = 'Hasil Seminar Proposal: Tidak Diterima';
    public const EVENT_DRAFT_NOTE = 'Draft Catatan Revisi Sempro';

    private PDO $db;

    /**
     * Menginisialisasi koneksi database untuk model penilaian seminar proposal dosen.
     */
    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Mengambil ID dosen berdasarkan ID akun pengguna yang aktif.
     *
     * @param string $userId ID pengguna (UUID).
     * @return string|null ID dosen jika ditemukan dan valid, atau null jika tidak ditemukan.
     */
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

    /**
     * Mengambil ID mahasiswa berdasarkan ID akun pengguna yang aktif.
     *
     * @param string $userId ID pengguna (UUID).
     * @return string|null ID mahasiswa jika ditemukan dan valid, atau null jika tidak ditemukan.
     */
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
     * Ambil seluruh data sesi penilaian seminar proposal untuk halaman form penilaian dosen penguji.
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

        $rubrik = $this->fetchSemproRubrik((string) $schedule['tahun_akademik_id']);
        $components = $rubrik !== null ? $this->fetchRubrikComponents((string) $rubrik['id']) : [];

        $maxScore = 0.0;
        foreach ($components as $component) {
            $maxScore += 5.0 * $this->resolveEffectiveBobot($component);
        }

        $minSemproRaw = $schedule['min_sempro'] ?? null;
        $minimumConfigured = $minSemproRaw !== null && $minSemproRaw !== '';
        $minimumScore = $minimumConfigured
            ? (float) $minSemproRaw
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
                : $this->countAcceptedSemproBimbingan($memberTaId, $memberTahunId);

            $scores = [];
            $hiddenScoreComponents = [];
            $revision = '';
            $revisionHiddenByDelay = false;
            $statusHasil = null;
            $minBimbinganBaru = null;

            if ($isClosed && $snapshot !== null) {
                $closedAge = isset($snapshot['age_seconds']) ? (int) floor((float) $snapshot['age_seconds']) : null;
                if ($closedAge === null) {
                    $snapshotClosedTs = $this->toTimestamp($snapshot['closed_at'] ?? $closedAt);
                    $closedAge = $snapshotClosedTs !== null ? ($nowTs - $snapshotClosedTs) : self::NON_CHAIR_VIEW_DELAY_SECONDS;
                }
                $hideByDelay = self::NON_CHAIR_VIEW_DELAY_SECONDS > 0 && !$isChair && $closedAge < self::NON_CHAIR_VIEW_DELAY_SECONDS;

                if ($hideByDelay) {
                    $delayPending = true;
                    $remaining = max(1, self::NON_CHAIR_VIEW_DELAY_SECONDS - max(0, $closedAge));
                    if ($remaining > $delayRemainingSeconds) {
                        $delayRemainingSeconds = $remaining;
                    }
                    foreach ($components as $component) {
                        $hiddenScoreComponents[(string) $component['id']] = true;
                    }
                    $revisionHiddenByDelay = true;
                } else {
                    $snapshotScores = is_array($snapshot['scores'] ?? null) ? $snapshot['scores'] : [];
                    foreach ($components as $component) {
                        $compId = (string) $component['id'];
                        if (isset($snapshotScores[$compId]) && isset($snapshotScores[$compId]['skor'])) {
                            $scores[$compId] = $this->formatScoreNumber((float) $snapshotScores[$compId]['skor']);
                        }
                    }
                    $revision = (string) ($snapshot['catatan_revisi'] ?? '');
                    $statusHasil = (string) ($snapshot['status'] ?? '');
                    $minBimbinganBaru = isset($snapshot['min_bimbingan_baru']) ? (int) $snapshot['min_bimbingan_baru'] : null;
                }
            } elseif ($chairDosenId !== null) {
                $chairPengujiId = $this->findExaminerRowId($memberTaId, $chairDosenId);
                $scoreRows = $chairPengujiId !== null
                    ? $this->fetchActiveScoresForExaminer($chairPengujiId, $startedAt)
                    : [];

                $latestNote = '';
                $latestNoteAge = null;
                $compIdByName = $this->buildComponentNameMap($components);

                foreach ($scoreRows as $scoreRow) {
                    $rowAge = isset($scoreRow['age_seconds']) ? (int) floor((float) $scoreRow['age_seconds']) : self::NON_CHAIR_VIEW_DELAY_SECONDS;
                    $rowDelayed = self::NON_CHAIR_VIEW_DELAY_SECONDS > 0 && !$isChair && $rowAge < self::NON_CHAIR_VIEW_DELAY_SECONDS;
                    $parsedJson = $this->decodeComponentJsonRow($scoreRow, $compIdByName);

                    if (!empty($parsedJson)) {
                        foreach ($parsedJson as $compId => $val) {
                            if ($rowDelayed) {
                                $delayPending = true;
                                $remaining = max(1, self::NON_CHAIR_VIEW_DELAY_SECONDS - max(0, $rowAge));
                                if ($remaining > $delayRemainingSeconds) {
                                    $delayRemainingSeconds = $remaining;
                                }
                                $hiddenScoreComponents[$compId] = true;
                            } elseif (!isset($scores[$compId])) {
                                $scores[$compId] = $this->formatScoreNumber((float) $val);
                            }
                        }
                    } else {
                        $compId = (string) $scoreRow['komponen_penilaian_id'];
                        if ($rowDelayed) {
                            $delayPending = true;
                            $remaining = max(1, self::NON_CHAIR_VIEW_DELAY_SECONDS - max(0, $rowAge));
                            if ($remaining > $delayRemainingSeconds) {
                                $delayRemainingSeconds = $remaining;
                            }
                            $hiddenScoreComponents[$compId] = true;
                        } elseif (!isset($scores[$compId])) {
                            $scores[$compId] = $this->formatScoreNumber((float) $scoreRow['skor']);
                        }
                    }

                    // Baris sudah terurut dari yang paling baru, jadi catatan non-null pertama adalah yang terbaru
                    if ($latestNote === '' && $scoreRow['catatan'] !== null && trim((string) $scoreRow['catatan']) !== '') {
                        $latestNote = (string) $scoreRow['catatan'];
                        $latestNoteAge = $rowAge;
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
                    $noteDelayed = self::NON_CHAIR_VIEW_DELAY_SECONDS > 0
                        && !$isChair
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
                    $totalScore += $this->computeWeightedComponentScore((float) $scores[$compId], $component);
                    $filledCount++;
                }
            }
            $totalScore = round($totalScore, 2);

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
                'started_at'         => $startedAt,
                'closed_at'          => $closedAt,
                'jadwal_aktif'       => $jadwalActive,
                'is_group'           => !empty($schedule['kelompok_id']) || count($members) > 1,
                'examiners'          => array_map(fn (array $ex): array => [
                    'dosen_id' => (string) $ex['dosen_id'],
                    'nama'     => $this->formatDosenName($ex['nama_lengkap'] ?? null, $ex['gelar_depan'] ?? null, $ex['gelar_belakang'] ?? null),
                    'peran'    => $this->isChairRole((string) ($ex['peran'] ?? '')) ? 'Ketua Penguji' : 'Anggota Penguji',
                    'is_chair' => $this->isChairRole((string) ($ex['peran'] ?? '')),
                ], $examiners),
                'members'            => $members,
            ],
            'components'            => $components,
            'isChair'               => $isChair,
            'examinerRoleLabel'     => $isChair ? 'Ketua Penguji' : 'Anggota Penguji',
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
     * Memulai sesi seminar proposal (hanya Ketua Penguji dan setelah waktu_mulai).
     */
    public function startSession(string $jadwalId, string $dosenId, string $userId): void
    {
        if (!Uuid::isValid($jadwalId) || !Uuid::isValid($dosenId) || !Uuid::isValid($userId)) {
            throw new RuntimeException('Data sesi penilaian tidak valid.');
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $schedule = $this->lockSchedule($jadwalId);
            if ($schedule === null) {
                throw new RuntimeException('Jadwal seminar proposal tidak ditemukan.', 404);
            }

            $this->assertChairExaminer((string) $schedule['tugas_akhir_id'], $dosenId);

            if (!$this->toBool($schedule['jadwal_aktif'] ?? false)) {
                throw new RuntimeException('Jadwal seminar proposal ini sudah tidak aktif atau telah ditutup.');
            }

            $logs = $this->getSessionLogs($jadwalId, (string) $schedule['tugas_akhir_id']);
            if ($logs['closed_at'] !== null) {
                throw new RuntimeException('Sesi seminar proposal ini sudah ditutup.');
            }
            if ($logs['started_at'] !== null) {
                throw new RuntimeException('Sesi seminar proposal sudah dimulai sebelumnya.');
            }

            $timezone = new DateTimeZone(self::TIMEZONE);
            $now = new DateTimeImmutable('now', $timezone);
            $scheduledStart = DateTimeImmutable::createFromFormat(
                '!Y-m-d H:i',
                (string) $schedule['tanggal'] . ' ' . (string) $schedule['waktu_mulai'],
                $timezone
            );
            if (!($scheduledStart instanceof DateTimeImmutable) || $now < $scheduledStart) {
                throw new RuntimeException(
                    'Sesi seminar proposal baru dapat dimulai pada '
                    . $schedule['tanggal'] . ' pukul ' . $schedule['waktu_mulai'] . ' WIB.'
                );
            }

            $memberRows = $this->fetchSessionMembers($schedule, $jadwalId, false);
            $examiners = $this->fetchExaminers((string) $schedule['tugas_akhir_id']);

            // Pastikan seluruh anggota kelompok memiliki baris penguji untuk tugas_akhir masing-masing,
            // dan bersihkan draft nilai lama (jika ada percobaan seminar sebelumnya).
            foreach ($memberRows as $memberRow) {
                $memberTaId = (string) $memberRow['tugas_akhir_id'];
                $chairPengujiId = $this->syncExaminersForMember($memberTaId, $examiners, $dosenId);
                $this->softDeleteStaleScores($chairPengujiId);
            }

            $linkedJadwalIds = $this->getLinkedJadwalIds($jadwalId, array_column($memberRows, 'tugas_akhir_id'), $schedule);
            $startPlaceholders = implode(',', array_fill(0, count($linkedJadwalIds), '?'));
            $updJadwal = $this->db->prepare("
                UPDATE jadwal
                SET session_started = COALESCE(session_started, CURRENT_TIMESTAMP),
                    updated_at = CURRENT_TIMESTAMP
                WHERE id IN ($startPlaceholders)
            ");
            $updJadwal->execute($linkedJadwalIds);

            $payload = json_encode([
                'event'               => 'session_started',
                'jadwal_id'           => $jadwalId,
                'started_by_dosen_id' => $dosenId,
                'started_at'          => $now->format('Y-m-d H:i:sP'),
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
                $userId,
                'sempro',
                'Sesi Seminar Proposal telah dimulai',
                (string) $schedule['status_ta'],
                (string) $schedule['status_ta'],
                $recipientsStart,
                $payload
            );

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
     * Menyimpan draft penilaian dan catatan revisi selama sesi berlangsung (hanya Ketua Penguji).
     */
    public function saveDraft(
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
                throw new RuntimeException('Jadwal seminar proposal tidak ditemukan.', 404);
            }

            $this->assertChairExaminer((string) $schedule['tugas_akhir_id'], $dosenId);

            $logs = $this->getSessionLogs($jadwalId, (string) $schedule['tugas_akhir_id']);
            if ($logs['closed_at'] !== null || !$this->toBool($schedule['jadwal_aktif'] ?? false)) {
                throw new RuntimeException('Sesi seminar proposal sudah ditutup sehingga penilaian tidak dapat diubah.');
            }
            if ($logs['started_at'] === null) {
                throw new RuntimeException('Sesi seminar proposal belum dimulai. Mulai sesi terlebih dahulu sebelum mengisi penilaian.');
            }

            $rubrik = $this->fetchSemproRubrik((string) $schedule['tahun_akademik_id']);
            $components = $rubrik !== null ? $this->fetchRubrikComponents((string) $rubrik['id']) : [];
            if (empty($components)) {
                throw new RuntimeException('Rubrik penilaian seminar proposal belum tersedia atau belum memiliki komponen.');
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
                $scoredByCompId = [];
                foreach ($components as $component) {
                    $compId = (string) $component['id'];
                    $maxNilai = (float) $component['max_nilai'];
                    $raw = isset($memberScores[$compId]) ? trim((string) $memberScores[$compId]) : '';

                    if ($raw === '') {
                        continue;
                    }

                    $scoreValue = $this->parseValidatedScore($raw, $maxNilai, $memberName, (string) $component['nama']);
                    $scoredByCompId[$compId] = $scoreValue;
                    $filledCount++;
                }

                $this->saveSingleScoreRow(
                    $chairPengujiId,
                    $components,
                    $scoredByCompId,
                    $revisionNote
                );

                // Jika belum ada nilai yang diisi tapi ketua menulis catatan revisi, simpan draft catatan.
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
     * Menutup sesi seminar proposal, menyimpan seluruh nilai final & catatan revisi,
     * menentukan status Diterima/Tidak Diterima berdasarkan nilai minimum, memperbarui
     * status tugas akhir tiap mahasiswa, dan mengirimkan hasil langsung ke mahasiswa.
     */
    public function closeSession(
        string $jadwalId,
        string $dosenId,
        string $userId,
        array $scoresInput,
        array $revisionsInput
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
                throw new RuntimeException('Jadwal seminar proposal tidak ditemukan.', 404);
            }

            $this->assertChairExaminer((string) $schedule['tugas_akhir_id'], $dosenId);

            $logs = $this->getSessionLogs($jadwalId, (string) $schedule['tugas_akhir_id']);
            if ($logs['closed_at'] !== null || !$this->toBool($schedule['jadwal_aktif'] ?? false)) {
                throw new RuntimeException('Sesi seminar proposal sudah ditutup sebelumnya.');
            }
            if ($logs['started_at'] === null) {
                throw new RuntimeException('Sesi seminar proposal belum dimulai.');
            }

            $rubrik = $this->fetchSemproRubrik((string) $schedule['tahun_akademik_id']);
            $components = $rubrik !== null ? $this->fetchRubrikComponents((string) $rubrik['id']) : [];
            if (empty($components)) {
                throw new RuntimeException('Rubrik penilaian seminar proposal belum memiliki komponen penilaian.');
            }

            $maxScore = 0.0;
            foreach ($components as $component) {
                $maxScore += 5.0 * $this->resolveEffectiveBobot($component);
            }

            $minSemproRaw = $schedule['min_sempro'] ?? null;
            $minimumScore = ($minSemproRaw !== null && $minSemproRaw !== '')
                ? (float) $minSemproRaw
                : round($maxScore * 0.8, 2);

            $memberRows = $this->fetchSessionMembers($schedule, $jadwalId, false);
            if (empty($memberRows)) {
                throw new RuntimeException('Tidak ada mahasiswa terdaftar pada sesi seminar proposal ini.');
            }

            $linkedJadwalIds = $this->getLinkedJadwalIds($jadwalId, array_column($memberRows, 'tugas_akhir_id'), $schedule);

            $examiners = $this->fetchExaminers((string) $schedule['tugas_akhir_id']);
            $timezone = new DateTimeZone(self::TIMEZONE);
            $closedAtIso = (new DateTimeImmutable('now', $timezone))->format('Y-m-d H:i:sP');

            // Validasi terlebih dahulu seluruh nilai setiap mahasiswa sebelum mutasi DB
            $validatedByMember = [];
            foreach ($memberRows as $memberRow) {
                $memberTaId = (string) $memberRow['tugas_akhir_id'];
                $memberName = (string) $memberRow['nama_lengkap'];
                $memberScores = is_array($scoresInput[$memberTaId] ?? null) ? $scoresInput[$memberTaId] : [];
                $revisionNote = trim((string) ($revisionsInput[$memberTaId] ?? ''));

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

                    $scoreValue = $this->parseValidatedScore($raw, 5.0, $memberName, (string) $component['nama']);
                    $effBobot = $this->resolveEffectiveBobot($component);
                    $weightedVal = $this->computeWeightedComponentScore($scoreValue, $component);
                    $parsedScores[$compId] = [
                        'nama'      => (string) $component['nama'],
                        'skor'      => $scoreValue,
                        'bobot'     => $effBobot,
                        'nilai'     => $weightedVal,
                        'max_nilai' => 5,
                    ];
                    $totalScore += $weightedVal;
                }

                $validatedByMember[$memberTaId] = [
                    'row'           => $memberRow,
                    'scores'        => $parsedScores,
                    'total_score'   => round($totalScore, 2),
                    'revision_note' => $revisionNote,
                ];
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

            $resultsSummary = [];
            foreach ($validatedByMember as $memberTaId => $item) {
                $memberRow = $item['row'];
                $lockTaStmt->execute([$memberTaId]);
                $lockedTa = $lockTaStmt->fetch(PDO::FETCH_ASSOC);
                if (!$lockedTa) {
                    continue;
                }

                $oldStatus = (string) $lockedTa['status'];
                $memberTahunId = (string) ($lockedTa['tahun_akademik_id'] ?: $schedule['tahun_akademik_id']);
                $chairPengujiId = $this->syncExaminersForMember($memberTaId, $examiners, $dosenId);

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

                $totalScore = (float) $item['total_score'];
                $accepted = $totalScore >= $minimumScore;
                $statusLabel = $accepted ? 'Diterima' : 'Tidak Diterima';
                $newStatus = $accepted ? 'revisi_proposal' : 'bimbingan_proposal';
                $bimbinganSebelum = $this->countAcceptedSemproBimbingan($memberTaId, $memberTahunId);
                $minBimbinganBaru = $accepted ? null : ($bimbinganSebelum + 1);

                $advisorRejectionsBefore = (int) ($lockedTa['sempro_rejection_count'] ?? 0);
                $updateTaStmt->execute([$newStatus, $newStatus, $newStatus, $newStatus, $newStatus, $memberTaId]);

                $snapshotPayload = json_encode([
                    'event'                     => 'session_closed',
                    'jadwal_id'                 => $jadwalId,
                    'jadwal_ids'                => $linkedJadwalIds,
                    'status'                    => $statusLabel,
                    'total_score'               => $totalScore,
                    'minimum_score'             => $minimumScore,
                    'max_score'                 => $maxScore,
                    'bimbingan_sebelum'         => $bimbinganSebelum,
                    'min_bimbingan_baru'        => $minBimbinganBaru,
                    'advisor_rejections_before' => $advisorRejectionsBefore,
                    'catatan_revisi'            => $item['revision_note'],
                    'scores'                    => $item['scores'],
                    'closed_by_dosen_id'        => $dosenId,
                    'closed_at'                 => $closedAtIso,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                $updMemberJadwal->execute(array_merge([
                    $accepted ? 'lulus_revisi' : 'tidak_lulus',
                    $totalScore,
                    $snapshotPayload,
                    $accepted ? 'false' : 'true',
                    $memberTaId,
                ], $linkedJadwalIds));

                $dosenInfo = LogTugasAkhirModel::getDosenById($this->db, $dosenId);
                $taCtx = LogTugasAkhirModel::getTugasAkhirContext($this->db, $memberTaId);
                $dosenNama = (string) ($dosenInfo['nama_lengkap'] ?? 'Dosen Penguji');
                $mhsNama = (string) ($taCtx['mahasiswa_nama'] ?? (string) $memberRow['nama_lengkap']);
                $mhsRecipients = !empty($taCtx['mahasiswa_user_id'])
                    ? [['user_id' => (string) $taCtx['mahasiswa_user_id'], 'role' => 'mahasiswa', 'url' => '/mahasiswa/sempro/hasil']]
                    : [];
                LogTugasAkhirModel::notify(
                    $this->db,
                    $memberTaId,
                    $userId,
                    'sempro',
                    "{$dosenNama} mengirimkan hasil nilai akhir seminar proposal {$mhsNama} ({$statusLabel})",
                    $oldStatus,
                    $newStatus,
                    $mhsRecipients,
                    $snapshotPayload
                );

                $resultsSummary[] = [
                    'tugas_akhir_id'     => $memberTaId,
                    'nama'               => (string) $memberRow['nama_lengkap'],
                    'total_score'        => $totalScore,
                    'status'             => $statusLabel,
                    'new_ta_status'      => $newStatus,
                    'bimbingan_sebelum'  => $bimbinganSebelum,
                    'min_bimbingan_baru' => $minBimbinganBaru,
                ];
            }

            // Tutup jadwal dan jadwal saudara sekelompok terkait (status = FALSE, deleted_at tetap NULL sebagai penanda selesai)
            $closeJadwal = $this->db->prepare("
                UPDATE jadwal
                SET status = FALSE,
                    session_started = COALESCE(session_started, CURRENT_TIMESTAMP),
                    session_closed = COALESCE(session_closed, CURRENT_TIMESTAMP),
                    updated_at = CURRENT_TIMESTAMP
                WHERE id IN ($closePlaceholders)
            ");
            $closeJadwal->execute($linkedJadwalIds);

            if (!$hasOuterTx) {
                $this->db->commit();
            }

            return $resultsSummary;
        } catch (Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Ambil ringkasan status sesi penilaian untuk daftar jadwal dosen penguji.
     *
     * @param array<int, string> $jadwalIds
     * @return array<string, array{status: string, started_at: ?string, closed_at: ?string}>
     */
    public function getSessionStatusesForSchedules(array $jadwalIds): array
    {
        $jadwalIds = array_values(array_unique(array_filter($jadwalIds, static fn ($id): bool => Uuid::isValid((string) $id))));
        if (empty($jadwalIds)) {
            return [];
        }

        $linkedMap = $this->resolveLinkedJadwalIdsMap($jadwalIds);
        $allLinkedIds = [];
        $reverseIndex = [];
        foreach ($linkedMap as $targetId => $linkedIds) {
            foreach ($linkedIds as $lId) {
                $reverseIndex[$lId][$targetId] = true;
                $allLinkedIds[$lId] = true;
            }
        }

        $map = [];
        foreach ($jadwalIds as $id) {
            $map[$id] = [
                'status'     => 'belum_dimulai',
                'started_at' => null,
                'closed_at'  => null,
            ];
        }

        if (empty($allLinkedIds)) {
            return $map;
        }

        $allIdsList = array_keys($allLinkedIds);
        $placeholders = implode(', ', array_fill(0, count($allIdsList), '?'));
        $stmt = $this->db->prepare("
            SELECT id, session_started, session_closed
            FROM jadwal
            WHERE id IN ({$placeholders})
              AND deleted_at IS NULL
        ");
        $stmt->execute($allIdsList);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($rows as $row) {
            $jIdRow = (string) $row['id'];
            $targets = $reverseIndex[$jIdRow] ?? [];
            $startedAt = !empty($row['session_started']) ? (string) $row['session_started'] : null;
            $closedAt = !empty($row['session_closed']) ? (string) $row['session_closed'] : null;

            foreach ($targets as $targetId => $_true) {
                if ($startedAt !== null && $map[$targetId]['started_at'] === null) {
                    $map[$targetId]['started_at'] = $startedAt;
                }
                if ($closedAt !== null) {
                    $map[$targetId]['closed_at'] = $closedAt;
                    $map[$targetId]['status'] = 'ditutup';
                } elseif ($startedAt !== null && $map[$targetId]['closed_at'] === null) {
                    $map[$targetId]['status'] = 'berlangsung';
                }
            }
        }

        return $map;
    }

    /**
     * Petakan setiap jadwal sempro ke seluruh jadwal saudara satu kelompok pada sesi yang sama.
     *
     * @param array<int, string> $jadwalIds
     * @return array<string, array<int, string>>
     */
    public function resolveLinkedJadwalIdsMap(array $jadwalIds): array
    {
        $validIds = array_values(array_unique(array_filter($jadwalIds, static fn ($id): bool => is_string($id) && Uuid::isValid($id))));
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
              AND j.type = 'sempro'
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
              AND j.type = 'sempro'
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
            $snapStmt = $this->db->prepare("
                SELECT id AS jadwal_id, tugas_akhir_id, result_snapshot
                FROM jadwal
                WHERE type = 'sempro'
                  AND deleted_at IS NULL
                  AND result_snapshot IS NOT NULL
                  AND tugas_akhir_id IN ($taPlaceholders)
            ");
            $snapStmt->execute(array_keys($allTaIds));
            $snapRows = $snapStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            foreach ($snapRows as $sRow) {
                $payload = $this->decodeJson((string) ($sRow['result_snapshot'] ?? ''));
                $lTaId = (string) $sRow['tugas_akhir_id'];
                $lGroupId = $groupByTa[$lTaId] ?? '';
                $pIds = $this->extractPayloadJadwalIds($payload);
                $matchedCandId = (string) $sRow['jadwal_id'];
                if ($lGroupId === '' || empty($pIds)) {
                    continue;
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
                  AND type = 'sempro'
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
     * Ambil hasil seminar proposal terbaru milik mahasiswa (atau anggota kelompoknya)
     * untuk halaman Hasil Sempro mahasiswa.
     */
    public function getStudentSemproResult(string $mahasiswaId, ?string $selectedMemberId = null): ?array
    {
        if (!Uuid::isValid($mahasiswaId)) {
            return null;
        }

        $mhsStmt = $this->db->prepare("
            SELECT m.id AS mahasiswa_id, m.nama_lengkap, m.nim, m.kelompok_id,
                   ta.id AS tugas_akhir_id, ta.judul, ta.tahun_akademik_id, ta.status AS status_ta,
                   tak.tahun AS tahun_akademik_tahun, tak.semester AS tahun_akademik_semester,
                   tak.min_sempro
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

        // Cari jadwal sempro terbaru milik mahasiswa atau kelompoknya (baik masih aktif maupun sudah ditutup)
        $jadwalStmt = $this->db->prepare("
            SELECT j.id AS jadwal_id, j.tugas_akhir_id, j.status AS jadwal_aktif,
                   j.tanggal, j.waktu_mulai, j.waktu_selesai, j.tahun_akademik_id,
                   l.gedung, l.ruangan, l.jenis_pelaksanaan, l.link AS lokasi_link,
                   ta.judul,
                   tak.tahun AS tahun_akademik_tahun, tak.semester AS tahun_akademik_semester, tak.min_sempro
            FROM jadwal j
            JOIN tugas_akhir ta ON ta.id = j.tugas_akhir_id AND ta.deleted_at IS NULL
            LEFT JOIN mahasiswa m_owner ON m_owner.id = ta.mahasiswa_id AND m_owner.deleted_at IS NULL
            LEFT JOIN lokasi l ON l.id = j.lokasi_id AND l.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = j.tahun_akademik_id AND tak.deleted_at IS NULL
            WHERE j.deleted_at IS NULL
              AND j.type = 'sempro'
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

        $rubrik = $this->fetchSemproRubrik((string) $schedule['tahun_akademik_id']);
        $components = $rubrik !== null ? $this->fetchRubrikComponents((string) $rubrik['id']) : [];
        $maxScore = 0.0;
        foreach ($components as $comp) {
            $maxScore += 5.0 * $this->resolveEffectiveBobot($comp);
        }
        $minSempro = ($schedule['min_sempro'] !== null && $schedule['min_sempro'] !== '')
            ? (float) $schedule['min_sempro']
            : ($maxScore > 0 ? round($maxScore * 0.8, 2) : 0.0);

        $members = [];
        foreach ($memberRows as $index => $memberRow) {
            $mTaId = (string) $memberRow['tugas_akhir_id'];
            $mId = (string) $memberRow['mahasiswa_id'];
            $snap = $closedSnapshots[$mTaId] ?? null;

            $bimbinganSebelum = $snap !== null && isset($snap['bimbingan_sebelum'])
                ? (int) $snap['bimbingan_sebelum']
                : $this->countAcceptedSemproBimbingan($mTaId, (string) ($memberRow['tahun_akademik_id'] ?: $schedule['tahun_akademik_id']));

            $scoresList = [];
            $total = 0.0;
            $status = 'Menunggu';
            $revision = '';
            $memberMin = $minSempro;
            $memberMax = $maxScore;

            if ($sessionClosed && $snap !== null) {
                $snapScores = is_array($snap['scores'] ?? null) ? $snap['scores'] : [];
                foreach ($snapScores as $compData) {
                    $sVal = (float) ($compData['skor'] ?? 0);
                    $scoresList[] = [
                        'name'      => (string) ($compData['nama'] ?? '-'),
                        'score'     => $sVal,
                        'max_nilai' => (int) ($compData['max_nilai'] ?? 100),
                    ];
                }
                $total = (float) ($snap['total_score'] ?? 0);
                $memberMin = (float) ($snap['minimum_score'] ?? $minSempro);
                $memberMax = (float) ($snap['max_score'] ?? $maxScore);
                $status = (string) ($snap['status'] ?? ($total >= $memberMin ? 'Diterima' : 'Tidak Diterima'));
                $revision = (string) ($snap['catatan_revisi'] ?? '');
            } else {
                foreach ($components as $comp) {
                    $scoresList[] = [
                        'name'      => (string) $comp['nama'],
                        'score'     => 0,
                        'max_nilai' => (int) $comp['max_nilai'],
                    ];
                }
            }

            $members[] = [
                'id'              => $mId,
                'tugas_akhir_id'  => $mTaId,
                'storage_index'   => (string) $index,
                'student'         => (string) $memberRow['nama_lengkap'],
                'nim'             => (string) $memberRow['nim'],
                'guidance_before' => $bimbinganSebelum,
                'scores'          => $scoresList,
                'total'           => $total,
                'minimum_score'   => $memberMin,
                'max_score'       => $memberMax,
                'status'          => $status,
                'revision'        => $revision,
                'reviewer'        => $chairName,
                'reviewer_role'   => 'Ketua Penguji',
            ];
        }

        if (empty($members)) {
            return null;
        }

        $targetMemberId = $selectedMemberId ?: $mahasiswaId;
        $selected = $members[0];
        foreach ($members as $member) {
            if ($member['id'] === $targetMemberId) {
                $selected = $member;
                break;
            }
        }

        $selected['academic_year'] = $this->formatAcademicYear(
            isset($schedule['tahun_akademik_tahun']) ? (int) $schedule['tahun_akademik_tahun'] : null,
            $schedule['tahun_akademik_semester'] ?? null
        );
        $selected['topic'] = (string) ($schedule['judul'] ?? '-');
        $selected['date'] = (string) ($schedule['tanggal'] ?? '-');
        $selected['time'] = trim((string) ($schedule['waktu_mulai'] ?? '-') . '–' . (string) ($schedule['waktu_selesai'] ?? '-') . ' WIB');
        $selected['location'] = $this->formatLocationLabel($schedule);

        return [
            'result'           => $selected,
            'members'          => $members,
            'selectedMemberId' => $selected['id'],
            'sessionId'        => $jadwalId,
            'sessionClosed'    => $sessionClosed,
        ];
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

    private function assertChairExaminer(string $tugasAkhirId, string $dosenId): void
    {
        $examiners = $this->fetchExaminers($tugasAkhirId);
        foreach ($examiners as $examiner) {
            if ((string) $examiner['dosen_id'] === $dosenId) {
                if ($this->isChairRole((string) ($examiner['peran'] ?? ''))) {
                    return;
                }
                throw new RuntimeException('Hanya Ketua Penguji yang berwenang melakukan aksi ini.', 403);
            }
        }

        throw new RuntimeException('Anda tidak terdaftar sebagai dosen penguji pada jadwal ini.', 403);
    }

    private function syncExaminersForMember(string $memberTaId, array $scheduleExaminers, string $chairDosenId): string
    {
        $findStmt = $this->db->prepare("
            SELECT id, peran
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
            $existing = $findStmt->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                $rowId = (string) $existing['id'];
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

        return array_map(function (array $row): array {
            $rawBobot = (float) ($row['bobot'] ?? 0);
            $effBobot = ($rawBobot > 0 && $rawBobot <= 1.0) ? round($rawBobot * 100.0, 2) : ($rawBobot > 0 ? round($rawBobot, 2) : 1.0);
            return [
                'id'              => (string) $row['id'],
                'nama'            => (string) $row['nama'],
                'name'            => (string) $row['nama'],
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

        // Deduplikasi per mahasiswa (ambil tugas_akhir terbaru)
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
            $filtered = array_filter($byStudent, static function (array $member) use ($ownerTaId, $snapshots): bool {
                $taId = (string) $member['tugas_akhir_id'];
                return $taId === $ownerTaId || isset($snapshots[$taId]);
            });
            return array_values($filtered);
        }

        // Sesi belum ditutup: sertakan pemilik jadwal + anggota kelompok yang sedang tahap seminar_proposal
        $filtered = array_filter($byStudent, static function (array $member) use ($ownerTaId): bool {
            $taId = (string) $member['tugas_akhir_id'];
            $status = (string) ($member['status_ta'] ?? '');
            return $taId === $ownerTaId || $status === 'seminar_proposal';
        });

        return array_values($filtered);
    }

    /**
     * @return array{started_at: ?string, closed_at: ?string}
     */
    private function getSessionLogs(string $jadwalId, string $primaryTugasAkhirId): array
    {
        $linkedIds = $this->getLinkedJadwalIds($jadwalId);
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

    /**
     * @param array<int, string> $taskIds
     * @return array<string, array<string, mixed>>
     */
    private function getClosedSnapshotsByTask(string $jadwalId, array $taskIds): array
    {
        $taskIds = array_values(array_unique(array_filter(array_map('strval', $taskIds), static fn (string $id): bool => Uuid::isValid($id))));
        if (empty($taskIds)) {
            return [];
        }

        $linkedIds = $this->getLinkedJadwalIds($jadwalId, $taskIds);
        $taPlaceholders = implode(', ', array_fill(0, count($taskIds), '?'));
        $jPlaceholders = implode(', ', array_fill(0, count($linkedIds), '?'));
        $stmt = $this->db->prepare("
            SELECT tugas_akhir_id,
                   result_snapshot,
                   session_closed,
                   EXTRACT(EPOCH FROM (CURRENT_TIMESTAMP - session_closed)) AS age_seconds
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
            $decoded['age_seconds'] = isset($row['age_seconds']) ? (float) $row['age_seconds'] : self::NON_CHAIR_VIEW_DELAY_SECONDS;
            $snapshots[$taId] = $decoded;
        }

        return $snapshots;
    }

    private function fetchActiveScoresForExaminer(string $pengujiId, ?string $startedAt): array
    {
        $sql = '
            SELECT id,
                   komponen_penilaian_id,
                   komponen_nilai_sempro,
                   skor,
                   skor_rata,
                   catatan,
                   created_at,
                   updated_at,
                   EXTRACT(EPOCH FROM (CURRENT_TIMESTAMP - COALESCE(updated_at, created_at))) AS age_seconds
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

    private function fetchLatestDraftNote(string $tugasAkhirId, string $jadwalId): ?array
    {
        $linkedIds = $this->getLinkedJadwalIds($jadwalId, [$tugasAkhirId]);
        $ph = implode(',', array_fill(0, count($linkedIds), '?'));
        $stmt = $this->db->prepare("
            SELECT result_snapshot,
                   updated_at,
                   EXTRACT(EPOCH FROM (CURRENT_TIMESTAMP - COALESCE(updated_at, created_at))) AS age_seconds
            FROM jadwal
            WHERE tugas_akhir_id = ?
              AND id IN ($ph)
              AND deleted_at IS NULL
            ORDER BY COALESCE(updated_at, created_at) DESC
            LIMIT 1
        ");
        $stmt->execute(array_merge([$tugasAkhirId], $linkedIds));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row || empty($row['result_snapshot'])) {
            return null;
        }

        $decoded = $this->decodeJson((string) $row['result_snapshot']);
        if (isset($decoded['draft_note']) && is_array($decoded['draft_note'])) {
            $dn = $decoded['draft_note'];
            $updatedAt = (string) ($dn['updated_at'] ?? $row['updated_at'] ?? '');
            $age = $updatedAt !== '' ? max(0, time() - (strtotime($updatedAt) ?: time())) : (int) floor((float) ($row['age_seconds'] ?? self::NON_CHAIR_VIEW_DELAY_SECONDS));
            return [
                'note'        => (string) ($dn['catatan_revisi'] ?? ''),
                'created_at'  => $updatedAt,
                'age_seconds' => $age,
            ];
        }

        if (($decoded['event'] ?? '') === 'draft_note') {
            return [
                'note'        => (string) ($decoded['catatan_revisi'] ?? ''),
                'created_at'  => (string) ($decoded['updated_at'] ?? $row['updated_at'] ?? ''),
                'age_seconds' => isset($row['age_seconds']) ? (int) floor((float) $row['age_seconds']) : self::NON_CHAIR_VIEW_DELAY_SECONDS,
            ];
        }

        return null;
    }

    private function insertDraftNoteLog(string $tugasAkhirId, string $userId, string $statusTa, string $jadwalId, string $note): void
    {
        $payload = json_encode([
            'event'          => 'draft_note',
            'jadwal_id'      => $jadwalId,
            'catatan_revisi' => $note,
            'updated_at'     => date('Y-m-d H:i:sP'),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $linkedIds = $this->getLinkedJadwalIds($jadwalId, [$tugasAkhirId]);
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
            'Dosen menyimpan draf catatan Seminar Proposal',
            $statusTa,
            $statusTa,
            $recipients,
            $payload
        );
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

    private function toBool(mixed $value): bool
    {
        return in_array($value, [true, 1, '1', 't', 'true', 'TRUE'], true);
    }

    private function toTimestamp(?string $value): ?int
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        try {
            $dt = new DateTimeImmutable($value, new DateTimeZone(self::TIMEZONE));
            return $dt->getTimestamp();
        } catch (Throwable $e) {
            $ts = strtotime($value);
            return $ts !== false ? $ts : null;
        }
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
        $items = [];
        $primaryKomponenId = null;
        $sumSkor = 0.0;

        foreach ($components as $comp) {
            $compId = (string) ($comp['id'] ?? '');
            if ($compId === '' || !isset($scoresByCompId[$compId]) || $scoresByCompId[$compId] === '') {
                continue;
            }
            $val = round((float) $scoresByCompId[$compId], 2);
            $effBobot = $this->resolveEffectiveBobot($comp);
            $weightedVal = $this->computeWeightedComponentScore($val, $comp);
            if ($primaryKomponenId === null) {
                $primaryKomponenId = $compId;
            }
            $items[] = [
                'nama'  => (string) ($comp['nama'] ?? 'Komponen'),
                'skor'  => $val,
                'bobot' => $effBobot,
                'nilai' => $weightedVal,
            ];
            $sumSkor += $weightedVal;
        }

        if ($primaryKomponenId === null || empty($items)) {
            $this->softDeleteStaleScores($pengujiId);
            return;
        }

        $skor = round($sumSkor, 2);
        $divisor = max(1, count($components));
        $skorRata = round($skor / $divisor, 2);
        $jsonPayload = json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
        $normalizedNote = $catatan !== '' ? $catatan : null;

        $findStmt = $this->db->prepare('
            SELECT id, komponen_penilaian_id, komponen_nilai_sempro AS komponen_json, skor, skor_rata, catatan
            FROM nilai_sempro
            WHERE penguji_id = ?
              AND deleted_at IS NULL
            ORDER BY COALESCE(updated_at, created_at) DESC
        ');
        $findStmt->execute([$pengujiId]);
        $existingRows = $findStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        if (!empty($existingRows)) {
            $keepRow = $existingRows[0];
            $keepId = (string) $keepRow['id'];

            if (count($existingRows) > 1) {
                $cleanupStmt = $this->db->prepare('
                    UPDATE nilai_sempro
                    SET deleted_at = CURRENT_TIMESTAMP,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE penguji_id = ?
                      AND id <> ?
                      AND deleted_at IS NULL
                ');
                $cleanupStmt->execute([$pengujiId, $keepId]);
            }

            $existingJsonDecoded = json_decode((string) ($keepRow['komponen_json'] ?? '[]'), true);
            $sameJson = is_array($existingJsonDecoded)
                && $this->normalizeScoreItems($existingJsonDecoded) === $this->normalizeScoreItems($items);
            $samePrimary = (string) ($keepRow['komponen_penilaian_id'] ?? '') === $primaryKomponenId;
            $sameSkor = abs((float) ($keepRow['skor'] ?? -1) - $skor) < 0.005;
            $sameRata = abs((float) ($keepRow['skor_rata'] ?? -1) - $skorRata) < 0.005;
            $sameNote = ($keepRow['catatan'] ?? null) === $normalizedNote;

            if ($sameJson && $samePrimary && $sameSkor && $sameRata && $sameNote) {
                return;
            }

            $updStmt = $this->db->prepare('
                UPDATE nilai_sempro
                SET komponen_penilaian_id = ?,
                    komponen_nilai_sempro = ?,
                    skor = ?,
                    skor_rata = ?,
                    catatan = ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ');
            $updStmt->execute([
                $primaryKomponenId,
                $jsonPayload,
                $skor,
                $skorRata,
                $normalizedNote,
                $keepId,
            ]);
            return;
        }

        $insStmt = $this->db->prepare('
            INSERT INTO nilai_sempro (
                id, penguji_id, komponen_penilaian_id, catatan, komponen_nilai_sempro, skor, skor_rata, created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        ');
        $insStmt->execute([
            Uuid::uuid4()->toString(),
            $pengujiId,
            $primaryKomponenId,
            $normalizedNote,
            $jsonPayload,
            $skor,
            $skorRata,
        ]);
    }

    private function decodeComponentJsonRow(array $row, array $compIdByName): array
    {
        $rawJson = $row['komponen_nilai_sempro'] ?? null;
        if (is_string($rawJson)) {
            $decoded = json_decode($rawJson, true);
        } elseif (is_array($rawJson)) {
            $decoded = $rawJson;
        } else {
            $decoded = null;
        }

        if (!is_array($decoded) || empty($decoded)) {
            return [];
        }

        $mapped = [];
        foreach ($decoded as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $compId = '';
            if (!empty($entry['komponen_penilaian_id'])) {
                $compId = (string) $entry['komponen_penilaian_id'];
            } else {
                $nameKey = strtolower(trim((string) ($entry['nama'] ?? '')));
                if ($nameKey !== '' && isset($compIdByName[$nameKey])) {
                    $compId = $compIdByName[$nameKey];
                }
            }
            if ($compId !== '' && array_key_exists('skor', $entry)) {
                $mapped[$compId] = (float) $entry['skor'];
            }
        }

        return $mapped;
    }

    private function buildComponentNameMap(array $components): array
    {
        $map = [];
        foreach ($components as $comp) {
            $id = (string) ($comp['id'] ?? '');
            $nameKey = strtolower(trim((string) ($comp['nama'] ?? '')));
            if ($id !== '' && $nameKey !== '' && !isset($map[$nameKey])) {
                $map[$nameKey] = $id;
            }
        }
        return $map;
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
