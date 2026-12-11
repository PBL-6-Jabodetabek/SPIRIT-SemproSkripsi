<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/admin/TahunAkademik.php';
require_once dirname(__DIR__, 3) . '/models/AdminTahunAkademikModel.php';

function getTahunAkademikTestCases(): array
{
    return [
        [
            'id'       => 'TC-ADM-TAK-001',
            'group'    => 'admin-tahun-akademik',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Admin Tahun Akademik tanpa login diarahkan ke /login',
            'target'   => 'TahunAkademik::__construct() [controllers/admin/TahunAkademik.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $res = TestRuntime::run(function () {
                    new TahunAkademik();
                });
                BackendTestCase::assertEquals('/login', $res->redirectUrl);
            },
        ],
        [
            'id'       => 'TC-ADM-TAK-002',
            'group'    => 'admin-tahun-akademik',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Admin Tahun Akademik oleh role non-admin ditolak dengan HTTP 403',
            'target'   => 'TahunAkademik::__construct()',
            'run'      => function (): void {
                foreach (['dosen', 'mahasiswa'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);
                    $res = TestRuntime::run(function () {
                        new TahunAkademik();
                    });
                    BackendTestCase::assertEquals(403, $res->statusCode);
                }
            },
        ],
        [
            'id'       => 'TC-ADM-TAK-003',
            'group'    => 'admin-tahun-akademik',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Validasi format tahun dan semester pada form tambah',
            'target'   => 'TahunAkademik::store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $_POST = [
                    'tahun'    => 'bukan-angka',
                    'semester' => 'InvalidSemester',
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new TahunAkademik();
                    $ctrl->store();
                });

                BackendTestCase::assertEquals('/admin/tahun-akademik/create', $res->redirectUrl);
                $errors = json_decode((string)Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertTrue(count($errors) >= 1);
            },
        ],
        [
            'id'       => 'TC-ADM-TAK-004',
            'group'    => 'admin-tahun-akademik',
            'category' => 'Boundary',
            'priority' => 'P0',
            'title'    => 'Menolak penambahan tahun akademik duplikat via AdminTahunAkademikModel::isDuplicate() dan store()',
            'target'   => 'AdminTahunAkademikModel::isDuplicate(), TahunAkademik::store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $model = new AdminTahunAkademikModel();
                $existing = $model->getById('88888888-8888-4888-8888-888888888801');
                BackendTestCase::assertTrue($existing !== null, 'Seed tahun akademik aktif harus ditemukan');

                $tahunSeed = (int) $existing['tahun'];
                $semSeed   = (string) $existing['semester'];

                BackendTestCase::assertTrue($model->isDuplicate($tahunSeed, $semSeed), 'Tahun dan semester yang sama harus terdeteksi duplikat');
                BackendTestCase::assertFalse(
                    $model->isDuplicate($tahunSeed, $semSeed, '88888888-8888-4888-8888-888888888801'),
                    'excludeId milik baris itu sendiri tidak boleh dianggap duplikat'
                );
                BackendTestCase::assertFalse($model->isDuplicate(2099, 'Genap'), 'Kombinasi baru tidak boleh dianggap duplikat');

                $_POST = [
                    'tahun'    => (string) $tahunSeed,
                    'semester' => $semSeed,
                ];
                $resDup = TestRuntime::run(function () {
                    $ctrl = new TahunAkademik();
                    $ctrl->store();
                });
                BackendTestCase::assertEquals('/admin/tahun-akademik/create', $resDup->redirectUrl);
                $errors = json_decode((string) Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertTrue(!empty($errors) && str_contains(implode(' ', $errors), 'sudah terdaftar'));
            },
        ],
        [
            'id'       => 'TC-ADM-TAK-005',
            'group'    => 'admin-tahun-akademik',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Mengambil detail serta menjalankan store, update, dan delete tahun akademik',
            'target'   => 'AdminTahunAkademikModel::getById/create/update/delete(), TahunAkademik::store/update/delete()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $model = new AdminTahunAkademikModel();
                BackendTestCase::assertEquals(null, $model->getById('uuid-tidak-ada'));

                // 1. Create tahun akademik baru via controller store()
                $_POST = [
                    'tahun'                 => '2027',
                    'semester'              => 'Genap',
                    'is_active'             => '0',
                    'open_sempro'           => '2027-02-01 08:00',
                    'close_sempro'          => '2027-03-01 23:59',
                    'kuota_bimbingan_dosen' => '10',
                    'min_sempro'            => '400',
                    'min_skripsi'           => '75',
                ];
                $resStore = TestRuntime::run(function () {
                    $ctrl = new TahunAkademik();
                    $ctrl->store();
                });
                BackendTestCase::assertEquals('/admin/tahun-akademik', $resStore->redirectUrl);
                BackendTestCase::assertEquals('Tahun akademik berhasil ditambahkan.', Auth::pullFlash('success'));

                $createdId = null;
                foreach ($GLOBALS['conn']->tables['tahun_akademik'] as $id => $row) {
                    if ((int) ($row['tahun'] ?? 0) === 2027 && strtolower((string) ($row['semester'] ?? '')) === 'genap') {
                        $createdId = $id;
                        break;
                    }
                }
                BackendTestCase::assertTrue($createdId !== null, 'Tahun akademik baru harus tersimpan');
                $created = $model->getById((string) $createdId);
                BackendTestCase::assertEquals(2027, (int) ($created['tahun'] ?? 0));
                BackendTestCase::assertEquals('genap', strtolower((string) ($created['semester'] ?? '')));

                // 2. Update menjadi aktif via controller update()
                $_POST = [
                    'tahun'                 => '2027',
                    'semester'              => 'Genap',
                    'is_active'             => '1',
                    'kuota_bimbingan_dosen' => '12',
                    'min_sempro'            => '400',
                    'min_skripsi'           => '80',
                ];
                $resUpdate = TestRuntime::run(function () use ($createdId) {
                    $ctrl = new TahunAkademik();
                    $ctrl->update((string) $createdId);
                });
                BackendTestCase::assertEquals('/admin/tahun-akademik', $resUpdate->redirectUrl);
                $updated = $model->getById((string) $createdId);
                BackendTestCase::assertTrue(!empty($updated['is_active']), 'Tahun akademik yang diaktifkan harus aktif');
                BackendTestCase::assertFalse(
                    !empty($GLOBALS['conn']->tables['tahun_akademik']['88888888-8888-4888-8888-888888888801']['is_active']),
                    'Tahun akademik sebelumnya harus dinonaktifkan saat ada tahun akademik baru yang aktif'
                );

                // 3. Tahun akademik aktif tidak boleh dihapus
                $resDelActive = TestRuntime::run(function () use ($createdId) {
                    $ctrl = new TahunAkademik();
                    $ctrl->delete((string) $createdId);
                });
                BackendTestCase::assertEquals('/admin/tahun-akademik', $resDelActive->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'sedang aktif'));

                // 4. Nonaktifkan lalu hapus -> berhasil soft delete
                $GLOBALS['conn']->tables['tahun_akademik'][$createdId]['is_active'] = false;
                $resDelOk = TestRuntime::run(function () use ($createdId) {
                    $ctrl = new TahunAkademik();
                    $ctrl->delete((string) $createdId);
                });
                BackendTestCase::assertEquals('/admin/tahun-akademik', $resDelOk->redirectUrl);
                BackendTestCase::assertEquals('Tahun akademik berhasil dihapus.', Auth::pullFlash('success'));
                BackendTestCase::assertEquals(null, $model->getById((string) $createdId));
            },
        ],
        [
            'id'       => 'TC-ADM-TAK-006',
            'group'    => 'admin-tahun-akademik',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Detail tahun akademik dengan UUID tidak valid memicu 404',
            'target'   => 'TahunAkademik::detail()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $res = TestRuntime::run(function () {
                    $ctrl = new TahunAkademik();
                    $ctrl->detail('uuid-palsu');
                });
                BackendTestCase::assertEquals(404, $res->statusCode);
            },
        ],
        [
            'id'       => 'TC-ADM-TAK-007',
            'group'    => 'admin-tahun-akademik',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'getById() memuat konfigurasi rubrik dan update() menyimpan serta memvalidasi rubrik_sempro_id / rubrik_skripsi_id',
            'target'   => 'AdminTahunAkademikModel::getById/getRubrikOptions/update(), TahunAkademik::update()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $model = new AdminTahunAkademikModel();

                $taId = '88888888-8888-4888-8888-888888888801';
                $rubrikSemproId = '99999999-9999-4999-8999-999999999901';
                $rubrikSkripsiId = '99999999-9999-4999-8999-999999999902';

                // 1. getById() memuat rubrik sempro & skripsi aktif dan getRubrikOptions memfilter per tipe
                $ta = $model->getById($taId);
                BackendTestCase::assertTrue($ta !== null);
                BackendTestCase::assertEquals($rubrikSemproId, (string) ($ta['rubrik_sempro_id'] ?? ''));
                BackendTestCase::assertEquals('Rubrik Seminar Proposal 2026', (string) ($ta['rubrik_sempro'] ?? ''));
                BackendTestCase::assertEquals($rubrikSkripsiId, (string) ($ta['rubrik_skripsi_id'] ?? ''));
                BackendTestCase::assertEquals('Rubrik Sidang Skripsi 2026', (string) ($ta['rubrik_skripsi'] ?? ''));
                BackendTestCase::assertTrue(count($model->getRubrikOptions('sempro')) >= 1);
                BackendTestCase::assertTrue(count($model->getRubrikOptions('skripsi')) >= 1);

                // 2. Rubrik dengan tipe tertukar (rubrik skripsi dikirim ke rubrik_sempro_id) ditolak validasi
                $_POST = [
                    'tahun'                 => '2026',
                    'semester'              => 'Ganjil',
                    'is_active'             => '1',
                    'kuota_bimbingan_dosen' => '10',
                    'min_sempro'            => '300',
                    'min_skripsi'           => '75',
                    'rubrik_sempro_id'      => $rubrikSkripsiId,
                    'rubrik_skripsi_id'     => $rubrikSkripsiId,
                ];
                $resInvalidRubrik = TestRuntime::run(fn () => (new TahunAkademik())->update($taId));
                BackendTestCase::assertEquals('/admin/tahun-akademik/' . $taId . '/edit', $resInvalidRubrik->redirectUrl);
                $errors = json_decode((string) Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertTrue(!empty($errors) && str_contains(implode(' ', $errors), 'Rubrik penilaian sempro'));

                // 3. Create periode baru lalu pilih rubrik yang sudah ada saat update -> tahun_akademik_id rubrik ikut terhubung
                $newTaId = $model->create([
                    'tahun'                 => 2028,
                    'semester'              => 'genap',
                    'is_active'             => 0,
                    'kuota_bimbingan_dosen' => 12,
                    'min_sempro'            => 350,
                    'min_skripsi'           => 75,
                ]);
                $_POST = [
                    'tahun'                 => '2028',
                    'semester'              => 'Genap',
                    'is_active'             => '0',
                    'kuota_bimbingan_dosen' => '12',
                    'min_sempro'            => '350',
                    'min_skripsi'           => '75',
                    'rubrik_sempro_id'      => $rubrikSemproId,
                    'rubrik_skripsi_id'     => $rubrikSkripsiId,
                ];
                $resValidUpdate = TestRuntime::run(fn () => (new TahunAkademik())->update($newTaId));
                BackendTestCase::assertEquals('/admin/tahun-akademik', $resValidUpdate->redirectUrl);
                BackendTestCase::assertEquals('Tahun akademik berhasil diperbarui.', Auth::pullFlash('success'));

                $updatedNewTa = $model->getById($newTaId);
                BackendTestCase::assertEquals($rubrikSemproId, (string) ($updatedNewTa['rubrik_sempro_id'] ?? ''));
                BackendTestCase::assertEquals($rubrikSkripsiId, (string) ($updatedNewTa['rubrik_skripsi_id'] ?? ''));
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=admin-tahun-akademik';
    require dirname(__DIR__) . '/run.php';
}

