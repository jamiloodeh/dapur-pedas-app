<?php

declare(strict_types=1);

/**
 * Pengujian UNIT/LOGIKA IN-MEMORY (BUKAN pengujian end-to-end Supabase).
 * Memverifikasi logika alur:
 *   OrderService -> KitchenService -> CashierService -> ReportService
 *   + deduplikasi notifikasi berbasis event_key unik.
 *
 * Jalankan pada mesin lokal yang memiliki PHP 8.x:
 *   php tests/flow_unit_test.php
 */

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Helpers\OrderRateLimiter;
use App\Models\User;
use App\Repositories\Contracts\CatalogRepositoryInterface;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\Contracts\PaymentRepositoryInterface;
use App\Repositories\Contracts\SettingsRepositoryInterface;
use App\Repositories\Contracts\TableRepositoryInterface;
use App\Repositories\Contracts\TableSessionRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\CashierService;
use App\Services\KitchenService;
use App\Services\OrderService;
use App\Services\ReportService;

final class TestCatalogRepo implements CatalogRepositoryInterface
{
    public function listCategories(bool $onlyActive = false): array
    {
        return [['id' => 1, 'name' => 'Mi', 'is_active' => true, 'sort_order' => 1], ['id' => 2, 'name' => 'Minuman', 'is_active' => true, 'sort_order' => 2]];
    }
    public function findCategoryById(int $id): ?array { return null; }
    public function createCategory(array $data): array { return []; }
    public function updateCategory(int $id, array $data): array { return []; }
    public function deleteCategory(int $id): void {}
    public function isCategoryUsedByMenu(int $categoryId): bool
    {
        foreach ($this->listMenus(false) as $m) {
            if ($m['category_id'] === $categoryId) return true;
        }
        return false;
    }
    public function listMenus(bool $onlyActive = false): array
    {
        $all = [
            ['id' => 1, 'category_id' => 1, 'name' => 'Mi Pedas Original', 'description' => 'Mi kenyal', 'price_int' => 14000, 'image_path' => null, 'is_active' => true, 'is_sold_out' => false],
            ['id' => 2, 'category_id' => 2, 'name' => 'Es Teh', 'description' => 'Teh dingin', 'price_int' => 5000, 'image_path' => null, 'is_active' => false, 'is_sold_out' => false],
        ];
        return $onlyActive ? array_values(array_filter($all, static fn (array $m): bool => $m['is_active'])) : $all;
    }
    public function lockMenusByIds(array $menuIds): array
    {
        $wanted = array_map('intval', $menuIds);
        $out = [];
        foreach ($this->listMenus(false) as $m) {
            if (in_array((int) $m['id'], $wanted, true)) {
                $out[(int) $m['id']] = $m;
            }
        }
        return $out;
    }
    public function findMenuById(int $id): ?array
    {
        foreach ($this->listMenus(false) as $m) {
            if ((int) $m['id'] === $id) return $m;
        }
        return null;
    }
    public function createMenu(array $data): array { return []; }
    public function updateMenu(int $id, array $data): array { return []; }
    public function updateMenuSoldOut(int $id, bool $isSoldOut, ?int $changedByUserId, bool $requireActive = false): ?array
    {
        $menu = $this->findMenuById($id);
        if ($menu === null) return null;
        if ($requireActive && !($menu['is_active'] ?? false)) return null;
        $menu['is_sold_out'] = $isSoldOut;
        return $menu;
    }
    public function listLatestMenuAvailabilityLogs(array $menuIds = []): array { return []; }
    public function deleteMenu(int $id): void {}
    public function listSpiceLevels(bool $onlyActive = false): array
    {
        return [['id' => 1, 'name' => 'Sedang', 'extra_price_int' => 0, 'is_active' => true], ['id' => 2, 'name' => 'Ekstra pedas', 'extra_price_int' => 2000, 'is_active' => true]];
    }
    public function findSpiceLevelById(int $id): ?array
    {
        foreach ($this->listSpiceLevels(false) as $s) {
            if ($s['id'] === $id) return $s;
        }
        return null;
    }
    public function createSpiceLevel(array $data): array { return []; }
    public function updateSpiceLevel(int $id, array $data): array { return []; }
    public function listAddons(bool $onlyActive = false): array
    {
        return [['id' => 1, 'name' => 'Telur', 'price_int' => 5000, 'is_active' => true]];
    }
    public function findAddonById(int $id): ?array
    {
        foreach ($this->listAddons(false) as $a) {
            if ($a['id'] === $id) return $a;
        }
        return null;
    }
    public function createAddon(array $data): array { return []; }
    public function updateAddon(int $id, array $data): array { return []; }
    public function deleteAddon(int $id): void {}
}

final class TestTableRepo implements TableRepositoryInterface, TableSessionRepositoryInterface
{
    /** @var array<int, array<string, mixed>> */
    public array $tables = [
        1 => ['id' => 1, 'table_code' => 'M03', 'label' => 'Meja 03', 'qr_token' => 'tok-m03-valid', 'status' => 'Tersedia', 'is_active' => true],
        2 => ['id' => 2, 'table_code' => 'M04', 'label' => 'Meja 04', 'qr_token' => 'tok-m04-valid', 'status' => 'Tersedia', 'is_active' => true],
    ];
    public ?TestOrderRepo $orderRepo = null;
    public function listTables(bool $onlyActive = false): array { return array_values($this->tables); }
    public function findById(int $id): ?array { return $this->tables[$id] ?? null; }
    public function findByCode(string $tableCode): ?array { return null; }
    public function findByQrToken(string $qrToken): ?array
    {
        foreach ($this->tables as $t) {
            if ($t['qr_token'] === $qrToken) return $t;
        }
        return null;
    }
    public function create(array $data): array { return []; }
    public function update(int $id, array $data): array
    {
        $this->tables[$id] = array_merge($this->tables[$id], $data);
        return $this->tables[$id];
    }
    public function hasUnpaidOrders(int $tableId): bool { return false; }
    public function closeActiveSessions(int $tableId): void {}
    public function closeSessionIfComplete(int $sessionId, ?string $closedAtIsoUtc = null): bool
    {
        if ($this->orderRepo === null || $sessionId <= 0 || !isset($this->orderRepo->sessions[$sessionId])) {
            return false;
        }
        if (($this->orderRepo->sessions[$sessionId]['status'] ?? '') !== 'Aktif') {
            return false;
        }
        $tableId = (int) ($this->orderRepo->sessions[$sessionId]['table_id'] ?? 0);
        if ($tableId <= 0 || !isset($this->tables[$tableId])) {
            return false;
        }
        $sessionOrders = array_values(array_filter(
            $this->orderRepo->orders,
            static fn (array $o): bool => (int) ($o['session_id'] ?? 0) === $sessionId
        ));
        if ($sessionOrders === []) {
            return false;
        }
        foreach ($sessionOrders as $o) {
            $rowStatus = (string) ($o['status'] ?? '');
            if ($rowStatus === 'Dibatalkan') {
                continue;
            }
            if (($o['payment_status'] ?? 'Belum') !== 'Lunas' || $rowStatus !== 'Selesai') {
                return false;
            }
        }
        $this->orderRepo->sessions[$sessionId]['status'] = 'Selesai';
        $this->orderRepo->sessions[$sessionId]['closed_at'] = $closedAtIsoUtc ?? gmdate('c');
        if (($this->tables[$tableId]['status'] ?? '') !== 'Nonaktif') {
            $hasOtherActive = false;
            foreach ($this->orderRepo->sessions as $s) {
                if ((int) ($s['table_id'] ?? 0) === $tableId && ($s['status'] ?? '') === 'Aktif') {
                    $hasOtherActive = true;
                    break;
                }
            }
            if (!$hasOtherActive) {
                $this->tables[$tableId]['status'] = 'Tersedia';
            }
        }
        return true;
    }

    public function getSessionSummariesByTableIds(array $tableIds): array
    {
        $out = [];
        if ($this->orderRepo === null) {
            return $out;
        }
        foreach ($tableIds as $tid) {
            $tid = (int) $tid;
            $picked = null;
            foreach (array_reverse($this->orderRepo->sessions, true) as $s) {
                if ((int) ($s['table_id'] ?? 0) !== $tid) {
                    continue;
                }
                if (($s['status'] ?? '') === 'Aktif') {
                    $picked = $s;
                    break;
                }
                if ($picked === null) {
                    $picked = $s;
                }
            }
            if ($picked === null) {
                continue;
            }
            $sid = (int) $picked['id'];
            $orderCount = 0;
            $paidCount = 0;
            $unpaidCount = 0;
            $cancelledCount = 0;
            foreach ($this->orderRepo->orders as $o) {
                if ((int) ($o['session_id'] ?? 0) !== $sid) {
                    continue;
                }
                if (($o['status'] ?? '') === 'Dibatalkan') {
                    $cancelledCount++;
                    continue;
                }
                $orderCount++;
                if (($o['payment_status'] ?? 'Belum') === 'Lunas') {
                    $paidCount++;
                } else {
                    $unpaidCount++;
                }
            }
            $out[$tid] = array_merge($picked, [
                'order_count' => $orderCount,
                'paid_order_count' => $paidCount,
                'unpaid_order_count' => $unpaidCount,
                'cancelled_order_count' => $cancelledCount,
            ]);
        }
        return $out;
    }

    public function closeTableSessionAtomic(int $tableId): array
    {
        if (!isset($this->tables[$tableId])) {
            return ['ok' => false, 'status' => 404, 'error' => 'Meja tidak ditemukan.'];
        }
        if ($this->orderRepo === null) {
            return ['ok' => false, 'status' => 500, 'error' => 'Order repo belum terpasang.'];
        }
        $activeId = null;
        foreach (array_reverse($this->orderRepo->sessions, true) as $sid => $s) {
            if ((int) ($s['table_id'] ?? 0) === $tableId && ($s['status'] ?? '') === 'Aktif') {
                $activeId = (int) $sid;
                break;
            }
        }
        if ($activeId === null) {
            return ['ok' => false, 'status' => 409, 'error' => 'Tidak ada sesi aktif yang dapat ditutup pada meja ini.'];
        }
        foreach ($this->orderRepo->orders as $o) {
            if ((int) ($o['table_id'] ?? 0) === $tableId && ($o['status'] ?? '') !== 'Dibatalkan' && ($o['payment_status'] ?? 'Belum') !== 'Lunas') {
                return ['ok' => false, 'status' => 409, 'error' => 'Masih ada tagihan belum dibayar pada meja ini.'];
            }
        }
        foreach ($this->orderRepo->sessions as $sid => $s) {
            if ((int) ($s['table_id'] ?? 0) === $tableId && ($s['status'] ?? '') === 'Aktif') {
                $this->orderRepo->sessions[$sid]['status'] = 'Selesai';
                $this->orderRepo->sessions[$sid]['closed_at'] = gmdate('c');
            }
        }
        $this->tables[$tableId]['status'] = $this->tables[$tableId]['is_active'] ? 'Tersedia' : 'Nonaktif';
        $summaries = $this->getSessionSummariesByTableIds([$tableId]);
        return ['ok' => true, 'status' => 200, 'data' => $this->tables[$tableId], 'session' => $summaries[$tableId] ?? null];
    }

    public function reopenTableSessionAtomic(int $tableId, ?int $sessionId = null): array
    {
        if (!isset($this->tables[$tableId])) {
            return ['ok' => false, 'status' => 404, 'error' => 'Meja tidak ditemukan.'];
        }
        if ($this->orderRepo === null) {
            return ['ok' => false, 'status' => 500, 'error' => 'Order repo belum terpasang.'];
        }
        if (!($this->tables[$tableId]['is_active'] ?? false) || ($this->tables[$tableId]['status'] ?? '') === 'Nonaktif') {
            return ['ok' => false, 'status' => 409, 'error' => 'Meja sedang nonaktif.'];
        }
        $target = null;
        if ($sessionId !== null) {
            if (!isset($this->orderRepo->sessions[$sessionId]) || (int) ($this->orderRepo->sessions[$sessionId]['table_id'] ?? 0) !== $tableId) {
                return ['ok' => false, 'status' => 404, 'error' => 'Sesi meja tidak ditemukan.'];
            }
            $target = $this->orderRepo->sessions[$sessionId];
            if (($target['status'] ?? '') === 'Aktif') {
                return ['ok' => false, 'status' => 409, 'error' => 'Sesi meja ini sudah dalam keadaan aktif.'];
            }
        }
        foreach ($this->orderRepo->sessions as $s) {
            if ((int) ($s['table_id'] ?? 0) === $tableId && ($s['status'] ?? '') === 'Aktif') {
                return ['ok' => false, 'status' => 409, 'error' => 'Meja ini sudah memiliki sesi aktif.'];
            }
        }
        if ($target === null) {
            foreach (array_reverse($this->orderRepo->sessions, true) as $s) {
                if ((int) ($s['table_id'] ?? 0) === $tableId && ($s['status'] ?? '') === 'Selesai') {
                    $target = $s;
                    break;
                }
            }
        }
        if ($target === null) {
            return ['ok' => false, 'status' => 404, 'error' => 'Tidak ada sesi tertutup yang dapat dibuka kembali.'];
        }
        $tid = (int) $target['id'];
        $this->orderRepo->sessions[$tid]['status'] = 'Aktif';
        $this->orderRepo->sessions[$tid]['closed_at'] = null;
        $this->tables[$tableId]['status'] = 'Aktif';
        $summaries = $this->getSessionSummariesByTableIds([$tableId]);
        return ['ok' => true, 'status' => 200, 'data' => $this->tables[$tableId], 'session' => $summaries[$tableId] ?? null];
    }
}

final class TestOrderRepo implements OrderRepositoryInterface
{
    /** @var array<int, array<string, mixed>> */
    public array $sessions = [];
    /** @var array<int, array<string, mixed>> */
    public array $orders = [];
    /** @var array<int, array<string, mixed>> */
    public array $items = [];
    /** @var array<int, array<string, mixed>> */
    public array $addons = [];
    /** @var array<int, array<string, mixed>> */
    public array $logs = [];
    public bool $failNextAddon = false;
    private int $seq = 1;

    public function findActiveSessionByTableId(int $tableId): ?array
    {
        foreach ($this->sessions as $s) {
            if ($s['table_id'] === $tableId && $s['status'] === 'Aktif') return $s;
        }
        return null;
    }
    public function createTableSession(int $tableId): array
    {
        $id = $this->seq++;
        $row = ['id' => $id, 'table_id' => $tableId, 'status' => 'Aktif', 'opened_at' => gmdate('c'), 'closed_at' => null];
        $this->sessions[$id] = $row;
        return $row;
    }
    public function createOrder(array $orderData): array
    {
        $id = $this->seq++;
        $row = array_merge($orderData, ['id' => $id, 'created_at' => gmdate('c'), 'updated_at' => gmdate('c')]);
        $this->orders[$id] = $row;
        return $row;
    }
    public function createOrderItem(array $itemData): array
    {
        $id = $this->seq++;
        $row = array_merge($itemData, ['id' => $id]);
        $this->items[$id] = $row;
        return $row;
    }
    public function createOrderItemAddon(array $addonData): array
    {
        if ($this->failNextAddon) {
            $this->failNextAddon = false;
            throw new RuntimeException('Simulasi gagal menyimpan add-on');
        }
        $id = $this->seq++;
        $row = array_merge($addonData, ['id' => $id]);
        $this->addons[$id] = $row;
        return $row;
    }
    public function createStatusLog(array $logData): array
    {
        $id = $this->seq++;
        $row = array_merge($logData, ['id' => $id, 'created_at' => gmdate('c')]);
        $this->logs[$id] = $row;
        return $row;
    }
    public function findById(int $orderId): ?array { return $this->orders[$orderId] ?? null; }
    public function listByStatuses(array $statuses, int $limit = 100, string $sortOrder = 'asc'): array
    {
        return array_values(array_filter($this->orders, static fn (array $o): bool => in_array($o['status'], $statuses, true)));
    }
    public function listAllByStatuses(array $statuses): array
    {
        return $this->listByStatuses($statuses, PHP_INT_MAX, 'asc');
    }
    public function listByIds(array $orderIds): array
    {
        $out = [];
        foreach (array_unique($orderIds) as $id) {
            if (isset($this->orders[$id])) $out[] = $this->orders[$id];
        }
        return $out;
    }
    public function updateStatusIfCurrent(int $orderId, string $expectedCurrentStatus, string $nextStatus): ?array
    {
        if (!isset($this->orders[$orderId]) || $this->orders[$orderId]['status'] !== $expectedCurrentStatus) return null;
        $this->orders[$orderId]['status'] = $nextStatus;
        $this->orders[$orderId]['updated_at'] = gmdate('c');
        return $this->orders[$orderId];
    }
    public function listByPaymentStatus(string $paymentStatus, int $limit = 100, string $sortOrder = 'desc'): array
    {
        return array_values(array_filter($this->orders, static function (array $o) use ($paymentStatus): bool {
            if ($o['payment_status'] !== $paymentStatus) {
                return false;
            }
            return !($paymentStatus === 'Belum' && ($o['status'] ?? '') === 'Dibatalkan');
        }));
    }
    public function listAllByPaymentStatus(string $paymentStatus): array
    {
        return $this->listByPaymentStatus($paymentStatus, PHP_INT_MAX, 'asc');
    }
    public function markOrderPaidIfUnpaid(int $orderId): ?array
    {
        if (!isset($this->orders[$orderId]) || $this->orders[$orderId]['payment_status'] !== 'Belum' || ($this->orders[$orderId]['status'] ?? '') === 'Dibatalkan') return null;
        $this->orders[$orderId]['payment_status'] = 'Lunas';
        return $this->orders[$orderId];
    }
    public function listOrdersByTableSession(int $tableId, int $sessionId): array
    {
        return array_values(array_filter($this->orders, static fn (array $o): bool => $o['table_id'] === $tableId && $o['session_id'] === $sessionId));
    }
    public function listOrderItems(int $orderId): array
    {
        return array_values(array_filter($this->items, static fn (array $i): bool => $i['order_id'] === $orderId));
    }
    public function listOrderItemAddons(int $orderItemId): array
    {
        return array_values(array_filter($this->addons, static fn (array $a): bool => $a['order_item_id'] === $orderItemId));
    }
    public function transaction(callable $callback): mixed
    {
        $snapshotSessions = $this->sessions;
        $snapshotOrders = $this->orders;
        $snapshotItems = $this->items;
        $snapshotAddons = $this->addons;
        $snapshotLogs = $this->logs;
        $snapshotSeq = $this->seq;
        try {
            return $callback();
        } catch (\Throwable $e) {
            $this->sessions = $snapshotSessions;
            $this->orders = $snapshotOrders;
            $this->items = $snapshotItems;
            $this->addons = $snapshotAddons;
            $this->logs = $snapshotLogs;
            $this->seq = $snapshotSeq;
            throw $e;
        }
    }
    public function cancelOrderIfWaiting(int $orderId, string $reason, int $cancelledByUserId): ?array
    {
        if (
            !isset($this->orders[$orderId])
            || ($this->orders[$orderId]['status'] ?? '') !== 'Menunggu'
            || ($this->orders[$orderId]['payment_status'] ?? 'Belum') !== 'Belum'
        ) {
            return null;
        }
        $now = gmdate('c');
        $this->orders[$orderId]['status'] = 'Dibatalkan';
        $this->orders[$orderId]['cancelled_reason'] = $reason;
        $this->orders[$orderId]['cancelled_at'] = $now;
        $this->orders[$orderId]['cancelled_by_user_id'] = $cancelledByUserId;
        $this->orders[$orderId]['updated_at'] = $now;
        return $this->orders[$orderId];
    }
    public function listStatusLogs(int $orderId): array
    {
        return array_values(array_filter($this->logs, static fn (array $l): bool => $l['order_id'] === $orderId));
    }
}

final class TestPaymentRepo implements PaymentRepositoryInterface
{
    /** @var array<int, array<string, mixed>> */
    public array $payments = [];
    private int $seq = 1;
    public ?TestOrderRepo $orderRepo = null;
    public ?TestTableRepo $tableRepo = null;
    public function findByOrderId(int $orderId): ?array
    {
        foreach ($this->payments as $p) {
            if ($p['order_id'] === $orderId) return $p;
        }
        return null;
    }
    public function findById(int $paymentId): ?array { return $this->payments[$paymentId] ?? null; }
    public function create(array $paymentData): ?array
    {
        $orderId = (int) $paymentData['order_id'];
        if ($this->findByOrderId($orderId) !== null) return null;
        $id = $this->seq++;
        $row = array_merge($paymentData, ['id' => $id]);
        $this->payments[$id] = $row;
        if ($this->orderRepo !== null && isset($this->orderRepo->orders[$orderId])) {
            $this->orderRepo->orders[$orderId]['payment_status'] = 'Lunas';
        }
        return $row;
    }
    public function listPayments(int $limit = 100): array { return array_reverse(array_values($this->payments)); }
    public function listPaymentsInRange(string $startIsoUtc, string $endIsoUtc): array
    {
        $startTs = strtotime($startIsoUtc);
        $endTs = strtotime($endIsoUtc);
        return array_values(array_filter($this->payments, static function (array $p) use ($startTs, $endTs): bool {
            $ts = strtotime((string) ($p['confirmed_at'] ?? ''));
            return $ts !== false && $ts >= $startTs && $ts <= $endTs;
        }));
    }
}

final class TestNotificationRepo implements NotificationRepositoryInterface
{
    /** @var array<int, array<string, mixed>> */
    public array $rows = [];
    /** @var array<string, bool> */
    private array $eventKeys = [];
    private int $seq = 1;

    public function create(array $data): array
    {
        $id = $this->seq++;
        $row = array_merge($data, ['id' => $id, 'is_read' => false, 'created_at' => gmdate('c')]);
        $this->rows[$id] = $row;
        return $row;
    }
    public function createOnce(array $data): ?array
    {
        $key = (string) ($data['event_key'] ?? '');
        if ($key === '' || isset($this->eventKeys[$key])) return null;
        $this->eventKeys[$key] = true;
        return $this->create($data);
    }
    public function listByTableId(int $tableId): array
    {
        return array_values(array_filter($this->rows, static fn (array $r): bool => $r['table_id'] === $tableId));
    }
    public function listByRole(string $role, int $limit = 50): array
    {
        return array_values(array_filter($this->rows, static fn (array $r): bool => $r['target_role'] === $role));
    }
    public function countUnreadByRole(string $role): int
    {
        return count(array_filter($this->rows, static fn (array $r): bool => $r['target_role'] === $role && !$r['is_read']));
    }
    public function markReadForRole(int $id, string $role): bool
    {
        if (!isset($this->rows[$id]) || $this->rows[$id]['target_role'] !== $role) return false;
        $this->rows[$id]['is_read'] = true;
        return true;
    }
}

final class TestSettingsRepo implements SettingsRepositoryInterface
{
    public function getRestaurantSettings(): ?array
    {
        return ['id' => 1, 'name' => 'Dapur Pedas', 'address' => 'Jl. Uji', 'receipt_note' => 'Terima kasih', 'logo_path' => null];
    }
    public function updateRestaurantSettings(array $data): array { return $data; }
}

final class TestUserRepo implements UserRepositoryInterface
{
    public function findById(int $id): ?User
    {
        return match ($id) {
            1 => new User(1, 'Kasir Satu', 'kasir1', 'h', User::ROLE_KASIR, true),
            2 => new User(2, 'Admin Satu', 'admin1', 'h', User::ROLE_ADMIN, true),
            default => null,
        };
    }
    public function findByUsername(string $username): ?User { return null; }
}

function check(mixed $expected, mixed $actual, string $label): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "[FAIL] {$label}: expected " . var_export($expected, true) . ', got ' . var_export($actual, true) . "\n");
        exit(1);
    }
    echo "[PASS] {$label}\n";
}

$catalogRepo = new TestCatalogRepo();
$tableRepo = new TestTableRepo();
$orderRepo = new TestOrderRepo();
$paymentRepo = new TestPaymentRepo();
$notifRepo = new TestNotificationRepo();
$tableRepo->orderRepo = $orderRepo;
$paymentRepo->orderRepo = $orderRepo;
$paymentRepo->tableRepo = $tableRepo;

$orderSvc = new OrderService($catalogRepo, $tableRepo, $orderRepo, $notifRepo);
$kitchenSvc = new KitchenService($orderRepo, $tableRepo, $notifRepo);
$cashierSvc = new CashierService($orderRepo, $paymentRepo, $tableRepo, new TestSettingsRepo(), new TestUserRepo(), $notifRepo);
$reportSvc = new ReportService($orderRepo, $paymentRepo, $tableRepo, $notifRepo);

// 1. Pelanggan pesan lewat QR (harga klien dipalsukan = 1, harus diabaikan server).
$created = $orderSvc->createOrder('tok-m03-valid', [
    ['menu_id' => 1, 'qty' => 2, 'spice_level_id' => 2, 'addon_ids' => [1], 'unit_price_int' => 1, 'note' => 'Tanpa daun bawang'],
], 'Budi');
check(201, $created['status'], 'Pelanggan membuat pesanan valid');
// (14000 + 2000 + 5000) * 2 = 42000
check(42000, $created['data']['total_int'], 'Server menghitung ulang total pesanan (42000)');
$orderId = (int) $created['data']['id'];

// 2. Pesanan belum dibayar TIDAK boleh masuk pendapatan Dashboard/Laporan.
$dashBefore = $reportSvc->getDashboard();
check(0, $dashBefore['data']['kpi']['today_revenue_int'], 'Pendapatan 0 sebelum pembayaran Lunas');
check(0, $dashBefore['data']['kpi']['today_transactions'], 'Jumlah transaksi 0 sebelum pembayaran Lunas');
check(1, $dashBefore['data']['kpi']['active_orders'], 'Pesanan aktif terhitung 1');

// 3. Dapur memproses berurutan.
$skip = $kitchenSvc->advanceOrderStatus($orderId, 'Siap', 9, User::ROLE_DAPUR);
check(422, $skip['status'], 'Dapur tidak bisa melompati status');
check(200, $kitchenSvc->advanceOrderStatus($orderId, 'Diterima', 9, User::ROLE_DAPUR)['status'], 'Menunggu -> Diterima');
check(200, $kitchenSvc->advanceOrderStatus($orderId, 'Diproses', 9, User::ROLE_DAPUR)['status'], 'Diterima -> Diproses');
check(200, $kitchenSvc->advanceOrderStatus($orderId, 'Siap', 9, User::ROLE_DAPUR)['status'], 'Diproses -> Siap');
check(200, $kitchenSvc->advanceOrderStatus($orderId, 'Selesai', 9, User::ROLE_DAPUR)['status'], 'Siap -> Selesai');
$firstSessionId = (int) $orderRepo->orders[$orderId]['session_id'];
check('Aktif', $orderRepo->sessions[$firstSessionId]['status'], 'Sesi tetap Aktif setelah Selesai sebelum Lunas');
check('Aktif', $tableRepo->tables[1]['status'], 'Meja tetap Aktif setelah Selesai sebelum Lunas');

// 4. Kasir mengonfirmasi pembayaran Tunai.
$pay = $cashierSvc->confirmPayment($orderId, 'Tunai', 50000, 1, 'Kasir Satu', User::ROLE_KASIR);
check(201, $pay['status'], 'Pembayaran Tunai berhasil');
check(8000, $pay['data']['payment']['change_int'], 'Kembalian otomatis 8000');
check(true, $pay['session_closed'] ?? false, 'Pembayaran Tunai setelah Selesai memicu penutupan sesi otomatis');
check('Selesai', $orderRepo->sessions[$firstSessionId]['status'], 'Sesi otomatis berubah Selesai setelah Lunas & Selesai');
check('Tersedia', $tableRepo->tables[1]['status'], 'Meja otomatis kembali Tersedia setelah Lunas & Selesai');
check(409, $tableRepo->closeTableSessionAtomic(1)['status'], 'Penutupan manual sesi yang sudah tertutup otomatis ditolak 409');

// 5. Pembayaran ganda ditolak.
check(409, $cashierSvc->confirmPayment($orderId, 'QRIS', null, 2, 'Admin Satu', User::ROLE_ADMIN, true)['status'], 'Pembayaran ganda ditolak 409');

// 6. Konsistensi Dashboard & Laporan dengan data Kasir.
$txs = $cashierSvc->listTransactions(20);
$dashAfter = $reportSvc->getDashboard();
$dailyReport = $reportSvc->getSalesReport('daily');
check(1, count($txs['data']), 'Riwayat Kasir berisi 1 transaksi');
check(42000, $dashAfter['data']['kpi']['today_revenue_int'], 'Dashboard pendapatan sesuai Kasir (42000)');
check(1, $dashAfter['data']['kpi']['today_transactions'], 'Dashboard transaksi sesuai Kasir (1)');
check(42000, $dailyReport['data']['summary']['total_revenue_int'], 'Laporan harian pendapatan sesuai Kasir (42000)');
check(42000, $dailyReport['data']['payment_methods']['Tunai']['total_int'], 'Laporan metode Tunai benar (42000)');
check(2, $dailyReport['data']['top_menus'][0]['qty'], 'Laporan menu terlaris qty 2');
check(422, $reportSvc->getSalesReport('invalid')['status'], 'Periode laporan tidak valid ditolak 422');

// 7. Deduplikasi notifikasi berbasis event_key (simulasi panggilan bersamaan).
$raceKey = 'order:' . $orderId . ':created:role:Admin';
$dupTry1 = $notifRepo->createOnce([
    'target_role' => User::ROLE_ADMIN,
    'table_id' => 1,
    'order_id' => $orderId,
    'category' => 'Pesanan baru',
    'message' => 'Duplikat uji A',
    'event_key' => $raceKey,
]);
$dupTry2 = $notifRepo->createOnce([
    'target_role' => User::ROLE_ADMIN,
    'table_id' => 1,
    'order_id' => $orderId,
    'category' => 'Pesanan baru',
    'message' => 'Duplikat uji B',
    'event_key' => $raceKey,
]);
check(null, $dupTry1, 'event_key duplikat A ditolak idempoten');
check(null, $dupTry2, 'event_key duplikat B ditolak idempoten');
$matchingCount = count(array_filter($notifRepo->rows, static fn (array $r): bool => ($r['event_key'] ?? '') === $raceKey));
check(1, $matchingCount, 'Tepat 1 baris notifikasi tersimpan untuk event_key yang sama');

// 8. Uji kelengkapan laporan melebihi 200 transaksi (250 Lunas tambahan + 1 Belum lunas).
for ($i = 1; $i <= 250; $i++) {
    $oid = 1000 + $i;
    $orderRepo->orders[$oid] = [
        'id' => $oid,
        'order_no' => 'ORD-BULK-' . $i,
        'trx_no' => 'TRX-BULK-' . $i,
        'table_id' => 1,
        'session_id' => 1,
        'status' => 'Selesai',
        'payment_status' => 'Lunas',
        'total_int' => 1000,
        'created_at' => gmdate('c'),
        'updated_at' => gmdate('c'),
    ];
    $paymentRepo->create([
        'order_id' => $oid,
        'method' => 'QRIS',
        'total_int' => 1000,
        'cash_received_int' => null,
        'change_int' => null,
        'confirmed_by_user_id' => 1,
        'confirmed_at' => gmdate('c'),
    ]);
}
$orderRepo->orders[9999] = [
    'id' => 9999,
    'order_no' => 'ORD-UNPAID-SKIP',
    'trx_no' => 'TRX-UNPAID-SKIP',
    'table_id' => 1,
    'session_id' => 1,
    'status' => 'Siap',
    'payment_status' => 'Belum',
    'total_int' => 999000,
    'created_at' => gmdate('c'),
    'updated_at' => gmdate('c'),
];
$bulkReport = $reportSvc->getSalesReport('daily');
check(251, $bulkReport['data']['summary']['total_transactions'], 'Laporan menghitung seluruh 251 transaksi Lunas (>200)');
check(42000 + 250000, $bulkReport['data']['summary']['total_revenue_int'], 'Pendapatan 251 transaksi Lunas akurat dan mengecualikan belum lunas');

// 9. Uji penutupan sesi saat Lunas lebih dulu lalu dapur Selesai, filter session_id, dan meja Nonaktif.
$m04Order = $orderSvc->createOrder('tok-m04-valid', [
    ['menu_id' => 1, 'qty' => 1, 'spice_level_id' => 1, 'addon_ids' => [], 'note' => ''],
], 'Ani');
$m04OrderId = (int) $m04Order['data']['id'];
$m04SessionId = (int) $orderRepo->orders[$m04OrderId]['session_id'];
// Order berbeda di meja yang sama tetapi session_id berbeda (tidak boleh menghalangi penutupan sesi aktif).
$orderRepo->orders[8888] = [
    'id' => 8888, 'order_no' => 'ORD-OTHER-SESS', 'trx_no' => 'TRX-OTHER-SESS',
    'table_id' => 2, 'session_id' => 9999, 'status' => 'Diproses', 'payment_status' => 'Belum',
    'total_int' => 14000, 'created_at' => gmdate('c'), 'updated_at' => gmdate('c'),
];
check(201, $cashierSvc->confirmPayment($m04OrderId, 'QRIS', null, 1, 'Kasir Satu', User::ROLE_KASIR, true)['status'], 'M04 dibayar lebih dulu sebelum selesai');
check('Aktif', $orderRepo->sessions[$m04SessionId]['status'], 'Sesi M04 tetap Aktif saat masih Menunggu di dapur');
$kitchenSvc->advanceOrderStatus($m04OrderId, 'Diterima', 9, User::ROLE_DAPUR);
$kitchenSvc->advanceOrderStatus($m04OrderId, 'Diproses', 9, User::ROLE_DAPUR);
$kitchenSvc->advanceOrderStatus($m04OrderId, 'Siap', 9, User::ROLE_DAPUR);
$m04Done = $kitchenSvc->advanceOrderStatus($m04OrderId, 'Selesai', 9, User::ROLE_DAPUR);
check(true, $m04Done['session_closed'] ?? false, 'Selesai setelah Lunas memicu penutupan otomatis sesi M04');
check('Selesai', $orderRepo->sessions[$m04SessionId]['status'], 'Sesi M04 otomatis berubah Selesai setelah Lunas & Selesai');
check('Tersedia', $tableRepo->tables[2]['status'], 'Meja M04 otomatis kembali Tersedia setelah Lunas & Selesai');
check(409, $tableRepo->closeTableSessionAtomic(2)['status'], 'Penutupan manual sesi M04 yang sudah tertutup otomatis ditolak 409');

// Meja Nonaktif tidak boleh berubah status menjadi Tersedia.
$nonaktifSession = $orderRepo->createTableSession(2);
$nonaktifSessionId = (int) $nonaktifSession['id'];
$tableRepo->tables[2]['status'] = 'Nonaktif';
$orderRepo->orders[8889] = [
    'id' => 8889, 'order_no' => 'ORD-NONAKTIF', 'trx_no' => 'TRX-NONAKTIF',
    'table_id' => 2, 'session_id' => $nonaktifSessionId, 'status' => 'Selesai', 'payment_status' => 'Lunas',
    'total_int' => 14000, 'created_at' => gmdate('c'), 'updated_at' => gmdate('c'),
];
check(true, $tableRepo->closeSessionIfComplete($nonaktifSessionId), 'Sesi meja Nonaktif tetap ditutup saat semua pesanan selesai & lunas');
check('Nonaktif', $tableRepo->tables[2]['status'], 'Status meja Nonaktif tidak diubah menjadi Tersedia');

// 10. Uji atomisitas transaksi pembuatan pesanan (rollback saat simpan add-on gagal).
$ordersBeforeRollback = count($orderRepo->orders);
$itemsBeforeRollback = count($orderRepo->items);
$addonsBeforeRollback = count($orderRepo->addons);
$sessionsBeforeRollback = count($orderRepo->sessions);
$orderRepo->failNextAddon = true;
$rollbackCaught = false;
try {
    $orderSvc->createOrder('tok-m03-valid', [
        ['menu_id' => 1, 'qty' => 1, 'spice_level_id' => 1, 'addon_ids' => [1], 'note' => 'Rollback test'],
    ], 'Rollback User');
} catch (\Throwable $e) {
    $rollbackCaught = true;
}
check(true, $rollbackCaught, 'Exception add-on melempar error untuk memicu rollback');
check($ordersBeforeRollback, count($orderRepo->orders), 'Rollback mencegah baris order yatim');
check($itemsBeforeRollback, count($orderRepo->items), 'Rollback mencegah baris item yatim');
check($addonsBeforeRollback, count($orderRepo->addons), 'Rollback mencegah baris add-on yatim');
check($sessionsBeforeRollback, count($orderRepo->sessions), 'Rollback mencegah sesi meja yatim');

// 11. Uji pembatasan laju pesanan per meja (maks. 5 pesanan per menit, ke-6 balas 429).
$rateDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'resto_rate_test_' . bin2hex(random_bytes(4));
$rateLimiter = new OrderRateLimiter($rateDir, 5, 60);
$baseTs = 1700000000;
for ($i = 1; $i <= 5; $i++) {
    $res = $rateLimiter->consume(10, $baseTs + $i);
    check(true, $res['allowed'], "OrderRateLimiter mengizinkan pesanan ke-{$i} untuk meja 10");
}
$blocked = $rateLimiter->consume(10, $baseTs + 10);
check(false, $blocked['allowed'], 'OrderRateLimiter memblokir pesanan ke-6 untuk meja 10');
check(true, $blocked['retry_after'] >= 1, 'OrderRateLimiter mengembalikan retry_after >= 1');
$otherTable = $rateLimiter->consume(11, $baseTs + 10);
check(true, $otherTable['allowed'], 'OrderRateLimiter tidak memblokir meja lain (meja 11)');

$rateSvc = new OrderService($catalogRepo, $tableRepo, $orderRepo, $notifRepo, $rateLimiter);
for ($i = 1; $i <= 5; $i++) {
    $r = $rateSvc->createOrder('tok-m03-valid', [
        ['menu_id' => 1, 'qty' => 1, 'spice_level_id' => 1, 'addon_ids' => [], 'note' => ''],
    ], 'Tamu ' . $i);
    check(201, $r['status'], "OrderService mengizinkan pesanan ke-{$i} pada meja 1");
}
$r6 = $rateSvc->createOrder('tok-m03-valid', [
    ['menu_id' => 1, 'qty' => 1, 'spice_level_id' => 1, 'addon_ids' => [], 'note' => ''],
], 'Tamu 6');
check(429, $r6['status'], 'OrderService mengembalikan 429 pada pesanan ke-6 dalam 1 menit');
check(true, isset($r6['retry_after']) && (int) $r6['retry_after'] >= 1, 'OrderService menyertakan retry_after pada 429');

if (is_dir($rateDir)) {
    foreach (scandir($rateDir) ?: [] as $entry) {
        if ($entry !== '.' && $entry !== '..') {
            @unlink($rateDir . DIRECTORY_SEPARATOR . $entry);
        }
    }
    @rmdir($rateDir);
}

// 12. Uji pembatalan pesanan oleh Dapur selama status Menunggu.
$tableRepo->tables[2]['status'] = 'Tersedia';
$cancelOrderRes = $orderSvc->createOrder('tok-m04-valid', [
    ['menu_id' => 1, 'qty' => 1, 'spice_level_id' => 1, 'addon_ids' => [], 'note' => ''],
], 'Rina');
check(201, $cancelOrderRes['status'], 'Pesanan untuk uji pembatalan berhasil dibuat');
$cancelOrderId = (int) $cancelOrderRes['data']['id'];
$cancelSessionId = (int) $orderRepo->orders[$cancelOrderId]['session_id'];

$billsBeforeCancel = $cashierSvc->listBills('Belum');
$unpaidBeforeCancel = $reportSvc->getDashboard()['data']['kpi']['unpaid_orders'];

check(422, $kitchenSvc->cancelOrder($cancelOrderId, 'ab', 9, User::ROLE_DAPUR)['status'], 'Pembatalan dengan alasan terlalu pendek ditolak 422');
$cancelFirstRes = $kitchenSvc->cancelOrder($cancelOrderId, 'Bahan mi habis sementara', 9, User::ROLE_DAPUR);
check(200, $cancelFirstRes['status'], 'Pembatalan pesanan Menunggu berhasil 200');
check(true, $cancelFirstRes['session_closed'] ?? false, 'Pembatalan satu-satunya pesanan otomatis menutup sesi');
check('Dibatalkan', $orderRepo->orders[$cancelOrderId]['status'], 'Status order berubah menjadi Dibatalkan');
check('Bahan mi habis sementara', $orderRepo->orders[$cancelOrderId]['cancelled_reason'], 'Alasan pembatalan tersimpan');
check(409, $kitchenSvc->cancelOrder($cancelOrderId, 'Ulangi batal', 9, User::ROLE_DAPUR)['status'], 'Pembatalan ulang ditolak 409');
check(409, $kitchenSvc->advanceOrderStatus($cancelOrderId, 'Diterima', 9, User::ROLE_DAPUR)['status'], 'Pesanan Dibatalkan tidak bisa dilanjutkan ke Diterima');

$billsAfterCancel = $cashierSvc->listBills('Belum');
$unpaidAfterCancel = $reportSvc->getDashboard()['data']['kpi']['unpaid_orders'];
check(count($billsBeforeCancel['data']['bills']) - 1, count($billsAfterCancel['data']['bills']), 'Pesanan Dibatalkan tidak masuk daftar tagihan kasir');
check($unpaidBeforeCancel - 1, $unpaidAfterCancel, 'Pesanan Dibatalkan tidak dihitung sebagai unpaid_orders di dashboard');
check(409, $cashierSvc->confirmPayment($cancelOrderId, 'Tunai', 20000, 1, 'Kasir Satu', User::ROLE_KASIR)['status'], 'Kasir tidak bisa membayar pesanan Dibatalkan (409)');

$historyIds = array_map(static fn (array $o): int => (int) ($o['id'] ?? 0), $kitchenSvc->getHistory(50)['data']);
check(true, in_array($cancelOrderId, $historyIds, true), 'Pesanan Dibatalkan muncul di Riwayat dapur');
check('Selesai', $orderRepo->sessions[$cancelSessionId]['status'], 'Sesi otomatis berubah Selesai saat seluruh pesanan dibatalkan');
check('Tersedia', $tableRepo->tables[2]['status'], 'Meja otomatis kembali Tersedia saat seluruh pesanan dibatalkan');

// Pesanan yang sudah Diterima tidak boleh dibatalkan oleh Dapur.
$acceptedOrderRes = $orderSvc->createOrder('tok-m04-valid', [
    ['menu_id' => 1, 'qty' => 1, 'spice_level_id' => 1, 'addon_ids' => [], 'note' => ''],
], 'Dedi');
$acceptedOrderId = (int) $acceptedOrderRes['data']['id'];
check(200, $kitchenSvc->advanceOrderStatus($acceptedOrderId, 'Diterima', 9, User::ROLE_DAPUR)['status'], 'Pesanan berpindah ke Diterima');
check(409, $kitchenSvc->cancelOrder($acceptedOrderId, 'Sudah terlanjur dimasak', 9, User::ROLE_DAPUR)['status'], 'Pesanan berstatus Diterima ditolak dibatalkan 409');

// 13. Uji skenario lengkap Buka Kembali Sesi Meja 03 & pembedaan sesi lama vs sesi baru.
// Pastikan tidak ada order Belum Lunas pada M03 agar bisa ditutup manual (hapus dummy order 9999 yang dibuat di uji 8).
unset($orderRepo->orders[9999]);
$closeM03 = $tableRepo->closeTableSessionAtomic(1);
if ($closeM03['status'] === 409) {
    // Jika masih ada order belum bayar lain dari uji rate limit, lunasi semua order M03 khusus untuk skenario ini.
    foreach ($orderRepo->orders as $oid => $o) {
        if ((int) ($o['table_id'] ?? 0) === 1 && ($o['status'] ?? '') !== 'Dibatalkan' && ($o['payment_status'] ?? 'Belum') !== 'Lunas') {
            $orderRepo->orders[$oid]['payment_status'] = 'Lunas';
        }
    }
    $closeM03 = $tableRepo->closeTableSessionAtomic(1);
}
check(200, $closeM03['status'], 'Sesi M03 ditutup manual setelah seluruh pesanan lunas');
$closedSessionId = (int) ($closeM03['session']['id'] ?? 0);
check(true, $closedSessionId > 0, 'ID sesi tertutup M03 valid');
$paymentCountBeforeReopen = count($paymentRepo->payments);

// Reopen sesi yang sama.
$reopenOk = $tableRepo->reopenTableSessionAtomic(1, $closedSessionId);
check(200, $reopenOk['status'], 'Sesi tertutup M03 berhasil dibuka kembali');
check($closedSessionId, (int) ($reopenOk['session']['id'] ?? 0), 'ID sesi setelah dibuka kembali tetap sama');
check('Aktif', $orderRepo->sessions[$closedSessionId]['status'], 'Status sesi kembali Aktif');
check(null, $orderRepo->sessions[$closedSessionId]['closed_at'], 'closed_at dikosongkan saat dibuka kembali');
check('Aktif', $tableRepo->tables[1]['status'], 'Status meja M03 kembali Aktif');
check($paymentCountBeforeReopen, count($paymentRepo->payments), 'Data pembayaran sebelumnya tidak berubah saat reopen');

// Edge case: reopen sesi yang sudah Aktif -> 409; sesi tidak ada -> 404.
check(409, $tableRepo->reopenTableSessionAtomic(1, $closedSessionId)['status'], 'Membuka kembali sesi yang sudah aktif ditolak 409');
check(404, $tableRepo->reopenTableSessionAtomic(1, 999999)['status'], 'Membuka kembali sesi yang tidak ada ditolak 404');
check(404, $tableRepo->reopenTableSessionAtomic(999, $closedSessionId)['status'], 'Membuka kembali sesi pada meja tidak ada ditolak 404');

// Pelanggan lama scan QR dan tambah pesanan -> masuk ke sesi yang SAMA.
$extraOrder = $orderSvc->createOrder('tok-m03-valid', [
    ['menu_id' => 1, 'qty' => 1, 'spice_level_id' => 1, 'addon_ids' => [], 'note' => 'Pesanan tambahan'],
], 'Budi');
check(201, $extraOrder['status'], 'Pesanan tambahan pada sesi dibuka kembali berhasil');
$extraOrderId = (int) $extraOrder['data']['id'];
check($closedSessionId, (int) $orderRepo->orders[$extraOrderId]['session_id'], 'Pesanan tambahan terhubung ke ID sesi yang sama');

// Lunasi pesanan tambahan, tutup sesi secara manual, lalu pelanggan baru pesan -> buat SESI BARU.
$payExtra = $cashierSvc->confirmPayment($extraOrderId, 'Tunai', 20000, 1, 'Kasir Satu', User::ROLE_KASIR);
check(201, $payExtra['status'], 'Pesanan tambahan dilunasi');
check(false, $payExtra['session_closed'] ?? true, 'Sesi belum tertutup otomatis karena pesanan tambahan masih Menunggu di dapur');
check('Aktif', $orderRepo->sessions[$closedSessionId]['status'], 'Sesi tetap Aktif sampai pesanan tambahan Selesai atau ditutup manual');
check(200, $tableRepo->closeTableSessionAtomic(1)['status'], 'Sesi lama ditutup kembali setelah pelanggan lama selesai');
check('Selesai', $orderRepo->sessions[$closedSessionId]['status'], 'Sesi lama kembali berstatus Selesai');
check([], $orderSvc->getTableOrderStatus('tok-m03-valid')['data'], 'Scan QR setelah sesi ditutup tidak menampilkan pesanan pelanggan lama');

$newCustomerOrder = $orderSvc->createOrder('tok-m03-valid', [
    ['menu_id' => 1, 'qty' => 1, 'spice_level_id' => 1, 'addon_ids' => [], 'note' => 'Pelanggan baru'],
], 'Sari');
check(201, $newCustomerOrder['status'], 'Pelanggan baru berhasil membuat pesanan');
$newSessionId = (int) $orderRepo->orders[(int) $newCustomerOrder['data']['id']]['session_id'];
check(true, $newSessionId !== $closedSessionId, 'Pelanggan baru mendapatkan ID sesi BARU yang berbeda');
check('Selesai', $orderRepo->sessions[$closedSessionId]['status'], 'Sesi lama tetap Selesai dan utuh saat sesi baru berjalan');

// 14. Uji validasi, normalisasi, penyimpanan, dan tampilan Nama Customer.
$sampleItem = [['menu_id' => 1, 'qty' => 1, 'spice_level_id' => 1, 'addon_ids' => [], 'note' => '']];
check(422, $orderSvc->createOrder('tok-m03-valid', $sampleItem, '')['status'], 'customer_name kosong ditolak 422');
check(422, $orderSvc->createOrder('tok-m03-valid', $sampleItem, '    ')['status'], 'customer_name spasi saja ditolak 422');
check(422, $orderSvc->createOrder('tok-m03-valid', $sampleItem, null)['status'], 'customer_name null ditolak 422');
check(422, $orderSvc->createOrder('tok-m03-valid', $sampleItem, 123)['status'], 'customer_name angka non-string ditolak 422');
check(422, $orderSvc->createOrder('tok-m03-valid', $sampleItem, ['nama' => 'Budi'])['status'], 'customer_name array non-string ditolak 422');
check(422, $orderSvc->createOrder('tok-m03-valid', $sampleItem, "Budi\nSantoso")['status'], 'customer_name karakter kontrol ditolak 422');
check(422, $orderSvc->createOrder('tok-m03-valid', $sampleItem, str_repeat('A', 61))['status'], 'customer_name lebih dari 60 karakter ditolak 422');

$tableRepo->tables[2]['status'] = 'Tersedia';
$custOrder1 = $orderSvc->createOrder('tok-m04-valid', $sampleItem, '  Budi   Santoso  ');
check(201, $custOrder1['status'], 'customer_name valid dengan spasi berlebih diterima');
$custOrder1Id = (int) $custOrder1['data']['id'];
check('Budi Santoso', $custOrder1['data']['customer_name'], 'customer_name dinormalisasi di respons createOrder');
check('Budi Santoso', $orderRepo->orders[$custOrder1Id]['customer_name'], 'customer_name tersimpan pada record order');

// Pesanan kedua di sesi meja yang sama dengan customer berbeda tidak menimpa pesanan pertama.
$custOrder2 = $orderSvc->createOrder('tok-m04-valid', $sampleItem, 'Siti');
check(201, $custOrder2['status'], 'Pesanan kedua di sesi meja yang sama berhasil dibuat');
$custOrder2Id = (int) $custOrder2['data']['id'];
check((int) $orderRepo->orders[$custOrder1Id]['session_id'], (int) $orderRepo->orders[$custOrder2Id]['session_id'], 'Kedua pesanan berada pada session_id yang sama');
check('Budi Santoso', $orderRepo->orders[$custOrder1Id]['customer_name'], 'Nama customer pesanan pertama tetap Budi Santoso');
check('Siti', $orderRepo->orders[$custOrder2Id]['customer_name'], 'Nama customer pesanan kedua tersimpan sebagai Siti');

// Propagasi ke status pelanggan, antrean dapur, tagihan kasir, transaksi, dan struk.
$statusById = [];
foreach ($orderSvc->getTableOrderStatus('tok-m04-valid')['data'] as $st) {
    $statusById[(int) $st['id']] = $st;
}
check('Budi Santoso', $statusById[$custOrder1Id]['customer_name'] ?? null, 'getTableOrderStatus mengembalikan nama Budi Santoso');
check('Siti', $statusById[$custOrder2Id]['customer_name'] ?? null, 'getTableOrderStatus mengembalikan nama Siti');

$queueById = [];
foreach ($kitchenSvc->getQueue()['data']['orders'] as $qo) {
    $queueById[(int) $qo['id']] = $qo;
}
check('Budi Santoso', $queueById[$custOrder1Id]['customer_name'] ?? null, 'KitchenService::getQueue menampilkan Budi Santoso');
check('Siti', $queueById[$custOrder2Id]['customer_name'] ?? null, 'KitchenService::getQueue menampilkan Siti');

$billsById = [];
foreach ($cashierSvc->listBills('Belum')['data']['bills'] as $bo) {
    $billsById[(int) $bo['id']] = $bo;
}
check('Budi Santoso', $billsById[$custOrder1Id]['customer_name'] ?? null, 'CashierService::listBills menampilkan Budi Santoso');
check('Siti', $billsById[$custOrder2Id]['customer_name'] ?? null, 'CashierService::listBills menampilkan Siti');

check(201, $cashierSvc->confirmPayment($custOrder1Id, 'Tunai', 20000, 1, 'Kasir Satu', User::ROLE_KASIR)['status'], 'Pembayaran pesanan Budi Santoso berhasil');
$txByOrderId = [];
foreach ($cashierSvc->listTransactions(100)['data'] as $tx) {
    $txByOrderId[(int) ($tx['order']['id'] ?? 0)] = $tx;
}
check('Budi Santoso', $txByOrderId[$custOrder1Id]['order']['customer_name'] ?? null, 'CashierService::listTransactions menampilkan Budi Santoso');
check('Budi Santoso', $cashierSvc->getReceipt($custOrder1Id)['data']['order']['customer_name'] ?? null, 'CashierService::getReceipt menampilkan Budi Santoso');

// 15. Uji lengkap pemantauan Status Pesanan oleh Kasir (sinkron Dapur -> Kasir, pisah status bayar).
check(422, $cashierSvc->listOrders('tidak-valid')['status'], 'Filter status listOrders tidak valid ditolak 422');

$monItem = [['menu_id' => 1, 'qty' => 2, 'spice_level_id' => 1, 'addon_ids' => [], 'note' => 'Pedas sedang']];
$monCreated = $orderSvc->createOrder('tok-m03-valid', $monItem, 'Andi');
check(201, $monCreated['status'], 'Pesanan Andi berhasil dibuat untuk uji pemantauan Kasir');
$monId = (int) $monCreated['data']['id'];
$monOrderNo = (string) $monCreated['data']['order_no'];

// Cek muncul di antrean Dapur.
$monQueueIds = array_map(static fn (array $o): int => (int) ($o['id'] ?? 0), $kitchenSvc->getQueue()['data']['orders']);
check(true, in_array($monId, $monQueueIds, true), 'Pesanan Andi masuk ke antrean Dapur');

$findMonOrder = static function (array $list, int $targetId): ?array {
    $matches = array_values(array_filter($list, static fn (array $o): bool => (int) ($o['id'] ?? 0) === $targetId));
    check(1, count($matches), "Pesanan #{$targetId} tidak duplikat di listOrders Kasir");
    return $matches[0] ?? null;
};

// Cek muncul di Kasir sebagai Pesanan Baru & Belum Dibayar.
$monAll1 = $cashierSvc->listOrders('', 200);
check(200, $monAll1['status'], 'CashierService::listOrders mengembalikan 200');
$monRow1 = $findMonOrder($monAll1['data']['orders'], $monId);
check('Pesanan Baru', $monRow1['status_label'] ?? null, 'Status awal Andi di Kasir adalah Pesanan Baru');
check('Andi', $monRow1['customer_name'] ?? null, 'Nama customer Andi tampil di pemantauan Kasir');
check('Belum', $monRow1['payment_status'] ?? null, 'Status pembayaran awal Andi adalah Belum');
check(2, $monRow1['item_count'] ?? null, 'Jumlah item Andi terhitung 2');
check($monOrderNo, $monRow1['order_no'] ?? null, 'Nomor pesanan Andi konsisten');
check($monId, (int) ($monAll1['data']['orders'][0]['id'] ?? 0), 'Pesanan terbaru tampil paling atas');

// Dapur menerima -> tetap Pesanan Baru di Kasir, lalu Diproses -> Sedang Dimasak.
check(200, $kitchenSvc->advanceOrderStatus($monId, 'Diterima', 9, User::ROLE_DAPUR)['status'], 'Dapur menerima pesanan Andi');
$monBaruAfterAccept = $findMonOrder($cashierSvc->listOrders('baru', 200)['data']['orders'], $monId);
check('Pesanan Baru', $monBaruAfterAccept['status_label'] ?? null, 'Status Diterima tampil sebagai Pesanan Baru');
check('Diterima', $monBaruAfterAccept['status'] ?? null, 'Detail tahap Dapur Diterima tetap akurat');

check(200, $kitchenSvc->advanceOrderStatus($monId, 'Diproses', 9, User::ROLE_DAPUR)['status'], 'Dapur memproses pesanan Andi');
$monDimasak = $findMonOrder($cashierSvc->listOrders('dimasak', 200)['data']['orders'], $monId);
check('Sedang Dimasak', $monDimasak['status_label'] ?? null, 'Kasir melihat status Sedang Dimasak');

// Dapur selesai memasak -> Siap Diantar.
check(200, $kitchenSvc->advanceOrderStatus($monId, 'Siap', 9, User::ROLE_DAPUR)['status'], 'Dapur menandai pesanan Andi Siap');
$monSiap = $findMonOrder($cashierSvc->listOrders('siap', 200)['data']['orders'], $monId);
check('Siap Diantar', $monSiap['status_label'] ?? null, 'Kasir melihat status Siap Diantar');

// Dapur menandai diantar/selesai -> Sudah Diantar, namun Belum Dibayar tetap muncul di tagihan!
check(200, $kitchenSvc->advanceOrderStatus($monId, 'Selesai', 9, User::ROLE_DAPUR)['status'], 'Dapur menandai pesanan Andi Selesai');
$monDiantar = $findMonOrder($cashierSvc->listOrders('diantar', 200)['data']['orders'], $monId);
check('Sudah Diantar', $monDiantar['status_label'] ?? null, 'Kasir melihat status Sudah Diantar');
check('Belum', $monDiantar['payment_status'] ?? null, 'Sudah Diantar tidak otomatis dianggap Lunas');

$unpaidBillIds = array_map(static fn (array $o): int => (int) ($o['id'] ?? 0), $cashierSvc->listBills('Belum')['data']['bills']);
check(true, in_array($monId, $unpaidBillIds, true), 'Tagihan Andi tetap tampil di Belum Dibayar setelah diantar');

// Kasir mengonfirmasi pembayaran -> Lunas dengan ID pesanan sama & tanpa duplikasi.
check(201, $cashierSvc->confirmPayment($monId, 'QRIS', null, 1, 'Kasir Satu', User::ROLE_KASIR, true)['status'], 'Pembayaran Andi via QRIS berhasil');
$monPaid = $findMonOrder($cashierSvc->listOrders('diantar', 200)['data']['orders'], $monId);
check('Lunas', $monPaid['payment_status'] ?? null, 'Status pembayaran Andi berubah menjadi Lunas di pemantauan Kasir');
check($monOrderNo, $monPaid['order_no'] ?? null, 'ID/nomor pesanan Andi tetap sama setelah pembayaran');

// 16. Uji lengkap 10 skenario wajib penutupan otomatis sesi meja (sandbox repo bersih).
$acCatalog = new TestCatalogRepo();
$acTables = new TestTableRepo();
$acOrders = new TestOrderRepo();
$acPayments = new TestPaymentRepo();
$acNotifs = new TestNotificationRepo();
$acTables->orderRepo = $acOrders;
$acPayments->orderRepo = $acOrders;
$acPayments->tableRepo = $acTables;
$acOrderSvc = new OrderService($acCatalog, $acTables, $acOrders, $acNotifs);
$acKitchenSvc = new KitchenService($acOrders, $acTables, $acNotifs);
$acCashierSvc = new CashierService($acOrders, $acPayments, $acTables, new TestSettingsRepo(), new TestUserRepo(), $acNotifs);

$acItem = [['menu_id' => 1, 'qty' => 1, 'spice_level_id' => 1, 'addon_ids' => [], 'note' => '']];

// Skenario 1 & 2: Pesan -> Kasir bayar -> Dapur selesai berurutan (tertutup otomatis saat Selesai).
$s1 = $acOrderSvc->createOrder('tok-m03-valid', $acItem, 'Tamu 1');
$s1Id = (int) $s1['data']['id'];
$s1Sess = (int) $s1['data']['session_id'];
$s1Pay = $acCashierSvc->confirmPayment($s1Id, 'Tunai', 20000, 1, 'Kasir Satu', User::ROLE_KASIR);
check(false, $s1Pay['session_closed'] ?? true, 'AC-1: Bayar sebelum Selesai belum menutup sesi');
check('Aktif', $acOrders->sessions[$s1Sess]['status'], 'AC-1: Sesi tetap Aktif saat status masih Menunggu');
$acKitchenSvc->advanceOrderStatus($s1Id, 'Diterima', 9, User::ROLE_DAPUR);
$acKitchenSvc->advanceOrderStatus($s1Id, 'Diproses', 9, User::ROLE_DAPUR);
$s1Siap = $acKitchenSvc->advanceOrderStatus($s1Id, 'Siap', 9, User::ROLE_DAPUR);
check(false, $s1Siap['session_closed'] ?? true, 'AC-2: Status Siap walau Lunas belum menutup sesi');
$s1Done = $acKitchenSvc->advanceOrderStatus($s1Id, 'Selesai', 9, User::ROLE_DAPUR);
check(true, $s1Done['session_closed'] ?? false, 'AC-2: Selesai saat sudah Lunas otomatis menutup sesi');
check('Selesai', $acOrders->sessions[$s1Sess]['status'], 'AC-2: Status sesi berubah Selesai');
check('Tersedia', $acTables->tables[1]['status'], 'AC-2: Status meja kembali Tersedia');

// Skenario 3: Dapur Selesai lebih dulu -> Kasir bayar (tertutup otomatis saat bayar).
$s3 = $acOrderSvc->createOrder('tok-m03-valid', $acItem, 'Tamu 3');
$s3Id = (int) $s3['data']['id'];
$s3Sess = (int) $s3['data']['session_id'];
check(true, $s3Sess !== $s1Sess, 'AC-3: Sesi baru berbeda dari sesi sebelumnya');
$acKitchenSvc->advanceOrderStatus($s3Id, 'Diterima', 9, User::ROLE_DAPUR);
$acKitchenSvc->advanceOrderStatus($s3Id, 'Diproses', 9, User::ROLE_DAPUR);
$acKitchenSvc->advanceOrderStatus($s3Id, 'Siap', 9, User::ROLE_DAPUR);
$s3Done = $acKitchenSvc->advanceOrderStatus($s3Id, 'Selesai', 9, User::ROLE_DAPUR);
check(false, $s3Done['session_closed'] ?? true, 'AC-3: Selesai sebelum Lunas belum menutup sesi');
$s3Pay = $acCashierSvc->confirmPayment($s3Id, 'QRIS', null, 1, 'Kasir Satu', User::ROLE_KASIR, true);
check(true, $s3Pay['session_closed'] ?? false, 'AC-3: Konfirmasi bayar setelah Selesai otomatis menutup sesi');
check('Selesai', $acOrders->sessions[$s3Sess]['status'], 'AC-3: Status sesi berubah Selesai');
check('Tersedia', $acTables->tables[1]['status'], 'AC-3: Status meja kembali Tersedia');

// Skenario 4 & 6: Dua pesanan dalam satu sesi, waktu selesai berbeda.
$s4a = $acOrderSvc->createOrder('tok-m04-valid', $acItem, 'Tamu 4A');
$s4b = $acOrderSvc->createOrder('tok-m04-valid', $acItem, 'Tamu 4B');
$s4aId = (int) $s4a['data']['id'];
$s4bId = (int) $s4b['data']['id'];
$s4Sess = (int) $s4a['data']['session_id'];
check($s4Sess, (int) $s4b['data']['session_id'], 'AC-4: Kedua pesanan berada pada sesi yang sama');
$acKitchenSvc->advanceOrderStatus($s4aId, 'Diterima', 9, User::ROLE_DAPUR);
$acKitchenSvc->advanceOrderStatus($s4aId, 'Diproses', 9, User::ROLE_DAPUR);
$acKitchenSvc->advanceOrderStatus($s4aId, 'Siap', 9, User::ROLE_DAPUR);
$acKitchenSvc->advanceOrderStatus($s4aId, 'Selesai', 9, User::ROLE_DAPUR);
$s4aPay = $acCashierSvc->confirmPayment($s4aId, 'Tunai', 20000, 1, 'Kasir Satu', User::ROLE_KASIR);
check(false, $s4aPay['session_closed'] ?? true, 'AC-6: Pesanan A selesai & lunas tidak menutup sesi saat B masih Menunggu');
check('Aktif', $acOrders->sessions[$s4Sess]['status'], 'AC-6: Sesi tetap Aktif');
$acKitchenSvc->advanceOrderStatus($s4bId, 'Diterima', 9, User::ROLE_DAPUR);
$acKitchenSvc->advanceOrderStatus($s4bId, 'Diproses', 9, User::ROLE_DAPUR);
$acKitchenSvc->advanceOrderStatus($s4bId, 'Siap', 9, User::ROLE_DAPUR);
$s4bDone = $acKitchenSvc->advanceOrderStatus($s4bId, 'Selesai', 9, User::ROLE_DAPUR);
check(false, $s4bDone['session_closed'] ?? true, 'AC-4: B Selesai belum lunas tidak menutup sesi');
$s4bPay = $acCashierSvc->confirmPayment($s4bId, 'Tunai', 20000, 1, 'Kasir Satu', User::ROLE_KASIR);
check(true, $s4bPay['session_closed'] ?? false, 'AC-4: Sesi otomatis tertutup tepat saat pesanan terakhir Lunas & Selesai');
check('Selesai', $acOrders->sessions[$s4Sess]['status'], 'AC-4: Status sesi berubah Selesai');
check('Tersedia', $acTables->tables[2]['status'], 'AC-4: Meja kembali Tersedia');

// Skenario 5: Seluruh pesanan dalam satu sesi dibatalkan (2 pesanan -> tutup di pembatalan terakhir).
$s5a = $acOrderSvc->createOrder('tok-m04-valid', $acItem, 'Tamu 5A');
$s5b = $acOrderSvc->createOrder('tok-m04-valid', $acItem, 'Tamu 5B');
$s5aId = (int) $s5a['data']['id'];
$s5bId = (int) $s5b['data']['id'];
$s5Sess = (int) $s5a['data']['session_id'];
$c5a = $acKitchenSvc->cancelOrder($s5aId, 'Salah pilih menu', 9, User::ROLE_DAPUR);
check(false, $c5a['session_closed'] ?? true, 'AC-5: Batal pertama belum menutup sesi selama pesanan lain aktif');
check('Aktif', $acOrders->sessions[$s5Sess]['status'], 'AC-5: Sesi tetap Aktif');
$c5b = $acKitchenSvc->cancelOrder($s5bId, 'Pelanggan batal makan', 9, User::ROLE_DAPUR);
check(true, $c5b['session_closed'] ?? false, 'AC-5: Pembatalan terakhir otomatis menutup sesi');
check('Selesai', $acOrders->sessions[$s5Sess]['status'], 'AC-5: Status sesi berubah Selesai');
check('Tersedia', $acTables->tables[2]['status'], 'AC-5: Meja kembali Tersedia');

// Skenario 7 & 8: Validasi session_id lama (409 SESSION_CLOSED), isolasi notifikasi & riwayat tetap utuh.
$staleCreate = $acOrderSvc->createOrder('tok-m03-valid', $acItem, 'Tamu Lama', $s3Sess);
check(409, $staleCreate['status'], 'AC-7: Submit order dengan session_id lama/tertutup ditolak 409');
check('SESSION_CLOSED', $staleCreate['code'] ?? null, 'AC-7: Kode error SESSION_CLOSED dikembalikan server');
$closedStatus = $acOrderSvc->getTableOrderStatus('tok-m03-valid');
$closedNotifs = $acOrderSvc->getTableNotifications('tok-m03-valid');
check([], $closedStatus['data'], 'AC-7: Status meja tanpa sesi aktif kosong');
check(null, $closedStatus['active_session_id'], 'AC-7: active_session_id null setelah sesi tertutup');
check([], $closedNotifs['data'], 'AC-7: Notifikasi meja tanpa sesi aktif kosong');
check(null, $closedNotifs['active_session_id'], 'AC-7: active_session_id notifikasi null');

$newGuest = $acOrderSvc->createOrder('tok-m03-valid', $acItem, 'Pelanggan Baru');
$newGuestOrderId = (int) $newGuest['data']['id'];
$newGuestSess = (int) $newGuest['data']['session_id'];
check(true, $newGuestSess !== $s3Sess, 'AC-8: Pelanggan baru mendapat session_id baru');
$newGuestOrders = $acOrderSvc->getTableOrderStatus('tok-m03-valid')['data'];
check(1, count($newGuestOrders), 'AC-8: Pelanggan baru hanya melihat pesanan sesinya sendiri');
check($newGuestOrderId, (int) $newGuestOrders[0]['id'], 'AC-8: Pesanan yang tampil milik sesi baru');
$newGuestNotifs = $acOrderSvc->getTableNotifications('tok-m03-valid')['data'];
$leakedOldNotifs = array_filter($newGuestNotifs, static fn (array $n): bool => (int) ($n['order_id'] ?? 0) !== $newGuestOrderId);
check(0, count($leakedOldNotifs), 'AC-8: Tidak ada notifikasi sesi lama bocor ke sesi baru');
check(true, count($acCashierSvc->listTransactions(20)['data']) >= 4, 'AC-8: Riwayat transaksi Kasir sesi lama tetap utuh');

// Skenario 9: Idempotensi closeSessionIfComplete().
$closedAtBefore = $acOrders->sessions[$s3Sess]['closed_at'];
check(false, $acTables->closeSessionIfComplete($s3Sess, '2099-01-01T00:00:00Z'), 'AC-9: Panggilan kedua closeSessionIfComplete bersifat idempoten (false)');
check($closedAtBefore, $acOrders->sessions[$s3Sess]['closed_at'], 'AC-9: Timestamp closed_at sesi tidak berubah');

// Skenario 10: Simulasi logis dua aksi pelengkap hampir bersamaan pada dua pesanan di sesi sama.
// Pesanan A: sudah Lunas (menunggu Selesai). Pesanan B: sudah Selesai (menunggu Lunas).
// Aksi pertama (A -> Selesai) belum boleh menutup; aksi kedua (B -> Lunas) harus menutup tepat sekali.
$s10a = $acOrderSvc->createOrder('tok-m04-valid', $acItem, 'Konkuren A');
$s10b = $acOrderSvc->createOrder('tok-m04-valid', $acItem, 'Konkuren B');
$s10aId = (int) $s10a['data']['id'];
$s10bId = (int) $s10b['data']['id'];
$s10Sess = (int) $s10a['data']['session_id'];
$acCashierSvc->confirmPayment($s10aId, 'Tunai', 20000, 1, 'Kasir Satu', User::ROLE_KASIR);
$acKitchenSvc->advanceOrderStatus($s10bId, 'Diterima', 9, User::ROLE_DAPUR);
$acKitchenSvc->advanceOrderStatus($s10bId, 'Diproses', 9, User::ROLE_DAPUR);
$acKitchenSvc->advanceOrderStatus($s10bId, 'Siap', 9, User::ROLE_DAPUR);
$acKitchenSvc->advanceOrderStatus($s10bId, 'Selesai', 9, User::ROLE_DAPUR);
check('Aktif', $acOrders->sessions[$s10Sess]['status'], 'AC-10: Belum tertutup saat A belum Selesai dan B belum Lunas');
$acKitchenSvc->advanceOrderStatus($s10aId, 'Diterima', 9, User::ROLE_DAPUR);
$acKitchenSvc->advanceOrderStatus($s10aId, 'Diproses', 9, User::ROLE_DAPUR);
$acKitchenSvc->advanceOrderStatus($s10aId, 'Siap', 9, User::ROLE_DAPUR);
$r10a = $acKitchenSvc->advanceOrderStatus($s10aId, 'Selesai', 9, User::ROLE_DAPUR);
check(false, $r10a['session_closed'] ?? true, 'AC-10: A Selesai belum menutup karena B belum Lunas');
$r10b = $acCashierSvc->confirmPayment($s10bId, 'QRIS', null, 1, 'Kasir Satu', User::ROLE_KASIR, true);
check(true, $r10b['session_closed'] ?? false, 'AC-10: B Lunas menutup sesi tepat sekali');
check(false, $acTables->closeSessionIfComplete($s10Sess), 'AC-10: Evaluasi susulan tidak menutup ulang sesi');

echo "Seluruh pengujian unit/logika in-memory selesai dan lulus.\n";
echo "CATATAN: Uji in-memory BUKAN uji multi-proses MySQL 8.0+ PDO / end-to-end database nyata.\n";
echo "         Konkurensi nyata SELECT ... FOR UPDATE dan unique index event_key wajib diuji terhadap MySQL 8.0+ live.\n";
