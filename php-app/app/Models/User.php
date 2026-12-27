<?php

declare(strict_types=1);

namespace App\Models;

final class User
{
    public const ROLE_DAPUR = 'Dapur';
    public const ROLE_KASIR = 'Kasir';
    public const ROLE_ADMIN = 'Admin';

    public const VALID_ROLES = [
        self::ROLE_DAPUR,
        self::ROLE_KASIR,
        self::ROLE_ADMIN,
    ];

    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $username,
        public readonly string $passwordHash,
        public readonly string $role,
        public readonly bool $isActive,
        public readonly ?string $createdAt = null,
        public readonly ?string $updatedAt = null,
        public readonly ?string $photoPath = null,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromArray(array $row): self
    {
        $rawPhoto = isset($row['photo_path']) ? trim((string) $row['photo_path']) : '';

        return new self(
            id: (int) ($row['id'] ?? 0),
            name: (string) ($row['name'] ?? ''),
            username: (string) ($row['username'] ?? ''),
            passwordHash: (string) ($row['password_hash'] ?? ''),
            role: (string) ($row['role'] ?? ''),
            isActive: (bool) ($row['is_active'] ?? false),
            createdAt: isset($row['created_at']) ? (string) $row['created_at'] : null,
            updatedAt: isset($row['updated_at']) ? (string) $row['updated_at'] : null,
            photoPath: $rawPhoto !== '' ? $rawPhoto : null,
        );
    }

    /**
     * Data aman untuk dikirim ke browser (tidak menyertakan password_hash).
     * @return array<string, mixed>
     */
    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'username' => $this->username,
            'role' => $this->role,
            'is_active' => $this->isActive,
            'photo_path' => $this->photoPath,
        ];
    }

    public static function isValidRole(string $role): bool
    {
        return in_array($role, self::VALID_ROLES, true);
    }
}
