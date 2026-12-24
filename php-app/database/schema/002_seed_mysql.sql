-- ============================================================================
-- Seed Data Awal MySQL 8.0+ (Sesuai Prototype)
-- Sumber 6 menu: Main.dc.html
-- Sumber kategori, level pedas, add-on, meja, pengaturan: Admin.dc.html & Main.dc.html
-- Sumber kesetaraan data: 002_seed_postgresql.sql
--
-- PENTING: Akun staf (users) TIDAK diisi password plaintext di file SQL ini.
-- Buat hash password (minimal 8 karakter) lewat PHP CLI:
--   php -r "echo password_hash('PasswordKuatAnda123', PASSWORD_DEFAULT) . PHP_EOL;"
-- lalu masukkan baris user Admin/Kasir/Dapur ke tabel users secara aman.
--
-- File ini aman dijalankan ulang (idempoten): tidak menggandakan data yang
-- sudah ada dan tidak menimpa perubahan data eksisting.
-- ============================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET time_zone = '+00:00';

-- 1. Pengaturan restoran awal (hanya diisi jika tabel masih kosong)
INSERT INTO restaurant_settings (name, address, receipt_note)
SELECT 'Dapur Pedas (contoh)', '[ALAMAT RESTORAN]', 'Terima kasih'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM restaurant_settings);

-- 2. Kategori menu awal (aman dijalankan ulang via UNIQUE uq_categories_name)
INSERT INTO categories (name, sort_order, is_active) VALUES
    ('Mi', 1, 1),
    ('Camilan', 2, 1),
    ('Minuman', 3, 1)
ON DUPLICATE KEY UPDATE name = categories.name;

-- 3. 6 menu awal sesuai Main.dc.html (Es Teh default nonaktif/habis)
--    Tabel menus tidak memiliki UNIQUE(name), sehingga dijaga dengan WHERE NOT EXISTS.
INSERT INTO menus (category_id, name, description, price_int, is_active)
SELECT c.id, v.name, v.description, v.price_int, v.is_active
FROM (
    SELECT 'Mi' AS category_name, 'Mi Pedas Original' AS name, 'Mi kenyal, ayam cincang, pangsit' AS description, 14000 AS price_int, 1 AS is_active
    UNION ALL SELECT 'Mi', 'Mi Manis Gurih', 'Tanpa cabai, cocok untuk anak', 13000, 1
    UNION ALL SELECT 'Camilan', 'Dimsum Ayam', 'Isi 4, saus sambal terpisah', 12000, 1
    UNION ALL SELECT 'Camilan', 'Udang Keju', 'Isi 3, digoreng renyah', 13000, 1
    UNION ALL SELECT 'Minuman', 'Es Jeruk', 'Jeruk peras segar', 8000, 1
    UNION ALL SELECT 'Minuman', 'Es Teh', 'Teh melati dingin', 5000, 0
) AS v
INNER JOIN categories c ON c.name = v.category_name
WHERE NOT EXISTS (
    SELECT 1 FROM menus m WHERE m.name = v.name
);

-- 4. Level pedas awal (aman dijalankan ulang via UNIQUE uq_spice_levels_name)
INSERT INTO spice_levels (name, extra_price_int, sort_order, is_active) VALUES
    ('Tidak pedas', 0, 1, 1),
    ('Sedang', 0, 2, 1),
    ('Pedas', 0, 3, 1),
    ('Ekstra pedas', 2000, 4, 1)
ON DUPLICATE KEY UPDATE name = spice_levels.name;

-- 5. Add-on awal (aman dijalankan ulang via UNIQUE uq_addons_name)
INSERT INTO addons (name, price_int, is_active) VALUES
    ('Telur', 5000, 1),
    ('Pangsit', 4000, 1)
ON DUPLICATE KEY UPDATE name = addons.name;

-- 6. Meja awal (token QR hanya placeholder non-rahasia; pada modul Admin
--    token baru di-generate acak secara aman menggunakan random_bytes()).
INSERT INTO dining_tables (table_code, label, qr_token, status, is_active) VALUES
    ('03', 'Dekat jendela', 'seed-table-03-replace-in-admin', 'Tersedia', 1),
    ('05', 'Tengah', 'seed-table-05-replace-in-admin', 'Tersedia', 1),
    ('07', 'Teras', 'seed-table-07-replace-in-admin', 'Tersedia', 1),
    ('09', 'Teras', 'seed-table-09-replace-in-admin', 'Tersedia', 1)
ON DUPLICATE KEY UPDATE table_code = dining_tables.table_code;
