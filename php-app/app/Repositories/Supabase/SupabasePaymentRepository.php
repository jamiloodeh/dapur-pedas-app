<?php

declare(strict_types=1);

namespace App\Repositories\Supabase;

use App\Repositories\Contracts\PaymentRepositoryInterface;
use RuntimeException;

/**
 * Implementasi Supabase PostgREST untuk tabel payments.
 *
 * Catatan migrasi MySQL:
 * Saat beralih ke MySQL, bungkus insert payment + update orders dalam
 * satu transaksi SQL (SELECT ... FOR UPDATE) agar tetap atomik.
 */
final class SupabasePaymentRepository implements PaymentRepositoryInterface
{
    private const TABLE = 'payments';
    private const SELECT_FIELDS = 'id,order_id,method,total_int,cash_received_int,change_int,confirmed_by_user_id,confirmed_at';

    /** @var array<int, string> */
    private const ALLOWED_METHODS = ['Tunai', 'QRIS', 'EDC'];

    public function __construct(
        private readonly SupabaseClient $client,
    ) {
    }

    public function findByOrderId(int $orderId): ?array
    {
        if ($orderId <= 0) {
            return null;
        }

        $rows = $this->client->select(self::TABLE, [
            'select' => self::SELECT_FIELDS,
            'order_id' => 'eq.' . $orderId,
            'limit' => '1',
        ]);

        return $rows !== [] ? $this->normalize($rows[0]) : null;
    }

    public function findById(int $paymentId): ?array
    {
        if ($paymentId <= 0) {
            return null;
        }

        $rows = $this->client->select(self::TABLE, [
            'select' => self::SELECT_FIELDS,
            'id' => 'eq.' . $paymentId,
            'limit' => '1',
        ]);

        return $rows !== [] ? $this->normalize($rows[0]) : null;
    }

    public function create(array $paymentData): ?array
    {
        $method = (string) ($paymentData['method'] ?? '');
        if (!in_array($method, self::ALLOWED_METHODS, true)) {
            throw new RuntimeException('Metode pembayaran tidak didukung.');
        }

        $payload = [
            'order_id' => (int) ($paymentData['order_id'] ?? 0),
            'method' => $method,
            'total_int' => (int) ($paymentData['total_int'] ?? 0),
            'cash_received_int' => array_key_exists('cash_received_int', $paymentData) && $paymentData['cash_received_int'] !== null
                ? (int) $paymentData['cash_received_int']
                : null,
            'change_int' => array_key_exists('change_int', $paymentData) && $paymentData['change_int'] !== null
                ? (int) $paymentData['change_int']
                : null,
            'confirmed_by_user_id' => (int) ($paymentData['confirmed_by_user_id'] ?? 0),
            'confirmed_at' => isset($paymentData['confirmed_at']) && is_string($paymentData['confirmed_at'])
                ? $paymentData['confirmed_at']
                : gmdate('c'),
        ];

        try {
            $rows = $this->client->insert(self::TABLE, $payload);
        } catch (RuntimeException $e) {
            // PostgREST mengembalikan HTTP 409 jika melanggar constraint UNIQUE(order_id).
            if (str_contains($e->getMessage(), 'HTTP 409')) {
                return null;
            }
            throw $e;
        }

        return $rows !== [] ? $this->normalize($rows[0]) : null;
    }

    private const PAGE_SIZE = 500;

    public function listPayments(int $limit = 100): array
    {
        $safeLimit = max(1, min(200, $limit));
        $rows = $this->client->select(self::TABLE, [
            'select' => self::SELECT_FIELDS,
            'order' => 'confirmed_at.desc,id.desc',
            'limit' => (string) $safeLimit,
        ]);

        return array_map([$this, 'normalize'], $rows);
    }

    public function listPaymentsInRange(string $startIsoUtc, string $endIsoUtc): array
    {
        $results = [];
        $offset = 0;

        while (true) {
            $batch = $this->client->select(self::TABLE, [
                'select' => self::SELECT_FIELDS,
                'and' => '(confirmed_at.gte.' . $startIsoUtc . ',confirmed_at.lte.' . $endIsoUtc . ')',
                'order' => 'id.asc',
                'limit' => (string) self::PAGE_SIZE,
                'offset' => (string) $offset,
            ]);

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
            'confirmed_at' => (string) ($row['confirmed_at'] ?? ''),
        ];
    }
}
