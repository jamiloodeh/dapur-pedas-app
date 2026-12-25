<?php

declare(strict_types=1);

namespace App\Repositories\Supabase;

use App\Repositories\Contracts\OrderRepositoryInterface;

final class SupabaseOrderRepository implements OrderRepositoryInterface
{
    public function __construct(
        private readonly SupabaseClient $client,
    ) {
    }

    public function findActiveSessionByTableId(int $tableId): ?array
    {
        $rows = $this->client->select('table_sessions', [
            'select' => 'id,table_id,status,opened_at,closed_at',
            'table_id' => 'eq.' . $tableId,
            'status' => 'eq.Aktif',
            'order' => 'id.desc',
            'limit' => '1',
        ]);
        return $rows !== [] ? $rows[0] : null;
    }

    public function createTableSession(int $tableId): array
    {
        $rows = $this->client->insert('table_sessions', [
            'table_id' => $tableId,
            'status' => 'Aktif',
            'opened_at' => gmdate('c'),
        ]);
        return $rows[0] ?? [];
    }

    public function createOrder(array $orderData): array
    {
        $rows = $this->client->insert('orders', $orderData);
        return $this->normalizeOrder($rows[0] ?? []);
    }

    public function createOrderItem(array $itemData): array
    {
        $rows = $this->client->insert('order_items', $itemData);
        return $this->normalizeOrderItem($rows[0] ?? []);
    }

    public function createOrderItemAddon(array $addonData): array
    {
        $rows = $this->client->insert('order_item_addons', $addonData);
        return $rows[0] ?? [];
    }

    public function createStatusLog(array $logData): array
    {
        $rows = $this->client->insert('order_status_logs', $logData);
        return $rows[0] ?? [];
    }

    /** @var array<int, string> */
    private const ALLOWED_STATUSES = ['Menunggu', 'Diterima', 'Diproses', 'Siap', 'Selesai', 'Dibatalkan'];

    public function findById(int $orderId): ?array
    {
        if ($orderId <= 0) {
            return null;
        }
        $rows = $this->client->select('orders', [
            'select' => 'id,order_no,trx_no,table_id,session_id,status,payment_status,total_int,cancelled_reason,cancelled_at,cancelled_by_user_id,created_at,updated_at',
            'id' => 'eq.' . $orderId,
            'limit' => '1',
        ]);
        return $rows !== [] ? $this->normalizeOrder($rows[0]) : null;
    }

    public function listByStatuses(array $statuses, int $limit = 100, string $sortOrder = 'asc'): array
    {
        $valid = array_values(array_intersect(self::ALLOWED_STATUSES, $statuses));
        if ($valid === []) {
            return [];
        }
        $safeLimit = max(1, min(200, $limit));
        $direction = strtolower($sortOrder) === 'desc' ? 'desc' : 'asc';

        $rows = $this->client->select('orders', [
            'select' => 'id,order_no,trx_no,table_id,session_id,status,payment_status,total_int,created_at,updated_at',
            'status' => 'in.(' . implode(',', $valid) . ')',
            'order' => 'id.' . $direction,
            'limit' => (string) $safeLimit,
        ]);
        return array_map([$this, 'normalizeOrder'], $rows);
    }

    public function updateStatusIfCurrent(int $orderId, string $expectedCurrentStatus, string $nextStatus): ?array
    {
        if ($orderId <= 0) {
            return null;
        }
        if (!in_array($expectedCurrentStatus, self::ALLOWED_STATUSES, true) || !in_array($nextStatus, self::ALLOWED_STATUSES, true)) {
            return null;
        }

        $rows = $this->client->update(
            'orders',
            [
                'id' => 'eq.' . $orderId,
                'status' => 'eq.' . $expectedCurrentStatus,
            ],
            [
                'status' => $nextStatus,
                'updated_at' => gmdate('c'),
            ],
        );

        return $rows !== [] ? $this->normalizeOrder($rows[0]) : null;
    }

    private const PAGE_SIZE = 500;

    public function listAllByStatuses(array $statuses): array
    {
        $valid = array_values(array_intersect(self::ALLOWED_STATUSES, $statuses));
        if ($valid === []) {
            return [];
        }

        $results = [];
        $offset = 0;

        while (true) {
            $batch = $this->client->select('orders', [
                'select' => 'id,order_no,trx_no,table_id,session_id,status,payment_status,total_int,created_at,updated_at',
                'status' => 'in.(' . implode(',', $valid) . ')',
                'order' => 'id.asc',
                'limit' => (string) self::PAGE_SIZE,
                'offset' => (string) $offset,
            ]);

            foreach ($batch as $row) {
                $results[] = $this->normalizeOrder($row);
            }

            if (count($batch) < self::PAGE_SIZE) {
                break;
            }
            $offset += self::PAGE_SIZE;
        }

        return $results;
    }

    public function listByIds(array $orderIds): array
    {
        $cleanIds = array_values(array_unique(array_filter(
            array_map('intval', $orderIds),
            static fn (int $id): bool => $id > 0,
        )));

        if ($cleanIds === []) {
            return [];
        }

        $results = [];
        foreach (array_chunk($cleanIds, 100) as $chunk) {
            $rows = $this->client->select('orders', [
                'select' => 'id,order_no,trx_no,table_id,session_id,status,payment_status,total_int,created_at,updated_at',
                'id' => 'in.(' . implode(',', $chunk) . ')',
            ]);
            foreach ($rows as $row) {
                $results[] = $this->normalizeOrder($row);
            }
        }

        return $results;
    }

    /** @var array<int, string> */
    private const ALLOWED_PAYMENT_STATUSES = ['Belum', 'Lunas'];

    public function listByPaymentStatus(string $paymentStatus, int $limit = 100, string $sortOrder = 'desc'): array
    {
        if (!in_array($paymentStatus, self::ALLOWED_PAYMENT_STATUSES, true)) {
            return [];
        }
        $safeLimit = max(1, min(200, $limit));
        $direction = strtolower($sortOrder) === 'asc' ? 'asc' : 'desc';

        $query = [
            'select' => 'id,order_no,trx_no,table_id,session_id,status,payment_status,total_int,cancelled_reason,cancelled_at,cancelled_by_user_id,created_at,updated_at',
            'payment_status' => 'eq.' . $paymentStatus,
            'order' => 'id.' . $direction,
            'limit' => (string) $safeLimit,
        ];
        if ($paymentStatus === 'Belum') {
            $query['status'] = 'neq.Dibatalkan';
        }
        $rows = $this->client->select('orders', $query);
        return array_map([$this, 'normalizeOrder'], $rows);
    }

    public function listAllByPaymentStatus(string $paymentStatus): array
    {
        if (!in_array($paymentStatus, self::ALLOWED_PAYMENT_STATUSES, true)) {
            return [];
        }

        $results = [];
        $offset = 0;

        while (true) {
            $query = [
                'select' => 'id,order_no,trx_no,table_id,session_id,status,payment_status,total_int,cancelled_reason,cancelled_at,cancelled_by_user_id,created_at,updated_at',
                'payment_status' => 'eq.' . $paymentStatus,
                'order' => 'id.asc',
                'limit' => (string) self::PAGE_SIZE,
                'offset' => (string) $offset,
            ];
            if ($paymentStatus === 'Belum') {
                $query['status'] = 'neq.Dibatalkan';
            }
            $batch = $this->client->select('orders', $query);

            foreach ($batch as $row) {
                $results[] = $this->normalizeOrder($row);
            }

            if (count($batch) < self::PAGE_SIZE) {
                break;
            }
            $offset += self::PAGE_SIZE;
        }

        return $results;
    }

    public function markOrderPaidIfUnpaid(int $orderId): ?array
    {
        if ($orderId <= 0) {
            return null;
        }

        $rows = $this->client->update(
            'orders',
            [
                'id' => 'eq.' . $orderId,
                'payment_status' => 'eq.Belum',
                'status' => 'neq.Dibatalkan',
            ],
            [
                'payment_status' => 'Lunas',
                'updated_at' => gmdate('c'),
            ],
        );

        return $rows !== [] ? $this->normalizeOrder($rows[0]) : null;
    }

    public function listOrdersByTableSession(int $tableId, int $sessionId): array
    {
        $rows = $this->client->select('orders', [
            'select' => 'id,order_no,trx_no,table_id,session_id,status,payment_status,total_int,created_at,updated_at',
            'table_id' => 'eq.' . $tableId,
            'session_id' => 'eq.' . $sessionId,
            'order' => 'id.desc',
        ]);
        return array_map([$this, 'normalizeOrder'], $rows);
    }

    public function listOrderItems(int $orderId): array
    {
        $rows = $this->client->select('order_items', [
            'select' => 'id,order_id,menu_id,menu_name_snapshot,spice_level_id,spice_name_snapshot,spice_extra_int,qty,unit_price_int,line_total_int,note',
            'order_id' => 'eq.' . $orderId,
            'order' => 'id.asc',
        ]);
        return array_map([$this, 'normalizeOrderItem'], $rows);
    }

    public function listOrderItemAddons(int $orderItemId): array
    {
        $rows = $this->client->select('order_item_addons', [
            'select' => 'id,order_item_id,addon_id,addon_name_snapshot,addon_price_int',
            'order_item_id' => 'eq.' . $orderItemId,
            'order' => 'id.asc',
        ]);
        return array_map(static fn (array $row): array => [
            'id' => (int) ($row['id'] ?? 0),
            'order_item_id' => (int) ($row['order_item_id'] ?? 0),
            'addon_id' => isset($row['addon_id']) ? (int) $row['addon_id'] : null,
            'addon_name_snapshot' => (string) ($row['addon_name_snapshot'] ?? ''),
            'addon_price_int' => (int) ($row['addon_price_int'] ?? 0),
        ], $rows);
    }

    public function transaction(callable $callback): mixed
    {
        // Catatan: Supabase PostgREST tidak mendukung transaksi multi-request di sisi klien.
        return $callback();
    }

    public function cancelOrderIfWaiting(int $orderId, string $reason, int $cancelledByUserId): ?array
    {
        $cleanReason = trim($reason);
        if ($orderId <= 0 || $cleanReason === '') {
            return null;
        }

        $now = gmdate('c');
        $rows = $this->client->update(
            'orders',
            [
                'id' => 'eq.' . $orderId,
                'status' => 'eq.Menunggu',
                'payment_status' => 'eq.Belum',
            ],
            [
                'status' => 'Dibatalkan',
                'cancelled_reason' => mb_substr($cleanReason, 0, 255, 'UTF-8'),
                'cancelled_at' => $now,
                'cancelled_by_user_id' => $cancelledByUserId > 0 ? $cancelledByUserId : null,
                'updated_at' => $now,
            ],
        );

        return $rows !== [] ? $this->normalizeOrder($rows[0]) : null;
    }

    public function listStatusLogs(int $orderId): array
    {
        $rows = $this->client->select('order_status_logs', [
            'select' => 'id,order_id,from_status,to_status,changed_by_user_id,note,created_at',
            'order_id' => 'eq.' . $orderId,
            'order' => 'id.asc',
        ]);
        return array_map(static fn (array $row): array => [
            'id' => (int) ($row['id'] ?? 0),
            'from_status' => isset($row['from_status']) ? (string) $row['from_status'] : null,
            'to_status' => (string) ($row['to_status'] ?? ''),
            'note' => (string) ($row['note'] ?? ''),
            'created_at' => (string) ($row['created_at'] ?? ''),
        ], $rows);
    }

    /** @param array<string, mixed> $row
     *  @return array<string, mixed>
     */
    private function normalizeOrder(array $row): array
    {
        return [
            'id' => (int) ($row['id'] ?? 0),
            'order_no' => (string) ($row['order_no'] ?? ''),
            'trx_no' => (string) ($row['trx_no'] ?? ''),
            'table_id' => (int) ($row['table_id'] ?? 0),
            'session_id' => (int) ($row['session_id'] ?? 0),
            'status' => (string) ($row['status'] ?? 'Menunggu'),
            'payment_status' => (string) ($row['payment_status'] ?? 'Belum'),
            'total_int' => (int) ($row['total_int'] ?? 0),
            'cancelled_reason' => isset($row['cancelled_reason']) && $row['cancelled_reason'] !== '' ? (string) $row['cancelled_reason'] : null,
            'cancelled_at' => isset($row['cancelled_at']) && $row['cancelled_at'] !== null ? (string) $row['cancelled_at'] : null,
            'cancelled_by_user_id' => isset($row['cancelled_by_user_id']) ? (int) $row['cancelled_by_user_id'] : null,
            'created_at' => (string) ($row['created_at'] ?? ''),
            'updated_at' => (string) ($row['updated_at'] ?? ''),
        ];
    }

    /** @param array<string, mixed> $row
     *  @return array<string, mixed>
     */
    private function normalizeOrderItem(array $row): array
    {
        return [
            'id' => (int) ($row['id'] ?? 0),
            'order_id' => (int) ($row['order_id'] ?? 0),
            'menu_id' => (int) ($row['menu_id'] ?? 0),
            'menu_name_snapshot' => (string) ($row['menu_name_snapshot'] ?? ''),
            'spice_level_id' => isset($row['spice_level_id']) ? (int) $row['spice_level_id'] : null,
            'spice_name_snapshot' => isset($row['spice_name_snapshot']) ? (string) $row['spice_name_snapshot'] : null,
            'spice_extra_int' => (int) ($row['spice_extra_int'] ?? 0),
            'qty' => (int) ($row['qty'] ?? 0),
            'unit_price_int' => (int) ($row['unit_price_int'] ?? 0),
            'line_total_int' => (int) ($row['line_total_int'] ?? 0),
            'note' => (string) ($row['note'] ?? ''),
        ];
    }
}
