<?php

declare(strict_types=1);

namespace App\Repositories\MySQL;

use App\Repositories\Contracts\TableRepositoryInterface;
use App\Repositories\Contracts\TableSessionRepositoryInterface;
use PDO;
use PDOException;
use RuntimeException;

final class MySqlTableRepository implements TableRepositoryInterface, TableSessionRepositoryInterface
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

        // Baca table_id sebelum transaksi agar urutan lock selalu dining_tables -> table_sessions -> orders.
        $metaStmt = $this->db->pdo()->prepare(
            'SELECT table_id FROM table_sessions WHERE id = :session_id LIMIT 1'
        );
        $metaStmt->bindValue(':session_id', $sessionId, PDO::PARAM_INT);
        $metaStmt->execute();
        $metaRow = $metaStmt->fetch();
        if (!is_array($metaRow)) {
            return false;
        }
        $initialTableId = (int) ($metaRow['table_id'] ?? 0);
        if ($initialTableId <= 0) {
            return false;
        }

        return $this->db->transaction(function (PDO $pdo) use ($sessionId, $initialTableId, $closedAtSql): bool {
            // Urutan lock konsisten: dining_tables -> table_sessions -> orders.
            $tableStmt = $pdo->prepare(
                'SELECT id, status FROM dining_tables WHERE id = :table_id FOR UPDATE'
            );
            $tableStmt->bindValue(':table_id', $initialTableId, PDO::PARAM_INT);
            $tableStmt->execute();
            $tableRow = $tableStmt->fetch();

            if (!is_array($tableRow)) {
                return false;
            }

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
            if ($tableId !== $initialTableId) {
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

    public function getSessionSummariesByTableIds(array $tableIds): array
    {
        $cleanIds = array_values(array_unique(array_filter(
            array_map('intval', $tableIds),
            static fn (int $id): bool => $id > 0,
        )));

        if ($cleanIds === []) {
            return [];
        }

        $pdo = $this->db->pdo();
        $placeholders = implode(', ', array_fill(0, count($cleanIds), '?'));
        $sessionSql = 'SELECT id, table_id, status, opened_at, closed_at FROM table_sessions '
            . 'WHERE table_id IN (' . $placeholders . ') '
            . 'AND (status = ? OR id IN ('
            . 'SELECT MAX(id) FROM table_sessions WHERE table_id IN (' . $placeholders . ') GROUP BY table_id'
            . ')) '
            . 'ORDER BY CASE WHEN status = ? THEN 0 ELSE 1 END ASC, id DESC';

        $stmt = $pdo->prepare($sessionSql);
        $pos = 1;
        foreach ($cleanIds as $tableId) {
            $stmt->bindValue($pos++, $tableId, PDO::PARAM_INT);
        }
        $stmt->bindValue($pos++, 'Aktif', PDO::PARAM_STR);
        foreach ($cleanIds as $tableId) {
            $stmt->bindValue($pos++, $tableId, PDO::PARAM_INT);
        }
        $stmt->bindValue($pos, 'Aktif', PDO::PARAM_STR);
        $stmt->execute();

        /** @var array<int, array<string, mixed>> $picked */
        $picked = [];
        /** @var array<int, int> $sessionIds */
        $sessionIds = [];

        foreach ($stmt->fetchAll() as $row) {
            $tableId = (int) ($row['table_id'] ?? 0);
            if ($tableId <= 0 || isset($picked[$tableId])) {
                continue;
            }
            $sessionId = (int) ($row['id'] ?? 0);
            $picked[$tableId] = [
                'id' => $sessionId,
                'table_id' => $tableId,
                'status' => (string) ($row['status'] ?? 'Selesai'),
                'opened_at' => Database::toIsoUtc(isset($row['opened_at']) ? (string) $row['opened_at'] : null),
                'closed_at' => isset($row['closed_at']) && $row['closed_at'] !== null
                    ? Database::toIsoUtc((string) $row['closed_at'])
                    : null,
                'order_count' => 0,
                'paid_order_count' => 0,
                'unpaid_order_count' => 0,
                'cancelled_order_count' => 0,
            ];
            if ($sessionId > 0) {
                $sessionIds[] = $sessionId;
            }
        }

        if ($sessionIds === []) {
            return $picked;
        }

        $counts = $this->fetchOrderCountsBySessionIds($pdo, $sessionIds);
        foreach ($picked as $tableId => $summary) {
            $sid = (int) $summary['id'];
            if (isset($counts[$sid])) {
                $picked[$tableId]['order_count'] = $counts[$sid]['order_count'];
                $picked[$tableId]['paid_order_count'] = $counts[$sid]['paid_order_count'];
                $picked[$tableId]['unpaid_order_count'] = $counts[$sid]['unpaid_order_count'];
                $picked[$tableId]['cancelled_order_count'] = $counts[$sid]['cancelled_order_count'];
            }
        }

        return $picked;
    }

    public function closeTableSessionAtomic(int $tableId): array
    {
        if ($tableId <= 0) {
            return ['ok' => false, 'status' => 404, 'error' => 'Meja tidak ditemukan.'];
        }

        $now = Database::nowUtcSql();

        return $this->db->transaction(function (PDO $pdo) use ($tableId, $now): array {
            // Urutan lock konsisten: dining_tables -> table_sessions -> orders.
            $tableStmt = $pdo->prepare(
                'SELECT ' . self::SELECT_FIELDS . ' FROM ' . self::TABLE . ' WHERE id = :id LIMIT 1 FOR UPDATE'
            );
            $tableStmt->bindValue(':id', $tableId, PDO::PARAM_INT);
            $tableStmt->execute();
            $tableRow = $tableStmt->fetch();

            if (!is_array($tableRow)) {
                return ['ok' => false, 'status' => 404, 'error' => 'Meja tidak ditemukan.'];
            }

            $sessionsStmt = $pdo->prepare(
                'SELECT id, table_id, status, opened_at, closed_at FROM table_sessions '
                . 'WHERE table_id = :table_id ORDER BY id DESC FOR UPDATE'
            );
            $sessionsStmt->bindValue(':table_id', $tableId, PDO::PARAM_INT);
            $sessionsStmt->execute();
            $sessionRows = $sessionsStmt->fetchAll();

            $activeSessionId = null;
            foreach ($sessionRows as $sessionRow) {
                if ((string) ($sessionRow['status'] ?? '') === 'Aktif') {
                    $activeSessionId = (int) ($sessionRow['id'] ?? 0);
                    break;
                }
            }

            if ($activeSessionId === null || $activeSessionId <= 0) {
                return ['ok' => false, 'status' => 409, 'error' => 'Tidak ada sesi aktif yang dapat ditutup pada meja ini.'];
            }

            $unpaidStmt = $pdo->prepare(
                'SELECT 1 FROM orders WHERE table_id = :table_id AND payment_status = :unpaid AND status <> :cancelled LIMIT 1 FOR UPDATE'
            );
            $unpaidStmt->bindValue(':table_id', $tableId, PDO::PARAM_INT);
            $unpaidStmt->bindValue(':unpaid', 'Belum', PDO::PARAM_STR);
            $unpaidStmt->bindValue(':cancelled', 'Dibatalkan', PDO::PARAM_STR);
            $unpaidStmt->execute();

            if ($unpaidStmt->fetchColumn() !== false) {
                return ['ok' => false, 'status' => 409, 'error' => 'Masih ada tagihan belum dibayar pada meja ini.'];
            }

            $closeStmt = $pdo->prepare(
                'UPDATE table_sessions SET status = :done, closed_at = :closed_at '
                . 'WHERE table_id = :table_id AND status = :active'
            );
            $closeStmt->bindValue(':done', 'Selesai', PDO::PARAM_STR);
            $closeStmt->bindValue(':closed_at', $now, PDO::PARAM_STR);
            $closeStmt->bindValue(':table_id', $tableId, PDO::PARAM_INT);
            $closeStmt->bindValue(':active', 'Aktif', PDO::PARAM_STR);
            $closeStmt->execute();

            $isActive = (bool) ($tableRow['is_active'] ?? false);
            $nextTableStatus = $isActive ? 'Tersedia' : 'Nonaktif';
            $updateTableStmt = $pdo->prepare(
                'UPDATE ' . self::TABLE . ' SET status = :status, updated_at = :updated_at WHERE id = :id'
            );
            $updateTableStmt->bindValue(':status', $nextTableStatus, PDO::PARAM_STR);
            $updateTableStmt->bindValue(':updated_at', $now, PDO::PARAM_STR);
            $updateTableStmt->bindValue(':id', $tableId, PDO::PARAM_INT);
            $updateTableStmt->execute();

            $tableRow['status'] = $nextTableStatus;
            $closedSummary = $this->buildSingleSessionSummary($pdo, $activeSessionId);

            return [
                'ok' => true,
                'status' => 200,
                'data' => $this->normalize($tableRow),
                'session' => $closedSummary,
            ];
        });
    }

    public function reopenTableSessionAtomic(int $tableId, ?int $sessionId = null): array
    {
        if ($tableId <= 0) {
            return ['ok' => false, 'status' => 404, 'error' => 'Meja tidak ditemukan.'];
        }

        $now = Database::nowUtcSql();

        return $this->db->transaction(function (PDO $pdo) use ($tableId, $sessionId, $now): array {
            // Urutan lock konsisten: dining_tables -> table_sessions -> orders.
            $tableStmt = $pdo->prepare(
                'SELECT ' . self::SELECT_FIELDS . ' FROM ' . self::TABLE . ' WHERE id = :id LIMIT 1 FOR UPDATE'
            );
            $tableStmt->bindValue(':id', $tableId, PDO::PARAM_INT);
            $tableStmt->execute();
            $tableRow = $tableStmt->fetch();

            if (!is_array($tableRow)) {
                return ['ok' => false, 'status' => 404, 'error' => 'Meja tidak ditemukan.'];
            }

            $sessionsStmt = $pdo->prepare(
                'SELECT id, table_id, status, opened_at, closed_at FROM table_sessions '
                . 'WHERE table_id = :table_id ORDER BY id DESC FOR UPDATE'
            );
            $sessionsStmt->bindValue(':table_id', $tableId, PDO::PARAM_INT);
            $sessionsStmt->execute();
            $sessionRows = $sessionsStmt->fetchAll();

            if (!(bool) ($tableRow['is_active'] ?? false) || (string) ($tableRow['status'] ?? '') === 'Nonaktif') {
                return [
                    'ok' => false,
                    'status' => 409,
                    'error' => 'Meja sedang nonaktif. Aktifkan meja terlebih dahulu sebelum membuka kembali sesi.',
                ];
            }

            // Cek sesi target bila session_id dikirim eksplisit.
            $targetRow = null;
            if ($sessionId !== null) {
                foreach ($sessionRows as $row) {
                    if ((int) ($row['id'] ?? 0) === $sessionId) {
                        $targetRow = $row;
                        break;
                    }
                }
                if ($targetRow === null) {
                    return ['ok' => false, 'status' => 404, 'error' => 'Sesi meja tidak ditemukan.'];
                }
                if ((string) ($targetRow['status'] ?? '') === 'Aktif') {
                    return ['ok' => false, 'status' => 409, 'error' => 'Sesi meja ini sudah dalam keadaan aktif.'];
                }
            }

            // Tolak bila sudah ada sesi aktif lain pada meja yang sama.
            foreach ($sessionRows as $row) {
                if ((string) ($row['status'] ?? '') === 'Aktif') {
                    return [
                        'ok' => false,
                        'status' => 409,
                        'error' => 'Meja ini sudah memiliki sesi aktif. Tutup sesi aktif terlebih dahulu sebelum membuka sesi lain.',
                    ];
                }
            }

            // Tanpa session_id eksplisit: ambil sesi tertutup ('Selesai') terbaru pada meja ini.
            if ($targetRow === null) {
                foreach ($sessionRows as $row) {
                    if ((string) ($row['status'] ?? '') === 'Selesai') {
                        $targetRow = $row;
                        break;
                    }
                }
            }

            if ($targetRow === null) {
                return [
                    'ok' => false,
                    'status' => 404,
                    'error' => 'Tidak ada sesi tertutup yang dapat dibuka kembali pada meja ini.',
                ];
            }

            $targetSessionId = (int) ($targetRow['id'] ?? 0);
            $reopenStmt = $pdo->prepare(
                'UPDATE table_sessions SET status = :active, closed_at = NULL '
                . 'WHERE id = :id AND table_id = :table_id AND status = :done'
            );
            $reopenStmt->bindValue(':active', 'Aktif', PDO::PARAM_STR);
            $reopenStmt->bindValue(':id', $targetSessionId, PDO::PARAM_INT);
            $reopenStmt->bindValue(':table_id', $tableId, PDO::PARAM_INT);
            $reopenStmt->bindValue(':done', 'Selesai', PDO::PARAM_STR);
            $reopenStmt->execute();

            if ($reopenStmt->rowCount() !== 1) {
                return [
                    'ok' => false,
                    'status' => 409,
                    'error' => 'Sesi meja sudah berubah oleh pengguna lain. Muat ulang daftar meja.',
                ];
            }

            $updateTableStmt = $pdo->prepare(
                'UPDATE ' . self::TABLE . ' SET status = :status, updated_at = :updated_at '
                . 'WHERE id = :id AND is_active = 1'
            );
            $updateTableStmt->bindValue(':status', 'Aktif', PDO::PARAM_STR);
            $updateTableStmt->bindValue(':updated_at', $now, PDO::PARAM_STR);
            $updateTableStmt->bindValue(':id', $tableId, PDO::PARAM_INT);
            $updateTableStmt->execute();

            $tableRow['status'] = 'Aktif';
            $reopenedSummary = $this->buildSingleSessionSummary($pdo, $targetSessionId);

            return [
                'ok' => true,
                'status' => 200,
                'data' => $this->normalize($tableRow),
                'session' => $reopenedSummary,
            ];
        });
    }

    /**
     * @param array<int, int> $sessionIds
     * @return array<int, array{order_count: int, paid_order_count: int, unpaid_order_count: int, cancelled_order_count: int}>
     */
    private function fetchOrderCountsBySessionIds(PDO $pdo, array $sessionIds): array
    {
        $cleanIds = array_values(array_unique(array_filter(
            array_map('intval', $sessionIds),
            static fn (int $id): bool => $id > 0,
        )));

        if ($cleanIds === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($cleanIds), '?'));
        $stmt = $pdo->prepare(
            'SELECT session_id, '
            . 'SUM(CASE WHEN status <> ? THEN 1 ELSE 0 END) AS order_count, '
            . 'SUM(CASE WHEN status <> ? AND payment_status = ? THEN 1 ELSE 0 END) AS paid_order_count, '
            . 'SUM(CASE WHEN status <> ? AND payment_status = ? THEN 1 ELSE 0 END) AS unpaid_order_count, '
            . 'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS cancelled_order_count '
            . 'FROM orders WHERE session_id IN (' . $placeholders . ') GROUP BY session_id'
        );

        $pos = 1;
        $stmt->bindValue($pos++, 'Dibatalkan', PDO::PARAM_STR);
        $stmt->bindValue($pos++, 'Dibatalkan', PDO::PARAM_STR);
        $stmt->bindValue($pos++, 'Lunas', PDO::PARAM_STR);
        $stmt->bindValue($pos++, 'Dibatalkan', PDO::PARAM_STR);
        $stmt->bindValue($pos++, 'Belum', PDO::PARAM_STR);
        $stmt->bindValue($pos++, 'Dibatalkan', PDO::PARAM_STR);
        foreach ($cleanIds as $sid) {
            $stmt->bindValue($pos++, $sid, PDO::PARAM_INT);
        }
        $stmt->execute();

        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $sid = (int) ($row['session_id'] ?? 0);
            if ($sid <= 0) {
                continue;
            }
            $out[$sid] = [
                'order_count' => (int) ($row['order_count'] ?? 0),
                'paid_order_count' => (int) ($row['paid_order_count'] ?? 0),
                'unpaid_order_count' => (int) ($row['unpaid_order_count'] ?? 0),
                'cancelled_order_count' => (int) ($row['cancelled_order_count'] ?? 0),
            ];
        }

        return $out;
    }

    /** @return array<string, mixed>|null */
    private function buildSingleSessionSummary(PDO $pdo, int $sessionId): ?array
    {
        if ($sessionId <= 0) {
            return null;
        }

        $stmt = $pdo->prepare(
            'SELECT id, table_id, status, opened_at, closed_at FROM table_sessions WHERE id = :id LIMIT 1'
        );
        $stmt->bindValue(':id', $sessionId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        if (!is_array($row)) {
            return null;
        }

        $counts = $this->fetchOrderCountsBySessionIds($pdo, [$sessionId]);
        $c = $counts[$sessionId] ?? [
            'order_count' => 0,
            'paid_order_count' => 0,
            'unpaid_order_count' => 0,
            'cancelled_order_count' => 0,
        ];

        return [
            'id' => (int) ($row['id'] ?? 0),
            'table_id' => (int) ($row['table_id'] ?? 0),
            'status' => (string) ($row['status'] ?? 'Selesai'),
            'opened_at' => Database::toIsoUtc(isset($row['opened_at']) ? (string) $row['opened_at'] : null),
            'closed_at' => isset($row['closed_at']) && $row['closed_at'] !== null
                ? Database::toIsoUtc((string) $row['closed_at'])
                : null,
            'order_count' => $c['order_count'],
            'paid_order_count' => $c['paid_order_count'],
            'unpaid_order_count' => $c['unpaid_order_count'],
            'cancelled_order_count' => $c['cancelled_order_count'],
        ];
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
