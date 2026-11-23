<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/mahasiswa/PengajuanJudul.php';
require_once dirname(__DIR__, 3) . '/models/MahasiswaPengajuanJudulModel.php';

function getMahasiswaPengajuanJudulTestCases(): array
{
    return [
        [
            'id'       => 'TC-MHS-JUD-001',
            'group'    => 'mahasiswa-pengajuan-judul',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Pengajuan Judul tanpa login diarahkan ke /login',
            'target'   => 'MahasiswaPengajuanJudul::__construct() [controllers/mahasiswa/PengajuanJudul.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $res = TestRuntime::run(function () {
                    new MahasiswaPengajuanJudul();
                });
                BackendTestCase::assertEquals('/login', $res->redirectUrl);
            },
        ],
        [
            'id'       => 'TC-MHS-JUD-002',
            'group'    => 'mahasiswa-pengajuan-judul',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Pengajuan Judul oleh role non-mahasiswa ditolak dengan HTTP 403',
            'target'   => 'MahasiswaPengajuanJudul::__construct()',
            'run'      => function (): void {
                foreach (['admin', 'dosen'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);
                    $res = TestRuntime::run(function () {
                        new MahasiswaPengajuanJudul();
                    });
                    BackendTestCase::assertEquals(403, $res->statusCode);
                }
            },
        ],
        [
            'id'       => 'TC-MHS-JUD-003',
            'group'    => 'mahasiswa-pengajuan-judul',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Halaman pengajuan judul menampilkan master data tahun akademik dan opsi dosen',
            'target'   => 'MahasiswaPengajuanJudul::index()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');
                $res = TestRuntime::run(function () {
                    $ctrl = new MahasiswaPengajuanJudul();
                    $ctrl->index();
                });
                BackendTestCase::assertEquals(200, $res->statusCode);
            },
        ],
        [
            'id'       => 'TC-MHS-JUD-004',
            'group'    => 'mahasiswa-pengajuan-judul',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Validasi store() menolak jika judul atau abstrak kosong',
            'target'   => 'MahasiswaPengajuanJudul::store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');
                $_POST = [
                    'judul'            => '',
                    'sub_judul'        => '',
                    'abstrak'          => '',
                    'pembimbing_ids'   => ['44444444-4444-4444-8444-444444444401', '44444444-4444-4444-8444-444444444402'],
                    'sumber_referensi' => ['Jurnal IEEE 2024'],
                ];
                $res = TestRuntime::run(function () {
                    $ctrl = new MahasiswaPengajuanJudul();
                    $ctrl->store();
                });
                BackendTestCase::assertEquals('/mahasiswa/pengajuan-judul', $res->redirectUrl);
                $errors = json_decode((string)Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertTrue(count($errors) >= 2);
            },
        ],
        [
            'id'       => 'TC-MHS-JUD-005',
            'group'    => 'mahasiswa-pengajuan-judul',
            'category' => 'Boundary',
            'priority' => 'P0',
            'title'    => 'Validasi store() menolak jika jumlah dosen pembimbing bukan tepat 3 dosen',
            'target'   => 'MahasiswaPengajuanJudul::store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');
                $_POST = [
                    'judul'            => 'Rancang Bangun Sistem Informasi Akademik Berbasis Cloud',
                    'sub_judul'        => '',
                    'abstrak'          => 'Abstrak penelitian sistem cloud...',
                    'pembimbing_ids'   => ['44444444-4444-4444-8444-444444444401', '44444444-4444-4444-8444-444444444402'], // Cuma 2 dosen
                    'sumber_referensi' => ['Jurnal IEEE 2024'],
                ];
                $res = TestRuntime::run(function () {
                    $ctrl = new MahasiswaPengajuanJudul();
                    $ctrl->store();
                });
                BackendTestCase::assertEquals('/mahasiswa/pengajuan-judul', $res->redirectUrl);
                $errors = json_decode((string)Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertTrue(in_array('Pilih tepat tiga dosen pembimbing.', $errors, true));
            },
        ],
        [
            'id'       => 'TC-MHS-JUD-006',
            'group'    => 'mahasiswa-pengajuan-judul',
            'category' => 'Boundary',
            'priority' => 'P0',
            'title'    => 'Validasi store() menolak jika ada dosen pembimbing yang dipilih duplikat',
            'target'   => 'MahasiswaPengajuanJudul::store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');
                $_POST = [
                    'judul'            => 'Rancang Bangun Sistem Informasi Akademik Berbasis Cloud',
                    'sub_judul'        => '',
                    'abstrak'          => 'Abstrak penelitian sistem cloud...',
                    'pembimbing_ids'   => [
                        '44444444-4444-4444-8444-444444444401',
                        '44444444-4444-4444-8444-444444444401', // Duplikat
                        '44444444-4444-4444-8444-444444444402'
                    ],
                    'sumber_referensi' => ['Jurnal IEEE 2024'],
                ];
                $res = TestRuntime::run(function () {
                    $ctrl = new MahasiswaPengajuanJudul();
                    $ctrl->store();
                });
                BackendTestCase::assertEquals('/mahasiswa/pengajuan-judul', $res->redirectUrl);
                $errors = json_decode((string)Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertTrue(in_array('Dosen pembimbing tidak boleh dipilih lebih dari satu kali.', $errors, true));
            },
        ],
        [
            'id'       => 'TC-MHS-JUD-007',
            'group'    => 'mahasiswa-pengajuan-judul',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Mahasiswa berhasil menyimpan pengajuan judul mandiri ke database',
            'target'   => 'MahasiswaPengajuanJudulModel::create()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new MahasiswaPengajuanJudulModel();
                $mhsId = '55555555-5555-4555-8555-555555555501';
                $taId = $model->create([
                    'mahasiswa_id'      => $mhsId,
                    'user_id'           => '22222222-2222-4222-8222-222222222204',
                    'tahun_akademik_id' => '88888888-8888-4888-8888-888888888801',
                    'judul'             => 'Implementasi Antigravity AI pada Sistem Sempro',
                    'sub_judul'         => 'Studi Kasus Jurusan TIK',
                    'abstrak'           => 'Penelitian optimasi alur pengujian tugas akhir dengan kecerdasan buatan.',
                    'topik_dosen_id'    => '',
                    'group_id'          => null,
                    'type'              => 'topik_sendiri',
                    'sumber_referensi'  => json_encode(['Jurnal AI 2026', 'Prosiding Nasional 2025']),
                    'pembimbing_ids'    => [
                        '44444444-4444-4444-8444-444444444401',
                        '44444444-4444-4444-8444-444444444402',
                    ],
                ]);
                BackendTestCase::assertTrue(!empty($taId));
                BackendTestCase::assertTrue($model->hasSubmitted($mhsId));
            },
        ],
        [
            'id'       => 'TC-MHS-JUD-008',
            'group'    => 'mahasiswa-pengajuan-judul',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Mahasiswa yang sudah pernah mengajukan judul ditolak mengajukan kembali',
            'target'   => 'MahasiswaPengajuanJudul::store(), MahasiswaPengajuanJudulModel::hasSubmitted()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new MahasiswaPengajuanJudulModel();
                $mhsId = '55555555-5555-4555-8555-555555555501';
                // Buat submission pertama
                $model->create([
                    'mahasiswa_id'      => $mhsId,
                    'user_id'           => '22222222-2222-4222-8222-222222222204',
                    'tahun_akademik_id' => '88888888-8888-4888-8888-888888888801',
                    'judul'             => 'Judul Pertama',
                    'sub_judul'         => '',
                    'abstrak'           => 'Abstrak Pertama',
                    'topik_dosen_id'    => '',
                    'group_id'          => null,
                    'type'              => 'topik_sendiri',
                    'sumber_referensi'  => json_encode(['Ref']),
                    'pembimbing_ids'    => ['44444444-4444-4444-8444-444444444401'],
                ]);
                // Coba store kedua kalinya via controller
                BackendTestCase::loginAs('mahasiswa');
                $res = TestRuntime::run(function () {
                    $ctrl = new MahasiswaPengajuanJudul();
                    $ctrl->store();
                });
                BackendTestCase::assertEquals('/mahasiswa/pengajuan-judul', $res->redirectUrl);
                $error = Auth::pullFlash('error');
                BackendTestCase::assertTrue(str_contains((string)$error, 'hanya dapat dikirim satu kali'));
            },
        ],
        [
            'id'       => 'TC-MHS-JUD-009',
            'group'    => 'mahasiswa-pengajuan-judul',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Mengambil detail submission mahasiswa yang tersimpan',
            'target'   => 'MahasiswaPengajuanJudulModel::getSubmissionForMahasiswa()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new MahasiswaPengajuanJudulModel();
                $mhsId = '55555555-5555-4555-8555-555555555501';
                $model->create([
                    'mahasiswa_id'      => $mhsId,
                    'user_id'           => '22222222-2222-4222-8222-222222222204',
                    'tahun_akademik_id' => '88888888-8888-4888-8888-888888888801',
                    'judul'             => 'Judul Tersimpan',
                    'sub_judul'         => 'Subjudul Tersimpan',
                    'abstrak'           => 'Abstrak Lengkap',
                    'topik_dosen_id'    => '',
                    'group_id'          => null,
                    'type'              => 'topik_sendiri',
                    'sumber_referensi'  => json_encode(['IEEE Reference 2026']),
                    'pembimbing_ids'    => ['44444444-4444-4444-8444-444444444401'],
                ]);
                $submission = $model->getSubmissionForMahasiswa($mhsId);
                BackendTestCase::assertTrue($submission !== null);
                BackendTestCase::assertEquals('Judul Tersimpan', $submission['judul']);
                BackendTestCase::assertEquals('pengajuan_judul', $submission['status']);
            },
        ],
        [
            'id'       => 'TC-MHS-JUD-010',
            'group'    => 'mahasiswa-pengajuan-judul',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'storeSkripsi() memvalidasi input dan mengarahkan redirect ke /pengajuan-skripsi pada gagal maupun sukses',
            'target'   => 'MahasiswaPengajuanJudul::storeSkripsi() [controllers/mahasiswa/PengajuanJudul.php]',
            'run'      => function (): void {
                // 1. Validasi gagal -> redirect ke /pengajuan-skripsi
                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');
                $_POST = [
                    'judul'            => '',
                    'sub_judul'        => '',
                    'abstrak'          => '',
                    'pembimbing_ids'   => [],
                    'sumber_referensi' => [],
                ];
                $resInvalid = TestRuntime::run(function () {
                    (new MahasiswaPengajuanJudul())->storeSkripsi();
                });
                BackendTestCase::assertEquals('/pengajuan-skripsi', $resInvalid->redirectUrl);
                $errors = json_decode((string) Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertTrue(count($errors) >= 2);

                // 2. Pengajuan valid dengan 3 dosen pembimbing -> sukses dan redirect ke /pengajuan-skripsi
                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');
                $d3Id = '44444444-4444-4444-8444-444444444403';
                $GLOBALS['conn']->tables['dosen'][$d3Id] = [
                    'id'             => $d3Id,
                    'nip'            => '199001012018011003',
                    'nidn'           => '0001019003',
                    'nama_lengkap'   => 'Hendra Gunawan',
                    'gelar_depan'    => 'Dr.',
                    'gelar_belakang' => 'M.Kom.',
                    'prodi_id'       => '33333333-3333-4333-8333-333333333301',
                    'user_id'        => '22222222-2222-4222-8222-222222222299',
                    'created_at'     => date('Y-m-d H:i:s'),
                    'deleted_at'     => null,
                ];
                $_POST = [
                    'judul'            => 'Implementasi Arsitektur Microservices untuk Skripsi',
                    'sub_judul'        => 'Studi Kasus Portal Akademik',
                    'abstrak'          => 'Abstrak penelitian skripsi berbasis microservices.',
                    'pembimbing_ids'   => [
                        '44444444-4444-4444-8444-444444444401',
                        '44444444-4444-4444-8444-444444444402',
                        $d3Id,
                    ],
                    'sumber_referensi' => ['IEEE Software 2026'],
                ];
                $resOk = TestRuntime::run(function () {
                    (new MahasiswaPengajuanJudul())->storeSkripsi();
                });
                BackendTestCase::assertEquals('/pengajuan-skripsi', $resOk->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('success'), 'skripsi'));
                BackendTestCase::assertTrue((new MahasiswaPengajuanJudulModel())->hasSubmitted('55555555-5555-4555-8555-555555555501'));
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=mahasiswa-pengajuan-judul';
    require dirname(__DIR__) . '/run.php';
}
