<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/AdminRubrikModel.php';

use Ramsey\Uuid\Uuid;

class Rubrik
{
    private AdminRubrikModel $model;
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
        $this->model = new AdminRubrikModel();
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
            'tahunAkademikList' => $this->model->getAcademicYears(),
            'errors' => json_decode((string) Auth::pullFlash('errors'), true) ?: [],
            'old' => json_decode((string) Auth::pullFlash('old'), true) ?: [],
            'currentUser' => Auth::user(),
        ]);
    }

    /**
     * Handles POST submission to create a new rubric and optionally synchronize its components atomically.
     *
     * Technical Sketch:
     * - Route: `POST /admin/rubrik/store` (dispatched via `index.php` front controller)
     * - Access Control: Requires authenticated session (`Auth::check()`) with `admin` role (`Auth::hasRole('admin')`)
     * - Validation: Checks valid `tahun_akademik_id`, `nama`, `tipe` (`sempro`|`skripsi`), and component constraints
     *   (`sempro`: `SUM(bobot) === 100`; `skripsi`: `min_nilai <= max_nilai`, `SUM(max_nilai) === 100`)
     * - Failure Flow: Flashes JSON-encoded `errors` and `old` input, then redirects to `GET /admin/rubrik/create`
     * - Success Flow: Wraps `create()` + `syncComponents()` in PDO transaction, flashes `success`, redirects to `GET /admin/rubrik/{id}`
     *
     * @return void Outputs HTTP 302 redirect header and exits
     */
    public function store(): void
    {
        $data = $this->rubrikInput();
        $hasComponentPayload = array_key_exists('komponen_nama', $_POST);
        $components = $hasComponentPayload ? $this->rubrikComponentsInput() : [];
        $errors = $this->validateRubrik($data);
        if ($hasComponentPayload) {
            $errors = array_merge($errors, $this->validateRubrikComponents($components, $data['tipe']));
        }
        if ($errors) {
            $this->backWithErrors($errors, $_POST, '/admin/rubrik/create');
        }
        $startedTx = $this->model->beginTransaction();
        try {
            $id = $this->model->create($data);
            if ($hasComponentPayload) {
                $this->model->syncComponents($id, $components, $data['tipe']);
            }
            if ($startedTx) {
                $this->model->commit();
            }
            Auth::flash('success', 'Rubrik berhasil ditambahkan.');
            header('Location: ' . BASE_URL . '/admin/rubrik/' . $id);
        } catch (Throwable $e) {
            if ($startedTx) {
                $this->model->rollBack();
            }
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
        $components = $this->model->getComponents($id);
        $this->load->view('views/admin/rubrik/detail.php', [
            'rubrik' => $rubrik,
            'components' => $components,
            'groupedComponents' => ($rubrik['tipe'] ?? '') === 'skripsi'
                ? $this->model->groupComponentsByParameterUji($components)
                : [],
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
            'tahunAkademikList' => $this->model->getAcademicYears(),
            'components' => $this->model->getComponents($id),
            'errors' => json_decode((string) Auth::pullFlash('errors'), true) ?: [],
            'old' => json_decode((string) Auth::pullFlash('old'), true) ?: [],
            'currentUser' => Auth::user(),
        ]);
    }

    /**
     * Handles POST submission to update an existing rubric and synchronize its components atomically.
     *
     * Technical Sketch:
     * - Route: `POST /admin/rubrik/{id}/update` (dispatched via `index.php` front controller)
     * - Access Control: Requires authenticated session (`Auth::check()`) with `admin` role (`Auth::hasRole('admin')`)
     * - Validation: Returns 404 when rubric UUID is missing/invalid; validates rubric fields and mode-specific components
     * - Failure Flow: Flashes JSON-encoded `errors` and `old` input, then redirects to `GET /admin/rubrik/{id}/edit`
     * - Success Flow: Updates `rubrik` + `komponen_penilaian` inside PDO transaction, flashes `success`, redirects to `GET /admin/rubrik/{id}`
     *
     * @param string $id Rubric UUID v4 from route parameter
     * @return void Outputs HTTP 404 view or HTTP 302 redirect header and exits
     */
    public function update(string $id): void
    {
        $rubrik = $this->model->getById($id);
        if ($rubrik === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }
        $data = $this->rubrikInput();
        $hasComponentPayload = array_key_exists('komponen_nama', $_POST);
        $components = $hasComponentPayload ? $this->rubrikComponentsInput() : [];
        $errors = $this->validateRubrik($data);
        if ($hasComponentPayload) {
            $errors = array_merge($errors, $this->validateRubrikComponents($components, $data['tipe']));
        }
        if ($errors) $this->backWithErrors($errors, $_POST, '/admin/rubrik/' . $id . '/edit');
        $startedTx = $this->model->beginTransaction();
        try {
            $this->model->update($id, $data);
            if ($hasComponentPayload) {
                $this->model->syncComponents($id, $components, $data['tipe']);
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

    /**
     * Displays the single-component creation form for a rubric when quota remains available.
     *
     * Technical Sketch:
     * - Route: `GET /admin/rubrik/{rubrikId}/komponen/create`
     * - Access Control: Requires `admin` session role (`Auth::hasRole('admin')`)
     * - Quota Guard: Blocks entry when `sempro` weight total >= 100% or `skripsi` max-score total >= 100
     * - Output: Renders `views/admin/rubrik/komponen-form.php` or redirects to `GET /admin/rubrik/{rubrikId}` with flash error
     *
     * @param string $rubrikId Parent rubric UUID v4
     * @return void
     */
    public function createComponent(string $rubrikId): void
    {
        $rubrik = $this->requireRubrik($rubrikId);
        if ($rubrik === null) return;
        if ($rubrik['tipe'] === 'sempro' && $this->componentWeightTotal($rubrikId) >= 100) {
            Auth::flash('error', 'Total bobot komponen sudah mencapai 100%. Komponen baru tidak dapat ditambahkan.');
            header('Location: ' . BASE_URL . '/admin/rubrik/' . $rubrikId);
            exit;
        }
        if ($rubrik['tipe'] === 'skripsi' && $this->componentMaxScoreTotal($rubrikId) >= 100) {
            Auth::flash('error', 'Total nilai maksimal komponen sudah mencapai 100. Komponen baru tidak dapat ditambahkan.');
            header('Location: ' . BASE_URL . '/admin/rubrik/' . $rubrikId);
            exit;
        }
        $this->componentForm($rubrik, false);
    }

    /**
     * Handles POST submission to add a single assessment component to a rubric.
     *
     * Technical Sketch:
     * - Route: `POST /admin/rubrik/{rubrikId}/komponen/store`
     * - Access Control: Requires `admin` session role (`Auth::hasRole('admin')`)
     * - Mode Rules:
     *   - `sempro`: validates `bobot > 0` and cumulative weight <= 100%; sets `min_nilai = bobot`, `max_nilai = bobot * 5`, `parameter_uji = null`
     *   - `skripsi`: validates `0 <= min_nilai <= max_nilai`, `max_nilai > 0`, cumulative `max_nilai <= 100`; auto-fills `bobot = max_nilai`
     * - Failure Flow: Flashes `errors` & `old` and redirects to `GET /admin/rubrik/{rubrikId}/komponen/create`
     * - Success Flow: Inserts row into `komponen_penilaian` inside transaction and redirects to `GET /admin/rubrik/{rubrikId}`
     *
     * @param string $rubrikId Parent rubric UUID v4
     * @return void
     */
    public function storeComponent(string $rubrikId): void
    {
        $rubrik = $this->requireRubrik($rubrikId);
        if ($rubrik === null) return;
        if ($rubrik['tipe'] === 'sempro' && $this->componentWeightTotal($rubrikId) >= 100) {
            Auth::flash('error', 'Total bobot komponen sudah mencapai 100%. Komponen baru tidak dapat ditambahkan.');
            header('Location: ' . BASE_URL . '/admin/rubrik/' . $rubrikId);
            exit;
        }
        if ($rubrik['tipe'] === 'skripsi' && $this->componentMaxScoreTotal($rubrikId) >= 100) {
            Auth::flash('error', 'Total nilai maksimal komponen sudah mencapai 100. Komponen baru tidak dapat ditambahkan.');
            header('Location: ' . BASE_URL . '/admin/rubrik/' . $rubrikId);
            exit;
        }
        $data = $this->componentInput();
        $errors = $this->validateComponent($data, $rubrik, $rubrikId);
        if ($errors) $this->backWithErrors($errors, $_POST, '/admin/rubrik/' . $rubrikId . '/komponen/create');

        if ($rubrik['tipe'] === 'sempro') {
            $bobot = round((float) $data['bobot'], 2);
            $data['bobot'] = $bobot;
            $data['min_nilai'] = $bobot;
            $data['max_nilai'] = round($bobot * 5.0, 2);
            $data['parameter_uji'] = null;
        } else {
            $min = round((float) $data['min_nilai'], 2);
            $max = round((float) $data['max_nilai'], 2);
            $data['min_nilai'] = $min;
            $data['max_nilai'] = $max;
            $data['bobot'] = $max;
            $data['parameter_uji'] = $data['parameter_uji'] === '' ? null : $data['parameter_uji'];
        }

        $startedTx = $this->model->beginTransaction();
        try {
            $this->model->createComponent($rubrikId, $data);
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

    /**
     * Handles POST submission to update a single assessment component in a rubric.
     *
     * Technical Sketch:
     * - Route: `POST /admin/rubrik/{rubrikId}/komponen/{id}/update`
     * - Access Control: Requires `admin` session role (`Auth::hasRole('admin')`)
     * - Mode Rules: Same `sempro` (`bobot` -> `min_nilai`/`max_nilai`) and `skripsi` (`min_nilai`/`max_nilai` -> `bobot`) normalization as `storeComponent()`
     * - Failure Flow: Returns 404 if rubric/component missing; flashes `errors` & `old` and redirects to `edit` form on validation error
     * - Success Flow: Updates `komponen_penilaian` inside transaction and redirects to `GET /admin/rubrik/{rubrikId}`
     *
     * @param string $rubrikId Parent rubric UUID v4
     * @param string $id Component UUID v4
     * @return void
     */
    public function updateComponent(string $rubrikId, string $id): void
    {
        $rubrik = $this->requireRubrik($rubrikId);
        if ($rubrik === null || $this->model->getComponent($id, $rubrikId) === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }
        $data = $this->componentInput();
        $errors = $this->validateComponent($data, $rubrik, $rubrikId, $id);
        if ($errors) $this->backWithErrors($errors, $_POST, '/admin/rubrik/' . $rubrikId . '/komponen/' . $id . '/edit');

        if ($rubrik['tipe'] === 'sempro') {
            $bobot = round((float) $data['bobot'], 2);
            $data['bobot'] = $bobot;
            $data['min_nilai'] = $bobot;
            $data['max_nilai'] = round($bobot * 5.0, 2);
            $data['parameter_uji'] = null;
        } else {
            $min = round((float) $data['min_nilai'], 2);
            $max = round((float) $data['max_nilai'], 2);
            $data['min_nilai'] = $min;
            $data['max_nilai'] = $max;
            $data['bobot'] = $max;
            $data['parameter_uji'] = $data['parameter_uji'] === '' ? null : $data['parameter_uji'];
        }

        $startedTx = $this->model->beginTransaction();
        try {
            $this->model->updateComponent($id, $rubrikId, $data);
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

    /**
     * Soft-deletes a single assessment component without altering explicit weights of sibling components.
     *
     * Technical Sketch:
     * - Route: `POST /admin/rubrik/{rubrikId}/komponen/{id}/delete`
     * - Access Control: Requires `admin` session role (`Auth::hasRole('admin')`)
     * - Persistence: Sets `komponen_penilaian.deleted_at = CURRENT_TIMESTAMP` inside PDO transaction
     * - Response: Returns HTTP 404 when rubric/component is not found; otherwise flashes result and redirects to `GET /admin/rubrik/{rubrikId}`
     *
     * @param string $rubrikId Parent rubric UUID v4
     * @param string $id Component UUID v4
     * @return void
     */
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
        $components = $this->model->getComponents($rubrik['id']);
        $parameterUjiOptions = [];
        if (($rubrik['tipe'] ?? '') === 'skripsi') {
            $seen = [];
            foreach ($components as $item) {
                $param = trim((string) ($item['parameter_uji'] ?? ''));
                if ($param !== '' && !isset($seen[mb_strtolower($param)])) {
                    $seen[mb_strtolower($param)] = true;
                    $parameterUjiOptions[] = $param;
                }
            }
        }

        $this->load->view('views/admin/rubrik/komponen-form.php', [
            'rubrik' => $rubrik, 'component' => $component, 'isEdit' => $isEdit,
            'bobotTotal' => $this->componentWeightTotal($rubrik['id']),
            'maxNilaiTotal' => $this->componentMaxScoreTotal($rubrik['id']),
            'parameterUjiOptions' => $parameterUjiOptions,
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

    private function rubrikComponentsInput(): array
    {
        $ids = is_array($_POST['komponen_id'] ?? null) ? $_POST['komponen_id'] : [];
        $names = is_array($_POST['komponen_nama'] ?? null) ? $_POST['komponen_nama'] : [];
        $params = is_array($_POST['komponen_parameter_uji'] ?? null) ? $_POST['komponen_parameter_uji'] : [];
        $weights = is_array($_POST['komponen_bobot'] ?? null) ? $_POST['komponen_bobot'] : [];
        $minScores = is_array($_POST['komponen_min_nilai'] ?? null) ? $_POST['komponen_min_nilai'] : [];
        $maxScores = is_array($_POST['komponen_max_nilai'] ?? null) ? $_POST['komponen_max_nilai'] : [];

        $count = max(count($names), count($weights), count($params), count($ids), count($minScores), count($maxScores));
        $items = [];
        for ($i = 0; $i < $count; $i++) {
            $items[] = [
                'id'            => trim((string) ($ids[$i] ?? '')),
                'nama'          => trim((string) ($names[$i] ?? '')),
                'parameter_uji' => trim((string) ($params[$i] ?? '')),
                'bobot'         => trim((string) ($weights[$i] ?? '')),
                'min_nilai'     => array_key_exists($i, $minScores) ? trim((string) $minScores[$i]) : '0',
                'max_nilai'     => array_key_exists($i, $maxScores) ? trim((string) $maxScores[$i]) : '',
            ];
        }
        return $items;
    }

    private function validateRubrikComponents(array $components, string $tipe): array
    {
        $errors = [];
        if (empty($components)) {
            $errors[] = 'Minimal harus ada satu komponen penilaian.';
            return $errors;
        }

        $totalWeight = 0.0;
        $totalMaxNilai = 0.0;
        foreach ($components as $index => $component) {
            $rowNum = $index + 1;
            if ($component['nama'] === '') {
                $errors[] = "Nama komponen ke-{$rowNum} wajib diisi.";
            } elseif (mb_strlen($component['nama']) > 150) {
                $errors[] = "Nama komponen ke-{$rowNum} maksimal 150 karakter.";
            }

            if ($tipe === 'sempro') {
                $weightRaw = $component['bobot'];
                if ($weightRaw === '' || !is_numeric($weightRaw) || (float) $weightRaw <= 0 || !is_finite((float) $weightRaw)) {
                    $errors[] = "Bobot komponen ke-{$rowNum} harus berupa angka lebih dari nol.";
                } else {
                    $totalWeight += (float) $weightRaw;
                }
            } elseif ($tipe === 'skripsi') {
                if ($component['parameter_uji'] !== '' && mb_strlen($component['parameter_uji']) > 150) {
                    $errors[] = "Parameter uji komponen ke-{$rowNum} maksimal 150 karakter.";
                }
                $minRaw = $component['min_nilai'] ?? '';
                $maxRaw = $component['max_nilai'] ?? '';
                if ($minRaw === '' || !is_numeric($minRaw) || (float) $minRaw < 0 || !is_finite((float) $minRaw)) {
                    $errors[] = "Nilai minimum komponen ke-{$rowNum} harus angka >= 0.";
                } elseif ($maxRaw === '' || !is_numeric($maxRaw) || (float) $maxRaw <= 0 || !is_finite((float) $maxRaw)) {
                    $errors[] = "Nilai maksimal komponen ke-{$rowNum} harus angka > 0.";
                } elseif ((float) $minRaw > (float) $maxRaw) {
                    $errors[] = "Nilai minimum komponen ke-{$rowNum} tidak boleh melebihi nilai maksimal.";
                } else {
                    $totalMaxNilai += (float) $maxRaw;
                }
            }
        }

        if (empty($errors)) {
            if ($tipe === 'sempro' && abs($totalWeight - 100.0) > 0.000001) {
                $errors[] = 'Total bobot komponen rubrik harus tepat 100%.';
            } elseif ($tipe === 'skripsi' && abs($totalMaxNilai - 100.0) > 0.000001) {
                $errors[] = 'Total nilai maksimal komponen rubrik skripsi harus tepat 100.';
            }
        }

        return $errors;
    }

    private function componentInput(): array
    {
        return [
            'nama' => trim((string) ($_POST['nama'] ?? '')),
            'parameter_uji' => trim((string) ($_POST['parameter_uji'] ?? '')),
            'bobot' => trim((string) ($_POST['bobot'] ?? '')),
            'min_nilai' => array_key_exists('min_nilai', $_POST) ? trim((string) $_POST['min_nilai']) : '0',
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

        if (($rubrik['tipe'] ?? '') === 'sempro') {
            if ($data['bobot'] === '' || !is_numeric($data['bobot']) || (float) $data['bobot'] <= 0 || !is_finite((float) $data['bobot'])) {
                $errors[] = 'Bobot harus berupa angka lebih dari nol.';
            } else {
                $total = $this->componentWeightTotal($rubrikId, $editingId);
                if ($total + (float) $data['bobot'] > 100.000001) {
                    $errors[] = 'Total bobot komponen tidak boleh lebih dari 100%.';
                }
            }
        } elseif (($rubrik['tipe'] ?? '') === 'skripsi') {
            $parameterUji = trim((string) ($data['parameter_uji'] ?? ''));
            if ($parameterUji !== '' && mb_strlen($parameterUji) > 150) {
                $errors[] = 'Parameter uji maksimal 150 karakter.';
            }
            $minRaw = $data['min_nilai'] ?? '';
            $maxRaw = $data['max_nilai'] ?? '';
            if ($minRaw === '' || !is_numeric($minRaw) || (float) $minRaw < 0 || !is_finite((float) $minRaw)) {
                $errors[] = 'Nilai minimum komponen harus berupa angka >= 0.';
            } elseif ($maxRaw === '' || !is_numeric($maxRaw) || (float) $maxRaw <= 0 || !is_finite((float) $maxRaw)) {
                $errors[] = 'Nilai maksimal komponen harus berupa angka > 0.';
            } elseif ((float) $minRaw > (float) $maxRaw) {
                $errors[] = 'Nilai minimum komponen tidak boleh melebihi nilai maksimal.';
            } else {
                $totalMax = $this->componentMaxScoreTotal($rubrikId, $editingId);
                if ($totalMax + (float) $maxRaw > 100.000001) {
                    $errors[] = 'Total nilai maksimal komponen tidak boleh lebih dari 100.';
                }
            }
        }
        return $errors;
    }

    private function componentWeightTotal(string $rubrikId, ?string $excludeId = null): float
    {
        $total = 0.0;
        foreach ($this->model->getComponents($rubrikId) as $component) {
            if ($excludeId !== null && (string) ($component['id'] ?? '') === $excludeId) {
                continue;
            }
            $b = (float) ($component['bobot'] ?? 0);
            $total += $b > 1.000001 ? $b : $b * 100;
        }
        return round($total, 2);
    }

    private function componentMaxScoreTotal(string $rubrikId, ?string $excludeId = null): float
    {
        $total = 0.0;
        foreach ($this->model->getComponents($rubrikId) as $component) {
            if ($excludeId !== null && (string) ($component['id'] ?? '') === $excludeId) {
                continue;
            }
            $total += (float) ($component['max_nilai'] ?? 0);
        }
        return round($total, 2);
    }

    private function backWithErrors(array $errors, array $old, string $path): void
    {
        Auth::flash('errors', json_encode($errors));
        Auth::flash('old', json_encode($old));
        header('Location: ' . BASE_URL . $path);
        exit;
    }
}
