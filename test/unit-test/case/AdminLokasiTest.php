<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/admin/Lokasi.php';
require_once dirname(__DIR__, 3) . '/models/AdminLokasiModel.php';

function seedAdminLokasiState(): void
{
    global $conn;
    $now = date('Y-m-d H:i:s');

    $conn->tables['lokasi'][10] = [
        'id'                => 10,
        'gedung'            => 'Gedung Direktorat',
        'ruangan'           => 'Ruang Sidang Utama',
        'jenis_pelaksanaan' => 'luring',
        'link'              => null,
        'created_at'        => $now,
        'updated_at'        => null,
        'deleted_at'        => null,
    ];

    $conn->tables['lokasi'][11] = [
        'id'                => 11,
        'gedung'            => 'Gedung TI',
        'ruangan'           => 'Lab Jaringan',
        'jenis_pelaksanaan' => 'luring',
        'link'              => null,
        'created_at'        => $now,
        'updated_at'        => null,
        'deleted_at'        => null,
    ];

    $conn->tables['lokasi'][12] = [
        'id'                => 12,
        'gedung'            => 'Virtual Room',
        'ruangan'           => 'Zoom Room Sempro B',
        'jenis_pelaksanaan' => 'daring',
        'link'              => 'https://meet.google.com/sempro-spirit-room',
        'created_at'        => $now,
        'updated_at'        => null,
        'deleted_at'        => null,
    ];
}

function getAdminLokasiTestCases(): array
{
    return [
        [
            'id'       => 'TC-ADM-LOK-001',
            'group'    => 'admin-lokasi',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Admin Lokasi tanpa login diarahkan ke /login',
            'target'   => 'Lokasi::__construct() [controllers/admin/Lokasi.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $res = TestRuntime::run(function () {
                    new Lokasi();
                });
                BackendTestCase::assertEquals('/login', $res->redirectUrl);
            },
        ],
        [
            'id'       => 'TC-ADM-LOK-002',
            'group'    => 'admin-lokasi',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Admin Lokasi oleh role non-admin ditolak dengan HTTP 403',
            'target'   => 'Lokasi::__construct()',
            'run'      => function (): void {
                foreach (['dosen', 'mahasiswa'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);
                    $res = TestRuntime::run(function () {
                        new Lokasi();
                    });
                    BackendTestCase::assertEquals(403, $res->statusCode);
                }
            },
        ],
        [
            'id'       => 'TC-ADM-LOK-003',
            'group'    => 'admin-lokasi',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Mengambil daftar lokasi aktif dengan paginasi dan perhitungan total data',
            'target'   => 'AdminLokasiModel::countAll(), AdminLokasiModel::getPaginated()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                seedAdminLokasiState();
                $model = new AdminLokasiModel();

                $total = $model->countAll();
                BackendTestCase::assertTrue($total >= 3, 'Total lokasi aktif harus >= 3');

                $list = $model->getPaginated(null, 1, 10);
                BackendTestCase::assertTrue(is_array($list));
                BackendTestCase::assertTrue(count($list) >= 3);
            },
        ],
        [
            'id'       => 'TC-ADM-LOK-004',
            'group'    => 'admin-lokasi',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Pencarian lokasi berdasarkan nama gedung, ruangan, jenis, atau link',
            'target'   => 'AdminLokasiModel::getAll()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                seedAdminLokasiState();
                $model = new AdminLokasiModel();

                $found = $model->getAll('Direktorat');
                BackendTestCase::assertTrue(count($found) >= 1);
                BackendTestCase::assertEquals('Gedung Direktorat', $found[0]['gedung']);

                $foundDaring = $model->getAll('daring');
                BackendTestCase::assertTrue(count($foundDaring) >= 1);
                BackendTestCase::assertEquals('Online', $foundDaring[0]['tipe']);
            },
        ],
        [
            'id'       => 'TC-ADM-LOK-005',
            'group'    => 'admin-lokasi',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Mengambil detail lokasi lengkap berdasarkan ID integer valid',
            'target'   => 'AdminLokasiModel::getById()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                seedAdminLokasiState();
                $model = new AdminLokasiModel();

                $detail = $model->getById(10);
                BackendTestCase::assertNotNull($detail);
                BackendTestCase::assertEquals(10, (int)$detail['id']);
                BackendTestCase::assertEquals('Gedung Direktorat', $detail['gedung']);
                BackendTestCase::assertEquals('Ruang Sidang Utama', $detail['ruangan']);
                BackendTestCase::assertEquals('luring', $detail['jenis_pelaksanaan']);
                BackendTestCase::assertEquals('Offline', $detail['tipe']);
            },
        ],
        [
            'id'       => 'TC-ADM-LOK-006',
            'group'    => 'admin-lokasi',
            'category' => 'Negatif',
            'priority' => 'P1',
            'title'    => 'Mengambil detail lokasi dengan ID <= 0 atau tidak ditemukan menghasilkan null / 404',
            'target'   => 'AdminLokasiModel::getById(), Lokasi::detail()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $model = new AdminLokasiModel();

                BackendTestCase::assertNull($model->getById(0));
                BackendTestCase::assertNull($model->getById(-99));
                BackendTestCase::assertNull($model->getById(999999));

                $res = TestRuntime::run(function () {
                    $c = new Lokasi();
                    $c->detail('999999');
                });
                BackendTestCase::assertEquals(404, $res->statusCode);
            },
        ],
        [
            'id'       => 'TC-ADM-LOK-007',
            'group'    => 'admin-lokasi',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Admin berhasil menambahkan lokasi baru luring dan daring (link valid)',
            'target'   => 'AdminLokasiModel::create(), Lokasi::store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $model = new AdminLokasiModel();

                // 1. Direct Model create (Luring)
                $newId = $model->create([
                    'gedung'            => 'Gedung Baru A',
                    'ruangan'           => 'Ruang 301',
                    'jenis_pelaksanaan' => 'luring',
                    'link'              => null,
                ]);
                BackendTestCase::assertTrue($newId > 0);
                $created = $model->getById($newId);
                BackendTestCase::assertNotNull($created);
                BackendTestCase::assertEquals('Gedung Baru A', $created['gedung']);

                // 2. Controller store via POST (Daring)
                $_POST = [
                    'gedung'            => 'Zoom Global',
                    'ruangan'           => 'Room 01',
                    'jenis_pelaksanaan' => 'daring',
                    'link'              => 'https://meet.google.com/test-global-meet',
                ];
                $res = TestRuntime::run(function () {
                    $c = new Lokasi();
                    $c->store();
                });
                BackendTestCase::assertEquals('/admin/lokasi', $res->redirectUrl);
                BackendTestCase::assertEquals('Lokasi berhasil ditambahkan.', Auth::pullFlash('success'));
            },
        ],
        [
            'id'       => 'TC-ADM-LOK-008',
            'group'    => 'admin-lokasi',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Validasi store() menolak jika gedung, ruangan, atau jenis pelaksanaan kosong',
            'target'   => 'Lokasi::store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $_POST = [
                    'gedung'            => '',
                    'ruangan'           => '',
                    'jenis_pelaksanaan' => '',
                ];
                $res = TestRuntime::run(function () {
                    $c = new Lokasi();
                    $c->store();
                });
                BackendTestCase::assertEquals('/admin/lokasi/create', $res->redirectUrl);
                $errors = json_decode(Auth::pullFlash('errors'), true);
                BackendTestCase::assertTrue(is_array($errors));
                BackendTestCase::assertTrue(count($errors) >= 3);
            },
        ],
        [
            'id'       => 'TC-ADM-LOK-009',
            'group'    => 'admin-lokasi',
            'category' => 'Boundary',
            'priority' => 'P1',
            'title'    => 'Validasi store() menolak jika gedung atau ruangan > 50 karakter',
            'target'   => 'Lokasi::store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $_POST = [
                    'gedung'            => str_repeat('A', 51),
                    'ruangan'           => str_repeat('B', 51),
                    'jenis_pelaksanaan' => 'luring',
                ];
                $res = TestRuntime::run(function () {
                    $c = new Lokasi();
                    $c->store();
                });
                BackendTestCase::assertEquals('/admin/lokasi/create', $res->redirectUrl);
                $errors = json_decode(Auth::pullFlash('errors'), true);
                BackendTestCase::assertTrue(is_array($errors));
                BackendTestCase::assertTrue(in_array('Gedung maksimal 50 karakter.', $errors, true));
                BackendTestCase::assertTrue(in_array('Ruangan maksimal 50 karakter.', $errors, true));
            },
        ],
        [
            'id'       => 'TC-ADM-LOK-010',
            'group'    => 'admin-lokasi',
            'category' => 'Boundary',
            'priority' => 'P0',
            'title'    => 'Validasi store() menolak jenis daring tanpa link atau link invalid',
            'target'   => 'Lokasi::store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                // Daring tanpa link
                $_POST = [
                    'gedung'            => 'Zoom Daring',
                    'ruangan'           => 'Room 1',
                    'jenis_pelaksanaan' => 'daring',
                    'link'              => '',
                ];
                $res = TestRuntime::run(function () {
                    $c = new Lokasi();
                    $c->store();
                });
                BackendTestCase::assertEquals('/admin/lokasi/create', $res->redirectUrl);
                $errors = json_decode(Auth::pullFlash('errors'), true);
                BackendTestCase::assertTrue(in_array('Link rapat online wajib diisi jika jenis pelaksanaan adalah Daring.', $errors, true));

                // Daring dengan link bukan URL valid / domain tak dikenal
                $_POST['link'] = 'bukan-url-rapat';
                $res2 = TestRuntime::run(function () {
                    $c = new Lokasi();
                    $c->store();
                });
                BackendTestCase::assertEquals('/admin/lokasi/create', $res2->redirectUrl);
                $errors2 = json_decode(Auth::pullFlash('errors'), true);
                BackendTestCase::assertTrue(in_array('Format link tidak valid. Hanya URL http/https yang diperbolehkan (misal: https://meet.google.com/xyz).', $errors2, true));

                // Daring dengan skema berbahaya javascript:
                $_POST['link'] = 'javascript:alert(1)';
                TestRuntime::run(function () {
                    (new Lokasi())->store();
                });
                $errors3 = json_decode(Auth::pullFlash('errors'), true);
                BackendTestCase::assertTrue(in_array('Format link tidak valid. Hanya URL http/https yang diperbolehkan (misal: https://meet.google.com/xyz).', $errors3, true));
            },
        ],
        [
            'id'       => 'TC-ADM-LOK-011',
            'group'    => 'admin-lokasi',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Validasi store() menolak duplikasi kombinasi gedung dan ruangan yang sudah aktif',
            'target'   => 'AdminLokasiModel::isDuplicate(), Lokasi::store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                seedAdminLokasiState();

                $_POST = [
                    'gedung'            => 'Gedung Direktorat',
                    'ruangan'           => 'Ruang Sidang Utama',
                    'jenis_pelaksanaan' => 'luring',
                ];
                $res = TestRuntime::run(function () {
                    $c = new Lokasi();
                    $c->store();
                });
                BackendTestCase::assertEquals('/admin/lokasi/create', $res->redirectUrl);
                $errors = json_decode(Auth::pullFlash('errors'), true);
                BackendTestCase::assertTrue(is_array($errors));
                BackendTestCase::assertTrue(str_contains($errors[0], 'sudah terdaftar'));
            },
        ],
        [
            'id'       => 'TC-ADM-LOK-012',
            'group'    => 'admin-lokasi',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Admin memperbarui data lokasi yang sudah ada',
            'target'   => 'AdminLokasiModel::update(), Lokasi::update()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                seedAdminLokasiState();

                $_POST = [
                    'gedung'            => 'Gedung Direktorat Edit',
                    'ruangan'           => 'Ruang Sidang Baru',
                    'jenis_pelaksanaan' => 'luring',
                    'link'              => '',
                ];
                $res = TestRuntime::run(function () {
                    $c = new Lokasi();
                    $c->update('10');
                });
                BackendTestCase::assertEquals('/admin/lokasi', $res->redirectUrl);
                BackendTestCase::assertEquals('Lokasi berhasil diperbarui.', Auth::pullFlash('success'));

                $model = new AdminLokasiModel();
                $updated = $model->getById(10);
                BackendTestCase::assertEquals('Gedung Direktorat Edit', $updated['gedung']);
                BackendTestCase::assertEquals('Ruang Sidang Baru', $updated['ruangan']);
            },
        ],
        [
            'id'       => 'TC-ADM-LOK-013',
            'group'    => 'admin-lokasi',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Admin menghapus (soft delete) lokasi yang tidak digunakan dalam jadwal',
            'target'   => 'AdminLokasiModel::delete(), Lokasi::delete()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                seedAdminLokasiState();

                $res = TestRuntime::run(function () {
                    $c = new Lokasi();
                    $c->delete('11');
                });
                BackendTestCase::assertEquals('/admin/lokasi', $res->redirectUrl);
                BackendTestCase::assertEquals('Lokasi berhasil dihapus.', Auth::pullFlash('success'));

                $model = new AdminLokasiModel();
                BackendTestCase::assertNull($model->getById(11), 'Lokasi terhapus harus null saat getById');
            },
        ],
        [
            'id'       => 'TC-ADM-LOK-014',
            'group'    => 'admin-lokasi',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Admin delete() menolak penghapusan lokasi jika sedang direferensikan dalam jadwal sidang',
            'target'   => 'AdminLokasiModel::isReferenced(), Lokasi::delete()',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                seedAdminLokasiState();

                // Hubungkan lokasi ID 10 ke tabel jadwal
                $conn->tables['jadwal']['jdw-001'] = [
                    'id'                => 'jdw-001',
                    'tugas_akhir_id'    => 'ta-001',
                    'lokasi_id'         => 10,
                    'status'            => true,
                    'type'              => 'sempro',
                    'tahun_akademik_id' => 'th-001',
                    'tanggal'           => '2026-11-20',
                    'waktu_mulai'       => '09:00:00',
                    'waktu_selesai'     => '10:30:00',
                    'created_at'        => date('Y-m-d H:i:s'),
                    'deleted_at'        => null,
                ];

                $model = new AdminLokasiModel();
                BackendTestCase::assertTrue($model->isReferenced(10), 'isReferenced() harus true untuk lokasi ID 10');

                $res = TestRuntime::run(function () {
                    $c = new Lokasi();
                    $c->delete('10');
                });
                BackendTestCase::assertEquals('/admin/lokasi', $res->redirectUrl);
                BackendTestCase::assertTrue(str_contains(Auth::pullFlash('error'), 'masih digunakan dalam jadwal'));

                // Pastikan data lokasi ID 10 tidak terhapus
                BackendTestCase::assertNotNull($model->getById(10));
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=admin-lokasi';
    require dirname(__DIR__) . '/run.php';
}
