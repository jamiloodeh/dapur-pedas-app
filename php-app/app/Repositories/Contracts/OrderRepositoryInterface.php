<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

interface OrderRepositoryInterface
{
    /** @return array<string, mixed>|null */
    public function findActiveSessionByTableId(int $tableId): ?array;

    /** @return array<string, mixed> */
    public function createTableSession(int $tableId): array;

    /** @param array<string, mixed> $orderData
     *  @return array<string, mixed>
     */
    public function createOrder(array $orderData): array;

    /** @param array<string, mixed> $itemData
     *  @return array<string, mixed>
     */
    public function createOrderItem(array $itemData): array;

    /** @param array<string, mixed> $addonData
     *  @return array<string, mixed>
     */
    public function createOrderItemAddon(array $addonData): array;

    /** @param array<string, mixed> $logData
     *  @return array<string, mixed>
     */
    public function createStatusLog(array $logData): array;

    /** @return array<string, mixed>|null */
    public function findById(int $orderId): ?array;

    /** @param array<int, string> $statuses
     *  @return array<int, array<string, mixed>>
     */
    public function listByStatuses(array $statuses, int $limit = 100, string $sortOrder = 'asc'): array;

    /** @param array<int, string> $statuses
     *  @return array<int, array<string, mixed>>
     */
    public function listAllByStatuses(array $statuses): array;

    /** @param array<int, int> $orderIds
     *  @return array<int, array<string, mixed>>
     */
    public function listByIds(array $orderIds): array;

    /** @return array<string, mixed>|null */
    public function updateStatusIfCurrent(int $orderId, string $expectedCurrentStatus, string $nextStatus): ?array;

    /** @return array<int, array<string, mixed>> */
    public function listByPaymentStatus(string $paymentStatus, int $limit = 100, string $sortOrder = 'desc'): array;

    /** @return array<int, array<string, mixed>> */
    public function listAllByPaymentStatus(string $paymentStatus): array;

    /** @return array<string, mixed>|null */
    public function markOrderPaidIfUnpaid(int $orderId): ?array;

    /** @return array<int, array<string, mixed>> */
    public function listOrdersByTableSession(int $tableId, int $sessionId): array;

    /** @return array<int, array<string, mixed>> */
    public function listOrderItems(int $orderId): array;

    /** @return array<int, array<string, mixed>> */
    public function listOrderItemAddons(int $orderItemId): array;

    /**
     * Menjalankan beberapa operasi pesanan secara atomik dalam satu transaksi database.
     *
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    public function transaction(callable $callback): mixed;

    /**
     * Membatalkan pesanan secara atomik hanya apabila status masih 'Menunggu'
     * dan payment_status masih 'Belum'. Mengembalikan null jika syarat tidak terpenuhi.
     *
     * @return array<string, mixed>|null
     */
    public function cancelOrderIfWaiting(int $orderId, string $reason, int $cancelledByUserId): ?array;

    /** @return array<int, array<string, mixed>> */
    public function listStatusLogs(int $orderId): array;
}
