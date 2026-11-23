<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/AdminTopikDosenModel.php';

use Ramsey\Uuid\Uuid;

class TopikDosen
{
    private AdminTopikDosenModel $model;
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

        $this->model = new AdminTopikDosenModel();
        $this->load  = new Loader();
    }

    /**
     * Halaman Utama: Daftar Topik Dosen
     */
    public function index(): void
    {
        $search          = isset($_GET['q']) ? trim((string)$_GET['q']) : null;
        $dosenId         = isset($_GET['dosen_id']) ? trim((string)$_GET['dosen_id']) : null;
        $tahunAkademikId = isset($_GET['tahun_akademik_id']) ? trim((string)$_GET['tahun_akademik_id']) : null;
        $page            = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $perPage         = isset($_GET['per_page']) ? max(1, min(100, (int)$_GET['per_page'])) : 10;

        $totalData  = $this->model->countAll($search, $dosenId, $tahunAkademikId);
        $totalPages = max(1, (int)ceil($totalData / $perPage));

        if ($page > $totalPages && $totalData > 0) {
            $page = $totalPages;
        }

        $topikList         = $this->model->getPaginated($search, $page, $perPage, $dosenId, $tahunAkademikId);
        $dosenList         = $this->model->getAllDosen();
        $tahunAkademikList = $this->model->getAllTahunAkademik();

        $this->load->view('views/admin/topik-dosen/index.php', [
            'topikList'         => $topikList,
            'dosenList'         => $dosenList,
            'tahunAkademikList' => $tahunAkademikList,
            'search'            => $search,
            'dosenId'           => $dosenId,
            'tahunAkademikId'   => $tahunAkademikId,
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
     * Halaman Detail Topik Dosen
     */
    public function detail(string $id): void
    {
        $topik = $this->model->getById($id);

        if ($topik === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        $this->load->view('views/admin/topik-dosen/detail.php', [
            'topik'       => $topik,
            'currentUser' => Auth::user(),
        ]);
    }

    /**
     * Halaman Form Tambah Topik Dosen
     */
    public function create(): void
    {
        $dosenList         = $this->model->getAllDosen();
        $tahunAkademikList = $this->model->getAllTahunAkademik();

        $errorsJson = Auth::pullFlash('errors');
        $errors     = $errorsJson ? json_decode($errorsJson, true) : [];

        $oldJson = Auth::pullFlash('old');
        $old     = $oldJson ? json_decode($oldJson, true) : [];

        $this->load->view('views/admin/topik-dosen/form.php', [
            'isEdit'            => false,
            'dosenList'         => $dosenList,
            'tahunAkademikList' => $tahunAkademikList,
            'errors'            => $errors,
            'old'               => $old,
            'currentUser'       => Auth::user(),
        ]);
    }

    /**
     * Proses Simpan Topik Dosen Baru (POST)
     */
    public function store(): void
    {
        $dosenId         = trim((string)($_POST['dosen_id'] ?? ''));
        $tahunAkademikId = trim((string)($_POST['tahun_akademik_id'] ?? ''));
        $judul           = trim((string)($_POST['judul'] ?? ''));
        $uraian          = trim((string)($_POST['uraian'] ?? ''));
        $kuotaMinRaw     = trim((string)($_POST['kuota_min'] ?? ''));
        $kuotaMaxRaw     = trim((string)($_POST['kuota_max'] ?? ''));

        $errors = [];

        // Validasi Dosen
        if ($dosenId === '') {
            $errors[] = 'Dosen pembimbing wajib dipilih.';
        } elseif (!Uuid::isValid($dosenId) || !$this->model->isDosenExists($dosenId)) {
            $errors[] = 'Dosen pembimbing yang dipilih tidak valid.';
        }

        // Validasi Tahun Akademik
        if ($tahunAkademikId === '') {
            $errors[] = 'Tahun akademik wajib dipilih.';
        } elseif (!Uuid::isValid($tahunAkademikId) || !$this->model->isTahunAkademikExists($tahunAkademikId)) {
            $errors[] = 'Tahun akademik yang dipilih tidak valid.';
        }

        // Validasi Judul
        if ($judul === '') {
            $errors[] = 'Judul topik wajib diisi.';
        } elseif (mb_strlen($judul) > 255) {
            $errors[] = 'Judul topik maksimal 255 karakter.';
        }

        // Validasi Uraian
        if ($uraian === '') {
            $errors[] = 'Uraian topik wajib diisi.';
        }

        // Validasi Kuota Min
        if ($kuotaMinRaw === '' || !ctype_digit($kuotaMinRaw)) {
            $errors[] = 'Kuota minimal wajib berupa angka bulat positif.';
        } else {
            $kuotaMin = (int)$kuotaMinRaw;
            if ($kuotaMin < 1) {
                $errors[] = 'Kuota minimal harus minimal 1.';
            }
        }

        // Validasi Kuota Max
        if ($kuotaMaxRaw === '' || !ctype_digit($kuotaMaxRaw)) {
            $errors[] = 'Kuota maksimal wajib berupa angka bulat positif.';
        } else {
            $kuotaMax = (int)$kuotaMaxRaw;
            if ($kuotaMax < 1) {
                $errors[] = 'Kuota maksimal harus minimal 1.';
            } elseif (isset($kuotaMin) && $kuotaMax < $kuotaMin) {
                $errors[] = 'Kuota maksimal tidak boleh lebih kecil dari kuota minimal.';
            }
        }

        if (!empty($errors)) {
            Auth::flash('errors', json_encode($errors));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . '/admin/dosen/topik/create');
            exit;
        }

        try {
            $this->model->create([
                'dosen_id'          => $dosenId,
                'tahun_akademik_id' => $tahunAkademikId,
                'judul'             => $judul,
                'uraian'            => $uraian,
                'kuota_min'         => (int)$kuotaMinRaw,
                'kuota_max'         => (int)$kuotaMaxRaw,
            ]);

            Auth::flash('success', 'Topik dosen berhasil ditambahkan.');
            header('Location: ' . BASE_URL . '/admin/dosen/topik');
            exit;
        } catch (Throwable $e) {
            error_log('admin/TopikDosen::store error: ' . $e->getMessage());
            Auth::flash('errors', json_encode(['Gagal menyimpan data. Silakan coba kembali.']));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . '/admin/dosen/topik/create');
            exit;
        }
    }

    /**
     * Halaman Form Edit Topik Dosen
     */
    public function edit(string $id): void
    {
        $topik = $this->model->getById($id);

        if ($topik === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        $dosenList         = $this->model->getAllDosen();
        $tahunAkademikList = $this->model->getAllTahunAkademik();

        $errorsJson = Auth::pullFlash('errors');
        $errors     = $errorsJson ? json_decode($errorsJson, true) : [];

        $oldJson = Auth::pullFlash('old');
        $old     = $oldJson ? json_decode($oldJson, true) : [];

        $this->load->view('views/admin/topik-dosen/form.php', [
            'isEdit'            => true,
            'id'                => $id,
            'topik'             => $topik,
            'dosenList'         => $dosenList,
            'tahunAkademikList' => $tahunAkademikList,
            'errors'            => $errors,
            'old'               => $old,
            'currentUser'       => Auth::user(),
        ]);
    }

    /**
     * Proses Perbarui Topik Dosen (POST)
     */
    public function update(string $id): void
    {
        $topik = $this->model->getById($id);

        if ($topik === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        $dosenId         = trim((string)($_POST['dosen_id'] ?? ''));
        $tahunAkademikId = trim((string)($_POST['tahun_akademik_id'] ?? ''));
        $judul           = trim((string)($_POST['judul'] ?? ''));
        $uraian          = trim((string)($_POST['uraian'] ?? ''));
        $kuotaMinRaw     = trim((string)($_POST['kuota_min'] ?? ''));
        $kuotaMaxRaw     = trim((string)($_POST['kuota_max'] ?? ''));

        $errors = [];

        // Validasi Dosen
        if ($dosenId === '') {
            $errors[] = 'Dosen pembimbing wajib dipilih.';
        } elseif (!Uuid::isValid($dosenId) || !$this->model->isDosenExists($dosenId)) {
            $errors[] = 'Dosen pembimbing yang dipilih tidak valid.';
        }

        // Validasi Tahun Akademik
        if ($tahunAkademikId === '') {
            $errors[] = 'Tahun akademik wajib dipilih.';
        } elseif (!Uuid::isValid($tahunAkademikId) || !$this->model->isTahunAkademikExists($tahunAkademikId)) {
            $errors[] = 'Tahun akademik yang dipilih tidak valid.';
        }

        // Validasi Judul
        if ($judul === '') {
            $errors[] = 'Judul topik wajib diisi.';
        } elseif (mb_strlen($judul) > 255) {
            $errors[] = 'Judul topik maksimal 255 karakter.';
        }

        // Validasi Uraian
        if ($uraian === '') {
            $errors[] = 'Uraian topik wajib diisi.';
        }

        // Validasi Kuota Min
        if ($kuotaMinRaw === '' || !ctype_digit($kuotaMinRaw)) {
            $errors[] = 'Kuota minimal wajib berupa angka bulat positif.';
        } else {
            $kuotaMin = (int)$kuotaMinRaw;
            if ($kuotaMin < 1) {
                $errors[] = 'Kuota minimal harus minimal 1.';
            }
        }

        // Validasi Kuota Max
        if ($kuotaMaxRaw === '' || !ctype_digit($kuotaMaxRaw)) {
            $errors[] = 'Kuota maksimal wajib berupa angka bulat positif.';
        } else {
            $kuotaMax = (int)$kuotaMaxRaw;
            if ($kuotaMax < 1) {
                $errors[] = 'Kuota maksimal harus minimal 1.';
            } elseif (isset($kuotaMin) && $kuotaMax < $kuotaMin) {
                $errors[] = 'Kuota maksimal tidak boleh lebih kecil dari kuota minimal.';
            } elseif (isset($topik['kuota_terisi']) && $kuotaMax < (int)$topik['kuota_terisi']) {
                $errors[] = 'Kuota maksimal tidak boleh lebih kecil dari kuota yang sudah terisi (' . (int)$topik['kuota_terisi'] . ').';
            }
        }

        if (!empty($errors)) {
            Auth::flash('errors', json_encode($errors));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . '/admin/dosen/topik/' . $id . '/edit');
            exit;
        }

        try {
            $this->model->update($id, [
                'dosen_id'          => $dosenId,
                'tahun_akademik_id' => $tahunAkademikId,
                'judul'             => $judul,
                'uraian'            => $uraian,
                'kuota_min'         => (int)$kuotaMinRaw,
                'kuota_max'         => (int)$kuotaMaxRaw,
            ]);

            Auth::flash('success', 'Topik dosen berhasil diperbarui.');
            header('Location: ' . BASE_URL . '/admin/dosen/topik');
            exit;
        } catch (Throwable $e) {
            error_log('admin/TopikDosen::update error: ' . $e->getMessage());
            Auth::flash('errors', json_encode(['Gagal memperbarui data. Silakan coba kembali.']));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . '/admin/dosen/topik/' . $id . '/edit');
            exit;
        }
    }

    /**
     * Proses Hapus Topik Dosen (POST)
     */
    public function delete(string $id): void
    {
        $topik = $this->model->getById($id);

        if ($topik === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        if ($this->model->isReferencedInTugasAkhir($id)) {
            Auth::flash('error', 'Topik dosen tidak dapat dihapus karena sedang digunakan dalam tugas akhir mahasiswa.');
            header('Location: ' . BASE_URL . '/admin/dosen/topik');
            exit;
        }

        try {
            $this->model->delete($id);
            Auth::flash('success', 'Topik dosen berhasil dihapus.');
        } catch (Throwable $e) {
            error_log('admin/TopikDosen::delete error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menghapus data. Silakan coba kembali.');
        }

        header('Location: ' . BASE_URL . '/admin/dosen/topik');
        exit;
    }
}

