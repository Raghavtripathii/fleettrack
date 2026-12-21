<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;
use Throwable;

final class PingService
{
    public function validate(array $data): array
    {
        $errors = [];

        foreach (['imei', 'ts', 'lat', 'lng', 'speed', 'heading', 'ignition'] as $field) {
            if (!array_key_exists($field, $data)) {
                $errors[$field] = 'Required field missing.';
            }
        }

        if ($errors) {
            return $errors;
        }

        if (!is_string($data['imei']) || strlen($data['imei']) > 30) {
            $errors['imei'] = 'Invalid IMEI.';
        }

        if (!is_string($data['ts']) || strtotime($data['ts']) === false) {
            $errors['ts'] = 'Timestamp must be a valid date/time string.';
        } elseif (strtotime($data['ts']) > time() + 300) {
            $errors['ts'] = 'Timestamp cannot be more than 5 minutes in the future.';
        }

        if (!is_numeric($data['lat']) || $data['lat'] < -90 || $data['lat'] > 90) {
            $errors['lat'] = 'Latitude must be between -90 and 90.';
        }

        if (!is_numeric($data['lng']) || $data['lng'] < -180 || $data['lng'] > 180) {
            $errors['lng'] = 'Longitude must be between -180 and 180.';
        }

        if (!is_numeric($data['speed']) || $data['speed'] < 0 || $data['speed'] > 300) {
            $errors['speed'] = 'Speed must be between 0 and 300 km/h.';
        }

        if (!is_numeric($data['heading']) || $data['heading'] < 0 || $data['heading'] > 360) {
            $errors['heading'] = 'Heading must be between 0 and 360.';
        }

        if (!is_bool($data['ignition'])) {
            $errors['ignition'] = 'Ignition must be true or false.';
        }

        return $errors;
    }

    public function ingest(array $device, array $data): array
    {
        $pdo = Database::connect();

        $recordedAt = gmdate('Y-m-d H:i:s', strtotime($data['ts']));

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'INSERT INTO pings
                    (vehicle_id, device_id, lat, lng, speed_kmh, heading, ignition, recorded_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );

            $stmt->execute([
                $device['vehicle_id'],
                $device['id'],
                $data['lat'],
                $data['lng'],
                $data['speed'],
                $data['heading'],
                $data['ignition'] ? 1 : 0,
                $recordedAt,
            ]);

            $status = (float) $data['speed'] > 0 ? 'moving' : (
                $data['ignition'] ? 'idle' : 'stopped'
            );

            $state = $pdo->prepare(
                'INSERT INTO vehicle_state
                    (vehicle_id, lat, lng, speed_kmh, heading, ignition, status, last_ping_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                    lat = IF(VALUES(last_ping_at) > last_ping_at, VALUES(lat), lat),
                    lng = IF(VALUES(last_ping_at) > last_ping_at, VALUES(lng), lng),
                    speed_kmh = IF(VALUES(last_ping_at) > last_ping_at, VALUES(speed_kmh), speed_kmh),
                    heading = IF(VALUES(last_ping_at) > last_ping_at, VALUES(heading), heading),
                    ignition = IF(VALUES(last_ping_at) > last_ping_at, VALUES(ignition), ignition),
                    status = IF(VALUES(last_ping_at) > last_ping_at, VALUES(status), status),
                    last_ping_at = GREATEST(last_ping_at, VALUES(last_ping_at))'
            );

            $state->execute([
                $device['vehicle_id'],
                $data['lat'],
                $data['lng'],
                $data['speed'],
                $data['heading'],
                $data['ignition'] ? 1 : 0,
                $status,
                $recordedAt,
            ]);

            $pdo->prepare(
                'UPDATE devices SET last_seen_at = NOW() WHERE id = ?'
            )->execute([$device['id']]);

            $pdo->commit();

            return ['duplicate' => false];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($e instanceof \PDOException && (string) $e->getCode() === '23000') {
                return ['duplicate' => true];
            }

            throw $e;
        }
    }
}
