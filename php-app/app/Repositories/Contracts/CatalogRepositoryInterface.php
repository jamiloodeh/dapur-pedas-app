<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

interface CatalogRepositoryInterface
{
    /** @return array<int, array<string, mixed>> */
    public function listCategories(bool $onlyActive = false): array;

    /** @return array<string, mixed>|null */
    public function findCategoryById(int $id): ?array;

    /** @param array<string, mixed> $data
     *  @return array<string, mixed>
     */
    public function createCategory(array $data): array;

    /** @param array<string, mixed> $data
     *  @return array<string, mixed>
     */
    public function updateCategory(int $id, array $data): array;

    public function deleteCategory(int $id): void;

    public function isCategoryUsedByMenu(int $categoryId): bool;

    /** @return array<int, array<string, mixed>> */
    public function listMenus(bool $onlyActive = false): array;

    /**
     * Mengunci baris menu terpilih (FOR UPDATE, urut berdasarkan ID) di dalam transaksi aktif.
     *
     * @param array<int, int> $menuIds
     * @return array<int, array<string, mixed>> map menu_id => normalized menu row
     */
    public function lockMenusByIds(array $menuIds): array;

    /** @return array<string, mixed>|null */
    public function findMenuById(int $id): ?array;

    /** @param array<string, mixed> $data
     *  @return array<string, mixed>
     */
    public function createMenu(array $data): array;

    /** @param array<string, mixed> $data
     *  @return array<string, mixed>
     */
    public function updateMenu(int $id, array $data): array;

    /**
     * Memperbarui hanya kolom is_sold_out dalam transaksi database dan mencatat audit log bila berubah.
     * Mengembalikan null jika menu tidak ditemukan.
     *
     * @return array<string, mixed>|null
     */
    public function updateMenuSoldOut(int $id, bool $isSoldOut, ?int $changedByUserId, bool $requireActive = false): ?array;

    /**
     * Mengambil log perubahan ketersediaan terbaru per menu_id.
     *
     * @param array<int, int> $menuIds
     * @return array<int, array<string, mixed>> map menu_id => log metadata
     */
    public function listLatestMenuAvailabilityLogs(array $menuIds = []): array;

    public function deleteMenu(int $id): void;

    /** @return array<int, array<string, mixed>> */
    public function listSpiceLevels(bool $onlyActive = false): array;

    /** @return array<string, mixed>|null */
    public function findSpiceLevelById(int $id): ?array;

    /** @param array<string, mixed> $data
     *  @return array<string, mixed>
     */
    public function createSpiceLevel(array $data): array;

    /** @param array<string, mixed> $data
     *  @return array<string, mixed>
     */
    public function updateSpiceLevel(int $id, array $data): array;

    /** @return array<int, array<string, mixed>> */
    public function listAddons(bool $onlyActive = false): array;

    /** @return array<string, mixed>|null */
    public function findAddonById(int $id): ?array;

    /** @param array<string, mixed> $data
     *  @return array<string, mixed>
     */
    public function createAddon(array $data): array;

    /** @param array<string, mixed> $data
     *  @return array<string, mixed>
     */
    public function updateAddon(int $id, array $data): array;

    public function deleteAddon(int $id): void;
}
