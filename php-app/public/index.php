<?php

declare(strict_types=1);

$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url($requestUri, PHP_URL_PATH);
$path = is_string($path) ? $path : '/';

if (PHP_SAPI === 'cli-server' && $path !== '/') {
    $decodedPath = rawurldecode($path);
    $publicDir = realpath(__DIR__);
    if (!str_contains($decodedPath, "\0") && $publicDir !== false) {
        $candidate = realpath($publicDir . $decodedPath);
        if (
            $candidate !== false
            && is_file($candidate)
            && str_starts_with($candidate, $publicDir . DIRECTORY_SEPARATOR)
            && !str_starts_with(basename($candidate), '.')
            && strtolower(pathinfo($candidate, PATHINFO_EXTENSION)) !== 'php'
        ) {
            return false;
        }
    }
}

$appConfig = require dirname(__DIR__) . '/app/bootstrap.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

$router = require APP_ROOT . '/routes/web.php';
$router($method, $path, $appConfig);
