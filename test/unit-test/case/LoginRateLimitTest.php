<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/models/LoginModel.php';
require_once dirname(__DIR__, 3) . '/controllers/Login.php';

function seedLoginFailAudit(string $id, string $ip, string $email, string $action, string $status, string $reason, int $ageSeconds = 5): void
{
    global $conn;
    $conn->tables['audit_trail'][$id] = [
        'id'         => $id,
        'table_name' => 'users',
        'record_id'  => '22222222-2222-4222-8222-222222222201',
        'action'     => $action,
        'old_data'   => null,
        'new_data'   => json_encode(['email' => $email, 'reason' => $reason]),
        'user_id'    => null,
        'ip_address' => $ip,
        'status'     => $status,
        'keterangan' => 'Test login attempt',
        'created_at' => date('Y-m-d H:i:s', time() - $ageSeconds),
    ];
}

function getLoginRateLimitTestCases(): array
{
    return [
        [
            'id'       => 'TC-RATE-001',
            'group'    => 'login-rate-limit',
            'category' => 'Keamanan',
            'priority' => 'P0',
            'target'   => 'LoginModel::getLoginRateLimitRemainingSeconds() (IP+Email)',
            'title'    => 'Memblokir kombinasi IP+email tepat pada percobaan gagal ke-5 dan mereset counter setelah LOGIN sukses',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new LoginModel();
                $ip    = '203.0.113.10';
                $email = 'admin@spirit.ac.id';

                for ($i = 1; $i <= 4; $i++) {
                    seedLoginFailAudit("rl-pair-$i", $ip, $email, 'LOGIN_FAILED', 'failed', 'invalid_credentials', 20 - $i);
                }
                BackendTestCase::assertEquals(0, $model->getLoginRateLimitRemainingSeconds($ip, $email));

                seedLoginFailAudit('rl-pair-5', $ip, $email, 'LOGIN_FAILED', 'failed', 'invalid_credentials', 10);
                $remaining = $model->getLoginRateLimitRemainingSeconds($ip, $email);
                BackendTestCase::assertTrue($remaining > 0 && $remaining <= 300, "Sisa blokir harus > 0, got {$remaining}");

                // Login sukses terbaru mereset jendela blokir pair
                seedLoginFailAudit('rl-pair-ok', $ip, $email, 'LOGIN', 'success', 'ok', 2);
                BackendTestCase::assertEquals(0, $model->getLoginRateLimitRemainingSeconds($ip, $email));
            },
        ],
        [
            'id'       => 'TC-RATE-002',
            'group'    => 'login-rate-limit',
            'category' => 'Keamanan',
            'priority' => 'P0',
            'target'   => 'LoginModel::getLoginRateLimitRemainingSeconds() (Per-IP)',
            'title'    => 'Memblokir IP pada kegagalan ke-15 lintas email berbeda dan mengabaikan log rate_limited berulang',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new LoginModel();
                $ip    = '198.51.100.77';

                // 14 kegagalan nyata + 3 log reason='rate_limited' -> tidak memicu blokir IP
                for ($i = 1; $i <= 14; $i++) {
                    seedLoginFailAudit("rl-ip-$i", $ip, "user{$i}@spirit.ac.id", 'LOGIN_FAILED', 'failed', 'invalid_credentials', 30);
                }
                for ($j = 1; $j <= 3; $j++) {
                    seedLoginFailAudit("rl-skip-$j", $ip, "skip{$j}@spirit.ac.id", 'LOGIN_FAILED', 'failed', 'rate_limited', 5);
                }
                BackendTestCase::assertEquals(0, $model->getLoginRateLimitRemainingSeconds($ip, 'other@spirit.ac.id'));

                // Kegagalan nyata ke-15 memicu blokir per-IP walau email baru
                seedLoginFailAudit('rl-ip-15', $ip, 'user15@spirit.ac.id', 'LOGIN_FAILED', 'failed', 'invalid_credentials', 4);
                BackendTestCase::assertTrue($model->getLoginRateLimitRemainingSeconds($ip, 'fresh@spirit.ac.id') > 0);
            },
        ],
        [
            'id'       => 'TC-RATE-003',
            'group'    => 'login-rate-limit',
            'category' => 'Keamanan',
            'priority' => 'P0',
            'target'   => 'Login::authenticate() (Rate Limit Guard)',
            'title'    => 'Login::authenticate() menolak kredensial sah saat IP+email terblokir rate limit',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $_SERVER['REMOTE_ADDR'] = '192.0.2.55';
                for ($i = 1; $i <= 5; $i++) {
                    seedLoginFailAudit("auth-rl-$i", '192.0.2.55', 'admin@spirit.ac.id', 'LOGIN_FAILED', 'failed', 'invalid_credentials', 5);
                }

                $_POST = ['email' => 'admin@spirit.ac.id', 'password' => 'Password123!'];
                $res = TestRuntime::run(fn() => (new Login())->authenticate());
                BackendTestCase::assertEquals('/login', $res->redirectUrl);
                BackendTestCase::assertContainsString('Terlalu banyak percobaan login', (string)Auth::pullFlash('login_error'));
                BackendTestCase::assertFalse(Auth::check());
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=login-rate-limit';
    require dirname(__DIR__) . '/run.php';
}
