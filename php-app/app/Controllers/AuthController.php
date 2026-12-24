<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Logger;
use App\Helpers\Response;
use App\Helpers\Security;
use App\Middleware\AuthMiddleware;
use App\Services\AuthService;
use RuntimeException;

final class AuthController
{
    public function __construct(
        private readonly AuthService $auth,
    ) {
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
            Response::json([
                'ok' => false,
                'error' => $result['error'] ?? 'Gagal masuk.',
            ], $result['status']);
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
}
