<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/models/LogTugasAkhirModel.php';

function getLogTugasAkhirTestCases(): array
{
    return [
        [
            'id'       => 'TC-LTA-001',
            'group'    => 'log-tugas-akhir',
            'category' => 'Positif',
            'priority' => 'P0',
            'target'   => 'LogTugasAkhirModel::notify()',
            'title'    => 'notify() mencatat 1 baris umum tanpa penerima dan menduplikasi 1 log per user_id penerima unik',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                $taId    = '77777777-7777-4777-8777-777777777001';
                $actorId = '22222222-2222-4222-8222-222222222201';
                $rcp1    = '22222222-2222-4222-8222-222222222204';
                $rcp2    = '22222222-2222-4222-8222-222222222202';

                $before = count($conn->tables['log_tugas_akhir']);
                LogTugasAkhirModel::notify($conn, $taId, $actorId, 'sempro', 'Uji log umum', 'bimbingan_proposal', 'pengajuan_seminar', []);
                BackendTestCase::assertEquals($before + 1, count($conn->tables['log_tugas_akhir']));

                // Penerima duplikat + UUID tidak valid harus disaring menjadi 2 baris unik
                LogTugasAkhirModel::notify(
                    $conn,
                    $taId,
                    $actorId,
                    'skripsi',
                    'Uji deduplikasi penerima',
                    'bimbingan_skripsi',
                    'sidang_skripsi',
                    [
                        ['user_id' => $rcp1, 'role' => 'mahasiswa', 'url' => '/mahasiswa/skripsi/jadwal'],
                        ['user_id' => $rcp1, 'role' => 'mahasiswa', 'url' => '/duplikat'],
                        ['user_id' => 'bukan-uuid', 'role' => 'dosen', 'url' => '/invalid'],
                        ['user_id' => $rcp2, 'role' => 'dosen', 'url' => '/dosen/skripsi/penjadwalan'],
                    ]
                );
                BackendTestCase::assertEquals($before + 3, count($conn->tables['log_tugas_akhir']));
            },
        ],
        [
            'id'       => 'TC-LTA-002',
            'group'    => 'log-tugas-akhir',
            'category' => 'Boundary',
            'priority' => 'P1',
            'target'   => 'LogTugasAkhirModel::notify()',
            'title'    => 'notify() mengabaikan UUID/pesan kosong secara aman dan menormalkan tipe log ke whitelist',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                $before = count($conn->tables['log_tugas_akhir']);

                LogTugasAkhirModel::notify($conn, 'invalid-ta', '22222222-2222-4222-8222-222222222201', 'sempro', 'Abaikan', 'a', 'b', []);
                LogTugasAkhirModel::notify($conn, '77777777-7777-4777-8777-777777777001', '22222222-2222-4222-8222-222222222201', 'sempro', '   ', 'a', 'b', []);
                BackendTestCase::assertEquals($before, count($conn->tables['log_tugas_akhir']));

                LogTugasAkhirModel::notify($conn, '77777777-7777-4777-8777-777777777001', '22222222-2222-4222-8222-222222222201', 'unknown_type', 'Pesan valid', '', '', []);
                $last = end($conn->tables['log_tugas_akhir']);
                BackendTestCase::assertEquals('lainnya', $last['tipe']);
                BackendTestCase::assertEquals('belum_ada', $last['status_lama']);
            },
        ],
        [
            'id'       => 'TC-LTA-003',
            'group'    => 'log-tugas-akhir',
            'category' => 'Positif',
            'priority' => 'P1',
            'target'   => 'LogTugasAkhirModel::flushPendingEmails()',
            'title'    => 'flushPendingEmails() aman saat dipanggil di luar maupun di dalam transaksi aktif tanpa error',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                $conn->beginTransaction();
                BackendTestCase::assertEquals(0, LogTugasAkhirModel::flushPendingEmails($conn));
                $conn->commit();
                BackendTestCase::assertEquals(0, LogTugasAkhirModel::flushPendingEmails($conn));
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=log-tugas-akhir';
    require dirname(__DIR__) . '/run.php';
}
