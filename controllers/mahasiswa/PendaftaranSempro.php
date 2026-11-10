<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';

class PendaftaranSempro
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

        if (!Auth::hasRole('mahasiswa')) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }

        $this->load = new Loader();
    }

    /** Menampilkan mockup halaman alur pendaftaran seminar proposal. */
    public function index(): void
    {
        $this->load->view('views/mahasiswa/sempro/pendaftaran.php', [
            'currentUser' => Auth::user(),
        ]);
    }
}
