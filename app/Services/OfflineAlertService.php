<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\RedisCache;
use InvalidArgumentException;
use PDO;
use Throwable;

final class OfflineAlertService
{
    public static function threshold(): int
    {
        $value = filter_var(
            Config::get('OFFLINE_THRESHOLD_MINUTES', 5),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 1440]]
        );
        if ($value === false) {
            throw new InvalidArgumentException('Invalid offline threshold.');
        }
        return $value;
    }

    /**
     * Each vehicle is processed atomically. Lock the vehicle before its state
     * (matching PingService), then recheck freshness under the lock.
     */
    public function run(PDO $pdo, int $threshold): int
    {
        if ($threshold < 1 || $threshold > 1440) {
            throw new InvalidArgumentException('Invalid offline threshold.');
        }

        $candidates = $pdo->prepare(
            "SELECT vs.vehicle_id
             FROM vehicle_state vs JOIN vehicles v ON v.id = vs.vehicle_id
             WHERE v.is_active = 1 AND vs.status <> 'offline'
               AND vs.last_ping_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL ? MINUTE)
             ORDER BY vs.vehicle_id"
        );
        $candidates->execute([$threshold]);
        $ids = $candidates->fetchAll(PDO::FETCH_COLUMN);
        $count = 0;

        try {
            foreach ($ids as $id) {
                $pdo->beginTransaction();
                try {
                    $vehicle = $pdo->prepare(
                        'SELECT reg_no FROM vehicles WHERE id = ? AND is_active = 1 FOR UPDATE'
                    );
                    $vehicle->execute([(int) $id]);
                    $reg = $vehicle->fetchColumn();

                    if ($reg === false) {
                        $pdo->commit();
                        continue;
                    }

                    $state = $pdo->prepare(
                        "SELECT lat, lng, last_ping_at FROM vehicle_state
                         WHERE vehicle_id = ? AND status <> 'offline'
                           AND last_ping_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL ? MINUTE)
                         FOR UPDATE"
                    );
                    $state->execute([(int) $id, $threshold]);
                    $row = $state->fetch(PDO::FETCH_ASSOC);
                    if ($row === false) {
                        $pdo->commit();
                        continue;
                    }

                    $update = $pdo->prepare(
                        "UPDATE vehicle_state SET status = 'offline', speed_kmh = 0
                         WHERE vehicle_id = ? AND status <> 'offline'"
                    );
                    $update->execute([(int) $id]);

                    if ($update->rowCount() !== 1) {
                        $pdo->commit();
                        continue;
                    }

                    $alert = $pdo->prepare(
                        "INSERT INTO alerts (vehicle_id, type, message, lat, lng, occurred_at, meta)
                         VALUES (?, 'offline', ?, ?, ?, UTC_TIMESTAMP(), ?)"
                    );
                    $alert->execute([
                        (int) $id,
                        sprintf('Vehicle %s has been offline for more than %d minutes.', $reg, $threshold),
                        $row['lat'],
                        $row['lng'],
                        json_encode([
                            'last_ping_at' => $row['last_ping_at'],
                            'threshold_minutes' => $threshold,
                        ], JSON_THROW_ON_ERROR),
                    ]);

                    $pdo->commit();
                    $count++;
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    throw $e;
                }
            }
        } finally {
            if ($count > 0) {
                (new RedisCache())->delete(RedisCache::liveFleetKey());
            }
        }

        return $count;
    }
}
