<?php

declare(strict_types=1);

namespace App\Helpers;

final class LoginRateLimiter
{
    public const DEFAULT_MAX_ATTEMPTS = 5;
    public const DEFAULT_WINDOW_SECONDS = 900;
    public const DEFAULT_BLOCK_SECONDS = 900;

    private readonly string $storageDir;

    public function __construct(
        string $storageDir,
        private readonly int $maxAttempts = self::DEFAULT_MAX_ATTEMPTS,
        private readonly int $windowSeconds = self::DEFAULT_WINDOW_SECONDS,
        private readonly int $blockSeconds = self::DEFAULT_BLOCK_SECONDS,
    ) {
        $this->storageDir = rtrim($storageDir, '/\\');
    }

    /**
     * Mengecek apakah kombinasi username + IP sedang diblokir.
     *
     * @return array{blocked: bool, attempts: int, remaining_attempts: int, retry_after: int}
     */
    public function status(string $username, string $ipAddress): array
    {
        $now = time();
        $path = $this->filePathFor($username, $ipAddress);
        if ($path === null || !is_file($path)) {
            return $this->emptyStatus();
        }

        $fp = @fopen($path, 'c+');
        if ($fp === false) {
            return $this->emptyStatus();
        }

        try {
            if (!flock($fp, LOCK_SH)) {
                return $this->emptyStatus();
            }

            $record = $this->readRecord($fp);
            if ($record === null) {
                return $this->emptyStatus();
            }

            if ($record['blocked_until'] > $now) {
                return [
                    'blocked' => true,
                    'attempts' => $record['attempts'],
                    'remaining_attempts' => 0,
                    'retry_after' => max(1, $record['blocked_until'] - $now),
                ];
            }

            if ($record['blocked_until'] > 0 && $record['blocked_until'] <= $now) {
                return $this->emptyStatus();
            }

            if (($now - $record['first_attempt_at']) >= $this->windowSeconds) {
                return $this->emptyStatus();
            }

            return [
                'blocked' => false,
                'attempts' => $record['attempts'],
                'remaining_attempts' => max(0, $this->maxAttempts - $record['attempts']),
                'retry_after' => 0,
            ];
        } finally {
            flock($fp, LOCK_UN);
            fclose($fp);
        }
    }

    /**
     * Mencatat satu percobaan login gagal untuk kombinasi username + IP.
     *
     * @return array{blocked: bool, attempts: int, remaining_attempts: int, retry_after: int}
     */
    public function recordFailure(string $username, string $ipAddress): array
    {
        $now = time();
        $path = $this->filePathFor($username, $ipAddress);
        if ($path === null || !$this->ensureStorageDirectory()) {
            return $this->emptyStatus();
        }

        $fp = @fopen($path, 'c+');
        if ($fp === false) {
            Logger::warning('Unable to open login rate limit file');
            return $this->emptyStatus();
        }

        try {
            if (!flock($fp, LOCK_EX)) {
                return $this->emptyStatus();
            }

            $record = $this->readRecord($fp);
            $isExpiredWindow = $record === null
                || ($record['blocked_until'] > 0 && $record['blocked_until'] <= $now)
                || ($record['blocked_until'] === 0 && ($now - $record['first_attempt_at']) >= $this->windowSeconds);

            if ($record !== null && $record['blocked_until'] > $now) {
                return [
                    'blocked' => true,
                    'attempts' => $record['attempts'],
                    'remaining_attempts' => 0,
                    'retry_after' => max(1, $record['blocked_until'] - $now),
                ];
            }

            if ($isExpiredWindow) {
                $attempts = 1;
                $firstAttemptAt = $now;
                $blockedUntil = 0;
            } else {
                $attempts = $record['attempts'] + 1;
                $firstAttemptAt = $record['first_attempt_at'];
                $blockedUntil = 0;
            }

            if ($attempts >= $this->maxAttempts) {
                $blockedUntil = $now + $this->blockSeconds;
            }

            $this->writeRecord($fp, [
                'attempts' => $attempts,
                'first_attempt_at' => $firstAttemptAt,
                'blocked_until' => $blockedUntil,
                'updated_at' => $now,
            ]);

            if ($blockedUntil > $now) {
                return [
                    'blocked' => true,
                    'attempts' => $attempts,
                    'remaining_attempts' => 0,
                    'retry_after' => max(1, $blockedUntil - $now),
                ];
            }

            return [
                'blocked' => false,
                'attempts' => $attempts,
                'remaining_attempts' => max(0, $this->maxAttempts - $attempts),
                'retry_after' => 0,
            ];
        } finally {
            flock($fp, LOCK_UN);
            fclose($fp);
        }
    }

    /**
     * Menghapus hitungan gagal setelah login berhasil.
     */
    public function reset(string $username, string $ipAddress): void
    {
        $path = $this->filePathFor($username, $ipAddress);
        if ($path === null || !is_file($path)) {
            return;
        }

        $fp = @fopen($path, 'c+');
        if ($fp !== false) {
            if (flock($fp, LOCK_EX)) {
                ftruncate($fp, 0);
                fflush($fp);
                flock($fp, LOCK_UN);
            }
            fclose($fp);
        }

        @unlink($path);
    }

    public static function formatWaitMessage(int $retryAfterSeconds): string
    {
        $minutes = max(1, (int) ceil($retryAfterSeconds / 60));
        return sprintf(
            'Terlalu banyak percobaan masuk yang gagal. Coba lagi dalam %d menit.',
            $minutes
        );
    }

    /** @return array{blocked: bool, attempts: int, remaining_attempts: int, retry_after: int} */
    private function emptyStatus(): array
    {
        return [
            'blocked' => false,
            'attempts' => 0,
            'remaining_attempts' => $this->maxAttempts,
            'retry_after' => 0,
        ];
    }

    private function filePathFor(string $username, string $ipAddress): ?string
    {
        $normalizedUser = mb_strtolower(trim($username), 'UTF-8');
        $normalizedIp = trim($ipAddress) !== '' ? trim($ipAddress) : 'unknown';

        if ($normalizedUser === '') {
            return null;
        }

        $key = hash('sha256', $normalizedUser . '|' . $normalizedIp);
        if (preg_match('/^[a-f0-9]{64}$/', $key) !== 1) {
            return null;
        }

        return $this->storageDir . DIRECTORY_SEPARATOR . $key . '.json';
    }

    private function ensureStorageDirectory(): bool
    {
        if (!is_dir($this->storageDir)) {
            if (!@mkdir($this->storageDir, 0750, true) && !is_dir($this->storageDir)) {
                Logger::warning('Failed to create login rate limit directory');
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
     * @return array{attempts: int, first_attempt_at: int, blocked_until: int, updated_at: int}|null
     */
    private function readRecord($fp): ?array
    {
        rewind($fp);
        $raw = stream_get_contents($fp);
        if ($raw === false || trim($raw) === '') {
            return null;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return null;
        }

        $attempts = isset($decoded['attempts']) ? max(0, (int) $decoded['attempts']) : 0;
        $firstAttemptAt = isset($decoded['first_attempt_at']) ? max(0, (int) $decoded['first_attempt_at']) : 0;
        $blockedUntil = isset($decoded['blocked_until']) ? max(0, (int) $decoded['blocked_until']) : 0;
        $updatedAt = isset($decoded['updated_at']) ? max(0, (int) $decoded['updated_at']) : 0;

        if ($attempts === 0 && $blockedUntil === 0) {
            return null;
        }

        return [
            'attempts' => $attempts,
            'first_attempt_at' => $firstAttemptAt,
            'blocked_until' => $blockedUntil,
            'updated_at' => $updatedAt,
        ];
    }

    /**
     * @param resource $fp
     * @param array{attempts: int, first_attempt_at: int, blocked_until: int, updated_at: int} $record
     */
    private function writeRecord($fp, array $record): void
    {
        $json = json_encode($record, JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return;
        }

        rewind($fp);
        ftruncate($fp, 0);
        fwrite($fp, $json);
        fflush($fp);
    }
}
