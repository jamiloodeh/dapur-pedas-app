<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Logger;
use App\Helpers\Security;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;

final class AuthService
{
    private const SESSION_USER_KEY = '_auth_user';
    private const MAX_USERNAME_LENGTH = 60;

    public function __construct(
        private readonly UserRepositoryInterface $users,
    ) {
    }

    /**
     * Memverifikasi kredensial staf menggunakan password_verify() dan
     * meregenerasi session ID setelah login berhasil.
     *
     * @return array{ok: bool, status: int, user?: array<string, mixed>, error?: string}
     */
    public function attemptLogin(string $username, string $plainPassword): array
    {
        $cleanUsername = trim($username);
        if ($cleanUsername === '' || $plainPassword === '') {
            return [
                'ok' => false,
                'status' => 422,
                'error' => 'Nama pengguna dan password wajib diisi.',
            ];
        }

        if (mb_strlen($cleanUsername, 'UTF-8') > self::MAX_USERNAME_LENGTH) {
            return [
                'ok' => false,
                'status' => 422,
                'error' => 'Nama pengguna terlalu panjang.',
            ];
        }

        $user = $this->users->findByUsername($cleanUsername);
        if ($user === null || $user->passwordHash === '' || !Security::verifyPassword($plainPassword, $user->passwordHash)) {
            Logger::warning('Failed login attempt', ['username' => $cleanUsername]);
            return [
                'ok' => false,
                'status' => 401,
                'error' => 'Nama pengguna atau password salah.',
            ];
        }

        if (!$user->isActive) {
            Logger::warning('Inactive user login blocked', ['user_id' => $user->id]);
            return [
                'ok' => false,
                'status' => 403,
                'error' => 'Akun staf sedang dinonaktifkan. Hubungi Admin.',
            ];
        }

        if (!User::isValidRole($user->role)) {
            Logger::error('User has invalid role', ['user_id' => $user->id]);
            return [
                'ok' => false,
                'status' => 403,
                'error' => 'Peran akun tidak valid. Hubungi Admin.',
            ];
        }

        Security::regenerateSession();
        $publicUser = $user->toPublicArray();
        $_SESSION[self::SESSION_USER_KEY] = $publicUser;
        // Buat ulang CSRF token setelah login untuk mencegah session fixation.
        unset($_SESSION['_csrf_token']);
        Security::csrfToken();

        Logger::info('User logged in', ['user_id' => $user->id, 'role' => $user->role]);

        return [
            'ok' => true,
            'status' => 200,
            'user' => $publicUser,
        ];
    }

    /** @return array<string, mixed>|null */
    public function currentUser(): ?array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return null;
        }

        $user = $_SESSION[self::SESSION_USER_KEY] ?? null;
        if (!is_array($user) || empty($user['id']) || empty($user['role'])) {
            return null;
        }

        return [
            'id' => (int) $user['id'],
            'name' => (string) ($user['name'] ?? ''),
            'username' => (string) ($user['username'] ?? ''),
            'role' => (string) $user['role'],
            'is_active' => (bool) ($user['is_active'] ?? true),
            'photo_path' => isset($user['photo_path']) && is_string($user['photo_path']) && trim($user['photo_path']) !== ''
                ? trim($user['photo_path'])
                : null,
        ];
    }

    /**
     * Memperbarui nama tampilan pada session pengguna yang sedang login
     * tanpa mengubah struktur autentikasi atau role lain.
     */
    public function updateSessionUserName(int $userId, string $name): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $user = $_SESSION[self::SESSION_USER_KEY] ?? null;
        if (!is_array($user) || (int) ($user['id'] ?? 0) !== $userId) {
            return;
        }

        $cleanName = trim($name);
        if ($cleanName === '') {
            return;
        }

        $user['name'] = $cleanName;
        $_SESSION[self::SESSION_USER_KEY] = $user;
    }

    /**
     * Memperbarui photo_path pada session pengguna yang sedang login
     * agar perubahan foto oleh Admin langsung sinkron.
     */
    public function updateSessionUserPhoto(int $userId, ?string $photoPath): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $user = $_SESSION[self::SESSION_USER_KEY] ?? null;
        if (!is_array($user) || (int) ($user['id'] ?? 0) !== $userId) {
            return;
        }

        $cleanPath = $photoPath !== null ? trim($photoPath) : '';
        $user['photo_path'] = $cleanPath !== '' ? $cleanPath : null;
        $_SESSION[self::SESSION_USER_KEY] = $user;
    }

    public function logout(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $userId = $_SESSION[self::SESSION_USER_KEY]['id'] ?? null;
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires' => time() - 3600,
                    'path' => $params['path'] ?: '/',
                    'domain' => $params['domain'] ?: '',
                    'secure' => (bool) $params['secure'],
                    'httponly' => (bool) $params['httponly'],
                    'samesite' => $params['samesite'] ?: 'Lax',
                ]
            );
        }

        session_destroy();

        if ($userId !== null) {
            Logger::info('User logged out', ['user_id' => (int) $userId]);
        }
    }
}
