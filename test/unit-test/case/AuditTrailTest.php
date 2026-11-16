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
            'title'    => 'Pencatatan log aktivitas sistem (INSERT, UPDATE, DELETE)',
            'target'   => 'AuditTrailModel::log() [models/AuditTrailModel.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $id = AuditTrailModel::log('INSERT', 'prodi', [
                    'id'         => '11111111-1111-4111-8111-111111111199',
                    'kode_prodi' => 'TEST',
                    'nama_prodi' => 'Test Prodi',
                ]);
                BackendTestCase::assertTrue($id !== null && strlen($id) > 10, 'AuditTrailModel::log harus mengembalikan UUID log');
            },
        ],
        [
            'id'       => 'TC-ADM-ADT-004',
            'group'    => 'admin-audit',
            'category' => 'Keamanan',
            'priority' => 'P0',
            'title'    => 'Penyensoran data sensitif (password, password_hash) pada payload log',
            'target'   => 'AuditTrailModel::log()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $id = AuditTrailModel::log('INSERT', 'users', [
                    'id'            => '11111111-1111-4111-8111-111111111199',
                    'email'         => 'user.test@spirit.ac.id',
                    'password'      => 'rahasia123',
                    'password_hash' => '$2y$10$abcdefghijklmnopqrstuvwxyz',
                ]);
                BackendTestCase::assertTrue($id !== null);

                $row = $GLOBALS['conn']->tables['audit_trail'][$id] ?? null;
                BackendTestCase::assertTrue(is_array($row), 'Record audit_trail harus tersimpan');
                $rawNew = (string) ($row['new_data'] ?? '');
                $decoded = json_decode($rawNew, true);
                BackendTestCase::assertEquals('user.test@spirit.ac.id', $decoded['email'] ?? null);
                BackendTestCase::assertEquals('********', $decoded['password'] ?? null);
                BackendTestCase::assertEquals('********', $decoded['password_hash'] ?? null);
                BackendTestCase::assertTrue(!str_contains($rawNew, 'rahasia123'), 'Password plaintext tidak boleh tercatat di log');
                BackendTestCase::assertTrue(!str_contains($rawNew, '$2y$10$abcdefghijklmnopqrstuvwxyz'), 'Password hash tidak boleh tercatat di log');
            },
        ],
        [
            'id'       => 'TC-ADM-ADT-005',
            'group'    => 'admin-audit',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Normalisasi nilai aksi tidak valid menjadi UPDATE',
            'target'   => 'AuditTrailModel::log()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $id = AuditTrailModel::log('INVALID_ACTION', 'dosen', ['nip' => '12345']);
                BackendTestCase::assertTrue($id !== null);

                $row = $GLOBALS['conn']->tables['audit_trail'][$id] ?? null;
                BackendTestCase::assertTrue(is_array($row), 'Record audit_trail harus tersimpan');
                BackendTestCase::assertEquals('UPDATE', $row['action'] ?? null);
                BackendTestCase::assertEquals('dosen', $row['table_name'] ?? null);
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

