<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/DosenPengajuanSemproModel.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class PengajuanSempro
{
    private DosenPengajuanSemproModel $model;
    private Loader $load;
    private string $dosenId;
    private string $baseRoute = '/dosen/sempro/pengajuan';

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

        $this->model = new DosenPengajuanSemproModel();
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
     * Menampilkan daftar pengajuan maju seminar proposal mahasiswa bimbingan.
     */
    public function index(): void
    {
        $filters = [
            'nama'   => trim((string) ($_GET['nama'] ?? '')),
            'status' => trim((string) ($_GET['status'] ?? '')),
        ];

        $requests = $this->model->getRequestsForDosen($this->dosenId, $filters);

        $this->load->view('views/dosen/pengajuan-sempro/index.php', [
            'requests'    => $requests,
            'filters'     => $filters,
            'baseRoute'   => $this->baseRoute,
            'success'     => Auth::pullFlash('success'),
            'error'       => Auth::pullFlash('error'),
            'currentUser' => Auth::user(),
        ]);
    }

    /**
     * Menampilkan detail pengajuan seminar proposal satu mahasiswa bimbingan.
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

        $this->load->view('views/dosen/pengajuan-sempro/detail.php', [
            'request'     => $request,
            'baseRoute'   => $this->baseRoute,
            'success'     => Auth::pullFlash('success'),
            'error'       => Auth::pullFlash('error'),
            'currentUser' => Auth::user(),
        ]);
    }

    /**
     * Menyetujui pengajuan maju seminar proposal mahasiswa bimbingan.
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
            Auth::flash('success', 'Pengajuan maju seminar proposal berhasil disetujui.');
        } catch (RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
        } catch (Throwable $e) {
            error_log('PengajuanSempro::approve error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menyetujui pengajuan seminar proposal. Silakan coba kembali.');
        }

        header('Location: ' . BASE_URL . $this->baseRoute . '/' . urlencode($id));
        exit;
    }

    /**
     * Menolak pengajuan maju seminar proposal mahasiswa bimbingan.
     * Tindak lanjut proses pembimbingan dan perbaikan dilakukan di luar sistem,
     * dan mahasiswa dapat mengajukan ulang setelah persyaratannya siap.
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
            Auth::flash('error', 'Catatan penolakan wajib diisi agar mahasiswa mengetahui alasan penolakan.');
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . urlencode($id));
            exit;
        }

        try {
            $this->model->rejectSubmission($id, $this->dosenId, $userId, $catatan);
            Auth::flash('success', 'Pengajuan seminar proposal ditolak. Proses tindak lanjut dengan mahasiswa dilakukan di luar sistem hingga mahasiswa siap mengajukan ulang.');
        } catch (RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
        } catch (Throwable $e) {
            error_log('PengajuanSempro::reject error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menolak pengajuan seminar proposal. Silakan coba kembali.');
        }

        header('Location: ' . BASE_URL . $this->baseRoute . '/' . urlencode($id));
        exit;
    }
}
