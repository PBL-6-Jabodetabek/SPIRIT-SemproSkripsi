<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/dosen/PenjadwalanSempro.php';
require_once dirname(__DIR__, 3) . '/controllers/dosen/PenjadwalanSkripsi.php';
require_once dirname(__DIR__, 3) . '/models/DosenPenjadwalanSemproModel.php';
require_once dirname(__DIR__, 3) . '/models/DosenPenjadwalanSkripsiModel.php';
require_once dirname(__DIR__, 3) . '/models/DosenPenilaianSemproModel.php';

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
        [
            'id'       => 'TC-DSN-JDW-005',
            'group'    => 'dosen-penjadwalan',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Status sesi penilaian (belum_dimulai/berlangsung/ditutup) serta hak Ketua Penguji (is_chair, time_reached, can_start) terhitung akurat',
            'target'   => 'DosenPenjadwalanSemproModel::getSchedulesForExaminer(), DosenPenjadwalanSkripsiModel::getSchedulesForExaminer()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                seedDosenPenjadwalanState();

                $dosenPengujiId = '44444444-4444-4444-8444-444444444402';
                $jadwalId       = '99999999-9999-4999-8999-999999999901';
                $taId           = '77777777-7777-4777-8777-777777777701';

                // 1. Ketua penguji, jadwal sudah melewati waktu mulai -> belum_dimulai & can_start = true
                $GLOBALS['conn']->tables['penguji']['pg-001']['peran'] = 'ketua';
                $GLOBALS['conn']->tables['jadwal'][$jadwalId]['tanggal'] = '2025-01-01';
                $GLOBALS['conn']->tables['jadwal'][$jadwalId]['waktu_mulai'] = '08:00';

                $rows1 = (new DosenPenjadwalanSemproModel())->getSchedulesForExaminer($dosenPengujiId);
                BackendTestCase::assertEquals(1, count($rows1));
                BackendTestCase::assertTrue($rows1[0]['is_chair']);
                BackendTestCase::assertTrue($rows1[0]['time_reached']);
                BackendTestCase::assertEquals('belum_dimulai', $rows1[0]['session_status']);
                BackendTestCase::assertTrue($rows1[0]['can_start']);

                // 2. Sesi sudah dimulai -> berlangsung & can_start = false
                $GLOBALS['conn']->tables['log_tugas_akhir']['log-start-001'] = [
                    'id'             => 'log-start-001',
                    'tugas_akhir_id' => $taId,
                    'user_id'        => '22222222-2222-4222-8222-222222222202',
                    'tipe'           => 'sempro',
                    'aktivitas'      => DosenPenilaianSemproModel::EVENT_SESSION_STARTED,
                    'status_lama'    => 'seminar_proposal',
                    'status_baru'    => 'seminar_proposal',
                    'keterangan'     => json_encode(['jadwal_id' => $jadwalId]),
                    'created_at'     => '2025-01-01 08:05:00',
                ];
                $rows2 = (new DosenPenjadwalanSemproModel())->getSchedulesForExaminer($dosenPengujiId);
                BackendTestCase::assertEquals('berlangsung', $rows2[0]['session_status']);
                BackendTestCase::assertFalse($rows2[0]['can_start']);

                // 3. Sesi ditutup dan jadwal dinonaktifkan -> tetap muncul dengan session_status = ditutup
                $GLOBALS['conn']->tables['jadwal'][$jadwalId]['status'] = false;
                $GLOBALS['conn']->tables['log_tugas_akhir']['log-close-001'] = [
                    'id'             => 'log-close-001',
                    'tugas_akhir_id' => $taId,
                    'user_id'        => '22222222-2222-4222-8222-222222222202',
                    'tipe'           => 'sempro',
                    'aktivitas'      => DosenPenilaianSemproModel::EVENT_RESULT_ACCEPTED,
                    'status_lama'    => 'seminar_proposal',
                    'status_baru'    => 'revisi_sempro',
                    'keterangan'     => json_encode(['jadwal_id' => $jadwalId]),
                    'created_at'     => '2025-01-01 09:30:00',
                ];
                $rows3 = (new DosenPenjadwalanSemproModel())->getSchedulesForExaminer($dosenPengujiId);
                BackendTestCase::assertEquals(1, count($rows3));
                BackendTestCase::assertEquals('ditutup', $rows3[0]['session_status']);
                BackendTestCase::assertFalse($rows3[0]['can_start']);

                // 4. Anggota penguji pada Skripsi -> is_chair = false, can_start = false
                $skripsiJadwalId = '99999999-9999-4999-8999-999999999902';
                $GLOBALS['conn']->tables['jadwal'][$skripsiJadwalId] = [
                    'id'                => $skripsiJadwalId,
                    'tugas_akhir_id'    => $taId,
                    'lokasi_id'         => 1,
                    'status'            => true,
                    'type'              => 'skripsi',
                    'tahun_akademik_id' => '88888888-8888-4888-8888-888888888801',
                    'tanggal'           => '2025-01-01',
                    'waktu_mulai'       => '08:00',
                    'waktu_selesai'     => '10:00',
                    'created_at'        => '2025-01-01 07:00:00',
                    'updated_at'        => null,
                    'deleted_at'        => null,
                ];
                $GLOBALS['conn']->tables['penguji']['pg-skr-001'] = [
                    'id'             => 'pg-skr-001',
                    'tugas_akhir_id' => $taId,
                    'dosen_id'       => $dosenPengujiId,
                    'kategori'       => 'skripsi',
                    'peran'          => 'anggota',
                    'deleted_at'     => null,
                ];
                $rowsSkripsi = (new DosenPenjadwalanSkripsiModel())->getSchedulesForExaminer($dosenPengujiId);
                BackendTestCase::assertEquals(1, count($rowsSkripsi));
                BackendTestCase::assertFalse($rowsSkripsi[0]['is_chair']);
                BackendTestCase::assertEquals('Anggota Penguji', $rowsSkripsi[0]['peran_label']);
                BackendTestCase::assertEquals('belum_dimulai', $rowsSkripsi[0]['session_status']);
                BackendTestCase::assertFalse($rowsSkripsi[0]['can_start']);
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=dosen-penjadwalan';
    require dirname(__DIR__) . '/run.php';
}
