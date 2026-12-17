<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../core/SkPdfGenerator.php';
require_once __DIR__ . '/../../core/BeritaAcaraSkripsiPdfGenerator.php';
require_once __DIR__ . '/../../models/DosenPenilaianSkripsiModel.php';
require_once __DIR__ . '/../../models/SuratKeputusanModel.php';
require_once __DIR__ . '/../../models/BeritaAcaraSkripsiModel.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class PenilaianSkripsi
{
    private DosenPenilaianSkripsiModel $model;
    private Loader $load;
    private string $dosenId;

    public function __construct()
    {
        Auth::startSession();

        if (!Auth::check()) {
            Auth::flash('login_error', 'Silakan login terlebih dahulu.');
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        if (!Auth::hasRole('dosen')) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }

        $this->model = new DosenPenilaianSkripsiModel();
        $this->load = new Loader();

        $user = Auth::user();
        $dosenId = $this->model->dosenIdForUser((string) ($user['id'] ?? ''));
        if ($dosenId === null) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }

        $this->dosenId = $dosenId;
    }

    /**
     * Kompatibilitas rute /penilaian-skripsi?jadwal_id={id}.
     */
    public function legacyRedirect(): void
    {
        $jadwalId = trim((string) ($_GET['jadwal_id'] ?? ''));
        if ($jadwalId !== '' && Uuid::isValid($jadwalId)) {
            header('Location: ' . BASE_URL . '/dosen/skripsi/penjadwalan/' . rawurlencode($jadwalId) . '/nilai');
            exit;
        }

        header('Location: ' . BASE_URL . '/dosen/skripsi/penjadwalan');
        exit;
    }

    /**
     * Halaman form penilaian Sidang Skripsi:
     * GET /dosen/skripsi/penjadwalan/{id}/nilai
     */
    public function index(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $viewDosenId = trim((string) ($_GET['penilai'] ?? ''));
        $gradingData = $this->model->getGradingSession($id, $this->dosenId, $viewDosenId !== '' ? $viewDosenId : null);
        if ($gradingData === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        if (empty($gradingData['authorized'])) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            return;
        }

        $oldScoresRaw = Auth::pullFlash('old_scores');
        $oldRevisionsRaw = Auth::pullFlash('old_revisions');
        $oldDecisionsRaw = Auth::pullFlash('old_decisions');
        $oldScores = $oldScoresRaw ? (json_decode($oldScoresRaw, true) ?: []) : [];
        $oldRevisions = $oldRevisionsRaw ? (json_decode($oldRevisionsRaw, true) ?: []) : [];
        $oldDecisions = $oldDecisionsRaw ? (json_decode($oldDecisionsRaw, true) ?: []) : [];

        if (!empty($gradingData['isViewingOwn']) && empty($gradingData['isClosed']) && (!empty($oldScores) || !empty($oldRevisions) || !empty($oldDecisions))) {
            foreach ($gradingData['session']['members'] as &$member) {
                $taId = (string) $member['tugas_akhir_id'];
                if (isset($oldScores[$taId]) && is_array($oldScores[$taId])) {
                    foreach ($oldScores[$taId] as $compId => $val) {
                        $member['scores'][(string) $compId] = (string) $val;
                    }
                }
                if (isset($oldRevisions[$taId])) {
                    $member['revision'] = (string) $oldRevisions[$taId];
                }
                if (!empty($gradingData['isChair']) && isset($oldDecisions[$taId])) {
                    $member['keputusan_final'] = (string) $oldDecisions[$taId];
                }
            }
            unset($member);
        }

        $this->load->view('views/dosen/penilaian-skripsi/index.php', [
            'session'               => $gradingData['session'],
            'components'            => $gradingData['components'],
            'isChair'               => $gradingData['isChair'],
            'examinerRoleLabel'     => $gradingData['examinerRoleLabel'],
            'loggedInDosenId'           => $gradingData['loggedInDosenId'],
            'activeAssessorDosenId'     => $gradingData['activeAssessorDosenId'],
            'activeAssessor'            => $gradingData['activeAssessor'],
            'isViewingOwn'              => $gradingData['isViewingOwn'],
            'isStarted'                 => $gradingData['isStarted'],
            'isClosed'                  => $gradingData['isClosed'],
            'canStart'                  => $gradingData['canStart'],
            'timeReached'               => $gradingData['timeReached'],
            'viewDelaySeconds'          => $gradingData['viewDelaySeconds'],
            'delayPending'              => $gradingData['delayPending'],
            'delayRemainingSeconds'     => $gradingData['delayRemainingSeconds'],
            'draftSentToAny'            => !empty($gradingData['draftSentToAny']),
            'hasPassingMember'          => !empty($gradingData['hasPassingMember']),
            'allDraftEligibleConfirmed' => !empty($gradingData['allDraftEligibleConfirmed']),
            'baseActionUrl'             => BASE_URL . '/dosen/skripsi/penjadwalan/' . rawurlencode($id) . '/nilai',
            'success'                   => Auth::pullFlash('success'),
            'error'                     => Auth::pullFlash('error'),
            'currentUser'               => Auth::user(),
        ]);
    }

    /**
     * Halaman Draf Akumulasi Hasil Sidang Skripsi (transparansi 4 penilai & gerbang konfirmasi mahasiswa).
     * GET /dosen/skripsi/penjadwalan/{id}/nilai/draf
     */
    public function draft(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $gradingData = $this->model->getGradingSession($id, $this->dosenId, null);
        if ($gradingData === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        if (empty($gradingData['authorized'])) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            return;
        }

        $allMembersAssessorsFilled = !empty($gradingData['session']['members']);
        foreach ((array) ($gradingData['session']['members'] ?? []) as $mItem) {
            if (empty($mItem['all_assessors_filled'])) {
                $allMembersAssessorsFilled = false;
                break;
            }
        }

        if (empty($gradingData['isClosed']) && !$allMembersAssessorsFilled) {
            Auth::flash('error', 'Halaman Draf Hasil Sidang baru dapat dibuka setelah keempat penilai (Ketua Penguji, Penguji 2, Penguji 3, dan Dosen Pembimbing) menyimpan seluruh komponen penilaian.');
            header('Location: ' . BASE_URL . '/dosen/skripsi/penjadwalan/' . rawurlencode($id) . '/nilai');
            exit;
        }

        $this->load->view('views/dosen/penilaian-skripsi/draft.php', [
            'session'                   => $gradingData['session'],
            'components'                => $gradingData['components'],
            'isChair'                   => $gradingData['isChair'],
            'examinerRoleLabel'         => $gradingData['examinerRoleLabel'],
            'loggedInDosenId'           => $gradingData['loggedInDosenId'],
            'isStarted'                 => $gradingData['isStarted'],
            'isClosed'                  => $gradingData['isClosed'],
            'draftSentToAny'            => !empty($gradingData['draftSentToAny']),
            'hasPassingMember'          => !empty($gradingData['hasPassingMember']),
            'allDraftEligibleConfirmed' => !empty($gradingData['allDraftEligibleConfirmed']),
            'baseActionUrl'             => BASE_URL . '/dosen/skripsi/penjadwalan/' . rawurlencode($id) . '/nilai',
            'success'                   => Auth::pullFlash('success'),
            'error'                     => Auth::pullFlash('error'),
            'currentUser'               => Auth::user(),
        ]);
    }

    /**
     * Endpoint JSON read-only untuk menyegarkan status penilaian 4 penilai dan progres konfirmasi mahasiswa tanpa reload.
     *
     * Technical Sketch:
     * - Route: `GET /dosen/skripsi/penjadwalan/{id}/nilai/status` (dispatched via `index.php` front controller)
     * - Access Control: Requires authenticated `dosen` session (enforced in `__construct()`) and panel membership
     *   verified via `DosenPenilaianSkripsiModel::getGradingSession($id, $this->dosenId, null)` (returns 404 on invalid UUID/missing session, 403 when unauthorized)
     * - Response Headers: `Content-Type: application/json; charset=utf-8` and `Cache-Control: no-store, no-cache, must-revalidate`
     * - Data Strategy: Reuses existing `getGradingSession()` output without issuing new SQL queries; builds `members` summary (`nrp`, `nrb`, `ns`, `angka_mutu`, `huruf_mutu`, `assessors`) and session state flags
     *
     * @param string $id UUID v4 jadwal sidang skripsi
     * @return void Outputs JSON payload with HTTP status 200, 403, or 404
     */
    public function status(string $id): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');

        if (!Uuid::isValid($id)) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'message' => 'ID jadwal tidak valid.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $gradingData = $this->model->getGradingSession($id, $this->dosenId, null);
        if ($gradingData === null) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'message' => 'Sesi penilaian tidak ditemukan.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        if (empty($gradingData['authorized'])) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'message' => 'Anda tidak memiliki akses ke sesi penilaian ini.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $rawMembers = (array) ($gradingData['session']['members'] ?? []);
        $allMembersAssessorsFilled = !empty($rawMembers);
        $membersPayload = [];

        foreach ($rawMembers as $mItem) {
            $memberFilled = !empty($mItem['all_assessors_filled']);
            if (!$memberFilled) {
                $allMembersAssessorsFilled = false;
            }

            $assessorsPayload = [];
            foreach ((array) ($mItem['assessors'] ?? []) as $a) {
                $roleKey = strtolower(trim((string) ($a['role_key'] ?? '')));
                $peran = (string) ($a['peran'] ?? '-');
                $isPembimbing = $roleKey === 'pembimbing' || str_contains(strtolower(trim($peran)), 'pembimbing');

                $assessorsPayload[] = [
                    'dosen_id'      => (string) ($a['dosen_id'] ?? ''),
                    'peran'         => $peran,
                    'nama'          => (string) ($a['nama'] ?? '-'),
                    'is_pembimbing' => $isPembimbing,
                    'all_filled'    => !empty($a['all_filled']),
                    'total_score'   => round((float) ($a['total_score'] ?? 0), 2),
                ];
            }

            $membersPayload[] = [
                'tugas_akhir_id'       => (string) ($mItem['tugas_akhir_id'] ?? ''),
                'name'                 => (string) ($mItem['name'] ?? '-'),
                'all_assessors_filled' => $memberFilled,
                'nrp'                  => round((float) ($mItem['nrp'] ?? 0), 2),
                'nrb'                  => round((float) ($mItem['nrb'] ?? 0), 2),
                'ns'                   => round((float) ($mItem['ns'] ?? 0), 2),
                'angka_mutu'           => round((float) ($mItem['angka_mutu'] ?? 0), 2),
                'huruf_mutu'           => (string) ($mItem['huruf_mutu'] ?? '-'),
                'assessors'            => $assessorsPayload,
            ];
        }

        echo json_encode([
            'ok'                           => true,
            'refreshed_at'                 => date('H:i:s'),
            'is_started'                   => !empty($gradingData['isStarted']),
            'is_closed'                    => !empty($gradingData['isClosed']),
            'is_chair'                     => !empty($gradingData['isChair']),
            'all_members_assessors_filled' => $allMembersAssessorsFilled,
            'draft_sent_to_any'            => !empty($gradingData['draftSentToAny']),
            'all_draft_eligible_confirmed' => !empty($gradingData['allDraftEligibleConfirmed']),
            'members'                      => $membersPayload,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Mengirim draf hasil sidang (nilai >= minimum) ke mahasiswa untuk dikonfirmasi (Terima / Tolak).
     * POST /dosen/skripsi/penjadwalan/{id}/nilai/kirim-draf
     */
    public function sendDraft(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $userId = (string) (Auth::user()['id'] ?? '');
        $redirectTo = BASE_URL . '/dosen/skripsi/penjadwalan/' . rawurlencode($id) . '/nilai/draf';
        $decisionsInput = is_array($_POST['keputusan_final'] ?? null) ? $_POST['keputusan_final'] : [];

        try {
            $this->model->sendDraftToStudent($id, $this->dosenId, $userId, $decisionsInput);
            Auth::flash('success', 'Draf status, penilaian, dan catatan revisi berhasil dikirim ke mahasiswa. Menunggu konfirmasi mahasiswa (Terima / Tolak) sebelum penetapan akhir.');
        } catch (RuntimeException $e) {
            if ($e->getCode() === 404) {
                http_response_code(404);
                require __DIR__ . '/../../views/errors/404.php';
                return;
            }
            if ($e->getCode() === 403) {
                http_response_code(403);
                require __DIR__ . '/../../views/errors/403.php';
                return;
            }
            Auth::flash('error', $e->getMessage());
        } catch (Throwable $e) {
            error_log('PenilaianSkripsi::sendDraft error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal mengirim draf hasil sidang ke mahasiswa.');
        }

        header('Location: ' . $redirectTo);
        exit;
    }

    /**
     * Memulai sesi sidang skripsi (khusus Ketua Penguji, saat >= waktu_mulai).
     * POST /dosen/skripsi/penjadwalan/{id}/nilai/mulai
     */
    public function start(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $userId = (string) (Auth::user()['id'] ?? '');
        $redirectTo = BASE_URL . '/dosen/skripsi/penjadwalan/' . rawurlencode($id) . '/nilai';

        try {
            $this->model->startSession($id, $this->dosenId, $userId);
            Auth::flash('success', 'Sesi penilaian Sidang Skripsi berhasil dimulai. Silakan isi nilai dan catatan revisi untuk setiap mahasiswa.');
        } catch (RuntimeException $e) {
            if ($e->getCode() === 404) {
                http_response_code(404);
                require __DIR__ . '/../../views/errors/404.php';
                return;
            }
            if ($e->getCode() === 403) {
                http_response_code(403);
                require __DIR__ . '/../../views/errors/403.php';
                return;
            }
            Auth::flash('error', $e->getMessage());
        } catch (Throwable $e) {
            error_log('PenilaianSkripsi::start error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal memulai sesi sidang skripsi. Silakan coba kembali.');
        }

        header('Location: ' . $redirectTo);
        exit;
    }

    /**
     * Menyimpan draft nilai & catatan revisi sidang skripsi (khusus Ketua Penguji).
     * POST /dosen/skripsi/penjadwalan/{id}/nilai/simpan
     */
    public function saveDraft(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $userId = (string) (Auth::user()['id'] ?? '');
        $redirectTo = BASE_URL . '/dosen/skripsi/penjadwalan/' . rawurlencode($id) . '/nilai';

        $scoresInput = is_array($_POST['scores'] ?? null) ? $_POST['scores'] : [];
        $revisionsInput = is_array($_POST['revision'] ?? null) ? $_POST['revision'] : [];

        try {
            $this->model->saveDraftScores($id, $this->dosenId, $userId, $scoresInput, $revisionsInput);
            Auth::flash('success', 'Draft nilai dan catatan revisi sidang skripsi berhasil disimpan.');
        } catch (RuntimeException $e) {
            if ($e->getCode() === 404) {
                http_response_code(404);
                require __DIR__ . '/../../views/errors/404.php';
                return;
            }
            if ($e->getCode() === 403) {
                http_response_code(403);
                require __DIR__ . '/../../views/errors/403.php';
                return;
            }
            Auth::flash('error', $e->getMessage());
            Auth::flash('old_scores', json_encode($scoresInput));
            Auth::flash('old_revisions', json_encode($revisionsInput));
        } catch (Throwable $e) {
            error_log('PenilaianSkripsi::saveDraft error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menyimpan draft penilaian sidang skripsi.');
            Auth::flash('old_scores', json_encode($scoresInput));
            Auth::flash('old_revisions', json_encode($revisionsInput));
        }

        header('Location: ' . $redirectTo);
        exit;
    }

    /**
     * Menutup sesi sidang skripsi & mempublikasikan hasil (khusus Ketua Penguji).
     * POST /dosen/skripsi/penjadwalan/{id}/nilai/tutup
     */
    public function close(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $userId = (string) (Auth::user()['id'] ?? '');
        $fromDraft = !empty($_POST['from_draft']);
        $redirectTo = BASE_URL . '/dosen/skripsi/penjadwalan/' . rawurlencode($id) . ($fromDraft ? '/nilai/draf' : '/nilai');

        try {
            $result = $this->model->closeSession($id, $this->dosenId, $userId);
            $msg = 'Hasil sidang skripsi resmi ditetapkan. Berita Acara dan Surat Keputusan (SK) telah diterbitkan secara otomatis.';
            Auth::flash('success', $msg);
        } catch (RuntimeException $e) {
            if ($e->getCode() === 404) {
                http_response_code(404);
                require __DIR__ . '/../../views/errors/404.php';
                return;
            }
            if ($e->getCode() === 403) {
                http_response_code(403);
                require __DIR__ . '/../../views/errors/403.php';
                return;
            }
            Auth::flash('error', $e->getMessage());
        } catch (Throwable $e) {
            error_log('PenilaianSkripsi::close error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menutup sesi sidang skripsi. Pastikan seluruh nilai terisi dengan benar.');
        }

        header('Location: ' . $redirectTo);
        exit;
    }

    /**
     * Mengunduh / menampilkan PDF Surat Keputusan (SK) Sidang Skripsi oleh panel dosen (Ketua, Penguji 2/3, Pembimbing).
     * GET /dosen/skripsi/penjadwalan/{id}/nilai/sk/{taId}
     */
    public function downloadSk(string $id, string $taId): void
    {
        if (!Uuid::isValid($id) || !Uuid::isValid($taId)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $skModel = new SuratKeputusanModel();
        if (!$skModel->canDosenAccessSk($id, $taId, $this->dosenId)) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            return;
        }

        $skData = $skModel->getSkDataForTask($taId, $id);
        if ($skData === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $forceDownload = !empty($_GET['download']) && (string) $_GET['download'] !== '0';
        SkPdfGenerator::streamSkPdf($skData, $forceDownload);
    }

    /**
     * Streams or downloads the generated Berita Acara Sidang Skripsi PDF from a closed Skripsi grading session.
     *
     * Technical Sketch:
     * - Route: `GET /dosen/skripsi/penjadwalan/{id}/nilai/berita-acara/{taId}` (`?download=1` for attachment, default inline).
     * - Access Control: Requires authenticated `dosen` session and verifies panel/advisor relation via
     *   `BeritaAcaraSkripsiModel::canDosenAccessBeritaAcara($taId, $this->dosenId, $id)`.
     *
     * @param string $id Skripsi `jadwal.id` UUID
     * @param string $taId Tugas Akhir UUID
     * @return void Streams PDF bytes or renders HTTP 403/404 error page
     */
    public function downloadBeritaAcara(string $id, string $taId): void
    {
        if (!Uuid::isValid($id) || !Uuid::isValid($taId)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $baModel = new BeritaAcaraSkripsiModel();
        if (!$baModel->canDosenAccessBeritaAcara($taId, $this->dosenId, $id)) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            return;
        }

        $baData = $baModel->getBeritaAcaraDataForTask($taId, $id);
        if ($baData === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $forceDownload = !empty($_GET['download']) && (string) $_GET['download'] !== '0';
        BeritaAcaraSkripsiPdfGenerator::streamPdf($baData, $forceDownload);
    }
}
