<?php

declare(strict_types=1);

namespace App\Repositories\MySQL;

use App\Repositories\Contracts\NotificationRepositoryInterface;
use PDO;
use PDOException;
use RuntimeException;

final class MySqlNotificationRepository implements NotificationRepositoryInterface
{
    private const TABLE = 'notifications';
    private const SELECT_FIELDS = 'id, target_role, table_id, order_id, category, message, event_key, is_read, created_at';

    /** @var array<int, string> */
    private const ALLOWED_ROLES = ['Dapur', 'Kasir', 'Admin'];

    public function __construct(
        private readonly Database $db,
    ) {
    }

    public function create(array $data): array
    {
        $eventKey = null;
        if (isset($data['event_key']) && is_string($data['event_key'])) {
            $trimmed = trim($data['event_key']);
            $eventKey = $trimmed !== '' ? $trimmed : null;
        }

        $id = $this->insertNotification($data, $eventKey);
        return $this->findById($id) ?? [];
    }

    public function createOnce(array $data): ?array
    {
        $eventKey = isset($data['event_key']) && is_string($data['event_key']) ? trim($data['event_key']) : '';
        if ($eventKey === '' || mb_strlen($eventKey, 'UTF-8') > 120) {
            throw new RuntimeException('event_key notifikasi wajib diisi (maksimal 120 karakter).');
        }

        try {
            $id = $this->insertNotification($data, $eventKey);
        } catch (PDOException $e) {
            // Pelanggaran UNIQUE KEY uq_notifications_event_key pada MySQL (error 1062 / SQLSTATE 23000).
            if (Database::isDuplicateKeyException($e)) {
                return null;
            }
            throw $e;
        }

        return $this->findById($id);
    }

    public function listByTableId(int $tableId): array
    {
        if ($tableId <= 0) {
            return [];
        }

        $stmt = $this->db->pdo()->prepare(
            'SELECT ' . self::SELECT_FIELDS . ' FROM ' . self::TABLE
            . ' WHERE table_id = :table_id ORDER BY id DESC LIMIT 50'
        );
        $stmt->bindValue(':table_id', $tableId, PDO::PARAM_INT);
        $stmt->execute();

        return array_map([$this, 'normalize'], $stmt->fetchAll());
    }

    public function listByRole(string $role, int $limit = 50): array
    {
        if (!in_array($role, self::ALLOWED_ROLES, true)) {
            return [];
        }

        $safeLimit = max(1, min(100, $limit));
        $stmt = $this->db->pdo()->prepare(
            'SELECT ' . self::SELECT_FIELDS . ' FROM ' . self::TABLE
            . ' WHERE target_role = :target_role ORDER BY id DESC LIMIT :limit'
        );
        $stmt->bindValue(':target_role', $role, PDO::PARAM_STR);
        $stmt->bindValue(':limit', $safeLimit, PDO::PARAM_INT);
        $stmt->execute();

        return array_map([$this, 'normalize'], $stmt->fetchAll());
    }

    public function countUnreadByRole(string $role): int
    {
        if (!in_array($role, self::ALLOWED_ROLES, true)) {
            return 0;
        }

        $stmt = $this->db->pdo()->prepare(
            'SELECT COUNT(*) FROM ' . self::TABLE
            . ' WHERE target_role = :target_role AND is_read = 0'
        );
        $stmt->bindValue(':target_role', $role, PDO::PARAM_STR);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function markReadForRole(int $id, string $role): bool
    {
        if ($id <= 0 || !in_array($role, self::ALLOWED_ROLES, true)) {
            return false;
        }

        $stmt = $this->db->pdo()->prepare(
            'UPDATE ' . self::TABLE . ' SET is_read = 1 WHERE id = :id AND target_role = :target_role'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':target_role', $role, PDO::PARAM_STR);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            return true;
        }

        // Di MySQL PDO, UPDATE pada baris yang sudah is_read = 1 mengembalikan rowCount() = 0.
        // Verifikasi ulang agar tetap setara dengan perilaku PostgreSQL/Supabase.
        $checkStmt = $this->db->pdo()->prepare(
            'SELECT 1 FROM ' . self::TABLE . ' WHERE id = :id AND target_role = :target_role LIMIT 1'
        );
        $checkStmt->bindValue(':id', $id, PDO::PARAM_INT);
        $checkStmt->bindValue(':target_role', $role, PDO::PARAM_STR);
        $checkStmt->execute();

        return $checkStmt->fetchColumn() !== false;
    }

    /** @param array<string, mixed> $data */
    private function insertNotification(array $data, ?string $eventKey): int
    {
        $targetRole = array_key_exists('target_role', $data) && $data['target_role'] !== null && $data['target_role'] !== ''
            ? (string) $data['target_role']
            : null;
        $tableId = array_key_exists('table_id', $data) && $data['table_id'] !== null
            ? (int) $data['table_id']
            : null;
        $orderId = array_key_exists('order_id', $data) && $data['order_id'] !== null
            ? (int) $data['order_id']
            : null;
        $createdAt = isset($data['created_at']) && is_string($data['created_at'])
            ? Database::toUtcSql($data['created_at'])
            : Database::nowUtcSql();

        $stmt = $this->db->pdo()->prepare(
            'INSERT INTO ' . self::TABLE
            . ' (target_role, table_id, order_id, category, message, is_read, event_key, created_at) '
            . 'VALUES (:target_role, :table_id, :order_id, :category, :message, :is_read, :event_key, :created_at)'
        );
        $stmt->bindValue(':target_role', $targetRole, $targetRole === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':table_id', $tableId, $tableId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':order_id', $orderId, $orderId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':category', (string) ($data['category'] ?? 'Sistem'), PDO::PARAM_STR);
        $stmt->bindValue(':message', (string) ($data['message'] ?? ''), PDO::PARAM_STR);
        $stmt->bindValue(':is_read', ((bool) ($data['is_read'] ?? false)) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':event_key', $eventKey, $eventKey === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':created_at', $createdAt, PDO::PARAM_STR);
        $stmt->execute();

        return (int) $this->db->pdo()->lastInsertId();
    }

    /** @return array<string, mixed>|null */
    private function findById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $stmt = $this->db->pdo()->prepare(
            'SELECT ' . self::SELECT_FIELDS . ' FROM ' . self::TABLE . ' WHERE id = :id LIMIT 1'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch();
        return is_array($row) ? $this->normalize($row) : null;
    }

    /** @param array<string, mixed> $row
     *  @return array<string, mixed>
     */
    private function normalize(array $row): array
    {
        return [
            'id' => (int) ($row['id'] ?? 0),
            'target_role' => isset($row['target_role']) ? (string) $row['target_role'] : null,
            'table_id' => isset($row['table_id']) ? (int) $row['table_id'] : null,
            'order_id' => isset($row['order_id']) ? (int) $row['order_id'] : null,
            'category' => (string) ($row['category'] ?? 'Sistem'),
            'message' => (string) ($row['message'] ?? ''),
            'event_key' => isset($row['event_key']) && $row['event_key'] !== '' ? (string) $row['event_key'] : null,
            'is_read' => (bool) ($row['is_read'] ?? false),
            'created_at' => Database::toIsoUtc(isset($row['created_at']) ? (string) $row['created_at'] : null),
        ];
    }
}
