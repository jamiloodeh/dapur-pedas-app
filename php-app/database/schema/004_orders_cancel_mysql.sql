-- ============================================================================
-- Migrasi Tambahan 004 (Non-Destruktif): Pembatalan Pesanan oleh Dapur
-- Target: MySQL 8.0.16+ (InnoDB / utf8mb4)
-- Proyek: Pemesanan Menu Restoran via QR Code
-- ============================================================================
-- KAPAN DIJALANKAN:
--   - Untuk database BARU: cukup jalankan 001_schema_mysql.sql (perubahan ini
--     sudah termasuk di dalamnya).
--   - Untuk database LAMA yang sudah dibuat dari versi sebelumnya: jalankan
--     file ini SEKALI saja di phpMyAdmin / HeidiSQL / MySQL CLI:
--       USE dapur_pedas;
--       SOURCE /path/ke/php-app/database/schema/004_orders_cancel_mysql.sql;
--
-- RINGKASAN PERUBAHAN (non-destruktif, aman untuk data pesanan lama):
--   1. Tambah 3 kolom NULLABLE pada tabel orders:
--      - cancelled_reason VARCHAR(255) NULL
--      - cancelled_at DATETIME NULL
--      - cancelled_by_user_id BIGINT UNSIGNED NULL (FK ke users.id, ON DELETE SET NULL)
--   2. Tambah indeks idx_orders_cancelled_by_user_id pada orders.
--   3. Perbarui CHECK constraint chk_orders_status agar mengizinkan 'Dibatalkan'.
--   4. Perbarui CHECK constraint chk_order_status_logs_to_status agar mengizinkan 'Dibatalkan'.
--   5. Kolom payment_status tetap ('Belum', 'Lunas'); pesanan berstatus 'Dibatalkan'
--      dikecualikan dari daftar tagihan, pembayaran, KPI belum bayar, dan tidak
--      menghalangi penutupan sesi meja otomatis.
-- ============================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

ALTER TABLE orders
    ADD COLUMN cancelled_reason VARCHAR(255) NULL AFTER total_int,
    ADD COLUMN cancelled_at DATETIME NULL AFTER cancelled_reason,
    ADD COLUMN cancelled_by_user_id BIGINT UNSIGNED NULL AFTER cancelled_at,
    ADD KEY idx_orders_cancelled_by_user_id (cancelled_by_user_id),
    ADD CONSTRAINT fk_orders_cancelled_by_user_id
        FOREIGN KEY (cancelled_by_user_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    DROP CHECK chk_orders_status,
    ADD CONSTRAINT chk_orders_status
        CHECK (status IN ('Menunggu', 'Diterima', 'Diproses', 'Siap', 'Selesai', 'Dibatalkan'));

ALTER TABLE order_status_logs
    DROP CHECK chk_order_status_logs_to_status,
    ADD CONSTRAINT chk_order_status_logs_to_status
        CHECK (to_status IN ('Menunggu', 'Diterima', 'Diproses', 'Siap', 'Selesai', 'Dibatalkan'));
