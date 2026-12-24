<?php

declare(strict_types=1);

namespace App\Repositories\MySQL;

use App\Repositories\Contracts\SettingsRepositoryInterface;
use PDO;

final class MySqlSettingsRepository implements SettingsRepositoryInterface
{
    private const TABLE = 'restaurant_settings';
    private const SELECT_FIELDS = 'id, name, address, receipt_note, logo_path, updated_at';

    public function __construct(
        private readonly Database $db,
    ) {
    }

    public function getRestaurantSettings(): ?array
    {
        $stmt = $this->db->pdo()->prepare(
            'SELECT ' . self::SELECT_FIELDS . ' FROM ' . self::TABLE . ' ORDER BY id ASC LIMIT 1'
        );
        $stmt->execute();

        $row = $stmt->fetch();
        return is_array($row) ? $this->normalize($row) : null;
    }

    public function updateRestaurantSettings(array $data): array
    {
        return $this->db->transaction(function (PDO $pdo) use ($data): array {
            $findStmt = $pdo->prepare(
                'SELECT id FROM ' . self::TABLE . ' ORDER BY id ASC LIMIT 1 FOR UPDATE'
            );
            $findStmt->execute();
            $existingId = $findStmt->fetchColumn();

            $now = Database::nowUtcSql();

            if ($existingId === false) {
                $logoPath = isset($data['logo_path']) && $data['logo_path'] !== '' ? (string) $data['logo_path'] : null;
                $insertStmt = $pdo->prepare(
                    'INSERT INTO ' . self::TABLE . ' (name, address, receipt_note, logo_path, updated_at) '
                    . 'VALUES (:name, :address, :receipt_note, :logo_path, :updated_at)'
                );
                $insertStmt->bindValue(':name', (string) ($data['name'] ?? ''), PDO::PARAM_STR);
                $insertStmt->bindValue(':address', (string) ($data['address'] ?? ''), PDO::PARAM_STR);
                $insertStmt->bindValue(':receipt_note', (string) ($data['receipt_note'] ?? ''), PDO::PARAM_STR);
                $insertStmt->bindValue(':logo_path', $logoPath, $logoPath === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
                $insertStmt->bindValue(':updated_at', $now, PDO::PARAM_STR);
                $insertStmt->execute();
                $targetId = (int) $pdo->lastInsertId();
            } else {
                $targetId = (int) $existingId;
                $sets = [];
                $params = [':id' => [$targetId, PDO::PARAM_INT]];

                if (array_key_exists('name', $data)) {
                    $sets[] = 'name = :name';
                    $params[':name'] = [(string) $data['name'], PDO::PARAM_STR];
                }
                if (array_key_exists('address', $data)) {
                    $sets[] = 'address = :address';
                    $params[':address'] = [(string) $data['address'], PDO::PARAM_STR];
                }
                if (array_key_exists('receipt_note', $data)) {
                    $sets[] = 'receipt_note = :receipt_note';
                    $params[':receipt_note'] = [(string) $data['receipt_note'], PDO::PARAM_STR];
                }
                if (array_key_exists('logo_path', $data)) {
                    $logoPath = $data['logo_path'] !== null && $data['logo_path'] !== '' ? (string) $data['logo_path'] : null;
                    $sets[] = 'logo_path = :logo_path';
                    $params[':logo_path'] = [$logoPath, $logoPath === null ? PDO::PARAM_NULL : PDO::PARAM_STR];
                }

                $sets[] = 'updated_at = :updated_at';
                $params[':updated_at'] = [$now, PDO::PARAM_STR];

                $updateStmt = $pdo->prepare(
                    'UPDATE ' . self::TABLE . ' SET ' . implode(', ', $sets) . ' WHERE id = :id'
                );
                foreach ($params as $key => [$val, $type]) {
                    $updateStmt->bindValue($key, $val, $type);
                }
                $updateStmt->execute();
            }

            $readStmt = $pdo->prepare(
                'SELECT ' . self::SELECT_FIELDS . ' FROM ' . self::TABLE . ' WHERE id = :id LIMIT 1'
            );
            $readStmt->bindValue(':id', $targetId, PDO::PARAM_INT);
            $readStmt->execute();
            $row = $readStmt->fetch();

            return is_array($row) ? $this->normalize($row) : [];
        });
    }

    /** @param array<string, mixed> $row
     *  @return array<string, mixed>
     */
    private function normalize(array $row): array
    {
        return [
            'id' => (int) ($row['id'] ?? 0),
            'name' => (string) ($row['name'] ?? ''),
            'address' => (string) ($row['address'] ?? ''),
            'receipt_note' => (string) ($row['receipt_note'] ?? ''),
            'logo_path' => isset($row['logo_path']) && $row['logo_path'] !== '' ? (string) $row['logo_path'] : null,
            'updated_at' => isset($row['updated_at']) ? Database::toIsoUtc((string) $row['updated_at']) : null,
        ];
    }
}
