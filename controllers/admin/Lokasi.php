<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/AdminLokasiModel.php';

class Lokasi
{
    private AdminLokasiModel $model;
    private Loader $load;

    public function __construct()
    {
        Auth::startSession();

        // Ketentuan: Hanya admin yang dapat mengakses fitur ini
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

        $this->model = new AdminLokasiModel();
        $this->load  = new Loader();
    }

    /**
     * Memproses input form dan memvalidasinya.
     * Mengembalikan [array $data, array $errors].
     */
    private function extractAndValidateInput(?int $excludeId = null): array
    {
        // Support direct field names (gedung, ruangan) or fallback from mock (nama_lokasi)
        $gedungRaw = trim((string)($_POST['gedung'] ?? ''));
        $ruanganRaw = trim((string)($_POST['ruangan'] ?? ''));

        if ($gedungRaw === '' && $ruanganRaw === '' && !empty($_POST['nama_lokasi'])) {
            $namaLokasi = trim((string)$_POST['nama_lokasi']);
            if (str_contains($namaLokasi, ' - ')) {
                $parts = explode(' - ', $namaLokasi, 2);
                $gedungRaw = trim($parts[0]);
                $ruanganRaw = trim($parts[1]);
            } else {
                $gedungRaw = $namaLokasi;
                $ruanganRaw = $namaLokasi;
            }
        }

        // Support jenis_pelaksanaan or fallback tipe (online/offline)
        $jenisRaw = strtolower(trim((string)($_POST['jenis_pelaksanaan'] ?? $_POST['tipe'] ?? '')));
        if ($jenisRaw === 'online') {
            $jenisPelaksanaan = 'daring';
        } elseif ($jenisRaw === 'offline') {
            $jenisPelaksanaan = 'luring';
        } else {
            $jenisPelaksanaan = $jenisRaw;
        }

        // Support link or fallback keterangan
        $linkRaw = trim((string)($_POST['link'] ?? $_POST['keterangan'] ?? ''));

        $errors = [];

        // Validasi Gedung
        if ($gedungRaw === '') {
            $errors[] = 'Gedung wajib diisi.';
        } elseif (mb_strlen($gedungRaw) > 50) {
            $errors[] = 'Gedung maksimal 50 karakter.';
        }

        // Validasi Ruangan
        if ($ruanganRaw === '') {
            $errors[] = 'Ruangan wajib diisi.';
        } elseif (mb_strlen($ruanganRaw) > 50) {
            $errors[] = 'Ruangan maksimal 50 karakter.';
        }

        // Validasi Jenis Pelaksanaan
        $validJenis = ['daring', 'luring'];
        if ($jenisPelaksanaan === '' || !in_array($jenisPelaksanaan, $validJenis, true)) {
            $errors[] = 'Jenis pelaksanaan wajib dipilih antara Daring atau Luring.';
        }

        // Validasi Link jika Daring
        if ($jenisPelaksanaan === 'daring' && $linkRaw === '') {
            $errors[] = 'Link rapat online wajib diisi jika jenis pelaksanaan adalah Daring.';
        }

        if ($linkRaw !== '') {
            $scheme = strtolower((string) parse_url($linkRaw, PHP_URL_SCHEME));
            $hasScheme = $scheme !== '';
            $urlForHost = $hasScheme ? $linkRaw : ('https://' . ltrim($linkRaw, '/'));
            $host = strtolower((string) parse_url($urlForHost, PHP_URL_HOST));
            $allowedDomains = ['zoom.us', 'meet.google.com', 'teams.microsoft.com'];
            $isAllowedHost = false;
            foreach ($allowedDomains as $domain) {
                if ($host === $domain || str_ends_with($host, '.' . $domain)) {
                    $isAllowedHost = true;
                    break;
                }
            }
            if ($hasScheme) {
                $isValidHttpUrl = filter_var($linkRaw, FILTER_VALIDATE_URL) !== false && in_array($scheme, ['http', 'https'], true);
                if (!$isValidHttpUrl) {
                    $errors[] = 'Format link tidak valid. Hanya URL http/https yang diperbolehkan (misal: https://meet.google.com/xyz).';
                }
            } else {
                // Tanpa skema: hanya izinkan domain rapat yang dikenal (bukan lookalike)
                if (!$isAllowedHost || filter_var($urlForHost, FILTER_VALIDATE_URL) === false) {
                    $errors[] = 'Format link tidak valid. Hanya URL http/https yang diperbolehkan (misal: https://meet.google.com/xyz).';
                }
            }
        }

        // Cek duplikasi gedung & ruangan
        if (empty($errors)) {
            if ($this->model->isDuplicate($gedungRaw, $ruanganRaw, $excludeId)) {
                $errors[] = "Lokasi dengan Gedung \"{$gedungRaw}\" dan Ruangan \"{$ruanganRaw}\" sudah terdaftar.";
            }
        }

        $data = [
            'gedung'            => $gedungRaw,
            'ruangan'           => $ruanganRaw,
            'jenis_pelaksanaan' => $jenisPelaksanaan,
            'link'              => $linkRaw !== '' ? $linkRaw : null,
        ];

        return [$data, $errors];
    }

    /**
     * Halaman Utama: Daftar Lokasi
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

        $lokasiList = $this->model->getPaginated($search, $page, $perPage);

        $this->load->view('views/admin/lokasi/index.php', [
            'lokasiList'  => $lokasiList,
            'search'      => $search,
            'page'        => $page,
            'currentPage' => $page,
            'perPage'     => $perPage,
            'totalData'   => $totalData,
            'totalPages'  => $totalPages,
            'currentUser' => Auth::user(),
            'success'     => Auth::pullFlash('success'),
            'error'       => Auth::pullFlash('error'),
        ]);
    }

    /**
     * Halaman Detail Lokasi
     */
    public function detail(string $id): void
    {
        $intId = (int)$id;
        if ($intId <= 0) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        $lokasi = $this->model->getById($intId);
        if ($lokasi === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        $isReferenced = $this->model->isReferenced($intId);

        $this->load->view('views/admin/lokasi/detail.php', [
            'lokasi'       => $lokasi,
            'id'           => $intId,
            'isReferenced' => $isReferenced,
            'currentUser'  => Auth::user(),
            'success'      => Auth::pullFlash('success'),
            'error'        => Auth::pullFlash('error'),
        ]);
    }

    /**
     * Halaman Form Tambah Lokasi
     */
    public function create(): void
    {
        $errorsJson = Auth::pullFlash('errors');
        $errors     = $errorsJson ? json_decode($errorsJson, true) : [];

        $oldJson = Auth::pullFlash('old');
        $old     = $oldJson ? json_decode($oldJson, true) : [];

        $this->load->view('views/admin/lokasi/form.php', [
            'isEdit'      => false,
            'lokasi'      => [],
            'errors'      => $errors,
            'old'         => $old,
            'currentUser' => Auth::user(),
        ]);
    }

    /**
     * Proses Simpan Lokasi Baru (POST)
     */
    public function store(): void
    {
        [$data, $errors] = $this->extractAndValidateInput();

        if (!empty($errors)) {
            Auth::flash('errors', json_encode($errors));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . '/admin/lokasi/create');
            exit;
        }

        try {
            $this->model->create($data);

            Auth::flash('success', 'Lokasi berhasil ditambahkan.');
            header('Location: ' . BASE_URL . '/admin/lokasi');
            exit;
        } catch (\Throwable $e) {
            error_log('admin/Lokasi::store error: ' . $e->getMessage());
            Auth::flash('errors', json_encode(['Gagal menyimpan data lokasi. Silakan coba kembali.']));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . '/admin/lokasi/create');
            exit;
        }
    }

    /**
     * Halaman Form Edit Lokasi
     */
    public function edit(string $id): void
    {
        $intId = (int)$id;
        if ($intId <= 0) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        $lokasi = $this->model->getById($intId);
        if ($lokasi === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        $errorsJson = Auth::pullFlash('errors');
        $errors     = $errorsJson ? json_decode($errorsJson, true) : [];

        $oldJson = Auth::pullFlash('old');
        $old     = $oldJson ? json_decode($oldJson, true) : [];

        $this->load->view('views/admin/lokasi/form.php', [
            'isEdit'      => true,
            'id'          => $intId,
            'lokasi'      => $lokasi,
            'errors'      => $errors,
            'old'         => $old,
            'currentUser' => Auth::user(),
        ]);
    }

    /**
     * Proses Perbarui Lokasi (POST)
     */
    public function update(string $id): void
    {
        $intId = (int)$id;
        if ($intId <= 0) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        $lokasi = $this->model->getById($intId);
        if ($lokasi === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        [$data, $errors] = $this->extractAndValidateInput($intId);

        if (!empty($errors)) {
            Auth::flash('errors', json_encode($errors));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . '/admin/lokasi/' . $intId . '/edit');
            exit;
        }

        try {
            $this->model->update($intId, $data);

            Auth::flash('success', 'Lokasi berhasil diperbarui.');
            header('Location: ' . BASE_URL . '/admin/lokasi');
            exit;
        } catch (\Throwable $e) {
            error_log('admin/Lokasi::update error: ' . $e->getMessage());
            Auth::flash('errors', json_encode(['Gagal memperbarui data lokasi. Silakan coba kembali.']));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . '/admin/lokasi/' . $intId . '/edit');
            exit;
        }
    }

    /**
     * Proses Hapus Lokasi (POST)
     */
    public function delete(string $id): void
    {
        $intId = (int)$id;
        if ($intId <= 0) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        $lokasi = $this->model->getById($intId);
        if ($lokasi === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        if ($this->model->isReferenced($intId)) {
            Auth::flash('error', 'Lokasi tidak dapat dihapus karena masih digunakan dalam jadwal seminar atau sidang.');
            header('Location: ' . BASE_URL . '/admin/lokasi');
            exit;
        }

        try {
            $this->model->delete($intId);
            Auth::flash('success', 'Lokasi berhasil dihapus.');
        } catch (\Throwable $e) {
            error_log('admin/Lokasi::delete error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menghapus data lokasi. Silakan coba kembali.');
        }

        header('Location: ' . BASE_URL . '/admin/lokasi');
        exit;
    }
}
