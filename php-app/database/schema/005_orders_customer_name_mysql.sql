-- ============================================================================
-- Migrasi Tambahan 005 (Non-Destruktif): Kolom Nama Customer pada Tabel orders
-- Target: MySQL 8.0+ / MariaDB (InnoDB / utf8mb4)
-- Proyek: Dapur Pedas — Pemesanan Menu Restoran via QR Code
-- ============================================================================
-- KAPAN DIJALANKAN:
--   - Untuk database BARU: cukup jalankan 001_schema_mysql.sql (kolom ini
--     sudah termasuk di dalamnya).
--   - Untuk database LAMA yang sudah berjalan: jalankan file ini SEKALI saja
--     melalui phpMyAdmin / HeidiSQL / MySQL CLI:
--       USE dapur_pedas;
--       SOURCE /path/ke/php-app/database/schema/005_orders_customer_name_mysql.sql;
--
-- RINGKASAN PERUBAHAN (non-destruktif, aman untuk data lama):
--   - Menambah kolom NULLABLE `customer_name VARCHAR(60) NULL` setelah `session_id`
--     pada tabel `orders`. Data pesanan lama tetap utuh (bernilai NULL).
-- ============================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

ALTER TABLE orders
    ADD COLUMN customer_name VARCHAR(60) NULL AFTER session_id;
