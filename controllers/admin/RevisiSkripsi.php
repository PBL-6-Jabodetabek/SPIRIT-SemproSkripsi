<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/AdminRevisiSkripsiModel.php';

class RevisiSkripsi
{
    private AdminRevisiSkripsiModel $model;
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

        $this->model = new AdminRevisiSkripsiModel();
        $this->load  = new Loader();
    }

    /**
     * Halaman index tabel revisi skripsi oleh Admin.
     */
    public function index(): void
    {
        $filters = [
            'search'   => trim((string) ($_GET['search'] ?? '')),
            'status'   => trim((string) ($_GET['status'] ?? '')),
            'prodi_id' => trim((string) ($_GET['prodi_id'] ?? '')),
        ];

        $revisiList = $this->model->getAll($filters);

        $this->load->view('views/admin/revisi-skripsi/index.php', [
            'currentUser' => Auth::user(),
            'revisiList'  => $revisiList,
            'filters'     => $filters,
            'success'     => Auth::pullFlash('success'),
            'error'       => Auth::pullFlash('error'),
        ]);
    }

    /**
     * Detail revisi skripsi oleh Admin.
     */
    public function detail(string $id): void
    {
        $revisi = $this->model->getById($id);
        if (!$revisi) {
            Auth::flash('error', 'Data revisi skripsi tidak ditemukan.');
            header('Location: ' . BASE_URL . '/admin/skripsi/revisi');
            exit;
        }

        $this->load->view('views/admin/revisi-skripsi/detail.php', [
            'currentUser' => Auth::user(),
            'revisi'      => $revisi,
            'success'     => Auth::pullFlash('success'),
            'error'       => Auth::pullFlash('error'),
        ]);
    }

    /**
     * Form tambah record revisi skripsi baru oleh Admin.
     */
    public function create(): void
    {
        $options = $this->model->getCreatableOptions();

        $this->load->view('views/admin/revisi-skripsi/form.php', [
            'currentUser' => Auth::user(),
            'options'     => $options,
            'isEdit'      => false,
            'revisi'      => null,
            'success'     => Auth::pullFlash('success'),
            'error'       => Auth::pullFlash('error'),
        ]);
    }

    /**
     * Simpan record revisi skripsi baru oleh Admin.
     */
    public function store(): void
    {
        $user = Auth::user();
        $adminUserId = (string) ($user['id'] ?? '');

        try {
            $this->model->create($_POST, $adminUserId);
            Auth::flash('success', 'Data revisi skripsi berhasil ditambahkan.');
            header('Location: ' . BASE_URL . '/admin/skripsi/revisi');
            exit;
        } catch (InvalidArgumentException | DomainException $e) {
            Auth::flash('error', $e->getMessage());
            header('Location: ' . BASE_URL . '/admin/skripsi/revisi/create');
            exit;
        } catch (PDOException $e) {
            error_log('AdminRevisiSkripsi::store DB error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menambahkan revisi skripsi karena gangguan database.');
            header('Location: ' . BASE_URL . '/admin/skripsi/revisi/create');
            exit;
        } catch (RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
            header('Location: ' . BASE_URL . '/admin/skripsi/revisi/create');
            exit;
        } catch (Throwable $e) {
            error_log('AdminRevisiSkripsi::store error: ' . $e->getMessage());
            Auth::flash('error', 'Terjadi kesalahan sistem saat menambahkan revisi skripsi.');
            header('Location: ' . BASE_URL . '/admin/skripsi/revisi/create');
            exit;
        }
    }

    /**
     * Form edit record revisi skripsi oleh Admin.
     */
    public function edit(string $id): void
    {
        $revisi = $this->model->getById($id);
        if (!$revisi) {
            Auth::flash('error', 'Data revisi skripsi tidak ditemukan.');
            header('Location: ' . BASE_URL . '/admin/skripsi/revisi');
            exit;
        }

        $options = $this->model->getCreatableOptions();

        $this->load->view('views/admin/revisi-skripsi/form.php', [
            'currentUser' => Auth::user(),
            'options'     => $options,
            'isEdit'      => true,
            'revisi'      => $revisi,
            'success'     => Auth::pullFlash('success'),
            'error'       => Auth::pullFlash('error'),
        ]);
    }

    /**
     * Update record revisi skripsi oleh Admin.
     */
    public function update(string $id): void
    {
        $user = Auth::user();
        $adminUserId = (string) ($user['id'] ?? '');

        try {
            $this->model->update($id, $_POST, $adminUserId);
            Auth::flash('success', 'Data revisi skripsi berhasil diperbarui.');
            header('Location: ' . BASE_URL . '/admin/skripsi/revisi');
            exit;
        } catch (InvalidArgumentException | DomainException $e) {
            Auth::flash('error', $e->getMessage());
            header('Location: ' . BASE_URL . '/admin/skripsi/revisi/' . $id . '/edit');
            exit;
        } catch (PDOException $e) {
            error_log('AdminRevisiSkripsi::update DB error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal memperbarui revisi skripsi karena gangguan database.');
            header('Location: ' . BASE_URL . '/admin/skripsi/revisi/' . $id . '/edit');
            exit;
        } catch (RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
            header('Location: ' . BASE_URL . '/admin/skripsi/revisi/' . $id . '/edit');
            exit;
        } catch (Throwable $e) {
            error_log('AdminRevisiSkripsi::update error: ' . $e->getMessage());
            Auth::flash('error', 'Terjadi kesalahan sistem saat memperbarui revisi skripsi.');
            header('Location: ' . BASE_URL . '/admin/skripsi/revisi/' . $id . '/edit');
            exit;
        }
    }

    /**
     * Hapus record revisi skripsi oleh Admin.
     */
    public function delete(string $id): void
    {
        $user = Auth::user();
        $adminUserId = (string) ($user['id'] ?? '');

        try {
            $this->model->delete($id, $adminUserId);
            Auth::flash('success', 'Data revisi skripsi berhasil dihapus.');
        } catch (InvalidArgumentException | DomainException $e) {
            Auth::flash('error', $e->getMessage());
        } catch (PDOException $e) {
            error_log('AdminRevisiSkripsi::delete DB error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menghapus revisi skripsi karena gangguan database.');
        } catch (RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
        } catch (Throwable $e) {
            error_log('AdminRevisiSkripsi::delete error: ' . $e->getMessage());
            Auth::flash('error', 'Terjadi kesalahan sistem saat menghapus revisi skripsi.');
        }

        header('Location: ' . BASE_URL . '/admin/skripsi/revisi');
        exit;
    }

    /**
     * Alias route legacy /revisi-skripsi redirect ke /admin/skripsi/revisi
     */
    public function legacyRedirect(): void
    {
        header('Location: ' . BASE_URL . '/admin/skripsi/revisi');
        exit;
    }
}
