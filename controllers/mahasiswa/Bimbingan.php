<?php
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';

/**
 * Controller ringan untuk halaman mockup log bimbingan mahasiswa.
 * Hanya menangani autentikasi/role dan merender view, tanpa query database.
 */
class Bimbingan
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

    public function index(): void
    {
        $tipe = strtolower(trim((string) ($_GET['tipe'] ?? 'sempro')));
        $tipe = in_array($tipe, ['sempro', 'skripsi'], true) ? $tipe : 'sempro';

        $this->load->view('views/mahasiswa/bimbingan/index.php', [
            'tipe' => $tipe,
            'tipeBimbingan' => $tipe,
            'currentUser' => Auth::user(),
        ]);
    }
}
