<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Logger;
use App\Helpers\Response;
use App\Middleware\AuthMiddleware;
use App\Models\User;
use App\Services\KitchenService;
use RuntimeException;

final class KitchenController
{
    public function __construct(
        private readonly KitchenService $kitchen,
        private readonly AuthMiddleware $auth,
    ) {
    }

    public function getQueue(): never
    {
        $this->auth->requireRole([User::ROLE_DAPUR, User::ROLE_ADMIN]);
        $status = isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : null;
        $this->guard(fn (): array => $this->kitchen->getQueue($status));
    }

    public function getHistory(): never
    {
        $this->auth->requireRole([User::ROLE_DAPUR, User::ROLE_ADMIN]);
        $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 50;
        $this->guard(fn (): array => $this->kitchen->getHistory($limit));
    }

    public function getOrderDetail(int $orderId): never
    {
        $this->auth->requireRole([User::ROLE_DAPUR, User::ROLE_ADMIN]);
        $this->guard(fn (): array => $this->kitchen->getOrderDetail($orderId));
    }

    public function advanceStatus(int $orderId): never
    {
        $user = $this->auth->requireRole([User::ROLE_DAPUR, User::ROLE_ADMIN]);
        $input = $this->readInputAndVerifyCsrf();

        $targetStatus = isset($input['status']) && is_string($input['status']) ? $input['status'] : '';
        $note = isset($input['note']) && is_string($input['note']) ? $input['note'] : '';

        $this->guard(fn (): array => $this->kitchen->advanceOrderStatus(
            $orderId,
            $targetStatus,
            (int) ($user['id'] ?? 0),
            (string) ($user['role'] ?? User::ROLE_DAPUR),
            $note,
        ));
    }

    public function cancelOrder(int $orderId): never
    {
        $user = $this->auth->requireRole([User::ROLE_DAPUR, User::ROLE_ADMIN]);
        $input = $this->readInputAndVerifyCsrf();

        $reason = isset($input['reason']) && is_string($input['reason']) ? $input['reason'] : '';

        $this->guard(fn (): array => $this->kitchen->cancelOrder(
            $orderId,
            $reason,
            (int) ($user['id'] ?? 0),
            (string) ($user['role'] ?? User::ROLE_DAPUR),
        ));
    }

    public function listNotifications(): never
    {
        $this->auth->requireRole([User::ROLE_DAPUR, User::ROLE_ADMIN]);
        $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 50;
        $this->guard(fn (): array => $this->kitchen->listNotifications($limit));
    }

    public function markNotificationRead(int $id): never
    {
        $this->auth->requireRole([User::ROLE_DAPUR, User::ROLE_ADMIN]);
        $this->readInputAndVerifyCsrf();
        $this->guard(fn (): array => $this->kitchen->markNotificationRead($id));
    }

    /** @param callable(): array<string, mixed> $action */
    private function guard(callable $action): never
    {
        try {
            $result = $action();
        } catch (RuntimeException $e) {
            Logger::warning('Kitchen endpoint unavailable', ['reason' => $e->getMessage()]);
            Response::json(['ok' => false, 'error' => 'Layanan dapur belum terhubung ke database.'], 503);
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
                if (is_array($decoded)) {
                    $payload = $decoded;
                }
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
