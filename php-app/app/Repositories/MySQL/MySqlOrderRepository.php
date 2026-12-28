<?php

declare(strict_types=1);

namespace App\Repositories\MySQL;

use App\Helpers\Logger;
use App\Repositories\Contracts\OrderRepositoryInterface;
use PDO;
use PDOException;
use RuntimeException;

final class MySqlOrderRepository implements OrderRepositoryInterface
{
    /** @var array<int, string> */
    private const ALLOWED_STATUSES = ['Menunggu', 'Diterima', 'Diproses', 'Siap', 'Selesai', 'Dibatalkan'];

    /** @var array<int, string> */
    private const ALLOWED_PAYMENT_STATUSES = ['Belum', 'Lunas'];

    private const ORDER_SELECT = 'id, order_no, trx_no, table_id, session_id, customer_name, status, payment_status, total_int, cancelled_reason, cancelled_at, cancelled_by_user_id, created_at, updated_at';
    private const PAGE_SIZE = 500;

    public function __construct(
        private readonly Database $db,
    ) {
    }

    public function findActiveSessionByTableId(int $tableId): ?array
    {
        if ($tableId <= 0) {
            return null;
        }

        $pdo = $this->db->pdo();
        // Urutan lock konsisten: dining_tables -> table_sessions -> orders.
        // Mengunci baris meja terlebih dahulu mencegah dua pesanan pertama yang bersamaan
        // membuat lebih dari satu sesi Aktif pada meja yang sama.
        if ($pdo->inTransaction()) {
            $lockTableStmt = $pdo->prepare('SELECT id FROM dining_tables WHERE id = :table_id FOR UPDATE');
            $lockTableStmt->bindValue(':table_id', $tableId, PDO::PARAM_INT);
            $lockTableStmt->execute();
        }

        $sql = 'SELECT id, table_id, status, opened_at, closed_at FROM table_sessions '
            . 'WHERE table_id = :table_id AND status = :status ORDER BY id DESC LIMIT 1';
        if ($pdo->inTransaction()) {
            $sql .= ' FOR UPDATE';
        }

        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':table_id', $tableId, PDO::PARAM_INT);
        $stmt->bindValue(':status', 'Aktif', PDO::PARAM_STR);
        $stmt->execute();

        $row = $stmt->fetch();
        return is_array($row) ? $this->normalizeSession($row) : null;
    }

    public function createTableSession(int $tableId): array
    {
        $now = Database::nowUtcSql();
        $stmt = $this->db->pdo()->prepare(
            'INSERT INTO table_sessions (table_id, status, opened_at) VALUES (:table_id, :status, :opened_at)'
        );
        $stmt->bindValue(':table_id', $tableId, PDO::PARAM_INT);
        $stmt->bindValue(':status', 'Aktif', PDO::PARAM_STR);
        $stmt->bindValue(':opened_at', $now, PDO::PARAM_STR);
        $stmt->execute();

        $id = (int) $this->db->pdo()->lastInsertId();
        $readStmt = $this->db->pdo()->prepare(
            'SELECT id, table_id, status, opened_at, closed_at FROM table_sessions WHERE id = :id LIMIT 1'
        );
        $readStmt->bindValue(':id', $id, PDO::PARAM_INT);
        $readStmt->execute();
        $row = $readStmt->fetch();

        return is_array($row) ? $this->normalizeSession($row) : [];
    }

    public function createOrder(array $orderData): array
    {
        $now = Database::nowUtcSql();
        $createdAt = isset($orderData['created_at']) && is_string($orderData['created_at'])
            ? Database::toUtcSql($orderData['created_at'])
            : $now;
        $updatedAt = isset($orderData['updated_at']) && is_string($orderData['updated_at'])
            ? Database::toUtcSql($orderData['updated_at'])
            : $now;

        $rawCustomerName = array_key_exists('customer_name', $orderData) && is_string($orderData['customer_name'])
            ? trim($orderData['customer_name'])
            : '';
        $customerName = $rawCustomerName !== '' ? $rawCustomerName : null;

        $stmt = $this->db->pdo()->prepare(
            'INSERT INTO orders (order_no, trx_no, table_id, session_id, customer_name, status, payment_status, total_int, created_at, updated_at) '
            . 'VALUES (:order_no, :trx_no, :table_id, :session_id, :customer_name, :status, :payment_status, :total_int, :created_at, :updated_at)'
        );
        $stmt->bindValue(':order_no', (string) ($orderData['order_no'] ?? ''), PDO::PARAM_STR);
        $stmt->bindValue(':trx_no', (string) ($orderData['trx_no'] ?? ''), PDO::PARAM_STR);
        $stmt->bindValue(':table_id', (int) ($orderData['table_id'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':session_id', (int) ($orderData['session_id'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':customer_name', $customerName, $customerName === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':status', (string) ($orderData['status'] ?? 'Menunggu'), PDO::PARAM_STR);
        $stmt->bindValue(':payment_status', (string) ($orderData['payment_status'] ?? 'Belum'), PDO::PARAM_STR);
        $stmt->bindValue(':total_int', (int) ($orderData['total_int'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':created_at', $createdAt, PDO::PARAM_STR);
        $stmt->bindValue(':updated_at', $updatedAt, PDO::PARAM_STR);
        $stmt->execute();

        return $this->findById((int) $this->db->pdo()->lastInsertId()) ?? [];
    }

    public function createOrderItem(array $itemData): array
    {
        $spiceLevelId = array_key_exists('spice_level_id', $itemData) && $itemData['spice_level_id'] !== null
            ? (int) $itemData['spice_level_id']
            : null;
        $spiceName = array_key_exists('spice_name_snapshot', $itemData) && $itemData['spice_name_snapshot'] !== null
            ? (string) $itemData['spice_name_snapshot']
            : null;

        $stmt = $this->db->pdo()->prepare(
            'INSERT INTO order_items '
            . '(order_id, menu_id, menu_name_snapshot, spice_level_id, spice_name_snapshot, spice_extra_int, qty, unit_price_int, line_total_int, note) '
            . 'VALUES (:order_id, :menu_id, :menu_name_snapshot, :spice_level_id, :spice_name_snapshot, :spice_extra_int, :qty, :unit_price_int, :line_total_int, :note)'
        );
        $stmt->bindValue(':order_id', (int) ($itemData['order_id'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':menu_id', (int) ($itemData['menu_id'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':menu_name_snapshot', (string) ($itemData['menu_name_snapshot'] ?? ''), PDO::PARAM_STR);
        $stmt->bindValue(':spice_level_id', $spiceLevelId, $spiceLevelId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':spice_name_snapshot', $spiceName, $spiceName === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':spice_extra_int', (int) ($itemData['spice_extra_int'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':qty', (int) ($itemData['qty'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':unit_price_int', (int) ($itemData['unit_price_int'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':line_total_int', (int) ($itemData['line_total_int'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':note', (string) ($itemData['note'] ?? ''), PDO::PARAM_STR);
        $stmt->execute();

        $id = (int) $this->db->pdo()->lastInsertId();
        $readStmt = $this->db->pdo()->prepare(
            'SELECT id, order_id, menu_id, menu_name_snapshot, spice_level_id, spice_name_snapshot, '
            . 'spice_extra_int, qty, unit_price_int, line_total_int, note '
            . 'FROM order_items WHERE id = :id LIMIT 1'
        );
        $readStmt->bindValue(':id', $id, PDO::PARAM_INT);
        $readStmt->execute();
        $row = $readStmt->fetch();

        return is_array($row) ? $this->normalizeOrderItem($row) : [];
    }

    public function createOrderItemAddon(array $addonData): array
    {
        $addonId = array_key_exists('addon_id', $addonData) && $addonData['addon_id'] !== null
            ? (int) $addonData['addon_id']
            : null;

        $stmt = $this->db->pdo()->prepare(
            'INSERT INTO order_item_addons (order_item_id, addon_id, addon_name_snapshot, addon_price_int) '
            . 'VALUES (:order_item_id, :addon_id, :addon_name_snapshot, :addon_price_int)'
        );
        $stmt->bindValue(':order_item_id', (int) ($addonData['order_item_id'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':addon_id', $addonId, $addonId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':addon_name_snapshot', (string) ($addonData['addon_name_snapshot'] ?? ''), PDO::PARAM_STR);
        $stmt->bindValue(':addon_price_int', (int) ($addonData['addon_price_int'] ?? 0), PDO::PARAM_INT);
        $stmt->execute();

        $id = (int) $this->db->pdo()->lastInsertId();
        $readStmt = $this->db->pdo()->prepare(
            'SELECT id, order_item_id, addon_id, addon_name_snapshot, addon_price_int '
            . 'FROM order_item_addons WHERE id = :id LIMIT 1'
        );
        $readStmt->bindValue(':id', $id, PDO::PARAM_INT);
        $readStmt->execute();
        $row = $readStmt->fetch();

        if (!is_array($row)) {
            return [];
        }

        return [
            'id' => (int) ($row['id'] ?? 0),
            'order_item_id' => (int) ($row['order_item_id'] ?? 0),
            'addon_id' => isset($row['addon_id']) ? (int) $row['addon_id'] : null,
            'addon_name_snapshot' => (string) ($row['addon_name_snapshot'] ?? ''),
            'addon_price_int' => (int) ($row['addon_price_int'] ?? 0),
        ];
    }

    public function createStatusLog(array $logData): array
    {
        $fromStatus = array_key_exists('from_status', $logData) && $logData['from_status'] !== null
            ? (string) $logData['from_status']
            : null;
        $changedBy = array_key_exists('changed_by_user_id', $logData) && $logData['changed_by_user_id'] !== null
            ? (int) $logData['changed_by_user_id']
            : null;
        $createdAt = isset($logData['created_at']) && is_string($logData['created_at'])
            ? Database::toUtcSql($logData['created_at'])
            : Database::nowUtcSql();

        $stmt = $this->db->pdo()->prepare(
            'INSERT INTO order_status_logs (order_id, from_status, to_status, changed_by_user_id, note, created_at) '
            . 'VALUES (:order_id, :from_status, :to_status, :changed_by_user_id, :note, :created_at)'
        );
        $stmt->bindValue(':order_id', (int) ($logData['order_id'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':from_status', $fromStatus, $fromStatus === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':to_status', (string) ($logData['to_status'] ?? ''), PDO::PARAM_STR);
        $stmt->bindValue(':changed_by_user_id', $changedBy, $changedBy === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':note', (string) ($logData['note'] ?? ''), PDO::PARAM_STR);
        $stmt->bindValue(':created_at', $createdAt, PDO::PARAM_STR);
        $stmt->execute();

        $id = (int) $this->db->pdo()->lastInsertId();
        $readStmt = $this->db->pdo()->prepare(
            'SELECT id, order_id, from_status, to_status, changed_by_user_id, note, created_at '
            . 'FROM order_status_logs WHERE id = :id LIMIT 1'
        );
        $readStmt->bindValue(':id', $id, PDO::PARAM_INT);
        $readStmt->execute();
        $row = $readStmt->fetch();

        if (!is_array($row)) {
            return [];
        }

        return [
            'id' => (int) ($row['id'] ?? 0),
            'order_id' => (int) ($row['order_id'] ?? 0),
            'from_status' => isset($row['from_status']) ? (string) $row['from_status'] : null,
            'to_status' => (string) ($row['to_status'] ?? ''),
            'changed_by_user_id' => isset($row['changed_by_user_id']) ? (int) $row['changed_by_user_id'] : null,
            'note' => (string) ($row['note'] ?? ''),
            'created_at' => Database::toIsoUtc(isset($row['created_at']) ? (string) $row['created_at'] : null),
        ];
    }

    public function findById(int $orderId): ?array
    {
        if ($orderId <= 0) {
            return null;
        }

        $stmt = $this->db->pdo()->prepare(
            'SELECT ' . self::ORDER_SELECT . ' FROM orders WHERE id = :id LIMIT 1'
        );
        $stmt->bindValue(':id', $orderId, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch();
        return is_array($row) ? $this->normalizeOrder($row) : null;
    }

    public function listByStatuses(array $statuses, int $limit = 100, string $sortOrder = 'asc'): array
    {
        $valid = array_values(array_intersect(self::ALLOWED_STATUSES, $statuses));
        if ($valid === []) {
            return [];
        }

        $safeLimit = max(1, min(200, $limit));
        $direction = strtolower($sortOrder) === 'desc' ? 'DESC' : 'ASC';
        $placeholders = implode(', ', array_fill(0, count($valid), '?'));

        $stmt = $this->db->pdo()->prepare(
            'SELECT ' . self::ORDER_SELECT . ' FROM orders WHERE status IN (' . $placeholders . ') '
            . 'ORDER BY id ' . $direction . ' LIMIT ?'
        );

        $pos = 1;
        foreach ($valid as $status) {
            $stmt->bindValue($pos++, $status, PDO::PARAM_STR);
        }
        $stmt->bindValue($pos, $safeLimit, PDO::PARAM_INT);
        $stmt->execute();

        return array_map([$this, 'normalizeOrder'], $stmt->fetchAll());
    }

    public function listAllByStatuses(array $statuses): array
    {
        $valid = array_values(array_intersect(self::ALLOWED_STATUSES, $statuses));
        if ($valid === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($valid), '?'));
        $results = [];
        $offset = 0;

        while (true) {
            $stmt = $this->db->pdo()->prepare(
                'SELECT ' . self::ORDER_SELECT . ' FROM orders WHERE status IN (' . $placeholders . ') '
                . 'ORDER BY id ASC LIMIT ? OFFSET ?'
            );

            $pos = 1;
            foreach ($valid as $status) {
                $stmt->bindValue($pos++, $status, PDO::PARAM_STR);
            }
            $stmt->bindValue($pos++, self::PAGE_SIZE, PDO::PARAM_INT);
            $stmt->bindValue($pos, $offset, PDO::PARAM_INT);
            $stmt->execute();

            $batch = $stmt->fetchAll();
            foreach ($batch as $row) {
                $results[] = $this->normalizeOrder($row);
            }

            if (count($batch) < self::PAGE_SIZE) {
                break;
            }
            $offset += self::PAGE_SIZE;
        }

        return $results;
    }

    public function listByIds(array $orderIds): array
    {
        $cleanIds = array_values(array_unique(array_filter(
            array_map('intval', $orderIds),
            static fn (int $id): bool => $id > 0,
        )));

        if ($cleanIds === []) {
            return [];
        }

        $results = [];
        foreach (array_chunk($cleanIds, 100) as $chunk) {
            $placeholders = implode(', ', array_fill(0, count($chunk), '?'));
            $stmt = $this->db->pdo()->prepare(
                'SELECT ' . self::ORDER_SELECT . ' FROM orders WHERE id IN (' . $placeholders . ')'
            );
            foreach (array_values($chunk) as $i => $orderId) {
                $stmt->bindValue($i + 1, $orderId, PDO::PARAM_INT);
            }
            $stmt->execute();

            foreach ($stmt->fetchAll() as $row) {
                $results[] = $this->normalizeOrder($row);
            }
        }

        return $results;
    }

    public function updateStatusIfCurrent(int $orderId, string $expectedCurrentStatus, string $nextStatus): ?array
    {
        if ($orderId <= 0) {
            return null;
        }
        if (
            !in_array($expectedCurrentStatus, self::ALLOWED_STATUSES, true)
            || !in_array($nextStatus, self::ALLOWED_STATUSES, true)
        ) {
            return null;
        }

        $stmt = $this->db->pdo()->prepare(
            'UPDATE orders SET status = :next_status, updated_at = :updated_at '
            . 'WHERE id = :id AND status = :expected_status'
        );
        $stmt->bindValue(':next_status', $nextStatus, PDO::PARAM_STR);
        $stmt->bindValue(':updated_at', Database::nowUtcSql(), PDO::PARAM_STR);
        $stmt->bindValue(':id', $orderId, PDO::PARAM_INT);
        $stmt->bindValue(':expected_status', $expectedCurrentStatus, PDO::PARAM_STR);
        $stmt->execute();

        if ($stmt->rowCount() !== 1) {
            return null;
        }

        return $this->findById($orderId);
    }

    public function listByPaymentStatus(string $paymentStatus, int $limit = 100, string $sortOrder = 'desc'): array
    {
        if (!in_array($paymentStatus, self::ALLOWED_PAYMENT_STATUSES, true)) {
            return [];
        }

        $safeLimit = max(1, min(200, $limit));
        $direction = strtolower($sortOrder) === 'asc' ? 'ASC' : 'DESC';
        $excludeCancelledSql = $paymentStatus === 'Belum' ? ' AND status <> :cancelled_status' : '';

        $stmt = $this->db->pdo()->prepare(
            'SELECT ' . self::ORDER_SELECT . ' FROM orders WHERE payment_status = :payment_status'
            . $excludeCancelledSql . ' ORDER BY id ' . $direction . ' LIMIT :limit'
        );
        $stmt->bindValue(':payment_status', $paymentStatus, PDO::PARAM_STR);
        if ($paymentStatus === 'Belum') {
            $stmt->bindValue(':cancelled_status', 'Dibatalkan', PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $safeLimit, PDO::PARAM_INT);
        $stmt->execute();

        return array_map([$this, 'normalizeOrder'], $stmt->fetchAll());
    }

    public function listAllByPaymentStatus(string $paymentStatus): array
    {
        if (!in_array($paymentStatus, self::ALLOWED_PAYMENT_STATUSES, true)) {
            return [];
        }

        $results = [];
        $offset = 0;
        $excludeCancelledSql = $paymentStatus === 'Belum' ? ' AND status <> :cancelled_status' : '';

        while (true) {
            $stmt = $this->db->pdo()->prepare(
                'SELECT ' . self::ORDER_SELECT . ' FROM orders WHERE payment_status = :payment_status'
                . $excludeCancelledSql . ' ORDER BY id ASC LIMIT :limit OFFSET :offset'
            );
            $stmt->bindValue(':payment_status', $paymentStatus, PDO::PARAM_STR);
            if ($paymentStatus === 'Belum') {
                $stmt->bindValue(':cancelled_status', 'Dibatalkan', PDO::PARAM_STR);
            }
            $stmt->bindValue(':limit', self::PAGE_SIZE, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();

            $batch = $stmt->fetchAll();
            foreach ($batch as $row) {
                $results[] = $this->normalizeOrder($row);
            }

            if (count($batch) < self::PAGE_SIZE) {
                break;
            }
            $offset += self::PAGE_SIZE;
        }

        return $results;
    }

    public function markOrderPaidIfUnpaid(int $orderId): ?array
    {
        if ($orderId <= 0) {
            return null;
        }

        $stmt = $this->db->pdo()->prepare(
            'UPDATE orders SET payment_status = :next_status, updated_at = :updated_at '
            . 'WHERE id = :id AND payment_status = :expected_status AND status <> :cancelled_status'
        );
        $stmt->bindValue(':next_status', 'Lunas', PDO::PARAM_STR);
        $stmt->bindValue(':updated_at', Database::nowUtcSql(), PDO::PARAM_STR);
        $stmt->bindValue(':id', $orderId, PDO::PARAM_INT);
        $stmt->bindValue(':expected_status', 'Belum', PDO::PARAM_STR);
        $stmt->bindValue(':cancelled_status', 'Dibatalkan', PDO::PARAM_STR);
        $stmt->execute();

        if ($stmt->rowCount() !== 1) {
            return null;
        }

        return $this->findById($orderId);
    }

    public function listOrdersByTableSession(int $tableId, int $sessionId): array
    {
        $stmt = $this->db->pdo()->prepare(
            'SELECT ' . self::ORDER_SELECT . ' FROM orders '
            . 'WHERE table_id = :table_id AND session_id = :session_id ORDER BY id DESC'
        );
        $stmt->bindValue(':table_id', $tableId, PDO::PARAM_INT);
        $stmt->bindValue(':session_id', $sessionId, PDO::PARAM_INT);
        $stmt->execute();

        return array_map([$this, 'normalizeOrder'], $stmt->fetchAll());
    }

    public function listOrderItems(int $orderId): array
    {
        $stmt = $this->db->pdo()->prepare(
            'SELECT id, order_id, menu_id, menu_name_snapshot, spice_level_id, spice_name_snapshot, '
            . 'spice_extra_int, qty, unit_price_int, line_total_int, note '
            . 'FROM order_items WHERE order_id = :order_id ORDER BY id ASC'
        );
        $stmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
        $stmt->execute();

        return array_map([$this, 'normalizeOrderItem'], $stmt->fetchAll());
    }

    public function listOrderItemAddons(int $orderItemId): array
    {
        $stmt = $this->db->pdo()->prepare(
            'SELECT id, order_item_id, addon_id, addon_name_snapshot, addon_price_int '
            . 'FROM order_item_addons WHERE order_item_id = :order_item_id ORDER BY id ASC'
        );
        $stmt->bindValue(':order_item_id', $orderItemId, PDO::PARAM_INT);
        $stmt->execute();

        return array_map(static fn (array $row): array => [
            'id' => (int) ($row['id'] ?? 0),
            'order_item_id' => (int) ($row['order_item_id'] ?? 0),
            'addon_id' => isset($row['addon_id']) ? (int) $row['addon_id'] : null,
            'addon_name_snapshot' => (string) ($row['addon_name_snapshot'] ?? ''),
            'addon_price_int' => (int) ($row['addon_price_int'] ?? 0),
        ], $stmt->fetchAll());
    }

    public function transaction(callable $callback): mixed
    {
        try {
            return $this->db->transaction(static fn (PDO $_pdo): mixed => $callback());
        } catch (PDOException $e) {
            Logger::error('Order transaction failed and rolled back', [
                'code' => (string) $e->getCode(),
                'driver_code' => $e->errorInfo[1] ?? null,
            ]);
            throw new RuntimeException('Gagal menyimpan pesanan ke database.');
        }
    }

    public function cancelOrderIfWaiting(int $orderId, string $reason, int $cancelledByUserId): ?array
    {
        if ($orderId <= 0) {
            return null;
        }

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            return null;
        }

        return $this->db->transaction(function (PDO $pdo) use ($orderId, $cleanReason, $cancelledByUserId): ?array {
            $lockStmt = $pdo->prepare(
                'SELECT id, status, payment_status FROM orders WHERE id = :id FOR UPDATE'
            );
            $lockStmt->bindValue(':id', $orderId, PDO::PARAM_INT);
            $lockStmt->execute();
            $row = $lockStmt->fetch();

            if (
                !is_array($row)
                || (string) ($row['status'] ?? '') !== 'Menunggu'
                || (string) ($row['payment_status'] ?? 'Belum') !== 'Belum'
            ) {
                return null;
            }

            $now = Database::nowUtcSql();
            $actorId = $cancelledByUserId > 0 ? $cancelledByUserId : null;

            $updateStmt = $pdo->prepare(
                'UPDATE orders '
                . 'SET status = :cancelled_status, cancelled_reason = :reason, cancelled_at = :cancelled_at, '
                . 'cancelled_by_user_id = :cancelled_by_user_id, updated_at = :updated_at '
                . 'WHERE id = :id AND status = :expected_status AND payment_status = :expected_payment_status'
            );
            $updateStmt->bindValue(':cancelled_status', 'Dibatalkan', PDO::PARAM_STR);
            $updateStmt->bindValue(':reason', mb_substr($cleanReason, 0, 255, 'UTF-8'), PDO::PARAM_STR);
            $updateStmt->bindValue(':cancelled_at', $now, PDO::PARAM_STR);
            $updateStmt->bindValue(':cancelled_by_user_id', $actorId, $actorId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $updateStmt->bindValue(':updated_at', $now, PDO::PARAM_STR);
            $updateStmt->bindValue(':id', $orderId, PDO::PARAM_INT);
            $updateStmt->bindValue(':expected_status', 'Menunggu', PDO::PARAM_STR);
            $updateStmt->bindValue(':expected_payment_status', 'Belum', PDO::PARAM_STR);
            $updateStmt->execute();

            if ($updateStmt->rowCount() !== 1) {
                return null;
            }

            return $this->findById($orderId);
        });
    }

    public function listStatusLogs(int $orderId): array
    {
        $stmt = $this->db->pdo()->prepare(
            'SELECT id, order_id, from_status, to_status, changed_by_user_id, note, created_at '
            . 'FROM order_status_logs WHERE order_id = :order_id ORDER BY id ASC'
        );
        $stmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
        $stmt->execute();

        return array_map(static fn (array $row): array => [
            'id' => (int) ($row['id'] ?? 0),
            'from_status' => isset($row['from_status']) ? (string) $row['from_status'] : null,
            'to_status' => (string) ($row['to_status'] ?? ''),
            'note' => (string) ($row['note'] ?? ''),
            'created_at' => Database::toIsoUtc(isset($row['created_at']) ? (string) $row['created_at'] : null),
        ], $stmt->fetchAll());
    }

    /** @param array<string, mixed> $row
     *  @return array<string, mixed>
     */
    private function normalizeSession(array $row): array
    {
        return [
            'id' => (int) ($row['id'] ?? 0),
            'table_id' => (int) ($row['table_id'] ?? 0),
            'status' => (string) ($row['status'] ?? 'Aktif'),
            'opened_at' => Database::toIsoUtc(isset($row['opened_at']) ? (string) $row['opened_at'] : null),
            'closed_at' => isset($row['closed_at']) && $row['closed_at'] !== null
                ? Database::toIsoUtc((string) $row['closed_at'])
                : null,
        ];
    }

    /** @param array<string, mixed> $row
     *  @return array<string, mixed>
     */
    private function normalizeOrder(array $row): array
    {
        return [
            'id' => (int) ($row['id'] ?? 0),
            'order_no' => (string) ($row['order_no'] ?? ''),
            'trx_no' => (string) ($row['trx_no'] ?? ''),
            'table_id' => (int) ($row['table_id'] ?? 0),
            'session_id' => (int) ($row['session_id'] ?? 0),
            'customer_name' => isset($row['customer_name']) && trim((string) $row['customer_name']) !== ''
                ? trim((string) $row['customer_name'])
                : null,
            'status' => (string) ($row['status'] ?? 'Menunggu'),
            'payment_status' => (string) ($row['payment_status'] ?? 'Belum'),
            'total_int' => (int) ($row['total_int'] ?? 0),
            'cancelled_reason' => isset($row['cancelled_reason']) && $row['cancelled_reason'] !== ''
                ? (string) $row['cancelled_reason']
                : null,
            'cancelled_at' => isset($row['cancelled_at']) && $row['cancelled_at'] !== null
                ? Database::toIsoUtc((string) $row['cancelled_at'])
                : null,
            'cancelled_by_user_id' => isset($row['cancelled_by_user_id'])
                ? (int) $row['cancelled_by_user_id']
                : null,
            'created_at' => Database::toIsoUtc(isset($row['created_at']) ? (string) $row['created_at'] : null),
            'updated_at' => Database::toIsoUtc(isset($row['updated_at']) ? (string) $row['updated_at'] : null),
        ];
    }

    /** @param array<string, mixed> $row
     *  @return array<string, mixed>
     */
    private function normalizeOrderItem(array $row): array
    {
        return [
            'id' => (int) ($row['id'] ?? 0),
            'order_id' => (int) ($row['order_id'] ?? 0),
            'menu_id' => (int) ($row['menu_id'] ?? 0),
            'menu_name_snapshot' => (string) ($row['menu_name_snapshot'] ?? ''),
            'spice_level_id' => isset($row['spice_level_id']) ? (int) $row['spice_level_id'] : null,
            'spice_name_snapshot' => isset($row['spice_name_snapshot']) ? (string) $row['spice_name_snapshot'] : null,
            'spice_extra_int' => (int) ($row['spice_extra_int'] ?? 0),
            'qty' => (int) ($row['qty'] ?? 0),
            'unit_price_int' => (int) ($row['unit_price_int'] ?? 0),
            'line_total_int' => (int) ($row['line_total_int'] ?? 0),
            'note' => (string) ($row['note'] ?? ''),
        ];
    }
}
