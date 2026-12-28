<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\Contracts\TableRepositoryInterface;

final class KitchenService
{
    /** @var array<int, string> */
    public const ACTIVE_STATUSES = ['Menunggu', 'Diterima', 'Diproses', 'Siap'];

    /** @var array<int, string> */
    public const ALL_STATUSES = ['Menunggu', 'Diterima', 'Diproses', 'Siap', 'Selesai', 'Dibatalkan'];

    /** @var array<string, string> */
    public const STATUS_FLOW = [
        'Menunggu' => 'Diterima',
        'Diterima' => 'Diproses',
        'Diproses' => 'Siap',
        'Siap' => 'Selesai',
    ];

    private const MAX_NOTE_LENGTH = 250;
    private const MIN_CANCEL_REASON_LENGTH = 3;

    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly TableRepositoryInterface $tables,
        private readonly NotificationRepositoryInterface $notifications,
    ) {
    }

    /** @return array{ok: bool, status: int, data?: array<string, mixed>, error?: string} */
    public function getQueue(?string $statusFilter = null): array
    {
        $cleanFilter = $statusFilter !== null ? trim($statusFilter) : '';
        if ($cleanFilter !== '' && !in_array($cleanFilter, self::ACTIVE_STATUSES, true)) {
            return [
                'ok' => false,
                'status' => 422,
                'error' => 'Filter status antrean tidak valid.',
            ];
        }

        $activeOrders = $this->orders->listByStatuses(self::ACTIVE_STATUSES, 150, 'asc');
        $counts = [
            'total_active' => count($activeOrders),
            'menunggu' => 0,
            'diterima' => 0,
            'diproses' => 0,
            'siap' => 0,
        ];

        foreach ($activeOrders as $order) {
            $key = strtolower((string) ($order['status'] ?? ''));
            if (array_key_exists($key, $counts)) {
                $counts[$key]++;
            }
        }

        $selected = $cleanFilter === ''
            ? $activeOrders
            : array_values(array_filter(
                $activeOrders,
                static fn (array $o): bool => (string) ($o['status'] ?? '') === $cleanFilter,
            ));

        $tableMap = $this->buildTableMap();
        $hydrated = array_map(
            fn (array $order): array => $this->hydrateOrder($order, $tableMap, false),
            $selected,
        );

        return [
            'ok' => true,
            'status' => 200,
            'data' => [
                'summary' => $counts,
                'orders' => $hydrated,
            ],
        ];
    }

    /** @return array{ok: bool, status: int, data?: array<int, array<string, mixed>>} */
    public function getHistory(int $limit = 50): array
    {
        $safeLimit = max(1, min(100, $limit));
        $finished = $this->orders->listByStatuses(['Selesai', 'Dibatalkan'], $safeLimit, 'desc');
        $tableMap = $this->buildTableMap();

        $hydrated = array_map(
            fn (array $order): array => $this->hydrateOrder($order, $tableMap, true),
            $finished,
        );

        return [
            'ok' => true,
            'status' => 200,
            'data' => $hydrated,
        ];
    }

    /** @return array{ok: bool, status: int, data?: array<string, mixed>, error?: string} */
    public function getOrderDetail(int $orderId): array
    {
        if ($orderId <= 0) {
            return ['ok' => false, 'status' => 400, 'error' => 'ID pesanan tidak valid.'];
        }

        $order = $this->orders->findById($orderId);
        if ($order === null) {
            return ['ok' => false, 'status' => 404, 'error' => 'Pesanan tidak ditemukan.'];
        }

        $tableMap = $this->buildTableMap();
        return [
            'ok' => true,
            'status' => 200,
            'data' => $this->hydrateOrder($order, $tableMap, true),
        ];
    }

    /**
     * Memperbarui status pesanan secara berurutan:
     * Menunggu -> Diterima -> Diproses -> Siap -> Selesai.
     *
     * @return array{ok: bool, status: int, data?: array<string, mixed>, error?: string}
     */
    public function advanceOrderStatus(
        int $orderId,
        string $targetStatus,
        int $actorUserId,
        string $actorRole,
        string $note = '',
    ): array {
        if ($orderId <= 0) {
            return ['ok' => false, 'status' => 400, 'error' => 'ID pesanan tidak valid.'];
        }

        $cleanTarget = trim($targetStatus);
        if (!in_array($cleanTarget, self::ALL_STATUSES, true)) {
            return ['ok' => false, 'status' => 422, 'error' => 'Status pesanan tujuan tidak valid.'];
        }

        $cleanNote = trim((string) preg_replace('/[\r\n\t]+/', ' ', $note));
        if (mb_strlen($cleanNote, 'UTF-8') > self::MAX_NOTE_LENGTH) {
            return ['ok' => false, 'status' => 422, 'error' => 'Catatan maksimal 250 karakter.'];
        }

        $order = $this->orders->findById($orderId);
        if ($order === null) {
            return ['ok' => false, 'status' => 404, 'error' => 'Pesanan tidak ditemukan.'];
        }

        $currentStatus = (string) ($order['status'] ?? '');
        $expectedNext = self::STATUS_FLOW[$currentStatus] ?? null;

        if ($expectedNext === null) {
            return [
                'ok' => false,
                'status' => 409,
                'error' => $currentStatus === 'Dibatalkan'
                    ? 'Pesanan sudah dibatalkan dan tidak dapat diubah lagi.'
                    : 'Pesanan sudah berstatus Selesai dan tidak dapat diubah lagi.',
            ];
        }

        if ($cleanTarget !== $expectedNext) {
            return [
                'ok' => false,
                'status' => 422,
                'error' => 'Transisi status harus berurutan dari ' . $currentStatus . ' ke ' . $expectedNext . '.',
            ];
        }

        $updated = $this->orders->updateStatusIfCurrent($orderId, $currentStatus, $cleanTarget);
        if ($updated === null) {
            return [
                'ok' => false,
                'status' => 409,
                'error' => 'Status pesanan sudah diubah pengguna lain. Muat ulang antrean lalu coba lagi.',
            ];
        }

        // Penutupan otomatis sesi diperiksa setelah log & notifikasi status Selesai tersimpan.

        $tableMap = $this->buildTableMap();
        $tableId = (int) ($updated['table_id'] ?? 0);
        $tableCode = (string) ($tableMap[$tableId]['table_code'] ?? '-');
        $orderNo = (string) ($updated['order_no'] ?? '');

        $logNote = $cleanNote !== ''
            ? '[' . $actorRole . '] ' . $cleanNote
            : 'Status diperbarui oleh ' . $actorRole . ' dari ' . $currentStatus . ' ke ' . $cleanTarget;

        $this->orders->createStatusLog([
            'order_id' => $orderId,
            'from_status' => $currentStatus,
            'to_status' => $cleanTarget,
            'changed_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'note' => mb_substr($logNote, 0, self::MAX_NOTE_LENGTH, 'UTF-8'),
        ]);

        // Notifikasi untuk pelanggan pada meja terkait.
        $this->notifications->createOnce([
            'target_role' => null,
            'table_id' => $tableId > 0 ? $tableId : null,
            'order_id' => $orderId,
            'category' => 'Status pesanan',
            'message' => 'Pesanan ' . $orderNo . ' sekarang: ' . $cleanTarget,
            'event_key' => 'order:' . $orderId . ':status:' . $cleanTarget . ':table:' . $tableId,
        ]);

        // Notifikasi untuk Kasir saat pesanan Siap atau Selesai.
        if (in_array($cleanTarget, ['Siap', 'Selesai'], true)) {
            $this->notifications->createOnce([
                'target_role' => User::ROLE_KASIR,
                'table_id' => $tableId > 0 ? $tableId : null,
                'order_id' => $orderId,
                'category' => 'Status pesanan',
                'message' => 'Pesanan ' . $orderNo . ' (meja ' . $tableCode . ') berstatus ' . $cleanTarget,
                'event_key' => 'order:' . $orderId . ':status:' . $cleanTarget . ':role:Kasir',
            ]);
        }

        // Notifikasi untuk Admin saat pesanan Selesai diproses dapur.
        if ($cleanTarget === 'Selesai') {
            $this->notifications->createOnce([
                'target_role' => User::ROLE_ADMIN,
                'table_id' => $tableId > 0 ? $tableId : null,
                'order_id' => $orderId,
                'category' => 'Status pesanan',
                'message' => 'Pesanan ' . $orderNo . ' (meja ' . $tableCode . ') selesai disajikan.',
                'event_key' => 'order:' . $orderId . ':status:Selesai:role:Admin',
            ]);
        }

        // Beri tahu antrean Dapur jika perubahan dilakukan oleh Admin.
        if ($actorRole === User::ROLE_ADMIN) {
            $this->notifications->createOnce([
                'target_role' => User::ROLE_DAPUR,
                'table_id' => $tableId > 0 ? $tableId : null,
                'order_id' => $orderId,
                'category' => 'Pembaruan admin',
                'message' => 'Admin memperbarui ' . $orderNo . ' (meja ' . $tableCode . ') ke ' . $cleanTarget,
                'event_key' => 'order:' . $orderId . ':status:' . $cleanTarget . ':admin-update:Dapur',
            ]);
        }

        $sessionClosed = false;
        if ($cleanTarget === 'Selesai') {
            $sessionId = (int) ($updated['session_id'] ?? 0);
            if ($sessionId > 0) {
                $sessionClosed = $this->tables->closeSessionIfComplete($sessionId);
            }
        }

        return [
            'ok' => true,
            'status' => 200,
            'session_closed' => $sessionClosed,
            'data' => $this->hydrateOrder($updated, $tableMap, true),
        ];
    }

    /**
     * Membatalkan pesanan oleh Dapur/Admin selama status masih 'Menunggu' dan belum dibayar.
     * Wajib menyertakan alasan (3–250 karakter).
     *
     * @return array{ok: bool, status: int, data?: array<string, mixed>, error?: string}
     */
    public function cancelOrder(
        int $orderId,
        string $reason,
        int $actorUserId,
        string $actorRole,
    ): array {
        if ($orderId <= 0) {
            return ['ok' => false, 'status' => 400, 'error' => 'ID pesanan tidak valid.'];
        }

        if (!in_array($actorRole, [User::ROLE_DAPUR, User::ROLE_ADMIN], true)) {
            return ['ok' => false, 'status' => 403, 'error' => 'Anda tidak memiliki izin membatalkan pesanan.'];
        }

        $cleanReason = trim((string) preg_replace('/[\r\n\t]+/', ' ', $reason));
        $reasonLen = mb_strlen($cleanReason, 'UTF-8');
        if ($reasonLen < self::MIN_CANCEL_REASON_LENGTH) {
            return ['ok' => false, 'status' => 422, 'error' => 'Alasan pembatalan wajib diisi (minimal 3 karakter).'];
        }
        if ($reasonLen > self::MAX_NOTE_LENGTH) {
            return ['ok' => false, 'status' => 422, 'error' => 'Alasan pembatalan maksimal 250 karakter.'];
        }

        $order = $this->orders->findById($orderId);
        if ($order === null) {
            return ['ok' => false, 'status' => 404, 'error' => 'Pesanan tidak ditemukan.'];
        }

        $currentStatus = (string) ($order['status'] ?? '');
        if ($currentStatus === 'Dibatalkan') {
            return ['ok' => false, 'status' => 409, 'error' => 'Pesanan ini sudah dibatalkan sebelumnya.'];
        }
        if ($currentStatus !== 'Menunggu') {
            return ['ok' => false, 'status' => 409, 'error' => 'Pesanan hanya dapat dibatalkan selama masih berstatus Menunggu.'];
        }
        if ((string) ($order['payment_status'] ?? 'Belum') === 'Lunas') {
            return ['ok' => false, 'status' => 409, 'error' => 'Pesanan yang sudah dibayar tidak dapat dibatalkan oleh dapur.'];
        }

        $tableMap = $this->buildTableMap();

        $cancelled = $this->orders->transaction(function () use ($orderId, $cleanReason, $actorUserId, $actorRole, $tableMap): ?array {
            $updated = $this->orders->cancelOrderIfWaiting($orderId, $cleanReason, $actorUserId);
            if ($updated === null) {
                return null;
            }

            // Pemeriksaan penutupan otomatis sesi dijalankan setelah transaksi pembatalan commit
            // agar urutan lock dining_tables -> table_sessions -> orders tetap bebas deadlock.

            $tableId = (int) ($updated['table_id'] ?? 0);
            $tableCode = (string) ($tableMap[$tableId]['table_code'] ?? '-');
            $orderNo = (string) ($updated['order_no'] ?? '');

            $logNote = '[' . $actorRole . '] Dibatalkan: ' . $cleanReason;
            $this->orders->createStatusLog([
                'order_id' => $orderId,
                'from_status' => 'Menunggu',
                'to_status' => 'Dibatalkan',
                'changed_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'note' => mb_substr($logNote, 0, self::MAX_NOTE_LENGTH, 'UTF-8'),
            ]);

            $this->notifications->createOnce([
                'target_role' => null,
                'table_id' => $tableId > 0 ? $tableId : null,
                'order_id' => $orderId,
                'category' => 'Pesanan dibatalkan',
                'message' => mb_substr('Pesanan ' . $orderNo . ' dibatalkan oleh dapur. Alasan: ' . $cleanReason, 0, 255, 'UTF-8'),
                'event_key' => 'order:' . $orderId . ':status:Dibatalkan:table:' . $tableId,
            ]);

            $this->notifications->createOnce([
                'target_role' => User::ROLE_KASIR,
                'table_id' => $tableId > 0 ? $tableId : null,
                'order_id' => $orderId,
                'category' => 'Pesanan dibatalkan',
                'message' => mb_substr('Pesanan ' . $orderNo . ' (meja ' . $tableCode . ') dibatalkan & tidak masuk tagihan. Alasan: ' . $cleanReason, 0, 255, 'UTF-8'),
                'event_key' => 'order:' . $orderId . ':status:Dibatalkan:role:Kasir',
            ]);

            $this->notifications->createOnce([
                'target_role' => User::ROLE_ADMIN,
                'table_id' => $tableId > 0 ? $tableId : null,
                'order_id' => $orderId,
                'category' => 'Pesanan dibatalkan',
                'message' => mb_substr('Pesanan ' . $orderNo . ' (meja ' . $tableCode . ') dibatalkan oleh ' . $actorRole . '. Alasan: ' . $cleanReason, 0, 255, 'UTF-8'),
                'event_key' => 'order:' . $orderId . ':status:Dibatalkan:role:Admin',
            ]);

            return $updated;
        });

        if ($cancelled === null) {
            return [
                'ok' => false,
                'status' => 409,
                'error' => 'Status atau pembayaran pesanan sudah berubah. Muat ulang antrean lalu coba lagi.',
            ];
        }

        $sessionClosed = false;
        $sessionId = (int) ($cancelled['session_id'] ?? 0);
        if ($sessionId > 0) {
            $sessionClosed = $this->tables->closeSessionIfComplete($sessionId);
        }

        return [
            'ok' => true,
            'status' => 200,
            'session_closed' => $sessionClosed,
            'data' => $this->hydrateOrder($cancelled, $tableMap, true),
        ];
    }

    /** @return array{ok: bool, status: int, data: array<int, array<string, mixed>>} */
    public function listNotifications(int $limit = 50): array
    {
        return [
            'ok' => true,
            'status' => 200,
            'data' => $this->notifications->listByRole(User::ROLE_DAPUR, $limit),
        ];
    }

    /** @return array{ok: bool, status: int, error?: string} */
    public function markNotificationRead(int $id): array
    {
        if ($id <= 0) {
            return ['ok' => false, 'status' => 400, 'error' => 'ID notifikasi tidak valid.'];
        }

        $updated = $this->notifications->markReadForRole($id, User::ROLE_DAPUR);
        if (!$updated) {
            return ['ok' => false, 'status' => 404, 'error' => 'Notifikasi tidak ditemukan.'];
        }

        return ['ok' => true, 'status' => 200];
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
     * @param array<string, mixed> $order
     * @param array<int, array<string, mixed>> $tableMap
     * @return array<string, mixed>
     */
    private function hydrateOrder(array $order, array $tableMap, bool $includeLogs): array
    {
        $orderId = (int) ($order['id'] ?? 0);
        $tableId = (int) ($order['table_id'] ?? 0);
        $table = $tableMap[$tableId] ?? null;

        $items = $this->orders->listOrderItems($orderId);
        foreach ($items as &$item) {
            $item['addons'] = $this->orders->listOrderItemAddons((int) $item['id']);
        }
        unset($item);

        $status = (string) ($order['status'] ?? '');
        $order['table_code'] = $table !== null ? (string) ($table['table_code'] ?? '') : '';
        $order['table_label'] = $table !== null ? (string) ($table['label'] ?? '') : '';
        $order['next_status'] = self::STATUS_FLOW[$status] ?? null;
        $order['can_cancel'] = $status === 'Menunggu' && (string) ($order['payment_status'] ?? 'Belum') !== 'Lunas';
        $order['items'] = $items;

        if ($includeLogs) {
            $order['logs'] = $this->orders->listStatusLogs($orderId);
        }

        return $order;
    }
}
