<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\OrderRateLimiter;
use App\Helpers\Security;
use App\Models\User;
use App\Repositories\Contracts\CatalogRepositoryInterface;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\Contracts\TableRepositoryInterface;

final class OrderService
{
    private const MAX_ITEMS_PER_ORDER = 40;
    private const MAX_QTY_PER_ITEM = 99;
    private const MAX_NOTE_LENGTH = 250;
    private const MAX_CUSTOMER_NAME_LENGTH = 60;

    public function __construct(
        private readonly CatalogRepositoryInterface $catalog,
        private readonly TableRepositoryInterface $tables,
        private readonly OrderRepositoryInterface $orders,
        private readonly NotificationRepositoryInterface $notifications,
        private readonly ?OrderRateLimiter $rateLimiter = null,
    ) {
    }

    /** @return array{ok: bool, status: int, data?: array<string, mixed>, error?: string} */
    public function resolveTableByQrToken(string $qrToken): array
    {
        $cleanToken = trim($qrToken);
        if ($cleanToken === '' || mb_strlen($cleanToken, 'UTF-8') > 64) {
            return ['ok' => false, 'status' => 400, 'error' => 'Kode QR meja tidak valid.'];
        }

        $table = $this->tables->findByQrToken($cleanToken);
        if ($table === null || !(bool) ($table['is_active'] ?? false)) {
            return ['ok' => false, 'status' => 404, 'error' => 'Meja tidak ditemukan atau sedang nonaktif.'];
        }

        $tableId = (int) ($table['id'] ?? 0);
        $activeSession = $tableId > 0 ? $this->orders->findActiveSessionByTableId($tableId) : null;

        return [
            'ok' => true,
            'status' => 200,
            'data' => [
                'table_code' => $table['table_code'],
                'label' => $table['label'],
                'status' => $table['status'],
                'active_session_id' => $activeSession !== null ? (int) ($activeSession['id'] ?? 0) : null,
            ],
        ];
    }

    /** @return array<string, mixed> */
    public function getPublicCatalog(): array
    {
        $categories = $this->catalog->listCategories(true);
        $categoryMap = [];
        foreach ($categories as $cat) {
            $categoryMap[(int) $cat['id']] = (string) $cat['name'];
        }

        $menus = [];
        foreach ($this->catalog->listMenus(true) as $menu) {
            $catId = (int) $menu['category_id'];
            if (!isset($categoryMap[$catId])) {
                continue;
            }
            $isSoldOut = (bool) ($menu['is_sold_out'] ?? false);
            $menus[] = [
                'id' => $menu['id'],
                'category_id' => $catId,
                'category_name' => $categoryMap[$catId],
                'name' => $menu['name'],
                'description' => $menu['description'],
                'price_int' => $menu['price_int'],
                'image_path' => isset($menu['image_path']) && is_string($menu['image_path']) && Security::isSafeUrl($menu['image_path'])
                    ? $menu['image_path']
                    : null,
                'is_sold_out' => $isSoldOut,
                'is_available' => !$isSoldOut,
            ];
        }

        return [
            'categories' => $categories,
            'menus' => $menus,
            'spice_levels' => $this->catalog->listSpiceLevels(true),
            'addons' => $this->catalog->listAddons(true),
        ];
    }

    /**
     * Membuat pesanan baru dengan perhitungan ulang seluruh harga,
     * tambahan pedas, add-on, dan total sepenuhnya di sisi server.
     *
     * @param array<int, mixed> $rawItems
     * @return array{ok: bool, status: int, data?: array<string, mixed>, error?: string}
     */
    public function createOrder(string $qrToken, array $rawItems, mixed $rawCustomerName = null, mixed $rawExpectedSessionId = null): array
    {
        $cleanToken = trim($qrToken);
        if ($cleanToken === '' || mb_strlen($cleanToken, 'UTF-8') > 64) {
            return ['ok' => false, 'status' => 400, 'error' => 'Kode QR meja tidak valid.'];
        }

        $expectedSessionId = null;
        if ($rawExpectedSessionId !== null && $rawExpectedSessionId !== '') {
            if (is_int($rawExpectedSessionId)) {
                $expectedSessionId = $rawExpectedSessionId;
            } elseif (is_string($rawExpectedSessionId) && preg_match('/^\d+$/', trim($rawExpectedSessionId)) === 1) {
                $expectedSessionId = (int) trim($rawExpectedSessionId);
            } else {
                return ['ok' => false, 'status' => 422, 'error' => 'Identitas sesi meja tidak valid.'];
            }
            if ($expectedSessionId <= 0) {
                return ['ok' => false, 'status' => 422, 'error' => 'Identitas sesi meja tidak valid.'];
            }
        }

        if (!is_string($rawCustomerName)) {
            return ['ok' => false, 'status' => 422, 'error' => 'Nama customer wajib diisi.'];
        }
        if (preg_match('/\p{C}/u', $rawCustomerName) === 1) {
            return ['ok' => false, 'status' => 422, 'error' => 'Nama customer mengandung karakter tidak valid.'];
        }
        $customerName = trim((string) preg_replace('/\s+/u', ' ', $rawCustomerName));
        if ($customerName === '') {
            return ['ok' => false, 'status' => 422, 'error' => 'Nama customer wajib diisi.'];
        }
        if (mb_strlen($customerName, 'UTF-8') > self::MAX_CUSTOMER_NAME_LENGTH) {
            return ['ok' => false, 'status' => 422, 'error' => 'Nama customer maksimal ' . self::MAX_CUSTOMER_NAME_LENGTH . ' karakter.'];
        }

        $table = $this->tables->findByQrToken($cleanToken);
        if ($table === null || !(bool) ($table['is_active'] ?? false)) {
            return ['ok' => false, 'status' => 404, 'error' => 'Meja tidak ditemukan atau sedang nonaktif.'];
        }

        if ($rawItems === [] || count($rawItems) > self::MAX_ITEMS_PER_ORDER) {
            return ['ok' => false, 'status' => 422, 'error' => 'Keranjang pesanan kosong atau melebihi batas item.'];
        }

        // Validasi format item awal sebelum membuka transaksi database.
        $parsedItems = [];
        $requestedMenuIds = [];
        foreach ($rawItems as $raw) {
            if (!is_array($raw)) {
                return ['ok' => false, 'status' => 422, 'error' => 'Format item pesanan tidak valid.'];
            }

            $menuId = (int) ($raw['menu_id'] ?? 0);
            $qty = (int) ($raw['qty'] ?? 0);
            $note = trim((string) ($raw['note'] ?? ''));

            if ($menuId <= 0) {
                return ['ok' => false, 'status' => 422, 'error' => 'Ada item menu yang tidak valid.'];
            }
            if ($qty < 1 || $qty > self::MAX_QTY_PER_ITEM) {
                return ['ok' => false, 'status' => 422, 'error' => 'Jumlah pesanan tiap item harus antara 1–99.'];
            }
            if (mb_strlen($note, 'UTF-8') > self::MAX_NOTE_LENGTH) {
                return ['ok' => false, 'status' => 422, 'error' => 'Catatan item maksimal 250 karakter.'];
            }

            $requestedMenuIds[$menuId] = $menuId;
            $parsedItems[] = [
                'menu_id' => $menuId,
                'qty' => $qty,
                'note' => $note,
                'spice_level_id' => $raw['spice_level_id'] ?? null,
                'addon_ids' => isset($raw['addon_ids']) && is_array($raw['addon_ids']) ? $raw['addon_ids'] : [],
            ];
        }

        $tableId = (int) $table['id'];

        if ($this->rateLimiter !== null) {
            $limitState = $this->rateLimiter->consume($tableId);
            if (!$limitState['allowed']) {
                return [
                    'ok' => false,
                    'status' => 429,
                    'retry_after' => $limitState['retry_after'],
                    'error' => OrderRateLimiter::formatWaitMessage($limitState['retry_after']),
                ];
            }
        }

        // Seluruh pengecekan ketersediaan menu (FOR UPDATE), perhitungan harga, pembuatan sesi,
        // pesanan, item, add-on, status meja, log, dan notifikasi dijalankan dalam satu transaksi
        // database agar bebas race condition dan atomik (commit semua atau rollback/tanpa tulis).
        $txResult = $this->orders->transaction(function () use ($table, $tableId, $customerName, $parsedItems, $requestedMenuIds, $expectedSessionId): array {
            $categoriesById = [];
            foreach ($this->catalog->listCategories(true) as $cat) {
                $categoriesById[(int) $cat['id']] = $cat;
            }
            $lockedMenusById = $this->catalog->lockMenusByIds(array_values($requestedMenuIds));
            $spicesById = [];
            foreach ($this->catalog->listSpiceLevels(true) as $spice) {
                $spicesById[(int) $spice['id']] = $spice;
            }
            $addonsById = [];
            foreach ($this->catalog->listAddons(true) as $addon) {
                $addonsById[(int) $addon['id']] = $addon;
            }

            $soldOutNames = [];
            $inactiveNames = [];
            $unavailableMenus = [];
            $hasMissingMenu = false;

            foreach ($parsedItems as $item) {
                $menuId = (int) $item['menu_id'];
                if (!isset($lockedMenusById[$menuId])) {
                    $hasMissingMenu = true;
                    $unavailableMenus[] = ['menu_id' => $menuId, 'name' => null, 'reason' => 'missing'];
                    continue;
                }

                $menu = $lockedMenusById[$menuId];
                $menuName = trim((string) ($menu['name'] ?? 'Menu #' . $menuId));
                $catId = (int) $menu['category_id'];
                $isActive = (bool) ($menu['is_active'] ?? false) && isset($categoriesById[$catId]);
                $isSoldOut = (bool) ($menu['is_sold_out'] ?? false);

                if (!$isActive) {
                    $inactiveNames[$menuId] = $menuName;
                    $unavailableMenus[] = ['menu_id' => $menuId, 'name' => $menuName, 'reason' => 'inactive'];
                    continue;
                }

                if ($isSoldOut) {
                    $soldOutNames[$menuId] = $menuName;
                    $unavailableMenus[] = ['menu_id' => $menuId, 'name' => $menuName, 'reason' => 'sold_out'];
                }
            }

            if ($soldOutNames !== [] || $inactiveNames !== [] || $hasMissingMenu) {
                $parts = [];
                if ($soldOutNames !== []) {
                    $parts[] = implode(', ', array_values($soldOutNames)) . ' sedang habis';
                }
                if ($inactiveNames !== []) {
                    $parts[] = implode(', ', array_values($inactiveNames)) . ' sedang tidak tersedia';
                }
                if ($hasMissingMenu) {
                    $parts[] = 'ada menu yang tidak ditemukan';
                }

                return [
                    'ok' => false,
                    'status' => $hasMissingMenu && $soldOutNames === [] && $inactiveNames === [] ? 422 : 409,
                    'error' => 'Pesanan tidak dapat diproses. ' . implode('; ', $parts) . '. Silakan periksa kembali keranjang Anda.',
                    'unavailable_menus' => $unavailableMenus,
                ];
            }

            $computedItems = [];
            $orderTotal = 0;

            foreach ($parsedItems as $raw) {
                $menuId = (int) $raw['menu_id'];
                $qty = (int) $raw['qty'];
                $note = (string) $raw['note'];
                $menu = $lockedMenusById[$menuId];
                $catId = (int) $menu['category_id'];
                $isFood = strtolower((string) $categoriesById[$catId]['name']) !== 'minuman';

                $spiceLevelId = null;
                $spiceName = null;
                $spiceExtra = 0;
                if ($isFood && $raw['spice_level_id'] !== null && $raw['spice_level_id'] !== '') {
                    $candidateSpiceId = (int) $raw['spice_level_id'];
                    if (!isset($spicesById[$candidateSpiceId])) {
                        return ['ok' => false, 'status' => 422, 'error' => 'Level pedas tidak valid atau nonaktif.'];
                    }
                    $spiceLevelId = $candidateSpiceId;
                    $spiceName = (string) $spicesById[$candidateSpiceId]['name'];
                    $spiceExtra = (int) $spicesById[$candidateSpiceId]['extra_price_int'];
                }

                $selectedAddons = [];
                $addonTotal = 0;
                if ($isFood && $raw['addon_ids'] !== []) {
                    $uniqueIds = array_unique(array_map('intval', $raw['addon_ids']));
                    foreach ($uniqueIds as $addonId) {
                        if ($addonId <= 0 || !isset($addonsById[$addonId])) {
                            return ['ok' => false, 'status' => 422, 'error' => 'Add-on tidak valid atau nonaktif.'];
                        }
                        $addon = $addonsById[$addonId];
                        $addonPrice = (int) $addon['price_int'];
                        $selectedAddons[] = [
                            'addon_id' => $addonId,
                            'addon_name_snapshot' => (string) $addon['name'],
                            'addon_price_int' => $addonPrice,
                        ];
                        $addonTotal += $addonPrice;
                    }
                }

                $unitPrice = (int) $menu['price_int'] + $spiceExtra + $addonTotal;
                $lineTotal = $unitPrice * $qty;
                $orderTotal += $lineTotal;

                $computedItems[] = [
                    'menu_id' => $menuId,
                    'menu_name_snapshot' => (string) $menu['name'],
                    'spice_level_id' => $spiceLevelId,
                    'spice_name_snapshot' => $spiceName,
                    'spice_extra_int' => $spiceExtra,
                    'qty' => $qty,
                    'unit_price_int' => $unitPrice,
                    'line_total_int' => $lineTotal,
                    'note' => $note,
                    'addons' => $selectedAddons,
                ];
            }

            $session = $this->orders->findActiveSessionByTableId($tableId);
            $lockedTable = $this->tables->findById($tableId);
            if ($lockedTable === null || !(bool) ($lockedTable['is_active'] ?? false) || (string) ($lockedTable['status'] ?? '') === 'Nonaktif') {
                return ['ok' => false, 'status' => 404, 'error' => 'Meja tidak ditemukan atau sedang nonaktif.'];
            }

            if ($expectedSessionId !== null) {
                $activeId = $session !== null ? (int) ($session['id'] ?? 0) : 0;
                if ($activeId <= 0 || $activeId !== $expectedSessionId) {
                    return [
                        'ok' => false,
                        'status' => 409,
                        'code' => 'SESSION_CLOSED',
                        'error' => 'Sesi meja sebelumnya sudah berakhir. Halaman akan diperbarui agar Anda dapat memulai pesanan baru.',
                    ];
                }
            }

            if ($session === null) {
                $session = $this->orders->createTableSession($tableId);
            }
            $sessionId = (int) ($session['id'] ?? 0);

            $suffix = date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $orderNo = 'ORD-' . $suffix;
            $trxNo = 'TRX-' . $suffix;

            $order = $this->orders->createOrder([
                'order_no' => $orderNo,
                'trx_no' => $trxNo,
                'table_id' => $tableId,
                'session_id' => $sessionId,
                'customer_name' => $customerName,
                'status' => 'Menunggu',
                'payment_status' => 'Belum',
                'total_int' => $orderTotal,
            ]);

            $orderId = (int) $order['id'];
            $savedItems = [];

            foreach ($computedItems as $item) {
                $addons = $item['addons'];
                unset($item['addons']);
                $item['order_id'] = $orderId;
                $savedItem = $this->orders->createOrderItem($item);
                $itemId = (int) $savedItem['id'];

                $savedAddons = [];
                foreach ($addons as $addon) {
                    $addon['order_item_id'] = $itemId;
                    $savedAddons[] = $this->orders->createOrderItemAddon($addon);
                }
                $savedItem['addons'] = $savedAddons;
                $savedItems[] = $savedItem;
            }

            $this->tables->update($tableId, ['status' => 'Aktif']);

            $this->orders->createStatusLog([
                'order_id' => $orderId,
                'from_status' => null,
                'to_status' => 'Menunggu',
                'changed_by_user_id' => null,
                'note' => mb_substr('Pesanan dikirim oleh ' . $customerName . ' dari Meja ' . $table['table_code'], 0, 255, 'UTF-8'),
            ]);

            $this->notifications->createOnce([
                'target_role' => User::ROLE_DAPUR,
                'table_id' => $tableId,
                'order_id' => $orderId,
                'category' => 'Pesanan baru',
                'message' => mb_substr('Pesanan baru ' . $orderNo . ' (' . $customerName . '), meja ' . $table['table_code'], 0, 255, 'UTF-8'),
                'event_key' => 'order:' . $orderId . ':created:role:Dapur',
            ]);

            $this->notifications->createOnce([
                'target_role' => User::ROLE_KASIR,
                'table_id' => $tableId,
                'order_id' => $orderId,
                'category' => 'Tagihan',
                'message' => mb_substr('Tagihan baru ' . $orderNo . ' (' . $customerName . '), meja ' . $table['table_code'], 0, 255, 'UTF-8'),
                'event_key' => 'order:' . $orderId . ':created:role:Kasir',
            ]);

            $this->notifications->createOnce([
                'target_role' => User::ROLE_ADMIN,
                'table_id' => $tableId,
                'order_id' => $orderId,
                'category' => 'Pesanan baru',
                'message' => mb_substr('Pesanan baru ' . $orderNo . ' (' . $customerName . ') masuk dari meja ' . $table['table_code'], 0, 255, 'UTF-8'),
                'event_key' => 'order:' . $orderId . ':created:role:Admin',
            ]);

            $this->notifications->createOnce([
                'target_role' => null,
                'table_id' => $tableId,
                'order_id' => $orderId,
                'category' => 'Status pesanan',
                'message' => mb_substr('Pesanan ' . $orderNo . ' atas nama ' . $customerName . ' terkirim ke dapur', 0, 255, 'UTF-8'),
                'event_key' => 'order:' . $orderId . ':created:table:' . $tableId,
            ]);

            $order['table_code'] = $table['table_code'];
            $order['items'] = $savedItems;

            return [
                'ok' => true,
                'status' => 201,
                'data' => $order,
            ];
        });

        return $txResult;
    }

    /** @return array{ok: bool, status: int, data?: array<int, array<string, mixed>>, active_session_id?: int|null, session_status?: string|null, error?: string} */
    public function getTableOrderStatus(string $qrToken): array
    {
        $cleanToken = trim($qrToken);
        if ($cleanToken === '' || mb_strlen($cleanToken, 'UTF-8') > 64) {
            return ['ok' => false, 'status' => 400, 'error' => 'Kode QR meja tidak valid.'];
        }

        $table = $this->tables->findByQrToken($cleanToken);
        if ($table === null) {
            return ['ok' => false, 'status' => 404, 'error' => 'Meja tidak ditemukan.'];
        }

        $tableId = (int) $table['id'];
        $session = $this->orders->findActiveSessionByTableId($tableId);
        if ($session === null) {
            return [
                'ok' => true,
                'status' => 200,
                'active_session_id' => null,
                'session_status' => null,
                'data' => [],
            ];
        }

        $sessionId = (int) $session['id'];
        $orders = $this->orders->listOrdersByTableSession($tableId, $sessionId);
        $hydrated = [];
        foreach ($orders as $order) {
            $orderId = (int) $order['id'];
            $items = $this->orders->listOrderItems($orderId);
            foreach ($items as &$item) {
                $item['addons'] = $this->orders->listOrderItemAddons((int) $item['id']);
            }
            unset($item);
            $order['table_code'] = $table['table_code'];
            $order['items'] = $items;
            $order['logs'] = $this->orders->listStatusLogs($orderId);
            $hydrated[] = $order;
        }

        return [
            'ok' => true,
            'status' => 200,
            'active_session_id' => $sessionId,
            'session_status' => (string) ($session['status'] ?? 'Aktif'),
            'data' => $hydrated,
        ];
    }

    /** @return array{ok: bool, status: int, data?: array<int, array<string, mixed>>, active_session_id?: int|null, session_status?: string|null, error?: string} */
    public function getTableNotifications(string $qrToken): array
    {
        $cleanToken = trim($qrToken);
        if ($cleanToken === '' || mb_strlen($cleanToken, 'UTF-8') > 64) {
            return ['ok' => false, 'status' => 400, 'error' => 'Kode QR meja tidak valid.'];
        }

        $table = $this->tables->findByQrToken($cleanToken);
        if ($table === null) {
            return ['ok' => false, 'status' => 404, 'error' => 'Meja tidak ditemukan.'];
        }

        $tableId = (int) $table['id'];
        $session = $this->orders->findActiveSessionByTableId($tableId);
        if ($session === null) {
            return [
                'ok' => true,
                'status' => 200,
                'active_session_id' => null,
                'session_status' => null,
                'data' => [],
            ];
        }

        $sessionId = (int) $session['id'];
        $sessionOrderIds = [];
        foreach ($this->orders->listOrdersByTableSession($tableId, $sessionId) as $order) {
            $oid = (int) ($order['id'] ?? 0);
            if ($oid > 0) {
                $sessionOrderIds[$oid] = true;
            }
        }

        if ($sessionOrderIds === []) {
            return [
                'ok' => true,
                'status' => 200,
                'active_session_id' => $sessionId,
                'session_status' => (string) ($session['status'] ?? 'Aktif'),
                'data' => [],
            ];
        }

        $rows = array_values(array_filter(
            $this->notifications->listByTableId($tableId),
            static fn (array $n): bool => $n['target_role'] === null
                && isset($n['order_id'])
                && $n['order_id'] !== null
                && isset($sessionOrderIds[(int) $n['order_id']])
        ));

        return [
            'ok' => true,
            'status' => 200,
            'active_session_id' => $sessionId,
            'session_status' => (string) ($session['status'] ?? 'Aktif'),
            'data' => $rows,
        ];
    }
}
