<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/ProdiModel.php';

class Prodi
{
    private ProdiModel $model;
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

        $this->model = new ProdiModel();
        $this->load  = new Loader();
    }

    /**
     * Halaman Utama: Daftar Program Studi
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

        $prodiList = $this->model->getPaginated($search, $page, $perPage);

        $this->load->view('views/admin/prodi/index.php', [
            'prodiList'   => $prodiList,
            'search'      => $search,
            'page'        => $page,
            'perPage'     => $perPage,
            'totalData'   => $totalData,
            'totalPages'  => $totalPages,
            'currentUser' => Auth::user(),
            'success'     => Auth::pullFlash('success'),
            'error'       => Auth::pullFlash('error'),
        ]);
    }

    /**
     * Halaman Detail Program Studi
     */
    public function detail(string $id): void
    {
        $prodi = $this->model->getById($id);

        if ($prodi === null) {
            http_response_code(404);
            echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>404 Not Found</title></head><body><h1>404 - Program Studi Tidak Ditemukan</h1><p><a href="' . BASE_URL . '/admin/prodi">Kembali ke Daftar Program Studi</a></p></body></html>';
            return;
        }

        $this->load->view('views/admin/prodi/detail.php', [
            'prodi'   => $prodi,
            'success' => Auth::pullFlash('success'),
            'error'   => Auth::pullFlash('error'),
        ]);
    }

    /**
     * Halaman Tambah Program Studi (Form Create)
     */
    public function create(): void
    {
        $errorsJson = Auth::pullFlash('errors');
        $errors = $errorsJson ? json_decode($errorsJson, true) : [];

        $oldJson = Auth::pullFlash('old');
        $old = $oldJson ? json_decode($oldJson, true) : [];

        $this->load->view('views/admin/prodi/form.php', [
            'isEdit' => false,
            'errors' => $errors,
            'old'    => $old,
        ]);
    }

    /**
     * Simpan Program Studi Baru (POST)
     */
    public function store(): void
    {
        $kodeProdi = strtoupper(trim((string)($_POST['kode_prodi'] ?? '')));
        $namaProdi = trim((string)($_POST['nama_prodi'] ?? ''));
        $jenjang   = strtoupper(trim((string)($_POST['jenjang'] ?? '')));

        $errors = [];

        // Validasi Kode Prodi
        if ($kodeProdi === '') {
            $errors[] = 'Kode program studi wajib diisi.';
        } elseif (strlen($kodeProdi) > 10) {
            $errors[] = 'Kode program studi maksimal 10 karakter.';
        } elseif ($this->model->isKodeProdiExists($kodeProdi)) {
            $errors[] = 'Kode program studi sudah terdaftar.';
        }

        // Validasi Nama Prodi
        if ($namaProdi === '') {
            $errors[] = 'Nama program studi wajib diisi.';
        } elseif (strlen($namaProdi) > 100) {
            $errors[] = 'Nama program studi maksimal 100 karakter.';
        }

        // Validasi Jenjang
        if ($jenjang === '') {
            $errors[] = 'Jenjang program studi wajib diisi atau dipilih.';
        } elseif (strlen($jenjang) > 5) {
            $errors[] = 'Jenjang program studi maksimal 5 karakter.';
        }

        if (!empty($errors)) {
            Auth::flash('errors', json_encode($errors));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . '/admin/prodi/create');
            exit;
        }

        try {
            $this->model->create([
                'kode_prodi' => $kodeProdi,
                'nama_prodi' => $namaProdi,
                'jenjang'    => $jenjang,
            ]);

            Auth::flash('success', 'Program studi ' . $namaProdi . ' (' . $kodeProdi . ') berhasil ditambahkan.');
            header('Location: ' . BASE_URL . '/admin/prodi');
            exit;
        } catch (Throwable $e) {
            Auth::flash('errors', json_encode(['Gagal menyimpan data: ' . $e->getMessage()]));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . '/admin/prodi/create');
            exit;
        }
    }

    /**
     * Halaman Edit Program Studi (Form Edit)
     */
    public function edit(string $id): void
    {
        $prodi = $this->model->getById($id);

        if ($prodi === null) {
            http_response_code(404);
            echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>404 Not Found</title></head><body><h1>404 - Program Studi Tidak Ditemukan</h1><p><a href="' . BASE_URL . '/admin/prodi">Kembali ke Daftar Program Studi</a></p></body></html>';
            return;
        }

        $errorsJson = Auth::pullFlash('errors');
        $errors = $errorsJson ? json_decode($errorsJson, true) : [];

        $oldJson = Auth::pullFlash('old');
        $old = $oldJson ? json_decode($oldJson, true) : [];

        $this->load->view('views/admin/prodi/form.php', [
            'isEdit' => true,
            'prodi'  => $prodi,
            'errors' => $errors,
            'old'    => $old,
        ]);
    }

    /**
     * Perbarui Program Studi (POST)
     */
    public function update(string $id): void
    {
        $current = $this->model->getById($id);

        if ($current === null) {
            Auth::flash('error', 'Data program studi tidak ditemukan.');
            header('Location: ' . BASE_URL . '/admin/prodi');
            exit;
        }

        $kodeProdi = strtoupper(trim((string)($_POST['kode_prodi'] ?? '')));
        $namaProdi = trim((string)($_POST['nama_prodi'] ?? ''));
        $jenjang   = strtoupper(trim((string)($_POST['jenjang'] ?? '')));

        $errors = [];

        // Validasi Kode Prodi
        if ($kodeProdi === '') {
            $errors[] = 'Kode program studi wajib diisi.';
        } elseif (strlen($kodeProdi) > 10) {
            $errors[] = 'Kode program studi maksimal 10 karakter.';
        } elseif ($this->model->isKodeProdiExists($kodeProdi, $id)) {
            $errors[] = 'Kode program studi sudah terdaftar pada data lain.';
        }

        // Validasi Nama Prodi
        if ($namaProdi === '') {
            $errors[] = 'Nama program studi wajib diisi.';
        } elseif (strlen($namaProdi) > 100) {
            $errors[] = 'Nama program studi maksimal 100 karakter.';
        }

        // Validasi Jenjang
        if ($jenjang === '') {
            $errors[] = 'Jenjang program studi wajib diisi atau dipilih.';
        } elseif (strlen($jenjang) > 5) {
            $errors[] = 'Jenjang program studi maksimal 5 karakter.';
        }

        if (!empty($errors)) {
            Auth::flash('errors', json_encode($errors));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . '/admin/prodi/' . $id . '/edit');
            exit;
        }

        try {
            $this->model->update($id, [
                'kode_prodi' => $kodeProdi,
                'nama_prodi' => $namaProdi,
                'jenjang'    => $jenjang,
            ]);

            Auth::flash('success', 'Data program studi ' . $namaProdi . ' (' . $kodeProdi . ') berhasil diperbarui.');
            header('Location: ' . BASE_URL . '/admin/prodi');
            exit;
        } catch (Throwable $e) {
            Auth::flash('errors', json_encode(['Gagal memperbarui data: ' . $e->getMessage()]));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . '/admin/prodi/' . $id . '/edit');
            exit;
        }
    }

    /**
     * Hapus (Soft Delete) Program Studi (POST)
     */
    public function delete(string $id): void
    {
        $prodi = $this->model->getById($id);

        if ($prodi === null) {
            Auth::flash('error', 'Data program studi tidak ditemukan.');
            header('Location: ' . BASE_URL . '/admin/prodi');
            exit;
        }

        // Cek keterkaitan dengan mahasiswa atau dosen
        $relations = $this->model->countRelations($id);
        if ($relations['mahasiswa'] > 0 || $relations['dosen'] > 0) {
            $parts = [];
            if ($relations['mahasiswa'] > 0) {
                $parts[] = $relations['mahasiswa'] . ' mahasiswa aktif';
            }
            if ($relations['dosen'] > 0) {
                $parts[] = $relations['dosen'] . ' dosen aktif';
            }
            $reason = implode(' dan ', $parts);
            Auth::flash('error', 'Program studi ' . $prodi['nama_prodi'] . ' tidak dapat dihapus karena masih digunakan oleh ' . $reason . '.');
            header('Location: ' . BASE_URL . '/admin/prodi');
            exit;
        }

        try {
            $this->model->delete($id);
            Auth::flash('success', 'Program studi ' . $prodi['nama_prodi'] . ' (' . $prodi['kode_prodi'] . ') berhasil dihapus.');
        } catch (Throwable $e) {
            Auth::flash('error', 'Gagal menghapus program studi: ' . $e->getMessage());
        }

        header('Location: ' . BASE_URL . '/admin/prodi');
        exit;
    }
}

