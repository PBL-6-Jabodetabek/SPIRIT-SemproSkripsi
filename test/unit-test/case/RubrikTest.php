<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/admin/Rubrik.php';
require_once dirname(__DIR__, 3) . '/models/AdminRubrikModel.php';

function getRubrikTestCases(): array
{
    return [
        [
            'id'       => 'TC-ADM-RBK-001',
            'group'    => 'admin-rubrik',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Admin Rubrik tanpa login diarahkan ke /login',
            'target'   => 'Rubrik::__construct() [controllers/admin/Rubrik.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $res = TestRuntime::run(function () {
                    new Rubrik();
                });
                BackendTestCase::assertEquals('/login', $res->redirectUrl);
            },
        ],
        [
            'id'       => 'TC-ADM-RBK-002',
            'group'    => 'admin-rubrik',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Admin Rubrik oleh role non-admin ditolak dengan HTTP 403',
            'target'   => 'Rubrik::__construct()',
            'run'      => function (): void {
                foreach (['dosen', 'mahasiswa'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);
                    $res = TestRuntime::run(function () {
                        new Rubrik();
                    });
                    BackendTestCase::assertEquals(403, $res->statusCode);
                }
            },
        ],
        [
            'id'       => 'TC-ADM-RBK-003',
            'group'    => 'admin-rubrik',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Mengambil daftar rubrik aktif beserta total komponen dan tahun akademik',
            'target'   => 'AdminRubrikModel::getAll(), Rubrik::index()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $model = new AdminRubrikModel();
                $list = $model->getAll();
                BackendTestCase::assertTrue(is_array($list));
                BackendTestCase::assertTrue(count($list) >= 2);
                BackendTestCase::assertEquals('sempro', $list[0]['tipe']);
            },
        ],
        [
            'id'       => 'TC-ADM-RBK-004',
            'group'    => 'admin-rubrik',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Pencarian rubrik berdasarkan keyword nama atau tipe',
            'target'   => 'AdminRubrikModel::getAll($search)',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new AdminRubrikModel();
                $filtered = $model->getAll('Skripsi');
                BackendTestCase::assertTrue(is_array($filtered));
                BackendTestCase::assertTrue(count($filtered) >= 1);
                BackendTestCase::assertEquals('skripsi', $filtered[0]['tipe']);
            },
        ],
        [
            'id'       => 'TC-ADM-RBK-005',
            'group'    => 'admin-rubrik',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Mengambil detail rubrik berdasarkan UUID valid',
            'target'   => 'AdminRubrikModel::getById(), Rubrik::detail()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $model = new AdminRubrikModel();
                $rubrik = $model->getById('99999999-9999-4999-8999-999999999901');
                BackendTestCase::assertTrue($rubrik !== null);
                BackendTestCase::assertEquals('Rubrik Seminar Proposal 2026', $rubrik['nama']);
            },
        ],
        [
            'id'       => 'TC-ADM-RBK-006',
            'group'    => 'admin-rubrik',
            'category' => 'Negatif',
            'priority' => 'P1',
            'title'    => 'Detail rubrik dengan UUID tidak valid memicu 404',
            'target'   => 'Rubrik::detail()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $res = TestRuntime::run(function () {
                    $ctrl = new Rubrik();
                    $ctrl->detail('uuid-palsu');
                });
                BackendTestCase::assertEquals(404, $res->statusCode);
            },
        ],
        [
            'id'       => 'TC-ADM-RBK-007',
            'group'    => 'admin-rubrik',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Menambahkan rubrik penilaian baru ke database',
            'target'   => 'AdminRubrikModel::create()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new AdminRubrikModel();
                $newId = $model->create([
                    'tahun_akademik_id' => '88888888-8888-4888-8888-888888888801',
                    'nama'              => 'Rubrik Uji Coba Baru',
                    'tipe'              => 'skripsi',
                ]);
                BackendTestCase::assertTrue(!empty($newId));
                $created = $model->getById($newId);
                BackendTestCase::assertTrue($created !== null);
                BackendTestCase::assertEquals('Rubrik Uji Coba Baru', $created['nama']);
            },
        ],
        [
            'id'       => 'TC-ADM-RBK-008',
            'group'    => 'admin-rubrik',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Validasi store() menolak jika field nama kosong',
            'target'   => 'Rubrik::store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $_POST = [
                    'nama' => '',
                    'tipe' => 'sempro',
                ];
                $res = TestRuntime::run(function () {
                    $ctrl = new Rubrik();
                    $ctrl->store();
                });
                BackendTestCase::assertEquals('/admin/rubrik/create', $res->redirectUrl);
                $errors = json_decode((string)Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertTrue(count($errors) >= 1);
            },
        ],
        [
            'id'       => 'TC-ADM-RBK-009',
            'group'    => 'admin-rubrik',
            'category' => 'Boundary',
            'priority' => 'P1',
            'title'    => 'Validasi store() menolak jika tipe rubrik bukan sempro atau skripsi',
            'target'   => 'Rubrik::store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $_POST = [
                    'nama' => 'Rubrik Salah Tipe',
                    'tipe' => 'invalid_type',
                ];
                $res = TestRuntime::run(function () {
                    $ctrl = new Rubrik();
                    $ctrl->store();
                });
                BackendTestCase::assertEquals('/admin/rubrik/create', $res->redirectUrl);
                $errors = json_decode((string)Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertTrue(count($errors) >= 1);
            },
        ],
        [
            'id'       => 'TC-ADM-RBK-010',
            'group'    => 'admin-rubrik',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Memperbarui data rubrik penilaian',
            'target'   => 'AdminRubrikModel::update()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new AdminRubrikModel();
                $ok = $model->update('99999999-9999-4999-8999-999999999901', [
                    'tahun_akademik_id' => '88888888-8888-4888-8888-888888888801',
                    'nama' => 'Rubrik Seminar Proposal Diperbarui',
                    'tipe' => 'sempro',
                ]);
                BackendTestCase::assertTrue($ok);
                $updated = $model->getById('99999999-9999-4999-8999-999999999901');
                BackendTestCase::assertEquals('Rubrik Seminar Proposal Diperbarui', $updated['nama']);
            },
        ],
        [
            'id'       => 'TC-ADM-RBK-011',
            'group'    => 'admin-rubrik',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Soft delete rubrik beserta komponen aktifnya',
            'target'   => 'AdminRubrikModel::delete()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new AdminRubrikModel();
                $ok = $model->delete('99999999-9999-4999-8999-999999999901');
                BackendTestCase::assertTrue($ok);
                BackendTestCase::assertEquals(null, $model->getById('99999999-9999-4999-8999-999999999901'));
            },
        ],
        [
            'id'       => 'TC-ADM-RBK-012',
            'group'    => 'admin-rubrik',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Menambahkan komponen penilaian dan auto-rebalance pada rubrik sempro',
            'target'   => 'AdminRubrikModel::createComponent(), AdminRubrikModel::rebalanceSemproComponents()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new AdminRubrikModel();
                $rubrikId = '99999999-9999-4999-8999-999999999901';
                $cId = $model->createComponent($rubrikId, [
                    'nama'      => 'Tanya Jawab',
                    'bobot'     => 1.0,
                    'max_nilai' => '100',
                ]);
                BackendTestCase::assertTrue(!empty($cId));
                $model->rebalanceSemproComponents($rubrikId);
                $components = $model->getComponents($rubrikId);
                BackendTestCase::assertTrue(count($components) >= 2);
                foreach ($components as $c) {
                    BackendTestCase::assertTrue((float)$c['bobot'] <= 0.6);
                }
            },
        ],
        [
            'id'       => 'TC-ADM-RBK-013',
            'group'    => 'admin-rubrik',
            'category' => 'Boundary',
            'priority' => 'P0',
            'title'    => 'Menolak penambahan komponen pada rubrik skripsi jika total nilai maksimal melebihi 100',
            'target'   => 'Rubrik::storeComponent()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $rubrikId = '99999999-9999-4999-8999-999999999902'; // rubrik skripsi
                $_POST = [
                    'nama'      => 'Komponen Terlalu Besar',
                    'min_nilai' => '0',
                    'max_nilai' => '150', // 150 exceeds 100
                ];
                $res = TestRuntime::run(function () use ($rubrikId) {
                    $ctrl = new Rubrik();
                    $ctrl->storeComponent($rubrikId);
                });
                BackendTestCase::assertEquals('/admin/rubrik/' . $rubrikId . '/komponen/create', $res->redirectUrl);
                $errors = json_decode((string)Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertTrue(count($errors) >= 1);
            },
        ],
        [
            'id'       => 'TC-ADM-RBK-014',
            'group'    => 'admin-rubrik',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Memperbarui dan menghapus komponen penilaian',
            'target'   => 'AdminRubrikModel::updateComponent(), AdminRubrikModel::deleteComponent()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new AdminRubrikModel();
                $rubrikId = '99999999-9999-4999-8999-999999999901';
                $cId = 'aaaaaaa1-aaaa-4aaa-8aaa-aaaaaaaaaa01';
                $ok = $model->updateComponent($cId, $rubrikId, [
                    'nama'      => 'Penyajian Proposal Diperbarui',
                    'bobot'     => 1.0,
                    'max_nilai' => '100',
                ]);
                BackendTestCase::assertTrue($ok);
                $delOk = $model->deleteComponent($cId, $rubrikId);
                BackendTestCase::assertTrue($delOk);
                BackendTestCase::assertEquals(null, $model->getComponent($cId, $rubrikId));
            },
        ],
        [
            'id'       => 'TC-ADM-RBK-015',
            'group'    => 'admin-rubrik',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'getAcademicYears() mengembalikan daftar tahun akademik dan store() memvalidasi serta menyimpan tahun_akademik_id pilihan form',
            'target'   => 'AdminRubrikModel::getAcademicYears(), Rubrik::create(), Rubrik::store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $model = new AdminRubrikModel();
                $years = $model->getAcademicYears();
                BackendTestCase::assertTrue(count($years) >= 1);
                $selectedYearId = (string) $years[0]['id'];

                // 1. Form create merender daftar tahun akademik
                $resForm = TestRuntime::run(function () {
                    (new Rubrik())->create();
                });
                BackendTestCase::assertEquals(200, $resForm->statusCode);

                // 2. store() menolak tahun_akademik_id kosong/tidak valid
                $_POST = [
                    'tahun_akademik_id' => 'invalid-year-id',
                    'nama'              => 'Rubrik Tahun Tidak Valid',
                    'tipe'              => 'sempro',
                ];
                $resInvalid = TestRuntime::run(function () {
                    (new Rubrik())->store();
                });
                BackendTestCase::assertEquals('/admin/rubrik/create', $resInvalid->redirectUrl);
                $errors = json_decode((string) Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertInArray('Tahun akademik wajib dipilih dan harus valid.', $errors);

                // 3. store() menerima tahun_akademik_id pilihan form dan menyimpan ke database
                $_POST = [
                    'tahun_akademik_id' => $selectedYearId,
                    'nama'              => 'Rubrik Pilihan Tahun Akademik',
                    'tipe'              => 'sempro',
                ];
                $resOk = TestRuntime::run(function () {
                    (new Rubrik())->store();
                });
                BackendTestCase::assertTrue(str_starts_with((string) $resOk->redirectUrl, '/admin/rubrik/'));
                BackendTestCase::assertEquals('Rubrik berhasil ditambahkan.', Auth::pullFlash('success'));
            },
        ],
        [
            'id'       => 'TC-ADM-RBK-016',
            'group'    => 'admin-rubrik',
            'category' => 'Boundary',
            'priority' => 'P0',
            'title'    => 'Validasi dual-mode sempro pada Rubrik::store() menuntut total bobot 100% dan auto-fill min_nilai = bobot, max_nilai = bobot * 5',
            'target'   => 'Rubrik::store(), AdminRubrikModel::syncComponents()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $model = new AdminRubrikModel();
                $tahunId = (string) ($model->getAcademicYears()[0]['id'] ?? '88888888-8888-4888-8888-888888888801');

                // 1) Total bobot != 100% -> ditolak
                $_POST = [
                    'tahun_akademik_id' => $tahunId,
                    'nama'              => 'Rubrik Sempro Tidak Lengkap',
                    'tipe'              => 'sempro',
                    'komponen_nama'     => ['K1', 'K2'],
                    'komponen_bobot'    => ['40', '50'],
                ];
                $resBad = TestRuntime::run(fn() => (new Rubrik())->store());
                BackendTestCase::assertEquals('/admin/rubrik/create', $resBad->redirectUrl);
                $errors = json_decode((string) Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertInArray('Total bobot komponen rubrik harus tepat 100%.', $errors);

                // 2) Total bobot = 100% dengan input parameter_uji/min_nilai/max_nilai spoofed -> diabaikan & auto-fill sempro
                $_POST = [
                    'tahun_akademik_id'      => $tahunId,
                    'nama'                   => 'Rubrik Sempro Dual-Mode',
                    'tipe'                   => 'sempro',
                    'komponen_nama'          => ['Sistematika', 'Presentasi'],
                    'komponen_bobot'         => ['40', '60'],
                    'komponen_parameter_uji' => ['Spoof A', 'Spoof B'],
                    'komponen_min_nilai'     => ['1', '2'],
                    'komponen_max_nilai'     => ['10', '20'],
                ];
                $resOk = TestRuntime::run(fn() => (new Rubrik())->store());
                BackendTestCase::assertTrue(str_starts_with((string) $resOk->redirectUrl, '/admin/rubrik/'));
                BackendTestCase::assertEquals('Rubrik berhasil ditambahkan.', Auth::pullFlash('success'));

                global $conn;
                $newId = basename((string) $resOk->redirectUrl);
                $comps = $model->getComponents($newId);
                BackendTestCase::assertEquals(2, count($comps));
                BackendTestCase::assertEquals(0.4, (float) $comps[0]['bobot']);
                BackendTestCase::assertEquals(40.0, (float) $conn->tables['komponen_penilaian'][$comps[0]['id']]['bobot']);
                BackendTestCase::assertEquals(40.0, (float) $comps[0]['min_nilai']);
                BackendTestCase::assertEquals(200.0, (float) $comps[0]['max_nilai']);
                BackendTestCase::assertNull($comps[0]['parameter_uji']);
                BackendTestCase::assertEquals(0.6, (float) $comps[1]['bobot']);
                BackendTestCase::assertEquals(60.0, (float) $conn->tables['komponen_penilaian'][$comps[1]['id']]['bobot']);
                BackendTestCase::assertEquals(60.0, (float) $comps[1]['min_nilai']);
                BackendTestCase::assertEquals(300.0, (float) $comps[1]['max_nilai']);
                BackendTestCase::assertNull($comps[1]['parameter_uji']);
            },
        ],
        [
            'id'       => 'TC-ADM-RBK-017',
            'group'    => 'admin-rubrik',
            'category' => 'Boundary',
            'priority' => 'P0',
            'title'    => 'Validasi dual-mode skripsi pada Rubrik::store() menuntut min_nilai <= max_nilai, SUM(max_nilai) = 100, dan auto-fill bobot = max_nilai',
            'target'   => 'Rubrik::store(), AdminRubrikModel::syncComponents()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $model = new AdminRubrikModel();
                $tahunId = (string) ($model->getAcademicYears()[0]['id'] ?? '88888888-8888-4888-8888-888888888801');

                // 1) min_nilai > max_nilai -> ditolak
                $_POST = [
                    'tahun_akademik_id'  => $tahunId,
                    'nama'               => 'Rubrik Skripsi Min Melebihi Max',
                    'tipe'               => 'skripsi',
                    'komponen_nama'      => ['K1'],
                    'komponen_min_nilai' => ['60'],
                    'komponen_max_nilai' => ['50'],
                ];
                $resMinGtMax = TestRuntime::run(fn() => (new Rubrik())->store());
                BackendTestCase::assertEquals('/admin/rubrik/create', $resMinGtMax->redirectUrl);
                $errorsMinGtMax = json_decode((string) Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertInArray('Nilai minimum komponen ke-1 tidak boleh melebihi nilai maksimal.', $errorsMinGtMax);

                // 2) SUM(max_nilai) != 100 -> ditolak
                $_POST = [
                    'tahun_akademik_id'  => $tahunId,
                    'nama'               => 'Rubrik Skripsi Total Bukan 100',
                    'tipe'               => 'skripsi',
                    'komponen_nama'      => ['K1', 'K2'],
                    'komponen_min_nilai' => ['20', '20'],
                    'komponen_max_nilai' => ['40', '50'],
                ];
                $resBadSum = TestRuntime::run(fn() => (new Rubrik())->store());
                BackendTestCase::assertEquals('/admin/rubrik/create', $resBadSum->redirectUrl);
                $errorsBadSum = json_decode((string) Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertInArray('Total nilai maksimal komponen rubrik skripsi harus tepat 100.', $errorsBadSum);

                // 3) Valid tanpa input bobot -> parameter_uji tersimpan & bobot terisi otomatis = max_nilai
                $_POST = [
                    'tahun_akademik_id'      => $tahunId,
                    'nama'                   => 'Rubrik Skripsi Dual-Mode',
                    'tipe'                   => 'skripsi',
                    'komponen_nama'          => ['Penyajian', 'Penguasaan'],
                    'komponen_parameter_uji' => ['A. Naskah', 'B. Sidang'],
                    'komponen_min_nilai'     => ['20', '21'],
                    'komponen_max_nilai'     => ['40', '60'],
                ];
                $resOk = TestRuntime::run(fn() => (new Rubrik())->store());
                BackendTestCase::assertTrue(str_starts_with((string) $resOk->redirectUrl, '/admin/rubrik/'));
                BackendTestCase::assertEquals('Rubrik berhasil ditambahkan.', Auth::pullFlash('success'));

                global $conn;
                $newId = basename((string) $resOk->redirectUrl);
                $comps = $model->getComponents($newId);
                BackendTestCase::assertEquals(2, count($comps));
                BackendTestCase::assertEquals('A. Naskah', $comps[0]['parameter_uji']);
                BackendTestCase::assertEquals(20.0, (float) $comps[0]['min_nilai']);
                BackendTestCase::assertEquals(40.0, (float) $comps[0]['max_nilai']);
                BackendTestCase::assertEquals(0.4, (float) $comps[0]['bobot']);
                BackendTestCase::assertEquals(40.0, (float) $conn->tables['komponen_penilaian'][$comps[0]['id']]['bobot']);
                BackendTestCase::assertEquals('B. Sidang', $comps[1]['parameter_uji']);
                BackendTestCase::assertEquals(21.0, (float) $comps[1]['min_nilai']);
                BackendTestCase::assertEquals(60.0, (float) $comps[1]['max_nilai']);
                BackendTestCase::assertEquals(0.6, (float) $comps[1]['bobot']);
                BackendTestCase::assertEquals(60.0, (float) $conn->tables['komponen_penilaian'][$comps[1]['id']]['bobot']);
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=admin-rubrik';
    require dirname(__DIR__) . '/run.php';
}
