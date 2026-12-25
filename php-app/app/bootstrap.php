<?php

declare(strict_types=1);

// Autoloader sederhana untuk namespace App\ tanpa Composer/framework.
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $path = __DIR__ . '/' . str_replace('\\', '/', $relative) . '.php';

    if (is_file($path)) {
        require_once $path;
    }
});

use App\Helpers\Env;
use App\Helpers\Logger;
use App\Helpers\Response;
use App\Helpers\Security;

define('APP_ROOT', dirname(__DIR__));

Env::load(APP_ROOT . '/.env');

$appConfig = require APP_ROOT . '/config/app.php';
date_default_timezone_set($appConfig['timezone']);

if (PHP_SAPI !== 'cli') {
    Security::startSession($appConfig['session']);
}

set_exception_handler(static function (Throwable $e) use ($appConfig): void {
    Logger::error('Unhandled exception', [
        'type' => $e::class,
        'message' => $e->getMessage(),
        'file' => basename($e->getFile()),
        'line' => $e->getLine(),
    ]);

    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, '[ERROR] ' . $e::class . ': ' . $e->getMessage() . "\n");
        exit(1);
    }

    $payload = [
        'ok' => false,
        'error' => $appConfig['debug']
            ? $e->getMessage()
            : 'Terjadi kesalahan pada server. Silakan coba lagi.',
    ];

    Response::json($payload, 500);
});

return $appConfig;
