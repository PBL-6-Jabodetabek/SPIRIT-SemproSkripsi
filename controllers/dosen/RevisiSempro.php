<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/DosenRevisiSemproModel.php';

class RevisiSempro
{
    private DosenRevisiSemproModel $model;
    private Loader $load;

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

        $this->model = new DosenRevisiSemproModel();
        $this->load  = new Loader();
    }

    /**
     * Daftar pengajuan revisi proposal mahasiswa bimbingan.
     */
    public function index(): void
    {
        $user = Auth::user();
        $dosenId = $this->model->dosenIdForUser((string) ($user['id'] ?? ''));

        if ($dosenId === null) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }

        $filters = [
            'search' => trim((string) ($_GET['search'] ?? '')),
            'status' => trim((string) ($_GET['status'] ?? '')),
        ];

        $revisiList = $this->model->getDaftarRevisi($dosenId, $filters);

        $this->load->view('views/dosen/revisi-sempro/index.php', [
            'currentUser' => $user,
            'revisiList'  => $revisiList,
            'filters'     => $filters,
            'success'     => Auth::pullFlash('success'),
            'error'       => Auth::pullFlash('error'),
        ]);
    }

    /**
     * Detail pengajuan revisi proposal untuk review mendalam oleh dosen pembimbing.
     */
    public function detail(string $id): void
    {
        $user = Auth::user();
        $dosenId = $this->model->dosenIdForUser((string) ($user['id'] ?? ''));

        if ($dosenId === null) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }

        $revisi = $this->model->getDetail($id, $dosenId);
        if (!$revisi) {
            Auth::flash('error', 'Data pengajuan revisi proposal tidak ditemukan.');
            header('Location: ' . BASE_URL . '/dosen/sempro/revisi');
            exit;
        }

        $this->load->view('views/dosen/revisi-sempro/detail.php', [
            'currentUser' => $user,
            'revisi'      => $revisi,
            'success'     => Auth::pullFlash('success'),
            'error'       => Auth::pullFlash('error'),
        ]);
    }

    /**
     * Dosen pembimbing menerima hasil revisi proposal mahasiswa (Mahasiswa lanjut skripsi).
     */
    public function terima(string $id): void
    {
        $user = Auth::user();
        $userId = (string) ($user['id'] ?? '');
        $dosenId = $this->model->dosenIdForUser($userId);

        if ($dosenId === null) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }

        $catatanDosen = trim((string) ($_POST['catatan_dosen'] ?? ''));

        try {
            $this->model->terimaRevisi($id, $dosenId, $userId, $catatanDosen !== '' ? $catatanDosen : null);
            Auth::flash('success', 'Hasil revisi proposal berhasil disetujui. Mahasiswa resmi melanjutkan ke tahap Bimbingan Skripsi.');
        } catch (InvalidArgumentException | DomainException $e) {
            Auth::flash('error', $e->getMessage());
        } catch (PDOException $e) {
            error_log('DosenRevisiSempro::terima DB error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menyetujui revisi proposal karena gangguan database.');
        } catch (RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
        } catch (Throwable $e) {
            error_log('DosenRevisiSempro::terima error: ' . $e->getMessage());
            Auth::flash('error', 'Terjadi kesalahan sistem saat menyetujui revisi proposal.');
        }

        header('Location: ' . BASE_URL . '/dosen/sempro/revisi');
        exit;
    }

    /**
     * Dosen pembimbing menolak hasil revisi proposal mahasiswa (Memberikan catatan perbaikan).
     */
    public function tolak(string $id): void
    {
        $user = Auth::user();
        $userId = (string) ($user['id'] ?? '');
        $dosenId = $this->model->dosenIdForUser($userId);

        if ($dosenId === null) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }

        $catatanDosen = trim((string) ($_POST['catatan_dosen'] ?? ''));
        if ($catatanDosen === '') {
            Auth::flash('error', 'Catatan perbaikan wajib diisi saat menolak revisi proposal.');
            header('Location: ' . BASE_URL . '/dosen/sempro/revisi/' . $id);
            exit;
        }

        try {
            $this->model->tolakRevisi($id, $dosenId, $userId, $catatanDosen);
            Auth::flash('success', 'Hasil revisi proposal ditolak. Catatan perbaikan telah dikirim ke mahasiswa.');
        } catch (InvalidArgumentException | DomainException $e) {
            Auth::flash('error', $e->getMessage());
        } catch (PDOException $e) {
            error_log('DosenRevisiSempro::tolak DB error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menolak revisi proposal karena gangguan database.');
        } catch (RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
        } catch (Throwable $e) {
            error_log('DosenRevisiSempro::tolak error: ' . $e->getMessage());
            Auth::flash('error', 'Terjadi kesalahan sistem saat menolak revisi proposal.');
        }

        header('Location: ' . BASE_URL . '/dosen/sempro/revisi');
        exit;
    }
}
