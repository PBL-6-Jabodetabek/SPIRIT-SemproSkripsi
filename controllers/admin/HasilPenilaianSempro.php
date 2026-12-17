<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../core/XlsxExporter.php';
require_once __DIR__ . '/../../core/BeritaAcaraSemproPdfGenerator.php';
require_once __DIR__ . '/../../models/AdminHasilPenilaianSempro.php';
require_once __DIR__ . '/../../models/BeritaAcaraSemproModel.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class HasilPenilaianSempro
{
    private AdminHasilPenilaianSempro $model;
    private Loader $load;
    private string $baseRoute = '/admin/sempro/hasil';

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
        $this->model = new AdminHasilPenilaianSempro();
        $this->load = new Loader();
    }

    public function index(): void
    {
        $filters = [
            'q'      => trim((string) ($_GET['q'] ?? '')),
            'status' => trim((string) ($_GET['status'] ?? '')),
        ];
        $items = $this->model->getList($filters);

        $this->load->view('views/admin/hasil-sempro/index.php', [
            'title'       => 'Hasil Seminar Proposal',
            'baseRoute'   => $this->baseRoute,
            'items'       => $items,
            'filters'     => $filters,
            'success'     => Auth::pullFlash('success'),
            'error'       => Auth::pullFlash('error'),
            'currentUser' => Auth::user(),
        ]);
    }

    /**
     * Mengekspor daftar hasil penilaian seminar proposal ke file Excel (.xlsx) sesuai filter aktif.
     *
     * Technical Sketch:
     * - Route: `GET /admin/sempro/hasil/export` (dispatched via `index.php` front controller).
     * - Access Control: Requires authenticated `admin` session (enforced in `__construct()`).
     * - Data & Format: Calls `AdminHasilPenilaianSempro::getExportRows($filters)` for `q` and `status`,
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
            'Hasil Sempro',
            XlsxExporter::SEMPRO_EXPORT_HEADERS,
            $rows,
            ['textColumns' => [1]]
        );

        XlsxExporter::streamDownload($xlsxBytes, XlsxExporter::buildSemproFilename($records));
        exit;
    }

    public function create(): void
    {
        $options = $this->model->getCreatableOptions();
        $selectedTaId = trim((string) ($_GET['tugas_akhir_id'] ?? ''));
        $detail = $selectedTaId !== '' ? $this->model->getById($selectedTaId) : null;

        $this->load->view('views/admin/hasil-sempro/form.php', [
            'title'        => 'Tambah Hasil Seminar Proposal',
            'baseRoute'    => $this->baseRoute,
            'isEdit'       => false,
            'options'      => $options,
            'selectedTaId' => $selectedTaId,
            'detail'       => $detail,
            'error'        => Auth::pullFlash('error'),
            'currentUser'  => Auth::user(),
        ]);
    }

    public function store(): void
    {
        $taId = trim((string) ($_POST['tugas_akhir_id'] ?? ''));
        $scores = is_array($_POST['scores'] ?? null) ? $_POST['scores'] : [];
        $notes = is_array($_POST['notes'] ?? null) ? $_POST['notes'] : [];
        $keputusan = trim((string) ($_POST['keputusan'] ?? ''));
        $actorId = (string) (Auth::user()['id'] ?? '');

        try {
            $this->model->save($taId, $scores, $notes, $keputusan, $actorId !== '' ? $actorId : null);
            Auth::flash('success', 'Hasil seminar proposal berhasil disimpan.');
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . rawurlencode($taId));
            exit;
        } catch (InvalidArgumentException | DomainException $e) {
            Auth::flash('error', $e->getMessage());
            header('Location: ' . BASE_URL . $this->baseRoute . '/create' . ($taId !== '' ? '?tugas_akhir_id=' . rawurlencode($taId) : ''));
            exit;
        } catch (PDOException $e) {
            error_log('Admin HasilPenilaianSempro::store DB error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menyimpan hasil seminar proposal karena gangguan database.');
            header('Location: ' . BASE_URL . $this->baseRoute . '/create' . ($taId !== '' ? '?tugas_akhir_id=' . rawurlencode($taId) : ''));
            exit;
        } catch (RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
            header('Location: ' . BASE_URL . $this->baseRoute . '/create' . ($taId !== '' ? '?tugas_akhir_id=' . rawurlencode($taId) : ''));
            exit;
        } catch (Throwable $e) {
            error_log('Admin HasilPenilaianSempro::store error: ' . $e->getMessage());
            Auth::flash('error', 'Terjadi kesalahan sistem saat menyimpan hasil seminar proposal.');
            header('Location: ' . BASE_URL . $this->baseRoute . '/create' . ($taId !== '' ? '?tugas_akhir_id=' . rawurlencode($taId) : ''));
            exit;
        }
    }

    public function detail(string $id): void
    {
        $detail = $this->model->getById($id);
        if (!$detail) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $baModel = new BeritaAcaraSemproModel();
        $hasBeritaAcara = $baModel->hasClosedBeritaAcara($id);

        $this->load->view('views/admin/hasil-sempro/detail.php', [
            'title'          => 'Detail Hasil Seminar Proposal',
            'baseRoute'      => $this->baseRoute,
            'detail'         => $detail,
            'hasBeritaAcara' => $hasBeritaAcara,
            'success'        => Auth::pullFlash('success'),
            'error'          => Auth::pullFlash('error'),
            'currentUser'    => Auth::user(),
        ]);
    }

    public function edit(string $id): void
    {
        $detail = $this->model->getById($id);
        if (!$detail) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $this->load->view('views/admin/hasil-sempro/form.php', [
            'title'        => 'Edit Hasil Seminar Proposal',
            'baseRoute'    => $this->baseRoute,
            'isEdit'       => true,
            'options'      => [],
            'selectedTaId' => $id,
            'detail'       => $detail,
            'error'        => Auth::pullFlash('error'),
            'currentUser'  => Auth::user(),
        ]);
    }

    public function update(string $id): void
    {
        $scores = is_array($_POST['scores'] ?? null) ? $_POST['scores'] : [];
        $notes = is_array($_POST['notes'] ?? null) ? $_POST['notes'] : [];
        $keputusan = trim((string) ($_POST['keputusan'] ?? ''));
        $actorId = (string) (Auth::user()['id'] ?? '');

        try {
            $this->model->save($id, $scores, $notes, $keputusan, $actorId !== '' ? $actorId : null);
            Auth::flash('success', 'Hasil seminar proposal berhasil diperbarui.');
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . rawurlencode($id));
            exit;
        } catch (InvalidArgumentException | DomainException $e) {
            Auth::flash('error', $e->getMessage());
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . rawurlencode($id) . '/edit');
            exit;
        } catch (PDOException $e) {
            error_log('Admin HasilPenilaianSempro::update DB error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal memperbarui hasil seminar proposal karena gangguan database.');
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . rawurlencode($id) . '/edit');
            exit;
        } catch (RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . rawurlencode($id) . '/edit');
            exit;
        } catch (Throwable $e) {
            error_log('Admin HasilPenilaianSempro::update error: ' . $e->getMessage());
            Auth::flash('error', 'Terjadi kesalahan sistem saat memperbarui hasil seminar proposal.');
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . rawurlencode($id) . '/edit');
            exit;
        }
    }

    public function delete(string $id): void
    {
        $actorId = (string) (Auth::user()['id'] ?? '');
        $ok = $this->model->delete($id, $actorId !== '' ? $actorId : null);
        Auth::flash($ok ? 'success' : 'error', $ok ? 'Nilai hasil seminar proposal berhasil dihapus.' : 'Tidak ada nilai hasil seminar proposal yang dihapus.');
        header('Location: ' . BASE_URL . $this->baseRoute);
        exit;
    }

    /**
     * Streams or downloads the generated Berita Acara Proposal Skripsi (Form F3) PDF for Admin.
     *
     * Technical Sketch:
     * - Route: `GET /admin/sempro/hasil/{id}/berita-acara` (`?download=1` for attachment, default inline preview).
     * - Access Control: Requires authenticated `admin` session (enforced in `__construct()`).
     * - Data & Output: Loads closed Sempro session data via `BeritaAcaraSemproModel::getBeritaAcaraDataForTask()` and
     *   streams binary PDF via `BeritaAcaraSemproPdfGenerator::streamPdf()`.
     *
     * @param string $id Tugas Akhir UUID
     * @return void Streams PDF bytes or renders HTTP 404 error page
     */
    public function downloadBeritaAcara(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $jadwalId = trim((string) ($_GET['jadwal_id'] ?? ''));
        $baModel = new BeritaAcaraSemproModel();
        $baData = $baModel->getBeritaAcaraDataForTask($id, $jadwalId !== '' ? $jadwalId : null);
        if ($baData === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $forceDownload = !empty($_GET['download']) && (string) $_GET['download'] !== '0';
        BeritaAcaraSemproPdfGenerator::streamPdf($baData, $forceDownload);
    }
}
