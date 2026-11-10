<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';

class Lokasi
{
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

        $this->load = new Loader();
    }

    public function index(): void
    {
        $lokasiList = [
            ['id' => 1, 'nama' => 'Ruang A-303', 'tipe' => 'Offline'],
            ['id' => 2, 'nama' => 'Zoom Meeting', 'tipe' => 'Online'],
            ['id' => 3, 'nama' => 'Ruang Sidang TIK', 'tipe' => 'Offline'],
        ];

        $this->load->view('views/admin/lokasi/index.php', [
            'lokasiList' => $lokasiList,
            'currentUser' => Auth::user(),
        ]);
    }

    public function create(): void
    {
        $this->load->view('views/admin/lokasi/form.php', [
            'isEdit' => false,
            'lokasi' => [],
            'currentUser' => Auth::user(),
        ]);
    }

    public function edit(string $id): void
    {
        $lokasiList = [
            1 => ['id' => 1, 'nama' => 'Ruang A-303', 'tipe' => 'Offline', 'keterangan' => 'Gedung A, lantai 3'],
            2 => ['id' => 2, 'nama' => 'Zoom Meeting', 'tipe' => 'Online', 'keterangan' => ''],
            3 => ['id' => 3, 'nama' => 'Ruang Sidang TIK', 'tipe' => 'Offline', 'keterangan' => 'Gedung TIK'],
        ];
        $lokasi = $lokasiList[(int) $id] ?? null;

        if ($lokasi === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            return;
        }

        $this->load->view('views/admin/lokasi/form.php', [
            'isEdit' => true,
            'lokasi' => $lokasi,
            'currentUser' => Auth::user(),
        ]);
    }
}
