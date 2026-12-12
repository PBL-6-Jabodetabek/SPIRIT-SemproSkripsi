<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/AdminRevisiSemproModel.php';

class RevisiSempro
{
    private AdminRevisiSemproModel $model;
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

        $this->model = new AdminRevisiSemproModel();
        $this->load  = new Loader();
    }

    /**
     * Halaman index tabel revisi seminar proposal oleh Admin.
     */
    public function index(): void
    {
        $filters = [
            'search'   => trim((string) ($_GET['search'] ?? '')),
            'status'   => trim((string) ($_GET['status'] ?? '')),
            'prodi_id' => trim((string) ($_GET['prodi_id'] ?? '')),
        ];

        $revisiList = $this->model->getAll($filters);

        $this->load->view('views/admin/revisi-sempro/index.php', [
            'currentUser' => Auth::user(),
            'revisiList'  => $revisiList,
            'filters'     => $filters,
            'success'     => Auth::pullFlash('success'),
            'error'       => Auth::pullFlash('error'),
        ]);
    }

    /**
     * Detail revisi proposal oleh Admin.
     */
    public function detail(string $id): void
    {
        $revisi = $this->model->getById($id);
        if (!$revisi) {
            Auth::flash('error', 'Data revisi proposal tidak ditemukan.');
            header('Location: ' . BASE_URL . '/admin/sempro/revisi');
            exit;
        }

        $this->load->view('views/admin/revisi-sempro/detail.php', [
            'currentUser' => Auth::user(),
            'revisi'      => $revisi,
            'success'     => Auth::pullFlash('success'),
            'error'       => Auth::pullFlash('error'),
        ]);
    }

    /**
     * Form tambah record revisi proposal baru oleh Admin.
     */
    public function create(): void
    {
        $options = $this->model->getCreatableOptions();

        $this->load->view('views/admin/revisi-sempro/form.php', [
            'currentUser' => Auth::user(),
            'options'     => $options,
            'isEdit'      => false,
            'revisi'      => null,
            'success'     => Auth::pullFlash('success'),
            'error'       => Auth::pullFlash('error'),
        ]);
    }

    /**
     * Simpan record revisi baru oleh Admin.
     */
    public function store(): void
    {
        $user = Auth::user();
        $adminUserId = (string) ($user['id'] ?? '');

        try {
            $this->model->create($_POST, $adminUserId);
            Auth::flash('success', 'Data revisi proposal berhasil ditambahkan.');
            header('Location: ' . BASE_URL . '/admin/sempro/revisi');
            exit;
        } catch (InvalidArgumentException | DomainException $e) {
            Auth::flash('error', $e->getMessage());
            header('Location: ' . BASE_URL . '/admin/sempro/revisi/create');
            exit;
        } catch (PDOException $e) {
            error_log('AdminRevisiSempro::store DB error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menambahkan revisi proposal karena gangguan database.');
            header('Location: ' . BASE_URL . '/admin/sempro/revisi/create');
            exit;
        } catch (RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
            header('Location: ' . BASE_URL . '/admin/sempro/revisi/create');
            exit;
        } catch (Throwable $e) {
            error_log('AdminRevisiSempro::store error: ' . $e->getMessage());
            Auth::flash('error', 'Terjadi kesalahan sistem saat menambahkan revisi proposal.');
            header('Location: ' . BASE_URL . '/admin/sempro/revisi/create');
            exit;
        }
    }

    /**
     * Form edit record revisi proposal oleh Admin.
     */
    public function edit(string $id): void
    {
        $revisi = $this->model->getById($id);
        if (!$revisi) {
            Auth::flash('error', 'Data revisi proposal tidak ditemukan.');
            header('Location: ' . BASE_URL . '/admin/sempro/revisi');
            exit;
        }

        $options = $this->model->getCreatableOptions();

        $this->load->view('views/admin/revisi-sempro/form.php', [
            'currentUser' => Auth::user(),
            'options'     => $options,
            'isEdit'      => true,
            'revisi'      => $revisi,
            'success'     => Auth::pullFlash('success'),
            'error'       => Auth::pullFlash('error'),
        ]);
    }

    /**
     * Update record revisi proposal oleh Admin.
     */
    public function update(string $id): void
    {
        $user = Auth::user();
        $adminUserId = (string) ($user['id'] ?? '');

        try {
            $this->model->update($id, $_POST, $adminUserId);
            Auth::flash('success', 'Data revisi proposal berhasil diperbarui.');
            header('Location: ' . BASE_URL . '/admin/sempro/revisi');
            exit;
        } catch (InvalidArgumentException | DomainException $e) {
            Auth::flash('error', $e->getMessage());
            header('Location: ' . BASE_URL . '/admin/sempro/revisi/' . $id . '/edit');
            exit;
        } catch (PDOException $e) {
            error_log('AdminRevisiSempro::update DB error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal memperbarui revisi proposal karena gangguan database.');
            header('Location: ' . BASE_URL . '/admin/sempro/revisi/' . $id . '/edit');
            exit;
        } catch (RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
            header('Location: ' . BASE_URL . '/admin/sempro/revisi/' . $id . '/edit');
            exit;
        } catch (Throwable $e) {
            error_log('AdminRevisiSempro::update error: ' . $e->getMessage());
            Auth::flash('error', 'Terjadi kesalahan sistem saat memperbarui revisi proposal.');
            header('Location: ' . BASE_URL . '/admin/sempro/revisi/' . $id . '/edit');
            exit;
        }
    }

    /**
     * Hapus record revisi proposal oleh Admin.
     */
    public function delete(string $id): void
    {
        $user = Auth::user();
        $adminUserId = (string) ($user['id'] ?? '');

        try {
            $this->model->delete($id, $adminUserId);
            Auth::flash('success', 'Data revisi proposal berhasil dihapus.');
        } catch (InvalidArgumentException | DomainException $e) {
            Auth::flash('error', $e->getMessage());
        } catch (PDOException $e) {
            error_log('AdminRevisiSempro::delete DB error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menghapus revisi proposal karena gangguan database.');
        } catch (RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
        } catch (Throwable $e) {
            error_log('AdminRevisiSempro::delete error: ' . $e->getMessage());
            Auth::flash('error', 'Terjadi kesalahan sistem saat menghapus revisi proposal.');
        }

        header('Location: ' . BASE_URL . '/admin/sempro/revisi');
        exit;
    }
}
