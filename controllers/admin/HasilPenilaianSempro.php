<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/AdminHasilPenilaianSempro.php';

class HasilPenilaianSempro
{
    private AdminHasilPenilaianSempro $model;
    private Loader $load;
    private string $baseRoute = '/admin/sempro/hasil';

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
        $this->model = new AdminHasilPenilaianSempro();
        $this->load = new Loader();
    }

    public function index(): void
    {
        $filters = [
            'q'      => trim((string) ($_GET['q'] ?? '')),
            'status' => trim((string) ($_GET['status'] ?? '')),
        ];
        $items = $this->model->getList($filters);

        $this->load->view('views/admin/hasil-sempro/index.php', [
            'title'       => 'Hasil Seminar Proposal',
            'baseRoute'   => $this->baseRoute,
            'items'       => $items,
            'filters'     => $filters,
            'success'     => Auth::pullFlash('success'),
            'error'       => Auth::pullFlash('error'),
            'currentUser' => Auth::user(),
        ]);
    }

    public function create(): void
    {
        $options = $this->model->getCreatableOptions();
        $selectedTaId = trim((string) ($_GET['tugas_akhir_id'] ?? ''));
        $detail = $selectedTaId !== '' ? $this->model->getById($selectedTaId) : null;

        $this->load->view('views/admin/hasil-sempro/form.php', [
            'title'        => 'Tambah Hasil Seminar Proposal',
            'baseRoute'    => $this->baseRoute,
            'isEdit'       => false,
            'options'      => $options,
            'selectedTaId' => $selectedTaId,
            'detail'       => $detail,
            'error'        => Auth::pullFlash('error'),
            'currentUser'  => Auth::user(),
        ]);
    }

    public function store(): void
    {
        $taId = trim((string) ($_POST['tugas_akhir_id'] ?? ''));
        $scores = is_array($_POST['scores'] ?? null) ? $_POST['scores'] : [];
        $notes = is_array($_POST['notes'] ?? null) ? $_POST['notes'] : [];
        $keputusan = trim((string) ($_POST['keputusan'] ?? ''));
        $actorId = (string) (Auth::user()['id'] ?? '');

        try {
            $this->model->save($taId, $scores, $notes, $keputusan, $actorId !== '' ? $actorId : null);
            Auth::flash('success', 'Hasil seminar proposal berhasil disimpan.');
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . rawurlencode($taId));
            exit;
        } catch (Throwable $e) {
            Auth::flash('error', $e->getMessage());
            header('Location: ' . BASE_URL . $this->baseRoute . '/create' . ($taId !== '' ? '?tugas_akhir_id=' . rawurlencode($taId) : ''));
            exit;
        }
    }

    public function detail(string $id): void
    {
        $detail = $this->model->getById($id);
        if (!$detail) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $this->load->view('views/admin/hasil-sempro/detail.php', [
            'title'       => 'Detail Hasil Seminar Proposal',
            'baseRoute'   => $this->baseRoute,
            'detail'      => $detail,
            'success'     => Auth::pullFlash('success'),
            'error'       => Auth::pullFlash('error'),
            'currentUser' => Auth::user(),
        ]);
    }

    public function edit(string $id): void
    {
        $detail = $this->model->getById($id);
        if (!$detail) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $this->load->view('views/admin/hasil-sempro/form.php', [
            'title'        => 'Edit Hasil Seminar Proposal',
            'baseRoute'    => $this->baseRoute,
            'isEdit'       => true,
            'options'      => [],
            'selectedTaId' => $id,
            'detail'       => $detail,
            'error'        => Auth::pullFlash('error'),
            'currentUser'  => Auth::user(),
        ]);
    }

    public function update(string $id): void
    {
        $scores = is_array($_POST['scores'] ?? null) ? $_POST['scores'] : [];
        $notes = is_array($_POST['notes'] ?? null) ? $_POST['notes'] : [];
        $keputusan = trim((string) ($_POST['keputusan'] ?? ''));
        $actorId = (string) (Auth::user()['id'] ?? '');

        try {
            $this->model->save($id, $scores, $notes, $keputusan, $actorId !== '' ? $actorId : null);
            Auth::flash('success', 'Hasil seminar proposal berhasil diperbarui.');
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . rawurlencode($id));
            exit;
        } catch (Throwable $e) {
            Auth::flash('error', $e->getMessage());
            header('Location: ' . BASE_URL . $this->baseRoute . '/' . rawurlencode($id) . '/edit');
            exit;
        }
    }

    public function delete(string $id): void
    {
        $actorId = (string) (Auth::user()['id'] ?? '');
        $ok = $this->model->delete($id, $actorId !== '' ? $actorId : null);
        Auth::flash($ok ? 'success' : 'error', $ok ? 'Nilai hasil seminar proposal berhasil dihapus.' : 'Tidak ada nilai hasil seminar proposal yang dihapus.');
        header('Location: ' . BASE_URL . $this->baseRoute);
        exit;
    }
}
