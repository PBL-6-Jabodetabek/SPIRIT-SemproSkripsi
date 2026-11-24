<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../core/S3.php';
require_once __DIR__ . '/../../models/MahasiswaRevisiSemproModel.php';

class RevisiSempro
{
    private MahasiswaRevisiSemproModel $model;
    private Loader $load;
    private const MAX_FILE_BYTES = 10 * 1024 * 1024; // 10 MB

    public function __construct()
    {
        Auth::startSession();

        if (!Auth::check()) {
            Auth::flash('login_error', 'Silakan login terlebih dahulu.');
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        if (!Auth::hasRole('mahasiswa')) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }

        $this->model = new MahasiswaRevisiSemproModel();
        $this->load  = new Loader();
    }

    /**
     * Halaman utama Revisi Seminar Proposal Mahasiswa.
     */
    public function index(): void
    {
        $user = Auth::user();
        $mahasiswaId = $this->model->mahasiswaIdForUser((string) ($user['id'] ?? ''));

        if ($mahasiswaId === null) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }

        $tugasAkhir = $this->model->getTugasAkhir($mahasiswaId);
        $catatanPenguji = [];
        $revisiSempro = null;
        $isEligible = false;

        if ($tugasAkhir !== null) {
            $statusTa = (string) ($tugasAkhir['status_ta'] ?? '');
            $isEligible = in_array($statusTa, ['revisi_proposal', 'bimbingan_skripsi'], true);
            $catatanPenguji = $this->model->getCatatanPenguji((string) $tugasAkhir['tugas_akhir_id']);
            $revisiSempro = $this->model->getRevisiSempro((string) $tugasAkhir['tugas_akhir_id']);
        }

        $this->load->view('views/mahasiswa/revisi-sempro/index.php', [
            'currentUser'    => $user,
            'tugasAkhir'     => $tugasAkhir,
            'catatanPenguji' => $catatanPenguji,
            'revisiSempro'   => $revisiSempro,
            'isEligible'     => $isEligible,
            'success'        => Auth::pullFlash('success'),
            'error'          => Auth::pullFlash('error'),
        ]);
    }

    /**
     * Proses pengajuan / update hasil revisi proposal oleh mahasiswa.
     */
    public function ajukan(): void
    {
        $user = Auth::user();
        $userId = (string) ($user['id'] ?? '');
        $mahasiswaId = $this->model->mahasiswaIdForUser($userId);

        if ($mahasiswaId === null) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }

        $tugasAkhir = $this->model->getTugasAkhir($mahasiswaId);
        if ($tugasAkhir === null) {
            Auth::flash('error', 'Data tugas akhir tidak ditemukan.');
            header('Location: ' . BASE_URL . '/mahasiswa/sempro/revisi');
            exit;
        }

        $statusTa = (string) ($tugasAkhir['status_ta'] ?? '');
        if ($statusTa !== 'revisi_proposal') {
            Auth::flash('error', 'Pengajuan revisi hanya dapat dilakukan pada tahap revisi proposal.');
            header('Location: ' . BASE_URL . '/mahasiswa/sempro/revisi');
            exit;
        }

        $dosenId = (string) ($tugasAkhir['dosen_pembimbing_id'] ?? '');
        if ($dosenId === '') {
            Auth::flash('error', 'Dosen pembimbing belum ditetapkan untuk tugas akhir ini.');
            header('Location: ' . BASE_URL . '/mahasiswa/sempro/revisi');
            exit;
        }

        $catatan = trim((string) ($_POST['catatan_perubahan'] ?? ''));
        if ($catatan === '') {
            Auth::flash('error', 'Field catatan apa saja yang diubah wajib diisi.');
            header('Location: ' . BASE_URL . '/mahasiswa/sempro/revisi');
            exit;
        }

        if (!isset($_FILES['proposal']) || $_FILES['proposal']['error'] === UPLOAD_ERR_NO_FILE) {
            Auth::flash('error', 'File dokumen draft hasil revisi wajib diunggah.');
            header('Location: ' . BASE_URL . '/mahasiswa/sempro/revisi');
            exit;
        }

        $file = $_FILES['proposal'];
        if ((int) $file['error'] !== UPLOAD_ERR_OK) {
            Auth::flash('error', 'Gagal mengunggah file (kode error: ' . (int) $file['error'] . ').');
            header('Location: ' . BASE_URL . '/mahasiswa/sempro/revisi');
            exit;
        }

        $ext  = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        $mime = $this->detectMimeType((string) $file['tmp_name'], (string) $file['name']);

        if ($ext !== 'pdf' || $mime !== 'application/pdf') {
            Auth::flash('error', 'Format file dokumen tidak valid. Hanya file PDF yang diperbolehkan.');
            header('Location: ' . BASE_URL . '/mahasiswa/sempro/revisi');
            exit;
        }

        if ((int) $file['size'] > self::MAX_FILE_BYTES) {
            Auth::flash('error', 'Ukuran file draft revisi maksimal 10MB.');
            header('Location: ' . BASE_URL . '/mahasiswa/sempro/revisi');
            exit;
        }

        $s3Key = 'mahasiswa/revisi-sempro/' . (string) $tugasAkhir['tugas_akhir_id'] . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.pdf';

        try {
            S3::uploadFile($s3Key, (string) $file['tmp_name'], $mime);
        } catch (Throwable $e) {
            error_log('RevisiSempro::ajukan S3 upload error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal mengunggah dokumen revisi ke penyimpanan cloud. Silakan coba kembali.');
            header('Location: ' . BASE_URL . '/mahasiswa/sempro/revisi');
            exit;
        }

        try {
            $oldFilePath = $this->model->ajukanRevisi(
                (string) $tugasAkhir['tugas_akhir_id'],
                $dosenId,
                $s3Key,
                $catatan,
                $userId
            );

            // Jika ada draft revisi lama yang digantikan, bersihkan dari S3
            if ($oldFilePath !== null) {
                try {
                    S3::delete($oldFilePath);
                } catch (Throwable $cleanupErr) {
                    error_log('RevisiSempro::ajukan old S3 cleanup error: ' . $cleanupErr->getMessage());
                }
            }

            Auth::flash('success', 'Draft hasil revisi proposal berhasil diajukan ke Dosen Pembimbing.');
        } catch (Throwable $e) {
            error_log('RevisiSempro::ajukan DB error: ' . $e->getMessage());
            try {
                S3::delete($s3Key);
            } catch (Throwable $cleanupErr) {
                error_log('RevisiSempro::ajukan rollback S3 error: ' . $cleanupErr->getMessage());
            }

            Auth::flash('error', 'Gagal menyimpan pengajuan revisi: ' . $e->getMessage());
        }

        header('Location: ' . BASE_URL . '/mahasiswa/sempro/revisi');
        exit;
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
