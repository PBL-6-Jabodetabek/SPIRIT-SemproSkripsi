<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/dosen/MahasiswaBimbingan.php';
require_once dirname(__DIR__, 3) . '/models/DosenMahasiswaBimbinganModel.php';

function seedDosenMahasiswaBimbinganState(): array
{
    global $conn;
    $now     = date('Y-m-d H:i:s');
    $tahunId = '88888888-8888-4888-8888-888888888801';
    $dosen1  = '44444444-4444-4444-8444-444444444401';
    $dosen2  = '44444444-4444-4444-8444-444444444402';
    $mhs1    = '55555555-5555-4555-8555-555555555501';
    $mhs2    = '55555555-5555-4555-8555-555555555502';
    $ta1     = '77777777-7777-4777-8777-777777777721';
    $ta2     = '77777777-7777-4777-8777-777777777722';

    // Isolasi: buang data tugas_akhir/bimbingan default harness agar hitungan deterministik
    $conn->tables['tugas_akhir'] = [];
    $conn->tables['bimbingan']   = [];

    $conn->tables['tugas_akhir'][$ta1] = [
        'id'                  => $ta1,
        'mahasiswa_id'        => $mhs1,
        'judul'               => 'Sistem Deteksi Intrusi Berbasis CNN',
        'sub_judul'           => 'Studi Kasus Kampus',
        'type'                => 'mandiri',
        'dosen_pembimbing_id' => $dosen1,
        'tahun_akademik_id'   => $tahunId,
        'status'              => 'bimbingan_skripsi',
        'created_at'          => $now,
        'updated_at'          => $now,
        'deleted_at'          => null,
    ];
    // Milik dosen lain (isolasi data)
    $conn->tables['tugas_akhir'][$ta2] = [
        'id'                  => $ta2,
        'mahasiswa_id'        => $mhs2,
        'judul'               => 'Aplikasi Milik Dosen Lain',
        'sub_judul'           => '-',
        'type'                => 'topik',
        'dosen_pembimbing_id' => $dosen2,
        'tahun_akademik_id'   => $tahunId,
        'status'              => 'bimbingan_proposal',
        'created_at'          => $now,
        'updated_at'          => $now,
        'deleted_at'          => null,
    ];

    for ($i = 1; $i <= 3; $i++) {
        $conn->tables['bimbingan']["dmb-sem-$i"] = [
            'id' => "dmb-sem-$i", 'tugas_akhir_id' => $ta1, 'tipe' => 'sempro',
            'status' => 'diterima', 'deleted_at' => null, 'created_at' => $now,
        ];
    }
    for ($i = 1; $i <= 6; $i++) {
        $conn->tables['bimbingan']["dmb-skr-$i"] = [
            'id' => "dmb-skr-$i", 'tugas_akhir_id' => $ta1, 'tipe' => 'skripsi',
            'status' => 'diterima', 'deleted_at' => null, 'created_at' => $now,
        ];
    }

    return compact('dosen1', 'dosen2', 'mhs1', 'mhs2', 'ta1', 'ta2');
}

function getDosenMahasiswaBimbinganTestCases(): array
{
    return [
        [
            'id'       => 'TC-DMB-001',
            'group'    => 'dosen-mahasiswa-bimbingan',
            'category' => 'RBAC',
            'priority' => 'P0',
            'target'   => 'MahasiswaBimbingan (controllers/dosen/MahasiswaBimbingan.php)',
            'title'    => 'RBAC Dosen Mahasiswa Bimbingan menolak tamu, role admin/mahasiswa, serta akun dosen tanpa profil dosen',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::assertEquals('/login', TestRuntime::run(fn() => new MahasiswaBimbingan())->redirectUrl);

                foreach (['admin', 'mahasiswa'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);
                    BackendTestCase::assertEquals(403, TestRuntime::run(fn() => new MahasiswaBimbingan())->statusCode);
                }

                BackendTestCase::resetState();
                Auth::login([
                    'id'    => '22222222-2222-4222-8222-222222222208',
                    'email' => 'unlinked.dosen@spirit.ac.id',
                    'role'  => 'dosen',
                ]);
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => (new MahasiswaBimbingan())->index())->statusCode);
            },
        ],
        [
            'id'       => 'TC-DMB-002',
            'group'    => 'dosen-mahasiswa-bimbingan',
            'category' => 'Positif',
            'priority' => 'P0',
            'target'   => 'DosenMahasiswaBimbinganModel::getStudentsByDosen() & MahasiswaBimbingan::index()',
            'title'    => 'Hanya menampilkan mahasiswa bimbingan milik dosen login beserta progres sesi sempro/skripsi dan menolak data dosen lain',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $seed = seedDosenMahasiswaBimbinganState();
                BackendTestCase::loginAs('dosen');

                $model = new DosenMahasiswaBimbinganModel();
                $rows  = $model->getStudentsByDosen($seed['dosen1']);
                BackendTestCase::assertEquals(1, count($rows));
                BackendTestCase::assertEquals(3, (int)$rows[0]['sempro_bimbingan_count']);
                BackendTestCase::assertEquals(6, (int)$rows[0]['skripsi_bimbingan_count']);

                $res = TestRuntime::run(fn() => (new MahasiswaBimbingan())->index());
                BackendTestCase::assertEquals(200, $res->statusCode);
                BackendTestCase::assertContainsString('Sistem Deteksi Intrusi Berbasis CNN', $res->body);
                BackendTestCase::assertFalse(str_contains($res->body, 'Aplikasi Milik Dosen Lain'));
            },
        ],
        [
            'id'       => 'TC-DMB-003',
            'group'    => 'dosen-mahasiswa-bimbingan',
            'category' => 'Boundary',
            'priority' => 'P1',
            'target'   => 'MahasiswaBimbingan::index() (Allowlist Filter Status & Pencarian)',
            'title'    => 'Filter status menggunakan allowlist ketat sehingga nilai status ilegal diabaikan tanpa SQL error',
            'run'      => function (): void {
                BackendTestCase::resetState();
                seedDosenMahasiswaBimbinganState();
                BackendTestCase::loginAs('dosen');

                // Status ilegal diabaikan -> tetap mengembalikan 200 dan daftar lengkap
                $_GET = ['status' => "invalid' OR 1=1--", 'q' => 'CNN'];
                $resOk = TestRuntime::run(fn() => (new MahasiswaBimbingan())->index());
                BackendTestCase::assertEquals(200, $resOk->statusCode);
                BackendTestCase::assertContainsString('Sistem Deteksi Intrusi Berbasis CNN', $resOk->body);

                // Status allowlist tidak cocok -> daftar kosong namun tetap 200
                $_GET = ['status' => 'lulus', 'q' => ''];
                $resEmpty = TestRuntime::run(fn() => (new MahasiswaBimbingan())->index());
                BackendTestCase::assertEquals(200, $resEmpty->statusCode);
                BackendTestCase::assertFalse(str_contains($resEmpty->body, 'Sistem Deteksi Intrusi Berbasis CNN'));
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=dosen-mahasiswa-bimbingan';
    require dirname(__DIR__) . '/run.php';
}
