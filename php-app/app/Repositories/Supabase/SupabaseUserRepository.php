<?php

declare(strict_types=1);

namespace App\Repositories\Supabase;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;

final class SupabaseUserRepository implements UserRepositoryInterface
{
    private const TABLE = 'users';
    private const SELECT_FIELDS = 'id,name,username,password_hash,role,is_active,created_at,updated_at';

    public function __construct(
        private readonly SupabaseClient $client,
    ) {
    }

    public function findById(int $id): ?User
    {
        if ($id <= 0) {
            return null;
        }

        $rows = $this->client->select(self::TABLE, [
            'select' => self::SELECT_FIELDS,
            'id' => 'eq.' . $id,
            'limit' => '1',
        ]);

        if ($rows === [] || !is_array($rows[0])) {
            return null;
        }

        return User::fromArray($rows[0]);
    }

    public function findByUsername(string $username): ?User
    {
        $normalized = trim($username);
        if ($normalized === '') {
            return null;
        }

        $rows = $this->client->select(self::TABLE, [
            'select' => self::SELECT_FIELDS,
            'username' => 'eq.' . $normalized,
            'limit' => '1',
        ]);

        if ($rows === [] || !is_array($rows[0])) {
            return null;
        }

        return User::fromArray($rows[0]);
    }
}
