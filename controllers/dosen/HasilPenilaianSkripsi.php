<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../core/BeritaAcaraSkripsiPdfGenerator.php';
require_once __DIR__ . '/../../models/DosenHasilPenilaianSkripsi.php';
require_once __DIR__ . '/../../models/BeritaAcaraSkripsiModel.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class HasilPenilaianSkripsi
{
    private DosenHasilPenilaianSkripsi $model;
    private Loader $load;
    private string $dosenId;
    private string $baseRoute = '/dosen/skripsi/hasil';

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
        $this->model = new DosenHasilPenilaianSkripsi();
        $this->load = new Loader();
        $this->dosenId = $this->model->dosenIdForUser((string) (Auth::user()['id'] ?? '')) ?? '';
    }

    public function index(): void
    {
        $filters = [
            'q'        => trim((string) ($_GET['q'] ?? '')),
            'status'   => trim((string) ($_GET['status'] ?? '')),
            'kategori' => trim((string) ($_GET['kategori'] ?? '')),
        ];
        $items = $this->model->getList($this->dosenId, $filters);

        $this->load->view('views/dosen/hasil-skripsi/index.php', [
            'title'       => 'Hasil Sidang Skripsi',
            'baseRoute'   => $this->baseRoute,
            'items'       => $items,
            'filters'     => $filters,
            'currentUser' => Auth::user(),
        ]);
    }

    public function detail(string $id): void
    {
        $detail = $this->model->getDetail($id, $this->dosenId);
        if (!$detail) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $baModel = new BeritaAcaraSkripsiModel();
        $hasBeritaAcara = $baModel->hasClosedBeritaAcara($id);

        $this->load->view('views/dosen/hasil-skripsi/detail.php', [
            'title'          => 'Preview Hasil Sidang Skripsi',
            'baseRoute'      => $this->baseRoute,
            'detail'         => $detail,
            'hasBeritaAcara' => $hasBeritaAcara,
            'currentUser'    => Auth::user(),
        ]);
    }

    /**
     * Streams or downloads the generated Berita Acara Sidang Skripsi PDF for related lecturers (Penguji / Pembimbing).
     *
     * Technical Sketch:
     * - Route: `GET /dosen/skripsi/hasil/{id}/berita-acara` (`?download=1` for attachment, default inline preview).
     * - Access Control: Requires authenticated `dosen` session and verifies panel/advisor relation via
     *   `BeritaAcaraSkripsiModel::canDosenAccessBeritaAcara($id, $this->dosenId)`.
     *
     * @param string $id Tugas Akhir UUID
     * @return void Streams PDF bytes or renders HTTP 403/404 error page
     */
    public function downloadBeritaAcara(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $baModel = new BeritaAcaraSkripsiModel();
        if (!$baModel->canDosenAccessBeritaAcara($id, $this->dosenId)) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            return;
        }

        $jadwalId = trim((string) ($_GET['jadwal_id'] ?? ''));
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
