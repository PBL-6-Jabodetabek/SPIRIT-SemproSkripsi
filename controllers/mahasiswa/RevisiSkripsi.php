<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../core/S3.php';
require_once __DIR__ . '/../../models/MahasiswaRevisiSkripsiModel.php';

class RevisiSkripsi
{
    private MahasiswaRevisiSkripsiModel $model;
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

        $this->model = new MahasiswaRevisiSkripsiModel();
        $this->load  = new Loader();
    }

    /**
     * Halaman utama Revisi Sidang Skripsi Mahasiswa.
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
        $revisiSkripsi = null;
        $isEligible = false;

        if ($tugasAkhir !== null) {
            $statusTa = (string) ($tugasAkhir['status_ta'] ?? '');
            $isEligible = in_array($statusTa, ['revisi_skripsi', 'lulus'], true);
            $catatanPenguji = $this->model->getCatatanPenguji((string) $tugasAkhir['tugas_akhir_id']);
            $revisiSkripsi = $this->model->getRevisiSkripsi((string) $tugasAkhir['tugas_akhir_id']);
        }

        $this->load->view('views/mahasiswa/revisi-skripsi/index.php', [
            'currentUser'    => $user,
            'tugasAkhir'     => $tugasAkhir,
            'catatanPenguji' => $catatanPenguji,
            'revisiSkripsi'  => $revisiSkripsi,
            'isEligible'     => $isEligible,
            'success'        => Auth::pullFlash('success'),
            'error'          => Auth::pullFlash('error'),
        ]);
    }

    /**
     * Proses pengajuan / update hasil revisi skripsi oleh mahasiswa.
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
            header('Location: ' . BASE_URL . '/mahasiswa/skripsi/revisi');
            exit;
        }

        $statusTa = (string) ($tugasAkhir['status_ta'] ?? '');
        if ($statusTa !== 'revisi_skripsi') {
            Auth::flash('error', 'Pengajuan revisi hanya dapat dilakukan pada tahap revisi skripsi.');
            header('Location: ' . BASE_URL . '/mahasiswa/skripsi/revisi');
            exit;
        }

        $dosenId = (string) ($tugasAkhir['dosen_pembimbing_id'] ?? '');
        if ($dosenId === '') {
            Auth::flash('error', 'Dosen pembimbing belum ditetapkan untuk tugas akhir ini.');
            header('Location: ' . BASE_URL . '/mahasiswa/skripsi/revisi');
            exit;
        }

        $catatan = trim((string) ($_POST['catatan_perubahan'] ?? ''));
        if ($catatan === '') {
            Auth::flash('error', 'Field catatan apa saja yang diubah wajib diisi.');
            header('Location: ' . BASE_URL . '/mahasiswa/skripsi/revisi');
            exit;
        }

        if (!isset($_FILES['draft_skripsi']) || $_FILES['draft_skripsi']['error'] === UPLOAD_ERR_NO_FILE) {
            Auth::flash('error', 'File dokumen draft hasil revisi wajib diunggah.');
            header('Location: ' . BASE_URL . '/mahasiswa/skripsi/revisi');
            exit;
        }

        $file = $_FILES['draft_skripsi'];
        if ((int) $file['error'] !== UPLOAD_ERR_OK) {
            Auth::flash('error', 'Gagal mengunggah file (kode error: ' . (int) $file['error'] . ').');
            header('Location: ' . BASE_URL . '/mahasiswa/skripsi/revisi');
            exit;
        }

        $ext  = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file((string) $file['tmp_name']);

        if ($ext !== 'pdf' || $mime !== 'application/pdf') {
            Auth::flash('error', 'Format file dokumen tidak valid. Hanya file PDF yang diperbolehkan.');
            header('Location: ' . BASE_URL . '/mahasiswa/skripsi/revisi');
            exit;
        }

        if ((int) $file['size'] > self::MAX_FILE_BYTES) {
            Auth::flash('error', 'Ukuran file draft revisi maksimal 10MB.');
            header('Location: ' . BASE_URL . '/mahasiswa/skripsi/revisi');
            exit;
        }

        $s3Key = 'mahasiswa/revisi-skripsi/' . (string) $tugasAkhir['tugas_akhir_id'] . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.pdf';

        try {
            S3::uploadFile($s3Key, (string) $file['tmp_name'], $mime);
        } catch (Throwable $e) {
            error_log('RevisiSkripsi::ajukan S3 upload error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal mengunggah dokumen revisi ke penyimpanan cloud. Silakan coba kembali.');
            header('Location: ' . BASE_URL . '/mahasiswa/skripsi/revisi');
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
                    error_log('RevisiSkripsi::ajukan old S3 cleanup error: ' . $cleanupErr->getMessage());
                }
            }

            Auth::flash('success', 'Draft hasil revisi skripsi berhasil diajukan ke Dosen Pembimbing.');
        } catch (Throwable $e) {
            error_log('RevisiSkripsi::ajukan DB error: ' . $e->getMessage());
            try {
                S3::delete($s3Key);
            } catch (Throwable $cleanupErr) {
                error_log('RevisiSkripsi::ajukan rollback S3 error: ' . $cleanupErr->getMessage());
            }

            Auth::flash('error', 'Gagal menyimpan pengajuan revisi: ' . $e->getMessage());
        }

        header('Location: ' . BASE_URL . '/mahasiswa/skripsi/revisi');
        exit;
    }
}
