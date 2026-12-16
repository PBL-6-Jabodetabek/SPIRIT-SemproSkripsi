<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once __DIR__ . '/AdminPenilaianSemproTest.php';
require_once __DIR__ . '/AdminPenilaianSkripsiTest.php';
require_once dirname(__DIR__, 3) . '/core/XlsxExporter.php';
require_once dirname(__DIR__, 3) . '/models/AdminHasilPenilaianSempro.php';
require_once dirname(__DIR__, 3) . '/models/AdminPenilaianSemproModel.php';
require_once dirname(__DIR__, 3) . '/models/AdminHasilPenilaianSkripsi.php';
require_once dirname(__DIR__, 3) . '/models/AdminPenilaianSkripsiModel.php';
require_once dirname(__DIR__, 3) . '/controllers/admin/HasilPenilaianSempro.php';
require_once dirname(__DIR__, 3) . '/controllers/admin/PenilaianSempro.php';
require_once dirname(__DIR__, 3) . '/controllers/admin/HasilPenilaianSkripsi.php';
require_once dirname(__DIR__, 3) . '/controllers/admin/PenilaianSkripsi.php';

/**
 * Helper to unpack a pure-PHP ZIP archive into `[entryName => rawContent]` without `ext-zip`.
 *
 * @param string $zipBytes
 * @return array<string, string>
 */
function unpackZipEntriesForTest(string $zipBytes): array
{
    $entries = [];
    $offset = 0;
    $len = strlen($zipBytes);

    while ($offset + 30 <= $len) {
        $sig = substr($zipBytes, $offset, 4);
        if ($sig !== "PK\x03\x04") {
            break;
        }
        $header = unpack('Vsig/vver/vflag/vmethod/vmtime/vmdate/Vcrc/Vcsize/Vusize/vnamelen/vextralen', substr($zipBytes, $offset, 30));
        $nameStart = $offset + 30;
        $name = substr($zipBytes, $nameStart, (int) $header['namelen']);
        $dataStart = $nameStart + (int) $header['namelen'] + (int) $header['extralen'];
        $compressed = substr($zipBytes, $dataStart, (int) $header['csize']);

        if ((int) $header['method'] === 8) {
            $raw = gzinflate($compressed);
            BackendTestCase::assertTrue($raw !== false, "gzinflate gagal untuk entry {$name}");
        } else {
            $raw = $compressed;
        }

        $entries[$name] = (string) $raw;
        $offset = $dataStart + (int) $header['csize'];
    }

    return $entries;
}

function getSemproExportTestCases(): array
{
    return [
        [
            'id'       => 'TC-EXP-001',
            'group'    => 'sempro-export',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'XlsxExporter menghasilkan paket OOXML .xlsx valid dengan 14 kolom (No., NIM, Tahun Ajaran, ...), format angka & teks, escaping XML, dan dataset kosong',
            'target'   => 'core/XlsxExporter.php',
            'run'      => function (): void {
                BackendTestCase::assertEquals('2026/2027 Genap', XlsxExporter::formatTahunAjaran(2026, 'genap'));
                BackendTestCase::assertEquals('2020/2021 Ganjil', XlsxExporter::formatTahunAjaran('2020', 'ganjil'));
                BackendTestCase::assertEquals('2026/2027 Genap', XlsxExporter::formatTahunAjaran('2026/2027', 'GENAP'));
                BackendTestCase::assertEquals('-', XlsxExporter::formatTahunAjaran(null, 'ganjil'));

                $fixedNow = new DateTimeImmutable('2026-12-16 14:51:48', new DateTimeZone('Asia/Jakarta'));
                BackendTestCase::assertEquals(
                    'Rekapitulasi_Hasil_Sempro_2026-2027_Genap_20261216_145148.xlsx',
                    XlsxExporter::buildSemproFilename([['tahun_ajaran' => '2026/2027 Genap']], $fixedNow)
                );
                BackendTestCase::assertEquals(
                    'Rekapitulasi_Hasil_Sempro_Semua_Tahun_Ajaran_20261216_145148.xlsx',
                    XlsxExporter::buildSemproFilename([
                        ['tahun_ajaran' => '2026/2027 Genap'],
                        ['tahun_ajaran' => '2020/2021 Ganjil'],
                    ], $fixedNow)
                );
                BackendTestCase::assertEquals(
                    'Rekapitulasi_Hasil_Sempro_Semua_Tahun_Ajaran_20261216_145148.xlsx',
                    XlsxExporter::buildSemproFilename([], $fixedNow)
                );

                $records = [
                    [
                        'nim'              => '002507411004',
                        'tahun_ajaran'     => '2026/2027 Genap',
                        'nama'             => 'Budi Santoso',
                        'prodi'            => 'Teknik Informatika',
                        'pembimbing'       => 'Dr. Andi Wijaya, M.Kom.',
                        'judul'            => 'Analisis & Optimasi Sistem <Sempro> "SPIRIT"',
                        'status_kelulusan' => 'Lulus',
                        'nilai_total'      => 87.5,
                        'lokasi'           => 'Gedung AA - Ruang 201',
                        'jadwal'           => '16 Dec 2026, 09:00 - 10:30 WIB',
                        'penguji_1'        => 'Dr. Ketua Penguji, M.T.',
                        'penguji_2'        => 'Dosen Penguji Dua, M.Kom.',
                        'penguji_3'        => 'Dosen Penguji Tiga, M.Sc.',
                    ],
                    [
                        'nim'              => '2507411005',
                        'tahun_ajaran'     => '2020/2021 Ganjil',
                        'nama'             => 'Siti Aminah',
                        'prodi'            => 'Teknik Multimedia Digital',
                        'pembimbing'       => 'Dosen Pembimbing, M.T.',
                        'judul'            => 'Deteksi Dini Keamanan Jaringan',
                        'status_kelulusan' => 'Belum Dinilai',
                        'nilai_total'      => null,
                        'lokasi'           => 'https://meet.example.com/sempro',
                        'jadwal'           => '17 Dec 2026, 13:00 - 14:00 WIB',
                        'penguji_1'        => 'Ketua Panel',
                        'penguji_2'        => '-',
                        'penguji_3'        => '-',
                    ],
                ];

                $rows = XlsxExporter::buildSemproExportRows($records);
                $xlsx = XlsxExporter::buildXlsxBytes('Hasil Sempro', XlsxExporter::SEMPRO_EXPORT_HEADERS, $rows, ['textColumns' => [1]]);

                BackendTestCase::assertTrue(str_starts_with($xlsx, "PK\x03\x04"), 'File XLSX harus diawali PKZIP local file signature');
                BackendTestCase::assertTrue(str_contains($xlsx, "PK\x05\x06"), 'File XLSX harus memiliki PKZIP EOCD signature');

                $entries = unpackZipEntriesForTest($xlsx);
                foreach (['[Content_Types].xml', '_rels/.rels', 'xl/workbook.xml', 'xl/_rels/workbook.xml.rels', 'xl/styles.xml', 'xl/worksheets/sheet1.xml'] as $part) {
                    BackendTestCase::assertTrue(isset($entries[$part]), "Part OOXML wajib ada: {$part}");
                }

                $xml = simplexml_load_string($entries['xl/worksheets/sheet1.xml']);
                BackendTestCase::assertTrue($xml !== false, 'sheet1.xml harus valid XML');

                $sheetRows = $xml->sheetData->row;
                BackendTestCase::assertEquals(3, count($sheetRows), 'Harus terdapat 1 baris header + 2 baris data');

                $headerCells = [];
                foreach ($sheetRows[0]->c as $cell) {
                    $headerCells[] = (string) $cell->is->t;
                }
                BackendTestCase::assertEquals(14, count($headerCells));
                BackendTestCase::assertEquals(XlsxExporter::SEMPRO_EXPORT_HEADERS, $headerCells);

                // Row 2: No.=1 (s="4"), NIM leading-zero preserved as text (index 1, s="3", t="inlineStr"), Tahun Ajaran (index 2), Judul (index 6), Nilai numeric (index 8, s="2")
                $row2Cells = $sheetRows[1]->c;
                BackendTestCase::assertEquals('4', (string) $row2Cells[0]['s']);
                BackendTestCase::assertEquals('1', (string) $row2Cells[0]->v);
                BackendTestCase::assertEquals('inlineStr', (string) $row2Cells[1]['t']);
                BackendTestCase::assertEquals('3', (string) $row2Cells[1]['s']);
                BackendTestCase::assertEquals('002507411004', (string) $row2Cells[1]->is->t);
                BackendTestCase::assertEquals('2026/2027 Genap', (string) $row2Cells[2]->is->t);
                BackendTestCase::assertEquals('Analisis & Optimasi Sistem <Sempro> "SPIRIT"', (string) $row2Cells[6]->is->t);
                BackendTestCase::assertEquals('2', (string) $row2Cells[8]['s']);
                BackendTestCase::assertEquals('87.5', (string) $row2Cells[8]->v);

                // Row 3: No.=2 (s="4"), Tahun Ajaran, ungraded nilai_total = '-'
                $row3Cells = $sheetRows[2]->c;
                BackendTestCase::assertEquals('2', (string) $row3Cells[0]->v);
                BackendTestCase::assertEquals('2020/2021 Ganjil', (string) $row3Cells[2]->is->t);
                BackendTestCase::assertEquals('inlineStr', (string) $row3Cells[8]['t']);
                BackendTestCase::assertEquals('-', (string) $row3Cells[8]->is->t);

                // Empty dataset should still produce valid XLSX with headers and A1:N1 autofilter
                $emptyXlsx = XlsxExporter::buildXlsxBytes('Penilaian Sempro', XlsxExporter::SEMPRO_EXPORT_HEADERS, [], ['textColumns' => [1]]);
                $emptyEntries = unpackZipEntriesForTest($emptyXlsx);
                $emptyXml = simplexml_load_string($emptyEntries['xl/worksheets/sheet1.xml']);
                BackendTestCase::assertEquals(1, count($emptyXml->sheetData->row));
                BackendTestCase::assertEquals('A1:N1', (string) $emptyXml->autoFilter['ref']);
            },
        ],
        [
            'id'       => 'TC-EXP-002',
            'group'    => 'sempro-export',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Rute export terdaftar sebelum /{id}, RBAC menolak non-admin, dan model export mengembalikan 12 field terurut',
            'target'   => 'routes/web.php, controllers/admin/HasilPenilaianSempro.php, controllers/admin/PenilaianSempro.php, models/AdminHasilPenilaianSempro.php, models/AdminPenilaianSemproModel.php',
            'run'      => function (): void {
                $routesSrc = (string) file_get_contents(dirname(__DIR__, 3) . '/routes/web.php');
                $hasilExportPos = strpos($routesSrc, "Route::get('/export', 'admin/HasilPenilaianSempro@export');");
                $hasilDetailPos = strpos($routesSrc, "Route::get('/{id}', 'admin/HasilPenilaianSempro@detail');");
                BackendTestCase::assertTrue($hasilExportPos !== false && $hasilDetailPos !== false && $hasilExportPos < $hasilDetailPos, 'Route /admin/sempro/hasil/export harus terdaftar sebelum /{id}');

                $penilaianExportPos = strpos($routesSrc, "Route::get('/export', 'admin/PenilaianSempro@export');");
                $penilaianDetailPos = strpos($routesSrc, "Route::get('/{id}', 'admin/PenilaianSempro@detail');");
                BackendTestCase::assertTrue($penilaianExportPos !== false && $penilaianDetailPos !== false && $penilaianExportPos < $penilaianDetailPos, 'Route /admin/sempro/penilaian/export harus terdaftar sebelum /{id}');

                // RBAC guest -> /login
                BackendTestCase::resetState();
                BackendTestCase::assertEquals('/login', TestRuntime::run(fn () => (new HasilPenilaianSempro())->export())->redirectUrl);
                BackendTestCase::assertEquals('/login', TestRuntime::run(fn () => (new AdminPenilaianSemproController())->export())->redirectUrl);

                // RBAC non-admin -> 403
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                BackendTestCase::assertEquals(403, TestRuntime::run(fn () => (new HasilPenilaianSempro())->export())->statusCode);
                BackendTestCase::assertEquals(403, TestRuntime::run(fn () => (new AdminPenilaianSemproController())->export())->statusCode);

                // AdminPenilaianSemproModel::getExportRows() using seeded TestMockPDO
                BackendTestCase::resetState();
                $seed = seedAdminPenilaianSemproState();
                $penilaianModel = new AdminPenilaianSemproModel();
                $penilaianRows = $penilaianModel->getExportRows();
                BackendTestCase::assertTrue(count($penilaianRows) >= 1, 'AdminPenilaianSemproModel::getExportRows() harus mengembalikan minimal 1 baris');
                $firstRow = $penilaianRows[0];
                foreach (['nim', 'tahun_ajaran', 'nama', 'prodi', 'pembimbing', 'judul', 'status_kelulusan', 'nilai_total', 'lokasi', 'jadwal', 'penguji_1', 'penguji_2', 'penguji_3'] as $key) {
                    BackendTestCase::assertTrue(array_key_exists($key, $firstRow), "Key {$key} wajib ada di getExportRows()");
                }
                BackendTestCase::assertFalse(str_contains($firstRow['tahun_ajaran'], '·'), 'tahun_ajaran tidak boleh memuat pemisah titik tengah');
                BackendTestCase::assertEquals('Sistem Monitoring Penilaian Seminar Proposal', $firstRow['judul']);
                BackendTestCase::assertTrue(str_contains($firstRow['penguji_1'], 'Dr. Budi Santoso'), 'Ketua penguji harus berada di penguji_1');

                // AdminHasilPenilaianSempro::getExportRows() with stubbed PDO
                $prevConn = $GLOBALS['conn'];
                $GLOBALS['conn'] = new class extends PDO {
                    public function __construct() {}
                    public function prepare(string $query, array $options = []): PDOStatement|false
                    {
                        $listRows = [
                            [
                                'tugas_akhir_id'            => '11111111-1111-4111-8111-111111111111',
                                'judul'                     => 'Implementasi Zero Trust',
                                'status_ta'                 => 'revisi_proposal',
                                'tahun_akademik_id'         => '88888888-8888-4888-8888-888888888801',
                                'mahasiswa_nama'            => 'Andi Pratama',
                                'nim'                       => '2507411099',
                                'nama_prodi'                => 'Teknik Informatika',
                                'pembimbing_nama'           => 'Budi',
                                'pembimbing_gelar_depan'    => 'Dr.',
                                'pembimbing_gelar_belakang' => 'M.Kom.',
                                'tahun_akademik_tahun'      => '2026',
                                'tahun_akademik_semester'   => 'ganjil',
                                'min_sempro'                => 70,
                                'tanggal_sidang'            => '2026-12-16',
                                'waktu_mulai'               => '09:00',
                                'waktu_selesai'             => '10:30',
                                'lokasi_gedung'             => 'Gedung AA',
                                'lokasi_ruangan'            => 'R. 301',
                                'lokasi_jenis'              => 'luring',
                                'lokasi_link'               => null,
                                'total_nilai'               => 88.25,
                                'jumlah_nilai'              => 3,
                                'catatan_terakhir'          => 'Bagus',
                            ],
                        ];
                        $examinerRows = [
                            [
                                'tugas_akhir_id' => '11111111-1111-4111-8111-111111111111',
                                'peran'          => 'ketua',
                                'nama_lengkap'   => 'Ketua Satu',
                                'gelar_depan'    => 'Dr.',
                                'gelar_belakang' => 'M.T.',
                            ],
                            [
                                'tugas_akhir_id' => '11111111-1111-4111-8111-111111111111',
                                'peran'          => 'penguji_2',
                                'nama_lengkap'   => 'Anggota Dua',
                                'gelar_depan'    => null,
                                'gelar_belakang' => 'M.Kom.',
                            ],
                            [
                                'tugas_akhir_id' => '11111111-1111-4111-8111-111111111111',
                                'peran'          => 'penguji_3',
                                'nama_lengkap'   => 'Anggota Tiga',
                                'gelar_depan'    => null,
                                'gelar_belakang' => 'M.Sc.',
                            ],
                        ];
                        $rows = str_contains($query, 'FROM tugas_akhir ta') ? $listRows : $examinerRows;
                        return new class($rows) extends PDOStatement {
                            private array $rows;
                            public function __construct(array $rows) { $this->rows = $rows; }
                            public function execute(?array $params = null): bool { return true; }
                            public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array { return $this->rows; }
                        };
                    }
                };
                try {
                    $hasilModel = new AdminHasilPenilaianSempro();
                    $hasilRows = $hasilModel->getExportRows();
                    BackendTestCase::assertEquals(1, count($hasilRows));
                    BackendTestCase::assertEquals('2507411099', $hasilRows[0]['nim']);
                    BackendTestCase::assertEquals('2026/2027 Ganjil', $hasilRows[0]['tahun_ajaran']);
                    BackendTestCase::assertEquals('Lulus', $hasilRows[0]['status_kelulusan']);
                    BackendTestCase::assertEquals(88.25, $hasilRows[0]['nilai_total']);
                    BackendTestCase::assertEquals('Gedung AA - R. 301', $hasilRows[0]['lokasi']);
                    BackendTestCase::assertEquals('16 Dec 2026, 09:00 - 10:30 WIB', $hasilRows[0]['jadwal']);
                    BackendTestCase::assertEquals('Dr. Ketua Satu, M.T.', $hasilRows[0]['penguji_1']);
                    BackendTestCase::assertEquals('Anggota Dua, M.Kom.', $hasilRows[0]['penguji_2']);
                    BackendTestCase::assertEquals('Anggota Tiga, M.Sc.', $hasilRows[0]['penguji_3']);
                } finally {
                    $GLOBALS['conn'] = $prevConn;
                }
            },
        ],
        [
            'id'       => 'TC-EXP-003',
            'group'    => 'sempro-export',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Export Skripsi (/admin/skripsi/hasil & /admin/skripsi/penilaian): penamaan file, rute sebelum /{id}, RBAC, dan 14 kolom tanpa Pembimbing di kolom penguji',
            'target'   => 'core/XlsxExporter.php, routes/web.php, controllers/admin/HasilPenilaianSkripsi.php, controllers/admin/PenilaianSkripsi.php, models/AdminHasilPenilaianSkripsi.php, models/AdminPenilaianSkripsiModel.php',
            'run'      => function (): void {
                $fixedNow = new DateTimeImmutable('2026-12-16 14:59:47', new DateTimeZone('Asia/Jakarta'));
                BackendTestCase::assertEquals(
                    'Rekapitulasi_Hasil_Skripsi_2026-2027_Genap_20261216_145947.xlsx',
                    XlsxExporter::buildSkripsiFilename([['tahun_ajaran' => '2026/2027 Genap']], $fixedNow)
                );
                BackendTestCase::assertEquals(
                    'Rekapitulasi_Hasil_Skripsi_Semua_Tahun_Ajaran_20261216_145947.xlsx',
                    XlsxExporter::buildSkripsiFilename([], $fixedNow)
                );

                $routesSrc = (string) file_get_contents(dirname(__DIR__, 3) . '/routes/web.php');
                $skripsiHasilExp = strpos($routesSrc, "Route::get('/export', 'admin/HasilPenilaianSkripsi@export');");
                $skripsiHasilDet = strpos($routesSrc, "Route::get('/{id}', 'admin/HasilPenilaianSkripsi@detail');");
                BackendTestCase::assertTrue($skripsiHasilExp !== false && $skripsiHasilDet !== false && $skripsiHasilExp < $skripsiHasilDet, 'Route /admin/skripsi/hasil/export harus terdaftar sebelum /{id}');

                $skripsiPenExp = strpos($routesSrc, "Route::get('/export', 'admin/PenilaianSkripsi@export');");
                $skripsiPenDet = strpos($routesSrc, "Route::get('/{id}', 'admin/PenilaianSkripsi@detail');");
                BackendTestCase::assertTrue($skripsiPenExp !== false && $skripsiPenDet !== false && $skripsiPenExp < $skripsiPenDet, 'Route /admin/skripsi/penilaian/export harus terdaftar sebelum /{id}');

                // RBAC guest -> /login
                BackendTestCase::resetState();
                BackendTestCase::assertEquals('/login', TestRuntime::run(fn () => (new HasilPenilaianSkripsi())->export())->redirectUrl);
                BackendTestCase::assertEquals('/login', TestRuntime::run(fn () => (new AdminPenilaianSkripsiController())->export())->redirectUrl);

                // RBAC non-admin -> 403
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                BackendTestCase::assertEquals(403, TestRuntime::run(fn () => (new HasilPenilaianSkripsi())->export())->statusCode);
                BackendTestCase::assertEquals(403, TestRuntime::run(fn () => (new AdminPenilaianSkripsiController())->export())->statusCode);

                // AdminPenilaianSkripsiModel::getExportRows() using seeded TestMockPDO
                BackendTestCase::resetState();
                seedAdminPenilaianSkripsiState();
                $penilaianModel = new AdminPenilaianSkripsiModel();
                $penilaianRows = $penilaianModel->getExportRows();
                BackendTestCase::assertTrue(count($penilaianRows) >= 1, 'AdminPenilaianSkripsiModel::getExportRows() harus mengembalikan minimal 1 baris');
                $firstRow = $penilaianRows[0];
                foreach (['nim', 'tahun_ajaran', 'nama', 'prodi', 'pembimbing', 'judul', 'status_kelulusan', 'nilai_total', 'lokasi', 'jadwal', 'penguji_1', 'penguji_2', 'penguji_3'] as $key) {
                    BackendTestCase::assertTrue(array_key_exists($key, $firstRow), "Key {$key} wajib ada di AdminPenilaianSkripsiModel::getExportRows()");
                }
                BackendTestCase::assertFalse(str_contains($firstRow['tahun_ajaran'], '·'), 'tahun_ajaran skripsi tidak boleh memuat titik tengah');
                BackendTestCase::assertTrue(str_contains($firstRow['penguji_1'], 'Dr. Budi Santoso'), 'Ketua penguji skripsi harus di penguji_1');
                BackendTestCase::assertTrue($firstRow['pembimbing'] !== $firstRow['penguji_3'], 'Pembimbing tidak boleh masuk slot penguji_3 jika tidak menjadi penguji');

                // AdminHasilPenilaianSkripsi::getExportRows() with stubbed PDO
                $prevConn = $GLOBALS['conn'];
                $GLOBALS['conn'] = new class extends PDO {
                    public function __construct() {}
                    public function prepare(string $query, array $options = []): PDOStatement|false
                    {
                        $listRows = [
                            [
                                'tugas_akhir_id'            => '22222222-2222-4222-8222-222222222222',
                                'judul'                     => 'Deteksi Anomali Lalu Lintas',
                                'status_ta'                 => 'lulus',
                                'tahun_akademik_id'         => '88888888-8888-4888-8888-888888888801',
                                'mahasiswa_nama'            => 'Citra Dewi',
                                'nim'                       => '2507411088',
                                'nama_prodi'                => 'Teknik Informatika',
                                'pembimbing_nama'           => 'Ahmad',
                                'pembimbing_gelar_depan'    => 'Dr.',
                                'pembimbing_gelar_belakang' => 'M.T.',
                                'tahun_akademik_tahun'      => '2026',
                                'tahun_akademik_semester'   => 'genap',
                                'min_skripsi'               => 75,
                                'tanggal_sidang'            => '2026-12-18',
                                'waktu_mulai'               => '10:00',
                                'waktu_selesai'             => '11:30',
                                'lokasi_gedung'             => 'Gedung AA',
                                'lokasi_ruangan'            => 'R. 305',
                                'lokasi_jenis'              => 'luring',
                                'lokasi_link'               => null,
                                'total_nilai'               => 91.25,
                                'jumlah_nilai'              => 4,
                                'catatan_terakhir'          => 'Sangat baik',
                            ],
                        ];
                        $examinerRows = [
                            [
                                'tugas_akhir_id' => '22222222-2222-4222-8222-222222222222',
                                'peran'          => 'ketua',
                                'nama_lengkap'   => 'Ketua Skripsi',
                                'gelar_depan'    => 'Dr.',
                                'gelar_belakang' => 'M.Kom.',
                            ],
                            [
                                'tugas_akhir_id' => '22222222-2222-4222-8222-222222222222',
                                'peran'          => 'penguji_2',
                                'nama_lengkap'   => 'Penguji Dua',
                                'gelar_depan'    => null,
                                'gelar_belakang' => 'M.T.',
                            ],
                            [
                                'tugas_akhir_id' => '22222222-2222-4222-8222-222222222222',
                                'peran'          => 'penguji_3',
                                'nama_lengkap'   => 'Penguji Tiga',
                                'gelar_depan'    => null,
                                'gelar_belakang' => 'M.Sc.',
                            ],
                        ];
                        $rows = str_contains($query, 'FROM tugas_akhir ta') ? $listRows : $examinerRows;
                        return new class($rows) extends PDOStatement {
                            private array $rows;
                            public function __construct(array $rows) { $this->rows = $rows; }
                            public function execute(?array $params = null): bool { return true; }
                            public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array { return $this->rows; }
                        };
                    }
                };
                try {
                    $hasilModel = new AdminHasilPenilaianSkripsi();
                    $hasilRows = $hasilModel->getExportRows();
                    BackendTestCase::assertEquals(1, count($hasilRows));
                    BackendTestCase::assertEquals('2507411088', $hasilRows[0]['nim']);
                    BackendTestCase::assertEquals('2026/2027 Genap', $hasilRows[0]['tahun_ajaran']);
                    BackendTestCase::assertEquals('Lulus', $hasilRows[0]['status_kelulusan']);
                    BackendTestCase::assertEquals(91.25, $hasilRows[0]['nilai_total']);
                    BackendTestCase::assertEquals('Gedung AA - R. 305', $hasilRows[0]['lokasi']);
                    BackendTestCase::assertEquals('18 Dec 2026, 10:00 - 11:30 WIB', $hasilRows[0]['jadwal']);
                    BackendTestCase::assertEquals('Dr. Ketua Skripsi, M.Kom.', $hasilRows[0]['penguji_1']);
                    BackendTestCase::assertEquals('Penguji Dua, M.T.', $hasilRows[0]['penguji_2']);
                    BackendTestCase::assertEquals('Penguji Tiga, M.Sc.', $hasilRows[0]['penguji_3']);
                } finally {
                    $GLOBALS['conn'] = $prevConn;
                }
            },
        ],
    ];
}
