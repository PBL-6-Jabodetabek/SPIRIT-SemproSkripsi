<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/core/Mailer.php';

function getMailerTestCases(): array
{
    return [
        [
            'id'       => 'TC-MAIL-001',
            'group'    => 'mailer',
            'category' => 'Positif',
            'priority' => 'P1',
            'target'   => 'Mailer::isEnabled() & config()',
            'title'    => 'Mailer::isEnabled() membaca konfigurasi mail dan mengembalikan false secara aman saat MAIL_ENABLED tidak aktif',
            'run'      => function (): void {
                $cfg = Mailer::config();
                BackendTestCase::assertTrue(is_array($cfg));
                BackendTestCase::assertTrue(array_key_exists('enabled', $cfg));
                BackendTestCase::assertTrue(array_key_exists('host', $cfg));
                BackendTestCase::assertFalse(Mailer::isEnabled());
            },
        ],
        [
            'id'       => 'TC-MAIL-002',
            'group'    => 'mailer',
            'category' => 'Keamanan',
            'priority' => 'P0',
            'target'   => 'Mailer::renderNotificationHtml()',
            'title'    => 'renderNotificationHtml() meng-escape XSS, menyembunyikan payload JSON mentah dari keterangan, dan membangun action URL valid',
            'run'      => function (): void {
                $html = Mailer::renderNotificationHtml([
                    'recipient_name' => '<script>alert(1)</script>',
                    'message'        => 'Bimbingan <b>disetujui</b>',
                    'judul'          => 'Analisis "Keamanan" & Audit',
                    'tipe'           => 'skripsi',
                    'target_url'     => '/mahasiswa/skripsi/pendaftaran',
                    'keterangan'     => '{"internal_json":true,"secret":"skip"}',
                ]);

                BackendTestCase::assertContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
                BackendTestCase::assertContainsString('Sidang Skripsi', $html);
                BackendTestCase::assertContainsString('/mahasiswa/skripsi/pendaftaran', $html);
                BackendTestCase::assertFalse(str_contains($html, '<script>alert(1)</script>'), 'XSS harus di-escape');
                BackendTestCase::assertFalse(str_contains($html, 'internal_json'), 'Payload JSON internal tidak boleh bocor ke email');
            },
        ],
        [
            'id'       => 'TC-MAIL-003',
            'group'    => 'mailer',
            'category' => 'Negatif',
            'priority' => 'P1',
            'target'   => 'Mailer::sendNotification()',
            'title'    => 'sendNotification() fail-safe mengembalikan false tanpa exception saat mailer nonaktif atau email penerima tidak valid',
            'run'      => function (): void {
                BackendTestCase::assertFalse(
                    Mailer::sendNotification('invalid-email', 'Mahasiswa', ['message' => 'Test'])
                );
                BackendTestCase::assertFalse(
                    Mailer::sendNotification('mahasiswa@pnj.ac.id', 'Mahasiswa', ['message' => 'Test'])
                );
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=mailer';
    require dirname(__DIR__) . '/run.php';
}
