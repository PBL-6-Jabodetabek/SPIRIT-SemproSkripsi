<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/mahasiswa/TopikDosen.php';
require_once dirname(__DIR__, 3) . '/models/MahasiswaTopikDosenModel.php';

function getMahasiswaTopikDosenTestCases(): array
{
    return [
        [
            'id'       => 'TC-MHS-TPK-001',
            'group'    => 'mahasiswa-topik',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Mahasiswa Topik Dosen tanpa login diarahkan ke /login',
            'target'   => 'MahasiswaTopikDosen::__construct() [controllers/mahasiswa/TopikDosen.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $res = TestRuntime::run(function () {
                    new MahasiswaTopikDosen();
                });
                BackendTestCase::assertEquals('/login', $res->redirectUrl);
            },
        ],
        [
            'id'       => 'TC-MHS-TPK-002',
            'group'    => 'mahasiswa-topik',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Mahasiswa Topik Dosen oleh role non-mahasiswa ditolak dengan HTTP 403',
            'target'   => 'MahasiswaTopikDosen::__construct()',
            'run'      => function (): void {
                foreach (['admin', 'dosen'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);
                    $res = TestRuntime::run(function () {
                        new MahasiswaTopikDosen();
                    });
                    BackendTestCase::assertEquals(403, $res->statusCode);
                }
            },
        ],
        [
            'id'       => 'TC-MHS-TPK-003',
            'group'    => 'mahasiswa-topik',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Mengambil tahun akademik aktif untuk modul topik dosen mahasiswa',
            'target'   => 'MahasiswaTopikDosenModel::getCurrentAcademicYear()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new MahasiswaTopikDosenModel();
                $year = $model->getCurrentAcademicYear();

                BackendTestCase::assertTrue($year !== null);
                BackendTestCase::assertEquals('2026', $year['tahun']);
                BackendTestCase::assertEquals('ganjil', $year['semester']);
            },
        ],
        [
            'id'       => 'TC-MHS-TPK-004',
            'group'    => 'mahasiswa-topik',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Mengambil daftar topik dosen yang tersedia pada tahun akademik aktif',
            'target'   => 'MahasiswaTopikDosenModel::getTopics()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new MahasiswaTopikDosenModel();
                $taId = '88888888-8888-4888-8888-888888888801';

                $topics = $model->getTopics($taId);
                BackendTestCase::assertTrue(is_array($topics));
                BackendTestCase::assertTrue(count($topics) >= 1);
                BackendTestCase::assertEquals('Implementasi Deep Learning untuk Deteksi Kerentanan', $topics[0]['judul']);
                BackendTestCase::assertEquals('Budi Santoso', $topics[0]['dosen_nama']);
            },
        ],
        [
            'id'       => 'TC-MHS-TPK-005',
            'group'    => 'mahasiswa-topik',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Mengambil detail topik dosen berdasarkan UUID valid',
            'target'   => 'MahasiswaTopikDosenModel::getTopicDetail()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new MahasiswaTopikDosenModel();
                $topicId = 'bbbbbbb1-bbbb-4bbb-8bbb-bbbbbbbbbb01';
                $taId = '88888888-8888-4888-8888-888888888801';

                $detail = $model->getTopicDetail($topicId, $taId);
                BackendTestCase::assertTrue($detail !== null);
                BackendTestCase::assertEquals('Implementasi Deep Learning untuk Deteksi Kerentanan', $detail['judul']);
                BackendTestCase::assertEquals('Budi Santoso', $detail['nama_lengkap']);
            },
        ],
        [
            'id'       => 'TC-MHS-TPK-006',
            'group'    => 'mahasiswa-topik',
            'category' => 'Negatif',
            'priority' => 'P1',
            'title'    => 'Mengambil detail topik dosen dengan UUID tidak valid menghasilkan null / 404',
            'target'   => 'MahasiswaTopikDosenModel::getTopicDetail(), MahasiswaTopikDosen::detail()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new MahasiswaTopikDosenModel();
                $taId = '88888888-8888-4888-8888-888888888801';

                BackendTestCase::assertEquals(null, $model->getTopicDetail('uuid-salah', $taId));

                BackendTestCase::loginAs('mahasiswa');
                $res = TestRuntime::run(function () {
                    $ctrl = new MahasiswaTopikDosen();
                    $ctrl->detail('uuid-salah');
                });
                BackendTestCase::assertEquals(404, $res->statusCode);
            },
        ],
        [
            'id'       => 'TC-MHS-TPK-007',
            'group'    => 'mahasiswa-topik',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Pemeriksaan status hasSubmitted() untuk mahasiswa',
            'target'   => 'MahasiswaTopikDosenModel::hasSubmitted()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                global $conn;
                $conn->tables['tugas_akhir']['sample-ta-id'] = [
                    'id'           => 'sample-ta-id',
                    'mahasiswa_id' => '55555555-5555-4555-8555-555555555501',
                    'deleted_at'   => null,
                ];
                $model = new MahasiswaTopikDosenModel();

                $mhs1Id = '55555555-5555-4555-8555-555555555501';
                BackendTestCase::assertTrue($model->hasSubmitted($mhs1Id));

                $mhs2Id = '55555555-5555-4555-8555-555555555502';
                BackendTestCase::assertTrue(!$model->hasSubmitted($mhs2Id));
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=mahasiswa-topik';
    require dirname(__DIR__) . '/run.php';
}
