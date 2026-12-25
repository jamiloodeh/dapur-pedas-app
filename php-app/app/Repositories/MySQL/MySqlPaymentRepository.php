<?php

declare(strict_types=1);

namespace App\Repositories\MySQL;

use App\Repositories\Contracts\PaymentRepositoryInterface;
use PDO;
use PDOException;
use RuntimeException;

/**
 * Implementasi MySQL PDO (InnoDB) untuk tabel payments.
 *
 * Pencegahan pembayaran ganda dijamin pada dua lapis di dalam transaksi InnoDB:
 *   1. Row-level lock `SELECT ... FROM orders WHERE id = :order_id FOR UPDATE`.
 *   2. Constraint database `UNIQUE KEY uq_payments_order_id (order_id)` (error 1062).
 * Insert pembayaran dan penguncian `orders.payment_status = 'Lunas'` dijalankan atomik.
 */
final class MySqlPaymentRepository implements PaymentRepositoryInterface
{
    private const TABLE = 'payments';
    private const SELECT_FIELDS = 'id, order_id, method, total_int, cash_received_int, change_int, confirmed_by_user_id, confirmed_at';

    /** @var array<int, string> */
    private const ALLOWED_METHODS = ['Tunai', 'QRIS', 'EDC'];

    private const PAGE_SIZE = 500;

    public function __construct(
        private readonly Database $db,
    ) {
    }

    public function findByOrderId(int $orderId): ?array
    {
        if ($orderId <= 0) {
            return null;
        }

        $stmt = $this->db->pdo()->prepare(
            'SELECT ' . self::SELECT_FIELDS . ' FROM ' . self::TABLE . ' WHERE order_id = :order_id LIMIT 1'
        );
        $stmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch();
        return is_array($row) ? $this->normalize($row) : null;
    }

    public function findById(int $paymentId): ?array
    {
        if ($paymentId <= 0) {
            return null;
        }

        $stmt = $this->db->pdo()->prepare(
            'SELECT ' . self::SELECT_FIELDS . ' FROM ' . self::TABLE . ' WHERE id = :id LIMIT 1'
        );
        $stmt->bindValue(':id', $paymentId, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch();
        return is_array($row) ? $this->normalize($row) : null;
    }

    public function create(array $paymentData): ?array
    {
        $orderId = (int) ($paymentData['order_id'] ?? 0);
        if ($orderId <= 0) {
            throw new RuntimeException('ID pesanan tidak valid.');
        }

        $method = (string) ($paymentData['method'] ?? '');
        if (!in_array($method, self::ALLOWED_METHODS, true)) {
            throw new RuntimeException('Metode pembayaran tidak didukung.');
        }

        $totalInt = (int) ($paymentData['total_int'] ?? 0);
        $cashReceivedInt = array_key_exists('cash_received_int', $paymentData) && $paymentData['cash_received_int'] !== null
            ? (int) $paymentData['cash_received_int']
            : null;
        $changeInt = array_key_exists('change_int', $paymentData) && $paymentData['change_int'] !== null
            ? (int) $paymentData['change_int']
            : null;
        $confirmedByUserId = (int) ($paymentData['confirmed_by_user_id'] ?? 0);
        $confirmedAtSql = isset($paymentData['confirmed_at']) && is_string($paymentData['confirmed_at'])
            ? Database::toUtcSql($paymentData['confirmed_at'])
            : Database::nowUtcSql();

        return $this->db->transaction(function (PDO $pdo) use (
            $orderId,
            $method,
            $totalInt,
            $cashReceivedInt,
            $changeInt,
            $confirmedByUserId,
            $confirmedAtSql
        ): ?array {
            // Kunci baris pesanan agar permintaan pembayaran paralel berjalan berurutan.
            $lockStmt = $pdo->prepare('SELECT id, table_id, payment_status FROM orders WHERE id = :order_id FOR UPDATE');
            $lockStmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
            $lockStmt->execute();
            $orderRow = $lockStmt->fetch();

            if (!is_array($orderRow)) {
                throw new RuntimeException('Pesanan tidak ditemukan.');
            }

            if ((string) ($orderRow['payment_status'] ?? 'Belum') === 'Lunas') {
                return null;
            }

            $tableId = (int) ($orderRow['table_id'] ?? 0);

            $insertStmt = $pdo->prepare(
                'INSERT INTO ' . self::TABLE
                . ' (order_id, method, total_int, cash_received_int, change_int, confirmed_by_user_id, confirmed_at) '
                . 'VALUES (:order_id, :method, :total_int, :cash_received_int, :change_int, :confirmed_by_user_id, :confirmed_at)'
            );
            $insertStmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
            $insertStmt->bindValue(':method', $method, PDO::PARAM_STR);
            $insertStmt->bindValue(':total_int', $totalInt, PDO::PARAM_INT);
            $insertStmt->bindValue(':cash_received_int', $cashReceivedInt, $cashReceivedInt === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $insertStmt->bindValue(':change_int', $changeInt, $changeInt === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $insertStmt->bindValue(':confirmed_by_user_id', $confirmedByUserId, PDO::PARAM_INT);
            $insertStmt->bindValue(':confirmed_at', $confirmedAtSql, PDO::PARAM_STR);

            try {
                $insertStmt->execute();
            } catch (PDOException $e) {
                // Pelanggaran UNIQUE(order_id) pada MySQL mengembalikan error 1062 / SQLSTATE 23000.
                if (Database::isDuplicateKeyException($e)) {
                    return null;
                }
                throw $e;
            }

            $paymentId = (int) $pdo->lastInsertId();

            // Kunci status pembayaran pesanan secara atomik di dalam transaksi yang sama.
            $updateOrderStmt = $pdo->prepare(
                'UPDATE orders SET payment_status = :paid, updated_at = :updated_at '
                . 'WHERE id = :order_id AND payment_status = :unpaid'
            );
            $updateOrderStmt->bindValue(':paid', 'Lunas', PDO::PARAM_STR);
            $updateOrderStmt->bindValue(':updated_at', $confirmedAtSql, PDO::PARAM_STR);
            $updateOrderStmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
            $updateOrderStmt->bindValue(':unpaid', 'Belum', PDO::PARAM_STR);
            $updateOrderStmt->execute();

            if ($updateOrderStmt->rowCount() !== 1) {
                throw new RuntimeException('Gagal mengunci status pembayaran pesanan.');
            }

            // Jika seluruh pesanan di meja ini sudah Lunas dan Selesai,
            // tutup sesi meja aktif dan ubah status meja menjadi Tersedia secara atomik.
            if ($tableId > 0) {
                $tableLockStmt = $pdo->prepare('SELECT id, status FROM dining_tables WHERE id = :table_id FOR UPDATE');
                $tableLockStmt->bindValue(':table_id', $tableId, PDO::PARAM_INT);
                $tableLockStmt->execute();
                $tableRow = $tableLockStmt->fetch();

                if (is_array($tableRow) && (string) ($tableRow['status'] ?? '') !== 'Nonaktif') {
                    $pendingStmt = $pdo->prepare(
                        'SELECT 1 FROM orders '
                        . 'WHERE table_id = :table_id AND (payment_status <> :paid OR status <> :finished) '
                        . 'LIMIT 1 FOR UPDATE'
                    );
                    $pendingStmt->bindValue(':table_id', $tableId, PDO::PARAM_INT);
                    $pendingStmt->bindValue(':paid', 'Lunas', PDO::PARAM_STR);
                    $pendingStmt->bindValue(':finished', 'Selesai', PDO::PARAM_STR);
                    $pendingStmt->execute();

                    if ($pendingStmt->fetchColumn() === false) {
                        $closeSessionStmt = $pdo->prepare(
                            'UPDATE table_sessions SET status = :session_done, closed_at = :closed_at '
                            . 'WHERE table_id = :table_id AND status = :session_active'
                        );
                        $closeSessionStmt->bindValue(':session_done', 'Selesai', PDO::PARAM_STR);
                        $closeSessionStmt->bindValue(':closed_at', $confirmedAtSql, PDO::PARAM_STR);
                        $closeSessionStmt->bindValue(':table_id', $tableId, PDO::PARAM_INT);
                        $closeSessionStmt->bindValue(':session_active', 'Aktif', PDO::PARAM_STR);
                        $closeSessionStmt->execute();

                        $freeTableStmt = $pdo->prepare(
                            'UPDATE dining_tables SET status = :available, updated_at = :updated_at '
                            . 'WHERE id = :table_id AND status <> :inactive'
                        );
                        $freeTableStmt->bindValue(':available', 'Tersedia', PDO::PARAM_STR);
                        $freeTableStmt->bindValue(':updated_at', $confirmedAtSql, PDO::PARAM_STR);
                        $freeTableStmt->bindValue(':table_id', $tableId, PDO::PARAM_INT);
                        $freeTableStmt->bindValue(':inactive', 'Nonaktif', PDO::PARAM_STR);
                        $freeTableStmt->execute();
                    }
                }
            }

            $readStmt = $pdo->prepare(
                'SELECT ' . self::SELECT_FIELDS . ' FROM ' . self::TABLE . ' WHERE id = :id LIMIT 1'
            );
            $readStmt->bindValue(':id', $paymentId, PDO::PARAM_INT);
            $readStmt->execute();
            $row = $readStmt->fetch();

            return is_array($row) ? $this->normalize($row) : null;
        });
    }

    public function listPayments(int $limit = 100): array
    {
        $safeLimit = max(1, min(200, $limit));
        $stmt = $this->db->pdo()->prepare(
            'SELECT ' . self::SELECT_FIELDS . ' FROM ' . self::TABLE
            . ' ORDER BY confirmed_at DESC, id DESC LIMIT :limit'
        );
        $stmt->bindValue(':limit', $safeLimit, PDO::PARAM_INT);
        $stmt->execute();

        return array_map([$this, 'normalize'], $stmt->fetchAll());
    }

    public function listPaymentsInRange(string $startIsoUtc, string $endIsoUtc): array
    {
        $startSql = Database::toUtcSql($startIsoUtc);
        $endSql = Database::toUtcSql($endIsoUtc);

        $results = [];
        $offset = 0;

        while (true) {
            $stmt = $this->db->pdo()->prepare(
                'SELECT ' . self::SELECT_FIELDS . ' FROM ' . self::TABLE
                . ' WHERE confirmed_at >= :start_at AND confirmed_at <= :end_at'
                . ' ORDER BY id ASC LIMIT :limit OFFSET :offset'
            );
            $stmt->bindValue(':start_at', $startSql, PDO::PARAM_STR);
            $stmt->bindValue(':end_at', $endSql, PDO::PARAM_STR);
            $stmt->bindValue(':limit', self::PAGE_SIZE, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();

            $batch = $stmt->fetchAll();
            foreach ($batch as $row) {
                $results[] = $this->normalize($row);
            }

            if (count($batch) < self::PAGE_SIZE) {
                break;
            }
            $offset += self::PAGE_SIZE;
        }

        return $results;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function normalize(array $row): array
    {
        return [
            'id' => (int) ($row['id'] ?? 0),
            'order_id' => (int) ($row['order_id'] ?? 0),
            'method' => (string) ($row['method'] ?? ''),
            'total_int' => (int) ($row['total_int'] ?? 0),
            'cash_received_int' => array_key_exists('cash_received_int', $row) && $row['cash_received_int'] !== null
                ? (int) $row['cash_received_int']
                : null,
            'change_int' => array_key_exists('change_int', $row) && $row['change_int'] !== null
                ? (int) $row['change_int']
                : null,
            'confirmed_by_user_id' => (int) ($row['confirmed_by_user_id'] ?? 0),
            'confirmed_at' => Database::toIsoUtc(isset($row['confirmed_at']) ? (string) $row['confirmed_at'] : null),
        ];
    }
}
