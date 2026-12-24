<?php

declare(strict_types=1);

use App\Helpers\Env;

return [
    'name' => Env::get('APP_NAME', 'Dapur Pedas (contoh)'),
    'env' => Env::get('APP_ENV', 'local'),
    'debug' => Env::getBool('APP_DEBUG', false),
    'url' => rtrim(Env::get('APP_URL', 'http://localhost:8000'), '/'),
    'timezone' => Env::get('APP_TIMEZONE', 'Asia/Jakarta'),
    'session' => [
        'name' => Env::get('SESSION_NAME', 'dapur_pedas_session'),
        'secure' => Env::getBool('SESSION_SECURE', false),
        'samesite' => 'Lax',
        'httponly' => true,
        'lifetime' => 0,
    ],
    'security' => [
        'password_min_length' => max(8, (int) Env::get('PASSWORD_MIN_LENGTH', '8')),
    ],
    'db_driver' => Env::get('DB_DRIVER', 'mysql'),
];
