<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/DosenPengajuanJudulModel.php';

class PengajuanJudul
{
    private DosenPengajuanJudulModel $model;
    private Loader $load;
    private string $dosenId;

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

        $this->model = new DosenPengajuanJudulModel();
        $this->load = new Loader();
        $user = Auth::user();
        $this->dosenId = $this->model->dosenIdForUser((string) ($user['id'] ?? '')) ?? '';
        if ($this->dosenId === '') {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }
    }

    public function index(): void
    {
        $this->load->view('views/dosen/pengajuan-judul/index.php', [
            'requests' => $this->model->getAvailableForDosen($this->dosenId),
            'success' => Auth::pullFlash('success'),
            'error' => Auth::pullFlash('error'),
            'currentUser' => Auth::user(),
        ]);
    }

    public function detail(string $id): void
    {
        $request = $this->model->getDetailForDosen($id, $this->dosenId, false);
        if ($request === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }
        $this->load->view('views/dosen/pengajuan-judul/detail.php', [
            'request' => $request,
            'success' => Auth::pullFlash('success'),
            'error' => Auth::pullFlash('error'),
            'currentUser' => Auth::user(),
        ]);
    }

    public function accept(string $id): void
    {
        $this->decide($id, true);
    }

    public function reject(string $id): void
    {
        $this->decide($id, false);
    }

    private function decide(string $id, bool $accept): void
    {
        $user = Auth::user();
        try {
            $ok = $accept
                ? $this->model->accept($id, $this->dosenId, (string) ($user['id'] ?? ''))
                : $this->model->reject($id, $this->dosenId, (string) ($user['id'] ?? ''));
            Auth::flash($ok ? 'success' : 'error', $ok
                ? ($accept ? 'Pengajuan berhasil diterima sebagai dosen pembimbing.' : 'Pengajuan ditolak dan diteruskan ke dosen prioritas berikutnya.')
                : 'Pengajuan sudah tidak tersedia untuk diproses.');
        } catch (Throwable $e) {
            error_log('PengajuanJudul::decide gagal: ' . $e->getMessage());
            Auth::flash('error', 'Pengajuan gagal diproses. Silakan coba kembali.');
        }
        header('Location: ' . BASE_URL . '/dosen/pengajuan-judul');
        exit;
    }
}

