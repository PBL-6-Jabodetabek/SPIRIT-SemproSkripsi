<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../core/SkPdfGenerator.php';
require_once __DIR__ . '/../../core/BeritaAcaraSkripsiPdfGenerator.php';
require_once __DIR__ . '/../../core/XlsxExporter.php';
require_once __DIR__ . '/../../models/AdminHasilPenilaianSkripsi.php';
require_once __DIR__ . '/../../models/SuratKeputusanModel.php';
require_once __DIR__ . '/../../models/BeritaAcaraSkripsiModel.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class HasilPenilaianSkripsi
{
    private AdminHasilPenilaianSkripsi $model;
    private Loader $load;
    private string $baseRoute = '/admin/skripsi/hasil';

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
        $this->model = new AdminHasilPenilaianSkripsi();
        $this->load = new Loader();
    }

    public function index(): void
    {
        $filters = [
            'q'      => trim((string) ($_GET['q'] ?? '')),
            'status' => trim((string) ($_GET['status'] ?? '')),
        ];
        $items = $this->model->getList($filters);

        $this->load->view('views/admin/hasil-skripsi/index.php', [
            'title'       => 'Hasil Sidang Skripsi',
            'baseRoute'   => $this->baseRoute,
            'items'       => $items,
            'filters'     => $filters,
            'success'     => Auth::pullFlash('success'),
            'error'       => Auth::pullFlash('error'),
            'currentUser' => Auth::user(),
        ]);
    }

    /**
     * Mengekspor daftar hasil penilaian sidang skripsi ke file Excel (.xlsx) sesuai filter aktif.
     *
     * Technical Sketch:
     * - Route: `GET /admin/skripsi/hasil/export` (dispatched via `index.php` front controller).
     * - Access Control: Requires authenticated `admin` session (enforced in `__construct()`).
     * - Data & Format: Calls `AdminHasilPenilaianSkripsi::getExportRows($filters)` for `q` and `status`,
     *   maps 14 columns via `XlsxExporter::buildSemproExportRows()`, generates OOXML `.xlsx` bytes
     *   with `NIM` locked as text (`textColumns: [1]`), and streams `Rekapitulasi_Hasil_Skripsi_{Tahun Ajaran}_YYYYMMDD_HHMMSS.xlsx`.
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
            'Hasil Skripsi',
            XlsxExporter::SEMPRO_EXPORT_HEADERS,
            $rows,
            ['textColumns' => [1]]
        );

        XlsxExporter::streamDownload($xlsxBytes, XlsxExporter::buildSkripsiFilename($records));
        exit;
    }

    public function create(): void
    {
        $options = $this->model->getCreatableOptions();
        $selectedTaId = trim((string) ($_GET['tugas_akhir_id'] ?? ''));
        $detail = $selectedTaId !== '' ? $this->model->getById($selectedTaId) : null;

        $this->load->view('views/admin/hasil-skripsi/form.php', [
            'title'        => 'Tambah Hasil Sidang Skripsi',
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
            Auth::flash('success', 'Hasil sidang skripsi berhasil disimpan.');
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . rawurlencode($taId));
            exit;
        } catch (InvalidArgumentException | DomainException $e) {
            Auth::flash('error', $e->getMessage());
            header('Location: ' . BASE_URL . $this->baseRoute . '/create' . ($taId !== '' ? '?tugas_akhir_id=' . rawurlencode($taId) : ''));
            exit;
        } catch (PDOException $e) {
            error_log('Admin HasilPenilaianSkripsi::store DB error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menyimpan hasil sidang skripsi karena gangguan database.');
            header('Location: ' . BASE_URL . $this->baseRoute . '/create' . ($taId !== '' ? '?tugas_akhir_id=' . rawurlencode($taId) : ''));
            exit;
        } catch (RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
            header('Location: ' . BASE_URL . $this->baseRoute . '/create' . ($taId !== '' ? '?tugas_akhir_id=' . rawurlencode($taId) : ''));
            exit;
        } catch (Throwable $e) {
            error_log('Admin HasilPenilaianSkripsi::store error: ' . $e->getMessage());
            Auth::flash('error', 'Terjadi kesalahan sistem saat menyimpan hasil sidang skripsi.');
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

        $skModel = new SuratKeputusanModel();
        $skData = $skModel->getSkDataForTask($id);
        $baModel = new BeritaAcaraSkripsiModel();
        $hasBeritaAcara = $baModel->hasClosedBeritaAcara($id);

        $this->load->view('views/admin/hasil-skripsi/detail.php', [
            'title'          => 'Detail Hasil Sidang Skripsi',
            'baseRoute'      => $this->baseRoute,
            'detail'         => $detail,
            'hasClosedSk'    => $skData !== null,
            'hasBeritaAcara' => $hasBeritaAcara,
            'skNomor'        => $skData['nomor_surat'] ?? null,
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

        $this->load->view('views/admin/hasil-skripsi/form.php', [
            'title'        => 'Edit Hasil Sidang Skripsi',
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
            Auth::flash('success', 'Hasil sidang skripsi berhasil diperbarui.');
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . rawurlencode($id));
            exit;
        } catch (InvalidArgumentException | DomainException $e) {
            Auth::flash('error', $e->getMessage());
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . rawurlencode($id) . '/edit');
            exit;
        } catch (PDOException $e) {
            error_log('Admin HasilPenilaianSkripsi::update DB error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal memperbarui hasil sidang skripsi karena gangguan database.');
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . rawurlencode($id) . '/edit');
            exit;
        } catch (RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . rawurlencode($id) . '/edit');
            exit;
        } catch (Throwable $e) {
            error_log('Admin HasilPenilaianSkripsi::update error: ' . $e->getMessage());
            Auth::flash('error', 'Terjadi kesalahan sistem saat memperbarui hasil sidang skripsi.');
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . rawurlencode($id) . '/edit');
            exit;
        }
    }

    public function delete(string $id): void
    {
        $actorId = (string) (Auth::user()['id'] ?? '');
        $ok = $this->model->delete($id, $actorId !== '' ? $actorId : null);
        Auth::flash($ok ? 'success' : 'error', $ok ? 'Nilai hasil sidang skripsi berhasil dihapus.' : 'Tidak ada nilai hasil sidang skripsi yang dihapus.');
        header('Location: ' . BASE_URL . $this->baseRoute);
        exit;
    }

    /**
     * Mengunduh / menampilkan PDF Surat Keputusan (SK) Sidang Skripsi oleh Admin.
     * GET /admin/skripsi/hasil/{id}/sk
     */
    public function downloadSk(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $jadwalId = trim((string) ($_GET['jadwal_id'] ?? ''));
        $skModel = new SuratKeputusanModel();
        $skData = $skModel->getSkDataForTask($id, $jadwalId !== '' ? $jadwalId : null);
        if ($skData === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $forceDownload = !empty($_GET['download']) && (string) $_GET['download'] !== '0';
        SkPdfGenerator::streamSkPdf($skData, $forceDownload);
    }

    /**
     * Streams or downloads the generated Berita Acara Sidang Skripsi PDF for Admin.
     *
     * Technical Sketch:
     * - Route: `GET /admin/skripsi/hasil/{id}/berita-acara` (`?download=1` for attachment, default inline preview).
     * - Access Control: Requires authenticated `admin` session (enforced in `__construct()`).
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
        $baModel = new BeritaAcaraSkripsiModel();
        $baData = $baModel->getBeritaAcaraDataForTask($id, $jadwalId !== '' ? $jadwalId : null);
        if ($baData === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $forceDownload = !empty($_GET['download']) && (string) $_GET['download'] !== '0';
        BeritaAcaraSkripsiPdfGenerator::streamPdf($baData, $forceDownload);
    }
}
