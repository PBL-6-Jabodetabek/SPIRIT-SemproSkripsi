<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/mahasiswa/Penjadwalan.php';
require_once dirname(__DIR__, 3) . '/models/MahasiswaPenjadwalanModel.php';

function seedMahasiswaPenjadwalanState(): void
{
    global $conn;
    $now = date('Y-m-d H:i:s');
    $sampleTaId = '77777777-7777-4777-8777-777777777701';
    $dosen1Id = '44444444-4444-4444-8444-444444444401';
    $mhs1Id = '55555555-5555-4555-8555-555555555501';
    $tahunAkademikId = '88888888-8888-4888-8888-888888888801';
    $sampleJadwalId = '99999999-9999-4999-8999-999999999901';

    $conn->tables['tugas_akhir'][$sampleTaId] = [
        'id'                  => $sampleTaId,
        'mahasiswa_id'        => $mhs1Id,
        'topik_dosen_id'      => null,
        'judul'               => 'Rancang Bangun Sistem Informasi Seminar dan Sidang',
        'sub_judul'           => 'Studi Kasus Jurusan Teknik Informatika',
        'abstrak'             => 'Abstrak...',
        'sumber_referensi'    => '[]',
        'type'                => 'mandiri',
        'dosen_pembimbing_id' => $dosen1Id,
        'tahun_akademik_id'   => $tahunAkademikId,
        'status'              => 'seminar_proposal',
        'created_at'          => $now,
        'updated_at'          => null,
        'deleted_at'          => null,
    ];

    $conn->tables['jadwal'][$sampleJadwalId] = [
        'id'                => $sampleJadwalId,
        'tugas_akhir_id'    => $sampleTaId,
        'lokasi_id'         => 1,
        'status'            => true,
        'type'              => 'sempro',
        'tahun_akademik_id' => $tahunAkademikId,
        'tanggal'           => '2026-11-25',
        'waktu_mulai'       => '08:30:00',
        'waktu_selesai'     => '10:00:00',
        'created_at'        => $now,
        'updated_at'        => null,
        'deleted_at'        => null,
    ];
}

function getMahasiswaPenjadwalanTestCases(): array
{
    return [
        [
            'id'       => 'TC-MHS-JDW-001',
            'group'    => 'mahasiswa-penjadwalan',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Mahasiswa Penjadwalan tanpa login diarahkan ke /login',
            'target'   => 'MahasiswaPenjadwalan::__construct() [controllers/mahasiswa/Penjadwalan.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $res = TestRuntime::run(function () {
                    new MahasiswaPenjadwalan();
                });
                BackendTestCase::assertEquals('/login', $res->redirectUrl);
            },
        ],
        [
            'id'       => 'TC-MHS-JDW-002',
            'group'    => 'mahasiswa-penjadwalan',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Mahasiswa Penjadwalan oleh role non-mahasiswa ditolak dengan HTTP 403',
            'target'   => 'MahasiswaPenjadwalan::__construct()',
            'run'      => function (): void {
                foreach (['admin', 'dosen'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);
                    $res = TestRuntime::run(function () {
                        new MahasiswaPenjadwalan();
                    });
                    BackendTestCase::assertEquals(403, $res->statusCode);
                }
            },
        ],
        [
            'id'       => 'TC-MHS-JDW-003',
            'group'    => 'mahasiswa-penjadwalan',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Mahasiswa mengambil data profil mahasiswa berdasarkan user_id aktif',
            'target'   => 'MahasiswaPenjadwalanModel::getMahasiswaByUserId()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new MahasiswaPenjadwalanModel();

                $mhsUserId = '22222222-2222-4222-8222-222222222204';
                $student = $model->getMahasiswaByUserId($mhsUserId);

                BackendTestCase::assertNotNull($student);
                BackendTestCase::assertEquals('Ahmad Fauzi', $student['nama_lengkap']);
                BackendTestCase::assertEquals('2207411001', $student['nim']);
            },
        ],
        [
            'id'       => 'TC-MHS-JDW-004',
            'group'    => 'mahasiswa-penjadwalan',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Mahasiswa mengambil jadwal sidang sempro/skripsi miliknya',
            'target'   => 'MahasiswaPenjadwalanModel::getSchedulesForStudent()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                seedMahasiswaPenjadwalanState();
                $model = new MahasiswaPenjadwalanModel();

                $mhs1Id = '55555555-5555-4555-8555-555555555501';
                $schedules = $model->getSchedulesForStudent($mhs1Id);

                BackendTestCase::assertTrue(count($schedules) >= 1);
                BackendTestCase::assertEquals('Rancang Bangun Sistem Informasi Seminar dan Sidang', $schedules[0]['judul']);
                BackendTestCase::assertEquals('sempro', $schedules[0]['type']);
            },
        ],
    ];
}
