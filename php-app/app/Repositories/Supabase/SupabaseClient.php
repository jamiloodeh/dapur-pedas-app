<?php

declare(strict_types=1);

namespace App\Repositories\Supabase;

use App\Helpers\Logger;
use RuntimeException;

/**
 * Klien REST API server-side untuk Supabase PostgREST.
 *
 * Catatan arsitektur:
 * - Hanya boleh dipanggil dari kelas Repository di App\Repositories\Supabase\.
 * - Controller dan View dilarang memanggil SupabaseClient secara langsung.
 * - SUPABASE_SERVICE_ROLE_KEY hanya dibaca di server dan tidak pernah dikirim ke browser.
 */
final class SupabaseClient
{
    private string $baseUrl;
    private string $serviceRoleKey;
    private string $schema;
    private int $timeoutSeconds;

    /** @param array<string, mixed> $config */
    public function __construct(array $config)
    {
        $this->baseUrl = rtrim((string) ($config['url'] ?? ''), '/');
        $this->serviceRoleKey = (string) ($config['service_role_key'] ?? '');
        $this->schema = (string) ($config['schema'] ?? 'public');
        $this->timeoutSeconds = max(3, (int) ($config['timeout_seconds'] ?? 15));
    }

    public function isConfigured(): bool
    {
        if ($this->baseUrl === '' || $this->serviceRoleKey === '') {
            return false;
        }

        $parts = parse_url($this->baseUrl);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        return in_array($scheme, ['https', 'http'], true) && $host !== '';
    }

    /**
     * @param array<string, string> $query
     * @return array<int, array<string, mixed>>
     */
    public function select(string $table, array $query = []): array
    {
        return $this->request('GET', $table, $query);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<int, array<string, mixed>>
     */
    public function insert(string $table, array $payload): array
    {
        return $this->request('POST', $table, [], $payload, ['Prefer: return=representation']);
    }

    /**
     * @param array<string, string> $filters
     * @param array<string, mixed> $payload
     * @return array<int, array<string, mixed>>
     */
    public function update(string $table, array $filters, array $payload): array
    {
        if ($filters === []) {
            throw new RuntimeException('Operasi update Supabase wajib memiliki filter.');
        }
        return $this->request('PATCH', $table, $filters, $payload, ['Prefer: return=representation']);
    }

    /**
     * @param array<string, string> $filters
     */
    public function delete(string $table, array $filters): void
    {
        if ($filters === []) {
            throw new RuntimeException('Operasi delete Supabase wajib memiliki filter.');
        }
        $this->request('DELETE', $table, $filters);
    }

    /**
     * @param array<string, string> $query
     * @param array<string, mixed>|null $body
     * @param array<int, string> $extraHeaders
     * @return array<int, array<string, mixed>>
     */
    private function request(
        string $method,
        string $table,
        array $query = [],
        ?array $body = null,
        array $extraHeaders = []
    ): array {
        if (!$this->isConfigured()) {
            throw new RuntimeException('Koneksi Supabase belum dikonfigurasi pada file .env server.');
        }

        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $table)) {
            throw new RuntimeException('Nama tabel Supabase tidak valid.');
        }

        if (!function_exists('curl_init')) {
            throw new RuntimeException('Ekstensi PHP cURL wajib aktif untuk memanggil Supabase REST API.');
        }

        $url = $this->baseUrl . '/rest/v1/' . rawurlencode($table);
        if ($query !== []) {
            $url .= '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        }

        $headers = array_merge([
            'apikey: ' . $this->serviceRoleKey,
            'Authorization: Bearer ' . $this->serviceRoleKey,
            'Accept: application/json',
            'Accept-Profile: ' . $this->schema,
            'Content-Profile: ' . $this->schema,
        ], $extraHeaders);

        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('Gagal menginisialisasi koneksi HTTP ke Supabase.');
        }

        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeoutSeconds,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        ]);

        if ($body !== null) {
            $encoded = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($encoded === false) {
                curl_close($ch);
                throw new RuntimeException('Gagal menyusun payload JSON.');
            }
            $headers[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $encoded);
        }

        $raw = curl_exec($ch);
        $statusCode = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            Logger::error('Supabase HTTP request failed', ['method' => $method, 'table' => $table, 'reason' => $curlError]);
            throw new RuntimeException('Tidak dapat terhubung ke layanan database.');
        }

        if ($statusCode < 200 || $statusCode >= 300) {
            Logger::warning('Supabase returned non-2xx status', [
                'method' => $method,
                'table' => $table,
                'status' => $statusCode,
            ]);
            throw new RuntimeException('Permintaan database ditolak (HTTP ' . $statusCode . ').');
        }

        if ($raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }
}
