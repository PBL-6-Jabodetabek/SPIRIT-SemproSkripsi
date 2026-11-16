<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/dosen/PenjadwalanSempro.php';
require_once dirname(__DIR__, 3) . '/controllers/dosen/PenjadwalanSkripsi.php';
require_once dirname(__DIR__, 3) . '/models/DosenPenjadwalanSemproModel.php';
require_once dirname(__DIR__, 3) . '/models/DosenPenjadwalanSkripsiModel.php';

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
            'title'    => 'Akses modul Dosen Penjadwalan Sempro & Skripsi tanpa login diarahkan ke /login',
            'target'   => 'DosenPenjadwalanSempro::__construct(), DosenPenjadwalanSkripsi::__construct()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $resSempro = TestRuntime::run(fn () => new DosenPenjadwalanSempro());
                BackendTestCase::assertEquals('/login', $resSempro->redirectUrl);

                $resSkripsi = TestRuntime::run(fn () => new DosenPenjadwalanSkripsi());
                BackendTestCase::assertEquals('/login', $resSkripsi->redirectUrl);
            },
        ],
        [
            'id'       => 'TC-DSN-JDW-002',
            'group'    => 'dosen-penjadwalan',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Dosen Penjadwalan Sempro & Skripsi oleh role non-dosen ditolak HTTP 403',
            'target'   => 'DosenPenjadwalanSempro::__construct(), DosenPenjadwalanSkripsi::__construct()',
            'run'      => function (): void {
                foreach (['admin', 'mahasiswa'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);
                    $resSempro = TestRuntime::run(fn () => new DosenPenjadwalanSempro());
                    BackendTestCase::assertEquals(403, $resSempro->statusCode);

                    $resSkripsi = TestRuntime::run(fn () => new DosenPenjadwalanSkripsi());
                    BackendTestCase::assertEquals(403, $resSkripsi->statusCode);
                }
            },
        ],
        [
            'id'       => 'TC-DSN-JDW-003',
            'group'    => 'dosen-penjadwalan',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Dosen mengambil jadwal sidang Sempro vs Skripsi di mana dirinya penguji aktif',
            'target'   => 'DosenPenjadwalanSemproModel::getSchedulesForExaminer(), DosenPenjadwalanSkripsiModel::getSchedulesForExaminer()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                seedDosenPenjadwalanState();

                $dosenPengujiId = '44444444-4444-4444-8444-444444444402';
                $semproSchedules = (new DosenPenjadwalanSemproModel())->getSchedulesForExaminer($dosenPengujiId);

                BackendTestCase::assertTrue(count($semproSchedules) >= 1);
                BackendTestCase::assertEquals('Rancang Bangun Sistem Informasi Seminar dan Sidang', $semproSchedules[0]['judul']);
                BackendTestCase::assertEquals('Seminar Proposal', $semproSchedules[0]['tipe_label']);
                BackendTestCase::assertEquals('penguji_1', $semproSchedules[0]['peran_penguji']);

                $skripsiSchedules = (new DosenPenjadwalanSkripsiModel())->getSchedulesForExaminer($dosenPengujiId);
                BackendTestCase::assertEquals(0, count($skripsiSchedules));
            },
        ],
        [
            'id'       => 'TC-DSN-JDW-004',
            'group'    => 'dosen-penjadwalan',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'dosenIdForUser() mengembalikan ID dosen yang cocok berdasarkan user_id aktif',
            'target'   => 'DosenPenjadwalanModel::dosenIdForUser()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new DosenPenjadwalanSemproModel();

                $dosenUserId = '22222222-2222-4222-8222-222222222202';
                $dosenId = $model->dosenIdForUser($dosenUserId);
                BackendTestCase::assertNotNull($dosenId);
                BackendTestCase::assertEquals('44444444-4444-4444-8444-444444444401', $dosenId);
            },
        ],
    ];
}

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    require_once dirname(__DIR__) . '/run.php';
}
