<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/DosenPengajuanBimbinganModel.php';
require_once __DIR__ . '/../../models/DosenTopikDosenModel.php';

use Ramsey\Uuid\Uuid;

class TopikDosen
{
    private DosenTopikDosenModel $model;
    private Loader $load;
    private string $dosenId;

    public function __construct()
    {
        Auth::startSession();
        if (!Auth::check()) {
            Auth::flash('login_error', 'Silakan login terlebih dahulu.');
            header('Location: ' . BASE_URL . '/login');
            exit;
        }
        if (!Auth::hasRole('dosen')) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }
        $this->model = new DosenTopikDosenModel();
        $this->load = new Loader();
        $user = Auth::user();
        $lookup = new DosenPengajuanBimbinganModel();
        $this->dosenId = $lookup->dosenIdForUser((string) ($user['id'] ?? '')) ?? '';
        if ($this->dosenId === '') {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }
    }

    public function index(): void
    {
        $this->load->view('views/dosen/topik/index.php', [
            'topics' => $this->model->getAllForDosen($this->dosenId),
            'success' => Auth::pullFlash('success'),
            'error' => Auth::pullFlash('error'),
            'currentUser' => Auth::user(),
        ]);
    }

    public function create(): void
    {
        $this->showForm(false);
    }

    public function store(): void
    {
        $data = $this->input();
        $errors = $this->validate($data);
        if ($errors) $this->backWithErrors($errors, $_POST, '/dosen/topik/create');
        try {
            $id = $this->model->create($this->dosenId, $data);
            Auth::flash('success', 'Topik dosen berhasil ditambahkan.');
            header('Location: ' . BASE_URL . '/dosen/topik/' . $id);
        } catch (Throwable $e) {
            error_log('TopikDosen::store gagal: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menyimpan topik dosen.');
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . BASE_URL . '/dosen/topik/create');
        }
        exit;
    }

    public function detail(string $id): void
    {
        $topic = $this->ownedTopic($id);
        if ($topic === null) return;
        $this->load->view('views/dosen/topik/detail.php', [
            'topic' => $topic,
            'success' => Auth::pullFlash('success'),
            'error' => Auth::pullFlash('error'),
            'currentUser' => Auth::user(),
        ]);
    }

    public function edit(string $id): void
    {
        $topic = $this->ownedTopic($id);
        if ($topic === null) return;
        $this->showForm(true, $id, $topic);
    }

    public function update(string $id): void
    {
        $topic = $this->model->getByIdForDosen($id, $this->dosenId);
        if ($topic === null) { $this->notFound(); return; }
        $data = $this->input();
        $errors = $this->validate($data);
        if ((int) $data['kuota_max'] < (int) $topic['kuota_terisi']) $errors[] = 'Kuota maksimum tidak boleh lebih kecil dari kuota yang sudah terisi (' . (int) $topic['kuota_terisi'] . ').';
        if ($errors) $this->backWithErrors($errors, $_POST, '/dosen/topik/' . $id . '/edit');
        try {
            if (!$this->model->updateForDosen($id, $this->dosenId, $data)) { $this->notFound(); return; }
            Auth::flash('success', 'Topik dosen berhasil diperbarui.');
        } catch (Throwable $e) {
            error_log('TopikDosen::update gagal: ' . $e->getMessage());
            Auth::flash('error', 'Gagal memperbarui topik dosen.');
        }
        header('Location: ' . BASE_URL . '/dosen/topik/' . rawurlencode($id));
        exit;
    }

    public function delete(string $id): void
    {
        if ($this->model->getByIdForDosen($id, $this->dosenId) === null) { $this->notFound(); return; }
        if ($this->model->isUsed($id)) {
            Auth::flash('error', 'Topik tidak dapat dihapus karena sudah memiliki pengajuan atau kuota terisi.');
            header('Location: ' . BASE_URL . '/dosen/topik/' . rawurlencode($id));
            exit;
        }
        try {
            $this->model->deleteForDosen($id, $this->dosenId);
            Auth::flash('success', 'Topik dosen berhasil dihapus.');
        } catch (Throwable $e) {
            error_log('TopikDosen::delete gagal: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menghapus topik dosen.');
        }
        header('Location: ' . BASE_URL . '/dosen/topik');
        exit;
    }

    private function showForm(bool $isEdit, ?string $id = null, ?array $topic = null): void
    {
        $this->load->view('views/dosen/topik/form.php', [
            'isEdit' => $isEdit,
            'id' => $id,
            'topic' => $topic,
            'academicYears' => $this->model->getAcademicYears(),
            'errors' => json_decode((string) Auth::pullFlash('errors'), true) ?: [],
            'old' => json_decode((string) Auth::pullFlash('old'), true) ?: [],
            'currentUser' => Auth::user(),
        ]);
    }

    private function input(): array
    {
        return [
            'tahun_akademik_id' => trim((string) ($_POST['tahun_akademik_id'] ?? '')),
            'judul' => trim((string) ($_POST['judul'] ?? '')),
            'uraian' => trim((string) ($_POST['uraian'] ?? '')),
            'kuota_min' => trim((string) ($_POST['kuota_min'] ?? '')),
            'kuota_max' => trim((string) ($_POST['kuota_max'] ?? '')),
        ];
    }

    private function validate(array &$data): array
    {
        $errors = [];
        if (!$this->model->academicYearExists($data['tahun_akademik_id'])) $errors[] = 'Tahun akademik wajib dipilih dan harus valid.';
        if ($data['judul'] === '') $errors[] = 'Judul topik wajib diisi.';
        elseif (mb_strlen($data['judul']) > 255) $errors[] = 'Judul topik maksimal 255 karakter.';
        if ($data['uraian'] === '') $errors[] = 'Uraian topik wajib diisi.';
        if ($data['kuota_min'] === '' || !ctype_digit($data['kuota_min']) || (int) $data['kuota_min'] < 1) $errors[] = 'Kuota minimum harus bilangan bulat positif.';
        if ($data['kuota_max'] === '' || !ctype_digit($data['kuota_max']) || (int) $data['kuota_max'] < 1) $errors[] = 'Kuota maksimum harus bilangan bulat positif.';
        if (ctype_digit($data['kuota_min']) && ctype_digit($data['kuota_max']) && (int) $data['kuota_max'] < (int) $data['kuota_min']) $errors[] = 'Kuota maksimum tidak boleh lebih kecil dari kuota minimum.';
        $data['kuota_min'] = ctype_digit($data['kuota_min']) ? (int) $data['kuota_min'] : 0;
        $data['kuota_max'] = ctype_digit($data['kuota_max']) ? (int) $data['kuota_max'] : 0;
        return $errors;
    }

    private function ownedTopic(string $id): ?array
    {
        $topic = $this->model->getByIdForDosen($id, $this->dosenId);
        if ($topic === null) $this->notFound();
        return $topic;
    }

    private function notFound(): void
    {
        http_response_code(404);
        require __DIR__ . '/../../views/errors/404.php';
    }

    private function backWithErrors(array $errors, array $old, string $path): void
    {
        Auth::flash('errors', json_encode($errors));
        Auth::flash('old', json_encode($old));
        header('Location: ' . BASE_URL . $path);
        exit;
    }
}


