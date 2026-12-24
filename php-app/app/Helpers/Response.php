<?php

declare(strict_types=1);

namespace App\Helpers;

final class Response
{
    /** @param array<string, mixed> $payload */
    public static function json(array $payload, int $status = 200): never
    {
        Security::sendSecurityHeaders();
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function redirect(string $path, int $status = 302): never
    {
        if (!Security::isSafeUrl($path)) {
            $path = '/';
        }
        Security::sendSecurityHeaders();
        http_response_code($status);
        header('Location: ' . $path);
        exit;
    }

    /** @param array<string, mixed> $data */
    public static function view(string $viewName, array $data = [], int $status = 200): never
    {
        $baseDir = realpath((defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__, 2)) . '/resources/views');
        if ($baseDir === false) {
            self::json(['ok' => false, 'error' => 'Direktori view tidak ditemukan.'], 500);
        }

        $candidate = realpath($baseDir . '/' . ltrim($viewName, '/') . '.php');
        if ($candidate === false || !str_starts_with($candidate, $baseDir . DIRECTORY_SEPARATOR)) {
            self::json(['ok' => false, 'error' => 'View tidak ditemukan.'], 404);
        }

        Security::sendSecurityHeaders();
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        extract($data, EXTR_SKIP);
        require $candidate;
        exit;
    }
}
