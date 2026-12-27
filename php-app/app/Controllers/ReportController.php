<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Logger;
use App\Helpers\Response;
use App\Middleware\AuthMiddleware;
use App\Models\User;
use App\Services\ReportService;
use RuntimeException;

final class ReportController
{
    public function __construct(
        private readonly ReportService $reports,
        private readonly AuthMiddleware $auth,
    ) {
    }

    public function getDashboard(): never
    {
        $this->auth->requireRole([User::ROLE_ADMIN]);
        $period = isset($_GET['period']) && is_string($_GET['period']) ? $_GET['period'] : 'daily';
        $date = isset($_GET['date']) && is_string($_GET['date']) ? $_GET['date'] : null;
        $startDate = isset($_GET['start_date']) && is_string($_GET['start_date']) ? $_GET['start_date'] : null;
        $endDate = isset($_GET['end_date']) && is_string($_GET['end_date']) ? $_GET['end_date'] : null;
        $search = isset($_GET['search']) && is_string($_GET['search']) ? $_GET['search'] : '';
        $this->guard(fn (): array => $this->reports->getDashboard(null, $period, $date, $startDate, $endDate, $search));
    }

    public function getSalesReport(): never
    {
        $this->auth->requireRole([User::ROLE_ADMIN]);
        $period = isset($_GET['period']) && is_string($_GET['period']) ? $_GET['period'] : 'daily';
        $this->guard(fn (): array => $this->reports->getSalesReport($period));
    }

    public function listNotifications(): never
    {
        $this->auth->requireRole([User::ROLE_ADMIN]);
        $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 50;
        $this->guard(fn (): array => $this->reports->listAdminNotifications($limit));
    }

    public function markNotificationRead(int $id): never
    {
        $this->auth->requireRole([User::ROLE_ADMIN]);
        $this->readInputAndVerifyCsrf();
        $this->guard(fn (): array => $this->reports->markAdminNotificationRead($id));
    }

    /** @param callable(): array<string, mixed> $action */
    private function guard(callable $action): never
    {
        try {
            $result = $action();
        } catch (RuntimeException $e) {
            Logger::warning('Report endpoint unavailable', ['reason' => $e->getMessage()]);
            Response::json(['ok' => false, 'error' => 'Layanan laporan belum terhubung ke database.'], 503);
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
