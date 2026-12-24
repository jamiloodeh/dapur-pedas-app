<?php

declare(strict_types=1);

namespace App\Repositories\MySQL;

use App\Repositories\Contracts\CatalogRepositoryInterface;
use PDO;
use PDOException;
use RuntimeException;

final class MySqlCatalogRepository implements CatalogRepositoryInterface
{
    public function __construct(
        private readonly Database $db,
    ) {
    }

    // ---- Categories ----

    public function listCategories(bool $onlyActive = false): array
    {
        $sql = 'SELECT id, name, sort_order, is_active, created_at, updated_at FROM categories';
        if ($onlyActive) {
            $sql .= ' WHERE is_active = 1';
        }
        $sql .= ' ORDER BY sort_order ASC, id ASC';

        $stmt = $this->db->pdo()->prepare($sql);
        $stmt->execute();

        return array_map([$this, 'normalizeCategory'], $stmt->fetchAll());
    }

    public function findCategoryById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $stmt = $this->db->pdo()->prepare(
            'SELECT id, name, sort_order, is_active, created_at, updated_at FROM categories WHERE id = :id LIMIT 1'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch();
        return is_array($row) ? $this->normalizeCategory($row) : null;
    }

    public function createCategory(array $data): array
    {
        $now = Database::nowUtcSql();
        $stmt = $this->db->pdo()->prepare(
            'INSERT INTO categories (name, sort_order, is_active, created_at, updated_at) '
            . 'VALUES (:name, :sort_order, :is_active, :created_at, :updated_at)'
        );
        $stmt->bindValue(':name', (string) ($data['name'] ?? ''), PDO::PARAM_STR);
        $stmt->bindValue(':sort_order', (int) ($data['sort_order'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':is_active', ((bool) ($data['is_active'] ?? true)) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':created_at', $now, PDO::PARAM_STR);
        $stmt->bindValue(':updated_at', $now, PDO::PARAM_STR);

        try {
            $stmt->execute();
        } catch (PDOException $e) {
            if (Database::isDuplicateKeyException($e)) {
                throw new RuntimeException('Nama kategori sudah ada.');
            }
            throw $e;
        }

        $created = $this->findCategoryById((int) $this->db->pdo()->lastInsertId());
        return $created ?? [];
    }

    public function updateCategory(int $id, array $data): array
    {
        if ($id <= 0) {
            throw new RuntimeException('ID kategori tidak valid.');
        }

        $sets = [];
        $params = [':id' => [$id, PDO::PARAM_INT]];

        if (array_key_exists('name', $data)) {
            $sets[] = 'name = :name';
            $params[':name'] = [(string) $data['name'], PDO::PARAM_STR];
        }
        if (array_key_exists('sort_order', $data)) {
            $sets[] = 'sort_order = :sort_order';
            $params[':sort_order'] = [(int) $data['sort_order'], PDO::PARAM_INT];
        }
        if (array_key_exists('is_active', $data)) {
            $sets[] = 'is_active = :is_active';
            $params[':is_active'] = [((bool) $data['is_active']) ? 1 : 0, PDO::PARAM_INT];
        }

        $sets[] = 'updated_at = :updated_at';
        $params[':updated_at'] = [Database::nowUtcSql(), PDO::PARAM_STR];

        $stmt = $this->db->pdo()->prepare(
            'UPDATE categories SET ' . implode(', ', $sets) . ' WHERE id = :id'
        );
        foreach ($params as $key => [$val, $type]) {
            $stmt->bindValue($key, $val, $type);
        }

        try {
            $stmt->execute();
        } catch (PDOException $e) {
            if (Database::isDuplicateKeyException($e)) {
                throw new RuntimeException('Nama kategori sudah ada.');
            }
            throw $e;
        }

        return $this->findCategoryById($id) ?? [];
    }

    public function deleteCategory(int $id): void
    {
        if ($id <= 0) {
            return;
        }

        $stmt = $this->db->pdo()->prepare('DELETE FROM categories WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function isCategoryUsedByMenu(int $categoryId): bool
    {
        if ($categoryId <= 0) {
            return false;
        }

        $stmt = $this->db->pdo()->prepare('SELECT 1 FROM menus WHERE category_id = :category_id LIMIT 1');
        $stmt->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchColumn() !== false;
    }

    // ---- Menus ----

    public function listMenus(bool $onlyActive = false): array
    {
        $sql = 'SELECT id, category_id, name, description, price_int, image_path, is_active, created_at, updated_at FROM menus';
        if ($onlyActive) {
            $sql .= ' WHERE is_active = 1';
        }
        $sql .= ' ORDER BY id ASC';

        $stmt = $this->db->pdo()->prepare($sql);
        $stmt->execute();

        return array_map([$this, 'normalizeMenu'], $stmt->fetchAll());
    }

    public function findMenuById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $stmt = $this->db->pdo()->prepare(
            'SELECT id, category_id, name, description, price_int, image_path, is_active, created_at, updated_at '
            . 'FROM menus WHERE id = :id LIMIT 1'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch();
        return is_array($row) ? $this->normalizeMenu($row) : null;
    }

    public function createMenu(array $data): array
    {
        $now = Database::nowUtcSql();
        $stmt = $this->db->pdo()->prepare(
            'INSERT INTO menus (category_id, name, description, price_int, image_path, is_active, created_at, updated_at) '
            . 'VALUES (:category_id, :name, :description, :price_int, :image_path, :is_active, :created_at, :updated_at)'
        );
        $imagePath = isset($data['image_path']) && $data['image_path'] !== '' ? (string) $data['image_path'] : null;

        $stmt->bindValue(':category_id', (int) ($data['category_id'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':name', (string) ($data['name'] ?? ''), PDO::PARAM_STR);
        $stmt->bindValue(':description', (string) ($data['description'] ?? ''), PDO::PARAM_STR);
        $stmt->bindValue(':price_int', (int) ($data['price_int'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':image_path', $imagePath, $imagePath === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':is_active', ((bool) ($data['is_active'] ?? true)) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':created_at', $now, PDO::PARAM_STR);
        $stmt->bindValue(':updated_at', $now, PDO::PARAM_STR);
        $stmt->execute();

        $created = $this->findMenuById((int) $this->db->pdo()->lastInsertId());
        return $created ?? [];
    }

    public function updateMenu(int $id, array $data): array
    {
        if ($id <= 0) {
            throw new RuntimeException('ID menu tidak valid.');
        }

        $sets = [];
        $params = [':id' => [$id, PDO::PARAM_INT]];

        if (array_key_exists('category_id', $data)) {
            $sets[] = 'category_id = :category_id';
            $params[':category_id'] = [(int) $data['category_id'], PDO::PARAM_INT];
        }
        if (array_key_exists('name', $data)) {
            $sets[] = 'name = :name';
            $params[':name'] = [(string) $data['name'], PDO::PARAM_STR];
        }
        if (array_key_exists('description', $data)) {
            $sets[] = 'description = :description';
            $params[':description'] = [(string) $data['description'], PDO::PARAM_STR];
        }
        if (array_key_exists('price_int', $data)) {
            $sets[] = 'price_int = :price_int';
            $params[':price_int'] = [(int) $data['price_int'], PDO::PARAM_INT];
        }
        if (array_key_exists('image_path', $data)) {
            $imagePath = $data['image_path'] !== null && $data['image_path'] !== '' ? (string) $data['image_path'] : null;
            $sets[] = 'image_path = :image_path';
            $params[':image_path'] = [$imagePath, $imagePath === null ? PDO::PARAM_NULL : PDO::PARAM_STR];
        }
        if (array_key_exists('is_active', $data)) {
            $sets[] = 'is_active = :is_active';
            $params[':is_active'] = [((bool) $data['is_active']) ? 1 : 0, PDO::PARAM_INT];
        }

        $sets[] = 'updated_at = :updated_at';
        $params[':updated_at'] = [Database::nowUtcSql(), PDO::PARAM_STR];

        $stmt = $this->db->pdo()->prepare(
            'UPDATE menus SET ' . implode(', ', $sets) . ' WHERE id = :id'
        );
        foreach ($params as $key => [$val, $type]) {
            $stmt->bindValue($key, $val, $type);
        }
        $stmt->execute();

        return $this->findMenuById($id) ?? [];
    }

    public function deleteMenu(int $id): void
    {
        if ($id <= 0) {
            return;
        }

        $stmt = $this->db->pdo()->prepare('DELETE FROM menus WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    // ---- Spice Levels ----

    public function listSpiceLevels(bool $onlyActive = false): array
    {
        $sql = 'SELECT id, name, extra_price_int, sort_order, is_active FROM spice_levels';
        if ($onlyActive) {
            $sql .= ' WHERE is_active = 1';
        }
        $sql .= ' ORDER BY sort_order ASC, id ASC';

        $stmt = $this->db->pdo()->prepare($sql);
        $stmt->execute();

        return array_map([$this, 'normalizeSpiceLevel'], $stmt->fetchAll());
    }

    public function findSpiceLevelById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $stmt = $this->db->pdo()->prepare(
            'SELECT id, name, extra_price_int, sort_order, is_active FROM spice_levels WHERE id = :id LIMIT 1'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch();
        return is_array($row) ? $this->normalizeSpiceLevel($row) : null;
    }

    public function createSpiceLevel(array $data): array
    {
        $stmt = $this->db->pdo()->prepare(
            'INSERT INTO spice_levels (name, extra_price_int, sort_order, is_active) '
            . 'VALUES (:name, :extra_price_int, :sort_order, :is_active)'
        );
        $stmt->bindValue(':name', (string) ($data['name'] ?? ''), PDO::PARAM_STR);
        $stmt->bindValue(':extra_price_int', (int) ($data['extra_price_int'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':sort_order', (int) ($data['sort_order'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':is_active', ((bool) ($data['is_active'] ?? true)) ? 1 : 0, PDO::PARAM_INT);

        try {
            $stmt->execute();
        } catch (PDOException $e) {
            if (Database::isDuplicateKeyException($e)) {
                throw new RuntimeException('Nama level pedas sudah ada.');
            }
            throw $e;
        }

        return $this->findSpiceLevelById((int) $this->db->pdo()->lastInsertId()) ?? [];
    }

    public function updateSpiceLevel(int $id, array $data): array
    {
        if ($id <= 0) {
            throw new RuntimeException('ID level pedas tidak valid.');
        }

        $sets = [];
        $params = [':id' => [$id, PDO::PARAM_INT]];

        if (array_key_exists('name', $data)) {
            $sets[] = 'name = :name';
            $params[':name'] = [(string) $data['name'], PDO::PARAM_STR];
        }
        if (array_key_exists('extra_price_int', $data)) {
            $sets[] = 'extra_price_int = :extra_price_int';
            $params[':extra_price_int'] = [(int) $data['extra_price_int'], PDO::PARAM_INT];
        }
        if (array_key_exists('sort_order', $data)) {
            $sets[] = 'sort_order = :sort_order';
            $params[':sort_order'] = [(int) $data['sort_order'], PDO::PARAM_INT];
        }
        if (array_key_exists('is_active', $data)) {
            $sets[] = 'is_active = :is_active';
            $params[':is_active'] = [((bool) $data['is_active']) ? 1 : 0, PDO::PARAM_INT];
        }

        if ($sets === []) {
            return $this->findSpiceLevelById($id) ?? [];
        }

        $stmt = $this->db->pdo()->prepare(
            'UPDATE spice_levels SET ' . implode(', ', $sets) . ' WHERE id = :id'
        );
        foreach ($params as $key => [$val, $type]) {
            $stmt->bindValue($key, $val, $type);
        }

        try {
            $stmt->execute();
        } catch (PDOException $e) {
            if (Database::isDuplicateKeyException($e)) {
                throw new RuntimeException('Nama level pedas sudah ada.');
            }
            throw $e;
        }

        return $this->findSpiceLevelById($id) ?? [];
    }

    // ---- Add-ons ----

    public function listAddons(bool $onlyActive = false): array
    {
        $sql = 'SELECT id, name, price_int, is_active FROM addons';
        if ($onlyActive) {
            $sql .= ' WHERE is_active = 1';
        }
        $sql .= ' ORDER BY id ASC';

        $stmt = $this->db->pdo()->prepare($sql);
        $stmt->execute();

        return array_map([$this, 'normalizeAddon'], $stmt->fetchAll());
    }

    public function findAddonById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $stmt = $this->db->pdo()->prepare(
            'SELECT id, name, price_int, is_active FROM addons WHERE id = :id LIMIT 1'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch();
        return is_array($row) ? $this->normalizeAddon($row) : null;
    }

    public function createAddon(array $data): array
    {
        $stmt = $this->db->pdo()->prepare(
            'INSERT INTO addons (name, price_int, is_active) VALUES (:name, :price_int, :is_active)'
        );
        $stmt->bindValue(':name', (string) ($data['name'] ?? ''), PDO::PARAM_STR);
        $stmt->bindValue(':price_int', (int) ($data['price_int'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':is_active', ((bool) ($data['is_active'] ?? true)) ? 1 : 0, PDO::PARAM_INT);

        try {
            $stmt->execute();
        } catch (PDOException $e) {
            if (Database::isDuplicateKeyException($e)) {
                throw new RuntimeException('Nama add-on sudah ada.');
            }
            throw $e;
        }

        return $this->findAddonById((int) $this->db->pdo()->lastInsertId()) ?? [];
    }

    public function updateAddon(int $id, array $data): array
    {
        if ($id <= 0) {
            throw new RuntimeException('ID add-on tidak valid.');
        }

        $sets = [];
        $params = [':id' => [$id, PDO::PARAM_INT]];

        if (array_key_exists('name', $data)) {
            $sets[] = 'name = :name';
            $params[':name'] = [(string) $data['name'], PDO::PARAM_STR];
        }
        if (array_key_exists('price_int', $data)) {
            $sets[] = 'price_int = :price_int';
            $params[':price_int'] = [(int) $data['price_int'], PDO::PARAM_INT];
        }
        if (array_key_exists('is_active', $data)) {
            $sets[] = 'is_active = :is_active';
            $params[':is_active'] = [((bool) $data['is_active']) ? 1 : 0, PDO::PARAM_INT];
        }

        if ($sets === []) {
            return $this->findAddonById($id) ?? [];
        }

        $stmt = $this->db->pdo()->prepare(
            'UPDATE addons SET ' . implode(', ', $sets) . ' WHERE id = :id'
        );
        foreach ($params as $key => [$val, $type]) {
            $stmt->bindValue($key, $val, $type);
        }

        try {
            $stmt->execute();
        } catch (PDOException $e) {
            if (Database::isDuplicateKeyException($e)) {
                throw new RuntimeException('Nama add-on sudah ada.');
            }
            throw $e;
        }

        return $this->findAddonById($id) ?? [];
    }

    public function deleteAddon(int $id): void
    {
        if ($id <= 0) {
            return;
        }

        $stmt = $this->db->pdo()->prepare('DELETE FROM addons WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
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
