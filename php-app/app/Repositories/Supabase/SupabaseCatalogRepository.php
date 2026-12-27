<?php

declare(strict_types=1);

namespace App\Repositories\Supabase;

use App\Repositories\Contracts\CatalogRepositoryInterface;

final class SupabaseCatalogRepository implements CatalogRepositoryInterface
{
    public function __construct(
        private readonly SupabaseClient $client,
    ) {
    }

    public function listCategories(bool $onlyActive = false): array
    {
        $query = ['select' => 'id,name,sort_order,is_active,created_at,updated_at', 'order' => 'sort_order.asc,id.asc'];
        if ($onlyActive) {
            $query['is_active'] = 'eq.true';
        }
        return array_map([$this, 'normalizeCategory'], $this->client->select('categories', $query));
    }

    public function findCategoryById(int $id): ?array
    {
        $rows = $this->client->select('categories', [
            'select' => 'id,name,sort_order,is_active,created_at,updated_at',
            'id' => 'eq.' . $id,
            'limit' => '1',
        ]);
        return $rows !== [] ? $this->normalizeCategory($rows[0]) : null;
    }

    public function createCategory(array $data): array
    {
        $rows = $this->client->insert('categories', $data);
        return $this->normalizeCategory($rows[0] ?? []);
    }

    public function updateCategory(int $id, array $data): array
    {
        $data['updated_at'] = gmdate('c');
        $rows = $this->client->update('categories', ['id' => 'eq.' . $id], $data);
        return $this->normalizeCategory($rows[0] ?? []);
    }

    public function deleteCategory(int $id): void
    {
        $this->client->delete('categories', ['id' => 'eq.' . $id]);
    }

    public function isCategoryUsedByMenu(int $categoryId): bool
    {
        $rows = $this->client->select('menus', [
            'select' => 'id',
            'category_id' => 'eq.' . $categoryId,
            'limit' => '1',
        ]);
        return $rows !== [];
    }

    public function listMenus(bool $onlyActive = false): array
    {
        $query = ['select' => 'id,category_id,name,description,price_int,image_path,is_active,is_sold_out,created_at,updated_at', 'order' => 'id.asc'];
        if ($onlyActive) {
            $query['is_active'] = 'eq.true';
        }
        return array_map([$this, 'normalizeMenu'], $this->client->select('menus', $query));
    }

    public function lockMenusByIds(array $menuIds): array
    {
        $cleanIds = [];
        foreach ($menuIds as $rawId) {
            $id = (int) $rawId;
            if ($id > 0) {
                $cleanIds[$id] = $id;
            }
        }
        if ($cleanIds === []) {
            return [];
        }
        $map = [];
        foreach ($this->listMenus(false) as $menu) {
            $id = (int) ($menu['id'] ?? 0);
            if (isset($cleanIds[$id])) {
                $map[$id] = $menu;
            }
        }
        return $map;
    }

    public function findMenuById(int $id): ?array
    {
        $rows = $this->client->select('menus', [
            'select' => 'id,category_id,name,description,price_int,image_path,is_active,is_sold_out,created_at,updated_at',
            'id' => 'eq.' . $id,
            'limit' => '1',
        ]);
        return $rows !== [] ? $this->normalizeMenu($rows[0]) : null;
    }

    public function createMenu(array $data): array
    {
        $rows = $this->client->insert('menus', $data);
        return $this->normalizeMenu($rows[0] ?? []);
    }

    public function updateMenu(int $id, array $data): array
    {
        $data['updated_at'] = gmdate('c');
        $rows = $this->client->update('menus', ['id' => 'eq.' . $id], $data);
        return $this->normalizeMenu($rows[0] ?? []);
    }

    public function updateMenuSoldOut(int $id, bool $isSoldOut, ?int $changedByUserId, bool $requireActive = false): ?array
    {
        $existing = $this->findMenuById($id);
        if ($existing === null) {
            return null;
        }
        if ($requireActive && !(bool) ($existing['is_active'] ?? false)) {
            return [
                'forbidden_inactive' => true,
                'menu' => $existing,
            ];
        }
        $previous = (bool) ($existing['is_sold_out'] ?? false);
        $changed = $previous !== $isSoldOut;
        $updated = $changed ? $this->updateMenu($id, ['is_sold_out' => $isSoldOut]) : $existing;

        return [
            'forbidden_inactive' => false,
            'menu' => $updated,
            'previous_is_sold_out' => $previous,
            'new_is_sold_out' => $isSoldOut,
            'changed' => $changed,
            'last_availability_change' => null,
        ];
    }

    public function listLatestMenuAvailabilityLogs(array $menuIds = []): array
    {
        return [];
    }

    public function deleteMenu(int $id): void
    {
        $this->client->delete('menus', ['id' => 'eq.' . $id]);
    }

    public function listSpiceLevels(bool $onlyActive = false): array
    {
        $query = ['select' => 'id,name,extra_price_int,sort_order,is_active', 'order' => 'sort_order.asc,id.asc'];
        if ($onlyActive) {
            $query['is_active'] = 'eq.true';
        }
        return array_map([$this, 'normalizeSpiceLevel'], $this->client->select('spice_levels', $query));
    }

    public function findSpiceLevelById(int $id): ?array
    {
        $rows = $this->client->select('spice_levels', [
            'select' => 'id,name,extra_price_int,sort_order,is_active',
            'id' => 'eq.' . $id,
            'limit' => '1',
        ]);
        return $rows !== [] ? $this->normalizeSpiceLevel($rows[0]) : null;
    }

    public function createSpiceLevel(array $data): array
    {
        $rows = $this->client->insert('spice_levels', $data);
        return $this->normalizeSpiceLevel($rows[0] ?? []);
    }

    public function updateSpiceLevel(int $id, array $data): array
    {
        $rows = $this->client->update('spice_levels', ['id' => 'eq.' . $id], $data);
        return $this->normalizeSpiceLevel($rows[0] ?? []);
    }

    public function listAddons(bool $onlyActive = false): array
    {
        $query = ['select' => 'id,name,price_int,is_active', 'order' => 'id.asc'];
        if ($onlyActive) {
            $query['is_active'] = 'eq.true';
        }
        return array_map([$this, 'normalizeAddon'], $this->client->select('addons', $query));
    }

    public function findAddonById(int $id): ?array
    {
        $rows = $this->client->select('addons', [
            'select' => 'id,name,price_int,is_active',
            'id' => 'eq.' . $id,
            'limit' => '1',
        ]);
        return $rows !== [] ? $this->normalizeAddon($rows[0]) : null;
    }

    public function createAddon(array $data): array
    {
        $rows = $this->client->insert('addons', $data);
        return $this->normalizeAddon($rows[0] ?? []);
    }

    public function updateAddon(int $id, array $data): array
    {
        $rows = $this->client->update('addons', ['id' => 'eq.' . $id], $data);
        return $this->normalizeAddon($rows[0] ?? []);
    }

    public function deleteAddon(int $id): void
    {
        $this->client->delete('addons', ['id' => 'eq.' . $id]);
    }

    /** @param array<string, mixed> $row
     *  @return array<string, mixed>
     */
    private function normalizeCategory(array $row): array
    {
        return [
            'id' => (int) ($row['id'] ?? 0),
            'name' => (string) ($row['name'] ?? ''),
            'sort_order' => (int) ($row['sort_order'] ?? 0),
            'is_active' => (bool) ($row['is_active'] ?? false),
        ];
    }

    /** @param array<string, mixed> $row
     *  @return array<string, mixed>
     */
    private function normalizeMenu(array $row): array
    {
        return [
            'id' => (int) ($row['id'] ?? 0),
            'category_id' => (int) ($row['category_id'] ?? 0),
            'name' => (string) ($row['name'] ?? ''),
            'description' => (string) ($row['description'] ?? ''),
            'price_int' => (int) ($row['price_int'] ?? 0),
            'image_path' => isset($row['image_path']) && $row['image_path'] !== '' ? (string) $row['image_path'] : null,
            'is_active' => (bool) ($row['is_active'] ?? false),
            'is_sold_out' => (bool) ($row['is_sold_out'] ?? false),
        ];
    }

    /** @param array<string, mixed> $row
     *  @return array<string, mixed>
     */
    private function normalizeSpiceLevel(array $row): array
    {
        return [
            'id' => (int) ($row['id'] ?? 0),
            'name' => (string) ($row['name'] ?? ''),
            'extra_price_int' => (int) ($row['extra_price_int'] ?? 0),
            'sort_order' => (int) ($row['sort_order'] ?? 0),
            'is_active' => (bool) ($row['is_active'] ?? false),
        ];
    }

    /** @param array<string, mixed> $row
     *  @return array<string, mixed>
     */
    private function normalizeAddon(array $row): array
    {
        return [
            'id' => (int) ($row['id'] ?? 0),
            'name' => (string) ($row['name'] ?? ''),
            'price_int' => (int) ($row['price_int'] ?? 0),
            'is_active' => (bool) ($row['is_active'] ?? false),
        ];
    }
}
