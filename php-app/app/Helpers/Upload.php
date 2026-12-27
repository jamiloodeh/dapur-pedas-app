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
    private const MENU_SUBDIR = 'menus';
    private const MENU_PUBLIC_PREFIX = '/assets/images/menus/';
    private const LOGO_SUBDIR = 'logo';
    private const LOGO_PUBLIC_PREFIX = '/assets/images/logo/';
    private const STAFF_SUBDIR = 'staff';
    private const STAFF_PUBLIC_PREFIX = '/assets/images/staff/';

    /**
     * Memvalidasi dan menyimpan foto menu secara aman di dalam public/assets/images/menus/.
     *
     * @param array<string, mixed> $file Entri dari $_FILES
     * @return array{ok: bool, path?: string, error?: string}
     */
    public static function saveMenuImage(array $file): array
    {
        return self::saveValidatedImage(
            $file,
            self::MENU_SUBDIR,
            self::MENU_PUBLIC_PREFIX,
            'foto'
        );
    }

    /**
     * Memvalidasi dan menyimpan logo restoran secara aman di dalam public/assets/images/logo/.
     *
     * @param array<string, mixed> $file Entri dari $_FILES
     * @return array{ok: bool, path?: string, error?: string}
     */
    public static function saveRestaurantLogo(array $file): array
    {
        return self::saveValidatedImage(
            $file,
            self::LOGO_SUBDIR,
            self::LOGO_PUBLIC_PREFIX,
            'logo'
        );
    }

    /**
     * Menghapus file logo milik aplikasi secara aman.
     * Hanya menerima path relatif di dalam /assets/images/logo/ dengan nama file heksadesimal acak.
     */
    public static function deleteRestaurantLogo(?string $publicPath): bool
    {
        if ($publicPath === null) {
            return false;
        }

        $clean = trim($publicPath);
        if ($clean === '' || str_contains($clean, "\0")) {
            return false;
        }

        if (preg_match('#^/assets/images/logo/([a-f0-9]{32}\.(?:jpg|png|webp))$#', $clean, $matches) !== 1) {
            return false;
        }

        $filename = $matches[1];
        $root = defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__, 2);
        $publicRoot = realpath($root . '/public');
        if ($publicRoot === false) {
            return false;
        }

        $targetDir = realpath($publicRoot . '/assets/images/' . self::LOGO_SUBDIR);
        if ($targetDir === false || !str_starts_with($targetDir, $publicRoot . DIRECTORY_SEPARATOR)) {
            return false;
        }

        $candidate = realpath($targetDir . DIRECTORY_SEPARATOR . $filename);
        if ($candidate === false || !is_file($candidate) || !str_starts_with($candidate, $targetDir . DIRECTORY_SEPARATOR)) {
            return false;
        }

        return @unlink($candidate);
    }

    /**
     * Memvalidasi dan menyimpan foto profil staf secara aman di dalam public/assets/images/staff/.
     *
     * @param array<string, mixed> $file Entri dari $_FILES
     * @return array{ok: bool, path?: string, error?: string}
     */
    public static function saveStaffPhoto(array $file): array
    {
        return self::saveValidatedImage(
            $file,
            self::STAFF_SUBDIR,
            self::STAFF_PUBLIC_PREFIX,
            'foto profil',
            true
        );
    }

    /**
     * Menghapus file foto profil staf milik aplikasi secara aman.
     * Hanya menerima path relatif di dalam /assets/images/staff/ dengan nama file heksadesimal acak.
     */
    public static function deleteStaffPhoto(?string $publicPath): bool
    {
        if ($publicPath === null) {
            return false;
        }

        $clean = trim($publicPath);
        if ($clean === '' || str_contains($clean, "\0")) {
            return false;
        }

        if (preg_match('#^/assets/images/staff/([a-f0-9]{32}\.(?:jpg|png|webp))$#', $clean, $matches) !== 1) {
            return false;
        }

        $filename = $matches[1];
        $root = defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__, 2);
        $publicRoot = realpath($root . '/public');
        if ($publicRoot === false) {
            return false;
        }

        $targetDir = realpath($publicRoot . '/assets/images/' . self::STAFF_SUBDIR);
        if ($targetDir === false || !str_starts_with($targetDir, $publicRoot . DIRECTORY_SEPARATOR)) {
            return false;
        }

        $candidate = realpath($targetDir . DIRECTORY_SEPARATOR . $filename);
        if ($candidate === false || !is_file($candidate) || !str_starts_with($candidate, $targetDir . DIRECTORY_SEPARATOR)) {
            return false;
        }

        return @unlink($candidate);
    }

    /**
     * Mengembalikan URL foto profil staf dengan query versi filemtime jika file valid dan ada di disk.
     */
    public static function resolveStaffPhotoUrl(?string $publicPath): ?string
    {
        if ($publicPath === null) {
            return null;
        }

        $clean = trim($publicPath);
        if ($clean === '' || str_contains($clean, "\0")) {
            return null;
        }

        if (preg_match('#^/assets/images/staff/([a-f0-9]{32}\.(?:jpg|png|webp))$#', $clean, $matches) !== 1) {
            return null;
        }

        $root = defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__, 2);
        $publicRoot = realpath($root . '/public');
        if ($publicRoot === false) {
            return null;
        }

        $targetDir = realpath($publicRoot . '/assets/images/' . self::STAFF_SUBDIR);
        if ($targetDir === false || !str_starts_with($targetDir, $publicRoot . DIRECTORY_SEPARATOR)) {
            return null;
        }

        $candidate = realpath($targetDir . DIRECTORY_SEPARATOR . $matches[1]);
        if ($candidate === false || !is_file($candidate) || !str_starts_with($candidate, $targetDir . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $clean . '?v=' . (int) filemtime($candidate);
    }

    /**
     * @param array<string, mixed> $file
     * @return array{ok: bool, path?: string, error?: string}
     */
    private static function saveValidatedImage(
        array $file,
        string $subDir,
        string $publicPrefix,
        string $label,
        bool $protectWithHtaccess = false
    ): array {
        $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errorCode === UPLOAD_ERR_INI_SIZE || $errorCode === UPLOAD_ERR_FORM_SIZE) {
            return ['ok' => false, 'error' => 'Ukuran ' . $label . ' maksimal 2 MB.'];
        }
        if ($errorCode !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Upload ' . $label . ' gagal atau file belum dipilih.'];
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);

        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return ['ok' => false, 'error' => 'File ' . $label . ' tidak valid.'];
        }

        if ($size <= 0 || $size > self::MAX_IMAGE_BYTES) {
            return ['ok' => false, 'error' => 'Ukuran ' . $label . ' maksimal 2 MB.'];
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = strtolower((string) $finfo->file($tmpPath));
        if (!isset(self::ALLOWED_MIMES[$mime])) {
            return ['ok' => false, 'error' => 'Format ' . $label . ' harus JPG, PNG, atau WebP.'];
        }

        $imageInfo = @getimagesize($tmpPath);
        if (
            $imageInfo === false
            || (int) ($imageInfo[0] ?? 0) <= 0
            || (int) ($imageInfo[1] ?? 0) <= 0
            || strtolower((string) ($imageInfo['mime'] ?? '')) !== $mime
        ) {
            return ['ok' => false, 'error' => 'Isi file ' . $label . ' bukan gambar JPG, PNG, atau WebP yang valid.'];
        }

        $root = defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__, 2);
        $publicRoot = realpath($root . '/public');
        if ($publicRoot === false) {
            return ['ok' => false, 'error' => 'Direktori public tidak ditemukan.'];
        }

        $targetDir = $publicRoot . '/assets/images/' . $subDir;
        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            return ['ok' => false, 'error' => 'Gagal menyiapkan folder penyimpanan ' . $label . '.'];
        }

        $realTargetDir = realpath($targetDir);
        if ($realTargetDir === false || !str_starts_with($realTargetDir, $publicRoot . DIRECTORY_SEPARATOR)) {
            return ['ok' => false, 'error' => 'Lokasi penyimpanan ' . $label . ' tidak valid.'];
        }

        if (!is_writable($realTargetDir)) {
            return ['ok' => false, 'error' => 'Folder penyimpanan ' . $label . ' tidak dapat ditulis oleh server.'];
        }

        if ($protectWithHtaccess) {
            self::ensureNoScriptHtaccess($realTargetDir);
        }

        $filename = bin2hex(random_bytes(16)) . '.' . self::ALLOWED_MIMES[$mime];
        $destination = $realTargetDir . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($tmpPath, $destination)) {
            return ['ok' => false, 'error' => 'Gagal menyimpan file ' . $label . ' di server.'];
        }

        return [
            'ok' => true,
            'path' => $publicPrefix . $filename,
        ];
    }

    private static function ensureNoScriptHtaccess(string $directory): void
    {
        $htaccessPath = $directory . DIRECTORY_SEPARATOR . '.htaccess';
        if (is_file($htaccessPath)) {
            return;
        }

        $rules = "Options -Indexes\n\n"
            . "<FilesMatch \"\\.(?i:php[0-9]?|phtml|phar|cgi|pl|py|rb|sh|htaccess|htpasswd|svg|html?|xhtml|js|mjs)$\">\n"
            . "    <IfModule mod_authz_core.c>\n"
            . "        Require all denied\n"
            . "    </IfModule>\n"
            . "    <IfModule !mod_authz_core.c>\n"
            . "        Deny from all\n"
            . "    </IfModule>\n"
            . "</FilesMatch>\n\n"
            . "<IfModule mod_php.c>\n"
            . "    php_flag engine off\n"
            . "</IfModule>\n"
            . "<IfModule mod_php7.c>\n"
            . "    php_flag engine off\n"
            . "</IfModule>\n"
            . "<IfModule mod_php8.c>\n"
            . "    php_flag engine off\n"
            . "</IfModule>\n";

        @file_put_contents($htaccessPath, $rules, LOCK_EX);
    }
}
