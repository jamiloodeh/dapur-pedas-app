<?php

declare(strict_types=1);

namespace App\Repositories\Supabase;

use App\Repositories\Contracts\TableRepositoryInterface;

final class SupabaseTableRepository implements TableRepositoryInterface
{
    private const TABLE = 'dining_tables';
    private const SELECT_FIELDS = 'id,table_code,label,qr_token,status,is_active,created_at,updated_at';

    public function __construct(
        private readonly SupabaseClient $client,
    ) {
    }

    public function listTables(bool $onlyActive = false): array
    {
        $query = ['select' => self::SELECT_FIELDS, 'order' => 'table_code.asc'];
        if ($onlyActive) {
            $query['is_active'] = 'eq.true';
        }
        return array_map([$this, 'normalize'], $this->client->select(self::TABLE, $query));
    }

    public function findById(int $id): ?array
    {
        $rows = $this->client->select(self::TABLE, [
            'select' => self::SELECT_FIELDS,
            'id' => 'eq.' . $id,
            'limit' => '1',
        ]);
        return $rows !== [] ? $this->normalize($rows[0]) : null;
    }

    public function findByCode(string $tableCode): ?array
    {
        $rows = $this->client->select(self::TABLE, [
            'select' => self::SELECT_FIELDS,
            'table_code' => 'eq.' . trim($tableCode),
            'limit' => '1',
        ]);
        return $rows !== [] ? $this->normalize($rows[0]) : null;
    }

    public function findByQrToken(string $qrToken): ?array
    {
        $rows = $this->client->select(self::TABLE, [
            'select' => self::SELECT_FIELDS,
            'qr_token' => 'eq.' . trim($qrToken),
            'limit' => '1',
        ]);
        return $rows !== [] ? $this->normalize($rows[0]) : null;
    }

    public function create(array $data): array
    {
        $rows = $this->client->insert(self::TABLE, $data);
        return $this->normalize($rows[0] ?? []);
    }

    public function update(int $id, array $data): array
    {
        $data['updated_at'] = gmdate('c');
        $rows = $this->client->update(self::TABLE, ['id' => 'eq.' . $id], $data);
        return $this->normalize($rows[0] ?? []);
    }

    public function hasUnpaidOrders(int $tableId): bool
    {
        $rows = $this->client->select('orders', [
            'select' => 'id',
            'table_id' => 'eq.' . $tableId,
            'payment_status' => 'eq.Belum',
            'status' => 'neq.Dibatalkan',
            'limit' => '1',
        ]);
        return $rows !== [];
    }

    public function closeActiveSessions(int $tableId): void
    {
        $this->client->update(
            'table_sessions',
            [
                'table_id' => 'eq.' . $tableId,
                'status' => 'eq.Aktif',
            ],
            [
                'status' => 'Selesai',
                'closed_at' => gmdate('c'),
            ]
        );
    }

    public function closeSessionIfComplete(int $sessionId, ?string $closedAtIsoUtc = null): bool
    {
        if ($sessionId <= 0) {
            return false;
        }

        $sessions = $this->client->select('table_sessions', [
            'select' => 'id,table_id,status',
            'id' => 'eq.' . $sessionId,
            'limit' => '1',
        ]);
        if ($sessions === [] || (string) ($sessions[0]['status'] ?? '') !== 'Aktif') {
            return false;
        }

        $tableId = (int) ($sessions[0]['table_id'] ?? 0);
        if ($tableId <= 0) {
            return false;
        }

        $orders = $this->client->select('orders', [
            'select' => 'id,status,payment_status',
            'session_id' => 'eq.' . $sessionId,
        ]);
        if ($orders === []) {
            return false;
        }

        foreach ($orders as $order) {
            $rowStatus = (string) ($order['status'] ?? '');
            if ($rowStatus === 'Dibatalkan') {
                continue;
            }
            if (
                (string) ($order['payment_status'] ?? 'Belum') !== 'Lunas'
                || $rowStatus !== 'Selesai'
            ) {
                return false;
            }
        }

        $closedAt = ($closedAtIsoUtc !== null && trim($closedAtIsoUtc) !== '') ? $closedAtIsoUtc : gmdate('c');
        $this->client->update(
            'table_sessions',
            [
                'id' => 'eq.' . $sessionId,
                'status' => 'eq.Aktif',
            ],
            [
                'status' => 'Selesai',
                'closed_at' => $closedAt,
            ]
        );

        $table = $this->findById($tableId);
        if ($table !== null && (string) ($table['status'] ?? '') !== 'Nonaktif') {
            $otherActive = $this->client->select('table_sessions', [
                'select' => 'id',
                'table_id' => 'eq.' . $tableId,
                'status' => 'eq.Aktif',
                'limit' => '1',
            ]);
            if ($otherActive === []) {
                $this->update($tableId, ['status' => 'Tersedia']);
            }
        }

        return true;
    }

    /** @param array<string, mixed> $row
     *  @return array<string, mixed>
     */
    private function normalize(array $row): array
    {
        return [
            'id' => (int) ($row['id'] ?? 0),
            'table_code' => (string) ($row['table_code'] ?? ''),
            'label' => (string) ($row['label'] ?? ''),
            'qr_token' => (string) ($row['qr_token'] ?? ''),
            'status' => (string) ($row['status'] ?? 'Tersedia'),
            'is_active' => (bool) ($row['is_active'] ?? false),
        ];
    }
}
