-- =============================================================================
-- 008_table_sessions_reconcile_legacy_mysql.sql
-- Audit READ-ONLY sesi meja lama ('Aktif') pasca perbaikan penutupan otomatis.
--
-- PENTING:
--   File ini sengaja HANYA berisi query SELECT diagnostik (tanpa UPDATE/DELETE
--   massal). Untuk menutup sesi lama yang memenuhi syarat secara aman dan
--   transaksional per sesi (dengan kunci FOR UPDATE & penjagaan meja Nonaktif),
--   backup database lalu jalankan skrip CLI:
--
--     php scripts/close_completed_sessions.php          (dry-run)
--     php scripts/close_completed_sessions.php --apply  (eksekusi aman)
-- =============================================================================

-- 1. Klasifikasi seluruh sesi berstatus 'Aktif' saat ini
SELECT
    ts.id AS session_id,
    ts.table_id,
    dt.table_code,
    dt.status AS table_status,
    ts.opened_at,
    COUNT(o.id) AS total_orders,
    SUM(CASE WHEN o.status = 'Selesai' AND o.payment_status = 'Lunas' THEN 1 ELSE 0 END) AS done_paid_orders,
    SUM(CASE WHEN o.status = 'Dibatalkan' THEN 1 ELSE 0 END) AS cancelled_orders,
    SUM(
        CASE
            WHEN o.id IS NOT NULL
             AND o.status <> 'Dibatalkan'
             AND NOT (o.status = 'Selesai' AND o.payment_status = 'Lunas')
            THEN 1
            ELSE 0
        END
    ) AS incomplete_orders,
    CASE
        WHEN COUNT(o.id) = 0 THEN 'KOSONG'
        WHEN SUM(
            CASE
                WHEN o.id IS NOT NULL
                 AND o.status <> 'Dibatalkan'
                 AND NOT (o.status = 'Selesai' AND o.payment_status = 'Lunas')
                THEN 1
                ELSE 0
            END
        ) > 0 THEN 'MASIH_AKTIF'
        ELSE 'SIAP_DITUTUP'
    END AS status_audit
FROM table_sessions ts
INNER JOIN dining_tables dt ON dt.id = ts.table_id
LEFT JOIN orders o ON o.session_id = ts.id
WHERE ts.status = 'Aktif'
GROUP BY ts.id, ts.table_id, dt.table_code, dt.status, ts.opened_at
ORDER BY status_audit ASC, ts.table_id ASC, ts.id ASC;

-- 2. Deteksi meja yang memiliki lebih dari 1 sesi berstatus 'Aktif' (anomali historis)
SELECT
    ts.table_id,
    dt.table_code,
    COUNT(*) AS active_session_count,
    GROUP_CONCAT(ts.id ORDER BY ts.id ASC) AS active_session_ids
FROM table_sessions ts
INNER JOIN dining_tables dt ON dt.id = ts.table_id
WHERE ts.status = 'Aktif'
GROUP BY ts.table_id, dt.table_code
HAVING COUNT(*) > 1;

-- 3. Deteksi meja berstatus 'Aktif' yang tidak memiliki sesi 'Aktif' sama sekali
SELECT
    dt.id AS table_id,
    dt.table_code,
    dt.status,
    dt.is_active
FROM dining_tables dt
LEFT JOIN table_sessions ts
    ON ts.table_id = dt.id
   AND ts.status = 'Aktif'
WHERE dt.status = 'Aktif'
  AND ts.id IS NULL
ORDER BY dt.table_code ASC;
