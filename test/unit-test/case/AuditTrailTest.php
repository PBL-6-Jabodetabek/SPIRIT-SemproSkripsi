<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/admin/AuditTrail.php';
require_once dirname(__DIR__, 3) . '/models/AuditTrailModel.php';

function getAuditTrailTestCases(): array
{
    return [
        [
            'id'       => 'TC-ADM-ADT-001',
            'group'    => 'admin-audit',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Jejak Audit tanpa login ditolak dan diarahkan ke /login',
            'target'   => 'AuditTrail::__construct() [controllers/admin/AuditTrail.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $res = TestRuntime::run(function () {
                    new AuditTrail();
                });
                BackendTestCase::assertEquals('/login', $res->redirectUrl);
            },
        ],
        [
            'id'       => 'TC-ADM-ADT-002',
            'group'    => 'admin-audit',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Jejak Audit oleh role non-admin ditolak dengan HTTP 403',
            'target'   => 'AuditTrail::__construct()',
            'run'      => function (): void {
                foreach (['dosen', 'mahasiswa'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);
                    $res = TestRuntime::run(function () {
                        new AuditTrail();
                    });
                    BackendTestCase::assertEquals(403, $res->statusCode);
                }
            },
        ],
        [
            'id'       => 'TC-ADM-ADT-003',
            'group'    => 'admin-audit',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Pencatatan event autentikasi (LOGIN, LOGOUT, LOGIN_FAILED) lewat AuditTrailModel::logAuthEvent()',
            'target'   => 'AuditTrailModel::logAuthEvent() [models/AuditTrailModel.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $id = AuditTrailModel::logAuthEvent('LOGIN', '22222222-2222-4222-8222-222222222201', [
                    'email' => 'admin@spirit.ac.id',
                    'role'  => 'admin',
                ], 'Login berhasil');
                BackendTestCase::assertTrue($id !== null && strlen($id) > 10, 'logAuthEvent() harus mengembalikan UUID log');

                $row = $GLOBALS['conn']->tables['audit_trail'][$id] ?? null;
                BackendTestCase::assertTrue(is_array($row), 'Record audit_trail harus tersimpan');
                BackendTestCase::assertEquals('LOGIN', $row['action'] ?? null);
                BackendTestCase::assertEquals('users', $row['table_name'] ?? null);
            },
        ],
        [
            'id'       => 'TC-ADM-ADT-004',
            'group'    => 'admin-audit',
            'category' => 'Keamanan',
            'priority' => 'P0',
            'title'    => 'Penyensoran field sensitif (password, password_hash, token, secret) pada AuditTrailModel::logAuthEvent()',
            'target'   => 'AuditTrailModel::logAuthEvent()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $id = AuditTrailModel::logAuthEvent('LOGIN_FAILED', '22222222-2222-4222-8222-222222222201', [
                    'email'         => 'user.test@spirit.ac.id',
                    'password'      => 'rahasia123',
                    'password_hash' => '$2y$10$abcdefghijklmnopqrstuvwxyz',
                    'api_key'       => 'sk-secret-key',
                ], 'Percobaan gagal', 'failed');
                BackendTestCase::assertTrue($id !== null);

                $row = $GLOBALS['conn']->tables['audit_trail'][$id] ?? null;
                BackendTestCase::assertTrue(is_array($row), 'Record audit_trail harus tersimpan');
                $rawNew = (string) ($row['new_data'] ?? '');
                $decoded = json_decode($rawNew, true);
                BackendTestCase::assertEquals('user.test@spirit.ac.id', $decoded['email'] ?? null);
                BackendTestCase::assertEquals('********', $decoded['password'] ?? null);
                BackendTestCase::assertEquals('********', $decoded['password_hash'] ?? null);
                BackendTestCase::assertEquals('********', $decoded['api_key'] ?? null);
                BackendTestCase::assertFalse(str_contains($rawNew, 'rahasia123'), 'Password plaintext tidak boleh tercatat di log');
                BackendTestCase::assertFalse(str_contains($rawNew, '$2y$10$abcdefghijklmnopqrstuvwxyz'), 'Password hash tidak boleh tercatat di log');
            },
        ],
        [
            'id'       => 'TC-ADM-ADT-005',
            'group'    => 'admin-audit',
            'category' => 'Keamanan',
            'priority' => 'P0',
            'title'    => 'extractClientIp() menolak X-Forwarded-For dari untrusted REMOTE_ADDR & memvalidasi TRUSTED_PROXIES (IP & CIDR)',
            'target'   => 'AuditTrailModel::extractClientIp(), isTrustedProxy(), ipInCidr()',
            'run'      => function (): void {
                $prevRemote = $_SERVER['REMOTE_ADDR'] ?? null;
                $prevXff = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? null;
                $prevEnv = getenv('TRUSTED_PROXIES');

                try {
                    putenv('TRUSTED_PROXIES=');
                    $_ENV['TRUSTED_PROXIES'] = '';
                    $_SERVER['REMOTE_ADDR'] = '198.51.100.42';
                    $_SERVER['HTTP_X_FORWARDED_FOR'] = '10.0.0.1';
                    BackendTestCase::assertEquals('198.51.100.42', AuditTrailModel::extractClientIp());

                    putenv('TRUSTED_PROXIES=10.0.0.0/8,172.16.0.1');
                    $_ENV['TRUSTED_PROXIES'] = '10.0.0.0/8,172.16.0.1';
                    $_SERVER['REMOTE_ADDR'] = '10.12.34.56';
                    $_SERVER['HTTP_X_FORWARDED_FOR'] = '203.0.113.9, 172.16.0.1';
                    BackendTestCase::assertEquals('203.0.113.9', AuditTrailModel::extractClientIp());
                } finally {
                    if ($prevRemote === null) unset($_SERVER['REMOTE_ADDR']); else $_SERVER['REMOTE_ADDR'] = $prevRemote;
                    if ($prevXff === null) unset($_SERVER['HTTP_X_FORWARDED_FOR']); else $_SERVER['HTTP_X_FORWARDED_FOR'] = $prevXff;
                    if ($prevEnv === false) { putenv('TRUSTED_PROXIES'); unset($_ENV['TRUSTED_PROXIES']); } else { putenv('TRUSTED_PROXIES=' . $prevEnv); $_ENV['TRUSTED_PROXIES'] = $prevEnv; }
                }
            },
        ],
        [
            'id'       => 'TC-ADM-ADT-006',
            'group'    => 'admin-audit',
            'category' => 'Negatif',
            'priority' => 'P1',
            'title'    => 'Detail jejak audit dengan ID tidak valid mengembalikan null / 404',
            'target'   => 'AuditTrailModel::getById(), AuditTrail::detail()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new AuditTrailModel();
                BackendTestCase::assertEquals(null, $model->getById('uuid-tidak-ada'));

                BackendTestCase::loginAs('admin');
                $res = TestRuntime::run(function () {
                    $ctrl = new AuditTrail();
                    $ctrl->detail('uuid-tidak-ada');
                });
                BackendTestCase::assertEquals(404, $res->statusCode);
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=admin-audit';
    require dirname(__DIR__) . '/run.php';
}

