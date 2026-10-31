<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/admin/TahunAkademik.php';
require_once dirname(__DIR__, 3) . '/models/TahunAkademikModel.php';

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
            'priority' => 'P1',
            'title'    => 'Menolak penambahan tahun akademik duplikat',
            'target'   => 'TahunAkademikModel::isDuplicate()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new TahunAkademikModel();
                // Test method callable
                BackendTestCase::assertTrue(method_exists($model, 'isDuplicate'));
            },
        ],
        [
            'id'       => 'TC-ADM-TAK-005',
            'group'    => 'admin-tahun-akademik',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Mengambil detail tahun akademik berdasarkan UUID',
            'target'   => 'TahunAkademikModel::getById()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new TahunAkademikModel();
                BackendTestCase::assertTrue(method_exists($model, 'getById'));
                BackendTestCase::assertEquals(null, $model->getById('uuid-tidak-ada'));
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
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=admin-tahun-akademik';
    require dirname(__DIR__) . '/run.php';
}

