<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

interface PaymentRepositoryInterface
{
    /** @return array<string, mixed>|null */
    public function findByOrderId(int $orderId): ?array;

    /** @return array<string, mixed>|null */
    public function findById(int $paymentId): ?array;

    /**
     * Menyimpan catatan pembayaran baru secara unik per order_id.
     * Mengembalikan null apabila order_id sudah tercatat (mencegah pembayaran ganda).
     *
     * @param array<string, mixed> $paymentData
     * @return array<string, mixed>|null
     */
    public function create(array $paymentData): ?array;

    /** @return array<int, array<string, mixed>> */
    public function listPayments(int $limit = 100): array;

    /**
     * Mengambil seluruh catatan pembayaran dalam rentang waktu ISO-8601 UTC
     * menggunakan paginasi internal agar tidak ada data yang terpotong.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listPaymentsInRange(string $startIsoUtc, string $endIsoUtc): array;
}
