<?php

declare(strict_types=1);

namespace App\Repositories\MySQL;

use App\Models\User;
use App\Repositories\Contracts\StaffRepositoryInterface;
use PDO;
use PDOException;
use RuntimeException;

final class MySqlStaffRepository implements StaffRepositoryInterface
{
    private const TABLE = 'users';
    private const SELECT_FIELDS = 'id, name, username, password_hash, role, is_active, photo_path, created_at, updated_at';

    public function __construct(
        private readonly Database $db,
    ) {
    }

    public function listAll(): array
    {
        $stmt = $this->db->pdo()->prepare(
            'SELECT ' . self::SELECT_FIELDS . ' FROM ' . self::TABLE . ' ORDER BY id ASC'
        );
        $stmt->execute();

        $rows = $stmt->fetchAll();
        return array_map(fn (array $row): User => $this->hydrateUser($row), $rows);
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
        return is_array($row) ? $this->hydrateUser($row) : null;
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
        return is_array($row) ? $this->hydrateUser($row) : null;
    }

    public function create(array $data): User
    {
        $now = Database::nowUtcSql();
        $photoPath = isset($data['photo_path']) && trim((string) $data['photo_path']) !== ''
            ? trim((string) $data['photo_path'])
            : null;
        $stmt = $this->db->pdo()->prepare(
            'INSERT INTO ' . self::TABLE . ' (name, username, password_hash, role, is_active, photo_path, created_at, updated_at) '
            . 'VALUES (:name, :username, :password_hash, :role, :is_active, :photo_path, :created_at, :updated_at)'
        );
        $stmt->bindValue(':name', (string) ($data['name'] ?? ''), PDO::PARAM_STR);
        $stmt->bindValue(':username', trim((string) ($data['username'] ?? '')), PDO::PARAM_STR);
        $stmt->bindValue(':password_hash', (string) ($data['password_hash'] ?? ''), PDO::PARAM_STR);
        $stmt->bindValue(':role', (string) ($data['role'] ?? ''), PDO::PARAM_STR);
        $stmt->bindValue(':is_active', ((bool) ($data['is_active'] ?? true)) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':photo_path', $photoPath, $photoPath === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':created_at', $now, PDO::PARAM_STR);
        $stmt->bindValue(':updated_at', $now, PDO::PARAM_STR);

        try {
            $stmt->execute();
        } catch (PDOException $e) {
            if (Database::isDuplicateKeyException($e)) {
                throw new RuntimeException('Username sudah digunakan.');
            }
            throw $e;
        }

        $createdId = (int) $this->db->pdo()->lastInsertId();
        $created = $this->findById($createdId);
        if ($created === null) {
            throw new RuntimeException('Gagal membaca data staf yang baru dibuat.');
        }

        return $created;
    }

    public function update(int $id, array $data): User
    {
        if ($id <= 0) {
            throw new RuntimeException('ID staf tidak valid.');
        }

        $sets = [];
        $params = [':id' => [$id, PDO::PARAM_INT]];

        if (array_key_exists('name', $data)) {
            $sets[] = 'name = :name';
            $params[':name'] = [(string) $data['name'], PDO::PARAM_STR];
        }
        if (array_key_exists('username', $data)) {
            $sets[] = 'username = :username';
            $params[':username'] = [trim((string) $data['username']), PDO::PARAM_STR];
        }
        if (array_key_exists('password_hash', $data)) {
            $sets[] = 'password_hash = :password_hash';
            $params[':password_hash'] = [(string) $data['password_hash'], PDO::PARAM_STR];
        }
        if (array_key_exists('role', $data)) {
            $sets[] = 'role = :role';
            $params[':role'] = [(string) $data['role'], PDO::PARAM_STR];
        }
        if (array_key_exists('is_active', $data)) {
            $sets[] = 'is_active = :is_active';
            $params[':is_active'] = [((bool) $data['is_active']) ? 1 : 0, PDO::PARAM_INT];
        }
        if (array_key_exists('photo_path', $data)) {
            $rawPhoto = $data['photo_path'] !== null ? trim((string) $data['photo_path']) : '';
            $photoPath = $rawPhoto !== '' ? $rawPhoto : null;
            $sets[] = 'photo_path = :photo_path';
            $params[':photo_path'] = [$photoPath, $photoPath === null ? PDO::PARAM_NULL : PDO::PARAM_STR];
        }

        $sets[] = 'updated_at = :updated_at';
        $params[':updated_at'] = [Database::nowUtcSql(), PDO::PARAM_STR];

        $stmt = $this->db->pdo()->prepare(
            'UPDATE ' . self::TABLE . ' SET ' . implode(', ', $sets) . ' WHERE id = :id'
        );
        foreach ($params as $key => [$val, $type]) {
            $stmt->bindValue($key, $val, $type);
        }

        try {
            $stmt->execute();
        } catch (PDOException $e) {
            if (Database::isDuplicateKeyException($e)) {
                throw new RuntimeException('Username sudah digunakan.');
            }
            throw $e;
        }

        $updated = $this->findById($id);
        if ($updated === null) {
            throw new RuntimeException('Staf tidak ditemukan.');
        }

        return $updated;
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
