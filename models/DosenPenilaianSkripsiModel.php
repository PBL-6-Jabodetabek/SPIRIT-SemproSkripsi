<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/LogTugasAkhirModel.php';
require_once __DIR__ . '/SuratKeputusanModel.php';

use Ramsey\Uuid\Uuid;

class DosenPenilaianSkripsiModel
{
    public const TIMEZONE = 'Asia/Jakarta';
    public const NON_CHAIR_VIEW_DELAY_SECONDS = 10;

    public const EVENT_SESSION_STARTED = 'Mulai Sesi Sidang Skripsi';
    public const EVENT_DRAFT_SENT = 'Draf Hasil Sidang Skripsi Dikirim ke Mahasiswa';
    public const EVENT_RESULT_ACCEPTED = 'Hasil Sidang Skripsi: Diterima';
    public const EVENT_RESULT_REJECTED = 'Hasil Sidang Skripsi: Tidak Diterima';
    public const EVENT_DRAFT_NOTE = 'Draft Catatan Revisi Skripsi';

    private const LOCKED_POST_SKRIPSI_STATUSES = [
        'lulus',
        'tidak_lulus',
    ];

    private PDO $db;

    /**
     * Menginisialisasi koneksi database untuk model penilaian sidang skripsi dosen.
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
     * Mengambil data status tugas akhir terbaru milik mahasiswa.
     *
     * @param string $mahasiswaId ID mahasiswa (UUID).
     * @return array|null Data ringkas tugas akhir (id, judul, status) jika ada, atau null jika tidak ditemukan.
     */
    public function getLatestTugasAkhirStatus(string $mahasiswaId): ?array
    {
        if (!Uuid::isValid($mahasiswaId)) {
            return null;
        }

        $stmt = $this->db->prepare('SELECT id, judul, status FROM tugas_akhir WHERE mahasiswa_id = ? AND deleted_at IS NULL ORDER BY created_at DESC LIMIT 1');
        $stmt->execute([$mahasiswaId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Ambil seluruh data sesi penilaian sidang skripsi untuk halaman form penilaian dosen penguji.
     * Mengembalikan null jika jadwal tidak ditemukan, atau ['authorized' => false] jika dosen bukan penguji.
     */
    public function getGradingSession(string $jadwalId, string $dosenId, ?string $viewDosenId = null): ?array
    {
        if (!Uuid::isValid($jadwalId) || !Uuid::isValid($dosenId)) {
            return null;
        }

        $schedule = $this->fetchSchedule($jadwalId);
        if ($schedule === null) {
            return null;
        }

        $panelAssessors = $this->fetchPanelAssessors($schedule, (string) $schedule['tugas_akhir_id']);
        $memberRowsPreview = null;

        $timezone = new DateTimeZone(self::TIMEZONE);
        $now = new DateTimeImmutable('now', $timezone);

        $sessionLogs = $this->getSessionLogs($jadwalId, (string) $schedule['tugas_akhir_id']);
        $startedAt = $sessionLogs['started_at'];
        $closedAt = $sessionLogs['closed_at'];
        $isClosed = $closedAt !== null;
        $isStarted = $startedAt !== null || $isClosed;

        $memberRows = $this->fetchSessionMembers($schedule, $jadwalId, $isClosed);

        $currentAssessor = null;
        foreach ($panelAssessors as $assessor) {
            if ((string) $assessor['dosen_id'] === $dosenId) {
                $currentAssessor = $assessor;
                break;
            }
        }
        // Cek pula pembimbing anggota kelompok apabila berbeda dengan pemilik jadwal utama
        if ($currentAssessor === null) {
            foreach ($memberRows as $mRow) {
                $mAssessors = $this->fetchPanelAssessors($schedule, (string) $mRow['tugas_akhir_id'], $mRow);
                foreach ($mAssessors as $assessor) {
                    if ((string) $assessor['dosen_id'] === $dosenId) {
                        $currentAssessor = $assessor;
                        break 2;
                    }
                }
            }
        }

        if ($currentAssessor === null) {
            return ['authorized' => false];
        }

        $activeAssessorDosenId = $dosenId;
        $activeAssessor = $currentAssessor;
        if ($viewDosenId !== null && Uuid::isValid($viewDosenId) && $viewDosenId !== $dosenId) {
            foreach ($panelAssessors as $assessor) {
                if ((string) $assessor['dosen_id'] === $viewDosenId) {
                    $activeAssessorDosenId = $viewDosenId;
                    $activeAssessor = $assessor;
                    break;
                }
            }
            if ($activeAssessorDosenId !== $viewDosenId) {
                foreach ($memberRows as $mRow) {
                    $mAssessors = $this->fetchPanelAssessors($schedule, (string) $mRow['tugas_akhir_id'], $mRow);
                    foreach ($mAssessors as $assessor) {
                        if ((string) $assessor['dosen_id'] === $viewDosenId) {
                            $activeAssessorDosenId = $viewDosenId;
                            $activeAssessor = $assessor;
                            break 2;
                        }
                    }
                }
            }
        }
        $isViewingOwn = ($activeAssessorDosenId === $dosenId);

        $isChair = !empty($currentAssessor['is_chair']);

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

        $maxScore = $this->getNormalizedMaxScore($components);
        $minSkripsiRaw = $schedule['min_skripsi'] ?? null;
        $minimumConfigured = $minSkripsiRaw !== null && $minSkripsiRaw !== '';
        $minimumScore = $minimumConfigured
            ? (float) $minSkripsiRaw
            : round($maxScore * 0.8, 2);

        $closedSnapshots = $isClosed ? $this->getClosedSnapshotsByTask($jadwalId, array_column($memberRows, 'tugas_akhir_id')) : [];
        $draftSentSnapshots = !$isClosed ? $this->getDraftSentSnapshotsByTask($jadwalId, array_column($memberRows, 'tugas_akhir_id')) : [];

        $delayPending = false;
        $delayRemainingSeconds = 0;

        $members = [];
        $draftSentToAny = false;
        $hasPassingMember = false;
        $allDraftEligibleConfirmed = true;
        foreach ($memberRows as $memberRow) {
            $memberTaId = (string) $memberRow['tugas_akhir_id'];
            $memberTahunId = (string) ($memberRow['tahun_akademik_id'] ?: $schedule['tahun_akademik_id']);
            $snapshot = $closedSnapshots[$memberTaId] ?? null;

            $bimbinganSebelum = $snapshot !== null && isset($snapshot['bimbingan_sebelum'])
                ? (int) $snapshot['bimbingan_sebelum']
                : $this->countAcceptedSkripsiBimbingan($memberTaId, $memberTahunId);

            $memberPanelAssessors = $this->fetchPanelAssessors($schedule, $memberTaId, $memberRow);

            $scores = [];
            $revision = '';
            $statusHasil = null;
            $keputusanFinal = null;
            $minBimbinganBaru = null;
            $assessorBreakdowns = [];
            $assessorsSum = 0.0;
            $allAssessorsFilled = true;

            if ($snapshot !== null) {
                $snapAssessors = is_array($snapshot['assessors'] ?? null) ? $snapshot['assessors'] : [];
                $foundSelfInSnap = false;

                if (!empty($snapAssessors)) {
                    foreach ($snapAssessors as $sAssessor) {
                        $sDosenId = (string) ($sAssessor['dosen_id'] ?? '');
                        $sScore = (float) ($sAssessor['total_score'] ?? 0);
                        $assessorsSum += $sScore;
                        $assessorBreakdowns[] = [
                            'dosen_id'    => $sDosenId,
                            'nama'        => (string) ($sAssessor['nama'] ?? 'Dosen'),
                            'peran'       => (string) ($sAssessor['peran'] ?? 'Penilai'),
                            'role_key'    => (string) ($sAssessor['role_key'] ?? ''),
                            'is_chair'    => !empty($sAssessor['is_chair']),
                            'total_score' => round($sScore, 2),
                            'all_filled'     => true,
                            'filled_count'   => count($components),
                            'catatan_revisi' => (string) ($sAssessor['catatan_revisi'] ?? ''),
                            'scores'         => is_array($sAssessor['scores'] ?? null) ? $sAssessor['scores'] : [],
                        ];

                        if ($sDosenId === $activeAssessorDosenId) {
                            $foundSelfInSnap = true;
                            $revision = (string) ($sAssessor['catatan_revisi'] ?? '');
                            if (isset($sAssessor['scores']) && is_array($sAssessor['scores'])) {
                                foreach ($sAssessor['scores'] as $compId => $scoreInfo) {
                                    $scores[(string) $compId] = is_array($scoreInfo) && isset($scoreInfo['skor'])
                                        ? (string) $scoreInfo['skor']
                                        : (string) $scoreInfo;
                                }
                            }
                        }
                    }
                }

                if (!$foundSelfInSnap && isset($snapshot['scores']) && is_array($snapshot['scores'])) {
                    foreach ($snapshot['scores'] as $compId => $scoreInfo) {
                        $scores[(string) $compId] = is_array($scoreInfo) && isset($scoreInfo['skor'])
                            ? (string) $scoreInfo['skor']
                            : (string) $scoreInfo;
                    }
                    $revision = (string) ($snapshot['catatan_revisi'] ?? '');
                }

                $assessorsSum = isset($snapshot['total_sum_4_assessors'])
                    ? (float) $snapshot['total_sum_4_assessors']
                    : round($assessorsSum, 2);
                $assessorsAverage = (float) ($snapshot['total_score'] ?? round($assessorsSum / 4, 2));
                $statusHasil = (string) ($snapshot['status'] ?? '');
                $keputusanFinal = isset($snapshot['keputusan_final']) ? (string) $snapshot['keputusan_final'] : null;
                if (isset($snapshot['min_bimbingan_baru'])) {
                    $minBimbinganBaru = (int) $snapshot['min_bimbingan_baru'];
                }
            } else {
                foreach ($memberPanelAssessors as $assessor) {
                    $aDosenId = (string) $assessor['dosen_id'];
                    $aScoreRows = $this->fetchScoresForMember($memberTaId, $aDosenId);
                    $extracted = $this->extractSimpleScoresFromRows($aScoreRows, $components);
                    $aScores = [];
                    foreach ($extracted['scores'] as $cId => $val) {
                        $aScores[(string) $cId] = (string) $val;
                    }
                    $aNote = $extracted['note'];
                    $aFilledCount = 0;

                    foreach ($components as $comp) {
                        $cId = (string) $comp['id'];
                        if (isset($aScores[$cId]) && $aScores[$cId] !== '') {
                            $aFilledCount++;
                        }
                    }

                    if ($aNote === '') {
                        $draftNoteRow = $this->fetchLatestDraftNote($memberTaId, $jadwalId, $aDosenId);
                        if ($draftNoteRow !== null) {
                            $aNote = $draftNoteRow['note'];
                        }
                    }

                    $aAllFilled = count($components) > 0 && $aFilledCount === count($components);
                    $aBreakdown = $this->calculateNaNbTotal($components, $aScores);
                    $aTotal = $aBreakdown['total'];
                    $assessorsSum += $aTotal;
                    if (!$aAllFilled) {
                        $allAssessorsFilled = false;
                    }

                    $assessorBreakdowns[] = [
                        'dosen_id'       => $aDosenId,
                        'nama'           => (string) $assessor['nama'],
                        'peran'          => (string) $assessor['peran'],
                        'role_key'       => (string) $assessor['role_key'],
                        'is_chair'       => !empty($assessor['is_chair']),
                        'na'             => $aBreakdown['na'],
                        'nb'             => $aBreakdown['nb'],
                        'total_score'    => round($aTotal, 2),
                        'all_filled'     => $aAllFilled,
                        'filled_count'   => $aFilledCount,
                        'catatan_revisi' => $aNote,
                        'scores'         => $aScores,
                    ];

                    if ($aDosenId === $activeAssessorDosenId) {
                        $scores = $aScores;
                        $revision = $aNote;
                    }
                }

                $assessorsSum = round($assessorsSum, 2);
                $assessorsAverage = round($assessorsSum / 4, 2);
            }

            $panelAgg = $this->calculatePanelAggregation($assessorBreakdowns);
            $nrpScore = $panelAgg['nrp'];
            $nrbScore = $panelAgg['nrb'];
            $nsScore  = $panelAgg['ns'];
            $mutuInfo = $panelAgg['mutu'];

            $filledCount = 0;
            foreach ($components as $component) {
                $compId = (string) $component['id'];
                if (isset($scores[$compId]) && $scores[$compId] !== '') {
                    $filledCount++;
                }
            }
            $ownBreakdown = $this->calculateNaNbTotal($components, $scores);
            $totalScore = $ownBreakdown['total'];
            $allFilled = count($components) > 0 && $filledCount === count($components);

            if ($statusHasil === null && $isClosed && $allFilled) {
                $statusHasil = $nsScore >= $minimumScore ? 'Diterima' : 'Tidak Diterima';
                if ($statusHasil === 'Tidak Diterima') {
                    $minBimbinganBaru = $bimbinganSebelum + 1;
                }
            }

            $draftSnap = $draftSentSnapshots[$memberTaId] ?? null;
            $draftSent = $draftSnap !== null;
            $confirmInfo = null;
            if ($draftSent) {
                $draftSentToAny = true;
                $confirmInfo = $this->getStudentConfirmationForTask($memberTaId, (string) ($draftSnap['sent_at'] ?? ''));
                if ($keputusanFinal === null && isset($draftSnap['keputusan_final'])) {
                    $keputusanFinal = (string) $draftSnap['keputusan_final'];
                }
            } elseif ($isClosed) {
                $confirmInfo = $this->getStudentConfirmationForTask($memberTaId);
            }

            $studentConfirmed = $confirmInfo !== null;
            $confirmationAction = $confirmInfo !== null ? (string) ($confirmInfo['action'] ?? '') : '';
            $effectiveTotalForMin = $allAssessorsFilled ? $nsScore : $totalScore;
            $meetsMinimum = $effectiveTotalForMin >= $minimumScore;
            if ($meetsMinimum) {
                $hasPassingMember = true;
                if (!$isClosed && (!$draftSent || !$studentConfirmed)) {
                    $allDraftEligibleConfirmed = false;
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
                'hidden_score_components'  => [],
                'revision'                 => $revision,
                'revision_hidden_by_delay' => false,
                'na'                       => $ownBreakdown['na'],
                'nb'                       => $ownBreakdown['nb'],
                'total_score'              => $totalScore,
                'assessors'                => $assessorBreakdowns,
                'assessors_sum'            => $assessorsSum,
                'assessors_average'        => $assessorsAverage,
                'nrp'                      => $nrpScore,
                'nrb'                      => $nrbScore,
                'ns'                       => $nsScore,
                'angka_mutu'               => $mutuInfo['angka'],
                'huruf_mutu'               => $mutuInfo['huruf'],
                'all_assessors_filled'     => $allAssessorsFilled && count($memberPanelAssessors) >= 4,
                'filled_count'             => $filledCount,
                'component_count'          => count($components),
                'all_filled'               => $allFilled,
                'meets_minimum'            => $meetsMinimum,
                'status_hasil'             => $statusHasil,
                'keputusan_final'          => $keputusanFinal,
                'draft_sent'               => $draftSent,
                'draft_sent_at'            => $draftSnap['sent_at'] ?? null,
                'student_confirmed'        => $studentConfirmed,
                'confirmation_action'      => $confirmationAction,
                'confirmation_at'          => $confirmInfo['created_at'] ?? null,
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
                'examiners'          => $panelAssessors,
            ],
            'components'            => $components,
            'isChair'               => $isChair,
            'examinerRoleLabel'     => (string) ($currentAssessor['peran'] ?? ($isChair ? 'Ketua Penguji' : 'Anggota Penguji')),
            'loggedInDosenId'       => $dosenId,
            'activeAssessorDosenId' => $activeAssessorDosenId,
            'activeAssessor'        => $activeAssessor,
            'isViewingOwn'          => $isViewingOwn,
            'isStarted'             => $isStarted,
            'isClosed'              => $isClosed,
            'canStart'              => $canStart,
            'timeReached'           => $timeReached,
            'viewDelaySeconds'      => self::NON_CHAIR_VIEW_DELAY_SECONDS,
            'delayPending'              => $delayPending,
            'delayRemainingSeconds'     => $delayRemainingSeconds,
            'draftSentToAny'            => $draftSentToAny,
            'hasPassingMember'          => $hasPassingMember,
            'allDraftEligibleConfirmed' => $allDraftEligibleConfirmed,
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
                $this->softDeleteStaleScoresForTask($mTaId);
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

            foreach ($memberRows as $member) {
                $mTaId = (string) $member['tugas_akhir_id'];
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
                    $userId,
                    'skripsi',
                    'Sesi Sidang Skripsi telah dimulai',
                    (string) $member['status_ta'],
                    (string) $member['status_ta'],
                    $recipientsStart,
                    json_encode([
                        'event'               => 'session_started',
                        'jadwal_id'           => $jadwalId,
                        'started_by_dosen_id' => $dosenId,
                        'started_at'          => $now->format('Y-m-d H:i:sP'),
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                );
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
     * Menyimpan draft nilai & catatan revisi oleh salah satu dari 4 dosen penilai
     * (Ketua Penguji, Penguji 2, Penguji 3, atau Dosen Pembimbing).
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

            $memberRows = $this->fetchSessionMembers($schedule, $jadwalId, false);
            $assessorInfo = $this->assertPanelAssessor($schedule, $dosenId, $memberRows);

            $logs = $this->getSessionLogs($jadwalId, (string) $schedule['tugas_akhir_id']);
            if ($logs['closed_at'] !== null || !$this->toBool($schedule['jadwal_aktif'] ?? false)) {
                throw new RuntimeException('Sesi sidang skripsi sudah ditutup sehingga penilaian tidak dapat diubah.');
            }
            if ($logs['started_at'] === null) {
                throw new RuntimeException('Sesi sidang skripsi belum dimulai. Ketua Penguji harus memulai sesi terlebih dahulu sebelum mengisi penilaian.');
            }

            $draftSentSnapshots = $this->getDraftSentSnapshotsByTask($jadwalId, array_column($memberRows, 'tugas_akhir_id'));
            foreach ($memberRows as $memberRow) {
                $memberTaId = (string) $memberRow['tugas_akhir_id'];
                $memberName = (string) $memberRow['nama_lengkap'];
                $memberStatusTa = (string) ($memberRow['status_ta'] ?? '');
                if (in_array($memberStatusTa, ['revisi_skripsi', 'lulus', 'tidak_lulus'], true)) {
                    throw new RuntimeException("Penilaian untuk mahasiswa {$memberName} sudah dikunci pada tahap {$memberStatusTa}.");
                }
                $draftSnap = $draftSentSnapshots[$memberTaId] ?? null;
                if ($draftSnap !== null) {
                    $confirmInfo = $this->getStudentConfirmationForTask($memberTaId, (string) ($draftSnap['sent_at'] ?? ''));
                    $confirmAction = $confirmInfo !== null ? strtolower(trim((string) ($confirmInfo['action'] ?? ''))) : '';
                    if ($confirmAction === 'terima') {
                        throw new RuntimeException("Draf hasil sidang untuk mahasiswa {$memberName} sudah dikonfirmasi Terima oleh mahasiswa sehingga nilai dan catatan tidak dapat diubah lagi.");
                    }
                    if ($confirmAction !== 'tolak') {
                        throw new RuntimeException("Draf hasil sidang untuk mahasiswa {$memberName} sudah dikirim dan sedang menunggu konfirmasi mahasiswa. Nilai dan catatan hanya dapat diubah jika mahasiswa memilih Tolak.");
                    }
                }
            }

            $rubrik = $this->fetchSkripsiRubrik((string) $schedule['tahun_akademik_id']);
            $components = $rubrik !== null ? $this->fetchRubrikComponents((string) $rubrik['id']) : [];
            if (empty($components)) {
                throw new RuntimeException('Rubrik penilaian sidang skripsi belum tersedia atau belum memiliki komponen. Silakan hubungi Admin untuk memperbaiki rubrik penilaian.');
            }

            $examiners = $this->fetchExaminers((string) $schedule['tugas_akhir_id']);
            $chairDosenId = null;
            foreach ($examiners as $ex) {
                if ($this->isChairRole((string) ($ex['peran'] ?? ''))) {
                    $chairDosenId = (string) $ex['dosen_id'];
                    break;
                }
            }

            $roleForDb = !empty($assessorInfo['is_chair'])
                ? 'ketua'
                : (($assessorInfo['role_key'] ?? '') === 'pembimbing' ? 'pembimbing' : 'anggota');

            $savedSummary = [];
            foreach ($memberRows as $memberRow) {
                $memberTaId = (string) $memberRow['tugas_akhir_id'];
                $memberName = (string) $memberRow['nama_lengkap'];

                $memberPanel = $this->fetchPanelAssessors($schedule, $memberTaId, $memberRow);
                $memberAssessor = null;
                foreach ($memberPanel as $pa) {
                    if ((string) ($pa['dosen_id'] ?? '') === $dosenId) {
                        $memberAssessor = $pa;
                        break;
                    }
                }
                if ($memberAssessor === null) {
                    continue;
                }

                $memberRoleForDb = !empty($memberAssessor['is_chair'])
                    ? 'ketua'
                    : (($memberAssessor['role_key'] ?? '') === 'pembimbing' ? 'pembimbing' : 'anggota');

                if ($chairDosenId !== null) {
                    $this->syncExaminersForMember($memberTaId, $examiners, $chairDosenId);
                }
                $myPengujiId = $this->ensurePengujiRowForDosen($memberTaId, $dosenId, $memberRoleForDb);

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

                    $minNilai = (float) ($component['min_nilai'] ?? 0);
                    $scoreValue = $this->parseValidatedScore($raw, $maxNilai, $memberName, (string) $component['nama'], $minNilai);
                    $scoredByCompId[$compId] = $scoreValue;
                    $filledCount++;
                }

                $this->saveSingleScoreRow(
                    $myPengujiId,
                    $components,
                    $scoredByCompId,
                    $revisionNote
                );

                if ($filledCount === 0 && $revisionNote !== '') {
                    $latestDraftNote = $this->fetchLatestDraftNote($memberTaId, $jadwalId, $dosenId);
                    if ($latestDraftNote === null || $latestDraftNote['note'] !== $revisionNote) {
                        $this->insertDraftNoteLog($memberTaId, $userId, (string) $memberRow['status_ta'], $jadwalId, $revisionNote, $dosenId);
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
     * Menutup sesi sidang skripsi, menyimpan seluruh nilai final & catatan revisi,
     * menentukan status Diterima/Tidak Diterima berdasarkan nilai minimum min_skripsi,
     * memperbarui status tugas akhir (Lulus -> revisi_skripsi, Tidak Lulus -> bimbingan_skripsi),
     * dan mengirimkan hasil langsung ke mahasiswa.
     */
    public function closeSession(
        string $jadwalId,
        string $dosenId,
        string $userId,
        array $scoresInput = [],
        array $revisionsInput = [],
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

            $maxScore = $this->getNormalizedMaxScore($components);

            $minSkripsiRaw = $schedule['min_skripsi'] ?? null;
            $minimumScore = ($minSkripsiRaw !== null && $minSkripsiRaw !== '')
                ? (float) $minSkripsiRaw
                : round($maxScore * 0.8, 2);

            $memberRows = $this->fetchSessionMembers($schedule, $jadwalId, false);
            if (empty($memberRows)) {
                throw new RuntimeException('Tidak ada mahasiswa terdaftar pada sesi sidang skripsi ini.');
            }

            $linkedJadwalIds = $this->getLinkedJadwalIds($jadwalId, array_column($memberRows, 'tugas_akhir_id'), $schedule);
            $draftSentSnapshots = $this->getDraftSentSnapshotsByTask($jadwalId, array_column($memberRows, 'tugas_akhir_id'));

            $examiners = $this->fetchExaminers((string) $schedule['tugas_akhir_id']);
            $timezone = new DateTimeZone(self::TIMEZONE);
            $closedAtIso = (new DateTimeImmutable('now', $timezone))->format('Y-m-d H:i:sP');

            // Finalisasi 100% bersumber dari snapshot draf terkonfirmasi (atau nilai tersimpan di DB jika < nilai minimum tanpa draf).
            // Seluruh payload POST ($scoresInput, $revisionsInput, $decisionsInput) diabaikan untuk mencegah tampering.
            $validatedByMember = [];
            foreach ($memberRows as $memberRow) {
                $memberTaId = (string) $memberRow['tugas_akhir_id'];
                $memberName = (string) $memberRow['nama_lengkap'];
                $memberStatusTa = (string) ($memberRow['status_ta'] ?? '');
                $draftSnap = $draftSentSnapshots[$memberTaId] ?? null;

                if ($draftSnap !== null) {
                    $confirmInfo = $this->getStudentConfirmationForTask($memberTaId, (string) ($draftSnap['sent_at'] ?? ''));
                    if ($confirmInfo === null && !in_array($memberStatusTa, ['revisi_skripsi', 'lulus'], true)) {
                        throw new RuntimeException(
                            "Mahasiswa {$memberName} belum mengonfirmasi draf hasil sidang. Tunggu konfirmasi Terima/Tolak sebelum menetapkan hasil akhir."
                        );
                    }

                    $confirmAction = $confirmInfo !== null ? strtolower(trim((string) ($confirmInfo['action'] ?? ''))) : 'terima';
                    $assessorSnapshots = is_array($draftSnap['assessors'] ?? null) ? $draftSnap['assessors'] : [];
                    $averagedScores = is_array($draftSnap['scores'] ?? null) ? $draftSnap['scores'] : [];
                    $revisionsList = is_array($draftSnap['revisions'] ?? null) ? $draftSnap['revisions'] : [];
                    $combinedRevisionText = (string) ($draftSnap['catatan_revisi'] ?? '');
                    $finalAverageScore = (float) ($draftSnap['total_score'] ?? 0);
                    $sumFourScores = (float) ($draftSnap['total_sum_4_assessors'] ?? $finalAverageScore);
                    $draftDecision = trim((string) ($draftSnap['keputusan_final'] ?? ''));

                    $hasSnapNrp = isset($draftSnap['nrp']) && $draftSnap['nrp'] !== null;
                    $hasSnapNrb = isset($draftSnap['nrb']) && $draftSnap['nrb'] !== null;
                    $draftAgg = (!$hasSnapNrp || !$hasSnapNrb) && !empty($assessorSnapshots)
                        ? $this->calculatePanelAggregation($assessorSnapshots)
                        : null;
                    $nrpVal = $hasSnapNrp ? (float) $draftSnap['nrp'] : ($draftAgg['nrp'] ?? null);
                    $nrbVal = $hasSnapNrb ? (float) $draftSnap['nrb'] : ($draftAgg['nrb'] ?? null);
                    $nsVal = isset($draftSnap['ns']) && $draftSnap['ns'] !== null
                        ? (float) $draftSnap['ns']
                        : ($draftAgg['ns'] ?? $finalAverageScore);
                    $mutuFallback = self::calculateMutu((float) $nsVal);
                    $angkaMutuVal = isset($draftSnap['angka_mutu']) && $draftSnap['angka_mutu'] !== null
                        ? (float) $draftSnap['angka_mutu']
                        : $mutuFallback['angka'];
                    $hurufMutuVal = isset($draftSnap['huruf_mutu']) && trim((string) $draftSnap['huruf_mutu']) !== ''
                        ? (string) $draftSnap['huruf_mutu']
                        : $mutuFallback['huruf'];

                    $validatedByMember[$memberTaId] = [
                        'row'                 => $memberRow,
                        'has_draft_snapshot'  => true,
                        'confirm_action'      => $confirmAction,
                        'draft_decision'      => $draftDecision,
                        'scores'              => $averagedScores,
                        'assessors'           => $assessorSnapshots,
                        'total_sum'           => $sumFourScores,
                        'total_score'         => $nsVal,
                        'nrp'                 => $nrpVal,
                        'nrb'                 => $nrbVal,
                        'ns'                  => $nsVal,
                        'angka_mutu'          => $angkaMutuVal,
                        'huruf_mutu'          => $hurufMutuVal,
                        'revisions'           => $revisionsList,
                        'revision_note'       => $combinedRevisionText,
                    ];
                    continue;
                }

                $memberPanel = $this->fetchPanelAssessors($schedule, $memberTaId, $memberRow);
                if (count($memberPanel) < 4) {
                    throw new RuntimeException("Susunan 4 penilai (Ketua Penguji, Penguji 2, Penguji 3, dan Dosen Pembimbing) untuk mahasiswa {$memberName} belum lengkap.");
                }

                $assessorSnapshots = [];
                $revisionsList = [];
                $sumFourScores = 0.0;
                $componentSums = [];
                foreach ($components as $comp) {
                    $componentSums[(string) $comp['id']] = 0.0;
                }

                foreach ($memberPanel as $assessor) {
                    $aDosenId = (string) $assessor['dosen_id'];
                    $aPeran = (string) $assessor['peran'];
                    $aNama = (string) $assessor['nama'];

                    $aScoreRows = $this->fetchScoresForMember($memberTaId, $aDosenId);
                    $extracted = $this->extractSimpleScoresFromRows($aScoreRows, $components);
                    $aScoreMap = $extracted['scores'];
                    $aNote = $extracted['note'];
                    if ($aNote === '') {
                        $draftNote = $this->fetchLatestDraftNote($memberTaId, $jadwalId, $aDosenId);
                        if ($draftNote !== null) {
                            $aNote = trim((string) $draftNote['note']);
                        }
                    }

                    foreach ($components as $comp) {
                        $cId = (string) $comp['id'];
                        if (!isset($aScoreMap[$cId])) {
                            throw new RuntimeException(
                                "Penilaian dari {$aPeran} ({$aNama}) untuk mahasiswa {$memberName} belum lengkap (komponen \"{$comp['nama']}\" belum diisi). Keempat penilai wajib menyimpan nilai terlebih dahulu."
                            );
                        }
                    }

                    $aTotal = $this->calculateWeightedScore($components, $aScoreMap);
                    $sumFourScores += $aTotal;

                    $aParsedScores = [];
                    foreach ($components as $comp) {
                        $cId = (string) $comp['id'];
                        $val = round((float) $aScoreMap[$cId], 2);
                        $componentSums[$cId] += $val;
                        $aParsedScores[$cId] = [
                            'nama'          => (string) $comp['nama'],
                            'parameter_uji' => $comp['parameter_uji'] ?? null,
                            'skor'          => $val,
                            'max_nilai'     => (int) $comp['max_nilai'],
                        ];
                    }

                    $assessorSnapshots[] = [
                        'dosen_id'       => $aDosenId,
                        'nama'           => $aNama,
                        'peran'          => $aPeran,
                        'role_key'       => (string) ($assessor['role_key'] ?? ''),
                        'is_chair'       => !empty($assessor['is_chair']),
                        'total_score'    => $aTotal,
                        'catatan_revisi' => $aNote,
                        'scores'         => $aParsedScores,
                    ];

                    if ($aNote !== '') {
                        $revisionsList[] = [
                            'reviewer' => $aNama,
                            'role'     => $aPeran,
                            'note'     => $aNote,
                        ];
                    }
                }

                $sumFourScores = round($sumFourScores, 2);
                $panelAgg = $this->calculatePanelAggregation($assessorSnapshots);
                $finalAverageScore = $panelAgg['ns'];

                if ($finalAverageScore >= $minimumScore && !in_array($memberStatusTa, ['revisi_skripsi', 'lulus'], true)) {
                    throw new RuntimeException(
                        "Mahasiswa {$memberName} belum mengonfirmasi draf hasil sidang. Kirim draf ke mahasiswa dari Halaman Draf dan tunggu konfirmasi Terima/Tolak sebelum menetapkan hasil akhir."
                    );
                }

                $averagedScores = [];
                foreach ($components as $comp) {
                    $cId = (string) $comp['id'];
                    $averagedScores[$cId] = [
                        'nama'          => (string) $comp['nama'],
                        'parameter_uji' => $comp['parameter_uji'] ?? null,
                        'skor'          => round($componentSums[$cId] / 4, 2),
                        'max_nilai'     => (int) $comp['max_nilai'],
                    ];
                }

                $combinedRevisionText = implode("\n", array_map(
                    static fn (array $r): string => '[' . $r['role'] . ' - ' . $r['reviewer'] . '] ' . $r['note'],
                    $revisionsList
                ));

                $validatedByMember[$memberTaId] = [
                    'row'                => $memberRow,
                    'has_draft_snapshot' => false,
                    'confirm_action'     => '',
                    'draft_decision'     => '',
                    'scores'             => $averagedScores,
                    'assessors'          => $assessorSnapshots,
                    'total_sum'          => $sumFourScores,
                    'total_score'        => $finalAverageScore,
                    'nrp'                => $panelAgg['nrp'],
                    'nrb'                => $panelAgg['nrb'],
                    'ns'                 => $panelAgg['ns'],
                    'angka_mutu'         => $panelAgg['mutu']['angka'],
                    'huruf_mutu'         => $panelAgg['mutu']['huruf'],
                    'revisions'          => $revisionsList,
                    'revision_note'      => $combinedRevisionText,
                ];
            }

            $lockTaStmt = $this->db->prepare('SELECT id, status, tahun_akademik_id FROM tugas_akhir WHERE id = ? AND deleted_at IS NULL FOR UPDATE');
            $updateTaStmt = $this->db->prepare("
                UPDATE tugas_akhir
                SET status = ?,
                    skripsi_approval_status = CASE WHEN ? = 'bimbingan_skripsi' THEN 'belum_diajukan'::enum_type_tugas_akhir_approval_status ELSE 'disetujui'::enum_type_tugas_akhir_approval_status END,
                    skripsi_approval_note = CASE WHEN ? = 'bimbingan_skripsi' THEN NULL ELSE skripsi_approval_note END,
                    skripsi_registered_at = CASE WHEN ? = 'bimbingan_skripsi' THEN NULL ELSE COALESCE(skripsi_registered_at, CURRENT_TIMESTAMP) END,
                    skripsi_rejection_count = CASE WHEN ? = 'bimbingan_skripsi' AND ? = 'sidang_skripsi' THEN skripsi_rejection_count + 1 ELSE skripsi_rejection_count END,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $draftPlaceholders = implode(',', array_fill(0, count($linkedJadwalIds), '?'));
            $updDraftJadwal = $this->db->prepare("
                UPDATE jadwal
                SET draft_sent_at = CURRENT_TIMESTAMP,
                    draft_decision = ?,
                    total_score = ?,
                    result_snapshot = CAST(? AS JSONB),
                    updated_at = CURRENT_TIMESTAMP
                WHERE tugas_akhir_id = ?
                  AND id IN ($draftPlaceholders)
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
                if ($oldStatus === 'tidak_lulus') {
                    throw new RuntimeException('Penilaian tidak dapat difinalisasi karena salah satu mahasiswa sudah berstatus tidak lulus.');
                }
                if (!in_array($oldStatus, ['sidang_skripsi', 'revisi_skripsi', 'lulus'], true)) {
                    throw new RuntimeException("Status tugas akhir mahasiswa ({$oldStatus}) tidak valid untuk penetapan hasil sidang skripsi.");
                }
                $memberTahunId = (string) ($lockedTa['tahun_akademik_id'] ?: $schedule['tahun_akademik_id']);
                $this->syncExaminersForMember($memberTaId, $examiners, $dosenId);

                $totalScore = (float) $item['total_score'];
                $confirmAction = (string) ($item['confirm_action'] ?? '');

                if (!empty($item['has_draft_snapshot'])) {
                    if ($confirmAction === 'tolak') {
                        $accepted = false;
                        $statusLabel = 'Tidak Diterima';
                        $newStatus = 'bimbingan_skripsi';
                        $keputusanFinal = 'Tidak Lulus';
                    } else {
                        $draftDecision = (string) ($item['draft_decision'] ?? '');
                        $keputusanFinal = $draftDecision === 'Lulus' ? 'Lulus' : 'Lulus dengan Revisi';
                        $accepted = true;
                        $statusLabel = 'Diterima';
                        if ($oldStatus === 'lulus') {
                            $newStatus = 'lulus';
                        } else {
                            $newStatus = $keputusanFinal === 'Lulus' ? 'lulus' : 'revisi_skripsi';
                        }
                    }
                } elseif (in_array($oldStatus, ['revisi_skripsi', 'lulus'], true)) {
                    $accepted = true;
                    $statusLabel = 'Diterima';
                    $keputusanFinal = $oldStatus === 'lulus' ? 'Lulus' : 'Lulus dengan Revisi';
                    $newStatus = $oldStatus;
                } else {
                    $accepted = false;
                    $statusLabel = 'Tidak Diterima';
                    $newStatus = 'bimbingan_skripsi';
                    $keputusanFinal = 'Tidak Lulus';
                }
                $bimbinganSebelum = $this->countAcceptedSkripsiBimbingan($memberTaId, $memberTahunId);
                $minBimbinganBaru = $accepted ? null : ($bimbinganSebelum + 1);

                $updateTaStmt->execute([$newStatus, $newStatus, $newStatus, $newStatus, $newStatus, $oldStatus, $memberTaId]);

                $snapshotPayload = json_encode([
                    'event'                       => 'session_closed',
                    'jadwal_id'                   => $jadwalId,
                    'jadwal_ids'                  => $linkedJadwalIds,
                    'status'                      => $statusLabel,
                    'keputusan_final'             => $keputusanFinal,
                    'student_confirmation_action' => $confirmAction !== '' ? $confirmAction : null,
                    'berita_acara_issued'         => true,
                    'sk_status'                   => 'issued',
                    'total_score'                 => $totalScore,
                    'total_sum_4_assessors'       => $item['total_sum'],
                    'nrp'                         => $item['nrp'] ?? null,
                    'nrb'                         => $item['nrb'] ?? null,
                    'ns'                          => $item['ns'] ?? $totalScore,
                    'angka_mutu'                  => $item['angka_mutu'] ?? self::calculateMutu((float) $totalScore)['angka'],
                    'huruf_mutu'                  => $item['huruf_mutu'] ?? self::calculateMutu((float) $totalScore)['huruf'],
                    'assessor_count'              => 4,
                    'assessors'                   => $item['assessors'],
                    'minimum_score'               => $minimumScore,
                    'max_score'                   => $maxScore,
                    'bimbingan_sebelum'           => $bimbinganSebelum,
                    'min_bimbingan_baru'          => $minBimbinganBaru,
                    'catatan_revisi'              => $item['revision_note'],
                    'revisions'                   => $item['revisions'],
                    'scores'                      => $item['scores'],
                    'closed_by_dosen_id'          => $dosenId,
                    'closed_at'                   => $closedAtIso,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                $finalDecisionEnum = match ($keputusanFinal) {
                    'Lulus'               => 'lulus',
                    'Lulus dengan Revisi' => 'lulus_revisi',
                    default               => 'tidak_lulus',
                };
                $updMemberJadwal->execute(array_merge([
                    $finalDecisionEnum,
                    $totalScore,
                    $snapshotPayload,
                    $accepted ? 'false' : 'true',
                    $memberTaId,
                ], $linkedJadwalIds));

                // Terbitkan metadata Surat Keputusan (nomor surat unik per prodi/tahun & batas revisi) di dalam transaksi yang sama
                $skModel = new SuratKeputusanModel();
                $skModel->issueForTask($jadwalId, $memberTaId, $userId, $keputusanFinal);

                $dosenInfo = LogTugasAkhirModel::getDosenById($this->db, $dosenId);
                $taCtx = LogTugasAkhirModel::getTugasAkhirContext($this->db, $memberTaId);
                $dosenNama = (string) ($dosenInfo['nama_lengkap'] ?? 'Ketua Penguji');
                $mhsNama = (string) ($taCtx['mahasiswa_nama'] ?? (string) $memberRow['nama_lengkap']);
                $mhsRecipients = !empty($taCtx['mahasiswa_user_id'])
                    ? [['user_id' => (string) $taCtx['mahasiswa_user_id'], 'role' => 'mahasiswa', 'url' => '/mahasiswa/skripsi/hasil']]
                    : [];
                LogTugasAkhirModel::notify(
                    $this->db,
                    $memberTaId,
                    $userId,
                    'skripsi',
                    "{$dosenNama} menetapkan hasil nilai akhir sidang skripsi {$mhsNama} ({$keputusanFinal})",
                    $oldStatus,
                    $newStatus,
                    $mhsRecipients,
                    $snapshotPayload
                );

                $resultsSummary[$memberTaId] = [
                    'nama'         => (string) $memberRow['nama_lengkap'],
                    'nim'          => (string) $memberRow['nim'],
                    'status'       => $statusLabel,
                    'total_score'  => $totalScore,
                    'new_status'   => $newStatus,
                ];
            }

            // Tandai jadwal dan jadwal anggota kelompok terkait selesai (status = false agar sesi terkunci)
            $updateJadwalStmt = $this->db->prepare("
                UPDATE jadwal
                SET status = FALSE,
                    session_started = COALESCE(session_started, CURRENT_TIMESTAMP),
                    session_closed = COALESCE(session_closed, CURRENT_TIMESTAMP),
                    updated_at = CURRENT_TIMESTAMP
                WHERE id IN ($closePlaceholders)
            ");
            $updateJadwalStmt->execute($linkedJadwalIds);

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
     * Mengirim draf hasil sidang skripsi (status, nilai akumulasi, dan catatan revisi)
     * kepada mahasiswa yang memenuhi nilai minimum agar mahasiswa mengonfirmasi Terima / Tolak
     * sebelum Ketua Penguji menetapkan hasil akhir dan menerbitkan Berita Acara / SK.
     */
    public function sendDraftToStudent(
        string $jadwalId,
        string $dosenId,
        string $userId,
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
                throw new RuntimeException('Rubrik penilaian sidang skripsi belum memiliki komponen penilaian.');
            }

            $maxScore = $this->getNormalizedMaxScore($components);
            $minSkripsiRaw = $schedule['min_skripsi'] ?? null;
            $minimumScore = ($minSkripsiRaw !== null && $minSkripsiRaw !== '')
                ? (float) $minSkripsiRaw
                : round($maxScore * 0.8, 2);

            $memberRows = $this->fetchSessionMembers($schedule, $jadwalId, false);
            if (empty($memberRows)) {
                throw new RuntimeException('Tidak ada mahasiswa terdaftar pada sesi sidang skripsi ini.');
            }

            $linkedJadwalIds = $this->getLinkedJadwalIds($jadwalId, array_column($memberRows, 'tugas_akhir_id'), $schedule);
            $existingDraftSnapshots = $this->getDraftSentSnapshotsByTask($jadwalId, array_column($memberRows, 'tugas_akhir_id'));
            $timezone = new DateTimeZone(self::TIMEZONE);
            $sentAtIso = (new DateTimeImmutable('now', $timezone))->format('Y-m-d H:i:sP');

            $draftPlaceholders = implode(',', array_fill(0, count($linkedJadwalIds), '?'));
            $updDraftJadwal = $this->db->prepare("
                UPDATE jadwal
                SET draft_sent_at = CURRENT_TIMESTAMP,
                    draft_decision = ?,
                    total_score = ?,
                    result_snapshot = CAST(? AS JSONB),
                    student_confirmation_action = NULL,
                    student_confirmed_at = NULL,
                    updated_at = CURRENT_TIMESTAMP
                WHERE tugas_akhir_id = ?
                  AND id IN ($draftPlaceholders)
            ");

            $sentCount = 0;
            foreach ($memberRows as $memberRow) {
                $memberTaId = (string) $memberRow['tugas_akhir_id'];
                $memberName = (string) $memberRow['nama_lengkap'];
                $memberStatusTa = (string) ($memberRow['status_ta'] ?? '');
                if (in_array($memberStatusTa, ['revisi_skripsi', 'lulus', 'tidak_lulus'], true)) {
                    throw new RuntimeException("Draf untuk mahasiswa {$memberName} tidak dapat dikirim ulang karena status tugas akhir sudah berada pada tahap {$memberStatusTa}.");
                }
                $existingDraft = $existingDraftSnapshots[$memberTaId] ?? null;
                if ($existingDraft !== null) {
                    $confirmInfo = $this->getStudentConfirmationForTask($memberTaId, (string) ($existingDraft['sent_at'] ?? ''));
                    $confirmAction = $confirmInfo !== null ? strtolower(trim((string) ($confirmInfo['action'] ?? ''))) : '';
                    if ($confirmAction === 'terima') {
                        throw new RuntimeException("Draf hasil sidang untuk mahasiswa {$memberName} sudah dikonfirmasi Terima oleh mahasiswa dan tidak dapat dikirim ulang.");
                    }
                    if ($confirmAction !== 'tolak') {
                        throw new RuntimeException("Draf hasil sidang untuk mahasiswa {$memberName} sudah dikirim dan masih menunggu konfirmasi mahasiswa.");
                    }
                }
                $memberPanel = $this->fetchPanelAssessors($schedule, $memberTaId, $memberRow);
                if (count($memberPanel) < 4) {
                    throw new RuntimeException("Susunan 4 penilai untuk mahasiswa {$memberName} belum lengkap.");
                }

                $assessorSnapshots = [];
                $revisionsList = [];
                $sumFourScores = 0.0;
                $componentSums = [];
                foreach ($components as $comp) {
                    $componentSums[(string) $comp['id']] = 0.0;
                }

                foreach ($memberPanel as $assessor) {
                    $aDosenId = (string) $assessor['dosen_id'];
                    $aPeran = (string) $assessor['peran'];
                    $aNama = (string) $assessor['nama'];

                    $aScoreRows = $this->fetchScoresForMember($memberTaId, $aDosenId);
                    $extracted = $this->extractSimpleScoresFromRows($aScoreRows, $components);
                    $aScoreMap = $extracted['scores'];
                    $aNote = $extracted['note'];
                    if ($aNote === '') {
                        $draftNote = $this->fetchLatestDraftNote($memberTaId, $jadwalId, $aDosenId);
                        if ($draftNote !== null) {
                            $aNote = trim((string) $draftNote['note']);
                        }
                    }

                    foreach ($components as $comp) {
                        $cId = (string) $comp['id'];
                        if (!isset($aScoreMap[$cId])) {
                            throw new RuntimeException(
                                "Penilaian dari {$aPeran} ({$aNama}) untuk mahasiswa {$memberName} belum lengkap. Keempat penilai wajib menyimpan seluruh komponen sebelum mengirim draf."
                            );
                        }
                    }

                    $aTotal = $this->calculateWeightedScore($components, $aScoreMap);
                    $sumFourScores += $aTotal;

                    $aParsedScores = [];
                    foreach ($components as $comp) {
                        $cId = (string) $comp['id'];
                        $val = round((float) $aScoreMap[$cId], 2);
                        $componentSums[$cId] += $val;
                        $aParsedScores[$cId] = [
                            'nama'          => (string) $comp['nama'],
                            'parameter_uji' => $comp['parameter_uji'] ?? null,
                            'skor'          => $val,
                            'max_nilai'     => (int) $comp['max_nilai'],
                        ];
                    }

                    $assessorSnapshots[] = [
                        'dosen_id'       => $aDosenId,
                        'nama'           => $aNama,
                        'peran'          => $aPeran,
                        'role_key'       => (string) ($assessor['role_key'] ?? ''),
                        'is_chair'       => !empty($assessor['is_chair']),
                        'total_score'    => $aTotal,
                        'catatan_revisi' => $aNote,
                        'scores'         => $aParsedScores,
                    ];

                    if ($aNote !== '') {
                        $revisionsList[] = [
                            'reviewer' => $aNama,
                            'role'     => $aPeran,
                            'note'     => $aNote,
                        ];
                    }
                }

                $sumFourScores = round($sumFourScores, 2);
                $panelAgg = $this->calculatePanelAggregation($assessorSnapshots);
                $finalAverageScore = $panelAgg['ns'];
                if ($finalAverageScore < $minimumScore) {
                    continue;
                }

                $rawDecision = isset($decisionsInput[$memberTaId]) ? trim((string) $decisionsInput[$memberTaId]) : '';
                if (!in_array($rawDecision, ['Lulus', 'Lulus dengan Revisi'], true)) {
                    throw new RuntimeException(
                        "Keputusan draf (Lulus atau Lulus dengan Revisi) untuk mahasiswa {$memberName} wajib dipilih sebelum dikirim ke mahasiswa."
                    );
                }
                $averagedScores = [];
                foreach ($components as $comp) {
                    $cId = (string) $comp['id'];
                    $averagedScores[$cId] = [
                        'nama'          => (string) $comp['nama'],
                        'parameter_uji' => $comp['parameter_uji'] ?? null,
                        'skor'          => round($componentSums[$cId] / 4, 2),
                        'max_nilai'     => (int) $comp['max_nilai'],
                    ];
                }

                $combinedRevisionText = implode("\n", array_map(
                    static fn (array $r): string => '[' . $r['role'] . ' - ' . $r['reviewer'] . '] ' . $r['note'],
                    $revisionsList
                ));
                $memberTahunId = (string) ($memberRow['tahun_akademik_id'] ?: $schedule['tahun_akademik_id']);
                $bimbinganSebelum = $this->countAcceptedSkripsiBimbingan($memberTaId, $memberTahunId);

                $draftPayload = json_encode([
                    'event'                 => 'defense_draft_sent',
                    'jadwal_id'             => $jadwalId,
                    'jadwal_ids'            => $linkedJadwalIds,
                    'status'                => 'Diterima',
                    'keputusan_final'       => $rawDecision,
                    'total_score'           => $finalAverageScore,
                    'total_sum_4_assessors' => $sumFourScores,
                    'nrp'                   => $panelAgg['nrp'],
                    'nrb'                   => $panelAgg['nrb'],
                    'ns'                    => $panelAgg['ns'],
                    'angka_mutu'            => $panelAgg['mutu']['angka'],
                    'huruf_mutu'            => $panelAgg['mutu']['huruf'],
                    'assessor_count'        => 4,
                    'assessors'             => $assessorSnapshots,
                    'minimum_score'         => $minimumScore,
                    'max_score'             => $maxScore,
                    'bimbingan_sebelum'     => $bimbinganSebelum,
                    'min_bimbingan_baru'    => null,
                    'catatan_revisi'        => $combinedRevisionText,
                    'revisions'             => $revisionsList,
                    'scores'                => $averagedScores,
                    'sent_by_dosen_id'      => $dosenId,
                    'sent_at'               => $sentAtIso,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                $draftDecisionEnum = match ($rawDecision) {
                    'Lulus'               => 'lulus',
                    'Lulus dengan Revisi' => 'lulus_revisi',
                    default               => 'tidak_lulus',
                };
                $updDraftJadwal->execute(array_merge([
                    $draftDecisionEnum,
                    $finalAverageScore,
                    $draftPayload,
                    $memberTaId,
                ], $linkedJadwalIds));

                $dosenInfo = LogTugasAkhirModel::getDosenById($this->db, $dosenId);
                $taCtx = LogTugasAkhirModel::getTugasAkhirContext($this->db, $memberTaId);
                $dosenNama = (string) ($dosenInfo['nama_lengkap'] ?? 'Ketua Penguji');
                $mhsNama = (string) ($taCtx['mahasiswa_nama'] ?? $memberName);
                $mhsRecipients = !empty($taCtx['mahasiswa_user_id'])
                    ? [['user_id' => (string) $taCtx['mahasiswa_user_id'], 'role' => 'mahasiswa', 'url' => '/mahasiswa/skripsi/hasil']]
                    : [];
                LogTugasAkhirModel::notify(
                    $this->db,
                    $memberTaId,
                    $userId,
                    'skripsi',
                    "{$dosenNama} mengirimkan draf hasil nilai akhir sidang skripsi {$mhsNama} ({$rawDecision})",
                    'sidang_skripsi',
                    'sidang_skripsi',
                    $mhsRecipients,
                    $draftPayload
                );
                $sentCount++;
            }

            if ($sentCount === 0) {
                throw new RuntimeException('Seluruh mahasiswa memiliki nilai di bawah ambang minimum. Gunakan tombol Kirim Hasil (Tidak Lulus) langsung.');
            }

            if (!$hasOuterTx) {
                $this->db->commit();
            }

            return ['success' => true, 'sent_count' => $sentCount];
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
            SELECT m.id AS mahasiswa_id, m.nama_lengkap, m.nim, m.kelompok_id,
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
            ORDER BY j.status DESC, j.created_at DESC, j.tanggal DESC, j.waktu_mulai DESC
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
        $draftSentSnapshots = !$sessionClosed
            ? $this->getDraftSentSnapshotsByTask($jadwalId, array_column($memberRows, 'tugas_akhir_id'))
            : [];

        $rubrik = $this->fetchSkripsiRubrik((string) $schedule['tahun_akademik_id']);
        $components = $rubrik !== null ? $this->fetchRubrikComponents((string) $rubrik['id']) : [];
        $maxScore = $this->getNormalizedMaxScore($components);
        $minSkripsi = ($schedule['min_skripsi'] !== null && $schedule['min_skripsi'] !== '')
            ? (float) $schedule['min_skripsi']
            : round($maxScore * 0.8, 2);

        $members = [];
        foreach ($memberRows as $index => $memberRow) {
            $mTaId = (string) $memberRow['tugas_akhir_id'];
            $mId = (string) $memberRow['mahasiswa_id'];
            $draftSnap = !$sessionClosed ? ($draftSentSnapshots[$mTaId] ?? null) : null;
            $snap = $closedSnapshots[$mTaId] ?? $draftSnap;
            $draftSent = $draftSnap !== null;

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

            $confirmSince = ($draftSnap !== null ? (string) ($draftSnap['sent_at'] ?? '') : null);
            $confirmInfo = $this->getStudentConfirmationForTask($mTaId, $confirmSince !== '' ? $confirmSince : null);
            $confirmationAction = $confirmInfo !== null ? strtolower(trim((string) ($confirmInfo['action'] ?? ''))) : '';
            $studentConfirmed = $confirmInfo !== null;

            if ($studentConfirmed && $confirmationAction === 'tolak') {
                $statusLabel = 'Tidak Diterima';
                $minBimbinganBaru = $bimbinganSebelum + 1;
            }

            $snapAssessors = $snap !== null && is_array($snap['assessors'] ?? null) ? $snap['assessors'] : [];
            $nrpVal = $snap !== null && isset($snap['nrp']) && $snap['nrp'] !== null ? (float) $snap['nrp'] : null;
            $nrbVal = $snap !== null && isset($snap['nrb']) && $snap['nrb'] !== null ? (float) $snap['nrb'] : null;
            $nsVal = $snap !== null && isset($snap['ns']) && $snap['ns'] !== null ? (float) $snap['ns'] : $totalScore;
            if (($nrpVal === null || $nrbVal === null) && !empty($snapAssessors)) {
                $derivedAgg = $this->calculatePanelAggregation($snapAssessors);
                $nrpVal = $derivedAgg['nrp'];
                $nrbVal = $derivedAgg['nrb'];
                $nsVal = $derivedAgg['ns'];
                $totalScore = $nsVal;
            }
            $mutuFallback = self::calculateMutu($nsVal);
            $angkaMutuVal = $snap !== null && isset($snap['angka_mutu']) && $snap['angka_mutu'] !== null
                ? (float) $snap['angka_mutu']
                : $mutuFallback['angka'];
            $hurufMutuVal = $snap !== null && isset($snap['huruf_mutu']) && trim((string) $snap['huruf_mutu']) !== ''
                ? (string) $snap['huruf_mutu']
                : $mutuFallback['huruf'];

            $skMeta = null;
            if ($sessionClosed) {
                $skStmt = $this->db->prepare('SELECT id, nomor_surat, batas_revisi FROM surat_keputusan WHERE jadwal_id = ? AND tugas_akhir_id = ? LIMIT 1');
                $skStmt->execute([$jadwalId, $mTaId]);
                $skMeta = $skStmt->fetch(PDO::FETCH_ASSOC) ?: null;
            }

            $members[] = [
                'id'                    => $mId,
                'tugas_akhir_id'        => $mTaId,
                'status_ta'             => (string) ($memberRow['status_ta'] ?? ''),
                'draft_sent'            => $draftSent,
                'session_closed'        => $sessionClosed,
                'berita_acara_issued'   => $sessionClosed,
                'sk_status'             => $sessionClosed ? 'issued' : null,
                'sk_nomor'              => $skMeta['nomor_surat'] ?? null,
                'sk_batas_revisi'       => $skMeta['batas_revisi'] ?? null,
                'student_confirmed'     => $studentConfirmed,
                'confirmation_action'   => $confirmationAction,
                'storage_index'         => (string) $index,
                'student'               => (string) $memberRow['nama_lengkap'],
                'nim'                   => (string) $memberRow['nim'],
                'guidance_before'       => $bimbinganSebelum,
                'min_bimbingan'         => $minBimbinganBaru,
                'scores'                => $scoresList,
                'assessors'             => $snapAssessors,
                'total_sum_4_assessors' => $snap !== null && isset($snap['total_sum_4_assessors']) ? (float) $snap['total_sum_4_assessors'] : null,
                'nrp'                   => $nrpVal,
                'nrb'                   => $nrbVal,
                'ns'                    => $nsVal,
                'angka_mutu'            => $angkaMutuVal,
                'huruf_mutu'            => $hurufMutuVal,
                'total'                 => $totalScore,
                'minimum_score'         => $minSkripsi,
                'max_score'             => $maxScore,
                'status'                => $statusLabel,
                'keputusan_final'       => ($studentConfirmed && $confirmationAction === 'tolak')
                    ? 'Tidak Lulus'
                    : ($snap !== null ? (string) ($snap['keputusan_final'] ?? '') : ''),
                'revision'              => $catatanRevisi,
                'revisions'             => $snap !== null && is_array($snap['revisions'] ?? null) ? $snap['revisions'] : [],
                'reviewer'              => $chairName,
                'reviewer_role'         => 'Ketua Penguji',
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
        $allLinkedIds = [];
        $reverseIndex = [];
        foreach ($linkedMap as $targetId => $linkedIds) {
            foreach ($linkedIds as $lId) {
                $reverseIndex[$lId][$targetId] = true;
                $allLinkedIds[$lId] = true;
            }
        }

        $map = [];
        foreach ($validIds as $id) {
            $map[$id] = ['status' => 'belum_dimulai', 'started_at' => null, 'closed_at' => null];
        }

        if (empty($allLinkedIds)) {
            return $map;
        }

        $allIdsList = array_keys($allLinkedIds);
        $placeholders = implode(',', array_fill(0, count($allIdsList), '?'));
        $stmt = $this->db->prepare("
            SELECT id, session_started, session_closed
            FROM jadwal
            WHERE id IN ($placeholders)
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
                    if ($map[$targetId]['status'] === 'belum_dimulai') {
                        $map[$targetId]['status'] = 'berlangsung';
                    }
                }
                if ($closedAt !== null) {
                    $map[$targetId]['status'] = 'ditutup';
                    $map[$targetId]['closed_at'] = $closedAt;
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
            $snapStmt = $this->db->prepare("
                SELECT id AS jadwal_id, tugas_akhir_id, result_snapshot
                FROM jadwal
                WHERE type = 'skripsi'
                  AND deleted_at IS NULL
                  AND result_snapshot IS NOT NULL
                  AND tugas_akhir_id IN ($taPlaceholders)
            ");
            $snapStmt->execute(array_keys($allTaIds));
            $snapRows = $snapStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            foreach ($snapRows as $sRow) {
                $payload = json_decode((string) ($sRow['result_snapshot'] ?? ''), true);
                if (!is_array($payload)) {
                    continue;
                }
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
            SELECT DISTINCT j.id AS jadwal_id, j.tanggal, j.waktu_mulai, j.waktu_selesai,
                   ta.id AS tugas_akhir_id, ta.judul, ta.status AS status_ta,
                   m.id AS mahasiswa_id, m.nama_lengkap, m.nim,
                   p.nama_prodi,
                   tak.tahun AS tahun_akademik_tahun, tak.semester AS tahun_akademik_semester, tak.min_skripsi,
                   COALESCE(peng.peran, CASE WHEN ta.dosen_pembimbing_id = ? THEN 'pembimbing' ELSE '' END) AS examiner_role
            FROM jadwal j
            JOIN tugas_akhir ta ON ta.id = j.tugas_akhir_id AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = j.tahun_akademik_id AND tak.deleted_at IS NULL
            LEFT JOIN penguji peng ON peng.tugas_akhir_id = ta.id
                                  AND peng.dosen_id = ?
                                  AND peng.deleted_at IS NULL
                                  AND peng.kategori = 'skripsi'
                                  AND LOWER(peng.peran) <> 'pembimbing'
            WHERE j.deleted_at IS NULL
              AND j.type = 'skripsi'
              AND (peng.id IS NOT NULL OR ta.dosen_pembimbing_id = ?)
            ORDER BY j.tanggal DESC, j.waktu_mulai DESC
        ");
        $stmt->execute([$dosenId, $dosenId, $dosenId]);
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
                   m.id AS mahasiswa_id, m.nama_lengkap, m.nim,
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

        $jadwalIds = array_values(array_unique(array_map(static fn (array $r): string => (string) $r['jadwal_id'], $rows)));
        $sessionMap = $this->getSessionStatusesForSchedules($jadwalIds);
        $taskIds = array_values(array_unique(array_map(static fn (array $r): string => (string) $r['tugas_akhir_id'], $rows)));

        $placeholders = implode(',', array_fill(0, count($taskIds), '?'));
        $snapStmt = $this->db->prepare("
            SELECT tugas_akhir_id, result_snapshot, session_closed
            FROM jadwal
            WHERE type = 'skripsi'
              AND session_closed IS NOT NULL
              AND deleted_at IS NULL
              AND tugas_akhir_id IN ($placeholders)
            ORDER BY session_closed DESC
        ");
        $snapStmt->execute($taskIds);
        $snapRows = $snapStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $snapshotsByTask = [];
        foreach ($snapRows as $sr) {
            $tId = (string) $sr['tugas_akhir_id'];
            if (!isset($snapshotsByTask[$tId])) {
                $payload = json_decode((string) ($sr['result_snapshot'] ?? ''), true);
                if (is_array($payload) && !empty($payload)) {
                    $payload['closed_at'] = $payload['closed_at'] ?? (string) $sr['session_closed'];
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

    /**
     * Mengambil daftar dosen penguji sidang skripsi (selain pembimbing) untuk suatu tugas akhir,
     * diurutkan dengan Ketua Penguji terlebih dahulu.
     *
     * @param string $tugasAkhirId ID tugas akhir.
     * @return array Daftar data penguji beserta informasi nama dan gelar dosen.
     */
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
              AND LOWER(peng.peran) <> 'pembimbing'
            ORDER BY CASE WHEN LOWER(peng.peran) LIKE '%ketua%' THEN 0 ELSE 1 END, peng.created_at ASC
        ");
        $stmt->execute([$tugasAkhirId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Susun ke-4 penilai resmi Sidang Skripsi (Ketua Penguji, Penguji 2, Penguji 3, Dosen Pembimbing).
     *
     * @return array<int, array<string, mixed>>
     */
    public function fetchPanelAssessors(array $schedule, string $primaryTaId, ?array $memberRow = null): array
    {
        $examiners = $this->fetchExaminers((string) ($schedule['tugas_akhir_id'] ?? $primaryTaId));
        if (empty($examiners) && $primaryTaId !== (string) ($schedule['tugas_akhir_id'] ?? '')) {
            $examiners = $this->fetchExaminers($primaryTaId);
        }

        $panel = [];
        $seenDosenIds = [];
        $anggotaIdx = 0;

        foreach ($examiners as $ex) {
            $dId = (string) ($ex['dosen_id'] ?? '');
            if ($dId === '' || isset($seenDosenIds[$dId])) {
                continue;
            }
            $seenDosenIds[$dId] = true;
            $isChair = $this->isChairRole((string) ($ex['peran'] ?? ''));
            if ($isChair) {
                $roleLabel = 'Ketua Penguji';
                $roleKey = 'ketua';
            } else {
                $anggotaIdx++;
                $roleLabel = 'Penguji ' . ($anggotaIdx + 1);
                $roleKey = 'penguji_' . ($anggotaIdx + 1);
            }

            $panel[] = [
                'dosen_id' => $dId,
                'nama'     => $this->formatDosenName($ex['nama_lengkap'] ?? null, $ex['gelar_depan'] ?? null, $ex['gelar_belakang'] ?? null),
                'peran'    => $roleLabel,
                'role_key' => $roleKey,
                'is_chair' => $isChair,
            ];
        }

        $pembimbingDosenId = trim((string) ($memberRow['dosen_pembimbing_id'] ?? $schedule['dosen_pembimbing_id'] ?? ''));
        if ($pembimbingDosenId !== '' && Uuid::isValid($pembimbingDosenId) && !isset($seenDosenIds[$pembimbingDosenId])) {
            $seenDosenIds[$pembimbingDosenId] = true;
            $pembimbingNama = $memberRow !== null && isset($memberRow['pembimbing_nama'])
                ? $this->formatDosenName(
                    $memberRow['pembimbing_nama'] ?? null,
                    $memberRow['pembimbing_gelar_depan'] ?? null,
                    $memberRow['pembimbing_gelar_belakang'] ?? null
                )
                : '';

            if ($pembimbingNama === '' || $pembimbingNama === '-') {
                if (!empty($schedule['pembimbing_nama']) && (string) ($schedule['dosen_pembimbing_id'] ?? '') === $pembimbingDosenId) {
                    $pembimbingNama = $this->formatDosenName(
                        $schedule['pembimbing_nama'] ?? null,
                        $schedule['pembimbing_gelar_depan'] ?? null,
                        $schedule['pembimbing_gelar_belakang'] ?? null
                    );
                } else {
                    $dStmt = $this->db->prepare('SELECT nama_lengkap, gelar_depan, gelar_belakang FROM dosen WHERE id = ? AND deleted_at IS NULL LIMIT 1');
                    $dStmt->execute([$pembimbingDosenId]);
                    $dRow = $dStmt->fetch(PDO::FETCH_ASSOC);
                    $pembimbingNama = $dRow
                        ? $this->formatDosenName($dRow['nama_lengkap'] ?? null, $dRow['gelar_depan'] ?? null, $dRow['gelar_belakang'] ?? null)
                        : 'Dosen Pembimbing';
                }
            }

            $panel[] = [
                'dosen_id' => $pembimbingDosenId,
                'nama'     => $pembimbingNama,
                'peran'    => 'Dosen Pembimbing',
                'role_key' => 'pembimbing',
                'is_chair' => false,
            ];
        }

        return $panel;
    }

    /**
     * Menghitung nilai maksimum ternormalisasi dari total bobot seluruh komponen rubrik penilaian.
     *
     * @param array $components Daftar komponen penilaian beserta bobotnya.
     * @return float Nilai maksimum hasil normalisasi (default 100.0 jika kosong atau nol).
     */
    public function getNormalizedMaxScore(array $components): float
    {
        if (empty($components)) {
            return 100.0;
        }

        $totalRawBobot = 0.0;
        foreach ($components as $comp) {
            $totalRawBobot += (float) ($comp['bobot'] ?? 0);
        }

        if ($totalRawBobot > 1.000001) {
            return round($totalRawBobot, 2);
        }
        if ($totalRawBobot > 0) {
            return round($totalRawBobot * 100.0, 2);
        }

        return 100.0;
    }

    /**
     * Hitung subtotal NA (Pengetahuan), NB (Keterampilan), dan NILAI TOTAL = NA + NB (0-100).
     * Mendukung rubrik langsung (sum max_nilai <= 100) maupun rubrik bobot pecahan lama.
     *
     * @return array{na: float, nb: float, total: float}
     */
    public function calculateNaNbTotal(array $components, array $scoresByCompId): array
    {
        if (empty($components)) {
            return ['na' => 0.0, 'nb' => 0.0, 'total' => 0.0];
        }

        $sumMax = 0.0;
        $totalRawBobot = 0.0;
        foreach ($components as $comp) {
            $sumMax += (float) ($comp['max_nilai'] ?? 100);
            $totalRawBobot += (float) ($comp['bobot'] ?? 0);
        }

        $isDirectAdditive = $sumMax > 0 && $sumMax <= 100.01;
        $na = 0.0;
        $nb = 0.0;
        $total = 0.0;
        $compCount = count($components);

        foreach ($components as $idx => $comp) {
            $compId = (string) $comp['id'];
            if (!isset($scoresByCompId[$compId]) || $scoresByCompId[$compId] === '') {
                continue;
            }
            $val = (float) $scoresByCompId[$compId];
            $maxVal = (float) ($comp['max_nilai'] ?? 100);
            if ($maxVal <= 0) {
                $maxVal = 100.0;
            }
            $sanitizedVal = min(max($val, 0.0), $maxVal);

            if ($isDirectAdditive) {
                $contrib = $sanitizedVal;
            } else {
                $rawBobot = (float) ($comp['bobot'] ?? 0);
                if ($totalRawBobot > 1.000001) {
                    $weight = $rawBobot;
                } elseif ($rawBobot > 0) {
                    $weight = $rawBobot * 100.0;
                } else {
                    $weight = 100.0 / max(1, $compCount);
                }
                $contrib = ($sanitizedVal / $maxVal) * $weight;
            }

            $paramLabel = strtolower(trim((string) ($comp['parameter_uji'] ?? '')));
            $nameLabel = strtolower(trim((string) ($comp['nama'] ?? '')));
            $isNa = false;
            if ($paramLabel !== '') {
                if (str_contains($paramLabel, 'pengetahuan') || str_starts_with($paramLabel, 'a')) {
                    $isNa = true;
                } elseif (str_contains($paramLabel, 'keterampilan') || str_starts_with($paramLabel, 'b')) {
                    $isNa = false;
                } else {
                    $isNa = str_starts_with($nameLabel, 'a');
                }
            } else {
                $isNa = str_starts_with($nameLabel, 'a');
            }

            if ($isNa) {
                $na += $contrib;
            } else {
                $nb += $contrib;
            }
            $total += $contrib;
        }

        return [
            'na'    => round($na, 2),
            'nb'    => round($nb, 2),
            'total' => round($total, 2),
        ];
    }

    /**
     * Agregasi resmi Sidang Skripsi:
     * NRP = rata-rata 3 Penguji, NRB = rata-rata Pembimbing, NS = (NRB + 2 * NRP) / 3 (skala 0-100).
     *
     * @return array{nrp: float, nrb: float, ns: float, sum_4: float, mutu: array{huruf: string, angka: float}}
     */
    public function calculatePanelAggregation(array $assessorBreakdowns): array
    {
        $examinerScores = [];
        $advisorScores = [];
        $sumAll = 0.0;

        foreach ($assessorBreakdowns as $a) {
            $score = (float) ($a['total_score'] ?? 0);
            $sumAll += $score;
            $roleKey = strtolower(trim((string) ($a['role_key'] ?? '')));
            $peran = strtolower(trim((string) ($a['peran'] ?? '')));
            if ($roleKey === 'pembimbing' || str_contains($peran, 'pembimbing')) {
                $advisorScores[] = $score;
            } else {
                $examinerScores[] = $score;
            }
        }

        $nrp = !empty($examinerScores) ? round(array_sum($examinerScores) / count($examinerScores), 2) : 0.0;
        $nrb = !empty($advisorScores) ? round(array_sum($advisorScores) / count($advisorScores), 2) : 0.0;

        if (!empty($examinerScores) && !empty($advisorScores)) {
            $ns = round(($nrb + (2.0 * $nrp)) / 3.0, 2);
        } elseif (!empty($examinerScores)) {
            $ns = $nrp;
        } else {
            $ns = $nrb;
        }

        return [
            'nrp'   => $nrp,
            'nrb'   => $nrb,
            'ns'    => $ns,
            'sum_4' => round($sumAll, 2),
            'mutu'  => self::calculateMutu($ns),
        ];
    }

    /**
     * Konversi Nilai Sidang (NS, 0-100) ke Huruf Mutu & Angka Mutu.
     *
     * @return array{huruf: string, angka: float}
     */
    public static function calculateMutu(float $ns): array
    {
        if ($ns >= 81.0) {
            return ['huruf' => 'A', 'angka' => 4.0];
        }
        if ($ns >= 76.0) {
            return ['huruf' => 'A-', 'angka' => 3.7];
        }
        if ($ns >= 72.0) {
            return ['huruf' => 'B+', 'angka' => 3.3];
        }
        if ($ns >= 68.0) {
            return ['huruf' => 'B', 'angka' => 3.0];
        }
        if ($ns >= 64.0) {
            return ['huruf' => 'B-', 'angka' => 2.7];
        }
        if ($ns >= 60.0) {
            return ['huruf' => 'C+', 'angka' => 2.3];
        }
        if ($ns >= 56.0) {
            return ['huruf' => 'C', 'angka' => 2.0];
        }
        if ($ns >= 41.0) {
            return ['huruf' => 'D', 'angka' => 1.0];
        }
        return ['huruf' => 'E', 'angka' => 0.0];
    }

    /**
     * Menghitung nilai total berbobot berdasarkan komponen rubrik dan skor per komponen.
     *
     * @param array $components Daftar komponen penilaian.
     * @param array $scoresByCompId Peta nilai berdasarkan ID komponen penilaian.
     * @return float Nilai total berbobot hasil perhitungan NA + NB.
     */
    public function calculateWeightedScore(array $components, array $scoresByCompId): float
    {
        return $this->calculateNaNbTotal($components, $scoresByCompId)['total'];
    }

    /**
     * Memeriksa apakah label peran penguji merupakan peran Ketua Penguji.
     *
     * @param string $peran Nama peran penguji.
     * @return bool True jika peran mengandung kata "ketua", false jika tidak.
     */
    public function isChairRole(string $peran): bool
    {
        return str_contains(strtolower($peran), 'ketua');
    }

    private function assertPanelAssessor(array $schedule, string $dosenId, array $memberRows = []): array
    {
        $primaryPanel = $this->fetchPanelAssessors($schedule, (string) $schedule['tugas_akhir_id']);
        foreach ($primaryPanel as $assessor) {
            if ((string) $assessor['dosen_id'] === $dosenId) {
                return $assessor;
            }
        }

        foreach ($memberRows as $mRow) {
            $mPanel = $this->fetchPanelAssessors($schedule, (string) $mRow['tugas_akhir_id'], $mRow);
            foreach ($mPanel as $assessor) {
                if ((string) $assessor['dosen_id'] === $dosenId) {
                    return $assessor;
                }
            }
        }

        throw new RuntimeException('Anda tidak terdaftar sebagai penilai (Penguji atau Dosen Pembimbing) pada sidang skripsi ini.', 403);
    }

    /**
     * Memastikan baris penguji kategori skripsi tersedia untuk dosen pada tugas akhir tertentu,
     * memulihkan data jika sebelumnya terhapus (soft delete) atau membuat baris baru jika belum ada.
     *
     * @param string $targetTaId ID tugas akhir target.
     * @param string $dosenId ID dosen penilai.
     * @param string $peran Peran penilai yang disimpan (default 'pembimbing').
     * @return string ID baris penguji yang ditemukan, dipulihkan, atau baru dibuat.
     */
    public function ensurePengujiRowForDosen(string $targetTaId, string $dosenId, string $peran = 'pembimbing'): string
    {
        $findStmt = $this->db->prepare("
            SELECT id, peran, deleted_at
            FROM penguji
            WHERE tugas_akhir_id = ?
              AND kategori = 'skripsi'
              AND dosen_id = ?
            ORDER BY CASE WHEN deleted_at IS NULL THEN 0 ELSE 1 END, created_at ASC
            LIMIT 1
        ");
        $findStmt->execute([$targetTaId, $dosenId]);
        $existing = $findStmt->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            $id = (string) $existing['id'];
            if ($existing['deleted_at'] !== null) {
                $restore = $this->db->prepare('UPDATE penguji SET deleted_at = NULL, peran = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
                $restore->execute([$peran, $id]);
            }
            return $id;
        }

        $newId = Uuid::uuid4()->toString();
        $insert = $this->db->prepare("
            INSERT INTO penguji (id, dosen_id, peran, kategori, tugas_akhir_id, created_at, updated_at)
            VALUES (?, ?, ?, 'skripsi', ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        ");
        $insert->execute([$newId, $dosenId, $peran, $targetTaId]);

        return $newId;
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
            SELECT id, rubrik_id, nama, parameter_uji, min_nilai, max_nilai, bobot
            FROM komponen_penilaian
            WHERE rubrik_id = ? AND deleted_at IS NULL
            ORDER BY parameter_uji ASC NULLS LAST, created_at ASC, nama ASC
        ");
        $stmt->execute([$rubrikId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Mengambil daftar anggota mahasiswa peserta sesi sidang skripsi (individu maupun sekelompok),
     * disaring berdasarkan status penutupan sesi dan snapshot hasil atau tahap sidang_skripsi.
     *
     * @param array $schedule Data jadwal sidang skripsi.
     * @param string $jadwalId ID jadwal sidang.
     * @param bool $isClosed Menandakan apakah sesi penilaian sudah ditutup.
     * @return array Daftar data mahasiswa peserta sesi beserta informasi tugas akhir dan pembimbingnya.
     */
    public function fetchSessionMembers(array $schedule, string $jadwalId, bool $isClosed): array
    {
        $sql = "
            SELECT ta.id AS tugas_akhir_id,
                   ta.mahasiswa_id,
                   ta.tahun_akademik_id,
                   ta.dosen_pembimbing_id,
                   ta.status AS status_ta,
                   m.nama_lengkap,
                   m.nim,
                   p.nama_prodi,
                   dp.nama_lengkap AS pembimbing_nama,
                   dp.gelar_depan AS pembimbing_gelar_depan,
                   dp.gelar_belakang AS pembimbing_gelar_belakang
            FROM mahasiswa m
            JOIN tugas_akhir ta ON ta.mahasiswa_id = m.id AND ta.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            LEFT JOIN dosen dp ON dp.id = ta.dosen_pembimbing_id AND dp.deleted_at IS NULL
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
        if (empty($linkedIds)) {
            return ['started_at' => null, 'closed_at' => null];
        }

        $placeholders = implode(',', array_fill(0, count($linkedIds), '?'));
        $stmt = $this->db->prepare("
            SELECT MAX(session_started) AS started_at,
                   MAX(session_closed) AS closed_at
            FROM jadwal
            WHERE id IN ($placeholders)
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

        $linkedIds = $this->getLinkedJadwalIds($jadwalId);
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

    private function getDraftSentSnapshotsByTask(string $jadwalId, array $taskIds): array
    {
        $validTaskIds = array_values(array_filter($taskIds, static fn ($id) => is_string($id) && Uuid::isValid($id)));
        if (empty($validTaskIds)) {
            return [];
        }

        $linkedIds = $this->getLinkedJadwalIds($jadwalId);
        $taPlaceholders = implode(',', array_fill(0, count($validTaskIds), '?'));
        $jPlaceholders = implode(',', array_fill(0, count($linkedIds), '?'));
        $stmt = $this->db->prepare("
            SELECT tugas_akhir_id, result_snapshot, draft_sent_at
            FROM jadwal
            WHERE tugas_akhir_id IN ($taPlaceholders)
              AND id IN ($jPlaceholders)
              AND type = 'skripsi'
              AND draft_sent_at IS NOT NULL
              AND deleted_at IS NULL
            ORDER BY draft_sent_at DESC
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
                $payload['sent_at'] = (string) $row['draft_sent_at'];
                $snapshots[$tId] = $payload;
            }
        }

        return $snapshots;
    }

    private function getStudentConfirmationForTask(string $tugasAkhirId, ?string $sinceTimestamp = null): ?array
    {
        if (!Uuid::isValid($tugasAkhirId)) {
            return null;
        }

        $sql = "
            SELECT student_confirmation_action, student_confirmed_at, draft_decision, final_decision
            FROM jadwal
            WHERE tugas_akhir_id = ?
              AND type = 'skripsi'
              AND student_confirmed_at IS NOT NULL
              AND deleted_at IS NULL
        ";
        $params = [$tugasAkhirId];
        if ($sinceTimestamp !== null && trim($sinceTimestamp) !== '') {
            $sql .= ' AND student_confirmed_at >= ?';
            $params[] = $sinceTimestamp;
        }
        $sql .= ' ORDER BY student_confirmed_at DESC LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        $decisionMap = [
            'lulus'        => 'Lulus',
            'lulus_revisi' => 'Lulus dengan Revisi',
            'tidak_lulus'  => 'Tidak Lulus',
        ];
        $decRaw = (string) ($row['final_decision'] ?: $row['draft_decision'] ?: '');

        return [
            'event'           => 'student_confirmation',
            'action'          => (string) $row['student_confirmation_action'],
            'keputusan_final' => $decisionMap[$decRaw] ?? '',
            'created_at'      => (string) $row['student_confirmed_at'],
        ];
    }

    private function fetchScoresForMember(string $tugasAkhirId, ?string $chairDosenId): array
    {
        if (!Uuid::isValid($tugasAkhirId)) {
            return [];
        }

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
                   ns.komponen_nilai_skripsi,
                   ns.skor,
                   ns.skor_rata,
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

        if ($startedAt !== null) {
            $sql .= ' AND ns.updated_at >= ?';
            $params[] = $startedAt;
        }

        $sql .= ' ORDER BY ns.updated_at DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    private function fetchLatestDraftNote(string $tugasAkhirId, string $jadwalId, ?string $dosenId = null): ?array
    {
        if (!Uuid::isValid($tugasAkhirId)) {
            return null;
        }

        $linkedIds = $this->getLinkedJadwalIds($jadwalId, [$tugasAkhirId]);
        $ph = implode(',', array_fill(0, count($linkedIds), '?'));
        $stmt = $this->db->prepare("
            SELECT result_snapshot, updated_at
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

        $payload = json_decode((string) $row['result_snapshot'], true);
        if (!is_array($payload)) {
            return null;
        }

        $entry = null;
        if ($dosenId !== null && isset($payload['draft_notes'][$dosenId]) && is_array($payload['draft_notes'][$dosenId])) {
            $entry = $payload['draft_notes'][$dosenId];
        } elseif ($dosenId === null && isset($payload['draft_note']) && is_array($payload['draft_note'])) {
            $entry = $payload['draft_note'];
        } elseif (($payload['event'] ?? '') === 'draft_note') {
            $payloadDosenId = trim((string) ($payload['dosen_id'] ?? ''));
            if ($dosenId === null || $payloadDosenId === '' || $payloadDosenId === $dosenId) {
                $entry = $payload;
            }
        }

        if ($entry === null) {
            return null;
        }

        $timezone = new DateTimeZone(self::TIMEZONE);
        $updatedStr = (string) ($entry['updated_at'] ?? $row['updated_at'] ?? 'now');
        $createdTs = (new DateTimeImmutable($updatedStr, $timezone))->getTimestamp();
        $nowTs = (new DateTimeImmutable('now', $timezone))->getTimestamp();

        return [
            'note'        => (string) ($entry['note'] ?? ''),
            'age_seconds' => max(0, $nowTs - $createdTs),
        ];
    }

    private function insertDraftNoteLog(
        string $tugasAkhirId,
        string $userId,
        string $statusTa,
        string $jadwalId,
        string $note,
        ?string $dosenId = null
    ): void {
        $timezone = new DateTimeZone(self::TIMEZONE);
        $nowStr = (new DateTimeImmutable('now', $timezone))->format('Y-m-d H:i:sP');
        $noteObj = [
            'event'      => 'draft_note',
            'jadwal_id'  => $jadwalId,
            'dosen_id'   => $dosenId,
            'note'       => $note,
            'updated_at' => $nowStr,
        ];
        $payload = json_encode($noteObj, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $dosenKey = ($dosenId !== null && $dosenId !== '') ? $dosenId : '_default';
        $linkedIds = $this->getLinkedJadwalIds($jadwalId, [$tugasAkhirId]);
        $ph = implode(',', array_fill(0, count($linkedIds), '?'));
        $updJadwal = $this->db->prepare("
            UPDATE jadwal
            SET result_snapshot = jsonb_set(
                    jsonb_set(
                        COALESCE(result_snapshot, '{}'::jsonb),
                        '{draft_notes}',
                        COALESCE(result_snapshot->'draft_notes', '{}'::jsonb),
                        true
                    ),
                    ARRAY['draft_notes', ?],
                    CAST(? AS JSONB),
                    true
                ),
                updated_at = CURRENT_TIMESTAMP
            WHERE tugas_akhir_id = ? AND id IN ($ph) AND deleted_at IS NULL
        ");
        $updJadwal->execute(array_merge([$dosenKey, $payload, $tugasAkhirId], $linkedIds));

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
            'Dosen menyimpan draf catatan Sidang Skripsi',
            $statusTa,
            $statusTa,
            $recipients,
            $payload
        );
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

    private function parseValidatedScore(string $raw, float $maxNilai, string $studentName, string $componentName, float $minNilai = 0.0): float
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
            throw new RuntimeException("Nilai untuk {$studentName} pada \"{$componentName}\" ({$val}) melebihi batas maksimum ({$maxNilai}).");
        }

        return round($val, 2);
    }

    /**
     * Memformat nama lengkap dosen beserta gelar depan dan gelar belakang.
     *
     * @param string|null $nama Nama lengkap dosen.
     * @param string|null $depan Gelar depan dosen.
     * @param string|null $belakang Gelar belakang dosen.
     * @return string Nama dosen terformat, atau '-' jika nama kosong.
     */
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
                return ['success' => false, 'message' => "Konfirmasi hasil sidang tidak dapat dilakukan pada status tugas akhir saat ini ({$statusLama})."];
            }

            // 4. Validasi status draf / penutupan sidang skripsi pada jadwal
            $jadwalStmt = $this->db->prepare("
                SELECT id,
                       status,
                       session_closed,
                       draft_sent_at,
                       draft_decision,
                       final_decision,
                       student_confirmed_at,
                       result_snapshot
                FROM jadwal
                WHERE tugas_akhir_id = ?
                  AND type = 'skripsi'
                  AND deleted_at IS NULL
                  AND (draft_sent_at IS NOT NULL OR session_closed IS NOT NULL)
                ORDER BY status DESC, COALESCE(session_closed, draft_sent_at) DESC
                LIMIT 1
                FOR UPDATE
            ");
            $jadwalStmt->execute([$tugasAkhirId]);
            $closureJadwal = $jadwalStmt->fetch(PDO::FETCH_ASSOC);

            if (!$closureJadwal) {
                if (!$hasOuterTx && $this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                return ['success' => false, 'message' => 'Draf hasil sidang skripsi belum dikirim oleh Ketua Penguji.'];
            }

            if (!empty($closureJadwal['session_closed'])) {
                if (!$hasOuterTx && $this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                return ['success' => false, 'message' => 'Sidang skripsi sudah ditutup; konfirmasi hasil tidak dapat dilakukan.'];
            }

            $closureJadwalId = (string) $closureJadwal['id'];
            $isDraftConfirmation = ($closureJadwal['session_closed'] === null && $closureJadwal['draft_sent_at'] !== null);
            $closureRefAt = $isDraftConfirmation
                ? (string) $closureJadwal['draft_sent_at']
                : (string) $closureJadwal['session_closed'];

            if ($closureJadwal['student_confirmed_at'] !== null && strtotime((string) $closureJadwal['student_confirmed_at']) >= strtotime($closureRefAt)) {
                if (!$hasOuterTx && $this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                return ['success' => false, 'message' => 'Hasil sidang skripsi untuk sesi ini sudah dikonfirmasi sebelumnya.'];
            }

            $decisionMap = [
                'lulus'        => 'Lulus',
                'lulus_revisi' => 'Lulus dengan Revisi',
                'tidak_lulus'  => 'Tidak Lulus',
            ];
            $closureDecRaw = (string) ($isDraftConfirmation ? ($closureJadwal['draft_decision'] ?? '') : ($closureJadwal['final_decision'] ?? ''));

            // Jika mahasiswa ingin menerima hasil, pastikan keputusan penguji adalah Diterima / Draf Dikirim (bukan Tidak Lulus)
            if ($actionType === 'terima' && $closureDecRaw === 'tidak_lulus') {
                if (!$hasOuterTx && $this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                return ['success' => false, 'message' => 'Anda tidak dapat menerima hasil karena sidang skripsi dinyatakan Tidak Diterima oleh dewan penguji.'];
            }

            // 5. Tentukan status baru & aktivitas log berdasarkan apakah masih tahap draf atau sudah ditutup
            $closureData = json_decode((string) ($closureJadwal['result_snapshot'] ?? ''), true);
            $keputusanFinal = $decisionMap[$closureDecRaw]
                ?? (is_array($closureData) ? trim((string) ($closureData['keputusan_final'] ?? '')) : '');
            if ($keputusanFinal === '' && $closureDecRaw !== 'tidak_lulus') {
                $hasAnyRevisions = is_array($closureData) && (!empty($closureData['revisions']) || trim((string) ($closureData['catatan_revisi'] ?? '')) !== '');
                $keputusanFinal = $hasAnyRevisions ? 'Lulus dengan Revisi' : 'Lulus';
            }

            $requiresRevisi = false;
            $confirmedKeputusan = $keputusanFinal;
            if ($isDraftConfirmation) {
                // Tahap draf: simpan konfirmasi mahasiswa, status tetap sidang_skripsi hingga Ketua Penguji menetapkan hasil akhir
                $statusBaru = 'sidang_skripsi';
                if ($actionType === 'terima') {
                    $confirmedKeputusan = $keputusanFinal === 'Lulus' ? 'Lulus' : 'Lulus dengan Revisi';
                    $aktivitas = "Mahasiswa menerima draf hasil ({$confirmedKeputusan})";
                    $flashMsg = 'Konfirmasi penerimaan draf berhasil dikirim. Menunggu Ketua Penguji menetapkan hasil akhir dan menerbitkan Berita Acara.';
                } else {
                    $confirmedKeputusan = 'Tidak Lulus';
                    $aktivitas = 'Mahasiswa menolak draf hasil sidang (Tidak Lulus)';
                    $flashMsg = 'Penolakan draf berhasil dikirim. Menunggu Ketua Penguji menetapkan hasil akhir (Tidak Lulus) dan menerbitkan Berita Acara.';
                }

                $updConfirm = $this->db->prepare("
                    UPDATE jadwal
                    SET student_confirmation_action = ?::enum_type_student_confirmation,
                        student_confirmed_at = CURRENT_TIMESTAMP,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = ?
                ");
                $updConfirm->execute([$actionType, $closureJadwalId]);
            } elseif ($actionType === 'terima') {
                if ($keputusanFinal === 'Lulus') {
                    $statusBaru = 'lulus';
                    $confirmedKeputusan = 'Lulus';
                    $aktivitas = 'Mahasiswa menerima hasil sidang skripsi (Lulus). Berita Acara diterbitkan.';
                    $flashMsg = 'Hasil sidang skripsi berhasil diterima. Selamat, Anda dinyatakan Lulus tanpa perlu Revisi Skripsi dan Berita Acara telah diterbitkan!';
                } else {
                    // Alur 2: Lulus dengan Revisi -> wajib menyelesaikan Revisi Skripsi
                    $requiresRevisi = true;
                    $statusBaru = 'revisi_skripsi';
                    $confirmedKeputusan = 'Lulus dengan Revisi';
                    $aktivitas = 'Mahasiswa menerima hasil sidang skripsi (Lulus dengan Revisi). Berita Acara diterbitkan.';
                    $flashMsg = 'Hasil sidang skripsi berhasil diterima. Anda dinyatakan Lulus dengan Revisi — silakan selesaikan Revisi Skripsi dan tunggu konfirmasi Ketua Penguji.';
                }

                $updConfirm = $this->db->prepare("
                    UPDATE jadwal
                    SET student_confirmation_action = 'terima'::enum_type_student_confirmation,
                        student_confirmed_at = CURRENT_TIMESTAMP,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = ?
                ");
                $updConfirm->execute([$closureJadwalId]);
            } else { // Alur 3: Tolak hasil -> ditetapkan Tidak Lulus & kembali ke bimbingan skripsi (+1 bimbingan)
                $statusBaru = 'bimbingan_skripsi';
                $confirmedKeputusan = 'Tidak Lulus';
                $aktivitas = 'Mahasiswa menolak hasil sidang skripsi — Hasil Sidang Tidak Diterima (Tidak Lulus).';
                $flashMsg = 'Anda telah menolak hasil sidang. Hasil akhir ditetapkan Tidak Lulus dan Anda harus menyelesaikan +1 bimbingan tambahan pada tahap Bimbingan Skripsi.';

                $deactivateJadwal = $this->db->prepare("
                    UPDATE jadwal
                    SET status = FALSE,
                        student_confirmation_action = 'tolak'::enum_type_student_confirmation,
                        student_confirmed_at = CURRENT_TIMESTAMP,
                        final_decision = 'tidak_lulus'::enum_type_keputusan,
                        needs_reschedule = TRUE,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = ?
                ");
                $deactivateJadwal->execute([$closureJadwalId]);
            }

            // 6. Update status tugas akhir jika berubah
            if ($statusBaru !== $statusLama) {
                $updStmt = $this->db->prepare("
                    UPDATE tugas_akhir
                    SET status = ?,
                        skripsi_approval_status = CASE WHEN ? = 'bimbingan_skripsi' THEN 'belum_diajukan'::enum_type_tugas_akhir_approval_status ELSE skripsi_approval_status END,
                        skripsi_approval_note = CASE WHEN ? = 'bimbingan_skripsi' THEN NULL ELSE skripsi_approval_note END,
                        skripsi_registered_at = CASE WHEN ? = 'bimbingan_skripsi' THEN NULL ELSE skripsi_registered_at END,
                        skripsi_rejection_count = CASE WHEN ? = 'bimbingan_skripsi' AND ? = 'sidang_skripsi' THEN skripsi_rejection_count + 1 ELSE skripsi_rejection_count END,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = ?
                ");
                $updStmt->execute([$statusBaru, $statusBaru, $statusBaru, $statusBaru, $statusBaru, $statusLama, $tugasAkhirId]);
            }

            // 7. Catat ke log_tugas_akhir
            $confirmPayload = json_encode([
                'event'                  => 'student_confirmation',
                'action'                 => $actionType,
                'keputusan_final'        => $confirmedKeputusan,
                'berita_acara_sk_issued' => !$isDraftConfirmation,
                'message'                => $aktivitas,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            // #23: Mahasiswa menerima/menolak hasil nilai akhir skripsi -> ke Dosen Pembimbing & Admin
            $taCtx = LogTugasAkhirModel::getTugasAkhirContext($this->db, $tugasAkhirId);
            $mhsNama = (string) ($taCtx['mahasiswa_nama'] ?? 'Mahasiswa');
            $recipients = LogTugasAkhirModel::getAdminRecipients($this->db, '/admin/skripsi/penilaian');
            if (!empty($taCtx['pembimbing_user_id'])) {
                $recipients[] = ['user_id' => (string) $taCtx['pembimbing_user_id'], 'role' => 'dosen', 'url' => '/dosen/skripsi/penjadwalan'];
            }
            $confirmMessage = $actionType === 'tolak'
                ? "{$mhsNama} menolak hasil nilai akhir sidang skripsi"
                : "{$mhsNama} menerima hasil nilai akhir sidang skripsi ({$confirmedKeputusan})";

            LogTugasAkhirModel::notify(
                $this->db,
                $tugasAkhirId,
                $userId,
                'skripsi',
                $confirmMessage,
                $statusLama,
                $statusBaru,
                $recipients,
                $confirmPayload
            );

            if (!$hasOuterTx) {
                $this->db->commit();
            }

            return [
                'success'         => true,
                'message'         => $flashMsg,
                'requires_revisi' => $requiresRevisi,
                'keputusan_final' => $confirmedKeputusan,
            ];
        } catch (\Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('confirmStudentSkripsiResult error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Terjadi kesalahan sistem saat memproses konfirmasi hasil sidang.'];
        }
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
            $this->softDeleteStaleScores($pengujiId);
            return;
        }

        $skor = round($sumSkor, 2);
        $skorRata = round($skor / 4, 2);
        $jsonPayload = json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';

        $findStmt = $this->db->prepare('
            SELECT id, komponen_penilaian_id, komponen_nilai_skripsi AS komponen_json, skor, skor_rata, catatan
            FROM nilai_skripsi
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
                    UPDATE nilai_skripsi
                    SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                    WHERE penguji_id = ? AND id <> ? AND deleted_at IS NULL
                ');
                $cleanupStmt->execute([$pengujiId, $keepId]);
            }

            $existingJsonDecoded = json_decode((string) ($keepRow['komponen_json'] ?? '[]'), true);
            $sameJson = is_array($existingJsonDecoded)
                && $this->normalizeScoreItems($existingJsonDecoded) === $this->normalizeScoreItems($items);
            $samePrimary = (string) ($keepRow['komponen_penilaian_id'] ?? '') === $primaryKomponenId;
            $sameSkor = abs((float) ($keepRow['skor'] ?? -1) - $skor) < 0.005;
            $sameRata = abs((float) ($keepRow['skor_rata'] ?? -1) - $skorRata) < 0.005;
            $sameNote = ($keepRow['catatan'] ?? null) === $catatan;

            if ($sameJson && $samePrimary && $sameSkor && $sameRata && $sameNote) {
                return;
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
            $updStmt->execute([$primaryKomponenId, $jsonPayload, $skor, $skorRata, $catatan, $keepId]);
            return;
        }

        $insStmt = $this->db->prepare('
            INSERT INTO nilai_skripsi (
                id, penguji_id, komponen_penilaian_id, catatan, komponen_nilai_skripsi, skor, skor_rata, created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        ');
        $insStmt->execute([Uuid::uuid4()->toString(), $pengujiId, $primaryKomponenId, $catatan, $jsonPayload, $skor, $skorRata]);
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
