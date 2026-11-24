<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../core/S3.php';
require_once __DIR__ . '/../../models/AdminPendaftaranSemproModel.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class PendaftaranSempro
{
    private AdminPendaftaranSemproModel $model;
    private Loader $load;
    private string $baseRoute = '/admin/sempro/pendaftaran';
    private const MAX_DRAFT_BYTES = 10 * 1024 * 1024; // 10 MB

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

        $this->model = new AdminPendaftaranSemproModel();
        $this->load  = new Loader();
    }

    /**
     * Menampilkan daftar pendaftaran seminar proposal mahasiswa beserta ringkasan status.
     */
    public function index(): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $selectedStatus = trim((string) ($_GET['status'] ?? ''));

        $data = $this->model->getSummaryAndList([
            'q'      => $search,
            'status' => $selectedStatus,
        ]);

        $this->load->view('views/admin/pendaftaran-sempro/index.php', [
            'registrations'  => $data['registrations'],
            'summary'        => $data['summary'],
            'search'         => $search,
            'selectedStatus' => $selectedStatus,
            'baseRoute'      => $this->baseRoute,
            'success'        => Auth::pullFlash('success'),
            'error'          => Auth::pullFlash('error'),
            'currentUser'    => Auth::user(),
        ]);
    }

    /**
     * Menampilkan form tambah pendaftaran seminar proposal.
     */
    public function create(): void
    {
        $this->renderForm(false);
    }

    /**
     * Menyimpan pendaftaran seminar proposal baru oleh admin.
     */
    public function store(): void
    {
        $taId = trim((string) ($_POST['tugas_akhir_id'] ?? ''));
        $stage = trim((string) ($_POST['stage'] ?? ''));
        $dosenId = trim((string) ($_POST['dosen_pembimbing_id'] ?? ''));
        $catatan = trim((string) ($_POST['catatan'] ?? ''));
        $applyToGroup = !empty($_POST['apply_to_group']);

        $errors = [];
        if ($taId === '' || !Uuid::isValid($taId)) {
            $errors[] = 'Tugas akhir mahasiswa wajib dipilih.';
        }
        if (!in_array($stage, AdminPendaftaranSemproModel::STAGES, true)) {
            $errors[] = 'Tahapan status pendaftaran wajib dipilih.';
        }
        if ($dosenId !== '' && !Uuid::isValid($dosenId)) {
            $errors[] = 'Dosen pembimbing tidak valid.';
        }

        $uploadedS3Key = null;
        if (empty($errors)) {
            [$uploadedS3Key, $uploadError] = $this->handleOptionalDraftUpload($taId);
            if ($uploadError !== null) {
                $errors[] = $uploadError;
            }
        }

        if (!empty($errors)) {
            $this->cleanupS3Keys(array_filter([$uploadedS3Key]));
            Auth::flash('errors', json_encode($errors));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . $this->baseRoute . '/create');
            exit;
        }

        try {
            $userId = (string) (Auth::user()['id'] ?? '');
            $result = $this->model->createRegistration([
                'tugas_akhir_id'      => $taId,
                'stage'               => $stage,
                'dosen_pembimbing_id' => $dosenId !== '' ? $dosenId : null,
                's3_key'              => $uploadedS3Key,
                'catatan'             => $catatan,
                'apply_to_group'      => $applyToGroup,
            ], $userId);

            $this->cleanupS3Keys($result['old_s3_keys'] ?? []);
            Auth::flash('success', 'Pendaftaran seminar proposal berhasil ditambahkan.');
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . rawurlencode((string) $result['id']));
            exit;
        } catch (RuntimeException $e) {
            $this->cleanupS3Keys(array_filter([$uploadedS3Key]));
            Auth::flash('errors', json_encode([$e->getMessage()]));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . $this->baseRoute . '/create');
            exit;
        } catch (Throwable $e) {
            $this->cleanupS3Keys(array_filter([$uploadedS3Key]));
            error_log('Admin PendaftaranSempro::store error: ' . $e->getMessage());
            Auth::flash('errors', json_encode(['Gagal menyimpan data pendaftaran seminar proposal.']));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . $this->baseRoute . '/create');
            exit;
        }
    }

    /**
     * Menampilkan detail pendaftaran seminar proposal mahasiswa.
     */
    public function detail(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $registration = $this->model->getById($id);
        if ($registration === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $this->load->view('views/admin/pendaftaran-sempro/detail.php', [
            'registration' => $registration,
            'baseRoute'    => $this->baseRoute,
            'success'      => Auth::pullFlash('success'),
            'error'        => Auth::pullFlash('error'),
            'currentUser'  => Auth::user(),
        ]);
    }

    /**
     * Menampilkan form edit pendaftaran seminar proposal.
     */
    public function edit(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $registration = $this->model->getById($id);
        if ($registration === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $this->renderForm(true, $registration);
    }

    /**
     * Memperbarui data pendaftaran seminar proposal.
     */
    public function update(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $stage = trim((string) ($_POST['stage'] ?? ''));
        $dosenId = trim((string) ($_POST['dosen_pembimbing_id'] ?? ''));
        $catatan = trim((string) ($_POST['catatan'] ?? ''));
        $hapusDraft = !empty($_POST['hapus_draft']);
        $applyToGroup = !empty($_POST['apply_to_group']);

        $errors = [];
        if (!in_array($stage, AdminPendaftaranSemproModel::STAGES, true)) {
            $errors[] = 'Tahapan status pendaftaran tidak valid.';
        }
        if ($dosenId !== '' && !Uuid::isValid($dosenId)) {
            $errors[] = 'Dosen pembimbing tidak valid.';
        }

        $uploadedS3Key = null;
        if (empty($errors)) {
            [$uploadedS3Key, $uploadError] = $this->handleOptionalDraftUpload($id);
            if ($uploadError !== null) {
                $errors[] = $uploadError;
            }
        }

        if (!empty($errors)) {
            $this->cleanupS3Keys(array_filter([$uploadedS3Key]));
            Auth::flash('errors', json_encode($errors));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . rawurlencode($id) . '/edit');
            exit;
        }

        try {
            $userId = (string) (Auth::user()['id'] ?? '');
            $result = $this->model->updateRegistration($id, [
                'stage'               => $stage,
                'dosen_pembimbing_id' => $dosenId !== '' ? $dosenId : null,
                's3_key'              => $uploadedS3Key,
                'hapus_draft'         => $hapusDraft,
                'catatan'             => $catatan,
                'apply_to_group'      => $applyToGroup,
            ], $userId);

            $this->cleanupS3Keys($result['old_s3_keys'] ?? []);
            Auth::flash('success', 'Data pendaftaran seminar proposal berhasil diperbarui.');
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . rawurlencode($id));
            exit;
        } catch (RuntimeException $e) {
            $this->cleanupS3Keys(array_filter([$uploadedS3Key]));
            Auth::flash('errors', json_encode([$e->getMessage()]));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . rawurlencode($id) . '/edit');
            exit;
        } catch (Throwable $e) {
            $this->cleanupS3Keys(array_filter([$uploadedS3Key]));
            error_log('Admin PendaftaranSempro::update error: ' . $e->getMessage());
            Auth::flash('errors', json_encode(['Gagal memperbarui pendaftaran seminar proposal.']));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . rawurlencode($id) . '/edit');
            exit;
        }
    }

    /**
     * Menghapus pendaftaran seminar proposal (mereset status kembali ke bimbingan_proposal).
     */
    public function delete(string $id): void
    {
        if (!Uuid::isValid($id)) {
            Auth::flash('error', 'ID pendaftaran tidak valid.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        try {
            $userId = (string) (Auth::user()['id'] ?? '');
            $result = $this->model->deleteRegistration($id, $userId);
            $this->cleanupS3Keys($result['old_s3_keys'] ?? []);
            Auth::flash('success', 'Data pendaftaran seminar proposal berhasil dihapus.');
        } catch (RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
        } catch (Throwable $e) {
            error_log('Admin PendaftaranSempro::delete error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menghapus pendaftaran seminar proposal.');
        }

        header('Location: ' . BASE_URL . $this->baseRoute);
        exit;
    }

    private function renderForm(bool $isEdit, ?array $registration = null): void
    {
        $oldJson = Auth::pullFlash('old');
        $errorsJson = Auth::pullFlash('errors');

        $this->load->view('views/admin/pendaftaran-sempro/form.php', [
            'isEdit'       => $isEdit,
            'registration' => $registration ?? [],
            'taOptions'    => $this->model->getEligibleTugasAkhirOptions($registration['id'] ?? null),
            'dosenOptions' => $this->model->getDosenOptions(),
            'old'          => $oldJson ? (json_decode($oldJson, true) ?: []) : [],
            'errors'       => $errorsJson ? (json_decode($errorsJson, true) ?: []) : [],
            'baseRoute'    => $this->baseRoute,
            'currentUser'  => Auth::user(),
        ]);
    }

    /**
     * @return array{0: ?string, 1: ?string} [$s3Key, $errorMessage]
     */
    private function handleOptionalDraftUpload(string $taId): array
    {
        if (!isset($_FILES['draft_proposal']) || $_FILES['draft_proposal']['error'] === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }

        $file = $_FILES['draft_proposal'];
        if ((int) $file['error'] !== UPLOAD_ERR_OK) {
            return [null, 'Gagal mengunggah draft proposal (kode error: ' . (int) $file['error'] . ').'];
        }

        $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        $mime = $this->detectMimeType((string) $file['tmp_name'], (string) $file['name']);

        if ($ext !== 'pdf' || $mime !== 'application/pdf') {
            return [null, 'Format draft proposal tidak valid. Hanya file PDF yang diperbolehkan.'];
        }

        if ((int) $file['size'] > self::MAX_DRAFT_BYTES) {
            return [null, 'Ukuran file draft proposal maksimal 10 MB.'];
        }

        $s3Key = 'mahasiswa/draft-proposal/' . $taId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.pdf';

        try {
            S3::uploadFile($s3Key, (string) $file['tmp_name'], $mime);
            return [$s3Key, null];
        } catch (Throwable $e) {
            error_log('Admin PendaftaranSempro::handleOptionalDraftUpload error: ' . $e->getMessage());
            return [null, 'Gagal mengunggah file draft proposal ke S3.'];
        }
    }

    private function cleanupS3Keys(array $keys): void
    {
        foreach ($keys as $key) {
            if (!is_string($key) || trim($key) === '') {
                continue;
            }
            try {
                S3::delete($key);
            } catch (Throwable $e) {
                error_log('Admin PendaftaranSempro::cleanupS3Keys warning: ' . $e->getMessage());
            }
        }
    }

    /**
     * Mendeteksi MIME type file secara aman dengan fallback jika ext-fileinfo tidak aktif.
     *
     * @param string $filePath Path file fisik (tmp_name)
     * @param string $originalName Nama asli file untuk fallback ekstensi
     * @return string
     */
    private function detectMimeType(string $filePath, string $originalName = ''): string
    {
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

        // 5. Fallback pemetaan ekstensi
        $ext = strtolower(pathinfo($originalName !== '' ? $originalName : $filePath, PATHINFO_EXTENSION));
        $extMap = [
            'pdf'  => 'application/pdf',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'webp' => 'image/webp',
        ];

        return $extMap[$ext] ?? 'application/octet-stream';
    }
}
