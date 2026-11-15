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

function seedExtraDosenForPenjadwalan(): array
{
    global $conn;
    $now = date('Y-m-d H:i:s');
    $d3 = '44444444-4444-4444-8444-444444444403';
    $d4 = '44444444-4444-4444-8444-444444444404';
    $prodiId = '11111111-1111-4111-8111-111111111101';

    $conn->tables['dosen'][$d3] = [
        'id' => $d3, 'user_id' => '22222222-2222-4222-8222-222222222293', 'prodi_id' => $prodiId,
        'nip' => '198801012019031003', 'nidn' => '0001018803', 'nama_lengkap' => 'Dr. Penguji Tiga',
        'gelar_depan' => 'Dr.', 'gelar_belakang' => 'M.T.', 'created_at' => $now, 'deleted_at' => null,
    ];
    $conn->tables['dosen'][$d4] = [
        'id' => $d4, 'user_id' => '22222222-2222-4222-8222-222222222294', 'prodi_id' => $prodiId,
        'nip' => '198901012019031004', 'nidn' => '0001018904', 'nama_lengkap' => 'Ir. Penguji Empat',
        'gelar_depan' => 'Ir.', 'gelar_belakang' => 'M.Kom.', 'created_at' => $now, 'deleted_at' => null,
    ];

    return [
        '44444444-4444-4444-8444-444444444401',
        '44444444-4444-4444-8444-444444444402',
        $d3,
        $d4,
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
        [
            'id'       => 'TC-ADM-JDW-007',
            'group'    => 'admin-penjadwalan',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'AdminPenjadwalan::store() membuat jadwal sempro daring dengan 3 penguji, lokasi daring baru, dan log_tugas_akhir',
            'target'   => 'AdminPenjadwalan::store(), AdminPenjadwalanModel::create()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                [$d1, $d2, $d3] = seedExtraDosenForPenjadwalan();
                $ta2Id = '77777777-7777-4777-8777-777777777702';
                $GLOBALS['conn']->tables['tugas_akhir'][$ta2Id] = [
                    'id'                  => $ta2Id,
                    'mahasiswa_id'        => '55555555-5555-4555-8555-555555555502',
                    'topik_dosen_id'      => null,
                    'judul'               => 'Deteksi Anomali Jaringan Berbasis Graph',
                    'sub_judul'           => 'Studi Kampus',
                    'abstrak'             => 'Abstrak',
                    'sumber_referensi'    => '[]',
                    'type'                => 'mandiri',
                    'dosen_pembimbing_id' => $d1,
                    'tahun_akademik_id'   => '88888888-8888-4888-8888-888888888801',
                    'status'              => 'seminar_proposal',
                    'created_at'          => date('Y-m-d H:i:s'),
                    'updated_at'          => null,
                    'deleted_at'          => null,
                ];

                $_POST = [
                    'tugas_akhir_id' => $ta2Id,
                    'tanggal'        => '2026-12-01',
                    'waktu_mulai'    => '09:00',
                    'type'           => 'sempro',
                    'link'           => 'https://zoom.us/j/9876543210',
                    'penguji_1'      => $d1,
                    'penguji_2'      => $d2,
                    'penguji_3'      => $d3,
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new AdminPenjadwalan();
                    $ctrl->store();
                });

                BackendTestCase::assertEquals('/admin/penjadwalan', $res->redirectUrl);
                $errors = Auth::pullFlash('errors');
                BackendTestCase::assertNull($errors, 'Tidak boleh ada validation/runtime error: ' . (string) $errors);
                BackendTestCase::assertEquals('Jadwal berhasil ditambahkan.', Auth::pullFlash('success'));

                $created = null;
                foreach ($GLOBALS['conn']->tables['jadwal'] as $j) {
                    if ($j['tugas_akhir_id'] === $ta2Id && $j['type'] === 'sempro') {
                        $created = $j;
                        break;
                    }
                }
                BackendTestCase::assertTrue($created !== null, 'Jadwal sempro baru harus tersimpan');
                BackendTestCase::assertEquals('10:30', $created['waktu_selesai']);

                $detail = (new AdminPenjadwalanModel())->getById($created['id']);
                BackendTestCase::assertEquals(3, count($detail['penguji'] ?? []));
                BackendTestCase::assertEquals('daring', $detail['jenis_pelaksanaan'] ?? null);
                BackendTestCase::assertTrue(count($GLOBALS['conn']->tables['log_tugas_akhir']) >= 1);
            },
        ],
        [
            'id'       => 'TC-ADM-JDW-008',
            'group'    => 'admin-penjadwalan',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'AdminPenjadwalan::store() menolak duplikat jadwal aktif pada TA yang sama dan bentrok ruangan luring',
            'target'   => 'AdminPenjadwalan::store(), AdminPenjadwalanModel::validateEntitiesAndConflicts()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                seedAdminPenjadwalanState();
                [$d1, $d2, $d3] = seedExtraDosenForPenjadwalan();

                // 1. Duplikat jadwal sempro aktif pada TA 777...701 (yang sudah punya jadwal sempro)
                $_POST = [
                    'tugas_akhir_id' => '77777777-7777-4777-8777-777777777701',
                    'tanggal'        => '2026-12-05',
                    'waktu_mulai'    => '13:00',
                    'type'           => 'sempro',
                    'link'           => 'https://meet.google.com/abc-defg-hij',
                    'penguji_1'      => $d1,
                    'penguji_2'      => $d2,
                    'penguji_3'      => $d3,
                ];
                $resDup = TestRuntime::run(function () {
                    $ctrl = new AdminPenjadwalan();
                    $ctrl->store();
                });
                BackendTestCase::assertEquals('/admin/penjadwalan', $resDup->redirectUrl);
                $dupErr = json_decode((string) Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertTrue(str_contains(implode(' ', $dupErr), 'sudah memiliki jadwal aktif'));

                // 2. Bentrok ruangan luring id=1 pada 2026-11-25 jam 09:00-10:30 (overlap 08:30-10:00)
                $ta2Id = '77777777-7777-4777-8777-777777777702';
                $GLOBALS['conn']->tables['tugas_akhir'][$ta2Id] = [
                    'id' => $ta2Id, 'mahasiswa_id' => '55555555-5555-4555-8555-555555555502',
                    'judul' => 'TA Dua', 'status' => 'skripsi', 'dosen_pembimbing_id' => $d1,
                    'tahun_akademik_id' => '88888888-8888-4888-8888-888888888801',
                    'created_at' => date('Y-m-d H:i:s'), 'deleted_at' => null,
                ];
                $_POST = [
                    'tugas_akhir_id' => $ta2Id,
                    'tanggal'        => '2026-11-25',
                    'waktu_mulai'    => '09:00',
                    'type'           => 'skripsi',
                    'ruangan'        => '1',
                    'penguji_1'      => $d1,
                    'penguji_2'      => $d2,
                    'penguji_3'      => $d3,
                ];
                $resRoom = TestRuntime::run(function () {
                    $ctrl = new AdminPenjadwalan();
                    $ctrl->store();
                });
                BackendTestCase::assertEquals('/admin/penjadwalan', $resRoom->redirectUrl);
                $roomErr = json_decode((string) Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertTrue(str_contains(implode(' ', $roomErr), 'Bentrok jadwal di lokasi'));
            },
        ],
        [
            'id'       => 'TC-ADM-JDW-009',
            'group'    => 'admin-penjadwalan',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'AdminPenjadwalan::update() memperbarui tanggal, jam, tipe sidang skripsi, dan menolak penguji kembar',
            'target'   => 'AdminPenjadwalan::update(), AdminPenjadwalanModel::update()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                seedAdminPenjadwalanState();
                [$d1, $d2, $d3] = seedExtraDosenForPenjadwalan();

                // Penguji kembar ditolak validasi
                $_POST = [
                    'tugas_akhir_id' => '77777777-7777-4777-8777-777777777701',
                    'tanggal'        => '2026-12-10',
                    'waktu_mulai'    => '10:00',
                    'type'           => 'skripsi',
                    'ruangan'        => '1',
                    'penguji_1'      => $d1,
                    'penguji_2'      => $d1,
                    'penguji_3'      => $d3,
                ];
                $resSame = TestRuntime::run(function () {
                    $ctrl = new AdminPenjadwalan();
                    $ctrl->update('99999999-9999-4999-8999-999999999901');
                });
                BackendTestCase::assertEquals('/admin/penjadwalan?edit=99999999-9999-4999-8999-999999999901', $resSame->redirectUrl);
                $sameErr = json_decode((string) Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertTrue(str_contains(implode(' ', $sameErr), 'tiga dosen penguji yang berbeda'));

                // Update valid
                $_POST['penguji_2'] = $d2;
                $resOk = TestRuntime::run(function () {
                    $ctrl = new AdminPenjadwalan();
                    $ctrl->update('99999999-9999-4999-8999-999999999901');
                });
                BackendTestCase::assertEquals('/admin/penjadwalan', $resOk->redirectUrl);
                BackendTestCase::assertEquals('Perubahan jadwal berhasil disimpan.', Auth::pullFlash('success'));

                $updated = $GLOBALS['conn']->tables['jadwal']['99999999-9999-4999-8999-999999999901'];
                BackendTestCase::assertEquals('2026-12-10', $updated['tanggal']);
                BackendTestCase::assertEquals('skripsi', $updated['type']);
                BackendTestCase::assertEquals('11:30', $updated['waktu_selesai']);
            },
        ],
        [
            'id'       => 'TC-ADM-JDW-010',
            'group'    => 'admin-penjadwalan',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'AdminPenjadwalan::delete() melakukan soft-delete jadwal dan menangani ID tidak valid/tidak ditemukan',
            'target'   => 'AdminPenjadwalan::delete(), AdminPenjadwalanModel::delete()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                seedAdminPenjadwalanState();

                // ID tidak valid
                $resInvalid = TestRuntime::run(function () {
                    $ctrl = new AdminPenjadwalan();
                    $ctrl->delete('bukan-uuid');
                });
                BackendTestCase::assertEquals('/admin/penjadwalan', $resInvalid->redirectUrl);
                BackendTestCase::assertEquals('ID jadwal tidak valid.', Auth::pullFlash('error'));

                // Hapus valid
                $resOk = TestRuntime::run(function () {
                    $ctrl = new AdminPenjadwalan();
                    $ctrl->delete('99999999-9999-4999-8999-999999999901');
                });
                BackendTestCase::assertEquals('/admin/penjadwalan', $resOk->redirectUrl);
                BackendTestCase::assertEquals('Jadwal berhasil dihapus.', Auth::pullFlash('success'));

                $row = $GLOBALS['conn']->tables['jadwal']['99999999-9999-4999-8999-999999999901'];
                BackendTestCase::assertFalse((bool) $row['status']);
                BackendTestCase::assertTrue($row['deleted_at'] !== null);
                BackendTestCase::assertNull((new AdminPenjadwalanModel())->getById('99999999-9999-4999-8999-999999999901'));
            },
        ],
    ];
}
