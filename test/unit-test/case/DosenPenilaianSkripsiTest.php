<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/dosen/PenilaianSkripsi.php';
require_once dirname(__DIR__, 3) . '/controllers/mahasiswa/HasilSkripsi.php';
require_once dirname(__DIR__, 3) . '/models/DosenPenilaianSkripsiModel.php';

function seedDosenPenilaianSkripsiState(
    ?string $tanggal = null,
    string $waktuMulai = '07:00',
    bool $withOtherDosenAsExaminer = false
): array {
    global $conn;
    $now       = date('Y-m-d H:i:s');
    $tahunId   = '88888888-8888-4888-8888-888888888801';
    $rubrikId  = '99999999-9999-4999-8999-999999999902';
    $comp1Id   = 'aaaaaaa3-aaaa-4aaa-8aaa-aaaaaaaaaa01';
    $comp2Id   = 'aaaaaaa3-aaaa-4aaa-8aaa-aaaaaaaaaa02';
    $mhs1Id    = '55555555-5555-4555-8555-555555555501';
    $dosen1Id  = '44444444-4444-4444-8444-444444444401';
    $dosen2Id  = '44444444-4444-4444-8444-444444444402';
    $dosen3Id  = '44444444-4444-4444-8444-444444444403';
    $dosen4Id  = '44444444-4444-4444-8444-444444444404';
    $ta1Id     = '77777777-7777-4777-8777-777777777911';
    $jadwalId  = '16161616-1616-4161-8161-161616161601';
    $pgChairId = '17171717-1717-4171-8171-171717171701';
    $pgMemId   = '17171717-1717-4171-8171-171717171702';
    $pgMem3Id  = '17171717-1717-4171-8171-171717171703';
    $pgPembId  = '17171717-1717-4171-8171-171717171704';

    foreach ([$dosen3Id => 'Dr. Andi Wijaya', $dosen4Id => 'Prof. Clara Lestari'] as $dId => $dNama) {
        if (!isset($conn->tables['dosen'][$dId])) {
            $conn->tables['dosen'][$dId] = [
                'id'             => $dId,
                'user_id'        => null,
                'prodi_id'       => '33333333-3333-4333-8333-333333333301',
                'nip'            => '1985' . substr($dId, -4),
                'nidn'           => '0012' . substr($dId, -4),
                'nama_lengkap'   => $dNama,
                'gelar_depan'    => '',
                'gelar_belakang' => 'M.Kom',
                'created_at'     => $now,
                'updated_at'     => $now,
                'deleted_at'     => null,
            ];
        }
    }

    $conn->tables['tahun_akademik'][$tahunId]['min_skripsi'] = 75;

    $conn->tables['komponen_penilaian'][$comp1Id] = [
        'id'            => $comp1Id,
        'rubrik_id'     => $rubrikId,
        'nama'          => 'A1. Presentasi Sidang',
        'parameter_uji' => 'A. Pembimbingan Skripsi (NA)',
        'bobot'         => 40,
        'min_nilai'     => 10,
        'max_nilai'     => '40',
        'created_at'    => $now,
        'updated_at'    => null,
        'deleted_at'    => null,
    ];
    $conn->tables['komponen_penilaian'][$comp2Id] = [
        'id'            => $comp2Id,
        'rubrik_id'     => $rubrikId,
        'nama'          => 'B1. Produk & Naskah Skripsi',
        'parameter_uji' => 'B. Ujian Sidang Skripsi (NB)',
        'bobot'         => 60,
        'min_nilai'     => 15,
        'max_nilai'     => '60',
        'created_at'    => $now,
        'updated_at'    => null,
        'deleted_at'    => null,
    ];

    $conn->tables['tugas_akhir'][$ta1Id] = [
        'id'                  => $ta1Id,
        'mahasiswa_id'        => $mhs1Id,
        'topik_dosen_id'      => null,
        'judul'               => 'Deteksi Serangan DDoS dengan Random Forest',
        'sub_judul'           => 'Studi Kasus Kampus',
        'abstrak'             => 'Abstrak',
        'sumber_referensi'    => '[]',
        'type'                => 'mandiri',
        'dosen_pembimbing_id' => $dosen4Id,
        'tahun_akademik_id'   => $tahunId,
        'status'              => 'sidang_skripsi',
        'draft_proposal'      => null,
        'created_at'          => $now,
        'updated_at'          => $now,
        'deleted_at'          => null,
    ];

    $conn->tables['jadwal'][$jadwalId] = [
        'id'                => $jadwalId,
        'tugas_akhir_id'    => $ta1Id,
        'tahun_akademik_id' => $tahunId,
        'lokasi_id'         => 1,
        'type'              => 'skripsi',
        'tanggal'           => $tanggal ?? date('Y-m-d', strtotime('-1 day')),
        'waktu_mulai'       => $waktuMulai,
        'waktu_selesai'     => '10:00',
        'status'            => true,
        'created_at'        => $now,
        'updated_at'        => $now,
        'deleted_at'        => null,
    ];

    // Jika $withOtherDosenAsExaminer true: dosen 2 = Ketua, dosen 1 = Anggota
    $conn->tables['penguji'][$pgChairId] = [
        'id'             => $pgChairId,
        'tugas_akhir_id' => $ta1Id,
        'dosen_id'       => $withOtherDosenAsExaminer ? $dosen2Id : $dosen1Id,
        'kategori'       => 'skripsi',
        'peran'          => 'Ketua Penguji',
        'created_at'     => $now,
        'deleted_at'     => null,
    ];
    $conn->tables['penguji'][$pgMemId] = [
        'id'             => $pgMemId,
        'tugas_akhir_id' => $ta1Id,
        'dosen_id'       => $withOtherDosenAsExaminer ? $dosen1Id : $dosen2Id,
        'kategori'       => 'skripsi',
        'peran'          => 'Penguji 2',
        'created_at'     => $now,
        'deleted_at'     => null,
    ];
    $conn->tables['penguji'][$pgMem3Id] = [
        'id'             => $pgMem3Id,
        'tugas_akhir_id' => $ta1Id,
        'dosen_id'       => $dosen3Id,
        'kategori'       => 'skripsi',
        'peran'          => 'Penguji 3',
        'created_at'     => $now,
        'deleted_at'     => null,
    ];

    for ($i = 1; $i <= 10; $i++) {
        $bid = sprintf('bbbbbbbb-bbbb-4bbb-8bbb-0000000006%02d', $i);
        $conn->tables['bimbingan'][$bid] = [
            'id'                => $bid,
            'pembimbing_id'     => null,
            'tugas_akhir_id'    => $ta1Id,
            'tahun_akademik_id' => $tahunId,
            'tahapan'           => $i,
            'status'            => 'diterima',
            'tipe'              => 'skripsi',
            'tanggal_bimbingan' => date('Y-m-d', strtotime("-{$i} days")),
            'topik_bimbingan'   => "Bimbingan #{$i}",
            'created_at'        => $now,
            'updated_at'        => $now,
            'deleted_at'        => null,
        ];
    }

    return compact(
        'tahunId', 'rubrikId', 'comp1Id', 'comp2Id', 'mhs1Id',
        'dosen1Id', 'dosen2Id', 'dosen3Id', 'dosen4Id', 'ta1Id', 'jadwalId',
        'pgChairId', 'pgMemId', 'pgMem3Id', 'pgPembId'
    );
}

function seedNonChairSkripsiScores(array $seed, float $s1, float $s2, ?float $pembS1 = null, ?float $pembS2 = null): void
{
    global $conn;
    $futureTs = date('Y-m-d H:i:s', time() + 2);
    $pS1 = $pembS1 ?? $s1;
    $pS2 = $pembS2 ?? $s2;

    if (!isset($conn->tables['penguji'][$seed['pgPembId']])) {
        $conn->tables['penguji'][$seed['pgPembId']] = [
            'id'             => $seed['pgPembId'],
            'tugas_akhir_id' => $seed['ta1Id'],
            'dosen_id'       => $seed['dosen4Id'],
            'kategori'       => 'skripsi',
            'peran'          => 'pembimbing',
            'created_at'     => $futureTs,
            'deleted_at'     => null,
        ];
    }

    $targets = [
        [$seed['pgMemId'], $s1, $s2, 'Catatan Penguji 2'],
        [$seed['pgMem3Id'], $s1, $s2, 'Catatan Penguji 3'],
        [$seed['pgPembId'], $pS1, $pS2, 'Catatan Pembimbing'],
    ];

    foreach ($targets as $idx => [$pgId, $v1, $v2, $note]) {
        $nsId = sprintf('99999999-1111-4111-8111-000000000%03d', $idx + 1);
        $total = round($v1 + $v2, 2);
        $json = json_encode([
            ['nama' => 'A1. Presentasi Sidang', 'skor' => $v1],
            ['nama' => 'B1. Produk & Naskah Skripsi', 'skor' => $v2],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $conn->tables['nilai_skripsi'][$nsId] = [
            'id'                     => $nsId,
            'penguji_id'             => $pgId,
            'komponen_penilaian_id'  => $seed['comp1Id'],
            'catatan'                => $note,
            'komponen_nilai_skripsi' => $json,
            'skor'                   => $total,
            'skor_rata'              => round($total / 4, 2),
            'created_at'             => $futureTs,
            'updated_at'             => $futureTs,
            'deleted_at'             => null,
        ];
    }
}

function getDosenPenilaianSkripsiTestCases(): array
{
    return [
        [
            'id'       => 'TC-DSN-PNSK-001',
            'group'    => 'dosen-penilaian-skripsi',
            'category' => 'RBAC',
            'priority' => 'P0',
            'target'   => 'DosenPenilaianSkripsiController, MahasiswaHasilSkripsiController',
            'title'    => 'RBAC penilaian & hasil skripsi menolak tamu/lintas role dan legacyRedirect() mengarahkan rute dengan benar',
            'run'      => function (): void {
                // Tamu -> /login
                BackendTestCase::resetState();
                BackendTestCase::assertEquals('/login', TestRuntime::run(fn() => new DosenPenilaianSkripsiController())->redirectUrl);
                BackendTestCase::assertEquals('/login', TestRuntime::run(fn() => new MahasiswaHasilSkripsiController())->redirectUrl);

                // Mahasiswa tidak boleh akses DosenPenilaianSkripsi
                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => new DosenPenilaianSkripsiController())->statusCode);

                // Admin/Dosen tidak boleh akses MahasiswaHasilSkripsi
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => new MahasiswaHasilSkripsiController())->statusCode);

                // legacyRedirect() tanpa & dengan jadwal_id
                $_GET = [];
                BackendTestCase::assertEquals('/dosen/skripsi/penjadwalan', TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->legacyRedirect())->redirectUrl);

                $validId = '16161616-1616-4161-8161-161616161601';
                $_GET = ['jadwal_id' => $validId];
                BackendTestCase::assertEquals('/dosen/skripsi/penjadwalan/' . $validId . '/nilai', TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->legacyRedirect())->redirectUrl);
            },
        ],
        [
            'id'       => 'TC-DSN-PNSK-002',
            'group'    => 'dosen-penilaian-skripsi',
            'category' => 'RBAC',
            'priority' => 'P0',
            'target'   => 'DosenPenilaianSkripsiController::index(), start(), saveDraft(), sendDraft(), close()',
            'title'    => 'Anti-IDOR & otorisasi panel menolak UUID invalid (404), non-panel (403), membolehkan Anggota menyimpan draft, dan melarang Anggota start/sendDraft/close (403)',
            'run'      => function (): void {
                global $conn;
                // 1) UUID tidak valid -> 404
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                foreach (['index', 'start', 'saveDraft', 'sendDraft', 'close'] as $act) {
                    BackendTestCase::assertEquals(404, TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->{$act}('bukan-uuid'))->statusCode);
                }

                // 2) Anggota Penguji (dosen 1 = Penguji 2, dosen 2 = Ketua): boleh lihat index (200) & saveDraft (302), ditolak 403 saat start/sendDraft/close
                BackendTestCase::resetState();
                $seed = seedDosenPenilaianSkripsiState(null, '07:00', true);
                BackendTestCase::loginAs('dosen');

                $rView = TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->index($seed['jadwalId']));
                BackendTestCase::assertEquals(200, $rView->statusCode);
                $_POST = ['scores' => [$seed['ta1Id'] => [$seed['comp1Id'] => '30']]];
                $rDraftMem = TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->saveDraft($seed['jadwalId']));
                BackendTestCase::assertEquals(302, $rDraftMem->statusCode);

                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->start($seed['jadwalId']))->statusCode);
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->sendDraft($seed['jadwalId']))->statusCode);
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->close($seed['jadwalId']))->statusCode);

                // 3) Dosen sama sekali bukan penguji/pembimbing jadwal -> 403 pada index() dan saveDraft()
                unset($conn->tables['penguji'][$seed['pgMemId']]);
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->index($seed['jadwalId']))->statusCode);
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->saveDraft($seed['jadwalId']))->statusCode);
            },
        ],
        [
            'id'       => 'TC-DSN-PNSK-003',
            'group'    => 'dosen-penilaian-skripsi',
            'category' => 'Boundary',
            'priority' => 'P0',
            'target'   => 'DosenPenilaianSkripsiController::start() & startSession()',
            'title'    => 'start() memblokir sesi sebelum waktu mulai jadwal, dan berhasil memulai sesi saat waktu telah tercapai',
            'run'      => function (): void {
                // Jadwal masa depan -> ditolak
                BackendTestCase::resetState();
                $seedFuture = seedDosenPenilaianSkripsiState(date('Y-m-d', strtotime('+3 days')), '14:00', false);
                BackendTestCase::loginAs('dosen');
                $rEarly = TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->start($seedFuture['jadwalId']));
                BackendTestCase::assertEquals('/dosen/skripsi/penjadwalan/' . $seedFuture['jadwalId'] . '/nilai', $rEarly->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'belum dapat dimulai sebelum waktu mulai'));

                // Jadwal sudah masuk waktu -> berhasil dimulai
                BackendTestCase::resetState();
                $seedNow = seedDosenPenilaianSkripsiState(date('Y-m-d', strtotime('-1 day')), '08:00', false);
                BackendTestCase::loginAs('dosen');
                $rOk = TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->start($seedNow['jadwalId']));
                BackendTestCase::assertEquals('/dosen/skripsi/penjadwalan/' . $seedNow['jadwalId'] . '/nilai', $rOk->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('success'), 'berhasil dimulai'));

                $session = (new DosenPenilaianSkripsiModel())->getGradingSession($seedNow['jadwalId'], $seedNow['dosen1Id']);
                BackendTestCase::assertNotNull($session);
                BackendTestCase::assertTrue((bool)$session['isStarted']);
            },
        ],
        [
            'id'       => 'TC-DSN-PNSK-004',
            'group'    => 'dosen-penilaian-skripsi',
            'category' => 'Negatif',
            'priority' => 'P0',
            'target'   => 'DosenPenilaianSkripsiController::saveDraft() & close()',
            'title'    => 'saveDraft() menolak skor di luar rentang (min_nilai..max_nilai) serta close() menolak panel belum lengkap atau draf belum dikonfirmasi mahasiswa',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $seed = seedDosenPenilaianSkripsiState();
                BackendTestCase::loginAs('dosen');

                // Mulai sesi terlebih dahulu
                TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->start($seed['jadwalId']));
                Auth::pullFlash('success');

                // saveDraft skor > max_nilai (45 > 40)
                $_POST = ['scores' => [$seed['ta1Id'] => [$seed['comp1Id'] => '45']]];
                TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->saveDraft($seed['jadwalId']));
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'melebihi batas maksimum'));

                // saveDraft skor < min_nilai / negatif
                $_POST = ['scores' => [$seed['ta1Id'] => [$seed['comp1Id'] => '-5']]];
                TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->saveDraft($seed['jadwalId']));
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'di bawah batas minimum'));

                // close() ketika penilai lain belum lengkap
                $_POST = ['scores' => [$seed['ta1Id'] => [$seed['comp1Id'] => '35', $seed['comp2Id'] => '50']]];
                TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->saveDraft($seed['jadwalId']));
                Auth::pullFlash('success');

                TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->close($seed['jadwalId']));
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'belum lengkap'));

                // close() ketika 4 penilai lengkap & >= min_skripsi tetapi draf belum dikirim/dikonfirmasi mahasiswa
                seedNonChairSkripsiScores($seed, 35.0, 50.0);
                TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->close($seed['jadwalId']));
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'belum mengonfirmasi draf'));
            },
        ],
        [
            'id'       => 'TC-DSN-PNSK-005',
            'group'    => 'dosen-penilaian-skripsi',
            'category' => 'Positif',
            'priority' => 'P0',
            'target'   => 'DosenPenilaianSkripsiController::saveDraft(), sendDraft(), close() & calculateNaNbTotal/calculatePanelAggregation/calculateMutu',
            'title'    => 'Ketua Penguji menghitung NA/NB & NS=(NRB+2*NRP)/3, mengirim draf, mahasiswa menerima draf, lalu close() memajukan ke revisi_skripsi',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                $seed = seedDosenPenilaianSkripsiState();
                $model = new DosenPenilaianSkripsiModel();

                // Verifikasi langsung kalkulasi NA/NB, NRP/NRB/NS, dan Huruf/Angka Mutu
                $agg = $model->calculatePanelAggregation([
                    ['role_key' => 'ketua', 'peran' => 'Ketua Penguji', 'total_score' => 84.0],
                    ['role_key' => 'penguji_2', 'peran' => 'Penguji 2', 'total_score' => 84.0],
                    ['role_key' => 'penguji_3', 'peran' => 'Penguji 3', 'total_score' => 84.0],
                    ['role_key' => 'pembimbing', 'peran' => 'Dosen Pembimbing', 'total_score' => 90.0],
                ]);
                BackendTestCase::assertEquals(84.0, $agg['nrp']);
                BackendTestCase::assertEquals(90.0, $agg['nrb']);
                BackendTestCase::assertEquals(86.0, $agg['ns']);
                BackendTestCase::assertEquals('A', $agg['mutu']['huruf']);
                BackendTestCase::assertEquals(4.0, $agg['mutu']['angka']);

                BackendTestCase::loginAs('dosen');
                TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->start($seed['jadwalId']));
                Auth::pullFlash('success');

                // Simpan draft Ketua (34 + 50 = 84) + 3 penilai lainnya (NRP=84, NRB=90 -> NS=86)
                $_POST = [
                    'scores'   => [$seed['ta1Id'] => [$seed['comp1Id'] => '34', $seed['comp2Id'] => '50']],
                    'revision' => [$seed['ta1Id'] => 'Rapikan tabel hasil pengujian.'],
                ];
                $rDraft = TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->saveDraft($seed['jadwalId']));
                BackendTestCase::assertEquals('/dosen/skripsi/penjadwalan/' . $seed['jadwalId'] . '/nilai', $rDraft->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('success'), 'Draft nilai'));
                seedNonChairSkripsiScores($seed, 34.0, 50.0, 36.0, 54.0);

                // Kirim draf ke mahasiswa -> mahasiswa konfirmasi terima
                $_POST = ['keputusan_final' => [$seed['ta1Id'] => 'Lulus dengan Revisi']];
                $rSend = TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->sendDraft($seed['jadwalId']));
                BackendTestCase::assertEquals('/dosen/skripsi/penjadwalan/' . $seed['jadwalId'] . '/nilai/draf', $rSend->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('success'), 'berhasil dikirim ke mahasiswa'));

                BackendTestCase::loginAs('mahasiswa');
                $_POST = ['action_type' => 'terima', 'ta_id' => $seed['ta1Id']];
                TestRuntime::run(fn() => (new MahasiswaHasilSkripsiController())->konfirmasi());
                Auth::pullFlash('success');

                // Ketua menutup sesi -> status revisi_skripsi & jadwal ditutup
                BackendTestCase::loginAs('dosen');
                $rClose = TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->close($seed['jadwalId']));
                BackendTestCase::assertEquals('/dosen/skripsi/penjadwalan/' . $seed['jadwalId'] . '/nilai', $rClose->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('success'), 'resmi ditetapkan'));
                BackendTestCase::assertEquals('revisi_skripsi', $conn->tables['tugas_akhir'][$seed['ta1Id']]['status']);
                BackendTestCase::assertFalse((bool)$conn->tables['jadwal'][$seed['jadwalId']]['status']);

                $results = $model->getExaminerResultsList($seed['dosen1Id']);
                BackendTestCase::assertEquals(1, count($results));
            },
        ],
        [
            'id'       => 'TC-DSN-PNSK-006',
            'group'    => 'dosen-penilaian-skripsi',
            'category' => 'Positif',
            'priority' => 'P0',
            'target'   => 'DosenPenilaianSkripsiController::close() (Tidak Diterima)',
            'title'    => 'close() dengan nilai < min_skripsi mengembalikan status ke bimbingan_skripsi dan menaikkan min_bimbingan_baru menjadi 11',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                $seed = seedDosenPenilaianSkripsiState();
                BackendTestCase::loginAs('dosen');

                TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->start($seed['jadwalId']));
                Auth::pullFlash('success');

                $_POST = [
                    'scores'   => [$seed['ta1Id'] => [$seed['comp1Id'] => '25', $seed['comp2Id'] => '30']],
                    'revision' => [$seed['ta1Id'] => 'Lakukan eksperimen ulang dengan dataset lebih representatif.'],
                ];
                TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->saveDraft($seed['jadwalId']));
                Auth::pullFlash('success');
                seedNonChairSkripsiScores($seed, 25.0, 30.0);

                TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->close($seed['jadwalId']));
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('success'), 'resmi ditetapkan'));
                BackendTestCase::assertEquals('bimbingan_skripsi', $conn->tables['tugas_akhir'][$seed['ta1Id']]['status']);

                $session = (new DosenPenilaianSkripsiModel())->getGradingSession($seed['jadwalId'], $seed['dosen1Id']);
                BackendTestCase::assertEquals('Tidak Diterima', $session['session']['members'][0]['status_hasil']);
                BackendTestCase::assertEquals(11, (int)$session['session']['members'][0]['min_bimbingan_baru']);
            },
        ],
        [
            'id'       => 'TC-DSN-PNSK-007',
            'group'    => 'dosen-penilaian-skripsi',
            'category' => 'RBAC',
            'priority' => 'P0',
            'target'   => 'MahasiswaHasilSkripsiController::index() & getStudentSkripsiResult()',
            'title'    => 'Hasil skripsi mahasiswa berstatus Menunggu sebelum sesi ditutup, dan tampil lengkap (NS/NRP/NRB/Mutu) setelah Ketua Penguji menutup sesi',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $seed = seedDosenPenilaianSkripsiState();

                // Sebelum sesi ditutup -> mahasiswa melihat sessionClosed = false & status Menunggu
                BackendTestCase::loginAs('mahasiswa');
                $model  = new DosenPenilaianSkripsiModel();
                $before = $model->getStudentSkripsiResult($seed['mhs1Id']);
                BackendTestCase::assertNotNull($before);
                BackendTestCase::assertFalse((bool)$before['sessionClosed']);
                BackendTestCase::assertEquals('Menunggu', $before['result']['status']);

                // Ketua Penguji memulai, simpan skor 4 penilai (36 + 54 = 90), kirim draf, mahasiswa terima, lalu tutup sesi
                BackendTestCase::loginAs('dosen');
                TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->start($seed['jadwalId']));
                $_POST = [
                    'scores'   => [$seed['ta1Id'] => [$seed['comp1Id'] => '36', $seed['comp2Id'] => '54']],
                    'revision' => [$seed['ta1Id'] => 'Tambahkan lampiran kode sumber.'],
                ];
                TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->saveDraft($seed['jadwalId']));
                seedNonChairSkripsiScores($seed, 36.0, 54.0);
                $_POST = ['keputusan_final' => [$seed['ta1Id'] => 'Lulus dengan Revisi']];
                TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->sendDraft($seed['jadwalId']));

                BackendTestCase::loginAs('mahasiswa');
                $_POST = ['action_type' => 'terima', 'ta_id' => $seed['ta1Id']];
                TestRuntime::run(fn() => (new MahasiswaHasilSkripsiController())->konfirmasi());
                Auth::pullFlash('success');

                BackendTestCase::loginAs('dosen');
                TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->close($seed['jadwalId']));

                // Setelah sesi ditutup -> mahasiswa melihat NS 90, Diterima, huruf mutu A, dan catatan revisi
                BackendTestCase::loginAs('mahasiswa');
                $after = $model->getStudentSkripsiResult($seed['mhs1Id']);
                BackendTestCase::assertNotNull($after);
                BackendTestCase::assertTrue((bool)$after['sessionClosed']);
                BackendTestCase::assertEquals('Diterima', $after['result']['status']);
                BackendTestCase::assertEquals(90.0, (float)$after['result']['total']);
                BackendTestCase::assertEquals(90.0, (float)$after['result']['nrp']);
                BackendTestCase::assertEquals(90.0, (float)$after['result']['nrb']);
                BackendTestCase::assertEquals(90.0, (float)$after['result']['ns']);
                BackendTestCase::assertEquals('A', (string)$after['result']['huruf_mutu']);
                BackendTestCase::assertContainsString('Tambahkan lampiran kode sumber.', (string)$after['result']['revision']);

                $rMhs = TestRuntime::run(fn() => (new MahasiswaHasilSkripsiController())->index());
                BackendTestCase::assertEquals(200, $rMhs->statusCode);
                BackendTestCase::assertContainsString('Deteksi Serangan DDoS dengan Random Forest', $rMhs->body);
                BackendTestCase::assertContainsString('NS = (NRB + 2 × NRP) / 3', $rMhs->body);
                BackendTestCase::assertContainsString('Tambahkan lampiran kode sumber.', $rMhs->body);
            },
        ],
        [
            'id'       => 'TC-DSN-PNSK-008',
            'group'    => 'dosen-penilaian-skripsi',
            'category' => 'RBAC',
            'priority' => 'P0',
            'target'   => 'MahasiswaHasilSkripsiController::konfirmasi() & routes/web.php',
            'title'    => 'RBAC konfirmasi hasil skripsi menolak tamu/lintas role/profil kosong (403) serta rute POST-only & /pengajuan-skripsi tunggal valid',
            'run'      => function (): void {
                global $conn;

                // 1) Verifikasi registrasi rute POST-only dan tidak ada duplikasi /pengajuan-skripsi
                $routesSrc = (string)file_get_contents(dirname(__DIR__, 3) . '/routes/web.php');
                BackendTestCase::assertTrue(
                    str_contains($routesSrc, "Route::post('/mahasiswa/skripsi/hasil/konfirmasi', 'mahasiswa/HasilSkripsi@konfirmasi');"),
                    'Rute POST /mahasiswa/skripsi/hasil/konfirmasi harus terdaftar di routes/web.php'
                );
                BackendTestCase::assertFalse(
                    str_contains($routesSrc, "Route::get('/mahasiswa/skripsi/hasil/konfirmasi'"),
                    'Endpoint konfirmasi hasil skripsi tidak boleh terdaftar sebagai GET'
                );
                BackendTestCase::assertEquals(
                    0,
                    substr_count($routesSrc, "Route::get('/pengajuan-skripsi'"),
                    'Rute legacy GET /pengajuan-skripsi harus sudah dihapus setelah alur pendaftaran skripsi langsung aktif'
                );

                // 2) Tamu -> /login
                BackendTestCase::resetState();
                BackendTestCase::assertEquals('/login', TestRuntime::run(fn() => (new MahasiswaHasilSkripsiController())->konfirmasi())->redirectUrl);

                // 3) Admin & Dosen -> 403
                foreach (['admin', 'dosen'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);
                    BackendTestCase::assertEquals(403, TestRuntime::run(fn() => (new MahasiswaHasilSkripsiController())->konfirmasi())->statusCode);
                }

                // 4) Mahasiswa tanpa baris profil di tabel `mahasiswa` -> 403
                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');
                $conn->tables['mahasiswa']['55555555-5555-4555-8555-555555555501']['deleted_at'] = date('Y-m-d H:i:s');
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => (new MahasiswaHasilSkripsiController())->konfirmasi())->statusCode);
            },
        ],
        [
            'id'       => 'TC-DSN-PNSK-009',
            'group'    => 'dosen-penilaian-skripsi',
            'category' => 'Positif',
            'priority' => 'P0',
            'target'   => 'MahasiswaHasilSkripsiController::konfirmasi()',
            'title'    => 'konfirmasi() memproses penerimaan draf (terima -> menunggu close -> lulus) dan menolak action_type tidak valid tanpa fatal error',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                $seed = seedDosenPenilaianSkripsiState();
                $sentAt = date('Y-m-d H:i:s', time() - 10);
                $conn->tables['jadwal'][$seed['jadwalId']]['session_started'] = $sentAt;
                $conn->tables['jadwal'][$seed['jadwalId']]['draft_sent_at']   = $sentAt;
                $conn->tables['jadwal'][$seed['jadwalId']]['draft_decision']  = 'lulus';
                $conn->tables['jadwal'][$seed['jadwalId']]['result_snapshot'] = json_encode([
                    'keputusan_final' => 'Lulus',
                    'total_score'     => 88,
                    'status'          => 'Diterima',
                    'assessors'       => [],
                    'scores'          => [],
                    'revisions'       => [],
                ]);

                BackendTestCase::loginAs('mahasiswa');

                // 1) action_type invalid -> flash error, status tidak berubah
                $_POST = ['action_type' => 'invalid_action', 'ta_id' => $seed['ta1Id']];
                $rInvalid = TestRuntime::run(fn() => (new MahasiswaHasilSkripsiController())->konfirmasi());
                BackendTestCase::assertEquals('/mahasiswa/skripsi/hasil', $rInvalid->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'tidak valid'));
                BackendTestCase::assertEquals('sidang_skripsi', $conn->tables['tugas_akhir'][$seed['ta1Id']]['status']);

                // 2) action_type=terima pada tahap draf -> mencatat student_confirmation_action & diteruskan Ketua ke status lulus
                $_POST = ['action_type' => 'terima', 'ta_id' => $seed['ta1Id']];
                $rOk = TestRuntime::run(fn() => (new MahasiswaHasilSkripsiController())->konfirmasi());
                BackendTestCase::assertEquals('/mahasiswa/skripsi/hasil', $rOk->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('success'), 'Konfirmasi penerimaan draf'));
                BackendTestCase::assertEquals('terima', $conn->tables['jadwal'][$seed['jadwalId']]['student_confirmation_action'] ?? null);

                BackendTestCase::loginAs('dosen');
                (new DosenPenilaianSkripsiModel())->closeSession($seed['jadwalId'], $seed['dosen1Id'], '22222222-2222-4222-8222-222222222202');
                BackendTestCase::assertEquals('lulus', $conn->tables['tugas_akhir'][$seed['ta1Id']]['status']);
            },
        ],
        [
            'id'       => 'TC-DSN-PNSK-010',
            'group'    => 'dosen-penilaian-skripsi',
            'category' => 'Keamanan',
            'priority' => 'P0',
            'target'   => 'MahasiswaHasilSkripsiController::konfirmasi() (Anti-IDOR & State Guard)',
            'title'    => 'Anti-IDOR & state guard konfirmasi() menolak ta_id milik mahasiswa lain serta melarang lompatan status sebelum sidang selesai',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                $seed = seedDosenPenilaianSkripsiState();

                // Buat tugas akhir milik mahasiswa lain (mhs2) berstatus bimbingan_skripsi
                $otherTaId = '77777777-7777-4777-8777-777777777999';
                $conn->tables['tugas_akhir'][$otherTaId] = array_merge(
                    $conn->tables['tugas_akhir'][$seed['ta1Id']],
                    [
                        'id'           => $otherTaId,
                        'mahasiswa_id' => '55555555-5555-4555-8555-555555555502',
                        'status'       => 'bimbingan_skripsi',
                    ]
                );

                // Tugas akhir milik mahasiswa login masih di tahap bimbingan_proposal
                $conn->tables['tugas_akhir'][$seed['ta1Id']]['status'] = 'bimbingan_proposal';

                BackendTestCase::loginAs('mahasiswa');

                // 1) Percobaan IDOR horizontal terhadap ta_id mahasiswa lain
                $_POST = ['action_type' => 'terima', 'ta_id' => $otherTaId];
                TestRuntime::run(fn() => (new MahasiswaHasilSkripsiController())->konfirmasi());
                BackendTestCase::assertEquals(
                    'bimbingan_skripsi',
                    $conn->tables['tugas_akhir'][$otherTaId]['status'],
                    'Mahasiswa tidak boleh mengubah status tugas akhir milik mahasiswa lain (Horizontal IDOR)'
                );

                // 2) Percobaan self-graduation saat status masih bimbingan_proposal
                $_POST = ['action_type' => 'terima', 'ta_id' => $seed['ta1Id']];
                TestRuntime::run(fn() => (new MahasiswaHasilSkripsiController())->konfirmasi());
                BackendTestCase::assertEquals(
                    'bimbingan_proposal',
                    $conn->tables['tugas_akhir'][$seed['ta1Id']]['status'],
                    'Mahasiswa pada tahap bimbingan_proposal tidak boleh melompat langsung ke status lulus'
                );
            },
        ],
        [
            'id'       => 'TC-DSN-PNSK-011',
            'group'    => 'dosen-penilaian-skripsi',
            'category' => 'Positif',
            'priority' => 'P0',
            'target'   => 'MahasiswaHasilSkripsiController::konfirmasi() & DosenPenilaianSkripsiModel::closeSession()',
            'title'    => 'konfirmasi() action_type=tolak pada draf mencatat penolakan dan saat sesi ditutup mengembalikan status tugas_akhir ke bimbingan_skripsi (+1 bimbingan)',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                $seed = seedDosenPenilaianSkripsiState();
                $sentAt = date('Y-m-d H:i:s', time() - 10);
                $conn->tables['jadwal'][$seed['jadwalId']]['session_started'] = $sentAt;
                $conn->tables['jadwal'][$seed['jadwalId']]['draft_sent_at']   = $sentAt;
                $conn->tables['jadwal'][$seed['jadwalId']]['draft_decision']  = 'lulus_revisi';
                $conn->tables['jadwal'][$seed['jadwalId']]['result_snapshot'] = json_encode([
                    'keputusan_final'   => 'Lulus dengan Revisi',
                    'total_score'       => 82,
                    'status'            => 'Diterima',
                    'bimbingan_sebelum' => 10,
                    'assessors'         => [],
                    'scores'            => [],
                    'revisions'         => [],
                ]);

                BackendTestCase::loginAs('mahasiswa');
                $logBefore = count($conn->tables['log_tugas_akhir']);
                $_POST = ['action_type' => 'tolak', 'ta_id' => $seed['ta1Id']];
                $res = TestRuntime::run(fn() => (new MahasiswaHasilSkripsiController())->konfirmasi());

                BackendTestCase::assertEquals('/mahasiswa/skripsi/hasil', $res->redirectUrl);
                BackendTestCase::assertContainsString('Penolakan draf', (string) Auth::pullFlash('success'));
                BackendTestCase::assertEquals('tolak', $conn->tables['jadwal'][$seed['jadwalId']]['student_confirmation_action'] ?? null);
                BackendTestCase::assertTrue(count($conn->tables['log_tugas_akhir']) > $logBefore, 'Log penolakan draf harus tercatat');

                BackendTestCase::loginAs('dosen');
                (new DosenPenilaianSkripsiModel())->closeSession($seed['jadwalId'], $seed['dosen1Id'], '22222222-2222-4222-8222-222222222202');
                BackendTestCase::assertEquals('bimbingan_skripsi', $conn->tables['tugas_akhir'][$seed['ta1Id']]['status']);
            },
        ],
        [
            'id'       => 'TC-DSN-PNSK-012',
            'group'    => 'dosen-penilaian-skripsi',
            'category' => 'Keamanan',
            'priority' => 'P0',
            'target'   => 'DosenPenilaianSkripsiModel::confirmStudentSkripsiResult() (Closure, SEC-HIGH-005 & Decision Guards)',
            'title'    => 'confirmStudentSkripsiResult() menolak sebelum draf dikirim, saat draf Tidak Lulus, setelah sesi ditutup, dan setelah berstatus lulus (SEC-HIGH-005)',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                $seed  = seedDosenPenilaianSkripsiState();
                $model = new DosenPenilaianSkripsiModel();
                $userId = '22222222-2222-4222-8222-222222222204';

                // 1) Status sidang_skripsi tetapi draf belum dikirim Ketua Penguji -> ditolak
                $rNoDraft = $model->confirmStudentSkripsiResult($seed['ta1Id'], $seed['mhs1Id'], $userId, 'terima');
                BackendTestCase::assertFalse($rNoDraft['success']);
                BackendTestCase::assertContainsString('belum dikirim', $rNoDraft['message']);

                // 2) Keputusan draf adalah tidak_lulus -> mahasiswa dilarang action_type=terima
                $conn->tables['jadwal'][$seed['jadwalId']]['draft_sent_at']  = date('Y-m-d H:i:s', time() - 10);
                $conn->tables['jadwal'][$seed['jadwalId']]['draft_decision'] = 'tidak_lulus';
                $rRejected = $model->confirmStudentSkripsiResult($seed['ta1Id'], $seed['mhs1Id'], $userId, 'terima');
                BackendTestCase::assertFalse($rRejected['success']);
                BackendTestCase::assertContainsString('Tidak Diterima', $rRejected['message']);
                BackendTestCase::assertEquals('sidang_skripsi', $conn->tables['tugas_akhir'][$seed['ta1Id']]['status']);

                // 3) Sesi sudah ditutup Ketua Penguji -> konfirmasi/tolak pasca-penutupan ditolak
                $conn->tables['jadwal'][$seed['jadwalId']]['session_closed'] = date('Y-m-d H:i:s');
                $rClosed = $model->confirmStudentSkripsiResult($seed['ta1Id'], $seed['mhs1Id'], $userId, 'tolak');
                BackendTestCase::assertFalse($rClosed['success']);
                BackendTestCase::assertContainsString('sudah ditutup', $rClosed['message']);

                // 4) SEC-HIGH-005 guard: status sudah lulus -> tolak tidak boleh downgrade
                $conn->tables['tugas_akhir'][$seed['ta1Id']]['status'] = 'lulus';
                $rLulus = $model->confirmStudentSkripsiResult($seed['ta1Id'], $seed['mhs1Id'], $userId, 'tolak');
                BackendTestCase::assertFalse($rLulus['success']);
                BackendTestCase::assertContainsString('lulus', $rLulus['message']);
            },
        ],
        [
            'id'       => 'TC-DSN-PNSK-013',
            'group'    => 'dosen-penilaian-skripsi',
            'category' => 'Keamanan',
            'priority' => 'P0',
            'target'   => 'DosenPenilaianSkripsiModel::confirmStudentSkripsiResult() (Strict Ownership & Validasi Parameter)',
            'title'    => 'confirmStudentSkripsiResult() menolak parameter UUID tidak valid dan memblokir konfirmasi silang oleh anggota kelompok_id yang sama (Anti-IDOR)',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                $seed = seedDosenPenilaianSkripsiState();
                $conn->tables['jadwal'][$seed['jadwalId']]['draft_sent_at']  = date('Y-m-d H:i:s', time() - 10);
                $conn->tables['jadwal'][$seed['jadwalId']]['draft_decision'] = 'lulus';

                $model = new DosenPenilaianSkripsiModel();

                // 1) Parameter UUID tidak valid -> ditolak
                $rBad = $model->confirmStudentSkripsiResult('invalid-ta', $seed['mhs1Id'], '22222222-2222-4222-8222-222222222204', 'terima');
                BackendTestCase::assertFalse($rBad['success']);
                BackendTestCase::assertContainsString('tidak valid', $rBad['message']);

                // 2) Rekan kelompok_id yang sama tetap dilarang mengonfirmasi tugas_akhir milik mahasiswa lain
                $groupId = '66666666-6666-4666-8666-666666666601';
                $conn->tables['mahasiswa'][$seed['mhs1Id']]['kelompok_id'] = $groupId;
                $conn->tables['mahasiswa']['55555555-5555-4555-8555-555555555502']['kelompok_id'] = $groupId;

                $rGroup = $model->confirmStudentSkripsiResult(
                    $seed['ta1Id'],
                    '55555555-5555-4555-8555-555555555502',
                    '22222222-2222-4222-8222-222222222205',
                    'terima'
                );
                BackendTestCase::assertFalse($rGroup['success'], 'Anggota kelompok_id yang berbeda pemilik harus ditolak untuk mencegah horizontal IDOR');
                BackendTestCase::assertEquals('sidang_skripsi', $conn->tables['tugas_akhir'][$seed['ta1Id']]['status']);
            },
        ],
        [
            'id'       => 'TC-DSN-PNSK-014',
            'group'    => 'dosen-penilaian-skripsi',
            'category' => 'Fungsional & RBAC',
            'priority' => 'P0',
            'target'   => 'routes/web.php & DosenPenilaianSkripsiController::status()',
            'title'    => 'Endpoint JSON status() terdaftar di routes/web.php, menegakkan guard RBAC/UUID, dan memantulkan progres 4 penilai serta NRP/NRB/NS secara akurat',
            'run'      => function (): void {
                global $conn;

                // 1) Verifikasi registrasi rute GET status
                $routesSrc = (string) file_get_contents(dirname(__DIR__, 3) . '/routes/web.php');
                BackendTestCase::assertTrue(
                    str_contains($routesSrc, "Route::get('/dosen/skripsi/penjadwalan/{id}/nilai/status', 'dosen/PenilaianSkripsi@status');"),
                    'Rute GET /dosen/skripsi/penjadwalan/{id}/nilai/status harus terdaftar di routes/web.php'
                );

                // 2) Guard RBAC tamu & non-dosen
                BackendTestCase::resetState();
                $rGuest = TestRuntime::run(fn() => new DosenPenilaianSkripsiController());
                BackendTestCase::assertEquals(302, $rGuest->statusCode);
                BackendTestCase::assertEquals('/login', $rGuest->redirectUrl);

                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => new DosenPenilaianSkripsiController())->statusCode);

                // 3) Guard UUID invalid (404 JSON) & dosen non-panel (403 JSON)
                BackendTestCase::resetState();
                $seed = seedDosenPenilaianSkripsiState();
                BackendTestCase::loginAs('dosen');

                $rInvalid = TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->status('bukan-uuid'));
                BackendTestCase::assertEquals(404, $rInvalid->statusCode);
                $jsonInvalid = json_decode($rInvalid->body, true);
                BackendTestCase::assertTrue(is_array($jsonInvalid));
                BackendTestCase::assertFalse((bool) ($jsonInvalid['ok'] ?? true));

                unset($conn->tables['penguji'][$seed['pgChairId']]);
                $rNonPanel = TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->status($seed['jadwalId']));
                BackendTestCase::assertEquals(403, $rNonPanel->statusCode);
                $jsonNonPanel = json_decode($rNonPanel->body, true);
                BackendTestCase::assertTrue(is_array($jsonNonPanel));
                BackendTestCase::assertFalse((bool) ($jsonNonPanel['ok'] ?? true));

                // 4) Sebelum 4 penilai lengkap: ok=true, all_members_assessors_filled=false, header JSON & no-store
                BackendTestCase::resetState();
                $seed = seedDosenPenilaianSkripsiState();
                BackendTestCase::loginAs('dosen');

                $rBefore = TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->status($seed['jadwalId']));
                BackendTestCase::assertEquals(200, $rBefore->statusCode);
                $headersJoined = strtolower(implode("\n", $rBefore->headers));
                BackendTestCase::assertContainsString('content-type: application/json', $headersJoined);
                BackendTestCase::assertContainsString('no-store', $headersJoined);

                $payloadBefore = json_decode($rBefore->body, true);
                BackendTestCase::assertTrue(is_array($payloadBefore));
                BackendTestCase::assertTrue((bool) ($payloadBefore['ok'] ?? false));
                BackendTestCase::assertTrue((bool) ($payloadBefore['is_chair'] ?? false));
                BackendTestCase::assertFalse((bool) ($payloadBefore['all_members_assessors_filled'] ?? true));
                BackendTestCase::assertEquals(1, count((array) ($payloadBefore['members'] ?? [])));
                BackendTestCase::assertFalse((bool) ($payloadBefore['members'][0]['all_assessors_filled'] ?? true));

                // 5) Setelah 4 penilai lengkap (Ketua simpan + 3 penilai lainnya): all_members_assessors_filled=true beserta NRP/NRB/NS/Mutu
                TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->start($seed['jadwalId']));
                Auth::pullFlash('success');
                $_POST = [
                    'scores'   => [$seed['ta1Id'] => [$seed['comp1Id'] => '34', $seed['comp2Id'] => '52']],
                    'revision' => [$seed['ta1Id'] => 'Sempurnakan abstrak.'],
                ];
                TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->saveDraft($seed['jadwalId']));
                Auth::pullFlash('success');
                seedNonChairSkripsiScores($seed, 34.0, 52.0, 36.0, 54.0);

                $rAfter = TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->status($seed['jadwalId']));
                BackendTestCase::assertEquals(200, $rAfter->statusCode);
                $payloadAfter = json_decode($rAfter->body, true);
                BackendTestCase::assertTrue(is_array($payloadAfter));
                BackendTestCase::assertTrue((bool) ($payloadAfter['ok'] ?? false));
                BackendTestCase::assertTrue((bool) ($payloadAfter['is_chair'] ?? false));
                BackendTestCase::assertTrue((bool) ($payloadAfter['is_started'] ?? false));
                BackendTestCase::assertTrue((bool) ($payloadAfter['all_members_assessors_filled'] ?? false));

                $memberAfter = $payloadAfter['members'][0] ?? [];
                BackendTestCase::assertTrue((bool) ($memberAfter['all_assessors_filled'] ?? false));
                BackendTestCase::assertTrue((float) ($memberAfter['nrp'] ?? 0) > 0);
                BackendTestCase::assertTrue((float) ($memberAfter['nrb'] ?? 0) > 0);
                BackendTestCase::assertTrue((float) ($memberAfter['ns'] ?? 0) > 0);
                BackendTestCase::assertTrue(((string) ($memberAfter['huruf_mutu'] ?? '-')) !== '-');

                $assessorsAfter = (array) ($memberAfter['assessors'] ?? []);
                BackendTestCase::assertEquals(4, count($assessorsAfter));
                $pembimbingCount = 0;
                foreach ($assessorsAfter as $assessorRow) {
                    BackendTestCase::assertTrue((bool) ($assessorRow['all_filled'] ?? false));
                    if (!empty($assessorRow['is_pembimbing'])) {
                        $pembimbingCount++;
                        BackendTestCase::assertEquals($seed['dosen4Id'], $assessorRow['dosen_id']);
                    }
                }
                BackendTestCase::assertEquals(1, $pembimbingCount);

                // 6) Penilai non-ketua (Penguji 2): ok=true, is_chair=false, all_members_assessors_filled=true
                BackendTestCase::resetState();
                $seedNonChair = seedDosenPenilaianSkripsiState(null, '07:00', true);
                (new DosenPenilaianSkripsiModel())->startSession(
                    $seedNonChair['jadwalId'],
                    $seedNonChair['dosen2Id'],
                    '22222222-2222-4222-8222-222222222203'
                );
                BackendTestCase::loginAs('dosen');
                $_POST = ['scores' => [$seedNonChair['ta1Id'] => [$seedNonChair['comp1Id'] => '34', $seedNonChair['comp2Id'] => '52']]];
                TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->saveDraft($seedNonChair['jadwalId']));
                Auth::pullFlash('success');

                $futureTs = date('Y-m-d H:i:s', time() + 2);
                $conn->tables['penguji'][$seedNonChair['pgPembId']] = [
                    'id'             => $seedNonChair['pgPembId'],
                    'tugas_akhir_id' => $seedNonChair['ta1Id'],
                    'dosen_id'       => $seedNonChair['dosen4Id'],
                    'kategori'       => 'skripsi',
                    'peran'          => 'pembimbing',
                    'created_at'     => $futureTs,
                    'deleted_at'     => null,
                ];
                $jsonChair = json_encode([
                    ['nama' => 'A1. Presentasi Sidang', 'skor' => 34.0],
                    ['nama' => 'B1. Produk & Naskah Skripsi', 'skor' => 52.0],
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $jsonPemb = json_encode([
                    ['nama' => 'A1. Presentasi Sidang', 'skor' => 36.0],
                    ['nama' => 'B1. Produk & Naskah Skripsi', 'skor' => 54.0],
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                foreach ([
                    ['99999999-1111-4111-8111-000000000101', $seedNonChair['pgChairId'], $jsonChair, 86.0, 'Catatan Ketua'],
                    ['99999999-1111-4111-8111-000000000102', $seedNonChair['pgMem3Id'], $jsonChair, 86.0, 'Catatan Penguji 3'],
                    ['99999999-1111-4111-8111-000000000103', $seedNonChair['pgPembId'], $jsonPemb, 90.0, 'Catatan Pembimbing'],
                ] as [$nsId, $pgId, $payloadJson, $tot, $note]) {
                    $conn->tables['nilai_skripsi'][$nsId] = [
                        'id'                     => $nsId,
                        'penguji_id'             => $pgId,
                        'komponen_penilaian_id'  => $seedNonChair['comp1Id'],
                        'catatan'                => $note,
                        'komponen_nilai_skripsi' => $payloadJson,
                        'skor'                   => $tot,
                        'skor_rata'              => round($tot / 4, 2),
                        'created_at'             => $futureTs,
                        'updated_at'             => $futureTs,
                        'deleted_at'             => null,
                    ];
                }

                $rPenguji2 = TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->status($seedNonChair['jadwalId']));
                BackendTestCase::assertEquals(200, $rPenguji2->statusCode);
                $payloadPenguji2 = json_decode($rPenguji2->body, true);
                BackendTestCase::assertTrue((bool) ($payloadPenguji2['ok'] ?? false));
                BackendTestCase::assertFalse((bool) ($payloadPenguji2['is_chair'] ?? true));
                BackendTestCase::assertTrue((bool) ($payloadPenguji2['all_members_assessors_filled'] ?? false));
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=dosen-penilaian-skripsi';
    require dirname(__DIR__) . '/run.php';
}
