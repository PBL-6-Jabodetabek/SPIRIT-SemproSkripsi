<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/DosenPenilaianSemproModel.php';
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
}
