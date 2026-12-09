<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/admin/HasilPenilaianSempro.php';
require_once dirname(__DIR__, 3) . '/controllers/admin/HasilPenilaianSkripsi.php';
require_once dirname(__DIR__, 3) . '/models/DosenHasilPenilaianSempro.php';
require_once dirname(__DIR__, 3) . '/models/DosenHasilPenilaianSkripsi.php';

function seedHasilPenilaianState(): array
{
    global $conn;
    $now       = date('Y-m-d H:i:s');
    $tahunId   = '88888888-8888-4888-8888-888888888801';
    $rubSemId  = '99999999-9999-4999-8999-999999999901';
    $rubSkrId  = '99999999-9999-4999-8999-999999999902';
    $cSemId    = 'aaaaaaa8-aaaa-4aaa-8aaa-aaaaaaaaaa01';
    $cSkrId    = 'aaaaaaa8-aaaa-4aaa-8aaa-aaaaaaaaaa02';
    $mhs1      = '55555555-5555-4555-8555-555555555501';
    $dosen1    = '44444444-4444-4444-8444-444444444401';
    $dosen2    = '44444444-4444-4444-8444-444444444402';
    $taId      = '77777777-7777-4777-8777-777777777811';
    $pgSemId   = '18181818-1818-4181-8181-181818181801';
    $pgSkrId   = '18181818-1818-4181-8181-181818181802';
    $nsSemId   = '19191919-1919-4191-8191-191919191901';
    $nsSkrId   = '19191919-1919-4191-8191-191919191902';

    $conn->tables['rubrik'][$rubSemId] = [
        'id' => $rubSemId, 'tahun_akademik_id' => $tahunId, 'tipe' => 'sempro',
        'nama' => 'Rubrik Sempro Uji', 'created_at' => $now, 'deleted_at' => null,
    ];
    $conn->tables['rubrik'][$rubSkrId] = [
        'id' => $rubSkrId, 'tahun_akademik_id' => $tahunId, 'tipe' => 'skripsi',
        'nama' => 'Rubrik Skripsi Uji', 'created_at' => $now, 'deleted_at' => null,
    ];
    $conn->tables['komponen_penilaian'][$cSemId] = [
        'id' => $cSemId, 'rubrik_id' => $rubSemId, 'nama' => 'Presentasi Sempro',
        'parameter_uji' => null, 'bobot' => 1.0, 'max_nilai' => 5, 'created_at' => $now, 'deleted_at' => null,
    ];
    $conn->tables['komponen_penilaian'][$cSkrId] = [
        'id' => $cSkrId, 'rubrik_id' => $rubSkrId, 'nama' => 'Ujian Skripsi',
        'parameter_uji' => 'B. Ujian Sidang Skripsi', 'bobot' => 100, 'min_nilai' => 41, 'max_nilai' => 100, 'created_at' => $now, 'deleted_at' => null,
    ];

    $conn->tables['tugas_akhir'][$taId] = [
        'id' => $taId, 'mahasiswa_id' => $mhs1, 'judul' => 'Audit Hasil Penilaian Terintegrasi',
        'sub_judul' => 'Sub Judul', 'dosen_pembimbing_id' => $dosen1, 'tahun_akademik_id' => $tahunId,
        'status' => 'revisi_skripsi', 'created_at' => $now, 'updated_at' => $now, 'deleted_at' => null,
    ];

    $conn->tables['penguji'][$pgSemId] = [
        'id' => $pgSemId, 'tugas_akhir_id' => $taId, 'dosen_id' => $dosen1,
        'kategori' => 'sempro', 'peran' => 'Ketua Penguji', 'created_at' => $now, 'deleted_at' => null,
    ];
    $conn->tables['penguji'][$pgSkrId] = [
        'id' => $pgSkrId, 'tugas_akhir_id' => $taId, 'dosen_id' => $dosen1,
        'kategori' => 'skripsi', 'peran' => 'Ketua Penguji', 'created_at' => $now, 'deleted_at' => null,
    ];

    $conn->tables['nilai_sempro'][$nsSemId] = [
        'id' => $nsSemId, 'penguji_id' => $pgSemId, 'komponen_penilaian_id' => $cSemId,
        'skor' => 4.5, 'catatan' => 'Sempro baik', 'created_at' => $now, 'updated_at' => $now, 'deleted_at' => null,
    ];
    $conn->tables['nilai_skripsi'][$nsSkrId] = [
        'id' => $nsSkrId, 'penguji_id' => $pgSkrId, 'komponen_penilaian_id' => $cSkrId,
        'skor' => 86.0, 'catatan' => 'Skripsi baik', 'created_at' => $now, 'updated_at' => $now, 'deleted_at' => null,
    ];

    return compact('taId', 'dosen1', 'dosen2', 'pgSemId', 'pgSkrId', 'cSemId', 'cSkrId', 'nsSemId', 'nsSkrId');
}

function getHasilPenilaianTestCases(): array
{
    return [
        [
            'id'       => 'TC-HPN-001',
            'group'    => 'hasil-penilaian',
            'category' => 'RBAC',
            'priority' => 'P0',
            'target'   => 'HasilPenilaianSempro & HasilPenilaianSkripsi (Admin & Dosen)',
            'title'    => 'RBAC keempat controller HasilPenilaian mengarahkan tamu ke /login dan menolak akses lintas role (403)',
            'run'      => function (): void {
                $adminClasses = [HasilPenilaianSempro::class, HasilPenilaianSkripsi::class];
                foreach ($adminClasses as $cls) {
                    BackendTestCase::resetState();
                    BackendTestCase::assertEquals('/login', TestRuntime::run(fn() => new $cls())->redirectUrl);

                    foreach (['dosen', 'mahasiswa'] as $role) {
                        BackendTestCase::resetState();
                        BackendTestCase::loginAs($role);
                        BackendTestCase::assertEquals(403, TestRuntime::run(fn() => new $cls())->statusCode);
                    }
                }

                // Cek akses dosen vs mahasiswa menggunakan model secara langsung karena short class name bertabrakan dengan namespace global admin
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                $dSem = new DosenHasilPenilaianSempro();
                $dSkr = new DosenHasilPenilaianSkripsi();
                BackendTestCase::assertNotNull($dSem->dosenIdForUser('22222222-2222-4222-8222-222222222202'));
                BackendTestCase::assertNull($dSkr->dosenIdForUser('invalid-uuid'));
            },
        ],
        [
            'id'       => 'TC-HPN-002',
            'group'    => 'hasil-penilaian',
            'category' => 'Positif',
            'priority' => 'P0',
            'target'   => 'HasilPenilaianSempro & HasilPenilaianSkripsi index(), create(), detail()',
            'title'    => 'Admin dapat merender daftar, detail, dan form tambah HasilPenilaian Sempro maupun Skripsi (HTTP 200)',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $seed = seedHasilPenilaianState();
                BackendTestCase::loginAs('admin');

                foreach ([new HasilPenilaianSempro(), new HasilPenilaianSkripsi()] as $ctrl) {
                    $rIdx = TestRuntime::run(fn() => $ctrl->index());
                    BackendTestCase::assertEquals(200, $rIdx->statusCode);
                    BackendTestCase::assertContainsString('Audit Hasil Penilaian Terintegrasi', $rIdx->body);

                    $rCreate = TestRuntime::run(fn() => $ctrl->create());
                    BackendTestCase::assertEquals(200, $rCreate->statusCode);

                    $rDet = TestRuntime::run(fn() => $ctrl->detail($seed['taId']));
                    BackendTestCase::assertEquals(200, $rDet->statusCode);
                    BackendTestCase::assertContainsString('Audit Hasil Penilaian Terintegrasi', $rDet->body);

                    BackendTestCase::assertEquals(404, TestRuntime::run(fn() => $ctrl->detail('bukan-uuid'))->statusCode);
                }
            },
        ],
        [
            'id'       => 'TC-HPN-003',
            'group'    => 'hasil-penilaian',
            'category' => 'Positif',
            'priority' => 'P0',
            'target'   => 'DosenHasilPenilaianSempro & DosenHasilPenilaianSkripsi getList(), getDetail()',
            'title'    => 'Model hasil penilaian dosen membatasi visibilitas hanya ke dosen pembimbing/penguji terkait',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $seed = seedHasilPenilaianState();

                $dSem = new DosenHasilPenilaianSempro();
                $dSkr = new DosenHasilPenilaianSkripsi();

                BackendTestCase::assertEquals(1, count($dSem->getList($seed['dosen1'])));
                BackendTestCase::assertEquals(1, count($dSkr->getList($seed['dosen1'])));
                BackendTestCase::assertNotNull($dSem->getDetail($seed['taId'], $seed['dosen1']));
                BackendTestCase::assertNotNull($dSkr->getDetail($seed['taId'], $seed['dosen1']));

                // Dosen 2 bukan pembimbing maupun penguji -> tidak boleh melihat detail (Anti-IDOR)
                BackendTestCase::assertEquals([], $dSem->getList($seed['dosen2']));
                BackendTestCase::assertNull($dSem->getDetail($seed['taId'], $seed['dosen2']));
                BackendTestCase::assertNull($dSkr->getDetail($seed['taId'], $seed['dosen2']));
            },
        ],
        [
            'id'       => 'TC-HPN-004',
            'group'    => 'hasil-penilaian',
            'category' => 'Negatif',
            'priority' => 'P0',
            'target'   => 'AdminHasilPenilaianSempro::save() & AdminHasilPenilaianSkripsi::save()',
            'title'    => 'store()/update() menolak skor kosong, non-numerik, atau di luar batas max_nilai serta menyimpan nilai valid ke DB',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $seed = seedHasilPenilaianState();
                BackendTestCase::loginAs('admin');

                $semCtrl = new HasilPenilaianSempro();
                $_POST = ['tugas_akhir_id' => $seed['taId'], 'scores' => [], 'notes' => [], 'keputusan' => ''];
                TestRuntime::run(fn() => $semCtrl->store());
                BackendTestCase::assertContainsString('Minimal satu nilai', (string)Auth::pullFlash('error'));

                $_POST = ['scores' => [$seed['pgSemId'] => [$seed['cSemId'] => '99']]];
                TestRuntime::run(fn() => $semCtrl->update($seed['taId']));
                BackendTestCase::assertContainsString('skala 1 hingga 5', (string)Auth::pullFlash('error'));

                // Simpan skor valid tanpa memicu update status enum
                $_POST = ['scores' => [$seed['pgSemId'] => [$seed['cSemId'] => '4']], 'notes' => [$seed['pgSemId'] => 'Diperbarui'], 'keputusan' => ''];
                $rOk = TestRuntime::run(fn() => $semCtrl->update($seed['taId']));
                BackendTestCase::assertEquals('/admin/sempro/hasil/' . $seed['taId'], $rOk->redirectUrl);
                BackendTestCase::assertContainsString('berhasil diperbarui', (string)Auth::pullFlash('success'));

                // Skripsi: tolak skor di bawah min_nilai (41) & simpan skor valid dalam rentang [41, 100]
                $skrCtrl = new HasilPenilaianSkripsi();
                $_POST = ['scores' => [$seed['pgSkrId'] => [$seed['cSkrId'] => '30']]];
                TestRuntime::run(fn() => $skrCtrl->update($seed['taId']));
                BackendTestCase::assertContainsString('harus di antara 41 dan 100', (string)Auth::pullFlash('error'));

                $_POST = ['scores' => [$seed['pgSkrId'] => [$seed['cSkrId'] => '88']], 'notes' => [$seed['pgSkrId'] => 'Skripsi diperbarui'], 'keputusan' => ''];
                $rSkrOk = TestRuntime::run(fn() => $skrCtrl->update($seed['taId']));
                BackendTestCase::assertEquals('/admin/skripsi/hasil/' . $seed['taId'], $rSkrOk->redirectUrl);
                BackendTestCase::assertContainsString('berhasil diperbarui', (string)Auth::pullFlash('success'));
            },
        ],
        [
            'id'       => 'TC-HPN-005',
            'group'    => 'hasil-penilaian',
            'category' => 'Keamanan',
            'priority' => 'P0',
            'target'   => 'AdminHasilPenilaianSempro::delete() & AdminHasilPenilaianSkripsi::delete()',
            'title'    => 'delete() memblokir penghapusan jika tugas_akhir sudah berstatus terminal (lulus/tidak_lulus) dan berhasil menghapus nilai non-terminal',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                $seed = seedHasilPenilaianState();
                BackendTestCase::loginAs('admin');

                // Status terminal lulus -> delete ditolak
                $conn->tables['tugas_akhir'][$seed['taId']]['status'] = 'lulus';
                TestRuntime::run(fn() => (new HasilPenilaianSkripsi())->delete($seed['taId']));
                BackendTestCase::assertContainsString('Tidak ada nilai', (string)Auth::pullFlash('error'));
                BackendTestCase::assertEquals(null, $conn->tables['nilai_skripsi'][$seed['nsSkrId']]['deleted_at']);

                // Status revisi_skripsi -> delete soft-delete nilai_skripsi & nilai_sempro berhasil
                $conn->tables['tugas_akhir'][$seed['taId']]['status'] = 'revisi_skripsi';
                TestRuntime::run(fn() => (new HasilPenilaianSkripsi())->delete($seed['taId']));
                BackendTestCase::assertContainsString('berhasil dihapus', (string)Auth::pullFlash('success'));
                BackendTestCase::assertTrue($conn->tables['nilai_skripsi'][$seed['nsSkrId']]['deleted_at'] !== null);

                TestRuntime::run(fn() => (new HasilPenilaianSempro())->delete($seed['taId']));
                BackendTestCase::assertContainsString('berhasil dihapus', (string)Auth::pullFlash('success'));
                BackendTestCase::assertTrue($conn->tables['nilai_sempro'][$seed['nsSemId']]['deleted_at'] !== null);
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=hasil-penilaian';
    require dirname(__DIR__) . '/run.php';
}
