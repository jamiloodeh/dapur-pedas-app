<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Pembatas laju pembuatan pesanan beruntun per meja (sliding window berbasis file + flock).
 * Default: maksimal 5 pesanan per 60 detik per table_id.
 */
final class OrderRateLimiter
{
    public const DEFAULT_MAX_ORDERS = 5;
    public const DEFAULT_WINDOW_SECONDS = 60;

    private readonly string $storageDir;

    public function __construct(
        string $storageDir,
        private readonly int $maxOrders = self::DEFAULT_MAX_ORDERS,
        private readonly int $windowSeconds = self::DEFAULT_WINDOW_SECONDS,
    ) {
        $this->storageDir = rtrim($storageDir, '/\\');
    }

    /**
     * Memeriksa dan mencatat satu permintaan pesanan secara atomik untuk satu meja.
     * Menggunakan flock(LOCK_EX) agar permintaan paralel tidak melewati batas.
     *
     * @return array{allowed: bool, count: int, remaining: int, retry_after: int}
     */
    public function consume(int $tableId, ?int $now = null): array
    {
        if ($tableId <= 0) {
            return $this->allowResult(0);
        }

        $currentTime = $now ?? time();
        $path = $this->filePathFor($tableId);
        if ($path === null || !$this->ensureStorageDirectory()) {
            return $this->allowResult(0);
        }

        $fp = @fopen($path, 'c+');
        if ($fp === false) {
            Logger::warning('Unable to open order rate limit file', ['table_id' => $tableId]);
            return $this->allowResult(0);
        }

        try {
            if (!flock($fp, LOCK_EX)) {
                return $this->allowResult(0);
            }

            $timestamps = $this->readTimestamps($fp, $currentTime);

            if (count($timestamps) >= $this->maxOrders) {
                $oldest = min($timestamps);
                $retryAfter = max(1, ($oldest + $this->windowSeconds) - $currentTime);
                $this->writeTimestamps($fp, $timestamps);

                return [
                    'allowed' => false,
                    'count' => count($timestamps),
                    'remaining' => 0,
                    'retry_after' => $retryAfter,
                ];
            }

            $timestamps[] = $currentTime;
            $this->writeTimestamps($fp, $timestamps);

            $count = count($timestamps);
            return [
                'allowed' => true,
                'count' => $count,
                'remaining' => max(0, $this->maxOrders - $count),
                'retry_after' => 0,
            ];
        } finally {
            flock($fp, LOCK_UN);
            fclose($fp);
        }
    }

    public static function formatWaitMessage(int $retryAfterSeconds): string
    {
        $seconds = max(1, $retryAfterSeconds);
        return sprintf(
            'Terlalu banyak pesanan beruntun untuk meja ini (maks. %d pesanan per menit). Silakan tunggu %d detik.',
            self::DEFAULT_MAX_ORDERS,
            $seconds
        );
    }

    /** @return array{allowed: bool, count: int, remaining: int, retry_after: int} */
    private function allowResult(int $count): array
    {
        return [
            'allowed' => true,
            'count' => $count,
            'remaining' => max(0, $this->maxOrders - $count),
            'retry_after' => 0,
        ];
    }

    private function filePathFor(int $tableId): ?string
    {
        $key = hash('sha256', 'order-table|' . $tableId);
        if (preg_match('/^[a-f0-9]{64}$/', $key) !== 1) {
            return null;
        }

        return $this->storageDir . DIRECTORY_SEPARATOR . $key . '.json';
    }

    private function ensureStorageDirectory(): bool
    {
        if (!is_dir($this->storageDir)) {
            if (!@mkdir($this->storageDir, 0750, true) && !is_dir($this->storageDir)) {
                Logger::warning('Failed to create order rate limit directory');
                return false;
            }
        }

        $htaccessPath = $this->storageDir . DIRECTORY_SEPARATOR . '.htaccess';
        if (!is_file($htaccessPath)) {
            @file_put_contents(
                $htaccessPath,
                "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Deny from all\n</IfModule>\n",
                LOCK_EX
            );
        }

        return true;
    }

    /**
     * @param resource $fp
     * @return array<int, int>
     */
    private function readTimestamps($fp, int $currentTime): array
    {
        rewind($fp);
        $raw = stream_get_contents($fp);
        if ($raw === false || trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || !isset($decoded['timestamps']) || !is_array($decoded['timestamps'])) {
            return [];
        }

        $cutoff = $currentTime - $this->windowSeconds;
        $active = [];
        foreach ($decoded['timestamps'] as $ts) {
            $intTs = (int) $ts;
            if ($intTs > $cutoff && $intTs <= ($currentTime + 5)) {
                $active[] = $intTs;
            }
        }

        sort($active);
        return $active;
    }

    /**
     * @param resource $fp
     * @param array<int, int> $timestamps
     */
    private function writeTimestamps($fp, array $timestamps): void
    {
        $json = json_encode(['timestamps' => array_values($timestamps)], JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return;
        }

        rewind($fp);
        ftruncate($fp, 0);
        fwrite($fp, $json);
        fflush($fp);
    }
}
