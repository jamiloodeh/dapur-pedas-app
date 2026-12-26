<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

/**
 * Kontrak terpisah untuk manajemen siklus hidup sesi meja (ringkasan, tutup atomik, buka kembali atomik).
 * Dipisahkan dari TableRepositoryInterface agar implementasi cadangan lain tidak perlu diubah.
 */
interface TableSessionRepositoryInterface
{
    /**
     * Mengambil ringkasan sesi relevan per meja (prioritas sesi Aktif, lalu sesi Selesai terakhir).
     *
     * @param array<int, int> $tableIds
     * @return array<int, array<string, mixed>> Map table_id => summary sesi
     */
    public function getSessionSummariesByTableIds(array $tableIds): array;

    /**
     * Menutup sesi aktif pada meja secara atomik dalam transaksi.
     *
     * @return array{ok: bool, status: int, data?: array<string, mixed>, session?: array<string, mixed>|null, error?: string}
     */
    public function closeTableSessionAtomic(int $tableId): array;

    /**
     * Membuka kembali sesi meja yang sudah ditutup ('Selesai') dengan ID sesi yang sama secara atomik.
     *
     * @return array{ok: bool, status: int, data?: array<string, mixed>, session?: array<string, mixed>|null, error?: string}
     */
    public function reopenTableSessionAtomic(int $tableId, ?int $sessionId = null): array;
}
