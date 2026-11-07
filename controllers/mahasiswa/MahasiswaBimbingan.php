<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';

class MahasiswaBimbingan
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
        $type = strtolower(trim((string) ($_GET['tipe'] ?? 'sempro')));
        $this->render(in_array($type, ['sempro', 'skripsi'], true) ? $type : 'sempro');
    }

    public function sempro(): void
    {
        $this->render('sempro');
    }

    public function skripsi(): void
    {
        $this->render('skripsi');
    }

    private function render(string $type): void
    {
        $this->load->view('views/mahasiswa/bimbingan/index.php', [
            'tipeBimbingan' => $type,
            'logs' => [],
            'minimalBimbingan' => 0,
            'tambahanPenolakan' => 0,
            'tahapan' => 1,
            'tahunAkademikId' => '',
            'success' => Auth::pullFlash('success'),
            'error' => Auth::pullFlash('error'),
            'currentUser' => Auth::user(),
        ]);
    }
}
