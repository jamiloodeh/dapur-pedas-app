<?php

declare(strict_types=1);

/**
 * Skrip rekonsiliasi aman untuk menutup sesi meja lama (status 'Aktif')
 * yang seluruh pesanannya sebenarnya sudah (Lunas & Selesai) atau Dibatalkan.
 *
 * Penggunaan (CLI saja, dari direktori php-app):
 *   php scripts/close_completed_sessions.php          # dry-run (hanya laporan)
 *   php scripts/close_completed_sessions.php --apply  # jalankan penutupan via closeSessionIfComplete()
 *
 * Keamanan:
 * - Tidak menjalankan UPDATE massal tanpa pemeriksaan per sesi.
 * - Tidak menghapus riwayat pesanan, pembayaran, atau sesi.
 * - Meja berstatus 'Nonaktif' tetap dipertahankan 'Nonaktif'.
 * - Sesi kosong (0 pesanan) tidak ditutup otomatis; hanya dilaporkan.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Skrip ini hanya dapat dijalankan melalui CLI.');
}

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Repositories\MySQL\Database;
use App\Repositories\MySQL\MySqlTableRepository;

$apply = in_array('--apply', $argv, true);
$dbConfig = require APP_ROOT . '/config/database.php';
$db = new Database($dbConfig);
$tableRepo = new MySqlTableRepository($db);
$pdo = $db->pdo();

echo $apply
    ? "[MODE] APPLY — sesi yang memenuhi syarat akan ditutup satu per satu via closeSessionIfComplete().\n"
    : "[MODE] DRY-RUN — tidak ada perubahan database yang ditulis. Gunakan --apply untuk mengeksekusi.\n";

$stmt = $pdo->query(
    "SELECT
        ts.id AS session_id,
        ts.table_id,
        dt.table_code,
        dt.status AS table_status,
        ts.opened_at,
        COUNT(o.id) AS total_orders,
        SUM(CASE WHEN o.status = 'Dibatalkan' THEN 1 ELSE 0 END) AS cancelled_orders,
        SUM(CASE WHEN o.status = 'Selesai' AND o.payment_status = 'Lunas' THEN 1 ELSE 0 END) AS done_paid_orders,
        SUM(
            CASE
                WHEN o.id IS NOT NULL
                 AND o.status <> 'Dibatalkan'
                 AND NOT (o.status = 'Selesai' AND o.payment_status = 'Lunas')
                THEN 1
                ELSE 0
            END
        ) AS incomplete_orders
     FROM table_sessions ts
     INNER JOIN dining_tables dt ON dt.id = ts.table_id
     LEFT JOIN orders o ON o.session_id = ts.id
     WHERE ts.status = 'Aktif'
     GROUP BY ts.id, ts.table_id, dt.table_code, dt.status, ts.opened_at
     ORDER BY ts.table_id ASC, ts.id ASC"
);

$sessions = $stmt !== false ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

if ($sessions === []) {
    echo "Tidak ada sesi berstatus 'Aktif' yang perlu diaudit.\n";
    exit(0);
}

$activeByTable = [];
foreach ($sessions as $row) {
    $tid = (int) $row['table_id'];
    $activeByTable[$tid] = ($activeByTable[$tid] ?? 0) + 1;
}

$duplicates = array_filter($activeByTable, static fn (int $cnt): bool => $cnt > 1);
if ($duplicates !== []) {
    echo "[PERINGATAN] Ditemukan meja dengan lebih dari satu sesi 'Aktif':\n";
    foreach ($duplicates as $tid => $cnt) {
        echo "  - table_id={$tid}: {$cnt} sesi aktif (periksa manual jika perlu)\n";
    }
}

$eligibleCount = 0;
$activeOrderCount = 0;
$emptyCount = 0;
$closedCount = 0;
$skippedAtApply = 0;

echo "\nDaftar audit sesi 'Aktif':\n";
foreach ($sessions as $row) {
    $sessionId = (int) $row['session_id'];
    $tableCode = (string) $row['table_code'];
    $tableStatus = (string) $row['table_status'];
    $total = (int) $row['total_orders'];
    $cancelled = (int) $row['cancelled_orders'];
    $donePaid = (int) $row['done_paid_orders'];
    $incomplete = (int) $row['incomplete_orders'];

    if ($total === 0) {
        $emptyCount++;
        $label = 'KOSONG';
    } elseif ($incomplete > 0) {
        $activeOrderCount++;
        $label = 'MASIH_AKTIF';
    } else {
        $eligibleCount++;
        $label = 'SIAP_DITUTUP';
    }

    $actionNote = '';
    if ($apply && $label === 'SIAP_DITUTUP') {
        $closed = $tableRepo->closeSessionIfComplete($sessionId);
        if ($closed) {
            $closedCount++;
            $actionNote = ' -> DITUTUP';
        } else {
            $skippedAtApply++;
            $actionNote = ' -> DILEWATI (berubah saat transaksi berjalan)';
        }
    }

    echo sprintf(
        "  [%s] session_id=%d | Meja=%s (%s) | total=%d, selesai_lunas=%d, batal=%d, belum_selesai=%d%s\n",
        $label,
        $sessionId,
        $tableCode,
        $tableStatus,
        $total,
        $donePaid,
        $cancelled,
        $incomplete,
        $actionNote
    );
}

echo "\nRingkasan:\n";
echo "  Total sesi 'Aktif' diaudit : " . count($sessions) . "\n";
echo "  SIAP_DITUTUP               : {$eligibleCount}\n";
echo "  MASIH_AKTIF                : {$activeOrderCount}\n";
echo "  KOSONG (cek manual)        : {$emptyCount}\n";
if ($apply) {
    echo "  Berhasil ditutup           : {$closedCount}\n";
    echo "  Dilewati saat transaksi    : {$skippedAtApply}\n";
} else {
    echo "  Catatan: jalankan dengan --apply setelah memeriksa daftar di atas.\n";
}
