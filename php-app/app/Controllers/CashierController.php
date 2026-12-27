<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Logger;
use App\Helpers\Response;
use App\Middleware\AuthMiddleware;
use App\Models\User;
use App\Services\CashierService;
use RuntimeException;

final class CashierController
{
    public function __construct(
        private readonly CashierService $cashier,
        private readonly AuthMiddleware $auth,
    ) {
    }

    public function listBills(): never
    {
        $this->auth->requireRole([User::ROLE_KASIR, User::ROLE_ADMIN]);
        $status = isset($_GET['payment_status']) && is_string($_GET['payment_status']) ? $_GET['payment_status'] : null;
        $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 100;
        $this->guard(fn (): array => $this->cashier->listBills($status, $limit));
    }

    public function listOrders(): never
    {
        $this->auth->requireRole([User::ROLE_KASIR, User::ROLE_ADMIN]);
        $status = isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : null;
        $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 150;
        $this->guard(fn (): array => $this->cashier->listOrders($status, $limit));
    }

    public function confirmPayment(int $orderId): never
    {
        $user = $this->auth->requireRole([User::ROLE_KASIR, User::ROLE_ADMIN]);
        $input = $this->readInputAndVerifyCsrf();

        $method = isset($input['method']) && is_string($input['method']) ? $input['method'] : '';
        $rawCashReceived = $input['cash_received_int'] ?? null;
        $rawVerified = $input['manual_verified'] ?? null;
        $manualVerified = $rawVerified === true || $rawVerified === 'true' || $rawVerified === 1 || $rawVerified === '1';

        $this->guard(fn (): array => $this->cashier->confirmPayment(
            orderId: $orderId,
            method: $method,
            rawCashReceived: $rawCashReceived,
            actorUserId: (int) ($user['id'] ?? 0),
            actorName: (string) ($user['name'] ?? ''),
            actorRole: (string) ($user['role'] ?? ''),
            manualVerified: $manualVerified,
        ));
    }

    public function getReceipt(int $orderId): never
    {
        $this->auth->requireRole([User::ROLE_KASIR, User::ROLE_ADMIN]);
        $this->guard(fn (): array => $this->cashier->getReceipt($orderId));
    }

    public function listTransactions(): never
    {
        $this->auth->requireRole([User::ROLE_KASIR, User::ROLE_ADMIN]);
        $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 100;
        $this->guard(fn (): array => $this->cashier->listTransactions($limit));
    }

    public function listNotifications(): never
    {
        $this->auth->requireRole([User::ROLE_KASIR, User::ROLE_ADMIN]);
        $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 50;
        $this->guard(fn (): array => $this->cashier->listNotifications($limit));
    }

    public function markNotificationRead(int $id): never
    {
        $this->auth->requireRole([User::ROLE_KASIR, User::ROLE_ADMIN]);
        $this->readInputAndVerifyCsrf();
        $this->guard(fn (): array => $this->cashier->markNotificationRead($id));
    }

    /** @param callable(): array<string, mixed> $action */
    private function guard(callable $action): never
    {
        try {
            $result = $action();
        } catch (RuntimeException $e) {
            Logger::warning('Cashier endpoint unavailable', ['reason' => $e->getMessage()]);
            Response::json(['ok' => false, 'error' => 'Layanan kasir belum terhubung ke database.'], 503);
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
