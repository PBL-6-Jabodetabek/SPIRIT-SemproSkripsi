<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/admin/PengajuanJudul.php';
require_once dirname(__DIR__, 3) . '/models/AdminPengajuanJudulModel.php';

function seedAdminJudulState(): void
{
    global $conn;
    $now = date('Y-m-d H:i:s');
    $sampleTaId = '77777777-7777-4777-8777-777777777701';
    $dosen1Id = '44444444-4444-4444-8444-444444444401';
    $mhs1Id = '55555555-5555-4555-8555-555555555501';
    $topikDosenId = 'bbbbbbb1-bbbb-4bbb-8bbb-bbbbbbbbbb01';
    $tahunAkademikId = '88888888-8888-4888-8888-888888888801';

    $conn->tables['tugas_akhir'][$sampleTaId] = [
        'id'                  => $sampleTaId,
        'mahasiswa_id'        => $mhs1Id,
        'topik_dosen_id'      => $topikDosenId,
        'judul'               => 'Sistem Rekomendasi Topik Skripsi Menggunakan Machine Learning',
        'sub_judul'           => 'Studi Kasus Jurusan Teknik Informatika',
        'abstrak'             => 'Abstrak penelitian tugas akhir sistem rekomendasi...',
        'sumber_referensi'    => json_encode(['https://ieeexplore.ieee.org/document/123456']),
        'type'                => 'mandiri',
        'dosen_pembimbing_id' => $dosen1Id,
        'tahun_akademik_id'   => $tahunAkademikId,
        'status'              => 'pengajuan_judul',
        'created_at'          => $now,
        'updated_at'          => null,
        'deleted_at'          => null,
    ];
}

function getAdminPengajuanJudulTestCases(): array
{
    return [
        [
            'id'       => 'TC-ADM-JUD-001',
            'group'    => 'admin-pengajuan-judul',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Admin Pengajuan Judul tanpa login diarahkan ke /login',
            'target'   => 'AdminPengajuanJudul::__construct() [controllers/admin/PengajuanJudul.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $res = TestRuntime::run(function () {
                    new AdminPengajuanJudul();
                });
                BackendTestCase::assertEquals('/login', $res->redirectUrl);
            },
        ],
        [
            'id'       => 'TC-ADM-JUD-002',
            'group'    => 'admin-pengajuan-judul',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Admin Pengajuan Judul oleh role non-admin ditolak dengan HTTP 403',
            'target'   => 'AdminPengajuanJudul::__construct()',
            'run'      => function (): void {
                foreach (['dosen', 'mahasiswa'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);
                    $res = TestRuntime::run(function () {
                        new AdminPengajuanJudul();
                    });
                    BackendTestCase::assertEquals(403, $res->statusCode);
                }
            },
        ],
        [
            'id'       => 'TC-ADM-JUD-003',
            'group'    => 'admin-pengajuan-judul',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Mengambil total count dan daftar paginasi pengajuan judul',
            'target'   => 'AdminPengajuanJudulModel::countAll(), AdminPengajuanJudulModel::getPaginated()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                seedAdminJudulState();
                $model = new AdminPengajuanJudulModel();

                $count = $model->countAll();
                BackendTestCase::assertTrue($count >= 1);

                $list = $model->getPaginated(null, 1, 10);
                BackendTestCase::assertTrue(is_array($list));
                BackendTestCase::assertTrue(count($list) >= 1);
                BackendTestCase::assertEquals('Sistem Rekomendasi Topik Skripsi Menggunakan Machine Learning', $list[0]['judul']);
            },
        ],
        [
            'id'       => 'TC-ADM-JUD-004',
            'group'    => 'admin-pengajuan-judul',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Mengambil detail pengajuan judul lengkap berdasarkan UUID valid',
            'target'   => 'AdminPengajuanJudulModel::getById()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                seedAdminJudulState();
                $model = new AdminPengajuanJudulModel();
                $taId = '77777777-7777-4777-8777-777777777701';

                $detail = $model->getById($taId);
                BackendTestCase::assertTrue($detail !== null);
                BackendTestCase::assertEquals('Sistem Rekomendasi Topik Skripsi Menggunakan Machine Learning', $detail['judul']);
                BackendTestCase::assertEquals('mandiri', $detail['type']);
                BackendTestCase::assertEquals('Ahmad Fauzi', $detail['mahasiswa_nama']);
            },
        ],
        [
            'id'       => 'TC-ADM-JUD-005',
            'group'    => 'admin-pengajuan-judul',
            'category' => 'Negatif',
            'priority' => 'P1',
            'title'    => 'Mengambil detail pengajuan judul dengan UUID tidak valid menghasilkan null / 404',
            'target'   => 'AdminPengajuanJudulModel::getById(), AdminPengajuanJudul::detail()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new AdminPengajuanJudulModel();
                BackendTestCase::assertEquals(null, $model->getById('uuid-tidak-valid'));

                BackendTestCase::loginAs('admin');
                $res = TestRuntime::run(function () {
                    $ctrl = new AdminPengajuanJudul();
                    $ctrl->detail('uuid-tidak-valid');
                });
                BackendTestCase::assertEquals(404, $res->statusCode);
            },
        ],
        [
            'id'       => 'TC-ADM-JUD-006',
            'group'    => 'admin-pengajuan-judul',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Admin menambahkan pengajuan judul baru ke database',
            'target'   => 'AdminPengajuanJudulModel::create(), AdminPengajuanJudul::store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $model = new AdminPengajuanJudulModel();

                $newId = $model->create([
                    'mahasiswa_id'         => '55555555-5555-4555-8555-555555555502',
                    'topik_dosen_id'       => null,
                    'judul'                => 'Analisis Sentimen Opini Publik Menggunakan BERT',
                    'sub_judul'            => 'Studi Kasus Media Sosial Twitter',
                    'abstrak'              => 'Abstrak riset analisis sentimen berbasis transformer...',
                    'type'                 => 'mandiri',
                    'dosen_pembimbing_id'  => '44444444-4444-4444-8444-444444444402',
                    'tahun_akademik_id'    => '88888888-8888-4888-8888-888888888801',
                    'status'               => 'pengajuan_judul',
                    'sumber_referensi'     => json_encode(['https://aclanthology.org/paper123']),
                ]);

                BackendTestCase::assertTrue(!empty($newId));
                $detail = $model->getById($newId);
                BackendTestCase::assertTrue($detail !== null);
                BackendTestCase::assertEquals('Analisis Sentimen Opini Publik Menggunakan BERT', $detail['judul']);
            },
        ],
        [
            'id'       => 'TC-ADM-JUD-007',
            'group'    => 'admin-pengajuan-judul',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Validasi store() menolak jika field wajib kosong (mahasiswa, judul, tipe, tahun akademik)',
            'target'   => 'AdminPengajuanJudul::store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $_POST = [
                    'mahasiswa_id'      => '',
                    'judul'             => '',
                    'type'              => '',
                    'tahun_akademik_id' => '',
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new AdminPengajuanJudul();
                    $ctrl->store();
                });

                BackendTestCase::assertEquals('/admin/pengajuan-judul/create', $res->redirectUrl);
                $errorsJson = Auth::pullFlash('errors');
                $errors = $errorsJson ? json_decode((string)$errorsJson, true) : [];
                BackendTestCase::assertTrue(count($errors) >= 3);
            },
        ],
        [
            'id'       => 'TC-ADM-JUD-008',
            'group'    => 'admin-pengajuan-judul',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Admin memperbarui data pengajuan judul',
            'target'   => 'AdminPengajuanJudulModel::update()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                seedAdminJudulState();
                $model = new AdminPengajuanJudulModel();
                $taId = '77777777-7777-4777-8777-777777777701';

                $ok = $model->update($taId, [
                    'mahasiswa_id'         => '55555555-5555-4555-8555-555555555501',
                    'topik_dosen_id'       => null,
                    'judul'                => 'Sistem Rekomendasi Topik Skripsi Menggunakan Machine Learning (Revisi Admin)',
                    'sub_judul'            => 'Studi Kasus Jurusan Teknik Informatika PNJ',
                    'abstrak'              => 'Abstrak hasil revisi oleh administrator...',
                    'type'                 => 'mandiri',
                    'dosen_pembimbing_id'  => '44444444-4444-4444-8444-444444444401',
                    'tahun_akademik_id'    => '88888888-8888-4888-8888-888888888801',
                    'status'               => 'bimbingan_proposal',
                    'sumber_referensi'     => json_encode(['https://ieeexplore.ieee.org/document/123456']),
                ]);

                BackendTestCase::assertTrue($ok);
                $detail = $model->getById($taId);
                BackendTestCase::assertEquals('Sistem Rekomendasi Topik Skripsi Menggunakan Machine Learning (Revisi Admin)', $detail['judul']);
            },
        ],
        [
            'id'       => 'TC-ADM-JUD-009',
            'group'    => 'admin-pengajuan-judul',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Admin melakukan soft delete pengajuan judul',
            'target'   => 'AdminPengajuanJudulModel::delete()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                seedAdminJudulState();
                $model = new AdminPengajuanJudulModel();
                $taId = '77777777-7777-4777-8777-777777777701';

                $ok = $model->delete($taId);
                BackendTestCase::assertTrue($ok);
                BackendTestCase::assertEquals(null, $model->getById($taId));
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=admin-pengajuan-judul';
    require dirname(__DIR__) . '/run.php';
}
