<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Security;
use App\Helpers\Upload;
use App\Models\User;
use App\Repositories\Contracts\CatalogRepositoryInterface;
use App\Repositories\Contracts\SettingsRepositoryInterface;
use App\Repositories\Contracts\StaffRepositoryInterface;
use App\Repositories\Contracts\TableRepositoryInterface;
use App\Repositories\Contracts\TableSessionRepositoryInterface;

final class AdminService
{
    public function __construct(
        private readonly CatalogRepositoryInterface $catalog,
        private readonly TableRepositoryInterface $tables,
        private readonly StaffRepositoryInterface $staff,
        private readonly SettingsRepositoryInterface $settings,
        private readonly string $appUrl,
        private readonly int $passwordMinLength = Security::PASSWORD_MIN_LENGTH,
    ) {
    }

    /** @return array<string, mixed> */
    public function listAllCatalog(): array
    {
        $menus = $this->catalog->listMenus(false);
        $menuIds = array_map(static fn (array $m): int => (int) ($m['id'] ?? 0), $menus);
        $latestLogs = $this->catalog->listLatestMenuAvailabilityLogs($menuIds);
        foreach ($menus as &$menu) {
            $menuId = (int) ($menu['id'] ?? 0);
            $menu['is_sold_out'] = (bool) ($menu['is_sold_out'] ?? false);
            $menu['last_availability_change'] = $latestLogs[$menuId] ?? null;
        }
        unset($menu);

        return [
            'categories' => $this->catalog->listCategories(false),
            'menus' => $menus,
            'spice_levels' => $this->catalog->listSpiceLevels(false),
            'addons' => $this->catalog->listAddons(false),
        ];
    }

    // ---- Kategori ----

    /** @return array{ok: bool, status: int, data?: array<string, mixed>, error?: string} */
    public function saveCategory(?int $id, string $name, bool $isActive = true, int $sortOrder = 0): array
    {
        $cleanName = trim($name);
        if ($cleanName === '' || mb_strlen($cleanName, 'UTF-8') > 60) {
            return ['ok' => false, 'status' => 422, 'error' => 'Nama kategori wajib diisi (maks. 60 karakter).'];
        }

        if ($id === null) {
            return [
                'ok' => true,
                'status' => 201,
                'data' => $this->catalog->createCategory([
                    'name' => $cleanName,
                    'sort_order' => max(0, $sortOrder),
                    'is_active' => $isActive,
                ])
            ];
        }

        if ($this->catalog->findCategoryById($id) === null) {
            return ['ok' => false, 'status' => 404, 'error' => 'Kategori tidak ditemukan.'];
        }

        return [
            'ok' => true,
            'status' => 200,
            'data' => $this->catalog->updateCategory($id, [
                'name' => $cleanName,
                'sort_order' => max(0, $sortOrder),
                'is_active' => $isActive,
            ])
        ];
    }

    /** @return array{ok: bool, status: int, error?: string} */
    public function deleteCategory(int $id): array
    {
        if ($this->catalog->findCategoryById($id) === null) {
            return ['ok' => false, 'status' => 404, 'error' => 'Kategori tidak ditemukan.'];
        }

        if ($this->catalog->isCategoryUsedByMenu($id)) {
            return ['ok' => false, 'status' => 409, 'error' => 'Kategori masih dipakai menu dan tidak dapat dihapus.'];
        }

        $this->catalog->deleteCategory($id);
        return ['ok' => true, 'status' => 200];
    }

    // ---- Menu ----

    /** @param array<string, mixed> $input
     *  @return array{ok: bool, status: int, data?: array<string, mixed>, error?: string}
     */
    public function saveMenu(?int $id, array $input, ?string $uploadedImagePath = null): array
    {
        $name = trim((string) ($input['name'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        $categoryId = (int) ($input['category_id'] ?? 0);
        $priceRaw = (string) ($input['price_int'] ?? '');
        $isActive = array_key_exists('is_active', $input) ? filter_var($input['is_active'], FILTER_VALIDATE_BOOL) : true;

        if ($name === '' || mb_strlen($name, 'UTF-8') > 120) {
            return ['ok' => false, 'status' => 422, 'error' => 'Nama menu wajib diisi (maks. 120 karakter).'];
        }

        if (!preg_match('/^\d+$/', $priceRaw) || (int) $priceRaw <= 0) {
            return ['ok' => false, 'status' => 422, 'error' => 'Harga ditulis angka tanpa titik dan harus di atas 0.'];
        }

        if ($categoryId <= 0 || $this->catalog->findCategoryById($categoryId) === null) {
            return ['ok' => false, 'status' => 422, 'error' => 'Kategori belum tersedia.'];
        }

        $payload = [
            'category_id' => $categoryId,
            'name' => $name,
            'description' => $description,
            'price_int' => (int) $priceRaw,
            'is_active' => $isActive,
        ];

        if ($uploadedImagePath !== null) {
            $payload['image_path'] = $uploadedImagePath;
        }

        if ($id === null) {
            return ['ok' => true, 'status' => 201, 'data' => $this->catalog->createMenu($payload)];
        }

        if ($this->catalog->findMenuById($id) === null) {
            return ['ok' => false, 'status' => 404, 'error' => 'Menu tidak ditemukan.'];
        }

        return ['ok' => true, 'status' => 200, 'data' => $this->catalog->updateMenu($id, $payload)];
    }

    /** @return array{ok: bool, status: int, error?: string} */
    public function deleteMenu(int $id): array
    {
        if ($this->catalog->findMenuById($id) === null) {
            return ['ok' => false, 'status' => 404, 'error' => 'Menu tidak ditemukan.'];
        }

        $this->catalog->deleteMenu($id);
        return ['ok' => true, 'status' => 200];
    }

    // ---- Level pedas ----

    /** @return array{ok: bool, status: int, data?: array<string, mixed>, error?: string} */
    public function saveSpiceLevel(?int $id, string $name, string $extraPriceRaw, bool $isActive = true, int $sortOrder = 0): array
    {
        $cleanName = trim($name);
        if ($cleanName === '' || mb_strlen($cleanName, 'UTF-8') > 60) {
            return ['ok' => false, 'status' => 422, 'error' => 'Nama level pedas wajib diisi (maks. 60 karakter).'];
        }
        if (!preg_match('/^\d+$/', $extraPriceRaw)) {
            return ['ok' => false, 'status' => 422, 'error' => 'Tambahan harga ditulis angka bulat tanpa titik.'];
        }

        $payload = [
            'name' => $cleanName,
            'extra_price_int' => (int) $extraPriceRaw,
            'sort_order' => max(0, $sortOrder),
            'is_active' => $isActive,
        ];

        if ($id === null) {
            return ['ok' => true, 'status' => 201, 'data' => $this->catalog->createSpiceLevel($payload)];
        }

        if ($this->catalog->findSpiceLevelById($id) === null) {
            return ['ok' => false, 'status' => 404, 'error' => 'Level pedas tidak ditemukan.'];
        }

        return ['ok' => true, 'status' => 200, 'data' => $this->catalog->updateSpiceLevel($id, $payload)];
    }

    // ---- Add-on ----

    /** @return array{ok: bool, status: int, data?: array<string, mixed>, error?: string} */
    public function saveAddon(?int $id, string $name, string $priceRaw, bool $isActive = true): array
    {
        $cleanName = trim($name);
        if ($cleanName === '' || mb_strlen($cleanName, 'UTF-8') > 80) {
            return ['ok' => false, 'status' => 422, 'error' => 'Nama add-on wajib diisi (maks. 80 karakter).'];
        }
        if (!preg_match('/^\d+$/', $priceRaw)) {
            return ['ok' => false, 'status' => 422, 'error' => 'Harga add-on ditulis angka bulat tanpa titik.'];
        }

        $payload = [
            'name' => $cleanName,
            'price_int' => (int) $priceRaw,
            'is_active' => $isActive,
        ];

        if ($id === null) {
            return ['ok' => true, 'status' => 201, 'data' => $this->catalog->createAddon($payload)];
        }

        if ($this->catalog->findAddonById($id) === null) {
            return ['ok' => false, 'status' => 404, 'error' => 'Add-on tidak ditemukan.'];
        }

        return ['ok' => true, 'status' => 200, 'data' => $this->catalog->updateAddon($id, $payload)];
    }

    /** @return array{ok: bool, status: int, error?: string} */
    public function deleteAddon(int $id): array
    {
        if ($this->catalog->findAddonById($id) === null) {
            return ['ok' => false, 'status' => 404, 'error' => 'Add-on tidak ditemukan.'];
        }
        $this->catalog->deleteAddon($id);
        return ['ok' => true, 'status' => 200];
    }

    // ---- Meja & QR Generator ----

    /** @return array<int, array<string, mixed>> */
    public function listTablesWithQrUrl(): array
    {
        $tables = $this->tables->listTables(false);
        $summaries = [];
        if ($this->tables instanceof TableSessionRepositoryInterface && $tables !== []) {
            $ids = array_map(static fn (array $t): int => (int) ($t['id'] ?? 0), $tables);
            $summaries = $this->tables->getSessionSummariesByTableIds($ids);
        }

        return array_map(function (array $table) use ($summaries): array {
            $tid = (int) ($table['id'] ?? 0);
            return $this->attachQrData($table, $summaries[$tid] ?? null);
        }, $tables);
    }

    /** @return array{ok: bool, status: int, data?: array<string, mixed>, error?: string} */
    public function saveTable(?int $id, string $tableCode, string $label, bool $isActive = true): array
    {
        $cleanCode = trim($tableCode);
        $cleanLabel = trim($label);

        if ($cleanCode === '' || !preg_match('/^[A-Za-z0-9_-]{1,20}$/', $cleanCode)) {
            return ['ok' => false, 'status' => 422, 'error' => 'Nomor meja hanya boleh huruf, angka, "-" atau "_" (maks. 20 karakter).'];
        }

        $duplicate = $this->tables->findByCode($cleanCode);
        if ($duplicate !== null && (int) $duplicate['id'] !== (int) ($id ?? 0)) {
            return ['ok' => false, 'status' => 409, 'error' => 'Nomor meja sudah dipakai.'];
        }

        if ($id === null) {
            $created = $this->tables->create([
                'table_code' => $cleanCode,
                'label' => $cleanLabel,
                'qr_token' => $this->generateQrToken(),
                'status' => $isActive ? 'Tersedia' : 'Nonaktif',
                'is_active' => $isActive,
            ]);
            return ['ok' => true, 'status' => 201, 'data' => $this->attachQrData($created)];
        }

        $existing = $this->tables->findById($id);
        if ($existing === null) {
            return ['ok' => false, 'status' => 404, 'error' => 'Meja tidak ditemukan.'];
        }

        $hasUnpaid = $this->tables->hasUnpaidOrders($id);
        if ($hasUnpaid && $existing['table_code'] !== $cleanCode) {
            return ['ok' => false, 'status' => 409, 'error' => 'Meja memiliki tagihan belum lunas; nomor tidak dapat diubah.'];
        }
        if ($hasUnpaid && !$isActive) {
            return ['ok' => false, 'status' => 409, 'error' => 'Meja memiliki tagihan belum lunas dan tidak dapat dinonaktifkan.'];
        }

        $updated = $this->tables->update($id, [
            'table_code' => $cleanCode,
            'label' => $cleanLabel,
            'is_active' => $isActive,
            'status' => !$isActive ? 'Nonaktif' : ($existing['status'] === 'Aktif' ? 'Aktif' : 'Tersedia'),
        ]);

        return ['ok' => true, 'status' => 200, 'data' => $this->attachQrData($updated)];
    }

    /** @return array{ok: bool, status: int, data?: array<string, mixed>, error?: string} */
    public function regenerateTableQr(int $id): array
    {
        if ($this->tables->findById($id) === null) {
            return ['ok' => false, 'status' => 404, 'error' => 'Meja tidak ditemukan.'];
        }

        $updated = $this->tables->update($id, ['qr_token' => $this->generateQrToken()]);
        return ['ok' => true, 'status' => 200, 'data' => $this->attachQrData($updated)];
    }

    /** @return array{ok: bool, status: int, data?: array<string, mixed>, error?: string} */
    public function closeTableSession(int $id): array
    {
        if ($this->tables instanceof TableSessionRepositoryInterface) {
            $result = $this->tables->closeTableSessionAtomic($id);
            if (!$result['ok']) {
                return ['ok' => false, 'status' => $result['status'], 'error' => $result['error'] ?? 'Gagal menutup sesi meja.'];
            }
            return [
                'ok' => true,
                'status' => 200,
                'data' => $this->attachQrData($result['data'] ?? [], $result['session'] ?? null),
            ];
        }

        $existing = $this->tables->findById($id);
        if ($existing === null) {
            return ['ok' => false, 'status' => 404, 'error' => 'Meja tidak ditemukan.'];
        }

        if ($this->tables->hasUnpaidOrders($id)) {
            return ['ok' => false, 'status' => 409, 'error' => 'Masih ada tagihan belum dibayar pada meja ini.'];
        }

        $this->tables->closeActiveSessions($id);
        $updated = $this->tables->update($id, [
            'status' => $existing['is_active'] ? 'Tersedia' : 'Nonaktif',
        ]);

        return ['ok' => true, 'status' => 200, 'data' => $this->attachQrData($updated)];
    }

    /** @return array{ok: bool, status: int, data?: array<string, mixed>, error?: string} */
    public function reopenTableSession(int $id, ?int $sessionId = null): array
    {
        if ($sessionId !== null && $sessionId <= 0) {
            return ['ok' => false, 'status' => 422, 'error' => 'ID sesi meja tidak valid.'];
        }

        if (!$this->tables instanceof TableSessionRepositoryInterface) {
            return ['ok' => false, 'status' => 501, 'error' => 'Fitur buka kembali sesi belum tersedia pada penyimpanan ini.'];
        }

        $result = $this->tables->reopenTableSessionAtomic($id, $sessionId);
        if (!$result['ok']) {
            return [
                'ok' => false,
                'status' => $result['status'],
                'error' => $result['error'] ?? 'Gagal membuka kembali sesi meja.',
            ];
        }

        return [
            'ok' => true,
            'status' => 200,
            'data' => $this->attachQrData($result['data'] ?? [], $result['session'] ?? null),
        ];
    }

    // ---- Staf ----

    /** @return array<int, array<string, mixed>> */
    public function listStaff(): array
    {
        return array_map(fn (User $u): array => $this->formatStaffPublic($u), $this->staff->listAll());
    }

    /** @param array<string, mixed> $input
     *  @return array{ok: bool, status: int, data?: array<string, mixed>, error?: string}
     */
    public function createStaff(array $input, ?string $photoPath = null): array
    {
        $cleanPhoto = $photoPath !== null ? trim($photoPath) : null;
        if ($cleanPhoto === '') {
            $cleanPhoto = null;
        }
        $cleanup = static function () use ($cleanPhoto): void {
            if ($cleanPhoto !== null) {
                Upload::deleteStaffPhoto($cleanPhoto);
            }
        };

        $name = trim((string) ($input['name'] ?? ''));
        $username = trim((string) ($input['username'] ?? ''));
        $role = trim((string) ($input['role'] ?? ''));
        $password = (string) ($input['password'] ?? '');

        if ($name === '' || mb_strlen($name, 'UTF-8') > 100) {
            $cleanup();
            return ['ok' => false, 'status' => 422, 'error' => 'Nama staf wajib diisi.'];
        }
        if ($username === '' || !preg_match('/^[A-Za-z0-9._-]{3,60}$/', $username)) {
            $cleanup();
            return ['ok' => false, 'status' => 422, 'error' => 'Username 3–60 karakter (huruf, angka, titik, "-", "_").'];
        }
        if (!User::isValidRole($role)) {
            $cleanup();
            return ['ok' => false, 'status' => 422, 'error' => 'Role harus Dapur, Kasir, atau Admin.'];
        }
        if (!Security::isValidNewPassword($password, $this->passwordMinLength)) {
            $cleanup();
            return ['ok' => false, 'status' => 422, 'error' => 'Password awal minimal ' . $this->passwordMinLength . ' karakter.'];
        }
        if ($cleanPhoto !== null && preg_match('#^/assets/images/staff/[a-f0-9]{32}\.(?:jpg|png|webp)$#', $cleanPhoto) !== 1) {
            return ['ok' => false, 'status' => 422, 'error' => 'Path foto profil tidak valid.'];
        }
        if ($this->staff->findByUsername($username) !== null) {
            $cleanup();
            return ['ok' => false, 'status' => 409, 'error' => 'Username sudah digunakan.'];
        }

        try {
            $created = $this->staff->create([
                'name' => $name,
                'username' => $username,
                'role' => $role,
                'password_hash' => Security::hashPassword($password),
                'is_active' => true,
                'photo_path' => $cleanPhoto,
            ]);
        } catch (\Throwable $e) {
            $cleanup();
            throw $e;
        }

        return ['ok' => true, 'status' => 201, 'data' => $this->formatStaffPublic($created)];
    }

    /** @param array<string, mixed> $input
     *  @return array{ok: bool, status: int, data?: array<string, mixed>, error?: string}
     */
    public function updateStaff(
        int $id,
        array $input,
        ?string $newPhotoPath = null,
        bool $removePhoto = false
    ): array {
        $cleanNewPhoto = $newPhotoPath !== null ? trim($newPhotoPath) : null;
        if ($cleanNewPhoto === '') {
            $cleanNewPhoto = null;
        }
        $cleanupNew = static function () use ($cleanNewPhoto): void {
            if ($cleanNewPhoto !== null) {
                Upload::deleteStaffPhoto($cleanNewPhoto);
            }
        };

        $existing = $this->staff->findById($id);
        if ($existing === null) {
            $cleanupNew();
            return ['ok' => false, 'status' => 404, 'error' => 'Staf tidak ditemukan.'];
        }

        $name = trim((string) ($input['name'] ?? $existing->name));
        $role = trim((string) ($input['role'] ?? $existing->role));
        $isActive = array_key_exists('is_active', $input)
            ? filter_var($input['is_active'], FILTER_VALIDATE_BOOL)
            : $existing->isActive;

        if ($name === '' || mb_strlen($name, 'UTF-8') > 100) {
            $cleanupNew();
            return ['ok' => false, 'status' => 422, 'error' => 'Nama staf wajib diisi.'];
        }
        if (!User::isValidRole($role)) {
            $cleanupNew();
            return ['ok' => false, 'status' => 422, 'error' => 'Role harus Dapur, Kasir, atau Admin.'];
        }
        if ($cleanNewPhoto !== null && preg_match('#^/assets/images/staff/[a-f0-9]{32}\.(?:jpg|png|webp)$#', $cleanNewPhoto) !== 1) {
            return ['ok' => false, 'status' => 422, 'error' => 'Path foto profil tidak valid.'];
        }

        $oldPhotoPath = $existing->photoPath;
        $payload = [
            'name' => $name,
            'role' => $role,
            'is_active' => $isActive,
        ];
        if ($cleanNewPhoto !== null) {
            $payload['photo_path'] = $cleanNewPhoto;
        } elseif ($removePhoto) {
            $payload['photo_path'] = null;
        }

        try {
            $updated = $this->staff->update($id, $payload);
        } catch (\Throwable $e) {
            $cleanupNew();
            throw $e;
        }

        if ($cleanNewPhoto !== null && $oldPhotoPath !== null && $oldPhotoPath !== $cleanNewPhoto) {
            Upload::deleteStaffPhoto($oldPhotoPath);
        } elseif ($removePhoto && $cleanNewPhoto === null && $oldPhotoPath !== null) {
            Upload::deleteStaffPhoto($oldPhotoPath);
        }

        return ['ok' => true, 'status' => 200, 'data' => $this->formatStaffPublic($updated)];
    }

    /** @return array{ok: bool, status: int, data?: array<string, mixed>, error?: string} */
    public function removeStaffPhoto(int $id): array
    {
        $existing = $this->staff->findById($id);
        if ($existing === null) {
            return ['ok' => false, 'status' => 404, 'error' => 'Staf tidak ditemukan.'];
        }

        $oldPhotoPath = $existing->photoPath;
        $updated = $this->staff->update($id, ['photo_path' => null]);

        if ($oldPhotoPath !== null) {
            Upload::deleteStaffPhoto($oldPhotoPath);
        }

        return ['ok' => true, 'status' => 200, 'data' => $this->formatStaffPublic($updated)];
    }

    /** @return array<string, mixed> */
    private function formatStaffPublic(User $user): array
    {
        $data = $user->toPublicArray();
        $data['photo_url'] = Upload::resolveStaffPhotoUrl($user->photoPath);
        return $data;
    }

    /** @return array{ok: bool, status: int, error?: string} */
    public function resetStaffPassword(int $id, string $newPassword, string $confirmPassword): array
    {
        if ($this->staff->findById($id) === null) {
            return ['ok' => false, 'status' => 404, 'error' => 'Staf tidak ditemukan.'];
        }
        if (!Security::isValidNewPassword($newPassword, $this->passwordMinLength) || $newPassword !== $confirmPassword) {
            return ['ok' => false, 'status' => 422, 'error' => 'Password baru min. ' . $this->passwordMinLength . ' karakter dan harus sama.'];
        }

        $this->staff->update($id, ['password_hash' => Security::hashPassword($newPassword)]);
        return ['ok' => true, 'status' => 200];
    }

    // ---- Pengaturan, Profil, & Ubah Password ----

    /** @return array<string, mixed> */
    public function getSettings(): array
    {
        return $this->settings->getRestaurantSettings() ?? [
            'name' => 'Dapur Pedas (contoh)',
            'address' => '',
            'receipt_note' => '',
            'logo_path' => null,
        ];
    }

    /** @param array<string, mixed> $input
     *  @return array{ok: bool, status: int, data?: array<string, mixed>, error?: string}
     */
    public function updateSettings(array $input): array
    {
        $existing = $this->settings->getRestaurantSettings();
        $payload = [];

        if (array_key_exists('name', $input) || $existing === null) {
            $name = trim((string) ($input['name'] ?? ($existing['name'] ?? '')));
            if ($name === '') {
                return ['ok' => false, 'status' => 422, 'error' => 'Nama restoran wajib diisi.'];
            }
            if (mb_strlen($name, 'UTF-8') > 120) {
                return ['ok' => false, 'status' => 422, 'error' => 'Nama restoran maksimal 120 karakter.'];
            }
            $payload['name'] = $name;
        }

        if (array_key_exists('address', $input)) {
            $address = trim((string) ($input['address'] ?? ''));
            if (mb_strlen($address, 'UTF-8') > 255) {
                return ['ok' => false, 'status' => 422, 'error' => 'Alamat restoran maksimal 255 karakter.'];
            }
            $payload['address'] = $address;
        }

        if (array_key_exists('receipt_note', $input)) {
            $receiptNote = trim((string) ($input['receipt_note'] ?? ''));
            if (mb_strlen($receiptNote, 'UTF-8') > 255) {
                return ['ok' => false, 'status' => 422, 'error' => 'Catatan kaki struk maksimal 255 karakter.'];
            }
            $payload['receipt_note'] = $receiptNote;
        }

        if ($payload === []) {
            return ['ok' => true, 'status' => 200, 'data' => $this->getSettings()];
        }

        $updated = $this->settings->updateRestaurantSettings($payload);

        return ['ok' => true, 'status' => 200, 'data' => $updated];
    }

    /** @return array{ok: bool, status: int, data?: array<string, mixed>, error?: string} */
    public function replaceRestaurantLogo(string $newLogoPath): array
    {
        $cleanNewPath = trim($newLogoPath);
        if (preg_match('#^/assets/images/logo/[a-f0-9]{32}\.(?:jpg|png|webp)$#', $cleanNewPath) !== 1) {
            return ['ok' => false, 'status' => 422, 'error' => 'Path logo tidak valid.'];
        }

        $existing = $this->settings->getRestaurantSettings();
        $oldLogoPath = $existing !== null && isset($existing['logo_path']) ? (string) $existing['logo_path'] : null;

        $payload = ['logo_path' => $cleanNewPath];
        if ($existing === null) {
            $payload['name'] = 'Dapur Pedas';
            $payload['address'] = '';
            $payload['receipt_note'] = '';
        }

        try {
            $updated = $this->settings->updateRestaurantSettings($payload);
        } catch (\Throwable $e) {
            Upload::deleteRestaurantLogo($cleanNewPath);
            throw $e;
        }

        if ($oldLogoPath !== null && $oldLogoPath !== '' && $oldLogoPath !== $cleanNewPath) {
            Upload::deleteRestaurantLogo($oldLogoPath);
        }

        return ['ok' => true, 'status' => 200, 'data' => $updated];
    }

    /** @return array{ok: bool, status: int, data?: array<string, mixed>, error?: string} */
    public function removeRestaurantLogo(): array
    {
        $existing = $this->settings->getRestaurantSettings();
        if ($existing === null) {
            return ['ok' => true, 'status' => 200, 'data' => $this->getSettings()];
        }

        $oldLogoPath = isset($existing['logo_path']) && $existing['logo_path'] !== ''
            ? (string) $existing['logo_path']
            : null;

        $updated = $this->settings->updateRestaurantSettings(['logo_path' => null]);

        if ($oldLogoPath !== null) {
            Upload::deleteRestaurantLogo($oldLogoPath);
        }

        return ['ok' => true, 'status' => 200, 'data' => $updated];
    }

    /** @return array{ok: bool, status: int, data?: array<string, mixed>, error?: string} */
    public function updateOwnProfile(int $userId, string $name): array
    {
        $cleanName = trim($name);
        if ($cleanName === '' || mb_strlen($cleanName, 'UTF-8') > 100) {
            return ['ok' => false, 'status' => 422, 'error' => 'Nama staf wajib diisi.'];
        }
        $existing = $this->staff->findById($userId);
        if ($existing === null) {
            return ['ok' => false, 'status' => 404, 'error' => 'Profil tidak ditemukan.'];
        }

        $updated = $this->staff->update($userId, ['name' => $cleanName]);
        return ['ok' => true, 'status' => 200, 'data' => $updated->toPublicArray()];
    }

    /** @return array{ok: bool, status: int, error?: string} */
    public function changeOwnPassword(int $userId, string $oldPassword, string $newPassword, string $confirmPassword): array
    {
        $existing = $this->staff->findById($userId);
        if ($existing === null) {
            return ['ok' => false, 'status' => 404, 'error' => 'Akun tidak ditemukan.'];
        }

        if ($oldPassword === '' || !Security::verifyPassword($oldPassword, $existing->passwordHash)) {
            return ['ok' => false, 'status' => 422, 'error' => 'Password lama tidak sesuai.'];
        }

        if (!Security::isValidNewPassword($newPassword, $this->passwordMinLength) || $newPassword !== $confirmPassword) {
            return ['ok' => false, 'status' => 422, 'error' => 'Password baru min. ' . $this->passwordMinLength . ' karakter dan harus sama.'];
        }

        $this->staff->update($userId, ['password_hash' => Security::hashPassword($newPassword)]);
        return ['ok' => true, 'status' => 200];
    }

    private function generateQrToken(): string
    {
        return bin2hex(random_bytes(16));
    }

    /** @param array<string, mixed> $table
     *  @param array<string, mixed>|null $sessionSummary
     *  @return array<string, mixed>
     */
    private function attachQrData(array $table, ?array $sessionSummary = null): array
    {
        $token = (string) ($table['qr_token'] ?? '');
        $table['qr_url'] = $token !== '' ? $this->appUrl . '/pelanggan?qr=' . rawurlencode($token) : '';

        if ($sessionSummary === null && $this->tables instanceof TableSessionRepositoryInterface && isset($table['id'])) {
            $tid = (int) $table['id'];
            if ($tid > 0) {
                $map = $this->tables->getSessionSummariesByTableIds([$tid]);
                $sessionSummary = $map[$tid] ?? null;
            }
        }

        $sessionStatus = is_array($sessionSummary) ? (string) ($sessionSummary['status'] ?? '') : null;
        $hasActiveSession = $sessionStatus === 'Aktif' || (string) ($table['status'] ?? '') === 'Aktif';
        $canReopenSession = !$hasActiveSession
            && $sessionStatus === 'Selesai'
            && (bool) ($table['is_active'] ?? false)
            && (string) ($table['status'] ?? '') !== 'Nonaktif';

        $table['current_session'] = $sessionSummary;
        $table['session_status'] = $sessionStatus !== '' ? $sessionStatus : null;
        $table['has_active_session'] = $hasActiveSession;
        $table['can_reopen_session'] = $canReopenSession;

        return $table;
    }
}