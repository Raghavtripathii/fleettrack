<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Database;
use App\Core\Config;
use App\Core\RedisCache;
use App\Core\Response;
use App\Middleware\AuthMiddleware;

final class LiveTrackingController
{
    /**
 * @param array<string, mixed> $params
 * @param \App\Core\Request $request
 */
public function index($request, array $params): Response
    {
        $guard = AuthMiddleware::handle();

        if ($guard !== null) {
            return Response::json(['error' => 'Unauthenticated'], 401);
        }

        $cache = new RedisCache();
        $cacheKey = RedisCache::liveFleetKey();
        $cached = $cache->getJson($cacheKey);
        if ($cached !== null) {
            $cached['cache'] = 'hit';
            return Response::json($cached);
        }

        $offlineMinutes = max(1, min(1440, (int) Config::get('OFFLINE_THRESHOLD_MINUTES', 5)));
        $sql = "
            SELECT
                v.id,
                v.reg_no,
                v.name,
                v.type,
                v.speed_limit_kmh,
                v.is_active,
                d.name AS driver_name,
                vs.lat,
                vs.lng,
                vs.speed_kmh,
                vs.heading,
                vs.ignition,
                vs.last_ping_at,
                CASE
                    WHEN v.is_active = 0 THEN 'offline'
                    WHEN vs.vehicle_id IS NULL THEN 'offline'
                    WHEN vs.last_ping_at < DATE_SUB(NOW(), INTERVAL {$offlineMinutes} MINUTE) THEN 'offline'
                    ELSE vs.status
                END AS status
            FROM vehicles v
            LEFT JOIN drivers d ON d.id = v.driver_id
            LEFT JOIN vehicle_state vs ON vs.vehicle_id = v.id
            ORDER BY v.id ASC
        ";

        $vehicles = Database::connect()
            ->query($sql)
            ->fetchAll();

        $payload = [
            'success' => true,
            'count' => count($vehicles),
            'vehicles' => $vehicles,
        ];

        // Two-second TTL limits stale vehicle status while cutting repeated DB reads.
        $cache->setJson($cacheKey, $payload, 2);
        $payload['cache'] = 'miss';
        return Response::json($payload);
    }
}