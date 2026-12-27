<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Logger;
use App\Helpers\Response;
use App\Middleware\AuthMiddleware;
use App\Models\User;
use App\Services\MenuAvailabilityService;
use RuntimeException;

final class MenuAvailabilityController
{
    public function __construct(
        private readonly MenuAvailabilityService $availability,
        private readonly AuthMiddleware $auth,
    ) {
    }

    public function listMenus(): never
    {
        $user = $this->auth->requireRole([User::ROLE_ADMIN, User::ROLE_KASIR, User::ROLE_DAPUR]);
        $actorRole = (string) ($user['role'] ?? '');
        $this->guard(fn (): array => $this->availability->listStaffMenus($actorRole));
    }

    public function updateAvailability(int $menuId): never
    {
        $user = $this->auth->requireRole([User::ROLE_ADMIN, User::ROLE_KASIR, User::ROLE_DAPUR]);
        $input = $this->readInputAndVerifyCsrf();

        $actorUserId = (int) ($user['id'] ?? 0);
        $actorRole = (string) ($user['role'] ?? '');

        $this->guard(fn (): array => $this->availability->updateSoldOutStatus(
            menuId: $menuId,
            input: $input,
            actorUserId: $actorUserId,
            actorRole: $actorRole,
        ));
    }

    /** @param callable(): array<string, mixed> $action */
    private function guard(callable $action): never
    {
        try {
            $result = $action();
        } catch (RuntimeException $e) {
            Logger::warning('Menu availability endpoint unavailable', ['reason' => $e->getMessage()]);
            Response::json(['ok' => false, 'error' => 'Layanan ketersediaan menu belum terhubung ke database.'], 503);
        }

        $status = isset($result['status']) ? (int) $result['status'] : 200;
        unset($result['status']);
        Response::json($result, $status);
    }

    /** @return array<string, mixed> */
    private function readInputAndVerifyCsrf(): array
    {
        $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
        $payload = [];
        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input');
            if ($raw !== false && trim($raw) !== '') {
                $decoded = json_decode($raw, true);
                if (!is_array($decoded)) {
                    Response::json(['ok' => false, 'error' => 'Format JSON tidak valid.'], 400);
                }
                $payload = $decoded;
            }
        } elseif (is_array($_POST)) {
            $payload = $_POST;
        }

        $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        $token = is_string($headerToken) && trim($headerToken) !== ''
            ? trim($headerToken)
            : (isset($payload['_csrf_token']) && is_string($payload['_csrf_token']) ? trim($payload['_csrf_token']) : null);

        AuthMiddleware::requireCsrf($token);
        return $payload;
    }
}
