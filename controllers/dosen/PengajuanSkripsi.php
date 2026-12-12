<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/DosenPengajuanSkripsiModel.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class PengajuanSkripsi
{
    private DosenPengajuanSkripsiModel $model;
    private Loader $load;
    private string $dosenId;
    private string $baseRoute = '/dosen/skripsi/pengajuan';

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

        $this->model = new DosenPengajuanSkripsiModel();
        $this->load  = new Loader();

        $user = Auth::user();
        $dosenId = $this->model->dosenIdForUser((string) ($user['id'] ?? ''));
        if ($dosenId === null) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }
        $this->dosenId = $dosenId;
    }

    /**
     * Menampilkan daftar pengajuan maju sidang skripsi mahasiswa bimbingan.
     */
    public function index(): void
    {
        $filters = [
            'nama'   => trim((string) ($_GET['nama'] ?? '')),
            'status' => trim((string) ($_GET['status'] ?? '')),
        ];

        $requests = $this->model->getRequestsForDosen($this->dosenId, $filters);

        $this->load->view('views/dosen/pengajuan-skripsi/index.php', [
            'requests'    => $requests,
            'filters'     => $filters,
            'baseRoute'   => $this->baseRoute,
            'success'     => Auth::pullFlash('success'),
            'error'       => Auth::pullFlash('error'),
            'currentUser' => Auth::user(),
        ]);
    }

    /**
     * Menampilkan detail pengajuan sidang skripsi satu mahasiswa bimbingan.
     */
    public function detail(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $request = $this->model->getRequestDetail($id, $this->dosenId);
        if ($request === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $this->load->view('views/dosen/pengajuan-skripsi/detail.php', [
            'request'     => $request,
            'baseRoute'   => $this->baseRoute,
            'success'     => Auth::pullFlash('success'),
            'error'       => Auth::pullFlash('error'),
            'currentUser' => Auth::user(),
        ]);
    }

    /**
     * Menyetujui pengajuan maju sidang skripsi mahasiswa bimbingan.
     */
    public function approve(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $userId  = (string) (Auth::user()['id'] ?? '');
        $catatan = trim((string) ($_POST['catatan'] ?? ''));

        try {
            $this->model->approveSubmission($id, $this->dosenId, $userId, $catatan);
            Auth::flash('success', 'Pengajuan maju sidang skripsi berhasil disetujui.');
        } catch (RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
        } catch (\Throwable $e) {
            error_log('PengajuanSkripsi::approve error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menyetujui pengajuan sidang skripsi. Silakan coba kembali.');
        }

        header('Location: ' . BASE_URL . $this->baseRoute . '/' . urlencode($id));
        exit;
    }

    /**
     * Menolak pengajuan maju sidang skripsi mahasiswa bimbingan.
     */
    public function reject(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $userId  = (string) (Auth::user()['id'] ?? '');
        $catatan = trim((string) ($_POST['catatan'] ?? ''));

        if ($catatan === '') {
            Auth::flash('error', 'Catatan penolakan wajib diisi agar mahasiswa mengetahui hal-hal yang perlu diperbaiki.');
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . urlencode($id));
            exit;
        }

        try {
            $this->model->rejectSubmission($id, $this->dosenId, $userId, $catatan);
            Auth::flash('success', 'Pengajuan sidang skripsi ditolak. Mahasiswa dapat berkonsultasi lebih lanjut pada bimbingan sebelum mengajukan kembali.');
        } catch (RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
        } catch (\Throwable $e) {
            error_log('PengajuanSkripsi::reject error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menolak pengajuan sidang skripsi. Silakan coba kembali.');
        }

        header('Location: ' . BASE_URL . $this->baseRoute . '/' . urlencode($id));
        exit;
    }
}
