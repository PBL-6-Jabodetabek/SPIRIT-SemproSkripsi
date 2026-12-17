<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../core/S3.php';
require_once __DIR__ . '/../../models/AdminVerifikasiBerkasModel.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class VerifikasiBerkas
{
    private AdminVerifikasiBerkasModel $model;
    private Loader $load;
    private string $baseRoute = '/admin/verifikasi';

    public function __construct()
    {
        Auth::startSession();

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

        $this->model = new AdminVerifikasiBerkasModel();
        $this->load  = new Loader();
    }

    /**
     * Menampilkan daftar mahasiswa bersertifikat dengan filter pencarian, status verifikasi, program studi, dan status akun.
     *
     * Technical Sketch:
     * - Route: `GET /admin/verifikasi`
     * - Access Control: Memerlukan sesi login (`Auth::check()`) dengan role `admin`.
     * - Filter & Pagination: Memvalidasi `status`, `akun_status` (`aktif` default | `nonaktif` | `semua`), `prodi_id` (UUID v4), `q`, `page`, dan `per_page`.
     *
     * @return void Merender `views/admin/verifikasi-berkas/index.php`.
     */
    public function index(): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $selectedStatus = trim((string) ($_GET['status'] ?? ''));
        $rawAkunStatus = isset($_GET['akun_status']) ? strtolower(trim((string) $_GET['akun_status'])) : 'aktif';
        $selectedAkunStatus = in_array($rawAkunStatus, ['aktif', 'nonaktif', 'semua'], true) ? $rawAkunStatus : 'aktif';
        $rawProdiId = trim((string) ($_GET['prodi_id'] ?? ''));
        $selectedProdiId = ($rawProdiId !== '' && Uuid::isValid($rawProdiId)) ? $rawProdiId : null;
        $page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
        $perPage = isset($_GET['per_page']) ? max(1, min(100, (int) $_GET['per_page'])) : 10;

        $totalData = $this->model->countAll(
            $search === '' ? null : $search,
            $selectedStatus === '' ? null : $selectedStatus,
            $selectedProdiId,
            $selectedAkunStatus
        );
        $totalPages = max(1, (int) ceil($totalData / $perPage));
        if ($page > $totalPages && $totalData > 0) {
            $page = $totalPages;
        }

        $mahasiswaList = $this->model->getPaginated(
            $search === '' ? null : $search,
            $selectedStatus === '' ? null : $selectedStatus,
            $page,
            $perPage,
            $selectedProdiId,
            $selectedAkunStatus
        );
        $summary = $this->model->getSummary();
        $prodiList = $this->model->getAllProdi();

        $this->load->view('views/admin/verifikasi-berkas/index.php', [
            'mahasiswaList'      => $mahasiswaList,
            'summary'            => $summary,
            'prodiList'          => $prodiList,
            'search'             => $search,
            'selectedStatus'     => $selectedStatus,
            'selectedAkunStatus' => $selectedAkunStatus,
            'selectedProdiId'    => $selectedProdiId,
            'page'               => $page,
            'currentPage'        => $page,
            'perPage'            => $perPage,
            'totalData'          => $totalData,
            'totalPages'         => $totalPages,
            'baseRoute'          => $this->baseRoute,
            'success'            => Auth::pullFlash('success'),
            'error'              => Auth::pullFlash('error'),
            'currentUser'        => Auth::user(),
        ]);
    }

    public function detail(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $mahasiswa = $this->model->getByMahasiswaId($id);
        if ($mahasiswa === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $this->load->view('views/admin/verifikasi-berkas/detail.php', [
            'mahasiswa'   => $mahasiswa,
            'baseRoute'   => $this->baseRoute,
            'success'     => Auth::pullFlash('success'),
            'error'       => Auth::pullFlash('error'),
            'currentUser' => Auth::user(),
        ]);
    }

    public function create(): void
    {
        $this->load->view('views/admin/verifikasi-berkas/form.php', [
            'isEdit'           => false,
            'mahasiswa'        => null,
            'mahasiswaOptions' => $this->model->getMahasiswaOptions(),
            'baseRoute'        => $this->baseRoute,
            'errors'           => json_decode((string) Auth::pullFlash('errors'), true) ?: [],
            'old'              => json_decode((string) Auth::pullFlash('old'), true) ?: [],
            'error'            => Auth::pullFlash('error'),
            'currentUser'      => Auth::user(),
        ]);
    }

    public function store(): void
    {
        $adminUserId = (string) (Auth::user()['id'] ?? '');
        $mahasiswaId = trim((string) ($_POST['mahasiswa_id'] ?? ''));
        $initialStatus = trim((string) ($_POST['initial_status'] ?? 'menunggu'));
        if (!in_array($initialStatus, ['menunggu', 'valid', 'tidak_valid'], true)) {
            $initialStatus = 'menunggu';
        }

        $errors = [];
        if ($mahasiswaId === '' || !Uuid::isValid($mahasiswaId)) {
            $errors[] = 'Mahasiswa wajib dipilih dan harus valid.';
        } elseif ($this->model->getByMahasiswaId($mahasiswaId) === null) {
            $errors[] = 'Data mahasiswa tidak ditemukan.';
        }

        $newCertObjects = [];
        if (empty($errors)) {
            $newCertObjects = $this->handleUploadedCertificates($mahasiswaId, $initialStatus, $adminUserId, $errors);
            if (empty($newCertObjects) && empty($errors)) {
                $errors[] = 'Minimal 1 berkas sertifikat wajib diunggah.';
            }
        }

        if (!empty($errors)) {
            $this->cleanupS3Keys(array_column($newCertObjects, 'key'));
            Auth::flash('errors', json_encode($errors));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . $this->baseRoute . '/create');
            exit;
        }

        try {
            $this->model->addCertificates($mahasiswaId, $newCertObjects, $adminUserId);
            Auth::flash('success', 'Sertifikat mahasiswa berhasil ditambahkan.');
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . urlencode($mahasiswaId));
            exit;
        } catch (\InvalidArgumentException | \DomainException $e) {
            $this->cleanupS3Keys(array_column($newCertObjects, 'key'));
            Auth::flash('error', $e->getMessage());
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . $this->baseRoute . '/create');
            exit;
        } catch (\PDOException $e) {
            $this->cleanupS3Keys(array_column($newCertObjects, 'key'));
            error_log('Admin VerifikasiBerkas::store DB error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menyimpan sertifikat karena gangguan database. Silakan coba kembali.');
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . $this->baseRoute . '/create');
            exit;
        } catch (\RuntimeException $e) {
            $this->cleanupS3Keys(array_column($newCertObjects, 'key'));
            Auth::flash('error', $e->getMessage());
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . $this->baseRoute . '/create');
            exit;
        } catch (\Throwable $e) {
            $this->cleanupS3Keys(array_column($newCertObjects, 'key'));
            error_log('Admin VerifikasiBerkas::store error: ' . $e->getMessage());
            Auth::flash('error', 'Terjadi kesalahan saat menyimpan sertifikat. Silakan coba kembali.');
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . $this->baseRoute . '/create');
            exit;
        }
    }

    public function edit(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $mahasiswa = $this->model->getByMahasiswaId($id);
        if ($mahasiswa === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $this->load->view('views/admin/verifikasi-berkas/form.php', [
            'isEdit'           => true,
            'mahasiswa'        => $mahasiswa,
            'mahasiswaOptions' => [],
            'baseRoute'        => $this->baseRoute,
            'errors'           => json_decode((string) Auth::pullFlash('errors'), true) ?: [],
            'old'              => json_decode((string) Auth::pullFlash('old'), true) ?: [],
            'error'            => Auth::pullFlash('error'),
            'currentUser'      => Auth::user(),
        ]);
    }

    public function update(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $mahasiswa = $this->model->getByMahasiswaId($id);
        if ($mahasiswa === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $adminUserId = (string) (Auth::user()['id'] ?? '');
        $removeKeys = isset($_POST['hapus_sertifikat']) && is_array($_POST['hapus_sertifikat'])
            ? array_values(array_filter(array_map('strval', $_POST['hapus_sertifikat'])))
            : [];
        $statusUpdates = isset($_POST['cert_status']) && is_array($_POST['cert_status'])
            ? array_map('strval', $_POST['cert_status'])
            : [];
        $initialStatus = trim((string) ($_POST['initial_status'] ?? 'menunggu'));
        if (!in_array($initialStatus, ['menunggu', 'valid', 'tidak_valid'], true)) {
            $initialStatus = 'menunggu';
        }

        $errors = [];
        $newCertObjects = $this->handleUploadedCertificates($id, $initialStatus, $adminUserId, $errors);

        if (!empty($errors)) {
            $this->cleanupS3Keys(array_column($newCertObjects, 'key'));
            Auth::flash('errors', json_encode($errors));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . urlencode($id) . '/edit');
            exit;
        }

        try {
            $deletedKeys = $this->model->updateCertificates($id, $removeKeys, $statusUpdates, $newCertObjects, $adminUserId);
            $this->cleanupS3Keys($deletedKeys);
            Auth::flash('success', 'Data sertifikat mahasiswa berhasil diperbarui.');
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . urlencode($id));
            exit;
        } catch (\InvalidArgumentException | \DomainException $e) {
            $this->cleanupS3Keys(array_column($newCertObjects, 'key'));
            Auth::flash('error', $e->getMessage());
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . urlencode($id) . '/edit');
            exit;
        } catch (\PDOException $e) {
            $this->cleanupS3Keys(array_column($newCertObjects, 'key'));
            error_log('Admin VerifikasiBerkas::update DB error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal memperbarui sertifikat karena gangguan database. Silakan coba kembali.');
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . urlencode($id) . '/edit');
            exit;
        } catch (\RuntimeException $e) {
            $this->cleanupS3Keys(array_column($newCertObjects, 'key'));
            Auth::flash('error', $e->getMessage());
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . urlencode($id) . '/edit');
            exit;
        } catch (\Throwable $e) {
            $this->cleanupS3Keys(array_column($newCertObjects, 'key'));
            error_log('Admin VerifikasiBerkas::update error: ' . $e->getMessage());
            Auth::flash('error', 'Terjadi kesalahan saat memperbarui sertifikat. Silakan coba kembali.');
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . urlencode($id) . '/edit');
            exit;
        }
    }

    public function delete(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $mahasiswa = $this->model->getByMahasiswaId($id);
        if ($mahasiswa === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $adminUserId = (string) (Auth::user()['id'] ?? '');

        try {
            $deletedKeys = $this->model->clearCertificates($id, $adminUserId);
            $this->cleanupS3Keys($deletedKeys);
            Auth::flash('success', 'Seluruh berkas sertifikat mahasiswa berhasil dihapus.');
        } catch (\InvalidArgumentException | \DomainException $e) {
            Auth::flash('error', $e->getMessage());
        } catch (\PDOException $e) {
            error_log('Admin VerifikasiBerkas::delete DB error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menghapus sertifikat karena gangguan database. Silakan coba kembali.');
        } catch (\RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
        } catch (\Throwable $e) {
            error_log('Admin VerifikasiBerkas::delete error: ' . $e->getMessage());
            Auth::flash('error', 'Terjadi kesalahan saat menghapus sertifikat mahasiswa.');
        }

        header('Location: ' . BASE_URL . $this->baseRoute);
        exit;
    }

    /**
     * Memvalidasi sertifikat mahasiswa: Terima ('valid') atau Tolak ('tidak_valid') tanpa catatan admin.
     */
    public function verifySertifikat(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $mahasiswa = $this->model->getByMahasiswaId($id);
        if ($mahasiswa === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $adminUserId = (string) (Auth::user()['id'] ?? '');
        $certKey     = trim((string) ($_POST['cert_key'] ?? ''));
        $status      = trim((string) ($_POST['status'] ?? ''));

        if ($certKey === '') {
            Auth::flash('error', 'Parameter sertifikat tidak lengkap.');
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . urlencode($id));
            exit;
        }

        if (!in_array($status, ['valid', 'tidak_valid'], true)) {
            Auth::flash('error', 'Status verifikasi sertifikat tidak valid. Pilih Terima atau Tolak.');
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . urlencode($id));
            exit;
        }

        try {
            $this->model->verifySertifikat($id, $certKey, $status, $adminUserId);
            $actionLabel = ($status === 'valid') ? 'diterima (valid)' : 'ditolak (tidak valid)';
            Auth::flash('success', 'Status sertifikat berhasil diperbarui menjadi ' . $actionLabel . '.');
        } catch (\InvalidArgumentException | \DomainException $e) {
            Auth::flash('error', $e->getMessage());
        } catch (\PDOException $e) {
            error_log('Admin VerifikasiBerkas::verifySertifikat DB error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal memverifikasi sertifikat karena gangguan database. Silakan coba kembali.');
        } catch (\RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
        } catch (\Throwable $e) {
            error_log('Admin VerifikasiBerkas::verifySertifikat error: ' . $e->getMessage());
            Auth::flash('error', 'Terjadi kesalahan saat memverifikasi sertifikat.');
        }

        header('Location: ' . BASE_URL . $this->baseRoute . '/' . urlencode($id));
        exit;
    }

    /**
     * @param array<int, string> $errors
     * @return array<int, array<string, mixed>>
     */
    private function handleUploadedCertificates(string $mahasiswaId, string $initialStatus, string $adminUserId, array &$errors): array
    {
        $newCertObjects = [];
        if (!isset($_FILES['sertifikat']) || empty($_FILES['sertifikat']['name'])) {
            return $newCertObjects;
        }

        $certFiles  = $_FILES['sertifikat'];
        $names      = is_array($certFiles['name']) ? $certFiles['name'] : [$certFiles['name']];
        $tmpNames   = is_array($certFiles['tmp_name']) ? $certFiles['tmp_name'] : [$certFiles['tmp_name']];
        $errorCodes = is_array($certFiles['error']) ? $certFiles['error'] : [$certFiles['error']];
        $sizes      = is_array($certFiles['size']) ? $certFiles['size'] : [$certFiles['size']];

        $allowedCertMap = [
            'application/pdf' => ['pdf'],
            'image/jpeg'      => ['jpg', 'jpeg'],
            'image/png'       => ['png'],
            'image/webp'      => ['webp'],
        ];

        for ($i = 0; $i < count($names); $i++) {
            if (($errorCodes[$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            $fileName = (string) ($names[$i] ?? 'Sertifikat');
            if (($errorCodes[$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                $errors[] = 'Gagal mengunggah sertifikat ' . $fileName . ' (kode error: ' . (int) $errorCodes[$i] . ').';
                continue;
            }

            $tmpPath = (string) ($tmpNames[$i] ?? '');
            if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
                $errors[] = 'File unggahan sertifikat "' . $fileName . '" tidak valid.';
                continue;
            }

            $ext     = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $mime    = $this->detectMimeType($tmpPath);
            $size    = (int) ($sizes[$i] ?? 0);

            if (!isset($allowedCertMap[$mime]) || !in_array($ext, $allowedCertMap[$mime], true)) {
                $errors[] = 'Format file sertifikat "' . $fileName . '" tidak valid. Hanya PDF, JPG, PNG, atau WEBP yang diperbolehkan.';
            } elseif ($size > 10 * 1024 * 1024) {
                $errors[] = 'Ukuran sertifikat "' . $fileName . '" melebihi 10MB.';
            } else {
                $s3CertKey = 'mahasiswa/sertifikat/' . $mahasiswaId . '_' . time() . '_' . $i . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                try {
                    S3::uploadFile($s3CertKey, $tmpPath, $mime);
                    $obj = [
                        'key'         => $s3CertKey,
                        'name'        => $fileName,
                        'size'        => $size,
                        'mime'        => $mime,
                        'uploaded_at' => date('Y-m-d H:i:s'),
                        'status'      => $initialStatus,
                        'catatan'     => null,
                    ];
                    if (in_array($initialStatus, ['valid', 'tidak_valid'], true)) {
                        $obj['verified_at'] = date('Y-m-d H:i:s');
                        $obj['verified_by'] = $adminUserId;
                    }
                    $newCertObjects[] = $obj;
                } catch (\Throwable $e) {
                    error_log('Admin VerifikasiBerkas S3 upload error: ' . $e->getMessage());
                    $errors[] = 'Gagal mengunggah sertifikat "' . $fileName . '" ke penyimpanan cloud. Silakan coba kembali.';
                }
            }
        }

        return $newCertObjects;
    }

    /**
     * @param string[] $keys
     */
    private function cleanupS3Keys(array $keys): void
    {
        foreach ($keys as $key) {
            if (!is_string($key) || trim($key) === '') {
                continue;
            }
            try {
                S3::delete($key);
            } catch (\Throwable $e) {
            }
        }
    }

    private function detectMimeType(string $filePath): string
    {
        if ($filePath === '' || !is_file($filePath) || !is_readable($filePath)) {
            return 'application/octet-stream';
        }

        if (function_exists('mime_content_type')) {
            $mime = @mime_content_type($filePath);
            if (!empty($mime)) {
                return (string) $mime;
            }
        }

        if (class_exists('finfo')) {
            $finfo = @new finfo(FILEINFO_MIME_TYPE);
            $mime = @$finfo->file($filePath);
            if (!empty($mime)) {
                return (string) $mime;
            }
        }

        $imgInfo = @getimagesize($filePath);
        if (!empty($imgInfo['mime'])) {
            return (string) $imgInfo['mime'];
        }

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

        return 'application/octet-stream';
    }
}
