<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../core/S3.php';
require_once __DIR__ . '/../../models/BimbinganModel.php';

use Ramsey\Uuid\Uuid;

class BimbinganSempro
{
    private BimbinganModel $model;
    private Loader $load;
    private string $tipe = 'sempro';
    private string $baseRoute = '/mahasiswa/sempro/bimbingan';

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
        $this->model = new BimbinganModel();
        $this->load  = new Loader();
    }

    /**
     * Helper validasi profil mahasiswa
     */
    private function getMahasiswaId(): string
    {
        $user = Auth::user();
        $mahasiswaId = $this->model->mahasiswaIdForUser((string) ($user['id'] ?? ''));
        if ($mahasiswaId === null) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }
        return $mahasiswaId;
    }

    /**
     * Menampilkan daftar bimbingan sempro milik mahasiswa
     */
    public function index(): void
    {
        $mahasiswaId = $this->getMahasiswaId();
        $tugasAkhir  = $this->model->getTugasAkhirByMahasiswa($mahasiswaId);

        $bimbinganList = [];
        if ($tugasAkhir !== null) {
            $bimbinganList = $this->model->getBimbinganList((string) $tugasAkhir['id'], $this->tipe);
        }

        $this->load->view('views/mahasiswa/bimbingan-sempro/index.php', [
            'bimbinganList' => $bimbinganList,
            'tugasAkhir'    => $tugasAkhir,
            'baseRoute'     => $this->baseRoute,
            'success'       => Auth::pullFlash('success'),
            'error'         => Auth::pullFlash('error'),
        ]);
    }

    /**
     * Halaman form tambah bimbingan sempro
     */
    public function create(): void
    {
        $mahasiswaId = $this->getMahasiswaId();
        $tugasAkhir  = $this->model->getTugasAkhirByMahasiswa($mahasiswaId);

        if ($tugasAkhir === null) {
            Auth::flash('error', 'Anda belum memiliki tugas akhir yang aktif untuk mengajukan bimbingan.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        $pembimbingId = $this->model->getPembimbingId($mahasiswaId, $tugasAkhir['dosen_pembimbing_id'] ?? null);
        if ($pembimbingId === null) {
            Auth::flash('error', 'Dosen pembimbing belum ditetapkan untuk tugas akhir Anda. Silakan hubungi admin atau tunggu persetujuan dosen.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        $nextTahapan = $this->model->getNextTahapan((string) $tugasAkhir['id'], $this->tipe);

        $this->load->view('views/mahasiswa/bimbingan-sempro/form.php', [
            'isEdit'      => false,
            'tugasAkhir'  => $tugasAkhir,
            'nextTahapan' => $nextTahapan,
            'baseRoute'   => $this->baseRoute,
            'old'         => json_decode((string) Auth::pullFlash('old'), true) ?: [],
            'errors'      => json_decode((string) Auth::pullFlash('errors'), true) ?: [],
            'error'       => Auth::pullFlash('error'),
        ]);
    }

    /**
     * Simpan bimbingan sempro baru
     */
    public function store(): void
    {
        $mahasiswaId = $this->getMahasiswaId();
        $tugasAkhir  = $this->model->getTugasAkhirByMahasiswa($mahasiswaId);

        if ($tugasAkhir === null) {
            Auth::flash('error', 'Tugas akhir tidak ditemukan.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        $pembimbingId = $this->model->getPembimbingId($mahasiswaId, $tugasAkhir['dosen_pembimbing_id'] ?? null);
        if ($pembimbingId === null) {
            Auth::flash('error', 'Dosen pembimbing belum ditetapkan.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        $topikBimbingan   = trim((string) ($_POST['topik_bimbingan'] ?? ''));
        $tanggalBimbingan = trim((string) ($_POST['tanggal_bimbingan'] ?? ''));

        $errors = [];
        if ($topikBimbingan === '') {
            $errors[] = 'Topik bimbingan wajib diisi.';
        } elseif (mb_strlen($topikBimbingan) > 255) {
            $errors[] = 'Topik bimbingan maksimal 255 karakter.';
        }

        if ($tanggalBimbingan === '') {
            $errors[] = 'Tanggal bimbingan wajib diisi.';
        } else {
            $ts = strtotime($tanggalBimbingan);
            if ($ts === false) {
                $errors[] = 'Format tanggal bimbingan tidak valid.';
            } else {
                $tanggalBimbingan = date('Y-m-d H:i:s', $ts);
            }
        }

        if (!isset($_FILES['file_lampiran']) || $_FILES['file_lampiran']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'File lampiran wajib diunggah.';
        } else {
            $file = $_FILES['file_lampiran'];
            $allowedExts = ['pdf', 'doc', 'docx', 'zip', 'rar'];
            $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExts, true)) {
                $errors[] = 'Format file lampiran harus berupa PDF, DOC, DOCX, ZIP, atau RAR.';
            }
            if ($file['size'] > 10 * 1024 * 1024) {
                $errors[] = 'Ukuran file lampiran maksimal 10MB.';
            }
        }

        if (!empty($errors)) {
            Auth::flash('errors', json_encode($errors));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . $this->baseRoute . '/create');
            exit;
        }

        // Upload ke S3
        $fileUrl = '';
        try {
            $ext = strtolower(pathinfo((string) $_FILES['file_lampiran']['name'], PATHINFO_EXTENSION));
            $objectKey = 'bimbingan/sempro/' . Uuid::uuid4()->toString() . '.' . $ext;
            $mimeType = $_FILES['file_lampiran']['type'] ?: 'application/octet-stream';
            S3::uploadFile($objectKey, $_FILES['file_lampiran']['tmp_name'], $mimeType);
            $fileUrl = S3::getUrl($objectKey);
        } catch (\Throwable $e) {
            error_log('BimbinganSempro::store S3 upload error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal mengunggah file lampiran ke server penyimpanan: ' . $e->getMessage());
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . $this->baseRoute . '/create');
            exit;
        }

        $nextTahapan = $this->model->getNextTahapan((string) $tugasAkhir['id'], $this->tipe);

        try {
            $this->model->create([
                'pembimbing_id'     => $pembimbingId,
                'tugas_akhir_id'    => (string) $tugasAkhir['id'],
                'tahun_akademik_id' => (string) $tugasAkhir['tahun_akademik_id'],
                'tahapan'           => $nextTahapan,
                'tipe'              => $this->tipe,
                'tanggal_bimbingan' => $tanggalBimbingan,
                'topik_bimbingan'   => $topikBimbingan,
                'file_lampiran'     => $fileUrl,
            ]);

            Auth::flash('success', 'Bimbingan seminar proposal berhasil diajukan.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        } catch (\Throwable $e) {
            error_log('BimbinganSempro::store save error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menyimpan data bimbingan. Silakan coba kembali.');
            header('Location: ' . BASE_URL . $this->baseRoute . '/create');
            exit;
        }
    }

    /**
     * Halaman detail bimbingan sempro (menampilkan seluruh data, tugas_akhir, tahun_akademik)
     */
    public function detail(string $id): void
    {
        $mahasiswaId = $this->getMahasiswaId();
        $bimbingan   = $this->model->getBimbinganById($id, $this->tipe, $mahasiswaId);

        if ($bimbingan === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        $this->load->view('views/mahasiswa/bimbingan-sempro/detail.php', [
            'bimbingan' => $bimbingan,
            'baseRoute' => $this->baseRoute,
        ]);
    }

    /**
     * Halaman form edit bimbingan sempro
     */
    public function edit(string $id): void
    {
        $mahasiswaId = $this->getMahasiswaId();
        $bimbingan   = $this->model->getBimbinganById($id, $this->tipe, $mahasiswaId);

        if ($bimbingan === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        // Aturan: Jika status sudah diterima, tidak bisa diupdate
        if (!BimbinganModel::canModify((string) $bimbingan['status'])) {
            Auth::flash('error', 'Bimbingan yang sudah diterima tidak dapat diubah.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        $tugasAkhir = $this->model->getTugasAkhirByMahasiswa($mahasiswaId);

        $this->load->view('views/mahasiswa/bimbingan-sempro/form.php', [
            'isEdit'     => true,
            'bimbingan'  => $bimbingan,
            'tugasAkhir' => $tugasAkhir,
            'baseRoute'  => $this->baseRoute,
            'old'        => json_decode((string) Auth::pullFlash('old'), true) ?: [],
            'errors'     => json_decode((string) Auth::pullFlash('errors'), true) ?: [],
            'error'      => Auth::pullFlash('error'),
        ]);
    }

    /**
     * Proses perbarui bimbingan sempro
     */
    public function update(string $id): void
    {
        $mahasiswaId = $this->getMahasiswaId();
        $bimbingan   = $this->model->getBimbinganById($id, $this->tipe, $mahasiswaId);

        if ($bimbingan === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        // Aturan: Jika status sudah diterima, tidak bisa diupdate
        if (!BimbinganModel::canModify((string) $bimbingan['status'])) {
            Auth::flash('error', 'Bimbingan yang sudah diterima tidak dapat diubah.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        $topikBimbingan   = trim((string) ($_POST['topik_bimbingan'] ?? ''));
        $tanggalBimbingan = trim((string) ($_POST['tanggal_bimbingan'] ?? ''));

        $errors = [];
        if ($topikBimbingan === '') {
            $errors[] = 'Topik bimbingan wajib diisi.';
        } elseif (mb_strlen($topikBimbingan) > 255) {
            $errors[] = 'Topik bimbingan maksimal 255 karakter.';
        }

        if ($tanggalBimbingan === '') {
            $errors[] = 'Tanggal bimbingan wajib diisi.';
        } else {
            $ts = strtotime($tanggalBimbingan);
            if ($ts === false) {
                $errors[] = 'Format tanggal bimbingan tidak valid.';
            } else {
                $tanggalBimbingan = date('Y-m-d H:i:s', $ts);
            }
        }

        // Lampiran opsional saat update
        $fileUrl = null;
        if (isset($_FILES['file_lampiran']) && $_FILES['file_lampiran']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['file_lampiran'];
            $allowedExts = ['pdf', 'doc', 'docx', 'zip', 'rar'];
            $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExts, true)) {
                $errors[] = 'Format file lampiran harus berupa PDF, DOC, DOCX, ZIP, atau RAR.';
            }
            if ($file['size'] > 10 * 1024 * 1024) {
                $errors[] = 'Ukuran file lampiran maksimal 10MB.';
            }

            if (empty($errors)) {
                try {
                    $objectKey = 'bimbingan/sempro/' . Uuid::uuid4()->toString() . '.' . $ext;
                    $mimeType = $file['type'] ?: 'application/octet-stream';
                    S3::uploadFile($objectKey, $file['tmp_name'], $mimeType);
                    $fileUrl = S3::getUrl($objectKey);
                } catch (\Throwable $e) {
                    error_log('BimbinganSempro::update S3 upload error: ' . $e->getMessage());
                    $errors[] = 'Gagal mengunggah file lampiran baru ke server: ' . $e->getMessage();
                }
            }
        }

        if (!empty($errors)) {
            Auth::flash('errors', json_encode($errors));
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . $id . '/edit');
            exit;
        }

        try {
            $updateData = [
                'topik_bimbingan'   => $topikBimbingan,
                'tanggal_bimbingan' => $tanggalBimbingan,
            ];
            if ($fileUrl !== null) {
                $updateData['file_lampiran'] = $fileUrl;
            }

            // Jika status ditolak, otomatis pending kembali
            $this->model->update($id, $updateData, (string) $bimbingan['status']);

            Auth::flash('success', 'Bimbingan seminar proposal berhasil diperbarui.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        } catch (\Throwable $e) {
            error_log('BimbinganSempro::update error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal memperbarui data bimbingan. Silakan coba kembali.');
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . $id . '/edit');
            exit;
        }
    }

    /**
     * Hapus bimbingan sempro (hanya jika belum 'diterima')
     */
    public function delete(string $id): void
    {
        $mahasiswaId = $this->getMahasiswaId();
        $bimbingan   = $this->model->getBimbinganById($id, $this->tipe, $mahasiswaId);

        if ($bimbingan === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        // Aturan: Jika status sudah diterima, tidak bisa dihapus
        if (!BimbinganModel::canModify((string) $bimbingan['status'])) {
            Auth::flash('error', 'Bimbingan yang sudah diterima tidak dapat dihapus.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        try {
            $this->model->delete($id);
            Auth::flash('success', 'Bimbingan seminar proposal berhasil dihapus.');
        } catch (\Throwable $e) {
            error_log('BimbinganSempro::delete error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menghapus data bimbingan.');
        }

        header('Location: ' . BASE_URL . $this->baseRoute);
        exit;
    }
}

