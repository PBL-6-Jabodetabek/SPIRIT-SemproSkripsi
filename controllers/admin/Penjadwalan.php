<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';

class Penjadwalan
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

    /** Menampilkan form mockup pengaturan jadwal, tanpa menyimpan data. */
    public function index(): void
    {
        $this->load->view('views/admin/penjadwalan/index.php', [
            'currentUser' => Auth::user(),
        ]);
    }

    public function create(): void
    {
        $this->load->view('views/admin/penjadwalan/form.php', [
            'currentUser' => Auth::user(),
        ]);
    }
}
