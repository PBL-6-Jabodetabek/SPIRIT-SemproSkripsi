<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/core/S3.php';

use Aws\S3\S3Client;

function getS3StorageTestCases(): array
{
    return [
        [
            'id'       => 'TC-S3-001',
            'group'    => 's3-storage',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Membaca konfigurasi S3 dan variabel environment',
            'target'   => 'S3::config() [core/S3.php]',
            'run'      => function (): void {
                $config = S3::config();
                BackendTestCase::assertTrue(is_array($config), 'Konfigurasi S3 harus berupa array');
                BackendTestCase::assertTrue(array_key_exists('endpoint', $config), 'Konfigurasi harus memuat endpoint');
                BackendTestCase::assertTrue(array_key_exists('bucket', $config), 'Konfigurasi harus memuat bucket');
                BackendTestCase::assertTrue(array_key_exists('region', $config), 'Konfigurasi harus memuat region');
                BackendTestCase::assertTrue(array_key_exists('access_key', $config), 'Konfigurasi harus memuat access_key');
                BackendTestCase::assertTrue(array_key_exists('secret_key', $config), 'Konfigurasi harus memuat secret_key');
            },
        ],
        [
            'id'       => 'TC-S3-002',
            'group'    => 's3-storage',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Mendapatkan nama bucket yang terkonfigurasi',
            'target'   => 'S3::bucket() [core/S3.php]',
            'run'      => function (): void {
                $bucket = S3::bucket();
                BackendTestCase::assertTrue(is_string($bucket), 'Bucket S3 harus bertipe string');
                BackendTestCase::assertFalse(empty($bucket), 'Nama bucket S3 tidak boleh kosong');
            },
        ],
        [
            'id'       => 'TC-S3-003',
            'group'    => 's3-storage',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Pembuatan URL berkas publik dari object key',
            'target'   => 'S3::getUrl() [core/S3.php]',
            'run'      => function (): void {
                $key1 = 'mahasiswa/foto-profile/avatar123.jpg';
                $url1 = S3::getUrl($key1);
                BackendTestCase::assertContainsString($key1, $url1);
                BackendTestCase::assertContainsString(S3::bucket(), $url1);

                $key2 = '/mahasiswa/sertifikat/cert456.pdf';
                $url2 = S3::getUrl($key2);
                BackendTestCase::assertContainsString('mahasiswa/sertifikat/cert456.pdf', $url2);
                BackendTestCase::assertFalse(str_contains($url2, '//mahasiswa'), 'URL tidak boleh mengandung double-slash');
            },
        ],
        [
            'id'       => 'TC-S3-004',
            'group'    => 's3-storage',
            'category' => 'Negatif',
            'priority' => 'P1',
            'title'    => 'Validasi uploadFile ketika file sumber lokal tidak ditemukan',
            'target'   => 'S3::uploadFile() [core/S3.php]',
            'run'      => function (): void {
                $nonExistentPath = sys_get_temp_dir() . '/spirit_test_non_existent_' . bin2hex(random_bytes(6)) . '.pdf';
                $caught = false;
                try {
                    S3::uploadFile('test/dummy.pdf', $nonExistentPath);
                } catch (InvalidArgumentException $e) {
                    $caught = true;
                    BackendTestCase::assertContainsString('File tidak ditemukan', $e->getMessage());
                }
                BackendTestCase::assertTrue($caught, 'uploadFile harus melempar InvalidArgumentException jika file sumber tidak ada');
            },
        ],
        [
            'id'       => 'TC-S3-005',
            'group'    => 's3-storage',
            'category' => 'Boundary',
            'priority' => 'P1',
            'title'    => 'Normalisasi object key pada operasi S3 (pembersihan leading slashes)',
            'target'   => 'S3::getUrl() [core/S3.php]',
            'run'      => function (): void {
                $rawKey = '///dosen/foto/profil.png';
                $url = S3::getUrl($rawKey);
                BackendTestCase::assertContainsString('dosen/foto/profil.png', $url);
                BackendTestCase::assertFalse(str_contains($url, '///dosen'), 'Leading slashes harus dinormalisasi');
            },
        ],
        [
            'id'       => 'TC-S3-006',
            'group'    => 's3-storage',
            'category' => 'Positif',
            'priority' => 'P2',
            'title'    => 'Inisialisasi client S3 singleton',
            'target'   => 'S3::client() [core/S3.php]',
            'run'      => function (): void {
                $client1 = S3::client();
                $client2 = S3::client();
                BackendTestCase::assertTrue($client1 instanceof S3Client, 'Client harus merupakan instance Aws\S3\S3Client');
                BackendTestCase::assertTrue($client1 === $client2, 'S3::client() harus mengembalikan instance singleton yang sama');
            },
        ],
        [
            'id'       => 'TC-S3-007',
            'group'    => 's3-storage',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'getPresignedUrl() menghasilkan URL bertanda tangan X-Amz-Signature serta put/delete/exists berjalan deterministik dengan mock handler',
            'target'   => 'S3::getPresignedUrl(), S3::put(), S3::delete(), S3::exists() [core/S3.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();

                $signed = S3::getPresignedUrl('/mahasiswa/draft/skripsi-final.pdf', '+15 minutes');
                BackendTestCase::assertContainsString('mahasiswa/draft/skripsi-final.pdf', $signed);
                BackendTestCase::assertContainsString('X-Amz-Signature=', $signed);
                BackendTestCase::assertContainsString('X-Amz-Expires=900', $signed);

                $putResult = S3::put('test/unit-dummy.txt', 'hello', 'text/plain');
                BackendTestCase::assertNotNull($putResult);

                $delResult = S3::delete('test/unit-dummy.txt');
                BackendTestCase::assertNotNull($delResult);

                BackendTestCase::assertTrue(S3::exists('test/unit-dummy.txt'));
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=s3-storage';
    require dirname(__DIR__) . '/run.php';
}

