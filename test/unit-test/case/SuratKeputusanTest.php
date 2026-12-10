<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once __DIR__ . '/DosenPenilaianSkripsiTest.php';
require_once dirname(__DIR__, 3) . '/core/SkPdfGenerator.php';
require_once dirname(__DIR__, 3) . '/models/SuratKeputusanModel.php';
require_once dirname(__DIR__, 3) . '/controllers/admin/HasilPenilaianSkripsi.php';

function getSuratKeputusanTestCases(): array
{
    return [
        [
            'id'       => 'TC-SK-001',
            'group'    => 'surat-keputusan',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Rute unduh SK terdaftar di routes/web.php dan RBAC menolak tamu, lintas role, non-panel, dan sesi belum ditutup',
            'target'   => 'routes/web.php, HasilSkripsi::downloadSk(), PenilaianSkripsi::downloadSk(), HasilPenilaianSkripsi::downloadSk()',
            'run'      => function (): void {
                $routesSrc = (string) file_get_contents(dirname(__DIR__, 3) . '/routes/web.php');
                BackendTestCase::assertTrue(
                    str_contains($routesSrc, "Route::get('/mahasiswa/skripsi/hasil/sk', 'mahasiswa/HasilSkripsi@downloadSk');"),
                    'Rute GET /mahasiswa/skripsi/hasil/sk harus terdaftar'
                );
                BackendTestCase::assertTrue(
                    str_contains($routesSrc, "Route::get('/dosen/skripsi/penjadwalan/{id}/nilai/sk/{taId}', 'dosen/PenilaianSkripsi@downloadSk');"),
                    'Rute GET /dosen/skripsi/penjadwalan/{id}/nilai/sk/{taId} harus terdaftar'
                );
                BackendTestCase::assertTrue(
                    str_contains($routesSrc, "Route::get('/{id}/sk', 'admin/HasilPenilaianSkripsi@downloadSk');"),
                    'Rute GET /admin/skripsi/hasil/{id}/sk harus terdaftar'
                );

                // Tamu -> /login
                BackendTestCase::resetState();
                $seed = seedDosenPenilaianSkripsiState();
                BackendTestCase::assertEquals('/login', TestRuntime::run(fn() => (new MahasiswaHasilSkripsiController())->downloadSk())->redirectUrl);
                BackendTestCase::assertEquals('/login', TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->downloadSk($seed['jadwalId'], $seed['ta1Id']))->redirectUrl);
                BackendTestCase::assertEquals('/login', TestRuntime::run(fn() => (new HasilPenilaianSkripsi())->downloadSk($seed['ta1Id']))->redirectUrl);

                // Lintas role -> 403
                BackendTestCase::resetState();
                $seed = seedDosenPenilaianSkripsiState();
                BackendTestCase::loginAs('mahasiswa');
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->downloadSk($seed['jadwalId'], $seed['ta1Id']))->statusCode);
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => (new HasilPenilaianSkripsi())->downloadSk($seed['ta1Id']))->statusCode);

                BackendTestCase::resetState();
                $seed = seedDosenPenilaianSkripsiState();
                BackendTestCase::loginAs('dosen');
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => (new MahasiswaHasilSkripsiController())->downloadSk())->statusCode);
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => (new HasilPenilaianSkripsi())->downloadSk($seed['ta1Id']))->statusCode);

                // Dosen di luar panel (dosen2 bukan penguji/pembimbing pada $seed) -> 403
                BackendTestCase::resetState();
                $seed = seedDosenPenilaianSkripsiState();
                BackendTestCase::loginAs('dosen2');
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->downloadSk($seed['jadwalId'], $seed['ta1Id']))->statusCode);

                // Sesi belum ditutup -> 404 untuk Mahasiswa, Dosen panel, & Admin
                BackendTestCase::resetState();
                $seed = seedDosenPenilaianSkripsiState();
                BackendTestCase::loginAs('mahasiswa');
                BackendTestCase::assertEquals(404, TestRuntime::run(fn() => (new MahasiswaHasilSkripsiController())->downloadSk())->statusCode);

                BackendTestCase::loginAs('dosen');
                BackendTestCase::assertEquals(404, TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->downloadSk($seed['jadwalId'], $seed['ta1Id']))->statusCode);

                BackendTestCase::loginAs('admin');
                BackendTestCase::assertEquals(404, TestRuntime::run(fn() => (new HasilPenilaianSkripsi())->downloadSk($seed['ta1Id']))->statusCode);
            },
        ],
        [
            'id'       => 'TC-SK-002',
            'group'    => 'surat-keputusan',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'SuratKeputusanModel::issueForTask() menerbitkan nomor surat berurutan, idempoten, dan mendukung multi-attempt retake',
            'target'   => 'SuratKeputusanModel::issueForTask(), SuratKeputusanModel::getSkDataForTask()',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                $seed = seedDosenPenilaianSkripsiState();
                $skModel = new SuratKeputusanModel();

                // Attempt #1: Tidak Lulus pada 2026-12-10
                $conn->tables['jadwal'][$seed['jadwalId']]['tanggal'] = '2026-12-10';
                $conn->tables['jadwal'][$seed['jadwalId']]['session_closed'] = '2026-12-10 10:00:00';
                $conn->tables['jadwal'][$seed['jadwalId']]['final_decision'] = 'tidak_lulus';
                $conn->tables['jadwal'][$seed['jadwalId']]['total_score'] = 60;
                $conn->tables['jadwal'][$seed['jadwalId']]['result_snapshot'] = json_encode([
                    'ns'              => 60,
                    'huruf_mutu'      => 'C+',
                    'angka_mutu'      => 2.3,
                    'keputusan_final' => 'Tidak Lulus',
                ]);

                $sk1 = $skModel->issueForTask($seed['jadwalId'], $seed['ta1Id'], null, 'Tidak Lulus');
                BackendTestCase::assertEquals(1, (int) $sk1['nomor_urut']);
                BackendTestCase::assertEquals('001/PAN-TA/TI/2026', $sk1['nomor_surat']);
                BackendTestCase::assertNull($sk1['batas_revisi']);

                // Idempotensi pada (jadwal_id, tugas_akhir_id) yang sama -> tetap nomor urut 1
                $sk1Dup = $skModel->issueForTask($seed['jadwalId'], $seed['ta1Id'], null, 'Tidak Lulus');
                BackendTestCase::assertEquals('001/PAN-TA/TI/2026', $sk1Dup['nomor_surat']);

                // Attempt #2 (Retake pada TA yang sama): Lulus dengan Revisi -> nomor urut 2 & batas_revisi 10 hari kerja
                $jadwal2Id = '16161616-1616-4161-8161-161616161699';
                $conn->tables['jadwal'][$jadwal2Id] = $conn->tables['jadwal'][$seed['jadwalId']];
                $conn->tables['jadwal'][$jadwal2Id]['id'] = $jadwal2Id;
                $conn->tables['jadwal'][$jadwal2Id]['tanggal'] = '2026-12-17';
                $conn->tables['jadwal'][$jadwal2Id]['created_at'] = '2026-12-17 08:00:00';
                $conn->tables['jadwal'][$jadwal2Id]['session_closed'] = '2026-12-17 11:00:00';
                $conn->tables['jadwal'][$jadwal2Id]['final_decision'] = 'lulus_revisi';
                $conn->tables['jadwal'][$jadwal2Id]['total_score'] = 86;
                $conn->tables['jadwal'][$jadwal2Id]['result_snapshot'] = json_encode([
                    'ns'              => 86,
                    'huruf_mutu'      => 'A',
                    'angka_mutu'      => 4.0,
                    'keputusan_final' => 'Lulus dengan Revisi',
                ]);

                $sk2 = $skModel->issueForTask($jadwal2Id, $seed['ta1Id'], null, 'Lulus dengan Revisi');
                BackendTestCase::assertEquals(2, (int) $sk2['nomor_urut']);
                BackendTestCase::assertEquals('002/PAN-TA/TI/2026', $sk2['nomor_surat']);
                BackendTestCase::assertEquals('2026-12-31', $sk2['batas_revisi']); // 10 hari kerja dari Kamis 17 Des 2026 = Kamis 31 Des 2026

                // getSkDataForTask tanpa jadwalId mengembalikan attempt terbaru (002), dengan jadwalId spesifik tetap bisa ambil attempt #1 (001)
                $latest = $skModel->getSkDataForTask($seed['ta1Id']);
                BackendTestCase::assertEquals('002/PAN-TA/TI/2026', $latest['nomor_surat'] ?? null);
                $first = $skModel->getSkDataForTask($seed['ta1Id'], $seed['jadwalId']);
                BackendTestCase::assertEquals('001/PAN-TA/TI/2026', $first['nomor_surat'] ?? null);

                // Verifikasi sambungan penomoran 1 tahun kalender: 2025/2026 genap -> 2026/2027 ganjil berlanjut (003), lalu reset ke 001 pada 2026/2027 genap (2027)
                $taGenap2025Id = '88888888-8888-4888-8888-888888888891';
                $taGenap2026Id = '88888888-8888-4888-8888-888888888892';
                $conn->tables['tahun_akademik'][$taGenap2025Id] = [
                    'id' => $taGenap2025Id, 'tahun' => '2025/2026', 'semester' => 'genap', 'is_active' => false, 'deleted_at' => null,
                ];
                $conn->tables['tahun_akademik'][$taGenap2026Id] = [
                    'id' => $taGenap2026Id, 'tahun' => '2026/2027', 'semester' => 'genap', 'is_active' => false, 'deleted_at' => null,
                ];

                $j2026Genap = '16161616-1616-4161-8161-161616161691';
                $conn->tables['jadwal'][$j2026Genap] = $conn->tables['jadwal'][$seed['jadwalId']];
                $conn->tables['jadwal'][$j2026Genap]['id'] = $j2026Genap;
                $conn->tables['jadwal'][$j2026Genap]['tahun_akademik_id'] = $taGenap2025Id;
                $conn->tables['tugas_akhir'][$seed['ta1Id']]['tahun_akademik_id'] = $taGenap2025Id;
                $skCont = $skModel->issueForTask($j2026Genap, $seed['ta1Id'], null, 'Lulus');
                BackendTestCase::assertEquals(3, (int) $skCont['nomor_urut']);
                BackendTestCase::assertEquals('003/PAN-TA/TI/2026', $skCont['nomor_surat']);

                $j2027Genap = '16161616-1616-4161-8161-161616161692';
                $conn->tables['jadwal'][$j2027Genap] = $conn->tables['jadwal'][$seed['jadwalId']];
                $conn->tables['jadwal'][$j2027Genap]['id'] = $j2027Genap;
                $conn->tables['jadwal'][$j2027Genap]['tahun_akademik_id'] = $taGenap2026Id;
                $conn->tables['tugas_akhir'][$seed['ta1Id']]['tahun_akademik_id'] = $taGenap2026Id;
                $skReset = $skModel->issueForTask($j2027Genap, $seed['ta1Id'], null, 'Lulus');
                BackendTestCase::assertEquals(1, (int) $skReset['nomor_urut']);
                BackendTestCase::assertEquals('001/PAN-TA/TI/2027', $skReset['nomor_surat']);
            },
        ],
        [
            'id'       => 'TC-SK-003',
            'group'    => 'surat-keputusan',
            'category' => 'Boundary',
            'priority' => 'P0',
            'title'    => 'Perhitungan 10 hari kerja melewati akhir pekan dan konversi Terbilang Bahasa Indonesia akurat',
            'target'   => 'SuratKeputusanModel::addBusinessDays(), SkPdfGenerator::toIndonesianTerbilang()',
            'run'      => function (): void {
                // Kamis 2026-12-10 + 10 hari kerja = Kamis 2026-12-24
                BackendTestCase::assertEquals('2026-12-24', SuratKeputusanModel::addBusinessDays('2026-12-10', 10));
                // Jumat 2026-12-11 + 10 hari kerja = Jumat 2026-12-25
                BackendTestCase::assertEquals('2026-12-25', SuratKeputusanModel::addBusinessDays('2026-12-11', 10));
                // 0 hari kerja -> null
                BackendTestCase::assertNull(SuratKeputusanModel::addBusinessDays('2026-12-10', 0));

                BackendTestCase::assertEquals('Delapan Puluh Enam', SkPdfGenerator::toIndonesianTerbilang(86));
                BackendTestCase::assertEquals('Seratus', SkPdfGenerator::toIndonesianTerbilang(100));
                BackendTestCase::assertEquals('Delapan Puluh Enam Koma Lima', SkPdfGenerator::toIndonesianTerbilang(86.5));
                BackendTestCase::assertEquals('Tujuh Puluh Lima Koma Dua Lima', SkPdfGenerator::toIndonesianTerbilang(75.25));
                BackendTestCase::assertEquals('Nol', SkPdfGenerator::toIndonesianTerbilang(0));

                BackendTestCase::assertEquals(2026, SuratKeputusanModel::resolveCalendarYear('2025/2026', 'genap'));
                BackendTestCase::assertEquals(2026, SuratKeputusanModel::resolveCalendarYear('2026/2027', 'ganjil'));
                BackendTestCase::assertEquals(2027, SuratKeputusanModel::resolveCalendarYear('2026/2027', 'genap'));
                BackendTestCase::assertEquals(2028, SuratKeputusanModel::resolveCalendarYear('2027/2028', 'genap'));

                $filename = SkPdfGenerator::buildFilename([
                    'nomor_urut'     => 1,
                    'nomor_surat'    => '001/PAN-TA/TI/2027',
                    'tahun'          => 2027,
                    'nim_mahasiswa'  => '2507411004',
                    'session_closed' => '2027-01-24 11:05:24',
                ]);
                BackendTestCase::assertEquals('001-SK-Sidang-Skripsi-2027-2507411004-20270124110524.pdf', $filename);
            },
        ],
        [
            'id'       => 'TC-SK-004',
            'group'    => 'surat-keputusan',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'SkPdfGenerator merender HTML & PDF valid untuk Lulus dengan Revisi (10 hari kerja), Lulus (0 hari kerja), Tidak Lulus, serta seluruh role dapat mengunduh',
            'target'   => 'SkPdfGenerator::renderHtml(), SkPdfGenerator::renderPdfBytes(), closeSession()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $seed = seedDosenPenilaianSkripsiState();

                // 1) Render HTML untuk 3 varian keputusan + uji escaping XSS
                $base = [
                    'nomor_surat'    => '001/PAN-TA/TI/2026',
                    'nama_mahasiswa' => 'Andi <script>alert(1)</script>',
                    'nim_mahasiswa'  => '2107411001',
                    'judul_skripsi'  => 'Sistem SK & PDF Aman',
                    'ns'             => 86,
                    'huruf_mutu'     => 'A',
                    'jadwal_tanggal' => '2026-12-10',
                    'ketua_nama'     => 'Dr. Ketua Sidang',
                    'ketua_nip'      => '198001012010011001',
                    'tahun_pedoman'  => 2027,
                ];

                // Lulus dengan Revisi -> 10 hari kerja & coret Tidak Lulus
                $htmlRevisi = SkPdfGenerator::renderHtml(array_merge($base, [
                    'is_lulus'     => true,
                    'is_revisi'    => true,
                    'batas_revisi' => '2026-12-24',
                ]));
                BackendTestCase::assertContainsString('001/PAN-TA/TI/2026', $htmlRevisi);
                BackendTestCase::assertContainsString('Pedoman skripsi Jurusan Teknik Informatika dan Komputer Tahun 2027', $htmlRevisi);
                BackendTestCase::assertContainsString('Andi &lt;script&gt;alert(1)&lt;/script&gt;', $htmlRevisi);
                BackendTestCase::assertContainsString('<div class="nilai-box-1">86</div>', $htmlRevisi);
                BackendTestCase::assertFalse(str_contains($htmlRevisi, '86 (A)'), 'Huruf mutu tidak boleh ditampilkan pada nilai SK');
                BackendTestCase::assertContainsString('Delapan Puluh Enam', $htmlRevisi);
                BackendTestCase::assertContainsString('<span>Lulus</span> / <span class="strike">Tidak Lulus</span>', $htmlRevisi);
                BackendTestCase::assertContainsString('10 hari kerja', $htmlRevisi);
                BackendTestCase::assertContainsString('Desember', $htmlRevisi);
                BackendTestCase::assertContainsString('2026', $htmlRevisi);

                // Lulus murni (tanpa revisi) -> 0 hari kerja
                $htmlLulus = SkPdfGenerator::renderHtml(array_merge($base, [
                    'is_lulus'     => true,
                    'is_revisi'    => false,
                    'batas_revisi' => null,
                ]));
                BackendTestCase::assertContainsString('0 hari kerja', $htmlLulus);

                // Tidak Lulus -> coret Lulus & - hari kerja
                $htmlFail = SkPdfGenerator::renderHtml(array_merge($base, [
                    'is_lulus'     => false,
                    'is_revisi'    => false,
                    'ns'           => 55,
                    'huruf_mutu'   => 'D',
                    'batas_revisi' => null,
                ]));
                BackendTestCase::assertContainsString('<span class="strike">Lulus</span> / <span>Tidak Lulus</span>', $htmlFail);
                BackendTestCase::assertContainsString('- hari kerja', $htmlFail);
                BackendTestCase::assertContainsString('Lima Puluh Lima', $htmlFail);

                // 2) Render binary PDF nyata via Dompdf (%PDF-)
                $pdfBytes = SkPdfGenerator::renderPdfBytes(array_merge($base, [
                    'is_lulus'     => true,
                    'is_revisi'    => true,
                    'batas_revisi' => '2026-12-24',
                ]));
                BackendTestCase::assertTrue(str_starts_with($pdfBytes, '%PDF-'), 'Output Dompdf harus diawali header %PDF-');

                // 3) Integrasi end-to-end penutupan sesi oleh Ketua -> Mahasiswa, Dosen Panel, & Admin dapat mengunduh PDF SK
                BackendTestCase::loginAs('dosen');
                TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->start($seed['jadwalId']));
                $_POST = [
                    'scores'   => [$seed['ta1Id'] => [$seed['comp1Id'] => '36', $seed['comp2Id'] => '54']],
                    'revision' => [$seed['ta1Id'] => 'Perbaiki daftar pustaka.'],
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

                // Dosen panel (ketua / pembimbing / penguji) download SK
                $rDosen = TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->downloadSk($seed['jadwalId'], $seed['ta1Id']));
                BackendTestCase::assertEquals(200, $rDosen->statusCode);
                BackendTestCase::assertTrue(str_starts_with($rDosen->body, '%PDF-'));

                // Mahasiswa download SK
                BackendTestCase::loginAs('mahasiswa');
                $rMhs = TestRuntime::run(fn() => (new MahasiswaHasilSkripsiController())->downloadSk());
                BackendTestCase::assertEquals(200, $rMhs->statusCode);
                BackendTestCase::assertTrue(str_starts_with($rMhs->body, '%PDF-'));

                // Admin download SK
                BackendTestCase::loginAs('admin');
                $rAdmin = TestRuntime::run(fn() => (new HasilPenilaianSkripsi())->downloadSk($seed['ta1Id']));
                BackendTestCase::assertEquals(200, $rAdmin->statusCode);
                BackendTestCase::assertTrue(str_starts_with($rAdmin->body, '%PDF-'));
            },
        ],
    ];
}
