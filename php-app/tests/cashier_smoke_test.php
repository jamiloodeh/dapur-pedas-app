<?php

declare(strict_types=1);

/**
 * Pengujian mandiri logika Modul Kasir (tanpa koneksi database live).
 * Jalankan dari direktori php-app:
 *   php tests/cashier_smoke_test.php
 */

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Models\User;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\Contracts\PaymentRepositoryInterface;
use App\Repositories\Contracts\SettingsRepositoryInterface;
use App\Repositories\Contracts\TableRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\CashierService;

final class InMemoryOrderRepo implements OrderRepositoryInterface
{
    /** @var array<int, array<string, mixed>> */
    public array $orders = [
        1 => ['id' => 1, 'order_no' => 'ORD-TEST-001', 'trx_no' => 'TRX-TEST-001', 'table_id' => 1, 'session_id' => 1, 'status' => 'Siap', 'payment_status' => 'Belum', 'total_int' => 45000, 'created_at' => '2026-12-24T07:00:00Z', 'updated_at' => '2026-12-24T07:00:00Z'],
        2 => ['id' => 2, 'order_no' => 'ORD-TEST-002', 'trx_no' => 'TRX-TEST-002', 'table_id' => 2, 'session_id' => 2, 'status' => 'Siap', 'payment_status' => 'Belum', 'total_int' => 30000, 'created_at' => '2026-12-24T07:01:00Z', 'updated_at' => '2026-12-24T07:01:00Z'],
        3 => ['id' => 3, 'order_no' => 'ORD-TEST-003', 'trx_no' => 'TRX-TEST-003', 'table_id' => 1, 'session_id' => 1, 'status' => 'Selesai', 'payment_status' => 'Belum', 'total_int' => 22000, 'created_at' => '2026-12-24T07:02:00Z', 'updated_at' => '2026-12-24T07:02:00Z'],
        4 => ['id' => 4, 'order_no' => 'ORD-TEST-004', 'trx_no' => 'TRX-TEST-004', 'table_id' => 2, 'session_id' => 2, 'status' => 'Selesai', 'payment_status' => 'Belum', 'total_int' => 18000, 'created_at' => '2026-12-24T07:03:00Z', 'updated_at' => '2026-12-24T07:03:00Z'],
    ];
    public function findActiveSessionByTableId(int $tableId): ?array { return null; }
    public function createTableSession(int $tableId): array { return []; }
    public function createOrder(array $orderData): array { return []; }
    public function createOrderItem(array $itemData): array { return []; }
    public function createOrderItemAddon(array $addonData): array { return []; }
    public function createStatusLog(array $logData): array { return []; }
    public function findById(int $orderId): ?array { return $this->orders[$orderId] ?? null; }
    public function listByStatuses(array $statuses, int $limit = 100, string $sortOrder = 'asc'): array { return []; }
    public function listAllByStatuses(array $statuses): array { return []; }
    public function listByIds(array $orderIds): array { return []; }
    public function updateStatusIfCurrent(int $orderId, string $expectedCurrentStatus, string $nextStatus): ?array { return null; }
    public function listByPaymentStatus(string $paymentStatus, int $limit = 100, string $sortOrder = 'desc'): array
    {
        return array_values(array_filter($this->orders, static function (array $o) use ($paymentStatus): bool {
            if ($o['payment_status'] !== $paymentStatus) {
                return false;
            }
            return !($paymentStatus === 'Belum' && ($o['status'] ?? '') === 'Dibatalkan');
        }));
    }
    public function listAllByPaymentStatus(string $paymentStatus): array { return $this->listByPaymentStatus($paymentStatus); }
    public function markOrderPaidIfUnpaid(int $orderId): ?array
    {
        if (!isset($this->orders[$orderId]) || $this->orders[$orderId]['payment_status'] !== 'Belum' || ($this->orders[$orderId]['status'] ?? '') === 'Dibatalkan') {
            return null;
        }
        $this->orders[$orderId]['payment_status'] = 'Lunas';
        return $this->orders[$orderId];
    }
    public function listOrdersByTableSession(int $tableId, int $sessionId): array { return []; }
    public function listOrderItems(int $orderId): array
    {
        return [['id' => $orderId * 10, 'order_id' => $orderId, 'menu_id' => 1, 'menu_name_snapshot' => 'Menu Uji', 'spice_level_id' => null, 'spice_name_snapshot' => null, 'spice_extra_int' => 0, 'qty' => 1, 'unit_price_int' => $this->orders[$orderId]['total_int'], 'line_total_int' => $this->orders[$orderId]['total_int'], 'note' => '']];
    }
    public function listOrderItemAddons(int $orderItemId): array { return []; }
    public function transaction(callable $callback): mixed { return $callback(); }
    public function cancelOrderIfWaiting(int $orderId, string $reason, int $cancelledByUserId): ?array
    {
        if (!isset($this->orders[$orderId]) || ($this->orders[$orderId]['status'] ?? '') !== 'Menunggu' || ($this->orders[$orderId]['payment_status'] ?? 'Belum') !== 'Belum') {
            return null;
        }
        $this->orders[$orderId]['status'] = 'Dibatalkan';
        $this->orders[$orderId]['cancelled_reason'] = $reason;
        $this->orders[$orderId]['cancelled_at'] = gmdate('c');
        $this->orders[$orderId]['cancelled_by_user_id'] = $cancelledByUserId;
        return $this->orders[$orderId];
    }
    public function listStatusLogs(int $orderId): array { return []; }
}

final class InMemoryPaymentRepo implements PaymentRepositoryInterface
{
    /** @var array<int, array<string, mixed>> */
    public array $payments = [];
    public bool $simulateConflictOnce = false;
    private int $nextId = 1;

    public function findByOrderId(int $orderId): ?array
    {
        foreach ($this->payments as $p) {
            if ($p['order_id'] === $orderId) {
                return $p;
            }
        }
        return null;
    }
    public function findById(int $paymentId): ?array { return $this->payments[$paymentId] ?? null; }
    public function create(array $paymentData): ?array
    {
        if ($this->simulateConflictOnce) {
            $this->simulateConflictOnce = false;
            return null;
        }
        if ($this->findByOrderId((int) $paymentData['order_id']) !== null) {
            return null;
        }
        $id = $this->nextId++;
        $row = $paymentData;
        $row['id'] = $id;
        $this->payments[$id] = $row;
        return $row;
    }
    public function listPayments(int $limit = 100): array
    {
        return array_reverse(array_values($this->payments));
    }
    public function listPaymentsInRange(string $startIsoUtc, string $endIsoUtc): array
    {
        return array_values($this->payments);
    }
}

final class InMemoryTableRepo implements TableRepositoryInterface
{
    public function listTables(bool $onlyActive = false): array
    {
        return [
            ['id' => 1, 'table_code' => 'M01', 'label' => 'Meja 01', 'status' => 'Aktif', 'is_active' => true],
            ['id' => 2, 'table_code' => 'M02', 'label' => 'Meja 02', 'status' => 'Aktif', 'is_active' => true],
        ];
    }
    public function findById(int $id): ?array { return null; }
    public function findByCode(string $tableCode): ?array { return null; }
    public function findByQrToken(string $qrToken): ?array { return null; }
    public function create(array $data): array { return []; }
    public function update(int $id, array $data): array { return []; }
    public function hasUnpaidOrders(int $tableId): bool { return false; }
    public function closeActiveSessions(int $tableId): void {}
    public function closeSessionIfComplete(int $sessionId, ?string $closedAtIsoUtc = null): bool { return false; }
}

final class InMemorySettingsRepo implements SettingsRepositoryInterface
{
    public function getRestaurantSettings(): ?array
    {
        return ['id' => 1, 'name' => 'Resto Uji', 'address' => 'Jl. Uji No. 1', 'receipt_note' => 'Terima kasih', 'logo_path' => null];
    }
    public function updateRestaurantSettings(array $data): array { return $data; }
}

final class InMemoryUserRepo implements UserRepositoryInterface
{
    public function findById(int $id): ?User
    {
        return match ($id) {
            1 => new User(1, 'Kasir Uji', 'kasir', 'hash', User::ROLE_KASIR, true),
            2 => new User(2, 'Admin Uji', 'admin', 'hash', User::ROLE_ADMIN, true),
            default => null,
        };
    }
    public function findByUsername(string $username): ?User { return null; }
}

final class InMemoryNotificationRepo implements NotificationRepositoryInterface
{
    /** @var array<int, array<string, mixed>> */
    public array $items = [];
    /** @var array<string, bool> */
    private array $eventKeys = [];
    public function create(array $data): array { $this->items[] = $data; return $data; }
    public function createOnce(array $data): ?array
    {
        $eventKey = isset($data['event_key']) && is_string($data['event_key']) ? trim($data['event_key']) : '';
        if ($eventKey === '' || isset($this->eventKeys[$eventKey])) {
            return null;
        }
        $this->eventKeys[$eventKey] = true;
        return $this->create($data);
    }
    public function listByTableId(int $tableId): array { return []; }
    public function listByRole(string $role, int $limit = 50): array { return []; }
    public function countUnreadByRole(string $role): int { return 0; }
    public function markReadForRole(int $id, string $role): bool { return true; }
}

function assertEq(mixed $expected, mixed $actual, string $label): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "[FAIL] {$label}: expected " . var_export($expected, true) . ', got ' . var_export($actual, true) . "\n");
        exit(1);
    }
    echo "[PASS] {$label}\n";
}

$orderRepo = new InMemoryOrderRepo();
$paymentRepo = new InMemoryPaymentRepo();
$service = new CashierService(
    orders: $orderRepo,
    payments: $paymentRepo,
    tables: new InMemoryTableRepo(),
    settings: new InMemorySettingsRepo(),
    users: new InMemoryUserRepo(),
    notifications: new InMemoryNotificationRepo(),
);

// 1. Hak akses Dapur ditolak di lapisan service.
$r = $service->confirmPayment(1, 'Tunai', 50000, 3, 'Dapur Uji', User::ROLE_DAPUR, true);
assertEq(403, $r['status'], 'Dapur ditolak konfirmasi pembayaran');

// 2. Validasi Tunai kurang dari total dan desimal ditolak.
$r = $service->confirmPayment(1, 'Tunai', 40000, 1, 'Kasir Uji', User::ROLE_KASIR);
assertEq(422, $r['status'], 'Tunai kurang dari total ditolak');

$r = $service->confirmPayment(1, 'Tunai', 45000.5, 1, 'Kasir Uji', User::ROLE_KASIR);
assertEq(422, $r['status'], 'Tunai desimal ditolak');

$r = $service->confirmPayment(1, 'Tunai', '50.000', 1, 'Kasir Uji', User::ROLE_KASIR);
assertEq(422, $r['status'], 'Tunai string bertitik ditolak');

// 3. Pembayaran Tunai berhasil (kembalian otomatis).
$r = $service->confirmPayment(1, 'Tunai', 50000, 1, 'Kasir Uji', User::ROLE_KASIR);
assertEq(201, $r['status'], 'Tunai valid oleh Kasir berhasil');
assertEq(5000, $r['data']['payment']['change_int'], 'Kembalian otomatis benar (5000)');
assertEq('Lunas', $orderRepo->orders[1]['payment_status'], 'Status order terkunci Lunas');

// 4. Pencegahan pembayaran ganda (order sudah Lunas).
$r = $service->confirmPayment(1, 'Tunai', 50000, 2, 'Admin Uji', User::ROLE_ADMIN);
assertEq(409, $r['status'], 'Pembayaran ganda ditolak 409');

// 5. QRIS wajib verifikasi manual, lalu berhasil oleh Admin.
$r = $service->confirmPayment(2, 'QRIS', null, 2, 'Admin Uji', User::ROLE_ADMIN, false);
assertEq(422, $r['status'], 'QRIS tanpa verifikasi manual ditolak');

$r = $service->confirmPayment(2, 'QRIS', null, 2, 'Admin Uji', User::ROLE_ADMIN, true);
assertEq(201, $r['status'], 'QRIS terverifikasi oleh Admin berhasil');
assertEq(null, $r['data']['payment']['cash_received_int'], 'QRIS tanpa nominal tunai');

// 6. EDC wajib verifikasi manual, lalu berhasil oleh Kasir.
$r = $service->confirmPayment(3, 'EDC', null, 1, 'Kasir Uji', User::ROLE_KASIR, false);
assertEq(422, $r['status'], 'EDC tanpa verifikasi manual ditolak');

$r = $service->confirmPayment(3, 'EDC', null, 1, 'Kasir Uji', User::ROLE_KASIR, true);
assertEq(201, $r['status'], 'EDC terverifikasi oleh Kasir berhasil');

// 7. Simulasi race condition (dua pengguna mengonfirmasi bersamaan -> UNIQUE conflict).
$paymentRepo->simulateConflictOnce = true;
$r = $service->confirmPayment(4, 'Tunai', 20000, 2, 'Admin Uji', User::ROLE_ADMIN);
assertEq(409, $r['status'], 'Konflik pembayaran bersamaan ditolak 409');

// 8. Konsistensi data struk dan riwayat transaksi dari sumber yang sama.
$receipt = $service->getReceipt(1);
$history = $service->listTransactions(10);
assertEq(200, $receipt['status'], 'Struk order 1 tersedia');
assertEq(3, count($history['data']), 'Riwayat transaksi berisi tepat 3 pembayaran');
$matched = array_values(array_filter($history['data'], static fn (array $t): bool => $t['order']['id'] === 1));
assertEq($receipt['data']['payment']['id'], $matched[0]['payment']['id'], 'Struk & riwayat merujuk payment ID yang sama');
assertEq($receipt['data']['payment']['total_int'], $matched[0]['payment']['total_int'], 'Struk & riwayat memiliki total yang identik');

// 9. Pesanan berstatus Dibatalkan tidak masuk tagihan dan tidak bisa dibayar.
$orderRepo->orders[5] = [
    'id' => 5,
    'order_no' => 'ORD-TEST-CANCEL',
    'trx_no' => 'TRX-TEST-CANCEL',
    'table_id' => 1,
    'session_id' => 1,
    'status' => 'Dibatalkan',
    'payment_status' => 'Belum',
    'total_int' => 15000,
    'cancelled_reason' => 'Stok habis',
    'created_at' => '2026-12-24T07:04:00Z',
    'updated_at' => '2026-12-24T07:04:30Z',
];
$unpaidBills = $service->listBills('Belum');
$unpaidBillIds = array_map(static fn (array $b): int => (int) $b['id'], $unpaidBills['data']['bills']);
assertEq(false, in_array(5, $unpaidBillIds, true), 'Pesanan Dibatalkan dikecualikan dari daftar tagihan Belum Lunas');
assertEq(409, $service->confirmPayment(5, 'Tunai', 20000, 1, 'Kasir Uji', User::ROLE_KASIR)['status'], 'Pembayaran pesanan Dibatalkan ditolak 409');

echo "Semua pengujian logika Modul Kasir lulus.\n";
