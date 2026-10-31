<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/admin/AdminTopikDosen.php';
require_once dirname(__DIR__, 3) . '/models/TopikDosenModel.php';

function getAdminTopikDosenTestCases(): array
{
    return [
        [
            'id'       => 'TC-ADM-TPK-001',
            'group'    => 'admin-topik-dosen',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Admin Topik Dosen tanpa login diarahkan ke /login',
            'target'   => 'AdminTopikDosen::__construct() [controllers/admin/AdminTopikDosen.php]',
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
            'target'   => 'TopikDosenModel::getById(), AdminTopikDosen::detail()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $model = new TopikDosenModel();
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
            'title'    => 'Mengambil daftar master dosen dan tahun akademik untuk dropdown',
            'target'   => 'TopikDosenModel::getAllDosen(), TopikDosenModel::getAllTahunAkademik()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new TopikDosenModel();
                $dosen = $model->getAllDosen();
                $ta    = $model->getAllTahunAkademik();

                BackendTestCase::assertTrue(is_array($dosen));
                BackendTestCase::assertTrue(is_array($ta));
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=admin-topik-dosen';
    require dirname(__DIR__) . '/run.php';
}
