<?php
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/MahasiswaBimbinganSemproModel.php';
require_once __DIR__ . '/../../models/MahasiswaBimbinganSkripsiModel.php';
require_once __DIR__ . '/../../models/ProfileModel.php';

/**
 * Controller halaman log bimbingan mahasiswa.
 *
 * Hanya memilih model yang sudah ada berdasarkan ?tipe= lalu meneruskan data
 * ke view. Tidak ada query baru di sini; seluruh pengambilan data memakai
 * method yang sudah tersedia di MahasiswaBimbinganSemproModel / SkripsiModel.
 */
class Bimbingan
{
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
        $this->load = new Loader();
    }

    public function index(): void
    {
        $tipe = strtolower(trim((string) ($_GET['tipe'] ?? 'sempro')));
        $tipe = in_array($tipe, ['sempro', 'skripsi'], true) ? $tipe : 'sempro';

        $model = $tipe === 'skripsi'
            ? new MahasiswaBimbinganSkripsiModel()
            : new MahasiswaBimbinganSemproModel();

        $user = Auth::user();
        $mahasiswaId = $model->mahasiswaIdForUser((string) ($user['id'] ?? ''));
        $tugasAkhir = $mahasiswaId !== null
            ? $model->getTugasAkhirByMahasiswa($mahasiswaId)
            : null;

        $bimbinganList = $tugasAkhir !== null
            ? $model->getBimbinganList((string) $tugasAkhir['id'], $tipe)
            : [];

        $profile = (new ProfileModel())->getProfile((string) ($user['id'] ?? ''));

        $this->load->view('views/mahasiswa/bimbingan/index.php', [
            'tipe' => $tipe,
            'tipeBimbingan' => $tipe,
            'mahasiswa' => $profile,
            'profile' => $profile,
            'tugasAkhir' => $tugasAkhir,
            'bimbinganList' => $bimbinganList,
            'baseRoute' => $tipe === 'skripsi'
                ? '/mahasiswa/skripsi/bimbingan'
                : '/mahasiswa/sempro/bimbingan',
            'old' => json_decode((string) Auth::pullFlash('old'), true) ?: [],
            'errors' => json_decode((string) Auth::pullFlash('errors'), true) ?: [],
            'success' => Auth::pullFlash('success'),
            'error' => Auth::pullFlash('error'),
            'currentUser' => $user,
        ]);
    }
}
