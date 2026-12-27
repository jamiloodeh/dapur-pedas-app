<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Security;
use App\Models\User;
use App\Repositories\Contracts\CatalogRepositoryInterface;

final class MenuAvailabilityService
{
    /** @var array<int, string> */
    private const ALLOWED_ROLES = [
        User::ROLE_ADMIN,
        User::ROLE_KASIR,
        User::ROLE_DAPUR,
    ];

    public function __construct(
        private readonly CatalogRepositoryInterface $catalog,
    ) {
    }

    /** @return array{ok: bool, status: int, data?: array<string, mixed>, error?: string} */
    public function listStaffMenus(string $actorRole): array
    {
        if (!in_array($actorRole, self::ALLOWED_ROLES, true)) {
            return ['ok' => false, 'status' => 403, 'error' => 'Akses ditolak.'];
        }

        $isAdmin = $actorRole === User::ROLE_ADMIN;
        $categories = $this->catalog->listCategories(false);
        $categoryMap = [];
        foreach ($categories as $cat) {
            $categoryMap[(int) $cat['id']] = [
                'name' => (string) ($cat['name'] ?? ''),
                'is_active' => (bool) ($cat['is_active'] ?? false),
            ];
        }

        $rawMenus = $this->catalog->listMenus(!$isAdmin);
        $menuIds = array_map(static fn (array $m): int => (int) ($m['id'] ?? 0), $rawMenus);
        $latestLogs = $this->catalog->listLatestMenuAvailabilityLogs($menuIds);

        $menus = [];
        foreach ($rawMenus as $menu) {
            $menuId = (int) ($menu['id'] ?? 0);
            $catId = (int) ($menu['category_id'] ?? 0);
            $catInfo = $categoryMap[$catId] ?? null;

            $isActive = (bool) ($menu['is_active'] ?? false);
            $isSoldOut = (bool) ($menu['is_sold_out'] ?? false);

            $menus[] = [
                'id' => $menuId,
                'category_id' => $catId,
                'category_name' => $catInfo !== null ? $catInfo['name'] : 'Tanpa kategori',
                'name' => (string) ($menu['name'] ?? ''),
                'description' => (string) ($menu['description'] ?? ''),
                'price_int' => (int) ($menu['price_int'] ?? 0),
                'image_path' => isset($menu['image_path']) && is_string($menu['image_path']) && Security::isSafeUrl($menu['image_path'])
                    ? $menu['image_path']
                    : null,
                'is_active' => $isActive,
                'is_sold_out' => $isSoldOut,
                'last_availability_change' => $latestLogs[$menuId] ?? null,
            ];
        }

        return [
            'ok' => true,
            'status' => 200,
            'data' => [
                'categories' => $isAdmin
                    ? $categories
                    : array_values(array_filter($categories, static fn (array $c): bool => (bool) ($c['is_active'] ?? false))),
                'menus' => $menus,
            ],
        ];
    }

    /**
     * Memperbarui hanya status is_sold_out pada satu menu.
     * Menolak properti tambahan di luar is_sold_out dan _csrf_token agar tidak ada
     * perubahan kolom menu lain dari endpoint ini.
     *
     * @param array<string, mixed> $input
     * @return array{ok: bool, status: int, data?: array<string, mixed>, error?: string}
     */
    public function updateSoldOutStatus(int $menuId, array $input, int $actorUserId, string $actorRole): array
    {
        if (!in_array($actorRole, self::ALLOWED_ROLES, true)) {
            return ['ok' => false, 'status' => 403, 'error' => 'Akses ditolak.'];
        }
        if ($actorUserId <= 0) {
            return ['ok' => false, 'status' => 401, 'error' => 'Sesi pengguna tidak valid.'];
        }
        if ($menuId <= 0) {
            return ['ok' => false, 'status' => 400, 'error' => 'ID menu tidak valid.'];
        }

        // Tolak payload yang menyertakan field lain selain is_sold_out (dan _csrf_token jika dikirim lewat body).
        $allowedKeys = ['is_sold_out', '_csrf_token'];
        foreach (array_keys($input) as $key) {
            if (!in_array((string) $key, $allowedKeys, true)) {
                return [
                    'ok' => false,
                    'status' => 422,
                    'error' => 'Endpoint ini hanya mengizinkan perubahan status ketersediaan (is_sold_out).',
                ];
            }
        }

        if (!array_key_exists('is_sold_out', $input)) {
            return ['ok' => false, 'status' => 422, 'error' => 'Field is_sold_out wajib dikirim.'];
        }

        $parsed = self::parseStrictSoldOut($input['is_sold_out']);
        if ($parsed === null) {
            return ['ok' => false, 'status' => 422, 'error' => 'Nilai is_sold_out harus berupa boolean atau 0/1.'];
        }

        $requireActive = $actorRole !== User::ROLE_ADMIN;
        $result = $this->catalog->updateMenuSoldOut($menuId, $parsed, $actorUserId, $requireActive);
        if ($result === null) {
            return ['ok' => false, 'status' => 404, 'error' => 'Menu tidak ditemukan.'];
        }
        if (!empty($result['forbidden_inactive'])) {
            return [
                'ok' => false,
                'status' => 403,
                'error' => 'Menu sedang dinonaktifkan oleh Admin dan tidak dapat diubah status habisnya.',
            ];
        }

        $menu = is_array($result['menu'] ?? null) ? $result['menu'] : [];
        if (isset($menu['image_path']) && (!is_string($menu['image_path']) || !Security::isSafeUrl($menu['image_path']))) {
            $menu['image_path'] = null;
        }
        $menu['last_availability_change'] = $result['last_availability_change'] ?? null;

        return [
            'ok' => true,
            'status' => 200,
            'data' => [
                'menu' => $menu,
                'previous_is_sold_out' => (bool) ($result['previous_is_sold_out'] ?? false),
                'new_is_sold_out' => (bool) ($result['new_is_sold_out'] ?? false),
                'changed' => (bool) ($result['changed'] ?? false),
                'last_availability_change' => $result['last_availability_change'] ?? null,
            ],
        ];
    }

    private static function parseStrictSoldOut(mixed $raw): ?bool
    {
        if (is_bool($raw)) {
            return $raw;
        }
        if ($raw === 1 || $raw === '1') {
            return true;
        }
        if ($raw === 0 || $raw === '0') {
            return false;
        }
        return null;
    }
}
