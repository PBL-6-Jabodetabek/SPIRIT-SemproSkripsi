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

    /**
     * Impor Akun Dosen dari File CSV (POST) tanpa menyimpan file ke server/storage.
     */
    public function importCsv(): void
    {
        $expectedHeader = [
            'NIP',
            'NIDN',
            'GELAR_DEPAN',
            'NAMA_LENGKAP',
            'GELAR_BELAKANG',
            'KODE_PRODI',
            'EMAIL',
            'PEMINATAN',
            'PASSWORD',
        ];

        if (!isset($_FILES['csv_file']) || !is_array($_FILES['csv_file'])) {
            Auth::flash('errors', json_encode(['File CSV wajib diunggah.']));
            header('Location: ' . BASE_URL . '/admin/dosen/create');
            exit;
        }

        $file = $_FILES['csv_file'];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            Auth::flash('errors', json_encode(['Gagal mengunggah file CSV. Pastikan file dipilih dengan benar.']));
            header('Location: ' . BASE_URL . '/admin/dosen/create');
            exit;
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        $originalName = (string) ($file['name'] ?? '');
        $fileSize = (int) ($file['size'] ?? 0);

        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            Auth::flash('errors', json_encode(['File unggahan tidak valid.']));
            header('Location: ' . BASE_URL . '/admin/dosen/create');
            exit;
        }

        if (strtolower(pathinfo($originalName, PATHINFO_EXTENSION)) !== 'csv') {
            Auth::flash('errors', json_encode(['Format file harus berupa .csv.']));
            header('Location: ' . BASE_URL . '/admin/dosen/create');
            exit;
        }

        if ($fileSize <= 0 || $fileSize > 5 * 1024 * 1024) {
            Auth::flash('errors', json_encode(['Ukuran file CSV harus lebih dari 0 byte dan maksimal 5 MB.']));
            header('Location: ' . BASE_URL . '/admin/dosen/create');
            exit;
        }

        $handle = fopen($tmpPath, 'rb');
        if ($handle === false) {
            Auth::flash('errors', json_encode(['File CSV tidak dapat dibaca.']));
            header('Location: ' . BASE_URL . '/admin/dosen/create');
            exit;
        }

        $rowsToInsert = [];
        $errors = [];

        try {
            $firstLine = fgets($handle);
            if ($firstLine === false) {
                Auth::flash('errors', json_encode(['File CSV kosong.']));
                header('Location: ' . BASE_URL . '/admin/dosen/create');
                exit;
            }
            $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);
            $delimiter = (substr_count($firstLine, ';') >= 8 && substr_count($firstLine, ',') < 8) ? ';' : ',';
            rewind($handle);

            $header = fgetcsv($handle, 0, $delimiter, '"', '');
            if ($header === false) {
                Auth::flash('errors', json_encode(['Header CSV tidak ditemukan.']));
                header('Location: ' . BASE_URL . '/admin/dosen/create');
                exit;
            }

            if (isset($header[0])) {
                $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
            }
            $normalizedHeader = array_map(static fn ($col): string => trim((string) $col), $header);

            if ($normalizedHeader !== $expectedHeader) {
                Auth::flash('errors', json_encode(['Header CSV dosen tidak sesuai. Format wajib: ' . implode(',', $expectedHeader)]));
                header('Location: ' . BASE_URL . '/admin/dosen/create');
                exit;
            }

            $prodiMap = $this->model->getProdiMapByKode();
            $seenEmails = [];
            $seenNips = [];
            $seenNidns = [];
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

                $nip           = trim((string) $rawRow[0]);
                $nidn          = trim((string) $rawRow[1]);
                $gelarDepan    = trim((string) $rawRow[2]);
                $namaLengkap   = trim((string) $rawRow[3]);
                $gelarBelakang = trim((string) $rawRow[4]);
                $kodeProdi     = strtoupper(trim((string) $rawRow[5]));
                $email         = strtolower(trim((string) $rawRow[6]));
                $peminatan     = trim((string) $rawRow[7]);
                $password      = (string) $rawRow[8];

                $rowErrors = [];

                if ($nip === '') {
                    $rowErrors[] = 'NIP wajib diisi';
                } elseif (mb_strlen($nip, 'UTF-8') > 20) {
                    $rowErrors[] = 'NIP maksimal 20 karakter';
                } elseif (isset($seenNips[$nip])) {
                    $rowErrors[] = "NIP {$nip} duplikat di dalam CSV";
                } elseif ($this->model->isNipExists($nip)) {
                    $rowErrors[] = "NIP {$nip} sudah terdaftar";
                }

                if ($nidn === '') {
                    $rowErrors[] = 'NIDN wajib diisi';
                } elseif (mb_strlen($nidn, 'UTF-8') > 20) {
                    $rowErrors[] = 'NIDN maksimal 20 karakter';
                } elseif (isset($seenNidns[$nidn])) {
                    $rowErrors[] = "NIDN {$nidn} duplikat di dalam CSV";
                } elseif ($this->model->isNidnExists($nidn)) {
                    $rowErrors[] = "NIDN {$nidn} sudah terdaftar";
                }

                if ($gelarDepan !== '' && mb_strlen($gelarDepan, 'UTF-8') > 50) {
                    $rowErrors[] = 'GELAR_DEPAN maksimal 50 karakter';
                }

                if ($namaLengkap === '') {
                    $rowErrors[] = 'NAMA_LENGKAP wajib diisi';
                } elseif (mb_strlen($namaLengkap, 'UTF-8') > 150) {
                    $rowErrors[] = 'NAMA_LENGKAP maksimal 150 karakter';
                }

                if ($gelarBelakang !== '' && mb_strlen($gelarBelakang, 'UTF-8') > 50) {
                    $rowErrors[] = 'GELAR_BELAKANG maksimal 50 karakter';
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

                if ($password === '') {
                    $rowErrors[] = 'PASSWORD wajib diisi';
                } elseif (strlen($password) < 8) {
                    $rowErrors[] = 'PASSWORD minimal 8 karakter';
                }

                if (!empty($rowErrors)) {
                    $errors[] = "Baris {$lineNumber}: " . implode(', ', $rowErrors) . '.';
                    continue;
                }

                $seenNips[$nip] = true;
                $seenNidns[$nidn] = true;
                $seenEmails[$email] = true;

                $rowsToInsert[] = [
                    'nip'            => $nip,
                    'nidn'           => $nidn,
                    'gelar_depan'    => $gelarDepan !== '' ? $gelarDepan : null,
                    'nama_lengkap'   => $namaLengkap,
                    'gelar_belakang' => $gelarBelakang !== '' ? $gelarBelakang : null,
                    'prodi_id'       => $prodiMap[$kodeProdi],
                    'email'          => $email,
                    'peminatan'      => $peminatan !== '' ? $peminatan : null,
                    'password'       => $password,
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
            header('Location: ' . BASE_URL . '/admin/dosen/create');
            exit;
        }

        if (empty($rowsToInsert)) {
            Auth::flash('errors', json_encode(['File CSV tidak berisi data dosen untuk diimpor.']));
            header('Location: ' . BASE_URL . '/admin/dosen/create');
            exit;
        }

        try {
            if (function_exists('set_time_limit')) {
                @set_time_limit(0);
            }
            $inserted = $this->model->importBatch($rowsToInsert);
            Auth::flash('success', 'Berhasil mengimpor ' . $inserted . ' akun dosen dari file CSV.');
            header('Location: ' . BASE_URL . '/admin/dosen');
            exit;
        } catch (Throwable $e) {
            error_log('admin/Dosen::importCsv error: ' . $e->getMessage());
            Auth::flash('errors', json_encode(['Gagal mengimpor data dosen. Pastikan seluruh data unik dan sesuai ketentuan.']));
            header('Location: ' . BASE_URL . '/admin/dosen/create');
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
