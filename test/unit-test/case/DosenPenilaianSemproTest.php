<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/dosen/PenilaianSempro.php';
require_once dirname(__DIR__, 3) . '/controllers/mahasiswa/HasilSempro.php';
require_once dirname(__DIR__, 3) . '/models/DosenPenilaianSemproModel.php';

function seedDosenPenilaianSemproState(string $tanggal = '2025-01-10', string $waktuMulai = '08:00'): array
{
    global $conn;
    $now       = date('Y-m-d H:i:s');
    $tahunId   = '88888888-8888-4888-8888-888888888801';
    $mhs1Id    = '55555555-5555-4555-8555-555555555501';
    $dosen1Id  = '44444444-4444-4444-8444-444444444401'; // user login 'dosen' (Ketua Penguji)
    $dosen2Id  = '44444444-4444-4444-8444-444444444402'; // Anggota Penguji
    $dosen3Id  = '44444444-4444-4444-8444-444444444409'; // Bukan Penguji (IDOR test)
    $taId      = '77777777-7777-4777-8777-777777777701';
    $jadwalId  = '99999999-9999-4999-8999-999999999921';
    $pembId    = '66666666-6666-4666-8666-666666666601';
    $comp1Id   = 'aaaaaaa1-aaaa-4aaa-8aaa-aaaaaaaaaa01';
    $comp2Id   = 'aaaaaaa1-aaaa-4aaa-8aaa-aaaaaaaaaa02';
    $rubrikId  = '99999999-9999-4999-8999-999999999901';

    $conn->tables['tahun_akademik'][$tahunId]['min_sempro'] = 375;
    $conn->tables['komponen_penilaian'][$comp1Id] = [
        'id'         => $comp1Id,
        'rubrik_id'  => $rubrikId,
        'nama'       => 'Sistematika Proposal',
        'bobot'      => 0.5,
        'max_nilai'  => 5,
        'created_at' => $now,
        'updated_at' => null,
        'deleted_at' => null,
    ];
    $conn->tables['komponen_penilaian'][$comp2Id] = [
        'id'         => $comp2Id,
        'rubrik_id'  => $rubrikId,
        'nama'       => 'Tanya Jawab',
        'bobot'      => 0.5,
        'max_nilai'  => 5,
        'created_at' => $now,
        'updated_at' => null,
        'deleted_at' => null,
    ];

    $conn->tables['dosen'][$dosen3Id] = [
        'id'             => $dosen3Id,
        'user_id'        => '22222222-2222-4222-8222-222222222299',
        'prodi_id'       => '11111111-1111-4111-8111-111111111101',
        'nip'            => '199101012020011009',
        'nidn'           => '0001019109',
        'nama_lengkap'   => 'Dosen Non Penguji',
        'gelar_depan'    => 'Ir.',
        'gelar_belakang' => 'M.T.',
        'created_at'     => $now,
        'deleted_at'     => null,
    ];

    $conn->tables['pembimbing'][$pembId] = [
        'id'           => $pembId,
        'dosen_id'     => $dosen2Id,
        'mahasiswa_id' => $mhs1Id,
        'created_at'   => $now,
        'deleted_at'   => null,
    ];

    $conn->tables['tugas_akhir'][$taId] = [
        'id'                  => $taId,
        'mahasiswa_id'        => $mhs1Id,
        'topik_dosen_id'      => null,
        'judul'               => 'Evaluasi Kinerja Layanan Penilaian Seminar Proposal',
        'sub_judul'           => 'Studi Kasus SPIRIT',
        'abstrak'             => 'Abstrak',
        'sumber_referensi'    => '[]',
        'type'                => 'mandiri',
        'dosen_pembimbing_id' => $dosen2Id,
        'tahun_akademik_id'   => $tahunId,
        'status'              => 'seminar_proposal',
        'created_at'          => $now,
        'updated_at'          => $now,
        'deleted_at'          => null,
    ];

    for ($i = 1; $i <= 3; $i++) {
        $bid = sprintf('bbbbbbb4-bbbb-4bbb-8bbb-0000000000%02d', $i);
        $conn->tables['bimbingan'][$bid] = [
            'id'                => $bid,
            'pembimbing_id'     => $pembId,
            'tugas_akhir_id'    => $taId,
            'tahun_akademik_id' => $tahunId,
            'tahapan'           => $i,
            'status'            => 'diterima',
            'tipe'              => 'sempro',
            'tanggal_bimbingan' => '2025-01-0' . $i,
            'topik_bimbingan'   => 'Bimbingan Sempro ' . $i,
            'catatan'           => null,
            'created_at'        => $now,
            'updated_at'        => $now,
            'deleted_at'        => null,
        ];
    }

    $conn->tables['jadwal'][$jadwalId] = [
        'id'                => $jadwalId,
        'tugas_akhir_id'    => $taId,
        'lokasi_id'         => 3,
        'status'            => true,
        'type'              => 'sempro',
        'tahun_akademik_id' => $tahunId,
        'tanggal'           => $tanggal,
        'waktu_mulai'       => $waktuMulai,
        'waktu_selesai'     => '10:00',
        'created_at'        => $now,
        'updated_at'        => null,
        'deleted_at'        => null,
    ];

    $conn->tables['penguji']['pg-dsn-chair'] = [
        'id'             => 'pg-dsn-chair',
        'tugas_akhir_id' => $taId,
        'dosen_id'       => $dosen1Id,
        'kategori'       => 'sempro',
        'peran'          => 'ketua',
        'created_at'     => $now,
        'deleted_at'     => null,
    ];
    $conn->tables['penguji']['pg-dsn-member'] = [
        'id'             => 'pg-dsn-member',
        'tugas_akhir_id' => $taId,
        'dosen_id'       => $dosen2Id,
        'kategori'       => 'sempro',
        'peran'          => 'anggota',
        'created_at'     => $now,
        'deleted_at'     => null,
    ];

    return compact('tahunId', 'mhs1Id', 'dosen1Id', 'dosen2Id', 'dosen3Id', 'taId', 'jadwalId', 'comp1Id', 'comp2Id');
}

function getDosenPenilaianSemproTestCases(): array
{
    return [
        [
            'id'       => 'TC-DSN-PNS-001',
            'group'    => 'dosen-penilaian-sempro',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'RBAC DosenPenilaianSemproController (/login, 403 non-dosen)',
            'target'   => 'DosenPenilaianSemproController::__construct()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $g1 = TestRuntime::run(fn () => new DosenPenilaianSemproController());
                BackendTestCase::assertEquals('/login', $g1->redirectUrl);

                foreach (['admin', 'mahasiswa'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);
                    $r1 = TestRuntime::run(fn () => new DosenPenilaianSemproController());
                    BackendTestCase::assertEquals(403, $r1->statusCode);
                }
            },
        ],
        [
            'id'       => 'TC-DSN-PNS-002',
            'group'    => 'dosen-penilaian-sempro',
            'category' => 'Keamanan',
            'priority' => 'P0',
            'title'    => 'Anti-IDOR & hak Ketua Penguji: non-penguji ditolak 403, dan Anggota Penguji ditolak 403 saat start/saveDraft/close',
            'target'   => 'DosenPenilaianSemproController::index(), start(), saveDraft(), close()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $ids = seedDosenPenilaianSemproState();

                // 1. Dosen non-penguji (dosen3) -> 403 pada index() dan start()
                $_SESSION['auth'] = [
                    'id'    => '22222222-2222-4222-8222-222222222299',
                    'email' => 'nonpenguji@spirit.ac.id',
                    'role'  => 'dosen',
                ];
                $resNonExaminerIdx = TestRuntime::run(fn () => (new DosenPenilaianSemproController())->index($ids['jadwalId']));
                BackendTestCase::assertEquals(403, $resNonExaminerIdx->statusCode);

                $resNonExaminerStart = TestRuntime::run(fn () => (new DosenPenilaianSemproController())->start($ids['jadwalId']));
                BackendTestCase::assertEquals(403, $resNonExaminerStart->statusCode);

                // 2. Ubah dosen1 menjadi Anggota Penguji -> index() boleh (200), namun start/saveDraft/close ditolak 403
                $GLOBALS['conn']->tables['penguji']['pg-dsn-chair']['peran'] = 'anggota';
                $GLOBALS['conn']->tables['penguji']['pg-dsn-member']['peran'] = 'ketua';
                BackendTestCase::loginAs('dosen');

                $session = (new DosenPenilaianSemproModel())->getGradingSession($ids['jadwalId'], $ids['dosen1Id']);
                BackendTestCase::assertTrue($session['authorized']);
                BackendTestCase::assertFalse($session['isChair']);

                $resMemberIdx = TestRuntime::run(fn () => (new DosenPenilaianSemproController())->index($ids['jadwalId']));
                BackendTestCase::assertEquals(200, $resMemberIdx->statusCode);

                $resMemberStart = TestRuntime::run(fn () => (new DosenPenilaianSemproController())->start($ids['jadwalId']));
                BackendTestCase::assertEquals(403, $resMemberStart->statusCode);

                $resMemberDraft = TestRuntime::run(fn () => (new DosenPenilaianSemproController())->saveDraft($ids['jadwalId']));
                BackendTestCase::assertEquals(403, $resMemberDraft->statusCode);

                $resMemberClose = TestRuntime::run(fn () => (new DosenPenilaianSemproController())->close($ids['jadwalId']));
                BackendTestCase::assertEquals(403, $resMemberClose->statusCode);
            },
        ],
        [
            'id'       => 'TC-DSN-PNS-003',
            'group'    => 'dosen-penilaian-sempro',
            'category' => 'Boundary',
            'priority' => 'P0',
            'title'    => 'start() menolak sebelum waktu mulai, berhasil memulai sesi oleh Ketua Penguji, dan menolak start ulang',
            'target'   => 'DosenPenilaianSemproController::start(), DosenPenilaianSemproModel::startSession()',
            'run'      => function (): void {
                // 1. Jadwal masa depan -> ditolak
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                $idsFuture = seedDosenPenilaianSemproState('2099-12-31', '14:00');

                $resEarly = TestRuntime::run(fn () => (new DosenPenilaianSemproController())->start($idsFuture['jadwalId']));
                BackendTestCase::assertEquals('/dosen/sempro/penjadwalan/' . $idsFuture['jadwalId'] . '/nilai', $resEarly->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'baru dapat dimulai'));

                // 2. Waktu sudah tercapai -> berhasil memulai sesi
                $GLOBALS['conn']->tables['jadwal'][$idsFuture['jadwalId']]['tanggal'] = '2025-01-10';
                $resStart = TestRuntime::run(fn () => (new DosenPenilaianSemproController())->start($idsFuture['jadwalId']));
                BackendTestCase::assertEquals('/dosen/sempro/penjadwalan/' . $idsFuture['jadwalId'] . '/nilai', $resStart->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('success'), 'berhasil dimulai'));

                $session = (new DosenPenilaianSemproModel())->getGradingSession($idsFuture['jadwalId'], $idsFuture['dosen1Id']);
                BackendTestCase::assertTrue($session['isStarted']);
                BackendTestCase::assertFalse($session['isClosed']);

                // 3. Start ulang -> ditolak
                $resAgain = TestRuntime::run(fn () => (new DosenPenilaianSemproController())->start($idsFuture['jadwalId']));
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'sudah dimulai'));
            },
        ],
        [
            'id'       => 'TC-DSN-PNS-004',
            'group'    => 'dosen-penilaian-sempro',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'saveDraft() menolak sebelum sesi dimulai, memvalidasi rentang nilai, dan menyimpan draft penilaian saat sesi berjalan',
            'target'   => 'DosenPenilaianSemproController::saveDraft(), DosenPenilaianSemproModel::saveDraft()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                $ids = seedDosenPenilaianSemproState();
                $dosenUid = (string) Auth::user()['id'];

                // 1. Sebelum sesi dimulai -> ditolak
                $_POST = [
                    'scores'   => [$ids['taId'] => [$ids['comp1Id'] => '4']],
                    'revision' => [$ids['taId'] => 'Catatan awal'],
                ];
                $resNotStarted = TestRuntime::run(fn () => (new DosenPenilaianSemproController())->saveDraft($ids['jadwalId']));
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'belum dimulai'));

                // 2. Mulai sesi lalu uji nilai negatif -> ditolak
                (new DosenPenilaianSemproModel())->startSession($ids['jadwalId'], $ids['dosen1Id'], $dosenUid);
                $_POST['scores'][$ids['taId']][$ids['comp1Id']] = '-5';
                $resNeg = TestRuntime::run(fn () => (new DosenPenilaianSemproController())->saveDraft($ids['jadwalId']));
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), '1 hingga 5'));

                // 3. Simpan draft valid -> tersimpan pada nilai_sempro
                $_POST = [
                    'scores'   => [$ids['taId'] => [$ids['comp1Id'] => '4', $ids['comp2Id'] => '']],
                    'revision' => [$ids['taId'] => 'Lengkapi diagram alur.'],
                ];
                $resOk = TestRuntime::run(fn () => (new DosenPenilaianSemproController())->saveDraft($ids['jadwalId']));
                BackendTestCase::assertEquals('/dosen/sempro/penjadwalan/' . $ids['jadwalId'] . '/nilai', $resOk->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('success'), 'berhasil disimpan'));

                $session = (new DosenPenilaianSemproModel())->getGradingSession($ids['jadwalId'], $ids['dosen1Id']);
                BackendTestCase::assertEquals('4', $session['session']['members'][0]['scores'][$ids['comp1Id']]);
                BackendTestCase::assertEquals('Lengkapi diagram alur.', $session['session']['members'][0]['revision']);
            },
        ],
        [
            'id'       => 'TC-DSN-PNS-005',
            'group'    => 'dosen-penilaian-sempro',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'close() mewajibkan seluruh komponen terisi, memfinalisasi Diterima (revisi_proposal), menutup jadwal, dan mengunci ubahan ulang',
            'target'   => 'DosenPenilaianSemproController::close(), DosenPenilaianSemproModel::closeSession()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                $ids = seedDosenPenilaianSemproState();
                $dosenUid = (string) Auth::user()['id'];

                (new DosenPenilaianSemproModel())->startSession($ids['jadwalId'], $ids['dosen1Id'], $dosenUid);

                // 1. Komponen kedua kosong -> ditolak
                $_POST = [
                    'scores'   => [$ids['taId'] => [$ids['comp1Id'] => '4', $ids['comp2Id'] => '']],
                    'revision' => [$ids['taId'] => 'Revisi minor'],
                ];
                $resIncomplete = TestRuntime::run(fn () => (new DosenPenilaianSemproController())->close($ids['jadwalId']));
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'wajib diisi'));

                // 2. Lengkap (4*50) + (4*50) = 400 (>= min_sempro 375) -> Diterima & status revisi_proposal
                $_POST['scores'][$ids['taId']][$ids['comp2Id']] = '4';
                $resClose = TestRuntime::run(fn () => (new DosenPenilaianSemproController())->close($ids['jadwalId']));
                BackendTestCase::assertEquals('/dosen/sempro/penjadwalan/' . $ids['jadwalId'] . '/nilai', $resClose->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('success'), 'berhasil ditutup'));

                BackendTestCase::assertEquals('revisi_proposal', $GLOBALS['conn']->tables['tugas_akhir'][$ids['taId']]['status']);
                BackendTestCase::assertFalse($GLOBALS['conn']->tables['jadwal'][$ids['jadwalId']]['status']);

                // 3. saveDraft & close ulang -> ditolak karena sesi sudah ditutup
                $resAfterDraft = TestRuntime::run(fn () => (new DosenPenilaianSemproController())->saveDraft($ids['jadwalId']));
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'sudah ditutup'));
            },
        ],
        [
            'id'       => 'TC-DSN-PNS-006',
            'group'    => 'dosen-penilaian-sempro',
            'category' => 'Boundary',
            'priority' => 'P0',
            'title'    => 'close() dengan skor < min_sempro memfinalisasi Tidak Diterima, mengembalikan status bimbingan_proposal, dan menghitung min_bimbingan_baru = bimbingan + 1',
            'target'   => 'DosenPenilaianSemproModel::closeSession()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                $ids = seedDosenPenilaianSemproState();
                $dosenUid = (string) Auth::user()['id'];

                $model = new DosenPenilaianSemproModel();
                $model->startSession($ids['jadwalId'], $ids['dosen1Id'], $dosenUid);
                $summary = $model->closeSession(
                    $ids['jadwalId'],
                    $ids['dosen1Id'],
                    $dosenUid,
                    [$ids['taId'] => [$ids['comp1Id'] => '3', $ids['comp2Id'] => '3']], // (3*50)+(3*50) = 300 < 375
                    [$ids['taId'] => 'Perlu perbaikan mendalam pada metodologi.']
                );

                BackendTestCase::assertEquals(1, count($summary));
                BackendTestCase::assertEquals(300.0, (float) $summary[0]['total_score']);
                BackendTestCase::assertEquals('Tidak Diterima', $summary[0]['status']);
                BackendTestCase::assertEquals('bimbingan_proposal', $summary[0]['new_ta_status']);
                BackendTestCase::assertEquals(3, $summary[0]['bimbingan_sebelum']);
                BackendTestCase::assertEquals(4, $summary[0]['min_bimbingan_baru']);
                BackendTestCase::assertEquals('bimbingan_proposal', $GLOBALS['conn']->tables['tugas_akhir'][$ids['taId']]['status']);
            },
        ],
        [
            'id'       => 'TC-DSN-PNS-007',
            'group'    => 'dosen-penilaian-sempro',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'HasilSempro (Mahasiswa) menyembunyikan skor sebelum sesi ditutup dan menampilkan hasil lengkap setelah Ketua Penguji menutup sesi',
            'target'   => 'DosenPenilaianSemproModel::getStudentSemproResult(), HasilSempro::index()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $ids = seedDosenPenilaianSemproState();
                $model = new DosenPenilaianSemproModel();
                $dosenUid = '22222222-2222-4222-8222-222222222202';

                // 1. Sebelum sesi ditutup -> sessionClosed = false, status Menunggu, total 0
                $before = $model->getStudentSemproResult($ids['mhs1Id']);
                BackendTestCase::assertNotNull($before);
                BackendTestCase::assertFalse($before['sessionClosed']);
                BackendTestCase::assertEquals('Menunggu', $before['result']['status']);
                BackendTestCase::assertEquals(0.0, (float) $before['result']['total']);

                // 2. Ketua Penguji memulai dan menutup sesi dengan nilai (5*50) + (4*50) = 450 (>= 375)
                $model->startSession($ids['jadwalId'], $ids['dosen1Id'], $dosenUid);
                $model->closeSession(
                    $ids['jadwalId'],
                    $ids['dosen1Id'],
                    $dosenUid,
                    [$ids['taId'] => [$ids['comp1Id'] => '5', $ids['comp2Id'] => '4']],
                    [$ids['taId'] => 'Rapikan tabel pengujian Bab III.']
                );

                // 3. Setelah sesi ditutup -> hasil lengkap tampil pada model & controller HasilSempro mahasiswa
                $after = $model->getStudentSemproResult($ids['mhs1Id']);
                BackendTestCase::assertNotNull($after);
                BackendTestCase::assertTrue($after['sessionClosed']);
                BackendTestCase::assertEquals('Diterima', $after['result']['status']);
                BackendTestCase::assertEquals(450.0, (float) $after['result']['total']);
                BackendTestCase::assertEquals('Rapikan tabel pengujian Bab III.', $after['result']['revision']);

                BackendTestCase::loginAs('mahasiswa');
                $_GET = [];
                $resView = TestRuntime::run(fn () => (new HasilSempro())->index());
                BackendTestCase::assertEquals(200, $resView->statusCode);
                BackendTestCase::assertTrue(str_contains($resView->body, 'Rapikan tabel pengujian Bab III.'));
            },
        ],
        [
            'id'       => 'TC-DSN-PNS-008',
            'group'    => 'dosen-penilaian-sempro',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'status() mengembalikan JSON skor dan catatan revisi terbaru secara langsung untuk Anggota Penguji serta menolak 404/403 untuk UUID tidak valid atau non-penguji',
            'target'   => 'DosenPenilaianSemproController::status()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $ids = seedDosenPenilaianSemproState();
                BackendTestCase::loginAs('dosen');

                // 1. UUID tidak valid -> 404 JSON
                $resInvalid = TestRuntime::run(fn () => (new DosenPenilaianSemproController())->status('bukan-uuid'));
                BackendTestCase::assertEquals(404, $resInvalid->statusCode);
                $jsonInvalid = json_decode($resInvalid->body, true);
                BackendTestCase::assertTrue(is_array($jsonInvalid));
                BackendTestCase::assertFalse((bool) ($jsonInvalid['ok'] ?? true));

                // 2. Dosen non-penguji (IDOR) -> 403 JSON
                $_SESSION['auth'] = [
                    'id'    => '22222222-2222-4222-8222-222222222299',
                    'email' => 'nonpenguji@spirit.ac.id',
                    'role'  => 'dosen',
                ];
                $resNonExaminer = TestRuntime::run(fn () => (new DosenPenilaianSemproController())->status($ids['jadwalId']));
                BackendTestCase::assertEquals(403, $resNonExaminer->statusCode);
                $jsonNonExaminer = json_decode($resNonExaminer->body, true);
                BackendTestCase::assertTrue(is_array($jsonNonExaminer));
                BackendTestCase::assertFalse((bool) ($jsonNonExaminer['ok'] ?? true));

                // 3. Ketua memulai sesi dan menyimpan draft penilaian + catatan revisi
                BackendTestCase::loginAs('dosen');
                $dosenUid = (string) Auth::user()['id'];
                (new DosenPenilaianSemproModel())->startSession($ids['jadwalId'], $ids['dosen1Id'], $dosenUid);
                $_POST = [
                    'scores'   => [$ids['taId'] => [$ids['comp1Id'] => '4', $ids['comp2Id'] => '']],
                    'revision' => [$ids['taId'] => 'Lengkapi diagram alur.'],
                ];
                TestRuntime::run(fn () => (new DosenPenilaianSemproController())->saveDraft($ids['jadwalId']));
                Auth::pullFlash('success');

                // 4. Switch sesi aktif ke Anggota Penguji (dosen2) -> segera menerima skor & catatan tanpa jeda/reset
                $_SESSION['auth'] = [
                    'id'    => '22222222-2222-4222-8222-222222222203',
                    'email' => 'dosen2@spirit.ac.id',
                    'role'  => 'dosen',
                ];

                $resImmediate = TestRuntime::run(fn () => (new DosenPenilaianSemproController())->status($ids['jadwalId']));
                BackendTestCase::assertEquals(200, $resImmediate->statusCode);
                $headersJoined = strtolower(implode("\n", $resImmediate->headers));
                BackendTestCase::assertContainsString('content-type: application/json', $headersJoined);
                BackendTestCase::assertContainsString('no-store', $headersJoined);

                $payload = json_decode($resImmediate->body, true);
                BackendTestCase::assertTrue((bool) ($payload['ok'] ?? false));
                BackendTestCase::assertFalse((bool) ($payload['is_chair'] ?? true));
                BackendTestCase::assertTrue((bool) ($payload['is_started'] ?? false));
                BackendTestCase::assertFalse((bool) ($payload['is_closed'] ?? true));
                BackendTestCase::assertFalse((bool) ($payload['delay_pending'] ?? true));
                BackendTestCase::assertEquals(0, (int) ($payload['view_delay_seconds'] ?? -1));
                BackendTestCase::assertFalse((bool) ($payload['members'][0]['revision_hidden_by_delay'] ?? true));
                BackendTestCase::assertEquals('4', (string) ($payload['members'][0]['scores'][$ids['comp1Id']] ?? ''));
                BackendTestCase::assertEquals('Lengkapi diagram alur.', (string) ($payload['members'][0]['revision'] ?? ''));
                BackendTestCase::assertEquals(200.0, (float) ($payload['members'][0]['total_score'] ?? 0));
                BackendTestCase::assertEquals(1, (int) ($payload['members'][0]['filled_count'] ?? 0));

                // 5. Ketua memperbarui draft dengan skor kedua dan catatan revisi baru -> status() langsung mengembalikan pembaruan
                BackendTestCase::loginAs('dosen');
                $_POST = [
                    'scores'   => [$ids['taId'] => [$ids['comp1Id'] => '5', $ids['comp2Id'] => '3']],
                    'revision' => [$ids['taId'] => 'Perbaiki rumusan masalah dan metode.'],
                ];
                TestRuntime::run(fn () => (new DosenPenilaianSemproController())->saveDraft($ids['jadwalId']));
                Auth::pullFlash('success');

                $_SESSION['auth'] = [
                    'id'    => '22222222-2222-4222-8222-222222222203',
                    'email' => 'dosen2@spirit.ac.id',
                    'role'  => 'dosen',
                ];
                $resUpdated = TestRuntime::run(fn () => (new DosenPenilaianSemproController())->status($ids['jadwalId']));
                BackendTestCase::assertEquals(200, $resUpdated->statusCode);
                $payloadUpdated = json_decode($resUpdated->body, true);
                BackendTestCase::assertFalse((bool) ($payloadUpdated['delay_pending'] ?? true));
                BackendTestCase::assertEquals('5', (string) ($payloadUpdated['members'][0]['scores'][$ids['comp1Id']] ?? ''));
                BackendTestCase::assertEquals('3', (string) ($payloadUpdated['members'][0]['scores'][$ids['comp2Id']] ?? ''));
                BackendTestCase::assertEquals('Perbaiki rumusan masalah dan metode.', (string) ($payloadUpdated['members'][0]['revision'] ?? ''));
                BackendTestCase::assertEquals(400.0, (float) ($payloadUpdated['members'][0]['total_score'] ?? 0));
                BackendTestCase::assertEquals(2, (int) ($payloadUpdated['members'][0]['filled_count'] ?? 0));
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=dosen-penilaian-sempro';
    require dirname(__DIR__) . '/run.php';
}
