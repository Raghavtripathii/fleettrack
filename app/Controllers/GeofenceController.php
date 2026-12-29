<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;
use PDO;
use Throwable;

final class GeofenceController
{
    /**
 * @param array<string, mixed> $params
 */
public function index(Request $request, array $params): Response
    {
        if ($guard = AuthMiddleware::handle()) return $guard;
        $pdo = Database::connect();
        $fences = $pdo->query('SELECT g.*, (SELECT COUNT(*) FROM vehicle_geofences vg WHERE vg.geofence_id = g.id) AS vehicle_count FROM geofences g ORDER BY g.created_at DESC')->fetchAll();
        $vehicles = $pdo->query('SELECT id, reg_no, name FROM vehicles WHERE is_active = 1 ORDER BY reg_no')->fetchAll();
        $assignments = $pdo->query(
            'SELECT geofence_id, vehicle_id FROM vehicle_geofences'
        )->fetchAll(PDO::FETCH_ASSOC);

        $assignedVehicleIds = [];

        foreach ($assignments as $assignment) {
            $assignedVehicleIds[(int)$assignment['geofence_id']][] = (int)$assignment['vehicle_id'];
        }

        return Response::html(View::render('geofences/index', [
            'fences' => $fences,
            'vehicles' => $vehicles,
            'assignedVehicleIds' => $assignedVehicleIds,
            'csrf' => Csrf::token(),
            'error' => null,
            'success' => null
        ]));
    }

    /**
 * @param array<string, mixed> $params
 */
public function store(Request $request, array $params): Response
    {
        if ($guard = AuthMiddleware::handle()) return $guard;
        if ($guard = RoleMiddleware::allow(['admin', 'manager'])) return $guard;
        if (!Csrf::verify($request->input('_csrf_token'))) return Response::html('<h1>403 CSRF validation failed</h1>', 403);
        $name = trim((string)$request->input('name'));
        $lat = filter_var($request->input('center_lat'), FILTER_VALIDATE_FLOAT);
        $lng = filter_var($request->input('center_lng'), FILTER_VALIDATE_FLOAT);
        $radius = filter_var($request->input('radius_m'), FILTER_VALIDATE_FLOAT);
        if ($name === '' || strlen($name) > 100 || $lat === false || $lat < -90 || $lat > 90 || $lng === false || $lng < -180 || $lng > 180 || $radius === false || $radius < 25 || $radius > 100000) {
            return $this->redirectWithMessage('Invalid geofence values. Name, map center and radius (25–100000 m) are required.', false);
        }
        $pdo = Database::connect();
        $pdo->beginTransaction();
        try {
            $q = $pdo->prepare('INSERT INTO geofences (name, center_lat, center_lng, radius_m, is_active) VALUES (?, ?, ?, ?, 1)');
            $q->execute([$name, $lat, $lng, $radius]);
            $id = (int)$pdo->lastInsertId();
            $assign = $pdo->prepare('INSERT INTO vehicle_geofences (vehicle_id, geofence_id, last_inside) VALUES (?, ?, 0)');

            foreach ($this->selectedVehicleIds($request) as $vehicleId) {
                $assign->execute([$vehicleId, $id]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
        return $this->redirectWithMessage('Geofence created.', true);
    }

    /**
 * @param array<string, mixed> $params
 */
public function update(Request $request, array $params): Response
    {
        if ($guard = AuthMiddleware::handle()) return $guard;
        if ($guard = RoleMiddleware::allow(['admin', 'manager'])) return $guard;
        if (!Csrf::verify($request->input('_csrf_token'))) return Response::html('<h1>403 CSRF validation failed</h1>', 403);
        $id = filter_var($params['id'] ?? null, FILTER_VALIDATE_INT);
        $name = trim((string)$request->input('name'));
        $lat = filter_var($request->input('center_lat'), FILTER_VALIDATE_FLOAT);
        $lng = filter_var($request->input('center_lng'), FILTER_VALIDATE_FLOAT);
        $radius = filter_var($request->input('radius_m'), FILTER_VALIDATE_FLOAT);
        if (!$id || $name === '' || strlen($name) > 100 || $lat === false || $lat < -90 || $lat > 90 || $lng === false || $lng < -180 || $lng > 180 || $radius === false || $radius < 25 || $radius > 100000) return $this->redirectWithMessage('Invalid geofence update.', false);
        $pdo = Database::connect();
        $selectedIds = $this->selectedVehicleIds($request);

        $pdo->beginTransaction();

        try {
            $q = $pdo->prepare(
                'UPDATE geofences SET name = ?, center_lat = ?, center_lng = ?, radius_m = ?, is_active = ? WHERE id = ?'
            );

            $q->execute([
                $name,
                $lat,
                $lng,
                $radius,
                $request->input('is_active') === '1' ? 1 : 0,
                $id
            ]);

            $existing = $pdo->prepare(
                'SELECT vehicle_id FROM vehicle_geofences WHERE geofence_id = ? FOR UPDATE'
            );

            $existing->execute([$id]);

            $existingIds = array_map(
                'intval',
                $existing->fetchAll(PDO::FETCH_COLUMN)
            );

            $remove = $pdo->prepare(
                'DELETE FROM vehicle_geofences WHERE geofence_id = ? AND vehicle_id = ?'
            );

            foreach (array_diff($existingIds, $selectedIds) as $vehicleId) {
                $remove->execute([$id, $vehicleId]);
            }

            $assign = $pdo->prepare(
                'INSERT INTO vehicle_geofences (vehicle_id, geofence_id, last_inside) VALUES (?, ?, 0)'
            );

            foreach (array_diff($selectedIds, $existingIds) as $vehicleId) {
                $assign->execute([$vehicleId, $id]);
            }

            $pdo->commit();

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $e;
        }
        return $this->redirectWithMessage('Geofence updated.', true);
    }

    /**
 * @param array<string, mixed> $params
 */
public function delete(Request $request, array $params): Response
    {
        if ($guard = AuthMiddleware::handle()) return $guard;
        if ($guard = RoleMiddleware::allow(['admin', 'manager'])) return $guard;
        if (!Csrf::verify($request->input('_csrf_token'))) return Response::html('<h1>403 CSRF validation failed</h1>', 403);
        $id = filter_var($params['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id) Database::connect()->prepare('DELETE FROM geofences WHERE id = ?')->execute([$id]);
        return $this->redirectWithMessage('Geofence deleted.', true);
    }

    /** @return list<int> */
    private function selectedVehicleIds(Request $request): array
    {
        $ids = [];

        foreach ((array)$request->input('vehicle_ids', []) as $value) {
            if (!is_string($value) && !is_int($value)) {
                continue;
            }

            $id = filter_var(
                $value,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if ($id !== false) {
                $ids[$id] = $id;
            }
        }

        return array_values($ids);
    }

    private function redirectWithMessage(string $message, bool $ok): Response
    {
        $_SESSION['_flash_message'] = $message;
        $_SESSION['_flash_ok'] = $ok;
        return Response::redirect('/geofences');
    }
}
