<?php

declare(strict_types=1);

namespace App\Helpers;

final class Security
{
    public const PASSWORD_MIN_LENGTH = 8;

    public static function e(string|int|float|null $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** @param array<string, mixed> $sessionConfig */
    public static function startSession(array $sessionConfig): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');

        $name = (string) ($sessionConfig['name'] ?? 'dapur_pedas_session');
        if ($name !== '') {
            session_name($name);
        }

        session_set_cookie_params([
            'lifetime' => (int) ($sessionConfig['lifetime'] ?? 0),
            'path' => '/',
            'domain' => '',
            'secure' => (bool) ($sessionConfig['secure'] ?? false),
            'httponly' => (bool) ($sessionConfig['httponly'] ?? true),
            'samesite' => (string) ($sessionConfig['samesite'] ?? 'Lax'),
        ]);

        session_start();
    }

    public static function regenerateSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function csrfToken(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new \RuntimeException('Session belum dimulai sebelum membuat CSRF token.');
        }

        if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_csrf_token'];
    }

    public static function verifyCsrfToken(?string $token): bool
    {
        if (
            session_status() !== PHP_SESSION_ACTIVE
            || !isset($_SESSION['_csrf_token'])
            || !is_string($_SESSION['_csrf_token'])
            || $token === null
            || $token === ''
        ) {
            return false;
        }

        return hash_equals($_SESSION['_csrf_token'], $token);
    }

    public static function hashPassword(string $plainPassword): string
    {
        return password_hash($plainPassword, PASSWORD_DEFAULT);
    }

    public static function verifyPassword(string $plainPassword, string $hash): bool
    {
        return password_verify($plainPassword, $hash);
    }

    public static function isValidNewPassword(string $plainPassword, int $minLength = self::PASSWORD_MIN_LENGTH): bool
    {
        return mb_strlen($plainPassword, 'UTF-8') >= max(self::PASSWORD_MIN_LENGTH, $minLength);
    }

    public static function isSafeUrl(string $url): bool
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return false;
        }

        // Izinkan path relatif aplikasi (bukan protocol-relative //evil.com).
        if (str_starts_with($trimmed, '/') && !str_starts_with($trimmed, '//')) {
            return true;
        }

        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true);
    }

    public static function sendSecurityHeaders(): void
    {
        if (headers_sent()) {
            return;
        }

        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
}
