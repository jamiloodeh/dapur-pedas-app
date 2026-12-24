<?php

declare(strict_types=1);

use App\Helpers\Env;

$port = (int) Env::get('DB_PORT', '3306');
if ($port < 1 || $port > 65535) {
    $port = 3306;
}

$charset = strtolower(trim(Env::get('DB_CHARSET', 'utf8mb4')));
if (!in_array($charset, ['utf8mb4', 'utf8'], true)) {
    $charset = 'utf8mb4';
}

return [
    'driver' => 'mysql',
    'host' => trim(Env::get('DB_HOST', '127.0.0.1')),
    'port' => $port,
    'database' => trim(Env::get('DB_NAME', 'dapur_pedas')),
    'username' => Env::get('DB_USER', 'root'),
    'password' => Env::get('DB_PASS', ''),
    'charset' => $charset,
    'timeout_seconds' => max(2, (int) Env::get('DB_TIMEOUT', '5')),
];
