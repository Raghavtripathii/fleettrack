<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use PDO;
use RuntimeException;

final class TripService
{
    private GeoService $geo;

    public function __construct()
    {
        $this->geo = new GeoService();
    }

/** @return array<string, mixed> */
    public function process(
        PDO $pdo,
        int $vehicleId,
        int $deviceId,
        float $lat,
        float $lng,
        float $speed,
        bool $ignition,
        string $recordedAt
    ): array {
        $timeout = (int) Config::get('TRIP_IDLE_TIMEOUT_MINUTES', 5);

        if ($timeout < 1 || $timeout > 1440) {
            throw new RuntimeException('Invalid trip idle timeout.');
        }

        $now = strtotime($recordedAt);

        if ($now === false) {
            throw new RuntimeException('Invalid trip timestamp.');
        }

        // Serialize updates for devices sharing a vehicle.
        $lock = $pdo->prepare(
            'SELECT id FROM vehicles WHERE id = ? FOR UPDATE'
        );
        $lock->execute([$vehicleId]);

        if (!$lock->fetchColumn()) {
            throw new RuntimeException('Vehicle not found.');
        }

        $stateQuery = $pdo->prepare(
            'SELECT last_ping_at, current_trip_id, idle_since_at, status
             FROM vehicle_state WHERE vehicle_id = ? FOR UPDATE'
        );
        $stateQuery->execute([$vehicleId]);
        $state = $stateQuery->fetch(PDO::FETCH_ASSOC);
        if ($state && $recordedAt <= (string) $state['last_ping_at']) {
            return [
                'current_trip_id' => $state['current_trip_id'] === null ? null : (int) $state['current_trip_id'],
                'idle_since_at' => $state['idle_since_at'],
                'status' => $state['status'],
                'ignored_out_of_order' => true,
            ];
        }

        // A trip belongs to one specific device.
        $q = $pdo->prepare(
            'SELECT id, started_at, distance_km, max_speed, idle_seconds
             FROM trips
             WHERE vehicle_id = ?
               AND device_id = ?
               AND ended_at IS NULL
             ORDER BY started_at DESC
             LIMIT 1
             FOR UPDATE'
        );
        $q->execute([$vehicleId, $deviceId]);
        $trip = $q->fetch(PDO::FETCH_ASSOC);

        // Previous GPS point must belong to the same device.
        $prevQ = $pdo->prepare(
            'SELECT id, lat, lng, speed_kmh, ignition, recorded_at
             FROM pings
             WHERE vehicle_id = ?
               AND device_id = ?
               AND recorded_at < ?
             ORDER BY recorded_at DESC, id DESC
             LIMIT 1'
        );
        $prevQ->execute([$vehicleId, $deviceId, $recordedAt]);
        $previous = $prevQ->fetch(PDO::FETCH_ASSOC);

        $moving = $ignition && $speed >= 1.0;

        // Create a trip on the first moving ping.
        if (!$trip && $moving) {
            $insert = $pdo->prepare(
                'INSERT INTO trips
                 (vehicle_id, device_id, started_at,
                  start_lat, start_lng, max_speed)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );

            $insert->execute([
                $vehicleId,
                $deviceId,
                $recordedAt,
                $lat,
                $lng,
                $speed,
            ]);

            $trip = [
                'id' => (int)$pdo->lastInsertId(),
                'started_at' => $recordedAt,
                'distance_km' => 0.0,
                'max_speed' => $speed,
                'idle_seconds' => 0,
            ];
        }

        $tripId = $trip ? (int)$trip['id'] : null;
        $idleSince = $ignition && !$moving
            ? (($state && $state['status'] === 'idle' && $state['idle_since_at'] !== null)
                ? (string) $state['idle_since_at'] : $recordedAt)
            : null;

        if ($trip) {
            $segment = 0.0;

            $tripStart = strtotime($trip['started_at']);
            $previousTime = $previous
                ? strtotime($previous['recorded_at'])
                : false;

            // Only accumulate valid GPS movement within this trip.
            if (
                $previous
                && $moving
                && $tripStart !== false
                && $previousTime !== false
                && $previousTime >= $tripStart
            ) {
                $elapsedSegment = $now - $previousTime;

                // Ignore stale or invalid GPS intervals.
                if ($elapsedSegment > 0 && $elapsedSegment <= 120) {
                    $candidateDistance = $this->geo->distanceKm(
                        (float)$previous['lat'],
                        (float)$previous['lng'],
                        $lat,
                        $lng
                    );

                    $impliedSpeed = $candidateDistance * 3600 / $elapsedSegment;

                    // Ignore physically impossible GPS jumps.
                    if (
                        is_finite($candidateDistance)
                        && $candidateDistance >= 0
                        && $impliedSpeed <= 180
                    ) {
                        $segment = $candidateDistance;
                    }
                }
            }

            $distance = (float)$trip['distance_km'] + $segment;

            $maxSpeed = max(
                (float)$trip['max_speed'],
                $moving ? $speed : 0.0
            );

            $elapsedTrip = $tripStart === false
                ? 0
                : max(0, $now - $tripStart);

            // Trip average includes idle time.
            $avgSpeed = $elapsedTrip > 0
                ? ($distance * 3600 / $elapsedTrip)
                : 0.0;

            $idleSeconds = (int)$trip['idle_seconds'];

            // Count consecutive stopped intervals.
            if ($previous && (bool)$previous['ignition'] && (float)$previous['speed_kmh'] < 1.0
                && $tripStart !== false && $previousTime !== false && $previousTime >= $tripStart) {
                if ($now > $previousTime) {
                    $idleSeconds += min($now - $previousTime, 300);
                }
            }

            $update = $pdo->prepare(
                'UPDATE trips
                 SET distance_km = ?,
                     max_speed = ?,
                     avg_speed = ?,
                     idle_seconds = ?
                 WHERE id = ?
                   AND vehicle_id = ?
                   AND device_id = ?
                   AND ended_at IS NULL'
            );

            $update->execute([
                $distance,
                $maxSpeed,
                $avgSpeed,
                $idleSeconds,
                $tripId,
                $vehicleId,
                $deviceId,
            ]);

            if (!$ignition) {
                $this->finish(
                    $pdo,
                    $tripId,
                    $recordedAt,
                    $lat,
                    $lng
                );

                $tripId = null;
            } elseif (!$moving) {
                $idleStart = $idleSince === null ? false : strtotime($idleSince);

                if (
                    $idleStart !== false
                    && $now - $idleStart >= $timeout * 60
                ) {
                    // Close on the observed ping; keep elapsed metrics consistent.
                    $endTime = $recordedAt;

                    $this->finish(
                        $pdo,
                        $tripId,
                        $endTime,
                        $lat,
                        $lng
                    );

                    $tripId = null;
                    // Preserve the idle episode for longer-duration idle alerts.
                }
            }
        }

        return [
            'current_trip_id' => $tripId,
            'idle_since_at' => $idleSince,
            'status' => !$ignition
                ? 'stopped'
                : ($moving ? 'moving' : 'idle'),
            'ignored_out_of_order' => false,
        ];
    }

    private function finish(
        PDO $pdo,
        int $tripId,
        string $endTime,
        float $lat,
        float $lng
    ): void {
        $q = $pdo->prepare(
            'UPDATE trips
             SET ended_at = ?,
                 end_lat = ?,
                 end_lng = ?
             WHERE id = ?
               AND ended_at IS NULL'
        );

        $q->execute([
            $endTime,
            $lat,
            $lng,
            $tripId,
        ]);
    }
}