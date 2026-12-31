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

        if (!is_string($data['imei']) || $data['imei'] === '' || strlen($data['imei']) > 30) {
            throw new RuntimeException('Invalid IMEI.');
        }
        // Accept ISO-8601 timestamps with an offset, and legacy plain
        // YYYY-MM-DD HH:MM:SS as UTC. Reject relative or invalid dates.
        if (!is_string($data['ts']) || strlen($data['ts']) > 64 ||
            preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}[T ][0-9]{2}:[0-9]{2}:[0-9]{2}(?:\.[0-9]{1,6})?(?:Z|[+-][0-9]{2}:[0-9]{2})?$/D', $data['ts']) !== 1) {
            throw new RuntimeException('Invalid timestamp.');
        }
        try {
            $date = new \DateTimeImmutable($data['ts'], new \DateTimeZone('UTC'));
        } catch (\Exception) {
            throw new RuntimeException('Invalid timestamp.');
        }
        $dateErrors = \DateTimeImmutable::getLastErrors();
        if ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0)) {
            throw new RuntimeException('Invalid timestamp.');
        }
        $timestamp = $date->getTimestamp();
        if ((int) gmdate('Y', $timestamp) < 1000) {
            throw new RuntimeException('Timestamp is outside the supported date range.');
        }

        if ($timestamp > time() + 300) {
            throw new RuntimeException(
                'Timestamp is too far in the future.'
            );
        }

        foreach (['lat', 'lng', 'speed', 'heading'] as $key) {
            if (!is_int($data[$key]) && !is_float($data[$key]) && !is_string($data[$key])) {
                throw new RuntimeException("Invalid numeric field: {$key}");
            }
        }

        $lat = filter_var($data['lat'], FILTER_VALIDATE_FLOAT);
        $lng = filter_var($data['lng'], FILTER_VALIDATE_FLOAT);
        $speed = filter_var($data['speed'], FILTER_VALIDATE_FLOAT);
        $heading = filter_var($data['heading'], FILTER_VALIDATE_FLOAT);

        if ($lat === false || !is_finite((float) $lat) || $lat < -90 || $lat > 90) {
            throw new RuntimeException('Invalid latitude.');
        }

        if ($lng === false || !is_finite((float) $lng) || $lng < -180 || $lng > 180) {
            throw new RuntimeException('Invalid longitude.');
        }

        if ($speed === false || !is_finite((float) $speed) || $speed < 0 || $speed > 300) {
            throw new RuntimeException('Invalid speed.');
        }

        if ($heading === false || !is_finite((float) $heading) || $heading < 0 || $heading > 360) {
            throw new RuntimeException('Invalid heading.');
        }

        if (!is_bool($data['ignition']) && !in_array($data['ignition'], [0, 1, '0', '1', 'true', 'false'], true)) {
            throw new RuntimeException('Invalid ignition value.');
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