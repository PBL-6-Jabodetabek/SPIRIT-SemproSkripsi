<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/DosenPenilaianSkripsiModel.php';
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
            'loggedInDosenId'       => $gradingData['loggedInDosenId'],
            'activeAssessorDosenId' => $gradingData['activeAssessorDosenId'],
            'activeAssessor'        => $gradingData['activeAssessor'],
            'isViewingOwn'          => $gradingData['isViewingOwn'],
            'isStarted'             => $gradingData['isStarted'],
            'isClosed'              => $gradingData['isClosed'],
            'canStart'              => $gradingData['canStart'],
            'timeReached'           => $gradingData['timeReached'],
            'viewDelaySeconds'      => $gradingData['viewDelaySeconds'],
            'delayPending'          => $gradingData['delayPending'],
            'delayRemainingSeconds' => $gradingData['delayRemainingSeconds'],
            'baseActionUrl'         => BASE_URL . '/dosen/skripsi/penjadwalan/' . rawurlencode($id) . '/nilai',
            'success'               => Auth::pullFlash('success'),
            'error'                 => Auth::pullFlash('error'),
            'currentUser'           => Auth::user(),
        ]);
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
        $redirectTo = BASE_URL . '/dosen/skripsi/penjadwalan/' . rawurlencode($id) . '/nilai';

        $scoresInput = is_array($_POST['scores'] ?? null) ? $_POST['scores'] : [];
        $revisionsInput = is_array($_POST['revision'] ?? null) ? $_POST['revision'] : [];
        $decisionsInput = is_array($_POST['keputusan_final'] ?? null) ? $_POST['keputusan_final'] : [];

        try {
            $result = $this->model->closeSession($id, $this->dosenId, $userId, $scoresInput, $revisionsInput, $decisionsInput);
            $msg = 'Sesi sidang skripsi berhasil ditutup. Nilai akhir telah difinalisasi dan dikirimkan ke mahasiswa.';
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
            Auth::flash('old_scores', json_encode($scoresInput));
            Auth::flash('old_revisions', json_encode($revisionsInput));
            Auth::flash('old_decisions', json_encode($decisionsInput));
        } catch (Throwable $e) {
            error_log('PenilaianSkripsi::close error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menutup sesi sidang skripsi. Pastikan seluruh nilai terisi dengan benar.');
            Auth::flash('old_scores', json_encode($scoresInput));
            Auth::flash('old_revisions', json_encode($revisionsInput));
            Auth::flash('old_decisions', json_encode($decisionsInput));
        }

        header('Location: ' . $redirectTo);
        exit;
    }
}
