<?php

require_once dirname(__DIR__) . '/core/Env.php';

return [
    'enabled'      => (bool) env('MAIL_ENABLED', false),
    'host'         => (string) (env('MAIL_HOST', 'localhost') ?? 'localhost'),
    'port'         => (int) (env('MAIL_PORT', 587) ?? 587),
    'encryption'   => strtolower((string) (env('MAIL_ENCRYPTION', 'tls') ?? 'tls')), // 'tls', 'ssl', atau ''
    'username'     => (string) (env('MAIL_USERNAME', '') ?? ''),
    'password'     => (string) (env('MAIL_PASSWORD', '') ?? ''),
    'from_address' => (string) (env('MAIL_FROM_ADDRESS', env('ADMIN_EMAIL', 'no-reply@spirit.ac.id')) ?? 'no-reply@spirit.ac.id'),
    'from_name'    => (string) (env('MAIL_FROM_NAME', 'SPIRIT Academic') ?? 'SPIRIT Academic'),
    'app_url'      => rtrim((string) (env('BASE_URL', 'http://localhost') ?? 'http://localhost'), '/'),
    'timeout'      => (int) (env('MAIL_TIMEOUT', 10) ?? 10),
];
