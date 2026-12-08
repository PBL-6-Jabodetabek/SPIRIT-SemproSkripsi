<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/Profile.php';
require_once dirname(__DIR__, 3) . '/controllers/admin/PendaftaranSempro.php';
require_once dirname(__DIR__, 3) . '/controllers/mahasiswa/PendaftaranSempro.php';
require_once dirname(__DIR__, 3) . '/controllers/mahasiswa/RevisiSempro.php';

/**
 * Helper: membuat file sementara dengan isi biner tertentu untuk menguji deteksi MIME.
 */
function createTempUploadFixture(string $suffix, string $bytes): string
{
    $path = sys_get_temp_dir() . '/spirit_mime_' . bin2hex(random_bytes(5)) . $suffix;
    file_put_contents($path, $bytes);
    return $path;
}

/**
 * Helper: memanggil private method detectMimeType() pada instance controller tanpa konstruktor auth.
 */
function invokeControllerDetectMime(string $className, string $filePath, string $originalName = ''): string
{
    $ref = new ReflectionClass($className);
    $instance = $ref->newInstanceWithoutConstructor();
    $method = $ref->getMethod('detectMimeType');
    $method->setAccessible(true);
    return (string) $method->invoke($instance, $filePath, $originalName);
}

function getUploadMimeDetectionTestCases(): array
{
    return [
        [
            'id'       => 'TC-MIME-001',
            'group'    => 'upload-mime-detection',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Profile::detectMimeType() mendeteksi magic bytes JPEG, PNG, WEBP, dan PDF secara akurat',
            'target'   => 'Profile::detectMimeType() [controllers/Profile.php]',
            'run'      => function (): void {
                $files = [
                    'pdf'  => createTempUploadFixture('.tmp', "%PDF-1.4\n%SPIRIT\n"),
                    'jpg'  => createTempUploadFixture('.tmp', "\xFF\xD8\xFF\xE0\x00\x10JFIF"),
                    'png'  => createTempUploadFixture('.tmp', "\x89PNG\r\n\x1a\n\x00\x00\x00\x0dIHDR"),
                    'webp' => createTempUploadFixture('.tmp', "RIFF\x24\x00\x00\x00WEBPVP8 "),
                ];

                try {
                    BackendTestCase::assertEquals('application/pdf', invokeControllerDetectMime('Profile', $files['pdf'], 'doc.pdf'));
                    BackendTestCase::assertEquals('image/jpeg', invokeControllerDetectMime('Profile', $files['jpg'], 'avatar.jpg'));
                    BackendTestCase::assertEquals('image/png', invokeControllerDetectMime('Profile', $files['png'], 'avatar.png'));
                    BackendTestCase::assertEquals('image/webp', invokeControllerDetectMime('Profile', $files['webp'], 'avatar.webp'));
                } finally {
                    foreach ($files as $f) {
                        @unlink($f);
                    }
                }
            },
        ],
        [
            'id'       => 'TC-MIME-002',
            'group'    => 'upload-mime-detection',
            'category' => 'Keamanan',
            'priority' => 'P0',
            'title'    => 'detectMimeType() pada 4 controller upload menolak konten teks/PHP yang menyamar dengan ekstensi .pdf atau .png',
            'target'   => 'Profile, AdminPendaftaranSempro, MahasiswaPendaftaranSempro, MahasiswaRevisiSempro::detectMimeType()',
            'run'      => function (): void {
                $spoofed = createTempUploadFixture('.pdf', "<?php echo 'pwned'; ?>");
                $controllers = [
                    'Profile',
                    'AdminPendaftaranSempro',
                    'MahasiswaPendaftaranSempro',
                    'MahasiswaRevisiSemproController',
                ];

                try {
                    foreach ($controllers as $ctrl) {
                        $detected = invokeControllerDetectMime($ctrl, $spoofed, 'spoofed.pdf');
                        BackendTestCase::assertFalse(
                            in_array($detected, ['application/pdf', 'image/png', 'image/jpeg', 'image/webp'], true),
                            "{$ctrl}::detectMimeType() tidak boleh mengembalikan MIME dokumen/gambar untuk file teks PHP (got {$detected})"
                        );
                    }
                } finally {
                    @unlink($spoofed);
                }
            },
        ],
        [
            'id'       => 'TC-MIME-003',
            'group'    => 'upload-mime-detection',
            'category' => 'Boundary',
            'priority' => 'P1',
            'title'    => 'detectMimeType() menangani file tidak ada dengan aman (fallback ekstensi atau application/octet-stream tanpa fatal error)',
            'target'   => 'AdminPendaftaranSempro::detectMimeType(), MahasiswaPendaftaranSempro::detectMimeType()',
            'run'      => function (): void {
                $missingPdf = sys_get_temp_dir() . '/spirit_missing_' . bin2hex(random_bytes(4)) . '.pdf';
                $missingBin = sys_get_temp_dir() . '/spirit_missing_' . bin2hex(random_bytes(4)) . '.xyz';

                BackendTestCase::assertEquals(
                    'application/octet-stream',
                    invokeControllerDetectMime('AdminPendaftaranSempro', $missingPdf, 'draft.pdf')
                );
                BackendTestCase::assertEquals(
                    'application/octet-stream',
                    invokeControllerDetectMime('MahasiswaPendaftaranSempro', $missingBin, 'archive.xyz')
                );
            },
        ],
        [
            'id'       => 'TC-MIME-004',
            'group'    => 'upload-mime-detection',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'AdminPendaftaranSempro, MahasiswaPendaftaranSempro, dan MahasiswaRevisiSempro mendeteksi header PDF valid secara konsisten',
            'target'   => 'detectMimeType() lintas controller upload (commit 15535f1)',
            'run'      => function (): void {
                $validPdf = createTempUploadFixture('.tmp', "%PDF-1.7\n1 0 obj\n<<>>\nendobj\n");
                $controllers = [
                    'AdminPendaftaranSempro',
                    'MahasiswaPendaftaranSempro',
                    'MahasiswaRevisiSemproController',
                ];

                try {
                    foreach ($controllers as $ctrl) {
                        BackendTestCase::assertEquals(
                            'application/pdf',
                            invokeControllerDetectMime($ctrl, $validPdf, 'proposal.pdf'),
                            "{$ctrl}::detectMimeType() wajib mendeteksi header %PDF-1.7 sebagai application/pdf"
                        );
                    }
                } finally {
                    @unlink($validPdf);
                }
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=upload-mime-detection';
    require dirname(__DIR__) . '/run.php';
}
