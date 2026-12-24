-- ============================================================================
-- Seed Data Awal (Sesuai Prototype)
-- Sumber 6 menu: Main.dc.html
-- Sumber kategori, level pedas, add-on, meja, pengaturan: Admin.dc.html & Main.dc.html
--
-- PENTING: Akun staf (users) TIDAK diisi password plaintext di file SQL ini.
-- Buat hash password (minimal 8 karakter) lewat PHP CLI:
--   php -r "echo password_hash('PasswordKuatAnda123', PASSWORD_DEFAULT) . PHP_EOL;"
-- lalu masukkan baris user Admin/Kasir/Dapur ke tabel users secara aman.
-- ============================================================================

INSERT INTO restaurant_settings (name, address, receipt_note)
SELECT 'Dapur Pedas (contoh)', '[ALAMAT RESTORAN]', 'Terima kasih'
WHERE NOT EXISTS (SELECT 1 FROM restaurant_settings);

INSERT INTO categories (name, sort_order, is_active) VALUES
    ('Mi', 1, TRUE),
    ('Camilan', 2, TRUE),
    ('Minuman', 3, TRUE)
ON CONFLICT (name) DO NOTHING;

-- 6 menu awal sesuai Main.dc.html (Es Teh default nonaktif/habis)
INSERT INTO menus (category_id, name, description, price_int, is_active)
SELECT c.id, v.name, v.description, v.price_int, v.is_active
FROM (VALUES
    ('Mi', 'Mi Pedas Original', 'Mi kenyal, ayam cincang, pangsit', 14000, TRUE),
    ('Mi', 'Mi Manis Gurih', 'Tanpa cabai, cocok untuk anak', 13000, TRUE),
    ('Camilan', 'Dimsum Ayam', 'Isi 4, saus sambal terpisah', 12000, TRUE),
    ('Camilan', 'Udang Keju', 'Isi 3, digoreng renyah', 13000, TRUE),
    ('Minuman', 'Es Jeruk', 'Jeruk peras segar', 8000, TRUE),
    ('Minuman', 'Es Teh', 'Teh melati dingin', 5000, FALSE)
) AS v(category_name, name, description, price_int, is_active)
JOIN categories c ON c.name = v.category_name
WHERE NOT EXISTS (
    SELECT 1 FROM menus m WHERE m.name = v.name
);

INSERT INTO spice_levels (name, extra_price_int, sort_order, is_active) VALUES
    ('Tidak pedas', 0, 1, TRUE),
    ('Sedang', 0, 2, TRUE),
    ('Pedas', 0, 3, TRUE),
    ('Ekstra pedas', 2000, 4, TRUE)
ON CONFLICT (name) DO NOTHING;

INSERT INTO addons (name, price_int, is_active) VALUES
    ('Telur', 5000, TRUE),
    ('Pangsit', 4000, TRUE)
ON CONFLICT (name) DO NOTHING;

-- Token QR awal hanya placeholder non-rahasia; pada modul Admin (Tahap 3)
-- token baru di-generate acak secara aman menggunakan random_bytes().
INSERT INTO dining_tables (table_code, label, qr_token, status, is_active) VALUES
    ('03', 'Dekat jendela', 'seed-table-03-replace-in-admin', 'Tersedia', TRUE),
    ('05', 'Tengah', 'seed-table-05-replace-in-admin', 'Tersedia', TRUE),
    ('07', 'Teras', 'seed-table-07-replace-in-admin', 'Tersedia', TRUE),
    ('09', 'Teras', 'seed-table-09-replace-in-admin', 'Tersedia', TRUE)
ON CONFLICT (table_code) DO NOTHING;
