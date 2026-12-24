<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

interface NotificationRepositoryInterface
{
    /** @param array<string, mixed> $data
     *  @return array<string, mixed>
     */
    public function create(array $data): array;

    /**
     * Menyimpan notifikasi secara idempoten menggunakan unique constraint event_key.
     * Mengembalikan null apabila event_key sudah pernah tercatat (mencegah duplikasi
     * bahkan saat dua proses berjalan bersamaan).
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>|null
     */
    public function createOnce(array $data): ?array;

    /** @return array<int, array<string, mixed>> */
    public function listByTableId(int $tableId): array;

    /** @return array<int, array<string, mixed>> */
    public function listByRole(string $role, int $limit = 50): array;

    public function countUnreadByRole(string $role): int;

    public function markReadForRole(int $id, string $role): bool;
}
