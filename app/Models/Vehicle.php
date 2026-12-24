<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Vehicle
{
/** @return array<string, mixed> */
    public static function paginate(string $search = '', int $page = 1, int $perPage = 10): array
    {
        $pdo = Database::connect();
        $where = '';
        $params = [];

        if ($search !== '') {
            $where = 'WHERE v.reg_no LIKE ? OR v.name LIKE ? OR v.type LIKE ? OR d.name LIKE ?';
            $term = '%' . $search . '%';
            $params = [$term, $term, $term, $term];
        }

        $count = $pdo->prepare(
            "SELECT COUNT(*) FROM vehicles v LEFT JOIN drivers d ON d.id=v.driver_id $where"
        );
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $stmt = $pdo->prepare(
            "SELECT v.*, d.name AS driver_name
             FROM vehicles v LEFT JOIN drivers d ON d.id=v.driver_id
             $where ORDER BY v.id DESC LIMIT $perPage OFFSET $offset"
        );
        $stmt->execute($params);

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'pages' => max(1, (int) ceil($total / $perPage)),
            'page' => $page,
        ];
    }

/** @return list<array<string, mixed>> */
    public static function all(): array
    {
        return Database::connect()->query(
            'SELECT id, reg_no, name FROM vehicles ORDER BY name'
        )->fetchAll();
    }

/** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        $stmt = Database::connect()->prepare(
            'SELECT v.*, d.name AS driver_name, d.phone AS driver_phone
             FROM vehicles v LEFT JOIN drivers d ON d.id=v.driver_id WHERE v.id=?'
        );
        $stmt->execute([$id]);
        $vehicle = $stmt->fetch();

        if (!$vehicle) {
            return null;
        }

        $stmt = Database::connect()->prepare(
            'SELECT id, imei, key_prefix, is_active, last_seen_at, created_at
             FROM devices WHERE vehicle_id=? ORDER BY id DESC'
        );
        $stmt->execute([$id]);
        $vehicle['devices'] = $stmt->fetchAll();

        return $vehicle;
    }

    /**
 * @param array<string, mixed> $data
 */
/** @param array<string, mixed> $data */
public static function create(array $data): int
    {
        $stmt = Database::connect()->prepare(
            'INSERT INTO vehicles (reg_no,name,type,driver_id,speed_limit_kmh,is_active)
             VALUES (?,?,?,?,?,?)'
        );
        $stmt->execute([
            strtoupper($data['reg_no']),
            $data['name'],
            $data['type'],
            $data['driver_id'] ?: null,
            $data['speed_limit_kmh'],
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
            'UPDATE vehicles SET reg_no=?, name=?, type=?, driver_id=?,
             speed_limit_kmh=?, is_active=? WHERE id=?'
        );
        $stmt->execute([
            strtoupper($data['reg_no']),
            $data['name'],
            $data['type'],
            $data['driver_id'] ?: null,
            $data['speed_limit_kmh'],
            $data['is_active'],
            $id,
        ]);
    }
}
