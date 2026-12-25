<?php

declare(strict_types=1);

use App\Helpers\Security;
use App\Models\User;
use App\Repositories\MySQL\Database;
use App\Repositories\MySQL\MySqlStaffRepository;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit("Skrip ini hanya dapat dijalankan melalui terminal (CLI).\n");
}

$appConfig = require dirname(__DIR__) . '/app/bootstrap.php';

function promptLine(string $label): string
{
    fwrite(STDOUT, $label);
    $line = fgets(STDIN);
    if ($line === false) {
        return '';
    }
    return trim($line);
}

function promptPassword(string $label): string
{
    fwrite(STDOUT, $label);

    $isUnixTty = DIRECTORY_SEPARATOR === '/'
        && function_exists('stream_isatty')
        && @stream_isatty(STDIN)
        && function_exists('shell_exec');

    if ($isUnixTty) {
        $oldMode = @shell_exec('stty -g');
        @shell_exec('stty -echo');
        $input = fgets(STDIN);
        if (is_string($oldMode) && trim($oldMode) !== '') {
            @shell_exec('stty ' . escapeshellarg(trim($oldMode)));
        } else {
            @shell_exec('stty echo');
        }
        fwrite(STDOUT, "\n");
        return $input === false ? '' : rtrim($input, "\r\n");
    }

    $input = fgets(STDIN);
    return $input === false ? '' : rtrim($input, "\r\n");
}

fwrite(STDOUT, "=== Pembuatan Akun Staf (Admin / Dapur / Kasir) ===\n");

if (DIRECTORY_SEPARATOR !== '/') {
    fwrite(STDOUT, "Catatan: di terminal Windows, karakter password mungkin terlihat saat diketik.\n");
}

$minLength = max(
    Security::PASSWORD_MIN_LENGTH,
    (int) ($appConfig['security']['password_min_length'] ?? Security::PASSWORD_MIN_LENGTH)
);

$roleOptions = [
    '1' => User::ROLE_ADMIN,
    '2' => User::ROLE_DAPUR,
    '3' => User::ROLE_KASIR,
];
$defaultNames = [
    User::ROLE_ADMIN => 'Administrator',
    User::ROLE_DAPUR => 'Staf Dapur',
    User::ROLE_KASIR => 'Staf Kasir',
];

try {
    $databaseConfig = require APP_ROOT . '/config/database.php';
    $database = new Database($databaseConfig);
    if (!$database->isConnected()) {
        fwrite(STDERR, "Gagal terhubung ke database MySQL. Periksa layanan MySQL dan file .env.\n");
        exit(1);
    }

    $staffRepository = new MySqlStaffRepository($database);

    fwrite(STDOUT, "\nPilih peran akun:\n");
    fwrite(STDOUT, "  1) Admin\n");
    fwrite(STDOUT, "  2) Dapur\n");
    fwrite(STDOUT, "  3) Kasir\n");
    $roleInput = promptLine('Pilihan peran [1]: ');
    if ($roleInput === '') {
        $roleInput = '1';
    }

    $selectedRole = null;
    if (isset($roleOptions[$roleInput])) {
        $selectedRole = $roleOptions[$roleInput];
    } else {
        $normalizedRole = ucfirst(strtolower($roleInput));
        if (User::isValidRole($normalizedRole)) {
            $selectedRole = $normalizedRole;
        }
    }

    if ($selectedRole === null) {
        fwrite(STDERR, "Pilihan peran tidak valid. Pilih 1 (Admin), 2 (Dapur), atau 3 (Kasir).\n");
        exit(1);
    }

    $defaultName = $defaultNames[$selectedRole] ?? 'Staf';
    $displayName = promptLine("Nama lengkap [{$defaultName}]: ");
    if ($displayName === '') {
        $displayName = $defaultName;
    }
    if (mb_strlen($displayName, 'UTF-8') > 100) {
        fwrite(STDERR, "Nama lengkap maksimal 100 karakter.\n");
        exit(1);
    }

    $username = promptLine('Nama pengguna (3-60 karakter, huruf/angka/._-): ');
    if (preg_match('/^[A-Za-z0-9._-]{3,60}$/', $username) !== 1) {
        fwrite(STDERR, "Format nama pengguna tidak valid. Gunakan 3-60 karakter huruf, angka, titik, garis bawah, atau tanda hubung.\n");
        exit(1);
    }

    $existing = $staffRepository->findByUsername($username);
    if ($existing !== null) {
        fwrite(STDERR, "Nama pengguna '{$username}' sudah terdaftar. Pilih nama pengguna lain.\n");
        exit(1);
    }

    $password = promptPassword("Password (minimal {$minLength} karakter): ");
    if (!Security::isValidNewPassword($password, $minLength)) {
        fwrite(STDERR, "Password terlalu pendek. Minimal {$minLength} karakter.\n");
        exit(1);
    }

    $confirmation = promptPassword('Konfirmasi password: ');
    if (!hash_equals($password, $confirmation)) {
        fwrite(STDERR, "Konfirmasi password tidak cocok.\n");
        exit(1);
    }

    $created = $staffRepository->create([
        'name' => $displayName,
        'username' => $username,
        'password_hash' => Security::hashPassword($password),
        'role' => $selectedRole,
        'is_active' => true,
    ]);

    fwrite(STDOUT, "\nAkun {$created->role} berhasil dibuat.\n");
    fwrite(STDOUT, "ID       : {$created->id}\n");
    fwrite(STDOUT, "Nama     : {$created->name}\n");
    fwrite(STDOUT, "Username : {$created->username}\n");
    fwrite(STDOUT, "Peran    : {$created->role}\n");
    fwrite(STDOUT, "Silakan masuk melalui http://localhost:8000/login\n");
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, "Gagal membuat akun staf: " . $e->getMessage() . "\n");
    exit(1);
}
