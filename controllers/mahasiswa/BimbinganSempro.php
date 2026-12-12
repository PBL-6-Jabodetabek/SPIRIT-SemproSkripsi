<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../core/S3.php';
require_once __DIR__ . '/../../models/MahasiswaBimbinganSemproModel.php';

use Ramsey\Uuid\Uuid;

class BimbinganSempro
{
    private MahasiswaBimbinganSemproModel $model;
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
        $this->model = new MahasiswaBimbinganSemproModel();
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
     * Periksa apakah tugas akhir berada pada tahap yang diperbolehkan menambah bimbingan sempro.
     * Mahasiswa yang sudah di-ACC pembimbing (siap daftar seminar, belum mendaftar) tetap boleh bimbingan lagi.
     */
    private function isAllowedToCreateBimbingan(array $tugasAkhir): bool
    {
        $status = (string) ($tugasAkhir['status'] ?? '');
        if (in_array($status, ['bimbingan_proposal', 'revisi_proposal'], true)) {
            return true;
        }

        return $status === 'pengajuan_seminar'
            && (string) ($tugasAkhir['sempro_approval_status'] ?? '') === 'disetujui'
            && empty($tugasAkhir['sempro_registered_at']);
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

        if (!$this->isAllowedToCreateBimbingan($tugasAkhir)) {
            Auth::flash('error', 'Anda belum berada pada tahap bimbingan seminar proposal.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        $pembimbingId = $this->model->getPembimbingId($mahasiswaId, $tugasAkhir['dosen_pembimbing_id'] ?? null);
        if ($pembimbingId === null) {
            Auth::flash('error', 'Dosen pembimbing belum ditetapkan untuk tugas akhir Anda. Silakan hubungi admin atau tunggu persetujuan dosen.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        // Cek apakah ada bimbingan sebelumnya yang belum diterima (status pending)
        $unaccepted = $this->model->getUnacceptedBimbingan((string) $tugasAkhir['id'], $this->tipe);
        if ($unaccepted !== null) {
            Auth::flash('error', 'Bimbingan tahap ' . $unaccepted['tahapan'] . ' masih menunggu persetujuan dosen pembimbing. Anda baru dapat menambah bimbingan setelah bimbingan sebelumnya diterima.');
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

        if (!$this->isAllowedToCreateBimbingan($tugasAkhir)) {
            Auth::flash('error', 'Anda belum berada pada tahap bimbingan seminar proposal.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        $pembimbingId = $this->model->getPembimbingId($mahasiswaId, $tugasAkhir['dosen_pembimbing_id'] ?? null);
        if ($pembimbingId === null) {
            Auth::flash('error', 'Dosen pembimbing belum ditetapkan.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        // Cek apakah ada bimbingan sebelumnya yang belum diterima (status pending)
        $unaccepted = $this->model->getUnacceptedBimbingan((string) $tugasAkhir['id'], $this->tipe);
        if ($unaccepted !== null) {
            Auth::flash('error', 'Bimbingan tahap ' . $unaccepted['tahapan'] . ' masih menunggu persetujuan dosen pembimbing. Anda baru dapat menambah bimbingan setelah bimbingan sebelumnya diterima.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        $lokasi           = trim((string) ($_POST['lokasi'] ?? ''));
        $tujuan           = trim((string) ($_POST['tujuan'] ?? ''));
        $hasil            = trim((string) ($_POST['hasil'] ?? ''));
        $biayaRaw         = trim((string) ($_POST['biaya'] ?? ''));
        if ($biayaRaw === '') {
            $biayaRaw = '0';
        }
        $tanggalBimbingan = trim((string) ($_POST['tanggal_bimbingan'] ?? ''));

        $errors = [];
        if ($lokasi === '') {
            $errors[] = 'Lokasi bimbingan wajib diisi.';
        } elseif (mb_strlen($lokasi) > 255) {
            $errors[] = 'Lokasi bimbingan maksimal 255 karakter.';
        }

        if ($tujuan === '') {
            $errors[] = 'Tujuan bimbingan wajib diisi.';
        }

        if ($hasil === '') {
            $errors[] = 'Hasil bimbingan wajib diisi.';
        }

        if ($biayaRaw === '' || !is_numeric($biayaRaw) || (float) $biayaRaw < 0 || (float) $biayaRaw > 9999999999.99) {
            $errors[] = 'Biaya bimbingan wajib diisi dengan angka valid (minimal 0).';
        }
        $biaya = is_numeric($biayaRaw) ? number_format((float) $biayaRaw, 2, '.', '') : '0.00';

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

        if (!empty($errors)) {
            Auth::flash('errors', json_encode($errors));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . $this->baseRoute . '/create');
            exit;
        }

        $nextTahapan = $this->model->getNextTahapan((string) $tugasAkhir['id'], $this->tipe);

        $wasSemproApproved = (string) ($tugasAkhir['status'] ?? '') === 'pengajuan_seminar'
            && (string) ($tugasAkhir['sempro_approval_status'] ?? '') === 'disetujui'
            && empty($tugasAkhir['sempro_registered_at']);

        try {
            $this->model->create([
                'pembimbing_id'     => $pembimbingId,
                'tugas_akhir_id'    => (string) $tugasAkhir['id'],
                'tahun_akademik_id' => (string) $tugasAkhir['tahun_akademik_id'],
                'tahapan'           => $nextTahapan,
                'tipe'              => $this->tipe,
                'tanggal_bimbingan' => $tanggalBimbingan,
                'lokasi'            => $lokasi,
                'tujuan'            => $tujuan,
                'hasil'             => $hasil,
                'biaya'             => $biaya,
            ]);

            if ($wasSemproApproved) {
                Auth::flash('success', 'Bimbingan seminar proposal berhasil diajukan. Silakan unggah ulang draft proposal terbaru lalu kirim ulang pengajuan seminar proposal ke dosen pembimbing.');
            } else {
                Auth::flash('success', 'Bimbingan seminar proposal berhasil diajukan.');
            }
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
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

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
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        $mahasiswaId = $this->getMahasiswaId();
        $bimbingan   = $this->model->getBimbinganById($id, $this->tipe, $mahasiswaId);

        if ($bimbingan === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        // Aturan: Jika status sudah diterima, tidak bisa diupdate
        if (!MahasiswaBimbinganSemproModel::canModify((string) $bimbingan['status'])) {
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
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        $mahasiswaId = $this->getMahasiswaId();
        $bimbingan   = $this->model->getBimbinganById($id, $this->tipe, $mahasiswaId);

        if ($bimbingan === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        // Aturan: Jika status sudah diterima, tidak bisa diupdate
        if (!MahasiswaBimbinganSemproModel::canModify((string) $bimbingan['status'])) {
            Auth::flash('error', 'Bimbingan yang sudah diterima tidak dapat diubah.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        $lokasi           = trim((string) ($_POST['lokasi'] ?? ''));
        $tujuan           = trim((string) ($_POST['tujuan'] ?? ''));
        $hasil            = trim((string) ($_POST['hasil'] ?? ''));
        $biayaRaw         = trim((string) ($_POST['biaya'] ?? ''));
        if ($biayaRaw === '') {
            $biayaRaw = '0';
        }
        $tanggalBimbingan = trim((string) ($_POST['tanggal_bimbingan'] ?? ''));

        $errors = [];
        if ($lokasi === '') {
            $errors[] = 'Lokasi bimbingan wajib diisi.';
        } elseif (mb_strlen($lokasi) > 255) {
            $errors[] = 'Lokasi bimbingan maksimal 255 karakter.';
        }

        if ($tujuan === '') {
            $errors[] = 'Tujuan bimbingan wajib diisi.';
        }

        if ($hasil === '') {
            $errors[] = 'Hasil bimbingan wajib diisi.';
        }

        if ($biayaRaw === '' || !is_numeric($biayaRaw) || (float) $biayaRaw < 0 || (float) $biayaRaw > 9999999999.99) {
            $errors[] = 'Biaya bimbingan wajib diisi dengan angka valid (minimal 0).';
        }
        $biaya = is_numeric($biayaRaw) ? number_format((float) $biayaRaw, 2, '.', '') : '0.00';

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

        if (!empty($errors)) {
            Auth::flash('errors', json_encode($errors));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . $id . '/edit');
            exit;
        }

        try {
            $updateData = [
                'lokasi'            => $lokasi,
                'tujuan'            => $tujuan,
                'hasil'             => $hasil,
                'biaya'             => $biaya,
                'tanggal_bimbingan' => $tanggalBimbingan,
            ];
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
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        $mahasiswaId = $this->getMahasiswaId();
        $bimbingan   = $this->model->getBimbinganById($id, $this->tipe, $mahasiswaId);

        if ($bimbingan === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        // Aturan: Jika status sudah diterima, tidak bisa dihapus
        if ((string) $bimbingan['status'] === 'diterima') {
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




