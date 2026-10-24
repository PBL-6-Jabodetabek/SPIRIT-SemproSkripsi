<?php

require_once dirname(__DIR__) . '/core/Env.php';

$driver  = env('DB_CONNECTION', 'pgsql');
$host    = env('DB_HOST', 'localhost');
$port    = env('DB_PORT', $driver === 'pgsql' ? '5432' : '3306');
$db_name = env('DB_DATABASE', 'jabodetabek');
$user    = env('DB_USERNAME', 'postgres');
$pass    = env('DB_PASSWORD', '');

if ($driver === 'pgsql') {
    $dsn = "pgsql:host={$host};port={$port};dbname={$db_name}";
} else {
    $dsn = "mysql:host={$host};port={$port};dbname={$db_name};charset=utf8mb4";
}

$conn = new PDO($dsn, $user, $pass);
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
