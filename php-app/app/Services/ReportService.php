<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\Contracts\PaymentRepositoryInterface;
use App\Repositories\Contracts\TableRepositoryInterface;
use DateTimeImmutable;
use DateTimeZone;

final class ReportService
{
    /** @var array<int, string> */
    public const ALLOWED_PERIODS = ['daily', 'weekly', 'monthly'];

    /** @var array<int, string> */
    private const ACTIVE_ORDER_STATUSES = ['Menunggu', 'Diterima', 'Diproses', 'Siap'];

    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly PaymentRepositoryInterface $payments,
        private readonly TableRepositoryInterface $tables,
        private readonly NotificationRepositoryInterface $notifications,
    ) {
    }

    /**
     * KPI Dashboard Admin aktual dari database (bukan angka dummy).
     * Pendapatan & jumlah transaksi hanya dihitung dari baris payments yang
     * terhubung ke pesanan dengan payment_status = 'Lunas'.
     *
     * Catatan keterbatasan skema saat ini:
     * Tabel payments belum memiliki kolom status pembatalan/koreksi/refund,
     * sehingga seluruh baris payments yang valid dan berpasangan dengan order
     * berstatus 'Lunas' dihitung sebagai transaksi berhasil.
     *
     * @return array{ok: bool, status: int, data: array<string, mixed>}
     */
    public function getDashboard(?DateTimeImmutable $now = null): array
    {
        $tz = new DateTimeZone(date_default_timezone_get() ?: 'UTC');
        $refNow = ($now ?? new DateTimeImmutable('now', $tz))->setTimezone($tz);
        $todayStart = $refNow->setTime(0, 0, 0);
        $todayEnd = $refNow->setTime(23, 59, 59);

        $activeOrders = $this->orders->listAllByStatuses(self::ACTIVE_ORDER_STATUSES);
        $unpaidOrders = array_values(array_filter(
            $this->orders->listAllByPaymentStatus('Belum'),
            static fn (array $o): bool => (string) ($o['status'] ?? '') !== 'Dibatalkan',
        ));
        $tables = $this->tables->listTables(false);

        $activeTablesCount = 0;
        foreach ($tables as $table) {
            if ((bool) ($table['is_active'] ?? false) && (string) ($table['status'] ?? '') === 'Aktif') {
                $activeTablesCount++;
            }
        }

        $paidEntries = $this->collectVerifiedPaidEntries($todayStart, $todayEnd, $tz);

        $queueCounts = [
            'menunggu' => 0,
            'diterima' => 0,
            'diproses' => 0,
            'siap' => 0,
        ];
        foreach ($activeOrders as $order) {
            $key = strtolower((string) ($order['status'] ?? ''));
            if (array_key_exists($key, $queueCounts)) {
                $queueCounts[$key]++;
            }
        }

        $unreadAdminNotifications = $this->notifications->countUnreadByRole(User::ROLE_ADMIN);

        return [
            'ok' => true,
            'status' => 200,
            'data' => [
                'date' => $refNow->format('Y-m-d'),
                'timezone' => $tz->getName(),
                'kpi' => [
                    'today_revenue_int' => $paidEntries['total_revenue_int'],
                    'today_transactions' => $paidEntries['total_transactions'],
                    'active_orders' => count($activeOrders),
                    'unpaid_orders' => count($unpaidOrders),
                    'active_tables' => $activeTablesCount,
                    'total_tables' => count($tables),
                    'unread_notifications' => $unreadAdminNotifications,
                ],
                'queue' => $queueCounts,
                'payment_methods_today' => $paidEntries['methods'],
                'schema_limitation_note' => 'Skema payments saat ini belum menyediakan status pembatalan/koreksi; perhitungan hanya mencakup transaksi tercatat dengan order.payment_status = Lunas.',
            ],
        ];
    }

    /**
     * Laporan Penjualan Harian/Mingguan/Bulanan yang konsisten penuh dengan Kasir.
     *
     * @return array{ok: bool, status: int, data?: array<string, mixed>, error?: string}
     */
    public function getSalesReport(string $period = 'daily', ?DateTimeImmutable $now = null): array
    {
        $cleanPeriod = strtolower(trim($period));
        if ($cleanPeriod === '') {
            $cleanPeriod = 'daily';
        }
        if (!in_array($cleanPeriod, self::ALLOWED_PERIODS, true)) {
            return [
                'ok' => false,
                'status' => 422,
                'error' => 'Periode laporan tidak valid (gunakan daily, weekly, atau monthly).',
            ];
        }

        $tz = new DateTimeZone(date_default_timezone_get() ?: 'UTC');
        $refNow = ($now ?? new DateTimeImmutable('now', $tz))->setTimezone($tz);
        $end = $refNow->setTime(23, 59, 59);

        $start = match ($cleanPeriod) {
            'daily' => $refNow->setTime(0, 0, 0),
            'weekly' => $refNow->modify('-6 days')->setTime(0, 0, 0),
            'monthly' => $refNow->modify('first day of this month')->setTime(0, 0, 0),
        };

        $paidEntries = $this->collectVerifiedPaidEntries($start, $end, $tz);

        // Hitung menu terlaris hanya dari transaksi Lunas yang masuk rentang periode.
        $menuTotals = [];
        foreach ($paidEntries['items'] as $entry) {
            $orderId = (int) $entry['order']['id'];
            foreach ($this->orders->listOrderItems($orderId) as $item) {
                $name = (string) ($item['menu_name_snapshot'] ?? '');
                if ($name === '') {
                    continue;
                }
                if (!isset($menuTotals[$name])) {
                    $menuTotals[$name] = [
                        'menu_name' => $name,
                        'qty' => 0,
                        'revenue_int' => 0,
                    ];
                }
                $menuTotals[$name]['qty'] += (int) ($item['qty'] ?? 0);
                $menuTotals[$name]['revenue_int'] += (int) ($item['line_total_int'] ?? 0);
            }
        }

        usort($menuTotals, static function (array $a, array $b): int {
            return $b['qty'] <=> $a['qty'] ?: $b['revenue_int'] <=> $a['revenue_int'];
        });

        return [
            'ok' => true,
            'status' => 200,
            'data' => [
                'period' => $cleanPeriod,
                'range' => [
                    'start' => $start->format('c'),
                    'end' => $end->format('c'),
                    'timezone' => $tz->getName(),
                ],
                'summary' => [
                    'total_revenue_int' => $paidEntries['total_revenue_int'],
                    'total_transactions' => $paidEntries['total_transactions'],
                    'average_transaction_int' => $paidEntries['total_transactions'] > 0
                        ? intdiv($paidEntries['total_revenue_int'], $paidEntries['total_transactions'])
                        : 0,
                ],
                'payment_methods' => $paidEntries['methods'],
                'top_menus' => array_slice(array_values($menuTotals), 0, 10),
                'transactions' => array_map(static fn (array $entry): array => [
                    'payment_id' => (int) $entry['payment']['id'],
                    'order_id' => (int) $entry['order']['id'],
                    'order_no' => (string) $entry['order']['order_no'],
                    'trx_no' => (string) $entry['order']['trx_no'],
                    'method' => (string) $entry['payment']['method'],
                    'total_int' => (int) $entry['payment']['total_int'],
                    'confirmed_at' => (string) $entry['payment']['confirmed_at'],
                ], $paidEntries['items']),
                'schema_limitation_note' => 'Skema payments saat ini belum menyediakan status pembatalan/koreksi; perhitungan hanya mencakup transaksi tercatat dengan order.payment_status = Lunas.',
            ],
        ];
    }

    /** @return array{ok: bool, status: int, data: array<int, array<string, mixed>>} */
    public function listAdminNotifications(int $limit = 50): array
    {
        return [
            'ok' => true,
            'status' => 200,
            'data' => $this->notifications->listByRole(User::ROLE_ADMIN, $limit),
        ];
    }

    /** @return array{ok: bool, status: int, error?: string} */
    public function markAdminNotificationRead(int $id): array
    {
        if ($id <= 0) {
            return ['ok' => false, 'status' => 400, 'error' => 'ID notifikasi tidak valid.'];
        }

        $updated = $this->notifications->markReadForRole($id, User::ROLE_ADMIN);
        if (!$updated) {
            return ['ok' => false, 'status' => 404, 'error' => 'Notifikasi tidak ditemukan.'];
        }

        return ['ok' => true, 'status' => 200];
    }

    /**
     * Mengumpulkan transaksi pembayaran terverifikasi dalam rentang waktu tertentu.
     * Hanya menyertakan baris payments yang berpasangan dengan order payment_status = 'Lunas'.
     *
     * @return array{
     *   total_revenue_int: int,
     *   total_transactions: int,
     *   methods: array<string, array{count: int, total_int: int}>,
     *   items: array<int, array{payment: array<string, mixed>, order: array<string, mixed>}>
     * }
     */
    private function collectVerifiedPaidEntries(
        DateTimeImmutable $start,
        DateTimeImmutable $end,
        DateTimeZone $tz,
    ): array {
        $utc = new DateTimeZone('UTC');
        $startIsoUtc = $start->setTimezone($utc)->format('Y-m-d\TH:i:s\Z');
        $endIsoUtc = $end->setTimezone($utc)->format('Y-m-d\TH:i:s\Z');

        $payments = $this->payments->listPaymentsInRange($startIsoUtc, $endIsoUtc);
        $orderIds = array_map(
            static fn (array $p): int => (int) ($p['order_id'] ?? 0),
            $payments,
        );

        $orderMap = [];
        foreach ($this->orders->listByIds($orderIds) as $order) {
            $orderMap[(int) $order['id']] = $order;
        }

        $methods = [
            'Tunai' => ['count' => 0, 'total_int' => 0],
            'QRIS' => ['count' => 0, 'total_int' => 0],
            'EDC' => ['count' => 0, 'total_int' => 0],
        ];

        $totalRevenue = 0;
        $totalTransactions = 0;
        $seenPaymentIds = [];
        $items = [];

        foreach ($payments as $payment) {
            $paymentId = (int) ($payment['id'] ?? 0);
            if ($paymentId > 0 && isset($seenPaymentIds[$paymentId])) {
                continue;
            }

            $orderId = (int) ($payment['order_id'] ?? 0);
            $order = $orderMap[$orderId] ?? $this->orders->findById($orderId);

            // Hanya hitung transaksi yang benar-benar Lunas.
            if ($order === null || (string) ($order['payment_status'] ?? 'Belum') !== 'Lunas') {
                continue;
            }

            $confirmedRaw = (string) ($payment['confirmed_at'] ?? '');
            if ($confirmedRaw === '') {
                continue;
            }
            try {
                $confirmedAt = (new DateTimeImmutable($confirmedRaw))->setTimezone($tz);
            } catch (\Exception) {
                continue;
            }

            if ($confirmedAt < $start || $confirmedAt > $end) {
                continue;
            }

            $amountInt = (int) ($payment['total_int'] ?? 0);
            if ($amountInt < 0) {
                continue;
            }

            $method = (string) ($payment['method'] ?? '');
            if (!isset($methods[$method])) {
                continue;
            }

            if ($paymentId > 0) {
                $seenPaymentIds[$paymentId] = true;
            }

            $totalRevenue += $amountInt;
            $totalTransactions++;
            $methods[$method]['count']++;
            $methods[$method]['total_int'] += $amountInt;

            $items[] = [
                'payment' => $payment,
                'order' => $order,
            ];
        }

        return [
            'total_revenue_int' => $totalRevenue,
            'total_transactions' => $totalTransactions,
            'methods' => $methods,
            'items' => $items,
        ];
    }
}
