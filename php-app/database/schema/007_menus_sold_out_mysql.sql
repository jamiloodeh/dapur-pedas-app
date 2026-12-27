-- ============================================================================
-- Migrasi Tambahan 007 (Non-Destruktif): Status Ketersediaan Menu (is_sold_out)
--   & Log Perubahan Ketersediaan (menu_availability_logs)
-- Target: MySQL 8.0.16+ (InnoDB / utf8mb4_unicode_ci)
-- Proyek: Dapur Pedas — Pemesanan Menu Restoran via QR Code
-- ============================================================================
-- KAPAN DIJALANKAN:
--   - Untuk database BARU: cukup jalankan 001_schema_mysql.sql (kolom dan tabel
--     ini sudah termasuk di dalamnya).
--   - Untuk database LAMA yang sudah berjalan: jalankan file ini SEKALI saja
--     melalui phpMyAdmin / HeidiSQL / MySQL CLI:
--       USE dapur_pedas;
--       SOURCE /path/ke/php-app/database/schema/007_menus_sold_out_mysql.sql;
--
-- RINGKASAN PERUBAHAN (non-destruktif, aman untuk data lama):
--   1. Menambah kolom `is_sold_out TINYINT(1) NOT NULL DEFAULT 0` setelah
--      `is_active` pada tabel `menus`, beserta indeks dan CHECK constraint.
--      - Menu lama dengan `is_active = 0` TIDAK diubah otomatis (tetap
--        nonaktif) dan memiliki `is_sold_out = 0`.
--      - Menu lama dengan `is_active = 1` otomatis dianggap tersedia
--        (`is_sold_out = 0`).
--   2. Membuat tabel `menu_availability_logs` untuk mencatat riwayat setiap
--      perubahan status `is_sold_out` oleh Admin, Kasir, atau Dapur.
--
-- CATATAN INSPEKSI DATA LAMA (opsional, jalankan sebelum migrasi jika perlu):
--   SELECT id, category_id, name, is_active FROM menus WHERE is_active = 0 ORDER BY id ASC;
-- ============================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET time_zone = '+00:00';

-- 1. Tambah kolom is_sold_out pada tabel menus
ALTER TABLE menus
    ADD COLUMN is_sold_out TINYINT(1) NOT NULL DEFAULT 0 AFTER is_active,
    ADD KEY idx_menus_is_sold_out (is_sold_out),
    ADD CONSTRAINT chk_menus_is_sold_out CHECK (is_sold_out IN (0, 1));

-- 2. Buat tabel pencatatan perubahan ketersediaan menu
CREATE TABLE IF NOT EXISTS menu_availability_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    menu_id BIGINT UNSIGNED NOT NULL,
    previous_is_sold_out TINYINT(1) NOT NULL,
    new_is_sold_out TINYINT(1) NOT NULL,
    changed_by_user_id BIGINT UNSIGNED NULL,
    changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_menu_availability_logs_menu_id (menu_id),
    KEY idx_menu_availability_logs_changed_by (changed_by_user_id),
    KEY idx_menu_availability_logs_changed_at (changed_at),
    CONSTRAINT fk_menu_availability_logs_menu_id
        FOREIGN KEY (menu_id) REFERENCES menus (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_menu_availability_logs_changed_by_user_id
        FOREIGN KEY (changed_by_user_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_menu_availability_logs_prev CHECK (previous_is_sold_out IN (0, 1)),
    CONSTRAINT chk_menu_availability_logs_new CHECK (new_is_sold_out IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
