<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/AdminPenjadwalanModel.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class Penjadwalan
{
    private AdminPenjadwalanModel $model;
    private Loader $load;
    private string $baseRoute = '/admin/penjadwalan';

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

        $this->model = new AdminPenjadwalanModel();
        $this->load  = new Loader();
    }

    /**
     * Menampilkan halaman utama penjadwalan (form tambah/edit dan tabel daftar jadwal).
     */
    public function index(): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $editId = trim((string) ($_GET['edit'] ?? ''));
        $preselectTaId = trim((string) ($_GET['tugas_akhir_id'] ?? ''));

        $editingSchedule = null;
        if ($editId !== '' && Uuid::isValid($editId)) {
            $editingSchedule = $this->model->getById($editId);
        }

        $oldJson = Auth::pullFlash('old');
        $errorsJson = Auth::pullFlash('errors');

        $this->load->view('views/admin/penjadwalan/index.php', [
            'activeTahunAkademik' => $this->model->getActiveTahunAkademik(),
            'scheduleRows'        => $this->model->getAll($search),
            'studentOptions'      => $this->model->getStudentOptions(),
            'lokasiOptions'       => $this->model->getLokasiOptions(),
            'examinerOptions'     => $this->model->getDosenOptions(),
            'editingSchedule'     => $editingSchedule,
            'preselectTaId'       => Uuid::isValid($preselectTaId) ? $preselectTaId : '',
            'search'              => $search,
            'old'                 => $oldJson ? (json_decode($oldJson, true) ?: []) : [],
            'errors'              => $errorsJson ? (json_decode($errorsJson, true) ?: []) : [],
            'success'             => Auth::pullFlash('success'),
            'error'               => Auth::pullFlash('error'),
            'baseRoute'           => $this->baseRoute,
            'currentUser'         => Auth::user(),
        ]);
    }

    /**
     * Menyimpan jadwal baru ke tabel jadwal.
     */
    public function store(): void
    {
        [$data, $errors] = $this->extractAndValidateInput();

        if (!empty($errors)) {
            Auth::flash('errors', json_encode($errors));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        try {
            $userId = (string) (Auth::user()['id'] ?? '');
            $this->model->create($data, $userId);
            Auth::flash('success', 'Jadwal berhasil ditambahkan.');
        } catch (RuntimeException $e) {
            Auth::flash('errors', json_encode([$e->getMessage()]));
            Auth::flash('old', json_encode($_POST));
        } catch (Throwable $e) {
            error_log('Admin Penjadwalan::store error: ' . $e->getMessage());
            Auth::flash('errors', json_encode(['Gagal menyimpan jadwal ke database. Silakan coba kembali.']));
            Auth::flash('old', json_encode($_POST));
        }

        header('Location: ' . BASE_URL . $this->baseRoute);
        exit;
    }

    /**
     * Menampilkan halaman detail penjadwalan.
     */
    public function detail(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $schedule = $this->model->getById($id);
        if ($schedule === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $this->load->view('views/admin/penjadwalan/detail.php', [
            'schedule'    => $schedule,
            'baseRoute'   => $this->baseRoute,
            'success'     => Auth::pullFlash('success'),
            'error'       => Auth::pullFlash('error'),
            'currentUser' => Auth::user(),
        ]);
    }

    /**
     * Mengarahkan mode edit ke form di halaman utama penjadwalan.
     */
    public function edit(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        header('Location: ' . BASE_URL . $this->baseRoute . '?edit=' . urlencode($id));
        exit;
    }

    /**
     * Memperbarui jadwal yang ada pada tabel jadwal.
     */
    public function update(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        [$data, $errors] = $this->extractAndValidateInput();

        if (!empty($errors)) {
            Auth::flash('errors', json_encode($errors));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . $this->baseRoute . '?edit=' . urlencode($id));
            exit;
        }

        try {
            $userId = (string) (Auth::user()['id'] ?? '');
            $updated = $this->model->update($id, $data, $userId);
            if ($updated) {
                Auth::flash('success', 'Perubahan jadwal berhasil disimpan.');
                header('Location: ' . BASE_URL . $this->baseRoute);
                exit;
            }

            Auth::flash('error', 'Jadwal tidak ditemukan.');
        } catch (RuntimeException $e) {
            Auth::flash('errors', json_encode([$e->getMessage()]));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . $this->baseRoute . '?edit=' . urlencode($id));
            exit;
        } catch (Throwable $e) {
            error_log('Admin Penjadwalan::update error: ' . $e->getMessage());
            Auth::flash('errors', json_encode(['Gagal memperbarui jadwal. Silakan coba kembali.']));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . $this->baseRoute . '?edit=' . urlencode($id));
            exit;
        }

        header('Location: ' . BASE_URL . $this->baseRoute);
        exit;
    }

    /**
     * Menghapus jadwal (soft delete) dari tabel jadwal.
     */
    public function delete(string $id): void
    {
        if (!Uuid::isValid($id)) {
            Auth::flash('error', 'ID jadwal tidak valid.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        try {
            $userId = (string) (Auth::user()['id'] ?? '');
            $deleted = $this->model->delete($id, $userId);
            Auth::flash(
                $deleted ? 'success' : 'error',
                $deleted ? 'Jadwal berhasil dihapus.' : 'Jadwal tidak ditemukan.'
            );
        } catch (Throwable $e) {
            error_log('Admin Penjadwalan::delete error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menghapus jadwal.');
        }

        header('Location: ' . BASE_URL . $this->baseRoute);
        exit;
    }

    /**
     * Ekstrak dan validasi input form jadwal.
     *
     * @return array{0: array<string, mixed>, 1: array<int, string>}
     */
    private function extractAndValidateInput(): array
    {
        $taId = trim((string) ($_POST['tugas_akhir_id'] ?? ''));
        $tanggal = trim((string) ($_POST['tanggal'] ?? ''));
        $waktuMulai = trim((string) ($_POST['waktu_mulai'] ?? ''));
        $typeRaw = strtolower(trim((string) ($_POST['type'] ?? $_POST['tipe'] ?? '')));
        $link = trim((string) ($_POST['link'] ?? ''));
        $ruanganId = (int) ($_POST['ruangan'] ?? $_POST['lokasi_id'] ?? 0);
        $examinerIds = array_map('trim', [
            (string) ($_POST['penguji_1'] ?? ''),
            (string) ($_POST['penguji_2'] ?? ''),
            (string) ($_POST['penguji_3'] ?? ''),
        ]);

        $type = $typeRaw === 'seminar' ? 'sempro' : $typeRaw;

        $errors = [];

        if ($taId === '' || !Uuid::isValid($taId)) {
            $errors[] = 'Nama lengkap mahasiswa wajib dipilih.';
        }

        if ($tanggal === '') {
            $errors[] = 'Tanggal penjadwalan wajib diisi.';
        } else {
            $parsedDate = DateTime::createFromFormat('Y-m-d', $tanggal);
            if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $tanggal) {
                $errors[] = 'Format tanggal tidak valid.';
            }
        }

        $waktuSelesai = '';
        if ($waktuMulai === '' || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $waktuMulai)) {
            $errors[] = 'Waktu mulai wajib diisi dengan format JJ:MM.';
        } else {
            [$hours, $minutes] = array_map('intval', explode(':', $waktuMulai));
            $startTotalMinutes = ($hours * 60) + $minutes;
            $endTotalMinutes = $startTotalMinutes + 90;
            if ($endTotalMinutes > (23 * 60 + 59)) {
                $errors[] = 'Waktu mulai maksimal 22:29 agar durasi 90 menit tidak melewati tengah malam.';
            } else {
                $waktuSelesai = sprintf('%02d:%02d', intdiv($endTotalMinutes, 60), $endTotalMinutes % 60);
            }
        }

        if (!in_array($type, AdminPenjadwalanModel::VALID_TYPES, true)) {
            $errors[] = 'Tipe penjadwalan wajib dipilih (Seminar Proposal atau Sidang Skripsi).';
        }

        if ($type === 'sempro') {
            $linkParts = parse_url($link);
            if (!filter_var($link, FILTER_VALIDATE_URL) || !in_array(strtolower((string) ($linkParts['scheme'] ?? '')), ['http', 'https'], true)) {
                $errors[] = 'Link Zoom/Meet harus berupa URL http atau https yang valid.';
            }
        } elseif ($ruanganId <= 0) {
            $errors[] = 'Ruangan sidang wajib dipilih.';
        }

        if (count(array_filter($examinerIds)) !== 3 || count(array_unique($examinerIds)) !== 3) {
            $errors[] = 'Pilih tiga dosen penguji yang berbeda.';
        }
        foreach ($examinerIds as $examinerId) {
            if (!Uuid::isValid($examinerId)) {
                $errors[] = 'Pilihan dosen penguji tidak valid.';
                break;
            }
        }

        return [
            [
                'tugas_akhir_id' => $taId,
                'tanggal'        => $tanggal,
                'waktu_mulai'    => $waktuMulai,
                'waktu_selesai'  => $waktuSelesai,
                'type'           => $type,
                'link'           => $link,
                'ruangan'        => $ruanganId,
                'penguji_ids'    => $examinerIds,
            ],
            $errors,
        ];
    }
}
