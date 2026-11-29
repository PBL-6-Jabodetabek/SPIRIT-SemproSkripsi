<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/dosen/PenilaianSkripsi.php';
require_once dirname(__DIR__, 3) . '/controllers/dosen/HasilSkripsi.php';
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
    $ta1Id     = '77777777-7777-4777-8777-777777777911';
    $jadwalId  = '16161616-1616-4161-8161-161616161601';
    $pgChairId = '17171717-1717-4171-8171-171717171701';
    $pgMemId   = '17171717-1717-4171-8171-171717171702';

    $conn->tables['tahun_akademik'][$tahunId]['min_skripsi'] = 70;

    $conn->tables['komponen_penilaian'][$comp1Id] = [
        'id'         => $comp1Id,
        'rubrik_id'  => $rubrikId,
        'nama'       => 'Presentasi Sidang',
        'bobot'      => 0.5,
        'max_nilai'  => '50',
        'created_at' => $now,
        'updated_at' => null,
        'deleted_at' => null,
    ];
    $conn->tables['komponen_penilaian'][$comp2Id] = [
        'id'         => $comp2Id,
        'rubrik_id'  => $rubrikId,
        'nama'       => 'Produk & Naskah Skripsi',
        'bobot'      => 0.5,
        'max_nilai'  => '50',
        'created_at' => $now,
        'updated_at' => null,
        'deleted_at' => null,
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
        'dosen_pembimbing_id' => $dosen1Id,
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
        'peran'          => 'Anggota Penguji',
        'created_at'     => $now,
        'deleted_at'     => null,
    ];

    for ($i = 1; $i <= 8; $i++) {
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

    return compact('tahunId', 'rubrikId', 'comp1Id', 'comp2Id', 'mhs1Id', 'dosen1Id', 'dosen2Id', 'ta1Id', 'jadwalId');
}

function getDosenPenilaianSkripsiTestCases(): array
{
    return [
        [
            'id'       => 'TC-DSN-PNSK-001',
            'group'    => 'dosen-penilaian-skripsi',
            'category' => 'RBAC',
            'priority' => 'P0',
            'target'   => 'DosenPenilaianSkripsiController, DosenHasilSkripsiController, MahasiswaHasilSkripsiController',
            'title'    => 'RBAC 3 controller penilaian & hasil skripsi menolak tamu/lintas role dan legacyRedirect() mengarahkan rute dengan benar',
            'run'      => function (): void {
                // Tamu -> /login
                BackendTestCase::resetState();
                BackendTestCase::assertEquals('/login', TestRuntime::run(fn() => new DosenPenilaianSkripsiController())->redirectUrl);
                BackendTestCase::assertEquals('/login', TestRuntime::run(fn() => new DosenHasilSkripsiController())->redirectUrl);
                BackendTestCase::assertEquals('/login', TestRuntime::run(fn() => new MahasiswaHasilSkripsiController())->redirectUrl);

                // Mahasiswa tidak boleh akses DosenPenilaianSkripsi & DosenHasilSkripsi
                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => new DosenPenilaianSkripsiController())->statusCode);
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => new DosenHasilSkripsiController())->statusCode);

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
            'target'   => 'DosenPenilaianSkripsiController::index(), start(), saveDraft(), close() & isChairRole()',
            'title'    => 'Anti-IDOR & otorisasi Ketua Penguji menolak UUID invalid (404), non-penguji (403), dan Anggota Penguji saat start/saveDraft/close (403)',
            'run'      => function (): void {
                global $conn;
                // 1) UUID tidak valid -> 404
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                foreach (['index', 'start', 'saveDraft', 'close'] as $act) {
                    BackendTestCase::assertEquals(404, TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->{$act}('bukan-uuid'))->statusCode);
                }

                // 2) Anggota Penguji (dosen 1 = Anggota, dosen 2 = Ketua): boleh lihat index (200), tapi ditolak 403 saat start/saveDraft/close
                BackendTestCase::resetState();
                $seed = seedDosenPenilaianSkripsiState(null, '07:00', true);
                BackendTestCase::loginAs('dosen');

                $rView = TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->index($seed['jadwalId']));
                BackendTestCase::assertEquals(200, $rView->statusCode);
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->start($seed['jadwalId']))->statusCode);
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->saveDraft($seed['jadwalId']))->statusCode);
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->close($seed['jadwalId']))->statusCode);

                // 3) Dosen sama sekali bukan penguji jadwal -> 403 pada index()
                unset($conn->tables['penguji']['17171717-1717-4171-8171-171717171702']);
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->index($seed['jadwalId']))->statusCode);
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
            'title'    => 'saveDraft() dan close() menolak skor di luar rentang (negatif / > max_nilai) serta menolak close() bila komponen belum lengkap',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $seed = seedDosenPenilaianSkripsiState();
                BackendTestCase::loginAs('dosen');

                // Mulai sesi terlebih dahulu
                TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->start($seed['jadwalId']));
                Auth::pullFlash('success');

                // saveDraft skor > max_nilai (60 > 50)
                $_POST = ['scores' => [$seed['ta1Id'] => [$seed['comp1Id'] => '60']]];
                TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->saveDraft($seed['jadwalId']));
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'melebihi batas maksimum'));

                // saveDraft skor negatif
                $_POST = ['scores' => [$seed['ta1Id'] => [$seed['comp1Id'] => '-5']]];
                TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->saveDraft($seed['jadwalId']));
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'bernilai negatif'));

                // close() komponen 2 masih kosong
                $_POST = ['scores' => [$seed['ta1Id'] => [$seed['comp1Id'] => '45', $seed['comp2Id'] => '']]];
                TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->close($seed['jadwalId']));
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'wajib diisi'));
            },
        ],
        [
            'id'       => 'TC-DSN-PNSK-005',
            'group'    => 'dosen-penilaian-skripsi',
            'category' => 'Positif',
            'priority' => 'P0',
            'target'   => 'DosenPenilaianSkripsiController::saveDraft(), close() & DosenHasilSkripsiController::index()',
            'title'    => 'Ketua Penguji menyimpan draft dan menutup sesi dengan nilai lulus (>= min_skripsi -> revisi_skripsi) serta tampil di HasilSkripsi dosen',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                $seed = seedDosenPenilaianSkripsiState();
                BackendTestCase::loginAs('dosen');

                TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->start($seed['jadwalId']));
                Auth::pullFlash('success');

                // Simpan draft
                $_POST = [
                    'scores'   => [$seed['ta1Id'] => [$seed['comp1Id'] => '42', $seed['comp2Id'] => '43']],
                    'revision' => [$seed['ta1Id'] => 'Rapikan tabel hasil pengujian.'],
                ];
                $rDraft = TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->saveDraft($seed['jadwalId']));
                BackendTestCase::assertEquals('/dosen/skripsi/penjadwalan/' . $seed['jadwalId'] . '/nilai', $rDraft->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('success'), 'Draft nilai'));

                // Tutup sesi (total 85 >= 70 -> Diterima -> revisi_skripsi)
                $rClose = TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->close($seed['jadwalId']));
                BackendTestCase::assertEquals('/dosen/skripsi/penjadwalan/' . $seed['jadwalId'] . '/nilai', $rClose->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('success'), 'berhasil ditutup'));
                BackendTestCase::assertEquals('revisi_skripsi', $conn->tables['tugas_akhir'][$seed['ta1Id']]['status']);
                BackendTestCase::assertFalse((bool)$conn->tables['jadwal'][$seed['jadwalId']]['status']);

                // DosenHasilSkripsi::index() menampilkan hasil
                $results = (new DosenPenilaianSkripsiModel())->getExaminerResultsList($seed['dosen1Id']);
                BackendTestCase::assertEquals(1, count($results));
                $rHasil = TestRuntime::run(fn() => (new DosenHasilSkripsiController())->index());
                BackendTestCase::assertEquals(200, $rHasil->statusCode);
                BackendTestCase::assertTrue(strlen($rHasil->body) > 50);
            },
        ],
        [
            'id'       => 'TC-DSN-PNSK-006',
            'group'    => 'dosen-penilaian-skripsi',
            'category' => 'Positif',
            'priority' => 'P0',
            'target'   => 'DosenPenilaianSkripsiController::close() (Tidak Diterima)',
            'title'    => 'close() dengan nilai < min_skripsi mengembalikan status ke bimbingan_skripsi dan menaikkan min_bimbingan_baru',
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
                TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->close($seed['jadwalId']));
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('success'), 'berhasil ditutup'));
                BackendTestCase::assertEquals('bimbingan_skripsi', $conn->tables['tugas_akhir'][$seed['ta1Id']]['status']);

                $session = (new DosenPenilaianSkripsiModel())->getGradingSession($seed['jadwalId'], $seed['dosen1Id']);
                BackendTestCase::assertEquals('Tidak Diterima', $session['session']['members'][0]['status_hasil']);
                BackendTestCase::assertEquals(9, (int)$session['session']['members'][0]['min_bimbingan_baru']);
            },
        ],
        [
            'id'       => 'TC-DSN-PNSK-007',
            'group'    => 'dosen-penilaian-skripsi',
            'category' => 'RBAC',
            'priority' => 'P0',
            'target'   => 'MahasiswaHasilSkripsiController::index() & getStudentSkripsiResult()',
            'title'    => 'Hasil skripsi mahasiswa berstatus Menunggu sebelum sesi ditutup, dan tampil lengkap setelah Ketua Penguji menutup sesi',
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

                // Ketua Penguji memulai dan menutup sesi
                BackendTestCase::loginAs('dosen');
                TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->start($seed['jadwalId']));
                $_POST = [
                    'scores'   => [$seed['ta1Id'] => [$seed['comp1Id'] => '44', $seed['comp2Id'] => '46']],
                    'revision' => [$seed['ta1Id'] => 'Tambahkan lampiran kode sumber.'],
                ];
                TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->close($seed['jadwalId']));

                // Setelah sesi ditutup -> mahasiswa melihat nilai 90, Diterima, dan catatan revisi
                BackendTestCase::loginAs('mahasiswa');
                $after = $model->getStudentSkripsiResult($seed['mhs1Id']);
                BackendTestCase::assertNotNull($after);
                BackendTestCase::assertTrue((bool)$after['sessionClosed']);
                BackendTestCase::assertEquals('Diterima', $after['result']['status']);
                BackendTestCase::assertEquals(90.0, (float)$after['result']['total']);
                BackendTestCase::assertEquals('Tambahkan lampiran kode sumber.', $after['result']['revision']);

                $rMhs = TestRuntime::run(fn() => (new MahasiswaHasilSkripsiController())->index());
                BackendTestCase::assertEquals(200, $rMhs->statusCode);
                BackendTestCase::assertContainsString('Deteksi Serangan DDoS dengan Random Forest', $rMhs->body);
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
            'title'    => 'konfirmasi() memproses penerimaan (terima -> lulus) dan menolak action_type tidak valid tanpa fatal error',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                $seed = seedDosenPenilaianSkripsiState();
                $conn->tables['tugas_akhir'][$seed['ta1Id']]['status'] = 'revisi_skripsi';
                $conn->tables['jadwal'][$seed['jadwalId']]['status'] = false;
                $conn->tables['log_tugas_akhir']['log-skripsi-close-accepted'] = [
                    'id'             => 'log-skripsi-close-accepted',
                    'tugas_akhir_id' => $seed['ta1Id'],
                    'user_id'        => '22222222-2222-4222-8222-222222222202',
                    'tipe'           => 'skripsi',
                    'aktivitas'      => DosenPenilaianSkripsiModel::EVENT_RESULT_ACCEPTED,
                    'status_lama'    => 'sidang_skripsi',
                    'status_baru'    => 'revisi_skripsi',
                    'keterangan'     => json_encode(['jadwal_id' => $seed['jadwalId'], 'total_score' => 88]),
                    'created_at'     => date('Y-m-d H:i:s'),
                ];

                BackendTestCase::loginAs('mahasiswa');

                // 1) action_type invalid -> flash error, status tidak berubah
                $_POST = ['action_type' => 'invalid_action', 'ta_id' => $seed['ta1Id']];
                $rInvalid = TestRuntime::run(fn() => (new MahasiswaHasilSkripsiController())->konfirmasi());
                BackendTestCase::assertEquals('/mahasiswa/skripsi/hasil', $rInvalid->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'tidak valid'));
                BackendTestCase::assertEquals('revisi_skripsi', $conn->tables['tugas_akhir'][$seed['ta1Id']]['status']);

                // 2) action_type=terima -> status berubah menjadi lulus + log_tugas_akhir tercatat
                $_POST = ['action_type' => 'terima', 'ta_id' => $seed['ta1Id']];
                $rOk = TestRuntime::run(fn() => (new MahasiswaHasilSkripsiController())->konfirmasi());
                BackendTestCase::assertEquals('/mahasiswa/skripsi/hasil', $rOk->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('success'), 'Lulus'));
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
            'target'   => 'MahasiswaHasilSkripsiController::konfirmasi() & DosenPenilaianSkripsiModel::confirmStudentSkripsiResult()',
            'title'    => 'konfirmasi() dengan action_type=tolak mengembalikan status tugas_akhir ke bimbingan_skripsi dan mencatat log_tugas_akhir',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                $seed = seedDosenPenilaianSkripsiState();
                $conn->tables['tugas_akhir'][$seed['ta1Id']]['status'] = 'revisi_skripsi';
                $conn->tables['jadwal'][$seed['jadwalId']]['status']   = false;
                $conn->tables['log_tugas_akhir']['log-skripsi-close-tolak'] = [
                    'id'             => 'log-skripsi-close-tolak',
                    'tugas_akhir_id' => $seed['ta1Id'],
                    'user_id'        => '22222222-2222-4222-8222-222222222202',
                    'tipe'           => 'skripsi',
                    'aktivitas'      => DosenPenilaianSkripsiModel::EVENT_RESULT_ACCEPTED,
                    'status_lama'    => 'sidang_skripsi',
                    'status_baru'    => 'revisi_skripsi',
                    'keterangan'     => json_encode(['jadwal_id' => $seed['jadwalId'], 'total_score' => 82]),
                    'created_at'     => date('Y-m-d H:i:s'),
                ];

                BackendTestCase::loginAs('mahasiswa');
                $logBefore = count($conn->tables['log_tugas_akhir']);
                $_POST = ['action_type' => 'tolak', 'ta_id' => $seed['ta1Id']];
                $res = TestRuntime::run(fn() => (new MahasiswaHasilSkripsiController())->konfirmasi());

                BackendTestCase::assertEquals('/mahasiswa/skripsi/hasil', $res->redirectUrl);
                BackendTestCase::assertContainsString('Bimbingan Skripsi', (string) Auth::pullFlash('success'));
                BackendTestCase::assertEquals('bimbingan_skripsi', $conn->tables['tugas_akhir'][$seed['ta1Id']]['status']);
                BackendTestCase::assertTrue(count($conn->tables['log_tugas_akhir']) > $logBefore, 'Log penolakan hasil sidang harus tercatat');
            },
        ],
        [
            'id'       => 'TC-DSN-PNSK-012',
            'group'    => 'dosen-penilaian-skripsi',
            'category' => 'Keamanan',
            'priority' => 'P0',
            'target'   => 'DosenPenilaianSkripsiModel::confirmStudentSkripsiResult() (Closure & Decision Guards)',
            'title'    => 'confirmStudentSkripsiResult() menolak terima saat sidang belum ditutup, saat keputusan Tidak Diterima, dan saat sudah berstatus lulus',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                $seed  = seedDosenPenilaianSkripsiState();
                $model = new DosenPenilaianSkripsiModel();
                $userId = '22222222-2222-4222-8222-222222222204';

                // 1) Status sidang_skripsi tetapi belum ada log penutupan penguji -> ditolak
                $rUnclosed = $model->confirmStudentSkripsiResult($seed['ta1Id'], $seed['mhs1Id'], $userId, 'terima');
                BackendTestCase::assertFalse($rUnclosed['success']);
                BackendTestCase::assertContainsString('belum ditutup', $rUnclosed['message']);

                // 2) Keputusan penguji adalah EVENT_RESULT_REJECTED -> mahasiswa dilarang action_type=terima
                $conn->tables['log_tugas_akhir']['log-skripsi-rejected'] = [
                    'id'             => 'log-skripsi-rejected',
                    'tugas_akhir_id' => $seed['ta1Id'],
                    'user_id'        => '22222222-2222-4222-8222-222222222202',
                    'tipe'           => 'skripsi',
                    'aktivitas'      => DosenPenilaianSkripsiModel::EVENT_RESULT_REJECTED,
                    'status_lama'    => 'sidang_skripsi',
                    'status_baru'    => 'bimbingan_skripsi',
                    'keterangan'     => json_encode(['jadwal_id' => $seed['jadwalId'], 'total_score' => 50]),
                    'created_at'     => date('Y-m-d H:i:s'),
                ];
                $rRejected = $model->confirmStudentSkripsiResult($seed['ta1Id'], $seed['mhs1Id'], $userId, 'terima');
                BackendTestCase::assertFalse($rRejected['success']);
                BackendTestCase::assertContainsString('Tidak Diterima', $rRejected['message']);
                BackendTestCase::assertEquals('sidang_skripsi', $conn->tables['tugas_akhir'][$seed['ta1Id']]['status']);

                // 3) Double confirmation guard: status sudah lulus -> ditolak
                $conn->tables['tugas_akhir'][$seed['ta1Id']]['status'] = 'lulus';
                $rDouble = $model->confirmStudentSkripsiResult($seed['ta1Id'], $seed['mhs1Id'], $userId, 'terima');
                BackendTestCase::assertFalse($rDouble['success']);
                BackendTestCase::assertContainsString('sudah dikonfirmasi sebelumnya', $rDouble['message']);
            },
        ],
        [
            'id'       => 'TC-DSN-PNSK-013',
            'group'    => 'dosen-penilaian-skripsi',
            'category' => 'Boundary',
            'priority' => 'P1',
            'target'   => 'DosenPenilaianSkripsiModel::confirmStudentSkripsiResult() (Otorisasi Anggota Kelompok & Validasi Parameter)',
            'title'    => 'confirmStudentSkripsiResult() mengizinkan anggota kelompok_id yang sama mengonfirmasi hasil serta menolak parameter UUID tidak valid',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                $seed = seedDosenPenilaianSkripsiState();
                $conn->tables['tugas_akhir'][$seed['ta1Id']]['status'] = 'revisi_skripsi';
                $conn->tables['jadwal'][$seed['jadwalId']]['status']   = false;
                $conn->tables['log_tugas_akhir']['log-skripsi-group'] = [
                    'id'             => 'log-skripsi-group',
                    'tugas_akhir_id' => $seed['ta1Id'],
                    'user_id'        => '22222222-2222-4222-8222-222222222202',
                    'tipe'           => 'skripsi',
                    'aktivitas'      => DosenPenilaianSkripsiModel::EVENT_RESULT_ACCEPTED,
                    'status_lama'    => 'sidang_skripsi',
                    'status_baru'    => 'revisi_skripsi',
                    'keterangan'     => json_encode(['jadwal_id' => $seed['jadwalId'], 'total_score' => 86]),
                    'created_at'     => date('Y-m-d H:i:s'),
                ];

                $model = new DosenPenilaianSkripsiModel();

                // 1) Parameter UUID tidak valid -> ditolak
                $rBad = $model->confirmStudentSkripsiResult('invalid-ta', $seed['mhs1Id'], '22222222-2222-4222-8222-222222222204', 'terima');
                BackendTestCase::assertFalse($rBad['success']);
                BackendTestCase::assertContainsString('tidak valid', $rBad['message']);

                // 2) Anggota kelompok_id yang sama dapat mengonfirmasi tugas_akhir kelompok
                $groupId = '66666666-6666-4666-8666-666666666601';
                $conn->tables['mahasiswa'][$seed['mhs1Id']]['kelompok_id'] = $groupId;
                $conn->tables['mahasiswa']['55555555-5555-4555-8555-555555555502']['kelompok_id'] = $groupId;

                $rGroup = $model->confirmStudentSkripsiResult(
                    $seed['ta1Id'],
                    '55555555-5555-4555-8555-555555555502',
                    '22222222-2222-4222-8222-222222222205',
                    'terima'
                );
                BackendTestCase::assertTrue($rGroup['success'], 'Anggota kelompok_id yang sama harus diizinkan mengonfirmasi hasil');
                BackendTestCase::assertEquals('lulus', $conn->tables['tugas_akhir'][$seed['ta1Id']]['status']);
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=dosen-penilaian-skripsi';
    require dirname(__DIR__) . '/run.php';
}
