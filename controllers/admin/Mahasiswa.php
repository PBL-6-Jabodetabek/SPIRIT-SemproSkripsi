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
     * Halaman Utama: Daftar Akun Mahasiswa dengan filter pencarian, status akun (default aktif), dan program studi.
     *
     * Technical Sketch:
     * - Route: `GET /admin/mahasiswa`
     * - Access Control: Memerlukan sesi login (`Auth::check()`) dengan role `admin`.
     * - Filter & Pagination: Memvalidasi `status` (`aktif` | `nonaktif` | `semua`, default `aktif`), `prodi_id` (UUID v4), `q`, `page`, dan `per_page`, lalu meneruskan ke `MahasiswaModel::countAll()` dan `getPaginated()`.
     *
     * @return void Merender `views/admin/mahasiswa/index.php`.
     */
    public function index(): void
    {
        $search = isset($_GET['q']) ? trim((string)$_GET['q']) : null;
        $rawStatus = isset($_GET['status']) ? strtolower(trim((string)$_GET['status'])) : 'aktif';
        $status = in_array($rawStatus, ['aktif', 'nonaktif', 'semua'], true) ? $rawStatus : 'aktif';
        $rawProdiId = isset($_GET['prodi_id']) ? trim((string)$_GET['prodi_id']) : '';
        $prodiId = ($rawProdiId !== '' && \Ramsey\Uuid\Uuid::isValid($rawProdiId)) ? $rawProdiId : null;
        $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $perPage = isset($_GET['per_page']) ? max(1, min(100, (int)$_GET['per_page'])) : 10;

        $totalData = $this->model->countAll($search, $status, $prodiId);
        $totalPages = max(1, (int)ceil($totalData / $perPage));

        if ($page > $totalPages && $totalData > 0) {
            $page = $totalPages;
        }

        $mahasiswaList = $this->model->getPaginated($search, $page, $perPage, $status, $prodiId);
        $prodiList = $this->model->getAllProdi();
        $success = Auth::pullFlash('success');
        $successDelete = Auth::pullFlash('success_delete');

        $this->load->view('views/admin/mahasiswa/index.php', [
            'mahasiswaList' => $mahasiswaList,
            'prodiList'     => $prodiList,
            'search'        => $search,
            'status'        => $status,
            'prodiId'       => $prodiId,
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
            $this->flashSafeOldInput();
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
            $this->flashSafeOldInput();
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
            $this->flashSafeOldInput();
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
            $this->flashSafeOldInput();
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

    /**
     * Impor Akun Mahasiswa dari File CSV (POST) tanpa menyimpan file ke server/storage.
     */
    public function importCsv(): void
    {
        $expectedHeader = [
            'NIM',
            'NAMA_LENGKAP',
            'KODE_PRODI',
            'EMAIL',
            'ALAMAT',
            'NO_TELP',
            'NAMA_WALI',
            'NO_TELP_ORTU',
            'PASSWORD',
        ];

        if (!isset($_FILES['csv_file']) || !is_array($_FILES['csv_file'])) {
            Auth::flash('errors', json_encode(['File CSV wajib diunggah.']));
            header('Location: ' . BASE_URL . '/admin/mahasiswa/create');
            exit;
        }

        $file = $_FILES['csv_file'];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            Auth::flash('errors', json_encode(['Gagal mengunggah file CSV. Pastikan file dipilih dengan benar.']));
            header('Location: ' . BASE_URL . '/admin/mahasiswa/create');
            exit;
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        $originalName = (string) ($file['name'] ?? '');
        $fileSize = (int) ($file['size'] ?? 0);

        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            Auth::flash('errors', json_encode(['File unggahan tidak valid.']));
            header('Location: ' . BASE_URL . '/admin/mahasiswa/create');
            exit;
        }

        if (strtolower(pathinfo($originalName, PATHINFO_EXTENSION)) !== 'csv') {
            Auth::flash('errors', json_encode(['Format file harus berupa .csv.']));
            header('Location: ' . BASE_URL . '/admin/mahasiswa/create');
            exit;
        }

        if ($fileSize <= 0 || $fileSize > 5 * 1024 * 1024) {
            Auth::flash('errors', json_encode(['Ukuran file CSV harus lebih dari 0 byte dan maksimal 5 MB.']));
            header('Location: ' . BASE_URL . '/admin/mahasiswa/create');
            exit;
        }

        $handle = fopen($tmpPath, 'rb');
        if ($handle === false) {
            Auth::flash('errors', json_encode(['File CSV tidak dapat dibaca.']));
            header('Location: ' . BASE_URL . '/admin/mahasiswa/create');
            exit;
        }

        $rowsToInsert = [];
        $errors = [];

        try {
            $firstLine = fgets($handle);
            if ($firstLine === false) {
                Auth::flash('errors', json_encode(['File CSV kosong.']));
                header('Location: ' . BASE_URL . '/admin/mahasiswa/create');
                exit;
            }
            $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);
            $delimiter = (substr_count($firstLine, ';') >= 8 && substr_count($firstLine, ',') < 8) ? ';' : ',';
            rewind($handle);

            $header = fgetcsv($handle, 0, $delimiter, '"', '');
            if ($header === false) {
                Auth::flash('errors', json_encode(['Header CSV tidak ditemukan.']));
                header('Location: ' . BASE_URL . '/admin/mahasiswa/create');
                exit;
            }

            if (isset($header[0])) {
                $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
            }
            $normalizedHeader = array_map(static fn ($col): string => trim((string) $col), $header);

            if ($normalizedHeader !== $expectedHeader) {
                Auth::flash('errors', json_encode(['Header CSV mahasiswa tidak sesuai. Format wajib: ' . implode(',', $expectedHeader)]));
                header('Location: ' . BASE_URL . '/admin/mahasiswa/create');
                exit;
            }

            $prodiMap = $this->model->getProdiMapByKode();
            $seenEmails = [];
            $seenNims = [];
            $lineNumber = 1;

            while (($rawRow = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
                $lineNumber++;

                $isEmptyRow = true;
                foreach ($rawRow as $cell) {
                    if (trim((string) $cell) !== '') {
                        $isEmptyRow = false;
                        break;
                    }
                }
                if ($isEmptyRow) {
                    continue;
                }

                if (count($rawRow) !== count($expectedHeader)) {
                    $errors[] = "Baris {$lineNumber}: Jumlah kolom tidak sesuai (harus " . count($expectedHeader) . ' kolom).';
                    continue;
                }

                $nim         = trim((string) $rawRow[0]);
                $namaLengkap = trim((string) $rawRow[1]);
                $kodeProdi   = strtoupper(trim((string) $rawRow[2]));
                $email       = strtolower(trim((string) $rawRow[3]));
                $alamat      = trim((string) $rawRow[4]);
                $noTelp      = trim((string) $rawRow[5]);
                $namaWali    = trim((string) $rawRow[6]);
                $noTelpOrtu  = trim((string) $rawRow[7]);
                $password    = (string) $rawRow[8];

                $rowErrors = [];

                if ($nim === '') {
                    $rowErrors[] = 'NIM wajib diisi';
                } elseif (mb_strlen($nim, 'UTF-8') > 20) {
                    $rowErrors[] = 'NIM maksimal 20 karakter';
                } else {
                    $nimKey = strtolower($nim);
                    if (isset($seenNims[$nimKey])) {
                        $rowErrors[] = "NIM {$nim} duplikat di dalam CSV";
                    } elseif ($this->model->isNimExists($nim)) {
                        $rowErrors[] = "NIM {$nim} sudah terdaftar";
                    }
                }

                if ($namaLengkap === '') {
                    $rowErrors[] = 'NAMA_LENGKAP wajib diisi';
                } elseif (mb_strlen($namaLengkap, 'UTF-8') > 150) {
                    $rowErrors[] = 'NAMA_LENGKAP maksimal 150 karakter';
                }

                if ($kodeProdi === '') {
                    $rowErrors[] = 'KODE_PRODI wajib diisi';
                } elseif (!isset($prodiMap[$kodeProdi])) {
                    $rowErrors[] = "KODE_PRODI '{$kodeProdi}' tidak ditemukan";
                }

                if ($email === '') {
                    $rowErrors[] = 'EMAIL wajib diisi';
                } elseif (mb_strlen($email, 'UTF-8') > 255) {
                    $rowErrors[] = 'EMAIL maksimal 255 karakter';
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $rowErrors[] = "Format EMAIL '{$email}' tidak valid";
                } elseif (isset($seenEmails[$email])) {
                    $rowErrors[] = "EMAIL {$email} duplikat di dalam CSV";
                } elseif ($this->model->isEmailExists($email)) {
                    $rowErrors[] = "EMAIL {$email} sudah terdaftar";
                }

                if ($noTelp !== '' && mb_strlen($noTelp, 'UTF-8') > 20) {
                    $rowErrors[] = 'NO_TELP maksimal 20 karakter';
                }

                if ($namaWali === '') {
                    $rowErrors[] = 'NAMA_WALI wajib diisi';
                } elseif (mb_strlen($namaWali, 'UTF-8') > 150) {
                    $rowErrors[] = 'NAMA_WALI maksimal 150 karakter';
                }

                if ($noTelpOrtu === '') {
                    $rowErrors[] = 'NO_TELP_ORTU wajib diisi';
                } elseif (mb_strlen($noTelpOrtu, 'UTF-8') > 20) {
                    $rowErrors[] = 'NO_TELP_ORTU maksimal 20 karakter';
                }

                if ($password === '') {
                    $rowErrors[] = 'PASSWORD wajib diisi';
                } elseif (strlen($password) < 8) {
                    $rowErrors[] = 'PASSWORD minimal 8 karakter';
                }

                if (!empty($rowErrors)) {
                    $errors[] = "Baris {$lineNumber}: " . implode(', ', $rowErrors) . '.';
                    continue;
                }

                $seenNims[strtolower($nim)] = true;
                $seenEmails[$email] = true;

                $rowsToInsert[] = [
                    'nim'          => $nim,
                    'nama_lengkap' => $namaLengkap,
                    'prodi_id'     => $prodiMap[$kodeProdi],
                    'email'        => $email,
                    'alamat'       => $alamat !== '' ? $alamat : null,
                    'no_telp'      => $noTelp !== '' ? $noTelp : null,
                    'nama_ortu'    => $namaWali,
                    'no_telp_ortu' => $noTelpOrtu,
                    'password'     => $password,
                ];
            }
        } finally {
            fclose($handle);
        }

        if (!empty($errors)) {
            $preview = array_slice($errors, 0, 10);
            if (count($errors) > 10) {
                $preview[] = '... dan ' . (count($errors) - 10) . ' kesalahan lainnya.';
            }
            Auth::flash('errors', json_encode($preview));
            header('Location: ' . BASE_URL . '/admin/mahasiswa/create');
            exit;
        }

        if (empty($rowsToInsert)) {
            Auth::flash('errors', json_encode(['File CSV tidak berisi data mahasiswa untuk diimpor.']));
            header('Location: ' . BASE_URL . '/admin/mahasiswa/create');
            exit;
        }

        try {
            if (function_exists('set_time_limit')) {
                @set_time_limit(0);
            }
            $inserted = $this->model->importBatch($rowsToInsert);
            Auth::flash('success', 'Berhasil mengimpor ' . $inserted . ' akun mahasiswa dari file CSV.');
            header('Location: ' . BASE_URL . '/admin/mahasiswa');
            exit;
        } catch (Throwable $e) {
            error_log('admin/Mahasiswa::importCsv error: ' . $e->getMessage());
            Auth::flash('errors', json_encode(['Gagal mengimpor data mahasiswa. Pastikan seluruh data unik dan sesuai ketentuan.']));
            header('Location: ' . BASE_URL . '/admin/mahasiswa/create');
            exit;
        }
    }

    private function flashSafeOldInput(): void
    {
        $oldSafe = $_POST;
        unset($oldSafe['password'], $oldSafe['password_confirmation'], $oldSafe['current_password']);
        Auth::flash('old', json_encode($oldSafe));
    }
}
