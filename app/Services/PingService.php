<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

final class PingService
{
    private TripService $tripService;

    public function __construct()
    {
        $this->tripService = new TripService();
    }

    /**
 * @param array<string, mixed> $data
 * @return array{imei: string, ts: string, lat: float, lng: float, speed: float, heading: float, ignition: bool}
 */
public function validate(array $data): array
    {
        foreach (
            ['imei', 'ts', 'lat', 'lng', 'speed', 'heading', 'ignition']
            as $key
        ) {
            if (!array_key_exists($key, $data)) {
                throw new RuntimeException("Missing field: {$key}");
            }
        }

        $timestamp = strtotime((string) $data['ts']);

        if ($timestamp === false) {
            throw new RuntimeException('Invalid timestamp.');
        }

        if ($timestamp > time() + 300) {
            throw new RuntimeException(
                'Timestamp is too far in the future.'
            );
        }

        $lat = filter_var($data['lat'], FILTER_VALIDATE_FLOAT);
        $lng = filter_var($data['lng'], FILTER_VALIDATE_FLOAT);
        $speed = filter_var($data['speed'], FILTER_VALIDATE_FLOAT);
        $heading = filter_var($data['heading'], FILTER_VALIDATE_FLOAT);

        if ($lat === false || $lat < -90 || $lat > 90) {
            throw new RuntimeException('Invalid latitude.');
        }

        if ($lng === false || $lng < -180 || $lng > 180) {
            throw new RuntimeException('Invalid longitude.');
        }

        if ($speed === false || $speed < 0 || $speed > 300) {
            throw new RuntimeException('Invalid speed.');
        }

        if ($heading === false || $heading < 0 || $heading > 360) {
            throw new RuntimeException('Invalid heading.');
        }

        $ignition = filter_var(
            $data['ignition'],
            FILTER_VALIDATE_BOOLEAN,
            FILTER_NULL_ON_FAILURE
        );

        if ($ignition === null) {
            throw new RuntimeException('Invalid ignition value.');
        }

        return [
            'imei' => (string) $data['imei'],
            'ts' => gmdate('Y-m-d H:i:s', $timestamp),
            'lat' => (float) $lat,
            'lng' => (float) $lng,
            'speed' => (float) $speed,
            'heading' => (float) $heading,
            'ignition' => $ignition,
        ];
    }

    /**
 * @param array<string, mixed> $device
 * @param array<string, mixed> $data
 * @return array{duplicate: bool, trip_id?: int|null, ignored_out_of_order?: bool}
 */
public function ingest(array $device, array $data, bool $normalized = false): array
    {
        if (!$normalized) {
            $data = $this->validate($data);
        }

        $pdo = Database::connect();
        $pdo->beginTransaction();

        try {
            $vehicleId = (int) $device['vehicle_id'];
            $deviceId = (int) $device['id'];

            // Lock the vehicle to prevent simultaneous ping races.
            $vehicleLock = $pdo->prepare(
                'SELECT id FROM vehicles WHERE id = ? FOR UPDATE'
            );

            $vehicleLock->execute([$vehicleId]);

            if (!$vehicleLock->fetchColumn()) {
                throw new RuntimeException('Vehicle not found.');
            }

            // Preserve ping history, including delayed GPS records.
            $insert = $pdo->prepare(
                'INSERT INTO pings
                 (vehicle_id, device_id, lat, lng, speed_kmh,
                  heading, ignition, recorded_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );

            $insert->execute([
                $vehicleId,
                $deviceId,
                $data['lat'],
                $data['lng'],
                $data['speed'],
                $data['heading'],
                $data['ignition'] ? 1 : 0,
                $data['ts'],
            ]);

            // TripService receives device ID so every trip is attributed
            // to the device that generated its GPS records.
            $result = $this->tripService->process(
                $pdo,
                $vehicleId,
                $deviceId,
                $data['lat'],
                $data['lng'],
                $data['speed'],
                $data['ignition'],
                $data['ts']
            );

            // A delayed ping is historical data only. Never overwrite
            // vehicle_state with its older location or status.
            if (!($result['ignored_out_of_order'] ?? false)) {
                $stateQuery = $pdo->prepare(
                    'SELECT vehicle_id
                     FROM vehicle_state
                     WHERE vehicle_id = ?'
                );

                $stateQuery->execute([$vehicleId]);
                $exists = (bool) $stateQuery->fetchColumn();

                $status = $result['status'] ?? (
                    !$data['ignition']
                        ? 'stopped'
                        : ($data['speed'] > 0 ? 'moving' : 'idle')
                );

                if ($exists) {
                    $update = $pdo->prepare(
                        'UPDATE vehicle_state
                         SET lat = ?, lng = ?, speed_kmh = ?,
                             heading = ?, ignition = ?, status = ?,
                             current_trip_id = ?, idle_since_at = ?,
                             last_ping_at = ?
                         WHERE vehicle_id = ?'
                    );

                    $update->execute([
                        $data['lat'],
                        $data['lng'],
                        $data['speed'],
                        $data['heading'],
                        $data['ignition'] ? 1 : 0,
                        $status,
                        $result['current_trip_id'],
                        $result['idle_since_at'],
                        $data['ts'],
                        $vehicleId,
                    ]);
                } else {
                    $insertState = $pdo->prepare(
                        'INSERT INTO vehicle_state
                         (vehicle_id, lat, lng, speed_kmh, heading,
                          ignition, status, current_trip_id,
                          idle_since_at, last_ping_at)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    );

                    $insertState->execute([
                        $vehicleId,
                        $data['lat'],
                        $data['lng'],
                        $data['speed'],
                        $data['heading'],
                        $data['ignition'] ? 1 : 0,
                        $status,
                        $result['current_trip_id'],
                        $result['idle_since_at'],
                        $data['ts'],
                    ]);
                }
            }

            // Run alert rules only for the newest accepted GPS point.
            // This remains in the same transaction as ping/state persistence.
            if (!($result['ignored_out_of_order'] ?? false)) {
                (new AlertService())->process(
                    $pdo,
                    $vehicleId,
                    $data['lat'],
                    $data['lng'],
                    $data['speed'],
                    $data['ignition'],
                    $data['ts']
                );
            }

            // Device communication time is independent of GPS time.
            $deviceUpdate = $pdo->prepare(
                'UPDATE devices
                 SET last_seen_at = UTC_TIMESTAMP()
                 WHERE id = ?'
            );

            $deviceUpdate->execute([$deviceId]);

            $pdo->commit();

            return [
                'duplicate' => false,
                'trip_id' => $result['current_trip_id'] ?? null,
                'ignored_out_of_order' =>
                    !empty($result['ignored_out_of_order']),
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if (
                $e instanceof PDOException &&
                isset($e->errorInfo[1]) &&
                (int) $e->errorInfo[1] === 1062
            ) {
                return ['duplicate' => true];
            }

            throw $e;
        }
    }
}