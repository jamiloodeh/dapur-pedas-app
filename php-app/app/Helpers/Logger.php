<?php

declare(strict_types=1);

namespace App\Helpers;

final class Logger
{
    private const SENSITIVE_KEYS = [
        'password',
        'password_hash',
        'token',
        'csrf_token',
        'apikey',
        'api_key',
        'service_role_key',
        'authorization',
        'secret',
        'cookie',
    ];

    /** @param array<string, mixed> $context */
    public static function info(string $message, array $context = []): void
    {
        self::write('INFO', $message, $context);
    }

    /** @param array<string, mixed> $context */
    public static function warning(string $message, array $context = []): void
    {
        self::write('WARNING', $message, $context);
    }

    /** @param array<string, mixed> $context */
    public static function error(string $message, array $context = []): void
    {
        self::write('ERROR', $message, $context);
    }

    /** @param array<string, mixed> $context */
    private static function write(string $level, string $message, array $context): void
    {
        $root = defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__, 2);
        $logFile = $root . '/storage/logs/app.log';
        $safeContext = self::redact($context);

        $line = sprintf(
            "[%s] %s: %s %s\n",
            date('c'),
            $level,
            str_replace(["\r", "\n"], ' ', $message),
            $safeContext !== [] ? json_encode($safeContext, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : ''
        );

        @file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
    }

    /** @param array<mixed> $data
     *  @return array<mixed>
     */
    private static function redact(array $data): array
    {
        $clean = [];
        foreach ($data as $key => $value) {
            $lowerKey = strtolower((string) $key);
            $isSensitive = false;
            foreach (self::SENSITIVE_KEYS as $needle) {
                if (str_contains($lowerKey, $needle)) {
                    $isSensitive = true;
                    break;
                }
            }

            if ($isSensitive) {
                $clean[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $clean[$key] = self::redact($value);
            } else {
                $clean[$key] = $value;
            }
        }
        return $clean;
    }
}
