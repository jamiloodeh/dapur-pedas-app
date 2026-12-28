<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Logger;
use App\Helpers\Response;
use App\Middleware\AuthMiddleware;
use App\Services\OrderService;
use RuntimeException;

final class CustomerController
{
    public function __construct(
        private readonly OrderService $orders,
    ) {
    }

    public function getTable(): never
    {
        $qrToken = is_string($_GET['qr_token'] ?? null) ? $_GET['qr_token'] : '';
        $this->guard(fn (): array => $this->orders->resolveTableByQrToken($qrToken));
    }

    public function getMenu(): never
    {
        $this->guard(fn (): array => ['ok' => true, 'data' => $this->orders->getPublicCatalog()]);
    }

    public function createOrder(): never
    {
        $payload = $this->readInputAndVerifyCsrf();
        $qrToken = isset($payload['qr_token']) && is_string($payload['qr_token']) ? $payload['qr_token'] : '';
        $items = isset($payload['items']) && is_array($payload['items']) ? $payload['items'] : [];
        $customerName = array_key_exists('customer_name', $payload) ? $payload['customer_name'] : null;
        $sessionId = array_key_exists('session_id', $payload) ? $payload['session_id'] : null;

        $this->guard(fn (): array => $this->orders->createOrder($qrToken, $items, $customerName, $sessionId));
    }

    public function getOrderStatus(): never
    {
        $qrToken = is_string($_GET['qr_token'] ?? null) ? $_GET['qr_token'] : '';
        $this->guard(fn (): array => $this->orders->getTableOrderStatus($qrToken));
    }

    public function getNotifications(): never
    {
        $qrToken = is_string($_GET['qr_token'] ?? null) ? $_GET['qr_token'] : '';
        $this->guard(fn (): array => $this->orders->getTableNotifications($qrToken));
    }

    /** @param callable(): array<string, mixed> $action */
    private function guard(callable $action): never
    {
        try {
            $result = $action();
        } catch (RuntimeException $e) {
            Logger::warning('Customer endpoint unavailable', ['reason' => $e->getMessage()]);
            Response::json(['ok' => false, 'error' => 'Layanan pemesanan belum terhubung ke database.'], 503);
        }

        $status = isset($result['status']) ? (int) $result['status'] : 200;
        if ($status === 429 && isset($result['retry_after'])) {
            header('Retry-After: ' . max(1, (int) $result['retry_after']));
        }
        unset($result['status'], $result['retry_after']);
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
