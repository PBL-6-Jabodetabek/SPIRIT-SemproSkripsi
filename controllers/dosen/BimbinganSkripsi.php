<?php
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/DosenBimbinganSkripsiModel.php';

class BimbinganSkripsi
{
    private DosenBimbinganSkripsiModel $model;
    private Loader $load;
    private string $dosenId;
    private string $basePath = '/dosen/skripsi/bimbingan';

    public function __construct()
    {
        Auth::startSession();
        if (!Auth::check()) { header('Location: ' . BASE_URL . '/login'); exit; }
        if (!Auth::hasRole('dosen')) { http_response_code(403); require __DIR__ . '/../../views/errors/403.php'; exit; }
        $this->model = new DosenBimbinganSkripsiModel();
        $this->load = new Loader();
        $this->dosenId = $this->model->dosenIdForUser((string) (Auth::user()['id'] ?? '')) ?? '';
    }

    public function index(): void
    {
        $filters = ['nama' => trim((string) ($_GET['nama'] ?? '')), 'tanggal' => trim((string) ($_GET['tanggal'] ?? '')), 'tahapan' => trim((string) ($_GET['tahapan'] ?? ''))];
        $this->load->view('views/dosen/bimbingan-skripsi/index.php', ['tipe' => 'skripsi', 'title' => 'Bimbingan Skripsi', 'basePath' => $this->basePath, 'filters' => $filters, 'requests' => $this->model->getList($this->dosenId, $filters), 'success' => Auth::pullFlash('success'), 'error' => Auth::pullFlash('error'), 'currentUser' => Auth::user()]);
    }

    public function detail(string $id): void
    {
        $request = $this->model->getDetail($id, $this->dosenId);
        if (!$request) { http_response_code(404); require __DIR__ . '/../../views/errors/404.php'; return; }
        $this->load->view('views/dosen/bimbingan-skripsi/detail.php', ['title' => 'Detail Bimbingan Skripsi', 'basePath' => $this->basePath, 'request' => $request, 'success' => Auth::pullFlash('success'), 'error' => Auth::pullFlash('error'), 'currentUser' => Auth::user()]);
    }

    public function accept(string $id): void { $this->decide($id, 'diterima'); }
    public function reject(string $id): void
    {
        Auth::flash('error', 'Penolakan bimbingan sudah tidak tersedia.');
        header('Location: ' . BASE_URL . '/dosen/skripsi/bimbingan');
        exit;
    }

    private function decide(string $id, string $status): void
    {
        if ($status !== 'diterima') {
            Auth::flash('error', 'Status bimbingan tidak valid.');
        } else {
            try { $ok = $this->model->decide($id, $this->dosenId, $status); Auth::flash($ok ? 'success' : 'error', $ok ? 'Bimbingan berhasil diterima.' : 'Bimbingan tidak tersedia atau sudah diproses.'); }
            catch (Throwable $e) { error_log('BimbinganSkripsi::decide: ' . $e->getMessage()); Auth::flash('error', 'Bimbingan gagal diproses.'); }
        }
        header('Location: ' . BASE_URL . '/dosen/skripsi/bimbingan'); exit;
    }
}
