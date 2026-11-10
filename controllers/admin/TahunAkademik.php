<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/TahunAkademikModel.php';

use Ramsey\Uuid\Uuid;

class TahunAkademik
{
    private TahunAkademikModel $model;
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

        $this->model = new TahunAkademikModel();
        $this->load  = new Loader();
    }

    /**
     * Halaman Utama: Daftar Tahun Akademik
     */
    public function index(): void
    {
        $search  = isset($_GET['q']) ? trim((string)$_GET['q']) : null;
        $page    = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $perPage = isset($_GET['per_page']) ? max(1, min(100, (int)$_GET['per_page'])) : 10;

        $totalData  = $this->model->countAll($search);
        $totalPages = max(1, (int)ceil($totalData / $perPage));

        if ($page > $totalPages && $totalData > 0) {
            $page = $totalPages;
        }

        $tahunAkademikList = $this->model->getPaginated($search, $page, $perPage);

        $this->load->view('views/admin/tahun-akademik/index.php', [
            'tahunAkademikList' => $tahunAkademikList,
            'search'            => $search,
            'page'              => $page,
            'currentPage'       => $page,
            'perPage'           => $perPage,
            'totalData'         => $totalData,
            'totalPages'        => $totalPages,
            'currentUser'       => Auth::user(),
            'success'           => Auth::pullFlash('success'),
            'error'             => Auth::pullFlash('error'),
        ]);
    }

    /**
     * Halaman Detail Tahun Akademik
     */
    public function detail(string $id): void
    {
        $ta = $this->model->getById($id);

        if ($ta === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        $isReferenced = $this->model->isReferenced($id);

        $this->load->view('views/admin/tahun-akademik/detail.php', [
            'ta'           => $ta,
            'isReferenced' => $isReferenced,
            'currentUser'  => Auth::user(),
            'success'      => Auth::pullFlash('success'),
            'error'        => Auth::pullFlash('error'),
        ]);
    }

    /**
     * Halaman Form Tambah Tahun Akademik
     */
    public function create(): void
    {
        $errorsJson = Auth::pullFlash('errors');
        $errors     = $errorsJson ? json_decode($errorsJson, true) : [];

        $oldJson = Auth::pullFlash('old');
        $old     = $oldJson ? json_decode($oldJson, true) : [];

        $this->load->view('views/admin/tahun-akademik/form.php', [
            'isEdit'      => false,
            'errors'      => $errors,
            'old'         => $old,
            'currentUser' => Auth::user(),
        ]);
    }

    /**
     * Proses Simpan Tahun Akademik Baru (POST)
     */
    public function store(): void
    {
        $tahunRaw  = trim((string)($_POST['tahun'] ?? ''));
        $semesterInput = trim((string)($_POST['semester'] ?? ''));
        $semester  = ucfirst(strtolower($semesterInput));
        $isActive  = isset($_POST['is_active']) && (string)$_POST['is_active'] === '1' ? 1 : 0;

        $errors = [];

        // Validasi Tahun
        if ($tahunRaw === '' || !ctype_digit($tahunRaw)) {
            $errors[] = 'Tahun wajib diisi berupa 4 digit angka tahun (contoh: 2025).';
        } else {
            $tahun = (int)$tahunRaw;
            if ($tahun < 2000 || $tahun > 2100) {
                $errors[] = 'Tahun harus berada dalam rentang tahun 2000 hingga 2100.';
            }
        }

        // Validasi Semester
        $validSemesters = ['Ganjil', 'Genap'];
        if ($semester === '' || !in_array($semester, $validSemesters, true)) {
            $errors[] = 'Semester wajib dipilih antara Ganjil atau Genap.';
        }

        // Cek duplikasi
        if (empty($errors)) {
            if ($this->model->isDuplicate($tahun, $semester)) {
                $nextTahun = $tahun + 1;
                $errors[] = "Tahun akademik {$tahun}/{$nextTahun} - {$semester} sudah terdaftar.";
            }
        }

        if (!empty($errors)) {
            Auth::flash('errors', json_encode($errors));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . '/admin/tahun-akademik/create');
            exit;
        }

        try {
            $this->model->create([
                'tahun'     => $tahun,
                'semester'  => strtolower($semester),
                'is_active' => $isActive,
            ]);

            Auth::flash('success', 'Tahun akademik berhasil ditambahkan.');
            header('Location: ' . BASE_URL . '/admin/tahun-akademik');
            exit;
        } catch (Throwable $e) {
            error_log('admin/TahunAkademik::store error: ' . $e->getMessage());
            Auth::flash('errors', json_encode(['Gagal menyimpan data. Silakan coba kembali.']));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . '/admin/tahun-akademik/create');
            exit;
        }
    }

    /**
     * Halaman Form Edit Tahun Akademik
     */
    public function edit(string $id): void
    {
        $ta = $this->model->getById($id);

        if ($ta === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        $errorsJson = Auth::pullFlash('errors');
        $errors     = $errorsJson ? json_decode($errorsJson, true) : [];

        $oldJson = Auth::pullFlash('old');
        $old     = $oldJson ? json_decode($oldJson, true) : [];

        $this->load->view('views/admin/tahun-akademik/form.php', [
            'isEdit'        => true,
            'id'            => $id,
            'tahunAkademik' => $ta,
            'errors'        => $errors,
            'old'           => $old,
            'currentUser'   => Auth::user(),
        ]);
    }

    /**
     * Proses Perbarui Tahun Akademik (POST)
     */
    public function update(string $id): void
    {
        $ta = $this->model->getById($id);

        if ($ta === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        $tahunRaw  = trim((string)($_POST['tahun'] ?? ''));
        $semesterInput = trim((string)($_POST['semester'] ?? ''));
        $semester  = ucfirst(strtolower($semesterInput));
        $isActive  = isset($_POST['is_active']) && (string)$_POST['is_active'] === '1' ? 1 : 0;

        $errors = [];

        // Validasi Tahun
        if ($tahunRaw === '' || !ctype_digit($tahunRaw)) {
            $errors[] = 'Tahun wajib diisi berupa 4 digit angka tahun (contoh: 2025).';
        } else {
            $tahun = (int)$tahunRaw;
            if ($tahun < 2000 || $tahun > 2100) {
                $errors[] = 'Tahun harus berada dalam rentang tahun 2000 hingga 2100.';
            }
        }

        // Validasi Semester
        $validSemesters = ['Ganjil', 'Genap'];
        if ($semester === '' || !in_array($semester, $validSemesters, true)) {
            $errors[] = 'Semester wajib dipilih antara Ganjil atau Genap.';
        }

        // Cek duplikasi dengan mengecualikan ID yang sedang diedit
        if (empty($errors)) {
            if ($this->model->isDuplicate($tahun, $semester, $id)) {
                $nextTahun = $tahun + 1;
                $errors[] = "Tahun akademik {$tahun}/{$nextTahun} - {$semester} sudah terdaftar.";
            }
        }

        if (!empty($errors)) {
            Auth::flash('errors', json_encode($errors));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . '/admin/tahun-akademik/edit/' . $id);
            exit;
        }

        try {
            $this->model->update($id, [
                'tahun'     => $tahun,
                'semester'  => strtolower($semester),
                'is_active' => $isActive,
            ]);

            Auth::flash('success', 'Tahun akademik berhasil diperbarui.');
            header('Location: ' . BASE_URL . '/admin/tahun-akademik');
            exit;
        } catch (Throwable $e) {
            error_log('admin/TahunAkademik::update error: ' . $e->getMessage());
            Auth::flash('errors', json_encode(['Gagal memperbarui data. Silakan coba kembali.']));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . '/admin/tahun-akademik/edit/' . $id);
            exit;
        }
    }

    /**
     * Proses Hapus Tahun Akademik (POST)
     */
    public function delete(string $id): void
    {
        $ta = $this->model->getById($id);

        if ($ta === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        if (!empty($ta['is_active'])) {
            Auth::flash('error', 'Tahun akademik yang sedang aktif tidak dapat dihapus. Silakan aktifkan tahun akademik lain terlebih dahulu.');
            header('Location: ' . BASE_URL . '/admin/tahun-akademik');
            exit;
        }

        if ($this->model->isReferenced($id)) {
            Auth::flash('error', 'Tahun akademik tidak dapat dihapus karena masih digunakan oleh data lain (topik dosen / tugas akhir / bimbingan / jadwal).');
            header('Location: ' . BASE_URL . '/admin/tahun-akademik');
            exit;
        }

        try {
            $this->model->delete($id);
            Auth::flash('success', 'Tahun akademik berhasil dihapus.');
        } catch (Throwable $e) {
            error_log('admin/TahunAkademik::delete error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menghapus data. Silakan coba kembali.');
        }

        header('Location: ' . BASE_URL . '/admin/tahun-akademik');
        exit;
    }
}

