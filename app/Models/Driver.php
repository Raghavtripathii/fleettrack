<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Driver
{
/** @return list<array<string, mixed>> */
    public static function all(): array
    {
        return Database::connect()->query(
            'SELECT * FROM drivers ORDER BY id DESC'
        )->fetchAll();
    }

/** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        $stmt = Database::connect()->prepare('SELECT * FROM drivers WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
 * @param array<string, mixed> $data
 */
/** @param array<string, mixed> $data */
public static function create(array $data): int
    {
        $stmt = Database::connect()->prepare(
            'INSERT INTO drivers (name, phone, license_no, is_active)
             VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['name'],
            $data['phone'] ?: null,
            $data['license_no'] ?: null,
            $data['is_active'],
        ]);

        return (int) Database::connect()->lastInsertId();
    }

    /**
 * @param array<string, mixed> $data
 */
/** @param array<string, mixed> $data */
public static function update(int $id, array $data): void
    {
        $stmt = Database::connect()->prepare(
            'UPDATE drivers SET name=?, phone=?, license_no=?, is_active=? WHERE id=?'
        );
        $stmt->execute([
            $data['name'],
            $data['phone'] ?: null,
            $data['license_no'] ?: null,
            $data['is_active'],
            $id,
        ]);
    }
}
