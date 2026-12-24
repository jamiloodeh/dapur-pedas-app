<?php

declare(strict_types=1);

namespace App\Repositories\Supabase;

use App\Models\User;
use App\Repositories\Contracts\StaffRepositoryInterface;

final class SupabaseStaffRepository implements StaffRepositoryInterface
{
    private const TABLE = 'users';
    private const SELECT_FIELDS = 'id,name,username,password_hash,role,is_active,created_at,updated_at';

    public function __construct(
        private readonly SupabaseClient $client,
    ) {
    }

    public function listAll(): array
    {
        $rows = $this->client->select(self::TABLE, [
            'select' => self::SELECT_FIELDS,
            'order' => 'id.asc',
        ]);
        return array_map(static fn (array $row): User => User::fromArray($row), $rows);
    }

    public function findById(int $id): ?User
    {
        $rows = $this->client->select(self::TABLE, [
            'select' => self::SELECT_FIELDS,
            'id' => 'eq.' . $id,
            'limit' => '1',
        ]);
        return $rows !== [] ? User::fromArray($rows[0]) : null;
    }

    public function findByUsername(string $username): ?User
    {
        $rows = $this->client->select(self::TABLE, [
            'select' => self::SELECT_FIELDS,
            'username' => 'eq.' . trim($username),
            'limit' => '1',
        ]);
        return $rows !== [] ? User::fromArray($rows[0]) : null;
    }

    public function create(array $data): User
    {
        $rows = $this->client->insert(self::TABLE, $data);
        return User::fromArray($rows[0] ?? []);
    }

    public function update(int $id, array $data): User
    {
        $data['updated_at'] = gmdate('c');
        $rows = $this->client->update(self::TABLE, ['id' => 'eq.' . $id], $data);
        return User::fromArray($rows[0] ?? []);
    }
}
