<?php

declare(strict_types=1);

namespace App\Helpers;

final class Upload
{
    private const MAX_IMAGE_BYTES = 2 * 1024 * 1024; // 2 MB
    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Memvalidasi dan menyimpan foto menu secara aman di dalam public/assets/images/menus/.
     *
     * @param array<string, mixed> $file Entri dari $_FILES
     * @return array{ok: bool, path?: string, error?: string}
     */
    public static function saveMenuImage(array $file): array
    {
        $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errorCode !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Upload foto gagal atau file belum dipilih.'];
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);

        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return ['ok' => false, 'error' => 'File upload tidak valid.'];
        }

        if ($size <= 0 || $size > self::MAX_IMAGE_BYTES) {
            return ['ok' => false, 'error' => 'Ukuran foto maksimal 2 MB.'];
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = strtolower((string) $finfo->file($tmpPath));
        if (!isset(self::ALLOWED_MIMES[$mime])) {
            return ['ok' => false, 'error' => 'Format foto harus JPG, PNG, atau WebP.'];
        }

        $root = defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__, 2);
        $publicRoot = realpath($root . '/public');
        if ($publicRoot === false) {
            return ['ok' => false, 'error' => 'Direktori public tidak ditemukan.'];
        }

        $targetDir = $publicRoot . '/assets/images/menus';
        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            return ['ok' => false, 'error' => 'Gagal menyiapkan folder penyimpanan foto.'];
        }

        $realTargetDir = realpath($targetDir);
        if ($realTargetDir === false || !str_starts_with($realTargetDir, $publicRoot . DIRECTORY_SEPARATOR)) {
            return ['ok' => false, 'error' => 'Lokasi penyimpanan foto tidak valid.'];
        }

        $filename = bin2hex(random_bytes(16)) . '.' . self::ALLOWED_MIMES[$mime];
        $destination = $realTargetDir . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($tmpPath, $destination)) {
            return ['ok' => false, 'error' => 'Gagal menyimpan file foto di server.'];
        }

        return [
            'ok' => true,
            'path' => '/assets/images/menus/' . $filename,
        ];
    }
}
