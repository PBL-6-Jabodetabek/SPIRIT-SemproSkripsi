<?php
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/DosenBimbinganSkripsiModel.php';

class BimbinganSkripsi
{
    private DosenBimbinganSkripsiModel $model;
    private Loader $load;
    private string $dosenId;
    private string $basePath = '/dosen/skripsi/bimbingan';

    public function __construct()
    {
        Auth::startSession();
        if (!Auth::check()) {
            header('Location: ' . BASE_URL . '/login');
            exit;
        }
        if (!Auth::hasRole('dosen')) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }
        $this->model = new DosenBimbinganSkripsiModel();
        $this->load = new Loader();
        $this->dosenId = $this->model->dosenIdForUser((string) (Auth::user()['id'] ?? '')) ?? '';
    }

    public function index(): void
    {
        $rawTanggal = trim((string) ($_GET['tanggal'] ?? ''));
        $tanggalObj = $rawTanggal !== '' ? DateTimeImmutable::createFromFormat('!Y-m-d', $rawTanggal) : false;
        $tanggal = ($tanggalObj instanceof DateTimeImmutable && $tanggalObj->format('Y-m-d') === $rawTanggal) ? $rawTanggal : '';

        $rawTahapan = trim((string) ($_GET['tahapan'] ?? ''));
        $tahapanInt = $rawTahapan !== '' ? filter_var($rawTahapan, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
        $tahapan = $tahapanInt !== false ? (string) $tahapanInt : '';

        $filters = ['nama' => trim((string) ($_GET['nama'] ?? '')), 'tanggal' => $tanggal, 'tahapan' => $tahapan];
        $this->load->view('views/dosen/bimbingan-skripsi/index.php', ['tipe' => 'skripsi', 'title' => 'Bimbingan Skripsi', 'basePath' => $this->basePath, 'filters' => $filters, 'requests' => $this->model->getList($this->dosenId, $filters), 'success' => Auth::pullFlash('success'), 'error' => Auth::pullFlash('error'), 'currentUser' => Auth::user()]);
    }

    public function create(): void
    {
        $tasks = $this->model->getTasksForDosen($this->dosenId);
        $rawTaskId = trim((string) ($_GET['tugas_akhir_id'] ?? ''));
        $selectedTaskId = \Ramsey\Uuid\Uuid::isValid($rawTaskId) ? $rawTaskId : '';
        $nextTahapan = $selectedTaskId !== '' ? $this->model->getNextTahapan($selectedTaskId, $this->dosenId) : 1;
        $oldJson = Auth::pullFlash('old');
        $errorsJson = Auth::pullFlash('errors');
        $this->load->view('views/dosen/bimbingan-skripsi/form.php', [
            'title' => 'Tambah Bimbingan Skripsi',
            'basePath' => $this->basePath,
            'tasks' => $tasks,
            'selectedTaskId' => $selectedTaskId,
            'nextTahapan' => $nextTahapan,
            'request' => [],
            'old' => $oldJson ? (json_decode($oldJson, true) ?: []) : [],
            'errors' => $errorsJson ? (json_decode($errorsJson, true) ?: []) : [],
            'currentUser' => Auth::user(),
        ]);
    }

    public function store(): void
    {
        $taId = trim((string) ($_POST['tugas_akhir_id'] ?? ''));
        $date = trim((string) ($_POST['tanggal_bimbingan'] ?? ''));
        $parsed = DateTime::createFromFormat('Y-m-d\TH:i', $date);
        $biayaRaw = trim((string) ($_POST['biaya'] ?? ''));
        if ($biayaRaw === '') {
            $biayaRaw = '0';
        }
        $data = [
            'tugas_akhir_id' => $taId,
            'tanggal_bimbingan' => $parsed ? $parsed->format('Y-m-d H:i:s') : $date,
            'lokasi' => trim((string) ($_POST['lokasi'] ?? '')),
            'tujuan' => trim((string) ($_POST['tujuan'] ?? '')),
            'hasil' => trim((string) ($_POST['hasil'] ?? '')),
            'biaya' => is_numeric($biayaRaw) ? number_format((float) $biayaRaw, 2, '.', '') : $biayaRaw,
        ];

        $errors = [];
        if ($taId === '') $errors[] = 'Mahasiswa dan tugas akhir wajib dipilih.';
        if ($data['tanggal_bimbingan'] === '' || !strtotime($data['tanggal_bimbingan'])) $errors[] = 'Tanggal bimbingan wajib diisi dengan benar.';
        if ($data['lokasi'] === '' || mb_strlen($data['lokasi']) > 255) $errors[] = 'Lokasi bimbingan wajib diisi maksimal 255 karakter.';
        if ($data['tujuan'] === '') $errors[] = 'Tujuan bimbingan wajib diisi.';
        if ($data['hasil'] === '') $errors[] = 'Hasil bimbingan wajib diisi.';
        if (!is_numeric($data['biaya']) || (float) $data['biaya'] < 0 || (float) $data['biaya'] > 9999999999.99) {
            $errors[] = 'Biaya bimbingan harus berupa angka valid (minimal 0).';
        }

        $redirectBack = '/dosen/skripsi/bimbingan/create' . ($taId !== '' ? '?tugas_akhir_id=' . rawurlencode($taId) : '');
        if ($errors) {
            Auth::flash('errors', json_encode($errors, JSON_UNESCAPED_UNICODE));
            Auth::flash('old', json_encode($_POST, JSON_UNESCAPED_UNICODE));
            header('Location: ' . BASE_URL . $redirectBack);
            exit;
        }

        try {
            $id = $this->model->create($this->dosenId, $data);
            Auth::flash('success', 'Bimbingan berhasil ditambahkan.');
            header('Location: ' . BASE_URL . '/dosen/skripsi/bimbingan/' . rawurlencode($id));
            exit;
        } catch (Throwable $e) {
            error_log('BimbinganSkripsi::store: ' . $e->getMessage());
            Auth::flash('errors', json_encode(['Bimbingan gagal ditambahkan. Pastikan mahasiswa termasuk bimbingan Anda.'], JSON_UNESCAPED_UNICODE));
            Auth::flash('old', json_encode($_POST, JSON_UNESCAPED_UNICODE));
            header('Location: ' . BASE_URL . $redirectBack);
            exit;
        }
    }

    public function detail(string $id): void
    {
        $request = $this->model->getDetail($id, $this->dosenId);
        if (!$request) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }
        $this->load->view('views/dosen/bimbingan-skripsi/detail.php', ['title' => 'Detail Bimbingan Skripsi', 'basePath' => $this->basePath, 'request' => $request, 'success' => Auth::pullFlash('success'), 'error' => Auth::pullFlash('error'), 'currentUser' => Auth::user()]);
    }

    public function edit(string $id): void
    {
        $request = $this->model->getDetail($id, $this->dosenId);
        if (!$request) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }
        $oldJson = Auth::pullFlash('old');
        $errorsJson = Auth::pullFlash('errors');
        $this->load->view('views/dosen/bimbingan-skripsi/form.php', [
            'title' => 'Edit Bimbingan Skripsi',
            'basePath' => $this->basePath,
            'request' => $request,
            'old' => $oldJson ? (json_decode($oldJson, true) ?: []) : [],
            'errors' => $errorsJson ? (json_decode($errorsJson, true) ?: []) : [],
            'currentUser' => Auth::user(),
        ]);
    }

    public function update(string $id): void
    {
        $request = $this->model->getDetail($id, $this->dosenId);
        if (!$request) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $date = trim((string) ($_POST['tanggal_bimbingan'] ?? ''));
        $parsed = DateTime::createFromFormat('Y-m-d\TH:i', $date);
        $biayaRaw = trim((string) ($_POST['biaya'] ?? ''));
        if ($biayaRaw === '') {
            $biayaRaw = '0';
        }
        $data = [
            'tahapan' => trim((string) ($_POST['tahapan'] ?? '')),
            'status' => trim((string) ($_POST['status'] ?? (string) ($request['status'] ?? 'pending'))),
            'tanggal_bimbingan' => $parsed ? $parsed->format('Y-m-d H:i:s') : $date,
            'lokasi' => trim((string) ($_POST['lokasi'] ?? '')),
            'tujuan' => trim((string) ($_POST['tujuan'] ?? '')),
            'hasil' => trim((string) ($_POST['hasil'] ?? '')),
            'biaya' => is_numeric($biayaRaw) ? number_format((float) $biayaRaw, 2, '.', '') : $biayaRaw,
        ];

        $errors = [];
        if ($data['tanggal_bimbingan'] === '' || !strtotime($data['tanggal_bimbingan'])) $errors[] = 'Tanggal bimbingan wajib diisi dengan benar.';
        if (!ctype_digit($data['tahapan']) || (int) $data['tahapan'] < 1) $errors[] = 'Tahapan harus berupa angka minimal 1.';
        if ($data['lokasi'] === '' || mb_strlen($data['lokasi']) > 255) $errors[] = 'Lokasi bimbingan wajib diisi maksimal 255 karakter.';
        if ($data['tujuan'] === '') $errors[] = 'Tujuan bimbingan wajib diisi.';
        if ($data['hasil'] === '') $errors[] = 'Hasil bimbingan wajib diisi.';
        if (!is_numeric($data['biaya']) || (float) $data['biaya'] < 0 || (float) $data['biaya'] > 9999999999.99) {
            $errors[] = 'Biaya bimbingan harus berupa angka valid (minimal 0).';
        }
        if (!in_array($data['status'], ['pending', 'diterima'], true)) $errors[] = 'Status bimbingan tidak valid.';

        if ($errors) {
            Auth::flash('errors', json_encode($errors, JSON_UNESCAPED_UNICODE));
            Auth::flash('old', json_encode($_POST, JSON_UNESCAPED_UNICODE));
            header('Location: ' . BASE_URL . '/dosen/skripsi/bimbingan/' . rawurlencode($id) . '/edit');
            exit;
        }

        try {
            $ok = $this->model->update($id, $this->dosenId, $data);
            Auth::flash($ok ? 'success' : 'error', $ok ? 'Bimbingan berhasil diperbarui.' : 'Bimbingan gagal diperbarui.');
        } catch (Throwable $e) {
            error_log('BimbinganSkripsi::update: ' . $e->getMessage());
            Auth::flash('error', 'Bimbingan gagal diperbarui.');
        }
        header('Location: ' . BASE_URL . '/dosen/skripsi/bimbingan/' . rawurlencode($id));
        exit;
    }

    public function delete(string $id): void
    {
        $ok = $this->model->delete($id, $this->dosenId);
        Auth::flash($ok ? 'success' : 'error', $ok ? 'Bimbingan berhasil dihapus.' : 'Bimbingan tidak ditemukan.');
        header('Location: ' . BASE_URL . '/dosen/skripsi/bimbingan');
        exit;
    }

    public function accept(string $id): void
    {
        $this->decide($id, 'diterima');
    }
    public function reject(string $id): void
    {
        Auth::flash('error', 'Penolakan bimbingan sudah tidak tersedia.');
        header('Location: ' . BASE_URL . '/dosen/skripsi/bimbingan');
        exit;
    }

    private function decide(string $id, string $status): void
    {
        if ($status !== 'diterima') {
            Auth::flash('error', 'Status bimbingan tidak valid.');
            header('Location: ' . BASE_URL . '/dosen/skripsi/bimbingan');
            exit;
        }

        $updateData = null;
        if (isset($_POST['lokasi']) || isset($_POST['tujuan']) || isset($_POST['hasil']) || isset($_POST['tanggal_bimbingan']) || isset($_POST['biaya'])) {
            $lokasi = trim((string) ($_POST['lokasi'] ?? ''));
            $tujuan = trim((string) ($_POST['tujuan'] ?? ''));
            $hasil = trim((string) ($_POST['hasil'] ?? ''));
            $biayaRaw = trim((string) ($_POST['biaya'] ?? ''));
            if ($biayaRaw === '') {
                $biayaRaw = '0';
            }
            $tanggalRaw = trim((string) ($_POST['tanggal_bimbingan'] ?? ''));
            $ts = $tanggalRaw !== '' ? strtotime($tanggalRaw) : false;

            if ($lokasi === '' || mb_strlen($lokasi) > 255) {
                Auth::flash('error', 'Lokasi bimbingan wajib diisi maksimal 255 karakter.');
                header('Location: ' . BASE_URL . '/dosen/skripsi/bimbingan/' . rawurlencode($id));
                exit;
            }
            if ($tujuan === '' || $hasil === '') {
                Auth::flash('error', 'Tujuan dan hasil bimbingan wajib diisi.');
                header('Location: ' . BASE_URL . '/dosen/skripsi/bimbingan/' . rawurlencode($id));
                exit;
            }
            if (!is_numeric($biayaRaw) || (float) $biayaRaw < 0 || (float) $biayaRaw > 9999999999.99) {
                Auth::flash('error', 'Biaya bimbingan harus berupa angka valid (minimal 0).');
                header('Location: ' . BASE_URL . '/dosen/skripsi/bimbingan/' . rawurlencode($id));
                exit;
            }
            if ($ts === false) {
                Auth::flash('error', 'Format tanggal bimbingan tidak valid.');
                header('Location: ' . BASE_URL . '/dosen/skripsi/bimbingan/' . rawurlencode($id));
                exit;
            }

            $updateData = [
                'tanggal_bimbingan' => date('Y-m-d H:i:s', $ts),
                'lokasi'            => $lokasi,
                'tujuan'            => $tujuan,
                'hasil'             => $hasil,
                'biaya'             => number_format((float) $biayaRaw, 2, '.', ''),
            ];
        }

        try {
            $ok = $this->model->decide($id, $this->dosenId, $status, $updateData);
            Auth::flash($ok ? 'success' : 'error', $ok ? 'Bimbingan berhasil diterima.' : 'Bimbingan tidak tersedia atau sudah diproses.');
        } catch (Throwable $e) {
            error_log('BimbinganSkripsi::decide: ' . $e->getMessage());
            Auth::flash('error', 'Bimbingan gagal diproses.');
        }
        header('Location: ' . BASE_URL . '/dosen/skripsi/bimbingan');
        exit;
    }
}
