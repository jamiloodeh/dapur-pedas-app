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
    public const DASHBOARD_PERIODS = ['daily', 'weekly', 'monthly', 'yearly', 'custom'];

    /** @var array<int, string> */
    private const ACTIVE_ORDER_STATUSES = ['Menunggu', 'Diterima', 'Diproses', 'Siap'];

    /** @var array<int, string> */
    private const SHORT_MONTHS_ID = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];

    /** @var array<int, string> */
    private const SHORT_DAYS_ID = [1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min'];

    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly PaymentRepositoryInterface $payments,
        private readonly TableRepositoryInterface $tables,
        private readonly NotificationRepositoryInterface $notifications,
    ) {
    }

    /**
     * KPI Dashboard Admin aktual dari database (bukan angka dummy).
     * Mendukung filter periode daily, weekly, monthly, yearly, dan custom.
     * Pendapatan & jumlah transaksi hanya dihitung dari baris payments yang
     * terhubung ke pesanan dengan payment_status = 'Lunas'.
     *
     * Pemanggilan tanpa argumen tetap kompatibel penuh dengan kontrak lama (hari ini).
     *
     * @return array{ok: bool, status: int, data?: array<string, mixed>, error?: string}
     */
    public function getDashboard(
        ?DateTimeImmutable $now = null,
        string $period = 'daily',
        ?string $date = null,
        ?string $startDate = null,
        ?string $endDate = null,
        string $search = '',
    ): array {
        $tz = new DateTimeZone(date_default_timezone_get() ?: 'UTC');
        $refNow = ($now ?? new DateTimeImmutable('now', $tz))->setTimezone($tz);

        $cleanPeriod = strtolower(trim($period));
        if ($cleanPeriod === '') {
            $cleanPeriod = 'daily';
        }
        if (!in_array($cleanPeriod, self::DASHBOARD_PERIODS, true)) {
            return [
                'ok' => false,
                'status' => 422,
                'error' => 'Periode dashboard tidak valid (gunakan daily, weekly, monthly, yearly, atau custom).',
            ];
        }

        $anchorDate = $refNow;
        if ($date !== null && trim($date) !== '') {
            $parsedDate = $this->parseDateParam($date, $tz);
            if ($parsedDate === null) {
                return [
                    'ok' => false,
                    'status' => 422,
                    'error' => 'Format tanggal tidak valid (gunakan YYYY-MM-DD).',
                ];
            }
            $anchorDate = $parsedDate;
        }

        // Hitung rentang periode aktif dan periode pembanding sebelumnya.
        if ($cleanPeriod === 'custom') {
            $parsedStart = $startDate !== null && trim($startDate) !== '' ? $this->parseDateParam($startDate, $tz) : null;
            $parsedEnd = $endDate !== null && trim($endDate) !== '' ? $this->parseDateParam($endDate, $tz) : null;
            if ($parsedStart === null || $parsedEnd === null) {
                return [
                    'ok' => false,
                    'status' => 422,
                    'error' => 'Tanggal awal dan tanggal akhir wajib diisi dengan format YYYY-MM-DD.',
                ];
            }
            $rangeStart = $parsedStart->setTime(0, 0, 0);
            $rangeEnd = $parsedEnd->setTime(23, 59, 59);
            if ($rangeStart > $rangeEnd) {
                return [
                    'ok' => false,
                    'status' => 422,
                    'error' => 'Tanggal awal tidak boleh melebihi tanggal akhir.',
                ];
            }
            $diffDays = (int) $rangeStart->diff($rangeEnd)->format('%a') + 1;
            if ($diffDays > 366) {
                return [
                    'ok' => false,
                    'status' => 422,
                    'error' => 'Rentang tanggal khusus maksimal 366 hari.',
                ];
            }
            $prevEnd = $rangeStart->modify('-1 second');
            $prevStart = $rangeStart->modify('-' . $diffDays . ' days')->setTime(0, 0, 0);
            $comparisonLabel = 'dari ' . $diffDays . ' hari sebelumnya';
            $anchorDate = $rangeEnd;
        } elseif ($cleanPeriod === 'weekly') {
            $rangeEnd = $anchorDate->setTime(23, 59, 59);
            $rangeStart = $anchorDate->modify('-6 days')->setTime(0, 0, 0);
            $prevEnd = $rangeStart->modify('-1 second');
            $prevStart = $rangeStart->modify('-7 days')->setTime(0, 0, 0);
            $comparisonLabel = 'dari 7 hari sebelumnya';
        } elseif ($cleanPeriod === 'monthly') {
            $rangeStart = $anchorDate->modify('first day of this month')->setTime(0, 0, 0);
            $rangeEnd = $anchorDate->modify('last day of this month')->setTime(23, 59, 59);
            $prevAnchor = $rangeStart->modify('-1 day');
            $prevStart = $prevAnchor->modify('first day of this month')->setTime(0, 0, 0);
            $prevEnd = $prevAnchor->setTime(23, 59, 59);
            $comparisonLabel = 'dari bulan lalu';
        } elseif ($cleanPeriod === 'yearly') {
            $year = (int) $anchorDate->format('Y');
            $rangeStart = $anchorDate->setDate($year, 1, 1)->setTime(0, 0, 0);
            $rangeEnd = $anchorDate->setDate($year, 12, 31)->setTime(23, 59, 59);
            $prevStart = $anchorDate->setDate($year - 1, 1, 1)->setTime(0, 0, 0);
            $prevEnd = $anchorDate->setDate($year - 1, 12, 31)->setTime(23, 59, 59);
            $comparisonLabel = 'dari tahun lalu';
        } else {
            $rangeStart = $anchorDate->setTime(0, 0, 0);
            $rangeEnd = $anchorDate->setTime(23, 59, 59);
            $prevDay = $anchorDate->modify('-1 day');
            $prevStart = $prevDay->setTime(0, 0, 0);
            $prevEnd = $prevDay->setTime(23, 59, 59);
            $comparisonLabel = 'dari hari sebelumnya';
        }

        // Ambil status pesanan aktif, tagihan belum dibayar (non-batal), dan meja.
        $activeOrders = $this->orders->listAllByStatuses(self::ACTIVE_ORDER_STATUSES);
        $unpaidOrders = array_values(array_filter(
            $this->orders->listAllByPaymentStatus('Belum'),
            static fn (array $o): bool => (string) ($o['status'] ?? '') !== 'Dibatalkan',
        ));
        $tables = $this->tables->listTables(false);

        $tableMap = [];
        $activeTablesCount = 0;
        $availableTablesCount = 0;
        foreach ($tables as $table) {
            $tableId = (int) ($table['id'] ?? 0);
            if ($tableId > 0) {
                $tableMap[$tableId] = $table;
            }
            $isEnabled = (bool) ($table['is_active'] ?? false);
            $tableStatus = (string) ($table['status'] ?? '');
            if ($isEnabled && $tableStatus !== 'Nonaktif') {
                $availableTablesCount++;
                if ($tableStatus === 'Aktif') {
                    $activeTablesCount++;
                }
            }
        }
        $activeTablesPct = $availableTablesCount > 0
            ? (int) round(($activeTablesCount / $availableTablesCount) * 100)
            : 0;

        // Ambil data pembayaran periode sebelumnya + aktif dalam satu kueri rentang agar efisien.
        $combinedEntries = $this->collectVerifiedPaidEntries($prevStart, $rangeEnd, $tz);
        $currentSummary = $this->summarizeEntriesInWindow($combinedEntries['items'], $rangeStart, $rangeEnd, $tz);
        $previousSummary = $this->summarizeEntriesInWindow($combinedEntries['items'], $prevStart, $prevEnd, $tz);

        $revenueComparison = $this->buildComparison(
            $currentSummary['total_revenue_int'],
            $previousSummary['total_revenue_int'],
            $comparisonLabel,
        );
        $trxComparison = $this->buildComparison(
            $currentSummary['total_transactions'],
            $previousSummary['total_transactions'],
            $comparisonLabel,
        );

        $trend = $this->buildRevenueTrend(
            $cleanPeriod,
            $rangeStart,
            $rangeEnd,
            $currentSummary['items'],
            $tz,
        );

        // Urutkan transaksi terbaru dan terapkan filter pencarian bila diisi.
        $sortedItems = $currentSummary['items'];
        usort($sortedItems, static function (array $a, array $b): int {
            $timeCmp = strcmp((string) ($b['payment']['confirmed_at'] ?? ''), (string) ($a['payment']['confirmed_at'] ?? ''));
            if ($timeCmp !== 0) {
                return $timeCmp;
            }
            return ((int) ($b['payment']['id'] ?? 0)) <=> ((int) ($a['payment']['id'] ?? 0));
        });

        $needle = mb_strtolower(trim($search));
        $recentTransactions = [];
        $totalMatchingTrx = 0;
        foreach ($sortedItems as $entry) {
            $order = $entry['order'];
            $payment = $entry['payment'];
            $tableId = (int) ($order['table_id'] ?? 0);
            $tableCode = isset($tableMap[$tableId]) ? (string) ($tableMap[$tableId]['table_code'] ?? '-') : '-';
            $tableLabel = isset($tableMap[$tableId]) ? (string) ($tableMap[$tableId]['label'] ?? '') : '';
            $customerName = isset($order['customer_name']) && trim((string) $order['customer_name']) !== ''
                ? trim((string) $order['customer_name'])
                : '';
            $trxNo = (string) ($order['trx_no'] ?? '');
            $orderNo = (string) ($order['order_no'] ?? '');
            $method = (string) ($payment['method'] ?? '');

            if ($needle !== '') {
                $haystack = mb_strtolower(implode(' ', [$trxNo, $orderNo, $customerName, $tableCode, $tableLabel, $method]));
                if (!str_contains($haystack, $needle)) {
                    continue;
                }
            }

            $totalMatchingTrx++;
            if (count($recentTransactions) < 10) {
                $recentTransactions[] = [
                    'payment_id' => (int) ($payment['id'] ?? 0),
                    'order_id' => (int) ($order['id'] ?? 0),
                    'trx_no' => $trxNo,
                    'order_no' => $orderNo,
                    'customer_name' => $customerName !== '' ? $customerName : null,
                    'table_id' => $tableId,
                    'table_code' => $tableCode,
                    'method' => $method,
                    'total_int' => (int) ($payment['total_int'] ?? 0),
                    'payment_status' => (string) ($order['payment_status'] ?? 'Lunas'),
                    'confirmed_at' => (string) ($payment['confirmed_at'] ?? ''),
                ];
            }
        }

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
                'anchor_date' => $anchorDate->format('Y-m-d'),
                'timezone' => $tz->getName(),
                'period' => $cleanPeriod,
                'range' => [
                    'start_date' => $rangeStart->format('Y-m-d'),
                    'end_date' => $rangeEnd->format('Y-m-d'),
                    'start' => $rangeStart->format('c'),
                    'end' => $rangeEnd->format('c'),
                    'label' => $this->formatRangeLabel($cleanPeriod, $rangeStart, $rangeEnd),
                    'timezone' => $tz->getName(),
                ],
                'previous_range' => [
                    'start_date' => $prevStart->format('Y-m-d'),
                    'end_date' => $prevEnd->format('Y-m-d'),
                ],
                'kpi' => [
                    'today_revenue_int' => $currentSummary['total_revenue_int'],
                    'today_transactions' => $currentSummary['total_transactions'],
                    'revenue_int' => $currentSummary['total_revenue_int'],
                    'transactions' => $currentSummary['total_transactions'],
                    'previous_revenue_int' => $previousSummary['total_revenue_int'],
                    'previous_transactions' => $previousSummary['total_transactions'],
                    'revenue_comparison' => $revenueComparison,
                    'transactions_comparison' => $trxComparison,
                    'active_orders' => count($activeOrders),
                    'unpaid_orders' => count($unpaidOrders),
                    'active_tables' => $activeTablesCount,
                    'available_tables' => $availableTablesCount,
                    'total_tables' => count($tables),
                    'active_tables_pct' => $activeTablesPct,
                    'unread_notifications' => $unreadAdminNotifications,
                ],
                'trend' => $trend,
                'recent_transactions' => $recentTransactions,
                'recent_transactions_total' => $totalMatchingTrx,
                'queue' => $queueCounts,
                'payment_methods_today' => $currentSummary['methods'],
                'payment_methods' => $currentSummary['methods'],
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

    private function parseDateParam(string $raw, DateTimeZone $tz): ?DateTimeImmutable
    {
        $clean = trim($raw);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $clean) !== 1) {
            return null;
        }
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $clean, $tz);
        if ($dt === false || $dt->format('Y-m-d') !== $clean) {
            return null;
        }
        return $dt;
    }

    /**
     * @param array<int, array{payment: array<string, mixed>, order: array<string, mixed>}> $entries
     * @return array{
     *   total_revenue_int: int,
     *   total_transactions: int,
     *   methods: array<string, array{count: int, total_int: int}>,
     *   items: array<int, array{payment: array<string, mixed>, order: array<string, mixed>}>
     * }
     */
    private function summarizeEntriesInWindow(
        array $entries,
        DateTimeImmutable $start,
        DateTimeImmutable $end,
        DateTimeZone $tz,
    ): array {
        $methods = [
            'Tunai' => ['count' => 0, 'total_int' => 0],
            'QRIS' => ['count' => 0, 'total_int' => 0],
            'EDC' => ['count' => 0, 'total_int' => 0],
        ];
        $totalRevenue = 0;
        $totalTransactions = 0;
        $filtered = [];

        foreach ($entries as $entry) {
            $confirmedRaw = (string) ($entry['payment']['confirmed_at'] ?? '');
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

            $amountInt = (int) ($entry['payment']['total_int'] ?? 0);
            $method = (string) ($entry['payment']['method'] ?? '');
            if (!isset($methods[$method])) {
                continue;
            }

            $totalRevenue += $amountInt;
            $totalTransactions++;
            $methods[$method]['count']++;
            $methods[$method]['total_int'] += $amountInt;
            $filtered[] = $entry;
        }

        return [
            'total_revenue_int' => $totalRevenue,
            'total_transactions' => $totalTransactions,
            'methods' => $methods,
            'items' => $filtered,
        ];
    }

    /**
     * Menghitung persentase perbandingan terhadap periode sebelumnya tanpa pembagian nol.
     *
     * @return array{
     *   available: bool,
     *   pct_change: float|null,
     *   direction: string,
     *   previous_value: int,
     *   label: string
     * }
     */
    private function buildComparison(int $current, int $previous, string $periodLabel): array
    {
        if ($previous <= 0) {
            return [
                'available' => false,
                'pct_change' => null,
                'direction' => $current > 0 ? 'up' : 'flat',
                'previous_value' => $previous,
                'label' => $current > 0 ? 'Periode sebelumnya 0' : 'Belum ada pembanding',
            ];
        }

        $pct = round((($current - $previous) / $previous) * 100, 1);
        $direction = $pct > 0 ? 'up' : ($pct < 0 ? 'down' : 'flat');

        return [
            'available' => true,
            'pct_change' => $pct,
            'direction' => $direction,
            'previous_value' => $previous,
            'label' => $periodLabel,
        ];
    }

    private function formatRangeLabel(string $period, DateTimeImmutable $start, DateTimeImmutable $end): string
    {
        $fmtShort = static function (DateTimeImmutable $d): string {
            $m = self::SHORT_MONTHS_ID[(int) $d->format('n')] ?? $d->format('M');
            return $d->format('j') . ' ' . $m . ' ' . $d->format('Y');
        };

        if ($period === 'daily') {
            return $fmtShort($start);
        }
        if ($period === 'yearly') {
            return 'Tahun ' . $start->format('Y');
        }
        if ($period === 'monthly') {
            $m = self::SHORT_MONTHS_ID[(int) $start->format('n')] ?? $start->format('M');
            return $m . ' ' . $start->format('Y');
        }
        if ($start->format('Y-m-d') === $end->format('Y-m-d')) {
            return $fmtShort($start);
        }
        if ($start->format('Y') === $end->format('Y')) {
            $sm = self::SHORT_MONTHS_ID[(int) $start->format('n')] ?? $start->format('M');
            return $start->format('j') . ' ' . $sm . ' – ' . $fmtShort($end);
        }
        return $fmtShort($start) . ' – ' . $fmtShort($end);
    }

    /**
     * Membangun titik data grafik batang tren pendapatan dari transaksi Lunas aktual.
     *
     * @param array<int, array{payment: array<string, mixed>, order: array<string, mixed>}> $entries
     * @return array<int, array{key: string, label: string, range_label: string, revenue_int: int, transactions: int}>
     */
    private function buildRevenueTrend(
        string $period,
        DateTimeImmutable $start,
        DateTimeImmutable $end,
        array $entries,
        DateTimeZone $tz,
    ): array {
        $buckets = [];
        $diffDays = (int) $start->diff($end)->format('%a') + 1;

        if ($period === 'daily' || ($period === 'custom' && $diffDays === 1)) {
            $dayStr = $start->format('Y-m-d');
            for ($h = 0; $h < 24; $h += 4) {
                $k = sprintf('%s_%02d', $dayStr, $h);
                $endH = $h + 4;
                $buckets[$k] = [
                    'key' => $k,
                    'label' => sprintf('%02d:00', $h),
                    'range_label' => sprintf('%02d:00–%02d:00', $h, $endH === 24 ? 24 : $endH),
                    'revenue_int' => 0,
                    'transactions' => 0,
                ];
            }
            foreach ($entries as $entry) {
                $dt = (new DateTimeImmutable((string) $entry['payment']['confirmed_at']))->setTimezone($tz);
                $slot = intdiv((int) $dt->format('G'), 4) * 4;
                $k = sprintf('%s_%02d', $dt->format('Y-m-d'), $slot);
                if (isset($buckets[$k])) {
                    $buckets[$k]['revenue_int'] += (int) ($entry['payment']['total_int'] ?? 0);
                    $buckets[$k]['transactions']++;
                }
            }
            return array_values($buckets);
        }

        if ($period === 'weekly' || ($period === 'custom' && $diffDays <= 14)) {
            $cursor = $start->setTime(0, 0, 0);
            $last = $end->setTime(0, 0, 0);
            while ($cursor <= $last) {
                $k = $cursor->format('Y-m-d');
                $dayName = self::SHORT_DAYS_ID[(int) $cursor->format('N')] ?? $cursor->format('D');
                $mName = self::SHORT_MONTHS_ID[(int) $cursor->format('n')] ?? $cursor->format('M');
                $buckets[$k] = [
                    'key' => $k,
                    'label' => $period === 'weekly' ? $dayName : ($cursor->format('j') . ' ' . $mName),
                    'range_label' => $dayName . ', ' . $cursor->format('j') . ' ' . $mName . ' ' . $cursor->format('Y'),
                    'revenue_int' => 0,
                    'transactions' => 0,
                ];
                $cursor = $cursor->modify('+1 day');
            }
            foreach ($entries as $entry) {
                $dt = (new DateTimeImmutable((string) $entry['payment']['confirmed_at']))->setTimezone($tz);
                $k = $dt->format('Y-m-d');
                if (isset($buckets[$k])) {
                    $buckets[$k]['revenue_int'] += (int) ($entry['payment']['total_int'] ?? 0);
                    $buckets[$k]['transactions']++;
                }
            }
            return array_values($buckets);
        }

        if ($period === 'monthly') {
            $daysInMonth = (int) $start->format('t');
            $monthName = self::SHORT_MONTHS_ID[(int) $start->format('n')] ?? $start->format('M');
            $year = $start->format('Y');
            $ranges = [
                [1, 7],
                [8, 14],
                [15, 21],
                [22, 28],
            ];
            if ($daysInMonth > 28) {
                $ranges[] = [29, $daysInMonth];
            }
            foreach ($ranges as $idx => [$fromDay, $toDay]) {
                $k = 'w' . ($idx + 1);
                $buckets[$k] = [
                    'key' => $k,
                    'label' => $fromDay . '–' . $toDay,
                    'range_label' => $fromDay . '–' . $toDay . ' ' . $monthName . ' ' . $year,
                    'revenue_int' => 0,
                    'transactions' => 0,
                ];
            }
            foreach ($entries as $entry) {
                $dt = (new DateTimeImmutable((string) $entry['payment']['confirmed_at']))->setTimezone($tz);
                $day = (int) $dt->format('j');
                $idx = $day <= 7 ? 1 : ($day <= 14 ? 2 : ($day <= 21 ? 3 : ($day <= 28 ? 4 : 5)));
                $k = 'w' . $idx;
                if (isset($buckets[$k])) {
                    $buckets[$k]['revenue_int'] += (int) ($entry['payment']['total_int'] ?? 0);
                    $buckets[$k]['transactions']++;
                }
            }
            return array_values($buckets);
        }

        if ($period === 'yearly' || ($period === 'custom' && $diffDays > 62)) {
            $cursor = $start->modify('first day of this month')->setTime(0, 0, 0);
            $last = $end->modify('first day of this month')->setTime(0, 0, 0);
            while ($cursor <= $last) {
                $k = $cursor->format('Y-m');
                $mName = self::SHORT_MONTHS_ID[(int) $cursor->format('n')] ?? $cursor->format('M');
                $buckets[$k] = [
                    'key' => $k,
                    'label' => $period === 'yearly' ? $mName : ($mName . ' ' . $cursor->format('y')),
                    'range_label' => $mName . ' ' . $cursor->format('Y'),
                    'revenue_int' => 0,
                    'transactions' => 0,
                ];
                $cursor = $cursor->modify('+1 month');
            }
            foreach ($entries as $entry) {
                $dt = (new DateTimeImmutable((string) $entry['payment']['confirmed_at']))->setTimezone($tz);
                $k = $dt->format('Y-m');
                if (isset($buckets[$k])) {
                    $buckets[$k]['revenue_int'] += (int) ($entry['payment']['total_int'] ?? 0);
                    $buckets[$k]['transactions']++;
                }
            }
            return array_values($buckets);
        }

        // Custom 15–62 hari: kelompokkan per rentang 7 hari.
        $cursor = $start->setTime(0, 0, 0);
        $last = $end->setTime(0, 0, 0);
        $bucketMeta = [];
        $idx = 0;
        while ($cursor <= $last) {
            $bEnd = $cursor->modify('+6 days');
            if ($bEnd > $last) {
                $bEnd = $last;
            }
            $k = 'c' . $idx;
            $sm = self::SHORT_MONTHS_ID[(int) $cursor->format('n')] ?? $cursor->format('M');
            $em = self::SHORT_MONTHS_ID[(int) $bEnd->format('n')] ?? $bEnd->format('M');
            $buckets[$k] = [
                'key' => $k,
                'label' => $cursor->format('j') . '/' . $cursor->format('n') . '–' . $bEnd->format('j') . '/' . $bEnd->format('n'),
                'range_label' => $cursor->format('j') . ' ' . $sm . ' – ' . $bEnd->format('j') . ' ' . $em . ' ' . $bEnd->format('Y'),
                'revenue_int' => 0,
                'transactions' => 0,
            ];
            $bucketMeta[] = [$k, $cursor->format('Y-m-d'), $bEnd->format('Y-m-d')];
            $cursor = $bEnd->modify('+1 day');
            $idx++;
        }
        foreach ($entries as $entry) {
            $dt = (new DateTimeImmutable((string) $entry['payment']['confirmed_at']))->setTimezone($tz);
            $dStr = $dt->format('Y-m-d');
            foreach ($bucketMeta as [$k, $fromStr, $toStr]) {
                if ($dStr >= $fromStr && $dStr <= $toStr) {
                    $buckets[$k]['revenue_int'] += (int) ($entry['payment']['total_int'] ?? 0);
                    $buckets[$k]['transactions']++;
                    break;
                }
            }
        }
        return array_values($buckets);
    }
}
