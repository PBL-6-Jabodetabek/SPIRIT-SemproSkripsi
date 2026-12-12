<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/AdminTahunAkademikModel.php';

use Ramsey\Uuid\Uuid;

class TahunAkademik
{
    private AdminTahunAkademikModel $model;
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

        $this->model = new AdminTahunAkademikModel();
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
            'isEdit'               => false,
            'errors'               => $errors,
            'old'                  => $old,
            'rubrikSemproOptions'  => $this->model->getRubrikOptions('sempro'),
            'rubrikSkripsiOptions' => $this->model->getRubrikOptions('skripsi'),
            'currentUser'          => Auth::user(),
        ]);
    }

    /**
     * Memproses input form dan memvalidasinya.
     * Mengembalikan [array $data, array $errors].
     */
    private function extractAndValidateInput(?string $excludeId = null): array
    {
        $tahunRaw       = trim((string)($_POST['tahun'] ?? ''));
        $semesterInput  = trim((string)($_POST['semester'] ?? ''));
        $semester       = ucfirst(strtolower($semesterInput));
        $isActive       = isset($_POST['is_active']) && (string)$_POST['is_active'] === '1' ? 1 : 0;

        $openSemproRaw   = trim((string)($_POST['open_sempro'] ?? $_POST['tanggal_buka_regis_sempro'] ?? ''));
        $closeSemproRaw  = trim((string)($_POST['close_sempro'] ?? $_POST['tanggal_tutup_regis_sempro'] ?? ''));
        $openSkripsiRaw  = trim((string)($_POST['open_skripsi'] ?? $_POST['tanggal_buka_regis_skripsi'] ?? ''));
        $closeSkripsiRaw = trim((string)($_POST['close_skripsi'] ?? $_POST['tanggal_tutup_regis_skripsi'] ?? ''));
        $kuotaBimbinganRaw = trim((string)($_POST['kuota_bimbingan_dosen'] ?? ''));
        $minSemproRaw    = trim((string)($_POST['min_sempro'] ?? $_POST['nilai_minimum_sempro'] ?? ''));
        $minSkripsiRaw   = trim((string)($_POST['min_skripsi'] ?? $_POST['nilai_minimum_skripsi'] ?? ''));
        $rubrikSemproId  = trim((string)($_POST['rubrik_sempro_id'] ?? ''));
        $rubrikSkripsiId = trim((string)($_POST['rubrik_skripsi_id'] ?? ''));

        $errors = [];
        $tahun  = null;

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
        if ($tahun !== null && in_array($semester, $validSemesters, true)) {
            if ($this->model->isDuplicate($tahun, $semester, $excludeId)) {
                $nextTahun = $tahun + 1;
                $errors[] = "Tahun akademik {$tahun}/{$nextTahun} - {$semester} sudah terdaftar.";
            }
        }

        // Helper parse timestamp
        $parseTimestamp = static function (string $raw, string $label, array &$errs): ?string {
            if ($raw === '') {
                return null;
            }
            $ts = strtotime($raw);
            if ($ts === false) {
                $errs[] = "Format tanggal/waktu {$label} tidak valid.";
                return null;
            }
            return date('Y-m-d H:i:s', $ts);
        };

        $openSempro   = $parseTimestamp($openSemproRaw, 'buka pendaftaran sempro', $errors);
        $closeSempro  = $parseTimestamp($closeSemproRaw, 'tutup pendaftaran sempro', $errors);
        $openSkripsi  = $parseTimestamp($openSkripsiRaw, 'buka pendaftaran skripsi', $errors);
        $closeSkripsi = $parseTimestamp($closeSkripsiRaw, 'tutup pendaftaran skripsi', $errors);

        // Validasi rentang tanggal sempro
        if ($openSempro !== null && $closeSempro !== null && strtotime($closeSempro) < strtotime($openSempro)) {
            $errors[] = 'Tanggal tutup pendaftaran sempro tidak boleh lebih awal dari tanggal buka.';
        }

        // Validasi rentang tanggal skripsi
        if ($openSkripsi !== null && $closeSkripsi !== null && strtotime($closeSkripsi) < strtotime($openSkripsi)) {
            $errors[] = 'Tanggal tutup pendaftaran skripsi tidak boleh lebih awal dari tanggal buka.';
        }

        // Validasi kuota_bimbingan_dosen (wajib integer >= 1)
        $kuotaBimbingan = null;
        if ($kuotaBimbinganRaw === '' || filter_var($kuotaBimbinganRaw, FILTER_VALIDATE_INT) === false) {
            $errors[] = 'Kuota bimbingan dosen wajib diisi berupa bilangan bulat.';
        } else {
            $kuotaBimbingan = (int)$kuotaBimbinganRaw;
            if ($kuotaBimbingan < 1) {
                $errors[] = 'Kuota bimbingan dosen minimal 1.';
            }
        }

        // Validasi min_sempro (wajib integer >= 0)
        $minSempro = null;
        if ($minSemproRaw === '') {
            $errors[] = 'Nilai minimum sempro wajib diisi.';
        } elseif (!filter_var($minSemproRaw, FILTER_VALIDATE_INT) && $minSemproRaw !== '0') {
            $errors[] = 'Nilai minimum sempro harus berupa bilangan bulat.';
        } else {
            $minSempro = (int)$minSemproRaw;
            if ($minSempro < 0) {
                $errors[] = 'Nilai minimum sempro tidak boleh bernilai negatif.';
            }
        }

        // Validasi min_skripsi (wajib float 0 - 100)
        $minSkripsi = null;
        if ($minSkripsiRaw === '') {
            $errors[] = 'Nilai minimum skripsi wajib diisi.';
        } elseif (!is_numeric($minSkripsiRaw) || !is_finite((float) $minSkripsiRaw)) {
            $errors[] = 'Nilai minimum skripsi harus berupa angka numerik.';
        } else {
            $minSkripsi = (float)$minSkripsiRaw;
            if ($minSkripsi < 0) {
                $errors[] = 'Nilai minimum skripsi tidak boleh bernilai negatif.';
            } elseif ($minSkripsi > 100) {
                $errors[] = 'Nilai minimum skripsi maksimal bernilai 100.';
            }
        }

        if ($rubrikSemproId !== '' && (!Uuid::isValid($rubrikSemproId) || !$this->model->rubrikExistsWithType($rubrikSemproId, 'sempro'))) {
            $errors[] = 'Rubrik penilaian sempro yang dipilih tidak valid.';
        }

        if ($rubrikSkripsiId !== '' && (!Uuid::isValid($rubrikSkripsiId) || !$this->model->rubrikExistsWithType($rubrikSkripsiId, 'skripsi'))) {
            $errors[] = 'Rubrik penilaian skripsi yang dipilih tidak valid.';
        }

        $data = [
            'tahun'                 => $tahun,
            'semester'              => strtolower($semester),
            'is_active'             => $isActive,
            'open_sempro'           => $openSempro,
            'close_sempro'          => $closeSempro,
            'open_skripsi'          => $openSkripsi,
            'close_skripsi'         => $closeSkripsi,
            'kuota_bimbingan_dosen' => $kuotaBimbingan,
            'min_sempro'            => $minSempro,
            'min_skripsi'           => $minSkripsi,
            'rubrik_sempro_id'      => $rubrikSemproId !== '' ? $rubrikSemproId : null,
            'rubrik_skripsi_id'     => $rubrikSkripsiId !== '' ? $rubrikSkripsiId : null,
        ];

        return [$data, $errors];
    }

    /**
     * Proses Simpan Tahun Akademik Baru (POST)
     */
    public function store(): void
    {
        [$data, $errors] = $this->extractAndValidateInput();

        if (!empty($errors)) {
            Auth::flash('errors', json_encode($errors));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . '/admin/tahun-akademik/create');
            exit;
        }

        try {
            $this->model->create($data);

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
            'isEdit'               => true,
            'id'                   => $id,
            'tahunAkademik'        => $ta,
            'errors'               => $errors,
            'old'                  => $old,
            'rubrikSemproOptions'  => $this->model->getRubrikOptions('sempro'),
            'rubrikSkripsiOptions' => $this->model->getRubrikOptions('skripsi'),
            'currentUser'          => Auth::user(),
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

        [$data, $errors] = $this->extractAndValidateInput($id);

        if (!empty($errors)) {
            Auth::flash('errors', json_encode($errors));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . '/admin/tahun-akademik/' . urlencode($id) . '/edit');
            exit;
        }

        try {
            $this->model->update($id, $data);

            Auth::flash('success', 'Tahun akademik berhasil diperbarui.');
            header('Location: ' . BASE_URL . '/admin/tahun-akademik');
            exit;
        } catch (Throwable $e) {
            error_log('admin/TahunAkademik::update error: ' . $e->getMessage());
            Auth::flash('errors', json_encode(['Gagal memperbarui data. Silakan coba kembali.']));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . '/admin/tahun-akademik/' . urlencode($id) . '/edit');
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

