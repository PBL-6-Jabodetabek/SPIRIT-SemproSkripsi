<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/RubrikModel.php';

use Ramsey\Uuid\Uuid;

class Rubrik
{
    private RubrikModel $model;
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
        $this->model = new RubrikModel();
        $this->load = new Loader();
    }

    public function index(): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $this->load->view('views/admin/rubrik/index.php', [
            'rubrikList' => $this->model->getAll($search === '' ? null : $search),
            'search' => $search,
            'success' => Auth::pullFlash('success'),
            'error' => Auth::pullFlash('error'),
            'currentUser' => Auth::user(),
        ]);
    }

    public function create(): void
    {
        $this->load->view('views/admin/rubrik/form.php', [
            'isEdit' => false,
            'errors' => json_decode((string) Auth::pullFlash('errors'), true) ?: [],
            'old' => json_decode((string) Auth::pullFlash('old'), true) ?: [],
            'currentUser' => Auth::user(),
        ]);
    }

    public function store(): void
    {
        $data = $this->rubrikInput();
        $currentAcademicYear = $this->model->getCurrentAcademicYear();
        $data['tahun_akademik_id'] = $currentAcademicYear['id'] ?? '';
        $errors = $this->validateRubrik($data);
        if ($errors) {
            $this->backWithErrors($errors, $_POST, '/admin/rubrik/create');
        }
        try {
            $id = $this->model->create($data);
            Auth::flash('success', 'Rubrik berhasil ditambahkan.');
            header('Location: ' . BASE_URL . '/admin/rubrik/' . $id);
        } catch (Throwable $e) {
            error_log('admin/Rubrik::store error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menyimpan rubrik.');
            header('Location: ' . BASE_URL . '/admin/rubrik/create');
        }
        exit;
    }

    public function detail(string $id): void
    {
        $rubrik = $this->model->getById($id);
        if ($rubrik === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }
        $this->load->view('views/admin/rubrik/detail.php', [
            'rubrik' => $rubrik,
            'components' => $this->model->getComponents($id),
            'success' => Auth::pullFlash('success'),
            'error' => Auth::pullFlash('error'),
            'currentUser' => Auth::user(),
        ]);
    }

    public function edit(string $id): void
    {
        $rubrik = $this->model->getById($id);
        if ($rubrik === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }
        $this->load->view('views/admin/rubrik/form.php', [
            'isEdit' => true,
            'rubrik' => $rubrik,
            'components' => $this->model->getComponents($id),
            'errors' => json_decode((string) Auth::pullFlash('errors'), true) ?: [],
            'old' => json_decode((string) Auth::pullFlash('old'), true) ?: [],
            'currentUser' => Auth::user(),
        ]);
    }

    public function update(string $id): void
    {
        $rubrik = $this->model->getById($id);
        if ($rubrik === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }
        $data = $this->rubrikInput();
        $data['tahun_akademik_id'] = $rubrik['tahun_akademik_id'];
        $errors = $this->validateRubrik($data);
        if ($errors) $this->backWithErrors($errors, $_POST, '/admin/rubrik/' . $id . '/edit');
        $startedTx = $this->model->beginTransaction();
        try {
            $this->model->update($id, $data);
            if ($data['tipe'] === 'sempro') {
                $this->model->rebalanceSemproComponents($id);
            }
            if ($startedTx) {
                $this->model->commit();
            }
            Auth::flash('success', 'Rubrik berhasil diperbarui.');
        } catch (Throwable $e) {
            if ($startedTx) {
                $this->model->rollBack();
            }
            error_log('admin/Rubrik::update error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal memperbarui rubrik.');
        }
        header('Location: ' . BASE_URL . '/admin/rubrik/' . $id);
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
            Auth::flash('success', 'Rubrik dan komponen aktifnya berhasil dihapus.');
        } catch (Throwable $e) {
            error_log('admin/Rubrik::delete error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menghapus rubrik.');
        }
        header('Location: ' . BASE_URL . '/admin/rubrik');
        exit;
    }

    public function createComponent(string $rubrikId): void
    {
        $rubrik = $this->requireRubrik($rubrikId);
        if ($rubrik === null) return;
        if ($rubrik['tipe'] === 'skripsi' && $this->componentWeightTotal($rubrikId) >= 100) {
            Auth::flash('error', 'Total bobot komponen sudah mencapai 100%. Komponen baru tidak dapat ditambahkan.');
            header('Location: ' . BASE_URL . '/admin/rubrik/' . $rubrikId);
            exit;
        }
        $this->componentForm($rubrik, false);
    }

    public function storeComponent(string $rubrikId): void
    {
        $rubrik = $this->requireRubrik($rubrikId);
        if ($rubrik === null) return;
        if ($rubrik['tipe'] === 'skripsi' && $this->componentWeightTotal($rubrikId) >= 100) {
            Auth::flash('error', 'Total bobot komponen sudah mencapai 100%. Komponen baru tidak dapat ditambahkan.');
            header('Location: ' . BASE_URL . '/admin/rubrik/' . $rubrikId);
            exit;
        }
        $data = $this->componentInput();
        if ($rubrik['tipe'] === 'sempro') $data['bobot'] = 1.0;
        $data['max_nilai'] = '100';
        $errors = $this->validateComponent($data, $rubrik, $rubrikId);
        if ($errors) $this->backWithErrors($errors, $_POST, '/admin/rubrik/' . $rubrikId . '/komponen/create');
        if ($rubrik['tipe'] === 'skripsi') $data['bobot'] = (float) $data['bobot'] / 100;
        $startedTx = $this->model->beginTransaction();
        try {
            $this->model->createComponent($rubrikId, $data);
            if ($rubrik['tipe'] === 'sempro') {
                $this->model->rebalanceSemproComponents($rubrikId);
            }
            if ($startedTx) {
                $this->model->commit();
            }
            Auth::flash('success', 'Komponen penilaian berhasil ditambahkan.');
        } catch (Throwable $e) {
            if ($startedTx) {
                $this->model->rollBack();
            }
            error_log('admin/Rubrik::storeComponent error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menyimpan komponen penilaian.');
        }
        header('Location: ' . BASE_URL . '/admin/rubrik/' . $rubrikId);
        exit;
    }

    public function editComponent(string $rubrikId, string $id): void
    {
        $rubrik = $this->requireRubrik($rubrikId);
        $component = $this->model->getComponent($id, $rubrikId);
        if ($rubrik === null || $component === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }
        $this->componentForm($rubrik, true, $component);
    }

    public function updateComponent(string $rubrikId, string $id): void
    {
        $rubrik = $this->requireRubrik($rubrikId);
        if ($rubrik === null || $this->model->getComponent($id, $rubrikId) === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }
        $data = $this->componentInput();
        if ($rubrik['tipe'] === 'sempro') $data['bobot'] = 1.0;
        $data['max_nilai'] = '100';
        $errors = $this->validateComponent($data, $rubrik, $rubrikId, $id);
        if ($errors) $this->backWithErrors($errors, $_POST, '/admin/rubrik/' . $rubrikId . '/komponen/' . $id . '/edit');
        if ($rubrik['tipe'] === 'skripsi') $data['bobot'] = (float) $data['bobot'] / 100;
        $startedTx = $this->model->beginTransaction();
        try {
            $this->model->updateComponent($id, $rubrikId, $data);
            if ($rubrik['tipe'] === 'sempro') {
                $this->model->rebalanceSemproComponents($rubrikId);
            }
            if ($startedTx) {
                $this->model->commit();
            }
            Auth::flash('success', 'Komponen penilaian berhasil diperbarui.');
        } catch (Throwable $e) {
            if ($startedTx) {
                $this->model->rollBack();
            }
            error_log('admin/Rubrik::updateComponent error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal memperbarui komponen penilaian.');
        }
        header('Location: ' . BASE_URL . '/admin/rubrik/' . $rubrikId);
        exit;
    }

    public function deleteComponent(string $rubrikId, string $id): void
    {
        $rubrik = $this->requireRubrik($rubrikId);
        if ($rubrik === null || $this->model->getComponent($id, $rubrikId) === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }
        $startedTx = $this->model->beginTransaction();
        try {
            $this->model->deleteComponent($id, $rubrikId);
            if ($rubrik['tipe'] === 'sempro') {
                $this->model->rebalanceSemproComponents($rubrikId);
            }
            if ($startedTx) {
                $this->model->commit();
            }
            Auth::flash('success', 'Komponen penilaian berhasil dihapus.');
        } catch (Throwable $e) {
            if ($startedTx) {
                $this->model->rollBack();
            }
            error_log('admin/Rubrik::deleteComponent error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menghapus komponen penilaian.');
        }
        header('Location: ' . BASE_URL . '/admin/rubrik/' . $rubrikId);
        exit;
    }

    private function requireRubrik(string $id): ?array
    {
        $rubrik = $this->model->getById($id);
        if ($rubrik === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
        }
        return $rubrik;
    }

    private function componentForm(array $rubrik, bool $isEdit, ?array $component = null): void
    {
        $this->load->view('views/admin/rubrik/komponen-form.php', [
            'rubrik' => $rubrik, 'component' => $component, 'isEdit' => $isEdit,
            'bobotTotal' => array_sum(array_map(static fn($item) => (float) $item['bobot'] * 100, $this->model->getComponents($rubrik['id']))),
            'errors' => json_decode((string) Auth::pullFlash('errors'), true) ?: [],
            'old' => json_decode((string) Auth::pullFlash('old'), true) ?: [],
            'currentUser' => Auth::user(),
        ]);
    }

    private function rubrikInput(): array
    {
        return [
            'tahun_akademik_id' => trim((string) ($_POST['tahun_akademik_id'] ?? '')),
            'nama' => trim((string) ($_POST['nama'] ?? '')),
            'tipe' => trim((string) ($_POST['tipe'] ?? '')),
        ];
    }

    private function componentInput(): array
    {
        return [
            'nama' => trim((string) ($_POST['nama'] ?? '')),
            'bobot' => trim((string) ($_POST['bobot'] ?? '')),
            'max_nilai' => trim((string) ($_POST['max_nilai'] ?? '')),
        ];
    }

    private function validateRubrik(array $data): array
    {
        $errors = [];
        if (!$this->model->academicYearExists($data['tahun_akademik_id'])) $errors[] = 'Tahun akademik wajib dipilih dan harus valid.';
        if ($data['nama'] === '') $errors[] = 'Nama rubrik wajib diisi.';
        elseif (mb_strlen($data['nama']) > 150) $errors[] = 'Nama rubrik maksimal 150 karakter.';
        if (!in_array($data['tipe'], ['sempro', 'skripsi'], true)) $errors[] = 'Tipe rubrik harus sempro atau skripsi.';
        return $errors;
    }

    private function validateComponent(array $data, array $rubrik, string $rubrikId, ?string $editingId = null): array
    {
        $errors = [];
        if ($data['nama'] === '') $errors[] = 'Nama komponen wajib diisi.';
        elseif (mb_strlen($data['nama']) > 150) $errors[] = 'Nama komponen maksimal 150 karakter.';
        if ($rubrik['tipe'] === 'skripsi') {
            if ($data['bobot'] === '' || !is_numeric($data['bobot']) || (float) $data['bobot'] <= 0 || !is_finite((float) $data['bobot'])) {
                $errors[] = 'Bobot harus berupa angka lebih dari nol.';
            } else {
                $total = 0.0;
                foreach ($this->model->getComponents($rubrikId) as $component) {
                    if ($component['id'] !== $editingId) $total += (float) $component['bobot'] * 100;
                }
                if ($total + (float) $data['bobot'] > 100.000001) $errors[] = 'Total bobot komponen tidak boleh lebih dari 100%.';
            }
        }
        return $errors;
    }

    private function componentWeightTotal(string $rubrikId): float
    {
        return array_sum(array_map(
            static fn($component) => (float) $component['bobot'] * 100,
            $this->model->getComponents($rubrikId)
        ));
    }

    private function backWithErrors(array $errors, array $old, string $path): void
    {
        Auth::flash('errors', json_encode($errors));
        Auth::flash('old', json_encode($old));
        header('Location: ' . BASE_URL . $path);
        exit;
    }
}
