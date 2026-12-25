<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

interface TableRepositoryInterface
{
    /** @return array<int, array<string, mixed>> */
    public function listTables(bool $onlyActive = false): array;

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array;

    /** @return array<string, mixed>|null */
    public function findByCode(string $tableCode): ?array;

    /** @return array<string, mixed>|null */
    public function findByQrToken(string $qrToken): ?array;

    /** @param array<string, mixed> $data
     *  @return array<string, mixed>
     */
    public function create(array $data): array;

    /** @param array<string, mixed> $data
     *  @return array<string, mixed>
     */
    public function update(int $id, array $data): array;

    public function hasUnpaidOrders(int $tableId): bool;

    public function closeActiveSessions(int $tableId): void;

    /**
     * Menutup sesi meja aktif dan mengubah status meja menjadi Tersedia (kecuali Nonaktif)
     * apabila seluruh pesanan pada session_id tersebut sudah Lunas dan Selesai.
     */
    public function closeSessionIfComplete(int $sessionId, ?string $closedAtIsoUtc = null): bool;
}
