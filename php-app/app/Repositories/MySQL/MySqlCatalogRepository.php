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
        $sql = 'SELECT id, category_id, name, description, price_int, image_path, is_active, is_sold_out, created_at, updated_at FROM menus';
        if ($onlyActive) {
            $sql .= ' WHERE is_active = 1';
        }
        $sql .= ' ORDER BY id ASC';

        $stmt = $this->db->pdo()->prepare($sql);
        $stmt->execute();

        return array_map([$this, 'normalizeMenu'], $stmt->fetchAll());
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

        // Urutkan ID naik agar pengambilan lock FOR UPDATE konsisten dan bebas deadlock.
        ksort($cleanIds, SORT_NUMERIC);
        $orderedIds = array_values($cleanIds);
        $placeholders = implode(', ', array_fill(0, count($orderedIds), '?'));

        $pdo = $this->db->pdo();
        $sql = 'SELECT id, category_id, name, description, price_int, image_path, is_active, is_sold_out, created_at, updated_at '
            . 'FROM menus WHERE id IN (' . $placeholders . ') ORDER BY id ASC';
        if ($pdo->inTransaction()) {
            $sql .= ' FOR UPDATE';
        }

        $stmt = $pdo->prepare($sql);
        foreach ($orderedIds as $idx => $id) {
            $stmt->bindValue($idx + 1, $id, PDO::PARAM_INT);
        }
        $stmt->execute();

        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $menu = $this->normalizeMenu($row);
            $map[(int) $menu['id']] = $menu;
        }
        return $map;
    }

    public function findMenuById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $stmt = $this->db->pdo()->prepare(
            'SELECT id, category_id, name, description, price_int, image_path, is_active, is_sold_out, created_at, updated_at '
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
            'INSERT INTO menus (category_id, name, description, price_int, image_path, is_active, is_sold_out, created_at, updated_at) '
            . 'VALUES (:category_id, :name, :description, :price_int, :image_path, :is_active, :is_sold_out, :created_at, :updated_at)'
        );
        $imagePath = isset($data['image_path']) && $data['image_path'] !== '' ? (string) $data['image_path'] : null;

        $stmt->bindValue(':category_id', (int) ($data['category_id'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':name', (string) ($data['name'] ?? ''), PDO::PARAM_STR);
        $stmt->bindValue(':description', (string) ($data['description'] ?? ''), PDO::PARAM_STR);
        $stmt->bindValue(':price_int', (int) ($data['price_int'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':image_path', $imagePath, $imagePath === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':is_active', ((bool) ($data['is_active'] ?? true)) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':is_sold_out', ((bool) ($data['is_sold_out'] ?? false)) ? 1 : 0, PDO::PARAM_INT);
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

    public function updateMenuSoldOut(int $id, bool $isSoldOut, ?int $changedByUserId, bool $requireActive = false): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $actorId = $changedByUserId !== null && $changedByUserId > 0 ? $changedByUserId : null;

        return $this->db->transaction(function (PDO $pdo) use ($id, $isSoldOut, $actorId, $requireActive): ?array {
            $lockStmt = $pdo->prepare(
                'SELECT id, category_id, name, description, price_int, image_path, is_active, is_sold_out, created_at, updated_at '
                . 'FROM menus WHERE id = :id LIMIT 1 FOR UPDATE'
            );
            $lockStmt->bindValue(':id', $id, PDO::PARAM_INT);
            $lockStmt->execute();
            $row = $lockStmt->fetch();

            if (!is_array($row)) {
                return null;
            }

            $menu = $this->normalizeMenu($row);
            if ($requireActive && !(bool) $menu['is_active']) {
                return [
                    'forbidden_inactive' => true,
                    'menu' => $menu,
                ];
            }

            $previous = (bool) $menu['is_sold_out'];
            $changed = $previous !== $isSoldOut;
            $now = Database::nowUtcSql();

            if ($changed) {
                $updateStmt = $pdo->prepare(
                    'UPDATE menus SET is_sold_out = :is_sold_out, updated_at = :updated_at WHERE id = :id'
                );
                $updateStmt->bindValue(':is_sold_out', $isSoldOut ? 1 : 0, PDO::PARAM_INT);
                $updateStmt->bindValue(':updated_at', $now, PDO::PARAM_STR);
                $updateStmt->bindValue(':id', $id, PDO::PARAM_INT);
                $updateStmt->execute();

                $logStmt = $pdo->prepare(
                    'INSERT INTO menu_availability_logs (menu_id, previous_is_sold_out, new_is_sold_out, changed_by_user_id, changed_at) '
                    . 'VALUES (:menu_id, :previous_is_sold_out, :new_is_sold_out, :changed_by_user_id, :changed_at)'
                );
                $logStmt->bindValue(':menu_id', $id, PDO::PARAM_INT);
                $logStmt->bindValue(':previous_is_sold_out', $previous ? 1 : 0, PDO::PARAM_INT);
                $logStmt->bindValue(':new_is_sold_out', $isSoldOut ? 1 : 0, PDO::PARAM_INT);
                $logStmt->bindValue(':changed_by_user_id', $actorId, $actorId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
                $logStmt->bindValue(':changed_at', $now, PDO::PARAM_STR);
                $logStmt->execute();

                $menu['is_sold_out'] = $isSoldOut;
            }

            $latestLogs = $this->listLatestMenuAvailabilityLogsWithPdo($pdo, [$id]);

            return [
                'forbidden_inactive' => false,
                'menu' => $menu,
                'previous_is_sold_out' => $previous,
                'new_is_sold_out' => $isSoldOut,
                'changed' => $changed,
                'last_availability_change' => $latestLogs[$id] ?? null,
            ];
        });
    }

    public function listLatestMenuAvailabilityLogs(array $menuIds = []): array
    {
        return $this->listLatestMenuAvailabilityLogsWithPdo($this->db->pdo(), $menuIds);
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

    /**
     * @param array<int, int> $menuIds
     * @return array<int, array<string, mixed>>
     */
    private function listLatestMenuAvailabilityLogsWithPdo(PDO $pdo, array $menuIds = []): array
    {
        $cleanIds = [];
        foreach ($menuIds as $rawId) {
            $id = (int) $rawId;
            if ($id > 0) {
                $cleanIds[$id] = $id;
            }
        }

        $params = [];
        $filterSql = '';
        if ($cleanIds !== []) {
            $orderedIds = array_values($cleanIds);
            $placeholders = implode(', ', array_fill(0, count($orderedIds), '?'));
            $filterSql = ' WHERE l.menu_id IN (' . $placeholders . ')';
            $params = $orderedIds;
        }

        $sql = 'SELECT l.menu_id, l.previous_is_sold_out, l.new_is_sold_out, l.changed_by_user_id, l.changed_at, '
            . 'u.name AS changed_by_name, u.role AS changed_by_role '
            . 'FROM menu_availability_logs l '
            . 'INNER JOIN ('
            . '    SELECT menu_id, MAX(id) AS max_id FROM menu_availability_logs GROUP BY menu_id'
            . ') latest ON latest.max_id = l.id '
            . 'LEFT JOIN users u ON u.id = l.changed_by_user_id'
            . $filterSql;

        $stmt = $pdo->prepare($sql);
        foreach ($params as $idx => $id) {
            $stmt->bindValue($idx + 1, $id, PDO::PARAM_INT);
        }
        $stmt->execute();

        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $menuId = (int) ($row['menu_id'] ?? 0);
            if ($menuId <= 0) {
                continue;
            }
            $map[$menuId] = [
                'menu_id' => $menuId,
                'previous_is_sold_out' => (bool) ($row['previous_is_sold_out'] ?? false),
                'new_is_sold_out' => (bool) ($row['new_is_sold_out'] ?? false),
                'changed_by_user_id' => isset($row['changed_by_user_id']) ? (int) $row['changed_by_user_id'] : null,
                'changed_by_name' => isset($row['changed_by_name']) && is_string($row['changed_by_name']) && $row['changed_by_name'] !== ''
                    ? $row['changed_by_name']
                    : null,
                'changed_by_role' => isset($row['changed_by_role']) && is_string($row['changed_by_role']) && $row['changed_by_role'] !== ''
                    ? $row['changed_by_role']
                    : null,
                'changed_at' => Database::toIsoUtc(isset($row['changed_at']) ? (string) $row['changed_at'] : null),
            ];
        }

        return $map;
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
