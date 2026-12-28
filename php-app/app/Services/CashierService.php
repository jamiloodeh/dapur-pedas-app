<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Logger;
use App\Models\User;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\Contracts\PaymentRepositoryInterface;
use App\Repositories\Contracts\SettingsRepositoryInterface;
use App\Repositories\Contracts\TableRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;

final class CashierService
{
    /** @var array<int, string> */
    public const ALLOWED_METHODS = ['Tunai', 'QRIS', 'EDC'];

    /** @var array<int, string> */
    public const ALLOWED_PAYMENT_STATUSES = ['Belum', 'Lunas'];

    /** @var array<string, array<int, string>> */
    public const ORDER_MONITOR_FILTERS = [
        'baru' => ['Menunggu', 'Diterima'],
        'dimasak' => ['Diproses'],
        'siap' => ['Siap'],
        'diantar' => ['Selesai'],
        'dibatalkan' => ['Dibatalkan'],
    ];

    /** @var array<string, string> */
    public const ORDER_MONITOR_LABELS = [
        'Menunggu' => 'Pesanan Baru',
        'Diterima' => 'Pesanan Baru',
        'Diproses' => 'Sedang Dimasak',
        'Siap' => 'Siap Diantar',
        'Selesai' => 'Sudah Diantar',
        'Dibatalkan' => 'Dibatalkan',
    ];

    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly PaymentRepositoryInterface $payments,
        private readonly TableRepositoryInterface $tables,
        private readonly SettingsRepositoryInterface $settings,
        private readonly UserRepositoryInterface $users,
        private readonly NotificationRepositoryInterface $notifications,
    ) {
    }

    /** @return array{ok: bool, status: int, data?: array<string, mixed>, error?: string} */
    public function listBills(?string $paymentStatusFilter = null, int $limit = 100): array
    {
        $cleanFilter = $paymentStatusFilter !== null ? trim($paymentStatusFilter) : '';
        if ($cleanFilter !== '' && !in_array($cleanFilter, self::ALLOWED_PAYMENT_STATUSES, true)) {
            return [
                'ok' => false,
                'status' => 422,
                'error' => 'Filter status pembayaran tidak valid (gunakan Belum atau Lunas).',
            ];
        }

        $safeLimit = max(1, min(150, $limit));
        $unpaidOrders = array_values(array_filter(
            $this->orders->listByPaymentStatus('Belum', $safeLimit, 'asc'),
            static fn (array $o): bool => (string) ($o['status'] ?? '') !== 'Dibatalkan',
        ));
        $paidOrders = $this->orders->listByPaymentStatus('Lunas', $safeLimit, 'desc');

        $selected = match ($cleanFilter) {
            'Lunas' => $paidOrders,
            'Belum' => $unpaidOrders,
            default => $unpaidOrders,
        };

        $tableMap = $this->buildTableMap();
        $userCache = [];
        $hydrated = [];

        foreach ($selected as $order) {
            $orderId = (int) ($order['id'] ?? 0);
            $payment = ($order['payment_status'] ?? 'Belum') === 'Lunas'
                ? $this->payments->findByOrderId($orderId)
                : null;

            $hydrated[] = $this->hydrateBillOrder($order, $tableMap, $payment, $userCache);
        }

        return [
            'ok' => true,
            'status' => 200,
            'data' => [
                'summary' => [
                    'belum_count' => count($unpaidOrders),
                    'lunas_count' => count($paidOrders),
                ],
                'filter' => $cleanFilter === '' ? 'Belum' : $cleanFilter,
                'bills' => $hydrated,
            ],
        ];
    }

    /**
     * Daftar pemantauan seluruh status pesanan untuk Kasir (read-only terhadap alur Dapur).
     * Mengambil data langsung dari tabel orders tanpa duplikasi status dan mengurutkan terbaru terlebih dahulu.
     *
     * @return array{ok: bool, status: int, data?: array<string, mixed>, error?: string}
     */
    public function listOrders(?string $statusFilter = null, int $limit = 150): array
    {
        $cleanFilter = $statusFilter !== null ? strtolower(trim($statusFilter)) : '';
        $rawMap = [
            'menunggu' => ['Menunggu'],
            'diterima' => ['Diterima'],
            'diproses' => ['Diproses'],
            'siap' => ['Siap'],
            'selesai' => ['Selesai'],
            'dibatalkan' => ['Dibatalkan'],
        ];

        $allowedStatuses = array_keys(self::ORDER_MONITOR_LABELS);
        if ($cleanFilter !== '' && !isset(self::ORDER_MONITOR_FILTERS[$cleanFilter]) && !isset($rawMap[$cleanFilter])) {
            return [
                'ok' => false,
                'status' => 422,
                'error' => 'Filter status pesanan tidak valid (gunakan baru, dimasak, siap, diantar, atau kosong).',
            ];
        }

        $safeLimit = max(1, min(200, $limit));
        $allOrders = $this->orders->listByStatuses($allowedStatuses, $safeLimit, 'desc');

        // Pastikan urutan selalu terbaru terlebih dahulu berdasarkan created_at (tie-break id desc).
        usort($allOrders, static function (array $a, array $b): int {
            $tsA = strtotime((string) ($a['created_at'] ?? '')) ?: 0;
            $tsB = strtotime((string) ($b['created_at'] ?? '')) ?: 0;
            if ($tsA !== $tsB) {
                return $tsB <=> $tsA;
            }
            return ((int) ($b['id'] ?? 0)) <=> ((int) ($a['id'] ?? 0));
        });

        $summary = [
            'total_count' => count($allOrders),
            'active_count' => 0,
            'baru_count' => 0,
            'dimasak_count' => 0,
            'siap_count' => 0,
            'diantar_count' => 0,
            'dibatalkan_count' => 0,
            'unpaid_count' => 0,
            'paid_count' => 0,
        ];

        foreach ($allOrders as $order) {
            $st = (string) ($order['status'] ?? '');
            $paySt = (string) ($order['payment_status'] ?? 'Belum');

            if (in_array($st, ['Menunggu', 'Diterima'], true)) {
                $summary['baru_count']++;
                $summary['active_count']++;
            } elseif ($st === 'Diproses') {
                $summary['dimasak_count']++;
                $summary['active_count']++;
            } elseif ($st === 'Siap') {
                $summary['siap_count']++;
                $summary['active_count']++;
            } elseif ($st === 'Selesai') {
                $summary['diantar_count']++;
            } elseif ($st === 'Dibatalkan') {
                $summary['dibatalkan_count']++;
            }

            if ($st !== 'Dibatalkan') {
                if ($paySt === 'Lunas') {
                    $summary['paid_count']++;
                } else {
                    $summary['unpaid_count']++;
                }
            }
        }

        $targetStatuses = $cleanFilter === ''
            ? $allowedStatuses
            : (self::ORDER_MONITOR_FILTERS[$cleanFilter] ?? $rawMap[$cleanFilter]);

        $filtered = array_values(array_filter(
            $allOrders,
            static fn (array $o): bool => in_array((string) ($o['status'] ?? ''), $targetStatuses, true),
        ));

        $tableMap = $this->buildTableMap();
        $userCache = [];
        $hydrated = [];

        foreach ($filtered as $order) {
            $orderId = (int) ($order['id'] ?? 0);
            $payment = ($order['payment_status'] ?? 'Belum') === 'Lunas'
                ? $this->payments->findByOrderId($orderId)
                : null;

            $record = $this->hydrateBillOrder($order, $tableMap, $payment, $userCache);
            $status = (string) ($record['status'] ?? 'Menunggu');
            $totalQty = 0;
            foreach ($record['items'] as $item) {
                $totalQty += max(0, (int) ($item['qty'] ?? 0));
            }
            $record['status_label'] = self::ORDER_MONITOR_LABELS[$status] ?? $status;
            $record['item_count'] = $totalQty;
            $hydrated[] = $record;
        }

        return [
            'ok' => true,
            'status' => 200,
            'data' => [
                'summary' => $summary,
                'filter' => $cleanFilter === '' ? 'all' : $cleanFilter,
                'orders' => $hydrated,
            ],
        ];
    }

    /**
     * Mengonfirmasi pembayaran manual (Tunai, QRIS, EDC) dengan validasi nominal
     * Rupiah bilangan bulat dan penguncian transaksi ganda secara atomik.
     *
     * @return array{ok: bool, status: int, data?: array<string, mixed>, error?: string}
     */
    public function confirmPayment(
        int $orderId,
        string $method,
        mixed $rawCashReceived,
        int $actorUserId,
        string $actorName,
        string $actorRole,
        bool $manualVerified = false,
    ): array {
        if ($orderId <= 0) {
            return ['ok' => false, 'status' => 400, 'error' => 'ID pesanan tidak valid.'];
        }

        if ($actorUserId <= 0 || !in_array($actorRole, [User::ROLE_KASIR, User::ROLE_ADMIN], true)) {
            return ['ok' => false, 'status' => 403, 'error' => 'Anda tidak memiliki izin mengonfirmasi pembayaran.'];
        }

        $cleanMethod = trim($method);
        if (!in_array($cleanMethod, self::ALLOWED_METHODS, true)) {
            return [
                'ok' => false,
                'status' => 422,
                'error' => 'Metode pembayaran tidak valid (pilih Tunai, QRIS, atau EDC).',
            ];
        }

        if (in_array($cleanMethod, ['QRIS', 'EDC'], true) && !$manualVerified) {
            return [
                'ok' => false,
                'status' => 422,
                'error' => 'Pembayaran ' . $cleanMethod . ' wajib diverifikasi secara manual sebelum dikonfirmasi.',
            ];
        }

        $order = $this->orders->findById($orderId);
        if ($order === null) {
            return ['ok' => false, 'status' => 404, 'error' => 'Pesanan tidak ditemukan.'];
        }

        if ((string) ($order['status'] ?? '') === 'Dibatalkan') {
            return [
                'ok' => false,
                'status' => 409,
                'error' => 'Pesanan sudah dibatalkan dan tidak masuk tagihan.',
            ];
        }

        // Lapisan 1: Cek status lunas & keberadaan catatan pembayaran sebelum insert.
        if ((string) ($order['payment_status'] ?? 'Belum') === 'Lunas' || $this->payments->findByOrderId($orderId) !== null) {
            return [
                'ok' => false,
                'status' => 409,
                'error' => 'Tagihan ini sudah lunas dan tidak dapat dibayar dua kali.',
            ];
        }

        // Total tagihan selalu berasal dari database (nilai total dari klien diabaikan).
        $totalInt = (int) ($order['total_int'] ?? 0);
        if ($totalInt < 0) {
            return ['ok' => false, 'status' => 422, 'error' => 'Total pesanan tidak valid.'];
        }

        $cashReceivedInt = null;
        $changeInt = null;

        if ($cleanMethod === 'Tunai') {
            $parsedCash = $this->parseStrictRupiahInt($rawCashReceived);
            if ($parsedCash === null) {
                return [
                    'ok' => false,
                    'status' => 422,
                    'error' => 'Nominal uang tunai wajib berupa bilangan bulat Rupiah tanpa desimal.',
                ];
            }
            if ($parsedCash < $totalInt) {
                return [
                    'ok' => false,
                    'status' => 422,
                    'error' => 'Uang tunai yang diterima kurang dari total pesanan.',
                ];
            }
            $cashReceivedInt = $parsedCash;
            $changeInt = $parsedCash - $totalInt;
        }

        $confirmedAt = gmdate('c');

        // Lapisan 2: Insert pembayaran terlebih dahulu dengan constraint UNIQUE(order_id).
        // Jika dua permintaan datang bersamaan, hanya satu insert yang berhasil; lainnya null -> 409.
        $payment = $this->payments->create([
            'order_id' => $orderId,
            'method' => $cleanMethod,
            'total_int' => $totalInt,
            'cash_received_int' => $cashReceivedInt,
            'change_int' => $changeInt,
            'confirmed_by_user_id' => $actorUserId,
            'confirmed_at' => $confirmedAt,
        ]);

        if ($payment === null) {
            return [
                'ok' => false,
                'status' => 409,
                'error' => 'Tagihan ini baru saja dibayar oleh transaksi lain. Muat ulang daftar tagihan.',
            ];
        }

        // Kunci status pembayaran pesanan menjadi Lunas hanya bila masih Belum.
        $lockedOrder = $this->orders->markOrderPaidIfUnpaid($orderId);
        if ($lockedOrder === null) {
            $recheckedOrder = $this->orders->findById($orderId);
            if ($recheckedOrder === null || (string) ($recheckedOrder['payment_status'] ?? 'Belum') !== 'Lunas') {
                Logger::error('Payment inserted but order payment_status lock failed', [
                    'order_id' => $orderId,
                    'payment_id' => $payment['id'] ?? 0,
                ]);
                return [
                    'ok' => false,
                    'status' => 500,
                    'error' => 'Pembayaran tercatat tetapi status pesanan gagal dikunci. Hubungi admin untuk verifikasi.',
                ];
            }
            $lockedOrder = $recheckedOrder;
        }

        $tableMap = $this->buildTableMap();
        $tableId = (int) ($lockedOrder['table_id'] ?? 0);
        $tableCode = (string) ($tableMap[$tableId]['table_code'] ?? '-');
        $orderNo = (string) ($lockedOrder['order_no'] ?? '');

        $paymentId = (int) ($payment['id'] ?? 0);

        $this->notifications->createOnce([
            'target_role' => null,
            'table_id' => $tableId > 0 ? $tableId : null,
            'order_id' => $orderId,
            'category' => 'Pembayaran',
            'message' => 'Pembayaran ' . $orderNo . ' lunas (' . $cleanMethod . '). Terima kasih.',
            'event_key' => 'order:' . $orderId . ':paid:' . $paymentId . ':table:' . $tableId,
        ]);

        $this->notifications->createOnce([
            'target_role' => User::ROLE_ADMIN,
            'table_id' => $tableId > 0 ? $tableId : null,
            'order_id' => $orderId,
            'category' => 'Pembayaran',
            'message' => 'Pembayaran ' . $orderNo . ' (meja ' . $tableCode . ') dikonfirmasi ' . $actorRole . ' via ' . $cleanMethod,
            'event_key' => 'order:' . $orderId . ':paid:' . $paymentId . ':role:Admin',
        ]);

        $sessionId = (int) ($lockedOrder['session_id'] ?? 0);
        $sessionClosed = false;
        if ($sessionId > 0) {
            $sessionClosed = $this->tables->closeSessionIfComplete($sessionId, $confirmedAt);
        }

        // Segarkan peta meja setelah kemungkinan penutupan otomatis sesi agar status meja pada struk akurat.
        if ($sessionClosed) {
            $tableMap = $this->buildTableMap();
        }

        $userCache = [
            $actorUserId => [
                'name' => $actorName,
                'role' => $actorRole,
            ],
        ];

        return [
            'ok' => true,
            'status' => 201,
            'session_closed' => $sessionClosed,
            'data' => $this->buildReceiptPayload($lockedOrder, $payment, $tableMap, $userCache),
        ];
    }

    /**
     * Mengambil data struk resmi dari satu sumber transaksi pembayaran yang sama
     * dengan riwayat transaksi.
     *
     * @return array{ok: bool, status: int, data?: array<string, mixed>, error?: string}
     */
    public function getReceipt(int $orderId): array
    {
        if ($orderId <= 0) {
            return ['ok' => false, 'status' => 400, 'error' => 'ID pesanan tidak valid.'];
        }

        $order = $this->orders->findById($orderId);
        if ($order === null) {
            return ['ok' => false, 'status' => 404, 'error' => 'Pesanan tidak ditemukan.'];
        }

        $payment = $this->payments->findByOrderId($orderId);
        if ($payment === null) {
            return [
                'ok' => false,
                'status' => 409,
                'error' => 'Pesanan ini belum dibayar sehingga struk belum tersedia.',
            ];
        }

        $tableMap = $this->buildTableMap();
        $userCache = [];

        return [
            'ok' => true,
            'status' => 200,
            'data' => $this->buildReceiptPayload($order, $payment, $tableMap, $userCache),
        ];
    }

    /**
     * Riwayat transaksi pembayaran bersumber langsung dari tabel payments dan orders
     * yang sama dengan endpoint struk.
     *
     * @return array{ok: bool, status: int, data: array<int, array<string, mixed>>}
     */
    public function listTransactions(int $limit = 100): array
    {
        $safeLimit = max(1, min(150, $limit));
        $payments = $this->payments->listPayments($safeLimit);
        $tableMap = $this->buildTableMap();
        $userCache = [];

        $orderMap = [];
        foreach ($this->orders->listByPaymentStatus('Lunas', $safeLimit, 'desc') as $order) {
            $orderMap[(int) $order['id']] = $order;
        }

        $records = [];
        foreach ($payments as $payment) {
            $orderId = (int) ($payment['order_id'] ?? 0);
            $order = $orderMap[$orderId] ?? $this->orders->findById($orderId);
            if ($order === null) {
                continue;
            }
            $records[] = $this->formatTransactionRecord($order, $payment, $tableMap, $userCache, false);
        }

        return [
            'ok' => true,
            'status' => 200,
            'data' => $records,
        ];
    }

    /** @return array{ok: bool, status: int, data: array<int, array<string, mixed>>} */
    public function listNotifications(int $limit = 50): array
    {
        return [
            'ok' => true,
            'status' => 200,
            'data' => $this->notifications->listByRole(User::ROLE_KASIR, $limit),
        ];
    }

    /** @return array{ok: bool, status: int, error?: string} */
    public function markNotificationRead(int $id): array
    {
        if ($id <= 0) {
            return ['ok' => false, 'status' => 400, 'error' => 'ID notifikasi tidak valid.'];
        }

        $updated = $this->notifications->markReadForRole($id, User::ROLE_KASIR);
        if (!$updated) {
            return ['ok' => false, 'status' => 404, 'error' => 'Notifikasi tidak ditemukan.'];
        }

        return ['ok' => true, 'status' => 200];
    }

    /**
     * Memvalidasi nominal Rupiah sebagai bilangan bulat non-negatif tanpa desimal.
     * Menolak float (termasuk 50000.0), string berformat titik/koma, tanda minus, dan non-angka.
     */
    private function parseStrictRupiahInt(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value >= 0 ? $value : null;
        }
        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed === '' || !preg_match('/^\d+$/', $trimmed)) {
                return null;
            }
            $parsed = filter_var($trimmed, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            return is_int($parsed) ? $parsed : null;
        }
        return null;
    }

    /** @return array<int, array<string, mixed>> */
    private function buildTableMap(): array
    {
        $map = [];
        foreach ($this->tables->listTables(false) as $table) {
            $map[(int) $table['id']] = $table;
        }
        return $map;
    }

    /**
     * @param array<int, array{name: string, role: string}> $userCache
     * @return array{name: string, role: string}
     */
    private function resolveUserInfo(int $userId, array &$userCache): array
    {
        if ($userId <= 0) {
            return ['name' => 'Staf', 'role' => ''];
        }
        if (isset($userCache[$userId])) {
            return $userCache[$userId];
        }

        $user = $this->users->findById($userId);
        $info = $user !== null
            ? ['name' => $user->name, 'role' => $user->role]
            : ['name' => 'Staf #' . $userId, 'role' => ''];
        $userCache[$userId] = $info;
        return $info;
    }

    /**
     * @param array<string, mixed> $order
     * @param array<int, array<string, mixed>> $tableMap
     * @param array<string, mixed>|null $payment
     * @param array<int, array{name: string, role: string}> $userCache
     * @return array<string, mixed>
     */
    private function hydrateBillOrder(array $order, array $tableMap, ?array $payment, array &$userCache): array
    {
        $orderId = (int) ($order['id'] ?? 0);
        $tableId = (int) ($order['table_id'] ?? 0);
        $table = $tableMap[$tableId] ?? null;

        $items = $this->loadOrderItemsWithAddons($orderId);

        $order['table_code'] = $table !== null ? (string) ($table['table_code'] ?? '') : '';
        $order['table_label'] = $table !== null ? (string) ($table['label'] ?? '') : '';
        $order['items'] = $items;
        $order['payment'] = $payment !== null ? $this->formatPaymentInfo($payment, $userCache) : null;

        return $order;
    }

    /**
     * @param array<string, mixed> $order
     * @param array<string, mixed> $payment
     * @param array<int, array<string, mixed>> $tableMap
     * @param array<int, array{name: string, role: string}> $userCache
     * @return array<string, mixed>
     */
    private function buildReceiptPayload(array $order, array $payment, array $tableMap, array &$userCache): array
    {
        $restaurant = $this->settings->getRestaurantSettings();
        $transaction = $this->formatTransactionRecord($order, $payment, $tableMap, $userCache, true);

        return [
            'restaurant' => [
                'name' => $restaurant !== null ? (string) $restaurant['name'] : '',
                'address' => $restaurant !== null ? (string) $restaurant['address'] : '',
                'receipt_note' => $restaurant !== null ? (string) $restaurant['receipt_note'] : '',
                'logo_path' => $restaurant !== null ? $restaurant['logo_path'] : null,
            ],
            'order' => $transaction['order'],
            'payment' => $transaction['payment'],
        ];
    }

    /**
     * Format tunggal untuk data transaksi pada struk dan riwayat transaksi
     * agar keduanya selalu membaca angka dan metadata yang identik.
     *
     * @param array<string, mixed> $order
     * @param array<string, mixed> $payment
     * @param array<int, array<string, mixed>> $tableMap
     * @param array<int, array{name: string, role: string}> $userCache
     * @return array<string, mixed>
     */
    private function formatTransactionRecord(
        array $order,
        array $payment,
        array $tableMap,
        array &$userCache,
        bool $includeItems,
    ): array {
        $orderId = (int) ($order['id'] ?? 0);
        $tableId = (int) ($order['table_id'] ?? 0);
        $table = $tableMap[$tableId] ?? null;

        $orderData = [
            'id' => $orderId,
            'order_no' => (string) ($order['order_no'] ?? ''),
            'trx_no' => (string) ($order['trx_no'] ?? ''),
            'customer_name' => isset($order['customer_name']) && trim((string) $order['customer_name']) !== ''
                ? trim((string) $order['customer_name'])
                : null,
            'table_code' => $table !== null ? (string) ($table['table_code'] ?? '') : '',
            'table_label' => $table !== null ? (string) ($table['label'] ?? '') : '',
            'table_status' => $table !== null ? (string) ($table['status'] ?? '') : '',
            'status' => (string) ($order['status'] ?? ''),
            'payment_status' => (string) ($order['payment_status'] ?? 'Lunas'),
            'total_int' => (int) ($payment['total_int'] ?? $order['total_int'] ?? 0),
            'created_at' => (string) ($order['created_at'] ?? ''),
        ];

        if ($includeItems) {
            $orderData['items'] = $this->loadOrderItemsWithAddons($orderId);
        }

        return [
            'order' => $orderData,
            'payment' => $this->formatPaymentInfo($payment, $userCache),
        ];
    }

    /**
     * @param array<string, mixed> $payment
     * @param array<int, array{name: string, role: string}> $userCache
     * @return array<string, mixed>
     */
    private function formatPaymentInfo(array $payment, array &$userCache): array
    {
        $confirmedById = (int) ($payment['confirmed_by_user_id'] ?? 0);
        $actor = $this->resolveUserInfo($confirmedById, $userCache);

        return [
            'id' => (int) ($payment['id'] ?? 0),
            'order_id' => (int) ($payment['order_id'] ?? 0),
            'method' => (string) ($payment['method'] ?? ''),
            'total_int' => (int) ($payment['total_int'] ?? 0),
            'cash_received_int' => array_key_exists('cash_received_int', $payment) && $payment['cash_received_int'] !== null
                ? (int) $payment['cash_received_int']
                : null,
            'change_int' => array_key_exists('change_int', $payment) && $payment['change_int'] !== null
                ? (int) $payment['change_int']
                : null,
            'confirmed_by_user_id' => $confirmedById,
            'confirmed_by_name' => $actor['name'],
            'confirmed_by_role' => $actor['role'],
            'confirmed_at' => (string) ($payment['confirmed_at'] ?? ''),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function loadOrderItemsWithAddons(int $orderId): array
    {
        $items = $this->orders->listOrderItems($orderId);
        foreach ($items as &$item) {
            $item['addons'] = $this->orders->listOrderItemAddons((int) $item['id']);
        }
        unset($item);
        return $items;
    }
}
