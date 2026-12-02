<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/DosenHasilPenilaianSkripsi.php';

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

        $this->load->view('views/dosen/hasil-skripsi/detail.php', [
            'title'       => 'Preview Hasil Sidang Skripsi',
            'baseRoute'   => $this->baseRoute,
            'detail'      => $detail,
            'currentUser' => Auth::user(),
        ]);
    }
}
