<?php

declare(strict_types=1);

namespace App\Repositories\MySQL;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use PDO;

final class MySqlUserRepository implements UserRepositoryInterface
{
    private const TABLE = 'users';
    private const SELECT_FIELDS = 'id, name, username, password_hash, role, is_active, photo_path, created_at, updated_at';

    public function __construct(
        private readonly Database $db,
    ) {
    }

    public function findById(int $id): ?User
    {
        if ($id <= 0) {
            return null;
        }

        $stmt = $this->db->pdo()->prepare(
            'SELECT ' . self::SELECT_FIELDS . ' FROM ' . self::TABLE . ' WHERE id = :id LIMIT 1'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch();
        if (!is_array($row)) {
            return null;
        }

        return $this->hydrateUser($row);
    }

    public function findByUsername(string $username): ?User
    {
        $normalized = trim($username);
        if ($normalized === '') {
            return null;
        }

        $stmt = $this->db->pdo()->prepare(
            'SELECT ' . self::SELECT_FIELDS . ' FROM ' . self::TABLE . ' WHERE username = :username LIMIT 1'
        );
        $stmt->bindValue(':username', $normalized, PDO::PARAM_STR);
        $stmt->execute();

        $row = $stmt->fetch();
        if (!is_array($row)) {
            return null;
        }

        return $this->hydrateUser($row);
    }

    /** @param array<string, mixed> $row */
    private function hydrateUser(array $row): User
    {
        return User::fromArray([
            'id' => (int) ($row['id'] ?? 0),
            'name' => (string) ($row['name'] ?? ''),
            'username' => (string) ($row['username'] ?? ''),
            'password_hash' => (string) ($row['password_hash'] ?? ''),
            'role' => (string) ($row['role'] ?? ''),
            'is_active' => (bool) ($row['is_active'] ?? false),
            'photo_path' => isset($row['photo_path']) && trim((string) $row['photo_path']) !== '' ? trim((string) $row['photo_path']) : null,
            'created_at' => isset($row['created_at']) ? Database::toIsoUtc((string) $row['created_at']) : null,
            'updated_at' => isset($row['updated_at']) ? Database::toIsoUtc((string) $row['updated_at']) : null,
        ]);
    }
}
