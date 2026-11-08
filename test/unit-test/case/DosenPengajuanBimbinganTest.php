<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/dosen/PengajuanBimbingan.php';
require_once dirname(__DIR__, 3) . '/models/DosenPengajuanBimbinganModel.php';
require_once dirname(__DIR__, 3) . '/models/MahasiswaPengajuanJudulModel.php';

function getDosenPengajuanBimbinganTestCases(): array
{
    return [
        [
            'id'       => 'TC-DSN-BIM-001',
            'group'    => 'dosen-bimbingan',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Pengajuan Bimbingan tanpa login diarahkan ke /login',
            'target'   => 'PengajuanBimbingan::__construct() [controllers/dosen/PengajuanBimbingan.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $res = TestRuntime::run(function () {
                    new PengajuanBimbingan();
                });
                BackendTestCase::assertEquals('/login', $res->redirectUrl);
            },
        ],
        [
            'id'       => 'TC-DSN-BIM-002',
            'group'    => 'dosen-bimbingan',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Pengajuan Bimbingan oleh role non-dosen ditolak dengan HTTP 403',
            'target'   => 'PengajuanBimbingan::__construct()',
            'run'      => function (): void {
                foreach (['admin', 'mahasiswa'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);
                    $res = TestRuntime::run(function () {
                        new PengajuanBimbingan();
                    });
                    BackendTestCase::assertEquals(403, $res->statusCode);
                }
            },
        ],
        [
            'id'       => 'TC-DSN-BIM-003',
            'group'    => 'dosen-bimbingan',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Mengambil daftar pengajuan bimbingan yang masuk prioritas antrean dosen',
            'target'   => 'DosenPengajuanBimbinganModel::getAvailableForDosen()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $mhsModel = new MahasiswaPengajuanJudulModel();
                $dosenModel = new DosenPengajuanBimbinganModel();
                $dosen1Id = '44444444-4444-4444-8444-444444444401';
                $mhsId = '55555555-5555-4555-8555-555555555501';

                // Buat pengajuan di mana dosen 1 adalah prioritas urutan 1
                $mhsModel->create([
                    'mahasiswa_id'      => $mhsId,
                    'user_id'           => '22222222-2222-4222-8222-222222222204',
                    'tahun_akademik_id' => '88888888-8888-4888-8888-888888888801',
                    'judul'             => 'Sistem Deteksi Malware Android',
                    'sub_judul'         => '',
                    'abstrak'           => 'Abstrak penelitian malware...',
                    'topik_dosen_id'    => '',
                    'group_id'          => null,
                    'type'              => 'topik_sendiri',
                    'sumber_referensi'  => json_encode(['Jurnal Siber 2026']),
                    'pembimbing_ids'    => [$dosen1Id, '44444444-4444-4444-8444-444444444402'],
                ]);

                $available = $dosenModel->getAvailableForDosen($dosen1Id);
                BackendTestCase::assertTrue(is_array($available));
                BackendTestCase::assertTrue(count($available) >= 1);
                BackendTestCase::assertEquals('Sistem Deteksi Malware Android', $available[0]['judul']);
            },
        ],
        [
            'id'       => 'TC-DSN-BIM-004',
            'group'    => 'dosen-bimbingan',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Mengambil detail pengajuan bimbingan untuk dosen bersangkutan',
            'target'   => 'DosenPengajuanBimbinganModel::getDetailForDosen()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $mhsModel = new MahasiswaPengajuanJudulModel();
                $dosenModel = new DosenPengajuanBimbinganModel();
                $dosen1Id = '44444444-4444-4444-8444-444444444401';
                $mhsId = '55555555-5555-4555-8555-555555555501';

                $taId = $mhsModel->create([
                    'mahasiswa_id'      => $mhsId,
                    'user_id'           => '22222222-2222-4222-8222-222222222204',
                    'tahun_akademik_id' => '88888888-8888-4888-8888-888888888801',
                    'judul'             => 'Sistem Deteksi Malware Android',
                    'sub_judul'         => '',
                    'abstrak'           => 'Abstrak penelitian malware...',
                    'topik_dosen_id'    => '',
                    'group_id'          => null,
                    'type'              => 'topik_sendiri',
                    'sumber_referensi'  => json_encode(['Jurnal Siber 2026']),
                    'pembimbing_ids'    => [$dosen1Id],
                ]);

                $detail = $dosenModel->getDetailForDosen($taId, $dosen1Id);
                BackendTestCase::assertTrue($detail !== null);
                BackendTestCase::assertEquals('Sistem Deteksi Malware Android', $detail['judul']);
                BackendTestCase::assertTrue(isset($detail['pembimbing_diajukan']));
            },
        ],
        [
            'id'       => 'TC-DSN-BIM-005',
            'group'    => 'dosen-bimbingan',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Dosen menerima (accept) pengajuan bimbingan mahasiswa',
            'target'   => 'DosenPengajuanBimbinganModel::accept()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $mhsModel = new MahasiswaPengajuanJudulModel();
                $dosenModel = new DosenPengajuanBimbinganModel();
                $dosen1Id = '44444444-4444-4444-8444-444444444401';
                $mhsId = '55555555-5555-4555-8555-555555555501';

                $taId = $mhsModel->create([
                    'mahasiswa_id'      => $mhsId,
                    'user_id'           => '22222222-2222-4222-8222-222222222204',
                    'tahun_akademik_id' => '88888888-8888-4888-8888-888888888801',
                    'judul'             => 'Judul Bimbingan Diterima',
                    'sub_judul'         => '',
                    'abstrak'           => 'Abstrak...',
                    'topik_dosen_id'    => '',
                    'group_id'          => null,
                    'type'              => 'topik_sendiri',
                    'sumber_referensi'  => json_encode(['Jurnal 2026']),
                    'pembimbing_ids'    => [$dosen1Id, '44444444-4444-4444-8444-444444444402'],
                ]);

                $ok = $dosenModel->accept($taId, $dosen1Id, '22222222-2222-4222-8222-222222222202');
                BackendTestCase::assertTrue($ok);

                // Setelah diterima, status tugas akhir berubah ke bimbingan_proposal
                $submission = $mhsModel->getSubmissionForMahasiswa($mhsId);
                BackendTestCase::assertEquals('bimbingan_proposal', $submission['status']);
            },
        ],
        [
            'id'       => 'TC-DSN-BIM-006',
            'group'    => 'dosen-bimbingan',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Dosen menolak (reject) pengajuan bimbingan dan diteruskan ke prioritas berikutnya',
            'target'   => 'DosenPengajuanBimbinganModel::reject()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $mhsModel = new MahasiswaPengajuanJudulModel();
                $dosenModel = new DosenPengajuanBimbinganModel();
                $dosen1Id = '44444444-4444-4444-8444-444444444401';
                $dosen2Id = '44444444-4444-4444-8444-444444444402';
                $mhsId = '55555555-5555-4555-8555-555555555501';

                $taId = $mhsModel->create([
                    'mahasiswa_id'      => $mhsId,
                    'user_id'           => '22222222-2222-4222-8222-222222222204',
                    'tahun_akademik_id' => '88888888-8888-4888-8888-888888888801',
                    'judul'             => 'Judul Bimbingan Ditolak',
                    'sub_judul'         => '',
                    'abstrak'           => 'Abstrak...',
                    'topik_dosen_id'    => '',
                    'group_id'          => null,
                    'type'              => 'topik_sendiri',
                    'sumber_referensi'  => json_encode(['Jurnal 2026']),
                    'pembimbing_ids'    => [$dosen1Id, $dosen2Id],
                ]);

                // Dosen 1 menolak
                $ok = $dosenModel->reject($taId, $dosen1Id, '22222222-2222-4222-8222-222222222202');
                BackendTestCase::assertTrue($ok);

                // Sekarang pengajuan tersebut harus muncul di antrean dosen 2 (prioritas berikutnya)
                $availableDosen2 = $dosenModel->getAvailableForDosen($dosen2Id);
                BackendTestCase::assertTrue(count($availableDosen2) >= 1);
                BackendTestCase::assertEquals('Judul Bimbingan Ditolak', $availableDosen2[0]['judul']);
            },
        ],
        [
            'id'       => 'TC-DSN-BIM-007',
            'group'    => 'dosen-bimbingan',
            'category' => 'Negatif',
            'priority' => 'P1',
            'title'    => 'Detail pengajuan dengan UUID tidak valid memicu 404',
            'target'   => 'PengajuanBimbingan::detail()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                $res = TestRuntime::run(function () {
                    $ctrl = new PengajuanBimbingan();
                    $ctrl->detail('uuid-palsu');
                });
                BackendTestCase::assertEquals(404, $res->statusCode);
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=dosen-bimbingan';
    require dirname(__DIR__) . '/run.php';
}
