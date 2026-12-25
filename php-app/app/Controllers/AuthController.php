<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Logger;
use App\Helpers\LoginRateLimiter;
use App\Helpers\Response;
use App\Helpers\Security;
use App\Middleware\AuthMiddleware;
use App\Services\AuthService;
use RuntimeException;

final class AuthController
{
    private readonly LoginRateLimiter $rateLimiter;

    public function __construct(
        private readonly AuthService $auth,
        ?LoginRateLimiter $rateLimiter = null,
    ) {
        $storageBase = defined('APP_ROOT') ? APP_ROOT . '/storage/rate_limits' : dirname(__DIR__, 2) . '/storage/rate_limits';
        $this->rateLimiter = $rateLimiter ?? new LoginRateLimiter($storageBase);
    }

    public function csrf(): never
    {
        Response::json([
            'ok' => true,
            'csrf_token' => Security::csrfToken(),
        ]);
    }

    public function me(): never
    {
        $user = $this->auth->currentUser();
        if ($user === null) {
            Response::json([
                'ok' => false,
                'authenticated' => false,
                'user' => null,
                'csrf_token' => Security::csrfToken(),
            ], 401);
        }

        Response::json([
            'ok' => true,
            'authenticated' => true,
            'user' => $user,
            'csrf_token' => Security::csrfToken(),
        ]);
    }

    public function login(): never
    {
        $payload = $this->readInput();
        $csrfToken = $this->extractCsrfToken($payload);
        AuthMiddleware::requireCsrf($csrfToken);

        $username = isset($payload['username']) && is_string($payload['username']) ? $payload['username'] : '';
        $password = isset($payload['password']) && is_string($payload['password']) ? $payload['password'] : '';
        $cleanUsername = trim($username);
        $clientIp = $this->resolveClientIp();

        if ($cleanUsername !== '' && $password !== '' && mb_strlen($cleanUsername, 'UTF-8') <= 60) {
            $limitState = $this->rateLimiter->status($cleanUsername, $clientIp);
            if ($limitState['blocked']) {
                header('Retry-After: ' . $limitState['retry_after']);
                Logger::warning('Login blocked by rate limit', ['username' => $cleanUsername]);
                Response::json([
                    'ok' => false,
                    'error' => LoginRateLimiter::formatWaitMessage($limitState['retry_after']),
                ], 429);
            }
        }

        try {
            $result = $this->auth->attemptLogin($username, $password);
        } catch (RuntimeException $e) {
            Logger::warning('Login unavailable due to database configuration', ['reason' => $e->getMessage()]);
            Response::json([
                'ok' => false,
                'error' => 'Layanan autentikasi belum terhubung ke database.',
            ], 503);
        }

        if (!$result['ok']) {
            if ($result['status'] === 401 && $cleanUsername !== '') {
                $updatedLimit = $this->rateLimiter->recordFailure($cleanUsername, $clientIp);
                if ($updatedLimit['blocked']) {
                    header('Retry-After: ' . $updatedLimit['retry_after']);
                    Logger::warning('Login lockout triggered', ['username' => $cleanUsername]);
                    Response::json([
                        'ok' => false,
                        'error' => LoginRateLimiter::formatWaitMessage($updatedLimit['retry_after']),
                    ], 429);
                }
            }

            Response::json([
                'ok' => false,
                'error' => $result['error'] ?? 'Gagal masuk.',
            ], $result['status']);
        }

        if ($cleanUsername !== '') {
            $this->rateLimiter->reset($cleanUsername, $clientIp);
        }

        Response::json([
            'ok' => true,
            'user' => $result['user'],
            'csrf_token' => Security::csrfToken(),
        ]);
    }

    public function logout(): never
    {
        $payload = $this->readInput();
        $csrfToken = $this->extractCsrfToken($payload);
        AuthMiddleware::requireCsrf($csrfToken);

        $this->auth->logout();

        Response::json([
            'ok' => true,
            'message' => 'Berhasil keluar.',
        ]);
    }

    /** @return array<string, mixed> */
    private function readInput(): array
    {
        $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input');
            if ($raw === false || trim($raw) === '') {
                return [];
            }
            $decoded = json_decode($raw, true);
            return is_array($decoded) ? $decoded : [];
        }

        return is_array($_POST) ? $_POST : [];
    }

    /** @param array<string, mixed> $payload */
    private function extractCsrfToken(array $payload): ?string
    {
        $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (is_string($headerToken) && trim($headerToken) !== '') {
            return trim($headerToken);
        }

        $bodyToken = $payload['_csrf_token'] ?? null;
        if (is_string($bodyToken) && trim($bodyToken) !== '') {
            return trim($bodyToken);
        }

        return null;
    }

    private function resolveClientIp(): string
    {
        $remoteAddr = $_SERVER['REMOTE_ADDR'] ?? '';
        return is_string($remoteAddr) && trim($remoteAddr) !== ''
            ? trim($remoteAddr)
            : 'unknown';
    }
}
