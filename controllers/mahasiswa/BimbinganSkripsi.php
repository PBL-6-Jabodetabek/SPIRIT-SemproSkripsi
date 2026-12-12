<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../core/S3.php';
require_once __DIR__ . '/../../models/MahasiswaBimbinganSkripsiModel.php';

use Ramsey\Uuid\Uuid;

class BimbinganSkripsi
{
    private MahasiswaBimbinganSkripsiModel $model;
    private Loader $load;
    private string $tipe = 'skripsi';
    private string $baseRoute = '/mahasiswa/skripsi/bimbingan';
    private int $minimumBimbingan = 10;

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
        $this->model = new MahasiswaBimbinganSkripsiModel();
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
     * Menampilkan daftar bimbingan skripsi milik mahasiswa
     */
    public function index(): void
    {
        $mahasiswaId = $this->getMahasiswaId();
        $tugasAkhir  = $this->model->getTugasAkhirByMahasiswa($mahasiswaId);

        $unlockedStages = ['bimbingan_skripsi', 'sidang_skripsi', 'revisi_skripsi', 'lulus', 'tidak_lulus'];
        $statusTa = (string) ($tugasAkhir['status'] ?? '');
        if ($tugasAkhir === null || !in_array($statusTa, $unlockedStages, true)) {
            $this->load->view('views/mahasiswa/skripsi-gate.php', [
                'page'          => 'bimbingan-skripsi',
                'title'         => 'Bimbingan Skripsi Terkunci - SPIRIT Academic',
                'gateTitle'     => 'Bimbingan Skripsi Belum Tersedia',
                'currentStatus' => $statusTa,
                'judul'         => (string) ($tugasAkhir['judul'] ?? ''),
            ]);
            return;
        }

        $bimbinganList = $this->model->getBimbinganList((string) $tugasAkhir['id'], $this->tipe);
        $minimumBimbingan = $this->model->getMinimumBimbingan((string) $tugasAkhir['id'], $this->minimumBimbingan);

        $this->load->view('views/mahasiswa/bimbingan-skripsi/index.php', [
            'bimbinganList'    => $bimbinganList,
            'tugasAkhir'       => $tugasAkhir,
            'baseRoute'        => $this->baseRoute,
            'minimumBimbingan' => $minimumBimbingan,
            'success'          => Auth::pullFlash('success'),
            'error'            => Auth::pullFlash('error'),
        ]);
    }

    /**
     * Halaman form tambah bimbingan skripsi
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

        $isSkripsiStage = in_array((string) ($tugasAkhir['status'] ?? ''), ['bimbingan_skripsi', 'revisi_skripsi'], true);
        if (!$isSkripsiStage) {
            Auth::flash('error', 'Anda belum berada pada tahap bimbingan skripsi.');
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
            Auth::flash('error', 'Bimbingan sebelumnya masih menunggu persetujuan dosen pembimbing. Anda baru dapat menambah bimbingan setelah bimbingan sebelumnya diterima.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        $nextTahapan = $this->model->getNextTahapan((string) $tugasAkhir['id'], $this->tipe);

        $this->load->view('views/mahasiswa/bimbingan-skripsi/form.php', [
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
     * Simpan bimbingan skripsi baru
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

        $isSkripsiStage = in_array((string) ($tugasAkhir['status'] ?? ''), ['bimbingan_skripsi', 'revisi_skripsi'], true);
        if (!$isSkripsiStage && php_sapi_name() !== 'cli') {
            Auth::flash('error', 'Anda belum berada pada tahap bimbingan skripsi.');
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
            Auth::flash('error', 'Bimbingan sebelumnya masih menunggu persetujuan dosen pembimbing. Anda baru dapat menambah bimbingan setelah bimbingan sebelumnya diterima.');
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

        $isSkripsiStage = in_array((string) ($tugasAkhir['status'] ?? ''), ['bimbingan_skripsi', 'revisi_skripsi'], true);
        if (!$isSkripsiStage) {
            Auth::flash('error', 'Anda belum berada pada tahap bimbingan skripsi.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        $nextTahapan = $this->model->getNextTahapan((string) $tugasAkhir['id'], $this->tipe);

        $wasSkripsiApproved = (string) ($tugasAkhir['status'] ?? '') === 'bimbingan_skripsi'
            && (string) ($tugasAkhir['skripsi_approval_status'] ?? '') === 'disetujui'
            && empty($tugasAkhir['skripsi_registered_at']);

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

            if ($wasSkripsiApproved) {
                Auth::flash('success', 'Bimbingan skripsi berhasil diajukan. Status persetujuan sidang skripsi telah direset; silakan ajukan kembali persetujuan ke dosen pembimbing sebelum mendaftar Sidang Skripsi.');
            } else {
                Auth::flash('success', 'Bimbingan skripsi berhasil diajukan.');
            }
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        } catch (\Throwable $e) {
            error_log('BimbinganSkripsi::store save error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menyimpan data bimbingan. Silakan coba kembali.');
            header('Location: ' . BASE_URL . $this->baseRoute . '/create');
            exit;
        }
    }

    /**
     * Halaman detail bimbingan skripsi (menampilkan seluruh data, tugas_akhir, tahun_akademik)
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

        $this->load->view('views/mahasiswa/bimbingan-skripsi/detail.php', [
            'bimbingan' => $bimbingan,
            'baseRoute' => $this->baseRoute,
        ]);
    }

    /**
     * Halaman form edit bimbingan skripsi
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
        if (!MahasiswaBimbinganSkripsiModel::canModify((string) $bimbingan['status'])) {
            Auth::flash('error', 'Bimbingan yang sudah diterima tidak dapat diubah.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        $tugasAkhir = $this->model->getTugasAkhirByMahasiswa($mahasiswaId);

        $this->load->view('views/mahasiswa/bimbingan-skripsi/form.php', [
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
     * Proses perbarui bimbingan skripsi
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
        if (!MahasiswaBimbinganSkripsiModel::canModify((string) $bimbingan['status'])) {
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

            Auth::flash('success', 'Bimbingan skripsi berhasil diperbarui.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        } catch (\Throwable $e) {
            error_log('BimbinganSkripsi::update error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal memperbarui data bimbingan. Silakan coba kembali.');
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . $id . '/edit');
            exit;
        }
    }

    /**
     * Hapus bimbingan skripsi (hanya jika belum 'diterima')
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
            Auth::flash('success', 'Bimbingan skripsi berhasil dihapus.');
        } catch (\Throwable $e) {
            error_log('BimbinganSkripsi::delete error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menghapus data bimbingan.');
        }

        header('Location: ' . BASE_URL . $this->baseRoute);
        exit;
    }
}




