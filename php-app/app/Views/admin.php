<?php

declare(strict_types=1);

use App\Helpers\Security;

/**
 * Halaman operasional Admin (hanya untuk peran Admin).
 *
 * @var string $csrfToken
 * @var string $restaurantName
 * @var string|null $restaurantLogoUrl
 * @var array<string, mixed> $currentUser
 */
$safeRestaurant = Security::e($restaurantName ?? 'Dapur Pedas');
$rawLogoUrl = isset($restaurantLogoUrl) && is_string($restaurantLogoUrl) ? trim($restaurantLogoUrl) : '';
$hasRestaurantLogo = $rawLogoUrl !== '';
$safeLogoUrl = Security::e($rawLogoUrl);
$safeCsrf = Security::e($csrfToken ?? '');
$safeUserName = Security::e((string) ($currentUser['name'] ?? 'Admin'));
$safeUserRole = Security::e((string) ($currentUser['role'] ?? 'Admin'));
$rawNameParts = preg_split('/\s+/', trim((string) ($currentUser['name'] ?? 'Admin'))) ?: ['A'];
$userInitials = '';
foreach (array_slice($rawNameParts, 0, 2) as $part) {
    $userInitials .= mb_strtoupper(mb_substr($part, 0, 1));
}
$safeInitials = Security::e($userInitials !== '' ? $userInitials : 'A');
$currentUserId = (int) ($currentUser['id'] ?? 0);
$rawUserPhotoUrl = isset($currentUserPhotoUrl) && is_string($currentUserPhotoUrl)
    ? trim($currentUserPhotoUrl)
    : (isset($currentUser['photo_url']) && is_string($currentUser['photo_url']) ? trim($currentUser['photo_url']) : '');
$hasUserPhoto = $rawUserPhotoUrl !== '';
$safeUserPhotoUrl = Security::e($rawUserPhotoUrl);
$userRoleKey = strtolower((string) ($currentUser['role'] ?? 'admin'));
$userRoleAvatarClass = match ($userRoleKey) {
    'admin' => 'is-admin',
    'kasir' => 'is-kasir',
    default => 'is-dapur',
};
?>
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= $safeCsrf ?>">
    <title>Workspace Admin — <?= $safeRestaurant ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&family=Inter:wght@400;500;600;700&family=Roboto+Mono:wght@600&display=swap">
    <link rel="stylesheet" href="/assets/css/admin.css?v=<?= is_file(__DIR__ . '/../../public/assets/css/admin.css') ? (int) filemtime(__DIR__ . '/../../public/assets/css/admin.css') : 1 ?>">
    <link rel="stylesheet" href="/assets/css/pull-to-refresh.css">
    <link rel="stylesheet" href="/assets/css/toast.css">
</head>

<body class="admin-app" data-theme="light" data-restaurant="<?= $safeRestaurant ?>" data-user-id="<?= $currentUserId ?>">
    <div id="nav-scrim" class="scrim no-print" hidden></div>

    <aside id="sidebar" class="sidebar glass-surface no-print" aria-label="Navigasi Admin">
        <div class="sidebar-brand">
            <span id="sidebar-brand-mark" class="brand-mark<?= $hasRestaurantLogo ? ' has-logo' : '' ?>">
                <img id="sidebar-brand-logo" class="brand-logo" data-brand-logo
                    alt="Logo <?= $safeRestaurant ?>"<?= $hasRestaurantLogo ? ' src="' . $safeLogoUrl . '"' : ' hidden' ?>>
                <svg id="sidebar-brand-fallback" class="icon brand-fallback" data-brand-fallback aria-hidden="true"
                    viewBox="0 0 24 24"<?= $hasRestaurantLogo ? ' hidden' : '' ?>>
                    <path
                        d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1zM9 12l2 2 4-4">
                    </path>
                </svg>
            </span>
            <div class="brand-copy">
                <strong id="sidebar-brand-name" class="brand-name"><?= $safeRestaurant ?></strong>
                <span class="brand-role">Workspace Admin</span>
            </div>
            <button type="button" id="close-nav-btn" class="btn btn-icon btn-close-nav" aria-label="Tutup menu">
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                    <path d="M18 6 6 18M6 6l12 12"></path>
                </svg>
            </button>
        </div>

        <button type="button" id="collapse-nav-btn" class="nav-btn nav-collapse-btn" aria-label="Perkecil menu"
            aria-expanded="true" data-tip="Perkecil menu">
            <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                <path d="M11 17l-5-5 5-5M18 17l-5-5 5-5"></path>
            </svg>
            <span id="collapse-nav-label" class="nav-label">Perkecil menu</span>
        </button>

        <div class="sidebar-nav" role="tablist" aria-label="Bagian Admin">
            <span class="nav-group">Ringkasan</span>
            <button type="button" id="tab-dashboard" class="nav-btn is-active" role="tab" aria-selected="true"
                aria-controls="panel-dashboard" data-tab="dashboard">
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                    <path
                        d="M4 3h5a1 1 0 0 1 1 1v7a1 1 0 0 1 -1 1h-5a1 1 0 0 1 -1 -1v-7a1 1 0 0 1 1 -1zM15 3h5a1 1 0 0 1 1 1v3a1 1 0 0 1 -1 1h-5a1 1 0 0 1 -1 -1v-3a1 1 0 0 1 1 -1zM15 12h5a1 1 0 0 1 1 1v7a1 1 0 0 1 -1 1h-5a1 1 0 0 1 -1 -1v-7a1 1 0 0 1 1 -1zM4 16h5a1 1 0 0 1 1 1v3a1 1 0 0 1 -1 1h-5a1 1 0 0 1 -1 -1v-3a1 1 0 0 1 1 -1z">
                    </path>
                </svg>
                <span class="nav-label">Dashboard</span>
            </button>

            <button type="button" id="tab-reports" class="nav-btn" role="tab" aria-selected="false"
                aria-controls="panel-reports" data-tab="reports">
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                    <path d="M3 3v16a2 2 0 0 0 2 2h16M18 17V9M13 17V5M8 17v-3"></path>
                </svg>
                <span class="nav-label">Laporan</span>
            </button>

            <span class="nav-group">Katalog</span>
            <button type="button" id="tab-menus" class="nav-btn" role="tab" aria-selected="false"
                aria-controls="panel-menus" data-tab="menus">
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                    <path
                        d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2M7 2v20M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7">
                    </path>
                </svg>
                <span class="nav-label">Menu</span>
            </button>

            <button type="button" id="tab-categories" class="nav-btn" role="tab" aria-selected="false"
                aria-controls="panel-categories" data-tab="categories">
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                    <path
                        d="M13.172 2a2 2 0 0 1 1.414.586l6.71 6.71a2.4 2.4 0 0 1 0 3.408l-4.592 4.592a2.4 2.4 0 0 1-3.408 0l-6.71-6.71A2 2 0 0 1 6 9.172V3a1 1 0 0 1 1-1zM2 7v6.172a2 2 0 0 0 .586 1.414l6.71 6.71a2.4 2.4 0 0 0 3.191.193M10 6.5a.5.5 0 1 0 1 0a.5.5 0 1 0 -1 0">
                    </path>
                </svg>
                <span class="nav-label">Kategori</span>
            </button>

            <button type="button" id="tab-spice" class="nav-btn" role="tab" aria-selected="false"
                aria-controls="panel-spice" data-tab="spice">
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                    <path
                        d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z">
                    </path>
                </svg>
                <span class="nav-label">Level pedas</span>
            </button>

            <button type="button" id="tab-addons" class="nav-btn" role="tab" aria-selected="false"
                aria-controls="panel-addons" data-tab="addons">
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                    <path d="M2 12a10 10 0 1 0 20 0a10 10 0 1 0 -20 0M8 12h8M12 8v8"></path>
                </svg>
                <span class="nav-label">Add-on</span>
            </button>

            <span class="nav-group">Operasional</span>
            <button type="button" id="tab-tables" class="nav-btn" role="tab" aria-selected="false"
                aria-controls="panel-tables" data-tab="tables">
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                    <path
                        d="M4 3h3a1 1 0 0 1 1 1v3a1 1 0 0 1 -1 1h-3a1 1 0 0 1 -1 -1v-3a1 1 0 0 1 1 -1zM17 3h3a1 1 0 0 1 1 1v3a1 1 0 0 1 -1 1h-3a1 1 0 0 1 -1 -1v-3a1 1 0 0 1 1 -1zM4 16h3a1 1 0 0 1 1 1v3a1 1 0 0 1 -1 1h-3a1 1 0 0 1 -1 -1v-3a1 1 0 0 1 1 -1zM21 16h-3a2 2 0 0 0-2 2v3M21 21v.01M12 7v3a2 2 0 0 1-2 2H7M3 12h.01M12 3h.01M12 16v.01M16 12h1M21 12v.01M12 21v-1">
                    </path>
                </svg>
                <span class="nav-label">Meja &amp; QR</span>
            </button>

            <button type="button" id="tab-staff" class="nav-btn" role="tab" aria-selected="false"
                aria-controls="panel-staff" data-tab="staff">
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                    <path
                        d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M16 3.128a4 4 0 0 1 0 7.744M22 21v-2a4 4 0 0 0-3-3.87M5 7a4 4 0 1 0 8 0a4 4 0 1 0 -8 0">
                    </path>
                </svg>
                <span class="nav-label">Staf</span>
            </button>

            <button type="button" id="tab-settings" class="nav-btn" role="tab" aria-selected="false"
                aria-controls="panel-settings" data-tab="settings">
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                    <path
                        d="M9.671 4.136a2.34 2.34 0 0 1 4.659 0 2.34 2.34 0 0 0 3.319 1.915 2.34 2.34 0 0 1 2.33 4.033 2.34 2.34 0 0 0 0 3.831 2.34 2.34 0 0 1-2.33 4.033 2.34 2.34 0 0 0-3.319 1.915 2.34 2.34 0 0 1-4.659 0 2.34 2.34 0 0 0-3.32-1.915 2.34 2.34 0 0 1-2.33-4.033 2.34 2.34 0 0 0 0-3.831A2.34 2.34 0 0 1 6.35 6.051a2.34 2.34 0 0 0 3.319-1.915M9 12a3 3 0 1 0 6 0a3 3 0 1 0 -6 0">
                    </path>
                </svg>
                <span class="nav-label">Pengaturan</span>
            </button>

            <button type="button" id="tab-notifications" class="nav-btn" role="tab" aria-selected="false"
                aria-controls="panel-notifications" data-tab="notifications">
                <svg class="icon icon-bell" aria-hidden="true" viewBox="0 0 24 24">
                    <path
                        d="M10.268 21a2 2 0 0 0 3.464 0M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326">
                    </path>
                </svg>
                <span class="nav-label">Notifikasi</span>
                <span id="nav-notif-badge" class="count-badge count-badge-magenta" hidden>0</span>
            </button>
        </div>

        <div class="sidebar-footer">
            <div class="user-card">
                <span class="user-avatar <?= $userRoleAvatarClass ?><?= $hasUserPhoto ? ' has-photo' : '' ?>"
                    data-profile-avatar-wrap data-user-role="<?= $safeUserRole ?>">
                    <img class="user-avatar-img" data-profile-avatar decoding="async"
                        alt="Foto profil <?= $safeUserName ?>"<?= $hasUserPhoto ? ' src="' . $safeUserPhotoUrl . '"' : ' hidden' ?>>
                    <span class="user-avatar-initials" data-profile-fallback
                        aria-hidden="true"<?= $hasUserPhoto ? ' hidden' : '' ?>><?= $safeInitials ?></span>
                </span>
                <div class="user-meta">
                    <strong id="sidebar-user-name" class="user-name"><?= $safeUserName ?></strong>
                    <span class="user-role"><?= $safeUserRole ?></span>
                </div>
            </div>
            <button type="button" id="logout-btn" class="btn btn-danger btn-block">
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                    <path d="M16 17l5-5-5-5M21 12H9M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                </svg>
                <span id="logout-label">Keluar</span>
            </button>
        </div>
    </aside>

    <div class="shell no-print">
        <header class="topbar glass-surface">
            <div class="topbar-left">
                <button type="button" id="open-nav-btn" class="btn btn-icon burger-btn" aria-label="Buka menu navigasi"
                    aria-controls="sidebar" aria-expanded="false">
                    <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                        <path d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
                </button>
                <div class="topbar-heading">
                    <h1 id="page-title" class="page-title">Dashboard</h1>
                    <span id="last-updated" class="sync-text" aria-live="polite">Memuat data...</span>
                </div>
            </div>

            <div class="topbar-actions">
                <div id="dash-search-wrap" class="topbar-search">
                    <svg class="icon search-icon" aria-hidden="true" viewBox="0 0 24 24">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="search" id="dash-search" class="topbar-search-input"
                        placeholder="Cari transaksi, customer, meja..." aria-label="Cari transaksi di dashboard">
                </div>

                <button type="button" id="bell-btn" class="header-icon-btn" aria-label="Buka notifikasi"
                    title="Notifikasi" aria-expanded="false" aria-controls="notif-popover">
                    <svg class="icon header-icon icon-bell" aria-hidden="true" viewBox="0 0 24 24">
                        <path d="M10.268 21a2 2 0 0 0 3.464 0"></path>
                        <path
                            d="M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326">
                        </path>
                    </svg>
                    <span id="header-notif-badge" class="header-notif-badge" hidden>0</span>
                </button>

                <button type="button" id="theme-btn" class="header-icon-btn" aria-label="Ganti ke tema gelap"
                    title="Tema terang" aria-pressed="false">
                    <svg class="icon header-icon icon-theme-sun" aria-hidden="true" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="4"></circle>
                        <path
                            d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41">
                        </path>
                    </svg>
                    <svg class="icon header-icon icon-theme-moon" aria-hidden="true" viewBox="0 0 24 24">
                        <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"></path>
                    </svg>
                </button>

                <button type="button" id="topbar-profile-btn"
                    class="topbar-avatar-btn <?= $userRoleAvatarClass ?><?= $hasUserPhoto ? ' has-photo' : '' ?>"
                    data-profile-avatar-wrap data-user-role="<?= $safeUserRole ?>"
                    aria-label="Profil <?= $safeUserName ?> (<?= $safeUserRole ?>)"
                    title="<?= $safeUserName ?> · <?= $safeUserRole ?>">
                    <img class="topbar-avatar-img" data-profile-avatar decoding="async"
                        alt="Foto profil <?= $safeUserName ?>"<?= $hasUserPhoto ? ' src="' . $safeUserPhotoUrl . '"' : ' hidden' ?>>
                    <span class="topbar-avatar-initials" data-profile-fallback
                        aria-hidden="true"<?= $hasUserPhoto ? ' hidden' : '' ?>><?= $safeInitials ?></span>
                </button>
            </div>
        </header>

        <div id="notif-popover" class="np-popover glass-surface no-print" role="dialog" aria-label="Notifikasi" hidden>
            <div class="np-head">
                <strong>Notifikasi</strong>
                <div class="np-head-actions">
                    <button type="button" id="np-mark-all-btn" class="np-btn">Tandai semua</button>
                </div>
            </div>
            <div id="np-list" class="np-list"></div>
            <button type="button" id="np-view-all-btn" class="np-footer-btn">Lihat semua notifikasi</button>
        </div>

        <main class="main-content">
            <!-- TAB 1: DASHBOARD -->
            <section id="panel-dashboard" class="tab-panel" role="tabpanel" aria-labelledby="tab-dashboard">
                <div id="dash-loading" class="empty-state">
                    <span class="spinner" aria-hidden="true"></span>
                    <strong>Memuat ringkasan dashboard...</strong>
                </div>

                <div id="dash-content" class="dash-stack" hidden>
                    <!-- Filter Periode & Rentang Tanggal -->
                    <div class="dash-filter-bar">
                        <div class="dash-period-pills" role="group" aria-label="Filter periode dashboard">
                            <button type="button" class="dash-period-btn is-active" data-dash-period="daily">Hari</button>
                            <button type="button" class="dash-period-btn" data-dash-period="weekly">Minggu</button>
                            <button type="button" class="dash-period-btn" data-dash-period="monthly">Bulan</button>
                            <button type="button" class="dash-period-btn" data-dash-period="yearly">Tahun</button>
                            <button type="button" class="dash-period-btn" data-dash-period="custom">Kustom</button>
                        </div>
                        <button type="button" id="dash-range-btn" class="dash-range-pill"
                            aria-expanded="false" aria-controls="dash-custom-bar" title="Pilih rentang tanggal">
                            <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                <line x1="16" y1="2" x2="16" y2="6"></line>
                                <line x1="8" y1="2" x2="8" y2="6"></line>
                                <line x1="3" y1="10" x2="21" y2="10"></line>
                            </svg>
                            <span id="dash-range-label">-</span>
                        </button>
                    </div>

                    <form id="dash-custom-bar" class="dash-custom-bar" hidden novalidate>
                        <div class="dash-custom-fields">
                            <label class="dash-date-field">
                                <span>Dari</span>
                                <input type="date" id="dash-start-date" class="input-control" aria-label="Tanggal awal">
                            </label>
                            <label class="dash-date-field">
                                <span>Sampai</span>
                                <input type="date" id="dash-end-date" class="input-control" aria-label="Tanggal akhir">
                            </label>
                        </div>
                        <div class="dash-custom-actions">
                            <button type="submit" id="dash-apply-custom-btn" class="btn btn-primary btn-sm">Terapkan</button>
                            <button type="button" id="dash-cancel-custom-btn" class="btn btn-secondary btn-sm">Tutup</button>
                        </div>
                        <p id="dash-custom-error" class="dash-custom-error" role="alert" hidden></p>
                    </form>

                    <!-- 4 Kartu Statistik Utama -->
                    <div class="dash-kpi-grid">
                        <article class="dash-kpi dash-kpi-featured">
                            <span class="dash-kpi-label">Pendapatan</span>
                            <strong id="kpi-revenue" class="dash-kpi-value dash-kpi-money tabular-nums">Rp 0</strong>
                            <span id="kpi-revenue-delta" class="dash-kpi-delta">-</span>
                        </article>

                        <article class="dash-kpi">
                            <span class="dash-kpi-label">Transaksi</span>
                            <strong id="kpi-trx" class="dash-kpi-value tabular-nums">0</strong>
                            <span id="kpi-trx-delta" class="dash-kpi-delta">-</span>
                        </article>

                        <article class="dash-kpi">
                            <span class="dash-kpi-label">Pesanan Aktif</span>
                            <strong id="kpi-active-orders" class="dash-kpi-value tabular-nums">0</strong>
                            <span id="kpi-active-orders-sub" class="dash-kpi-meta">Sedang diproses di dapur</span>
                        </article>

                        <article class="dash-kpi">
                            <span class="dash-kpi-label">Belum Dibayar</span>
                            <strong id="kpi-unpaid" class="dash-kpi-value tabular-nums">0</strong>
                            <span id="kpi-unpaid-sub" class="dash-kpi-meta">Tagihan belum lunas</span>
                        </article>
                    </div>

                    <!-- Grafik Tren Pendapatan (2/3) + Kalender & Meja Aktif (1/3) -->
                    <div class="dash-mid-grid">
                        <article class="panel-card dash-chart-card">
                            <div class="dash-card-head">
                                <div>
                                    <h2 id="dash-chart-title" class="card-section-title">Tren Pendapatan</h2>
                                    <span id="dash-chart-sub" class="dash-card-sub">Berdasarkan transaksi lunas</span>
                                </div>
                                <button type="button" id="dash-chart-expand-btn" class="dash-icon-circle"
                                    aria-label="Buka laporan penjualan lengkap" title="Buka Laporan">
                                    <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
                                        <path d="M7 17L17 7M8 7h9v9"></path>
                                    </svg>
                                </button>
                            </div>
                            <div id="dash-chart-area" class="dash-chart-area">
                                <div id="dash-chart-wrap" class="dash-chart-wrap"></div>
                                <div id="dash-chart-empty" class="empty-inline" hidden>Belum ada pendapatan tercatat pada periode ini.</div>
                            </div>
                        </article>

                        <div class="dash-side-stack">
                            <article class="panel-card dash-cal-card">
                                <div class="dash-cal-head">
                                    <button type="button" id="dash-cal-prev" class="dash-icon-circle"
                                        aria-label="Bulan sebelumnya" title="Bulan sebelumnya">
                                        <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
                                            <path d="M15 18l-6-6 6-6"></path>
                                        </svg>
                                    </button>
                                    <strong id="dash-cal-title" class="dash-cal-title">-</strong>
                                    <button type="button" id="dash-cal-next" class="dash-icon-circle"
                                        aria-label="Bulan berikutnya" title="Bulan berikutnya">
                                        <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
                                            <path d="M9 18l6-6-6-6"></path>
                                        </svg>
                                    </button>
                                </div>
                                <div class="dash-cal-weekdays" aria-hidden="true">
                                    <span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span>
                                </div>
                                <div id="dash-cal-grid" class="dash-cal-grid" role="grid" aria-label="Pilih tanggal dashboard"></div>
                            </article>

                            <article class="panel-card dash-table-ring-card">
                                <div class="dash-ring-copy">
                                    <h2 class="card-section-title">Meja Aktif</h2>
                                    <strong id="kpi-tables" class="dash-ring-count tabular-nums">0 / 0</strong>
                                    <span id="dash-tables-sub" class="dash-card-sub">Meja tersedia sedang digunakan</span>
                                </div>
                                <div class="dash-ring-wrap" aria-hidden="true">
                                    <svg class="dash-ring-svg" viewBox="0 0 84 84">
                                        <circle class="dash-ring-track" cx="42" cy="42" r="34"></circle>
                                        <circle id="dash-table-ring-progress" class="dash-ring-progress" cx="42" cy="42" r="34"></circle>
                                    </svg>
                                    <span id="dash-table-ring-pct" class="dash-ring-pct tabular-nums">0%</span>
                                </div>
                            </article>
                        </div>
                    </div>

                    <!-- Tabel Transaksi Terbaru -->
                    <article class="panel-card dash-recent-card">
                        <div class="dash-card-head">
                            <div>
                                <h2 class="card-section-title">Transaksi Terbaru</h2>
                                <span id="dash-recent-sub" class="dash-card-sub">Transaksi lunas pada periode terpilih</span>
                            </div>
                            <div class="dash-head-actions">
                                <button type="button" id="dash-recent-refresh-btn" class="dash-icon-circle"
                                    aria-label="Muat ulang dashboard" title="Muat ulang">
                                    <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
                                        <path d="M21 12a9 9 0 1 1-2.64-6.36L21 8M21 3v5h-5"></path>
                                    </svg>
                                </button>
                                <button type="button" id="dash-recent-expand-btn" class="dash-icon-circle"
                                    aria-label="Lihat semua transaksi di laporan" title="Lihat Laporan">
                                    <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
                                        <path d="M7 17L17 7M8 7h9v9"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div id="dash-recent-empty" class="empty-inline" hidden>Belum ada transaksi lunas yang cocok pada periode ini.</div>
                        <div id="dash-recent-wrap" class="table-wrap" hidden>
                            <table class="data-table dash-recent-table">
                                <thead>
                                    <tr>
                                        <th>ID Transaksi / Pesanan</th>
                                        <th>Nama Customer</th>
                                        <th>Meja</th>
                                        <th>Waktu</th>
                                        <th class="text-right">Total</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody id="dash-recent-body"></tbody>
                            </table>
                        </div>
                    </article>

                    <!-- Komponen Lama yang Dipertahankan -->
                    <div class="two-col-grid">
                        <article class="panel-card">
                            <h2 class="card-section-title">Antrean Dapur Saat Ini</h2>
                            <div class="queue-mini-grid">
                                <div class="mini-stat">
                                    <span>Menunggu</span>
                                    <strong id="q-menunggu" class="tabular-nums">0</strong>
                                </div>
                                <div class="mini-stat">
                                    <span>Diterima</span>
                                    <strong id="q-diterima" class="tabular-nums">0</strong>
                                </div>
                                <div class="mini-stat">
                                    <span>Diproses</span>
                                    <strong id="q-diproses" class="tabular-nums">0</strong>
                                </div>
                                <div class="mini-stat">
                                    <span>Siap</span>
                                    <strong id="q-siap" class="tabular-nums">0</strong>
                                </div>
                            </div>
                        </article>

                        <article class="panel-card">
                            <h2 id="dash-methods-title" class="card-section-title">Ringkasan Metode Pembayaran</h2>
                            <div id="dash-methods" class="bars-list"></div>
                        </article>
                    </div>

                    <p id="dash-note" class="info-note" hidden></p>
                </div>
            </section>

            <!-- TAB 2: MENU -->
            <section id="panel-menus" class="tab-panel" role="tabpanel" aria-labelledby="tab-menus" hidden>
                <div class="toolbar">
                    <div class="search-wrap">
                        <svg class="icon search-icon" aria-hidden="true" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input type="search" id="menu-search" class="input-control"
                            placeholder="Cari nama atau deskripsi menu..." aria-label="Cari menu">
                    </div>
                    <div class="toolbar-actions">
                        <div class="view-toggle" role="group" aria-label="Pilih tampilan menu">
                            <button type="button" class="btn-vt is-active" data-view-scope="menus" data-view-mode="card"
                                aria-label="Tampilan kartu" aria-pressed="true" data-tip="Kartu">
                                <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
                                    <path d="M4 3h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zM15 3h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1h-5a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zM15 14h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1h-5a1 1 0 0 1-1-1v-5a1 1 0 0 1 1-1zM4 14h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-5a1 1 0 0 1 1-1z"></path>
                                </svg>
                            </button>
                            <button type="button" class="btn-vt" data-view-scope="menus" data-view-mode="list"
                                aria-label="Tampilan daftar" aria-pressed="false" data-tip="Daftar">
                                <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
                                    <path d="M3 5h.01M3 12h.01M3 19h.01M8 5h13M8 12h13M8 19h13"></path>
                                </svg>
                            </button>
                        </div>
                        <button type="button" id="add-menu-btn" class="btn btn-primary">
                            <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                                <path d="M5 12h14M12 5v14"></path>
                            </svg>
                            <span>Tambah Menu</span>
                        </button>
                    </div>
                </div>

                <div id="menu-cat-chips" class="chips-row" role="group" aria-label="Filter kategori menu"></div>

                <div id="menus-loading" class="empty-state" hidden>
                    <span class="spinner" aria-hidden="true"></span>
                    <strong>Memuat katalog menu...</strong>
                </div>

                <div id="menus-empty" class="empty-state" hidden>
                    <strong>Belum ada menu yang cocok</strong>
                    <p>Tambahkan menu baru atau ubah kata kunci pencarian.</p>
                </div>

                <div class="rgw">
                    <div id="menus-grid" class="rg m"></div>
                </div>
            </section>

            <!-- TAB 3: KATEGORI -->
            <section id="panel-categories" class="tab-panel" role="tabpanel" aria-labelledby="tab-categories" hidden>
                <div class="section-bar">
                    <div>
                        <h2 class="section-title">Daftar Kategori</h2>
                        <p class="section-subtitle">Kelompok menu yang ditampilkan kepada pelanggan.</p>
                    </div>
                    <div class="toolbar-actions">
                        <div class="view-toggle" role="group" aria-label="Pilih tampilan kategori">
                            <button type="button" class="btn-vt is-active" data-view-scope="categories" data-view-mode="card"
                                aria-label="Tampilan kartu" aria-pressed="true" data-tip="Kartu">
                                <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
                                    <path d="M4 3h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zM15 3h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1h-5a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zM15 14h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1h-5a1 1 0 0 1-1-1v-5a1 1 0 0 1 1-1zM4 14h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-5a1 1 0 0 1 1-1z"></path>
                                </svg>
                            </button>
                            <button type="button" class="btn-vt" data-view-scope="categories" data-view-mode="list"
                                aria-label="Tampilan daftar" aria-pressed="false" data-tip="Daftar">
                                <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
                                    <path d="M3 5h.01M3 12h.01M3 19h.01M8 5h13M8 12h13M8 19h13"></path>
                                </svg>
                            </button>
                        </div>
                        <button type="button" id="add-category-btn" class="btn btn-primary">
                            <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                                <path d="M5 12h14M12 5v14"></path>
                            </svg>
                            <span>Tambah Kategori</span>
                        </button>
                    </div>
                </div>

                <div id="categories-empty" class="empty-state" hidden>
                    <strong>Belum ada kategori</strong>
                    <p>Tambahkan kategori sebelum membuat menu baru.</p>
                </div>

                <div class="rgw">
                    <div id="categories-grid" class="rg m"></div>
                </div>
            </section>

            <!-- TAB 4: LEVEL PEDAS -->
            <section id="panel-spice" class="tab-panel" role="tabpanel" aria-labelledby="tab-spice" hidden>
                <div class="section-bar">
                    <div>
                        <h2 class="section-title">Level Pedas</h2>
                        <p class="section-subtitle">Pilihan tingkat kepedasan dan tambahan harga.</p>
                    </div>
                    <div class="toolbar-actions">
                        <div class="view-toggle" role="group" aria-label="Pilih tampilan level pedas">
                            <button type="button" class="btn-vt is-active" data-view-scope="spice" data-view-mode="card"
                                aria-label="Tampilan kartu" aria-pressed="true" data-tip="Kartu">
                                <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
                                    <path d="M4 3h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zM15 3h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1h-5a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zM15 14h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1h-5a1 1 0 0 1-1-1v-5a1 1 0 0 1 1-1zM4 14h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-5a1 1 0 0 1 1-1z"></path>
                                </svg>
                            </button>
                            <button type="button" class="btn-vt" data-view-scope="spice" data-view-mode="list"
                                aria-label="Tampilan daftar" aria-pressed="false" data-tip="Daftar">
                                <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
                                    <path d="M3 5h.01M3 12h.01M3 19h.01M8 5h13M8 12h13M8 19h13"></path>
                                </svg>
                            </button>
                        </div>
                        <button type="button" id="add-spice-btn" class="btn btn-primary">
                            <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                                <path d="M5 12h14M12 5v14"></path>
                            </svg>
                            <span>Tambah Level</span>
                        </button>
                    </div>
                </div>

                <div id="spice-empty" class="empty-state" hidden>
                    <strong>Belum ada level pedas</strong>
                    <p>Tambahkan opsi level pedas untuk pelanggan.</p>
                </div>

                <div class="rgw">
                    <div id="spice-grid" class="rg m"></div>
                </div>
            </section>

            <!-- TAB 5: ADD-ON -->
            <section id="panel-addons" class="tab-panel" role="tabpanel" aria-labelledby="tab-addons" hidden>
                <div class="section-bar">
                    <div>
                        <h2 class="section-title">Add-on &amp; Topping</h2>
                        <p class="section-subtitle">Tambahan menu berbayar yang dapat dipilih pelanggan.</p>
                    </div>
                    <div class="toolbar-actions">
                        <div class="view-toggle" role="group" aria-label="Pilih tampilan add-on">
                            <button type="button" class="btn-vt is-active" data-view-scope="addons" data-view-mode="card"
                                aria-label="Tampilan kartu" aria-pressed="true" data-tip="Kartu">
                                <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
                                    <path d="M4 3h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zM15 3h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1h-5a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zM15 14h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1h-5a1 1 0 0 1-1-1v-5a1 1 0 0 1 1-1zM4 14h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-5a1 1 0 0 1 1-1z"></path>
                                </svg>
                            </button>
                            <button type="button" class="btn-vt" data-view-scope="addons" data-view-mode="list"
                                aria-label="Tampilan daftar" aria-pressed="false" data-tip="Daftar">
                                <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
                                    <path d="M3 5h.01M3 12h.01M3 19h.01M8 5h13M8 12h13M8 19h13"></path>
                                </svg>
                            </button>
                        </div>
                        <button type="button" id="add-addon-btn" class="btn btn-primary">
                            <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                                <path d="M5 12h14M12 5v14"></path>
                            </svg>
                            <span>Tambah Add-on</span>
                        </button>
                    </div>
                </div>

                <div id="addons-empty" class="empty-state" hidden>
                    <strong>Belum ada add-on</strong>
                    <p>Tambahkan topping atau add-on untuk melengkapi menu.</p>
                </div>

                <div class="rgw">
                    <div id="addons-grid" class="rg m"></div>
                </div>
            </section>

            <!-- TAB 6: MEJA & QR -->
            <section id="panel-tables" class="tab-panel" role="tabpanel" aria-labelledby="tab-tables" hidden>
                <div class="toolbar">
                    <div class="search-wrap">
                        <svg class="icon search-icon" aria-hidden="true" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input type="search" id="table-search" class="input-control"
                            placeholder="Cari nomor atau label meja..." aria-label="Cari meja">
                    </div>
                    <div class="toolbar-actions">
                        <div class="view-toggle" role="group" aria-label="Pilih tampilan meja">
                            <button type="button" class="btn-vt is-active" data-view-scope="tables" data-view-mode="card"
                                aria-label="Tampilan kartu" aria-pressed="true" data-tip="Kartu">
                                <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
                                    <path d="M4 3h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zM15 3h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1h-5a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zM15 14h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1h-5a1 1 0 0 1-1-1v-5a1 1 0 0 1 1-1zM4 14h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-5a1 1 0 0 1 1-1z"></path>
                                </svg>
                            </button>
                            <button type="button" class="btn-vt" data-view-scope="tables" data-view-mode="list"
                                aria-label="Tampilan daftar" aria-pressed="false" data-tip="Daftar">
                                <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
                                    <path d="M3 5h.01M3 12h.01M3 19h.01M8 5h13M8 12h13M8 19h13"></path>
                                </svg>
                            </button>
                        </div>
                        <button type="button" id="print-all-qr-btn" class="btn btn-secondary">
                            <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                                <path d="M6 9V2h12v7"></path>
                                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2">
                                </path>
                                <rect x="6" y="14" width="12" height="8"></rect>
                            </svg>
                            <span>Cetak Semua QR</span>
                        </button>
                        <button type="button" id="add-table-btn" class="btn btn-primary">
                            <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                                <path d="M5 12h14M12 5v14"></path>
                            </svg>
                            <span>Tambah Meja</span>
                        </button>
                    </div>
                </div>

                <div id="tables-loading" class="empty-state" hidden>
                    <span class="spinner" aria-hidden="true"></span>
                    <strong>Memuat daftar meja &amp; QR...</strong>
                </div>

                <div id="tables-empty" class="empty-state" hidden>
                    <strong>Belum ada meja</strong>
                    <p>Tambahkan meja untuk membuat kode QR pemesanan.</p>
                </div>

                <div class="rgw">
                    <div id="tables-grid" class="rg m rg-tables"></div>
                </div>
            </section>

            <!-- TAB 7: STAF -->
            <section id="panel-staff" class="tab-panel" role="tabpanel" aria-labelledby="tab-staff" hidden>
                <div class="toolbar">
                    <div class="search-wrap">
                        <svg class="icon search-icon" aria-hidden="true" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input type="search" id="staff-search" class="input-control"
                            placeholder="Cari nama atau username staf..." aria-label="Cari staf">
                    </div>
                    <div class="toolbar-actions">
                        <div class="view-toggle" role="group" aria-label="Pilih tampilan staf">
                            <button type="button" class="btn-vt is-active" data-view-scope="staff" data-view-mode="card"
                                aria-label="Tampilan kartu" aria-pressed="true" data-tip="Kartu">
                                <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
                                    <path d="M4 3h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zM15 3h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1h-5a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zM15 14h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1h-5a1 1 0 0 1-1-1v-5a1 1 0 0 1 1-1zM4 14h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-5a1 1 0 0 1 1-1z"></path>
                                </svg>
                            </button>
                            <button type="button" class="btn-vt" data-view-scope="staff" data-view-mode="list"
                                aria-label="Tampilan daftar" aria-pressed="false" data-tip="Daftar">
                                <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
                                    <path d="M3 5h.01M3 12h.01M3 19h.01M8 5h13M8 12h13M8 19h13"></path>
                                </svg>
                            </button>
                        </div>
                        <button type="button" id="add-staff-btn" class="btn btn-primary">
                            <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                                <path d="M5 12h14M12 5v14"></path>
                            </svg>
                            <span>Tambah Staf</span>
                        </button>
                    </div>
                </div>

                <div class="chips-row" role="group" aria-label="Filter peran staf">
                    <button type="button" class="chip-btn is-active" data-role-filter="">Semua</button>
                    <button type="button" class="chip-btn" data-role-filter="Admin">Admin</button>
                    <button type="button" class="chip-btn" data-role-filter="Kasir">Kasir</button>
                    <button type="button" class="chip-btn" data-role-filter="Dapur">Dapur</button>
                </div>

                <div id="staff-loading" class="empty-state" hidden>
                    <span class="spinner" aria-hidden="true"></span>
                    <strong>Memuat akun staf...</strong>
                </div>

                <div id="staff-empty" class="empty-state" hidden>
                    <strong>Tidak ada akun staf yang cocok</strong>
                    <p>Tambahkan staf baru atau ubah filter pencarian.</p>
                </div>

                <div class="rgw">
                    <div id="staff-grid" class="rg m rg-staff"></div>
                </div>
            </section>

            <!-- TAB 8: LAPORAN -->
            <section id="panel-reports" class="tab-panel" role="tabpanel" aria-labelledby="tab-reports" hidden>
                <div class="section-bar">
                    <div class="chips-row" role="group" aria-label="Pilih periode laporan">
                        <button type="button" class="chip-btn is-active" data-report-period="daily">Harian</button>
                        <button type="button" class="chip-btn" data-report-period="weekly">Mingguan</button>
                        <button type="button" class="chip-btn" data-report-period="monthly">Bulanan</button>
                    </div>
                    <span id="report-range-label" class="sync-text"></span>
                </div>

                <div id="report-loading" class="empty-state" hidden>
                    <span class="spinner" aria-hidden="true"></span>
                    <strong>Memuat laporan penjualan...</strong>
                </div>

                <div id="report-content" class="stack-lg" hidden>
                    <div class="stats-grid stats-grid-3">
                        <div class="stat-card stat-cyan">
                            <span class="stat-label">Total pendapatan</span>
                            <strong id="rep-revenue" class="stat-value stat-value-money">Rp 0</strong>
                        </div>
                        <div class="stat-card stat-ok">
                            <span class="stat-label">Total transaksi</span>
                            <strong id="rep-trx" class="stat-value">0</strong>
                        </div>
                        <div class="stat-card stat-info">
                            <span class="stat-label">Rata-rata transaksi</span>
                            <strong id="rep-avg" class="stat-value stat-value-money">Rp 0</strong>
                        </div>
                    </div>

                    <div class="two-col-grid">
                        <article class="panel-card">
                            <h2 class="card-section-title">Metode Pembayaran</h2>
                            <div id="rep-methods" class="bars-list"></div>
                        </article>

                        <article class="panel-card">
                            <h2 class="card-section-title">Menu Terlaris</h2>
                            <div id="rep-top-menus" class="rank-list"></div>
                        </article>
                    </div>

                    <article class="panel-card">
                        <h2 class="card-section-title">Daftar Transaksi Lunas</h2>
                        <div id="rep-transactions-empty" class="empty-inline" hidden>Belum ada transaksi lunas pada
                            periode ini.</div>
                        <div id="rep-transactions-wrap" class="table-wrap">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>No. Transaksi</th>
                                        <th>No. Pesanan</th>
                                        <th>Metode</th>
                                        <th>Waktu</th>
                                        <th class="text-right">Total</th>
                                    </tr>
                                </thead>
                                <tbody id="rep-transactions-body"></tbody>
                            </table>
                        </div>
                    </article>

                    <p id="rep-note" class="info-note" hidden></p>
                </div>
            </section>

            <!-- TAB 9: PENGATURAN -->
            <section id="panel-settings" class="tab-panel" role="tabpanel" aria-labelledby="tab-settings" hidden>
                <div id="settings-loading" class="empty-state" hidden>
                    <span class="spinner" aria-hidden="true"></span>
                    <strong>Memuat pengaturan...</strong>
                </div>

                <div id="settings-content" class="settings-shell" hidden>
                    <nav class="settings-nav panel-card" role="tablist" aria-label="Kategori pengaturan">
                        <button type="button" id="set-tab-restoran" class="settings-cat-btn is-active" role="tab"
                            aria-selected="true" aria-controls="settings-cat-restoran" data-settings-cat="restoran">
                            <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
                                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                                <polyline points="9 22 9 12 15 12 15 22"></polyline>
                            </svg>
                            <span>Restoran</span>
                        </button>
                        <button type="button" id="set-tab-struk" class="settings-cat-btn" role="tab"
                            aria-selected="false" aria-controls="settings-cat-struk" data-settings-cat="struk">
                            <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
                                <path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"></path>
                                <path d="M8 8h8M8 12h8M8 16h5"></path>
                            </svg>
                            <span>Struk</span>
                        </button>
                        <button type="button" id="set-tab-akun" class="settings-cat-btn" role="tab"
                            aria-selected="false" aria-controls="settings-cat-akun" data-settings-cat="akun">
                            <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
                                <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                            <span>Akun Saya</span>
                        </button>
                    </nav>

                    <div class="settings-panels">
                        <!-- KATEGORI 1: RESTORAN -->
                        <div id="settings-cat-restoran" class="settings-cat-panel" role="tabpanel"
                            aria-labelledby="set-tab-restoran">
                            <article class="panel-card settings-card">
                                <div class="settings-card-head">
                                    <div>
                                        <h2 class="card-section-title">Logo Restoran</h2>
                                        <p class="settings-card-desc">Logo ditampilkan pada struk pembayaran Kasir. Format JPG, PNG, atau WebP (maks. 2 MB).</p>
                                    </div>
                                </div>
                                <div id="logo-alert" class="alert alert-error" role="alert" hidden></div>
                                <div class="logo-manager">
                                    <div id="logo-preview-frame" class="logo-preview-frame">
                                        <img id="logo-preview-img" class="logo-preview-img" alt="Pratinjau logo restoran" hidden>
                                        <span id="logo-preview-empty" class="logo-preview-empty">
                                            <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                                                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                                <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                                <polyline points="21 15 16 10 5 21"></polyline>
                                            </svg>
                                            <span>Belum ada logo</span>
                                        </span>
                                    </div>
                                    <div class="logo-manager-body">
                                        <input type="file" id="logo-file-input" class="visually-hidden"
                                            accept="image/jpeg,image/png,image/webp">
                                        <p id="logo-file-meta" class="logo-file-meta">Belum ada file logo tersimpan.</p>
                                        <div class="logo-actions">
                                            <label for="logo-file-input" class="btn btn-secondary btn-sm logo-pick-btn">
                                                <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
                                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                                    <polyline points="17 8 12 3 7 8"></polyline>
                                                    <line x1="12" y1="3" x2="12" y2="15"></line>
                                                </svg>
                                                <span id="logo-pick-label">Pilih Logo</span>
                                            </label>
                                            <button type="button" id="logo-upload-btn" class="btn btn-primary btn-sm" disabled>
                                                <span id="logo-upload-spinner" class="spinner spinner-sm" aria-hidden="true" hidden></span>
                                                <span id="logo-upload-label">Simpan Logo</span>
                                            </button>
                                            <button type="button" id="logo-cancel-pick-btn" class="btn btn-secondary btn-sm" hidden>Batal pilih</button>
                                            <button type="button" id="logo-delete-btn" class="btn btn-danger btn-sm" hidden>Hapus Logo</button>
                                        </div>
                                        <p class="field-hint">Perubahan logo baru akan diterapkan ke struk setelah Anda menekan Simpan Logo.</p>
                                    </div>
                                </div>
                            </article>

                            <article class="panel-card settings-card">
                                <div class="settings-card-head">
                                    <div>
                                        <h2 class="card-section-title">Identitas Restoran</h2>
                                        <p class="settings-card-desc">Nama dan alamat utama restoran yang digunakan di seluruh aplikasi dan struk pembayaran.</p>
                                    </div>
                                </div>
                                <form id="settings-form" class="form-stack" novalidate>
                                    <div id="settings-alert" class="alert alert-error" role="alert" hidden></div>
                                    <label class="field-group">
                                        <span class="field-label-row">
                                            <span class="field-label">Nama restoran</span>
                                            <span id="set-name-count" class="char-count tabular-nums">0/120</span>
                                        </span>
                                        <input type="text" id="set-name" class="input-control" maxlength="120" required
                                            placeholder="Contoh: Dapur Pedas">
                                    </label>
                                    <label class="field-group">
                                        <span class="field-label-row">
                                            <span class="field-label">Alamat restoran</span>
                                            <span id="set-address-count" class="char-count tabular-nums">0/255</span>
                                        </span>
                                        <textarea id="set-address" class="input-control textarea-control" rows="3"
                                            maxlength="255" placeholder="Masukkan alamat lengkap restoran"></textarea>
                                    </label>
                                    <div class="settings-form-actions">
                                        <button type="submit" id="settings-save-btn" class="btn btn-primary">
                                            <span id="settings-save-spinner" class="spinner spinner-sm" aria-hidden="true" hidden></span>
                                            <span id="settings-save-label">Simpan Identitas</span>
                                        </button>
                                    </div>
                                </form>
                            </article>
                        </div>

                        <!-- KATEGORI 2: STRUK -->
                        <div id="settings-cat-struk" class="settings-cat-panel" role="tabpanel"
                            aria-labelledby="set-tab-struk" hidden>
                            <div class="struk-layout">
                                <article class="panel-card settings-card">
                                    <div class="settings-card-head">
                                        <div>
                                            <h2 class="card-section-title">Pengaturan Struk</h2>
                                            <p class="settings-card-desc">Sesuaikan informasi yang tercetak pada struk thermal 80 mm di Kasir.</p>
                                        </div>
                                    </div>
                                    <form id="receipt-settings-form" class="form-stack" novalidate>
                                        <div id="receipt-settings-alert" class="alert alert-error" role="alert" hidden></div>

                                        <div class="field-group">
                                            <span class="field-label">Logo pada struk</span>
                                            <div class="receipt-logo-row">
                                                <div id="receipt-logo-thumb-wrap" class="receipt-logo-thumb-wrap">
                                                    <img id="receipt-logo-thumb" class="receipt-logo-thumb" alt="Logo struk" hidden>
                                                    <span id="receipt-logo-thumb-empty" class="receipt-logo-thumb-empty">—</span>
                                                </div>
                                                <div class="receipt-logo-info">
                                                    <span id="receipt-logo-status" class="field-hint">Menggunakan logo dari kategori Restoran.</span>
                                                    <button type="button" id="receipt-manage-logo-btn" class="btn btn-secondary btn-sm">Kelola Logo</button>
                                                </div>
                                            </div>
                                        </div>

                                        <label class="field-group">
                                            <span class="field-label-row">
                                                <span class="field-label">Nama restoran</span>
                                                <span id="receipt-set-name-count" class="char-count tabular-nums">0/120</span>
                                            </span>
                                            <input type="text" id="receipt-set-name" class="input-control" maxlength="120" required
                                                placeholder="Contoh: Dapur Pedas">
                                        </label>

                                        <label class="field-group">
                                            <span class="field-label-row">
                                                <span class="field-label">Alamat restoran</span>
                                                <span id="receipt-set-address-count" class="char-count tabular-nums">0/255</span>
                                            </span>
                                            <textarea id="receipt-set-address" class="input-control textarea-control" rows="2"
                                                maxlength="255" placeholder="Masukkan alamat lengkap restoran"></textarea>
                                        </label>

                                        <label class="field-group">
                                            <span class="field-label-row">
                                                <span class="field-label">Catatan kaki struk</span>
                                                <span id="set-receipt-note-count" class="char-count tabular-nums">0/255</span>
                                            </span>
                                            <textarea id="set-receipt-note" class="input-control textarea-control" rows="3"
                                                maxlength="255" placeholder="Contoh: Terima kasih telah berkunjung!"></textarea>
                                        </label>

                                        <div class="settings-form-actions">
                                            <button type="submit" id="receipt-settings-save-btn" class="btn btn-primary">
                                                <span id="receipt-save-spinner" class="spinner spinner-sm" aria-hidden="true" hidden></span>
                                                <span id="receipt-save-label">Simpan Pengaturan Struk</span>
                                            </button>
                                        </div>
                                    </form>
                                </article>

                                <article class="panel-card settings-card receipt-preview-card">
                                    <div class="settings-card-head">
                                        <div>
                                            <h2 class="card-section-title">Pratinjau Struk 80 mm</h2>
                                            <p class="settings-card-desc">Diperbarui langsung saat Anda mengubah data formulir.</p>
                                        </div>
                                        <span class="preview-badge">PRATINJAU</span>
                                    </div>
                                    <div class="receipt-preview-stage">
                                        <div id="receipt-preview-sheet" class="receipt-sheet receipt-preview-sheet"
                                            aria-label="Pratinjau struk pembayaran 80 mm"></div>
                                    </div>
                                    <p class="field-hint receipt-preview-note">Data contoh hanya untuk pratinjau. Tidak ada transaksi yang dibuat atau disimpan ke database.</p>
                                </article>
                            </div>
                        </div>

                        <!-- KATEGORI 3: AKUN SAYA -->
                        <div id="settings-cat-akun" class="settings-cat-panel" role="tabpanel"
                            aria-labelledby="set-tab-akun" hidden>
                            <div class="settings-account-grid">
                                <article class="panel-card settings-card">
                                    <div class="settings-card-head">
                                        <div>
                                            <h2 class="card-section-title">Profil Saya</h2>
                                            <p class="settings-card-desc">Perbarui nama tampilan akun <?= $safeUserRole ?> yang sedang login.</p>
                                        </div>
                                    </div>
                                    <form id="profile-form" class="form-stack" novalidate>
                                        <div id="profile-alert" class="alert alert-error" role="alert" hidden></div>
                                        <label class="field-group">
                                            <span class="field-label">Nama tampilan</span>
                                            <input type="text" id="prof-name" class="input-control" maxlength="100"
                                                value="<?= $safeUserName ?>" required>
                                        </label>
                                        <div class="field-group">
                                            <span class="field-label">Peran akun</span>
                                            <input type="text" class="input-control" value="<?= $safeUserRole ?>" disabled readonly>
                                        </div>
                                        <div class="settings-form-actions">
                                            <button type="submit" id="profile-save-btn" class="btn btn-primary">
                                                <span id="profile-save-spinner" class="spinner spinner-sm" aria-hidden="true" hidden></span>
                                                <span id="profile-save-label">Simpan Profil</span>
                                            </button>
                                        </div>
                                    </form>
                                </article>

                                <article class="panel-card settings-card">
                                    <div class="settings-card-head">
                                        <div>
                                            <h2 class="card-section-title">Ganti Password Saya</h2>
                                            <p class="settings-card-desc">Gunakan password baru minimal 8 karakter yang sulit ditebak.</p>
                                        </div>
                                    </div>
                                    <form id="password-form" class="form-stack" novalidate>
                                        <div id="password-alert" class="alert alert-error" role="alert" hidden></div>
                                        <label class="field-group">
                                            <span class="field-label">Password lama</span>
                                            <input type="password" id="pw-old" class="input-control" autocomplete="current-password"
                                                required>
                                        </label>
                                        <label class="field-group">
                                            <span class="field-label">Password baru</span>
                                            <input type="password" id="pw-new" class="input-control" autocomplete="new-password"
                                                minlength="8" required>
                                        </label>
                                        <label class="field-group">
                                            <span class="field-label">Konfirmasi password baru</span>
                                            <input type="password" id="pw-confirm" class="input-control" autocomplete="new-password"
                                                minlength="8" required>
                                        </label>
                                        <div class="settings-form-actions">
                                            <button type="submit" id="password-save-btn" class="btn btn-primary">
                                                <span id="password-save-spinner" class="spinner spinner-sm" aria-hidden="true" hidden></span>
                                                <span id="password-save-label">Ubah Password</span>
                                            </button>
                                        </div>
                                    </form>
                                </article>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- TAB 10: NOTIFIKASI -->
            <section id="panel-notifications" class="tab-panel" role="tabpanel" aria-labelledby="tab-notifications"
                hidden>
                <div class="section-bar">
                    <div>
                        <h2 class="section-title">Notifikasi Admin</h2>
                        <p class="section-subtitle">Pemberitahuan pesanan baru, selesai, dan konfirmasi pembayaran.</p>
                    </div>
                    <button type="button" id="mark-all-read-btn" class="btn btn-secondary" disabled>
                        <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                            <path d="M18 6 7 17l-5-5M22 10l-7.5 7.5L13 16"></path>
                        </svg>
                        <span>Tandai semua dibaca</span>
                    </button>
                </div>

                <div id="notif-loading" class="empty-state" hidden>
                    <span class="spinner" aria-hidden="true"></span>
                    <strong>Memuat notifikasi...</strong>
                </div>

                <div id="notif-empty" class="empty-state" hidden>
                    <strong>Belum ada notifikasi</strong>
                    <p>Notifikasi aktivitas restoran akan tampil di sini.</p>
                </div>

                <div id="notif-list" class="notif-list"></div>
            </section>
        </main>
    </div>

    <!-- Shared Drawer Scrim -->
    <div id="drawer-scrim" class="scrim scrim-dialog no-print" hidden></div>

    <!-- Side Form Drawer -->
    <aside id="form-drawer" class="side-drawer no-print" role="dialog" aria-modal="true"
        aria-labelledby="form-drawer-title" hidden>
        <div class="drawer-header">
            <div>
                <p id="form-drawer-subtitle" class="drawer-subtitle">Formulir</p>
                <h2 id="form-drawer-title" class="drawer-title">-</h2>
            </div>
            <button type="button" id="form-drawer-close" class="btn btn-icon" aria-label="Tutup panel">
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                    <path d="M18 6 6 18M6 6l12 12"></path>
                </svg>
            </button>
        </div>

        <form id="entity-form" class="drawer-form" novalidate>
            <div class="drawer-body">
                <div id="form-drawer-alert" class="alert alert-error" role="alert" hidden></div>
                <div id="form-drawer-fields" class="form-stack"></div>
            </div>
            <div class="drawer-footer">
                <button type="submit" id="form-drawer-save" class="btn btn-primary btn-block">
                    <span id="form-drawer-spinner" class="spinner spinner-navy" aria-hidden="true" hidden></span>
                    <span id="form-drawer-save-label">Simpan</span>
                </button>
            </div>
        </form>
    </aside>

    <!-- In-Page Confirmation Dialog -->
    <div id="confirm-scrim" class="scrim scrim-modal no-print" hidden></div>
    <div id="confirm-dialog" class="modal-dialog no-print" role="alertdialog" aria-modal="true"
        aria-labelledby="confirm-title" aria-describedby="confirm-desc" hidden>
        <h2 id="confirm-title" class="modal-title">Konfirmasi</h2>
        <p id="confirm-desc" class="modal-desc"></p>
        <div id="confirm-alert" class="alert alert-error" role="alert" hidden></div>
        <div class="modal-actions">
            <button type="button" id="confirm-cancel-btn" class="btn btn-secondary">Batal</button>
            <button type="button" id="confirm-ok-btn" class="btn btn-danger">Ya, Lanjutkan</button>
        </div>
    </div>

    <!-- Printable QR Area (tampil di layar sebagai preview cetak & saat @media print) -->
    <aside id="qr-print-drawer" class="side-drawer qr-print-drawer" role="dialog" aria-modal="true"
        aria-labelledby="qr-print-title" hidden>
        <div class="drawer-header no-print">
            <div>
                <p class="drawer-subtitle">Pratinjau Cetak QR</p>
                <h2 id="qr-print-title" class="drawer-title">Kode QR Meja</h2>
            </div>
            <button type="button" id="qr-print-close" class="btn btn-icon" aria-label="Tutup pratinjau cetak">
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                    <path d="M18 6 6 18M6 6l12 12"></path>
                </svg>
            </button>
        </div>

        <div class="drawer-body">
            <div id="qr-print-sheet" class="qr-print-sheet"></div>
        </div>

        <div class="drawer-footer receipt-footer-actions no-print">
            <button type="button" id="qr-print-go" class="btn btn-primary">
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                    <path d="M6 9V2h12v7"></path>
                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                    <rect x="6" y="14" width="12" height="8"></rect>
                </svg>
                <span>Cetak Sekarang</span>
            </button>
            <button type="button" id="qr-print-done" class="btn btn-secondary">Tutup</button>
        </div>
    </aside>

    <script src="/assets/js/qrcode.js" defer></script>
    <script src="/assets/js/api-client.js?v=<?= is_file(__DIR__ . '/../../public/assets/js/api-client.js') ? (int) filemtime(__DIR__ . '/../../public/assets/js/api-client.js') : 1 ?>" defer></script>
    <script src="/assets/js/pull-to-refresh.js" defer></script>
    <script src="/assets/js/toast.js" defer></script>
    <script src="/assets/js/admin.js?v=<?= is_file(__DIR__ . '/../../public/assets/js/admin.js') ? (int) filemtime(__DIR__ . '/../../public/assets/js/admin.js') : 1 ?>" defer></script>
</body>

</html>