<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';

class HasilSeminar
{
    private Loader $load;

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
    }

    /** Menampilkan mockup rekap hasil seminar lintas tahun akademik untuk pratinjau admin. */
    public function index(): void
    {
        $this->load->view('views/admin/hasil-seminar/index.php', [
            'currentUser' => Auth::user(),
        ]);
    }
}
