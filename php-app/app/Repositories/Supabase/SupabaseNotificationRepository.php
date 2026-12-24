<?php

declare(strict_types=1);

namespace App\Repositories\Supabase;

use App\Repositories\Contracts\NotificationRepositoryInterface;
use RuntimeException;

final class SupabaseNotificationRepository implements NotificationRepositoryInterface
{
    private const TABLE = 'notifications';
    private const SELECT_FIELDS = 'id,target_role,table_id,order_id,category,message,event_key,is_read,created_at';

    public function __construct(
        private readonly SupabaseClient $client,
    ) {
    }

    public function create(array $data): array
    {
        $rows = $this->client->insert(self::TABLE, $data);
        return $this->normalize($rows[0] ?? []);
    }

    public function createOnce(array $data): ?array
    {
        $eventKey = isset($data['event_key']) && is_string($data['event_key']) ? trim($data['event_key']) : '';
        if ($eventKey === '' || mb_strlen($eventKey, 'UTF-8') > 120) {
            throw new RuntimeException('event_key notifikasi wajib diisi (maksimal 120 karakter).');
        }
        $data['event_key'] = $eventKey;

        try {
            $rows = $this->client->insert(self::TABLE, $data);
        } catch (RuntimeException $e) {
            // PostgREST mengembalikan HTTP 409 saat melanggar unique constraint event_key.
            if (str_contains($e->getMessage(), 'HTTP 409')) {
                return null;
            }
            throw $e;
        }

        return $rows !== [] ? $this->normalize($rows[0]) : null;
    }

    /** @var array<int, string> */
    private const ALLOWED_ROLES = ['Dapur', 'Kasir', 'Admin'];

    public function listByTableId(int $tableId): array
    {
        $rows = $this->client->select(self::TABLE, [
            'select' => self::SELECT_FIELDS,
            'table_id' => 'eq.' . $tableId,
            'order' => 'id.desc',
            'limit' => '50',
        ]);
        return array_map([$this, 'normalize'], $rows);
    }

    public function listByRole(string $role, int $limit = 50): array
    {
        if (!in_array($role, self::ALLOWED_ROLES, true)) {
            return [];
        }
        $safeLimit = max(1, min(100, $limit));
        $rows = $this->client->select(self::TABLE, [
            'select' => self::SELECT_FIELDS,
            'target_role' => 'eq.' . $role,
            'order' => 'id.desc',
            'limit' => (string) $safeLimit,
        ]);
        return array_map([$this, 'normalize'], $rows);
    }

    public function countUnreadByRole(string $role): int
    {
        if (!in_array($role, self::ALLOWED_ROLES, true)) {
            return 0;
        }

        $total = 0;
        $pageSize = 500;
        $offset = 0;

        while (true) {
            $batch = $this->client->select(self::TABLE, [
                'select' => 'id',
                'target_role' => 'eq.' . $role,
                'is_read' => 'eq.false',
                'order' => 'id.asc',
                'limit' => (string) $pageSize,
                'offset' => (string) $offset,
            ]);
            $count = count($batch);
            $total += $count;
            if ($count < $pageSize) {
                break;
            }
            $offset += $pageSize;
        }

        return $total;
    }

    public function markReadForRole(int $id, string $role): bool
    {
        if ($id <= 0 || !in_array($role, self::ALLOWED_ROLES, true)) {
            return false;
        }
        $rows = $this->client->update(
            self::TABLE,
            [
                'id' => 'eq.' . $id,
                'target_role' => 'eq.' . $role,
            ],
            [
                'is_read' => true,
            ],
        );
        return $rows !== [];
    }

    /** @param array<string, mixed> $row
     *  @return array<string, mixed>
     */
    private function normalize(array $row): array
    {
        return [
            'id' => (int) ($row['id'] ?? 0),
            'target_role' => isset($row['target_role']) ? (string) $row['target_role'] : null,
            'table_id' => isset($row['table_id']) ? (int) $row['table_id'] : null,
            'order_id' => isset($row['order_id']) ? (int) $row['order_id'] : null,
            'category' => (string) ($row['category'] ?? 'Sistem'),
            'message' => (string) ($row['message'] ?? ''),
            'event_key' => isset($row['event_key']) && $row['event_key'] !== '' ? (string) $row['event_key'] : null,
            'is_read' => (bool) ($row['is_read'] ?? false),
            'created_at' => (string) ($row['created_at'] ?? ''),
        ];
    }
}
