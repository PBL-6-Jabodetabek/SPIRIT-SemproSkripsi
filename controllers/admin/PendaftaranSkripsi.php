<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/AdminPendaftaranSkripsiModel.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class PendaftaranSkripsi
{
    private AdminPendaftaranSkripsiModel $model;
    private Loader $load;
    private string $baseRoute = '/admin/skripsi/pendaftaran';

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

        $this->model = new AdminPendaftaranSkripsiModel();
        $this->load  = new Loader();
    }

    /**
     * Menampilkan daftar pendaftaran sidang skripsi mahasiswa beserta ringkasan status.
     */
    public function index(): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $selectedStatus = trim((string) ($_GET['status'] ?? ''));

        $data = $this->model->getSummaryAndList([
            'q'      => $search,
            'status' => $selectedStatus,
        ]);

        $this->load->view('views/admin/pendaftaran-skripsi/index.php', [
            'registrations'  => $data['registrations'],
            'summary'        => $data['summary'],
            'search'         => $search,
            'selectedStatus' => $selectedStatus,
            'baseRoute'      => $this->baseRoute,
            'success'        => Auth::pullFlash('success'),
            'error'          => Auth::pullFlash('error'),
            'currentUser'    => Auth::user(),
        ]);
    }

    /**
     * Menampilkan detail pendaftaran sidang skripsi mahasiswa.
     */
    public function detail(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $registration = $this->model->getRegistrationDetail($id);
        if ($registration === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $this->load->view('views/admin/pendaftaran-skripsi/detail.php', [
            'registration' => $registration,
            'baseRoute'    => $this->baseRoute,
            'success'      => Auth::pullFlash('success'),
            'error'        => Auth::pullFlash('error'),
            'currentUser'  => Auth::user(),
        ]);
    }

    /**
     * Menampilkan form tambah pendaftaran sidang skripsi manual.
     */
    public function create(): void
    {
        $this->renderForm(false);
    }

    /**
     * Menyimpan pendaftaran sidang skripsi manual oleh admin.
     */
    public function store(): void
    {
        $taId    = trim((string) ($_POST['tugas_akhir_id'] ?? ''));
        $dosenId = trim((string) ($_POST['dosen_pembimbing_id'] ?? ''));
        $catatan = trim((string) ($_POST['catatan'] ?? ''));

        $errors = [];
        if ($taId === '' || !Uuid::isValid($taId)) {
            $errors[] = 'Tugas akhir mahasiswa wajib dipilih.';
        }
        if ($dosenId !== '' && !Uuid::isValid($dosenId)) {
            $errors[] = 'Dosen pembimbing tidak valid.';
        }

        if (!empty($errors)) {
            Auth::flash('error', implode(' ', $errors));
            $this->renderForm(false, [
                'tugas_akhir_id'      => $taId,
                'dosen_pembimbing_id' => $dosenId,
                'catatan'             => $catatan,
            ]);
            return;
        }

        $adminUserId = (string) (Auth::user()['id'] ?? '');

        try {
            $newTaId = $this->model->createRegistration([
                'tugas_akhir_id'      => $taId,
                'dosen_pembimbing_id' => $dosenId !== '' ? $dosenId : null,
                'catatan'             => $catatan,
            ], $adminUserId);

            Auth::flash('success', 'Pendaftaran sidang skripsi berhasil dicatat.');
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . urlencode($newTaId));
            exit;
        } catch (\PDOException $e) {
            error_log('Admin PendaftaranSkripsi::store DB error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menyimpan pendaftaran sidang skripsi ke database. Silakan coba kembali.');
            $this->renderForm(false, [
                'tugas_akhir_id'      => $taId,
                'dosen_pembimbing_id' => $dosenId,
                'catatan'             => $catatan,
            ]);
        } catch (\RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
            $this->renderForm(false, [
                'tugas_akhir_id'      => $taId,
                'dosen_pembimbing_id' => $dosenId,
                'catatan'             => $catatan,
            ]);
        } catch (\Throwable $e) {
            error_log('Admin PendaftaranSkripsi::store error: ' . $e->getMessage());
            Auth::flash('error', 'Terjadi kesalahan saat menyimpan pendaftaran sidang skripsi.');
            $this->renderForm(false, [
                'tugas_akhir_id'      => $taId,
                'dosen_pembimbing_id' => $dosenId,
                'catatan'             => $catatan,
            ]);
        }
    }

    /**
     * Menampilkan form edit pendaftaran sidang skripsi.
     */
    public function edit(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $registration = $this->model->getRegistrationDetail($id);
        if ($registration === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $this->renderForm(true, [
            'id'                  => $id,
            'tugas_akhir_id'      => $id,
            'dosen_pembimbing_id' => (string) ($registration['dosen_pembimbing_id'] ?? ''),
            'catatan'             => '',
        ], $registration);
    }

    /**
     * Memperbarui data pendaftaran sidang skripsi oleh admin.
     */
    public function update(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $dosenId = trim((string) ($_POST['dosen_pembimbing_id'] ?? ''));
        $catatan = trim((string) ($_POST['catatan'] ?? ''));

        if ($dosenId !== '' && !Uuid::isValid($dosenId)) {
            Auth::flash('error', 'Dosen pembimbing yang dipilih tidak valid.');
            $this->edit($id);
            return;
        }

        $adminUserId = (string) (Auth::user()['id'] ?? '');

        try {
            $this->model->updateRegistration($id, [
                'dosen_pembimbing_id' => $dosenId !== '' ? $dosenId : null,
                'catatan'             => $catatan,
            ], $adminUserId);

            Auth::flash('success', 'Data pendaftaran sidang skripsi berhasil diperbarui.');
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . urlencode($id));
            exit;
        } catch (\PDOException $e) {
            error_log('Admin PendaftaranSkripsi::update DB error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal memperbarui data pendaftaran sidang skripsi ke database.');
            $this->edit($id);
        } catch (\RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
            $this->edit($id);
        } catch (\Throwable $e) {
            error_log('Admin PendaftaranSkripsi::update error: ' . $e->getMessage());
            Auth::flash('error', 'Terjadi kesalahan saat memperbarui data pendaftaran sidang skripsi.');
            $this->edit($id);
        }
    }

    /**
     * Membatalkan / menghapus pendaftaran sidang skripsi.
     */
    public function delete(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $adminUserId = (string) (Auth::user()['id'] ?? '');

        try {
            $this->model->deleteRegistration($id, $adminUserId);
            Auth::flash('success', 'Pendaftaran sidang skripsi berhasil dibatalkan dan status mahasiswa dikembalikan ke tahap bimbingan skripsi.');
        } catch (\PDOException $e) {
            error_log('Admin PendaftaranSkripsi::delete DB error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal membatalkan pendaftaran sidang skripsi di database.');
        } catch (\RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
        } catch (\Throwable $e) {
            error_log('Admin PendaftaranSkripsi::delete error: ' . $e->getMessage());
            Auth::flash('error', 'Terjadi kesalahan saat membatalkan pendaftaran sidang skripsi.');
        }

        header('Location: ' . BASE_URL . $this->baseRoute);
        exit;
    }

    /**
     * Helper render form create / edit.
     */
    private function renderForm(bool $isEdit, array $values = [], ?array $registration = null): void
    {
        $studentOptions = $this->model->getStudentOptions();
        $dosenOptions   = $this->model->getDosenOptions();

        $this->load->view('views/admin/pendaftaran-skripsi/form.php', [
            'isEdit'         => $isEdit,
            'values'         => $values,
            'registration'   => $registration,
            'studentOptions' => $studentOptions,
            'dosenOptions'   => $dosenOptions,
            'baseRoute'      => $this->baseRoute,
            'success'        => Auth::pullFlash('success'),
            'error'          => Auth::pullFlash('error'),
            'currentUser'    => Auth::user(),
        ]);
    }
}
