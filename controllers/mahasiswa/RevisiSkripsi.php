<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/MahasiswaRevisiSkripsiModel.php';

class RevisiSkripsi
{
    private MahasiswaRevisiSkripsiModel $model;
    private Loader $load;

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
        $unlockedStages = ['bimbingan_skripsi', 'sidang_skripsi', 'revisi_skripsi', 'lulus', 'tidak_lulus'];
        $statusTa = (string) ($tugasAkhir['status_ta'] ?? '');
        if ($tugasAkhir === null || !in_array($statusTa, $unlockedStages, true)) {
            $this->load->view('views/mahasiswa/skripsi-gate.php', [
                'page'          => 'revisi-skripsi',
                'title'         => 'Revisi Sidang Skripsi Terkunci - SPIRIT Academic',
                'gateTitle'     => 'Revisi Sidang Skripsi Belum Tersedia',
                'currentStatus' => $statusTa,
                'judul'         => (string) ($tugasAkhir['judul'] ?? ''),
            ]);
            return;
        }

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
     * Proses pengajuan / update catatan revisi skripsi oleh mahasiswa.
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

        $ketuaPenguji = $this->model->getKetuaPenguji((string) $tugasAkhir['tugas_akhir_id']);
        $dosenId = (string) ($ketuaPenguji['dosen_id'] ?? '');
        if ($dosenId === '') {
            Auth::flash('error', 'Dosen Ketua Penguji belum ditetapkan untuk sidang skripsi tugas akhir ini.');
            header('Location: ' . BASE_URL . '/mahasiswa/skripsi/revisi');
            exit;
        }

        $catatan = trim((string) ($_POST['catatan_perubahan'] ?? ''));
        if ($catatan === '') {
            Auth::flash('error', 'Field catatan apa saja yang diubah wajib diisi.');
            header('Location: ' . BASE_URL . '/mahasiswa/skripsi/revisi');
            exit;
        }

        try {
            $this->model->ajukanRevisi(
                (string) $tugasAkhir['tugas_akhir_id'],
                $dosenId,
                $catatan,
                $userId
            );

            Auth::flash('success', 'Catatan hasil revisi skripsi berhasil diajukan ke Dosen Ketua Penguji.');
        } catch (Throwable $e) {
            error_log('RevisiSkripsi::ajukan DB error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menyimpan pengajuan revisi: ' . $e->getMessage());
        }

        header('Location: ' . BASE_URL . '/mahasiswa/skripsi/revisi');
        exit;
    }
}
