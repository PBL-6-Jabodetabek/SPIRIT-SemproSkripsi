<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/MahasiswaModel.php';

class Mahasiswa
{
    private MahasiswaModel $model;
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

        $this->model = new MahasiswaModel();
        $this->load  = new Loader();
    }

    /**
     * Halaman Utama: Daftar Akun Mahasiswa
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

        $mahasiswaList = $this->model->getPaginated($search, $page, $perPage);
        $success = Auth::pullFlash('success');
        $successDelete = Auth::pullFlash('success_delete');

        $this->load->view('views/admin/mahasiswa/index.php', [
            'mahasiswaList' => $mahasiswaList,
            'search'        => $search,
            'page'          => $page,
            'currentPage'   => $page,
            'perPage'       => $perPage,
            'totalData'     => $totalData,
            'totalPages'    => $totalPages,
            'currentUser'   => Auth::user(),
            'success'       => $success,
            'successDelete' => $successDelete,
            'error'         => Auth::pullFlash('error'),
        ]);
    }

    /**
     * Halaman Detail Akun Mahasiswa
     */
    public function detail(string $id): void
    {
        $mahasiswa = $this->model->getById($id);

        if ($mahasiswa === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        $this->load->view('views/admin/mahasiswa/detail.php', [
            'mahasiswa' => $mahasiswa,
            'success'   => Auth::pullFlash('success'),
            'error'     => Auth::pullFlash('error'),
        ]);
    }

    /**
     * Halaman Tambah Akun Mahasiswa (Form Create)
     */
    public function create(): void
    {
        $prodiList = $this->model->getAllProdi();

        $errorsJson = Auth::pullFlash('errors');
        $errors = $errorsJson ? json_decode($errorsJson, true) : [];

        $oldJson = Auth::pullFlash('old');
        $old = $oldJson ? json_decode($oldJson, true) : [];

        $this->load->view('views/admin/mahasiswa/form.php', [
            'isEdit'    => false,
            'prodiList' => $prodiList,
            'errors'    => $errors,
            'old'       => $old,
        ]);
    }

    /**
     * Simpan Akun Mahasiswa Baru (POST)
     */
    public function store(): void
    {
        $email       = trim((string)($_POST['email'] ?? ''));
        $password    = (string)($_POST['password'] ?? '');
        $nim         = trim((string)($_POST['nim'] ?? ''));
        $namaLengkap = trim((string)($_POST['nama_lengkap'] ?? ''));
        $prodiId     = trim((string)($_POST['prodi_id'] ?? ''));
        $kelas       = trim((string)($_POST['kelas'] ?? ''));
        $angkatan    = trim((string)($_POST['angkatan'] ?? ''));
        $alamat      = trim((string)($_POST['alamat'] ?? ''));
        $noTelp      = trim((string)($_POST['no_telp'] ?? ''));
        $namaOrtu    = trim((string)($_POST['nama_ortu'] ?? ''));
        $noTelpOrtu  = trim((string)($_POST['no_telp_ortu'] ?? ''));
        $isActive    = isset($_POST['is_active']) ? (int)$_POST['is_active'] : 0;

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

        // Validasi NIM
        if ($nim === '') {
            $errors[] = 'NIM wajib diisi.';
        } elseif (strlen($nim) > 10) {
            $errors[] = 'NIM maksimal 10 karakter.';
        } elseif ($this->model->isNimExists($nim)) {
            $errors[] = 'NIM sudah terdaftar.';
        }

        // Validasi Nama Lengkap
        if ($namaLengkap === '') {
            $errors[] = 'Nama lengkap wajib diisi.';
        } elseif (strlen($namaLengkap) > 150) {
            $errors[] = 'Nama lengkap maksimal 150 karakter.';
        }

        // Validasi Prodi
        if ($prodiId === '') {
            $errors[] = 'Program Studi wajib dipilih.';
        }

        // Validasi Kelas
        if ($kelas === '') {
            $errors[] = 'Kelas wajib diisi.';
        } elseif (strlen($kelas) > 20) {
            $errors[] = 'Kelas maksimal 20 karakter.';
        }

        // Validasi Angkatan
        if ($angkatan === '') {
            $errors[] = 'Angkatan wajib diisi.';
        } elseif (strlen($angkatan) > 20) {
            $errors[] = 'Angkatan maksimal 20 karakter.';
        }

        // Validasi No Telepon Mahasiswa jika diisi
        if ($noTelp !== '' && !preg_match('/^[0-9]{12,13}$/', $noTelp)) {
            $errors[] = 'Nomor telepon mahasiswa harus terdiri dari 12 hingga 13 digit angka.';
        }

        // Validasi Nama Orang Tua
        if ($namaOrtu === '') {
            $errors[] = 'Nama orang tua/wali wajib diisi.';
        } elseif (strlen($namaOrtu) > 150) {
            $errors[] = 'Nama orang tua/wali maksimal 150 karakter.';
        }

        // Validasi No Telepon Orang Tua
        if ($noTelpOrtu === '') {
            $errors[] = 'Nomor telepon orang tua/wali wajib diisi.';
        } elseif (strlen($noTelpOrtu) > 20) {
            $errors[] = 'Nomor telepon orang tua/wali maksimal 20 karakter.';
        }

        if (!empty($errors)) {
            Auth::flash('errors', json_encode($errors));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . '/admin/mahasiswa/create');
            exit;
        }

        try {
            $this->model->create([
                'email'        => $email,
                'password'     => $password,
                'is_active'    => $isActive,
                'nim'          => $nim,
                'nama_lengkap' => $namaLengkap,
                'prodi_id'     => $prodiId,
                'kelas'        => $kelas,
                'angkatan'     => $angkatan,
                'alamat'       => $alamat,
                'no_telp'      => $noTelp,
                'nama_ortu'    => $namaOrtu,
                'no_telp_ortu' => $noTelpOrtu,
            ]);

            Auth::flash('success', 'Akun mahasiswa ' . $namaLengkap . ' berhasil ditambahkan.');
            header('Location: ' . BASE_URL . '/admin/mahasiswa');
            exit;
        } catch (Throwable $e) {
            error_log('admin/Mahasiswa::store error: ' . $e->getMessage());
            Auth::flash('errors', json_encode(['Gagal menyimpan data. Silakan coba kembali.']));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . '/admin/mahasiswa/create');
            exit;
        }
    }

    /**
     * Halaman Edit Akun Mahasiswa (Form Edit)
     */
    public function edit(string $id): void
    {
        $mahasiswa = $this->model->getById($id);

        if ($mahasiswa === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        $prodiList = $this->model->getAllProdi();

        $errorsJson = Auth::pullFlash('errors');
        $errors = $errorsJson ? json_decode($errorsJson, true) : [];

        $oldJson = Auth::pullFlash('old');
        $old = $oldJson ? json_decode($oldJson, true) : [];

        $this->load->view('views/admin/mahasiswa/form.php', [
            'isEdit'    => true,
            'id'        => $id,
            'mahasiswa' => $mahasiswa,
            'prodiList' => $prodiList,
            'errors'    => $errors,
            'old'       => $old,
        ]);
    }

    /**
     * Perbarui Akun Mahasiswa (POST)
     */
    public function update(string $id): void
    {
        $mahasiswa = $this->model->getById($id);

        if ($mahasiswa === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        $email       = trim((string)($_POST['email'] ?? ''));
        $password    = (string)($_POST['password'] ?? '');
        $nim         = trim((string)($_POST['nim'] ?? ''));
        $namaLengkap = trim((string)($_POST['nama_lengkap'] ?? ''));
        $prodiId     = trim((string)($_POST['prodi_id'] ?? ''));
        $kelas       = trim((string)($_POST['kelas'] ?? ''));
        $angkatan    = trim((string)($_POST['angkatan'] ?? ''));
        $alamat      = trim((string)($_POST['alamat'] ?? ''));
        $noTelp      = trim((string)($_POST['no_telp'] ?? ''));
        $namaOrtu    = trim((string)($_POST['nama_ortu'] ?? ''));
        $noTelpOrtu  = trim((string)($_POST['no_telp_ortu'] ?? ''));
        $isActive    = isset($_POST['is_active']) ? (int)$_POST['is_active'] : 0;

        $errors = [];

        // Validasi Email (exclude user_id saat ini)
        if ($email === '') {
            $errors[] = 'Email wajib diisi.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        } elseif ($this->model->isEmailExists($email, $mahasiswa['user_id'])) {
            $errors[] = 'Email sudah digunakan oleh akun lain.';
        }

        // Validasi Password jika diisi
        if ($password !== '' && strlen($password) < 8) {
            $errors[] = 'Password baru minimal terdiri dari 8 karakter.';
        }

        // Validasi NIM (exclude mahasiswa id saat ini)
        if ($nim === '') {
            $errors[] = 'NIM wajib diisi.';
        } elseif (strlen($nim) > 10) {
            $errors[] = 'NIM maksimal 10 karakter.';
        } elseif ($this->model->isNimExists($nim, $id)) {
            $errors[] = 'NIM sudah digunakan oleh mahasiswa lain.';
        }

        // Validasi Nama Lengkap
        if ($namaLengkap === '') {
            $errors[] = 'Nama lengkap wajib diisi.';
        } elseif (strlen($namaLengkap) > 150) {
            $errors[] = 'Nama lengkap maksimal 150 karakter.';
        }

        // Validasi Prodi
        if ($prodiId === '') {
            $errors[] = 'Program Studi wajib dipilih.';
        }

        // Validasi Kelas
        if ($kelas === '') {
            $errors[] = 'Kelas wajib diisi.';
        } elseif (strlen($kelas) > 20) {
            $errors[] = 'Kelas maksimal 20 karakter.';
        }

        // Validasi Angkatan
        if ($angkatan === '') {
            $errors[] = 'Angkatan wajib diisi.';
        } elseif (strlen($angkatan) > 20) {
            $errors[] = 'Angkatan maksimal 20 karakter.';
        }

        // Validasi No Telepon Mahasiswa jika diisi
        if ($noTelp !== '' && !preg_match('/^[0-9]{12,13}$/', $noTelp)) {
            $errors[] = 'Nomor telepon mahasiswa harus terdiri dari 12 hingga 13 digit angka.';
        }

        // Validasi Nama Orang Tua
        if ($namaOrtu === '') {
            $errors[] = 'Nama orang tua/wali wajib diisi.';
        } elseif (strlen($namaOrtu) > 150) {
            $errors[] = 'Nama orang tua/wali maksimal 150 karakter.';
        }

        // Validasi No Telepon Orang Tua
        if ($noTelpOrtu === '') {
            $errors[] = 'Nomor telepon orang tua/wali wajib diisi.';
        } elseif (strlen($noTelpOrtu) > 20) {
            $errors[] = 'Nomor telepon orang tua/wali maksimal 20 karakter.';
        }

        if (!empty($errors)) {
            Auth::flash('errors', json_encode($errors));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . '/admin/mahasiswa/' . $id . '/edit');
            exit;
        }

        try {
            $this->model->update($id, [
                'email'        => $email,
                'password'     => $password,
                'is_active'    => $isActive,
                'nim'          => $nim,
                'nama_lengkap' => $namaLengkap,
                'prodi_id'     => $prodiId,
                'kelas'        => $kelas,
                'angkatan'     => $angkatan,
                'alamat'       => $alamat,
                'no_telp'      => $noTelp,
                'nama_ortu'    => $namaOrtu,
                'no_telp_ortu' => $noTelpOrtu,
            ]);

            Auth::flash('success', 'Data akun mahasiswa ' . $namaLengkap . ' berhasil diperbarui.');
            header('Location: ' . BASE_URL . '/admin/mahasiswa');
            exit;
        } catch (Throwable $e) {
            error_log('admin/Mahasiswa::update error: ' . $e->getMessage());
            Auth::flash('errors', json_encode(['Gagal memperbarui data. Silakan coba kembali.']));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . '/admin/mahasiswa/' . $id . '/edit');
            exit;
        }
    }

    /**
     * Hapus (Soft Delete) Akun Mahasiswa (POST)
     */
    public function delete(string $id): void
    {
        $mahasiswa = $this->model->getById($id);

        if ($mahasiswa === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        try {
            $this->model->delete($id);
            Auth::flash('success_delete', 'Akun mahasiswa ' . $mahasiswa['nama_lengkap'] . ' berhasil dihapus.');
        } catch (Throwable $e) {
            error_log('admin/Mahasiswa::delete error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menghapus mahasiswa. Silakan coba kembali.');
        }

        header('Location: ' . BASE_URL . '/admin/mahasiswa');
        exit;
    }
}
