<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use PDO;

final class AlertService
{
    public function process(PDO $pdo, int $vehicleId, float $lat, float $lng, float $speed, bool $ignition, string $recordedAt): void
    {
        $vehicle = $pdo->prepare('SELECT speed_limit_kmh FROM vehicles WHERE id = ? AND is_active = 1');
        $vehicle->execute([$vehicleId]);
        $limit = $vehicle->fetchColumn();

        if ($limit !== false && $speed > (float)$limit) {
            $this->insertDebounced($pdo, $vehicleId, 'overspeed',
                sprintf('Overspeed: %.1f km/h (limit %.1f km/h)', $speed, (float)$limit),
                $lat, $lng, $recordedAt, 5, ['speed' => $speed, 'limit' => (float)$limit]);
        }

        $fences = $pdo->prepare(
            'SELECT g.id, g.name, g.center_lat, g.center_lng, g.radius_m, vg.last_inside
             FROM vehicle_geofences vg
             JOIN geofences g ON g.id = vg.geofence_id AND g.is_active = 1
             WHERE vg.vehicle_id = ? FOR UPDATE'
        );
        $fences->execute([$vehicleId]);

        foreach ($fences->fetchAll(PDO::FETCH_ASSOC) as $fence) {
            $inside = $this->distanceMeters($lat, $lng, (float)$fence['center_lat'], (float)$fence['center_lng']) <= (float)$fence['radius_m'];
            $wasInside = (bool)$fence['last_inside'];

            if ($inside !== $wasInside) {
                $type = $inside ? 'geofence_enter' : 'geofence_exit';
                $message = sprintf('Vehicle %s %s geofence "%s".', $vehicleId, $inside ? 'entered' : 'exited', $fence['name']);
                $this->insert($pdo, $vehicleId, $type, $message, $lat, $lng, $recordedAt,
                    ['geofence_id' => (int)$fence['id'], 'geofence' => $fence['name']]);

                $update = $pdo->prepare('UPDATE vehicle_geofences SET last_inside = ? WHERE vehicle_id = ? AND geofence_id = ?');
                $update->execute([$inside ? 1 : 0, $vehicleId, (int)$fence['id']]);
            }
        }

        if ($ignition && $speed < 1.0) {
            $state = $pdo->prepare('SELECT idle_since_at FROM vehicle_state WHERE vehicle_id = ?');
            $state->execute([$vehicleId]);
            $idleSince = $state->fetchColumn();
            $threshold = max(1, (int)Config::get('IDLE_ALERT_MINUTES', 10));
            if (is_string($idleSince) && strtotime($idleSince) !== false && strtotime($recordedAt) - strtotime($idleSince) >= $threshold * 60) {
                $this->insertDebounced($pdo, $vehicleId, 'idle',
                    sprintf('Vehicle has been idle for at least %d minutes.', $threshold),
                    $lat, $lng, $recordedAt, 60, ['idle_since' => $idleSince, 'threshold_minutes' => $threshold]);
            }
        }
    }

    /**
 * @param array<string, mixed> $meta
 */
/** @param array<string, mixed> $meta */
private function insertDebounced(PDO $pdo, int $vehicleId, string $type, string $message, float $lat, float $lng, string $at, int $minutes, array $meta): void
    {
        $cutoff = gmdate('Y-m-d H:i:s', strtotime($at) - ($minutes * 60));
        $q = $pdo->prepare('SELECT id FROM alerts WHERE vehicle_id = ? AND type = ? AND occurred_at >= ? ORDER BY occurred_at DESC LIMIT 1');
        $q->execute([$vehicleId, $type, $cutoff]);
        if (!$q->fetchColumn()) {
            $this->insert($pdo, $vehicleId, $type, $message, $lat, $lng, $at, $meta);
        }
    }

    /**
 * @param array<string, mixed> $meta
 */
/** @param array<string, mixed> $meta */
private function insert(PDO $pdo, int $vehicleId, string $type, string $message, float $lat, float $lng, string $at, array $meta): void
    {
        $q = $pdo->prepare('INSERT INTO alerts (vehicle_id, type, message, lat, lng, occurred_at, meta) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $q->execute([$vehicleId, $type, $message, $lat, $lng, $at, json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);

        (new MailService())->sendAlert(
            'FleetTrack alert: ' . strtoupper($type),
            $message . PHP_EOL . 'Vehicle ID: ' . $vehicleId . PHP_EOL . 'Coordinates: ' . $lat . ', ' . $lng . PHP_EOL . 'Time: ' . $at
        );
    }

    private function distanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return $r * 2 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));
    }
}
