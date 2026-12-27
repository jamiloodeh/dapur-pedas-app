-- ============================================================================
-- Migrasi Tambahan 006 (Non-Destruktif): Kolom Foto Profil pada Tabel users
-- Target: MySQL 8.0+ / MariaDB (InnoDB / utf8mb4)
-- Proyek: Dapur Pedas — Pemesanan Menu Restoran via QR Code
-- ============================================================================
-- KAPAN DIJALANKAN:
--   - Untuk database BARU: cukup jalankan 001_schema_mysql.sql (kolom ini
--     sudah termasuk di dalamnya).
--   - Untuk database LAMA yang sudah berjalan: jalankan file ini SEKALI saja
--     melalui phpMyAdmin / HeidiSQL / MySQL CLI:
--       USE dapur_pedas;
--       SOURCE /path/ke/php-app/database/schema/006_users_photo_path_mysql.sql;
--
-- RINGKASAN PERUBAHAN (non-destruktif, aman untuk data lama):
--   - Menambah kolom NULLABLE `photo_path VARCHAR(255) NULL` setelah `is_active`
--     pada tabel `users`. Akun staf lama tetap utuh (bernilai NULL) dan dapat
--     login seperti biasa.
-- ============================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

ALTER TABLE users
    ADD COLUMN photo_path VARCHAR(255) NULL AFTER is_active;
