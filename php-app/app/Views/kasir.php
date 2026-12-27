<?php

declare(strict_types=1);

use App\Helpers\Security;

/**
 * Halaman operasional Kasir (hanya untuk peran Kasir).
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
$safeUserName = Security::e((string) ($currentUser['name'] ?? 'Staf Kasir'));
$safeUserRole = Security::e((string) ($currentUser['role'] ?? 'Kasir'));
$rawNameParts = preg_split('/\s+/', trim((string) ($currentUser['name'] ?? 'Kasir'))) ?: ['K'];
$userInitials = '';
foreach (array_slice($rawNameParts, 0, 2) as $part) {
    $userInitials .= mb_strtoupper(mb_substr($part, 0, 1));
}
$safeInitials = Security::e($userInitials !== '' ? $userInitials : 'K');
$rawUserPhotoUrl = isset($currentUserPhotoUrl) && is_string($currentUserPhotoUrl)
    ? trim($currentUserPhotoUrl)
    : (isset($currentUser['photo_url']) && is_string($currentUser['photo_url']) ? trim($currentUser['photo_url']) : '');
$hasUserPhoto = $rawUserPhotoUrl !== '';
$safeUserPhotoUrl = Security::e($rawUserPhotoUrl);
$userRoleKey = strtolower((string) ($currentUser['role'] ?? 'kasir'));
$userRoleAvatarClass = match ($userRoleKey) {
    'admin' => 'is-admin',
    'dapur' => 'is-dapur',
    default => 'is-kasir',
};
?>
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= $safeCsrf ?>">
    <title>Workspace Kasir — <?= $safeRestaurant ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&family=Roboto+Mono:wght@600&display=swap">
    <link rel="stylesheet"
        href="/assets/css/kasir.css?v=<?= filemtime(__DIR__ . '/../../public/assets/css/kasir.css') ?>">
    <link rel="stylesheet"
        href="/assets/css/menu-stock.css?v=<?= filemtime(__DIR__ . '/../../public/assets/css/menu-stock.css') ?>">
    <link rel="stylesheet" href="/assets/css/pull-to-refresh.css">
    <link rel="stylesheet" href="/assets/css/toast.css">
</head>

<body class="cashier-app" data-theme="dark">
    <div id="nav-scrim" class="scrim no-print" hidden></div>

    <aside id="sidebar" class="sidebar glass-surface no-print" aria-label="Navigasi Kasir">
        <div class="sidebar-brand">
            <span class="brand-mark<?= $hasRestaurantLogo ? ' has-logo' : '' ?>">
                <img class="brand-logo" data-brand-logo
                    alt="Logo <?= $safeRestaurant ?>"<?= $hasRestaurantLogo ? ' src="' . $safeLogoUrl . '"' : ' hidden' ?>>
                <svg class="icon brand-fallback" data-brand-fallback aria-hidden="true"
                    viewBox="0 0 24 24"<?= $hasRestaurantLogo ? ' hidden' : '' ?>>
                    <path
                        d="M4 6h16a2 2 0 0 1 2 2v8a2 2 0 0 1 -2 2h-16a2 2 0 0 1 -2 -2v-8a2 2 0 0 1 2 -2zM10 12a2 2 0 1 0 4 0a2 2 0 1 0 -4 0M6 12h.01M18 12h.01">
                    </path>
                </svg>
            </span>
            <div class="brand-copy">
                <strong class="brand-name"><?= $safeRestaurant ?></strong>
                <span class="brand-role">Workspace Kasir</span>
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

        <div class="sidebar-nav" role="tablist" aria-label="Bagian Kasir">
            <button type="button" id="tab-bills" class="nav-btn is-active" role="tab" aria-selected="true"
                aria-controls="panel-bills" data-tab="bills">
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                    <path
                        d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1ZM16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8M12 17.5v-11">
                    </path>
                </svg>
                <span class="nav-label">Tagihan</span>
                <span id="nav-bills-badge" class="count-badge count-badge-cyan">0</span>
            </button>

            <button type="button" id="tab-orders" class="nav-btn" role="tab" aria-selected="false"
                aria-controls="panel-orders" data-tab="orders">
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                    <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"></path>
                    <rect x="9" y="3" width="6" height="4" rx="1"></rect>
                    <path d="M9 12h6M9 16h4"></path>
                </svg>
                <span class="nav-label">Status Pesanan</span>
                <span id="nav-orders-badge" class="count-badge count-badge-cyan" hidden>0</span>
            </button>

            <button type="button" id="tab-transactions" class="nav-btn" role="tab" aria-selected="false"
                aria-controls="panel-transactions" data-tab="transactions">
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                    <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8M3 3v5h5M12 7v5l4 2"></path>
                </svg>
                <span class="nav-label">Riwayat Transaksi</span>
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
                    <h1 id="page-title" class="page-title">Tagihan Belum Dibayar</h1>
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
            <!-- TAB 1: TAGIHAN -->
            <section id="panel-bills" class="tab-panel" role="tabpanel" aria-labelledby="tab-bills">
                <div class="stats-grid" aria-label="Ringkasan kasir">
                    <div class="stat-card stat-warn">
                        <span class="stat-label">Belum dibayar</span>
                        <strong id="stat-unpaid" class="stat-value">0</strong>
                    </div>
                    <div class="stat-card stat-ok">
                        <span class="stat-label">Transaksi lunas</span>
                        <strong id="stat-paid" class="stat-value">0</strong>
                    </div>
                    <div class="stat-card stat-cyan">
                        <span class="stat-label">Total Tunai</span>
                        <strong id="stat-tunai" class="stat-value stat-value-money">Rp 0</strong>
                    </div>
                    <div class="stat-card stat-info">
                        <span class="stat-label">Total QRIS</span>
                        <strong id="stat-qris" class="stat-value stat-value-money">Rp 0</strong>
                    </div>
                    <div class="stat-card stat-accent">
                        <span class="stat-label">Total EDC</span>
                        <strong id="stat-edc" class="stat-value stat-value-money">Rp 0</strong>
                    </div>
                </div>

                <div class="toolbar">
                    <div class="search-wrap">
                        <svg class="icon search-icon" aria-hidden="true" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input type="search" id="bills-search" class="input-control"
                            placeholder="Cari nomor pesanan, transaksi, atau meja..." aria-label="Cari tagihan">
                    </div>

                    <div class="toolbar-actions">
                        <div class="view-toggle" role="group" aria-label="Pilih tampilan tagihan">
                            <button type="button" class="btn-vt is-active" data-view-scope="bills" data-view-mode="card"
                                aria-label="Tampilan kartu" aria-pressed="true" data-tip="Kartu" title="Kartu">
                                <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
                                    <path
                                        d="M4 3h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zM15 3h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1h-5a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zM15 14h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1h-5a1 1 0 0 1-1-1v-5a1 1 0 0 1 1-1zM4 14h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-5a1 1 0 0 1 1-1z">
                                    </path>
                                </svg>
                            </button>
                            <button type="button" class="btn-vt" data-view-scope="bills" data-view-mode="list"
                                aria-label="Tampilan daftar" aria-pressed="false" data-tip="Daftar" title="Daftar">
                                <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
                                    <path d="M3 5h.01M3 12h.01M3 19h.01M8 5h13M8 12h13M8 19h13"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div id="bills-loading" class="empty-state">
                    <span class="spinner" aria-hidden="true"></span>
                    <strong>Memuat daftar tagihan...</strong>
                </div>

                <div id="bills-empty" class="empty-state" hidden>
                    <svg class="icon empty-icon" aria-hidden="true" viewBox="0 0 24 24">
                        <path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"></path>
                    </svg>
                    <strong id="bills-empty-title">Semua tagihan sudah lunas</strong>
                    <p id="bills-empty-desc">Tagihan baru akan muncul otomatis saat pelanggan memesan.</p>
                </div>

                <div id="bills-grid" class="cards-grid order-grid"></div>
            </section>

            <!-- TAB 2: STATUS PESANAN (Pemantauan Read-Only Dapur) -->
            <section id="panel-orders" class="tab-panel" role="tabpanel" aria-labelledby="tab-orders" hidden>
                <div class="stats-grid" aria-label="Ringkasan status pesanan">
                    <div class="stat-card stat-warn">
                        <span class="stat-label">Pesanan Baru</span>
                        <strong id="stat-ord-baru" class="stat-value">0</strong>
                    </div>
                    <div class="stat-card stat-cyan">
                        <span class="stat-label">Sedang Dimasak</span>
                        <strong id="stat-ord-dimasak" class="stat-value">0</strong>
                    </div>
                    <div class="stat-card stat-ok">
                        <span class="stat-label">Siap Diantar</span>
                        <strong id="stat-ord-siap" class="stat-value">0</strong>
                    </div>
                    <div class="stat-card stat-info">
                        <span class="stat-label">Sudah Diantar</span>
                        <strong id="stat-ord-diantar" class="stat-value">0</strong>
                    </div>
                    <div class="stat-card stat-accent">
                        <span class="stat-label">Belum Dibayar</span>
                        <strong id="stat-ord-unpaid" class="stat-value">0</strong>
                    </div>
                </div>

                <div class="toolbar">
                    <div class="search-wrap">
                        <svg class="icon search-icon" aria-hidden="true" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input type="search" id="orders-search" class="input-control"
                            placeholder="Cari nama customer, nomor meja, atau ID pesanan..."
                            aria-label="Cari status pesanan">
                    </div>

                    <div class="toolbar-actions">
                        <div class="chips-row" role="group" aria-label="Filter status pesanan">
                            <button type="button" class="chip-btn is-active" data-order-status-filter="">Semua
                                Pesanan</button>
                            <button type="button" class="chip-btn" data-order-status-filter="baru">Pesanan Baru</button>
                            <button type="button" class="chip-btn" data-order-status-filter="dimasak">Sedang
                                Dimasak</button>
                            <button type="button" class="chip-btn" data-order-status-filter="siap">Siap Diantar</button>
                            <button type="button" class="chip-btn" data-order-status-filter="diantar">Sudah
                                Diantar</button>
                        </div>
                        <div class="view-toggle" role="group" aria-label="Pilih tampilan status pesanan">
                            <button type="button" class="btn-vt is-active" data-view-scope="orders"
                                data-view-mode="card" aria-label="Tampilan kartu" aria-pressed="true" data-tip="Kartu"
                                title="Kartu">
                                <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
                                    <path
                                        d="M4 3h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zM15 3h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1h-5a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zM15 14h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1h-5a1 1 0 0 1-1-1v-5a1 1 0 0 1 1-1zM4 14h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-5a1 1 0 0 1 1-1z">
                                    </path>
                                </svg>
                            </button>
                            <button type="button" class="btn-vt" data-view-scope="orders" data-view-mode="list"
                                aria-label="Tampilan daftar" aria-pressed="false" data-tip="Daftar" title="Daftar">
                                <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
                                    <path d="M3 5h.01M3 12h.01M3 19h.01M8 5h13M8 12h13M8 19h13"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div id="orders-loading" class="empty-state" hidden>
                    <span class="spinner" aria-hidden="true"></span>
                    <strong>Memuat status pesanan...</strong>
                </div>

                <div id="orders-empty" class="empty-state" hidden>
                    <svg class="icon empty-icon" aria-hidden="true" viewBox="0 0 24 24">
                        <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"></path>
                        <rect x="9" y="3" width="6" height="4" rx="1"></rect>
                        <path d="M9 12h6M9 16h4"></path>
                    </svg>
                    <strong id="orders-empty-title">Belum ada pesanan</strong>
                    <p id="orders-empty-desc">Pesanan pelanggan akan muncul otomatis di sini dan diperbarui berkala.</p>
                </div>

                <div id="orders-grid" class="cards-grid order-grid"></div>
            </section>

            <!-- TAB 3: RIWAYAT TRANSAKSI -->
            <section id="panel-transactions" class="tab-panel" role="tabpanel" aria-labelledby="tab-transactions"
                hidden>
                <div class="toolbar">
                    <div class="search-wrap">
                        <svg class="icon search-icon" aria-hidden="true" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input type="search" id="trx-search" class="input-control"
                            placeholder="Cari nomor transaksi, pesanan, atau meja..."
                            aria-label="Cari riwayat transaksi">
                    </div>

                    <div class="toolbar-actions">
                        <div class="chips-row" role="group" aria-label="Filter metode pembayaran">
                            <button type="button" class="chip-btn is-active" data-method-filter="">Semua</button>
                            <button type="button" class="chip-btn" data-method-filter="Tunai">Tunai</button>
                            <button type="button" class="chip-btn" data-method-filter="QRIS">QRIS</button>
                            <button type="button" class="chip-btn" data-method-filter="EDC">EDC</button>
                        </div>
                        <div class="view-toggle" role="group" aria-label="Pilih tampilan riwayat transaksi">
                            <button type="button" class="btn-vt is-active" data-view-scope="transactions"
                                data-view-mode="card" aria-label="Tampilan kartu" aria-pressed="true" data-tip="Kartu"
                                title="Kartu">
                                <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
                                    <path
                                        d="M4 3h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zM15 3h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1h-5a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zM15 14h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1h-5a1 1 0 0 1-1-1v-5a1 1 0 0 1 1-1zM4 14h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-5a1 1 0 0 1 1-1z">
                                    </path>
                                </svg>
                            </button>
                            <button type="button" class="btn-vt" data-view-scope="transactions" data-view-mode="list"
                                aria-label="Tampilan daftar" aria-pressed="false" data-tip="Daftar" title="Daftar">
                                <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
                                    <path d="M3 5h.01M3 12h.01M3 19h.01M8 5h13M8 12h13M8 19h13"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div id="trx-loading" class="empty-state" hidden>
                    <span class="spinner" aria-hidden="true"></span>
                    <strong>Memuat riwayat transaksi...</strong>
                </div>

                <div id="trx-empty" class="empty-state" hidden>
                    <svg class="icon empty-icon" aria-hidden="true" viewBox="0 0 24 24">
                        <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8M3 3v5h5M12 7v5l4 2"></path>
                    </svg>
                    <strong>Belum ada transaksi</strong>
                    <p>Transaksi pembayaran yang sudah dikonfirmasi akan tercatat di sini.</p>
                </div>

                <div id="trx-grid" class="cards-grid order-grid"></div>
            </section>

            <!-- TAB 3: NOTIFIKASI -->
            <section id="panel-notifications" class="tab-panel" role="tabpanel" aria-labelledby="tab-notifications"
                hidden>
                <div class="section-bar">
                    <div>
                        <h2 class="section-title">Notifikasi Kasir</h2>
                        <p class="section-subtitle">Informasi tagihan baru dan pesanan siap atau selesai dari dapur.</p>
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
                    <p>Notifikasi kasir akan tampil di sini secara otomatis.</p>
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

    <!-- Drawer Pembayaran -->
    <div id="drawer-scrim" class="scrim scrim-dialog no-print" hidden></div>

    <aside id="payment-drawer" class="side-drawer no-print" role="dialog" aria-modal="true" aria-labelledby="pay-title"
        hidden>
        <div class="drawer-header">
            <div>
                <p id="pay-subtitle" class="drawer-subtitle">Konfirmasi Pembayaran</p>
                <h2 id="pay-title" class="drawer-title ocr">-</h2>
            </div>
            <button type="button" id="pay-close-btn" class="btn btn-icon" aria-label="Tutup panel pembayaran">
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                    <path d="M18 6 6 18M6 6l12 12"></path>
                </svg>
            </button>
        </div>

        <div class="drawer-body">
            <div id="pay-alert" class="alert alert-error" role="alert" hidden>
                <span id="pay-alert-text"></span>
            </div>

            <dl id="pay-summary" class="detail-kv"></dl>

            <div>
                <h3 class="detail-section-title">Rincian Item</h3>
                <ul id="pay-items" class="line-items-list"></ul>
            </div>

            <div class="pay-total-box">
                <span>Total Tagihan</span>
                <strong id="pay-total-display">Rp 0</strong>
            </div>

            <div>
                <p class="field-label">Pilih Metode Pembayaran</p>
                <div class="method-grid" role="group" aria-label="Metode pembayaran">
                    <button type="button" class="method-btn is-active" data-pay-method="Tunai"
                        aria-pressed="true">Tunai</button>
                    <button type="button" class="method-btn" data-pay-method="QRIS" aria-pressed="false">QRIS</button>
                    <button type="button" class="method-btn" data-pay-method="EDC" aria-pressed="false">Debit /
                        EDC</button>
                </div>
            </div>

            <!-- Panel Tunai -->
            <div id="pay-cash-panel" class="pay-subpanel">
                <label for="cash-input" class="field-label">Uang diterima (Rp, angka bulat tanpa titik)</label>
                <input type="text" id="cash-input" class="input-control input-money" inputmode="numeric"
                    autocomplete="off" placeholder="Contoh: 50000">
                <div class="quick-cash-row" aria-label="Nominal cepat">
                    <button type="button" class="btn btn-secondary btn-sm" data-quick-cash="exact">Uang pas</button>
                    <button type="button" class="btn btn-secondary btn-sm" data-quick-cash="50000">Rp 50.000</button>
                    <button type="button" class="btn btn-secondary btn-sm" data-quick-cash="100000">Rp 100.000</button>
                </div>
                <div id="cash-change-box" class="change-box">
                    <span>Kembalian</span>
                    <strong id="cash-change-value">Rp 0</strong>
                </div>
            </div>

            <!-- Panel QRIS / EDC Manual -->
            <div id="pay-manual-panel" class="pay-subpanel" hidden>
                <div class="manual-warning">
                    <strong id="manual-warning-title">Verifikasi Manual Wajib</strong>
                    <p id="manual-warning-desc">Pastikan dana sudah diterima atau struk mesin EDC sudah berhasil sebelum
                        menekan konfirmasi.</p>
                </div>
                <label class="checkbox-card" for="manual-verify-checkbox">
                    <input type="checkbox" id="manual-verify-checkbox">
                    <span id="manual-verify-label">Saya sudah memverifikasi pembayaran QRIS telah masuk.</span>
                </label>
            </div>
        </div>

        <div class="drawer-footer">
            <button type="button" id="pay-confirm-btn" class="btn btn-primary btn-block" disabled>
                <span id="pay-confirm-spinner" class="spinner spinner-navy" aria-hidden="true" hidden></span>
                <span id="pay-confirm-label">Konfirmasi Pembayaran</span>
            </button>
        </div>
    </aside>

    <!-- Drawer Struk (bisa dicetak lewat window.print) -->
    <aside id="receipt-drawer" class="side-drawer receipt-drawer" role="dialog" aria-modal="true"
        aria-labelledby="receipt-heading" hidden>
        <div class="drawer-header no-print">
            <div>
                <p class="drawer-subtitle">Struk Pembayaran</p>
                <h2 id="receipt-heading" class="drawer-title ocr">-</h2>
            </div>
            <button type="button" id="receipt-close-btn" class="btn btn-icon" aria-label="Tutup struk">
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                    <path d="M18 6 6 18M6 6l12 12"></path>
                </svg>
            </button>
        </div>

        <div class="drawer-body">
            <div id="receipt-banner" class="done-banner no-print" role="status" hidden></div>

            <div id="receipt-loading" class="empty-state no-print" hidden>
                <span class="spinner" aria-hidden="true"></span>
                <strong>Memuat struk...</strong>
            </div>

            <article id="receipt-sheet" class="receipt-sheet" aria-label="Dokumen struk pembayaran" hidden></article>
        </div>

        <div class="drawer-footer receipt-footer-actions no-print">
            <button type="button" id="receipt-print-btn" class="btn btn-primary">
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                    <path d="M6 9V2h12v7"></path>
                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                    <rect x="6" y="14" width="12" height="8"></rect>
                </svg>
                <span>Cetak Struk</span>
            </button>
            <button type="button" id="receipt-done-btn" class="btn btn-secondary">Tutup</button>
        </div>
    </aside>

    <script src="/assets/js/api-client.js?v=<?= is_file(__DIR__ . '/../../public/assets/js/api-client.js') ? (int) filemtime(__DIR__ . '/../../public/assets/js/api-client.js') : 1 ?>" defer></script>
    <script src="/assets/js/pull-to-refresh.js" defer></script>
    <script src="/assets/js/toast.js" defer></script>
    <script src="/assets/js/menu-stock.js?v=<?= filemtime(__DIR__ . '/../../public/assets/js/menu-stock.js') ?>" defer></script>
    <script src="/assets/js/kasir.js?v=<?= filemtime(__DIR__ . '/../../public/assets/js/kasir.js') ?>" defer></script>
</body>

</html>