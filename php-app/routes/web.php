<?php

declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\CashierController;
use App\Controllers\CustomerController;
use App\Controllers\KitchenController;
use App\Controllers\MenuAvailabilityController;
use App\Controllers\ReportController;
use App\Helpers\LoginRateLimiter;
use App\Helpers\OrderRateLimiter;
use App\Helpers\Response;
use App\Helpers\Security;
use App\Helpers\Upload;
use App\Middleware\AuthMiddleware;
use App\Models\User;
use App\Repositories\MySQL\Database;
use App\Repositories\MySQL\MySqlCatalogRepository;
use App\Repositories\MySQL\MySqlNotificationRepository;
use App\Repositories\MySQL\MySqlOrderRepository;
use App\Repositories\MySQL\MySqlPaymentRepository;
use App\Repositories\MySQL\MySqlSettingsRepository;
use App\Repositories\MySQL\MySqlStaffRepository;
use App\Repositories\MySQL\MySqlTableRepository;
use App\Repositories\MySQL\MySqlUserRepository;
use App\Services\AdminService;
use App\Services\AuthService;
use App\Services\CashierService;
use App\Services\KitchenService;
use App\Services\MenuAvailabilityService;
use App\Services\OrderService;
use App\Services\ReportService;

return static function (string $method, string $path, array $appConfig): never {
    $normalizedPath = '/' . trim($path, '/');

    $databaseConfig = require APP_ROOT . '/config/database.php';
    $database = new Database($databaseConfig);

    $userRepository = new MySqlUserRepository($database);
    $staffRepository = new MySqlStaffRepository($database);
    $authService = new AuthService($userRepository);
    $authMiddleware = new AuthMiddleware($authService);
    $loginRateLimiter = new LoginRateLimiter(APP_ROOT . '/storage/rate_limits');
    $authController = new AuthController($authService, $loginRateLimiter);

    $catalogRepository = new MySqlCatalogRepository($database);
    $tableRepository = new MySqlTableRepository($database);
    $orderRepository = new MySqlOrderRepository($database);
    $notificationRepository = new MySqlNotificationRepository($database);

    $settingsRepository = new MySqlSettingsRepository($database);
    $paymentRepository = new MySqlPaymentRepository($database, $tableRepository);

    $adminService = new AdminService(
        catalog: $catalogRepository,
        tables: $tableRepository,
        staff: $staffRepository,
        settings: $settingsRepository,
        appUrl: $appConfig['url'],
        passwordMinLength: (int) ($appConfig['security']['password_min_length'] ?? 8),
    );
    $adminController = new AdminController($adminService, $authMiddleware);

    $orderRateLimiter = new OrderRateLimiter(APP_ROOT . '/storage/rate_limits/orders');
    $orderService = new OrderService(
        catalog: $catalogRepository,
        tables: $tableRepository,
        orders: $orderRepository,
        notifications: $notificationRepository,
        rateLimiter: $orderRateLimiter,
    );
    $customerController = new CustomerController($orderService);

    $kitchenService = new KitchenService(
        orders: $orderRepository,
        tables: $tableRepository,
        notifications: $notificationRepository,
    );
    $kitchenController = new KitchenController($kitchenService, $authMiddleware);

    $cashierService = new CashierService(
        orders: $orderRepository,
        payments: $paymentRepository,
        tables: $tableRepository,
        settings: $settingsRepository,
        users: $userRepository,
        notifications: $notificationRepository,
    );
    $cashierController = new CashierController($cashierService, $authMiddleware);

    $reportService = new ReportService(
        orders: $orderRepository,
        payments: $paymentRepository,
        tables: $tableRepository,
        notifications: $notificationRepository,
    );
    $reportController = new ReportController($reportService, $authMiddleware);

    $menuAvailabilityService = new MenuAvailabilityService(
        catalog: $catalogRepository,
    );
    $menuAvailabilityController = new MenuAvailabilityController($menuAvailabilityService, $authMiddleware);

    if ($method === 'GET' && $normalizedPath === '/health') {
        $connected = $database->isConnected();
        Response::json([
            'ok' => $connected,
            'app' => $appConfig['name'],
            'stage' => 'Migrasi MySQL — Tahap 4 (Repository MySQL PDO Aktif)',
            'db_driver' => 'mysql',
            'mysql_connected' => $connected,
            'note' => $connected
                ? 'Koneksi database MySQL aktif.'
                : 'Koneksi database MySQL belum tersedia. Periksa layanan MySQL dan konfigurasi .env.',
        ], $connected ? 200 : 503);
    }

    // ---- Auth ----
    if ($method === 'GET' && $normalizedPath === '/api/auth/csrf') {
        $authController->csrf();
    }
    if ($method === 'GET' && $normalizedPath === '/api/auth/me') {
        $authController->me();
    }
    if ($method === 'POST' && $normalizedPath === '/api/auth/login') {
        $authController->login();
    }
    if ($method === 'POST' && $normalizedPath === '/api/auth/logout') {
        $authController->logout();
    }

    // ---- Admin: Katalog ----
    if ($method === 'GET' && $normalizedPath === '/api/admin/catalog') {
        $adminController->getCatalog();
    }
    if ($method === 'POST' && $normalizedPath === '/api/admin/categories') {
        $adminController->saveCategory(null);
    }
    if (in_array($method, ['POST', 'PUT', 'PATCH'], true) && preg_match('#^/api/admin/categories/(\d+)$#', $normalizedPath, $m)) {
        $adminController->saveCategory((int) $m[1]);
    }
    if ($method === 'DELETE' && preg_match('#^/api/admin/categories/(\d+)$#', $normalizedPath, $m)) {
        $adminController->deleteCategory((int) $m[1]);
    }

    if ($method === 'POST' && $normalizedPath === '/api/admin/menus') {
        $adminController->saveMenu(null);
    }
    if (in_array($method, ['POST', 'PUT', 'PATCH'], true) && preg_match('#^/api/admin/menus/(\d+)$#', $normalizedPath, $m)) {
        $adminController->saveMenu((int) $m[1]);
    }
    if ($method === 'DELETE' && preg_match('#^/api/admin/menus/(\d+)$#', $normalizedPath, $m)) {
        $adminController->deleteMenu((int) $m[1]);
    }

    // ---- Staf (Admin, Kasir, Dapur): Ketersediaan Menu (is_sold_out) ----
    if ($method === 'GET' && $normalizedPath === '/api/staff/menus') {
        $menuAvailabilityController->listMenus();
    }
    if (in_array($method, ['POST', 'PUT', 'PATCH'], true) && preg_match('#^/api/staff/menus/(\d+)/availability$#', $normalizedPath, $m)) {
        $menuAvailabilityController->updateAvailability((int) $m[1]);
    }

    if ($method === 'POST' && $normalizedPath === '/api/admin/spice-levels') {
        $adminController->saveSpiceLevel(null);
    }
    if (in_array($method, ['POST', 'PUT', 'PATCH'], true) && preg_match('#^/api/admin/spice-levels/(\d+)$#', $normalizedPath, $m)) {
        $adminController->saveSpiceLevel((int) $m[1]);
    }

    if ($method === 'POST' && $normalizedPath === '/api/admin/addons') {
        $adminController->saveAddon(null);
    }
    if (in_array($method, ['POST', 'PUT', 'PATCH'], true) && preg_match('#^/api/admin/addons/(\d+)$#', $normalizedPath, $m)) {
        $adminController->saveAddon((int) $m[1]);
    }
    if ($method === 'DELETE' && preg_match('#^/api/admin/addons/(\d+)$#', $normalizedPath, $m)) {
        $adminController->deleteAddon((int) $m[1]);
    }

    // ---- Admin: Meja & QR Generator ----
    if ($method === 'GET' && $normalizedPath === '/api/admin/tables') {
        $adminController->listTables();
    }
    if ($method === 'POST' && $normalizedPath === '/api/admin/tables') {
        $adminController->saveTable(null);
    }
    if (in_array($method, ['POST', 'PUT', 'PATCH'], true) && preg_match('#^/api/admin/tables/(\d+)$#', $normalizedPath, $m)) {
        $adminController->saveTable((int) $m[1]);
    }
    if ($method === 'POST' && preg_match('#^/api/admin/tables/(\d+)/qr-regenerate$#', $normalizedPath, $m)) {
        $adminController->regenerateTableQr((int) $m[1]);
    }
    if ($method === 'POST' && preg_match('#^/api/admin/tables/(\d+)/close-session$#', $normalizedPath, $m)) {
        $adminController->closeTableSession((int) $m[1]);
    }
    if ($method === 'POST' && preg_match('#^/api/admin/tables/(\d+)/reopen-session$#', $normalizedPath, $m)) {
        $adminController->reopenTableSession((int) $m[1]);
    }

    // ---- Admin: Staf ----
    if ($method === 'GET' && $normalizedPath === '/api/admin/staff') {
        $adminController->listStaff();
    }
    if ($method === 'POST' && $normalizedPath === '/api/admin/staff') {
        $adminController->createStaff();
    }
    if (in_array($method, ['POST', 'PUT', 'PATCH'], true) && preg_match('#^/api/admin/staff/(\d+)$#', $normalizedPath, $m)) {
        $adminController->updateStaff((int) $m[1]);
    }
    if ($method === 'POST' && preg_match('#^/api/admin/staff/(\d+)/reset-password$#', $normalizedPath, $m)) {
        $adminController->resetStaffPassword((int) $m[1]);
    }
    if ($method === 'DELETE' && preg_match('#^/api/admin/staff/(\d+)/photo$#', $normalizedPath, $m)) {
        $adminController->deleteStaffPhoto((int) $m[1]);
    }

    // ---- Admin: Pengaturan, Profil, & Password ----
    if ($method === 'GET' && $normalizedPath === '/api/admin/settings') {
        $adminController->getSettings();
    }
    if (in_array($method, ['POST', 'PUT', 'PATCH'], true) && $normalizedPath === '/api/admin/settings') {
        $adminController->updateSettings();
    }
    if ($method === 'POST' && $normalizedPath === '/api/admin/settings/logo') {
        $adminController->uploadRestaurantLogo();
    }
    if ($method === 'DELETE' && $normalizedPath === '/api/admin/settings/logo') {
        $adminController->deleteRestaurantLogo();
    }
    if (in_array($method, ['POST', 'PUT', 'PATCH'], true) && $normalizedPath === '/api/admin/profile') {
        $adminController->updateOwnProfile();
    }
    if ($method === 'POST' && $normalizedPath === '/api/admin/profile/password') {
        $adminController->changeOwnPassword();
    }

    // ---- Publik / Pelanggan (QR Menu, Pemesanan, Status, Notifikasi Meja) ----
    if ($method === 'GET' && $normalizedPath === '/api/public/table') {
        $customerController->getTable();
    }
    if ($method === 'GET' && $normalizedPath === '/api/public/menu') {
        $customerController->getMenu();
    }
    if ($method === 'POST' && $normalizedPath === '/api/public/orders') {
        $customerController->createOrder();
    }
    if ($method === 'GET' && $normalizedPath === '/api/public/orders/status') {
        $customerController->getOrderStatus();
    }
    if ($method === 'GET' && $normalizedPath === '/api/public/notifications') {
        $customerController->getNotifications();
    }

    // ---- Dapur (Antrean, Detail, Status, Riwayat, Notifikasi) ----
    if ($method === 'GET' && $normalizedPath === '/api/kitchen/queue') {
        $kitchenController->getQueue();
    }
    if ($method === 'GET' && $normalizedPath === '/api/kitchen/history') {
        $kitchenController->getHistory();
    }
    if ($method === 'GET' && preg_match('#^/api/kitchen/orders/(\d+)$#', $normalizedPath, $m)) {
        $kitchenController->getOrderDetail((int) $m[1]);
    }
    if (in_array($method, ['POST', 'PUT', 'PATCH'], true) && preg_match('#^/api/kitchen/orders/(\d+)/status$#', $normalizedPath, $m)) {
        $kitchenController->advanceStatus((int) $m[1]);
    }
    if ($method === 'POST' && preg_match('#^/api/kitchen/orders/(\d+)/cancel$#', $normalizedPath, $m)) {
        $kitchenController->cancelOrder((int) $m[1]);
    }
    if ($method === 'GET' && $normalizedPath === '/api/kitchen/notifications') {
        $kitchenController->listNotifications();
    }
    if (in_array($method, ['POST', 'PATCH'], true) && preg_match('#^/api/kitchen/notifications/(\d+)/read$#', $normalizedPath, $m)) {
        $kitchenController->markNotificationRead((int) $m[1]);
    }

    // ---- Kasir (Status Pesanan, Tagihan, Pembayaran Manual, Struk, Riwayat Transaksi, Notifikasi) ----
    if ($method === 'GET' && $normalizedPath === '/api/cashier/orders') {
        $cashierController->listOrders();
    }
    if ($method === 'GET' && $normalizedPath === '/api/cashier/bills') {
        $cashierController->listBills();
    }
    if ($method === 'POST' && preg_match('#^/api/cashier/orders/(\d+)/pay$#', $normalizedPath, $m)) {
        $cashierController->confirmPayment((int) $m[1]);
    }
    if ($method === 'GET' && preg_match('#^/api/cashier/orders/(\d+)/receipt$#', $normalizedPath, $m)) {
        $cashierController->getReceipt((int) $m[1]);
    }
    if ($method === 'GET' && $normalizedPath === '/api/cashier/transactions') {
        $cashierController->listTransactions();
    }
    if ($method === 'GET' && $normalizedPath === '/api/cashier/notifications') {
        $cashierController->listNotifications();
    }
    if (in_array($method, ['POST', 'PATCH'], true) && preg_match('#^/api/cashier/notifications/(\d+)/read$#', $normalizedPath, $m)) {
        $cashierController->markNotificationRead((int) $m[1]);
    }

    // ---- Admin: Dashboard, Laporan Penjualan, & Notifikasi Admin ----
    if ($method === 'GET' && $normalizedPath === '/api/admin/dashboard') {
        $reportController->getDashboard();
    }
    if ($method === 'GET' && $normalizedPath === '/api/admin/reports') {
        $reportController->getSalesReport();
    }
    if ($method === 'GET' && $normalizedPath === '/api/admin/notifications') {
        $reportController->listNotifications();
    }
    if (in_array($method, ['POST', 'PATCH'], true) && preg_match('#^/api/admin/notifications/(\d+)/read$#', $normalizedPath, $m)) {
        $reportController->markNotificationRead((int) $m[1]);
    }

    // ---- Tampilan Login Staf & Placeholder Ruang Kerja (Admin, Dapur, Kasir) ----
    $roleHomeMap = [
        User::ROLE_ADMIN => '/admin',
        User::ROLE_DAPUR => '/dapur',
        User::ROLE_KASIR => '/kasir',
    ];

    $workspaceRoutes = [
        '/admin' => [
            'role' => User::ROLE_ADMIN,
            'title' => 'Ruang Kerja Admin',
            'description' => 'Autentikasi Admin berhasil. Dashboard, laporan, katalog, meja, dan pengaturan penuh akan hadir pada tahap berikutnya.',
        ],
        '/dapur' => [
            'role' => User::ROLE_DAPUR,
            'title' => 'Ruang Kerja Dapur',
            'description' => 'Autentikasi Dapur berhasil. Antrean pesanan dan pembaruan status masakan akan hadir pada tahap berikutnya.',
        ],
        '/kasir' => [
            'role' => User::ROLE_KASIR,
            'title' => 'Ruang Kerja Kasir',
            'description' => 'Autentikasi Kasir berhasil. Daftar tagihan, pembayaran manual, dan cetak struk akan hadir pada tahap berikutnya.',
        ],
    ];

    $resolveRestaurantBrand = static function () use ($settingsRepository): array {
        $name = 'Dapur Pedas';
        $logoPath = null;
        $logoUrl = null;
        try {
            $settings = $settingsRepository->getRestaurantSettings();
            if ($settings !== null) {
                if (trim((string) ($settings['name'] ?? '')) !== '') {
                    $name = (string) $settings['name'];
                }
                $rawLogo = isset($settings['logo_path']) ? trim((string) $settings['logo_path']) : '';
                if ($rawLogo !== '' && preg_match('#^/assets/images/logo/([a-f0-9]{32}\.(?:jpg|png|webp))$#', $rawLogo, $matches) === 1) {
                    $publicRoot = realpath(APP_ROOT . '/public');
                    $logoDir = $publicRoot !== false ? realpath($publicRoot . '/assets/images/logo') : false;
                    $candidate = $logoDir !== false ? realpath($logoDir . DIRECTORY_SEPARATOR . $matches[1]) : false;
                    if (
                        $publicRoot !== false
                        && $logoDir !== false
                        && $candidate !== false
                        && str_starts_with($logoDir, $publicRoot . DIRECTORY_SEPARATOR)
                        && str_starts_with($candidate, $logoDir . DIRECTORY_SEPARATOR)
                        && is_file($candidate)
                    ) {
                        $logoPath = $rawLogo;
                        $logoUrl = $rawLogo . '?v=' . (int) filemtime($candidate);
                    }
                }
            }
        } catch (\Throwable) {
            // Gunakan fallback aman apabila koneksi database atau skema belum tersedia.
        }
        return [
            'name' => $name,
            'logo_path' => $logoPath,
            'logo_url' => $logoUrl,
        ];
    };

    $resolveCurrentUserProfile = static function (array $sessionUser) use ($userRepository, $authService): array {
        $userId = (int) ($sessionUser['id'] ?? 0);
        $name = (string) ($sessionUser['name'] ?? '');
        $username = (string) ($sessionUser['username'] ?? '');
        $role = (string) ($sessionUser['role'] ?? '');
        $isActive = (bool) ($sessionUser['is_active'] ?? true);
        $rawPhotoPath = isset($sessionUser['photo_path']) && is_string($sessionUser['photo_path'])
            ? trim($sessionUser['photo_path'])
            : '';
        $photoPath = $rawPhotoPath !== '' ? $rawPhotoPath : null;

        if ($userId > 0) {
            try {
                $fresh = $userRepository->findById($userId);
                if ($fresh !== null) {
                    $name = $fresh->name;
                    $username = $fresh->username;
                    $photoPath = $fresh->photoPath !== null && trim($fresh->photoPath) !== ''
                        ? trim($fresh->photoPath)
                        : null;
                    $authService->updateSessionUserName($userId, $name);
                    $authService->updateSessionUserPhoto($userId, $photoPath);
                }
            } catch (\Throwable) {
                // Gunakan data session apabila database sementara tidak terjangkau.
            }
        }

        $photoUrl = Upload::resolveStaffPhotoUrl($photoPath);
        return [
            'id' => $userId,
            'name' => $name,
            'username' => $username,
            'role' => $role,
            'is_active' => $isActive,
            'photo_path' => $photoPath,
            'photo_url' => $photoUrl,
        ];
    };

    if ($method === 'GET' && $normalizedPath === '/login') {
        $currentUser = $authService->currentUser();
        if ($currentUser !== null) {
            $currentRole = (string) ($currentUser['role'] ?? '');
            if (isset($roleHomeMap[$currentRole])) {
                Security::sendSecurityHeaders();
                header('Cache-Control: no-store');
                header('Location: ' . $roleHomeMap[$currentRole], true, 302);
                exit;
            }
        }

        $viewsDir = realpath(APP_ROOT . '/app/Views');
        $viewPath = $viewsDir !== false ? realpath($viewsDir . '/login.php') : false;
        if ($viewsDir === false || $viewPath === false || !str_starts_with($viewPath, $viewsDir . DIRECTORY_SEPARATOR)) {
            Response::json(['ok' => false, 'error' => 'Halaman login tidak ditemukan.'], 404);
        }

        Security::sendSecurityHeaders();
        header('Cache-Control: no-store');
        http_response_code(200);
        header('Content-Type: text/html; charset=utf-8');

        $csrfToken = Security::csrfToken();
        $restaurantBrand = $resolveRestaurantBrand();
        $restaurantName = $restaurantBrand['name'];
        $restaurantLogoUrl = $restaurantBrand['logo_url'];
        require $viewPath;
        exit;
    }

    if ($method === 'GET' && isset($workspaceRoutes[$normalizedPath])) {
        $currentUser = $authService->currentUser();
        if ($currentUser === null) {
            Security::sendSecurityHeaders();
            header('Cache-Control: no-store');
            header('Location: /login', true, 302);
            exit;
        }

        $routeMeta = $workspaceRoutes[$normalizedPath];
        $userRole = (string) ($currentUser['role'] ?? '');
        $isForbidden = $userRole !== $routeMeta['role'];

        $viewsDir = realpath(APP_ROOT . '/app/Views');
        $targetViewFile = match (true) {
            !$isForbidden && $normalizedPath === '/admin' => 'admin.php',
            !$isForbidden && $normalizedPath === '/dapur' => 'dapur.php',
            !$isForbidden && $normalizedPath === '/kasir' => 'kasir.php',
            default => 'workspace_placeholder.php',
        };
        $viewPath = $viewsDir !== false ? realpath($viewsDir . '/' . $targetViewFile) : false;
        if ($viewsDir === false || $viewPath === false || !str_starts_with($viewPath, $viewsDir . DIRECTORY_SEPARATOR)) {
            Response::json(['ok' => false, 'error' => 'Halaman ruang kerja tidak ditemukan.'], 404);
        }

        Security::sendSecurityHeaders();
        header('Cache-Control: no-store');
        http_response_code($isForbidden ? 403 : 200);
        header('Content-Type: text/html; charset=utf-8');

        $csrfToken = Security::csrfToken();
        $currentUser = $resolveCurrentUserProfile($currentUser);
        $currentUserPhotoUrl = $currentUser['photo_url'] ?? null;
        $restaurantBrand = $resolveRestaurantBrand();
        $restaurantName = $restaurantBrand['name'];
        $restaurantLogoUrl = $restaurantBrand['logo_url'];
        $workspaceTitle = $routeMeta['title'];
        $workspaceDescription = $routeMeta['description'];
        $ownWorkspaceUrl = $roleHomeMap[$userRole] ?? '/login';

        require $viewPath;
        exit;
    }

    // ---- Tampilan Terintegrasi Tahap 7 (Halaman Pertama: Pelanggan) ----
    if ($method === 'GET' && $normalizedPath === '/pelanggan') {
        $viewsDir = realpath(APP_ROOT . '/app/Views');
        $viewPath = $viewsDir !== false ? realpath($viewsDir . '/pelanggan.php') : false;
        if ($viewsDir === false || $viewPath === false || !str_starts_with($viewPath, $viewsDir . DIRECTORY_SEPARATOR)) {
            Response::json(['ok' => false, 'error' => 'Halaman pelanggan tidak ditemukan.'], 404);
        }

        Security::sendSecurityHeaders();
        header('Cache-Control: no-store');
        http_response_code(200);
        header('Content-Type: text/html; charset=utf-8');

        $csrfToken = Security::csrfToken();
        $restaurantBrand = $resolveRestaurantBrand();
        $restaurantName = $restaurantBrand['name'];
        $restaurantLogoUrl = $restaurantBrand['logo_url'];
        $initialQrToken = isset($_GET['qr']) && is_string($_GET['qr'])
            ? trim($_GET['qr'])
            : (isset($_GET['qr_token']) && is_string($_GET['qr_token']) ? trim($_GET['qr_token']) : '');

        require $viewPath;
        exit;
    }

    if ($method === 'GET' && $normalizedPath === '/') {
        Response::json([
            'ok' => true,
            'message' => 'Backend PHP Native aktif (MySQL 8.0+ PDO — Integrasi Pelanggan).',
            'customer_view' => '/pelanggan',
            'next_module' => 'Integrasi bertahap tampilan Dapur, Kasir, dan Admin (setelah review pelanggan.php)',
        ]);
    }

    Response::json([
        'ok' => false,
        'error' => 'Route tidak ditemukan.',
        'path' => $normalizedPath,
    ], 404);
};
