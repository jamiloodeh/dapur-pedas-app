<?php

declare(strict_types=1);

namespace App\Repositories\MySQL;

use App\Repositories\Contracts\TableRepositoryInterface;
use PDO;
use PDOException;
use RuntimeException;

final class MySqlTableRepository implements TableRepositoryInterface
{
    private const TABLE = 'dining_tables';
    private const SELECT_FIELDS = 'id, table_code, label, qr_token, status, is_active, created_at, updated_at';

    public function __construct(
        private readonly Database $db,
    ) {
    }

    public function listTables(bool $onlyActive = false): array
    {
        $sql = 'SELECT ' . self::SELECT_FIELDS . ' FROM ' . self::TABLE;
        if ($onlyActive) {
            $sql .= ' WHERE is_active = 1';
        }
        $sql .= ' ORDER BY table_code ASC';

        $stmt = $this->db->pdo()->prepare($sql);
        $stmt->execute();

        return array_map([$this, 'normalize'], $stmt->fetchAll());
    }

    public function findById(int $id): ?array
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

    public function findByCode(string $tableCode): ?array
    {
        $normalized = trim($tableCode);
        if ($normalized === '') {
            return null;
        }

        $stmt = $this->db->pdo()->prepare(
            'SELECT ' . self::SELECT_FIELDS . ' FROM ' . self::TABLE . ' WHERE table_code = :table_code LIMIT 1'
        );
        $stmt->bindValue(':table_code', $normalized, PDO::PARAM_STR);
        $stmt->execute();

        $row = $stmt->fetch();
        return is_array($row) ? $this->normalize($row) : null;
    }

    public function findByQrToken(string $qrToken): ?array
    {
        $normalized = trim($qrToken);
        if ($normalized === '') {
            return null;
        }

        $stmt = $this->db->pdo()->prepare(
            'SELECT ' . self::SELECT_FIELDS . ' FROM ' . self::TABLE . ' WHERE qr_token = :qr_token LIMIT 1'
        );
        $stmt->bindValue(':qr_token', $normalized, PDO::PARAM_STR);
        $stmt->execute();

        $row = $stmt->fetch();
        return is_array($row) ? $this->normalize($row) : null;
    }

    public function create(array $data): array
    {
        $now = Database::nowUtcSql();
        $stmt = $this->db->pdo()->prepare(
            'INSERT INTO ' . self::TABLE . ' (table_code, label, qr_token, status, is_active, created_at, updated_at) '
            . 'VALUES (:table_code, :label, :qr_token, :status, :is_active, :created_at, :updated_at)'
        );
        $stmt->bindValue(':table_code', trim((string) ($data['table_code'] ?? '')), PDO::PARAM_STR);
        $stmt->bindValue(':label', (string) ($data['label'] ?? ''), PDO::PARAM_STR);
        $stmt->bindValue(':qr_token', trim((string) ($data['qr_token'] ?? '')), PDO::PARAM_STR);
        $stmt->bindValue(':status', (string) ($data['status'] ?? 'Tersedia'), PDO::PARAM_STR);
        $stmt->bindValue(':is_active', ((bool) ($data['is_active'] ?? true)) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':created_at', $now, PDO::PARAM_STR);
        $stmt->bindValue(':updated_at', $now, PDO::PARAM_STR);

        try {
            $stmt->execute();
        } catch (PDOException $e) {
            if (Database::isDuplicateKeyException($e)) {
                throw new RuntimeException('Nomor meja atau token QR sudah dipakai.');
            }
            throw $e;
        }

        return $this->findById((int) $this->db->pdo()->lastInsertId()) ?? [];
    }

    public function update(int $id, array $data): array
    {
        if ($id <= 0) {
            throw new RuntimeException('ID meja tidak valid.');
        }

        $sets = [];
        $params = [':id' => [$id, PDO::PARAM_INT]];

        if (array_key_exists('table_code', $data)) {
            $sets[] = 'table_code = :table_code';
            $params[':table_code'] = [trim((string) $data['table_code']), PDO::PARAM_STR];
        }
        if (array_key_exists('label', $data)) {
            $sets[] = 'label = :label';
            $params[':label'] = [(string) $data['label'], PDO::PARAM_STR];
        }
        if (array_key_exists('qr_token', $data)) {
            $sets[] = 'qr_token = :qr_token';
            $params[':qr_token'] = [trim((string) $data['qr_token']), PDO::PARAM_STR];
        }
        if (array_key_exists('status', $data)) {
            $sets[] = 'status = :status';
            $params[':status'] = [(string) $data['status'], PDO::PARAM_STR];
        }
        if (array_key_exists('is_active', $data)) {
            $sets[] = 'is_active = :is_active';
            $params[':is_active'] = [((bool) $data['is_active']) ? 1 : 0, PDO::PARAM_INT];
        }

        $sets[] = 'updated_at = :updated_at';
        $params[':updated_at'] = [Database::nowUtcSql(), PDO::PARAM_STR];

        $stmt = $this->db->pdo()->prepare(
            'UPDATE ' . self::TABLE . ' SET ' . implode(', ', $sets) . ' WHERE id = :id'
        );
        foreach ($params as $key => [$val, $type]) {
            $stmt->bindValue($key, $val, $type);
        }

        try {
            $stmt->execute();
        } catch (PDOException $e) {
            if (Database::isDuplicateKeyException($e)) {
                throw new RuntimeException('Nomor meja atau token QR sudah dipakai.');
            }
            throw $e;
        }

        return $this->findById($id) ?? [];
    }

    public function hasUnpaidOrders(int $tableId): bool
    {
        if ($tableId <= 0) {
            return false;
        }

        $stmt = $this->db->pdo()->prepare(
            'SELECT 1 FROM orders WHERE table_id = :table_id AND payment_status = :payment_status AND status <> :cancelled_status LIMIT 1'
        );
        $stmt->bindValue(':table_id', $tableId, PDO::PARAM_INT);
        $stmt->bindValue(':payment_status', 'Belum', PDO::PARAM_STR);
        $stmt->bindValue(':cancelled_status', 'Dibatalkan', PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetchColumn() !== false;
    }

    public function closeActiveSessions(int $tableId): void
    {
        if ($tableId <= 0) {
            return;
        }

        $stmt = $this->db->pdo()->prepare(
            'UPDATE table_sessions SET status = :next_status, closed_at = :closed_at '
            . 'WHERE table_id = :table_id AND status = :current_status'
        );
        $stmt->bindValue(':next_status', 'Selesai', PDO::PARAM_STR);
        $stmt->bindValue(':closed_at', Database::nowUtcSql(), PDO::PARAM_STR);
        $stmt->bindValue(':table_id', $tableId, PDO::PARAM_INT);
        $stmt->bindValue(':current_status', 'Aktif', PDO::PARAM_STR);
        $stmt->execute();
    }

    public function closeSessionIfComplete(int $sessionId, ?string $closedAtIsoUtc = null): bool
    {
        if ($sessionId <= 0) {
            return false;
        }

        $closedAtSql = ($closedAtIsoUtc !== null && trim($closedAtIsoUtc) !== '')
            ? Database::toUtcSql($closedAtIsoUtc)
            : Database::nowUtcSql();

        return $this->db->transaction(function (PDO $pdo) use ($sessionId, $closedAtSql): bool {
            // Urutan lock konsisten: table_sessions -> dining_tables -> orders.
            $sessionStmt = $pdo->prepare(
                'SELECT id, table_id, status FROM table_sessions WHERE id = :session_id FOR UPDATE'
            );
            $sessionStmt->bindValue(':session_id', $sessionId, PDO::PARAM_INT);
            $sessionStmt->execute();
            $sessionRow = $sessionStmt->fetch();

            if (!is_array($sessionRow) || (string) ($sessionRow['status'] ?? '') !== 'Aktif') {
                return false;
            }

            $tableId = (int) ($sessionRow['table_id'] ?? 0);
            if ($tableId <= 0) {
                return false;
            }

            $tableStmt = $pdo->prepare(
                'SELECT id, status FROM dining_tables WHERE id = :table_id FOR UPDATE'
            );
            $tableStmt->bindValue(':table_id', $tableId, PDO::PARAM_INT);
            $tableStmt->execute();
            $tableRow = $tableStmt->fetch();

            if (!is_array($tableRow)) {
                return false;
            }

            $ordersStmt = $pdo->prepare(
                'SELECT status, payment_status FROM orders WHERE session_id = :session_id FOR UPDATE'
            );
            $ordersStmt->bindValue(':session_id', $sessionId, PDO::PARAM_INT);
            $ordersStmt->execute();
            $orderRows = $ordersStmt->fetchAll();

            if ($orderRows === []) {
                return false;
            }

            foreach ($orderRows as $orderRow) {
                $rowStatus = (string) ($orderRow['status'] ?? '');
                if ($rowStatus === 'Dibatalkan') {
                    continue;
                }
                if (
                    (string) ($orderRow['payment_status'] ?? 'Belum') !== 'Lunas'
                    || $rowStatus !== 'Selesai'
                ) {
                    return false;
                }
            }

            $closeSessionStmt = $pdo->prepare(
                'UPDATE table_sessions SET status = :session_done, closed_at = :closed_at '
                . 'WHERE id = :session_id AND status = :session_active'
            );
            $closeSessionStmt->bindValue(':session_done', 'Selesai', PDO::PARAM_STR);
            $closeSessionStmt->bindValue(':closed_at', $closedAtSql, PDO::PARAM_STR);
            $closeSessionStmt->bindValue(':session_id', $sessionId, PDO::PARAM_INT);
            $closeSessionStmt->bindValue(':session_active', 'Aktif', PDO::PARAM_STR);
            $closeSessionStmt->execute();

            if ($closeSessionStmt->rowCount() !== 1) {
                return false;
            }

            // Jangan ubah meja Nonaktif, dan pastikan tidak ada sesi aktif lain di meja ini.
            if ((string) ($tableRow['status'] ?? '') !== 'Nonaktif') {
                $otherActiveStmt = $pdo->prepare(
                    'SELECT 1 FROM table_sessions '
                    . 'WHERE table_id = :table_id AND status = :session_active '
                    . 'LIMIT 1 FOR UPDATE'
                );
                $otherActiveStmt->bindValue(':table_id', $tableId, PDO::PARAM_INT);
                $otherActiveStmt->bindValue(':session_active', 'Aktif', PDO::PARAM_STR);
                $otherActiveStmt->execute();

                if ($otherActiveStmt->fetchColumn() === false) {
                    $freeTableStmt = $pdo->prepare(
                        'UPDATE dining_tables SET status = :available, updated_at = :updated_at '
                        . 'WHERE id = :table_id AND status <> :inactive'
                    );
                    $freeTableStmt->bindValue(':available', 'Tersedia', PDO::PARAM_STR);
                    $freeTableStmt->bindValue(':updated_at', $closedAtSql, PDO::PARAM_STR);
                    $freeTableStmt->bindValue(':table_id', $tableId, PDO::PARAM_INT);
                    $freeTableStmt->bindValue(':inactive', 'Nonaktif', PDO::PARAM_STR);
                    $freeTableStmt->execute();
                }
            }

            return true;
        });
    }

    /** @param array<string, mixed> $row
     *  @return array<string, mixed>
     */
    private function normalize(array $row): array
    {
        return [
            'id' => (int) ($row['id'] ?? 0),
            'table_code' => (string) ($row['table_code'] ?? ''),
            'label' => (string) ($row['label'] ?? ''),
            'qr_token' => (string) ($row['qr_token'] ?? ''),
            'status' => (string) ($row['status'] ?? 'Tersedia'),
            'is_active' => (bool) ($row['is_active'] ?? false),
        ];
    }
}
