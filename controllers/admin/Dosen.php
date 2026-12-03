<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/DosenModel.php';

class Dosen
{
    private DosenModel $model;
    private Loader $load;

    public function __construct()
    {
        Auth::startSession();

        // Ketentuan: Hanya admin yang bisa mengakses fitur ini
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

        $this->model = new DosenModel();
        $this->load  = new Loader();
    }

    /**
     * Halaman Utama: Daftar Akun Dosen
     */
    public function index(): void
    {
        $search = isset($_GET['q']) ? trim((string)$_GET['q']) : null;
        $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $perPage = isset($_GET['per_page']) ? max(1, min(100, (int)$_GET['per_page'])) : 10;

        $totalData = $this->model->countAll($search);
        $totalPages = max(1, (int)ceil($totalData / $perPage));

        if ($page > $totalPages && $totalData > 0) {
            $page = $totalPages;
        }

        $dosenList = $this->model->getPaginated($search, $page, $perPage);
        $success = Auth::pullFlash('success');
        $successDelete = Auth::pullFlash('success_delete');

        $this->load->view('views/admin/dosen/index.php', [
            'dosenList'   => $dosenList,
            'search'      => $search,
            'page'        => $page,
            'currentPage' => $page,
            'perPage'     => $perPage,
            'totalData'   => $totalData,
            'totalPages'  => $totalPages,
            'currentUser' => Auth::user(),
            'success'     => $success,
            'successDelete' => $successDelete,
            'error'       => Auth::pullFlash('error'),
        ]);
    }

    /**
     * Halaman Detail Akun Dosen
     */
    public function detail(string $id): void
    {
        $dosen = $this->model->getById($id);

        if ($dosen === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        $this->load->view('views/admin/dosen/detail.php', [
            'dosen' => $dosen,
        ]);
    }

    /**
     * Halaman Tambah Akun Dosen (Form Create)
     */
    public function create(): void
    {
        $prodiList = $this->model->getAllProdi();

        $errorsJson = Auth::pullFlash('errors');
        $errors = $errorsJson ? json_decode($errorsJson, true) : [];

        $oldJson = Auth::pullFlash('old');
        $old = $oldJson ? json_decode($oldJson, true) : [];

        $this->load->view('views/admin/dosen/form.php', [
            'isEdit'    => false,
            'prodiList' => $prodiList,
            'errors'    => $errors,
            'old'       => $old,
        ]);
    }

    /**
     * Proses Simpan Akun Dosen Baru (POST)
     */
    public function store(): void
    {
        $email         = trim((string)($_POST['email'] ?? ''));
        $password      = (string)($_POST['password'] ?? '');
        $nip           = trim((string)($_POST['nip'] ?? ''));
        $nidn          = trim((string)($_POST['nidn'] ?? ''));
        $namaLengkap   = trim((string)($_POST['nama_lengkap'] ?? ''));
        $gelarDepan    = trim((string)($_POST['gelar_depan'] ?? ''));
        $gelarBelakang = trim((string)($_POST['gelar_belakang'] ?? ''));
        $peminatan     = trim((string)($_POST['peminatan'] ?? ''));
        $prodiId       = trim((string)($_POST['prodi_id'] ?? ''));
        $isActive      = isset($_POST['is_active']) ? (int)$_POST['is_active'] : 0;

        $errors = [];

        // Validasi Email
        if ($email === '') {
            $errors[] = 'Email wajib diisi.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        } elseif ($this->model->isEmailExists($email)) {
            $errors[] = 'Email sudah terdaftar untuk pengguna lain.';
        }

        // Validasi Password
        if ($password === '') {
            $errors[] = 'Password akun wajib diisi.';
        } elseif (strlen($password) < 8) {
            $errors[] = 'Password minimal terdiri dari 8 karakter.';
        }

        // Validasi NIP
        if ($nip === '') {
            $errors[] = 'NIP wajib diisi.';
        } elseif (strlen($nip) > 20) {
            $errors[] = 'NIP maksimal 20 karakter.';
        } elseif ($this->model->isNipExists($nip)) {
            $errors[] = 'NIP sudah terdaftar.';
        }

        // Validasi NIDN
        if ($nidn === '') {
            $errors[] = 'NIDN wajib diisi.';
        } elseif (strlen($nidn) > 20) {
            $errors[] = 'NIDN maksimal 20 karakter.';
        } elseif ($this->model->isNidnExists($nidn)) {
            $errors[] = 'NIDN sudah terdaftar.';
        }

        // Validasi Nama Lengkap
        if ($namaLengkap === '') {
            $errors[] = 'Nama lengkap wajib diisi.';
        } elseif (strlen($namaLengkap) > 150) {
            $errors[] = 'Nama lengkap maksimal 150 karakter.';
        }

        // Validasi Gelar Depan & Belakang
        if (strlen($gelarDepan) > 50) {
            $errors[] = 'Gelar depan maksimal 50 karakter.';
        }
        if (strlen($gelarBelakang) > 50) {
            $errors[] = 'Gelar belakang maksimal 50 karakter.';
        }

        // Validasi Peminatan
        if ($peminatan !== '' && strlen($peminatan) > 100) {
            $errors[] = 'Peminatan maksimal 100 karakter.';
        }

        // Validasi Prodi
        if ($prodiId === '') {
            $errors[] = 'Program Studi wajib dipilih.';
        }

        if (!empty($errors)) {
            Auth::flash('errors', json_encode($errors));
            $this->flashSafeOldInput();
            header('Location: ' . BASE_URL . '/admin/dosen/create');
            exit;
        }

        try {
            $this->model->create([
                'email'          => $email,
                'password'       => $password,
                'is_active'      => $isActive,
                'nip'            => $nip,
                'nidn'           => $nidn,
                'nama_lengkap'   => $namaLengkap,
                'gelar_depan'    => $gelarDepan,
                'gelar_belakang' => $gelarBelakang,
                'peminatan'      => $peminatan,
                'prodi_id'       => $prodiId,
            ]);

            Auth::flash('success', 'Akun dosen ' . $namaLengkap . ' berhasil ditambahkan.');
            header('Location: ' . BASE_URL . '/admin/dosen');
            exit;
        } catch (Throwable $e) {
            error_log('admin/Dosen::store error: ' . $e->getMessage());
            Auth::flash('errors', json_encode(['Gagal menyimpan data. Silakan coba kembali.']));
            $this->flashSafeOldInput();
            header('Location: ' . BASE_URL . '/admin/dosen/create');
            exit;
        }
    }

    /**
     * Halaman Edit Akun Dosen (Form Edit)
     */
    public function edit(string $id): void
    {
        $dosen = $this->model->getById($id);

        if ($dosen === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        $prodiList = $this->model->getAllProdi();

        $errorsJson = Auth::pullFlash('errors');
        $errors = $errorsJson ? json_decode($errorsJson, true) : [];

        $oldJson = Auth::pullFlash('old');
        $old = $oldJson ? json_decode($oldJson, true) : [];

        $this->load->view('views/admin/dosen/form.php', [
            'isEdit'    => true,
            'id'        => $id,
            'dosen'     => $dosen,
            'prodiList' => $prodiList,
            'errors'    => $errors,
            'old'       => $old,
        ]);
    }

    /**
     * Proses Perbarui Akun Dosen (POST)
     */
    public function update(string $id): void
    {
        $dosen = $this->model->getById($id);

        if ($dosen === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        $email         = trim((string)($_POST['email'] ?? ''));
        $password      = (string)($_POST['password'] ?? '');
        $nip           = trim((string)($_POST['nip'] ?? ''));
        $nidn          = trim((string)($_POST['nidn'] ?? ''));
        $namaLengkap   = trim((string)($_POST['nama_lengkap'] ?? ''));
        $gelarDepan    = trim((string)($_POST['gelar_depan'] ?? ''));
        $gelarBelakang = trim((string)($_POST['gelar_belakang'] ?? ''));
        $peminatan     = trim((string)($_POST['peminatan'] ?? ''));
        $prodiId       = trim((string)($_POST['prodi_id'] ?? ''));
        $isActive      = isset($_POST['is_active']) ? (int)$_POST['is_active'] : 0;

        $errors = [];

        // Validasi Email (exclude user_id saat ini)
        if ($email === '') {
            $errors[] = 'Email wajib diisi.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        } elseif ($this->model->isEmailExists($email, $dosen['user_id'])) {
            $errors[] = 'Email sudah digunakan oleh akun lain.';
        }

        // Validasi Password jika diisi
        if ($password !== '' && strlen($password) < 8) {
            $errors[] = 'Password baru minimal terdiri dari 8 karakter.';
        }

        // Validasi NIP (exclude dosen id saat ini)
        if ($nip === '') {
            $errors[] = 'NIP wajib diisi.';
        } elseif (strlen($nip) > 20) {
            $errors[] = 'NIP maksimal 20 karakter.';
        } elseif ($this->model->isNipExists($nip, $id)) {
            $errors[] = 'NIP sudah digunakan oleh dosen lain.';
        }

        // Validasi NIDN (exclude dosen id saat ini)
        if ($nidn === '') {
            $errors[] = 'NIDN wajib diisi.';
        } elseif (strlen($nidn) > 20) {
            $errors[] = 'NIDN maksimal 20 karakter.';
        } elseif ($this->model->isNidnExists($nidn, $id)) {
            $errors[] = 'NIDN sudah digunakan oleh dosen lain.';
        }

        // Validasi Nama Lengkap
        if ($namaLengkap === '') {
            $errors[] = 'Nama lengkap wajib diisi.';
        } elseif (strlen($namaLengkap) > 150) {
            $errors[] = 'Nama lengkap maksimal 150 karakter.';
        }

        // Validasi Gelar Depan & Belakang
        if (strlen($gelarDepan) > 50) {
            $errors[] = 'Gelar depan maksimal 50 karakter.';
        }
        if (strlen($gelarBelakang) > 50) {
            $errors[] = 'Gelar belakang maksimal 50 karakter.';
        }

        // Validasi Peminatan
        if ($peminatan !== '' && strlen($peminatan) > 100) {
            $errors[] = 'Peminatan maksimal 100 karakter.';
        }

        // Validasi Prodi
        if ($prodiId === '') {
            $errors[] = 'Program Studi wajib dipilih.';
        }

        if (!empty($errors)) {
            Auth::flash('errors', json_encode($errors));
            $this->flashSafeOldInput();
            header('Location: ' . BASE_URL . '/admin/dosen/' . $id . '/edit');
            exit;
        }

        try {
            $this->model->update($id, [
                'email'          => $email,
                'password'       => $password,
                'is_active'      => $isActive,
                'nip'            => $nip,
                'nidn'           => $nidn,
                'nama_lengkap'   => $namaLengkap,
                'gelar_depan'    => $gelarDepan,
                'gelar_belakang' => $gelarBelakang,
                'peminatan'      => $peminatan,
                'prodi_id'       => $prodiId,
            ]);

            Auth::flash('success', 'Data akun dosen ' . $namaLengkap . ' berhasil diperbarui.');
            header('Location: ' . BASE_URL . '/admin/dosen');
            exit;
        } catch (Throwable $e) {
            error_log('admin/Dosen::update error: ' . $e->getMessage());
            Auth::flash('errors', json_encode(['Gagal memperbarui data. Silakan coba kembali.']));
            $this->flashSafeOldInput();
            header('Location: ' . BASE_URL . '/admin/dosen/' . $id . '/edit');
            exit;
        }
    }

    /**
     * Proses Hapus (Soft Delete) Akun Dosen (POST)
     */
    public function delete(string $id): void
    {
        $dosen = $this->model->getById($id);

        if ($dosen === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        try {
            $this->model->delete($id);
            Auth::flash('success_delete', 'Akun dosen ' . $dosen['nama_lengkap'] . ' berhasil dihapus.');
        } catch (Throwable $e) {
            error_log('admin/Dosen::delete error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menghapus dosen. Silakan coba kembali.');
        }

        header('Location: ' . BASE_URL . '/admin/dosen');
        exit;
    }

    private function flashSafeOldInput(): void
    {
        $oldSafe = $_POST;
        unset($oldSafe['password'], $oldSafe['password_confirmation'], $oldSafe['current_password']);
        Auth::flash('old', json_encode($oldSafe));
    }
}
