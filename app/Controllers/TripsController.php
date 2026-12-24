<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Response;
use App\Core\View;
use App\Middleware\AuthMiddleware;

final class TripsController
{
    /**
 * @param array<string, mixed> $params
 * @param \App\Core\Request $request
 */
public function index($request, array $params = []): Response
    {
        $auth = AuthMiddleware::handle();
        if ($auth !== null) return $auth;

        $pdo = Database::connect();
        $vehicleId = $request->query('vehicle_id');
        $from = $request->query('from');
        $to = $request->query('to');

        $sql = 'SELECT t.* FROM trips t WHERE 1=1';
        $values = [];

        if ($vehicleId !== null && ctype_digit((string)$vehicleId)) {
            $sql .= ' AND t.vehicle_id = ?';
            $values[] = (int)$vehicleId;
        }
        if ($from && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $sql .= ' AND t.started_at >= ?';
            $values[] = $from . ' 00:00:00';
        }
        if ($to && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $sql .= ' AND t.started_at <= ?';
            $values[] = $to . ' 23:59:59';
        }

        $sql .= ' ORDER BY t.started_at DESC LIMIT 500';
        $query = $pdo->prepare($sql);
        $query->execute($values);
        $trips = $query->fetchAll();

        $vehicles = $pdo->query('SELECT id FROM vehicles ORDER BY id')->fetchAll();

        return Response::html(View::render('trips/index', [
            'trips' => $trips,
            'vehicles' => $vehicles,
            'vehicleId' => $vehicleId,
            'from' => $from,
            'to' => $to,
        ]));
    }

    /**
 * @param array<string, mixed> $params
 * @param \App\Core\Request $request
 */
public function show($request, array $params = []): Response
    {
        $auth = AuthMiddleware::handle();
        if ($auth !== null) return $auth;

        $id = (int)($params['id'] ?? 0);
        if ($id < 1) return Response::html('Invalid trip ID.', 400);

        $pdo = Database::connect();
        $query = $pdo->prepare('SELECT * FROM trips WHERE id = ?');
        $query->execute([$id]);
        $trip = $query->fetch();

        if (!$trip) return Response::html('Trip not found.', 404);

        if ($trip['device_id'] !== null) {
            $pings = $pdo->prepare(
                'SELECT lat, lng, speed_kmh, recorded_at
                 FROM pings
                 WHERE vehicle_id = ? AND device_id = ?
                   AND recorded_at >= ?
                   AND recorded_at <= COALESCE(?, UTC_TIMESTAMP())
                 ORDER BY recorded_at ASC, id ASC'
            );
            $pings->execute([
                $trip['vehicle_id'], $trip['device_id'],
                $trip['started_at'], $trip['ended_at']
            ]);
        } else {
            // Legacy trips have no device attribution; retain vehicle fallback.
            $pings = $pdo->prepare(
                'SELECT lat, lng, speed_kmh, recorded_at
                 FROM pings
                 WHERE vehicle_id = ? AND recorded_at >= ?
                   AND recorded_at <= COALESCE(?, UTC_TIMESTAMP())
                 ORDER BY recorded_at ASC, id ASC'
            );
            $pings->execute([$trip['vehicle_id'], $trip['started_at'], $trip['ended_at']]);
        }

        $points = [[
            'lat' => (float)$trip['start_lat'],
            'lng' => (float)$trip['start_lng'],
            'time' => $trip['started_at'],
            'speed' => 0,
        ]];

        foreach ($pings->fetchAll() as $ping) {
            $points[] = [
                'lat' => (float)$ping['lat'],
                'lng' => (float)$ping['lng'],
                'time' => $ping['recorded_at'],
                'speed' => (float)$ping['speed_kmh'],
            ];
        }

        if ($trip['end_lat'] !== null && $trip['end_lng'] !== null) {
            $points[] = [
                'lat' => (float)$trip['end_lat'],
                'lng' => (float)$trip['end_lng'],
                'time' => $trip['ended_at'],
                'speed' => 0,
            ];
        }

        return Response::html(View::render('trips/show', [
            'trip' => $trip,
            'points' => $points,
        ]));
    }
}