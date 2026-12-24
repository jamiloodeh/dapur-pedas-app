-- ============================================================================
-- Migrasi Tambahan 003 (Non-Destruktif): Deduplikasi Notifikasi via event_key
-- Proyek: Pemesanan Menu Restoran via QR Code
-- ============================================================================
-- Aman untuk data notifikasi lama:
--   1. Kolom event_key bersifat NULLABLE sehingga baris lama tetap valid.
--   2. Unique partial index hanya menegakkan keunikan saat event_key IS NOT NULL,
--      sehingga baris lama (NULL) tidak saling bertabrakan.
--   3. Menjamin deduplikasi aman terhadap proses bersamaan di level database
--      (bukan sekadar pemeriksaan aplikasi sebelum insert).
--
-- Catatan portabilitas MySQL 8.0+:
--   ALTER TABLE notifications ADD COLUMN event_key VARCHAR(120) NULL;
--   CREATE UNIQUE INDEX uq_notifications_event_key ON notifications(event_key);
--   (Pada MySQL, UNIQUE index otomatis mengizinkan banyak nilai NULL.)
-- ============================================================================

ALTER TABLE notifications
    ADD COLUMN IF NOT EXISTS event_key VARCHAR(120) NULL;

CREATE UNIQUE INDEX IF NOT EXISTS uq_notifications_event_key
    ON notifications (event_key)
    WHERE event_key IS NOT NULL;
