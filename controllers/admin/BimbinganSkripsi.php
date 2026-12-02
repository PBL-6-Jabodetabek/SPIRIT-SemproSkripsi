<?php
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/AdminBimbinganSkripsiModel.php';

class BimbinganSkripsi
{
    protected AdminBimbinganSkripsiModel $model;
    protected Loader $load;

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
        $this->model = new AdminBimbinganSkripsiModel();
        $this->load = new Loader();
    }

    public function index(): void
    {
        $filters = [
            'nama' => trim((string) ($_GET['nama'] ?? '')),
            'tanggal' => trim((string) ($_GET['tanggal'] ?? '')),
            'tahapan' => trim((string) ($_GET['tahapan'] ?? ''))
        ];
        $this->load->view('views/admin/bimbingan-skripsi/index.php', [
            'title' => 'Bimbingan Skripsi',
            'basePath' => '/admin/skripsi/bimbingan',
            'requests' => $this->model->getList($filters),
            'filters' => $filters,
            'success' => Auth::pullFlash('success'),
            'error' => Auth::pullFlash('error'),
            'currentUser' => Auth::user(),
        ]);
    }

    public function create(): void
    {
        $this->form(false);
    }

    public function store(): void
    {
        $data = $this->submittedData();
        $errors = $this->validateData($data, false);
        if ($errors) {
            $this->flashFormErrors($errors, $data, '/admin/skripsi/bimbingan/create' . ($data['tugas_akhir_id'] !== '' ? '?tugas_akhir_id=' . rawurlencode($data['tugas_akhir_id']) : ''));
        }
        try {
            $id = $this->model->create($data);
            Auth::flash('success', 'Bimbingan berhasil ditambahkan.');
            header('Location: ' . BASE_URL . '/admin/skripsi/bimbingan/' . rawurlencode($id));
            exit;
        } catch (Throwable $e) {
            error_log('BimbinganSkripsi::store: ' . $e->getMessage());
            $this->flashFormErrors(['Data bimbingan gagal disimpan. Pastikan tugas akhir dan tahun akademik valid.'], $data, '/admin/skripsi/bimbingan/create');
        }
    }

    public function detail(string $id): void
    {
        $request = $this->model->getById($id);
        if (!$request) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }
        $this->load->view('views/admin/bimbingan-skripsi/detail.php', [
            'title' => 'Detail Bimbingan Skripsi',
            'basePath' => '/admin/skripsi/bimbingan',
            'request' => $request,
            'success' => Auth::pullFlash('success'),
            'error' => Auth::pullFlash('error'),
            'currentUser' => Auth::user(),
        ]);
    }

    public function edit(string $id): void
    {
        $request = $this->model->getById($id);
        if (!$request) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }
        $this->form(true, $request);
    }

    public function update(string $id): void
    {
        $data = $this->submittedData();
        $errors = $this->validateData($data);
        if ($errors) {
            $this->flashFormErrors($errors, $data, '/admin/skripsi/bimbingan/' . rawurlencode($id) . '/edit');
        }
        try {
            if (!$this->model->update($id, $data)) {
                Auth::flash('error', 'Bimbingan tidak ditemukan atau tugas akhir tidak memiliki dosen pembimbing.');
            } else {
                Auth::flash('success', 'Bimbingan berhasil diperbarui.');
            }
        } catch (Throwable $e) {
            error_log('BimbinganSkripsi::update: ' . $e->getMessage());
            Auth::flash('error', 'Bimbingan gagal diperbarui. Periksa kembali data yang dimasukkan.');
        }
        header('Location: ' . BASE_URL . '/admin/skripsi/bimbingan/' . rawurlencode($id));
        exit;
    }

    public function delete(string $id): void
    {
        $ok = $this->model->delete($id);
        Auth::flash($ok ? 'success' : 'error', $ok ? 'Bimbingan berhasil dihapus.' : 'Bimbingan tidak ditemukan.');
        header('Location: ' . BASE_URL . '/admin/skripsi/bimbingan');
        exit;
    }

    private function form(bool $isEdit, ?array $request = null): void
    {
        $oldJson = Auth::pullFlash('old');
        $errorsJson = Auth::pullFlash('errors');
        $selectedTaskId = trim((string) ($_GET['tugas_akhir_id'] ?? ''));
        $nextTahapan = (!$isEdit && $selectedTaskId !== '') ? $this->model->getNextTahapan($selectedTaskId) : 1;
        $this->load->view('views/admin/bimbingan-skripsi/form.php', [
            'title' => ($isEdit ? 'Edit ' : 'Tambah ') . 'Bimbingan Skripsi',
            'basePath' => '/admin/skripsi/bimbingan',
            'isEdit' => $isEdit,
            'request' => $request ?? [],
            'old' => $oldJson ? (json_decode($oldJson, true) ?: []) : [],
            'errors' => $errorsJson ? (json_decode($errorsJson, true) ?: []) : [],
            'options' => $this->model->getOptions(),
            'selectedTaskId' => $selectedTaskId,
            'nextTahapan' => $nextTahapan,
            'currentUser' => Auth::user(),
        ]);
    }

    private function submittedData(): array
    {
        $date = trim((string) ($_POST['tanggal_bimbingan'] ?? ''));
        $parsed = DateTime::createFromFormat('Y-m-d\TH:i', $date);
        $biayaRaw = trim((string) ($_POST['biaya'] ?? ''));
        if ($biayaRaw === '') {
            $biayaRaw = '0';
        }
        return [
            'tugas_akhir_id' => trim((string) ($_POST['tugas_akhir_id'] ?? '')),
            'tahun_akademik_id' => trim((string) ($_POST['tahun_akademik_id'] ?? '')),
            'tahapan' => trim((string) ($_POST['tahapan'] ?? '')),
            'status' => trim((string) ($_POST['status'] ?? 'pending')),
            'tanggal_bimbingan' => $parsed ? $parsed->format('Y-m-d H:i:s') : $date,
            'tanggal_input' => $date,
            'lokasi' => trim((string) ($_POST['lokasi'] ?? '')),
            'tujuan' => trim((string) ($_POST['tujuan'] ?? '')),
            'hasil' => trim((string) ($_POST['hasil'] ?? '')),
            'biaya' => is_numeric($biayaRaw) ? number_format((float) $biayaRaw, 2, '.', '') : $biayaRaw,
        ];
    }

    private function validateData(array $data, bool $isEdit = true): array
    {
        $errors = [];
        if ($data['tugas_akhir_id'] === '') $errors[] = 'Mahasiswa dan tugas akhir wajib dipilih.';
        if ($data['tanggal_bimbingan'] === '' || !strtotime($data['tanggal_bimbingan'])) $errors[] = 'Tanggal bimbingan wajib diisi dengan benar.';
        if ($isEdit && (!ctype_digit($data['tahapan']) || (int) $data['tahapan'] < 1)) $errors[] = 'Tahapan harus berupa angka minimal 1.';
        if ($data['lokasi'] === '' || mb_strlen($data['lokasi']) > 255) $errors[] = 'Lokasi bimbingan wajib diisi maksimal 255 karakter.';
        if ($data['tujuan'] === '') $errors[] = 'Tujuan bimbingan wajib diisi.';
        if ($data['hasil'] === '') $errors[] = 'Hasil bimbingan wajib diisi.';
        if ($data['biaya'] === '' || !is_numeric($data['biaya']) || (float) $data['biaya'] < 0 || (float) $data['biaya'] > 9999999999.99) {
            $errors[] = 'Biaya bimbingan wajib diisi dengan angka valid (minimal 0).';
        }
        if (!in_array($data['status'], ['pending', 'diterima'], true)) $errors[] = 'Status bimbingan tidak valid.';
        return $errors;
    }

    private function flashFormErrors(array $errors, array $data, string $path): void
    {
        Auth::flash('errors', json_encode($errors, JSON_UNESCAPED_UNICODE));
        Auth::flash('old', json_encode($data, JSON_UNESCAPED_UNICODE));
        header('Location: ' . BASE_URL . $path);
        exit;
    }
}
