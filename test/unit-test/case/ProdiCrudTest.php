<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';

/**
 * Kumpulan Test Case Backend: Kategori 5 — Prodi CRUD (Admin Program Studi Management)
 * Mengacu pada dokumen spesifikasi: test/unit-test/docs/TC_Admin_Prodi.md
 */
function getProdiCrudTestCases(): array
{
    return [
        [
            'id'       => 'TC-PRD-001',
            'group'    => 'prodi-crud',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Admin Prodi tanpa login diarahkan ke /login',
            'target'   => 'Prodi::__construct() [controllers/admin/Prodi.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $res = TestRuntime::run(function () {
                    new Prodi();
                });

                BackendTestCase::assertEquals('/login', $res->redirectUrl);
                BackendTestCase::assertEquals('Silakan login terlebih dahulu.', Auth::pullFlash('login_error'));
            },
        ],
        [
            'id'       => 'TC-PRD-002',
            'group'    => 'prodi-crud',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Admin Prodi oleh role non-admin (dosen, mahasiswa) ditolak dengan HTTP 403',
            'target'   => 'Prodi::__construct() [Auth::hasRole("admin")]',
            'run'      => function (): void {
                foreach (['dosen', 'mahasiswa'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);

                    $res = TestRuntime::run(function () {
                        new Prodi();
                    });

                    BackendTestCase::assertEquals(403, $res->statusCode, "Role {$role} harus ditolak dengan HTTP 403");
                }
            },
        ],
        [
            'id'       => 'TC-PRD-003',
            'group'    => 'prodi-crud',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Mengambil daftar prodi aktif beserta agregasi total_mahasiswa & total_dosen',
            'target'   => 'AdminProdiModel::countAll(), AdminProdiModel::getPaginated()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new AdminProdiModel();

                BackendTestCase::assertEquals(5, $model->countAll());
                $list = $model->getPaginated(null, 1, 3);
                BackendTestCase::assertEquals(3, count($list));

                $ti = $model->getById('11111111-1111-4111-8111-111111111101');
                BackendTestCase::assertEquals(1, $ti['total_mahasiswa']);
                BackendTestCase::assertEquals(1, $ti['total_dosen']);
            },
        ],
        [
            'id'       => 'TC-PRD-004',
            'group'    => 'prodi-crud',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Pencarian prodi berdasarkan kode_prodi, nama_prodi, atau jenjang',
            'target'   => 'AdminProdiModel::getAll(), AdminProdiModel::countAll()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new AdminProdiModel();

                BackendTestCase::assertEquals(1, $model->countAll('Informatika'));
                BackendTestCase::assertEquals(1, $model->countAll('TKJ'));
                BackendTestCase::assertEquals(1, $model->countAll('D1'));
                BackendTestCase::assertEquals(4, $model->countAll('D4'));
                BackendTestCase::assertEquals(0, $model->countAll('Kedokteran'));
            },
        ],
        [
            'id'       => 'TC-PRD-005',
            'group'    => 'prodi-crud',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Mengambil detail prodi berdasarkan UUID valid',
            'target'   => 'AdminProdiModel::getById(), Prodi::detail()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $id    = '11111111-1111-4111-8111-111111111101';
                $model = new AdminProdiModel();
                $prodi = $model->getById($id);

                BackendTestCase::assertTrue($prodi !== null);
                BackendTestCase::assertEquals('TI', $prodi['kode_prodi']);
                BackendTestCase::assertEquals('Teknik Informatika', $prodi['nama_prodi']);
                BackendTestCase::assertEquals('D4', $prodi['jenjang']);
            },
        ],
        [
            'id'       => 'TC-PRD-006',
            'group'    => 'prodi-crud',
            'category' => 'Negatif',
            'priority' => 'P1',
            'title'    => 'Mengambil detail prodi dengan UUID tidak valid atau tidak ditemukan menghasilkan null / 404',
            'target'   => 'AdminProdiModel::getById(), Prodi::detail()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $model = new AdminProdiModel();
                BackendTestCase::assertEquals(null, $model->getById('bukan-uuid'));
                BackendTestCase::assertEquals(null, $model->getById('00000000-0000-4000-8000-000000000999'));

                $res = TestRuntime::run(function () {
                    $ctrl = new Prodi();
                    $ctrl->detail('00000000-0000-4000-8000-000000000999');
                });
                BackendTestCase::assertEquals(404, $res->statusCode);
            },
        ],
        [
            'id'       => 'TC-PRD-007',
            'group'    => 'prodi-crud',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Menambahkan prodi baru dengan normalisasi otomatis kode_prodi & jenjang uppercase',
            'target'   => 'Prodi::store(), AdminProdiModel::create()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $_POST = [
                    'kode_prodi' => '  ec  ',
                    'nama_prodi' => '  E-Commerce Logistics  ',
                    'jenjang'    => ' d4 ',
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new Prodi();
                    $ctrl->store();
                });

                BackendTestCase::assertEquals('/admin/prodi', $res->redirectUrl);
                BackendTestCase::assertEquals(
                    'Program studi E-Commerce Logistics (EC) berhasil ditambahkan.',
                    Auth::pullFlash('success')
                );

                $model = new AdminProdiModel();
                BackendTestCase::assertTrue($model->isKodeProdiExists('EC'));
                $found = $model->getAll('E-Commerce');
                BackendTestCase::assertEquals(1, count($found));
                BackendTestCase::assertEquals('EC', $found[0]['kode_prodi']);
                BackendTestCase::assertEquals('D4', $found[0]['jenjang']);
            },
        ],
        [
            'id'       => 'TC-PRD-008',
            'group'    => 'prodi-crud',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Gagal menambah prodi jika kode_prodi, nama_prodi, atau jenjang kosong',
            'target'   => 'Prodi::store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $_POST = [
                    'kode_prodi' => '   ',
                    'nama_prodi' => '',
                    'jenjang'    => '',
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new Prodi();
                    $ctrl->store();
                });

                BackendTestCase::assertEquals('/admin/prodi/create', $res->redirectUrl);
                $errors = json_decode((string)Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertInArray('Kode program studi wajib diisi.', $errors);
                BackendTestCase::assertInArray('Nama program studi wajib diisi.', $errors);
                BackendTestCase::assertInArray('Jenjang program studi wajib diisi atau dipilih.', $errors);
            },
        ],
        [
            'id'       => 'TC-PRD-009',
            'group'    => 'prodi-crud',
            'category' => 'Boundary',
            'priority' => 'P1',
            'title'    => 'Gagal menambah prodi jika melebihi batas panjang (kode > 10, nama > 100, jenjang > 5)',
            'target'   => 'Prodi::store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $_POST = [
                    'kode_prodi' => 'KODE1234567', // 11 karakter
                    'nama_prodi' => str_repeat('P', 101), // 101 karakter
                    'jenjang'    => 'S1TERP', // 6 karakter
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new Prodi();
                    $ctrl->store();
                });

                BackendTestCase::assertEquals('/admin/prodi/create', $res->redirectUrl);
                $errors = json_decode((string)Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertInArray('Kode program studi maksimal 10 karakter.', $errors);
                BackendTestCase::assertInArray('Nama program studi maksimal 100 karakter.', $errors);
                BackendTestCase::assertInArray('Jenjang program studi maksimal 5 karakter.', $errors);
            },
        ],
        [
            'id'       => 'TC-PRD-010',
            'group'    => 'prodi-crud',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Gagal menambah prodi jika kode_prodi sudah terdaftar (case-insensitive)',
            'target'   => 'AdminProdiModel::isKodeProdiExists(), Prodi::store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $_POST = [
                    'kode_prodi' => 'ti',
                    'nama_prodi' => 'Teknik Industri',
                    'jenjang'    => 'S1',
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new Prodi();
                    $ctrl->store();
                });

                BackendTestCase::assertEquals('/admin/prodi/create', $res->redirectUrl);
                $errors = json_decode((string)Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertInArray('Kode program studi sudah terdaftar.', $errors);
            },
        ],
        [
            'id'       => 'TC-PRD-011',
            'group'    => 'prodi-crud',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Memperbarui data prodi (kode_prodi, nama_prodi, jenjang)',
            'target'   => 'Prodi::update(), AdminProdiModel::update()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $id = '11111111-1111-4111-8111-111111111101';
                $_POST = [
                    'kode_prodi' => 'tif',
                    'nama_prodi' => 'Teknik Informatika Terapan',
                    'jenjang'    => 'd4',
                ];

                $res = TestRuntime::run(function () use ($id) {
                    $ctrl = new Prodi();
                    $ctrl->update($id);
                });

                BackendTestCase::assertEquals('/admin/prodi', $res->redirectUrl);
                BackendTestCase::assertEquals(
                    'Data program studi Teknik Informatika Terapan (TIF) berhasil diperbarui.',
                    Auth::pullFlash('success')
                );

                $model   = new AdminProdiModel();
                $updated = $model->getById($id);
                BackendTestCase::assertEquals('TIF', $updated['kode_prodi']);
                BackendTestCase::assertEquals('Teknik Informatika Terapan', $updated['nama_prodi']);
            },
        ],
        [
            'id'       => 'TC-PRD-012',
            'group'    => 'prodi-crud',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Gagal memperbarui prodi jika kode_prodi bentrok dengan prodi lain (excludeId check)',
            'target'   => 'AdminProdiModel::isKodeProdiExists(), Prodi::update()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $idTmd = '11111111-1111-4111-8111-111111111102';
                $_POST = [
                    'kode_prodi' => 'TI', // Milik prodi TI
                    'nama_prodi' => 'Teknik Multimedia Digital',
                    'jenjang'    => 'D4',
                ];

                $res = TestRuntime::run(function () use ($idTmd) {
                    $ctrl = new Prodi();
                    $ctrl->update($idTmd);
                });

                BackendTestCase::assertEquals('/admin/prodi/' . $idTmd . '/edit', $res->redirectUrl);
                $errors = json_decode((string)Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertInArray('Kode program studi sudah terdaftar pada data lain.', $errors);
            },
        ],
        [
            'id'       => 'TC-PRD-013',
            'group'    => 'prodi-crud',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Soft delete prodi yang tidak memiliki relasi mahasiswa maupun dosen aktif',
            'target'   => 'Prodi::delete(), AdminProdiModel::delete()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                // Prodi TKJ (11111111-1111-4111-8111-111111111105) tidak memiliki dosen & mahasiswa
                $idTkj = '11111111-1111-4111-8111-111111111105';
                $model = new AdminProdiModel();
                BackendTestCase::assertEquals(['mahasiswa' => 0, 'dosen' => 0], $model->countRelations($idTkj));

                $res = TestRuntime::run(function () use ($idTkj) {
                    $ctrl = new Prodi();
                    $ctrl->delete($idTkj);
                });

                BackendTestCase::assertEquals('/admin/prodi', $res->redirectUrl);
                BackendTestCase::assertEquals(
                    'Program studi Teknik Komputer dan Jaringan (TKJ) berhasil dihapus.',
                    Auth::pullFlash('success')
                );
                BackendTestCase::assertEquals(null, $model->getById($idTkj));
                BackendTestCase::assertFalse($model->isKodeProdiExists('TKJ'), 'Kode prodi soft-deleted harus bisa dipakai ulang');
            },
        ],
        [
            'id'       => 'TC-PRD-014',
            'group'    => 'prodi-crud',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Proteksi integritas referensial: Gagal menghapus prodi yang masih digunakan mahasiswa/dosen aktif',
            'target'   => 'AdminProdiModel::countRelations(), Prodi::delete()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                // Prodi TI memiliki 1 mahasiswa aktif dan 1 dosen aktif
                $idTi  = '11111111-1111-4111-8111-111111111101';
                $model = new AdminProdiModel();
                BackendTestCase::assertEquals(['mahasiswa' => 1, 'dosen' => 1], $model->countRelations($idTi));

                $res = TestRuntime::run(function () use ($idTi) {
                    $ctrl = new Prodi();
                    $ctrl->delete($idTi);
                });

                BackendTestCase::assertEquals('/admin/prodi', $res->redirectUrl);
                BackendTestCase::assertEquals(
                    'Program studi Teknik Informatika tidak dapat dihapus karena masih digunakan oleh 1 mahasiswa aktif dan 1 dosen aktif.',
                    Auth::pullFlash('error')
                );
                BackendTestCase::assertTrue($model->getById($idTi) !== null, 'Prodi TI tidak boleh terhapus');
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=prodi-crud';
    require dirname(__DIR__) . '/run.php';
}
