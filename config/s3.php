<?php

require_once dirname(__DIR__) . '/core/Env.php';

return [
    'endpoint'   => env('S3_ENDPOINT'),
    'access_key' => env('S3_ACCESS_KEY'),
    'secret_key' => env('S3_SECRET_KEY'),
    'bucket'     => env('S3_BUCKET'),
    'region'     => !empty(env('S3_REGION')) ? env('S3_REGION') : 'us-east-1',
    'version'    => 'latest',
    'use_path_style_endpoint' => !empty(env('S3_ENDPOINT')),
];
