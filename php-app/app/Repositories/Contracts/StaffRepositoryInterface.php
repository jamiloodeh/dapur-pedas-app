<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\User;

interface StaffRepositoryInterface
{
    /** @return array<int, User> */
    public function listAll(): array;

    public function findById(int $id): ?User;

    public function findByUsername(string $username): ?User;

    /** @param array<string, mixed> $data */
    public function create(array $data): User;

    /** @param array<string, mixed> $data */
    public function update(int $id, array $data): User;
}
