<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/AdminPenjadwalanSkripsiModel.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class PenjadwalanSkripsi
{
    private AdminPenjadwalanSkripsiModel $model;
    private Loader $load;
    private string $baseRoute = '/admin/skripsi/penjadwalan';
    private string $viewIndex  = 'views/admin/penjadwalan-skripsi/index.php';
    private string $viewDetail = 'views/admin/penjadwalan-skripsi/detail.php';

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

        $this->model = new AdminPenjadwalanSkripsiModel();
        $this->load  = new Loader();
    }

    public function index(): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $editId = trim((string) ($_GET['edit'] ?? ''));
        $preselectTaId = trim((string) ($_GET['tugas_akhir_id'] ?? ''));

        $editingSchedule = null;
        if ($editId !== '' && Uuid::isValid($editId)) {
            $editingSchedule = $this->model->getById($editId);
            // Pastikan jadwal yang diedit memang tipe skripsi
            if ($editingSchedule !== null && ($editingSchedule['type'] ?? '') !== 'skripsi') {
                $editingSchedule = null;
            }
        }

        $oldJson    = Auth::pullFlash('old');
        $errorsJson = Auth::pullFlash('errors');

        $this->load->view($this->viewIndex, [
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
            Auth::flash('success', 'Jadwal Sidang Skripsi berhasil ditambahkan.');
        } catch (PDOException $e) {
            error_log('Admin PenjadwalanSkripsi::store DB error: ' . $e->getMessage());
            Auth::flash('errors', json_encode(['Gagal menyimpan jadwal ke database. Silakan coba kembali.']));
            Auth::flash('old', json_encode($_POST));
        } catch (RuntimeException $e) {
            Auth::flash('errors', json_encode([$e->getMessage()]));
            Auth::flash('old', json_encode($_POST));
        } catch (Throwable $e) {
            error_log('Admin PenjadwalanSkripsi::store error: ' . $e->getMessage());
            Auth::flash('errors', json_encode(['Gagal menyimpan jadwal ke database. Silakan coba kembali.']));
            Auth::flash('old', json_encode($_POST));
        }

        header('Location: ' . BASE_URL . $this->baseRoute);
        exit;
    }

    public function detail(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $schedule = $this->model->getById($id);
        if ($schedule === null || ($schedule['type'] ?? '') !== 'skripsi') {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $this->load->view($this->viewDetail, [
            'schedule'    => $schedule,
            'baseRoute'   => $this->baseRoute,
            'success'     => Auth::pullFlash('success'),
            'error'       => Auth::pullFlash('error'),
            'currentUser' => Auth::user(),
        ]);
    }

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

    public function update(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        // Pastikan jadwal yang diupdate memang tipe skripsi
        $existing = $this->model->getById($id);
        if ($existing === null || ($existing['type'] ?? '') !== 'skripsi') {
            Auth::flash('error', 'Jadwal tidak ditemukan atau bukan jadwal Sidang Skripsi.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        [$data, $errors] = $this->extractAndValidateInput();

        if (!empty($errors)) {
            Auth::flash('errors', json_encode($errors));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . $this->baseRoute . '?edit=' . urlencode($id));
            exit;
        }

        try {
            $userId  = (string) (Auth::user()['id'] ?? '');
            $updated = $this->model->update($id, $data, $userId);
            if ($updated) {
                Auth::flash('success', 'Perubahan jadwal Sidang Skripsi berhasil disimpan.');
                header('Location: ' . BASE_URL . $this->baseRoute);
                exit;
            }

            Auth::flash('error', 'Jadwal tidak ditemukan.');
        } catch (PDOException $e) {
            error_log('Admin PenjadwalanSkripsi::update DB error: ' . $e->getMessage());
            Auth::flash('errors', json_encode(['Gagal memperbarui jadwal di database. Silakan coba kembali.']));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . $this->baseRoute . '?edit=' . urlencode($id));
            exit;
        } catch (RuntimeException $e) {
            Auth::flash('errors', json_encode([$e->getMessage()]));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . $this->baseRoute . '?edit=' . urlencode($id));
            exit;
        } catch (Throwable $e) {
            error_log('Admin PenjadwalanSkripsi::update error: ' . $e->getMessage());
            Auth::flash('errors', json_encode(['Gagal memperbarui jadwal. Silakan coba kembali.']));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . $this->baseRoute . '?edit=' . urlencode($id));
            exit;
        }

        header('Location: ' . BASE_URL . $this->baseRoute);
        exit;
    }

    public function delete(string $id): void
    {
        if (!Uuid::isValid($id)) {
            Auth::flash('error', 'ID jadwal tidak valid.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        try {
            $userId  = (string) (Auth::user()['id'] ?? '');
            $deleted = $this->model->delete($id, $userId);
            Auth::flash(
                $deleted ? 'success' : 'error',
                $deleted ? 'Jadwal Sidang Skripsi berhasil dihapus.' : 'Jadwal tidak ditemukan.'
            );
        } catch (Throwable $e) {
            error_log('Admin PenjadwalanSkripsi::delete error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menghapus jadwal.');
        }

        header('Location: ' . BASE_URL . $this->baseRoute);
        exit;
    }

    private function extractAndValidateInput(): array
    {
        $taId       = trim((string) ($_POST['tugas_akhir_id'] ?? ''));
        $tanggal    = trim((string) ($_POST['tanggal'] ?? ''));
        $waktuMulai = trim((string) ($_POST['waktu_mulai'] ?? ''));
        $lokasiId   = (int) ($_POST['lokasi_id'] ?? 0);
        // Tipe selalu skripsi untuk controller ini
        $type = 'skripsi';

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
            $endTotalMinutes   = $startTotalMinutes + 90;
            if ($endTotalMinutes > (23 * 60 + 59)) {
                $errors[] = 'Waktu mulai maksimal 22:29 agar durasi 90 menit tidak melewati tengah malam.';
            } else {
                $waktuSelesai = sprintf('%02d:%02d', intdiv($endTotalMinutes, 60), $endTotalMinutes % 60);
            }
        }

        if ($lokasiId <= 0) {
            $errors[] = 'Lokasi wajib dipilih.';
        }

        return [
            [
                'tugas_akhir_id' => $taId,
                'tanggal'        => $tanggal,
                'waktu_mulai'    => $waktuMulai,
                'waktu_selesai'  => $waktuSelesai,
                'type'           => $type,
                'lokasi_id'      => $lokasiId,
                'penguji_ids'    => (array) ($_POST['penguji_ids'] ?? []),
            ],
            $errors,
        ];
    }
}
