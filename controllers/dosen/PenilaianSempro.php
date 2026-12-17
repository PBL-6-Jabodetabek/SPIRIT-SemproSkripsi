<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../core/BeritaAcaraSemproPdfGenerator.php';
require_once __DIR__ . '/../../models/DosenPenilaianSemproModel.php';
require_once __DIR__ . '/../../models/BeritaAcaraSemproModel.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class PenilaianSempro
{
    private DosenPenilaianSemproModel $model;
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

        $this->model = new DosenPenilaianSemproModel();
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
     * Kompatibilitas rute lama /penilaian-sempro?jadwal_id={id}.
     */
    public function legacyRedirect(): void
    {
        $jadwalId = trim((string) ($_GET['jadwal_id'] ?? ''));
        if ($jadwalId !== '' && Uuid::isValid($jadwalId)) {
            header('Location: ' . BASE_URL . '/dosen/sempro/penjadwalan/' . rawurlencode($jadwalId) . '/nilai');
            exit;
        }

        header('Location: ' . BASE_URL . '/dosen/sempro/penjadwalan');
        exit;
    }

    /**
     * Halaman form penilaian Seminar Proposal:
     * GET /dosen/sempro/penjadwalan/{id}/nilai
     */
    public function index(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $gradingData = $this->model->getGradingSession($id, $this->dosenId);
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
        $oldScores = $oldScoresRaw ? (json_decode($oldScoresRaw, true) ?: []) : [];
        $oldRevisions = $oldRevisionsRaw ? (json_decode($oldRevisionsRaw, true) ?: []) : [];

        // Terapkan kembali input terakhir jika validasi gagal agar Ketua Penguji tidak perlu mengetik ulang
        if (!empty($gradingData['isChair']) && empty($gradingData['isClosed']) && (!empty($oldScores) || !empty($oldRevisions))) {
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
            }
            unset($member);
        }

        $this->load->view('views/dosen/penilaian-sempro/index.php', [
            'session'               => $gradingData['session'],
            'components'            => $gradingData['components'],
            'isChair'               => $gradingData['isChair'],
            'examinerRoleLabel'     => $gradingData['examinerRoleLabel'],
            'isStarted'             => $gradingData['isStarted'],
            'isClosed'              => $gradingData['isClosed'],
            'canStart'              => $gradingData['canStart'],
            'timeReached'           => $gradingData['timeReached'],
            'viewDelaySeconds'      => $gradingData['viewDelaySeconds'],
            'delayPending'          => $gradingData['delayPending'],
            'delayRemainingSeconds' => $gradingData['delayRemainingSeconds'],
            'baseActionUrl'         => BASE_URL . '/dosen/sempro/penjadwalan/' . rawurlencode($id) . '/nilai',
            'success'               => Auth::pullFlash('success'),
            'error'                 => Auth::pullFlash('error'),
            'currentUser'           => Auth::user(),
        ]);
    }

    /**
     * Endpoint JSON read-only untuk menyegarkan nilai, catatan revisi, dan status sesi penilaian sempro tanpa reload halaman.
     *
     * Technical Sketch:
     * - Route: `GET /dosen/sempro/penjadwalan/{id}/nilai/status` (dispatched via `index.php` front controller)
     * - Access Control: Requires authenticated `dosen` session (enforced in `__construct()`) and panel membership
     *   verified via `DosenPenilaianSemproModel::getGradingSession($id, $this->dosenId)` (returns 404 on invalid UUID/missing session, 403 when unauthorized)
     * - Response Headers: `Content-Type: application/json; charset=utf-8` and `Cache-Control: no-store, no-cache, must-revalidate`
     * - Data Strategy: Reuses `getGradingSession()` output so non-chair sync delay (`hidden_score_components`, `revision_hidden_by_delay`) is enforced consistently with `index()`
     *
     * @param string $id UUID v4 jadwal seminar proposal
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

        $gradingData = $this->model->getGradingSession($id, $this->dosenId);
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

        $components = (array) ($gradingData['components'] ?? []);
        $membersPayload = [];
        foreach ((array) ($gradingData['session']['members'] ?? []) as $member) {
            $memberScores = is_array($member['scores'] ?? null) ? $member['scores'] : [];
            $hiddenComponents = is_array($member['hidden_score_components'] ?? null) ? $member['hidden_score_components'] : [];

            $visibleScores = [];
            $hiddenCompMap = [];
            foreach ($components as $component) {
                $compId = (string) ($component['id'] ?? '');
                if ($compId === '') {
                    continue;
                }
                if (!empty($hiddenComponents[$compId])) {
                    $hiddenCompMap[$compId] = true;
                } elseif (isset($memberScores[$compId]) && $memberScores[$compId] !== '') {
                    $visibleScores[$compId] = (string) $memberScores[$compId];
                }
            }

            $revisionHidden = !empty($member['revision_hidden_by_delay']);

            $membersPayload[] = [
                'tugas_akhir_id'           => (string) ($member['tugas_akhir_id'] ?? ''),
                'name'                     => (string) ($member['name'] ?? '-'),
                'scores'                   => (object) $visibleScores,
                'hidden_score_components'  => (object) $hiddenCompMap,
                'revision'                 => $revisionHidden ? '' : (string) ($member['revision'] ?? ''),
                'revision_hidden_by_delay' => $revisionHidden,
                'total_score'              => round((float) ($member['total_score'] ?? 0), 2),
                'filled_count'             => (int) ($member['filled_count'] ?? 0),
                'component_count'          => (int) ($member['component_count'] ?? count($components)),
                'all_filled'               => !empty($member['all_filled']),
                'meets_minimum'            => !empty($member['meets_minimum']),
                'status_hasil'             => $member['status_hasil'] ?? null,
                'bimbingan_sebelum'        => (int) ($member['bimbingan_sebelum'] ?? 0),
                'min_bimbingan_baru'       => (int) ($member['min_bimbingan_baru'] ?? 0),
            ];
        }

        echo json_encode([
            'ok'                      => true,
            'refreshed_at'            => date('H:i:s'),
            'is_started'              => !empty($gradingData['isStarted']),
            'is_closed'               => !empty($gradingData['isClosed']),
            'is_chair'                => !empty($gradingData['isChair']),
            'view_delay_seconds'      => max(0, (int) ($gradingData['viewDelaySeconds'] ?? 10)),
            'delay_pending'           => !empty($gradingData['delayPending']),
            'delay_remaining_seconds' => max(0, (int) ($gradingData['delayRemainingSeconds'] ?? 0)),
            'max_score'               => round((float) ($gradingData['session']['max_score'] ?? 0), 2),
            'minimum_score'           => round((float) ($gradingData['session']['minimum_score'] ?? 0), 2),
            'members'                 => $membersPayload,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Memulai sesi seminar proposal (khusus Ketua Penguji, saat >= waktu_mulai).
     * POST /dosen/sempro/penjadwalan/{id}/nilai/mulai
     */
    public function start(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $userId = (string) (Auth::user()['id'] ?? '');
        $redirectTo = BASE_URL . '/dosen/sempro/penjadwalan/' . rawurlencode($id) . '/nilai';

        try {
            $this->model->startSession($id, $this->dosenId, $userId);
            Auth::flash('success', 'Sesi penilaian Seminar Proposal berhasil dimulai. Silakan isi nilai dan catatan revisi untuk setiap mahasiswa.');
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
            error_log('PenilaianSempro::start error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal memulai sesi penilaian. Silakan coba kembali.');
        }

        header('Location: ' . $redirectTo);
        exit;
    }

    /**
     * Menyimpan draft penilaian dan catatan revisi selama sesi berlangsung (khusus Ketua Penguji).
     * POST /dosen/sempro/penjadwalan/{id}/nilai/simpan
     */
    public function saveDraft(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $userId = (string) (Auth::user()['id'] ?? '');
        $scoresInput = is_array($_POST['scores'] ?? null) ? $_POST['scores'] : [];
        $revisionsInput = is_array($_POST['revision'] ?? null) ? $_POST['revision'] : [];
        $redirectTo = BASE_URL . '/dosen/sempro/penjadwalan/' . rawurlencode($id) . '/nilai';

        try {
            $this->model->saveDraft($id, $this->dosenId, $userId, $scoresInput, $revisionsInput);
            Auth::flash('success', 'Draft penilaian dan catatan revisi berhasil disimpan.');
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
            error_log('PenilaianSempro::saveDraft error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menyimpan draft penilaian. Silakan coba kembali.');
            Auth::flash('old_scores', json_encode($scoresInput));
            Auth::flash('old_revisions', json_encode($revisionsInput));
        }

        header('Location: ' . $redirectTo);
        exit;
    }

    /**
     * Menutup sesi seminar proposal dan mengirimkan hasil ke mahasiswa (khusus Ketua Penguji).
     * POST /dosen/sempro/penjadwalan/{id}/nilai/tutup
     */
    public function close(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $userId = (string) (Auth::user()['id'] ?? '');
        $scoresInput = is_array($_POST['scores'] ?? null) ? $_POST['scores'] : [];
        $revisionsInput = is_array($_POST['revision'] ?? null) ? $_POST['revision'] : [];
        $redirectTo = BASE_URL . '/dosen/sempro/penjadwalan/' . rawurlencode($id) . '/nilai';

        try {
            $this->model->closeSession($id, $this->dosenId, $userId, $scoresInput, $revisionsInput);
            Auth::flash('success', 'Sesi Seminar Proposal berhasil ditutup. Hasil penilaian telah dikirimkan kepada mahasiswa.');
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
            error_log('PenilaianSempro::close error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menutup sesi penilaian. Silakan coba kembali.');
            Auth::flash('old_scores', json_encode($scoresInput));
            Auth::flash('old_revisions', json_encode($revisionsInput));
        }

        header('Location: ' . $redirectTo);
        exit;
    }

    /**
     * Streams or downloads the generated Berita Acara Proposal Skripsi (Form F3) PDF from a closed Sempro grading session.
     *
     * Technical Sketch:
     * - Route: `GET /dosen/sempro/penjadwalan/{id}/nilai/berita-acara/{taId}` (`?download=1` for attachment, default inline).
     * - Access Control: Requires authenticated `dosen` session and verifies panel/advisor relation via
     *   `BeritaAcaraSemproModel::canDosenAccessBeritaAcara($taId, $this->dosenId, $id)`.
     * - Data & Output: Loads closed Sempro session data for `($taId, $id)` and streams PDF via `BeritaAcaraSemproPdfGenerator::streamPdf()`.
     *
     * @param string $id Sempro `jadwal.id` UUID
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

        $baModel = new BeritaAcaraSemproModel();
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
        BeritaAcaraSemproPdfGenerator::streamPdf($baData, $forceDownload);
    }
}
