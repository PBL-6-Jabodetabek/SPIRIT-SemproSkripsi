<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/DosenPenilaianSkripsiModel.php';

class HasilSkripsi
{
    private Loader $load;
    private DosenPenilaianSkripsiModel $model;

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

        $this->load = new Loader();
        $this->model = new DosenPenilaianSkripsiModel();
    }

    /** Menampilkan rekap hasil sidang skripsi lintas tahun akademik untuk admin. */
    public function index(): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $tahun = trim((string) ($_GET['tahun'] ?? ''));

        $results = $this->model->getAllResultsList([
            'q'     => $search,
            'tahun' => $tahun,
        ]);

        $academicYears = array_values(array_unique(array_filter(array_column($results, 'tahun'), static fn ($y) => $y !== '-')));

        $this->load->view('views/admin/hasil-skripsi/index.php', [
            'results'       => $results,
            'search'        => $search,
            'selectedTahun' => $tahun,
            'academicYears' => $academicYears,
            'currentUser'   => Auth::user(),
        ]);
    }
}
