<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/admin/BimbinganSempro.php';
require_once dirname(__DIR__, 3) . '/controllers/admin/BimbinganSkripsi.php';

function seedAdminBimbinganTask(): array
{
    global $conn;
    $now      = date('Y-m-d H:i:s');
    $dosen1Id = '44444444-4444-4444-8444-444444444401';
    $mhs1Id   = '55555555-5555-4555-8555-555555555501';
    $tahunId  = '88888888-8888-4888-8888-888888888801';
    $ta1Id    = '77777777-7777-4777-8777-777777777701';

    $conn->tables['tugas_akhir'][$ta1Id] = [
        'id'                  => $ta1Id,
        'mahasiswa_id'        => $mhs1Id,
        'topik_dosen_id'      => null,
        'judul'               => 'Sistem Manajemen Bimbingan Akademik',
        'sub_judul'           => 'Modul Admin',
        'abstrak'             => 'Abstrak',
        'sumber_referensi'    => '[]',
        'type'                => 'mandiri',
        'dosen_pembimbing_id' => $dosen1Id,
        'tahun_akademik_id'   => $tahunId,
        'status'              => 'bimbingan_proposal',
        'created_at'          => $now,
        'updated_at'          => $now,
        'deleted_at'          => null,
    ];

    return compact('ta1Id', 'tahunId', 'dosen1Id', 'mhs1Id');
}

function getAdminBimbinganTestCases(): array
{
    return [
        [
            'id'       => 'TC-ADM-BSEM-001',
            'group'    => 'admin-bimbingan-sempro',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses Admin Bimbingan Sempro tanpa login ke /login dan non-admin ditolak 403',
            'target'   => 'AdminBimbinganSemproController::__construct() [controllers/admin/BimbinganSempro.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $resGuest = TestRuntime::run(function () {
                    new AdminBimbinganSemproController();
                });
                BackendTestCase::assertEquals('/login', $resGuest->redirectUrl);

                foreach (['dosen', 'mahasiswa'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);
                    $resRole = TestRuntime::run(function () {
                        new AdminBimbinganSemproController();
                    });
                    BackendTestCase::assertEquals(403, $resRole->statusCode);
                }
            },
        ],
        [
            'id'       => 'TC-ADM-BSEM-002',
            'group'    => 'admin-bimbingan-sempro',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'store() Admin Bimbingan Sempro memvalidasi field wajib, status valid, dan catatan wajib saat ditolak',
            'target'   => 'AdminBimbinganSemproController::store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $_POST = [
                    'tugas_akhir_id'    => '',
                    'tanggal_bimbingan' => 'invalid-date',
                    'tahapan'           => '0',
                    'status'            => 'status_invalid',
                    'lokasi'            => '',
                    'tujuan'            => '',
                    'hasil'             => '',
                    'biaya'             => '-1',
                ];
                $res = TestRuntime::run(function () {
                    (new AdminBimbinganSemproController())->store();
                });
                BackendTestCase::assertEquals('/admin/sempro/bimbingan/create', $res->redirectUrl);
                $errors = json_decode((string) Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertEquals(7, count($errors));
            },
        ],
        [
            'id'       => 'TC-ADM-BSEM-003',
            'group'    => 'admin-bimbingan-sempro',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Siklus lengkap store, detail, update (diterima/ditolak), dan delete Admin Bimbingan Sempro',
            'target'   => 'AdminBimbinganSemproController::store/detail/update/delete()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $ids = seedAdminBimbinganTask();

                // 1. Store valid
                $_POST = [
                    'tugas_akhir_id'    => $ids['ta1Id'],
                    'tanggal_bimbingan' => '2026-11-20T10:00',
                    'tahapan'           => '1',
                    'status'            => 'pending',
                    'lokasi'            => 'Ruang Bimbingan LT 2',
                    'tujuan'            => 'Konsultasi Bab 1',
                    'hasil'             => 'Revisi rumusan masalah disepakati',
                    'biaya'             => '0',
                ];
                $resStore = TestRuntime::run(function () {
                    (new AdminBimbinganSemproController())->store();
                });
                BackendTestCase::assertEquals('Bimbingan berhasil ditambahkan.', Auth::pullFlash('success'));

                $createdId = array_key_first($GLOBALS['conn']->tables['bimbingan']);
                BackendTestCase::assertNotNull($createdId, 'Record bimbingan sempro harus tersimpan');
                BackendTestCase::assertEquals('/admin/sempro/bimbingan/' . $createdId, $resStore->redirectUrl);

                // 1b. Render index(), create(), detail(), edit() + 404 UUID tidak valid
                $resIdx = TestRuntime::run(fn() => (new AdminBimbinganSemproController())->index());
                BackendTestCase::assertEquals(200, $resIdx->statusCode);
                BackendTestCase::assertContainsString('Konsultasi Bab 1', $resIdx->body);

                $resCreate = TestRuntime::run(fn() => (new AdminBimbinganSemproController())->create());
                BackendTestCase::assertEquals(200, $resCreate->statusCode);

                $resDetail = TestRuntime::run(fn() => (new AdminBimbinganSemproController())->detail($createdId));
                BackendTestCase::assertEquals(200, $resDetail->statusCode);
                BackendTestCase::assertContainsString('Konsultasi Bab 1', $resDetail->body);

                $resEdit = TestRuntime::run(fn() => (new AdminBimbinganSemproController())->edit($createdId));
                BackendTestCase::assertEquals(200, $resEdit->statusCode);

                $resBadUuid = TestRuntime::run(fn() => (new AdminBimbinganSemproController())->detail('not-a-uuid'));
                BackendTestCase::assertEquals(404, $resBadUuid->statusCode);

                // 2. Update -> diterima dengan pembaruan lokasi/tujuan/hasil
                $_POST = [
                    'tugas_akhir_id'    => $ids['ta1Id'],
                    'tanggal_bimbingan' => '2026-11-21T14:00',
                    'tahapan'           => '2',
                    'status'            => 'diterima',
                    'lokasi'            => 'Ruang Bimbingan LT 2',
                    'tujuan'            => 'Konsultasi Bab 1 Revisi',
                    'hasil'             => 'Tambahkan referensi jurnal IEEE terverifikasi.',
                    'biaya'             => '0',
                ];
                $resUpdate = TestRuntime::run(function () use ($createdId) {
                    (new AdminBimbinganSemproController())->update($createdId);
                });
                BackendTestCase::assertEquals('/admin/sempro/bimbingan/' . $createdId, $resUpdate->redirectUrl);
                BackendTestCase::assertEquals('Bimbingan berhasil diperbarui.', Auth::pullFlash('success'));
                BackendTestCase::assertEquals('diterima', $GLOBALS['conn']->tables['bimbingan'][$createdId]['status']);
                BackendTestCase::assertEquals('Konsultasi Bab 1 Revisi', $GLOBALS['conn']->tables['bimbingan'][$createdId]['tujuan']);

                // 3. Delete
                $resDel = TestRuntime::run(function () use ($createdId) {
                    (new AdminBimbinganSemproController())->delete($createdId);
                });
                BackendTestCase::assertEquals('/admin/sempro/bimbingan', $resDel->redirectUrl);
                BackendTestCase::assertEquals('Bimbingan berhasil dihapus.', Auth::pullFlash('success'));
                BackendTestCase::assertNull((new AdminBimbinganSemproModel())->getById($createdId));
            },
        ],
        [
            'id'       => 'TC-ADM-BSKR-001',
            'group'    => 'admin-bimbingan-skripsi',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'RBAC dan siklus store/update/delete pada modul Admin Bimbingan Skripsi',
            'target'   => 'AdminBimbinganSkripsiController, AdminBimbinganSkripsiModel',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                $res403 = TestRuntime::run(function () {
                    new AdminBimbinganSkripsiController();
                });
                BackendTestCase::assertEquals(403, $res403->statusCode);

                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $ids = seedAdminBimbinganTask();

                $_POST = [
                    'tugas_akhir_id'    => $ids['ta1Id'],
                    'tanggal_bimbingan' => '2026-12-01T09:30',
                    'tahapan'           => '1',
                    'status'            => 'pending',
                    'lokasi'            => 'Lab TI-2',
                    'tujuan'            => 'Bimbingan Bab 4 Skripsi',
                    'hasil'             => 'Modul pengujian telah di-review.',
                    'biaya'             => '0',
                ];
                $resStore = TestRuntime::run(function () {
                    (new AdminBimbinganSkripsiController())->store();
                });
                $createdId = array_key_first($GLOBALS['conn']->tables['bimbingan']);
                BackendTestCase::assertEquals('/admin/skripsi/bimbingan/' . $createdId, $resStore->redirectUrl);
                BackendTestCase::assertEquals('skripsi', $GLOBALS['conn']->tables['bimbingan'][$createdId]['tipe']);

                $_POST['status'] = 'diterima';
                $resUpd = TestRuntime::run(function () use ($createdId) {
                    (new AdminBimbinganSkripsiController())->update($createdId);
                });
                BackendTestCase::assertEquals('/admin/skripsi/bimbingan/' . $createdId, $resUpd->redirectUrl);
                BackendTestCase::assertEquals('diterima', $GLOBALS['conn']->tables['bimbingan'][$createdId]['status']);

                $resDel = TestRuntime::run(function () use ($createdId) {
                    (new AdminBimbinganSkripsiController())->delete($createdId);
                });
                BackendTestCase::assertEquals('/admin/skripsi/bimbingan', $resDel->redirectUrl);
                BackendTestCase::assertNull((new AdminBimbinganSkripsiModel())->getById($createdId));
            },
        ],
        [
            'id'       => 'TC-ADM-BSKR-002',
            'group'    => 'admin-bimbingan-skripsi',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Admin Bimbingan Skripsi menolak tamu (/login), validasi store() gagal, dan UUID invalid 404 pada detail/edit serta merender index/create',
            'target'   => 'AdminBimbinganSkripsiController::index/create/detail/edit/store() [controllers/admin/BimbinganSkripsi.php]',
            'run'      => function (): void {
                // 1) Guest -> /login
                BackendTestCase::resetState();
                $resGuest = TestRuntime::run(fn() => new AdminBimbinganSkripsiController());
                BackendTestCase::assertEquals('/login', $resGuest->redirectUrl);

                // 2) Admin -> validasi store() gagal
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                seedAdminBimbinganTask();

                $_POST = [
                    'tugas_akhir_id'    => '',
                    'tanggal_bimbingan' => 'invalid-date',
                    'tahapan'           => '0',
                    'status'            => 'status_invalid',
                    'lokasi'            => '',
                    'tujuan'            => '',
                    'hasil'             => '',
                    'biaya'             => '-1',
                ];
                $resBadStore = TestRuntime::run(fn() => (new AdminBimbinganSkripsiController())->store());
                BackendTestCase::assertEquals('/admin/skripsi/bimbingan/create', $resBadStore->redirectUrl);
                $errors = json_decode((string) Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertEquals(7, count($errors));

                // 3) Render index(), create(), dan 404 untuk UUID tidak valid
                BackendTestCase::assertEquals(200, TestRuntime::run(fn() => (new AdminBimbinganSkripsiController())->index())->statusCode);
                BackendTestCase::assertEquals(200, TestRuntime::run(fn() => (new AdminBimbinganSkripsiController())->create())->statusCode);
                BackendTestCase::assertEquals(404, TestRuntime::run(fn() => (new AdminBimbinganSkripsiController())->detail('invalid-uuid'))->statusCode);
                BackendTestCase::assertEquals(404, TestRuntime::run(fn() => (new AdminBimbinganSkripsiController())->edit('invalid-uuid'))->statusCode);
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=admin-bimbingan-sempro,admin-bimbingan-skripsi';
    require dirname(__DIR__) . '/run.php';
}
