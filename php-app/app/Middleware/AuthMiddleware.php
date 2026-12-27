<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\Response;
use App\Helpers\Security;
use App\Services\AuthService;

final class AuthMiddleware
{
    public function __construct(
        private readonly AuthService $auth,
    ) {
    }

    /** @return array<string, mixed> */
    public function requireAuth(): array
    {
        $user = $this->auth->currentUser();
        if ($user === null) {
            Response::json([
                'ok' => false,
                'error' => 'Silakan masuk terlebih dahulu.',
            ], 401);
        }

        return $user;
    }

    /**
     * @param array<int, string> $allowedRoles
     * @return array<string, mixed>
     */
    public function requireRole(array $allowedRoles): array
    {
        $user = $this->requireAuth();
        if (!in_array((string) $user['role'], $allowedRoles, true)) {
            Response::json([
                'ok' => false,
                'error' => 'Akses ditolak untuk peran Anda.',
            ], 403);
        }

        return $user;
    }

    public function refreshCurrentUserName(int $userId, string $name): void
    {
        $this->auth->updateSessionUserName($userId, $name);
    }

    public function refreshCurrentUserPhoto(int $userId, ?string $photoPath): void
    {
        $this->auth->updateSessionUserPhoto($userId, $photoPath);
    }

    public static function requireCsrf(?string $token): void
    {
        if (!Security::verifyCsrfToken($token)) {
            Response::json([
                'ok' => false,
                'error' => 'Token keamanan (CSRF) tidak valid atau kedaluwarsa. Muat ulang halaman.',
            ], 419);
        }
    }
}
