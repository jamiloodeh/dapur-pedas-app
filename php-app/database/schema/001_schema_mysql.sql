-- ============================================================================
-- Skema Database MySQL 8.0+ (PDO / InnoDB / utf8mb4)
-- Proyek: Pemesanan Menu Restoran via QR Code
-- Sumber kesetaraan skema:
--   - 001_schema_postgresql.sql (14 tabel, 15 foreign key, indeks, constraint)
--   - 003_notifications_event_key.sql (kolom event_key & unique index)
--   - 007_menus_sold_out_mysql.sql (kolom menus.is_sold_out & tabel menu_availability_logs)
--
-- Cara penggunaan di Laragon / phpMyAdmin / MySQL CLI:
--   CREATE DATABASE IF NOT EXISTS dapur_pedas
--     CHARACTER SET utf8mb4
--     COLLATE utf8mb4_unicode_ci;
--   USE dapur_pedas;
--   SOURCE /path/ke/php-app/database/schema/001_schema_mysql.sql;
--
-- Catatan:
--   - Seluruh nama tabel dan kolom identik dengan schema PostgreSQL asli.
--   - Nilai waktu disimpan dalam UTC (DATETIME) dan koneksi PDO mengatur
--     SET time_zone = '+00:00'.
--   - Pembayaran dilakukan manual melalui kasir (bukan payment gateway).
--   - Seluruh nominal Rupiah disimpan sebagai bilangan bulat (INT).
--   - File ini aman dijalankan ulang (seluruh CREATE TABLE memakai IF NOT EXISTS
--     dan indeks didefinisikan langsung di dalam definisi tabel).
--   - Membutuhkan MySQL 8.0.16+ agar DEFAULT expression pada kolom TEXT dan
--     constraint CHECK ditegakkan penuh oleh database engine.
-- ============================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET time_zone = '+00:00';

-- 1. restaurant_settings
CREATE TABLE IF NOT EXISTS restaurant_settings (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    address VARCHAR(255) NOT NULL DEFAULT '',
    receipt_note VARCHAR(255) NOT NULL DEFAULT '',
    logo_path VARCHAR(255) NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. users
CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    username VARCHAR(60) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    photo_path VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username),
    CONSTRAINT chk_users_role CHECK (role IN ('Dapur', 'Kasir', 'Admin'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. categories
CREATE TABLE IF NOT EXISTS categories (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(60) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. menus
CREATE TABLE IF NOT EXISTS menus (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(120) NOT NULL,
    description TEXT NOT NULL DEFAULT (''),
    price_int INT NOT NULL,
    image_path VARCHAR(255) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    is_sold_out TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_menus_category_id (category_id),
    KEY idx_menus_is_active (is_active),
    KEY idx_menus_is_sold_out (is_sold_out),
    CONSTRAINT fk_menus_category_id
        FOREIGN KEY (category_id) REFERENCES categories (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_menus_price_int CHECK (price_int > 0),
    CONSTRAINT chk_menus_is_sold_out CHECK (is_sold_out IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. spice_levels
CREATE TABLE IF NOT EXISTS spice_levels (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(60) NOT NULL,
    extra_price_int INT NOT NULL DEFAULT 0,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_spice_levels_name (name),
    CONSTRAINT chk_spice_levels_extra_price_int CHECK (extra_price_int >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. addons
CREATE TABLE IF NOT EXISTS addons (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(80) NOT NULL,
    price_int INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_addons_name (name),
    CONSTRAINT chk_addons_price_int CHECK (price_int >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. dining_tables
CREATE TABLE IF NOT EXISTS dining_tables (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    table_code VARCHAR(20) NOT NULL,
    label VARCHAR(120) NOT NULL DEFAULT '',
    qr_token VARCHAR(64) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Tersedia',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_dining_tables_table_code (table_code),
    UNIQUE KEY uq_dining_tables_qr_token (qr_token),
    CONSTRAINT chk_dining_tables_status CHECK (status IN ('Tersedia', 'Aktif', 'Nonaktif'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. table_sessions
CREATE TABLE IF NOT EXISTS table_sessions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    table_id BIGINT UNSIGNED NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Aktif',
    opened_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    closed_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_table_sessions_table_id (table_id),
    KEY idx_table_sessions_status (status),
    CONSTRAINT fk_table_sessions_table_id
        FOREIGN KEY (table_id) REFERENCES dining_tables (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_table_sessions_status CHECK (status IN ('Aktif', 'Selesai'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. orders
CREATE TABLE IF NOT EXISTS orders (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_no VARCHAR(30) NOT NULL,
    trx_no VARCHAR(30) NOT NULL,
    table_id BIGINT UNSIGNED NOT NULL,
    session_id BIGINT UNSIGNED NOT NULL,
    customer_name VARCHAR(60) NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Menunggu',
    payment_status VARCHAR(20) NOT NULL DEFAULT 'Belum',
    total_int INT NOT NULL,
    cancelled_reason VARCHAR(255) NULL,
    cancelled_at DATETIME NULL,
    cancelled_by_user_id BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_orders_order_no (order_no),
    UNIQUE KEY uq_orders_trx_no (trx_no),
    KEY idx_orders_table_id (table_id),
    KEY idx_orders_session_id (session_id),
    KEY idx_orders_status (status),
    KEY idx_orders_payment_status (payment_status),
    KEY idx_orders_created_at (created_at),
    KEY idx_orders_cancelled_by_user_id (cancelled_by_user_id),
    CONSTRAINT fk_orders_table_id
        FOREIGN KEY (table_id) REFERENCES dining_tables (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_orders_session_id
        FOREIGN KEY (session_id) REFERENCES table_sessions (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_orders_cancelled_by_user_id
        FOREIGN KEY (cancelled_by_user_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_orders_status CHECK (status IN ('Menunggu', 'Diterima', 'Diproses', 'Siap', 'Selesai', 'Dibatalkan')),
    CONSTRAINT chk_orders_payment_status CHECK (payment_status IN ('Belum', 'Lunas')),
    CONSTRAINT chk_orders_total_int CHECK (total_int >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. order_items
CREATE TABLE IF NOT EXISTS order_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id BIGINT UNSIGNED NOT NULL,
    menu_id BIGINT UNSIGNED NOT NULL,
    menu_name_snapshot VARCHAR(120) NOT NULL,
    spice_level_id BIGINT UNSIGNED NULL,
    spice_name_snapshot VARCHAR(60) NULL,
    spice_extra_int INT NOT NULL DEFAULT 0,
    qty INT NOT NULL,
    unit_price_int INT NOT NULL,
    line_total_int INT NOT NULL,
    note TEXT NOT NULL DEFAULT (''),
    PRIMARY KEY (id),
    KEY idx_order_items_order_id (order_id),
    KEY idx_order_items_menu_id (menu_id),
    KEY idx_order_items_spice_level_id (spice_level_id),
    CONSTRAINT fk_order_items_order_id
        FOREIGN KEY (order_id) REFERENCES orders (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_order_items_menu_id
        FOREIGN KEY (menu_id) REFERENCES menus (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_order_items_spice_level_id
        FOREIGN KEY (spice_level_id) REFERENCES spice_levels (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_order_items_spice_extra_int CHECK (spice_extra_int >= 0),
    CONSTRAINT chk_order_items_qty CHECK (qty > 0),
    CONSTRAINT chk_order_items_unit_price_int CHECK (unit_price_int >= 0),
    CONSTRAINT chk_order_items_line_total_int CHECK (line_total_int >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. order_item_addons
CREATE TABLE IF NOT EXISTS order_item_addons (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_item_id BIGINT UNSIGNED NOT NULL,
    addon_id BIGINT UNSIGNED NULL,
    addon_name_snapshot VARCHAR(80) NOT NULL,
    addon_price_int INT NOT NULL,
    PRIMARY KEY (id),
    KEY idx_order_item_addons_item_id (order_item_id),
    KEY idx_order_item_addons_addon_id (addon_id),
    CONSTRAINT fk_order_item_addons_item_id
        FOREIGN KEY (order_item_id) REFERENCES order_items (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_order_item_addons_addon_id
        FOREIGN KEY (addon_id) REFERENCES addons (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_order_item_addons_addon_price_int CHECK (addon_price_int >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. order_status_logs
CREATE TABLE IF NOT EXISTS order_status_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id BIGINT UNSIGNED NOT NULL,
    from_status VARCHAR(20) NULL,
    to_status VARCHAR(20) NOT NULL,
    changed_by_user_id BIGINT UNSIGNED NULL,
    note VARCHAR(255) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_order_status_logs_order_id (order_id),
    KEY idx_order_status_logs_changed_by_user_id (changed_by_user_id),
    CONSTRAINT fk_order_status_logs_order_id
        FOREIGN KEY (order_id) REFERENCES orders (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_order_status_logs_changed_by_user_id
        FOREIGN KEY (changed_by_user_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_order_status_logs_to_status CHECK (to_status IN ('Menunggu', 'Diterima', 'Diproses', 'Siap', 'Selesai', 'Dibatalkan'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. payments
CREATE TABLE IF NOT EXISTS payments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id BIGINT UNSIGNED NOT NULL,
    method VARCHAR(20) NOT NULL,
    total_int INT NOT NULL,
    cash_received_int INT NULL,
    change_int INT NULL,
    confirmed_by_user_id BIGINT UNSIGNED NOT NULL,
    confirmed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_payments_order_id (order_id),
    KEY idx_payments_method (method),
    KEY idx_payments_confirmed_at (confirmed_at),
    KEY idx_payments_confirmed_by_user_id (confirmed_by_user_id),
    CONSTRAINT fk_payments_order_id
        FOREIGN KEY (order_id) REFERENCES orders (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_payments_confirmed_by_user_id
        FOREIGN KEY (confirmed_by_user_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_payments_method CHECK (method IN ('Tunai', 'QRIS', 'EDC')),
    CONSTRAINT chk_payments_total_int CHECK (total_int >= 0),
    CONSTRAINT chk_payments_cash_received_int CHECK (cash_received_int IS NULL OR cash_received_int >= 0),
    CONSTRAINT chk_payments_change_int CHECK (change_int IS NULL OR change_int >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. notifications (termasuk event_key dari 003_notifications_event_key.sql)
-- Di MySQL 8.0+ InnoDB, UNIQUE KEY pada kolom NULLABLE mengizinkan banyak nilai NULL
-- sekaligus menolak duplikasi nilai event_key non-NULL (error 1062 / SQLSTATE 23000).
CREATE TABLE IF NOT EXISTS notifications (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    target_role VARCHAR(20) NULL,
    table_id BIGINT UNSIGNED NULL,
    order_id BIGINT UNSIGNED NULL,
    category VARCHAR(40) NOT NULL DEFAULT 'Sistem',
    message VARCHAR(255) NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    event_key VARCHAR(120) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_notifications_event_key (event_key),
    KEY idx_notifications_target_role (target_role, is_read),
    KEY idx_notifications_table_id (table_id, is_read),
    KEY idx_notifications_order_id (order_id),
    CONSTRAINT fk_notifications_table_id
        FOREIGN KEY (table_id) REFERENCES dining_tables (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_notifications_order_id
        FOREIGN KEY (order_id) REFERENCES orders (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT chk_notifications_target_role CHECK (target_role IS NULL OR target_role IN ('Dapur', 'Kasir', 'Admin'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. menu_availability_logs (riwayat perubahan status habis/tersedia dari 007_menus_sold_out_mysql.sql)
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

