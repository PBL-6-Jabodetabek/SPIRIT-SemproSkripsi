<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../core/XlsxExporter.php';
require_once __DIR__ . '/../../models/AdminPenilaianSemproModel.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class PenilaianSempro
{
    private AdminPenilaianSemproModel $model;
    private Loader $load;
    private string $baseRoute = '/admin/sempro/penilaian';

    public function __construct()
    {
        Auth::startSession();

        if (!Auth::check()) {
            Auth::flash('login_error', 'Silakan login terlebih dahulu.');
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        if (!Auth::hasRole('admin')) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }

        $this->model = new AdminPenilaianSemproModel();
        $this->load = new Loader();
    }

    /**
     * Daftar jadwal/sesi penilaian Seminar Proposal.
     * Hasil nilai & kelulusan mahasiswa hanya ditampilkan ketika admin membuka halaman Detail.
     */
    public function index(): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $selectedStatus = trim((string) ($_GET['status'] ?? ''));

        $data = $this->model->getSummaryAndList([
            'q'      => $search,
            'status' => $selectedStatus,
        ]);

        $this->load->view('views/admin/penilaian-sempro/index.php', [
            'items'          => $data['items'],
            'summary'        => $data['summary'],
            'search'         => $search,
            'selectedStatus' => $selectedStatus,
            'baseRoute'      => $this->baseRoute,
            'success'        => Auth::pullFlash('success'),
            'error'          => Auth::pullFlash('error'),
            'currentUser'    => Auth::user(),
        ]);
    }

    /**
     * Mengekspor daftar penilaian seminar proposal ke file Excel (.xlsx) sesuai filter aktif.
     *
     * Technical Sketch:
     * - Route: `GET /admin/sempro/penilaian/export` (dispatched via `index.php` front controller).
     * - Access Control: Requires authenticated `admin` session (enforced in `__construct()`).
     * - Data & Format: Calls `AdminPenilaianSemproModel::getExportRows($filters)` for `q` and `status`,
     *   maps 12 columns via `XlsxExporter::buildSemproExportRows()`, generates OOXML `.xlsx` bytes
     *   with `NIM` locked as text (`textColumns: [0]`), and streams attachment download.
     *
     * @return void Outputs binary `.xlsx` response headers/body and exits
     */
    public function export(): void
    {
        $filters = [
            'q'      => trim((string) ($_GET['q'] ?? '')),
            'status' => trim((string) ($_GET['status'] ?? '')),
        ];

        $records = $this->model->getExportRows($filters);
        $rows = XlsxExporter::buildSemproExportRows($records);
        $xlsxBytes = XlsxExporter::buildXlsxBytes(
            'Penilaian Sempro',
            XlsxExporter::SEMPRO_EXPORT_HEADERS,
            $rows,
            ['textColumns' => [1]]
        );

        XlsxExporter::streamDownload($xlsxBytes, XlsxExporter::buildSemproFilename($records));
        exit;
    }

    /**
     * Form tambah penilaian Seminar Proposal (memilih jadwal lalu mengisi nilai tiap mahasiswa).
     */
    public function create(): void
    {
        $scheduleOptions = $this->model->getCreatableScheduleOptions();
        $selectedJadwalId = trim((string) ($_GET['jadwal_id'] ?? ''));

        $assessment = null;
        if ($selectedJadwalId !== '' && Uuid::isValid($selectedJadwalId)) {
            $assessment = $this->model->getDetailByJadwalId($selectedJadwalId);
            if ($assessment !== null && !empty($assessment['is_closed'])) {
                Auth::flash('error', 'Jadwal tersebut sudah memiliki penilaian final. Silakan gunakan menu Edit Penilaian.');
                header('Location: ' . BASE_URL . $this->baseRoute . '/' . rawurlencode($selectedJadwalId) . '/edit');
                exit;
            }
        }

        $this->applyOldInput($assessment);

        $this->load->view('views/admin/penilaian-sempro/form.php', [
            'isEdit'           => false,
            'scheduleOptions'  => $scheduleOptions,
            'selectedJadwalId' => $selectedJadwalId,
            'assessment'       => $assessment,
            'baseRoute'        => $this->baseRoute,
            'success'          => Auth::pullFlash('success'),
            'error'            => Auth::pullFlash('error'),
            'currentUser'      => Auth::user(),
        ]);
    }

    /**
     * Proses simpan penilaian Seminar Proposal baru oleh Admin.
     */
    public function store(): void
    {
        $jadwalId = trim((string) ($_POST['jadwal_id'] ?? ''));
        $explicitMode = strtolower(trim((string) ($_POST['mode'] ?? '')));
        $statusPenilaian = strtolower(trim((string) ($_POST['status_penilaian'] ?? 'final')));
        $mode = in_array($explicitMode, ['draft', 'final'], true)
            ? $explicitMode
            : (in_array($statusPenilaian, ['draft', 'final'], true) ? $statusPenilaian : 'final');
        $scoresInput = is_array($_POST['scores'] ?? null) ? $_POST['scores'] : [];
        $revisionsInput = is_array($_POST['revision'] ?? null) ? $_POST['revision'] : [];
        $decisionsInput = is_array($_POST['keputusan_final'] ?? null) ? $_POST['keputusan_final'] : [];

        if ($jadwalId === '' || !Uuid::isValid($jadwalId)) {
            Auth::flash('error', 'Jadwal seminar proposal wajib dipilih.');
            header('Location: ' . BASE_URL . $this->baseRoute . '/create');
            exit;
        }

        $adminUserId = (string) (Auth::user()['id'] ?? '');

        try {
            $this->model->saveAssessment($jadwalId, $adminUserId, $scoresInput, $revisionsInput, $mode, true, $decisionsInput);
            Auth::flash(
                'success',
                $mode === 'draft'
                    ? 'Draft penilaian seminar proposal berhasil ditambahkan.'
                    : 'Penilaian seminar proposal berhasil disimpan dan hasil telah dikirimkan ke mahasiswa.'
            );
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . rawurlencode($jadwalId));
            exit;
        } catch (RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
            Auth::flash('old_scores', json_encode($scoresInput));
            Auth::flash('old_revisions', json_encode($revisionsInput));
            Auth::flash('old_decisions', json_encode($decisionsInput));
            Auth::flash('old_status_penilaian', $mode);
            header('Location: ' . BASE_URL . $this->baseRoute . '/create?jadwal_id=' . rawurlencode($jadwalId));
            exit;
        } catch (Throwable $e) {
            error_log('Admin PenilaianSempro::store error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menyimpan penilaian seminar proposal. Silakan coba kembali.');
            Auth::flash('old_scores', json_encode($scoresInput));
            Auth::flash('old_revisions', json_encode($revisionsInput));
            Auth::flash('old_decisions', json_encode($decisionsInput));
            Auth::flash('old_status_penilaian', $mode);
            header('Location: ' . BASE_URL . $this->baseRoute . '/create?jadwal_id=' . rawurlencode($jadwalId));
            exit;
        }
    }

    /**
     * Detail hasil penilaian Seminar Proposal (nilai per komponen, total, status kelulusan, catatan revisi).
     */
    public function detail(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $assessment = $this->model->getDetailByJadwalId($id);
        if ($assessment === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $this->load->view('views/admin/penilaian-sempro/detail.php', [
            'assessment'  => $assessment,
            'baseRoute'   => $this->baseRoute,
            'success'     => Auth::pullFlash('success'),
            'error'       => Auth::pullFlash('error'),
            'currentUser' => Auth::user(),
        ]);
    }

    /**
     * Form edit penilaian Seminar Proposal oleh Admin.
     */
    public function edit(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $assessment = $this->model->getDetailByJadwalId($id);
        if ($assessment === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $this->applyOldInput($assessment);

        $this->load->view('views/admin/penilaian-sempro/form.php', [
            'isEdit'           => true,
            'scheduleOptions'  => [],
            'selectedJadwalId' => $id,
            'assessment'       => $assessment,
            'baseRoute'        => $this->baseRoute,
            'success'          => Auth::pullFlash('success'),
            'error'            => Auth::pullFlash('error'),
            'currentUser'      => Auth::user(),
        ]);
    }

    /**
     * Proses perbarui penilaian Seminar Proposal oleh Admin.
     */
    public function update(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $explicitMode = strtolower(trim((string) ($_POST['mode'] ?? '')));
        $statusPenilaian = strtolower(trim((string) ($_POST['status_penilaian'] ?? 'final')));
        $mode = in_array($explicitMode, ['draft', 'final'], true)
            ? $explicitMode
            : (in_array($statusPenilaian, ['draft', 'final'], true) ? $statusPenilaian : 'final');
        $scoresInput = is_array($_POST['scores'] ?? null) ? $_POST['scores'] : [];
        $revisionsInput = is_array($_POST['revision'] ?? null) ? $_POST['revision'] : [];
        $decisionsInput = is_array($_POST['keputusan_final'] ?? null) ? $_POST['keputusan_final'] : [];
        $adminUserId = (string) (Auth::user()['id'] ?? '');

        try {
            $this->model->saveAssessment($id, $adminUserId, $scoresInput, $revisionsInput, $mode, false, $decisionsInput);
            Auth::flash(
                'success',
                $mode === 'draft'
                    ? 'Draft penilaian seminar proposal berhasil diperbarui.'
                    : 'Penilaian seminar proposal berhasil diperbarui.'
            );
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . rawurlencode($id));
            exit;
        } catch (RuntimeException $e) {
            if ($e->getCode() === 404) {
                http_response_code(404);
                require __DIR__ . '/../../views/errors/404.php';
                return;
            }
            Auth::flash('error', $e->getMessage());
            Auth::flash('old_scores', json_encode($scoresInput));
            Auth::flash('old_revisions', json_encode($revisionsInput));
            Auth::flash('old_decisions', json_encode($decisionsInput));
            Auth::flash('old_status_penilaian', $mode);
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . rawurlencode($id) . '/edit');
            exit;
        } catch (Throwable $e) {
            error_log('Admin PenilaianSempro::update error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal memperbarui penilaian seminar proposal. Silakan coba kembali.');
            Auth::flash('old_scores', json_encode($scoresInput));
            Auth::flash('old_revisions', json_encode($revisionsInput));
            Auth::flash('old_decisions', json_encode($decisionsInput));
            Auth::flash('old_status_penilaian', $mode);
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . rawurlencode($id) . '/edit');
            exit;
        }
    }

    /**
     * Hapus data penilaian Seminar Proposal oleh Admin (reset penilaian pada jadwal terkait).
     */
    public function delete(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $adminUserId = (string) (Auth::user()['id'] ?? '');

        try {
            $deleted = $this->model->deleteAssessment($id, $adminUserId);
            if (!$deleted) {
                http_response_code(404);
                require __DIR__ . '/../../views/errors/404.php';
                return;
            }
            Auth::flash('success', 'Data penilaian seminar proposal berhasil dihapus dan jadwal dibuka kembali.');
        } catch (RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
        } catch (Throwable $e) {
            error_log('Admin PenilaianSempro::delete error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menghapus penilaian seminar proposal. Silakan coba kembali.');
        }

        header('Location: ' . BASE_URL . $this->baseRoute);
        exit;
    }

    private function applyOldInput(?array &$assessment): void
    {
        if ($assessment === null) {
            return;
        }

        $oldScoresRaw = Auth::pullFlash('old_scores');
        $oldRevisionsRaw = Auth::pullFlash('old_revisions');
        $oldDecisionsRaw = Auth::pullFlash('old_decisions');
        $oldStatusPenilaian = Auth::pullFlash('old_status_penilaian');

        if (is_string($oldStatusPenilaian) && in_array($oldStatusPenilaian, ['draft', 'final'], true)) {
            $assessment['status_penilaian'] = $oldStatusPenilaian;
        }

        if (!$oldScoresRaw && !$oldRevisionsRaw && !$oldDecisionsRaw) {
            return;
        }

        $oldScores = $oldScoresRaw ? (json_decode($oldScoresRaw, true) ?: []) : [];
        $oldRevisions = $oldRevisionsRaw ? (json_decode($oldRevisionsRaw, true) ?: []) : [];
        $oldDecisions = $oldDecisionsRaw ? (json_decode($oldDecisionsRaw, true) ?: []) : [];

        foreach ($assessment['members'] as &$member) {
            $taId = (string) $member['tugas_akhir_id'];
            if (isset($oldScores[$taId]) && is_array($oldScores[$taId])) {
                foreach ($oldScores[$taId] as $compId => $val) {
                    $member['scores'][(string) $compId] = (string) $val;
                }
            }
            if (isset($oldRevisions[$taId])) {
                $member['revision'] = (string) $oldRevisions[$taId];
            }
            if (isset($oldDecisions[$taId])) {
                $member['keputusan_final'] = (string) $oldDecisions[$taId];
            }
        }
        unset($member);
    }
}
