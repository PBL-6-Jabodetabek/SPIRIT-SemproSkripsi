<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/AdminPengajuanJudulModel.php';

class PengajuanJudul
{
    private AdminPengajuanJudulModel $model;
    private Loader $load;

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
        $this->model = new AdminPengajuanJudulModel();
        $this->load = new Loader();
    }

    public function index(): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
        $perPage = isset($_GET['per_page']) ? max(1, min(100, (int) $_GET['per_page'])) : 10;
        $totalData = $this->model->countAll($search === '' ? null : $search);
        $totalPages = max(1, (int) ceil($totalData / $perPage));
        if ($page > $totalPages && $totalData > 0) $page = $totalPages;

        $this->load->view('views/admin/pengajuan-judul/index.php', [
            'pengajuanList' => $this->model->getPaginated($search === '' ? null : $search, $page, $perPage),
            'search' => $search,
            'page' => $page,
            'currentPage' => $page,
            'perPage' => $perPage,
            'totalData' => $totalData,
            'totalPages' => $totalPages,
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
        if (($data['status'] ?? '') === 'pengajuan_judul') {
            $data['dosen_pembimbing_id'] = '';
        }
        $errors = $this->validate($data);
        if ($errors) $this->backWithErrors($errors, $_POST, '/admin/pengajuan-judul/create');

        try {
            $id = $this->model->create($data);
            Auth::flash('success', 'Pengajuan judul berhasil ditambahkan.');
            header('Location: ' . BASE_URL . '/admin/pengajuan-judul/' . $id);
        } catch (Throwable $e) {
            Auth::flash('error', 'Gagal menyimpan pengajuan judul.');
            header('Location: ' . BASE_URL . '/admin/pengajuan-judul/create');
        }
        exit;
    }

    public function detail(string $id): void
    {
        $pengajuan = $this->model->getById($id);
        if ($pengajuan === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }
        $this->load->view('views/admin/pengajuan-judul/detail.php', [
            'pengajuan' => $pengajuan,
            'availableMemberOptions' => $this->model->getAvailableGroupMemberOptions(),
            'success' => Auth::pullFlash('success'),
            'error' => Auth::pullFlash('error'),
            'currentUser' => Auth::user(),
        ]);
    }

    public function edit(string $id): void
    {
        $pengajuan = $this->model->getById($id);
        if ($pengajuan === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }
        $this->showForm(true, $pengajuan);
    }

    public function update(string $id): void
    {
        $current = $this->model->getById($id);
        if ($current === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }
        $data = $this->input();
        if (($data['status'] ?? '') === 'pengajuan_judul') {
            $data['dosen_pembimbing_id'] = '';
        }
        $errors = $this->validate($data, $current);
        if ($errors) $this->backWithErrors($errors, $_POST, '/admin/pengajuan-judul/' . $id . '/edit');

        try {
            $adminUserId = (string) (Auth::user()['id'] ?? '');
            $this->model->update($id, $data, $adminUserId !== '' ? $adminUserId : null);
            Auth::flash('success', 'Pengajuan judul berhasil diperbarui.');
        } catch (Throwable $e) {
            Auth::flash('error', 'Gagal memperbarui pengajuan judul.');
        }
        header('Location: ' . BASE_URL . '/admin/pengajuan-judul/' . $id);
        exit;
    }

    public function delete(string $id): void
    {
        if ($this->model->getById($id) === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }
        try {
            $this->model->delete($id);
            Auth::flash('success', 'Pengajuan judul berhasil dihapus.');
        } catch (Throwable $e) {
            Auth::flash('error', 'Gagal menghapus pengajuan judul.');
        }
        header('Location: ' . BASE_URL . '/admin/pengajuan-judul');
        exit;
    }

    public function addMember(string $id): void
    {
        if ($this->model->getById($id) === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }
        $mahasiswaId = trim((string) ($_POST['mahasiswa_id'] ?? ''));
        if ($mahasiswaId === '') {
            Auth::flash('error', 'Pilih mahasiswa yang akan ditambahkan ke tim.');
            header('Location: ' . BASE_URL . '/admin/pengajuan-judul/' . rawurlencode($id));
            exit;
        }
        try {
            $adminUserId = (string) (Auth::user()['id'] ?? '');
            $ok = $this->model->addGroupMember($id, $mahasiswaId, $adminUserId !== '' ? $adminUserId : null);
            Auth::flash($ok ? 'success' : 'error', $ok
                ? 'Anggota berhasil ditambahkan ke tim pengajuan.'
                : 'Gagal menambahkan anggota ke tim.');
        } catch (DomainException $e) {
            Auth::flash('error', $e->getMessage());
        } catch (Throwable $e) {
            Auth::flash('error', 'Gagal menambahkan anggota ke tim.');
        }
        header('Location: ' . BASE_URL . '/admin/pengajuan-judul/' . rawurlencode($id));
        exit;
    }

    public function removeMember(string $id): void
    {
        if ($this->model->getById($id) === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }
        $mahasiswaId = trim((string) ($_POST['mahasiswa_id'] ?? ''));
        if ($mahasiswaId === '') {
            Auth::flash('error', 'Anggota yang akan dihapus tidak valid.');
            header('Location: ' . BASE_URL . '/admin/pengajuan-judul/' . rawurlencode($id));
            exit;
        }
        try {
            $adminUserId = (string) (Auth::user()['id'] ?? '');
            $ok = $this->model->removeGroupMember($id, $mahasiswaId, $adminUserId !== '' ? $adminUserId : null);
            Auth::flash($ok ? 'success' : 'error', $ok
                ? 'Anggota berhasil dikeluarkan dari tim.'
                : 'Gagal mengeluarkan anggota dari tim.');
        } catch (DomainException $e) {
            Auth::flash('error', $e->getMessage());
        } catch (Throwable $e) {
            Auth::flash('error', 'Gagal mengeluarkan anggota dari tim.');
        }
        header('Location: ' . BASE_URL . '/admin/pengajuan-judul/' . rawurlencode($id));
        exit;
    }

    private function showForm(bool $isEdit, ?array $pengajuan = null): void
    {
        $this->load->view('views/admin/pengajuan-judul/form.php', [
            'isEdit' => $isEdit,
            'pengajuan' => $pengajuan,
            'mahasiswaOptions' => $this->model->getMahasiswaOptions(),
            'topikOptions' => $this->model->getTopikOptions(),
            'dosenOptions' => $this->model->getDosenOptions(),
            'tahunOptions' => $this->model->getTahunAkademikOptions(),
            'errors' => json_decode((string) Auth::pullFlash('errors'), true) ?: [],
            'old' => json_decode((string) Auth::pullFlash('old'), true) ?: [],
            'currentUser' => Auth::user(),
        ]);
    }

    private function input(): array
    {
        return [
            'mahasiswa_id' => trim((string) ($_POST['mahasiswa_id'] ?? '')),
            'topik_dosen_id' => trim((string) ($_POST['topik_dosen_id'] ?? '')),
            'judul' => trim((string) ($_POST['judul'] ?? '')),
            'type' => trim((string) ($_POST['type'] ?? '')),
            'dosen_pembimbing_id' => trim((string) ($_POST['dosen_pembimbing_id'] ?? '')),
            'tahun_akademik_id' => trim((string) ($_POST['tahun_akademik_id'] ?? '')),
            'status' => trim((string) ($_POST['status'] ?? '')),
            'sub_judul' => trim((string) ($_POST['sub_judul'] ?? '')),
            'abstrak' => trim((string) ($_POST['abstrak'] ?? '')),
            'sumber_referensi' => trim((string) ($_POST['sumber_referensi'] ?? '')),
        ];
    }

    private function validate(array &$data, ?array $current = null): array
    {
        $errors = [];
        $sameAsCurrent = static fn(string $field, string $value): bool => $current !== null && $value === (string) ($current[$field] ?? '');

        if (!$this->model->mahasiswaExists($data['mahasiswa_id']) && !$sameAsCurrent('mahasiswa_id', $data['mahasiswa_id'])) {
            $errors[] = 'Mahasiswa wajib dipilih dan harus valid.';
        }
        if ($data['topik_dosen_id'] !== '' && !$this->model->topikExists($data['topik_dosen_id']) && !$sameAsCurrent('topik_dosen_id', $data['topik_dosen_id'])) {
            $errors[] = 'Topik dosen tidak valid.';
        }
        if (!$this->model->tahunAkademikExists($data['tahun_akademik_id']) && !$sameAsCurrent('tahun_akademik_id', $data['tahun_akademik_id'])) {
            $errors[] = 'Tahun akademik wajib dipilih dan harus valid.';
        }
        if ($data['topik_dosen_id'] !== '' && !$this->model->topicMatchesAcademicYear($data['topik_dosen_id'], $data['tahun_akademik_id'])
            && !($sameAsCurrent('topik_dosen_id', $data['topik_dosen_id']) && $sameAsCurrent('tahun_akademik_id', $data['tahun_akademik_id']))) {
            $errors[] = 'Topik dosen harus terdaftar pada tahun akademik yang dipilih.';
        }
        if ($data['dosen_pembimbing_id'] !== '' && !$this->model->dosenExists($data['dosen_pembimbing_id']) && !$sameAsCurrent('dosen_pembimbing_id', $data['dosen_pembimbing_id'])) {
            $errors[] = 'Dosen pembimbing yang dipilih tidak valid.';
        }
        if ($data['judul'] === '') $errors[] = 'Judul wajib diisi.';
        elseif (mb_strlen($data['judul']) > 255) $errors[] = 'Judul maksimal 255 karakter.';
        if (!in_array($data['type'], ['topik_dosen', 'topik_sendiri'], true)) $errors[] = 'Jenis pengajuan harus topik dosen atau topik sendiri.';
        if (!in_array($data['status'], [
            'pengajuan_judul',
            'bimbingan_proposal',
            'seminar_proposal',
            'revisi_proposal',
            'bimbingan_skripsi',
            'sidang_skripsi',
            'revisi_skripsi',
            'lulus',
            'tidak_lulus',
        ], true)) {
            $errors[] = 'Status pengajuan tidak valid.';
        }
        if ($data['sub_judul'] === '') {
            $data['sub_judul'] = '-';
        } elseif (mb_strlen($data['sub_judul']) > 255) {
            $errors[] = 'Subjudul maksimal 255 karakter.';
        }
        if ($data['abstrak'] === '') $errors[] = 'Abstrak wajib diisi.';

        $references = json_decode($data['sumber_referensi'], true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($references)) {
            $errors[] = 'Sumber referensi harus berupa JSON array yang valid.';
        } else {
            $data['sumber_referensi'] = json_encode($references, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        return $errors;
    }

    private function backWithErrors(array $errors, array $old, string $path): void
    {
        Auth::flash('errors', json_encode($errors));
        Auth::flash('old', json_encode($old));
        header('Location: ' . BASE_URL . $path);
        exit;
    }
}
