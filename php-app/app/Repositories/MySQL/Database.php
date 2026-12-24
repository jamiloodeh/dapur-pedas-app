<?php

declare(strict_types=1);

namespace App\Repositories\MySQL;

use App\Helpers\Logger;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

/**
 * Pengelola koneksi PDO MySQL tunggal (InnoDB, utf8mb4, prepared statements asli).
 *
 * Catatan arsitektur:
 * - Hanya boleh dipanggil dari kelas Repository di App\Repositories\MySQL\.
 * - Controller, Service, dan View dilarang mengakses PDO secara langsung.
 * - Kredensial DB hanya dibaca dari konfigurasi server (.env).
 */
final class Database
{
    private ?PDO $pdo = null;

    /** @var array<int, string> */
    private const ALLOWED_CHARSETS = ['utf8mb4', 'utf8'];

    /** @param array<string, mixed> $config */
    public function __construct(
        private readonly array $config,
    ) {
    }

    public function pdo(): PDO
    {
        if ($this->pdo !== null) {
            return $this->pdo;
        }

        if (!extension_loaded('pdo_mysql')) {
            throw new RuntimeException('Ekstensi PHP pdo_mysql wajib aktif untuk koneksi MySQL.');
        }

        $host = trim((string) ($this->config['host'] ?? '127.0.0.1'));
        $port = (int) ($this->config['port'] ?? 3306);
        $database = trim((string) ($this->config['database'] ?? ''));
        $username = (string) ($this->config['username'] ?? '');
        $password = (string) ($this->config['password'] ?? '');
        $charset = strtolower(trim((string) ($this->config['charset'] ?? 'utf8mb4')));
        $timeout = max(2, (int) ($this->config['timeout_seconds'] ?? 5));

        if ($host === '' || $port < 1 || $port > 65535) {
            throw new RuntimeException('Konfigurasi host atau port MySQL tidak valid.');
        }

        if ($database === '' || !preg_match('/^[a-zA-Z0-9_]+$/', $database)) {
            throw new RuntimeException('Nama database MySQL tidak valid.');
        }

        if (!in_array($charset, self::ALLOWED_CHARSETS, true)) {
            $charset = 'utf8mb4';
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $host,
            $port,
            $database,
            $charset,
        );

        try {
            $pdo = new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => $timeout,
            ]);
            // Simpan dan bandingkan seluruh waktu DATETIME secara konsisten dalam UTC.
            $pdo->exec("SET time_zone = '+00:00'");
        } catch (PDOException $e) {
            Logger::error('MySQL connection failed', [
                'code' => (string) $e->getCode(),
                'driver_code' => $e->errorInfo[1] ?? null,
            ]);
            throw new RuntimeException('Tidak dapat terhubung ke database MySQL.');
        }

        $this->pdo = $pdo;
        return $this->pdo;
    }

    public function isConnected(): bool
    {
        try {
            $stmt = $this->pdo()->query('SELECT 1');
            return $stmt !== false;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Menjalankan operasi multi-query secara atomik menggunakan transaksi InnoDB.
     *
     * @template T
     * @param callable(PDO): T $callback
     * @return T
     */
    public function transaction(callable $callback): mixed
    {
        $pdo = $this->pdo();
        $startedHere = false;

        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $startedHere = true;
        }

        try {
            $result = $callback($pdo);
            if ($startedHere && $pdo->inTransaction()) {
                $pdo->commit();
            }
            return $result;
        } catch (Throwable $e) {
            if ($startedHere && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Mendeteksi pelanggaran constraint UNIQUE pada MySQL/MariaDB (error 1062 / ER_DUP_ENTRY).
     */
    public static function isDuplicateKeyException(PDOException $e): bool
    {
        $driverCode = isset($e->errorInfo[1]) ? (int) $e->errorInfo[1] : 0;
        if ($driverCode === 1062) {
            return true;
        }

        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
        return $sqlState === '23000' && stripos($e->getMessage(), 'Duplicate entry') !== false;
    }

    /**
     * Menghasilkan timestamp UTC saat ini dalam format DATETIME MySQL ('Y-m-d H:i:s').
     */
    public static function nowUtcSql(): string
    {
        return gmdate('Y-m-d H:i:s');
    }

    /**
     * Mengubah string tanggal ISO-8601 menjadi format DATETIME UTC MySQL.
     */
    public static function toUtcSql(string $dateTimeString): string
    {
        $utc = new DateTimeZone('UTC');
        $dt = new DateTimeImmutable($dateTimeString, $utc);
        return $dt->setTimezone($utc)->format('Y-m-d H:i:s');
    }

    /**
     * Mengubah nilai DATETIME UTC MySQL menjadi string ISO-8601 UTC ('Y-m-d\TH:i:s\Z')
     * agar kompatibel penuh dengan Service dan frontend yang ada.
     */
    public static function toIsoUtc(?string $mysqlDateTime): string
    {
        if ($mysqlDateTime === null || trim($mysqlDateTime) === '') {
            return '';
        }

        $utc = new DateTimeZone('UTC');
        try {
            $dt = new DateTimeImmutable($mysqlDateTime, $utc);
            return $dt->setTimezone($utc)->format('Y-m-d\TH:i:s\Z');
        } catch (Throwable) {
            return $mysqlDateTime;
        }
    }
}
