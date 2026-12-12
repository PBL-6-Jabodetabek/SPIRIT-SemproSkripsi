<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/admin/TopikDosen.php';
require_once dirname(__DIR__, 3) . '/models/AdminTopikDosenModel.php';

function getAdminTopikDosenTestCases(): array
{
    return [
        [
            'id'       => 'TC-ADM-TPK-001',
            'group'    => 'admin-topik-dosen',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Admin Topik Dosen tanpa login diarahkan ke /login',
            'target'   => 'TopikDosen::__construct() [controllers/admin/TopikDosen.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $res = TestRuntime::run(function () {
                    new AdminTopikDosen();
                });
                BackendTestCase::assertEquals('/login', $res->redirectUrl);
            },
        ],
        [
            'id'       => 'TC-ADM-TPK-002',
            'group'    => 'admin-topik-dosen',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Admin Topik Dosen oleh role non-admin ditolak dengan HTTP 403',
            'target'   => 'AdminTopikDosen::__construct()',
            'run'      => function (): void {
                foreach (['dosen', 'mahasiswa'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);
                    $res = TestRuntime::run(function () {
                        new AdminTopikDosen();
                    });
                    BackendTestCase::assertEquals(403, $res->statusCode);
                }
            },
        ],
        [
            'id'       => 'TC-ADM-TPK-003',
            'group'    => 'admin-topik-dosen',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Validasi field wajib pada penambahan topik dosen',
            'target'   => 'AdminTopikDosen::store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $_POST = [
                    'dosen_id'          => '',
                    'tahun_akademik_id' => '',
                    'judul'             => '',
                    'uraian'            => '',
                    'kuota_min'         => '',
                    'kuota_max'         => '',
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new AdminTopikDosen();
                    $ctrl->store();
                });

                BackendTestCase::assertEquals('/admin/dosen/topik/create', $res->redirectUrl);
                $errorsJson = Auth::pullFlash('errors');
                $errors = $errorsJson ? json_decode((string)$errorsJson, true) : [];
                BackendTestCase::assertTrue(count($errors) >= 3);
            },
        ],
        [
            'id'       => 'TC-ADM-TPK-004',
            'group'    => 'admin-topik-dosen',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Mengambil detail topik berdasarkan UUID tidak valid menghasilkan null / 404',
            'target'   => 'AdminTopikDosenModel::getById(), AdminTopikDosen::detail()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $model = new AdminTopikDosenModel();
                BackendTestCase::assertEquals(null, $model->getById('uuid-tidak-valid'));

                $res = TestRuntime::run(function () {
                    $ctrl = new AdminTopikDosen();
                    $ctrl->detail('uuid-tidak-valid');
                });
                BackendTestCase::assertEquals(404, $res->statusCode);
            },
        ],
        [
            'id'       => 'TC-ADM-TPK-005',
            'group'    => 'admin-topik-dosen',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Mengambil daftar master dosen dan tahun akademik untuk dropdown tidak boleh kosong',
            'target'   => 'AdminTopikDosenModel::getAllDosen(), AdminTopikDosenModel::getAllTahunAkademik()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new AdminTopikDosenModel();
                $dosen = $model->getAllDosen();
                $ta    = $model->getAllTahunAkademik();

                BackendTestCase::assertTrue(is_array($dosen) && count($dosen) >= 1, 'Daftar master dosen harus terisi');
                BackendTestCase::assertTrue(is_array($ta) && count($ta) >= 1, 'Daftar master tahun akademik harus terisi');
                BackendTestCase::assertTrue(isset($dosen[0]['id'], $dosen[0]['nama_lengkap']));
                BackendTestCase::assertTrue(isset($ta[0]['id'], $ta[0]['tahun'], $ta[0]['semester']));
            },
        ],
        [
            'id'       => 'TC-ADM-TPK-006',
            'group'    => 'admin-topik-dosen',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Admin Topik Dosen dapat melakukan store, detail, update, dan delete untuk topik tanpa referensi',
            'target'   => 'AdminTopikDosen::store/detail/update/delete()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $model = new AdminTopikDosenModel();

                // 1. Store valid
                $_POST = [
                    'dosen_id'          => '44444444-4444-4444-8444-444444444401',
                    'tahun_akademik_id' => '88888888-8888-4888-8888-888888888801',
                    'judul'             => 'Audit Keamanan Jaringan Kampus',
                    'uraian'            => 'Analisis kerentanan dan mitigasi trafik internal.',
                    'kuota_min'         => '1',
                    'kuota_max'         => '4',
                ];
                $resStore = TestRuntime::run(function () {
                    $ctrl = new AdminTopikDosen();
                    $ctrl->store();
                });
                BackendTestCase::assertEquals('/admin/dosen/topik', $resStore->redirectUrl);
                BackendTestCase::assertEquals('Topik dosen berhasil ditambahkan.', Auth::pullFlash('success'));

                $createdId = null;
                foreach ($GLOBALS['conn']->tables['topik_dosen'] as $id => $td) {
                    if (($td['judul'] ?? '') === 'Audit Keamanan Jaringan Kampus' && $td['deleted_at'] === null) {
                        $createdId = $id;
                        break;
                    }
                }
                BackendTestCase::assertTrue($createdId !== null, 'Topik baru harus tersimpan');
                $detail = $model->getById((string) $createdId);
                BackendTestCase::assertEquals(4, (int) ($detail['kuota_max'] ?? 0));

                // 2. Update valid
                $_POST = [
                    'dosen_id'          => '44444444-4444-4444-8444-444444444402',
                    'tahun_akademik_id' => '88888888-8888-4888-8888-888888888801',
                    'judul'             => 'Audit Keamanan Jaringan Kampus v2',
                    'uraian'            => 'Uraian diperbarui dengan studi kasus zero-trust.',
                    'kuota_min'         => '2',
                    'kuota_max'         => '5',
                ];
                $resUpdate = TestRuntime::run(function () use ($createdId) {
                    $ctrl = new AdminTopikDosen();
                    $ctrl->update((string) $createdId);
                });
                BackendTestCase::assertEquals('/admin/dosen/topik', $resUpdate->redirectUrl);
                BackendTestCase::assertEquals('Topik dosen berhasil diperbarui.', Auth::pullFlash('success'));
                $updated = $model->getById((string) $createdId);
                BackendTestCase::assertEquals('Audit Keamanan Jaringan Kampus v2', $updated['judul'] ?? null);
                BackendTestCase::assertEquals(5, (int) ($updated['kuota_max'] ?? 0));

                // 3. Delete valid
                $resDelete = TestRuntime::run(function () use ($createdId) {
                    $ctrl = new AdminTopikDosen();
                    $ctrl->delete((string) $createdId);
                });
                BackendTestCase::assertEquals('/admin/dosen/topik', $resDelete->redirectUrl);
                BackendTestCase::assertEquals('Topik dosen berhasil dihapus.', Auth::pullFlash('success'));
                BackendTestCase::assertEquals(null, $model->getById((string) $createdId));
            },
        ],
        [
            'id'       => 'TC-ADM-TPK-007',
            'group'    => 'admin-topik-dosen',
            'category' => 'Negatif',
            'priority' => 'P1',
            'title'    => 'Admin Topik Dosen menolak penghapusan topik yang masih direferensikan oleh kuota_topik / tugas_akhir',
            'target'   => 'AdminTopikDosen::delete(), AdminTopikDosenModel::isReferencedInTugasAkhir()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $GLOBALS['conn']->tables['kuota_topik']['kt-ref-001'] = [
                    'id'             => 'kt-ref-001',
                    'topik_dosen_id' => 'bbbbbbb1-bbbb-4bbb-8bbb-bbbbbbbbbb01',
                    'mahasiswa_id'   => '55555555-5555-4555-8555-555555555501',
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new AdminTopikDosen();
                    $ctrl->delete('bbbbbbb1-bbbb-4bbb-8bbb-bbbbbbbbbb01');
                });
                BackendTestCase::assertEquals('/admin/dosen/topik', $res->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'sedang digunakan'));
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=admin-topik-dosen';
    require dirname(__DIR__) . '/run.php';
}
