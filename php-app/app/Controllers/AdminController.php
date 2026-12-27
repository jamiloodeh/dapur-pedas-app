<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Logger;
use App\Helpers\Response;
use App\Helpers\Upload;
use App\Middleware\AuthMiddleware;
use App\Models\User;
use App\Services\AdminService;
use RuntimeException;

final class AdminController
{
    public function __construct(
        private readonly AdminService $admin,
        private readonly AuthMiddleware $auth,
    ) {
    }

    public function getCatalog(): never
    {
        $this->auth->requireRole([User::ROLE_ADMIN]);
        $this->guard(fn (): array => ['ok' => true, 'data' => $this->admin->listAllCatalog()]);
    }

    public function saveCategory(?int $id = null): never
    {
        $this->auth->requireRole([User::ROLE_ADMIN]);
        $input = $this->readInputAndVerifyCsrf();
        $this->guard(function () use ($id, $input): array {
            return $this->admin->saveCategory(
                $id,
                (string) ($input['name'] ?? ''),
                array_key_exists('is_active', $input) ? filter_var($input['is_active'], FILTER_VALIDATE_BOOL) : true,
                (int) ($input['sort_order'] ?? 0),
            );
        });
    }

    public function deleteCategory(int $id): never
    {
        $this->auth->requireRole([User::ROLE_ADMIN]);
        $this->readInputAndVerifyCsrf();
        $this->guard(fn (): array => $this->admin->deleteCategory($id));
    }

    public function saveMenu(?int $id = null): never
    {
        $this->auth->requireRole([User::ROLE_ADMIN]);
        $input = $this->readInputAndVerifyCsrf();

        $imagePath = null;
        if (isset($_FILES['image']) && is_array($_FILES['image']) && (int) ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $upload = Upload::saveMenuImage($_FILES['image']);
            if (!$upload['ok']) {
                Response::json(['ok' => false, 'error' => $upload['error'] ?? 'Upload foto gagal.'], 422);
            }
            $imagePath = $upload['path'] ?? null;
        }

        $this->guard(fn (): array => $this->admin->saveMenu($id, $input, $imagePath));
    }

    public function deleteMenu(int $id): never
    {
        $this->auth->requireRole([User::ROLE_ADMIN]);
        $this->readInputAndVerifyCsrf();
        $this->guard(fn (): array => $this->admin->deleteMenu($id));
    }

    public function saveSpiceLevel(?int $id = null): never
    {
        $this->auth->requireRole([User::ROLE_ADMIN]);
        $input = $this->readInputAndVerifyCsrf();
        $this->guard(function () use ($id, $input): array {
            return $this->admin->saveSpiceLevel(
                $id,
                (string) ($input['name'] ?? ''),
                (string) ($input['extra_price_int'] ?? ''),
                array_key_exists('is_active', $input) ? filter_var($input['is_active'], FILTER_VALIDATE_BOOL) : true,
                (int) ($input['sort_order'] ?? 0),
            );
        });
    }

    public function saveAddon(?int $id = null): never
    {
        $this->auth->requireRole([User::ROLE_ADMIN]);
        $input = $this->readInputAndVerifyCsrf();
        $this->guard(function () use ($id, $input): array {
            return $this->admin->saveAddon(
                $id,
                (string) ($input['name'] ?? ''),
                (string) ($input['price_int'] ?? ''),
                array_key_exists('is_active', $input) ? filter_var($input['is_active'], FILTER_VALIDATE_BOOL) : true,
            );
        });
    }

    public function deleteAddon(int $id): never
    {
        $this->auth->requireRole([User::ROLE_ADMIN]);
        $this->readInputAndVerifyCsrf();
        $this->guard(fn (): array => $this->admin->deleteAddon($id));
    }

    public function listTables(): never
    {
        $this->auth->requireRole([User::ROLE_ADMIN]);
        $this->guard(fn (): array => ['ok' => true, 'data' => $this->admin->listTablesWithQrUrl()]);
    }

    public function saveTable(?int $id = null): never
    {
        $this->auth->requireRole([User::ROLE_ADMIN]);
        $input = $this->readInputAndVerifyCsrf();
        $this->guard(function () use ($id, $input): array {
            return $this->admin->saveTable(
                $id,
                (string) ($input['table_code'] ?? ''),
                (string) ($input['label'] ?? ''),
                array_key_exists('is_active', $input) ? filter_var($input['is_active'], FILTER_VALIDATE_BOOL) : true,
            );
        });
    }

    public function regenerateTableQr(int $id): never
    {
        $this->auth->requireRole([User::ROLE_ADMIN]);
        $this->readInputAndVerifyCsrf();
        $this->guard(fn (): array => $this->admin->regenerateTableQr($id));
    }

    public function closeTableSession(int $id): never
    {
        $this->auth->requireRole([User::ROLE_ADMIN]);
        $this->readInputAndVerifyCsrf();
        $this->guard(fn (): array => $this->admin->closeTableSession($id));
    }

    public function reopenTableSession(int $id): never
    {
        $this->auth->requireRole([User::ROLE_ADMIN]);
        $input = $this->readInputAndVerifyCsrf();
        $rawSessionId = $input['session_id'] ?? null;
        $sessionId = null;

        if ($rawSessionId !== null && $rawSessionId !== '') {
            if (is_int($rawSessionId)) {
                $sessionId = $rawSessionId;
            } elseif (is_string($rawSessionId) && ctype_digit(trim($rawSessionId))) {
                $sessionId = (int) trim($rawSessionId);
            } else {
                $sessionId = 0;
            }
        }

        $this->guard(fn (): array => $this->admin->reopenTableSession($id, $sessionId));
    }

    public function listStaff(): never
    {
        $this->auth->requireRole([User::ROLE_ADMIN]);
        $this->guard(fn (): array => ['ok' => true, 'data' => $this->admin->listStaff()]);
    }

    public function createStaff(): never
    {
        $this->auth->requireRole([User::ROLE_ADMIN]);
        $input = $this->readInputAndVerifyCsrf();

        $photoPath = null;
        if (
            isset($_FILES['photo'])
            && is_array($_FILES['photo'])
            && (int) ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
        ) {
            $upload = Upload::saveStaffPhoto($_FILES['photo']);
            if (!$upload['ok'] || !isset($upload['path'])) {
                Response::json(['ok' => false, 'error' => $upload['error'] ?? 'Upload foto profil gagal.'], 422);
            }
            $photoPath = (string) $upload['path'];
        }

        $this->guard(function () use ($input, $photoPath): array {
            try {
                return $this->admin->createStaff($input, $photoPath);
            } catch (\Throwable $e) {
                if ($photoPath !== null) {
                    Upload::deleteStaffPhoto($photoPath);
                }
                throw $e;
            }
        });
    }

    public function updateStaff(int $id): never
    {
        $adminUser = $this->auth->requireRole([User::ROLE_ADMIN]);
        $adminUserId = (int) $adminUser['id'];
        $input = $this->readInputAndVerifyCsrf();

        $photoPath = null;
        if (
            isset($_FILES['photo'])
            && is_array($_FILES['photo'])
            && (int) ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
        ) {
            $upload = Upload::saveStaffPhoto($_FILES['photo']);
            if (!$upload['ok'] || !isset($upload['path'])) {
                Response::json(['ok' => false, 'error' => $upload['error'] ?? 'Upload foto profil gagal.'], 422);
            }
            $photoPath = (string) $upload['path'];
        }

        $removePhoto = filter_var($input['remove_photo'] ?? false, FILTER_VALIDATE_BOOL);

        $this->guard(function () use ($id, $adminUserId, $input, $photoPath, $removePhoto): array {
            try {
                $result = $this->admin->updateStaff($id, $input, $photoPath, $removePhoto);
                if (!empty($result['ok']) && $id === $adminUserId && isset($result['data']) && is_array($result['data'])) {
                    if (isset($result['data']['name']) && is_string($result['data']['name'])) {
                        $this->auth->refreshCurrentUserName($id, $result['data']['name']);
                    }
                    if (array_key_exists('photo_path', $result['data'])) {
                        $nextPhoto = is_string($result['data']['photo_path']) ? $result['data']['photo_path'] : null;
                        $this->auth->refreshCurrentUserPhoto($id, $nextPhoto);
                    }
                }
                return $result;
            } catch (\Throwable $e) {
                if ($photoPath !== null) {
                    Upload::deleteStaffPhoto($photoPath);
                }
                throw $e;
            }
        });
    }

    public function deleteStaffPhoto(int $id): never
    {
        $adminUser = $this->auth->requireRole([User::ROLE_ADMIN]);
        $adminUserId = (int) $adminUser['id'];
        $this->readInputAndVerifyCsrf();
        $this->guard(function () use ($id, $adminUserId): array {
            $result = $this->admin->removeStaffPhoto($id);
            if (!empty($result['ok']) && $id === $adminUserId) {
                $this->auth->refreshCurrentUserPhoto($id, null);
            }
            return $result;
        });
    }

    public function resetStaffPassword(int $id): never
    {
        $this->auth->requireRole([User::ROLE_ADMIN]);
        $input = $this->readInputAndVerifyCsrf();
        $this->guard(fn (): array => $this->admin->resetStaffPassword(
            $id,
            (string) ($input['new_password'] ?? ''),
            (string) ($input['confirm_password'] ?? ''),
        ));
    }

    public function getSettings(): never
    {
        $this->auth->requireRole([User::ROLE_ADMIN]);
        $this->guard(fn (): array => ['ok' => true, 'data' => $this->admin->getSettings()]);
    }

    public function updateSettings(): never
    {
        $this->auth->requireRole([User::ROLE_ADMIN]);
        $input = $this->readInputAndVerifyCsrf();
        $this->guard(fn (): array => $this->admin->updateSettings($input));
    }

    public function uploadRestaurantLogo(): never
    {
        $this->auth->requireRole([User::ROLE_ADMIN]);
        $this->readInputAndVerifyCsrf();

        if (
            !isset($_FILES['logo'])
            || !is_array($_FILES['logo'])
            || (int) ($_FILES['logo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE
        ) {
            Response::json(['ok' => false, 'error' => 'Pilih file logo terlebih dahulu.'], 422);
        }

        $upload = Upload::saveRestaurantLogo($_FILES['logo']);
        if (!$upload['ok'] || !isset($upload['path'])) {
            Response::json(['ok' => false, 'error' => $upload['error'] ?? 'Upload logo gagal.'], 422);
        }

        $newPath = (string) $upload['path'];
        $this->guard(function () use ($newPath): array {
            try {
                return $this->admin->replaceRestaurantLogo($newPath);
            } catch (\Throwable $e) {
                Upload::deleteRestaurantLogo($newPath);
                throw $e;
            }
        });
    }

    public function deleteRestaurantLogo(): never
    {
        $this->auth->requireRole([User::ROLE_ADMIN]);
        $this->readInputAndVerifyCsrf();
        $this->guard(fn (): array => $this->admin->removeRestaurantLogo());
    }

    public function updateOwnProfile(): never
    {
        $user = $this->auth->requireRole([User::ROLE_ADMIN]);
        $input = $this->readInputAndVerifyCsrf();
        $userId = (int) $user['id'];
        $this->guard(function () use ($userId, $input): array {
            $result = $this->admin->updateOwnProfile($userId, (string) ($input['name'] ?? ''));
            if (!empty($result['ok']) && isset($result['data']['name'])) {
                $this->auth->refreshCurrentUserName($userId, (string) $result['data']['name']);
            }
            return $result;
        });
    }

    public function changeOwnPassword(): never
    {
        $user = $this->auth->requireRole([User::ROLE_ADMIN]);
        $input = $this->readInputAndVerifyCsrf();
        $this->guard(fn (): array => $this->admin->changeOwnPassword(
            (int) $user['id'],
            (string) ($input['old_password'] ?? ''),
            (string) ($input['new_password'] ?? ''),
            (string) ($input['confirm_password'] ?? ''),
        ));
    }

    /** @param callable(): array<string, mixed> $action */
    private function guard(callable $action): never
    {
        try {
            $result = $action();
        } catch (RuntimeException $e) {
            Logger::warning('Admin action unavailable', ['reason' => $e->getMessage()]);
            Response::json(['ok' => false, 'error' => 'Layanan data belum terhubung ke database.'], 503);
        }

        $status = isset($result['status']) ? (int) $result['status'] : 200;
        unset($result['status']);
        Response::json($result, $status);
    }

    /** @return array<string, mixed> */
    private function readInputAndVerifyCsrf(): array
    {
        $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
        $payload = [];
        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input');
            if ($raw !== false && trim($raw) !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $payload = $decoded;
                }
            }
        } elseif (is_array($_POST)) {
            $payload = $_POST;
        }

        $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        $token = is_string($headerToken) && trim($headerToken) !== ''
            ? trim($headerToken)
            : (isset($payload['_csrf_token']) && is_string($payload['_csrf_token']) ? trim($payload['_csrf_token']) : null);

        AuthMiddleware::requireCsrf($token);
        return $payload;
    }
}
