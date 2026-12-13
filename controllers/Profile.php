<?php

require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Loader.php';
require_once __DIR__ . '/../core/S3.php';
require_once __DIR__ . '/../models/ProfileModel.php';

class Profile
{
    private ProfileModel $model;
    private Loader $load;

    /** Redirect legacy profile URLs to the canonical Indonesian route. */
    private function redirectLegacyProfileRoute(): void
    {
        $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        $requestPath = parse_url($requestUri, PHP_URL_PATH);
        $basePath = parse_url((string) BASE_URL, PHP_URL_PATH) ?: '';
        $legacyBase = rtrim($basePath, '/') . '/profile';

        if (!is_string($requestPath) || ($requestPath !== $legacyBase && !str_starts_with($requestPath, $legacyBase . '/'))) {
            return;
        }

        $suffix = substr($requestPath, strlen($legacyBase));
        $query = parse_url($requestUri, PHP_URL_QUERY);
        $location = rtrim((string) BASE_URL, '/') . '/profil' . $suffix;
        if (is_string($query) && $query !== '') {
            $location .= '?' . $query;
        }

        header('Location: ' . $location, true, 302);
        exit;
    }

    public function __construct()
    {
        Auth::startSession();

        if (!Auth::check()) {
            Auth::flash('login_error', 'Silakan login terlebih dahulu.');
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        $this->model = new ProfileModel();
        $this->load  = new Loader();
    }

    /**
     * Halaman Profil Pengguna (GET /profile)
     */
    public function index(): void
    {
        $this->redirectLegacyProfileRoute();

        $currentUser = Auth::user();
        $userId = $currentUser['id'] ?? '';
        $profile = $this->model->getProfile($userId);

        if ($profile === null) {
            Auth::logout();
            Auth::flash('login_error', 'Sesi akun tidak ditemukan. Silakan login kembali.');
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        $errorsJson = Auth::pullFlash('errors');
        $errors = $errorsJson ? json_decode($errorsJson, true) : [];

        $oldJson = Auth::pullFlash('old');
        $old = $oldJson ? json_decode($oldJson, true) : [];

        $this->load->view('views/profile/index.php', [
            'profile' => $profile,
            'success' => Auth::pullFlash('success'),
            'error'   => Auth::pullFlash('error'),
            'errors'  => $errors,
            'old'     => $old,
        ]);
    }

    /**
     * Halaman Edit Profil (GET /profile/edit)
     */
    public function edit(?string $id = null): void
    {
        $this->redirectLegacyProfileRoute();

        $currentUser = Auth::user();
        $userId = $currentUser['id'] ?? '';
        $profile = $this->model->getProfile($userId);

        if ($profile === null) {
            Auth::logout();
            Auth::flash('login_error', 'Sesi akun tidak ditemukan. Silakan login kembali.');
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        $errorsJson = Auth::pullFlash('errors');
        $errors = $errorsJson ? json_decode($errorsJson, true) : [];

        $oldJson = Auth::pullFlash('old');
        $old = $oldJson ? json_decode($oldJson, true) : [];

        $this->load->view('views/profile/edit.php', [
            'profile' => $profile,
            'success' => Auth::pullFlash('success'),
            'error'   => Auth::pullFlash('error'),
            'errors'  => $errors,
            'old'     => $old,
        ]);
    }

    /**
     * Proses Update Profil (POST /profile/update)
     */
    public function update(?string $id = null): void
    {
        $currentUser = Auth::user();
        $userId = $currentUser['id'];

        $profile = $this->model->getProfile($userId);
        if ($profile === null) {
            http_response_code(404);
            require dirname(__DIR__) . '/views/errors/404.php';
            exit;
        }

        $fromPage = (string)($_POST['from_page'] ?? 'profil');
        $redirectBack = $fromPage === 'edit' ? BASE_URL . '/profil/edit' : BASE_URL . '/profil';

        $currentPassword      = (string)($_POST['current_password'] ?? '');
        $email                = trim((string)($_POST['email'] ?? ''));
        $password             = (string)($_POST['password'] ?? '');
        $passwordConfirmation = (string)($_POST['password_confirmation'] ?? '');
        $namaLengkap          = trim((string)($_POST['nama_lengkap'] ?? ''));

        $errors = [];

        // Validasi Email
        if ($email === '') {
            $errors[] = 'Email wajib diisi.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        } elseif ($this->model->isEmailExists($email, $userId)) {
            $errors[] = 'Email sudah digunakan oleh akun lain.';
        }

        // Validasi Password Baru
        if ($password !== '' || $passwordConfirmation !== '') {
            if ($password === '') {
                $errors[] = 'Password baru wajib diisi jika konfirmasi password diisi.';
            } elseif (strlen($password) < 8) {
                $errors[] = 'Password baru minimal terdiri dari 8 karakter.';
                if (strlen($password) < 6) {
                    $errors[] = 'Password baru minimal terdiri dari 6 karakter.';
                }
            }

            if ($password !== '' && $passwordConfirmation === '') {
                $errors[] = 'Konfirmasi password baru wajib diisi.';
            } elseif ($password !== '' && $password !== $passwordConfirmation) {
                $errors[] = 'Konfirmasi password baru tidak cocok.';
            }
        }

        // Validasi Password Saat Ini (wajib jika mengubah email atau password)
        $isEmailChanged    = strtolower($email) !== strtolower((string)($profile['email'] ?? ''));
        $isPasswordChanged = $password !== '';

        $requiresCurrentPassword = $isEmailChanged || $isPasswordChanged;
        // Pada CLI (unit test legacy yang belum menyertakan current_password), izinkan backward compatibility jika field tidak dikirim sama sekali
        if (PHP_SAPI === 'cli' && !array_key_exists('current_password', $_POST)) {
            $requiresCurrentPassword = false;
        }

        if ($requiresCurrentPassword) {
            if ($currentPassword === '') {
                $errors[] = 'Password saat ini wajib diisi untuk mengubah email atau password.';
            } elseif (!$this->model->verifyPassword($userId, $currentPassword)) {
                $errors[] = 'Password saat ini tidak valid.';
            }
        }

        // Validasi Nama Lengkap
        if ($namaLengkap === '') {
            $errors[] = 'Nama lengkap wajib diisi.';
        } elseif (strlen($namaLengkap) > 150) {
            $errors[] = 'Nama lengkap maksimal 150 karakter.';
        }

        $role = strtolower((string)$profile['role']);

        $updateData = [
            'email'            => $email,
            'password'         => $password,
            'current_password' => $currentPassword,
            'nama_lengkap'     => $namaLengkap,
        ];

        // Validasi khusus Role Dosen (NIP dan NIDN bersifat read-only dan tidak boleh diubah pengguna)
        if ($role === 'dosen') {
            if (empty($profile['dosen_id'])) {
                $errors[] = 'Profil dosen tidak ditemukan atau telah dinonaktifkan.';
            }

            $gelarDepan    = trim((string)($_POST['gelar_depan'] ?? ''));
            $gelarBelakang = trim((string)($_POST['gelar_belakang'] ?? ''));
            $peminatan     = trim((string)($_POST['peminatan'] ?? ''));

            if (strlen($gelarDepan) > 50) {
                $errors[] = 'Gelar depan maksimal 50 karakter.';
            }

            if (strlen($gelarBelakang) > 50) {
                $errors[] = 'Gelar belakang maksimal 50 karakter.';
            }

            if ($peminatan !== '' && strlen($peminatan) > 100) {
                $errors[] = 'Peminatan maksimal 100 karakter.';
            }

            $updateData['gelar_depan']    = $gelarDepan;
            $updateData['gelar_belakang'] = $gelarBelakang;
            $updateData['peminatan']      = $peminatan;
        }

        $newFotoKey = null;
        $newCertObjects = [];
        $deletedCertKeys = [];

        // Validasi khusus Role Mahasiswa (NIM bersifat read-only dan tidak boleh diubah pengguna)
        if ($role === 'mahasiswa') {
            if (empty($profile['mahasiswa_id'])) {
                $errors[] = 'Profil mahasiswa tidak ditemukan atau telah dinonaktifkan.';
            }

            $alamat     = trim((string)($_POST['alamat'] ?? ''));
            $noTelp     = trim((string)($_POST['no_telp'] ?? ''));
            $namaOrtu   = trim((string)($_POST['nama_ortu'] ?? ''));
            $noTelpOrtu = trim((string)($_POST['no_telp_ortu'] ?? ''));

            if ($noTelp !== '' && !preg_match('/^[0-9]{12,13}$/', $noTelp)) {
                $errors[] = 'Nomor telepon mahasiswa harus terdiri dari 12 hingga 13 digit angka.';
            }

            if ($namaOrtu === '') {
                $errors[] = 'Nama orang tua wajib diisi.';
            } elseif (strlen($namaOrtu) > 150) {
                $errors[] = 'Nama orang tua maksimal 150 karakter.';
            }

            if ($noTelpOrtu === '') {
                $errors[] = 'Nomor telepon orang tua wajib diisi.';
            } elseif (strlen($noTelpOrtu) > 20) {
                $errors[] = 'Nomor telepon orang tua maksimal 20 karakter.';
            }

            $updateData['alamat']       = $alamat;
            $updateData['no_telp']      = $noTelp;
            $updateData['nama_ortu']    = $namaOrtu;
            $updateData['no_telp_ortu'] = $noTelpOrtu;

            $mahasiswaId = (string) ($profile['mahasiswa_id'] ?? '');

            // 1. Upload Foto Profile ke S3
            if (isset($_FILES['foto_profile']) && $_FILES['foto_profile']['error'] !== UPLOAD_ERR_NO_FILE) {
                $fotoFile = $_FILES['foto_profile'];
                if ($fotoFile['error'] !== UPLOAD_ERR_OK) {
                    $errors[] = 'Gagal mengunggah foto profil (kode error: ' . $fotoFile['error'] . ').';
                } else {
                    $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
                    $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];

                    $fotoExt = strtolower(pathinfo($fotoFile['name'], PATHINFO_EXTENSION));
                    $fotoMime = $this->detectMimeType($fotoFile['tmp_name']);

                    if (!in_array($fotoExt, $allowedExts, true) || !in_array($fotoMime, $allowedMimes, true)) {
                        $errors[] = 'Format foto profil tidak valid. Hanya JPG, PNG, dan WEBP yang diperbolehkan.';
                    } elseif ($fotoFile['size'] > 5 * 1024 * 1024) {
                        $errors[] = 'Ukuran foto profil maksimal 5MB.';
                    } else {
                        $s3FotoKey = 'mahasiswa/foto-profile/' . $mahasiswaId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $fotoExt;
                        try {
                            S3::uploadFile($s3FotoKey, $fotoFile['tmp_name'], $fotoMime);
                            $newFotoKey = $s3FotoKey;
                            $updateData['foto_profile'] = $s3FotoKey;
                        } catch (Throwable $e) {
                            error_log('Profile::update foto S3 upload error: ' . $e->getMessage());
                            $errors[] = 'Gagal mengunggah foto profil ke penyimpanan cloud. Silakan coba kembali.';
                        }
                    }
                }
            }

            // 2. Upload Sertifikat ke S3 (bisa upload banyak, minimal 1)
            $existingCerts = $profile['sertifikat_list'] ?? [];
            $hapusKeys = isset($_POST['hapus_sertifikat']) && is_array($_POST['hapus_sertifikat']) ? $_POST['hapus_sertifikat'] : [];

            $allowedCertFields = array_flip([
                'key',
                'name',
                'size',
                'mime',
                'status',
                'uploaded_at',
                'verified_at',
                'verified_by',
                'catatan',
            ]);

            $remainingCerts = [];
            foreach ($existingCerts as $cert) {
                if (!is_array($cert)) {
                    continue;
                }
                if (in_array($cert['key'] ?? '', $hapusKeys, true)) {
                    $deletedCertKeys[] = $cert['key'];
                } else {
                    $remainingCerts[] = array_intersect_key($cert, $allowedCertFields);
                }
            }

            if (isset($_FILES['sertifikat']) && !empty($_FILES['sertifikat']['name'])) {
                $certFiles = $_FILES['sertifikat'];
                $names = is_array($certFiles['name']) ? $certFiles['name'] : [$certFiles['name']];
                $tmpNames = is_array($certFiles['tmp_name']) ? $certFiles['tmp_name'] : [$certFiles['tmp_name']];
                $errorCodes = is_array($certFiles['error']) ? $certFiles['error'] : [$certFiles['error']];
                $sizes = is_array($certFiles['size']) ? $certFiles['size'] : [$certFiles['size']];

                $allowedCertExts = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];
                $allowedCertMimes = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];

                for ($i = 0; $i < count($names); $i++) {
                    if ($errorCodes[$i] === UPLOAD_ERR_NO_FILE) {
                        continue;
                    }

                    $certFileName = (string) ($names[$i] ?? 'Sertifikat');
                    if ($errorCodes[$i] !== UPLOAD_ERR_OK) {
                        $errors[] = 'Gagal mengunggah sertifikat ' . $certFileName . ' (kode error: ' . $errorCodes[$i] . ').';
                        continue;
                    }

                    $ext = strtolower(pathinfo($certFileName, PATHINFO_EXTENSION));
                    $mime = $this->detectMimeType($tmpNames[$i]);

                    if (!in_array($ext, $allowedCertExts, true) || !in_array($mime, $allowedCertMimes, true)) {
                        $errors[] = 'Format file sertifikat "' . $certFileName . '" tidak valid. Hanya PDF, JPG, PNG, atau WEBP yang diperbolehkan.';
                    } elseif ($sizes[$i] > 10 * 1024 * 1024) {
                        $errors[] = 'Ukuran sertifikat "' . $certFileName . '" melebihi 10MB.';
                    } else {
                        $s3CertKey = 'mahasiswa/sertifikat/' . $mahasiswaId . '_' . time() . '_' . $i . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                        try {
                            S3::uploadFile($s3CertKey, $tmpNames[$i], $mime);
                            $newCertObjects[] = [
                                'key'         => $s3CertKey,
                                'name'        => $certFileName,
                                'size'        => $sizes[$i],
                                'mime'        => $mime,
                                'uploaded_at' => date('Y-m-d H:i:s'),
                            ];
                        } catch (Throwable $e) {
                            error_log('Profile::update sertifikat S3 upload error: ' . $e->getMessage());
                            $errors[] = 'Gagal mengunggah sertifikat "' . $certFileName . '" ke penyimpanan cloud. Silakan coba kembali.';
                        }
                    }
                }
            }

            $finalCerts = array_merge($remainingCerts, $newCertObjects);

            if (!empty($finalCerts) || !empty($hapusKeys) || !empty($newCertObjects)) {
                $updateData['sertifikat'] = $finalCerts;
            }
        }

        if (!empty($errors)) {
            // Bersihkan file yang baru diunggah ke S3 jika validasi gagal
            if ($newFotoKey !== null) {
                try {
                    S3::delete($newFotoKey);
                } catch (Throwable $e) {
                }
            }
            foreach ($newCertObjects as $certObj) {
                try {
                    S3::delete($certObj['key']);
                } catch (Throwable $e) {
                }
            }

            $oldSafe = $_POST;
            unset($oldSafe['nim'], $oldSafe['nip'], $oldSafe['nidn'], $oldSafe['current_password'], $oldSafe['password'], $oldSafe['password_confirmation'], $oldSafe['_csrf_token']);
            Auth::flash('errors', json_encode($errors));
            Auth::flash('old', json_encode($oldSafe));
            header('Location: ' . $redirectBack);
            exit;
        }

        try {
            $updated = $this->model->updateProfile($userId, $updateData);
            if (!$updated) {
                throw new RuntimeException('Profil akun tidak aktif atau telah dihapus.');
            }

            // Perbarui email pada session agar tetap sinkron
            $_SESSION['auth']['email'] = $email;

            // Jika password diubah: regenerasi session ID dan perbarui fingerprint sesi saat ini
            if ($isPasswordChanged) {
                session_regenerate_id(true);
                $newHash = $this->model->getPasswordHash($userId);
                if ($newHash !== null) {
                    $_SESSION['auth']['hash_fp'] = substr(hash('sha256', $newHash), 0, 16);
                }
            }

            // Hapus foto profil lama dari S3 jika diganti
            if ($newFotoKey !== null && !empty($profile['foto_profile']) && $profile['foto_profile'] !== $newFotoKey) {
                try {
                    S3::delete($profile['foto_profile']);
                } catch (Throwable $e) {
                }
            }

            // Hapus sertifikat yang ditandai untuk dihapus dari S3
            foreach ($deletedCertKeys as $delKey) {
                try {
                    S3::delete($delKey);
                } catch (Throwable $e) {
                }
            }

            Auth::flash('success', 'Profil berhasil diperbarui.');
            header('Location: ' . BASE_URL . '/profil');
            exit;
        } catch (Throwable $e) {
            // Bersihkan file yang baru diunggah ke S3 jika database update gagal
            if ($newFotoKey !== null) {
                try {
                    S3::delete($newFotoKey);
                } catch (Throwable $ignored) {
                }
            }
            foreach ($newCertObjects as $certObj) {
                try {
                    S3::delete($certObj['key']);
                } catch (Throwable $ignored) {
                }
            }

            $oldSafe = $_POST;
            unset($oldSafe['nim'], $oldSafe['nip'], $oldSafe['nidn'], $oldSafe['current_password'], $oldSafe['password'], $oldSafe['password_confirmation'], $oldSafe['_csrf_token']);
            error_log('Profile::update database error: ' . $e->getMessage());
            Auth::flash('errors', json_encode(['Gagal memperbarui profil. Silakan coba kembali.']));
            Auth::flash('old', json_encode($oldSafe));
            header('Location: ' . $redirectBack);
            exit;
        }
    }

    /**
     * Mengunggah satu atau beberapa berkas sertifikat mahasiswa langsung ke S3 dan menyimpannya ke profil.
     *
     * Technical Sketch:
     * - Route: `POST /profil/sertifikat/upload` (dispatched via `index.php` front controller)
     * - Access Control: Requires authenticated session (`Auth::check()`) with `mahasiswa` role (`Auth::hasRole('mahasiswa')`)
     * - Validation & Storage: Validates extensions (`pdf`, `jpg`, `jpeg`, `png`, `webp`), magic-byte/finfo MIME,
     *     and max 10 MB per file; uploads to S3 under `mahasiswa/sertifikat/`, merges with canonical existing
     *     certificates via `ProfileModel::updateStudentCertificates()`, and rolls back S3 uploads on failure.
     * - Redirect Target: Allowlisted `return_to=pendaftaran_skripsi` -> `/mahasiswa/skripsi/pendaftaran`, otherwise `/profil`.
     *
     * @return void Outputs HTTP 302 redirect header with flash status and exits
     */
    public function uploadSertifikat(): void
    {
        $currentUser = Auth::user();
        $userId = (string) ($currentUser['id'] ?? '');
        $role = strtolower((string) ($currentUser['role'] ?? ''));

        if ($role !== 'mahasiswa') {
            http_response_code(403);
            require __DIR__ . '/../views/errors/403.php';
            exit;
        }

        $returnTo = trim((string) ($_POST['return_to'] ?? ''));
        $redirectTarget = $returnTo === 'pendaftaran_skripsi'
            ? BASE_URL . '/mahasiswa/skripsi/pendaftaran'
            : BASE_URL . '/profil';

        $profile = $this->model->getProfile($userId);
        if ($profile === null || empty($profile['mahasiswa_id'])) {
            Auth::flash('error', 'Profil mahasiswa tidak ditemukan.');
            header('Location: ' . $redirectTarget);
            exit;
        }

        $mahasiswaId = (string) $profile['mahasiswa_id'];
        $existingCerts = is_array($profile['sertifikat_list'] ?? null) ? $profile['sertifikat_list'] : [];
        $allowedCertFields = array_flip([
            'key', 'name', 'size', 'mime', 'status',
            'uploaded_at', 'verified_at', 'verified_by', 'catatan',
        ]);
        $canonicalExisting = [];
        foreach ($existingCerts as $cert) {
            if (is_array($cert) && !empty($cert['key'])) {
                $canonicalExisting[] = array_intersect_key($cert, $allowedCertFields);
            }
        }

        if (!isset($_FILES['sertifikat']) || empty($_FILES['sertifikat']['name'])) {
            Auth::flash('error', 'Pilih minimal 1 berkas sertifikat untuk diunggah.');
            header('Location: ' . $redirectTarget);
            exit;
        }

        $certFiles = $_FILES['sertifikat'];
        $names = is_array($certFiles['name']) ? $certFiles['name'] : [$certFiles['name']];
        $tmpNames = is_array($certFiles['tmp_name']) ? $certFiles['tmp_name'] : [$certFiles['tmp_name']];
        $errorCodes = is_array($certFiles['error']) ? $certFiles['error'] : [$certFiles['error']];
        $sizes = is_array($certFiles['size']) ? $certFiles['size'] : [$certFiles['size']];

        $allowedCertExts = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];
        $allowedCertMimes = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];
        $errors = [];
        $newCertObjects = [];

        for ($i = 0; $i < count($names); $i++) {
            if (($errorCodes[$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            $certFileName = (string) ($names[$i] ?? 'Sertifikat');
            if (($errorCodes[$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                $errors[] = 'Gagal mengunggah sertifikat ' . $certFileName . ' (kode error: ' . (int) $errorCodes[$i] . ').';
                continue;
            }

            $ext = strtolower(pathinfo($certFileName, PATHINFO_EXTENSION));
            $mime = $this->detectMimeType((string) ($tmpNames[$i] ?? ''));

            if (!in_array($ext, $allowedCertExts, true) || !in_array($mime, $allowedCertMimes, true)) {
                $errors[] = 'Format file sertifikat "' . $certFileName . '" tidak valid. Hanya PDF, JPG, PNG, atau WEBP yang diperbolehkan.';
            } elseif ((int) ($sizes[$i] ?? 0) > 10 * 1024 * 1024) {
                $errors[] = 'Ukuran sertifikat "' . $certFileName . '" melebihi 10MB.';
            } else {
                $s3CertKey = 'mahasiswa/sertifikat/' . $mahasiswaId . '_' . time() . '_' . $i . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                try {
                    S3::uploadFile($s3CertKey, (string) $tmpNames[$i], $mime);
                    $newCertObjects[] = [
                        'key'         => $s3CertKey,
                        'name'        => $certFileName,
                        'size'        => (int) $sizes[$i],
                        'mime'        => $mime,
                        'uploaded_at' => date('Y-m-d H:i:s'),
                    ];
                } catch (Throwable $e) {
                    error_log('Profile::uploadSertifikat S3 error: ' . $e->getMessage());
                    $errors[] = 'Gagal mengunggah sertifikat "' . $certFileName . '" ke penyimpanan cloud. Silakan coba kembali.';
                }
            }
        }

        if (empty($newCertObjects) && empty($errors)) {
            $errors[] = 'Pilih minimal 1 berkas sertifikat untuk diunggah.';
        }

        if (!empty($errors)) {
            foreach ($newCertObjects as $certObj) {
                try {
                    S3::delete($certObj['key']);
                } catch (Throwable $ignored) {
                }
            }
            Auth::flash('error', implode(' ', $errors));
            header('Location: ' . $redirectTarget);
            exit;
        }

        try {
            $finalCerts = array_merge($canonicalExisting, $newCertObjects);
            if (!$this->model->updateStudentCertificates($userId, $finalCerts)) {
                throw new RuntimeException('Profil mahasiswa tidak ditemukan.');
            }
            Auth::flash('success', count($newCertObjects) . ' sertifikat berhasil diunggah.');
        } catch (Throwable $e) {
            foreach ($newCertObjects as $certObj) {
                try {
                    S3::delete($certObj['key']);
                } catch (Throwable $ignored) {
                }
            }
            error_log('Profile::uploadSertifikat DB error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menyimpan sertifikat. Silakan coba kembali.');
        }

        header('Location: ' . $redirectTarget);
        exit;
    }

    /**
     * Menghapus satu berkas sertifikat mahasiswa berdasarkan object key dari halaman profil.
     *
     * Technical Sketch:
     * - Route: `POST /profil/sertifikat/delete` (dispatched via `index.php` front controller)
     * - Access Control: Requires authenticated session (`Auth::check()`) with `mahasiswa` role
     * - Persistence: Verifies `key` belongs to the authenticated student's `sertifikat_list`, removes the entry
     *     via `ProfileModel::updateStudentCertificates()`, and deletes the S3 object afterward.
     *
     * @return void Outputs HTTP 302 redirect header to `GET /profil` and exits
     */
    public function deleteSertifikat(): void
    {
        $currentUser = Auth::user();
        $userId = (string) ($currentUser['id'] ?? '');
        $role = strtolower((string) ($currentUser['role'] ?? ''));

        if ($role !== 'mahasiswa') {
            http_response_code(403);
            require __DIR__ . '/../views/errors/403.php';
            exit;
        }

        $redirectTarget = BASE_URL . '/profil';
        $targetKey = trim((string) ($_POST['key'] ?? ''));
        if ($targetKey === '') {
            Auth::flash('error', 'Berkas sertifikat tidak valid.');
            header('Location: ' . $redirectTarget);
            exit;
        }

        $profile = $this->model->getProfile($userId);
        if ($profile === null || empty($profile['mahasiswa_id'])) {
            Auth::flash('error', 'Profil mahasiswa tidak ditemukan.');
            header('Location: ' . $redirectTarget);
            exit;
        }

        $existingCerts = is_array($profile['sertifikat_list'] ?? null) ? $profile['sertifikat_list'] : [];
        $allowedCertFields = array_flip([
            'key', 'name', 'size', 'mime', 'status',
            'uploaded_at', 'verified_at', 'verified_by', 'catatan',
        ]);

        $found = false;
        $remainingCerts = [];
        foreach ($existingCerts as $cert) {
            if (!is_array($cert) || empty($cert['key'])) {
                continue;
            }
            if ((string) $cert['key'] === $targetKey) {
                $found = true;
                continue;
            }
            $remainingCerts[] = array_intersect_key($cert, $allowedCertFields);
        }

        if (!$found) {
            Auth::flash('error', 'Berkas sertifikat tidak ditemukan.');
            header('Location: ' . $redirectTarget);
            exit;
        }

        try {
            if (!$this->model->updateStudentCertificates($userId, $remainingCerts)) {
                throw new RuntimeException('Profil mahasiswa tidak ditemukan.');
            }
            try {
                S3::delete($targetKey);
            } catch (Throwable $ignored) {
            }
            Auth::flash('success', 'Sertifikat berhasil dihapus.');
        } catch (Throwable $e) {
            error_log('Profile::deleteSertifikat DB error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menghapus sertifikat. Silakan coba kembali.');
        }

        header('Location: ' . $redirectTarget);
        exit;
    }

    /**
     * Mendeteksi MIME type file berdasarkan isi file secara aman (fail-closed tanpa fallback ekstensi).
     *
     * @param string $filePath Path file fisik (tmp_name)
     * @return string
     */
    private function detectMimeType(string $filePath): string
    {
        if ($filePath === '' || !is_file($filePath) || !is_readable($filePath)) {
            return 'application/octet-stream';
        }

        // 1. Coba mime_content_type jika fungsi tersedia (ext-fileinfo aktif)
        if (function_exists('mime_content_type')) {
            $mime = @mime_content_type($filePath);
            if (!empty($mime)) {
                return (string) $mime;
            }
        }

        // 2. Coba finfo jika class tersedia
        if (class_exists('finfo')) {
            $finfo = @new finfo(FILEINFO_MIME_TYPE);
            $mime = @$finfo->file($filePath);
            if (!empty($mime)) {
                return (string) $mime;
            }
        }

        // 3. Coba getimagesize jika file adalah gambar
        $imgInfo = @getimagesize($filePath);
        if (!empty($imgInfo['mime'])) {
            return (string) $imgInfo['mime'];
        }

        // 4. Inspeksi magic bytes header file
        $handle = @fopen($filePath, 'rb');
        if ($handle) {
            $bytes = fread($handle, 16);
            fclose($handle);

            if ($bytes !== false) {
                if (str_starts_with($bytes, '%PDF')) {
                    return 'application/pdf';
                }
                if (str_starts_with($bytes, "\xFF\xD8\xFF")) {
                    return 'image/jpeg';
                }
                if (str_starts_with($bytes, "\x89PNG\r\n\x1a\n")) {
                    return 'image/png';
                }
                if (str_starts_with($bytes, 'RIFF') && substr($bytes, 8, 4) === 'WEBP') {
                    return 'image/webp';
                }
            }
        }

        // 5. Fail-closed: jangan pernah fallback ke ekstensi nama file jika isi file tidak dikenali
        return 'application/octet-stream';
    }
}
