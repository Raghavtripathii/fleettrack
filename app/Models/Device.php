<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Device
{
/** @return list<array<string, mixed>> */
    public static function all(): array
    {
        return Database::connect()->query(
            'SELECT d.*, v.reg_no AS vehicle_reg
             FROM devices d LEFT JOIN vehicles v ON v.id=d.vehicle_id
             ORDER BY d.id DESC'
        )->fetchAll();
    }

/** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        $stmt = Database::connect()->prepare(
            'SELECT d.*, v.reg_no AS vehicle_reg
             FROM devices d LEFT JOIN vehicles v ON v.id=d.vehicle_id WHERE d.id=?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

/** @return array<string, mixed> */
    public static function create(string $imei, ?int $vehicleId): array
    {
        $apiKey = bin2hex(random_bytes(32));
        $prefix = substr($apiKey, 0, 10);
        $hash = hash('sha256', $apiKey);

        $stmt = Database::connect()->prepare(
            'INSERT INTO devices (imei, vehicle_id, key_prefix, key_hash, is_active)
             VALUES (?, ?, ?, ?, 1)'
        );
        $stmt->execute([$imei, $vehicleId, $prefix, $hash]);

        return [
            'id' => (int) Database::connect()->lastInsertId(),
            'api_key' => $apiKey,
        ];
    }

/** @return array<string, mixed>|null */
    public static function rotateApiKey(int $id): ?array
    {
        $device = self::find($id);

        if (!$device) {
            return null;
        }

        $apiKey = bin2hex(random_bytes(32));
        $prefix = substr($apiKey, 0, 10);
        $hash = hash('sha256', $apiKey);

        $stmt = Database::connect()->prepare(
            'UPDATE devices
             SET key_prefix = ?, key_hash = ?
             WHERE id = ? AND is_active = 1'
        );

        $stmt->execute([$prefix, $hash, $id]);

        if ($stmt->rowCount() !== 1) {
            return null;
        }

        return [
            'id' => $id,
            'api_key' => $apiKey,
        ];
    }

    public static function setVehicle(int $id, ?int $vehicleId): void
    {
        $stmt = Database::connect()->prepare(
            'UPDATE devices SET vehicle_id=? WHERE id=?'
        );
        $stmt->execute([$vehicleId, $id]);
    }
}
