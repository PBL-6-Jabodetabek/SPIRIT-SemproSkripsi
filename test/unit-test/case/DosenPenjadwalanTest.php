<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/dosen/Penjadwalan.php';
require_once dirname(__DIR__, 3) . '/models/DosenPenjadwalanModel.php';

function seedDosenPenjadwalanState(): void
{
    global $conn;
    $now = date('Y-m-d H:i:s');
    $sampleTaId = '77777777-7777-4777-8777-777777777701';
    $dosen1Id = '44444444-4444-4444-8444-444444444401';
    $dosenPengujiId = '44444444-4444-4444-8444-444444444402';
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

    $conn->tables['penguji']['pg-001'] = [
        'id'             => 'pg-001',
        'tugas_akhir_id' => $sampleTaId,
        'dosen_id'       => $dosenPengujiId,
        'kategori'       => 'sempro',
        'peran'          => 'penguji_1',
        'deleted_at'     => null,
    ];
}

function getDosenPenjadwalanTestCases(): array
{
    return [
        [
            'id'       => 'TC-DSN-JDW-001',
            'group'    => 'dosen-penjadwalan',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Dosen Penjadwalan tanpa login diarahkan ke /login',
            'target'   => 'DosenPenjadwalan::__construct() [controllers/dosen/Penjadwalan.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $res = TestRuntime::run(function () {
                    new DosenPenjadwalan();
                });
                BackendTestCase::assertEquals('/login', $res->redirectUrl);
            },
        ],
        [
            'id'       => 'TC-DSN-JDW-002',
            'group'    => 'dosen-penjadwalan',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Dosen Penjadwalan oleh role non-dosen ditolak dengan HTTP 403',
            'target'   => 'DosenPenjadwalan::__construct()',
            'run'      => function (): void {
                foreach (['admin', 'mahasiswa'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);
                    $res = TestRuntime::run(function () {
                        new DosenPenjadwalan();
                    });
                    BackendTestCase::assertEquals(403, $res->statusCode);
                }
            },
        ],
        [
            'id'       => 'TC-DSN-JDW-003',
            'group'    => 'dosen-penjadwalan',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Dosen mengambil jadwal sidang di mana dirinya ditugaskan sebagai penguji aktif',
            'target'   => 'DosenPenjadwalanModel::getSchedulesForExaminer()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                seedDosenPenjadwalanState();
                $model = new DosenPenjadwalanModel();

                $dosenPengujiId = '44444444-4444-4444-8444-444444444402';
                $schedules = $model->getSchedulesForExaminer($dosenPengujiId);

                BackendTestCase::assertTrue(count($schedules) >= 1);
                BackendTestCase::assertEquals('Rancang Bangun Sistem Informasi Seminar dan Sidang', $schedules[0]['judul']);
                BackendTestCase::assertEquals('Seminar Proposal', $schedules[0]['tipe_label']);
                BackendTestCase::assertEquals('penguji_1', $schedules[0]['peran_penguji']);
            },
        ],
        [
            'id'       => 'TC-DSN-JDW-004',
            'group'    => 'dosen-penjadwalan',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'DosenIdForUser() mengembalikan ID dosen yang cocok berdasarkan user_id aktif',
            'target'   => 'DosenPenjadwalanModel::dosenIdForUser()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new DosenPenjadwalanModel();

                $dosenUserId = '22222222-2222-4222-8222-222222222202';
                $dosenId = $model->dosenIdForUser($dosenUserId);
                BackendTestCase::assertNotNull($dosenId);
                BackendTestCase::assertEquals('44444444-4444-4444-8444-444444444401', $dosenId);
            },
        ],
    ];
}
