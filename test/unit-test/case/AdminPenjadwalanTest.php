<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/admin/Penjadwalan.php';
require_once dirname(__DIR__, 3) . '/models/AdminPenjadwalanModel.php';

function seedAdminPenjadwalanState(): void
{
    global $conn;
    $now = date('Y-m-d H:i:s');
    $sampleTaId = '77777777-7777-4777-8777-777777777701';
    $dosen1Id = '44444444-4444-4444-8444-444444444401';
    $mhs1Id = '55555555-5555-4555-8555-555555555501';
    $tahunAkademikId = '88888888-8888-4888-8888-888888888801';
    $sampleJadwalId = '99999999-9999-4999-8999-999999999901';

    $conn->tables['tugas_akhir'][$sampleTaId] = [
        'id'                  => $sampleTaId,
        'mahasiswa_id'        => $mhs1Id,
        'topik_dosen_id'      => null,
        'judul'               => 'Rancang Bangun Sistem Informasi Seminar dan Sidang',
        'sub_judul'           => 'Studi Kasus Jurusan Teknik Informatika',
        'abstrak'             => 'Abstrak penelitian tugas akhir sistem...',
        'sumber_referensi'    => '[]',
        'type'                => 'mandiri',
        'dosen_pembimbing_id' => $dosen1Id,
        'tahun_akademik_id'   => $tahunAkademikId,
        'status'              => 'seminar_proposal',
        'created_at'          => $now,
        'updated_at'          => null,
        'deleted_at'          => null,
    ];

    $conn->tables['jadwal'][$sampleJadwalId] = [
        'id'                => $sampleJadwalId,
        'tugas_akhir_id'    => $sampleTaId,
        'lokasi_id'         => 1,
        'status'            => true,
        'type'              => 'sempro',
        'tahun_akademik_id' => $tahunAkademikId,
        'tanggal'           => '2026-11-25',
        'waktu_mulai'       => '08:30:00',
        'waktu_selesai'     => '10:00:00',
        'created_at'        => $now,
        'updated_at'        => null,
        'deleted_at'        => null,
    ];
}

function getAdminPenjadwalanTestCases(): array
{
    return [
        [
            'id'       => 'TC-ADM-JDW-001',
            'group'    => 'admin-penjadwalan',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Admin Penjadwalan tanpa login diarahkan ke /login',
            'target'   => 'AdminPenjadwalan::__construct() [controllers/admin/Penjadwalan.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $res = TestRuntime::run(function () {
                    new AdminPenjadwalan();
                });
                BackendTestCase::assertEquals('/login', $res->redirectUrl);
            },
        ],
        [
            'id'       => 'TC-ADM-JDW-002',
            'group'    => 'admin-penjadwalan',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Admin Penjadwalan oleh role non-admin ditolak dengan HTTP 403',
            'target'   => 'AdminPenjadwalan::__construct()',
            'run'      => function (): void {
                foreach (['dosen', 'mahasiswa'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);
                    $res = TestRuntime::run(function () {
                        new AdminPenjadwalan();
                    });
                    BackendTestCase::assertEquals(403, $res->statusCode);
                }
            },
        ],
        [
            'id'       => 'TC-ADM-JDW-003',
            'group'    => 'admin-penjadwalan',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Mengambil dropdown options: Tahun Akademik aktif, Master Lokasi, Dosen Penguji, dan Mahasiswa',
            'target'   => 'AdminPenjadwalanModel::getActiveTahunAkademik(), getLokasiOptions(), getDosenOptions(), getStudentOptions()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                seedAdminPenjadwalanState();
                $model = new AdminPenjadwalanModel();

                $ta = $model->getActiveTahunAkademik();
                BackendTestCase::assertNotNull($ta);
                BackendTestCase::assertEquals('2026', $ta['tahun']);

                $lokasiOptions = $model->getLokasiOptions();
                BackendTestCase::assertTrue(count($lokasiOptions) >= 1);

                $dosenOptions = $model->getDosenOptions();
                BackendTestCase::assertTrue(count($dosenOptions) >= 1);

                $students = $model->getStudentOptions();
                BackendTestCase::assertTrue(count($students) >= 1);
            },
        ],
        [
            'id'       => 'TC-ADM-JDW-004',
            'group'    => 'admin-penjadwalan',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Mengambil seluruh jadwal aktif (getAll) beserta data mahasiswa, tugas akhir, dan lokasi',
            'target'   => 'AdminPenjadwalanModel::getAll()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                seedAdminPenjadwalanState();
                $model = new AdminPenjadwalanModel();

                $rows = $model->getAll();
                BackendTestCase::assertTrue(count($rows) >= 1);
                BackendTestCase::assertEquals('Rancang Bangun Sistem Informasi Seminar dan Sidang', $rows[0]['judul']);
                BackendTestCase::assertEquals('sempro', $rows[0]['type']);
            },
        ],
        [
            'id'       => 'TC-ADM-JDW-005',
            'group'    => 'admin-penjadwalan',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Pencarian jadwal berdasarkan keyword judul atau nama mahasiswa',
            'target'   => 'AdminPenjadwalanModel::getAll()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                seedAdminPenjadwalanState();
                $model = new AdminPenjadwalanModel();

                $filtered = $model->getAll('Rancang Bangun');
                BackendTestCase::assertTrue(count($filtered) >= 1);
                BackendTestCase::assertEquals('Rancang Bangun Sistem Informasi Seminar dan Sidang', $filtered[0]['judul']);
            },
        ],
        [
            'id'       => 'TC-ADM-JDW-006',
            'group'    => 'admin-penjadwalan',
            'category' => 'Negatif',
            'priority' => 'P1',
            'title'    => 'Mengambil detail jadwal dengan ID non-UUID menghasilkan null / false',
            'target'   => 'AdminPenjadwalanModel::getById()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new AdminPenjadwalanModel();

                BackendTestCase::assertNull($model->getById('not-a-uuid'));
                BackendTestCase::assertNull($model->getById('00000000-0000-0000-0000-000000000000'));
            },
        ],
    ];
}
