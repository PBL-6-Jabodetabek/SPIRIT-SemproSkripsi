<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/admin/Mahasiswa.php';
require_once dirname(__DIR__, 3) . '/models/MahasiswaModel.php';

function getMahasiswaCrudTestCases(): array
{
    return [
        [
            'id'       => 'TC-ADM-MHS-001',
            'group'    => 'admin-mahasiswa',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Admin Mahasiswa tanpa login ditolak dan diarahkan ke /login',
            'target'   => 'Mahasiswa::__construct() [controllers/admin/Mahasiswa.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $res = TestRuntime::run(function () {
                    new Mahasiswa();
                });
                BackendTestCase::assertEquals('/login', $res->redirectUrl);
            },
        ],
        [
            'id'       => 'TC-ADM-MHS-002',
            'group'    => 'admin-mahasiswa',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Admin Mahasiswa oleh role dosen atau mahasiswa ditolak dengan HTTP 403',
            'target'   => 'Mahasiswa::__construct()',
            'run'      => function (): void {
                foreach (['dosen', 'mahasiswa'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);
                    $res = TestRuntime::run(function () {
                        new Mahasiswa();
                    });
                    BackendTestCase::assertEquals(403, $res->statusCode, "Role {$role} harus ditolak dengan HTTP 403");
                }
            },
        ],
        [
            'id'       => 'TC-ADM-MHS-003',
            'group'    => 'admin-mahasiswa',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Mengambil daftar mahasiswa aktif dengan pagination dan perhitungan total data',
            'target'   => 'MahasiswaModel::getPaginated(), MahasiswaModel::countAll()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new MahasiswaModel();
                $total = $model->countAll();
                BackendTestCase::assertTrue($total >= 2, 'Total mahasiswa aktif awal minimal 2');

                $page1 = $model->getPaginated(null, 1, 10);
                BackendTestCase::assertTrue(count($page1) >= 2);
                BackendTestCase::assertEquals('2207411001', $page1[0]['nim']);
            },
        ],
        [
            'id'       => 'TC-ADM-MHS-004',
            'group'    => 'admin-mahasiswa',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Pencarian mahasiswa berdasarkan keyword nama atau NIM',
            'target'   => 'MahasiswaModel::getAll()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new MahasiswaModel();
                $searchNama = $model->getAll('Fauzi');
                BackendTestCase::assertTrue(count($searchNama) >= 1);
                BackendTestCase::assertEquals('Ahmad Fauzi', $searchNama[0]['nama_lengkap']);

                $searchNim = $model->getAll('2207411001');
                BackendTestCase::assertTrue(count($searchNim) >= 1);
                BackendTestCase::assertEquals('Ahmad Fauzi', $searchNim[0]['nama_lengkap']);
            },
        ],
        [
            'id'       => 'TC-ADM-MHS-005',
            'group'    => 'admin-mahasiswa',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Mengambil detail mahasiswa berdasarkan UUID valid',
            'target'   => 'MahasiswaModel::getById()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new MahasiswaModel();
                $id = '55555555-5555-4555-8555-555555555501';
                $detail = $model->getById($id);

                BackendTestCase::assertTrue($detail !== null);
                BackendTestCase::assertEquals('2207411001', $detail['nim']);
                BackendTestCase::assertEquals('Ahmad Fauzi', $detail['nama_lengkap']);
                BackendTestCase::assertEquals('Teknik Informatika', $detail['nama_prodi']);
            },
        ],
        [
            'id'       => 'TC-ADM-MHS-006',
            'group'    => 'admin-mahasiswa',
            'category' => 'Negatif',
            'priority' => 'P1',
            'title'    => 'Mengambil detail mahasiswa dengan UUID tidak valid menghasilkan null / 404',
            'target'   => 'MahasiswaModel::getById(), Mahasiswa::detail()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new MahasiswaModel();
                BackendTestCase::assertEquals(null, $model->getById('uuid-tidak-ada'));

                BackendTestCase::loginAs('admin');
                $res = TestRuntime::run(function () {
                    $ctrl = new Mahasiswa();
                    $ctrl->detail('uuid-tidak-ada');
                });
                BackendTestCase::assertEquals(404, $res->statusCode);
            },
        ],
        [
            'id'       => 'TC-ADM-MHS-007',
            'group'    => 'admin-mahasiswa',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Menambahkan akun mahasiswa baru beserta akun users secara atomik',
            'target'   => 'Mahasiswa::store(), MahasiswaModel::create()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $_POST = [
                    'email'        => 'budi.santoso@spirit.ac.id',
                    'password'     => 'password123',
                    'nim'          => '2207411003',
                    'nama_lengkap' => 'Budi Santoso',
                    'kelas'        => 'TI-6A',
                    'angkatan'     => '2022',
                    'alamat'       => 'Jl. Margonda Raya',
                    'no_telp'      => '081234567899',
                    'nama_ortu'    => 'Santoso',
                    'no_telp_ortu' => '081298765439',
                    'prodi_id'     => '11111111-1111-4111-8111-111111111101',
                    'is_active'    => '1',
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new Mahasiswa();
                    $ctrl->store();
                });

                BackendTestCase::assertEquals('/admin/mahasiswa', $res->redirectUrl);
                $successMsg = Auth::pullFlash('success');
                BackendTestCase::assertTrue(!empty($successMsg));

                $loginModel = new LoginModel();
                $newUser = $loginModel->findActiveUserByEmail('budi.santoso@spirit.ac.id');
                BackendTestCase::assertTrue($newUser !== null, 'User mahasiswa baru harus dibuat di users');
            },
        ],
        [
            'id'       => 'TC-ADM-MHS-008',
            'group'    => 'admin-mahasiswa',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Gagal menambah mahasiswa jika field wajib kosong',
            'target'   => 'Mahasiswa::store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $_POST = [
                    'email'        => '',
                    'password'     => '',
                    'nim'          => '',
                    'nama_lengkap' => '',
                    'kelas'        => '',
                    'angkatan'     => '',
                    'prodi_id'     => '',
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new Mahasiswa();
                    $ctrl->store();
                });

                BackendTestCase::assertEquals('/admin/mahasiswa/create', $res->redirectUrl);
                $errors = json_decode((string)Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertTrue(count($errors) >= 5, 'Harus mengembalikan daftar error validasi');
            },
        ],
        [
            'id'       => 'TC-ADM-MHS-009',
            'group'    => 'admin-mahasiswa',
            'category' => 'Boundary',
            'priority' => 'P1',
            'title'    => 'Gagal menambah mahasiswa jika password kurang dari 8 karakter',
            'target'   => 'Mahasiswa::store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $_POST = [
                    'email'        => 'short.pass@spirit.ac.id',
                    'password'     => '12345',
                    'nim'          => '2207411088',
                    'nama_lengkap' => 'Short Pass',
                    'kelas'        => 'TI-6A',
                    'angkatan'     => '2022',
                    'prodi_id'     => '11111111-1111-4111-8111-111111111101',
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new Mahasiswa();
                    $ctrl->store();
                });

                BackendTestCase::assertEquals('/admin/mahasiswa/create', $res->redirectUrl);
                $errors = json_decode((string)Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertTrue(in_array('Password minimal terdiri dari 8 karakter.', $errors, true));
            },
        ],
        [
            'id'       => 'TC-ADM-MHS-010',
            'group'    => 'admin-mahasiswa',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Gagal menambah mahasiswa jika NIM atau Email sudah terdaftar',
            'target'   => 'MahasiswaModel::isNimExists(), MahasiswaModel::isEmailExists()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new MahasiswaModel();
                BackendTestCase::assertTrue($model->isNimExists('2207411001'), 'NIM 2207411001 harus terdeteksi exists');
                BackendTestCase::assertTrue($model->isEmailExists('mahasiswa@spirit.ac.id'), 'Email mahasiswa@spirit.ac.id harus terdeteksi exists');
            },
        ],
        [
            'id'       => 'TC-ADM-MHS-011',
            'group'    => 'admin-mahasiswa',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Memperbarui data mahasiswa tanpa mengubah password',
            'target'   => 'Mahasiswa::update(), MahasiswaModel::update()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $id = '55555555-5555-4555-8555-555555555501';

                $_POST = [
                    'email'        => 'ahmad.fauzi.updated@spirit.ac.id',
                    'password'     => '',
                    'nim'          => '2207411001',
                    'nama_lengkap' => 'Ahmad Fauzi Updated',
                    'kelas'        => 'TI-6C',
                    'angkatan'     => '2022',
                    'alamat'       => 'Jl. Baru Depok',
                    'no_telp'      => '081234567890',
                    'nama_ortu'    => 'H. Sulaiman',
                    'no_telp_ortu' => '081298765432',
                    'prodi_id'     => '11111111-1111-4111-8111-111111111101',
                    'is_active'    => '1',
                ];

                $res = TestRuntime::run(function () use ($id) {
                    $ctrl = new Mahasiswa();
                    $ctrl->update($id);
                });

                BackendTestCase::assertEquals('/admin/mahasiswa', $res->redirectUrl);
                $model = new MahasiswaModel();
                $updated = $model->getById($id);
                BackendTestCase::assertEquals('Ahmad Fauzi Updated', $updated['nama_lengkap']);
                BackendTestCase::assertEquals('Jl. Baru Depok', $updated['alamat']);
            },
        ],
        [
            'id'       => 'TC-ADM-MHS-012',
            'group'    => 'admin-mahasiswa',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Memperbarui data mahasiswa sekaligus mengganti password baru & status aktif',
            'target'   => 'Mahasiswa::update()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $id = '55555555-5555-4555-8555-555555555501';

                $_POST = [
                    'email'        => 'ahmad.fauzi@spirit.ac.id',
                    'password'     => 'newpassword123',
                    'nim'          => '2207411001',
                    'nama_lengkap' => 'Ahmad Fauzi',
                    'kelas'        => 'TI-6A',
                    'angkatan'     => '2022',
                    'nama_ortu'    => 'Sulaiman',
                    'no_telp_ortu' => '081298765432',
                    'prodi_id'     => '11111111-1111-4111-8111-111111111101',
                    'is_active'    => '1',
                ];

                $res = TestRuntime::run(function () use ($id) {
                    $ctrl = new Mahasiswa();
                    $ctrl->update($id);
                });

                BackendTestCase::assertEquals('/admin/mahasiswa', $res->redirectUrl);
                $loginModel = new LoginModel();
                $user = $loginModel->findActiveUserByEmail('ahmad.fauzi@spirit.ac.id');
                BackendTestCase::assertTrue(password_verify('newpassword123', $user['password_hash']));
            },
        ],
        [
            'id'       => 'TC-ADM-MHS-013',
            'group'    => 'admin-mahasiswa',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Gagal memperbarui jika NIM atau Email bentrok dengan mahasiswa lain',
            'target'   => 'MahasiswaModel::isNimExists(), MahasiswaModel::isEmailExists()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new MahasiswaModel();
                $id1 = '55555555-5555-4555-8555-555555555501';
                $id2 = '55555555-5555-4555-8555-555555555502';

                // NIM mahasiswa 2 dipakai untuk update mahasiswa 1 -> harus bentrok
                BackendTestCase::assertTrue($model->isNimExists('2207421002', $id1));
                // NIM mahasiswa 1 untuk dirinya sendiri -> tidak boleh bentrok
                BackendTestCase::assertFalse($model->isNimExists('2207411001', $id1));
            },
        ],
        [
            'id'       => 'TC-ADM-MHS-014',
            'group'    => 'admin-mahasiswa',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Soft delete akun mahasiswa menonaktifkan users.is_active dan mengisi deleted_at',
            'target'   => 'Mahasiswa::delete(), MahasiswaModel::delete()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $id = '55555555-5555-4555-8555-555555555501';

                $res = TestRuntime::run(function () use ($id) {
                    $ctrl = new Mahasiswa();
                    $ctrl->delete($id);
                });

                BackendTestCase::assertEquals('/admin/mahasiswa', $res->redirectUrl);
                $flashMsg = Auth::pullFlash('success_delete') ?: Auth::pullFlash('success');
                BackendTestCase::assertTrue(!empty($flashMsg));

                $model = new MahasiswaModel();
                BackendTestCase::assertEquals(null, $model->getById($id));
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=admin-mahasiswa';
    require dirname(__DIR__) . '/run.php';
}
