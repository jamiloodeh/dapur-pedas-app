<?php

declare(strict_types=1);

namespace App\Repositories\Supabase;

use App\Repositories\Contracts\SettingsRepositoryInterface;

final class SupabaseSettingsRepository implements SettingsRepositoryInterface
{
    private const TABLE = 'restaurant_settings';
    private const SELECT_FIELDS = 'id,name,address,receipt_note,logo_path,updated_at';

    public function __construct(
        private readonly SupabaseClient $client,
    ) {
    }

    public function getRestaurantSettings(): ?array
    {
        $rows = $this->client->select(self::TABLE, [
            'select' => self::SELECT_FIELDS,
            'order' => 'id.asc',
            'limit' => '1',
        ]);
        return $rows !== [] ? $this->normalize($rows[0]) : null;
    }

    public function updateRestaurantSettings(array $data): array
    {
        $existing = $this->getRestaurantSettings();
        $data['updated_at'] = gmdate('c');

        if ($existing === null) {
            $rows = $this->client->insert(self::TABLE, $data);
            return $this->normalize($rows[0] ?? []);
        }

        $rows = $this->client->update(self::TABLE, ['id' => 'eq.' . $existing['id']], $data);
        return $this->normalize($rows[0] ?? []);
    }

    /** @param array<string, mixed> $row
     *  @return array<string, mixed>
     */
    private function normalize(array $row): array
    {
        return [
            'id' => (int) ($row['id'] ?? 0),
            'name' => (string) ($row['name'] ?? ''),
            'address' => (string) ($row['address'] ?? ''),
            'receipt_note' => (string) ($row['receipt_note'] ?? ''),
            'logo_path' => isset($row['logo_path']) && $row['logo_path'] !== '' ? (string) $row['logo_path'] : null,
            'updated_at' => isset($row['updated_at']) ? (string) $row['updated_at'] : null,
        ];
    }
}
