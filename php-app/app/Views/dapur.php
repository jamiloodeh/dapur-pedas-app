<?php

declare(strict_types=1);

use App\Helpers\Security;

/**
 * Halaman operasional Dapur (hanya untuk peran Dapur).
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
$safeUserName = Security::e((string) ($currentUser['name'] ?? 'Staf Dapur'));
$safeUserRole = Security::e((string) ($currentUser['role'] ?? 'Dapur'));
$rawNameParts = preg_split('/\s+/', trim((string) ($currentUser['name'] ?? 'Dapur'))) ?: ['D'];
$userInitials = '';
foreach (array_slice($rawNameParts, 0, 2) as $part) {
    $userInitials .= mb_strtoupper(mb_substr($part, 0, 1));
}
$safeInitials = Security::e($userInitials !== '' ? $userInitials : 'D');
$rawUserPhotoUrl = isset($currentUserPhotoUrl) && is_string($currentUserPhotoUrl)
    ? trim($currentUserPhotoUrl)
    : (isset($currentUser['photo_url']) && is_string($currentUser['photo_url']) ? trim($currentUser['photo_url']) : '');
$hasUserPhoto = $rawUserPhotoUrl !== '';
$safeUserPhotoUrl = Security::e($rawUserPhotoUrl);
$userRoleKey = strtolower((string) ($currentUser['role'] ?? 'dapur'));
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
    <title>Workspace Dapur — <?= $safeRestaurant ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&family=Roboto+Mono:wght@600&display=swap">
    <link rel="stylesheet"
        href="/assets/css/dapur.css?v=<?= filemtime(__DIR__ . '/../../public/assets/css/dapur.css') ?>">
    <link rel="stylesheet"
        href="/assets/css/menu-stock.css?v=<?= filemtime(__DIR__ . '/../../public/assets/css/menu-stock.css') ?>">
    <link rel="stylesheet" href="/assets/css/pull-to-refresh.css">
    <link rel="stylesheet" href="/assets/css/toast.css">
</head>

<body class="kitchen-app" data-theme="dark">
    <div id="nav-scrim" class="scrim" hidden></div>

    <aside id="sidebar" class="sidebar glass-surface" aria-label="Navigasi Dapur">
        <div class="sidebar-brand">
            <span class="brand-mark<?= $hasRestaurantLogo ? ' has-logo' : '' ?>">
                <img class="brand-logo" data-brand-logo
                    alt="Logo <?= $safeRestaurant ?>"<?= $hasRestaurantLogo ? ' src="' . $safeLogoUrl . '"' : ' hidden' ?>>
                <svg class="icon brand-fallback" data-brand-fallback aria-hidden="true"
                    viewBox="0 0 24 24"<?= $hasRestaurantLogo ? ' hidden' : '' ?>>
                    <path
                        d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z">
                    </path>
                </svg>
            </span>
            <div class="brand-copy">
                <strong class="brand-name"><?= $safeRestaurant ?></strong>
                <span class="brand-role">Workspace Dapur</span>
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

        <div class="sidebar-nav" role="tablist" aria-label="Bagian Dapur">
            <button type="button" id="tab-queue" class="nav-btn is-active" role="tab" aria-selected="true"
                aria-controls="panel-queue" data-tab="queue">
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                    <path
                        d="M9 2h6a1 1 0 0 1 1 1v2a1 1 0 0 1 -1 1h-6a1 1 0 0 1 -1 -1v-2a1 1 0 0 1 1 -1zM16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2M12 11h4M12 16h4M8 11h.01M8 16h.01">
                    </path>
                </svg>
                <span class="nav-label">Antrean</span>
                <span id="nav-queue-badge" class="count-badge count-badge-cyan">0</span>
            </button>

            <button type="button" id="tab-history" class="nav-btn" role="tab" aria-selected="false"
                aria-controls="panel-history" data-tab="history">
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                    <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8M3 3v5h5M12 7v5l4 2"></path>
                </svg>
                <span class="nav-label">Riwayat</span>
            </button>

            <button type="button" id="tab-stock" class="nav-btn" role="tab" aria-selected="false"
                aria-controls="panel-stock" data-tab="stock">
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                    <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"></path>
                    <path d="m3.3 7 8.7 5 8.7-5M12 22V12"></path>
                </svg>
                <span class="nav-label">Stok</span>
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
                    <strong class="user-name"><?= $safeUserName ?></strong>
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

    <div class="shell">
        <header class="topbar glass-surface">
            <div class="topbar-left">
                <button type="button" id="open-nav-btn" class="btn btn-icon burger-btn" aria-label="Buka menu navigasi"
                    aria-controls="sidebar" aria-expanded="false">
                    <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                        <path d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
                </button>
                <div class="topbar-heading">
                    <h1 id="page-title" class="page-title">Antrean Dapur</h1>
                    <span id="last-updated" class="sync-text" aria-live="polite">Memuat data...</span>
                </div>
            </div>

            <div class="topbar-actions">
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

                <button type="button" id="theme-btn" class="header-icon-btn" aria-label="Ganti ke tema terang"
                    title="Tema gelap" aria-pressed="true">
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

                <div class="topbar-avatar <?= $userRoleAvatarClass ?><?= $hasUserPhoto ? ' has-photo' : '' ?>"
                    data-profile-avatar-wrap data-user-role="<?= $safeUserRole ?>" role="img"
                    aria-label="Profil <?= $safeUserName ?> (<?= $safeUserRole ?>)"
                    title="<?= $safeUserName ?> · <?= $safeUserRole ?>">
                    <img class="topbar-avatar-img" data-profile-avatar decoding="async"
                        alt="Foto profil <?= $safeUserName ?>"<?= $hasUserPhoto ? ' src="' . $safeUserPhotoUrl . '"' : ' hidden' ?>>
                    <span class="topbar-avatar-initials" data-profile-fallback
                        aria-hidden="true"<?= $hasUserPhoto ? ' hidden' : '' ?>><?= $safeInitials ?></span>
                </div>
            </div>
        </header>

        <div id="notif-popover" class="np-popover glass-surface" role="dialog" aria-label="Notifikasi" hidden>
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
            <!-- TAB 1: ANTREAN -->
            <section id="panel-queue" class="tab-panel" role="tabpanel" aria-labelledby="tab-queue">
                <div class="stats-grid" aria-label="Ringkasan antrean">
                    <button type="button" class="stat-card is-active" data-status-filter="">
                        <span class="stat-label">Aktif</span>
                        <strong id="stat-total" class="stat-value">0</strong>
                    </button>
                    <button type="button" class="stat-card stat-warn" data-status-filter="Menunggu">
                        <span class="stat-label">Menunggu</span>
                        <strong id="stat-menunggu" class="stat-value">0</strong>
                    </button>
                    <button type="button" class="stat-card stat-info" data-status-filter="Diterima">
                        <span class="stat-label">Diterima</span>
                        <strong id="stat-diterima" class="stat-value">0</strong>
                    </button>
                    <button type="button" class="stat-card stat-cyan" data-status-filter="Diproses">
                        <span class="stat-label">Diproses</span>
                        <strong id="stat-diproses" class="stat-value">0</strong>
                    </button>
                    <button type="button" class="stat-card stat-ok" data-status-filter="Siap">
                        <span class="stat-label">Siap</span>
                        <strong id="stat-siap" class="stat-value">0</strong>
                    </button>
                </div>

                <div class="toolbar">
                    <div class="search-wrap">
                        <svg class="icon search-icon" aria-hidden="true" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input type="search" id="queue-search" class="input-control"
                            placeholder="Cari nomor pesanan, meja, atau menu..." aria-label="Cari pesanan di antrean">
                    </div>

                    <div class="toolbar-actions">
                        <div class="chips-row" role="group" aria-label="Filter status antrean">
                            <button type="button" class="chip-btn is-active" data-chip-filter="">Semua</button>
                            <button type="button" class="chip-btn" data-chip-filter="Menunggu">Menunggu</button>
                            <button type="button" class="chip-btn" data-chip-filter="Diterima">Diterima</button>
                            <button type="button" class="chip-btn" data-chip-filter="Diproses">Diproses</button>
                            <button type="button" class="chip-btn" data-chip-filter="Siap">Siap</button>
                        </div>
                        <div class="view-toggle" role="group" aria-label="Pilih tampilan antrean">
                            <button type="button" class="btn-vt is-active" data-view-scope="queue" data-view-mode="card"
                                aria-label="Tampilan kartu" aria-pressed="true" data-tip="Kartu" title="Kartu">
                                <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
                                    <path
                                        d="M4 3h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zM15 3h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1h-5a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zM15 14h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1h-5a1 1 0 0 1-1-1v-5a1 1 0 0 1 1-1zM4 14h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-5a1 1 0 0 1 1-1z">
                                    </path>
                                </svg>
                            </button>
                            <button type="button" class="btn-vt" data-view-scope="queue" data-view-mode="list"
                                aria-label="Tampilan daftar" aria-pressed="false" data-tip="Daftar" title="Daftar">
                                <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
                                    <path d="M3 5h.01M3 12h.01M3 19h.01M8 5h13M8 12h13M8 19h13"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div id="queue-loading" class="empty-state">
                    <span class="spinner" aria-hidden="true"></span>
                    <strong>Memuat antrean pesanan...</strong>
                </div>

                <div id="queue-empty" class="empty-state" hidden>
                    <svg class="icon empty-icon" aria-hidden="true" viewBox="0 0 24 24">
                        <path
                            d="M9 2h6a1 1 0 0 1 1 1v2a1 1 0 0 1 -1 1h-6a1 1 0 0 1 -1 -1v-2a1 1 0 0 1 1 -1zM16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2">
                        </path>
                    </svg>
                    <strong id="queue-empty-title">Belum ada pesanan aktif</strong>
                    <p id="queue-empty-desc">Pesanan baru dari pelanggan akan muncul otomatis di sini.</p>
                </div>

                <div id="queue-groups" class="queue-groups"></div>
            </section>

            <!-- TAB 2: RIWAYAT -->
            <section id="panel-history" class="tab-panel" role="tabpanel" aria-labelledby="tab-history" hidden>
                <div class="toolbar">
                    <div class="search-wrap">
                        <svg class="icon search-icon" aria-hidden="true" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input type="search" id="history-search" class="input-control"
                            placeholder="Cari riwayat nomor pesanan atau meja..." aria-label="Cari riwayat pesanan">
                    </div>

                    <div class="toolbar-actions">
                        <div class="view-toggle" role="group" aria-label="Pilih tampilan riwayat">
                            <button type="button" class="btn-vt is-active" data-view-scope="history"
                                data-view-mode="card" aria-label="Tampilan kartu" aria-pressed="true" data-tip="Kartu"
                                title="Kartu">
                                <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
                                    <path
                                        d="M4 3h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zM15 3h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1h-5a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zM15 14h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1h-5a1 1 0 0 1-1-1v-5a1 1 0 0 1 1-1zM4 14h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-5a1 1 0 0 1 1-1z">
                                    </path>
                                </svg>
                            </button>
                            <button type="button" class="btn-vt" data-view-scope="history" data-view-mode="list"
                                aria-label="Tampilan daftar" aria-pressed="false" data-tip="Daftar" title="Daftar">
                                <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
                                    <path d="M3 5h.01M3 12h.01M3 19h.01M8 5h13M8 12h13M8 19h13"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div id="history-loading" class="empty-state" hidden>
                    <span class="spinner" aria-hidden="true"></span>
                    <strong>Memuat riwayat pesanan...</strong>
                </div>

                <div id="history-empty" class="empty-state" hidden>
                    <svg class="icon empty-icon" aria-hidden="true" viewBox="0 0 24 24">
                        <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8M3 3v5h5M12 7v5l4 2"></path>
                    </svg>
                    <strong>Belum ada riwayat pesanan</strong>
                    <p>Pesanan yang sudah Selesai atau Dibatalkan akan tersimpan di halaman ini.</p>
                </div>

                <div id="history-grid" class="orders-grid order-grid"></div>
            </section>

            <!-- TAB 3: NOTIFIKASI -->
            <section id="panel-notifications" class="tab-panel" role="tabpanel" aria-labelledby="tab-notifications"
                hidden>
                <div class="section-bar">
                    <div>
                        <h2 class="section-title">Notifikasi Dapur</h2>
                        <p class="section-subtitle">Daftar pesanan baru dan pembaruan status untuk dapur.</p>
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
                    <svg class="icon empty-icon" aria-hidden="true" viewBox="0 0 24 24">
                        <path
                            d="M10.268 21a2 2 0 0 0 3.464 0M17 17H4a1 1 0 0 1-.74-1.673C4.59 13.956 6 12.499 6 8a6 6 0 0 1 .258-1.742M2 2l20 20M8.668 3.01A6 6 0 0 1 18 8c0 2.687.77 4.653 1.707 6.05">
                        </path>
                    </svg>
                    <strong>Belum ada notifikasi</strong>
                    <p>Notifikasi pesanan baru akan tampil di sini secara otomatis.</p>
                </div>

                <div id="notif-list" class="notif-list"></div>
            </section>

            <!-- TAB: STOK MENU -->
            <section id="panel-stock" class="tab-panel" role="tabpanel" aria-labelledby="tab-stock" hidden>
                <div class="stock-header">
                    <div>
                        <h2 class="stock-title">Stok Menu</h2>
                        <p class="stock-subtitle">Atur menu yang tersedia atau sedang habis untuk sementara.</p>
                    </div>
                    <div class="stock-summary" aria-label="Ringkasan ketersediaan menu">
                        <span class="stock-stat-pill">Total <strong id="stock-stat-total">0</strong></span>
                        <span class="stock-stat-pill is-available">Tersedia <strong id="stock-stat-available">0</strong></span>
                        <span class="stock-stat-pill is-sold-out">Habis <strong id="stock-stat-soldout">0</strong></span>
                    </div>
                </div>

                <div class="toolbar">
                    <div class="search-wrap">
                        <svg class="icon search-icon" aria-hidden="true" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input type="search" id="stock-search" class="input-control"
                            placeholder="Cari nama menu atau kategori..." aria-label="Cari stok menu">
                    </div>

                    <div class="toolbar-actions">
                        <div class="chips-row" role="group" aria-label="Filter ketersediaan menu">
                            <button type="button" class="chip-btn is-active" data-stock-filter="all" aria-pressed="true">Semua</button>
                            <button type="button" class="chip-btn" data-stock-filter="available" aria-pressed="false">Tersedia</button>
                            <button type="button" class="chip-btn" data-stock-filter="sold_out" aria-pressed="false">Habis</button>
                        </div>
                    </div>
                </div>

                <div id="stock-loading" class="empty-state" hidden>
                    <span class="spinner" aria-hidden="true"></span>
                    <strong>Memuat daftar stok menu...</strong>
                </div>

                <div id="stock-empty" class="empty-state" hidden>
                    <svg class="icon empty-icon" aria-hidden="true" viewBox="0 0 24 24">
                        <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"></path>
                    </svg>
                    <strong id="stock-empty-title">Belum ada menu aktif</strong>
                    <p id="stock-empty-desc">Menu yang diaktifkan Admin akan muncul di sini.</p>
                </div>

                <div id="stock-grid" class="stock-grid"></div>
            </section>
        </main>
    </div>

    <!-- Panel Detail Pesanan -->
    <div id="detail-scrim" class="scrim scrim-dialog" hidden></div>
    <aside id="detail-drawer" class="detail-drawer" role="dialog" aria-modal="true" aria-labelledby="detail-title"
        hidden>
        <div class="detail-header">
            <div>
                <p id="detail-subtitle" class="detail-subtitle">Rincian Pesanan</p>
                <h2 id="detail-title" class="detail-title ocr">-</h2>
            </div>
            <button type="button" id="detail-close-btn" class="btn btn-icon" aria-label="Tutup rincian pesanan">
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                    <path d="M18 6 6 18M6 6l12 12"></path>
                </svg>
            </button>
        </div>

        <div id="detail-body" class="detail-body">
            <div id="detail-loading" class="empty-state">
                <span class="spinner" aria-hidden="true"></span>
                <strong>Memuat rincian pesanan...</strong>
            </div>
            <div id="detail-content" class="detail-content" hidden></div>
        </div>

        <div id="detail-footer" class="detail-footer" hidden>
            <div class="detail-note-group">
                <label for="detail-note-input" class="field-label">Catatan pembaruan status (opsional)</label>
                <input type="text" id="detail-note-input" class="input-control" maxlength="250"
                    placeholder="Contoh: Pesanan sedang disiapkan bersama">
            </div>
            <div class="detail-footer-actions">
                <button type="button" id="detail-advance-btn" class="btn btn-primary btn-block"></button>
                <button type="button" id="detail-cancel-toggle-btn" class="btn btn-danger btn-block" hidden>Batalkan
                    Pesanan</button>
            </div>
            <div id="detail-cancel-box" class="cancel-box" hidden>
                <label for="detail-cancel-reason" class="field-label">Alasan pembatalan (wajib, min. 3 karakter)</label>
                <textarea id="detail-cancel-reason" class="input-control" rows="2" maxlength="250"
                    placeholder="Contoh: Bahan utama sedang habis"></textarea>
                <p id="detail-cancel-error" class="cancel-error" role="alert" hidden></p>
                <div class="cancel-box-actions">
                    <button type="button" id="detail-cancel-back-btn" class="btn btn-secondary">Kembali</button>
                    <button type="button" id="detail-cancel-confirm-btn" class="btn btn-danger">Konfirmasi
                        Batalkan</button>
                </div>
            </div>
        </div>
    </aside>

    <script src="/assets/js/api-client.js?v=<?= is_file(__DIR__ . '/../../public/assets/js/api-client.js') ? (int) filemtime(__DIR__ . '/../../public/assets/js/api-client.js') : 1 ?>" defer></script>
    <script src="/assets/js/pull-to-refresh.js" defer></script>
    <script src="/assets/js/toast.js" defer></script>
    <script src="/assets/js/menu-stock.js?v=<?= filemtime(__DIR__ . '/../../public/assets/js/menu-stock.js') ?>" defer></script>
    <script src="/assets/js/dapur.js?v=<?= filemtime(__DIR__ . '/../../public/assets/js/dapur.js') ?>" defer></script>
</body>

</html>