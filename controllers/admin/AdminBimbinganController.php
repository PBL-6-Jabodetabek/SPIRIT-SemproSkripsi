<?php
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/AdminBimbinganSempro.php';

abstract class AdminBimbinganController
{
    protected AdminBimbinganSempro $model;
    protected Loader $load;

    abstract protected function makeModel(): AdminBimbinganSempro;
    abstract protected function routePath(): string;
    abstract protected function viewFolder(): string;
    abstract protected function pageTitle(): string;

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
        $this->model = $this->makeModel();
        $this->load = new Loader();
    }

    public function index(): void
    {
        $filters = ['nama' => trim((string) ($_GET['nama'] ?? '')), 'tanggal' => trim((string) ($_GET['tanggal'] ?? '')), 'tahapan' => trim((string) ($_GET['tahapan'] ?? ''))];
        $this->load->view('views/admin/' . $this->viewFolder() . '/index.php', [
            'title' => $this->pageTitle(), 'basePath' => $this->routePath(), 'requests' => $this->model->getList($filters),
            'filters' => $filters, 'success' => Auth::pullFlash('success'), 'error' => Auth::pullFlash('error'), 'currentUser' => Auth::user(),
        ]);
    }

    public function create(): void { $this->form(false); }

    public function store(): void
    {
        $data = $this->submittedData();
        $errors = $this->validateData($data);
        if ($errors) { $this->flashFormErrors($errors, $data, $this->routePath() . '/create'); }
        try {
            $id = $this->model->create($data);
            Auth::flash('success', 'Bimbingan berhasil ditambahkan.');
            header('Location: ' . BASE_URL . $this->routePath() . '/' . rawurlencode($id));
            exit;
        } catch (Throwable $e) {
            error_log(static::class . '::store: ' . $e->getMessage());
            $this->flashFormErrors(['Data bimbingan gagal disimpan. Pastikan tugas akhir dan tahun akademik valid.'], $data, $this->routePath() . '/create');
        }
    }

    public function detail(string $id): void
    {
        $request = $this->model->getById($id);
        if (!$request) { http_response_code(404); require __DIR__ . '/../../views/errors/404.php'; return; }
        $this->load->view('views/admin/' . $this->viewFolder() . '/detail.php', [
            'title' => 'Detail ' . $this->pageTitle(), 'basePath' => $this->routePath(), 'request' => $request,
            'success' => Auth::pullFlash('success'), 'error' => Auth::pullFlash('error'), 'currentUser' => Auth::user(),
        ]);
    }

    public function edit(string $id): void
    {
        $request = $this->model->getById($id);
        if (!$request) { http_response_code(404); require __DIR__ . '/../../views/errors/404.php'; return; }
        $this->form(true, $request);
    }

    public function update(string $id): void
    {
        $data = $this->submittedData();
        $errors = $this->validateData($data);
        if ($errors) { $this->flashFormErrors($errors, $data, $this->routePath() . '/' . rawurlencode($id) . '/edit'); }
        try {
            if (!$this->model->update($id, $data)) {
                Auth::flash('error', 'Bimbingan tidak ditemukan atau tugas akhir tidak memiliki dosen pembimbing.');
            } else {
                Auth::flash('success', 'Bimbingan berhasil diperbarui.');
            }
        } catch (Throwable $e) {
            error_log(static::class . '::update: ' . $e->getMessage());
            Auth::flash('error', 'Bimbingan gagal diperbarui. Periksa kembali data yang dimasukkan.');
        }
        header('Location: ' . BASE_URL . $this->routePath() . '/' . rawurlencode($id));
        exit;
    }

    public function delete(string $id): void
    {
        $ok = $this->model->delete($id);
        Auth::flash($ok ? 'success' : 'error', $ok ? 'Bimbingan berhasil dihapus.' : 'Bimbingan tidak ditemukan.');
        header('Location: ' . BASE_URL . $this->routePath());
        exit;
    }

    public function accept(string $id): void { $this->decide($id, 'diterima'); }
    public function reject(string $id): void { $this->decide($id, 'ditolak'); }

    private function decide(string $id, string $status): void
    {
        $note = trim((string) ($_POST['catatan'] ?? ''));
        if ($status === 'ditolak' && $note === '') {
            Auth::flash('error', 'Catatan dosen pembimbing wajib diisi untuk menolak bimbingan.');
        } else {
            try {
                $ok = $this->model->decide($id, $status, $status === 'ditolak' ? $note : null);
                Auth::flash($ok ? 'success' : 'error', $ok ? 'Status bimbingan berhasil diperbarui.' : 'Bimbingan tidak ditemukan atau sudah diproses.');
            } catch (Throwable $e) {
                error_log(static::class . '::decide: ' . $e->getMessage());
                Auth::flash('error', 'Status bimbingan gagal diperbarui.');
            }
        }
        header('Location: ' . BASE_URL . $this->routePath() . '/' . rawurlencode($id));
        exit;
    }

    private function form(bool $isEdit, ?array $request = null): void
    {
        $oldJson = Auth::pullFlash('old');
        $errorsJson = Auth::pullFlash('errors');
        $this->load->view('views/admin/' . $this->viewFolder() . '/form.php', [
            'title' => ($isEdit ? 'Edit ' : 'Tambah ') . $this->pageTitle(), 'basePath' => $this->routePath(), 'isEdit' => $isEdit,
            'request' => $request ?? [], 'old' => $oldJson ? (json_decode($oldJson, true) ?: []) : [],
            'errors' => $errorsJson ? (json_decode($errorsJson, true) ?: []) : [], 'options' => $this->model->getOptions(),
            'currentUser' => Auth::user(),
        ]);
    }

    private function submittedData(): array
    {
        $date = trim((string) ($_POST['tanggal_bimbingan'] ?? ''));
        $parsed = DateTime::createFromFormat('Y-m-d\TH:i', $date);
        return [
            'tugas_akhir_id' => trim((string) ($_POST['tugas_akhir_id'] ?? '')),
            'tahun_akademik_id' => trim((string) ($_POST['tahun_akademik_id'] ?? '')),
            'tahapan' => trim((string) ($_POST['tahapan'] ?? '')),
            'tanggal_bimbingan' => $parsed ? $parsed->format('Y-m-d H:i:s') : $date,
            'tanggal_input' => $date,
            'topik_bimbingan' => trim((string) ($_POST['topik_bimbingan'] ?? '')),
        ];
    }

    private function validateData(array $data): array
    {
        $errors = [];
        if ($data['tugas_akhir_id'] === '') $errors[] = 'Mahasiswa dan tugas akhir wajib dipilih.';
        if ($data['tanggal_bimbingan'] === '' || !strtotime($data['tanggal_bimbingan'])) $errors[] = 'Tanggal bimbingan wajib diisi dengan benar.';
        if (!ctype_digit($data['tahapan']) || (int) $data['tahapan'] < 1) $errors[] = 'Tahapan harus berupa angka minimal 1.';
        if ($data['topik_bimbingan'] === '' || mb_strlen($data['topik_bimbingan']) > 255) $errors[] = 'Topik bimbingan wajib diisi maksimal 255 karakter.';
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
