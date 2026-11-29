<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/dosen/BimbinganSempro.php';
require_once dirname(__DIR__, 3) . '/controllers/dosen/BimbinganSkripsi.php';
require_once dirname(__DIR__, 3) . '/models/DosenBimbinganSemproModel.php';
require_once dirname(__DIR__, 3) . '/models/DosenBimbinganSkripsiModel.php';

function seedDosenBimbinganState(): array
{
    global $conn;
    $now       = date('Y-m-d H:i:s');
    $dosen1Id  = '44444444-4444-4444-8444-444444444401';
    $dosen2Id  = '44444444-4444-4444-8444-444444444402';
    $mhs1Id    = '55555555-5555-4555-8555-555555555501';
    $mhs2Id    = '55555555-5555-4555-8555-555555555502';
    $tahunId   = '88888888-8888-4888-8888-888888888801';
    $pemb1Id   = '66666666-6666-4666-8666-666666666601';
    $pemb2Id   = '66666666-6666-4666-8666-666666666602';
    $ta1Id     = '77777777-7777-4777-8777-777777777701';
    $ta2Id     = '77777777-7777-4777-8777-777777777702';
    $bimSemId  = 'bbbbbbb2-bbbb-4bbb-8bbb-bbbbbbbbbb01';
    $bimSkrId  = 'bbbbbbb2-bbbb-4bbb-8bbb-bbbbbbbbbb02';
    $bimOther  = 'bbbbbbb2-bbbb-4bbb-8bbb-bbbbbbbbbb09';

    $conn->tables['pembimbing'][$pemb1Id] = ['id' => $pemb1Id, 'dosen_id' => $dosen1Id, 'mahasiswa_id' => $mhs1Id, 'created_at' => $now, 'deleted_at' => null];
    $conn->tables['pembimbing'][$pemb2Id] = ['id' => $pemb2Id, 'dosen_id' => $dosen2Id, 'mahasiswa_id' => $mhs2Id, 'created_at' => $now, 'deleted_at' => null];

    $conn->tables['tugas_akhir'][$ta1Id] = [
        'id' => $ta1Id, 'mahasiswa_id' => $mhs1Id, 'topik_dosen_id' => null, 'judul' => 'TA Bimbingan Saya',
        'sub_judul' => '', 'abstrak' => '', 'sumber_referensi' => '[]', 'type' => 'mandiri',
        'dosen_pembimbing_id' => $dosen1Id, 'tahun_akademik_id' => $tahunId, 'status' => 'bimbingan_proposal',
        'created_at' => $now, 'updated_at' => $now, 'deleted_at' => null,
    ];
    $conn->tables['tugas_akhir'][$ta2Id] = [
        'id' => $ta2Id, 'mahasiswa_id' => $mhs2Id, 'topik_dosen_id' => null, 'judul' => 'TA Dosen Lain',
        'sub_judul' => '', 'abstrak' => '', 'sumber_referensi' => '[]', 'type' => 'mandiri',
        'dosen_pembimbing_id' => $dosen2Id, 'tahun_akademik_id' => $tahunId, 'status' => 'bimbingan_proposal',
        'created_at' => $now, 'updated_at' => $now, 'deleted_at' => null,
    ];

    $conn->tables['bimbingan'][$bimSemId] = [
        'id' => $bimSemId, 'pembimbing_id' => $pemb1Id, 'tugas_akhir_id' => $ta1Id, 'tahun_akademik_id' => $tahunId,
        'tahapan' => 1, 'status' => 'pending', 'tipe' => 'sempro', 'tanggal_bimbingan' => $now,
        'topik_bimbingan' => 'Review Bab 1 Sempro', 'catatan' => null, 'created_at' => $now, 'updated_at' => null, 'deleted_at' => null,
    ];
    $conn->tables['bimbingan'][$bimSkrId] = [
        'id' => $bimSkrId, 'pembimbing_id' => $pemb1Id, 'tugas_akhir_id' => $ta1Id, 'tahun_akademik_id' => $tahunId,
        'tahapan' => 1, 'status' => 'pending', 'tipe' => 'skripsi', 'tanggal_bimbingan' => $now,
        'topik_bimbingan' => 'Review Implementasi Bab 4', 'catatan' => null, 'created_at' => $now, 'updated_at' => null, 'deleted_at' => null,
    ];
    $conn->tables['bimbingan'][$bimOther] = [
        'id' => $bimOther, 'pembimbing_id' => $pemb2Id, 'tugas_akhir_id' => $ta2Id, 'tahun_akademik_id' => $tahunId,
        'tahapan' => 1, 'status' => 'pending', 'tipe' => 'sempro', 'tanggal_bimbingan' => $now,
        'topik_bimbingan' => 'Milik Dosen Lain', 'catatan' => null, 'created_at' => $now, 'updated_at' => null, 'deleted_at' => null,
    ];

    return compact('dosen1Id', 'bimSemId', 'bimSkrId', 'bimOther');
}

function getDosenBimbinganTestCases(): array
{
    return [
        [
            'id'       => 'TC-DSN-BSEM-001',
            'group'    => 'dosen-bimbingan-sempro',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses Dosen Bimbingan Sempro tanpa login redirect ke /login dan role non-dosen ditolak 403',
            'target'   => 'DosenBimbinganSemproController::__construct() [controllers/dosen/BimbinganSempro.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $resGuest = TestRuntime::run(function () {
                    new DosenBimbinganSemproController();
                });
                BackendTestCase::assertEquals('/login', $resGuest->redirectUrl);

                foreach (['admin', 'mahasiswa'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);
                    $resRole = TestRuntime::run(function () {
                        new DosenBimbinganSemproController();
                    });
                    BackendTestCase::assertEquals(403, $resRole->statusCode);
                }
            },
        ],
        [
            'id'       => 'TC-DSN-BSEM-002',
            'group'    => 'dosen-bimbingan-sempro',
            'category' => 'Keamanan',
            'priority' => 'P0',
            'title'    => 'getList() & detail() hanya menampilkan bimbingan sempro milik dosen login (Anti-IDOR & SEC-06 non-UUID 404)',
            'target'   => 'DosenBimbinganSemproController::detail(), DosenBimbinganSemproModel::getList/getDetail()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                $ids = seedDosenBimbinganState();

                $model = new DosenBimbinganSemproModel();
                $list  = $model->getList($ids['dosen1Id']);
                BackendTestCase::assertEquals(1, count($list));
                BackendTestCase::assertEquals($ids['bimSemId'], $list[0]['id']);

                // Akses bimbingan milik dosen lain -> 404
                $resOther = TestRuntime::run(function () use ($ids) {
                    (new DosenBimbinganSemproController())->detail($ids['bimOther']);
                });
                BackendTestCase::assertEquals(404, $resOther->statusCode);

                // Parameter non-UUID (SEC-06 regression check: aman mengembalikan 404 pada runtime terproteksi)
                $resNonUuid = TestRuntime::run(function () {
                    (new DosenBimbinganSemproController())->detail('not-a-uuid');
                });
                BackendTestCase::assertEquals(404, $resNonUuid->statusCode);
            },
        ],
        [
            'id'       => 'TC-DSN-BSEM-003',
            'group'    => 'dosen-bimbingan-sempro',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'accept() mengubah status bimbingan sempro pending menjadi diterima dan menolak pemrosesan ulang',
            'target'   => 'DosenBimbinganSemproController::accept(), DosenBimbinganSemproModel::decide()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                $ids = seedDosenBimbinganState();

                $resOk = TestRuntime::run(function () use ($ids) {
                    (new DosenBimbinganSemproController())->accept($ids['bimSemId']);
                });
                BackendTestCase::assertEquals('/dosen/sempro/bimbingan', $resOk->redirectUrl);
                BackendTestCase::assertEquals('Bimbingan berhasil diterima.', Auth::pullFlash('success'));
                BackendTestCase::assertEquals('diterima', $GLOBALS['conn']->tables['bimbingan'][$ids['bimSemId']]['status']);

                // Accept ulang -> ditolak karena status sudah bukan pending
                $resAgain = TestRuntime::run(function () use ($ids) {
                    (new DosenBimbinganSemproController())->accept($ids['bimSemId']);
                });
                BackendTestCase::assertEquals('/dosen/sempro/bimbingan', $resAgain->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'sudah diproses'));
            },
        ],
        [
            'id'       => 'TC-DSN-BSEM-004',
            'group'    => 'dosen-bimbingan-sempro',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'reject() wajib mengisi catatan penolakan dan menyimpan status ditolak + catatan',
            'target'   => 'DosenBimbinganSemproController::reject()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                $ids = seedDosenBimbinganState();

                $_POST = ['catatan' => ''];
                $resEmpty = TestRuntime::run(function () use ($ids) {
                    (new DosenBimbinganSemproController())->reject($ids['bimSemId']);
                });
                BackendTestCase::assertEquals('/dosen/sempro/bimbingan', $resEmpty->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'Catatan dosen wajib diisi'));
                BackendTestCase::assertEquals('pending', $GLOBALS['conn']->tables['bimbingan'][$ids['bimSemId']]['status']);

                $_POST = ['catatan' => 'Perbaiki daftar pustaka sesuai IEEE.'];
                $resOk = TestRuntime::run(function () use ($ids) {
                    (new DosenBimbinganSemproController())->reject($ids['bimSemId']);
                });
                BackendTestCase::assertEquals('/dosen/sempro/bimbingan', $resOk->redirectUrl);
                BackendTestCase::assertEquals('Bimbingan berhasil ditolak.', Auth::pullFlash('success'));
                BackendTestCase::assertEquals('ditolak', $GLOBALS['conn']->tables['bimbingan'][$ids['bimSemId']]['status']);
                BackendTestCase::assertEquals('Perbaiki daftar pustaka sesuai IEEE.', $GLOBALS['conn']->tables['bimbingan'][$ids['bimSemId']]['catatan']);
            },
        ],
        [
            'id'       => 'TC-DSN-BSKR-001',
            'group'    => 'dosen-bimbingan-skripsi',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'RBAC dan siklus accept/reject pada modul Dosen Bimbingan Skripsi',
            'target'   => 'DosenBimbinganSkripsiController, DosenBimbinganSkripsiModel',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');
                $res403 = TestRuntime::run(function () {
                    new DosenBimbinganSkripsiController();
                });
                BackendTestCase::assertEquals(403, $res403->statusCode);

                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                $ids = seedDosenBimbinganState();

                $list = (new DosenBimbinganSkripsiModel())->getList($ids['dosen1Id']);
                BackendTestCase::assertEquals(1, count($list));
                BackendTestCase::assertEquals($ids['bimSkrId'], $list[0]['id']);

                $resAccept = TestRuntime::run(function () use ($ids) {
                    (new DosenBimbinganSkripsiController())->accept($ids['bimSkrId']);
                });
                BackendTestCase::assertEquals('/dosen/skripsi/bimbingan', $resAccept->redirectUrl);
                BackendTestCase::assertEquals('Bimbingan berhasil diterima.', Auth::pullFlash('success'));
                BackendTestCase::assertEquals('diterima', $GLOBALS['conn']->tables['bimbingan'][$ids['bimSkrId']]['status']);

                $resIndex = TestRuntime::run(function () {
                    (new DosenBimbinganSkripsiController())->index();
                });
                BackendTestCase::assertEquals(200, $resIndex->statusCode);
                BackendTestCase::assertTrue(str_contains($resIndex->body, '/dosen/skripsi/bimbingan'));
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=dosen-bimbingan-sempro,dosen-bimbingan-skripsi';
    require dirname(__DIR__) . '/run.php';
}
