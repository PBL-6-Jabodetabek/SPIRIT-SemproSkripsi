<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/dosen/TopikDosen.php';
require_once dirname(__DIR__, 3) . '/models/DosenTopikDosenModel.php';

function getDosenTopikDosenTestCases(): array
{
    return [
        [
            'id'       => 'TC-DSN-TPK-001',
            'group'    => 'dosen-topik',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Dosen Topik Dosen tanpa login diarahkan ke /login',
            'target'   => 'DosenTopikDosen::__construct() [controllers/dosen/TopikDosen.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $res = TestRuntime::run(function () {
                    new DosenTopikDosen();
                });
                BackendTestCase::assertEquals('/login', $res->redirectUrl);
            },
        ],
        [
            'id'       => 'TC-DSN-TPK-002',
            'group'    => 'dosen-topik',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Dosen Topik Dosen oleh role non-dosen ditolak dengan HTTP 403',
            'target'   => 'DosenTopikDosen::__construct()',
            'run'      => function (): void {
                foreach (['admin', 'mahasiswa'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);
                    $res = TestRuntime::run(function () {
                        new DosenTopikDosen();
                    });
                    BackendTestCase::assertEquals(403, $res->statusCode);
                }
            },
        ],
        [
            'id'       => 'TC-DSN-TPK-003',
            'group'    => 'dosen-topik',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Mengambil daftar topik aktif milik dosen yang sedang login',
            'target'   => 'DosenTopikDosenModel::getAllForDosen()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new DosenTopikDosenModel();
                $dosen1Id = '44444444-4444-4444-8444-444444444401';

                $topics = $model->getAllForDosen($dosen1Id);
                BackendTestCase::assertTrue(is_array($topics));
                BackendTestCase::assertTrue(count($topics) >= 1);
                BackendTestCase::assertEquals('Implementasi Deep Learning untuk Deteksi Kerentanan', $topics[0]['judul']);
            },
        ],
        [
            'id'       => 'TC-DSN-TPK-004',
            'group'    => 'dosen-topik',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Mengambil detail topik berdasarkan ID valid milik dosen',
            'target'   => 'DosenTopikDosenModel::getByIdForDosen()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new DosenTopikDosenModel();
                $dosen1Id = '44444444-4444-4444-8444-444444444401';
                $topikId = 'bbbbbbb1-bbbb-4bbb-8bbb-bbbbbbbbbb01';

                $topic = $model->getByIdForDosen($topikId, $dosen1Id);
                BackendTestCase::assertTrue($topic !== null);
                BackendTestCase::assertEquals('Implementasi Deep Learning untuk Deteksi Kerentanan', $topic['judul']);
                BackendTestCase::assertEquals(1, (int)$topic['kuota_min']);
                BackendTestCase::assertEquals(3, (int)$topic['kuota_max']);
            },
        ],
        [
            'id'       => 'TC-DSN-TPK-005',
            'group'    => 'dosen-topik',
            'category' => 'Negatif',
            'priority' => 'P1',
            'title'    => 'Mengambil detail topik dengan UUID tidak valid menghasilkan null / 404',
            'target'   => 'DosenTopikDosenModel::getByIdForDosen(), DosenTopikDosen::detail()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new DosenTopikDosenModel();
                $dosen1Id = '44444444-4444-4444-8444-444444444401';

                BackendTestCase::assertEquals(null, $model->getByIdForDosen('uuid-salah', $dosen1Id));

                BackendTestCase::loginAs('dosen');
                $res = TestRuntime::run(function () {
                    $ctrl = new DosenTopikDosen();
                    $ctrl->detail('uuid-salah');
                });
                BackendTestCase::assertEquals(404, $res->statusCode);
            },
        ],
        [
            'id'       => 'TC-DSN-TPK-006',
            'group'    => 'dosen-topik',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Dosen berhasil menambahkan topik baru ke database',
            'target'   => 'DosenTopikDosenModel::create(), DosenTopikDosen::store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                $model = new DosenTopikDosenModel();
                $dosen1Id = '44444444-4444-4444-8444-444444444401';

                $newId = $model->create($dosen1Id, [
                    'tahun_akademik_id' => '88888888-8888-4888-8888-888888888801',
                    'judul'             => 'Pengembangan Sistem AI untuk Deteksi Malware Android',
                    'uraian'            => 'Topik riset analisis dinamis malware',
                    'kuota_min'         => 1,
                    'kuota_max'         => 2,
                ]);

                BackendTestCase::assertTrue(!empty($newId));
                $topic = $model->getByIdForDosen($newId, $dosen1Id);
                BackendTestCase::assertTrue($topic !== null);
                BackendTestCase::assertEquals('Pengembangan Sistem AI untuk Deteksi Malware Android', $topic['judul']);
            },
        ],
        [
            'id'       => 'TC-DSN-TPK-007',
            'group'    => 'dosen-topik',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Validasi store() menolak jika field wajib kosong (judul, uraian, kuota)',
            'target'   => 'DosenTopikDosen::store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');

                $_POST = [
                    'tahun_akademik_id' => '',
                    'judul'             => '',
                    'uraian'            => '',
                    'kuota_min'         => '',
                    'kuota_max'         => '',
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new DosenTopikDosen();
                    $ctrl->store();
                });

                BackendTestCase::assertEquals('/dosen/topik/create', $res->redirectUrl);
                $errorsJson = Auth::pullFlash('errors');
                $errors = $errorsJson ? json_decode((string)$errorsJson, true) : [];
                BackendTestCase::assertTrue(count($errors) >= 3);
            },
        ],
        [
            'id'       => 'TC-DSN-TPK-008',
            'group'    => 'dosen-topik',
            'category' => 'Boundary',
            'priority' => 'P0',
            'title'    => 'Validasi menolak jika kuota_max lebih kecil dari kuota_min',
            'target'   => 'DosenTopikDosen::validate()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');

                $_POST = [
                    'tahun_akademik_id' => '88888888-8888-4888-8888-888888888801',
                    'judul'             => 'Judul Topik Validasi Kuota',
                    'uraian'            => 'Uraian topik validasi kuota',
                    'kuota_min'         => 5,
                    'kuota_max'         => 2,
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new DosenTopikDosen();
                    $ctrl->store();
                });

                BackendTestCase::assertEquals('/dosen/topik/create', $res->redirectUrl);
                $errorsJson = Auth::pullFlash('errors');
                $errors = $errorsJson ? json_decode((string)$errorsJson, true) : [];
                BackendTestCase::assertTrue(in_array('Kuota maksimum tidak boleh lebih kecil dari kuota minimum.', $errors, true));
            },
        ],
        [
            'id'       => 'TC-DSN-TPK-009',
            'group'    => 'dosen-topik',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Dosen memperbarui data topik miliknya',
            'target'   => 'DosenTopikDosenModel::updateForDosen()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new DosenTopikDosenModel();
                $dosen1Id = '44444444-4444-4444-8444-444444444401';
                $topikId = 'bbbbbbb1-bbbb-4bbb-8bbb-bbbbbbbbbb01';

                $ok = $model->updateForDosen($topikId, $dosen1Id, [
                    'tahun_akademik_id' => '88888888-8888-4888-8888-888888888801',
                    'judul'             => 'Implementasi Deep Learning untuk Deteksi Kerentanan (Revisi)',
                    'uraian'            => 'Penelitian deteksi kerentanan berbasis AI terkini',
                    'kuota_min'         => 1,
                    'kuota_max'         => 4,
                ]);

                BackendTestCase::assertTrue($ok);
                $topic = $model->getByIdForDosen($topikId, $dosen1Id);
                BackendTestCase::assertEquals('Implementasi Deep Learning untuk Deteksi Kerentanan (Revisi)', $topic['judul']);
                BackendTestCase::assertEquals(4, (int)$topic['kuota_max']);
            },
        ],
        [
            'id'       => 'TC-DSN-TPK-010',
            'group'    => 'dosen-topik',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Dosen menghapus (soft delete) topik yang belum digunakan',
            'target'   => 'DosenTopikDosenModel::deleteForDosen()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new DosenTopikDosenModel();
                $dosen1Id = '44444444-4444-4444-8444-444444444401';
                $topikId = 'bbbbbbb1-bbbb-4bbb-8bbb-bbbbbbbbbb01';

                $ok = $model->deleteForDosen($topikId, $dosen1Id);
                BackendTestCase::assertTrue($ok);
                $topic = $model->getByIdForDosen($topikId, $dosen1Id);
                BackendTestCase::assertEquals(null, $topic);
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=dosen-topik';
    require dirname(__DIR__) . '/run.php';
}
